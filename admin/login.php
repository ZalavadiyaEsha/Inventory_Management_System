<?php
session_start();
include "../config/db.php";

$message = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT admin_id, name, email, password FROM admins WHERE email = ? LIMIT 1");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($admin = mysqli_fetch_assoc($result)) {
                if (password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['username']);
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_email'] = $admin['email'];

                    header("Location: dashboard.php");
                    exit();
                } else {
                    $message = "Invalid administrator credentials.";
                }
            } else {
                $message = "Invalid administrator credentials.";
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log("Admin login statement preparation failed: " . mysqli_error($conn));
            $message = "Unable to sign in right now. Please try again.";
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
    <title>Admin Portal | IMS Enterprise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { color-scheme: light; font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #0f172a; background: #f8fafc; }
        * { box-sizing: border-box; }
        .admin-login-page { min-height: 100vh; min-height: 100dvh; margin: 0; padding: 32px 20px; display: grid; place-items: center; background: #f8fafc; color: #0f172a; font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .admin-login-container { width: 100%; max-width: 1180px; min-height: 680px; display: grid; grid-template-columns: 1fr 1fr; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; box-shadow: 0 20px 50px rgba(15,23,42,.08); }
        .admin-login-info { min-width: 0; display: flex; flex-direction: column; padding: 50px 52px 28px; color: #0f172a; background: #f8fafc; border-right: 1px solid #e2e8f0; }
        .admin-login-brand { display: flex; align-items: center; gap: 13px; }
        .admin-login-brand-icon { width: 48px; height: 48px; flex: 0 0 48px; display: grid; place-items: center; border-radius: 12px; color: #2563eb; background: #eff6ff; font-size: 18px; }
        .admin-login-brand-name { margin: 0; color: #0f172a; font-size: 16px; font-weight: 700; letter-spacing: -.02em; }
        .admin-login-brand-caption { margin: 3px 0 0; color: #64748b; font-size: 12px; }
        .admin-login-info-content { width: 100%; max-width: 520px; margin: auto 0; padding: 35px 0; }
        .admin-login-info-title { max-width: 440px; margin: 0 0 16px; color: #0f172a; font-size: 34px; font-weight: 700; line-height: 1.15; letter-spacing: -.04em; }
        .admin-login-info-description { max-width: 520px; margin: 0; color: #64748b; font-size: 15px; line-height: 1.7; }
        .admin-login-features { margin-top: 25px; }
        .admin-login-features-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
        .admin-login-feature { display: grid; grid-template-columns: 38px minmax(0, 1fr); gap: 13px; align-items: start; padding: 13px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; }
        .admin-login-feature-icon { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 9px; color: #2563eb; background: #eff6ff; font-size: 14px; }
        .admin-login-feature strong { display: block; margin: 1px 0 3px; color: #0f172a; font-size: 12px; font-weight: 700; letter-spacing: .035em; text-transform: uppercase; }
        .admin-login-feature span { display: block; color: #475569; font-size: 12px; line-height: 1.5; }
        .admin-login-footer { margin-top: 0; color: #94a3b8; font-size: 12px; }
        .admin-login-form-section { min-width: 0; display: flex; align-items: center; justify-content: center; padding: 52px; background: #fff; }
        .admin-login-form-content { width: 100%; max-width: 420px; }
        .admin-login-heading { margin-bottom: 30px; }
        .admin-login-title { margin: 0; color: #0f172a; font-size: 32px; font-weight: 700; line-height: 1.25; letter-spacing: -.04em; }
        .admin-login-description { margin: 8px 0 0; color: #64748b; font-size: 14px; line-height: 1.6; }
        .admin-login-alert { margin: 0 0 18px; padding: 10px 12px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #b91c1c; font-size: 13px; line-height: 1.5; }
        .admin-login-field { margin-bottom: 21px; }
        .admin-login-field label { display: block; margin-bottom: 7px; color: #334155; font-size: 13px; font-weight: 600; }
        .admin-login-input-wrap { position: relative; }
        .admin-login-input-icon { position: absolute; top: 50%; left: 15px; transform: translateY(-50%); color: #64748b; font-size: 14px; pointer-events: none; }
        .admin-login-input { width: 100%; height: 50px; padding: 0 44px; border: 1px solid #cbd5e1; border-radius: 9px; outline: none; background: #fff; color: #0f172a; font: inherit; font-size: 13px; transition: border-color .15s, box-shadow .15s; }
        .admin-login-input::placeholder { color: #94a3b8; opacity: 1; }
        .admin-login-input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.10); }
        .admin-login-eye { position: absolute; top: 50%; right: 9px; width: 34px; height: 34px; transform: translateY(-50%); display: grid; place-items: center; border: 0; border-radius: 6px; background: transparent; color: #64748b; cursor: pointer; }
        .admin-login-eye:hover { background: #f1f5f9; color: #334155; }
        .admin-login-eye:focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }
        .admin-login-button { width: 100%; height: 50px; margin-top: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 9px; border: 0; border-radius: 9px; background: #2563eb; color: #fff; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; transition: background .15s; }
        .admin-login-button:hover { background: #1d4ed8; }
        .admin-login-button:focus-visible { outline: 3px solid rgba(37,99,235,.22); outline-offset: 2px; }
        .admin-login-security { margin-top: 24px; padding-top: 18px; display: flex; align-items: flex-start; gap: 10px; border-top: 1px solid #e2e8f0; }
        .admin-login-security > i { margin-top: 2px; color: #64748b; font-size: 14px; }
        .admin-login-security strong { display: block; color: #475569; font-size: 12px; font-weight: 600; }
        .admin-login-security span { display: block; margin-top: 4px; color: #94a3b8; font-size: 12px; line-height: 1.5; }
        @media (max-width: 900px) { .admin-login-page { padding: 20px; } .admin-login-container { min-height: 640px; } .admin-login-info { padding: 38px 30px 24px; } .admin-login-form-section { padding: 42px 34px; } .admin-login-info-content { padding: 28px 0; } .admin-login-info-title { font-size: 32px; } }
        @media (max-width: 700px) { .admin-login-page { padding: 16px; place-items: start center; } .admin-login-container { min-height: 0; max-width: 520px; grid-template-columns: 1fr; } .admin-login-info { padding: 25px 30px 22px; border-right: 0; border-bottom: 1px solid #e2e8f0; } .admin-login-info-content { margin: 0; padding: 25px 0 20px; } .admin-login-info-title { font-size: 29px; } .admin-login-features { margin-top: 20px; } .admin-login-feature { padding: 12px 0; border-width: 0 0 1px; border-radius: 0; background: transparent; } .admin-login-feature:first-child { border-top: 1px solid #e2e8f0; padding-top: 13px; } .admin-login-feature-icon { width: 36px; height: 36px; } .admin-login-footer { margin-top: 4px; } .admin-login-form-section { padding: 38px 30px 36px; } .admin-login-heading { margin-bottom: 25px; } }
        @media (max-width: 400px) { .admin-login-page { padding: 12px; } .admin-login-info { padding: 22px 20px 19px; } .admin-login-form-section { padding: 30px 20px 27px; } .admin-login-title { font-size: 28px; } }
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
<body class="admin-login-page">
    <main class="admin-login-container">
        <section class="admin-login-info" aria-labelledby="admin-info-title">
            <header class="admin-login-brand">
                <div class="admin-login-brand-icon" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div>
                    <p class="admin-login-brand-name">IMS Enterprise</p>
                    <p class="admin-login-brand-caption">Administration Portal</p>
                </div>
            </header>
            <div class="admin-login-info-content">
                <h1 class="admin-login-info-title" id="admin-info-title">Smart Inventory<br>Administration</h1>
                <p class="admin-login-info-description">Manage products, stock, suppliers, purchases, sales, and reports from one centralized administration platform designed for efficient inventory operations.</p>

                <section class="admin-login-features" aria-label="Administration features">
                <ul class="admin-login-features-list">
                    <li class="admin-login-feature"><i class="admin-login-feature-icon fa-solid fa-box" aria-hidden="true"></i><div><strong>Product Management</strong><span>Manage products, categories, and pricing efficiently.</span></div></li>
                    <li class="admin-login-feature"><i class="admin-login-feature-icon fa-solid fa-layer-group" aria-hidden="true"></i><div><strong>Stock &amp; Inventory</strong><span>Monitor stock levels and inventory movement.</span></div></li>
                    <li class="admin-login-feature"><i class="admin-login-feature-icon fa-solid fa-chart-line" aria-hidden="true"></i><div><strong>Sales &amp; Reports</strong><span>Manage sales activity and review inventory information.</span></div></li>
                </ul>
                </section>
            </div>
            <footer class="admin-login-footer">&copy; 2026 IMS Enterprise. All Rights Reserved.</footer>
        </section>

        <section class="admin-login-form-section" aria-labelledby="login-title">
            <div class="admin-login-form-content">
                <div class="admin-login-heading">
                    <h2 class="admin-login-title" id="login-title">Welcome to Administration</h2>
                    <p class="admin-login-description">Sign in with your administrator credentials to access the inventory management workspace.</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="admin-login-alert" role="alert"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form class="admin-login-form" method="POST" autocomplete="off">
                    <div class="admin-login-field">
                        <label for="email">Email Address</label>
                        <div class="admin-login-input-wrap">
                            <i class="fa-regular fa-envelope admin-login-input-icon" aria-hidden="true"></i>
                            <input type="email" id="email" name="email" class="admin-login-input" placeholder="Enter your administrator email" autocomplete="off" required>
                        </div>
                    </div>

                    <div class="admin-login-field">
                        <label for="password">Password</label>
                        <div class="admin-login-input-wrap">
                            <i class="fa-solid fa-lock admin-login-input-icon" aria-hidden="true"></i>
                            <input type="password" id="password" name="password" class="admin-login-input" placeholder="Enter your password" autocomplete="new-password" required>
                            <button class="admin-login-eye" type="button" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" name="login" class="admin-login-button">
                        <span>Sign In to Admin Portal</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="admin-login-security">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <div>
                        <strong>Authorized administrators only.</strong>
                        <span>Access to this area is restricted to users with administrative permissions.</span>
                    </div>
                </div>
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
            passwordToggle.innerHTML = `<i class="fa-regular ${showPassword ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
        });
    </script>
</body>
</html>
