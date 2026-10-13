# Catalog VPS nội bộ và thanh toán

## Phạm vi

Theo yêu cầu ngày 13/10/2026: giữ quy trình chọn gói, chu kỳ, hệ điều hành, cấu hình thêm, thanh toán bằng ví và hiển thị dịch vụ đã mua. Chưa tạo Windows lab, mua tài nguyên Azure hoặc cấp SSH/RDP thật. Tên sản phẩm không có chữ Demo; checkout và trang dịch vụ vẫn ghi rõ kết nối remote thật chưa được cấp.

Provider nội bộ vẫn dùng định danh kỹ thuật `demo` và bảng `vps_demo_allocations` để bảo toàn nguồn của dịch vụ cũ. Đây không phải máy chủ đang hoạt động ngoài website. Không đổi những dịch vụ này sang live bằng cách sửa cột provider; adapter lab sẽ được tích hợp riêng sau này.

## Các gói trong database

| Gói | CPU | RAM | Disk | Giá gốc/tháng |
| --- | --- | --- | --- | --- |
| VPS Basic | 1 | 1 GB | 20 GB | 30.000đ |
| VPS Standard | 2 | 2 GB | 40 GB | 60.000đ |
| VPS Plus | 4 | 4 GB | 80 GB | 120.000đ |
| VPS Pro | 4 | 8 GB | 120 GB | 200.000đ |
| VPS Business | 6 | 12 GB | 160 GB | 300.000đ |
| VPS Elite | 8 | 16 GB | 240 GB | 450.000đ |

Giá bán tiếp tục áp phần trăm lợi nhuận đang cấu hình và giá tài nguyên thêm. Migration không ghi đè giá, cấu hình hoặc trạng thái của ba gói cũ; chỉ đổi đúng tên mặc định cũ và thêm gói chưa tồn tại. Không sửa user, tiền, hóa đơn hoặc lịch sử dịch vụ.

`tbl_cloudvps_packages.local_catalog = 1` đánh dấu gói nội bộ, không còn giới hạn truy vấn bằng danh sách ba ID. Khi chưa có cột mới, code vẫn đọc ba gói cũ. Các gói từ nhà cung cấp có local_catalog mặc định 0, không tự xuất hiện trong catalog nội bộ.

Admin tại **Cloud VPS → Cấu hình** sửa tên, giá, CPU/RAM/disk và trạng thái hiển thị từ database. Tắt gói sẽ chặn đơn mới, không xóa dịch vụ đã mua. Tắt **Chờ duyệt sau khi giữ tiền từ ví** để tự khởi tạo nội bộ ngay trong checkout; không thêm bộ đếm giả hoặc trì hoãn nhân tạo. Bật công tắc đó vẫn giữ luồng duyệt đơn cũ, cần worker nếu muốn tự duyệt nền.

## Mã giảm giá

Dùng bảng mã giảm giá hiện có `tbl_coupons` và `tbl_coupon_used`. Không tự tạo coupon trong database ứng dụng để thử; mã trong các bài kiểm thử chỉ nằm trong database tạm.

1. Nhập mã và bấm **Áp dụng**: backend tính lại giá gói, chu kỳ, cấu hình thêm và mức giảm. Chỉ báo giá, chưa trừ ví hoặc tiêu lượt mã.
2. Đổi chu kỳ/cấu hình/mã: bỏ kết quả mã cũ, cần áp dụng lại. Lỗi mã không giữ tổng tiền đã giảm trước đó. Tổng tiền đã xác nhận khác giá hiện tại thì backend chặn trước khi trừ ví.
3. Thanh toán: kiểm tra quyền, chính sách và xác nhận chưa có remote; khóa user và coupon, giữ lượt mã cùng transaction với ví/hóa đơn. Backend không tin số tiền hoặc phần trăm giảm từ trình duyệt. Mã giới hạn lượt toàn hệ thống, một lần mỗi tài khoản và khoảng giá trị min/max đang có; hỗ trợ mức giảm lớn hơn 0 và nhỏ hơn 100%, không hỗ trợ checkout miễn phí 100% trong đợt này.
4. Gửi lại đơn: dùng khóa giao dịch cũ, không tiêu thêm mã hoặc trừ tiền lần hai. Payload không có coupon giữ tương thích fingerprint cũ. Coupon đã dùng không ngăn việc đọc lại kết quả đúng đơn đã hoàn tất.
5. Provider từ chối/đối soát hoàn tiền: trả ví và lượt mã trong cùng transaction; gửi lại hoàn tiền không trả hai lần. Kết quả không rõ vẫn giữ tiền/lượt mã chờ đối soát, không đoán thất bại.

Trong reservation, khóa hàng user đã tuần tự hóa thao tác của cùng tài khoản; bỏ khóa gap trên operation key chưa tồn tại để tránh deadlock giữa hai user tranh lượt coupon cuối. Đọc coupon đang khóa bằng locking read để không dựa vào snapshot cũ. Bộ kiểm thử đồng thời dùng hai kết nối database độc lập.

## Local và production

Migration mới: `backend/migrations/20261013_vps_local_catalog.sql`, thêm cột catalog và hai index phục vụ kiểm tra/thu hồi lượt coupon, không xóa dữ liệu.

`scripts/local-vps-catalog.php` chỉ cho phép source local `C:/xampp/htdocs/vynx_v1.1.0`, kết nối localhost, CLI-only. Mặc định chỉ kiểm tra; `--apply` backup catalog/công tắc/schema ngoài webroot, kiểm tra InnoDB và mã VPS trùng, áp các migration VPS bổ sung cần thiết, rồi bật catalog nội bộ/tắt provider/tắt duyệt tay ở **local**. Công tắc tự duyệt bot không bị đổi. Script không import toàn bộ schema, reset database hoặc dùng trên production.

Đã cài ở local ngày 13/10: đủ 6 gói, bảng checkout/cấp phát/đối soát/hàng chờ/email đã có. Số lượng user, tổng số dư, số hóa đơn/tổng tiền và số dịch vụ trước/sau giữ nguyên. Backup hoàn tất ở `C:/Users/PC/.codex/private/vynx-local-catalog-20261013-174748-4cd20767/catalog-before.json`; backup ban đầu trước khi thay catalog ở thư mục `vynx-local-catalog-20261013-174431-2f98cf60` cùng vị trí riêng.

**Đã commit/push và deploy production lúc 00:11 ngày 14/10/2026**, runtime `ed6b305b`, sau backup và kiểm tra migration/config trên server riêng. Catalog live kiểm chứng có sáu gói; user/ví/hóa đơn/VPS cũ giữ nguyên. Không chạy script local trên server và không tự đổi công tắc nhà cung cấp/duyệt đơn. Chi tiết backup và giới hạn kiểm thử trong `notes/PROGRESS_LOG.md`.

## Kiểm thử

Các lệnh đều chạy trên database ngẫu nhiên riêng, không đọc config thật để tạo giao dịch:

```text
rtk proxy C:\xampp\php\php.exe tests/checkout-http.php --demo --catalog-browser
rtk proxy C:\xampp\php\php.exe tests/vps-coupon.php
rtk proxy C:\xampp\php\php.exe tests/vps-checkout.php
rtk proxy C:\xampp\php\php.exe tests/vps-order-workflow.php
```

Playwright dùng fixture HTTP loopback riêng, có xác nhận chính sách của tài khoản giả. Kiểm tra mã hợp lệ/sai, đổi mã, tổng tiền, thanh toán tự khởi tạo và không tràn ngang ở 1440/390/320px. Ảnh đã được xem trực tiếp; không tạo giao dịch thật để kiểm thử. Không gửi email thật, gọi nhà cung cấp hoặc thử kết nối remote.

Kết quả cuối ngày 13/10/2026: HTTP/Playwright **55/55 đạt**, coupon đồng thời/hoàn tiền **2/2 đạt** (chạy lại nhiều lượt sau sửa), checkout/ví **41/41 đạt**, duyệt đơn/email mock **22/22 đạt**. Fixture/database tạm đã được dọn sau từng lượt. Không coi kết quả này là đã cấp máy thật hoặc email thật.
