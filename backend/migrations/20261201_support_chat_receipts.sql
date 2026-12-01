-- Additive only: no backfill and no changes to messages or financial data.
CREATE TABLE IF NOT EXISTS vynx_support_chat_receipts (
    ticket_id INT NOT NULL,
    actor_key VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    actor_side VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    delivered_reply_id BIGINT NOT NULL DEFAULT 0,
    seen_reply_id BIGINT NOT NULL DEFAULT 0,
    typing_until DATETIME NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (ticket_id, actor_key),
    KEY receipt_peer (ticket_id, actor_side),
    CONSTRAINT fk_support_receipt_ticket FOREIGN KEY (ticket_id) REFERENCES tbl_tickets (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
