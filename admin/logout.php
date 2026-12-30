<?php
session_start();

// Unset all session variables
$_SESSION = array();

// If session cookie is set, invalidate it in the client browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

// Restart session briefly to store flash notice for login page
session_start();
$_SESSION['flash_info'] = "You have been logged out successfully.";

// Prevent browser caching after logout
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1
header("Pragma: no-cache"); // HTTP 1.0
header("Expires: 0"); // Proxies

header("Location: login.php");
exit();
?>