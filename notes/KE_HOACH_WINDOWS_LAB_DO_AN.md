# Kế hoạch Windows lab và đồ án Vynx

## Quyết định ngày 13/10/2026

**Chỉ chuẩn bị cấu hình, chưa tạo máy tính phí.** Chưa duyệt ngân sách triển khai. Làm trong phiên main, không giao sang ZALO-BotChat đang bận.

Lab tách khỏi VPS chạy website/database. Không cấp người mua tài khoản trên máy production. Luồng mua Demo hiện là mô phỏng; chưa có adapter tạo tài khoản Windows hoặc cấp RDP thật.

## Cấu hình dự kiến

| Mục | Bản mẫu đã chuẩn bị |
| --- | --- |
| Nền tảng | Azure, vùng southeastasia |
| Máy | Standard_B2als_v2, 2 vCPU, RAM 4 GiB, không dùng Spot |
| Hệ điều hành | Windows Server 2022 Datacenter Gen2; chưa kiểm tra image bằng triển khai thật |
| Ổ đĩa | Standard SSD LRS 128 GiB, không thêm data disk |
| Mạng | VNet, NIC, NSG, IPv4 riêng; không khai báo peering với production |
| RDP quản trị | TCP 3389 chỉ từ một IPv4 được duyệt (/32); đổi Wi-Fi/IP sẽ cần cập nhật rule |
| Lịch tắt | Dự kiến 22:00 giờ Việt Nam, chỉ nhắm VM lab; chưa cài trên Azure |
| Rà soát | 24/01/2027; chỉ là tag nhắc xem lại, không tự xóa máy |

Template có rule chặn outbound tới một IP production được cung cấp. Rule này không chứng minh cô lập toàn bộ production: IP khác, private IP và thay đổi DNS cần được kiểm tra trước khi triển khai. Không sao chép source, database hoặc secret production vào lab.

File cấu hình: `scripts/azure/windows-lab.template.json`. Mật khẩu quản trị là tham số secureString bắt buộc, không có mật khẩu mẫu; không lưu credential trong Git hoặc gửi qua chat.

## Xem thử không tính phí

Chạy tại thư mục source:

```powershell
rtk proxy powershell -NoProfile -File scripts/preview-windows-lab.ps1
rtk proxy powershell -NoProfile -File tests/windows-lab-config.ps1
```

Script preview chỉ đọc file local, không gọi Azure, không tạo tài nguyên. Hai IP mặc định là ví dụ, không phải cấu hình triển khai thật. Bộ test offline đạt **18/18** ngày 13/10/2026; chưa có Azure validation/what-if/deployment hoặc kiểm thử RDP thật. Không dùng kết quả này để khẳng định đã cấp được máy.

## Chi phí tham khảo

Giá retail tra ngày 13/10/2026: Windows VM 0,0564 USD/giờ, SSD E10 LRS 9,60 USD/tháng, IPv4 Standard 0,005 USD/giờ. Giả định 730 giờ/tháng:

| Cách chạy | VM + SSD + IP dự kiến |
| --- | --- |
| Bật khoảng 8 giờ/tuần | 15,21 USD/tháng |
| Chạy cả tháng | 54,42 USD/tháng |

Chưa gồm thuế, I/O disk, lưu lượng, RDS hoặc dịch vụ thêm. Đây không phải mức trần hóa đơn và không phải báo giá cam kết; cần tra lại trước khi tạo. Chưa kiểm tra credit/ưu đãi thực tế.

Deallocate từ Azure mới ngừng phí compute; tắt trong Windows không đủ. Disk/IP vẫn có thể tính phí khi deallocated. Lịch tắt dự kiến không bảo đảm tổng thời gian chỉ 8 giờ/tuần; khi triển khai phải kiểm tra VM thực sự chuyển sang deallocated.

Nguồn: [Azure Retail Prices API](https://learn.microsoft.com/en-us/rest/api/cost-management/retail-prices/azure-retail-prices), [trạng thái tính phí VM](https://learn.microsoft.com/en-us/azure/virtual-machines/states-billing).

## Mốc thực hiện

Các ngày dưới đây do chủ dự án cung cấp, chưa kiểm chứng lịch chính thức của khoa.

1. **13/10–13/11/2026:** ổn định checkout mô phỏng, duyệt đơn, email outbox và chatbot; lưu bằng chứng kiểm thử, video và phương án demo offline. Có 32 ngày tới báo cáo giữa kỳ **14/11**. Không để báo cáo phụ thuộc việc lab đã được mua.
2. **15/11–13/12/2026:** hoàn thiện nghiệp vụ và tài liệu dưới hướng dẫn hằng tuần. Chỉ triển khai lab nếu đã duyệt chi phí/giấy phép; thử quyền tài khoản, cấp phát và thu hồi trên lab riêng, không trên production.
3. **14/12/2026–02/01/2027:** hạn chế thay đổi lớn, chuẩn bị tổng kết với GVHD **21/12, 08:40–09:30**; nộp quyển **28/12**. Giai đoạn **29/12–02/01** chuyển quyển cho phản biện; giữ bản source, migration, kết quả test và bản demo ổn định.
4. **03/01–20/01/2027:** diễn tập và backup trước hội đồng **18–20/01**; ngày/giờ bảo vệ cụ thể chưa có. Nếu đã tạo lab, kiểm tra kết nối và quyền trước mỗi buổi, giữ video/offline dự phòng.
5. **21/01–31/01/2027:** sửa và nộp theo hội đồng **21–24/01**; rà soát nhu cầu giữ lab ngày **24/01**, chỉ xóa sau khi được duyệt và giữ đủ bằng chứng. **25–31/01** khoa tổng hợp điểm.

## Điều kiện trước khi cấp remote thật

Người mua đặt tên máy không tự biến tên đó thành username Windows. Cần adapter kiểm tra tên hợp lệ/trùng/tên quản trị, cấp danh tính riêng, giới hạn quyền và thu hồi theo thời hạn; không đổi mật khẩu admin theo input khách. Chưa thực hiện các phần này.

Hai phiên RDP quản trị không phải giấy phép cho khách sử dụng desktop. Trước khi cấp remote cho người dùng phải xác minh RDS CAL/SAL và mô hình sử dụng phù hợp; không bypass licensing. [Tài liệu RDS](https://learn.microsoft.com/en-us/windows-server/remote/remote-desktop-services/rds-client-access-license).

Migration checkout chỉ thêm bảng cần backup và kiểm thử trên database riêng trước triển khai. Không reset/import database production đang có khách và số dư thật.

## Theo dõi tiến độ

Đã tạo một theo dõi trong chat main: **Theo dõi đồ án Vynx và VPS lab**, thứ Hai 09:00 giờ Việt Nam tới 31/01/2027. Chỉ báo khi có mốc trong 7 ngày chưa báo, chậm tiến độ đáng kể, chi phí bất thường có thể kiểm tra hoặc quyết định cần em xác nhận; không gửi trạng thái lặp.

Theo dõi chỉ đọc, không tạo/tắt/xóa VM, deploy hay sửa database. Tác vụ local cần ứng dụng/máy có thể chạy và truy cập tài liệu; không phải giám sát cloud độc lập 24/24.
