# VYNXCLOUD Commerce Phase 2

Ngày bàn giao: **22/11/2026**. Phạm vi: **VPS và Hosting**, không bán Domain riêng.

> Cập nhật cùng ngày: báo cáo này giữ lại mốc nghiệm thu Payment độc lập ban đầu. Phần kết nối cấp dịch vụ, SePay Test Mode chính thức, cutover, hoàn tiền và phát hành dormant được bàn giao tại **[VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md](VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md)**. Những câu “chưa kết nối SSH”, “chưa cấp dịch vụ”, “thiếu hiệu ứng TOPUP” bên dưới mô tả mốc trước đó, không phải giới hạn mới nhất. Chưa cho phép bật nhận tiền thật trên production.

## 1 Trạng thái và phạm vi bàn giao

Đã triển khai bản nghiệm thu development cho thanh toán Order bằng ví và QR SePay. Kiểm thử dùng MariaDB riêng, session riêng, provider/mail giả lập và webhook ký bằng credential chỉ dành cho fixture. **Chưa commit, push, deploy hoặc thay đổi production/staging trình bày. Chưa chuyển sang Phase 3.**

| Nội dung | Kết quả |
|---|---|
| Source | `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` |
| Nhánh | `codex/vynx-catalog-release-20261026` |
| HEAD nền đã kiểm tra | `efe61ccb3d91f15d12223cad0814926359692d9b`, Phase 1 |
| Thay đổi Phase 2 | Working tree, chưa có commit riêng |
| Source LittleCloud MVC | Không sử dụng hoặc thay thế Vynx |
| Database thử | Các DB `vynx_test_payment_<random>` và `vynx_test_http_<random>` trên loopback |
| Staging Tailscale trình bày | Không ghi đè, không chạy migration ở đó |
| Production và MEOW-AI | Không kết nối SSH, không thay cấu hình, credential, database hoặc dịch vụ |
| Cờ tính năng | Mặc định OFF khi thiếu option; chỉ bật trong DB fixture riêng |
| Cấp phát Commerce | Luôn giữ `fulfillment_status=not_started`; không gọi provider hoặc worker cấp dịch vụ |

Đã đọc lại hai tài liệu Phase 1, schema, `DB::transaction`, ví/ledger, webhook, cron ngân hàng và controller/view Commerce. Phase 1 chạy lại đạt 53/53 service và 31/31 HTTP trước khi mở rộng. Không phát hiện lỗi nghiêm trọng chặn phát triển trong các ca đó; kết quả test không phải bằng chứng mọi lỗi có thể xảy ra đều đã được loại trừ.

## 2 Kiến trúc Payment

```mermaid
flowchart TD
    A[Cart hoặc Buy Now] --> B[Order và snapshot Phase 1]
    B --> C{Chọn thanh toán}
    C -->|Wallet| D[Khóa Order rồi khóa users]
    D --> E[Kiểm trạng thái và đủ số dư]
    E --> F[Transaction trừ users.money và ghi log_balance]
    F --> G[Payment succeeded và Order paid]
    C -->|QR| H[Intent ORDER và QR có hạn]
    H --> I[SePay webhook xác thực raw body]
    I --> J[Inbox bền và UNIQUE transaction]
    J --> K[ACK 200 success true]
    J --> L[PHP CLI Payment Worker]
    L --> M{Mã ORDER hay TOPUP}
    M -->|ORDER| N[Khóa cùng Order và đối chiếu intent]
    N --> G
    M -->|TOPUP| O[Settlement SePay có sẵn và invoices]
    O --> P[Ví và ledger TOPUP]
    L --> Q[Review hoặc ignored nếu không hợp lệ]
    G --> R[Fulfillment chưa bắt đầu]
```

Lõi mới là `VynxCommercePayment` trong `backend/services/commerce_payment.php`. Không viết Wallet mới, không backfill hóa đơn cũ thành Order và không gọi các helper cộng/trừ ví legacy để trả Order.

### Wallet

- Order phải thuộc người đăng nhập, còn hạn, chưa thanh toán, chưa cấp phát và có trạng thái nhận thanh toán.
- Transaction khóa Order trước, sau đó đọc/khóa lại tài khoản thật trong `users`. Tài khoản đã bị khóa hoặc bot không được trả tiền.
- Giá lấy từ `commerce_orders.total`, không dùng amount, user ID hoặc trạng thái do frontend gửi.
- Kiểm đủ tiền; `UPDATE users SET money=money-? ... AND money>=?`; ghi số trước, thay đổi âm và số sau vào `log_balance`.
- Payment, ledger, Order và audit cùng commit hoặc cùng rollback. Không đổi `users.total_money`, `users.wallet`, hóa đơn nạp hoặc hóa đơn dịch vụ cũ.
- Replay cùng `(user_id,request_key)` trả trạng thái hiện có. Đổi key không thanh toán lại được Order đã paid.

### Direct Payment

- Intent chỉ được tạo sau khi Order đã tồn tại. `ORDER` + 24 ký tự hex ngẫu nhiên là nội dung chuyển khoản, khác mã công khai của Order.
- Một Order chỉ có một intent active. Bấm tạo QR nhiều lần khi mã còn hạn trả lại mã đó, không sinh hàng loạt mã.
- Intent có hạn tối đa 15 phút và không vượt hạn 30 phút của Order. Đây là hạn chấp nhận ở webshop, không phải lệnh khóa tài khoản nhận tiền tại ngân hàng.
- Account/gateway và amount được chụp vào intent. Worker đối chiếu cả cấu hình nhận hiện tại, snapshot ngân hàng, số tiền chính xác và trạng thái Order/intent.
- Không gom các khoản thiếu tiền thành đủ tiền, không nhận khoản thừa rồi tự hoàn, không suy Order bằng số tiền trùng nhau. Các ca này vào Review.
- Trả ví trước sẽ đóng intent QR còn chờ. Nếu tiền QR tới sau, ghi Review để đối soát thay vì cộng ví hoặc ghi nhận paid lần hai.
- Wallet và worker QR cùng khóa một hàng Order. UNIQUE `settled_order_id` là lớp bảo vệ thứ hai chống hai settlement.

## 3 Database và migration

Migration: `backend/migrations/20261122_commerce_phase2.sql`. Chỉ thêm ba bảng InnoDB/utf8mb4; không ALTER bảng tài chính cũ và không thêm option bật tính năng.

| Bảng | Nội dung | Ràng buộc chính |
|---|---|---|
| `commerce_payments` | Intent/Payment, owner, method, amount, beneficiary snapshot, hạn, thời điểm paid | UNIQUE reference, owner/request key, active Order, settled Order |
| `commerce_payment_events` | Inbox đã xác thực, payload nghiệp vụ được chọn, hash, lý do, số lần xử lý | UNIQUE SePay ID; UNIQUE gateway/account/bank reference khi có reference |
| `commerce_payment_audit` | Lịch sử tạo intent, settlement, xử lý event, xung đột payload | Index theo Order/event, khóa ngoại bảo toàn liên kết |

Có **7 foreign keys** giữa bảng mới và Order/Payment/Event. Không dùng cascade delete để xóa lịch sử tiền. `users`/actor không bị thêm FK mới trong đợt này, tránh thay hành vi xóa tài khoản của hệ thống cũ.

Tiền Order/Payment là VND nguyên bằng BIGINT UNSIGNED và PHP integer 64-bit, giới hạn ứng dụng 100 tỷ VND/Order. Số dư ví tiếp tục theo cột INT hiện có, tối đa 2.147.483.647. Từ chối giá trị float, thập phân, số mũ hoặc âm trong thanh toán Commerce. Nhánh TOPUP worker gọi settlement sẵn có với chế độ VND nguyên mới; tính khuyến mại theo basis points nguyên và half-up tới VND. Caller legacy không bật chế độ này giữ quy tắc cũ.

`scripts/commerce-payment-schema.php` mặc định dry-run, kiểm Phase 1, tên bảng tương đương, schema, engine, khóa UNIQUE, kiểu tiền và số foreign keys. Từ chối migration dở dang hoặc schema không tương thích. CLI chỉ cho DB tên `vynx_test_*`/`vynx_staging_*` trên loopback, không đọc config web.

```powershell
# DB phải là development/staging riêng đã có Phase 1, không dùng DB trình bày.
C:/xampp/php/php.exe scripts/commerce-payment-schema.php --database=vynx_staging_commerce_isolated
# Chỉ sau khi dry-run hợp lệ và đã kiểm đích DB mới thêm --apply.
C:/xampp/php/php.exe scripts/commerce-payment-schema.php --database=vynx_staging_commerce_isolated --apply
```

Đã chạy dry-run CLI thật và migration hai lần trên DB test mới; kiểm tra nguyên trạng khi dry-run, chạy lại không mất dữ liệu, và từ chối kiểu tiền DOUBLE/thiếu UNIQUE. Không chạy các lệnh trên DB production hoặc staging Tailscale trình bày. DDL MySQL/MariaDB implicit commit: không coi transaction PHP là rollback DDL.

## 4 API và giao diện

API mới dùng endpoint hiện có **POST `/model/commerce`**, session và CSRF. Owner lấy từ session rồi kiểm lại tại backend; không nhận xác nhận thanh toán từ frontend.

| Action | Input | Kết quả |
|---|---|---|
| `pay_wallet` | `public_id`, `payment_key`, `csrf_token` | Trả Order bằng ví hoặc trạng thái replay |
| `pay_qr` | như trên | Tạo/dùng lại intent và QR, không động ví |
| `payment_status` | `public_id`, `csrf_token` | Trạng thái Order/Payment và QR còn hạn của owner |

Mã lỗi: 401 chưa đăng nhập; 403 CSRF/quyền; 404 không thuộc owner hoặc cờ tắt; 409 hết hạn/thiếu tiền/trạng thái không nhận tiền; 503 lỗi hạ tầng hoặc schema. Với lỗi mất phản hồi, UI yêu cầu kiểm tra trạng thái trước khi thử lại, không khẳng định ví chưa bị trừ nếu commit có thể đã hoàn tất.

UI ở trang chi tiết Order `/customer/orders/{public_id}`: radio chọn ví/QR, checkbox xác nhận số tiền, intent/reference, beneficiary, hạn, kiểm tra trạng thái và thông báo thành công/Review. Tạo đơn từ Cart/Buy Now vẫn dùng Order Service Phase 1 rồi mới vào bước thanh toán này.

UI không reload khi trả ví, tạo QR hoặc đọc trạng thái. Poll 5 giây khi có QR pending, tạm dừng khi tab ẩn, ngừng khi paid/Review/hết hạn. Danh sách và chi tiết không hiển thị paid thành hết hạn chỉ vì `expires_at` đã qua. Admin không còn thấy form hủy/xác nhận thông thường trên Order đã paid.

`/cpanel/orders` có danh sách thu gọn 30 event Review gần nhất cho người có `finance.view`. Chỉ hiện ID/reference/lý do/thời gian; không hiện payload, chữ ký hoặc thông tin tài khoản khách. Đây là màn hình phát hiện và đối chiếu, **chưa có nút ép paid hoặc tự hoàn tiền**. Audit/payload đầy đủ dành cho người vận hành có quyền truy cập DB phù hợp.

## 5 SePay và worker

### Xác thực và inbox

Tái sử dụng HMAC-SHA256 hiện có trên `{timestamp}.{raw_body}`, cửa sổ 300 giây. Khi chưa có HMAC secret, nhánh API Key cấu hình sẵn vẫn được giữ; không tự đổi credential hoặc hạ xuống xác thực rỗng. Đã đối chiếu [xác thực webhook chính thức](https://developer.sepay.vn/vi/sepay-webhooks/xac-thuc) và [payload cùng phản hồi webhook](https://developer.sepay.vn/vi/sepay-webhooks/tich-hop-webhook), ngày 22/11/2026.

Controller đọc tối đa 32 KiB; xác thực trước ghi inbox. SePay `id` là khóa bền cho retry/replay; bank reference có thêm UNIQUE theo tài khoản/gateway. Payload cùng ID/reference nhưng đổi nội dung tạo audit `payload_conflict`, giữ chứng cứ gốc, không ghi đè payment đã thành công. Inbox chỉ lưu trường nghiệp vụ đã chọn, không lưu Authorization, API key hoặc secret.

Sau khi inbox commit, controller trả `200` với `success=true`. Lỗi ghi inbox trả 503 để bên gửi có thể thử lại. ACK không có nghĩa Order đã paid. Webhook không gọi provider, SMTP, AI, Telegram hoặc Pusher trong nhánh Phase 2.

Worker xác minh account nhận, gateway, chiều tiền, mã và amount. Outgoing là ignored. Tài khoản nhận sai, mã không khớp/mơ hồ, amount sai, owner bị khóa, intent/Order hết hạn, đơn đã paid hoặc lỗi lặp vượt ngưỡng đi Review. Tiền đến sớm nhưng worker xử lý sau hạn cũng được giữ để đối soát, không tự suy đã hợp lệ theo thời điểm trình duyệt.

### TOPUP và nguy cơ bank cron

Nhận cả `TOPUP{user_id}` và tiền tố TOPUP legacy từ `prefix_autobank`. Giữ tương thích nếu tiền tố cũ là `ORDER` + ID ngắn; không nhầm với intent `ORDER` + 24 hex. Memo chứa cả Order và TOPUP hoặc nhiều mã khác nhau bị đưa Review.

TOPUP worker tái sử dụng `sepay_apply_payment`: cấn nợ, khuyến mại, `invoices`, ví và `log_balance` theo giao dịch hiện có; thêm lựa chọn tính bằng VND nguyên. Replay sau khi TOPUP commit nhưng event chưa hoàn tất nhìn lại invoice và không cộng lần hai. Giao dịch trước/không xác định mốc cutover hoặc có thời gian tương lai đi Review.

ID từ bank cron và webhook không bảo đảm ánh xạ được. Vì vậy không giả vờ đã giải quyết bằng cách chỉ gắn cùng prefix: khi Phase 2 SePay bật, bank cron bị chặn trên tài khoản nhận đã chọn, kể cả bản cấu hình khác có cùng account. Cron kiểm lại cờ trong vòng lặp. Trước khi bật ở môi trường có dữ liệu thật phải dừng lịch cron, chờ các lượt đang chạy kết thúc, đối soát đến mốc cutover rồi mới bật đường mới. Guard hiện tại **không thay được việc drain một cron cũ đã chạy qua bước kiểm tra**.

### Chạy worker

```powershell
C:/xampp/php/php.exe scripts/process-commerce-payments.php --database=vynx_staging_commerce_isolated --limit=20
```

Worker CLI một lượt, chỉ DB local/staging riêng; không đọc credential production. Named lock theo event ngăn hai worker xử lý cùng lúc. Crash tự nhả khóa, inbox còn bền để thử lại. Lỗi xử lý được lùi 30 giây và dừng tự retry sau 5 lỗi để Review; không xóa event. Không cài Task Scheduler/systemd hoặc bật worker trên VPS trong đợt này.

Đề xuất vận hành thử: scheduler gọi một lượt mỗi 30 giây, giới hạn batch, cảnh báo backlog/Review, log chỉ số lượng và mã lỗi không nhạy cảm. Worker cấp phát Phase 3 là tiến trình riêng, chưa tạo hay kết nối.

## 6 Kết quả kiểm thử

| Bộ kiểm thử | Kết quả | Phạm vi |
|---|---|---|
| `tests/commerce-payment.php` | 56/56 | Wallet/QR, quyền, race thật hai process, rollback, inbox, TTL, TOPUP, migration |
| `tests/checkout-http.php --demo --payments-only --payment-browser` | 47/47 | Gồm 31 mục Phase 1, 15 mục Payment HTTP, 1 browser batch |
| `tests/commerce.php` | 53/53 | Hồi quy nghiệp vụ Phase 1 |
| `tests/checkout-http.php --demo --commerce-only` | 31/31 | Hồi quy HTTP khi Phase 2 OFF |
| `tests/checkout-http.php --demo --commerce-only --commerce-browser` | 33/33 | Hồi quy cả UI Cart/Orders/Admin khi Phase 2 OFF |
| `tests/sepay-security.php` | 18/18 | Chữ ký, timestamp, mã TOPUP và identity legacy |
| `tests/vps-checkout.php` | 41/41 | Debit/refund/ledger/TOPUP legacy, race và lỗi DB |
| `tests/vps-order-workflow.php` | 22/22 | Cấp phát cũ, quyền, mail mock, không thay đổi luồng đó |
| `tests/checkout-http.php --demo --hosting-demo` | 13/13 | Mua/quản lý Hosting cũ |
| `tests/ai-finance.php` | 78/78 | Hồi quy quyền/tài chính AI bằng fixture, không gọi model |

Không cộng các bộ có phần kiểm trùng nhau thành một tổng số test độc lập.

Các tình huống bắt buộc đã kiểm tra: ví đủ/thiếu tiền; QR thành công; sai/mất chữ ký HTTP 401 trước ghi inbox; webhook lặp; thiếu/thừa/float/thập phân/số mũ; sai mã; Order/QR hết hạn; Wallet và QR đồng thời; lỗi SQL sau trừ ví và khi ghi event; TOPUP cũ; Direct Payment không tăng ví; không tạo invoice dịch vụ/VPS/Hosting và không gọi provider/mail. Hai process ví cùng key đều trả kết quả của đúng một lần trừ tiền.

Browser kiểm sáng/tối ở 320/390/768/1440px, ảnh QR test được load, không tràn ngang, không thêm document request khi thanh toán hoặc cập nhật trạng thái, không có pageerror. Đã mở xem ảnh desktop/mobile thật. Hình QR được intercept thành ảnh “QR TEST”, **không xác minh khả năng quét/chuyển tiền của ảnh do dịch vụ SePay thật sinh ra**. Kiểm amount/reference/account đã thực hiện trên URL QR do backend tạo.

PHP lint các file thêm/sửa và `git diff --check` đã đạt. Test chạy trên DB ngẫu nhiên riêng rồi dọn đúng DB của mình. Preview có DB riêng giữ lại cho nghiệm thu; không dọn dữ liệu người dùng đang thử ở preview Phase 1 cũ.

## 7 Hướng dẫn nghiệm thu local

Từ source ở mục 1, không cần cài package hoặc gọi ngân hàng thật:

```powershell
C:/xampp/php/php.exe -d disable_functions=curl_init,curl_exec,mail tests/commerce-payment.php
C:/xampp/php/php.exe tests/checkout-http.php --demo --payments-only
# Nếu chạy browser, trỏ tới Playwright đã có trên máy rồi thêm --payment-browser.
$env:VYNX_PLAYWRIGHT_MODULE='DUONG_DAN_MODULE_PLAYWRIGHT_HIEN_CO'
C:/xampp/php/php.exe tests/checkout-http.php --demo --payments-only --payment-browser
./scripts/preview-commerce.ps1 -Payments
```

Phiên preview đã mở khi bàn giao:

- URL: `http://127.0.0.1:60697/login`.
- Khách thử: `checkout-demo-9`; admin thử: `checkout-demo-8`; mật khẩu fixture chung: `Test-only-login-123!`. Không phải tài khoản hoặc mật khẩu khách thật.
- Run directory: `C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-4a7181c844804a98`.
- Đây là bản sao tạm cùng DB riêng; cờ thanh toán được bật chỉ trong fixture này. Worker thử chạy theo vòng 30 giây của runner.

Lộ trình nghiệm thu:

1. Khách chọn VPS hoặc Hosting → Add to Cart/Buy Now → kiểm tra giỏ/báo giá → tạo Order. Đối chiếu ví chưa đổi ở bước tạo đơn.
2. Mở Order chưa trả → chọn ví → xác nhận → bấm trả tiền, sau đó bấm lại/tải lại để kiểm tra không mất tiền lần hai. Order paid, cấp dịch vụ chưa bắt đầu.
3. Tạo Order khác → chọn QR → đọc đúng amount/reference/hạn. Không dùng ứng dụng ngân hàng quét/chuyển tiền thật. Dùng công cụ gửi webhook giả bên dưới.
4. Admin mở `/cpanel/orders` để xem paid và danh sách Review; kiểm tra người dùng khác không mở được Order đó.
5. Chỉ ghi nhận nghiệm thu khi đồng ý cả kết quả và các giới hạn mục 8. Không tự chuyển Phase 3 hoặc bật trên web chính.

Gửi đúng một event giả vào preview, thay reference và amount bằng intent của **preview**, không phải Order production:

```powershell
C:/xampp/php/php.exe tests/send-commerce-webhook.php --url=http://127.0.0.1:60697 --reference=ORDER_THAY_BANG_MA_24_HEX_TREN_PREVIEW --amount=20000
```

Công cụ chỉ chấp nhận URL loopback có health marker của fixture và dùng credential thử. Mã mẫu ở trên là placeholder, phải thay bằng mã có định dạng hợp lệ. Dùng amount ít hơn một VND để kiểm ca thiếu tiền trên một Order thử khác. Runner xử lý trong vòng khoảng 30 giây; bấm Kiểm tra trạng thái để xem. Một lần gọi công cụ sinh một giao dịch mới; gọi hai lần không phải là replay cùng giao dịch. Test replay cùng ID nằm trong các bộ tự động.

Đóng đúng preview này khi không cần:

```powershell
./scripts/preview-commerce.ps1 -Stop -RunDirectory 'C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-4a7181c844804a98'
```

Runner tự dọn DB/thư mục fixture của nó; không kill PHP/MariaDB hoặc dừng dịch vụ khác.

## 8 Rủi ro còn lại và điều kiện phát hành

- **Chưa thử SePay sandbox/live chính thức**: mới dùng payload ký giả trong local. Chưa xác minh bank/gateway/account thực, cấu hình tách mã trên dashboard SePay, chứng chỉ HTTPS, proxy chuyển Authorization hoặc lịch retry ngoài đời. Không đổi key hoặc cấu hình SePay thật để thử.
- **TOPUP qua worker chưa phát lại các hiệu ứng phụ của callback legacy** như Pusher, Telegram, chuông thông báo hoặc hoa hồng giới thiệu. Tiền, nợ, khuyến mại, invoice và ledger đã được kiểm thử; caller legacy khi cờ OFF giữ các hook cũ. Cần thống nhất và bổ sung outbox/idempotency cho các hiệu ứng phụ cần giữ **trước khi bật đường TOPUP mới ở môi trường có khách thật**; không gọi lại `addRef` tùy tiện vì có thể cộng hoa hồng hai lần.
- **Review chưa tự giải quyết/hoàn tiền**: chỉ phát hiện, lưu bằng chứng và hiển thị danh sách. Không có nút giả mạo ngân hàng hoặc ép paid. Event sai mã không thể tự biết thuộc khách nào; phải đối soát chứng từ có quyền.
- **Không giữ tài nguyên, chưa cấp dịch vụ**: paid vẫn not_started. Không bật thu tiền khách thật từ Commerce khi chưa có quy trình xử lý dịch vụ và hoàn tiền được phê duyệt. Availability thực từ nhà cung cấp vẫn chưa được kiểm chứng trong đợt này.
- **Cutover và đối soát ngoài webhook**: phải drain cron, ghi mốc chuyển, kiểm kê invoice lịch sử, sao lưu và chạy thử failover. Chưa tích hợp API pull đối soát ngân hàng hay giám sát vận hành ngoài local. Payload inbox chứa thông tin chuyển khoản nghiệp vụ: cần chính sách truy cập, lưu trữ và xóa theo thời hạn; không phơi qua API khách hàng.

Đây là bản bàn giao **để nghiệm thu development**, chưa phải kết luận đủ điều kiện nhận tiền thật. Những giới hạn trên phải được xét trước phát hành; không che bằng việc tất cả test mock đang xanh.

## 9 Rollback bảo toàn lịch sử

Không chạy rollback trên VPS trong lượt này. Khi có đợt phát hành được phê duyệt riêng:

1. Ngừng tạo thanh toán mới bằng cờ Phase 2, ghi nhận thời điểm ngừng. Giữ callback nhận ORDER ở trạng thái từ chối/retry phù hợp, không đổi mã ORDER thành TOPUP.
2. Giữ worker/inbox và bằng chứng để đối soát khoản đã tới; nếu cần dừng worker thì giữ nguyên event, không xóa. Chốt danh sách paid/Review/pending trước khi thay đường xử lý ngân hàng.
3. Không tự bật bank cron lại cùng lúc với worker SePay. Drain, đối soát alias/ID đã ghi và quyết định nguồn ghi sổ độc quyền trước khi mở nguồn cũ.
4. **Không DROP ba bảng mới, không xóa ledger và không restore snapshot DB cũ đè lên giao dịch phát sinh sau backup.** Rollback code/flag không phải hoàn tiền. Mọi hoàn tiền thực cần quy trình riêng có audit.
5. Khi quay về code cũ, Order đã paid phải tiếp tục được nhận diện trong lịch sử hoặc giữ route đọc của phiên bản mới. Giữ khả năng nhận/đối soát chuyển khoản đến trễ; không để người dùng trả lại đơn đã paid chỉ vì code cũ không hiểu nó.

## 10 Danh sách file

File mới:

| Nhóm | Đường dẫn |
|---|---|
| Migration | `backend/migrations/20261122_commerce_phase2.sql` |
| Payment service | `backend/services/commerce_payment.php` |
| UI | `frontend/components/commerce-payment.php`; `frontend/public/assets/js/commerce-payment.js` |
| Công cụ | `scripts/commerce-payment-schema.php`; `scripts/process-commerce-payments.php` |
| Kiểm thử | `tests/commerce-payment.php`; `tests/commerce-payment-browser.cjs`; `tests/fixtures/checkout/payment-checks.php`; `tests/send-commerce-webhook.php` |
| Bàn giao | `docs/VYNXCLOUD_COMMERCE_PHASE2_HANDOFF.md` |

File đã sửa:

| Nhóm | Đường dẫn và mục đích |
|---|---|
| Controller | `backend/controllers/client/commerce.php`: ba action thanh toán; `backend/controllers/callbacks/sepay.php`: auth có sẵn, giới hạn body, inbox và chặn ORDER rơi vào TOPUP |
| Ngân hàng/ví | `backend/jobs/cron/bank.php`: chốt nguồn ghi sổ độc quyền; `backend/services/sepay_payment.php`: thêm chế độ nguyên tùy chọn, giữ caller cũ |
| View | `frontend/components/commerce-order.php`; `frontend/pages/account/commerce.php`; `frontend/pages/admin/commerce.php`: trạng thái thật, UI và Review |
| Asset | `frontend/public/assets/css/commerce.css`: bố cục thanh toán responsive/theme |
| Local/test | `scripts/preview-commerce.ps1`: lựa chọn Payments; `tests/checkout-http.php`; `tests/fixtures/checkout/router.php`: fixture/migration/webhook và worker mock |

Không sửa `.env`, `config.php`, API keys, credential ngân hàng, ví dữ liệu thật, bot MEOW-AI hoặc cấu hình triển khai. Không thêm dependency.

## 11 Điều kiện xem xét Phase 3

Chỉ xem xét sau khi người dùng nghiệm thu Phase 2. Cần xác nhận chính sách xử lý paid nhưng chưa cấp, nguồn cấp/capacity thật, cutoff và nguồn nhận tiền độc quyền, chính sách Review/hoàn tiền, cùng các hiệu ứng TOPUP cần bảo toàn. Chưa tạo hoặc kết nối Provisioning Worker Commerce trong đợt này.
