# Phát hành tồn hàng, đặt trước và huy hiệu thông báo

Ngày 24/11/2026, giờ Việt Nam. Phát hành theo yêu cầu trực tiếp commit, push và deploy của chủ website.

## Kết quả

Code `4876ca50a57a80d02b042ac1d9934f76bfbbf0f8` đã được push fast-forward lên GitHub `main` và `codex/vynx-catalog-release-20261026`, sau đó deploy lên `https://vynxcloud.me`.

Đã xác minh **18 file runtime** đúng SHA256 manifest; thêm đủ **5 bảng**, schema không thiếu hoặc khác cấu trúc mong đợi. Chỉ option `commerce_preorder_enabled` được bật từ chưa cấu hình sang `1`, cùng audit `preorder_module_activated`. Giữ nguyên toàn bộ cờ Payment, bank ownership, gateway, cutover, config và credential SePay.

Không sửa giá, tên, số lượng gói, tài khoản, ví hoặc dữ liệu dịch vụ. Không tạo thử Order/cọc/thanh toán trên production. Khi kích hoạt có 0 dòng tồn hàng thủ công và 0 offer đang mở; vì vậy không tự biến sản phẩm hiện có thành hết hàng hoặc tự mở nhận cọc hàng loạt.

## Cách sử dụng

1. Cpanel → **VPS → Gói VPS → Sửa**, hoặc **Hosting → Gói Hosting → Sửa**.
2. Trong **Tồn hàng và đặt trước**, chọn **Hết hàng, chờ có hàng**, bật nhận đặt trước, nhập ngày dự kiến và lý do, rồi lưu.
3. Khách mới được chọn Đặt trước cho gói đó. Gói còn hàng, bảo trì hoặc nguồn cấp chưa xác minh không được tạo preorder mới, kể cả gọi API trực tiếp.
4. Khi hàng về, chuyển gói về **Còn hàng**, rồi xử lý từng đơn đã cọc tại **Đơn đặt trước** để chốt hạn thanh toán còn lại và enqueue email/thông báo. Không tự sửa ETA hoặc hủy các đơn đã có.

Lưu tồn hàng không reload và có kiểm version hai tab. Thanh toán cọc vẫn theo chính sách 50%; phải trả đủ mới cấp dịch vụ. Thay trạng thái hàng không trực tiếp thu hoặc hoàn tiền.

Huy hiệu chuông được chuyển ra ngoài phần nút bị cắt overflow, có chừa chỗ và hỗ trợ `99+`. Khách cần tải mới trang để nhận CSS/JS phiên bản mới.

## Kiểm chứng

Trước deploy: preorder **41/41**, Commerce **67/67**, Payment/Stability **92/92**, Fulfillment **47/47**, HTTP **150/150**, Hosting legacy **13/13**, Playwright stock/badge **48/48**. Đã kiểm tra sáng/tối và độ rộng 320/390/768/1440px, cùng xem ảnh form và badge thực tế.

Schema production được đọc lại trước phát hành: **86 bảng**. Clone local chỉ chứa DDL, không có dữ liệu người dùng/tài chính. Áp migration trên clone thêm đúng 5 bảng, lặp lại không tạo trùng. Bảng mới:

- `commerce_preorder_offers`
- `commerce_preorders`
- `commerce_preorder_payments`
- `commerce_preorder_refunds`
- `commerce_catalog_stock`

Các file migration chỉ CREATE bảng; không ALTER/DROP bảng cũ. Bộ bảo vệ phát hành ban đầu dừng ở mệnh đề khóa ngoại `ON DELETE SET NULL` vì coi nhầm từ DELETE là lệnh xóa dữ liệu. Sau khi giới hạn ngoại lệ đúng mệnh đề DDL này, chạy lại migration idempotent, giữ nguyên các bảng đã tạo và hoàn tất 5 bảng. Chưa bật module trong lúc schema còn thiếu.

Sau deploy lúc 19:04:50: schema hợp lệ; fingerprint ví, ledger, hóa đơn, Payment/inbox, dịch vụ và catalog giống backup trước release. Chỉ cờ preorder thay đổi như dự kiến. Wallet, QR mới, receipt và TOPUP đều bật, bank cron cùng tài khoản vẫn bị chặn.

HTTP: `/` và `/login` trả 200; CSS thông báo và hai JS mới trả 200 với đúng nội dung mới; `/api/deposit/status` chưa đăng nhập trả 401, webhook GET trả 405. Không có lỗi PHP trong phản hồi đã kiểm tra. Tác vụ web không bị restart hoặc đưa vào bảo trì; worker tiếp tục có heartbeat `ok`.

Có 5 outbox thông báo ở Review từ trước release, không tự gửi lại. Đối soát API LIVE định kỳ vẫn chưa cấu hình, không nằm trong đợt này. Không coi kiểm thử fixture là nghiệm thu một giao dịch cọc hoặc email LIVE mới; thao tác có tiền thật do chủ website tự thực hiện khi cần.

## Sao lưu và rollback

Release riêng trên server, ngoài webroot:

`C:/Sites/VynxCloud-secrets/releases/stock-preorder-20261124-42d683b1/`

Full SQL backup **437.716 bytes**, SHA256 `5dff7de9b56f94d6b99ad3100f5260f64d307d8fda97a93d5d1cbde79a3424bb`. Backup chỉ ở server; không tải dữ liệu người dùng/tài chính về local. Thư mục giữ manifest, file trước thay đổi, bằng chứng clone, inspection, migration, activation và verification.

Rollback phải xét đơn/cọc đã phát sinh: ngừng nhận đặt trước mới nếu cần nhưng giữ xử lý khoản đã chuyển, đối soát đơn trước khi khôi phục code. Không xóa bảng preorder/stock, không trả DB về backup đè giao dịch mới, không bật bank cron làm writer thứ hai. Giữ ETA, khoản cọc và lịch sử đã chốt của từng đơn.

Thay đổi sẵn có tại `frontend/pages/admin/index.php` không bị gộp vào commit này hoặc ghi đè khi deploy; file đó được kiểm hash bảo vệ.
