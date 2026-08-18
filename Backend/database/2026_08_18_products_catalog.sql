USE vynxcloud;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(160) NOT NULL UNIQUE,
    description TEXT NULL,
    display_order INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    INDEX idx_categories_status_order (status, display_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    badge VARCHAR(80) NULL,
    price DECIMAL(15,2) NOT NULL DEFAULT 0,
    billing_cycle VARCHAR(40) NOT NULL DEFAULT 'month',
    short_description VARCHAR(255) NULL,
    description TEXT NULL,
    specs TEXT NULL,
    image VARCHAR(255) NULL,
    stock_status ENUM('in_stock','out_of_stock') NOT NULL DEFAULT 'in_stock',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX idx_products_status_featured (status, is_featured, display_order),
    INDEX idx_products_category_status (category_id, status, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (id, name, slug, description, display_order, status)
VALUES
(1, 'Cloud VPS', 'cloud-vps', 'Các gói Cloud VPS chính cho website, API, bot, học Linux và dự án cá nhân.', 1, 'active'),
(2, 'VPS Sinh viên', 'vps-sinh-vien', 'Nhóm VPS nhỏ gọn, chi phí thấp cho học tập, đồ án và lab SSH.', 2, 'active'),
(3, 'VPS Hiệu năng cao', 'vps-hieu-nang-cao', 'Nhóm VPS nhiều CPU, RAM và NVMe hơn cho dự án cần tải ổn định.', 3, 'active');

INSERT IGNORE INTO products (category_id, name, slug, badge, price, billing_cycle, short_description, description, specs, stock_status, status, is_featured, display_order)
VALUES
(2, 'Student Nano', 'student-nano', 'Cho người mới', 49000, 'month', 'Gói VPS nhỏ nhất để học Linux, SSH và chạy web mini.', 'Phù hợp sinh viên mới bắt đầu làm quen VPS, thao tác terminal, cài Nginx/Apache và deploy website cơ bản.', 'CPU: 1 vCPU\nRAM: 1 GB\nDisk: 20 GB NVMe\nBandwidth: 1 TB\nIP: 1 IPv4\nLocation: VN / SG', 'in_stock', 'active', 0, 1),
(2, 'Student Basic', 'student-basic', 'Tiết kiệm', 79000, 'month', 'Khởi đầu nhẹ cho bài tập web, bot nhỏ và API mini.', 'Phù hợp project PHP/Node nhỏ, bot học tập, API mini và môi trường thử nghiệm cần online liên tục.', 'CPU: 1 vCPU\nRAM: 2 GB\nDisk: 30 GB NVMe\nBandwidth: 2 TB\nIP: 1 IPv4\nLocation: VN / SG', 'in_stock', 'active', 0, 2),
(1, 'Cloud VPS Starter', 'cloud-vps-starter', 'Phổ biến', 149000, 'month', 'Gói cân bằng cho website mới chạy và landing page.', 'Phù hợp website giới thiệu, WordPress nhẹ, Laravel nhỏ, backend cá nhân và các dịch vụ cần triển khai nhanh.', 'CPU: 2 vCPU\nRAM: 2 GB\nDisk: 40 GB NVMe\nBandwidth: 2 TB\nIP: 1 IPv4\nLocation: VN / SG', 'in_stock', 'active', 1, 3),
(1, 'Cloud VPS Business', 'cloud-vps-business', 'Dự án thật', 379000, 'month', 'Cấu hình cân bằng cho web bán hàng và automation nhẹ.', 'Phù hợp website thương mại điện tử vừa, API nội bộ, bot hỗ trợ và workload cần tài nguyên ổn định hơn.', 'CPU: 4 vCPU\nRAM: 8 GB\nDisk: 120 GB NVMe\nBandwidth: 3 TB\nIP: 1 IPv4\nLocation: VN / SG', 'in_stock', 'active', 0, 4),
(3, 'Cloud Server High CPU', 'cloud-server-high-cpu', 'Hiệu năng', 699000, 'month', 'Tối ưu CPU cho backend xử lý nhiều tác vụ.', 'Phù hợp API, automation, worker nền, xử lý tác vụ định kỳ và hệ thống cần nhiều CPU hơn RAM.', 'CPU: 6 vCPU\nRAM: 8 GB\nDisk: 180 GB NVMe\nBandwidth: 4 TB\nIP: 1 IPv4\nLocation: SG', 'in_stock', 'active', 0, 5),
(3, 'Cloud Server Pro', 'cloud-server-pro', 'Cao cấp', 899000, 'month', 'Tài nguyên lớn cho website và dịch vụ cần ổn định.', 'Phù hợp website có doanh thu, app nội bộ, database nhỏ, API ổn định và workload cần dư tài nguyên.', 'CPU: 6 vCPU\nRAM: 16 GB\nDisk: 320 GB NVMe\nBandwidth: 6 TB\nIP: 1 IPv4\nLocation: SG', 'in_stock', 'active', 0, 6);
