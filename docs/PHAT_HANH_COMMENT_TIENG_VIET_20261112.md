# Phát Hành Comment Tiếng Việt — 12/11/2026

## GitHub

Commit source: `54f6e827defe71adf9b4465c6bb3450dbf6d4b94`, đã push lên `origin/main` của `EmBeHocCode/vynx`.

Commit gồm 167 file source có comment được Việt hóa và một tài liệu tiến độ. Có cả ghi chú migration, test và công cụ vận hành, nhưng **commit toàn bộ bản dịch không có nghĩa đưa tất cả những file đó lên production**. Không thay mã thực thi hoặc SQL ngoài comment; giữ thông tin tác giả/bản quyền và chỉ thị công cụ.

## Deploy Azure

Release: `vynx-comments-vi-20261112-54f6e827-r2`. Webroot: `C:/Sites/VynxCloud`.

Gói có 104 file chạy web: PHP, CSS, JavaScript và trang HTML. Không đóng gói test, migration SQL, tài liệu, công cụ CLI, `.htaccess`, cấu hình hoặc secret. Không chạy migration, thay DB, khởi động lại web/database hoặc thay source bot AWS.

| Nội dung | Kết quả |
| --- | --- |
| Ứng viên chạy web | 104 file |
| Đã cài | 77 file: 40 PHP, 15 CSS, 21 JavaScript, 1 HTML |
| Giữ nguyên trên server | 27 file: 22 khác bản nền/chưa xác minh tương đương, 5 chưa có trên production |
| Hậu kiểm hash | 77/77 khớp ứng viên được chọn, không mismatch |
| Hậu kiểm PHP trên Azure | 40/40 parse hợp lệ, không nạp bootstrap |
| Tạo thêm file ứng dụng thiếu | 0; cả 5 file thiếu vẫn chưa được tạo |
| HTTP ẩn danh trước/sau | `/` 200, `/login` 200, `/model/admin/server-metrics` 401 |
| Tài nguyên công khai | 36/36 CSS/JavaScript đã cài trả 200 và có hash khớp ứng viên được duyệt |

**Trạng thái: đã deploy chọn lọc và hậu kiểm đạt.** Các file bỏ qua vẫn giữ bản production, không tự đưa chức năng local khác biệt lên server chỉ để cập nhật comment. Giao diện và chức năng không được thiết kế lại trong release này.

## Cách Giữ Nguyên Logic

Các template, CSS, JavaScript và HTML chỉ được thay khi bản server khớp chính xác hash của bản trước dịch đã kiểm chứng. Gói có cặp trước/sau cho định dạng nguyên bản, LF và CRLF; chọn theo đúng byte của bản server, không chỉ bỏ qua khác biệt xuống dòng rồi ghi đè một bản có định dạng khác. Có 40 file dùng cặp LF và 37 file dùng ứng viên nguyên bản.

Với PHP, có thể chấp nhận khác biệt chỉ ở comment PHP/khoảng trắng sau khi so tokenizer. Chuỗi, SQL và phần HTML/JavaScript/CSS nhúng vẫn được giữ nguyên trong phép so sánh. Không dùng biểu thức thay comment JavaScript tùy ý để kết luận hai chương trình tương đương.

Bản chuẩn bị r1 chỉ đối chiếu, chưa áp dụng source. Bản r2 xử lý thêm các cặp LF/CRLF đã kiểm chứng. Trước production đã thử trên bản sao cô lập bằng Windows PowerShell: 99 file đủ điều kiện, bốn file bị bỏ qua đúng lý do và một file đã trùng; kiểm được cả LF/CRLF và nhánh chỉ khác comment PHP. Thay đổi logic giả lập của PHP, CSS và JavaScript đều bị từ chối. Giả lập lỗi sau ba lần thay đã hoàn tác về đúng hash ban đầu.

## File Không Thay

Các đường dẫn dưới đây tính từ source root; danh sách chính thức cùng lý do từng file nằm trong `plan.json` ngoài webroot.

| Khu vực | File giữ nguyên |
| --- | --- |
| Backend đang có nhưng khác bản nền/chưa xác minh | `backend/controllers/admin/meow_ai.php`, `backend/controllers/client/buyhosting.php`, `backend/jobs/cron/vps/_lifecycle.php`, `backend/services/classdb.php`, `backend/services/hosting.php`, `backend/services/legal.php`, `backend/services/notifications.php` |
| Tài khoản/quản trị | `frontend/pages/account/invoice.php`, `frontend/pages/admin/cronjob/history.php`, `frontend/pages/admin/hosting/history.php`, `frontend/pages/admin/recharge/bank.php`, `frontend/pages/admin/recharge/card.php`, `frontend/pages/admin/recharge/coupons.php`, `frontend/pages/admin/recharge/promotions.php`, `frontend/pages/admin/ticket/index.php`, `frontend/pages/admin/users/index.php` |
| Dịch vụ/hỗ trợ | `frontend/pages/hosting/dashboard.php`, `frontend/pages/hosting/index.php`, `frontend/pages/hosting/order.php`, `frontend/pages/support/index.php`, `frontend/pages/vps/index.php` |
| JavaScript | `frontend/public/assets/js/meow-ai-admin.js` |
| Chưa có trên production | `backend/services/meow_read_facade.php`, `backend/services/meow_read_gateway.php`, `backend/services/meow_read_http.php`, `backend/services/meow_read_telemetry.php`, `backend/services/meow_staging_chat.php` |

## Hồ Sơ Và Giới Hạn

Backup nằm ngoài webroot tại `C:/Sites/VynxCloud-secrets/vynx-comments-vi-20261112-54f6e827-r2/`, gồm `plan.json`, `completed.json`, `backup/` và ứng viên đã kiểm hash. Khi áp dụng có khóa phát hành, kiểm source chưa đổi, sao lưu trước thay, thay nguyên tử và cơ chế hoàn tác file đã thay nếu gặp lỗi.

Kiểm chứng local đã rà 441 file mã nguồn và 23 migration: 321 PHP parse hợp lệ, AST 77 JavaScript/CJS không đổi, sáu PowerShell parse hợp lệ, SQL ngoài comment của 23 migration không đổi và 158 mốc tra cứu đúng dòng. Các kiểm tra này không chạy bộ test có ghi DB, model hoặc API nhà cung cấp. HTTP/hash không thay cho nghiệm thu toàn bộ nghiệp vụ thanh toán, cấp VPS hay chất lượng bot.
