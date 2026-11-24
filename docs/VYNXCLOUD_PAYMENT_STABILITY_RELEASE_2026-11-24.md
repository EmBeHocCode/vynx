# Phát hành ổn định thanh toán — 24/11/2026

## Kết quả

Đã phát hành code **`c021e71204bd2b1e3cc7ef07161b6820b3b13972`** lên `https://vynxcloud.me` theo yêu cầu commit, push, deploy của chủ website. GitHub `main` và nhánh `codex/vynx-catalog-release-20261026` đều đã nhận commit này bằng push fast-forward, không force.

Giữ nguyên ngân hàng MBBank đuôi `1220`, webhook `/api/sepay/webhook`, HMAC, ownership SePay, mã nạp `DH` và mã đơn `ORDER`. Không đổi credential, config, provider hoặc tạo giao dịch tài chính để thử trên production.

Các kênh đang mở khi kiểm tra sau deploy:

| Kênh | Trạng thái |
|---|---|
| Mua bằng số dư ví | Bật |
| Thanh toán đơn trực tiếp bằng QR | Bật |
| Nạp số dư ngân hàng | Bật |
| Nhận và xử lý webhook | Bật |
| Bank cron trên cùng tài khoản | Bị chặn, SePay là nguồn ghi sổ |

Đây là trạng thái sẵn sàng để chủ website nghiệm thu, **không phải chứng nhận đã nhận thành công một giao dịch LIVE mới**. Không tự chuyển tiền, giả lập chuyển khoản có tiền hoặc cộng khoản treo trong đợt phát hành.

## Kiểm thử và tương thích

- Trước phát hành, chạy lại `commerce-payment.php --stability`: **92/92**, `commerce-golive.php`: **47/47**, guard thanh toán đồ án: **12/12**.
- Mốc nghiệm thu local đã có HTTP **131 PASS / 0 FAIL**, bảo mật SePay **18/18**, bốn nhóm Playwright gồm QR sáng/tối 320–1440px, tạm ngưng thu mới, cập nhật Paid và Wallet không reload.
- Đọc schema production chỉ đọc: **84 bảng**, schema Payment/Fulfillment tương thích. Tải về chỉ DDL, không tải dữ liệu người dùng hoặc tài chính.
- Tạo DB kiểm thử local ngẫu nhiên từ đúng 84 DDL đó; migration thêm đúng hai bảng và chạy lặp an toàn. Người dùng và Payments trong clone đều rỗng. Xóa riêng DB thử do lần chạy tạo.
- So hash runtime trước deploy với source đã audit; giữ nguyên sửa guard/đồng hồ worker vốn đã có trên server. Không ghi đè sửa đồng thời hoặc file ngoài manifest.

Migration `backend/migrations/20261124_payment_reconciliation.sql` đã thêm:

1. `commerce_reconciliation_observations` — chứng cứ API chỉ đọc, không tự cộng ví/trả Order.
2. `commerce_payment_event_conflicts` — giữ payload xung đột để đối soát, không ghi đè payload đầu.

Không ALTER/DROP bảng cũ. Kiểm tra sau migration không thiếu bảng/cột/index theo preflight, fingerprint dữ liệu ví, ledger, hóa đơn, Payment, inbox, dịch vụ và catalog không đổi so với backup. Các cờ thanh toán cũng không đổi.

## Kiểm tra production

Đã đối chiếu đúng **14 file runtime** theo manifest commit; 13 file thực sự khác runtime trước đó. Web không bảo trì và không restart dịch vụ, scheduler, database hoặc bot.

| Kiểm tra HTTP | Kết quả |
|---|---|
| `/` | 200, không lỗi PHP |
| `/login` | 200, không lỗi PHP |
| `/api/deposit/status`, chưa đăng nhập | 401 — vẫn kiểm đăng nhập |
| `/api/sepay/webhook`, GET | 405 — vẫn chặn sai phương thức |
| Webhook POST `{}` không chữ ký | 401 — vẫn kiểm HMAC |

Monitor sau deploy: Worker `commerce` trạng thái `ok`, không stale; inbox pending, Payment Review, Paid chưa cấp và yêu cầu hoàn đều bằng 0 tại lần đọc 18:11:39 giờ Việt Nam. Có **2 notification outbox Review từ trước**, không tự gửi lại. Tác vụ web `VynxCloudPHP` vẫn Running; tác vụ worker có LastTaskResult 0.

SePay được kiểm tra **chỉ đọc**: webhook Vynx active, nhận tiền vào, HMAC, bank UUID đúng cấu hình; mẫu `DH` là 1–10 chữ số, `ORDER` là 24 ký tự chữ/số. Không sửa cấu hình SePay trong lần phát hành này.

## Giới hạn vẫn còn

Khoản 10.000đ cũ chưa được khôi phục trong đợt này. Không có nghiệp vụ tự cộng từ screenshot hoặc từ dữ liệu API chưa chứng minh cùng giao dịch. Muốn recovery cần đối chiếu provider/inbox/hóa đơn/ledger và thao tác có phê duyệt riêng.

Đối soát API có schema và mã nguồn, nhưng **chưa cấu hình credential service hoặc lịch chạy LIVE**. Monitor báo chưa quét đối soát, không được coi số khoản thiếu bằng 0 là đã chứng minh không thiếu giao dịch. CLI đối soát mới vẫn chỉ cho staging/Sandbox.

SePay còn bật bộ lọc có mã `DH`/`ORDER`; giao dịch thiếu hoặc sai mã có thể không được gửi tới Vynx. Endpoint đang ACK sau lưu inbox, xử lý tiền bằng worker, trong khi phía SePay vẫn bật “Dùng để xác thực thanh toán”. Hai điểm này chưa được đổi trong release; không tự diễn giải ACK thành quyết toán thành công.

## Chủ website nghiệm thu

1. Đăng nhập tài khoản thật trên `https://vynxcloud.me`, tải mới trang Thanh toán.
2. Nếu quyết định chuyển thử, thực hiện **đúng một khoản nhỏ** theo QR mới và giữ nguyên nội dung hệ thống tạo. Không dùng lại QR/nội dung của lần cũ để chứng minh một khoản mới.
3. Theo dõi tối đa hai phút: SePay có nhận giao dịch, có delivery, inbox vào Vynx, worker xử lý; TOPUP có một hóa đơn/ledger đúng người, QR Order Paid nhưng không cộng ví.
4. Nếu chưa cập nhật thì dừng thử, không chuyển lại. Đối chiếu khoản vừa có, không đổi webhook/key hoặc mở bank cron để thử mò.
5. Thử Wallet riêng khi đã có số dư hợp lệ: đúng giá Order, một lần trừ, replay không trừ lại. Không dùng tài khoản fixture local trên production.

## Backup và phục hồi

Release riêng ngoài webroot:

`C:/Sites/VynxCloud-secrets/releases/payment-stability-20261124-f421d960/`

Full SQL backup: **426.946 bytes**, SHA256 `61f2d0c6259964c72eb0c9e3aa7f5f8bc94d90d43500ed62d324f695ad7d3fa2`. Backup chỉ ở server. Do `tb_pusher` cũ là MyISAM, export sử dụng chế độ khóa bảng của helper có sẵn; không đổi engine. Các bảng tài chính cần thiết đều qua preflight InnoDB.

Thư mục giữ manifest, hash trước/sau, backup từng file bị thay, bằng chứng clone, inspection, installed, migration và verification. Lần swap đầu gặp vấn đề tham số đường dẫn backup của `.NET File.Replace` trên PowerShell 5.1; script đã rollback phần đã thay trước đó. Sau khi sửa đúng tham số backup, lần phát hành sau thành công và tất cả hash đều được xác minh. Không có migration tài chính hoặc thay đổi tiền ở lần lỗi.

Nếu cần rollback: tạm ngừng **tạo thanh toán mới**, giữ receipt và worker để không bỏ khoản đã chuyển; đối chiếu giao dịch đang chờ rồi phục hồi đúng từng file từ `before/` theo manifest, có kiểm hash. Giữ hai bảng chứng cứ; không khôi phục SQL đè các khoản mới, không xóa ledger hoặc bật cron làm nguồn ghi sổ thứ hai.

Thay đổi chưa commit ở `frontend/pages/admin/index.php` là phần hỗ trợ trực có sẵn từ trước task; được giữ nguyên và không gộp vào bản sửa thanh toán này. File runtime đó được bảo vệ hash, không bị deploy ghi đè.
