<?php
session_start();
require_once '../config/db.php';
require_once '../includes/purchase_request_schema.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
$order_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) {
    header('Location: login.php');
    exit();
}
if (!$order_id || $order_id < 1 || !ensure_purchase_requests_table($conn)) {
    http_response_code(404);
    exit('Order not found.');
}
$stmt = $conn->prepare("SELECT r.id, r.product_id, r.product_name, r.quantity, r.unit_price, r.total_amount, r.status, r.created_at, r.user_name, p.image, c.category_name, u.name AS customer_name, u.email, u.phone FROM purchase_requests r LEFT JOIN products p ON p.product_id = r.product_id LEFT JOIN categories c ON c.category_id = p.category_id INNER JOIN users u ON u.user_id = r.user_id WHERE r.id = ? AND r.user_id = ? AND r.request_source = 'user_checkout' LIMIT 1");
$stmt->bind_param('ii', $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$displayOrderId = 'ORD-' . str_pad((string)$order['id'], 3, '0', STR_PAD_LEFT);
$imageName = basename((string)($order['image'] ?? ''));
$hasImage = $imageName !== '' && is_file(__DIR__ . '/../uploads/' . $imageName);
$statusKey = strtolower((string)$order['status']);
$statusClass = in_array($statusKey, ['pending','approved','rejected','completed','cancelled'], true) ? 'status-' . $statusKey : 'status-other';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $escape($displayOrderId); ?> | My Orders</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/user-side.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .detail-main{flex:1;min-width:0;padding:2rem;overflow:auto;background:#f8fafc}.detail-wrap{max-width:900px;margin:1rem auto}.detail-back{display:inline-flex;align-items:center;gap:.5rem;margin-bottom:1rem;color:#475569;text-decoration:none;font-weight:650}.detail-card{padding:clamp(1.2rem,3vw,2rem);background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 8px 30px #0f172a0b}.detail-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding-bottom:1.2rem;border-bottom:1px solid #e2e8f0}.detail-header h1{margin:0;color:#0f172a}.detail-header p{margin:.4rem 0 0;color:#64748b}.detail-status{white-space:nowrap}.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin:1.3rem 0}.detail-box{padding:1rem 1.1rem;border:1px solid #e2e8f0;border-radius:12px}.detail-box h2{margin:0 0 .8rem;color:#334155;font-size:.95rem}.detail-product{display:flex;align-items:center;gap:1rem}.detail-image{width:90px;height:90px;flex:0 0 90px;display:grid;place-items:center;overflow:hidden;border:1px solid #e2e8f0;border-radius:11px;background:#f1f5f9;color:#94a3b8;font-size:1.4rem}.detail-image img{width:100%;height:100%;object-fit:cover}.detail-product h3{margin:0;color:#0f172a}.detail-product p,.detail-customer p{margin:.4rem 0;color:#64748b;overflow-wrap:anywhere}.detail-lines{margin-top:1.2rem}.detail-line{display:flex;justify-content:space-between;gap:1rem;padding:.8rem 0;border-bottom:1px solid #e2e8f0;color:#475569}.detail-line:last-child{border-bottom:0}.detail-total{font-size:1.08rem;font-weight:800;color:#0f172a}.status-badge{display:inline-flex;padding:6px 10px;border-radius:999px;font-size:.78rem;font-weight:700}.status-pending{background:#fef3c7;color:#92400e}.status-approved,.status-completed{background:#dcfce7;color:#166534}.status-rejected,.status-cancelled{background:#fee2e2;color:#991b1b}.status-other{background:#e2e8f0;color:#475569}@media(max-width:640px){.detail-main{padding:1rem;padding-top:4rem}.detail-grid{grid-template-columns:1fr}.detail-header{flex-direction:column}.detail-product{align-items:flex-start}.detail-image{width:72px;height:72px;flex-basis:72px}}
    </style>
</head>
<body>
<?php include '../includes/user_sidebar.php'; ?>
<main class="detail-main">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="detail-wrap">
        <a class="detail-back" href="orders.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to My Orders</a>
        <article class="detail-card">
            <header class="detail-header"><div><h1>Order Details</h1><p><?php echo $escape($displayOrderId); ?> · Placed <?php echo $escape(date('M j, Y \a\t g:i A', strtotime($order['created_at']))); ?></p></div><span class="status-badge detail-status <?php echo $escape($statusClass); ?>"><?php echo $escape($order['status']); ?></span></header>
            <div class="detail-grid">
                <section class="detail-box"><h2>Product Information</h2><div class="detail-product"><span class="detail-image"><?php if ($hasImage): ?><img src="../uploads/<?php echo $escape($imageName); ?>" alt="<?php echo $escape($order['product_name']); ?>"><?php else: ?><i class="fa-regular fa-image" aria-hidden="true"></i><?php endif; ?></span><div><h3><?php echo $escape($order['product_name']); ?></h3><p><?php echo $escape($order['category_name'] ?: 'Category unavailable'); ?></p></div></div>
                    <div class="detail-lines"><div class="detail-line"><span>Quantity</span><strong><?php echo (int)$order['quantity']; ?></strong></div><div class="detail-line"><span>Unit price</span><strong>₹<?php echo format_inr($order['unit_price']); ?></strong></div><div class="detail-line detail-total"><span>Total price</span><strong>₹<?php echo format_inr($order['total_amount']); ?></strong></div></div>
                </section>
                <section class="detail-box detail-customer"><h2>Customer Information</h2><p><strong>Name:</strong> <?php echo $escape($order['customer_name'] ?: $order['user_name']); ?></p><p><strong>Email:</strong> <?php echo $escape($order['email']); ?></p><p><strong>Phone:</strong> <?php echo $escape($order['phone'] ?: 'Not provided'); ?></p></section>
            </div>
        </article>
    </div>
</main>
</body>
</html>
