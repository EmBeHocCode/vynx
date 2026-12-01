# Hồ sơ Công khai/Riêng tư và tên dài

## Phạm vi

Người dùng yêu cầu tự đổi hồ sơ public/private và sửa tên dài tràn menu tài khoản. Đã cho phép cập nhật sau kiểm thử, không migration, không đổi sẵn dữ liệu khách, tiền hoặc đơn; chưa commit/push.

Nguyên nhân: lựa chọn visibility trước đây nằm trong form sửa thông tin có kiểm đủ hồ sơ và OTP; tài khoản chưa điền điện thoại không thể lưu riêng lựa chọn này. Sidebar dùng flex nhưng khối chữ không có `min-width:0`, avatar có thể bị ép hẹp. Tên lớn giữa trang cũng chưa wrap chuỗi liền dài.

## Thay đổi

| File | Nội dung |
|---|---|
| `backend/services/profile_privacy.php` | Mới: cập nhật đúng `profile_visibility` của người đang đăng nhập; CSRF, fresh account dưới khóa, không cho bot/tài khoản khóa; kiểm giá trị/version, transaction và nhật ký. |
| `backend/controllers/client/updateinfo.php` | Action `changeProfileVisibility`, JSON no-store; form sửa liên hệ cũ không còn nhận/ghi visibility. |
| `frontend/components/account-profile-privacy.php` | Mới: công tắc ngay dòng “Hiển thị hồ sơ”, tự lưu, feedback, xử lý lỗi/timeout; script tương thích chuyển menu tài khoản không reload. |
| `frontend/pages/account/index.php` | Gắn công tắc; bỏ dropdown visibility khỏi form OTP; tên lớn wrap trong vùng nội dung. |
| `frontend/layouts/account/menu.php` | Avatar 44px không co, khối tên co theo sidebar và xuống dòng; giữ nguyên username trong database. Áp dụng trên các trang dùng menu chung. |

Không thêm bảng/cột. Không đổi mặc định công khai/riêng tư hoặc dữ liệu hiện có. Không gửi OTP/mail khi chỉ đổi hiển thị. Backend chỉ ghi visibility, không nhận user_id hay giá trị tiền/quyền từ frontend.

Form gửi `profile_visibility=public|private`, `expected_visibility=public|private` và CSRF. Nếu trạng thái đã đúng yêu cầu, trả lại thành công mà không ghi log trùng. Nếu yêu cầu từ tab cũ định ghi đè trạng thái đã đổi, báo tải lại. Đây là so trạng thái hai giá trị, không phải lịch sử revision chống mọi tình huống ABA.

Hồ sơ riêng tư vẫn hiện tên/avatar/vai trò cơ bản theo thiết kế hiện có; ẩn thống kê với thành viên khác. Hồ sơ công khai vẫn không lộ email, điện thoại, CCCD, địa chỉ, ví hoặc đơn. Quyền xem của admin và điều kiện phải đăng nhập trước khi xem `/user/{id}` không đổi.

## Kiểm thử

| Nhóm | Kết quả |
|---|---|
| `php tests/checkout-http.php --demo --profile-privacy-only --browser` | **15/15 đạt** trên DB tạm/tài khoản hư cấu. |
| Quyền và dữ liệu | Thiếu hồ sơ/chưa xác minh email vẫn đổi riêng tư được; CSRF/value/array sai bị chặn; không sửa người khác bằng payload; account khóa/guest không ghi. Không tạo OTP/mail, không đổi liên hệ/ví/password/role/token/2FA/email verification. |
| Nhất quán | Request lặp không ghi log trùng; stale tab không ghi đè; lỗi audit rollback visibility. |
| UI | Công tắc lưu không reload, tồn tại sau reload và chuyển menu AJAX, giữ trạng thái đã xác nhận khi lỗi mạng/server. Light/dark ở 320/390/768/1024/1440px; username liền 40 ký tự không tràn sidebar/trang, avatar không co, không pageerror. |
| Hồ sơ trước thanh toán | **22/22 đạt** bộ `--profile-gate-only` không browser; điều kiện mua, OTP, QR cũ và trường tùy chọn không bị mất. |
| Account settings | **11/11 đạt**. |

Screenshots fixture: `C:/Users/Meow/AppData/Local/Temp/vynx-profile-privacy-20261201/`. Bài đo overflow phát hiện thêm tên lớn giữa trang; đã sửa wrap, không che tràn bằng overflow-x hidden.

Chưa thay quyền riêng tư của tài khoản khách thật để kiểm thử. Public profile được kiểm với hai thành viên giả qua HTTP; không kết luận đã thử mọi trường hợp admin/bot/provider trên production. Nếu request bị mất phản hồi sau khi server đã lưu, UI báo chưa xác nhận và yêu cầu tải lại thay vì khẳng định thất bại; không tự gửi lại không giới hạn.

## Phát hành và khôi phục

Release: `profile-privacy-20261201-9d5649c8`, 5 file runtime. Baseline `updateinfo.php` và `account/index.php` đối chiếu với bản checkout-profile vừa phát hành; menu đối chiếu source production trước khi thay. Không ghi đè các phần khác.

Artifact local: `C:/Users/Meow/.codex/private/vynx-profile-privacy-20261201/profile-privacy-20261201-9d5649c8/`.

Backup server: `C:/Sites/VynxCloud-secrets/releases/profile-privacy-20261201-9d5649c8/backup/`.

Dry-run kiểm allowlist, hash baseline/payload, lint và tiền kiểm schema. Hậu kiểm kiểm hash runtime, các file bảo vệ, route public/API từ chối khách và helper tài chính READ ONLY; không tạo giao dịch hay thay hồ sơ thật. Không restart dịch vụ.

Rollback khi cần: kiểm hash chống ghi đè drift mới; phục hồi 3 file cũ, gỡ 2 module mới sau khi không còn phụ thuộc. Không rollback database vì không migration; giữ các lựa chọn riêng tư do khách đã lưu trong thời gian chạy bản mới.

## Thử nhanh

1. Ctrl+F5 tại `/customer/profile`.
2. Ở dòng “Hiển thị hồ sơ”, gạt công tắc và chờ thông báo đã lưu; không cần mở phần sửa liên hệ/nhập OTP.
3. Tải lại để kiểm tra trạng thái còn giữ. Nếu cần xác nhận hiển thị bên ngoài, dùng tài khoản khác xem `/user/{id}`.
