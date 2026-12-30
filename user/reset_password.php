<?php
session_start();
require_once "../config/db.php";

$message = '';
$success = '';
$token = trim($_GET['token'] ?? '');
$user_id = null;

if ($token !== '') {
    $lookup = $conn->prepare("SELECT user_id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() LIMIT 1");
    $lookup->bind_param("s", $token);
    $lookup->execute();
    $reset_user = $lookup->get_result()->fetch_assoc();
    $lookup->close();
    $user_id = $reset_user['user_id'] ?? null;
}

if (!$user_id) {
    $message = "This password reset link is invalid or has expired. Request a new reset from your administrator.";
} else {
    if (empty($_SESSION['reset_password_csrf_token'])) {
        $_SESSION['reset_password_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['reset_password_csrf_token'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
        if (!isset($_POST['csrf_token']) || !hash_equals($csrf_token, (string)$_POST['csrf_token'])) {
            $message = "Your session security token expired. Please try again.";
        } else {
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($password === '') {
                $message = "Please enter a new password.";
            } elseif (strlen($password) < 6) {
                $message = "Password must be at least 6 characters.";
            } elseif ($password !== $confirm_password) {
                $message = "Passwords do not match.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE user_id = ? AND reset_token = ? AND reset_token_expiry > NOW()");
                    $update->bind_param("sis", $password_hash, $user_id, $token);
                    $update->execute();
                    $updated = $update->affected_rows === 1;
                    $update->close();

                    if ($updated) {
                        $success = "Password reset successfully. You can now sign in with your new password.";
                        unset($_SESSION['reset_password_csrf_token']);
                    } else {
                        $message = "This password reset link is invalid or has expired. Request a new reset from your administrator.";
                    }
                } catch (mysqli_sql_exception $exception) {
                    error_log("Password reset failed: " . $exception->getMessage());
                    $message = "Unable to reset your password right now. Please try again.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | IMS Enterprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        body { min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; }
        .reset-card { width: min(100%, 440px); padding: clamp(1.4rem, 5vw, 2.25rem); background: var(--ims-surface); border: 1px solid var(--ims-border); border-radius: var(--ims-radius-lg); box-shadow: var(--ims-shadow); }
        .reset-brand { display: flex; align-items: center; gap: .7rem; margin-bottom: 1.75rem; color: var(--ims-text); font-weight: 700; }
        .reset-brand i { width: 40px; height: 40px; display: grid; place-items: center; color: #dce5ff; background: rgba(102,132,245,.16); border: 1px solid rgba(102,132,245,.3); border-radius: 11px; }
        .reset-card h1 { margin: 0 0 .45rem; color: var(--ims-text); font-size: 1.45rem; }
        .reset-intro { margin: 0 0 1.5rem; color: var(--ims-muted); font-size: .9rem; line-height: 1.6; }
        .reset-card .form-group { margin-bottom: 1rem; }
        .reset-card label { display: block; margin-bottom: .45rem; font-size: .82rem; font-weight: 600; }
        .reset-card .form-control { width: 100%; min-height: 44px; padding: .7rem .85rem; background: #0b1322; border: 1px solid var(--ims-border); }
        .reset-submit { width: 100%; min-height: 44px; margin-top: .5rem; color: #fff; background: var(--ims-primary); border: 1px solid var(--ims-primary); border-radius: var(--ims-radius-sm); font-weight: 600; }
        .reset-submit:hover { background: var(--ims-primary-hover); }
        .reset-card .message { padding: .8rem .95rem; margin: 0 0 1rem; border: 1px solid rgba(240,113,120,.3); border-radius: var(--ims-radius); color: #ff9a9f; background: rgba(240,113,120,.1); font-size: .86rem; }
        .reset-card .success-message { padding: .8rem .95rem; margin: 0 0 1rem; border: 1px solid rgba(52,196,139,.28); border-radius: var(--ims-radius); color: #78ddb3; background: rgba(52,196,139,.1); font-size: .86rem; }
        .reset-login-link { display: inline-flex; align-items: center; gap: .5rem; margin-top: .25rem; color: #b7c7ff; font-weight: 600; text-decoration: none; }
        .reset-login-link:hover { color: #fff; }
    </style>
    <link rel="stylesheet" href="../assets/user-side.css">
</head>
<body>
    <main class="reset-card">
        <div class="reset-brand"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i><span>IMS Enterprise</span></div>
        <h1>Reset your password</h1>
        <p class="reset-intro">Choose a new password for your account.</p>

        <?php if ($message !== ''): ?>
            <p class="message" role="alert"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <p class="success-message" role="status"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
            <a class="reset-login-link" href="login.php"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Go to Login</a>
        <?php elseif ($user_id): ?>
            <form method="POST" action="reset_password.php?token=<?php echo rawurlencode($token); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="new-password">New Password</label>
                    <input class="form-control" type="password" id="new-password" name="password" minlength="6" autocomplete="new-password" placeholder="Enter a new password" required>
                </div>
                <div class="form-group">
                    <label for="confirm-password">Confirm New Password</label>
                    <input class="form-control" type="password" id="confirm-password" name="confirm_password" minlength="6" autocomplete="new-password" placeholder="Confirm your new password" required>
                </div>
                <button type="submit" name="reset_password" class="reset-submit"><i class="fa-solid fa-key" aria-hidden="true"></i> Reset Password</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
