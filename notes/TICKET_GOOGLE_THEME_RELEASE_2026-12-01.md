# Ticket, Google Login and UI Release

Release: `ticket-google-ui-20261201-ead0bc18`.

## Changes

- Admin replies commit ticket, message and notification together. Ticket email enters the existing customer-mail queue after commit; no internal HTTP/template fetch or SMTP in the reply request. Uncertain network results tell customers to check the conversation instead of claiming the message failed.
- Google uses HTTP redirects and session-scoped escaped notices. First-time verified Google users still create an account; an already linked identity signs into its existing account, retaining the ban and 2FA gates. An email collision does not silently merge accounts.
- Account Security now offers explicit Google linking, requiring the current password and an Authenticator code when enabled. Proof expires in five minutes, is bound to the authenticated user and current security fields, and is consumed once. Google email must match and cannot already belong to another account. Existing password, email, balance and 2FA are not replaced.
- Removed only the landing page's `console-preview` image section. The entrance animation finishes on the hero points instead of the removed section.
- Cpanel Settings > General > Interface Experience includes `default_theme` (`dark` / `light`). The existing validated options store saves the setting when the admin submits it. Existing visitor preferences override the site default; unset or invalid configuration falls back to dark. Deployment does not choose or save a new theme.

## Verification

- `tests/ticket-google-theme.php`: isolated local MySQL checks for rollback, queued delivery, ownership, linking proof, CSRF, current password, 2FA, expiry, account switching, bans, identity collision, security changes, rate limiting and unchanged balances.
- `tests/checkout-http.php --demo --ticket-google-only --browser`: 13/13 passed, including clean/fast ticket responses, duplicate-submit protection, three Google account cases, retained 2FA, settings save and browser checks at 320/390/1440px.
- The Google provider in HTTP tests is a fixture, not the real Google OAuth service. A real account-owner sign-in remains a manual acceptance check. No production account was created or linked for testing.
- Existing customer-mail, OAuth/email-security, Google-settings, settings, landing PHP and landing-entrance tests passed. Browser screenshots were inspected locally; the isolated test database and HTTP process were cleaned up by the runner.
- Production dry-run passed. All 17 installed runtime file hashes were verified against the release payload. Existing file baselines matched current production before replacement.
- Production `/`, `/login`, `/home` returned 200 without PHP failures. The removed landing section is absent. A deliberately invalid OAuth state returns 303 to `/login`, without exchanging a Google code.
- Production schema is compatible: no migration. The existing customer-mail scheduled worker was read-only checked: enabled, last result 0. Its credentials and schedule were not changed.
- Deployment wrote no database rows, did not restart services, and did not alter configuration, SePay, bank cron, payment service, stock helper or bootstrap hashes. The earlier 18 VPS + 6 Hosting out-of-stock states remain unchanged.

## Deployment and Recovery

The user approved updating this scoped release after tests, without commit or push. No Git commit or push was performed.

Private server release directory: `C:/Sites/VynxCloud-secrets/releases/ticket-google-ui-20261201-ead0bc18`.

- `manifest.json`: exact runtime paths and before/after hashes.
- `backup/`: original bytes of the 14 existing runtime files; three files were new.
- `metadata-before.json`, `metadata-after.json`: read-only schema/stock/default-theme evidence.
- `dry-run.json`, `verification.json`: successful release results.

Deployment has automatic file rollback on failed validation, refusing to overwrite concurrent external edits. For a later manual rollback, first compare every target with its installed manifest hash; restore only the backed-up existing files and remove only the three unchanged files created by this release. Restore the controller and helper versions together. Do not roll back the database or delete pending mail events. No rollback was executed after the successful deployment.

Runtime paths include the two ticket controllers/views affected, Google controller/helpers/notice, account security, customer mail renderer, settings validation/form, shared UI configuration, landing section/header, theme JS and entrance JS. Tests/fixtures and this note remain local; they are not deployed.
