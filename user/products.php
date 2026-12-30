<?php
/**
 * Products Catalog - IMS
 * File: user/products.php
 */

error_reporting(E_ALL);
// Hide warning notices on production view while keeping clean fallback logic
ini_set('display_errors', 0);

session_start();
include "../config/db.php";
require_once "../includes/purchase_request_schema.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_return_to'] = 'products.php';
    header("Location: login.php");
    exit();
}

$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id || $user_id < 1) { header("Location: login.php"); exit(); }
if (!ensure_purchase_requests_table($conn)) {
    http_response_code(500);
    exit('Purchase requests could not be initialized.');
}

// Fetch catalog details using the current product and category schema.
$result = mysqli_query(
    $conn,
    "SELECT p.product_id, p.product_name, p.price, p.quantity, p.image, c.category_name
     FROM products AS p
     LEFT JOIN categories AS c ON c.category_id = p.category_id
     ORDER BY p.product_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Catalog - IMS</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        .products-table-wrapper { overflow-x: auto; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        :root {
            --bg-dark: #0b0f19;
            --card-bg: #151a30;
            --indigo-btn: #5b62f4;
            --text-main: #ffffff;
            --text-muted: #8e9aaf;
            --border-color: rgba(255, 255, 255, 0.08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
        }

        .main-content {
            flex: 1;
            padding: 2.5rem;
            overflow-y: auto;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .breadcrumb {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .search-bar {
            width: 100%;
            max-width: 400px;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: #fff;
            font-size: 0.875rem;
            outline: none;
            margin-bottom: 2rem;
        }

        .products-table-wrapper {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .products-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 1rem 1.5rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .products-table td {
            padding: 1rem 1.5rem;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .products-table tr:last-child td {
            border-bottom: none;
        }

        .badge {
            background: rgba(91, 98, 244, 0.15);
            color: #818cf8;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .stock-badge {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .product-img {
            width: 45px;
            height: 45px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: #1e2548;
        }
        .product-name-link { color: inherit; text-decoration: none; }
        .product-name-link:hover { color: #818cf8; }
        .view-details-link { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem .8rem; border-radius: 8px; background: #5865f2; color: #fff; font-size: .82rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
        .view-details-link:hover { background: #4752c4; }
    </style>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <link rel="stylesheet" href="../assets/user-side.css">
</head>
<body>

<!-- Include Sidebar Component -->
<?php 
if (file_exists("../includes/user_sidebar.php")) {
    include "../includes/user_sidebar.php"; 
}
?>

<div class="main-content">
    <button type="button" class="user-nav-toggle" data-user-sidebar-toggle aria-controls="userSidebar" aria-expanded="false" aria-label="Open navigation menu"><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
    <div class="page-header">
        <div class="breadcrumb">User Console / Products</div>
        <h1>Products Catalog</h1>
    </div>
    <div style="position: relative; max-width: 400px; margin-bottom: 2rem;">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: var(--text-muted);"></i>
        <input type="search" class="search-bar" id="productSearch" aria-label="Search products" placeholder="Search products or categories..." style="margin-bottom: 0;">
    </div>

    <div class="products-table-wrapper">
        <table class="products-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody id="productRows">
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): 
                        $prod_id = $row['product_id'];
                        $prod_name = $row['product_name'];
                        $prod_category = $row['category_name'] ?? 'Uncategorized';
                        $prod_price = $row['price'];
                        $prod_stock = $row['quantity'] ?? 0;
                    ?>
                    <tr class="product-row">
                        <!-- Product Image Column -->
                        <td>
                            <?php 
                                $filename = '';
                                $filename = $row['image'] ?? '';

                                $target_path = "../uploads/" . $filename;
                            ?>

                            <?php if (!empty($filename) && file_exists($target_path)): ?>
                                <a href="product_details.php?id=<?php echo (int) $prod_id; ?>" aria-label="View details for <?php echo htmlspecialchars($prod_name, ENT_QUOTES, 'UTF-8'); ?>"><img src="<?php echo htmlspecialchars($target_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($prod_name, ENT_QUOTES, 'UTF-8'); ?>" class="product-img"></a>
                            <?php else: ?>
                                <a href="product_details.php?id=<?php echo (int) $prod_id; ?>" class="product-img" aria-label="View details for <?php echo htmlspecialchars($prod_name, ENT_QUOTES, 'UTF-8'); ?>" style="display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.05); color: var(--text-muted);">
                                    <i class="fa-regular fa-image" aria-hidden="true" style="width: 18px; height: 18px;"></i>
                                </a>
                            <?php endif; ?>
                        </td>

                        <td><strong><a class="product-name-link" href="product_details.php?id=<?php echo (int) $prod_id; ?>"><?php echo htmlspecialchars($prod_name, ENT_QUOTES, 'UTF-8'); ?></a></strong></td>
                        <td><span class="badge"><?php echo htmlspecialchars($prod_category); ?></span></td>
                        <td>₹<?php echo format_inr($prod_price); ?></td>
                        <td><span class="stock-badge"><?php echo htmlspecialchars($prod_stock); ?></span></td>
                        <td><a class="view-details-link" href="product_details.php?id=<?php echo (int) $prod_id; ?>"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> View Details</a></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem;">No products found in database.</td>
                    </tr>
                <?php endif; ?>
                <tr id="productSearchEmpty" hidden>
                    <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem;">No products match your search.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const productSearch = document.getElementById('productSearch');
    const productRows = Array.from(document.querySelectorAll('#productRows .product-row'));
    const productSearchEmpty = document.getElementById('productSearchEmpty');
    productSearch.addEventListener('input', () => {
        const searchTerm = productSearch.value.trim().toLowerCase();
        let visibleRows = 0;
        productRows.forEach(row => {
            const matches = row.textContent.toLowerCase().includes(searchTerm);
            row.hidden = !matches;
            if (matches) visibleRows++;
        });
        productSearchEmpty.hidden = productRows.length === 0 || visibleRows > 0;
    });
</script>

</body>
</html>
