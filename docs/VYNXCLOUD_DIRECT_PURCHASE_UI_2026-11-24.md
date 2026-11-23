# VYNXCLOUD: điều chỉnh Console và mua trực tiếp

Ngày kiểm tra và phát hành: 24/11/2026. Code `02f934b7` đã commit, push nhánh phát hành và deploy chọn lọc; xem kết quả ở mục 7. Thanh toán thật không được bật trong đợt này.

## 1. Source và phạm vi

Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.
Branch: `codex/vynx-catalog-release-20261026`, HEAD trước thay đổi: `d78aaf23`.
Đây là source Vynx hiện có; không dùng LittleCloud MVC làm nền tảng thay thế.
Chỉ VPS và Hosting; tên miền nhập ở Hosting là tên miền khách đã sở hữu.

| Yêu cầu | Kết quả |
|---|---|
| Bỏ con trỏ tùy biến ở auth | Gỡ CSS/JS con trỏ ở đăng nhập, đăng ký, quên/đặt lại mật khẩu và xác minh |
| Chữ Console dễ đọc | Thêm stylesheet chung cho chữ chính/phụ, tiêu đề sidebar, trạng thái chọn, bảng và form theo sáng/tối |
| Gộp danh mục | Sidebar có Server, mở `/home?tab=hosting`, trong trang vẫn có hai tab Hosting/VPS |
| Bỏ giỏ hàng khỏi luồng khách | Gỡ liên kết giỏ; `/customer/cart` chuyển 302 sang `/customer/orders`; không xóa dữ liệu cũ |
| Mua trực tiếp | Sản phẩm có Thanh toán và Đặt trước; Thanh toán mở hộp chọn ví hoặc QR |
| Nút đặt trước gọn | Nút không ghi 50%; chi tiết cọc vẫn hiện trong bước xác nhận; lỗi nằm dưới hàng nút |
| Phân chia tài khoản/dịch vụ | Đơn hàng, Hosting đã mua, VPS đã mua, hóa đơn dùng khung quản lý dịch vụ toàn chiều rộng; hồ sơ/bảo mật giữ menu tài khoản |
| IP trong nhật ký | Dùng badge riêng, chữ tối trên nền sáng và chữ sáng trên nền tối |

## 2. Luồng mua hàng và dữ liệu

`Chọn cấu hình -> purchase_quote -> xác nhận giá/phương thức -> purchase_checkout -> Order chưa trả tiền -> pay_wallet hoặc pay_qr -> chi tiết Order`.

Giá, cấu hình hợp lệ và availability do backend kiểm tra. Tạo Order chưa trừ ví hoặc cấp dịch vụ. Payment Service hiện có mới xử lý ví/QR; Fulfillment hiện có quyết định cấp dịch vụ sau thanh toán hợp lệ.

Không thêm bảng/migration: tái sử dụng `commerce_carts` và `commerce_cart_items` làm bản nháp báo giá nội bộ. Mỗi ý định mua có slot và request key riêng theo tài khoản. Order và snapshot vẫn lưu ở bảng Commerce hiện có. API giỏ cũ được giữ để tương thích; không còn là màn mua hàng cho khách.

Khóa request được giữ trong sessionStorage theo tài khoản/cấu hình, không chứa mật khẩu hoặc giá. Gửi lại cùng ý định trả về đơn cũ. Nếu đã tạo đơn nhưng kết quả thanh toán chưa rõ, giao diện dẫn khách xem đơn thay vì tự thu tiền lại. Đơn đã trả tiền/hủy/hết hạn cho phép khách chủ động tạo lần mua mới.

QR mua đơn và nạp ví dùng **chung endpoint `/api/sepay/webhook`**, controller `backend/controllers/callbacks/sepay.php` và cơ chế xác thực hiện có. Mã `ORDER` cùng mã định danh được phân về Payment của Order; mã TOPUP/tiền tố nạp legacy được phân về ví. Không tạo webhook khác, không đổi URL hoặc secret SePay. Bộ Payment kiểm tra memo mơ hồ, sai số tiền, sai tài khoản và giao dịch trùng; khoản thanh toán Order không được cộng ví.

Đặt trước vẫn cọc 50%, cần offer/ETA hợp lệ; chỉ cấp khi trả đủ. Không tự bật đợt đặt trước, thay chính sách hoàn tiền hoặc gửi email thật trong lần sửa này.

## 3. Các file thay đổi

| Nhóm | File |
|---|---|
| API / báo giá trực tiếp | `backend/controllers/client/commerce.php`, `backend/services/commerce.php` |
| Popup / nút sản phẩm | `frontend/components/commerce-product.php`, `frontend/public/assets/js/commerce-product.js`, `frontend/public/assets/css/commerce.css`, `frontend/pages/vps/index.php` |
| Menu / màu chữ | `frontend/layouts/app/header.php`, `frontend/layouts/app/sidebar.php`, `frontend/layouts/account/menu.php`, **mới:** `frontend/public/assets/css/console-readability.css` |
| Trang dịch vụ / nhật ký | `frontend/pages/account/commerce.php`, `invoice.php`, `log.php`; `frontend/pages/hosting/history.php`, `index.php`; `frontend/pages/vps/history.php` |
| Auth | `frontend/pages/auth/login.php`, `register.php`, `forgot-password.php`, `reset-password.php`, `verify.php` |
| Test cập nhật | `tests/commerce.php`, `checkout-http.php`, `commerce-browser.cjs`, `commerce-preview-smoke.cjs`, `account-commerce-navigation.cjs`, `fixtures/checkout/commerce-checks.php`, `fixtures/checkout/preorder-checks.php` |
| Test mới | `tests/direct-purchase-browser.cjs`, `tests/fixtures/checkout/direct-purchase-checks.php` |

## 4. Kết quả kiểm thử trong đợt này

| Bộ kiểm thử | Kết quả |
|---|---|
| `php tests/commerce.php` | 67/67; gồm báo giá trực tiếp, sở hữu, consent, giá thay đổi, unknown supply, hash/TTL, rollback và checkout đồng thời |
| `php tests/commerce-payment.php` | 56/56 |
| `php tests/commerce-golive.php` | 47/47 |
| `php tests/checkout-http.php --demo --golive-only` | 82/82; gồm API mua trực tiếp, Wallet không trừ lặp, QR không cộng ví, chưa cấp khi mới chọn phương thức |
| `php tests/checkout-http.php --demo --commerce-only --commerce-browser` | 34/34; Phase 2 OFF không tự mở thanh toán; xác nhận tài chính/provider/mailbox không đổi |
| `tests/direct-purchase-browser.cjs` | 95/95; menu Server đúng, 10 trang Console sáng/tối, khung dịch vụ, IP, ví/QR, giữ tìm kiếm hóa đơn/VPS và popup 320/390/768/1440px |
| `tests/account-commerce-navigation.cjs` | Đạt; chuyển mục tài khoản không tải lại document, Back/Forward, bảo vệ form chưa lưu; đặt cọc ví và thanh toán phần còn lại QR trên fixture |
| `tests/commerce-preview-smoke.cjs` | Đạt; đăng nhập khách/Admin và mở trang đọc dữ liệu trên preview đang giữ |
| Kiểm tra cuối | PHP lint 23 file, Node syntax 5 file đạt; `git diff --check` không có lỗi whitespace |

Đã xem ảnh thực tế Hosting/VPS/hóa đơn sáng/tối và nhật ký sáng. Đo layout desktop không chồng sidebar; kiểm tra mobile không tràn ngang toàn trang. Bảng dài vẫn cuộn ngang bên trong bảng để giữ đủ cột.

Toàn bộ giao dịch và cấp phát trong test dùng database/adapter fixture riêng. Các kết quả trên không thay thế nghiệm thu SePay thật, ngân hàng, SMTP hoặc nguồn cấp production. Chưa đo đầy đủ chuẩn WCAG cho mọi trạng thái giao diện.

## 5. Preview và nghiệm thu nhanh

Preview giữ sau kiểm thử: `http://127.0.0.1:65221/login`.
Tài khoản fixture: khách `checkout-demo-9`, Admin `checkout-demo-8`; không phải tài khoản production.
Preview phụ thuộc tiến trình local đang chạy; tắt máy thì cần khởi động lại.

1. Vào Server, đổi Hosting/VPS, mở một sản phẩm. Xác nhận sidebar chỉ sáng Server.
2. Bấm Thanh toán: xem giá phía server và hai lựa chọn ví/QR; xác nhận để mở chi tiết đơn. QR phải chờ xác minh, không tự hiện đã trả tiền.
3. Kiểm tra Đặt trước: thông báo lỗi không làm biến dạng hàng nút; với offer hợp lệ, popup phải ghi rõ cọc/tiền còn lại/ETA.
4. Mở Hosting đã mua, VPS đã mua và hóa đơn: không có menu phụ tài khoản; vào hồ sơ/nhật ký thì có menu này. Đổi sáng/tối và xem IP.
5. Đăng nhập Admin để xem `/cpanel/orders`. Không dùng tài khoản fixture trên web chính.

Để tạo preview mới từ source: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/preview-commerce.ps1 -GoLive`. Script in URL và thư mục chạy mới; dùng PHP/MySQL local đã cấu hình, không trỏ vào DB production.

## 6. Giới hạn và phát hành an toàn

Mã giảm giá chưa được Commerce hỗ trợ; giao diện từ chối khi có mã thay vì thu sai giá. Hosting mua theo một tên miền; số lượng VPS tối đa 20 theo backend hiện có, đặt trước mỗi đơn một cấu hình. Nguồn cấp unknown/hết hàng/bảo trì vẫn chặn checkout. Dữ liệu và thông báo fixture chỉ phục vụ kiểm thử local.

Các flag được giữ nguyên: `commerce_phase1_enabled`, `commerce_phase2_enabled`, `commerce_sepay_enabled`, `commerce_preorder_enabled`, `commerce_fulfillment_enabled`, `commerce_effects_enabled`. Không sửa webhook, bank cron, secret, TOPUP hay cấu hình MEOW-AI.

Preflight trước phát hành phát hiện hai hotfix tìm kiếm trên server chưa có ở Git: hóa đơn và lịch sử VPS. Đã ghép lại truy vấn tham số, ô tìm kiếm và phân trang giữ bộ lọc vào source mới; không ghi đè hotfix bằng truy vấn cũ. Các hash runtime khác trong gói khớp baseline sau chuẩn hóa CRLF.

Trước phát hành: sao lưu code/cấu hình và DB theo quy trình hiện có; xác minh schema Commerce hiện hữu và các flag, tài nguyên/offer/ETA, payment worker và phương án xử lý đơn Paid. Deploy đồng bộ PHP, JS và hai stylesheet, không chỉ riêng giao diện. Không cần migration mới cho bản thay đổi này. Kiểm tra cache asset và các URL cũ sau phát hành; không bật nhận tiền thật chỉ để popup hoạt động.

Rollback code: phục hồi bộ file từ bản phát hành trước đã sao lưu, đồng bộ cache asset. Không DROP bảng, không xóa các bản nháp/đơn hoặc khôi phục DB cũ đè lên giao dịch mới. Với đơn đã trả tiền/chưa cấp hoặc kết quả provider chưa rõ, xử lý qua đối soát hiện có, không tự tạo lại tài nguyên.

## 7. Kết quả phát hành đã xác minh

Release `direct-purchase-ui-20261124-8fa372b1`, code `02f934b72abc94772f68a9ab73c236a6eca70e6c`, push lên `codex/vynx-catalog-release-20261026` tại repo `EmBeHocCode/vynx`. Không merge hoặc thay nhánh `main`.

Đã thay 21 file runtime và xác minh độc lập 21/21 hash. Bản sao runtime trước thay, manifest và kết quả nằm tại `C:/Sites/VynxCloud-secrets/releases/direct-purchase-ui-20261124-8fa372b1`, ngoài webroot, ACL riêng. Hash các dependency được bảo vệ không đổi, gồm config, webhook SePay, bank cron, Payment/Fulfillment/provider và helper tìm kiếm. Bảo trì 1,68 giây; đã tháo đúng flag của release. Không restart dịch vụ.

Database giữ 76 bảng, không migration, không ghi dữ liệu tài chính hoặc đổi feature flag. Phase 1 ON; Payment/QR/nhận cọc/cấp phát Commerce mới vẫn OFF hoặc chưa cấu hình. Thiếu schema Payment và các điều kiện go-live nên popup trên public không được tự nhận tiền. Không đưa database fixture hoặc tài khoản thử lên server.

Probe công khai sau phát hành: `/`, `/login`, `/register`, `/forgot-password`, `/home?tab=hosting`, `/hosting`, stylesheet đọc chữ và JS mua trực tiếp đều HTTP 200, không phát hiện lỗi PHP. Auth không còn tải asset con trỏ tùy biến. GET `/api/sepay/webhook` vẫn HTTP 503 do presentation guard như trước; không coi đây là webhook Live đã nghiệm thu. Không tạo Order, gửi payload giao dịch, đăng nhập tài khoản khách hoặc gọi provider thật để smoke production.

Chủ nhiệm yêu cầu dùng chung webhook nạp ví; endpoint `/api/sepay/webhook` và secret giữ nguyên. Khi nghiệm thu go-live sau này vẫn cần bảo đảm bộ lọc SePay gửi cả mã ORDER và mã nạp ví về endpoint này, worker/schema sẵn sàng và ownership ngân hàng đã đối soát. Deploy giao diện không tự thực hiện các bước đó.
