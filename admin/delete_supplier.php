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
    $_SESSION['flash_error'] = "Invalid supplier request.";
    header("Location: suppliers.php");
    exit();
}

$supplier_id = intval($_GET['id']);

// Use prepared statement for secure deletion
$stmt = mysqli_prepare($conn, "DELETE FROM suppliers WHERE supplier_id = ?");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $supplier_id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['flash_success'] = "Supplier removed successfully.";
        } else {
            $_SESSION['flash_error'] = "Supplier not found or already deleted.";
        }
    } else {
        // Handle Foreign Key constraint failure (e.g., MySQL error 1451)
        if (mysqli_errno($conn) == 1451) {
            $_SESSION['flash_error'] = "Cannot delete supplier: It is linked to existing purchases or products.";
        } else {
            error_log("Supplier deletion failed: " . mysqli_error($conn));
            $_SESSION['flash_error'] = "Unable to delete this supplier right now. Please try again.";
        }
    }

    mysqli_stmt_close($stmt);
} else {
    $_SESSION['flash_error'] = "Database query preparation failed.";
}

header("Location: suppliers.php");
exit();
?>
