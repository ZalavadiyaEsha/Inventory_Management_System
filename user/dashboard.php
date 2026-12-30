<?php
/** Inventory & Sales Management System - user dashboard. */
error_reporting(E_ALL);
ini_set('display_errors', '0');

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
include "../config/db.php";
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$inventory_stmt = $conn->prepare("SELECT COUNT(*) AS total_products, COALESCE(SUM(quantity), 0) AS total_stock FROM products");
$inventory_stmt->execute();
$inventory_summary = $inventory_stmt->get_result()->fetch_assoc();
$inventory_stmt->close();
$total_products = (int)($inventory_summary['total_products'] ?? 0);
$total_stock = (int)($inventory_summary['total_stock'] ?? 0);

$display_name = htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8');
$initial = htmlspecialchars(strtoupper(substr((string)$user_name, 0, 1)), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | IMS Enterprise</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/user-dashboard.css">
    <script src="../assets/ims-navigation.js" defer></script>
</head>
<body class="user-dashboard">
<div class="user-sidebar-backdrop" data-user-sidebar-backdrop hidden></div>
<aside class="dashboard-sidebar" id="userSidebar" aria-label="User navigation">
    <a class="dashboard-brand" href="dashboard.php">
        <span class="dashboard-brand-icon" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
        <span><strong>IMS Enterprise</strong><small>Inventory management</small></span>
    </a>
    <nav class="dashboard-nav">
        <span class="dashboard-nav-label">Main</span>
        <a class="dashboard-sidebar-link is-active" href="dashboard.php" aria-current="page"><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a>
        <a class="dashboard-sidebar-link" href="products.php"><i class="fa-solid fa-box-open"></i><span>Products</span></a>
        <a class="dashboard-sidebar-link" href="orders.php"><i class="fa-solid fa-receipt"></i><span>My Orders</span></a>
        <span class="dashboard-nav-label">Inventory</span>
        <a class="dashboard-sidebar-link" href="stock.php"><i class="fa-solid fa-boxes-stacked"></i><span>Stock</span></a>
        <span class="dashboard-nav-label">Account</span>
        <a class="dashboard-sidebar-link" href="profile.php"><i class="fa-solid fa-user"></i><span>My Profile</span></a>
    </nav>
    <div class="dashboard-sidebar-bottom">
        <a class="dashboard-sidebar-link dashboard-logout" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        <div class="dashboard-sidebar-user"><span class="dashboard-avatar"><?php echo $initial; ?></span><span><strong><?php echo $display_name; ?></strong><small>User account</small></span></div>
    </div>
</aside>

<main class="dashboard-main">
    <header class="dashboard-header">
        <div class="dashboard-header-left">
            <button type="button" class="dashboard-menu-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false" aria-label="Open navigation menu"><i class="fa-solid fa-bars"></i></button>
            <div><span class="dashboard-eyebrow">IMS Enterprise</span><h1>Dashboard</h1></div>
        </div>
        <a class="dashboard-profile" href="profile.php" aria-label="View profile for <?php echo $display_name; ?>">
            <span class="dashboard-avatar"><?php echo $initial; ?></span>
            <span class="dashboard-profile-name"><strong><?php echo $display_name; ?></strong><small>User</small></span>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
        </a>
    </header>

    <div class="dashboard-content">
        <section class="dashboard-welcome">
            <div><p class="dashboard-eyebrow">Overview</p><h2>Welcome back, <?php echo $display_name; ?></h2><p>Here's an overview of your inventory operations.</p></div>
            <a class="dashboard-primary-button" href="products.php"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> View products</a>
        </section>

        <section aria-label="Inventory summary">
            <div class="dashboard-section-heading"><div><h2>Inventory summary</h2><p>Current totals from your inventory records</p></div></div>
            <div class="dashboard-stats-grid">
                <article class="dashboard-stat-card"><span class="dashboard-stat-icon blue"><i class="fa-solid fa-box"></i></span><div><p>Total products</p><strong><?php echo number_format($total_products); ?></strong></div><span class="dashboard-stat-note">Product records</span></article>
                <article class="dashboard-stat-card"><span class="dashboard-stat-icon teal"><i class="fa-solid fa-layer-group"></i></span><div><p>Units in stock</p><strong><?php echo number_format($total_stock); ?></strong></div><span class="dashboard-stat-note">Across all products</span></article>
            </div>
        </section>

        <section aria-label="Quick links">
            <div class="dashboard-section-heading"><div><h2>Quick access</h2><p>Go directly to a workspace</p></div></div>
            <div class="dashboard-actions-grid">
                <a class="dashboard-action-card" href="products.php"><span class="dashboard-action-icon"><i class="fa-solid fa-boxes-stacked"></i></span><span><strong>Products</strong><small>Browse and manage products</small></span><i class="fa-solid fa-arrow-up-right-from-square dashboard-action-arrow"></i></a>
                <a class="dashboard-action-card" href="stock.php"><span class="dashboard-action-icon"><i class="fa-solid fa-layer-group"></i></span><span><strong>Check stock</strong><small>Review current stock levels</small></span><i class="fa-solid fa-arrow-up-right-from-square dashboard-action-arrow"></i></a>
            </div>
        </section>

        <section class="dashboard-overview-card" aria-label="Inventory workspace">
            <div class="dashboard-overview-icon"><i class="fa-solid fa-clipboard-list"></i></div>
            <div><h2>Inventory workspace</h2><p>Use Products and Stock to review the records and quantities currently available in the system.</p></div>
            <a href="stock.php">Open stock <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </section>
        <footer class="dashboard-footer">IMS Enterprise <span>·</span> Inventory management workspace</footer>
    </div>
</main>
</body>
</html>
