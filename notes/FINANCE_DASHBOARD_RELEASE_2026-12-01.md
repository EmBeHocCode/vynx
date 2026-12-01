# Dashboard tài chính: sửa thống kê QR và Order

## Kết quả

Đã cập nhật release `finance-dashboard-20261201-14b7e5d5` lên `vynxcloud.me` sau kiểm thử và dry-run. Chưa commit/push. Không có migration, sửa dữ liệu tài chính, thay cấu hình thanh toán, webhook/worker hoặc restart.

Nguyên nhân đã xác minh: dashboard nhánh trình bày trước đó đọc `invoices` cho tiền vào và `tbl_invoices` cho “đơn”, nên Payment QR trực tiếp không xuất hiện trong tiền vào; hóa đơn không tương đương Order. Khoản 78.000đ đã có Payment thành công và hóa đơn dịch vụ, không phải khoản nạp ví.

## File runtime

| File | Thay đổi |
|---|---|
| `backend/services/finance_dashboard.php` | Helper báo cáo READ ONLY, cùng snapshot transaction; kiểm quyền, tháng, schema; tách dòng tiền, Order, đặt cọc và hoàn tiền. |
| `backend/controllers/admin/finance_stats.php` | GET JSON no-store; khách chưa đăng nhập 401, member 403, POST 405, tháng sai 400, báo cáo lỗi 503. |
| `frontend/components/admin-finance-dashboard.php` | Khối thống kê và bảng gần đây có thu gọn/giới hạn chiều cao. |
| `frontend/public/assets/js/admin-finance-dashboard.js` | Polling 15 giây, pause khi tab ẩn, backoff, giữ số cũ khi lỗi, cập nhật DOM không reload. |
| `frontend/components/presentation-dashboard.php` | Tách hóa đơn cũ khỏi Order, gắn báo cáo mới và các điểm cập nhật DOM. |
| `frontend/pages/admin/index.php` | Gắn khối mới vào nhánh dashboard thông thường, gọi đúng tên số liệu nạp ví. |
| `frontend/public/assets/css/presentation-dashboard.css` | Màu theo theme, bố cục responsive, giới hạn bảng và số liệu. |
| `.htaccess` | Chỉ thêm route `/model/admin/finance-stats` lên bản server. |
| `scripts/windows-php-router.php` | Chỉ thêm mapping API thống kê lên bản server. |

Các file route production có thay đổi riêng so với HEAD local, nên payload được ghép từ baseline runtime thay vì ghi đè nguyên bản local. Helper `classdb.php`, tìm kiếm history, Google/ticket và file tài chính cũ được bảo vệ bằng hash trong manifest.

## Kiểm thử

| Nhóm | Kết quả |
|---|---|
| `php tests/finance-dashboard.php` | 19/19: QR không cần phiếu nạp; không cộng lặp tiền ví/cọc; admin credit; ngày/tháng; trạng thái Order; hoàn đã xử lý; quyền; schema/query lỗi; không ghi tài chính. |
| `php tests/checkout-http.php --demo --finance-stats-only --browser` | 155/155: Commerce, Payment, cấp phát fixture, đặt cọc, tồn hàng, phân quyền, API mới, browser và bất biến tài chính. Chỉ dùng database tạm và transport thử. |
| `php tests/presentation-dataset.php` | Đạt bộ kiểm thử hiện có; không áp seed vào production. |
| Browser | Sáng/tối, 320/390/768/1440px; không overflow ngang toàn trang; polling hoạt động; đổi tháng giữ document; lỗi giữ số cũ; chuỗi tên không chạy HTML. |
| Dry-run server | 9 file đúng allowlist, hash baseline/payload, PHP lint, schema tiền kiểm; chưa ghi runtime/database ở bước dry-run. |
| Sau phát hành | 9 file đúng hash; file bảo vệ không đổi; public 200; API guest 401; báo cáo READ ONLY đối chiếu tổng QR thực tế. |

Playwright có thể phát `framenavigated` khi `history.replaceState`; bài test được sửa để đếm request document và kiểm tra marker document còn nguyên, không coi đổi URL cùng trang là reload. Không có việc bỏ kiểm tra chống reload.

Số liệu đọc sau phát hành tháng 12/2026: nạp/bổ sung ví 0đ; QR trực tiếp 78.000đ; 1 Order đã trả đủ. Lịch sử toàn thời gian có dữ liệu đồ án và quản trị bổ sung, không gọi toàn bộ tổng đó là tiền ngân hàng thực nhận.

18 VPS + 6 Hosting còn nguyên trạng thái hết hàng. Không thay số dư, lịch sử, tài khoản, sản phẩm, SMTP hay khóa Google.

## Backup và rollback

Artifact local: `C:/Users/Meow/.codex/private/vynx-finance-stats-check-20261201/finance-dashboard-20261201-14b7e5d5/`.

Artifact server: `C:/Sites/VynxCloud-secrets/releases/finance-dashboard-20261201-14b7e5d5/`, gồm manifest, payload, backup, dry-run, metadata và verification.

Nếu cần rollback sau này: so hash runtime với manifest trước; khôi phục 5 file cũ từ backup và gỡ 4 file mới nếu không có module mới phụ thuộc. Không tự ghi đè file đã bị thay đổi bởi đợt phát hành khác. Không rollback database vì release không có migration/dữ liệu ghi. Rollback chưa được thực hiện; deployer tự phục hồi nếu một bước phát hành thất bại.

Giới hạn: chưa nghiệm thu bằng phiên admin trên production; chưa test browser nhánh presentation với đủ mọi dữ liệu production; chưa đồng bộ toàn bộ source local với server; audit Cpanel bổ sung là read-only, không gồm sửa các vấn đề phát hiện thêm. Chi tiết trong `CPANEL_AUDIT_2026-12-01.md`.
