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

Phần bên dưới bổ sung mail chào mừng, biên nhận, nhắc hạn và chiến dịch ưu đãi. Trạng thái phát hành thực tế được ghi riêng ở cuối tài liệu; kết quả test local không tự chứng minh người nhận đã nhận được thư trên production.

Đối chiếu/sao lưu đúng file trên production trước khi thay. Chạy migration có chủ đích, lint bằng PHP trên server, cài các service trước controller/view và kiểm tra hash sau cài. Không ghi đè config, secret hoặc database tài khoản khách. Worker `VynxSecurityAlerts` xử lý cảnh báo mỗi phút sau khi được phép bật; mã xác nhận email gửi trực tiếp theo yêu cầu người dùng, không phụ thuộc worker cảnh báo.

## Mail vòng đời khách hàng và ưu đãi

### Các loại thư

| Loại | Thời điểm xếp hàng | Nguồn dữ liệu, điều kiện |
| --- | --- | --- |
| Chào mừng | Sau khi đăng ký, tạo thành viên trong cpanel hoặc tạo tài khoản Google mới thành công | Username/email chủ tài khoản; không chứa mật khẩu; không gửi cho tài khoản cũ chỉ vì phát hành bản mới |
| Biên nhận Hosting/Cronjob | Sau khi tạo dịch vụ thành công | Đúng chủ và số tiền thực tính ở backend; Hosting demo ghi rõ điểm ví mô phỏng, không phải thanh toán ngân hàng |
| Thanh toán VPS | Hàng chờ VPS hiện có, sau cấp phát và hoàn tất đơn paid | Tái sử dụng `vps_order_mail`, không thêm một biên nhận VPS trùng ở hàng chờ mới |
| Nhắc hết hạn | Worker quét dịch vụ active còn hạn trong 7 ngày | Mốc 7/3/1 ngày, khóa sự kiện theo loại dịch vụ/ID/hạn/mốc; kiểm lại hạn và chủ trước gửi; bỏ qua sự kiện cũ sau gia hạn/xóa dịch vụ |
| Ưu đãi | Admin tạo bản nháp, xem trước rồi xác nhận gửi | Chỉ tài khoản đã xác nhận nhận ưu đãi cho đúng email hiện tại; không gửi theo ý định đăng ký chưa xác minh |

HTTP tạo sự kiện rồi trả kết quả, không chờ SMTP chào mừng/biên nhận. Lỗi hàng chờ được giữ riêng, không biến giao dịch đã thành công thành giao dịch thất bại. Tuy vậy, nếu ghi sự kiện lỗi sau khi nghiệp vụ đã commit, thư có thể bị thiếu; chưa có đối soát tự sửa sự kiện thiếu cho mọi luồng legacy. Worker mail không gọi nhà cung cấp, không cấp máy, không gia hạn/khóa/xóa dịch vụ và không đổi số dư.

VPS giữ mẫu dữ liệu cấp phát cũ, trong đó có thông tin đăng nhập dịch vụ; không ghi body vào log. Bản mở rộng này không thêm mật khẩu vào thư chào mừng/biên nhận Hosting/Cronjob và chưa thay đổi chính sách gửi thông tin VPS cũ.

### Khách biết và tự bật nhận ưu đãi

1. Trang đăng ký có lựa chọn riêng, mặc định không đánh dấu. Chọn ô này chỉ lưu ý định, chưa cho phép gửi ưu đãi.
2. Console hiển thị lời mời và đường dẫn đến **Hồ sơ → Ưu đãi qua email** cho người chưa xác nhận.
3. Khách bật công tắc trong hồ sơ và yêu cầu mã gửi đến email đang liên kết. Giới hạn mã dùng chung cơ chế OTP email ở trên; giao diện có đếm ngược gửi lại 60 giây.
4. Nhập đúng mã mới lưu `marketing_opt_in=1` cùng email đã xác nhận. Đổi email khiến xác nhận cũ không đủ điều kiện gửi đến email mới.
5. Khách có thể tắt trong hồ sơ hoặc dùng liên kết hủy nhận ở thư ưu đãi. Tắt ưu đãi không tắt thư bảo mật, thanh toán và nhắc hạn.

`/model/update/info` nhận `marketingRequest`, `marketingConfirm`, `marketingDisable`; cả ba yêu cầu phiên chính chủ và CSRF. Mã `marketing_opt_in` không dùng thay mã đổi hồ sơ/reset mật khẩu. Không trả khóa hủy đăng ký trong JSON hoặc đưa khóa đó vào JavaScript.

### Cpanel và người nhận

`/cpanel/email-campaigns` chỉ dành cho quyền `marketing.write` (admin, không phải mặc nhiên staff hoặc bot). Mỗi lần tạo/xếp hàng đều đọc lại quyền từ DB.

- **Toàn bộ**: tất cả khách hiện đủ điều kiện và đã xác nhận; không có nghĩa toàn bộ bảng users.
- **Khách riêng**: chọn một hoặc nhiều tài khoản đã xác nhận; admin tự lựa chọn khách gắn bó, chưa tự suy diễn tiêu chí VIP/doanh số.
- Giới hạn 500 khách/chiến dịch; vượt giới hạn cần chọn nhóm nhỏ hơn. Bản nháp không tự gửi. Backend yêu cầu CSRF, nonce xem trước 10 phút, checkbox xác nhận và số người nhận hiện tại khớp lúc xem trước.
- Nội dung là văn bản được escape, không thực thi HTML/script do người soạn nhập; preview nằm trong iframe sandbox. Có thể kèm coupon thật còn lượt và có điều kiện hợp lệ; kiểm lại trước gửi. Schema coupon hiện không có ngày hết hạn, không tự bịa thời hạn khuyến mãi.
- Theo dõi đã gửi/đang chờ/lỗi/bỏ qua; nút dừng chỉ hủy phần chưa gửi. SMTP đã bắt đầu ở request worker khác có thể vẫn hoàn thành. Chưa có UI gửi mẫu hoặc chia nhóm tự động theo doanh thu.

Mail ưu đãi được ghi nhãn đúng, có `List-Unsubscribe` và `List-Unsubscribe-Post`. Đường dẫn `/email/unsubscribe` dùng HMAC gắn với tài khoản và email đã xác nhận; GET không thay đổi dữ liệu, POST hợp lệ chỉ tắt ưu đãi, không sửa hồ sơ hay mật khẩu. Trang này không có tài nguyên bên thứ ba, dùng `no-referrer`/`no-store` để hạn chế lộ token; access log/reverse proxy cũng cần tránh lưu query chứa token.

### Worker riêng

Migration `backend/migrations/20261120_customer_mail_campaigns.sql` chỉ thêm ba bảng `customer_mail_preferences`, `customer_mail_campaigns`, `customer_mail_events`. Không tự chạy từ HTTP, không tự bật consent cho khách cũ, không xếp lại lịch sử chào mừng/thanh toán.

```text
php scripts/process-customer-mail.php
php scripts/process-customer-mail.php --collect
php scripts/process-customer-mail.php --collect --send --limit=5
```

Lệnh đầu mặc định dry-run. Hai lệnh có `--collect` ghi sự kiện nhắc hạn; `--send` mới gọi SMTP cho sự kiện hợp lệ. Chỉ chạy CLI. Sau khi chủ dự án cho phép triển khai, có thể tạo Windows Scheduled Task chạy lệnh cuối mỗi phút, bên cạnh worker cảnh báo và worker đơn VPS hiện có; không thay hoặc tắt hai worker đó.

Worker mới có khóa chống chạy song song, tối đa 10 thư/lượt (mặc định 5), tối đa 3 lần giao SMTP/sự kiện với backoff. Mỗi khách tối đa 5 thư từ hàng chờ mới/giờ; ưu đãi tối đa 100 thư/24 giờ toàn hệ thống và 1 thư/khách/24 giờ. Các ngưỡng này không áp thay giới hạn OTP/cảnh báo hoặc hàng chờ VPS cũ. Thư dịch vụ được ưu tiên trước ưu đãi. Đồng ý nhận, khóa tài khoản, thay email, trạng thái chiến dịch và coupon được kiểm lại trước gửi.

Khóa sự kiện chống xếp trùng nghiệp vụ, nhưng không bảo đảm SMTP exactly-once: crash sau khi SMTP nhận thư và trước khi DB ghi `sent` vẫn có thể gây gửi lại. `sent` chỉ xác nhận phía SMTP chấp nhận, không chứng minh Inbox, đã đọc hay không vào Spam. Chưa có webhook bounce/complaint và retention tự dọn hàng chờ; cần bổ sung trước gửi chiến dịch lớn. Không tự tạo chiến dịch thật hoặc gửi thư mẫu khi bật worker.

### File và nghiệm thu phần mới

| File/module | Vai trò |
| --- | --- |
| `backend/services/customer_mail.php` | Xếp sự kiện chào mừng/biên nhận, gom nhắc hạn, dựng thư và chạy hàng chờ |
| `backend/services/marketing_mail.php` | Ý định/consent, danh sách người nhận, coupon, chiến dịch, HMAC hủy nhận |
| `frontend/components/marketing-preferences.php` | Công tắc, yêu cầu/nhập mã, gửi lại, hủy nhận của khách |
| `frontend/pages/admin/email-campaigns.php` | Tạo nháp, xem trước, xác nhận xếp hàng, dừng phần chưa gửi |
| `frontend/pages/email-unsubscribe.php`, `scripts/process-customer-mail.php` | Hủy đăng ký public giới hạn quyền; worker CLI riêng |

```text
php tests/customer-mail.php
php tests/account-email-headers.php
php tests/admin-user-create.php
php tests/checkout-http.php --demo --profile-only
php tests/checkout-http.php --demo --customer-mail-browser-only
php tests/checkout-http.php --demo --services --customer-mail-orders-only
php tests/checkout-http.php --demo --hosting-demo --services
php tests/vps-order-workflow.php
php tests/service-management.php
```

Bộ browser kiểm tra sáng/tối tại 320, 390, 768, 1440px, nhập mã, cooldown, chọn khách, preview an toàn, xác nhận/dừng và hủy nhận. Bộ MIME dùng PHPMailer thật với `preSend()` nhưng không mở SMTP. Bộ đơn hàng dùng adapter nhà cung cấp giả; không có thao tác lên dịch vụ hoặc DB production. Kiểm thử này không thay thế nghiệm thu SMTP/worker/routing trên server sau triển khai có phê duyệt.

### Đối chiếu phát hành ngày 20/11/2026

Khảo sát server cho thấy route tìm kiếm cpanel có thay đổi độc lập, còn controller mua Hosting chưa có nhánh demo như bản local. Gói mail phải giữ route tìm kiếm và trạng thái các route Meow hiện có; chỉ ghép hai route email mới. Với Hosting production, chỉ thêm hook biên nhận vào controller đang chạy, không đưa nhánh demo và các dependency chưa có lên server. Source local vẫn giữ hook cho Hosting demo đã được kiểm thử. Manifest phát hành và bản sao file trước/sau được giữ trong thư mục release riêng ngoài web root.

Sau xác nhận của chủ dự án, release `customer-mail-20261120-b9d0b848` đã được triển khai trên Azure: 24 file được kiểm hash trước/sau, tạo 3 bảng InnoDB mới, không cập nhật dữ liệu khách cũ và không restart dịch vụ web. Bản sao trước/sau và manifest ở `C:\Sites\VynxCloud-secrets\releases\customer-mail-20261120-b9d0b848`.

Worker `VynxCustomerMail` chạy dưới SYSTEM, mỗi phút, `--collect --send --limit=5`, không chạy chồng và giới hạn 2 phút/lượt. Lần chạy đầu sau kích hoạt trả mã `0`. Giữ nguyên worker cảnh báo, đơn VPS và các tác vụ khác. Không tạo chiến dịch thật, không gửi mail mẫu và không tự bật consent cho tài khoản cũ.

Nghiệm thu: overlay controller/runtime chuẩn bị phát hành đạt 85/85 kiểm tra HTTP hồ sơ/mail và 10/10 kiểm tra biên nhận/CLI trong fixture; 24 hash file trên server trùng manifest. Server kiểm đủ bảng, SMTP đang bật, phân quyền admin, MIME mã nhận ưu đãi và header hủy nhận đều đạt bằng `preSend()` không gửi thư. HTTP `/login`, `/register`, trang hủy nhận trả 200; `/cpanel/email-campaigns` khi chưa đăng nhập trả 302 về `/login`; URL worker qua web bị chặn 403. Chưa dùng tài khoản khách thật để tạo đơn, xác nhận nhận ưu đãi hoặc kiểm tra Inbox sau bản phát hành này.
