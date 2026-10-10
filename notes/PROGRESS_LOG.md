# Progress Log

## 2026-10-10 21:24 (Asia/Saigon): Landing V2 local, giữ hero theo yêu cầu

- Nâng cấp trình bày các phần dưới hero: tính năng, ba dịch vụ hiện có, bảng giá, Console, ứng dụng, quy trình, chính sách, FAQ, liên hệ/bản đồ, CTA và footer; chỉnh menu mobile và trạng thái nav. CSS V2 tách riêng, giữ nguyên toàn bộ token màu global, logo và theme.
- Theo hai điều chỉnh mới: khôi phục đúng hero/thông báo phía trên; bỏ screenshot Console demo, tạo năm minh họa mới riêng cho VPS, Hosting, Cronjob, Console và ứng dụng. Mười WebP responsive, không dùng ảnh landing cũ, không mô tả ảnh là hạ tầng thật.
- Giữ ID/tên gói/công thức giá/routes checkout; chỉ hiện thông số có dữ liệu. Gói demo có badge và cảnh báo không cấp máy chủ thật nhưng vẫn dùng số dư ví. API trống/lỗi không tạo gói giả. Không thay backend, database đang dùng, ví, thanh toán hay cấu hình server.
- PHP presentation tests 17/17; Playwright Edge 19 nhóm đạt ở bảy kích thước, hai theme, 16 link nội bộ, menu/chat, keyboard FAQ và reduced motion; không lỗi JS/tràn ngang. Lint PHP/JS, diff check và bộ vps-checkout hiện có đạt. CLS local 0; LCP local vẫn dao động, chưa xác nhận Core Web Vitals production.
- Báo cáo tiếng Việt: notes/LANDING_V2.md. Ảnh/JSON kiểm thử ngoài Git trong thư mục private. Chỉ commit thay đổi thuộc Landing V2, phần footer/progress được stage chọn lọc; không gom thay đổi cũ hoặc secret. Không push/deploy production.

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
