# Hero Letter Glitch WebGL2 - nghiệm thu local 24/10/2026

## Bản hiện hành

- Source chính: C:/xampp/htdocs/vynx_v1.1.0; patch presentation tương ứng tại C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release. Không sửa LittleCloud, auth/backend/DB/config, bot/provider, SQL export hoặc phần ngoài phạm vi. Chưa commit/push/deploy.
- Port source WebGL2 ReactBits người dùng cung cấp sang lifecycle JavaScript thuần, không thêm React/package. Tham chiếu: https://github.com/DavidHDev/react-bits/blob/main/src/content/Backgrounds/LetterGlitch/LetterGlitch.jsx
- Source tham chiếu chuẩn hóa LF SHA256: 8ef6d74da335270009c3456bfb640fd1aeae2320b8a18128fd4a0e0318aef194. License MIT + Commons Clause tại frontend/public/assets/licenses/react-bits-LICENSE.md; cần xem điều kiện trước khi phân phối hoặc thương mại hóa component.

## Cơ chế hiện hành

1. Xóa partial/CSS/JS spotlight cùng wiring, listener, loop và biến không dùng. Hero chỉ có một pointer state LetterGlitch. Global atmosphere không theo chuột.
2. hero-glitch.php nằm trong Hero; Console là section anh em ngoài vùng clip. Nền gradient tĩnh dark/light, canvas rồi nội dung/navbar. Không chặn input, thêm spotlight/vignette tối hoặc scanline CSS.
3. Giữ 12 thuật toán bằng fingerprint trong tests/fixtures/letter-glitch-upstream.json: glyph atlas/state texture, sweep dài/ngắn, bật sáng tuần tự, fade, pointer excitation, click tear và glyph intro.
4. Shader mở rộng nâng ký tự với cùng uPointer/uPresence/uRadius: radial falloff, scale tối đa 1,8%, lift khoảng 1,6 CSS px và lệch ngang rất nhỏ. Shader không còn nguyên xi; 12 hàm fingerprint vẫn nguyên bản. Giữ pointer inertia upstream, tracking qua nội dung phủ.
5. Font 10 CSS px; spacing .4, density 1, speed .9, glitchAmount .54, cursorRadius 160, flow .45, edgeFade .06, centerFade .3. Dark graphite/burgundy/crimson với lượng nhỏ muted teal trong accent; light xám/đỏ trầm riêng.

DPR tối đa 2, backing khoảng 4 triệu pixel và giới hạn MAX_TEXTURE_SIZE; tăng hàng/cột thay vì scale CSS. Offscreen/hidden/bfcache dừng/chạy lại. Reduced motion xóa heat/walker, giữ field tĩnh; pointer không đánh thức RAF. Context loss cleanup/remount khi restored. Pagehide cuối/destroy gỡ listener/observer/GPU resource. WebGL/shader không khả dụng giữ nền CSS tĩnh.

## Kết quả thực tế

| Kiểm chứng | Kết quả |
|---|---|
| Node tests/landing-letter-glitch.cjs | 7 nhóm PASS, gồm 12 fingerprint, sweep, lift/click, sizing, lifecycle, cleanup |
| Node tests/landing-atmosphere.cjs | 4 nhóm PASS, global-only; không dùng suite spotlight 8 nhóm cũ |
| PHP tests/landing-v2.php tại release | 28/28 PASS, không DB/provider |
| PHP/JS lint và git diff check | PASS lượt cuối ở cả hai checkout; 7 file mới/QA đối chiếu SHA256 khớp |
| WebGL2 browser | gl.getError() = 0; 228.248 pixel alpha khác 0; hash đổi 211525197 sang 213331630 |
| Mẫu palette khung hình | Crimson 7.074 pixel, teal 324; không phải tỷ lệ cố định |
| Responsive | Desktop 1538, tablet 854, mobile 398 CSS px: 153/84/39 cột, font 10px, không overflow ngang |
| Biên canvas/Console | Desktop 763,26696676 / 763,26696777; mobile 567,24190235 / 567,24194336 CSS px |
| Dark/light và input | Chữ/navbar/CTA đọc được; menu/theme mobile hoạt động, pointer qua nội dung vẫn kích hoạt |
| Reduced motion browser | static, uTime giữ 134,56607055664062 trước/sau pointermove, uPresence = 0 |
| Context loss/restoration browser | context-lost rồi running, program có lại, error = 0, uLift khoảng 1,6 |
| Offscreen/resume browser | Hero bottom -1972,766px: paused; về trang chủ running |
| Intro tab mới | VynxEntrance.claimed = true; kết thúc active = false, layer hidden, canvas running |
| Console error tab QA | Không có error được ghi nhận ở lượt cuối |

## Bằng chứng và giới hạn

Preview: http://127.0.0.1:8086/.

Ảnh thật tại C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/: vynx-webgl-glitch-dark.png, vynx-webgl-glitch-light.png, vynx-webgl-glitch-tablet.png, vynx-webgl-glitch-mobile-light.png, vynx-webgl-glitch-mobile-dark.png, vynx-webgl-glitch-final-dark.png.

Đã reset viewport/media emulation, bàn giao dark ở đầu trang. Ảnh mobile có phần đệm viewport/zoom công cụ ngoài trang; DOM không overflow. Không benchmark FPS/CWV hoặc thử thiết bị thật. Login E2E chưa xác minh do CAPTCHA local; không thay bảo vệ.

## Hồ sơ lịch sử đã thay thế

Phần dưới ghi bản Canvas 2D + spotlight trước yêu cầu HERO LETTER GLITCH ONLY. Không dùng kiến trúc, nhóm test và ảnh lịch sử này để mô tả bản hiện hành.

# Hero Letter Glitch — nghiệm thu local 24/10/2026

## Phạm vi

- Source chính: C:/xampp/htdocs/vynx_v1.1.0; áp dụng cùng patch presentation tại C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release.
- Tham khảo cấu hình người dùng: https://reactbits.dev/c/backgrounds/letter-glitch?density=1&speed=1.6&fontSize=10&glitchColors=15d9c5,f01063&spacing=0.4&glitchAmount=0.54&edgeFade=0.09
- Trang tham số không tải qua web reader; đã đọc source chính thức ReactBits LetterGlitch.jsx trên GitHub. Viết controller Canvas 2D riêng cho PHP, không chép component/shader hoặc thêm React/package. Đây là diễn giải thị giác, không tuyên bố tương đương từng tham số thuật toán ReactBits.
- Giữ graphite/burgundy/crimson/hồng trầm Vynx thay vì teal/neon từ URL.
- Chưa commit/push/deploy. Không sửa auth/backend/DB/config, thanh toán, bot, provider hoặc LittleCloud; giữ SQL export.

## Cấu trúc

1. Spotlight partial chuyển vào section Hero; Console là section anh em phía sau. Scene inset 0, overflow hidden và contain paint chặn ký tự ngay trước Console.
2. Base/ambient → haze → canvas z2 → primary z3 → secondary/edge z4. Scene z-1 sau nội dung; center fade theo từng ô bảo vệ headline/CTA, edge fade 9% và mask đáy chuyển tiếp mềm.
3. Font 10 CSS px, spacing 0.4, density 1. Backing resize theo client dimensions, DPR tối thiểu 1/tối đa 2 và khoảng 6 triệu pixel. Không phóng canvas bằng CSS transform; intro vẫn transform tạm toàn Hero như trước.
4. Tick 62,5ms theo speed 1.6, mỗi tick đổi khoảng 5,4% ô theo glitchAmount 0.54. Đây là ngân sách cập nhật, không phải FPS đo thực tế.
5. Timer dừng khi offscreen/hidden/pagehide/reduced motion; reduced motion giữ field tĩnh. Resize/theme riêng; không đọc pointer hoặc ghi state spotlight/global engine.

## Kết quả

| Kiểm chứng | Kết quả |
|---|---|
| Node tests/landing-letter-glitch.cjs | 5 nhóm PASS: absent/context; DPR/density/fade/cadence; lifecycle; palette/responsive/zero-size; ownership/wiring/boundary |
| Node tests/landing-atmosphere.cjs | 8 nhóm PASS |
| PHP tests/landing-v2.php tại release | 28/28 PASS, không truy cập DB/provider |
| PHP lint header/footer/sections-v2/spotlight, JS syntax, git diff --check | PASS |
| Browser desktop 1538, tablet 854, mobile 398 CSS px | Không overflow ngang; field đúng biên; menu/theme dùng được |
| Dark/light | Palette riêng, headline/CTA/header đọc được |
| Pixel desktop trước tinh chỉnh backing zoom | 106.353 pixel alpha khác 0; hash đổi 85.640.597 → 85.530.961, không phải canvas rỗng/tĩnh |
| Reduced motion mobile sau tinh chỉnh backing zoom | state static; hash giữ nguyên 43.662.034 qua hai lần lấy mẫu |
| Ranh giới thực | Desktop canvas/Hero end 763,26697 trùng Console start 763,26697; mobile 567,24190/567,24194, sai số dưới 0,001px |
| Offscreen/resume | Bấm Lợi ích: Hero bottom -2330,61, paused; về trang chủ running |
| Intro tab mới | intro active cùng canvas running + spotlight; kết thúc intro false, header visible |
| Console error tab QA | Không có error được ghi nhận |

## Bằng chứng và giới hạn

- Preview: http://127.0.0.1:8086/.
- Ảnh thật tại C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/: vynx-letter-glitch-dark.png, vynx-letter-glitch-light.png, vynx-letter-glitch-tablet.png, vynx-letter-glitch-mobile-light.png, vynx-letter-glitch-mobile-dark.png.
- Desktop dark cuối chụp sau tinh chỉnh backing zoom. Light/tablet/mobile light chụp trước tinh chỉnh; layout/palette không đổi. Screenshot mobile CDP có lỗi ghép mép; ảnh mobile dark dùng API screenshot thường, còn vùng đệm đen do viewport/zoom công cụ. DOM chỉ có một header, Hero, canvas.
- Đã reset viewport override và media emulation; bàn giao preview ở trang chủ dark.
- Không benchmark FPS/CWV hoặc thử thiết bị thật. Login/logout E2E còn chưa kiểm tra do CAPTCHA local; không đổi bảo vệ hoặc tích hợp ngoài.
