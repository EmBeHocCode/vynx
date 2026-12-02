# VynxCloud

### Theo Dõi Deployment

[Deployments](https://github.com/EmBeHocCode/vynx/deployments) ghi các release VPS
đã được đối chiếu SHA, manifest và health, phân biệt `production`/`staging`.
Workflow [Record verified deployment](https://github.com/EmBeHocCode/vynx/actions/workflows/record-deployment.yml)
chỉ ghi nhận kết quả do người vận hành xác minh, không SSH và không tự deploy khi
push. Log workflow là biên nhận, không tự chứng minh website đang chạy commit đó.
Không đánh dấu thành công hoặc khôi phục lịch sử cũ nếu chưa đủ bằng chứng.

**Điều chỉnh 01/12/2026**

**Nền tảng thương mại dịch vụ VPS và Hosting, quản lý vận hành và trợ lý Meow-AI.**

> **Đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

VynxCloud gồm Landing công khai, Console khách hàng và Admin Dashboard. Website quản lý tài khoản, catalog, đơn hàng, ví, thanh toán, dịch vụ, email và hỗ trợ; Meow-AI bổ sung tư vấn, hướng dẫn và báo cáo có kiểm soát quyền. **Phạm vi Commerce hiện tại chỉ VPS và Hosting.** Domain nhập khi mua Hosting là domain khách đã sở hữu để kết nối dịch vụ; không có sản phẩm đăng ký/bán Domain riêng.

| Thông tin | Giá trị |
| --- | --- |
| Website | [vynxcloud.me](https://vynxcloud.me) |
| Source website | [EmBeHocCode/vynx](https://github.com/EmBeHocCode/vynx) |
| Source trợ lý | [EmBeHocCode/Meow-AI](https://github.com/EmBeHocCode/Meow-AI) |
| Mốc rà tài liệu | **24/11/2026**, đối chiếu source, kiểm thử và kết quả deploy chọn lọc |
| Source phát hành Commerce | Nhánh `codex/vynx-catalog-release-20261026`, commit code mới `02f934b7` |
| Backend / database | PHP page/controller/service, MySQLi, MariaDB/InnoDB |
| Triển khai được ghi nhận | Windows Azure: Caddy → PHP 8.2 → MariaDB; Meow riêng trên AWS |

**Đọc đúng hiện trạng:** code Commerce Payment/Provisioning/đặt trước đã được deploy ngày 22/11 theo chế độ **dormant**; ngày 24/11 cập nhật tiếp giao diện và mua trực tiếp, kiểm hash 21/21 file. Phase 1 đặt hàng/Orders đang bật; Phase 2, nhận cọc và cấp phát mới vẫn OFF. Không áp 12 bảng Payment/go-live/preorder mới vào production, không đổi cấu hình thanh toán/credential, không tạo dịch vụ thật. Môi trường public hiện ở chế độ trình bày, provider VPS/Hosting là demo. Không dùng kết quả Sandbox để khẳng định đã nhận tiền hoặc cấp SSH/RDP thật.

**Trạng thái Git:** code `02f934b7` đã push lên `codex/vynx-catalog-release-20261026`; tài liệu phát hành cập nhật riêng. Không merge/thay nhánh `main`. Nguồn bàn giao: [Commerce go-live 22/11](docs/VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md) và [mua trực tiếp/Console 24/11](docs/VYNXCLOUD_DIRECT_PURCHASE_UI_2026-11-24.md).

### Những Thay Đổi Mới

**Cập nhật source 24/11:** sidebar gộp danh mục thành **Server**, sản phẩm có **Thanh toán | Đặt trước**; Thanh toán mở hộp chọn ví hoặc QR thay cho giỏ hàng công khai. URL giỏ cũ chuyển sang Đơn hàng; bảng/API giỏ được giữ làm bản nháp nội bộ và để tương thích dữ liệu. Hosting/VPS đã mua và hóa đơn dùng khung quản lý dịch vụ; hồ sơ/bảo mật giữ menu tài khoản. Bổ sung màu chữ sáng/tối, sửa IP nhật ký và bỏ con trỏ tùy biến ở auth. [Bàn giao và kiểm thử 24/11](docs/VYNXCLOUD_DIRECT_PURCHASE_UI_2026-11-24.md).

QR thanh toán Order dùng **chung `/api/sepay/webhook` với nạp ví**, phân luồng theo mã tham chiếu. Không cần URL/secret webhook mới; không cộng tiền Order vào ví. Code có giao diện không đồng nghĩa đã bật nhận tiền trên production: các flag và điều kiện go-live vẫn được giữ.

| Nhóm | Nội dung đã có trong source | Trạng thái / giới hạn |
| --- | --- | --- |
| Mua trực tiếp và Orders | VPS/Hosting, nhiều cấu hình/chu kỳ, số lượng VPS, báo giá server, snapshot và lịch sử/quản trị đơn | Không còn giỏ công khai; tạo Order không tự trừ ví hoặc gọi provider |
| Payment và cấp dịch vụ | Wallet, QR ORDER tách TOPUP, inbox, ledger, worker, adapter cũ, đối soát/hoàn tiền | Kiểm thử cô lập và SePay Sandbox đạt; production chưa bật |
| Đặt trước 50% | ETA do Admin đặt, hai đợt thanh toán, email báo có hàng, chính sách hủy/hoàn | Có code và test; production chưa nhận cọc |
| Tài khoản và bảo mật | Mã email sáu số, khôi phục username/mật khẩu, xác nhận đổi hồ sơ, cảnh báo bảo mật, accordion | Có module backend; gửi thư cần SMTP/worker đúng cấu hình |
| Trải nghiệm và cộng đồng | Menu tài khoản không reload, Server gộp danh mục, dịch vụ tách khỏi hồ sơ, phân trang ổn định, đánh giá có avatar/sản phẩm, Admin kiểm duyệt | Giữ ownership/quyền riêng tư; không giả instant khi mạng chưa trả dữ liệu |

Email chào mừng, biên nhận, nhắc hạn và chiến dịch ưu đãi có queue riêng. Ưu đãi chỉ gửi cho khách đã xác nhận đăng ký nhận; không phụ thuộc việc khách bật nhận ưu đãi để gửi thư bảo mật/giao dịch.

## Mục Lục

| Chủ đề | Chủ đề |
| --- | --- |
| [1. Bài toán và phạm vi](#bai-toan) | [12. Dữ liệu và ERD](#database) |
| [2. Tính năng và hiện trạng](#tinh-nang) | [13. Route và API](#route-api) |
| [3. Kiến trúc tổng thể](#kien-truc) | [14. Frontend và motion](#frontend) |
| [4. Cấu trúc source](#source) | [15. Cài đặt local](#local) |
| [5. Đăng nhập và phiên](#auth) | [16. Cấu hình tích hợp](#cau-hinh) |
| [6. Vai trò và phân quyền](#rbac) | [17. Triển khai và vận hành](#van-hanh) |
| [7. Ví và thanh toán](#vi-thanh-toan) | [18. Kiểm thử](#kiem-thu) |
| [8. Commerce, đặt trước và cấp dịch vụ](#checkout) | [19. Hạn chế và ưu tiên](#han-che) |
| [9. Catalog và provider](#catalog) | [20. Báo cáo và demo](#bao-cao) |
| [10. Dashboard reseller](#dashboard) | [21. Tài liệu và thuật ngữ](#tai-lieu) |
| [11. Meow-AI và hỗ trợ](#meow-ai) | |

<a id="bai-toan"></a>
## 1. Bài Toán Và Phạm Vi

Khách cần chọn cấu hình theo nhu cầu, theo dõi số dư, đơn và dịch vụ. Người vận hành cần quản lý catalog, duyệt/đối soát, hỗ trợ và hiểu kết quả kinh doanh. Trợ lý phải dùng đúng dữ liệu được phép, không biến lời chat thành bằng chứng thanh toán hoặc quyền quản trị.

| Tác nhân | Hành trình |
| --- | --- |
| Khách chưa đăng nhập | Xem giới thiệu/chính sách, chat hỗ trợ, đăng ký/đăng nhập |
| Thành viên | Hoàn thiện hồ sơ → Server → chọn VPS/Hosting → Thanh toán → Order → Wallet hoặc QR khi mở Payment → theo dõi dịch vụ |
| Người vận hành | Theo dõi dashboard, dịch vụ, hóa đơn, đối soát, ticket và cấu hình theo role |
| Trợ lý | Giải thích, tư vấn có nguồn, hướng dẫn an toàn và đọc báo cáo được cấp quyền |

VPS và Hosting là hai nhóm sản phẩm của đợt Commerce. Cronjob còn source legacy nhưng không được đưa vào Cart/Orders mới. Diễn đàn, đánh giá và affiliate là module bổ trợ. Có source tích hợp không đồng nghĩa đã bật và nghiệm thu provider thật. Website là ứng dụng reseller thương mại/quản lý, không phải hypervisor hoặc nền tảng tự tạo hạ tầng cloud từ đầu.

<a id="tinh-nang"></a>
## 2. Tính Năng Và Hiện Trạng

| Nhóm | Chức năng trong source | Điều kiện / ranh giới |
| --- | --- | --- |
| Landing | Hero, Console showcase, sản phẩm, giá, FAQ, CTA, footer, sáng/tối | Ảnh/hạ tầng minh họa không chứng minh sở hữu data center |
| Auth | Mật khẩu, session thiết bị, remember-me, khôi phục username/mật khẩu bằng mã email, 2FA, Google | Mã email khác TOTP; không tự tắt 2FA khi reset mật khẩu |
| Hồ sơ | Họ tên, email, điện thoại, CCCD, địa chỉ, avatar/frame, public/private; xác nhận qua email hiện tại | Thông tin khai báo không tự là KYC; chưa xác minh hộp thư mới khi đổi email |
| Ví | QR nạp ngân hàng, polling, lịch sử, callback/settlement | Nạp vào ví khác mua dịch vụ và khác doanh số |
| VPS | Catalog, chu kỳ/OS/addon, coupon, mua/gia hạn/nâng cấp/action | Demo không có SSH/RDP; live phụ thuộc adapter/provider |
| Đặt hàng / Orders | Mua trực tiếp, bản nháp báo giá nội bộ, giá/supply backend, quote hash, request key, snapshot; giữ API giỏ cũ | Không giữ tài nguyên; unknown chặn checkout; `/customer/cart` chuyển sang Orders |
| Payment / Fulfillment | Trạng thái độc lập, ví/QR, worker theo unit, Review, hoàn theo phương thức gốc | Production chưa bật Payment/Provisioning mới |
| Đặt trước | Offer/ETA, cọc 50%, báo có hàng, trả còn lại, hủy quá hẹn | Không cấp khi chỉ nhận cọc; cần supply còn hiệu lực trước trả tiếp |
| Hosting / Cronjob | Catalog, mua, lịch sử, thao tác và vòng đời theo module | Chưa xác nhận mọi luồng live |
| Dashboard | Doanh số tháng, loại giao dịch, biểu đồ/bảng ngày; tình trạng VPS | Chỉ live đủ chứng cứ; chưa lợi nhuận hoặc toàn bộ Hosting/Cronjob |
| Hỗ trợ | Ticket, chat nổi, ca trực người/AI, phòng Meow riêng | Ticket/chat nổi/memory có vòng đời khác nhau |
| Cộng đồng | Forum, bình luận, reaction, notification, hồ sơ công khai | Không thuộc cơ chế xóa chat nổi |
| Đánh giá | Sau mua hoặc đánh giá chung đủ điều kiện, sao/nội dung, avatar hiện tại, liên kết sản phẩm, duyệt/sửa/xóa có lịch sử | Public profile chỉ lộ trường được phép; nội dung dữ liệu trình bày không là bằng chứng khách thật |
| Email | Chào mừng, biên nhận, nhắc hạn, mã xác nhận, cảnh báo và chiến dịch ưu đãi opt-in | SMTP/queue cần giám sát; không cam kết thư luôn vào hộp thư chính |
| Quản trị | User, catalog, hóa đơn, cấu hình, nội dung, quyền, audit | Quyền thực thi xác minh tại backend |
| AI | Grounded lookup hữu hạn + model hội thoại qua bridge | Chat Vynx chỉ đọc/giải thích; không executor tùy ý |

Mục tài khoản dùng thuật ngữ **Thanh toán**, chỉ cung cấp phương thức ngân hàng ở luồng nạp mới; không có lựa chọn thẻ cào trong giao diện này. Bảng/entry legacy có thể được giữ để bảo toàn lịch sử, không suy ra đã xóa callback cũ. AI finance có source/policy riêng nhưng automation chưa được xác nhận bật lại. Windows/RDP lab mới có template/preview offline, chưa tạo máy cho khách.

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

### Bảo mật và khôi phục mới

`backend/services/email_codes.php` tạo mã sáu số bằng `random_int`, chỉ lưu hash bcrypt. Challenge gắn với mục đích, phiên, dữ liệu định lưu và phiên bản tài khoản; hạn 10 phút, tối đa 5 lần sai, gửi lại cách 60 giây và có bucket giới hạn email/IP trong DB. Tiêu thụ mã và thay đổi dữ liệu nằm chung transaction. Reset thu hồi phiên/token cũ, không tự đăng nhập hoặc bỏ 2FA.

Đổi thông tin tại `/customer/profile` cần mã gửi về **email đang liên kết**, không lấy địa chỉ mới nhập làm nơi chứng thực. Thay dữ liệu sau khi xin mã phải xin lại. Khi đổi email/điện thoại, backend thu hồi phiên khác và vô hiệu hóa link reset cũ. Chưa có bước chứng minh quyền sở hữu hộp thư mới; đây là hạn chế cần bổ sung trước vận hành mở rộng.

`backend/services/security_alerts.php` ghi nhận trình duyệt mới, nhiều lần đăng nhập sai, đổi/reset mật khẩu, bật/tắt 2FA và đổi hồ sơ. HTTP ghi sự kiện/thông báo; worker mới gửi email. Cảnh báo thiết bị lạ là tín hiệu để kiểm tra, không tự kết luận tài khoản bị chiếm. Giao diện bảo mật chia các mục thu gọn cho mật khẩu, khôi phục, 2FA, hoạt động và phiên; form hồ sơ chỉ mở khi sửa.

Chi tiết: [Mã email và khôi phục](docs/XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md), [hỗ trợ nhanh và cảnh báo](docs/HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md).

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
## 7. Ví Và Thanh Toán

**Hai mục đích thanh toán không được gộp:** `TOPUP` làm thay đổi số dư ví theo luồng nạp; `ORDER` thanh toán đúng Order, không cộng tiền vào ví. Cùng một khoản chuyển không được ghi sổ đồng thời bởi SePay và bank cron. Các mô tả Payment Commerce dưới đây là code đã kiểm thử, **chưa bật nhận tiền thật trên production**.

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

Không cộng tiền trực tiếp chỉ để sửa màn hình, không cộng lại khi retry callback, không để bot suy đoán từ screenshot. Ngày 22/11 đã nhận và kiểm HMAC qua SePay CLI **Sandbox**; chưa nghiệm thu callback Live. Presentation guard trên public hiện từ chối kết nối thanh toán bên ngoài.

<a id="checkout"></a>
## 8. Commerce, Đặt Trước Và Cấp Dịch Vụ

### 8.1. Sản Phẩm → Order → Payment → Fulfillment

```mermaid
flowchart TD
    P["Chọn VPS / Hosting"] --> C["Thanh toán: cấu hình, chu kỳ, số lượng và bản nháp nội bộ"]
    C --> Q["Backend tính lại giá, kiểm ownership và supply"]
    Q -->|"Giá đổi hoặc chưa available"| X["409 / chặn checkout; chọn lại hoặc đăng ký chờ"]
    Q -->|"Báo giá và revision hợp lệ"| O["Order + snapshot từng item, chưa thu tiền"]
    O --> M{"Phương thức"}
    M -->|"Wallet"| W["Khóa Order/user, ledger + debit một transaction"]
    M -->|"QR ORDER"| S["SePay auth → inbox bền → Payment Worker"]
    W --> D["Payment succeeded / Order Paid"]
    S --> D
    D --> F["Fulfillment: một unit cho mỗi số lượng"]
    F --> A["Adapter hiện có, không trừ ví lần hai"]
    A -->|"Thành công"| V["Lưu dịch vụ và hóa đơn dịch vụ Paid"]
    A -->|"Chắc chắn từ chối"| R["Admin retry hợp lệ hoặc hoàn"]
    A -->|"Timeout / kết quả chưa rõ"| U["Review; dừng tự retry để tránh tạo trùng"]
```

| Thành phần | Cách hoạt động | Source chính |
| --- | --- | --- |
| Mua trực tiếp | `purchase_quote` / `purchase_checkout`, mã ý định theo tài khoản/cấu hình, báo giá nội bộ và khôi phục đơn khi mất response | `backend/services/commerce.php`, `frontend/public/assets/js/commerce-product.js` |
| Cart tương thích | Giữ API thêm/sửa/xóa, revision/selection và dữ liệu cũ; không còn màn giỏ công khai | `backend/services/commerce.php`, `frontend/public/assets/js/commerce.js` |
| Giá và nguồn cấp | Chỉ VPS/Hosting; giá từ catalog backend, không tin giá/client owner; kiểm OS/domain và supply có TTL | `backend/services/commerce_catalog.php` |
| Checkout | Requote + hash; tất cả **món đang chọn** phải available; bỏ qua món không chọn, giữ chúng trong giỏ | `backend/services/commerce.php` |
| Order | Snapshot tên/cấu hình/giá/chu kỳ; trạng thái Order/Payment/Fulfillment riêng; replay request key trả lại cùng đơn | `commerce_orders`, `commerce_order_items`, `commerce_order_events` |
| Wallet | Khóa bản ghi, kiểm owner/state/số dư, debit + ledger + Payment cùng transaction; replay không trừ lại | `backend/services/commerce_payment.php` |
| QR | Intent/memo riêng ORDER, đúng tài khoản/gateway/tiền/thời gian; webhook lưu inbox sau auth, worker mới settlement | `backend/controllers/callbacks/sepay.php`, `commerce_payment.php` |
| Cấp dịch vụ | Ghi `dispatching` trước network, named lock + operation key/unit; adapter VPS/Hosting cũ không thu tiền | `commerce_fulfillment.php`, `commerce_provider.php` |
| Vận hành | Admin link dịch vụ đã đối soát, xác nhận chưa tạo có chứng từ, retry/hoàn và audit; monitor/heartbeat | `commerce_monitor.php`, `frontend/components/commerce-fulfillment-admin.php` |

`out_of_stock`, `maintenance`, `unknown`, giá thay đổi hoặc dữ liệu supply hết hạn sẽ chặn checkout. Bản nháp không giữ tài nguyên; Order thường có hạn trả tiền 30 phút, không giữ máy vô thời hạn. Giao diện sản phẩm hiện có **Thanh toán / Đặt trước**; popup chọn Wallet/QR khi Payment được bật. Nút đặt trước không ghi tỷ lệ nhưng popup xác nhận vẫn công khai mức cọc 50%, phần còn lại và ETA. Coupon ở workflow cũ không mặc nhiên được áp vào Commerce mới.

**Hoàn và kết quả chưa rõ:** Wallet hoàn đúng phần đã thu vào ví bằng transaction/ledger idempotent. QR do Admin hoàn ngân hàng bên ngoài rồi lưu chứng từ, không chuyển thành số dư ví. Provider timeout không chứng minh chưa tạo: phải Review/đối soát, không tự cấp lại hoặc tự hoàn. Chỉ Admin tối cao được xác nhận provider chưa tạo bằng chứng từ; các quyền vẫn kiểm lại tại backend.

### 8.2. Đặt Trước Cọc 50%

```mermaid
stateDiagram-v2
    [*] --> awaiting_deposit: Admin mở offer có ETA và khách xác nhận
    awaiting_deposit --> waiting_stock: Cọc thành công, Order partial
    waiting_stock --> ready: Admin báo có hàng, kiểm supply và queue email
    ready --> paid: Trả đủ phần còn lại
    paid --> fulfillment: Xác minh hai Payment succeeded
    waiting_stock --> refund_requested: Khách hủy sau ETA
    ready --> refund_requested: Khách hủy sau ETA, chưa trả đủ
    refund_requested --> refunded: Hoàn từng phương thức có audit
```

Cọc `ceil(total/2)`, phần còn lại `total - cọc`, dùng VND nguyên. Mỗi preorder chứa một cấu hình/số lượng 1; Cart thường vẫn hỗ trợ nhiều item và quantity. ETA Admin đặt ở tương lai, tối đa 180 ngày. Giá snapshot không đổi theo catalog sau đặt hàng. Cọc chỉ đổi Order sang **partial**, chưa Paid và không được cấp dịch vụ.

Khi có hàng, Admin xác minh supply/capacity còn hiệu lực, đặt hạn trả phần còn lại tối đa 30 ngày và enqueue email/chuông. Khách theo dõi Order, không cần chờ email mới xem trạng thái. Trước nhận khoản còn lại, backend kiểm lại supply; bằng chứng quá 5 phút phải xác minh lại. Chưa có worker tự làm mới inventory live, nên chưa thể mở preorder live chỉ bằng cách bật flag.

Khách có quyền hủy sau ETA khi chưa trả đủ; hệ thống chặn thu tiếp và tạo yêu cầu hoàn. Nếu đã trả đủ nhưng provider xác nhận không cấp được, hoàn theo từng Payment gốc, kể cả trường hợp cọc Wallet/phần còn lại QR. Không tự hoàn QR vào ví. Service: `backend/services/commerce_preorder.php`; cờ `commerce_preorder_enabled` mặc định OFF.

### 8.3. Workflow Legacy Được Giữ Để Rollback

Các mục dưới mô tả **mua/gia hạn/nâng cấp cũ**, không phải luồng Commerce mới. Không xóa hoặc viết lại chúng trong đợt này. Những phát hiện audit lịch sử phải được đánh giá theo đúng workflow, không suy rằng Commerce mới vẫn dùng bước giữ tiền này.

#### Nguyên tắc giao dịch legacy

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

#### Luồng trực tiếp và chờ duyệt legacy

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

#### Chống trùng và ranh giới legacy còn thiếu

`vps_checkout` lưu idempotency bền vững; `operation_locks` cũ không thay sổ checkout. Cùng key đã hoàn tất được replay, đơn chưa rõ kết quả phải chặn xử lý không an toàn. **Nhưng** frontend còn nguy cơ bỏ key sau lỗi transport/reload; same-key test pass không chứng minh retry với key mới an toàn. Xem mục 19.

Queue gắn key duy nhất; duyệt lại không được trừ tiền/cấp máy lần hai. Payload nhạy cảm dùng cơ chế mã hóa có sẵn; receipt/audit/outbox không dùng làm kho mật khẩu.

#### Đối soát và email legacy

Admin đối soát cần quyền, CSRF, xác nhận và căn cứ provider; không tự sửa `users.money`/invoice một cách rời rạc. Timeout không là lý do tự hoàn hoặc gửi lại lệnh tạo máy.

Email tách khỏi request checkout. Gửi lỗi không biến đơn paid thành unpaid hoặc yêu cầu khách thanh toán lại. Outbox thử lại có giới hạn; SMTP nhận mail trước khi worker ghi sent vẫn có thể gây gửi lặp. Không tuyên bố exactly-once email.

**Tự duyệt đơn VPS** khác **AI finance ngoài ca**. Worker đơn là nghiệp vụ xác định theo setting/danh tính, không dùng LLM để đoán ảnh chuyển khoản.

<a id="catalog"></a>
## 9. Catalog Và Provider

Gói VPS và Hosting được quản lý trong database/cấu hình provider, không cố định theo con số 6 gói của snapshot tháng 10. Số gói hiển thị phụ thuộc bản ghi đang bật và nguồn cấp. Chế độ trình bày có thể vẫn trừ số dư nghiệp vụ và tạo invoice, nhưng không tạo SSH/RDP hoặc máy Windows/Linux thật.

Nguồn provider được lưu theo dịch vụ/đơn. Đổi Live/Demo không được đổi nguồn VPS đã mua. Ẩn gói catalog không được ẩn/xóa dịch vụ khách đang có. Không dùng fallback giá bịa khi API lỗi.

Live cần HTTPS/token/CA/contract/provider receipt và nghiệm thu riêng. Hosting cần WHM/cPanel; Cronjob cần Agency. Các danh mục này không được tự gộp thành doanh số đã xác minh khi billing chưa có bằng chứng tương đương.

<a id="dashboard"></a>
## 10. Dashboard Reseller Và Định Nghĩa Chỉ Số

### 10.1. Số giao dịch và doanh số tháng

Trang `/cpanel/home?sales_month=2026-10`; service sales_report.php (`backend/services/sales_report.php`), quyền `finance.view`.

Nhánh báo cáo **live legacy** chỉ tính khi invoice paid có checkout paid, khớp user/amount, operation thuộc `buy|renew|upgrade` và provider live tường minh trong request JSON. Dữ liệu demo và bản ghi thiếu/sai chứng cứ tách riêng.

Ở chế độ trình bày, `backend/services/presentation_report.php` đọc dữ liệu thật đang lưu trong **database đồ án**, không hardcode số lên giao diện: đơn từ `tbl_invoices`, thanh toán vào từ `invoices`, số dư khách từ `users`, trạng thái VPS/Hosting từ bảng dịch vụ. Đây là dữ liệu có nguồn gốc hư cấu phục vụ trình bày, không phải chứng nhận doanh thu kinh doanh thật. Tổng thanh toán vào là tổng hệ thống, không phải ví cá nhân Admin; tổng số dư khách loại tài khoản quản trị/bot.

Commerce mới có monitor riêng cho Paid chưa cấp, Review, hoàn và worker. Báo cáo doanh số live legacy còn dựa `vps_checkout`; chưa khẳng định toàn bộ đơn Commerce mới được gộp vào doanh số đã xác minh. Cần đối chiếu mapping báo cáo và tiền hoàn trước nghiệm thu kế toán/go-live, không cộng đồng thời Payment và hóa đơn dịch vụ thành hai lần doanh thu.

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
| Cart / Order | `commerce_carts`, `commerce_cart_items`, `commerce_orders`, `commerce_order_items`, `commerce_order_events`, `commerce_supply`, `commerce_waitlist` |
| Payment mới | `commerce_payments`, `commerce_payment_events`, `commerce_payment_audit` |
| Fulfillment / vận hành mới | `commerce_fulfillments`, `commerce_effect_outbox`, `commerce_refund_requests`, `commerce_bank_ownership`, `commerce_worker_heartbeats` |
| Đặt trước mới | `commerce_preorder_offers`, `commerce_preorders`, `commerce_preorder_payments`, `commerce_preorder_refunds` |
| Bảo mật / email | `account_email_codes`, `account_email_code_limits`, `customer_mail_events`, `customer_mail_preferences`, `customer_mail_campaigns`; nhóm cảnh báo bảo mật |
| Đánh giá | `customer_reviews`, `customer_review_events`, `customer_review_examples`, liên kết giao dịch mua |

Commerce gồm **19 bảng** theo bốn migration: 7 Phase 1 đã có trên public; 3 Payment + 5 vận hành + 4 preorder là **12 bảng chưa áp lên production**. Không hiểu bảng liệt kê trong README là đã tồn tại trên mọi database.

### Quan Hệ Commerce

```mermaid
erDiagram
    users ||--o{ commerce_carts : owns
    commerce_carts ||--o{ commerce_cart_items : contains
    users ||--o{ commerce_orders : places
    commerce_orders ||--|{ commerce_order_items : snapshots
    commerce_orders ||--o{ commerce_order_events : audits
    commerce_orders ||--o{ commerce_payments : attempts
    commerce_payments ||--o{ commerce_payment_events : reconciles
    commerce_order_items ||--o{ commerce_fulfillments : units
    commerce_fulfillments ||--o{ commerce_refund_requests : requests
    commerce_orders ||--o| commerce_preorders : optional
    commerce_preorders ||--o{ commerce_preorder_payments : installments
    commerce_preorder_payments ||--o| commerce_preorder_refunds : original_method
```

Đây là **quan hệ nghiệp vụ**, không khẳng định mọi cạnh có FOREIGN KEY SQL (Phase 1 có quan hệ do service kiểm). FK/UNIQUE thực tế phải đọc từng migration. Snapshot không lấy lại tên/giá hiện tại của catalog khi hiển thị lịch sử.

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

| Thứ tự | Migration | Thành phần / điều kiện |
| --- | --- | --- |
| 1 | `20261121_commerce_phase1.sql` | Cart, Order, supply, waitlist; preflight bằng `scripts/commerce-schema.php` |
| 2 | `20261122_commerce_phase2.sql` | Payment/inbox/audit; yêu cầu Phase 1 hoàn chỉnh |
| 3 | `20261122_commerce_golive.sql` | Fulfillment/outbox/refund/cutover/heartbeat; yêu cầu Payment |
| 4 | `20261122_commerce_preorders.sql` | Offer, cọc, stage, hoàn; yêu cầu các bảng Commerce trước đó |

Các CLI schema mặc định **dry-run**, `--apply` chỉ chấp nhận database loopback `vynx_test_*` hoặc `vynx_staging_*`. Preflight phát hiện bảng tương đương, migration dở, engine/cột/index/FK không tương thích thay vì tạo trùng. `options` production không có UNIQUE(key); không dùng `ON DUPLICATE KEY UPDATE` như thể key đã unique. Không bỏ guard để chạy migration production cho nhanh.

<a id="route-api"></a>
## 13. Route Và API

| Khu vực | Route ví dụ |
| --- | --- |
| Public/auth | `/`, `/login`, `/register`, `/forgot-password`, `/login/google` |
| Console/profile | `/home?tab=vps`, `/customer/profile`, `/customer/security`, `/user/{id}` |
| Thanh toán/hóa đơn | `/customer/payments`, `/deposit`, `/customer/balance`, `/customer/invoice`, `/customer/deposit` |
| Cart / Orders | `/customer/cart`, `/customer/orders`, `/customer/orders/{public_id}`, `/cpanel/orders`, `/cpanel/orders/{public_id}` |
| VPS | `/vps`, `/customer/history/vps`, `/customer/history/vps/dashboard/{id}` |
| Hỗ trợ/forum | `/customer/ticket`, `/forum`, `/forum/post/{id}` |
| Đánh giá | `/customer/reviews`, `/reviews`, `/cpanel/reviews` |
| Admin | `/cpanel/home`, `/cpanel/vps/history`, `/cpanel/vps/reconciliation`, `/cpanel/meow-ai` |

| Method | Endpoint | Kiểm soát chính |
| --- | --- | --- |
| POST | `/model/login`, `/model/register` | CSRF, validation, CAPTCHA theo cấu hình |
| POST | `/model/order/vps`, `/model/renew/vps`, `/model/upgrade/vps` | Session, ownership theo luồng, giá backend, transaction |
| POST | `/model/action/vps` | Chủ dịch vụ, nguồn provider, action hợp lệ |
| POST | `/api/sepay/webhook` | Callback auth, payload và chống trùng |
| POST | `/model/commerce` | Session, CSRF, owner, revision/quote/request key; quyền riêng cho action quản trị |
| GET | `/api/deposit/status` | Invoice của chính tài khoản |
| POST | `/model/support-chat` | Visit/session, CSRF/quyền theo action, vòng đời |
| GET/POST | `/model/admin/meow-ai` | Permission, owner room; CSRF khi ghi |
| GET/POST | `/model/admin/meow-finance` | Policy/proof/identity; không chat bypass |
| POST | `/model/admin/vps/reconcile` | Admin, CSRF, căn cứ và xác nhận |
| POST | `/cpanel/database/export` | Quyền riêng, CSRF; không guest/bot |

Đây là bảng định hướng, không OpenAPI đầy đủ. Nguồn route: [.htaccess](.htaccess) và [router Windows](scripts/windows-php-router.php). Local thêm mount qua helper. [API_Documentation.md](API_Documentation.md) là Agency reference lịch sử, không tự là contract hiện hành hoặc SLA đã duyệt.

### Action Của Commerce API

| Action tại `/model/commerce` | Chức năng / phân quyền |
| --- | --- |
| `cart`, `add`, `update`, `remove`, `quote` | Đọc/sửa/báo giá giỏ của phiên hiện tại; không nhận giá hoặc user quyền từ client |
| `checkout`, `buy_now`, `waitlist` | Tạo Order idempotent hoặc đăng ký chờ riêng; không tự thu tiền |
| `purchase_quote`, `purchase_checkout` | Báo giá và tạo đơn mua trực tiếp của tài khoản hiện tại; không nhận giá/cart owner từ frontend, không tự thu tiền |
| `manage` | Admin xác nhận/hủy/ghi chú đơn theo quyền và trạng thái |
| `pay_wallet`, `pay_qr`, `payment_status` | Chủ Order, Payment flags, audit; polling không tự quyết định Paid |
| `fulfillment_prepare`, `fulfillment_manage`, `refund_resolve` | `orders.write`; một số kết luận/hoàn cần Admin tối cao, chứng từ và state hợp lệ |
| `preorder_quote`, `preorder_create`, `preorder_cancel` | Chủ tài khoản; ETA/chính sách/quote và điều kiện hủy sau hẹn |
| `preorder_offer`, `preorder_available`, `preorder_refund` | Quản trị offer/ETA, báo có hàng, hoàn theo phương thức gốc; hoàn cần Admin tối cao |

Webhook là luồng server-to-server có xác thực riêng, không dùng CSRF khách hàng để thay chữ ký. Khi production presentation guard đang bật, callback trả **503 có kiểm soát**, không nhận payload thanh toán. HTTP 200 của trang công khai không chứng minh đường nhận tiền live sẵn sàng.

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

### Console Và Điều Hướng Dịch Vụ

`frontend/public/assets/js/account-navigation.js` giữ khung Console và chỉ fetch/thay vùng tài khoản. Có allowlist route, same-origin, no-store, kiểm owner/CSRF, Back/Forward và lifecycle `VynxAccount.ready/onLeave`. Chỉ mount script trang đã gắn `data-account-script`; không chạy lại bot/header/legal gate. Đổi phiên/quy định pháp lý hoặc response không hợp lệ sẽ điều hướng đầy đủ để không bỏ kiểm tra bảo mật.

Ngày 24/11 kiểm lại 10 mục tài khoản chuyển qua lại không request document mới; Orders, lịch sử Hosting/VPS và hóa đơn chuyển sang khung quản lý dịch vụ, không dùng sidebar phụ hồ sơ. Cart không còn trong menu và URL cũ chuyển sang Orders, dữ liệu được giữ. Sidebar chung có Server với hai tab Hosting/VPS; màu chữ, trạng thái chọn và IP nhật ký dùng token sáng/tối. Giữ các hotfix tìm kiếm hóa đơn/VPS đã có trên server. Việc chuyển mục vẫn cần thời gian mạng, không cache sẵn dữ liệu tài chính/2FA để tạo cảm giác tức thì.

### Đánh Giá Và Email

Khách đủ điều kiện khi từng nạp từ 100.000đ hoặc có dịch vụ đã thanh toán; bài sau mua gắn giao dịch/sản phẩm, bài chung không gắn tùy tiện. Backend kiểm quyền sở hữu, điều kiện, revision và đồng ý công khai; Admin duyệt/sửa/ẩn/xóa có lịch sử. Avatar đọc cấu hình hiện tại của tài khoản, link tên mở public profile theo consent. Landing dùng dải chuyển động gọn và nút xem thêm khi nhiều bài, không bắt khách dùng thanh cuộn ngang. Feed giữ dấu nguồn dữ liệu trình bày trong database; điểm/count từ cùng truy vấn, không chèn số sao cố định vào frontend.

Email dùng mẫu thương hiệu HTML kèm plain text, sender `VynxCloud`, Message-ID theo hostname cố định. `customer_mail.php` xử lý chào mừng/biên nhận/nhắc hạn; `marketing_mail.php` quản lý chiến dịch toàn bộ khách đủ opt-in hoặc nhóm được chọn, xem trước và xác nhận trước enqueue. Có xác nhận nhận ưu đãi và hủy đăng ký; đổi email phải khớp địa chỉ opt-in đã xác nhận. Mã xác nhận, thư bảo mật và thư giao dịch tách khỏi đồng ý marketing. Không cam kết Gmail luôn xếp vào tab Chính.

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
| `scripts/process-security-alerts.php` | Gửi cảnh báo đã enqueue; không SMTP trong request đăng nhập |
| `scripts/process-customer-mail.php` | Email khách/chiến dịch và nhắc hạn theo cấu hình, tách với ưu đãi opt-in |
| `scripts/process-commerce.php` | Payment → Fulfillment → Effects → heartbeat; đã deploy code, **chưa cài scheduler hoặc chạy live** |
| `scripts/process-commerce-payments.php` | Entry Payment riêng; không tự thay toàn pipeline hoặc cài lịch |
| Job vòng đời VPS/Hosting | Phụ thuộc lịch/provider; không mặc định mọi entry đều đã chạy thật |

Worker chạy có thể đổi đơn/gửi email: không dùng làm smoke vô hại trên queue thật.

### Cổng Phát Hành Commerce

| Flag | Mục đích | Public sau deploy 22/11 |
| --- | --- | --- |
| `commerce_phase1_enabled` | Cart/Order | ON |
| `commerce_phase2_enabled`, `commerce_sepay_enabled` | Trả Order / nhận inbox SePay mới | Chưa bật |
| `commerce_fulfillment_enabled`, `commerce_fulfillment_auto` | Chuẩn bị / tự cấp | Chưa bật |
| `commerce_effects_enabled`, `commerce_preorder_enabled` | Hiệu ứng bền / nhận cọc | Chưa bật |
| `commerce_live_approved`, `commerce_golive_enforced` | Duyệt vận hành / bắt đủ điều kiện trước tạo Payment | Chưa bật; không được bỏ gate để mở tiền thật |
| `commerce_provider_mode`, `commerce_require_bank_ownership` | Adapter và quyền ghi sổ ngân hàng | Phải cấu hình/nghiệm thu trước cutover |

Đề xuất Task Scheduler mỗi 1 phút, không chạy chồng lượt, account ít quyền và watchdog kiểm last_success/Review. Đây là **mô hình cần cài/diễn tập**, không mô tả task Commerce đã chạy sẵn. `--root --approved-live` phải khớp root triển khai, có dependency và cờ duyệt DB; không được dùng thông số đó làm lệnh smoke production. CLI fixture yêu cầu adapter demo và không gửi hiệu ứng ra mạng.

SePay và bank cron dùng khóa chung/`commerce_bank_ownership`. Chuyển nguồn phải dừng/drain cron, đối soát tới mốc và có attestation; tắt Payment không tự mở lại cron. Không đoán hai ID khác nhau từ hai API là cùng một khoản tiền. HMAC giới hạn 300 giây: retry giữ timestamp cũ sau cửa sổ có thể bị từ chối, cần runbook phục hồi/đối soát, không nới xác thực tùy tiện.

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
| Cart / Orders | Commit `efe61ccb`, Phase 1 có sẵn trước đợt Payment |
| Payment / fulfillment / cọc / menu tài khoản | Code `2f23f2f8`, release `commerce-payment-20261122-5a3089ed`: 47 file, dormant, không migration/config/flags/restart |
| Mua trực tiếp / Console / auth | Code `02f934b7`, release `direct-purchase-ui-20261124-8fa372b1`: 21/21 hash, bảo trì 1,68 giây, không migration/config/flags/webhook/restart |

Các log 29/10 là hồ sơ lịch sử. Riêng release 22/11 đã kiểm hash **47/47**, DB vẫn 76 bảng, cấu hình nguyên trạng; `/`, `/login`, `/vps`, `/hosting` và assets mới trả 200. Webhook trả 503 do presentation guard, không nhận tiền. Không đăng nhập tài khoản khách, tạo Order hoặc giao dịch thử trên production. Bảng này không thay giám sát server liên tục.

<a id="kiem-thu"></a>
## 18. Kiểm Thử Và Phạm Vi Bằng Chứng

### Kết Quả Commerce Ngày 22/11

| Bộ kiểm thử | Kết quả | Phạm vi |
| --- | --- | --- |
| Cart / Order | 53/53 | CRUD, selection, nhiều cấu hình, giá/supply, snapshot, hai tab, IDOR, rollback |
| Payment | 56/56 | Ví/QR, tiền nguyên, replay, race, TOPUP/ORDER, ownership, rollback |
| Fulfillment go-live | 47/47 | Adapter demo, nhiều unit, không debit lại, unknown/crash, hoàn/đối soát/audit |
| Preorder | 25/25 | Cọc/lẻ đồng, hai stage, ETA, từ chối cấp sớm, hoàn Wallet/QR/mixed |
| HTTP + browser Account/Commerce/Payment | 72/72 | Overlay đúng 47 file runtime; 14 menu, QR/polling, cọc→trả đủ→cấp thử, light/dark 320/390/768/1440 |
| SePay CLI Sandbox | 12/12 | HMAC webhook từ SePay, ORDER/TOPUP, replay, sai tiền, hai đợt QR đủ mới cấp |
| Hồi quy | SePay security 18/18; VPS 41/41; workflow 22/22; Hosting 13/13; AI finance 78/78; customer mail 37/37 | Các bộ scoped độc lập; không cộng thành tỷ lệ phủ toàn website |
| Giao diện / cú pháp | Account settings browser 1/1; pagination 25/25; routes đạt; PHP lint 52 file; JS syntax 9 file | Không thay load test, pentest hoặc nghiệm thu Live |

Provider trong các bài cấp phát là demo/fault injection; HMAC SePay Sandbox là thông báo thật của **môi trường giả lập**, không là chuyển khoản ngân hàng thật. CLI chỉ được cấp quyền Sandbox, không tạo public tunnel hoặc cấp quyền LIVE. Listener được dừng sau kiểm thử.

```powershell
php tests/commerce.php
php tests/commerce-payment.php
php tests/commerce-golive.php
php tests/commerce-preorder.php
php tests/checkout-http.php --demo --golive-only --account-commerce-browser --commerce-browser --payment-browser
```

Browser cần `VYNX_PLAYWRIGHT_MODULE` trỏ module Playwright sẵn có. Mỗi harness tự tạo/xóa DB `vynx_test_*`, chỉ chạy loopback, không dùng database public/staging trình bày. Preview riêng dùng `powershell -NoProfile -File scripts/preview-commerce.ps1 -GoLive`; URL/root/DB và tài khoản fixture nằm trong log riêng của lần chạy. Dừng đúng preview bằng `-Stop -RunDirectory <thư_mục_lần_chạy>`, không kill mọi tiến trình PHP.

### Hồ Sơ Kiểm Thử Lịch Sử

| Nhóm | Kết quả ghi nhận | Không chứng minh |
| --- | --- | --- |
| Doanh số tháng | 31 unit, 6 SQL, 13 HTTP/browser | Toàn bộ nghiệp vụ live hoặc dữ liệu khách thật |
| Tình trạng VPS | 34 kiểm tra, 23 HTTP/browser, dark/light 1440/768/390/320 | Provider uptime |
| Deploy dashboard | 52 staging, 12 probe chỉ đọc trước/sau, 7 route public | Browser admin production đã đăng nhập |
| Meow PHP routing | 82 + 48 + 140 + 111 = 381 kiểm tra tại checkpoint | Model thật luôn đúng/ngắn/tự nhiên |
| Checkout audit | HTTP cơ bản 23/23, workflow 22/22, manual/browser 16/16 | Retry mới key sau lost response |
| Hai guard audit | **23/25**, hai lỗi tái hiện còn đỏ | Không được xóa assertion để báo xanh |

Đây là hồ sơ lịch sử tháng 10, không phải rerun mới trong lượt cập nhật README. Hai assertion đỏ là bộ audit legacy riêng, không phải kết quả 72/72 của Commerce mới. Không cộng các phiên test chồng nhau thành một tổng chứng nhận mới.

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

### Blocker Nhận Tiền Thật

| Việc cần nghiệm thu | Hiện trạng / điều kiện mở |
| --- | --- |
| Provider live / supply | Public presentation/demo; cần xác minh contract tạo/từ chối, capacity, TLS, receipt và mapping gói; inventory chưa tự refresh |
| SePay Live / cutover | Sandbox đạt nhưng Live chưa nghiệm thu; cần webhook nhận đúng TOPUP/ORDER, ngân hàng/gateway, ngừng/drain nguồn ghi sổ cũ |
| Schema / recovery | 12 bảng mới chưa áp production; backup DB nhất quán, restore thử, additive migration và preflight trong cửa sổ được duyệt |
| Worker / đối soát / thông báo | Cần scheduler/watchdog, người xử lý Paid chưa cấp/Review/hoàn; xác minh SMTP/Pusher/Telegram, tiền hoàn và báo cáo |
| Cọc / chính sách | Offer/ETA và hoàn có code/test; chưa có supply refresh live, cần hạn trả/chính sách hủy/ETA/SLA hiển thị và nghiệm thu |

**Không bật tính năng chỉ để hiện nút thanh toán.** Triển khai dormant hoàn tất không có nghĩa Commerce đã bán thật. Luồng gia hạn/mua legacy được giữ, không tự chuyển cron/provider/credential hoặc đụng MEOW-AI.

### Phát Hiện Legacy Cần Kiểm Tra Lại

Bảng dưới giữ nguyên dấu vết audit tháng 10; **chưa rerun toàn bộ trên HEAD mới**, không tự coi là bug hiện hành đã xác nhận hoặc đã được sửa bởi Commerce. Phải kiểm lại khi dùng legacy làm rollback.

| Mức / nội dung | Vị trí và nguyên nhân | Trạng thái / hướng sửa |
| --- | --- | --- |
| P1: retry lost response legacy | Snapshot cũ của `frontend/pages/vps/index.php` bỏ key khi transport lỗi/reload | Rủi ro tại thời điểm audit; Commerce đi qua Order/recover trạng thái riêng, chưa coi là sửa mọi legacy caller |
| P2: giá đổi không xác nhận | `buyvps.php` chỉ kiểm expected total khi coupon | HTTP fixture tái hiện 11.000 → thu 12.000đ; cần xác nhận giá mọi đơn trước giữ tiền |
| P2: direct review bị ẩn | `frontend/pages/vps/history.php` query từ queue | Fixture đã tái hiện; lấy checkout làm nguồn, queue là tùy chọn |
| Email failed | Snapshot có 1 outbox failed dù checkout paid | Chưa biết nguyên nhân; xem đúng `smtp_host` và log đã che, không tự gửi lại |
| Nghiệm thu live / model | Catalog demo; chưa đủ bằng chứng tích hợp toàn diện | Không tuyên bố cấp VPS thật, callback thật, mọi hội thoại hoặc SLA đã đạt |

Browser audit P1 từng không qua được setup session/policy: kết quả là **INCONCLUSIVE**, không phải đã chứng minh double charge hay đã sửa. Giữ hai assertion đỏ về giá/hiển thị chờ.

Khi rà lại legacy, chạy lại chính bộ audit tương ứng và ghi kết quả mới; không mang kết quả đỏ hoặc xanh cũ thành xác nhận cho HEAD hiện tại.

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
| [Commerce audit và kế hoạch](docs/VYNXCLOUD_COMMERCE_AUDIT_AND_PLAN_2026-11-21.md) | Baseline và phạm vi mở rộng VPS/Hosting, không thay nền Vynx bằng source khác |
| [Phase 1 bàn giao](docs/VYNXCLOUD_COMMERCE_PHASE1_HANDOFF_2026-11-21.md) / [nghiệm thu](docs/VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md) | Cart/Order, source, schema, API, kiểm thử và kịch bản người dùng |
| [Phase 2 bàn giao](docs/VYNXCLOUD_COMMERCE_PHASE2_HANDOFF.md) | Mốc Wallet/QR trước kết nối fulfillment; đọc tiếp bản go-live để có hiện trạng mới |
| [Payment, Provisioning và đặt trước 22/11](docs/VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md) | Kiến trúc, 12 bảng mới, test, dormant deploy, blocker, cutover và rollback |
| [Mã email / khôi phục](docs/XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md) | Luồng sáu số, rate limit, reset, xác nhận thay hồ sơ và giới hạn |
| [Bảo mật / hỗ trợ nhanh](docs/HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md) | Cảnh báo đăng nhập, email worker và phân biệt chat nhanh/ticket |
| Kiến trúc và nghiệp vụ (`docs/KIEN_TRUC_VA_NGHIEP_VU.md`) | Trách nhiệm source, DB, quyền và chỉ số |
| Meow-AI (`docs/MEOW_AI.md`) | Phép đọc PHP, lịch sử/bộ nhớ và giới hạn |
| Kiểm thử và hạn chế (`docs/KIEM_THU_VA_HAN_CHE.md`) | Audit, bằng chứng và phần chưa nghiệm thu |
| Vận hành (`docs/VAN_HANH.md`) | Local, migration, worker, deployment và nguồn evidence |
| Công việc tiếp theo (`docs/CONG_VIEC_TIEP_THEO.md`) | Backlog có thứ tự, không tự chạy |
| Nguồn tài liệu (`docs/NGUON_TAI_LIEU.md`) | Mapping note cũ và bản sao lưu ngoài source |

### Bản Đồ Source Mới

| Muốn tìm phần nào | File bắt đầu đọc |
| --- | --- |
| Giỏ, quote, checkout, snapshots | `backend/services/commerce.php`, `commerce_catalog.php`, `backend/controllers/client/commerce.php` |
| Ví, QR, inbox, memo và audit | `backend/services/commerce_payment.php`, `sepay_payment.php`, `backend/controllers/callbacks/sepay.php` |
| Adapter, unit, Review và hoàn | `backend/services/commerce_provider.php`, `commerce_fulfillment.php`, `commerce_cutover.php` |
| Cọc / ETA / hai đợt / hoàn | `backend/services/commerce_preorder.php`, `frontend/components/commerce-preorder-order.php` |
| Worker / hiệu ứng / giám sát | `scripts/process-commerce.php`, `backend/services/commerce_effects.php`, `commerce_monitor.php` |
| UI khách / Admin | `frontend/pages/account/commerce.php`, `frontend/pages/admin/commerce.php`, `frontend/components/commerce-payment.php` |
| Menu không reload / lifecycle | `frontend/public/assets/js/account-navigation.js`, `frontend/layouts/account/menu.php`, các script `data-account-script` |
| Email / bảo mật / đánh giá | `backend/services/email_codes.php`, `security_alerts.php`, `customer_mail.php`, `marketing_mail.php`, `customer_reviews.php` |

Các comment tiếng Việt trong source có nhãn `VYNX-FEATURE` để tra tính năng. [Tra cứu tính năng](docs/TRA_CUU_TINH_NANG.md) và [kế hoạch chú thích](docs/KE_HOACH_CHU_THICH_SOURCE.md) là bản đồ bổ trợ; khi cần chỉ dòng code, đối chiếu function/file trên commit thực tế, không dùng số dòng từ bản cũ sau khi source thay đổi.

**Idempotency:** một ý định/giao dịch không lặp tác động khi retry theo đúng key. **Review:** kết quả chưa rõ cần đối soát. **Grounding:** ràng buộc claim với nguồn hợp lệ. **RBAC:** cấp quyền theo role nhưng vẫn kiểm ownership. **Demo:** mô phỏng nghiệp vụ, không máy thật. **Fine-tuning:** thay trọng số model, không phải cách cải tiến hiện tại.

Tài liệu cập nhật từ source và bằng chứng phát hành **24/11/2026**; phần audit tháng 10 và kiểm thử 22/11 được giữ theo mốc lịch sử. Tài liệu con chỉ có giá trị tại mốc/phạm vi ghi nhận. Đã push code 24/11 lên nhánh phát hành; chỉ công bố tính năng Live sau nghiệm thu cấu hình, dữ liệu, provider và vận hành tương ứng.
