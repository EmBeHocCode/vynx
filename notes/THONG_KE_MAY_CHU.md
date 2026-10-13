# Thống kê máy chủ trên dashboard admin

## Xem ở đâu?

Vào **Admin → Dashboard → Máy chủ web**. Chỉ admin đang đăng nhập, không bị khóa mới xem được.

1. **CPU đang dùng:** tỷ lệ xử lý của toàn hệ điều hành, kèm số nhân CPU nếu đọc được.
2. **RAM đang dùng:** bộ nhớ đã dùng / tổng RAM hệ thống. Không phải giới hạn bộ nhớ của một request PHP.
3. **Luồng CPU:** số bộ xử lý logic hệ điều hành nhìn thấy. **Tiến trình** là số chương trình/tiến trình đang chạy, không phải số luồng CPU.
4. **Thời gian hoạt động:** thời gian từ khi hệ điều hành khởi động, không phải tuổi của website.

Tự cập nhật mỗi 30 giây khi tab đang hiển thị; có thể tắt bằng checkbox hoặc làm mới bằng nút mũi tên xoay. Từ 90% trở lên, thanh CPU/RAM dùng màu cảnh báo. Dấu `—` nghĩa là chưa đọc được, không phải 0%.

## Chuyển sang server khác

- Bộ đọc tự chọn Windows hoặc Linux của máy đang chạy PHP. Không lưu IP, hostname, SSH key hay đường dẫn VPS cũ trong cấu hình tính năng.
- Copy đầy đủ source, bao gồm `scripts/server-metrics-windows.ps1`, cùng quy tắc route hiện có. Không cần tạo bảng database, cài agent, lịch chạy hoặc dịch vụ thống kê riêng.
- Windows dùng PowerShell/CIM có sẵn trong hệ điều hành; PHP cần được phép dùng `proc_open`, tài khoản chạy PHP cần được đọc CIM. Linux dùng `/proc`, không chạy lệnh shell. Không cấp quyền administrator/root riêng cho tính năng.
- Nếu hosting khóa các quyền này hoặc dùng hệ điều hành khác, dashboard vẫn chạy và báo chỉ số chưa khả dụng; không bịa thông số. Không thể đảm bảo mọi shared hosting đều cho phép đọc thống kê.
- Đây là số liệu của **máy chạy website**, không phải VPS bán cho khách. Trong container, `/proc` có thể phản ánh máy host; phiên bản này chưa đo riêng hạn mức cgroup/container.

## Vận hành và bảo mật

- Endpoint GET: `/model/admin/server-metrics`; có phân quyền trên backend và response `no-store`. Không trả IP, hostname, tên tiến trình, câu lệnh, đường dẫn nội bộ hoặc lỗi hệ thống.
- Cache nằm trong thư mục tạm của hệ điều hành, tách theo đường dẫn source, máy, tài khoản runtime và PHP binary. Mẫu dùng chung tối đa 15 giây; khóa collector tránh nhiều admin đồng thời gọi PowerShell. Mỗi lượt Windows có deadline 6 giây.
- Khi collector bận, có thể trả mẫu cũ tối đa 120 giây, có cờ `stale`. Trường hợp không đọc được hoặc API lỗi hiển thị `—`; hết phiên/quyền thì dừng cập nhật.
- Không lưu lịch sử CPU/RAM vào SQL. Không đổi nghiệp vụ thanh toán, tài khoản, chat hoặc forum.

## Kiểm thử

Chạy `php tests/server-metrics.php` và `php tests/checkout-http.php --demo --server-metrics-only`.

Bộ HTTP tạo database và phiên giả riêng, không dùng database đang hoạt động. Thêm `--browser` với biến `VYNX_TEST_NODE` và `VYNX_TEST_PLAYWRIGHT` trỏ tới Node/Playwright đã cài để kiểm tra desktop/tablet/mobile, hai theme và các trạng thái API.

Windows đã kiểm tra với chỉ số hệ điều hành thật trên máy local và PHP CLI của VPS. Linux đã kiểm tra parser và collector bằng dữ liệu `/proc` giả; chưa kiểm tra trên một VPS Linux thật.

## Trạng thái triển khai

Đã commit/push `48f2b8e8` và triển khai 9 file runtime lên VynxCloud qua RDP lúc **17:32 ngày 13/10/2026, giờ Việt Nam**. Checksum source, backup ngoài webroot và hash config đều đạt. Không chạy SQL/migration/import/restore, không sửa dữ liệu khách hoặc cấu hình.

HTTPS trang chủ/login đạt; API thống kê trả JSON 401 với no-store/nosniff cho khách; CSS/JS đang phục vụ khớp checksum commit. Collector thật sau cài trả đủ CPU/RAM/nhân/luồng/tiến trình/uptime dưới tài khoản RDP. **Ảnh admin người dùng gửi lúc 17:38 ngày 13/10 xác nhận giao diện production đã hiển thị chỉ số**; agent chưa tự thao tác nút cập nhật hoặc checkbox trong phiên admin thật.

RAM cao đã được đọc báo cáo riêng, không sửa phần trăm để che cảnh báo: xem [Kết quả kiểm tra RAM VPS](KIEM_TRA_RAM_VPS.md). Máy chỉ có khoảng 1 GB RAM; chưa thay cấu hình database hoặc resize.

Backup source đợt thành công: `C:/Sites/VynxCloud-secrets/metrics-retry-c86f8f30f7204ee7aa2ee1b67e43c584/`. Các lần thử trước đã hoàn tác source và không thay database; không dùng lại gói backup cũ để ghi đè dữ liệu đang hoạt động.
