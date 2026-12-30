<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
// Fetch Analytics Counts
$total_products_query = "SELECT COUNT(*) as count FROM products";
$total_products_result = mysqli_query($conn, $total_products_query);
$total_products = mysqli_fetch_assoc($total_products_result)['count'];

$low_stock_query = "SELECT COUNT(*) as count FROM products WHERE quantity <= 5";
$low_stock_result = mysqli_query($conn, $low_stock_query);
$low_stock_count = mysqli_fetch_assoc($low_stock_result)['count'];

$inventory_val_query = "SELECT SUM(price * quantity) as total FROM products";
$inventory_val_result = mysqli_query($conn, $inventory_val_query);
$inventory_value = mysqli_fetch_assoc($inventory_val_result)['total'] ?? 0;

// Fetch Products with Joined Category and Supplier details
$query = "
    SELECT 
        products.*, 
        categories.category_name, 
        suppliers.supplier_name 
    FROM products 
    LEFT JOIN categories ON products.category_id = categories.category_id 
    LEFT JOIN suppliers ON products.supplier_id = suppliers.supplier_id 
    ORDER BY products.product_id DESC
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management | Admin Console</title>
    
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
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;

            --transition-smooth: cubic-bezier(0.16, 1, 0.3, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-main);
            min-height: 100vh;
        }

        .main-wrapper {
            margin-left: 260px; /* Sidebar offset */
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 992px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-title p {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-top: 0.2rem;
        }

        .btn-add {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--indigo), var(--indigo-hover));
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.65rem 1.15rem;
            border-radius: 10px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            transition: all 0.25s var(--transition-smooth);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
        }

        /* Stats Cards Grid Layout */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.2rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
            transition: border-color 0.2s ease;
        }

        .stat-card:hover {
            border-color: var(--border-hover);
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(99, 102, 241, 0.1);
            color: var(--indigo);
            flex-shrink: 0;
        }

        .stat-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--amber);
        }

        .stat-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--emerald);
        }

        .stat-info h3 {
            font-size: 1.35rem;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
        }

        .stat-info p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 0.15rem;
            font-weight: 500;
        }

        /* Toolbar Section */
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            max-width: 350px;
        }

        .search-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            padding: 0.65rem 1rem 0.65rem 2.6rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.85rem;
            outline: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .search-input:focus {
            border-color: var(--indigo);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        /* Card Container & Table Structure with Fixed Layout */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .table-responsive {
            width: 100%;
            overflow-x: hidden;
        }

        .custom-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.8rem;
        }

        .custom-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 0.8rem 0.6rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.7rem;
            border-bottom: 1px solid var(--border-color);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 0.8rem 0.6rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .custom-table tbody tr {
            transition: background 0.2s ease;
        }

        .custom-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.025);
        }

        .custom-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Column Width Distribution */
        .col-id { width: 7%; }
        .col-img { width: 6%; }
        .col-name { width: 17%; }
        .col-cat { width: 12%; }
        .col-sup { width: 16%; }
        .col-price { width: 10%; }
        .col-stock { width: 13%; }
        .col-desc { width: 11%; }
        .col-act { width: 8%; text-align: right; }

        /* Product Image Thumbnail Style */
        .product-thumb {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.04);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        /* Product Badges & Text Styling */
        .product-id {
            font-family: monospace;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.04);
            padding: 0.2rem 0.4rem;
            border-radius: 5px;
            font-size: 0.72rem;
        }

        .product-name {
            font-weight: 600;
            color: #ffffff;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .price-text {
            font-weight: 700;
            color: #ffffff;
        }

        /* Inventory Stock Badges */
        .stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .stock-in {
            background: rgba(16, 185, 129, 0.12);
            color: var(--emerald);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .stock-low {
            background: rgba(245, 158, 11, 0.12);
            color: var(--amber);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .stock-out {
            background: rgba(244, 63, 94, 0.12);
            color: var(--rose);
            border: 1px solid rgba(244, 63, 94, 0.2);
        }

        .desc-text {
            color: var(--text-muted);
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Action Buttons */
        .action-cell {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.3rem;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-action.edit:hover {
            color: #ffffff;
            background: var(--indigo);
            border-color: var(--indigo);
        }

        .btn-action.delete:hover {
            color: #ffffff;
            background: var(--rose);
            border-color: var(--rose);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--text-muted);
            white-space: normal;
        }

        .empty-state i {
            margin-bottom: 0.75rem;
            opacity: 0.5;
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

    <!-- Page Header -->
    <div class="page-header">
        <div class="header-title">
            <h1>Products Management</h1>
            <p>Manage inventory levels, categories, pricing, and supplier allocations.</p>
        </div>
        <a href="add_product.php" class="btn-add">
            <i data-lucide="plus" style="width: 16px; height: 16px;"></i>
            <span>Add Product</span>
        </a>
    </div>

    <!-- Analytics Dashboard Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i data-lucide="package" style="width: 20px; height: 20px;"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_products; ?></h3>
                <p>Total Products</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i data-lucide="alert-triangle" style="width: 20px; height: 20px;"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $low_stock_count; ?></h3>
                <p>Low Stock Items</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i data-lucide="indian-rupee" style="width: 20px; height: 20px;"></i>
            </div>
            <div class="stat-info">
                <h3>₹<?php echo format_inr($inventory_value); ?></h3>
                <p>Total Inventory Value</p>
            </div>
        </div>
    </div>

    <!-- Table Toolbar Search -->
    <div class="table-toolbar">
        <div class="search-box">
            <i data-lucide="search" class="search-icon" style="width: 16px; height: 16px;"></i>
            <input 
                type="text" 
                id="productSearch" 
                class="search-input" 
                placeholder="Search products, categories, suppliers..."
                onkeyup="filterProducts()"
            >
        </div>
    </div>

    <!-- Products Table Card -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="custom-table" id="productsTable">
                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th class="col-img">Image</th>
                        <th class="col-name">Product Details</th>
                        <th class="col-cat">Category</th>
                        <th class="col-sup">Supplier</th>
                        <th class="col-price">Price</th>
                        <th class="col-stock">Stock Level</th>
                        <th class="col-desc">Description</th>
                        <th class="col-act">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr>
                            <td colspan="9" class="empty-state">
                                <i data-lucide="alert-triangle" style="width: 28px; height: 28px;"></i>
                                <p>Unable to load products right now. Please try again.</p>
                            </td>
                        </tr>
                        <?php error_log("Admin products list query failed: " . mysqli_error($conn)); ?>
                    <?php elseif (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php 
                                $qty = (int)$row['quantity'];
                                if ($qty <= 0) {
                                    $stock_class = "stock-out";
                                    $stock_text = "Out of Stock";
                                } elseif ($qty <= 5) {
                                    $stock_class = "stock-low";
                                    $stock_text = "Low ($qty)";
                                } else {
                                    $stock_class = "stock-in";
                                    $stock_text = "$qty In Stock";
                                }
                            ?>
                            <tr>
                                <td class="col-id">
                                    <span class="product-id">#<?php echo str_pad($row['product_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td class="col-img">
                                    <?php if (!empty($row['image'])): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="Product" class="product-thumb">
                                    <?php else: ?>
                                        <div class="product-thumb">
                                            <i data-lucide="image-off" style="width: 14px; height: 14px;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-name">
                                    <div class="product-name" title="<?php echo htmlspecialchars($row['product_name']); ?>"><?php echo htmlspecialchars($row['product_name']); ?></div>
                                </td>
                                <td class="col-cat">
                                    <span class="badge-tag" title="<?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?>">
                                        <i data-lucide="tag" style="width: 10px; height: 10px;"></i>
                                        <?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?>
                                    </span>
                                </td>
                                <td class="col-sup">
                                    <span class="badge-tag" title="<?php echo htmlspecialchars($row['supplier_name'] ?? 'N/A'); ?>">
                                        <i data-lucide="truck" style="width: 10px; height: 10px;"></i>
                                        <?php echo htmlspecialchars($row['supplier_name'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td class="col-price">
                                    <span class="price-text">₹<?php echo format_inr($row['price']); ?></span>
                                </td>
                                <td class="col-stock">
                                    <span class="stock-badge <?php echo $stock_class; ?>">
                                        <?php echo $stock_text; ?>
                                    </span>
                                </td>
                                <td class="col-desc">
                                    <div class="desc-text" title="<?php echo htmlspecialchars($row['description'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($row['description'] ?? 'â€”'); ?>
                                    </div>
                                </td>
                                <td class="col-act">
                                    <div class="action-cell">
                                        <a href="edit_product.php?id=<?php echo $row['product_id']; ?>" class="btn-action edit" title="Edit Product">
                                            <i data-lucide="pencil" style="width: 13px; height: 13px;"></i>
                                        </a>
                                        <a href="delete_product.php?id=<?php echo $row['product_id']; ?>" class="btn-action delete" title="Delete Product" onclick="return confirm('Are you sure you want to delete this product?');">
                                            <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr id="noResultsRow">
                            <td colspan="9" class="empty-state">
                                <i data-lucide="box" style="width: 32px; height: 32px;"></i>
                                <p>No products available in inventory.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Initialize Lucide Icons & Real-time Client Filtering -->
<script>
    lucide.createIcons();

    function filterProducts() {
        const input = document.getElementById('productSearch');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('productsTable');
        const tr = table.getElementsByTagName('tr');

        for (let i = 1; i < tr.length; i++) {
            let row = tr[i];
            if (row.id === 'noResultsRow') continue;
            
            let text = row.textContent || row.innerText;
            if (text.toLowerCase().indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        }
    }
</script>

</body>
</html>
