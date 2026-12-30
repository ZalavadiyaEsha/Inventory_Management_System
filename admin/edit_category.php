<?php
session_start();
include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: categories.php");
    exit();
}

$category_id = intval($_GET['id']);

// Secure Prepared Statement to fetch category details
$stmt = mysqli_prepare($conn, "SELECT * FROM categories WHERE category_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $category_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) {
    header("Location: categories.php");
    exit();
}

$category = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$message = "";

if (isset($_POST['update_category'])) {
    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($category_name == "") {
        $message = "Category name is required.";
    } else {
        // Secure Prepared Statement for updating category
        $update_stmt = mysqli_prepare($conn, "UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?");
        mysqli_stmt_bind_param($update_stmt, "ssi", $category_name, $description, $category_id);

        if (mysqli_stmt_execute($update_stmt)) {
            header("Location: categories.php");
            exit();
        } else {
            error_log("Category update failed: " . mysqli_stmt_error($update_stmt));
            $message = "Unable to save category changes right now. Please try again.";
        }
        mysqli_stmt_close($update_stmt);
    }
}
$admin_name = $_SESSION['admin_name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category | Management Console</title>
    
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
            --indigo: #6366f1;
            --indigo-hover: #4f46e5;
            --error-bg: #fef2f2;
            --error-border: #fecaca;
            --error-text: #dc2626;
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
            margin-left: 260px;
            padding: 2.5rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 992px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        /* Brand Container Header */
        .brand-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .brand-logo-box {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--indigo) 0%, #8b5cf6 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 16px -4px rgba(99, 102, 241, 0.4);
            color: #ffffff;
        }

        .brand-details h2 {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .brand-details span {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Dashboard Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-title h1 {
            font-size: 1.875rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-title p {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        /* Form Card Container */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            max-width: 650px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .alert-error {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 1rem;
            color: #94a3b8;
            pointer-events: none;
        }

        .form-input, .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.875rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-textarea {
            padding-left: 2.75rem;
            resize: vertical;
            min-height: 120px;
        }

        .form-input:focus, .form-textarea:focus {
            background: rgba(255, 255, 255, 0.06);
            border-color: var(--indigo);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        /* Action Buttons */
        .form-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-submit {
            background: var(--indigo);
            color: #ffffff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s ease;
        }

        .btn-submit:hover {
            background: var(--indigo-hover);
        }

        .btn-cancel {
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-main);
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

    <!-- Brand Header -->
    <div class="brand-container">
        <div class="brand-logo-box">
            <i data-lucide="layers" style="width: 24px; height: 24px;"></i>
        </div>
        <div class="brand-details">
            <h2>Inventory Console</h2>
            <span>Enterprise System Management</span>
        </div>
    </div>

    <!-- Page Header -->
    <div class="dashboard-header">
        <div class="header-title">
            <h1>Edit Category</h1>
            <p>Modify category details and classifications.</p>
        </div>
    </div>

    <!-- Edit Form Card -->
    <div class="form-card">
        <?php if (!empty($message)): ?>
            <div class="alert-error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="category_name">Category Name</label>
                <div class="input-wrapper">
                    <i data-lucide="tag" class="input-icon" style="width: 18px; height: 18px;"></i>
                    <input 
                        type="text" 
                        id="category_name"
                        name="category_name" 
                        class="form-input"
                        value="<?php echo htmlspecialchars($category['category_name']); ?>" 
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <div class="input-wrapper">
                    <i data-lucide="file-text" class="input-icon" style="width: 18px; height: 18px;"></i>
                    <textarea 
                        id="description"
                        name="description" 
                        class="form-textarea" 
                        rows="5"
                    ><?php echo htmlspecialchars($category['description']); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="update_category" class="btn-submit">
                    <i data-lucide="check" style="width: 18px; height: 18px;"></i>
                    <span>Update Category</span>
                </button>
                <a href="categories.php" class="btn-cancel">Cancel</a>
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
