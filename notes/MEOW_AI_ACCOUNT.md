# Tài khoản Meow-AI trong VynxCloud

Ngày cập nhật: 14/10/2026, múi giờ Asia/Ho_Chi_Minh.

## Đăng nhập

- Dùng trang đăng nhập Vynx hiện có, tên tài khoản `meow-ai`.
- Mật khẩu sinh ngẫu nhiên, lưu riêng ngoài webroot và Git; không có mật khẩu mặc định trong source.
- Đăng nhập thành công vào `/home`, dùng Console có sẵn như tài khoản user. Menu Tài khoản vẫn có Hồ sơ, nhật ký, biến động số dư; mục Nghiệp vụ Meow-AI chỉ có Tài chính. Logo dẫn về Landing `/`. Cookie ghi nhớ giữ nguyên quyền giới hạn.
- Production vẫn yêu cầu CAPTCHA theo cấu hình đăng nhập chung; không có ngoại lệ bỏ CAPTCHA cho bot.
- Vai trò `ai_bot`, **không phải admin**. Bot chạy tự động bằng API key server-side, không dùng mật khẩu dashboard để gọi API.

## Quyền riêng

| Được phép | Không được phép |
| --- | --- |
| Xem Landing qua logo | Đọc/đổi cấu hình shop hoặc API key |
| Giữ dữ liệu hội thoại cũ trong database, không xóa | Tự chat với Meow-AI hoặc đọc/sửa hội thoại admin |
| Thực hiện nghiệp vụ tài chính trong phạm vi policy | Truy cập toàn bộ hồ sơ khách, đơn hàng hoặc thao tác VPS |
| Console, Hồ sơ, avatar/khung, tên hiển thị, đổi mật khẩu của chính bot | Tạo API token, đổi IP API, sửa role/ví/định danh người khác qua hồ sơ |
| Nhật ký, biến động số dư và thông báo của chính bot | Mua dịch vụ, nạp tiền, rút affiliate hoặc cấu hình provider |
| Trang tài chính chuyên biệt theo policy và bằng chứng | Bỏ qua hạn mức, bằng chứng, ca trực hoặc tự đổi policy tài chính |
| Đổi giao diện sáng/tối, đăng xuất | Check-in/Check-out thay chủ shop/nhân viên |

Backend bootstrap chặn route ngoài danh sách cho phép; API Meow kiểm tra quyền thao tác, CSRF và chủ sở hữu hội thoại. Không chỉ ẩn nút trên giao diện. Form sửa thành viên không thể nâng quyền hoặc cấp API token cho bot; chủ shop vẫn có thể khóa tài khoản, đổi mật khẩu (thu hồi các phiên đăng nhập).

## Console và Hồ sơ

| Đường dẫn | Chức năng |
| --- | --- |
| `/home` | Console Vynx hiện có, cùng page/layout/theme với user; xem danh mục nhưng không hiện nút mua cho bot, không cấp phát dịch vụ |
| `/customer/profile` | Đổi tên hiển thị, crop/tải avatar, chọn khung, đổi mật khẩu; không bắt bot nhập email/điện thoại/CCCD |
| `/customer/log`, `/customer/balance` | Chỉ lịch sử của tài khoản đăng nhập; ID khách gửi qua query không đổi phạm vi |
| `/` | Landing, không hiện chat hỗ trợ cho tài khoản bot |
| `/cpanel/meow-ai` | Đường dẫn cũ chuyển bot về `/home`; chat admin với Meow vẫn hoạt động |
| `/cpanel/meow-finance` | Lớp tài chính riêng, xem [quyền, bằng chứng và hạn mức](MEOW_AI_FINANCE.md) |

API sửa tên bot chỉ chấp nhận `action=changeInfo`, `name`, `csrf_token`. Backend kiểm tra lại mapping và trạng thái tài khoản, không nhận user ID/role/token/số tiền từ trình duyệt. API tạo token hoặc đổi IP cũ vẫn không được mở cho bot. Tên có 2-80 ký tự, không nhận mã HTML/control character.

Không tạo Console/Hồ sơ mới cho bot. Hồ sơ giữ bố cục menu tài khoản bên trái và form bên phải hiện có. Khác biệt nằm ở chức vụ `ai_bot`, mục nghiệp vụ và quyền backend, không phải một ứng dụng giao diện riêng. Tài chính vẫn phục vụ bot theo policy; chat cpanel chỉ dành cho admin, API chat từ bot trả 403. Tái sử dụng Console không cấp toàn quyền admin.

Mật khẩu bot mới phải giữ mức 20-128 byte như lúc provision, cần mật khẩu hiện tại và CSRF; đổi thành công thu hồi các phiên/cookie ghi nhớ, sau đó đăng nhập lại. Không mở trang/API bảo mật cũ dùng API token hoặc liên kết Telegram cho bot. Avatar/khung dùng API upload hiện có, giữ kiểm tra MIME/kích thước và lưu vào thư mục local/server, không đưa ảnh tải lên vào Git.

Bản mở Console/Hồ sơ đã có trong release `ed6b305b`; điều chỉnh logo/quyền tự chat ngày 14/10/2026 đã triển khai production với `530c867c`. Không đổi persona/memory của Meow, không tự bật duyệt tài chính hoặc sửa dữ liệu cũ.

## Danh tính trong chat hỗ trợ

```mermaid
flowchart LR
    Customer[Khách gửi tin] --> Vynx[Vynx lưu ticket]
    Vynx --> Shift{Có nhân viên Check-in?}
    Shift -->|Có| Human[Nhân viên trả lời]
    Shift -->|Không, AI đã bật| Bridge[Backend gọi Meow-AI qua HTTPS]
    Bridge --> Guard[Kiểm tra ca trực, ticket, lượt gửi và tài khoản bot]
    Guard --> Reply[Lưu trả lời với user_id của meow-ai]
    Login[Đăng nhập meow-ai] --> Console[Console Vynx có sẵn]
    Console --> Profile[Hồ sơ tài khoản bot]
    Console --> Own[Nghiệp vụ: tài chính có guard]
    Console --> Landing[Logo về Landing]
```

`vynx_ai_bot_accounts` ánh xạ bot `meow-ai` tới một dòng `users`; FK ngăn xóa nhầm tài khoản đang được đăng ký. Các phản hồi hỗ trợ mới dùng user_id thật, không tạo admin giả. Phản hồi cũ có sender NULL được giữ nguyên. Nếu tài khoản bot thiếu/khóa, hệ thống không gửi dưới một danh tính khác và giữ nguyên tin khách.

Tên hiển thị, avatar và khung trong chat hỗ trợ lấy từ **Hồ sơ tài khoản `meow-ai` trên Vynx**, không lấy từ Hồ sơ dashboard Meow-AI ở server riêng. Đổi trong `/customer/profile` của bot như với tài khoản user; không cần sửa tên/đường dẫn ảnh trong JavaScript hoặc tạo một bộ cấu hình bot nữa.

- Ngoài ca khi AI bật và mapping hợp lệ: đầu khung chat hiển thị tên, avatar và khung của bot; nhãn “Meow-AI hỗ trợ”. Trong ca: đầu khung trở về “Chat hỗ trợ Vynx”, nhãn “Đội ngũ Vynx hỗ trợ”, nhân viên giữ Hồ sơ riêng. Admin Check-in/Check-out tại Dashboard home `/cpanel/home`; thao tác này không tự bật AI.
- Tin bot đã lưu dùng Hồ sơ hiện tại qua join `users`, đồng bộ với phần ticket khách/admin. Avatar mặc định vẫn hiển thị nếu bot chưa tải ảnh lên; URL ngoài ứng dụng hoặc file thiếu bị thay bằng ảnh mặc định.
- Khi cuộc chat đang mở và đã có ticket, polling mỗi 5 giây cập nhật cả tên/ảnh/khung trên tin bot đã hiển thị. Ảnh khung APNG là lớp `<img>` riêng, không ép thành ảnh tĩnh; không tạo lại node ảnh khi URL không đổi. Khung không chặn thao tác bên dưới.
- API chỉ đưa ra `user_id`, `sender_name`, `avatar_url`, `frame_url` từ mapping bot hợp lệ. Trình duyệt không được gửi tên/ảnh để thay danh tính bot; không trả email, mật khẩu, token hay khóa AI.

Xem [nhật ký đồng bộ Hồ sơ trong chat](MEOW_AI_SUPPORT_PROFILE_LOG.md). Thay đổi này không mở quyền đọc ticket cho tài khoản bot và không đổi quy tắc Check-in/Check-out hoặc duyệt tài chính.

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

Xem [nhật ký triển khai tài khoản](MEOW_AI_ACCOUNT_DEPLOY_LOG.md) và [nhật ký Console/Hồ sơ dùng chung](MEOW_AI_CONSOLE_LOG.md).
