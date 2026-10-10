# Hình ảnh landing chân thực

## Trạng thái

Đã duyệt hướng A cho Cloud VPS, hai ảnh giao diện Hosting/Cronjob, ảnh Console và workstation. Bước 5/6 đã tích hợp tại `http://localhost/vynx_v1.1.0/`; chờ người dùng duyệt cách đặt ảnh trước bước kiểm tra cuối. Chưa commit, push hoặc deploy.

Yêu cầu mới thay thế quyết định dùng ảnh 3D trong báo cáo `LANDING_V2.md`. Giữ nguyên hero, typography, spacing, cấu trúc section, màu global, liên kết và nghiệp vụ. Không thay backend, checkout, thanh toán hoặc database đang dùng. Giữ nguyên thay đổi của các phiên khác.

## Bộ ảnh mới

Thư mục runtime: `frontend/public/assets/images/landing/`. Mỗi tên dưới đây có hậu tố kích thước và `.webp`.

| Nội dung | Tên | Bản lớn | Bản nhỏ | Nguồn |
|---|---|---|---|---|
| Cloud VPS | vynx-vps-real-v3 | 1440 × 960 | 720 × 480 | Ảnh AI chân thực, phương án A đã duyệt |
| Hosting | vynx-hosting-ui-v3 | 1440 × 960 | 720 × 480 | HTML/CSS chụp bằng Playwright, dữ liệu minh họa |
| Cronjob | vynx-cronjob-ui-v3 | 1440 × 960 | 720 × 480 | HTML/CSS chụp bằng Playwright, dữ liệu minh họa |
| Console | vynx-console-real-v3 | 1920 × 1280 | 960 × 640 | Dashboard VPS thật, database và tài khoản thử riêng |
| Workstation desktop | vynx-development-real-v3 | 1440 × 1080 | 720 × 540 | Ảnh AI, ghép màn hình dựng bằng code |
| Workstation mobile | vynx-development-mobile-v3 | 1280 × 720 | 640 × 360 | Crop riêng, giữ màn hình và bàn phím |

Ảnh lớn khoảng 55–151 KB, bản nhỏ khoảng 22–56 KB. Không upscale; giữ bản PNG gốc và công cụ dựng ngoài Git trong thư mục private. Bộ V2 cũ không còn được trang tham chiếu nhưng chưa xóa để có thể đối chiếu/khôi phục. `srcset`, `sizes`, kích thước và lazy loading vẫn có. Workstation dùng `picture` chọn crop 16:9 dưới 900px, desktop 4:3. Bỏ đúng một rule phóng ảnh VPS cũ rộng 140% và lệch trái 40%.

## Tính chính xác và quyền riêng tư

Hosting chỉ thể hiện tên miền, trạng thái, chu kỳ, hạn sử dụng, dung lượng và băng thông đã có trong source. Cronjob chỉ thể hiện biểu thức, GET, URL, ngày bắt đầu/hết hạn và nhật ký HTTP/phản hồi/kết quả đã có trong source; không thêm tính năng tính lần chạy tiếp theo.

Console chụp vùng quản lý từ `frontend/pages/vps/dashboard.php`, không vẽ lại nút hoặc chức năng. Bỏ vùng logo/tài khoản của fixture khỏi ảnh, giữ mật khẩu che sẵn, IP mẫu 192.0.2.1 và nhãn VPS mô phỏng. Khung trình duyệt thêm nhãn dữ liệu mô phỏng. Môi trường HTTP thử có database, sessions, tài khoản và VPS riêng; không gọi nhà cung cấp thật. Sau chụp đã dừng server và xóa đúng database thử nghiệm.

Workstation không giới thiệu editor là tính năng của Vynx. Code PHP mẫu tạo JSON đã kiểm tra cú pháp và chạy thật bằng PHP; nội dung editor khớp tệp mẫu, terminal hiển thị đúng kết quả. Không có thông tin cá nhân, API key hoặc thông tin kết nối thật trong ảnh.

## Chỉ dẫn tạo ảnh

Công cụ: imagegen tích hợp, không dùng API ngoài. Chỉ dẫn sau viết lại bằng tiếng Việt tương đương nội dung đã dùng cho công cụ:

- Cloud VPS A: ảnh công nghệ chân thực 3:2, cận cảnh góc ba phần tư tủ rack 19 inch, máy chủ 1U/2U với kim loại matte, khe thông gió, vít và khay ổ đĩa hợp lý, đèn trạng thái xanh nhỏ. Ánh sáng trắng trung tính, phản chiếu hồng nhẹ ở cạnh tủ, phần cứng nhìn rõ. Không chữ/logo, mây, khiên, bánh răng, nhựa đồ chơi, dây phi lý hoặc neon. Hạ tầng minh họa, không phải datacenter của Vynx.
- Workstation: ảnh công nghệ chân thực 4:3, bàn xám, màn hình đen có tỷ lệ thiết bị thật và chụp chính diện, bàn phím/chuột, laptop đóng. Ánh sáng trung tính và phản chiếu hồng nhỏ. Màn hình ban đầu đen trống để ghép screenshot chính xác; không chữ AI, icon nổi, thiết bị giả tưởng, logo, hiệu ứng glow. Chủ thể nằm trong vùng an toàn cho crop 16:9.

Hosting, Cronjob và màn hình workstation dùng HTML/CSS và screenshot, không tạo chữ bằng AI. Console dùng screenshot phần mềm thật trong môi trường riêng. Không khẳng định ảnh AI là ảnh chụp thiết bị/datacenter ngoài đời.

## Kiểm tra tích hợp

`tests/landing-v2.php`: 31/31 đạt, không kết nối database/provider. PHP lint và `git diff --check` cho các tệp đã sửa đạt.

Playwright Edge: 19 nhóm đạt, bảy kích thước 360/390/768/1024/1366/1440/1920px ở cả dark/light; ảnh tải được, không tràn ngang, không lỗi JavaScript, menu/theme/chat/FAQ/liên kết vẫn hoạt động. Test bảo vệ hero markup, CSS hero và token global vẫn đạt.

Chụp riêng các phần dịch vụ, Console và ứng dụng ở desktop 1440px/mobile 390px; xác nhận browser chọn crop workstation mobile. Ảnh và báo cáo giữ ngoài Git tại thư mục private `vynx-realistic-visuals/landing-qa/`.

Người dùng đã duyệt preview cuối và yêu cầu commit toàn bộ phần hoàn tất, deploy phần chưa lên server ngày 10/10/2026. Chạy lại kiểm tra landing: PHP 31/31 và Playwright 19 nhóm ở bảy viewport/hai theme đạt. Bước 5 và 6 hoàn tất: sau khi SSH kết nối lại được, đã triển khai đúng file runtime còn thiếu với checksum/backup source và kiểm tra HTTPS tại vynxcloud.me. Không chạy migration hoặc sửa database/config production. Mười ảnh V2 cũ không được cài vì không còn được trang tham chiếu; bản đồ preview vẫn nằm ngoài deploy.

Playwright Edge trên production đạt ở 1440/768/390px, hai theme; menu/theme/FAQ, đồng hồ và ảnh hoạt động, không tràn ngang/lỗi JavaScript. 12 WebP mới cùng CSS/JS tải qua HTTPS khớp checksum. Ảnh/report riêng tại `vynx-realistic-visuals/production-final-qa/`. Không đăng nhập, gửi chat, tạo giao dịch hay xác nhận điều khoản thay người dùng trên production. Chưa kiểm tra Safari/iOS hay đo field metrics. Ảnh minh họa chứa chữ nhỏ khi hiển thị trong card; chức năng/nội dung chính vẫn là HTML bên ngoài ảnh, không phụ thuộc người dùng đọc chữ trong screenshot.
