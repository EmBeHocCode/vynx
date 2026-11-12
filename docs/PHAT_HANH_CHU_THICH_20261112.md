# Phát Hành Chú Thích Vynx — 12/11/2026

## Phạm Vi GitHub

Commit source: `853c143fb0467dd507b0e08c4c004a40e07ce34e`, đã push lên `origin/main` của repo `EmBeHocCode/vynx`.

Commit gồm 117 file: 112 PHP backend, hai giao diện đăng nhập/xác minh và ba tài liệu hướng dẫn. Tất cả 114 PHP được so token thực thi với HEAD trước commit; không có thay đổi ngoài comment. Riêng comment JavaScript trong hai template được nhận diện bằng khối `VYNX-FLOW: AUTH_LOGIN` và kiểm cú pháp độc lập. Không thay logic, SQL, route hoặc thông báo chức năng.

Đợt viết lại văn phong đi sâu ở 23 file trọng tâm thuộc cả năm nhóm. Phần chú thích khác có từ các lượt trước cũng được commit. Không suy từ 117 file trong commit thành đã viết lại đầy đủ mọi comment trong toàn bộ source; xem [phạm vi đang thực hiện](KE_HOACH_CHU_THICH_SOURCE.md).

## Phạm Vi Azure

Release: `vynx-annotations-20261112-853c143f`. Webroot: `C:/Sites/VynxCloud`.

Gói triển khai chỉ chứa 114 PHP ứng viên và metadata kiểm tra, không đóng gói tài liệu, cấu hình, `.env`, secret, dữ liệu khách, dump hoặc migration. Bộ chuẩn bị chỉ cho thay file đã có trên production và có mã thực thi tương đương sau khi bỏ chú thích được nhận diện. File khác logic/chưa xác minh tương đương hoặc chưa tồn tại được bỏ qua.

| Bước | Kết quả ghi nhận |
| --- | --- |
| Đối chiếu trước áp dụng | 86 file đủ điều kiện, 28 file bỏ qua, 0 file đã trùng hash |
| Áp dụng | Đã cài 86 file; kiểm hash từng file trong lúc thay |
| Hậu kiểm hash | 86/86 file đúng hash ứng viên, không mismatch |
| Hậu kiểm PHP trên Azure | 86/86 file parse hợp lệ, không nạp bootstrap |
| File thiếu | Cả 8 file vẫn chưa được tạo; không có file ứng dụng ngoài kế hoạch được tạo thêm |
| HTTP ẩn danh trước/sau | `/` 200, `/login` 200, `/model/admin/server-metrics` 401, đúng kết quả mong đợi |

**Trạng thái cuối: đã áp dụng và hậu kiểm đạt trong phạm vi deploy chọn lọc.** Không cần thay đổi giao diện hoặc chức năng để thấy tác dụng của release này; thay đổi nằm trong chú thích source.

Backup và hồ sơ phát hành nằm ngoài webroot tại `C:/Sites/VynxCloud-secrets/vynx-annotations-20261112-853c143f/`: `plan.json`, `completed.json`, `backup/`, gói ứng viên và metadata. Có kiểm hash trước thay và bản sao gốc; thay file theo cơ chế nguyên tử và hoàn tác những file đã đổi nếu khâu áp dụng lỗi.

## File Giữ Nguyên Trên Production

**20 file khác logic hoặc chưa xác minh tương đương** được giữ bản server, không đưa cả source local đè lên:

| Khu vực | File |
| --- | --- |
| Controller | `backend/controllers/admin/meow_ai.php`, `backend/controllers/client/buyhosting.php`, `backend/controllers/forum/action.php`, `backend/controllers/forum/index.php`, `backend/controllers/public/support_chat.php` |
| Tác vụ nền | `backend/jobs/cron/hosting/expired.php`, `backend/jobs/cron/hosting/extend.php`, `backend/jobs/cron/hosting/remove.php`, `backend/jobs/cron/vps/_lifecycle.php` |
| Service Hosting/nền tảng | `backend/services/admin_bank_history.php`, `backend/services/classdb.php`, `backend/services/hosting.php`, `backend/services/hosting_management.php`, `backend/services/legal.php` |
| Service AI/thông báo/lịch sử | `backend/services/meow_ai.php`, `backend/services/notifications.php`, `backend/services/recharge_history.php`, `backend/services/support_ai.php` |
| Service vòng đời VPS | `backend/services/vps_order_workflow.php`, `backend/services/vps_reconciliation.php` |

**8 file chưa có trên server** vẫn không được tạo thêm: `backend/controllers/public/meow_read.php`, `backend/services/hosting_demo.php`, `backend/services/hosting_mode.php`, `backend/services/meow_read_facade.php`, `backend/services/meow_read_gateway.php`, `backend/services/meow_read_http.php`, `backend/services/meow_read_telemetry.php`, `backend/services/meow_staging_chat.php`.

Do đó đây là **deploy chọn lọc chú thích**, không phải đồng bộ toàn bộ chức năng của local. Các chức năng trong những file bỏ qua chưa được nâng cấp bằng release này. Không thay source bot AWS.

## Kiểm Tra Và Giới Hạn

1. Local: 112 PHP backend parse hợp lệ; toàn bộ token thực thi khớp bản chụp trước đợt viết lại. Kiểm thêm toàn bộ 114 PHP thay đổi với commit nền: không có thay đổi ngoài comment.
2. Luồng đăng nhập: sáu file liên quan giữ mã thực thi; sáu khối JavaScript nội tuyến hợp lệ; 158 mốc tính năng và 192 link file/tài liệu được kiểm tra.
3. Diễn tập cô lập bằng Windows PowerShell: cài 111 file đúng hash, giữ một file đã trùng, bỏ một file khác logic và một file thiếu. Giả lập lỗi sau ba lần thay: hoàn tác đúng hash ban đầu; toàn bộ bản sao được đối chiếu lại.
4. Hai lỗi đầu của bộ diễn tập thuộc môi trường local: ACL chỉ dành cho SYSTEM/Admin chưa cho tài khoản chạy thử ghi; tiến trình Windows PowerShell kế thừa đường dẫn module PowerShell 7 nên thiếu `Get-FileHash`. Chỉ sửa harness thử nghiệm: cấp quyền người chạy trên thư mục fixture và để Windows PowerShell tự nạp đường dẫn module. Không nới ACL production.
5. Không migration, restart web/DB, gọi model, gọi API nhà cung cấp, thao tác VPS hoặc tạo giao dịch thật để nghiệm thu chú thích. Kiểm cú pháp/hash và HTTP ẩn danh không thay nghiệm thu nghiệp vụ trên tài khoản thật.
