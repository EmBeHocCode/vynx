CREATE TABLE IF NOT EXISTS `operation_locks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `operation_key` VARCHAR(120) NOT NULL,
  `operation` VARCHAR(60) NOT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `payload_hash` CHAR(64) NOT NULL,
  `status` ENUM('processing','success','failed') NOT NULL DEFAULT 'processing',
  `response_json` MEDIUMTEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_operation_key` (`operation_key`),
  KEY `idx_operation_user_status` (`operation`, `user_id`, `status`),
  KEY `idx_operation_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
