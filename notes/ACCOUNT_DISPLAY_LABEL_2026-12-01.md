# Tên hiển thị tài khoản — 01/12/2026

## Phạm vi

Đổi nhãn tên tại sidebar tài khoản, tiêu đề hồ sơ và mô tả avatar của hai vị trí này.

- Tài khoản có username riêng, gồm admin: giữ username.
- Tài khoản tạo bằng Google, username trùng provider_id: dùng họ tên.
- Google thiếu họ tên hoặc họ tên trùng mã Google: dùng `Thành viên #ID` với ID nội bộ.
- Tài khoản thường liên kết Google về sau: giữ username, không tự chuyển sang họ tên.
- Không đổi username, provider_id, liên kết Google, mật khẩu, tiền hoặc quyền riêng tư trong database.

## Source

Repo: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.

HEAD khi kiểm tra: `6f1c7fe432eb3480105cb7160616d11a4d370722`.
Working tree có nhiều thay đổi trước đó, không commit/push và không gộp các thay đổi ngoài phạm vi.

Runtime mới: `backend/services/account_identity.php`.

Runtime sửa: `frontend/layouts/account/menu.php`, `frontend/pages/account/index.php`.
So với payload release `profile-privacy-20261201-9d5649c8`, chỉ thêm require/helper label và thay cách render tên/alt.

## Kiểm thử

1. `C:/xampp/php/php.exe tests/account-identity.php`: 11/11 đạt; tài khoản thường/admin/Google, fallback, bằng chứng provider và không mutate input.
2. `tests/checkout-http.php --demo --account-identity-only --browser`: 12/12 đạt; đăng nhập fixture, hai tiêu đề/alt, escape HTML, không lộ subject trong HTML hồ sơ, không đổi dữ liệu tài chính/đăng nhập khi render.
3. `tests/checkout-http.php --demo --profile-privacy-only --browser`: 15/15 đạt; lưu privacy, kiểm soát quyền, rollback, chuyển trang AJAX, tên dài và avatar.
4. PHP lint: cả 6 file PHP liên quan không có lỗi cú pháp.
5. Playwright: admin và Google, light/dark, 1440/1024/768/390/320px; xem ảnh thật Google light 1024px và dark 390px, không tràn trang hoặc chèn avatar.

Browser cần `VYNX_NODE_BINARY` và `VYNX_PLAYWRIGHT_MODULE` trỏ runtime có sẵn.
Lượt browser identity đầu giả định login luôn về profile nên timeout khi admin được chuyển về VPS; đã sửa test để mở profile rõ ràng sau login. Không sửa luồng đăng nhập.

Các HTTP/browser test dùng database tạm tên ngẫu nhiên, server loopback và dữ liệu hư cấu; tự dọn sau khi chạy. Không gọi Google OAuth thật hoặc sửa tài khoản production.

Ảnh QA: `C:/Users/Meow/AppData/Local/Temp/vynx-account-identity-20261201/`.

## Trạng thái bàn giao

Người dùng đã duyệt cập nhật riêng sau kiểm thử. Đã deploy release `account-identity-20261201-e6246388` với allowlist đúng 3 runtime file; chưa commit/push, không migration.

Đã đối chiếu source server với payload privacy release trước đó; dry-run đạt trước khi ghi. Bản sao lưu server: `C:/Sites/VynxCloud-secrets/releases/account-identity-20261201-e6246388/backup`.

Sau deploy: hash cả 3 file khớp payload, PHP lint đạt, 6 kiểm tra nhãn tên và 2 view được nối helper đều đạt bằng PHP CLI production (dữ liệu đầu vào hư cấu, không truy cập database). Các route `/`, `/login`, `/home` và asset account-navigation trả 200; API tài chính chặn guest bằng 401. Đây là smoke test, không thay thế kiểm thử người dùng đã đăng nhập trên production.

Hash các file bảo vệ (config, đăng nhập, profile/privacy, ví/đơn/SePay/bank cron, dashboard) giữ nguyên; trạng thái hết hàng và theme giữ nguyên. Không ghi database, không restart dịch vụ, không sửa tài khoản khách để kiểm thử.

Rollback: dùng backup hai view cũ trong release này, đối chiếu hash file hiện tại với manifest trước khi khôi phục. Helper mới có thể giữ lại vì bản view cũ không gọi nó; không xóa nếu có release khác đã phụ thuộc. Không cần rollback database.
