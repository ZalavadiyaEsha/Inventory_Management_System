<?php
session_start();
require_once '../config/db.php';
require_once '../includes/purchase_request_schema.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) {
    header('Location: login.php');
    exit();
}
if (!ensure_purchase_requests_table($conn)) {
    http_response_code(500);
    exit('Orders could not be loaded. Please try again later.');
}

$summaryStmt = $conn->prepare("SELECT COUNT(*) AS total_orders, SUM(status = 'Pending') AS pending_orders, SUM(status = 'Approved') AS approved_orders, SUM(status = 'Completed') AS completed_orders FROM purchase_requests WHERE user_id = ? AND request_source = 'user_checkout'");
$summaryStmt->bind_param('i', $user_id);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc() ?: [];
$summaryStmt->close();

$stmt = $conn->prepare("SELECT r.id, r.product_id, r.product_name, r.quantity, r.unit_price, r.total_amount, r.status, r.created_at, p.image, c.category_name FROM purchase_requests r LEFT JOIN products p ON p.product_id = r.product_id LEFT JOIN categories c ON c.category_id = p.category_id WHERE r.user_id = ? AND r.request_source = 'user_checkout' ORDER BY r.created_at DESC, r.id DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$orders = $stmt->get_result();
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusClass = static function ($status): string {
    $known = ['pending', 'approved', 'rejected', 'completed', 'cancelled'];
    $normalized = strtolower((string)$status);
    return in_array($normalized, $known, true) ? 'status-' . $normalized : 'status-other';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | IMS</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/user-side.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .orders-main{box-sizing:border-box;width:calc(100% - 250px);max-width:calc(100% - 250px);min-width:0;margin-left:250px;padding:2rem;overflow:visible;background:#f8fafc}.orders-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:1.5rem;margin:1rem 0 1.5rem}.orders-heading h1{margin:0;color:#0f172a}.orders-heading p{margin:.45rem 0 0;color:#64748b}.orders-summary{display:grid;grid-template-columns:repeat(4,minmax(100px,1fr));gap:.65rem}.summary-item{min-width:0;padding:.75rem .9rem;background:#fff;border:1px solid #e2e8f0;border-radius:11px}.summary-item span{display:block;color:#64748b;font-size:.75rem}.summary-item strong{display:block;margin-top:.2rem;color:#0f172a;font-size:1.2rem}.orders-card{width:100%;max-width:100%;box-sizing:border-box;background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 5px 18px #0f172a08}.orders-table-container{width:100%;max-width:100%;overflow-x:auto;overflow-y:hidden;box-sizing:border-box;-webkit-overflow-scrolling:touch}.orders-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}.orders-table th,.orders-table td{text-align:left;padding:12px 10px;border-bottom:1px solid #e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.orders-table th{background:#f8fafc;color:#475569;font-size:.7rem;text-transform:uppercase;letter-spacing:.035em}.orders-table td{color:#1e293b;font-size:.82rem}.orders-table tbody tr:last-child td{border-bottom:0}.orders-table th:nth-child(1){width:10%}.orders-table th:nth-child(2){width:22%}.orders-table th:nth-child(3){width:7%}.orders-table th:nth-child(4){width:11%}.orders-table th:nth-child(5){width:12%}.orders-table th:nth-child(6){width:13%}.orders-table th:nth-child(7){width:12%}.orders-table th:nth-child(8){width:13%}.orders-table td:nth-child(2){overflow:visible}.product-cell{display:flex;align-items:center;gap:.55rem;min-width:0;white-space:normal}.product-thumb{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;overflow:hidden;border:1px solid #e2e8f0;border-radius:9px;background:#f1f5f9;color:#94a3b8}.product-thumb img{width:100%;height:100%;object-fit:cover}.product-copy{min-width:0;overflow:hidden}.product-copy strong,.product-copy small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.product-copy strong{color:#0f172a}.product-copy small{margin-top:.2rem;color:#64748b}.order-code{font-weight:750;color:#334155}.orders-table .status-badge{display:inline-flex;align-items:center;padding:5px 8px;border-radius:999px;font-size:.7rem;font-weight:700;white-space:nowrap;overflow:visible;text-overflow:clip}.status-pending{background:#fef3c7;color:#92400e}.status-approved,.status-completed{background:#dcfce7;color:#166534}.status-rejected,.status-cancelled{background:#fee2e2;color:#991b1b}.status-other{background:#e2e8f0;color:#475569}.orders-table td.actions-cell{overflow:visible;white-space:nowrap}.order-view{display:inline-flex;align-items:center;gap:.35rem;padding:6px 8px;border:1px solid #c7d2fe;border-radius:8px;background:#eef2ff;color:#4338ca;font-weight:700;text-decoration:none;font-size:.76rem;white-space:nowrap}.order-view:hover{background:#e0e7ff}.empty-orders{text-align:center!important;padding:3rem!important;color:#64748b!important;white-space:normal!important;overflow:visible!important}.empty-orders i{display:block;margin-bottom:.75rem;color:#94a3b8;font-size:1.5rem}@media(max-width:1100px){.orders-table{min-width:850px}}@media(max-width:992px){.orders-main{width:100%;max-width:100%;margin-left:0;padding:2rem}.orders-heading{flex-direction:column}.orders-summary{width:100%}}@media(max-width:700px){.orders-main{padding:1rem;padding-top:4rem}.orders-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.orders-heading{margin-top:.5rem}}
    </style>
</head>
<body>
<?php include '../includes/user_sidebar.php'; ?>
<main class="orders-main">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="orders-heading">
        <div><p class="orders-breadcrumb" style="font-size:.82rem;font-weight:600">User Console / Orders</p><h1>My Orders</h1><p>View and track all your orders in one place.</p></div>
        <section class="orders-summary" aria-label="Order summary">
            <div class="summary-item"><span>Total Orders</span><strong><?php echo (int)($summary['total_orders'] ?? 0); ?></strong></div>
            <div class="summary-item"><span>Pending</span><strong><?php echo (int)($summary['pending_orders'] ?? 0); ?></strong></div>
            <div class="summary-item"><span>Approved</span><strong><?php echo (int)($summary['approved_orders'] ?? 0); ?></strong></div>
            <div class="summary-item"><span>Completed</span><strong><?php echo (int)($summary['completed_orders'] ?? 0); ?></strong></div>
        </section>
    </div>
    <section class="orders-card" aria-label="Your orders">
        <div class="orders-table-container">
        <table class="orders-table">
            <thead><tr><th>Order ID</th><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Total Amount</th><th>Order Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($orders->num_rows): while ($order = $orders->fetch_assoc()):
                $displayOrderId = 'ORD-' . str_pad((string)$order['id'], 3, '0', STR_PAD_LEFT);
                $imageName = basename((string)($order['image'] ?? ''));
                $hasImage = $imageName !== '' && is_file(__DIR__ . '/../uploads/' . $imageName);
            ?>
                <tr>
                    <td><span class="order-code"><?php echo $escape($displayOrderId); ?></span></td>
                    <td><div class="product-cell"><span class="product-thumb"><?php if ($hasImage): ?><img src="../uploads/<?php echo $escape($imageName); ?>" alt=""><?php else: ?><i class="fa-regular fa-image" aria-hidden="true"></i><?php endif; ?></span><span class="product-copy"><strong><?php echo $escape($order['product_name']); ?></strong><small><?php echo $escape($order['category_name'] ?: 'Category unavailable'); ?></small></span></div></td>
                    <td><?php echo (int)$order['quantity']; ?></td>
                    <td>₹<?php echo format_inr($order['unit_price']); ?></td>
                    <td><strong>₹<?php echo format_inr($order['total_amount']); ?></strong></td>
                    <td><?php echo $escape(date('M j, Y', strtotime($order['created_at']))); ?></td>
                    <td><span class="status-badge <?php echo $escape($statusClass($order['status'])); ?>"><?php echo $escape($order['status']); ?></span></td>
                    <td class="actions-cell"><a class="order-view" href="order_details.php?id=<?php echo (int)$order['id']; ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> View</a></td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="8" class="empty-orders"><i class="fa-solid fa-receipt" aria-hidden="true"></i>No orders yet. Orders you place from the products catalog will appear here.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
</body>
</html>
<?php $stmt->close(); ?>
