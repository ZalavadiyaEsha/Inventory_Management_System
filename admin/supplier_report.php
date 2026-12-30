<?php
session_start();

include "../config/db.php";

// Authenticate session access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch suppliers with aggregated products (GROUP_CONCAT eliminates duplicate rows for multi-product suppliers)
$query = "
    SELECT
        s.supplier_id,
        s.supplier_name,
        s.email,
        s.phone,
        s.address,
        GROUP_CONCAT(DISTINCT p.product_name ORDER BY p.product_name ASC SEPARATOR ', ') AS products_list,
        COUNT(DISTINCT p.product_id) AS total_products
    FROM suppliers s
    LEFT JOIN products p ON s.supplier_id = p.supplier_id
    GROUP BY s.supplier_id, s.supplier_name, s.email, s.phone, s.address
    ORDER BY s.supplier_id DESC
";

$result = mysqli_query($conn, $query);

// Pre-calculate aggregates for dashboard overview cards
$total_suppliers_count = 0;
$total_mapped_products = 0;
$suppliers_with_email = 0;
$report_rows = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $total_suppliers_count++;
        $total_mapped_products += (int)$row['total_products'];
        if (!empty($row['email'])) {
            $suppliers_with_email++;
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
    <title>Supplier Directory & Report | Management Console</title>
    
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

        /* Summary KPI Cards */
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

        .supplier-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .supplier-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .supplier-table td {
            padding: 1rem 1.25rem;
            font-size: 0.875rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        .supplier-table tbody tr:hover {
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

        .product-tag {
            display: inline-block;
            background: rgba(99, 102, 241, 0.1);
            color: #a5b4fc;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
            border: 1px solid rgba(99, 102, 241, 0.2);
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

        /* Printable Media View */
        @media print {
            body { background: #fff; color: #000; }
            .main-wrapper { margin-left: 0; padding: 0; }
            .page-navigation, .controls-card, .btn-print, sidebar, header { display: none !important; }
            .table-card { border: none; box-shadow: none; }
            .supplier-table th, .supplier-table td { color: #000; border-bottom: 1px solid #ccc; }
            .product-tag { background: none; border: 1px solid #ccc; color: #000; }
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
        <div class="nav-left">
            <a href="reports.php" class="btn-back" title="Back to Reports Center">
                <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
            </a>
            <div class="page-title">
                <h1>Supplier Directory & Report</h1>
                <p>Manage vendor contacts, linked product lines, and directory records.</p>
            </div>
        </div>
        <button onclick="window.print()" class="btn-print">
            <i data-lucide="printer" style="width: 18px; height: 18px;"></i>
            <span>Export / Print</span>
        </button>
    </div>

    <!-- Analytics Dashboard Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i data-lucide="truck" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_suppliers_count); ?></div>
                <div class="label">Total Suppliers</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon emerald">
                <i data-lucide="package-check" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($total_mapped_products); ?></div>
                <div class="label">Supplied Products</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon sky">
                <i data-lucide="mail" style="width: 22px; height: 22px;"></i>
            </div>
            <div class="stat-info">
                <div class="value"><?php echo number_format($suppliers_with_email); ?></div>
                <div class="label">Email Contactable</div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Controls -->
    <div class="controls-card">
        <div class="search-box">
            <i data-lucide="search" style="width: 18px; height: 18px;"></i>
            <input type="text" id="supplierSearch" class="search-input" placeholder="Search supplier, email, phone, or products...">
        </div>
    </div>

    <!-- Supplier Directory Table -->
    <div class="table-card">
        <table class="supplier-table" id="supplierTable">
            <thead>
                <tr>
                    <th>Supplier ID</th>
                    <th>Supplier Name</th>
                    <th>Email Contact</th>
                    <th>Phone</th>
                    <th>Supplied Products</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($report_rows)): ?>
                    <?php foreach ($report_rows as $row): ?>
                        <tr>
                            <td><span class="badge-id">#SUP-<?php echo sprintf('%04d', $row['supplier_id']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['supplier_name']); ?></strong></td>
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
                                <?php 
                                if (!empty($row['products_list'])) {
                                    $products = explode(', ', $row['products_list']);
                                    foreach ($products as $prod) {
                                        echo '<span class="product-tag">' . htmlspecialchars($prod) . '</span>';
                                    }
                                } else {
                                    echo '<span class="text-muted">No Products Assigned</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo !empty($row['address']) ? htmlspecialchars($row['address']) : '<span class="text-muted">N/A</span>'; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i data-lucide="truck" style="width: 32px; height: 32px; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                            <p>No Suppliers Found</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- Icon Engine & Table Search Script -->
<script>
    lucide.createIcons();

    const searchInput = document.getElementById('supplierSearch');

    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#supplierTable tbody tr');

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