# Kiến trúc, source và nghiệp vụ

Mốc tổng hợp: **29/10/2026**. Các đường dẫn dưới đây tính từ root repo. Đây là bản định hướng từ source/hồ sơ, không phải đặc tả mọi nhánh đã được nghiệm thu.

## 1. Cấu trúc đang dùng

```text
index.php                       Entry landing
.htaccess                       Rewrite Apache và bảo vệ đường dẫn
backend/bootstrap/init.php      Cấu hình, URL, DB, session, service
backend/controllers/            client / admin / public / callbacks / forum
backend/services/               Nghiệp vụ, quyền, DB, API và Meow
backend/jobs/cron/               Entry CLI và tác vụ định kỳ
backend/migrations/             Nâng schema theo dependency
backend/seeds/                  Seed tách riêng
frontend/layouts/               app / account / admin / landing
frontend/pages/                 Trang khách, dịch vụ, hỗ trợ và admin
frontend/components/            Thành phần giao diện dùng chung
frontend/public/assets/         CSS, JS, font, ảnh, vendor và license
database/                       Schema nền, không thay toàn bộ migration
scripts/                        Router Windows, công cụ test/deploy/CLI
tests/                          Logic, HTTP, browser và fixture
docs/                           Bộ tài liệu tổng hợp
libs/ models/ views/ cpanel/     Đường dẫn tương thích legacy
upload/                         Media/runtime, không đồng bộ đè khi deploy
vendor/                         Composer dependency, không sửa trực tiếp
```

PHP page/controller/service, không phải Laravel/MVC thuần: còn page legacy có truy vấn hoặc logic trực tiếp. MySQLi kết nối MariaDB/MySQL; tiền/checkout dùng InnoDB và transaction. Dependency xem `composer.json`/lock, không thêm React chỉ để port hiệu ứng landing.

DocumentRoot là root repo, **không tự đổi sang `frontend/public`**. URL asset công khai `/assets/*` map vào assets frontend; URL nội bộ dựng bằng helper/base path thay vì hardcode root `/` trên local thư mục con.

## 2. File theo trách nhiệm

| Nội dung | Nguồn chính |
| --- | --- |
| URL/session/khởi tạo | `backend/bootstrap/init.php`, `backend/services/session.php`, `.htaccess`, `scripts/windows-php-router.php` |
| Quyền | `backend/services/admin_permissions.php`, `backend/services/admin_user_security.php` |
| VPS/API | `backend/services/vps_api.php`, `backend/controllers/client/buyvps.php`, `renewvps.php`, `upgradevps.php`, `actionvps.php` |
| Checkout/đối soát | `backend/services/vps_checkout.php`, controller admin đối soát, `frontend/pages/vps/history.php` |
| Đơn/email | `backend/services/vps_order_mail.php`, `backend/jobs/cron/vps/orders.php` và service workflow liên quan |
| Doanh số | `backend/services/sales_report.php`, `frontend/components/admin-monthly-sales.php` |
| Tình trạng VPS | `backend/services/vps_health.php`, `frontend/components/admin-vps-health.php`, `frontend/pages/admin/vps/history.php` |
| Meow admin/hỗ trợ | `backend/services/meow_ai.php`, `support_ai.php`, `meow_readonly.php`, `backend/controllers/public/support_chat.php` |
| Landing | `frontend/pages/landing/`, `frontend/layouts/landing/`, các asset `landing-*` |

Các tên gợi ý trong roadmap cũ không mặc nhiên là file đã tồn tại. Không di chuyển module chỉ để đẹp sơ đồ làm hỏng import/entry tương thích.

## 3. Tài khoản và quyền

| Vai trò | Phạm vi chính | Giới hạn |
| --- | --- | --- |
| Guest / member | Công khai; thành viên dùng ví/đơn/dịch vụ/ticket của mình | Không đọc dữ liệu khách khác hoặc báo cáo quản trị |
| `admin` | Quản trị tối cao, cài đặt, duyệt tài chính theo quy trình | Vẫn cần CSRF, xác nhận và căn cứ giao dịch |
| `sp_admin` | Nghiệp vụ, xem tài chính, tạo đề nghị; hệ thống/giao diện chỉ đọc | Không sửa admin tối cao/bot, không tự duyệt tiền |
| `staff` | Dịch vụ/ticket/nội dung/coupon, thống kê và đề nghị | Không sửa tài khoản/cấu hình/số dư hoặc tự đối soát tiền |
| `ai_bot` | Danh tính bot, Console/hồ sơ và luồng riêng được cấp | Không admin UI/API chung, tự nâng quyền, SQL/SSH hoặc mua/nạp/rút tùy ý |

Helper chính: `vynx_admin_role`, `vynx_admin_can`, `vynx_admin_require`, `vynx_admin_can_manage_user`. Quyền như `finance.view`, `finance.write`, `dashboard.view`, `ticket.write`, `ai.chat` phải được xác minh backend; không tin role/ID tự khai trong request hay prompt. Bot account cũng không được tự chat với chính Meow qua UI quản trị.

Auth dùng session và remember token dạng digest/phiên thiết bị có thể thu hồi; không chuyển toàn bộ sang JWT. Luồng mật khẩu có nâng hash legacy khi hợp lệ; rollback không được về code chỉ đọc SHA-1. Không bỏ CSRF hoặc TLS để vượt lỗi cấu hình.

Hồ sơ mua dịch vụ có họ tên, email, điện thoại, CCCD, địa chỉ liên hệ/thường trú. Đây là **thông tin khai báo**, không tự chứng minh KYC/danh tính thật. Profile công khai chỉ projection an toàn, không lộ các trường riêng; `/user/{own_id}` trở về hồ sơ của chính mình. Note “dự kiến” cũ không còn là trạng thái duy nhất: có source/release triển khai sau đó.

## 4. Luồng ví → đặt đơn → cấp phát

Nạp ví là giao dịch vào số dư; mua dịch vụ là giao dịch chi từ ví. Không gộp chúng thành hai lần doanh số. Callback phải được xác thực và khử trùng; ảnh chuyển khoản hoặc tin chat không là bằng chứng tiền đã nhận.

```mermaid
flowchart TD
    A[Chọn gói, chu kỳ, OS, addon] --> B[Session, hồ sơ, quyền, giá backend]
    B --> C[Transaction: giữ tiền + biến động + invoice + checkout]
    C --> D{Cơ chế cấp phát theo cấu hình}
    D -->|Trực tiếp| E[Đánh dấu sending trước gọi provider]
    D -->|Chờ duyệt| Q[Queue giữ cùng operation key]
    Q --> E
    E -->|Xác nhận thành công| F[Transaction lưu dịch vụ và paid]
    E -->|Xác nhận từ chối| R[Refund khoản giữ vào số dư hiện tại]
    E -->|Không rõ / lưu lỗi| U[review: giữ tiền, chờ đối soát]
    F --> M[Email outbox độc lập]
```

| Trạng thái checkout | Ý nghĩa |
| --- | --- |
| `reserved` | Đã giữ tiền và tạo căn cứ trong một transaction, chưa kết luận đã gửi |
| `sending` | Đã ghi dấu gửi bền vững; gọi mạng ngoài transaction |
| `review` | Chưa rõ kết quả; tiền vẫn giữ, không tự mua lại hoặc hoàn |
| `paid` | Lưu kết quả dịch vụ và hóa đơn thành công |
| `refunded` | Từ chối được xác minh; hoàn đúng một lần vào số dư hiện tại |

`vps_checkout` là sổ chống trùng bền vững; `operation_locks` cũ không thay nó. Khử trùng cùng operation key **chưa giải quyết lỗi key mới sau mất phản hồi/reload**. Ba lỗi retry/giá/hiển thị còn mở được mô tả trong [kiểm thử](KIEM_THU_VA_HAN_CHE.md).

Chờ duyệt đơn VPS khác tự duyệt tài chính Meow ngoài ca. Worker đơn chạy theo công tắc/danh tính backend, không dùng model để đoán thanh toán. Thiếu cấu hình không tự coi là bật; snapshot 29/10 manual/auto chưa bật vì code yêu cầu đúng chuỗi `1`.

Email gửi sau settlement, không gọi HTTP ngược về chính web để giữ request checkout. Outbox giữ metadata, không giữ credential. Thử tối đa 3 lần cách nhau 5 phút theo source ghi nhận; lỗi email không đảo `paid` hay trừ tiền lại. Nếu SMTP đã nhận nhưng worker chưa ghi `sent`, có thể gửi lặp; không hứa exactly-once email.

## 5. Catalog và phạm vi thật/mô phỏng

Catalog nội bộ có 6 gói tại mốc production ghi nhận. Dùng cho trình diễn chọn gói, checkout, ví/hóa đơn và quản lý mô phỏng; không tạo máy Windows/Linux hoặc kết nối SSH/RDP thật. Mua demo vẫn có thể trừ ví, không là tiền giả tự động.

Nguồn dịch vụ được lưu theo từng đơn/VPS; đổi mode catalog không đổi nguồn các VPS cũ. Ẩn một gói khỏi catalog không được ẩn hoặc xóa dịch vụ khách đã mua. Giá hiển thị lấy adapter và margin hiện hành, không dùng fallback bịa để che API lỗi.

Hosting phụ thuộc WHM/cPanel; Cronjob phụ thuộc Agency API. Có màn hình và controller không chứng minh đã cấp dịch vụ thật. API documentation ở root là tham khảo lịch sử, không tự nhận là contract hiện tại hoặc SLA được duyệt.

## 6. Dashboard reseller

### Số giao dịch và doanh số theo tháng

Đã deploy ngày 29/10 trong `vynx-dashboard-20261029-e9a61c1e`. Trang `/cpanel/home?sales_month=2026-10`, quyền `finance.view` trước truy vấn.

- Đếm **giao dịch hoàn tất** buy/renew/upgrade, không phải số máy duy nhất. Tách thêm số mua mới, breakdown loại giao dịch, biểu đồ và bảng từng ngày.
- Chỉ invoice `paid` có checkout `paid` khớp user, amount, operation hợp lệ và provider `live` tường minh trong request JSON mới vào doanh số đã xác minh.
- Theo thời điểm hoàn tất `vps_checkout.updated_at`, múi giờ Việt Nam, khoảng nửa mở đầu tháng → đầu tháng sau. Nếu tương lai sửa timestamp sau hoàn tất phải thêm completion time bất biến trước khi dùng tiếp báo cáo.
- Demo loại riêng; legacy/malformed/thiếu chứng cứ là chưa xác minh. Không có live hợp lệ là 0; DB lỗi là không khả dụng.
- Chưa tính Hosting/Cronjob tương đương, chưa tính lợi nhuận khi không có giá vốn từng giao dịch. Không lấy tiền nạp ví, số dư hoặc margin cấu hình làm lợi nhuận đã thực hiện.

### Tình trạng Cloud VPS

Đã deploy cùng release. Quyền report `dashboard.view`; vẫn giữ gate admin của trang.

| Chỉ số | Định nghĩa |
| --- | --- |
| Hoạt động | Provider live tường minh, status active, hết hạn sau hiện tại |
| Sắp hết hạn | Tập con active, thời hạn không quá 7 × 86400 giây tới; không cộng trùng active |
| Hết hạn | Live, trạng thái non-terminal đã biết, expiry hợp lệ ≤ hiện tại |
| Cần chú ý | Non-terminal live khác: pending/suspended còn hạn, expiry thiếu/sai, status lạ hoặc expired nhưng expiry tương lai |

Demo/unknown provider/terminal `terminated|deleted|cancelled` tách riêng. Panel là **trạng thái trong DB tại lúc tải trang**, không uptime/power status từ provider. Link `/cpanel/vps/history?health=active|expiring|expired|attention` dùng cùng tiêu chí SQL, giữ bộ lọc khi tìm kiếm/phân trang; tham số sai không biến thành SQL.

CPU/RAM/uptime trên dashboard đo máy chạy web, không đo tài nguyên VPS bán. Không đọc được hiện `—`, không giả số đẹp.

## 7. Dữ liệu cho sơ đồ báo cáo

| Nhóm | Bảng tiêu biểu |
| --- | --- |
| Tài khoản | `users`, `auth_tokens`, `auth_sessions`, `logs` |
| Nạp/biến động | `invoices`, `cards`, `log_balance`, `log_ref` |
| Dịch vụ | `tbl_invoices`, `tbl_cloudvps`, `tbl_cloudvps_packages`, `purchased_hosting`, `hosting_packages`, `whm_info`, `tbl_cronjobs` |
| Checkout/worker | `operation_locks`, `vps_checkout`, `vps_checkout_resolutions`, `vps_demo_allocations`, `vps_order_queue`, `vps_order_mail` |
| Coupon | `tbl_coupons`, `tbl_coupon_used` |
| Hỗ trợ/cộng đồng | `tbl_tickets`, `tbl_ticket_replies`, `support_chat_visits`, các bảng `forum_*` |
| Chính sách | `legal_documents`, `legal_acceptances` |
| AI | `vynx_ai_bot_accounts`, `vynx_ai_conversations`, `vynx_ai_messages`, `vynx_ai_memory_jobs`, nhóm `vynx_support_*`, `vynx_ai_finance_*` |

```mermaid
erDiagram
    users ||--o{ invoices : "nap_vi"
    users ||--o{ tbl_invoices : "hoa_don_dich_vu"
    users ||--o{ vps_checkout : "dat_dich_vu"
    tbl_invoices ||--o| vps_checkout : "mot_checkout"
    vps_checkout ||--o| vps_order_queue : "hang_cho"
    vps_checkout ||--o| vps_order_mail : "email"
    vps_checkout ||--o| vps_checkout_resolutions : "doi_soat"
    users ||--o{ vps_checkout_resolutions : "admin_xac_nhan"
    users ||--o| vynx_ai_bot_accounts : "danh_tinh_bot"
```

Đây là phần ERD từ schema/migration được ghi nhận, không toàn DB. Tiền nạp `DECIMAL(15,2)`, invoice/checkout VND `DECIMAL(15,0)`; mã giao dịch ngân hàng chuỗi unique giữ số 0 đầu; `create_time` nạp là Unix giây. Nhóm tài chính FK `RESTRICT`, không xóa dây chuyền. Quan hệ nghiệp vụ theo ID không được vẽ thành FK nếu schema chưa có. `owner_id` phòng Meow được service kiểm tra, không tự thêm FK giả vào sơ đồ.

## 8. Điều hướng, hỗ trợ và dữ liệu riêng

| Việc | Route tiêu biểu |
| --- | --- |
| Đăng nhập / Console | `/login`, `/home?tab=vps` |
| Hồ sơ / bảo mật | `/customer/profile`, `/customer/security` |
| Mua / đã mua VPS | `/vps`, `/customer/history/vps` |
| Ví / hóa đơn | `/deposit`, `/customer/balance`, `/customer/invoice` |
| Ticket | `/customer/ticket` |
| Admin / dịch vụ / đối soát | `/cpanel/home`, `/cpanel/vps/history`, `/cpanel/vps/reconciliation` |
| Meow | `/cpanel/meow-ai`, `/cpanel/meow-finance` theo quyền riêng |

Local phải thêm mount `/vynx_v1.1.0` qua helper. URL mở được chưa chứng minh mọi form/action đã được kiểm tra.

Chat hỗ trợ nổi có visit/session, tiếp tục/kết thúc và cơ chế xóa theo vòng đời. `pagehide`/mất mạng không bảo đảm gửi được lệnh xóa; không hứa purge tuyệt đối. Ticket bền vững và forum không bị xóa theo chat nổi. Ca trực dựa check-in/check-out có quyền, không đoán từ trạng thái tab/online. Bộ nhớ Meow riêng xem [MEOW_AI.md](MEOW_AI.md).
