# Cpanel: màu sáng/tối và mục menu hiện tại — 01/12/2026

## Kết quả

Đã deploy release `admin-theme-nav-20261201-817a0745` lên `vynxcloud.me` theo yêu cầu trực tiếp của người dùng. Không commit/push, không migration, không ghi database, không restart dịch vụ.

Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, HEAD nền `6f1c7fe432eb3480105cb7160616d11a4d370722`. Bảo toàn các thay đổi khác đang có trong working tree, đặc biệt các luồng đăng nhập và hỗ trợ đang được chỉnh ở task khác.

## Nguyên nhân và thay đổi

1. Sidebar cũ chỉ so sánh URL bằng tuyệt đối: `/cpanel/user/edit/ID` không trùng menu `/cpanel/users/list`. Script mới nhận trang chi tiết theo nhóm, dùng so khớp đoạn đường dẫn và ưu tiên đường dẫn dài nhất. Có ánh xạ rõ cho sửa tài khoản, sửa coupon và các alias blog/VPS đã xác minh từ `.htaccess`. Bỏ query/hash và dấu `/` cuối; hỗ trợ đường dẫn có thư mục con ở local.
2. Mục được chọn có `.active`, `aria-current="page"`, nền theo theme, vạch màu và chữ đậm. Các nhánh cha được mở, đặt `aria-expanded="true"`. Không thay đổi permission hoặc điều hướng nghiệp vụ. Cập nhật khi tải trang, popstate và sự kiện phân trang hiện có.
3. CSS sidebar bị các rule inline cũ trong header ghi đè: tăng độ cụ thể của selector cho mục hiện tại. Chữ menu con và nhóm đang mở dùng màu dễ đọc trên nền tương ứng, có viền focus bàn phím.
4. Trang sửa tài khoản dùng màu cố định cho card, tiêu đề, label, input và các ô tài chính. Chuyển sang token theme; tăng tương phản riêng nhãn tiền và giá trị. Không đổi số liệu hoặc công thức tổng tiền nạp/tiền đã tiêu.

## Allowlist runtime

- Mới: `frontend/public/assets/js/admin-navigation.js`.
- Sửa: `frontend/layouts/admin/sidebar.php`.
- Sửa: `frontend/public/assets/css/admin-console.css`.
- Sửa: `frontend/pages/admin/users/edit.php`.

File test mới: `tests/admin-theme-navigation-browser.cjs`.
Test runner sửa: `tests/fixtures/checkout/admin-profile-checks.php`.

## Kiểm thử

`tests/checkout-http.php --demo --admin-profile-only --browser`: **29/29 đạt** ở lượt cuối.

- Giữ nguyên kiểm thử lưu hồ sơ, CSRF, quyền customer/staff/admin, trường tài chính/đăng nhập bị inject, request cũ, cập nhật đồng thời, avatar và rollback khi audit lỗi.
- 18 trường hợp URL chi tiết/alias và 28 mục menu hiện có trong fixture. Mỗi trường hợp chỉ có một mục hiện tại; không khớp nhầm `/cpanel/users/listing`. Kiểm tra mở đúng các nhánh cha, reload và popstate.
- Click thật sang danh sách tài khoản và mở trang cấu hình VPS trong môi trường fixture. Ma trận các URL còn lại dùng history trên cùng shell để kiểm tra thuật toán menu, không gọi handler nghiệp vụ của từng trang.
- Playwright kiểm tra light/dark tại 1440, 1024, 768, 390, 320px; không tràn ngang. Đo tương phản chữ tối thiểu 4.5:1 cho menu, label hồ sơ, tiêu đề card và ô tài chính được kiểm tra. Ô tài chính khớp token nền surface.
- Đã xem ảnh thật dark 1024px: mục Tài khoản được chọn khi mở trang sửa tài khoản và không còn ô ví nền trắng; light 390px: ô tài chính và chữ bố trí phù hợp.

`tests/finance-dashboard.php`: **19/19 đạt**. PHP lint hai file PHP runtime và Node syntax check script mới đạt.

Các lượt kiểm tra trước đó đã phát hiện độ tương phản chưa đủ ở menu con, selector active bị CSS header ghi đè và màu chữ tài chính. Sau ba lượt chưa đạt, đã chuyển sang một lượt chẩn đoán thu thập đầy đủ các selector lỗi; không dùng lượt chẩn đoán đó làm bằng chứng nghiệm thu. Lượt kiểm thử cuối chạy chế độ kiểm tra bắt buộc, không bật `VYNX_THEME_DIAGNOSE`.

Fixture dùng DB tạm tên ngẫu nhiên, server loopback, người dùng hư cấu; tự dọn DB/server sau khi chạy. Không đăng nhập Google thật, không gửi tiền, không dùng hồ sơ production để thử sửa.

Ảnh: `C:/Users/Meow/AppData/Local/Temp/vynx-admin-theme-navigation-20261201/`.

## Triển khai và kiểm tra server

Đối chiếu ba file hiện hữu trên server với baseline đã biết: sidebar/admin-console với HEAD nền, trang edit với release `admin-profile-20261201-f1b80154`. Khớp trước khi đóng gói. File JS mới chưa tồn tại trước deploy.

Dry-run đạt cho đúng 4 file; kiểm tra hash payload, PHP lint và schema/stock bằng công cụ chỉ đọc. Backup từng file cũ trước khi thay thế atomically. Không đưa các file dirty khác vào payload.

Sau deploy: hash runtime khớp manifest; kiểm tra nối sidebar/script/CSS/view đạt. Route `/`, `/login`, `/home` và JS admin-navigation trả HTTP 200; API finance-stats vẫn từ chối guest bằng 401. Hash config, header/footer, helper hồ sơ/quyền/ví, đăng nhập, Commerce, SePay/bank cron và dashboard giữ nguyên. Stock/theme giữ nguyên.

Các smoke test công khai và kiểm tra source không thay thế việc xem trang admin bằng phiên đăng nhập production. Phạm vi QA hình ảnh tập trung vào trang sửa tài khoản và sidebar dùng chung; không tuyên bố đã kiểm thử từng chức năng nghiệp vụ ở tất cả trang cpanel hoặc toàn bộ website.

## Khôi phục

Backup server: `C:/Sites/VynxCloud-secrets/releases/admin-theme-nav-20261201-817a0745/backup`.
Manifest và verification cùng thư mục release. Bản local: `C:/Users/Meow/.codex/private/vynx-admin-theme-nav-20261201/admin-theme-nav-20261201-817a0745/`.

Trước rollback, đối chiếu hash hiện tại với manifest để tránh ghi đè release khác. Khôi phục ba file cũ từ backup; script mới có thể giữ lại vì sidebar cũ không gọi nó. Không cần rollback database.
