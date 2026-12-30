<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle Date Range Filtering
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date   = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

// Base Query
$query = "
    SELECT 
        purchases.purchase_id,
        suppliers.supplier_name,
        products.product_name,
        purchase_items.quantity,
        purchase_items.price,
        purchases.purchase_date
    FROM purchases
    INNER JOIN suppliers ON purchases.supplier_id = suppliers.supplier_id
    INNER JOIN purchase_items ON purchases.purchase_id = purchase_items.purchase_id
    INNER JOIN products ON purchase_items.product_id = products.product_id
";

$where_clauses = [];
$params = [];
$param_types = "";

if (!empty($start_date)) {
    $where_clauses[] = "DATE(purchases.purchase_date) >= ?";
    $params[] = $start_date;
    $param_types .= "s";
}

if (!empty($end_date)) {
    $where_clauses[] = "DATE(purchases.purchase_date) <= ?";
    $params[] = $end_date;
    $param_types .= "s";
}

if (count($where_clauses) > 0) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY purchases.purchase_id DESC";

// Execute Prepared Query
$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $param_types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Aggregate calculations
$grand_total_amount = 0;
$grand_total_quantity = 0;
$report_rows = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $row['total'] = $row['quantity'] * $row['price'];
        $grand_total_amount += $row['total'];
        $grand_total_quantity += $row['quantity'];
        $report_rows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Analytics Report | Management Console</title>
    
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
            --amber: #f59e0b;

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

        /* Top Bar & Page Header */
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

        /* Analytics Overview Cards */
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

        .stat-icon.emerald {
            background: rgba(16, 185, 129, 0.12);
            color: var(--emerald);
        }

        .stat-icon.amber {
            background: rgba(245, 158, 11, 0.12);
            color: var(--amber);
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
        .filter-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.25rem;
            margin-bottom: 2rem;
        }

        .filter-form {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .filter-control {
            width: 100%;
            padding: 0.65rem 1rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
        }

        .filter-control:focus {
            border-color: var(--indigo);
        }

        .btn-filter {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--indigo);
            color: #ffffff;
            padding: 0.65rem 1.25rem;
            border-radius: 10px;
            border: none;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-filter:hover {
            background: var(--indigo-hover);
        }

        .btn-reset {
            display: inline-flex;
            align-items: center;
            color: var(--text-muted);
            padding: 0.65rem 1rem;
            font-size: 0.875rem;
            text-decoration: none;
        }

        .btn-reset:hover {
            color: var(--text-main);
        }

        /* Table Architecture */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .report-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .report-table td {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .report-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .report-table tfoot td {
            background: rgba(255, 255, 255, 0.03);
            font-weight: 700;
            font-size: 0.9rem;
            border-top: 2px solid var(--border-color);
            color: var(--text-main);
        }

        .badge-id {
            font-family: monospace;
            background: rgba(255, 255, 255, 0.05);
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.8rem;
        }

        .text-right {
            text-align: right;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-muted);
        }

        /* Print Override Styles */
        @media print {
            body {
                background: #fff;
                color: #000;
            }
            .main-wrapper {
                margin-left: 0;
                padding: 0;
            }
            .page-navigation, .filter-card, .btn-print, sidebar, header {
                display: none !important;
            }
            .table-card {
                border: none;
                box-shadow: none;
            }
            .report-table th, .report-table td {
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
                <h1>Purchase Analytics Report</h1>
                <p>Detailed historical breakdown of stock procurement and supplier expenditures.</p>
            </div>
        </div>
        <button onclick="window.print()" class="btn-print">
            <i data-lucide="printer" style="width: 18px; height: 18px;"></i>
            <span>Export / Print</span>
        </button>
    </div>

    <!-- Analytics Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon emerald">
                <i data-lucide="indian-rupee" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value">₹<?php echo format_inr($grand_total_amount); ?></div>
                <div class="label">Total Procurement Cost</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i data-lucide="package" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($grand_total_quantity); ?></div>
                <div class="label">Total Items Acquired</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <i data-lucide="file-text" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo count($report_rows); ?></div>
                <div class="label">Total Records Found</div>
            </div>
        </div>
    </div>

    <!-- Date Filter Form -->
    <div class="filter-card">
        <form method="GET" action="purchase_report.php" class="filter-form">
            <div class="filter-group">
                <label for="start_date">From Date</label>
                <input type="date" id="start_date" name="start_date" class="filter-control" value="<?php echo htmlspecialchars($start_date); ?>">
            </div>

            <div class="filter-group">
                <label for="end_date">To Date</label>
                <input type="date" id="end_date" name="end_date" class="filter-control" value="<?php echo htmlspecialchars($end_date); ?>">
            </div>

            <button type="submit" class="btn-filter">
                <i data-lucide="filter" style="width: 16px; height: 16px;"></i>
                <span>Apply Filter</span>
            </button>

            <?php if (!empty($start_date) || !empty($end_date)): ?>
                <a href="purchase_report.php" class="btn-reset">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Report Table -->
    <div class="table-card">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Purchase ID</th>
                    <th>Supplier</th>
                    <th>Product</th>
                    <th class="text-right">Quantity</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Total Amount</th>
                    <th>Procurement Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($report_rows)): ?>
                    <?php foreach ($report_rows as $row): ?>
                        <tr>
                            <td><span class="badge-id">#<?php echo sprintf('%04d', $row['purchase_id']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['supplier_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td class="text-right"><?php echo number_format($row['quantity']); ?></td>
                            <td class="text-right">₹<?php echo format_inr($row['price']); ?></td>
                            <td class="text-right"><strong>₹<?php echo format_inr($row['total']); ?></strong></td>
                            <td><?php echo date('M d, Y', strtotime($row['purchase_date'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <i data-lucide="inbox" style="width: 32px; height: 32px; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                            <p>No purchase records found matching your specified date query.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($report_rows)): ?>
                <tfoot>
                    <tr>
                        <td colspan="3">Grand Total Overview</td>
                        <td class="text-right"><?php echo number_format($grand_total_quantity); ?></td>
                        <td></td>
                        <td class="text-right">₹<?php echo format_inr($grand_total_amount); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

</div>

<!-- Initialize Lucide Icons -->
<script>
    lucide.createIcons();
</script>

</body>
</html>