-- Bổ sung thông tin hồ sơ gian hàng, giữ nguyên các dữ liệu đã có.

SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'contact_phone'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN contact_phone VARCHAR(20) NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;


SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'printer_tech'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN printer_tech VARCHAR(120) NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;


SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'max_build_volume'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN max_build_volume VARCHAR(100) NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;


SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'description'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN description TEXT NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;


SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'tax_or_cccd'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN tax_or_cccd VARCHAR(30) NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;


SET @profile_ddl = IF(EXISTS(
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendors' AND COLUMN_NAME = 'bank_account_holder'
), 'DO 0', 'ALTER TABLE vendors ADD COLUMN bank_account_holder VARCHAR(120) NULL');
PREPARE profile_stmt FROM @profile_ddl;
EXECUTE profile_stmt;
DEALLOCATE PREPARE profile_stmt;
