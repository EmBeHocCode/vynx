# Database Migration Progress

> Ghi chú ngày 10/10/2026: đây là báo cáo lịch sử của phiên phụ. Main đã thử migration trên bản sao database rồi triển khai lên VPS ngày 07/10, đối chiếu dữ liệu cũ; xem `notes/VPS_CHECKOUT_ROLLOUT.md` và `notes/PROGRESS_LOG.md`. Không tự khôi phục bản sao lưu cũ đè lên database đang có hoạt động mới. Đợt commit hiện tại không chạy lại migration hay nhập schema trên server.

## 2026-10-07 - Financial invoices hardening

- Target repo: `C:\xampp\htdocs\vynx_v1.1.0`.
- Scope owned by this session: `invoices`, `tbl_invoices`, migration/preflight/test docs only.
- Source review:
  - `invoices` is used for bank/SePay top-up history.
  - Current bank cron uses `transactions[].transactionID` as `invoices.trans_id`.
  - Current SePay webhook uses `referenceCode`, fallback `id`, then stores `SEPAY-...` in `invoices.trans_id`.
  - Current callback duplicate check is global by `invoices.trans_id`.
  - `tbl_invoices` is used by VPS buy/renew/upgrade flows after wallet balance payment.
- Contract for main callback integration:
  - Keep using `invoices.trans_id` as the idempotency identity for bank/SePay top-ups.
  - New unique index: `uq_invoices_trans_id`.
  - Query contract: `SELECT id FROM invoices WHERE trans_id = ? LIMIT 1`.
  - Insert contract: always provide `user_id`, `trans_id`, `amount`, and unix-second `create_time`.
  - `trans_id` remains string data to preserve leading zeroes.
  - `tbl_invoices.status` keeps the current `unpaid`/`paid`/`cancelled` enum. Main owns the VPS checkout state machine and should write `paid` only after successful fulfillment.
  - `tbl_invoices.amount` remains `DECIMAL(15,0)` to match the current wallet/VPS invoice contract.
- Rollout notes:
  - Run `scripts/financial-migration-preflight.php` first and save counts/sums.
  - Back up database before DDL because MariaDB DDL is not safely rollbackable like DML.
  - Apply `backend/migrations/20261007_financial_invoices_hardening.sql`.
  - Re-run preflight and compare `COUNT/SUM` values.
- Rollback notes:
  - Backup restore is only an explicitly reviewed disaster-recovery operation on an isolated target or after reconciling all newer user activity; never automatically overwrite a live database with a pre-migration dump.
  - Manual reverse DDL is possible but should be avoided on production history tables unless backup restore is unavailable.
- Verification:
  - `php -l scripts/financial-migration-preflight.php` passed.
  - `php -l tests/financial-migration.php` passed.
  - `tests/financial-migration.php` passed against random disposable database `vynx_financial_migration_test_codex_cd85a5a1`.
  - Disposable test now creates a random-suffix DB and only drops the DB created by the current run.
  - Disposable test verifies rerun safety, leading-zero `trans_id` preservation, FK/index creation, FK delete protection, count/sum preservation, and fail-closed behavior before DDL.
  - Fail-closed cases covered: nonnumeric/orphan user IDs, bad/negative/precision/out-of-range amounts, bad timestamps, raw long `trans_id` with trailing space, duplicate `trans_id` under target collation, `tbl_invoices` orphan/negative amount, and schema mismatch for signed INT keys.

## 2026-10-07 - Main review fixes

- `invoices.trans_id` preflight now checks raw `CHAR_LENGTH(trans_id)`, not trimmed length.
- Duplicate `trans_id` preflight groups under the target `utf8mb4_vietnamese_ci` collation before DDL.
- Migration verifies `users.id` is signed `INT` primary key on InnoDB before any invoice DDL.
- Migration verifies `tbl_invoices.user_id` is signed `INT NOT NULL` before FK/index work.
- Engine/collation ALTER statements now run only when metadata differs.

## 2026-10-07 - Schema sync for main checkout migration

- Added `vps_checkout` to `database/schema.sql` for fresh installs.
- The table definition mirrors `backend/migrations/20261007_vps_checkout.sql`.
- `provider_receipt` stays as `MEDIUMTEXT`; no password-specific column is added.
- FK constraints use `RESTRICT` for both `users` and `tbl_invoices`.
- Placement is after `users` and `tbl_invoices` primary keys are established in the schema file.
