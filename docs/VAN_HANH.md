# Vận hành, môi trường và lịch sử phát hành

Đối chiếu hồ sơ đến **29/10/2026**. Không chạy lệnh thay đổi server/DB chỉ vì lệnh có trong tài liệu này. Secret, backup dữ liệu và cấu hình riêng không thuộc bộ tài liệu báo cáo.

## 1. Đúng source, đúng môi trường

| Môi trường | Đường dẫn / địa chỉ |
| --- | --- |
| Source release/Git của đợt rà | `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` |
| Web XAMPP local | `C:/xampp/htdocs/vynx_v1.1.0` |
| URL local thư mục con | `http://localhost/vynx_v1.1.0/` |
| Preview landing được dùng trước đây | `http://127.0.0.1:8086/`, cấu hình riêng loopback ngoài repo |
| Production web | `https://vynxcloud.me`, site `C:/Sites/VynxCloud` trên Azure Windows |
| VM / resource group trong hồ sơ | `digital-shop-server` / `DIGITAL-SHOP-RG` |
| Meow riêng | AWS, runtime `/var/www/Meow-AI`; source nghiệp vụ bot ở repo riêng |

Không dùng nhầm thư mục LittleCloud từ cwd tự động. Source local, release, GitHub và production không được giả định giống nhau. Deploy chọn lọc chưa commit/push vẫn có thể tồn tại; xác minh cả manifest và Git, không chỉ nhìn `version.php`.

## 2. Local và cấu hình

PHP 8.2, Composer, MariaDB/InnoDB; Apache rewrite/AllowOverride hoặc router Windows riêng. Các extension chính: mysqli, curl, openssl, session, fileinfo, mbstring, gd và yêu cầu XML/ZIP theo dependency. Kiểm tra Composer lock, không áp migration MariaDB mù trên mọi MySQL.

1. Dùng source đang có; không clone đè hoặc ghi đè `config.php`. Với checkout mới chạy `composer install` và tạo cấu hình từ `config.example.php`.
2. Dùng DB local riêng, không nhập dump khách production. DB trống cần schema nền và migration thiếu theo dependency; DB đang có dữ liệu chỉ nâng phần thiếu sau backup/preflight.
3. Giữ AES key/IV của dữ liệu cũ; đổi tùy tiện có thể không giải mã được credential dịch vụ. Không ghi giá trị key vào tài liệu.
4. Bật Apache/MariaDB và mở đúng mount; DocumentRoot là root repo. `vynx_url`/helper bảo toàn base path thay vì hardcode URL domain-root.
5. Test bằng tài khoản/dịch vụ giả; thiếu provider/SMTP/OAuth không bật live hoặc bỏ TLS/CAPTCHA để lấy PASS.

App không mặc nhiên đọc `.env`; biến bridge/payment phải được nạp vào đúng PHP web và CLI. `scripts/local-vps-catalog.php` chỉ dùng local theo guard/backup của nó, không phải installer đầy đủ hoặc script chạy production.

### Ngoại lệ CAPTCHA local

Tính năng CAPTCHA và setting DB được giữ. File local-only `backend/bootstrap/captcha.local.php` có thể trả `['disable_captcha' => true]` theo cơ chế đã có. Chỉ áp dụng localhost/127.0.0.1/[::1], cả peer và server loopback, không proxy/forwarded header. LAN/public vẫn theo CAPTCHA cấu hình.

Để khôi phục đặt `disable_captcha` false. File này được ignore Git và **không đóng gói deploy**. Không đổi cấu hình production chỉ để test local. Hồ sơ local đã kiểm 48 case, login/register/forgot không widget khi override hợp lệ, CSRF vẫn từ chối request sai.

### Route và lỗi HTTP

Audit 26/10 local đã sửa bootstrap phụ thuộc DOCUMENT_ROOT, mount redirect/asset/link, nhiều route legacy và trang lỗi. Đã probe 72 URL guest/admin và 34 endpoint GET; không phải nghiệm thu mọi thao tác ghi.

Local missing/private route từng xác minh HTTP 404/403 kèm link home đúng mount. Truy cập trực tiếp `/error-404.html` trên production từng trả **HTTP 200 với nội dung 404**. Hai trường hợp khác nhau; không dùng trang 404 tĩnh làm bằng chứng status 404 của máy chủ.

## 3. Database và migration

`database/schema.sql` là schema nền, không thay mọi migration mới. Không import `*.sql` cũ đè DB đang hoạt động, không xóa bảng tiền/checkout để rollback. SQL dump, dữ liệu khách, seed và migration không phải “note thừa” để xóa trong đợt này.

Nhóm dependency cần đối chiếu metadata trước khi áp dụng:

| Nhóm | File/mốc cần tra trong `backend/migrations` |
| --- | --- |
| Auth | `20261007_auth_security_sessions.sql` |
| Tiền/checkout | `20261007_financial_invoices_hardening.sql`, `20261007_vps_checkout.sql` |
| Demo/đối soát | `20261007_vps_demo.sql`, `20261007_vps_reconciliation.sql` |
| Chat/ca/bot | `20261010_support_chat_visits.sql`, `20261013_meow_admin_chat.sql`, `20261013_meow_bot_account.sql`, `20261013_support_ai_duty.sql` |
| Tài chính AI | `20261013_ai_finance.sql`, sau mapping/ca/checkout cần thiết |
| Profile/catalog/workflow | `20261013_profile_gate_public_profile.sql`, `20261013_vps_local_catalog.sql`, `20261013_vps_order_workflow.sql` |
| Bộ nhớ riêng | `20261014_ai_private_memory_jobs.sql`, additive |

Không lấy bảng này làm lệnh chạy toàn bộ theo ngày: schema có thể đã chứa một phần. MariaDB DDL không hoàn tác như transaction DML. Migration tiền cần preflight kiểu/precision/FK/unique/engine và dữ liệu hiện hữu; fail-closed khi dữ liệu không hợp lệ. Mốc “local chưa áp migration” trong note 07/10 là lịch sử, không suy là trạng thái DB hôm nay.

### Ứng viên quản lý dịch vụ 31/10, chưa deploy

1. Backup source/DB và so manifest với production; chỉ lấy các thay đổi quản lý dịch vụ, không gom toàn bộ dirty worktree. Kiểm tra `users`, `log_balance`, `purchased_hosting` là InnoDB và dependency checkout hiện hữu. Không tự chuyển engine khi chưa đánh giá bảng thật.
2. Áp riêng `backend/migrations/20261031_service_management.sql` sau khi được duyệt: thêm `hosting_operations` và `service_mail_outbox`, không sửa tiền/ngày hạn/dịch vụ cũ. Thiếu bảng hoặc engine không phù hợp thì Hosting mutation bị chặn trước khi gọi provider. Migration này chưa được áp vào DB local/production trong lượt sửa.
3. Phát hành đồng bộ controller khách/admin, `service_management.php`, `hosting_management.php`, các adapter liên quan, trang dashboard/history và `assets/js/service-intents.js`. Không phát hành helper JS mà thiếu status endpoint hoặc ngược lại; tránh dùng asset cache cũ khi nghiệm thu.
4. Kiểm tra scheduler CLI hiện có `backend/jobs/cron/vps/orders.php` và cấu hình SMTP. `vynx_vps_mail_tick()` xử lý thêm service outbox dù auto-approval đơn VPS tắt; khi SMTP disabled thì scheduler không gửi email. Không chạy tay worker trên production để thử, vì nó có thể duyệt đơn/gửi thư thật. Mail retry tối đa ba lần; chưa có bảo đảm exactly-once ở hệ thống SMTP nếu tiến trình chết sau khi SMTP đã nhận thư.
5. Kiểm tra trang/status readonly trước, rồi nghiệm thu đúng dịch vụ test đã được duyệt. Với Hosting `reserved/sending/review`, không xóa ledger, không đổi key để gọi lại và không hoàn tiền mù. Chưa có UI đối soát Hosting; cần quy trình đối chiếu provider/tiền có audit. Rollback code không được xóa hai bảng mới hoặc dữ liệu review đã phát sinh.

Chi tiết test đạt và browser VPS còn cần xác minh phiên nằm ở mục 8 của [KIEM_THU_VA_HAN_CHE.md](KIEM_THU_VA_HAN_CHE.md). Bản XAMPP `C:/xampp/htdocs/vynx_v1.1.0` chưa được ghi đè vì có khác biệt sẵn; không coi source release đã sửa là local/production đã được cập nhật.

## 4. Worker và cấu hình tích hợp

| Worker / tích hợp | Trạng thái ghi nhận và lưu ý |
| --- | --- |
| `VynxVpsOrderWorker` | CLI `backend/jobs/cron/vps/orders.php` mỗi phút đã cài, snapshot 29/10 Ready/result 0; chạy thật có thể duyệt đơn/gửi email |
| `VynxMeowMemoryWorker` | `scripts/process-meow-memory.php`, tối đa 10 job/lượt; đã cài mỗi phút ở release 14/10, không chạy chồng |
| AI finance worker | `scripts/process-meow-finance.php`; mốc ghi nhận chưa cài lịch, thiếu proof key, automation OFF |
| Job vòng đời VPS/Hosting | `backend/jobs/cron/vps/` và `hosting/`; cần xác minh lịch và provider, không mặc định mọi cron đều hoạt động |
| Bank legacy / webhook | `bank.php` và SePay cần cấu hình/xác thực; không cho hai luồng cùng ghi tiền thiếu chống trùng |
| SMTP | Dùng helper cấu hình thực `smtp_host`, port/TLS/user/status; lỗi mail không chứng minh lỗi settlement |
| Meow bridge | HTTPS/allowlist/Bearer, `VYNX_MEOW_API_URL`, `VYNX_MEOW_API_KEY` chỉ backend; capability không phải model test |
| OAuth / CAPTCHA / provider | Phụ thuộc key/domain/callback/CA/setting đúng; không gửi secret vào browser/tài liệu |

`scripts/install-vps-order-worker.ps1` có `-WhatIf`, kiểm tra task trùng tên/lệnh; không tự chạy nó trong cleanup. Không restart/kill toàn bộ PHP, MariaDB hoặc Caddy để giải quyết riêng một worker.

## 5. Quy trình release an toàn

1. Chốt phạm vi file/dependency và baseline production; giữ tìm kiếm, quyền và sửa song song đã có. Không copy nguyên file local khác hash lên server.
2. Backup source/config/DB ngoài webroot với ACL; thử candidate trên fixture/bản sao cô lập, diễn tập rollback và kiểm tra migration nếu có.
3. Cài chọn lọc đúng manifest; bảo toàn credential, AES/media, database và công tắc. Gói tài liệu/backup/test không tự đưa lên web public.
4. Đối chiếu hash và route, quyền từ chối, helper chỉ đọc và worker theo phạm vi; không tự tạo giao dịch/provider/model thật để smoke.
5. Lưu release/evidence/giới hạn; chỉ commit phần đã duyệt. Rollback code khác restore DB: dump cũ có thể mất giao dịch mới, không tự khôi phục đè.

Hash không thay backup; test fixture không thay diễn tập recovery. Không hạ code auth về bản không đọc hash mới. Tài khoản/role từ server phải được kiểm tra tại thời điểm thao tác, không giữ quyền theo token cũ vô thời hạn.

## 6. Lịch sử đã gộp, không phải trạng thái mọi file hôm nay

| Mốc | Kết quả được ghi nhận |
| --- | --- |
| 07/10 | Auth/checkout/migration và demo VPS đã deploy; các note progress “chưa deploy” ở checkpoint trước không còn là kết luận cuối |
| 14/10 | Catalog 6 gói, đơn/email worker, mapping bot, profile/role và tài chính có kiểm soát ở `ed6b305b`; tự duyệt tài chính không bật |
| 14/10 | Vynx `a6db8b9b` + Meow `f7dfc954`: RBAC/phòng riêng/memory; UI chat tiếp theo `a13aa01b` |
| 24/10 | Landing `b2917d25`, interactive bundle và polish `0b91064e`; hero WebGL, particles/card/footer, Pixel Magnet tương đương, selection và intro trong phạm vi frontend |
| 26/10 | Catalog/addon `43130362`, heading `e60da876`; không kéo theo nhóm P1 ứng viên khác chưa phát hành |
| 29/10 | Read-only Meow/Vynx `meow-readonly-20261029-31d85222-r1` / `vynx-meow-readonly-20261029-96e715a7-r2` |
| 29/10 | Grounding Meow/Vynx `meow-grounding-20261029-d9ee09b6-r1` / `vynx-grounding-20261029-0db60ef1` |
| 29/10 | Dashboard tháng + tình trạng `vynx-dashboard-20261029-e9a61c1e`; audit checkout sau đó chỉ thêm test/báo cáo |

Các deployment log 29/10 ghi chưa commit/push trong lượt đó. Không dùng bảng release để kết luận remote Git đã có mọi thay đổi. Có rollout đầu tự rollback vì smoke admin guest nhầm 200 thay vì 403; bản r2 sửa smoke, không nới quyền. Những lỗi công cụ triển khai cũ được giữ nguyên chi tiết ở archive, không lặp thành backlog runtime mới.

## 7. Evidence và backup cần biết

| Nội dung | Vị trí được ghi trong hồ sơ |
| --- | --- |
| Landing QA/ảnh/gói | `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration` |
| Route local | `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-review` |
| Dashboard release | `C:/Users/Meow/.codex/visualizations/2026/10/29/vynx-dashboard-release` |
| Order audit | `C:/Users/Meow/.codex/visualizations/2026/10/29/vynx-order-audit` |
| Vynx read-only deploy | `C:/Users/Meow/.codex/visualizations/2026/10/29/vynx-meow-readonly` |
| Azure backup/audit | `C:/Sites/VynxCloud-secrets/<release-id>` |
| Meow backup | `/var/backups/meow-ai/<release-id>`; grounding evidence riêng ở repo Meow |

Chỉ lấy minh chứng cần thiết đã ẩn danh cho PPT, không công khai gói rollback, env, dump SQL hoặc private memory. Bản archive note cleanup xem [NGUON_TAI_LIEU.md](NGUON_TAI_LIEU.md).

## 8. RAM, công cụ DB và lab

Lần đo 26/10 ghi máy Windows web khoảng 1GB RAM, áp lực pagefile. Đã dừng cụm phpMyAdmin riêng `VynxDatabaseAdmin` theo yêu cầu, **không dừng MariaDB/web**. Web/login 200 và truy vấn DB kiểm tra đạt sau thao tác. Pagefile dùng 1.013 → 925 MB, RAM trống khoảng 112MB ở lượt đo đó; không phải benchmark hoặc bảo đảm RAM hiện tại.

Link “Quản lý database” trỏ nội dung trang `/error-404.html` theo yêu cầu; file tĩnh trả 200 không là HTTP 404 thật. Pagefile là bộ nhớ dự phòng trên đĩa, không là trang/tính năng web. Không kết luận Meow gây hao RAM máy Azure vì Meow chạy riêng; không tắt antivirus/DB/pagefile để che thiếu RAM.

Windows/RDP lab chỉ có template/preview và 18/18 test offline trong hồ sơ: **chưa tạo VM tính phí, chưa adapter cấp user, chưa RDP thật**. Không dùng máy chứa source/DB làm máy bán cho khách. Dự toán SKU/giá/quota cũ không còn dùng làm giá hoặc capacity hiện hành; cần xác minh lại khi thật sự triển khai, ngân sách và giấy phép riêng trước khi cấp desktop khách.

## 9. Nguồn tham khảo cũ còn giữ ở root

`API_Documentation.md`: tham khảo Agency API lịch sử, controller/adapter runtime mới là nơi đối chiếu contract. `ROADMAP.md`: kế hoạch cũ, không tự trở thành chức năng/SLA đã triển khai. Các file cấu trúc root chỉ dẫn tới [kiến trúc](KIEN_TRUC_VA_NGHIEP_VU.md). Chi tiết note cũ đều có mapping và bản gốc byte-for-byte ngoài source.
