# ShinyText và AnimatedContent - local QA 2026-10-24

## Phạm vi và nguồn

- Vynx canonical C:/xampp/htdocs/vynx_v1.1.0 và release worktree C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-landing-release. Không sửa LittleCloud/backend/auth/DB hoặc tích hợp ngoài; chưa commit/push/deploy.
- Port từ source ShinyText và AnimatedContent người dùng cung cấp sang JavaScript/DOM cho PHP, không thêm React/build pipeline. License ReactBits hiện có tại frontend/public/assets/licenses/react-bits-LICENSE.md.
- GSAP/ScrollTrigger 3.13.0 được pin và phục vụ local, giữ copyright/license header và ghi URL/SHA256 trong frontend/public/assets/vendor/gsap-3.13.0/README.md. Không phát sinh CDN request cho animation khi chạy.
- Tài liệu GSAP: https://gsap.com/docs/v3/Installation/ và https://gsap.com/docs/v3/Plugins/ScrollTrigger/. Npm package không có file LICENSE riêng; license theo URL trong header. Không tuyên bố GSAP dùng MIT.

## Cấu hình đã áp dụng

1. Hai dòng headline giữ markup text, typography và intro transform. Lớp gradient clip nằm trên span data-hero-line, glow absolute aria-hidden, không tạo pointer engine. Gamma blend/falloff/ease cosine lấy từ source ShinyText; loop yoyo sang phải, speed 1,1s, angle 115, width 53, softness .8, glow .45 dark/.18 light. Light dùng base xám và glint đậm để giữ tương phản.
2. 14 card: 3 service, 5 bento lợi ích, 3 pricing, 3 process. Dùng GSAP context/timeline/fromTo + ScrollTrigger top 80%, once, power2.out, duration 1,3s, stagger theo hàng .13s. Desktop travel 96px/blur8px/scale .985; mobile 40px/blur4px. Chủ động giảm distance190/blur13 mẫu cho cloud UI.
3. Không bọc thêm div làm đổi grid. Bỏ reveal cũ trên card có data-animated-content, giữ heading/Console/signal animation cũ. GSAP clear transform/filter/opacity/willChange khi xong; hover và depth CSS dùng translate độc lập.
4. Không implement toàn bộ API React props không dùng như wipe/scrub/disappear/pointer-follow; đây là adaptation có phạm vi theo cấu hình yêu cầu, không phải React component drop-in. Không đổi LetterGlitch và không dùng pointer cho ShinyText.
5. Reduced motion giữ chữ tĩnh và card hiện rõ; offscreen/hidden dừng shine; bfcache và final destroy có cleanup. Focus vào link trong card hoàn tất reveal ngay. Nếu không JS/GSAP, giữ text/card thường và reveal cũ khi có JS nhưng thiếu GSAP.

## Kiểm chứng

| Loại | Kết quả thực |
|---|---|
| Node tests/landing-content-motion.cjs | 5 nhóm PASS: gradient/yoyo/theme/accessibility; GSAP/stagger/focus/once/mobile; lifecycle/reduced/hidden/bfcache/cleanup; fallback; dependency hash và wiring |
| Fixture sửa trong quá trình test | Lượt đầu thiếu window.IntersectionObserver trong VM, không phải lỗi runtime; bổ sung fixture, lượt sau PASS |
| Regression LetterGlitch | 7 nhóm PASS, giữ 12 thuật toán fingerprint |
| Regression atmosphere | 4 nhóm PASS |
| Regression PHP landing-v2 | 28/28 PASS, không DB/provider |
| Browser desktop | Default khoảng 1538/1540 CSS px; hai dòng có gradient động/glow aria-hidden; dark/light nhìn rõ, không overflow |
| Browser card | Danh mục/benefit/pricing đã complete, opacity1 và transform trống sau animation; shine paused khi Hero ngoài màn hình |
| Browser mobile | Đo innerWidth391/clientWidth368 do zoom/scrollbar công cụ; scrollWidth368, không overflow. Process card chạy rồi complete/opacity1/filter none; card cuối chỉ chờ khi chưa vào viewport |
| Browser focus | Focus link service card qua DOM: card complete, opacity1, href giữ /home?tab=vps |
| Reduced motion động | matchMedia true; shiny static/background none; cả14 card static/opacity1/filter none |
| Không JavaScript | shiny-ready=0; cả14 card opacity1/filter none, không overflow |
| Menu/theme | Menu mobile mở/đóng và theme đổi được; không thay auth hoặc gửi chat |
| Console errors | Không có error được ghi nhận ở lượt kiểm tra cuối; dark, width1538, shine running, không overflow |

## Bằng chứng và giới hạn

Preview http://127.0.0.1:8086/.
Ảnh thật tại C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/:
vynx-shiny-text-dark.png, vynx-shiny-text-dark-final.png, vynx-shiny-text-light.png, vynx-shiny-text-light-final.png, vynx-shiny-mobile-light.png, vynx-animated-pricing-dark.png.

Ảnh theme light đầu chụp giữa transition màu, dùng light-final để xem trạng thái ổn định. Ảnh mobile có khoảng đệm ngoài trang do công cụ viewport/zoom; không coi là overflow ứng dụng. Chưa benchmark FPS/CWV, thiết bị thật hoặc login E2E qua CAPTCHA. Không gọi payment/provider/AI thật. Viewport/media/script emulation đã trả mặc định trước bàn giao.
