-- Run once against the configured inventory_management_system database.
ALTER TABLE admins ADD COLUMN phone VARCHAR(15) DEFAULT NULL;
