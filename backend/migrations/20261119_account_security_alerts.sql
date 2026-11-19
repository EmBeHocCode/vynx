-- VYNX-FEATURE: SECURITY_ALERTS | Chạy có chủ đích khi phát hành; request đăng nhập không tự tạo bảng.
CREATE TABLE IF NOT EXISTS account_known_devices (
    user_id INT NOT NULL,
    device_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    device_name VARCHAR(120) NOT NULL,
    first_seen_at DATETIME NOT NULL,
    last_seen_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, device_digest),
    CONSTRAINT fk_known_device_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS account_security_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    event_type VARCHAR(40) NOT NULL,
    event_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    device_name VARCHAR(120) NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    recipient_email VARCHAR(254) DEFAULT NULL,
    email_status VARCHAR(16) NOT NULL DEFAULT 'pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NOT NULL,
    sent_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_security_event_key (event_key),
    KEY idx_security_owner (user_id, id),
    KEY idx_security_mail (email_status, next_attempt_at),
    CONSTRAINT fk_security_event_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
