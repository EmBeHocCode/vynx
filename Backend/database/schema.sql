CREATE DATABASE IF NOT EXISTS vynxcloud
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE vynxcloud;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role VARCHAR(30) NOT NULL DEFAULT 'user',
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    gender ENUM('male','female','other','unknown') NOT NULL DEFAULT 'unknown',
    birth_date DATE NULL,
    address VARCHAR(255) NULL,
    wallet_balance DECIMAL(15,2) NOT NULL DEFAULT 0,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) NULL,
    avatar_frame VARCHAR(255) NULL,
    avatar_scale DECIMAL(4,2) NOT NULL DEFAULT 1.00,
    status ENUM('active','blocked') NOT NULL DEFAULT 'active',
    email_verified_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    INDEX idx_users_status (status),
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(160) NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_resets_email (email),
    INDEX idx_password_resets_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(64) NOT NULL UNIQUE,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    remember_me TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_sessions_user_active (user_id, revoked_at),
    INDEX idx_user_sessions_activity (last_activity_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (role, full_name, username, email, password, wallet_balance, status, created_at, updated_at)
SELECT 'admin', CONVERT(0x5175E1BAA36E207472E1BB8B207669C3AA6E USING utf8mb4), 'admin', 'admin@local.test', '$2y$10$P6G2CqSaAxjgLqxN0ZWJreecPpJlasetEXmBQP46tUuF3ttWsnudG', 0, 'active', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@local.test');

INSERT INTO users (role, full_name, username, email, password, wallet_balance, status, created_at, updated_at)
SELECT 'user', CONVERT(0x4B68C3A163682068C3A06E672064656D6F USING utf8mb4), 'meowuser', 'demo@vynx.local', '$2y$10$TjJkBj7RcwgnW9TRLSkmgemnf8Kt.yu85sIPsnaM1sKY9w9vOB9iW', 150000, 'active', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'demo@vynx.local');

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

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_code VARCHAR(60) NOT NULL UNIQUE,
    product_id INT NULL,
    product_name VARCHAR(180) NULL,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    billing_months INT NOT NULL DEFAULT 1,
    status ENUM('pending','paid','processing','completed','cancelled','failed') NOT NULL DEFAULT 'processing',
    vps_cpu VARCHAR(40) NULL,
    vps_ram VARCHAR(40) NULL,
    vps_disk VARCHAR(60) NULL,
    vps_bandwidth VARCHAR(80) NULL,
    vps_price DECIMAL(15,2) NULL,
    os VARCHAR(120) NULL,
    hostname VARCHAR(120) NULL,
    server_ip VARCHAR(45) NULL,
    ssh_username VARCHAR(80) NULL,
    ssh_port INT NULL,
    vps_region VARCHAR(80) NULL,
    setup_note TEXT NULL,
    activated_at DATETIME NULL,
    expires_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_orders_user_created (user_id, created_at),
    INDEX idx_orders_status (status),
    INDEX idx_orders_vps_lifecycle (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(180) NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_code VARCHAR(60) NOT NULL UNIQUE,
    transaction_type ENUM('deposit','spend','refund','adjustment') NOT NULL DEFAULT 'deposit',
    payment_method VARCHAR(40) NOT NULL DEFAULT 'wallet',
    direction ENUM('credit','debit') NOT NULL DEFAULT 'credit',
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    balance_before DECIMAL(15,2) NOT NULL DEFAULT 0,
    balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('pending','completed','failed') NOT NULL DEFAULT 'completed',
    description VARCHAR(255) NULL,
    provider VARCHAR(40) NULL,
    external_reference VARCHAR(120) NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallet_transactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_wallet_user_created (user_id, created_at),
    INDEX idx_wallet_status_type (status, transaction_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
