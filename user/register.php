<?php
/**
 * Inventory & Sales Management System - register.php
 * Secure user registration portal with dark theme matching the admin UI.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

session_start();
include "../config/db.php";

$message = "";
$message_type = ""; // success or error

if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = "Please fill in all fields.";
        $message_type = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";
    } else {
        // Check if email already exists
        $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $message = "Email address is already registered.";
            $message_type = "error";
        } else {
            mysqli_stmt_close($check_stmt);

            // Hash the password securely
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user into database
            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashed_password);
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Registration successful! You can now sign in.";
                    $message_type = "success";
                } else {
                    error_log("User registration failed: " . mysqli_error($conn));
                    $message = "Unable to create your account right now. Please try again.";
                    $message_type = "error";
                }
                mysqli_stmt_close($stmt);
            } else {
                error_log("User registration statement preparation failed: " . mysqli_error($conn));
                $message = "Unable to create your account right now. Please try again.";
                $message_type = "error";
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
    <meta name="theme-color" content="#f8fafc">
    <title>Create Account | IMS Enterprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .register-page {
            --register-blue: #2563eb;
            --register-blue-hover: #1d4ed8;
            --register-ink: #0f172a;
            --register-body: #475569;
            --register-muted: #64748b;
            --register-border: #e2e8f0;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 24px;
            display: grid;
            place-items: center;
            color: var(--register-ink);
            background: #f8fafc;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .register-page *, .register-page *::before, .register-page *::after { box-sizing: border-box; }
        .register-page button, .register-page input { font: inherit; }
        .register-page a:focus-visible, .register-page button:focus-visible, .register-page input:focus-visible { outline: 3px solid rgba(37, 99, 235, .2); outline-offset: 2px; }
        .register-container {
            width: 100%;
            max-width: 1080px;
            min-height: 620px;
            display: grid;
            grid-template-columns: 42% 58%;
            overflow: hidden;
            border: 1px solid var(--register-border);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .08);
        }
        .register-brand {
            min-width: 0;
            padding: 45px 40px 27px;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            border-right: 1px solid var(--register-border);
        }
        .register-brand-header { display: flex; align-items: center; gap: 12px; }
        .register-brand-icon { width: 48px; height: 48px; flex: 0 0 48px; display: grid; place-items: center; border-radius: 12px; background: #eff6ff; color: var(--register-blue); }
        .register-brand-name { margin: 0; color: var(--register-ink); font-size: 1rem; font-weight: 700; letter-spacing: -.02em; }
        .register-brand-content { width: 100%; max-width: 390px; margin: auto 0; padding: 34px 0; }
        .register-brand-content h1 { margin: 0 0 13px; color: var(--register-ink); font-size: 1.875rem; font-weight: 700; line-height: 1.15; letter-spacing: -.04em; }
        .register-brand-content > p { margin: 0; color: var(--register-muted); font-size: .9rem; line-height: 1.65; }
        .register-features { margin-top: 25px; }
        .register-feature { display: grid; grid-template-columns: 36px minmax(0, 1fr); align-items: start; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--register-border); }
        .register-feature:first-child { border-top: 1px solid var(--register-border); }
        .register-feature-icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 9px; background: #eff6ff; color: var(--register-blue); }
        .register-feature h2 { margin: 0 0 3px; color: var(--register-ink); font-size: .86rem; font-weight: 600; }
        .register-feature p { margin: 0; color: var(--register-body); font-size: .78rem; line-height: 1.5; }
        .register-footer { color: #94a3b8; font-size: .75rem; }
        .register-form-side { min-width: 0; padding: 34px 38px; display: flex; align-items: center; justify-content: center; background: #fff; }
        .register-form { width: 100%; max-width: 420px; }
        .register-form-header { margin-bottom: 21px; }
        .register-form-header h1 { margin: 0; color: var(--register-ink); font-size: 1.625rem; font-weight: 700; line-height: 1.25; letter-spacing: -.035em; }
        .register-form-header p { margin: 6px 0 0; color: var(--register-muted); font-size: .82rem; }
        .register-alert { display: flex; align-items: center; gap: 9px; margin: 0 0 14px; padding: 10px 12px; border-radius: 8px; font-size: .78rem; line-height: 1.45; }
        .register-alert i { width: 17px; height: 17px; flex: 0 0 auto; }
        .register-alert-error { border: 1px solid #fecaca; color: #b91c1c; background: #fef2f2; }
        .register-alert-success { border: 1px solid #bbf7d0; color: #166534; background: #f0fdf4; }
        .register-form-group { margin-bottom: 15px; }
        .register-form-group label { display: block; margin-bottom: 7px; color: #334155; font-size: .69rem; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; }
        .register-input-wrap { position: relative; }
        .register-input-icon { position: absolute; top: 50%; left: 13px; width: 17px; height: 17px; transform: translateY(-50%); color: #64748b; pointer-events: none; }
        .register-form-input { width: 100%; height: 46px; padding: 0 43px 0 40px; border: 1px solid #cbd5e1; border-radius: 8px; color: var(--register-ink); background: #fff; font-size: .83rem; transition: border-color .15s ease, box-shadow .15s ease; }
        .register-form-input::placeholder { color: #94a3b8; opacity: 1; }
        .register-form-input:focus { outline: 0; border-color: var(--register-blue); box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
        .register-password-toggle { position: absolute; top: 50%; right: 7px; width: 32px; height: 32px; transform: translateY(-50%); display: grid; place-items: center; border: 0; border-radius: 7px; color: #64748b; background: transparent; cursor: pointer; }
        .register-password-toggle:hover { color: #334155; background: #f1f5f9; }
        .register-password-toggle i { width: 17px; height: 17px; }
        .register-button { width: 100%; height: 46px; margin-top: 5px; display: flex; align-items: center; justify-content: center; gap: 9px; border: 0; border-radius: 8px; color: #fff; background: var(--register-blue); font-size: .88rem; font-weight: 600; cursor: pointer; transition: background .15s ease; }
        .register-button:hover { background: var(--register-blue-hover); }
        .register-button i { width: 17px; height: 17px; }
        .register-login-link { margin: 17px 0 0; color: var(--register-muted); font-size: .82rem; text-align: center; }
        .register-login-link a { color: var(--register-blue); font-weight: 600; text-decoration: none; }
        .register-login-link a:hover { color: var(--register-blue-hover); text-decoration: underline; text-underline-offset: 3px; }
        @media (max-width: 900px) {
            .register-page { padding: 18px; }
            .register-container { min-height: 600px; }
            .register-brand { padding: 34px 26px 23px; }
            .register-form-side { padding: 30px 25px; }
            .register-brand-content h1 { font-size: 1.7rem; }
        }
        @media (max-width: 700px) {
            .register-page { padding: 12px; }
            .register-container { width: 100%; max-width: 520px; min-height: 0; grid-template-columns: 1fr; border-radius: 14px; }
            .register-brand { padding: 24px 25px 20px; border-right: 0; border-bottom: 1px solid var(--register-border); }
            .register-brand-content { margin: 0; padding: 20px 0 16px; }
            .register-brand-content h1 { font-size: 1.55rem; }
            .register-features { margin-top: 17px; }
            .register-feature { padding: 11px 0; }
            .register-footer { margin-top: 3px; }
            .register-form-side { padding: 27px 25px 30px; }
        }
        @media (max-width: 400px) {
            .register-brand { padding-inline: 19px; }
            .register-form-side { padding-inline: 19px; }
        }
        @media (prefers-reduced-motion: reduce) { .register-page *, .register-page *::before, .register-page *::after { transition-duration: .01ms !important; } }
    </style>
<style>
body { font-weight: 500; }
body :is(p, .subtitle, .description, .security-message, .existing-account) { font-weight: 500; }
body :is(h1, .login-title, .register-form-header h1) { font-weight: 700; }
body :is(label, .form-label) { font-weight: 600; }
body :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) { font-weight: 500; }
body :is(input, textarea)::placeholder { font-weight: 400; }
body :is(button, .button, .login-button, .register-button) { font-weight: 600; }
</style><style>
body { font-weight: 500 !important; }
body :is(h1, h2, .user-login-title, .admin-login-title, .register-form-header h1) { font-weight: 800 !important; }
body :is(p, .subtitle, .description, .security-message, .existing-account) { font-weight: 500 !important; }
body :is(label, .form-label) { font-weight: 700 !important; }
body :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) { font-weight: 500 !important; }
body :is(input, textarea)::placeholder { font-weight: 400 !important; }
body :is(button, .button, .user-login-button, .admin-login-button, .register-button) { font-weight: 700 !important; }
</style></head>
<body class="register-page">
    <main class="register-container">
        <section class="register-brand" aria-labelledby="register-brand-title">
            <header class="register-brand-header">
                <span class="register-brand-icon" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
                <p class="register-brand-name" id="register-brand-title">IMS Enterprise</p>
            </header>
            <div class="register-brand-content">
                <h1>Create Your Account</h1>
                <p>Join the inventory platform to manage products, stock movements, and business operations efficiently.</p>
                <div class="register-features" aria-label="Account and inventory features">
                    <article class="register-feature"><span class="register-feature-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span><div><h2>Secure Account</h2><p>Protected access to your inventory account.</p></div></article>
                    <article class="register-feature"><span class="register-feature-icon" aria-hidden="true"><i class="fa-solid fa-box-open"></i></span><div><h2>Inventory Access</h2><p>Access products, stock, and sales information.</p></div></article>
                    <article class="register-feature"><span class="register-feature-icon" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span><div><h2>Organized Operations</h2><p>Keep everyday inventory workflows together.</p></div></article>
                </div>
            </div>
            <footer class="register-footer">&copy; 2026 IMS Enterprise. All Rights Reserved.</footer>
        </section>

        <section class="register-form-side" aria-labelledby="register-form-title">
            <div class="register-form">
                <header class="register-form-header"><h1 id="register-form-title">Create Your Account</h1><p>Create your account credentials to get started.</p></header>
                <?php if (!empty($message)): ?>
                    <div class="register-alert <?php echo ($message_type === 'success') ? 'register-alert-success' : 'register-alert-error'; ?>" role="status">
                        <i class="fa-solid <?php echo ($message_type === 'success') ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>
                <form method="POST" autocomplete="off">
                    <div class="register-form-group"><label for="name">Full Name</label><div class="register-input-wrap"><i class="register-input-icon fa-solid fa-user" aria-hidden="true"></i><input type="text" id="name" name="name" class="register-form-input" placeholder="Enter your full name" required></div></div>
                    <div class="register-form-group"><label for="email">Email Address</label><div class="register-input-wrap"><i class="register-input-icon fa-solid fa-envelope" aria-hidden="true"></i><input type="email" id="email" name="email" class="register-form-input" placeholder="Enter your email" required></div></div>
                    <div class="register-form-group"><label for="password">Password</label><div class="register-input-wrap"><i class="register-input-icon fa-solid fa-lock" aria-hidden="true"></i><input type="password" id="password" name="password" class="register-form-input" placeholder="Create a password" required><button class="register-password-toggle" type="button" data-password-target="password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button></div></div>
                    <div class="register-form-group"><label for="confirm_password">Confirm Password</label><div class="register-input-wrap"><i class="register-input-icon fa-solid fa-lock" aria-hidden="true"></i><input type="password" id="confirm_password" name="confirm_password" class="register-form-input" placeholder="Confirm your password" required><button class="register-password-toggle" type="button" data-password-target="confirm_password" aria-label="Show confirm password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button></div></div>
                    <button type="submit" name="register" class="register-button"><span>Create Account</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="register-login-link">Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </section>
    </main>
    <script>
        document.querySelectorAll('.register-password-toggle').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = document.getElementById(toggle.dataset.passwordTarget);
                const showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(showPassword));
                toggle.setAttribute('aria-label', showPassword ? 'Hide password' : `Show ${toggle.dataset.passwordTarget === 'password' ? 'password' : 'confirm password'}`);
                toggle.innerHTML = `<i class="fa-solid ${showPassword ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
            });
        });
    </script>
</body>
</html>
