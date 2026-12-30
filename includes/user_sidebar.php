<?php
/**
 * Sidebar Component for User Panel
 * File: includes/user_sidebar.php
 */
?>
<style>
    .sidebar {
        width: 260px;
        background-color: #111827;
        border-right: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        flex-direction: column;
        height: 100vh;
        position: sticky;
        top: 0;
        flex-shrink: 0;
    }

    .sidebar-brand {
        padding: 1.75rem 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .sidebar-brand h2 {
        font-size: 1.15rem;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: 0.05em;
    }

    .sidebar-brand span {
        font-size: 0.7rem;
        font-weight: 600;
        color: #818cf8;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        display: block;
        margin-top: 0.2rem;
    }

    .sidebar-menu {
        list-style: none;
        padding: 1.5rem 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        flex-grow: 1;
        overflow-y: auto;
    }

    .sidebar-menu li a {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 0.85rem 1rem;
        color: #94a3b8;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
        border-radius: 10px;
        transition: all 0.2s ease;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
        background: rgba(91, 98, 244, 0.12);
        color: #818cf8;
    }

    .sidebar-menu li a.logout-btn {
        color: #f87171;
    }

    .sidebar-menu li a.logout-btn:hover {
        background: rgba(248, 113, 113, 0.1);
        color: #ef4444;
    }
</style>

<?php $user_sidebar_page = basename($_SERVER['PHP_SELF']); ?>
<div class="user-sidebar-backdrop" data-user-sidebar-backdrop hidden></div>
<aside class="sidebar user-shared-sidebar" id="userSidebar" aria-label="User navigation">
    <div class="sidebar-brand">
        <i class="sidebar-brand-icon fa-solid fa-boxes-stacked" aria-hidden="true"></i>
        <h2>IMS PORTAL</h2>
        <span>User Panel</span>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" <?php echo $user_sidebar_page === 'dashboard.php' ? 'class="active" aria-current="page"' : ''; ?>>
                <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                Dashboard
            </a>
        </li>
        <li>
            <a href="products.php" <?php echo $user_sidebar_page === 'products.php' ? 'class="active" aria-current="page"' : ''; ?>>
                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                Products
            </a>
        </li>
        <li>
            <a href="orders.php" <?php echo $user_sidebar_page === 'orders.php' ? 'class="active" aria-current="page"' : ''; ?>>
                <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                My Orders
            </a>
        </li>
        <li>
            <a href="stock.php" <?php echo $user_sidebar_page === 'stock.php' ? 'class="active" aria-current="page"' : ''; ?>>
                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                Stock
            </a>
        </li>
        <li>
            <a href="profile.php" <?php echo $user_sidebar_page === 'profile.php' ? 'class="active" aria-current="page"' : ''; ?>>
                <i class="fa-solid fa-user" aria-hidden="true"></i>
                Profile
            </a>
        </li>
        <li style="margin-top: auto;">
            <a href="logout.php" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                Logout
            </a>
        </li>
    </ul>
</aside>
