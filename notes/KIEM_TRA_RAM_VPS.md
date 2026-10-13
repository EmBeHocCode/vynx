# Kiểm tra RAM VPS VynxCloud

## Kết quả ngày 13/10/2026

Báo cáo được lấy trên VPS lúc **17:43, giờ Việt Nam**, bằng script chỉ thu thập thông tin. Hệ điều hành: **Windows Server 2022 Datacenter Azure Edition**. Không chạy SQL, sửa cấu hình, tắt dịch vụ hoặc restart.

| Chỉ số | Kết quả trong 3 mẫu |
| --- | --- |
| RAM hệ điều hành nhìn thấy | 1.022,88 MB, khoảng 1 GB |
| RAM còn khả dụng | 66–73,18 MB |
| RAM đang dùng | 92,85–93,55% |
| Bộ nhớ cam kết toàn hệ thống | Khoảng 2.451–2.455 MB |
| Pagefile đang dùng | 941 MB; mức cao nhất đã ghi nhận 1.859 MB |

Một mẫu có ghi ra pagefile 9.173 trang/giây; hai mẫu còn lại là 0. Chỉ có khoảng 7 giây dữ liệu, **không đủ để khẳng định paging liên tục hoặc kết luận có/không có rò rỉ bộ nhớ**.

## Tiến trình đáng chú ý

| Tiến trình | RAM đang nằm trong bộ nhớ (working set) | Bộ nhớ riêng cam kết |
| --- | --- | --- |
| Windows Defender, MsMpEng | 118,23 MB | 311,96 MB |
| MySQL, mysqld | 11,45 MB | 460,78 MB |
| PHP | 9,08 MB | 11,42 MB |
| Caddy, tổng 2 tiến trình | 31,94 MB | 122,29 MB |
| PowerShell, tổng 3 tiến trình | 93,02 MB | 271,41 MB |

**Không cộng các working set để suy ra RAM hệ thống:** có các trang chia sẻ, bộ nhớ kernel và thành phần khác. Bộ nhớ riêng cam kết cũng không đồng nghĩa toàn bộ đang ở RAM vật lý.

Script chẩn đoán lúc chạy tự dùng khoảng **72,74 MB working set**, đã được gắn `IsThisDiagnostic=true`; không coi đây là tiến trình chạy thường trực sau khi script kết thúc. Số RAM trong dashboard trước khi chẩn đoán cũng đã khoảng 90%, nên không thể giải thích toàn bộ vấn đề chỉ bằng script này.

Kernel có khoảng 147 MB nonpaged pool và 150 MB paged pool. Một ảnh chụp không xác định được driver nào sử dụng hoặc kết luận có leak.

## Nhận định và hướng xử lý

1. Dữ liệu phù hợp với việc máy **1 GB quá ít dư địa cho tổ hợp Windows, agent, bảo vệ hệ thống và database**. Chưa thấy PHP chiếm RAM bất thường trong mẫu này, nhưng chưa loại trừ vấn đề chỉ xuất hiện dưới tải hoặc theo thời gian.
2. Nếu cần giữ gói hiện tại, đọc cấu hình/bộ đệm/kết nối thực tế của MySQL trước khi đề xuất giới hạn. Không suy ra kích thước buffer pool hoặc tự giảm tham số từ một số `PrivateCommittedMB`.
3. Nếu giữ Windows và có ngân sách, cân nhắc thử cấu hình RAM 2–4 GB, nghiêng về 4 GB để có dư địa cho tải tăng. Đây là đề xuất từ số đo, **không phải bảo đảm đủ RAM**, chưa kiểm tra SKU/giá/quota Azure và chưa resize VPS.
4. Không tắt Defender, Azure Agent, database hoặc kill PowerShell/Caddy chưa rõ vai trò. Không xóa pagefile hoặc restart chỉ để làm tỷ lệ hiển thị thấp đi. Chưa thay đổi hệ thống nào sau báo cáo này.

## Nguồn và giới hạn

Report riêng ngoài Git: `C:/Users/PC/.codex/private/vynx-server-metrics/server-ram-report.json`. Không đưa danh sách PID, dữ liệu runtime hoặc cấu hình thật vào endpoint public.

[Microsoft: phân tích bộ nhớ và working set](https://learn.microsoft.com/en-us/troubleshoot/windows-server/performance/troubleshoot-performance-problems-in-windows).

Ảnh admin do người dùng gửi lúc 17:38 xác nhận mục thống kê production đã render CPU, RAM, nhân/luồng, tiến trình và uptime. Agent chưa tự thao tác nút cập nhật hoặc checkbox trong phiên admin thật.
