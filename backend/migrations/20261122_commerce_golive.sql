-- VYNX-FEATURE: COMMERCE_FULFILLMENT | Thêm dữ liệu mới, không thay đổi lịch sử tài chính.
CREATE TABLE IF NOT EXISTS commerce_fulfillments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 item_id BIGINT UNSIGNED NOT NULL,
 unit_no INT UNSIGNED NOT NULL,
 operation_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 kind VARCHAR(10) NOT NULL,
 provider VARCHAR(10) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'ready',
 amount BIGINT UNSIGNED NOT NULL,
 target_json TEXT NOT NULL,
 request_encrypted TEXT NULL,
 receipt_json TEXT NULL,
 service_id INT NULL,
 remote_id VARCHAR(120) NULL,
 resource_key CHAR(64) NULL,
 invoice_id INT NULL,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 reason VARCHAR(120) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 dispatched_at DATETIME NULL,
 completed_at DATETIME NULL,
 UNIQUE KEY fulfillment_unit(item_id,unit_no),
 UNIQUE KEY fulfillment_operation(operation_key),
 UNIQUE KEY fulfillment_service(kind,service_id),
 UNIQUE KEY fulfillment_invoice(invoice_id),
 UNIQUE KEY fulfillment_remote(kind,provider,remote_id),
 UNIQUE KEY fulfillment_resource(resource_key),
 KEY fulfillment_work(status,id),
 CONSTRAINT commerce_fulfillment_order FOREIGN KEY(order_id) REFERENCES commerce_orders(id),
 CONSTRAINT commerce_fulfillment_item FOREIGN KEY(item_id) REFERENCES commerce_order_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_worker_heartbeats (
 worker_name VARCHAR(30) PRIMARY KEY,
 status VARCHAR(20) NOT NULL,
 last_seen_at DATETIME NOT NULL,
 last_success_at DATETIME NULL,
 summary_json TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_effect_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 effect_key VARCHAR(120) NOT NULL,
 channel VARCHAR(20) NOT NULL,
 user_id INT NOT NULL,
 payload_json TEXT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'pending',
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL,
 dispatched_at DATETIME NULL,
 finished_at DATETIME NULL,
 UNIQUE KEY effect_once(effect_key,channel),
 KEY effect_work(status,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_refund_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 fulfillment_id BIGINT UNSIGNED NOT NULL,
 amount BIGINT UNSIGNED NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'requested',
 method VARCHAR(20) NOT NULL,
 request_key VARCHAR(80) NOT NULL,
 requested_by INT NOT NULL,
 reason VARCHAR(500) NOT NULL,
 evidence VARCHAR(200) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 resolved_at DATETIME NULL,
 UNIQUE KEY refund_unit(fulfillment_id),
 UNIQUE KEY refund_request(request_key),
 KEY refund_work(status,id),
 CONSTRAINT commerce_refund_order FOREIGN KEY(order_id) REFERENCES commerce_orders(id),
 CONSTRAINT commerce_refund_unit FOREIGN KEY(fulfillment_id) REFERENCES commerce_fulfillments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_bank_ownership (
 bank_id INT PRIMARY KEY,
 account_hash CHAR(64) NOT NULL,
 source VARCHAR(20) NOT NULL,
 cutover_at DATETIME NOT NULL,
 evidence VARCHAR(200) NOT NULL,
 updated_at DATETIME NOT NULL,
 UNIQUE KEY bank_account_source(account_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
