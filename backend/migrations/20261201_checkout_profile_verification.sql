-- No backfill: an address or provider flag alone is not proof of mailbox ownership.
ALTER TABLE users
 ADD COLUMN IF NOT EXISTS email_verified_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
 ADD COLUMN IF NOT EXISTS email_verified_at DATETIME DEFAULT NULL;
