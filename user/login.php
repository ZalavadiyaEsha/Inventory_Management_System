<?php
/**
 * Inventory & Sales Management System - login.php
 * Secure user login portal with disabled autofill and custom dark theme.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

session_start();
include "../config/db.php";

$message = "";
$message_type = ""; // success or error

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "error";
    } else {
        // Fetch user from database
        $stmt = mysqli_prepare($conn, "SELECT user_id, name, password FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) === 1) {
            mysqli_stmt_bind_result($stmt, $user_id, $name, $hashed_password);
            mysqli_stmt_fetch($stmt);

            if (password_verify($password, $hashed_password)) {
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
                // Set session variables
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                $return_to = (string) ($_SESSION['user_return_to'] ?? '');
                unset($_SESSION['user_return_to']);
                $destination = preg_match('/^(products\.php|product_details\.php\?id=[1-9][0-9]*)$/', $return_to)
                    ? $return_to
                    : 'dashboard.php';
                header("Location: " . $destination);
                exit();
            } else {
                $message = "Invalid email or password.";
                $message_type = "error";
            }
        } else {
            $message = "Invalid email or password.";
            $message_type = "error";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8fafc">
    <title>User Login | IMS Enterprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .user-login-page {
            --login-blue: #2563eb;
            --login-blue-hover: #1d4ed8;
            --login-ink: #0f172a;
            --login-body: #475569;
            --login-muted: #64748b;
            --login-line: #e2e8f0;
            --login-input-line: #cbd5e1;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 28px;
            display: grid;
            place-items: center;
            color: var(--login-ink);
            background: #f8fafc;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .user-login-page *, .user-login-page *::before, .user-login-page *::after { box-sizing: border-box; }
        .user-login-page button, .user-login-page input { font: inherit; }
        .user-login-page a:focus-visible, .user-login-page button:focus-visible, .user-login-page input:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .2);
            outline-offset: 2px;
        }
        .user-login-container {
            width: 100%;
            max-width: 1180px;
            min-height: 680px;
            display: grid;
            grid-template-columns: .95fr 1.05fr;
            overflow: hidden;
            border: 1px solid var(--login-line);
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .08);
        }
        .user-login-brand {
            min-width: 0;
            padding: 54px 52px 30px;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            border-right: 1px solid var(--login-line);
        }
        .user-login-brand-header { display: flex; align-items: center; gap: 13px; }
        .user-login-brand-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #eff6ff;
            color: var(--login-blue);
        }
        .user-login-brand-name { margin: 0; color: var(--login-ink); font-size: 1rem; font-weight: 700; letter-spacing: -.02em; }
        .user-login-brand-content { width: 100%; max-width: 520px; margin: auto 0; padding: 54px 0; }
        .user-login-title { margin: 0 0 16px; color: var(--login-ink); font-size: clamp(2rem, 3.1vw, 2.375rem); font-weight: 700; line-height: 1.15; letter-spacing: -.045em; }
        .user-login-description { margin: 0; max-width: 520px; color: var(--login-muted); font-size: .96rem; line-height: 1.7; }
        .user-login-features { margin-top: 30px; }
        .user-login-feature {
            display: grid;
            grid-template-columns: 38px minmax(0, 1fr);
            gap: 13px;
            align-items: start;
            padding: 17px 0;
            border-bottom: 1px solid var(--login-line);
        }
        .user-login-feature:first-child { border-top: 1px solid var(--login-line); }
        .user-login-feature-icon { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 9px; background: #eff6ff; color: var(--login-blue); }
        .user-login-feature h2 { margin: 0 0 3px; color: var(--login-ink); font-size: .76rem; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; }
        .user-login-feature p { margin: 0; color: var(--login-body); font-size: .84rem; line-height: 1.55; }
        .user-login-footer { color: #94a3b8; font-size: .75rem; }
        .user-login-form-side { min-width: 0; padding: 64px; display: flex; align-items: center; justify-content: center; background: #fff; }
        .user-login-form { width: 100%; max-width: 440px; }
        .user-login-form-header { margin-bottom: 30px; }
        .user-login-form-header h2 { margin: 0; color: var(--login-ink); font-size: 2rem; font-weight: 700; line-height: 1.25; letter-spacing: -.04em; }
        .user-login-form-header p { margin: 8px 0 0; color: var(--login-muted); font-size: .94rem; }
        .user-login-error { display: flex; align-items: center; gap: 9px; margin: 0 0 20px; padding: 12px 14px; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; background: #fef2f2; font-size: .85rem; line-height: 1.5; }
        .user-login-error i { width: 18px; height: 18px; flex: 0 0 auto; }
        .user-login-field { margin-bottom: 21px; }
        .user-login-field label { display: block; margin-bottom: 7px; color: #334155; font-size: .84rem; font-weight: 600; }
        .user-login-input-wrap { position: relative; }
        .user-login-input-icon { position: absolute; top: 50%; left: 15px; width: 18px; height: 18px; transform: translateY(-50%); color: #64748b; pointer-events: none; }
        .user-login-input {
            width: 100%;
            height: 50px;
            padding: 0 43px;
            border: 1px solid var(--login-input-line);
            border-radius: 9px;
            background: #fff;
            color: var(--login-ink);
            font-size: .9rem;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .user-login-input::placeholder { color: #94a3b8; opacity: 1; }
        .user-login-input:focus { border-color: var(--login-blue); outline: 0; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
        .user-login-password-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .user-login-password-header label { margin-bottom: 7px; }
        .user-login-forgot { margin-bottom: 7px; color: var(--login-blue); font-size: .8rem; font-weight: 500; text-decoration: none; }
        .user-login-forgot:hover, .user-login-register a:hover { color: var(--login-blue-hover); text-decoration: underline; text-underline-offset: 3px; }
        .user-login-eye {
            position: absolute;
            top: 50%;
            right: 9px;
            width: 34px;
            height: 34px;
            transform: translateY(-50%);
            display: grid;
            place-items: center;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #64748b;
            cursor: pointer;
        }
        .user-login-eye:hover { background: #f1f5f9; color: #334155; }
        .user-login-eye i { width: 18px; height: 18px; }
        .user-login-button {
            width: 100%;
            height: 50px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border: 0;
            border-radius: 9px;
            color: #fff;
            background: var(--login-blue);
            font-size: .92rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s ease;
        }
        .user-login-button:hover { background: var(--login-blue-hover); }
        .user-login-button i { width: 18px; height: 18px; }
        .user-login-register { margin: 24px 0 0; color: var(--login-muted); font-size: .85rem; text-align: center; }
        .user-login-register a { color: var(--login-blue); font-weight: 600; text-decoration: none; }
        @media (max-width: 900px) {
            .user-login-page { padding: 20px; }
            .user-login-container { min-height: 640px; grid-template-columns: .9fr 1.1fr; }
            .user-login-brand { padding: 38px 30px 24px; }
            .user-login-form-side { padding: 42px 34px; }
        }
        @media (max-width: 700px) {
            .user-login-page { padding: 16px; }
            .user-login-container { min-height: 0; max-width: 520px; grid-template-columns: 1fr; }
            .user-login-form-side { order: -1; padding: 38px 30px 32px; }
            .user-login-form { max-width: 440px; }
            .user-login-brand { padding: 25px 30px 22px; border-right: 0; border-top: 1px solid var(--login-line); }
            .user-login-brand-content { margin: 0; padding: 25px 0 20px; }
            .user-login-title { font-size: 1.8rem; }
            .user-login-features { margin-top: 20px; }
            .user-login-feature { padding: 13px 0; }
            .user-login-footer { margin-top: 4px; }
        }
        @media (max-width: 400px) {
            .user-login-page { padding: 12px; }
            .user-login-form-side { padding: 30px 20px 27px; }
            .user-login-brand { padding: 22px 20px 19px; }
            .user-login-form-header h2 { font-size: 1.75rem; }
        }
        @media (prefers-reduced-motion: reduce) { .user-login-page *, .user-login-page *::before, .user-login-page *::after { transition-duration: .01ms !important; } }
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
<body class="user-login-page">
    <main class="user-login-container">
        <section class="user-login-brand" aria-labelledby="brand-title">
            <header class="user-login-brand-header">
                <span class="user-login-brand-icon" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
                <p class="user-login-brand-name" id="brand-title">IMS Enterprise</p>
            </header>
            <div class="user-login-brand-content">
                <h1 class="user-login-title">Smart Inventory Management</h1>
                <p class="user-login-description">Manage products, stock, suppliers, purchases, and sales from one organized platform. IMS Enterprise keeps essential inventory information structured and accessible for everyday business operations.</p>
                <div class="user-login-features" aria-label="Inventory management features">
                    <article class="user-login-feature"><span class="user-login-feature-icon" aria-hidden="true"><i class="fa-solid fa-box-open"></i></span><div><h2>Product Management</h2><p>Organize products, categories, and pricing.</p></div></article>
                    <article class="user-login-feature"><span class="user-login-feature-icon" aria-hidden="true"><i class="fa-solid fa-layer-group"></i></span><div><h2>Stock Tracking</h2><p>Monitor inventory levels and stock movement.</p></div></article>
                    <article class="user-login-feature"><span class="user-login-feature-icon" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span><div><h2>Sales Management</h2><p>Record sales and keep inventory information updated.</p></div></article>
                </div>
            </div>
            <footer class="user-login-footer">&copy; 2026 IMS Enterprise. All Rights Reserved.</footer>
        </section>

        <section class="user-login-form-side" aria-labelledby="login-title">
            <div class="user-login-form">
                <header class="user-login-form-header">
                    <h2 id="login-title">Welcome back</h2>
                    <p>Sign in to continue to your account.</p>
                </header>
                <?php if (!empty($message)): ?>
                    <div class="user-login-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?php echo htmlspecialchars($message); ?></span></div>
                <?php endif; ?>
                <form method="POST" autocomplete="off">
                    <div class="user-login-field">
                        <label for="email">Email Address</label>
                        <div class="user-login-input-wrap">
                            <i class="user-login-input-icon fa-solid fa-envelope" aria-hidden="true"></i>
                            <input type="email" id="email" name="email" class="user-login-input" placeholder="Enter your email address" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="user-login-field">
                        <div class="user-login-password-header"><label for="password">Password</label><a class="user-login-forgot" href="forgot-password.php">Forgot password?</a></div>
                        <div class="user-login-input-wrap">
                            <i class="user-login-input-icon fa-solid fa-lock" aria-hidden="true"></i>
                            <input type="password" id="password" name="password" class="user-login-input" placeholder="Enter your password" autocomplete="new-password" required>
                            <button type="button" class="user-login-eye" id="passwordToggle" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <button type="submit" name="login" class="user-login-button"><span>Sign In</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="user-login-register">Don't have an account? <a href="register.php">Register</a></p>
            </div>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');
        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
            passwordToggle.innerHTML = `<i class="fa-solid ${showPassword ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
        });
    </script>
</body>
</html>
