# Rà Luồng Website VynxCloud

Thời gian kiểm: đêm 01/12 sang 02/12/2026, múi giờ Asia/Bangkok. Đây là **báo cáo kiểm tra**, không phải thông báo đã sửa lỗi hoặc đã phát hành.

## 1. Kết Luận Đọc Nhanh

Luồng đang dùng là **Landing → Console xem sản phẩm → đăng nhập/hoàn thiện hồ sơ → Thanh toán hoặc Đặt trước → Order → Wallet/QR → xác nhận tiền → cấp dịch vụ**. Không có bước giỏ hàng công khai bắt buộc. Chỉ VPS và Hosting thuộc Commerce; domain của Hosting là tên miền khách đã có.

Luồng mua trực tiếp chạy đạt **95/95 kiểm tra trình duyệt local**, gồm ví, tạo QR chờ xác minh, sáng/tối, nhiều kích thước và lịch sử dịch vụ. Các kiểm tra backend bổ sung đạt **67/67 Order, 92/92 Payment, 47/47 Fulfillment, 41/41 Preorder**, với điều kiện fixture đã được bổ sung hồ sơ đúng quy định mới. Đây là dữ liệu/ngân hàng/provider giả lập, không phải nghiệm thu chuyển khoản hoặc cấp máy thật.

**Chưa thể kết luận toàn web ổn định 100%.** Có lỗi popup đánh giá, đường tìm kiếm cpanel thiếu file đích, lọc ngày Lịch sử không hoạt động đúng và rủi ro chuyển hoa hồng legacy. Nhiều bài kiểm thử trong repo chưa cập nhật theo UI/điều kiện hồ sơ hiện tại. Các mục này chưa được sửa trong lượt audit.

## 2. Source Và Giới Hạn

| Nội dung | Bằng chứng / giới hạn |
| --- | --- |
| Repo đúng | `EmBeHocCode/vynx`, thư mục `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release` |
| Baseline | `5d1f9cd95339213215cf21358da20859f0f2f558`, nhánh `codex/vynx-catalog-release-20261026` |
| Nguồn chạy test | Snapshot riêng `C:/Users/Meow/.codex/private/vynx-invoice-release-20261201/commit-plan/verification-source` |
| Đối chiếu snapshot | 1.833 file tracked của các nhóm backend/frontend/scripts/tests/database, cấu hình route và Composer khớp Git; 1.063 file chỉ khác CRLF/LF |
| Source không dùng | Không lấy LittleCloud trong cwd hoặc XAMPP cũ làm nền tảng; không lấy draft bot/route chưa commit để chứng nhận bản phát hành |
| Production | Chỉ duyệt guest bằng context trình duyệt mới, GET/HEAD; chặn mọi request không phải GET/HEAD. Không đăng nhập khách/Admin thật, không thử thanh toán thật |
| Local | DB ngẫu nhiên `vynx_test_*`, tài khoản giả, loopback, mock email/ngân hàng/provider. Fixture được đóng và dọn theo harness |
| Không thực hiện | Không SSH/đọc DB production, không migration staging/production, không sửa ứng dụng, số dư, đơn hàng, khóa, flag, webhook, worker hoặc bot; không commit/push/deploy |

Đối chiếu snapshot với commit **không phải** kiểm hash lại toàn bộ server hôm nay. Hồ sơ phát hành trước đó cho biết commit đã được đưa lên web, còn lượt này chỉ xác minh runtime production ở phạm vi guest. GET thông thường vẫn có thể tạo access log/session của website; không coi việc chặn POST là bảo đảm server hoàn toàn không ghi gì.

## 3. Luồng Landing Và Catalog

| Bước / chức năng | Kết quả | Phạm vi |
| --- | --- | --- |
| Mở landing `/` | Hiển thị, CTA và các nhóm dịch vụ có trong source; kiểm desktop/mobile | Production guest + source |
| Khám phá sản phẩm | Guest vào được `/home?tab=hosting` và `/home?tab=vps` | Production guest |
| URL cũ `/hosting`, `/vps` | Chuyển về catalog chung `/home` | Production guest |
| Menu Server | Một mục Server, hai tab Hosting/VPS; mục Server active đúng trên catalog | Local browser + production guest |
| Thanh toán / Đặt trước | Popup mua trực tiếp có Wallet/QR; không còn nút thêm giỏ trong UI mua | Local browser 95/95 + source |
| Giỏ cũ | Sau đăng nhập, `/customer/cart` chuyển sang Orders; dữ liệu/API giỏ vẫn giữ ở backend | Local browser/HTTP |
| Tồn hàng | Hết hàng, bảo trì, unknown chặn mua; chỉ hết hàng có offer/ETA hợp lệ mới nhận đặt trước | Local API + fixture backend |
| Thông báo Console | Web thật có popup thông báo đồ án do Admin soạn; khác popup bắt đọc chính sách đã bỏ | Production guest |
| Cronjob | Còn trang và handler legacy; không đi qua Commerce VPS/Hosting mới | Source + một phần local navigation |

Kiểm production guest ban đầu gồm **24 lượt trang**: 19 desktop và 5 mobile. Không thấy tràn ngang hoặc pageerror JavaScript trong các lượt này. Kiểm thêm landing/catalog/login theo sáng/tối và 390/1.440px. Ảnh landing sau cuộn để kích hoạt lazy loading không có ảnh đã tải xong nhưng hỏng; không dùng trạng thái ảnh chưa lazy-load ở đầu trang để kết luận mất ảnh.

Trang auth có CAPTCHA bên ngoài. Chỉ xem UI và iframe, không giải CAPTCHA thật hoặc gửi form production. Không chứng nhận chất lượng/tính sẵn sàng của CAPTCHA chỉ từ ảnh chụp.

## 4. Luồng Auth Và Người Dùng

| Chức năng | Đã kiểm | Chưa chứng nhận |
| --- | --- | --- |
| Đăng nhập mật khẩu | Session, return-to an toàn, trạng thái chưa hoàn tất 2FA, nhớ đăng nhập và thu hồi phiên | Đăng nhập tài khoản production |
| Đăng ký | Đọc UI/handler, dữ liệu bắt buộc, CSRF, mật khẩu hash và xác nhận chính sách; một phần qua fixture HTTP | Toàn bộ đăng ký thật + CAPTCHA + email đến hộp thư ngoài |
| Khôi phục | Mã email, TTL, giới hạn thử/gửi lại, ràng buộc mục đích/phiên, reset và thu hồi phiên trong test | SMTP và độ trễ gửi mail thật |
| Google | HTTP mô phỏng callback/state, login/link, hướng dẫn khi email trùng; không tự ghép tài khoản | OAuth Google thật với tài khoản ngoài |
| Hồ sơ trước mua | Họ tên, điện thoại, email đã xác minh; thiếu hồ sơ chặn trước thu tiền; CCCD/địa chỉ tùy chọn | Xác minh danh tính thực tế, SMS/KYC |
| Public/private | Kiểm quyền chủ hồ sơ, hồ sơ riêng tư, dữ liệu riêng không xuất hiện ở public view | Mọi tổ hợp dữ liệu lịch sử production |
| Admin sửa hồ sơ | Form/CSRF/quyền, local browser và HTTP; không dùng hồ sơ khách thật để thử | Quy trình vận hành có con người duyệt thay đổi nhạy cảm |
| Menu tài khoản | 10 đích trang, active state, back/forward và giữ shell; mobile không tràn trong test | Không có cam kết tải tức thì khi mạng chậm |
| Nhật ký, biến động, thanh toán dịch vụ | Tách mục đích, lọc owner và link invoice theo đúng Order trong fixture | Đối soát mọi bản ghi legacy thực tế |

Guest mở Orders, Profile, Payments, lịch sử Hosting/VPS, Affiliate, Ticket và Forum đều tới trang đăng nhập. Guest mở `/cpanel/home` bị chuyển khỏi cpanel. Kiểm này dựa trên đích trang và nội dung, không chỉ HTTP 200. Thành viên thử không đọc được Order của tài khoản khác; người không có quyền không truy cập được các màn quản trị đã test.

## 5. Luồng Mua, Thanh Toán Và Cấp Dịch Vụ

| Giai đoạn | Kết quả kiểm tra |
| --- | --- |
| Báo giá | Backend tính giá/cấu hình/chu kỳ/số lượng; sửa `total`, owner hoặc trạng thái từ frontend không quyết định giá/owner thật |
| Tạo Order | Snapshot được giữ khi catalog đổi; quote đổi giá/hết hạn hoặc stock không khả dụng bị chặn; tạo Order chưa thu tiền/cấp hàng |
| Idempotency | Checkout cùng key, hai process và mất response trả lại cùng Order; key đổi nội dung bị chặn |
| Wallet | Trừ đúng số tiền snapshot, ledger cùng transaction; retry không trừ lần hai; thiếu tiền/khóa tài khoản/đơn hết hạn bị chặn |
| QR Order | Tạo intent riêng; chờ webhook xác thực và worker mới Paid; không cộng tiền vào ví |
| TOPUP | Khác tham chiếu ORDER; cộng ví và tổng nạp đúng một lần trong fixture; kiểm ngân hàng/chiều tiền/số tiền/tham chiếu |
| Webhook | Auth sai/thiếu bị chặn; ACK sau lưu inbox; replay không nhân bản settlement; tiền sai/thừa/thiếu/chuyển muộn cần Review |
| Pause/cutover | Dừng thu mới không làm mất QR đã phát hành; không mở bank cron cùng nguồn ngân hàng do SePay sở hữu |
| Fulfillment | Chỉ cấp khi Paid; không trừ ví lại; unknown không tự tạo lại; crash/lỗi lưu DB đi Review; refund theo nguồn tiền và chứng từ |
| Đặt trước | Hết hàng + offer + ETA; cọc 50% chỉ partial, có hàng mới thu phần còn lại; trả đủ mới cấp; hủy quá ETA/hoàn có chống trùng |
| Admin Orders | Danh sách/chi tiết, phân quyền, ghi chú/trạng thái/đối soát/fulfillment/refund; invoice link có kiểm owner |

Không gửi giao dịch SePay Sandbox/LIVE qua dịch vụ bên ngoài trong lượt này. “Webhook đạt” trong bảng là request HMAC giả vào máy chủ local của fixture, không phải SePay đã gửi thành công hôm nay. Cấp VPS/Hosting là provider demo hoặc callback fault injection, không tạo VPS/cPanel thật.

Cronjob vẫn có luồng mua/gia hạn cũ, khác state machine Commerce. Handler mua trừ ví rồi gọi AgencyAPI; timeout/lỗi đồng bộ cần xem xét riêng trước khi coi là an toàn tương đương VPS/Hosting Commerce. Không gọi AgencyAPI thật trong lượt audit. Nguồn: [buycronjob.php](../backend/controllers/client/buycronjob.php).

## 6. Cpanel Và Hỗ Trợ

| Khu vực | Bằng chứng | Giới hạn |
| --- | --- | --- |
| Dashboard tài chính | Test service + HTTP/browser, tách nạp/QR Order/chi ví/đơn và làm mới | Chưa đối soát số thực tế với sao kê trong lượt này |
| Sidebar cpanel | 18 ca detail/alias và 29 đích menu được kiểm active state; không match nhầm prefix; mở tổ tiên đúng | Phần lớn matrix đổi URL trên DOM chung, **không phải** mở thật 29 handler |
| Giao diện Admin | Form hồ sơ, themed wallet, độ tương phản văn bản, 320–1.440px sáng/tối; mở thật danh sách user/config VPS | Chưa screenshot mọi màn Admin với mọi kích thước |
| VPS/Hosting | Test quyền sửa catalog/dịch vụ, tồn hàng, mode và phiên bản chống ghi đè | Chưa vận hành nguồn cấp thật |
| Lịch sử | Source không mặc định lọc riêng Admin; `logs`/`log_balance` lấy toàn bộ rồi áp bộ lọc khi có | Log chỉ có sự kiện handler đã ghi; không phải mọi hành động đều được audit tự động; có lỗi lọc ngày bên dưới |
| Forum | Guard đăng nhập, test Admin moderation và một phần navigation/remount/timer | Chưa nghiệm thu chat cộng đồng đa người thật |
| Review | Điều kiện/quyền, avatar, gắn sản phẩm, duyệt/sửa/xóa giữ audit qua test | Popup mời sau mua còn lỗi F02 |
| Ticket/Google | Bộ HTTP/browser riêng đạt; kiểm phản hồi và lỗi có thông báo | Chưa SMTP/Google thật |
| Chat nhanh | Nhớ phiên, tiếp tục, receipts/typing, phân quyền và mock AI; các bộ support đạt | Không thử model/bridge thật; không có chứng nhận đa thiết bị hoặc lưu vĩnh viễn |
| Cấu hình/mail/coupon | Test settings, Google settings, SMTP settings, mail queue giả và coupon VPS legacy | Chưa chứng minh coupon dùng được trong Commerce mới; không gửi email thật |

Kiểm route tĩnh: **154 RewriteRule**, 43 href nội bộ dạng literal trong menu/landing đều map được rule. Tuy nhiên có **3 target file không tồn tại**. Có route hợp lệ về cú pháp không có nghĩa handler tồn tại hoặc chức năng chạy được. Links PHP động và quyền runtime phải kiểm riêng.

## 7. Vấn Đề Còn Mở

### F01 — P1: Chuyển Hoa Hồng Chưa Nguyên Tử

**Vị trí:** [affiliate_withdraw.php](../backend/controllers/client/affiliate_withdraw.php), đoạn đọc `ref_money` khoảng dòng 31, `PlusCredits` khoảng dòng 41 và trừ hoa hồng khoảng dòng 47.

**Nguyên nhân xác minh từ source:** đọc số hoa hồng, cộng ví, trừ hoa hồng và ghi log là các bước riêng; handler chưa có transaction/row lock/idempotency bao toàn bộ. Hai request cùng đọc số hoa hồng cũ hoặc lỗi giữa các bước có nguy cơ làm tiền/ledger không nhất quán. Chưa tái hiện khai thác và **không kết luận giao dịch khách đã bị lỗi**.

**Đề xuất:** giao dịch DB bao toàn bộ, khóa bản ghi user, ledger và key chống trùng; kiểm hai tab/double click/crash/rollback trước dùng rộng. Không sửa tiền lịch sử để che sai lệch.

### F02 — P2: Mua Xong Có Yêu Cầu Đánh Giá Nhưng Không Hiện Popup

**Vị trí:** [review-invitation.php:4](../frontend/components/review-invitation.php#L4), [legal.php:368](../backend/services/legal.php#L368); test `tests/fixtures/checkout/workflow-checks.php:23` và `tests/checkout-workflow-browser.cjs:16`.

**Tái hiện:** Hosting mua thành công, DB có yêu cầu đánh giá chính chủ, trang lịch sử không có `data-review-invitation`; browser chờ popup bị timeout. Gửi/duyệt/sửa/xóa đánh giá qua trang riêng vẫn đạt trong cùng nhóm kiểm.

**Nguyên nhân:** component còn yêu cầu `legal_user_has_current_acceptances` mặc định cho `terms/privacy`. Popup xác nhận chính sách đầu Console đã bỏ; checkout không bảo đảm mọi khách cũ đã xác nhận đúng hai phiên bản đó. Tài khoản đăng ký thường có acceptance hiện hành có thể không gặp; khách cũ hoặc sau đổi phiên bản chính sách có thể gặp.

**Đề xuất:** tách điều kiện hiển thị lời mời khỏi consent Console đã bỏ; vẫn giữ quyền sở hữu giao dịch và consent công khai khi gửi bài. Test khách cũ, khách Google, chính sách đổi phiên bản, mua VPS/Hosting và Bỏ qua không hỏi lại. Đây là lỗi luồng, không chỉ một assertion sai chữ.

### F03 — P2: Tìm Kiếm Cpanel Trỏ Tới File Thiếu

**Vị trí:** [admin/header.php:711](../frontend/layouts/admin/header.php#L711), [.htaccess:146](../.htaccess#L146).

Form tìm kiếm trỏ `/cpanel/search`, rule map tới `frontend/pages/admin/search.php` nhưng file không có trong commit đã kiểm. Người dùng Admin có thể gặp đích hỏng khi gửi tìm kiếm. Chưa mở cpanel production bằng tài khoản thật để xác minh response thực tế.

Hai route cũ khác cũng thiếu file: `/features` → `frontend/pages/features/index.php` và `/model/admin/withdraw` → `backend/controllers/admin/withdraw.php`. Chưa thấy hai route này là thao tác chính trong 43 href literal đã rà; xếp là route mồ côi cần quyết định giữ/bỏ, không tự xây thêm tính năng từ tên route.

**Đề xuất:** khôi phục đúng chức năng search đã chốt hoặc ẩn control khi chưa có backend; chuẩn hóa route dormant bằng thông báo/redirect phù hợp. Test trên Apache/Caddy/router thực tế, không chỉ fixture router.

### F04 — P2: Lọc Ngày Lịch Sử Không Có Tác Dụng Đúng

**Vị trí:** [logs.php:51](../frontend/pages/admin/history/logs.php#L51), [logs.php:133](../frontend/pages/admin/history/logs.php#L133), [transactions.php:47](../frontend/pages/admin/history/transactions.php#L47), [transactions.php:115](../frontend/pages/admin/history/transactions.php#L115).

**Đã tái hiện query builder, không nối DB:** query không lọc giống hệt query có `shortByDate=1`; khoảng `2026-12-01 to 2026-12-01` cũng không thêm điều kiện. Khoảng hai ngày khác nhau có thêm điều kiện.

**Nguyên nhân:** UI gửi `shortByDate` nhưng hai trang không xử lý tham số này. Nhánh `createdate` chỉ áp điều kiện nếu ngày đầu khác ngày cuối. Người quản trị tưởng đang xem hôm nay nhưng thực tế có thể vẫn xem mọi ngày.

**Đề xuất:** dùng helper lọc ngày hiện có, chuẩn hóa khoảng `[đầu ngày, cuối ngày]` cả khi cùng ngày, giữ filter qua phân trang, giới hạn `page/limit`. Kiểm thêm Hôm nay/Tuần này/Tháng này, ngày đơn, khoảng ngày và rỗng. Không thay dữ liệu log.

### F05 — P2: Test Trong Repo Chưa Theo Kịp Source

Giữ nguyên kết quả đỏ của test gốc; không sửa assertion để làm đẹp audit.

| Nhóm test gốc | Lỗi / phân loại |
| --- | --- |
| `commerce.php` | Fixture Phase 1 không có `users`, nhưng checkout hiện khóa/kiểm hồ sơ từ bảng này |
| `commerce-payment.php` | Thiếu nạp dependency `functions.php` để dùng `check_email`, sau đó còn cần fixture hồ sơ xác minh |
| `commerce-golive.php`, `commerce-preorder.php` | Khách giả chưa có họ tên/điện thoại/bằng chứng email hiện hành |
| `checkout-http.php --profile-only --browser` | Đi được 20 kiểm tra rồi fixture thiếu `legal_acceptances`; các bước email/mail/browser phía sau chưa được suite này chạy hết |
| `account-commerce-navigation.cjs` | Đòi click Đặt trước khi fixture đang còn hàng; nút disabled là hành vi đúng |
| `commerce-payment-browser.cjs` | Đòi hiện lại form chọn phương thức sau unpause dù QR cũ còn pending; code hiện chủ động ẩn form chống trả lặp |
| `console-sidebar-browser.cjs` | Qua được 8 đích rồi tìm link invoice độc lập đã bỏ khỏi sidebar; invoice nay nằm trong Thanh toán |
| `home-announcement.php` | Đòi wrapper `card_notice` trong màn thẻ cào đã được retire |
| `hosting-demo.php` | Fixture/demo setup cũ; thất bại mua với Error bị service bọc, chưa chứng nhận lại toàn bộ bộ test cũ; mua Hosting HTTP và direct UI hiện hành có kiểm riêng đạt |

Bản test dẫn xuất trong thư mục audit riêng chỉ thêm path/dependency/schema/hồ sơ giả cho bốn suite Commerce, **không đổi assertion hoặc runtime service**. Kết quả 247 ca đạt không thay cho việc cập nhật các test gốc của repo. Riêng F02 vẫn là hành vi ứng dụng đã tái hiện, không xếp chung thành “toàn bộ test đỏ đều do test cũ”.

## 8. Kết Quả Kiểm Thử

| Đợt | Kết quả | Cách đọc |
| --- | --- | --- |
| 42 nhóm baseline chính | 35 nhóm exit 0, 7 nhóm không đạt | Giữ log lỗi gốc, gồm vấn đề fixture/test cũ và F02 |
| 13 nhóm bổ sung | 11 nhóm exit 0, 2 nhóm không đạt | Hai nhóm đỏ là home-announcement và hosting-demo |
| 4 suite fixture tương thích mới | 4/4 đạt; Order 67, Payment 92, Fulfillment 47, Preorder 41 | Chỉ bổ sung fixture; không sửa app/assertion |
| Browser mua trực tiếp hiện hành | 95/95 đạt | Wallet Paid, QR pending, 320/390/768/1.440px, lịch sử và sáng/tối |
| Browser cpanel theme/navigation | Đạt | 18 alias/detail, 29 menu active, contrast và form 320–1.440px; phân biệt matrix URL với mở handler thật |
| Browser sidebar rộng | Không đạt sau 24 check, 8 đích đầu hoạt động | Dừng vì link invoice standalone đã bỏ; phần sau chưa được script này chạy |
| Query builder Lịch sử | Tái hiện F04 ở cả 2 trang | Recorder trong RAM, bỏ header I/O, không thực thi SQL |
| Guest production | 24 lượt ban đầu + matrix hình ảnh bổ sung | Không POST, không dùng session có sẵn; chỉ xác minh trang công khai/guard |
| Route source | 154 rule; 43 href literal có map; 3 target thiếu | Không coi map rule là bằng chứng chức năng hoạt động |

Không cộng tất cả dòng PASS thành số ca độc lập hoặc phần trăm hoàn thành toàn hệ thống: nhiều bộ kiểm chồng nhau. Code đã có chức năng, test local đạt và production đã nghiệm thu là ba kết luận khác nhau.

Các nhóm đạt gồm auth-security, email-codes, auth-navigation/HTTP, oauth-email-security, onboarding, identity, ticket-google-theme/HTTP, admin RBAC/user/VPS, service-management, sales-mode, customer-reviews, admin-forum, coupon legacy, dashboard, QR/deposit-status, recharge history, export access, security alerts, settings/mail giả, VPS order workflow và support memory/receipts/mock AI/browser. Tên lệnh, exit code, thời gian và lỗi nằm trong evidence JSON riêng.

## 9. Evidence Và Cách Kiểm Lại

Thư mục evidence local, không đưa nguyên thư mục private vào Git:

```text
C:/Users/Meow/.codex/private/vynx-web-flow-audit-20261201/
  source-verification.json
  tests/results.json
  tests/results-selected.json
  tests/*.log
  fixture-compat/results.json
  fixture-compat/*-adaptations.json
  browser-followup/results.json
  browser-followup/*.log
  guest/results.json
  guest-visual/results.json
  routes.json
  filter-proof.php
```

Tên thư mục giữ ngày bắt đầu 01/12; báo cáo mang ngày kết thúc 02/12. Log chứa dữ liệu fixture giả, không chứa credential production. Screenshot local nằm trong các thư mục `vynx-direct-purchase-qa` và `vynx-admin-theme-navigation-20261201` của Windows Temp; không dùng chúng làm ảnh tài khoản khách thật.

## 10. Thứ Tự Xử Lý Đề Xuất

1. **An toàn tiền:** xử lý transaction/idempotency Affiliate; giữ gói chưa có hàng bị chặn và đối soát Paid chưa cấp theo runbook hiện có.
2. **Luồng sau mua:** sửa F02 và cập nhật test mua hiện hành, giữ consent đánh giá/ownership; không khôi phục popup bắt đọc chính sách đầu Console.
3. **Cpanel:** xử lý search thiếu backend và bộ lọc Lịch sử; test dữ liệu fixture nhiều thành viên/ngày và phân trang.
4. **Bộ test:** đồng bộ fixture hồ sơ/email, bỏ kỳ vọng UI Cart/invoice/thẻ cào đã retire; vẫn giữ kiểm bảo toàn dữ liệu và chống thu trùng.
5. **Nghiệm thu tích hợp riêng:** Google/CAPTCHA/SMTP/SePay/provider thật trên staging có kiểm soát; đọc trạng thái worker/schema/flags production bằng quyền phù hợp trước bất kỳ phát hành nào.

Mọi dòng trên là đề xuất, chưa cấp quyền sửa ứng dụng hoặc mở bán. Lượt audit không thay nghiệp vụ đang chạy và không deploy.
