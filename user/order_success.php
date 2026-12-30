<?php
session_start();
include "../config/db.php";
require_once "../includes/purchase_request_schema.php";

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
$request_id = filter_var($_SESSION['purchase_success_request_id'] ?? null, FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1 || !$request_id || $request_id < 1 || !ensure_purchase_requests_table($conn)) {
    header('Location: orders.php');
    exit();
}

$stmt = $conn->prepare('SELECT id, product_name, quantity, total_amount, status FROM purchase_requests WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $request_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) {
    unset($_SESSION['purchase_success_request_id']);
    header('Location: orders.php');
    exit();
}
$displayRequestId = 'REQ-' . str_pad((string) $order['id'], 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Request Submitted | IMS</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/user-side.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .success-main{flex:1;min-width:0;padding:2rem;overflow:auto}.success-card{max-width:650px;margin:4vh auto;padding:clamp(1.5rem,4vw,2.5rem);background:#fff;border:1px solid #e2e8f0;border-radius:18px;text-align:center;box-shadow:0 8px 30px #0f172a0b}.success-icon{display:grid;place-items:center;width:64px;height:64px;margin:0 auto 1rem;border-radius:50%;background:#dcfce7;color:#15803d;font-size:1.7rem}.success-card h1{margin:.25rem 0;color:#0f172a}.success-card>p{color:#64748b;line-height:1.6}.success-summary{margin:1.5rem 0;padding:1rem 1.1rem;border-radius:12px;background:#f8fafc;text-align:left}.success-summary div{display:flex;justify-content:space-between;gap:1rem;padding:.55rem 0;color:#475569}.success-summary strong{color:#1e293b;text-align:right}.success-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:.78rem;font-weight:700}.success-actions{display:flex;justify-content:center;gap:.75rem;flex-wrap:wrap}.success-actions a{display:inline-flex;align-items:center;gap:.5rem;padding:11px 15px;border-radius:9px;background:#2563eb;color:#fff;font-weight:700;text-decoration:none}.success-actions a.secondary{background:#eff6ff;color:#1d4ed8}@media(max-width:700px){.success-main{padding:1rem;padding-top:4rem}}
    </style>
</head>
<body>
<?php include '../includes/user_sidebar.php'; ?>
<main class="success-main">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <article class="success-card">
        <div class="success-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
        <h1>Order Request Submitted</h1>
        <p>Your purchase request has been submitted successfully. Your order is waiting for admin approval.</p>
        <section class="success-summary" aria-label="Submitted order details">
            <div><span>Order ID</span><strong><?php echo htmlspecialchars($displayRequestId, ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><span>Product</span><strong><?php echo htmlspecialchars($order['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div><span>Quantity</span><strong><?php echo (int) $order['quantity']; ?></strong></div>
            <div><span>Total</span><strong>₹<?php echo format_inr($order['total_amount']); ?></strong></div>
            <div><span>Status</span><strong><span class="success-status"><?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?></span></strong></div>
        </section>
        <div class="success-actions">
            <a href="orders.php"><i class="fa-solid fa-list" aria-hidden="true"></i> View My Orders</a>
            <a class="secondary" href="products.php"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Continue Shopping</a>
        </div>
    </article>
</main>
</body>
</html>
