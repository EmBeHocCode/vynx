# VynxCloud Landing V2 — implementation & QA

Ngày: 23/10/2026. Repo: `C:\xampp\htdocs\vynx_v1.1.0`.

**Trạng thái:** Đã triển khai frontend và kiểm tra bằng bản render cô lập. Chưa nghiệm thu tích hợp ứng dụng thật do database local từ chối kết nối. Chưa commit hoặc deploy production.

**Cập nhật sau đối chiếu web chính:** đã bỏ khối điểm liên hệ/map; bổ sung utility header, mute, scrollspy và topology/motion kỹ thuật. Chi tiết so sánh, phạm vi sound helper và các khác biệt DEMO/chat còn mở được ghi tại `notes/LANDING_LIVE_COMPARISON.md`.

## 1. Audit và phạm vi

- Stack: PHP/MySQLi, HTML/CSS/JS thuần; giữ `landing.css`, `landing.js`, theme, account menu, support chat và các route hiện có. Không cài package mới.
- Đã đọc `PROJECT_STRUCTURE.md`, `README_SOURCE_STRUCTURE.md`, `.htaccess`; kiểm tra section, assets, API pricing và Git status trước khi sửa. `sql-export/` là thư mục untracked có sẵn, không chỉnh sửa hoặc stage.
- Giữ màu gốc `#e11d48` / `#fb7185`; nền mới graphite/charcoal. Tham khảo bố cục, ánh sáng và motion tại `https://mau.nestjs.com/`; không sao chép markup.
- Giữ danh mục VPS/Hosting/Cronjob, 6 use cases, quy trình mua, policy links, FAQ, account, Zalo và chat. Bản đồ trong body đã bỏ theo phản hồi; link vị trí nằm trong utility header. Thay các chỉ số/cam kết chưa có bằng chứng bằng capability strip. Danh mục dịch vụ đứng trước bento để giới thiệu VPS/Hosting/Cronjob trước khi giải thích lợi ích.
- Không sửa backend, schema, API contracts, auth/session, payment/webhook, Google/AI integrations, luồng đặt/quản lý VPS hoặc cấu hình hạ tầng. Không chạy migration, thay secrets hay thao tác SSH/production.

## 2. File và thay đổi chính

| File | Thay đổi |
| --- | --- |
| `frontend/pages/landing/index.php` | Bật V2, gọi partial; giữ API `TdhostAPI::getProducts('vps')` và công thức margin; bỏ gói/spec giả khi API lỗi; nhận diện nhãn DEMO từ dữ liệu/tên gói. |
| `frontend/pages/landing/sections-v2.php` | Hero, Console showcase, capability SVG, dịch vụ, bento, pricing, use-case tabs/topology, step flow, policies, FAQ và CTA; bỏ map/contact section. |
| `frontend/layouts/landing/header.php` | Tải style/font V2 có điều kiện; CTA Console trên mobile; tắt anime cursor ở homepage V2. Trang landing khác giữ Public Sans và layout cũ. |
| `frontend/layouts/landing/footer.php` | Tải JS V2 có điều kiện; giữ nguyên widget và liên kết hiện hữu. |
| `frontend/public/assets/css/landing-v2.css`, `frontend/public/assets/js/landing-v2.js` | Token, responsive, light/dark, keyboard/focus và motion; style giới hạn trong `.landing-v2`. |
| `frontend/public/assets/js/landing.js`, `frontend/public/assets/js/ui-sounds.js` | Breakpoint menu riêng cho V2; thêm mute API/tùy chọn frontend, giữ nguyên các API âm thanh cũ. |

## 3. Assets và nguồn gốc

Assets mới nằm trong `frontend/public/assets/images/landing/`. Tổng hiện tại: **299.190 bytes (~292 KiB)** cho 7 file. Không xóa assets cũ.

| Asset | Bytes | Nguồn và sử dụng |
| --- | ---: | --- |
| `hero-ambient.svg` | 876 | SVG riêng cho nền ambient; gradients và đường phối cảnh nhẹ. |
| `lighting-overlay.svg` | 1.180 | SVG ánh sáng riêng gồm bloom/phản quang/spill; tăng độ rõ theo phản hồi, JS di chuyển bằng transform, không vẽ gradient mỗi frame. |
| `server-racks.webp` | 107.828 | Artwork tạo bằng imagegen, rack kim loại tối, alpha để ghép lớp; dùng lại cho compute/DevOps. |
| `automation-nodes.webp` | 22.998 | Artwork imagegen, các thiết bị kim loại nối mạng trên nền tối; dùng lại cho cron/network/bento. |
| `console-live.webp`, `hosting-live.webp` | 79.362 / 53.356 | Ảnh giao diện thật từ danh mục công khai `https://vynxcloud.me/home?tab=vps` và tab Hosting, ngày 23/10/2026. |
| `console-management-demo.webp` | 33.590 | Asset quản lý VPS từ website chính, có dữ liệu/nhãn mô phỏng; dùng cho hero sau lượt đối chiếu. |

Prompt intent rút gọn cho artwork: realistic industrial graphite server racks / connected metal processing nodes; restrained white rim lighting, tiny muted rose indicators; sharp detail, dark enterprise cloud mood; no text, logos, buttons, UI, metrics, pastel, neon or toy/plastic styling. Racks yêu cầu nền trong suốt. Xuất WebP tối ưu từ PNG bằng Pillow. Hai PNG gốc được giữ ngoài repo trong thư mục generated_images của phiên làm việc.

Browser frame, typography, CTA, workflow diagrams và mọi tương tác được render bằng HTML/CSS/SVG/JS. `console-live.webp`/`hosting-live.webp` là **danh mục công khai**; hero hiện dùng thêm asset quản lý VPS do website chính cung cấp, ghi rõ dữ liệu mô phỏng. Không mô tả ảnh là số liệu vận hành/tài khoản đang hoạt động. Artwork được ghi là minh họa, không phải ảnh hạ tầng thật của VynxCloud.

Font mới: Be Vietnam Pro qua Google Fonts với `display=swap`; dùng một font family cho V2, không tải thêm Public Sans trên V2. Không thêm thư viện animation; tái sử dụng icon libraries hiện có và inline SVG.

## 4. Motion và khả năng truy cập

- Floating navbar thu gọn khi cuộn; Console CTA luôn có trên mobile. Menu đóng theo anchor, Escape hoặc click ngoài; Escape trả focus về nút menu.
- Entrance hero theo thứ tự; reveal fade/slide/scale bằng IntersectionObserver + Web Animations API; service/capability/step flow stagger theo token 85 ms.
- Spotlight dùng lớp texture riêng và interpolation theo thời gian; dừng khi ổn định, ngoài viewport hoặc tab ẩn; thiết bị cảm ứng dùng ambient tĩnh.
- Tabs hỗ trợ ArrowLeft/Right, Home/End, aria-selected và focus; FAQ dùng native details/summary kèm opacity nhẹ. Reduced motion hủy animation và giữ ánh sáng tĩnh.
- Nội dung mặc định hiển thị khi JS tắt; cả 6 use cases đọc được và FAQ native hoạt động. Ảnh có kích thước/aspect ratio; ảnh dưới fold lazy-load. Không dùng scroll hijacking.

## 5. Kết quả kiểm tra

Kiểm tra browser bằng Edge headless/Playwright trên `http://127.0.0.1:8767/`. Bản render cô lập nằm **ngoài repo**, bỏ bootstrap trong bộ nhớ và dùng stub settings/API. Dữ liệu QA không được đưa vào application source hoặc database.

| Hạng mục | Kết quả và giới hạn |
| --- | --- |
| PHP syntax | 4 file PHP thay đổi: không lỗi. |
| JS syntax / diff | `node --check` thành công; `git diff --check` không lỗi whitespace. Có cảnh báo chuẩn hóa LF/CRLF của Git. |
| Responsive | 1440, 1024, 768, 390, 320 px: document width bằng viewport; không phát hiện horizontal overflow. Desktop/tablet/mobile có screenshot. |
| Menu / theme | Mở/đóng, anchor, Escape, focus restore, click ngoài hoạt động; light/dark chuyển được. Đã sửa click icon làm menu đóng ngay và màu hover trên navbar light mode. Giữ nút đăng nhập ở mobile nhỏ. |
| Tabs / FAQ | Click và ArrowRight đổi tab đúng, chỉ 1 panel hiện với JS; FAQ mở/đóng. Home/End có implementation nhưng chưa có automation riêng cho hai phím này. |
| Lighting / reduced motion | Transform đổi theo chuột; reduced motion giữ tĩnh và không có animation đang chạy tại thời điểm đo. Kiểm tra riêng step flow ghi nhận delay 0/85/170 ms; chuyển reduced motion trong lúc chạy hủy hết animation sau khi media-query event được xử lý. Chưa benchmark GPU/thiết bị yếu hoặc automated test tab visibility/offscreen lifecycle. |
| Pricing fixture | Render 3 gói QA; giá + 10% margin đúng; escape tên chứa script; nhãn DEMO và query package đúng. API lỗi hiện empty state, không bịa gói. Chưa gọi API thật qua app local. |
| Account fixture | Menu tài khoản giả lập mở được; Console href `/home`. Chưa kiểm tra đăng nhập/session thật. |
| Anchors / assets / errors | Không có anchor ID thiếu; refresh `#faq` không bị navbar che heading; không phát hiện lỗi JavaScript runtime trong lượt QA. Không phát hiện ảnh eager bị hỏng; visual sections đã được scroll và xem. |
| Không JS | Headline/nội dung hiển thị, 6 use cases đọc được, FAQ native mở được. Theme/menu/chat tương tác vẫn cần JavaScript như hệ thống hiện hữu. |

Đã đối chiếu tĩnh `.htaccess` cho `/home`, `/login`, `/register`, `/vps?package=…`, `/hosting`, `/cronjob`, policy routes, account/profile và ticket. **Chưa xác nhận HTTP/integration thực tế của các route này** vì DB lỗi; không gọi endpoint tạo đơn, thanh toán hay cấp phát.

Artifact QA ngoài repo:

`C:\Users\Meow\.codex\visualizations\2026\10\23\01a1695a-6ec2-71e3-9847-e7fe20ccd627`

Trong đó có `qa-vynx.cjs`, `vynx-qa-results.json`, ảnh trước/sau, `vynx-after-1440.png`, `vynx-after-768.png`, `vynx-after-390.png`, `vynx-mobile-menu.png`, `vynx-light-services.png`; `render-landing.php` và `preview-router.php` chỉ dành cho preview local.

## 6. Vấn đề còn mở và trước khi commit/deploy

1. **DB local:** MySQL từ chối kết nối tại `backend/services/db.php:22`; `vynx.local` chưa resolve trong môi trường QA. Cần khôi phục kết nối local hợp lệ bằng cấu hình của chủ dự án rồi chạy app thật. Không thay DB/config để vượt lỗi.
2. **Dữ liệu/DEMO:** landing nhận diện và cảnh báo DEMO ở frontend. Source local chưa xác nhận contract DEMO hoặc cơ chế chặn cấp phát/thanh toán. Cần so khớp nhãn, giá và giới hạn tại danh mục/trang đăng ký bằng môi trường test; không coi việc render nhãn là đã triển khai backend mô phỏng.
3. **Regression tích hợp:** sau khi DB hoạt động, kiểm tra login/logout, Google auth, product/API, chọn gói, Console, account và support chat. Payment/webhook/cấp phát chỉ kiểm tra trong sandbox được cấu hình; chưa chạy giao dịch thật.
4. **Performance/accessibility:** chưa chạy Lighthouse/Core Web Vitals, screen reader hoặc audit tương phản tự động toàn trang; chưa có số liệu LCP/CLS/INP. Kiểm tra thêm trên mobile thật và môi trường gần production trước nghiệm thu.
5. **Bàn giao:** review diff và assets, giữ nguyên `sql-export/`; chọn file frontend/notes để commit. Không đưa fixture, screenshots QA, config hay secrets vào commit. Chỉ deploy sau khi được người dùng yêu cầu rõ ràng.
