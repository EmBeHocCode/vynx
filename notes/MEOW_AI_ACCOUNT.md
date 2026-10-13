# Tài khoản Meow-AI trong VynxCloud

Ngày cập nhật: 13/10/2026, múi giờ Asia/Ho_Chi_Minh.

## Đăng nhập

- Dùng trang đăng nhập Vynx hiện có, tên tài khoản `meow-ai`.
- Mật khẩu sinh ngẫu nhiên, lưu riêng ngoài webroot và Git; không có mật khẩu mặc định trong source.
- Đăng nhập thành công đi thẳng `/cpanel/meow-ai`, kể cả khôi phục phiên bằng cookie ghi nhớ.
- Production vẫn yêu cầu CAPTCHA theo cấu hình đăng nhập chung; không có ngoại lệ bỏ CAPTCHA cho bot.
- Vai trò `ai_bot`, **không phải admin**. Bot chạy tự động bằng API key server-side, không dùng mật khẩu dashboard để gọi API.

## Quyền riêng

| Được phép | Không được phép |
| --- | --- |
| Kiểm tra kết nối Meow-AI | Đọc/đổi cấu hình shop hoặc API key |
| Tạo, đọc, đổi tên, lưu trữ hội thoại của chính tài khoản | Đọc/sửa hội thoại của admin khác |
| Chat với Meow-AI, lịch sử lưu backend | Xem thông tin khách, đơn hàng, VPS, thanh toán, ví |
| Đổi giao diện sáng/tối, đăng xuất | Check-in/Check-out thay chủ shop/nhân viên |

Backend bootstrap chặn route ngoài danh sách cho phép; API Meow kiểm tra quyền thao tác, CSRF và chủ sở hữu hội thoại. Không chỉ ẩn nút trên giao diện. Form sửa thành viên không thể nâng quyền hoặc cấp API token cho bot; chủ shop vẫn có thể khóa tài khoản, đổi mật khẩu (thu hồi các phiên đăng nhập).

## Danh tính trong chat hỗ trợ

```mermaid
flowchart LR
    Customer[Khách gửi tin] --> Vynx[Vynx lưu ticket]
    Vynx --> Shift{Có nhân viên Check-in?}
    Shift -->|Có| Human[Nhân viên trả lời]
    Shift -->|Không, AI đã bật| Bridge[Backend gọi Meow-AI qua HTTPS]
    Bridge --> Guard[Kiểm tra ca trực, ticket, lượt gửi và tài khoản bot]
    Guard --> Reply[Lưu trả lời với user_id của meow-ai]
    Login[Đăng nhập meow-ai] --> Own[Dashboard riêng: chỉ hội thoại của bot]
```

`vynx_ai_bot_accounts` ánh xạ bot `meow-ai` tới một dòng `users`; FK ngăn xóa nhầm tài khoản đang được đăng ký. Các phản hồi hỗ trợ mới dùng user_id thật, không tạo admin giả. Phản hồi cũ có sender NULL được giữ nguyên. Nếu tài khoản bot thiếu/khóa, hệ thống không gửi dưới một danh tính khác và giữ nguyên tin khách.

**Lưu ý:** tài khoản riêng không tự cấp quyền đọc tất cả ticket hoặc đưa chat khách vào dashboard bot. Lịch sử hỗ trợ nằm trong ticket; context gửi Meow giới hạn theo cuộc chat, không chứa email/mật khẩu. Dashboard chat riêng lưu bảng `vynx_ai_conversations`/`vynx_ai_messages`. Đây không phải tính năng executor quản trị nghiệp vụ.

## Cài đặt và bảo trì

1. Sao lưu source và DB, áp dụng `backend/migrations/20261013_meow_bot_account.sql` với DB hiện có; không import lại `database/schema.sql` lên production.
2. Tạo file chứa mật khẩu ngẫu nhiên 20–128 byte ở thư mục private ngoài webroot, chỉ cho quản trị viên đọc.
3. Chạy `php scripts/provision-meow-account.php --password-file=PRIVATE_PATH` bằng CLI. Lần chạy lại giữ nguyên ID và mật khẩu; trùng tên tài khoản chưa đăng ký bot sẽ dừng, không chiếm tài khoản đó.
4. Đăng nhập, kiểm tra chat riêng; thử `/cpanel/settings` phải 403. Với admin, chỉ bật AI hỗ trợ ngoài ca khi chủ shop muốn; triển khai tài khoản không tự đổi cài đặt/ca trực.
5. Đổi mật khẩu/khóa bằng quản lý thành viên. Không sửa role/token của bot bằng SQL tùy tiện.

## Kiểm thử

Các fixture tạo DB/session tạm, không dùng dữ liệu khách thật:

```text
php tests/meow-ai.php
php tests/admin-user-security.php
php tests/auth-security.php
php tests/checkout-http.php --demo --meow-only --browser
php tests/support-chat-http.php --ai-only
php tests/support-chat-http.php
node --test tests/support-chat-client.cjs
```

Browser test cần Playwright và Chromium/Edge, tùy chọn `VYNX_TEST_NODE`/`VYNX_TEST_PLAYWRIGHT`. Kiểm tra desktop/mobile, sáng/tối, giới hạn quyền, CSRF, sở hữu, đăng xuất, lưu lịch sử, danh tính trả lời và Check-in/Check-out.

Xem [nhật ký triển khai và kết quả kiểm chứng](MEOW_AI_ACCOUNT_DEPLOY_LOG.md).
