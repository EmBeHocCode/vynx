-- Additive only. Apply with the reviewed migration operator; retain tables on rollback.
-- No existing ticket, reply, user, or account state is changed or backfilled.
CREATE TABLE IF NOT EXISTS vynx_ticket_operations (
    ticket_id INT NOT NULL,
    revision INT UNSIGNED NOT NULL,
    category VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    priority VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mode VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    assignee_id INT NULL,
    object_kind VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'none',
    object_ref VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
    released_after_reply_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reason_code VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'none',
    observed_status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'unknown',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (ticket_id),
    KEY ticket_ops_queue (mode, priority, ticket_id),
    KEY ticket_ops_assignee (assignee_id, mode, ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Application only INSERTs events. Give no UPDATE/DELETE privilege where a dedicated role exists.
-- No transcript, contact data, credentials, or free-text handoff is stored here.
CREATE TABLE IF NOT EXISTS vynx_ticket_operation_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    revision INT UNSIGNED NOT NULL,
    actor_id INT NOT NULL,
    actor_kind VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    action VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    input_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    before_state TEXT NOT NULL,
    after_state TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY ticket_ops_request (ticket_id, request_hash),
    UNIQUE KEY ticket_ops_revision (ticket_id, revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
