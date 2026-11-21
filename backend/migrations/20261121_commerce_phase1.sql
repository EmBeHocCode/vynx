-- VYNX-FEATURE: COMMERCE_PHASE1 | Chỉ thêm bảng; không sửa ví, hóa đơn hoặc dịch vụ cũ.
CREATE TABLE IF NOT EXISTS commerce_carts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 slot VARCHAR(40) NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 quote_json MEDIUMTEXT NULL,
 quoted_at DATETIME NULL,
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 UNIQUE KEY owner_slot (user_id,slot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_cart_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cart_id BIGINT UNSIGNED NOT NULL,
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 configuration_json TEXT NOT NULL,
 months INT NOT NULL,
 quantity INT NOT NULL,
 KEY cart_items (cart_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 public_id CHAR(32) NOT NULL,
 user_id INT NOT NULL,
 checkout_key VARCHAR(80) NOT NULL,
 request_hash CHAR(64) NOT NULL,
 cart_id BIGINT UNSIGNED NOT NULL,
 order_status VARCHAR(20) NOT NULL DEFAULT 'pending',
 payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
 fulfillment_status VARCHAR(20) NOT NULL DEFAULT 'not_started',
 currency CHAR(3) NOT NULL DEFAULT 'VND',
 total BIGINT UNSIGNED NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 UNIQUE KEY order_public (public_id),
 UNIQUE KEY checkout_once (user_id,checkout_key),
 KEY owner_orders (user_id,id),
 KEY order_expiry (order_status,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 snapshot_json MEDIUMTEXT NOT NULL,
 quantity INT NOT NULL,
 unit_price BIGINT UNSIGNED NOT NULL,
 line_total BIGINT UNSIGNED NOT NULL,
 KEY order_items (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_order_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 actor_id INT NOT NULL,
 event_type VARCHAR(30) NOT NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 KEY order_events (order_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Một quan sát nguồn cấp có hạn dùng, KHÔNG phải giữ chỗ, tồn kho suy từ status hay lệnh gọi nhà cung cấp.
CREATE TABLE IF NOT EXISTS commerce_supply (
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 availability VARCHAR(20) NOT NULL,
 capacity INT UNSIGNED NOT NULL DEFAULT 0,
 evidence VARCHAR(200) NOT NULL,
 verified_by INT NOT NULL,
 verified_at DATETIME NOT NULL,
 valid_until DATETIME NOT NULL,
 PRIMARY KEY (product_kind,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_waitlist (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'waiting',
 created_at DATETIME NOT NULL,
 UNIQUE KEY wait_once (user_id,product_kind,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
