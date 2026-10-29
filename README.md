# VynxCloud

**Website thương mại điện tử CloudVPS, quản lý dịch vụ và trợ lý Meow-AI.**

> **Đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

VynxCloud gồm Landing công khai, Console khách hàng và Admin Dashboard. Website quản lý tài khoản, catalog, ví, hóa đơn, dịch vụ và hỗ trợ; Meow-AI bổ sung tư vấn, hướng dẫn và báo cáo chỉ đọc có kiểm soát quyền.

| Thông tin | Giá trị |
| --- | --- |
| Website | [vynxcloud.me](https://vynxcloud.me) |
| Source website | [EmBeHocCode/vynx](https://github.com/EmBeHocCode/vynx) |
| Source trợ lý | [EmBeHocCode/Meow-AI](https://github.com/EmBeHocCode/Meow-AI) |
| Mốc rà tài liệu | **29/10/2026**, giờ Việt Nam |
| Baseline GitHub được đối chiếu | `main` tại `dab3c4c5`; có sửa đổi local ngoài commit này |
| Backend / database | PHP page/controller/service, MySQLi, MariaDB/InnoDB |
| Triển khai được ghi nhận | Windows Azure: Caddy → PHP 8.2 → MariaDB; Meow riêng trên AWS |

**Đọc đúng hiện trạng:** README mô tả source ứng viên đang được đối chiếu và hồ sơ phát hành, không khẳng định mọi thay đổi đã lên GitHub/production. Catalog production tại mốc audit là **demo**, chưa cấp SSH/RDP thật. Bộ test giả lập đạt không thay nghiệm thu ngân hàng, provider, SMTP hoặc model thật.

**Phạm vi xuất bản:** commit này chỉ cập nhật README. Một số module và hồ sơ được rà còn ở local, chưa có trên `main`; các nguồn đó được ghi bằng đường dẫn dạng code thay vì liên kết để tránh link hỏng. Mô tả bản ứng viên không đồng nghĩa code tương ứng đã được phát hành lên GitHub.

## Mục Lục

| Chủ đề | Chủ đề |
| --- | --- |
| [1. Bài toán và phạm vi](#bai-toan) | [12. Dữ liệu và ERD](#database) |
| [2. Tính năng và hiện trạng](#tinh-nang) | [13. Route và API](#route-api) |
| [3. Kiến trúc tổng thể](#kien-truc) | [14. Frontend và motion](#frontend) |
| [4. Cấu trúc source](#source) | [15. Cài đặt local](#local) |
| [5. Đăng nhập và phiên](#auth) | [16. Cấu hình tích hợp](#cau-hinh) |
| [6. Vai trò và phân quyền](#rbac) | [17. Triển khai và vận hành](#van-hanh) |
| [7. Nạp ví và thanh toán](#vi-thanh-toan) | [18. Kiểm thử](#kiem-thu) |
| [8. Checkout và cấp VPS](#checkout) | [19. Hạn chế và ưu tiên](#han-che) |
| [9. Catalog và provider](#catalog) | [20. Báo cáo và demo](#bao-cao) |
| [10. Dashboard reseller](#dashboard) | [21. Tài liệu và thuật ngữ](#tai-lieu) |
| [11. Meow-AI và hỗ trợ](#meow-ai) | |

<a id="bai-toan"></a>
## 1. Bài Toán Và Phạm Vi

Khách cần chọn cấu hình theo nhu cầu, theo dõi số dư, đơn và dịch vụ. Người vận hành cần quản lý catalog, duyệt/đối soát, hỗ trợ và hiểu kết quả kinh doanh. Trợ lý phải dùng đúng dữ liệu được phép, không biến lời chat thành bằng chứng thanh toán hoặc quyền quản trị.

| Tác nhân | Hành trình |
| --- | --- |
| Khách chưa đăng nhập | Xem giới thiệu/chính sách, chat hỗ trợ, đăng ký/đăng nhập |
| Thành viên | Hoàn thiện hồ sơ → nạp ví → chọn dịch vụ → thanh toán → quản lý |
| Người vận hành | Theo dõi dashboard, dịch vụ, hóa đơn, đối soát, ticket và cấu hình theo role |
| Trợ lý | Giải thích, tư vấn có nguồn, hướng dẫn an toàn và đọc báo cáo được cấp quyền |

Cloud VPS là trọng tâm. Hosting, Cronjob, diễn đàn và affiliate là module bổ trợ. Có source tích hợp không đồng nghĩa đã bật và nghiệm thu provider thật. Website là ứng dụng thương mại/quản lý, không phải hypervisor hay nền tảng tự tạo hạ tầng cloud từ đầu.

<a id="tinh-nang"></a>
## 2. Tính Năng Và Hiện Trạng

| Nhóm | Chức năng trong source | Điều kiện / ranh giới |
| --- | --- | --- |
| Landing | Hero, Console showcase, sản phẩm, giá, FAQ, CTA, footer, sáng/tối | Ảnh/hạ tầng minh họa không chứng minh sở hữu data center |
| Auth | Mật khẩu, session thiết bị, remember-me, reset, 2FA, Google | OAuth/CAPTCHA/email cần cấu hình đúng |
| Hồ sơ | Họ tên, email, điện thoại, CCCD, địa chỉ, avatar/frame, public/private | Thông tin khai báo không tự là KYC đã xác minh |
| Ví | QR nạp ngân hàng, polling, lịch sử, callback/settlement | Nạp vào ví khác mua dịch vụ và khác doanh số |
| VPS | Catalog, chu kỳ/OS/addon, coupon, mua/gia hạn/nâng cấp/action | Demo không có SSH/RDP; live phụ thuộc adapter/provider |
| Đơn | Giữ tiền, invoice, key chống trùng, chờ duyệt, đối soát, email outbox | Còn lỗi audit tại mục 19 |
| Hosting / Cronjob | Catalog, mua, lịch sử, thao tác và vòng đời theo module | Chưa xác nhận mọi luồng live |
| Dashboard | Doanh số tháng, loại giao dịch, biểu đồ/bảng ngày; tình trạng VPS | Chỉ live đủ chứng cứ; chưa lợi nhuận hoặc toàn bộ Hosting/Cronjob |
| Hỗ trợ | Ticket, chat nổi, ca trực người/AI, phòng Meow riêng | Ticket/chat nổi/memory có vòng đời khác nhau |
| Cộng đồng | Forum, bình luận, reaction, notification, hồ sơ công khai | Không thuộc cơ chế xóa chat nổi |
| Quản trị | User, catalog, hóa đơn, cấu hình, nội dung, quyền, audit | Quyền thực thi xác minh tại backend |
| AI | Grounded lookup hữu hạn + model hội thoại qua bridge | Chat Vynx chỉ đọc/giải thích; không executor tùy ý |

Nạp thẻ cào tại mốc tài liệu được ghi nhận **tạm đóng nhận yêu cầu mới**; không suy ra callback giao dịch cũ cũng bị xóa. AI finance có source/policy riêng nhưng automation chưa được xác nhận bật lại. Windows/RDP lab mới có template/preview offline, chưa tạo máy cho khách.

<a id="kien-truc"></a>
## 3. Kiến Trúc Tổng Thể

```mermaid
flowchart TB
    subgraph CLIENT["Trình duyệt"]
        L["Landing"]
        C["Console khách"]
        A["Admin Dashboard"]
    end
    subgraph VYNX["Vynx PHP trên Azure"]
        R["Route / bootstrap"]
        P["Page + layout"]
        CT["Controller: session, quyền, validation"]
        S["Service nghiệp vụ"]
        W["CLI worker"]
    end
    DB[("MariaDB / InnoDB")]
    AI["Meow-AI trên AWS"]
    PR["VPS / WHM / Agency API"]
    EX["Ngân hàng / OAuth / SMTP"]
    L --> R
    C --> R
    A --> R
    R --> P
    R --> CT
    P --> S
    CT --> S
    S --> DB
    S -->|"HTTPS server-to-server"| AI
    S -->|"Theo cấu hình"| PR
    S --> EX
    W --> S
```

### Ranh giới trách nhiệm

- **Browser:** nhập liệu, hiển thị và tương tác; không giữ bridge key hoặc quyết định tiền/role.
- **Controller:** xác thực request, phiên, CSRF, ownership và permission; chuyển nghiệp vụ cho service.
- **Service:** tính giá, transaction, provider, đối soát, báo cáo, bridge và các giới hạn dữ liệu.
- **Database:** nguồn trạng thái tài khoản, tiền, đơn, dịch vụ và audit.
- **Worker:** xử lý tác vụ nền đã được cấp quyền; không phải LLM tự chạy shell/SQL.

Đây là PHP thuần được tổ chức theo module, **không phải Laravel hoặc MVC thuần**. Một số page legacy còn truy vấn/logic trực tiếp. Không dựng class diagram mô tả những class không tồn tại.

### Công nghệ

PHP 8.2 là runtime đã dùng trong hồ sơ deploy. Composer có PHPMailer, Google API Client, Google2FA QRCode, Bacon QR Code và Pusher SDK; phiên bản cụ thể xem [composer.lock](composer.lock). Frontend HTML/CSS/JS, jQuery, Bootstrap và các thư viện/icon có sẵn; landing có các engine JS scoped.

Local dùng Apache/XAMPP. Production ghi nhận Caddy reverse proxy tới PHP/router Windows và MariaDB. Model AI không chạy trên VM web.

<a id="source"></a>
## 4. Cấu Trúc Source

```text
.
├── index.php                         Entry landing
├── .htaccess                         Route Apache và bảo vệ đường dẫn
├── config.example.php                Mẫu cấu hình, không chứa secret thật
├── backend/
│   ├── bootstrap/                    Khởi tạo config, URL, session, DB
│   ├── controllers/                  client, admin, public, callbacks, forum
│   ├── services/                     Nghiệp vụ và tích hợp
│   ├── migrations/                   Nâng schema có dependency
│   ├── seeds/                        Dữ liệu seed tách riêng
│   └── jobs/cron/                    Entry tác vụ nền
├── frontend/
│   ├── layouts/                      app, account, admin, landing
│   ├── pages/                        Console, auth, dịch vụ, support, admin
│   ├── components/                   Thành phần dùng chung
│   └── public/assets/                CSS, JS, ảnh, font, vendor, license
├── database/                         Schema nền
├── scripts/                          Router, CLI, công cụ vận hành
├── tests/                            Unit, SQL, HTTP, browser, fixture
├── docs/                             Tài liệu tổng hợp
├── libs/ models/ views/ cpanel/       Entry tương thích legacy
├── upload/                           Media / cache / runtime
└── vendor/                           Composer dependencies
```

DocumentRoot là **root repo**, không tự chuyển sang `frontend/public`. `/assets/*` được map vào assets frontend. Helper `vynx_url`/base path hỗ trợ domain root và mount local như `/vynx_v1.1.0`.

| Muốn hiểu | Đọc trước |
| --- | --- |
| Khởi tạo và URL | [init.php](backend/bootstrap/init.php), [.htaccess](.htaccess), [router Windows](scripts/windows-php-router.php) |
| Quyền | [admin_permissions.php](backend/services/admin_permissions.php) |
| Giữ tiền và settlement | [vps_checkout.php](backend/services/vps_checkout.php) |
| Mua VPS | [buyvps.php](backend/controllers/client/buyvps.php), [trang mua](frontend/pages/vps/index.php) |
| Catalog / provider | [vps_api.php](backend/services/vps_api.php) |
| Doanh số / tình trạng | sales_report.php (`backend/services/sales_report.php`), vps_health.php (`backend/services/vps_health.php`) |
| AI có nguồn | meow_readonly.php (`backend/services/meow_readonly.php`), [meow_ai.php](backend/services/meow_ai.php), [support_ai.php](backend/services/support_ai.php) |

<a id="auth"></a>
## 5. Đăng Nhập Và Quản Lý Phiên

Website dùng **PHP session**, không chuyển toàn bộ sang JWT. Có nâng hash mật khẩu legacy theo luồng hợp lệ, regenerate session, remember token dạng digest, phiên thiết bị và khả năng thu hồi. Không coi cookie/role từ browser là nguồn tin cậy.

```mermaid
sequenceDiagram
    actor U as Người dùng
    participant B as Browser
    participant C as Controller đăng nhập
    participant D as Database / session
    U->>B: Gửi thông tin đăng nhập
    B->>C: POST + CSRF + CAPTCHA nếu bật
    C->>C: Validation / giới hạn thử / xác minh
    C->>D: Kiểm tra tài khoản, trạng thái và hash
    alt Hợp lệ và hoàn tất các bước xác thực
        C->>D: Tạo / đổi định danh phiên
        C-->>B: Cookie bảo vệ + điều hướng theo base path
    else Không hợp lệ hoặc còn bước xác thực
        C-->>B: Từ chối hoặc yêu cầu bước tiếp
    end
```

Sơ đồ rút gọn; 2FA/OAuth/reset có nhánh riêng. Google/CAPTCHA cần domain và callback phù hợp. Không tắt TLS, CSRF hoặc CAPTCHA production để vượt lỗi setup.

Hồ sơ riêng và public projection tách nhau. Email, điện thoại, CCCD, địa chỉ, số dư và đơn không được đưa vào public profile chỉ vì có link `/user/{id}`. Thông tin khai báo trước checkout không phải xác minh danh tính pháp lý.

<a id="rbac"></a>
## 6. Vai Trò Và Phân Quyền

| Role | Phạm vi | Không được tự suy ra |
| --- | --- | --- |
| Guest / member | Trang công khai; member dùng dữ liệu và dịch vụ của mình | Đọc user khác hoặc báo cáo admin |
| `admin` | Quản trị tối cao, cài đặt, duyệt tài chính theo quy trình | Bỏ xác nhận/căn cứ/audit |
| `sp_admin` | Nghiệp vụ, xem tài chính, đề nghị; một số cấu hình chỉ đọc | Sửa admin tối cao/bot, tự duyệt tiền, ghi hệ thống |
| `staff` | Dịch vụ, ticket, nội dung, coupon, dashboard và đề nghị | Đổi role/user/số dư, tự đối soát tiền |
| `ai_bot` | Danh tính bot, Console/hồ sơ và luồng riêng được cấp | Vào admin chung, tự chat với bot, SQL/SSH, mua/nạp/rút tùy ý |

Nguồn thực thi: `vynx_admin_can`, `vynx_admin_require`, `vynx_admin_can_manage_user` và các guard ownership. Ví dụ `finance.view` khác `finance.write`; `dashboard.view` khác `system.write`. Ẩn nút không thay kiểm tra permission phía server.

Vynx role của người dùng khác role hội thoại Meow `companion/staff/manager`. “Manager” chỉ xác định audience/ngữ cảnh, không tự cấp admin DB. Chat hỗ trợ vẫn là public scope dù khách tự xưng quản trị viên.

<a id="vi-thanh-toan"></a>
## 7. Nạp Ví Và Thanh Toán

### Ba khái niệm khác nhau

| Khái niệm | Ý nghĩa |
| --- | --- |
| Nạp ví | Tiền được ghi nhận vào số dư theo chứng cứ hợp lệ |
| Thanh toán dịch vụ | Khoản chi/giữ từ ví gắn với đơn và hóa đơn |
| Doanh số / lợi nhuận | Doanh số theo giao dịch đủ căn cứ; lợi nhuận cần giá vốn và quy tắc kế toán riêng |

QR có nội dung định danh và số tiền từ cấu hình; polling chỉ hiển thị trạng thái backend đã ghi nhận. Hết đếm ngược QR không tự hủy khoản chuyển đã gửi. Ảnh chuyển khoản/tin nhắn không là bằng chứng đã settlement.

```mermaid
sequenceDiagram
    actor U as Khách
    participant V as Vynx
    participant B as Ngân hàng / callback
    participant D as MariaDB
    U->>V: Yêu cầu thông tin nạp
    V-->>U: QR và mã định danh
    Note over U,B: Giao dịch ngoài website, cần tích hợp thật để nghiệm thu
    B->>V: Callback theo contract
    V->>V: Xác thực, kiểm tra payload và chống trùng
    V->>D: Transaction ghi nhận tiền + lịch sử
    D-->>V: Commit
    U->>V: Poll trạng thái
    V-->>U: Chỉ kết quả của tài khoản / invoice hợp lệ
```

Không cộng tiền trực tiếp chỉ để sửa màn hình, không cộng lại khi retry callback, không để bot suy đoán từ screenshot. Source có route không chứng minh callback ngân hàng thật đã được nghiệm thu trong audit gần nhất.

<a id="checkout"></a>
## 8. Checkout, Đối Soát Và Cấp VPS

### 8.1. Nguyên tắc giao dịch

Backend tính giá và kiểm tra user/số dư/hồ sơ/gói/OS. Trong transaction, giữ tiền cùng log biến động, invoice và checkout. Gọi provider bên ngoài transaction để không giữ khóa số dư trong lúc chờ mạng. Kết quả thành công/từ chối phải settlement nhất quán.

```mermaid
stateDiagram-v2
    [*] --> reserved: Giữ tiền và tạo checkout
    reserved --> sending: Ghi dấu dispatch
    sending --> paid: Provider thành công và lưu dịch vụ
    sending --> refunded: Provider xác nhận từ chối
    sending --> review: Timeout / kết quả chưa rõ / lưu lỗi
    review --> paid: Đối soát có căn cứ thành công
    review --> refunded: Đối soát có căn cứ từ chối
    paid --> [*]
    refunded --> [*]
```

`reserved` không chứng minh đã gửi provider. `review` không phải thất bại chắc chắn: tiền vẫn giữ và cần đối soát. Hoàn tiền cộng đúng khoản đã giữ vào **số dư hiện tại**, không ghi trả số dư cũ làm mất khoản nạp xen giữa.

### 8.2. Luồng trực tiếp và chờ duyệt

```mermaid
sequenceDiagram
    actor U as Khách
    participant C as Checkout controller
    participant D as MariaDB / InnoDB
    participant W as Worker / admin duyệt
    participant P as Provider / demo adapter
    participant M as Email outbox
    U->>C: Cấu hình + operation key + dữ liệu xác nhận
    C->>C: Session, CSRF, hồ sơ, quyền, giá
    C->>D: Reserve: ví + log + invoice + checkout
    D-->>C: Commit / replay cùng key
    alt Chờ duyệt được bật
        C->>D: Queue liên kết cùng operation key
        C-->>U: Đang chờ duyệt, tiền đã giữ
        W->>D: Khóa / xác minh đơn, actor và công tắc
        W->>P: Dispatch theo workflow
        P-->>W: Kết quả hoặc trạng thái chưa rõ
        W->>D: Paid / refunded / review theo bằng chứng
        W->>M: Lên lịch email khi phù hợp
    else Cấp trực tiếp
        C->>D: Ghi sending
        C->>P: Dispatch
        P-->>C: Kết quả hoặc trạng thái chưa rõ
        C->>D: Paid / refunded / review theo bằng chứng
        C->>M: Lên lịch email khi phù hợp
        C-->>U: Trạng thái đã xác nhận
    end
    Note over D,P: Network ngoài transaction giữ số dư, không báo thành công giả
```

Đây là sơ đồ logic rút gọn; nhánh worker nhận kết quả và settlement trong worker, không chuyển response HTTP về request cũ.

### 8.3. Chống trùng và ranh giới còn thiếu

`vps_checkout` lưu idempotency bền vững; `operation_locks` cũ không thay sổ checkout. Cùng key đã hoàn tất được replay, đơn chưa rõ kết quả phải chặn xử lý không an toàn. **Nhưng** frontend còn nguy cơ bỏ key sau lỗi transport/reload; same-key test pass không chứng minh retry với key mới an toàn. Xem mục 19.

Queue gắn key duy nhất; duyệt lại không được trừ tiền/cấp máy lần hai. Payload nhạy cảm dùng cơ chế mã hóa có sẵn; receipt/audit/outbox không dùng làm kho mật khẩu.

### 8.4. Đối soát và email

Admin đối soát cần quyền, CSRF, xác nhận và căn cứ provider; không tự sửa `users.money`/invoice một cách rời rạc. Timeout không là lý do tự hoàn hoặc gửi lại lệnh tạo máy.

Email tách khỏi request checkout. Gửi lỗi không biến đơn paid thành unpaid hoặc yêu cầu khách thanh toán lại. Outbox thử lại có giới hạn; SMTP nhận mail trước khi worker ghi sent vẫn có thể gây gửi lặp. Không tuyên bố exactly-once email.

**Tự duyệt đơn VPS** khác **AI finance ngoài ca**. Worker đơn là nghiệp vụ xác định theo setting/danh tính, không dùng LLM để đoán ảnh chuyển khoản.

<a id="catalog"></a>
## 9. Catalog Và Provider

Catalog nội bộ hỗ trợ trình diễn 6 gói tại snapshot ghi nhận. Demo có thể vẫn trừ ví và tạo invoice trong nghiệp vụ mô phỏng, nhưng không tạo SSH/RDP hoặc máy Windows/Linux thật.

Nguồn provider được lưu theo dịch vụ/đơn. Đổi Live/Demo không được đổi nguồn VPS đã mua. Ẩn gói catalog không được ẩn/xóa dịch vụ khách đang có. Không dùng fallback giá bịa khi API lỗi.

Live cần HTTPS/token/CA/contract/provider receipt và nghiệm thu riêng. Hosting cần WHM/cPanel; Cronjob cần Agency. Các danh mục này không được tự gộp thành doanh số đã xác minh khi billing chưa có bằng chứng tương đương.

<a id="dashboard"></a>
## 10. Dashboard Reseller Và Định Nghĩa Chỉ Số

### 10.1. Số giao dịch và doanh số tháng

Trang `/cpanel/home?sales_month=2026-10`; service sales_report.php (`backend/services/sales_report.php`), quyền `finance.view`.

Chỉ tính live khi invoice paid có checkout paid, khớp user/amount, operation thuộc `buy|renew|upgrade` và provider live tường minh trong request JSON. Dữ liệu demo và bản ghi thiếu/sai chứng cứ tách riêng.

| Chỉ số | Cách hiểu |
| --- | --- |
| Số giao dịch thành công | Số buy/renew/upgrade đủ điều kiện, không phải số VPS duy nhất |
| Doanh số đã xác minh | Tổng amount invoice tương ứng |
| Mua mới | Nhóm buy, tách renew và upgrade |
| Theo ngày | Biểu đồ và bảng số liệu trong tháng được chọn |
| Demo / chưa xác minh | Không nhập vào số live |
| Lợi nhuận | Chưa hiển thị khi thiếu giá vốn từng giao dịch |

Tháng dùng thời điểm hoàn tất checkout `updated_at`, múi giờ Việt Nam, khoảng nửa mở đầu tháng → đầu tháng sau. Nếu tương lai dùng `updated_at` cho chỉnh sửa hậu kỳ phải thêm completion timestamp bất biến trước khi giữ công thức này.

Query dùng sentinel/validation để phân biệt đọc thành công nhưng rỗng với helper trả mảng rỗng khi lỗi. **Không giao dịch hợp lệ = 0; lỗi dữ liệu = không khả dụng.**

### 10.2. Tình trạng VPS

Service vps_health.php (`backend/services/vps_health.php`), quyền `dashboard.view`.

| Chỉ số | Tiêu chí |
| --- | --- |
| Active | Provider live, status active, expiry sau hiện tại |
| Expiring | Tập con active, expiry trong 7 × 86400 giây tới |
| Expired | Live, status non-terminal đã biết, expiry hợp lệ không sau hiện tại |
| Attention | Live non-terminal còn lại: pending/suspended, expiry thiếu/sai hoặc status mâu thuẫn |

Demo, unknown provider và terminal `terminated/deleted/cancelled` tách riêng. Không cộng expiring thêm vào active để tạo tổng. Count và lịch sử dùng cùng tiêu chí; link `/cpanel/vps/history?health=active|expiring|expired|attention` giữ filter qua tìm kiếm/phân trang.

Panel phản ánh **DB tại lúc tải**, không phải uptime/power status provider. CPU/RAM/uptime chung đo máy chạy web, không đo máy VPS đang bán.

<a id="meow-ai"></a>
## 11. Meow-AI, Chat Khách Và Chat Admin

### 11.1. Hai nơi xử lý khác nhau

```mermaid
flowchart TD
    U["Tin nhắn tại Vynx"] --> G["PHP: session, scope, ownership, quyền và ca trực"]
    G --> Q{"Phép đọc hữu hạn được hỗ trợ?"}
    Q -->|"Có nguồn + đủ quyền"| R["PHP đọc catalog / route / báo cáo"]
    Q -->|"Hội thoại / kỹ thuật / thiếu phép đọc"| A["Meow API theo integration riêng"]
    A --> P["Context + history đúng phạm vi + policy"]
    P --> L["Model"]
    L --> F["Grounding guard: claim chưa có căn cứ"]
    R --> S["PHP kiểm tra lại trạng thái / quyền"]
    F --> S
    S --> O["Lưu và hiển thị đúng hội thoại"]
```

**Giá/báo cáo lấy trực tiếp ở PHP** không đồng nghĩa model có quyền live lookup. Request hội thoại chuyển sang Meow là **chat-only**, capability `actionsEnabled=false`; không tự gọi legacy executor.

PHP hỗ trợ catalog một tháng, tối đa hai gói theo một số tiêu chí, cùng adapter/margin/cách làm tròn checkout, cache live không quá 300 giây. Khi demo phải nói rõ mô phỏng, không chốt giá live.

Một số hướng dẫn lấy route đã xác minh bằng `vynx_url`. Một số báo cáo admin chỉ đọc kiểm tra lại DB/RBAC, có nhãn thời gian và phạm vi. Dashboard có thống kê tháng **không có nghĩa bot đã hỗ trợ mọi câu hỏi theo tháng**.

### 11.2. Chat hỗ trợ

Scope `vynx_support_v1`, actor customer, role hội thoại staff. Lịch sử gần nhất được PHP dựng từ đúng visit/chat, không lấy public role tự khai. Nếu có người có quyền check-in thì phân luồng người; tắt tab/online không thay check-out.

Reserve/commit khóa phiên bản ca trực và nguồn tin, hủy response cũ khi chat đã kết thúc, có tin mới hoặc ca trực thay đổi. Meow v8 nhận và chuẩn hóa `context.conversation` dạng `speaker/message`; không truyền đồng thời với `context.history` gây mơ hồ.

### 11.3. Phòng quản trị và bộ nhớ

Scope `vynx_admin_v1`, actor admin, role hội thoại manager, room gắn owner từ session. Chỉ lịch sử đã hoàn tất và archive ID/revision được allowlist mới dùng được.

Archive đồng bộ snapshot; restore/delete thu hồi, có outbox metadata và tombstone. Khi remote offline, loại khỏi allowlist ngay không đồng nghĩa đã xóa vật lý tại remote/provider. Không dùng shared/global memory của dashboard Meow làm bộ nhớ Vynx.

### 11.4. Năng lực và giới hạn

Bot được tư vấn, hướng dẫn, xem báo cáo có nguồn và đề xuất. Không tự cộng tiền, cấp role, đọc secret, truy cập SQL/SSH hoặc xác nhận cấp máy/hoàn tiền từ lời chat. Module tài chính riêng cần proof/policy/executor được duyệt; chat không mở khóa module đó.

Chỉnh source/prompt/history/knowledge/guard **không phải fine-tuning trọng số**. Thông tin chi tiết pipeline/guard v8 và memory xem [README Meow-AI](https://github.com/EmBeHocCode/Meow-AI#readme).

<a id="database"></a>
## 12. Database Và ERD

### 12.1. Nhóm bảng

| Nhóm | Bảng tiêu biểu |
| --- | --- |
| Cấu hình | `options`, `bank`, `promotions`, `tb_pusher` |
| Tài khoản | `users`, `auth_tokens`, `auth_sessions`, `logs` |
| Nạp / biến động | `invoices`, `cards`, `log_balance`, `log_ref` |
| Dịch vụ | `tbl_invoices`, `tbl_cloudvps`, `tbl_cloudvps_packages`, nhóm Hosting/Cronjob |
| Checkout | `vps_checkout`, `vps_checkout_resolutions`, `vps_order_queue`, `vps_order_mail`, `vps_demo_allocations` |
| Coupon | `tbl_coupons`, `tbl_coupon_used` |
| Hỗ trợ / forum | `tbl_tickets`, `tbl_ticket_replies`, `support_chat_visits`, nhóm `forum_*` |
| Chính sách | `legal_documents`, `legal_acceptances` |
| AI | `vynx_ai_bot_accounts`, `vynx_ai_conversations`, `vynx_ai_messages`, `vynx_ai_memory_jobs`, nhóm `vynx_support_*`/`vynx_ai_finance_*` |

### 12.2. ERD tài chính rút gọn

```mermaid
erDiagram
    users ||--o{ invoices : "nap_vi"
    users ||--o{ tbl_invoices : "hoa_don_dich_vu"
    users ||--o{ vps_checkout : "dat_dich_vu"
    tbl_invoices ||--o| vps_checkout : "checkout_duy_nhat"
    vps_checkout ||--o| vps_order_queue : "hang_cho_tuy_chon"
    vps_checkout ||--o| vps_order_mail : "email"
    vps_checkout ||--o| vps_checkout_resolutions : "doi_soat"
    users ||--o{ vps_checkout_resolutions : "admin_xac_nhan"
    users ||--o| vynx_ai_bot_accounts : "danh_tinh_bot"
    users {
        INT id PK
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
```

Sơ đồ chỉ phần quan hệ đã ghi trong schema/migration, không toàn DB. Không vẽ FK giả cho mọi quan hệ nghiệp vụ hoặc owner phòng AI. Tài chính dùng RESTRICT, không xóa dây chuyền hóa đơn vì xóa tài khoản; forum có quy tắc khác.

Tiền nạp dùng DECIMAL có phần lẻ theo schema; invoice/checkout VND dùng đơn vị đồng nguyên. Mã ngân hàng là chuỗi unique, giữ số 0 đầu. Thời gian nạp `create_time` là Unix giây; không lọc nhầm theo trường hiển thị.

### 12.3. Schema và migration

[database/schema.sql](database/schema.sql) là nền, không thay mọi migration. DB mới cần phần thiếu; DB đang hoạt động chỉ nâng phần cần thiết sau preflight/backup. Dependency điển hình: checkout trước đối soát/workflow; mapping/ca trực trước tài chính; memory jobs bổ sung sau module chat.

MariaDB DDL không rollback như DML. Không import dump mẫu/reset DB để “sửa nhanh”, không xóa checkout hoặc lịch sử để quay lại code cũ.

<a id="route-api"></a>
## 13. Route Và API

| Khu vực | Route ví dụ |
| --- | --- |
| Public/auth | `/`, `/login`, `/register`, `/forgot-password`, `/login/google` |
| Console/profile | `/home?tab=vps`, `/customer/profile`, `/customer/security`, `/user/{id}` |
| Ví/hóa đơn | `/deposit`, `/customer/balance`, `/customer/invoice` |
| VPS | `/vps`, `/customer/history/vps`, `/customer/history/vps/dashboard/{id}` |
| Hỗ trợ/forum | `/customer/ticket`, `/forum`, `/forum/post/{id}` |
| Admin | `/cpanel/home`, `/cpanel/vps/history`, `/cpanel/vps/reconciliation`, `/cpanel/meow-ai` |

| Method | Endpoint | Kiểm soát chính |
| --- | --- | --- |
| POST | `/model/login`, `/model/register` | CSRF, validation, CAPTCHA theo cấu hình |
| POST | `/model/order/vps`, `/model/renew/vps`, `/model/upgrade/vps` | Session, ownership theo luồng, giá backend, transaction |
| POST | `/model/action/vps` | Chủ dịch vụ, nguồn provider, action hợp lệ |
| POST | `/api/sepay/webhook` | Callback auth, payload và chống trùng |
| GET | `/api/deposit/status` | Invoice của chính tài khoản |
| POST | `/model/support-chat` | Visit/session, CSRF/quyền theo action, vòng đời |
| GET/POST | `/model/admin/meow-ai` | Permission, owner room; CSRF khi ghi |
| GET/POST | `/model/admin/meow-finance` | Policy/proof/identity; không chat bypass |
| POST | `/model/admin/vps/reconcile` | Admin, CSRF, căn cứ và xác nhận |
| POST | `/cpanel/database/export` | Quyền riêng, CSRF; không guest/bot |

Đây là bảng định hướng, không OpenAPI đầy đủ. Nguồn route: [.htaccess](.htaccess) và [router Windows](scripts/windows-php-router.php). Local thêm mount qua helper. [API_Documentation.md](API_Documentation.md) là Agency reference lịch sử, không tự là contract hiện hành hoặc SLA đã duyệt.

<a id="frontend"></a>
## 14. Frontend, Animation Và Khả Năng Truy Cập

| Vùng | Hiệu ứng / nguyên tắc |
| --- | --- |
| Hero | LetterGlitch WebGL2, glyph nhỏ, data sweep và tương tác sẵn có; dừng trước Console |
| Body từ Console | Particles/ambient riêng, không chồng lên Hero |
| Card | Floating surfaces, reveal/stagger, MagicBento-style thích nghi DOM; bỏ cột hover sheen cũ |
| Final CTA | Pixel Magnet tương đương Canvas 2D, contract, hot `#f70052`, không chặn click |
| Footer | Nhóm liên hệ/social rõ, responsive, reveal/hover giới hạn |
| Intro/selection | Intro có skip/fallback; selection màu thương hiệu trên các head được tích hợp |

Hero không còn hệ spotlight mouse-follow độc lập chồng lên LetterGlitch. Hiệu ứng giảm/dừng theo reduced motion, touch/coarse, hidden/offscreen và lifecycle; không bảo đảm mọi thiết bị đạt một FPS cố định.

Pixel Magnet là **bản tự triển khai tương đương**, không tự nhận có source React Bits Pro trả phí. Các port React Bits giữ attribution/license; đọc [license đi kèm](frontend/public/assets/licenses/react-bits-LICENSE.md) trước khi phân phối/thương mại hóa. Không xóa license/vendor README trong cleanup.

<a id="local"></a>
## 15. Cài Đặt Local

### Yêu cầu

PHP 8.2 là runtime đã kiểm trong hồ sơ; Composer 2; MariaDB/InnoDB; Apache rewrite/AllowOverride. Extension thường cần: mysqli, curl, openssl, session, fileinfo, mbstring, gd và XML/ZIP theo dependency. Node/Playwright chỉ cần cho test browser hoặc công cụ phát triển.

### Bắt đầu với checkout mới

```powershell
git clone https://github.com/EmBeHocCode/vynx.git C:\xampp\htdocs\vynx_v1.1.0
Set-Location C:\xampp\htdocs\vynx_v1.1.0
composer install
if (-not (Test-Path config.php)) { Copy-Item config.example.php config.php }
```

Không clone/copy đè source/config đang có. Điền cấu hình local riêng, tạo DB **mới, trống** để import schema và migration thiếu theo dependency. Không đưa dump khách thật vào môi trường demo. Giữ AES key/IV nếu đang dùng dữ liệu đã mã hóa; đổi tùy tiện có thể không giải mã được mật khẩu dịch vụ.

Bật Apache/MariaDB rồi mở [local](http://localhost/vynx_v1.1.0/). DocumentRoot vẫn là root repo. PHP built-in server không áp `.htaccess`, cần router phù hợp và chỉ bind loopback khi phát triển.

### CAPTCHA local

Cơ chế local-only đã có tại `backend/bootstrap/captcha.local.php`:

```php
<?php
return ['disable_captcha' => true];
```

Chỉ ngoại lệ loopback hợp lệ ở cả peer/server; proxy/forwarded/LAN/public không được bypass. File local phải ignore và loại khỏi deploy. Không đổi CAPTCHA production; muốn bật lại local đặt false. Đây là cấu hình phát triển, không xóa tính năng.

<a id="cau-hinh"></a>
## 16. Cấu Hình Tích Hợp

| Thành phần | Nguồn cấu hình | Kiểm tra |
| --- | --- | --- |
| DB/AES | `config.php` riêng, service DB | Đúng DB, quyền, engine, key cũ |
| SePay | Settings + `SEPAY_WEBHOOK_SECRET` | Chữ ký/payload/replay/HTTPS |
| Google | Cấu hình OAuth backend | Origin, callback, scheme/base path, state |
| CAPTCHA | Key/secret/status | Frontend và server cùng chính sách |
| SMTP | Helper settings, thực dùng `smtp_host` | TLS/CA, port/encryption, sender và trạng thái |
| VPS/Hosting/Cronjob | URL/token/WHM/Agency và công tắc | Provider riêng, TLS, receipt, timeout, đối soát |
| Meow | `VYNX_MEOW_API_URL`, `VYNX_MEOW_API_KEY` trong PHP env | HTTPS, allowlist, Bearer, capability và scope |
| AI finance | `VYNX_AI_FINANCE_PROOF_KEY` riêng + policy | Không dùng bridge key; không tự bật automation |

App không mặc nhiên đọc `.env`. Env phải được nạp đúng vào tiến trình PHP web và CLI. Browser không được cầm bridge key. Không ghi key/password/token vào URL, JS, README, log hoặc memory.

<a id="van-hanh"></a>
## 17. Triển Khai Và Vận Hành

```mermaid
flowchart LR
    U["Browser"] -->|"HTTPS"| C["Caddy / Azure Windows"]
    C --> P["PHP + router, loopback"]
    P --> D[("MariaDB")]
    P --> F["Media / cache"]
    P -->|"HTTPS + server auth"| N["Proxy AWS"]
    N --> A["Meow Bot API, loopback"]
    A --> L["Model provider"]
    N --> W["Meow Next.js Dashboard, riêng"]
    T["Task Scheduler"] --> V["CLI đơn / email / memory"]
    V --> D
    V --> A
    V --> E["Provider / SMTP theo cấu hình"]
```

Sơ đồ mô tả môi trường ghi nhận; không phải script cài tự động. VM web không được dùng làm sản phẩm remote bán cho khách.

### Worker

| Entry | Vai trò / hiện trạng hồ sơ |
| --- | --- |
| `backend/jobs/cron/vps/orders.php` | Task `VynxVpsOrderWorker` mỗi phút; đã cài, snapshot 29/10 Ready/result 0 |
| `scripts/process-meow-memory.php` | Memory outbox, tối đa 10 job/lượt; đã có task riêng trong release 14/10 |
| `scripts/process-meow-finance.php` | Automation tài chính riêng; chưa có xác nhận bật/lịch/proof key production |
| Job vòng đời VPS/Hosting | Phụ thuộc lịch/provider; không mặc định mọi entry đều đã chạy thật |

Worker chạy có thể đổi đơn/gửi email: không dùng làm smoke vô hại trên queue thật.

### Quy trình release

1. Chốt file và baseline/hash production; đọc diff, giữ sửa song song và chức năng tìm kiếm/quyền đang chạy.
2. Backup source/config/DB ngoài webroot; thử candidate, migration cần thiết và rollback trên môi trường cô lập.
3. Cài chọn lọc theo manifest, bảo toàn env/AES/media/công tắc và dữ liệu.
4. Kiểm tra hash, HTTPS, nhánh từ chối quyền, helper chỉ đọc và worker theo phạm vi.
5. Lưu release/evidence/giới hạn; commit/push và deploy là các thao tác khác nhau.

Không tự restore dump cũ: có thể mất giao dịch sau backup. Không downgrade auth về code chỉ đọc hash legacy. Có SQL schema không đồng nghĩa đã có quy trình disaster recovery hoàn chỉnh.

### Mốc phát hành liên quan

| Phạm vi | Mốc được ghi nhận |
| --- | --- |
| RBAC/phòng riêng/memory | 14/10, Vynx `a6db8b9b` và Meow `f7dfc954` |
| Catalog/addon/heading | 26/10, scoped commits `43130362` và `e60da876` |
| Read-only business | 29/10, Vynx `vynx-meow-readonly-20261029-96e715a7-r2` |
| Grounding PHP | 29/10, `vynx-grounding-20261029-0db60ef1` |
| Dashboard tháng + tình trạng | 29/10, `vynx-dashboard-20261029-e9a61c1e` |
| Meow support/admin mới hơn | AWS `meow-support-admin-20261029-92a6b6be-r1`, guard v8; xem repo Meow |

Các log 29/10 ghi nhận deploy ứng viên chưa commit/push trong lượt đó. Bảng này không xác nhận trạng thái server đang sống mỗi khi mở README.

<a id="kiem-thu"></a>
## 18. Kiểm Thử Và Phạm Vi Bằng Chứng

| Nhóm | Kết quả ghi nhận | Không chứng minh |
| --- | --- | --- |
| Doanh số tháng | 31 unit, 6 SQL, 13 HTTP/browser | Toàn bộ nghiệp vụ live hoặc dữ liệu khách thật |
| Tình trạng VPS | 34 kiểm tra, 23 HTTP/browser, dark/light 1440/768/390/320 | Provider uptime |
| Deploy dashboard | 52 staging, 12 probe chỉ đọc trước/sau, 7 route public | Browser admin production đã đăng nhập |
| Meow PHP routing | 82 + 48 + 140 + 111 = 381 kiểm tra tại checkpoint | Model thật luôn đúng/ngắn/tự nhiên |
| Checkout audit | HTTP cơ bản 23/23, workflow 22/22, manual/browser 16/16 | Retry mới key sau lost response |
| Hai guard audit | **23/25**, hai lỗi tái hiện còn đỏ | Không được xóa assertion để báo xanh |

Đây là hồ sơ lịch sử, không test rerun bởi lượt viết README. Không cộng các phiên test chồng nhau thành một tổng chứng nhận mới.

```powershell
# Chạy từ root, chỉ với DB/fixture local được bảo vệ
& C:/xampp/php/php.exe tests/vps-checkout.php
& C:/xampp/php/php.exe tests/vps-order-workflow.php
& C:/xampp/php/php.exe tests/checkout-http.php --order-audit --audit-http-only
& C:/xampp/php/php.exe tests/monthly-sales.php
& C:/xampp/php/php.exe tests/vps-health.php
& C:/xampp/php/php.exe tests/meow-readonly.php
```

HTTP/SQL harness tạo DB tạm ngẫu nhiên; phải kiểm tra guard/credential trước khi chạy. Browser cần `VYNX_TEST_NODE`/`VYNX_TEST_PLAYWRIGHT` theo harness. Không trỏ test ghi vào production hoặc dùng tài khoản khách để thử.

<a id="han-che"></a>
## 19. Hạn Chế Và Ưu Tiên Còn Mở

| Mức / nội dung | Vị trí và nguyên nhân | Trạng thái / hướng sửa |
| --- | --- | --- |
| P1: retry lost response | `frontend/pages/vps/index.php` bỏ key khi transport lỗi; reload cũng mất key | Code-confirmed risk, chưa tái hiện browser double charge hoàn chỉnh; cần persistent/recoverable purchase intent |
| P2: giá đổi không xác nhận | `buyvps.php` chỉ kiểm expected total khi coupon | HTTP fixture tái hiện 11.000 → thu 12.000đ; cần xác nhận giá mọi đơn trước giữ tiền |
| P2: direct review bị ẩn | `frontend/pages/vps/history.php` query từ queue | Fixture đã tái hiện; lấy checkout làm nguồn, queue là tùy chọn |
| Email failed | Snapshot có 1 outbox failed dù checkout paid | Chưa biết nguyên nhân; xem đúng `smtp_host` và log đã che, không tự gửi lại |
| Nghiệm thu live / model | Catalog demo; chưa đủ bằng chứng tích hợp toàn diện | Không tuyên bố cấp VPS thật, callback thật, mọi hội thoại hoặc SLA đã đạt |

Browser audit P1 từng không qua được setup session/policy: kết quả là **INCONCLUSIVE**, không phải đã chứng minh double charge hay đã sửa. Giữ hai assertion đỏ về giá/hiển thị chờ.

Lợi nhuận chờ giá vốn; Hosting/Cronjob chờ chứng cứ billing; báo cáo so tháng trước/khách mua/gói bán chạy còn là hướng mở rộng. Ưu tiên an toàn giao dịch trước biểu đồ mới.

VM web từng đo khoảng 1GB RAM, có áp lực pagefile; số đo cũ không phải benchmark hiện hành. Đã dừng cụm phpMyAdmin riêng theo yêu cầu, không dừng MariaDB/web. Link DB tới nội dung `/error-404.html` từng trả HTTP 200, không là status 404 thật. Không tắt DB/antivirus/pagefile để che thiếu RAM.

Kiểm thử scoped không phải pentest hoặc load test toàn site. Local/release/production khác nhau, cần merge giữ baseline trước deploy.

<a id="bao-cao"></a>
## 20. Dùng Cho Báo Cáo Và Trình Diễn

README này đủ làm bản đồ kỹ thuật; Báo cáo và PPT (`docs/BAO_CAO_VA_PPT.md`) có dàn ý 10 slide/10 phút và đoạn văn có thể biên tập cho đồ án.

| Phần trình bày | Minh chứng phù hợp |
| --- | --- |
| Bài toán / use case | Khách, member, admin và trợ lý; ranh giới quyền |
| Kiến trúc / dữ liệu | Sơ đồ component, sequence, state machine, ERD trong README |
| Luồng mua | Demo/fixture cô lập, đối chiếu ví–invoice–checkout–service |
| Dashboard | Tháng, số giao dịch/doanh số, bộ lọc tình trạng; giải thích số 0 |
| AI | Tư vấn có nguồn, hướng dẫn an toàn, từ chối vượt quyền, báo cáo đọc |
| Đánh giá | Test có phạm vi, lỗi còn mở, không biến mock thành live acceptance |

Không tạo giao dịch giả trong DB thật để có số liệu. Dùng dữ liệu tổng hợp/ảnh đã ẩn danh; không chiếu email, CCCD, credential, số dư hoặc đơn khách. Nếu demo gọi model/provider thật cần duyệt phạm vi/chi phí riêng.

<a id="tai-lieu"></a>
## 21. Tài Liệu Và Thuật Ngữ

| Tài liệu | Nội dung |
| --- | --- |
| `docs/README.md` | Mục lục tài liệu đã gộp |
| Kiến trúc và nghiệp vụ (`docs/KIEN_TRUC_VA_NGHIEP_VU.md`) | Trách nhiệm source, DB, quyền và chỉ số |
| Meow-AI (`docs/MEOW_AI.md`) | Phép đọc PHP, lịch sử/bộ nhớ và giới hạn |
| Kiểm thử và hạn chế (`docs/KIEM_THU_VA_HAN_CHE.md`) | Audit, bằng chứng và phần chưa nghiệm thu |
| Vận hành (`docs/VAN_HANH.md`) | Local, migration, worker, deployment và nguồn evidence |
| Công việc tiếp theo (`docs/CONG_VIEC_TIEP_THEO.md`) | Backlog có thứ tự, không tự chạy |
| Nguồn tài liệu (`docs/NGUON_TAI_LIEU.md`) | Mapping note cũ và bản sao lưu ngoài source |

**Idempotency:** một ý định/giao dịch không lặp tác động khi retry theo đúng key. **Review:** kết quả chưa rõ cần đối soát. **Grounding:** ràng buộc claim với nguồn hợp lệ. **RBAC:** cấp quyền theo role nhưng vẫn kiểm ownership. **Demo:** mô phỏng nghiệp vụ, không máy thật. **Fine-tuning:** thay trọng số model, không phải cách cải tiến hiện tại.

Tài liệu được cập nhật từ source và hồ sơ ngày 29/10/2026. Những trạng thái cũ hơn trong tài liệu con chỉ có giá trị tại mốc ghi nhận; release mới chỉ thay thế kết luận cũ trong đúng phạm vi. Khi phát hành README, cần đưa kèm các tài liệu/source được dẫn còn chưa commit, thay vì chỉ xuất bản liên kết tới file chưa có trên GitHub.
