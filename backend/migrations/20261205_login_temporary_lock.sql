-- MariaDB only. Operator must verify the target schema, InnoDB and absent columns.
-- Session-scoped metadata lock budget; no COPY/rebuild fallback or automatic retry.
SET SESSION lock_wait_timeout = 2;
ALTER TABLE `users`
    ADD COLUMN `login_failure_window_started_at` DATETIME NULL DEFAULT NULL,
    ADD COLUMN `login_locked_until` DATETIME NULL DEFAULT NULL,
    ALGORITHM=INSTANT,
    LOCK=NONE;
