<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

if (isset($_POST['save_product'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $category_id  = intval($_POST['category_id'] ?? 0);
    $supplier_id  = intval($_POST['supplier_id'] ?? 0);
    $price        = floatval($_POST['price'] ?? 0);
    $quantity     = intval($_POST['quantity'] ?? 0);
    $description  = trim($_POST['description'] ?? '');

    $image_name = "";
    // Handle Image Upload if provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['image']['name'];
        $filetmp = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $image_name = uniqid('prod_', true) . '.' . $ext;
            $upload_dir = "../uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            move_uploaded_file($filetmp, $upload_dir . $image_name);
        }
    }

    if ($product_name == "" || $price <= 0) {
        $message = "Please provide a valid product name and price.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO products (product_name, category_id, supplier_id, price, quantity, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "siidiss", $product_name, $category_id, $supplier_id, $price, $quantity, $description, $image_name);
        
        if (mysqli_stmt_execute($stmt)) {
            header("Location: products.php");
            exit();
        } else {
            error_log("Product creation failed: " . mysqli_stmt_error($stmt));
            $message = "Unable to save this product right now. Please try again.";
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch Categories and Suppliers for dropdowns
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");
$suppliers = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY supplier_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product | Admin Console</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg-primary: #0b0f19;
            --bg-card: #151c2c;
            --border-color: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --indigo: #6366f1;
            --indigo-hover: #4f46e5;
        }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background-color: var(--bg-primary); color: var(--text-main); min-height: 100vh; }
        .main-wrapper { margin-left: 260px; padding: 2.5rem; }
        @media(max-width:992px){ .main-wrapper { margin-left:0; padding:1.5rem; } }
        .dashboard-header { margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; }
        .header-title h1 { font-size: 1.875rem; font-weight: 700; color: #fff; }
        .header-title p { color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; }
        .form-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2rem; max-width: 750px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.25rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-group.full { grid-column: span 2; }
        .form-group label { display: block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.5rem; }
        .form-input, .form-select, .form-textarea { width: 100%; padding: 0.75rem 1rem; background: rgba(255,255,255,0.03); border: 1px solid var(--border-color); border-radius: 10px; color: var(--text-main); font-size: 0.875rem; outline: none; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { border-color: var(--indigo); background: rgba(255,255,255,0.06); }
        .form-select option { background: var(--bg-card); color: var(--text-main); }
        .form-textarea { resize: vertical; min-height: 100px; }
        .form-actions { display: flex; align-items: center; gap: 1rem; margin-top: 1.5rem; }
        .btn-submit { background: var(--indigo); color: #fff; border: none; padding: 0.75rem 1.5rem; border-radius: 10px; font-weight: 600; cursor: pointer; }
        .btn-submit:hover { background: var(--indigo-hover); }
        .btn-cancel { color: var(--text-muted); text-decoration: none; padding: 0.75rem 1.25rem; border-radius: 10px; background: rgba(255,255,255,0.04); border: 1px solid var(--border-color); font-weight: 600; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.75rem 1rem; border-radius: 10px; font-size: 0.85rem; margin-bottom: 1.5rem; }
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
    <div class="dashboard-header">
        <div class="header-title">
            <h1>Add New Product</h1>
            <p>Insert a new item into inventory.</p>
        </div>
    </div>

    <div class="form-card">
        <?php if (!empty($message)): ?>
            <div class="alert-error"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group full">
                    <label>Product Name *</label>
                    <input type="text" name="product_name" class="form-input" required placeholder="e.g. Wireless Ergonomic Keyboard">
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Supplier *</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">Select Supplier</option>
                        <?php while($sup = mysqli_fetch_assoc($suppliers)): ?>
                            <option value="<?php echo $sup['supplier_id']; ?>"><?php echo htmlspecialchars($sup['supplier_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Unit Price (₹) *</label>
                    <input type="number" step="0.01" name="price" class="form-input" required placeholder="0.00">
                </div>

                <div class="form-group">
                    <label>Initial Quantity *</label>
                    <input type="number" name="quantity" class="form-input" required placeholder="0">
                </div>

                <!-- Product Image Input Field Added Below -->
                <div class="form-group full">
                    <label>Product Image</label>
                    <input type="file" name="image" class="form-input" accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" class="form-textarea" placeholder="Enter optional details or product specifications..."></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="save_product" class="btn-submit">Save Product</button>
                <a href="products.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script>lucide.createIcons();</script>
</body>
</html>
