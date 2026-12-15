# Google auth entry and referral attribution

## Contract

- Registration and public Google sign-in require explicit terms/privacy consent,
  session CSRF, and server-verified reCAPTCHA. A disabled legacy optional-password-
  login CAPTCHA setting does not bypass these two entry paths.
- Public Google sign-in starts by POST to `/login/google`, action `login`.
  Direct GET initiation redirects back with an explanation. The GET OAuth callback
  remains valid only with its one-use state and a server-held entry proof.
- The entry proof expires after 10 minutes, binds active policy IDs/hashes and the
  validated referrer captured before leaving the website, and stores no CAPTCHA
  token. A new Google account and its consent rows are saved transactionally.
- New registration through `/reffer/{id}` can retain a valid active referrer.
  A returning account is never reassigned by opening another referral link.
  Existing Google linking still requires its separate password/2FA/CSRF proof.
- Existing banned-account, duplicate-email/manual-link and account 2FA checks remain.

## Commission boundary

This release changes attribution/auth entry, not the financial policy. Existing
Commerce code awards referral commission on eligible wallet TOPUP settlement,
not login and not direct-QR order settlement. Same-IP, disabled referral, banned/
bot/self referrer and zero commission rules remain unchanged. It does not backfill
old accounts, replay payments, credit balances or change webhook/worker settings.

The original reported account/payment has not been identified in this task.
These tests do not establish which eligibility condition affected that transaction.

## Verification

- `php -n tests/auth-entry.php`: pure validation, proof replay/expiry, policy change,
  callback-bound referral, and CAPTCHA failure/configuration tests.
- `VYNX_PHP=<php> node tests/auth-entry-controllers.cjs`: actual controllers in a
  new temp mirror with synthetic bootstrap/SDK/DB; no application config/network.
- `VYNX_PHP=<php> VYNX_TEST_PLAYWRIGHT=<module> node tests/auth-entry-ui.cjs`:
  source-template UI and actual new JS, mocked CAPTCHA and form submission.
- `VYNX_AUTH_ENTRY_SQL=1 php tests/auth-entry-sql.php`: opt-in NEW random local
  synthetic database, actual DB wrapper/legal helper, referral persistence and
  consent rollback. Uses local root with empty password; never app credentials;
  retains its synthetic database for inspection. Not a production test.
- Existing `php -n tests/google-login-settings.php` protects credential settings.

Actual Google login and real-bank commission E2E require a human-controlled flow;
the automated tests do not claim these were performed.

Deployment uses a fresh captured baseline and exact seven-path allowlist. No SQL
migration, service restart or global auth/provider/Cloudflare setting change is
part of this release. Preserve exact backups and source ACLs for guarded rollback.

## Protocol references

- [Google reCAPTCHA server verification](https://developers.google.com/recaptcha/docs/verify):
  verify by POST before redirect; response tokens are one-use and short-lived.
- [Google OpenID Connect](https://developers.google.com/identity/openid-connect/openid-connect):
  retain OAuth state/session validation and existing provider identity checks.
