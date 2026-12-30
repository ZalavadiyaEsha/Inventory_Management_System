<?php
$current_page = basename($_SERVER['PHP_SELF']);
$product_pages = ['products.php', 'add_product.php', 'edit_product.php'];
$category_pages = ['categories.php', 'add_category.php', 'edit_category.php'];
$supplier_pages = ['suppliers.php', 'add_supplier.php', 'edit_supplier.php', 'supplier_report.php'];
$purchase_pages = ['purchases.php', 'add_purchase.php', 'delete_purchase.php', 'purchase_report.php'];
$purchase_request_pages = ['purchase_requests.php', 'add_purchase_request.php'];
$sales_pages = ['sales.php', 'add_sale.php', 'view_sale.php', 'delete_sale.php', 'sales_report.php'];
$stock_pages = ['stock.php', 'stock_report.php'];
$report_pages = ['reports.php', 'sales_report.php', 'purchase_report.php', 'stock_report.php', 'supplier_report.php'];
?>
<div class="admin-sidebar-backdrop" data-sidebar-backdrop hidden></div>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
    <a class="sidebar-brand" href="dashboard.php">
        <span class="brand-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
        <span class="brand-details"><span class="brand-title">IMS Enterprise</span><span class="brand-subtitle">Admin workspace</span></span>
    </a>

    <nav aria-label="Admin menu">
        <ul class="sidebar-nav">
            <li class="sidebar-section-label">Main</li>
            <li class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>"><a href="dashboard.php" <?php echo $current_page === 'dashboard.php' ? 'aria-current="page"' : ''; ?>><i class="fa-solid fa-gauge-high" aria-hidden="true"></i><span>Dashboard</span></a></li>
            <li class="sidebar-section-label">Inventory</li>
            <li class="nav-item <?php echo in_array($current_page, $product_pages, true) ? 'active' : ''; ?>"><a href="products.php"><i class="fa-solid fa-box" aria-hidden="true"></i><span>Products</span></a></li>
            <li class="nav-item <?php echo in_array($current_page, $category_pages, true) ? 'active' : ''; ?>"><a href="categories.php"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><span>Categories</span></a></li>
            <li class="nav-item <?php echo in_array($current_page, $stock_pages, true) ? 'active' : ''; ?>"><a href="stock.php"><i class="fa-solid fa-warehouse" aria-hidden="true"></i><span>Stock</span></a></li>
            <li class="sidebar-section-label">Purchasing</li>
            <li class="nav-item <?php echo in_array($current_page, $purchase_request_pages, true) ? 'active' : ''; ?>"><a href="purchase_requests.php"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><span>Purchase Requests</span></a></li>
            <li class="nav-item <?php echo in_array($current_page, $supplier_pages, true) ? 'active' : ''; ?>"><a href="suppliers.php"><i class="fa-solid fa-truck" aria-hidden="true"></i><span>Suppliers</span></a></li>
            <li class="nav-item <?php echo in_array($current_page, $purchase_pages, true) ? 'active' : ''; ?>"><a href="purchases.php"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i><span>Purchases</span></a></li>
            <li class="sidebar-section-label">Sales &amp; Analytics</li>
            <li class="nav-item <?php echo in_array($current_page, $sales_pages, true) ? 'active' : ''; ?>"><a href="sales.php"><i class="fa-solid fa-cash-register" aria-hidden="true"></i><span>Sales</span></a></li>
            <li class="nav-item <?php echo in_array($current_page, $report_pages, true) ? 'active' : ''; ?>"><a href="reports.php"><i class="fa-solid fa-chart-line" aria-hidden="true"></i><span>Reports</span></a></li>
            <li class="sidebar-section-label">System</li>
            <li class="nav-item <?php echo $current_page === 'users.php' ? 'active' : ''; ?>"><a href="users.php"><i class="fa-solid fa-users" aria-hidden="true"></i><span>Users</span></a></li>
            <li class="nav-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>"><a href="profile.php" <?php echo $current_page === 'profile.php' ? 'aria-current="page"' : ''; ?>><i class="fa-solid fa-user" aria-hidden="true"></i><span>Profile</span></a></li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>Logout</span></a>
    </div>
</aside>
