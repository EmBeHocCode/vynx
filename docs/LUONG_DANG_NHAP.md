# Đăng nhập Vynx hoạt động như thế nào?

Mẫu giải thích xuyên suốt để đọc source và thuyết trình. Tìm **`VYNX-FLOW: AUTH_LOGIN`** trong VS Code để đến các đoạn đã chú thích bằng tiếng Việt có dấu.

Phạm vi: đăng nhập bằng tên tài khoản/mật khẩu, có hoặc không bật 2FA. Tài liệu mô tả source đã đọc, không phải biên bản kiểm thử đăng nhập trên production. Đợt này chỉ bổ sung chú thích và tài liệu, chưa commit/deploy.

## Hiểu trong 30 giây

> Người dùng nhập tài khoản và mật khẩu. Trình duyệt gửi thông tin cho PHP, PHP kiểm tra yêu cầu và đối chiếu tài khoản trong database. Nếu có 2FA thì phải xác minh thêm mã từ ứng dụng. Khi mọi điều kiện đạt, server tạo phiên đăng nhập. Trình duyệt chuyển sang Console và gửi cookie để server nhận ra người dùng ở lần truy cập tiếp theo. Quyền quản trị vẫn được kiểm tra riêng, không tự sinh ra từ việc đăng nhập.

```text
/login: nhập thông tin, bấm Đăng nhập
    |
    v
POST /model/login: kiểm tra yêu cầu, tài khoản, mật khẩu
    |
    +-- Sai điều kiện -----------> JSON error -> ở lại form
    |
    +-- Đúng, không bật 2FA -----+
    |                          |
    +-- Đúng, có 2FA            |
          |                    |
          v                    |
      Lưu pending_2fa          |
      JSON verify              |
          |                    |
          v                    |
      /verify/<token>          |
      Nhập OTP                 |
          |                    |
          v                    |
      POST /model/authenticator|
          |                    |
          +-- Sai -> báo lỗi   |
          |                    |
          +-- Đúng ------------+
                               |
                               v
                vynx_establish_authenticated_session
                Đổi ID phiên, ghi auth_sessions, gắn user
                               |
                               v
                JSON success -> trình duyệt mở /home
                               |
                               v
                Bootstrap kiểm lại phiên ở request mới
```

## Bước 1: Ai tạo ra trang đăng nhập?

Mở [giao diện login](../frontend/pages/auth/login.php), tìm `BƯỚC 1`.

URL `/login` được ánh xạ tới file này trong [router PHP](../scripts/windows-php-router.php) và [.htaccess](../.htaccess). Đây là hai cách định tuyến theo môi trường, không phải hai tầng luôn chạy nối tiếp.

File nạp `backend/bootstrap/init.php` để có kết nối DB, các hàm dùng chung và trạng thái phiên. Nếu `$user` đã có sau kiểm tra bootstrap thì chuyển `/home`; nếu chưa thì dựng form `#loginForm`.

**Cần chỉ vào code:** các input `#username`, `#password` và nút submit `#btnLoginPage`. Đây là phần thu thập thông tin, chưa phải nơi xác minh mật khẩu.

## Bước 2: Bấm nút thì dữ liệu đi đâu?

Trong cùng file, tìm `BƯỚC 2`, tại handler `$("#loginForm").on("submit", ...)`.

`e.preventDefault()` chặn submit thông thường để JavaScript tự gửi AJAX. Nút bị khóa trong lúc chờ phản hồi để hạn chế bấm liên tiếp ở giao diện.

Request gửi tới **`POST /model/login`**, gồm:

| Trường | Ý nghĩa |
| --- | --- |
| `username` | Tên tài khoản; frontend bỏ khoảng trắng hai đầu. |
| `password` | Mật khẩu vừa nhập; backend dùng để đối chiếu hash, không gửi hash từ frontend. |
| `csrf_token` | Mã gắn với phiên mở form để backend đối chiếu; không phải mã đăng nhập. |
| `captcha` | Kết quả widget nếu bật CAPTCHA; server tiếp tục xác minh với Google. |

Route chuyển request này tới [controller login](../backend/controllers/client/login.php), không quay lại file giao diện. Nút Google đi `/login/google` là luồng riêng, không nằm trong mẫu này.

## Bước 3: PHP kiểm tra những gì?

Mở controller trên, tìm `BƯỚC 3`. Thứ tự thực tế:

1. Đối chiếu CSRF trong request với CSRF lưu trong session; thiếu/sai thì báo lỗi.
2. Nếu CAPTCHA bật, gọi Google xác minh phía server; không chỉ tin việc widget đã được bấm.
3. Kiểm tra ô trống rồi gọi `vynx_login_throttle_attempt` trong [login_throttle.php](../backend/services/login_throttle.php). Trong transaction, tìm ID theo username mà không khóa toàn bộ lượt quét; sau đó khóa đúng hàng theo ID và username, vẫn dùng quy tắc so sánh của database.
4. Kiểm tra trạng thái ban của Admin, khóa tạm và mật khẩu trên hàng vừa khóa. Sai lần thứ 5 trong cửa sổ 15 phút thì khóa tạm 15 phút; yêu cầu bị chặn không kéo dài thời gian khóa.
5. Nếu đúng, cho phép nâng cấp hash cũ, xóa trạng thái sai/khóa tạm rồi rẽ nhánh 2FA. Không dùng trường `banned` để xử lý nhập sai mật khẩu và không tự mở ban đã có từ trước.

**Lưu ý khi bảo vệ:** chính sách hiện tại là 5 lần sai trong 15 phút, khóa tạm 15 phút; không còn nhánh ban vĩnh viễn do nhập sai. Hai cột mới lưu thời điểm bắt đầu cửa sổ và thời điểm hết khóa. Controller được giao diện gọi bằng POST nhưng bản thân `login.php` không có guard `REQUEST_METHOD` riêng; CSRF vẫn bắt buộc.

Hàm kiểm mật khẩu chỉ trả đúng/sai. Hash cũ có nhánh tương thích SHA-1; hash mới dùng `password_verify`. Nâng cấp hash không phải đổi mật khẩu và chưa phải tạo phiên đăng nhập.

## Bước 4: Đúng mật khẩu rồi, tại sao vẫn phải nhập mã?

**Không bật 2FA:** service dùng các primitive tạo phiên hiện có trong transaction đang giữ khóa tài khoản. Chỉ gắn danh tính PHP session sau khi commit; cảnh báo trình duyệt mới và lịch sử được xử lý sau đó, không biến lỗi ghi cảnh báo phụ thành lỗi đăng nhập.

**Có bật 2FA:** controller chỉ lưu `$_SESSION['pending_2fa']`, chưa gắn danh tính đăng nhập. Ngoài user ID, remember và thời điểm, luồng mật khẩu còn có dấu băm ràng buộc thông tin xác thực và phiên hiện tại; không lưu mật khẩu rõ. Luồng Google có dấu nguồn riêng. Phiên chờ cũ chưa có dấu nguồn phải đăng nhập lại một lần.

Mở [giao diện verify](../frontend/pages/auth/verify.php), tìm `BƯỚC 4B`: người dùng nhập sáu chữ số, JavaScript gộp thành OTP rồi gửi `POST /model/authenticator`, với `type=VerifyGoogle2FA`.

Mở [controller authenticator](../backend/controllers/client/authenticator.php), tìm `4B.2`: backend kiểm CAPTCHA nếu bật rồi gọi `vynx_login_throttle_complete_2fa`. Service khóa và đọc lại tài khoản, kiểm tra ban, token, phiên chờ tối đa 300 giây và ràng buộc xác thực trước khi đối chiếu OTP. Đổi mật khẩu trong lúc chờ làm bằng chứng mật khẩu cũ mất hiệu lực. Đúng mã mới tạo và commit phiên theo dõi.

**Phải phân biệt:** trường request tên `secret` là OTP người dùng nhập, không phải khóa tạo OTP `users.secretkey`. Token trong URL chỉ xác định tài khoản cần kiểm tra, không thay thế mật khẩu hoặc OTP. Nhánh `ChangeGoogle2FA` là thay đổi cài đặt bảo mật, không phải bước đăng nhập.

## Bước 5: Thế nào là tạo phiên và đăng nhập thành công?

Với luồng mật khẩu/OTP, mở [login_throttle.php](../backend/services/login_throttle.php), tìm `vynx_login_throttle_issue_locked` và `vynx_login_throttle_publish`. Các primitive vẫn nằm trong [auth_security.php](../backend/services/auth_security.php); luồng Google không OTP vẫn dùng wrapper `vynx_establish_authenticated_session` hiện có:

1. Đổi PHP session ID bằng `vynx_rotate_php_session` để không giữ nguyên ID trước đăng nhập.
2. Tạo bản ghi `auth_sessions` gắn user ID, dấu băm session ID, thiết bị và thời hạn.
3. Nếu có yêu cầu remember, cấp token ghi nhớ và liên kết với phiên theo dõi. **Form login hiện không gửi tùy chọn này vì đang bị comment.**
4. Với luồng mật khẩu/OTP, commit thành công trước khi ghi tên tài khoản và các ID theo dõi vào `$_SESSION`, xóa `pending_2fa`. Lỗi trước commit phải rollback và xóa cookie/trạng thái xác thực chưa hoàn tất.
5. Controller trả JSON `status=success`; frontend dùng đích chuyển hướng do backend kiểm tra, có thể là Console, đích quay lại hợp lệ hoặc trang hoàn thiện hồ sơ.

| Nơi lưu | Giữ cái gì? | Dùng để làm gì? |
| --- | --- | --- |
| Cookie trình duyệt | ID phiên PHP | Trình duyệt gửi lại để server tìm đúng phiên; không phải bản sao toàn bộ dữ liệu session. |
| PHP session phía server | `user`, `auth_user_id`, `auth_session_id`, các mốc kiểm tra | Liên kết những request của phiên với tài khoản đã xác minh. |
| Bảng `auth_sessions` | Dấu băm ID phiên, user ID, thiết bị, hạn, trạng thái thu hồi | Kiểm tra phiên còn hợp lệ và quản lý/thu hồi theo thiết bị. |

Callback AJAX `success` chỉ nói request đã nhận phản hồi hợp lệ. Vẫn phải đọc **`response.status`**: `success` thì đăng nhập xong, `verify` thì sang 2FA, còn lỗi nghiệp vụ thì ở lại form. Callback `error` xử lý lỗi HTTP/kết nối/đọc JSON. Thời gian chờ điều hướng là 1,2 giây cho đăng nhập thường, 2 giây sang trang OTP, 1,5 giây sau OTP đúng.

## Bước 6: Sang trang khác, server nhận ra tài khoản thế nào?

Mở [bootstrap/init.php](../backend/bootstrap/init.php), tìm `BƯỚC 6`. Mỗi request mới chạy bootstrap sẽ khôi phục session từ cookie, lấy username và đọc lại tài khoản từ `users`.

`vynx_validate_auth_session` kiểm ID bản ghi phiên, user ID, dấu băm PHP session ID, trạng thái thu hồi và thời hạn. Không hợp lệ thì bootstrap thu hồi/xóa trạng thái liên quan và trở lại phiên ẩn danh. Các trang/API vẫn phải kiểm tra đăng nhập và quyền của chức năng tương ứng.

**Kết luận cần nhớ:** chuyển được URL không phải bằng chứng có quyền; biết đúng tài khoản cũng không tự có quyền admin.

## Chỉ source trước giảng viên

| Giảng viên hỏi | Mở và tìm |
| --- | --- |
| Bấm nút thì chạy vào đâu? | `frontend/pages/auth/login.php`: `BƯỚC 2`; router: `model/login`. |
| Kiểm mật khẩu và khóa tạm ở đâu? | `backend/controllers/client/login.php`: `3.2`; `backend/services/login_throttle.php`: `vynx_login_throttle_attempt`. |
| Xác thực hai bước ở đâu? | `frontend/pages/auth/verify.php`: `4B.1`; `authenticator.php`: `4B.2`. |
| Ghi nhận đăng nhập ở đâu? | `backend/services/login_throttle.php`: `vynx_login_throttle_issue_locked` và `vynx_login_throttle_publish`; primitive trong `auth_security.php`. |
| Sang trang mới biết là ai bằng gì? | `backend/bootstrap/init.php`: `BƯỚC 6`; service: `vynx_validate_auth_session`. |

Mẫu này giải thích luồng hiện có, không khẳng định mọi nhánh lỗi đã được kiểm thử runtime hoặc hệ thống không còn vấn đề bảo mật. Không cần mở `.env`, config chứa bí mật hoặc dữ liệu tài khoản thật khi trình bày.
