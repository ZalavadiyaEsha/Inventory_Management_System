<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

if (isset($_POST['add_purchase'])) {

    $supplier_id   = intval($_POST['supplier_id'] ?? 0);
    $product_id    = intval($_POST['product_id'] ?? 0);
    $quantity      = intval($_POST['quantity'] ?? 0);
    $price         = floatval($_POST['price'] ?? 0);
    $purchase_date = trim($_POST['purchase_date'] ?? '');

    if ($supplier_id <= 0) {
        $message = "Please select a supplier.";
        $message_type = "error";
    } elseif ($product_id <= 0) {
        $message = "Please select a product.";
        $message_type = "error";
    } elseif ($quantity <= 0) {
        $message = "Quantity must be greater than 0.";
        $message_type = "error";
    } elseif ($price < 0) {
        $message = "Price cannot be negative.";
        $message_type = "error";
    } elseif (empty($purchase_date)) {
        $message = "Please select a purchase date.";
        $message_type = "error";
    } else {

        // STEP 1: Get product details using Prepared Statement
        $prod_stmt = mysqli_prepare($conn, "SELECT product_id FROM products WHERE product_id = ? LIMIT 1");
        mysqli_stmt_bind_param($prod_stmt, "i", $product_id);
        mysqli_stmt_execute($prod_stmt);
        $prod_result = mysqli_stmt_get_result($prod_stmt);

        if (!$prod_result || mysqli_num_rows($prod_result) == 0) {
            $message = "Selected product was not found.";
            $message_type = "error";
            mysqli_stmt_close($prod_stmt);
        } else {
            mysqli_stmt_close($prod_stmt);

            // STEP 2: Calculate Total
            $total_amount = $quantity * $price;

            // STEP 3: Begin Database Transaction
            mysqli_begin_transaction($conn);

            try {
                // STEP 4: Insert Into Purchases
                $stmt_pur = mysqli_prepare($conn, "INSERT INTO purchases (supplier_id, purchase_date, total_amount) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt_pur, "isd", $supplier_id, $purchase_date, $total_amount);
                
                if (!mysqli_stmt_execute($stmt_pur)) {
                    throw new Exception(mysqli_stmt_error($stmt_pur));
                }
                
                $purchase_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_pur);

                // STEP 5: Insert Into Purchase Items
                $stmt_item = mysqli_prepare($conn, "INSERT INTO purchase_items (purchase_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_item, "iiid", $purchase_id, $product_id, $quantity, $price);
                
                if (!mysqli_stmt_execute($stmt_item)) {
                    throw new Exception(mysqli_stmt_error($stmt_item));
                }
                mysqli_stmt_close($stmt_item);

                // STEP 6: Increase Stock in Products
                $stmt_stock = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt_stock, "ii", $quantity, $product_id);
                
                if (!mysqli_stmt_execute($stmt_stock)) {
                    throw new Exception(mysqli_stmt_error($stmt_stock));
                }
                mysqli_stmt_close($stmt_stock);

                // STEP 7: Add Stock History Entry
                $stmt_hist = mysqli_prepare($conn, "INSERT INTO stock_history (product_id, type, quantity) VALUES (?, 'IN', ?)");
                mysqli_stmt_bind_param($stmt_hist, "ii", $product_id, $quantity);
                
                if (!mysqli_stmt_execute($stmt_hist)) {
                    throw new Exception(mysqli_stmt_error($stmt_hist));
                }
                mysqli_stmt_close($stmt_hist);

                // STEP 8: Commit Everything
                mysqli_commit($conn);

                $_SESSION['flash_success'] = "Purchase recorded and inventory updated successfully.";
                header("Location: purchases.php");
                exit();

            } catch (Exception $e) {
                mysqli_rollback($conn);
                error_log("Purchase transaction failed: " . $e->getMessage());
                $message = "Unable to save this purchase right now. Please try again.";
                $message_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Purchase | Management Console</title>
    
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

        /* Total Calculation Banner */
        .total-banner {
            background: rgba(99, 102, 241, 0.06);
            border: 1px solid rgba(99, 102, 241, 0.2);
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
            color: var(--indigo);
            font-weight: 700;
        }

        /* Actions */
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
            background: linear-gradient(135deg, var(--indigo), var(--indigo-hover));
            color: #ffffff;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            transition: all 0.25s var(--transition-smooth);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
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

    <!-- Navigation Header -->
    <div class="page-navigation">
        <a href="purchases.php" class="btn-back" title="Back to Purchases">
            <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
        </a>
        <div class="page-title">
            <h1>Record New Purchase</h1>
            <p>Log incoming inventory stock from vendors and update stock quantities.</p>
        </div>
    </div>

    <!-- Alert Message -->
    <?php if ($message != ""): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle" style="width: 20px; height: 20px;"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="form-card">
        <form method="POST" action="add_purchase.php">
            
            <div class="form-grid">
                
                <!-- SUPPLIER -->
                <div class="form-group full-width">
                    <label class="form-label" for="supplier_id">Supplier <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="truck" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <select name="supplier_id" id="supplier_id" class="form-control" required>
                            <option value="">Select Supplier</option>
                            <?php
                            $supplier_query = "SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC";
                            $supplier_result = mysqli_query($conn, $supplier_query);
                            $selected_supplier = $_POST['supplier_id'] ?? '';

                            while ($supplier = mysqli_fetch_assoc($supplier_result)) {
                                $selected = ($selected_supplier == $supplier['supplier_id']) ? 'selected' : '';
                                echo "<option value='{$supplier['supplier_id']}' {$selected}>" . htmlspecialchars($supplier['supplier_name']) . "</option>";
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
                            <option value="">Select Product</option>
                            <?php
                            $product_query = "SELECT product_id, product_name, price FROM products ORDER BY product_name ASC";
                            $product_result = mysqli_query($conn, $product_query);
                            $selected_product = $_POST['product_id'] ?? '';

                            while ($product = mysqli_fetch_assoc($product_result)) {
                                $selected = ($selected_product == $product['product_id']) ? 'selected' : '';
                                echo "<option value='{$product['product_id']}' {$selected}>" . htmlspecialchars($product['product_name']) . " â€” ₹" . format_inr($product['price']) . "</option>";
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
                            placeholder="e.g. 50" 
                            value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- PURCHASE PRICE -->
                <div class="form-group">
                    <label class="form-label" for="price">Unit Cost (₹) <span>*</span></label>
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
                            value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- PURCHASE DATE -->
                <div class="form-group full-width">
                    <label class="form-label" for="purchase_date">Purchase Date <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="calendar" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="date" 
                            id="purchase_date" 
                            name="purchase_date" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($_POST['purchase_date'] ?? date('Y-m-d')); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- Calculated Total Banner -->
                <div class="total-banner">
                    <span>Estimated Total Cost</span>
                    <h3 id="display_total">₹0.00</h3>
                </div>

            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="purchases.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="add_purchase" class="btn-submit">
                    <i data-lucide="shopping-cart" style="width: 18px; height: 18px;"></i>
                    <span>Save Purchase</span>
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    // Auto calculate dynamic total cost
    const qtyInput = document.getElementById('quantity');
    const priceInput = document.getElementById('price');
    const displayTotal = document.getElementById('display_total');

    function calculateTotal() {
        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const total = qty * price;
        displayTotal.textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    qtyInput.addEventListener('input', calculateTotal);
    priceInput.addEventListener('input', calculateTotal);
    
    // Initial calculation on page load
    calculateTotal();
</script>

</body>
</html>
