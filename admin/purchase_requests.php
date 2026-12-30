<?php
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

require_once '../config/db.php';
require_once '../includes/purchase_request_schema.php';
require_once '../includes/sales_schema.php';

if (empty($_SESSION['admin_purchase_request_csrf'])) {
    $_SESSION['admin_purchase_request_csrf'] = bin2hex(random_bytes(32));
}

function purchase_request_bind(mysqli_stmt $statement, string $types, array &$values): void
{
    if ($types === '') return;
    $bindTypes = $types;
    $arguments = [&$bindTypes];
    foreach ($values as $index => &$value) $arguments[] = &$value;
    call_user_func_array([$statement, 'bind_param'], $arguments);
}

function purchase_request_redirect(): never
{
    header('Location: purchase_requests.php');
    exit();
}

if (!ensure_purchase_requests_table($conn)) {
    error_log('Unable to verify purchase_requests table: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to load purchase requests. Please try again.');
}
if (!ensure_sales_schema($conn)) {
    error_log('Unable to verify sales schema for order approvals: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to load purchase requests. Please try again.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');

    if (!hash_equals($_SESSION['admin_purchase_request_csrf'], $token)) {
        $_SESSION['purchase_request_notice'] = ['type' => 'error', 'text' => 'Your session expired. Please try again.'];
    } elseif (!$requestId || $requestId < 1 || !in_array($action, ['approve', 'reject'], true)) {
        $_SESSION['purchase_request_notice'] = ['type' => 'error', 'text' => 'Invalid purchase request action.'];
    } elseif ($action === 'reject') {
        try {
            $statement = $conn->prepare("UPDATE purchase_requests SET status = 'Rejected' WHERE id = ? AND status = 'Pending'");
            $statement->bind_param('i', $requestId);
            $statement->execute();
            $_SESSION['purchase_request_notice'] = $statement->affected_rows === 1
                ? ['type' => 'success', 'text' => 'Purchase request rejected.']
                : ['type' => 'error', 'text' => 'Only pending requests can be rejected.'];
            $statement->close();
        } catch (Throwable $error) {
            error_log('Purchase request rejection failed: ' . $error->getMessage());
            $_SESSION['purchase_request_notice'] = ['type' => 'error', 'text' => 'Unable to reject this request. Please try again.'];
        }
    } else {
        try {
            $conn->begin_transaction();
            $statement = $conn->prepare('SELECT user_id, product_id, product_name, quantity, unit_price, total_amount, request_source, status FROM purchase_requests WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $requestId);
            $statement->execute();
            $request = $statement->get_result()->fetch_assoc();
            $statement->close();

            if (!$request || $request['status'] !== 'Pending') {
                throw new RuntimeException('Only pending requests can be approved.');
            }
            $productId = filter_var($request['product_id'], FILTER_VALIDATE_INT);
            $quantity = filter_var($request['quantity'], FILTER_VALIDATE_INT);
            if (!$productId || $productId < 1 || !$quantity || $quantity < 1) {
                throw new RuntimeException('The product or quantity on this request is invalid.');
            }

            $stock = $conn->prepare('UPDATE products SET quantity = quantity - ? WHERE product_id = ? AND COALESCE(quantity, 0) >= ?');
            $stock->bind_param('iii', $quantity, $productId, $quantity);
            $stock->execute();
            if ($stock->affected_rows !== 1) {
                $stock->close();
                throw new RuntimeException('Not enough stock is available to approve this request.');
            }
            $stock->close();

            $history = $conn->prepare("INSERT INTO stock_history (product_id, type, quantity) VALUES (?, 'OUT', ?)");
            $history->bind_param('ii', $productId, $quantity);
            $history->execute();
            $history->close();

            if ($request['request_source'] === 'user_checkout') {
                $customerId = filter_var($request['user_id'], FILTER_VALIDATE_INT);
                if (!$customerId || $customerId < 1) throw new RuntimeException('The customer on this order could not be verified.');
                $adminId = (int)$_SESSION['admin_id'];
                $saleDate = date('Y-m-d');
                $totalAmount = (float)$request['total_amount'];
                $unitPrice = (float)$request['unit_price'];
                $createSale = $conn->prepare("INSERT INTO sales (user_id, admin_id, purchase_request_id, sale_date, total_amount, status) VALUES (?, ?, ?, ?, ?, 'Completed')");
                $createSale->bind_param('iiisd', $customerId, $adminId, $requestId, $saleDate, $totalAmount);
                $createSale->execute();
                $saleId = (int)$conn->insert_id;
                $createSale->close();

                $saleItem = $conn->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                $saleItem->bind_param('iiid', $saleId, $productId, $quantity, $unitPrice);
                $saleItem->execute();
                $saleItem->close();
            }

            $approve = $conn->prepare("UPDATE purchase_requests SET status = 'Approved' WHERE id = ? AND status = 'Pending'");
            $approve->bind_param('i', $requestId);
            $approve->execute();
            if ($approve->affected_rows !== 1) {
                $approve->close();
                throw new RuntimeException('The request status changed before approval.');
            }
            $approve->close();
            $conn->commit();
            $_SESSION['purchase_request_notice'] = ['type' => 'success', 'text' => 'Purchase request approved and stock updated.'];
        } catch (Throwable $error) {
            $conn->rollback();
            error_log('Purchase request approval failed: ' . $error->getMessage());
            $_SESSION['purchase_request_notice'] = ['type' => 'error', 'text' => $error instanceof RuntimeException ? $error->getMessage() : 'Unable to approve this request. Please try again.'];
        }
    }
    purchase_request_redirect();
}

$search = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
if (!in_array($status, ['', 'Pending', 'Approved', 'Rejected'], true)) $status = '';
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$datePattern = '/^\d{4}-\d{2}-\d{2}$/';
if ($dateFrom !== '' && (!preg_match($datePattern, $dateFrom) || !checkdate((int)substr($dateFrom, 5, 2), (int)substr($dateFrom, 8, 2), (int)substr($dateFrom, 0, 4)))) $dateFrom = '';
if ($dateTo !== '' && (!preg_match($datePattern, $dateTo) || !checkdate((int)substr($dateTo, 5, 2), (int)substr($dateTo, 8, 2), (int)substr($dateTo, 0, 4)))) $dateTo = '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$conditions = [];
$types = '';
$parameters = [];
if ($search !== '') {
    $conditions[] = '(product_name LIKE ? OR user_name LIKE ? OR CAST(id AS CHAR) LIKE ?)';
    $searchTerm = '%' . $search . '%';
    array_push($parameters, $searchTerm, $searchTerm, $searchTerm);
    $types .= 'sss';
    $normalizedRequestId = preg_replace('/^REQ-/i', '', $search);
    if ($normalizedRequestId !== '' && ctype_digit($normalizedRequestId)) {
        $normalizedRequestId = ltrim($normalizedRequestId, '0');
        if ($normalizedRequestId === '') $normalizedRequestId = '0';
    }
    if ($normalizedRequestId !== '' && ctype_digit($normalizedRequestId) && filter_var($normalizedRequestId, FILTER_VALIDATE_INT) !== false) {
        $conditions[count($conditions) - 1] = '(product_name LIKE ? OR user_name LIKE ? OR CAST(id AS CHAR) LIKE ? OR id = ?)';
        $parameters[] = (int)$normalizedRequestId;
        $types .= 'i';
    }
}
if ($status !== '') { $conditions[] = 'status = ?'; $parameters[] = $status; $types .= 's'; }
if ($dateFrom !== '') { $conditions[] = 'created_at >= ?'; $parameters[] = $dateFrom . ' 00:00:00'; $types .= 's'; }
if ($dateTo !== '') { $conditions[] = 'created_at <= ?'; $parameters[] = $dateTo . ' 23:59:59'; $types .= 's'; }
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

try {
    $countStatement = $conn->prepare('SELECT COUNT(*) AS total FROM purchase_requests' . $where);
    purchase_request_bind($countStatement, $types, $parameters);
    $countStatement->execute();
    $totalRequests = (int)$countStatement->get_result()->fetch_assoc()['total'];
    $countStatement->close();

    $totalPages = max(1, (int)ceil($totalRequests / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $listStatement = $conn->prepare('SELECT id, user_name, product_name, quantity, unit_price, total_amount, status, created_at FROM purchase_requests' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?');
    $listParameters = $parameters;
    $listParameters[] = $perPage;
    $listParameters[] = $offset;
    purchase_request_bind($listStatement, $types . 'ii', $listParameters);
    $listStatement->execute();
    $requests = $listStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    $listStatement->close();

    $viewRequest = null;
    $viewId = filter_var($_GET['view'] ?? null, FILTER_VALIDATE_INT);
    if ($viewId && $viewId > 0) {
        $detailStatement = $conn->prepare('SELECT r.id, r.user_name, r.product_name, r.quantity, r.unit_price, r.total_amount, r.status, r.created_at, c.category_name, s.supplier_name FROM purchase_requests r LEFT JOIN products p ON p.product_id = r.product_id LEFT JOIN categories c ON c.category_id = p.category_id LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id WHERE r.id = ? LIMIT 1');
        $detailStatement->bind_param('i', $viewId);
        $detailStatement->execute();
        $viewRequest = $detailStatement->get_result()->fetch_assoc();
        $detailStatement->close();
    }
} catch (Throwable $error) {
    error_log('Unable to load purchase requests: ' . $error->getMessage());
    http_response_code(500);
    exit('Unable to load purchase requests. Please try again.');
}

$notice = $_SESSION['purchase_request_notice'] ?? null;
unset($_SESSION['purchase_request_notice']);
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$queryParameters = ['q' => $search, 'status' => $status, 'date_from' => $dateFrom, 'date_to' => $dateTo];
$queryParameters = array_filter($queryParameters, static fn($value): bool => $value !== '');
$startNumber = $totalRequests === 0 ? 0 : $offset + 1;
$endNumber = min($offset + $perPage, $totalRequests);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Requests | Admin Console</title>
    <link rel="stylesheet" href="../assets/ims-design-system.css">
    <link rel="stylesheet" href="../assets/admin-panel.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="../assets/ims-navigation.js" defer></script>
    <style>
        body:has(.purchase-requests-page){height:auto;min-height:100vh;overflow-x:hidden;overflow-y:auto}
        .purchase-requests-page{height:auto;min-height:100vh}
        .purchase-requests-page{margin-left:252px;min-height:100vh;padding:1.5rem 2rem 2.5rem;background:#f5f7fb;color:#172033}.purchase-requests-page h1{margin:0;font-size:1.65rem}.purchase-page-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:26px 0 22px}.purchase-page-title{display:flex;align-items:flex-start;gap:14px}.purchase-title-icon{display:grid;place-items:center;width:46px;height:46px;flex:0 0 46px;border-radius:10px;background:#eff6ff;color:#2563eb;font-size:19px}.purchase-page-title p{margin:6px 0 0;color:#64748b;font-size:.91rem}.purchase-primary-button{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:42px;padding:0 16px;border:0;border-radius:8px;background:#2563eb;color:#fff;text-decoration:none;font-size:.87rem;font-weight:650;cursor:pointer;transition:background .15s,transform .15s}.purchase-primary-button:hover{background:#1d4ed8;transform:translateY(-1px)}.purchase-card{overflow:hidden;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 2px 8px rgba(15,23,42,.035)}.purchase-filters{display:grid;grid-template-columns:minmax(220px,1fr) 170px 150px 150px auto;align-items:end;gap:12px;padding:18px;border-bottom:1px solid #e8edf4}.purchase-filter label{display:block;margin:0 0 6px;color:#475569;font-size:.73rem;font-weight:650}.purchase-filter input,.purchase-filter select{width:100%;height:40px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#263449;padding:0 11px;font:inherit;font-size:.82rem;outline:none}.purchase-filter input:focus,.purchase-filter select:focus{border-color:#60a5fa;box-shadow:0 0 0 3px rgba(59,130,246,.12)}.purchase-search-wrap{position:relative}.purchase-search-wrap i{position:absolute;top:50%;left:12px;color:#94a3b8;transform:translateY(-50%)}.purchase-search-wrap input{padding-left:35px}.purchase-filter-actions{display:flex;gap:8px}.purchase-filter-actions button,.purchase-filter-actions a{display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 12px;border:1px solid #dbe3ed;border-radius:7px;background:#fff;color:#475569;text-decoration:none;font-size:.8rem;font-weight:600;cursor:pointer}.purchase-filter-actions button{border-color:#2563eb;background:#2563eb;color:white}.purchase-notice{padding:12px 15px;margin:0 0 15px;border:1px solid;border-radius:8px;font-size:.88rem}.purchase-notice.success{border-color:#bbf7d0;background:#f0fdf4;color:#166534}.purchase-notice.error{border-color:#fecaca;background:#fef2f2;color:#991b1b}.purchase-table-wrap{overflow-x:auto}.purchase-table{width:100%;min-width:850px;border-collapse:collapse}.purchase-table th,.purchase-table td{padding:13px 16px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:middle}.purchase-table th{background:#f8fafc;color:#64748b;font-size:.68rem;font-weight:700;letter-spacing:.055em;text-transform:uppercase;white-space:nowrap}.purchase-table td{color:#334155;font-size:.84rem}.purchase-table tbody tr:hover{background:#fbfdff}.purchase-table td:first-child{color:#64748b;font-variant-numeric:tabular-nums}.purchase-status{display:inline-flex;padding:5px 9px;border-radius:999px;font-size:.72rem;font-weight:700}.purchase-status.pending{background:#fef3c7;color:#92400e}.purchase-status.approved{background:#dcfce7;color:#166534}.purchase-status.rejected{background:#fee2e2;color:#991b1b}.purchase-actions{display:flex;align-items:center;gap:7px;white-space:nowrap}.purchase-actions form{display:inline-flex;margin:0}.purchase-action{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:31px;padding:0 9px;border:1px solid transparent;border-radius:6px;text-decoration:none;font-size:.73rem;font-weight:650;cursor:pointer}.purchase-action.approve{background:#2563eb;color:#fff}.purchase-action.reject{border-color:#fecaca;background:#fff7f7;color:#b42318}.purchase-action.view{border-color:#dbe3ed;background:#f8fafc;color:#475569}.purchase-action:hover{filter:brightness(.97)}.purchase-empty{padding:52px 18px!important;text-align:center!important;color:#64748b!important}.purchase-empty i{display:block;margin:0 auto 13px;color:#94a3b8;font-size:25px}.purchase-empty strong{display:block;margin-bottom:5px;color:#334155;font-size:.96rem}.purchase-pagination{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:15px 18px;color:#64748b;font-size:.79rem}.purchase-page-links{display:flex;align-items:center;gap:5px}.purchase-page-links a,.purchase-page-links span{display:grid;place-items:center;min-width:31px;height:31px;padding:0 8px;border:1px solid #e2e8f0;border-radius:6px;background:white;color:#475569;text-decoration:none}.purchase-page-links .current{border-color:#2563eb;background:#eff6ff;color:#1d4ed8;font-weight:700}.purchase-page-links .disabled{color:#b7c0cd}.purchase-detail-card{margin-bottom:16px;padding:18px;border:1px solid #dbeafe;border-radius:10px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.035)}.purchase-detail-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:13px;border-bottom:1px solid #edf1f6}.purchase-detail-head h2{margin:0;color:#172033;font-size:1rem}.purchase-detail-close{color:#2563eb;font-size:.82rem;font-weight:650;text-decoration:none}.purchase-detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;padding-top:16px}.purchase-detail-item small{display:block;margin-bottom:5px;color:#64748b;font-size:.72rem}.purchase-detail-item strong{color:#263449;font-size:.85rem;overflow-wrap:anywhere}.purchase-card > .purchase-empty{border:0}
        @media(max-width:1150px){.purchase-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.purchase-filter.search-filter{grid-column:1/-1}.purchase-filter-actions{align-self:end}.purchase-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){.purchase-requests-page{margin-left:0;padding:1rem;padding-top:4rem}.purchase-requests-page .top-header-bar{margin:-4rem -1rem 0;padding:0 1rem}.purchase-page-heading{align-items:flex-start;flex-wrap:wrap;margin-top:23px}.purchase-primary-button{width:100%}.purchase-filters{grid-template-columns:1fr}.purchase-filter.search-filter{grid-column:auto}.purchase-filter-actions>*{flex:1}.purchase-pagination{align-items:flex-start;flex-direction:column}.purchase-detail-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:420px){.purchase-detail-grid{grid-template-columns:1fr}.purchase-page-title{gap:10px}.purchase-requests-page h1{font-size:1.35rem}}
        
        
    </style>
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>
<?php include '../includes/admin_header.php'; ?>
<main class="purchase-requests-page">
    <div class="purchase-page-heading">
        <div class="purchase-page-title"><span class="purchase-title-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-list"></i></span><div><h1>Purchase Requests</h1><p>View and manage all purchase requests from users.</p></div></div>
        <a class="purchase-primary-button" href="add_purchase_request.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Purchase Request</a>
    </div>

    <?php if ($notice): ?><div class="purchase-notice <?php echo $escape($notice['type']); ?>" role="status"><?php echo $escape($notice['text']); ?></div><?php endif; ?>

    <?php if (isset($_GET['view'])): ?>
        <section class="purchase-detail-card" aria-label="Purchase request details">
            <div class="purchase-detail-head"><h2><i class="fa-regular fa-eye" aria-hidden="true"></i> Request details</h2><a class="purchase-detail-close" href="purchase_requests.php?<?php echo $escape(http_build_query($queryParameters + ['page' => $page])); ?>">Back to Purchase Requests</a></div>
            <?php if ($viewRequest): ?>
                <div class="purchase-detail-grid">
                    <div class="purchase-detail-item"><small>Request ID</small><strong>REQ-<?php echo str_pad((string)$viewRequest['id'], 3, '0', STR_PAD_LEFT); ?></strong></div>
                    <div class="purchase-detail-item"><small>Product Name</small><strong><?php echo $escape($viewRequest['product_name']); ?></strong></div>
                    <?php if ($viewRequest['category_name'] !== null): ?><div class="purchase-detail-item"><small>Category</small><strong><?php echo $escape($viewRequest['category_name']); ?></strong></div><?php endif; ?>
                    <?php if ($viewRequest['supplier_name'] !== null): ?><div class="purchase-detail-item"><small>Supplier</small><strong><?php echo $escape($viewRequest['supplier_name']); ?></strong></div><?php endif; ?>
                    <div class="purchase-detail-item"><small>Quantity</small><strong><?php echo (int)$viewRequest['quantity']; ?></strong></div>
                    <div class="purchase-detail-item"><small>Requested By</small><strong><?php echo $escape($viewRequest['user_name']); ?></strong></div>
                    <div class="purchase-detail-item"><small>Request Date</small><strong><?php echo $escape(date('M j, Y g:i A', strtotime($viewRequest['created_at']))); ?></strong></div>
                    <div class="purchase-detail-item"><small>Status</small><strong><span class="purchase-status <?php echo strtolower($escape($viewRequest['status'])); ?>"><?php echo $escape($viewRequest['status']); ?></span></strong></div>
                    <div class="purchase-detail-item"><small>Unit Price</small><strong>₹<?php echo format_inr($viewRequest['unit_price']); ?></strong></div>
                    <div class="purchase-detail-item"><small>Total Amount</small><strong>₹<?php echo format_inr($viewRequest['total_amount']); ?></strong></div>
                </div>
            <?php else: ?><p class="purchase-empty">This purchase request could not be found.</p><?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="purchase-card" aria-label="All purchase requests">
        <form class="purchase-filters" method="get" action="purchase_requests.php">
            <div class="purchase-filter search-filter"><label for="requestSearch">Search</label><div class="purchase-search-wrap"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="requestSearch" name="q" type="search" value="<?php echo $escape($search); ?>" placeholder="Search by product, user or request ID..."></div></div>
            <div class="purchase-filter"><label for="requestStatus">Status</label><select id="requestStatus" name="status"><option value="" <?php echo $status === '' ? 'selected' : ''; ?>>All Status</option><?php foreach (['Pending', 'Approved', 'Rejected'] as $option): ?><option value="<?php echo $option; ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo $option; ?></option><?php endforeach; ?></select></div>
            <div class="purchase-filter"><label for="dateFrom">From date</label><input id="dateFrom" name="date_from" type="date" value="<?php echo $escape($dateFrom); ?>"></div>
            <div class="purchase-filter"><label for="dateTo">To date</label><input id="dateTo" name="date_to" type="date" value="<?php echo $escape($dateTo); ?>"></div>
            <div class="purchase-filter-actions"><button type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filter</button><a href="purchase_requests.php">Clear</a></div>
        </form>
        <div class="purchase-table-wrap">
            <table class="purchase-table">
                <thead><tr><th>#</th><th>Product Name</th><th>Quantity</th><th>Requested By</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if ($requests): foreach ($requests as $index => $request): $statusClass = strtolower((string)$request['status']); ?>
                    <tr>
                        <td><?php echo $offset + $index + 1; ?></td>
                        <td><?php echo $escape($request['product_name']); ?></td>
                        <td><?php echo (int)$request['quantity']; ?></td>
                        <td><?php echo $escape($request['user_name']); ?></td>
                        <td><?php echo $escape(date('M j, Y', strtotime($request['created_at']))); ?></td>
                        <td><span class="purchase-status <?php echo $escape($statusClass); ?>"><?php echo $escape($request['status']); ?></span></td>
                        <td><div class="purchase-actions">
                            <?php if ($request['status'] === 'Pending'): ?>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['admin_purchase_request_csrf']); ?>"><input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>"><button class="purchase-action approve" type="submit" name="action" value="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> Approve</button></form>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?php echo $escape($_SESSION['admin_purchase_request_csrf']); ?>"><input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>"><button class="purchase-action reject" type="submit" name="action" value="reject"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Reject</button></form>
                            <?php else: ?><a class="purchase-action view" href="purchase_requests.php?<?php echo $escape(http_build_query($queryParameters + ['page' => $page, 'view' => (int)$request['id']])); ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> View</a><?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" class="purchase-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><strong>No Purchase Requests</strong>There are currently no purchase requests to display.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="purchase-pagination"><span>Showing <?php echo $startNumber; ?> to <?php echo $endNumber; ?> of <?php echo $totalRequests; ?> requests</span>
            <nav class="purchase-page-links" aria-label="Purchase request pages">
                <?php if ($page > 1): ?><a href="purchase_requests.php?<?php echo $escape(http_build_query($queryParameters + ['page' => $page - 1])); ?>" aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></a><?php else: ?><span class="disabled" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span><?php endif; ?>
                <span class="current" aria-current="page"><?php echo $page; ?></span>
                <?php if ($page < $totalPages): ?><a href="purchase_requests.php?<?php echo $escape(http_build_query($queryParameters + ['page' => $page + 1])); ?>" aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></a><?php else: ?><span class="disabled" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span><?php endif; ?>
            </nav>
        </div>
    </section>
</main>
</body>
</html>
