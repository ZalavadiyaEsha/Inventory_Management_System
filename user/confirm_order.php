<?php
session_start();
include "../config/db.php";
require_once "../includes/purchase_request_schema.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_return_to'] = 'confirm_order.php';
    header('Location: login.php');
    exit();
}
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
$checkout = $_SESSION['purchase_checkout'] ?? null;
if (!$user_id || $user_id < 1) {
    $_SESSION['user_return_to'] = 'products.php';
    header('Location: login.php');
    exit();
}
if (!is_array($checkout) || empty($checkout['product_id']) || empty($checkout['quantity'])) {
    header('Location: products.php');
    exit();
}
if (!ensure_purchase_requests_table($conn)) {
    http_response_code(500);
    exit('Purchase requests could not be initialized.');
}
if (empty($_SESSION['confirm_order_csrf'])) $_SESSION['confirm_order_csrf'] = bin2hex(random_bytes(32));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_purchase'])) {
    if (!hash_equals($_SESSION['confirm_order_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        try {
            $conn->begin_transaction();
            $product_id = (int) $checkout['product_id'];
            $quantity = (int) $checkout['quantity'];
            $product_stmt = $conn->prepare('SELECT product_name, price, quantity FROM products WHERE product_id = ? LIMIT 1 FOR UPDATE');
            $product_stmt->bind_param('i', $product_id);
            $product_stmt->execute();
            $product = $product_stmt->get_result()->fetch_assoc();
            $product_stmt->close();
            if (!$product) throw new RuntimeException('This product is no longer available.');
            $available_stock = max(0, (int) $product['quantity']);
            if ($quantity < 1 || $quantity > $available_stock) {
                throw new RuntimeException('Only ' . $available_stock . ' units are available now. Please update your quantity.');
            }

            $user_stmt = $conn->prepare('SELECT name, email, phone FROM users WHERE user_id = ? LIMIT 1');
            $user_stmt->bind_param('i', $user_id);
            $user_stmt->execute();
            $user = $user_stmt->get_result()->fetch_assoc();
            $user_stmt->close();
            if (!$user) throw new RuntimeException('Your account could not be verified. Please sign in again.');

            $unit_price = (float) $product['price'];
            $total_amount = round($unit_price * $quantity, 2);
            if ($total_amount > 99999999.99) throw new RuntimeException('The order total exceeds the supported amount.');
            $insert = $conn->prepare("INSERT INTO purchase_requests (user_id, user_name, product_id, product_name, quantity, unit_price, total_amount, status, request_source) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', 'user_checkout')");
            $insert->bind_param('isisidd', $user_id, $user['name'], $product_id, $product['product_name'], $quantity, $unit_price, $total_amount);
            $insert->execute();
            $request_id = $conn->insert_id;
            $insert->close();
            $conn->commit();

            $_SESSION['purchase_success_request_id'] = $request_id;
            unset($_SESSION['purchase_checkout']);
            $_SESSION['confirm_order_csrf'] = bin2hex(random_bytes(32));
            header('Location: order_success.php');
            exit();
        } catch (Throwable $exception) {
            $conn->rollback();
            $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Unable to submit your purchase request right now.';
        }
    }
}

$product_id = (int) $checkout['product_id'];
$quantity = (int) $checkout['quantity'];
$product_stmt = $conn->prepare('SELECT p.product_name, p.price, p.quantity, p.image FROM products p WHERE p.product_id = ? LIMIT 1');
$product_stmt->bind_param('i', $product_id);
$product_stmt->execute();
$product = $product_stmt->get_result()->fetch_assoc();
$product_stmt->close();
if (!$product) {
    unset($_SESSION['purchase_checkout']);
    header('Location: products.php');
    exit();
}
$user_stmt = $conn->prepare('SELECT name, email, phone FROM users WHERE user_id = ? LIMIT 1');
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();
if (!$user) {
    header('Location: login.php');
    exit();
}
$unit_price = (float) $product['price'];
$total_amount = round($unit_price * $quantity, 2);
$available_stock = max(0, (int) $product['quantity']);
$imageName = basename((string) ($product['image'] ?? ''));
$imagePath = '../uploads/' . $imageName;
$hasImage = $imageName !== '' && is_file(__DIR__ . '/../uploads/' . $imageName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Order | IMS</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/user-side.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .confirm-main{flex:1;min-width:0;padding:2rem;overflow:auto}.confirm-wrap{max-width:850px;margin:1rem auto}.confirm-card{padding:clamp(1rem,3vw,2rem);background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 8px 30px #0f172a0b}.confirm-card h1{margin-top:0;color:#0f172a}.confirm-product{display:flex;align-items:center;gap:1rem;padding:1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px}.confirm-product img{width:96px;height:96px;object-fit:contain;background:white;border:1px solid #e2e8f0;border-radius:10px}.confirm-product h2{margin:0 0 .35rem;font-size:1.1rem}.confirm-subtitle{color:#64748b;font-size:.9rem}.confirm-lines{margin:1rem 0}.confirm-line{display:flex;justify-content:space-between;gap:1rem;padding:.8rem 0;border-bottom:1px solid #e2e8f0;color:#475569}.confirm-line.total{color:#0f172a;font-size:1.08rem;font-weight:800}.customer-info{margin-top:1.5rem;padding:1rem 1.1rem;background:#f8fafc;border-radius:12px}.customer-info h2{margin:0 0 .65rem;font-size:1rem}.customer-info p{margin:.35rem 0;color:#475569;overflow-wrap:anywhere}.confirm-actions{display:flex;justify-content:space-between;gap:.8rem;margin-top:1.5rem;flex-wrap:wrap}.confirm-actions a,.confirm-actions button{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:11px 16px;border-radius:9px;font-weight:700;text-decoration:none;cursor:pointer}.confirm-actions a{border:1px solid #cbd5e1;background:#fff;color:#334155}.confirm-actions button{border:0;background:#2563eb;color:#fff}.confirm-actions button:hover{background:#1d4ed8}.confirm-alert{margin-bottom:1rem;padding:12px 14px;border-radius:9px;background:#fee2e2;color:#991b1b;font-weight:600}.confirm-warning{margin-top:.75rem;color:#b45309;font-size:.85rem}@media(max-width:700px){.confirm-main{padding:1rem;padding-top:4rem}.confirm-product{align-items:flex-start}.confirm-product img{width:72px;height:72px}}
    </style>
</head>
<body>
<?php include '../includes/user_sidebar.php'; ?>
<main class="confirm-main">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="confirm-wrap">
        <article class="confirm-card">
            <h1>Confirm Your Order</h1>
            <p style="color:#64748b">Review the order and your account information before submitting it for admin approval.</p>
            <?php if ($error !== ''): ?><div class="confirm-alert" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <div class="confirm-product">
                <?php if ($hasImage): ?><img src="<?php echo htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
                <div><h2><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?></h2><span class="confirm-subtitle">Unit price: ₹<?php echo format_inr($unit_price); ?></span></div>
            </div>
            <div class="confirm-lines">
                <div class="confirm-line"><span>Quantity</span><strong><?php echo $quantity; ?></strong></div>
                <div class="confirm-line"><span>Subtotal</span><strong>₹<?php echo format_inr($total_amount); ?></strong></div>
                <div class="confirm-line total"><span>Order Total</span><strong>₹<?php echo format_inr($total_amount); ?></strong></div>
            </div>
            <section class="customer-info" aria-label="Delivery and account information">
                <h2>Account Information</h2>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?: 'N/A', ENT_QUOTES, 'UTF-8'); ?></p>
            </section>
            <?php if ($quantity > $available_stock): ?><p class="confirm-warning">Only <?php echo $available_stock; ?> units are available now. Return to product details and choose a new quantity.</p><?php endif; ?>
            <form method="post" class="confirm-actions">
                <a href="product_details.php?id=<?php echo $product_id; ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back</a>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['confirm_order_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="confirm_purchase" value="1" <?php echo $quantity > $available_stock ? 'disabled' : ''; ?>><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm Purchase</button>
            </form>
        </article>
    </div>
</main>
</body>
</html>
