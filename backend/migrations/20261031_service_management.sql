-- Apply before enabling Hosting management changes. Existing service rows are unchanged.
-- users, log_balance and purchased_hosting must already use InnoDB; handlers fail closed otherwise.
CREATE TABLE IF NOT EXISTS `hosting_operations` (
    `operation_key` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `actor_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `hosting_id` INT NOT NULL,
    `action` VARCHAR(24) NOT NULL,
    `payload_hash` CHAR(64) CHARACTER SET ascii NOT NULL,
    `amount` BIGINT NOT NULL DEFAULT 0,
    `status` ENUM('reserved','sending','review','succeeded','rejected') NOT NULL,
    `phase` VARCHAR(32) NOT NULL DEFAULT '',
    `response_json` MEDIUMTEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`operation_key`),
    KEY `idx_hosting_operation_pending` (`hosting_id`,`status`),
    KEY `idx_hosting_operation_owner` (`user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `service_mail_outbox` (
    `event_key` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `user_id` INT NOT NULL,
    `heading` VARCHAR(255) NOT NULL,
    `body_html` MEDIUMTEXT NOT NULL,
    `status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `next_attempt_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL,
    `sent_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`event_key`),
    KEY `idx_service_mail_due` (`status`,`next_attempt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
