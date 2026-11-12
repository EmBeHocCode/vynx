# Tra Cứu Tính Năng Khi Bảo Vệ Đồ Án

Ngày chú thích ban đầu: **09/11/2026**; bổ sung backend: **10/11/2026**; rà theo nhóm: **11/11/2026**; đang viết lại lời giải thích cho dễ hiểu từ **12/11/2026**. Source được chú thích: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` (repo Vynx, không phải checkout MVC LittleCloud khác).

Tiến độ nằm trong [Kế hoạch chú thích source theo tính năng](KE_HOACH_CHU_THICH_SOURCE.md). **112 file backend đã có chú thích từ các đợt trước, nhưng lời giải thích đang được viết lại vì còn cứng và thiếu chi tiết.** Xem bảng đợt 12/11 để biết chính xác file nào đã viết lại; chưa coi toàn bộ năm nhóm đạt chỉ vì đủ số file. Không dùng việc thêm comment làm bằng chứng mọi tính năng đã nghiệm thu runtime.

## Cách Tìm Trong 30 Giây

### Không Nhớ Keyword Vẫn Tìm Được

Comment mới dùng **tên tính năng tiếng Việt có dấu**, không bắt buộc học thuộc mã. Trong file, tìm `CHỨC NĂNG:` để thấy điểm bắt đầu; các đoạn tiếp theo ghi tên thao tác và bước xử lý ngay cạnh code. `Ctrl+F` có thể tìm các từ như `MUA VPS`, `TRỪ SỐ DƯ`, `GỬI YÊU CẦU HỖ TRỢ`, không cần nhớ `VYNX-FEATURE`.

Đợt mới không bắt em nhận diện một dạng nhãn cố định. Đọc comment ngay trước đoạn đang cần trình bày: nó giải thích biến là thông tin gì, vì sao phải kiểm điều kiện, và phía sau có ghi DB/gọi API/trả JSON hay chưa. Một số file vẫn còn lời giải thích cũ; bảng phạm vi trong kế hoạch ghi rõ các phần chưa viết lại. Các ví dụ số trong comment là minh họa giả định, không phải giá bán/cấu hình production.

| Em muốn giải thích | Mở source chính | Điểm cần đọc |
| --- | --- | --- |
| Đăng ký, quên/đổi mật khẩu, sửa hồ sơ | [Đăng ký](../backend/controllers/client/register.php), [Quên mật khẩu](../backend/controllers/client/forgotpasword.php), [Đổi mật khẩu](../backend/controllers/client/updatepassword.php), [Hồ sơ](../backend/controllers/client/updateinfo.php) | Nhận form -> kiểm dữ liệu -> ghi tài khoản hoặc token -> trả kết quả. Mẫu đăng nhập ở tài liệu bên dưới. |
| Mua và quản lý dịch vụ | [Mua VPS](../backend/controllers/client/buyvps.php), [Giữ/chốt tiền](../backend/services/vps_checkout.php), [Duyệt đơn](../backend/services/vps_order_workflow.php), [Điều khiển VPS](../backend/controllers/client/actionvps.php), [Hosting](../backend/services/hosting_management.php) | Phân biệt báo giá, đã giữ tiền, đã gửi lệnh, đã cấp dịch vụ và chờ đối soát; demo không phải máy thật. |
| Nạp tiền và dashboard | [Webhook ngân hàng](../backend/controllers/callbacks/sepay.php), [Cộng ví](../backend/services/sepay_payment.php), [Doanh số tháng](../backend/services/sales_report.php), [Tình trạng VPS](../backend/services/vps_health.php) | Tiền nạp không phải doanh số, doanh số không phải lợi nhuận; không dữ liệu khác với lỗi truy vấn. |
| Chat, AI và diễn đàn | [Chat hỗ trợ](../backend/controllers/public/support_chat.php), [AI hỗ trợ](../backend/services/support_ai.php), [AI quản trị](../backend/services/meow_ai.php), [Ticket](../backend/controllers/client/ticket.php), [Diễn đàn](../backend/controllers/forum/action.php) | Tin được lưu ở đâu, khi nào gọi bot, lấy lịch sử nào, kiểm quyền gì trước khi giao câu trả lời. |
| Quyền quản trị và nền tảng | [Phân quyền](../backend/services/admin_permissions.php), [Sửa tài khoản](../backend/services/admin_user_security.php), [Cài đặt](../backend/services/site_settings.php), [Transaction](../backend/services/db.php), [Tài chính AI](../backend/controllers/admin/meow_finance.php) | Có quyền vào trang chưa đủ quyền sửa dữ liệu; transaction không hoàn tác được API bên ngoài. |

**Cách đọc một khối:** xem tên chức năng -> dữ liệu đi vào -> điều kiện dừng -> thao tác DB/API -> kết quả trả về. Các từ `transaction`, `callback`, `pending`, `review` được giải thích tại những khối sử dụng chúng, không chỉ nêu tên thuật ngữ.

### Tra Bằng Keyword Khi Cần

Muốn hiểu **một tính năng chạy từ đầu đến cuối**, đọc mẫu [Đăng nhập Vynx hoạt động như thế nào?](LUONG_DANG_NHAP.md), rồi tìm `VYNX-FLOW: AUTH_LOGIN` trong source. Mẫu nối từ thao tác bấm nút đến request, DB, 2FA, tạo phiên và request tiếp theo, không chỉ đặt tên từng khối code.

1. Trong VS Code, mở đúng thư mục source trên, bấm **Ctrl+Shift+F** và nhập `VYNX-FEATURE: AUTH_LOGIN` (ví dụ tính năng đăng nhập).
2. Mở controller để trình bày kiểm tra đầu vào/quyền; mở service để giải thích xử lý; mở page hoặc JS để chỉ giao diện/gửi request.
3. Khi giảng viên hỏi một bước cụ thể, tìm keyword trong file; khối chú thích trước hàm/nhánh chỉ đúng phần cần giải thích. Keyword có thể xuất hiện ở nhiều file vì một tính năng đi qua nhiều lớp.

Keyword không dấu để search dễ; nội dung chú thích là **tiếng Việt có dấu**. Comment đầu file cho biết file liên quan tính năng nào; comment trước hàm/nhánh giải thích cơ chế thực sự. Các dòng `// VYNX-FEATURE: KEYWORD | ...` nằm ngay trong luồng xử lý để chỉ bước kiểm tra, tính toán, ghi dữ liệu hoặc xử lý lỗi. `Ctrl+G` dùng để tới dòng hiện tại trong bảng.

## Đi Sâu Vào Backend

Không cần đọc tuần tự toàn bộ file. Tìm keyword rồi dùng nội dung sau dấu `|` để đến đúng bước giảng viên hỏi:

| Nhóm | File nên mở | Các bước đã đánh dấu bên trong |
| --- | --- | --- |
| Tài khoản | `controllers/client/login.php`, `register.php`, `authenticator.php`; `services/auth_security.php` | CSRF, CAPTCHA, kiểm tra trùng, hash cũ/mới, 2FA, phiên đăng nhập, remember token, reset và thu hồi phiên. |
| Mua và quản lý VPS | `controllers/client/buyvps.php`, `actionvps.php`, `renewvps.php`, `upgradevps.php`; `services/vps_checkout.php`, `vps_order_workflow.php` | Quyền sở hữu, giá/coupon, khóa chống lặp, giữ ví, duyệt đơn, cấp phát, cài lại, gia hạn, nâng cấp và đối soát/hoàn tiền. |
| Hosting và Cronjob | `controllers/client/buyhosting.php`, `buycronjob.php`; `services/hosting_demo.php`, `hosting_management.php` | Chọn demo/live, ví mô phỏng, tính giá, gọi WHM/AgencyAPI, cPanel, kế hoạch thao tác và kết quả mơ hồ. Không coi luồng legacy có cùng bảo đảm với checkout VPS. |
| Nạp tiền và báo cáo | `controllers/callbacks/sepay.php`; `services/sepay_payment.php`, `sales_report.php`, `vps_health.php` | Xác thực webhook, nhận diện giao dịch, chống cộng trùng, cấn nợ, ghi sổ ví, tách live/demo và phân biệt không có giao dịch với lỗi truy vấn. |
| Hỗ trợ, AI và quyền | `controllers/client/ticket.php`, `controllers/public/support_chat.php`; `services/meow_ai.php`, `support_ai.php`, `ai_finance.php`, `admin_permissions.php` | Danh tính phiên chat, chống gửi lặp, lịch sử có giới hạn, PHP direct/bridge, ca trực, kiểm tra lại quyền trước lưu, evidence và audit tài chính. |

Các đường dẫn trong bảng này tính từ `backend/`. Từ source root, tìm riêng các mốc bên trong luồng bằng `rg -n '// VYNX-FEATURE:' backend`.

## Bản Đồ Luồng

| Lớp | Nơi tìm | Điều cần trình bày |
| --- | --- | --- |
| Điều hướng | `scripts/windows-php-router.php`, `.htaccess` | URL được ánh xạ tới file nào. Mapping chưa bảo đảm target tồn tại hoặc người dùng có quyền. |
| Giao diện | `frontend/pages/`, `frontend/components/`, `frontend/public/assets/js/` | Hiển thị form/dữ liệu, gửi request, nhận kết quả; không thay vai trò kiểm tra của server. |
| Điểm nhận yêu cầu | `backend/controllers/` | Session/CSRF, đầu vào, chủ sở hữu hoặc quyền tương ứng, điều phối thao tác. Không mặc định mọi handler legacy có cùng mức bảo vệ. |
| Nghiệp vụ | `backend/services/` | Transaction, khóa chống lặp, tính giá, adapter nhà cung cấp, kiểm tra quyền và xử lý kết quả. |
| Tác vụ nền | `backend/jobs/`, `scripts/process-meow-memory.php` | Luồng theo lịch/hàng chờ; có file không chứng minh task production đang chạy. |

## Điểm Mở Nhanh

| Câu hỏi | Keyword | Nên chỉ gì |
| --- | --- | --- |
| Đăng nhập kiểm tra ở đâu? | `AUTH_LOGIN`, `ACCOUNT_SECURITY` | Controller login → xác minh mật khẩu/2FA → tạo phiên trong auth_security. |
| Mua VPS sao không trừ tiền/cấp máy hai lần? | `VPS_ORDER`, `VPS_FULFILLMENT` | Chuẩn bị checkout/khóa ví → hàng chờ hoặc provider → chốt paid/refunded/review. |
| Vì sao khách không điều khiển VPS người khác? | `VPS_MANAGEMENT`, `ADMIN_PERMISSIONS` | Điều kiện user_id tại controller khách; permission actor thật ở service quản trị. |
| Bot thực sự gọi model ở đâu? | `AI_PHP_DIRECT`, `AI_ADMIN_CHAT`, `AI_SUPPORT_CHAT` | Helper PHP trả trực tiếp khác nhánh bridge gọi backend bot. Renderer textContent là lớp hiển thị riêng. |
| Dashboard tính doanh số thế nào? | `MONTHLY_SALES`, `VPS_HEALTH` | Giao dịch VPS live đã đối chiếu theo tháng; tách demo/unverified; không phải lợi nhuận hoặc telemetry máy khách. |

## Danh Mục Keyword

Bảng sau dẫn tới **dòng chú thích hiện tại**, không phải số dòng cũ trong báo cáo 07/11. Keyword là cách tra bền hơn vì số dòng sẽ đổi khi sửa source. Mỗi hàng chọn một điểm vào và tối đa hai file đi sâu; tìm toàn bộ keyword để thấy các phần còn lại.

### Tài Khoản Và Bảo Mật

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `AUTH_REGISTER` | Đăng ký tài khoản | [backend/controllers/client/register.php:119](../backend/controllers/client/register.php#L119) | [backend/services/auth_security.php:3](../backend/services/auth_security.php#L3) |
| `AUTH_LOGIN` | Đăng nhập bằng tài khoản | [backend/controllers/client/login.php:5](../backend/controllers/client/login.php#L5) | [backend/services/auth_security.php:243](../backend/services/auth_security.php#L243) |
| `AUTH_GOOGLE` | Đăng nhập Google | [backend/controllers/client/google.php:3](../backend/controllers/client/google.php#L3) | [backend/services/google_auth_security.php:21](../backend/services/google_auth_security.php#L21) |
| `AUTH_PASSWORD` | Khôi phục và đổi mật khẩu | [backend/controllers/client/forgotpasword.php:3](../backend/controllers/client/forgotpasword.php#L3) | [backend/services/auth_security.php:493](../backend/services/auth_security.php#L493)<br>[backend/controllers/client/updatepassword.php:3](../backend/controllers/client/updatepassword.php#L3) |
| `ACCOUNT_SECURITY` | 2FA, thiết bị và thu hồi phiên | [backend/controllers/client/authenticator.php:3](../backend/controllers/client/authenticator.php#L3) | [frontend/pages/account/security.php:3](../frontend/pages/account/security.php#L3)<br>[backend/services/auth_security.php:368](../backend/services/auth_security.php#L368) |
| `ACCOUNT_PROFILE` | Hồ sơ cá nhân và điều kiện mua | [backend/controllers/client/updateinfo.php:3](../backend/controllers/client/updateinfo.php#L3) | [backend/services/profile.php:69](../backend/services/profile.php#L69) |
| `ACCOUNT_AVATAR` | Avatar và khung avatar | [backend/controllers/client/updateavatar.php:3](../backend/controllers/client/updateavatar.php#L3) | [frontend/pages/account/index.php:3](../frontend/pages/account/index.php#L3) |
| `PUBLIC_PROFILE` | Hồ sơ công khai và riêng tư | [backend/controllers/client/updateinfo.php:4](../backend/controllers/client/updateinfo.php#L4) | [frontend/pages/public-profile.php:3](../frontend/pages/public-profile.php#L3)<br>[backend/services/profile.php:82](../backend/services/profile.php#L82) |
| `ACCOUNT_LOGS` | Nhật ký tài khoản | [frontend/pages/account/log.php:3](../frontend/pages/account/log.php#L3) | Tìm keyword trong file ở cột bên. |
| `UI_PREFERENCES` | Giao diện, cursor và âm thanh | [frontend/layouts/app/header.php:3](../frontend/layouts/app/header.php#L3) | Tìm keyword trong file ở cột bên. |
| `LEGAL_POLICIES` | Chính sách và chấp thuận phiên bản | [frontend/pages/legal/consent.php:3](../frontend/pages/legal/consent.php#L3) | [backend/services/legal.php:259](../backend/services/legal.php#L259) |
| `AUTH_LOGOUT` | Đăng xuất và kết thúc phiên đăng nhập | [frontend/pages/auth/logout.php:3](../frontend/pages/auth/logout.php#L3) | [backend/services/auth_security.php:7](../backend/services/auth_security.php#L7) |

### Dịch Vụ VPS, Hosting Và Cronjob

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `VPS_CATALOG` | Danh mục và báo giá VPS | [frontend/pages/home/index.php:2](../frontend/pages/home/index.php#L2) | [backend/services/vps_api.php:99](../backend/services/vps_api.php#L99)<br>[backend/services/meow_readonly.php:73](../backend/services/meow_readonly.php#L73) |
| `VPS_ORDER` | Đặt VPS và giữ/trừ số dư | [backend/controllers/client/buyvps.php:3](../backend/controllers/client/buyvps.php#L3) | [backend/services/vps_checkout.php:79](../backend/services/vps_checkout.php#L79)<br>[backend/services/idempotency.php:31](../backend/services/idempotency.php#L31) |
| `VPS_FULFILLMENT` | Hàng chờ, duyệt và cấp phát VPS | [backend/services/vps_order_workflow.php:46](../backend/services/vps_order_workflow.php#L46) | Tìm keyword trong file ở cột bên. |
| `VPS_MANAGEMENT` | Danh sách và quản lý VPS đã mua | [backend/controllers/client/actionvps.php:34](../backend/controllers/client/actionvps.php#L34) | [frontend/pages/vps/dashboard.php:3](../frontend/pages/vps/dashboard.php#L3) |
| `VPS_POWER` | Bật, dừng và khởi động lại VPS | [backend/controllers/client/actionvps.php:95](../backend/controllers/client/actionvps.php#L95) | Tìm keyword trong file ở cột bên. |
| `VPS_REINSTALL` | Cài lại hệ điều hành VPS | [backend/controllers/client/actionvps.php:110](../backend/controllers/client/actionvps.php#L110) | Tìm keyword trong file ở cột bên. |
| `VPS_RENEW` | Gia hạn VPS | [backend/controllers/client/renewvps.php:3](../backend/controllers/client/renewvps.php#L3) | [backend/services/service_management.php:3](../backend/services/service_management.php#L3)<br>[backend/services/vps_checkout.php:4](../backend/services/vps_checkout.php#L4) |
| `VPS_UPGRADE` | Nâng cấp tài nguyên VPS | [backend/controllers/client/upgradevps.php:3](../backend/controllers/client/upgradevps.php#L3) | [backend/services/service_management.php:4](../backend/services/service_management.php#L4) |
| `VPS_DEMO` | VPS mô phỏng và giới hạn đồ án | [frontend/pages/vps/dashboard.php:4](../frontend/pages/vps/dashboard.php#L4) | [backend/services/vps_demo.php:74](../backend/services/vps_demo.php#L74) |
| `VPS_RECONCILIATION` | Đối soát và hoàn tiền checkout VPS | [backend/controllers/admin/vps_reconcile.php:3](../backend/controllers/admin/vps_reconcile.php#L3) | [backend/services/vps_reconciliation.php:17](../backend/services/vps_reconciliation.php#L17) |
| `ADMIN_VPS_ACTIONS` | Quản trị khóa, mở khóa, hủy VPS | [backend/controllers/admin/actionvps.php:3](../backend/controllers/admin/actionvps.php#L3) | Tìm keyword trong file ở cột bên. |
| `VPS_EXPIRY` | Worker VPS hết hạn và xóa quá hạn | [backend/jobs/cron/vps/_lifecycle.php:3](../backend/jobs/cron/vps/_lifecycle.php#L3) | Tìm keyword trong file ở cột bên. |
| `VPS_STATUS_LIMITS` | Telemetry VPS, backup và snapshot | [frontend/pages/vps/dashboard.php:5](../frontend/pages/vps/dashboard.php#L5) | [backend/services/vps_api.php:322](../backend/services/vps_api.php#L322) |
| `HOSTING_ORDER` | Mua Hosting live | [backend/controllers/client/buyhosting.php:3](../backend/controllers/client/buyhosting.php#L3) | [backend/services/hosting.php:3](../backend/services/hosting.php#L3) |
| `HOSTING_DEMO` | Hosting đồ án không gọi nhà cung cấp | [backend/controllers/client/buyhosting.php:12](../backend/controllers/client/buyhosting.php#L12) | [backend/services/hosting_mode.php:3](../backend/services/hosting_mode.php#L3)<br>[backend/services/hosting_demo.php:54](../backend/services/hosting_demo.php#L54) |
| `HOSTING_MANAGEMENT` | Quản lý Hosting đã mua | [backend/controllers/client/actionhosting.php:3](../backend/controllers/client/actionhosting.php#L3) | [backend/services/hosting_management.php:240](../backend/services/hosting_management.php#L240) |
| `HOSTING_CPANEL` | cPanel và tài nguyên Hosting | [backend/services/hosting_management.php:153](../backend/services/hosting_management.php#L153) | [backend/services/hosting.php:4](../backend/services/hosting.php#L4) |
| `ADMIN_HOSTING_CATALOG` | Server và gói Hosting quản trị | [backend/controllers/admin/hosting.php:3](../backend/controllers/admin/hosting.php#L3) | [frontend/pages/admin/hosting/package-edit.php:3](../frontend/pages/admin/hosting/package-edit.php#L3)<br>[backend/services/hosting.php:5](../backend/services/hosting.php#L5) |
| `HOSTING_EXPIRY` | Hosting hết hạn, gia hạn và thu hồi theo lịch | [backend/jobs/cron/hosting/expired.php:3](../backend/jobs/cron/hosting/expired.php#L3) | [backend/jobs/cron/hosting/extend.php:3](../backend/jobs/cron/hosting/extend.php#L3)<br>[backend/jobs/cron/hosting/remove.php:3](../backend/jobs/cron/hosting/remove.php#L3) |
| `CRONJOB_ORDER` | Đặt dịch vụ Cronjob | [backend/controllers/client/buycronjob.php:3](../backend/controllers/client/buycronjob.php#L3) | [backend/services/agency_api.php:3](../backend/services/agency_api.php#L3) |
| `CRONJOB_MANAGEMENT` | Quản lý, gia hạn và xem log Cronjob | [backend/controllers/client/actioncronjob.php:3](../backend/controllers/client/actioncronjob.php#L3) | [backend/controllers/client/renewcronjob.php:3](../backend/controllers/client/renewcronjob.php#L3)<br>[frontend/pages/cronjob/dashboard.php:3](../frontend/pages/cronjob/dashboard.php#L3) |
| `ROUTING_LIMITS` | Route tồn tại nhưng thiếu file xử lý | [scripts/windows-php-router.php:3](../scripts/windows-php-router.php#L3) | Tìm keyword trong file ở cột bên. |

### Ví, Thanh Toán Và Cộng Đồng

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `WALLET_TOPUP` | Nạp ví ngân hàng và kiểm tra ghi nhận | [backend/controllers/client/deposit_status.php:3](../backend/controllers/client/deposit_status.php#L3) | [frontend/pages/billing/index.php:3](../frontend/pages/billing/index.php#L3)<br>[backend/services/deposit_status.php:6](../backend/services/deposit_status.php#L6) |
| `PAYMENT_SETTLEMENT` | Tiếp nhận và đối soát nạp ngân hàng | [backend/controllers/callbacks/sepay.php:3](../backend/controllers/callbacks/sepay.php#L3) | [backend/services/sepay_security.php:6](../backend/services/sepay_security.php#L6)<br>[backend/services/sepay_payment.php:8](../backend/services/sepay_payment.php#L8) |
| `WALLET_HISTORY` | Số dư, lịch sử nạp và biến động ví | [frontend/pages/account/balance.php:3](../frontend/pages/account/balance.php#L3) | [backend/services/recharge_history.php:34](../backend/services/recharge_history.php#L34)<br>[frontend/pages/account/recharge-history.php:3](../frontend/pages/account/recharge-history.php#L3) |
| `SERVICE_INVOICES` | Hóa đơn dịch vụ | [frontend/pages/account/invoice.php:3](../frontend/pages/account/invoice.php#L3) | [backend/services/vps_checkout.php:5](../backend/services/vps_checkout.php#L5) |
| `CARD_TOPUP_PAUSED` | Nạp thẻ cào đang tạm đóng trong source | [backend/controllers/callbacks/card.php:3](../backend/controllers/callbacks/card.php#L3) | [backend/services/card_topup.php:3](../backend/services/card_topup.php#L3)<br>[backend/controllers/client/card.php:3](../backend/controllers/client/card.php#L3) |
| `COUPONS` | Coupon VPS và khuyến mại | [frontend/pages/admin/recharge/coupons.php:3](../frontend/pages/admin/recharge/coupons.php#L3) | [backend/services/vps_coupon.php:6](../backend/services/vps_coupon.php#L6) |
| `REFUND_BOUNDARY` | Yêu cầu hoàn tiền và ranh giới tự động | [backend/controllers/client/ticket.php:3](../backend/controllers/client/ticket.php#L3) | [backend/services/vps_checkout.php:6](../backend/services/vps_checkout.php#L6)<br>[backend/services/legal.php:4](../backend/services/legal.php#L4) |
| `FORUM` | Diễn đàn, bình luận và phản ứng | [backend/controllers/forum/action.php:215](../backend/controllers/forum/action.php#L215) | Tìm keyword trong file ở cột bên. |
| `FORUM_CHAT` | Hội thoại và thông báo trong forum | [backend/controllers/forum/action.php:487](../backend/controllers/forum/action.php#L487) | [backend/services/forum.php:126](../backend/services/forum.php#L126) |
| `AFFILIATE` | Giới thiệu, hoa hồng và chuyển về ví chính | [backend/controllers/client/affiliate_withdraw.php:3](../backend/controllers/client/affiliate_withdraw.php#L3) | [frontend/pages/account/affiliate.php:3](../frontend/pages/account/affiliate.php#L3) |
| `NOTIFICATIONS` | Chuông thông báo và đánh dấu đã đọc | [backend/controllers/client/notifications.php:3](../backend/controllers/client/notifications.php#L3) | [backend/services/notifications.php:123](../backend/services/notifications.php#L123) |

### Hỗ Trợ Và Meow-AI

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `SUPPORT_TICKETS` | Ticket hỗ trợ của khách hàng | [backend/controllers/client/ticket.php:77](../backend/controllers/client/ticket.php#L77) | Tìm keyword trong file ở cột bên. |
| `SUPPORT_CHAT` | Chat hỗ trợ công khai và vòng đời phiên | [backend/controllers/public/support_chat.php:3](../backend/controllers/public/support_chat.php#L3) | [backend/services/support_chat_lifecycle.php:31](../backend/services/support_chat_lifecycle.php#L31) |
| `ADMIN_SUPPORT` | Quản trị ticket và hồi đáp hỗ trợ | [backend/controllers/admin/ticket.php:3](../backend/controllers/admin/ticket.php#L3) | [backend/services/support_chat_lifecycle.php:4](../backend/services/support_chat_lifecycle.php#L4) |
| `SUPPORT_SHIFTS` | Check-in/check-out ca và chuyển người/AI | [backend/controllers/admin/meow_ai.php:58](../backend/controllers/admin/meow_ai.php#L58) | [backend/services/support_ai.php:49](../backend/services/support_ai.php#L49) |
| `AI_ADMIN_CHAT` | Chat Meow quản trị và phiên hội thoại riêng | [backend/controllers/admin/meow_ai.php:4](../backend/controllers/admin/meow_ai.php#L4) | [backend/services/meow_ai.php:205](../backend/services/meow_ai.php#L205) |
| `AI_SUPPORT_CHAT` | AI hỗ trợ khách và giới hạn dữ liệu | [backend/services/meow_readonly.php:4](../backend/services/meow_readonly.php#L4) | [backend/services/support_ai.php:148](../backend/services/support_ai.php#L148) |
| `AI_PRIVATE_MEMORY` | Đồng bộ bộ nhớ riêng có hàng chờ | [backend/services/ai_private_memory.php:13](../backend/services/ai_private_memory.php#L13) | [scripts/process-meow-memory.php:3](../scripts/process-meow-memory.php#L3) |
| `AI_PHP_DIRECT` | Đọc dữ liệu trực tiếp có giới hạn ở PHP | [backend/services/meow_ai.php:267](../backend/services/meow_ai.php#L267) | [backend/services/meow_readonly.php:214](../backend/services/meow_readonly.php#L214) |
| `AI_READ_TOOLS_STAGING` | Gateway tools đọc riêng theo phiên (local/staging) | [backend/controllers/public/meow_read.php:3](../backend/controllers/public/meow_read.php#L3) | [backend/services/meow_read_gateway.php:100](../backend/services/meow_read_gateway.php#L100)<br>[backend/services/meow_read_facade.php:117](../backend/services/meow_read_facade.php#L117) |
| `AI_ACCOUNT` | Danh tính tài khoản AI không phải quản trị viên | [backend/services/admin_permissions.php:5](../backend/services/admin_permissions.php#L5) | [backend/services/ai_account.php:3](../backend/services/ai_account.php#L3) |
| `AI_FINANCE` | Đề nghị tài chính AI có bằng chứng và hạn mức | [backend/controllers/admin/meow_finance.php:3](../backend/controllers/admin/meow_finance.php#L3) | [backend/services/ai_finance.php:252](../backend/services/ai_finance.php#L252) |
| `CHAT_RENDERING` | Renderer hội thoại và Markdown | [frontend/public/assets/js/landing-support-chat.js:360](../frontend/public/assets/js/landing-support-chat.js#L360) | [frontend/public/assets/js/meow-ai-admin.js:74](../frontend/public/assets/js/meow-ai-admin.js#L74) |

### Quản Trị Và Vận Hành

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `ADMIN_DASHBOARD` | Dashboard quản trị | [frontend/pages/admin/index.php:3](../frontend/pages/admin/index.php#L3) | [backend/services/admin_permissions.php:3](../backend/services/admin_permissions.php#L3) |
| `MONTHLY_SALES` | Số giao dịch và doanh số VPS theo tháng | [backend/services/sales_report.php:29](../backend/services/sales_report.php#L29) | [frontend/components/admin-monthly-sales.php:3](../frontend/components/admin-monthly-sales.php#L3) |
| `VPS_HEALTH` | Phân loại tình trạng dịch vụ VPS | [backend/services/vps_health.php:27](../backend/services/vps_health.php#L27) | [frontend/components/admin-vps-health.php:3](../frontend/components/admin-vps-health.php#L3) |
| `WEB_SERVER_METRICS` | Metrics máy chủ chạy webshop | [backend/controllers/admin/server_metrics.php:3](../backend/controllers/admin/server_metrics.php#L3) | [backend/services/server_metrics.php:154](../backend/services/server_metrics.php#L154) |
| `ADMIN_PERMISSIONS` | Tài khoản và phân quyền quản trị | [frontend/pages/admin/users/edit.php:3](../frontend/pages/admin/users/edit.php#L3) | [backend/services/admin_permissions.php:38](../backend/services/admin_permissions.php#L38)<br>[backend/services/admin_user_security.php:27](../backend/services/admin_user_security.php#L27) |
| `ADMIN_VPS_CATALOG` | Quản trị danh mục VPS và cấu hình kinh doanh | [frontend/pages/admin/vps/config.php:3](../frontend/pages/admin/vps/config.php#L3) | [backend/services/admin_vps_catalog.php:3](../backend/services/admin_vps_catalog.php#L3)<br>[frontend/pages/admin/vps/plan.php:3](../frontend/pages/admin/vps/plan.php#L3) |
| `ADMIN_HISTORY` | Lịch sử giao dịch và hoạt động quản trị | [frontend/pages/admin/history/logs.php:3](../frontend/pages/admin/history/logs.php#L3) | [backend/services/admin_bank_history.php:3](../backend/services/admin_bank_history.php#L3)<br>[frontend/pages/admin/history/transactions.php:3](../frontend/pages/admin/history/transactions.php#L3) |
| `ADMIN_SETTINGS` | Cấu hình website, theme và kiểm duyệt nội dung | [frontend/pages/admin/system/settings.php:3](../frontend/pages/admin/system/settings.php#L3) | [backend/services/site_settings.php:108](../backend/services/site_settings.php#L108)<br>[backend/services/forum_admin.php:3](../backend/services/forum_admin.php#L3) |
| `DATABASE_EXPORT` | Xuất database quản trị | [backend/controllers/admin/database_export.php:3](../backend/controllers/admin/database_export.php#L3) | [backend/services/database_export.php:6](../backend/services/database_export.php#L6) |
| `ADMIN_AFFILIATE` | Cấu hình và lịch sử hoa hồng quản trị | [frontend/pages/admin/affiliate/config.php:3](../frontend/pages/admin/affiliate/config.php#L3) | [frontend/pages/admin/affiliate/history.php:3](../frontend/pages/admin/affiliate/history.php#L3)<br>[frontend/pages/admin/affiliate/withdraw.php:3](../frontend/pages/admin/affiliate/withdraw.php#L3) |
| `ADMIN_CRONJOB` | Cấu hình và lịch sử Cronjob quản trị | [backend/controllers/admin/del_cronjob.php:3](../backend/controllers/admin/del_cronjob.php#L3) | [frontend/pages/admin/cronjob/config.php:3](../frontend/pages/admin/cronjob/config.php#L3) |
| `ADMIN_WALLET` | Điều chỉnh số dư tài khoản bởi quản trị | [frontend/pages/admin/users/edit.php:4](../frontend/pages/admin/users/edit.php#L4) | [backend/services/admin_permissions.php:6](../backend/services/admin_permissions.php#L6) |

### Nền Tảng Dùng Chung

| Keyword | Tính năng | Điểm vào | Đi sâu |
| --- | --- | --- | --- |
| `APP_BOOTSTRAP` | Khởi tạo request, phụ thuộc và schema tương thích | [backend/bootstrap/init.php:2](../backend/bootstrap/init.php#L2) | [backend/bootstrap/init.php:231](../backend/bootstrap/init.php#L231) |
| `APP_ROUTING` | URL nội bộ và prefix thư mục XAMPP | [backend/bootstrap/init.php:42](../backend/bootstrap/init.php#L42) | [backend/services/functions.php:7](../backend/services/functions.php#L7) |
| `DATABASE_TRANSACTION` | Giữ kết nối/khóa, commit và rollback | [backend/services/db.php:51](../backend/services/db.php#L51) | [backend/services/db.php:11](../backend/services/db.php#L11) |
| `SEARCH_FILTERS` | Tìm kiếm, khoảng ngày và phân trang | [backend/services/search_filters.php:2](../backend/services/search_filters.php#L2) | [backend/services/functions.php:138](../backend/services/functions.php#L138) |
| `SUBMISSION_GUARD` | Chặn double-click theo session | [backend/services/submission_guard.php:2](../backend/services/submission_guard.php#L2) | Không thay khóa/idempotency DB trong checkout. |

## Các Điểm Cần Nói Đúng

1. **Đăng nhập và quyền:** menu chỉ điều hướng; quyền được backend đối chiếu. Tài khoản `ai_bot` không đồng nghĩa admin.
2. **Đơn hàng, tiền và cấp dịch vụ:** nạp ví khác mua dịch vụ; hóa đơn paid không tự chứng minh máy đã cấp. Timeout/review chưa phải thất bại, không gửi lại đơn mù.
3. **Live và demo:** VPS demo không tạo VM/SSH/RDP thật. Hosting demo local dùng ví riêng; không mặc định VPS demo dùng cùng ví. Comment mô tả source local, không tuyên bố mode này đã bật production.
4. **AI và báo cáo:** câu PHP direct không qua model. Tools local/staging không mặc định đã bật production. Doanh số tháng không phải lợi nhuận; thiếu dữ liệu/lỗi đọc không tự đổi thành 0.
5. **Giới hạn:** CPU/RAM máy chạy webshop khác telemetry của VPS khách. Chưa có căn cứ ghi backup/snapshot đầy đủ là tính năng đã làm xong; route có mapping vẫn có thể thiếu target.

## Phạm Vi Kiểm Tra

**Rà bổ sung 11/11:** sau 112 file backend, đã kiểm 276 file do dự án quản lý, giữ nguyên 211 file đã có comment và thêm comment vào 65 file còn thiếu. Không đồng nghĩa mọi file vendor/CSS/test/SQL đều thuộc phạm vi này. Xem [biên bản rà bổ sung và phạm vi phát hành](SOAT_CHU_THICH_VA_PHAT_HANH_20261111.md).

Đợt đầu thêm **219 khối comment trong 132 file**, bao phủ 69 mục đã kiểm kê và hai keyword điều hướng phụ (`ADMIN_NAVIGATION`, `CUSTOMER_NAVIGATION`); parser PHP/JavaScript hợp lệ và bỏ đúng các comment đó thì khớp source trước đợt đầu. Đợt bổ sung thêm **171 mốc chú thích bên trong 24 file backend**; đồng thời thay hai dòng comment giả định về nâng cấp VPS bằng mô tả đúng luồng hiện tại và lưu ý phải đối chiếu contract live.

Kiểm tra đợt bổ sung: **112 file PHP backend parse thành công**. So sánh toàn bộ token PHP sau khi loại comment/whitespace cho kết quả **không đổi mã thực thi** so với trước đợt bổ sung; nội dung chuỗi, SQL và inline HTML vẫn được giữ trong phép so sánh. Các link/số dòng bên dưới được kiểm tra theo keyword sau khi thêm comment. Không đổi logic, câu trả lời, SQL, route, quyền, config, database hoặc deploy. Các chỉnh sửa có sẵn trước công việc được giữ nguyên.

Bản kiểm kê ở `notes/ai-handoff/` vẫn là snapshot lịch sử ngày 07/11: hash và số dòng của snapshot đó không tự cập nhật theo comment ngày 09/11. Không dùng hash khác do comment để kết luận logic production đã đổi. Chưa chạy lại mua/thanh toán/gọi provider/model hoặc nghiệm thu mọi tính năng runtime trong đợt chú thích này.

Ngày 11/11 bổ sung **98 mốc chú thích trong 15 file của nhóm tài khoản**: quên/đổi mật khẩu, email reset, Google OAuth, 2FA, hồ sơ/avatar, chấp thuận chính sách, session và các nhánh legacy liên quan. Kiểm tra sau đợt này: 112 file PHP parse hợp lệ; token thực thi khớp trước sửa; 149 link dòng trong danh mục keyword trỏ đúng mốc. Không ghi đè source LittleCloud hoặc đồng bộ sang các bản local khác, không commit/deploy.

Cùng ngày, nhóm 2 bổ sung **258 mốc chú thích trong 39 file VPS, Hosting và Cronjob**, làm rõ từ controller qua service/adapter đến worker/mail. Kiểm tra độc lập so với trước nhóm 2: 112 file PHP parse hợp lệ, mã thực thi không đổi và các link dòng được cập nhật. Luồng legacy/giới hạn provider được ghi đúng tại code, không tự sửa chức năng, bật scheduler hoặc thử cấp máy thật trong công việc chú thích.

Nhóm 3 bổ sung **115 mốc chú thích trong 17 file ví, thanh toán và thống kê**, gồm callback SePay/thẻ, polling, hoa hồng, lịch sử, báo cáo và evidence/policy/audit tài chính AI. Kiểm tra riêng trước/sau nhóm 3: 112 file PHP parse hợp lệ, token thực thi không đổi, 149 link dòng trỏ đúng keyword. Không thực hiện nạp tiền, duyệt tài chính, gọi model/provider hoặc deploy để nghiệm thu comment.

Nhóm 4 bổ sung **166 mốc chú thích trong 23 file AI, hỗ trợ và diễn đàn**, đi sâu các nhánh PHP direct/bridge/staging, scope admin/public, bộ nhớ, ca trực, reserve/commit job, khóa vòng đời chat, ticket và thông báo. Kiểm tra riêng trước/sau: 112 file PHP parse hợp lệ, token thực thi không đổi và 149 link dòng được cập nhật đúng keyword. Không gọi model, ghi dữ liệu ứng dụng, đồng bộ source khác, commit hoặc deploy. Comment mô tả các giới hạn tại code, không tự sửa lỗi hay chứng minh tools đã bật production.

Nhóm 5 bổ sung **228 mốc chú thích trong 18 file quản trị và nền tảng chung**: bootstrap/URL thư mục con, dispatcher cập nhật/xóa, RBAC/lưu tài khoản, DB/transaction, tìm kiếm/phân trang, chống gửi trùng, chính sách, cấu hình, metrics host, dump SQL và gửi thông báo. Đã kiểm 112 file PHP parse hợp lệ, token mã thực thi/chuỗi/SQL/inline HTML giữ nguyên và **158 link dòng** trỏ đúng keyword. Mẫu email giữ cả định dạng kết thúc file gốc. Không thực thi bootstrap, truy cập DB/API/model, chạy dump/collector/mail, commit hoặc deploy để kiểm comment.

Hoàn tất **112/112 file backend** trong kế hoạch 5 nhóm. Không tự suy thành đã chú thích mọi file frontend, script, migration hoặc đã khắc phục các giới hạn legacy được ghi tại code. Bản được chỉnh vẫn là source local ghi đầu tài liệu, chưa đồng bộ sang Azure hoặc các checkout khác.

Lệnh tìm trong terminal (khi có rg):

```powershell
rg -n 'VYNX-FEATURE: AUTH_LOGIN' backend frontend
rg -n 'VYNX-FEATURE: VPS_ORDER' backend frontend
rg -n 'VYNX-FEATURE: AI_PHP_DIRECT' backend
```

Để diễn tập: chọn một tính năng, chỉ giao diện → controller → service, rồi giải thích điều kiện quyền và nhánh lỗi; không cần đọc nguyên file trước hội đồng.

