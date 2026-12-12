CREATE TABLE IF NOT EXISTS vynx_ticket_service_flow (
 ticket_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 owner_id BIGINT UNSIGNED NOT NULL,
 state VARCHAR(24) NOT NULL DEFAULT 'bot',
 assigned_to BIGINT UNSIGNED NULL,
 revision BIGINT UNSIGNED NOT NULL DEFAULT 1,
 resolution_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 event_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 reason VARCHAR(24) NOT NULL DEFAULT 'intake',
 priority VARCHAR(8) NOT NULL DEFAULT 'normal',
 handoff_at DATETIME NULL,
 escalated TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 KEY waiting_queue (state, handoff_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vynx_ticket_service_recipients (
 ticket_id BIGINT UNSIGNED NOT NULL,
 event_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 notification_id BIGINT UNSIGNED NOT NULL,
 is_online_recipient TINYINT UNSIGNED NOT NULL,
 last_slot SMALLINT NOT NULL DEFAULT -1,
 reminders_sent TINYINT UNSIGNED NOT NULL DEFAULT 0,
 handoff_at DATETIME NOT NULL,
 PRIMARY KEY (ticket_id,event_id,user_id),
 KEY recipient_queue (user_id,handoff_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vynx_ticket_retired_usage (
 source_reply_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 owner_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL,
 KEY usage_window (created_at),
 KEY owner_window (owner_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
