ALTER TABLE sales
    ADD COLUMN admin_id INT(11) DEFAULT NULL AFTER user_id,
    ADD COLUMN purchase_request_id INT(11) DEFAULT NULL AFTER admin_id,
    ADD COLUMN status ENUM('Completed','Cancelled') NOT NULL DEFAULT 'Completed' AFTER total_amount,
    ADD UNIQUE KEY uq_sales_purchase_request (purchase_request_id);
