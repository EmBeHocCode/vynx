# Interactive Landing Deployment - 2026-10-24

## Result

DEPLOYED: https://vynxcloud.me/

- Runtime commit: `16f8f8351efecc773da909e31684cd5f68cc9d43`.
- Baseline: `158a0c46f2ff5789729bbe72987a4db12edf4620` (previous runtime frontend from b2917d25).
- Pushed by normal fast-forward to origin/main. No force push, rebase or history rewrite.
- Release checkout: C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release.
- Canonical local checkout and its existing modifications / sql-export were not reset, cleaned or committed.
- 42 Git files: landing frontend, pinned frontend libraries/licenses, algorithm-only fixtures, tests and QA notes. Only 25 frontend files copied to server; notes/tests/fixtures not deployed.

## Scope

Hero WebGL2 LetterGlitch and ShinyText; charcoal body particles; floating service/benefit/pricing/process cards and MagicBento; responsive premium footer and Zalo keyboard focus. Previous Hero spotlight removed. Previous hover light column/sheens removed, including FAQ.

No changes to database, config, authentication/CAPTCHA, AI runtime, payment callbacks, Google OAuth, provider APIs, scheduled jobs or server services. No real purchase, provisioning, chat submission or customer notification triggered.

## Verification Actually Completed

| Check | Evidence |
| --- | --- |
| Local focused tests | MagicBento6, LetterGlitch7, content-motion5, atmosphere4, particles6, footer6, sounds5 groups PASS |
| Synthetic PHP | landing-v2 28/28 and footer 15/15 PASS |
| Syntax and candidate scan | PHP/JS syntax PASS; bounded staged credential-pattern scan: no matches; no config/SQL/customer files in candidate |
| Whitespace | Full staged check reports upstream vendor whitespace and trailing blank lines in three test/QA files; no runtime syntax failures. Vendored bytes retained for provenance |
| Production baseline | PREFLIGHT_PASS files=25; all six replacement files match baseline; 19 new paths absent; PHP 8.2.34 |
| Temporary server package | STAGING_PASS files=25; ZIP SHA256, file hashes and 6 PHP lint checks PASS. This is package validation, not a separate full staging environment |
| Installation | DEPLOY_PASS files=25 protected=132; all installed hashes match manifest; protected config/index/backend/components/support-chat hashes unchanged |
| Server HTTP | Root/login return 200 and new landing script markers present |
| Public HTTP | 19/19 public asset hashes match committed bytes; root/login 200; artifact public-http.json |
| Browser production | Hero renders, 14 enhanced cards, dark/light palette switch, active hover, old column display:none, native mobile menu opens/closes, no broken images, no horizontal overflow at 1280/390/320 CSS px; checked error log empty |
| Existing catalog | VPS Basic/Standard/Plus IDs 900001/900002/900003 and prices 39.000/78.000/156.000 remain displayed |

The browser session was a public guest session. Actual CAPTCHA login/logout, post-login account UI, OAuth, payment, AI and provider E2E were not executed. No FPS/load/performance benchmark claimed.

## Artifacts

Local directory:
C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/interactive-16f8f835/

- manifest.json and release.zip: 25-path exact runtime allowlist, baseline/new hashes, Git-derived LF bytes.
- preflight.ps1, stage.ps1, deploy.ps1: bounded release scripts, no secrets embedded.
- public-http.json: public asset status/hash results.
- production-hero.jpg, production-cards-dark.jpg, production-cards-light.jpg: actual production screenshots.
- production-footer-dark.jpg, production-footer-light.jpg, production-footer-mobile.jpg: actual production screenshots.

## Backup And Rollback

Verified backup outside webroot:
C:/Sites/VynxCloud-secrets/landing-16f8f835

ACL restricted to SYSTEM/Administrators. Includes manifest.json and the six replaced baseline files, each verified before install. New assets have baseline=null and no prior version.

Rollback only when operationally authorized: verify manifest and currently installed hashes; restore exactly the six baseline files from this backup to C:/Sites/VynxCloud; verify restored SHA256 equals baseline; check root/login HTTP and protected files. New unused assets can remain; do not delete data or restore any database. The deploy script automatically restores and verifies replaced files if its installation/hash/protected-source/HTTP checks fail. It did not need rollback on this release.

No restart, configuration change, migration or secret rotation required.
