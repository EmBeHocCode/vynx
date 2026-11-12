-- Chỉ bổ sung cấu trúc và có thể chạy lại; không đổi số dư, đơn hàng hoặc cài đặt hiện có.
CREATE TABLE IF NOT EXISTS vps_order_queue (
    operation_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    provider VARCHAR(20) NOT NULL,
    request_encrypted MEDIUMTEXT DEFAULT NULL,
    status ENUM('pending','dispatching','review','completed','refunded') NOT NULL DEFAULT 'pending',
    approved_by INT DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (operation_key),
    KEY idx_vps_order_pending (status, created_at),
    CONSTRAINT fk_vps_order_checkout FOREIGN KEY (operation_key) REFERENCES vps_checkout (operation_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vps_order_mail (
    operation_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    next_attempt_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    sent_at DATETIME DEFAULT NULL,
    PRIMARY KEY (operation_key),
    KEY idx_vps_mail_pending (status, next_attempt_at),
    CONSTRAINT fk_vps_mail_checkout FOREIGN KEY (operation_key) REFERENCES vps_checkout (operation_key) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
