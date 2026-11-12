-- Áp dụng trước khi triển khai controller thanh toán VPS. Không sửa các bản ghi đã có.
CREATE TABLE IF NOT EXISTS `vps_checkout` (
    `operation_key` VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `user_id` INT NOT NULL,
    `invoice_id` INT NOT NULL,
    `resource_id` INT NOT NULL DEFAULT 0,
    `operation` VARCHAR(20) NOT NULL,
    `payload_hash` CHAR(64) CHARACTER SET ascii NOT NULL,
    `amount` DECIMAL(15,0) NOT NULL,
    `status` ENUM('reserved','sending','review','paid','refunded') NOT NULL,
    `response_json` MEDIUMTEXT DEFAULT NULL,
    `provider_receipt` MEDIUMTEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`operation_key`),
    UNIQUE KEY `uniq_vps_checkout_invoice` (`invoice_id`),
    KEY `idx_vps_checkout_review` (`status`, `updated_at`),
    KEY `idx_vps_checkout_resource` (`user_id`, `resource_id`, `status`),
    CONSTRAINT `fk_vps_checkout_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_vps_checkout_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `tbl_invoices` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
