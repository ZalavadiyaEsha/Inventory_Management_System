<?php
session_start();
include "../config/db.php";

$product_id = filter_var($_GET['id'] ?? $_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_return_to'] = $product_id && $product_id > 0 ? 'product_details.php?id=' . $product_id : 'products.php';
    header("Location: login.php");
    exit();
}
$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) {
    $_SESSION['user_return_to'] = 'products.php';
    header("Location: login.php");
    exit();
}
if (!$product_id || $product_id < 1) {
    header('Location: products.php');
    exit();
}

if (empty($_SESSION['product_details_csrf'])) $_SESSION['product_details_csrf'] = bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['continue_to_confirmation'])) {
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    if (!hash_equals($_SESSION['product_details_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your session expired. Please refresh and try again.';
    } elseif (!$quantity || $quantity < 1) {
        $error = 'Select a quantity of at least one.';
    } else {
        $check = $conn->prepare('SELECT quantity FROM products WHERE product_id = ? LIMIT 1');
        $check->bind_param('i', $product_id);
        $check->execute();
        $availability = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$availability) {
            header('Location: products.php');
            exit();
        }
        $available_stock = max(0, (int) $availability['quantity']);
        if ($quantity > $available_stock) {
            $error = 'Only ' . $available_stock . ' units are available.';
        } else {
            $_SESSION['purchase_checkout'] = ['product_id' => $product_id, 'quantity' => $quantity];
            header('Location: confirm_order.php');
            exit();
        }
    }
}

$stmt = $conn->prepare("SELECT p.product_id, p.product_name, p.price, p.quantity, p.description, p.image, c.category_name FROM products AS p LEFT JOIN categories AS c ON c.category_id = p.category_id WHERE p.product_id = ? LIMIT 1");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) {
    header('Location: products.php');
    exit();
}
$available_stock = max(0, (int) ($product['quantity'] ?? 0));
$imageName = basename((string) ($product['image'] ?? ''));
$imagePath = '../uploads/' . $imageName;
$hasImage = $imageName !== '' && is_file(__DIR__ . '/../uploads/' . $imageName);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?> | IMS</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/user-side.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        .detail-main{flex:1;min-width:0;padding:2rem;overflow:auto}.detail-wrap{max-width:1100px;margin:1rem auto}.detail-card{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:clamp(1.5rem,4vw,3rem);padding:clamp(1rem,3vw,2rem);background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 8px 30px #0f172a0b}.detail-image{min-height:390px;display:grid;place-items:center;padding:1.25rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px}.detail-image img{display:block;max-width:100%;width:100%;height:420px;object-fit:contain}.detail-image .no-image{color:#94a3b8;font-size:3rem}.detail-info{align-self:center}.detail-category{display:inline-block;padding:6px 11px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-size:.8rem;font-weight:700}.detail-info h1{margin:1rem 0 .65rem;color:#0f172a;font-size:clamp(1.7rem,3vw,2.3rem)}.detail-price{margin:0 0 1rem;color:#1d4ed8;font-size:1.8rem;font-weight:800}.detail-stock{display:flex;align-items:center;gap:.5rem;color:#475569;font-weight:600}.detail-description{margin:1rem 0 1.35rem;color:#64748b;line-height:1.7}.quantity-label{display:block;margin-bottom:.55rem;color:#334155;font-size:.9rem;font-weight:700}.quantity-control{display:inline-flex;align-items:center;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden}.quantity-control button{width:42px;height:42px;border:0;background:#f8fafc;color:#334155;font-size:1.15rem;cursor:pointer}.quantity-control button:disabled{color:#cbd5e1;cursor:not-allowed}.quantity-control input{width:58px;height:42px;border:0;border-left:1px solid #e2e8f0;border-right:1px solid #e2e8f0;text-align:center;font-weight:700;appearance:textfield}.quantity-control input::-webkit-inner-spin-button,.quantity-control input::-webkit-outer-spin-button{appearance:none;margin:0}.buy-button{display:flex;align-items:center;justify-content:center;gap:.55rem;width:100%;max-width:350px;margin-top:1rem;padding:13px 18px;border:0;border-radius:10px;background:#2563eb;color:#fff;font-size:1rem;font-weight:700;cursor:pointer}.buy-button:hover{background:#1d4ed8}.buy-button:disabled{background:#94a3b8;cursor:not-allowed}.detail-alert{max-width:1100px;margin:12px auto;padding:12px 15px;border-radius:9px;background:#fee2e2;color:#991b1b;font-weight:600}.back-link{display:inline-flex;align-items:center;gap:.45rem;margin-bottom:1rem;color:#475569;text-decoration:none;font-weight:600}.back-link:hover{color:#1d4ed8}@media(max-width:800px){.detail-main{padding:1rem;padding-top:4rem}.detail-card{grid-template-columns:1fr}.detail-image{min-height:270px}.detail-image img{height:300px}}
    </style>
</head>
<body>
<?php include '../includes/user_sidebar.php'; ?>
<main class="detail-main">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="detail-wrap">
        <a class="back-link" href="products.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to products</a>
        <?php if ($error !== ''): ?><div class="detail-alert" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <article class="detail-card">
            <div class="detail-image">
                <?php if ($hasImage): ?><img src="<?php echo htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php else: ?><i class="fa-regular fa-image no-image" aria-hidden="true"></i><?php endif; ?>
            </div>
            <div class="detail-info">
                <span class="detail-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?></span>
                <h1><?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="detail-price">₹<?php echo format_inr($product['price']); ?></p>
                <div class="detail-stock"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Available stock: <?php echo $available_stock; ?></div>
                <p class="detail-description"><?php echo nl2br(htmlspecialchars(trim((string) ($product['description'] ?? '')) !== '' ? $product['description'] : 'No description available.', ENT_QUOTES, 'UTF-8')); ?></p>
                <form method="post" id="buyForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['product_details_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
                    <label class="quantity-label" for="quantity">Quantity</label>
                    <div class="quantity-control">
                        <button type="button" id="quantityMinus" aria-label="Decrease quantity" <?php echo $available_stock < 1 ? 'disabled' : ''; ?>>−</button>
                        <input id="quantity" name="quantity" type="number" min="1" max="<?php echo $available_stock; ?>" value="1" required <?php echo $available_stock < 1 ? 'disabled' : ''; ?>>
                        <button type="button" id="quantityPlus" aria-label="Increase quantity" <?php echo $available_stock < 1 ? 'disabled' : ''; ?>>+</button>
                    </div>
                    <div id="stockMessage" style="min-height:1.3rem;margin-top:.45rem;color:#b91c1c;font-size:.82rem" aria-live="polite"></div>
                    <button class="buy-button" type="submit" name="continue_to_confirmation" value="1" <?php echo $available_stock < 1 ? 'disabled' : ''; ?>><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Buy Now</button>
                </form>
            </div>
        </article>
    </div>
</main>
<script>
(() => {
    const input = document.getElementById('quantity');
    const minus = document.getElementById('quantityMinus');
    const plus = document.getElementById('quantityPlus');
    const message = document.getElementById('stockMessage');
    if (!input || input.disabled) return;
    const maximum = Number(input.max);
    const sync = () => {
        let value = Number.parseInt(input.value, 10);
        if (!Number.isFinite(value) || value < 1) value = 1;
        if (value > maximum) { value = maximum; message.textContent = `Only ${maximum} units are available.`; }
        else message.textContent = '';
        input.value = String(value);
        minus.disabled = value <= 1;
        plus.disabled = value >= maximum;
    };
    minus.addEventListener('click', () => { input.value = String(Number(input.value) - 1); sync(); });
    plus.addEventListener('click', () => { input.value = String(Number(input.value) + 1); sync(); });
    input.addEventListener('input', sync);
    document.getElementById('buyForm').addEventListener('submit', event => { sync(); if (Number(input.value) > maximum) event.preventDefault(); });
    sync();
})();
</script>
</body>
</html>
