<?php
session_start();

include "../config/db.php";
require_once '../includes/sales_schema.php';

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if (!ensure_sales_schema($conn)) {
    http_response_code(500);
    exit('Sales could not be initialized.');
}
if (empty($_SESSION['add_sale_csrf'])) $_SESSION['add_sale_csrf'] = bin2hex(random_bytes(32));

if (isset($_POST['add_sale'])) {
    $user_id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $product_id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $sale_date = trim((string)($_POST['sale_date'] ?? ''));
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['add_sale_csrf'], $token)) {
        $message = 'Your session expired. Please refresh and try again.';
    } elseif (!$user_id || $user_id < 1 || !$product_id || $product_id < 1 || !$quantity || $quantity < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sale_date) || !checkdate((int)substr($sale_date, 5, 2), (int)substr($sale_date, 8, 2), (int)substr($sale_date, 0, 4))) {
        $message = 'Please select a customer, product, valid sale date, and quantity greater than zero.';
    } else {
        try {
            $conn->begin_transaction();
            $customerStmt = $conn->prepare('SELECT user_id FROM users WHERE user_id = ? LIMIT 1');
            $customerStmt->bind_param('i', $user_id);
            $customerStmt->execute();
            $customerExists = (bool)$customerStmt->get_result()->fetch_assoc();
            $customerStmt->close();
            if (!$customerExists) throw new RuntimeException('Selected customer was not found.');

            $productStmt = $conn->prepare('SELECT product_id, price, quantity FROM products WHERE product_id = ? LIMIT 1 FOR UPDATE');
            $productStmt->bind_param('i', $product_id);
            $productStmt->execute();
            $product = $productStmt->get_result()->fetch_assoc();
            $productStmt->close();
            if (!$product) throw new RuntimeException('Selected product was not found.');
            $available = max(0, (int)$product['quantity']);
            if ($quantity > $available) throw new RuntimeException('Insufficient stock. Only ' . $available . ' units are available.');

            $unit_price = (float)$product['price'];
            $total_amount = round($unit_price * $quantity, 2);
            if ($total_amount > 99999999.99) throw new RuntimeException('The sale total exceeds the supported amount.');
            $admin_id = (int)$_SESSION['admin_id'];
            $saleStmt = $conn->prepare("INSERT INTO sales (user_id, admin_id, sale_date, total_amount, status) VALUES (?, ?, ?, ?, 'Completed')");
            $saleStmt->bind_param('iisd', $user_id, $admin_id, $sale_date, $total_amount);
            $saleStmt->execute();
            $sale_id = (int)$conn->insert_id;
            $saleStmt->close();

            $itemStmt = $conn->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
            $itemStmt->bind_param('iiid', $sale_id, $product_id, $quantity, $unit_price);
            $itemStmt->execute();
            $itemStmt->close();
            $stockStmt = $conn->prepare('UPDATE products SET quantity = quantity - ? WHERE product_id = ? AND quantity >= ?');
            $stockStmt->bind_param('iii', $quantity, $product_id, $quantity);
            $stockStmt->execute();
            if ($stockStmt->affected_rows !== 1) throw new RuntimeException('Stock changed while this sale was being saved. Please try again.');
            $stockStmt->close();
            $historyStmt = $conn->prepare("INSERT INTO stock_history (product_id, type, quantity) VALUES (?, 'OUT', ?)");
            $historyStmt->bind_param('ii', $product_id, $quantity);
            $historyStmt->execute();
            $historyStmt->close();
            $conn->commit();
            $_SESSION['flash_success'] = 'Sale transaction recorded successfully.';
            header('Location: sales.php');
            exit();
        } catch (Throwable $error) {
            $conn->rollback();
            error_log('Sale transaction failed: ' . $error->getMessage());
            $message = $error instanceof RuntimeException ? $error->getMessage() : 'Unable to save this sale right now. Please try again.';
        }
    }
    $message_type = 'error';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Sale | Management Console</title>
    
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
            
            /* Accent Colors */
            --indigo: #6366f1;
            --indigo-hover: #4f46e5;
            --emerald: #10b981;
            --rose: #f43f5e;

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

        /* Page Navigation Header */
        .page-navigation {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 2rem;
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

        /* Alert Styling */
        .alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 2rem;
            max-width: 720px;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.25);
            color: #fca5a5;
        }

        /* Form Card */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            max-width: 720px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        @media (max-width: 640px) {
            .form-group.full-width {
                grid-column: span 1;
            }
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: 0.02em;
        }

        .form-label span {
            color: var(--rose);
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: var(--text-muted);
            pointer-events: none;
            z-index: 2;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.75rem;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-main);
            font-size: 0.9rem;
            outline: none;
            transition: all 0.2s var(--transition-smooth);
            appearance: none;
        }

        select.form-control {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
            cursor: pointer;
        }

        select.form-control option {
            background: #151c2c;
            color: #f8fafc;
        }

        .form-control:focus {
            border-color: var(--indigo);
            background-color: rgba(255, 255, 255, 0.04);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        /* Calculated Total Revenue Banner */
        .total-banner {
            background: rgba(16, 185, 129, 0.06);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 12px;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 0.5rem;
            grid-column: span 2;
        }

        @media (max-width: 640px) {
            .total-banner {
                grid-column: span 1;
            }
        }

        .total-banner span {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .total-banner h3 {
            font-size: 1.25rem;
            color: var(--emerald);
            font-weight: 700;
        }

        /* Form Actions */
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--emerald), #059669);
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
            transition: all 0.25s var(--transition-smooth);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35);
        }

        .btn-cancel {
            display: inline-flex;
            align-items: center;
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .btn-cancel:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.04);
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

    <!-- Header Navigation -->
    <div class="page-navigation">
        <a href="sales.php" class="btn-back" title="Back to Sales">
            <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
        </a>
        <div class="page-title">
            <h1>Record New Sale</h1>
            <p>Process a new customer transaction and auto-update product inventory.</p>
        </div>
    </div>

    <!-- Alert Notification -->
    <?php if ($message != ""): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle" style="width: 20px; height: 20px;"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Container -->
    <div class="form-card">
        <form method="POST" action="add_sale.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['add_sale_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="form-grid">
                
                <!-- USER / CUSTOMER -->
                <div class="form-group full-width">
                    <label class="form-label" for="user_id">Customer <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="user" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <select name="user_id" id="user_id" class="form-control" required>
                            <option value="">Select Customer</option>
                            <?php
                            $user_query = "SELECT user_id, name, email FROM users ORDER BY name ASC";
                            $user_result = mysqli_query($conn, $user_query);
                            $selected_user = $_POST['user_id'] ?? '';

                            while ($user = mysqli_fetch_assoc($user_result)) {
                                $selected = ($selected_user == $user['user_id']) ? 'selected' : '';
                                echo "<option value='{$user['user_id']}' {$selected}>" 
                                    . htmlspecialchars($user['name']) 
                                    . " (" . htmlspecialchars($user['email']) . ")</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- PRODUCT -->
                <div class="form-group full-width">
                    <label class="form-label" for="product_id">Product <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="package" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <select name="product_id" id="product_id" class="form-control" required>
                            <option value="" data-price="0" data-stock="0">Select In-Stock Product</option>
                            <?php
                            $product_query = "SELECT product_id, product_name, price, quantity FROM products WHERE quantity > 0 ORDER BY product_name ASC";
                            $product_result = mysqli_query($conn, $product_query);
                            $selected_product = $_POST['product_id'] ?? '';

                            while ($product = mysqli_fetch_assoc($product_result)) {
                                $selected = ($selected_product == $product['product_id']) ? 'selected' : '';
                                echo "<option value='{$product['product_id']}' data-price='{$product['price']}' data-stock='{$product['quantity']}' {$selected}>" 
                                    . htmlspecialchars($product['product_name']) 
                                    . " â€” Stock: " . $product['quantity'] 
                                    . " (₹" . format_inr($product['price']) . ")"
                                    . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- QUANTITY -->
                <div class="form-group">
                    <label class="form-label" for="quantity">Quantity <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="layers" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="number" 
                            id="quantity" 
                            name="quantity" 
                            class="form-control" 
                            min="1" 
                            step="1"
                            placeholder="e.g. 1" 
                            value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- SELLING PRICE -->
                <div class="form-group">
                    <label class="form-label" for="price">Selling Price (₹) <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="indian-rupee" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="number" 
                            id="price" 
                            name="price" 
                            class="form-control" 
                            step="0.01" 
                            min="0" 
                            placeholder="0.00" 
                            value=""
                            readonly
                            aria-describedby="priceHelp"
                        >
                    </div>
                    <small id="priceHelp">Product price is verified from inventory when the sale is saved.</small>
                </div>

                <!-- SALE DATE -->
                <div class="form-group full-width">
                    <label class="form-label" for="sale_date">Sale Date <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="calendar" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="date" 
                            id="sale_date" 
                            name="sale_date" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($_POST['sale_date'] ?? date('Y-m-d')); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- Live Total Revenue -->
                <div class="total-banner">
                    <span>Total Transaction Amount</span>
                    <h3 id="display_total">₹0.00</h3>
                </div>

            </div>

            <!-- Form Buttons -->
            <div class="form-actions">
                <a href="sales.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="add_sale" class="btn-submit">
                    <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                    <span>Complete Sale</span>
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    const productSelect = document.getElementById('product_id');
    const qtyInput = document.getElementById('quantity');
    const priceInput = document.getElementById('price');
    const displayTotal = document.getElementById('display_total');

    // Auto-fill price & max quantity upon selecting a product
    productSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const defaultPrice = selectedOption.getAttribute('data-price');
        const availableStock = selectedOption.getAttribute('data-stock');

        if (defaultPrice && defaultPrice > 0) {
            priceInput.value = defaultPrice;
        }

        if (availableStock) {
            qtyInput.setAttribute('max', availableStock);
        } else {
            qtyInput.removeAttribute('max');
        }

        calculateTotal();
    });

    // Auto calculate live transaction revenue
    function calculateTotal() {
        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const total = qty * price;
        displayTotal.textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    qtyInput.addEventListener('input', calculateTotal);
    priceInput.addEventListener('input', calculateTotal);
    
    // Restore the selected product's displayed values after a validation error.
    if (productSelect.value) productSelect.dispatchEvent(new Event('change'));
    calculateTotal();
</script>

</body>
</html>
