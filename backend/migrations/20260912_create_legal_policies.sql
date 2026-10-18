-- Vynx legal documents and acceptance audit trail.
-- Default document content is versioned and inserted by backend/services/legal.php.

CREATE TABLE IF NOT EXISTS `legal_documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_type` VARCHAR(40) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `version` VARCHAR(20) NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `summary` VARCHAR(500) NOT NULL,
    `content_json` LONGTEXT NOT NULL,
    `content_hash` CHAR(64) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'active',
    `effective_at` DATETIME NOT NULL,
    `published_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_legal_document_version` (`slug`, `version`),
    KEY `idx_legal_document_active` (`document_type`, `status`, `effective_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legal_acceptances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `document_id` BIGINT UNSIGNED NOT NULL,
    `context` VARCHAR(40) NOT NULL,
    `reference_type` VARCHAR(40) DEFAULT NULL,
    `reference_id` VARCHAR(80) DEFAULT NULL,
    `content_hash` CHAR(64) NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `accepted_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_legal_acceptance_user` (`user_id`, `accepted_at`),
    KEY `idx_legal_acceptance_document` (`document_id`, `user_id`),
    CONSTRAINT `fk_legal_acceptance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_legal_acceptance_document` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

