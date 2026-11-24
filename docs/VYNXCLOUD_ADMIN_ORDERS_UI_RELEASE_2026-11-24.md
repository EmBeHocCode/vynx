# VYNXCLOUD: cập nhật giao diện đơn hàng dịch vụ Cpanel

Ngày phát hành: 24/11/2026. Đã commit, push nhánh phát hành và deploy chọn lọc lên `vynxcloud.me` theo yêu cầu chủ nhiệm.

## Phạm vi

- Hai tab Đơn hàng / Danh sách chờ có số lượng và chuyển tại chỗ bằng Bootstrap hiện có.
- Bảng dữ liệu có tên khách, tên gói, tổng tiền, trạng thái thanh toán/xử lý và liên kết chi tiết đơn.
- Tên sản phẩm trong đơn lấy từ snapshot; tên gói trong đăng ký chờ lấy từ catalog hiện tại. Không đổi lịch sử khi catalog đổi tên.
- Mỗi trang tối đa 20 dòng; đăng ký chờ có phân trang riêng. Không còn giới hạn chỉ xem 50 đăng ký gần nhất.
- Trạng thái trống có liên kết tới lịch sử VPS/Hosting. Không giả lập đơn mới hoặc trộn đơn legacy vào Commerce.
- Sửa sidebar render hai lần riêng trên trang này; sửa nhãn ẩn gây tràn ngang khi bảng cuộn ở tablet/mobile.
- Không đổi workflow đặt hàng, ví, SePay, cấp dịch vụ hoặc quyền thao tác hiện hữu. Helper mới chỉ đọc dữ liệu và kiểm quyền `orders.view`.

## Source và kiểm thử

Repository `EmBeHocCode/vynx`, nhánh `codex/vynx-catalog-release-20261026`, baseline `2838fc49`.

Commit runtime: `df76e02c6cf632c8e5f7861bb7efe59857a19eb0`.

Ba file runtime:

1. `frontend/pages/admin/commerce.php`.
2. `backend/services/admin_commerce_view.php` (mới).
3. `frontend/public/assets/css/admin-commerce.css` (mới, chỉ tải trên trang quản trị này).

Test cập nhật/mới: `tests/checkout-http.php`, `tests/fixtures/checkout/commerce-checks.php`, `tests/fixtures/checkout/admin-orders-view-checks.php`, `tests/admin-orders-browser.cjs`.

| Kiểm thử local | Kết quả |
| --- | --- |
| `php tests/checkout-http.php --demo --golive-only` | 126/126 |
| `tests/admin-orders-browser.cjs` trên preview tách biệt | 42/42 |
| PHP lint, Node syntax, `git diff --check` | Đạt |

Bao gồm: bảng/tab, chuyển tab không request document, số dòng/phân trang, tab giữ trạng thái qua URL, snapshot không đổi theo catalog, escape tên khách, chặn khách truy cập trang Admin, xác nhận không đổi ví/hóa đơn/mail/provider trong fixture; light/dark, 1440/768/390/320px và trang chi tiết không tràn ngang. Test dùng database/adapter giả lập, không chứng minh thanh toán hay cấp dịch vụ thật đã nghiệm thu.

## Kết quả production

Release: `admin-orders-ui-20261124-d44d0476`.

Bản sao và manifest: `C:/Sites/VynxCloud-secrets/releases/admin-orders-ui-20261124-d44d0476`, ngoài webroot, ACL kế thừa thư mục release riêng. Có `runtime-before.zip`, manifest/hash, script phát hành và kết quả xác minh.

- 3/3 file runtime khớp hash sau deploy; 26 đường dẫn được bảo vệ bằng hash/kiểm tra tiếp tục vắng mặt.
- Bảo trì 0,57 giây trong lượt thay file; đã tháo đúng cờ của release. Không restart dịch vụ.
- Không migration hoặc ghi database. Vẫn 76 bảng; fingerprint 18 bản ghi gói VPS và 6 gói Hosting trước/sau giống nhau.
- Config, credential, sales mode và các feature flag giữ nguyên; không sửa webhook, bank cron, route hoặc mã MEOW-AI.
- Smoke HTTPS: `/`, `/login`, `/home?tab=hosting` HTTP 200, không phát hiện lỗi PHP. Hai URL `/cpanel/orders` và `?tab=waitlist` giữ redirect đăng nhập khi chưa xác thực.
- CSS mới có SHA-256 khớp payload tải qua HTTPS. GET webhook hiện có vẫn 503 bởi presentation guard như trước; không gửi POST giao dịch, đăng nhập khách, gửi email hoặc gọi provider thật để smoke.

Chưa kiểm tra tương tác bằng tài khoản Admin thật trên production; kiểm thử giao diện đầy đủ đã thực hiện ở preview. Số đơn hiển thị phụ thuộc database hiện hữu, không được seed thêm trong release này. Không bật Commerce Payment mới.

## Kiểm tra và rollback

Đăng nhập Cpanel → Đơn hàng dịch vụ, kiểm hai tab, tên khách/tên gói, phân trang và liên kết chi tiết. Nếu trình duyệt còn giữ giao diện cũ, tải lại trang bằng `Ctrl+F5`.

Rollback dùng bản sao file trước phát hành; chỉ hoàn tác đúng ba đường dẫn của manifest sau khi đối chiếu hash để không ghi đè sửa đổi phát sinh sau deploy. Không restore đè database, xóa đơn/sản phẩm, đổi quyền hoặc bật/tắt thanh toán để rollback giao diện.
