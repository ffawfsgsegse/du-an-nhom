-- ============================================================================
-- 3DPrintHub | STOREFRONT ENHANCEMENTS MIGRATION (IDEMPOTENT, NON-DESTRUCTIVE)
-- MySQL 8.4 / Laragon: an toan chay lap lai, khong DROP/DELETE du lieu hien co.
-- ============================================================================
USE `3dprinthub_db`;

-- 1. Them cot mo ta chi tiet san pham (products.description)
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'description') = 0,
  'ALTER TABLE `products` ADD COLUMN `description` TEXT NULL AFTER `dimensions`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Them cot xac nhan da nhan hang & ma van don (orders)
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'buyer_confirmed_at') = 0,
  'ALTER TABLE `orders` ADD COLUMN `buyer_confirmed_at` DATETIME NULL AFTER `completed_at`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'tracking_code') = 0,
  'ALTER TABLE `orders` ADD COLUMN `tracking_code` VARCHAR(80) NULL AFTER `shipping_service_code`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Mo rong bang custom_quotes (ten file goc, mau sac, ghi chu khach & phan hoi xuong)
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'custom_quotes' AND COLUMN_NAME = 'original_filename') = 0,
  'ALTER TABLE `custom_quotes` ADD COLUMN `original_filename` VARCHAR(180) NULL AFTER `file_path`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'custom_quotes' AND COLUMN_NAME = 'color') = 0,
  'ALTER TABLE `custom_quotes` ADD COLUMN `color` VARCHAR(60) NULL AFTER `material_id`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'custom_quotes' AND COLUMN_NAME = 'notes') = 0,
  'ALTER TABLE `custom_quotes` ADD COLUMN `notes` VARCHAR(500) NULL AFTER `quantity`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'custom_quotes' AND COLUMN_NAME = 'vendor_note') = 0,
  'ALTER TABLE `custom_quotes` ADD COLUMN `vendor_note` VARCHAR(255) NULL AFTER `status`',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Rang buoc moi nguoi mua danh gia 1 lan / san pham (co the cap nhat)
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND INDEX_NAME = 'uq_review_user_product') = 0,
  'ALTER TABLE `reviews` ADD UNIQUE KEY `uq_review_user_product` (`user_id`, `product_id`)',
  'DO 0'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. Thu vien nhieu anh phu cho san pham (giu nguyen product_images de tuong thich nguoc)
CREATE TABLE IF NOT EXISTS `product_gallery_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_gallery_product` (`product_id`, `sort_order`, `id`),
  CONSTRAINT `fk_gallery_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. So dia chi giao hang cua nguoi dung
CREATE TABLE IF NOT EXISTS `user_addresses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `label` VARCHAR(60) NOT NULL DEFAULT 'Nhà riêng',
  `receiver_name` VARCHAR(100) NOT NULL,
  `receiver_phone` VARCHAR(20) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_addresses_user` (`user_id`, `is_default`, `id`),
  CONSTRAINT `fk_user_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Token quen mat khau (luu SHA-256 hash, het han 30 phut)
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `token_hash` CHAR(64) NOT NULL UNIQUE,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_password_resets_user` (`user_id`, `expires_at`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Danh sach san pham yeu thich (Wishlist)
CREATE TABLE IF NOT EXISTS `wishlists` (
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `product_id`),
  INDEX `idx_wishlists_product` (`product_id`),
  CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Thong bao he thong (Notifications)
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `body` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Khieu nai / Yeu cau tra hang - hoan tien theo don
CREATE TABLE IF NOT EXISTS `order_disputes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `details` TEXT NOT NULL,
  `status` ENUM('open', 'resolved', 'rejected') NOT NULL DEFAULT 'open',
  `resolution_note` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_dispute_order` (`order_id`),
  INDEX `idx_dispute_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_disputes_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_disputes_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Tin nhan truc tiep Nguoi mua <-> Xuong in
CREATE TABLE IF NOT EXISTS `shop_messages` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `vendor_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `product_id` INT NULL DEFAULT NULL,
  `order_id` INT NULL DEFAULT NULL,
  `sender_role` ENUM('buyer', 'vendor') NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_msg_thread` (`vendor_id`, `user_id`, `created_at`),
  INDEX `idx_msg_user_read` (`user_id`, `sender_role`, `is_read`),
  INDEX `idx_msg_vendor_read` (`vendor_id`, `sender_role`, `is_read`),
  CONSTRAINT `fk_shop_msg_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_shop_msg_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_shop_msg_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_shop_msg_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
