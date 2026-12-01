# Ghi nhận source điều hướng sau đăng nhập

Đối chiếu ngày 01/12/2026 cho thấy production đã có cơ chế giữ đích đến an toàn sau đăng nhập bằng mật khẩu, Google và 2FA. Ghi chú trước khi đối chiếu từng coi phần local này là chưa phát hành; không dùng nhận định đó làm căn cứ bỏ dependency khỏi Git.

Nhóm commit bổ sung lấy đúng bảy file runtime từ server: `auth_navigation.php`, `functions.php`, `profile.php`, các controller `login.php`, `authenticator.php`, `google.php` và trang auth `login.php`. Không đưa cấu hình, phiên đăng nhập, dữ liệu khách hoặc credential vào commit. Không deploy lại các file này trong đợt thay menu thanh toán.

Đích quay lại chỉ là các trang xem public/customer trong allowlist; không chấp nhận URL ngoài, cpanel, endpoint ghi dữ liệu, token hoặc query nhạy cảm. Record có hạn 15 phút; không bỏ kiểm tra mật khẩu, CSRF, OAuth state, 2FA, tài khoản bị khóa hay điều kiện hồ sơ trước mua hàng. Không phát lại POST.

Kiểm chứng bằng `php tests/auth-navigation.php` và `node tests/auth-navigation-http.cjs <local-php>`; HTTP fixture dùng DB/Google/OTP giả, không gọi dịch vụ thật. Kết quả chính xác được lưu trong bằng chứng kiểm thử riêng của đợt phát hành. Đối chiếu source không thay thế nghiệm thu đăng nhập Google thật.
