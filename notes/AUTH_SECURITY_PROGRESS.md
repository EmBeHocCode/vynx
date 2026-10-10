# AUTH security progress — 2026-10-07

> Ghi chú ngày 10/10/2026: nội dung dưới đây là báo cáo lịch sử của phiên phụ trước khi tích hợp. Main đã triển khai auth và migration lên VPS ngày 07/10, giữ dữ liệu người dùng; xem `notes/VPS_CHECKOUT_ROLLOUT.md` và `notes/PROGRESS_LOG.md` để biết tình trạng hiện tại. Không chạy lại migration chỉ vì các dòng lịch sử bên dưới ghi chưa triển khai. Đợt commit ngày 10/10 không nhập schema hoặc sửa database production.

## Scope completed

- Added `backend/services/auth_security.php` for modern password hashing, legacy SHA-1 verification/rehash, trusted-proxy HTTPS detection, hardened cookies, remember-token digests, session rotation and revocable device sessions.
- Updated password login, registration, Google OAuth, 2FA completion, password reset/change and logout flows.
- Added real device-session listing/revocation to the customer security page.
- Hardened concurrent auth operations: legacy rehash and authenticated password changes use compare-and-swap; password-reset tokens are consumed once under a row lock; reset/change plus session revocation run in one transaction; remember redemption uses an atomic single-use claim; failed inserts cannot reuse a stale insert ID or issue a cookie.
- Added additive migration `backend/migrations/20261007_auth_security_sessions.sql`; it has **not** been applied to the local or production database.

## Compatibility

- Existing 40-character SHA-1 hashes are verified using the historical `Anti_xss()` transformation only. A successful password login immediately replaces the row with Argon2id (bcrypt fallback).
- New and changed passwords hash the exact raw password and are never passed through `Anti_xss()`.
- Existing raw remember cookies have a one-time compatibility lookup limited to legacy rows with no selector/digest, then rotate to selector + digest storage. A modern database digest cannot be replayed as a legacy cookie.
- Existing reset links using the old 32-character `otp` value remain valid for their original one-hour window; new links store only a SHA-256 digest with an independent expiry.
- PHP sessions created before tracked device sessions were introduced must sign in again after rollout; they are not silently enrolled because they cannot be reliably revoked.

## Deployment dependency and rollback

1. Back up the database.
2. Apply `20261007_auth_security_sessions.sql`.
3. Deploy the auth code as one release, then test password, 2FA, Google, remember-me, reset and logout flows.
4. Do not deploy the code before the migration: bootstrap expects the new auth columns/tables.
5. After any account is rehashed or created, rolling back to the old SHA-1-only login code will lock that account out. A rollback must retain the modern verification service or provide a password-reset path.

## Verification

- `php tests/auth-security.php`: 35/35 PASS, including legacy compatibility, password/reset concurrency, transactional rollback, remember-token claim/digest replay, failed inserts, revoked/expired tokens, proxy/cookie policy and reset digest coverage.
- `php tests/auth-migration.php`: 4/4 PASS against a random disposable MariaDB using independent test connection settings; the created database was removed afterward and the application database was not loaded.
- `php tests/admin-user-security.php`: 12/12 PASS; admin create/change password uses the same modern hash helper, CSRF validation and transactional authentication revocation.
- PHP lint for all changed/new PHP files and `git diff --check` passed after integration.

## Outside owned files / integration contract

- The admin user pages were integrated by the main session and no longer create SHA-1 passwords.
- Apply the reviewed migration deliberately to staging/production only after backup; local disposable execution does not validate production data or permissions.
- No production deployment or SSH action was performed. Production security is not verified by these local unit tests.
