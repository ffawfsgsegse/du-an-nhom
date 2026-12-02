USE `3dprinthub_db`;

CREATE TABLE IF NOT EXISTS `vendor_policies` (
  `vendor_id` INT NOT NULL PRIMARY KEY,
  `production_delivery_policy` TEXT DEFAULT NULL,
  `cancellation_refund_policy` TEXT DEFAULT NULL,
  `return_warranty_policy` TEXT DEFAULT NULL,
  `other_policy` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_vendor_policies_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;
