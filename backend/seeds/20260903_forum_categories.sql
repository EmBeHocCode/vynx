INSERT INTO `forum_categories` (`name`, `slug`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
('Cloud VPS', 'cloud-vps', 'Trao đổi về Cloud VPS và vận hành máy chủ.', 1, 10, NOW(), NOW()),
('Hosting', 'hosting', 'Hỏi đáp về hosting, tên miền và website.', 1, 20, NOW(), NOW()),
('Thanh toán', 'thanh-toan', 'Hỗ trợ nạp tiền, hóa đơn và gia hạn.', 1, 30, NOW(), NOW()),
('Linux & DevOps', 'linux-devops', 'Chia sẻ kiến thức Linux, Docker và triển khai.', 1, 40, NOW(), NOW()),
('Cộng đồng', 'cong-dong', 'Thảo luận chung giữa các thành viên Vynx.', 1, 50, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `is_active` = VALUES(`is_active`),
    `sort_order` = VALUES(`sort_order`),
    `updated_at` = NOW();
