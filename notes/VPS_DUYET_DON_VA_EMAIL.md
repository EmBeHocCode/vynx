# Duyệt đơn VPS và email sau mua

## Trạng thái

Bản sửa đã commit/push và deploy production trong runtime `ed6b305b` ngày 14/10/2026. Giữ nguyên dữ liệu và công tắc đang có. Worker CLI mỗi phút `VynxVpsOrderWorker` đã cài, thử qua Task Scheduler đạt LastTaskResult=0; hàng chờ rỗng nên không gửi email hoặc duyệt giao dịch thật trong smoke test. Tự duyệt tài chính Meow là tính năng riêng, vẫn OFF.

Lỗi ảnh: `buyvps.php` gọi HTTP về `/libs/mails/notification` sau khi checkout đã hoàn tất. Request mua có thể hết 30 giây và trả lỗi dù tiền/dịch vụ đã lưu. Không thanh toán lại chỉ vì email lỗi; kiểm tra lịch sử trước.

## Cài đặt

Trong **Cloud VPS → Cấu hình**:

1. **Kết nối nhà cung cấp VPS**: tắt dùng catalog Demo; bật dùng URL HTTPS/token riêng đã cấu hình. Công tắc tắt chặn cả request Live từ các dịch vụ cũ, không xóa chúng hoặc đổi nguồn đã lưu.
2. **Chờ duyệt sau khi giữ tiền từ ví**: tắt giữ luồng tự cấp phát cũ; bật giữ tiền một lần và đưa đơn mới vào hàng chờ. Chưa đánh dấu hóa đơn `paid` trước khi cấp phát thật sự thành công.
3. **Meow-AI tự duyệt đơn 24/24**: cho worker xử lý hàng chờ với danh tính bot đã đăng ký, không phụ thuộc check-in/out của chat hỗ trợ. Không dùng LLM để đoán thanh toán từ lời nhắn hoặc ảnh chuyển khoản. Tắt công tắc không xóa đơn chờ.
4. **Duyệt đơn**: admin xác nhận tại bảng trong cùng trang cấu hình. CSRF và quyền kiểm tra ở backend. Khách xem đơn đang giữ tiền trong lịch sử VPS.

Mặc định không bật duyệt tay/tự duyệt; giữ cấu hình vận hành có sẵn. Không chạy worker qua URL public.

## Migration và worker

Áp dụng `backend/migrations/20261013_vps_order_workflow.sql` sau các migration checkout/demo/đối soát. Chỉ thêm bảng, chạy lại được; không đổi số dư hoặc nhập schema vào database production. Backup và thử trên database riêng trước khi áp dụng.

Worker CLI:

```text
php backend/jobs/cron/vps/orders.php
```

Windows: `scripts/install-vps-order-worker.ps1 -PhpPath <đường-dẫn-PHP> -ProjectRoot <thư-mục-web>` đăng ký task riêng `VynxVpsOrderWorker` mỗi phút, chạy khi không có phiên đăng nhập tương tác. Cần quyền đăng ký task SYSTEM; dùng `-WhatIf` để kiểm tra trước. Không kill PHP/MySQL/Caddy hoặc restart web. Script từ chối ghi đè task cùng tên có lệnh khác.

Linux: lập lịch CLI mỗi phút bằng tài khoản dịch vụ được phép đọc cấu hình website và truy cập database, không phải qua HTTP. Chỉ bật công tắc không có nghĩa worker đã được cài hoặc đang hoạt động; cần xác minh lịch và log sau triển khai. Production Windows đã thử lịch thực tế thành công; chưa thử cron Linux.

## Chống trùng và lỗi

- Giữ tiền bằng transaction checkout hiện có. Hàng chờ liên kết duy nhất với operation key; tiền không bị trừ lần hai khi admin/bot duyệt lại.
- Khóa đơn và tài khoản trước khi duyệt; kiểm tra danh tính admin/bot đang hoạt động, hóa đơn, người sở hữu, nguồn provider, payload và số tiền trước khi cấp phát.
- Lưu trạng thái gửi trước khi gọi provider; không tự gửi lại đơn đã dispatch hoặc kết quả chưa rõ. Đơn crash/timeout chuyển đối soát, không tự suy ra thất bại để hoàn tiền hoặc tạo thêm máy.
- Mật khẩu yêu cầu được mã hóa theo helper AES hiện có; xóa payload hàng chờ khi hoàn tất. Không đưa mật khẩu vào receipt/audit/log/email outbox.
- Email outbox chỉ giữ operation key, trạng thái và số lượt gửi; nội dung/credential lấy theo dịch vụ và user tại lúc gửi. Render mẫu email cục bộ, không gọi HTTP về chính web.
- Worker SMTP có timeout; gửi tối đa ba lượt với khoảng cách năm phút. Email lỗi không đổi đơn `paid` hoặc tiền ví. Nếu SMTP đã nhận mail nhưng worker chết trước khi ghi `sent`, có thể gửi lặp; đây không phải cam kết gửi email đúng một lần tuyệt đối.

## Server đang chạy web

**Chưa triển khai cấp SSH/RDP hoặc tạo tài khoản Windows/Linux trên VPS web.** Catalog Demo vẫn không có máy chủ thật; bật/tắt provider không biến Demo thành server thật.

Người mua đặt tên máy không thể tự tạo tài khoản hệ điều hành hoặc đổi địa chỉ kết nối. Cần username thật, password thật, IP/cổng và cơ chế cấp phát riêng. Không đổi mật khẩu tài khoản quản trị theo input của khách. Không cấp quyền đọc source, config, database hoặc quyền quản trị máy.

Để phục vụ đồ án với SSH/RDP thật, cần chọn môi trường lab được cô lập, hạn mức tài nguyên, cách thu hồi tài khoản theo hết hạn và kiểm tra quyền trước khi tích hợp adapter cấp phát. VPS Windows hiện chỉ 1 GB RAM và có dữ liệu người dùng hoạt động; chưa chứng minh đủ cô lập/tài nguyên để dùng làm sản phẩm dùng chung. Đợt này không mở quyền truy cập vào VPS đó và không thay đổi firewall/service.

**Quyết định của người dùng: dùng VPS lab riêng.** Không dùng server chứa source/database làm sản phẩm remote. Chưa tạo hoặc cấu hình VPS lab trong đợt này. Sau khi có lab, cần biết hệ điều hành và cách kết nối quản trị để tích hợp cấp username/password riêng, kiểm tra tên bị trùng/tên quản trị, giới hạn quyền và thu hồi khi hết hạn. Không tự tạo tài nguyên cloud tính phí.

### Kế hoạch Windows lab trên Azure, chưa tạo

Người dùng đã chọn **Windows + Remote Desktop (RDP)** và **Azure hiện có**; chưa có VPS lab. Việc đồng ý nền tảng không được coi là đã duyệt ngân sách hoặc giấy phép RDS.

- Phương án dự kiến: Windows Server 2022 Datacenter Gen2, `Standard_B2als_v2` (2 vCPU, 4 GiB RAM), Standard SSD E10 128 GiB và IPv4 Standard riêng, vùng `southeastasia`. Tài nguyên, mạng và quyền quản trị tách khỏi máy chứa web/database. Image mới nằm trong template, chưa xác minh bằng deployment hoặc tạo tài nguyên.
- Kiểm tra chỉ đọc 13/10/2026: quota vùng đang dùng 2/6 vCPU, Basv2 dùng 2/10; SKU B2als v2 chỉ có hạn chế zone 2, không có hạn chế toàn vùng trong phản hồi. Đây không bảo đảm còn capacity lúc tạo. B2s đời cũ bị chặn toàn vùng cho subscription nên không chọn.
- Giá retail USD đã tra trực tiếp API Azure: VM Windows 0,0564 USD/giờ; SSD E10 LRS 9,60 USD/tháng; IPv4 Standard 0,005 USD/giờ. Với 730 giờ/tháng, nền VM + disk + IP là **54,422 USD/tháng**, chưa thuế, I/O disk, truyền dữ liệu, dịch vụ phụ trợ hoặc giấy phép RDS. Đây không phải hóa đơn cam kết; ưu đãi/credit thực tế chưa kiểm tra.
- Chạy chỉ lúc demo có thể giảm phần compute bằng **deallocate** từ Azure; shutdown bên trong Windows không đủ. Disk/IP còn có thể tính phí khi VM deallocated. Template dự kiến lịch tắt 22:00 giờ Việt Nam, chưa cài hoặc kiểm tra lịch thật.
- Không coi hai phiên RDP quản trị có sẵn là giấy phép cho khách dùng desktop. RDS Session Host cho người dùng cần xem xét RDS CAL/SAL phù hợp trước khi triển khai. Không bypass licensing, chưa mua/cài RDS, không mở RDP cho mọi IP. Chỉ cấp quyền theo danh tính/tài khoản riêng khi đã xác minh thiết kế, giấy phép và ngân sách.

Nguồn: [Basv2](https://learn.microsoft.com/en-us/azure/virtual-machines/sizes/general-purpose/basv2-series), [Azure Retail Prices API](https://learn.microsoft.com/en-us/rest/api/cost-management/retail-prices/azure-retail-prices), [Trạng thái tính phí](https://learn.microsoft.com/en-us/azure/virtual-machines/states-billing), [Giấy phép RDS](https://learn.microsoft.com/en-us/windows-server/remote/remote-desktop-services/rds-client-access-license).

**Quyết định mới nhất: chưa tạo máy tính phí, chỉ chuẩn bị cấu hình.** Đã có template `scripts/azure/windows-lab.template.json`, preview offline `scripts/preview-windows-lab.ps1` và 18/18 kiểm tra offline. Chưa Azure validation/deployment, chưa RDP thật, chưa adapter cấp tài khoản khách. Dự toán 8 giờ/tuần khoảng 15,21 USD/tháng không phải trần hóa đơn. Kế hoạch các mốc đồ án và theo dõi hằng tuần: [Kế hoạch Windows lab](KE_HOACH_WINDOWS_LAB_DO_AN.md).

## Kiểm thử

`tests/vps-order-workflow.php` dùng database ngẫu nhiên riêng và email giả; không đọc config thật hoặc gọi nhà cung cấp. Bộ checkout HTTP/demo hiện có dùng phiên/user giả riêng để xác minh hồi quy. Test scheduler chỉ kiểm tra cú pháp/guard; cần kiểm tra lịch thực tế sau deploy. Không gửi email thật hay tạo đơn trên tài khoản khách để thử.

Kết quả local ngày 13/10/2026:

- Unit luồng đơn/email: **22/22 đạt**, gồm bot bị khóa, sai số tiền hóa đơn, khóa qua hai kết nối database, không gửi lại đơn đã dispatch và xóa payload sau đối soát hoàn tiền.
- HTTP luồng mới + Playwright: **16/16 đạt**; giao diện sáng/tối ở 1440, 390 và 320px, bật/tắt công tắc, checkbox duyệt đơn, không lồng form hoặc tràn ngang cả trang. Bảng rộng cuộn riêng trên điện thoại.
- HTTP demo hồi quy: **41/41 đạt**, gồm mua/gia hạn/nâng cấp, phân quyền, đối soát và hoàn tiền; `tests/vps-checkout.php` cũng đạt các kiểm tra ví đồng thời.
- PHP lint các file liên quan, cú pháp worker PowerShell và `git diff --check` đạt. Database ngẫu nhiên của từng lần test được dọn; không xóa database ứng dụng.

Chưa kiểm thử nhà cung cấp thật, SMTP thật, lịch task trên production hoặc SSH/RDP lab. Không coi kết quả giả lập là đã cấp được server thật.
