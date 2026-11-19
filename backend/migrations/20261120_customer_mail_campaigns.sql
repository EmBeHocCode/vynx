-- VYNX-FEATURE: CUSTOMER_MAIL | Chỉ thêm hàng chờ/cấu hình nhận thư, không bật ưu đãi cho khách cũ.
CREATE TABLE IF NOT EXISTS customer_mail_preferences (
    user_id INT NOT NULL PRIMARY KEY,
    marketing_requested TINYINT NOT NULL DEFAULT 0,
    marketing_opt_in TINYINT NOT NULL DEFAULT 0,
    confirmed_email VARCHAR(254) DEFAULT NULL,
    unsubscribe_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    updated_at BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_customer_mail_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_mail_campaigns (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    subject VARCHAR(120) NOT NULL,
    heading VARCHAR(120) NOT NULL,
    message TEXT NOT NULL,
    coupon_id INT DEFAULT NULL,
    audience VARCHAR(16) NOT NULL,
    selected_users TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    created_at BIGINT UNSIGNED NOT NULL,
    queued_at BIGINT UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_mail_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    event_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    user_id INT NOT NULL,
    event_type VARCHAR(24) NOT NULL,
    campaign_id INT DEFAULT NULL,
    payload_json TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at BIGINT UNSIGNED NOT NULL,
    created_at BIGINT UNSIGNED NOT NULL,
    sent_at BIGINT UNSIGNED DEFAULT NULL,
    KEY idx_customer_mail_due (status,next_attempt_at),
    KEY idx_customer_mail_user (user_id,event_type,status,sent_at),
    KEY idx_customer_mail_owner_sent (user_id,status,sent_at),
    KEY idx_customer_mail_sent (event_type,status,sent_at),
    KEY idx_customer_mail_campaign (campaign_id,status),
    CONSTRAINT fk_customer_mail_event_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
