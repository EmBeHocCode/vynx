ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `phone` varchar(20) DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `cccd` varchar(20) DEFAULT NULL AFTER `phone`;
