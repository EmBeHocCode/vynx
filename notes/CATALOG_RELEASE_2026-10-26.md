# Scoped VPS Catalog Release - 2026-10-26

## Scope

This release is a deliberately isolated subset of the P1 remediation work, based on origin/main f73f5ecac0aee0daa11f5ee7edff70044fc060be.

- F01: addon form accepts only the three named prices, checks existing role permissions and CSRF, validates nonnegative bounded integers, and saves atomically.
- F02: visibility updates tbl_cloudvps_packages, never purchased VPS in tbl_cloudvps. Client sends CSRF, prevents duplicate pending changes, and restores the select on rejection/network failure.
- Four runtime paths: backend/services/admin_vps_catalog.php, backend/controllers/admin/update.php, frontend/pages/admin/vps/addon.php, frontend/pages/admin/vps/plan.php.
- No wallet, Hosting/Cronjob workflow, auth, CAPTCHA, global CSRF, credentials, bootstrap, router, config, migration, provider or bot changes are included.

## Verification Before Release

- PHP scoped service: 25 checks; AJAX: 3 tests; disposable real MySQL fixture: 6 checks including partial-write rollback and purchased-service isolation.
- Existing RBAC: 9 checks. Existing feedback regression suite passes. PHP lint and diff whitespace checks required before commit.
- Production read-only preflight: PHP 8.2.34; options and tbl_cloudvps_packages use InnoDB; no duplicate addon keys.
- All three replacement files and existing permission/feedback/header/functions dependencies match Git baseline byte-for-byte. Production db.php differs only in line endings; normalized source is identical. Preserve it unchanged.
- No production configuration/price/status was mutated by these tests. Fixtures create/drop only a random vynx_test_catalog_<16 hex> local test database and never load application config.

## Release Procedure

Commit and push the isolated branch; publish only the four runtime files after strict baseline/dependency checks, lint on the VM, and verified backup outside webroot. Install the new helper before callers. Recheck installed hashes, protected source hashes, and safe HTTP routes; automatically restore replaced files if deployment checks fail. Do not reset or pull the server checkout.

Deployed runtime commit 4313036256c311a0fde308bb1b2b68e5c7c5c723, pushed fast-forward to origin/main. Azure VM package lint6 and staged fixture25 passed; all four installed hashes verified, 203 protected files unchanged. Backup: C:/Sites/VynxCloud-secrets/catalog-43130362 (SYSTEM/Administrators only). A disposable local rehearsal verified both successful installation and automatic restoration of all three replaced files on injected HTTP failure. Public root/login/catalog and both anonymous admin routes returned200 without detected runtime errors after deployment. Anonymous admin routes redirect to public content; this is not authenticated form acceptance evidence.

Rollback only when authorized: verify installed hashes against backup manifest, restore the three baseline files using atomic replacement, verify baseline hashes and protected source; the new unused helper can remain. No DB restore or reset/pull of the live checkout.

Actual authenticated administrative saves in production are not automated: they would change live service pricing/visibility. No end-to-end provider, payment or performance claim is made.

## Still Held

Hosting reinstall/upgrade guard work remains in the P1 workspace, together with wallet/settlement, retry/reconciliation, migration-dependent security changes and the separate route batch. This release does not mark those items complete or deployed.
