-- VYNX-FEATURE: ADMIN_WALLET | Biên nhận chống cộng/trừ trùng, tách nguồn quản trị khỏi ngân hàng.
CREATE TABLE IF NOT EXISTS admin_wallet_adjustments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    operation_key CHAR(64) NOT NULL,
    actor_id INT NOT NULL,
    user_id INT NOT NULL,
    direction ENUM('credit','debit') NOT NULL,
    wallet_type TINYINT UNSIGNED NOT NULL DEFAULT 1,
    amount INT UNSIGNED NOT NULL,
    reason VARCHAR(300) NOT NULL,
    receipt_id INT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_admin_wallet_operation (operation_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VYNX-FEATURE: ORDER_REVIEWS | Mỗi đơn một đánh giá; đánh giá chung không bắt buộc gắn hóa đơn.
ALTER TABLE customer_reviews MODIFY invoice_id INT NULL;
ALTER TABLE customer_reviews ADD COLUMN IF NOT EXISTS review_scope VARCHAR(64) NOT NULL DEFAULT 'general';
ALTER TABLE customer_reviews ADD COLUMN IF NOT EXISTS product_kind VARCHAR(20) NULL;
ALTER TABLE customer_reviews ADD COLUMN IF NOT EXISTS product_label VARCHAR(160) NULL;
ALTER TABLE customer_reviews ADD COLUMN IF NOT EXISTS edited_by_admin TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE customer_reviews MODIFY status ENUM('pending','approved','rejected','hidden','withdrawn','deleted') NOT NULL DEFAULT 'pending';
DROP INDEX IF EXISTS uq_customer_review_user ON customer_reviews;
ALTER TABLE customer_reviews ADD UNIQUE KEY IF NOT EXISTS uq_customer_review_scope (user_id,review_scope);
ALTER TABLE customer_review_events ADD COLUMN IF NOT EXISTS before_json MEDIUMTEXT NULL;
ALTER TABLE customer_review_events ADD COLUMN IF NOT EXISTS after_json MEDIUMTEXT NULL;
CREATE TABLE IF NOT EXISTS customer_review_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    purchase_key VARCHAR(100) NOT NULL,
    user_id INT NOT NULL,
    invoice_id INT NULL,
    product_kind VARCHAR(20) NOT NULL,
    service_id INT NOT NULL,
    product_label VARCHAR(160) NOT NULL,
    status ENUM('pending','skipped','submitted') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    resolved_at DATETIME NULL,
    UNIQUE KEY uq_review_purchase (purchase_key),
    KEY idx_review_request_user (user_id,status,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
