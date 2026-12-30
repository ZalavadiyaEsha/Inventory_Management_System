<?php
session_start();
require_once '../config/db.php';
require_once '../includes/sales_schema.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }
if (!ensure_sales_schema($conn)) { http_response_code(500); exit('Unable to load sales right now.'); }

$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
if (!in_array($status, ['', 'Completed', 'Cancelled'], true)) $status = '';
$from = trim((string)($_GET['date_from'] ?? ''));
$to = trim((string)($_GET['date_to'] ?? ''));
$validDate = static fn($date): bool => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
if ($from !== '' && !$validDate($from)) $from = '';
if ($to !== '' && !$validDate($to)) $to = '';
$where = [];
$params = [];
$types = '';
if ($search !== '') {
    $where[] = '(CAST(s.sale_id AS CHAR) LIKE ? OR p.product_name LIKE ? OR u.name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}
if ($status !== '') { $where[] = 's.status = ?'; $params[] = $status; $types .= 's'; }
if ($from !== '') { $where[] = 's.sale_date >= ?'; $params[] = $from; $types .= 's'; }
if ($to !== '') { $where[] = 's.sale_date <= ?'; $params[] = $to; $types .= 's'; }
$sql = "SELECT s.sale_id, s.sale_date, s.total_amount, s.status, COALESCE(u.name, 'Walk-in customer') AS customer_name, COALESCE(a.name, '—') AS sold_by, GROUP_CONCAT(DISTINCT p.product_name ORDER BY p.product_name SEPARATOR ', ') AS products, SUM(si.quantity) AS quantity, CASE WHEN COUNT(DISTINCT si.product_id) = 1 THEN MAX(si.price) ELSE NULL END AS unit_price FROM sales s LEFT JOIN users u ON u.user_id = s.user_id LEFT JOIN admins a ON a.admin_id = s.admin_id LEFT JOIN sale_items si ON si.sale_id = s.sale_id LEFT JOIN products p ON p.product_id = si.product_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' GROUP BY s.sale_id, s.sale_date, s.total_amount, s.status, u.name, a.name ORDER BY s.sale_date DESC, s.sale_id DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') { $bind = [&$types]; foreach ($params as &$param) $bind[] = &$param; call_user_func_array([$stmt, 'bind_param'], $bind); unset($param); }
$stmt->execute();
$sales = $stmt->get_result();
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$flashError = $_SESSION['flash_error'] ?? $_SESSION['error'] ?? '';
$flash = $_SESSION['flash_success'] ?? $_SESSION['success'] ?? $flashError;
$flashType = $flashError !== '' && $flash === $flashError ? 'error' : 'success';
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Sales | Admin Console</title>
<link rel="stylesheet" href="../assets/ims-design-system.css"><link rel="stylesheet" href="../assets/admin-panel.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="../assets/ims-navigation.js" defer></script>
<style>
.sales-page{margin-left:252px;min-height:100vh;padding:1.5rem 2rem 2.5rem;background:#f5f7fb;color:#172033}.sales-page h1{margin:0;font-size:1.6rem}.sales-page .top-header-bar{margin:-1.5rem -2rem 0;padding:0 2rem}.sales-heading{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin:26px 0 20px}.sales-heading p{margin:6px 0 0;color:#64748b;font-size:.9rem}.sales-add,.sales-action{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;text-decoration:none;font-weight:700;border-radius:8px}.sales-add{min-height:42px;padding:0 15px;color:#fff;background:#2563eb}.sales-filters{display:grid;grid-template-columns:minmax(220px,1.5fr) repeat(3,minmax(135px,1fr)) auto;gap:10px;margin-bottom:15px;padding:14px;background:#fff;border:1px solid #e2e8f0;border-radius:10px}.sales-filters input,.sales-filters select{width:100%;height:40px;padding:0 10px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#334155;font:inherit;font-size:.83rem}.sales-filter-actions{display:flex;gap:7px}.sales-filter-actions button,.sales-filter-actions a{display:inline-flex;align-items:center;justify-content:center;padding:0 12px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#475569;text-decoration:none;font:inherit;font-size:.82rem;font-weight:650;cursor:pointer}.sales-filter-actions button{border-color:#2563eb;background:#2563eb;color:#fff}.sales-table-card{overflow-x:auto;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 2px 8px rgba(15,23,42,.035)}.sales-table{width:100%;min-width:960px;border-collapse:collapse}.sales-table th,.sales-table td{padding:13px 12px;border-bottom:1px solid #e8edf3;text-align:left;vertical-align:middle}.sales-table th{background:#f8fafc;color:#64748b;font-size:.7rem;text-transform:uppercase;letter-spacing:.04em}.sales-table td{color:#334155;font-size:.83rem}.sales-id{font-weight:750;color:#1d4ed8;white-space:nowrap}.sales-product{max-width:230px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sales-total{font-weight:750;color:#0f172a;white-space:nowrap}.sales-status{display:inline-flex;padding:5px 9px;border-radius:999px;font-size:.72rem;font-weight:700}.sales-status.completed{background:#dcfce7;color:#166534}.sales-status.cancelled{background:#fee2e2;color:#991b1b}.sales-action{padding:7px 9px;color:#1d4ed8;background:#eff6ff;font-size:.77rem;white-space:nowrap}.sales-empty{text-align:center!important;padding:40px!important;color:#64748b!important}.sales-notice{margin-bottom:14px;padding:11px 14px;border-radius:8px;background:#dcfce7;color:#166534}.sales-notice.error{background:#fee2e2;color:#991b1b}@media(max-width:1050px){.sales-filters{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.sales-page{margin-left:0;padding:1rem;padding-top:4rem}.sales-page .top-header-bar{margin:-4rem -1rem 0;padding:0 1rem}.sales-heading{align-items:flex-start;flex-direction:column}.sales-filters{grid-template-columns:1fr}.sales-filter-actions>*{min-height:39px;flex:1}}
</style></head><body>
<?php include '../includes/admin_sidebar.php'; ?><main class="sales-page">
<?php include '../includes/admin_header.php'; ?>
<header class="sales-heading"><div><h1><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Sales</h1><p>View and manage all completed product sales.</p></div><a class="sales-add" href="add_sale.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Sale</a></header>
<?php if ($flash !== ''): ?><div class="sales-notice <?php echo $escape($flashType === 'error' ? 'error' : ''); ?>" role="status"><?php echo $escape($flash); ?></div><?php endif; ?>
<form class="sales-filters" method="get" action="sales.php"><input type="search" name="q" value="<?php echo $escape($search); ?>" placeholder="Search sale ID, product, customer"><select name="status"><option value="">All statuses</option><option value="Completed" <?php echo $status === 'Completed' ? 'selected' : ''; ?>>Completed</option><option value="Cancelled" <?php echo $status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option></select><input type="date" name="date_from" aria-label="From date" value="<?php echo $escape($from); ?>"><input type="date" name="date_to" aria-label="To date" value="<?php echo $escape($to); ?>"><div class="sales-filter-actions"><button type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filter</button><a href="sales.php">Clear</a></div></form>
<section class="sales-table-card" aria-label="Sales records"><table class="sales-table"><thead><tr><th>Sale ID</th><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total Amount</th><th>Sold By</th><th>Sale Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if ($sales->num_rows): while ($sale = $sales->fetch_assoc()): $statusClass = strtolower((string)$sale['status']); ?>
<tr><td><span class="sales-id">SAL-<?php echo str_pad((string)$sale['sale_id'], 3, '0', STR_PAD_LEFT); ?></span></td><td><div class="sales-product" title="<?php echo $escape($sale['products'] ?: 'Product unavailable'); ?>"><?php echo $escape($sale['products'] ?: 'Product unavailable'); ?></div></td><td><?php echo (int)($sale['quantity'] ?? 0); ?></td><td><?php echo $sale['unit_price'] === null ? '—' : '₹' . format_inr($sale['unit_price']); ?></td><td><span class="sales-total">₹<?php echo format_inr($sale['total_amount']); ?></span></td><td><?php echo $escape($sale['sold_by']); ?></td><td><?php echo $escape(date('M j, Y', strtotime($sale['sale_date']))); ?></td><td><span class="sales-status <?php echo $escape($statusClass); ?>"><?php echo $escape($sale['status']); ?></span></td><td><a class="sales-action" href="view_sale.php?id=<?php echo (int)$sale['sale_id']; ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> View</a></td></tr>
<?php endwhile; else: ?><tr><td colspan="9" class="sales-empty"><i class="fa-solid fa-receipt" aria-hidden="true"></i><p>No Sales Found</p><a href="add_sale.php">+ New Sale</a></td></tr><?php endif; ?>
</tbody></table></section></main></body></html>
<?php $stmt->close(); ?>
