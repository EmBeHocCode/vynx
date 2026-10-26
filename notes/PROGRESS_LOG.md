# Progress Log

## 2026-10-26 - Landing split heading width repaired

- Root cause verified in production DOM: animated decorative divider was the third item in one flex row, reducing service title/description widths to220.2/171.8px at1280px.
- landing-v2.css now gives text separate grid columns and the divider its own full-width row; stacks at900px and retains grid on mobile. No markup, content, typography, animation or business logic changes.
- Browser preview320-1280px, Dark/Light, divider geometry and no-overflow checks pass; preview error log empty. Layout3 tests and existing motion/atmosphere/footer/bento/PHP28 regressions pass.
- Runtimee60da876 pushed to origin/main and deployed one CSS file;687 protected files unchanged. Initial protected-path checker error triggered verified CSS rollback; corrected and rehearsed retry passed. Backup: C:/Sites/VynxCloud-secrets/heading-e60da876-retry1. Public CSS hash matches commit.
- Production browser Dark1280/1024/768/390/320 and Light1280/768/390/320 pass geometry/no-overflow checks; error log empty, screenshots saved, Dark and default viewport restored. Details: notes/LANDING_HEADING_FIX_2026-10-26.md.

## 2026-10-26 - Isolated VPS catalog release prepared

- Extracted only F01/F02 from the dirty P1 branch into codex/vynx-catalog-release-20261026 on origin/main f73f5eca. Original P1 and XAMPP work preserved.
- Four runtime files only; addon allowlist/CSRF/validation/transaction and catalog-only visibility changes. No wallet, migration, provider or auth changes.
- Scoped PHP25, AJAX3, disposable MySQL6, RBAC9 and existing feedback tests pass. Production read-only engine/hash/dependency checks pass; DB helper difference is line endings only and is not overwritten.
- Runtime43130362 pushed to origin/main and deployed via Azure: four installed hashes verified, 203 protected files unchanged, VM lint6 and fixture25 PASS; five safe HTTP routes200. Backup outside webroot: C:/Sites/VynxCloud-secrets/catalog-43130362. Installation/rollback rehearsed locally. No live price/status writes or authenticated save claim. Scope and held work: notes/CATALOG_RELEASE_2026-10-26.md.

## 2026-10-24 07:03 - Frontend polish committed and deployed

- Runtime0b91064e (feature8d45516d) da push fast-forward len origin/main; deploy20 frontend file qua Azure. Canonical source/index/sql-export giu nguyen; khong config/DB/backend/tich hop.
- Giu exact ban sua /cpanel/search dang chay tren server, khong de header local cu ghi de. Preflight/package20 hash + PHP lint10 PASS.
- Luot dau rollback co xac minh do PowerShell File.Replace null binding; sua explicit NullString, probe tren file tam PASS, retry deploy20 hash PASS va protected132 file khong doi. Backup: C:/Sites/VynxCloud-secrets/landing-0b91064e-retry1.
- JS50 nhom, PHP28/28 +15/15 PASS. Public10 asset hash +6 route200 PASS; browser Dark/Light selection, Pixel Magnet pointer/canvas, CTA/register, intro settle va mobile1265/375/320px PASS, console error rong.
- Chua test CAPTCHA login/OAuth/payment/AI/provider E2E; khong bao dam FPS moi may. Bien ban/rollback/anh: notes/LANDING_POLISH_DEPLOYMENT_2026-10-24.md. Khong tu dong mo phase tiep theo.

## 2026-10-24 - Preserve verified production admin search drift

- Preflight stopped before writing any live files: admin header SHA256 differed from Git baseline. Other15 existing runtime files matched, four new paths absent.
- Read-only comparison found the running /cpanel/search GET form (name=q, accessible search/close buttons), not a new security or integration change. Retain that exact existing block rather than restoring the obsolete sample POST form.
- Reconstructed header with only the two new selection asset tags removed must exactly hash to observed live SHA256 5628DF362C31BFA77527140327B80DE4775736F553DCD77FEDA2628388E44923. Deployment manifest uses this verified raw baseline for this file only; all other baseline checks stay strict.

## 2026-10-24 - Prepare frontend follow-up release

- User authorized commit/deploy of pending Pixel Magnet, intro startup smoothness and brand-pink text selection. Release remains based on current origin/main; canonical local branch is not reset or merged.
- Port only selection stylesheet links, editor hook and removal of old selection CSS onto current app/admin/auth layouts. Keep production RBAC, escaping, UI sounds and CAPTCHA unchanged; do not copy old canonical headers wholesale.
- Focused frontend tests50 groups PASS; PHP landing28/28, footer15/15 and lint10 files PASS. Pinned dependency test normalizes Git CRLF checkout to published LF bytes; vendor files unchanged.
- No config, SQL dump, customer data, backend, provider, OAuth or payment changes in release. Deployment and backup evidence will be recorded after server verification.

## 2026-10-24 06:24 - Intro VYNX startup smoothness, local only

- Chuan bi compositor2 frame truoc khi chay chung WAAPI clock; hint transform/opacity chi trong intro. Khoa font du phong neu webfont chua san sang de tranh nhay glyph.
- Hoan startup WebGL LetterGlitch/Particles va tam dung ShinyText den sau intro; tach task80/200/320ms. Giu cue timing, input skip, reduced motion, GSAP card ownership va shader algorithms.
- Intro6 nhom, content-motion6 nhom va regression frontend/PHP28/28 PASS. Browser active90 frame median10ms, p9510.1ms, max20ms tren may hien tai; khong phai benchmark truoc/sau hay bao dam FPS moi thiet bi.
- Desktop Dark/mobile Light/reduced va cleanup/resume da kiem tra; QA/anh: notes/LANDING_ENTRANCE_SMOOTHNESS_QA.md. Giu Pixel Magnet va thay doi khac, khong config/DB/server; chua stage/commit/push/deploy.

## 2026-10-24 06:11 - Final CTA Pixel Magnet, local only

- Them component Canvas2D doc lap tu mo ta/API cong khai, khong phai source React Bits Pro. 50 pixel contract, follow6, decay1.2, wine/crimson va velocity heat; chi Final CTA, khong Hero/Footer.
- Pointer theo ca khi re tren noi dung, canvas khong chan CTA. Touch/coarse/reduced tat hieu ung; idle/offscreen/hidden/resize/scroll dung RAF; bfcache/destroy/remount cleanup.
- Pixel6 nhom + regression JS34 nhom, PHP28/28 +15/15, lint va diff check PASS. Browser Dark/Light, tablet780/mobile390/320 CSS px khong overflow; canvas ve that, hot RGB247,0,82; ca hai CTA mo dung route, khong submit.
- QA/provenance/gioi han/anh: notes/LANDING_PIXEL_MAGNET_QA.md. Khong co benchmark FPS thiet bi that; khong thay config/DB/tich hop. Giu source va sql-export hien co, dong bo patch release; chua stage/commit/push/deploy.

## 2026-10-24 - Interactive landing committed and deployed

- Runtime 16f8f835 push fast-forward len origin/main; 42 file frontend/tests/QA, khong config/SQL/customer data. Source local goc va thay doi hien co giu nguyen.
- Azure Run Command: baseline25 PASS, PHP8.2.34 lint6 PASS, deploy25 hash PASS, protected132 file giu nguyen. Backup ngoai webroot C:/Sites/VynxCloud-secrets/landing-16f8f835.
- Public19 asset hash + root/login200 PASS; browser production Dark/Light, Hero/cards/footer, mobile menu, 1280/390/320px khong overflow; hover column da bo.
- Focused JS39 nhom, PHP28/28 +15/15 PASS. Khong test giao dich/login CAPTCHA/OAuth/AI/provider that; khong thay DB/config/tich hop hay restart.
- Bien ban/rollback/anh thuc te: notes/LANDING_INTERACTIVE_DEPLOYMENT_2026-10-24.md. QA local truoc do la lich su, khong phai trang thai deploy hien tai.

## 2026-10-24 - Landing MagicBento cards and removal of hover column, local only

- Adapt MagicBento source vao 14 card dang co (service/benefit/pricing/process); giu layout, noi dung, links va GSAP reveal. Them spring tilt/magnet/press, border glow lan can, click wave va hover particles nhe; khong them React/dependency.
- Theo phan hoi moi: bo diagonal/column hover sheen cu o cac floating surfaces va FAQ; xoa bien --surface-light va hover rule khong con dung. Hero/Console/footer va logic nghiep vu khong doi.
- Responsive/coarse/reduced motion tat tuong tac nang; mot RAF theo nhu cau, canvas lazy/DPR cap/30Hz. Hidden/offscreen/bfcache/destroy co cleanup.
- MagicBento6 nhom, motion5, atmosphere4, particles6, footer6 va PHP footer15/15 PASS; release PHP28/28 PASS. JS/PHP lint va diff check PASS.
- Browser Dark/Light, 1455/938/768/390/320 CSS px khong tran ngang; canvas co pixel, hover/press/wave/reduced da kiem tra. Enter link gia mo dung /vps?package=14, khong mua hang.
- Chi tiet va anh thuc te: notes/LANDING_MAGIC_BENTO_QA.md. Dong bo patch source/release, giu thay doi khac/config/sql-export; chua stage/commit/push/deploy.


## 2026-10-24 - Premium responsive footer V2, local only

- Tach partial/CSS footer V2 khoi legacy: brand + 3 nhom link, contact strip dien thoai/Zalo/Telegram, social icon + tooltip, bottom/back-to-top. Giup mobile khong con cot hep, social cuon ngang hay text bi ep.
- Charcoal + wine accent nhe, tai su dung particles nen; native reveal7 nhom/stagger65ms, hover lift nhe, reduced motion/no-JS giu noi dung. Khong them engine hay dependency.
- Sua focus QR Zalo: Tab/Shift+Tab trong dialog, Escape dong va tra focus. Bo body min-width320px o man hinh rat hep de khong tran vi scrollbar.
- Footer JS6 nhom + synthetic PHP15/15 PASS; release PHP28/28, motion5 va particles6 nhom PASS; PHP/JS lint PASS. Browser1455/938/855/390/358/320 CSS px, light/reduced/no-JS, QR va back-to-top da kiem tra.
- Anh thuc te, gioi han va chi tiet: notes/LANDING_FOOTER_QA.md. Giu route/session/backend/config/SQL va thay doi ngoai pham vi; chua stage/commit/push/deploy.

## 2026-10-24 - Neutral charcoal body palette, local revision

- Theo phan hoi nguoi dung, thay nen tim bang than den trung tinh, anh do ruou alpha thap o mep; khong phu hong/do ca trang.
- Chi sua paint dark atmosphere va assertion palette; giu Light Mode, particles, Hero, card, button/auth va backend.
- Particles6 + atmosphere4 nhom PASS; preview826px khong overflow, particles chay duoi header, browser error log rong. Anh moi: vynx-particles-charcoal-final.png; QA ghi ro ban tim da duoc thay the.
- Dong bo source/release, khong stage/commit/push/deploy.

## 2026-10-24 - Body Particles WebGL2 va nen tim than, chi local

- Them Particles tu source ReactBits nguoi dung cung cap, chi tu Console tro xuong; CSS clip + GPU scissor loai Hero, sticky header va menu mobile. Giup noi dung/header van tuong tac binh thuong.
- Doi ambient body sang den pha tim than theo anh mau, bo wash hong/do; giu mau diem particles, nut thuong hieu va Hero LetterGlitch. Light Mode co particle ink rieng.
- Unit particles 6 nhom PASS; regression motion5, glyph7, atmosphere4 nhom PASS; PHP release 28/28 PASS. Browser desktop1280/tablet826/mobile390 CSS px khong overflow; pixel WebGL dong/dung bien, reduced motion tinh va context restoration da kiem tra.
- Chi tiet, license, anh that va gioi han: notes/LANDING_PARTICLES_QA.md. Khong benchmark FPS/login E2E. Giu source/du lieu/config/sql-export va thay doi ngoai pham vi; chua stage/commit/push/deploy.

## 2026-10-24 - ShinyText headline và AnimatedContent card, chỉ local

- Áp source ShinyText người dùng cung cấp cho 2 dòng Hero: shine yoyo1,1s, width53, angle115, soft falloff/gamma blend, glow nhẹ và palette light riêng; giữ font/layout/intro/LetterGlitch.
- Tích hợp GSAP + ScrollTrigger3.13.0 phục vụ local cho14 card dịch vụ/lợi ích/bảng giá/ba bước. Reveal trượt/blur/scale nhẹ, stagger .13s theo hàng, once; không chồng reveal cũ, clear style sau hoàn tất, focus làm hiện card ngay.
- Unit mới5 nhóm PASS; regression glyph7 nhóm, atmosphere4 nhóm, PHP28/28 PASS. Browser dark/light desktop/mobile, menu/theme, reduced motion động và không-JS đã kiểm tra. Không overflow mới; card hoàn tất không còn blur/transform inline.
- Chi tiết/lưu ý license và ảnh thật: notes/LANDING_CONTENT_MOTION_QA.md. Giữ dữ liệu, SQL export và phần ngoài phạm vi; không benchmark FPS hoặc test login CAPTCHA. Chưa stage/commit/push/deploy.
- Kiểm tra chốt: PHP/JS lint và diff-check hai checkout PASS, 6 file source/test/QA/vendor khớp SHA256; browser cuối không log error, dark1538px không overflow. Viewport/media/JavaScript emulation đã reset.

## 2026-10-24 - Hero WebGL2 duy nhất và raised data field, chỉ local

- Thay Canvas 2D bằng source ReactBits WebGL2 người dùng cung cấp, giữ 12 hàm fingerprint, sweep ngang dài/ngắn, heat/fade, click tear và glyph intro; lưu license MIT + Commons Clause.
- Xóa spotlight/wiring/logic cũ; chỉ pointer LetterGlitch có quán tính. Shader thêm lift khoảng 1,6px, scale tối đa 1,8% và radial falloff, không thêm engine chuột. Giữ biên Hero trước Console và layout/auth.
- Unit glyph 7 nhóm, atmosphere 4 nhóm, PHP regression 28/28 PASS. Browser dark/light desktop/tablet/mobile: pixel động, đúng biên, không overflow; reduced motion không bị chuột đánh thức, context restoration và offscreen pause/resume thành công, intro tab mới kết thúc đúng.
- Chi tiết/ảnh và giới hạn: notes/LANDING_LETTER_GLITCH_QA.md; hồ sơ Canvas 2D được đánh dấu lịch sử. Không benchmark FPS hoặc xác minh login CAPTCHA. Giữ sql-export và phần ngoài phạm vi; chưa stage/commit/push/deploy.
- Kiểm tra chốt: chạy lại 7 nhóm glyph + 4 nhóm atmosphere + 28/28 PHP đều PASS; PHP/JS lint và diff-check cả hai checkout PASS, 7 file mới/QA khớp SHA256. Không thay index hoặc dữ liệu.

## 2026-10-24 — Letter Glitch riêng Hero, chỉ local

- Thêm Canvas 2D/controller/CSS riêng: ký tự 10px, field dày theo tham khảo ReactBits; giữ palette Vynx và light riêng, center/edge fade bảo vệ nội dung.
- Đặt spotlight + canvas trong Hero, dừng đúng trước Console; giữ intro và global atmosphere độc lập. Không sửa header account hoặc backend.
- Tick 62,5ms cập nhật khoảng 5,4% ô, giới hạn backing/DPR; dừng offscreen/hidden/reduced motion. Không tuyên bố FPS đã đo.
- 5 nhóm unit glyph + 8 nhóm atmosphere PASS, regression release 28/28 PASS, PHP/JS lint PASS. Browser desktop/tablet/mobile, pixel đổi/tĩnh, biên Console, menu/theme và intro đã kiểm tra.
- Cùng patch tại source chính và release; chưa commit/push/deploy. Giữ dữ liệu và phần ngoài phạm vi. Chi tiết: notes/LANDING_LETTER_GLITCH_QA.md.

## 2026-10-24 — Tách Hero spotlight/atmosphere và hoàn thiện Light Mode, chỉ local

- Thêm partial/CSS/JS Hero riêng với base, primary, secondary, haze và sáng bốn mép; damping theo thời gian, overscan, rời chuột chỉ mờ, RAF tự dừng. Nền toàn trang không còn dùng pointer, chỉ ambient/hạt và chiều sâu khi cuộn; hai engine không chia sẻ transform state.
- Dark/Light có paint layer và shadow riêng; header, chữ/icon/nav/menu/account, CTA/outline và nút/sơ đồ use-case có màu light đầy đủ. HTML V2 mặc định dark để no-JS không bị chữ đen trên card tối.
- 8 nhóm unit và regression 28/28 PASS; PHP/JS lint PASS. Browser 1538/854/358 CSS px, menu/theme/reduced motion/no-JS đã kiểm tra. Năm mẫu tương phản header light đạt trên 4.5:1; không coi là audit toàn trang hoặc đăng nhập E2E.
- Giữ phần ba bước, auth/backend/DB/bot và SQL export. Chưa commit/push/deploy. Chi tiết, ảnh và giới hạn: `notes/LANDING_INTERACTIVE_LIGHTING_QA.md`.

## 2026-10-24 — Sơ đồ thẻ ba bước, chờ duyệt local

- Tạm dừng commit/deploy theo yêu cầu. Phần 05 bỏ nền section đục, dùng ba surface cùng hệ với service/pricing, icon và số bước, mũi tên nối ngang; mobile nối dọc.
- Chỉ chỉnh CSS atmosphere ở source chính và worktree release; không thay nội dung, đường dẫn hoặc cơ chế đăng nhập/thanh toán. Reset grid mobile cũ làm bó tiêu đề và bỏ line-clamp để hiển thị đủ mô tả.
- Browser local kiểm tra viewport CSS 1538/854/398px: section trong suốt, không tràn ngang trang, đủ nội dung và icon Remix Icon hiện đúng. Theme sáng/tối và reduced motion hoạt động; ảnh thật nằm trong thư mục QA của phiên.

## 2026-10-24 — Ambient background và floating surfaces, chỉ local

- Thêm scene fixed graphite/black + red-wine wash, haze/lưới/texture và 18 hạt nhỏ (mobile 8), không orb/neon. Console/service/pricing/bento/sơ đồ có surface trong suốt, viền highlight và bóng mềm; section vẫn không đóng khung.
- Giữ entrance/reveal; thêm hover lift, parallax giới hạn 5px và ánh sáng theo chuột. Không idle frame loop; hidden/reduced motion dừng hiệu ứng, touch bỏ pointer/parallax, mobile tắt blur. Bỏ light handler hero cũ khi scene mới hiện diện.
- Sửa xung đột auto-flow bảng giá mobile để các gói xếp dọc đầy đủ. Header/account, URL, backend, database và tích hợp ngoài giữ nguyên.
- Kiểm tra: lint PHP/JS PASS; unit atmosphere 6 nhóm PASS; regression landing release 28/28 PASS. Browser local 1440/768/389/358 CSS px không tràn card; theme/menu/tab/FAQ, reduced motion và no-JS đã kiểm tra, không log JS error. Không login thật qua CAPTCHA hoặc gửi chat/giao dịch.
- Preview http://127.0.0.1:8086/. Giữ SQL export và phần ngoài phạm vi; chưa commit/push/deploy. Chi tiết/ảnh và giới hạn viewport tại `notes/LANDING_ATMOSPHERE_QA.md`.

## 2026-10-14: Đã commit/push và deploy tùy chỉnh giao diện chat

- Người dùng xác nhận commit/deploy: commit `a13aa01b82d85bd405fb3318684f8359707923e5` gồm 9 file source/test/tài liệu đã push `origin/main`. Không đưa thumbnail đang xóa, preview hạ tầng hoặc ghi chú RAM ngoài phạm vi vào release.
- Azure audit 4/4 file không xung đột; maintenance tạm dừng order/expire/memory workers, sao lưu SQL 145.972 byte (SHA-256 `5b06f7444d29b88ba5e9f11397e59d4f77c535f3b9c5ad9b2900f6799f93fa76`) và source ở `C:/Sites/VynxCloud-secrets/chat-appearance-release-c33bcf128797469881c23acf9a5d976b` ngoài webroot, ACL SYSTEM/Administrators.
- Cài đúng `frontend/pages/admin/meow-ai.php`, CSS chat và 2 JS chat/appearance; PHP lint trên VPS đạt. Không migration/import/reset/restore DB, không thay backend hoặc service Meow-AI. Mọi row/hash của 52 bảng cũ giữ nguyên trước mở web, gồm 5 tài khoản; config/startup/env checksum không đổi.
- Verify 4/4 runtime khớp commit, maintenance=false. Landing/login/register HTTPS 200; 3 CSS/JS public khớp local và 2 API Meow guest trả 401, smoke 5/5. Worker order/expire/memory đã Ready/enabled trở lại, remove vốn disabled giữ nguyên. Không tự bật AI hỗ trợ/tài chính/provider và không gọi model thật.
- Bộ kiểm thử trước commit: Meow PHP 48/48, browser toàn luồng 1/1 và kiểm thử appearance riêng 3 nhóm đạt; rerun appearance trước commit cũng qua. README/tài liệu cập nhật trạng thái đã deploy; mốc chỉ local phía dưới giữ lại để phân biệt lịch sử phát triển. Commit xác nhận tài liệu không thay runtime.

## 2026-10-14: Tùy chỉnh giao diện chat và gửi tin tức thì, chỉ local

- Thêm dialog Giao diện chat từ nút bảng màu: preset Theo hệ thống/Sáng/Tối/Linear/Tùy chỉnh, swatch tròn/mã hex cho màu nhấn/nền/chữ, reset và slider lề/khoảng cách tin/cỡ văn bản/avatar/tên. Phạm vi CSS chỉ workspace Meow, không đổi header/sidebar hoặc toàn cpanel. Bỏ cột nội dung 880px khiến chat cách rìa quá xa, mặc định lề 24px; mobile giới hạn lề để giữ vùng đọc.
- Lưu tùy chỉnh theo ID tài khoản trong localStorage của trình duyệt hiện tại; không đưa dữ liệu chat/secret vào thiết lập, không đồng bộ thiết bị. Validate hex/preset và clamp số; storage hỏng/chặn không làm hỏng chat, cùng tài khoản/cùng origin cập nhật qua sự kiện storage. Màu OKLCH của theme hệ thống được trình duyệt chuyển đúng sang swatch sRGB.
- Enter/bấm gửi xóa ô nhập và lên bubble tạm ngay, ghi Đang gửi và hiển thị chờ Meow; khóa gửi trùng tới khi đối chiếu lịch sử hoàn tất. Nếu lỗi trả lại bản nháp, không tự retry, không giữ tin thành công giả. Khi không tải được lịch sử thì báo trạng thái chưa xác nhận thay vì tuyên bố đã nhận. Không sửa backend gửi, persona hoặc memory.
- Kiểm thử: Meow PHP 48/48; browser isolated `--demo --meow-ui-only` 1/1 toàn luồng, màu/kích thước/reload/reset, Enter/Shift+Enter, bản nháp khi lỗi, clipboard/XSS, CRUD, quyền/Console/profile bot. Đã xem screenshot dialog desktop/mobile và chat; sáng/tối 1440/768/390/320px không tràn ngang, kích thước avatar 64px/chữ 22px/tên 20px vẫn vừa. Bộ browser riêng `tests/meow-ai-appearance.cjs` đạt 3 nhóm: OKLCH, storage hỏng/giới hạn/cách ly tài khoản, storage bị chặn.
- Sửa fixture chuẩn hóa hex và chờ trạng thái gửi hoàn tất khi đối chiếu lịch sử để tránh test thao tác quá sớm. PHP lint, JS syntax và diff-check qua. Database/thư mục fixture đã được dọn, không gọi model thật, không sửa database production hoặc source LittleCloud. README/tài liệu phòng riêng ghi rõ phần mới chỉ local; chưa commit/push/deploy đợt này.

## 2026-10-14: Đã commit/push và deploy phòng riêng, RBAC, bộ nhớ Meow-AI

- Theo xác nhận người dùng, ghép toàn bộ phần hoàn tất ở ba session: Vynx `a6db8b9b`, Meow `f7dfc954` đã push. Hai commit fixture âm thanh `49d924a4`/`6b5f4470` bổ sung hồi quy nút sound và sửa khởi tạo test; lượt cuối đạt. Không đưa thumbnail đang bị xóa, preview hạ tầng chưa chốt hoặc ghi chú RAM ngoài phạm vi vào release.
- Azure Run Command dùng phiên đăng nhập riêng đã có, không tiếp tục mò SSH. Audit 54 file Vynx không xung đột; maintenance pause order/expire, backup SQL 144.086 byte ngoài webroot. Cài 54 file, chỉ chạy migration tạo `vynx_ai_memory_jobs`; mọi row/hash 51 bảng cũ giữ nguyên trước mở web, gồm 5 tài khoản, config/startup/env checksum không đổi. Không reset/import/restore database.
- Meow build từ source runtime hiện hành + patch, cutover 7 file và dashboard trong maintenance; protected persona/env/settings không đổi. Linux fixture 52/52, runtime/HTTPS 23/23 đạt, API memory chỉ POST/DELETE với key/IP allowlist cũ; kho riêng ngoài webroot 0700/0600. Không restart ZALO hoặc tự bật executor/tài chính.
- Bridge thật từ Azure sync/delete snapshot giả và kiểm tra RBAC đạt; không gửi dữ liệu khách/gọi model. Cài `VynxMeowMemoryWorker` mỗi phút, tối đa 10 job, không chạy chồng. Mở web lại, Landing/login/register 200; order/expire bật lại, remove giữ disabled. Public assets/guest API 8/8 đạt: 4 file khớp local, 4 API trả 401. Verify cuối 54/54 file khớp, maintenance=false, config không đổi; CLI worker `synced=0, pending=0`, scheduler Ready/enabled.
- README giữ đúng tiêu đề lịch sử “Cải thiện giao diện chat Meow-AI trong cpanel, chỉ local”, cập nhật riêng runtime/role/bộ nhớ/bảng kiểm thử đã deploy. Chi tiết backup, commit và giới hạn ở `notes/MEOW_RELEASE_20261014.md`; không tuyên bố đã test model thật hoặc mọi thao tác trên dữ liệu khách production.

## 2026-10-14: Cải thiện giao diện chat Meow-AI trong cpanel, chỉ local

- Chỉnh riêng `frontend/pages/admin/meow-ai.php`, `frontend/public/assets/css/meow-ai-admin.css` và `frontend/public/assets/js/meow-ai-admin.js`: tiêu đề gọn, nhóm trạng thái/kết nối/tài chính rõ ràng, màu theo token cpanel, danh sách hội thoại có tìm kiếm và ngày cập nhật. Giữ nguyên cài đặt, API, phân quyền và chính sách lưu trữ hội thoại.
- Tin nhắn dùng vùng đọc giới hạn chiều rộng, phân biệt khách/admin với Meow, nhóm theo ngày và giờ gọn kèm tooltip đầy đủ. Thêm sao chép câu trả lời, trạng thái đang trả lời trong luồng chat, đếm ký tự, textarea tự tăng chiều cao, Enter gửi và Shift+Enter xuống dòng; chặn gửi khi đang soạn bằng IME. Nội dung vẫn render bằng `textContent`, không thực thi HTML/Markdown từ bot.
- Trên mobile, danh sách hội thoại mở thành ngăn riêng, có scrim, Escape, quản lý focus và `inert` vùng chat khi mở; chọn hội thoại đóng ngăn. Desktop giữ hai cột và không hiện nút mở danh sách thừa. Sửa selector/padding riêng để CSS form dùng chung không che chữ ở ô tìm kiếm; không sửa CSS toàn cpanel.
- Bổ sung kiểm thử trong `tests/meow-ai-browser.cjs`: lọc danh sách/kết quả rỗng, drawer mobile, composer không đè tin, Enter/Shift+Enter, trạng thái chờ và chống gửi trùng, clipboard, ngày/giờ, XSS plaintext, gửi lỗi giữ bản nháp và không giữ tin nhắn lạc quan chưa được lưu. So sánh clipboard chuẩn hóa CRLF/LF do nền tảng Windows; lần đầu 97/98, lần chạy lại cuối cùng **98/98 HTTP/Playwright**, unit `tests/meow-ai.php` **45/45**, PHP/Node lint đạt.
- Xem ảnh Playwright ở 1440/768/390/320px, sáng/tối, lịch sử dài và hội thoại ngắn; không tràn ngang. Screenshot dữ liệu giả ngoài repo tại `C:/Users/PC/AppData/Local/Temp/vynx-meow-ai-browser/`. Chỉ dùng database/session/bot HTTP giả lập, đã dọn database tạm; không test tin nhắn bằng AI provider thật. Apache local trả 200 cho `/vynx_v1.1.0/login`.
- Chưa commit/push/deploy. Không sửa Meow-AI, `prompts.ts`/`character.ts`, memory, source LittleCloud, backend nghiệp vụ hoặc dữ liệu production. Giữ nguyên các thumbnail bị xóa và preview hạ tầng chưa chốt của người dùng; giữ ghi chú RAM đã có trong worktree.

## 2026-10-14: Kiểm tra RAM production và thử giảm bộ đệm MyISAM

- Kiểm tra bằng Azure Run Command: Windows VPS có 1.022,9 MB RAM, còn 117,6 MB trong mẫu lúc 02:26 UTC+07, pagefile dùng 928 MB. Defender/Windows/Azure chiếm đáng kể; PHP không trong nhóm 14 tiến trình cao nhất. PowerShell chẩn đoán tự dùng khoảng 72,4 MB và đã thoát; không coi là tiến trình cần kill.
- Đọc cấu hình/status MariaDB 11.4.9 và thống kê engine, không đọc thông tin khách/secret ra output: 50 bảng InnoDB, 1 bảng MyISAM nhỏ, key buffer 128 MiB, Aria 128 MiB, InnoDB khoảng 127 MiB. Không đồng nhất các kích thước này với RAM vật lý đang dùng.
- Lưu giá trị hoàn tác ngoài webroot rồi thử `SET GLOBAL key_buffer_size = 8388608`; tài khoản ứng dụng thiếu quyền SUPER, MariaDB từ chối, nên **không áp dụng tối ưu**. Không cấp quyền cao cho web, sửa file cấu hình, restart/resize/tắt dịch vụ hoặc ghi dữ liệu người dùng. Không khẳng định đã dọn RAM hay giải phóng 120 MiB.
- HTTPS `/login` sau lần thử trả 200 OK lúc 02:33 UTC+07. Cập nhật `notes/KIEM_TRA_RAM_VPS.md`; helper/report riêng ngoài Git. Không commit/deploy source trong yêu cầu này; không đụng LittleCloud hoặc thay đổi không liên quan của người dùng.

## 2026-10-14: Đã commit/push và deploy thống kê tổng tiền khách nạp

- Commit runtime/kiểm thử/log `99fcf9ca4ff4c0cb4a88ca7ab6a37b238d040943` lúc 02:14:57 UTC+07:00, 10 file; push main và đối chiếu trực tiếp GitHub thành công. Không stage 187 thumbnail bị xóa hoặc preview hạ tầng chưa chốt.
- Deploy source theo commit qua Azure Run Command trên `digital-shop-server`. Audit 6 file runtime không xung đột; chỉ 3 file còn thiếu được thay: `backend/services/classdb.php`, `frontend/layouts/admin/header.php`, `frontend/pages/admin/index.php`. Sidebar/CSS/Landing đã khớp snapshot trước và không ghi lại chỉ vì khác CRLF/LF. Kiểm tra nội dung normalized SHA-256 6/6 khớp, mismatch rỗng; PHP lint server đạt.
- Backup source/DB riêng ngoài webroot, ACL SYSTEM/Administrators tại `C:/Sites/VynxCloud-secrets/topup-release-e665a87330cc45438cf154fc72131120/`. Dump 142.023 byte, SHA-256 `f4bc125abd6febc8f80a6a240c873a814f0ad6a92e80de58d2339540ed67b558`. Toàn bộ 51 bảng giữ nguyên số dòng/bản băm dữ liệu trước/sau; config/startup/env giữ nguyên. **0 migration/import/restore/reset**. Maintenance=false; task order/expire khôi phục Enabled=true, task remove vốn Disabled vẫn Disabled.
- Xác minh chỉ đọc trên database thật bằng helper ngoài webroot, không bootstrap/schema guard: tổng tiền khách nạp **530.000đ**, hôm nay **0đ**, múi giờ Asia/Ho_Chi_Minh; đối chiếu riêng SUM ngân hàng và thẻ completed khớp hàm runtime. Không đăng nhập bot/admin để tạo user/đơn/giao dịch thử, không cố định số tiền trong source. Bộ fixture đã đạt 16/16; lint PHP/Node kiểm tra lại trước commit đạt.
- Chạy lại smoke HTTPS Landing sáng/tối 1440/390/320px: nội dung mới đúng, không tràn ngang/lỗi JavaScript; CSS admin khớp local, login/register 200, guest duty 401. Dùng helper sidebar smoke cũ để xác minh các nội dung không đổi (metadata report giữ ID snapshot trước), release này được xác nhận riêng bằng manifest/report topup. README cập nhật runtime/lịch sử/chức năng theo kết quả; commit tài liệu xác nhận sau deploy không thay runtime.
- Helper/manifest/release-info local tại `C:/Users/PC/.codex/private/vynx-topup-release-20261014/`; report deploy/backup/source-before trên server trong thư mục private nêu trên. Giữ giới hạn số liệu cập nhật khi tải trang, không quảng cáo realtime.

## 2026-10-14: Chuẩn bị commit/deploy sidebar, Landing và thống kê tiền nạp

- Commit theo phạm vi hoàn tất: 6 file runtime (sidebar/CSS dùng chung, hai đoạn chữ Landing, header/home admin và thống kê nạp), 3 file kiểm thử và progress log. Không stage thumbnail đã bị xóa, preview hạ tầng, config/env hoặc dữ liệu riêng.
- Kiểm thử gần nhất: Admin HTTP/browser 16/16, Landing unit 31/31 và browser Landing 21 nhóm; tiền nạp ngân hàng + thẻ thành công, loại chờ/lỗi, không giảm khi khách chi tiêu, định dạng đúng một lần. Số liệu cập nhật khi tải trang, không hardcode hoặc tự polling.
- Sidebar/Landing đã lên VPS ở release snapshot trước. Release này đối chiếu 6 file runtime theo commit, chỉ thay các file còn khác trên server. Sao lưu source/DB ngoài webroot, audit checksum/lint và so sánh toàn bộ dữ liệu trước/sau; không migration/import/reset. Chưa coi bước chuẩn bị là đã deploy; kết quả và hash sẽ ghi sau khi xác minh.

## 2026-10-14: Thống kê tổng tiền khách đã nạp theo dữ liệu thật

- Theo xác nhận của người dùng, chỉ số là tổng tiền khách đã nạp, không phải số dư còn lại hoặc doanh thu bán sản phẩm. Đổi nhãn Dashboard thành “Tổng tiền khách nạp” và “Tiền nạp hôm nay”; header thành “Nạp hôm nay”. Bỏ nhãn “Đang cập nhật” vì hiện số liệu được truy vấn khi tải trang, chưa polling tự động.
- Giữ hợp đồng trả chuỗi tiền của các hàm thống kê, định dạng đúng một lần. Tổng lấy `invoices.amount` cộng `cards.price` có status `completed`; thẻ chờ/lỗi không tính. `price` là số tiền thực nhận sau phí, không cộng mệnh giá thẻ. Ngân hàng tính số tiền đã ghi nhận trong hóa đơn theo chính sách nạp hiện có (bao gồm khuyến mãi nếu có), không suy diễn thành tiền doanh số bán hàng.
- Thống kê ngày/tháng của thẻ dùng `update_date` lúc xác nhận thành công, ngân hàng dùng `create_time`. Không dùng `users.money`, không trừ chi tiêu, không cộng hóa đơn mua hàng/hoàn tiền hoặc điều chỉnh số dư thủ công thành tiền nạp; không thay callback thanh toán, schema hoặc database thật.
- Fixture bổ sung ngân hàng + thẻ thành công, loại thẻ pending/error, ngày gửi khác ngày xác nhận và chi tiêu không làm giảm tổng nạp. Tạo ngày fixture theo đồng hồ database và đặt phiên test UTC+7 như bootstrap của web; không dùng PHP CLI Europe/Berlin hoặc múi giờ SYSTEM mặc định để suy ra ngày nạp. PHP lint và Node syntax đạt. Chỉ sửa local, chưa commit/deploy.
- Hoàn tất HTTP/browser fixture 16/16: tổng nạp 590.000đ và hôm nay 550.000đ theo dữ liệu giả (530.000 ngân hàng, 20.000 thẻ hôm nay, 40.000 thẻ ngày trước), số tiền và nhãn mới không tràn trên sáng/tối 1440/768/390/320px. Đã xem ảnh desktop; không hardcode số tiền vào runtime. Database fixture đã dọn riêng, production không thay đổi.

## 2026-10-14: Sửa hiển thị doanh thu bị giảm nghìn lần

- Nguyên nhân: `revenueTotal()` và `revenueDayTotal()` đã trả chuỗi tiền được định dạng; view lại gọi `format_cash()` khiến `530.000` bị đọc thành số 530. Bỏ lần định dạng thừa tại tổng doanh thu, doanh thu hôm nay trên Dashboard và chỉ số hôm nay trong header admin dùng chung.
- Hiển thị đầy đủ `530.000đ` (530 nghìn đồng), không đổi công thức SUM, đơn vị lưu database, số dư hoặc giao dịch. Không sửa hàm `format_cash()` dùng chung hay hợp đồng trả về của các hàm thống kê.
- Bổ sung HTTP fixture kiểm tra cả ba vị trí với 0, 530.000, 530.999 và 123.456.789 đồng; browser kiểm tra hai chỉ số 530.000đ và không tràn chữ trên sáng/tối desktop/mobile. Chỉ dùng hóa đơn giả trong database fixture tạm, không tạo giao dịch trên production.
- PHP lint ba file, Node syntax và diff whitespace đạt; HTTP/browser fixture 13/13 đạt. Đã xem ảnh Dashboard desktop và 320px: doanh thu 530.000đ đúng, không tràn chữ; header hiển thị đúng cùng đơn vị. Database fixture đã dọn riêng. Chưa commit/deploy bản sửa tiền này.

## 2026-10-14: Đã deploy sidebar gọn và chữ Landing mới

- Deploy theo yêu cầu người dùng qua Azure Run Command trên `digital-shop-server`: đúng 3 file `frontend/layouts/admin/sidebar.php`, `frontend/pages/landing/index.php`, `frontend/public/assets/css/admin-console.css`. Release snapshot local `347c1ef4fa7245b1b85034c4c5a4b29c`, nền Git `c649b56e479eda46d3b24904fd32909eced3ef6f`; chưa tạo commit/push mới. Không deploy preview hạ tầng, tests, notes hoặc các thumbnail bị xóa từ trước.
- Audit baseline không xung đột; PHP lint production đạt. Backup source/database ngoài webroot tại `C:/Sites/VynxCloud-secrets/sidebar-release-347c1ef4fa7245b1b85034c4c5a4b29c/`, ACL SYSTEM/Administrators. Dump 142.023 byte, SHA-256 `0302476e2a321e6223a6a976961f63e8934f8d3454febbb3428841be5b0809ee`.
- Sau cài: checksum 3/3 khớp, mismatch rỗng, maintenance=false. Toàn bộ 51 bảng giữ nguyên số dòng và bản băm dữ liệu; config/startup/env không đổi; 0 migration/import/restore. Task order/expire được khôi phục Enabled=true; task remove vốn Disabled vẫn Disabled.
- Browser HTTPS thật kiểm tra sáng/tối ở 1440/390/320px: hai đoạn chữ Landing mới chính xác, không tràn ngang, không lỗi JavaScript; CSS admin tải qua HTTPS khớp file local. Home/login/register HTTP 200, guest API ca trực vẫn 401. Đã xem ảnh Landing desktop sáng/mobile tối. Sidebar có kiểm thử fixture 9/9 từ bước trước; không đăng nhập admin/bot trên production hoặc tạo giao dịch thật.
- Helper, manifest, ảnh và báo cáo live local tại `C:/Users/PC/.codex/private/vynx-sidebar-release-20261014/`; source đã lên production nhưng các thay đổi source/tests/note vẫn chưa commit trong worktree.

## 2026-10-14: Tinh chỉnh thẩm mỹ header sidebar Admin

- Theo phản hồi ảnh người dùng, bỏ nhãn Admin nằm dưới logo. Logo, nhãn và nút trở về một hàng căn giữa; logo 96x32px, nhãn nhỏ có vạch ngăn mảnh, nút giữ 32x32px. Giữ nguyên chiều rộng sidebar và hành vi mobile.
- Bổ sung hồi quy kiểm tra nhãn Admin căn giữa theo logo, ngoài kiểm tra không chồng/cắt chữ và thao tác âm thanh/đóng sidebar. Không thay Landing, nghiệp vụ hoặc database thật; chưa commit/deploy.
- Xác minh: Admin HTTP/browser fixture 9/9 đạt; sáng/tối tại 1440/768/390/320px không chồng/cắt chữ, nhãn căn đúng giữa logo, nút âm thanh/đóng hoạt động. Đã xem ảnh desktop tối và mobile 320px sáng; Node syntax và diff whitespace đạt. Fixture đã dọn database tạm riêng.

## 2026-10-14: Sửa header sidebar Admin và nội dung Landing

- Header sidebar dùng chung: đặt nhãn Admin dưới logo; cố định nhóm nút âm thanh/giao diện/đóng sidebar 32px, không co nút hoặc chồng lên logo. Giữ chiều rộng sidebar và các chức năng hiện có.
- Landing: đổi câu mở đầu thành “Hạ tầng cloud sẵn sàng cho dự án của bạn” và đoạn giới thiệu thành “Hạ tầng mạnh mẽ, vận hành ổn định và sẵn sàng mở rộng. Từ website đến hệ thống doanh nghiệp, Vynx mang đến giải pháp Cloud linh hoạt cho mọi quy mô.” Không đổi H1, ảnh hoặc thiết kế hero.
- Bổ sung kiểm tra browser cho vị trí logo/nhãn/nút, phần chữ bị cắt, nút âm thanh và đóng sidebar mobile. Cập nhật kiểm thử bảo vệ hero chỉ cho phép đúng hai thay đổi nội dung được duyệt; thêm viewport 320px và kiểm tra nội dung mới.
- Đã đạt: PHP lint hai file, Node syntax hai bài test, Landing 31/31 và browser Landing 21 nhóm (sáng/tối, 320–1920px); Admin HTTP/browser fixture 9/9, kiểm tra sidebar sáng/tối tại 1440/768/390/320px không che logo/nhãn/nút, âm thanh và đóng sidebar hoạt động. Đã xem ảnh hero 320/1440px và sidebar desktop/mobile. Sửa bài test dùng đúng trạng thái mobile `sidebar-o-xs` thay vì `sidebar-o`; dữ liệu fixture tạm đã dọn riêng, không dùng tài khoản thật.
- Chỉ sửa local; chưa commit/deploy, không chỉnh database hoặc các file preview/thumbnail có thay đổi từ trước.

## 2026-10-14: Đã commit/push và deploy ca trực Dashboard, README có lịch sử tháng 10

- Commit/push `530c867c1074df525e8ec5b270fa42583f0f6c22` lúc 01:12:38 UTC+07:00: 33 file gồm source ca trực/UI/quyền bot, kiểm thử và README viết lại. GitHub main đã đối chiếu hash. Bảng tháng 10 ghi cả ngày làm trong log và ngày commit gộp; sau deploy bổ sung commit runtime này và kết quả release, không tự bịa hash của commit tài liệu đang viết.
- SSH reset tại xác thực; deploy qua Azure Run Command trên `digital-shop-server`, PHP 8.2.34, root `C:/Sites/VynxCloud`. Gói chỉ gồm 20 file runtime được commit, audit normalized baseline không có conflict; stage/lint/checksum đạt. Cài và verify 20/20 file, mismatch rỗng, maintenance đã gỡ. Không deploy tests, config/env, dump/schema, avatar, preview hoặc xóa thumbnail frame.
- Backup source/DB ngoài webroot với ACL SYSTEM/Administrators tại `C:/Sites/VynxCloud-secrets/duty-release-a2ab57622491478dbff43e6eac32e877/`; dump 143.237 byte, SHA-256 `21ec271b5edb017eb82029b1aaffb2ec5441372bdfacf25ffcae96fc93a20ac3`. Đối chiếu trước/sau trên toàn bộ 51 bảng (số dòng và bản băm dữ liệu) xác nhận không đổi, gồm user/số dư/hóa đơn/chat/forum/settings. **0 migration**, không import/restore DB. Config/startup/env giữ checksum. Tạm dừng lịch order/expire trong bảo trì rồi khôi phục đúng Enabled=true; task remove vốn Disabled vẫn giữ Disabled. Không đổi lịch, bật AI hoặc tự duyệt tài chính.
- HTTPS root/login/register 200; Playwright live Landing 1440/390px không tràn ngang/lỗi JS, thông báo captcha cũ không còn. Năm asset CSS/JS mới tải HTTPS có hash đúng source; API ca trực chặn guest 401. Không tạo user/giao dịch/ticket thử, không đăng nhập bot/admin production hoặc xác nhận policy thay người dùng. Giao diện/quyền/tương tác admin-bot đã kiểm thử trên fixture 97/97; HTTP source cuối 96/96, hỗ trợ AI 35/35.
- Đồng bộ trạng thái triển khai vào README/tài liệu Meow, giữ giới hạn kiểm thử thật và lịch sử note cũ. Báo cáo server ở cùng thư mục backup; helper/live-smoke/ảnh local ở `C:/Users/PC/.codex/private/vynx-duty-release-20261014/`. Chỉ commit tài liệu xác nhận sau khi kiểm chứng; runtime vẫn là `530c867c` trên nền `ed6b305b`.

## 2026-10-14: Bổ sung lịch sử tháng 10 và chuẩn bị commit/deploy ca trực

- Theo yêu cầu người dùng, bổ sung README phần 15 với mốc 02/03/06/07/08/10/13/14 tháng 10, phân biệt ngày làm việc trong progress log với ngày commit gộp. Liệt kê đủ 26 commit main từ 02/10 tới `e35bd2c7`, nội dung tiếng Việt và giờ UTC+07:00; có liên kết lịch sử GitHub để xem commit mới sau bảng chốt.
- Kiểm tra tài liệu: 10 sơ đồ Mermaid, 30 bảng, 61 link/ảnh nội bộ, 15 anchor, desktop/mobile không tràn ngang. Hồi quy runtime vừa hoàn tất được giữ làm bằng chứng: HTTP/browser Meow 97/97, HTTP source cuối 96/96, hỗ trợ AI 35/35, audit 270 PHP không lỗi cú pháp.
- Chuẩn bị commit/push source và tài liệu hoàn tất; không stage 187 thumbnail bị xóa hoặc các preview hạ tầng chưa chốt. SSH digital-shop vẫn reset; Azure CLI còn phiên quản trị. Deploy lần này chỉ patch source, không migration/import DB, không bật AI/tài chính hoặc đổi cấu hình riêng. Kết quả cài/backup/đối chiếu production sẽ ghi riêng sau khi xác minh, chưa coi bước chuẩn bị là deploy thành công.

## 2026-10-14: Chỉnh ca trực Dashboard, nhãn hỗ trợ và bỏ bot tự chat

- Chuyển Check-in/Check-out từ trang Meow-AI sang Dashboard home `/cpanel/home`, dùng API ca trực có sẵn và thêm `GET action=duty` gọn. Hiển thị ca của admin và tổng nhân viên trực; khóa nút khi tải/thiếu migration/lỗi, chống bấm trùng, kiểm tra lại trạng thái thay vì gửi lại POST. Poll 15 giây khi tab hiển thị, phản hồi thành công/lỗi qua thông báo hiện có. Không tự bật AI hoặc thay quy tắc nhiều admin cùng trực.
- Chat hỗ trợ hiện “Đội ngũ Vynx hỗ trợ” trong ca, “Meow-AI hỗ trợ” khi ngoài ca và có danh tính AI hợp lệ; tên/ảnh/khung vẫn lấy Hồ sơ bot, thiếu mapping vẫn báo AI chưa sẵn sàng. Lọc riêng thông báo cũ “Hệ thống giải captcha tự động” kể cả bọc HTML/entity/khoảng trắng trên Landing và Console; giữ nguyên HTML các thông báo admin khác, không sửa giá trị database.
- Cho bot bấm logo về Landing; bỏ menu/nút tự chat ở Console, Hồ sơ và Tài chính, không hiện widget hỗ trợ trên Landing của bot. Trang chat cũ chuyển bot về Console, API tự chat trả 403, service gửi tin cũng kiểm tra quyền admin. Chat admin với Meow và tài chính theo policy vẫn hoạt động; không xóa hội thoại/tin nhắn cũ.
- Hồi quy: Meow unit 45/45; support client 20/20; Landing 31/31; settings 42/42; thông báo 14/14; hỗ trợ AI HTTP/Playwright 35/35; Meow/Console/tài chính HTTP/Playwright 97/97; chạy lại HTTP source cuối sau khi ẩn nút Hội thoại ở Tài chính 96/96. Đã xem ảnh Dashboard desktop/mobile và widget/Landing bot; kiểm thử ca trực bấm trùng/lỗi/phục hồi, chat admin, quyền/hồ sơ/đăng xuất bot, theme và viewport 1440/768/390/320px. Đợt browser đầu lỗi đường dẫn thư viện Playwright, đã chạy lại với module đúng. Fixture database/filesystem đã dọn riêng. Audit 270 PHP file không lỗi cú pháp; hai route thiếu cũ vẫn giữ nguyên. README 10 sơ đồ/28 bảng/50 link render lại đạt.
- Đồng bộ README và tài liệu Meow/ca trực. Chỉ sửa source local Vynx, chưa commit/push/deploy; không đụng LittleCloud, forum, persona/memory Meow, secret/config, số dư hoặc dữ liệu production. Giữ nguyên thumbnail frame bị xóa và các preview hạ tầng có sẵn, không đưa vào thay đổi này.

## 2026-10-14 00:40 (Asia/Saigon): Viết lại README theo hiện trạng Vynx

- Viết lại README tiếng Việt có dấu, đối chiếu source/migration và release gần nhất: 14 phần, 28 bảng, 10 sơ đồ Mermaid gồm kiến trúc, sequence nạp ví/hỗ trợ, activity checkout/kết thúc chat, state checkout, ERD tài chính/cộng đồng/chính sách-AI và deployment. ERD dùng tên bảng/kiểu cột/FK/unique thực tế, không vẽ lớp service hoặc quan hệ database chưa tồn tại như đã triển khai.
- Cập nhật auth Argon2id/bcrypt và tương thích SHA-1, session/remember, hồ sơ và gate checkout, CCCD chỉ kiểm tra định dạng (chưa eKYC), SePay/QR, thẻ tạm đóng, catalog/coupon, hàng chờ/email, bot quyền giới hạn, ca trực, tài chính có proof/hạn mức và thống kê server. Tách source đã có khỏi công tắc production còn OFF, memory toàn shop chưa làm và Windows/RDP lab chưa tạo.
- Viết hướng dẫn local/cấu hình/vận hành/kiểm thử; database mới khác cập nhật database có dữ liệu. Không hướng dẫn import schema/dump đè production. Kết quả kiểm thử release được ghi là lịch sử, không nhận là vừa chạy lại mọi suite. Ghi rõ legacy route thiếu `/features` và `/model/admin/withdraw`.
- Kiểm chứng tài liệu bằng markdown-it và Mermaid 11/Playwright Edge ngoài repo: 10/10 sơ đồ parse/render, 28 bảng, 50 link nội bộ/anchor, 14 anchor; trang preview 1440/390px không tràn ngang toàn trang, bảng rộng có cuộn riêng. Đã xem ảnh sơ đồ/preview. Audit PHP hiện tại kiểm tra 269 file, 0 lỗi cú pháp, 2 target rewrite thiếu; diff-check đạt. Bộ render không phải kiểm chứng UI GitHub trực tiếp.
- Chỉ sửa `README.md` và note này; không sửa nghiệp vụ, chạy migration, thay database/config/secret, commit/push hoặc deploy. Giữ nguyên thumbnail bị xóa và các file preview chưa chốt có sẵn. Script/ảnh/report kiểm tra nằm ngoài repo ở thư mục private.

## 2026-10-14 00:11 (Asia/Saigon): Commit/push và deploy bản ghép của tất cả phiên đã hoàn tất

- Đã commit 66 file hoàn tất thành `ed6b305b9ee1d24018c5cb772d9a4e8d2958bba2`, push origin/main và đối chiếu ls-remote khớp. Bao gồm profile/quyền riêng tư/gate checkout/avatar/theme, sáu gói nội bộ/coupon, hàng chờ/SMTP worker, frame 188–190 và tài liệu Windows lab offline. Runtime release đồng thời chứa các commit AI đã push trước đó: tài chính `f66c07b0`, Console/Hồ sơ chung `36655fa6`, danh tính chat `abd20f3a`.
- Đối chiếu 1.208 file runtime trên VPS: 552 file chỉ khác CRLF/LF nên giữ nguyên; cài 77 file còn khác/thiếu. Sau cài kiểm chứng lại toàn bộ manifest: không còn khác biệt nội dung. Không đưa config/env, dump, memory, upload avatar hoặc preview hạ tầng chưa chốt vào gói. Không commit/xóa theo 187 thumbnail đang bị xóa ở local; giữ các ảnh PNG đầy đủ và thumbnail production.
- Gói truyền được mã hóa trước khi đưa qua AWS/Azure; staging và backup ở ngoài webroot. Lượt đầu dừng trước khi cài source vì guard helper nhận nhầm FK `ON DELETE RESTRICT`; web vẫn 200, maintenance được gỡ. Sửa guard nhận dạng câu lệnh xóa thật và thêm pin checksum SQL. Lượt chạy lại dùng thư mục riêng, không xóa/ghi đè bản backup thất bại.
- Áp bốn migration bổ sung: tài chính AI, trường hồ sơ, hàng chờ/email, catalog/index coupon. Không import schema/dump local hoặc reset database. Đối chiếu trước/sau: 5 user, 3 VPS, 3 hóa đơn dịch vụ và 4 giao dịch ngân hàng, tổng số dư 335.000đ và tổng nạp 530.000đ giữ nguyên. Config.php, run-vynx.cmd và meow-env.cmd giữ đúng hash trước cài.
- Backup thành công: `C:/Sites/VynxCloud-secrets/full-release-64d8b41d51b64d32b3ee2dd68c17084c-retry1/`, source-before và database-before.sql (129.848 byte, SHA-256 `58832dd6996e9a0c5ef7a90a181e51188a966b1b213f840b7ceedfc11c77afb3`). Báo cáo/manifest/db-before/db-after/deploy-report ở cùng thư mục; helper/log phía local `C:/Users/PC/.codex/private/vynx-full-release-20261013/`.
- Cài `VynxVpsOrderWorker` chạy CLI mỗi phút bằng SYSTEM; kiểm tra cả CLI và Task Scheduler đạt LastTaskResult=0, hàng chờ lúc kiểm tra rỗng, không gửi email hoặc xử lý giao dịch thật. Không cài worker tài chính AI; auto_enabled=0 và chưa cấp proof key riêng. AI khách ngoài ca vẫn OFF như cấu hình cũ; admin Meow vẫn ON. Chế độ VPS nội bộ đang có được giữ nguyên, không nối nhà cung cấp hoặc tạo máy lab/RDP.
- Hồi quy bản ghép: PHP lint 190 file; checkout/catalog HTTP/Playwright 55/55; profile HTTP/browser 16/16; Meow/Console/tài chính HTTP/browser 91/91; chat hỗ trợ/danh tính bot 98/98; tài chính 68/68; đơn/email mock 22/22; coupon 2/2. Auth/SePay/checkout ví/Meow unit và Windows lab offline đều đạt. Fixture đã dọn riêng, không tạo giao dịch production.
- Live smoke: HTTPS trang chính/login/register 200; guest profile chuyển 302 về login; trang tài chính chặn guest 403. Bridge Meow HTTPS capability xác thực đạt, bot identity có sẵn, catalog trả sáu gói, đủ ba cột profile; maintenance=false. Gói truyền tạm AWS và ciphertext audit trên web đã dọn, URL thử trả 404. Không giải CAPTCHA, tạo session admin thử hoặc tuyên bố đã test giao dịch nhà cung cấp/email/RDP thật.

## 2026-10-13: Kiểm kê toàn bộ bản ghép trước commit/deploy

- Đối chiếu ảnh và nhật ký hai phiên phụ: Meow trên AWS/HTTPS và tài khoản bot ban đầu đã triển khai; tài chính AI, Console dùng chung và danh tính chat cần đồng bộ runtime mới lên Vynx. Profile/địa chỉ/quyền riêng tư/avatar cùng checkout/catalog/coupon/hàng chờ-email còn thay đổi chưa commit.
- Bổ sung fixture hồ sơ đầy đủ cho kiểm thử checkout cũ; thêm HTTP profile kiểm tra riêng tư, chuyển về hồ sơ của mình, 404, CSRF và chặn mua khi thiếu hồ sơ trước khi thay ví/hóa đơn. Route profile mới dùng redirect HTTP thay vì trang trắng chờ JavaScript.
- PHP lint 190 file đạt. Checkout/catalog Playwright 55/55; duyệt đơn/email mock 22/22; tài chính 68/68; profile HTTP 15/15 và browser 16/16. Đợt browser đầu cần sửa đường dẫn thư viện Playwright/mốc chờ animation trong môi trường test, không bỏ qua kiểm tra lỗi.
- Triển khai theo allowlist và checksum; backup source/database ngoài webroot; không import schema hoặc dump local lên production. Giữ config/startup/env/avatar runtime, tiền và lịch sử người dùng. AI tự duyệt tài chính tiếp tục OFF; không cài worker tài chính hoặc tạo VM lab.
- Bản đồ hạ tầng/preview chưa được chốt không thuộc release; 187 thumbnail bị xóa ở local chưa rõ chủ ý nên không commit hoặc xóa theo trên VPS. Thư viện frame 190 ảnh PNG vẫn đủ và có fallback khi thiếu thumbnail.
- Trạng thái tại mục này: kiểm thử và chuẩn bị, chưa xác nhận commit/push/deploy bản ghép. Kết quả cuối sẽ ghi thành mục riêng sau kiểm chứng production.

## 2026-10-13: Bổ sung frame ảnh còn thiếu lên production

- Theo yêu cầu chỉ thêm file chưa có: inventory Azure xác nhận local 190 ảnh, production 187; chỉ thiếu a188.png, a189.png và a190.png. Đã tải đúng ba file này vào C:/Sites/VynxCloud/frontend/public/assets/images/frame, dùng copy không ghi đè kể cả khi có upload đồng thời.
- SSH digital-shop bị reset; dùng Azure Run Command đã được cấp quyền. Chuyển ZIP chỉ chứa ba ảnh công khai và manifest qua đường ACME tĩnh sẵn có trên AWS; không đổi nginx, restart dịch vụ, sửa bot hoặc gửi credential trong gói. Kiểm tra SHA-256 ZIP trước đọc, chỉ chấp nhận bốn entry cố định không có đường dẫn con; kiểm tra hash/size từng ảnh trước và sau copy. Đã xóa ZIP chuyển tiếp ở AWS /tmp và thư mục ACME ngay sau hoàn tất.
- Báo cáo FRAME_UPLOAD_OK: Added a188/a189/a190, ExistingPreserved=187, ConfigUnchanged=true, Total=190. Ba URL HTTPS /assets/images/frame/a188.png, a189.png và a190.png trả HTTP 200, SHA-256 nội dung tải về khớp local. Catalog frame source local dùng glob a*.png, không giới hạn cứng 187; chưa thao tác lưu avatar bằng tài khoản khách để thử.
- Không deploy thay đổi checkout/catalog/bot đang local; không sửa database, tiền, user, config hoặc ảnh cũ. Không commit/push trong lượt này. Helper/manifest riêng: C:/Users/PC/.codex/private/vynx-frame-upload-20261013; báo cáo server ngoài webroot C:/Sites/VynxCloud-secrets/frame-upload-07ca5bd334854937b0e2e65828851749/report.json.

## 2026-10-13: Catalog VPS nội bộ 6 gói, coupon và tự khởi tạo sau thanh toán

- Theo chủ dự án: giữ chọn cấu hình/chu kỳ/OS, áp mã nếu có, thanh toán ví rồi hiển thị dịch vụ đã mua; Windows lab/remote thật để sau. Catalog lấy từ cột local_catalog trong database thay vì ba ID cố định; seed 6 gói Basic/Standard/Plus/Pro/Business/Elite, bỏ Demo khỏi tên mặc định. Admin sửa tên/giá/cấu hình/bật tắt, không ghi đè giá/custom name/status của gói cũ. Checkout/lịch sử/dashboard vẫn ghi rõ SSH/RDP thật chưa được cấp; không giả máy thật hoặc đổi provider của dịch vụ đã mua.
- Thêm báo giá coupon tại endpoint checkout hiện có với auth/CSRF, tính giá ở backend. Áp mã không trừ ví/tiêu lượt; đổi cấu hình/mã xóa báo giá cũ, lệch tổng tiền đã xác nhận bị chặn. Giữ lượt coupon cùng transaction ví/hóa đơn; thanh toán lặp không tiêu hai lần, từ chối/đối soát hoàn tiền trả tiền và lượt một lần. Dùng bảng coupon hiện có, mức giảm 0–100% không bao gồm hai đầu; không tự tạo mã trên database ứng dụng. Đơn chưa rõ kết quả giữ tiền/lượt chờ đối soát.
- Kiểm thử cạnh tranh lượt mã cuối phát hiện gap lock operation key chưa tồn tại và đọc snapshot coupon cũ: reservation dùng khóa hàng user hiện có để tuần tự hóa, không khóa gap lookup; đọc coupon dưới locking read và thống nhất thứ tự khóa coupon/usage khi hoàn tiền. Thêm hai index lookup coupon usage. Kiểm thử hai kết nối đạt khi chạy lại sau sửa; giữ nguyên các phần tài chính/AI của phiên khác.
- Database local thiếu các bảng checkout/cấp phát/đối soát/hàng chờ/email; đã chạy các migration VPS bổ sung bằng script CLI chỉ dành local, không import schema/reset DB. Đủ 6 gói; local tắt provider/tắt duyệt tay để tự khởi tạo ngay. Backup catalog/công tắc/schema ngoài webroot: C:/Users/PC/.codex/private/vynx-local-catalog-20261013-174748-4cd20767/catalog-before.json, bản trước thay catalog ở thư mục vynx-local-catalog-20261013-174431-2f98cf60. Count user/invoice/service và tổng số dư/tổng hóa đơn trước/sau không đổi. Hai lượt helper guard ban đầu dừng trước SQL vì hiểu nhầm ON DELETE RESTRICT là lệnh DELETE; đã sửa guard để từ chối câu lệnh phá dữ liệu và cascade, lượt apply cuối hoàn tất. Không sửa database production.
- Kết quả cuối: HTTP/Playwright 55/55 (1440/390/320px, mã đúng/sai, checkout, đồng bộ admin, hồi quy gia hạn/nâng cấp/đối soát); coupon đồng thời/hoàn tiền 2/2; checkout/ví 41/41; duyệt đơn/email mock 22/22. Ảnh desktop/mobile đã xem trực tiếp. Database thử chỉ dùng fixture riêng và dọn sau chạy. Tài liệu tiếng Việt notes/CATALOG_VPS_NOI_BO.md; chưa tạo VM, nối nhà cung cấp, RDP thật, gửi email thật, commit/push/deploy. Giữ forum, persona Meow-AI, LittleCloud và các thay đổi không liên quan.

## 2026-10-13: Chuẩn bị Windows lab offline và kế hoạch đồ án, không tạo máy tính phí

- Người dùng chọn chỉ chuẩn bị cấu hình, chưa tạo tài nguyên tính phí; làm trong main, không giao sang ZALO-BotChat. Giữ nguyên VPS web, database, tài khoản và các thay đổi của phiên khác.
- Đã chuẩn bị ARM template riêng: Windows Server 2022 Gen2, B2als v2 2 vCPU/4 GiB, Standard SSD 128 GiB, mạng/IP riêng, RDP chỉ từ một IPv4 /32, rule outbound chặn IP production được cung cấp. Rule một IP không phải chứng nhận cô lập toàn bộ production. SecureString không có mật khẩu mặc định/output mật khẩu. Lịch tắt 22:00 giờ Việt Nam chỉ nằm trong mẫu và nhắm lab; tag 24/01/2027 không tự xóa tài nguyên.
- Preview chỉ đọc local, không gọi Azure; kiểm thử `tests/windows-lab-config.ps1` đạt 18/18. Chưa Azure validation/what-if/deployment, kiểm thử image/RDP thật hoặc adapter cấp tài khoản Windows. Không có VM lab, lịch tắt hoặc worker production được cài trong lượt này; không commit/push/deploy.
- Tài liệu tiếng Việt `notes/KE_HOACH_WINDOWS_LAB_DO_AN.md` ghi kế hoạch tới giữa kỳ 14/11, hoàn thiện 13/12, nộp quyển 28/12, bảo vệ 18–20/01 và sửa 21–24/01. Dự toán snapshot 13/10: 15,21 USD/tháng ở 8 giờ/tuần, 54,42 USD/tháng nếu bật cả tháng; chưa thuế/I/O/egress/RDS, không phải trần hóa đơn. Chưa duyệt ngân sách hoặc giấy phép.
- Đã tạo một heartbeat `theo-d-i-n-vynx-v-vps-lab` trong main, thứ Hai 09:00 giờ Việt Nam tới 31/01/2027; chỉ đọc và thông báo khi cần hành động, im lặng khi không có thay đổi. Không tự tạo/tắt/xóa cloud, deploy hoặc sửa DB; chạy local phụ thuộc máy/app. Đã mở lại thẻ automation để kiểm tra, không tạo trùng.

## 2026-10-13: Chọn Windows RDP lab trên Azure, chờ duyệt chi phí

- Người dùng xác nhận Windows Remote Desktop, chưa có lab, đồng ý dùng Azure hiện có. Chưa coi đây là phê duyệt chi phí/giấy phép; chưa tạo VM, IP, disk, network, tài khoản Windows hoặc lịch chạy.
- Kiểm tra Azure chỉ đọc: web VM ở southeastasia, Standard_B2ats_v2; quota vùng 2/6 vCPU, Basv2 2/10. Phương án lab Standard_B2als_v2 có 2 vCPU/4 GiB, hạn chế zone 2 nhưng không bị chặn toàn vùng trong phản hồi SKU. Không chọn B2s cũ bị NotAvailableForSubscription toàn vùng. Chưa xác minh capacity lúc tạo hoặc credit còn lại.
- Azure Retail Prices API trả Windows B2als v2 0,0564 USD/giờ, SSD E10 LRS 9,60 USD/tháng, IPv4 Standard 0,005 USD/giờ. Dự toán 730 giờ là 54,422 USD/tháng cho ba mục, chưa thuế/I/O/egress/RDS. Chỉ deallocate giảm compute; disk/IP có thể vẫn tính phí. RDS cho khách cần licensing riêng, không dùng hai phiên quản trị làm quyền desktop thương mại.
- Đã cập nhật kế hoạch tiếng Việt trong notes/VPS_DUYET_DON_VA_EMAIL.md. Lượt này chỉ đọc Azure/API giá và sửa tài liệu; không deploy, migration, restart hoặc thay đổi dữ liệu/config production. Chờ người dùng chọn ngân sách và chạy 24/24 hay chỉ khi demo trước khi tạo tài nguyên tính phí.

## 2026-10-13: Duyệt đơn VPS và sửa timeout email checkout, chỉ local

- Lỗi ảnh nằm ở email sau mua: `buyvps.php` tự gọi HTTP về mẫu thư rồi gửi SMTP trong request checkout, có thể vượt 30 giây sau khi ví/dịch vụ đã lưu. Đã thay bằng outbox chỉ giữ mã đơn, render mẫu cục bộ và gửi bằng worker CLI có timeout/giới hạn retry. Email lỗi không sửa trạng thái thanh toán hoặc số dư. Chưa xác minh SMTP thật; không đảm bảo email đúng một lần nếu SMTP nhận thư rồi worker crash.
- Trong Cloud VPS → Cấu hình đã thêm công tắc kết nối nhà cung cấp, chờ duyệt sau giữ tiền và Meow-AI tự duyệt. Tắt provider chọn catalog Demo cho đơn mới và chặn request Live, không đổi nguồn của dịch vụ cũ. Đơn chờ giữ tiền một lần, hóa đơn chưa `paid`; admin duyệt với CSRF/xác nhận, khách chỉ xem đơn của mình. Đơn mơ hồ/crash cần đối soát, không tự gửi lại hoặc tự hoàn tiền. Bot dùng danh tính `meow-ai` đang hoạt động, không phụ thuộc ca trực hỗ trợ hoặc LLM đoán ảnh chuyển khoản.
- Migration `20261013_vps_order_workflow.sql` chỉ thêm hai bảng InnoDB, thử chạy lặp trên database tạm. Worker/script lịch mỗi phút có đường dẫn linh hoạt, CLI-only; chưa đăng ký task thật. Hàng chờ mã hóa tham số cấp phát, xóa payload khi hoàn tất hoặc được worker đồng bộ kết quả đối soát đã kết thúc. Không tạo tài khoản hệ điều hành, đổi mật khẩu quản trị, cấu hình firewall hoặc restart dịch vụ.
- Chủ dự án đã chọn **VPS lab riêng** để cấp SSH/RDP thật bằng tài khoản riêng; không dùng VPS chứa source/database làm sản phẩm remote. Chưa tạo/cấu hình lab hoặc tích hợp adapter. Demo vẫn chỉ mô phỏng, không có máy thật. Không giao việc qua Chat-ZALO đang bận và không thay persona Meow-AI, forum hay LittleCloud.
- Kiểm thử local: unit luồng mới 22/22; HTTP + Playwright 16/16 với sáng/tối 1440/390/320px; HTTP demo hồi quy 41/41; các kiểm tra `vps-checkout.php` đạt, gồm ví đồng thời. PHP lint, PowerShell parse và diff-check đạt. Dùng user/database/email giả riêng; các database thử được dọn. Tài liệu tiếng Việt: `notes/VPS_DUYET_DON_VA_EMAIL.md`. Chưa commit/push/deploy, chạy migration trên database ứng dụng, bật công tắc production hoặc sửa dữ liệu người dùng. Giữ nguyên các thay đổi tài chính/chat/bản đồ của phiên khác.

## 2026-10-13 19:24 (Asia/Saigon): Deploy Meow-AI HTTPS và ca trực Vynx

- Chủ dự án xác nhận dùng ai.vynxcloud.me và đã thêm DNS A tới AWS. HTTPS cấp thành công; bridge chỉ mở POST /api/web-chat và GET /api/web-chat/capabilities, giới hạn IP Vynx và máy local hiện tại, xác thực bearer; không public API env/settings/dashboard. Chứng chỉ có hook reload nginx sau gia hạn. Gói cài tạm có TLS, allowlist, basic auth riêng; route tải gói đã đóng sau cài.
- Meow runtime 6ac1900 và Vynx runtime 73cefd4c đã commit/push trước deploy. Backend Meow được cập nhật trên AWS sau backup data/env/settings/source; không thay ZALO, hồ sơ hoặc lịch sử cũ. Vynx deploy 15 file qua Azure Run Command vì SSH không ổn định, backup ngoài webroot; sáu bảng mới cài trên production và local, không import dump hay sửa dữ liệu kinh doanh.
- Vynx production giữ nguyên checksum config.php, nạp URL/key từ C:/Sites/VynxCloud-secrets/meow-env.cmd bằng startup PHP hiện có. Local XAMPP cấu hình server-only trong apache/conf/extra/vynx-meow-bridge.conf; Apache syntax đạt và graceful restart thành công. Không đưa key lên Git/frontend. Admin chat bật; AI hỗ trợ khách ngoài ca vẫn tắt ở cả hai nơi, chủ shop chủ động bật trong Cài đặt.
- Test chạy lại: Meow 15/15, PHP unit 19/19, admin HTTP 26/26, support AI HTTP 21/21, hồi quy support 65/65, widget JS 19/19, forum/menu pass. Test HTTPS authenticated capabilities đạt, giả nâng quyền support bị trả 400, thiếu bearer 401, API env và route tải gói 404. Hai lượt model thật từ VPS Vynx trả đúng manager/staff qua meow-ai-groq-fallback; chưa chứng nhận Gemini đang khỏe.
- Kiểm tra độc lập Azure: SourceMatchesCommit/ConfigUnchanged/StartupLoadsBridgeEnv/BackupExists đều true, PHP task Running, đủ sáu bảng và dispatch một dòng, DEPLOYMENT_OK. Trang chủ HTTPS 200, API admin khách 401; trang admin khách chỉ trả redirect về trang chủ. Chưa tự bấm UI bằng phiên admin production/local vì công cụ browser thiếu token; cần chủ dự án refresh và kiểm tra kết nối/check-in/out. Không stress-test hoặc bật AI tự trả lời khách.
- Backup đợt Vynx: C:/Sites/VynxCloud-secrets/meow-integration-20261013-17cee88b/. Log/test/helper riêng: C:/Users/PC/.codex/private/vynx-meow-deploy-20261013/. Rollback giữ các bảng/bộ nhớ, tắt AI trước; không xóa dữ liệu để hoàn tác source.

## 2026-10-13 18:53 (Asia/Saigon): Ca trực Check-in/Check-out và AI trong khung hỗ trợ

- Xác nhận cuối: support HTTP regression sau tích hợp ca trực đạt 65/65, gồm guest/account ownership, CSRF, tiếp tục/đóng/xóa, thông báo, reply/end race qua kết nối độc lập. Fixture đã dọn DB và filesystem; không còn tiến trình test cần giữ. Toàn bộ phần triển khai/test local đã hoàn tất; production vẫn chưa triển khai.

- Theo chủ dự án: dùng chung khung hỗ trợ, trạng thái vào/ra ca toàn shop. Đã thêm nút Check-in/Check-out trong trang Meow admin; nếu còn người trực thì dùng nhân viên, không còn ai trực thì AI khi cấu hình hỗ trợ được bật. Trạng thái và log ca lưu server, không phụ thuộc tab. Chỉ admin hợp lệ có quyền này; chưa cấp role nhân viên mới, chưa lịch giờ hành chính tự động.
- Khách vẫn gửi vào ticket/reply/notification cũ; bổ sung `ai_reply` xác thực cùng visit/session/guest token/CSRF. Job có namespace ngẫu nhiên, giới hạn 30 lượt/phút toàn shop, không tự retry. AI được ghi rõ tên Meow-AI. Lỗi bot giữ tin khách để đội ngũ xử lý. Check-in trong khi bot chờ, tin mới, ticket đóng hoặc end/delete đều chặn câu trả lời cũ; không tái tạo ticket đã xóa.
- Meow local bổ sung `vynx_support_v1`: role staff cố định, không history SQLite/memory chung/executor, xóa cache model tạm sau lượt. Vynx gửi tối đa 12 tin gần nhất từ đúng ticket, không tự gửi thông tin liên hệ/account/đơn/ví. User tự nhập thông tin nhạy cảm vẫn cần chính sách quyền riêng tư trước production.
- Kết quả đã hoàn tất: Meow 15/15 unit/policy/mock Hono API; bundle chat build pass; PHP unit 19/19; admin HTTP/Playwright 27/27 (8 viewport/theme, check-in/out, rename Enter, reload, archive, tắt bot, XSS); support AI HTTP/Playwright 22/22 (desktop/mobile, ca trực nhiều người, ownership, CSRF, lỗi bot, race check-in/end). JS widget regression 19/19; forum/menu và console route pass; PHP syntax/diff-check pass. Bộ support HTTP cũ 65/65 đã pass trước ca trực, đang chạy xác nhận cuối sau ca trực, không gộp thành kết quả cuối ở mốc này.
- Hai migration chỉ chạy trong database tạm, kiểm tra chạy lặp; DB/thư mục fixture đã dọn sau từng lượt. Tài liệu `notes/MEOW_AI_INTEGRATION.md` ghi rõ contract, cấu hình server, phạm vi và rollback. Chưa commit/push/deploy đợt này, chưa HTTPS/allowlist Vynx→AWS, chưa test model thật hoặc data/executor production. Không sửa ZALO, config.php/env, tiền/tài khoản/dữ liệu production hay thay đổi có sẵn của task khác.

## 2026-10-13 18:28 (Asia/Saigon): Meow-AI admin integration, chỉ local

- Đã thêm trang `/cpanel/meow-ai`, API PHP `/model/admin/meow-ai`, menu theo layout/theme/notification Vynx, không iframe hay đổi session sang JWT. Bật/tắt, timeout, giới hạn tin, fast mode, kiểm tra kết nối, tạo/đổi tên Enter/lưu trữ và đọc hội thoại theo tài khoản.
- Migration riêng tạo hai bảng hội thoại/tin nhắn; không auto-migrate, không chạy SQL trên database ứng dụng thật. Backend áp quyền admin/banned, CSRF, ownership, rate limit, khóa lượt gửi, timeout và kiểm tra JSON. Không expose key, URL nội bộ, cookie bot hoặc context tài khoản; AI render bằng textContent.
- Đã bổ sung chế độ `vynx_admin_v1` ở Meow local: chỉ history theo session, bỏ bộ nhớ dùng chung và LittleCloud executor. Vynx yêu cầu capability trước chat, chỉ nhận HTTPS public hoặc HTTP loopback test, giữ xác minh TLS, không redirect/retry tự động.
- Kiểm thử đã có: 19/19 unit PHP, 8/8 unit auth/policy Meow, build bundle bot thành công, regression support chat 65/65, admin forum/menu pass. HTTP/UI đang chạy lượt xác nhận cuối sau khi sửa fixture rate-window và đồng bộ chờ refresh danh sách khi lưu trữ; chưa tuyên bố lượt cuối hoàn tất ở mốc này.
- Tài liệu phạm vi/contract/cấu hình/migration/rollback: `notes/MEOW_AI_INTEGRATION.md`. Chưa có context nghiệp vụ/live data, executor Vynx hay chat AI khách. Chờ chủ dự án chọn tab AI riêng hoặc khung hỗ trợ chung. Chưa commit/push thay đổi đợt này, chưa deploy AWS/Azure, chưa thiết lập HTTPS Meow/allowlist Vynx hoặc kiểm thử provider thật. Các thay đổi bản đồ và tài liệu RAM có sẵn được giữ nguyên.

## 2026-10-13: Main truy cập trực tiếp VPS, có đường quản trị Azure dự phòng

- Ảnh người dùng xác nhận không có dịch vụ Spooler/WSearch; không có gì để tắt ở hai mục này. Chưa dừng dịch vụ hoặc thay cấu hình RAM/MySQL.
- SSH lần đầu kết nối TCP/trao đổi khóa và xác nhận host key đúng nhưng bị reset trước xác thực. Azure CLI cũ lỗi giải mã token; tạo phiên đăng nhập riêng ngoài source tại C:/Users/PC/.codex/private/vynx-azure-admin, người dùng tự xác nhận đăng nhập Microsoft. Không xóa cache cũ, không đưa token/mật khẩu/mã đăng nhập vào Git.
- Azure API xác nhận đúng digital-shop-server trong DIGITAL-SHOP-RG. Hai lệnh Run Command chỉ đọc trạng thái/log/config SSH và tài khoản. sshd chạy Automatic dưới LocalSystem; azureuser được bật. OpenSSH/Admin ghi lỗi get_user_token và ga_init cho azureuser; chưa xác định nguyên nhân gốc, không kết luận do RAM hoặc firewall.
- Thử SSH sau đó thành công: whoami trả digital-shop-se\\azureuser; lượt lệnh tiếp theo xác nhận hostname digital-shop-se, thư mục C:/Sites/VynxCloud tồn tại, sshd Running và RAM khả dụng 94.704 KiB trên tổng 1.047.428 KiB. Không coi hai lượt thành công là chứng minh SSH đã ổn định lâu dài.
- Main có thể chạy lệnh trực tiếp qua SSH khi kết nối hoạt động, hoặc qua Azure Run Command với phiên được người dùng cấp quyền. Không sửa config/key/user/firewall, không restart sshd/VPS/web/database, không chạy SQL/migration/deploy trong lượt này. Các thay đổi và file bản đồ preview có sẵn được giữ nguyên; chưa commit tài liệu lượt này.

## 2026-10-13 17:46 (Asia/Saigon): Kiểm tra RAM production, chưa sửa cấu hình hoặc resize

- Ảnh admin người dùng gửi xác nhận mục thống kê đã render số thật trên production: Windows, CPU 1%, 1 nhân/2 luồng, RAM 922,5/1.022,9 MB (90,2%), 78 tiến trình và uptime. Đây là xác nhận bằng ảnh của người dùng, không phải agent tự thao tác các control trong phiên admin.
- Người dùng chạy inspect-ram.ps1 qua RDP; report lúc 17:43 đã ghi về máy local và được đọc trực tiếp. Windows Server 2022 Datacenter Azure Edition nhìn thấy 1.022,88 MB RAM, ba mẫu còn 66–73,18 MB, dùng 92,85–93,55%. Bộ nhớ cam kết khoảng 2.451–2.455 MB; pagefile đang dùng 941 MB, peak 1.859 MB; một mẫu có PagesOutputPerSecond=9173. Chỉ khoảng 7 giây mẫu, không kết luận paging liên tục/leak hay dùng kết quả này để giải thích chắc chắn lỗi SSH.
- PHP khoảng 9,08 MB working set; Caddy tổng 31,94 MB. MySQL 11,45 MB working set nhưng 460,78 MB private committed; không nhầm bộ nhớ cam kết với RAM vật lý. Defender 118,23 MB working set; script chẩn đoán tự dùng 72,74 MB trong lúc đo và đã kết thúc. Dữ liệu phù hợp với thiếu dư địa RAM cho máy Windows 1 GB, chưa chứng minh PHP leak. Không tắt Defender/agent, kill tiến trình, restart, sửa SQL/config hoặc resize.
- Script chẩn đoán riêng ngoài Git kiểm tra 3 mẫu OS/counters, working set/private commit, nhóm web/console và pagefile, không đọc command line/secret; PowerShell parse/guard biến readonly đạt. Report riêng: C:/Users/PC/.codex/private/vynx-server-metrics/server-ram-report.json. Tổng hợp tiếng Việt tại notes/KIEM_TRA_RAM_VPS.md và cập nhật bằng chứng ảnh trong notes/THONG_KE_MAY_CHU.md.
- Hướng tiếp theo cần người dùng chọn: giữ gói và kiểm tra cấu hình database thực tế để tối ưu có giới hạn, hoặc cân nhắc nâng RAM sau khi kiểm tra giá/quota/downtime. Chưa thực hiện thay đổi nào, không áp cấu hình mẫu lên database đang có người dùng. Các file bản đồ preview vẫn giữ nguyên.

## 2026-10-13 17:35 (Asia/Saigon): Thống kê máy chủ đã deploy qua RDP, checksum và HTTPS đạt

- Báo cáo RDP lúc 17:32:19 xác nhận commit runtime 48f2b8e8 đã cài thành công: ExitCode=0, SuccessMarker=true, DeploymentVerified=true, ConfigUnchanged=true, AllInstalled=true, BackupsVerified=true. Đã đọc report trực tiếp trên máy local, không chỉ dựa vào ảnh. Cả 9 file khớp checksum manifest, dependency/config được guard và PHP lint đạt trên VPS. Lỗi HOME ở lần cũ đã được sửa trong helper; dòng lỗi cũ còn trên console không phải kết quả lần mới.
- Backup source/checksum/manifest/stage nằm ngoài webroot tại C:/Sites/VynxCloud-secrets/metrics-retry-c86f8f30f7204ee7aa2ee1b67e43c584/. Không nhập/khôi phục dump, không chạy SQL/migration, không thay config hoặc dữ liệu khách/số dư. Không restart VPS/sshd/dịch vụ, không deploy bản đồ preview.
- Preflight và collector sau cài dưới tài khoản RDP đều status ok. Mẫu sau cài: CPU 2%, 1 nhân/2 luồng, RAM tổng 1072566272 byte, dùng 992014336 byte (92,5%), 81 tiến trình. Đây là một mẫu tại thời điểm cài, không phải thông số cố định hay chứng nhận collector dưới tài khoản web.
- Smoke HTTPS độc lập từ local đạt 6/6: trang chủ và login 200, không lỗi PHP; GET /model/admin/server-metrics trả JSON 401/no-store/nosniff khi không đăng nhập; khách truy cập /cpanel/home chỉ nhận script chuyển về / theo guard hiện có, không được render dashboard; /assets/css/server-metrics.css và /assets/js/server-metrics.js trả 200 với SHA-256 đúng commit. Không đăng nhập giả hoặc tạo phiên/user trong production.
- Report riêng ngoài Git: rdp-deploy-report.json và live-verification.json trong C:/Users/PC/.codex/private/vynx-server-metrics/. Service local đã chạy lại 15/15; HTTP/Playwright riêng trước commit đạt 9/9. Chưa kiểm tra UI admin hoặc collector qua phiên admin production thật; người dùng cần mở dashboard để xem. Chưa kiểm tra Linux VPS thật. Commit/push tính năng và deploy runtime đã hoàn tất; SSH Windows vẫn chưa được sửa, nhưng không còn chặn bản triển khai này.

## 2026-10-13 17:28 (Asia/Saigon): Collector đạt khi thử lại; sửa lỗi biến HOME trong helper cài

- Đọc trực tiếp báo cáo RDP người dùng đã chạy lúc 17:24: preflight collector đạt, CPU 0% hợp lệ, 1 nhân/2 luồng và RAM có dữ liệu thật. Lượt cài sau đó dừng ở smoke trang chủ do helper của main gán $home, trùng biến $HOME chỉ đọc của PowerShell (không phân biệt hoa/thường). Đây là lỗi helper cài, không phải lỗi source web, quyền Windows hay database.
- Report xác nhận ConfigUnchanged=true, AllSourceRestored=true và BackupsVerified=true cho 9 file; DeploymentVerified=false. Source đã hoàn tác đúng, không có deploy thành công. Backup mới nằm tại C:/Sites/VynxCloud-secrets/metrics-retry-134ffc52d47a4a5eaaabadaf8fc2611b/. Không chạy SQL/migration/import/restore.
- Đổi biến helper thành $homeResponse, không thay 9 file runtime của commit 48f2b8e8. Bổ sung kiểm tra AST các phép gán vào biến ReadOnly/Constant và ca hồi quy $home: toàn bộ helper parse/kiểm tra biến đạt. Đây là sửa helper riêng ngoài Git; chưa có báo cáo chạy bản sửa trên VPS.
- Theo câu hỏi người dùng về tự setup, main thử đúng một audit SSH mới: vẫn Connection reset by 4.193.101.70 port 22, không chạy lệnh cài. Đường RDP chia sẻ file đọc được báo cáo nhưng phiên này không hỗ trợ chạy PowerShell qua thao tác UI Remote. Không giả vờ có quyền điều khiển terminal, không cài thêm agent/tạo quyền truy cập lâu dài hay sửa SSH/security để né lỗi. Đang chờ khởi chạy wrapper RDP đã sửa hoặc đường SSH hoạt động. Deploy vẫn CHƯA HOÀN TẤT.

## 2026-10-13 17:22 (Asia/Saigon): Cài qua RDP đã hoàn tác đúng; collector VPS đọc được, chuẩn bị thử lại có preflight

- Người dùng bật chia sẻ ổ C qua Remote Desktop và chạy gói cài. PHP lint đạt nhưng bước smoke sau cài báo Live Windows collector unavailable tại deploy.ps1:103; không có DEPLOYMENT_OK. Không coi đây là deploy thành công.
- Báo cáo chẩn đoán người dùng chạy trên VPS lúc 17:19 đã được ghi về máy local và đọc trực tiếp: ConfigUnchanged=true, AllSourceRestored=true, cả 9 file trở về trạng thái trước cài. Backup của lần thử nằm ngoài webroot tại C:/Sites/VynxCloud-secrets/metrics-0ca484e9098644a0ab5081372ecdefff/. Không chạy SQL/import/migration hoặc hoàn tác database.
- PHP 8.2.34 dưới tài khoản RDP đọc collector thật thành công trong 3,72 giây; proc_open/SystemRoot/PowerShell đều khả dụng. Mẫu trả CPU 11%, 1 nhân/2 luồng, RAM tổng 1072566272 byte, dùng 92,8%, 78 tiến trình. PowerShell riêng cũng thành công trong 1,77 giây và CPU 0% là mẫu hợp lệ. Chưa xác định nguyên nhân mẫu đầu thất bại; không kết luận do quyền/WMI hay khẳng định timeout. Chưa xác nhận collector dưới tài khoản chạy web hoặc giao diện admin live.
- Chỉ chỉnh helper cài riêng ngoài Git, không thay runtime commit 48f2b8e8: kiểm tra collector trước khi backup/thay source; tối đa hai mẫu mỗi bước, chờ 16 giây khi thử lại để cache lỗi 15 giây hết hạn; vẫn bắt buộc status ok/RAM/luồng thật. Giữ guard source/dependency/config trước và sau cài, backup và rollback đúng từng file. Wrapper RDP dùng thư mục mới, gói ZIP đã xác minh, ghi report/checksum/backup về máy local để kiểm tra độc lập. Không tái dùng thư mục đã thử.
- Các helper PowerShell parse đạt; bộ service local chạy lại 15/15 đạt. Đang chờ người dùng chạy invoke-rdp-deploy.ps1 trong PowerShell VPS. Trạng thái deploy vẫn CHƯA HOÀN TẤT cho đến khi nhận báo cáo thành công và smoke HTTPS. Bản đồ preview, database và cấu hình được giữ nguyên.

## 2026-10-13 17:01 (Asia/Saigon): Audit VPS đạt, chuẩn bị gói deploy qua Remote Desktop

- Sau ảnh người dùng xác nhận Remote Desktop vào được VPS 4.193.101.70, main mở SSH mới và đọc source/checksum thành công. Remote Desktop và SSH là hai đường kết nối riêng; việc RDP hoạt động không chứng minh mọi phiên SSH đều ổn định. Không restart sshd/VPS, đổi tài khoản/key/password hoặc mở rộng firewall.
- Audit 9 file runtime của commit 48f2b8e8 và 4 dependency đạt. .htaccess trên VPS chỉ khác CRLF/LF so với Git baseline; đã so sánh nội dung byte thực, không bỏ qua thay đổi source chưa được xem xét. Manifest giữ checksum chính xác của source VPS làm guard trước khi thay file, cùng checksum config.php. Các file thống kê mới chưa có trên VPS ở thời điểm audit.
- Hai lượt publish sau audit đều bị SSH reset, gồm phương án upload/cài gộp trong một kết nối. Không có marker UPLOADED_OUTSIDE_WEBROOT hay DEPLOYMENT_OK; chưa xác nhận cài thành công và dừng thử SSH. Commit tính năng đã push nhưng trạng thái deploy vẫn CHƯA HOÀN TẤT; không ghi nhận backup production đợt này khi chưa có báo cáo cài. Không chạy SQL/migration/import/restore hoặc sửa cấu hình/dữ liệu người dùng.
- Chuẩn bị helper riêng ngoài Git: allowlist đúng 9 file, PHP lint, guard source/dependency/config, backup ngoài webroot, thay file nguyên tử, rollback riêng source của đợt cài và smoke collector không bootstrap/database. Helper được kiểm tra cú pháp; chưa chạy thành công trên VPS nên chưa chứng nhận collector production hay giao diện admin live.
- Gói Remote Desktop: C:/Users/PC/.codex/private/vynx-server-metrics/Deploy-ThongKeMayChu-48f2b8e8.zip. Đã giải nén kiểm tra độc lập đủ 9 checksum và 2 helper, SHA-256 f9c4602f274362d6db13d377807841b70476bc34a8d32409008fb5016107f0e9. Không có config/env/SQL/secret/bản đồ preview. Chỉ giải nén/cài trong thư mục riêng dưới C:/Sites/VynxCloud-secrets/, không giải nén trực tiếp vào webroot. Bước tiếp theo là chuyển gói qua RDP rồi chạy helper và kiểm tra kết quả; chưa được coi là deploy.

## 2026-10-13 16:46 (Asia/Saigon): Rule SSH đã cập nhật, kết nối vẫn bị reset khi xác thực

- Người dùng gửi ảnh NSG đúng digital-shop-server: SSH TCP 22 Allow, priority 310, source 1.52.181.89/32. Main kết nối digital-shop và chạy whoami thành công một lần, trả digital-shop-se\\azureuser. Cổng 22 không còn bị timeout bởi rule IP cũ.
- Hai lượt audit checksum chỉ đọc và một lượt SSH debug tiếp theo đều bị reset trước khi hoàn tất xác thực. Debug xác nhận TCP, trao đổi khóa và host key đúng; ngắt ngay sau SSH2_MSG_SERVICE_ACCEPT. Dừng thử sau ba lần liên tiếp, không giả định SSH đã ổn định. Chưa có kết quả audit, chưa upload/cài file, chưa backup source đợt này; database/config/source production chưa bị thay đổi bởi đợt deploy thống kê.
- Kiểm tra đường đọc thông qua Azure CLI: account metadata cũ đọc được nhưng lệnh truy cập Azure API lỗi PersistenceDecryptionError / WinError -2146893813. Không xóa token cache, logout/login hoặc thay cấu hình SSH để né xác thực. Cần đọc log OpenSSH mới trên VPS qua RDP hoặc Azure Run command trước khi xác định nguyên nhân reset. Helper audit riêng chỉ đọc source/checksum, không đụng SQL.

## 2026-10-13 16:33 (Asia/Saigon): Đã commit/push thống kê máy chủ, deploy chờ kết nối SSH

- Theo yêu cầu commit + deploy, commit đúng 16 file của thống kê máy chủ/dashboard/tests/tài liệu: 48f2b8e8b8b7b81a1e637c1c9d7c2425e40f16a8. Đã push origin/main và đối chiếu ls-remote khớp. Không gom các file bản đồ hạ tầng preview chưa hoàn tất, không có config/env/secret/SQL trong commit. Chạy lại test service đạt 15/15; HTTP/Playwright regression 9/9 đã đạt trước commit.
- Chuẩn bị gói deploy từ nội dung commit, chỉ 9 file runtime, có manifest SHA-256 và PHP lint. Gói lưu riêng ngoài repo trong C:/Users/PC/.codex/private/vynx-server-metrics/, trạng thái PREPARED_NOT_DEPLOYED. Không sao chép vào webroot khi chưa backup/đối chiếu source VPS.
- Ba lần SSH BatchMode qua digital-shop đều timeout ở TCP 22 tới 4.193.101.70, trước bước xác thực. DNS vynxcloud.me vẫn trỏ IP này và HTTPS trang chủ trả 200. IP public máy local hiện là 1.52.181.89; rule SSH chỉ cho IP cũ có thể là nguyên nhân nhưng chưa kiểm tra được firewall/NSG, không kết luận do key/user hoặc server đã tắt. Đã hỏi người dùng kiểm tra nguồn SSH 1.52.181.89/32, không mở cho mọi IP.
- Deploy chưa thực hiện. Không thay file production, không chạy migration/import/SQL, không restart SSH/VPS/dịch vụ, không chuyển Vynx sang AWS của chat khác. Khi SSH vào được phải audit đúng source đang chạy, backup file ngoài webroot và giữ config/database đang hoạt động trước khi cài.

## 2026-10-13 16:25 (Asia/Saigon): Sửa dashboard lỗi đường dẫn layout trên Apache local

- Ảnh người dùng cho thấy frontend/pages/admin/index.php tìm header trong C:/xampp/htdocs/frontend thay vì thư mục source Vynx. Nguyên nhân: entry dashboard dùng DOCUMENT_ROOT của Apache trước khi header kịp tự nhận thư mục dự án; bộ fixture cũ đã đặt sẵn DOCUMENT_ROOT đúng nên không tái hiện lỗi.
- Dashboard nay xác định root bằng dirname(__DIR__, 3), nạp header/footer và tính phiên bản CSS theo root source; không hardcode tên thư mục local/VPS. Không đổi database hoặc phân quyền.
- Bổ sung regression: route fixture dashboard cố tình đặt DOCUMENT_ROOT là thư mục cha giống Apache chạy web trong thư mục con. HTTP admin render được dashboard và mục thống kê; Apache local không còn warning/fatal và khách không đăng nhập được chuyển về trang public đúng base path. PHP lint và diff check đạt.
- Chạy lại HTTP kèm Playwright Edge đạt 9/9, gồm hai theme và viewport 320/390/768/1440px, tương tác cập nhật và lỗi API. Đã dọn riêng database/server thử. Chưa commit/deploy bản sửa.

## 2026-10-13 16:22 (Asia/Saigon): Thống kê máy chủ web trong dashboard admin, tự nhận Windows/Linux

- Thêm mục Máy chủ web tại dashboard: CPU đang dùng, số nhân/luồng CPU, RAM đã dùng/tổng RAM, số tiến trình và thời gian hoạt động. Dùng màu/theme/icon hiện có; vừa desktop/tablet/mobile 320–1440px, hỗ trợ nền sáng/tối. Có nút cập nhật tay, checkbox tự cập nhật 30 giây và thời điểm lấy mẫu; tab ẩn dừng polling.
- Service tự nhận hệ điều hành của máy chạy PHP, không hardcode IP/SSH/đường dẫn VPS cũ. Windows dùng script PowerShell/CIM đi kèm source, có deadline 6 giây; Linux đọc /proc, CPU không đếm guest hai lần, RAM ưu tiên MemAvailable. Cache dùng chung ngoài webroot 15 giây, có khóa collector, mẫu cũ tối đa 120 giây có gắn stale. Không cần agent/dịch vụ/migration riêng.
- API GET /model/admin/server-metrics chỉ cho admin không bị khóa; khách 401, user/banned admin bị từ chối, POST 405. Response JSON no-store/nosniff; không lộ hostname/IP/tên tiến trình/command/path/lỗi hệ thống. Nhả session lock trước đo. Lỗi/quyền bị hạn chế hiển thị dấu — thay vì bịa CPU/RAM 0%; hết phiên/quyền thì dừng polling.
- Test tính toán/collector Linux bằng fixture/cache/quyền đạt 15/15. HTTP thật trên database và phiên giả riêng đạt 8/8, thêm browser đạt 9/9 tổng; Playwright Edge 12 nhóm kiểm tra viewport/theme, polling, tab ẩn, CPU 0% thật, partial/stale/expired và lỗi API/hết quyền, không lỗi JavaScript/tràn ngang. Windows đã đọc chỉ số hệ điều hành thật; Linux chưa kiểm tra trên VPS Linux thật. PHP lint, JS syntax và git diff --check đạt. Apache local route subfolder trả JSON 401 sạch với đủ header bảo vệ.
- Tài liệu tiếng Việt: notes/THONG_KE_MAY_CHU.md. Shared hosting khóa proc_open/CIM hoặc /proc sẽ báo chưa khả dụng; container có thể phản ánh máy host, chưa đo hạn mức cgroup. Không sửa database/user/ví/hóa đơn/chat/forum. Không đụng bản đồ hạ tầng preview đang làm dở. Database/server/phiên HTTP thử đã dọn riêng. Chưa commit/push/deploy tính năng này lên production.

## 2026-10-10 22:38 (Asia/Saigon): SSH kết nối lại được, đã deploy phần runtime còn thiếu

- Người dùng báo phiên khác vẫn vào VPS. Đọc kết quả mới nhất của phiên Main-Chat-BotZalo: mở SSH mới qua đúng alias digital-shop và tài khoản azureuser thành công. Main thử lại whoami cũng thành công. Các lần reset trước không chứng minh VPS mất SSH liên tục; chưa xác định nguyên nhân gián đoạn. Không đổi key/user/mật khẩu, không restart sshd/VPS hoặc tắt dịch vụ khác trong phiên main.
- Đối chiếu SHA-256 149 file runtime đã hoàn tất: 119 giống VPS, gồm backend auth/checkout/SePay/email/chat/admin; 30 khác hoặc thiếu, trong đó 10 ảnh V2 cũ không còn được landing tham chiếu nên không cài. Triển khai đúng 20 file gồm 12 WebP mới, helper gói, CSS V2, landing CSS/JS, header/footer/index và .htaccess bổ sung hai route đối soát. Router Windows đã giống local. Không gom bản đồ preview vào deploy.
- Backup source/checksum/manifest/stage riêng ngoài webroot tại `C:/Sites/VynxCloud-secrets/landing-release-20261010153417828-35e171/`. Helper lần đầu lỗi .NET File.Replace vì PowerShell xử lý đường dẫn backup null; tự khôi phục file mới, thử lại với đường dẫn backup cụ thể và guard toàn bộ trạng thái cũ đạt. Lần hai PHP lint trên VPS, cài nguyên tử từng file, checksum sau cài và HTTPS trang chủ đều đạt. Kiểm tra độc lập sau deploy xác nhận 20 file đúng checksum và config.php không đổi. Không chạy lệnh database, migration, import, hoàn tác dump hoặc sửa dữ liệu người dùng; giữ các lần deploy nghiệp vụ trước đây.
- HTTPS 12 WebP và CSS/JS khớp checksum local. Playwright Edge trực tiếp production đạt 1440/768/390px ở hai theme, menu/theme/FAQ hoạt động, đồng hồ hiện, ảnh tải được, không lỗi JS/tràn ngang hoặc lỗi PHP trên trang. Đã xem ảnh desktop/mobile. Không đăng nhập tài khoản thật, gửi tin nhắn, tạo giao dịch hay xác nhận điều khoản thay người dùng. Ảnh/report/helper giữ ngoài Git tại `C:/Users/PC/.codex/private/vynx-realistic-visuals/production-final-qa/`. Chưa xác nhận Safari/iOS, field Core Web Vitals hoặc API nhà cung cấp thật. Cập nhật tài liệu hình ảnh sang bước 6 hoàn tất.

## 2026-10-10 22:25 (Asia/Saigon): Commit/push phần hoàn tất, deploy đang chờ SSH

- Người dùng duyệt landing/hình ảnh và chọn commit toàn bộ phần đã hoàn tất, deploy phần chưa lên server. Gom auth/session, Google/email, bảo mật thanh toán/checkout/demo/đối soát/TLS/cron, admin/cài đặt/forum/xuất SQL/phân trang/lịch sử nạp, chat hỗ trợ và landing chân thực cùng migration/test/tài liệu liên quan. Source 203 file được commit `0ac07e76`, push main thành công cùng commit landing V2 `22cfe9e1`; đối chiếu origin/main và HEAD không còn commit thiếu/thừa. Không đưa cấu hình thật, secret, dump hoặc dữ liệu người dùng vào Git. Bản đồ hạ tầng thử nghiệm chưa hoàn tất vẫn để ngoài commit, không xóa hay hoàn tác.
- Chạy lại 150 file PHP lint và 19 file JavaScript syntax: đạt. Bộ hồi quy 36 lệnh đều đạt, gồm auth và migration trên database riêng, đồng thời ví/SePay, admin/cài đặt/OAuth/email, route/phân trang/lịch sử nạp, TLS và cron. HTTP checkout API giả 23/23, demo 41/41, chat HTTP và trình duyệt 66/66; widget 19/19. Hai bộ âm thanh ui-sounds/feedback-sounds đạt riêng. Database/server/thư mục fixture đã được dọn, không dùng nhà cung cấp hoặc tài khoản khách thật.
- Landing PHP 31/31 và Playwright 19 nhóm ở bảy viewport/hai theme đạt, giữ hero và token global; kiểm tra ảnh desktop/mobile không lỗi/tràn ngang. Báo cáo/ảnh/private tooling nằm ngoài Git tại `C:/Users/PC/.codex/private/vynx-realistic-visuals/`. Sửa đúng dòng trắng cuối ba file fixture checkout để diff check đạt. Thêm ghi chú tiếng Việt phân biệt tài liệu auth/database lịch sử với trạng thái đã triển khai ngày 07/10.
- Đối chiếu landing production ban đầu cho thấy thiếu CSS V2/helper gói/ảnh mới, header/footer/CSS/JS còn khác local. Khi mở rộng audit toàn bộ runtime, SSH digital-shop bị reset tại bước xác thực azureuser ba lần; cổng 22 và host key kết nối được nhưng chưa tạo được phiên. Người dùng xác nhận VS Code cũng không vào được. Dừng thử SSH, không đổi key/password/sshd, không restart VPS. HTTPS trang chủ vẫn 200; chưa kết luận nguyên nhân Windows token hiện tại chỉ từ log cũ.
- Đợt này chưa deploy file nào, chưa chạy migration/import/update/xóa database production hay ghi đè config. Các lần triển khai auth/checkout/email/chat trước đây giữ nguyên; landing mới còn chờ SSH hoạt động để audit đủ checksum, backup source và chỉ cài file runtime còn khác. Không được khôi phục dump cũ đè lên dữ liệu khách đang phát sinh. Kiểm thử local không chứng nhận đăng nhập Google hoặc API nhà cung cấp thật.

## 2026-10-10 22:06 (Asia/Saigon): Tích hợp hình ảnh chân thực, chờ duyệt bước 5

- Theo quy trình duyệt từng bước: người dùng chọn VPS phương án A, duyệt ảnh Hosting/Cronjob dựng bằng code, dashboard VPS thật và workstation. Tạo 12 WebP có bản responsive; không dùng lại minh họa đồ chơi 3D. Hosting/Cronjob chỉ thể hiện trường đã có trong source; dữ liệu mẫu ghi rõ trong ảnh. Workstation ghép màn hình bằng code, API PHP mẫu đã lint/chạy đúng kết quả.
- Console chụp dashboard thật trên môi trường HTTP/database/sessions riêng bằng tài khoản và VPS mẫu, không gọi nhà cung cấp thật; ảnh không chứa dữ liệu khách hoặc vùng tài khoản. Giữ nhãn mô phỏng và mật khẩu che sẵn. Đã dừng server và xóa đúng database thử. Không sửa database đang dùng, cấu hình, backend, thanh toán hay checkout.
- Thay đúng năm vị trí ảnh trong landing, thêm crop workstation mobile qua picture; chỉ bỏ rule phóng/crop dành cho ảnh VPS cũ. Hero, cấu trúc section, nội dung chính, typography, spacing và màu global giữ nguyên. Không hoàn tác chỉnh sửa thanh giờ/địa điểm, bản đồ hoặc thông báo của phiên khác. Tệp V2 cũ giữ nguyên nhưng không còn được landing tham chiếu.
- PHP presentation 31/31, PHP lint, diff check đạt. Playwright Edge 19 nhóm đạt ở bảy viewport và hai theme, ảnh không lỗi/tràn ngang, các tương tác/liên kết vẫn hoạt động; bảo vệ hero và token màu đạt. Preview riêng dịch vụ/Console/ứng dụng tại 1440px và 390px, browser chọn đúng crop workstation mobile.
- Tài liệu tiếng Việt: notes/LANDING_HINH_ANH_CHAN_THUC.md, đánh dấu báo cáo V2 cũ là lịch sử. Bước 5/6 đang chờ người dùng duyệt preview trong layout; chưa chốt bước 6, chưa commit/push/deploy production.

## 2026-10-10 21:24 (Asia/Saigon): Landing V2 local, giữ hero theo yêu cầu

- Nâng cấp trình bày các phần dưới hero: tính năng, ba dịch vụ hiện có, bảng giá, Console, ứng dụng, quy trình, chính sách, FAQ, liên hệ/bản đồ, CTA và footer; chỉnh menu mobile và trạng thái nav. CSS V2 tách riêng, giữ nguyên toàn bộ token màu global, logo và theme.
- Theo hai điều chỉnh mới: khôi phục đúng hero/thông báo phía trên; bỏ screenshot Console demo, tạo năm minh họa mới riêng cho VPS, Hosting, Cronjob, Console và ứng dụng. Mười WebP responsive, không dùng ảnh landing cũ, không mô tả ảnh là hạ tầng thật.
- Giữ ID/tên gói/công thức giá/routes checkout; chỉ hiện thông số có dữ liệu. Gói demo có badge và cảnh báo không cấp máy chủ thật nhưng vẫn dùng số dư ví. API trống/lỗi không tạo gói giả. Không thay backend, database đang dùng, ví, thanh toán hay cấu hình server.
- PHP presentation tests 17/17; Playwright Edge 19 nhóm đạt ở bảy kích thước, hai theme, 16 link nội bộ, menu/chat, keyboard FAQ và reduced motion; không lỗi JS/tràn ngang. Lint PHP/JS, diff check và bộ vps-checkout hiện có đạt. CLS local 0; LCP local vẫn dao động, chưa xác nhận Core Web Vitals production.
- Báo cáo tiếng Việt: notes/LANDING_V2.md. Ảnh/JSON kiểm thử ngoài Git trong thư mục private. Chỉ commit thay đổi thuộc Landing V2, phần footer/progress được stage chọn lọc; không gom thay đổi cũ hoặc secret. Không push/deploy production.

## 2026-10-10 20:41 (Asia/Saigon): Triển khai chat hỗ trợ lên VPS, giữ dữ liệu đang hoạt động

- Sau khi người dùng đổi nguồn rule SSH sang IP hiện tại, cổng 22 hết timeout. OpenSSH có lúc ngắt tại bước tạo token Windows cho azureuser; tài khoản vẫn bật, không hết hạn/khóa, dịch vụ chạy LocalSystem. Một lần thử lại đăng nhập thành công, đủ để triển khai. Không đổi key/mật khẩu, không restart VPS/dịch vụ hoặc gỡ bản cập nhật. Nguyên nhân lỗi token chưa xác định; lần kiểm tra bổ sung cuối lại bị reset, nên không kết luận SSH đã ổn định hoàn toàn.
- Đối chiếu tám file runtime với bản production tải về, chỉ có thay đổi lifecycle chat đã kiểm thử. Triển khai có allowlist SHA-256 cho 11 file gồm service, migration, helper và tám file runtime. Backup source cùng database đầy đủ 110.577 byte đặt ngoài webroot, thư mục giới hạn quyền tại `C:/Sites/VynxCloud-secrets/support-chat-20261010/`. Không copy config/secret lên server hoặc Git.
- Xác nhận đúng database `tvpslitecom_123`, các bảng chat/thông báo dùng InnoDB và API transaction có sẵn. Helper dry-run đạt rồi chạy duy nhất CREATE TABLE IF NOT EXISTS support_chat_visits. Ngay sau migration, đối chiếu 37 bảng cũ: cấu trúc cột/index/engine giữ nguyên và số dòng không đổi. Không nhập schema mẫu, không xóa hội thoại cũ hàng loạt, không chỉnh tài khoản/ví/hóa đơn/forum. Config.php SHA-256 giữ nguyên. Không dừng website.
- PHP 8.2 lint toàn bộ tám file PHP triển khai đạt. HTTPS trang chủ trả 200, có hai nút Tiếp tục/Không; nội dung JS/CSS tải qua HTTPS có checksum đúng bản cài. API bootstrap/continue/end/fetch đạt bằng phiên khách riêng không gửi tin nhắn, không tạo ticket/thông báo; phiên đã kết thúc không mở lại được. Chỉ có metadata phiên thử không chứa nội dung. Playwright Edge trực tiếp web thật đạt ở 1440px và 390px: mở chat qua menu hiện có, form khách và icon hiển thị, khung vừa màn hình, không tràn ngang hoặc lỗi JavaScript. Không xác nhận điều khoản thay người dùng.
- Chạy lại tương tác widget 19/19 và HTTP thật trên fixture riêng 65/65 đạt, gồm giữ/xóa lịch sử, phân quyền, bảo vệ forum/Console, thông báo và gửi/xóa đồng thời. Database, thư mục và server thử đã dọn; trình duyệt thử đã đóng. Kiểm thử đầy đủ Tiếp tục/Không với nội dung và xóa khi F5/chuyển trang/đóng tab nằm ở fixture riêng đã kiểm tra trước; production không gửi tin nhắn hay tạo giao dịch thử. Cập nhật `notes/CHAT_HO_TRO_XOA_LICH_SU.md`. Không commit/push.

## 2026-10-10 20:00 (Asia/Saigon): Kết thúc và xóa chat hỗ trợ nổi

- Theo xác nhận của người dùng: Tiếp tục giữ lịch sử; Không xóa nội dung ở khách/admin; F5/rời trang gửi xóa ngay, chấp nhận tắt cưỡng bức có thể chưa xóa. Không làm hẹn giờ 24 giờ và không liên quan chat/bài viết diễn đàn.
- Thêm service lifecycle và migration tạo bảng visit mới, không sửa dữ liệu có sẵn. Visit gắn phiên/chủ, chỉ lưu bản băm token; API không lấy chat gần nhất hoặc tự gộp theo guest token/email. Chat tài khoản không còn lưu mã khách để đọc sau đăng xuất. Khóa visit/ticket trong transaction để chặn gửi sau kết thúc; purge chỉ landing ticket/replies và trích đoạn thông báo đúng ticket.
- Widget hỏi khi bấm đóng hoặc admin kết thúc, hỗ trợ Tiếp tục/Không, gửi beacon khi pagehide với fetch keepalive dự phòng, xóa dữ liệu giao diện/storage, bỏ link chuyển Console vì rời trang sẽ xóa. Admin/Console đang mở xóa nội dung khỏi DOM khi polling nhận ticket đã bị xóa. Không đổi nghiệp vụ ticket Console hay module forum.
- Tài liệu hướng dẫn tiếng Việt: `notes/CHAT_HO_TRO_XOA_LICH_SU.md`. Kiểm tra cú pháp PHP/JavaScript và hồi quy Google/email, forum admin, route Console đạt. HTTP thật trên database riêng đạt 65/65; tương tác widget đạt 19/19. Kiểm tra khóa dòng bằng hai tiến trình xác nhận xóa chờ gửi xong, rồi không còn ticket/tin nhắn mồ côi/thông báo trích đoạn.
- Playwright Edge đạt với ảnh desktop 1440px, tablet 768px, mobile 390px: không tràn ngang, khung và nút vừa màn hình, Tiếp tục/Không hoạt động, không lỗi JavaScript. Thử page.reload, chuyển đến trang login và page.close thật, đối chiếu database fixture xác nhận xóa đúng ticket/replies/notifications. Ảnh giữ ngoài repo trong thư mục private; đã dừng và dọn server, worker, database và thư mục tạm.
- Thêm helper CLI `scripts/support-chat-migrate.php`: bắt buộc tên database khớp config, kiểm tra các bảng liên quan dùng InnoDB, mặc định chỉ kiểm tra, `--apply` chỉ chạy migration CREATE TABLE mới. Local đã tạo bảng phiên chat, kiểm tra chạy lại an toàn và từ chối database không khớp; không đổi dữ liệu các bảng hiện có. XAMPP đang chạy, `http://localhost/vynx_v1.1.0/` tải widget/nút mới.
- SSH `digital-shop` cổng 22 timeout cả lần thử lại theo yêu cầu người dùng. Alias và DNS domain cùng trỏ `4.193.101.70`; HTTPS `vynxcloud.me` trả 200 nhưng SSH chưa đến bước xác thực. Chưa triển khai production, không migration database server, không thay config.php, không commit/push. Các hội thoại lịch sử trên production chưa bị xóa.

## 2026-10-10 (Asia/Saigon): Ghi note hai task dự kiến theo yêu cầu

- Tạo `notes/PROFILE_VA_THONG_TIN_NGUOI_MUA_DU_KIEN.md` bằng tiếng Việt có dấu: profile công khai không lộ đời tư; hồ sơ người mua/thuê gồm số CCCD, một ô họ tên thật, ngày sinh, điện thoại, email và địa chỉ liên hệ tùy chọn.
- Tách rõ yêu cầu đã chốt và quyết định còn mở về khai báo/xác minh, phạm vi chặn checkout và khách cũ. Chỉ ghi tài liệu; chưa triển khai hai tính năng, không sửa code, database, cấu hình VPS hoặc commit/push.

## 2026-10-08 (Asia/Saigon): Thêm cấu hình Google Login trong admin, chờ credentials mới

- Người dùng tạo Client mới và xác nhận đã thay secret lộ trong ảnh. Source trước đó đọc `google_app_id`/`google_app_secret` từ options nhưng admin không có ô nhập; lời hướng dẫn trước về ô cấu hình chưa đúng. Thêm mục Đăng nhập Google tại Cài đặt > Kết nối & API, hiển thị Client ID, ô secret rỗng và callback chỉ đọc. Secret lưu rồi hoặc vừa nhập ở POST lỗi không trả lại HTML. Không đưa secret từ ảnh/chat vào source hoặc cấu hình.
- Dùng luồng lưu cài đặt admin/CSRF/prepared statements/transaction hiện có. Secret trống giữ giá trị cũ; đổi Client ID phải nhập secret mới của cùng client; lưu lỗi rollback cả cặp. Kiểm tra lại cặp credentials với FOR UPDATE trong transaction để tránh form cũ ghép ID/secret của các client khác nhau. Thay đổi credentials không đổi provider ID/tài khoản người dùng.
- Kiểm thử đạt: settings 36/36, Google Login settings 16/16, Google/email 14/14. HTTP với database giả riêng 6/6; Playwright Edge kiểm tra desktop 1440px, tablet 768px, mobile 390px, lưu form có thông báo thành công, không trả secret trong DOM và không lỗi JavaScript/tràn ngang. Cảnh báo thiếu CSS filemtime chỉ ở fixture được sửa bằng sao chép assets vào môi trường thử. Database/server thử đã dừng và dọn riêng.
- Triển khai đúng ba file chức năng và ba file kiểm thử với guard SHA-256, PHP lint và backup ngoài webroot tại `C:/Sites/VynxCloud-secrets/google-login-20261008/`. Lần đầu thiếu file test Google/email trên VPS nên helper khôi phục source cũ theo checksum; bổ sung test và triển khai lại đạt. Config.php không đổi, không migration, không ghi database production, không restart dịch vụ, không commit/push. Live smoke xác nhận login và OAuth initiation không lỗi PHP, callback đúng, admin không lộ cấu hình cho khách chưa đăng nhập; Client ID đang lưu vẫn là client cũ.
- Chưa đăng nhập Google thật. Chủ web cần lưu cả Client ID mới và secret mới trong admin (không gửi secret vào chat), rồi thử đăng nhập. Google Cloud vẫn báo Testing trong ảnh tạo client; tài khoản thử phải nằm trong Test users nếu ứng dụng còn giới hạn này.

## 2026-10-07 (Asia/Saigon): Chẩn đoán đăng nhập Google trên production

- Kiểm tra chỉ đọc qua HTTPS: `/login/google` tạo yêu cầu OAuth có state, scope email/profile, response type code và callback `https://vynxcloud.me/login/google`. Google chuyển sang `/signin/oauth/error` với `data-response-code=400`, `data-error-code=redirect_uri_mismatch`: callback chưa được cho phép đúng trong OAuth client đang dùng. Cần chủ tài khoản Google Cloud bổ sung URI này vào Authorized redirect URIs của đúng client, không phải ô JavaScript origins.
- Cookie phiên có Secure, HttpOnly, SameSite=Lax. Callback thử với state không hợp lệ trả lỗi phiên, không xác thực tài khoản. Bộ Google/email local đạt 14/14. Không gửi mã Google thật, không đăng nhập/đăng ký tài khoản thử, không đổi cấu hình OAuth, source chạy production, database hoặc số dư. Đăng nhập Google thật vẫn chưa xác minh thành công; chờ cấu hình Google Cloud được sửa.

## 2026-10-07 14:02 (Asia/Saigon): Tắt reCAPTCHA theo yêu cầu để khôi phục đăng nhập

- Người dùng bật nhầm reCAPTCHA; widget Google báo tên miền không hợp lệ cho khóa trang web. Theo yêu cầu trực tiếp, đổi duy nhất option production `status_captcha` từ `1` sang `0` bằng prepared statement trong transaction, sao lưu giá trị cũ ngoài webroot trước khi đổi. Không sửa source, site key/secret key, SMTP, mật khẩu, dữ liệu tài khoản hay số dư.
- Kiểm tra HTTPS thật 5/5 đạt: login trả 200, widget CAPTCHA không xuất hiện, biến frontend false, backend không còn yêu cầu CAPTCHA, POST thiếu CSRF vẫn bị chặn. Không dùng mật khẩu thật để đăng nhập thử. Xóa helper chỉnh option trên VPS sau khi xác minh; người dùng tải lại trang đăng nhập để dùng cấu hình mới.

## 2026-10-07 13:54 (Asia/Saigon): Kiểm tra SMTP thật sau khi người dùng lưu cấu hình

- SMTP production đã bật và có đủ trường cấu hình. Theo địa chỉ nhận được người dùng xác nhận, thử gửi đúng một email kiểm tra không có mật khẩu/token bằng PHPMailer và cấu hình đã lưu; máy chủ không chấp nhận, chưa có email gửi thành công.
- Thông báo ban đầu của transport chỉ nói không kết nối được. Probe TCP 587 và STARTTLS không xác thực đều thành công, chứng chỉ được xác minh với CA đã cấu hình. Probe xác thực riêng, không gửi email, xác nhận Gmail từ chối thông tin đăng nhập (535). Cần người dùng kiểm tra hoặc tạo lại mật khẩu ứng dụng Google của đúng email SMTP; không tắt xác thực TLS hay đổi cấu hình tự động.
- Script chẩn đoán nằm ngoài webroot, chỉ xuất boolean/nhóm lỗi, không in hoặc lưu SMTP password/token/debug transcript. Đã xóa hai helper PHP tạm trên VPS; giữ báo cáo kết quả không chứa secret trong thư mục private. Không đổi dữ liệu người dùng/số dư hoặc mã nguồn chạy production.

## 2026-10-07 13:43 (Asia/Saigon): Đối soát admin, OAuth/email và cron VPS

- Thêm màn `/cpanel/vps/reconciliation`: lọc trạng thái/tài khoản, phân trang chung, popup đối soát và lịch sử người xử lý/căn cứ. Chỉ admin với CSRF hợp lệ được xử lý đơn chờ ít nhất 2 phút. Phải xác nhận kết quả; hoàn tiền cần xác nhận dịch vụ/yêu cầu phía provider đã hủy hoặc từ chối. Ví, hóa đơn, dịch vụ và audit cập nhật trong cùng transaction; gửi lại không xử lý tiền hoặc tạo dịch vụ lần hai. Đơn cũ thiếu ngữ cảnh không được tự xác nhận thành công.
- Checkout lưu ngữ cảnh khôi phục không chứa mật khẩu; demo allocation liên kết operation key duy nhất. Khôi phục mua không tạo cấp phát mới; đối soát gia hạn/nâng cấp kiểm tra chủ sở hữu, nguồn provider và giá trị trước thao tác. Hoàn nâng cấp/gia hạn demo khôi phục trạng thái trước đó. Migration `20261007_vps_reconciliation.sql` chỉ bổ sung cột/bảng/index, thêm khóa duy nhất provider/remote ID, không xóa dữ liệu hay cascade lịch sử. Thay khung rỗng nét đứt dưới chu kỳ bằng đường phân cách mảnh.
- Google bắt buộc email đã được Google xác minh, state đúng, kiểm tra token sau khi cài vào client; tra tài khoản theo provider ID ổn định, không tự liên kết email trùng. Giữ kiểm tra tài khoản bị khóa và 2FA cho tài khoản Google hiện có. Reset mật khẩu dùng digest, cập nhật có điều kiện, giới hạn 5 phút, link một lần có hạn 60 phút; phản hồi không tiết lộ email tồn tại, gửi lỗi chỉ thu hồi đúng digest. Mail render local, escape nội dung, không self-fetch template hay ảnh theo dõi. Không chuyển sang JWT.
- Cron dùng khóa chung với checkout, kiểm tra lại hạn/trạng thái và bỏ qua đơn chờ đối soát. ID demo âm ánh xạ đúng allocation/chủ sở hữu. Dry-run chỉ đọc, không gọi provider/ghi log/gửi mail/cập nhật dịch vụ. Tác vụ Windows chạy SYSTEM, chống chồng phiên, có timeout và bỏ qua bảo trì. Đã cài `VynxVpsExpireEvery10Min` hoạt động mỗi 10 phút; `VynxVpsRemoveHourly` đăng ký ở trạng thái DISABLED từ đầu, chờ người dùng xác nhận việc hủy sau 7 ngày. Một lần chạy expiry thật kết thúc mã 0, có 0 ứng viên nên không thay đổi dịch vụ.
- Kiểm thử đạt: checkout core 41; HTTP provider giả 23; HTTP demo/đối soát 41; AUTH 37; Google/email 14; SMTP giả 6; cron lifecycle 10; Playwright mua/gia hạn/nâng cấp demo 8 và admin đối soát 4 trên desktop/mobile. Không tràn ngang ở 390px và không lỗi JavaScript chưa xử lý trong các luồng đã thử. Test riêng financial thiếu biến môi trường nên không chạy; migration mới đã thử và chạy lại trên bản sao production riêng. Database/server thử đã dừng và dọn riêng; không thử giao dịch có trừ ví hoặc gửi lại webhook ngân hàng thật.
- Triển khai 20 file có allowlist và SHA-256; PHP 8.2 lint trên VPS, config.php không đổi. Dừng public/PHP và chờ request cũ trước migration; source/config backup ở `C:/Sites/VynxCloud-secrets/followup-20261007-1330/source-before.zip`, backup cuối DB ở `C:/Sites/VynxCloud-secrets/followup-20261007-1330/database-before-apply-20261007-064044.sql`. Đối chiếu tất cả cột cũ của 36 bảng trước/sau bằng SHA-256: giữ nguyên dữ liệu, gồm 3 users. Không nhập đè schema, không reset database, không commit/push. HTTPS smoke 6/6; đối soát/asset/OAuth initiation/divider 5/5; runtime schema/dry-run 4/4 đạt.
- Giới hạn bên ngoài: user cho phép gửi đúng một email thử tới `hungnguyen05505@gmail.com`, nhưng SMTP production chưa cấu hình đầy đủ nên KHÔNG gửi email nào; chưa xác minh SMTP accepted hay hộp thư nhận. Server có Google credentials và tạo đúng OAuth state/callback `https://vynxcloud.me/login/google`; chưa đăng nhập Google thật hoặc xác minh callback qua Google. Chưa tích hợp nhà cung cấp VPS thật theo yêu cầu để sau; không tạo máy chủ/SSH thật.

## 2026-10-07 12:58 (Asia/Saigon): Triển khai VPS mô phỏng và nâng bảo mật, giữ dữ liệu server

- Theo xác nhận của người dùng: bật chế độ VPS demo thực tế của ứng dụng, không dùng provider fixture trong production. Ba gói demo có IP mẫu 192.0.2.*, ID cấp phát âm, trạng thái lưu trong database; mua/gia hạn/nâng cấp vẫn sử dụng số dư ví và sổ checkout hiện có. Có nhãn mô phỏng tại danh mục, đơn hàng, lịch sử, dashboard, admin và email; mua cần xác nhận rõ không có máy chủ thật hoặc SSH.
- Admin cấu hình chọn Live/Demo, chỉnh giá/CPU/RAM/disk/trạng thái ba gói demo, dùng CSRF, truy vấn có tham số và lưu transaction. Token API không hiển thị, để trống giữ token cũ. Dịch vụ cũ có nguồn live mặc định; gia hạn/nâng cấp/điều khiển dùng nguồn đã lưu của từng dịch vụ. Admin/cron hủy dịch vụ giữ hàng lịch sử thay vì xóa; cron chạy qua CLI, chỉ cập nhật sau khi provider xác nhận. Sửa chữ khó đọc của trang đặt VPS trong giao diện tối.
- Kiểm thử đạt: checkout HTTP cũ23/23; HTTP bằng provider demo thật22/22 gồm cấu hình admin và khóa/hủy/giữ lịch sử; Playwright Edge demo8/8 desktop1440px/mobile390px, không lỗi JavaScript; cấu hình demo11/11; các bộ AUTH, migration AUTH, admin password, TLS, SePay, checkout/đồng thời, lọc ngân hàng và lịch sử nạp đều đạt. Financial test standalone thiếu biến môi trường nên không chạy; thay bằng thực thi cả bốn migration với native MariaDB trên bản sao database production đã restore thành công.
- Backup production và thử migration trên DB tạm trước, sau đó dừng public listener, chờ30 giây cho request cũ kết thúc, dừng PHP và backup cuối tại `C:/Sites/VynxCloud-secrets/db-migration-backups/vynx-final-before-rollout-20261007-055616.sql`. Backup source/config tại `C:/Sites/VynxCloud-secrets/vps-source-before-20261007-055005.zip`. Chỉ áp dụng bốn migration, không nhập dump hay reset DB thật. Đối chiếu SHA-256 nội dung toàn bộ cột cũ của33 bảng trước/sau: giữ nguyên3 users,4 hóa đơn ngân hàng,4 log số dư và các dữ liệu diễn đàn/ticket/hosting khác. Options chỉ thêm/đổi khóa mode; thêm ba gói demo, giữ10 gói cũ.
- Triển khai có allowlist/hashes cho46 file PHP, lint PHP8.2 trên server và xác nhận config.php không đổi. Đã mở lại task VynxCloudPHP/VynxCloudCaddy, kiểm tra HTTPS/login/CSRF/webhook thiếu chữ ký5/5 và provider/schema5/5. Không thử đơn có trừ ví trên tài khoản thật, không gửi lại giao dịch ngân hàng thật. Toàn bộ test server tạm đã dừng/dọn; ảnh test ở `C:/Users/PC/.codex/private/vynx-demo-qa-final`. Không commit/push, không đưa config/dump/secret lên Git. Chưa xác minh email/OAuth/API nhà cung cấp thật; phiên đăng nhập cũ không được theo dõi có thể phải đăng nhập lại.

## 2026-10-07 12:25 (Asia/Saigon): Kiểm thử checkout bằng API giả lập

- Theo yêu cầu người dùng, thêm `tests/checkout-http.php`, bộ fixture riêng và `tests/checkout-browser.cjs`. Dùng bootstrap/controller/view thật trong bản sao source, schema không có dữ liệu và tài khoản giả; không nạp config thật, không sao chép database ứng dụng hay secret. Chỉ thay provider trong thư mục tạm bằng lớp không có khả năng gọi mạng. Dùng session.save_path riêng; server chỉ bind loopback, có danh sách route cho phép và guard tên database/thư mục khi dọn.
- 23/23 test HTTP đạt: đăng nhập 9 tài khoản giả, CSRF, chính sách, quyền sở hữu, giá mua/gia hạn/nâng cấp, lưu VPS/hóa đơn, gửi trùng, thiếu tiền, hoàn tiền giữ khoản nạp xen giữa, timeout giữ tiền/chặn mã mới, API thành công nhưng lưu DB thất bại, lịch sử và dashboard VPS.
- 11/11 kiểm tra trình duyệt Edge bằng Playwright đạt: đăng nhập, mua qua nút thật, popup thành công/lỗi, xem lịch sử, modal gia hạn/nâng cấp, đối chiếu số dư/tài nguyên/hạn, màn hình đặt VPS 390px không tràn ngang, từ chối/timeout và không gọi API/trừ tiền lại sau timeout. Không có lỗi JavaScript chưa xử lý. Giữ 8 ảnh và result.json ngoài Git tại `C:/Users/PC/.codex/private/vynx-checkout-qa`.
- Đã dừng server mô phỏng và xóa riêng database/thư mục tạm. Các lần dựng fixture thiếu User-Agent/asset/nhãn chu kỳ/độ dài IV được sửa trong bộ test, không thay đổi nghiệp vụ ứng dụng. Chưa xác minh API/TLS/email thật; giao diện tối của trang đặt VPS có chữ khó đọc, chưa sửa CSS trong đợt test này. Hướng dẫn triển khai tiếng Việt đã cập nhật phạm vi kiểm thử và trạng thái migration local.

## 2026-10-07 11:57 (Asia/Saigon): Sửa lỗi CSRF đăng nhập local

- Ảnh lỗi tại `vynx.local/login` xác nhận session không có `csrf_token`. Bootstrap hủy phiên đăng nhập cũ/không hợp lệ nhưng không khởi tạo phiên ẩn danh mới, khiến token do trang login tạo ra không được lưu giữa các request.
- Bổ sung hàm thay phiên không hợp lệ bằng phiên ẩn danh đang hoạt động, không giữ thông tin đăng nhập cũ. Controller login kiểm tra token kiểu chuỗi, không rỗng và dùng `hash_equals`; token thiếu/sai vẫn bị chặn, trả thông báo tiếng Việt thay vì warning kèm đường dẫn máy chủ.
- Sao lưu đầy đủ database local ra ngoài webroot/Git tại `C:/Users/PC/.codex/backups/vynx/local-before-auth-20261007-065613-9827bed8.sql` (75.598 byte), kiểm tra bản sao bằng SHA-256 rồi chỉ áp dụng migration cộng thêm `20261007_auth_security_sessions.sql`. Đối chiếu toàn bộ cột cũ trước/sau: dữ liệu của 33 bảng, gồm 2 tài khoản, giữ nguyên. Không đổi mật khẩu, không nhập đè database, không chạy migration tài chính/VPS hay triển khai production.
- 37 kiểm thử xác thực và 4 kiểm thử migration trên database tạm đều đạt. Kiểm tra HTTP thật tại local bằng phiên cũ không được theo dõi: GET login trả 200, token CSRF giữ được qua POST và đi tới kiểm tra form; POST thiếu token bị từ chối bằng JSON sạch. Chưa dùng mật khẩu thật để đăng nhập; người dùng cần tải lại trang rồi thử tài khoản của mình.

## 2026-10-07: Việt hóa hướng dẫn triển khai

- Chuyển toàn bộ `notes/VPS_CHECKOUT_ROLLOUT.md` sang tiếng Việt có dấu, giải thích migration, trạng thái giữ tiền và đối soát bằng ngôn ngữ dễ đọc.
- Giữ nguyên tên file, lệnh, SQL, thứ tự migration, các cảnh báo sao lưu và giới hạn kiểm thử. Chỉ sửa tài liệu; không thay đổi code, database hoặc VPS.

## 2026-10-07 11:23 (Asia/Saigon): Main Payment Security And Admin Filters

- Main implemented its assigned scope while the AUTH and financial migration support sessions work independently in the same dirty Vynx checkout. Preserved unrelated edits; no commit/push, deployment, live schema change, payment replay or actual provider order was performed.
- Added DB transaction callback support with rollback-on-error and no reconnect during an active transaction. VPS buy/renew/upgrade now reserve current funds atomically with a balance log, unpaid invoice and durable vps_checkout journal. Successful fulfillment and paid invoice commit together; explicit provider rejection refunds only the reserved amount to the current balance and cancels the invoice. Unknown responses and local write failures hold funds for reviewed reconciliation, never automatically refund/reissue a possibly successful remote order.
- Added per-account checkout serialization, persistent retry identity, nonnegative integer resource/10GB disk-step validation, integer/amount bounds, nontransactional-table refusal, restricted journal foreign keys and a separate additive checkout migration. Existing financial pricing formulas are retained, with consistent whole-VND debit/invoice normalization. Migration must precede rollout; live application databases have NOT been migrated.
- SePay now uses an independently testable transactional credit service that checks every financial write, preserves existing debt/promotion rules, keeps ledger values aligned with the actual credited balance, and rolls back invoice/credit if logging fails. Transaction identity is stable and rejects malformed/overlong values instead of stripping, truncating or randomizing them. Existing signature/account/memo checks remain intact.
- Provider VPS/agency/WHM clients verify certificates and hostnames and reject non-HTTPS URLs; provider timeouts/invalid/uncertain HTTP replies are separated from explicit rejection. Bank admin filters use prepared parameters, SQL aggregate summaries, joined usernames, escaped output, correct Vietnam Unix date ranges and shared pagination with page-size-aware offsets. Existing console pagination/history and QR notification tests pass.
- Verified main checkout integration on a disposable synthetic MariaDB database with real concurrent purchase/SePay workers, retries, refund after bank credit, failure rollback, timeout hold, debt/promotion, invalid resources and migration rerun. Focused main tests and PHP lint pass. No live provider/CA validation or browser visual verification yet. Rollout/reconciliation/rollback limitations are recorded in notes/VPS_CHECKOUT_ROLLOUT.md; AUTH/database support results remain under main review.
- Main integrated both admin create/change-password paths with the modern raw-password hash service, prepared writes, per-form CSRF and atomic password/reset-link invalidation plus authentication revocation. Blank optional passwords do not change hashes or revoke sessions; tests cover validation, write failure and token revocation. Existing manual balance adjustment handlers are not claimed as fully audited by this auth integration.
- Main independently reran the support financial migration integration on a new random disposable database: pass after fail-closed raw transaction-length/collation checks, schema guards and no-op engine fixes. Auth logic (32 checks) and additive migration (4 checks) pass after fixing digest-as-legacy-cookie replay and refusing untracked legacy PHP sessions. Existing accounts still log in, but pre-rollout PHP sessions without a tracked device record must sign in again. Additional single-use reset-link/password-change race review was sent to the AUTH support session and remains a release gate.
- Final AUTH integration review: support implemented locked single-use reset consumption and compare-and-swap password changes with transactional authentication revocation. Main independently reran 35 AUTH unit checks and 4 disposable migration checks: pass. Main also clears outstanding reset-link/OTP fields during authenticated password change. These checks do not substitute for live OAuth/email, browser flows, provider sandbox tests or production schema/CA preflight; release gates remain documented and no production deployment was performed.

## 2026-10-06 14:20 (Asia/Saigon): Automatic Local Database SSH Tunnel

- Replaced the owner's verified manual localhost SSH forward with the local Windows scheduled task VynxDatabaseTunnel. It runs hidden under the current user's limited interactive token at Windows logon, using the existing digital-shop SSH alias/key and normal host-key verification. No password is stored and no public database endpoint/firewall rule is added. VPS phpMyAdmin already runs independently in its existing background startup task.
- Private scripts are stored under C:/Users/PC/.codex/private/vynx-sepay/database-tunnel with restricted user/SYSTEM/Administrators ACLs, outside Git. A single-instance supervisor binds only 127.0.0.1:18089, enables batch mode, connect timeout, exit-on-forward failure and SSH keepalives, and reconnects with bounded 10-60 second backoff. Unrelated port listeners are never stopped or replaced; only the exact pre-existing manual digital-shop forward was transitioned during setup.
- Verified task state Running, hidden action, current-user logon trigger, managed loopback listener and phpMyAdmin HTTP 200. Stopped only the newly managed SSH child as a reconnect test: the supervisor automatically created a replacement listener and restored HTTP 200 without manually restarting Task Scheduler. Windows reboot/logon has not been physically exercised. No database credentials, grants, records, source business logic or VPS services were changed.

## 2026-10-06 14:09 (Asia/Saigon): Synchronize Owner's New Database Account

- Owner changed the database username/password in production config.php and chose to retain those new credentials. Read-only verification found MariaDB error 1045 and the previous phpMyAdmin user allow rule no longer matched; changing application configuration alone had not created the account in MariaDB.
- Authenticated with the native MariaDB administrative client on the VPS. Validated the target database/account, confirmed the localhost target account did not already exist, and refused overwriting an existing account. Created only the new localhost account with native password authentication using the password already in config.php; granted privileges only on the existing Vynx database, with no global privileges or grant option. Preserved the original database account and left the owner's config.php unchanged.
- Backed up the private phpMyAdmin configuration and updated only its allowed login account/database scope. Passwords and authentication hashes were not printed, passed as CLI arguments, copied into source/Git, or embedded in the URL; the SQL used the native password hash via private process stdin.
- Verified the configured account connects successfully and can see all 33 tables. Actual phpMyAdmin cookie login and a read-only database structure request succeed. A full SQL export with the new account succeeds and its private temporary files are cleaned. Production landing returns HTTP 200 without visible PHP/database errors. No payment replay, wallet change, application data edit, database import or database/service restart was performed.

## 2026-10-06 13:56 (Asia/Saigon): Private phpMyAdmin And Dashboard Link

- Installed official phpMyAdmin 5.2.3 outside the Vynx source/webroot after matching the publisher's SHA256. A separate Caddy listener binds only 127.0.0.1:18089 and a dedicated PHP FastCGI process binds only 127.0.0.1:18090. Neither existing Caddy configuration nor the public web/PHP tasks were changed; no new public firewall rule was added.
- Registered a separate startup task, VynxDatabaseAdmin, under limited LOCAL SERVICE with restricted installation/runtime ACLs and restart settings. Sodium is enabled only for this PHP process. Cookie login requires the existing database account/password, disallows root, empty passwords and arbitrary servers, and restricts the login rule/database listing to the application's database account. No database password is copied into phpMyAdmin config, Git or URL.
- Private Caddy blocks configuration, setup, library/template/vendor, dotfile and auxiliary-document paths. phpMyAdmin framing is disabled; session cookies expire after 15 minutes of configured lifetime and secrets/session/temp files are outside the public application. The official package and generated secret remain private.
- Added a Dashboard link from saved database_admin_url and an editable URL field in Admin Settings > Connections. Empty/invalid values hide the link; validation permits HTTPS or HTTP loopback only, rejects embedded credentials and unsafe schemes, and escapes the output with noopener/noreferrer. Existing prepared admin/CSRF settings saves remain in use. Only the new database_admin_url setting was initialized on production, with a private backup.
- Deployed four reviewed source files with checksum guards and an off-webroot backup. PHP lint, database URL validation/wiring, existing settings and SQL export tests pass locally/on VPS. A real cookie login and read-only database structure request succeeded; no SQL edits/imports, payment changes, credential changes or privilege grants were performed.
- Tested an SSH local forward: local http://127.0.0.1:18089/ returns 200; direct VPS IP port access times out and both new server listeners are verified loopback-only. Production landing remains 200. The temporary verification tunnel is closed after testing; the owner opens one with ssh -N -L 127.0.0.1:18089:127.0.0.1:18089 digital-shop before using the Dashboard link. Browser authorization remains unavailable, so live desktop/mobile visual interaction is unverified.

## 2026-10-06 13:38 (Asia/Saigon): Bank Notice Cleanup And Full SQL Export

- Removed only the exact stray bank_notice value containing sdsfdsfdsfs from production settings, after saving a private backup outside the webroot. Published settings still render authored content unchanged; no hardcoded replacement was added.
- Added the full SQL export button to Admin Dashboard and POST /cpanel/database/export in Apache and the Windows router. Export requires an active admin, CSRF token and explicit confirmation, with a 60-second session cooldown and database advisory lock against concurrent exports.
- Native MariaDB/MySQL dump includes schema, rows, triggers, routines and events. InnoDB-only databases use a transaction; mixed engines use database-scoped table read locks. Production has 33 tables, including one MyISAM table; no engine conversion or global database privilege changes were made.
- Completed dumps and process logs stay in random temporary directories outside the webroot and are cleaned after download or failure. The database password is passed only in the child process environment, not command arguments. Full SQL files are ignored by Git. The download warns that database contents may include private user, transaction and integration data.
- Removed only MariaDB's new sandbox opening directive when streaming, preserving the SQL while allowing older XAMPP clients to import it. Actual production export imported successfully into an isolated temporary local database: all 33 tables and 253 rows matched table/row counts; the temporary database was removed. Existing local databases, wallet balances, payment handlers and production configuration were not changed.
- Focused PHP/JavaScript export tests and syntax checks passed locally and on the VPS. Anonymous live GET is rejected with 405 and anonymous POST with 403. Deployment used source checksum guards and an off-webroot backup. Live browser interaction and desktop/mobile visual checks remain unverified because browser authorization is unavailable.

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
- 2026-10-10 08:32 (Asia/Saigon): Added landing-page sales sections inspired by Cloud VPS provider patterns: shared infrastructure cards, two extra Vynx benefit cards, VPS comparison cards, and expanded customer FAQ. Scoped changes to `frontend/pages/landing/index.php` and `frontend/public/assets/css/landing.css`; PHP lint passes with XAMPP PHP.
- 2026-10-10 08:32 (Asia/Saigon): Generated and added custom WebP landing visuals for Vynx: operations showcase, data center card, and support console card. Updated the visual showcase section to use project-local assets under `frontend/public/assets/images/landing/` instead of third-party imagery.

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


## 2026-10-10 21:07 (Asia/Saigon): Vietnam Infrastructure Map Asset Pack

- Created an independent editable asset pack under `frontend/public/assets/infrastructure/` for the future Vynx Vietnam cloud infrastructure landing section.
- Added separated map, glow, server/data-center markers, callout backgrounds, connector path templates, node effects, optional grid background, contact sheet and composite preview. No production landing page, route, controller, database or business logic was changed.
- Assets follow the current Vynx landing theme colors (`#111113`, `#18181b`, `#2b2b30`, `#fb7185`, `#f43f5e`, `#58cc02`). SVG validation passed for 28 files; PNG alpha transparency validation passed for 6 files.

- 21:11 Asia/Saigon: Rebuilt `vietnam-map.svg`, `vietnam-map-glow.svg`, and `vietnam-map.png` from detailed geoBoundaries Viet Nam ADM0 data so the coastline, islands and border edges are much closer to a real Vietnam map. Validation still passes.

## 2026-10-10 21:28 (Asia/Saigon): Landing Header Clock And Location Bar

- Removed the large contact/map section at the end of the landing page, including its unused embedded-map variable and presentation styles. The final CTA now follows the FAQ directly; routes, support chat and ticket behavior are unchanged.
- Added a compact utility bar above the marketing navigation. It shows the current Vietnamese date and a real-time clock updated every second in the `Asia/Ho_Chi_Minh` timezone.
- Reused the existing Google Maps destination from the landing source and exposed it as the clickable location label `Thuận Giao, Thuận An, Bình Dương`; no browser geolocation permission or new external map request is required for page rendering.
- Added responsive behavior: desktop shows full date/time and location; narrow mobile hides the date, keeps the live time and truncates the location label when necessary. The bar uses existing landing Light/Dark tokens and accessible focus states.
- Changed files: `frontend/pages/landing/index.php`, `frontend/layouts/landing/header.php`, `frontend/public/assets/css/landing.css`, `frontend/public/assets/css/landing-v2.css`, and `frontend/public/assets/js/landing.js`.
- Verification: affected PHP files pass XAMPP PHP lint; `landing.js` passes `node --check`; landing regression tests pass 17/17; live desktop, dark mode and 320px mobile previews show no horizontal overflow or browser console errors. The Playwright test runner could not start because the local `playwright` module is not installed, so visual checks were completed through the in-app browser instead. No deploy, commit, push, database write or production change was performed.

## 2026-10-10 21:29 (Asia/Saigon): Landing Legacy Notice Cleanup

- Hid the old `notice_home` value `Hệ thống giải captcha tự động` on the landing page hero area while keeping future Admin-configured home notices renderable. No database, route, header, footer or business logic was changed.
- PHP lint passed for `frontend/pages/landing/index.php` using XAMPP PHP.


## 2026-10-10 21:39 (Asia/Saigon): Interactive Infrastructure Map Preview

- Built an independent preview page at `infrastructure-map-preview.html` for the Vynx infrastructure map section. It uses real separated assets/components for the Vietnam map, markers, SVG connector paths, HTML callouts, info cards, feature items and grid background; it is not a flattened poster image.
- Added `frontend/public/assets/css/infrastructure-map-preview.css` and `frontend/public/assets/js/infrastructure-map-preview.js` for reveal animation, marker/card/callout synchronization, hover and tap interactions, active connector highlighting, pulse effects and reduced-motion support.
- Added missing asset variants under `frontend/public/assets/infrastructure/`: `map/vietnam-map-fill.svg`, `map/vietnam-map-outline.svg`, `markers/server-cluster-medium.svg`, and `markers/server-cluster-medium.png`. Existing landing page production was not integrated or changed.
- Verification: SVG/XML parse passed for the new map/marker assets; `node --check` passed for the preview JavaScript. Browser preview at `http://localhost/vynx_v1.1.0/infrastructure-map-preview.html` has no console errors. Breakpoint checks for 360, 390, 768, 1024, 1366, 1440 and 1920 widths reported no horizontal overflow and kept 4 markers + 6 cards available.

## 2026-10-10 21:50 (Asia/Saigon): Infrastructure Map Preview Refinement

- Refined the standalone infrastructure map preview toward a more restrained dark SaaS section: smaller markers, tighter callouts, shorter elbow connectors, reduced glow, lighter shadows and sharper card radii.
- Removed visible `demo` wording from the preview copy. The section now describes map locations as illustrative once in the main paragraph instead of repeating prototype labels in each card.
- Reduced the large oval bases inside the active, small-cluster and large-cluster marker SVG assets. The two non-geographic cards now render as static feature cards so only map locations synchronize with markers/callouts.
- Verification: `node --check frontend/public/assets/js/infrastructure-map-preview.js` passed; edited marker SVG files parse as XML; browser DOM check confirms no visible `demo` text, 4 markers, 4 callouts, 4 interactive location cards, 2 static feature cards and no horizontal overflow at the checked desktop viewport.

## 2026-10-10 21:55 (Asia/Saigon): Infrastructure Map Reference Layout Pass

- Adjusted the standalone infrastructure map preview to follow the provided CloudZone-style reference more closely without copying its brand/colors: larger vertical Vietnam map, smaller server clusters, flatter technical callouts and shorter orthogonal connector paths.
- Reworked map callouts from glass-like cards into compact annotation labels with a small Vynx-colored title bar and separate description text underneath. Marker positions now sit closer to the intended North, Central, South and Bình Dương regions.
- Tightened the right information grid for desktop fit: smaller heading, two-column card grid, consistent card heights, reduced radius/shadow and one active location card at a time.
- Verification: browser preview at `http://localhost/vynx_v1.1.0/infrastructure-map-preview.html?v=reference-layout-20261010b` shows no horizontal overflow at the checked desktop viewport, the heading fits the viewport, 4 callouts and 4 markers remain available, and `node --check frontend/public/assets/js/infrastructure-map-preview.js` passed. No production landing integration, backend change, deploy or commit was performed.

## 2026-10-10 22:02 (Asia/Saigon): Infrastructure Map Recolor And Motion Pass

- Recolored the standalone infrastructure map preview assets toward the existing Vynx palette instead of the blue reference palette: darker rose map fill, Vynx pink outlines/connectors/labels and adjusted server marker tones.
- Added independent marker motion without changing layout: one-time pulse rings when markers appear, subtle status-light blinking, active marker highlight and active connector brightness animation.
- Kept the section as real UI/SVG overlays rather than a flattened image. The reference image was used only for composition/color direction; no third-party map artwork or data-center branding was copied into the preview.
- Verification: `node --check frontend/public/assets/js/infrastructure-map-preview.js` passed; edited map/marker SVG files parse as XML; browser preview at `http://localhost/vynx_v1.1.0/infrastructure-map-preview.html?v=recolor-animation-20261010a` shows 4 markers, 4 status signals, 4 connectors, active connector in Vynx pink, visible marker/signal animation and no horizontal overflow at the checked desktop viewport. No landing integration, backend change, deploy or commit was performed.
## 2026-10-13 22:54 (Asia/Saigon): Profile Gate And Public Profile

- Added profile-completion rules for checkout: VPS, Hosting and Cronjob purchases now require full name, email, phone, CCCD, contact address and permanent address before payment can continue.
- Added `address`, `permanent_address` and `profile_visibility` to the user schema, runtime schema guard and migration SQL so existing local databases can self-update when the app starts.
- Updated registration and account profile forms to collect/save the new address fields and let users switch their public profile between public/private.
- Added `/user/{id}` and `/profile/{id}` public profile routes with a safe public view that hides email, phone, CCCD, address, balance and order history.
- Linked forum authors, comments, online users, forum chat messages and ticket reply sender names to the public profile when a real user id is available. PHP lint passed for edited PHP files and `node --check` passed for `forum.js`.

## 2026-10-13 23:08 (Asia/Saigon): Minimal Public Profile UI

- Simplified the public profile stylesheet to match a cleaner console-style profile card: white surface, light border, smaller avatar, tighter badges and compact stat cards.
- Removed colorful radial gradients, glow blobs, heavy shadows and oversized hero typography from the public profile page. Existing public/private behavior and hidden sensitive fields are unchanged.
- Verification: `C:\xampp\php\php.exe -l frontend\pages\public-profile.php` passed.

## 2026-10-14: Thu gọn header quản trị

- Bỏ nút sáng/tối khỏi sidebar; cụm đầu sidebar chỉ còn logo/chức vụ và nút đóng menu trên mobile. Nút đóng không còn bị inline style ép hiện trên desktop.
- Đưa nút sáng/tối sang header chính sau Đơn hàng/Trang chủ. Giữ một nút âm thanh tại header; script không tự tạo thêm khi template đã cung cấp nút. Hành vi sinh nút cho trang không có sẵn control vẫn giữ nguyên.
- Chuẩn hóa nút icon 36px, gap giữa nhóm và nhãn responsive: màn hình hẹp thu gọn các nút về icon, thống kê header chỉ hiện khi đủ rộng. Không đổi cách tính tiền, quyền hay nghiệp vụ.
- Kiểm thử isolated `tests/checkout-http.php --demo --server-metrics-only --browser`: 16/16. Xác nhận một nút sound, không có theme/sound trong sidebar, sound/theme toggle hoạt động; logo/chức vụ và toolbar không tràn/chồng ở 1440/768/390/320px, cả sáng/tối. Đã xem screenshot desktop/mobile; PHP lint, JS syntax và `git diff --check` qua. Database tạm đã dọn, không sửa database production. Chưa commit/deploy.

## 2026-10-14: Phòng riêng admin và bộ nhớ Meow-AI

- Phân công Main-Em Mây làm hội thoại/giao diện/tích hợp; Em Mây-SP làm RBAC; Main-Chat-BotZalo làm bộ nhớ Meow. Không sửa LittleCloud/ZALO/forum và không thay persona Gemini.
- Main thêm tab đang mở/lưu trữ, đổi tên, khôi phục, xóa có xác nhận; backend kiểm tra chủ phòng trên mọi thao tác. Avatar/khung/tên và link hồ sơ lấy từ tài khoản admin/bot thật, chỉ trả trường hiển thị.
- Tạo hàng đợi `vynx_ai_memory_jobs` chỉ chứa metadata. Archive sync snapshot; restore/delete thu hồi. Allowlist owner+ID+revision lấy từ DB mỗi lượt chat chặn phòng đã xóa khỏi recall ngay khi remote offline. Có retry mỗi 60 giây khi trang mở và worker CLI để scheduler dùng.
- Migration additive chạy lặp được, đã tạo bảng mới trên database local `tvpslitecom_123`; không reset/import dữ liệu, không chạy trên server. Script migration bắt buộc xác nhận đúng tên database.
- Kiểm thử main đạt `tests/meow-ai.php` 48/48, HTTP `--private-rooms-only` 37/37, `tests/admin-rbac.php` 9/9, `tests/ai-finance.php` 78/78, `tests/support-ai-rbac.php` 8/8; hồi quy đổi mật khẩu admin cũng qua. Bộ nhớ/policy/API Meow được main chạy độc lập: 43/43 fixture tests. PHP lint cuối 57/57, JS syntax và `git diff --check` qua.
- Lượt HTTP/browser đầy đủ trước đạt 126/127 và phát hiện race trạng thái UI. Main khóa thao tác khi tải phòng, loại phòng khỏi danh sách ngay khi backend xác nhận archive/restore/delete, và sửa fixture thiếu option bật bot. Lượt browser độc lập cuối `--demo --meow-ui-only` đạt 1/1 toàn luồng: sáng/tối ở 1440/768/390/320px, Enter/Shift+Enter, chống gửi trùng, clipboard/XSS, draft khi lỗi, reload, danh tính, archive/restore/delete, Console/profile bot, chặn tự chat và logout. Database tạm đã được dọn; không gọi model thật.
- Hoàn thiện RBAC: ca trực tính cả Admin tối cao/SP-Admin/Staff hợp lệ, chặn user khóa/thu hồi quyền trong service; worker tài chính ngoài ca không chạy khi người có quyền đang trực. Các trang hosting/ticket/notification không còn bỏ qua role mới ở điểm đã rà; cấu hình WHM chỉ Admin tối cao được đổi, người chỉ xem không nhận mật khẩu. `admin_user_save` thiếu actor bị chặn ngoài CLI.
- README bổ sung bảng role, sơ đồ luồng bộ nhớ riêng, migration/worker và mốc công việc local 14/10. Ghi rõ chưa cài proxy/worker production, chưa test model thật; không thay persona hay tự bật policy tài chính. Screenshot fixture ở `C:/Users/PC/AppData/Local/Temp/vynx-meow-ai-browser`.
- Tài liệu tiếng Việt: `notes/MEOW_PHONG_RIENG.md`, bàn giao RBAC `notes/RBAC_HANDOFF.md`, bộ nhớ `E:/Meow-AI/notes/VYNX_MEMORY_HANDOFF.md`. Chưa commit/deploy; khi deploy phải cập nhật hai service cùng contract và chỉ mở endpoint memory server-to-server cần thiết.
## 2026-10-13 23:17 (Asia/Saigon): Own Profile Routing

- Added a shared profile URL helper so links to the current logged-in user open `/customer/profile`, while links to other users keep opening the public profile page.
- Updated forum posts, comments, online users, forum chat messages, customer ticket replies, admin ticket replies and realtime JS-rendered messages to use the same own-profile/public-profile routing behavior.
- Added a guard on the public profile page so opening `/user/{own_id}` or `/profile/{own_id}` redirects to the private account profile. Other users still see only the safe public profile view.
- Verification: PHP lint passed for the edited profile/forum/ticket files, and `node --check frontend\public\assets\js\forum.js` passed.

## 2026-10-13 23:25 (Asia/Saigon): Visible Public Profile Toggle

- Moved the public/private profile control into the visible "Thông tin cơ bản" card on the account profile page, next to the "Hồ sơ công khai" row.
- Kept the existing update endpoint and save button behavior: changing the dropdown is saved through the current "Lưu thay đổi" profile form.
- Added compact responsive styling so the control stacks cleanly on mobile. PHP lint passed for `frontend\pages\account\index.php`.

## 2026-10-13 23:34 (Asia/Saigon): Avatar Frame Alignment

- Standardized framed avatar rendering across public profile, forum, online user list, realtime forum comments and support/admin ticket chat.
- Added `has-avatar-frame` markers where a frame exists, then prevented those avatars from being clipped into an extra circle or overlaid with offset frame sizing. The avatar and APNG/PNG frame now share the same visual canvas, closer to the private profile editor preview.
- Verification: PHP lint passed for edited public profile/forum/ticket views, and `node --check frontend\public\assets\js\forum.js` passed.

## 2026-10-13 23:41 (Asia/Saigon): Public Profile Dark Mode

- Updated the public profile stylesheet to use the shared Vynx theme tokens for background, card, text, border, muted text and primary accent colors.
- Removed fixed light-only surfaces from the public profile page so dark mode no longer shows a large white content block above a dark empty area. The page now fills the available console height with the active theme background.
- Verification: `C:\xampp\php\php.exe -l frontend\pages\public-profile.php` passed.
## 2026-10-24 — Đã commit, push và deploy landing

- Runtime commit `b2917d25` đã push fast-forward lên main, nền remote `c53f03c9`; không force-push. Bản local gốc `5c28a6d7` và SQL export không bị thay đổi.
- Azure staging PASS: 17 file runtime kiểm tra SHA256, không drift file đang chạy, 5 PHP lint đạt. Hai lần staging ban đầu dừng an toàn do regex escape và Git tự đổi CRLF; chưa thay web khi lỗi. Đóng ZIP với `core.autocrlf=false`, kiểm tra byte local 17/17 trước lần staging thành công.
- Deploy PASS: backup `C:/Sites/VynxCloud-secrets/landing-b2917d25`, thay 17 file frontend, hash sau cài khớp; 132 file protected không thay đổi. Không đổi service, DB, config, CAPTCHA, thanh toán hoặc bot.
- Browser HTTPS thật: desktop 1280/mobile 390 không tràn ngang, không ảnh lỗi, không log JS error; menu mobile/nút âm thanh đơn/tab/FAQ hoạt động. Giá 39.000/78.000/156.000đ và package 900001/900002/900003 giữ đúng catalog. Form chat mở; login vẫn có reCAPTCHA và link Google; chọn gói mở đúng VPS Basic. Không gửi chat, thanh toán, tạo VPS hoặc đăng nhập OAuth.
- Ảnh production thật đã lưu tại thư mục QA ngoài repo. Login/logout có CAPTCHA và header session thật còn cần chủ dự án xác nhận; không dùng synthetic UI để báo E2E thành công. Xem `LANDING_DEPLOYMENT_2026-10-24.md`.

## 2026-10-24 — Ghép bản phát hành landing trên main mới nhất

- Ghép frontend lên `c53f03c9`, không ghi đè backend mới, RBAC, phòng chat, analytics, thông báo admin hoặc cơ chế catalog DEMO. Bản local gốc và `sql-export/` được giữ nguyên.
- Giữ danh tính/session ở header, thông số sản phẩm thực từ helper và guard không tự chat cho account bot. Dùng duy nhất nút âm thanh chung của web, tránh tạo hai nút hoặc hai listener.
- Kiểm tra: PHP landing 28/28, sound 5 nhóm, browser template tổng hợp PASS tại 8 độ rộng 320–1440 px, bao gồm dropdown, Escape, tên dài, nút âm thanh đơn, giá lỗi/zero và giới hạn bot. Không coi đây là login thật.
- Azure CLI đã xác thực; sáu file production đã đối chiếu SHA256 khớp baseline remote. Chuẩn bị deploy chọn lọc 17 file frontend với kiểm tra drift, backup ngoài webroot và rollback. Không đổi config, database, CAPTCHA, payment hoặc AI runtime; trạng thái triển khai cuối ghi tại `LANDING_LOCAL_INTEGRATION.md`.

## 2026-10-24 — Tích hợp landing với ứng dụng local và giữ header đăng nhập

- Chạy Apache/PHP thật với DocumentRoot Vynx tại `http://127.0.0.1:8086/`, cấu hình preview riêng ngoài repo; không thay cấu hình XAMPP toàn cục. DB local kết nối được sau khi chủ dự án cập nhật config riêng.
- Giữ bootstrap/session và điều kiện `$user` + `$data_user`; header vẫn lấy avatar, frame, tên, profile và đăng xuất từ tài khoản hiện hành. Sửa dropdown bàn phím/mobile, tên dài và refresh header khi quay lại bằng browser history cache. CTA cuối trang chuyển sang dịch vụ đã mua khi đăng nhập.
- Sửa đường dẫn audio theo URL script; giá API thiếu/không hợp lệ không bị hiểu thành miễn phí. Không sửa auth, CAPTCHA, backend, thanh toán, AI, schema hoặc dữ liệu.
- QA ứng dụng thật: 11 nhóm kiểm tra, 17 route nội bộ trả HTTP 200; responsive 320–1440 px, menu/theme/mute/tabs/FAQ, catalog ID 14/15/16 và điều hướng gói qua. Intro mới đo 3.693,4 ms, cấu hình 3.600 ms; quay lại trong phiên không phát lại.
- UI tài khoản được kiểm thử bằng template với dữ liệu tổng hợp tại 8 độ rộng; đây không phải đăng nhập thật. Login/logout E2E còn NOT VERIFIED vì CAPTCHA local, không tắt hoặc bỏ qua bảo vệ. Luồng auth toàn ứng dụng trong subfolder chưa hỗ trợ đầy đủ; preview dùng virtual host root.
- Chủ dự án yêu cầu commit/deploy landing. Chỉ chọn frontend và notes liên quan; giữ nguyên `sql-export/`, config và phần không liên quan. Trạng thái truy cập GitHub/server và triển khai được ghi riêng trong `LANDING_LOCAL_INTEGRATION.md`.

## 2026-10-23 — Kéo dài intro và phối hợp chuyển cảnh landing

- Theo phản hồi intro quá ngắn và chuyển cảnh bị khựng: đổi timeline thành 3.600 ms cho cả desktop/mobile, glyph stagger 90 ms / reveal 950 ms và thêm khoảng giữ wordmark trước khi rút màn.
- Bắt đầu toàn bộ cues ngay sau markup hero bằng hook đồng bộ, bỏ chờ `DOMContentLoaded`. Mọi cue lấy cùng một mốc animation mới; không chờ ảnh, font, script phía dưới hoặc tiến độ mạng. Watchdog lúc chuẩn bị 3.000 ms / khi chạy 4.500 ms chỉ dùng để khôi phục khi lỗi.
- Đổi curtain từ cắt clip-path sang transform trượt lên + fade; hero nâng 56 px và scale 1.025 về vị trí thật trong lúc curtain rời khung. Headline/CTA/Console tiếp nối cùng timeline; stage kết thúc trước Console, cleanup ở trạng thái cuối để không nhảy hình. Header tiếp tục ẩn đến hết timeline rồi fade 180 ms; giữ thao tác bỏ qua ngay.
- Clip phạm vi main trong lúc intro để scale không làm tràn ngang. QA 320/390/768/1440 px, session/internal/deep link, 5 cách bỏ qua, no-JS/reduced motion, animation/storage failure và lifecycle đã qua.
- Kiểm chứng tốc độ mạng bằng cách trì hoãn script 5.500 ms và ảnh 7.000 ms: animation vẫn kết thúc sau 3.600 ms khi document còn `loading` và ảnh chưa sẵn sàng; lượt thường desktop/mobile đo 3.607/3.610 ms. Chỉ frontend + notes, không deploy hoặc sửa backend.

## 2026-10-23 — Cinematic Hero Entrance

- Quan sát mở màn `https://lenis.dev/` bằng các khung hình trình duyệt: typography lớn, ký tự lệch nhịp, lớp màn rút lên và hero tiếp nối. Dùng nhịp chuyển cảnh làm tham khảo; giữ typography, graphite/black, ánh đỏ trầm và nhận diện Vynx riêng.
- Thêm `landing-entrance.js`: một mốc thời gian WAAPI chung cho VYNX masked glyphs → curtain → headline hai dòng → CTA → Console, 2.130 ms desktop / 1.747 ms mobile. Tái sử dụng lighting SVG, thêm 8 hạt SVG nhỏ; không thêm package, bitmap hoặc chờ tải giả.
- Theo bổ sung của người dùng: header ẩn bằng visibility/opacity trong toàn bộ timeline, hiện nhẹ 180 ms sau khi hoàn tất. Cuộn/chạm/pointer/bàn phím/focus bỏ qua intro đồng bộ và khôi phục header ngay; không khóa scroll hay chặn sự kiện.
- Chỉ chạy lần vào đầu của tab; bỏ qua reload, điều hướng cùng origin, history, hash, reduced motion và storage không khả dụng. Nội dung/header mặc định hiện khi JS tắt; cleanup khi lỗi animation, thay đổi reduced motion, pagehide/ẩn tab và watchdog 2.600 ms. CSS không tải thì không kích hoạt intro. Bỏ entrance cũ và tránh reveal Console chồng timeline; sửa kế thừa màu span để headline trắng/xám.
- PHP/JS syntax và browser QA đã chạy trên preview cô lập; chi tiết ở `notes/LANDING_ENTRANCE_QA.md`. Không sửa backend, cấu hình DB, deploy hoặc thư mục `sql-export/`.

## 2026-10-23 — Đối chiếu web chính, bổ sung header và motion kỹ thuật

- Đọc DOM/assets công khai của `https://vynxcloud.me/`, đối chiếu desktop/mobile và source local; ghi chi tiết tại `notes/LANDING_LIVE_COMPARISON.md`. Xác nhận source hai bên khác nhau, không coi preview thiếu DB là app đầy đủ.
- Bổ sung ngày/giờ/vị trí, toggle âm thanh có lưu lựa chọn, scrollspy và xử lý focus mobile. Mở rộng sound helper bằng API mute, giữ API cũ; sửa breakpoint menu có điều kiện riêng cho V2.
- Bỏ điểm liên hệ/Google Maps iframe khỏi body theo yêu cầu. Hero dùng lại ảnh quản lý VPS từ web chính có nhãn mô phỏng (33.590 bytes); artwork khác tiếp tục dùng lại.
- Thay ASCII use-case thành topology SVG có 6 bộ nhãn, responsive 2×2 trên mobile và phát luồng tín hiệu có thể replay; thêm reveal artwork, đường heading và rail step flow. Tăng một số chữ nhỏ, bổ sung FAQ và lưu ý DEMO không mặc định miễn phí.
- PHP/JS/diff checks và QA browser 320–1440 px thành công; clock, mute (Audio stub), scrollspy, signal/reduced motion và regression UI đã kiểm tra. Contract DEMO, lifecycle chat, cấu hình/metadata và auth/payment/API thật vẫn cần đối chiếu server/DB; không sửa backend, gửi tin nhắn, commit hoặc deploy. Giữ nguyên `sql-export/`.

## 2026-10-23 — Tăng độ rõ spotlight theo phản hồi

- Chỉnh `lighting-overlay.svg` thành 3 lớp bloom/phản quang/spill mềm, đỏ trầm với ánh phản quang trung tính; tăng opacity desktop từ 0.5 lên 0.92. Giữ interpolation và texture transform hiện có.
- Touch/reduced motion dùng opacity 0.36 để giữ ambient tiết chế; thêm version URL cho texture để tránh cache bản cũ. Chỉ sửa presentation, không thay backend.
- Kiểm tra ảnh trước/sau 1440 px: ánh sáng rõ hơn, headline và CTA vẫn đọc rõ. Browser xác nhận theo chuột, reduced motion tĩnh, không lỗi JavaScript và không tràn ngang ở 390 px. Artifact: `vynx-lighting-before.png`, `vynx-lighting-after.png`, `vynx-lighting-refine-qa.json` trong thư mục QA của phiên làm việc.

## 2026-10-23 — VynxCloud Landing V2

- Rework trong repo đã được xác nhận: `C:\xampp\htdocs\vynx_v1.1.0`. Dark Enterprise Cloud với nền graphite, accent đỏ/hồng thương hiệu tiết chế; typography Be Vietnam Pro.
- Hoàn thiện floating/mobile nav, layered hero lighting, ảnh Console thật, capability strip, service cards, bento, pricing/empty state, 6 use-case tabs, step flow, policies, FAQ và contact/footer. Thêm 6 assets SVG/WebP riêng (~259 KiB), dùng lại hình giữa các section; không thêm package.
- Giữ công thức giá API + margin; bỏ dữ liệu fallback và cam kết chưa có bằng chứng. Bổ sung nhãn/cảnh báo DEMO ở frontend; chưa xác nhận đồng bộ backend DEMO.
- PHP/JS syntax và diff checks thành công. Preview cô lập được kiểm tra tại 320/390/768/1024/1440 px, không tràn ngang; menu/theme/tabs/FAQ/lighting/reduced motion, fixture pricing/account và nội dung không JS đã kiểm tra. Không sửa business logic backend, secrets, schema hoặc cấu hình; giữ nguyên thư mục untracked `sql-export/`.
- Chưa nghiệm thu tích hợp: database local từ chối kết nối tại `backend/services/db.php:22`. Chưa chạy auth/payment/API/chat E2E, Lighthouse/CWV hoặc deploy. Chi tiết và bước kiểm tra tiếp theo: `notes/LANDING_V2_QA.md`.
