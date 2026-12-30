<?php
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../config/db.php';
require_once '../includes/purchase_request_schema.php';
if (!ensure_purchase_requests_table($conn)) {
    error_log('Unable to verify purchase_requests table for new request form: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to create a purchase request. Please try again.');
}
if (empty($_SESSION['admin_purchase_request_csrf'])) {
    $_SESSION['admin_purchase_request_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'error';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['admin_purchase_request_csrf'], $token)) {
        $message = 'Your session expired. Please try again.';
    } elseif (!$userId || $userId < 1 || !$productId || $productId < 1 || !$quantity || $quantity < 1) {
        $message = 'Select a user and product, and enter a quantity greater than zero.';
    } else {
        try {
            $userStatement = $conn->prepare('SELECT user_id, name FROM users WHERE user_id = ? LIMIT 1');
            $userStatement->bind_param('i', $userId);
            $userStatement->execute();
            $user = $userStatement->get_result()->fetch_assoc();
            $userStatement->close();

            $productStatement = $conn->prepare('SELECT product_id, product_name, price FROM products WHERE product_id = ? LIMIT 1');
            $productStatement->bind_param('i', $productId);
            $productStatement->execute();
            $product = $productStatement->get_result()->fetch_assoc();
            $productStatement->close();

            if (!$user || !$product || !is_numeric($product['price']) || (float)$product['price'] < 0) {
                $message = 'The selected user or product could not be found.';
            } else {
                $unitPrice = (float)$product['price'];
                $totalAmount = round($unitPrice * $quantity, 2);
                $insert = $conn->prepare("INSERT INTO purchase_requests (user_id, user_name, product_id, product_name, quantity, unit_price, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
                $insert->bind_param('isisidd', $userId, $user['name'], $productId, $product['product_name'], $quantity, $unitPrice, $totalAmount);
                $insert->execute();
                $insert->close();
                $_SESSION['purchase_request_notice'] = ['type' => 'success', 'text' => 'Purchase request created and marked Pending.'];
                header('Location: purchase_requests.php');
                exit();
            }
        } catch (Throwable $error) {
            error_log('Unable to create purchase request: ' . $error->getMessage());
            $message = 'Unable to create this request. Please try again.';
        }
    }
}

try {
    $usersResult = $conn->query('SELECT user_id, name FROM users ORDER BY name ASC');
    $users = $usersResult->fetch_all(MYSQLI_ASSOC);
    $productsResult = $conn->query('SELECT product_id, product_name, price FROM products ORDER BY product_name ASC');
    $products = $productsResult->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $error) {
    error_log('Unable to load purchase request form options: ' . $error->getMessage());
    http_response_code(500);
    exit('Unable to load the request form. Please try again.');
}
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Purchase Request | Admin Console</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/admin-panel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .new-request-page{margin-left:252px;min-height:100vh;padding:1.5rem 2rem 2.5rem;background:#f5f7fb;color:#172033}.new-request-page h1{margin:0;font-size:1.6rem}.new-request-page .top-header-bar{margin:-1.5rem -2rem 0;padding:0 2rem}.new-request-heading{margin:26px 0 20px}.new-request-heading p{margin:6px 0 0;color:#64748b;font-size:.9rem}.new-request-card{max-width:720px;padding:22px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 2px 8px rgba(15,23,42,.035)}.new-request-form{display:grid;grid-template-columns:1fr 1fr;gap:17px}.new-request-field label{display:block;margin-bottom:7px;color:#475569;font-size:.8rem;font-weight:650}.new-request-field select,.new-request-field input{width:100%;height:42px;padding:0 11px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#263449;font:inherit;font-size:.85rem}.new-request-field.full{grid-column:1/-1}.new-request-message{margin-bottom:16px;padding:12px 14px;border-radius:8px;background:#fef2f2;color:#991b1b;font-size:.87rem}.new-request-actions{display:flex;gap:9px;margin-top:4px}.new-request-actions button,.new-request-actions a{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:41px;padding:0 14px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#475569;text-decoration:none;font-size:.83rem;font-weight:650;cursor:pointer}.new-request-actions button{border-color:#2563eb;background:#2563eb;color:#fff}@media(max-width:760px){.new-request-page{margin-left:0;padding:1rem;padding-top:4rem}.new-request-page .top-header-bar{margin:-4rem -1rem 0;padding:0 1rem}.new-request-card{padding:17px}}@media(max-width:520px){.new-request-form{grid-template-columns:1fr}.new-request-field.full{grid-column:auto}.new-request-actions{flex-direction:column}.new-request-actions>*{width:100%}}
    </style>
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>
<main class="new-request-page">
    <?php include '../includes/admin_header.php'; ?>
    <div class="new-request-heading"><h1><i class="fa-solid fa-cart-plus" aria-hidden="true"></i> New Purchase Request</h1><p>Create a pending product request for an existing user.</p></div>
    <section class="new-request-card" aria-label="Create purchase request">
        <?php if ($message !== ''): ?><div class="new-request-message" role="alert"><?php echo $escape($message); ?></div><?php endif; ?>
        <?php if (!$users || !$products): ?><p>At least one user and one product are required to create a purchase request.</p><?php else: ?>
        <form method="post" class="new-request-form">
            <input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['admin_purchase_request_csrf']); ?>">
            <div class="new-request-field"><label for="requestUser">Requested for</label><select id="requestUser" name="user_id" required><option value="">Select a user</option><?php foreach ($users as $user): ?><option value="<?php echo (int)$user['user_id']; ?>" <?php echo (string)($_POST['user_id'] ?? '') === (string)$user['user_id'] ? 'selected' : ''; ?>><?php echo $escape($user['name']); ?></option><?php endforeach; ?></select></div>
            <div class="new-request-field"><label for="requestProduct">Product</label><select id="requestProduct" name="product_id" required><option value="">Select a product</option><?php foreach ($products as $product): ?><option value="<?php echo (int)$product['product_id']; ?>" <?php echo (string)($_POST['product_id'] ?? '') === (string)$product['product_id'] ? 'selected' : ''; ?>><?php echo $escape($product['product_name']); ?> — ₹<?php echo number_format((float)$product['price'], 2); ?></option><?php endforeach; ?></select></div>
            <div class="new-request-field"><label for="requestQuantity">Quantity</label><input id="requestQuantity" type="number" name="quantity" min="1" step="1" value="<?php echo $escape($_POST['quantity'] ?? '1'); ?>" required></div>
            <div class="new-request-field full"><div class="new-request-actions"><button type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i> Create Request</button><a href="purchase_requests.php">Cancel</a></div></div>
        </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
