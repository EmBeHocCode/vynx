CREATE TABLE IF NOT EXISTS vynx_ai_memory_jobs (
    conversation_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    owner_id INT NOT NULL,
    action VARCHAR(12) NOT NULL,
    revision BIGINT UNSIGNED NOT NULL DEFAULT 1,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    updated_at DATETIME NOT NULL,
    INDEX pending_owner (owner_id, status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
