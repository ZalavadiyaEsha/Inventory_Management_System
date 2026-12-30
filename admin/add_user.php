<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if (isset($_POST['add_user'])) {

    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    // Backend Validation Checks
    if (empty($name)) {
        $message = "Name is required.";
        $message_type = "error";
    } elseif (empty($email)) {
        $message = "Email is required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } elseif (empty($password)) {
        $message = "Password is required.";
        $message_type = "error";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
        $message_type = "error";
    } else {

        // STEP 1: Check whether email already exists via Prepared Statement
        $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $message = "Email address is already registered.";
            $message_type = "error";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            // STEP 2: Secure Password Hashing
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // STEP 3: Insert User via Prepared Statement
            $insert_stmt = mysqli_prepare(
                $conn, 
                "INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($insert_stmt, "ssss", $name, $email, $hashed_password, $phone);

            if (mysqli_stmt_execute($insert_stmt)) {
                mysqli_stmt_close($insert_stmt);
                $_SESSION['flash_success'] = "User added successfully.";
                header("Location: users.php");
                exit();
            } else {
                $message = "Database Error: Failed to add user.";
                $message_type = "error";
                mysqli_stmt_close($insert_stmt);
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
    <title>Add User | Management Console</title>
    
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
            
            /* Accent Colors */
            --indigo: #6366f1;
            --indigo-hover: #4f46e5;
            --rose: #f43f5e;

            --transition-smooth: cubic-bezier(0.16, 1, 0.3, 1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-main);
            min-height: 100vh;
        }

        .main-wrapper {
            margin-left: 260px; /* Sidebar offset */
            padding: 2.5rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 992px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        /* Page Navigation Header */
        .page-navigation {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .btn-back:hover {
            color: var(--text-main);
            border-color: var(--border-hover);
            transform: translateX(-2px);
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

        /* Alert Styling */
        .alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 2rem;
            max-width: 640px;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.25);
            color: #fca5a5;
        }

        /* Form Card */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            max-width: 640px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        @media (max-width: 640px) {
            .form-group.full-width {
                grid-column: span 1;
            }
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: 0.02em;
        }

        .form-label span {
            color: var(--rose);
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: var(--text-muted);
            pointer-events: none;
            z-index: 2;
        }

        .btn-toggle-pw {
            position: absolute;
            right: 0.75rem;
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 0.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.2s;
        }

        .btn-toggle-pw:hover {
            color: var(--text-main);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.75rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-main);
            font-size: 0.9rem;
            outline: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .form-control:focus {
            border-color: var(--indigo);
            background-color: rgba(255, 255, 255, 0.04);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--indigo), var(--indigo-hover));
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            transition: all 0.25s var(--transition-smooth);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
        }

        .btn-cancel {
            display: inline-flex;
            align-items: center;
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .btn-cancel:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.04);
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

    <!-- Header Navigation -->
    <div class="page-navigation">
        <a href="users.php" class="btn-back" title="Back to Users">
            <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
        </a>
        <div class="page-title">
            <h1>Add New User</h1>
            <p>Create a new customer account or staff profile.</p>
        </div>
    </div>

    <!-- Alert Notification -->
    <?php if ($message != ""): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle" style="width: 20px; height: 20px;"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Container -->
    <div class="form-card">
        <form method="POST" action="add_user.php">
            
            <div class="form-grid">
                
                <!-- NAME -->
                <div class="form-group full-width">
                    <label class="form-label" for="name">Full Name <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="user" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-control" 
                            placeholder="e.g. Alex Morgan" 
                            value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- EMAIL -->
                <div class="form-group full-width">
                    <label class="form-label" for="email">Email Address <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="mail" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control" 
                            placeholder="alex.morgan@example.com" 
                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- PHONE -->
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <div class="input-wrapper">
                        <i data-lucide="phone" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            class="form-control" 
                            placeholder="+1 (555) 000-0000" 
                            value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label class="form-label" for="password">Password <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="lock" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢" 
                            minlength="6"
                            style="padding-right: 2.5rem;"
                            required
                        >
                        <button type="button" class="btn-toggle-pw" id="togglePassword" title="Show/Hide Password">
                            <i data-lucide="eye" id="eyeIcon" style="width: 18px; height: 18px;"></i>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="users.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="add_user" class="btn-submit">
                    <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
                    <span>Create User</span>
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    // Toggle Password Visibility
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePasswordBtn.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // Update Icon
        if (type === 'text') {
            this.innerHTML = '<i data-lucide="eye-off" style="width: 18px; height: 18px;"></i>';
        } else {
            this.innerHTML = '<i data-lucide="eye" style="width: 18px; height: 18px;"></i>';
        }
        lucide.createIcons();
    });
</script>

</body>
</html>