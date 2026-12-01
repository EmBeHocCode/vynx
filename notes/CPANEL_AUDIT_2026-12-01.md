# Rà soát Cpanel VYNXCLOUD

Ngày kiểm tra: 01/12/2026, khoảng 03:00–03:15 giờ Việt Nam.

## 1. Kết luận dễ hiểu

**“Lịch sử” trong Cpanel là lịch sử chung của toàn website, không phải lịch sử riêng của admin.** Tuy nhiên, hai trang con có nhiệm vụ khác nhau:

| Trang | Dùng để xem gì? | Không nên dùng để kết luận gì? |
|---|---|---|
| Nhật ký hoạt động | Những hành động đã được các luồng xử lý ghi vào bảng `logs`: đăng nhập, sửa hồ sơ, một số thao tác dịch vụ… | Không phải mọi lượt xem trang hoặc mọi sự kiện trong hệ thống đều có mặt ở đây. |
| Biến động số dư | Những lần ví thay đổi, lấy từ `log_balance`: cộng ví, trừ ví, hoàn ví… | Không phải danh sách tất cả khoản ngân hàng nhận được. QR thanh toán trực tiếp không thay đổi ví. |
| Thanh toán → Ngân hàng | Lịch sử nạp/bổ sung ví từ bảng `invoices` | Tên “Tiền vào” dễ gây hiểu nhầm là có cả QR thanh toán Order. Helper hiện chỉ đọc `invoices`. |
| Đơn hàng dịch vụ | Order của khách, thanh toán, cấp dịch vụ, đặt trước, danh sách chờ và các phần đối soát | Một Order đã trả tiền chưa tự chứng minh đã có VPS/Hosting thật hoạt động. |
| Tổng quan → Tiền vào và thanh toán | Bản tổng hợp mới: nạp/bổ sung ví và QR mua trực tiếp, tách riêng thanh toán bằng ví | Không phải lợi nhuận hoặc báo cáo đối soát ngân hàng đầy đủ. Có dữ liệu đồ án và quản trị bổ sung trong lịch sử. |

### Bằng chứng trong database đang chạy

Chỉ chạy truy vấn tổng hợp trong transaction READ ONLY; không lấy nội dung trao đổi, IP hay hồ sơ khách ra báo cáo.

| Nguồn | Khách hàng | Quản trị | Nhóm khác |
|---|---|---|---|
| Nhật ký hoạt động | **45 dòng, 16 tài khoản** | 140 dòng, 3 tài khoản | AI: 13 dòng; 1 dòng không còn tài khoản tương ứng |
| Biến động số dư | **119 dòng, 26 tài khoản** | 24 dòng, 3 tài khoản | Không có dòng nhóm AI trong kết quả hiện tại |
| 10 hoạt động mới nhất | **4 dòng khách hàng** | 5 dòng quản trị | 1 dòng AI |
| 10 biến động ví mới nhất | **3 dòng khách hàng** | 7 dòng quản trị | Không có |

Database có 32 tài khoản thuộc nhóm khách hàng tại thời điểm đọc. Phân loại dựa trên cột `level`, không dựa trên tên tài khoản. Đây là số liệu lưu trong database, không xác nhận mỗi tài khoản là một người thật hay mỗi khoản là tiền ngân hàng thực thu.

**Vì sao ảnh nhìn giống chỉ có admin?** Trang mặc định hiển thị 10 dòng mới nhất theo ID giảm dần. Admin thao tác nhiều nên xuất hiện nhiều. Một số tên đăng nhập toàn số cũng không có nghĩa là admin; phải xem vai trò của tài khoản.

Khoản QR mua VPS 78.000đ đã có Payment thành công trong database; không có biến động ví gắn mã Payment đó là đúng với luồng thanh toán trực tiếp. Bản báo cáo mới trên server đã ghi nhận **78.000đ QR trong tháng 12/2026 và 1 Order đã trả đủ**. Chị không cộng ví hoặc sửa đơn để tạo số thống kê này.

## 2. Các mục Cpanel đang làm gì?

Đã đọc source đang chạy của **29 đích đến trong sidebar**. Các dòng dưới mô tả chức năng và cách dựng giao diện từ source, không có nghĩa mọi nút ghi dữ liệu đã được bấm thử trên production.

### Tổng quan và lịch sử

| Đích đến | Hoạt động và hiển thị | Phạm vi dữ liệu / lưu ý |
|---|---|---|
| `/cpanel/home` | KPI, ca trực, số liệu tiền/đơn, dịch vụ, máy chủ, lối tắt | Tổng hợp toàn hệ thống; có nhánh giao diện theo chế độ môi trường. Báo cáo tài chính mới kiểm quyền `finance.view`. |
| `/cpanel/logs` | Bảng tài khoản, hành động, thời gian, IP, thiết bị; tìm kiếm và phân trang | `logs` chung; lọc theo người dùng chỉ khi người quản trị nhập bộ lọc. |
| `/cpanel/transactions` | Số dư trước, thay đổi, sau, thời gian, lý do; tìm kiếm và phân trang | `log_balance` chung; không phải tiền riêng admin. |

Source server: `frontend/pages/admin/history/logs.php:14,32,37,136`; `frontend/pages/admin/history/transactions.php:12,28,33,126`.

### Dịch vụ và trợ lý

| Đích đến | Hoạt động và hiển thị | Phạm vi dữ liệu / lưu ý |
|---|---|---|
| `/cpanel/meow-ai` | Phòng chat, danh sách hội thoại, cấu hình giao diện chat | Kiểm `ai.chat`; không nên coi đây là danh sách toàn bộ tin nhắn hỗ trợ của khách. Chưa gọi model/bot để kiểm thử trong đợt này. |
| `/cpanel/services/mode` | Chọn chế độ nguồn cấp/đồ án, trạng thái thanh toán | Cấu hình dùng chung; quyền xem `system.view`, lưu `system.write`. Đợt này không đổi chế độ. |
| `/cpanel/hosting/server` | Danh sách máy chủ Hosting, tìm kiếm, form quản lý | `whm_info`; xem cần `system.view`, ghi cần `system.write`. Không đồng nghĩa máy chủ đã kết nối thành công. |
| `/cpanel/hosting/package` | Danh sách gói Hosting, thông số, giá, đường dẫn sửa gói | `hosting_packages`; là sản phẩm bán, không phải Hosting khách đã mua. |
| `/cpanel/hosting/history` | Dịch vụ Hosting theo khách, domain kết nối, tình trạng và thời hạn | `purchased_hosting` chung; nút sửa dẫn tới dịch vụ đã lưu. Các tổng trạng thái ở đầu trang là tổng chung, không nhất thiết là tổng theo ô tìm kiếm. |
| `/cpanel/vps/plan` | Gói VPS đang bán, thêm/sửa gói và hiển thị gói | `tbl_cloudvps_packages`; không phải danh sách VPS đã cấp. |
| `/cpanel/vps/addon` | Giá tài nguyên bổ sung CPU/RAM/disk | Cấu hình giá dùng chung; không phải danh sách giao dịch nâng cấp. |
| `/cpanel/vps/history` | VPS đã mua, khách sở hữu, cấu hình và trạng thái | `tbl_cloudvps` chung; khác trang Order chờ thanh toán/cấp phát. |
| `/cpanel/vps/config` | Cấu hình tích hợp VPS, vận hành và luồng duyệt cũ | Ghi cấu hình cần `system.write`; duyệt cũ cần `finance.write`; không đổi trong đợt này. |
| `/cpanel/vps/reconciliation` | Giao dịch VPS cũ cần đối chiếu | Không thay trang đối soát Commerce mới trong Đơn hàng dịch vụ. |
| `/cpanel/cronjob/history` | Dịch vụ Cronjob, tìm theo khách/URL/trạng thái, phân trang | `tbl_cronjobs` nối `users`, toàn hệ thống; cần `services.write`. Chưa chạy thử Cronjob/provider. |
| `/cpanel/cronjob/config` | Cấu hình dịch vụ Cronjob | Xem cần `system.view`, ghi cần `system.write`. |

Source server: `frontend/pages/admin/meow-ai.php:9`; `sales-mode.php:7`; `hosting/whm-list.php:3,40`; `hosting/package.php:89`; `hosting/history.php:32,38`; `vps/plan.php:61`; `vps/history.php:39,45`; `vps/config.php:7`; `cronjob/history.php:8,19`; `cronjob/config.php:7`.

### Khách hàng, tài chính và nội dung

| Đích đến | Hoạt động và hiển thị | Phạm vi dữ liệu / lưu ý |
|---|---|---|
| `/cpanel/ticket` | Ticket theo khách, tìm kiếm, trạng thái, trang hội thoại | `tbl_tickets` chung; không chỉ ticket của admin. Bộ đếm trạng thái đầu trang là toàn hệ thống. |
| `/cpanel/users/list` | Danh sách tài khoản, tìm kiếm; thêm/xóa tùy quyền | Toàn hệ thống qua helper tìm kiếm; thêm cần `users.write`, xóa cần `users.delete` và điều kiện đối tượng. Không thử tạo/xóa người thật. |
| `/cpanel/recharge` | Lịch sử nạp/bổ sung ví, bộ lọc và tổng | Helper đọc `invoices`, không tự gom Payment QR mua trực tiếp. Không dùng tổng ở đây thay tổng mới trên dashboard. |
| `/cpanel/affiliate/history` | Lịch sử thay đổi hoa hồng | `log_ref` chung, không giới hạn tài khoản admin. |
| `/cpanel/affiliate/withdraw` | Các lần rút/chuyển hoa hồng được ghi giảm | `log_ref` với `sotienthaydoi < 0`; không phải bằng chứng đã chuyển tiền ngân hàng cho khách. |
| `/cpanel/affiliate/config` | Cài đặt tiếp thị liên kết | `system.view` để xem, `system.write` để lưu. |
| `/cpanel/email-campaigns` | Chiến dịch ưu đãi, nội dung, duyệt/gửi theo quy trình | `marketing.write`; không gửi thử chiến dịch hay mail thật trong đợt rà soát. |
| `/cpanel/coupons` | Danh sách, tìm kiếm và form thêm mã giảm giá | `tbl_coupons`; thêm cần `coupon.write`. Có mã không tự chứng minh mọi luồng mua đều áp dụng mã đó. |
| `/cpanel/orders` | Order, chi tiết, trạng thái tiền/cấp phát, chờ hàng/đặt trước và đối soát | `orders.view`; thay trạng thái cần quyền nghiệp vụ riêng. Danh sách chính 20 dòng/trang. Đây là nơi nên kiểm tra QR mua trực tiếp. |
| `/cpanel/reviews` | Duyệt/quản lý đánh giá, liên kết tới trang công khai | `content.write`; không đồng nhất đánh giá đã lưu với đánh giá đang công khai. |
| `/cpanel/blog/add` | Màn hình soạn bài | Cùng module diễn đàn, mở chế độ `add`, không phải hệ thống blog độc lập. |
| `/cpanel/forum/posts` | Danh sách bài diễn đàn, trạng thái, tìm kiếm, sửa bài | `forum_posts` nối tài khoản/chuyên mục; 25 dòng/trang. |
| `/cpanel/theme` | Thiết lập giao diện toàn site | Xem `system.view`, ghi `system.write`; khác lựa chọn sáng/tối cá nhân trong trình duyệt. |
| `/cpanel/settings` | Cấu hình hệ thống, mặc định sáng/tối và các nhóm thiết lập | Xem `system.view`, ghi `system.write`. Không lưu/đổi cấu hình trong lần kiểm tra. |

Source server: `frontend/pages/admin/ticket/index.php:21,27,30`; `users/index.php:7,33`; `recharge/bank.php:5`; `affiliate/history.php:11,32`; `affiliate/withdraw.php:10,30`; `affiliate/config.php:7`; `email-campaigns.php:5`; `recharge/coupons.php:6,36`; `commerce.php:9,40,47,61`; `reviews.php:6`; `forum/index.php:12,23`; `system/theme.php:4`; `system/settings.php:7`.

## 3. Những gì chưa ổn hoặc chưa đủ bằng chứng

### Ưu tiên cải thiện giao diện lịch sử

| Vấn đề | Bằng chứng / ảnh hưởng | Hướng xử lý đề xuất, chưa triển khai |
|---|---|---|
| Khó phân biệt khách, admin và AI | Bảng chỉ hiện `username [ID]`, không có tên hiển thị/vai trò; ảnh có tên toàn số | Hiện tên hiển thị, username phụ và nhãn vai trò; thêm lọc nhóm tài khoản. Không đổi danh tính đã lưu. |
| Người xem dễ hiểu nhầm “Lịch sử” gom tất cả | Hai trang chỉ đọc `logs` hoặc `log_balance` | Ghi rõ phạm vi, có liên kết tới Order và lịch sử thanh toán; không ghi giả biến động ví để QR xuất hiện ở đó. |
| Màu thay đổi số dư chưa biểu đạt tăng/giảm | Cột `money_change` dùng cùng badge đỏ ở `transactions.php:131` | Tăng/giảm dựa số dư sau trừ trước, kèm dấu và nhãn. Đối chiếu lịch sử cũ trước khi chuẩn hóa, không tự sửa số tiền. |
| Nhật ký không phải audit tập trung | Commerce dùng bảng sự kiện riêng, bảo mật dùng bảng riêng | Thiết kế màn xem hợp nhất chỉ đọc hoặc các tab tách rõ; tránh sao chép trùng log thành giao dịch mới. |
| Output bảng cần rà escape nhất quán | `logs.php:136–141` xuất username, action, IP, device trực tiếp; dòng lọc đã escape nhưng bảng chưa đồng đều | Mã hóa HTML tại lúc render, kiểm thử chuỗi đặc biệt trên fixture. Đây là nhận xét source; chưa thử chèn payload vào production. |

### Các điểm vận hành / tương thích

| Điểm cần lưu ý | Kết luận hiện tại |
|---|---|
| Source local khác server | Lịch sử trên server đã dùng `search_filters.php`, bind tham số, xử lý ngày và phân trang; bản local còn phiên bản cũ. Không áp kết luận lỗi lọc từ local lên server. Chưa đồng bộ đè source trong lần rà này. |
| Nhiều nơi xem “đơn hàng” | Hosting/VPS history là dịch vụ đã lưu; Order là yêu cầu mua có trạng thái thanh toán; `tbl_invoices` là hóa đơn dịch vụ. Tên menu cần thống nhất để tránh đếm nhầm. |
| Thanh toán → Ngân hàng chưa gồm QR Order | Đây là giới hạn phạm vi trang hiện có, không phải bằng chứng webhook chưa nhận tiền. Dashboard mới và Order có số liệu riêng. |
| Menu và quyền chưa khớp hoàn toàn | Staff có `services.write` nên thấy nhóm dịch vụ, nhưng không có `system.view`; một số mục máy chủ/cấu hình sẽ từ chối sau khi bấm. Cần kiểm thử ma trận vai trò ở staging trước khi đổi menu. |
| Thiếu tài khoản tương ứng trong một log | Có 1 dòng `logs` không nối được với `users`; nên hiện “Tài khoản không còn tồn tại”, không xóa lịch sử. |
| Danh sách lớn có thể chậm | History cho chọn tới 10.000 dòng, mỗi dòng lại gọi `getRowUser`; cần cân nhắc giới hạn, JOIN và đo thời gian trên fixture lớn. Chưa đo benchmark production. |
| Chưa kiểm thử ghi dữ liệu mọi mục | Không gửi mail, gọi bot/provider, tạo/xóa tài khoản, sửa đơn hay cấp dịch vụ để chứng minh chức năng. Không báo “toàn bộ Cpanel chạy tốt” chỉ từ việc đọc source. |

### Độ phủ nhật ký đã truy vết

| Luồng | Nơi ghi / nơi nên xem | Mức xác minh |
|---|---|---|
| Đăng nhập tài khoản, Google | `logs`; `client/login.php:87,140`, `client/google.php:107,138` | Đọc source production. |
| Sửa avatar, hồ sơ, mật khẩu | `logs`; `updateavatar.php:151`, `updateinfo.php:182`, `updatepassword.php:74` | Đọc source production; không sửa hồ sơ thật. |
| Thao tác quản lý dịch vụ | `service_management.php:25` ghi `logs` theo actor | Đọc source production. Lỗi ghi log có thể được ghi ra error log sau khi thao tác đã hoàn tất; không bảo đảm tuyệt đối mọi thao tác đều có dòng lịch sử. |
| Nạp ví / admin cộng ví | `sepay_payment.php:66,104`, `account_wallet.php:31`: `invoices` và `log_balance` | Đọc source production và đếm database; không phát sinh khoản nạp. |
| Thanh toán Order bằng ví | `commerce_payment.php:157`: `log_balance`, Payment và audit | Đọc source production; có kiểm thử hồi quy trong database tạm. |
| Thanh toán QR trực tiếp | Payment, sự kiện/audit trong `commerce_payment.php:108,117` | Không cộng ví nên không cần dòng `log_balance`. Đã đối chiếu khoản 78.000đ bằng truy vấn chỉ đọc. |
| Tạo/duyệt/cấp Order | `commerce.php:298,312`, `commerce_fulfillment.php:34`: `commerce_order_events` | Không tự nhập chung vào `logs`. |
| Cảnh báo bảo mật/thiết bị | `security_alerts.php:61,115`: `account_security_events` | Có dữ liệu riêng cho chính tài khoản; không được suy ra thiếu nhật ký chỉ vì Cpanel `logs` không liệt kê bảng này. |

## 4. Việc đã cập nhật và cách nghiệm thu

### Đã phát hành theo quyền được duyệt trước đó

Release `finance-dashboard-20261201-14b7e5d5`, 9 file runtime, không commit/push, không migration, không restart dịch vụ.

Phân biệt rõ:

1. Tiền ghi nhận vào = nạp/bổ sung ví + QR Order thành công; không cộng thanh toán bằng ví lần nữa.
2. Order đếm theo đơn, không đếm từng lần thử trả tiền/hóa đơn; có nhóm đặt cọc, chờ, hết hạn, đối soát, hủy, hoàn.
3. Dashboard cập nhật mỗi 15 giây khi tab đang mở; lỗi đọc giữ số cũ và báo chưa cập nhật. Đây là polling, không phải cam kết realtime tức thì.
4. Tháng doanh thu tiền dựa thời điểm thanh toán; số Order theo thời điểm tạo. Hoàn tiền đã xác nhận hiển thị riêng; tổng tiền vào chưa trừ hoàn.
5. 18 gói VPS và 6 gói Hosting vẫn `out_of_stock`; không thay tiền, đơn, người dùng, Google/ticket hay các worker đã có.

Kết quả: 155/155 kiểm tra tích hợp; 19/19 kiểm tra riêng báo cáo; bộ presentation-dataset hiện có đạt. Browser fixture kiểm sáng/tối ở 320/390/768/1440px, đổi tháng không thay document, tự cập nhật, giữ số cũ khi lỗi và render tên như văn bản. Kiểm tra server: route public 200, API tài chính từ chối khách chưa đăng nhập 401, helper báo cáo đọc được schema thực tế và đối chiếu đúng tổng QR. Chưa xem trực tiếp dashboard production bằng phiên đăng nhập admin trong đợt này.

### Lộ trình kiểm tra cho em

1. Vào Tổng quan, chọn tháng 12/2026: QR mua trực tiếp có 78.000đ tại thời điểm kiểm tra; không nhầm với nạp ví 0đ trong tháng đó. Số có thể thay đổi khi có giao dịch mới.
2. Vào Lịch sử → Nhật ký hoạt động, bấm Xóa lọc, tìm một tài khoản khách theo ID/username. Không dùng tên hiển thị thay username nếu bộ lọc ghi username.
3. Vào Biến động số dư, tìm cùng tài khoản: chỉ kỳ vọng có dòng khi ví đã thay đổi. QR mua trực tiếp xem ở Đơn hàng dịch vụ.
4. Mở Order đã trả tiền: đối chiếu riêng thanh toán, xử lý đơn và cấp dịch vụ; không bấm cấp lại, hoàn tiền hay xác nhận tiền để “test giao diện”.
5. Kiểm tra các trang khác bằng tài khoản Admin/Staff trên staging trước khi nghiệm thu các nút sửa/xóa; ghi màn hình cụ thể bị lỗi. Đợt audit này chưa tự triển khai các đề xuất sửa thêm.

## 5. Nguồn và giới hạn

Source local nền: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`, HEAD `6f1c7fe432eb3480105cb7160616d11a4d370722`, đang có thay đổi chưa commit. Source production đọc từ `C:/Sites/VynxCloud`, không suy phiên bản chỉ từ tên thư mục hoặc HEAD local.

Bằng chứng riêng tư: `C:/Users/Meow/.codex/private/vynx-finance-stats-check-20261201/cpanel-audit-evidence.json` và thư mục `production-source/`. Mốc line trong tài liệu là snapshot production lúc kiểm tra; không mặc định line trong bản local cũ trùng nhau. Không đưa snapshot source nội bộ vào gói kiến thức khách hàng/bot.

Backup release trên server: `C:/Sites/VynxCloud-secrets/releases/finance-dashboard-20261201-14b7e5d5/backup`. Hai file route được chèn duy nhất route thống kê lên baseline server, giữ các route riêng có sẵn; không deploy các thay đổi bot chỉ có ở local.

Không bảo đảm hoạt động đầu-cuối của tất cả module từ audit source. Các hành vi cần provider, mail, quyền Staff, modal trên thiết bị thật và trạng thái trống phải có đợt nghiệm thu staging riêng. Không có kết luận mất tiền, thiếu tiền hoặc đã cấp máy thật chỉ từ số thống kê.
