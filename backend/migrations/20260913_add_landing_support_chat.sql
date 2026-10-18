-- Allow the landing support widget to use the existing Ticket conversation.
-- Authenticated messages remain normal tickets. Guest access is authorized by
-- a SHA-256 token stored only in the visitor browser; the raw token is not saved.

ALTER TABLE `tbl_tickets`
  MODIFY `user_id` int(11) NULL,
  ADD COLUMN IF NOT EXISTS `channel` varchar(32) NOT NULL DEFAULT 'console' AFTER `status`,
  ADD COLUMN IF NOT EXISTS `guest_token_hash` char(64) NULL AFTER `channel`,
  ADD COLUMN IF NOT EXISTS `guest_name` varchar(100) NULL AFTER `guest_token_hash`,
  ADD COLUMN IF NOT EXISTS `guest_email` varchar(190) NULL AFTER `guest_name`;

ALTER TABLE `tbl_ticket_replies`
  MODIFY `user_id` int(11) NULL;

CREATE INDEX IF NOT EXISTS `idx_tickets_guest_chat`
  ON `tbl_tickets` (`guest_token_hash`, `status`, `updated_at`);

CREATE INDEX IF NOT EXISTS `idx_tickets_user_channel`
  ON `tbl_tickets` (`user_id`, `channel`, `status`, `updated_at`);
