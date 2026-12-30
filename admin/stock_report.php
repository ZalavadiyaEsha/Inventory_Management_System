<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Single aggregated query to eliminate N+1 database performance bottlenecks
$query = "
    SELECT
        p.product_id,
        p.product_name,
        p.quantity AS current_stock,
        c.category_name,
        COALESCE(SUM(CASE WHEN sh.type = 'IN' THEN sh.quantity ELSE 0 END), 0) AS total_in,
        COALESCE(SUM(CASE WHEN sh.type = 'OUT' THEN sh.quantity ELSE 0 END), 0) AS total_out
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN stock_history sh ON p.product_id = sh.product_id
    GROUP BY p.product_id, p.product_name, p.quantity, c.category_name
    ORDER BY p.product_id DESC
";

$result = mysqli_query($conn, $query);

// Pre-calculate aggregates for overview KPI cards
$total_products_count = 0;
$total_in_stock_units = 0;
$low_stock_count = 0;
$out_of_stock_count = 0;
$report_rows = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $stock = (int)$row['current_stock'];
        $total_products_count++;
        $total_in_stock_units += $stock;

        if ($stock == 0) {
            $row['status'] = 'Out of Stock';
            $row['status_class'] = 'badge-danger';
            $out_of_stock_count++;
        } elseif ($stock <= 10) {
            $row['status'] = 'Low Stock';
            $row['status_class'] = 'badge-warning';
            $low_stock_count++;
        } else {
            $row['status'] = 'In Stock';
            $row['status_class'] = 'badge-success';
        }

        $report_rows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock & Inventory Report | Management Console</title>
    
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
            --emerald: #10b981;
            --amber: #f59e0b;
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

        /* Navigation Header */
        .page-navigation {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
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

        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 0.6rem 1.25rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s var(--transition-smooth);
        }

        .btn-print:hover {
            border-color: var(--border-hover);
            background: rgba(255, 255, 255, 0.04);
        }

        /* Stats & KPI Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .stat-icon.emerald {
            background: rgba(16, 185, 129, 0.12);
            color: var(--emerald);
        }

        .stat-icon.amber {
            background: rgba(245, 158, 11, 0.12);
            color: var(--amber);
        }

        .stat-icon.rose {
            background: rgba(244, 63, 94, 0.12);
            color: var(--rose);
        }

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

        /* Filter Controls */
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
            max-width: 400px;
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

        .filter-select {
            padding: 0.65rem 1rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
            cursor: pointer;
        }

        .filter-select option {
            background: var(--bg-card);
            color: var(--text-main);
        }

        /* Table Styling */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .stock-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .stock-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .stock-table td {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        .stock-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .badge-id {
            font-family: monospace;
            background: rgba(255, 255, 255, 0.05);
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.8rem;
            color: var(--indigo);
        }

        .text-right {
            text-align: right;
        }

        /* Stock Status Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.12);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.12);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .badge-danger {
            background: rgba(244, 63, 94, 0.12);
            color: #fca5a5;
            border: 1px solid rgba(244, 63, 94, 0.25);
        }

        .stock-in {
            color: var(--emerald);
            font-weight: 600;
        }

        .stock-out {
            color: var(--rose);
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 3.5rem 1rem;
            color: var(--text-muted);
        }

        /* Print Media Overrides */
        @media print {
            body {
                background: #fff;
                color: #000;
            }
            .main-wrapper {
                margin-left: 0;
                padding: 0;
            }
            .page-navigation, .controls-card, .btn-print, sidebar, header {
                display: none !important;
            }
            .table-card {
                border: none;
                box-shadow: none;
            }
            .stock-table th, .stock-table td {
                color: #000;
                border-bottom: 1px solid #ccc;
            }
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

    <!-- Top Navigation Header -->
    <div class="page-navigation">
        <div class="nav-left">
            <a href="reports.php" class="btn-back" title="Back to Reports Center">
                <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
            </a>
            <div class="page-title">
                <h1>Stock & Inventory Report</h1>
                <p>Track current stock levels, inbound stock additions, and outbound sales logs.</p>
            </div>
        </div>
        <button onclick="window.print()" class="btn-print">
            <i data-lucide="printer" style="width: 18px; height: 18px;"></i>
            <span>Export / Print</span>
        </button>
    </div>

    <!-- Analytics & Inventory Overview Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i data-lucide="package" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_products_count); ?></div>
                <div class="label">Unique Products</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon emerald">
                <i data-lucide="boxes" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_in_stock_units); ?></div>
                <div class="label">Total Stock Units</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <i data-lucide="alert-triangle" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($low_stock_count); ?></div>
                <div class="label">Low Stock Items</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon rose">
                <i data-lucide="x-circle" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($out_of_stock_count); ?></div>
                <div class="label">Out of Stock Items</div>
            </div>
        </div>
    </div>

    <!-- Instant Controls & Filter Bar -->
    <div class="controls-card">
        <div class="search-box">
            <i data-lucide="search" style="width: 18px; height: 18px;"></i>
            <input type="text" id="stockSearch" class="search-input" placeholder="Search product or category...">
        </div>

        <select id="statusFilter" class="filter-select">
            <option value="ALL">All Stock Statuses</option>
            <option value="In Stock">In Stock</option>
            <option value="Low Stock">Low Stock</option>
            <option value="Out of Stock">Out of Stock</option>
        </select>
    </div>

    <!-- Inventory Report Table Card -->
    <div class="table-card">
        <table class="stock-table" id="stockTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th class="text-right">Current Stock</th>
                    <th class="text-right">Total IN</th>
                    <th class="text-right">Total OUT</th>
                    <th>Availability Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($report_rows)): ?>
                    <?php foreach ($report_rows as $row): ?>
                        <tr data-status="<?php echo $row['status']; ?>">
                            <td><span class="badge-id">#<?php echo sprintf('%04d', $row['product_id']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></td>
                            <td class="text-right"><strong><?php echo number_format($row['current_stock']); ?></strong></td>
                            <td class="text-right stock-in">+<?php echo number_format($row['total_in']); ?></td>
                            <td class="text-right stock-out">-<?php echo number_format($row['total_out']); ?></td>
                            <td>
                                <span class="badge <?php echo $row['status_class']; ?>">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i data-lucide="box" style="width: 32px; height: 32px; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                            <p>No inventory stock data found in the system.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Initialize Lucide Icons & Instant Search/Filter Script -->
<script>
    lucide.createIcons();

    const searchInput = document.getElementById('stockSearch');
    const statusFilter = document.getElementById('statusFilter');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const selectedStatus = statusFilter.value;
        const rows = document.querySelectorAll('#stockTable tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.getAttribute('data-status');

            const matchesSearch = text.includes(searchTerm);
            const matchesStatus = (selectedStatus === 'ALL' || rowStatus === selectedStatus);

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('keyup', filterTable);
    statusFilter.addEventListener('change', filterTable);
</script>

</body>
</html>