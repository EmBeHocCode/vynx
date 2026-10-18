CREATE TABLE IF NOT EXISTS vynx_support_dispatch (
    id TINYINT NOT NULL PRIMARY KEY,
    revision BIGINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;
INSERT IGNORE INTO vynx_support_dispatch (id, revision) VALUES (1, 0);

CREATE TABLE IF NOT EXISTS vynx_support_shifts (
    user_id INT NOT NULL PRIMARY KEY,
    active TINYINT NOT NULL DEFAULT 0,
    checked_in_at DATETIME NULL,
    checked_out_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vynx_support_shift_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(12) NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vynx_support_ai_jobs (
    source_reply_id BIGINT NOT NULL PRIMARY KEY,
    ticket_id INT NOT NULL,
    visit_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    duty_revision BIGINT NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX ticket_jobs (ticket_id),
    INDEX job_rate (created_at)
) ENGINE=InnoDB;
