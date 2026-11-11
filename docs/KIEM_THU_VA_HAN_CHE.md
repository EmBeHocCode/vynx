# Kiểm thử, lỗi còn mở và hạn chế

**Mốc hồ sơ: 29/10/2026.** Đợt gộp tài liệu không chạy lại toàn bộ các bộ test bên dưới. Kết quả được giữ theo đúng ngày, môi trường và phạm vi; không phải chứng nhận toàn website đã ổn định.

**Bổ sung 31/10/2026:** bản sửa quản lý VPS/Hosting đã được thực hiện trong source release, chưa commit/deploy hoặc đồng bộ XAMPP. Xem mục 8; không dùng kết quả này để đóng các lỗi mua VPS ở mục 3.

## 1. Cách đọc bằng chứng

| Loại | Chứng minh được | Không chứng minh được |
| --- | --- | --- |
| Đọc source / static test | Nhánh logic, wiring, guard và nguy cơ có trong code | Lỗi đã xảy ra với khách thật |
| Unit / fixture SQL / HTTP | Các tình huống giả lập qua logic/controller/session và DB tách biệt | Provider, ngân hàng, SMTP hoặc model thật đã hoạt động đúng |
| Browser fixture / local | Luồng UI trên dữ liệu và viewport đã kiểm tra | Mọi role, thiết bị hoặc production session |
| Production read-only / hash | Bản đã cài, kết nối, quyền từ chối và snapshot dữ liệu | Giao dịch thật xuyên suốt, lịch sử không từng lỗi, model trả lời tốt mọi câu |

Đường dẫn evidence bên dưới là vị trí ghi trong hồ sơ; không cam kết mọi ảnh còn tồn tại. Bản note gốc được archive, có hash riêng: [Nguồn tài liệu](NGUON_TAI_LIEU.md).

## 2. Kết quả kỹ thuật tiêu biểu

| Phạm vi / mốc | Kết quả ghi nhận | Giới hạn |
| --- | --- | --- |
| Doanh số tháng, 29/10 | Unit 31/31; SQL 6/6; HTTP + browser 13/13, 4 kích thước và 2 theme | DB/phiên giả, không doanh số tạo từ khách thật |
| Tình trạng VPS, 29/10 | 34/34; HTTP + browser 23/23, 1440/768/390/320, tìm kiếm/bộ lọc/phân trang | Trạng thái DB, không provider uptime |
| Deploy dashboard | 52 staging, 12 probe chỉ đọc trước/sau, 7 route public; 1.438 protected file không đổi | Không browser production đã đăng nhập |
| Meow routing, 29/10 | 82 + 48 + 140 + 111 = 381 kiểm tra | Mock/probe, không chấm văn phong model thật |
| AWS Meow grounding | 213 test / 1.777 assertion, audit 12/12, guard 8/8 | Staging chặn mạng, không lượt model thật |
| Checkout cơ bản, audit 29/10 | HTTP 23/23; order workflow 22/22; manual-order HTTP/browser 16/16 | Provider/mail giả; chưa xử lý hết retry khác key |
| Audit hai lỗi tái hiện | **23/25**, đỏ ở so giá và hiển thị chờ | Cố ý giữ assertion phát hiện lỗi, chưa sửa runtime |
| Route local, 26/10 | 72 URL guest + 72 URL phiên admin, 34 endpoint anonymous GET; Node local 121 | Đường dẫn/render/từ chối, không submit mọi form/action |
| CAPTCHA local, 26/10 | 48 kiểm tra mỗi checkout, auth 38 và subfolder 17 theo hồ sơ | Chỉ ngoại lệ loopback được giới hạn; không bypass production |
| Landing/frontend, 24/10 | PHP landing 28/28, footer synthetic 15/15, bộ JS scoped và browser dark/light/mobile | Không audit bảo mật toàn site hoặc benchmark FPS |

Các con số có thể khác ở checkpoint cũ vì bộ test được mở rộng. Không cộng lại các dòng thành một “tổng mọi test đã đạt hôm nay”.

## 3. Audit đơn hàng → thanh toán → cấp VPS: còn mở

Audit ngày 29/10 chỉ thêm test/báo cáo; **chưa sửa runtime hoặc deploy các lỗi dưới đây**.

### P1. Mất phản hồi làm bỏ mã ý định mua

- **Vị trí:** `frontend/pages/vps/index.php:515`, `:718`, `:774`; callback lỗi xóa `pendingVpsOrderKey`, key chỉ trong bộ nhớ.
- **Nguyên nhân:** nếu request đầu đã commit nhưng mất response, retry/reload tạo key khác. Backend chống trùng cùng key và chặn key khác khi còn unresolved; một đơn paid không chặn ý định mới.
- **Mức bằng chứng:** nguy cơ xác nhận từ source và snippet production, **chưa tái hiện browser trừ tiền hai lần end-to-end**. Same-key test đạt không bao phủ lỗi này.
- **Cần sửa:** giữ/khôi phục một key qua lỗi mạng/reload, tra kết quả có ownership, không gửi provider lại khi chưa rõ; chỉ tạo ý định mua mới khi khách thực sự mua thêm.
- **Test cần hoàn tất:** mất response sau commit rồi retry/reload; fixture hiện còn lỗi setup session/chấp thuận chính sách.

Browser audit ban đầu giả định `route.fetch` giữ auth nhưng không đúng; đổi sang API login thì kẹt policy gate. Đã dừng. Script setup không tới checkout phải trả `INCONCLUSIVE`/exit 2, không tính là bằng chứng double charge hoặc PASS.

### P2. Giá đổi nhưng đơn không coupon vẫn bị thu mà không xác nhận lại

- **Vị trí:** `backend/controllers/client/buyvps.php:124`.
- **Nguyên nhân:** chỉ so `expected_total` khi có coupon; đơn thường không được bảo vệ tương đương.
- **Tái hiện:** fixture hiển thị/expected 11.000đ, đổi margin 10 → 20%, backend vẫn thu 12.000đ thành công dù request gửi expected 11.000đ.
- **Cần sửa:** so báo giá đã được khách chấp thuận cho **mọi đơn** trước giữ tiền/gọi provider. Giá đổi trả quote mới để khách xác nhận; giá thực thu vẫn do backend tính, không tin số client.

### P2. Đơn trực tiếp review không hiện trong khối chờ của khách

- **Vị trí:** `frontend/pages/vps/history.php:40`.
- **Nguyên nhân:** query bắt đầu từ `vps_order_queue`; direct checkout không có queue row.
- **Tái hiện:** checkout `review`, ví đã giữ tiền, invoice `unpaid`, chưa có service, nhưng không render `pending-vps-title`.
- **Cần sửa:** lấy checkout của chính khách làm nguồn, left join queue/invoice tùy chọn. Ghi rõ đang giữ tiền/chờ đối soát, không hướng khách thanh toán lại.

### Vận hành. Một email cấp phát failed

Snapshot production có 1 `vps_order_mail` failed, checkout liên quan paid và có receipt. Không suy ra cấp phát/thanh toán thất bại. Worker tồn tại, Ready, last result 0; chưa gửi lại email.

Nguyên nhân chưa xác định. Check sơ bộ từng dùng nhầm `host_smtp`; helper thực dùng `smtp_host`, nên không kết luận thiếu SMTP từ khóa nhầm. Cần xem cấu hình hiệu lực dạng boolean và log đã che dữ liệu trước khi quyết định retry.

## 4. Snapshot production 29/10

- Provider tường minh **demo**; manual/auto approval chưa có giá trị bật, code chỉ bật khi đúng chuỗi `1`.
- 8 bảng tiền/đơn/dịch vụ được kiểm tra là InnoDB.
- Chưa thấy số dư âm, checkout lệch invoice, trùng định danh dịch vụ, active thiếu IP/password hoặc unresolved/queue quá 15 phút tại thời điểm đó.
- `VynxVpsOrderWorker` tồn tại, Ready, last result 0; không chạy tay worker để thử.
- 12/16 file audit khớp source sau chuẩn hóa xuống dòng; 4 file khác là reconciliation helper, trang mua, lịch sử VPS khách và hóa đơn khách. Phải merge giữ tìm kiếm/chức năng production, không copy đè local.

Đây là ảnh chụp một thời điểm, không chứng minh lịch sử chưa từng lỗi. Không có giao dịch tiền thật, provider call, email/model thật hoặc migration trong audit.

## 5. Landing: kết luận giữ lại sau khi bỏ log lặp

Hero chỉ có LetterGlitch WebGL2 và pointer state của chính nó; spotlight mouse-follow cũ đã bị thay thế. Ký tự khoảng 10px tăng hàng/cột theo diện tích; sweep dài/ngắn, click, cursor lift giữ riêng trong Hero, dừng trước Console. Body particles từ Console; Pixel Magnet tương đương Canvas 2D chỉ ở Final CTA. Card MagicBento-style thích nghi PHP/DOM, bỏ cột hover sheen cũ.

Giữ dark/light, reduced motion, dừng hidden/offscreen, cleanup và fallback CSS. Reveal thuộc GSAP; hiệu ứng card không tranh transform khi reveal đang chạy. Kiểm tra pixel/canvas đã ghi nhận không blank; responsive theo các viewport đã test. Không có cam kết mọi máy 60 FPS/CWV hoặc tải production.

| Kiểm tra frontend cũ | Phạm vi tiêu biểu |
| --- | --- |
| LetterGlitch | 7 nhóm, 12 fingerprint thuật toán, shader/context restore, dark/light, biên Console |
| Atmosphere / motion / particles | 4 / 5 / 6 nhóm ở checkpoint tương ứng; không dùng test spotlight cũ mô tả bản mới |
| Footer | 6 nhóm JS + 15/15 renderer tổng hợp; 320/390/tablet/desktop, liên hệ/social |
| MagicBento | 6 nhóm, 14 card target, native links, destroy/remount, reduced motion |
| Pixel Magnet | 6 nhóm, count 50, contract, hot `#f70052`, pointer/idle và không chặn CTA |
| Selection | 3 nhóm, 8 document head và editor hook; màu hồng `#e11d48` |
| Intro | Startup/compositor đã điều chỉnh, có skip/fallback; không hứa triệt tiêu mọi lag trên mọi thiết bị |

Pixel Magnet là **bản tự triển khai tương đương**, không có source Pro được cấp phép; không nhận là tích hợp nguyên bản React Bits Pro. LetterGlitch/MagicBento và các bản port phải giữ attribution/license kèm source. License React Bits ghi MIT + Commons Clause theo note, không tự diễn giải thành không hạn chế thương mại.

Evidence giao diện: thư mục `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration`; ảnh WebGL dark/light/mobile, MagicBento, Pixel Magnet và các gói deploy. Demo hình ảnh hạ tầng chỉ minh họa, không chứng nhận data center hoặc region đang hoạt động.

## 6. Hạn chế dùng trong báo cáo

1. **Tài chính/đơn:** còn ba lỗi audit ở trên; chưa đủ nghiệm thu live provider, callback ngân hàng thật và mọi nhánh Hosting/Cronjob/đối soát/renew/upgrade dưới lỗi mạng.
2. **Bot:** nguồn giá/route/read-only đã có guard nhưng nhận diện hữu hạn; chưa có bộ policy/SLA/backup/hoàn tiền được duyệt đầy đủ, chưa chấm model thật toàn diện về độ ngắn, đại từ, history và đổi chủ đề.
3. **Bảo mật/quyền:** các test scoped không phải pentest toàn site; RBAC handoff còn lưu ý một số cấu hình provider cần pass riêng che secret theo role. Không suy từ ẩn nút ra bảo vệ backend đầy đủ.
4. **Đồng bộ/QA:** local, release, GitHub và production có khác biệt. Route GET/render pass không chứng minh submit mọi form hoặc mọi thiết bị/role; ứng viên P1 ngày 26/10 chưa phát hành toàn bộ phải kiểm manifest trước khi tuyên bố đã sửa.
5. **Hạ tầng/khả năng vận hành:** VM web Windows khoảng 1GB RAM ở lần đo cũ, chưa benchmark tải/backup restore toàn hệ thống. Lab Windows/RDP chưa tạo, không dùng VM web làm sản phẩm remote.

Trạng thái corpus chưa bật trong note 26/10 không phủ định các phép đọc grounded được deploy 29/10; ngược lại, grounded read-only không có nghĩa mọi kiến thức và chất lượng hội thoại đã đạt.

## 7. Lệnh regression để tiếp tục, không tự chạy trên production

Chạy từ source release bằng PHP XAMPP; chỉ sau khi kiểm tra harness tạo DB tạm được bảo vệ. HTTP/SQL test cần DB test local, không credential production. Những lệnh này chưa được chạy lại bởi đợt dọn note.

```powershell
& C:/xampp/php/php.exe tests/vps-checkout.php
& C:/xampp/php/php.exe tests/vps-order-workflow.php
& C:/xampp/php/php.exe tests/checkout-http.php --order-audit --audit-http-only
& C:/xampp/php/php.exe tests/monthly-sales.php
& C:/xampp/php/php.exe tests/vps-health.php
& C:/xampp/php/php.exe tests/meow-readonly.php
```

Browser cần `VYNX_TEST_NODE` và `VYNX_TEST_PLAYWRIGHT` theo harness. Audit 23/25 cần chuyển xanh bằng sửa lỗi, **không xóa assertion**. Sửa setup `tests/order-retry-audit.cjs` có kiểm chứng trước khi dùng nó kết luận P1.

Evidence riêng audit: `C:/Users/Meow/.codex/visualizations/2026/10/29/vynx-order-audit`; dashboard: `.../2026/10/29/vynx-dashboard-release`. Snapshot/log gốc có bản archive theo [nguồn](NGUON_TAI_LIEU.md). Thứ tự triển khai xem [công việc tiếp theo](CONG_VIEC_TIEP_THEO.md).

## 8. Bản sửa quản lý VPS / Hosting, 31/10/2026

### Đã sửa trong source release

- VPS nâng cấp/gia hạn: bỏ HTTP tải template và SMTP đồng bộ sau thanh toán. Email chuyển sang `service_mail_outbox`; lỗi log/mail không thay đổi giao dịch đã hoàn tất. PHP ghi log lỗi, không in warning vào JSON.
- Intent nâng cấp/gia hạn VPS và thao tác Hosting lưu cùng key/payload trong `sessionStorage`, khôi phục bằng status endpoint có kiểm tra quyền. Mất mạng/JSON hỏng/reload/CSRF hết hạn không xóa key chưa rõ kết quả; lỗi đầu vào chắc chắn được phân biệt để khách sửa lại. Giới hạn: lưu theo tab, không phải đồng bộ nhiều tab/thiết bị hoặc bảo đảm giữ key sau khi đóng tab.
- Hosting khách/admin dùng chung service: khóa dịch vụ, đặt chỗ tiền và sổ `hosting_operations`; gọi provider ngoài transaction. Từ chối chắc chắn hoàn tiền đúng một lần; timeout/kết quả mơ hồ giữ review, không tự gửi lại hoặc hoàn mù. Cài lại xóa thành công/tạo thất bại không rơi vào gia hạn. Gia hạn hết hạn không mở khóa trước khi đặt chỗ tiền.
- Bắt buộc CSRF admin/khách; khóa chỉnh metadata thủ công khi còn thao tác pending/review. Chọn đúng WHM theo IP + username đã lưu, kiểm tra gói đang bán/cùng WHM, giá tăng dương, không giảm disk. Cron thống nhất field, kiểm tra HTTP(S)/phút và quote URL thành một đối số shell POSIX.
- Hosting không tạo phiên cPanel lúc tải trang; chỉ tạo khi bấm nút. Thống kê thiếu từng phần có fallback, không NaN. Tách quyền gia hạn khỏi công cụ khác khi hết hạn/khóa. VPS tải OS theo provider/server của chính dịch vụ; không lưu mật khẩu reinstall tự nhập khi upstream không hỗ trợ hoặc không xác nhận.

### Kết quả kiểm tra trong lượt sửa

| Bộ kiểm tra | Kết quả | Phạm vi |
| --- | --- | --- |
| `tests/service-management.php` | 44 assertion đạt | MariaDB tạm, tiền/log/rollback/concurrency/replay, provider giả, guard CSRF thực |
| `tests/vps-checkout.php` | 41 đạt | Transaction, concurrency, refund, unknown result |
| `tests/vps-order-workflow.php` | 22/22 | Hàng chờ, cấp phát demo, email mock; lỗi SMTP không đổi paid |
| `tests/checkout-http.php --demo` | 53/53 | Bootstrap/controller/session thật trên DB tạm, không mạng provider |
| `tests/checkout-http.php` | 23/23 | HTTP và provider giả; không phải live provider |
| `tests/admin-vps-security.php` / `provider-tls.php` / `vps-cron-lifecycle.php` | 25 / 10 / 10 đạt | Quyền, TLS và lifecycle đã có |
| `tests/service-intents-browser.cjs` | 10 đạt | Edge + jQuery thật, mất JSON/reload/readonly status/double click/storage fail |
| `tests/service-management-browser.cjs` | 8 đạt | Hosting UI: Cron/nâng cấp/cPanel/admin/khóa; 1440/768/390px không tràn ngang; không pageerror |
| PHP lint | 23 file đạt | File runtime và fixture trong phạm vi sửa |

**Browser VPS chưa chốt nghiệm thu:** một lượt trước đã chạy được mua/gia hạn/nâng cấp, sau đó vướng assertion nhãn demo cũ. Assertion đã cập nhật theo cảnh báo "chưa có máy chủ hoặc kết nối SSH/RDP thật". Lượt chạy lại có lúc mất trạng thái đăng nhập trước checkout dù login endpoint trả success; diagnostic độc lập lại giữ được phiên. Không kết luận toàn bộ browser VPS đạt, không quy lỗi này cho provider hoặc bỏ kiểm tra đăng nhập để lấy PASS. Bước sau cần xác minh setup fixture/session trước khi chạy lại ca mất response sau commit xuyên UI. HTTP regression và test intent độc lập không thay thế ca này.

Evidence: `C:/Users/Meow/.codex/visualizations/2026/10/31/service-management-audit/`, gồm báo cáo lỗi ban đầu, `browser-hosting-final`, `browser-vps-fixed`, `browser-vps-final` và `browser-vps-verified`. Giữ cả kết quả thất bại để đối chiếu; không dùng screenshot đẹp làm bằng chứng mọi chức năng đã hoạt động.

### Chưa làm và giới hạn phát hành

Không commit/push/deploy, áp migration vào DB ứng dụng, đồng bộ source XAMPP, chạy worker thật, gửi email thật hoặc gọi thao tác provider thật trong lượt này. Chưa đối soát giao dịch VPS cũ của khách.

Hosting review hiện chặn mutation tiếp theo; **chưa có màn hình/worker đối soát Hosting mới**. Cần người có quyền đối chiếu provider và sổ tiền trước khi thiết kế bước settle/refund có audit; không tự UPDATE status hoặc hoàn tiền theo phỏng đoán. Bản sửa không thay luồng mua Hosting, không chứng nhận các cron cũ hoặc mọi luồng liên quan đã dùng chung lock mới.

Trước phát hành phải kiểm tra InnoDB và áp migration additive `20261031_service_management.sql`, phát hành đồng bộ backend/frontend và xác minh scheduler mail. Quy trình ở [VAN_HANH.md](VAN_HANH.md). Nghiệm thu provider thật cần dịch vụ test và quyền thực hiện thao tác cụ thể; test giả không chứng minh credential, package mapping và quyền reseller của upstream thực tế.
