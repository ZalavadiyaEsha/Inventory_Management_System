<?php
session_start();

include "../config/db.php";

// Authenticate session access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all purchase records with associated supplier details
$query = "
    SELECT
        purchases.*,
        suppliers.supplier_name
    FROM purchases
    LEFT JOIN suppliers
    ON purchases.supplier_id = suppliers.supplier_id
    ORDER BY purchases.purchase_id DESC
";

$result = mysqli_query($conn, $query);

// Pre-calculate overview KPI metrics
$total_purchases_count = 0;
$total_expenditure = 0;
$report_rows = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $total_purchases_count++;
        $total_expenditure += (float)($row['total_amount'] ?? 0);
        $report_rows[] = $row;
    }
}

$average_order_value = $total_purchases_count > 0 ? ($total_expenditure / $total_purchases_count) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Orders | Admin Console</title>
    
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
        .stat-icon.amber { background: rgba(245, 158, 11, 0.12); color: var(--amber); }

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

        .purchase-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .purchase-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .purchase-table td {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        .purchase-table tbody tr:hover {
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

        .amount-highlight {
            font-weight: 600;
            color: #ffffff;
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

        .btn-action.view:hover {
            background: rgba(14, 165, 233, 0.15);
            color: #7dd3fc;
            border-color: rgba(14, 165, 233, 0.3);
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
            <h1>Purchase Orders</h1>
            <p>Track supplier transactions, incoming inventory, and total procurement spend.</p>
        </div>
        <a href="add_purchase.php" class="btn-primary">
            <i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i>
            <span>Add Purchase</span>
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
                <i data-lucide="shopping-bag" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_purchases_count); ?></div>
                <div class="label">Total Purchases</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon emerald">
                <i data-lucide="indian-rupee" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value">₹<?php echo format_inr($total_expenditure); ?></div>
                <div class="label">Total Spend</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <i data-lucide="trending-up" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value">₹<?php echo format_inr($average_order_value); ?></div>
                <div class="label">Avg Order Value</div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Controls Bar -->
    <div class="controls-card">
        <div class="search-box">
            <i data-lucide="search" style="width: 18px; height: 18px;"></i>
            <input type="text" id="purchaseSearch" class="search-input" placeholder="Search by ID, supplier, amount, or date...">
        </div>
    </div>

    <!-- Purchases Table Container -->
    <div class="table-card">
        <table class="purchase-table" id="purchaseTable">
            <thead>
                <tr>
                    <th>Purchase ID</th>
                    <th>Supplier</th>
                    <th>Purchase Date</th>
                    <th>Total Amount</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($report_rows)): ?>
                    <?php foreach ($report_rows as $row): ?>
                        <tr>
                            <td><span class="badge-id">#PO-<?php echo sprintf('%04d', $row['purchase_id']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['supplier_name'] ?? 'Unassigned Supplier'); ?></strong></td>
                            <td>
                                <?php echo !empty($row['purchase_date']) ? date('M d, Y', strtotime($row['purchase_date'])) : '<span class="text-muted">N/A</span>'; ?>
                            </td>
                            <td>
                                <span class="amount-highlight">₹<?php echo format_inr($row['total_amount']); ?></span>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-group" style="justify-content: flex-end;">
                                    <a href="view_purchase.php?id=<?php echo $row['purchase_id']; ?>" class="btn-action view" title="View Purchase Details">
                                        <i data-lucide="eye" style="width: 15px; height: 15px;"></i>
                                    </a>
                                    <a href="delete_purchase.php?id=<?php echo $row['purchase_id']; ?>" class="btn-action delete" title="Delete Purchase Order" onclick="return confirm('Are you sure you want to delete this purchase order? This action cannot be undone.');">
                                        <i data-lucide="trash-2" style="width: 15px; height: 15px;"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty-state">
                            <i data-lucide="shopping-bag" style="width: 32px; height: 32px; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                            <p>No Purchases Found</p>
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

    const searchInput = document.getElementById('purchaseSearch');

    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#purchaseTable tbody tr');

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