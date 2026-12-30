<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) {
    header("Location: users.php");
    exit();
}

if (empty($_SESSION['edit_user_csrf_token'])) {
    $_SESSION['edit_user_csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['edit_user_csrf_token'];
$message = '';
$message_type = 'error';

$stmt = $conn->prepare("SELECT user_id, name, email, phone FROM users WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: users.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrf_token, (string)$_POST['csrf_token'])) {
        $message = "Your session security token expired. Please try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || mb_strlen($name) > 100) {
            $message = "Enter a name of 1 to 100 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $message = "Enter a valid email address (up to 100 characters).";
        } elseif (strlen($phone) > 20) {
            $message = "Phone number must be 20 characters or fewer.";
        } elseif ($password !== '' && strlen($password) < 8) {
            $message = "A new password must be at least 8 characters long.";
        } else {
            $duplicate = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1");
            $duplicate->bind_param("si", $email, $user_id);
            $duplicate->execute();
            $email_in_use = (bool)$duplicate->get_result()->fetch_assoc();
            $duplicate->close();

            if ($email_in_use) {
                $message = "Email address is already registered to another user.";
            } else {
                if ($password !== '') {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE user_id = ?");
                    $update->bind_param("ssssi", $name, $email, $phone, $password_hash, $user_id);
                } else {
                    $update = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?");
                    $update->bind_param("sssi", $name, $email, $phone, $user_id);
                }

                try {
                    $update->execute();
                    $update->close();
                    header("Location: users.php");
                    exit();
                } catch (mysqli_sql_exception $exception) {
                    error_log("Admin user update failed: " . $exception->getMessage());
                    $update->close();
                    $message = "Unable to save user changes right now. Please try again.";
                }
            }
        }

        $user['name'] = $name ?? $user['name'];
        $user['email'] = $email ?? $user['email'];
        $user['phone'] = $phone ?? $user['phone'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/admin-panel.css">
    <script src="../assets/ims-navigation.js" defer></script>
</head>
<body>
<?php
include "../includes/admin_header.php";
include "../includes/admin_sidebar.php";
?>
<main class="main-wrapper">
    <header class="page-header">
        <div>
            <h1>Edit User</h1>
            <p>Update account details and, if needed, set a new password.</p>
        </div>
        <a href="users.php" class="btn-cancel"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Users</a>
    </header>

    <?php if ($message !== ''): ?>
        <div class="alert-error" role="alert"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <section class="card edit-user-card">
        <div class="card-header">
            <h2><i class="fa-solid fa-user-pen" aria-hidden="true"></i> User details</h2>
        </div>
        <form method="POST" action="edit_user.php?id=<?php echo (int)$user_id; ?>" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label for="edit-name">Full Name</label>
                <input class="form-input" type="text" id="edit-name" name="name" maxlength="100" value="<?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div class="form-group">
                <label for="edit-email">Email Address</label>
                <input class="form-input" type="email" id="edit-email" name="email" maxlength="100" value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div class="form-group">
                <label for="edit-phone">Phone Number</label>
                <input class="form-input" type="tel" id="edit-phone" name="phone" maxlength="20" value="<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="edit-password">New Password <span class="optional-label">(optional)</span></label>
                <input class="form-input" type="password" id="edit-password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep the current password">
            </div>
            <div class="form-actions">
                <button type="submit" name="update_user" class="btn-submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Changes</button>
                <a href="users.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
