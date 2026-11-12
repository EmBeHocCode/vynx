-- Chỉ bổ sung cấu trúc: dịch vụ hiện có vẫn dùng nguồn thật; không thay người dùng, ví hoặc hóa đơn.
ALTER TABLE `tbl_cloudvps`
  ADD COLUMN IF NOT EXISTS `provider` VARCHAR(16) NOT NULL DEFAULT 'live',
  ADD INDEX IF NOT EXISTS `idx_cloudvps_provider_id` (`provider`, `vps_id`);

CREATE TABLE IF NOT EXISTS `vps_demo_allocations` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `package_id` INT NOT NULL,
  `os_id` INT NOT NULL,
  `cpu` INT NOT NULL DEFAULT 0,
  `ram` INT NOT NULL DEFAULT 0,
  `disk` INT NOT NULL DEFAULT 0,
  `state` VARCHAR(16) NOT NULL DEFAULT 'running',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vps_demo_user` (`user_id`),
  CONSTRAINT `fk_vps_demo_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `options` (`key`, `value`)
SELECT 'vps_provider_mode', 'live'
WHERE NOT EXISTS (SELECT 1 FROM `options` WHERE `key` = 'vps_provider_mode');

INSERT INTO `tbl_cloudvps_packages` (`product_id`, `name`, `cpu`, `ram`, `disk`, `price_1_month`, `status`)
SELECT 900001, 'VPS Demo Basic', '1', '1', '20', 30000, 1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900001);
INSERT INTO `tbl_cloudvps_packages` (`product_id`, `name`, `cpu`, `ram`, `disk`, `price_1_month`, `status`)
SELECT 900002, 'VPS Demo Standard', '2', '2', '40', 60000, 1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900002);
INSERT INTO `tbl_cloudvps_packages` (`product_id`, `name`, `cpu`, `ram`, `disk`, `price_1_month`, `status`)
SELECT 900003, 'VPS Demo Plus', '4', '4', '80', 120000, 1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900003);
