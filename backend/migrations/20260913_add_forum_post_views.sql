CREATE TABLE IF NOT EXISTS `forum_post_views` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id` BIGINT UNSIGNED NOT NULL,
    `user_id` INT DEFAULT NULL,
    `guest_key` CHAR(64) DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_forum_post_views_user` (`post_id`, `user_id`),
    UNIQUE KEY `uq_forum_post_views_guest` (`post_id`, `guest_key`),
    KEY `idx_forum_post_views_created` (`created_at`),
    CONSTRAINT `fk_forum_post_views_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_forum_post_views_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
