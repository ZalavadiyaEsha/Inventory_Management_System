<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$successMsg = "";
$errorMsg = "";

// Handle profile update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if (!empty($name) && !empty($email)) {
        $updateStmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?");
        $updateStmt->bind_param("sssi", $name, $email, $phone, $userId);
        if ($updateStmt->execute()) {
            $successMsg = "Profile updated successfully!";
        } else {
            $errorMsg = "Error updating profile. Please try again.";
        }
        $updateStmt->close();
    } else {
        $errorMsg = "Name and Email cannot be empty.";
    }
}

// Fetch current user details
$userStmt = $conn->prepare("SELECT name, email, phone FROM users WHERE user_id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userRes = $userStmt->get_result()->fetch_assoc();
$userName = $userRes['name'] ?? 'User';
$userEmail = $userRes['email'] ?? '';
$userPhone = $userRes['phone'] ?? '';
$userStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - IMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-body: #0b0f19;
            --sidebar-bg: #0d1322;
            --bg-card: #131b2e;
            --border-color: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --primary: #5865f2;
            --primary-hover: #4752c4;
            --danger: #ef4444;
            --success: #22c55e;
            --badge-bg: rgba(88, 101, 242, 0.1);
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            margin: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1.5rem 1rem;
        }
        .brand-box {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 0.75rem;
            margin-bottom: 2rem;
            color: #fff;
        }
        .brand-icon {
            background: rgba(88, 101, 242, 0.15);
            color: var(--primary);
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            border: 1px solid rgba(88, 101, 242, 0.3);
        }
        .brand-title h3 { margin: 0; font-size: 1rem; font-weight: 700; }
        .brand-title span { font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600; }
        .nav-menu { display: flex; flex-direction: column; gap: 0.35rem; flex-grow: 1; }
        .nav-item {
            display: flex; align-items: center; gap: 0.85rem; padding: 0.75rem 1rem;
            color: var(--text-muted); text-decoration: none; border-radius: 10px; font-size: 0.875rem; font-weight: 500; transition: all 0.2s;
        }
        .nav-item:hover, .nav-item.active { background: var(--primary); color: #ffffff; }
        .nav-item i { font-size: 1rem; width: 20px; text-align: center; }

        .main-content {
            flex-grow: 1; display: flex; flex-direction: column; overflow-y: auto; background: var(--bg-body);
        }
        .top-navbar {
            padding: 1.25rem 2rem; border-bottom: 1px solid var(--border-color);
            display: flex; justify-content: space-between; align-items: center; background: rgba(13, 19, 34, 0.7); backdrop-filter: blur(10px);
        }
        .breadcrumb { font-size: 0.85rem; color: var(--text-muted); display: flex; align-items: center; gap: 0.5rem; }
        .breadcrumb span { color: #fff; font-weight: 600; }
        .user-profile-badge {
            display: flex; align-items: center; gap: 0.75rem; background: var(--bg-card);
            border: 1px solid var(--border-color); padding: 0.4rem 1rem 0.4rem 0.5rem; border-radius: 30px; color: #fff;
        }
        .avatar-circle {
            width: 32px; height: 32px; background: var(--primary); color: #fff;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem;
        }

        .dashboard-body { padding: 2rem; max-width: 1400px; width: 100%; box-sizing: border-box; }
        
        .profile-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2.5rem;
            max-width: 750px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .profile-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            margin-top: 0;
            margin-bottom: 1.75rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .form-control {
            width: 100%;
            background: #0f172a;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.85rem 1rem;
            color: #fff;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 0.5rem;
        }
        .btn-submit:hover {
            background: var(--primary-hover);
        }
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: var(--success);
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--danger);
            padding: 0.75rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
        }
    </style>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <link rel="stylesheet" href="../assets/user-side.css">
</head>
<body>

    <div class="user-sidebar-backdrop" data-user-sidebar-backdrop hidden></div>
    <div class="sidebar user-page-sidebar" id="userSidebar">
        <div>
            <div class="brand-box">
                <div class="brand-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div class="brand-title">
                    <h3>IMS Portal</h3>
                    <span>User Panel</span>
                </div>
            </div>
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                <a href="products.php" class="nav-item"><i class="fa-solid fa-box-open"></i> Products</a>
                <a href="orders.php" class="nav-item"><i class="fa-solid fa-receipt"></i> My Orders</a>
                <a href="stock.php" class="nav-item"><i class="fa-solid fa-boxes-stacked"></i> Stock</a>
                <a href="profile.php" class="nav-item active"><i class="fa-solid fa-user"></i> My Profile</a>
            </div>
        </div>
        <div>
            <a href="logout.php" class="nav-item" style="color: var(--danger); background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.15);">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </div>

    <div class="main-content">
        <div class="top-navbar">
            <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false" aria-label="Open navigation menu"><i class="fa-solid fa-bars" aria-hidden="true"></i><span class="visually-hidden">Open menu</span></button>
            <div class="breadcrumb">
                <i class="fa-solid fa-house"></i> User Console &nbsp;/&nbsp; <span>Profile</span>
            </div>
            <div class="user-profile-badge">
                <div class="avatar-circle"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                <span class="user-name-text"><?php echo htmlspecialchars($userName); ?></span>
            </div>
        </div>

        <div class="dashboard-body">
            <div class="profile-container">
                <h1 class="profile-title">My Profile</h1>

                <?php if (!empty($successMsg)): ?>
                    <div class="alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $successMsg; ?></div>
                <?php endif; ?>

                <?php if (!empty($errorMsg)): ?>
                    <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $errorMsg; ?></div>
                <?php endif; ?>

                <form action="profile.php" method="POST">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($userName); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($userEmail); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($userPhone); ?>">
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fa-solid fa-floppy-disk"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
