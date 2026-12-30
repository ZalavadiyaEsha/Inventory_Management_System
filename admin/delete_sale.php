<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ensure ID parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_error'] = "Invalid sale ID provided.";
    header("Location: sales.php");
    exit();
}

$sale_id = intval($_GET['id']);

if ($sale_id <= 0) {
    $_SESSION['flash_error'] = "Invalid sale ID provided.";
    header("Location: sales.php");
    exit();
}

// Start Transaction
mysqli_begin_transaction($conn);

try {
    // STEP 1: Verify Sale Existence
    $check_stmt = mysqli_prepare($conn, "SELECT sale_id FROM sales WHERE sale_id = ? LIMIT 1");
    mysqli_stmt_bind_param($check_stmt, "i", $sale_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);

    if (!$check_result || mysqli_num_rows($check_result) === 0) {
        mysqli_stmt_close($check_stmt);
        throw new Exception("Sale record not found.");
    }
    mysqli_stmt_close($check_stmt);

    // STEP 2: Fetch Sale Items
    $item_stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
    mysqli_stmt_bind_param($item_stmt, "i", $sale_id);
    mysqli_stmt_execute($item_stmt);
    $item_result = mysqli_stmt_get_result($item_stmt);

    if (!$item_result) {
        throw new Exception("Failed to retrieve sale items: " . mysqli_error($conn));
    }

    $items_to_restore = [];
    while ($item = mysqli_fetch_assoc($item_result)) {
        $items_to_restore[] = $item;
    }
    mysqli_stmt_close($item_stmt);

    // STEP 3: Restore Product Stock & Remove Stock History ('OUT')
    $update_stock_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE product_id = ?");
    $delete_hist_stmt  = mysqli_prepare($conn, "DELETE FROM stock_history WHERE product_id = ? AND type = 'OUT' AND quantity = ? ORDER BY stock_id DESC LIMIT 1");

    foreach ($items_to_restore as $item) {
        $prod_id = intval($item['product_id']);
        $qty     = intval($item['quantity']);

        // Restore stock
        mysqli_stmt_bind_param($update_stock_stmt, "ii", $qty, $prod_id);
        if (!mysqli_stmt_execute($update_stock_stmt)) {
            throw new Exception("Failed to restore product stock: " . mysqli_stmt_error($update_stock_stmt));
        }

        // Delete 'OUT' stock history entry
        mysqli_stmt_bind_param($delete_hist_stmt, "ii", $prod_id, $qty);
        if (!mysqli_stmt_execute($delete_hist_stmt)) {
            throw new Exception("Failed to clear stock history: " . mysqli_stmt_error($delete_hist_stmt));
        }
    }

    mysqli_stmt_close($update_stock_stmt);
    mysqli_stmt_close($delete_hist_stmt);

    // STEP 4: Delete Child Records (Sale Items)
    $del_items_stmt = mysqli_prepare($conn, "DELETE FROM sale_items WHERE sale_id = ?");
    mysqli_stmt_bind_param($del_items_stmt, "i", $sale_id);
    if (!mysqli_stmt_execute($del_items_stmt)) {
        throw new Exception("Failed to delete sale items: " . mysqli_stmt_error($del_items_stmt));
    }
    mysqli_stmt_close($del_items_stmt);

    // STEP 5: Delete Parent Record (Sales)
    $del_sale_stmt = mysqli_prepare($conn, "DELETE FROM sales WHERE sale_id = ?");
    mysqli_stmt_bind_param($del_sale_stmt, "i", $sale_id);
    if (!mysqli_stmt_execute($del_sale_stmt)) {
        throw new Exception("Failed to delete sale entry: " . mysqli_stmt_error($del_sale_stmt));
    }
    mysqli_stmt_close($del_sale_stmt);

    // Commit Transaction
    mysqli_commit($conn);

    $_SESSION['flash_success'] = "Sale #{$sale_id} and related inventory stock updates have been successfully reversed.";
    header("Location: sales.php");
    exit();

} catch (Exception $e) {
    // Rollback changes on error
    mysqli_rollback($conn);
    error_log("Sale deletion failed: " . $e->getMessage());
    $_SESSION['flash_error'] = "Unable to delete this sale right now. Please try again.";
    header("Location: sales.php");
    exit();
}
