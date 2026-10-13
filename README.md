# Vynx 1.1.0

<p align="center">
  <img src="upload/theme/vynx-logo.png" alt="Vynx" width="128">
</p>

<p align="center">
  Nền tảng thương mại điện tử bán, bàn giao và quản lý Cloud VPS, Hosting và Cronjob.<br>
  Tài liệu này là báo cáo kỹ thuật thu gọn, đồng thời là hướng dẫn đọc source cho thành viên trong nhóm.
</p>

> Trạng thái tài liệu: đối chiếu trực tiếp với source trên nhánh <code>main</code> ngày 16/09/2026.  
> Phiên bản ứng dụng: <strong>1.1.0</strong>. Múi giờ: <strong>Asia/Ho_Chi_Minh</strong>.  
> Ký hiệu: ✅ đã có trong source · ⚙️ cần cấu hình dịch vụ ngoài · 🧪 cần kiểm thử thêm · 🗺️ thuộc roadmap, chưa triển khai.

<a id="muc-luc"></a>
## Mục lục

Tài liệu bổ sung: [Tài khoản Meow-AI: Console/Hồ sơ dùng chung, đăng nhập, quyền riêng và danh tính chat hỗ trợ](notes/MEOW_AI_ACCOUNT.md). Vào Console không nâng bot thành admin hoặc mở quyền mua/nạp tiền. [Nhật ký Console/Hồ sơ](notes/MEOW_AI_CONSOLE_LOG.md).

Tài chính AI có kiểm soát: [hạn mức, bằng chứng, quyền, worker và kiểm thử](notes/MEOW_AI_FINANCE.md). Tự duyệt mặc định **tắt**; mã nguồn có chức năng không có nghĩa production đã được bật. [Nhật ký tài chính AI](notes/MEOW_AI_FINANCE_LOG.md).

1. [Tổng quan đề tài](#tong-quan)
2. [Phạm vi và trạng thái thực tế](#pham-vi)
3. [Vai trò và quyền hạn](#vai-tro)
4. [Kiến trúc hệ thống](#kien-truc)
5. [Tính năng chi tiết](#tinh-nang)
6. [Luồng nghiệp vụ xuyên suốt](#luong-nghiep-vu)
7. [Routing và API nội bộ](#routing)
8. [Cơ sở dữ liệu](#co-so-du-lieu)
9. [Tích hợp bên ngoài](#tich-hop)
10. [Sơ đồ hệ thống](#so-do)
11. [Cấu trúc source](#cau-truc-source)
12. [Bảo mật và toàn vẹn dữ liệu](#bao-mat)
13. [Cài đặt local](#cai-dat-local)
14. [Triển khai production](#trien-khai)
15. [Kiểm thử và nghiệm thu](#kiem-thu)
16. [Lịch sử commit](#lich-su-commit)
17. [Giới hạn và roadmap](#gioi-han)
18. [Quy ước đóng góp và bản quyền](#dong-gop)

<a id="tong-quan"></a>
## 1. Tổng quan đề tài

Vynx gom toàn bộ hành trình sử dụng dịch vụ hạ tầng vào một website:

<ol>
  <li>Khách khám phá sản phẩm trên landing page.</li>
  <li>Đăng ký, đăng nhập và bảo vệ tài khoản.</li>
  <li>Nạp số dư, chọn cấu hình và đặt dịch vụ.</li>
  <li>Nhận VPS/Hosting/Cronjob và quản lý trong Console.</li>
  <li>Nhận hỗ trợ qua ticket, chat hoặc diễn đàn; theo dõi lịch sử và thông báo.</li>
</ol>

Hệ thống dùng PHP thuần theo hướng module tăng dần. Apache nhận URL thân thiện, <code>.htaccess</code> chuyển request tới page/controller, bootstrap khởi tạo session/database/service, controller kiểm tra request rồi thao tác MySQL hoặc API nhà cung cấp.

### Giá trị theo đối tượng

| Đối tượng | Giá trị nhận được |
|---|---|
| Guest | Xem sản phẩm/chính sách, chat hỗ trợ, đăng ký hoặc đăng nhập |
| Customer | Quản lý ví, dịch vụ, tài khoản, ticket, forum và thông báo trong Console |
| Admin | Quản lý tài khoản, tiền, sản phẩm, đơn hàng, máy chủ, ticket và cấu hình |
| Nhóm phát triển | Frontend/backend tách thư mục, route rõ ràng, migration riêng, có audit |

### Công nghệ

| Lớp | Công nghệ |
|---|---|
| Frontend | HTML, CSS, JavaScript, jQuery, Bootstrap, Remix Icon, Public Sans |
| Backend | PHP 8+, controller/service thuần PHP |
| Database | MySQL 8 hoặc MariaDB 10.4+ |
| Web server | Apache 2.4, <code>mod_rewrite</code>, <code>.htaccess</code> |
| Package | PHPMailer, Google API Client, Google2FA, Bacon QR Code, Pusher PHP SDK |
| Provider | VPS API, Agency/Cronjob API, WHM/cPanel, bank/card gateway |

[↑ Mục lục](#muc-luc)

<a id="pham-vi"></a>
## 2. Phạm vi và trạng thái thực tế

| Module | Trạng thái | Nguồn dữ liệu | Ghi chú |
|---|---:|---|---|
| Landing marketing | ✅ | Cấu hình site + PHP view | Tách khỏi Console; responsive; light/dark |
| Auth | ✅ | <code>users</code>, <code>auth_tokens</code> | Register/login/Google/reset/2FA |
| Hồ sơ và avatar | ✅ | <code>users</code> + <code>upload/avatars</code> | Crop, khung động, xóa avatar cũ |
| Ví và nạp tiền | ✅⚙️ | Invoice/card/balance log | Cần cấu hình bank/card gateway |
| Cloud VPS | ✅⚙️ | Database + VPS provider | Đặt, điều khiển, gia hạn, nâng cấp |
| Hosting | ✅⚙️ | Database + WHM/cPanel | Đặt, quản lý, gia hạn, cron vòng đời |
| Cronjob | ✅⚙️ | Database + Agency API | Tạo, bật/tắt, gia hạn, xóa, xem log |
| Ticket + landing chat | ✅ | <code>tbl_tickets</code>, <code>tbl_ticket_replies</code> | Dùng chung lịch sử |
| Forum | ✅ | Nhóm bảng <code>forum_*</code> | Bài, reply, reaction, chat, online, notification |
| Chính sách | ✅ | <code>legal_documents</code>, <code>legal_acceptances</code> | Version hóa và audit đồng ý |
| Admin dashboard | ✅ | Dữ liệu nghiệp vụ | Role là <code>level = admin</code> |
| AI chatbot | MVP | Có bridge Meow, chat admin, hỗ trợ ngoài ca và danh tính bot riêng | Mở rộng tool/knowledge còn theo roadmap; tài chính tự duyệt là opt-in có bằng chứng |
| Automated tests | MVP | Có integration/HTTP và browser cho auth, checkout, hỗ trợ và Meow/tài chính | Chưa bao phủ toàn bộ nghiệp vụ; kết quả tài chính xem tài liệu liên kết ở đầu README |

### Ngoài phạm vi hiện tại

- Vynx không tự xây hypervisor/datacenter; cấp VPS phụ thuộc provider.
- Vynx không phải ngân hàng/cổng thẻ; chỉ gửi request và nhận callback.
- Đã có bridge/chat Meow và danh tính bot có quyền giới hạn. Knowledge base đồng bộ toàn shop và tool quản trị tổng quát chưa hoàn thành; tài chính chỉ chạy qua verifier/executor được giới hạn riêng.
- Chưa có queue tổng quát và CI/CD hoàn chỉnh. Đã có worker tài chính CLI opt-in và các suite integration/HTTP/browser theo module; chưa bao phủ toàn hệ thống.
- Chưa production-ready cho tới khi xử lý các rủi ro ở phần 12.

[↑ Mục lục](#muc-luc)

<a id="vai-tro"></a>
## 3. Vai trò và quyền hạn

| Vai trò | Xác định bằng | Có thể làm |
|---|---|---|
| Guest | Không có session user | Xem landing/chính sách, chat bằng guest token, auth/reset |
| Customer | Session trỏ tới user hợp lệ | Quản lý tài khoản, ví, dịch vụ của mình, ticket, forum |
| Admin | <code>users.level = admin</code> | Mở <code>/cpanel/*</code> và quản trị hệ thống |
| Scheduler | Cron của server | Đối soát bank, hết hạn/gia hạn/xóa dịch vụ |
| Provider | Credential server-side | Cấp/điều khiển dịch vụ, trả callback |

Ranh giới chính:

- Customer query dịch vụ/ticket theo <code>user_id</code> của chính mình.
- Layout/controller admin kiểm tra <code>level = admin</code>.
- Guest chat giữ raw token trong browser; database chỉ lưu SHA-256 hash.
- Reaction có unique user + target type + target ID.
- Chỉ có customer/admin, chưa phải RBAC nhiều quyền chi tiết.

[↑ Mục lục](#muc-luc)

<a id="kien-truc"></a>
## 4. Kiến trúc hệ thống

~~~text
Browser
  → Apache + .htaccess
  → PHP page hoặc controller
  → backend/bootstrap/init.php
  → Session + CSRF + Database + Service
  → MySQL và/hoặc API nhà cung cấp
  → JSON response hoặc HTML view
~~~

| Thành phần | Trách nhiệm | Ví dụ |
|---|---|---|
| Page/View | Render giao diện | <code>frontend/pages/vps/index.php</code> |
| Layout | Header/sidebar/footer theo khu vực | <code>frontend/layouts/app/*</code> |
| Controller | Validate request, gọi service, trả JSON | <code>backend/controllers/client/buyvps.php</code> |
| Service | DB, provider, legal, notification, idempotency | <code>backend/services/*</code> |
| Job | Tác vụ định kỳ | <code>backend/jobs/cron/*</code> |
| Migration/Seed | Schema evolution và dữ liệu mẫu | <code>backend/migrations/*</code> |

Vynx chưa phải framework MVC hoàn chỉnh: một số page/controller legacy vẫn có truy vấn và nghiệp vụ. Việc tách tiếp phải tăng dần, không đổi route/API contract đang chạy.

[↑ Mục lục](#muc-luc)

<a id="tinh-nang"></a>
## 5. Tính năng chi tiết

### 5.1 Landing page và theme

**Hiển thị**

- Marketing header riêng, hero, lợi ích, gói nổi bật, use case, quy trình thuê, FAQ, CTA và footer.
- CTA sản phẩm dẫn tới <code>/vps</code>; đăng nhập Console dẫn tới <code>/login</code>.
- Header nhận biết session; user đã đăng nhập thấy avatar, khung và lối vào Console.
- Chat hỗ trợ hoạt động trên desktop/mobile.
- Light/dark ưu tiên dark, lưu bằng key <code>vynx-theme</code>.

**Cơ chế**

1. <code>index.php</code> nạp <code>frontend/pages/landing/index.php</code>.
2. Landing dùng layout/CSS/JS riêng, không kéo sidebar dashboard vào marketing.
3. Landing, Console và Admin đọc chung key theme, đồng bộ giữa các tab.
4. Font Public Sans dùng thống nhất; logo lấy từ <code>upload/theme/vynx-logo.png</code>.
5. Landing không ép policy popup; chính sách bắt buộc tại đăng ký/checkout/Console.

### 5.2 Đăng ký, đăng nhập và khôi phục

#### Đăng ký

**Đầu vào:** username, password, họ tên, email, phone, CCCD, mã giới thiệu và checkbox chính sách.

1. Controller kiểm tra CSRF, captcha nếu bật, dữ liệu bắt buộc và định dạng.
2. Kiểm tra trùng username/email/phone/CCCD.
3. Tạo user, token, 2FA secret và quan hệ giới thiệu.
4. Ghi acceptance Điều khoản + Bảo mật.
5. Lưu username/password vào session <code>pending_login</code>.
6. Frontend chuyển tới <code>/login?registered=1</code>.

Kết quả: form login tự điền thông tin vừa đăng ký nhưng không tự đăng nhập; user phải bấm Đăng nhập.

#### Đăng nhập

1. <code>POST /model/login</code> kiểm tra CSRF, captcha và credential.
2. Sai password tăng <code>login_attempts</code>; vượt ngưỡng có thể khóa tài khoản.
3. User bị <code>banned</code> bị từ chối.
4. Nếu bật 2FA, response chuyển tới <code>/verify/{token}</code>.
5. Thành công reset số lần sai, cập nhật thiết bị/thời gian, ghi log, tạo session.
6. Redirect tới <code>/home</code> bên trong Console, không quay về landing.

| Tính năng | Cách hoạt động |
|---|---|
| Google OAuth | Tạo/tìm user theo provider/provider_id rồi tạo session |
| Quên mật khẩu | Gửi token qua SMTP, reset tại <code>/reset-password/{token}</code> |
| Remember me | Backend có token 30 ngày; checkbox UI hiện đang tắt |
| Logout | Hủy session |

### 5.3 Hồ sơ, avatar và bảo mật

| Nhóm | Hành vi |
|---|---|
| Hồ sơ | Cập nhật tên, email, phone, CCCD |
| Mật khẩu | Kiểm tra password hiện tại, confirm mới, rate delay và log |
| 2FA | Tạo QR/secret, verify mã Google Authenticator, bật/tắt |
| Avatar | Icon camera → Đổi avatar/Đổi khung → crop/zoom/preview → lưu |
| Khung | Asset trong <code>assets/images/frame</code>, nằm trên avatar, giữ ảnh động ở UI |

**Lưu avatar**

1. Browser nhận JPG/PNG/WebP tối đa 8 MB, crop vuông và nén WebP/JPEG.
2. Backend dùng <code>finfo</code> kiểm tra MIME, nhận output tối đa 1 MB.
3. File ngẫu nhiên gắn user ID + frame ID, lưu ở <code>upload/avatars</code>.
4. Database chỉ lưu đường dẫn tương đối trong <code>users.avatar</code>; frame ID nằm trong tên file.
5. Sau update thành công, backend chỉ xóa avatar cũ đúng pattern và đúng thư mục.
6. Avatar runtime bị loại khỏi Git để không làm nặng source.

### 5.4 Ví, nạp tiền và hóa đơn

#### Nạp ngân hàng

1. User chọn bank/số tiền; frontend tạo QR với nội dung <code>prefix_autobank + user_id</code>.
2. Cron gọi API lịch sử giao dịch.
3. Tìm user từ nội dung, kiểm tra <code>trans_id</code> chưa xử lý.
4. <code>operation_locks</code> chặn cộng hai lần.
5. Ghi invoice, cộng số dư, cập nhật tổng nạp, log và hoa hồng nếu bật.

#### Nạp thẻ

1. Kiểm tra telco, amount, serial, pin, rate và thẻ trùng.
2. Gửi gateway, lưu <code>pending</code>.
3. Callback kiểm tra chữ ký và chỉ nhận record pending.
4. Thành công cộng tiền rồi chuyển <code>completed</code>; sai chuyển <code>error</code>.

| Bảng/field | Vai trò |
|---|---|
| <code>users.money</code> | Số dư mua dịch vụ |
| <code>log_balance</code> | Tiền trước/thay đổi/sau + lý do |
| <code>invoices</code> | Giao dịch nạp legacy |
| <code>tbl_invoices</code> | Hóa đơn dịch vụ |
| <code>cards</code> | Yêu cầu nạp thẻ |

### 5.5 Cloud VPS

#### Mua VPS

**Đầu vào:** package, OS, chu kỳ 1/2/3/6/12/24/36 tháng, server name, password, addon CPU/RAM/SSD.

1. Kiểm tra POST, CSRF, session và checkbox chính sách.
2. Tải catalog provider, không tin giá frontend.
3. Lấy giá chu kỳ, cộng margin và addon có hệ số giảm.
4. Kiểm tra số dư, ghi acceptance service/payment.
5. Tạo operation key 15 phút chống mua trùng.
6. Trừ tiền, ghi balance log và invoice.
7. Gọi provider tạo VPS.
8. Thành công: lưu <code>tbl_cloudvps</code>, mã hóa AES password, ghi log, gửi email nếu SMTP bật.
9. Thất bại: hoàn số dư, ghi log hoàn tiền, operation failed.

#### Quản lý VPS

| Chức năng | Xử lý |
|---|---|
| Danh sách/chi tiết | History/dashboard theo user và provider |
| Start/stop/reboot | <code>actionvps.php</code> → provider |
| Reinstall OS | Action rebuild/reinstall kèm OS ID |
| Gia hạn | Tính giá/chu kỳ, ownership, provider renew |
| Nâng cấp | CPU/RAM/SSD, tính phí, provider upgrade |
| Hết hạn/xóa | Cron VPS theo rule hiện có |

### 5.6 Hosting/cPanel

#### Mua Hosting

1. Kiểm tra login, CSRF, package active, WHM active, domain và số tháng.
2. Gọi WHM lấy domain để tránh tạo trùng.
3. Tính package × tháng, chiết khấu user và coupon.
4. Ghi acceptance và operation lock.
5. Trừ số dư rồi tạo account qua WHM/cPanel.
6. Thành công lưu <code>purchased_hosting</code> cùng domain, username, server, package snapshot, hạn dùng.
7. Provider lỗi thì hoàn tiền và đóng operation failed.

#### Sau khi mua

- Customer xem history/dashboard và gia hạn.
- Admin quản lý WHM server, package/order; suspend/unsuspend, đổi package/password, chuyển quyền, xóa.
- Cron Hosting đánh dấu hết hạn, gia hạn tự động nếu đủ điều kiện và xóa quá hạn.

### 5.7 Cronjob

1. User nhập URL, cron expression, HTTP method, header/body, server và số tháng.
2. Backend lấy server/giá từ Agency API.
3. Áp markup và chiết khấu cộng tác viên.
4. Ghi acceptance, trừ tiền, gọi API tạo job.
5. Thành công lưu <code>tbl_cronjobs</code>; thất bại hoàn tiền.
6. Dashboard hiển thị thông tin/log; action active/stop/delete.
7. Gia hạn tải lại giá server, trừ tiền, gọi API; API lỗi được hoàn tiền.
8. Mua/gia hạn có thể phát sinh commission giới thiệu.

### 5.8 Ticket và landing support chat

#### Ticket Console

- Customer tạo ticket với subject + message đầu.
- Reply chỉ khi ticket thuộc customer và chưa đóng.
- Admin reply → <code>answered</code>; customer reply → <code>open</code>.
- Admin có thể đóng; ticket đóng từ chối reply customer.
- Hai phía polling mỗi 5 giây, thấy message không cần reload.
- Submission guard chặn cùng nội dung gửi liên tiếp.

#### Chat landing

| Đối tượng | Cơ chế |
|---|---|
| Guest | Nhập tên/email; raw token ở browser, DB giữ hash |
| User đã login | Chat gắn vào <code>user_id</code> |
| Guest login sau | Ticket guest đang mở được liên kết sang account |
| Admin | Xem/trả lời trong Ticket admin |

Landing chat dùng chung <code>tbl_tickets</code> và <code>tbl_ticket_replies</code>, nên lịch sử đồng bộ với ticket Console.

### 5.9 Forum, chat Admin và online

#### Bài viết

- Query database, phân trang, search, filter category/newest/popular/pinned.
- Title 5–180 ký tự, content 10–10.000 ký tự, category active.
- Chủ bài/admin đổi published/solved; chỉ admin ghim.
- View tăng một lần cho mỗi user hoặc guest key trên một bài.

#### Bình luận và reaction

- Comment/reply nằm trong <code>forum_comments</code>; reply dùng <code>parent_id</code>.
- Dựng cây reply; soft-delete dùng <code>is_deleted</code>.
- Like/dislike/emoji nằm trong <code>forum_reactions</code>.
- Bấm lại đúng reaction sẽ gỡ; đổi reaction sẽ update.
- Chủ bài/comment nhận notification khi người khác tương tác.

#### Chat và realtime

- Mỗi user có tối đa một conversation với admin.
- Message có sender, receiver, read state và timestamp.
- Admin xem list conversation kèm unread count.
- Forum sync mỗi 1 giây khi tab hiển thị; người nhận thấy tin mới không reload.
- Bootstrap cập nhật <code>last_activity_at</code>; online là user hoạt động trong 5 phút.
- Chuông dùng <code>forum_notifications</code>, badge tối đa <code>99+</code>, đọc từng mục/tất cả, click deep-link.

### 5.10 Sound và chống gửi trùng

| Sự kiện | Hành vi |
|---|---|
| Gửi message thành công | Phát <code>assets/sound/texting.mp3</code> sau success |
| Notification mới | Phát <code>assets/sound/notification.mp3</code> một lần |
| Reload/quay lại | Chỉ phát nếu notification ID mới hơn ID trong localStorage |
| Bấm gửi nhanh | Disable nút frontend + submission guard backend |

Chu kỳ polling: Forum 1 giây; ticket 5 giây; landing chat mở 5 giây; landing unread 10 giây; chuông 12 giây.

### 5.11 Chính sách

Vynx có 5 tài liệu: Điều khoản, Bảo mật, Thanh toán/hoàn tiền, Dịch vụ và Hỗ trợ.

1. Nội dung có version trong <code>legal.php</code>.
2. Mỗi version có SHA-256 hash trong <code>legal_documents</code>.
3. Register ghi terms + privacy.
4. Checkout ghi service + payment/refund với loại/ID sản phẩm.
5. Console policy gate: checkbox chỉ mở sau 5 giây ở frontend lẫn backend.
6. UI acknowledgement tối đa 24 giờ trong sessionStorage; đóng tab/browser, logout hoặc hết hạn sẽ hỏi lại khi vào Console.
7. Database lưu user, document/version/hash, context, reference, IP, user-agent và thời gian.

### 5.12 Admin dashboard

| Nhóm | Khả năng |
|---|---|
| Tổng quan/lịch sử | Dashboard, logs, giao dịch |
| User | Thêm/sửa, cộng/trừ tiền, khóa/mở, level, discount |
| Recharge | Bank, auto bank, card, promotion, coupon |
| VPS/Cronjob | Plan sync, addon/markup, history, provider config |
| Hosting/Ticket/System | WHM, package/order, chat, theme/logo/settings |

Admin UI dùng Public Sans, theme, notification center, avatar/frame và sound giống Console.

### 5.13 Affiliate

- Link giới thiệu gắn <code>ref_id</code> khi đăng ký.
- Theo dõi click, tổng/số dư hoa hồng và log.
- Nạp tiền/mua/gia hạn một số dịch vụ có thể cộng commission theo cấu hình.
- Customer có affiliate/withdraw; admin có history/config.
- Controller xử lý admin withdraw hiện thiếu, xem phần giới hạn.

[↑ Mục lục](#muc-luc)

<a id="luong-nghiep-vu"></a>
## 6. Luồng nghiệp vụ xuyên suốt

### 6.1 Guest thành customer

~~~text
Landing
  → xem sản phẩm/chính sách
  → register + đồng ý terms/privacy
  → tạo user + pending_login
  → /login?registered=1 tự điền
  → user bấm Login
  → 2FA nếu bật
  → session
  → /home Console
~~~

### 6.2 Mua dịch vụ

| Bước | VPS | Hosting | Cronjob |
|---:|---|---|---|
| 1 | Package/OS/cycle/addon | Package/domain/tháng/coupon | URL/expression/server/tháng |
| 2 | Tải giá provider | Package + WHM | Server/giá Agency |
| 3 | Margin/addon | Discount/coupon | Markup/discount |
| 4 | Ví/chính sách | Ví/chính sách | Ví/chính sách |
| 5 | Lock + trừ tiền | Lock + trừ tiền | Trừ tiền |
| 6 | Provider cấp VPS | WHM tạo account | Agency tạo job |
| 7 | Lưu service | Lưu service | Lưu job |
| 8 | Lỗi: hoàn tiền | Lỗi: hoàn tiền | Lỗi: hoàn tiền |

### 6.3 Message và notification

~~~text
Customer/Guest gửi message
  → validate CSRF/identity/ownership
  → submission guard
  → INSERT message
  → update ticket/conversation
  → INSERT notification
  → response success + send sound
  → polling người nhận
  → badge/chấm nháy + notification sound
  → mở tin → mark read
~~~

### 6.4 Vòng đời dịch vụ

Các module có status/hạn dùng và cron riêng. Grace period, paid retention và state machine đầy đủ đã có thiết kế trong roadmap nhưng chưa được chuẩn hóa thành service lifecycle engine chung.

[↑ Mục lục](#muc-luc)

<a id="routing"></a>
## 7. Routing và API nội bộ

### Route giao diện

| URL | Chức năng | File đích |
|---|---|---|
| <code>/</code> | Landing | <code>frontend/pages/landing/index.php</code> |
| <code>/home</code> | Console | <code>frontend/pages/home/index.php</code> |
| <code>/login</code>, <code>/register</code> | Auth | <code>frontend/pages/auth/*</code> |
| <code>/vps</code>, <code>/hosting</code>, <code>/cronjob</code> | Catalog/order | Pages service |
| <code>/customer/history/*</code> | Service đã mua | History/dashboard |
| <code>/deposit</code>, <code>/card</code> | Nạp tiền | Billing pages |
| <code>/customer/profile</code>, <code>/customer/security</code> | Account | Account pages |
| <code>/customer/ticket</code> | Support | Support pages |
| <code>/forum</code>, <code>/forum/post/{id}</code> | Forum | Forum controllers |
| <code>/policies/*</code> | Chính sách | Legal pages |
| <code>/cpanel/*</code> | Admin | Admin pages |

### Endpoint mutation

| Endpoint | Mục đích |
|---|---|
| <code>/model/register</code>, <code>/model/login</code> | Auth |
| <code>/model/update/*</code> | Profile/avatar/password |
| <code>/model/authenticator</code> | 2FA |
| <code>/model/order/{vps,hosting,cronjob}</code> | Đặt dịch vụ |
| <code>/model/action/{vps,hosting,cronjob}</code> | Điều khiển |
| <code>/model/renew/{vps,cronjob}</code> | Gia hạn |
| <code>/model/upgrade/vps</code> | Nâng cấp |
| <code>/model/ticket/action</code> | Ticket create/reply/fetch |
| <code>/model/support-chat</code> | Landing chat |
| <code>/model/forum/action</code> | Forum action/sync |
| <code>/model/notifications</code> | Load/mark read |
| <code>/model/legal/accept</code> | Acceptance |
| <code>/api/deposit/card</code> | Card callback |

URL không lộ đuôi PHP; direct access tới implementation bị chặn; <code>/assets/*</code> rewrite tới public assets.

[↑ Mục lục](#muc-luc)

<a id="co-so-du-lieu"></a>
## 8. Cơ sở dữ liệu

| Nhóm | Bảng | Dữ liệu |
|---|---|---|
| Identity | <code>users</code>, <code>auth_tokens</code>, <code>logs</code> | User, role, remember token, activity |
| Wallet | <code>invoices</code>, <code>tbl_invoices</code>, <code>log_balance</code>, <code>cards</code> | Nạp, hóa đơn, số dư |
| Catalog | <code>options</code>, <code>promotions</code>, <code>tbl_coupons</code>, <code>tbl_coupon_used</code> | Config/promo/coupon |
| VPS | <code>tbl_cloudvps</code>, <code>tbl_cloudvps_packages</code> | VPS và plan |
| Hosting | <code>hosting_packages</code>, <code>purchased_hosting</code>, <code>whm_info</code> | Package/account/WHM |
| Cronjob | <code>tbl_cronjobs</code> | Request, provider ID, hạn |
| Support | <code>tbl_tickets</code>, <code>tbl_ticket_replies</code> | Ticket/chat |
| Forum | <code>forum_categories</code>, <code>forum_posts</code>, <code>forum_comments</code>, <code>forum_reactions</code> | Community |
| Realtime | <code>forum_conversations</code>, <code>forum_chat_messages</code>, <code>forum_notifications</code>, <code>forum_post_views</code> | Chat/unread/view |
| Legal | <code>legal_documents</code>, <code>legal_acceptances</code> | Version/acceptance |
| Integrity | <code>operation_locks</code> | Idempotency |
| Affiliate | <code>log_ref</code> + user ref fields | Commission |

### Migration

| File | Mục đích |
|---|---|
| <code>20260902_add_user_avatar.sql</code> | Avatar |
| <code>20260903_create_forum.sql</code> | Forum/chat/notification/online |
| <code>20260912_create_legal_policies.sql</code> | Policy/acceptance |
| <code>20260912_create_operation_locks.sql</code> | Idempotency |
| <code>20260913_add_landing_support_chat.sql</code> | Guest ticket/channel |
| <code>20260913_add_forum_post_views.sql</code> | Unique view |
| <code>20260913_add_user_identity_fields.sql</code> | Phone/CCCD |

Forum category seed ở <code>backend/seeds/20260903_forum_categories.sql</code>. View không hard-code post/comment/reaction/chat/online/notification.

[↑ Mục lục](#muc-luc)

<a id="tich-hop"></a>
## 9. Tích hợp bên ngoài

| Tích hợp | File | Dữ liệu | Khi lỗi |
|---|---|---|---|
| VPS provider | <code>vps_api.php</code> | Catalog/OS/order/action/renew/upgrade | Flow mua hoàn tiền |
| Agency | <code>agency_api.php</code> | Cron server/create/log/action | Mua/gia hạn hoàn tiền |
| WHM/cPanel | <code>hosting.php</code> | Domain/account/package/action | Trả reason, mua hoàn tiền |
| SMTP | Mail helper | Reset/bàn giao/ticket | Bỏ qua nếu chưa config |
| Google OAuth | <code>google.php</code> | Profile | Không tạo session nếu lỗi |
| reCAPTCHA | Auth | Captcha token/IP | Từ chối |
| Bank API | Cron bank | Transactions | Retry kỳ sau |
| Card gateway | Controller/callback | Card/status/signature | Pending/error |

Credential thật chỉ ở config server-side hoặc option bảo vệ; không đưa lên Git.

[↑ Mục lục](#muc-luc)

<a id="so-do"></a>
## 10. Sơ đồ hệ thống

### 10.1 Architecture

~~~mermaid
flowchart LR
    U[Browser] --> AP[Apache + .htaccess]
    AP --> V[Views]
    AP --> C[Client Controllers]
    AP --> A[Admin Controllers]
    AP --> F[Forum Controllers]
    AP --> CB[Callbacks]
    V --> B[bootstrap/init.php]
    C --> B
    A --> B
    F --> B
    CB --> B
    B --> S[Session · CSRF · Legal · Notification]
    B --> D[Database Service]
    B --> P[VPS · Agency · WHM Services]
    D --> M[(MySQL/MariaDB)]
    P --> X[External Providers]
    CR[Server Cron] --> J[backend/jobs/cron]
    J --> D
    J --> X
~~~

### 10.2 Use Case

~~~mermaid
flowchart LR
    G([Guest]) --> G1[Landing · Products · Policies]
    G --> G2[Register · Login · Reset]
    G --> G3[Support Chat]
    C([Customer]) --> C1[Profile · Avatar · 2FA]
    C --> C2[Wallet · Invoice]
    C --> C3[Buy/Manage Services]
    C --> C4[Ticket · Forum · Notification]
    C --> C5[Affiliate]
    A([Admin]) --> A1[Dashboard · Users · Billing]
    A --> A2[Catalog · Provider · Orders]
    A --> A3[Ticket · Moderation]
    A --> A4[Theme · Settings]
    S([Scheduler]) --> S1[Bank Reconciliation]
    S --> S2[Expire · Renew · Remove]
~~~

### 10.3 ERD rút gọn

~~~mermaid
erDiagram
    USERS ||--o{ AUTH_TOKENS : owns
    USERS ||--o{ CLOUD_VPS : owns
    USERS ||--o{ PURCHASED_HOSTING : owns
    USERS ||--o{ CRONJOBS : owns
    USERS ||--o{ INVOICES : receives
    USERS ||--o{ TICKETS : creates
    TICKETS ||--o{ TICKET_REPLIES : contains
    USERS ||--o{ TICKET_REPLIES : writes
    USERS ||--o{ FORUM_POSTS : authors
    FORUM_CATEGORIES ||--o{ FORUM_POSTS : classifies
    FORUM_POSTS ||--o{ FORUM_COMMENTS : contains
    FORUM_COMMENTS ||--o{ FORUM_COMMENTS : parent
    USERS ||--o{ FORUM_REACTIONS : reacts
    FORUM_POSTS ||--o{ FORUM_POST_VIEWS : tracks
    USERS ||--o{ FORUM_NOTIFICATIONS : receives
    USERS ||--|| FORUM_CONVERSATIONS : opens
    FORUM_CONVERSATIONS ||--o{ FORUM_CHAT_MESSAGES : contains
    USERS ||--o{ LEGAL_ACCEPTANCES : accepts
    LEGAL_DOCUMENTS ||--o{ LEGAL_ACCEPTANCES : versioned_by
    USERS ||--o{ OPERATION_LOCKS : starts
~~~

### 10.4 Activity — mua VPS

~~~mermaid
flowchart TD
    A([Bắt đầu]) --> B[Chọn package · OS · cycle · addon]
    B --> C{Đã login?}
    C -- Không --> D[Login]
    D --> B
    C -- Có --> E[CSRF + input]
    E --> F[Tải catalog + tính giá server-side]
    F --> G{Đủ tiền + policy?}
    G -- Không --> H[Nạp tiền / xác nhận]
    H --> B
    G -- Có --> I[Operation lock]
    I --> J[Trừ tiền + log + invoice]
    J --> K[Provider create]
    K --> L{Thành công?}
    L -- Có --> M[Lưu VPS + mã hóa password + email]
    L -- Không --> N[Hoàn tiền + failed]
    M --> O([My VPS])
    N --> P([Error])
~~~

### 10.5 Sequence — đặt VPS

~~~mermaid
sequenceDiagram
    actor User
    participant UI as VPS Order UI
    participant CT as buyvps.php
    participant DB as MySQL
    participant API as VPS Provider
    User->>UI: Chọn cấu hình + policy
    UI->>CT: POST /model/order/vps + CSRF
    CT->>API: Lấy catalog/giá
    API-->>CT: Product + pricing
    CT->>DB: Check user/balance + acceptance + lock
    CT->>DB: Trừ ví + log + invoice
    CT->>API: createOrder
    alt Success
        API-->>CT: VPS ID/IP/password
        CT->>DB: INSERT tbl_cloudvps
        CT-->>UI: success
    else Failure
        API-->>CT: error
        CT->>DB: Hoàn tiền + failed
        CT-->>UI: error
    end
~~~

### 10.6 Class Diagram

~~~mermaid
classDiagram
    class DB {
        +query_safe(sql, params)
        +get_row_safe(sql, params)
        +get_list_safe(sql, params)
        +insert_safe(table, data)
        +update_safe(table, data, where, params)
    }
    class Session {
        +send(user)
        +get()
        +destroy()
    }
    class TdhostAPI {
        +getProducts(type)
        +getOsList(serverId)
        +createOrder(params)
        +actionVps(vpsId, action, osId)
        +renewVps(vpsId, cycle)
        +upgradeVps(vpsId, cpu, ram, disk)
    }
    class AgencyAPI {
        +getCronServers()
        +createCronjob(params)
        +getCronjobLogs(transId)
        +actionCronjob(transId, action, data)
    }
    class LegalService {
        +getActiveDocuments(types)
        +recordAcceptances(user, context, reference)
    }
    class NotificationService {
        +create(user, type, related)
        +loadInbox(user)
        +markRead(user, id)
    }
    DB <.. TdhostAPI
    DB <.. AgencyAPI
    DB <.. LegalService
    DB <.. NotificationService
    Session --> DB
~~~

### 10.7 Deployment

~~~mermaid
flowchart TB
    BR[Desktop/Mobile Browser] -->|HTTPS| WEB[Apache 2.4]
    WEB --> PHP[PHP 8]
    PHP --> APP[Vynx]
    APP --> DB[(MySQL/MariaDB)]
    APP --> FS[(upload/cache/log)]
    APP --> VPS[VPS API]
    APP --> WHM[WHM/cPanel]
    APP --> AG[Agency API]
    APP --> PAY[Bank/Card APIs]
    APP --> MAIL[SMTP/OAuth/reCAPTCHA]
    CRON[OS Scheduler] --> APP
~~~

### 10.8 Service Lifecycle mục tiêu

> Đây là roadmap. Source có active/expired/suspended và cron riêng, chưa có paid retention đầy đủ.

~~~mermaid
stateDiagram-v2
    [*] --> provisioning
    provisioning --> active: Provider thành công
    provisioning --> failed: Provider lỗi
    active --> expiring: Sắp hết hạn
    expiring --> active: Gia hạn
    expiring --> suspended: Hết hạn
    suspended --> active: Grace payment
    suspended --> retained: Paid retention
    retained --> active: Restore
    retained --> deleted: Hết thời gian
    suspended --> deleted: Quá hạn/xóa
    deleted --> [*]
~~~

[↑ Mục lục](#muc-luc)

<a id="cau-truc-source"></a>
## 11. Cấu trúc source

~~~text
vynx_v1.1.0/
├── index.php
├── .htaccess
├── config.example.php
├── backend/
│   ├── bootstrap/init.php
│   ├── controllers/{client,admin,forum,public,callbacks}/
│   ├── services/
│   ├── jobs/cron/
│   ├── migrations/
│   └── seeds/
├── frontend/
│   ├── layouts/{landing,app,account,admin}/
│   ├── pages/
│   └── public/assets/
├── database/schema.sql
├── scripts/audit_project.php
├── ROADMAP.md
└── API_Documentation.md
~~~

| Muốn hiểu | Đọc theo thứ tự |
|---|---|
| Request | <code>.htaccess</code> → route target → bootstrap |
| Auth | Auth page → login/register controller → session |
| VPS | VPS page → <code>buyvps.php</code> → <code>vps_api.php</code> → DB |
| Support | Ticket/landing JS → controller → notification service |
| Forum | Forum controller → service → JS → migration |

Xem thêm [README_SOURCE_STRUCTURE.md](README_SOURCE_STRUCTURE.md) và [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md).

[↑ Mục lục](#muc-luc)

<a id="bao-mat"></a>
## 12. Bảo mật và toàn vẹn dữ liệu

### Đã có

| Cơ chế | Phạm vi |
|---|---|
| CSRF | Luồng ghi dữ liệu chính |
| Session + admin gate | Customer/Admin |
| Ownership | Service/ticket/forum chat |
| Login attempt lock | Auth |
| reCAPTCHA + 2FA | Tùy cấu hình |
| Prepared helper | Code mới và nhiều controller |
| AES | VPS password trước khi ghi DB |
| MIME/path validation | Avatar |
| Idempotency | VPS/Hosting/card/bank |
| Policy hash | Acceptance audit |

### Phải làm trước production

1. Password account còn SHA-1; migrate sang <code>password_hash</code>/<code>password_verify</code>.
2. VPS/Agency client đang tắt TLS peer verification; phải bật.
3. Audit và chuyển query legacy sang prepared statements.
4. Rate limit bền vững cho auth/support/forum/provider actions.
5. Mã hóa/che log/rotate credential dịch vụ chặt hơn.

Không commit <code>config.php</code>, <code>.env</code>, dump production, token, API key, password, upload hoặc dữ liệu khách hàng.

[↑ Mục lục](#muc-luc)

<a id="cai-dat-local"></a>
## 13. Cài đặt local

### Yêu cầu

- PHP 8.0+ với curl, fileinfo, gd, mbstring, mysqli, openssl, session, xml, zip.
- Apache 2.4 có <code>mod_rewrite</code> và <code>AllowOverride All</code>.
- MySQL 8 hoặc MariaDB 10.4+.
- Composer 2.

### Bước 1 — Clone

~~~bash
git clone https://github.com/EmBeHocCode/vynx.git
cd vynx
composer install
~~~

### Bước 2 — Config

~~~powershell
Copy-Item config.example.php config.php
~~~

Điền DB, AES key/IV và provider credentials. Không commit <code>config.php</code>.

### Bước 3 — Database

~~~bash
mysql -u root -p -e "CREATE DATABASE vynx CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p vynx < database/schema.sql
mysql -u root -p vynx < backend/migrations/20260902_add_user_avatar.sql
mysql -u root -p vynx < backend/migrations/20260903_create_forum.sql
mysql -u root -p vynx < backend/migrations/20260912_create_legal_policies.sql
mysql -u root -p vynx < backend/migrations/20260912_create_operation_locks.sql
mysql -u root -p vynx < backend/migrations/20260913_add_landing_support_chat.sql
mysql -u root -p vynx < backend/migrations/20260913_add_forum_post_views.sql
mysql -u root -p vynx < backend/migrations/20260913_add_user_identity_fields.sql
mysql -u root -p vynx < backend/seeds/20260903_forum_categories.sql
~~~

Backup trước khi chạy migration trên DB có dữ liệu.

### Bước 4 — VirtualHost

~~~apache
<VirtualHost *:80>
    ServerName vynx.local
    DocumentRoot "C:/xampp/htdocs/vynx_v1.1.0"
    <Directory "C:/xampp/htdocs/vynx_v1.1.0">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
~~~

Thêm <code>127.0.0.1 vynx.local</code> vào hosts, restart Apache:

- <code>http://vynx.local/</code> — Landing.
- <code>http://vynx.local/home</code> — Console.
- <code>http://vynx.local/cpanel/home</code> — Admin.

### Bước 5 — Dữ liệu môi trường

- Tạo admin local và đặt <code>level = admin</code>.
- Cấu hình site/bank/payment/SMTP/Google/captcha/provider bằng dữ liệu test.
- Không import dump production hoặc token thật vào máy demo.

[↑ Mục lục](#muc-luc)

<a id="trien-khai"></a>
## 14. Triển khai production

1. Chuẩn bị VPS/hosting có Apache, PHP, MySQL, HTTPS và scheduler.
2. Clone; chạy <code>composer install --no-dev --optimize-autoloader</code>.
3. Tạo config server-only; import schema/migration; cấp quyền upload/cache/log.
4. Cấu hình domain, SSL, provider/payment/mail/OAuth/captcha và backup/restore.
5. Gắn cron, smoke test route, kiểm tra log rồi mở traffic.

~~~text
backend/jobs/cron/bank.php
backend/jobs/cron/hosting/expired.php
backend/jobs/cron/hosting/extend.php
backend/jobs/cron/hosting/remove.php
backend/jobs/cron/vps/expired.php
backend/jobs/cron/vps/remove.php
~~~

Endpoint cron phải được bảo vệ bằng CLI scheduler, network allowlist hoặc reverse-proxy secret.

[↑ Mục lục](#muc-luc)

<a id="kiem-thu"></a>
## 15. Kiểm thử và nghiệm thu

~~~bash
php scripts/audit_project.php
composer validate --no-check-publish
~~~

Audit script lint PHP ngoài vendor và kiểm tra target tĩnh trong <code>.htaccess</code>. Chế độ <code>--strict</code> fail nếu còn route thiếu.

Kết quả kiểm tra ngày 16/09/2026: <strong>158 file PHP, 0 lỗi cú pháp, 2 target route còn thiếu</strong> (<code>/features</code> và controller admin withdraw). Composer validate chưa được chạy trên máy audit vì Composer CLI không có trong PATH.

| Luồng | Kết quả cần thấy |
|---|---|
| Auth | Register → login prefill → click login → <code>/home</code>; 2FA đúng/sai |
| Money | Bank/card không cộng trùng; balance log/invoice khớp |
| Commerce | Service còn sau refresh; provider lỗi hoàn tiền |
| Support | Hai browser thấy reply không reload; sound một lần |
| Forum | Post/comment/reaction/chat còn sau refresh; view unique |
| UI | Mobile không overflow; light/dark đồng bộ; dialog đúng contrast |

Không chạy provider/payment thật trong audit mặc định vì có thể phát sinh tiền/tài nguyên.

[↑ Mục lục](#muc-luc)

<a id="lich-su-commit"></a>
## 16. Lịch sử commit

> Nguồn: <code>git log --date=iso</code> nhánh main. Thời gian UTC+07:00.

| Commit | Thời gian | Nội dung |
|---|---|---|
| <code>346c17e</code> | 20/08/2026 18:50 | Mobile avatar editor |
| <code>2f124a6</code> | 12/09/2026 10:17 | Đưa source Vynx lên repo |
| <code>eaa5ca1</code> | 12/09/2026 10:21 | Đúng logo Vynx |
| <code>8d6338a</code> | 12/09/2026 11:01 | Implementation roadmap |
| <code>b26a144</code> | 12/09/2026 11:35 | Policy version + acceptance |
| <code>025c634</code> | 12/09/2026 11:58 | Console policy gate |
| <code>9bb49f6</code> | 12/09/2026 12:10 | Guest policy experiment |
| <code>b66607e</code> | 12/09/2026 12:17 | Widen landing |
| <code>21f9933</code> | 12/09/2026 12:29 | Simplify policy/cursor |
| <code>ad0515b</code> | 12/09/2026 23:39 | Theme upload fallback |
| <code>84c57e2</code> | 13/09/2026 02:54 | Landing chat ↔ ticket |
| <code>1fee4a9</code> | 13/09/2026 03:29 | Unified notifications |
| <code>1864973</code> | 13/09/2026 03:54 | Forum reaction notification/sound |
| <code>bdbb1ea</code> | 13/09/2026 04:09 | Forum/ticket realtime sound |
| <code>b5db0db</code> | 13/09/2026 04:19 | Duplicate submission guard |
| <code>428eef1</code> | 13/09/2026 04:24 | Confirm only after saved |
| <code>4c0c4f3</code> | 13/09/2026 04:31 | Reduce sound latency |
| <code>fa3e392</code> | 13/09/2026 04:38 | Sync replies for recipients |
| <code>e65d1de</code> | 13/09/2026 04:43 | Console/account polish |

| Giai đoạn | Mốc | Kết quả |
|---|---|---|
| Nền tảng | 20/08–12/09 | Source 1.1.0, avatar, cấu trúc |
| Policy/UX | 12/09 | Policy, consent, landing |
| Realtime | 13/09 02:54–04:38 | Chat/ticket/forum/notification/sound |
| Ổn định UI | 13/09 04:43 | Account/Console polish |

[↑ Mục lục](#muc-luc)

<a id="gioi-han"></a>
## 17. Giới hạn và roadmap

| Mức | Hạng mục | Hiện trạng |
|---:|---|---|
| P0 | Password | SHA-1 legacy |
| P0 | TLS provider | VPS/Agency tắt verify peer |
| P1 | <code>/features</code> | Target page chưa tồn tại |
| P1 | Admin withdraw controller | Target file chưa tồn tại |
| P1 | Automated tests | Đã có integration/HTTP/browser theo module; tiếp tục tăng coverage và CI |
| P2 | RBAC | Chỉ customer/admin |
| P2 | Service lifecycle | Chưa có grace/retention chung |

Ưu tiên:

1. Security: password, TLS, session/cookie, prepared query, rate limit.
2. Money/order: transaction, row lock, callback idempotency, reconciliation.
3. Stability: route thiếu, regression tests, CI, UI QA.
4. Operations: config, structured log, cron health, backup và staging.
5. AI Support MVP: knowledge + read-only context + human handoff, sau các gate trên.

Chi tiết ở [ROADMAP.md](ROADMAP.md). Các mục AI nâng cao trong roadmap chưa đồng nghĩa tính năng đã deploy; bridge/chat và các gate tài chính xem tài liệu Meow phía trên.

[↑ Mục lục](#muc-luc)

<a id="dong-gop"></a>
## 18. Quy ước đóng góp và bản quyền

1. Branch ngắn từ <code>main</code>, một branch một phạm vi.
2. Không refactor ngoài yêu cầu, không tự đổi route/API contract.
3. Migration có backup/rollback note; demo data nằm trong seed.
4. Chạy audit + validate + test desktop/mobile/light/dark.
5. Không commit secret, config thật, dump production, upload hoặc credential.

### English summary

Vynx is a PHP/MySQL commerce and customer-console platform for Cloud VPS, Hosting and Cronjob services. It includes a marketing landing page, authentication and 2FA, wallet top-ups, provider-backed ordering, service operations, tickets, synchronized guest support chat, a database-backed forum, unified notifications, legal-consent audit trails and an administrator console. Meow chat bridges and a restricted bot identity are implemented. Financial automation is opt-in, proof-bound and disabled until reviewed and installed; broader AI tools and knowledge sync remain roadmap work.

### License

Repository là dự án private, chưa cấp open-source license. Không mặc định được phép sao chép, phân phối hoặc sử dụng thương mại. Package/font/icon/cursor/image bên thứ ba theo giấy phép riêng.

[↑ Mục lục](#muc-luc)
