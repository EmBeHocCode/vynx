# Ổn định thanh toán VYNXCLOUD

Ngày: 24/11/2026. Phạm vi: VPS và Hosting, phát triển và kiểm thử cách ly.

**Ghi chú phát hành:** các mục bên dưới ghi lại mốc kiểm thử local trước khi deploy. Theo yêu cầu tiếp theo của chủ website, code `c021e712` đã được commit/push và phát hành lên production; xem [biên bản phát hành](VYNXCLOUD_PAYMENT_STABILITY_RELEASE_2026-11-24.md). Giới hạn về recovery và đối soát API tự động vẫn còn hiệu lực.

Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, repository `EmBeHocCode/vynx`, nhánh `codex/vynx-catalog-release-20261026`, HEAD đối chiếu `70c76fd3`. Bản sửa nằm trong working tree, chưa commit/push/deploy.

## 1. Đọc nhanh: bản này làm được gì?

Khách đã chuyển tiền không nên bị bỏ chờ chỉ vì shop tạm ngưng tạo thanh toán mới. Bản này tách hai việc đó, giữ nguyên xử lý ví và đơn đang có.

Thêm đối soát chỉ đọc: hỏi API SePay xem có giao dịch nào chưa có webhook phù hợp trong Vynx. Kết quả được lưu thành chứng cứ cho Admin, **không tự cộng ví, đánh dấu Paid hoặc tạo dịch vụ**.

Đây chưa phải bản khôi phục tiền tự động hoàn chỉnh. Khoản 10.000đ đang chờ trên website thật chưa được xử lý bởi bản sửa này. Không có thay đổi production, sửa cấu hình SePay, chuyển tiền, commit hoặc deploy trong đợt này.

## 2. Luồng hoạt động

### Nhận tiền qua webhook

SePay gửi thông báo → controller kiểm chữ ký trên raw body → lưu inbox bền → trả đã tiếp nhận → worker kiểm ngân hàng, nội dung, số tiền, trạng thái → ghi ví hoặc trả tiền đơn bằng service hiện có.

- TOPUP: vẫn dùng `sepay_apply_payment`, ghi hóa đơn, ledger và các hiệu ứng đã có.
- ORDER: vẫn dùng Payment Service. QR không cộng ví; Order Paid mới được fulfillment xử lý.
- Wallet: vẫn khóa Order và tài khoản trong transaction; cùng payment key trả lại kết quả cũ, không trừ lần hai.
- Callback mâu thuẫn: giữ payload ban đầu; nếu đã cài migration mới thì lưu thêm payload xung đột riêng. Không sửa số tiền lịch sử.
- Cron ngân hàng vẫn chịu cơ chế một nguồn ghi sổ hiện có. Không mở cron dự phòng song song với SePay.

### Phát hiện webhook bị thiếu

CLI staging → API SePay v2, chỉ GET → đọc đủ các trang trong cửa sổ thời gian cố định → kiểm đúng UUID tài khoản ngân hàng, số tài khoản, gateway, ngày, số nguyên VND → lưu chứng cứ có chống trùng.

Trạng thái chứng cứ:

| Trạng thái | Nghĩa là gì? | Có tác động tiền không? |
|---|---|---|
| `missing` | Chưa thấy webhook phù hợp | Không |
| `possible_match` | Có webhook giống nhiều trường, nhưng chưa chứng minh là cùng lần chuyển | Không |
| `conflict` | Một UUID API trả lại dữ liệu nghiệp vụ khác lần trước | Không |
| `ignored` | Giao dịch tiền ra | Không |

ID webhook là số, ID API v2 là UUID. Reference ngân hàng không được bảo đảm duy nhất. Vì thế bản này không biến dữ liệu API thành webhook giả, cũng không coi cùng số tiền/reference/ngày là đủ để tự cộng tiền.

`possible_match` không có nghĩa đã đối soát thành công. Cần cơ chế xác nhận danh tính giao dịch giữa hai nguồn trước khi cho phép recovery tự động.

## 3. Công tắc vận hành

Các option mới nằm trong bảng `options`; chưa có form cho phép sửa chúng trong Cpanel. Không thay credential hoặc tự bật các option trên production.

| Option | Tác dụng | Khi chưa cấu hình |
|---|---|---|
| `commerce_new_payments_enabled` | `0` ngừng tạo thanh toán đơn mới bằng ví và QR | Theo hành vi cũ |
| `commerce_new_wallet_enabled` | `0` ngừng thanh toán ví mới | Cho phép nếu Phase 2 đang bật |
| `commerce_new_sepay_enabled` | `0` ngừng tạo QR đơn mới | Theo các cờ SePay hiện có |
| `commerce_new_topup_enabled` | `0` ẩn/ngừng form hướng dẫn nạp ví mới | Theo `bank_status` |
| `commerce_sepay_receive_enabled` | `1` tiếp tục nhận và xử lý webhook; `0` dừng cả hai | Kế thừa `commerce_sepay_enabled` |

Khi cần ngừng bán nhưng vẫn nhận tiền khách đã chuyển: giữ Phase 1/2 và `commerce_sepay_receive_enabled=1`, dùng cờ `commerce_new_*` để dừng thu mới. Không dùng tắt Phase 2 thay cho tạm ngưng bán.

Tắt nhận webhook trả lỗi để provider có thể retry; worker không tiêu hao số lần retry của inbox trong thời gian chủ động pause. Không đổi `commerce_bank_ownership` sang cron để né lỗi.

QR còn hạn đã phát hành vẫn xem được trên trang đơn khi ngừng tạo mới. Khách thấy hướng dẫn không chuyển lại. Yêu cầu Wallet đã chốt với cùng payment key vẫn lấy được kết quả, kể cả lúc dừng thu mới hoặc worker chưa khỏe.

Lưu ý: ẩn form không khiến ngân hàng từ chối người đã biết nội dung chuyển tiền. Mọi khoản đến vẫn cần được tiếp nhận/đối soát.

## 4. Schema và tương thích

Migration: `backend/migrations/20261124_payment_reconciliation.sql`.

Chỉ thêm hai bảng InnoDB:

- `commerce_reconciliation_observations`: bằng chứng từ API, UNIQUE theo môi trường + UUID bank + UUID giao dịch; chỉ có liên kết gợi ý đến inbox, không liên kết quyết toán.
- `commerce_payment_event_conflicts`: payload callback xung đột, UNIQUE theo provider event ID + payload hash, liên kết về inbox gốc.

Không ALTER/xóa bảng ví, đơn, hóa đơn hoặc tài nguyên. Không ghi đè dữ liệu cũ. Khi chưa cài migration mới, thanh toán hiện tại vẫn chạy và dashboard báo đối soát chưa sẵn sàng.

Giữ UNIQUE reference của inbox cũ trong đợt này. Hai sự kiện khác nhau trùng reference cần đối soát thủ công; không tự coi là hai khoản được phép cộng. Chứng cứ thứ hai được giữ trong bảng conflict sau migration. Chưa có thao tác đóng/xử lý conflict trên giao diện.

Các bài kiểm thử dùng schema repository và DB MariaDB ngẫu nhiên, không phải xác nhận fresh schema production. Cần đọc lại schema thật và so sánh trước một release production mới.

## 5. Chạy local/staging

Từ thư mục source Vynx, PowerShell:

```powershell
& C:/xampp/php/php.exe tests/commerce-payment.php --stability
& C:/xampp/php/php.exe tests/commerce-golive.php
& C:/xampp/php/php.exe tests/sepay-security.php
& C:/xampp/php/php.exe tests/presentation-payments.php
& C:/xampp/php/php.exe tests/checkout-http.php --demo --golive-only --payment-stability
```

Các bộ test tự tạo DB `vynx_test_*`, dùng người dùng/ngân hàng giả và xóa riêng DB do chúng tạo. Không đọc config production; không gọi API ngân hàng, SMTP hoặc nhà cung cấp thật. API đối soát hiện được kiểm thử bằng transport giả lập đúng cấu trúc tài liệu; chưa phải lượt gọi Sandbox thật trong đợt này.

Dry-run schema (DB staging phải tồn tại và đã có Phase 1/2):

```powershell
& C:/xampp/php/php.exe scripts/commerce-reconciliation.php --database=vynx_staging_payment
```

Chỉ khi đã kiểm tra dry-run mới thêm `--apply-schema`. Script từ chối tên DB ngoài namespace `vynx_test_*`/`vynx_staging_*`, không nạp `config.php`.

Đối soát Sandbox:

```powershell
& C:/xampp/php/php.exe scripts/commerce-reconciliation.php --database=vynx_staging_payment --sandbox-read --bank-uuid=UUID_TAI_KHOAN_SANDBOX --from="2026-11-24 00:00:00" --to="2026-11-24 23:59:59"
```

Token Sandbox do người vận hành đưa riêng vào biến môi trường `SEPAY_RECONCILE_SANDBOX_TOKEN`; không nhập vào dòng lệnh, Git hoặc chat. Không lấy token từ phiên CLI người dùng để chép lên server. Script chỉ gọi host Sandbox, yêu cầu adapter demo cho cả Commerce/VPS/Hosting. DB staging phải có cấu hình bank phù hợp với bank Sandbox và các bảng go-live cho heartbeat.

Lượt quét tối đa 7 ngày, đọc hết trang và có khoảng nghỉ giữa các trang. API 429/401/5xx, metadata thiếu hoặc lỗi giữa trang làm lượt quét thất bại; không cập nhật mốc thành công. Bằng chứng đã lưu được giữ, chạy lại không nhân bản. Không sử dụng cursor khi chưa đọc đủ; lịch định kỳ nên quét cửa sổ chồng lấn để nhận cả giao dịch được đồng bộ trễ.

Preview:

```powershell
./scripts/preview-commerce.ps1 -Stability
```

Đây là website loopback dùng fixture cách ly. Script in URL và thư mục chạy. Dừng đúng phiên bằng `./scripts/preview-commerce.ps1 -Stop -RunDirectory THU_MUC_DA_IN`; không kill toàn bộ PHP/MySQL.

## 6. Theo dõi trong Cpanel

Mở **Đơn hàng dịch vụ → Giám sát thanh toán và cấp dịch vụ**:

- Kiểm tra thu mới bằng ví, QR và tiếp nhận webhook đang mở hay tạm ngưng.
- Kiểm tra worker thành công trong 2 phút; xem inbox chờ quá 2 phút.
- Xem số khoản API có nhưng thiếu webhook, số chứng cứ cần đối soát và lượt quét cuối.
- Xem đơn Paid chưa cấp, hoàn tiền chờ xử lý và thông báo lỗi theo phần có sẵn.

Mở **Đối soát thanh toán** để thấy 30 chứng cứ gần nhất cần kiểm tra. Chỉ người có `orders.view` và `finance.view` xem được. Không render raw payload, tài khoản ngân hàng hoặc token ra bảng này. Chưa có API import/duyệt chứng cứ từ browser.

Cảnh báo hiện tại là thông tin trên dashboard/monitor JSON, chưa có cảnh báo worker ngừng chạy gửi chủ động ra ngoài. Nếu worker chết thì không thể trông chính worker đó tự báo lỗi; release tiếp theo cần monitor độc lập.

## 7. Blocker trước khi phát hành thật

1. **Khoản tiền đang treo:** kiểm tra lại sự kiện, hóa đơn và ledger trên production chỉ đọc. Ưu tiên SePay gửi lại chính giao dịch đã xác minh. Nếu provider không hỗ trợ cần cơ chế recovery có bằng chứng định danh chéo nguồn, quyền phê duyệt, audit và transaction dùng chung; chưa được tự cộng từ chứng cứ API ở bản này.
2. **API server:** chưa cấu hình credential đọc giao dịch cho service production và mapping UUID bank đã duyệt. Chưa cài lịch đối soát production. Không sử dụng token trong profile CLI cá nhân làm credential chạy nền.
3. **Bộ lọc SePay:** backend đã tự phân loại ORDER/TOPUP; cần duyệt riêng việc bỏ bộ lọc code/prefix quá chặt, vẫn giữ bank và HMAC. Thay cấu hình không chắc phục hồi giao dịch cũ. Chưa sửa dashboard trong đợt này.
4. **ACK và xác nhận thanh toán:** endpoint hiện trả `success=true` sau lưu inbox, không phải sau quyết toán. Phải thống nhất cấu hình “Dùng để xác thực thanh toán” của SePay với mô hình bất đồng bộ này, kiểm thử trên Sandbox rồi mới sửa LIVE. Không tự đánh đồng ACK với Paid.
5. **Vận hành:** cần kiểm thử Sandbox thật sau thay đổi, cảnh báo ngoài worker, diễn tập provider/DB downtime và review/hoàn tiền; các trạng thái thiếu/giống/mâu thuẫn chưa có quy trình đóng hồ sơ hoàn chỉnh trong UI.

## 8. Kế hoạch release và rollback

Chưa thực hiện các bước dưới đây trên production:

1. Đọc lại source/schema/options và ownership thật; đối chiếu bản release, chốt người trực xử lý tiền và SLA. Backup DB/config riêng, kiểm tra khôi phục. Không ghi đè DB bằng staging.
2. Nghiệm thu fixture + Sandbox thật. Chốt mapping bank, HMAC, chính sách ACK/bộ lọc, cách phục hồi khoản thiếu và lịch đối soát. Chỉ tiếp tục nếu không có cơ chế cộng tiền hai nguồn.
3. Chọn cửa sổ phát hành: tạm dừng thu mới, giữ nhận webhook và worker cũ, chờ inbox có thể theo dõi được. Áp migration đã rà soát, thêm code tương thích và các cờ riêng đã duyệt. Không sửa credential tự động.
4. Kiểm tra sức khỏe, retry/duplicate, customer status và hậu xử lý. Người dùng/người vận hành quyết định mở từng kênh và thực hiện giao dịch nghiệm thu nhỏ nếu cần; agent không chuyển tiền thật.
5. Nếu lỗi: ngừng thu mới, giữ receipt/worker tương thích để giải quyết khoản đã đến; quay về artifact đã xác minh khi có kế hoạch cho inbox đang chờ. Giữ hai bảng chứng cứ, không xóa ledger, hoàn tác tiền hoặc trả DB về bản cũ sau khi có giao dịch mới. Không bật bank cron như writer thứ hai.

## 9. File thay đổi trong đợt ổn định

Code: `backend/services/commerce_payment.php`, `backend/controllers/callbacks/sepay.php`, `backend/services/site_settings.php`, `backend/services/commerce_monitor.php`, `backend/services/commerce_reconciliation.php`.

Giao diện: `frontend/public/assets/js/commerce-payment.js`, `frontend/components/commerce-payment.php`, `frontend/components/commerce-product.php`, `frontend/pages/admin/commerce.php`.

Migration/tooling: `backend/migrations/20261124_payment_reconciliation.sql`, `scripts/commerce-reconciliation.php`, `scripts/preview-commerce.ps1`.

Kiểm thử: `tests/commerce-payment.php`, `tests/fixtures/payment-stability-checks.php`, `tests/fixtures/checkout/payment-checks.php`, `tests/commerce-payment-browser.cjs`.

Các thay đổi bẩn có sẵn từ trước task được giữ nguyên, không được coi là code mới của đợt ổn định này.

## 10. Kết quả xác minh

| Nhóm | Kết quả |
|---|---|
| `commerce-payment.php --stability` | 92/92, gồm giao dịch trùng, race Wallet/QR, rollback, cờ pause/receipt, chặn cron khi pause, API giả lập và preflight |
| `commerce-golive.php` | 47/47, gồm không cấp khi unpaid, không cấp trùng, unknown provider và hoàn tiền |
| `sepay-security.php` | 18/18, gồm HMAC, timestamp và định danh legacy |
| `presentation-payments.php` | 12/12, guard thanh toán đồ án không phá route bot/hỗ trợ |
| HTTP preview `--demo --golive-only --payment-stability` | 131 PASS, 0 FAIL trước khi giữ môi trường preview |
| Playwright `commerce-payment-browser.cjs` | 4 nhóm PASS: sáng/tối 320/390/768/1440px, pause giữ QR cũ, webhook giả ký hợp lệ cập nhật Paid, Wallet; không reload/JS error |

PHP lint 12 file thay đổi/new PASS; JavaScript syntax check PASS; `git diff --check` không có lỗi whitespace. Kiểm thử API dùng dữ liệu giả, không phải chứng nhận nhận tiền LIVE. Bộ kiểm thử webhook trình duyệt cũng là request tự ký bằng key fixture, không phải webhook thật của SePay.

Preview được giữ tại `http://127.0.0.1:60155/login`, DB `vynx_test_http_19268333b84a4af2`, run directory `C:/Users/Meow/AppData/Local/Temp/vynx-commerce-preview-b7d91a531c2d4801`. URL chỉ dành cho máy local và chỉ tồn tại trong phiên này. Khách thử: `checkout-demo-9`; Admin thử: `checkout-demo-8`; mật khẩu fixture công khai dùng riêng local: `Test-only-login-123!`.

Tài liệu chính thức đã đối chiếu: [Danh sách giao dịch API v2](https://developer.sepay.vn/vi/sepay-api/v2/giao-dich/danh-sach), [Môi trường API](https://developer.sepay.vn/vi/sepay-api/v2/gioi-thieu), [Đối soát giao dịch](https://developer.sepay.vn/vi/sepay-webhooks/doi-soat-giao-dich). Các ví dụ đối soát bằng reference trên tài liệu không được dùng như bằng chứng uniqueness giữa hai nguồn trong bản này.
