<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics Center | Management Console</title>
    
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
            --cyan: #06b6d4;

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

        .page-header {
            margin-bottom: 2.5rem;
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        /* Reports Grid Architecture */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            max-width: 1200px;
        }

        .report-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.3s var(--transition-smooth);
            position: relative;
            overflow: hidden;
        }

        .report-card:hover {
            border-color: var(--border-hover);
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .card-header-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        /* Color accents for report categories */
        .card-header-icon.emerald {
            background: rgba(16, 185, 129, 0.12);
            color: var(--emerald);
        }

        .card-header-icon.amber {
            background: rgba(245, 158, 11, 0.12);
            color: var(--amber);
        }

        .card-header-icon.indigo {
            background: rgba(99, 102, 241, 0.12);
            color: var(--indigo);
        }

        .card-header-icon.cyan {
            background: rgba(6, 182, 212, 0.12);
            color: var(--cyan);
        }

        .report-card h2 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .report-card p {
            color: var(--text-muted);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1.75rem;
        }

        .btn-report {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 0.75rem 1rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .btn-report:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--border-hover);
        }

        .btn-report i {
            transition: transform 0.2s var(--transition-smooth);
        }

        .btn-report:hover i {
            transform: translateX(4px);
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

    <div class="page-header">
        <h1>Reports Center</h1>
        <p>Access operational summaries, financial metrics, and inventory analytical statements.</p>
    </div>

    <div class="reports-grid">

        <!-- Sales Report Card -->
        <div class="report-card">
            <div>
                <div class="card-header-icon emerald">
                    <i data-lucide="trending-up" style="width: 24px; height: 24px;"></i>
                </div>
                <h2>Sales Report</h2>
                <p>Track order revenue, analyze customer purchases, product performance, and item quantities.</p>
            </div>
            <a href="sales_report.php" class="btn-report">
                <span>View Sales Report</span>
                <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
            </a>
        </div>

        <!-- Purchase Report Card -->
        <div class="report-card">
            <div>
                <div class="card-header-icon amber">
                    <i data-lucide="shopping-bag" style="width: 24px; height: 24px;"></i>
                </div>
                <h2>Purchase Report</h2>
                <p>Monitor procurement costs, vendor transactions, restock details, and purchase historical data.</p>
            </div>
            <a href="purchase_report.php" class="btn-report">
                <span>View Purchase Report</span>
                <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
            </a>
        </div>

        <!-- Stock Report Card -->
        <div class="report-card">
            <div>
                <div class="card-header-icon indigo">
                    <i data-lucide="boxes" style="width: 24px; height: 24px;"></i>
                </div>
                <h2>Stock Report</h2>
                <p>Review real-time inventory balances, stock-in/stock-out movements, and reorder warnings.</p>
            </div>
            <a href="stock_report.php" class="btn-report">
                <span>View Stock Report</span>
                <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
            </a>
        </div>

        <!-- Supplier Report Card -->
        <div class="report-card">
            <div>
                <div class="card-header-icon cyan">
                    <i data-lucide="truck" style="width: 24px; height: 24px;"></i>
                </div>
                <h2>Supplier Report</h2>
                <p>Access supplier profiles, vendor supply volumes, contact details, and catalog mappings.</p>
            </div>
            <a href="supplier_report.php" class="btn-report">
                <span>View Supplier Report</span>
                <i data-lucide="arrow-right" style="width: 18px; height: 18px;"></i>
            </a>
        </div>

    </div>

</div>

<!-- Initialize Lucide Icons -->
<script>
    lucide.createIcons();
</script>

</body>
</html>