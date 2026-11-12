-- Migration bổ sung ràng buộc cho các chứng từ tài chính của Vynx.
-- Phạm vi: phiếu nạp ngân hàng/SePay và hóa đơn mua, gia hạn, nâng cấp VPS.
-- Kiểm tra chỉ mục/ràng buộc trước khi thêm để có thể chạy lại mà không thêm trùng.

DELIMITER $$

DROP PROCEDURE IF EXISTS `vynx_financial_invoices_preflight_20261007`$$
CREATE PROCEDURE `vynx_financial_invoices_preflight_20261007`()
BEGIN
  DECLARE failed_count BIGINT DEFAULT 0;

  SELECT COUNT(*) INTO failed_count
  FROM information_schema.COLUMNS c
  WHERE c.TABLE_SCHEMA = DATABASE()
    AND c.TABLE_NAME = 'users'
    AND c.COLUMN_NAME = 'id'
    AND c.DATA_TYPE = 'int'
    AND c.COLUMN_TYPE NOT LIKE '%unsigned%'
    AND c.IS_NULLABLE = 'NO'
    AND EXISTS (
      SELECT 1
      FROM information_schema.TABLES t
      WHERE t.TABLE_SCHEMA = DATABASE()
        AND t.TABLE_NAME = 'users'
        AND t.ENGINE = 'InnoDB'
    )
    AND EXISTS (
      SELECT 1
      FROM information_schema.KEY_COLUMN_USAGE k
      WHERE k.TABLE_SCHEMA = DATABASE()
        AND k.TABLE_NAME = 'users'
        AND k.COLUMN_NAME = 'id'
        AND k.CONSTRAINT_NAME = 'PRIMARY'
    );
  IF failed_count <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: users.id must be signed INT primary key on InnoDB';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM information_schema.COLUMNS c
  WHERE c.TABLE_SCHEMA = DATABASE()
    AND c.TABLE_NAME = 'tbl_invoices'
    AND c.COLUMN_NAME = 'user_id'
    AND c.DATA_TYPE = 'int'
    AND c.COLUMN_TYPE NOT LIKE '%unsigned%'
    AND c.IS_NULLABLE = 'NO';
  IF failed_count <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: tbl_invoices.user_id must be signed INT NOT NULL';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE `user_id` IS NULL
     OR TRIM(`user_id`) = ''
     OR TRIM(`user_id`) NOT REGEXP '^[0-9]+$';
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.user_id has empty or non-numeric values';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE CAST(TRIM(`user_id`) AS UNSIGNED) = 0
     OR CAST(TRIM(`user_id`) AS UNSIGNED) > 2147483647;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.user_id is outside signed INT range';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices` i
  LEFT JOIN `users` u ON u.`id` = CAST(TRIM(i.`user_id`) AS UNSIGNED)
  WHERE u.`id` IS NULL;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices has orphan user_id values';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE `amount` IS NULL
     OR TRIM(`amount`) = ''
     OR TRIM(`amount`) NOT REGEXP '^[0-9]+(\\.[0-9]{1,2})?$';
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.amount has empty or non-decimal values';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE CAST(TRIM(`amount`) AS DECIMAL(30,2)) > 9999999999999.99;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.amount is outside DECIMAL(15,2) range';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE `create_time` IS NULL
     OR TRIM(`create_time`) = ''
     OR TRIM(`create_time`) NOT REGEXP '^[0-9]+$';
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.create_time has empty or non-unix values';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE CAST(TRIM(`create_time`) AS UNSIGNED) = 0
     OR CAST(TRIM(`create_time`) AS UNSIGNED) > 32503680000;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.create_time is outside accepted unix timestamp range';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `invoices`
  WHERE `trans_id` IS NULL
     OR TRIM(`trans_id`) = ''
     OR CHAR_LENGTH(`trans_id`) > 255;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.trans_id is empty or longer than 255 chars';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM (
    SELECT CONVERT(`trans_id` USING utf8mb4) COLLATE utf8mb4_vietnamese_ci AS transaction_identity
    FROM `invoices`
    GROUP BY transaction_identity
    HAVING COUNT(*) > 1
  ) duplicate_invoices;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: invoices.trans_id has duplicates';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `tbl_invoices` ti
  LEFT JOIN `users` u ON u.`id` = ti.`user_id`
  WHERE u.`id` IS NULL;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: tbl_invoices has orphan user_id values';
  END IF;

  SELECT COUNT(*) INTO failed_count
  FROM `tbl_invoices`
  WHERE `amount` < 0 OR `amount` > 999999999999999;
  IF failed_count > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Preflight failed: tbl_invoices.amount is outside DECIMAL(15,0) range';
  END IF;
END$$

DROP PROCEDURE IF EXISTS `vynx_financial_invoices_apply_20261007`$$
CREATE PROCEDURE `vynx_financial_invoices_apply_20261007`()
BEGIN
  DECLARE existing_count INT DEFAULT 0;

  CALL `vynx_financial_invoices_preflight_20261007`();

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND ENGINE = 'InnoDB'
    AND TABLE_COLLATION = 'utf8mb4_vietnamese_ci';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` ENGINE=InnoDB, DEFAULT CHARSET=utf8mb4, COLLATE=utf8mb4_vietnamese_ci;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tbl_invoices'
    AND ENGINE = 'InnoDB';
  IF existing_count = 0 THEN
    ALTER TABLE `tbl_invoices` ENGINE=InnoDB;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND COLUMN_NAME = 'user_id'
    AND DATA_TYPE = 'int'
    AND IS_NULLABLE = 'NO';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` MODIFY `user_id` int(11) NOT NULL;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND COLUMN_NAME = 'trans_id'
    AND DATA_TYPE = 'varchar'
    AND CHARACTER_MAXIMUM_LENGTH = 255
    AND IS_NULLABLE = 'NO';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` MODIFY `trans_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND COLUMN_NAME = 'amount'
    AND DATA_TYPE = 'decimal'
    AND NUMERIC_PRECISION = 15
    AND NUMERIC_SCALE = 2
    AND IS_NULLABLE = 'NO';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` MODIFY `amount` decimal(15,2) NOT NULL;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND COLUMN_NAME = 'create_time'
    AND DATA_TYPE = 'bigint'
    AND COLUMN_TYPE LIKE '%unsigned%'
    AND IS_NULLABLE = 'NO';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` MODIFY `create_time` bigint unsigned NOT NULL;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND INDEX_NAME = 'idx_invoices_user_time';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` ADD KEY `idx_invoices_user_time` (`user_id`, `create_time`);
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tbl_invoices'
    AND INDEX_NAME = 'idx_tbl_invoices_user_time';
  IF existing_count = 0 THEN
    ALTER TABLE `tbl_invoices` ADD KEY `idx_tbl_invoices_user_time` (`user_id`, `created_at`);
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND INDEX_NAME = 'uq_invoices_trans_id';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices` ADD UNIQUE KEY `uq_invoices_trans_id` (`trans_id`);
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'invoices'
    AND CONSTRAINT_NAME = 'fk_invoices_user_id'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY';
  IF existing_count = 0 THEN
    ALTER TABLE `invoices`
      ADD CONSTRAINT `fk_invoices_user_id`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
      ON UPDATE RESTRICT ON DELETE RESTRICT;
  END IF;

  SELECT COUNT(*) INTO existing_count
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tbl_invoices'
    AND CONSTRAINT_NAME = 'fk_tbl_invoices_user_id'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY';
  IF existing_count = 0 THEN
    ALTER TABLE `tbl_invoices`
      ADD CONSTRAINT `fk_tbl_invoices_user_id`
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
      ON UPDATE RESTRICT ON DELETE RESTRICT;
  END IF;
END$$

CALL `vynx_financial_invoices_apply_20261007`()$$

DROP PROCEDURE IF EXISTS `vynx_financial_invoices_apply_20261007`$$
DROP PROCEDURE IF EXISTS `vynx_financial_invoices_preflight_20261007`$$

DELIMITER ;
