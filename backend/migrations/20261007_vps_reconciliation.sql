-- Chỉ bổ sung cấu trúc, giữ mọi bản ghi checkout, dịch vụ, hóa đơn và ví hiện có.
-- ID phía nhà cung cấp đang bị trùng phải được đối soát thủ công, không để migration tự xóa.
ALTER TABLE `tbl_cloudvps`
  ADD UNIQUE INDEX IF NOT EXISTS `uq_cloudvps_provider_remote` (`provider`, `vps_id`);

ALTER TABLE `vps_demo_allocations`
  ADD COLUMN IF NOT EXISTS `operation_key` VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_vps_demo_operation` (`operation_key`);

ALTER TABLE `vps_checkout`
  ADD COLUMN IF NOT EXISTS `request_json` MEDIUMTEXT NULL,
  ADD COLUMN IF NOT EXISTS `resolved_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `resolved_by` INT NULL;

CREATE TABLE IF NOT EXISTS `vps_checkout_resolutions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `operation_key` VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `admin_id` INT NOT NULL,
  `decision` VARCHAR(16) NOT NULL,
  `evidence` VARCHAR(2000) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vps_resolution_order` (`operation_key`),
  KEY `idx_vps_resolution_admin` (`admin_id`, `created_at`),
  CONSTRAINT `fk_vps_resolution_order` FOREIGN KEY (`operation_key`) REFERENCES `vps_checkout` (`operation_key`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_vps_resolution_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
