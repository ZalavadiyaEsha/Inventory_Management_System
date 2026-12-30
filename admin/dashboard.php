<?php
session_start();
include "../config/db.php";
require_once "../includes/purchase_request_schema.php";
require_once "../includes/sales_schema.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
if (!ensure_purchase_requests_table($conn)) {
    http_response_code(500);
    exit('Purchase requests could not be initialized.');
}
if (!ensure_sales_schema($conn)) {
    http_response_code(500);
    exit('Sales could not be initialized.');
}

function dashboard_value($conn, $sql, $field = 'total') {
    $result = mysqli_query($conn, $sql);
    if (!$result) return 0;
    $row = mysqli_fetch_assoc($result);
    return $row[$field] ?? 0;
}

$admin_name = $_SESSION['admin_name'] ?? 'Administrator';
$pending_purchase_requests = (int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM purchase_requests WHERE status = 'Pending'");
$metrics = [
    ['label' => 'Total products', 'value' => number_format((int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM products")), 'icon' => 'fa-boxes-stacked', 'tone' => 'blue'],
    ['label' => 'Categories', 'value' => number_format((int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM categories")), 'icon' => 'fa-layer-group', 'tone' => 'violet'],
    ['label' => 'Suppliers', 'value' => number_format((int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM suppliers")), 'icon' => 'fa-truck', 'tone' => 'teal'],
    ['label' => 'Sales revenue', 'value' => '₹' . format_inr(dashboard_value($conn, "SELECT COALESCE(SUM(total_amount), 0) AS total FROM sales")), 'icon' => 'fa-indian-rupee-sign', 'tone' => 'green'],
    ['label' => 'Purchase value', 'value' => '₹' . format_inr(dashboard_value($conn, "SELECT COALESCE(SUM(total_amount), 0) AS total FROM purchases")), 'icon' => 'fa-cart-shopping', 'tone' => 'orange'],
    ['label' => 'Low stock items', 'value' => number_format((int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity <= 5")), 'icon' => 'fa-triangle-exclamation', 'tone' => 'red'],
];

$sales_months = [];
$sales_result = mysqli_query($conn, "SELECT DATE_FORMAT(sale_date, '%Y-%m') AS month_key, COALESCE(SUM(total_amount), 0) AS amount FROM sales WHERE status = 'Completed' AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(sale_date, '%Y-%m') ORDER BY month_key");
if ($sales_result) {
    while ($row = mysqli_fetch_assoc($sales_result)) $sales_months[$row['month_key']] = (float) $row['amount'];
}
$chart_months = [];
$max_sales = 0;
for ($offset = 5; $offset >= 0; $offset--) {
    $date = new DateTimeImmutable('first day of this month');
    $date = $date->modify('-' . $offset . ' months');
    $key = $date->format('Y-m');
    $amount = $sales_months[$key] ?? 0;
    $max_sales = max($max_sales, $amount);
    $chart_months[] = ['label' => $date->format('M'), 'amount' => $amount];
}
$in_stock_count = (int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity > 5");
$low_stock_count = (int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity BETWEEN 1 AND 5");
$out_stock_count = (int) dashboard_value($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity <= 0");
$stock_total = $in_stock_count + $low_stock_count + $out_stock_count;
$low_stock_products = [];
$low_result = mysqli_query($conn, "SELECT product_id, product_name, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC, product_name ASC LIMIT 6");
if ($low_result) {
    while ($row = mysqli_fetch_assoc($low_result)) $low_stock_products[] = $row;
}
$recent_sales = [];
$recent_result = mysqli_query($conn, "SELECT s.sale_id, s.sale_date, s.total_amount, s.status, COALESCE(SUM(si.quantity), 0) AS item_quantity, GROUP_CONCAT(DISTINCT p.product_name ORDER BY p.product_name SEPARATOR ', ') AS products FROM sales s LEFT JOIN sale_items si ON si.sale_id = s.sale_id LEFT JOIN products p ON p.product_id = si.product_id WHERE s.status = 'Completed' GROUP BY s.sale_id, s.sale_date, s.total_amount, s.status ORDER BY s.sale_date DESC, s.sale_id DESC LIMIT 6");
if ($recent_result) {
    while ($row = mysqli_fetch_assoc($recent_result)) $recent_sales[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Inventory Management</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/admin-panel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .dashboard-welcome { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.35rem; }
        .dashboard-welcome h1 { margin:0; font-size:1.65rem; }
        .dashboard-welcome p { margin:.35rem 0 0; color:#64748b; font-size:.9rem; }
        .dashboard-date { color:#64748b; font-size:.82rem; white-space:nowrap; }
        .dashboard-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; margin-bottom:1.35rem; }
        .dashboard-stat { min-width:0; padding:1.15rem 1.2rem; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); }
        .dashboard-stat-top { display:flex; justify-content:space-between; align-items:center; gap:.6rem; margin-bottom:1rem; }
        .dashboard-stat-label { color:#64748b; font-size:.79rem; font-weight:600; }
        .dashboard-stat-icon { display:grid; place-items:center; width:36px; height:36px; border-radius:9px; }
        .dashboard-stat-icon.blue { color:#2563eb; background:#eff6ff; }.dashboard-stat-icon.violet { color:#7c3aed; background:#f5f3ff; }
        .dashboard-stat-icon.teal { color:#0f766e; background:#f0fdfa; }.dashboard-stat-icon.green { color:#15803d; background:#f0fdf4; }
        .dashboard-stat-icon.orange { color:#c2410c; background:#fff7ed; }.dashboard-stat-icon.red { color:#b91c1c; background:#fef2f2; }
        .dashboard-stat-value { overflow-wrap:anywhere; color:#1e293b; font-size:clamp(1.25rem,2vw,1.75rem); font-weight:700; letter-spacing:-.03em; }
        .dashboard-charts { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr); gap:1rem; margin-bottom:1.35rem; }
        .dashboard-panel { min-width:0; padding:1.2rem; background:white; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); }
        .dashboard-panel-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; margin-bottom:1rem; }
        .dashboard-panel-heading h2 { margin:0; font-size:1rem; font-weight:700; }
        .dashboard-panel-heading p { margin:.3rem 0 0; color:#64748b; font-size:.78rem; }
        .dashboard-panel-link { color:#2563eb; font-size:.8rem; font-weight:600; text-decoration:none; white-space:nowrap; }
        .sales-chart { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:.65rem; align-items:end; min-height:190px; padding-top:.5rem; }
        .sales-chart-item { display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:.45rem; height:180px; min-width:0; }
        .sales-chart-value { color:#64748b; font-size:.66rem; white-space:nowrap; }
        .sales-chart-track { display:flex; align-items:flex-end; width:min(34px,70%); height:125px; overflow:hidden; border-radius:6px 6px 2px 2px; background:#f1f5f9; }
        .sales-chart-bar { width:100%; min-height:0; background:#3b82f6; border-radius:6px 6px 0 0; }
        .sales-chart-label { color:#64748b; font-size:.72rem; }
        .stock-content { display:grid; grid-template-columns:150px minmax(0,1fr); align-items:center; gap:1rem; min-height:165px; }
        .stock-donut { display:grid; place-items:center; width:145px; aspect-ratio:1; border-radius:50%; background:conic-gradient(#22c55e 0 var(--stock-in), #f59e0b var(--stock-in) var(--stock-low), #ef4444 var(--stock-low) 100%); }
        .stock-donut-hole { display:grid; place-content:center; width:100px; aspect-ratio:1; border-radius:50%; background:#fff; text-align:center; }
        .stock-donut-hole strong { color:#1e293b; font-size:1.3rem; }.stock-donut-hole span { color:#64748b; font-size:.68rem; }
        .stock-legend { display:grid; gap:.75rem; }.stock-legend-item { display:flex; align-items:center; justify-content:space-between; gap:.5rem; color:#475569; font-size:.8rem; }
        .stock-legend-name { display:flex; align-items:center; gap:.45rem; }.stock-dot { width:8px; height:8px; border-radius:50%; }.stock-dot.in { background:#22c55e; }.stock-dot.low { background:#f59e0b; }.stock-dot.out { background:#ef4444; }
        .dashboard-lower { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(280px,1fr); gap:1rem; margin-bottom:1.35rem; }
        .dashboard-table-wrap { width:100%; overflow-x:auto; }
        .dashboard-table { width:100%; min-width:510px; border-collapse:collapse; text-align:left; }
        .dashboard-table th { padding:.7rem .65rem; color:#64748b; background:#f8fafc; border-bottom:1px solid #e2e8f0; font-size:.69rem; letter-spacing:.04em; text-transform:uppercase; }
        .dashboard-table td { padding:.78rem .65rem; color:#334155; border-bottom:1px solid #f1f5f9; font-size:.78rem; vertical-align:middle; }
        .dashboard-table tr:last-child td { border-bottom:0; }.dashboard-table .sale-id { color:#2563eb; font-weight:700; text-decoration:none; }
        .stock-status { display:inline-flex; padding:.25rem .5rem; border-radius:999px; font-size:.68rem; font-weight:700; white-space:nowrap; }
        .stock-status.low { color:#9a3412; background:#ffedd5; }.stock-status.out { color:#991b1b; background:#fee2e2; }
        .stock-status.recorded { color:#166534; background:#dcfce7; }
        .empty-state { display:grid; place-items:center; min-height:140px; padding:1rem; color:#64748b; text-align:center; font-size:.84rem; }
        .empty-state i { margin-bottom:.5rem; color:#94a3b8; font-size:1.2rem; }
        .quick-actions { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.75rem; }
        .quick-action { display:flex; align-items:center; gap:.65rem; min-width:0; padding:.8rem .9rem; color:#334155; background:white; border:1px solid #e2e8f0; border-radius:10px; font-size:.78rem; font-weight:600; text-decoration:none; box-shadow:0 1px 3px rgba(15,23,42,.04); }
        .quick-action i { color:#2563eb; }.quick-action:hover { color:#1d4ed8; border-color:#bfdbfe; background:#f8fbff; }
        @media(max-width:1100px) { .dashboard-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }.quick-actions { grid-template-columns:repeat(3,minmax(0,1fr)); } }
        @media(max-width:760px) { .dashboard-charts,.dashboard-lower { grid-template-columns:minmax(0,1fr); }.stock-content { grid-template-columns:140px 1fr; }.stock-donut { width:135px; } }
        @media(max-width:520px) { .dashboard-welcome { align-items:flex-start; flex-direction:column; }.dashboard-date { display:none; }.dashboard-stats { grid-template-columns:minmax(0,1fr); }.quick-actions { grid-template-columns:repeat(2,minmax(0,1fr)); }.quick-action { padding:.7rem; }.stock-content { grid-template-columns:120px 1fr; gap:.65rem; }.stock-donut { width:115px; }.stock-donut-hole { width:80px; } }
    </style>
</head>
<body>
<?php include "../includes/admin_header.php"; include "../includes/admin_sidebar.php"; ?>
<main class="main-wrapper">
    <section class="dashboard-welcome">
        <div><h1>Dashboard</h1><p>Welcome back, <?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?>. Here is your inventory overview.</p></div>
        <div class="dashboard-date"><?php echo date('l, F j, Y'); ?></div>
    </section>

    <section class="dashboard-stats" aria-label="Inventory summary">
        <?php foreach ($metrics as $metric): ?>
            <article class="dashboard-stat">
                <div class="dashboard-stat-top"><span class="dashboard-stat-label"><?php echo htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8'); ?></span><span class="dashboard-stat-icon <?php echo $metric['tone']; ?>"><i class="fa-solid <?php echo $metric['icon']; ?>" aria-hidden="true"></i></span></div>
                <div class="dashboard-stat-value"><?php echo htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8'); ?></div>
            </article>
        <?php endforeach; ?>
    </section>
    <section style="margin:-.35rem 0 1.25rem;padding:12px 15px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;color:#334155;font-weight:600" aria-live="polite">
        <?php if ($pending_purchase_requests > 0): ?>
            <a href="purchase_requests.php" style="color:#1d4ed8;text-decoration:none"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> <?php echo $pending_purchase_requests; ?> Pending Purchase Requests</a>
        <?php else: ?>
            <a href="purchase_requests.php" style="color:#64748b;text-decoration:none"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> No Purchase Requests Found</a>
        <?php endif; ?>
    </section>

    <section class="dashboard-charts" aria-label="Business analytics">
        <article class="dashboard-panel">
            <div class="dashboard-panel-heading"><div><h2>Sales overview</h2><p>Revenue by month over the last six months</p></div><a class="dashboard-panel-link" href="sales_report.php">View report <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
            <?php if ($max_sales > 0): ?>
                <div class="sales-chart" role="img" aria-label="Monthly sales revenue chart">
                    <?php foreach ($chart_months as $month): $height = $max_sales > 0 ? (int) round(($month['amount'] / $max_sales) * 100) : 0; ?>
                        <div class="sales-chart-item"><span class="sales-chart-value"><?php echo $month['amount'] > 0 ? '₹' . format_inr($month['amount']) : '—'; ?></span><div class="sales-chart-track"><div class="sales-chart-bar" style="height:<?php echo $height; ?>%"></div></div><span class="sales-chart-label"><?php echo htmlspecialchars($month['label'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?><div class="empty-state"><div><i class="fa-solid fa-chart-column" aria-hidden="true"></i><div>No sales recorded in this period.</div></div></div><?php endif; ?>
        </article>
        <article class="dashboard-panel">
            <div class="dashboard-panel-heading"><div><h2>Stock status</h2><p>Product counts by current quantity</p></div><a class="dashboard-panel-link" href="stock.php">View stock <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
            <?php if ($stock_total > 0): $in_end = round(($in_stock_count / $stock_total) * 100, 2); $low_end = round((($in_stock_count + $low_stock_count) / $stock_total) * 100, 2); ?>
                <div class="stock-content"><div class="stock-donut" style="--stock-in:<?php echo $in_end; ?>%;--stock-low:<?php echo $low_end; ?>%" role="img" aria-label="Stock status: <?php echo $in_stock_count; ?> in stock, <?php echo $low_stock_count; ?> low stock, <?php echo $out_stock_count; ?> out of stock"><div class="stock-donut-hole"><strong><?php echo number_format($stock_total); ?></strong><span>Products</span></div></div>
                    <div class="stock-legend"><div class="stock-legend-item"><span class="stock-legend-name"><i class="stock-dot in"></i>In stock</span><strong><?php echo number_format($in_stock_count); ?></strong></div><div class="stock-legend-item"><span class="stock-legend-name"><i class="stock-dot low"></i>Low stock</span><strong><?php echo number_format($low_stock_count); ?></strong></div><div class="stock-legend-item"><span class="stock-legend-name"><i class="stock-dot out"></i>Out of stock</span><strong><?php echo number_format($out_stock_count); ?></strong></div></div>
                </div>
            <?php else: ?><div class="empty-state"><div><i class="fa-solid fa-box-open" aria-hidden="true"></i><div>No products available to summarize.</div></div></div><?php endif; ?>
        </article>
    </section>

    <section class="dashboard-lower">
        <article class="dashboard-panel"><div class="dashboard-panel-heading"><div><h2>Recent sales</h2><p>Latest recorded transactions</p></div><a class="dashboard-panel-link" href="sales.php">All sales <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
            <?php if ($recent_sales): ?><div class="dashboard-table-wrap"><table class="dashboard-table"><thead><tr><th>Sale</th><th>Product</th><th>Qty</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($recent_sales as $sale): ?><tr><td><a class="sale-id" href="view_sale.php?id=<?php echo (int) $sale['sale_id']; ?>">#<?php echo (int) $sale['sale_id']; ?></a></td><td><?php echo htmlspecialchars($sale['products'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo number_format((int) $sale['item_quantity']); ?></td><td>₹<?php echo format_inr($sale['total_amount']); ?></td><td><?php echo htmlspecialchars(date('M j, Y', strtotime($sale['sale_date'])), ENT_QUOTES, 'UTF-8'); ?></td><td><span class="stock-status recorded">Recorded</span></td></tr><?php endforeach; ?>
            </tbody></table></div><?php else: ?><div class="empty-state"><div><i class="fa-solid fa-receipt" aria-hidden="true"></i><div>No sales have been recorded yet.</div></div></div><?php endif; ?>
        </article>
        <article class="dashboard-panel"><div class="dashboard-panel-heading"><div><h2>Low stock products</h2><p>Products with five or fewer units</p></div><a class="dashboard-panel-link" href="stock.php">Manage stock <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
            <?php if ($low_stock_products): ?><div class="dashboard-table-wrap"><table class="dashboard-table" style="min-width:300px"><thead><tr><th>Product</th><th>Current stock</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($low_stock_products as $product): $is_out = (int) $product['quantity'] <= 0; ?><tr><td><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo number_format((int) $product['quantity']); ?></td><td><span class="stock-status <?php echo $is_out ? 'out' : 'low'; ?>"><?php echo $is_out ? 'Out of stock' : 'Low stock'; ?></span></td></tr><?php endforeach; ?>
            </tbody></table></div><?php else: ?><div class="empty-state"><div><i class="fa-solid fa-circle-check" aria-hidden="true"></i><div>There are no low stock products.</div></div></div><?php endif; ?>
        </article>
    </section>

    <section aria-labelledby="quickActionsTitle"><div class="dashboard-panel-heading"><div><h2 id="quickActionsTitle">Quick actions</h2><p>Common inventory tasks</p></div></div><div class="quick-actions">
        <a class="quick-action" href="add_product.php"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add product</a>
        <a class="quick-action" href="add_category.php"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Add category</a>
        <a class="quick-action" href="add_supplier.php"><i class="fa-solid fa-truck" aria-hidden="true"></i>Add supplier</a>
        <a class="quick-action" href="add_purchase.php"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>New purchase</a>
        <a class="quick-action" href="add_sale.php"><i class="fa-solid fa-cash-register" aria-hidden="true"></i>New sale</a>
    </div></section>
</main>
</body>
</html>
