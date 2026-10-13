CREATE TABLE IF NOT EXISTS vynx_ai_conversations (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    owner_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    archived TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX owner_updated (owner_id, archived, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vynx_ai_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    conversation_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    speaker VARCHAR(12) NOT NULL,
    content MEDIUMTEXT NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX conversation_messages (conversation_id, id),
    CONSTRAINT vynx_ai_message_conversation FOREIGN KEY (conversation_id)
        REFERENCES vynx_ai_conversations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
