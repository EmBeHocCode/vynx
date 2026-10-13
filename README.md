# VynxCloud

<p align="center">
  <img src="upload/theme/vynx-logo.png" alt="VynxCloud" width="128">
</p>

**Website quản lý Cloud VPS, Hosting và Cronjob, tích hợp ví thanh toán, hỗ trợ khách hàng và Meow-AI.**

VynxCloud là dự án đồ án với ba khu vực: **Landing** giới thiệu dịch vụ, **Console** cho người dùng và **Admin Dashboard** cho quản trị viên. Quy trình đặt mua, thanh toán bằng ví, mã giảm giá, hóa đơn và lịch sử dịch vụ hoạt động trong website. Catalog VPS nội bộ phục vụ trình diễn nghiệp vụ; **chưa cấp máy Windows, SSH hoặc RDP thật**.

| Thông tin | Giá trị |
| --- | --- |
| Website | [vynxcloud.me](https://vynxcloud.me) |
| Repository | [EmBeHocCode/vynx](https://github.com/EmBeHocCode/vynx) |
| Phiên bản trong source | `1.1.0` |
| Ngày đối chiếu tài liệu | **14/10/2026**, giờ Việt Nam |
| Runtime đã triển khai gần nhất theo log | Vynx `a13aa01b`: tùy chỉnh giao diện chat và gửi tin tức thì; kế thừa phòng riêng/RBAC `a6db8b9b`. Meow giữ `f7dfc954`, không đổi service/persona trong patch giao diện |
| Môi trường vận hành | Windows trên Azure, Caddy HTTPS → PHP 8.2 → MariaDB |
| Môi trường local | XAMPP, Apache, PHP, MariaDB |

> README đối chiếu source và [nhật ký tiến độ](notes/PROGRESS_LOG.md), không cam kết mọi tích hợp đã được bật. Database production có dữ liệu hoạt động: **không nhập schema, reset hoặc khôi phục dump local đè lên database đó**.

## Mục Lục

| Phần | Nội dung | Phần | Nội dung |
| --- | --- | --- | --- |
| 1 | [Tổng quan và công nghệ](#tong-quan) | 8 | [Database và ERD](#database) |
| 2 | [Bảng tính năng](#tinh-nang) | 9 | [Route và API](#route-api) |
| 3 | [Vai trò và phân quyền](#phan-quyen) | 10 | [Cấu trúc source](#source) |
| 4 | [Kiến trúc hệ thống](#kien-truc) | 11 | [Cài đặt local](#local) |
| 5 | [Thanh toán và cấp phát VPS](#thanh-toan-vps) | 12 | [Cấu hình tích hợp](#tich-hop) |
| 6 | [Hỗ trợ khách và Meow-AI](#ho-tro-ai) | 13 | [Triển khai và vận hành](#van-hanh) |
| 7 | [Bảo mật và dữ liệu cá nhân](#bao-mat) | 14 | [Kiểm thử, giới hạn và tài liệu](#kiem-thu) |
| 15 | [Lịch sử thực hiện và commit](#lich-su) | | |

<a id="tong-quan"></a>
## 1. Tổng Quan Và Công Nghệ

### Mục tiêu

| Đối tượng | Hành trình chính |
| --- | --- |
| Khách chưa đăng nhập | Xem Landing/chính sách, chat hỗ trợ, đăng ký hoặc đăng nhập |
| Người dùng | Hoàn thiện hồ sơ → nạp ví → chọn dịch vụ/cấu hình → áp mã → thanh toán → quản lý dịch vụ |
| Quản trị viên | Quản lý user, catalog, hóa đơn, đơn chờ/đối soát, hỗ trợ, nội dung và cấu hình |
| Meow-AI | Dùng Console/hồ sơ chung và màn hình nghiệp vụ được phép, không có toàn quyền admin |

### Công nghệ

| Lớp | Công nghệ đang dùng |
| --- | --- |
| Backend | PHP thuần, page/controller/service; không dùng Laravel hoặc framework MVC hoàn chỉnh |
| Database | MariaDB/MySQL qua **MySQLi**, helper truy vấn có tham số và transaction InnoDB |
| Frontend | HTML, CSS, JavaScript, jQuery, Bootstrap, Remix Icon, Public Sans |
| Nội dung admin | CKEditor, cấu hình database và phản hồi nổi |
| PHP dependencies | PHPMailer, Google API Client, Google2FA QRCode, Bacon QR Code, Pusher PHP SDK; xem [composer.json](composer.json) |
| Web local | Apache `mod_rewrite`, route trong [.htaccess](.htaccess) |
| Web Windows | Caddy reverse proxy tới PHP built-in server với [router riêng](scripts/windows-php-router.php) |
| AI | Meow-AI chạy riêng, PHP gọi HTTPS server-to-server; không chạy model trên VPS web |
| Background | CLI + Task Scheduler/cron, worker đơn/email tách khỏi request checkout |
| Kiểm thử | PHP unit/integration/HTTP, Node.js test, Playwright và database/fixture riêng |

**Không chuyển toàn bộ đăng nhập sang JWT.** Website dùng session, cookie ghi nhớ được bảo vệ và phiên thiết bị có thể thu hồi.

<a id="tinh-nang"></a>
## 2. Bảng Tính Năng

### Website và Console

| Nhóm | Chức năng hiện có | Điều kiện hoặc giới hạn |
| --- | --- | --- |
| Landing | Trang V2, hình công nghệ, gói dịch vụ, FAQ, CTA, ngày/giờ Việt Nam, liên kết địa điểm, chat hỗ trợ | Bản đồ hạ tầng preview độc lập chưa thuộc release đã chốt |
| Giao diện | Sáng/tối, layout theo khu vực, điều hướng Console, phân trang chung, toast và âm thanh phản hồi | Trình duyệt có thể cần tương tác trước khi phát âm thanh |
| Auth | Mật khẩu, Google OAuth, CAPTCHA tùy chọn, 2FA, quên/đổi mật khẩu, logout | Google/CAPTCHA/SMTP cần cấu hình đúng môi trường |
| Phiên | Đổi session ID, cookie bảo vệ, remember token dạng digest, danh sách/thu hồi phiên thiết bị | Phiên cũ không được âm thầm nâng thành phiên mới sau rollout bảo mật |
| Hồ sơ riêng | Họ tên một ô, email, điện thoại, CCCD, địa chỉ liên hệ/thường trú, avatar crop, khung ảnh, mật khẩu | Hiện yêu cầu cả hai địa chỉ trước checkout; chưa có ngày sinh trong đợt này |
| Hồ sơ xem lẫn nhau | `/user/{id}`, `/profile/{id}`, công khai/riêng tư, tên/ảnh/khung và thông tin cộng đồng an toàn | Người xem cần đăng nhập; xem chính mình chuyển về `/customer/profile` |
| Ví ngân hàng | QR có tiền/nội dung, chờ tải ảnh, đếm ngược 15 phút, polling, popup thành công, lịch sử | Hết thời gian hiển thị QR không tự hủy khoản chuyển đã gửi |
| Nạp thẻ cào | Giữ trang/lịch sử, thông báo **Nạp thẻ cào - Tạm đóng** | **Tạm ngưng nhận yêu cầu nạp mới**; callback giao dịch cũ là luồng riêng |
| VPS | Catalog nội bộ 6 gói, chu kỳ/OS/addon, coupon, mua/gia hạn/nâng cấp/điều khiển, lịch sử/dashboard | Nội bộ chỉ mô phỏng cấp phát; live cần provider riêng |
| Hosting | Gói/server WHM, mua, lịch sử, điều khiển/gia hạn và job vòng đời | Cần WHM/cPanel; release cuối chưa chứng nhận cấp hosting thật |
| Cronjob | Danh mục, mua, bật/tắt, gia hạn, lịch sử/dashboard và log | Cần Agency API; khác scheduler đơn VPS |
| Hóa đơn/lịch sử | Hóa đơn dịch vụ, nạp ngân hàng/thẻ, biến động ví và nhật ký | Theo quyền tài khoản; nạp ví khác thanh toán đơn |
| Ticket Console | Tạo ticket, phản hồi, trạng thái và thông báo | Không xóa khi rời trang như chat nổi |
| Chat nổi | Khách/tài khoản, tiếp tục/kết thúc, xóa khi rời trang, nhân viên/AI ngoài ca | Tách forum; không bảo đảm gửi được lệnh xóa khi mất mạng/tắt cưỡng bức |
| Diễn đàn | Chuyên mục, bài, bình luận/reply, reaction, lượt xem, chat, online và notification | Không bị xóa bởi thao tác kết thúc chat hỗ trợ |
| Affiliate | Giới thiệu, lịch sử/hoa hồng, chuyển về ví theo luồng hiện có | Không phải chuyển khoản ra ngân hàng |
| Chính sách | Phiên bản tài liệu, xác nhận và audit nội dung đã chấp thuận | Không ghi đè phiên bản đã được đồng ý |

### Admin Dashboard

| Nhóm | Chức năng | Điểm cần phân biệt |
| --- | --- | --- |
| Tổng quan | Thống kê nghiệp vụ, CPU/RAM, nhân/luồng logic, tiến trình, uptime | Đo máy chạy web, không đo VPS bán; không đọc được thì hiện `—` |
| Tiền khách nạp | Tổng nạp ngân hàng và thẻ thành công; tổng nạp hôm nay | Dữ liệu database, định dạng đúng một lần; thẻ dùng tiền thực nhận sau phí/ngày xác nhận. Không phải doanh thu bán hàng hay số dư còn lại; cập nhật khi tải trang |
| Thành viên | Danh sách/tìm/lọc, sửa hồ sơ, khóa, đổi mật khẩu | Bot không được nâng quyền/token qua form thành viên thông thường |
| Ngân hàng/thẻ | Cấu hình, lịch sử, bộ lọc ngày/user, phân trang | Thẻ vẫn tạm đóng dù có trang cấu hình |
| VPS | Gói/addon/giá, bật/tắt provider, duyệt tay/bot, đơn chờ, dịch vụ, đối soát | Tắt/bật provider không biến nội bộ thành máy thật |
| Hosting/Cronjob | Nguồn/gói/lịch sử và thao tác theo module | Tài nguyên thật phụ thuộc API ngoài |
| Khuyến mãi | Coupon, giới hạn sử dụng và khuyến mãi nạp | Backend tính giá và giữ lượt coupon cùng transaction checkout |
| Nội dung | Thông báo, theme, SEO/liên hệ, chính sách; Bài viết quản lý bài forum | Dữ liệu admin lưu là nguồn hiển thị, không viết bản thông báo riêng trong source |
| Cài đặt | Nhóm cấu hình có CSRF/validation, giữ tab/đầu vào lỗi, phản hồi sau redirect | Điền một trường không tự hoàn tất tích hợp còn thiếu credential |
| Hỗ trợ | Ticket/chat, Check-in/Check-out toàn shop, hội thoại Meow riêng | Đóng tab/logout không tự kết thúc ca |
| Tài chính Meow | Policy, proof, đề nghị, duyệt/từ chối và audit riêng | Tự duyệt production **tắt**, chưa proof key/worker tài chính |
| Database | Xuất SQL đầy đủ qua luồng admin, cấu hình liên kết công cụ DB | Không iframe phpMyAdmin hoặc cấp quyền SQL cho bot/khách |

### Trạng thái đã ghi nhận

Mốc kiểm chứng: **00:11 ngày 14/10/2026**, không phải dữ liệu giám sát trực tiếp mỗi khi đọc README.

Cập nhật **04:50 ngày 14/10/2026**: đã triển khai đồng bộ Vynx `a6db8b9b` và Meow `f7dfc954`. Cài 54 file runtime Vynx, thêm đúng bảng hàng đợi `vynx_ai_memory_jobs`; toàn bộ dữ liệu 51 bảng cũ, 5 tài khoản và cấu hình riêng giữ nguyên tại bước đối chiếu trước mở web. Bộ nhớ riêng đã có proxy HTTPS giới hạn và worker mỗi phút. Các công tắc hỗ trợ/tài chính/provider giữ nguyên, không tự bật quyền tiền. Xem [xác nhận triển khai](notes/MEOW_RELEASE_20261014.md).

| Thành phần | Trạng thái |
| --- | --- |
| Source hoàn tất | Đã commit/push/deploy; 1.208 file runtime được đối chiếu, không khác nội dung ngoài khác biệt xuống dòng được chấp nhận |
| Catalog nội bộ | 6 gói trong DB; không tạo tài nguyên cloud tính phí |
| Worker đơn/email | `VynxVpsOrderWorker` mỗi phút, thử lịch đạt `LastTaskResult=0` |
| Meow admin | Đã bật; bridge HTTPS/capability có xác thực đã kiểm tra |
| AI khách ngoài ca | Code đã deploy, `meow_support_ai_enabled` còn **tắt** |
| Tài chính tự duyệt AI | **Tắt**, chưa proof key riêng, chưa cài worker tài chính |
| Provider/duyệt đơn | Giữ công tắc đang có; không tự bật thêm lúc deploy |
| Windows lab/RDP | Template và test offline; chưa tạo VM/cấp remote |

<a id="phan-quyen"></a>
## 3. Vai Trò Và Phân Quyền

| Chủ thể | Được dùng | Không được suy ra |
| --- | --- | --- |
| Guest | Trang công khai/auth, chat nổi bằng mã visit/guest | Không đọc hồ sơ, ví, đơn, ticket hoặc dashboard người khác |
| User | Console, hồ sơ, dịch vụ/lịch sử của mình, cộng đồng theo quyền | ID từ browser không thay kiểm tra ownership |
| Admin tối cao (`admin`) | Quản trị, cấu hình, đối soát, duyệt tiền và ca trực | Không cấp mặc định quyền admin cho bot |
| SP-Admin (`sp_admin`) | Quản trị nghiệp vụ, tài khoản thường, xem hệ thống, đề nghị tiền và ca trực | Không sửa Admin tối cao/bot; Giao diện/Cài đặt chỉ đọc; không tự duyệt tiền |
| Staff (`staff`) | Dịch vụ, ticket, bài viết, giảm giá, xem thống kê/tài chính và gửi đề nghị tiền | Không sửa tài khoản, cấu hình hệ thống, số dư hoặc tự duyệt đề nghị |
| `ai_bot` | Landing qua logo, Console/hồ sơ chung, màn hình tài chính theo policy | Không tự chat với Meow, mua/nạp/rút, sửa user, cấu hình provider, xuất SQL hoặc chạy SQL/SSH |
| Worker CLI | Nghiệp vụ nền có identity/setting backend xác minh | Không phải LLM tự cấp quyền/thực thi lệnh bất kỳ |

`meow-ai` được ánh xạ trong `vynx_ai_bot_accounts`, có mật khẩu riêng sinh an toàn ngoài Git/webroot. Role, khóa tài khoản, route allowlist, CSRF và owner được kiểm tra ở backend, **không chỉ ẩn nút**.

RBAC mới và phòng riêng/bộ nhớ hội thoại đã **commit/push và deploy đồng bộ ngày 14/10**. Quyền tập trung ở `backend/services/admin_permissions.php`; không tự đổi role tài khoản hiện có. Check-in/Check-out kiểm tra quyền `ticket.write` và tính cả Admin tối cao/SP-Admin/Staff chưa bị khóa. `staff/manager` trong contract Meow vẫn là ngữ cảnh tích hợp, không phải role browser tự cấp. Xem [bàn giao quyền](notes/RBAC_HANDOFF.md).

<a id="kien-truc"></a>
## 4. Kiến Trúc Hệ Thống

### Sơ đồ thành phần

```mermaid
flowchart TB
    subgraph Browser[Trình duyệt]
        Landing[Landing]
        Console[Console người dùng và bot]
        Admin[Admin Dashboard]
    end
    subgraph Web[Vynx PHP]
        Router[Apache rewrite hoặc router PHP]
        Bootstrap[Bootstrap URL, session, database, service]
        Pages[Page và layout HTML]
        Controllers[Controller request, quyền, validation]
        Services[Service nghiệp vụ]
    end
    DB[(MariaDB / InnoDB)]
    Files[Avatar và asset]
    Worker[Worker CLI đơn và email]
    Meow[Meow-AI riêng qua HTTPS]
    Provider[Provider VPS / WHM / Agency]
    External[SePay / Google / SMTP]
    Landing --> Router
    Console --> Router
    Admin --> Router
    Router --> Bootstrap
    Bootstrap --> Pages
    Bootstrap --> Controllers
    Pages --> Services
    Controllers --> Services
    Services --> DB
    Services --> Files
    Services --> Meow
    Services --> Provider
    Services --> External
    Worker --> Services
```

Page legacy vẫn có chỗ truy vấn DB/chứa nghiệp vụ; đây là tổ chức module, **không khẳng định MVC thuần hoặc mọi query đã chuẩn hóa**. Service phần lớn là hàm PHP, không dựng class diagram với các lớp không tồn tại.

| Loại request | Đường đi |
| --- | --- |
| Landing | `index.php` → `frontend/pages/landing/index.php` → layout/service |
| Console/Admin | URL → rewrite/router → page → bootstrap → session/quyền → render |
| API | `/model/*` → controller → bootstrap → validation/service → JSON |
| Callback | `/api/sepay/webhook` → xác thực → settlement → transaction |
| Background | Scheduler → PHP CLI → service → DB/API/SMTP theo cấu hình |

Bootstrap tính base path và `vynx_url()` cho root domain/thư mục con local. Document root là **root repo**, không đổi thành `frontend/public/` tùy tiện.

<a id="thanh-toan-vps"></a>
## 5. Thanh Toán Và Cấp Phát VPS

### 5.1 Nạp ví ngân hàng

QR chứa tiền, nội dung định danh nạp và tên thụ hưởng từ cấu hình. App ngân hàng hỗ trợ VietQR có thể điền sẵn; cách hiển thị cuối cùng phụ thuộc ứng dụng ngân hàng.

```mermaid
sequenceDiagram
    actor Khach as Khách hàng
    participant UI as Trang nạp tiền
    participant Bank as Ngân hàng và SePay
    participant PHP as Backend Vynx
    participant DB as MariaDB
    Khach->>UI: Chọn tiền và hiển thị QR
    UI-->>Khach: QR có tiền/nội dung, countdown sau khi ảnh tải
    Khach->>Bank: Chuyển khoản theo QR
    Bank->>PHP: POST webhook có xác thực
    PHP->>PHP: Kiểm tra chữ ký, giao dịch, tài khoản và mã nạp
    PHP->>DB: Kiểm tra trans_id, khóa và settlement transaction
    alt Giao dịch mới hợp lệ
        PHP->>DB: Cộng ví, lưu invoice và biến động
        DB-->>PHP: Commit
        PHP->>DB: Tạo thông báo sau settlement
        PHP-->>Bank: Phản hồi kết quả
    else Gửi trùng hoặc không đủ điều kiện cộng tiền
        PHP-->>Bank: Phản hồi theo loại, không cộng lại
    end
    loop Khi trang còn theo dõi
        UI->>PHP: GET trạng thái nạp của user đăng nhập
        PHP->>DB: Đọc invoice đã commit
        PHP-->>UI: Trạng thái và số dư
    end
    UI-->>Khach: Thay QR bằng thành công và cập nhật lịch sử
```

**Nhận webhook không đồng nghĩa cộng tiền.** Chuyển khoản cá nhân thiếu mã nạp đúng không tự gán cho một khách. Gửi trùng `trans_id` không được cộng lần hai. HTTP 200 phải đọc cùng response và invoice thực tế.

HMAC kiểm tra `X-SePay-Timestamp`, `X-SePay-Signature`, raw body và khoảng lệch 300 giây. Chưa có secret HMAC thì nhánh API key chỉ hoạt động khi có khóa riêng; không có chế độ bỏ xác thực. Không replay webhook thật để thử UI.

### 5.2 Catalog nội bộ

| Gói | vCPU | RAM | Disk | Giá gốc/tháng |
| --- | ---: | ---: | ---: | ---: |
| VPS Basic | 1 | 1 GB | 20 GB | 30.000đ |
| VPS Standard | 2 | 2 GB | 40 GB | 60.000đ |
| VPS Plus | 4 | 4 GB | 80 GB | 120.000đ |
| VPS Pro | 4 | 8 GB | 120 GB | 200.000đ |
| VPS Business | 6 | 12 GB | 160 GB | 300.000đ |
| VPS Elite | 8 | 16 GB | 240 GB | 450.000đ |

Giá gốc catalog **không phải báo giá cố định**: admin đổi gói/giá, lợi nhuận và giá addon; chu kỳ/coupon thay tổng tiền. Backend đọc DB tính lại, không tin giá browser gửi.

Tên sản phẩm như gói thông thường; định danh kỹ thuật `demo`/`vps_demo_allocations` giữ để tách nguồn `live`. Nội bộ không có IP/tài khoản SSH/RDP sử dụng thật. Đặt hostname/password **không tạo tài khoản hệ điều hành**.

### 5.3 Đặt mua và cấp phát

```mermaid
flowchart TD
    Start([Chọn gói, chu kỳ, OS và addon]) --> Profile{Đăng nhập và hồ sơ đủ?}
    Profile -->|Không| Fix[Cập nhật hồ sơ hoặc đăng nhập]
    Fix --> Start
    Profile -->|Có| Quote[Backend kiểm tra quyền, CSRF, chính sách và giá/coupon]
    Quote --> Valid{Giá khớp và ví đủ?}
    Valid -->|Không| Stop([Không giữ tiền; trả lỗi])
    Valid -->|Có| Reserve[Transaction khóa user/coupon, giữ tiền, invoice unpaid và operation key]
    Reserve --> Manual{Chờ duyệt đã bật?}
    Manual -->|Có| Queue[Đơn pending; checkout review]
    Queue --> Approve[Admin duyệt hoặc worker bot nếu bật]
    Manual -->|Không| Dispatch[Đánh dấu gửi cấp phát]
    Approve --> Dispatch
    Dispatch --> Source{Nguồn của đơn}
    Source -->|Nội bộ| Internal[Cấp phát mô phỏng trong DB]
    Source -->|Live và kết nối đã bật| API[Gọi provider HTTPS]
    Internal --> Result{Kết quả được xác nhận?}
    API --> Result
    Result -->|Thành công| Paid[Transaction lưu dịch vụ và invoice paid]
    Result -->|Từ chối rõ ở luồng trực tiếp| Refund[Hoàn ví và lượt coupon đúng một lần]
    Result -->|Không rõ hoặc lỗi qua hàng chờ| Review[Review; chờ đối soát]
    Review --> Reconcile[Đối soát bằng receipt và xác nhận có quyền]
    Reconcile -->|Cấp phát đã xác minh| Paid
    Reconcile -->|Hoàn đã xác minh| Refund
    Paid --> Mail[Đưa email vào outbox]
    Mail --> Done([Dịch vụ trong lịch sử và dashboard])
    Refund --> End([Invoice cancelled; giữ lịch sử])
```

Đơn đã dispatch/kết quả chưa rõ **không tự gửi lại**, không đoán thất bại rồi hoàn. Đơn hàng chờ cần đối soát khi cấp phát lỗi/không rõ, không coi mọi lỗi API là đã hoàn tiền.

### 5.4 Trạng thái kỹ thuật

Đây là `vps_checkout.status`, **không phải trạng thái chạy/tắt của máy**.

```mermaid
stateDiagram-v2
    [*] --> reserved: Giữ tiền thành công
    reserved --> sending: Checkout trực tiếp gửi cấp phát
    reserved --> review: Hàng chờ hoặc cần kiểm tra
    reserved --> refunded: Hủy giữ tiền được xác minh trước gửi
    sending --> paid: Settlement thành công
    sending --> refunded: Từ chối rõ và hoàn xác nhận
    sending --> review: Kết quả chưa rõ
    review --> paid: Duyệt cấp phát hoặc đối soát thành công
    review --> refunded: Đối soát hoàn hợp lệ
    paid --> [*]
    refunded --> [*]
```

| Bảng | Trạng thái | Ý nghĩa |
| --- | --- | --- |
| `vps_checkout` | `reserved / sending / review / paid / refunded` | Giữ tiền và settlement |
| `vps_order_queue` | `pending / dispatching / review / completed / refunded` | Duyệt/cấp phát |
| `tbl_invoices` | `unpaid / paid / cancelled` | Chỉ paid sau cấp phát xác nhận |
| `vps_order_mail` | `pending / sent / failed` | Email độc lập thanh toán |

### 5.5 Công tắc và chống trùng

| Cài đặt/thao tác | Cách hoạt động |
| --- | --- |
| Kết nối provider | Tắt dùng nội bộ cho đơn mới; dịch vụ live cũ không đổi nguồn, request live bị chặn khi kết nối tắt |
| Chờ duyệt sau giữ tiền | Tắt: cấp ngay theo nguồn; bật: giữ tiền một lần, chờ xác nhận |
| Meow tự duyệt đơn 24/24 | Worker pending theo mapping/công tắc, không cần ca trực, không LLM đoán thanh toán |
| Coupon | Áp mã là báo giá, thanh toán mới giữ lượt cùng ví; payload/giá đổi phải kiểm tra lại |
| Gửi trùng | Operation key/payload hash trả đúng kết quả cũ, không trừ/tiêu mã thêm |
| Hoàn | Cộng ví nguyên tử, trả lượt coupon trong transaction, không ghi đè số dư đã đọc cũ |
| Email lỗi | Không đổi invoice paid, không thanh toán lại; retry giới hạn, không bảo đảm email đúng một lần tuyệt đối |

Chi tiết: [Catalog/coupon](notes/CATALOG_VPS_NOI_BO.md), [đơn/email](notes/VPS_DUYET_DON_VA_EMAIL.md), [rollout checkout](notes/VPS_CHECKOUT_ROLLOUT.md).

<a id="ho-tro-ai"></a>
## 6. Hỗ Trợ Khách Và Meow-AI

### 6.1 Ba loại lịch sử

| Loại | Lưu trữ | Chính sách |
| --- | --- | --- |
| Chat nổi | Ticket `channel = landing_chat`, reply, `support_chat_visits` | Xóa khi chọn Không hoặc rời trang |
| Ticket Console/forum | Ticket `console` và bảng `forum_*` | Giữ theo module; không liên quan xóa chat nổi |
| Chat admin với Meow | `vynx_ai_conversations`, `vynx_ai_messages` theo chủ phòng | Tạo/đổi tên/lưu trữ/khôi phục/xóa; không đọc phòng người khác, kể cả Admin tối cao; bản mới local |

### 6.2 Kết thúc chat

```mermaid
flowchart TD
    Open[Chat nổi đang mở] --> Close[Khách đóng khung hoặc admin kết thúc]
    Close --> Ask{Anh/chị cần hỗ trợ gì thêm không ạ?}
    Ask -->|Tiếp tục| Keep[Giữ tin; mở lại nếu đã đóng]
    Keep --> Open
    Ask -->|Không| Delete[Transaction xóa đúng ticket chat, reply và thông báo]
    Open --> Leave[F5, đổi URL hoặc đóng tab]
    Ask --> Leave
    Leave --> Beacon[pagehide gửi beacon; fallback fetch keepalive]
    Beacon --> Arrived{Lệnh tới server?}
    Arrived -->|Có| Delete
    Arrived -->|Không| Remain[Không bảo đảm đã xóa; không lịch xóa 24 giờ]
    Delete --> End[Visit cũ kết thúc; từ chối tin gửi muộn]
    End --> New[Chat tiếp bằng visit mới; không gộp chat cũ]
```

Chuyển tab khác không xóa. Đi tới đăng ký/đăng nhập là rời trang, nên chat sau đăng nhập là **cuộc mới**, không ghép theo email tự nhập. Admin nhận trạng thái xóa qua polling. Xóa dữ liệu đang dùng không xóa được ảnh chụp/backup cũ.

### 6.3 Nhân viên và AI theo ca

```mermaid
sequenceDiagram
    actor Khach as Khách
    participant PHP as Backend hỗ trợ Vynx
    participant DB as Ticket và ca trực
    participant Meow as Meow-AI HTTPS
    Khach->>PHP: Gửi tin, CSRF và visit hợp lệ
    PHP->>DB: Lưu tin khách và thông báo
    PHP->>DB: Kiểm tra ca, công tắc và mapping bot
    alt Có admin check-in hoặc AI chưa bật
        PHP-->>Khach: Giữ hỗ trợ nhân viên
    else Không người trực và AI được bật
        PHP->>Meow: Capability và context đúng cuộc chat
        Meow-->>PHP: Câu trả lời hoặc lỗi
        PHP->>DB: Kiểm tra lại ca, tin mới, ticket và visit
        alt Vẫn hợp lệ và bot trả lời thành công
            PHP->>DB: Lưu reply dưới user_id thật của meow-ai
            PHP-->>Khach: Tên/ảnh/khung từ hồ sơ bot Vynx
        else Chat xóa, ca đổi hoặc bot lỗi
            PHP-->>Khach: Không chèn trả lời cũ hoặc dựng lại chat
        end
    end
```

Check-in/Check-out nằm tại **Dashboard home `/cpanel/home`**, là **ca toàn shop**, không phải online của tab. Còn một người có quyền hỗ trợ trực thì chưa giao tin mới cho AI. Logout không tự check-out; người vận hành cần kết thúc ca. Chat hỗ trợ hiển thị “Đội ngũ Vynx hỗ trợ” khi có người trực, “Meow-AI hỗ trợ” ngoài ca khi AI đã bật và danh tính bot hợp lệ. Chuyển ca không tự bật AI.

### 6.4 Phạm vi AI thực tế

| Khả năng | Hiện trạng |
| --- | --- |
| Chat dashboard | Capability/HTTPS, phòng riêng theo tài khoản, tên/ảnh/khung/link hồ sơ hai phía, CRUD hội thoại, giới hạn lượt/timeout, render text an toàn |
| Bộ nhớ hội thoại riêng | Snapshot khi lưu trữ, owner/ID/revision/allowlist, hàng đợi sync/thu hồi; SQLite ngoài source/webroot Meow; mới local |
| Bot identity | `ai_bot`, Console/hồ sơ chung; hỗ trợ lấy tên/ảnh/khung từ Vynx, không profile Meow server riêng |
| Ngoài ca | Widget cũ, context theo chat, không tài chính admin; production còn tắt |
| Nguồn tiền | Lớp tài chính nội bộ riêng với proof/preview/hạn mức/audit; không chuyển ngân hàng hoặc SQL cho model |
| Bộ nhớ toàn shop | **Chưa có knowledge base đồng bộ đầy đủ catalog, đơn, user và tài liệu Vynx** |
| Dữ liệu động | Không khẳng định bot biết số dư/đơn mới nhất từ chat; snapshot tài chính là phạm vi riêng đã lọc, có thời điểm |
| Phong cách | Giữ persona hiện có; không tùy tiện thay system prompt cốt lõi |

### 6.5 Tài chính AI

| Thao tác | Điều kiện |
| --- | --- |
| Cộng/trừ ví | Ủy quyền điều chỉnh server-side được ký, đúng người/đơn/tiền; không suy từ chat |
| Hoàn VPS | Receipt backend từ chối, đơn/invoice/trạng thái khớp; settlement hoàn vào ví, không ra ngân hàng |
| Xác nhận nạp | SePay đã settlement; kiểm duyệt, **không cộng lại tiền** |
| Tự duyệt ngoài ca | Policy bật, đúng bot, không ai trực, proof/preview hợp lệ và trong hạn mức |
| Hạn mức | **1.000.000đ/đơn, 5.000.000đ/ngày**, cộng dồn chống chia nhỏ |

`VYNX_AI_FINANCE_PROOF_KEY` độc lập khóa bridge. Model/HTTP không tạo proof. Audit/settlement lỗi rollback toàn transaction. Tự duyệt **đơn VPS** khác tự duyệt **tài chính ngoài ca**.

Xem [bridge/ca trực](notes/MEOW_AI_INTEGRATION.md), [xóa chat](notes/CHAT_HO_TRO_XOA_LICH_SU.md), [bot account](notes/MEOW_AI_ACCOUNT.md), [tài chính](notes/MEOW_AI_FINANCE.md).

### 6.6 Phòng riêng và bộ nhớ hội thoại

```mermaid
sequenceDiagram
    participant User as Admin hoặc Staff
    participant Vynx as Backend Vynx
    participant Queue as Hàng đợi metadata
    participant Meow as Meow-AI
    User->>Vynx: Lưu trữ hội thoại của mình
    Vynx->>Vynx: Kiểm tra phiên, quyền, CSRF, chủ phòng
    Vynx->>Queue: ID chủ/phòng, action, revision
    Vynx->>Meow: Snapshot đã lọc qua API key
    Meow-->>Vynx: Xác nhận hoặc giữ job chờ retry
    User->>Vynx: Chat trong phòng riêng
    Vynx->>Meow: Phòng hiện tại, history, allowlist archive đúng owner
    Meow-->>Vynx: Câu trả lời, giữ persona hiện có
    Vynx-->>User: Hiển thị trong phòng riêng
    User->>Vynx: Khôi phục hoặc xóa hội thoại
    Vynx->>Vynx: Loại snapshot khỏi allowlist ngay
    Vynx->>Queue: Job thu hồi; xóa vĩnh viễn có tombstone
```

Archive chỉ đọc; khôi phục trước khi chat tiếp. Xóa cần xác nhận, không khôi phục từ UI. Meow offline thì job retry còn chờ, không báo đã xóa vật lý remote. Bộ nhớ là truy xuất context, không huấn luyện lại model; không liên quan forum/chat hỗ trợ khách. Proxy/worker production đã triển khai, bridge đồng bộ/xóa snapshot giả đã kiểm tra; chưa test phản hồi model thật trong lượt này. Xem [cơ chế và triển khai](notes/MEOW_PHONG_RIENG.md).

Bổ sung **đã commit/push và deploy ngày 14/10**, Vynx `a13aa01b`: tùy chỉnh riêng chat bằng nút bảng màu, preset Theo hệ thống/Sáng/Tối/Linear, màu nhấn/nền/chữ và thanh chỉnh lề, khoảng cách tin, kích thước chữ/avatar/tên. Thiết lập lưu theo ID tài khoản trong `localStorage` của trình duyệt hiện tại, không đồng bộ sang thiết bị khác và không đổi giao diện toàn cpanel. Enter đưa tin lên chat và xóa ô nhập ngay, hiển thị đang gửi/chờ; lỗi trả lại bản nháp và đối chiếu lịch sử, không tự gửi lại. Cài 4 file runtime, không migration, mọi row/hash của 52 bảng cũ và cấu hình giữ nguyên trước mở web; service/persona Meow không đổi.

<a id="bao-mat"></a>
## 7. Bảo Mật Và Dữ Liệu Cá Nhân

| Cơ chế | Hành vi đã có |
| --- | --- |
| Mật khẩu | Argon2id nếu runtime hỗ trợ, bcrypt fallback; đăng nhập đúng SHA-1 cũ nâng hash, không reset hàng loạt |
| Phiên/cookie | Regenerate ID, HttpOnly/Secure theo HTTPS đáng tin/SameSite, thời hạn và thu hồi thiết bị |
| Ghi nhớ/reset | Digest, xoay/tiêu token; đổi/reset mật khẩu thu hồi auth liên quan |
| Google/2FA | OAuth state/redirect và email được kiểm tra; không bỏ khóa tài khoản/2FA khi login Google |
| Request/quyền | CSRF, ownership, role/mapping, validate từng CPU/RAM/disk backend |
| Tiền | Transaction, row lock, cộng/trừ nguyên tử, operation key, unique transaction, audit |
| API ngoài | TLS peer/host verification VPS/Agency; không tắt certificate để chữa kết nối |
| Upload/render | MIME/kích thước/path avatar; AI render text, không thực thi HTML AI |
| Hồ sơ người khác | Không email/phone/CCCD/địa chỉ/ví/đơn; có chế độ riêng tư |
| Chính sách | Version/hash/acceptance; giữ nội dung admin đã lưu khi xuất bản |

**CCCD 12 số và kiểm tra định dạng không phải xác minh danh tính thật.** Chưa OCR, đối chiếu giấy tờ, eKYC hoặc xác minh với hệ thống định danh. Không ghi “đã KYC” chỉ vì đủ hồ sơ.

Source còn legacy/chưa audit độc lập toàn hệ thống. Bộ nhớ riêng lọc dấu hiệu secret/CCCD; bộ lọc không nhận diện được mọi secret không nhãn, nên không gửi credential/giấy tờ vào chat. Snapshot đã xóa không được recall; purge remote có thể chờ retry. Tách tri thức công khai và dữ liệu riêng tư. Không commit config/env, dump hoặc media cá nhân.

<a id="database"></a>
## 8. Database Và ERD

### 8.1 Nhóm bảng

| Nhóm | Bảng chính | Trách nhiệm |
| --- | --- | --- |
| Cấu hình | `options`, `bank`, `promotions`, `tb_pusher` | Site và tích hợp |
| Tài khoản | `users`, `auth_tokens`, `auth_sessions`, `logs` | Hồ sơ, auth, phiên, nhật ký |
| Tiền | `invoices`, `cards`, `log_balance`, `log_ref` | Nạp, biến động ví, giới thiệu |
| Dịch vụ | `tbl_invoices`, `tbl_cloudvps_packages`, `tbl_cloudvps`, `hosting_packages`, `purchased_hosting`, `whm_info`, `tbl_cronjobs` | Catalog/invoice/tài nguyên |
| Checkout | `operation_locks`, `vps_checkout`, `vps_checkout_resolutions`, `vps_demo_allocations`, `vps_order_queue`, `vps_order_mail` | Chống trùng/giữ tiền/cấp phát/đối soát/email |
| Coupon | `tbl_coupons`, `tbl_coupon_used` | Mức giảm/giới hạn/lượt |
| Hỗ trợ | `tbl_tickets`, `tbl_ticket_replies`, `support_chat_visits` | Ticket/chat nổi/visit |
| Cộng đồng | `forum_categories`, `forum_posts`, `forum_comments`, `forum_reactions`, `forum_post_views`, `forum_conversations`, `forum_chat_messages`, `forum_notifications` | Forum/chat/notification; notification dùng chung |
| Chính sách | `legal_documents`, `legal_acceptances` | Phiên bản/chấp thuận |
| Meow | `vynx_ai_bot_accounts`, `vynx_ai_conversations`, `vynx_ai_messages`, nhóm `vynx_support_*` và `vynx_ai_finance_*` | Mapping/chat/ca/job/proof/policy/request/audit |

### 8.2 ERD tài chính và checkout

Sơ đồ là **phần quan hệ có FK trong schema/migration**, không phải toàn DB. Cột rút gọn; `PK/FK/UK` chỉ khóa thực tế.

```mermaid
erDiagram
    users ||--o{ invoices : "nạp ví"
    users ||--o{ tbl_invoices : "có hóa đơn"
    users ||--o{ vps_checkout : "đặt dịch vụ"
    tbl_invoices ||--o| vps_checkout : "tối đa một checkout"
    vps_checkout ||--o| vps_order_queue : "chờ cấp phát"
    vps_checkout ||--o| vps_order_mail : "gửi email"
    vps_checkout ||--o| vps_checkout_resolutions : "đối soát"
    users ||--o{ vps_checkout_resolutions : "admin xác nhận"
    users ||--o| vynx_ai_bot_accounts : "định danh bot"
    users {
        INT id PK
        TEXT username
        TEXT level
    }
    invoices {
        INT id PK
        INT user_id FK
        VARCHAR trans_id UK
        DECIMAL amount
        BIGINT create_time
    }
    tbl_invoices {
        INT id PK
        INT user_id FK
        DECIMAL amount
        ENUM status
    }
    vps_checkout {
        VARCHAR operation_key PK
        INT user_id FK
        INT invoice_id FK,UK
        DECIMAL amount
        ENUM status
    }
    vps_order_queue {
        VARCHAR operation_key PK,FK
        VARCHAR provider
        ENUM status
    }
    vps_order_mail {
        VARCHAR operation_key PK,FK
        ENUM status
        TINYINT attempts
    }
    vps_checkout_resolutions {
        BIGINT id PK
        VARCHAR operation_key FK,UK
        INT admin_id FK
    }
    vynx_ai_bot_accounts {
        VARCHAR bot_key PK
        INT user_id FK,UK
    }
```

| Ràng buộc | Hiện trạng |
| --- | --- |
| `invoices.user_id` | `INT` tương thích `users.id`, không TEXT |
| Tiền | Nạp `DECIMAL(15,2)`; invoice dịch vụ/checkout `DECIMAL(15,0)` theo hợp đồng VND hiện tại |
| Thời gian nạp | `create_time BIGINT UNSIGNED`, Unix giây; không lọc nhầm `create_date` |
| Mã ngân hàng | `trans_id VARCHAR(255)` unique, giữ chuỗi/số 0 đầu |
| FK tiền | `RESTRICT`, không xóa dây chuyền invoice/checkout khi xóa user |
| Dịch vụ | Có quan hệ nghiệp vụ theo ID; không vẽ FK chưa tồn tại như đã được DB đảm bảo |

### 8.3 ERD cộng đồng

```mermaid
erDiagram
    users ||--o{ forum_posts : "viết bài"
    forum_categories ||--o{ forum_posts : "phân loại"
    forum_posts ||--o{ forum_comments : "có bình luận"
    users ||--o{ forum_comments : "viết bình luận"
    forum_comments o|--o{ forum_comments : "trả lời"
    users ||--o{ forum_reactions : "tương tác"
    users ||--o{ forum_notifications : "nhận thông báo"
    users ||--o| forum_conversations : "cuộc chat user"
    forum_conversations ||--o{ forum_chat_messages : "có tin nhắn"
```

Chính sách và lịch sử Meow được tách để sơ đồ không quá rộng:

```mermaid
erDiagram
    users ||--o{ legal_acceptances : "chấp thuận"
    legal_documents ||--o{ legal_acceptances : "phiên bản đã đọc"
    vynx_ai_conversations ||--o{ vynx_ai_messages : "lịch sử Meow riêng"
```

Reaction/notification dùng `target_type/target_id` hoặc `related_type/related_id`, không FK tới một bảng duy nhất. `owner_id` AI được service kiểm tra, không ghi FK giả. Forum có FK CASCADE theo source; cam kết RESTRICT chỉ áp dụng nhóm tài chính đã nêu.

### 8.4 Schema và migration

`database/schema.sql` là schema nền không dữ liệu user/credential, **chưa thay mọi migration mới**. Database mới cần phần bổ sung; DB có dữ liệu chỉ chạy phần thiếu sau preflight/backup.

| Mốc | File/nhóm migration | Nội dung |
| --- | --- | --- |
| 02–13/09 | Avatar, forum, legal, operation locks, landing chat, views, identity | Module nền |
| 07/10 | `20261007_auth_security_sessions.sql` | Phiên/digest/reset |
| 07/10 | `20261007_financial_invoices_hardening.sql` | Kiểu dữ liệu/unique/FK/preflight |
| 07/10 | `20261007_vps_checkout.sql`, `20261007_vps_demo.sql`, `20261007_vps_reconciliation.sql` | Checkout/nội bộ/đối soát |
| 10/10 | `20261010_support_chat_visits.sql` | Visit và chống dựng lại chat |
| 13/10 | `20261013_meow_admin_chat.sql`, `20261013_meow_bot_account.sql`, `20261013_support_ai_duty.sql` | AI/mapping/ca |
| 13/10 | `20261013_ai_finance.sql` | Proof/policy/request/audit |
| 13/10 | `20261013_profile_gate_public_profile.sql` | Địa chỉ/quyền riêng tư |
| 13/10 | `20261013_vps_order_workflow.sql`, `20261013_vps_local_catalog.sql` | Queue/email/catalog/coupon index |
| 14/10 | `20261014_ai_private_memory_jobs.sql` | Outbox bộ nhớ chỉ metadata; additive, mới áp dụng local |

Không chạy hàng loạt chỉ theo tên ngày ở production. Một phần migration đã nằm trong schema nền; kiểm tra metadata/dependency: checkout trước đối soát/hàng chờ, mapping/ca trước tài chính. MariaDB DDL không rollback an toàn như DML.

<a id="route-api"></a>
## 9. Route Và API

URL tính từ root, local được thêm base path. Nguồn chính: [.htaccess](.htaccess), [router Windows](scripts/windows-php-router.php).

### Trang giao diện

| Khu vực | Route tiêu biểu |
| --- | --- |
| Landing/auth | `/`, `/login`, `/register`, `/login/google`, `/forgot-password`, `/reset-password/{token}`, `/verify/{token}` |
| Console/profile | `/home`, `/customer/profile`, `/customer/security`, `/user/{id}`, `/profile/{id}` |
| Ví/lịch sử | `/deposit`, `/card`, `/customer/deposit`, `/customer/card`, `/customer/balance`, `/customer/invoice` |
| VPS | `/vps`, `/customer/history/vps`, `/customer/history/vps/dashboard/{id}` |
| Hosting/Cronjob | `/hosting`, `/hosting/{id}`, `/cronjob`, route lịch sử/dashboard theo module |
| Hỗ trợ/forum | `/customer/ticket`, `/customer/ticket/view/{id}`, `/forum`, `/forum/post/{id}` |
| Admin | `/cpanel/home`, `/cpanel/users/list`, `/cpanel/settings`, `/cpanel/theme` |
| Admin VPS | `/cpanel/vps/config`, `/cpanel/vps/plan`, `/cpanel/vps/addon`, `/cpanel/vps/history`, `/cpanel/vps/reconciliation` |
| Nội dung/AI | `/cpanel/forum/posts`, `/cpanel/meow-ai`, `/cpanel/meow-finance` |
| Chính sách | `/policies`, `/policies/consent`, `/policies/{terms,privacy,payment-refund,service,support}` |

### Endpoint nghiệp vụ

| Method | Endpoint | Bảo vệ/nghiệp vụ |
| --- | --- | --- |
| POST | `/model/login`, `/model/register` | CSRF/validation/CAPTCHA nếu bật |
| POST | `/model/update/info`, `/model/update/avatar`, `/model/update/password` | Phiên/CSRF/ownership/upload |
| POST | `/api/sepay/webhook` | Xác thực callback/payload/chống trùng |
| GET | `/api/deposit/status` | Chỉ invoice của mình đã commit |
| POST | `/model/order/vps`, `/model/renew/vps`, `/model/upgrade/vps` | Hồ sơ/quyền theo luồng, giá backend, transaction/idempotency |
| POST | `/model/action/vps` | Ownership và nguồn provider |
| POST | `/model/support-chat` | CSRF/session/guest/visit theo action; kết thúc có quyền riêng theo visit |
| POST | `/model/forum/action` | Quyền và CSRF theo action |
| GET/POST | `/model/admin/meow-ai` | Admin/SP-Admin/Staff theo `ai.chat`; owner, CSRF cho POST; cấu hình chỉ Admin tối cao; `GET action=duty` phục vụ ca trực Dashboard |
| GET/POST | `/model/admin/meow-finance` | Policy/proof/identity, CSRF, no-store |
| GET | `/model/admin/server-metrics` | Admin/no-store; không hostname/IP/command line |
| POST | `/model/admin/vps/reconcile` | Admin/CSRF/receipt/xác nhận |
| POST | `/cpanel/database/export` | Admin/CSRF, không guest/bot |

Đây là bảng định hướng, không OpenAPI đầy đủ. [API_Documentation.md](API_Documentation.md) là tài liệu bổ sung cũ; khi khác nhau, controller hiện tại là nguồn kiểm tra payload/quyền.

<a id="source"></a>
## 10. Cấu Trúc Source

```text
vynx_v1.1.0/
|-- index.php                       # Entry Landing
|-- .htaccess                       # Route Apache
|-- config.example.php              # Mẫu, không secret thật
|-- composer.json / composer.lock   # Dependency PHP
|-- backend/
|   |-- bootstrap/init.php          # Bootstrap/base path
|   |-- controllers/                # client, admin, public, callbacks, forum
|   |-- services/                   # Auth, checkout, AI, profile, metrics...
|   |-- jobs/cron/                  # Worker/lifecycle
|   |-- migrations/                # Schema bổ sung
|   |-- seeds/                     # Chuyên mục forum
|   `-- mail/                      # Email
|-- frontend/
|   |-- pages/                     # Landing, Console, admin, auth, forum...
|   |-- layouts/                   # landing, app, account, admin, ai
|   |-- components/                # UI chung
|   `-- public/assets/             # CSS/JS/ảnh/âm thanh/thư viện UI
|-- database/schema.sql            # Schema nền
|-- scripts/                       # Router/audit/preflight/scheduler/lab
|-- tests/                         # Unit/HTTP/browser/fixture
|-- notes/                         # Tài liệu/tiến độ
`-- upload/                        # Theme và media runtime theo chính sách Git
```

Config thật, env/credential, cache/log và avatar runtime không đồng bộ lên Git. Thư mục tương thích legacy còn trong repo không có nghĩa là entry point nên dùng cho tính năng mới.

| Cần đọc/sửa | Nguồn chính |
| --- | --- |
| Auth | `backend/services/auth_security.php`, controller `login.php`/`google.php` |
| Profile | `backend/services/profile.php`, `frontend/pages/account/index.php`, `frontend/pages/public-profile.php` |
| VPS/tiền | Services `vps_checkout.php`, `vps_coupon.php`, `vps_reconciliation.php`, `vps_order_workflow.php` |
| Chat/AI | Services `support_chat_lifecycle.php`, `support_ai.php`, `meow_ai.php`, `ai_account.php`, `ai_finance.php` |
| Admin | `frontend/pages/admin/`, services settings/feedback/forum admin |
| Server | `backend/services/server_metrics.php`, `scripts/server-metrics-windows.ps1` |

[Cấu trúc source](README_SOURCE_STRUCTURE.md)/[roadmap](ROADMAP.md) cũ dùng tham khảo lịch sử, chưa viết lại toàn bộ trong lần cập nhật này.

<a id="local"></a>
## 11. Cài Đặt Local

### Yêu cầu

| Thành phần | Môi trường đã dùng/điều kiện |
| --- | --- |
| PHP | **8.2** dùng để kiểm thử/deploy; kiểm tra yêu cầu cụ thể với Composer |
| Extension | `mysqli`, `curl`, `openssl`, `session`, `fileinfo`, `mbstring`, `gd`; XML/ZIP theo dependency |
| Database | MariaDB hỗ trợ migration `IF NOT EXISTS`, InnoDB/transaction; local thử bằng XAMPP MariaDB |
| Web | Apache rewrite/AllowOverride hoặc router PHP Windows riêng |
| Công cụ | Composer 2; Node/Playwright chỉ cần cho browser test |

MySQL có thể dùng cho app nhưng **không coi migration MariaDB chạy nguyên xi trên mọi MySQL**. Repo chưa có Docker/one-click installer hoàn chỉnh.

### 1. Source và dependency

```powershell
git clone https://github.com/EmBeHocCode/vynx.git C:\xampp\htdocs\vynx_v1.1.0
Set-Location C:\xampp\htdocs\vynx_v1.1.0
composer install
Copy-Item config.example.php config.php
```

Thư mục/source đã có thì không clone đè/ghi đè config. RTK là công cụ tùy chọn của môi trường phát triển, không bắt buộc để chạy web.

### 2. Cấu hình riêng

Điền user/database/password trong `config.php`, DB service hiện nối `localhost`. Tạo AES key **32 byte**, IV **16 byte** riêng; không giữ placeholder. Không đổi key database cũ tùy tiện vì mật khẩu dịch vụ đang mã hóa cần key cũ.

Provider có thể chưa cấu hình khi dùng catalog nội bộ. App **không tự đọc `.env`**; biến tích hợp phải nằm trong env PHP web/CLI.

### 3. Database mới và migration

Chỉ áp dụng cho **database local mới, trống**. Tạo `vynx`/`utf8mb4`, import `database/schema.sql`, áp phần migration còn thiếu theo mục 8.4/dependency. Không import dữ liệu khách production để demo.

Trong MariaDB client sau khi đăng nhập local có quyền tạo DB:

```sql
CREATE DATABASE vynx CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci;
USE vynx;
SOURCE C:/xampp/htdocs/vynx_v1.1.0/database/schema.sql;
```

Schema không seed đầy đủ site/admin. Với DB mới cần cấu hình tối thiểu `options` bằng dữ liệu local: title, timezone, CAPTCHA tắt khi chưa key, nguồn VPS nội bộ; seed `backend/seeds/20260903_forum_categories.sql` nếu dùng forum. Đăng ký user local rồi cấp role admin **chỉ trên DB mới đang kiểm soát**; không có mật khẩu admin mặc định công khai.

`scripts/local-vps-catalog.php` chỉ local, kiểm tra trước, `--apply` có backup. Script chuẩn bị catalog, **không bootstrap đầy đủ DB mới** và không chạy production. Xem [catalog](notes/CATALOG_VPS_NOI_BO.md).

### 4. Mở local

Bật Apache/MariaDB XAMPP. Mở [Landing local](http://localhost/vynx_v1.1.0/), `/login`, `/home`, `/cpanel/home` theo quyền.

VirtualHost tùy chọn, document root **root repo**:

```apache
<VirtualHost *:80>
    ServerName vynx.local
    DocumentRoot "C:/xampp/htdocs/vynx_v1.1.0"
    <Directory "C:/xampp/htdocs/vynx_v1.1.0">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

VirtualHost cần `127.0.0.1 vynx.local` trong hosts và kiểm tra Apache trước restart. PHP built-in không áp `.htaccess`, phải dùng router và bind loopback khi local.

### 5. Kiểm tra bằng dữ liệu giả

Thử auth/profile/catalog/đơn nội bộ/lịch sử/admin/công tắc. Thiếu provider/SMTP/payment thật thì dùng fixture, không bật live để hết lỗi. Không lấy tài khoản/số dư khách thật làm test.

<a id="tich-hop"></a>
## 12. Cấu Hình Tích Hợp

| Tích hợp | Cấu hình | Kiểm tra trước khi bật |
| --- | --- | --- |
| SePay | Bank settings; HMAC env `SEPAY_WEBHOOK_SECRET`; webhook `/api/sepay/webhook` | Tài khoản/mã nạp/chữ ký/thời gian/transaction/HTTPS |
| Google | Settings, credential nạp backend; callback `/login/google` | Client web, origin/redirect đúng scheme/domain/path, state |
| CAPTCHA | Key/secret/trạng thái settings | Domain/frontend/backend, không bật khi chưa key hợp lệ |
| SMTP | Host/port/encryption/user/password/trạng thái settings | TLS/CA/tài khoản gửi; mock pass không chứng minh thư tới inbox |
| VPS live | URL HTTPS/token, công tắc VPS | Contract/CA/receipt/timeout/đối soát; input khách không đổi URL |
| Hosting/Cronjob | WHM/cPanel, Agency theo module | Quyền tối thiểu/kết nối/vòng đời |
| Notification | Pusher/Telegram theo settings, polling và DB | Không lộ key, không báo thành công trước commit |
| Meow | `VYNX_MEOW_API_URL`, `VYNX_MEOW_API_KEY` env PHP | HTTPS/allowlist/bearer/capability, `vynx_admin_v1 / vynx_support_v1` |
| AI finance | `VYNX_AI_FINANCE_PROOF_KEY`, policy/worker riêng | Proof fixture/hạn mức/audit, mặc định tự duyệt tắt |
| Database admin | Liên kết công cụ DB theo cài đặt/quyền riêng | Không credential trong URL hoặc mở SQL không bảo vệ ra Internet |

Không key/password trong README/JS/URL/chat/memory. Browser Vynx không gọi Meow bằng bridge key. Copy source không tự sao chép credential; đổi môi trường cần cấu hình OAuth/secret/env đúng nơi.

<a id="van-hanh"></a>
## 13. Triển Khai Và Vận Hành

### 13.1 Deployment hiện tại

```mermaid
flowchart LR
    User[Trình duyệt] -->|HTTPS| Caddy[Caddy trên Windows Azure]
    Caddy -->|Loopback 127.0.0.1:8080| PHP[PHP 8.2 và router]
    PHP --> DB[(MariaDB local)]
    PHP --> Media[Media runtime]
    PHP -->|HTTPS và Bearer| Meow[Meow-AI server riêng]
    PHP -->|Đã cấu hình| APIs[SePay, Google và provider]
    Scheduler[Task Scheduler] -->|Mỗi phút| Worker[CLI đơn VPS và email]
    Worker --> DB
    Worker -->|Theo nguồn và công tắc| Provider[Provider]
    Worker -->|Có thư chờ| SMTP[SMTP]
    Private[Config và env ngoài gói deploy] --> PHP
    Private --> Worker
```

Máy web không là sản phẩm remote cho khách. Lab tương lai tách web/DB, **chưa nằm trong deployment đang chạy**.

### 13.2 Cập nhật khi DB có dữ liệu

1. Chốt manifest source/migration, xem diff/công tắc, backup source/DB **ngoài webroot**.
2. Preflight bản sao/fixture; đối chiếu cột/engine/FK/dữ liệu/count/tổng tiền trước DDL.
3. Áp **migration thiếu** và runtime tương thích; giữ config/env/AES/media và dữ liệu hiện hữu.
4. Kiểm tra checksum/worker/HTTPS/quyền/log/count/tổng tiền; không tạo giao dịch thật để smoke.
5. Ghi release/giới hạn; rollback có kế hoạch, không tự restore dump cũ mất giao dịch sau backup.

Hash không thay backup. Rollback auth phải giữ helper đọc hash hiện đại để không khóa tài khoản đã nâng hash.

### 13.3 Worker và lịch

| Entry point | Vai trò | Trạng thái/điều kiện |
| --- | --- | --- |
| `backend/jobs/cron/vps/orders.php` | Đơn pending khi bật, email outbox | CLI mỗi phút đã kiểm tra production |
| `scripts/install-vps-order-worker.ps1` | Task `VynxVpsOrderWorker` | `-WhatIf`, tránh ghi đè task khác, quyền scheduler |
| `scripts/process-meow-finance.php` | Bằng chứng tài chính AI | **Chưa cài lịch production**, cần key/policy riêng |
| `scripts/process-meow-memory.php` | Tối đa 10 job bộ nhớ riêng mỗi lượt | **Chưa cài lịch production**, cần migration và proxy/API Meow cùng contract |
| `backend/jobs/cron/vps/{expired,remove}.php` | Vòng đời VPS | Theo provider/cấu hình; không cấp RDP lab |
| `backend/jobs/cron/hosting/{expired,extend,remove}.php` | Vòng đời hosting | Cần provider/lịch kiểm soát |
| `backend/jobs/cron/bank.php` | Kiểm tra bank legacy | Kiểm tra cấu hình/xác thực, không chạy chồng webhook mù quáng |

```powershell
php backend/jobs/cron/vps/orders.php
powershell -NoProfile -File scripts/install-vps-order-worker.ps1 -PhpPath C:/Tools/php82/php.exe -ProjectRoot C:/Sites/VynxCloud -WhatIf
```

Worker có thể xử lý đơn/mail thật khi queue có dữ liệu; đây là ví dụ vận hành, **không phải smoke an toàn mặc định**. Cron Linux chưa được chứng nhận chạy thật trong release này. URL cron legacy cần giới hạn ứng dụng/proxy/network, không mặc định an toàn vì đã có route.

### 13.4 Thống kê tài nguyên

Collector tự chọn PowerShell/CIM Windows hoặc `/proc` Linux, không hardcode IP cũ, không agent/SQL mới. UI cập nhật 30 giây khi tab hiện, có cache/timeout/stale. Linux thử parser/fixture, chưa VPS Linux thật; chưa đo riêng cgroup container.

CPU/RAM là hệ điều hành, không memory limit một request PHP. Windows ít RAM có thể thiếu tài nguyên dù PHP dùng ít; không sửa phần trăm/tắt bảo vệ để che cảnh báo. Xem [metrics](notes/THONG_KE_MAY_CHU.md), [RAM](notes/KIEM_TRA_RAM_VPS.md).

<a id="kiem-thu"></a>
## 14. Kiểm Thử, Giới Hạn Và Tài Liệu

### 14.1 Chạy kiểm tra

Integration/HTTP tạo DB ngẫu nhiên, user/secret/provider/email giả rồi dọn riêng. Cần MariaDB local với quyền tạo/xóa **DB test**, không chạy trên server có dữ liệu hoạt động. Xem header từng suite vì biến môi trường không đồng nhất.

```powershell
# Audit không gửi giao dịch provider
php scripts/audit_project.php

# Auth, chữ ký và TLS
php tests/auth-security.php
php tests/sepay-security.php
php tests/provider-tls.php

# Checkout/coupon/đơn/email/tài chính bằng fixture
php tests/vps-checkout.php
php tests/vps-coupon.php
php tests/vps-order-workflow.php
php tests/ai-finance.php

# HTTP/browser với tài khoản giả
php tests/checkout-http.php --demo --catalog-browser
php tests/checkout-http.php --demo --profile-only --browser
php tests/checkout-http.php --demo --meow-only --browser
php tests/support-chat-http.php --ai
node --test tests/support-chat-client.cjs
```

Playwright cần runtime đã cài, dùng `VYNX_TEST_NODE`/`VYNX_TEST_PLAYWRIGHT` hoặc tùy chọn module theo test. `financial-migration.php` yêu cầu prefix an toàn `VYNX_TEST_DB_NAME` và password `VYNX_TEST_DB_PASS`; fixture checkout dùng `VYNX_TEST_DB_PASSWORD`. Không dùng credential production.

### 14.2 Bằng chứng release

Kết quả ghi nhận release 13–14/10, **không phải mọi suite vừa chạy lại khi sửa README**. Không cộng suite chồng lặp thành tổng bao phủ toàn hệ thống.

| Nhóm | Kết quả đã ghi nhận | Phạm vi |
| --- | --- | --- |
| PHP | Lint 190 file trong release | Audit source ngày 14/10 kiểm tra lại **270 file, 0 lỗi cú pháp, 2 target route thiếu** |
| Catalog/coupon UI | 55/55 | HTTP/Playwright nội bộ |
| Profile | 16/16 | HTTP/browser/quyền, 1440/390/320px, sáng/tối |
| Meow/Console/tài chính | 91/91 | HTTP/browser/quyền bot |
| Hỗ trợ/danh tính | 98/98 | HTTP/ownership/ca/xóa |
| AI finance | 68/68 | Proof/hạn mức/transaction/fixture |
| Phòng riêng/RBAC/bộ nhớ 14/10 | Meow 48/48; ownership HTTP 37/37; RBAC 9/9; finance 78/78; ca trực 8/8; memory Meow 43/43; browser toàn luồng 1/1 | Local: bot/provider giả, DB/thư mục tạm riêng; PHP lint 57/57. Đã deploy, chưa test model thật |
| Deploy phòng riêng 14/10 | Meow Linux fixture 52/52, runtime/HTTPS 23/23; bridge Azure sync/delete/RBAC đạt; public assets và guest API 8/8 | 54 file Vynx, 7 file runtime Meow + build; thêm 1 bảng, mọi row/hash 51 bảng cũ không đổi trước mở web; worker bộ nhớ mỗi phút |
| Đơn/email | 22/22 | Provider/mail giả |
| Coupon đồng thời | 2/2 | Hai kết nối DB tranh lượt/hoàn |
| Windows lab | 18/18 | Offline, không VM |
| Production | Runtime/config/HTTPS/migration/đối chiếu dữ liệu/worker lịch thật | Không tạo user/giao dịch thử, email thật hoặc RDP |
| Patch ca trực 14/10 | Meow HTTP/browser 97/97, HTTP source cuối 96/96, hỗ trợ AI HTTP/browser 35/35 | Cài 20 file production, checksum đúng; toàn bộ dữ liệu 51 bảng và cấu hình riêng không đổi; **0 migration**, worker giữ trạng thái cũ |
| Sidebar/Landing/tiền nạp 14/10 | Admin HTTP/browser 16/16; Landing unit 31/31, browser 21 nhóm | Commit `99fcf9ca`; production 6/6 file khớp, 3 file còn thiếu được cài. Truy vấn chỉ đọc xác nhận tổng nạp thực tế; toàn bộ 51 bảng/config không đổi, **0 migration** |

Auth, SePay, checkout wallet và Meow unit cũng đạt theo [kiểm kê](notes/KIEM_KE_RELEASE_20261013.md). Fixture pass không chứng nhận mọi API/SMTP thật hoặc mọi thao tác admin production.

### 14.3 Giới hạn và tiếp theo

| Phần | Chưa hoàn tất/cần bổ sung |
| --- | --- |
| Máy thật | Chưa Windows/RDP lab, adapter user riêng, cô lập/thu hồi/giấy phép |
| Bộ não Meow | Chưa file knowledge toàn shop, version/source/revocation và API dữ liệu động đầy đủ |
| AI automation | Cần duyệt bật/key/worker/review nghiệp vụ; không toàn quyền |
| Chất lượng | Chưa CI/CD/queue tổng quát/audit độc lập/load test/mọi module live |
| Route legacy | `/features`, `/model/admin/withdraw` còn target thiếu; có khai báo URL không nghĩa đã chạy |
| Cài mới | Schema thiếu seed đủ settings/admin, migration cần đối chiếu, chưa one-click |
| Hạ tầng minh họa | Preview bản đồ chưa tích hợp release, hình không chứng minh sở hữu datacenter |

### 14.4 Tài liệu theo chủ đề

| Chủ đề | Tài liệu |
| --- | --- |
| Hiện trạng | [Tiến độ](notes/PROGRESS_LOG.md), [kiểm kê release](notes/KIEM_KE_RELEASE_20261013.md) |
| Auth/DB | [Auth](notes/AUTH_SECURITY_PROGRESS.md), [migration tài chính](notes/DATABASE_MIGRATION_PROGRESS.md) |
| VPS | [Rollout](notes/VPS_CHECKOUT_ROLLOUT.md), [catalog](notes/CATALOG_VPS_NOI_BO.md), [đơn/email](notes/VPS_DUYET_DON_VA_EMAIL.md) |
| Chat/AI | [Xóa chat](notes/CHAT_HO_TRO_XOA_LICH_SU.md), [bridge](notes/MEOW_AI_INTEGRATION.md), [account](notes/MEOW_AI_ACCOUNT.md), [finance](notes/MEOW_AI_FINANCE.md) |
| UI/server | [Landing](notes/LANDING_V2.md), [hình công nghệ](notes/LANDING_HINH_ANH_CHAN_THUC.md), [metrics](notes/THONG_KE_MAY_CHU.md) |
| Lab tương lai | [Kế hoạch Windows lab](notes/KE_HOACH_WINDOWS_LAB_DO_AN.md) |

Note lịch sử có thể ghi “chưa deploy” tại lúc viết. Đọc mốc mới nhất trong progress/release trước khi chạy migration/deploy lại.

<a id="lich-su"></a>
## 15. Lịch Sử Thực Hiện Và Commit

Lịch sử dưới đây đối chiếu `git log main --date=iso-strict` và [progress log](notes/PROGRESS_LOG.md), giờ **UTC+07:00**. Ngày commit là ngày lưu thay đổi vào Git, không khẳng định mọi công việc chỉ thực hiện trong ngày đó. Một commit source có thể gồm nhiều ngày làm việc; commit tài liệu không đồng nghĩa deploy runtime mới.

### 15.1 Các mốc tháng 10/2026

## 2026-10-14: Cải thiện giao diện chat Meow-AI trong cpanel, chỉ local

Giai đoạn ban đầu hoàn tất và kiểm thử trên local: bố cục hai cột, tìm hội thoại, ngăn lịch sử mobile, tin nhắn theo ngày/giờ, sao chép câu trả lời, trạng thái đang trả lời, đếm ký tự, Enter/Shift+Enter và giữ bản nháp khi lỗi. Giao diện sáng/tối được kiểm tra ở 1440/768/390/320px; HTTP/Playwright lúc đó đạt 98/98, unit 45/45. Không thay persona hoặc dữ liệu production trong giai đoạn này.

Giai đoạn tiếp theo bổ sung phòng riêng, danh tính hai phía, thêm/đổi tên/lưu trữ/khôi phục/xóa, bộ nhớ owner/revision/allowlist và RBAC. Header cũng được thu gọn: logo/chức vụ không lấn nút, một nút âm thanh, nút sáng/tối tại header chính. Yêu cầu ngày 14/10 chuyển sang commit/deploy đồng bộ Vynx + Meow; kết quả triển khai được ghi riêng sau khi xác minh, không coi tiêu đề lịch sử “chỉ local” là trạng thái runtime mới nhất. Xem [progress log](notes/PROGRESS_LOG.md) và [phòng riêng](notes/MEOW_PHONG_RIENG.md).

### Các mốc đã đối chiếu

| Ngày | Công việc đã ghi nhận | Bằng chứng |
| --- | --- | --- |
| 02/10 | Đưa bộ source chạy được lên repo; sửa route, schema runtime, AJAX/asset trong thư mục con và cảnh báo session | `06f4259b`, `b42bbd86`, `e1884857`, `1cce54fb` |
| 03/10 | SePay/QR, phản hồi nạp tiền, thẻ cào tạm đóng, âm thanh chung, phân trang/lịch sử, route Console và đồng bộ nội dung Admin Panel | `431ea839` và [tiến độ ngày 03/10](notes/PROGRESS_LOG.md); phần sửa sau được ghép vào commit tiếp theo |
| 06/10 | Xuất SQL đầy đủ, liên kết phpMyAdmin riêng, cấu hình tài khoản DB và tunnel local tự động | [Tiến độ ngày 06/10](notes/PROGRESS_LOG.md), phần source ghép vào `0ac07e76` |
| 07/10 | Auth/session tương thích tài khoản cũ, migration tài chính, checkout/đối soát và bộ lọc admin; test API VPS giả, triển khai bảo toàn DB; kiểm tra SMTP/OAuth và tắt CAPTCHA theo yêu cầu | [Auth](notes/AUTH_SECURITY_PROGRESS.md), [DB](notes/DATABASE_MIGRATION_PROGRESS.md), [checkout](notes/VPS_CHECKOUT_ROLLOUT.md), [tiến độ](notes/PROGRESS_LOG.md) |
| 08/10 | Thêm cấu hình Google Login trong Admin Panel; kiểm tra định dạng/lưu credentials và hướng dẫn thay OAuth client | [Tiến độ ngày 08/10](notes/PROGRESS_LOG.md), phần source ghép vào `0ac07e76` |
| 10/10 | Landing V2 và hình công nghệ mới; ghép bảo mật, thanh toán, admin và chat; xác nhận triển khai Landing trên VPS | `453310c5`, `22cfe9e1`, `0ac07e76`, `9dd3044b`, `5f6bd143` |
| 13/10 | Thống kê server; sửa/đối chiếu triển khai; Meow chat admin và ca trực; tài khoản bot giới hạn; tài chính có proof/hạn mức; Console/hồ sơ/danh tính bot; catalog/coupon, hồ sơ riêng tư và luồng đặt VPS/đơn/email | Các commit từ `48f2b8e8` tới `ed6b305b`, [kiểm kê release](notes/KIEM_KE_RELEASE_20261013.md) |
| 14/10 | Xác nhận release; viết lại README; ca trực Dashboard, nhãn hỗ trợ, logo bot và bỏ bot tự chat. Chỉnh header sidebar, chữ Landing, sửa định dạng tiền hai lần và thống kê tổng tiền khách nạp ngân hàng + thẻ thành công; giữ nguyên DB/config | `e35bd2c7`, `530c867c`, `99fcf9ca`; [tiến độ](notes/PROGRESS_LOG.md) ghi riêng kết quả test/commit/deploy |
| 14/10 (local → production) | Ba session hoàn tất RBAC, phòng riêng/danh tính/CRUD, outbox và bộ nhớ riêng Meow; Main ghép header/sound, commit/push và deploy hai service, giữ persona và dữ liệu khách | Vynx `a6db8b9b`, Meow `f7dfc954`; [xác nhận triển khai](notes/MEOW_RELEASE_20261014.md) |

### 15.2 Commit tháng 10 đã đối chiếu tới bản runtime này

| Commit | Thời gian Việt Nam | Nội dung |
| --- | --- | --- |
| `99fcf9ca` | 14/10/2026 02:14 | Sidebar gọn, hai đoạn chữ Landing mới; tổng tiền khách nạp dữ liệu thật và sửa định dạng tiền, kèm kiểm thử |
| `c649b56e` | 14/10/2026 | Tài liệu xác nhận deploy ca trực và lịch sử tháng 10 |
| `530c867c` | 14/10/2026 01:12 | Viết lại README/lịch sử tháng 10; ca trực Dashboard, nhãn hỗ trợ, logo bot và chặn tự chat |
| `e35bd2c7` | 14/10/2026 00:10 | Ghi nhận triển khai toàn bộ đã kiểm chứng và bảo toàn dữ liệu production |
| `ed6b305b` | 13/10/2026 23:50 | Hoàn thiện riêng tư hồ sơ và checkout catalog VPS nội bộ |
| `abd20f3a` | 13/10/2026 23:05 | Đồng bộ danh tính chat hỗ trợ từ Hồ sơ tài khoản Meow-AI |
| `36655fa6` | 13/10/2026 22:46 | Bot dùng Console và Hồ sơ Vynx có sẵn với quyền giới hạn |
| `f66c07b0` | 13/10/2026 21:35 | Duyệt tài chính có bằng chứng, hạn mức và kiểm soát ngoài ca |
| `179a15f9` | 13/10/2026 20:23 | Ghi nhận deploy tài khoản bot giới hạn và kiểm tra CAPTCHA |
| `2e3b0f2b` | 13/10/2026 20:05 | Tài khoản dashboard Meow-AI riêng và danh tính hỗ trợ |
| `8f743784` | 13/10/2026 19:26 | Ghi nhận Meow HTTPS và thiết lập ca trực đã triển khai |
| `73cefd4c` | 13/10/2026 19:12 | Chat admin với Meow-AI và chuyển hỗ trợ theo ca |
| `1a181260` | 13/10/2026 17:36 | Xác nhận thống kê server đã deploy và HTTPS hoạt động |
| `3fe660d0` | 13/10/2026 17:28 | Ghi nhận sửa biến installer và rollback source đã kiểm chứng |
| `22b8af54` | 13/10/2026 17:22 | Ghi nhận rollback và kiểm tra collector trên VPS |
| `fca11de1` | 13/10/2026 17:01 | Audit source đạt, triển khai còn chờ kết nối |
| `a20cd1c1` | 13/10/2026 16:47 | Ghi nhận reset SSH sau cập nhật firewall |
| `66c964b4` | 13/10/2026 16:33 | Ghi nhận release thống kê server và trở ngại SSH |
| `48f2b8e8` | 13/10/2026 16:30 | Thống kê server linh hoạt và sửa đường dẫn Dashboard |
| `5f6bd143` | 10/10/2026 22:39 | Xác nhận Landing đã deploy và test trên VPS |
| `9dd3044b` | 10/10/2026 22:27 | Ghi nhận commit/push và deploy đang chờ SSH |
| `0ac07e76` | 10/10/2026 22:26 | Ghép bảo mật, thanh toán, admin, chat và Landing chân thực |
| `22cfe9e1` | 10/10/2026 21:34 | Nâng Landing V2, giữ hero và nhận diện Vynx |
| `453310c5` | 10/10/2026 20:23 | Bổ sung hình ảnh Landing |
| `431ea839` | 03/10/2026 16:51 | SePay, phản hồi nạp tiền và âm thanh thông báo chung |
| `1cce54fb` | 02/10/2026 15:52 | Sửa cảnh báo session/header cũ |
| `e1884857` | 02/10/2026 15:44 | Sửa URL AJAX và asset khi chạy thư mục con |
| `b42bbd86` | 02/10/2026 15:32 | Sửa routing thư mục con và schema runtime |
| `06f4259b` | 02/10/2026 14:44 | Đưa đầy đủ bộ source Vynx chạy được vào repo |

Để xem các commit mới hơn bảng chốt này, dùng [lịch sử GitHub](https://github.com/EmBeHocCode/vynx/commits/main/) hoặc:

```powershell
git log main --date=iso-strict --format="%h %ad %s"
```

### Đóng góp và sử dụng

Giữ nghiệp vụ, sửa đúng phạm vi, test theo rủi ro và migration không phá dữ liệu. Nội dung public đọc cài đặt tương ứng, không hardcode bản khác Admin Panel. Cập nhật tài liệu tiếng Việt/tiến độ; giữ secret/media riêng ngoài Git, không cấp admin cho bot để vượt lỗi.

Root repo chưa có giấy phép mở riêng; không tự suy ra quyền phân phối thương mại source/thư viện/asset bên thứ ba.
