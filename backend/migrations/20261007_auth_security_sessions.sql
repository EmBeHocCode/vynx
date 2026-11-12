-- Chỉ áp dụng sau khi đã sao lưu database production.
-- Migration bổ sung cấu trúc, vẫn cho các bản ghi auth_tokens cũ được đổi sang phiên mới một lần.

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `password_reset_digest` CHAR(64) NULL AFTER `otp`,
  ADD COLUMN IF NOT EXISTS `password_reset_requested_at` DATETIME NULL AFTER `password_reset_digest`,
  ADD COLUMN IF NOT EXISTS `password_reset_expires_at` DATETIME NULL AFTER `password_reset_requested_at`,
  ADD INDEX IF NOT EXISTS `idx_users_password_reset_digest` (`password_reset_digest`);

ALTER TABLE `auth_tokens`
  ADD COLUMN IF NOT EXISTS `selector` VARCHAR(32) NULL AFTER `token`,
  ADD COLUMN IF NOT EXISTS `token_digest` CHAR(64) NULL AFTER `selector`,
  ADD COLUMN IF NOT EXISTS `user_agent` VARCHAR(255) NULL AFTER `ip`,
  ADD COLUMN IF NOT EXISTS `device_name` VARCHAR(100) NULL AFTER `user_agent`,
  ADD COLUMN IF NOT EXISTS `created_at` DATETIME NULL AFTER `device_name`,
  ADD COLUMN IF NOT EXISTS `last_used_at` DATETIME NULL AFTER `created_at`,
  ADD COLUMN IF NOT EXISTS `idle_expires_at` DATETIME NULL AFTER `last_used_at`,
  ADD COLUMN IF NOT EXISTS `revoked_at` DATETIME NULL AFTER `expires_at`,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_auth_tokens_selector` (`selector`),
  ADD INDEX IF NOT EXISTS `idx_auth_tokens_user_active` (`user_id`, `revoked_at`, `expires_at`);

CREATE TABLE IF NOT EXISTS `auth_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `session_digest` CHAR(64) NOT NULL,
  `source` VARCHAR(24) NOT NULL DEFAULT 'password',
  `remember_selector` VARCHAR(32) NULL DEFAULT NULL,
  `ip` VARCHAR(64) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `device_name` VARCHAR(100) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL,
  `last_activity_at` DATETIME NOT NULL,
  `idle_expires_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_sessions_digest` (`session_digest`),
  KEY `idx_auth_sessions_remember` (`remember_selector`),
  KEY `idx_auth_sessions_user_active` (`user_id`, `revoked_at`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
