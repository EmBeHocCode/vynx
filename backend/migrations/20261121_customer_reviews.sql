-- VYNX-FEATURE: CUSTOMER_REVIEWS | Hai bảng riêng; không sửa dữ liệu người dùng, hóa đơn hoặc số dư.
CREATE TABLE IF NOT EXISTS customer_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    invoice_id INT NOT NULL,
    display_name VARCHAR(40) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    body VARCHAR(600) NOT NULL,
    status ENUM('pending','approved','rejected','hidden','withdrawn') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    consent_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    published_at DATETIME NULL,
    moderated_by INT NULL,
    moderation_note VARCHAR(300) NULL,
    UNIQUE KEY uq_customer_review_user (user_id),
    KEY idx_customer_review_public (status,published_at,id),
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_review_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    review_id BIGINT UNSIGNED NOT NULL,
    actor_id INT NOT NULL,
    from_status VARCHAR(16) NULL,
    to_status VARCHAR(16) NOT NULL,
    revision INT UNSIGNED NOT NULL,
    reason VARCHAR(300) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    KEY idx_customer_review_audit (review_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
