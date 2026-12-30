<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Validate product ID parameter
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

if ($product_id <= 0) {
    $_SESSION['flash_error'] = "Invalid Product ID provided.";
    header("Location: products.php");
    exit();
}

// Secure Deletion using Prepared Statements
$stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ?");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $_SESSION['flash_success'] = "Product deleted successfully.";
        header("Location: products.php");
        exit();
    } else {
        $error_msg = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        
        // Handle Foreign Key constraints or relational errors
        error_log("Product deletion failed: " . $error_msg);
        $_SESSION['flash_error'] = "Unable to delete this product. Check whether it is linked to existing records.";
        header("Location: products.php");
        exit();
    }
} else {
    error_log("Product deletion statement preparation failed: " . mysqli_error($conn));
    $_SESSION['flash_error'] = "Unable to delete this product right now. Please try again.";
    header("Location: products.php");
    exit();
}
?>
