<?php
function ensure_purchase_requests_table(mysqli $conn): bool
{
    $sql = "CREATE TABLE IF NOT EXISTS purchase_requests (
        id INT(11) NOT NULL AUTO_INCREMENT,
        user_id INT(11) DEFAULT NULL,
        user_name VARCHAR(100) NOT NULL,
        product_id INT(11) DEFAULT NULL,
        product_name VARCHAR(150) NOT NULL,
        quantity INT(11) NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
        request_source ENUM('user_checkout','admin_created') NOT NULL DEFAULT 'admin_created',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_purchase_requests_user (user_id),
        KEY idx_purchase_requests_product (product_id),
        KEY idx_purchase_requests_status (status),
        CONSTRAINT fk_purchase_requests_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL,
        CONSTRAINT fk_purchase_requests_product FOREIGN KEY (product_id) REFERENCES products (product_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    if (!mysqli_query($conn, $sql)) {
        return false;
    }

    // Older installations predate source tracking. Default legacy records to
    // admin-created so only confirmed user checkouts appear in My Orders.
    $columns = mysqli_query($conn, "SHOW COLUMNS FROM purchase_requests LIKE 'request_source'");
    if (!$columns) {
        return false;
    }
    if (mysqli_num_rows($columns) === 0 && !mysqli_query($conn, "ALTER TABLE purchase_requests ADD request_source ENUM('user_checkout','admin_created') NOT NULL DEFAULT 'admin_created'")) {
        return false;
    }

    return true;
}
?>
