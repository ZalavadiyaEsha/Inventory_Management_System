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
    $_SESSION['flash_error'] = "Invalid purchase ID provided.";
    header("Location: purchases.php");
    exit();
}

$purchase_id = intval($_GET['id']);

if ($purchase_id <= 0) {
    $_SESSION['flash_error'] = "Invalid purchase ID provided.";
    header("Location: purchases.php");
    exit();
}

// Start Transaction
mysqli_begin_transaction($conn);

try {
    // STEP 1: Verify Purchase Existence
    $check_stmt = mysqli_prepare($conn, "SELECT purchase_id FROM purchases WHERE purchase_id = ? LIMIT 1");
    mysqli_stmt_bind_param($check_stmt, "i", $purchase_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);

    if (!$check_result || mysqli_num_rows($check_result) === 0) {
        mysqli_stmt_close($check_stmt);
        throw new Exception("Purchase record not found.");
    }
    mysqli_stmt_close($check_stmt);

    // STEP 2: Fetch Purchase Items
    $item_stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM purchase_items WHERE purchase_id = ?");
    mysqli_stmt_bind_param($item_stmt, "i", $purchase_id);
    mysqli_stmt_execute($item_stmt);
    $item_result = mysqli_stmt_get_result($item_stmt);

    if (!$item_result) {
        throw new Exception("Failed to retrieve purchase items: " . mysqli_error($conn));
    }

    $items_to_reverse = [];
    while ($item = mysqli_fetch_assoc($item_result)) {
        $items_to_reverse[] = $item;
    }
    mysqli_stmt_close($item_stmt);

    // STEP 3: Validate Stock Sufficiency Before Deduction
    foreach ($items_to_reverse as $item) {
        $prod_id = intval($item['product_id']);
        $qty = intval($item['quantity']);

        $stock_stmt = mysqli_prepare($conn, "SELECT product_name, quantity FROM products WHERE product_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stock_stmt, "i", $prod_id);
        mysqli_stmt_execute($stock_stmt);
        $stock_res = mysqli_stmt_get_result($stock_stmt);

        if ($product_data = mysqli_fetch_assoc($stock_res)) {
            if ($product_data['quantity'] < $qty) {
                mysqli_stmt_close($stock_stmt);
                throw new Exception("Cannot delete purchase. Product '{$product_data['product_name']}' stock would drop below zero (Available: {$product_data['quantity']}, Needed: {$qty}).");
            }
        }
        mysqli_stmt_close($stock_stmt);
    }

    // STEP 4: Reverse Stock and Clean Up Stock History
    $update_stock_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE product_id = ?");
    $delete_hist_stmt  = mysqli_prepare($conn, "DELETE FROM stock_history WHERE product_id = ? AND type = 'IN' AND quantity = ? ORDER BY stock_id DESC LIMIT 1");

    foreach ($items_to_reverse as $item) {
        $prod_id = intval($item['product_id']);
        $qty     = intval($item['quantity']);

        // Reverse stock
        mysqli_stmt_bind_param($update_stock_stmt, "ii", $qty, $prod_id);
        if (!mysqli_stmt_execute($update_stock_stmt)) {
            throw new Exception("Failed to update product stock: " . mysqli_stmt_error($update_stock_stmt));
        }

        // Delete stock history record
        mysqli_stmt_bind_param($delete_hist_stmt, "ii", $prod_id, $qty);
        if (!mysqli_stmt_execute($delete_hist_stmt)) {
            throw new Exception("Failed to clear stock history: " . mysqli_stmt_error($delete_hist_stmt));
        }
    }

    mysqli_stmt_close($update_stock_stmt);
    mysqli_stmt_close($delete_hist_stmt);

    // STEP 5: Delete Child Records (Purchase Items)
    $del_items_stmt = mysqli_prepare($conn, "DELETE FROM purchase_items WHERE purchase_id = ?");
    mysqli_stmt_bind_param($del_items_stmt, "i", $purchase_id);
    if (!mysqli_stmt_execute($del_items_stmt)) {
        throw new Exception("Failed to delete purchase items: " . mysqli_stmt_error($del_items_stmt));
    }
    mysqli_stmt_close($del_items_stmt);

    // STEP 6: Delete Parent Record (Purchases)
    $del_purchase_stmt = mysqli_prepare($conn, "DELETE FROM purchases WHERE purchase_id = ?");
    mysqli_stmt_bind_param($del_purchase_stmt, "i", $purchase_id);
    if (!mysqli_stmt_execute($del_purchase_stmt)) {
        throw new Exception("Failed to delete purchase entry: " . mysqli_stmt_error($del_purchase_stmt));
    }
    mysqli_stmt_close($del_purchase_stmt);

    // Commit Transaction
    mysqli_commit($conn);

    $_SESSION['flash_success'] = "Purchase #{$purchase_id} and related inventory adjustments have been successfully deleted.";
    header("Location: purchases.php");
    exit();

} catch (Exception $e) {
    // Rollback changes on any error
    mysqli_rollback($conn);
    error_log("Purchase deletion failed: " . $e->getMessage());
    $_SESSION['flash_error'] = "Unable to delete this purchase right now. Please try again.";
    header("Location: purchases.php");
    exit();
}
