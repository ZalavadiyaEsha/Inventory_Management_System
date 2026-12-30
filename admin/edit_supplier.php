<?php
session_start();

include "../config/db.php";

// Guard against unauthenticated access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect if ID is missing or invalid
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['flash_error'] = "Invalid supplier ID provided.";
    header("Location: suppliers.php");
    exit();
}

$supplier_id = intval($_GET['id']);

if ($supplier_id <= 0) {
    $_SESSION['flash_error'] = "Invalid supplier ID provided.";
    header("Location: suppliers.php");
    exit();
}

// Fetch existing supplier data using Prepared Statements
$fetch_stmt = mysqli_prepare($conn, "SELECT * FROM suppliers WHERE supplier_id = ? LIMIT 1");
mysqli_stmt_bind_param($fetch_stmt, "i", $supplier_id);
mysqli_stmt_execute($fetch_stmt);
$result = mysqli_stmt_get_result($fetch_stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($fetch_stmt);
    $_SESSION['flash_error'] = "Supplier record not found.";
    header("Location: suppliers.php");
    exit();
}

$supplier = mysqli_fetch_assoc($result);
mysqli_stmt_close($fetch_stmt);

$message = "";
$message_type = "";

// Handle Update Form Submission
if (isset($_POST['update_supplier'])) {
    $supplier_name = trim($_POST['supplier_name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $address       = trim($_POST['address'] ?? '');

    // Validation
    if (empty($supplier_name)) {
        $message = "Supplier name is required.";
        $message_type = "error";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } else {
        // STEP 1: Check if email is already taken by another supplier
        $email_check_valid = true;
        if (!empty($email)) {
            $chk_stmt = mysqli_prepare($conn, "SELECT supplier_id FROM suppliers WHERE email = ? AND supplier_id != ? LIMIT 1");
            mysqli_stmt_bind_param($chk_stmt, "si", $email, $supplier_id);
            mysqli_stmt_execute($chk_stmt);
            mysqli_stmt_store_result($chk_stmt);
            
            if (mysqli_stmt_num_rows($chk_stmt) > 0) {
                $message = "Email address is already in use by another supplier.";
                $message_type = "error";
                $email_check_valid = false;
            }
            mysqli_stmt_close($chk_stmt);
        }

        // STEP 2: Proceed with Update if validation passes
        if ($email_check_valid) {
            $update_stmt = mysqli_prepare(
                $conn,
                "UPDATE suppliers SET supplier_name = ?, email = ?, phone = ?, address = ? WHERE supplier_id = ?"
            );

            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, "ssssi", $supplier_name, $email, $phone, $address, $supplier_id);

                if (mysqli_stmt_execute($update_stmt)) {
                    mysqli_stmt_close($update_stmt);
                    $_SESSION['flash_success'] = "Supplier details updated successfully.";
                    header("Location: suppliers.php");
                    exit();
                } else {
                    error_log("Supplier update failed: " . mysqli_stmt_error($update_stmt));
                    $message = "Unable to save supplier changes right now. Please try again.";
                    $message_type = "error";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                $message = "Database error: Unable to prepare update query.";
                $message_type = "error";
            }
        }
    }
    
    // Retain form input on error
    $supplier['supplier_name'] = $supplier_name;
    $supplier['email']         = $email;
    $supplier['phone']         = $phone;
    $supplier['address']       = $address;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Supplier | Management Console</title>
    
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

        /* Page Header Bar */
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
            max-width: 680px;
        }

        .alert-error {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.25);
            color: #fca5a5;
        }

        /* Form Card Structure */
        .form-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            max-width: 680px;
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
        }

        .input-icon.top-align {
            top: 1rem;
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

        textarea.form-control {
            padding-left: 2.75rem;
            padding-top: 0.8rem;
            resize: vertical;
            min-height: 110px;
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

    <!-- Header Navigation -->
    <div class="page-navigation">
        <a href="suppliers.php" class="btn-back" title="Back to Suppliers">
            <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
        </a>
        <div class="page-title">
            <h1>Edit Supplier #<?php echo sprintf('%03d', $supplier_id); ?></h1>
            <p>Update existing contact details and profile for this supplier.</p>
        </div>
    </div>

    <!-- Alert Notifications -->
    <?php if ($message != ""): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <i data-lucide="alert-circle" style="width: 20px; height: 20px;"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Container Card -->
    <div class="form-card">
        <form method="POST" action="edit_supplier.php?id=<?php echo $supplier_id; ?>">
            
            <div class="form-grid">
                <!-- SUPPLIER NAME -->
                <div class="form-group full-width">
                    <label class="form-label" for="supplier_name">Supplier Name <span>*</span></label>
                    <div class="input-wrapper">
                        <i data-lucide="building-2" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="text" 
                            id="supplier_name"
                            name="supplier_name" 
                            class="form-control" 
                            placeholder="e.g. Acme Tech Solutions Inc." 
                            value="<?php echo htmlspecialchars($supplier['supplier_name']); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- EMAIL -->
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <div class="input-wrapper">
                        <i data-lucide="mail" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="email" 
                            id="email"
                            name="email" 
                            class="form-control" 
                            placeholder="contact@acme.com" 
                            value="<?php echo htmlspecialchars($supplier['email'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <!-- PHONE -->
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <div class="input-wrapper">
                        <i data-lucide="phone" class="input-icon" style="width: 18px; height: 18px;"></i>
                        <input 
                            type="tel" 
                            id="phone"
                            name="phone" 
                            class="form-control" 
                            placeholder="+1 (555) 000-0000" 
                            value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <!-- ADDRESS -->
                <div class="form-group full-width">
                    <label class="form-label" for="address">Address</label>
                    <div class="input-wrapper">
                        <i data-lucide="map-pin" class="input-icon top-align" style="width: 18px; height: 18px;"></i>
                        <textarea 
                            id="address"
                            name="address" 
                            class="form-control" 
                            placeholder="Enter full physical or corporate address..."
                        ><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="suppliers.php" class="btn-cancel">Cancel</a>
                <button type="submit" name="update_supplier" class="btn-submit">
                    <i data-lucide="save" style="width: 18px; height: 18px;"></i>
                    <span>Update Supplier</span>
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
