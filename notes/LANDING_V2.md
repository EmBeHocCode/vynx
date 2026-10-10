# VynxCloud Landing V2

> Cập nhật 10/10/2026: yêu cầu ảnh mới đã thay bộ 3D bên dưới bằng ảnh phần cứng chân thực và giao diện phần mềm; xem `LANDING_HINH_ANH_CHAN_THUC.md`. Báo cáo V2 này giữ làm lịch sử của lần triển khai trước, không mô tả bộ ảnh hiện tại.

## Phạm vi đã chốt

Bản local: http://localhost/vynx_v1.1.0/

Theo điều chỉnh mới của người dùng: giữ nguyên toàn bộ hero và thông báo admin phía trên; không dùng ảnh chụp Console giả lập; các mục phía dưới dùng ảnh minh họa mới riêng. Không deploy production, không push, không đổi database, authentication, API contract, thanh toán, ví hoặc checkout.

## 1. Các phần đã nâng cấp

Header giữ logo, sticky, menu tài khoản, theme và chat; bổ sung trạng thái mục đang xem và xử lý mobile bằng Escape/click ngoài. Phần dưới hero có dải thông tin, tính năng, dịch vụ VPS/Hosting/Cronjob, bảng giá, giới thiệu Console, ứng dụng, quy trình, chính sách, FAQ, liên hệ/bản đồ, CTA và footer.

Hero, hai nút, nội dung và thông báo `notice_home` được khôi phục đúng markup gốc. Task V2 không sửa `landing.css`. Nội dung admin vẫn render trực tiếp từ cấu hình như trước, không được thay bằng nội dung hardcode.

## 2. Thành phần mới

CSS V2 tách riêng, chỉ nạp trên homepage. Card 8px, button 6px, spacing thống nhất, chữ theo breakpoint cố định, không dùng cỡ chữ theo vw cho các thành phần mới. Dữ liệu hiển thị gói được tách sang `plan-data.php`, không đổi dịch vụ backend. FAQ dùng native details/summary, bàn phím Enter/Space. Hover nhẹ và reduced motion; không thêm thư viện frontend.

## 3. Hình ảnh

Năm minh họa mới được tạo bằng công cụ imagegen tích hợp, dùng trắng/than/hồng Vynx. Không dùng lại ảnh landing cũ. Không có ảnh chụp dữ liệu khách hàng hoặc screenshot demo trên trang. Các hình là minh họa, không phải bằng chứng hạ tầng thật.

Đường dẫn gốc: `frontend/public/assets/images/landing/`.

| Nội dung | Tệp chính | Tệp responsive |
|---|---|---|
| Cloud VPS | vynx-infrastructure-v2.webp | vynx-infrastructure-v2-768.webp |
| Web Hosting | vynx-hosting-v2.webp | vynx-hosting-v2-450.webp |
| Cronjob | vynx-automation-v2.webp | vynx-automation-v2-450.webp |
| Console | vynx-management-v2.webp | vynx-management-v2-450.webp |
| Ứng dụng | vynx-development-v2.webp | vynx-development-v2-450.webp |

Ảnh WebP, có width/height, srcset/sizes và lazy loading. Tệp lớn nhất khoảng 138 KB; các bản 450px khoảng 7-15 KB. Không thay ảnh/logo admin, không xóa ảnh cũ đang có trong repo. Ảnh screenshot đã thử trước đó được bỏ khỏi source theo yêu cầu mới.

### Chỉ dẫn tạo ảnh

Các prompt được dùng bằng tiếng Anh cho công cụ, nội dung chính dưới đây viết bằng tiếng Việt để dễ tra cứu. Quy tắc chung: render 3D sản phẩm công nghiệp cao cấp; trắng ngọc trai, graphite/than `#111113`, hồng `#fb7185` và rose `#e11d48`; không chữ, số, logo, watermark; không xanh/cyan/tím/cam; không ảnh văn phòng, glow, bokeh, quả cầu trang trí hay nền gradient.

| Hình | Chỉ dẫn riêng |
|---|---|
| Cloud VPS | Ba server xếp tầng, mây trắng viền rose phía trên và khiên nhỏ; cụm ở nửa phải, nửa trái trong suốt. Ban đầu tạo cho hero, sau yêu cầu giữ hero được dùng riêng ở card VPS. |
| Hosting | Tấm trình duyệt trắng/graphite với các khối website trừu tượng, header rose và server nhỏ nối dây rose; nền than, bố cục đầy đủ. |
| Cronjob | Đồng hồ rose không số, bảng terminal trừu tượng, bánh răng và server nối dây rose; nền than, bố cục gọn. |
| Console | Bề mặt điều khiển trắng/graphite với khối hình học, nút trạng thái và đồng hồ; nối ba cụm server và khiên; chỉ minh họa quản lý tập trung, không mô phỏng screenshot thật. |
| Ứng dụng | Laptop trắng với màn hình graphite có các thanh trừu tượng và ký hiệu terminal; nối server, khối website/API/công cụ; không chữ trên màn hình. |

## 4. Nội dung và dữ liệu

Giữ ID, tên gói và công thức giá tháng cộng margin hiện tại. Chỉ hiện CPU/RAM/disk/bandwidth/OS khi provider có dữ liệu. Không tự thêm NVMe, IPv4 hoặc Windows cho mọi gói. Danh mục lỗi/trống không tạo gói và cấu hình giả.

Mỗi gói `provider=demo` có badge DEMO, lưu ý không cấp máy chủ thật, không SSH/RDP thật và vẫn thanh toán bằng số dư ví. Cảnh báo có ngay trước bảng giá và trong card. Không thêm nhãn bán chạy/phổ biến thiếu căn cứ. Đường dẫn `/vps?package=<id>` giữ nguyên.

Bỏ văn bản dành cho developer, so sánh tiêu cực với đối thủ và số liệu chưa chứng minh trong các phần được sửa. Hero bảo toàn theo yêu cầu mới nên các câu NVMe/24/7/vài phút có sẵn trong hero vẫn giữ nguyên; task này không xác nhận các cam kết đó. Bản đồ và kênh liên hệ được giữ nhưng không gọi địa điểm là datacenter/văn phòng đã xác minh.

## 5. Responsive và tương tác

Đã kiểm tra 360, 390, 768, 1024, 1366, 1440, 1920px ở cả light/dark: ảnh tải được, không tràn ngang, card và chữ nằm trong khung, một H1, anchor đúng. Menu mobile mở/đóng bằng Escape, chat mở được; theme lưu cùng key dùng chung Console. FAQ dùng được bằng bàn phím và chuyển động giảm khi bật reduced motion.

Ảnh trước/sau và ảnh từng phần giữ ngoài Git tại `C:/Users/PC/.codex/private/vynx-landing-v2/`.

## 6. Kết quả kiểm tra

`php tests/landing-v2.php`: 17/17, không kết nối database/provider. `tests/landing-v2-browser.cjs`: 19 nhóm đạt, 16 liên kết nội bộ trả HTTP thành công hoặc chuyển tới login, không lỗi JavaScript. PHP lint cho index, mapper và footer; Node syntax check landing.js; git diff check đạt.

Bộ `tests/vps-checkout.php` hiện có cũng chạy thành công trong môi trường thử, gồm giao dịch đồng thời, chống trùng, hoàn tiền, API lỗi và migration chạy lại. Không phát sinh mua/nạp tiền thử vào tài khoản thật. Bộ test checkout thuộc công việc trước, không được đưa vào commit Landing V2.

Đo local có CLS 0 trong các viewport đã chạy. LCP dao động khoảng 2,3-4,6 giây tùy lượt, nên không kết luận đã đạt Core Web Vitals production. Thời lượng tương tác đo trong test là chỉ báo local, không thay thế INP thực tế. Không có bundler/build riêng trong task PHP này. Chưa đo Lighthouse production, field metrics, Safari/iOS hoặc các kênh liên hệ ngoài website.

## 7. Tệp thuộc task

Runtime: `frontend/pages/landing/index.php`, `frontend/pages/landing/plan-data.php`, `frontend/public/assets/css/landing-v2.css`, `frontend/public/assets/js/landing.js`, các chỉnh copy/link của `frontend/layouts/landing/footer.php`.

Assets: 10 WebP được liệt kê ở bảng ảnh. Tests: `tests/landing-v2.php`, `tests/landing-v2-browser.cjs`. Notes: báo cáo này và mục Landing V2 trong `notes/PROGRESS_LOG.md`.

Header và support-chat có thay đổi từ task trước, không sửa/stage vào task này. Trong lúc làm có thêm chỉnh sửa thanh giờ/địa điểm và phần bản đồ từ session khác. Chỉ stage phiên bản V2 riêng của index/CSS; giữ nguyên các chỉnh sửa đó trong working tree, không hoàn tác. Footer, JavaScript và progress log cũng stage chọn lọc, không gộp đồng hồ hoặc thay đổi cũ. Không commit config, secret, SQL dump, ảnh test hay asset lạ không do task này tạo.

## 8. Bảo toàn nhận diện

| Token | Light | Dark |
|---|---|---|
| Background | #fafafa | #111113 |
| Foreground | #171717 | #f5f5f5 |
| Card | #ffffff | #18181b |
| Muted | #f5f5f5 | #202024 |
| Muted text | #666666 | #a1a1aa |
| Border | #e5e5e5 | #2b2b30 |
| Strong border | #d4d4d4 | #3f3f46 |
| Primary | #e11d48 | #fb7185 |
| Primary hover | #be123c | #f43f5e |
| Primary foreground | #ffffff | #1f0a0e |
| Primary subtle | #fff1f2 | #32151c |
| Positive | #58cc02 | #58cc02 |
| Positive subtle | #efffe8 | #1d3213 |
| Positive foreground | #245c00 | #bcff8f |
| Panel | #111113 | #09090b |
| Panel foreground | #fafafa | #fafafa |
| Panel muted | #a1a1aa | #a1a1aa |
| Ring | rgba(225,29,72,.28) | rgba(251,113,133,.34) |
| Shadow | 0 20px 55px rgba(23,23,23,.08) | none |

Toàn bộ token global giữ nguyên. Font Public Sans, theme mặc định và logo admin giữ nguyên. CSS V2 không định nghĩa lại màu global; dùng token và color-mix của màu có sẵn. Hero được đối chiếu markup với bản Git trước task, CSS gốc không thay đổi.

Tham khảo bố cục: https://cloudzone.vn/; không copy màu, số liệu, đối tác hay cam kết của website đó. Chỉ deploy sau khi người dùng xác nhận riêng.
