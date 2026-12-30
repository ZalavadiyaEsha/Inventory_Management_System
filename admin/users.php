<?php
session_start();

include "../config/db.php";

// Authenticate session access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Safely fetch all registered users
$query = "
    SELECT *
    FROM users
    ORDER BY user_id DESC
";

$result = mysqli_query($conn, $query);

// Pre-calculate statistics for top overview KPI cards
$total_users_count = 0;
$users_with_email = 0;
$users_with_phone = 0;
$report_rows = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $total_users_count++;
        if (!empty($row['email'])) $users_with_email++;
        if (!empty($row['phone'])) $users_with_phone++;
        $report_rows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Admin Console</title>
    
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
            --sky: #0ea5e9;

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

        /* Navigation & Header Controls */
        .page-navigation {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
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

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--indigo);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            padding: 0.65rem 1.25rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s var(--transition-smooth);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        }

        .btn-primary:hover {
            background: var(--indigo-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(99, 102, 241, 0.35);
        }

        /* Alert Notifications */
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

        /* Stats KPI Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(99, 102, 241, 0.12);
            color: var(--indigo);
        }

        .stat-icon.emerald { background: rgba(16, 185, 129, 0.12); color: var(--emerald); }
        .stat-icon.sky { background: rgba(14, 165, 233, 0.12); color: var(--sky); }

        .stat-info .value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .stat-info .label {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Filter Controls Bar */
        .controls-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 260px;
            max-width: 420px;
        }

        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            padding: 0.65rem 1rem 0.65rem 2.75rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            border-color: var(--indigo);
            background: rgba(255, 255, 255, 0.04);
        }

        /* Data Table Styling */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .user-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .user-table td {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        .user-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .badge-id {
            font-family: monospace;
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--indigo);
        }

        .contact-link {
            color: var(--text-main);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .contact-link:hover {
            color: var(--indigo);
            text-decoration: underline;
        }

        .action-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-action:hover {
            color: var(--text-main);
            border-color: var(--border-hover);
        }

        .btn-action.edit:hover {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc;
            border-color: rgba(99, 102, 241, 0.3);
        }

        .btn-action.delete:hover {
            background: rgba(244, 63, 94, 0.15);
            color: #fca5a5;
            border-color: rgba(244, 63, 94, 0.3);
        }

        .text-muted {
            color: var(--text-muted);
            font-style: italic;
        }

        .empty-state {
            text-align: center;
            padding: 3.5rem 1rem;
            color: var(--text-muted);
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

    <!-- Header Section -->
    <div class="page-navigation">
        <div class="page-title">
            <h1>User Accounts</h1>
            <p>Manage customer and system user accounts, profiles, and access settings.</p>
        </div>
        <a href="add_user.php" class="btn-primary">
            <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
            <span>Add User</span>
        </a>
    </div>

    <!-- Notification Banners -->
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

    <!-- Summary KPI Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i data-lucide="users" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_users_count); ?></div>
                <div class="label">Total Registered Users</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon sky">
                <i data-lucide="mail" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($users_with_email); ?></div>
                <div class="label">Email Contactable</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon emerald">
                <i data-lucide="phone-call" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($users_with_phone); ?></div>
                <div class="label">Phone Contactable</div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Controls Bar -->
    <div class="controls-card">
        <div class="search-box">
            <i data-lucide="search" style="width: 18px; height: 18px;"></i>
            <input type="text" id="userSearch" class="search-input" placeholder="Search user by name, email, or phone...">
        </div>
    </div>

    <!-- User Table Container -->
    <div class="table-card">
        <table class="user-table" id="userTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Created At</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($report_rows)): ?>
                    <?php foreach ($report_rows as $row): ?>
                        <tr>
                            <?php $displayId = 'USR-' . str_pad((string) $row['user_id'], 3, '0', STR_PAD_LEFT); ?>
                            <td><span class="badge-id"><?php echo htmlspecialchars($displayId, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['name'] ?? 'N/A'); ?></strong></td>
                            <td>
                                <?php if (!empty($row['email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>" class="contact-link">
                                        <i data-lucide="mail" style="width: 14px; height: 14px;"></i>
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($row['phone']); ?>" class="contact-link">
                                        <i data-lucide="phone" style="width: 14px; height: 14px;"></i>
                                        <?php echo htmlspecialchars($row['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo !empty($row['created_at']) ? date('M d, Y', strtotime($row['created_at'])) : '<span class="text-muted">N/A</span>'; ?>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-group" style="justify-content: flex-end;">
                                    <a href="edit_user.php?id=<?php echo $row['user_id']; ?>" class="btn-action edit" title="Edit User">
                                        <i data-lucide="edit-3" style="width: 15px; height: 15px;"></i>
                                    </a>
                                    <a href="delete_user.php?id=<?php echo $row['user_id']; ?>" class="btn-action delete" title="Delete User" onclick="return confirm('Are you sure you want to delete this user?');">
                                        <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i data-lucide="users" style="width: 32px; height: 32px; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                            <p>No Users Found</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Icon Engine & Table Filter Script -->
<script>
    lucide.createIcons();

    const searchInput = document.getElementById('userSearch');

    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#userTable tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
</script>

</body>
</html>
