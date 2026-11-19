# Hỗ trợ nhanh và cảnh báo bảo mật tài khoản

## Phạm vi

Đây là phần bổ sung source ngày 19/11/2026. Kiểm thử dùng database local ngẫu nhiên và bộ gửi mail giả; không đồng nghĩa đã phát hành, đã gửi email thật hoặc đã xác minh SMTP production.

- Ticket Console vẫn là yêu cầu hỗ trợ có lịch sử riêng.
- Hỗ trợ nhanh mở widget chat khách ngay trong Console, dùng cùng bộ xử lý với landing. Chat tạm vẫn có `channel=landing_chat`, không biến thành ticket Console `channel=console`.
- Meow-AI/nhân viên phản hồi theo cấu hình ca hỗ trợ có sẵn. Luồng này không cấp quyền chat admin cho khách.
- Cảnh báo bổ sung quan sát và thông báo, không thay thế kiểm tra mật khẩu, 2FA, CSRF, quyền sở hữu hoặc phiên đăng nhập.

## Luồng hỗ trợ nhanh

`frontend/layouts/app/header.php` và `sidebar.php` dùng nút `data-support-chat-open` thay link Telegram/Ticket. Header nạp CSS/JS và view `frontend/layouts/landing/support-chat.php` theo ngữ cảnh Console. View chỉ gửi route nội bộ, CSRF và thông tin hiển thị tới browser; không chứa key Meow-AI.

Widget dùng `POST /model/support-chat`, các ràng buộc user/guest/visit và vòng đời có sẵn. Tải lại hoặc rời trang vẫn kết thúc chat tạm. Ticket thường không bị xóa bởi thao tác kết thúc chat nhanh.

Console sản phẩm cho phép khách chưa đăng nhập xem một số trang, nên cũng nạp widget cho khách để nút Hỗ trợ nhanh không bị mất tác dụng. Khách dùng danh tính guest riêng, không được mượn user ID hoặc lịch sử của người đã đăng nhập. Tài khoản bot không được nạp widget này.

## Sự kiện bảo mật

| Sự kiện | Điểm ghi nhận | Điều kiện |
| --- | --- | --- |
| Trình duyệt mới | `vynx_establish_authenticated_session` → `vynx_security_after_login` | Sau khi xác thực và lập phiên thành công |
| Nhiều lần sai mật khẩu | `controllers/client/login.php` | Từ ngưỡng lần sai thứ 5, chống lặp cảnh báo theo tài khoản trong 15 phút |
| Đổi mật khẩu | `controllers/client/updatepassword.php` | Chỉ sau khi thay đổi đã thành công và thu hồi phiên cũ |
| Đặt lại mật khẩu | `controllers/client/forgotpasword.php` | Token hợp lệ, còn hạn, được dùng thành công đúng một lần |
| Bật/tắt 2FA | `controllers/client/authenticator.php` | OTP đúng và UPDATE trạng thái thành công |

Cookie `vynx_known_browser` là chuỗi ngẫu nhiên 256 bit, HttpOnly, SameSite=Lax, Secure khi HTTPS và có phạm vi base path của website. Database chỉ giữ SHA-256 của cookie theo từng user, không giữ token thô. Cookie nhận diện **không phải** cookie đăng nhập và không cấp quyền truy cập.

Đổi IP, Wi-Fi hoặc 4G không tự tạo cảnh báo trình duyệt mới. Xóa cookie hoặc dùng cửa sổ ẩn danh có thể tạo cảnh báo mới dù vẫn là cùng máy. User-Agent chỉ dùng làm nhãn trình duyệt/hệ điều hành, không phải bằng chứng nhận diện thiết bị vật lý. Lượt đầu tiên sau khi bật chức năng cũng là một trình duyệt chưa được ghi nhận, không đồng nghĩa bị tấn công.

## Lưu và gửi cảnh báo

`backend/services/security_alerts.php` quản lý hai bảng:

- `account_known_devices`: quan sát trình duyệt của từng user.
- `account_security_events`: lịch sử và trạng thái hàng chờ email.

Sự kiện và chuông thông báo được ghi trong cùng transaction. Lịch sử chỉ lấy theo `user_id` từ phiên, không lấy ID người khác từ form. Chuông liên kết tới `/customer/security`. Không trả địa chỉ nhận email, dấu băm trình duyệt hoặc token trong danh sách lịch sử.

Email gửi tới email của tài khoản tại thời điểm phát sinh sự kiện. Nội dung chỉ có loại hoạt động, thời gian, IP, tên trình duyệt và link trang Bảo mật; không gửi mật khẩu, OTP, khóa 2FA hoặc cookie. HTML được escape; link lấy từ `VYNX_PUBLIC_ORIGIN` HTTPS tin cậy, mặc định `https://vynxcloud.me`, không lấy từ Host của request.

Không gọi SMTP trong HTTP đăng nhập. Worker giới hạn tối đa 3 email/tài khoản/giờ, mỗi sự kiện thử tối đa 3 lần, có khoảng nghỉ giữa các lần. Cảnh báo quá 24 giờ vẫn giữ trong lịch sử nhưng không gửi email trễ nữa. SMTP tắt thì giữ hàng chờ và không tiêu hao số lần thử.

`sent` nghĩa là SMTP đã nhận thư, không đảm bảo thư vào Inbox. Nếu worker dừng đúng lúc SMTP đã nhận nhưng DB chưa ghi thành công, có thể gửi lặp khi thử lại; đây không phải bảo đảm gửi đúng một lần tuyệt đối.

## Chuẩn bị phát hành

1. Đối chiếu và sao lưu các file production hiện có; không ghi đè những thay đổi khác ngoài task.
2. Chạy có chủ đích migration `backend/migrations/20261119_account_security_alerts.sql` bằng tài khoản triển khai. Có thể chạy lại; request web không tự tạo bảng.
3. Kiểm tra SMTP trong cpanel. Gmail bật xác minh hai bước là điều kiện, chưa chứng minh App Password đang cấu hình còn hợp lệ. Không dùng mật khẩu đăng nhập Google hoặc gửi App Password qua chat.
4. Chạy `php scripts/process-security-alerts.php` để kiểm tra khô: chỉ trả số hàng chờ và trạng thái sẵn sàng, không mở SMTP.
5. Khi chủ dự án duyệt phát hành chức năng, cấu hình scheduler mỗi phút gọi `php scripts/process-security-alerts.php --send --limit=5`. Script chỉ CLI; chỉ gửi cảnh báo do hoạt động tài khoản phát sinh, không tự tạo thư thử. Kiểm tra xác thực SMTP không thay thế kiểm tra thư đến hộp thư.

Worker chủ động đọc múi giờ của website và đồng bộ PHP/MySQL, không phụ thuộc múi giờ hệ điều hành. Điều này tránh để cảnh báo mới bị chờ sai giờ trên server UTC.

## Các lớp bảo vệ tài khoản hiện có

Các điểm dưới đây được đối chiếu source, không phải tuyên bố toàn bộ website đã qua kiểm toán bảo mật:

- Mật khẩu mới dùng Argon2id khi PHP hỗ trợ, nếu không dùng bcrypt. Tài khoản SHA-1 cũ được nâng hash sau khi xác thực đúng (`auth_security.php`).
- Xác thực hai bước OTP, chống CSRF và kiểm soát tốc độ ở các luồng đăng nhập/khôi phục đang có; nhiều lần sai có thể khóa tài khoản theo cơ chế `banned` hiện tại (`login.php`, `authenticator.php`, `forgotpasword.php`).
- Session được đổi ID sau đăng nhập, có thời hạn và theo dõi thiết bị. Token ghi nhớ/reset mới chỉ lưu digest; reset dùng một lần, đổi/reset mật khẩu thu hồi phiên cũ. Cookie xác thực dùng HttpOnly, SameSite và Secure khi HTTPS (`auth_security.php`).
- Phân quyền quản trị theo vai trò và quyền nghiệp vụ; danh tính `ai_bot` không tự có quyền admin (`admin_permissions.php`). Chat hỗ trợ tiếp tục kiểm tra phiên, CSRF và quyền truy cập cuộc hội thoại bằng backend hiện có.
- Phần bổ sung này ghi cảnh báo trình duyệt mới, nhiều lần sai mật khẩu, đổi/reset mật khẩu và bật/tắt 2FA vào chuông, lịch sử riêng của chủ tài khoản và hàng chờ email (`security_alerts.php`).

Chưa triển khai trong task: cảnh báo mọi thay đổi mật khẩu do quản trị viên thực hiện, xác minh sở hữu email riêng cho tài khoản mật khẩu, phát hiện chiếm tài khoản bằng vị trí địa lý, sao lưu tự động ngoài server hoặc cam kết chống mọi cuộc tấn công.

Nếu chưa có hai bảng, phần cảnh báo không hoạt động nhưng không tự migration hoặc làm hỏng xác thực đang dùng. Trong trường hợp lưu cảnh báo lỗi, chỉ log loại lỗi, không log exception đầy đủ hoặc dữ liệu nhạy cảm.

## Gmail và giới hạn hiện tại

- SMTP hiện dùng PHPMailer và thông tin host/cổng/TLS/tài khoản trong cấu hình server. Gửi bằng App Password không cần Gmail API key hoặc thay cấu hình Google Login.
- Nếu tài khoản không được Google cho tạo App Password, cần phương án OAuth2/Gmail API riêng; nhánh này chưa triển khai.
- Tài khoản mật khẩu hiện chưa có bước xác minh sở hữu email chuyên biệt. Email cảnh báo không thay thế bước xác minh này.
- Cơ chế khóa bằng `users.banned` sau nhiều lần sai mật khẩu vẫn giữ như source hiện tại; chưa chuyển thành cooldown tự mở. Không dùng tài khoản khách thật để thử nhập sai nhiều lần.
- Lịch sao lưu tự động/ngoài server, mã hóa bản backup và thử khôi phục là phạm vi riêng; chức năng xuất SQL thủ công không đồng nghĩa đã có đủ các cơ chế đó.

## Kiểm thử

Các bộ thử tạo và tự xóa database riêng, không dùng chat khách hoặc gọi model thật:

```text
php tests/security-alerts.php
php tests/auth-security.php
node tests/support-chat-client.cjs
php tests/checkout-http.php --demo --profile-only --browser
php tests/support-chat-http.php --browser-only --console-browser --module=<đường-dẫn-playwright> --channel=msedge
```

Với bộ thử hồ sơ, đặt `VYNX_PLAYWRIGHT_MODULE` tới package Playwright sẵn có. Các kiểm tra bao gồm cô lập tài khoản, chống gửi lặp, lỗi SMTP, email quá hạn, Cookie nhận diện, OTP sai, reset token dùng lại, giới hạn hiển thị trên mobile và việc chat nhanh không điều hướng sang Ticket.
