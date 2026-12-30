<?php
session_start();

include "../config/db.php";

// Authenticate session access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
if (!filter_var($admin_id, FILTER_VALIDATE_INT) || (int)$admin_id < 1) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$admin_id = (int)$admin_id;

if (empty($_SESSION['profile_csrf_token'])) {
    $_SESSION['profile_csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['profile_csrf_token'];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrf_token, (string)$_POST['csrf_token'])) {
        $_SESSION['error'] = "Your session security token expired. Please try again.";
        header("Location: profile.php");
        exit();
    }

    // Action 1: Update Profile Details
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '' || $email === '') {
            $_SESSION['error'] = "Full name and email address are required.";
        } elseif (mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Enter a valid name and email address.";
        } elseif (strlen($phone) > 15 || ($phone !== '' && !preg_match('/^[0-9+().\\s-]+$/', $phone))) {
            $_SESSION['error'] = "Enter a valid phone number (up to 15 characters).";
        } else {
            $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE email = ? AND admin_id <> ? LIMIT 1");
            $stmt->bind_param("si", $email, $admin_id);
            $stmt->execute();
            $duplicate = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($duplicate) {
                $_SESSION['error'] = "Email address is already in use.";
            } else {
                $phone_value = $phone === '' ? null : $phone;
                $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, phone = ? WHERE admin_id = ?");
                $stmt->bind_param("sssi", $name, $email, $phone_value, $admin_id);

                if ($stmt->execute()) {
                    $_SESSION['admin_name'] = $name;
                    $_SESSION['admin_email'] = $email;
                    $_SESSION['success'] = "Account details updated successfully.";
                } elseif ($stmt->errno === 1062) {
                    $_SESSION['error'] = "Email address is already in use.";
                } else {
                    error_log("Admin profile update failed: " . $stmt->error);
                    $_SESSION['error'] = "Unable to update account details. Please try again.";
                }
                $stmt->close();
            }
        }
        header("Location: profile.php");
        exit();
    }

    // Action 2: Change Password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $_SESSION['error'] = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $_SESSION['error'] = "New password must be at least 8 characters long.";
        } else {
            $stmt = $conn->prepare("SELECT password FROM admins WHERE admin_id = ? LIMIT 1");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $user_data = $res->fetch_assoc();
            $stmt->close();

            if ($user_data && password_verify($current_password, $user_data['password'])) {
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pw = $conn->prepare("UPDATE admins SET password = ? WHERE admin_id = ?");
                $update_pw->bind_param("si", $new_hashed_password, $admin_id);

                if ($update_pw->execute()) {
                    $_SESSION['success'] = "Password updated successfully.";
                } else {
                    error_log("Admin password update failed: " . $update_pw->error);
                    $_SESSION['error'] = "Unable to update password. Please try again.";
                }
                $update_pw->close();
            } else {
                $_SESSION['error'] = "Current password is incorrect.";
            }
        }
        header("Location: profile.php");
        exit();
    }
}

// Fetch Current Admin Profile Data
$stmt = $conn->prepare("SELECT admin_id, name, email, phone FROM admins WHERE admin_id = ? LIMIT 1");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$current_user) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$_SESSION['admin_name'] = $current_user['name'];
$_SESSION['admin_email'] = $current_user['email'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Profile | Admin Console</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        :root {
            --bg-primary: #0b0f19;
            --bg-card: #151c2c;
            --border-color: rgba(255, 255, 255, 0.08);
            --border-hover: rgba(255, 255, 255, 0.18);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            
            --indigo: #6366f1;
            --indigo-hover: #4f46e5;
            --emerald: #10b981;
            --rose: #f43f5e;

            --transition-smooth: cubic-bezier(0.16, 1, 0.3, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-main);
            min-height: 100vh;
        }

        .main-wrapper {
            margin-left: 260px;
            padding: 2.5rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 992px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        .page-navigation {
            margin-bottom: 2rem;
        }

        .page-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-title p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 0.1rem;
        }

        .alert-banner {
            padding: 0.85rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #6ee7b7;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.25);
            color: #fca5a5;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 1.5rem;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.75rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .card-header h2 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            border-color: var(--indigo);
            background: rgba(255, 255, 255, 0.04);
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            background: var(--indigo);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s var(--transition-smooth);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            margin-top: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--indigo-hover);
            transform: translateY(-1px);
        }
    </style>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/admin-panel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
</head>
<body>
<?php
include "../includes/admin_header.php";
include "../includes/admin_sidebar.php";
?>

<div class="main-wrapper">

    <div class="page-navigation">
        <div class="page-title">
            <h1>Admin Profile</h1>
            <p>Update your personal info, account settings, and passkeys.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert-banner alert-success">
            <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
            <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert-banner alert-error">
            <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
            <span><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        
        <!-- Form 1: General Profile Info -->
        <div class="card">
            <div class="card-header">
                <i data-lucide="user" style="color: var(--indigo); width: 20px; height: 20px;"></i>
                <h2>Personal Details</h2>
            </div>
            
            <form action="profile.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" maxlength="100" value="<?php echo htmlspecialchars($current_user['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" maxlength="100" value="<?php echo htmlspecialchars($current_user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-input" maxlength="15" value="<?php echo htmlspecialchars($current_user['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <button type="submit" name="update_profile" class="btn-primary">
                    <i data-lucide="save" style="width: 18px; height: 18px;"></i>
                    <span>Save Account Details</span>
                </button>
            </form>
        </div>

        <!-- Form 2: Password Management -->
        <div class="card" id="password-settings">
            <div class="card-header">
                <i data-lucide="lock" style="color: var(--indigo); width: 20px; height: 20px;"></i>
                <h2>Security Settings</h2>
            </div>

            <form action="profile.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-input" required>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-input" minlength="8" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                </div>

                <button type="submit" name="change_password" class="btn-primary">
                    <i data-lucide="key" style="width: 18px; height: 18px;"></i>
                    <span>Update Password</span>
                </button>
            </form>
        </div>

    </div>

</div>

<script>
    lucide.createIcons();
</script>

</body>
</html>
