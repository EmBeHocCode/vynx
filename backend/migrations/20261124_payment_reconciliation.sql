-- Chỉ lưu bằng chứng đối soát, không cập nhật ví, đơn, hóa đơn hoặc inbox webhook.
CREATE TABLE IF NOT EXISTS commerce_reconciliation_observations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 environment VARCHAR(10) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 provider_transaction_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 provider_bank_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 evidence_hash CHAR(64) NOT NULL,
 evidence_json MEDIUMTEXT NOT NULL,
 amount BIGINT UNSIGNED NOT NULL,
 transaction_at DATETIME NOT NULL,
 status VARCHAR(20) NOT NULL,
 possible_event_id BIGINT UNSIGNED NULL,
 first_seen_at DATETIME NOT NULL,
 last_seen_at DATETIME NOT NULL,
 UNIQUE KEY reconciliation_identity (environment,provider_bank_id,provider_transaction_id),
 KEY reconciliation_attention (environment,status,id),
 CONSTRAINT reconciliation_possible_event FOREIGN KEY (possible_event_id) REFERENCES commerce_payment_events(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Không xóa UNIQUE reference cũ trong đợt này. Va chạm phải giữ cả payload thứ hai để đối soát, không được coi là nạp thành công.
CREATE TABLE IF NOT EXISTS commerce_payment_event_conflicts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 event_id BIGINT UNSIGNED NOT NULL,
 provider_event_id VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 payload_json MEDIUMTEXT NOT NULL,
 created_at DATETIME NOT NULL,
 UNIQUE KEY conflict_once (provider_event_id,payload_hash),
 CONSTRAINT payment_conflict_event FOREIGN KEY (event_id) REFERENCES commerce_payment_events(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
