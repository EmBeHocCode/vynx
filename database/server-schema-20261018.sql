-- Vynx schema-only recovery snapshot, 2026-10-18. No customer rows.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE `auth_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_digest` char(64) NOT NULL,
  `source` varchar(24) NOT NULL DEFAULT 'password',
  `remember_selector` varchar(32) DEFAULT NULL,
  `ip` varchar(64) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `device_name` varchar(100) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `last_activity_at` datetime NOT NULL,
  `idle_expires_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_sessions_digest` (`session_digest`),
  KEY `idx_auth_sessions_remember` (`remember_selector`),
  KEY `idx_auth_sessions_user_active` (`user_id`,`revoked_at`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `auth_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `selector` varchar(32) DEFAULT NULL,
  `token_digest` char(64) DEFAULT NULL,
  `ip` varchar(64) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `device_name` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `idle_expires_at` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_tokens_selector` (`selector`),
  KEY `idx_auth_tokens_user_active` (`user_id`,`revoked_at`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `bank` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `short_name` text NOT NULL,
  `accountNumber` text NOT NULL,
  `accountName` text NOT NULL,
  `url_api` text DEFAULT NULL,
  `status` int(11) DEFAULT 1,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE `cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `trans_id` varchar(255) DEFAULT NULL,
  `telco` varchar(255) DEFAULT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `price` int(11) NOT NULL DEFAULT 0,
  `serial` text DEFAULT NULL,
  `pin` text DEFAULT NULL,
  `status` varchar(55) NOT NULL DEFAULT 'pending',
  `create_date` datetime NOT NULL,
  `update_date` datetime NOT NULL,
  `reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trans_id` (`trans_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `forum_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forum_categories_slug` (`slug`),
  KEY `idx_forum_categories_active_order` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_chat_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint(20) unsigned NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_forum_chat_conversation` (`conversation_id`,`created_at`),
  KEY `idx_forum_chat_receiver` (`receiver_id`,`is_read`),
  KEY `fk_forum_chat_sender` (`sender_id`),
  CONSTRAINT `fk_forum_chat_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `forum_conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_chat_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_chat_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `content` text NOT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_forum_comments_post` (`post_id`,`parent_id`,`created_at`),
  KEY `idx_forum_comments_user` (`user_id`),
  KEY `fk_forum_comments_parent` (`parent_id`),
  CONSTRAINT `fk_forum_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `forum_comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_comments_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_conversations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forum_conversation_user` (`user_id`),
  KEY `idx_forum_conversations_admin` (`admin_id`,`updated_at`),
  CONSTRAINT `fk_forum_conversations_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_conversations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` varchar(40) NOT NULL,
  `title` varchar(180) NOT NULL,
  `message` varchar(500) NOT NULL,
  `related_type` varchar(30) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_forum_notifications_user` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_forum_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_post_views` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_id` bigint(20) unsigned NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_key` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forum_post_views_user` (`post_id`,`user_id`),
  UNIQUE KEY `uq_forum_post_views_guest` (`post_id`,`guest_key`),
  KEY `idx_forum_post_views_created` (`created_at`),
  KEY `fk_forum_post_views_user` (`user_id`),
  CONSTRAINT `fk_forum_post_views_post` FOREIGN KEY (`post_id`) REFERENCES `forum_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_forum_post_views_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(180) NOT NULL,
  `content` text NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `view_count` bigint(20) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_forum_posts_feed` (`status`,`is_pinned`,`created_at`),
  KEY `idx_forum_posts_category` (`category_id`,`status`),
  KEY `idx_forum_posts_user` (`user_id`),
  CONSTRAINT `fk_forum_posts_category` FOREIGN KEY (`category_id`) REFERENCES `forum_categories` (`id`),
  CONSTRAINT `fk_forum_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forum_reactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `target_type` varchar(16) NOT NULL,
  `target_id` bigint(20) unsigned NOT NULL,
  `reaction_type` varchar(16) NOT NULL,
  `emoji_value` varchar(16) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forum_reaction_target` (`user_id`,`target_type`,`target_id`),
  KEY `idx_forum_reactions_target` (`target_type`,`target_id`,`reaction_type`),
  CONSTRAINT `fk_forum_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hosting_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `whm_id` int(11) NOT NULL DEFAULT 0,
  `package_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `disk_quota` varchar(255) NOT NULL,
  `bandwidth_limit` varchar(255) NOT NULL,
  `max_subdomains` varchar(255) NOT NULL,
  `max_parked_domains` varchar(255) NOT NULL,
  `max_addon_domains` varchar(255) NOT NULL,
  `language` varchar(50) DEFAULT NULL,
  `cpanel_module` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `price` int(11) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `trans_id` varchar(255) NOT NULL,
  `payment_method` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `create_time` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_trans_id` (`trans_id`),
  KEY `idx_invoices_user_time` (`user_id`,`create_time`),
  CONSTRAINT `fk_invoices_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `legal_acceptances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `context` varchar(40) NOT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` varchar(80) DEFAULT NULL,
  `content_hash` char(64) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `accepted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legal_acceptance_user` (`user_id`,`accepted_at`),
  KEY `idx_legal_acceptance_document` (`document_id`,`user_id`),
  CONSTRAINT `fk_legal_acceptance_document` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`),
  CONSTRAINT `fk_legal_acceptance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `legal_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(40) NOT NULL,
  `slug` varchar(64) NOT NULL,
  `version` varchar(20) NOT NULL,
  `title` varchar(180) NOT NULL,
  `summary` varchar(500) NOT NULL,
  `content_json` longtext NOT NULL,
  `content_hash` char(64) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `effective_at` datetime NOT NULL,
  `published_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_document_version` (`slug`,`version`),
  KEY `idx_legal_document_active` (`document_type`,`status`,`effective_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_balance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `money_before` text DEFAULT NULL,
  `money_change` text DEFAULT NULL,
  `money_after` text DEFAULT NULL,
  `time` datetime DEFAULT NULL,
  `content` text DEFAULT NULL,
  `user_id` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `log_ref` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT 0,
  `sotientruoc` int(11) DEFAULT 0,
  `sotienthaydoi` int(11) DEFAULT 0,
  `sotienhientai` int(11) DEFAULT 0,
  `reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `ip` text DEFAULT NULL,
  `device` text DEFAULT NULL,
  `create_date` datetime DEFAULT NULL,
  `action` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `operation_locks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `operation_key` varchar(120) NOT NULL,
  `operation` varchar(60) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `payload_hash` char(64) NOT NULL,
  `status` enum('processing','success','failed') NOT NULL DEFAULT 'processing',
  `response_json` mediumtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_operation_key` (`operation_key`),
  KEY `idx_operation_user_status` (`operation`,`user_id`,`status`),
  KEY `idx_operation_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(255) DEFAULT NULL,
  `value` longtext DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_vietnamese_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE `promotions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amount` int(11) NOT NULL DEFAULT 0,
  `discount` float NOT NULL DEFAULT 0,
  `create_date` datetime DEFAULT NULL,
  `update_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `purchased_hosting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `ip` text DEFAULT NULL,
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `domain_name` varchar(255) NOT NULL,
  `server_whm` text DEFAULT NULL,
  `info_package` text DEFAULT NULL,
  `price` int(11) NOT NULL DEFAULT 0,
  `month` int(11) NOT NULL DEFAULT 1,
  `total` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','suspended','expired') NOT NULL,
  `trash` int(11) NOT NULL DEFAULT 0,
  `extend` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `support_chat_visits` (
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `session_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `ticket_id` int(11) DEFAULT NULL,
  `ended` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `idx_support_visit_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tb_pusher` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pusher_app_id` varchar(255) NOT NULL,
  `pusher_cluster` varchar(255) NOT NULL,
  `pusher_key` varchar(255) NOT NULL,
  `pusher_secret` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE `tbl_cloudvps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `vps_id` int(11) NOT NULL,
  `os_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `cpu` int(11) NOT NULL DEFAULT 0,
  `ram` int(11) NOT NULL DEFAULT 0,
  `disk` int(11) NOT NULL DEFAULT 0,
  `provider` varchar(16) NOT NULL DEFAULT 'live',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cloudvps_provider_remote` (`provider`,`vps_id`),
  KEY `idx_cloudvps_provider_id` (`provider`,`vps_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_cloudvps_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `cpu` varchar(50) NOT NULL,
  `ram` varchar(50) NOT NULL,
  `disk` varchar(50) NOT NULL,
  `price_1_month` double NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `local_catalog` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_coupon_used` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coupon_id` int(11) NOT NULL DEFAULT 0,
  `user_id` int(11) NOT NULL DEFAULT 0,
  `trans_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `createdate` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_coupon_user` (`coupon_id`,`user_id`),
  KEY `idx_coupon_transaction` (`trans_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE `tbl_coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `used` int(11) NOT NULL DEFAULT 0,
  `discount` float NOT NULL DEFAULT 0,
  `createdate` datetime NOT NULL,
  `updatedate` datetime NOT NULL,
  `min` int(11) NOT NULL DEFAULT 1000,
  `max` int(11) NOT NULL DEFAULT 10000000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE `tbl_cronjobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `trans_id` varchar(100) NOT NULL,
  `server_id` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `cron_expression` varchar(50) NOT NULL,
  `method` varchar(10) DEFAULT 'GET',
  `headers` text DEFAULT NULL,
  `body` text DEFAULT NULL,
  `start_date` int(11) NOT NULL,
  `end_date` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `status` varchar(50) DEFAULT 'Active',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `description` text NOT NULL,
  `status` enum('paid','unpaid','cancelled') DEFAULT 'paid',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tbl_invoices_user_time` (`user_id`,`created_at`),
  CONSTRAINT `fk_tbl_invoices_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_ticket_replies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('open','answered','closed') DEFAULT 'open',
  `channel` varchar(32) NOT NULL DEFAULT 'console',
  `guest_token_hash` char(64) DEFAULT NULL,
  `guest_name` varchar(100) DEFAULT NULL,
  `guest_email` varchar(190) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_guest_chat` (`guest_token_hash`,`status`,`updated_at`),
  KEY `idx_tickets_user_channel` (`user_id`,`channel`,`status`,`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` text DEFAULT NULL,
  `password` text DEFAULT NULL,
  `name` text DEFAULT NULL,
  `email` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cccd` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `permanent_address` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `profile_visibility` enum('public','private') NOT NULL DEFAULT 'public',
  `level` text DEFAULT NULL,
  `ctv` int(11) DEFAULT 0,
  `token` text DEFAULT NULL,
  `ip` text DEFAULT NULL,
  `device` text DEFAULT NULL,
  `otp` text DEFAULT NULL,
  `password_reset_digest` char(64) DEFAULT NULL,
  `password_reset_requested_at` datetime DEFAULT NULL,
  `password_reset_expires_at` datetime DEFAULT NULL,
  `token_password` text CHARACTER SET utf8mb3 COLLATE utf8mb3_vietnamese_ci DEFAULT NULL,
  `money` int(11) NOT NULL DEFAULT 0,
  `total_money` int(11) NOT NULL DEFAULT 0,
  `chietkhau` int(11) NOT NULL DEFAULT 0,
  `banned` int(11) NOT NULL DEFAULT 0,
  `telegram_id` text DEFAULT NULL,
  `telegram_token` text DEFAULT NULL,
  `status_telegram` int(11) NOT NULL DEFAULT 0,
  `create_date` text DEFAULT NULL,
  `time_session` text DEFAULT NULL,
  `time_request` int(11) DEFAULT 0,
  `login_attempts` int(11) DEFAULT 0,
  `provider` text DEFAULT NULL,
  `provider_id` text DEFAULT NULL,
  `secretkey` text DEFAULT NULL,
  `status_2fa` int(11) DEFAULT 0,
  `ref_id` int(11) DEFAULT 0,
  `ref_click` int(11) DEFAULT 0,
  `ref_money` int(11) DEFAULT 0,
  `ref_total_money` int(11) DEFAULT 0,
  `ref_amount` int(11) DEFAULT 0,
  `ref_ck` int(11) DEFAULT 0,
  `wallet` int(11) DEFAULT 0,
  `noti_extend` int(11) DEFAULT 0,
  `last_activity_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_users_last_activity` (`last_activity_at`),
  KEY `idx_users_password_reset_digest` (`password_reset_digest`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `vps_checkout` (
  `operation_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `resource_id` int(11) NOT NULL DEFAULT 0,
  `operation` varchar(20) NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `status` enum('reserved','sending','review','paid','refunded') NOT NULL,
  `response_json` mediumtext DEFAULT NULL,
  `provider_receipt` mediumtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `request_json` mediumtext DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`operation_key`),
  UNIQUE KEY `uniq_vps_checkout_invoice` (`invoice_id`),
  KEY `idx_vps_checkout_review` (`status`,`updated_at`),
  KEY `idx_vps_checkout_resource` (`user_id`,`resource_id`,`status`),
  CONSTRAINT `fk_vps_checkout_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `tbl_invoices` (`id`),
  CONSTRAINT `fk_vps_checkout_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vps_checkout_resolutions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `operation_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `admin_id` int(11) NOT NULL,
  `decision` varchar(16) NOT NULL,
  `evidence` varchar(2000) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vps_resolution_order` (`operation_key`),
  KEY `idx_vps_resolution_admin` (`admin_id`,`created_at`),
  CONSTRAINT `fk_vps_resolution_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_vps_resolution_order` FOREIGN KEY (`operation_key`) REFERENCES `vps_checkout` (`operation_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vps_demo_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `os_id` int(11) NOT NULL,
  `cpu` int(11) NOT NULL DEFAULT 0,
  `ram` int(11) NOT NULL DEFAULT 0,
  `disk` int(11) NOT NULL DEFAULT 0,
  `state` varchar(16) NOT NULL DEFAULT 'running',
  `created_at` datetime NOT NULL,
  `operation_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vps_demo_operation` (`operation_key`),
  KEY `idx_vps_demo_user` (`user_id`),
  CONSTRAINT `fk_vps_demo_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vps_order_mail` (
  `operation_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `next_attempt_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`operation_key`),
  KEY `idx_vps_mail_pending` (`status`,`next_attempt_at`),
  CONSTRAINT `fk_vps_mail_checkout` FOREIGN KEY (`operation_key`) REFERENCES `vps_checkout` (`operation_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vps_order_queue` (
  `operation_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `provider` varchar(20) NOT NULL,
  `request_encrypted` mediumtext DEFAULT NULL,
  `status` enum('pending','dispatching','review','completed','refunded') NOT NULL DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`operation_key`),
  KEY `idx_vps_order_pending` (`status`,`created_at`),
  CONSTRAINT `fk_vps_order_checkout` FOREIGN KEY (`operation_key`) REFERENCES `vps_checkout` (`operation_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vynx_ai_bot_accounts` (
  `bot_key` varchar(32) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`bot_key`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_vynx_ai_bot_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vynx_ai_conversations` (
  `id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `owner_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `archived` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `owner_updated` (`owner_id`,`archived`,`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vynx_ai_finance_audit` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `request_id` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `actor_id` int(11) NOT NULL,
  `event` varchar(24) NOT NULL,
  `order_key` varchar(140) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `action` varchar(12) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `amount` int(11) NOT NULL DEFAULT 0,
  `budget_day` date DEFAULT NULL,
  `automatic` tinyint(4) NOT NULL DEFAULT 0,
  `policy_revision` bigint(20) DEFAULT NULL,
  `per_order_limit` int(11) DEFAULT NULL,
  `daily_limit` int(11) DEFAULT NULL,
  `read_enabled` tinyint(4) DEFAULT NULL,
  `auto_enabled` tinyint(4) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_event` (`request_id`,`event`),
  KEY `finance_day` (`automatic`,`event`,`budget_day`),
  KEY `finance_order` (`automatic`,`event`,`order_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_ai_finance_evidence` (
  `id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `source_type` varchar(24) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `source_key` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `order_key` varchar(140) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `action` varchar(12) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `issuer_id` int(11) DEFAULT NULL,
  `source_hash` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `signature` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `expires_at` bigint(20) NOT NULL,
  `consumed_by` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `last_attempt_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evidence_source` (`source_type`,`source_key`,`action`),
  UNIQUE KEY `evidence_consumption` (`consumed_by`),
  KEY `ai_evidence_user` (`user_id`),
  CONSTRAINT `ai_evidence_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_ai_finance_policy` (
  `id` tinyint(4) NOT NULL,
  `read_enabled` tinyint(4) NOT NULL DEFAULT 1,
  `auto_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `per_order_limit` int(11) NOT NULL DEFAULT 1000000,
  `daily_limit` int(11) NOT NULL DEFAULT 5000000,
  `revision` bigint(20) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_ai_finance_requests` (
  `id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `creator_id` int(11) NOT NULL,
  `nonce` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence_id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `balance_before` int(11) NOT NULL,
  `ledger_watermark` bigint(20) NOT NULL,
  `policy_revision` bigint(20) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `expires_at` bigint(20) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_retry` (`creator_id`,`nonce`),
  KEY `request_queue` (`status`,`created_at`),
  KEY `ai_request_evidence` (`evidence_id`),
  CONSTRAINT `ai_request_creator` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`),
  CONSTRAINT `ai_request_evidence` FOREIGN KEY (`evidence_id`) REFERENCES `vynx_ai_finance_evidence` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_ai_memory_jobs` (
  `conversation_id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `owner_id` int(11) NOT NULL,
  `action` varchar(12) NOT NULL,
  `revision` bigint(20) unsigned NOT NULL DEFAULT 1,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`conversation_id`),
  KEY `pending_owner` (`owner_id`,`status`,`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vynx_ai_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `speaker` varchar(12) NOT NULL,
  `content` mediumtext NOT NULL,
  `status` varchar(12) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `conversation_messages` (`conversation_id`,`id`),
  CONSTRAINT `vynx_ai_message_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `vynx_ai_conversations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `vynx_support_ai_jobs` (
  `source_reply_id` bigint(20) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `visit_hash` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `duty_revision` bigint(20) NOT NULL,
  `status` varchar(12) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`source_reply_id`),
  KEY `ticket_jobs` (`ticket_id`),
  KEY `job_rate` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_support_dispatch` (
  `id` tinyint(4) NOT NULL,
  `revision` bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_support_shift_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(12) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vynx_support_shifts` (
  `user_id` int(11) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 0,
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `whm_info` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` text DEFAULT NULL,
  `username` text DEFAULT NULL,
  `password` text DEFAULT NULL,
  `status` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

SET FOREIGN_KEY_CHECKS=1;
