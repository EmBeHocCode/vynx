# README cấu trúc source Vynx

Tài liệu này mô tả cấu trúc source hiện tại của dự án `Vynx` đang chạy local qua `vynx.local`.

Mục tiêu của tài liệu:

- Giúp nắm nhanh source đang chia thư mục như thế nào.
- Biết file nào chịu trách nhiệm cho frontend, backend, database, route và assets.
- Hỗ trợ trình bày đồ án hoặc chuẩn bị deploy lên VPS/hosting sau này.

## 1. Tổng quan hệ thống

Vynx là website thương mại điện tử cung cấp dịch vụ cloud như Cloud VPS, Web Hosting, Cronjob, nạp tiền, ticket hỗ trợ, diễn đàn cộng đồng và trang quản trị.

Stack chính:

- PHP thuần.
- MySQL/MariaDB.
- Apache `.htaccess` rewrite route.
- Composer packages.
- HTML/CSS/JavaScript thuần, Bootstrap, icon libraries.
- XAMPP local server.

Luồng chạy hiện tại:

```text
Người dùng
  -> http://vynx.local
  -> Apache đọc .htaccess
  -> route tới frontend/pages hoặc backend/controllers
  -> backend/bootstrap/init.php khởi tạo cấu hình, session, database, service
  -> PHP xử lý dữ liệu MySQL/API ngoài
  -> render giao diện HTML/CSS/JS cho trình duyệt
```

## 2. Cấu trúc root

```text
vynx_v1.1.0/
  .htaccess
  .user.ini
  index.php
  config.php
  version.php
  composer.json
  composer.lock
  dichvulight.com.sql
  API_Documentation.md
  PROJECT_STRUCTURE.md
  README_SOURCE_STRUCTURE.md
  backend/
  frontend/
  libs/
  models/
  views/
  cpanel/
  upload/
  vendor/
  error-403.html
  error-404.html
```

Ý nghĩa chính:

- `.htaccess`: khai báo route public, chặn truy cập file/thư mục nhạy cảm, map `/assets/*` vào `frontend/public/assets/*`.
- `index.php`: entry point landing page hiện tại.
- `config.php`: cấu hình database và hằng số hệ thống.
- `version.php`: metadata phiên bản.
- `composer.json`: danh sách thư viện PHP dùng qua Composer.
- `dichvulight.com.sql`: file database dump/import mẫu.
- `API_Documentation.md`: tài liệu API đại lý. Lưu ý không đưa token thật lên public repo.
- `backend/`: xử lý backend, controller, service, cron, mail.
- `frontend/`: giao diện, layout, page, public assets.
- `vendor/`: thư viện Composer, không sửa trực tiếp.
- `upload/`: file upload/runtime.
- `libs/`, `models/`, `views/`, `cpanel/`: phần tương thích/legacy còn tồn tại từ source cũ.

## 3. Routing bằng `.htaccess`

Route public không trỏ thẳng file `.php` trên URL, mà được rewrite.

Ví dụ:

```text
/home                         -> frontend/pages/home/index.php
/login                        -> frontend/pages/auth/login.php
/register                     -> frontend/pages/auth/register.php
/customer/profile             -> frontend/pages/account/index.php
/vps                          -> frontend/pages/vps/index.php
/customer/history/vps         -> frontend/pages/vps/history.php
/forum                        -> backend/controllers/forum/index.php
/model/login                  -> backend/controllers/client/login.php
/model/order/vps              -> backend/controllers/client/buyvps.php
/cpanel/home                  -> frontend/pages/admin/index.php
```

Các rule bảo vệ quan trọng:

- Chặn request trực tiếp vào `backend/`.
- Chặn request trực tiếp vào `frontend/`, trừ `frontend/public/assets`.
- Chặn truy cập file `.php` trực tiếp trên URL.
- Chặn một số file key/composer nhạy cảm.

## 4. Backend

```text
backend/
  bootstrap/
    init.php
  controllers/
    admin/
    callbacks/
    client/
    forum/
  jobs/
    cron/
  mail/
  migrations/
  seeds/
  services/
```

### 4.1. `backend/bootstrap/`

```text
backend/bootstrap/init.php
```

Vai trò:

- Load `config.php`.
- Load service database, session, function helper.
- Load service hosting, VPS API, agency API.
- Khởi tạo `$db`.
- Xác định `DOMAIN` theo host hiện tại.
- Đặt timezone và các cấu hình runtime.

Đây là file nền thường được include ở đầu các page/controller.

### 4.2. `backend/services/`

```text
backend/services/
  agency_api.php
  classdb.php
  db.php
  forum.php
  functions.php
  hosting.php
  session.php
  vps_api.php
```

Vai trò:

- `db.php`: class database chính dùng MySQLi.
- `classdb.php`: service database/utility cũ còn được dùng.
- `session.php`: xử lý session, trạng thái đăng nhập.
- `functions.php`: helper chung như format, redirect, log, bảo mật, tiện ích.
- `hosting.php`: xử lý kết nối/dịch vụ hosting.
- `vps_api.php`: gọi API Cloud VPS, lấy sản phẩm, OS, tạo đơn, action VPS.
- `agency_api.php`: service gọi API đại lý.
- `forum.php`: helper/service liên quan diễn đàn.

### 4.3. `backend/controllers/client/`

Các controller xử lý thao tác phía người dùng:

```text
login.php
register.php
forgotpasword.php
google.php
updateinfo.php
updateavatar.php
updatepassword.php
authenticator.php
ticket.php
buyvps.php
actionvps.php
renewvps.php
upgradevps.php
buyhosting.php
actionhosting.php
buycronjob.php
actioncronjob.php
renewcronjob.php
card.php
TotalCash.php
affiliate_withdraw.php
features.php
update.php
```

Nhóm chức năng chính:

- Auth: đăng nhập, đăng ký, quên mật khẩu, Google login.
- Account: cập nhật thông tin, avatar, mật khẩu, 2FA.
- Payment/balance: nạp thẻ, tính tổng tiền, lịch sử giao dịch.
- Service order: mua VPS, hosting, cronjob.
- Service action: reboot/shutdown/renew/upgrade/action dịch vụ.
- Ticket/support: gửi và xử lý yêu cầu hỗ trợ.

### 4.4. `backend/controllers/admin/`

Các controller xử lý thao tác admin:

```text
delete.php
update.php
withdraw.php
ticket.php
hosting.php
addhost.php
addhandmadehost.php
actionvps.php
del_cronjob.php
```

Nhóm chức năng chính:

- Cập nhật/xóa dữ liệu quản trị.
- Quản lý ticket.
- Quản lý hosting.
- Quản lý VPS/action VPS.
- Quản lý cronjob.
- Xử lý yêu cầu rút tiền/affiliate nếu có.

### 4.5. `backend/controllers/forum/`

```text
index.php
detail.php
action.php
```

Vai trò:

- Hiển thị danh sách bài viết diễn đàn.
- Hiển thị chi tiết bài viết.
- Xử lý action diễn đàn như đăng bài, bình luận, tương tác.

### 4.6. `backend/controllers/callbacks/`

```text
card.php
```

Vai trò:

- Nhận callback từ cổng nạp thẻ/thanh toán nếu hệ thống đang bật.

### 4.7. `backend/jobs/cron/`

```text
backend/jobs/cron/
  bank.php
  hosting/
    expired.php
    extend.php
    remove.php
  vps/
    expired.php
    remove.php
```

Vai trò:

- `bank.php`: cron kiểm tra giao dịch ngân hàng/nạp tiền.
- `hosting/expired.php`: đánh dấu hosting hết hạn.
- `hosting/extend.php`: xử lý gia hạn hosting.
- `hosting/remove.php`: xóa hosting quá hạn theo rule hệ thống.
- `vps/expired.php`: đánh dấu/tạm ngưng VPS hết hạn.
- `vps/remove.php`: xóa VPS quá hạn theo rule hệ thống.

Khi deploy thật, các file này cần được gắn vào cronjob server.

## 5. Frontend

```text
frontend/
  layouts/
    account/
    admin/
    app/
    landing/
  pages/
    account/
    admin/
    auth/
    billing/
    cronjob/
    forum/
    home/
    hosting/
    landing/
    support/
    vps/
  public/
    assets/
```

## 6. Layout

```text
frontend/layouts/
  app/
  account/
  admin/
  landing/
```

Ý nghĩa:

- `app/`: layout chung cho khu vực console người dùng, gồm header/sidebar/footer.
- `account/`: menu hoặc layout phụ cho khu vực tài khoản.
- `admin/`: layout khu vực quản trị.
- `landing/`: header/footer riêng cho landing page public.

Các file quan trọng:

- `frontend/layouts/app/header.php`: head, CSS/JS/icon, sidebar/header console.
- `frontend/layouts/app/footer.php`: footer console và script cuối trang.
- `frontend/layouts/landing/header.php`: head và navigation landing page.
- `frontend/layouts/landing/footer.php`: footer landing page, liên hệ, social.

## 7. Pages người dùng

```text
frontend/pages/home/
frontend/pages/auth/
frontend/pages/account/
frontend/pages/billing/
frontend/pages/support/
frontend/pages/hosting/
frontend/pages/vps/
frontend/pages/cronjob/
frontend/pages/forum/
frontend/pages/landing/
```

Vai trò từng nhóm:

- `home/`: trang console/trang sản phẩm trong app, có tab dịch vụ.
- `auth/`: đăng nhập, đăng ký, quên mật khẩu, reset mật khẩu, verify, logout.
- `account/`: hồ sơ, bảo mật, số dư, hóa đơn, log, affiliate.
- `billing/`: nạp tiền, nạp thẻ.
- `support/`: ticket hỗ trợ người dùng.
- `hosting/`: danh sách gói, đặt mua, lịch sử, dashboard hosting.
- `vps/`: đặt mua VPS, lịch sử VPS, dashboard VPS.
- `cronjob/`: đặt mua cronjob, lịch sử, dashboard cronjob.
- `forum/`: giao diện diễn đàn, bài viết, bình luận.
- `landing/`: trang landing public ở `/`.

## 8. Pages admin

```text
frontend/pages/admin/
  affiliate/
  cronjob/
  history/
  hosting/
  package/
  recharge/
  system/
  ticket/
  users/
  vps/
```

Vai trò:

- `index.php`: dashboard admin.
- `users/`: quản lý người dùng.
- `recharge/`: quản lý nạp tiền, ngân hàng, thẻ cào, coupon.
- `hosting/`: quản lý hosting, package, server, lịch sử.
- `vps/`: quản lý gói VPS, addon, lịch sử VPS, cấu hình API.
- `cronjob/`: quản lý cronjob.
- `ticket/`: quản lý ticket hỗ trợ.
- `history/`: log và giao dịch.
- `system/`: cấu hình hệ thống, theme/settings.
- `affiliate/`: cấu hình và lịch sử affiliate.

## 9. Public assets

```text
frontend/public/assets/
  css/
  js/
  fonts/
  images/
  back-end/
```

Do `.htaccess` có rule:

```text
/assets/* -> frontend/public/assets/*
```

nên khi viết HTML public cần dùng:

```html
<link rel="stylesheet" href="/assets/css/style.css">
<script src="/assets/js/script.js"></script>
<img src="/assets/images/logo.png">
```

Không nên hardcode:

```text
/frontend/public/assets/...
```

### 9.1. CSS chính

```text
frontend/public/assets/css/
  style.css
  style-preset.css
  custom.css
  custom-cursor.css
  landing.css
  forum.css
  admin-console.css
  vps-order-utilities.css
  vps-tailwind-input.css
  vynx-shadcn.css
```

Ý nghĩa:

- `style.css`: CSS template/app chính.
- `custom.css`: CSS tùy chỉnh chung.
- `landing.css`: giao diện landing page.
- `forum.css`: giao diện diễn đàn.
- `custom-cursor.css`: cursor skin.
- `admin-console.css`: style khu vực admin/console nếu được gọi.
- `vps-order-utilities.css`, `vps-tailwind-input.css`: style riêng form/order VPS.

### 9.2. JavaScript chính

```text
frontend/public/assets/js/
  script.js
  theme.js
  landing.js
  forum.js
  custom-cursor.js
  multi-lang.js
  jquery.min.js
```

Ý nghĩa:

- `script.js`: JS app/template chính.
- `theme.js`: xử lý theme nếu được layout gọi.
- `landing.js`: menu, theme, cursor, popup trên landing page.
- `forum.js`: tương tác diễn đàn.
- `custom-cursor.js`: custom cursor cho app.
- `multi-lang.js`: xử lý đa ngôn ngữ nếu bật.

### 9.3. Images/fonts

```text
frontend/public/assets/images/
frontend/public/assets/fonts/
```

Chứa logo, favicon, ảnh OS, ảnh thanh toán, ảnh cursor, QR/contact, icon local và font local.

## 10. Database

File dump hiện có:

```text
dichvulight.com.sql
```

Kết nối database nằm trong:

```text
config.php
backend/services/db.php
```

Một số nhóm bảng thường gặp theo chức năng:

- `users`: tài khoản người dùng.
- Bảng cấu hình site/settings.
- Bảng lịch sử nạp tiền/giao dịch.
- Bảng ticket hỗ trợ.
- Bảng VPS/hosting/cronjob đã mua.
- Bảng forum/post/comment nếu module diễn đàn dùng database.

Khi deploy:

1. Tạo database trên VPS/hosting.
2. Import file `.sql`.
3. Sửa thông tin database trong `config.php`.
4. Không commit password database thật lên GitHub public.

## 11. Composer packages

`composer.json` hiện có các dependency chính:

```text
phpmailer/phpmailer
google/apiclient
pragmarx/google2fa-qrcode
bacon/bacon-qr-code
pusher/pusher-php-server
```

Ý nghĩa:

- PHPMailer: gửi email.
- Google API Client: đăng nhập Google hoặc tích hợp Google.
- Google2FA + Bacon QR Code: xác thực 2 lớp/QR.
- Pusher PHP Server: realtime/event nếu module dùng.

Khi clone source mới cần chạy:

```bash
composer install
```

## 12. Các module nghiệp vụ chính

### 12.1. Landing page

```text
index.php
frontend/pages/landing/index.php
frontend/layouts/landing/header.php
frontend/layouts/landing/footer.php
frontend/public/assets/css/landing.css
frontend/public/assets/js/landing.js
```

Vai trò:

- Trang giới thiệu public.
- Có header, hero, sản phẩm nổi bật, CTA, FAQ, footer liên hệ.
- Nút sản phẩm dẫn người dùng vào khu console/trang sản phẩm.

### 12.2. Auth

```text
frontend/pages/auth/
backend/controllers/client/login.php
backend/controllers/client/register.php
backend/controllers/client/forgotpasword.php
backend/controllers/client/google.php
```

Vai trò:

- Đăng nhập.
- Đăng ký.
- Quên/reset mật khẩu.
- Google login nếu cấu hình API.

### 12.3. User account

```text
frontend/pages/account/
frontend/layouts/account/
backend/controllers/client/updateinfo.php
backend/controllers/client/updateavatar.php
backend/controllers/client/updatepassword.php
backend/controllers/client/authenticator.php
```

Vai trò:

- Hồ sơ tài khoản.
- Avatar.
- Bảo mật.
- Đổi mật khẩu.
- 2FA.
- Lịch sử giao dịch/log.

### 12.4. Cloud VPS

```text
frontend/pages/vps/
backend/controllers/client/buyvps.php
backend/controllers/client/actionvps.php
backend/controllers/client/renewvps.php
backend/controllers/client/upgradevps.php
backend/controllers/admin/actionvps.php
backend/services/vps_api.php
backend/jobs/cron/vps/
```

Vai trò:

- Hiển thị gói VPS.
- Đặt mua VPS.
- Quản lý VPS đã mua.
- Gia hạn/nâng cấp/action VPS.
- Admin thao tác VPS.
- Cron xử lý VPS hết hạn/xóa quá hạn.

### 12.5. Hosting

```text
frontend/pages/hosting/
backend/controllers/client/buyhosting.php
backend/controllers/client/actionhosting.php
backend/controllers/admin/hosting.php
backend/services/hosting.php
backend/jobs/cron/hosting/
```

Vai trò:

- Hiển thị/mua hosting.
- Quản lý hosting đã mua.
- Admin quản lý hosting/server/package.
- Cron xử lý hết hạn/gia hạn/xóa.

### 12.6. Cronjob

```text
frontend/pages/cronjob/
backend/controllers/client/buycronjob.php
backend/controllers/client/actioncronjob.php
backend/controllers/client/renewcronjob.php
backend/controllers/admin/del_cronjob.php
```

Vai trò:

- Bán dịch vụ cronjob.
- Tạo, quản lý, gia hạn, xóa cronjob.

### 12.7. Billing/payment

```text
frontend/pages/billing/
backend/controllers/client/card.php
backend/controllers/client/TotalCash.php
backend/controllers/callbacks/card.php
backend/jobs/cron/bank.php
```

Vai trò:

- Nạp số dư.
- Nạp thẻ.
- Callback thẻ.
- Cron kiểm tra giao dịch ngân hàng.

### 12.8. Ticket/support

```text
frontend/pages/support/
backend/controllers/client/ticket.php
frontend/pages/admin/ticket/
backend/controllers/admin/ticket.php
```

Vai trò:

- Người dùng gửi ticket.
- Admin xem/trả lời/xử lý ticket.

### 12.9. Forum

```text
frontend/pages/forum/
backend/controllers/forum/
backend/services/forum.php
frontend/public/assets/css/forum.css
frontend/public/assets/js/forum.js
```

Vai trò:

- Diễn đàn/bảng thảo luận.
- Bài viết.
- Bình luận/tương tác nếu backend đã kết nối bảng dữ liệu tương ứng.

### 12.10. Admin dashboard

```text
frontend/pages/admin/
frontend/layouts/admin/
backend/controllers/admin/
```

Vai trò:

- Dashboard tổng quan.
- Quản lý user.
- Quản lý nạp tiền.
- Quản lý VPS/hosting/cronjob.
- Quản lý ticket.
- Cấu hình hệ thống.

## 13. Luồng request mẫu

### 13.1. Người dùng mở landing

```text
GET /
  -> index.php
  -> frontend/pages/landing/index.php
  -> frontend/layouts/landing/header.php
  -> render landing content
  -> frontend/layouts/landing/footer.php
```

### 13.2. Người dùng mở console sản phẩm

```text
GET /home?tab=vps
  -> .htaccess rewrite /home
  -> frontend/pages/home/index.php
  -> backend/bootstrap/init.php
  -> load database/API service
  -> render danh sách dịch vụ
```

### 13.3. Người dùng đăng nhập

```text
GET /login
  -> frontend/pages/auth/login.php

POST /model/login
  -> backend/controllers/client/login.php
  -> kiểm tra database
  -> tạo session
  -> trả response/redirect
```

### 13.4. Người dùng mua VPS

```text
GET /vps?package={id}
  -> frontend/pages/vps/index.php
  -> lấy package/OS qua vps_api.php
  -> render form đặt VPS

POST /model/order/vps
  -> backend/controllers/client/buyvps.php
  -> kiểm tra user/số dư/gói/OS
  -> gọi API đại lý nếu đủ điều kiện
  -> lưu đơn vào database
  -> trả kết quả
```

### 13.5. Admin mở quản trị

```text
GET /cpanel/home
  -> frontend/pages/admin/index.php
  -> kiểm tra quyền admin
  -> render dashboard
```

## 14. Trạng thái local hiện tại

Đã kiểm tra nhanh:

```text
http://vynx.local/      -> 200
http://vynx.local/home  -> 200
https://vynx.local/     -> chưa có SSL local
```

Hiện tại phù hợp để phát triển/demo local.

Chưa phải production public vì còn thiếu:

- Domain thật.
- DNS thật.
- VPS/hosting public.
- SSL/HTTPS thật.
- Cấu hình production bảo mật.
- Cronjob server thật.
- Backup database định kỳ.

## 15. Ghi chú deploy sau này

Khi web hoàn thiện và muốn đưa lên VPS:

1. Chuẩn bị VPS chạy Linux.
2. Cài Nginx hoặc Apache.
3. Cài PHP đúng phiên bản và extension cần thiết.
4. Cài MySQL/MariaDB.
5. Clone/pull source lên VPS.
6. Chạy `composer install`.
7. Import database từ file `.sql`.
8. Sửa `config.php` theo database production.
9. Trỏ domain về IP VPS bằng DNS A record.
10. Cài SSL bằng Let's Encrypt/Certbot.
11. Gắn cronjob cho các file trong `backend/jobs/cron/`.
12. Kiểm tra quyền thư mục upload/cache/log.

## 16. Lưu ý bảo mật

- Không đưa password database thật lên GitHub.
- Không đưa API token thật vào tài liệu public.
- Không public `config.php` chứa secret.
- Không cho truy cập trực tiếp `backend/`, `vendor/`, file `.sql`, file key.
- Khi deploy nên tắt hiển thị lỗi PHP trực tiếp ra màn hình.
- Nên dùng HTTPS cho login, thanh toán, admin.
- Nên backup database trước khi sửa cấu trúc bảng.

## 17. File nên đọc khi muốn sửa theo module

```text
Sửa landing:
  frontend/pages/landing/index.php
  frontend/layouts/landing/header.php
  frontend/layouts/landing/footer.php
  frontend/public/assets/css/landing.css
  frontend/public/assets/js/landing.js

Sửa console/user:
  frontend/layouts/app/header.php
  frontend/layouts/app/footer.php
  frontend/pages/home/index.php
  frontend/pages/account/
  frontend/public/assets/css/custom.css
  frontend/public/assets/js/script.js

Sửa VPS:
  frontend/pages/vps/
  backend/controllers/client/buyvps.php
  backend/controllers/client/actionvps.php
  backend/services/vps_api.php

Sửa hosting:
  frontend/pages/hosting/
  backend/controllers/client/buyhosting.php
  backend/services/hosting.php

Sửa forum:
  frontend/pages/forum/
  backend/controllers/forum/
  backend/services/forum.php
  frontend/public/assets/css/forum.css
  frontend/public/assets/js/forum.js

Sửa admin:
  frontend/pages/admin/
  frontend/layouts/admin/
  backend/controllers/admin/
```

## 18. Tóm tắt dễ trình bày

Vynx hiện được chia theo 3 lớp chính:

```text
Frontend:
  frontend/pages
  frontend/layouts
  frontend/public/assets

Backend:
  backend/bootstrap
  backend/controllers
  backend/services
  backend/jobs

Database/config:
  config.php
  dichvulight.com.sql
```

Apache `.htaccess` là nơi nối URL public với file PHP xử lý. `backend/bootstrap/init.php` là nơi khởi tạo cấu hình, database, session và service dùng chung. Các page trong `frontend/pages` render giao diện, còn các controller trong `backend/controllers` xử lý request form/API.
