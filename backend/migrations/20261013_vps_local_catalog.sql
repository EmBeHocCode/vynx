-- Chỉ cập nhật cấu trúc danh mục, giữ ví, hóa đơn, dịch vụ đã mua và mức giá đã tùy chỉnh.
ALTER TABLE `tbl_cloudvps_packages`
  ADD COLUMN IF NOT EXISTS `local_catalog` TINYINT NOT NULL DEFAULT 0;
ALTER TABLE `tbl_coupon_used`
  ADD INDEX IF NOT EXISTS `idx_coupon_user` (`coupon_id`, `user_id`),
  ADD INDEX IF NOT EXISTS `idx_coupon_transaction` (`trans_id`, `user_id`);

UPDATE `tbl_cloudvps_packages` SET `local_catalog` = 1
WHERE `product_id` IN (900001,900002,900003);
UPDATE `tbl_cloudvps_packages` SET `name` = 'VPS Basic'
WHERE `product_id` = 900001 AND `name` = 'VPS Demo Basic';
UPDATE `tbl_cloudvps_packages` SET `name` = 'VPS Standard'
WHERE `product_id` = 900002 AND `name` = 'VPS Demo Standard';
UPDATE `tbl_cloudvps_packages` SET `name` = 'VPS Plus'
WHERE `product_id` = 900003 AND `name` = 'VPS Demo Plus';

INSERT INTO `tbl_cloudvps_packages` (`product_id`,`name`,`cpu`,`ram`,`disk`,`price_1_month`,`status`,`local_catalog`)
SELECT 900004,'VPS Pro',4,8,120,200000,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900004);
INSERT INTO `tbl_cloudvps_packages` (`product_id`,`name`,`cpu`,`ram`,`disk`,`price_1_month`,`status`,`local_catalog`)
SELECT 900005,'VPS Business',6,12,160,300000,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900005);
INSERT INTO `tbl_cloudvps_packages` (`product_id`,`name`,`cpu`,`ram`,`disk`,`price_1_month`,`status`,`local_catalog`)
SELECT 900006,'VPS Elite',8,16,240,450000,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_cloudvps_packages` WHERE `product_id` = 900006);
