-- VYNX-FEATURE: REVIEW_SHOWCASE | Hồ sơ chỉ gắn với đánh giá thật khi khách đồng ý; nội dung minh họa lưu riêng.
ALTER TABLE customer_reviews ADD COLUMN IF NOT EXISTS profile_consent TINYINT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS customer_review_examples (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    example_key VARCHAR(40) NOT NULL,
    user_id INT NOT NULL,
    display_name VARCHAR(40) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    body VARCHAR(600) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_review_example_key (example_key),
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
