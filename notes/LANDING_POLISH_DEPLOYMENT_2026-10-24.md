# Frontend Polish Deployment - 2026-10-24

## Result

DEPLOYED: https://vynxcloud.me/

- Runtime: 0b91064eb1dc195db05f441bf810909e7202a3d2.
- Feature commit: 8d45516dd427d79f82cfa735b1c02959117f3e83.
- Previous Git baseline: a5f02939cf59424150dd0fda73956fb808c8ff18.
- Both commits pushed normally to origin/main. Release checkout: C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release.
- Scope: Final CTA Pixel Magnet-style implementation, intro startup scheduling/compositor preparation, brand pink native text selection across all 8 document heads and admin editor iframe.
- Only 20 frontend files installed. No config, SQL, customer data, backend, AI runtime, payment, OAuth, provider, cron, database or service changes. Canonical worktree/index and unrelated sql-export preserved.

## Production Compatibility And Deployment

Initial preflight refused to overwrite admin/header.php. Read-only comparison identified the already-running /cpanel/search GET form with name=q and accessible search/close buttons. The release retains that block. Removing only the two new selection asset tags from the candidate reproduces the entire existing header byte-for-byte with SHA256 5628DF362C31BFA77527140327B80DE4775736F553DCD77FEDA2628388E44923. All other 15 existing files matched Git baseline; four new paths were absent.

Package validation on the VM passed all 20 paths/hashes and PHP 8.2.34 lint for 10 templates. This was validation of a temporary package, not a separate full staging environment.

The first installation hit a Windows PowerShell null-to-empty-string binding issue in File.Replace. Automatic rollback restored and verified existing files; newly added inert assets remained. An isolated local file probe validated explicit [NullString]::Value. Retry accepted existing new assets only when their hashes exactly matched this package and created a separate backup without deleting/overwriting the first backup.

Final result: DEPLOY_PASS files=20 protected=132. All installed hashes match manifest; protected config/index/backend/components/support-chat hashes unchanged. Assets were published before PHP references using same-volume atomic replacement. No restart required.

## Verification Actually Completed

- Focused JavaScript: 50 groups PASS. PHP landing 28/28, footer 15/15, lint 10 templates PASS. JS syntax and staged whitespace checks PASS; bounded candidate credential-pattern scan found no matches.
- Public HTTP: 10/10 assets exactly match committed hashes. Root, login, register, forgot-password, home and policies/terms return 200 and load text-selection.css.
- Browser production: Hero selection pink #e11d48 with white text in Dark/Light; login/register input selection computed pink. Fresh-tab intro settles to visible header/Hero and hidden intro. No broken images in final view and inspected console error logs empty.
- Pixel Magnet: 50 pixels, contract, hot RGB247/0/82; real pointer input produced active state and 2295 nontransparent canvas pixels. Canvas pointer-events:none. Final CTA opens /register; product link remains /home?tab=vps.
- Responsive: 1265, 375 and 320 CSS px have no horizontal overflow. Mobile menu and theme toggle work. Temporary viewport reset and original Dark theme restored.

No actual CAPTCHA login/logout, authenticated account/admin browser session, CKEditor runtime, OAuth flow, purchase, payment callback, provisioning, AI message or provider call was executed. Header/account contracts and editor hook are source/unit-tested; integration runtime compatibility is not claimed as end-to-end tested. No universal FPS guarantee or production load benchmark.

## Evidence And Rollback

Local artifacts:
C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/polish-0b91064e/

manifest.json, release.zip, preflight.ps1, stage.ps1, deploy.ps1 (failed initial attempt), deploy-retry1.ps1 (successful), public-http.json and production-*.png. Original drift inspection artifacts remain under polish-8d45516d/. Build and public verification helpers are in the parent directory.

Verified active rollback backup outside webroot:
C:/Sites/VynxCloud-secrets/landing-0b91064e-retry1

Backup ACL is restricted to SYSTEM/Administrators. It contains the manifest and all 16 replaced baseline files with verified hashes. The first-attempt landing-0b91064e backup is also preserved.

Rollback only when authorized: verify current installed hashes against manifest, restore exactly the 16 baseline files from retry1 backup, verify each restored SHA256 against baseline (admin uses observed live hash), then check the six public routes. Leave four newly introduced unused assets in place; no data deletion, database restore, secret rotation or server restart.
