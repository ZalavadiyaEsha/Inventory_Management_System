<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Validate ID parameter
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_error'] = "Invalid user ID provided.";
    header("Location: users.php");
    exit();
}

$user_id = intval($_GET['id']);

if ($user_id <= 0) {
    $_SESSION['flash_error'] = "Invalid user ID provided.";
    header("Location: users.php");
    exit();
}

// STEP 1: Self-Deletion Protection Guardrail
if (isset($_SESSION['admin_id']) && intval($_SESSION['admin_id']) === $user_id) {
    $_SESSION['flash_error'] = "Action Denied: You cannot delete your currently logged-in account.";
    header("Location: users.php");
    exit();
}

try {
    // STEP 2: Verify User Existence
    $check_stmt = mysqli_prepare($conn, "SELECT name FROM users WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($check_stmt, "i", $user_id);
    mysqli_stmt_execute($check_stmt);
    $check_res = mysqli_stmt_get_result($check_stmt);

    if (!$check_res || mysqli_num_rows($check_res) === 0) {
        mysqli_stmt_close($check_stmt);
        $_SESSION['flash_error'] = "The user account you are trying to delete does not exist.";
        header("Location: users.php");
        exit();
    }

    $user_data = mysqli_fetch_assoc($check_res);
    $user_name = $user_data['name'];
    mysqli_stmt_close($check_stmt);

    // STEP 3: Execute Deletion using Prepared Statement
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($delete_stmt, "i", $user_id);

    if (mysqli_stmt_execute($delete_stmt)) {
        mysqli_stmt_close($delete_stmt);
        $_SESSION['flash_success'] = "User account '{$user_name}' (#{$user_id}) has been permanently deleted.";
        header("Location: users.php");
        exit();
    } else {
        $error_msg = mysqli_stmt_error($delete_stmt);
        mysqli_stmt_close($delete_stmt);
        throw new Exception($error_msg);
    }

} catch (mysqli_sql_exception $e) {
    // Catch Foreign Key Constraint violations (e.g., user is attached to existing sales records)
    if ($e->getCode() === 1451) {
        $_SESSION['flash_error'] = "Cannot delete user '{$user_name}': They have active sales or activity records tied to their account.";
    } else {
        error_log("Admin user deletion failed: " . $e->getMessage());
        $_SESSION['flash_error'] = "Unable to delete this user right now. Please try again.";
    }
    header("Location: users.php");
    exit();

} catch (Exception $e) {
    error_log("Admin user deletion failed: " . $e->getMessage());
    $_SESSION['flash_error'] = "Unable to delete this user right now. Please try again.";
    header("Location: users.php");
    exit();
}
