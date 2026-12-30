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
    $_SESSION['flash_error'] = "Invalid category request.";
    header("Location: categories.php");
    exit();
}

$category_id = intval($_GET['id']);

// Use prepared statement for secure deletion
$stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE category_id = ?");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $category_id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['flash_success'] = "Category deleted successfully.";
        } else {
            $_SESSION['flash_error'] = "Category not found or already deleted.";
        }
    } else {
        // Handle Foreign Key constraint failure (e.g., MySQL error 1451)
        if (mysqli_errno($conn) == 1451) {
            $_SESSION['flash_error'] = "Cannot delete category: It is currently linked to existing products.";
        } else {
            error_log("Category deletion failed: " . mysqli_error($conn));
            $_SESSION['flash_error'] = "Unable to delete this category right now. Please try again.";
        }
    }

    mysqli_stmt_close($stmt);
} else {
    $_SESSION['flash_error'] = "Database query preparation failed.";
}

header("Location: categories.php");
exit();
?>
