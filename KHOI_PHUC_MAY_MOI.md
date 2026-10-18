# Khôi phục Vynx trên máy mới

## Bản sao này là gì?

Source đang có trên server ngày **18/10/2026**, lưu riêng ở nhánh
`codex/server-backup-20261018` của repo `EmBeHocCode/vynx`.
Nhánh có lịch sử độc lập để không kéo theo config/dump nhạy cảm từ lịch sử cũ.
Không thay đổi `main`, không chứa các sửa đổi bảo mật local chưa hoàn tất.

Bao gồm backend, frontend, ảnh/frame/font, thư viện `vendor`, Composer lock,
script, migration, seed công khai và cấu trúc database hiện tại.
Không coi bản sao source này là chứng nhận web đã an toàn production.

## 1. Lấy source và kiểm tra đủ file

Cài Git, đăng nhập GitHub bằng tài khoản có quyền repo, rồi chạy PowerShell:

```powershell
git clone --single-branch --branch codex/server-backup-20261018 https://github.com/EmBeHocCode/vynx.git C:\Projects\Vynx
Set-Location C:\Projects\Vynx
powershell -NoProfile -ExecutionPolicy Bypass -File .\recovery\verify-files.ps1
```

Script chỉ đọc file và báo sai lệch, không sửa/xóa dữ liệu. Chạy ngay sau clone,
trước khi tạo config hoặc runtime data. Có thể mất vài phút vì gần 30.000 file.
Không dùng Download ZIP của nhánh `main` để thay cho nhánh sao lưu này.

## 2. Chuẩn bị môi trường

Server nguồn: Windows, **PHP 8.2.34**, **MariaDB 11.4.9**.
Ưu tiên môi trường tương ứng; `vendor` đã được giữ nguyên từ server.
Không chạy `composer update` khi chỉ muốn khôi phục. `composer install` cũng có
thể thay nội dung thư viện đang được lưu; chỉ chạy khi chủ động tái dựng và test.

Các extension nên bật: `mysqli`, `pdo_mysql`, `curl`, `openssl`, `mbstring`,
`fileinfo`, `gd`, `bcmath`, `dom`, `xml`, `SimpleXML`, `zip`, `session`.
Máy chỉ có PHP 8.0 của XAMPP không tương đương môi trường server PHP 8.2.

`/.user.ini` được giữ nguyên để đối chiếu source nhưng có `open_basedir` của
một môi trường Linux cũ. Không áp dụng nguyên file đó vào PHP-FPM/CGI trên máy
mới: phải chỉnh lại đường dẫn theo môi trường thực tế. Lệnh PHP CLI ở dưới
không đọc `.user.ini`; đây không phải lệnh triển khai production.

## 3. Tạo cấu hình riêng và database local mới

```powershell
Copy-Item .\config.example.php .\config.php
```

Sửa `config.php` bằng thông tin database **local riêng**. Đặt database mới,
ví dụ `vynx_restore_local`; không trỏ vào database thật trên server.
DB client của source dùng host `localhost`.
Tạo khóa AES ngẫu nhiên riêng: khóa 32 byte và IV 16 byte theo định dạng ứng dụng
đang dùng. Không dùng nguyên placeholder và không ghi khóa/mật khẩu vào Git.

Trong phpMyAdmin/Adminer **local**, tạo database trống rồi nhập:

```text
database/server-schema-20261018.sql
```

Snapshot này gồm **52 bảng, không có dòng dữ liệu khách**; không tự nhập toàn bộ
migration lên schema đã chụp vì có thể trùng bảng/cột. `database/schema.sql` là
schema cũ hơn và được giữ nguyên, không phải snapshot 52 bảng mới nhất.

Schema rỗng chưa có options, catalog, tài khoản quản trị, đơn hay số dư.
Vì vậy **clone source không tự phục hồi website đã cấu hình đầy đủ**.
Cần khởi tạo dữ liệu local tổng hợp theo nhu cầu, hoặc phục hồi một bản backup
riêng đã được chủ sở hữu cho phép vào môi trường được kiểm soát.
Không chép dump khách hàng vào repo và không reset database thật.

Nếu phục hồi dữ liệu cũ có trường mã hóa, cần giữ đúng khóa AES cũ trong bản
sao lưu riêng được bảo vệ; thay bằng khóa mới sẽ không giải mã được dữ liệu đó.

## 4. Chạy thử local

Sau khi cấu hình và dữ liệu local đã sẵn sàng:

```powershell
C:\Tools\php82\php.exe -S 127.0.0.1:8088 -t . scripts/windows-php-router.php
```

Thay đường dẫn PHP theo nơi cài PHP 8.2. Truy cập `http://127.0.0.1:8088/`.
Nếu cổng bận, đổi sang `8089`. Không mở PHP development server ra Internet.
Không bật cron, webhook thật, mail thật, provider thật hay Meow runtime thật
khi chỉ thử source trên máy mới.

## 5. Những thứ phải sao lưu riêng trước khi cài lại Windows

| Thành phần | Có trên nhánh này? | Xử lý |
|---|---|---|
| Source, assets, vendor | Có | Clone và kiểm tra manifest |
| Cấu trúc database 52 bảng | Có, không có dữ liệu | Nhập vào DB local mới |
| Config thật, API key, AES, OAuth, SMTP | Không | Lưu riêng, mã hóa, hạn chế quyền |
| DB có user/đơn/số dư/cấu hình | Không | Backup riêng có kiểm soát và thử restore |
| Upload khách, chat/memory, runtime state | Không | Chính sách riêng theo quyền và thời hạn lưu |
| SSH config/private key | Không | Lưu riêng `C:\Users\PC\.ssh`, không đưa lên Git |
| Source/runtime/bộ nhớ Meow-AI bên ngoài Vynx | Không | Dự án riêng, không nằm trong bản source này |
| Local audit/chỉnh sửa chưa deploy | Không | Worktree local gốc được giữ nguyên, cần backup riêng |

Không xóa/cài lại ổ đĩa trước khi đã lưu và kiểm tra các bản sao riêng cần giữ.
Không gửi mật khẩu/private key/token qua chat. Trên máy mới phải đăng nhập lại
GitHub và thiết lập quyền SSH bằng các khóa riêng được bảo vệ.

## Kết quả và giới hạn kiểm tra

Xem `recovery/BACKUP_EVIDENCE.md`. Các phép kiểm tra source/schema không chứng
minh OAuth, thanh toán, provision VPS hoặc Meow-AI sẽ tự hoạt động trên máy mới.
Các tích hợp cần đúng cấu hình, quyền và runtime riêng; chưa được gọi thử thật
trong tác vụ sao lưu này.
