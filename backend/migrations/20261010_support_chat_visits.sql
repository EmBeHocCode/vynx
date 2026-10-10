-- Additive migration: no existing conversation or customer data is changed.
-- A visit has no message/name/email content; ended visits prevent late sends.
CREATE TABLE IF NOT EXISTS `support_chat_visits` (
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `session_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int(11) NULL,
  `guest_token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `ticket_id` int(11) NULL,
  `ended` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `idx_support_visit_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
