USE `3dprinthub_db`;

CREATE TABLE IF NOT EXISTS product_variants (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    material_name VARCHAR(80) NOT NULL,
    color VARCHAR(60) NOT NULL,
    size_label VARCHAR(80) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image_path VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    KEY ix_product_variants_availability (product_id, active, id),
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='product_variants' AND COLUMN_NAME='image_path'
), 'DO 0', 'ALTER TABLE product_variants ADD COLUMN image_path VARCHAR(255) NULL');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='product_variants' AND COLUMN_NAME='active'
), 'DO 0', 'ALTER TABLE product_variants ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='reject_reason'
), 'DO 0', 'ALTER TABLE products ADD COLUMN reject_reason VARCHAR(255) NULL');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='status'
      AND COLUMN_TYPE LIKE '%''rejected''%'
), 'DO 0', 'ALTER TABLE products MODIFY status ENUM(''active'',''hidden'',''pending'',''rejected'') NOT NULL DEFAULT ''pending''');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='variant_id'
), 'DO 0', 'ALTER TABLE order_items ADD COLUMN variant_id INT NULL');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;

SET @ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='order_items' AND COLUMN_NAME='variant_info'
), 'DO 0', 'ALTER TABLE order_items ADD COLUMN variant_info VARCHAR(255) NULL');
PREPARE variant_stmt FROM @ddl;
EXECUTE variant_stmt;
DEALLOCATE PREPARE variant_stmt;
