# Bản ghép Vynx ngày 13/10/2026

## Kết quả ngày 14/10/2026

Đã commit/push `ed6b305b` và deploy runtime của tất cả nhóm hoàn tất bên dưới. Kiểm chứng đủ 1.208 file không còn khác nội dung; source/config, migration và dữ liệu kinh doanh đã đối chiếu sau cài. Có worker đơn/email mỗi phút, chạy thử thực tế đạt; tự duyệt tài chính và AI khách ngoài ca vẫn OFF. Chưa có proof key tài chính hoặc máy Windows/RDP thật. Backup/giới hạn kiểm thử xem mục 00:11 ngày 14/10 trong `notes/PROGRESS_LOG.md`.

## Phạm vi

1. Meow-AI: giữ dịch vụ AWS và HTTPS hiện có; đưa các commit tài chính có kiểm soát, Console/Hồ sơ dùng chung và đồng bộ danh tính chat lên Vynx. Không đổi phong cách bot, không cấp admin toàn quyền.
2. Hồ sơ: địa chỉ liên hệ/thường trú, chế độ công khai/riêng tư, route hồ sơ người khác; dữ liệu riêng tư không xuất ra public profile. Chặn mua VPS/Hosting/Cronjob khi hồ sơ thiếu; giữ liên kết về trang chỉnh sửa khi xem chính mình.
3. Catalog/checkout: sáu gói nội bộ, tài nguyên và giá từ database, coupon tính ở backend và giữ lượt cùng giao dịch ví. Mua xong có dịch vụ trong lịch sử; chưa có máy Windows/RDP thật.
4. Hàng chờ/email: công tắc nhà cung cấp/duyệt tay/duyệt bot; SMTP chuyển sang worker để checkout không bị treo. Tự duyệt đơn khác với tự duyệt tài chính AI; không tự bật cả hai.
5. Ảnh và tài liệu: thêm frame 188–190, đồng bộ avatar ở forum/ticket/profile, sửa theme tối, tài liệu Windows lab chỉ chuẩn bị offline. Không tạo VM tính phí.

## Bảo vệ production

- Không deploy `config.php`, `.env`, dữ liệu memory, avatar upload, SQL dump hoặc toàn bộ schema.
- Backup source và dump database nằm ngoài webroot. Migration bổ sung: tài chính AI, trường profile, hàng chờ/email và catalog/index coupon. Không reset dữ liệu.
- Không chạy giao dịch thử, cộng/trừ tiền, tạo khách hoặc gửi email thật để smoke test production.
- Tự duyệt tài chính AI giữ OFF. Khóa tài chính riêng chưa cấu hình thì các thao tác cần bằng chứng phải từ chối; không dùng lại khóa bridge.
- Bản đồ hạ tầng/preview và xóa thumbnail local không thuộc release hoàn tất.

## Kiểm chứng

Lệnh thử dùng database tạm; tự dọn sau chạy:

```text
php tests/checkout-http.php --demo --catalog-browser
php tests/checkout-http.php --demo --profile-only --browser
php tests/checkout-http.php --demo --meow-only --browser
php tests/vps-order-workflow.php
php tests/ai-finance.php
php tests/vps-checkout.php
php tests/vps-coupon.php
php tests/support-chat-http.php --ai
```

Nếu bộ browser Meow không tìm thấy Playwright, đặt `VYNX_TEST_PLAYWRIGHT` tới thư viện runtime sẵn có ngoài repo. Đây là phụ thuộc test, không phải phụ thuộc web production.

Commit và bằng chứng deploy cuối được ghi trong `notes/PROGRESS_LOG.md`, không coi mục chuẩn bị là deploy thành công.
