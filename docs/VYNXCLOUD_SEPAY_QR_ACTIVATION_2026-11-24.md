# VYNXCLOUD — Mở QR mua hàng và nạp ví

Ngày: **24/11/2026**, múi giờ Asia/Bangkok.

## Phạm vi và trạng thái

Người dùng đã xác nhận mở QR thật cho mua VPS/Hosting và nạp ví sau khi kiểm tra đạt. Đã bật cấu hình nhận trên server lúc **15:57:44**. Chưa thực hiện chuyển khoản thật hoặc giả lập giao dịch có số tiền trên production trong lượt này.

Giữ webhook `/api/sepay/webhook`, tài khoản MBBank đuôi `1220`, tiền tố `DH` cho nạp ví và `ORDER` cho đơn hàng. Không đổi khóa HMAC, không dùng webhook của `meowtaixu.dev`, không sửa giao dịch hoặc số dư lịch sử.

Hệ thống vẫn ở chế độ đồ án/cấp dịch vụ nội bộ. Việc mở nhận tiền không tự đổi sang nhà cung cấp thật, không tạo máy VPS hay tài khoản WHM thật.

## Vấn đề và thay đổi

Trước lượt này, ngân hàng và nguồn ghi sổ đã được chuẩn bị, nhưng `commerce_sepay_enabled`, `bank_status` và cờ riêng của bản đồ án còn đóng. Guard chỉ cho phép webhook khi được duyệt, chưa cho API trạng thái nạp ví đi qua dù cờ thanh toán đã bật.

| Thành phần | Thay đổi |
|---|---|
| `backend/services/presentation_environment.php` | Khi bản đồ án công khai được duyệt, chỉ cho hai route `/api/sepay/webhook` và `/api/deposit/status` qua guard; không mở cả nhóm API |
| Config riêng trên server | Thêm `VYNX_PROJECT_PAYMENTS_ENABLED=true`; không đưa config chứa bí mật vào Git hoặc tải về máy |
| `commerce_sepay_enabled` | `0` → `1` |
| `bank_status` | `0` → `1` |
| `commerce_payment_audit` | Thêm sự kiện `project_qr_activated` |

Hai option nhận tiền được cập nhật cùng transaction với audit. Nếu audit lỗi, transaction rollback cả hai option; đã thử bằng lỗi có chủ đích trên database tách biệt.

`commerce_phase2_enabled=1` được giữ nguyên. Không đổi bank/gateway/ownership/cutoff đã chốt ở bước trước. Không sửa scheduler, webhook controller, Payment Worker hoặc MEOW-AI trong lượt này.

## Kiểm thử đã chạy

| Nhóm | Kết quả |
|---|---|
| HTTP Commerce/Payment/Provisioning hiện có | **126/126 đạt** trên DB/session loopback riêng |
| `tests/sepay-security.php` | **18/18 đạt** |
| `tests/presentation-payments.php` và fixture router | **12/12 đạt**: cờ đóng/mở, chỉ đúng route, bản riêng vẫn khóa, route bot bản công khai không bị chặn thêm |
| Thao tác bật cấu hình trên schema clone | **8/8 đạt**: quyền duyệt, proof HMAC thiếu/quá hạn, rollback do audit lỗi, giữ ví/ownership, không tạo Payment hoặc sửa tiền, chống chạy lặp |
| HMAC qua HTTPS production với dữ liệu KHÔNG phải giao dịch | **4/4 đạt**, chi tiết bên dưới |

### Phép thử HMAC không ghi tiền

Signer chạy riêng trên server, đọc khóa đang lưu trong file riêng vào bộ nhớ; không in khóa, chữ ký hoặc nội dung file. Gửi raw body JSON cố ý không hoàn chỉnh, không có mã giao dịch, tài khoản hay số tiền. Website phải kiểm chữ ký trước khi đọc JSON và xử lý nghiệp vụ.

| Request | Kết quả mong đợi và đã nhận |
|---|---|
| Chữ ký đúng bằng khóa đang lưu | HTTP 400, `Invalid JSON payload`: đã qua bước xác thực, dừng trước xử lý Payment/inbox |
| Chữ ký sai | HTTP 401 |
| Thiếu chữ ký | HTTP 401 |
| Chữ ký đúng nhưng timestamp cũ | HTTP 401 |

Thực hiện khi `commerce_sepay_enabled=0`, `bank_status=0`, account đã có ownership SePay; sau khi cả bốn phép thử và fingerprint đạt mới bật nhận tiền. Không gửi giao dịch ngân hàng giả vào production, không phát lại giao dịch ngày 14/10.

**Giới hạn:** phép thử chứng minh khóa đang lưu được tiến trình web dùng đúng qua HTTPS/proxy. Nó không phải một webhook mới do SePay LIVE ký. Lần SePay LIVE thực sự gửi giao dịch và ghi tiền vẫn cần nghiệm thu bằng giao dịch nhỏ do chủ tài khoản tự chuyển. Không khẳng định toàn bộ luồng LIVE đã nghiệm thu chỉ dựa vào phép thử này.

## Kiểm tra sau khi mở

- Website và login: HTTP **200**; không bảo trì, tiến trình web vẫn Running.
- Webhook GET: HTTP **405**, đã qua guard và vẫn từ chối sai phương thức.
- API trạng thái nạp ví khi chưa đăng nhập: HTTP **401**, không còn bị guard trả 503, không bỏ xác thực khách.
- Worker tự chạy sau thời điểm bật, kết quả **0**, heartbeat `ok` lúc **15:59:36**. Wallet, QR đơn, nạp ví và chốt chống cron song song đều bật đúng.
- Paid chưa cấp, inbox chờ, payment/fulfillment Review và yêu cầu hoàn: **0** ở lần đọc 15:59:40. Có **2 outbox thông báo ở Review**; không tự gửi lại vì có nguy cơ phát thông báo trùng. Đây không phải hai giao dịch tiền ở Review.

Fingerprint tổng số dư và số lượng bản ghi tài chính/dịch vụ trước–sau bước bật giống nhau. Đây là kiểm tra tổng hợp, không thay thế kiểm toán từng giao dịch. Chưa tự tạo đơn hoặc đăng nhập tài khoản khách trên production để thử mua.

## Nghiệm thu thực tế tiếp theo

1. Chủ tài khoản tải lại bằng Ctrl+F5, kiểm tra chọn được QR trong popup mua hàng và chọn được ngân hàng ở trang nạp ví.
2. Thử nạp **1.000đ đúng một lần**, đúng QR và nội dung hệ thống sinh. Min hiện tại 1.000đ, max 10.000.000đ. Không sửa mã nội dung chuyển khoản.
3. Kiểm tra trong tối đa **2 phút**: SePay có gửi webhook Vynx, inbox được xử lý, hóa đơn TOPUP và ledger ghi đúng một lần, ví tăng đúng chính sách hiện có. Nếu chưa ghi nhận, dừng thử, không chuyển lại.
4. Với lần thử thanh toán đơn tiếp theo, kiểm đúng số tiền và mã `ORDER` của đơn: Payment Paid, ví không tăng hoặc bị trừ thêm, worker cấp nội bộ đúng một lần.
5. Nếu SePay không gửi dù tiền đã vào, kiểm mẫu nhận diện `DH`/`ORDER` và độ dài hậu tố ở cấu hình công ty. Backend dùng `DH` + ID dạng số và `ORDER` + 24 ký tự; hiện chưa quan sát trực tiếp độ dài hai mẫu LIVE sau khi người dùng thêm lại `DH`.

## Backup, vận hành và rollback

Thư mục riêng trên server:

`C:/Sites/VynxCloud-secrets/releases/sepay-qr-enable-20261124-27e6f9c1/`

Chứa backup config và guard, `options-before.json`, hash runtime trước/sau, proof HMAC `auth-passed.json`, kết quả `opened.json`, hai patch nhỏ và công cụ CLI. Backup config chỉ ở server ngoài webroot; không sao chép về local, không commit.

Đọc trạng thái, không xử lý tiền:

```powershell
ssh -o BatchMode=yes vynx-azure "C:/Tools/php82/php.exe C:/Sites/VynxCloud-secrets/releases/sepay-qr-enable-20261124-27e6f9c1/ops.php --mode=status"
```

Trước bước mở, nếu HMAC hoặc lint không đạt, script phục hồi đúng hai file runtime đã backup, chỉ khi hash xác nhận chưa có sửa đồng thời và các cổng DB vẫn đóng. Đã không cần dùng nhánh phục hồi này trong lần chuẩn bị thành công.

**Sau khi đã mở:** không chạy lại công cụ cấu hình cũ vốn yêu cầu QR tắt. Không khôi phục đè database, không xóa inbox/Payment/ledger/audit, không bỏ ownership để mở lại bank cron. Nếu có sự cố, đọc trạng thái và đối soát Payment/inbox/intents đang chờ trước khi đóng pipeline hoặc phục hồi flag/runtime. Nếu đã có khách chuyển tiền, phải giữ khả năng tiếp nhận và xử lý các khoản đang đi tới, hoặc lập phương án đối soát thủ công; không xem việc ẩn QR là đã giải quyết các khoản khách đã chuyển.

Hai patch có thể đảo riêng khi đã xác nhận đủ điều kiện rollback và không có sửa đồng thời; không sao chép toàn bộ config backup lên config mới nếu có thay đổi khác sau lần phát hành.

## Source và Git

Source chính: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, repo `EmBeHocCode/vynx`. Không dùng LittleCloud MVC.

File mới của lượt này: `tests/presentation-payments.php`, `tests/fixtures/presentation-payments-router.php`, tài liệu này. File runtime sửa: `backend/services/presentation_environment.php`. Private operations/test activation ở thư mục Temp và server releases, không phải endpoint web.

Chưa tạo commit/push trong lượt bật cấu hình này. Các thay đổi sẵn có ở dashboard support, đồng bộ giờ worker và installer được giữ nguyên, không bị gộp hoặc hoàn tác.
