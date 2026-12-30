<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$admin_name = $_SESSION['admin_name'] ?? 'Administrator';
$admin_initial = strtoupper(substr((string)$admin_name, 0, 1));
?>
<header class="top-header-bar">
    <div class="header-context">
        <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-controls="adminSidebar" aria-expanded="false" aria-label="Open navigation menu">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav class="header-breadcrumb" aria-label="Breadcrumb">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span>Admin Console</span>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <strong><?php echo htmlspecialchars(basename($_SERVER['PHP_SELF']) === 'purchase_requests.php' ? 'Purchase Requests' : ucfirst(str_replace(['.php', '_'], ['', ' '], basename($_SERVER['PHP_SELF']))), ENT_QUOTES, 'UTF-8'); ?></strong>
        </nav>
    </div>

    <div class="header-user-menu">
        <a class="header-profile-link" href="profile.php" aria-label="Open admin profile">
            <span class="user-avatar-badge" aria-hidden="true"><?php echo htmlspecialchars($admin_initial, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="header-admin-name"><?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
        <a class="header-logout-link" href="logout.php"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>Logout</span></a>
    </div>
</header>
