-- Đặt trước thu cọc chỉ mở theo từng offer do Admin duyệt. Không sửa lịch sử thanh toán.
CREATE TABLE IF NOT EXISTS commerce_preorder_offers (
 product_kind VARCHAR(10) NOT NULL,
 product_id INT NOT NULL,
 enabled TINYINT NOT NULL DEFAULT 0,
 eta DATETIME NOT NULL,
 revision INT NOT NULL DEFAULT 1,
 updated_by INT NOT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY(product_kind,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_preorders (
 order_id BIGINT UNSIGNED PRIMARY KEY,
 user_id INT NOT NULL,
 request_key VARCHAR(80) NOT NULL,
 request_hash CHAR(64) NOT NULL,
 offer_revision INT NOT NULL,
 eta DATETIME NOT NULL,
 deposit_amount BIGINT UNSIGNED NOT NULL,
 balance_amount BIGINT UNSIGNED NOT NULL,
 deposit_payment_id BIGINT UNSIGNED NULL,
 balance_payment_id BIGINT UNSIGNED NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'awaiting_deposit',
 ready_at DATETIME NULL,
 balance_due_at DATETIME NULL,
 created_at DATETIME NOT NULL,
 cancelled_at DATETIME NULL,
 UNIQUE KEY preorder_request(user_id,request_key),
 UNIQUE KEY preorder_deposit(deposit_payment_id),
 UNIQUE KEY preorder_balance(balance_payment_id),
 KEY preorder_work(status,eta),
 CONSTRAINT preorder_order FOREIGN KEY(order_id) REFERENCES commerce_orders(id),
 CONSTRAINT preorder_paid_deposit FOREIGN KEY(deposit_payment_id) REFERENCES commerce_payments(id),
 CONSTRAINT preorder_paid_balance FOREIGN KEY(balance_payment_id) REFERENCES commerce_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_preorder_payments (
 payment_id BIGINT UNSIGNED PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 stage VARCHAR(10) NOT NULL,
 CONSTRAINT preorder_stage_payment FOREIGN KEY(payment_id) REFERENCES commerce_payments(id),
 CONSTRAINT preorder_stage_order FOREIGN KEY(order_id) REFERENCES commerce_preorders(order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS commerce_preorder_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 payment_id BIGINT UNSIGNED NOT NULL,
 amount BIGINT UNSIGNED NOT NULL,
 method VARCHAR(20) NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'requested',
 requested_by INT NOT NULL,
 evidence VARCHAR(200) NOT NULL DEFAULT '',
 resolved_by INT NULL,
 created_at DATETIME NOT NULL,
 resolved_at DATETIME NULL,
 KEY preorder_refund_order(order_id),
 UNIQUE KEY preorder_refund_payment(payment_id),
 CONSTRAINT preorder_refund_order_fk FOREIGN KEY(order_id) REFERENCES commerce_preorders(order_id),
 CONSTRAINT preorder_refund_payment_fk FOREIGN KEY(payment_id) REFERENCES commerce_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
