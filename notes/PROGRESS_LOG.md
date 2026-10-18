# Progress Log

## 2026-10-03: Console Service Navigation Routes

- Fixed Cloud VPS menu navigation from /?tab=vps (landing page, not the catalog) to /home?tab=vps. Missing/invalid VPS package selection, the VPS breadcrumb and back link now return to that same catalog; existing valid-package order behavior is unchanged.
- Updated active menu matching to handle local base paths, extra query parameters and VPS order URLs without highlighting both Home and Cloud VPS. Hosting and Cronjob retain their current routes; Console breadcrumbs return to /home.
- Audited static links in shared Console/Account menus against Windows/Apache routing. Removed unsupported VPS Platinum history and replaced the missing news URL with /forum in the alternate sidebar. No CSS, typography, service pricing, purchase actions or configuration changed.
- PHP syntax, route/link assertions and navigation JavaScript tests pass locally and on VPS. After deployment, /hosting, /home?tab=vps and /cronjob return HTTP 200 without PHP warnings and with the corrected menu URL; /vps now returns the catalog redirect. Remote source matched HEAD before deploying and was backed up outside the webroot at C:/Sites/VynxCloud-secrets/routes-before-20261003.zip. Production config checksum unchanged. No database writes or commit/push performed. Browser preview remains unavailable; checks here cover routing, response markup and navigation logic, not visual rendering or purchases.

## 2026-10-03: Console Pagination and Recharge History

- Replaced obsolete Element UI pagination with one semantic, accessible client component using the existing theme tokens and Remix chevrons. All eleven Console page templates now use pagination_client, including Cronjob, forum and bank/card histories. Kept admin pagination separate.
- Fixed balance pagination's incorrect route, preserved filters/page size, bounded visible links, added disabled edge states and guarded invalid Console page/limit inputs. No theme tokens, fonts or payment logic changed.
- Added /customer/deposit and /customer/card in Apache and Windows routing with authenticated, read-only Account history pages. Shared prepared queries scope every result/count to the logged-in customer, distinguish bank Unix seconds from card SQL DATETIME, handle full-day/range filters, clamp pages and safely escape displayed fields.
- Fixed billing history filter names, the broken bank reset URL, missing history pagination and table overflow clipping. Card top-ups remain paused; existing records and provider callbacks remain untouched.
- Local PHP lint and all ten regression suites pass, including new pagination/history tests with read-only fixtures. Remote source compared before deployment and backed up outside the webroot at C:/Sites/VynxCloud-secrets/history-before-20261003.zip. Deployed the scoped files; remote PHP lint and the new regression suites pass; production config checksum unchanged. No database writes or commit/push performed.
- Authenticated live desktop preview verified bank history's three transactions, Vietnam timestamps, single-day filtering and no document overflow at 1920px. Activity pagination renders one horizontal row with active/disabled states and 36px controls; the next-page click navigated to page=2. Browser preview disconnected during follow-up checks, so the final-page/back interaction, live card-history rendering and mobile visual checks remain unverified.

## 2026-10-03: Account Activity Time Rendering

- Fixed /customer/log passing logs.create_date (a nullable SQL DATETIME string) into date(), which requires an integer timestamp on PHP 8 and caused a fatal error inside the history table.
- Render the stored date/time as escaped text without timezone conversion or data writes; missing/empty values display "Chưa ghi nhận". Layout, navigation and unrelated time fields are unchanged.
- Matched the remote source before updating and backed up the page outside the webroot. Local/VPS PHP lint passes. Reloaded the authenticated live page: all ten activity rows and their stored timestamps render, no fatal error/stack trace remains, and document width fits the desktop viewport. This fix has not been committed/pushed yet.

## 2026-10-03: GitHub Source Sync

- Prepared the complete outstanding source update: Azure Windows routing/startup scripts, SePay verification and payment handling, deposit polling/QR timing, paused card top-ups, shared feedback sounds and regression tests.
- All changed/new PHP files pass syntax checks; changed JavaScript passes node --check. Eight PHP/JavaScript regression suites pass without real payments or database writes.
- Kept local/production credentials and the private database/tvpslitecom_123.sql data dump out of the source commit. Existing uncommitted source changes are included rather than discarded.

## 2026-10-03: Shared Feedback Sounds

- Loaded the shared sound engine early in Console, admin, landing and all standalone auth layouts, including server-rendered native alerts emitted before the footer.
- Added automatic sound cues for typed SweetAlert2 popups/mixins, FuiToast, Simple Notify and visible Bootstrap toasts. Loading notices are silent; DOM state deduplication and a shared cooldown prevent repeated/stacked cues. Future inline notices can use data-vynx-feedback or the vynx:feedback event.
- Reused existing notification/texting audio assets; preserved chat/ticket/forum APIs. Notification IDs now use a single deduplication path and are not marked played when autoplay is blocked.
- Added a small sound toggle matching existing toolbar controls. Mute preference persists and syncs across tabs, includes chat/send sounds, and survives unavailable storage in memory.
- Playback waits for a trusted user interaction, retries browser autoplay rejection only on later interaction, and drops stale queued cues. No financial or authentication business logic changed.
- Client base-path configuration now loads before the sound engine, so early audio preloading works for local subfolder deployments too. Explicit homepage announcements cue only when their Bootstrap modal becomes visible; hidden/reopened notices reset their sound state.
- Targeted Azure deployment backed up affected files outside the webroot and preserved configuration. PHP lint, sound/feedback unit tests and deposit/card-pause regressions pass on the VPS. Live sound assets return HTTP 200; Console popup and mute controls were verified, with no console errors or horizontal overflow at 1920px/390px. Local auth controls and subfolder scripts were previewed at desktop/mobile widths without errors. No real payments or account changes were performed.
- Landing mobile menu and admin sound controls were also verified. Admin still reports an existing jQuery.mask plugin error from Dashmix helper initialization; this unrelated issue was left untouched. Temporary browser viewport overrides were reset and sound preference left enabled.

## 2026-10-03: Pause Card Top-Ups And Simplify QR

- Removed QR start/end timestamp rows and the explanatory paragraph; kept the display countdown and success recording time.
- Shared navigation and the deposit action now say "Nạp thẻ cào - Tạm đóng". Clicking shows a notice without navigating away.
- Direct /card access shows the paused notice and retains the customer's card history, but no submission form.
- Backend rejects new POST /model/card requests before validation, database writes or provider calls. Existing pending-card callback processing is unchanged.
- Central pause switch is in backend/services/card_topup.php. No credential or wallet changes.
- Deployed to Azure after matching affected server hashes and taking an off-webroot backup. PHP lint, pause UI/API source checks and existing deposit interaction regressions pass locally/on VPS. Live empty POST /model/card returns 503 with card_topup_paused before processing. Desktop menu click and mobile action show the notice without navigating; direct /card has no submission form but retains history. QR countdown still works, removed timestamp elements are absent, and 390px previews have no horizontal overflow or console errors.

## 2026-10-03: QR Timing And Amount Prefill

- Replaced the legacy VietQR URL with the official quick-link format, with amount, memo and beneficiary name in the query. The amount is no longer fixed at zero in the path.
- Added QR loading/error feedback and a 15-minute display countdown starting only after the image loads. Display timestamps use the server clock and Vietnam timezone; elapsed timing uses a monotonic clock.
- Hides the displayed QR at the deadline without cancelling or rejecting transfers already sent. Payment polling continues and can acknowledge late credits.
- Shows the committed invoice timestamp in the success panel and seconds in deposit history. This is the credit recording time, not a claimed bank initiation time.
- No changes to wallet writes, webhook authentication, or secrets.
- Verified the actual VietQR PNG by decoding its payload: exact amount 10,000 VND, account and memo are present. PHP QR/status tests and JavaScript countdown/loading/error/late-payment tests pass locally and on the VPS; local HMAC regression tests pass.
- Deployed after matching the previous server source hashes and saving an off-webroot backup. Live desktop and 390px mobile previews show a loaded QR, decreasing countdown and Vietnam timestamps without horizontal overflow or browser console errors. No transfer or webhook replay was initiated for this verification.

## 2026-10-03 (Asia/Saigon)

- Added authenticated, read-only deposit status polling for committed bank invoices.
- Bank QR now changes to a success state, updates wallet balances and history, and shows a confirmation popup.
- SePay creates a persistent billing notification after a newly credited invoice; duplicate webhook deliveries do not create another notification.
- No bank credentials, database balances, or webhook authentication rules were changed by this UI fix.
- Deployed to the Azure VPS after matching the affected source files and creating an off-webroot backup. PHP security/status tests and JavaScript interaction tests pass. Verified live authenticated polling (200), anonymous access rejection (401), and responsive QR layout without horizontal overflow at 390px. Real success transition is covered with a simulated response; no new financial transaction was created for testing.
- A customer-initiated real payment arrived during verification: invoice #3 (10,000 VND), wallet 30,000 VND, billing notification #18. The live browser showed the success popup on mobile and removed the QR; database values confirmed the actual payment and notification. The agent did not initiate or replay this transaction.
## 2026-10-03 20:16 (Asia/Saigon): Nonblocking Admin Feedback

- Native alerts were emitted before complete markup; legacy POST handlers exited with partial pages and invalid `history.back().location.reload()` navigation. Replaced 45 server alert exits across Admin with session flash + 303 POST/Redirect/GET. No database/provider mutation code was changed.
- General/bank/card settings retain failed submitted input and queue a floating error after full render. Successful settings saves keep the selected tab and return to a clean GET, preventing refresh from replaying writes. Shared `showMessage` and remaining inline native alerts now use the same floating feedback renderer.
- Added shared SweetAlert toast rendering with safe text, close control, five-second success/info dismissal and persistent errors. CDN failure falls back to an accessible DOM notice marked for the existing global sound observer; no duplicate direct sound call or native alert fallback.
- Local PHP/JS checks pass for every affected PHP file, safe redirects/subfolder URLs, one-time session messages, inert JSON, retained failed input, no blocking alerts in Admin pages, toast/fallback interaction and sound regressions. A private localhost HTTP fixture confirmed empty 303 POST responses, full GET success feedback and no repeat write/notice after refresh. No real money/account/provider action was submitted for verification.
- Deployed 29 targeted feedback files with checksum guards and an off-webroot backup; server settings/configuration files were not copied. Remote PHP lint and settings/content/forum/feedback regressions passed. Preserved concurrent hidden `settings_action=save` form changes.
- Live saving exposed a separate missing-option SQL error: the generic insert helper generated unquoted reserved column `key`. A read-only prepare probe confirmed MariaDB error 1064 and a missing empty affiliate template option. Settings now use a prepared INSERT with quoted option identifiers; a regression covers missing empty values. No shared database helper or payment logic was changed. Error logs record only exception class/code/source location, not submitted values.
- Verified real unchanged Telegram-template saves on production: success toast over the complete Admin page, selected tab and exact textarea values preserved, no native dialog and no JavaScript errors. A following GET contains no flash payload or repeated toast. Saving adds the previously missing empty option; no test notification, financial transaction, account edit, or provider action was sent. Scoped toast styles suppress the inherited modal backdrop; live computed styles confirm transparent background, no blur and pointer pass-through outside the toast. Success screenshot is kept privately outside the repository. Mobile visual verification has not been performed.

## 2026-10-03 19:34 (Asia/Saigon): Admin Settings Fidelity And Wiring

- Supersedes the announcement cleanup below: published admin content is rendered unchanged. Empty paragraphs, list items, authored colors, fonts and whitespace are not removed or rewritten. CKEditor and published content share a scoped baseline; the dialog shell still scrolls within the viewport.
- Prepared, group-scoped settings saves now require admin/CSRF, validate values, create missing options, accept unchanged values, roll back failed writes, retain failed input and keep the selected tab. Textarea/input escaping preserves quotes and literal entities on reload.
- Connected home/bank/card notices, landing SEO and contact links, configured timezone, SMTP host/encryption/port/status, and Analytics status/ID on public layouts/auth pages. Existing reCAPTCHA/cursor/Telegram switches remain in use. Affiliate Telegram templates now run after transfer to the main wallet; there is no bank withdrawal workflow or invented bank data.
- Saving admin privacy HTML publishes a new immutable legal version, preserving earlier documents and consent records. No policy or integration values have been changed during this work.
- Bank QR form reads the configured enabled state and amount limits; already-sent transfers and webhook crediting are not blocked. Card top-ups remain paused by the earlier explicit pause switch; provider callback status is a separate setting.
- User chose existing forum posts for the Admin "Bai viet" menu. Added list/search/status filtering, pagination, creation through the existing forum API and admin editing/category/pin/hide/restore on the same forum tables. Hidden posts cannot be restored by their author through the public status action. No destructive delete was added.
- Admin footer initializes only loaded plugins, avoiding the existing missing jQuery.mask helper failure. Editor config cache version changes with the saved config file.
- Local settings, SMTP mock, HTML preservation, forum administration and menu route tests pass, as do existing payment, card-pause, pagination, history, navigation and sound regressions. Real SMTP/Telegram/CAPTCHA delivery and provider lifecycle operations have not been exercised. No real transaction or credentials were changed.
- 19:53 Asia/Saigon: deployed targeted source after an off-webroot backup and exact source-hash checks; `config.php` hash unchanged. All 35 deployed PHP files linted; settings/SMTP mocks/content preservation/forum, deposit status/QR/pagination/history tests passed on VPS. SePay security test passed locally (test file is not installed on VPS).
- Live Admin settings editors load the shared content stylesheet with cache versioning and no JavaScript errors. Existing forum rows and edit form load correctly. Console content keeps saved blank paragraphs/list items; editor and published typography both use 13px and 20.8px line height. No settings, forum post, policy consent, or payment was submitted by the agent. Console visual interaction waits for the user's policy confirmation; mobile viewport verification remains unconfirmed.
- Connected all Console support links to saved Telegram or the internal ticket fallback. CKEditor retains custom authored formatting. Added five mocked forum client checks for CSRF/pin state/success feedback, failed saves, hide cancellation, invalid forms and duplicate submission prevention.

## 2026-10-03: Compact Home Announcement (Superseded By Fidelity Update Above)

- Scoped announcement dialog styling to the existing theme tokens; removed the old hardcoded blue heading and excessive spacing.
- Added read-only DOM formatting cleanup for empty editor paragraphs/list items and invalid list spacer breaks. Stored admin content is unchanged; escaped markup is not decoded.
- Bounded the scrollable body to the viewport and kept header/footer close controls outside the scrolling area. Existing session dismissal and notification sound behavior are unchanged.
- PHP lint and eight announcement regression checks pass locally and on Azure. Matched the server's previous source hashes and saved an off-webroot backup before targeted deployment; configuration hash is unchanged.
- Live desktop preview verifies a compact 640 x 466px dialog with three meaningful bullets, no empty bullets, no horizontal overflow and visible close controls; no browser errors. The browser viewport override did not change the actual viewport, so mobile visual verification remains unconfirmed. User accepted the policy prompt manually. No announcement database values or theme preference were changed.
