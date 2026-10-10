# Môi trường kiểm thử chat hỗ trợ riêng

Chạy từ thư mục gốc Vynx:

```powershell
rtk proxy C:/xampp/php/php.exe tests/support-chat-http.php
rtk proxy C:/xampp/php/php.exe tests/support-chat-http.php --browser --module=C:/duong-dan/playwright --channel=msedge
rtk proxy C:/xampp/php/php.exe tests/support-chat-http.php --browser-only --module=C:/duong-dan/playwright --channel=msedge --out=C:/thu-muc/anh
```

`--browser` chạy cả HTTP và trình duyệt; `--browser-only` chỉ chạy trình duyệt. Node lấy từ PATH hoặc biến môi trường `VYNX_TEST_NODE`. Ảnh mặc định lưu dưới `%USERPROFILE%/.codex/private/support-chat/`, bên ngoài thư mục fixture tạm và được giữ lại sau khi dọn dẹp.

## Bảo vệ dữ liệu thật

Runner chỉ dùng MySQL localhost, user root không mật khẩu. Tạo database mới `vynx_test_http_<16hex>` và thư mục tạm `vynx-http-<16hex>`. Schema/migration được nhập vào database mới này, tuyệt đối không nhập vào database ứng dụng đang chạy. Ba migration chat/auth/visit được chạy hai lần để kiểm tra chạy lại.

Bootstrap, service, controller và widget được sao chép từ source thật; cấu hình database và thư mục session của fixture riêng. Không đọc config hoặc `.env` ứng dụng.

## Route Kiểm Thử

1. `/`: widget PHP thật, CSS landing và JavaScript chat thật.
2. `/login`, `/model/login`, `/logout`: đăng nhập/đăng xuất thật với dữ liệu giả.
3. `/model/support-chat`, `/model/admin/ticket/action`, `/model/ticket/action`: controller thật.
4. `/__health`: trả `support-chat-fixture`, kiểm tra môi trường trước khi gửi tin nhắn thử.
5. `/__control`: chỉ loopback, cần header `X-Vynx-Test-Control: fixture`. GET đọc trạng thái giả; POST `action=admin-close&ticket_id=<id>` đóng đúng landing ticket để hỗ trợ kiểm thử trình duyệt. Bộ HTTP vẫn gọi controller admin thật, không dùng control thay kiểm thử nghiệp vụ.

Router thay URL CDN jQuery trong riêng view thử bằng asset jQuery local đang có. Trình duyệt chặn origin bên ngoài, không tải tài nguyên bên thứ ba và không sửa view thật.

Tài khoản giả từ `support-demo-1` đến `support-demo-9`, mật khẩu thử `Test-only-login-123!`; tài khoản 8 là admin. Không dùng các tài khoản này trên production. Trình duyệt bắt đầu là khách với cookie/visit riêng, không dùng phiên của bộ HTTP.

## Kiểm Tra Đồng Thời Và Dọn Dẹp

`race-worker.php` dùng các tiến trình PHP/kết nối database riêng: một tiến trình giữ khóa dòng của helper phản hồi, tiến trình xóa phải chờ `SELECT ... FOR UPDATE`. Sau khi trả lời commit, lệnh xóa chạy và không để lại ticket, tin nhắn mồ côi hay thông báo trích đoạn. Phản hồi sau khi xóa phải bị từ chối.

Runner chỉ dừng tiến trình do nó tạo và chỉ xóa database có tên ngẫu nhiên đã được kiểm tra. Dọn thư mục đệ quy chỉ khi đường dẫn đã phân giải nằm trực tiếp dưới thư mục tạm hệ thống và đúng mẫu tên fixture. Ảnh ngoài thư mục tạm được giữ lại.
