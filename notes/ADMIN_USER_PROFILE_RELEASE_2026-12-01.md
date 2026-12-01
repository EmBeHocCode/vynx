# Quản lý hồ sơ thành viên trong Cpanel

## Đã triển khai

Màn hình: `/cpanel/user/edit/{id}`. Phần **Hồ sơ khách hàng** xuất hiện trước các thiết lập đăng nhập, phân quyền và ví.

1. Quản lý họ tên, email, số điện thoại, CCCD, địa chỉ liên hệ và địa chỉ thường trú.
2. Xem/thay/gỡ avatar và chọn khung ảnh có sẵn. Không nhận đường dẫn ảnh tùy ý. Ảnh tối đa 1 MB, JPG/PNG/WebP, mỗi chiều 64–4096 pixel.
3. Chọn hồ sơ công khai/riêng tư, xem các trường bắt buộc còn thiếu và mở trang hồ sơ công khai theo cơ chế quyền hiện có.
4. Lưu hồ sơ bằng form riêng, yêu cầu lý do chỉnh sửa. Email chỉ sửa ở form hồ sơ, không bị form đăng nhập phía dưới ghi đè lại.
5. Giữ nguyên các luồng cũ về mật khẩu, quyền, khóa tài khoản và điều chỉnh ví. Form hồ sơ không nhận các trường tiền, vai trò, Google binding, API token hoặc khóa 2FA.

Các trường hồ sơ đã tồn tại trên schema production. `users` và `logs` đều InnoDB. Không cần migration và không tạo thông tin khách mới.

## Kiểm soát lưu

Backend kiểm quyền `users.write`, quyền quản lý tài khoản đích và CSRF; đọc lại quyền dưới khóa transaction. Staff chỉ xem, khách thường không dùng được trang quản trị; hồ sơ bot không sửa qua form này.

HMAC phiên bản dựa trên các trường hồ sơ và khóa CSRF của phiên giúp chặn lưu từ tab cũ sau khi khách hoặc admin khác đã đổi hồ sơ. Kiểm trùng email/điện thoại/CCCD bằng truy vấn có tham số và khóa; kiểm loại, độ dài và định dạng trước khi lưu.

Cập nhật `users` và ghi `logs` nằm chung transaction. Nhật ký xác định người thao tác, ID người được sửa, tên trường thay đổi và lý do; không tự chép email/CCCD/địa chỉ cũ-mới vào log. Admin vẫn cần tránh nhập dữ liệu nhạy cảm vào ô lý do.

Ảnh mới được dọn nếu transaction thất bại. Không xóa ảnh cũ khi đổi/gỡ ảnh ở form quản trị để giữ khả năng khôi phục. Chưa triển khai tác vụ dọn ảnh cũ không còn tham chiếu.

Trường trống ngoài email được chấp nhận để sửa/xóa dữ liệu sai; không tự đánh dấu hồ sơ đã hoàn tất. Điều kiện mua hàng hiện có vẫn kiểm trường bắt buộc. Đây không phải xác minh danh tính/KYC.

## File

| File runtime | Nội dung |
|---|---|
| `backend/services/admin_profile.php` | Validation, phân quyền, optimistic concurrency, avatar, transaction và audit. |
| `frontend/components/admin-user-profile.php` | Form hồ sơ riêng, nhóm thu gọn và dữ liệu đã escape. |
| `frontend/public/assets/css/admin-user-profile.css` | Bố cục theo theme, responsive và giới hạn kích thước ảnh/input. |
| `frontend/pages/admin/users/edit.php` | Gắn form/handler mới; email chuyển sang form hồ sơ làm nơi sửa duy nhất. |

Kiểm thử bổ sung: `tests/admin-profile-browser.cjs`, `tests/fixtures/checkout/admin-profile-checks.php`; thêm cờ `--admin-profile-only` vào `tests/checkout-http.php`. Các thay đổi có sẵn của task khác được giữ nguyên.

## Kết quả kiểm thử

| Nhóm | Kết quả |
|---|---|
| `php tests/checkout-http.php --demo --admin-profile-only --browser` | **28/28 đạt**, database tạm và tài khoản hư cấu. |
| Hồ sơ/CSRF | Lưu đúng người; lỗi định dạng/trùng dữ liệu/CSRF/array/HTML không ghi một phần; request cũ không ghi đè, no-op không tạo log trùng. |
| Quyền | Chặn khách, Staff, quyền bị thu hồi và hồ sơ bot; payload chèn tiền/role/token không tác động. |
| Avatar | Multipart hợp lệ, thay khung từ ảnh có sẵn, chặn traversal/khung thiếu/ảnh giả; audit lỗi rollback DB và dọn ảnh mới; gỡ tham chiếu không xóa file cũ. |
| Browser | Lưu và tải lại thấy dữ liệu; nhóm thu gọn; light/dark ở 320/390/768/1440px; không overflow ngang; không pageerror. |
| Bảo toàn | Số dư, tổng nạp, password, role, token, 2FA, Google binding và số dư affiliate không đổi qua các thao tác hồ sơ. |
| Hồi quy tài khoản | `admin-user-security.php`: 12/12; `admin-rbac.php`: 9/9; `admin-user-create.php`: 23/23. |
| Hồi quy workflow rộng | **20/21**. Ca `Checkout destination contains optional review invitation` lỗi cả khi chạy editor gốc từ snapshot production và khi dùng editor mới. Chưa kết luận nguyên nhân; không sửa review trong phạm vi này. Các ca cộng ví/chống cộng lặp/mua Hosting của bộ này đều đạt. |

Không gọi provider, gửi mail thật hay chỉnh hồ sơ người dùng thật để kiểm thử. Chưa kiểm thử đồng thời tải lớn hoặc dùng phiên admin trên production để bấm Lưu hồ sơ.

## Phát hành

Người dùng đã cho phép cập nhật riêng phần hồ sơ sau kiểm thử, chưa commit/push.

Release: `admin-profile-20261201-f1b80154`, 4 file runtime. Đã dry-run allowlist, kiểm hash baseline/payload, PHP lint, extension `mbstring`/`fileinfo` và tiền kiểm schema. Sau triển khai, hash các phần ví, tài chính, webhook/cron, stock và thiết lập được bảo vệ không đổi; public routes và CSS trả 200; API tài chính guest vẫn 401. Không migration, ghi dữ liệu khách/tiền/đơn hay restart dịch vụ trong quá trình deploy.

Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, nền HEAD `6f1c7fe432eb3480105cb7160616d11a4d370722`, có thay đổi chưa commit. Editor và helper tài khoản đã đối chiếu source production trước khi sửa.

Artifact local: `C:/Users/Meow/.codex/private/vynx-admin-profile-20261201/admin-profile-20261201-f1b80154/`.

Backup server: `C:/Sites/VynxCloud-secrets/releases/admin-profile-20261201-f1b80154/backup/`.

Rollback runtime: kiểm hash trước; khôi phục editor gốc từ backup, rồi gỡ 3 file mới nếu không có phát hành khác phụ thuộc. Không ghi đè drift mới và không rollback database. Deployer có nhánh tự phục hồi khi phát hành lỗi; đợt này không cần dùng nhánh đó.

## Nghiệm thu nhanh

1. Mở Cpanel → Tài khoản → chọn một thành viên; kiểm tra nhóm Hồ sơ khách hàng mới.
2. Mở từng nhóm thông tin, avatar và riêng tư ở light/dark; đối chiếu đúng hồ sơ đang lưu.
3. Chỉ lưu khi có thay đổi được phép của khách, nhập lý do; kiểm tra thông báo thành công và dữ liệu sau tải lại.
4. Mở hai tab cùng thành viên; sau khi tab đầu lưu, tab cũ phải yêu cầu tải lại thay vì ghi đè.
5. Xem Nhật ký hoạt động theo admin thao tác: có ID khách và tên trường đã đổi, không phát sinh biến động ví do sửa hồ sơ.
