ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `address` varchar(255) DEFAULT NULL AFTER `cccd`,
  ADD COLUMN IF NOT EXISTS `permanent_address` varchar(255) DEFAULT NULL AFTER `address`,
  ADD COLUMN IF NOT EXISTS `profile_visibility` enum('public','private') NOT NULL DEFAULT 'public' AFTER `avatar`;
