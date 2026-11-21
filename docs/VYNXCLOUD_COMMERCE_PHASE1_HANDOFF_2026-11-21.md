# VYNXCLOUD Commerce: bàn giao Giai đoạn 1

Ngày: 21/11/2026. Phạm vi: **VPS và Hosting**, không có sản phẩm Domain.

Đã bổ sung phản hồi chọn từng món, khung sản phẩm, Lưu/Xóa tại chỗ và đồng bộ giao diện Orders. Xem [checklist nghiệm thu khách/Admin](VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md). Chưa được người dùng nghiệm thu và chưa phát hành.

**Cập nhật 21/11/2026:** sau lượt bàn giao, người dùng đã cho phép commit/deploy, thêm 7 bảng và bật Phase 1. Khi ghép gói production phải giữ các hotfix đang có ở `.htaccess`, `scripts/windows-php-router.php` (tìm kiếm admin) và `frontend/pages/vps/index.php` (giao diện addon/theme). Không ghi đè toàn bộ ba file này bằng bản local cũ. Deployment manifest ghi rõ hash trước/sau và khác biệt runtime được giữ. Không seed dữ liệu fixture hoặc tự giả availability; Phase 2 chưa được phép thực hiện.

## 1. Source và môi trường đã xác minh

| Mục | Kết quả |
|---|---|
| Source thực hiện | `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` |
| Nhánh | `codex/vynx-catalog-release-20261026` |
| Commit nền | `a04612675e3e88f6b3ef0bf94e3c7644f0a0f9b5`, khớp commit audit |
| Staging được người dùng xác nhận | `http://100.118.136.32:8097`, `C:/Sites/VynxDemo` |
| Database staging đọc metadata | `vynx_demo_midterm_20261120`: 62 bảng |
| SHA-256 metadata schema | `a983effa0b52125b9218eb5502fd98730123682c1ab378fd10c4e4e160f14546` |
| Production | Không triển khai code/migration; không sửa dữ liệu, cấu hình hoặc dịch vụ |

Metadata staging lấy từ `information_schema.TABLES`, `COLUMNS`, `STATISTICS`, không lấy hàng dữ liệu khách hoặc secret. Bản ghi quan sát: `2026-11-21 16:26:27 UTC`. Không suy staging từ DB local hoặc source LittleCloud MVC.

Staging chưa có Cart/Orders tổng quát tương đương. `hosting_demo_orders` là biên nhận của luồng Hosting; `vps_order_queue` là hàng chờ cấp VPS; `tbl_invoices` là hóa đơn dịch vụ; `invoices` là biên nhận nạp ví. Không dùng các bảng này để thay cho Order nhiều dòng sản phẩm.

Các cột thực sự đọc trong adapter đã đối chiếu metadata: `users.id/level/banned/chietkhau`, `hosting_packages.id/name/package_name/price/status/whm_id/disk_quota/bandwidth_limit`, `whm_info.id/status`, `purchased_hosting.domain_name/status`, catalog VPS local. Các bảng ứng dụng liên quan đều InnoDB; `tb_pusher` MyISAM không được Commerce sử dụng.

## 2. Kiến trúc đã triển khai

```mermaid
flowchart TD
    A[Trang cấu hình VPS / Hosting] --> B[Add to Cart]
    A --> C[Buy Now: giỏ riêng một dòng]
    B --> D[commerce_carts + commerce_cart_items]
    C --> D
    D --> E[POST quote: catalog + cấu hình + nguồn cấp có hạn dùng]
    E --> F{Mọi món được chọn đều available?}
    F -- Không --> G[Chặn checkout; bỏ chọn hoặc đăng ký chờ riêng]
    F -- Có --> H[POST checkout: CSRF + ownership + revision + reprice]
    H --> I[Transaction: khóa giỏ / kiểm replay và supply]
    I --> J[Order + Order Items snapshot + audit event]
    J --> K[Xóa đúng dòng đã chọn, giữ phần còn lại trong giỏ]
    J --> L[Khách xem lịch sử / chi tiết]
    J --> M[Admin xem / xác nhận / ghi chú / hủy]
    J -. Không gọi ở Giai đoạn 1 .-> N[Ví / SePay / cấp dịch vụ hiện có]
```

`VynxCommerce` tái sử dụng wrapper `DB::transaction()` và prepared statements hiện có. `commerce_catalog.php` tái sử dụng `TdhostAPI`/adapter catalog VPS, bảng Hosting và thiết lập giá hiện hành. Không viết lại Wallet/Billing/Provisioning; không gọi `RemoveCredits`, `PlusCredits`, `vps_checkout_prepare`, `createOrder`, WHM create hoặc enqueue cấp phát.

**Ba trạng thái riêng:** `order_status=pending`, `payment_status=unpaid`, `fulfillment_status=not_started` khi tạo đơn. Admin xác nhận chỉ đổi trạng thái đơn thành `confirmed`, không biến đơn thành paid hoặc bắt đầu cấp phát.

## 3. Chính sách giỏ, báo giá và nguồn cấp

| Chính sách | Cách thực hiện |
|---|---|
| Phạm vi | Chỉ `vps`, `hosting`; mọi loại `domain` bị từ chối |
| Domain Hosting | Tên miền khách đã sở hữu, chuẩn hóa lowercase và kiểm cú pháp; không đăng ký tên miền |
| Cấu hình | Allowlist trường; không lưu root password/API key vào giỏ hoặc snapshot |
| Số lượng | VPS 1–20 mỗi dòng; Hosting đúng 1/domain; không trùng domain trong cùng giỏ |
| Giới hạn | Tối đa 30 dòng/giỏ; 20 giỏ Buy Now còn sản phẩm trong 24 giờ mỗi tài khoản |
| Chu kỳ VPS | 1, 2, 3, 6, 12, 24, 36 tháng; phải có giá ở nguồn catalog |
| Chu kỳ Hosting | 1, 3, 6, 9, 12 tháng |
| Giá VPS | Giá chu kỳ + margin + addon theo quy tắc hiện có; disk addon tính từng phần 10 GB; làm tròn lên VND |
| Giá Hosting | Giá tháng × tháng, chiết khấu tài khoản ở live; mode Hosting demo không áp chiết khấu, giống luồng hiện tại |
| Coupon | Chưa áp coupon vào giỏ. UI yêu cầu xóa mã hoặc dùng luồng mua trực tiếp cũ; không giữ lượt coupon |
| Báo giá | Lưu ở server, hash nội dung + revision; có hiệu lực tối đa 5 phút |
| Nguồn cấp | Quan sát có bằng chứng, người xác minh, capacity và TTL tối đa 5 phút; thiếu/hết hạn là `unknown` |
| Checkout | Chọn từng món hoặc tất cả; mọi món được chọn phải available. Kiểm lại giá, OS, Hosting/domain/máy chủ và nguồn cấp cho tập đã chọn; giữ món không chọn trong giỏ |
| Giữ chỗ | Không có reservation hoặc giữ tài nguyên trong Giai đoạn 1 |
| Order | Hạn 30 phút; UI suy trạng thái hết hạn từ `expires_at`, admin không xác nhận/hủy/ghi chú đơn hết hạn |

`status=1` của gói chỉ có nghĩa bật danh mục, **không chứng minh còn tài nguyên**. `commerce_supply` không được tự điền available từ status gói. Công cụ CLI ghi nhận xác minh thủ công chỉ dùng DB test/staging tách riêng; người vận hành phải có bằng chứng thực, không dùng capacity fixture cho bán thật. Mapping nguồn cấp, API kiểm capacity và hợp đồng reservation live còn **chưa xác minh**.

Adapter VPS bổ sung tham số `$fresh=false` vào `getProducts()` và `getOsList()`. Commerce dùng `true` để không fallback cache cũ khi API lỗi. Caller cũ không đổi hành vi. OS sửa trong giỏ là danh sách do backend lấy từ nguồn hiện tại, không phải giá trị trình duyệt tự quyết định hợp lệ.

## 4. Bảo vệ tính đúng và quyền

| Rủi ro | Bảo vệ |
|---|---|
| Sửa giá/owner/trạng thái từ frontend | Giá đọc lại tại server; identity lấy từ session; không nhận paid/fulfilled từ input |
| Hai tab sửa giỏ | Khóa hàng giỏ và so `revision`; stale request trả HTTP 409 |
| Checkout lặp / mất phản hồi | UNIQUE `(user_id,checkout_key)` lưu bền; replay kiểm cả hash request, kể cả sau khi giỏ đã dọn |
| Thay key để checkout cùng giỏ đồng thời | Giỏ bị khóa và tăng revision sau lần tạo đầu; request sau không tạo đơn thứ hai |
| Xem đơn/giỏ người khác | SELECT ràng buộc `user_id`; public ID ngẫu nhiên không thay kiểm quyền; trả 404 |
| Admin/Staff/AI | Admin toàn quyền; SP-Admin `orders.view/write`; Staff chỉ `orders.view`; member/AI không có quyền quản trị đơn |
| CSRF | Mọi API POST cần session CSRF so `hash_equals` |
| Lỗi SQL cuối checkout | Cùng transaction Order/items/event/dọn giỏ; rollback hoàn tác toàn bộ |
| Snapshot bị thay bởi catalog | Order detail chỉ đọc `commerce_order_items.snapshot_json`; không JOIN catalog để ghi đè lịch sử |
| HTML/XSS | Template dùng `htmlspecialchars`; JS dùng `textContent`/`Option`, không render input thành HTML |
| Bật module khi thiếu bảng | Runtime kiểm đủ 7 bảng InnoDB, trả 503 trước xử lý giỏ; cờ mặc định tắt |

Ghi chú xử lý của admin xuất hiện trong lịch sử khách hàng, UI đã nêu rõ. Không nhập secret hoặc ghi chú nội bộ nhạy cảm vào ô này.

## 5. Database và migration

Migration: `backend/migrations/20261121_commerce_phase1.sql`, chỉ `CREATE TABLE IF NOT EXISTS`, utf8mb4/InnoDB.

| Bảng mới | Vai trò |
|---|---|
| `commerce_carts` | Giỏ chính/giỏ Buy Now, revision, báo giá server và thời điểm báo giá |
| `commerce_cart_items` | Loại/ID sản phẩm, cấu hình allowlist, chu kỳ, số lượng |
| `commerce_orders` | Chủ đơn, mã công khai, idempotency, tổng, ba trạng thái, hạn đơn |
| `commerce_order_items` | Snapshot bất biến qua API, đơn giá, số lượng, tổng dòng |
| `commerce_order_events` | Lịch sử tạo/xác nhận/ghi chú/hủy và actor |
| `commerce_supply` | Quan sát nguồn cấp có bằng chứng và TTL, không phải reservation |
| `commerce_waitlist` | Đăng ký chờ riêng theo tài khoản/gói, không thu tiền |

Không tạo Payments, Payment Events, Fulfillments, Refunds hoặc Reservations ở đợt này. Không thay schema hoặc dữ liệu bảng cũ, không backfill hóa đơn cũ thành Order giả.

`scripts/commerce-schema.php`: dry-run mặc định, kiểm bảng tương đương, engine, danh sách cột, kiểu dữ liệu trọng yếu và khóa UNIQUE/PRIMARY. Từ chối trạng thái migration dở dang hoặc schema khác, không âm thầm sửa. `--apply` chỉ cho tên DB `vynx_test_*`/`vynx_staging_*` trên loopback; không đọc config web. Không cho áp trực tiếp vào staging trình bày hiện hữu hoặc production.

DDL MySQL/MariaDB có implicit commit. Nếu migration bị ngắt, giữ feature tắt và audit phần đã tạo; **không coi transaction PHP là cơ chế rollback DDL**. Không tự drop bảng để chạy lại.

## 6. API và giao diện

Tất cả action dưới đây dùng `POST /model/commerce`, session + CSRF. JSON trả `status`, `data` hoặc `msg`; 400 input sai, 401 thiếu login, 403 thiếu quyền/CSRF, 404 không thuộc owner/module tắt, 409 xung đột, 429 quá giỏ nháp, 503 thiếu schema/lỗi hạ tầng.

| Action | Input chính | Kết quả |
|---|---|---|
| `cart` | `cart_id` tùy chọn | Giỏ chính hoặc giỏ thuộc owner |
| `add` | cart_id, revision, product_kind/id, months, quantity, cấu hình | Thêm một dòng, tăng revision |
| `update` | như add + item_id | Sửa cấu hình/chu kỳ/số lượng, tăng revision |
| `remove` | cart_id, revision, item_id | Xóa dòng thuộc giỏ |
| `buy_now` | lựa chọn một sản phẩm | Giỏ riêng để xem lại; bước tạo Order vẫn dùng checkout chung |
| `quote` | cart_id, revision, selection_json | Giá/availability từng dòng; tổng/hash cho các ID đã chọn, dữ liệu dòng còn lại chỉ phục vụ hiển thị |
| `checkout` | cart_id, revision, quote_hash, checkout_key, accept_policies=1, selection_json | public_id đơn mới hoặc replay; chỉ xóa các dòng đã đưa vào Order |
| `waitlist` | lựa chọn sản phẩm hợp lệ | Đăng ký chờ riêng, không tạo đơn/thu tiền |
| `manage` | public_id, revision, operation, note | Admin confirm/cancel/note; không thu tiền/cấp phát |

| Route | Giao diện |
|---|---|
| `/customer/cart?cart=ID` | Giỏ chính hoặc Buy Now riêng |
| `/customer/orders` | Lịch sử đơn, 20 đơn/trang |
| `/customer/orders/{public_id}` | Snapshot và lịch sử xử lý |
| `/cpanel/orders` | Danh sách đơn + 50 đăng ký chờ gần nhất |
| `/cpanel/orders/{public_id}` | Chi tiết và thao tác quản trị theo quyền |

Trang VPS/Hosting có nút Thêm vào giỏ/Đặt ngay bên cạnh mua trực tiếp cũ khi flag bật. Không xóa hoặc đổi cơ chế thanh toán cũ. Menu khách/admin và cả Apache/PHP dev router đã có route.

**Giỏ ít/nhiều hàng:** desktop dùng danh sách + tổng đơn sticky bên phải; mobile một cột, tổng tiền cũng có ở đầu danh sách. Mỗi dòng có khung riêng, số thứ tự, loại dịch vụ, tên/cấu hình tóm tắt/chu kỳ/số lượng/giá; cấu hình chi tiết thu gọn. Trên 5 dòng có mở thêm; món được chọn bị blocked trong nhóm ẩn sẽ tự mở để khách thấy lý do. Tổng tính mọi dòng được chọn kể cả trong nhóm thu gọn, không tính món bỏ chọn. Lưu/Xóa không reload document; giữ phần đang mở, chính sách, vị trí cuộn khi lưu và bản nháp dòng khác. Cấu hình chưa lưu ở một dòng được chọn sẽ chặn tạo đơn.

`selection_json` là JSON list ID dòng giỏ, không phải ID sản phẩm. Server chuẩn hóa, từ chối ID trùng/sai/thuộc giỏ khác, ràng buộc tập lựa chọn vào quote/request hash và chỉ xóa đúng dòng đó sau COMMIT. Quote cho danh sách rỗng trả tổng 0/available=false, checkout rỗng bị 400. Caller cũ không truyền selection vẫn tương thích nghĩa chọn toàn giỏ. Không có migration mới cho tính năng này.

## 7. Kết quả kiểm thử

| Bộ test | Kết quả đã chạy | Nội dung |
|---|---|---|
| `tests/commerce.php` | 53/53 | Cart CRUD, đa cấu hình/chu kỳ, chọn một phần, ràng buộc selection, giữ dòng không chọn, giá đổi, hết hàng/maintenance/unknown/TTL, Buy Now, replay, ownership, RBAC, rollback, hai process checkout đồng thời, migration/types/unique |
| `tests/checkout-http.php --demo --commerce-only --commerce-browser` | 33/33 mục: 31 HTTP/CLI + browser batch + invariant sau browser | Session, CSRF, giá catalog/addons/kỳ 12 tháng, Order, chọn một phần, admin, IDOR, flag, OS/domain, WHM maintenance, dry-run; browser kiểm thao tác, giữ trạng thái và responsive |
| `tests/sepay-security.php` | 18/18 | Baseline webhook/parser/signature |
| `tests/vps-checkout.php` | 41/41 | Baseline tiền, ledger, idempotency, concurrency/rollback |
| `tests/vps-order-workflow.php` | 22/22 | Baseline cấp VPS, quyền và mail mock |
| `tests/checkout-http.php --demo --hosting-demo` | 13/13 | Mua/quản lý Hosting cũ trong fixture |
| `tests/checkout-http.php` | 23/23 | Controller VPS cũ qua adapter provider mock, mua/gia hạn/nâng cấp và quyền |

Browser: sáng/tối, 320/390/768/1440px; giỏ một sản phẩm và giỏ 7 cấu hình/13 dịch vụ; Lưu/Xóa không thêm document request, giữ cuộn/chính sách/phần mở/bản nháp; chọn một phần giữ hàng còn lại; tổng khớp lựa chọn cuối; Orders cùng sidebar và màu foreground với trang tài khoản. Đã kiểm VPS, Hosting, Cart, Orders/Detail và Admin. Screenshot ngoài repo: `%TEMP%/vynx-commerce-browser`; đã xem ảnh thật. Layout được kiểm sau khi transition breakpoint đã ổn định, không che lỗi tràn ngang bằng overflow:hidden.

HTTP suite so trước/sau `users.money/total_money/wallet`, `log_balance`, `invoices`, `tbl_invoices`, `tbl_cloudvps`, `purchased_hosting`, provider call counter và mailbox fixture: **không đổi do luồng Commerce**. Toàn bộ kiểm thử dùng DB ngẫu nhiên riêng rồi dọn đúng DB đó; không gửi mail, gọi model, webhook SePay hoặc tạo VPS/Hosting thật.

## 8. Danh sách file

| Nhóm | File mới |
|---|---|
| Backend | `backend/services/commerce.php`, `commerce_catalog.php`; `backend/controllers/client/commerce.php` |
| Schema/công cụ | `backend/migrations/20261121_commerce_phase1.sql`; `scripts/commerce-schema.php`, `commerce-supply.php`, `preview-commerce.ps1` |
| View | `frontend/pages/account/commerce.php`, `frontend/pages/admin/commerce.php`; `frontend/components/commerce-order.php`, `commerce-product.php` |
| Asset | `frontend/public/assets/css/commerce.css`; `frontend/public/assets/js/commerce.js`, `commerce-product.js` |
| Test/tài liệu | `tests/commerce.php`, `commerce-browser.cjs`, `commerce-preview-smoke.cjs`, `tests/fixtures/checkout/commerce-checks.php`; báo cáo bàn giao và `docs/VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md` |

File có sẵn đã sửa: `.htaccess`, `scripts/windows-php-router.php`, `backend/services/admin_permissions.php`, `backend/services/vps_api.php`, `frontend/layouts/account/menu.php`, `frontend/layouts/admin/sidebar.php`, `frontend/layouts/app/header.php`, `frontend/pages/vps/index.php`, `frontend/pages/hosting/order.php`, `tests/checkout-http.php`, `tests/fixtures/checkout/router.php`, tài liệu audit/kế hoạch. Không sửa MEOW-AI, callback SePay, controller thu ví/cấp dịch vụ cũ hoặc config có secret.

## 9. Chạy local và staging an toàn

Chạy từ source ở mục 1. Dùng PHP/MariaDB/Node hiện có, không cần cài package mới.

```powershell
C:/xampp/php/php.exe -d disable_functions=curl_init,curl_exec,mail tests/commerce.php
C:/xampp/php/php.exe tests/checkout-http.php --demo --commerce-only
# Trỏ biến này tới module Playwright đã cài trên máy nếu không resolve được tên package.
$env:VYNX_PLAYWRIGHT_MODULE='DUONG_DAN_MODULE_PLAYWRIGHT_HIEN_CO'
C:/xampp/php/php.exe tests/checkout-http.php --demo --commerce-only --commerce-browser
```

Mở môi trường local tách riêng có server loopback:

```powershell
./scripts/preview-commerce.ps1
# Script in PREVIEW_URL và RUN_DIRECTORY. Không dùng tài khoản khách thật.
# Khách: checkout-demo-9 ; Admin: checkout-demo-8 ; mật khẩu fixture: Test-only-login-123!
./scripts/preview-commerce.ps1 -Stop -RunDirectory 'RUN_DIRECTORY_DA_IN_RA'
```

Preview chạy đúng source mới trong bản sao tạm, DB `vynx_test_http_<random>`, session riêng, mail mock, provider demo. Chỉ preview tự làm mới bằng chứng capacity **fixture**; không có Commerce worker production. Stop tạo cờ cho runner đóng server và tự dọn DB/thư mục của chính nó. Không kill MariaDB/PHP hoặc xóa DB khác.

Phiên local được mở khi bàn giao: `http://127.0.0.1:54969/login`. Đây là URL tạm trên máy này, không phải staging Tailscale hoặc web chính. Bộ test đã dùng giỏ 7 cấu hình/13 dịch vụ để kiểm cách bố trí nhiều hàng; giỏ hiện tại giữ nguyên những thay đổi người dùng đang thử, không tự seed lại. Thư mục log: `C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-d0b3e4a0d7684a86`. Đã chạy thử start/stop một phiên khác và xác minh runner tự dọn đúng DB của phiên đó.

```powershell
./scripts/preview-commerce.ps1 -Stop -RunDirectory 'C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-d0b3e4a0d7684a86'
```

Staging riêng cho nghiệm thu: tạo bản sao ứng dụng và **DB mới tên `vynx_staging_commerce_*`**, provider demo/mock, tắt bank/SePay/SMTP outbound/MEOW jobs ở bản sao; không đổi cấu hình staging trình bày hiện hữu. Cấu hình DB/credentials ở server qua kênh riêng, không đưa vào repo/chat.

```powershell
php scripts/commerce-schema.php --database=vynx_staging_commerce_acceptance
php scripts/commerce-schema.php --database=vynx_staging_commerce_acceptance --apply
```

Thông tin kết nối CLI lấy từ `VYNX_TEST_DB_USER`/`VYNX_TEST_DB_PASSWORD`, host loopback. Không truyền mật khẩu bằng tham số dòng lệnh. Chỉ sau khi preflight đạt mới bật option `commerce_phase1_enabled=1` trong DB bản thử; không tự bật production.

Nguồn thử có thể dùng công cụ sau với mã gói/admin đúng DB bản thử. `evidence` không chứa secret. Với môi trường không phải fixture, **không dùng ví dụ này làm chứng cứ còn hàng**:

```powershell
php scripts/commerce-supply.php --database=vynx_staging_commerce_acceptance --kind=vps --product=900001 --availability=available --capacity=10 --admin-id=8 --ttl=300 --evidence="Nguon thu rieng da duoc nguoi van hanh kiem tra" --apply
```

Để chạy API nhà cung cấp thật cần phê duyệt/môi trường sandbox riêng. Kết quả mock hiện tại **không phải nghiệm thu API live**, không chứng minh còn đủ tài nguyên ngoài hệ thống.

## 10. Rollback và phát hành production sau này

1. Tắt `commerce_phase1_enabled` tại đúng DB môi trường đã triển khai; dừng nhận giỏ/đơn Commerce mới. Không tác động SePay hoặc worker dịch vụ khác.
2. Giữ cả 7 bảng và lịch sử mới; không DROP, không hoàn tiền vì Giai đoạn 1 không thu tiền. Luồng mua cũ vẫn tồn tại.
3. Khôi phục bộ file runtime đã backup nếu cần, giữ config/DB của môi trường. Không dùng `reset --hard`, không restore dump đè dữ liệu vừa phát sinh.
4. Khi migration dở dang, giữ flag OFF, lưu metadata hiện trạng và xử lý theo preflight. DDL không rollback bằng transaction ứng dụng.
5. Chỉ lập gói production sau nghiệm thu và yêu cầu riêng: backup, đối chiếu runtime/schema mới nhất, chạy lại toàn bộ tests trên staging, có kế hoạch expand/rollback. Công cụ CLI hiện **cố ý không cho migrate DB production**; không bỏ guard để deploy lén.

## 11. PHP CLI Worker cho các giai đoạn sau

Chưa cài/khởi chạy worker Commerce ở Giai đoạn 1. Thiết kế đề xuất: queue DB InnoDB + outbox, CLI chạy bằng Windows Task Scheduler/service account riêng trên Azure hiện tại; AWS/Linux có thể dùng systemd. Có lease hết hạn, heartbeat và batch giới hạn, không dùng request trình duyệt để chạy công việc nền dài.

Mỗi job có idempotency theo order item/unit; claim job trong transaction ngắn rồi thả khóa trước khi gọi mạng; không giữ transaction SQL khi chờ provider. Nhận receipt hợp lệ mới chốt kết quả. Timeout sau dispatch đưa `review`, không tự retry mù. Retry chỉ cho lỗi chắc chắn chưa tạo tài nguyên; số lượt/backoff hữu hạn. Log loại bỏ secret; alert job kẹt và có nút đối soát theo quyền.

Payment/SePay inbox, ledger và outbox phải chốt nguyên tử trước fulfillment. Paid không đồng nghĩa fulfilled. Worker không lấy quyền từ lời bot; backend kiểm lại actor, Order, payment, giá và availability trước thao tác. Đây là thiết kế cho Giai đoạn 2/3, chưa phải chức năng đã chạy.

## 12. Giới hạn và bước nghiệm thu

Thanh toán trực tiếp, thanh toán Order bằng ví, chuyển luồng mua cũ sang Order-first, fulfillment/retry, reservation và preorder trả trước **chưa triển khai**, đúng giới hạn Giai đoạn 1. Giao dịch mua cũ vẫn đi workflow cũ, chưa tự sinh Commerce Order.

Waitlist mới chỉ đăng ký và cho admin xem; chưa có thông báo có hàng, hủy/điều phối danh sách hay tự chuyển thành đơn. Hiển thị hết hạn Order được tính khi đọc; chưa có job materialize trạng thái `expired` hoặc dọn giỏ nháp. Chưa có limiter chung theo tài khoản cho mọi request; chỉ giới hạn kích thước giỏ/nháp và bảo vệ sẵn có của ứng dụng. Giá VPS hiện đối chiếu công thức legacy trong adapter Commerce; nếu đổi chính sách giá phải cập nhật và kiểm hồi quy cả hai đường.

**Chưa commit/push/deploy Giai đoạn 1. Chưa chỉnh DB staging trình bày hoặc production. Chưa chuyển sang Giai đoạn 2.** Người dùng nghiệm thu trên bản thử trước khi quyết định bước tiếp.
