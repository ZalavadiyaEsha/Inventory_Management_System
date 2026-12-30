<?php
function ensure_sales_schema(mysqli $conn): bool
{
    $required = [
        'admin_id' => "ALTER TABLE sales ADD admin_id INT(11) DEFAULT NULL AFTER user_id",
        'purchase_request_id' => "ALTER TABLE sales ADD purchase_request_id INT(11) DEFAULT NULL AFTER admin_id",
        'status' => "ALTER TABLE sales ADD status ENUM('Completed','Cancelled') NOT NULL DEFAULT 'Completed' AFTER total_amount",
    ];
    foreach ($required as $column => $alterSql) {
        $columnResult = mysqli_query($conn, "SHOW COLUMNS FROM sales LIKE '" . $column . "'");
        if (!$columnResult) return false;
        if (mysqli_num_rows($columnResult) === 0 && !mysqli_query($conn, $alterSql)) return false;
    }

    $index = mysqli_query($conn, "SHOW INDEX FROM sales WHERE Key_name = 'uq_sales_purchase_request'");
    if (!$index) return false;
    if (mysqli_num_rows($index) === 0 && !mysqli_query($conn, 'ALTER TABLE sales ADD UNIQUE KEY uq_sales_purchase_request (purchase_request_id)')) return false;
    return true;
}
