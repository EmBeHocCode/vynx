# Xác nhận email và khôi phục tài khoản

## Phạm vi

Nguồn bổ sung ngày 20/11/2026. Tách mã email sáu số khỏi OTP của Google Authenticator; không thay hoặc tắt xác thực hai bước của tài khoản.

- `/forgot-password` hỗ trợ tìm tên đăng nhập hoặc đặt lại mật khẩu qua email đã liên kết.
- `/customer/profile` yêu cầu mã gửi về **email hiện tại** trước khi lưu hồ sơ cá nhân, gồm cả lần bổ sung thông tin đầu tiên.
- Tài khoản bot vẫn dùng nhánh đổi tên riêng; không nhận quyền sửa hồ sơ khách hàng.
- Mẫu email dùng nền graphite, nội dung sáng, accent hồng Vynx và bản plain text. Mã chỉ có trong thư, không có trong JSON hoặc log ứng dụng.

Tên người gửi thư tài khoản dùng thương hiệu cố định `VynxCloud`, không lấy nguyên tiêu đề SEO của website. Tiêu đề mã/cảnh báo chỉ mô tả thao tác và thương hiệu. PHPMailer tự tạo Message-ID duy nhất với hostname `vynxcloud.me`, không lấy `127.0.0.1` hoặc Host của request. Địa chỉ gửi và thông tin xác thực SMTP được giữ nguyên. Việc chuẩn hóa này không chứng minh hoặc bảo đảm thư hết vào Spam/tab Quảng cáo; cần đối chiếu kết quả trên hộp thư nhận.

## Luồng khôi phục

1. Khách nhập email, chọn tìm tên đăng nhập hoặc đặt lại mật khẩu. Backend kiểm CSRF và CAPTCHA nếu đang bật.
2. `vynx_email_code_issue()` tạo challenge ID ngẫu nhiên 128 bit và mã sáu số bằng `random_int()`. Database chỉ giữ hash bcrypt của mã.
3. Mã gửi tới email đọc từ tài khoản, không tới địa chỉ nhận tùy ý. Email không tìm thấy, trùng nhiều tài khoản, tài khoản khóa hoặc bot không được cấp quyền khôi phục; giao diện vẫn nhận câu tiếp nhận chung.
4. `vynx_email_code_consume()` khóa tài khoản và challenge bằng `FOR UPDATE`, kiểm mục đích, phiên trình duyệt, hạn, số lần thử và phiên bản thông tin tài khoản.
5. Mã đúng dùng một lần. Tìm username chỉ trả tên đăng nhập sau xác nhận. Reset mật khẩu lưu hash mới, thu hồi mọi session/token ghi nhớ, ghi cảnh báo và yêu cầu đăng nhập lại; không tự mở khóa tài khoản hoặc tắt 2FA.

Đường dẫn reset đã gửi theo cơ chế cũ vẫn được giữ tương thích. Endpoint legacy còn phát/tiêu thụ link; giao diện mới mặc định dùng mã email. Mỗi cơ chế vẫn phải kiểm CSRF và quyền sở hữu yêu cầu của chính nó.

## Luồng đổi hồ sơ

`requestInfoCode` và `changeInfo` dùng cùng endpoint `/model/update/info` và cùng bước chuẩn hóa/kiểm tra hồ sơ hiện có. Mã được gắn với toàn bộ dữ liệu dự định lưu, không gắn với thời điểm lưu động.

- Email nhận mã được đọc lại từ tài khoản đang đăng nhập, không lấy từ ô email mới.
- Sửa nội dung sau khi gửi mã sẽ làm yêu cầu cũ không hợp lệ. Backend vẫn chặn nếu bỏ hoặc can thiệp JavaScript.
- Xác nhận mã, cập nhật hồ sơ và đánh dấu đã dùng nằm cùng transaction. Trùng email/điện thoại/CCCD được kiểm lại bên trong transaction.
- Đổi email/điện thoại hủy các link reset cũ, thu hồi phiên khác và token ghi nhớ; giữ session hiện tại.
- Thông báo `profile_changed` lưu email cũ làm người nhận để chủ hộp thư cũ biết tài khoản vừa được thay đổi.

## Giới hạn bảo vệ

| Điều kiện | Giá trị |
| --- | --- |
| Hiệu lực mã | 10 phút, theo Unix time, không lệ thuộc múi giờ MySQL |
| Nhập sai | Tối đa 5 lần/challenge |
| Gửi lại | Ít nhất 60 giây, tối đa 5 mã/email/giờ, dùng chung các mục đích |
| Gửi theo IP | Tối đa 20 yêu cầu/giờ |
| Xác nhận theo IP | Tối đa 50 lượt/15 phút |

Bucket được băm, lưu trong DB và khóa khi cập nhật; đổi trình duyệt không xóa giới hạn theo email/IP. Gửi lại vô hiệu hóa mã cũ cùng mục đích. Lỗi gửi SMTP khiến mã vừa phát không dùng được. Địa chỉ email và mã thô không được ghi vào log chẩn đoán.

Các giới hạn không thay thế firewall/WAF hoặc chính sách bảo vệ Gmail. Nội dung phản hồi khôi phục được thống nhất nhưng thời gian xử lý chưa có hàng chờ độc lập/đệm thời gian tuyệt đối, nên không khẳng định đã loại bỏ mọi suy đoán email qua timing. Mã lưu bằng hash nhưng entropy vẫn là sáu số, vì vậy giới hạn thử và hết hạn là bắt buộc.

Đổi email hiện xác nhận qua hộp thư **cũ**, đúng phạm vi yêu cầu; chưa có bước chứng minh quyền sở hữu hộp thư **mới**. Nhập sai email mới có thể cần quản trị viên hỗ trợ. Tài khoản khóa, email trùng hoặc không truy cập được hộp thư cần xử lý hỗ trợ, không tự bỏ qua kiểm tra. Quản trị viên sửa tài khoản qua cpanel không thuộc luồng xác nhận hồ sơ của chủ tài khoản này.

Chưa bổ sung lịch dọn challenge/bucket hết hạn hoặc sao lưu tự động ngoài server trong task này. Trước vận hành mở bán cần có retention, theo dõi lỗi SMTP, kiểm tra khả năng nhận thư và khôi phục backup riêng.

## File và kiểm thử

- `backend/services/email_codes.php`: phát, gửi, giới hạn, tiêu thụ mã và khôi phục.
- `backend/services/account_email.php`: mẫu thư và SMTP; `auth_email.php`/`security_alerts.php` tái sử dụng mẫu/bộ gửi mới.
- `backend/controllers/client/forgotpasword.php`, `updateinfo.php`: kiểm phiên/CSRF, nhận form và gọi nghiệp vụ.
- `frontend/pages/auth/forgot-password.php`, `login.php`, `frontend/pages/account/index.php`: form khôi phục và xác nhận hồ sơ.
- `backend/migrations/20261120_account_email_codes.sql`: thêm hai bảng, không tự chạy từ web.

```text
php tests/email-codes.php
php tests/account-email-headers.php
php tests/security-alerts.php
php tests/auth-security.php
php tests/checkout-http.php --demo --profile-only --browser
```

Bộ HTTP/browser dùng database ngẫu nhiên và PHPMailer giả trong `tests/fixtures/checkout/mail-stub.php`, không gửi thư thật. Route đọc hộp thư giả chỉ tồn tại trong router fixture, yêu cầu header điều khiển và thư mục test đúng mẫu; không được phát hành file test lên production. SMTP chấp nhận thư không đồng nghĩa thư đã vào Inbox; cần người nhận xác nhận.

Một mail mẫu đã được chủ dự án cho phép gửi tới email liên kết của `meowadmin`; mã mẫu không phải challenge thật và không thay đổi tài khoản.

## Phát hành

Đối chiếu/sao lưu đúng file trên production trước khi thay. Chạy migration có chủ đích, lint bằng PHP trên server, cài các service trước controller/view và kiểm tra hash sau cài. Không ghi đè config, secret hoặc database tài khoản khách. Worker `VynxSecurityAlerts` xử lý cảnh báo mỗi phút sau khi được phép bật; mã xác nhận email gửi trực tiếp theo yêu cầu người dùng, không phụ thuộc worker cảnh báo.
