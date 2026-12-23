# Hướng dẫn đọc bài nộp VynxCloud

**Tên đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

**Tác giả:** Nguyễn Lâm Hùng và Nguyễn Thị Kim Ngân.

**Sinh viên nộp bản này:** [Họ tên] · **MSSV:** [Điền trong bản nộp riêng]

Nhóm phát triển VynxCloud để người học có thể so sánh cấu hình và chi phí thuê VPS hoặc Hosting, đặt dịch vụ theo nhu cầu và theo dõi đơn hàng. Trợ lý hỗ trợ chọn gói và tiếp nhận vấn đề. Người quản trị dùng cPanel để quản lý dịch vụ, xem báo cáo và tiếp nhận các yêu cầu cần xử lý trực tiếp.

## Thứ tự xem

1. **Word/**: mở file báo cáo toàn văn định dạng `.docx`.
2. **Resource/**: xem video trình diễn, sơ đồ và tài liệu tham khảo kèm theo.
3. **Source/vynx/**: mở `Source/vynx/README.md` để xem kiến trúc, hướng dẫn cài đặt và kết quả kiểm thử.
4. **Source/Bot-MeowBibi/**: xem hướng dẫn riêng của trợ lý nếu có kèm mã nguồn bot. Bản kiểm tra website không yêu cầu khóa AI.

## Thử trên máy cá nhân

Từ thư mục bài nộp, mở PowerShell trên máy đã cài PHP 8.2 CLI với `mbstring`, rồi chạy:

```powershell
Set-Location .\Source\vynx
php tests/instructor-demo.php
```

Kết quả mong đợi là **5 dòng PASS**. Bài thử đọc danh mục dự kiến và kiểm tra quyền hiển thị trong một tình huống ticket giả lập. Không cần tài khoản, không đặt hàng, không gọi AI và không gửi tiền. Hướng dẫn xem giao diện và chạy thử với MariaDB nằm ở mục 15 của README website.
