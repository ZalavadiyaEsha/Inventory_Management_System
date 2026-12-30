<?php
session_start();
include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
// Fetch Categories from Database
$query = "SELECT * FROM categories ORDER BY category_id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management | Admin Console</title>
    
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
            margin-left: 260px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 992px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header-title p {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-top: 0.2rem;
        }

        .btn-add {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, var(--indigo), var(--indigo-hover));
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.65rem 1.15rem;
            border-radius: 10px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
            transition: all 0.25s var(--transition-smooth);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.35);
        }

        /* Alert Notification Box */
        .alert-success {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--emerald);
            padding: 0.85rem 1.2rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
        }

        /* Toolbar Section */
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            max-width: 350px;
        }

        .search-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .search-input {
            width: 100%;
            padding: 0.65rem 1rem 0.65rem 2.6rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.85rem;
            outline: none;
            transition: all 0.2s var(--transition-smooth);
        }

        .search-input:focus {
            border-color: var(--indigo);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        /* Table Card Layout */
        .table-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .table-responsive {
            width: 100%;
            overflow-x: hidden;
        }

        .custom-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.825rem;
        }

        .custom-table th {
            background: rgba(255, 255, 255, 0.02);
            padding: 0.9rem 1rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.7rem;
            border-bottom: 1px solid var(--border-color);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 0.9rem 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .custom-table tbody tr {
            transition: background 0.2s ease;
        }

        .custom-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.025);
        }

        .custom-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Column Width Distribution */
        .col-id { width: 10%; }
        .col-name { width: 25%; }
        .col-desc { width: 40%; }
        .col-date { width: 15%; }
        .col-act { width: 10%; text-align: right; }

        .category-id {
            font-family: monospace;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.04);
            padding: 0.2rem 0.4rem;
            border-radius: 5px;
            font-size: 0.75rem;
        }

        .category-name {
            font-weight: 600;
            color: #ffffff;
        }

        .desc-text {
            color: var(--text-muted);
        }

        /* Action Buttons */
        .action-cell {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.4rem;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-action.edit:hover {
            color: #ffffff;
            background: var(--indigo);
            border-color: var(--indigo);
        }

        .btn-action.delete:hover {
            color: #ffffff;
            background: var(--rose);
            border-color: var(--rose);
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--text-muted);
            white-space: normal;
        }

        .empty-state i {
            margin-bottom: 0.75rem;
            opacity: 0.5;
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

    <!-- Page Header -->
    <div class="page-header">
        <div class="header-title">
            <h1>Categories</h1>
            <p>Manage product categories and organize inventory classification.</p>
        </div>
        <a href="add_category.php" class="btn-add">
            <i data-lucide="plus" style="width: 16px; height: 16px;"></i>
            <span>Add Category</span>
        </a>
    </div>

    <!-- Scanned and Cleaned Category Success Notification Box (Scoped strictly to category actions) -->
    <?php if (isset($_SESSION['category_success'])): ?>
        <div class="alert-success">
            <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
            <span><?php echo htmlspecialchars($_SESSION['category_success']); ?></span>
        </div>
        <?php unset($_SESSION['category_success']); // Clears out the message immediately so it doesn't bleed into other pages ?>
    <?php endif; ?>

    <!-- Table Toolbar Search -->
    <div class="table-toolbar">
        <div class="search-box">
            <i data-lucide="search" class="search-icon" style="width: 16px; height: 16px;"></i>
            <input 
                type="text" 
                id="categorySearch" 
                class="search-input" 
                placeholder="Search categories..."
                onkeyup="filterCategories()"
            >
        </div>
    </div>

    <!-- Categories Table Card -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="custom-table" id="categoriesTable">
                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th class="col-name">Category Name</th>
                        <th class="col-desc">Description</th>
                        <th class="col-date">Created At</th>
                        <th class="col-act">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i data-lucide="alert-triangle" style="width: 28px; height: 28px;"></i>
                                <p>Unable to load categories right now. Please try again.</p>
                            </td>
                        </tr>
                    <?php elseif (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="col-id">
                                    <span class="category-id">#<?php echo str_pad($row['category_id'], 3, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td class="col-name">
                                    <div class="category-name"><?php echo htmlspecialchars($row['category_name']); ?></div>
                                </td>
                                <td class="col-desc">
                                    <div class="desc-text"><?php echo htmlspecialchars($row['description'] ?? 'â€”'); ?></div>
                                </td>
                                <td class="col-date">
                                    <?php echo date('M d, Y', strtotime($row['created_at'] ?? 'now')); ?>
                                </td>
                                <td class="col-act">
                                    <div class="action-cell">
                                        <a href="edit_category.php?id=<?php echo $row['category_id']; ?>" class="btn-action edit" title="Edit Category">
                                            <i data-lucide="pencil" style="width: 13px; height: 13px;"></i>
                                        </a>
                                        <a href="delete_category.php?id=<?php echo $row['category_id']; ?>" class="btn-action delete" title="Delete Category" onclick="return confirm('Are you sure you want to delete this category?');">
                                            <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i data-lucide="tag" style="width: 32px; height: 32px;"></i>
                                <p>No categories found in the database.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Initialize Lucide Icons & Search Filter Script -->
<script>
    lucide.createIcons();

    function filterCategories() {
        const input = document.getElementById('categorySearch');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('categoriesTable');
        const tr = table.getElementsByTagName('tr');

        for (let i = 1; i < tr.length; i++) {
            let row = tr[i];
            let text = row.textContent || row.innerText;
            if (text.toLowerCase().indexOf(filter) > -1) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        }
    }
</script>

</body>
</html>
