# Tồn hàng, đặt trước và số thông báo

**Cập nhật phát hành:** theo yêu cầu commit/push/deploy tiếp theo, code `4876ca50` đã lên production và module đặt trước được bật. Các mô tả “chỉ local/chưa deploy” bên dưới ghi lại mốc bàn giao ban đầu; xem [biên bản phát hành](VYNXCLOUD_STOCK_PREORDER_RELEASE_2026-11-24.md) cho trạng thái mới nhất.

## Đã điều chỉnh

Gói VPS/Hosting có tình trạng hàng riêng, không dùng trạng thái ẩn/hiện để giả làm hết hàng:

| Tình trạng | Mua ngay | Đặt trước mới |
|---|---|---|
| Còn hàng | Theo các điều kiện thanh toán hiện có | Không |
| Hết hàng, chờ có hàng | Không | Chỉ khi Admin mở đợt, có ngày hẹn tương lai và module đặt trước được bật |
| Tạm ngừng nhận đơn/bảo trì | Không | Không |
| Nguồn NCC chưa xác minh | Không | Không |

Tính năng giữ nguyên cơ chế cọc 50%, đủ tiền mới cấp dịch vụ, quá ETA được yêu cầu hủy/hoàn theo chính sách đã có. Thay tình trạng gói không tự cộng/trừ ví, gửi thông báo có hàng cho mọi đơn hoặc cấp tài nguyên.

## Dùng trong Cpanel

1. Mở **VPS → Gói VPS → Sửa**, hoặc **Hosting → Gói Hosting → Sửa**. Phần **Tồn hàng và đặt trước** nằm riêng sau form cấu hình/giá.
2. Chọn **Hết hàng, chờ có hàng**, bật **Mở đặt trước cho gói hết hàng**, nhập ngày dự kiến có hàng và lý do, rồi lưu. Có thể lưu trạng thái hết hàng mà không mở nhận đặt trước.
3. Khi có hàng lại, chuyển **Còn hàng**. Hệ thống đóng nhận preorder mới; với đơn đã cọc, vào **Đơn đặt trước**, xác nhận có hàng và hạn trả phần còn lại theo luồng hiện có. Lúc đó mới enqueue email/thông báo cho khách.

Lưu bằng AJAX, không reload. Hai tab dùng version khác nhau bị chặn; nút tải lại trạng thái lấy version hiện tại. Quyền, CSRF, sản phẩm thật sự tồn tại, trạng thái gói, ngày hẹn và lý do đều được kiểm lại ở backend.

## Kiến trúc

`commerce_catalog_stock` lưu tình trạng do shop quản lý theo `product_kind + product_id`, revision và người cập nhật. Không seed dữ liệu hoặc đổi gói cũ. Gói chưa có dòng cấu hình tiếp tục hành vi cũ.

Không dùng `commerce_supply` để lưu tồn hàng thủ công vì bảng đó là bằng chứng nguồn NCC có hạn dùng 5 phút. Trong chế độ NCC, Admin đánh dấu Còn hàng chỉ gỡ khóa thủ công; không bỏ qua xác minh nguồn cấp.

`commerce.php` dùng helper tồn hàng chung cho quote/checkout; `commerce_preorder.php` chỉ cho quote/create khi hết hàng, kiểm lại dưới khóa trước tạo đơn. Giá, ETA và snapshot vẫn chốt tại thời điểm đặt. API `catalog_stock_status`, `catalog_stock_save` đi qua controller Commerce có session và CSRF, kiểm lại role trong DB.

Luồng mua VPS/Hosting cũ cũng có chốt trạng thái hàng trước khi giữ/trừ tiền; không xóa workflow cũ. Replay đã có biên nhận vẫn đi theo quy tắc idempotency hiện có. Không sửa SePay webhook hoặc công thức ví.

Đơn đã tạo không bị hủy hoặc sửa ETA tự động khi sửa gói. Đơn cọc cũ vẫn giữ điều kiện và quyền hủy/hoàn của nó. Chỉ chặn đặt trước/đơn mua **mới** theo trạng thái hiện tại.

## Sửa huy hiệu thông báo

Số thông báo được đưa ra ngoài nút có hiệu ứng cắt overflow, nhưng vẫn nằm trong vùng chuông đã chừa chỗ. Badge có kích thước ổn định, hỗ trợ `1`, `9`, `99`, `99+`; bằng 0 thì ẩn. Không đổi cách đọc/đánh dấu thông báo hoặc âm thanh.

## Migration và môi trường

Mới: `backend/migrations/20261124_catalog_stock.sql`, chỉ CREATE một bảng InnoDB với khóa sản phẩm và người cập nhật. Công cụ `scripts/commerce-stock-schema.php` mặc định dry-run, chỉ nhận DB `vynx_test_*`/`vynx_staging_*`; thêm `--apply` để chạy trên DB thử đã kiểm tra.

Đợt này **chỉ sửa và kiểm thử local**. Chưa commit, push, deploy hoặc sửa production. Không ảnh hưởng lần nạp và thanh toán LIVE đã thành công.

Production trước đó chưa có bốn bảng preorder và chưa bật `commerce_preorder_enabled`. Khi phát hành tính năng mới cần sao lưu, kiểm schema thật, áp migration preorder có sẵn nếu còn thiếu, thêm một bảng stock mới, rồi nghiệm thu/bật module theo phê duyệt. Không tự mở nhận cọc chỉ bằng đổi nguồn sản phẩm.

## Kiểm thử và preview

Đã kiểm tra bộ preorder có quote cũ, giá đổi, hai tab, rollback audit, cọc/thu còn lại/hoàn đúng nguồn; hồi quy Cart, Payment và Fulfillment; HTTP cho VPS và Hosting; Playwright cho form stock và huy hiệu thông báo.

Kết quả: preorder **41/41**, Commerce **67/67**, Payment/Stability **92/92**, Fulfillment **47/47**, HTTP đầy đủ **150/150**, Hosting demo legacy **13/13**, trình duyệt stock/badge **48/48**. Kiểm tra cú pháp PHP/JS và whitespace đạt. Bộ test legacy Hosting được cập nhật assertion cho `/hosting` vốn đã chuyển hướng sang catalog chung; không sửa route đang chạy.

Đã xem ảnh thực tế form Hosting trên mobile và huy hiệu `99+`. Script SePay Sandbox được cập nhật theo quy tắc stock mới, nhưng chưa gọi Sandbox hoặc LIVE trong lượt này; không dùng kiểm thử fixture để khẳng định đã nghiệm thu thêm giao dịch ngân hàng thật.

Lệnh:

```powershell
& C:/xampp/php/php.exe tests/commerce-preorder.php
& C:/xampp/php/php.exe tests/commerce.php
& C:/xampp/php/php.exe tests/commerce-payment.php --stability
& C:/xampp/php/php.exe tests/commerce-golive.php
& C:/xampp/php/php.exe tests/checkout-http.php --demo --golive-only --payment-stability
./scripts/preview-commerce.ps1 -Stability
```

Preview của lượt này: `http://127.0.0.1:64979/login`. Admin `checkout-demo-8`, khách `checkout-demo-9`; mật khẩu chung chỉ dùng local `Test-only-login-123!`. Tài khoản thử không dùng được trên website thật. Ảnh kiểm tra nằm ở thư mục Temp `vynx-stock-browser`.

Để rollback sau một release đã được duyệt: bảo toàn đơn/cọc và snapshot đã có; không xóa bảng preorder/ledger. Dừng thu mới theo cờ riêng nếu cần, giữ khả năng tiếp nhận tiền đã chuyển; không mở bank cron song song với SePay.
