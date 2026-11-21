# Bản demo trình bày giữa kỳ

Đối chiếu ngày **21/11/2026**. Đây là bản demo độc lập, không phải số liệu kinh doanh thật của VynxCloud.

## 1. Truy cập qua Tailscale

1. Bật Tailscale trên máy trình bày, dùng tailnet có quyền kết nối máy Azure.
2. Mở `http://<IP-Tailscale-Azure>:8097/login`. Không cần DNS hoặc `demo.vynxcloud.me`.
3. Dùng tài khoản quản trị hoặc khách mẫu trong file bàn giao riêng. Không đưa mật khẩu vào Git, slide hoặc báo cáo.
4. Sau khi đăng nhập quản trị, mở `/cpanel/home`; phần **Hoạt động mô phỏng** nằm đầu trang.
5. Trước buổi trình bày, bấm **Làm mới mốc trình bày** để các ví dụ sắp hết hạn/hết hạn phù hợp ngày hiện tại.

Địa chỉ và tài khoản được bàn giao trong file riêng trên máy người dùng, không lưu trong tài liệu công khai. Máy ngoài tailnet không truy cập được. HTTP ở đây đi trong kết nối mã hóa Tailscale, không phải một website HTTP công khai.

## 2. Tách biệt với webshop chính

| Thành phần | Webshop chính | Bản demo |
| --- | --- | --- |
| Web root Azure | `C:/Sites/VynxCloud` | `C:/Sites/VynxDemo` |
| Database | Giữ nguyên database hiện có | `vynx_demo_midterm_20261120`, tài khoản DB riêng |
| Truy cập | Tên miền Vynx hiện hành | Chỉ IP Tailscale, cổng 8097 |
| Cờ trình bày | Không bật | `VYNX_PRESENTATION_MODE=true` trong config riêng |
| Session | Giữ cấu hình hiện hành | `VYNX_DEMO_SESSION`; remember cookie riêng |
| Dữ liệu khách/đơn | Không thêm dữ liệu giả | Chỉ dữ liệu tổng hợp dành cho đồ án |
| SMTP, thanh toán, nhà cung cấp | Giữ cấu hình hiện hành | Chặn SMTP, webhook và transport nhà cung cấp |
| Meow-AI | Không thay đổi kết nối hiện hành | Không nối bridge/model thật; không dùng để nghiệm thu AI |

Task Windows riêng `VynxDemoPHP` có trigger khi khởi động và chỉ bind IP Tailscale, không bind `0.0.0.0`. Firewall cho cổng 8097 giới hạn địa chỉ Tailscale; không thay Caddy, DNS, task hoặc dịch vụ của web chính. Đã kiểm tra task đang chạy; chưa thực hiện reboot máy Azure để thử trigger khởi động lại.

Config, phiên đăng nhập và thông tin bàn giao nằm ngoài web root. Quyền thư mục riêng chỉ gồm tài khoản vận hành Azure, Administrators và SYSTEM. Không copy SMTP/API key hoặc dữ liệu khách thật vào demo; chỉ đồng bộ ảnh logo/favicon công khai.

## 3. Bộ dữ liệu và giới hạn

| Dữ liệu | Số lượng kiểm tra tại thời điểm phát hành |
| --- | --- |
| Khách giả lập | 25 |
| Quản trị demo | 1 |
| Đơn/hóa đơn mô phỏng | 60: 42 paid, 12 unpaid, 6 cancelled |
| Dịch vụ từ đơn paid | 28 VPS và 14 Hosting, tất cả `provider=demo` |
| Ticket | 8, gồm open/answered/closed; 3 đang mở lúc seed |
| Catalog | 8 VPS nội bộ và 6 Hosting |

Khách dùng email `example.invalid`, IP thuộc dải tài liệu `192.0.2.0/24`, không phải hạ tầng thuê thật. Không có VPS/WHM/cPanel thật được cấp phát.

Dashboard **Hoạt động mô phỏng** đọc `tbl_invoices`, thể hiện tổng số đơn, giá trị của đơn paid, bộ lọc tháng, biểu đồ ngày, các tháng gần đây và 10 đơn mới nhất. Tình trạng VPS/Hosting đọc các dịch vụ `provider=demo`. Không gọi đây là lợi nhuận hoặc doanh thu đã xác minh. Từ bản cập nhật 21/11, dashboard demo không còn lắp thêm các khối chỉ đọc giao dịch live khiến phần bên dưới toàn số 0. Báo cáo của webshop chính vẫn giữ nguyên quy tắc loại dữ liệu demo.

Doanh số toàn thời gian tại lúc kiểm tra là **15.606.000 đ**; tháng 11 có 10 đơn, 4 paid, 4 unpaid, 2 cancelled, doanh số mô phỏng **2.874.000 đ**. Đây là số liệu truy vấn lúc kiểm tra, không phải hằng số trong giao diện. Phạm vi doanh số là hóa đơn `tbl_invoices`; biên nhận mua Hosting trong ví mô phỏng riêng (`hosting_demo_orders`) chưa được hợp nhất vào doanh số này. Không trình bày đây là báo cáo đầy đủ mọi loại giao dịch.

Script seed có manifest chống tạo trùng. Nút làm mới chỉ cập nhật ngày của các đơn/dịch vụ thuộc manifest; không nhân bản đơn, không đổi số dư. Dữ liệu phát sinh khi thử chức năng sau đó không tự được nút này làm mới. Ví Hosting demo có cơ chế riêng; không coi số dư ví tài khoản là tiền thật.

Các luồng đòi gửi email thật, ngân hàng thật, Google OAuth hoặc gọi model không nằm trong bản trình bày này. Không dùng việc demo không gửi được mã email để kết luận SMTP của webshop chính hỏng. Chưa nghiệm thu toàn bộ chức năng quản trị hoặc mua/đổi/gia hạn dịch vụ bằng browser trên bản server demo mới này.

## 4. Source liên quan

| File/module | Vai trò |
| --- | --- |
| `backend/services/presentation_environment.php` | Nhận diện config demo và chặn request bridge/model/webhook |
| `backend/services/presentation_dataset.php` | Kiểm tra database/marker, seed giao dịch giả và cập nhật mốc ngày |
| `backend/services/presentation_catalog.php` | Thêm đúng 2 VPS và 1 Hosting, kiểm tra trùng, không đổi ví khách |
| `backend/services/presentation_report.php` | Báo cáo chỉ đọc database demo; kiểm tra quyền, tháng, đối chiếu tổng ngày với tháng, không giả số 0 khi DB lỗi |
| `backend/controllers/admin/presentation_data.php` | Nút làm mới: POST, CSRF, quyền admin và kiểm tra lại actor trong transaction |
| `frontend/components/presentation-dashboard.php` | Số liệu mô phỏng và thao tác làm mới |
| `frontend/components/presentation-banner.php` | Nhãn nhận diện môi trường demo |
| `frontend/public/assets/css/presentation-dashboard.css` | Bố cục riêng của dashboard demo, không thay dashboard live |
| `scripts/expand-presentation-catalog.php` | Dry-run mặc định; apply cần thư mục backup ngoài web root |
| `scripts/seed-presentation-data.php` | Seed hoặc refresh trên database demo có marker |
| `tests/presentation-catalog.php`, `tests/presentation-dataset.php` | Kiểm tra catalog, dữ liệu, tách môi trường và chống tạo trùng |

## 5. Kết quả kiểm tra và phát hành liên quan

- Database server demo: đúng số liệu bảng trên, user DB chỉ có quyền trong database demo; chạy seed lần nữa không đổi số lượng khách hoặc tổng số dư.
- Browser Tailscale: đăng nhập admin/khách, dashboard, nút làm mới ngày; guest/khách và request thiếu CSRF không làm mới được dữ liệu.
- Các trang profile/security/payments/notifications: sáng/tối ở 320/390/768/1440px, không tràn ngang; dashboard quản trị kiểm tra thêm 320/390px. Không có lỗi JavaScript trong lượt thử này; log PHP không có fatal/warning/parse error.
- Demo chặn endpoint model/webhook đã thử, config và thư mục backend/database không đọc được qua HTTP; SMTP/provider được kiểm tra bị chặn trước transport. Không gửi mail, gọi model hoặc cấp dịch vụ thật để test.
- Web chính sau phát hành: vẫn 8 tài khoản, không có `demo_admin`/`demo_khach_*`; giữ SMTP và route tìm kiếm quản trị. Release `settings-catalog-20261120` có 46 mục file, sau đó `hosting-copy-20261120` cập nhật 2 trang Hosting để không hứa SSL/backup/băng thông ngoài dữ liệu.

Web chính có 8 gói VPS catalog nội bộ, 6 Hosting. Hosting mới trên web chính là gói trưng bày, bị chặn mua live trước khi trừ ví/gọi nhà cung cấp. Bản demo riêng dùng adapter mô phỏng. Hai điều này không đồng nghĩa cả webshop chính đã chuyển sang demo.

Các bản backup phát hành nằm dưới `C:/Sites/VynxCloud-secrets/releases/`. Source của đợt này **chưa commit/push** tại thời điểm ghi tài liệu; đã deploy đúng các phần được đối chiếu, không đồng nghĩa toàn bộ worktree đã được phát hành.

Evidence browser và script phát hành của lượt này nằm ở thư mục staging `vynx-settings-20261120` ngoài repository. Kết quả kiểm thử chỉ có giá trị cho các luồng đã liệt kê, không phải xác nhận toàn website hoặc AI đã ổn định.

### Cập nhật giao diện và dashboard ngày 21/11

- Release `demo-disclosures-20261121` cập nhật 11 file riêng trong web root demo; có backup và kiểm tra hash trước/sau, không sửa schema/số dư, không restart dịch vụ. Đã đối chiếu 11 đường dẫn tương ứng của web chính vẫn nguyên hash.
- Bảo mật chia thành Mật khẩu, 2FA, Hoạt động bảo mật, Phiên đăng nhập bằng `details/summary`, mặc định đóng; danh sách có chiều cao tối đa và cuộn riêng. Link Quên mật khẩu dùng luồng khôi phục hiện có, không bỏ bước mã email.
- Trang thông tin chỉ mở form khi Chỉnh sửa; Hủy khôi phục dữ liệu đầu vào, không gửi API cập nhật. Hồ sơ công khai chuyển vào form thay vì là control chỉnh ngay trong phần thông tin đọc.
- Test local: dữ liệu/báo cáo 22 kiểm tra đạt; HTTP cài đặt 11/11; hồi quy hồ sơ/email/quyền 85/85; kiểm tra auth-session đạt. Browser fixture kiểm danh sách dài 24 sự kiện/24 phiên, bàn phím, hủy sửa, thu hồi phiên, OTP bật/tắt 2FA, sáng/tối và 320–1440px. Fixture được xóa riêng sau test, không ghi sự kiện/phiên giả vào bản server demo.
- Browser server đối chiếu KPI với truy vấn DB, kiểm biểu đồ có cột dữ liệu, tháng trống/tháng sai, thiếu CSRF, mở/đóng từng mục, link khôi phục, mobile và sáng/tối; không có lỗi JavaScript trong lượt kiểm tra. SMTP/provider/model thật không được gọi.

Evidence mới nằm trong staging `vynx-disclosures-20261121`, backup server tại `C:/Sites/VynxCloud-secrets/releases/demo-disclosures-20261121`. Chưa commit/push; thay đổi giao diện mới chưa deploy lên webshop chính.

### Hồ sơ hư cấu và cách trình bày webshop

Theo lựa chọn của chủ nhiệm đồ án ngày 21/11, 25 hồ sơ được đổi sang tên tiếng Việt tự nhiên, tên đăng nhập tương ứng, email thuộc miền ví dụ và địa chỉ ở mức tỉnh/thành. Đây **vẫn là danh tính hư cấu**, không phải khách hàng thật, không phải bằng chứng có người thật đã mua VPS. Số điện thoại/CCCD dữ liệu mẫu không được coi là thông tin đã xác minh.

Script `scripts/update-presentation-profiles.php` nạp bộ dữ liệu từ `database/fixtures/presentation-storefront.json` rồi cập nhật bằng transaction trên database riêng, không hardcode hồ sơ vào giao diện. Cập nhật giữ nguyên ID, password hash, token, khóa 2FA, cấp quyền, ví, số lượng/trạng thái/số tiền hóa đơn và nguồn `provider=demo`. Có dry-run, kiểm tra marker/InnoDB, sao lưu ngoài web root trước khi ghi và marker chống chạy lặp.

Tên đơn/ticket/tên gói và một số định danh Hosting cũng được cập nhật trong DB; các liên kết sở hữu dùng ID giữ nguyên. Không sửa các giao dịch thực hoặc thêm khoản thu ngân hàng. Tài khoản đăng nhập mẫu đã đổi tên; thông tin bàn giao riêng được cập nhật, mật khẩu không đổi.

Option `presentation_storefront` lưu cách đặt nhãn: Tổng quan kinh doanh, Khách hàng, Doanh số, Dịch vụ… Banner cố định không hiển thị khi dùng cách trình bày này. `backend/services/presentation_environment.php` chỉ áp dụng nhãn khi config môi trường riêng đã bật; cấu hình này không cấp quyền gọi nhà cung cấp, mail, thanh toán hay model. Không thay cờ provider để làm dịch vụ giả thành dịch vụ live.

Các màn hình chính đã rà gồm landing, Console, dashboard, danh sách thành viên/ticket/dịch vụ, catalog, trang đặt VPS/Hosting và lịch sử khách hàng. Thông tin về phạm vi cấp phát/chưa có SSH/RDP, các chốt xác nhận và giới hạn nghiệp vụ vẫn được giữ; tài liệu kỹ thuật và chính sách không được coi là chứng nhận kinh doanh thật. Không suy diễn tên nhãn “Doanh số” thành doanh thu thương mại đã thu từ người thật.

Phát hành riêng môi trường Tailscale: `storefront-profiles-20261121` (16 file và cập nhật dữ liệu), sau đó `storefront-label-20261121` sửa một nhãn nút Hosting. Backup dưới `C:/Sites/VynxCloud-secrets/releases/` gồm bản dữ liệu trước sửa; không chứa hash mật khẩu/token/khóa 2FA trong bản export hồ sơ. Đã kiểm tra fingerprint các trường bảo vệ trước/sau, kiểm thử chạy lặp và guard provider/SMTP. Web chính không thay đổi; chưa commit/push.

Rà log của lượt này phát hiện danh sách Hosting cũ đọc `server_whm.ip` khi JSON rỗng, và endpoint metrics nhận `false` thay vì mảng khi một tab còn phiên tên đăng nhập cũ. Follow-up `storefront-runtime-20261121` sửa 3 file: IP nội bộ chỉ hiển thị dạng text, tên gói đọc trực tiếp catalog DB thay mã kỹ thuật, actor metrics không hợp lệ trở thành nhánh từ chối có JSON. Không bật link cPanel thật hoặc bỏ kiểm quyền. Kiểm thử metrics unit và HTTP đều 15/15; bộ Hosting đạt khi cURL/mail bị vô hiệu hóa. Giữ log lịch sử, kiểm số lỗi mới theo mốc sau sửa thay vì xóa log để tạo kết quả 0.

### Bổ sung lịch sử thanh toán trong database

Release `payments-private-20261121` bổ sung chứng từ cho chính 25 hồ sơ hư cấu đã tạo: 75 phiếu nạp ngân hàng, tổng 125.000.000 đồng; 117 dòng biến động ví gồm 75 dòng tăng và 42 dòng thanh toán dịch vụ. Tổng giá trị 42 hóa đơn dịch vụ là 15.606.000 đồng. Đây là dữ liệu đồ án, không phải xác nhận ngân hàng hoặc doanh thu từ người thật.

`backend/services/presentation_payments.php` dựng chuỗi số dư trước/thay đổi/sau từ các hóa đơn đã lưu. Script không cộng lại tiền vào `users.money` hoặc `users.total_money`; những số dư đó đã có từ bước tạo hồ sơ. Có dry-run, marker, backup ngoài web root, transaction, kiểm tra InnoDB và chống chạy lặp. Nếu ví hoặc lịch sử đã phát sinh ngoài bộ dữ liệu quản lý, script từ chối thay vì xóa/ghi đè lịch sử.

Làm mới ngày hóa đơn đồng bộ ngày chứng từ và biến động ví, không thay số tiền. Phát hiện chuỗi ví bị sửa sẽ rollback toàn bộ lần làm mới. Không thêm thông tin ngân hàng nhận tiền, không gửi webhook hay email.

Follow-up `balance-picker-20261121` sửa lỗi JavaScript `flatpickr is not defined` trên bản riêng bằng tài nguyên local và kiểm tra thư viện trước khi khởi tạo. Browser kiểm tra riêng Tailscale đã đạt: trang ngân hàng, biến động ví, hóa đơn, dashboard, lọc khách hàng, giới hạn quyền sở hữu, sáng/tối và 320–1440px.

### Chuyển webshop công khai sang database đồ án ngày 21/11

Theo xác nhận của chủ nhiệm, `vynxcloud.me` chuyển sang database **`vynx_demo_public_20261121_v3`**. Database cũ được giữ nguyên để khôi phục; không nhập trực tiếp dữ liệu mẫu vào database cũ.

Quy trình thực hiện: bảo trì ngắn, tạm khóa lịch các worker ứng dụng theo trạng thái ban đầu, sao chép toàn bộ database đang dùng, nhập dữ liệu từ bản Tailscale với ID mới, đối chiếu dữ liệu, phát hành 45 file được duyệt rồi chuyển config bằng thao tác thay file nguyên tử. Không restart Caddy/PHP/bot, không đổi domain hoặc cổng; các lịch worker được khôi phục và lịch vốn tắt vẫn tắt. Thời gian bảo trì của lượt chuyển thành công: khoảng 11 giây.

| Dữ liệu | Giữ lại từ database cũ | Bổ sung | Tổng sau chuyển |
| --- | ---: | ---: | ---: |
| Tài khoản | 8 | 26: 25 khách, 1 quản trị riêng | 34 |
| Phiếu nạp ngân hàng | 5 | 75 | 80 |
| Dòng biến động ví | 17 | 117 | 134 |
| Hóa đơn dịch vụ | 8 | 60 | 68 |
| VPS | 5 | 28 | 33 |
| Hosting | 1 | 14 | 15 |
| Ticket | 9 | 8 | 17 |

Số lượng trên là mốc ngay sau chuyển, có thể tăng khi sử dụng website. Giao dịch/hồ sơ bổ sung vẫn có nguồn dữ liệu nội bộ và marker trong DB, không được mô tả thành khách hàng hay giao dịch thật trong báo cáo.

`backend/services/presentation_import.php` ánh xạ lại ID người dùng, hóa đơn, dịch vụ, allocation, ticket và phản hồi; mã hóa lại mật khẩu dịch vụ bổ sung bằng khóa của web hiện tại. Không thay ID, mật khẩu, thông tin, quyền, số dư hoặc 2FA của 8 tài khoản cũ. Đã kiểm tra fingerprint tất cả cột có trước của người dùng, chứng từ, ví, hóa đơn, VPS, Hosting, ticket, phản hồi và phiên/token đăng nhập trước khi mở lại web. Hosting chỉ thêm cột phân loại provider; dịch vụ cũ giữ giá trị `live`.

Lưu ý kỹ thuật khi kiểm chứng: snapshot và phép đối chiếu phải dùng cùng MySQL text protocol để tránh số nguyên của prepared query bị xem là khác chuỗi. Khi thêm cột schema, vẫn so sánh đủ các cột cũ và kiểm tra riêng giá trị mặc định của cột mới, không bỏ qua cả bảng.

Release thành công: `public-project-20261121-v3`; backup file/config, manifest và kết quả phát hành ở `C:/Sites/VynxCloud-secrets/releases/public-project-20261121-v3`. Snapshot SQL, config mới và thông tin phục hồi ở `C:/Sites/VynxCloud-secrets/public-project-20261121-v3`, ngoài web root và Git. Các bản chuẩn bị v1/v2 được giữ để kiểm tra, không được dùng làm database đang hoạt động.

Các thay đổi giao diện/cài đặt trước đó đã phát hành được đối chiếu để không ghi đè route tìm kiếm và bộ lọc của production. Gói mới tập trung vào profile/security thu gọn, dashboard đọc DB, hồ sơ/chứng từ mới, catalog và adapter Hosting nội bộ. Không coi đây là phát hành tự động các module AI staging cũ khác biệt với production.

Ở môi trường công khai, `VYNX_PUBLIC_PROJECT_MODE` giữ tên cookie `remember_me`, route Meow-AI và cấu hình SMTP/Google của web cũ. Guard nhà cung cấp vẫn chặn gọi ra ngoài; webhook nhận tiền thật bị chặn. Email miền ví dụ của hồ sơ hư cấu bị chặn trước SMTP, trong khi tài khoản có email thật vẫn dùng cơ chế thư hiện có. Không kiểm thử bằng chuyển tiền, gửi thư thật, gọi model hoặc cấp máy chủ thật.

Kiểm thử local xác nhận chống chạy lặp, đối chiếu toàn bộ chuỗi ví, rollback khi lịch sử sai, giữ nguyên hàng người dùng cũ, ánh xạ ID, mã hóa lại thông tin dịch vụ, chặn provider, chặn email hư cấu và giữ cơ chế cookie công khai. CAPTCHA web chính vẫn bật; kiểm thử màn hình sau đăng nhập dùng phiên QA ngắn hạn chỉ của tài khoản hư cấu được nhập, không tắt CAPTCHA hoặc đổi mật khẩu của tài khoản cũ.

Browser web chính đã đạt hai lượt kiểm tra cuối: lịch sử nạp/biến động ví/hóa đơn/dashboard; các trang quản trị và khách hàng, tìm kiếm quản trị được giữ lại, mở/hủy sửa profile, các mục bảo mật đóng/mở và link quên mật khẩu, catalog/lịch sử Hosting và VPS, tháng trống/tháng sai, CSRF, quyền khách, chặn truy cập file nội bộ và chặn webhook ngân hàng. Kiểm tra sáng/tối ở 320/390/768/1440px, không có lỗi JavaScript trong lượt thử. 45 file runtime khớp manifest, maintenance đã gỡ, trạng thái bật/tắt worker khớp trước phát hành; log web sau mốc phát hành không ghi nhận PHP warning/fatal/parse error trong phạm vi rà. Phiên QA đã thu hồi và cookie bàn giao tạm đã xóa.

Phần chào mừng/biên nhận/nhắc hạn/ưu đãi và khôi phục tài khoản của các lượt 19–20/11 đã có trên server, không phát hành lại mù. Lượt này giữ cấu hình đó và kiểm tra hồi quy các phần liên quan, không gửi thêm email hay gọi model để xác nhận chất lượng AI. Những kết quả trước đó ghi “chưa commit” là trạng thái theo từng mốc lịch sử, không phải kết luận phát hành hiện tại.

Tailscale nhận thêm `report-account-classification-20261121`: đồng bộ cách đếm tài khoản member/legacy trong dashboard với bản công khai, không thay database. Thông tin đăng nhập được giữ riêng, không đưa vào tài liệu hoặc Git. Đợt phát hành này được phép commit/deploy, chưa được phép push GitHub.

### Thuật ngữ và phân trang dashboard/Console

Đợt `terminology-navigation-20261121` chuẩn hóa nhãn tiền vào, số dư ví, doanh số, hóa đơn dịch vụ và trạng thái đã/chờ thanh toán. Dashboard ghi rõ tiền vào tổng hợp toàn bộ người dùng; Console ghi rõ ví của người đang đăng nhập. Các cột lịch sử dùng “Số dư trước / Thay đổi số dư / Số dư sau”, không gọi số dư sau một giao dịch cũ là số dư hiện tại. Chuyển tiền vào ví không bị gọi nhầm là thanh toán đơn dịch vụ. Không thay công thức tính, dữ liệu, mã trạng thái hoặc nội dung giao dịch đã lưu.

Hai helper `pagination()` và `pagination_client()` dùng cùng HTML phân trang có `aria-current`, màu hồng cho trang được chọn và nút ở biên vô hiệu đúng cách. URL giữ bộ lọc và xử lý cả URL cũ đã escape HTML. Các đường dẫn phân trang máy chủ/gói Hosting dùng route chuẩn thay vì đường dẫn tương đối `whm-list&...`.

`frontend/public/assets/js/list-navigation.js` tăng cường phân trang cho bảng chỉ đọc: chỉ thay `tbody` và thanh phân trang, giữ vị trí cuộn, bộ lọc đang nhập và token của form hiện tại. Hỗ trợ Back/Forward, hủy kết quả cũ khi bấm nhanh, đọc trước tối đa một trang khi rê chuột có chủ đích. Dữ liệu chỉ giữ ngắn hạn trong bộ nhớ trang, không lưu HTML vào localStorage/service worker. Response lỗi/redirect, bảng có script/control/hành động riêng hoặc trình duyệt không hỗ trợ sẽ quay về điều hướng thông thường; không chạy lại script lấy từ trang tải nền.

Chuyển giữa các mục PHP vẫn giữ vòng đời trang và kiểm quyền backend, không ép toàn website thành SPA. Trình duyệt hỗ trợ View Transitions giữ khung hình cũ tới khi trang mới sẵn sàng, không thêm fade/slide. Gỡ chờ loader nhân tạo 400ms; 19 URL tài nguyên tĩnh dùng thời điểm sửa file thay vì đổi cache key mỗi giây. Không cam kết mọi trang mở trong 0ms, vì vẫn cần mạng và truy vấn dữ liệu mới.

Kiểm thử: nhãn giao diện, helper phân trang mới/cũ, bộ lọc và URL thư mục con; browser bảng quản trị/khách ở 320/390/768/1440px, sáng/tối, trạng thái chọn khi hover, giữ cuộn cả trang cuối ít dòng, Back/Forward, bấm nhanh, mạng lỗi và fallback khi tắt JavaScript. Hồi quy hồ sơ/email/quyền 85/85, dashboard/metrics 16/16; kiểm tra tương tác profile/2FA trong fixture riêng đạt. Các kiểm thử này không sửa database công khai hoặc gọi model/provider/SMTP thật.

Khi phát hành, ghép theo bản đang chạy để giữ tìm kiếm và prepared query của production, không chép đè các trang danh sách cũ từ source. Manifest, hash và backup phát hành được lưu ngoài web root; không đổi config, schema, dữ liệu nghiệp vụ hoặc trạng thái 2FA của tài khoản.

### Đánh giá khách hàng và danh sách đơn hàng gọn

Ở mốc nghiệm thu local ngày 21/11/2026, phần bổ sung đã kiểm thử đạt và chưa chạy migration trên database chính. Chủ nhiệm đã xác nhận commit/deploy, cho phép thêm đúng hai bảng đánh giá; không tạo đánh giá mẫu hoặc push GitHub. Kết quả phát hành cần đối chiếu biên bản riêng trên server.

Khách hàng đăng nhập có ít nhất một hóa đơn dịch vụ `tbl_invoices.status='paid'` mới được gửi đánh giá Vynx từ 1–5 sao tại `/customer/reviews`. Biên nhận chuyển tiền vào ví trong bảng `invoices` không thay thế điều kiện này. Mỗi tài khoản có một đánh giá; backend tự lấy người gửi và hóa đơn đủ điều kiện, không tin `user_id`, `invoice_id` hoặc trạng thái do trình duyệt gửi. Tên hiển thị do khách chọn, không tự công khai tên hồ sơ, email, điện thoại hoặc hóa đơn. Khách cần đồng ý công khai trước mỗi lần gửi.

Đánh giá mới hoặc sửa đều về chờ duyệt. Tại `/cpanel/reviews`, người có quyền `content.write` chỉ duyệt, từ chối hoặc ẩn, không được sửa lời nhận xét hay số sao thay khách. Từ chối/ẩn bắt buộc lý do; mọi chuyển trạng thái lưu cùng transaction vào lịch sử. Revision chống duyệt nhầm nội dung đã bị sửa, gửi lặp không tạo thêm điểm số. Khách có thể thu hồi. Tài khoản bị khóa hoặc hóa đơn không còn thanh toán sẽ bị loại khỏi kết quả công khai.

Landing hiển thị tối đa 6 đánh giá đã duyệt trước CTA cuối; `/reviews` hiển thị 12 đánh giá/trang. Điểm trung bình tính từ toàn bộ đánh giá đủ điều kiện, không chỉ chọn đánh giá cao. Chưa có đánh giá thì hiển thị trạng thái trống, không dựng nhận xét hoặc điểm mẫu. Kiểm duyệt vẫn cần người đọc kiểm tra: bộ lọc email/điện thoại/IP/URL chỉ hỗ trợ, không bảo đảm nhận diện mọi dữ liệu nhạy cảm hoặc nội dung không phù hợp.

Tra cứu source bằng `CUSTOMER_REVIEWS`, `REVIEW_MODERATION`, `PUBLIC_REVIEWS`. Logic trong `backend/services/customer_reviews.php`; form khách ở `frontend/pages/account/reviews.php`; duyệt ở `frontend/pages/admin/reviews.php`; trang công khai ở `frontend/pages/reviews.php`; hai bảng mới được khai báo riêng tại `backend/migrations/20261121_customer_reviews.sql`. Không tự tạo bảng khi người xem mở trang, không tự gửi email và không gọi AI/provider.

Khung “Đơn hàng gần đây” giữ giới hạn 10 hóa đơn như cũ, thêm đóng/mở bằng `<details>` và cuộn bên trong tối đa 400px. Dữ liệu mới không làm danh sách kéo dài toàn trang. Mã nằm tại `frontend/components/presentation-dashboard.php` và `frontend/public/assets/css/presentation-dashboard.css`.

Lệnh kiểm thử riêng: `php tests/customer-reviews.php`; `php tests/checkout-http.php --demo --reviews-only --browser` với `VYNX_PLAYWRIGHT_MODULE` trỏ tới Playwright sẵn có. Chỉ dùng database ngẫu nhiên tạm, tài khoản/hóa đơn giả lập, cleanup sau chạy; không chèn đánh giá thử vào database đang trình bày. Trước phát hành cần xác nhận commit/deploy và bổ sung hai bảng, sao lưu rồi ghép phần runtime với production để giữ các bản tìm kiếm hiện hành.

Kết quả local: 36 kiểm tra service đánh giá đạt; HTTP/trình duyệt đánh giá 18/18; hồi quy hồ sơ/email 85/85 và dashboard/metrics 16/16. Trình duyệt kiểm tra chọn sao bằng bàn phím, consent, chờ duyệt không công khai, duyệt, thu hồi, sáng/tối và 320/390/768/1440px không tràn ngang hoặc lỗi JavaScript trong lượt thử. Bộ presentation-dataset với `--browser` đạt, gồm component đơn hàng render từ DB tạm, đóng/mở, cuộn bằng bàn phím và giới hạn 400px cả khi tăng thêm dòng. Syntax PHP/JS và `git diff --check` đạt. Các kết quả này không thay thế nghiệm thu trên production sau khi được phép phát hành.

### Dải đánh giá và nội dung minh họa bổ sung

Phần tiếp theo đang thực hiện trong source, chưa phát hành cùng commit `76fd21d1`. Trang trắng khi quản trị mở `/customer/reviews` được thay bằng redirect tới `/reviews` với thông báo gọn đọc một lần; bấm “Viết đánh giá” trên trang đó hiện thông báo tại chỗ. POST trái quyền vẫn bị chặn và không ghi dữ liệu.

Theo yêu cầu mới, landing chỉ nạp tối đa 8 nội dung, hiển thị thành một hàng thẻ chạy từ phải sang trái. Nút “Xem thêm” chỉ xuất hiện khi tổng nội dung vượt 8. Animation transform của trình duyệt tự dừng khi ra ngoài màn hình, chuyển tab, rê chuột hoặc dùng bàn phím; có điều khiển dừng/phát và cuộn tay, tôn trọng reduced motion. Bản sao thị giác chỉ nối vòng chuyển động, không có ID trùng, không nằm trong thứ tự Tab và không làm tăng số đánh giá hay điểm trung bình.

12 nội dung minh họa viết tự nhiên lưu riêng tại `customer_review_examples`, không giả mạo hóa đơn, lượt khách gửi, lịch sử duyệt hoặc đồng ý công khai. CLI `scripts/seed-review-examples.php` dry-run mặc định, chỉ nhận tài khoản hư cấu có trong manifest database đồ án và yêu cầu backup ngoài web root khi `--apply`. Chạy lại không nhân đôi hoặc ghi đè. Dữ liệu nguồn ở `database/fixtures/review-examples.json`; giao diện đọc database, mỗi thẻ có nhãn minh họa, không lấy trực tiếp JSON để dựng lời khen trên frontend.

Tên/avatar của nội dung minh họa dẫn tới hồ sơ hiện có. Trang hồ sơ vẫn yêu cầu đăng nhập và tuân thủ public/private, không tự mở email, số điện thoại hoặc địa chỉ. Đánh giá khách thật chỉ được gắn avatar/link khi đã chấp thuận mục công khai mới; các đánh giá cũ mặc định `profile_consent=0` giữ nguyên alias. Migration bổ sung `20261121_review_showcase.sql` thêm đúng cột này và một bảng minh họa. Chủ nhiệm đã cho phép commit/deploy chung với các thay đổi nghiệp vụ bên dưới, không push GitHub.

### Nghiệp vụ cập nhật ngày 21/11: ví, lời mời đánh giá và điều khoản

Các quy tắc trong mục này thay thế điều kiện đánh giá ở mốc phát hành đầu tiên bên trên. Khách có tổng chứng từ tiền vào từ 100.000đ hoặc đã mua dịch vụ thành công được gửi một đánh giá chung, không gắn sản phẩm. Mỗi lần mua một dịch vụ mới thành công có thêm lời mời đánh giá riêng theo đơn: khách có thể chọn đánh giá ngay hoặc bỏ qua, trạng thái bỏ qua lưu database. Loại/tên sản phẩm, hóa đơn và chủ đơn lấy từ backend, không tin dữ liệu trình duyệt tự khai. Không tự tạo lời mời cho lịch sử đơn cũ khi phát hành.

Quản trị được sửa lời nhận xét hoặc xóa khỏi công khai tại `/cpanel/reviews`, nhưng không sửa sao. Sửa bắt buộc lý do, lưu bản gốc và bản thay thế trong audit, tăng revision và có nhãn quản trị chỉnh sửa ngoài trang công khai. Xóa là xóa mềm: giữ dữ liệu và lịch sử để đối chiếu. Đánh giá mới của khách vẫn phải duyệt. Nội dung minh họa nằm ở bảng riêng, không tham gia điểm số khách thật.

Trên web đồ án công khai, Hosting nội bộ nay trừ `users.money`, đúng số dư Console, đồng thời ghi hóa đơn dịch vụ đã thanh toán và biến động âm trong cùng transaction. Gửi lại cùng mã không thu tiền hai lần; thiếu số dư hoặc lỗi ghi biên nhận thì rollback. Bản demo riêng vẫn dùng `hosting_demo_wallets`, không đổi sang ví chính. Dịch vụ nội bộ không gọi WHM hoặc tạo máy chủ thật. Không truy thu đơn Hosting cũ từng dùng điểm thử.

Cộng tiền từ cpanel ghi `invoices.payment_method='admin_credit'` (tạm ứng là `admin_advance`), tăng số dư/tổng tích lũy và ghi sổ biến động, kèm biên nhận chống thao tác lặp tại `admin_wallet_adjustments`. Khoản này được tính trong tiền vào toàn người dùng, không giả làm chuyển khoản ngân hàng đã xác minh hoặc doanh số bán hàng. Trừ tiền chỉ là tiền ra, không tạo biên nhận tiền vào âm. Không tự dựng lại chứng từ của các lần cộng cũ vì không đủ căn cứ.

Điều khoản dùng phiên bản tài liệu và bản chấp thuận trong database: không hỏi lại chỉ vì đổi trang hoặc mở tab từ cpanel; tài liệu đổi phiên bản thì cần chấp thuận lại. Bỏ chờ ép 5 giây nhưng giữ checkbox, challenge và CSRF. CAPTCHA đăng nhập/đăng ký dùng wrapper đồng bộ theme, tự chọn normal/compact theo chiều rộng; xác minh Google phía backend và khóa hiện có giữ nguyên.

Migration mới của đợt này gồm `20261121_review_showcase.sql` và `20261121_checkout_review_workflow.sql`: thêm ba bảng `customer_review_examples`, `admin_wallet_adjustments`, `customer_review_requests`; bổ sung cột/phạm vi và audit cho hai bảng đánh giá cũ. Chỉ áp dụng sau snapshot SQL và backup runtime ngoài web root, giữ mọi tài khoản và chứng từ hiện hữu. Seed 12 minh họa phải xác minh manifest hồ sơ hư cấu và chạy CLI có backup; không gửi thư, gọi model/provider hay tạo giao dịch thật để kiểm thử production.

Kiểm thử riêng: `tests/public-wallet-reviews.php` (27 ca), `tests/customer-reviews.php` (37 ca), `tests/presentation-dataset.php`; HTTP `--demo --workflow-only --browser`, `--demo --reviews-only --browser`, `--demo --services --customer-mail-orders-only`; hồi quy tài khoản `--demo --profile-only`. Các fixture tự tạo/xóa đúng database ngẫu nhiên của lần chạy, không sửa DB công khai. CAPTCHA Google chỉ được mock trong trình duyệt fixture, không dùng token giả trên server thật.

### Cập nhật tiếp ngày 21/11: danh sách đánh giá thống nhất

Theo yêu cầu mới, landing và `/reviews` dùng `vynx_reviews_feed`: cùng một danh sách và cùng nguồn COUNT/AVG trong SQL cho bài khách đã duyệt và bài thuộc bộ dữ liệu đồ án. Không tách khối hoặc nhãn nguồn trên từng thẻ. Chú thích chung “Dữ liệu phục vụ đồ án” giữ rõ bối cảnh; số bài không được gọi là số khách thật. Hai nguồn vẫn phân biệt trong database và audit, không tạo giả consent hoặc sự kiện khách gửi bài. Helper `vynx_reviews_public` vẫn phục vụ truy vấn riêng phản hồi khách đủ điều kiện khi cần đối chiếu.

Avatar và khung động lấy từ trường `users.avatar` hiện tại qua cùng pipeline với profile; không lưu bản sao avatar trong đánh giá. Sau khi chủ nhiệm xác nhận bổ sung, bài công khai cũ cũng hiển thị avatar/khung hiện tại, không bị ép về ảnh mặc định chỉ vì `profile_consent=0`. Cờ này vẫn kiểm soát liên kết mở profile và không được tự đổi trong database. Tài khoản chưa đặt avatar hoặc file không hợp lệ mới dùng ảnh mặc định, không tự cấp ảnh giả cho hồ sơ. Không đổi nội dung, số sao hoặc trạng thái duyệt của bài cũ.

Migration `20261121_review_product_links.sql` chỉ thêm bốn cột liên kết vào `customer_review_examples`. CLI `scripts/seed-review-examples.php --link-purchases` dry-run mặc định; `--apply` yêu cầu backup ngoài web root. Liên kết đúng hóa đơn đã thanh toán và dịch vụ đúng chủ theo `presentation_seed_manifest`; không thêm đơn, không đổi tiền, sao hoặc nội dung. Liên kết cũ không hợp lệ thì dừng để đối chiếu, không tự chuyển sang đơn khác. Đánh giá chung của khách vẫn không gắn sản phẩm; Hosting ưu tiên tên gói trong bản cấu hình lúc mua, VPS tra `product_id`, không nhầm với khóa `id` nội bộ.

Dải landing chỉ có chuyển động tự động, không scrollbar hoặc nút điều khiển. Rê chuột, focus bàn phím, chạm thẻ, ra khỏi màn hình hoặc đổi tab sẽ dừng phù hợp; reduced motion hiển thị thẻ tĩnh xuống dòng. Tối đa tám bài gốc ở landing, bản sao thị giác nối vòng không tham gia số bài/sao; “Xem thêm” chỉ khi tổng vượt tám. Kiểm thử thêm avatar thay đổi/khung/quyền riêng tư, 12 liên kết đúng chủ, chống liên kết hóa đơn người khác, tổng hợp hai nguồn và phân trang không trùng bài.
