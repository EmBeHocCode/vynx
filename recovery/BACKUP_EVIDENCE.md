# Bằng chứng sao lưu source server ngày 18/10/2026

## Phạm vi

Chụp source từ `C:/Sites/VynxCloud`, không deploy, không thay cấu hình hay dữ liệu
production. Archive truyền trực tiếp qua SSH về máy local, không tạo file nén
trên VPS. Đây là bản chụp file tuần tự, không phải snapshot đồng thời cả ổ đĩa;
đã đối chiếu source chính với manifest đọc riêng từ server, không có sai lệch.

## Kiểm tra đã thực hiện

| Kiểm tra | Kết quả | Bằng chứng |
|---|---|---|
| Tar/gzip và đường dẫn archive | PASS, không có link hay đường dẫn vượt root | `archive-validation.json` |
| Số file source trong phạm vi cho phép | 29.723/29.723, không thiếu/thừa | `source-completeness.json` |
| Kích thước từng file | Tất cả khớp, tổng 333.621.019 byte | `server-manifest.json` |
| Hash first-party đọc từ server | 772/772 SHA-256 khớp | `source-completeness.json` |
| Cú pháp PHP trên server 8.2.34 | 231/231 đạt, không thực thi ứng dụng | `runtime-check.json` |
| Tải vendor autoload trên server | PASS, không gọi DB/provider | `runtime-check.json` |
| Schema hiện tại | 52 bảng, không xuất dòng dữ liệu | `schema-report.json` |
| Restore schema local | 52 bảng, 0 dòng; DB tạm đã xóa và kiểm tra lại | `schema-restore-report.json` |
| Rà mẫu bí mật trên source tải về | Không có file cấm; 6 cảnh báo đã phân loại | `secret-scan.json` |

Thử restore schema dùng PHP 8.0.30/MariaDB 10.4.32 local, không phải kiểm thử
toàn ứng dụng trên các phiên bản đó. Server nguồn dùng MariaDB 11.4.9.

## Phân loại cảnh báo rà bí mật

- Một marker private key trong `vendor/firebase/php-jwt/README.md`: file mẫu
  công khai của upstream; đã tải đúng revision ghi trong Composer lock và
  so sánh toàn nội dung, khớp sau chuẩn hóa CRLF/LF. Không phải khóa Vynx.
- Năm marker trong `vendor/phpseclib/phpseclib/phpseclib/Crypt/RSA.php`: chuỗi
  hằng dùng để xuất định dạng khóa, không chứa thân khóa riêng thực tế.
- Rà bổ sung literal nhạy cảm: các chuỗi hex là revision/hash trong Composer
  lock và UID font; URL có user/password là fixture `.example.test` kiểm tra
  URL bị từ chối. Không phát hiện credential thật trong các kết quả đó.

Đây là rà mẫu và kiểm tra các cảnh báo, không phải bằng chứng toán học rằng
source không bao giờ có bí mật. Không đưa giá trị credential vào báo cáo.

## Khác biệt có chủ đích với file server

- `.gitignore`: bỏ ignore vendor cho nhánh recovery; thêm chặn runtime/dump/key.
- Thêm `.gitattributes` để Git không đổi byte CRLF/LF khi clone sang Windows.
- Thêm `KHOI_PHUC_MAY_MOI.md`, thư mục `recovery/` và schema 52 bảng mới nhất.
- Thêm hai file cấu trúc `upload/avatars/.htaccess` và `.gitignore` từ server,
  không chép ảnh upload khách.
- Bỏ config thật, dump có dữ liệu, log/cache/session/runtime state, upload khách,
  file startup có thể nạp credential và code/runtime Meow bên ngoài dự án.
- Không chỉnh business logic, không update vendor, không sửa source local gốc.

## Kiểm tra bản trên GitHub

`FILE_MANIFEST.json` chứa SHA-256 của tất cả file cuối cùng, trừ chính manifest
và thư mục `.git`. Sau push phải clone nhánh về một thư mục mới rồi so sánh
toàn bộ manifest; kết quả thao tác đó được báo ở chat và log local gốc.
Có thể tự chạy lại `verify-files.ps1` trên bản clone chưa tạo runtime/config.

Không bao gồm dữ liệu khách, credential, SSH key hoặc phần sửa local chưa lên
server. Đọc `../KHOI_PHUC_MAY_MOI.md` trước khi khôi phục.
