<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ensure product ID parameter exists
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

// Fetch initial product details securely
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE product_id = ?");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    header("Location: products.php");
    exit();
}

$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$message = "";
$message_type = ""; // "error" or "success"

if (isset($_POST['update_product'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $category_id  = intval($_POST['category_id'] ?? 0);
    $supplier_id  = intval($_POST['supplier_id'] ?? 0);
    $price        = floatval($_POST['price'] ?? 0);
    $quantity     = intval($_POST['quantity'] ?? 0);
    $description  = trim($_POST['description'] ?? '');
    
    $image_name = $product['image']; // Retain existing image by default

    // Form Validation
    if (empty($product_name)) {
        $message = "Product name is required.";
        $message_type = "error";
    } elseif ($category_id <= 0) {
        $message = "Please select a valid category.";
        $message_type = "error";
    } elseif ($supplier_id <= 0) {
        $message = "Please select a valid supplier.";
        $message_type = "error";
    } elseif ($price < 0) {
        $message = "Price cannot be negative.";
        $message_type = "error";
    } elseif ($quantity < 0) {
        $message = "Quantity cannot be negative.";
        $message_type = "error";
    } else {
        // Handle Image Upload if a new file is provided
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp_path = $_FILES['product_image']['tmp_name'];
            $file_name = $_FILES['product_image']['name'];
            $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_file_name = uniqid('prod_', true) . '.' . $file_extension;
                $upload_file_dir = '../uploads/';
                
                // Ensure upload directory exists
                if (!is_dir($upload_file_dir)) {
                    mkdir($upload_file_dir, 0755, true);
                }
                
                $dest_path = $upload_file_dir . $new_file_name;
                
                if (move_uploaded_file($file_tmp_path, $dest_path)) {
                    // Delete old image if it exists
                    if (!empty($product['image']) && file_exists($upload_file_dir . $product['image'])) {
                        unlink($upload_file_dir . $product['image']);
                    }
                    $image_name = $new_file_name;
                } else {
                    $message = "Error moving the uploaded file.";
                    $message_type = "error";
                }
            } else {
                $message = "Invalid image format. Allowed formats: JPG, JPEG, PNG, WEBP.";
                $message_type = "error";
            }
        }

        if ($message_type !== "error") {
            // Prepared Statement Update including image
            $update_stmt = mysqli_prepare(
                $conn, 
                "UPDATE products 
                 SET product_name = ?, category_id = ?, supplier_id = ?, price = ?, quantity = ?, description = ?, image = ? 
                 WHERE product_id = ?"
            );

            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, "siidissi", $product_name, $category_id, $supplier_id, $price, $quantity, $description, $image_name, $product_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    mysqli_stmt_close($update_stmt);
                    header("Location: products.php");
                    exit();
                } else {
                    error_log("Product update failed: " . mysqli_stmt_error($update_stmt));
                    $message = "Unable to save product changes right now. Please try again.";
                    $message_type = "error";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $message = "Database Error: Could not prepare query statement.";
                $message_type = "error";
            }
        }
    }
    
    // Update active memory copy to reflect form values on validation failure
    $product['product_name'] = $product_name;
    $product['category_id']  = $category_id;
    $product['supplier_id']  = $supplier_id;
    $product['price']        = $price;
    $product['quantity']     = $quantity;
    $product['description']  = $description;
    $product['image']        = $image_name;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | Management Console</title>
    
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
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
            max-width: 800px;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.25);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #6ee7b7;
        }

        /* Form Layout */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            max-width: 800px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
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
        }

        .form-control:focus {
            border-color: var(--indigo);
            background: rgba(255, 255, 255, 0.04);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        input[type="file"].form-control {
            padding-left: 2.75rem;
            cursor: pointer;
        }

        select.form-control {
            appearance: none;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
        }

        select.form-control option {
            background-color: var(--bg-card);
            color: var(--text-main);
        }

        textarea.form-control {
            padding: 0.8rem 1rem;
            resize: vertical;
            min-height: 100px;
        }

        .image-preview-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .current-thumb {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border-color);
            background: rgba(255, 255, 255, 0.04);
        }

        /* Action Controls */
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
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

    <!-- Page Title Header -->
    <div class="page-navigation">
        <a href="products.php" class="btn-back" title="Back to Products">
            <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
        </a>
        <div class="page-title">
            <h1>Edit Product #<?php echo htmlspecialchars($product_id); ?></h1>
            <p>Update existing item details, category allocation, and inventory status.</p>
        </div>
    </div>

    <!-- Alert Notifications -->
    <?php if ($message != ""): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i data-lucide="<?php echo $message_type === 'error' ? 'alert-circle' : 'check-circle'; ?>" style="width: 20px; height: 20px;"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Container Card -->
    <div class="form-card">
        <form method="POST" action="edit_product.php?id=<?php echo $product_id; ?>" enctype="multipart/form-data">
            <div class="form-grid">

                <!-- PRODUCT NAME -->
                <div class="form-group full-width">
                    <label class="form-label" for="product_name">Product Name *</label>
                    <div class="input-wrapper">
                        <i data-lucide="package" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="text" 
                            id="product_name"
                            name="product_name" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($product['product_name']); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- CATEGORY SELECT -->
                <div class="form-group">
                    <label class="form-label" for="category_id">Category *</label>
                    <div class="input-wrapper">
                        <i data-lucide="tag" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php
                            $cat_query = "SELECT category_id, category_name FROM categories ORDER BY category_name ASC";
                            $cat_res = mysqli_query($conn, $cat_query);
                            if ($cat_res) {
                                while ($cat = mysqli_fetch_assoc($cat_res)) {
                                    $selected = ($cat['category_id'] == $product['category_id']) ? 'selected' : '';
                                    echo "<option value='" . $cat['category_id'] . "' $selected>" . htmlspecialchars($cat['category_name']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- SUPPLIER SELECT -->
                <div class="form-group">
                    <label class="form-label" for="supplier_id">Supplier *</label>
                    <div class="input-wrapper">
                        <i data-lucide="truck" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <select id="supplier_id" name="supplier_id" class="form-control" required>
                            <option value="">Select Supplier</option>
                            <?php
                            $sup_query = "SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name ASC";
                            $sup_res = mysqli_query($conn, $sup_query);
                            if ($sup_res) {
                                while ($sup = mysqli_fetch_assoc($sup_res)) {
                                    $selected = ($sup['supplier_id'] == $product['supplier_id']) ? 'selected' : '';
                                    echo "<option value='" . $sup['supplier_id'] . "' $selected>" . htmlspecialchars($sup['supplier_name']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- PRICE -->
                <div class="form-group">
                    <label class="form-label" for="price">Unit Price (₹) *</label>
                    <div class="input-wrapper">
                        <i data-lucide="indian-rupee" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="number" 
                            id="price"
                            name="price" 
                            step="0.01" 
                            min="0" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($product['price']); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- QUANTITY -->
                <div class="form-group">
                    <label class="form-label" for="quantity">Stock Quantity *</label>
                    <div class="input-wrapper">
                        <i data-lucide="layers" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="number" 
                            id="quantity"
                            name="quantity" 
                            min="0" 
                            class="form-control" 
                            value="<?php echo htmlspecialchars($product['quantity']); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- PRODUCT IMAGE -->
                <div class="form-group full-width">
                    <label class="form-label" for="product_image">Product Image</label>
                    <div class="input-wrapper">
                        <i data-lucide="image" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="file" 
                            id="product_image"
                            name="product_image" 
                            class="form-control"
                            accept="image/jpeg, image/png, image/webp"
                        >
                    </div>
                    <?php if (!empty($product['image'])): ?>
                        <div class="image-preview-container">
                            <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="Current Image" class="current-thumb">
                            <span style="font-size: 0.8rem; color: var(--text-muted);">Current uploaded image</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- DESCRIPTION -->
                <div class="form-group full-width">
                    <label class="form-label" for="description">Description</label>
                    <textarea 
                        id="description"
                        name="description" 
                        class="form-control" 
                        placeholder="Enter optional details or product specifications..."
                    ><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="products.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="update_product" class="btn-submit">
                    <i data-lucide="save" style="width: 18px; height: 18px;"></i>
                    <span>Update Product</span>
                </button>
            </div>
        </form>
    </div>

</div>

<!-- Initialize Lucide Icons -->
<script>
    lucide.createIcons();
</script>

</body>
</html>
