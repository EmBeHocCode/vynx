-- VYNX-FEATURE: EMAIL_CODE | Chạy khi phát hành; không tự tạo bảng từ request của khách.
CREATE TABLE IF NOT EXISTS account_email_codes (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    user_id INT DEFAULT NULL,
    purpose VARCHAR(32) NOT NULL,
    recipient_email VARCHAR(254) DEFAULT NULL,
    code_hash VARCHAR(255) NOT NULL,
    binding_digest CHAR(64) NOT NULL,
    payload_digest CHAR(64) NOT NULL,
    version_digest CHAR(64) NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    sent_at BIGINT UNSIGNED DEFAULT NULL,
    consumed_at BIGINT UNSIGNED DEFAULT NULL,
    KEY idx_email_code_owner (user_id, purpose, consumed_at),
    KEY idx_email_code_expiry (expires_at),
    CONSTRAINT fk_email_code_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS account_email_code_limits (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    window_started_at BIGINT UNSIGNED NOT NULL,
    last_requested_at BIGINT UNSIGNED NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
