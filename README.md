<div align="center">
  <img src="upload/theme/vynx-logo.png" alt="Vynx logo" width="240">
  <h1>Vynx</h1>
  <p><strong>Cloud VPS, Hosting, Cronjob và nền tảng quản lý dịch vụ số.</strong></p>
  <p><strong>Cloud VPS, Hosting, Cronjob and digital-service management platform.</strong></p>
</div>

> [Tiếng Việt](#tiếng-việt) · [English](#english) · [System diagrams](#system-diagrams--sơ-đồ-hệ-thống) · [Setup](#cài-đặt-local--local-setup)

Vynx là ứng dụng web PHP/MySQL theo kiến trúc phân lớp, phục vụ việc giới thiệu, bán và quản lý Cloud VPS, Web Hosting và Cronjob. Hệ thống gồm landing page, console khách hàng, billing, forum, ticket hỗ trợ, tài khoản và dashboard quản trị.

Vynx is a layered PHP/MySQL web application for presenting, selling and managing Cloud VPS, Web Hosting and Cronjob services. It includes a marketing landing page, customer console, billing, forum, support tickets, account management and an admin dashboard.

## Tiếng Việt

### Điểm nổi bật

- Landing page riêng, responsive, hỗ trợ light/dark mode và đồng bộ theme với console.
- Console khách hàng cho Cloud VPS, Hosting, Cronjob, số dư, hóa đơn, lịch sử và ticket.
- Đăng ký chuyển về đăng nhập, tự điền lại thông tin vừa đăng ký và chỉ đăng nhập khi người dùng xác nhận.
- Avatar có crop/resize, khung ảnh động, lưu file WebP và xóa ảnh cũ khi thay mới.
- Forum dùng dữ liệu database thật: bài viết, reply, reaction, chat Admin, thông báo và user online.

### Ma trận chức năng

| Khu vực | Chức năng đã có trong source | Ghi chú vận hành |
|---|---|---|
| Public | Landing, bảng giá nổi bật, use case, FAQ, CTA, light/dark | `/` |
| Auth | Đăng ký, đăng nhập, Google OAuth, quên/reset mật khẩu, reCAPTCHA, 2FA | Provider ngoài cần cấu hình |
| Account | Hồ sơ, avatar/khung, đổi mật khẩu, bảo mật, số dư, hóa đơn, log, affiliate | Yêu cầu đăng nhập |
| Cloud VPS | Chọn gói/OS, mua, lịch sử, start/stop/restart, reinstall, renew, upgrade | Cần VPS API token |
| Hosting | Xem/mua gói, lịch sử, cPanel/WHM actions, renew và quản lý dịch vụ | Cần WHM/cPanel hợp lệ |
| Cronjob | Chọn server, mua, sửa, bật/tắt, gia hạn, xóa, xem log | Cần Agency API token |
| Billing | Nạp ngân hàng, nạp thẻ, callback, coupon, hóa đơn và lịch sử số dư | Cần cấu hình cổng thanh toán |
| Support | Ticket, reply/fetch realtime, chat Landing cho guest, đồng bộ Console, đóng ticket | Guest + Customer + Admin |
| Forum | Search/filter/pagination, post, comment/reply, like/dislike/emoji, chat Admin, notification, online 5 phút | Chạy migration + seed |
| Admin | Dashboard, user, nạp tiền, coupon, affiliate, VPS, Hosting, Cronjob, ticket, log, giao dịch, theme/settings | Chỉ `level = admin` |

### Giao diện

- Visual foundation theo shadcn preset `b7948NP8ue`, triển khai bằng PHP/Bootstrap/CSS hiện có, không migrate sang React.
- Font chữ chính: **Public Sans**.
- Màu nhấn Rose; `#58CC02` dùng có kiểm soát cho trạng thái tích cực.
- Dark mode là hướng hiển thị chính; token theme được dùng chung giữa landing, console và admin.
- 15 trạng thái cursor động và dropdown DOM trên desktop; mobile giữ control native để bảo toàn trải nghiệm cảm ứng.

### Công nghệ

| Lớp | Công nghệ |
|---|---|
| Backend | PHP 8+, PHP thuần theo controller/service, Composer |
| Database | MySQL hoặc MariaDB, MySQLi, prepared query helpers |
| Frontend | PHP view, HTML5, Bootstrap, CSS, JavaScript, jQuery |
| Web server | Apache, `mod_rewrite`, `.htaccess` |
| Auth | Session, Google OAuth, Google2FA, reCAPTCHA |
| Integration | VPS API, Agency API, WHM/cPanel, PHPMailer, Pusher, Telegram, card callback |

### Cấu trúc source

```text
vynx/
├── backend/
│   ├── bootstrap/            # Khởi tạo config, session, database, service
│   ├── controllers/          # Client, Admin, Forum và callback controllers
│   ├── jobs/cron/            # Tác vụ ngân hàng, VPS và Hosting
│   ├── migrations/           # Thay đổi schema có version
│   ├── seeds/                # Dữ liệu khởi tạo không chứa user thật
│   └── services/             # DB, session, API và domain helpers
├── frontend/
│   ├── layouts/              # Landing, App, Account và Admin layouts
│   ├── pages/                # View theo từng module
│   └── public/assets/        # CSS, JS, font, icon và image
├── database/schema.sql       # Base schema đã loại dữ liệu thật
├── scripts/                  # Audit source, export schema, cursor converter
├── upload/                   # Theme assets và dữ liệu runtime
├── .htaccess                 # Routing và bảo vệ đường dẫn
├── config.example.php        # Mẫu cấu hình không chứa secret
└── index.php                 # Landing entry point
```

### Routing chính

| URL | Vai trò |
|---|---|
| `/` | Landing page |
| `/home?tab=vps` | Console/sản phẩm bên trong |
| `/login`, `/register` | Authentication |
| `/vps`, `/hosting`, `/cronjob` | Đặt mua dịch vụ |
| `/customer/history/*` | Dịch vụ đã mua |
| `/deposit`, `/card` | Nạp số dư |
| `/customer/profile`, `/customer/security` | Tài khoản và bảo mật |
| `/customer/ticket` | Ticket hỗ trợ |
| `/forum` | Forum cộng đồng |
| `/cpanel/home` | Admin dashboard |

## System diagrams / Sơ đồ hệ thống

### 1. Architecture diagram / Sơ đồ kiến trúc

```mermaid
flowchart LR
    U[Browser / Trình duyệt] --> A[Apache + .htaccess]
    A --> L[Landing & PHP Views]
    A --> C[Client Controllers]
    A --> AD[Admin Controllers]
    A --> F[Forum Controllers]
    A --> CB[Payment Callbacks]
    L --> B[bootstrap/init.php]
    C --> B
    AD --> B
    F --> B
    CB --> B
    B --> S[Session & Security]
    B --> D[DB Service]
    B --> V[VPS / Agency / WHM Services]
    D --> M[(MySQL / MariaDB)]
    V --> X[External Providers]
    J[Server Cron] --> CJ[backend/jobs/cron]
    CJ --> D
    CJ --> X
```

### 2. Use Case diagram / Sơ đồ Use Case

```mermaid
flowchart LR
    G([Guest / Khách]) --> UC1[View landing & products]
    G --> UC2[Register / Login]
    G --> UC3[Reset password]

    C([Customer / Khách hàng]) --> UC4[Manage profile, avatar & 2FA]
    C --> UC5[Deposit & view invoices]
    C --> UC6[Order VPS, Hosting, Cronjob]
    C --> UC7[Operate purchased services]
    C --> UC8[Create & reply to tickets]
    C --> UC9[Post, comment, react & chat]

    A([Admin]) --> UC10[View business dashboard]
    A --> UC11[Manage users & billing]
    A --> UC12[Manage service catalog & orders]
    A --> UC13[Handle tickets & forum moderation]
    A --> UC14[Configure providers & site theme]

    S([Scheduler / Cron]) --> UC15[Reconcile deposits]
    S --> UC16[Expire, extend or remove services]
```

### 3. ERD / Sơ đồ quan hệ dữ liệu

> Các bảng forum dùng foreign key thật trong migration. Một số bảng legacy liên kết bằng `*_id` ở tầng ứng dụng; sơ đồ dưới thể hiện quan hệ logic của hệ thống.

```mermaid
erDiagram
    USERS ||--o{ CLOUD_VPS : owns
    USERS ||--o{ PURCHASED_HOSTING : owns
    USERS ||--o{ CRONJOBS : owns
    USERS ||--o{ INVOICES : receives
    USERS ||--o{ TICKETS : creates
    TICKETS ||--o{ TICKET_REPLIES : contains
    USERS ||--o{ TICKET_REPLIES : writes
    VPS_PACKAGES ||--o{ CLOUD_VPS : provisions
    HOSTING_PACKAGES ||--o{ PURCHASED_HOSTING : provisions

    USERS ||--o{ FORUM_POSTS : authors
    FORUM_CATEGORIES ||--o{ FORUM_POSTS : classifies
    FORUM_POSTS ||--o{ FORUM_COMMENTS : contains
    USERS ||--o{ FORUM_COMMENTS : writes
    FORUM_COMMENTS ||--o{ FORUM_COMMENTS : replies
    USERS ||--o{ FORUM_REACTIONS : reacts
    USERS ||--o{ FORUM_NOTIFICATIONS : receives
    USERS ||--o{ FORUM_CONVERSATIONS : opens
    FORUM_CONVERSATIONS ||--o{ FORUM_CHAT_MESSAGES : contains

    USERS {
        int id PK
        string username
        string email
        string level
        int money
        datetime last_activity_at
    }
    VPS_PACKAGES {
        int id PK
        string name
        string cpu
        string ram
        string disk
        decimal price_1_month
    }
    CLOUD_VPS {
        int id PK
        int user_id FK
        int package_id FK
        int vps_id
        string status
        int end_date
    }
    HOSTING_PACKAGES {
        int id PK
        string name
        decimal price
    }
    PURCHASED_HOSTING {
        int id PK
        int user_id FK
        int package_id FK
        string domain_name
        string status
        int end_date
    }
    CRONJOBS {
        int id PK
        int user_id FK
        string trans_id
        string cron_expression
        string status
    }
    INVOICES {
        int id PK
        int user_id FK
        decimal amount
        string status
        datetime created_at
    }
    TICKETS {
        int id PK
        int user_id FK
        string subject
        string status
    }
    TICKET_REPLIES {
        int id PK
        int ticket_id FK
        int user_id FK
        boolean is_admin
    }
    FORUM_CATEGORIES {
        int id PK
        string name
        string slug UK
    }
    FORUM_POSTS {
        bigint id PK
        int category_id FK
        int user_id FK
        string status
        boolean is_pinned
    }
    FORUM_COMMENTS {
        bigint id PK
        bigint post_id FK
        int user_id FK
        bigint parent_id FK
    }
    FORUM_REACTIONS {
        bigint id PK
        int user_id FK
        string target_type
        bigint target_id
        string reaction_type
    }
    FORUM_NOTIFICATIONS {
        bigint id PK
        int user_id FK
        string type
        boolean is_read
    }
    FORUM_CONVERSATIONS {
        bigint id PK
        int user_id FK
        int admin_id FK
    }
    FORUM_CHAT_MESSAGES {
        bigint id PK
        bigint conversation_id FK
        int sender_id FK
        int receiver_id FK
    }
```

### 4. Activity diagram / Sơ đồ hoạt động mua VPS

```mermaid
flowchart TD
    A([Start]) --> B[Open VPS catalog]
    B --> C[Choose package, OS and billing cycle]
    C --> D{Authenticated?}
    D -- No --> E[Login]
    E --> C
    D -- Yes --> F[Validate CSRF and input]
    F --> G{Balance sufficient?}
    G -- No --> H[Open deposit flow]
    H --> C
    G -- Yes --> I[Call VPS provider API]
    I --> J{Provider accepted?}
    J -- No --> K[Return error without completing order]
    J -- Yes --> L[Save service and invoice]
    L --> M[Deduct balance and write log]
    M --> N[Show VPS in customer dashboard]
    K --> O([End])
    N --> O
```

### 5. Sequence diagram / Sơ đồ tuần tự đặt VPS

```mermaid
sequenceDiagram
    actor User
    participant UI as VPS order page
    participant Controller as buyvps.php
    participant DB as DB service
    participant API as VPS provider

    User->>UI: Select package, OS, cycle
    UI->>Controller: POST /model/order/vps + CSRF
    Controller->>DB: Load user, package and balance
    DB-->>Controller: Current records
    Controller->>Controller: Validate ownership, input and funds
    Controller->>API: Create VPS order
    API-->>Controller: Provision result
    alt Success
        Controller->>DB: Insert VPS + invoice + log
        Controller->>DB: Deduct wallet balance
        Controller-->>UI: Success response
        UI-->>User: Open purchased VPS dashboard
    else Failure
        Controller-->>UI: Safe error response
        UI-->>User: Keep form and show message
    end
```

### 6. Class diagram / Sơ đồ lớp dịch vụ

```mermaid
classDiagram
    class DB {
        -connect
        +connect()
        +query(sql)
        +query_safe(sql, params)
        +get_row_safe(sql, params)
        +get_list_safe(sql, params)
        +insert_safe(table, data)
        +update_safe(table, data, where, params)
    }
    class Session {
        +start()
        +send(user)
        +get()
        +destroy()
    }
    class Redirect {
        +__construct(url)
    }
    class TdhostAPI {
        -apiUrl
        -apiToken
        -request(endpoint, method, data)
        +getProducts(type)
        +getOsList(serverId)
        +createOrder(params)
        +actionVps(vpsId, action, osId)
        +renewVps(vpsId, cycle)
        +upgradeVps(vpsId, cpu, ram, disk)
    }
    class AgencyAPI {
        -apiUrl
        -apiToken
        -request(endpoint, method, data)
        +getCronServers()
        +createCronjob(params)
        +getCronjobLogs(transactionId)
        +actionCronjob(transactionId, action, data)
    }
    DB <.. TdhostAPI : reads provider config
    DB <.. AgencyAPI : reads provider config
    Session --> DB : resolves current user
    Redirect ..> Session : navigation after auth
```

## Cài đặt local / Local setup

### Yêu cầu / Requirements

- PHP **8.0+** với `curl`, `fileinfo`, `gd` hoặc image support tương đương, `mbstring`, `mysqli`, `openssl`, `session`, `xml`, `zip`.
- Apache 2.4 với `mod_rewrite` và `AllowOverride All`.
- MySQL 8 hoặc MariaDB 10.4+.
- Composer 2.

### 1. Clone và cài dependency / Clone and install dependencies

```bash
git clone https://github.com/EmBeHocCode/vynx.git
cd vynx
composer install --no-dev
```

### 2. Tạo cấu hình riêng / Create local configuration

Windows:

```powershell
Copy-Item config.example.php config.php
```

Linux/macOS:

```bash
cp config.example.php config.php
```

Sửa `config.php` với database, AES key/IV và token provider của môi trường. Không commit file này.

Edit `config.php` with environment-specific database credentials, AES key/IV and provider tokens. Never commit this file.

### 3. Khởi tạo database / Initialize the database

```bash
mysql -u root -p -e "CREATE DATABASE vynx CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p vynx < database/schema.sql
mysql -u root -p vynx < backend/migrations/20260902_add_user_avatar.sql
mysql -u root -p vynx < backend/migrations/20260903_create_forum.sql
mysql -u root -p vynx < backend/migrations/20260913_add_landing_support_chat.sql
mysql -u root -p vynx < backend/migrations/20260913_add_forum_post_views.sql
mysql -u root -p vynx < backend/seeds/20260903_forum_categories.sql
```

`database/schema.sql` chỉ chứa cấu trúc. Product, provider, payment và admin account phải được cấu hình bằng dữ liệu của môi trường triển khai.

`database/schema.sql` contains structure only. Products, providers, payment settings and the admin account must be configured for the target environment.

### 4. Apache VirtualHost

```apache
<VirtualHost *:80>
    ServerName vynx.local
    DocumentRoot "C:/xampp/htdocs/vynx"

    <Directory "C:/xampp/htdocs/vynx">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Thêm `127.0.0.1 vynx.local` vào file hosts, restart Apache rồi mở `http://vynx.local/`.

Add `127.0.0.1 vynx.local` to the hosts file, restart Apache, then open `http://vynx.local/`.

## Production deployment / Triển khai production

1. Clone source vào document root, chạy `composer install --no-dev --optimize-autoloader`.
2. Tạo `config.php` riêng trên server, import schema/migration và không upload dump dữ liệu thật.
3. Bật HTTPS, tắt `display_errors`, giới hạn quyền ghi cho `upload/` và cấu hình backup database.
4. Cấu hình VPS/Agency/WHM/payment/mail/OAuth/reCAPTCHA bằng credential production.
5. Gắn scheduler cho các job trong `backend/jobs/cron/`, đồng thời bảo vệ endpoint cron bằng network rule hoặc secret ở reverse proxy.

Recommended production flow: clone, install optimized Composer dependencies, create a server-only config, import the schema, enable HTTPS, configure provider credentials, restrict writable directories, protect cron endpoints and schedule database backups.

### Cron jobs hiện có / Available scheduled jobs

```text
backend/jobs/cron/bank.php
backend/jobs/cron/hosting/expired.php
backend/jobs/cron/hosting/extend.php
backend/jobs/cron/hosting/remove.php
backend/jobs/cron/vps/expired.php
backend/jobs/cron/vps/remove.php
```

## Security notes / Ghi chú bảo mật

Đã có / Present:

- CSRF token trên các luồng ghi dữ liệu chính.
- Session-based authentication, admin gate theo role, login-attempt lock, reCAPTCHA và Google 2FA.
- Prepared query helpers cho code mới, upload avatar kiểm tra định dạng/path và secret nằm ngoài Git.

Cần hoàn thiện trước production / Must be completed before production:

- Password legacy hiện băm bằng SHA-1; cần migration sang `password_hash()`/`password_verify()` có cơ chế nâng cấp dần.
- Một số API client legacy đang tắt TLS peer verification; cần bật xác minh chứng chỉ hợp lệ.
- Chuẩn hóa toàn bộ query cũ sang prepared statements và bổ sung rate limit cho auth/API nhạy cảm.
- Xoay vòng các token từng xuất hiện trong source/dump cũ, kể cả khi repo đang private.

## Kiểm tra dự án / Project verification

```bash
php scripts/audit_project.php
composer validate --no-check-publish
```

Kết quả audit gần nhất / Latest audit result:

- **146/146** PHP source files: không có lỗi cú pháp.
- Landing, login, register, Hosting, VPS, Cronjob, Forum và Admin: HTTP 200 trên `vynx.local`.
- Schema commit lên Git: **22** bảng base, không có `INSERT` hay dữ liệu người dùng.
- External purchase/payment actions chưa được chạy end-to-end vì có tác động tiền và provider thật.

Known limitations / Giới hạn đã biết:

- Route `/features` đang trỏ tới `frontend/pages/features/index.php` chưa tồn tại.
- Route `/model/admin/withdraw` đang trỏ tới `backend/controllers/admin/withdraw.php` chưa tồn tại.
- Chưa có automated integration/E2E test suite; audit hiện gồm syntax, route target và HTTP smoke check.

## English

### Feature overview

Vynx separates the marketing landing page, customer console and admin dashboard while preserving the original PHP workflows and URLs. Customers can register and authenticate, manage profiles and 2FA, fund a wallet, order and operate VPS/Hosting/Cronjob services, open tickets and participate in a database-backed forum. Administrators can manage users, billing, providers, service catalogs, orders, tickets, affiliate records and global settings.

Forum content is not hard-coded: posts, nested comments, reactions, admin conversations, notifications and five-minute online presence are persisted in MySQL. UI preferences are shared between landing and console, and responsive behavior keeps native mobile controls where appropriate.

### Development approach

The current codebase is best described as **Incremental + Prototype-driven development**: working modules were added and refined in small functional slices while the interface evolved through repeated previews. It is not presented as a formal Scrum implementation because the repository contains no sprint roles, backlog or ceremony records.

### Contributor workflow

1. Create a short-lived branch from `main`.
2. Keep changes inside the relevant module; do not refactor unrelated business logic.
3. Run `php scripts/audit_project.php` and manually verify the affected desktop/mobile route.
4. Never commit `config.php`, production SQL dumps, API tokens, user uploads or Composer `vendor/`.
5. Document migrations and deployment-impacting changes in the pull request.

## API documentation

Agency API examples are documented in [API_Documentation.md](API_Documentation.md). All examples use placeholders; provide credentials only through local configuration or protected database settings.

## License / Quyền sử dụng

No open-source license is currently granted. This is a private project. Third-party packages, fonts, icons, cursor skins and image assets remain subject to their respective licenses.
