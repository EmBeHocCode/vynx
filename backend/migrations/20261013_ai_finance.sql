-- Chỉ bổ sung cấu trúc. Mặc định tắt tự động hóa và giữ nguyên các luồng thanh toán hiện có.
CREATE TABLE IF NOT EXISTS vynx_ai_finance_policy (
    id TINYINT PRIMARY KEY,
    read_enabled TINYINT NOT NULL DEFAULT 1,
    auto_enabled TINYINT NOT NULL DEFAULT 0,
    per_order_limit INT NOT NULL DEFAULT 1000000,
    daily_limit INT NOT NULL DEFAULT 5000000,
    revision BIGINT NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT IGNORE INTO vynx_ai_finance_policy (id) VALUES (1);

CREATE TABLE IF NOT EXISTS vynx_ai_finance_evidence (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    source_type VARCHAR(24) CHARACTER SET ascii NOT NULL,
    source_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    order_key VARCHAR(140) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    action VARCHAR(12) CHARACTER SET ascii NOT NULL,
    user_id INT NOT NULL,
    amount INT NOT NULL,
    issuer_id INT NULL,
    source_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    signature CHAR(64) CHARACTER SET ascii NOT NULL,
    expires_at BIGINT NOT NULL,
    consumed_by CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    last_attempt_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY evidence_source (source_type, source_key, action),
    UNIQUE KEY evidence_consumption (consumed_by),
    CONSTRAINT ai_evidence_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vynx_ai_finance_requests (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    creator_id INT NOT NULL,
    nonce CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    evidence_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    balance_before INT NOT NULL,
    ledger_watermark BIGINT NOT NULL,
    policy_revision BIGINT NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    expires_at BIGINT NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY request_retry (creator_id, nonce),
    INDEX request_queue (status, created_at),
    CONSTRAINT ai_request_creator FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT ai_request_evidence FOREIGN KEY (evidence_id) REFERENCES vynx_ai_finance_evidence(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vynx_ai_finance_audit (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    request_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
    actor_id INT NOT NULL,
    event VARCHAR(24) NOT NULL,
    order_key VARCHAR(140) CHARACTER SET ascii COLLATE ascii_bin NULL,
    action VARCHAR(12) CHARACTER SET ascii NULL,
    amount INT NOT NULL DEFAULT 0,
    budget_day DATE NULL,
    automatic TINYINT NOT NULL DEFAULT 0,
    policy_revision BIGINT NULL,
    per_order_limit INT NULL,
    daily_limit INT NULL,
    read_enabled TINYINT NULL,
    auto_enabled TINYINT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY request_event (request_id, event),
    INDEX finance_day (automatic, event, budget_day),
    INDEX finance_order (automatic, event, order_key)
) ENGINE=InnoDB;
