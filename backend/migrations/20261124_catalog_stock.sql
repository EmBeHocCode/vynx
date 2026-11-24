-- Trạng thái bán do shop quản lý, tách khỏi quan sát NCC có TTL trong commerce_supply.
-- Không thêm sẵn hàng hoặc đổi sản phẩm cũ; chưa có dòng cấu hình thì giữ cách bán hiện tại.
CREATE TABLE IF NOT EXISTS commerce_catalog_stock (
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 stock_status VARCHAR(20) NOT NULL DEFAULT 'available',
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by INT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (product_kind,product_id),
 CONSTRAINT catalog_stock_actor FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
