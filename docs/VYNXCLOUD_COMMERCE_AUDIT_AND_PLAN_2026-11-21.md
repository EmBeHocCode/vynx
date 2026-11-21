# VYNXCLOUD: Audit và thiết kế Cart, Orders, Payments, Pre-order

Ngày: 21/11/2026, múi giờ Asia/Bangkok.

**Trạng thái: báo cáo trước triển khai. Chưa triển khai các chức năng mới trong tài liệu này.**

## 1. Phạm vi và bằng chứng

- Chủ nhiệm đã chốt mở rộng **Vynx đang deploy**, không dùng LittleCloud MVC. Chỉ kinh doanh **VPS và Hosting** trong đợt này, không xây dựng đăng ký/cho thuê Domain.
- Source khảo sát: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, commit `a04612675e3e88f6b3ef0bf94e3c7644f0a0f9b5`.
- Audit đọc source, schema/migration và metadata MariaDB **trên localhost**. Không SSH, không đọc database production, không đọc/xuất `.env`, API key hoặc secret.
- Các kiểm thử nền sử dụng database tạm ngẫu nhiên, adapter giả lập và chặn `curl_init`, `curl_exec`, `mail` trong tiến trình thử. Không chuyển tiền, gọi provider hoặc SMTP thật.
- Tài liệu này không xác nhận worker, SePay dashboard, nhà cung cấp hoặc cấu hình production đang bật. Các trạng thái vận hành đó: **Chưa xác minh** trong lượt audit này.

`C:/xampp/htdocs/LittleCloud` là source khác, remote `EmBeHocCode/LittleCloud`, với database local `littlecloud` có `orders`, `order_items`, `wallet_transactions`, `payment_webhook_events`. Không được lấy việc các bảng này tồn tại để kết luận Vynx đã có Orders, cũng không copy chúng sang Vynx một cách máy móc.

Database local `tvpslitecom_123` có 52 bảng, metadata tương ứng nhiều phần schema Vynx. Có `users`, `invoices`, `tbl_invoices`, `vps_checkout`, `vps_checkout_resolutions`, `vps_order_queue`, `vps_order_mail`, `operation_locks`; các bảng được kiểm có engine InnoDB. Chưa xác minh đây là database cấu hình hiện hành của bản local, và không coi nó là bản sao đầy đủ của production. Không áp dụng migration vào database này trong lượt audit.

## 2. Hiện trạng đã xác minh

| Thành phần | Hiện có | Nguồn chính | Khoảng trống so với yêu cầu |
|---|---|---|---|
| Công nghệ | PHP thuần, MySQLi, template PHP, JS/jQuery, Apache rewrite và router PHP Windows | `backend/services/db.php`, `backend/bootstrap/init.php`, `.htaccess`, `scripts/windows-php-router.php` | Không cần đổi framework, ORM hoặc cài Redis |
| Ví | `users.money`, lịch sử `log_balance`; `wallet` còn mang nghĩa khoản nợ, `total_money` là tích lũy theo quy tắc cũ | `backend/services/classdb.php:123`, `backend/services/sepay_payment.php:12` | Không được nhầm các cột này với doanh số hoặc trạng thái thanh toán Order |
| Nạp tiền QR | QR chứa tiền tố nạp + user ID; không gắn Order | `frontend/pages/billing/index.php:80`, `backend/services/functions.php:92` | Chưa có QR riêng của từng Order |
| SePay | Xác thực HMAC/timestamp hoặc API key, kiểm tiền vào/tài khoản nhận, khóa giao dịch, transaction, unique `invoices.trans_id` | `backend/controllers/callbacks/sepay.php:110`, `backend/services/sepay_security.php:9`, `backend/services/sepay_payment.php:12` | Chỉ xử lý TOPUP; chưa có inbox sự kiện chung và phân nhánh ORDER |
| VPS | Checkout bền vững, giữ tiền, cấp phát, hàng chờ duyệt, đối soát và email outbox | `backend/services/vps_checkout.php:83`, `backend/services/vps_order_workflow.php:19`, `backend/services/vps_reconciliation.php` | Chưa là Order đa sản phẩm; trạng thái tiền/cấp phát chưa độc lập |
| Hosting live | Lấy gói/WHM, kiểm domain trên WHM, trừ ví, gọi createacct, lưu dịch vụ | `backend/controllers/client/buyhosting.php:139`, `backend/services/hosting.php` | Chưa có Order/Payment độc lập; kết quả mạng mơ hồ chưa được xử lý chắc chắn |
| Hosting nội bộ | Chống lặp bền vững, transaction, dùng ví chính trong public project mode; bản riêng dùng điểm thử | `backend/services/hosting_demo.php:71`, `backend/services/hosting_mode.php` | Đang gộp thu tiền và tạo dịch vụ; không thể gọi lại nguyên hàm sau Direct Payment |
| Lịch sử | Hóa đơn dịch vụ, tiền vào ví và dịch vụ đã mua | `frontend/pages/account/invoice.php`, `frontend/pages/account/recharge-history.php`, `frontend/pages/vps/history.php`, `frontend/pages/hosting/history.php` | Chưa có lịch sử/chi tiết Order chung chứa nhiều item |
| Quyền và thông báo | Session/CSRF, helper permission, notification và mail outbox | `backend/services/admin_permissions.php`, `backend/services/auth_security.php`, `backend/services/customer_mail.php:19` | Cần thêm quyền và sự kiện Order, không giao quyền tài chính mặc định cho AI |
| Giỏ hàng / chờ hàng | Không tìm thấy module tương đương trong source Vynx được khảo sát | Routes, controllers, services và migration hiện có | Phải bổ sung; chưa có cơ chế giữ tồn kho |

Tên miền nhập khi mua Hosting là **tên miền khách đã có để gắn vào Hosting**, không phải sản phẩm Domain hoặc thao tác đăng ký tên miền.

### Các bảng hiện có cần giữ và tái sử dụng

| Bảng | Ý nghĩa hiện tại | Quy tắc tương thích |
|---|---|---|
| `users`, `log_balance` | Ví và biến động số dư | Không tạo ví song song; dùng cùng khóa hàng, cùng kết nối transaction |
| `invoices` | Biên nhận tiền vào ví | Direct Payment không ghi vào đây như một khoản nạp; không tăng `money`/`total_money` |
| `tbl_invoices` | Hóa đơn dịch vụ, chỉ có paid/unpaid/cancelled | Không dùng thay Order; tránh tạo doanh số hai lần khi thêm Order |
| `vps_checkout`, `vps_order_queue`, `vps_checkout_resolutions` | Checkout/queue/đối soát riêng VPS | Giữ dữ liệu cũ và khóa chống lặp; không ghi lại lịch sử hoặc đổi trạng thái hàng loạt |
| `hosting_operations`, `hosting_demo_orders`, `service_mail_outbox`, `customer_mail_events` | Thao tác Hosting, biên nhận nội bộ và hàng chờ thông báo | Source có migration/service; sự tồn tại từng bảng trên staging phải được kiểm riêng trước triển khai |

## 3. Các rủi ro phải giải quyết trong thiết kế

### 3.1 Không gọi checkout cũ sau khi Order đã trả tiền

`vps_checkout_prepare()` vừa trừ ví vừa tạo hóa đơn unpaid. `vynx_hosting_demo_buy()` cũng trừ ví trong transaction tạo Hosting. Nếu webhook ORDER chốt thanh toán rồi gọi nguyên các hàm này sẽ thu thêm tiền hoặc làm Direct Payment phụ thuộc số dư ví.

**Hướng xử lý:** tách/đưa phần cấp phát hiện có vào adapter nhận ngữ cảnh Order đã thanh toán. Không thay thế adapter provider bằng một hệ thống khác; chỉ tách ranh giới tiền và cấp dịch vụ. Checkout cũ đi qua lớp tương thích khi bật cờ phát hành.

### 3.2 `paid` của VPS hiện không chỉ có nghĩa đã nhận tiền

`vps_checkout_prepare()` trừ tiền giữ trước, nhưng `tbl_invoices.status` còn unpaid. `vps_checkout_settle_locked()` mới chốt paid sau kết quả cấp phát. Không đổi enum hoặc ý nghĩa lịch sử cũ để ép vào mô hình mới.

Order mới có ba trục trạng thái riêng. Đã thanh toán mà cấp phát lỗi vẫn phải giữ bằng chứng đã trả tiền, không được quay thành chưa thanh toán rồi yêu cầu khách trả lại.

### 3.3 Hosting live và helper ví legacy chưa đủ làm nền an toàn cho Cart

`RemoveCredits()` ghi log và trừ tiền qua các câu lệnh riêng; log debit legacy còn dùng dấu dương. `PlusCredits()` có hạn chế tương tự. `buyhosting.php` tự cộng bù khi phản hồi createacct không xác nhận được; lúc đó WHM có thể đã tạo tài khoản.

Không dùng lại nguyên các helper này làm lớp thu/hoàn tiền mới. Tái sử dụng số dư, ledger và cách khóa/transaction đã có ở checkout VPS; chuẩn hóa thao tác mới có số âm khi chi, số dương khi hoàn. Trường hợp provider không rõ kết quả chuyển đối soát, không tự tạo lại hoặc hoàn tiền mù.

### 3.4 Hai nguồn nạp ngân hàng có thể không chung định danh

`sepay_transaction_identity()` ưu tiên `referenceCode`, rồi `id`, và thêm namespace `SEPAY-`. Job `backend/jobs/cron/bank.php` dùng transactionID phía API ngân hàng, không chung transaction/khóa settlement với SePay. Job này còn có `print_r` response ngân hàng.

Chưa có bằng chứng cả hai luồng cùng bật trên production, nên không kết luận đã xảy ra cộng trùng. Khi nâng cấp phải thống nhất ingest/alias hoặc để job pull chỉ đối soát. Không tự đổi nguồn nạp đang chạy hoặc đổi khóa chống trùng mà không bảo vệ giao dịch lịch sử.

### 3.5 Không đồng nhất “có gói trong catalog” với “còn tài nguyên”

`TdhostAPI::getProducts()` có cache 5 phút. Các adapter đang đọc không cung cấp hợp đồng chung đảm bảo số VPS còn cấp hoặc quota Hosting. Domain trùng trên WHM cũng không phải kiểm tra quota còn bán được.

Availability phải có trạng thái `available`, `out_of_stock`, `maintenance`, `unknown`, nguồn và thời điểm kiểm tra. Không lấy lỗi API hoặc thiếu dữ liệu làm còn hàng. `unknown` không tự cho thanh toán. Với provider không có API giữ tài nguyên, local reservation chỉ chống bán vượt trong Vynx, không khóa tài nguyên của các reseller khác.

## 4. Kiến trúc đề xuất

Giữ PHP/MySQLi, cấu trúc template, session và provider adapters. Bổ sung một miền nghiệp vụ commerce bên cạnh các module cũ. Dùng worker PHP CLI + database queue, không cần thêm dịch vụ nền nặng.

```mermaid
flowchart TD
    Catalog[Catalog VPS và Hosting] --> Cart[Cart hoặc Buy Now]
    Cart --> Quote[Báo giá và kiểm tra nguồn cấp tại server]
    Quote -->|Khả dụng| Order[Order và snapshot item]
    Quote -->|Hết hàng hoặc chưa xác minh| Wait[Waitlist / Pre-order chưa thu tiền]
    Wait --> Notify[Thông báo có hàng]
    Notify --> Quote
    Order --> Choice{Phương thức thanh toán}
    Choice --> Wallet[Wallet Payment]
    Choice --> QR[QR riêng theo Order]
    QR --> Auth[SePay: xác thực và durable inbox]
    Topup[QR nạp ví hiện có] --> Auth
    Auth --> Purpose{Mục đích giao dịch}
    Purpose -->|TOPUP| Existing[Settlement nạp ví hiện có]
    Purpose -->|ORDER| Settle[Chốt payment đúng Order, không cộng ví]
    Wallet --> Lock[Transaction: khóa Order và ví, ledger, payment]
    Lock --> Jobs[Hàng chờ cấp dịch vụ]
    Settle --> Jobs
    Jobs --> Adapter[Adapter VPS / Hosting hiện có]
    Adapter -->|Thành công| Service[Dịch vụ đúng chủ tài khoản]
    Adapter -->|Từ chối rõ ràng| Failed[Paid + Fulfillment failed]
    Adapter -->|Không rõ kết quả| Review[Paid + Review, đối soát trước retry]
    Service --> Outbox[Thông báo / email sau commit]
    Failed --> Admin[Admin xử lý, retry có căn cứ hoặc hoàn tiền]
    Review --> Admin
```

### Trạng thái tách riêng

| Trục | Trạng thái dự kiến | Nguyên tắc |
|---|---|---|
| Order | draft, awaiting_payment, waiting_stock, confirmed, processing, partially_completed, completed, cancelled, expired | Không gọi completed nếu còn item chưa xong |
| Payment | unpaid, pending, paid, review, partially_refunded, refunded | Chỉ wallet transaction hoặc webhook hợp lệ/đối soát có bằng chứng mới được chốt |
| Fulfillment mỗi đơn vị | blocked, queued, dispatching, succeeded, failed, review | Chỉ queued khi thanh toán hợp lệ; đã dispatching không gửi lại mù |
| Waitlist | waiting, notified, converted, cancelled | Thông báo có hàng không tự thu tiền hoặc tự đặt đơn |
| Reservation | held, released, consumed, expired | Có TTL và gắn đúng item/đơn vị; hết hạn không xóa bằng chứng thanh toán |

**Các bất biến bắt buộc:**

1. Order và snapshot phải được lưu trước bất kỳ lần thu tiền nào.
2. Một khoản ngân hàng chỉ có một tác động tài chính; một Order chỉ chấp nhận số tiền phải thu đúng snapshot.
3. ORDER thanh toán trực tiếp không tăng ví, tích lũy nạp, khuyến mại TOPUP hoặc hoa hồng nạp tiền.
4. Cấp phát theo từng đơn vị item với khóa ổn định, sau thanh toán; lỗi mail không làm cấp dịch vụ lại.
5. Snapshot giá đã chốt không bị cập nhật bằng catalog mới; muốn đổi cấu hình/giá phải tạo phiên xác nhận mới, không tự tăng tiền thu.

## 5. Database và migration dự kiến

Đây là **đề xuất**, chưa tạo hoặc chạy migration. Trước khi chốt migration phải inventory schema staging lần nữa, xác minh engine/index và các bảng tương đương.

| Bảng đề xuất | Vai trò / trường chính | Ràng buộc quan trọng |
|---|---|---|
| `commerce_cart_items` | user, product_type, product_id, config JSON allowlist, quantity, cycle, revision | Cart đăng nhập; update/delete luôn có user_id; revision chống ghi đè tab khác |
| `commerce_orders` | user, mã công khai ngẫu nhiên, request key, tổng tiền, currency, ba trục trạng thái, expiry | Unique order code và khóa tạo đơn bền vững theo người dùng |
| `commerce_order_items` | snapshot tên/gói/giá/cấu hình/chu kỳ/provider, quantity, line total | Không đọc catalog để thay nội dung lịch sử; không lưu secret provider trong snapshot |
| `commerce_payments` | purpose TOPUP/ORDER, method, reference, expected amount, trạng thái, Order/user, ledger/receipt link | Reference riêng; chốt Order và effect tiền cùng transaction |
| `commerce_payment_events` | provider, event ID chuẩn hóa, payload hash, dữ liệu đối soát được bảo vệ, trạng thái xử lý | Unique provider + stable event ID; replay khác payload phải review |
| `commerce_fulfillments` | item, unit_index, operation key, provider, attempt/lease, trạng thái, resource ID | Unique item + unit; idempotency không hết hạn chỉ vì xóa cache request |
| `commerce_waitlist` | user, sản phẩm, cấu hình, số lượng, trạng thái, mốc thông báo | Không tạo payment mặc định; không tự thu tiền khi có hàng |
| `commerce_order_events` | actor, action, order, before/after đã lọc, reason, timestamp | Audit append-only; không chứa mật khẩu/payload nhạy cảm nguyên bản |
| `commerce_reservations` | SKU/config, order/item/unit, lượng giữ, expiry, status | Khóa tồn kho/slot theo nguồn cấp; không giữ vô hạn cho QR không trả tiền |
| `commerce_refunds` | payment gốc, amount, reason, approval, ledger/payout reference, status | Tổng hoàn không vượt tiền đã thu; thao tác lặp không hoàn hai lần |

Tái sử dụng `users`, `log_balance`, `invoices`, `tbl_invoices`, các bảng dịch vụ và outbox. Các bảng commerce không phải ví/billing thứ hai. Chi tiết ánh xạ hóa đơn cũ và payment mới cần được kiểm thử đối chiếu trước khi bật báo cáo.

Tiền mới dùng số nguyên VNĐ / DECIMAL scale 0, không dùng float làm căn cứ so tiền. Giữ giới hạn tương thích `users.money` INT; không tự đổi toàn bộ cột ví trong đợt này. Không ghi dữ liệu lịch sử giả hoặc tự backfill Order theo suy đoán từ chuỗi mô tả hóa đơn.

## 6. Thiết kế từng luồng

### 6.1 Cart và Buy Now

- Add/update/remove chạy theo người đăng nhập, CSRF và revision; không tin tên gói/giá do frontend gửi.
- VPS có thể nhiều đơn vị cùng cấu hình; mỗi đơn vị có fulfillment key riêng. Hosting với một tên miền cụ thể phải quantity 1; không nhân số lượng cùng domain thành nhiều tài khoản WHM.
- Mỗi item giữ chu kỳ riêng; báo giá tổng hợp tách giá đơn vị/chu kỳ, số lượng và line total. Cấu hình khác nhau là item khác.
- Checkout lấy giá mới và availability mới; giá thay đổi cần khách xác nhận lại. Buy Now dùng cùng Order service, không bỏ qua bước tạo Order.
- Không xóa cart trước khi Order đã lưu thành công; mọi request lặp trả cùng Order, không tạo thêm khoản phải thu.

### 6.2 Wallet Payment

Order awaiting_payment -> khóa tài khoản và Order theo thứ tự thống nhất -> xác minh snapshot/expiry/stock/payment -> ghi payment + trừ `users.money` có điều kiện đủ tiền + ledger âm + audit/outbox công việc -> commit.

Không gọi `RemoveCredits()` legacy để thay cho transaction này. Có thể trích helper ghi ledger/khóa từ workflow an toàn đã có; không viết một ví mới. `DB::transaction()` hiện không hỗ trợ nested transaction, nên adapter cần phân biệt hàm điều phối transaction với hàm `_locked` chạy bên trong transaction đang mở.

Hai request thanh toán song song, kể cả một ví và một webhook, phải khóa cùng Order: chỉ một khoản được nhận cho Order. Khoản ngân hàng đến sau khi ví đã trả phải được ghi nhận đối soát/hoàn đúng nguồn, không bỏ mất hoặc cộng ví tự động.

### 6.3 Direct QR và SePay

Reference mới có namespace không giao nhau, ví dụ `VNXO...` cho Order, `VNXT...` cho TOPUP intent. Bộ phân loại dùng reference đã lưu, không giải mã một dãy số bất kỳ thành user ID. QR TOPUP legacy được giữ qua nhánh tương thích rõ ràng.

Webhook: xác thực raw bytes -> kiểm kiểu payload/tài khoản nhận/chiều tiền -> lưu event bền vững có unique key -> phân loại purpose -> xử lý transaction tài chính -> commit -> phản hồi nhanh. Không chờ cấp phát hoặc SMTP trong webhook.

| Tình huống | Xử lý bắt buộc |
|---|---|
| ORDER đúng reference, đúng số tiền, còn hợp lệ | Chốt payment/Order; tạo jobs một lần; ví không đổi |
| TOPUP đúng mã | Gọi settlement nạp ví hiện có qua lớp ingest chung, giữ quy tắc nợ/khuyến mại hiện hành |
| Chữ ký sai / tài khoản nhận sai / tiền ra | Không có effect tiền hoặc job; phản hồi đúng loại lỗi/ignored |
| Replay cùng event | Đọc trạng thái đã lưu; không thu/cộng/cấp lại; retry xử lý event chưa xong được kiểm soát |
| Thiếu/thừa tiền, mã mâu thuẫn, đã hủy/hết hạn/đã trả bằng phương thức khác | Lưu để đối soát, không cấp phát, không tự đổi thành nạp ví |

Một lần chuyển tiền phải có alias đối chiếu với `invoices.trans_id` cũ để đổi chuẩn định danh không vô tình cộng lại giao dịch đã xử lý. Đối với job pull ngân hàng cũ, phải thống nhất nguồn settlement hoặc chuyển sang đọc/đối soát sau khi chủ nhiệm duyệt cấu hình; không tự tắt job production.

Đối chiếu tài liệu SePay chính thức cho thấy cơ chế HMAC hiện dùng đúng công thức timestamp + raw body. Tài liệu cũng quy định `id` ổn định qua retry/replay và phân biệt nó với `referenceCode`. Đây là lý do cần kế hoạch chuyển định danh có alias, không chỉ thay một dòng code:

- [Xác thực SePay](https://developer.sepay.vn/vi/sepay-webhooks/xac-thuc).
- [Payload, ID và phản hồi webhook](https://developer.sepay.vn/vi/sepay-webhooks/tich-hop-webhook).
- [QR theo đơn](https://developer.sepay.vn/vi/sepay-webhooks/tao-qr-va-form-thanh-toan).
- [Môi trường thử SePay](https://developer.sepay.vn/vi/tien-ich-khac/test-mode/mo-phong-giao-dich).

Không thay credential, tạo webhook thật hoặc gửi giao dịch thử SePay trong giai đoạn audit này. Mặc định thử bằng payload tổng hợp ký với secret fixture; chỉ dùng Test mode của SePay khi được cấu hình riêng và cho phép.

### 6.4 Waitlist, Pre-order và nguồn cấp

Waitlist là nhu cầu nhận thông báo; Pre-order là Order type riêng với trạng thái waiting_stock. Cả hai mặc định **không thu tiền**. Khi có hàng, khách nhận thông báo từ outbox và mở lại bước báo giá/xác nhận; không tự tạo một Order đã trả tiền.

Pre-order có trả tiền chỉ được bật khi đồng thời có cờ cấu hình admin, ETA hợp lệ, chính sách hủy/hoàn theo phiên bản và khách chấp thuận. Thiếu một điều kiện phải fail closed. Tính năng này mặc định tắt và không tự bật khi migration chạy.

VPS/Hosting lấy nguồn cấp từ adapter hiện có. Nếu provider không trả stock có thể kiểm chứng, UI thể hiện “Chưa xác minh nguồn cấp” hoặc cho đăng ký chờ, không dựng số lượng còn hàng. Khả năng giữ tài nguyên của provider hiện tại: **Chưa xác minh**.

Reservation cục bộ có TTL, khóa SKU và kiểm lại stock trước checkout. Sau khi thanh toán vẫn phải xử lý tình huống provider hết hàng, vì không có transaction phân tán giữa ngân hàng, Vynx và provider.

### 6.5 Provisioning, retry, hoàn tiền

Một job cho mỗi đơn vị dịch vụ. Worker chỉ nhận job khi payment được xác minh và Order chưa bị khóa/hủy không hợp lệ. Trước gọi mạng ghi dispatching và lease; sau kết quả cập nhật service/job/audit theo transaction ngắn.

| Kết quả | Hành động |
|---|---|
| Provider xác nhận thành công, dữ liệu đủ | Lưu service đúng user; ghi resource mapping; hoàn tất đúng unit, không gọi lại provider |
| Provider từ chối chắc chắn, chưa tạo tài nguyên | failed; cho admin retry sau kiểm tra tồn kho hoặc mở refund theo chính sách |
| Timeout/JSON lỗi/crash sau gửi | review; không tự dispatch lại chỉ vì worker lease hết |
| Provider đã tạo nhưng lưu DB lỗi | Đối soát/adopt tài nguyên bằng external reference, không tạo bản sao |
| Mail/thông báo lỗi | Retry outbox riêng; không đổi payment và không tạo lại dịch vụ |

Tái sử dụng `TdhostAPI::createOrder`, adapter VPS nội bộ, `createHostingViaAPI`, chuẩn phân loại `vynx_hosting_outcome`, nguyên tắc trong `vps_reconciliation_*`, các bảng dịch vụ và cơ chế email hiện có. Không dùng HTTP gọi vòng vào `/model/order/...` để cấp đơn đã thanh toán.

Refund wallet ghi ledger dương có khóa chống lặp, chỉ sau khi chắc chắn chưa có dịch vụ hoặc provider đã hủy. Refund QR trực tiếp mặc định là quy trình hoàn về ngân hàng/đối soát có bằng chứng; không tự chuyển khoản đã trả trực tiếp thành số dư ví. Chưa có tích hợp API hoàn tiền ngân hàng được xác minh nên không hứa hoàn tự động.

## 7. API và màn hình dự kiến

Tất cả đường dẫn dưới đây là **đề xuất mới**, không phải endpoint đã hoạt động.

| Nhóm | API / màn hình | Guard chính |
|---|---|---|
| Catalog và Cart | GET availability/quote; GET `/cart`; POST add/update/remove | Auth, CSRF cho ghi, config allowlist, quantity/cycle/ownership |
| Tạo Order | POST checkout từ cart / Buy Now; GET `/customer/orders`; GET chi tiết Order | User ID từ session, nonce bền vững, snapshot, policy và expiry |
| Thanh toán | POST pay-wallet / create-QR-intent; GET trạng thái thanh toán chính chủ | Khóa cùng Order, không tin trạng thái frontend, không lộ payload ngân hàng |
| Chờ hàng | POST join/cancel/continue; GET danh sách của khách | Không tự thu tiền, chống đăng ký lặp, tiếp tục phải báo giá lại |
| Admin | Danh sách/chi tiết Order, availability, waitlist/preorder; POST confirm/cancel/retry/reconcile/refund | Permission cố định đọc lại từ DB, CSRF, revision, lý do, audit; confirm không đồng nghĩa có quyền giả lập paid |

Trang Orders hiển thị tách ba trạng thái, từng item, chu kỳ, số lượng, số tiền và kết quả cấp dịch vụ. Một đơn nhiều item có thể partially_completed. Thông tin đăng nhập dịch vụ vẫn đi qua màn hình dịch vụ đã có và kiểm quyền hiện hành, không trả vào API danh sách Order hoặc payment polling.

## 8. Kế hoạch triển khai theo năm giai đoạn

### Giai đoạn 1 — Cart và Order nền, chưa bật thu tiền mới

**Mục tiêu:** khách thêm/sửa/xóa VPS/Hosting, Buy Now và tạo Order có snapshot trước tiền.

File/module dự kiến: `backend/services/commerce/catalog.php`, `cart.php`, `orders.php`, `core.php`; controller commerce; template cart và Orders; component Add to Cart trên hai trang sản phẩm; router và menu hiện có.

Migration chỉ tạo các bảng Cart/Order/item/audit/reservation sau inventory staging. Không tự chạy DDL trong bootstrap/request. Mặc định feature flags tắt. Tiêu chí: đầu vào giá giả bị bỏ qua; thiếu thông tin hoặc sai chu kỳ/số lượng bị từ chối; giá đổi báo lại; request trùng trả cùng Order; không đổi ví hoặc gọi provider. **Ưu tiên P0.**

### Giai đoạn 2 — Payment và SePay ingress

**Mục tiêu:** Wallet và Direct QR cùng chốt Order nhưng không trộn mục đích tiền.

Module: `commerce/payments.php`, `webhooks.php`; mở rộng callback SePay và nhánh tương thích TOPUP; tái sử dụng xác thực HMAC/API key, ledger/transaction và QR hiện có. Migration Payments/Event/Refund có unique constraints và preflight.

Nghiệm thu: đúng/thừa/thiếu tiền; webhook giả/trùng/đảo thứ tự; hai người có cùng số tiền; nhiều request trả tiền song song; QR và ví cùng trả một Order; lỗi ledger rollback; Direct Payment không tăng ví/tích lũy nạp. **Ưu tiên P0.**

### Giai đoạn 3 — Fulfillment bridge, đối soát và tương thích luồng cũ

**Mục tiêu:** payment đã chốt mới cấp VPS/Hosting, không thu ví lần nữa.

Module: `commerce/fulfillment.php`, adapter VPS/Hosting; trích phần cấp phát/lưu dịch vụ từ workflow hiện có; worker CLI; outbox; hook `buyvps.php`, `buyhosting.php` và JS hiện hành khi bật cờ chuyển đổi. Giữ hành vi cũ khi cờ tắt.

Nghiệm thu: unpaid không tạo service; paid retry không tạo trùng; quantity VPS N tạo đúng N unit; Hosting domain không trùng; thành công một phần; timeout/crash sau dispatch; DB lỗi sau provider success; refund không chạy khi kết quả provider chưa rõ. Rà gia hạn/nâng cấp VPS/Hosting và chốt phạm vi mapping vào Orders, không âm thầm bỏ qua endpoint mua legacy. **Ưu tiên P0.**

### Giai đoạn 4 — Availability, Waitlist và Pre-order

**Mục tiêu:** hết hàng/chưa xác minh không bị thu tiền; có hàng khách nhận thông báo và tự tiếp tục.

Module: `commerce/availability.php`, `waitlist.php`, UI khách/admin, outbox notification; migration waitlist nếu chưa có tương đương. Tách nhánh trả trước với điều kiện chính sách/ETA cấu hình rõ.

Nghiệm thu: mặc định không có payment/debit; nhiều khách tranh slot cuối; TTL reservation; thông báo không lặp; price change khi tiếp tục; thiếu ETA/chính sách không bật trả trước; cancelled waitlist không tự quay lại. **Ưu tiên P1, nhưng bắt buộc trước nghiệm thu toàn bộ yêu cầu.**

### Giai đoạn 5 — Admin, hồi quy, nghiệm thu staging và gói phát hành

**Mục tiêu:** hoàn chỉnh thao tác quản trị, báo cáo và khả năng rollback.

Module: Orders admin/customer, audit, quyền, reconciliation/refund; dashboard tài chính hiện có và tài liệu phát hành. Không cộng tiền vào dashboard hai lần khi một Order vừa có payment vừa có service invoice.

Nghiệm thu: khách không xem/đổi đơn người khác; staff/AI không tự nâng quyền; admin không xác nhận paid chỉ bằng lời khai; tests desktop/mobile và sáng/tối; tìm kiếm/phân trang; toàn bộ kiểm thử tiền cũ vẫn đạt. Lập manifest/hash, hướng dẫn migration và rollback; **chưa deploy production** nếu chưa có yêu cầu riêng. **Ưu tiên P0 cho phát hành.**

## 9. Ma trận kiểm thử cần có trước nghiệm thu

| Luồng | Trường hợp bắt buộc | Bằng chứng đạt |
|---|---|---|
| Cart/Quote | Thêm/xóa/sửa; cấu hình khác; qty/cycle sai; giá giả; gói tắt; quote thay đổi; tab sửa cùng lúc | Nội dung đúng DB; 409 khi revision/giá cũ; không tiền/service thay đổi |
| Tạo Order | Cart/Buy Now; nhiều loại item; replay; snapshot không đổi sau catalog update; lỗi giữa transaction | Một Order; tổng bằng tổng item; rollback sạch |
| Ví | Đủ/thiếu tiền; tài khoản khóa; bấm hai lần; hai Order cùng ví; rollback ledger; concurrent TOPUP | Không âm ví, không trừ hai lần, before/change/after khớp |
| QR/Webhook | HMAC/API key; sai tài khoản; out; mã mâu thuẫn; tiền lẻ/âm/overflow; event replay; thiếu/thừa/trễ; ví trả trước; event pending sau crash | Không có effect sai; inbox/audit bền vững; Direct Payment không cộng ví |
| Fulfillment/Preorder/Admin | Nhiều worker, quantity, paid/unpaid, timeout, provider rejection, DB fail, mail fail; waitlist không thu; policy/ETA; owner/RBAC/CSRF | Không cấp trước trả tiền, không tạo trùng, không retry mù, audit đầy đủ |

Không dùng giao dịch thật hoặc tạo dịch vụ thật làm test. SePay Test mode và sandbox nhà cung cấp là bước riêng, chỉ bật khi được cấu hình/cho phép; mock pass không được báo là đã xác minh API live.

### Baseline đã chạy trong lượt audit

| Bộ test có sẵn | Kết quả | Phạm vi |
|---|---|---|
| `php -d disable_functions=curl_init,curl_exec,mail tests/sepay-security.php` | 18/18 | HMAC/timestamp, parser mã nạp và ID giao dịch hiện tại |
| `php -d disable_functions=curl_init,curl_exec,mail tests/vps-checkout.php` | 41/41 | Khóa ví, rollback, chống lặp, concurrency và settlement TOPUP |
| `php -d disable_functions=curl_init,curl_exec,mail tests/vps-order-workflow.php` | 22/22 | Queue/duyệt VPS, bảo vệ quyền, demo adapter và mock mail |

Tổng **81/81 ca nền**, không phải 81 ca nghiệm thu Cart/Direct Payment mới. Các log “requires reconciliation”/“email failed” trong bộ thử là lỗi chủ động gây ra để kiểm tra rollback/review. Không có lỗi kiểm thử ngoài dự kiến trong ba bộ trên.

## 10. Hướng dẫn phát hành an toàn sau khi triển khai xong

1. **Preflight:** chốt source/commit, inventory schema thật, xác nhận InnoDB/index, cấu hình provider và lịch bank/SePay; backup SQL và runtime ngoài web root. Không ghi credentials vào manifest.
2. **Staging:** dùng DB riêng, tài khoản giả, mail sink, mock provider/SePay; chạy migration có kiểm tra trước/sau, rerun idempotent và toàn bộ test matrix. Không dùng session hoặc callback live trên staging.
3. **Expand:** áp dụng bảng/cột bổ sung với feature flags còn tắt. Đối chiếu số hàng/hash các trường tài chính; không sửa hoặc xóa lịch sử. Cài worker CLI ở trạng thái chưa dispatch.
4. **Cutover có kiểm soát:** sau phê duyệt production riêng, bật đường tạo Order trước, xác minh alias TOPUP; bật từng phương thức trả tiền rồi fulfillment/waitlist. Worker có giới hạn batch, timeout, quyền và alert. Không tự restart/tắt dịch vụ khác.
5. **Rollback:** ngừng nhận đơn mới/dispatch theo cờ, giữ inbox thanh toán và jobs chưa rõ kết quả để đối soát; phục hồi runtime tương thích. Không drop bảng mới, không khôi phục dump đè lên giao dịch vừa phát sinh, không biến khoản ORDER đã nhận thành TOPUP. Bảo toàn bằng chứng trước mọi xử lý hoàn tiền.

## 11. Những điểm còn cần xác minh

API availability/reservation/idempotency thật của nhà cung cấp VPS/WHM; schema đầy đủ và flags staging; lịch bank pull/SePay và webhook filters thực tế; giới hạn số lượng/TTL phù hợp hoạt động kinh doanh; chính sách ETA/hủy/hoàn cho preorder trả trước. Không cần cung cấp secret trong chat để xác minh các hợp đồng này.

Không đưa Domain trở lại phạm vi. Với provider chưa có chứng cứ availability hoặc idempotency, hệ thống phải hiện unknown/review và chặn thao tác có rủi ro, không tự hứa hàng còn hoặc đã cấp thành công.

## 12. Trạng thái tại thời điểm kết thúc audit, trước triển khai

**Đã xong:** audit source/schema local, phân biệt hai repo, chốt VPS/Hosting, đối chiếu tài liệu SePay chính thức, chạy baseline 81 ca, soạn kiến trúc và kế hoạch trước triển khai.

**Chưa làm:** code Cart/Orders/Direct Payment/Waitlist mới; tạo/chạy migration mới; gọi API live; commit, push hoặc deploy. Đây là mốc xem xét kiến trúc trước khi thay hệ thống tiền, không phải báo cáo hoàn thành nền tảng commerce.

## 13. Cập nhật Giai đoạn 1 sau khi chốt phạm vi

Người dùng xác nhận staging Tailscale `http://100.118.136.32:8097`. Đã đọc metadata thực tế của `C:/Sites/VynxDemo`, database `vynx_demo_midterm_20261120`: 62 bảng, chưa có Cart/Orders tổng quát tương đương. Source hiện tại vẫn ở commit audit `a04612675e3e88f6b3ef0bf94e3c7644f0a0f9b5` trước các chỉnh sửa của đợt này.

Giai đoạn 1 bổ sung module Commerce riêng, cờ mặc định tắt: Cart, báo giá/revision, Order chưa thanh toán, snapshot, lịch sử/chi tiết khách, quản trị đơn, đăng ký chờ tối thiểu. Theo bổ sung mới nhất của người dùng, khách chọn các dòng cần mua: chỉ checkout khi tất cả dòng **được chọn** đều available; unknown/out_of_stock/maintenance trong tập đó đều chặn. Món không chọn được giữ trong giỏ. Không giữ tài nguyên; quan sát nguồn cấp/quote có hạn dùng. Không thay ví/SePay/cấp phát hoặc triển khai production.

Đã thêm khung từng sản phẩm, Lưu/Xóa giỏ tại chỗ không reload và đồng bộ Orders với giao diện tài khoản. Chuẩn bị nghiệm thu theo `docs/VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md`; chưa được phép commit/push/deploy và chưa lập kế hoạch Giai đoạn 2 trước người dùng phê duyệt.

Xem đầy đủ schema, file, chính sách, kiểm thử, local/staging, worker đề xuất và rollback trong [báo cáo bàn giao Giai đoạn 1](VYNXCLOUD_COMMERCE_PHASE1_HANDOFF_2026-11-21.md). Các mục Giai đoạn 2 trở đi trong tài liệu này vẫn là kế hoạch, chưa được thực hiện.
