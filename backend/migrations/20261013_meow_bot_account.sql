CREATE TABLE IF NOT EXISTS vynx_ai_bot_accounts (
    bot_key VARCHAR(32) NOT NULL PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_vynx_ai_bot_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
