# VYNXCLOUD: Chế độ kinh doanh, quản trị dịch vụ và điều hướng Console

Ngày: 24/11/2026. Trạng thái: đã kiểm thử, commit, push nhánh phát hành và deploy chọn lọc 34 file runtime. Chi tiết xác minh ở mục 8. Không bật nhận tiền thật trong đợt này.

## 1. Source và giới hạn

- Source Vynx: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.
- Repository: `EmBeHocCode/vynx`; nhánh `codex/vynx-catalog-release-20261026`.
- Baseline: `06047ad8`, tiếp sau runtime `02f934b7`.
- Không dùng LittleCloud MVC làm nền tảng thay thế. Không thêm sản phẩm Domain.
- Không xóa, tạo lại hoặc chuyển đổi hàng loạt sản phẩm hiện hữu; không sửa tài chính, tài khoản hoặc dịch vụ production.

## 2. Những gì đã làm

### 2.1. Hai chế độ kinh doanh

Admin mở **Quản lý dịch vụ → Chế độ kinh doanh**, đường dẫn `/cpanel/services/mode`.

| Chế độ | Cách hoạt động |
| --- | --- |
| Demo đồ án (`project`) | Đọc các gói đang bật trong database. Admin thêm/sửa gói qua Cpanel. Đơn đã thanh toán đi qua worker để tạo bản ghi dịch vụ nội bộ; không tạo máy hoặc tài khoản Hosting tại NCC. |
| Nhà cung cấp (`provider`) | VPS dùng kết quả kết nối NCC hiện hành; Hosting đối chiếu gói WHM với catalog có giá trong database. Không dùng cache cũ hoặc gói đồ án để thay thế khi NCC lỗi. |
| Chưa lưu lựa chọn | Kế thừa cấu hình cũ để không tự thay đổi website khi chỉ cập nhật source. |

Đổi chế độ yêu cầu quyền `system.write`, CSRF, xác nhận và kiểm tra lại quyền trong transaction. Hệ thống ghi log thay đổi. Khi còn đơn giữ cọc hoặc QR đặt trước chưa hết hạn, hệ thống chặn đổi chế độ để tránh kẹt khoản tiền đang xử lý.

Chế độ catalog **không phải** công tắc bật nhận tiền. Không tự bật Wallet, QR, SePay hoặc đổi secret. QR vẫn dùng endpoint hiện có: `/api/sepay/webhook`.

### 2.2. Tương thích đặt hàng và thanh toán

- Backend vẫn kiểm tra gói còn bán, giá, cấu hình và domain Hosting; chế độ đồ án bỏ yêu cầu bằng chứng tài nguyên bên ngoài, không bỏ kiểm tra đầu vào.
- Snapshot đơn mới lưu `sales_mode`. Đơn chưa thanh toán bị chặn nếu chế độ hiện tại khác snapshot; khách cần tạo đơn mới, không bị trừ tiền trong lần bị chặn đó.
- Đơn đã thanh toán giữ cách cấp dịch vụ theo snapshot, không tự biến đơn nội bộ thành yêu cầu tạo máy thật khi Admin đổi chế độ.
- Cấp VPS nội bộ lưu đầy đủ CPU/RAM/Disk của gói cơ sở cộng phần khách nâng thêm. Không viết lại thông số của các dịch vụ cũ.
- Đặt trước trong chế độ đồ án dùng gói nội bộ đang hoạt động để kiểm tra lần trả phần còn lại, không đòi bằng chứng NCC đã hết hạn.
- Môi trường presentation không hiển thị QR đơn hàng nếu webhook còn bị khóa. Chỉ quản trị cấu hình server mới có thể cho phép bằng `VYNX_PROJECT_PAYMENTS_ENABLED === true` cùng `VYNX_PUBLIC_PROJECT_MODE`; đợt này không bật cấu hình này trên server.

### 2.3. Cpanel quản lý Hosting và VPS

Sidebar gộp **Quản lý dịch vụ**, bên trong có **Chế độ kinh doanh**, **Hosting**, **VPS**. Các trang quản lý hiện hữu được giữ lại.

| Mục | Đường dẫn | Phạm vi sửa |
| --- | --- | --- |
| Thêm gói VPS | `/cpanel/vps/plan/add` | Tạo gói nội bộ với mã server cấp; không ghi đè mã đang có. |
| Sửa gói VPS | `/cpanel/vps/plan/edit/{id}` | Gói nội bộ: tên, giá, CPU, RAM, Disk, hiển thị. Gói NCC: chỉ bật/tắt hiển thị, thông số chỉ đọc. |
| Sửa VPS đã mua | `/cpanel/vps/history/edit/{id}` | VPS nội bộ: IP dải tài liệu, cấu hình, trạng thái, hạn; đồng bộ allocation. Không đổi chủ sở hữu, gói đã mua, provider, mật khẩu, ví hoặc hóa đơn. |
| Hồ sơ VPS NCC | Cùng trang sửa VPS đã mua | Thông số máy chỉ đọc. Đổi hạn theo dõi cần thêm quyền `finance.write` và xác nhận; không gọi NCC khi lưu, nhưng hạn mới có thể ảnh hưởng job hết hạn của website. |
| Gói Hosting | `/cpanel/hosting/package`, `/cpanel/hosting/package/edit/{id}` | Trong chế độ đồ án, thêm/sửa ghi database thay vì gọi WHM. Mã gói cũ giữ nguyên. |

Các thao tác mới có kiểm quyền server, CSRF, transaction và audit. VPS có fingerprint kiểm tra phiên bản để phát hiện dữ liệu đã bị sửa ở tab khác. Audit không ghi mật khẩu hoặc credential.

### 2.4. Điều hướng Console

`account-navigation.js` mở rộng cơ chế điều hướng đang có từ nhóm Tài khoản sang các route Console đã kiểm tra. Khi chuyển mục, giữ shell/sidebar và chỉ thay nội dung `.pc-container`; không cache riêng dữ liệu khách.

- Bắt link submenu ở capture phase để không bị handler cũ chặn mất điều hướng mềm.
- Chờ stylesheet sẵn sàng trước khi đổi nội dung; giữ giao diện cũ trong lúc tải để tránh chớp màu.
- Hủy request lỗi thời, giữ đích bấm mới nhất; hỗ trợ Back/Forward và đóng sidebar trên mobile.
- Dọn timer, listener và khởi tạo lại script của từng trang khi cần.
- Kiểm owner, CSRF, legal gate và chế độ. Khi phiên/quyền/ngữ cảnh không còn phù hợp, fallback sang điều hướng đầy đủ để không dùng sai nội dung.

Lần đầu mở một mục vẫn cần request mạng. Mục tiêu đã kiểm thử là không reload cả trang và không mất shell, không phải cam kết mọi request có độ trễ bằng không. Cpanel không được chuyển sang điều hướng mềm trong đợt này.

## 3. Database và worker

Không có migration mới cho đợt thay đổi này. Dùng khóa `options.sales_mode` và JSON snapshot hiện hữu. Các bảng Commerce/Payment/Preorder/Fulfillment và cột catalog nội bộ đã có từ các đợt trước vẫn là điều kiện cần; phải kiểm tra schema đích trước khi triển khai, không suy ra từ database local.

Worker đồ án có chế độ chạy riêng, một lượt xử lý:

```powershell
php scripts/process-commerce.php --root=<thu-muc-Vynx-da-trien-khai> --approved-project
```

Lệnh này có tác động xử lý đơn/hậu thanh toán; chỉ chạy trên môi trường được phép, sau khi cấu hình và schema đã được nghiệm thu. Script yêu cầu `sales_mode=project`. Nó không tự cài lịch chạy. Worker thật vẫn cần `--approved-live` và các điều kiện duyệt live hiện có. Không cài hoặc chạy worker trên production trong đợt này.

## 4. Kiểm thử

Các bài kiểm thử dùng database fixture riêng và adapter giả lập; không chuyển tiền, gửi mail thật hoặc cấp VPS/Hosting thật.

| Bộ kiểm thử | Kết quả |
| --- | --- |
| `tests/commerce.php` | 67/67 |
| `tests/commerce-payment.php` | 56/56 |
| `tests/commerce-preorder.php` | 25/25 |
| `tests/commerce-golive.php` | 47/47 |
| `tests/sales-mode.php` | 17/17 |
| `tests/admin-vps-security.php` | Tất cả assertion đạt |
| `tests/hosting-demo.php` | `HOSTING_DEMO_PASS` |
| `tests/vps-demo-config.php` | 11/11 |
| `tests/checkout-http.php --demo --golive-only` | 114/114; gồm ba ca giữ bộ lọc Hosting sau đối chiếu production |
| `tests/console-sidebar-browser.cjs` | 81/81 |
| `tests/direct-purchase-browser.cjs` | 95/95 |
| Kiểm tra cú pháp PHP các file thay đổi, JavaScript và `git diff --check` | Đạt |

HTTP kiểm tra thêm: phân quyền/CSRF đổi mode, bảo toàn catalog/tài chính, mua nội bộ không cần TTL NCC, trừ ví một lần, lưu đúng cấu hình cơ sở, tạo/sửa VPS, từ chối phiên bản cũ, rollback khi audit lỗi, sửa Hosting nội bộ, trả đủ tiền cọc, chặn đổi mode khi còn cọc, giữ nguồn theo snapshot và không fallback NCC sang dữ liệu đồ án.

Browser kiểm tra 14 route sidebar, không có document navigation khi chuyển mục trong phạm vi hỗ trợ; Back/Forward, bấm nhanh, CSS tải chậm, timer diễn đàn, mobile 390px và desktop 1440px, light/dark, menu Admin và form sửa VPS.

Hai assertion tĩnh cũ trong `vps-demo-config.php` được cập nhật để kiểm helper phân quyền hiện hành và danh sách mã gói nội bộ động từ DB, thay vì buộc chuỗi code cũ hoặc đúng ba mã gói. Không bỏ yêu cầu CSRF/allowlist.

## 5. Cách kiểm tra trực tiếp

Preview hiện giữ tại `http://127.0.0.1:62269/login`. Tài khoản fixture khách: `checkout-demo-9`; Admin: `checkout-demo-8`. Dùng thông tin đăng nhập fixture được bàn giao trong chat, không dùng tài khoản production.

1. Admin: mở **Quản lý dịch vụ → Chế độ kinh doanh**, kiểm hai lựa chọn và trạng thái thanh toán. Không cần đổi mode để xem giao diện.
2. Admin: vào **VPS → Gói VPS**, mở sửa gói hoặc thêm gói. Kiểm giá, cấu hình, lý do thay đổi; thử mở cùng gói ở hai tab và lưu lần lượt để thấy cảnh báo phiên bản cũ.
3. Admin: vào **VPS → Lịch sử**, sửa dịch vụ nội bộ; kiểm dữ liệu chủ sở hữu/tiền không xuất hiện trong nhóm trường được sửa. Hosting có trang thêm/sửa gói sẵn dưới cùng nhóm dịch vụ.
4. Khách: vào Server, chọn VPS/Hosting, mở luồng thanh toán. Chỉ kiểm trên preview; không coi kết quả giả lập là bằng chứng QR/NCC thật đã hoạt động.
5. Khách: bấm lần lượt Server, lịch sử dịch vụ, đơn hàng, thanh toán, diễn đàn và tài khoản; thử bấm nhanh hoặc Back/Forward, kiểm sidebar không bị tạo lại và không xuất hiện lỗi script.

Khởi động preview mới khi cần:

```powershell
powershell -NoProfile -File scripts/preview-commerce.ps1 -GoLive
```

Script in URL/run directory mới, dùng database tạm riêng. Để dừng đúng preview của mình, dùng `-Stop -RunDirectory <run-directory-da-in>`. Không dừng toàn bộ PHP/MySQL hoặc dịch vụ khác.

## 6. File chính

| Nhóm | File |
| --- | --- |
| Mode/catalog | `backend/services/sales_mode.php`, `commerce.php`, `commerce_catalog.php`, `vps_api.php`, `hosting_mode.php` |
| Thanh toán/cấp dịch vụ | `commerce_payment.php`, `commerce_preorder.php`, `commerce_fulfillment.php`, `commerce_provider.php`, `presentation_environment.php`, `scripts/process-commerce.php` |
| Quản trị | `backend/services/admin_vps_editor.php`, `admin_hosting_catalog.php`, `frontend/pages/admin/sales-mode.php`, `frontend/pages/admin/vps/edit.php`, các trang plan/history/package và `frontend/layouts/admin/sidebar.php` |
| Console | `frontend/public/assets/js/account-navigation.js`, `forum.js`, `deposit-status.js`, header app, trang Home/Forum/Cronjob/Billing/lịch sử VPS và CSS theo view |
| Routes/test | `.htaccess`, `scripts/windows-php-router.php`, `tests/sales-mode.php`, `tests/console-sidebar-browser.cjs`, `tests/fixtures/checkout/sales-mode-checks.php`, các fixture/test Commerce cập nhật |

Xem `git status --short` để lấy danh sách chính xác cả file mới và file sửa trước khi commit.

## 7. Giới hạn và phát hành sau này

- Chưa kiểm thử kết nối/capacity NCC thật, SePay live, email thật hoặc tình trạng schema/worker production mới trong đợt này. Không báo các phần đó đã nghiệm thu.
- Chế độ đồ án tạo bản ghi nội bộ, không tạo tài nguyên ảo hóa thực. Hai chế độ không biến đổi dịch vụ cũ; mỗi dịch vụ giữ provider đã lưu.
- Trước phát hành: kiểm schema và feature flags chỉ đọc, backup file/config/DB, chạy staging, kiểm website/bot, rồi mới chốt lịch triển khai và bật từng flag được phép. Không bật QR khi endpoint webhook còn bị guard khóa.
- Rollback code về bản release trước; khôi phục chính xác cấu hình đã ghi nhận và không xóa bảng/dữ liệu/lịch sử mới. Nếu đã phát sinh đơn trả tiền ở mode mới, phải đối soát và giữ worker phù hợp xử lý các đơn đó trước khi đổi chế độ hoặc tắt luồng.
- Không tự giảm version schema, khôi phục đè database cũ lên giao dịch mới, hoặc xóa catalog để rollback giao diện.

## 8. Kết quả commit, push và deploy

Theo yêu cầu chủ nhiệm sau khi nghiệm thu local, đã phát hành lên `vynxcloud.me`:

| Nội dung | Kết quả |
| --- | --- |
| Commit chức năng | `c550d37b88023945d17b21c46a7a7050d4de0db2` |
| Commit bảo toàn bộ lọc Hosting trên server | `c22d75c0fc0b8d9d9d17609098a6d482c2520a98` |
| GitHub | Đã push `codex/vynx-catalog-release-20261026` tại `EmBeHocCode/vynx`; không merge hoặc thay nhánh main |
| Release | `sales-console-20261124-1589bb9d` |
| Bản sao và manifest | `C:/Sites/VynxCloud-secrets/releases/sales-console-20261124-1589bb9d`, ngoài webroot, ACL theo thư mục release riêng |
| Thay file | 34/34 runtime được kiểm tra hash sau thay; có `runtime-before.zip`, manifest, bản sao từng lần thay và script rollback khi lỗi |
| Bảo trì | 2,35 giây trong lượt thay file; đã tháo đúng cờ của release |
| Database | Vẫn 76 bảng; 18 bản ghi gói VPS và 6 bản ghi gói Hosting có fingerprint trước/sau giống nhau; không migration hoặc ghi database |
| Phần được giữ nguyên | Config, credential, webhook SePay, bank cron, mode/financial flags và mã MEOW-AI production; không restart dịch vụ |

### Khác biệt production đã đối chiếu

Preflight dừng trước khi thay web để kiểm tra khác biệt, không tự ghi đè server bằng toàn bộ source:

- Hàng chờ VPS khác comment/whitespace; token mã thực thi giống nhau. Giữ nguyên file server.
- `meow_ai.php` production có tìm kiếm hội thoại và bridge hiện hành, khác nhánh staging local. Giữ nguyên bản production, không triển khai gateway/tuyến MEOW staging chưa có trên server.
- Trang quản lý gói Hosting có bộ lọc tham số hóa tốt hơn baseline. Đã ghép bộ lọc vào source cùng nhánh quản lý nội bộ và bổ sung ba kiểm thử: tên/mã gói, limit/page sai, IP qua liên kết WHM. Bộ HTTP chạy lại đạt 114/114.
- `.htaccess` và router Windows được deploy theo bản production hiện hữu cộng đúng bốn route quản trị mới. Giữ route tìm kiếm Cpanel, không tự thêm route API MEOW staging. Vì vậy hai payload route là overlay được ghi hash trong manifest, không phải sao chép nguyên file routing từ Git.
- 24 đường dẫn được bảo vệ bằng hash hoặc kiểm tra tiếp tục vắng mặt; các file ứng dụng ngoài phạm vi không bị thay.

### Smoke production

GET trang chủ, login/register/forgot-password, Home/Hosting, bốn route quản trị mới và tìm kiếm Cpanel đều trả trang HTTP 200, không phát hiện lỗi PHP. Các probe Admin không đăng nhập và không được lộ form quản trị; đây không thay thế kiểm thử đầy đủ bằng tài khoản Admin thật.

Bốn asset CSS/JS thay đổi được tải qua HTTPS và có SHA-256 khớp payload. GET webhook hiện có vẫn HTTP 503 do presentation guard như trước; không gửi POST ngân hàng, không tạo đơn, không đăng nhập tài khoản khách, không gửi mail hoặc gọi NCC thật để smoke.

### Những gì chưa được bật

`sales_mode` vẫn chưa có giá trị chung: giữ cấu hình nguồn cũ, Admin có thể vào Cpanel chọn **Demo đồ án** rồi xác nhận lưu. Việc lưu mode không bật nhận tiền.

Production chỉ có bảy bảng Commerce Phase 1; chưa có schema Payment/Preorder/Fulfillment mới. Các flag Phase 2/QR/cấp phát/đặt trước vẫn OFF hoặc chưa cấu hình. Không coi deploy source là đã mở luồng thanh toán mới. Muốn mở luồng đó cần nghiệm thu schema, worker và checklist tài chính riêng; không tự chạy migration hay bật nhận tiền trong đợt này.

Rollback dùng bộ file trước release ở thư mục backup nêu trên, kiểm hash để tránh ghi đè sửa đổi phát sinh sau phát hành. Không restore đè database, không xóa sản phẩm, không tự bật/tắt thanh toán hoặc sửa credential.
