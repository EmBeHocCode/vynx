# Hướng dẫn triển khai bảo mật và thanh toán Vynx

## Em cần biết ngay

**Ngày 07/10/2026, đã triển khai bản bảo mật/checkout và bật VPS mô phỏng trên vynxcloud.me. Dữ liệu người dùng server được sao lưu, thử migration trên bản sao và đối chiếu toàn bộ cột cũ trước/sau, không xóa hoặc nhập đè database. Local vẫn mới áp dụng riêng migration đăng nhập; ba migration còn lại đã chạy trên server, chưa chạy trên database ứng dụng local.**

Migration là tập lệnh nâng cấu trúc database có kiểm tra, không phải xóa database rồi nhập một bộ dữ liệu khác. Giữ nghiệp vụ nạp tiền, mua, gia hạn và nâng cấp VPS; web vẫn dùng phiên đăng nhập PHP, chưa chuyển toàn bộ sang JWT.

Test local và luồng checkout trên trình duyệt đã đạt. Server hiện chạy **VPS demo, không cấp máy chủ thật hoặc SSH; mua/gia hạn/nâng cấp vẫn trừ số dư ví**. Không dùng kết quả demo để chứng nhận Google đăng nhập, email hoặc API nhà cung cấp thật.

## Triển khai server lúc 12:58 ngày 07/10/2026

1. **Dữ liệu cũ được giữ:** 3 tài khoản, 4 hóa đơn ngân hàng, 4 log số dư, 10 gói VPS cũ và các bảng diễn đàn, ticket, hosting. Migration chỉ nâng schema, thêm bảng đăng nhập/checkout/demo và ba gói demo. Nội dung toàn bộ cột cũ của 33 bảng được đối chiếu SHA-256 trước/sau.
2. **Bản sao lưu cuối:** database tại `C:/Sites/VynxCloud-secrets/db-migration-backups/vynx-final-before-rollout-20261007-055616.sql`; source/config tại `C:/Sites/VynxCloud-secrets/vps-source-before-20261007-055005.zip`. Đều ngoài webroot và Git. Không tự khôi phục dump cũ đè lên dữ liệu đang phát sinh.
3. **Thao tác admin:** vào Cloud VPS → Cấu hình để đổi Live/Demo và chỉnh giá/tài nguyên/trạng thái ba gói demo. API token để trống sẽ giữ nguyên. Các VPS đã mua giữ nguồn riêng, không đổi sang nhà cung cấp khác chỉ vì đổi mode. Các phiên cũ có thể cần đăng nhập lại.
4. **Kiểm tra đạt:** provider demo thật HTTP22/22, admin config11/11, trình duyệt demo8/8 desktop/mobile, HTTPS/login/CSRF/webhook thiếu chữ ký/trang đặt demo6/6 và provider/schema trên server5/5. Giữ công thức giá cũ, sửa chữ khó đọc trong giao diện tối. Không thử giao dịch trừ ví trên tài khoản thật.
5. **Giới hạn:** IP/mật khẩu demo không SSH được; SePay và ví không bị chuyển thành tiền giả. Email/OAuth/API thật chưa được xác minh trong đợt này. Tác vụ VPS hết hạn/hủy chỉ chạy PHP CLI và giữ lịch sử dịch vụ; chưa cài lịch chạy tự động mới cho hai tác vụ này. Chưa thêm giao diện đối soát admin.

## Kết quả giả lập ngày 07/10/2026

1. **41 test logic checkout đạt:** transaction, số dư, chống trùng, hoàn tiền, nạp/mua chạy đồng thời, timeout và lỗi database trên dữ liệu giả.
2. **23 test HTTP đạt:** dùng bootstrap, đăng nhập, controller mua/gia hạn/nâng cấp và view thật được sao chép vào môi trường tạm. Kiểm tra CSRF, quyền sở hữu VPS, chính sách, giá, thời hạn 365 ngày, tài nguyên không hợp lệ, gửi trùng, trạng thái hóa đơn, lịch sử và quản lý VPS.
3. **11 kiểm tra trình duyệt Edge qua Playwright đạt:** đăng nhập, mua, popup thành công, nút xem lịch sử, modal gia hạn/nâng cấp, đối chiếu số dư với hóa đơn, từ chối/timeout và chặn mua lại khi chờ đối soát. Màn hình đặt VPS rộng 390px không tràn ngang; không có lỗi JavaScript chưa xử lý trong các luồng đã chạy.
4. **Không dùng tài khoản, số dư hoặc API thật:** database có tên ngẫu nhiên `vynx_test_http_*`, cấu hình và khóa mã hóa giả, cookie phiên lưu riêng. API thay thế không có HTTP client hay token nhà cung cấp. Chỉ các controller/view trong bản sao mới dùng API giả; source chạy thật không bị thay provider. Server chỉ nghe loopback, đã dừng và xóa database/thư mục thử sau khi kiểm tra.
5. **Giới hạn của lần test trước:** chưa xác minh TLS, định dạng/phản hồi nhà cung cấp thật, email hay hành vi mạng thực tế. Lỗi chữ khó đọc của trang đặt VPS trong giao diện tối đã được sửa và chụp lại ở đợt triển khai demo. API timeout trong test là phản hồi giả lập, không phải làm nghẽn kết nối thật. Chưa có giao diện đối soát trong admin.

Hai bộ test bổ sung nằm tại `tests/checkout-http.php` và `tests/checkout-browser.cjs`. Ảnh và kết quả trình duyệt của lần chạy nằm riêng ngoài Git tại `C:/Users/PC/.codex/private/vynx-checkout-qa/`. Để chạy lại, người triển khai chạy test HTTP trước; khi cần kiểm tra trình duyệt thì dùng `--preview-only` trong terminal tương tác, chạy test trình duyệt với URL loopback được in ra rồi nhập `stop` để dọn môi trường. Không dùng URL web thật cho bộ test trình duyệt.

## Năm bước trước khi đưa lên VPS

1. **Duyệt đúng các file đã sửa.** Main đã chạy 37 test bảo mật đăng nhập và 4 test migration đăng nhập, đều đạt. Không đưa toàn bộ file đang sửa dở lên VPS. Tài khoản dùng mật khẩu cũ vẫn đăng nhập được; phiên PHP cũ chưa có bản ghi thiết bị sẽ phải đăng nhập lại. Admin tạo/đổi mật khẩu dùng cách bảo vệ mới, thu hồi phiên và vô hiệu hóa link reset cũ trong cùng transaction, tức nhóm thao tác database được xác nhận cùng nhau.
2. **Sao lưu source và database.** Để bản sao ngoài Git và ngoài thư mục web công khai. Trong lúc nâng database, tạm dừng TẤT CẢ nơi ghi giao dịch: mua hàng trên web, webhook ngân hàng và tác vụ thanh toán chạy theo lịch. Thử trước trên bản sao database riêng; không nhập schema mẫu SQL Server để thay database Vynx.
3. **Nâng database trước, đưa code mới lên sau.** Chạy hai migration đã được duyệt: `backend/migrations/20261007_auth_security_sessions.sql` và `backend/migrations/20261007_financial_invoices_hardening.sql`; tiếp theo chạy `backend/migrations/20261007_vps_checkout.sql`. Các bảng `users`, `log_balance`, `invoices`, `tbl_invoices`, `tbl_cloudvps`, `vps_checkout` phải dùng InnoDB để hỗ trợ transaction. Thanh toán VPS bị chặn nếu thiếu bảng hoặc kiểu lưu trữ không phù hợp. `users.money` vẫn là INT có dấu và có kiểm tra giới hạn. Giữ công thức giá cũ; tiền VPS được làm tròn lên một lần đến đồng nguyên, thống nhất giữa trừ tiền và hóa đơn.
4. **Kiểm tra HTTPS trên VPS thật.** Kiểm tra URL API và chuỗi chứng chỉ bằng đúng PHP đang chạy trên VPS. Nếu thiếu bộ chứng chỉ tin cậy, cấu hình `curl.cainfo` đúng. Không tắt xác thực chứng chỉ hoặc tên máy chủ để né lỗi. Test local đã kiểm tra cấu hình TLS và chặn URL không an toàn; chưa xác minh chứng chỉ trên VPS hoặc phản hồi API với tài khoản nhà cung cấp thật.
5. **Thử trên môi trường riêng rồi mới mở thanh toán thật.** Kiểm tra đăng nhập, phiên thiết bị, ghi nhớ đăng nhập, reset mật khẩu, nhận tiền ngân hàng, mua/gia hạn/nâng cấp VPS, API từ chối, API không phản hồi kịp và bộ lọc admin. Thử API trong môi trường kiểm thử của nhà cung cấp nếu có. Sau khi đạt mới mở lại các nơi ghi giao dịch và theo dõi mục chờ đối soát.

## Năm trạng thái thanh toán

1. **`reserved` = đã giữ tiền:** trừ tiền, ghi lịch sử số dư, tạo hóa đơn chưa thanh toán và ghi giao dịch trong cùng transaction. Chưa xác nhận đã gửi yêu cầu sang nhà cung cấp. Không tự xóa khoản giữ tiền khi hết thời gian.
2. **`sending` = đã đánh dấu gửi:** database lưu dấu gửi yêu cầu lâu dài. Việc chờ API diễn ra bên ngoài transaction; không giữ khóa dòng số dư trong lúc chờ mạng.
3. **`review` = chờ đối soát:** API quá thời gian chờ, phản hồi không rõ hoặc nhà cung cấp thành công nhưng web lưu dịch vụ bị lỗi. Tiền vẫn được giữ. Chặn thao tác mua/gia hạn/nâng cấp mới của tài khoản đó đến khi xác minh xong, tránh gửi lại chỉ vì đổi mã yêu cầu.
4. **`paid` = thành công:** lưu dịch vụ và đánh dấu hóa đơn đã thanh toán trong cùng transaction. Lưu mã VPS/IP vào biên nhận nếu nhà cung cấp trả về; không lưu mật khẩu trong biên nhận này.
5. **`refunded` = đã hoàn tiền:** nhà cung cấp xác nhận từ chối. Chỉ cộng lại đúng khoản đã giữ vào SỐ DƯ HIỆN TẠI và chuyển hóa đơn sang hủy trong cùng transaction. Không trả về số dư cũ vì có thể làm mất khoản nạp xen giữa.

Giao diện vẫn nhận phản hồi theo dạng thành công/lỗi hiện có. Chờ đối soát có thông báo rõ, không báo thành công giả. Email chỉ gửi sau khi xử lý tiền và hóa đơn xong.

Bảng `operation_locks` cũ vẫn lưu kết quả yêu cầu gần đây. Bảng `vps_checkout` là sổ chống xử lý trùng lâu dài, không bị xóa theo thời hạn của `operation_locks`.

## Xử lý giao dịch chờ đối soát

**Kiểm tra nhật ký/đơn hàng phía nhà cung cấp và lịch sử tiền trước khi giải quyết. Không bấm mua/gia hạn/nâng cấp lại để thử xem yêu cầu trước đã thành công chưa.**

Lệnh này chỉ xem dữ liệu, không sửa hay trừ tiền:

```sql
SELECT operation_key, user_id, invoice_id, resource_id, operation, amount,
       status, provider_receipt, created_at, updated_at
FROM vps_checkout
WHERE status IN ('reserved', 'sending', 'review')
ORDER BY created_at;
```

Các cột lần lượt là: mã yêu cầu, mã khách hàng, mã hóa đơn, mã dịch vụ trên web, loại thao tác, khoản tiền giữ, trạng thái, biên nhận nhà cung cấp và thời điểm tạo/cập nhật.

Không tự sửa `users.money` hoặc chỉ đánh dấu hóa đơn `paid` trong phpMyAdmin.

Hàm `vps_checkout_settle` hỗ trợ giải quyết không lặp tiền: xác nhận từ chối thì hoàn tiền và hủy hóa đơn; xác nhận thành công phải có phần lưu dịch vụ/gia hạn/nâng cấp đã được kiểm tra, rồi đánh dấu hóa đơn thành công trong cùng transaction.

**Bản sửa mới có màn đối soát tại `/cpanel/vps/reconciliation`.** Chỉ admin được xử lý giao dịch đã chờ ít nhất 2 phút. Phải ghi căn cứ và xác nhận kết quả; hoàn tiền cần xác nhận yêu cầu/dịch vụ phía nhà cung cấp đã bị hủy hoặc từ chối. Kết quả, người xử lý và căn cứ được lưu cùng transaction. Gửi lại không cộng/trừ tiền hoặc tạo dịch vụ lần hai. Đơn cũ thiếu thông tin khôi phục không được xác nhận thành công tự động. Không tự động phán đoán kết quả nhà cung cấp từ việc timeout.

### Cài mới và nâng cấp

Database đang hoạt động: chỉ chạy migration, không nhập `database/schema.sql` để thay thế dữ liệu.
Database trống: nhập schema rồi chạy các migration theo thứ tự: `20261007_auth_security_sessions.sql`, `20261007_vps_checkout.sql`, `20261007_financial_invoices_hardening.sql`, `20261007_vps_demo.sql`, `20261007_vps_reconciliation.sql`. Migration demo bổ sung bảng cấp phát và các gói mô phỏng; migration đối soát bổ sung khóa liên kết yêu cầu. Schema đã có cấu trúc audit nhưng không chứa cấu hình hay dữ liệu thật.

## Quay lại bản cũ khi có lỗi

**MariaDB không thể dùng `ROLLBACK` để hoàn tác mọi thay đổi cấu trúc bảng.** Phải giữ bản sao lưu đã kiểm tra và bản ghi cấu trúc trước migration.

Không xóa `vps_checkout` hay lịch sử hóa đơn để quay lại code cũ. Không bật lại code ghi đè số dư kiểu cũ khi còn tiền đang giữ/chờ đối soát.

Tạm dừng nơi ghi giao dịch, đối soát các khoản chờ hoặc giữ cách cập nhật ví mới trước khi quay lại source cũ. Khôi phục database từ bản sao cũ có thể làm mất giao dịch phát sinh SAU thời điểm sao lưu; phải xử lý các giao dịch đó trước.

Code đăng nhập khi quay lại vẫn phải đọc được mật khẩu đã nâng cấp. Không quay về bản chỉ hiểu SHA-1 vì tài khoản đã nâng cấp sẽ không đăng nhập được.

## Kiểm thử đã chuẩn bị

Các lệnh dành cho người triển khai; em không cần tự chạy khi chưa hiểu. Tên lệnh và đường dẫn giữ nguyên để máy thực thi đúng.

```text
rtk proxy C:\xampp\php\php.exe tests/vps-checkout.php
rtk proxy C:\xampp\php\php.exe tests/sepay-security.php
rtk proxy C:\xampp\php\php.exe tests/provider-tls.php
rtk proxy C:\xampp\php\php.exe tests/admin-bank-history.php
rtk proxy C:\xampp\php\php.exe tests/admin-user-security.php
rtk proxy C:\xampp\php\php.exe tests/recharge-history.php
rtk proxy C:\xampp\php\php.exe tests/console-pagination.php
rtk proxy node tests/deposit-status-client.cjs
rtk proxy node tests/console-navigation.cjs
```

Test thanh toán tạo database mới tên ngẫu nhiên dạng `vynx_test_main_*`, dùng dữ liệu giả và transaction InnoDB thật. Ba tiến trình PHP chạy đồng thời để thử mua/nạp xen nhau. Sau test chỉ xóa database do lần test đó tạo; không đọc cấu hình ứng dụng hay dữ liệu người dùng thật.

Nếu cần đổi kết nối cho test, dùng các biến môi trường `VYNX_TEST_DB_HOST`, `VYNX_TEST_DB_USER`, `VYNX_TEST_DB_PASSWORD`, `VYNX_TEST_DB_PORT`. Không đưa thông tin đăng nhập database lên Git.
