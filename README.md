# VynxCloud

**Nền tảng thương mại dịch vụ VPS và Hosting, quản lý vận hành và trợ lý Meow-AI.**

> **Đề tài** — Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

VynxCloud gồm Landing công khai, Console khách hàng và Admin Dashboard. Website quản lý tài khoản, catalog, đơn hàng, ví, thanh toán, dịch vụ, email và hỗ trợ; Meow-AI bổ sung tư vấn, hướng dẫn và báo cáo có kiểm soát quyền. **Phạm vi Commerce hiện tại chỉ VPS và Hosting.** Domain nhập khi mua Hosting là domain khách đã sở hữu để kết nối dịch vụ; không có sản phẩm đăng ký/bán Domain riêng.

| Thông tin | Giá trị |
| --- | --- |
| Website | [vynxcloud.me](https://vynxcloud.me) |
| Source website | [EmBeHocCode/vynx](https://github.com/EmBeHocCode/vynx) |
| Source trợ lý | [Meow-AI](https://github.com/EmBeHocCode/Meow-AI) và [Bot-MeowBibi](https://github.com/EmBeHocCode/Bot-MeowBibi) |
| Cập nhật README | **15/12/2026, UTC+07**: hỏi báo cáo VPS/Hosting trong chat quản trị; giữ nguyên phạm vi thương mại và nguồn cung đã mô tả ngày 13/12. |
| Baseline source đã đối chiếu | `2c1911c530d22ca272bce4ea601057b50088fc48` của repository website |
| Backend / database | PHP page/controller/service, MySQLi, MariaDB/InnoDB |
| Triển khai đã ghi nhận | Website, DB và API MeowBibi cùng trên máy chủ Azure. Chat nhanh, ticket và cPanel dùng API nội bộ; báo cáo trong chat được tính ngay trong PHP. |

<a id="pham-vi-catalog-nguon-cung"></a>
<a id="pham-vi-do-an-thuong-mai"></a>
### Phạm vi đồ án và mức độ sẵn sàng thương mại

**VynxCloud hiện được xây dựng và nghiệm thu trong phạm vi đồ án.** Website có
các luồng thương mại điện tử và quản lý dịch vụ, nhưng việc phần mềm chạy được
không đồng nghĩa dự án đã có nguồn tài nguyên để bán ra thị trường. Theo xác
nhận của chủ dự án ngày 13/12/2026, dự án **chưa có nguồn cung thương mại được
xác minh để cam kết cấp VPS/Hosting cho khách hàng bên ngoài**. Giới hạn này áp
dụng cho cách trình bày toàn hệ thống, không chỉ riêng ba gói NAT mới.

#### 1. Đồ án giải quyết vấn đề gì?

Đồ án xây dựng một nơi để người học có thể tìm hiểu cấu hình VPS/Hosting,
so sánh chi phí, tạo yêu cầu mua, theo dõi quá trình xử lý và nhận hỗ trợ.
Đối tượng hướng tới là học sinh, sinh viên và nhóm dự án nhỏ có ngân sách hạn
chế, cần môi trường học tập, làm bài lab, dựng website hoặc triển khai ứng dụng.
Đây là **đối tượng phục vụ dự kiến**, không phải khẳng định đã có khách hàng trả tiền.

Phần quản trị giúp người vận hành quản lý danh mục, đơn, giao dịch, hồ sơ dịch
vụ và yêu cầu hỗ trợ theo quyền. Trợ lý thông minh bổ sung tư vấn, hướng dẫn,
trao đổi hỗ trợ và đọc thông tin/báo cáo trong phạm vi được cấp quyền; không
thay thế toàn bộ người quản trị hoặc được tự quyết mọi thao tác nhạy cảm.

Phạm vi xây dựng là **phần mềm thương mại và quản lý vận hành dịch vụ**.
Đồ án không tự xây dựng một trung tâm dữ liệu, không phát triển hypervisor và
không chứng minh khả năng cung cấp tài nguyên chỉ bằng cách tạo bản ghi trong DB.

#### 2. Điểm nào của hệ thống là thương mại điện tử?

Sản phẩm dự kiến kinh doanh là **quyền sử dụng dịch vụ VPS/Hosting theo cấu hình
và chu kỳ**, không phải hàng hóa giao nhận tại kho. Luồng phần mềm bao gồm:

1. **Giới thiệu và lựa chọn dịch vụ:** catalog có tên gói, CPU/RAM/lưu trữ, giá,
   chu kỳ và điều kiện sử dụng để người xem tìm hiểu trước khi chọn.
2. **Báo giá và tạo đơn:** backend kiểm tra lựa chọn, giá và khả năng nhận đơn;
   lưu Order cùng cấu hình/giá tại thời điểm đặt, thay vì chỉ có form liên hệ.
3. **Ghi nhận thanh toán:** phân biệt nạp ví với trả cho một đơn; quản lý phương
   thức, số tiền và trạng thái Payment theo môi trường/cấu hình được phép.
4. **Xử lý sau thanh toán:** có luồng Fulfillment để theo dõi yêu cầu cấp dịch
   vụ, kết quả xử lý, trường hợp cần đối soát và hồ sơ dịch vụ được ghi nhận.
5. **Quản lý và hỗ trợ sau giao dịch:** người dùng xem lịch sử, dịch vụ và thời
   hạn; người vận hành xử lý theo quyền, theo dõi báo cáo và tiếp nhận hỗ trợ.

Những chức năng này là cơ sở **chứng minh luồng thương mại điện tử về mặt kỹ
thuật của đồ án**. Chưa có nguồn cung hoặc chưa có doanh thu không làm mất đi
phần mềm đã xây dựng, nhưng cũng không cho phép gọi các ca kiểm thử là giao
dịch kinh doanh với khách hàng hoặc coi hệ thống đã sẵn sàng mở bán. Đây không
phải xác nhận hệ thống đã hoàn tất mọi điều kiện kinh doanh hay nghĩa vụ pháp lý.

#### 3. Chưa có nguồn cung thì các sản phẩm hiện đang là gì?

**Catalog là danh mục cấu hình dịch vụ được giới thiệu trong ứng dụng; không
phải bằng chứng về kho tài nguyên sẵn cấp.** Một gói được hiển thị với CPU, RAM,
SSD và giá cho biết ứng dụng đang mô tả lựa chọn nào. Nó chưa xác nhận có máy
chủ tương ứng, có đối tác nhận cấp, có giá đầu vào hoặc có thời gian bàn giao.

| Nhóm sản phẩm | Hiện được dùng để làm gì? | Không được suy ra điều gì? |
| --- | --- | --- |
| Các gói VPS/Hosting đã có | Giới thiệu cấu hình và nghiệm thu luồng chọn gói, tạo đơn, ghi nhận thanh toán, xử lý cấp phát, quản lý hồ sơ dịch vụ và hỗ trợ theo cấu hình | Không suy ra nguồn hàng sẵn có hoặc tài nguyên đã được bàn giao cho khách bên ngoài |
| Ba gói NAT dự kiến | Giới thiệu cấu hình và giá dự kiến, trạng thái chưa mở bán; tách khỏi catalog đặt hàng | Không nhận đơn, tiền hoặc cọc; không cam kết cổng mạng, hệ điều hành hay khả năng kết nối chưa xác minh |
| Các bản ghi dịch vụ trong DB | Lưu kết quả nghiệp vụ để ứng dụng hiển thị và quản lý theo chủ sở hữu, trạng thái, thời hạn | Số bản ghi không chứng minh số máy chủ đang chạy hoặc số dịch vụ thương mại đã giao |

Các trường hợp nghiệm thu dùng môi trường và dữ liệu được kiểm soát. Nếu adapter
nội bộ tạo hồ sơ dịch vụ trong DB, kết quả đó chứng minh được bước xử lý/lưu dữ
liệu của ứng dụng, **không chứng minh đã tạo được VPS có thể SSH/RDP hoặc tài
khoản Hosting sử dụng được ở một nguồn cấp bên ngoài**. Việc bàn giao dịch vụ
phải có kiểm tra độc lập tại đúng nguồn cấp và thông tin kết nối được phép sử dụng.

#### 4. Hệ thống đang hoạt động đến đâu?

Cần phân biệt ba lớp trạng thái sau khi xem demo hoặc báo cáo:

| Lớp trạng thái | Có thể kiểm tra bằng gì? | Giới hạn của kết luận |
| --- | --- | --- |
| Website và trợ lý được triển khai | Truy cập trang, kiểm tra phiên/quyền, giao diện, API, tác vụ và các bản phát hành có bằng chứng | Online chỉ cho biết phần mềm có thể được truy cập, không chứng minh có hàng để bán hoặc mọi tính năng đều đã nghiệm thu |
| Quy trình nghiệp vụ của ứng dụng | Ca kiểm thử có đầu vào, thao tác, kết quả và trạng thái/lịch sử ghi nhận; đối chiếu đúng module và môi trường | Không lấy một ca đạt để khẳng định toàn bộ hệ thống hoặc tích hợp bên ngoài đều đạt |
| Cấp dịch vụ thương mại đầu cuối | Nguồn cấp đã xác minh, kết quả cấp phát, kết nối sử dụng được và kiểm tra vòng đời của dịch vụ | Chưa được coi là hoàn thành khi chưa có nguồn cung và nghiệm thu bàn giao |

**Thanh toán và cấp tài nguyên là hai việc khác nhau.** `Paid` xác nhận kết quả
ghi nhận thanh toán của ứng dụng; không tự xác nhận đã có máy chủ. Trạng thái
hoàn tất trong DB cũng cần được đối chiếu với kết quả bàn giao ở nguồn cấp.
Bot không được báo đã tạo, khởi động, sửa hoặc bàn giao dịch vụ chỉ vì đã trả
lời trong chat; phải có thao tác được phép và kết quả xác minh tương ứng.

**Tài liệu này không tự khóa bán hoặc đổi môi trường thanh toán.** Các gói cũ,
đơn/dịch vụ đã có và cấu hình thanh toán được giữ nguyên trong đợt bổ sung NAT.
Một số luồng đang có vẫn có thể trừ số dư nghiệp vụ, ghi Payment/invoice hoặc
tạo QR khi đủ điều kiện. Chưa có nhà cung cấp không tự biến kênh thanh toán thành
sandbox. Chỉ ba gói NAT mới được tách khỏi luồng đặt hàng; không khẳng định mọi
gói cũ đã chặn thu tiền nếu chưa kiểm tra và triển khai biện pháp đó riêng.

#### 5. Điều kiện mở bán và cách trình bày khi bảo vệ

Trước khi chuyển sang vận hành thương mại, cần nghiệm thu riêng:

1. **Nguồn cung:** đối tác hoặc hạ tầng, quyền cung cấp dịch vụ, cấu hình và khả
   năng cấp tài nguyên có thể kiểm tra; không chỉ có một URL/API trong source.
2. **Sản phẩm và giá:** cấu hình thực sự cung cấp được, chi phí đầu vào, giá bán,
   chu kỳ, tài nguyên còn khả dụng và giới hạn sử dụng của từng gói.
3. **Bàn giao và vòng đời:** cấp phát, thông tin kết nối, gia hạn, nâng cấp,
   tạm ngừng, hết hạn và xử lý lỗi theo những thao tác gói đó hỗ trợ.
4. **Tiền và rủi ro:** môi trường thanh toán phù hợp, đối soát, trường hợp đã thu
   nhưng chưa cấp được, yêu cầu trùng, kết quả chưa rõ và quy trình hoàn tiền.
5. **Vận hành:** phạm vi hỗ trợ, thông báo cho khách, giám sát, bảo vệ dữ liệu,
   sao lưu/khôi phục và các yêu cầu kinh doanh liên quan trước khi mở cho khách.

**Cách giải thích ngắn gọn với giảng viên:**

> Đồ án của nhóm xây dựng một nền tảng thương mại điện tử cho dịch vụ VPS/Hosting,
> hướng tới người học có ngân sách hạn chế. Hệ thống triển khai các luồng từ
> giới thiệu cấu hình, báo giá, tạo đơn, ghi nhận thanh toán đến quản lý dịch vụ
> và hỗ trợ bằng trợ lý thông minh. Hiện nhóm nghiệm thu các chức năng trong
> phạm vi đồ án và môi trường được kiểm soát, chưa có nguồn cung thương mại được
> xác minh để cam kết cấp tài nguyên cho khách hàng. Vì vậy, kết quả trình bày là
> phần mềm và các luồng nghiệp vụ đã kiểm thử, không phải tuyên bố đã vận hành
> một đơn vị bán VPS/Hosting thương mại. Kết nối nguồn cấp và nghiệm thu bàn giao
> đầu cuối là bước tiếp theo trước khi mở bán.

Khi bảo vệ, mỗi chức năng nên đi kèm **một tình huống kiểm thử, kết quả quan sát
được và giới hạn của bằng chứng đó**. Không tự nhận đã có nguồn hàng, doanh thu,
khách hàng thương mại hoặc đã hoàn tất tích hợp chỉ vì có màn hình hay dữ liệu.

### Danh mục VPS NAT chưa mở bán

**Đã triển khai ngày 13/12/2026, UTC+07.** Trang chủ và Console công khai đã được
đối chiếu trực tiếp: đủ ba gói, đúng cấu hình/giá dự kiến và không có thao tác mua
hoặc đặt cọc. Kiểm tra giao diện sáng/tối trên desktop/mobile đạt; phần cPanel
được đối chiếu source triển khai và kiểm thử giao diện cách ly, chưa nghiệm thu
lại bằng tài khoản quản trị thật trong đợt này.

Ba gói **Cheap NAT 1/2/3** được giới thiệu riêng ở Landing, Console mục VPS
và cPanel quản lý gói. Cấu hình và **giá dự kiến**, chưa phải báo giá có thể thanh toán:

| Gói | vCPU | RAM | SSD | Giá dự kiến/tháng |
| --- | ---: | ---: | ---: | ---: |
| Cheap NAT 1 | 1 | 512 MB | 15 GB | 19.000đ |
| Cheap NAT 2 | 1 | 1 GB | 15 GB | 29.000đ |
| Cheap NAT 3 | 2 | 2 GB | 20 GB | 59.000đ |

Dữ liệu nằm tại [catalog dự kiến](backend/catalog/upcoming-vps.json), được
[helper kiểm tra](backend/services/upcoming_vps.php) và dùng chung bởi
[component hiển thị](frontend/components/upcoming-vps.php). Đây là danh mục công bố
dự kiến theo cấu hình tham khảo, **chưa có nhà cung cấp hay tài nguyên được xác minh**.
Không tạo hàng trong bảng gói đang bán, không có Product ID/Provider ID, không
đưa vào giỏ hàng, nhận cọc, thu tiền hay cấp VPS. SKU dạng `planned-nat-*` không
được chấp nhận ở các trường mã sản phẩm/đơn hàng dạng số. Gói và dịch vụ hiện có
không thay đổi. Đồng bộ API hoặc bật hiển thị gói cũ không tự mở bán các gói này.

NAT dự kiến dùng chung IPv4; chưa công bố cổng chuyển tiếp, băng thông, hệ điều hành,
khả năng SSH/RDP hoặc ngày cấp dịch vụ. Trước khi bán phải có nguồn cấp, ánh xạ
cổng và giá được xác minh, sau đó tích hợp riêng vào catalog checkout và kiểm thử
thanh toán/cấp phát. Không chỉ đổi nhãn `coming_soon` thành `available`: helper
hiện tại chủ động từ chối mọi trạng thái ngoài `coming_soon`.

Kiểm tra source độc lập: `php -n tests/upcoming-vps.php` và
`php -n tests/upcoming-vps-release.php`. [Manifest triển khai tám file](deploy/releases/20261213-upcoming-vps/manifest.json)
giữ nguyên các phụ thuộc của worker ticket và tác vụ kiểm tra 24 giờ; kho hướng
dẫn vẫn 133 tham chiếu/35 bản ghi, chỉ cập nhật một tham chiếu giao diện quản lý gói.
Kiểm thử source không gọi DB, provider hay thu tiền; public HTTP/UI được kiểm tra
riêng sau deploy. Catalog dự kiến chưa tham gia bản xuất catalog tự động của bot,
không được diễn giải là hàng sẵn bán.

<a id="cpanel-p4"></a>
### Chat quản trị: khách hàng, đơn hàng và dịch vụ (15/12/2026)

**Đã triển khai P4 ở chế độ theo vai trò.** Trong phòng riêng, người có quyền có thể hỏi liên tiếp bằng tiếng Việt. [Bộ điều phối](backend/services/meow_ai.php) gọi [công cụ tra cứu](backend/services/cpanel-agent.php) hoặc [báo cáo chi tiết](backend/services/cpanel-insights.php). Đây là luồng đọc: không tạo đơn, xác nhận thu tiền, gia hạn hay thay đổi dịch vụ.

#### Thử một cuộc hội thoại

| Lượt hỏi trong cùng phòng | Kết quả cần kiểm tra |
| --- | --- |
| Tháng 11/2026 có bao nhiêu khách mới? | Đếm tài khoản khách còn trong hệ thống có ngày tạo hợp lệ trong tháng, không tính quản trị, nhân viên hay bot. Đây không phải số người duy nhất hay bằng chứng về kênh đăng ký. |
| Trong số đó ai đã mua VPS rồi? | Vẫn xét nhóm đăng ký tháng 11, lọc người đã có đơn VPS thanh toán đến lúc đọc. Không bắt buộc đơn được tạo hay trả tiền ngay trong tháng 11. Danh sách tối đa 10 dòng. |
| Còn những người chưa mua thì sao? | So lại cùng nhóm và sản phẩm. Nếu không đủ căn cứ xác định bộ lọc, bot cần hỏi lại. |
| Tháng này bán được tổng cộng bao nhiêu đơn? | Chuyển từ đếm khách sang đếm đơn đã thanh toán theo **tháng tạo đơn**. Một giỏ có cả VPS và Hosting chỉ tính một đơn trong tổng chung. |
| Hiện có cảnh báo nào? | Phân biệt kết quả lần kiểm tra gần nhất với cảnh báo được tính lại lúc hỏi. Đơn đã trả chưa hoàn tất ở màn hình giám sát có thể thuộc kỳ trước. |

#### Đối chiếu với giao diện

| Hỏi thử | Đối chiếu trong bảng VPS và Hosting |
| --- | --- |
| Có bao nhiêu VPS đang hoạt động? | **So sánh**: toàn bộ dịch vụ đã mua, đang hoạt động theo hồ sơ, sắp hết hạn trong 7 ngày, hết hạn, cần chú ý và đã đóng. Sắp hết hạn là một phần của đang hoạt động. |
| Gói Hosting nào bán chạy nhất? | **Gói**: tối đa 5 gói, số lượng đã thanh toán, số đơn đã trả và tỷ trọng theo số lượng. |
| Doanh số VPS tháng trước? | **Đơn hàng**: đơn tạo trong kỳ, số đã thanh toán, giá trị dòng sản phẩm, số lượng, lượt bàn giao ghi nhận. Có thể nêu tháng bằng `11/2026`, `11-2026`, `2026-11` hoặc “tháng 11 năm 2026”. |
| So với các tháng trước thì tăng hay giảm đấy? | **Xu hướng**: nếu không nêu số tháng, so tháng hiện tại với 3 tháng trước. Có thể yêu cầu từ 1 đến 12 tháng, so hai tháng cụ thể, xem quý hoặc năm. Khi có kỳ đang diễn ra, đối chiếu cùng lượng thời gian đã qua, giới hạn theo kỳ ngắn nhất. |
| 24h qua có gì bất thường không? | **Cần kiểm tra**: lần kiểm tra gần nhất, số nhóm cảnh báo chung, mốc tiếp theo và tình trạng hiện tại, kể cả đơn đã trả chưa ghi nhận hoàn tất từ các kỳ trước. |

**Cách hiểu:** 24 giờ là khoảng cách giữa hai lần kiểm tra, không phải lịch sử mọi phát sinh trong 24 giờ trượt. Đơn tính theo thời điểm tạo qua giỏ hàng, trạng thái thanh toán tại lúc đọc; một đơn hỗn hợp có thể xuất hiện ở cả hai nhóm. Giá trị sản phẩm không phải lợi nhuận hoặc tiền ngân hàng thực nhận. Chưa ghi nhận hoàn tất không chứng minh máy chưa được cấp. Nếu không đọc được dữ liệu, bot nói rõ thay vì tự điền 0.

#### Quyền và dữ liệu chuyển cho AI

- Chế độ `roles` kiểm tra `admin`, `sp_admin` hoặc `staff` đang hoạt động, phiên và chủ phòng. P4 yêu cầu đủ `admin.access`, `ai.chat`, `dashboard.view`, `finance.view`, `orders.view` và `users.view`. Không phải cứ là nhân viên thì đọc được. Cấu hình cũ chỉ cấp cho `meowadmin` không tự mở rộng.
- Trong 24 tin đã gửi gần nhất, chỉ lấy tối đa 4 bộ lọc báo cáo hợp lệ của đúng phòng và chủ sở hữu. AI nhận câu hỏi cùng bộ lọc, số đếm trước đó để đề xuất công cụ. PHP kiểm tra tham số, quyền và chạy truy vấn định sẵn. Luôn đọc lại kết quả khi hỏi tiếp.
- Lượt diễn đạt P4 nhận số liệu tổng hợp đã kiểm tra. Tên tài khoản, ID trong danh sách và chi tiết cảnh báo do PHP ghép tại web, không đưa danh sách vào yêu cầu viết câu trả lời. Quyền được kiểm lại trước khi lưu. Báo cáo có dấu bảo vệ không được đưa vào lịch sử chat thông thường.
- Yêu cầu thiếu kỳ hoặc tham chiếu sai dẫn đến câu hỏi làm rõ, không tự mở danh sách. Lỗi quyền, nguồn hoặc kết nối không được coi là số 0. Báo cáo chi tiết, so sánh kỳ và xếp hạng vẫn do PHP tính riêng.

#### Kiểm tra lại từ source

```sh
php -n tests/cpanel-inline-dynamic.php
php -n -d extension=mbstring tests/cpanel-insights-dynamic.php
python tests/cpanel-agent-sql.py .
git apply --check --ignore-space-change deploy/releases/20261215-cpanel-chat/signed-bridge.patch
```

Hai bộ PHP dùng dữ liệu giả, gồm [hội thoại nối tiếp](tests/cpanel-chat-analytics.php) và [kiểm tra P4](tests/cpanel-agent.php). Nếu PHP không tìm thấy mbstring, chỉ rõ `extension_dir`. [Bài kiểm tra SQL](tests/cpanel-agent-sql.py) chạy MariaDB bootstrap trong thư mục tạm, tắt mạng. Có thể đặt `PHP_BIN` và `MARIADB_BIN` nếu không dùng XAMPP mặc định.

**Khi dựng bản tích hợp:** source mặc định giữ đường kết nối tương thích để kiểm thử. Lệnh cuối chỉ kiểm tra [bản vá kết nối có chữ ký](deploy/releases/20261215-cpanel-chat/signed-bridge.patch). Trên bản sao dùng để đóng gói, bỏ `--check` để áp dụng. Bản vá dùng khóa riêng ở thư mục `VynxCloud-secrets/cpanel` bên cạnh webroot thay cho đường dẫn riêng của máy triển khai. Cần cấu hình quyền, hạn mức và [API MeowBibi](https://github.com/EmBeHocCode/Bot-MeowBibi/tree/main/deploy/releases/cpanel-chat-20261215) tương ứng; khóa và cấu hình vận hành không nằm trong Git.

**Phạm vi nghiệm thu:** đã kiểm tra 55 tình huống gửi, 16 truy vấn MariaDB cách ly và mô phỏng kết nối cho cả ba vai trò. Chưa đối chiếu bản sửa cuối bằng phiên đăng nhập thật.

### Thống kê và kiểm tra vận hành ngày 13/12/2026

Đã triển khai [25 file ứng dụng](deploy/releases/20261213-cpanel-monitor/manifest.json),
xác minh kho hướng dẫn 133 pin và bật lịch kiểm tra vận hành. Lần chạy theo lịch đầu tiên
đã hoàn tất; thông báo chuông được đối chiếu bằng truy vấn chỉ đọc. Không thay đổi
worker ticket, quy tắc thanh toán, cấp dịch vụ hoặc quyền tài khoản trong đợt này.

- **Dịch vụ đã mua:** đếm mọi bản ghi VPS/Hosting, không lọc theo chế độ nguồn cấp;
  tách hoạt động theo dữ liệu, sắp hết hạn, hết hạn, cần chú ý và đã đóng.
- **Đơn hàng, xếp hạng và kỳ trước:** đọc tổng hợp từ DB; đơn trộn nhiều nguồn không
  bị cộng trùng trong cùng loại sản phẩm. Tên gói lấy từ snapshot đơn, không bịa tên hiện tại.
- **Kiểm tra mỗi 24 giờ:** phát hiện dịch vụ sắp/hết hạn, trạng thái cần kiểm tra và
  đơn đã thanh toán nhưng chưa ghi hoàn tất, kể cả đơn từ tháng cũ. Một nhịp lịch 5 phút
  chỉ kiểm tra đã đến hạn hay chưa; ngoài kỳ kiểm tra không truy vấn DB.
- **Cảnh báo có kiểm soát:** thông báo chung tối đa một lần cho kỳ kiểm tra; số liệu
  chi tiết phải qua quyền tài chính và phạm vi tài khoản hiện có khi mở cPanel.
  Không có dữ liệu thì báo chưa đọc được, không tự biến lỗi thành số 0.
- **Hiển thị:** dùng nhãn dịch vụ thống nhất trên cPanel, Console và cửa hàng;
  vẫn giữ cảnh báo thiếu thông tin kết nối và các giới hạn nghiệp vụ thực tế.

Tổng dịch vụ bao gồm luồng mua trước đây. Số đơn/giá trị trong báo cáo so sánh vẫn
theo kỳ tạo đơn Commerce; chưa gộp doanh số hóa đơn cũ vào chỉ tiêu đó. Giá trị dòng
hàng đã thanh toán không phải tiền ngân hàng thực nhận hoặc lợi nhuận. Trạng thái
và hạn dùng trong DB không phải phép đo uptime của máy chủ. Chưa có nguồn đủ tin cậy
để kết luận lượt xem/chuyển đổi hoặc xu hướng ticket đã bị xóa.

Kiểm tra source: `php -n tests/cpanel-monitor-release.php`. Kiểm thử SQL dùng dữ liệu
giả cách ly; đã kiểm tra formatter, quyền, trạng thái lịch chạy, rollback và UI
320/390/1440 px. Đây không phải nghiệm thu mọi trang bằng tài khoản khách thật.
Tác vụ không gọi model, không tự cấp lại VPS, thu tiền hoặc sửa trạng thái đơn hàng.

Source đã phát hành: website `816297a9` trên nhánh
[`codex/cpanel-dynamic-monitor-20261213`](https://github.com/EmBeHocCode/vynx/tree/codex/cpanel-dynamic-monitor-20261213),
gói tác vụ tại Bot-MeowBibi `1e65c6a` trên `main`. Nhánh website chưa được merge vào
`main`; không lấy README hoặc HEAD của nhánh khác làm bằng chứng toàn source đã deploy.
Xem [cơ chế và cách kiểm tra](#kiem-tra-van-hanh-24h) để phân biệt báo cáo hiện tại,
kết quả kiểm tra theo lịch và phạm vi chưa có dữ liệu.

### Cập nhật ticket và cPanel ngày 12/12/2026

Đã triển khai và xác minh **18 file ứng dụng**, worker ticket mới và giao diện tương ứng.
Chỉ phạm vi trong [manifest phát hành](deploy/releases/20261212-ticket-service/manifest.json)
được khẳng định khớp bản chạy; không suy ra toàn bộ repository đã đồng bộ với server.
Tám file phụ thuộc được chuẩn hóa xuống dòng để khớp hash của 15 tham chiếu worker;
không đổi nội dung nghiệp vụ của các file phụ thuộc này.
Không đổi quyền tài khoản, provider, khóa API hay hạn mức AI trong đợt này.

| Thành phần | Hành vi và giới hạn |
| --- | --- |
| Hỗ trợ ticket | Bot hướng dẫn trong catalog nghiệp vụ; gặp trường hợp vượt phạm vi thì chuyển sang chờ người hỗ trợ. Không tự nhận đã sửa VPS hoặc xử lý thanh toán. |
| Người hỗ trợ tiếp nhận | Nhân viên phải đủ quyền và có trạng thái online. Nhắc tối đa năm lần trong 30 giây; tiếp nhận có khóa độc quyền, bot ngừng trả lời khi người thật nắm vụ việc. |
| Xác nhận hoàn tất | Nhân viên đề nghị khách xác nhận; khách có thể yêu cầu hỗ trợ tiếp. Xóa vĩnh viễn cần chủ ticket xác nhận rõ, token và revision còn hiệu lực, đúng lượt trả lời mới nhất. |
| Xóa có giới hạn | Chỉ ticket đã được xác nhận cùng các dữ liệu phụ thuộc đã kiểm tra. Không xóa user, đơn hàng hay thanh toán; giữ dữ liệu hạn mức tối thiểu để không lách quota bằng xóa ticket. Không quét xóa ticket cũ hàng loạt. |
| cPanel VPS/Hosting | Trong phòng chat quản trị được phép, nút “So sánh VPS và Hosting” mở các tab So sánh, Gói, Tháng trước và Cần kiểm tra. Giữ giới hạn tài khoản được chọn và quyền tài chính hiện có. |

```mermaid
stateDiagram-v2
    [*] --> Bot
    Bot --> ChoNhanVien: Vuot pham vi ho tro
    ChoNhanVien --> NhanVien: Tiep nhan doc quyen
    NhanVien --> ChoKhach: De nghi xac nhan hoan tat
    ChoKhach --> NhanVien: Con can ho tro
    ChoKhach --> XoaTicket: Chu ticket xac nhan xoa hop le
    XoaTicket --> [*]
```

Số liệu cPanel tách **đơn được tạo, đã trả tiền và đã ghi nhận bàn giao**.
Ở bản 12/12, số liệu còn tách theo nguồn; bản 13/12 phía trên đã thay bằng tổng hợp
không lọc chế độ nguồn cấp. Giá trị dòng hàng đã thanh toán
không phải tiền ngân hàng thực nhận, lợi nhuận hoặc doanh thu đã trừ hoàn tiền.
So sánh tháng trước dùng thời lượng tương đương; chưa có dữ liệu thì báo thiếu,
không biến thành số không. Chưa có chỉ số lượt xem/chuyển đổi hay xu hướng tăng ticket
đủ bằng chứng. Báo cáo này không được đưa vào model hoặc lịch sử hội thoại.

**Kiểm thử thủ công bằng ticket giả:**

1. Tạo ticket mới ở Console, hỏi một câu trong phạm vi hỗ trợ và kiểm tra giao diện trạng thái.
2. Yêu cầu người hỗ trợ; dùng nhân viên đủ quyền đang online để nhận ticket. Kiểm tra thông báo ngừng và bot không chen vào.
3. Nhân viên đề nghị hoàn tất; phía khách chọn tiếp tục để kiểm tra ticket quay lại luồng hỗ trợ.
4. Chỉ trên ticket giả không cần giữ: chọn “Đã xong, xóa ticket”, đọc hộp xác nhận rồi xác nhận. Không dùng bước này cho ticket thật còn cần đối soát.
5. Dùng tài khoản cPanel được phép, mở phòng chat và nút “So sánh VPS và Hosting”; đổi các tab, đối chiếu tổng dịch vụ đã mua và mở phần “Kiểm tra 24 giờ” để xem mốc gần nhất/kế tiếp.

Đã có kiểm thử SQL/HTTP/browser cách ly, bằng chứng PHP đúng phiên bản,
kiểm tra hash/quyền file thực tế, biên nhận kho hướng dẫn và lượt worker chạy tự nhiên sau bật.
Trang chủ, đăng nhập và bốn tài nguyên UI trả HTTP 200. Đây **chưa phải**
nghiệm thu hội thoại end-to-end trên tài khoản khách thật; đợt triển khai không phát sinh
lượt gọi model thử hoặc xóa ticket khách. Các số đếm kiểm thử có giao nhau, không cộng thành tổng.
Kiểm tra source đã checkout: `php -n tests/ticket-service-release.php`; lệnh này không chạy migration hoặc truy cập DB.
Mã tương thích giữ quyền NTFS nằm tại `deploy/releases/20261212-ticket-service/ntfs/`.
Kiểm thử của công cụ chỉ tạo file giả, không tự cài source hoặc chạy migration.
Ca group SYSTEM cần quyền sẵn có của tài khoản chạy; không tự bật privilege hay đổi policy máy.

### Đọc trạng thái dự án

| Nhãn trong tài liệu | Bằng chứng và giới hạn |
| --- | --- |
| **Có trong source** | Route, handler, schema hoặc kiểm soát đã tìm thấy ở baseline trên. Trạng thái cờ, quyền tích hợp và lịch chạy còn tùy môi trường. |
| **Fixture / Sandbox** | Dữ liệu giả hoặc môi trường thử có phạm vi. Thanh toán Sandbox và adapter mô phỏng không cấp tài nguyên thật. |
| **Đã triển khai theo hồ sơ** | **15/12/2026**: hỏi báo cáo qua chat quản trị; 13/12 cho 25 file thống kê/hiển thị, tác vụ kiểm tra 24 giờ và bản tám file catalog NAT dự kiến; 12/12 cho luồng ticket. Không phải audit lại toàn website, hạ tầng hoặc mọi tài khoản. |
| **Legacy / còn mở** | Đường tương thích, module chưa nghiệm thu đầy đủ hoặc vấn đề được theo dõi ở [hạn chế](#han-che). |

Release **24/11** ghi nhận mở Wallet, QR Order và luồng ghi nhận SePay cùng các phần Payment, Fulfillment, tồn hàng và preorder theo từng đợt. **01/12** ghi nhận các cập nhật hồ sơ, Google, dashboard, menu và chat. Bản công bố source **06/12** tách mã đồng bộ từ website, thay đổi UI và phần chưa phát hành. Bản triển khai ticket chuyên sâu **B13** diễn ra riêng ngày 06/12, có hậu kiểm lịch chạy và ba lượt hội thoại kiểm thử bằng dữ liệu giả. Tồn hàng, trạng thái thu mới và năng lực nhà cung cấp cần kiểm lại theo từng lần sử dụng. [Thanh toán 24/11](docs/VYNXCLOUD_PAYMENT_STABILITY_RELEASE_2026-11-24.md) · [Tổng hợp 01/12](notes/RELEASE_BATCH_2026-12-01.md) · [Công bố source 06/12](notes/releases/2026-12-06/README.md) · [Ticket B13](#ticket-b13)

[GitHub Deployments](https://github.com/EmBeHocCode/vynx/deployments) và [workflow ghi nhận deployment](https://github.com/EmBeHocCode/vynx/actions/workflows/record-deployment.yml) lưu các bản phát hành đã đối chiếu theo phạm vi. Việc push source và triển khai runtime là hai thao tác độc lập.

## Mục Lục

| Chủ đề | Chủ đề |
| --- | --- |
| [Phạm vi đồ án và mức độ sẵn sàng thương mại](#pham-vi-do-an-thuong-mai) | [Phạm vi sản phẩm và nguồn cung](#pham-vi-catalog-nguon-cung) |
| [1. Bài toán và phạm vi](#bai-toan) | [12. Dữ liệu và ERD](#database) |
| [2. Tính năng và hiện trạng](#tinh-nang) | [13. Route và API](#route-api) |
| [3. Kiến trúc tổng thể](#kien-truc) | [14. Frontend và motion](#frontend) |
| [4. Cấu trúc source](#source) | [15. Cài đặt local](#local) |
| [5. Đăng nhập và phiên](#auth) | [16. Cấu hình tích hợp](#cau-hinh) |
| [6. Vai trò và phân quyền](#rbac) | [17. Triển khai và vận hành](#van-hanh) |
| [7. Ví và thanh toán](#vi-thanh-toan) | [18. Kiểm thử](#kiem-thu) |
| [8. Commerce, đặt trước và cấp dịch vụ](#checkout) | [19. Hạn chế và ưu tiên](#han-che) |
| [9. Catalog và provider](#catalog) | [20. Báo cáo và demo](#bao-cao) |
| [10. Dashboard reseller](#dashboard) | [21. Tài liệu và thuật ngữ](#tai-lieu) |
| [11. Meow-AI và hỗ trợ](#meow-ai) | [Bảo mật và giới hạn bảo vệ](#bao-mat) |
| [Bản đồ từng trang](#ban-do-trang) | [Sơ đồ luồng nghiệp vụ](#so-do) |

<a id="bai-toan"></a>
## 1. Bài Toán Và Phạm Vi

Khách cần chọn cấu hình theo nhu cầu, theo dõi số dư, đơn và dịch vụ. Người vận hành cần quản lý catalog, duyệt/đối soát, hỗ trợ và hiểu kết quả kinh doanh. Trợ lý phải dùng đúng dữ liệu được phép, không biến lời chat thành bằng chứng thanh toán hoặc quyền quản trị.

Phần này mô tả bài toán và thiết kế. Để hiểu phần đã xây dựng, mục đích của
catalog khi chưa có nguồn cung và ranh giới giữa nghiệm thu đồ án với kinh doanh,
xem [phạm vi đồ án và mức độ sẵn sàng thương mại](#pham-vi-do-an-thuong-mai).

### Đối tượng và mục đích sử dụng

VynxCloud hướng tới học sinh THPT và sinh viên cao đẳng, đại học có ngân sách hạn chế. Các tình huống phù hợp gồm học Linux và quản trị máy chủ, dựng website môn học, thử môi trường lập trình, triển khai bài lab và chạy dự án cá nhân hoặc nhóm nhỏ. Người học có thể xem cấu hình, chu kỳ và giá tham khảo ngay từ catalog, tìm hiểu chi phí trước khi tạo đơn và chọn gói theo CPU, RAM, dung lượng đĩa hoặc nhu cầu Hosting. Điều kiện tài khoản, trạng thái gói và chính sách thanh toán được kiểm tra khi mua.

Chế độ đồ án phục vụ nghiệm thu các bước chọn gói, tạo đơn, ghi nhận thanh toán,
theo dõi cấp phát và hỗ trợ theo môi trường được cấu hình. Dữ liệu trình diễn và
trạng thái xử lý nội bộ cần được phân biệt với chứng cứ bàn giao tài nguyên;
adapter nội bộ không tự chuyển kênh thanh toán sang sandbox. Khi nguồn cấp đã
được xác minh và đủ điều kiện mở bán, VynxCloud có thể vận hành theo mô hình
reseller, quản lý giao dịch, hỗ trợ và dịch vụ khách hàng. Khả năng cấp tài
nguyên, giá và điều kiện sử dụng phải được nghiệm thu theo gói và nguồn cấp.

| Tác nhân | Hành trình |
| --- | --- |
| Khách chưa đăng nhập | Xem landing/chính sách/catalog trong Console, dùng hỗ trợ nhanh; đăng nhập khi vào chức năng riêng |
| Thành viên | Xác minh email, hoàn thiện họ tên/điện thoại → Server → VPS/Hosting còn hàng → Thanh toán → Order → Wallet hoặc QR → theo dõi cấp dịch vụ |
| Người vận hành | Theo dõi dashboard, dịch vụ, hóa đơn, đối soát, ticket và cấu hình theo role |
| Trợ lý | Giải thích, tư vấn có nguồn, hướng dẫn an toàn và đọc báo cáo được cấp quyền |

VPS và Hosting là hai nhóm sản phẩm của đợt Commerce. Cronjob còn source legacy nhưng không được đưa vào Cart/Orders mới. Diễn đàn, đánh giá và affiliate là module bổ trợ. Có source tích hợp không đồng nghĩa đã bật và nghiệm thu provider thật. Website là ứng dụng reseller thương mại/quản lý, không phải hypervisor hoặc nền tảng tự tạo hạ tầng cloud từ đầu.

<a id="so-do"></a>
### Hành trình khách và người vận hành

```mermaid
flowchart TD
    Guest["Khách vãng lai"] --> Explore["Landing, catalog, chính sách"]
    Guest --> Quick["Hỗ trợ nhanh"]
    Explore --> Login["Đăng nhập khi cần tài khoản"]
    Login --> Member["Console của thành viên"]
    Member --> Profile["Hồ sơ và xác minh email"]
    Profile --> Shop["VPS hoặc Hosting, báo giá backend"]
    Shop --> Order["Order và lựa chọn Ví hoặc QR"]
    Order --> Track["Theo dõi tiền và cấp dịch vụ"]
    Track --> Owned["Dịch vụ và lịch sử chính chủ"]
    Member --> Ticket["Ticket và thông báo"]
    Staff["Nhân viên, SP-Admin hoặc Admin"] --> Panel["Cpanel kiểm quyền"]
    Panel --> Ops["Catalog, hỗ trợ, đối soát theo quyền"]
    Ticket --> Ops
```

Xem thêm [luồng đăng nhập](#auth), [Order và cấp dịch vụ](#checkout), [luồng trợ lý](#meow-ai), [ERD](#database) và [topology vận hành](#van-hanh).

<a id="tinh-nang"></a>
## 2. Tính Năng Và Hiện Trạng

| Nhóm | Chức năng trong source | Điều kiện / ranh giới |
| --- | --- | --- |
| Landing | Hero, danh mục/lợi ích, sản phẩm/giá, use case, đánh giá, FAQ, chính sách, CTA/footer, sáng/tối | Ảnh Console nằm trong phần giới thiệu; không còn block showcase riêng đã được yêu cầu bỏ |
| Auth | Mật khẩu, session thiết bị, remember-me, khôi phục username/mật khẩu bằng mã email, 2FA, Google | Mã email khác TOTP; không tự tắt 2FA khi reset mật khẩu |
| Hồ sơ | Họ tên, email, điện thoại, CCCD tùy chọn, địa chỉ tùy chọn, avatar/frame, công khai/riêng tư; xác nhận qua email hiện tại | Mua cần email đã xác minh; thay email làm mất dấu xác minh cũ, phải xác minh địa chỉ mới |
| Ví | QR nạp ngân hàng, polling, lịch sử, callback/settlement | Nạp vào ví khác mua dịch vụ và khác doanh số |
| VPS | Catalog, chu kỳ/OS/addon, mua trực tiếp, gia hạn/nâng cấp/action theo module | Coupon còn ở workflow VPS cũ, không áp vào mua trực tiếp mới; demo không có SSH/RDP |
| Đặt hàng / Orders | Mua trực tiếp, bản nháp báo giá nội bộ, giá/supply backend, quote hash, request key, snapshot; giữ API giỏ cũ | Không giữ tài nguyên; unknown chặn checkout; `/customer/cart` chuyển sang Orders |
| Payment / Fulfillment | Trạng thái độc lập, ví/QR, worker theo unit, Review, hoàn theo phương thức gốc | Release đã mở thanh toán. Gói hết hàng chặn mua ngay. Đặt trước vẫn có thể nhận cọc khi offer được duyệt, đang mở và còn ETA hợp lệ. Cấp dịch vụ live phụ thuộc nghiệm thu provider và nguồn hàng. |
| Đặt trước | Offer/ETA, cọc 50%, báo có hàng, trả còn lại, hủy quá hẹn | Không cấp khi chỉ nhận cọc; cần supply còn hiệu lực trước trả tiếp |
| Hosting | Mua trực tiếp bằng Order, domain đã sở hữu, lịch sử và thao tác dịch vụ theo adapter | Không đăng ký/bán Domain riêng; live phụ thuộc cấu hình WHM/NCC |
| Cronjob legacy | Còn page/handler/quản trị và dữ liệu vòng đời cũ trong source | Không thuộc hai nhóm Commerce mới; không vẽ như sản phẩm được thêm vào Order mới |
| Dashboard | Dòng tiền ghi nhận, QR Order, chi ví, Order/cọc/hoàn, polling 15 giây; báo cáo legacy và tình trạng VPS riêng | Không đếm hóa đơn thành Order; số tiền ghi nhận chưa phải lợi nhuận hoặc đối soát ngân hàng đầy đủ |
| Hỗ trợ | Ticket, chat nổi, ca trực người/AI, typing/receipts, nhớ chat cùng tab, phòng Meow riêng | Không tự xóa do F5; chỉ explicit end kết thúc chat nhanh; không đồng bộ đa thiết bị |
| Cộng đồng | Forum, bình luận, reaction, notification, hồ sơ công khai | Không thuộc cơ chế xóa chat nổi |
| Đánh giá | Sau mua hoặc đánh giá chung đủ điều kiện, sao/nội dung, avatar hiện tại, liên kết sản phẩm, duyệt/sửa/xóa có lịch sử | Public profile chỉ lộ trường được phép; nội dung dữ liệu trình bày không là bằng chứng khách thật |
| Email | Chào mừng, biên nhận, nhắc hạn, mã xác nhận, cảnh báo và chiến dịch ưu đãi opt-in | SMTP/queue cần giám sát; không cam kết thư luôn vào hộp thư chính |
| Quản trị | User, catalog, hóa đơn, cấu hình, nội dung, quyền, audit | Quyền thực thi xác minh tại backend |
| AI | Grounded lookup hữu hạn + model hội thoại qua bridge | Chat Vynx chỉ đọc/giải thích; không executor tùy ý |

Mục tài khoản dùng thuật ngữ **Thanh toán** và chỉ cung cấp nạp qua ngân hàng. Các URL thẻ cào cũ, gồm callback và trang lịch sử thẻ, trả HTTP 410 trong baseline. Dữ liệu cũ có thể vẫn còn trong schema. AI finance có source/policy riêng nhưng automation chưa được xác nhận bật lại. Windows/RDP lab mới có template/preview offline, chưa tạo máy cho khách. [Guard thẻ cào](backend/services/card_topup.php)

### 2.1. Bản Đồ Chức Năng Khách Hàng

| Nhóm / màn hình | Khách làm được gì? | Điều kiện và giới hạn chính |
| --- | --- | --- |
| Landing `/` | Xem giới thiệu, sản phẩm, đánh giá, FAQ, chính sách, mở Console/hỗ trợ | Nội dung giới thiệu không chứng minh có hạ tầng/provider thật |
| Console `/home?tab=hosting` và `/home?tab=vps` | Khám phá gói, cấu hình, chu kỳ, tình trạng hàng và báo giá | Được xem khi chưa đăng nhập; thao tác mua vẫn kiểm ở backend |
| Đăng ký/đăng nhập | Mật khẩu, Google, 2FA theo tài khoản, khôi phục bằng mã email | Liên kết Google không tự ghép hai tài khoản chỉ vì trùng email |
| Mua VPS/Hosting | Chọn cấu hình → báo giá → Order → ví hoặc QR | Giá/stock kiểm lại server; hồ sơ thiếu hoặc hàng không khả dụng thì chặn |
| Đặt trước | Xem ETA/chính sách → cọc → chờ hàng → trả còn lại | Chỉ gói `out_of_stock` có offer đang mở; trả đủ mới cấp |
| Đơn hàng `/customer/orders` | Danh sách/chi tiết, trạng thái Order/Payment/Fulfillment, thanh toán và xử lý đặt trước | Chỉ đơn chính chủ; mã public không tự cấp quyền truy cập |
| Hosting/VPS đã mua | Xem dịch vụ thực sự đã được ghi nhận, thời hạn và các thao tác adapter hỗ trợ | Tạo Order/Paid không tự chứng minh tài nguyên đã cấp thành công |
| Thanh toán `/customer/payments` | Xem ví, vào nạp ngân hàng, lịch sử nạp, lịch sử dịch vụ và biến động ví | Đây là trang điều hướng tài chính, không phải danh sách sản phẩm |
| Thông tin cá nhân | Sửa hồ sơ, ảnh/khung, xác minh email, chọn public/private | Sửa qua form đúng quyền; không công khai email/CCCD/địa chỉ/số dư |
| Bảo mật và đăng nhập | Mật khẩu, liên kết Google, 2FA, sự kiện bảo mật và phiên thiết bị | Mã email và mã Authenticator là hai loại khác nhau |
| Đánh giá | Góp ý sau mua hoặc viết bài chung khi đủ điều kiện | Admin duyệt trước public; bài gắn sản phẩm phải khớp giao dịch |
| Diễn đàn | Bài viết, bình luận/trả lời, reaction và thông báo | Cần đăng nhập theo guard hiện hành; nội dung/quyền quản trị kiểm riêng |
| Affiliate | Lấy liên kết giới thiệu, xem hoa hồng/lịch sử và chuyển hoa hồng về ví chính | Không phải rút tiền ra tài khoản ngân hàng; vẫn có rủi ro legacy cần cải thiện |
| Ticket `/customer/ticket` | Tạo/xem/trao đổi yêu cầu hỗ trợ của mình | Khác chat nhanh vãng lai; không xóa theo vòng đời widget |
| Hỗ trợ nhanh | Chat khách vãng lai/thành viên, nhận phản hồi người hoặc bot | CSRF + visit/session/ownership; mất phiên không được đọc chat của phiên cũ |

Ở dashboard VPS chính chủ, các thao tác theo adapter gồm bật, tắt, khởi động lại, xem danh sách hệ điều hành để cài lại, gia hạn và nâng cấp. Cài lại có thể mất dữ liệu và dùng quy tắc cấp mật khẩu của nhà cung cấp. Hosting có đường cấp theo WHM, cấp demo và nhập dịch vụ đã có. Cronjob dùng vòng đời riêng của tích hợp Agency. [VPS action](backend/controllers/client/actionvps.php) · [Gia hạn](backend/controllers/client/renewvps.php) · [Nâng cấp](backend/controllers/client/upgradevps.php) · [Hosting](backend/controllers/client/actionhosting.php) · [Cronjob](backend/controllers/client/actioncronjob.php)

### 2.2. Bản Đồ Quản Trị Cpanel

| Mục | Nội dung quản lý | Phân biệt quan trọng |
| --- | --- | --- |
| Tổng quan | Thống kê người dùng/dịch vụ, tiền ghi nhận, Orders, máy chủ và ca hỗ trợ | Quyền dashboard khác quyền xem/sửa tài chính |
| Lịch sử → Nhật ký hoạt động | Sự kiện có ghi vào `logs` của thành viên, nhân viên, admin, bot | Không chỉ admin; không phải nhật ký mọi request HTTP |
| Lịch sử → Biến động số dư | Ví trước/thay đổi/sau, tài khoản, thời gian và lý do | QR trả trực tiếp Order không bắt buộc có dòng biến động ví |
| Quản lý dịch vụ → Chế độ kinh doanh | Đồ án thủ công hoặc nguồn nhà cung cấp | Không đổi/xóa gói, dịch vụ cũ hoặc tự chuyển tiền |
| Quản lý dịch vụ → Hosting | Máy chủ WHM, gói bán, lịch sử và dịch vụ khách | Sửa catalog khác sửa dịch vụ khách đã mua |
| Quản lý dịch vụ → VPS | Gói, addon, cấu hình, dịch vụ khách, đối soát | Có editor cho cả gói và dữ liệu dịch vụ; thao tác provider cần điều kiện riêng |
| Đơn hàng dịch vụ | Danh sách/chi tiết Order, xác nhận/hủy, Payment, Fulfillment, preorder, waitlist và cảnh báo | Không coi các tab quản lý này là các đơn độc lập hoặc các khoản thu trùng |
| Tài khoản | Tạo/quản lý/khóa theo quyền, hồ sơ, avatar/khung, public/private | Form hồ sơ tách khỏi tiền, role, mật khẩu, 2FA và binding Google |
| Thanh toán → Ngân hàng | Nguồn nhận, cấu hình và lịch sử nạp theo module | Không thay dashboard tổng hợp QR Order; không phải toàn bộ tiền vào chỉ từ `invoices` |
| Mã giảm giá | Giá trị giảm, khoảng giá áp dụng, lượt và lịch sử dùng | Coupon VPS legacy không tự áp vào mọi loại Order mới |
| Affiliate | Lịch sử hoa hồng, chuyển hoa hồng và cấu hình | Không mặc định có lệnh chi tiền ngân hàng tự động |
| Bài viết/đánh giá | Nội dung diễn đàn, kiểm duyệt/sửa/ẩn/xóa đánh giá có lịch sử | Public feed phải tôn trọng nguồn dữ liệu và quyền riêng tư |
| Yêu cầu hỗ trợ | Danh sách ticket, trả lời, đóng/tiếp tục theo từng kênh | SMTP chậm không được biến phản hồi đã lưu thành thất bại |
| Meow-AI/ca trực | Phòng quản trị theo owner và check-in/check-out nhân viên | Đóng tab không tự check-out; chat không cấp quyền sửa tài chính |
| Hệ thống | Nhận diện web, theme sáng/tối mặc định, đăng nhập/tích hợp, thông báo và cấu hình khác theo quyền | Không đưa secret lên frontend/README hoặc đổi cấu hình bằng cách sửa DB tùy tiện |

Sidebar được ẩn/hiện theo quyền. Danh sách trên mô tả UI và handler đã có, **không phải xác nhận mọi nút ở production đã được bấm thử**. Chi tiết phạm vi audit: [rà soát Cpanel](notes/CPANEL_AUDIT_2026-12-01.md).

### 2.3. Cá Nhân Hóa Đã Có Và Chưa Có

| Đã có trong source | Phạm vi |
| --- | --- |
| Dữ liệu chính chủ | Ví, Order, dịch vụ, ticket, lịch sử và phiên đăng nhập gắn tài khoản |
| Hồ sơ/nhận diện | Avatar, khung ảnh, họ tên, tên hiển thị Google gọn; public/private |
| Tùy chọn giao diện | Sáng/tối theo lựa chọn người dùng; mặc định hệ thống khi chưa có lựa chọn riêng |
| Liên tục trải nghiệm | Giữ khung Console, menu đang chọn, quay lại trang đích sau đăng nhập, nhớ chat cùng tab |
| Thông báo/email | Sự kiện tài khoản, giao dịch/dịch vụ, nhắc hạn và ưu đãi theo opt-in |

Chưa công bố có hệ gợi ý sản phẩm bằng machine learning, định giá riêng từng người, bộ nhớ chat khách đa thiết bị hoặc xác minh CCCD/SMS tự động. Cá nhân hóa hiện tại chủ yếu là hồ sơ, quyền riêng tư, tùy chọn và dữ liệu theo tài khoản.

### 2.4. Mã Giảm Giá, Affiliate, Diễn Đàn Và Đánh Giá

| Module | Nội dung đã có | Giới hạn cần nói rõ |
| --- | --- | --- |
| Mã giảm giá VPS legacy | Phần trăm giảm, min/max giá trị đơn, tổng lượt, một tài khoản đã dùng, giữ/trả lượt gắn checkout | `vps_coupon.php` không tự kiểm trường ngày hết hạn riêng; Commerce mới không mặc nhiên dùng coupon này |
| Affiliate | Theo dõi người giới thiệu/hoa hồng, lịch sử, cấu hình quản trị; chuyển `ref_money` về `money` | Handler rút legacy cộng ví rồi trừ hoa hồng bằng các bước riêng, chưa có transaction/idempotency bao trùm; không mô tả an toàn cạnh tranh hoàn chỉnh |
| Diễn đàn | Bài theo danh mục, bình luận/trả lời, like/dislike/emoji, thông báo, quản trị trạng thái/ghim | Guard quyền/CSRF/ownership theo action; có route/menu không chứng minh mọi tình huống moderation đã nghiệm thu |
| Đánh giá | Sao/nội dung, điều kiện khách, bài sau mua gắn sản phẩm, bài chung, avatar/profile, kiểm duyệt và lịch sử sửa | Không tự gán sản phẩm cho bài chung hoặc coi dữ liệu mẫu là đánh giá từ khách thật |
| Thông báo | Chuông, đếm chưa đọc, dấu trên menu, đọc/đánh dấu theo tài khoản và liên kết đúng màn hình | Notification đã đọc không đồng nghĩa tin chat đã xem; Pusher/Telegram cần tích hợp riêng |

Source tiêu biểu: [coupon](backend/services/vps_coupon.php), [chuyển hoa hồng](backend/controllers/client/affiliate_withdraw.php), [forum action](backend/controllers/forum/action.php), [reviews](backend/services/customer_reviews.php), [notifications](backend/services/notifications.php). Backlog Affiliate là rủi ro có thể thấy từ source hiện hành, không phải suy đoán rằng mọi giao dịch cũ đã bị lỗi.

<a id="kien-truc"></a>
## 3. Kiến Trúc Tổng Thể

Sơ đồ dưới mô tả module hiện hành, không phải tất cả dịch vụ bên ngoài đều đang bật. Luồng Commerce chỉ bán VPS/Hosting; Cronjob/Agency và các entry mua cũ nằm ở phần tương thích, không gộp thành nguồn cấp bắt buộc của mua mới.

```mermaid
flowchart TB
    subgraph CLIENT["Giao diện"]
        P["Landing / catalog Console công khai"]
        C["Tài khoản / Order / dịch vụ chính chủ"]
        A["Cpanel theo quyền"]
    end
    subgraph APP["Vynx PHP"]
        R["Router + bootstrap + page/controller"]
        G["Session / CSRF / quyền / ownership"]
        S["Catalog / hồ sơ / Order / Payment / hỗ trợ"]
        H["Webhook chung SePay: xác thực + durable inbox"]
        W["Commerce Worker: Payment / Fulfillment / Effects"]
        AD["Adapter cấp VPS/Hosting, không thu tiền"]
    end
    DB[("MariaDB: dữ liệu nghiệp vụ và audit")]
    SE["SePay: thông báo chuyển khoản"]
    DM["Demo đồ án: tài nguyên mô phỏng"]
    NCC["NCC VPS / WHM, khi đã cấu hình và duyệt"]
    AI["Adapter hỗ trợ / bridge Meow theo cấu hình"]
    P --> R
    C --> R
    A --> R
    R --> G --> S
    S --> DB
    S -->|"Phạm vi chat riêng"| AI
    SE --> H --> DB
    W -->|"Đọc inbox / kiểm tiền / cập nhật trạng thái"| DB
    W -->|"Chỉ khi đã trả đủ hợp lệ"| AD
    AD -->|"project"| DM
    AD -->|"provider và đủ điều kiện"| NCC
```

Nguồn: [bootstrap](backend/bootstrap/init.php), [Order Service](backend/services/commerce.php), [webhook](backend/controllers/callbacks/sepay.php), [worker](scripts/process-commerce.php), [adapter](backend/services/commerce_provider.php). OAuth và SMTP là tích hợp auth/mail riêng, không phải nguồn tự quyết định Order Paid.

### Ranh giới trách nhiệm

- **Browser:** nhập liệu, hiển thị và tương tác; không giữ bridge key hoặc quyết định tiền/role.
- **Controller:** xác thực request, phiên, CSRF, ownership và permission; chuyển nghiệp vụ cho service.
- **Service:** tính giá, transaction, provider, đối soát, báo cáo, bridge và các giới hạn dữ liệu.
- **Database:** nguồn trạng thái tài khoản, tiền, đơn, dịch vụ và audit.
- **Worker:** xử lý tác vụ nền đã được cấp quyền; không phải LLM tự chạy shell/SQL.

Đây là PHP thuần được tổ chức theo module, **không phải Laravel hoặc MVC thuần**. Một số page legacy còn truy vấn/logic trực tiếp. Không dựng class diagram mô tả những class không tồn tại.

### Công nghệ

PHP 8.2 là runtime đã dùng trong hồ sơ deploy. Composer có PHPMailer, Google API Client, Google2FA QRCode, Bacon QR Code và Pusher SDK; phiên bản cụ thể xem [composer.lock](composer.lock). Frontend HTML/CSS/JS, jQuery, Bootstrap và các thư viện/icon có sẵn; landing có các engine JS scoped.

Local dùng Apache/XAMPP hoặc PHP Router trên loopback. Website production qua Cloudflare và Caddy, chuyển tiếp đến PHP/router và MariaDB. Từ mốc 15/12, API MeowBibi chạy riêng trên cùng máy chủ, chỉ nghe nội bộ. Sơ đồ cũ trong [Vận hành](#van-hanh) mô tả cấu hình lịch sử.

### Đường đi của một request

```mermaid
flowchart TD
    Req["Request HTTP"] --> Route{"Host, path và mapping hợp lệ?"}
    Route -->|"Asset được phục vụ"| Asset["CSS, JS, hình ảnh hoặc font"]
    Route -->|"Đường dẫn nội bộ bị chặn"| Deny["Từ chối"]
    Route -->|"Trang hoặc controller có route"| Boot["Bootstrap, cấu hình và session"]
    Route -->|"Không khớp handler"| Missing["404"]
    Boot --> Kind{"Loại yêu cầu"}
    Kind -->|"Trang công khai"| View["Page và layout"]
    Kind -->|"Đọc dữ liệu riêng"| Read["Phiên, quyền và ownership"]
    Kind -->|"Ghi nghiệp vụ"| Write["Phiên, method, CSRF, quyền và validation"]
    Kind -->|"Webhook"| Hook["Xác thực server-to-server tại handler"]
    Read --> Service["Nghiệp vụ và dữ liệu được phép"]
    Write --> Service
    Hook --> Service
    View --> Response["HTML hoặc phản hồi có cấu trúc"]
    Service --> Response
```

Apache và Windows PHP Router có map riêng. Quyền của từng action được thực thi tại page hoặc controller/service tương ứng. [Apache](.htaccess) · [Windows Router](scripts/windows-php-router.php) · [Bootstrap](backend/bootstrap/init.php)

<a id="source"></a>
## 4. Cấu Trúc Source

```text
.
├── index.php                         Entry landing
├── .htaccess                         Route Apache và bảo vệ đường dẫn
├── config.example.php                Mẫu cấu hình, không chứa secret thật
├── backend/
│   ├── bootstrap/                    Khởi tạo config, URL, session, DB
│   ├── controllers/                  client, admin, public, callbacks, forum
│   ├── services/                     Nghiệp vụ và tích hợp
│   ├── migrations/                   Nâng schema có dependency
│   ├── seeds/                        Dữ liệu seed tách riêng
│   └── jobs/cron/                    Entry tác vụ nền
├── frontend/
│   ├── layouts/                      app, account, admin, landing
│   ├── pages/                        Console, auth, dịch vụ, support, admin
│   ├── components/                   Thành phần dùng chung
│   └── public/assets/                CSS, JS, ảnh, font, vendor, license
├── database/                         Schema nền
├── scripts/                          Router, CLI, công cụ vận hành
├── tests/                            Unit, SQL, HTTP, browser, fixture
├── docs/                             Tài liệu tổng hợp
├── libs/ models/ views/ cpanel/       Entry tương thích legacy
├── upload/                           Media / cache / runtime
└── vendor/                           Composer dependencies
```

DocumentRoot là **root repo**, không tự chuyển sang `frontend/public`. `/assets/*` được map vào assets frontend. Helper `vynx_url`/base path hỗ trợ domain root và mount local như `/vynx_v1.1.0`.

| Muốn hiểu | Đọc trước |
| --- | --- |
| Khởi tạo và URL | [init.php](backend/bootstrap/init.php), [.htaccess](.htaccess), [router Windows](scripts/windows-php-router.php) |
| Quyền | [admin_permissions.php](backend/services/admin_permissions.php) |
| Giữ tiền và settlement | [vps_checkout.php](backend/services/vps_checkout.php) |
| Mua VPS | [buyvps.php](backend/controllers/client/buyvps.php), [trang mua](frontend/pages/vps/index.php) |
| Catalog / provider | [vps_api.php](backend/services/vps_api.php) |
| Doanh số / tình trạng | sales_report.php (`backend/services/sales_report.php`), vps_health.php (`backend/services/vps_health.php`) |
| Dòng tiền và Orders trên Cpanel | [finance_dashboard.php](backend/services/finance_dashboard.php), [finance_stats.php](backend/controllers/admin/finance_stats.php) |
| Hồ sơ / xác minh / hiển thị tên | [profile.php](backend/services/profile.php), [account_email.php](backend/services/account_email.php), [account_identity.php](backend/services/account_identity.php) |
| Quyền riêng tư / hồ sơ quản trị | [profile_privacy.php](backend/services/profile_privacy.php), [admin_profile.php](backend/services/admin_profile.php) |
| Liên kết Google / đích sau đăng nhập | [google_link.php](backend/services/google_link.php), [auth_navigation.php](backend/services/auth_navigation.php) |
| Tồn hàng / nguồn sản phẩm | [commerce_stock.php](backend/services/commerce_stock.php), [sales_mode.php](backend/services/sales_mode.php) |
| AI có nguồn | meow_readonly.php (`backend/services/meow_readonly.php`), [meow_ai.php](backend/services/meow_ai.php), [support_ai.php](backend/services/support_ai.php) |
| Chat / trạng thái tin / giữ phiên | [support_chat_lifecycle.php](backend/services/support_chat_lifecycle.php), [support_chat_receipts.php](backend/services/support_chat_receipts.php), [landing-support-chat.js](frontend/public/assets/js/landing-support-chat.js) |

<a id="auth"></a>
## 5. Đăng Nhập Và Quản Lý Phiên

Website dùng **PHP session**, không chuyển toàn bộ sang JWT. Có nâng hash mật khẩu legacy theo luồng hợp lệ, regenerate session, remember token dạng digest, phiên thiết bị và khả năng thu hồi. Không coi cookie/role từ browser là nguồn tin cậy.

### Bảo mật và khôi phục mới

Đăng nhập sai đến ngưỡng **5 lần** trong cửa sổ theo dõi của tài khoản kích hoạt khóa tạm **15 phút**. Backend kiểm khóa dưới transaction và khóa hàng người dùng, giữ riêng cờ cấm do quản trị viên đặt. Tài khoản bật 2FA vẫn qua bước TOTP từ phiên xác minh tạm. PHP session được tái sinh sau xác thực, session thiết bị được ràng buộc với tài khoản và digest, kiểm cả thu hồi và hai loại hết hạn. [Giới hạn đăng nhập](backend/services/login_throttle.php) · [Migration 05/12](backend/migrations/20261205_login_temporary_lock.sql) · [Quản lý phiên](backend/services/auth_security.php)

`backend/services/email_codes.php` tạo mã sáu số bằng `random_int`, chỉ lưu hash bcrypt. Challenge gắn với mục đích, phiên, dữ liệu định lưu và phiên bản tài khoản; hạn 10 phút, tối đa 5 lần sai, gửi lại cách 60 giây và có bucket giới hạn email/IP trong DB. Tiêu thụ mã và thay đổi dữ liệu nằm chung transaction. Reset thu hồi phiên/token cũ, không tự đăng nhập hoặc bỏ 2FA.

Đổi thông tin tại `/customer/profile` cần mã gửi về **email đang liên kết**, không lấy địa chỉ mới nhập làm nơi chứng thực. Thay dữ liệu sau khi xin mã phải xin lại. Khi đổi email/điện thoại, backend thu hồi phiên khác và vô hiệu hóa link reset cũ. OTP gửi email cũ xác nhận quyền đổi thông tin, **không xác minh email mới khác**; địa chỉ mới phải được xác minh riêng trước yêu cầu mua/thanh toán mới.

`backend/services/security_alerts.php` ghi nhận trình duyệt mới, nhiều lần đăng nhập sai, đổi/reset mật khẩu, bật/tắt 2FA và đổi hồ sơ. HTTP ghi sự kiện/thông báo; worker mới gửi email. Cảnh báo thiết bị lạ là tín hiệu để kiểm tra, không tự kết luận tài khoản bị chiếm. Giao diện bảo mật chia các mục thu gọn cho mật khẩu, khôi phục, 2FA, hoạt động và phiên; form hồ sơ chỉ mở khi sửa.

Chi tiết: [Mã email và khôi phục](docs/XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md), [hỗ trợ nhanh và cảnh báo](docs/HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md).

```mermaid
sequenceDiagram
    actor U as Người dùng
    participant B as Browser
    participant C as Login / Authenticator controller
    participant D as Database và PHP session
    Note over U,B: Xem landing/catalog không cần đăng nhập
    U->>B: Chọn đăng nhập bằng mật khẩu
    B->>C: POST thông tin, CSRF, CAPTCHA nếu bật, đích quay lại
    C->>D: Kiểm tài khoản, banned, hash và giới hạn thử
    alt Thông tin không hợp lệ
        C-->>B: Báo lỗi, không tạo phiên xác thực
    else Đúng mật khẩu và cần 2FA
        C->>D: Lưu pending_2fa và đích an toàn, chưa đăng nhập
        C-->>B: Mở màn xác minh Authenticator
        B->>C: Gửi TOTP cùng phiên xác minh
        alt TOTP hợp lệ và pending còn hiệu lực
            C->>D: Tạo/đổi phiên xác thực
            C-->>B: Chuyển tới đích allowlist hoặc hồ sơ/home
        else TOTP không hợp lệ
            C-->>B: Không xác thực, yêu cầu xử lý tại màn 2FA
        end
    else Đúng mật khẩu và không cần 2FA
        C->>D: Tạo/đổi phiên xác thực
        C-->>B: Chuyển tới đích allowlist hoặc hồ sơ/home
    end
```

Đây là nhánh **mật khẩu/Authenticator**, không phải đăng nhập Google hoặc OTP email. Google có callback/state, tạo tài khoản mới hoặc đăng nhập theo binding như mục 5.2; email trùng chưa liên kết không tự ghép. Sau đăng nhập, gate hồ sơ chỉ áp khi mua/thu mới, không biến xem catalog thành bước bắt đăng ký. Nguồn: [login](backend/controllers/client/login.php), [2FA](backend/controllers/client/authenticator.php), [đích an toàn](backend/services/auth_navigation.php). Không tắt TLS, CSRF hoặc CAPTCHA production để vượt lỗi setup.

Hồ sơ riêng và public projection tách nhau. Email, điện thoại, CCCD, địa chỉ, số dư và đơn không được đưa vào public profile chỉ vì có link `/user/{id}`. Thông tin khai báo trước checkout không phải xác minh danh tính pháp lý.

### 5.1. Điều Kiện Hồ Sơ Trước Mua Hàng

| Trường | Điều kiện mua mới VPS/Hosting |
| --- | --- |
| Họ tên | Bắt buộc, kiểm nội dung/độ dài hợp lệ |
| Email | Hợp lệ và có bằng chứng xác minh khớp chính địa chỉ đang lưu |
| Điện thoại | Bắt buộc, kiểm định dạng; chưa xác minh bằng SMS |
| CCCD | Không bắt buộc; khi cung cấp vẫn kiểm định dạng/trùng theo handler |
| Địa chỉ liên hệ / thường trú | Không bắt buộc để mua; dữ liệu đã có được giữ nguyên |

Hai cột `users.email_verified_hash` và `users.email_verified_at` lưu bằng chứng. Hash không khớp địa chỉ hiện tại thì không được coi là đã xác minh; không tự backfill tài khoản cũ chỉ vì có email. Admin sửa email cũng không được tự đóng dấu xác minh hộ khách.

Khách thiếu hồ sơ vẫn xem catalog/báo giá/lịch sử. Gate nằm ở tạo Order, mua trực tiếp/Buy Now/Cart, đặt trước và yêu cầu Payment mới; không đặt gate mới vào settlement webhook, hoàn tiền hoặc đọc trạng thái khoản đã chuyển. Gia hạn cũ không tự bị thêm điều kiện mới trong đợt hồ sơ.

**Cách khách thực hiện:** vào Tài khoản → Thông tin cá nhân → Xác minh email, yêu cầu mã sáu số và xác nhận; điền họ tên/điện thoại, sau đó quay lại mua. SMTP lỗi không được diễn giải là xác minh thành công. Xem [bàn giao điều kiện hồ sơ](notes/CHECKOUT_PROFILE_VERIFICATION_RELEASE_2026-12-01.md).

### 5.2. Đăng Nhập Và Liên Kết Google

| Tình huống | Hành vi |
| --- | --- |
| Google đã liên kết đúng tài khoản | Đăng nhập vào tài khoản đó; giữ kiểm tra banned và 2FA nếu đang bật |
| Google mới, email chưa thuộc tài khoản Vynx khác | Tạo tài khoản theo callback hợp lệ; chưa đủ hồ sơ vẫn cần hoàn thiện trước mua |
| Email đã có tài khoản Vynx nhưng chưa liên kết Google | Không tự ghép; chuyển về giao diện thông báo/hướng dẫn đăng nhập tài khoản cũ và liên kết an toàn |
| Liên kết từ Bảo mật và đăng nhập | Xác nhận mật khẩu hiện tại, TOTP nếu bật, chọn Google có email phù hợp; proof ngắn hạn gắn phiên/tài khoản |
| Người dùng hủy / state sai / callback lỗi | Hiển thị thông báo qua giao diện thay vì xuất JSON thô; không xác thực thành công giả |

Tên dài do đăng ký Google được trình bày bằng họ tên hoặc “Thành viên #ID”; username thường/admin giữ nguyên. Đây là **thay nhãn hiển thị**, không đổi username, thông tin đăng nhập hoặc dữ liệu lịch sử. Menu giới hạn tràn tên; quyền xem public profile vẫn theo chủ tài khoản.

### Luồng Google, liên kết và khôi phục tài khoản

```mermaid
flowchart TB
    Start["Yêu cầu xác thực hoặc khôi phục"] --> Kind{"Nhánh"}
    Kind -->|"Google"| OAuth["Sinh state dùng một lần trong session"]
    OAuth --> Callback["Callback đối chiếu state và danh tính Google"]
    Callback --> Link{"Binding Vynx hợp lệ?"}
    Link -->|"Có"| Ban["Kiểm tài khoản và yêu cầu 2FA"]
    Link -->|"Email trùng, chưa liên kết"| Manual["Đăng nhập tài khoản cũ và xin proof liên kết"]
    Link -->|"Email mới đủ điều kiện"| Register["Tạo tài khoản theo callback hợp lệ"]
    Manual --> LinkProof["Mật khẩu hiện tại và TOTP khi bật, proof ngắn hạn"]
    Ban --> Session["Tạo phiên xác thực khi đủ điều kiện"]
    Register --> Session
    Kind -->|"Quên tài khoản hoặc mật khẩu"| Email["Yêu cầu mã gửi về email"]
    Email --> Challenge["Kiểm mục đích, lần thử, hết hạn và dữ liệu ràng buộc"]
    Challenge --> Reset["Hoàn tất khôi phục theo đúng action"]
    Reset --> LoginAgain["Reset mật khẩu thu hồi phiên cũ và yêu cầu đăng nhập lại"]
```

[Google controller](backend/controllers/client/google.php) · [Proof liên kết](backend/services/google_link.php) · [Mã email](backend/services/email_codes.php) · [Xác thực phiên](backend/services/auth_security.php)

### 5.3. Quay Lại Trang Sau Đăng Nhập

`auth_navigation.php` allowlist các trang xem public/customer an toàn, lưu đích theo luồng mật khẩu/Google/2FA và giới hạn record 15 phút. Không nhận URL ngoài, đường dẫn quản trị, endpoint mutation, query/token nhạy cảm hoặc phát lại POST. Đích hỗ trợ hợp lệ có thể ưu tiên hơn lời nhắc hoàn thiện hồ sơ, nhưng không vượt gate mua hàng.

Không dùng `next` từ callback Google để thay thế đích đã ràng buộc trong session. Source và kiểm thử: [auth return](notes/AUTH_RETURN_SOURCE_SYNC_2026-12-01.md), [unit](tests/auth-navigation.php), [HTTP giả lập](tests/auth-navigation-http.cjs).

### 5.4. Hồ Sơ Công Khai/Riêng Tư Và Quản Lý Bởi Admin

Khách chọn Công khai/Riêng tư tại hồ sơ; thay đổi không buộc lưu lại toàn bộ thông tin cá nhân bằng cùng form. Chỉ trường cho phép được đưa ra public projection. Trang riêng tư không phải API trả đầy đủ hồ sơ rồi chỉ ẩn bằng CSS.

Form hồ sơ quản trị ở `/cpanel/user/edit/{id}` quản lý thông tin, avatar/khung và visibility, yêu cầu lý do sửa, CSRF, quyền đích và phiên bản hồ sơ. Lưu từ tab cũ bị từ chối thay vì ghi đè sửa mới. Update và nhật ký cùng transaction; không tự ghi toàn bộ giá trị email/CCCD cũ-mới vào log. Form này không nhận tiền, role, token, binding Google hoặc khóa 2FA.

Avatar quản trị kiểm MIME/nội dung/kích thước, chỉ JPG/PNG/WebP trong giới hạn handler; không nhận URL/file path tùy ý. Chưa có tác vụ tự dọn toàn bộ ảnh cũ không còn tham chiếu. Xem [quản lý hồ sơ](notes/ADMIN_USER_PROFILE_RELEASE_2026-12-01.md), [quyền riêng tư](notes/PROFILE_PRIVACY_AND_NAME_LAYOUT_2026-12-01.md), [tên hiển thị](notes/ACCOUNT_DISPLAY_LABEL_2026-12-01.md).

<a id="rbac"></a>
## 6. Vai Trò Và Phân Quyền

| Role | Phạm vi | Không được tự suy ra |
| --- | --- | --- |
| Guest / member | Trang công khai; member dùng dữ liệu và dịch vụ của mình | Đọc user khác hoặc báo cáo admin |
| `admin` | Quản trị tối cao, cài đặt, duyệt tài chính theo quy trình | Bỏ xác nhận/căn cứ/audit |
| `sp_admin` | Nghiệp vụ, xem tài chính, đề nghị; một số cấu hình chỉ đọc | Sửa admin tối cao/bot, tự duyệt tiền, ghi hệ thống |
| `staff` | Dịch vụ, ticket, nội dung, coupon, dashboard và đề nghị | Đổi role/user/số dư, tự đối soát tiền |
| `ai_bot` | Danh tính bot, Console/hồ sơ và luồng riêng được cấp | Vào admin chung, tự chat với bot, SQL/SSH, mua/nạp/rút tùy ý |

Nguồn thực thi: `vynx_admin_can`, `vynx_admin_require`, `vynx_admin_can_manage_user` và các guard ownership. Ví dụ `finance.view` khác `finance.write`; `dashboard.view` khác `system.write`. Ẩn nút không thay kiểm tra permission phía server.

Vynx role của người dùng khác role hội thoại Meow `companion/staff/manager`. “Manager” chỉ xác định audience/ngữ cảnh, không tự cấp admin DB. Chat hỗ trợ vẫn là public scope dù khách tự xưng quản trị viên.

```mermaid
flowchart TD
    UI["Trang hoặc action yêu cầu quyền"] --> ID["Actor do bootstrap lấy từ phiên hợp lệ"]
    ID --> RBAC{"Permission nghiệp vụ cố định"}
    RBAC -->|"Thiếu quyền hoặc tài khoản bị khóa"| Refuse["Từ chối tại backend"]
    RBAC -->|"Có quyền"| Target["Kiểm ownership, đích, trạng thái và action"]
    Target --> Confirm{"Thao tác cần CSRF hoặc xác nhận cụ thể?"}
    Confirm -->|"Chưa đủ"| Refuse
    Confirm -->|"Đủ theo handler"| Exec["Đọc hoặc ghi đúng phạm vi"]
    Exec --> Audit["Receipt hoặc audit ở luồng có hỗ trợ"]
```

<a id="bao-mat"></a>
### Kiểm soát bảo mật và phạm vi xác minh

| Lớp | Kiểm soát có trong source | Giới hạn cần kiểm riêng |
| --- | --- | --- |
| Tài khoản và phiên | Mật khẩu băm, khóa tạm, cấm admin độc lập, TOTP, OAuth state, token nhớ đăng nhập dạng digest, thu hồi phiên và ràng buộc logout | Phải nghiệm thu Google, TOTP, mã email và thông báo đến hộp thư trong môi trường đã duyệt. |
| Request và tài nguyên | Prepared query ở nghiệp vụ mới, CSRF theo handler, policy role, kiểm ownership của Order/Payment/ticket/dịch vụ, snapshot cho thao tác cần xác nhận | Legacy dispatcher có khác biệt giữa action. Guard của một case chưa đủ cho cả file. |
| IP và HTTP tích hợp | Resolver IP chỉ tin metadata ở ingress được cấu hình và từ peer phù hợp. HTTP gọi ra có timeout riêng ở các adapter đã rà | Header chuyển tiếp là metadata. Cấu hình proxy sai hoặc nguồn gọi mới cần kiểm riêng. |
| Đầu ra và tải file | Escape theo ngữ cảnh tại các màn hình đã rà. Avatar kiểm MIME, hợp đồng nội dung và kích thước. Router và rewrite hạn chế đường dẫn nội bộ | CSP ở hồ sơ vận hành là Report-Only. Một số lớp legacy vẫn cần rà toàn diện. |
| Thanh toán và trợ lý | Webhook xác thực rồi ghi inbox/chống trùng. Các luồng giữ tiền và settlement dùng khóa, giao dịch và key. Bridge giới hạn dữ liệu/kênh/actor | Replay cần đúng key và trạng thái. Nội dung người dùng hoặc model không cấp quyền, không chốt tiền. |
| Dữ liệu và khôi phục | Bootstrap nạp `config.php` ở gốc dự án. Apache chặn yêu cầu trực tiếp tới file PHP, còn router Windows chỉ thực thi các entry được định tuyến. Kho bí mật riêng và bản sao lưu cần đặt ngoài webroot. Hồ sơ restore ghi nhận kiểm hash và schema. | Chưa có chứng nhận bảo mật, kiểm tải/DDoS toàn diện hoặc kết quả restore cho mọi bản mới. |

[Quyền](backend/services/admin_permissions.php) · [IP tin cậy](backend/services/request_ip.php) · [Hồ sơ quản trị](backend/services/admin_profile.php) · [Webhook SePay](backend/controllers/callbacks/sepay.php) · [Bootstrap](backend/bootstrap/init.php) · [Giới hạn bằng chứng 05/12](notes/security/2026-12-05-groups4-5.md)

<a id="vi-thanh-toan"></a>
## 7. Ví Và Thanh Toán

**Hai mục đích thanh toán không được gộp:** `TOPUP` làm thay đổi số dư ví theo luồng nạp; `ORDER` thanh toán đúng Order, không cộng tiền vào ví. Cùng một khoản chuyển không được ghi sổ đồng thời bởi SePay và bank cron. Release 24/11 đã mở các kênh thanh toán; trạng thái mới nhất vẫn phụ thuộc cấu hình, tồn hàng, hồ sơ và worker thực tế, không lấy mốc dormant 22/11 làm hiện trạng.

### Ba khái niệm khác nhau

| Khái niệm | Ý nghĩa |
| --- | --- |
| Nạp ví | Tiền được ghi nhận vào số dư theo chứng cứ hợp lệ |
| Thanh toán dịch vụ | Trả Order/gia hạn bằng phương thức được hỗ trợ; QR trực tiếp không đi qua ví |
| Doanh số / lợi nhuận | Doanh số theo giao dịch đủ căn cứ; lợi nhuận cần giá vốn và quy tắc kế toán riêng |

QR có nội dung định danh và số tiền từ cấu hình; polling chỉ hiển thị trạng thái backend đã ghi nhận. Hết đếm ngược QR không tự hủy khoản chuyển đã gửi. Ảnh chuyển khoản/tin nhắn không là bằng chứng đã settlement.

```mermaid
sequenceDiagram
    actor U as Khách
    participant V as Vynx Web / webhook
    participant S as SePay
    participant D as MariaDB
    participant W as Commerce Worker
    U->>V: Yêu cầu QR nạp ví hoặc QR cho Order đã tạo
    V-->>U: QR và mã định danh
    Note over U,S: Khách chuyển qua ứng dụng ngân hàng, giữ đúng mã và tiền
    S->>V: POST cùng /api/sepay/webhook
    V->>V: Xác thực raw body, payload và nguồn ghi sổ
    V->>D: Ghi inbox bền vững, chống trùng/xung đột
    D-->>V: Inbox đã lưu
    V-->>S: ACK tiếp nhận, chưa khẳng định Paid
    W->>D: Đọc sự kiện đã nhận
    W->>W: Kiểm loại giao dịch, mã, tài khoản, tiền và trạng thái
    alt TOPUP hợp lệ
        W->>D: Transaction cộng ví + invoices + log_balance
    else ORDER hợp lệ
        W->>D: Transaction cập nhật Payment và Order, không cộng ví
    else Sai/thiếu chứng cứ hoặc xung đột
        W->>D: Ghi bỏ qua / retry / Review theo nguyên nhân
    end
    U->>V: Poll trạng thái
    V->>D: Đọc kết quả chính chủ
    V-->>U: Chờ / đã ghi nhận / cần hỗ trợ theo backend
```

Sơ đồ áp dụng khi nhánh Commerce nhận SePay đang bật. Nạp ví không bắt buộc tạo Order mua hàng. Ghi inbox, chốt tiền và cấp dịch vụ là các giai đoạn riêng; callback lỗi hoặc timeout không tự chứng minh giao dịch chưa được lưu. Nhánh TOPUP đồng bộ legacy vẫn còn trong source để tương thích khi đủ điều kiện, không phải luồng chính vẽ ở đây. Nguồn: [callback](backend/controllers/callbacks/sepay.php), [`ingest`/`tick`](backend/services/commerce_payment.php), [settlement ví](backend/services/sepay_payment.php).

Không cộng tiền trực tiếp chỉ để sửa màn hình, không cộng lại khi retry callback, không để bot suy đoán từ screenshot. Kết quả Sandbox 22/11 chỉ chứng minh phạm vi giả lập. Phát hành 24/11 và các bản sau đã có cơ chế cho phép nhận tiền khi chế độ/cờ được duyệt; không xóa presentation guard hoặc bỏ xác thực để làm QR hoạt động.

### 7.1. Đơn Hàng, Hóa Đơn, Nạp Ví Và Biến Động Số Dư

| Đối tượng | Trả lời câu hỏi gì? | Nguồn / màn hình |
| --- | --- | --- |
| Order | Khách đặt gì, cấu hình/giá nào, đã trả bao nhiêu, cấp xong chưa? | `commerce_orders`, `commerce_order_items`; `/customer/orders` |
| Payment | Một lần trả tiền dùng cách nào, bao nhiêu, đang chờ/thành công/Review? | `commerce_payments`; phần thanh toán trong chi tiết Order |
| Lịch sử thanh toán dịch vụ | Khoản mua/gia hạn/nâng cấp nào đã ghi hóa đơn nghiệp vụ? | `tbl_invoices`; Thanh toán → Lịch sử thanh toán dịch vụ |
| Lịch sử chuyển tiền vào ví | Khoản nào đã bổ sung ví tài khoản? | `invoices`; `/customer/deposit` |
| Biến động số dư | Ví trước/thay đổi/sau là bao nhiêu, vì lý do gì? | `log_balance`; `/customer/balance` |

Hóa đơn nghiệp vụ `#INV` trong web **không mặc nhiên là hóa đơn điện tử/VAT**. Một Order có thể có nhiều lần thử Payment, nhiều đợt cọc và nhiều unit cấp phát; không đếm mỗi Payment/hóa đơn thành một Order mới.

**Ví dụ cách ghi nhận, không phải dữ liệu khách thật:** nạp 100.000đ thì ví tăng 100.000đ; mua bằng ví 78.000đ thì ví giảm 78.000đ, không có thêm 78.000đ ngân hàng vào. Nếu trả thẳng QR 78.000đ cho Order thì Order được ghi nhận tiền nhưng ví không tăng/giảm chỉ vì khoản đó. Admin bổ sung ví đi qua luồng có ledger/lịch sử phù hợp, không dùng UPDATE `users.money` rời rạc.

Từ 01/12 không còn mục hóa đơn riêng trên sidebar. URL `/customer/invoice` và dữ liệu cũ vẫn giữ để tương thích. Chi tiết Order dẫn tới `/customer/invoice?order={public_id}`; bộ lọc dùng liên kết fulfillment/invoice và kiểm cả chủ Order lẫn chủ invoice, không tìm đơn bằng chuỗi mô tả hoặc để lộ đơn tài khoản khác.

### 7.2. Webhook Chung, Inbox Và Worker

Luồng tiếp nhận và xử lý là sơ đồ ở đầu mục 7: **SePay → webhook chung → inbox → ACK**, sau đó **worker → settlement TOPUP hoặc ORDER**. Thông báo/Pusher/Telegram/referral là hiệu ứng sau chốt tiền theo cấu hình, không phải bước quyết định tiền đã vào ví hay đơn đã Paid.

Prefix nạp được lấy theo cấu hình cũ (hồ sơ release ghi nhận `DH`); Order mới dùng reference `ORDER` cộng 24 ký tự chữ/số. Không dùng cùng QR/memo của một Order để chứng minh khoản mới. Cùng webhook không có nghĩa dùng cùng cách cộng tiền cho hai loại giao dịch.

`commerce_payment_events` giữ identity giao dịch; xung đột payload/reference đưa về đối soát thay vì ghi đè và ghi nhận lần hai. Webhook trả ACK sau lưu inbox **khác** Order Paid hoặc ví đã cộng: còn thời gian đồng bộ ngân hàng, delivery và worker. QR hết hạn, chuyển sai tiền/nội dung hoặc kết quả xung đột cần kiểm tra, không chuyển thêm để “thử lại”.

Khi ngừng bán mới, phải phân biệt cờ ngừng tạo QR/thu mới với cờ tiếp nhận khoản đã chuyển. Không tắt bừa receipt worker, đổi secret, replay hoặc mở bank cron để xử lý một màn hình chậm. Hướng chẩn đoán: SePay có giao dịch → delivery → inbox → settlement → trạng thái UI, kiểm ledger/idempotency trước mọi recovery.

### 7.3. Trạng thái Payment và inbox

```mermaid
stateDiagram-v2
    [*] --> pending: Tạo ý định trả tiền
    pending --> succeeded: Ví chốt hoặc QR khớp
    pending --> cancelled: Đóng ý định QR
    pending --> expired: Thay QR hết hạn
    pending --> review: Chứng cứ không khớp
    expired --> review: Tiền đến muộn
    cancelled --> review: Tiền vào mã đã hủy
```

Đây là trạng thái của một dòng `commerce_payments`. Ở luồng trả bằng ví, tạo và chốt Payment diễn ra trong cùng transaction; nhãn “Ví chốt hoặc QR khớp” không gộp hai phương thức thành một khoản thu. Việc đóng ý định QR đi theo luồng trả tiền; khoản chuyển đến muộn hoặc vào mã đã hủy phải được đối soát trong nhánh Review. API cũng có thể hiển thị hết hạn từ thời điểm `expires_at` trước khi lưu trạng thái đó. Inbox có vòng đời riêng `received` → `applied`, `ignored` hoặc `review`. Lỗi xử lý có thể giữ sự kiện ở `received` để thử lại có giới hạn. Một lần chốt cọc thành công làm Order thành `partial`, còn một lần chốt đủ chỉ xác nhận tiền. Fulfillment vẫn có luồng riêng. [Payment service](backend/services/commerce_payment.php) · [Schema Payment](backend/migrations/20261122_commerce_phase2.sql)

<a id="checkout"></a>
## 8. Commerce, Đặt Trước Và Cấp Dịch Vụ

### 8.1. Sản Phẩm → Order → Payment → Fulfillment

```mermaid
flowchart TD
    P["Xem catalog VPS / Hosting, không cần đăng nhập"] --> L{"Đã đăng nhập khi mua?"}
    L -->|"Chưa"| LG["Đăng nhập hoặc tạo tài khoản"] --> L
    L -->|"Rồi"| C["Chọn cấu hình / chu kỳ / số lượng"]
    C --> Q["Kiểm trạng thái gói; khi mua báo lại giá backend"]
    Q -->|"Hết hàng"| PRE["Chỉ Đặt trước nếu có offer/ETA hợp lệ"]
    Q -->|"Maintenance / unknown"| NO["Chặn mua, hiển thị lý do"]
    Q -->|"Available"| M["Thanh toán: popup chọn Ví hoặc QR, xác nhận điều khoản"]
    M --> G{"Hồ sơ + báo giá + tồn hàng còn hợp lệ?"}
    G -->|"Không"| FIX["Bổ sung hồ sơ / lấy báo giá mới, chưa thu tiền"]
    G -->|"Có"| O["Tạo hoặc khôi phục Order + snapshot, unpaid"]
    O --> PM{"Phương thức đã chọn"}
    PM -->|"Ví"| W["Khóa Order/user; debit + ledger + Payment một transaction"]
    PM -->|"QR"| QR["Tạo Payment pending và QR ORDER cho đơn"]
    QR --> S["Webhook chung → inbox → worker kiểm giao dịch"]
    W -->|"Chốt thành công"| D["Order payment_status = paid"]
    S -->|"Đúng tiền và đủ chứng cứ"| D
    D --> F["Worker/Admin chuẩn bị unit, kiểm lại Payment đã chốt"]
    F --> A["Adapter demo hoặc NCC đúng snapshot; không trừ ví lần hai"]
    A -->|"Đã cấp và lưu thành công"| V["Dịch vụ + invoice nghiệp vụ; fulfillment completed"]
    A -->|"Từ chối chắc chắn / bị chặn"| R["Admin xử lý retry hoặc hoàn theo điều kiện"]
    A -->|"Kết quả chưa rõ"| U["Review, đối soát trước khi gửi lại"]
```

Đây là **mua trực tiếp hiện tại**, không có bước khách thêm vào giỏ hoặc bắt nạp ví trước. Popup chọn phương thức trước khi xác nhận; backend vẫn tạo Order trước khi thu tiền. Nếu đã tạo Order nhưng request trả tiền lỗi, giao diện dẫn về đơn đó để kiểm trạng thái, không tự coi là phải tạo đơn/chuyển tiền mới. Sơ đồ chỉ nối các nhánh thanh toán thành công tới Paid; thiếu ví, QR chưa có giao dịch hoặc sai tiền không đi tiếp cấp dịch vụ. Nguồn UI/handler: [nút và popup](frontend/components/commerce-product.php), [submit/recovery](frontend/public/assets/js/commerce-product.js), [Order Service](backend/services/commerce.php), [Payment](backend/services/commerce_payment.php), [Fulfillment](backend/services/commerce_fulfillment.php).

| Thành phần | Cách hoạt động | Source chính |
| --- | --- | --- |
| Mua trực tiếp | `purchase_quote` / `purchase_checkout`, mã ý định theo tài khoản/cấu hình, báo giá nội bộ và khôi phục đơn khi mất response | `backend/services/commerce.php`, `frontend/public/assets/js/commerce-product.js` |
| Cart tương thích | Giữ API thêm/sửa/xóa, revision/selection và dữ liệu cũ; không còn màn giỏ công khai | `backend/services/commerce.php`, `frontend/public/assets/js/commerce.js` |
| Giá và nguồn cấp | Chỉ VPS/Hosting; giá từ catalog backend, không tin giá/client owner; kiểm OS/domain và supply có TTL | `backend/services/commerce_catalog.php` |
| Xác nhận mua hiện tại | `purchase_checkout` kiểm lại quote/hash và cấu hình đã chốt; không thu tiền ngay trong Order Service | `backend/services/commerce.php` |
| Order | Snapshot tên/cấu hình/giá/chu kỳ; trạng thái Order/Payment/Fulfillment riêng; replay request key trả lại cùng đơn | `commerce_orders`, `commerce_order_items`, `commerce_order_events` |
| Wallet | Khóa bản ghi, kiểm owner/state/số dư, debit + ledger + Payment cùng transaction; replay không trừ lại | `backend/services/commerce_payment.php` |
| QR | Intent/memo riêng ORDER, đúng tài khoản/gateway/tiền/thời gian; webhook lưu inbox sau auth, worker mới settlement | `backend/controllers/callbacks/sepay.php`, `commerce_payment.php` |
| Cấp dịch vụ | Ghi `dispatching` trước network, named lock + operation key/unit; adapter VPS/Hosting cũ không thu tiền | `commerce_fulfillment.php`, `commerce_provider.php` |
| Vận hành | Admin link dịch vụ đã đối soát, xác nhận chưa tạo có chứng từ, retry/hoàn và audit; monitor/heartbeat | `commerce_monitor.php`, `frontend/components/commerce-fulfillment-admin.php` |

`out_of_stock`, `maintenance`, `unknown`, giá thay đổi hoặc dữ liệu supply hết hạn sẽ chặn checkout. Bản nháp không giữ tài nguyên; Order thường có hạn trả tiền 30 phút, không giữ máy vô thời hạn. Giao diện sản phẩm hiện có **Thanh toán / Đặt trước**; popup chọn Wallet/QR khi Payment được bật. Nút đặt trước không ghi tỷ lệ nhưng popup xác nhận vẫn công khai mức cọc 50%, phần còn lại và ETA. Coupon ở workflow cũ không mặc nhiên được áp vào Commerce mới.

**Hoàn và kết quả chưa rõ:** Wallet hoàn đúng phần đã thu vào ví bằng transaction/ledger idempotent. QR do Admin hoàn ngân hàng bên ngoài rồi lưu chứng từ, không chuyển thành số dư ví. Provider timeout không chứng minh chưa tạo: phải Review/đối soát, không tự cấp lại hoặc tự hoàn. Chỉ Admin tối cao được xác nhận provider chưa tạo bằng chứng từ; các quyền vẫn kiểm lại tại backend.

### 8.2. Đặt Trước Cọc 50%

```mermaid
stateDiagram-v2
    [*] --> awaiting_deposit: Gói hết hàng, offer/ETA hợp lệ, chốt Order
    awaiting_deposit --> waiting_stock: Cọc hợp lệ, Order payment_status = partial
    waiting_stock --> ready: Admin báo có hàng, kiểm mode/stock, queue thông báo
    ready --> paid: Phần còn lại được xác minh, Order payment_status = paid
    waiting_stock --> refund_requested: Khách hủy sau ETA
    ready --> refund_requested: Quá ETA và chưa trả đủ, khách hủy
    paid --> refund_requested: Đã xác minh đủ điều kiện hoàn khi không cấp được
    refund_requested --> refunded: Admin xác nhận hoàn từng khoản theo nguồn gốc
```

Cọc `ceil(total/2)`, phần còn lại `total - cọc`, dùng VND nguyên. Mỗi preorder chứa một cấu hình/số lượng 1; không phải “mua gói còn hàng nhưng chọn trả trước một nửa”. ETA Admin đặt ở tương lai, tối đa 180 ngày. Giá snapshot không đổi theo catalog sau đặt hàng. Cọc chỉ đổi Order sang **partial**, chưa Paid và không được cấp dịch vụ. Khi đủ tiền vẫn cần bước Fulfillment riêng như mục 8.1.

Các tên trong sơ đồ là `commerce_preorders.status`, không gộp với `order_status`, `payment_status` hoặc `fulfillment_status`. Hết hạn thu cọc/phần còn lại không được tự vẽ thành một trạng thái preorder nếu service chưa lưu trạng thái đó. Nguồn: [`quote`/`create`/`available`/`cancel`/`refund`](backend/services/commerce_preorder.php), [gate trả đủ](backend/services/commerce_fulfillment.php), [schema preorder](backend/migrations/20261122_commerce_preorders.sql).

Khi có hàng, Admin xác minh khả năng cấp phù hợp chế độ kinh doanh, đặt hạn trả phần còn lại tối đa 30 ngày và enqueue email/chuông. Khách theo dõi Order, không cần chờ email mới xem trạng thái. Trước nhận khoản còn lại, backend kiểm lại availability; chế độ NCC yêu cầu supply/capacity còn hiệu lực, bằng chứng quá 5 phút phải xác minh lại. Chế độ đồ án dùng tồn hàng thủ công, không bắt buộc có nhà cung cấp. Chưa có worker tự làm mới toàn bộ inventory live, nên không mở preorder NCC chỉ bằng bật flag.

Khách có quyền hủy sau ETA khi chưa trả đủ; hệ thống chặn thu tiếp và tạo yêu cầu hoàn. Nếu đã trả đủ nhưng provider xác nhận không cấp được, hoàn theo từng Payment gốc, kể cả trường hợp cọc Wallet/phần còn lại QR. Không tự hoàn QR vào ví. Service: `backend/services/commerce_preorder.php`; cờ `commerce_preorder_enabled` phải bật và schema sẵn sàng. Release 24/11 đã ghi nhận bật module; điều đó không tự mở offer cho mọi sản phẩm.

### 8.3. Quy Trình Tồn Hàng Và Đặt Trước Trong Cpanel

#### Vòng đời từng lượt cấp dịch vụ

```mermaid
stateDiagram-v2
    [*] --> ready: Đã trả đủ, có unit và điều kiện cấp
    [*] --> blocked: Điều kiện cấp không đạt ở bước chuẩn bị
    ready --> blocked: Preflight của unit từ chối
    ready --> dispatching: Khóa và ghi ý định trước gọi adapter
    dispatching --> completed: Có kết quả và lưu service cùng hóa đơn
    dispatching --> rejected: Nguồn cấp xác nhận từ chối
    dispatching --> review: Timeout, lỗi ghi hoặc lượt cũ chưa rõ
    review --> rejected: Xác minh có chứng từ rằng chưa tạo
    review --> completed: Đối soát và liên kết đúng dịch vụ
    blocked --> ready: Đủ điều kiện retry theo thao tác quản trị
    rejected --> ready: Retry có kiểm điều kiện và audit
    blocked --> refund_requested: Đủ điều kiện mở yêu cầu hoàn
    rejected --> refund_requested: Đủ điều kiện mở yêu cầu hoàn
    refund_requested --> refunded: Xác nhận hoàn theo nguồn thanh toán gốc
```

Sơ đồ mô tả `commerce_fulfillments.status` theo từng unit. Order có thể có nhiều unit, vì vậy trạng thái tổng hợp của Order còn phụ thuộc kết quả các unit khác. Worker đưa `dispatching` bỏ dở vào Review sau ngưỡng trong source. Người vận hành phải đối soát kết quả provider trước thao tác cấp lại hoặc hoàn. [Fulfillment](backend/services/commerce_fulfillment.php) · [Unique keys và audit](backend/migrations/20261122_commerce_golive.sql)


| Bước | Admin thực hiện | Hệ thống phải giữ |
| --- | --- | --- |
| 1. Chọn đúng gói | Quản lý dịch vụ → VPS → Gói VPS hoặc Hosting → Tất cả gói → Sửa | Không chỉnh nhầm dịch vụ khách đã mua |
| 2. Chọn tình trạng | Còn hàng, Hết hàng chờ có hàng, hoặc Tạm ngừng/bảo trì | Trạng thái hàng khác trạng thái ẩn/hiện catalog |
| 3. Mở đặt trước khi phù hợp | Chỉ cho gói hết hàng; nhập ETA, lý do/chính sách và bật nhận đặt trước | Nút Đặt trước không được tạo đơn cọc nếu thiếu offer hợp lệ |
| 4. Hàng về | Chuyển gói còn hàng, xử lý từng Order đã cọc tại quản lý đơn đặt trước, chốt hạn trả còn lại | Không tự sửa ETA/snapshot của đơn cũ, không gửi mail hàng loạt do chỉ đổi gói |
| 5. Theo dõi hoàn tất | Worker xác nhận đủ tiền rồi cấp theo adapter; lỗi chắc chắn/không rõ phân nhánh riêng | Không cấp khi mới nhận 50%; không thu hoặc hoàn lần hai khi retry |

Lưu tồn hàng bằng AJAX có revision chống hai tab ghi đè; backend kiểm quyền/CSRF dưới khóa. Chuyển hết hàng không tự xóa sản phẩm, đơn, dịch vụ hoặc lịch sử. Đơn cũ cần xử lý theo trạng thái/chính sách đã lưu; không tự hủy và không tự hoàn khi cập nhật catalog.

Nguồn: [tồn hàng và đặt trước](docs/VYNXCLOUD_STOCK_PREORDER_AND_BADGE_2026-11-24.md), [biên bản phát hành](docs/VYNXCLOUD_STOCK_PREORDER_RELEASE_2026-11-24.md).

### 8.4. Phần Cũ Còn Giữ Để Tương Thích

Không dùng quy trình “giữ ví → gọi provider → chốt checkout” làm sơ đồ mua mới. Mua trực tiếp hiện tại đi qua **Order → Payment → Fulfillment** như mục 8.1. Hai sơ đồ checkout cũ được chuyển sang [tham chiếu legacy](docs/LEGACY_CHECKOUT_REFERENCE.md), không còn đặt cạnh luồng chính như hai lựa chọn mua tương đương.

| Phần còn trong source | Cách đọc đúng |
| --- | --- |
| `vps_checkout`, queue/mail và đối soát cũ | Dữ liệu/handler tương thích; gia hạn/nâng cấp và caller cũ có thể còn sử dụng, không xóa bảng |
| Cart API, `cart_id`, revision và selection | Cấu trúc nháp nội bộ/tương thích; không phải màn giỏ công khai đang hướng dẫn khách dùng |
| Entry mua cũ | Không tự gọi từ adapter Fulfillment vì có thể trừ ví lần hai; khả năng dùng để rollback phải nghiệm thu riêng |
| AI finance | Có source/policy riêng nhưng không thuộc luồng quyết định thanh toán mới; không vẽ AI duyệt tiền theo lời chat |

Các rủi ro legacy đã có phải đọc theo checkpoint ở mục 19; không lấy test Commerce mới để kết luận mọi caller cũ đã an toàn.

<a id="catalog"></a>
## 9. Catalog Và Provider

Gói VPS và Hosting được quản lý trong database/cấu hình provider, không cố định theo con số 6 gói của snapshot tháng 10. Số gói hiển thị phụ thuộc bản ghi đang bật và nguồn cấp. Chế độ trình bày có thể vẫn trừ số dư nghiệp vụ và tạo invoice, nhưng không tạo SSH/RDP hoặc máy Windows/Linux thật.

### Hai Chế Độ Kinh Doanh

| Cấu hình | Nguồn sản phẩm và cấp dịch vụ | Thanh toán / tồn hàng |
| --- | --- | --- |
| `sales_mode=project` — Demo đồ án | Gói thủ công trong database/Cpanel, adapter demo | Hàng thủ công qua `commerce_catalog_stock`; thanh toán ngoài chỉ khi có cờ duyệt riêng |
| `sales_mode=provider` — Nhà cung cấp | VPS qua adapter NCC; Hosting đối chiếu package WHM và giá bán DB đã cấu hình | Trạng thái thủ công chỉ thêm khóa, không thay bằng chứng supply NCC; thiếu/hết hạn bằng chứng là `unknown` |
| Chưa có `sales_mode` hợp lệ | Kế thừa mode/provider của module cũ | Không tự chuyển môi trường hoặc cho phép nhận tiền vì cấu hình bị thiếu |

Đổi chế độ tại `/cpanel/services/mode` cần `system.write`; không tự xóa sản phẩm hoặc đổi nguồn dịch vụ cũ. Nếu còn cọc/QR đặt trước đang chờ hợp lệ, backend chặn đổi mode để tránh nhận tiền trong sai môi trường. Order snapshot lưu mode, Payment kiểm lại mode hiện tại; mode đã đổi có thể buộc tạo đơn mới trước thu tiền.

**Demo đồ án, chế độ trình bày và môi trường thanh toán là ba khái niệm khác nhau.** Demo adapter chỉ nói về tài nguyên, không tự cho phép chuyển khoản thật; dùng SePay Sandbox cũng không tự biến dịch vụ thành live. Xem [sales mode](backend/services/sales_mode.php), [catalog stock](backend/services/commerce_stock.php), [bàn giao chế độ](docs/VYNXCLOUD_SALES_MODES_CONSOLE_2026-11-24.md).

### Quy Tắc Availability

| Trạng thái | Mua ngay | Đặt trước mới |
| --- | --- | --- |
| `available` | Được xét tiếp các điều kiện hồ sơ/giá/thanh toán | Không mở preorder chỉ vì khách muốn trả 50% |
| `out_of_stock` | Chặn | Chỉ khi bật module và có offer/ETA hợp lệ |
| `maintenance` | Chặn | Chặn |
| `unknown` | Chặn; không lấy lỗi NCC làm “còn hàng” | Chặn |

`commerce_supply` lưu bằng chứng nguồn NCC có TTL; `commerce_catalog_stock` lưu chốt hàng thủ công của shop. Hai bảng không thay thế nhau. Bỏ chốt hết hàng trong mode NCC không được biến nguồn chưa xác minh thành khả dụng. Đăng ký Waitlist là yêu cầu chờ riêng, không tự tạo Payment hoặc giữ tài nguyên vô thời hạn.

Nguồn provider được lưu theo dịch vụ và đơn. Đổi Live/Demo giữ nguồn VPS đã mua. Công cụ ẩn/hiện trong cPanel đổi `tbl_cloudvps_packages.status` ở hàng gói. Dịch vụ đã cấp và đơn cũ vẫn có bản ghi riêng, nhưng gia hạn đọc danh sách gói đang hiển thị và thanh toán phần còn lại của preorder đồ án có thể bị chặn nếu gói bị ẩn. Các luồng mua còn cần xác minh đọc trạng thái cuối dưới cùng khóa với checkout. Skill bot tự ẩn/hiện gói VPS ADM-01 đang giữ lại vì các hệ quả này. [Primitive ẩn/hiện](backend/services/admin_vps_catalog.php) · [Gia hạn](backend/controllers/client/renewvps.php) · [Điều kiện preorder](backend/services/commerce_preorder.php)

### Dữ liệu tư vấn được cập nhật thế nào?

| Nguồn | Cách cập nhật và giới hạn |
| --- | --- |
| Tra cứu catalog trực tiếp từ PHP | Với câu hỏi mà route hỗ trợ, PHP đọc lại visibility, giá bán và adapter phù hợp. Dữ liệu giá live cần khớp và có quan sát hợp lệ trong 300 giây. Dữ liệu hết hạn, lệch nguồn hoặc có thời điểm bất hợp lệ sẽ bị từ chối. Hai luồng hỗ trợ nhanh và chat quản trị có quyền tra cứu riêng. [PHP lookup](backend/services/meow_readonly.php) |
| Snapshot catalog cho bot ngoài website | CLI xuất danh sách VPS/Hosting công khai theo mode, visibility, stock và phạm vi agent/workspace. Revision là SHA-256 của danh sách gói. Hạn dùng tối đa 300 giây có thể rút ngắn theo bằng chứng supply. Lưu gói trong cPanel chỉ ảnh hưởng lần tra cứu hoặc export hợp lệ tiếp theo. Việc gửi và nhận snapshot phụ thuộc quy trình vận hành riêng. [CLI export](scripts/export-bot-public-catalog.php) · [Bộ xuất](backend/services/bot_public_catalog.php) |
| Hướng dẫn đã duyệt trong cPanel | Gói tham chiếu kiểm hash, revision bên xuất, phiên bản nguồn, route và capability. Hạn quan sát tối đa 48 giờ. Một quan sát làm mới hợp lệ chỉ gia hạn bản đã duyệt khi các pin khớp. Sửa nội dung cần xuất và duyệt bản mới. Backend vẫn lọc hướng dẫn theo quyền hiện tại của người hỏi. [Bộ đọc hướng dẫn](backend/services/admin-reference.php) |

Giá bot báo là tham khảo. Khi mua, backend dùng quote, chính sách và availability của nghiệp vụ hiện hành. Catalog, hướng dẫn và bộ nhớ phòng là ba nguồn riêng. Cập nhật dữ liệu theo các đường này giữ nguyên trọng số model và quyền truy cập của bot. [Công bố source 06/12](notes/releases/2026-12-06/README.md)

Live cần HTTPS/token/CA/contract/provider receipt và nghiệm thu riêng. Hosting cần WHM/cPanel; Cronjob cần Agency. Các danh mục này không được tự gộp thành doanh số đã xác minh khi billing chưa có bằng chứng tương đương.

<a id="dashboard"></a>
## 10. Dashboard Reseller Và Định Nghĩa Chỉ Số

### 10.1. Dashboard Dòng Tiền Và Order Hiện Hành

Nguồn chính: [finance_dashboard.php](backend/services/finance_dashboard.php), [API finance-stats](backend/controllers/admin/finance_stats.php), [giao diện](frontend/components/admin-finance-dashboard.php). Báo cáo chỉ đọc trong một snapshot transaction, cần `finance.view`.

| Chỉ số | Cách tính / ý nghĩa | Không được hiểu thành |
| --- | --- | --- |
| Nạp/bổ sung ví | Các khoản ghi nhận ở `invoices` | Chỉ tiền ngân hàng thực thu; lịch sử có thể gồm admin bổ sung/dữ liệu trình bày |
| QR Order | `commerce_payments.method=sepay`, `status=succeeded` theo `paid_at` | Khoản phải cộng thêm vào ví |
| Thanh toán bằng ví | Payment `wallet` thành công, hiển thị tách riêng | Một khoản ngân hàng vào mới |
| Tiền ghi nhận vào | Nạp/bổ sung ví + QR Order thành công | Lợi nhuận, doanh thu kế toán thuần hoặc số dư tài khoản ngân hàng |
| Orders | Đếm theo `commerce_orders`; nhóm đã trả đủ, cọc, chờ, hết hạn, Review, hủy, hoàn | Đếm invoice/Payment attempts thành số Order |
| Tiền cọc | Tập con Payment thành công ở stage deposit | Một khoản để cộng thêm lần nữa vào tổng tiền vào |
| Hoàn tiền | Yêu cầu hoàn đã `resolved` theo thời điểm xử lý, tách Wallet/QR | Tất cả yêu cầu đang chờ đều đã hoàn; tổng tiền vào đã trừ hoàn |
| Tổng ví khách | `users.money` loại nhóm quản trị/nhân viên/bot theo helper | Ví cá nhân Admin hoặc lợi nhuận có thể rút |

Tiền theo tháng căn cứ thời điểm thanh toán; Order theo tháng tạo đơn, nên hai tập không nhất thiết cùng số lượng. Dòng gần đây và đơn gần đây là các danh sách riêng có giới hạn, không phải toàn lịch sử.

JS polling mỗi **15 giây** khi tab mở, dừng khi ẩn, có backoff và giữ số cũ khi đọc lỗi. Đổi tháng không reload document. API từ chối guest/member không đủ quyền; schema/query lỗi hiện không khả dụng thay vì biến lỗi thành số 0. Không gọi helper báo cáo để settlement hoặc “sửa” số tài chính.

Xem [bàn giao dashboard](notes/FINANCE_DASHBOARD_RELEASE_2026-12-01.md). Giao diện presentation cũ cũng đã được nối báo cáo mới; mô tả cũ coi `tbl_invoices` là số Order và bỏ QR trực tiếp khỏi tiền vào không còn là định nghĩa đúng.

### 10.2. Báo Cáo Doanh Số Legacy

Trang `/cpanel/home?sales_month=2026-10`; service sales_report.php (`backend/services/sales_report.php`), quyền `finance.view`.

Giao diện hiện hành gọi `vynx_sales_monthly_report(..., true)`: tính giao dịch khi
invoice và checkout đều paid, khớp user/amount và operation thuộc
`buy|renew|upgrade`, **không lọc chế độ nguồn cấp**. Hóa đơn không đối chiếu được
vẫn báo riêng, không tự cộng vào doanh số. Giá trị mặc định cũ của helper được giữ
để tương thích công cụ đọc riêng chưa phát hành; không phải định nghĩa của UI hiện tại.

`presentation_report.php` và dữ liệu trình bày vẫn tồn tại cho các khối legacy, nhưng các khối tiền/Order hiện hành đã dùng báo cáo ở mục 10.1. Dữ liệu thực sự lưu trong DB không tự chứng minh nguồn gốc tiền thật; dữ liệu trình bày/admin bổ sung phải được phân biệt khi sử dụng kết quả.

Commerce mới có monitor riêng cho Paid chưa cấp, Review, hoàn và worker.
`sales_report.php` còn dựa `vps_checkout`, không thay báo cáo tiền/Order mới hoặc
đối soát kế toán. Không cộng đồng thời Payment và hóa đơn dịch vụ thành hai lần doanh thu.

| Chỉ số | Cách hiểu |
| --- | --- |
| Số giao dịch thành công | Số buy/renew/upgrade đủ điều kiện, không phải số VPS duy nhất |
| Doanh số đã xác minh | Tổng amount invoice tương ứng |
| Mua mới | Nhóm buy, tách renew và upgrade |
| Theo ngày | Biểu đồ và bảng số liệu trong tháng được chọn |
| Nguồn cấp | Không dùng làm điều kiện loại giao dịch đã đối chiếu khỏi UI |
| Hóa đơn chưa đối chiếu | Báo thiếu căn cứ và không cộng vào số đã xác minh |
| Lợi nhuận | Chưa hiển thị khi thiếu giá vốn từng giao dịch |

Tháng dùng thời điểm hoàn tất checkout `updated_at`, múi giờ Việt Nam, khoảng nửa mở đầu tháng → đầu tháng sau. Nếu tương lai dùng `updated_at` cho chỉnh sửa hậu kỳ phải thêm completion timestamp bất biến trước khi giữ công thức này.

Query dùng sentinel/validation để phân biệt đọc thành công nhưng rỗng với helper trả mảng rỗng khi lỗi. **Không giao dịch hợp lệ = 0; lỗi dữ liệu = không khả dụng.**

### 10.3. Tình trạng VPS

UI hiện hành dùng [vps_inventory.php](backend/services/vps_inventory.php), quyền
`dashboard.view`. VPS đọc `tbl_cloudvps`, Hosting đọc `purchased_hosting`; gồm toàn bộ
dịch vụ đã mua, không lọc theo nhà cung cấp. Helper `vps_health.php` cũ vẫn được giữ
nguyên cho các dependency đã pin, không còn là nguồn của khối UI này.

| Chỉ số | Tiêu chí |
| --- | --- |
| Tổng đã mua | Mọi bản ghi dịch vụ trong bảng tương ứng, gồm cả đã đóng |
| Active | Status active và expiry sau hiện tại |
| Expiring | Tập con active, expiry trong 7 × 86400 giây tới |
| Expired | Status non-terminal đã biết, expiry hợp lệ không sau hiện tại |
| Attention | Non-terminal còn lại: pending/suspended, expiry thiếu/sai hoặc status mâu thuẫn |
| Closed | `terminated/deleted/cancelled`; Hosting có `trash` khác 0 cũng thuộc nhóm đã đóng |

Active, Expired, Attention và Closed là các nhóm không chồng lặp; Expiring nằm
trong Active, không cộng thêm lần nữa để tạo tổng. Count và lịch sử VPS dùng cùng
tiêu chí; tham số `health` nhận một trong `total|closed|active|expiring|expired|attention`
và được giữ qua tìm kiếm/phân trang. Tên nguồn cấp không được dùng để suy ra sức khỏe dịch vụ.

Panel phản ánh **DB tại lúc tải**, không phải uptime/power status provider. CPU/RAM/uptime chung đo máy chạy web, không đo máy VPS đang bán.

<a id="kiem-tra-van-hanh-24h"></a>
### 10.4. Skill Kiểm Tra Vận Hành Mỗi 24 Giờ

Đây là tác vụ phần mềm đọc DB và áp dụng quy tắc nghiệp vụ, không phải lời nhắc
Codex, fine-tuning hoặc model tự đoán số liệu. Khi mở báo cáo, UI đọc dữ liệu hiện
tại; kết quả kiểm tra theo lịch là một snapshot riêng, có mốc hoàn tất và mốc kế tiếp.
Thay đổi đơn hàng/dịch vụ trong DB không cần sửa các con số trong source.

```mermaid
flowchart TD
    A["Nhịp lịch 5 phút"] --> B{"Đủ 86400 giây kể từ lần thử trước?"}
    B -->|"Chưa"| C["Kết thúc, không truy vấn DB"]
    B -->|"Đủ"| D["Kiểm cấu hình, nguồn và quyền; lưu trạng thái đang chạy"]
    D --> E["Đọc tổng hợp đơn và toàn bộ dịch vụ đã mua"]
    E --> F{"Có dấu hiệu cần xem xét?"}
    F -->|"Có"| G["Kiểm lại quyền; tạo thông báo chung có chống trùng"]
    F -->|"Không"| H["Lưu kết quả hoàn tất và mốc kế tiếp"]
    G --> H
    D -->|"Lỗi sau khi đã ghi nhận lần thử"| I["Giữ kết quả chưa xác minh; không tự thử lại trong kỳ"]
    E -->|"Lỗi"| I
```

| Mục | Cơ chế hiện hành |
| --- | --- |
| Dấu hiệu theo dõi | Sắp hết hạn trong 7 ngày, đã hết hạn, trạng thái cần chú ý; đơn paid chưa ghi hoàn tất, không giới hạn tháng tạo đơn |
| Kỳ kiểm tra | Chặn bằng state 86400 giây; heartbeat 5 phút nên mốc thực tế có thể muộn thêm một nhịp, ngoài chậm trễ hệ điều hành |
| Phạm vi người nhận | Tài khoản `meowadmin` hiện được chọn, còn hoạt động và có `finance.view` cùng `dashboard.view`; không tự mở cho mọi staff |
| Nội dung chuông | Sự kiện chung, không nhúng số liệu tài chính; số dấu hiệu khác số thông báo. Không có dấu hiệu thì vẫn lưu lần kiểm tra nhưng không gửi chuông |
| Lưu trạng thái | Khóa độc quyền, ghi nhận lần thử trước khi thu thập; lỗi chưa rõ không bị tự chạy lại liên tục. Không xóa/reset state để ép chạy lại |
| Giới hạn | Không tự sửa đơn, cấp lại dịch vụ, hoàn tiền hay kết luận nguyên nhân; thay code nguồn phải rà và cập nhật pin, không tự chấp nhận code mới |

**Kiểm thử thủ công, không tạo giao dịch mới:**

1. Dùng tài khoản được phép, mở phòng Meow-AI cPanel và nút **So sánh VPS và Hosting**.
2. Đối chiếu tổng đã mua với lịch sử VPS/Hosting; phân biệt tổng dịch vụ với số đơn tạo trong kỳ.
3. Đổi các tab **Gói**, **Tháng trước**, **Cần kiểm tra**; xem mốc đọc và phạm vi thay vì cộng các nhóm khác nghĩa.
4. Mở **Kiểm tra 24 giờ** để xem lần hoàn tất/mốc kế tiếp; không coi `running`, `unknown` hoặc thiếu dữ liệu là kết quả 0.
5. Kiểm tra chuông nếu có dấu hiệu; không chuyển tiền, đổi hạn dịch vụ hoặc tạo đơn giả trong DB đang phục vụ để ép cảnh báo.

Lệnh kiểm source an toàn: `php -n tests/cpanel-monitor-release.php`.
Nghiệm thu đã có SQL cách ly 294 kiểm tra, UI cách ly 110 kiểm tra và kiểm tra
triển khai/khôi phục có phạm vi; các số đếm có giao nhau, không cộng thành tổng.
Đã xác nhận lượt chạy theo lịch và thông báo trong DB; chưa thay thế nghiệm thu
mọi trang bằng phiên khách thật. Không gọi model trong các bài kiểm tra của đợt này.

<a id="meow-ai"></a>
## 11. Meow-AI, Chat Khách Và Chat Admin

### 11.1. Ba luồng hỗ trợ và trợ lý

| Luồng | Ai thấy và cách xử lý | Hành động được ghi |
| --- | --- | --- |
| **Hỗ trợ nhanh** ở Landing/Console | Khách vãng lai hoặc thành viên, ràng buộc visit/session. Khi có nhân viên trực, ưu tiên người. Nhánh bot dùng ngữ cảnh hỗ trợ riêng. | Tin khách, câu trả lời đã kiểm và receipts cùng hội thoại. |
| **Ticket Console** | Ticket của chủ tài khoản. Nhân viên xử lý trong cPanel. Worker chuyên sâu riêng có thể trả lời các lượt thuộc phạm vi đã bật và nhường nhân viên khi cần. | Câu trả lời từ bot theo guard, giữ OPEN. Handoff cần thông báo thực tế. |
| **Meow-AI cPanel** | Phòng theo owner quản trị, kiểm quyền ở từng action. Có hướng dẫn, một số phép đọc có giới hạn và quy trình xem trước/xác nhận phản hồi ticket khi đủ điều kiện. | Chỉ thực thi lệnh đã định nghĩa sau xác nhận và kiểm lại quyền. |

```mermaid
flowchart TD
    subgraph SUPPORT["Hỗ trợ nhanh của khách"]
        direction TB
        U["Khách gửi tin"] --> G["Kiểm visit / session / CSRF; lưu tin khách"]
        G --> D{"Ca hỗ trợ hiện tại"}
        D -->|"Có nhân viên hoặc AI tắt"| H["Nhân viên trả lời ticket chat nhanh"]
        D -->|"AI"| J["Reserve job theo tin nguồn và revision ca"]
        J --> T{"Transport hỗ trợ riêng được chọn?"}
        T -->|"Có"| B["Adapter hỗ trợ: identity / quota / kiểm phản hồi"]
        T -->|"Không"| CP["Kiểm capabilities bridge Meow"]
        CP --> Q{"PHP có câu trả lời public phù hợp?"}
        Q -->|"Có"| R["Câu trả lời PHP trong public scope"]
        Q -->|"Không"| API["Bridge vynx_support_v1, không quyền admin"]
        B --> V["Kiểm lại ticket / visit / job / ca trước commit"]
        R --> V
        API --> V
        V --> O["Chỉ lưu câu bot còn hợp lệ, hoặc báo AI không sẵn sàng"]
    end
    subgraph ADMIN["Phòng AI quản trị"]
        direction TB
        A["Người có quyền ai.chat"] --> AG["Kiểm quyền action / owner phòng / cấu hình bridge"]
        AG --> AQ{"PHP có phép đọc admin phù hợp?"}
        AQ -->|"Có"| AR["Đọc dữ liệu theo RBAC, dựng câu trả lời PHP"]
        AQ -->|"Không"| AA["Bridge vynx_admin_v1: history và memory đúng owner"]
        AR --> AV["Kiểm lại quyền và phòng, lưu đúng hội thoại"]
        AA --> AV
    end
```

Sơ đồ chỉ các nhánh hỗ trợ/bridge của bản phát hành; không vẽ staging/read-gateway như đường mặc định. **Không có cạnh từ chat khách sang phòng admin hoặc API sửa tiền.** Adapter hỗ trợ lỗi không có nghĩa tự được chuyển sang chat admin; thiếu quyền, capabilities sai hoặc job hết hiệu lực có thể kết thúc mà không lưu câu bot. Tin khách đã lưu không bị coi là mất chỉ vì AI lỗi.

`support_ai.php` thử transport hỗ trợ riêng trước; nếu không được chọn mới kiểm bridge rồi xét câu trả lời PHP public. Phòng quản trị có owner/history riêng và cũng kiểm bridge trước nhánh trả lời thông thường. Không vẽ internals của model/grounding guard bên dịch vụ khác như thể đã xác minh từ repo Vynx. Nguồn: [controller chat phát hành](backend/controllers/public/support_chat.php), [support AI](backend/services/support_ai.php), [transport](backend/services/basjoo_trial.php), [Meow service](backend/services/meow_ai.php), [controller quản trị](backend/controllers/admin/meow_ai.php).

**Giá/báo cáo lấy trực tiếp ở PHP** không đồng nghĩa model có quyền live lookup. Request hội thoại chuyển sang bridge Meow là **chat-only**, capability `actionsEnabled=false`; không tự gọi legacy executor. Dependency đã phát hành gồm `basjoo_trial.php` và `basjoo_navigation.json`; tên file legacy có chữ trial không phải lệnh bật canary, không chứa cấu hình private/credential trong README và không chứng minh provider đang sẵn sàng.

PHP hỗ trợ catalog một tháng, tối đa hai gói theo một số tiêu chí, cùng adapter/margin/cách làm tròn checkout, cache live không quá 300 giây. Khi demo phải nói rõ mô phỏng, không chốt giá live.

Một số hướng dẫn lấy route đã xác minh bằng `vynx_url`. Một số báo cáo admin chỉ đọc kiểm tra lại DB/RBAC, có nhãn thời gian và phạm vi. Dashboard có thống kê tháng **không có nghĩa bot đã hỗ trợ mọi câu hỏi theo tháng**.

### 11.2. Chat hỗ trợ

Scope `vynx_support_v1`, actor customer, role hội thoại staff. Lịch sử gần nhất được PHP dựng từ đúng visit/chat, không lấy public role tự khai. Nếu có người có quyền check-in thì phân luồng người; tắt tab/online không thay check-out.

Reserve/commit khóa phiên bản ca trực và nguồn tin, hủy response cũ khi chat đã kết thúc, có tin mới hoặc ca trực thay đổi. Bridge nhận `context.conversation` dạng `speaker/message`; không truyền đồng thời với `context.history` gây mơ hồ. Hành vi model/host Meow phải đối chiếu repo và runtime trợ lý riêng, không dùng version trong hồ sơ cũ làm chứng nhận hiện tại.

#### Nhớ Hội Thoại Tạm Thời

```mermaid
flowchart TD
    OPEN["Mở widget trong tab hiện tại"] --> BOOT["Bootstrap visit cùng phiên/danh tính, kiểm quyền server"]
    BOOT --> CHAT["Tải hội thoại hiện có hoặc chờ tin đầu tiên"]
    CHAT --> RELOAD["Chuyển trang / F5 / tải lại bỏ cache"]
    RELOAD --> KEEP["Không gọi end; giữ token tạm cùng tab"]
    KEEP --> OPEN
    CHAT --> CLOSE["Nhân viên đóng chat nhanh, ticket closed"]
    CLOSE --> ASK{"Khách có cần hỗ trợ tiếp?"}
    ASK -->|"Tiếp tục"| CONT["Backend mở lại cùng ticket, không tạo bản sao"]
    CONT --> CHAT
    ASK -->|"Không / chủ động kết thúc"| END["end_reason=user, server kiểm visit/phiên"]
    END --> DONE["Dọn đúng hội thoại và đánh dấu visit ended"]
```

Đây là vòng đời **chat nhanh**, không phải ticket thường hoặc memory phòng quản trị. Đổi tài khoản/session hết hạn có thể chặn khôi phục; đóng tab có thể mất token, không tự xóa tin trên server. Nguồn: [lifecycle](backend/services/support_chat_lifecycle.php), [widget](frontend/public/assets/js/landing-support-chat.js), [bản sửa nhớ chat](notes/QUICK_SUPPORT_TEMPORARY_MEMORY_2026-12-01.md).

| Thao tác | Hành vi hiện hành |
| --- | --- |
| Chuyển trang, F5, tải lại bỏ cache | Không tự gửi `end`; mở lại widget tải tin server của visit hiện có trong cùng tab/phiên |
| Nhân viên đóng ticket chat nhanh | Hỏi khách có cần hỗ trợ tiếp; không đồng nhất với khách chủ động kết thúc/xóa |
| Khách chọn Tiếp tục | Mở lại ticket đang closed dưới khóa, giữ lịch sử, không tạo bản sao và không hạ trạng thái answered |
| Khách chọn Không/Kết thúc | Gửi `end_reason=user`; kết thúc visit và dọn đúng hội thoại theo lifecycle hiện có |
| Đổi tài khoản, session hết hạn/thu hồi | Không tự nối sang chat của danh tính/phiên trước |

Browser chỉ giữ token tạm trong `sessionStorage`, chia theo ứng dụng và principal; không lưu nội dung, bản nháp, liên hệ hay ticket ID ở đó. Server vẫn kiểm visit/session/ownership; token trong storage không thay quyền backend. Đóng tab có thể mất token nhưng không tự xóa tin server; chưa có khôi phục đa thiết bị hoặc chính sách TTL dọn chat mới.

Nếu storage bị chặn, chat dùng được ở trang hiện tại nhưng không cam kết khôi phục qua điều hướng. Không tự mở popup khi chuyển trang; không coi bootstrap nền là khách đã xem. Hội thoại đã bị bản cũ xóa không tự được phục hồi. Nguồn: [bàn giao nhớ chat](notes/QUICK_SUPPORT_TEMPORARY_MEMORY_2026-12-01.md).

#### Đang Soạn Tin, Đã Gửi, Đã Nhận, Đã Xem

| Tín hiệu | Bằng chứng sử dụng |
| --- | --- |
| Đang soạn tin | Nhân viên đang nhập hoặc job bot còn xử lý; hiển thị sát ô nhập, không chiếm tiêu đề chat; typing nhân viên hết hạn khi không cập nhật |
| Đã gửi | Backend đã lưu và xác nhận tin, không chỉ browser đã bấm gửi |
| Đã nhận | Phía nhận báo cursor nhận vào trình duyệt; bot có job được tiếp nhận |
| Đã xem | Tin ở vùng nhìn thấy với focus/không ẩn; phía bot dựa hoàn thành job trả lời, không chứng minh con người đã đọc hiểu |

Mốc nhận/xem chỉ tăng, giới hạn đúng tin/đúng hội thoại. Widget polling khoảng 5 giây; presence nhân viên khoảng 3 giây, không phải WebSocket realtime cho mọi trạng thái. Read notification không thay receipt tin chat. Bảng `vynx_support_chat_receipts` lưu cursor/typing, không lưu bản sao nội dung hoặc credential. Xem [bàn giao receipts](notes/QUICK_SUPPORT_RECEIPTS_RELEASE_2026-12-01.md).

#### Ticket Và Email Phản Hồi

Ticket thường và chat nhanh dùng chung một số bảng nhưng khác channel/vòng đời. Helper phản hồi ticket thường lưu reply/trạng thái/thông báo trong transaction rồi enqueue email, tránh chờ SMTP/internal HTTP ngay trong request đã lưu thành công. Không suy một email gửi chậm là khách chưa nhận tin trong web. Lỗi ở luồng legacy khác vẫn cần kiểm riêng, không mô tả toàn bộ ticket là exactly-once. Source: [ticket_reply.php](backend/services/ticket_reply.php), [bàn giao ticket/Google](notes/TICKET_GOOGLE_THEME_RELEASE_2026-12-01.md).

### 11.3. Phòng quản trị và bộ nhớ

Scope `vynx_admin_v1`, actor admin, role hội thoại manager, room gắn owner từ session. Chỉ lịch sử đã hoàn tất và archive ID/revision được allowlist mới dùng được.

Archive đồng bộ snapshot; restore/delete thu hồi, có outbox metadata và tombstone. Khi remote offline, loại khỏi allowlist ngay không đồng nghĩa đã xóa vật lý tại remote/provider. Không dùng shared/global memory của dashboard Meow làm bộ nhớ Vynx.

### 11.4. Năng lực và giới hạn

Bot được tư vấn, hướng dẫn, xem báo cáo có nguồn và đề xuất theo phạm vi đã duyệt. Luồng hội thoại dùng capability riêng. Phản hồi ticket do quản trị viên duyệt đi qua workflow có snapshot và receipt. Module tài chính có proof/policy/executor riêng, với các phép đọc đã nghiệm thu theo phạm vi canary. Quyền điều chỉnh ví, hoàn tiền, quản lý vai trò, cấp/xóa máy và nhập cấu hình thuộc các handler quản trị/nghiệp vụ tương ứng.

#### Quản trị viên xem trước và xác nhận trả lời ticket

```mermaid
sequenceDiagram
    actor A as Người có quyền
    participant R as Phòng Meow-AI cPanel
    participant P as PHP ticket workflow
    participant D as Ticket và audit
    A->>R: Chọn ticket và đọc ngữ cảnh được phép
    R->>P: Xin bản nháp hoặc tự sửa nội dung
    P->>P: Kiểm phiên, quyền, owner phòng và snapshot
    P-->>A: Xem trước nội dung và quyền xác nhận một lần
    alt Người dùng xác nhận
        A->>P: Gửi xác nhận đã ràng buộc
        P->>D: Khóa ticket và kiểm lại actor cùng snapshot
        alt Còn đúng bản xem trước
            P->>D: Lưu reply và xác minh bằng receipt
            P-->>A: Trả trạng thái đã lưu hoặc cần đối soát
        else Phiên, quyền hoặc ticket đã đổi
            P-->>A: Từ chối và yêu cầu mở bản xem trước mới
        end
    else Hủy hoặc hết hạn
        P-->>A: Kết thúc bản xem trước
    end
```

Luồng này dùng hành động `ticket_read`, `ticket_suggest`, `ticket_draft`, `ticket_confirm`, `ticket_cancel` và `ticket_status` trong cấu hình được duyệt. Sau khi lưu phản hồi quản trị theo workflow, receipt của luồng này ghi ticket `answered`. Worker tự động B13 có contract khác và giữ `open`. [Router action](backend/controllers/admin/meow_ai.php) · [Xem trước và xác nhận](backend/services/admin-ticket-workflow.php) · [Nghiệp vụ ghi](backend/services/ticket_workflow_business.php)

<a id="ticket-b13"></a>
#### Ticket chuyên sâu B13

```mermaid
flowchart TD
    Turn["Tin mới của chủ ticket Console"] --> Gate{"Phạm vi lượt, trạng thái, quyền và claim còn hợp lệ?"}
    Gate -->|"Ngoài phạm vi hoặc đã được người xử lý"| Leave["Dừng job ở lượt này"]
    Gate -->|"Hợp lệ"| Intent{"Phân loại và thu tối thiểu dữ liệu"}
    Intent -->|"Nhạy cảm, rủi ro hoặc ngữ cảnh thiếu"| Staff["Phản hồi an toàn và giao nhân viên theo chính sách"]
    Intent -->|"Đã trả tiền, chưa nhận dịch vụ, thiếu link"| Repeat{"Có đủ hai câu nhắc do backend tạo?"}
    Repeat -->|"Chưa đủ"| Ask["Mời mở Đơn hàng của tôi và gửi link chi tiết"]
    Repeat -->|"Đã đủ"| Staff
    Intent -->|"Có tham chiếu hợp lệ"| Owner["Lọc đúng chủ trước khi đọc trạng thái"]
    Owner --> Reply["Dựng trạng thái tại server, chỉ sinh phần đủ điều kiện"]
    Ask --> Commit["Kiểm lại claim, nguồn tin, quyền và trạng thái"]
    Reply --> Commit
    Staff --> Commit
    Commit --> Open["Lưu phản hồi hợp lệ, giữ OPEN và báo người khi có handoff"]
```

Worker revision **3** được triển khai trong đợt riêng lúc **18:27 ngày 06/12/2026 UTC+07**. Hồ sơ ghi nhận lượt chạy theo lịch và 33 pin source đã đối chiếu. Ba lượt kiểm tra tổng hợp riêng sau triển khai đã lưu job thành công. Hai câu đầu hỏi đúng link chi tiết qua [Đơn hàng của tôi](https://vynxcloud.me/customer/orders) và nhắc tập trung. Lượt thứ ba chuyển nhân viên theo quy tắc và ticket vẫn OPEN. Ba lượt này dùng nhánh câu hỏi do PHP kiểm soát, với 0 lượt thử model mới.

Trước đó, ba yêu cầu tổng hợp đã lược dữ liệu nhạy cảm đạt kiểm thử sinh phản hồi có giới hạn. Trạng thái thanh toán/cấp dịch vụ tiếp tục do server dựng từ dữ liệu được phép. B13 không đổi suy luận xưng hô tự nhiên. Trong lần QA, lượt thứ ba cần tải lại trang để thấy phản hồi. Mã worker và hồ sơ thuộc đợt phát hành riêng của trợ lý. [Source website liên quan](backend/services/ticket_workflow_business.php) · [Repository trợ lý](https://github.com/EmBeHocCode/Bot-MeowBibi)

**Bản sửa UI ngày 07/12:** fixture tái hiện hai lỗi cập nhật phía khách: quay lại tab chưa đọc ngay tin mới; xác nhận gửi tin đẩy cursor qua một phản hồi bot chưa đọc. Source mới chỉ tiến cursor từ batch đọc hợp lệ, chèn tin theo ID và chống trùng; đồng bộ ngay khi quay lại tab, có focus, online hoặc khôi phục BFCache. Mỗi view chỉ có một lượt đọc đang chạy; rời trang hủy lượt đọc. Lỗi đọc có backoff tối đa 30 giây; gửi tin chưa nhận xác nhận không tự gửi lại. Giữ vị trí đang đọc, nội dung sao chép và liên kết an toàn. Không đổi API, DB, quyền hay worker B13.

[Bộ kiểm thử UI](tests/ui/ticket-live-refresh.cjs) chạy bảy tình huống bằng Edge/Playwright với request bị chặn và dữ liệu giả. Kiểm tra độc lập 19 ca và ảnh 1440/390/320 px bổ sung bằng chứng về lifecycle, tranh chấp cursor và giao diện; không cộng các ca chồng nhau. Chạy bằng `VYNX_TEST_PLAYWRIGHT=<đường dẫn module playwright>` và `node --test tests/ui/ticket-live-refresh.cjs`. Đây chưa phải kiểm thử đăng nhập và hội thoại thực tế trên production. Bản UI thuộc commit `579071c6` đã được triển khai có phạm vi lúc **19:24 ngày 07/12 UTC+07**: hash source và ACL gốc khớp, 123 pin/35 tài liệu được kiểm lại, trang chủ và đăng nhập trả HTTP 200. Không đổi DB, worker hay restart dịch vụ. Bộ rollout đạt 38 tình huống/214 kiểm tra cục bộ; fixture ACL khác thư mục cha và qua hai phiên SSH đã được kiểm trên Azure trước lần áp dụng cuối. Lần áp dụng đầu gặp lỗi ACL đã được khôi phục về đúng baseline trước khi phát hành lại; không coi lần lỗi là pass.

Repository Bot-MeowBibi hiện ở chế độ **private** theo chủ dự án. Liên kết source bot trong tài liệu cần quyền truy cập; repository website công khai không chứa source bot private, cấu hình runtime, dữ liệu khách hàng hoặc bằng chứng triển khai nội bộ.

<a id="ticket-operations"></a>
#### Điều phối ticket ngày 08/12/2026

**Trạng thái: đang nghiệm thu, chưa bật trên production.** Worker B13 ở mốc lịch sử trên vẫn là bản đang chạy; không suy trạng thái phát hành từ việc có source trong repository.

**Giao diện độc lập đã triển khai lúc 13:37 ngày 08/12/2026 UTC+07:** bản UI-only tách khỏi API điều phối, gồm hai view ticket và hai asset `ticket-composer-ui.js/.css`. Một hàng gợi ý cuộn/vuốt/kéo ngang chỉ điền vào ô trống, không tự gửi hoặc ghi đè bản nháp. Liên kết Đơn hàng/VPS/Hosting phía khách và thông tin phụ phía quản trị mở khi cần. Màu nền, chữ, viền và điểm nhấn kế thừa token theme thật của web, có cả sáng/tối, không đặt bảng màu riêng. Không có nút phân công, ưu tiên hay bàn giao giả khi backend chưa bật. Hai view native trong source hiện dùng bản độc lập này, không tự nạp `ticket-operations.js`; mã điều phối vẫn được giữ để nghiệm thu riêng. Source 3/3, browser fixture 161/161 gồm kiểm tra màu với 12 ảnh ở 320/390/1440 px, regression gửi/polling 7/7 và bộ cài/khôi phục cục bộ 167 kiểm tra/11 tình huống đạt. Production strict preflight, apply và verify đạt: đúng bốn hash runtime, giữ chính xác quyền file, 124 pin/35 tài liệu; JS/CSS công khai đúng nội dung và HTTP 200, trang chủ/đăng nhập 200 giữ security headers, B13 Ready/0 và health AWS 200. Không đổi DB/worker hoặc restart dịch vụ. Fixture không thay thế kiểm thử ticket có đăng nhập trên production; bước này **chưa thực hiện**. Lần preflight đầu bị chặn trước source writes vì kế thừa ACL của vùng tạm, được giữ làm bằng chứng, không gọi là pass.

Kiểm thử có thể chạy lại: `node --test tests/ui/ticket-composer-source.cjs`. Bộ [browser UI](tests/ui/ticket-composer-browser.cjs) dùng Edge, `VYNX_PLAYWRIGHT_PATH` trỏ module Playwright và `VYNX_PHP_BINARY` trỏ PHP; chạy từ gốc repo với `node tests/ui/ticket-composer-browser.cjs --out <thư-mục-kết-quả-riêng>`. Nó render template bằng dữ liệu giả, chặn mọi request trình duyệt và không nạp bootstrap/DB website.

**Cập nhật vận hành 08/12/2026, 12:45 UTC+07:** bản trước thay đổi đã phục hồi; bảy file cũ và 124 pin nguồn vẫn khớp, bốn file mới được giữ trong vùng cách ly. Bộ cài sửa đổi đã qua kiểm thử cài/rollback cách ly trên Azure, nhưng lần cài thật mới bị chặn **trước khi ghi source**: thứ tự các mục ACL của file tạm khác ACL lịch sử, dù tập quyền giống nhau. Không hạ chốt xác minh hoặc sửa quyền file web để ép chạy. Không có file ứng dụng nào bị thay trong lần thử này; không tạo journal/flag mới hay kích hoạt B16. Cấu hình OFF cũ được giữ riêng, thiếu cờ mới vẫn được xử lý là OFF. B13 vẫn bật/Ready với kết quả gần nhất 0; web và health bot trả 200. Năm khả năng dưới đây **chưa phát hành hoạt động**. Các bảng additive, bản sao và bằng chứng giữ nguyên; không thử thêm model, thay schema hay restart service trong đợt này.

| Khả năng | Thao tác thực tế và ranh giới |
| --- | --- |
| Phân loại | Khách chọn nhóm yêu cầu hoặc nhập tự do; nhân viên điều chỉnh phân loại. Chọn gợi ý không tự gửi tin hay làm mất bản nháp. |
| Ưu tiên | Nhân viên đặt bình thường/cao; worker chỉ dùng lý do nghiệp vụ hữu hạn và dữ kiện được phép, không tin một câu chat như bằng chứng thanh toán. |
| Điều phối người | Người có `ticket.write` tiếp nhận, giao nhân viên đủ quyền hoặc bỏ phân công; thay đổi được kiểm lại phiên, quyền và revision. |
| Bot hỗ trợ an toàn | Liên kết rõ đơn/VPS/Hosting thuộc chủ ticket; worker dùng context đã xác minh và kiểm lại trước khi lưu. Không đoán đơn gần nhất, không tự hủy/hoàn tiền/sửa máy. |
| Bàn giao | Khách chủ động yêu cầu nhân viên; mode chờ/người xử lý và audit được lưu bền. Nhân viên nhận hoặc trả lời thì lượt AI đang soạn không được gửi tiếp; chỉ explicit release hợp lệ mới cho bot tiếp tục. |

**Giao diện thu gọn:** phía khách có một hàng gợi ý vuốt/cuộn/kéo ngang trên composer; không xếp chồng. Liên kết đối tượng mở khi cần. Phía quản trị chỉ hiện tóm tắt và nút **Điều phối**; nhóm phân loại/ưu tiên/phân công nằm trong phần mở rộng, tự thu sau thao tác thành công. Dùng được ở trang ticket native và công cụ ticket trong cPanel Meow-AI; không dựng thêm một dashboard riêng. Chat tự do và polling hiện có được giữ nguyên.

```mermaid
flowchart TD
    C["Khách chọn hoặc nhập vấn đề"] --> O["Chọn đúng đơn hoặc dịch vụ chính chủ"]
    O --> G{"Phiên, ownership và revision còn hợp lệ?"}
    G -->|Không| R["Từ chối hoặc yêu cầu làm mới; không tự thử lại"]
    G -->|Có| M{"Bot hay người đang phụ trách?"}
    M -->|Bot| B["Đọc context hữu hạn; hỗ trợ hoặc hỏi bổ sung"]
    B --> V["Kiểm lại snapshot và điều phối trước khi lưu"]
    V --> P["Reply, thông báo, job và audit trong transaction"]
    M -->|Chờ hoặc có nhân viên| H["Nhân viên tiếp nhận và xử lý"]
    H --> S["Chặn AI đang chờ; giữ lịch sử"]
    S --> E["Trả về bot chỉ bằng thao tác rõ ràng, đủ điều kiện"]
    E --> G
```

API bổ sung `ops_state`/`ops_update` vào hai endpoint ticket hiện có; đây không phải quyền thực thi SQL hay công cụ tài chính cho model. Hai bảng additive lưu trạng thái điều phối và sự kiện, không sao chép transcript/contact vào audit. Ticket và nguồn tin vẫn ở các bảng gốc; không backfill/xóa lịch sử. Thao tác có khóa ticket, CAS, request key chống lặp; kết quả UNKNOWN yêu cầu đọc lại, không tự gửi lại mutation. Đơn/dịch vụ mất ownership bị ẩn khỏi response nhưng không chặn yêu cầu gặp nhân viên; lỗi SQL không được giả thành "không có đơn".

Phạm vi tự động giữ watermark ticket `>54` và nguồn tin `>263`; ticket cũ vẫn quản lý bằng người, không hiển thị lời hứa bot sẽ tự trả lời. Nhân viên bỏ phân công ticket cũ đưa về hàng chờ người. Lịch worker một phút hiện có chưa được thay bằng xử lý tức thời; tốc độ còn phụ thuộc hàng đợi, DB, model và polling.

Nghiệm thu hiện có: backend FakeDB 392 kiểm tra, parser/session/ownership unit, UI thu gọn 297 kiểm tra/36 ảnh (320/390/1440, sáng/tối), SQL cách ly 169 kiểm tra/15 tình huống và private cycle 12 kiểm tra. PHP fixture 8.2.34 trùng Azure; MariaDB fixture 11.4.14 khác patch Azure 11.4.9. Các kiểm tra có phần chồng nhau, không cộng thành số hội thoại. Luồng HTTP đăng nhập bằng tài khoản synthetic đã PASS 56 kiểm tra trong môi trường network-none, không gọi provider/model thật; đây là HTTP-only, chưa nghiệm thu browser đăng nhập. Rollout chưa hoàn tất, tính năng chưa bật production; không dùng task/health 0 làm bằng chứng khách đã nhận phản hồi. Đợt này không cấp thêm ngân sách Gemini.

Source: [service điều phối](backend/services/ticket_operations.php), [API/session/ownership](backend/services/ticket_operations_http.php), [migration additive](backend/migrations/20261208_ticket_operations.sql), [UI](frontend/public/assets/js/ticket-operations.js), [kiểm thử backend](tests/ticket-operations.php), [kiểm thử UI](tests/ticket-operations-ui.cjs).

<a id="admin-review-skill"></a>
### Skill quản trị đánh giá

Skill này thực hiện **duyệt đánh giá đang chờ** và **ẩn đánh giá đã duyệt** ngay trong cPanel Meow-AI. Đây là thao tác PHP có kiểm soát, **không cần gọi Gemini** và không để model quyết định quyền, ID hay dữ liệu ghi. Không mở quyền xóa, sửa nội dung, thay số sao, duyệt hàng loạt hoặc thay đổi giao dịch. Quản trị có thể nhập `Mở đánh giá`, `Duyệt đánh giá #42`, `Ẩn đánh giá #42` hoặc dùng nút Đánh giá. Câu lệnh chỉ mở công cụ và chọn bản ghi, chưa thực hiện ghi.

1. Danh sách chỉ gửi ID, trạng thái, số phiên bản và số sao; đọc tối đa 20 mục mỗi trang. Muốn xem nội dung, mở liên kết tới đúng bản ghi trong trang kiểm duyệt gốc, vẫn kiểm tra quyền như trước.
2. Chọn thao tác, nhập lý do nếu ẩn, rồi xem trước chuyển trạng thái. Server giữ kế hoạch trong phiên và phát token một lần, hiệu lực 120 giây. Không ghi đánh giá hoặc audit ở bước xem trước.
3. Bấm xác nhận riêng. Server kiểm tra lại phiên đăng nhập được theo dõi, quyền `ai.chat` + `content.write`, vai trò gốc, cờ triển khai và phiên bản đánh giá trong transaction. Token khác phiên, đã dùng, quá hạn hoặc bản ghi thay đổi đều không được ghi.
4. Service kiểm duyệt gốc lưu trạng thái và sự kiện audit trong cùng transaction, trả biên nhận gồm ID, trạng thái, phiên bản mới và ID audit. Không sửa nội dung/số sao; duyệt không bảo đảm luôn xuất hiện công khai nếu điều kiện hiển thị khác không đạt.
5. Nếu mất phản hồi xác nhận, UI báo **chưa xác định kết quả**, khóa thao tác tiếp và dẫn tới đúng đánh giá để kiểm tra. Không tự gửi lại hay đoán đã thành công. Cờ private mặc định OFF; sau khi từng bật chỉ tắt cờ khi cần xử lý sự cố, không đảo ngược dữ liệu đã ghi.

```mermaid
sequenceDiagram
    participant A as Quản trị
    participant U as Công cụ cPanel
    participant P as PHP xác thực
    participant D as MariaDB
    A->>U: Chọn đánh giá và thao tác
    U->>P: Yêu cầu xem trước kèm CSRF
    P-->>U: Kế hoạch và token 120 giây
    Note over P,D: Chưa thay đổi đánh giá
    A->>U: Xác nhận riêng
    U->>P: Token dùng một lần
    P->>D: Khóa và kiểm lại actor, phiên, revision
    D-->>P: Trạng thái mới và audit cùng transaction
    P-->>U: Biên nhận đã lưu
    U-->>A: Kết quả và link đúng bản ghi
```

Source: [workflow](backend/services/admin-review-workflow.php), [service kiểm duyệt](backend/services/customer_reviews.php), [controller](backend/controllers/admin/meow_ai.php), [UI](frontend/public/assets/js/meow-ai-admin.js). Kiểm thử: [96 kiểm tra session/FakeDB](tests/admin-review-workflow.php), [25 kiểm tra MariaDB cách ly](tests/admin-review-workflow-mysql.php), [10 tình huống UI](tests/ui/meow-review-workflow.cjs), [harness HTTP](tests/checkout-http.php). HTTP với ba phiên đăng nhập được theo dõi đạt **29/29**: ghi duyệt/ẩn, đối chiếu audit/receipt, chặn CSRF/khác phiên/replay/đổi vai trò/stale và mở đúng bản ghi ngoài trang đầu. Môi trường network-none dùng Composer vendor thật, mail trap và DB tổng hợp; không truy cập khách thật hoặc gọi provider. Các bộ có phần chồng nhau, không cộng thành một tổng. SQL fixture riêng có autoload thay thế rõ ràng. Cả hai fixture dùng PHP 8.2.34/MariaDB 11.4.14, không phải bằng chứng full website trên MariaDB 11.4.9 production. Hai lỗi khởi tạo fixture và một ca seed lệch múi giờ đã được lưu riêng; không tính lại các lần lỗi thành pass.

**Đã bật trên Azure ngày 07/12/2026, khoảng 21:40 UTC+07.** Chỉ triển khai sáu file runtime thuộc commit `46004c06`, không copy toàn bộ HEAD. Kiểm tra cài OFF, bật cờ và xác minh ở phiên SSH mới đều đạt: 124 pin nguồn/35 tài liệu, source và ACL đúng, helper đọc cờ cho actor admin giả lập nhưng từ chối member/ai_bot/admin bị khóa. Ticket worker B13, provider, DB, quyền đã cấp và process hiện có không thay đổi. Trang chủ, đăng nhập và JS trả 200; API cPanel không đăng nhập trả 401. Không gọi Gemini, restart hay dùng đánh giá thật để thử ghi. **Thao tác duyệt/ẩn có đăng nhập trên production chưa được nghiệm thu**; bằng chứng ghi/audit hiện là bộ HTTP tổng hợp 29/29. Hai lần cài trước đã rollback và xác minh baseline: lỗi group file Windows và thiếu hash bằng chứng cho tài liệu. Bản cuối giữ group khi tạo file tạm, không sửa owner/group của source; giữ đúng hai hash lịch sử được rà soát và kiểm toàn bộ tài liệu ở preflight, không bỏ qua publisher.

Chỉnh source/prompt/history/knowledge/guard **không phải fine-tuning trọng số**. Chi tiết pipeline và memory xem [README Meow-AI](https://github.com/EmBeHocCode/Meow-AI#readme); repository riêng có vòng đời phát hành riêng. Source read-gateway/staging/telemetry còn được giữ làm phần phát triển, không quảng bá mọi endpoint hay quyền đọc đó là đã bật trên web chính.

<a id="database"></a>
## 12. Database Và ERD

### 12.1. Nhóm bảng

| Nhóm | Bảng tiêu biểu |
| --- | --- |
| Cấu hình | `options`, `bank`, `promotions`, `tb_pusher` |
| Tài khoản | `users` (gồm bằng chứng email), `auth_tokens`, `auth_sessions`, `logs` |
| Nạp / biến động | `invoices`, `cards`, `log_balance`, `log_ref` |
| Dịch vụ | `tbl_invoices`, `tbl_cloudvps`, `tbl_cloudvps_packages`, nhóm Hosting/Cronjob |
| Checkout legacy | `vps_checkout`, `vps_checkout_resolutions`, `vps_order_queue`, `vps_order_mail`, `vps_demo_allocations`; không thay Order/Payment mới |
| Coupon | `tbl_coupons`, `tbl_coupon_used` |
| Hỗ trợ / forum | `tbl_tickets`, `tbl_ticket_replies`, `support_chat_visits`, `vynx_support_chat_receipts`, nhóm `forum_*` |
| Chính sách | `legal_documents`, `legal_acceptances` |
| AI | `vynx_ai_bot_accounts`, `vynx_ai_conversations`, `vynx_ai_messages`, `vynx_ai_memory_jobs`, nhóm `vynx_support_*`/`vynx_ai_finance_*` |
| Cart / Order | `commerce_carts`, `commerce_cart_items`, `commerce_orders`, `commerce_order_items`, `commerce_order_events`, `commerce_supply`, `commerce_waitlist` |
| Payment mới | `commerce_payments`, `commerce_payment_events`, `commerce_payment_audit` |
| Fulfillment / vận hành mới | `commerce_fulfillments`, `commerce_effect_outbox`, `commerce_refund_requests`, `commerce_bank_ownership`, `commerce_worker_heartbeats` |
| Đặt trước mới | `commerce_preorder_offers`, `commerce_preorders`, `commerce_preorder_payments`, `commerce_preorder_refunds` |
| Tồn hàng / đối soát bổ sung | `commerce_catalog_stock`, `commerce_reconciliation_observations`, `commerce_payment_event_conflicts` |
| Bảo mật / email | `account_email_codes`, `account_email_code_limits`, `customer_mail_events`, `customer_mail_preferences`, `customer_mail_campaigns`; nhóm cảnh báo bảo mật |
| Đánh giá | `customer_reviews`, `customer_review_events`, `customer_review_examples`, liên kết giao dịch mua |

Nền Commerce ban đầu gồm **19 bảng** theo bốn migration: 7 Phase 1 + 3 Payment + 5 vận hành + 4 preorder. Migration 24/11 bổ sung 1 bảng stock và 2 bảng chứng cứ/xung đột, thành **22 bảng mang tên `commerce_*` trong nhóm này**; không phải tổng số bảng toàn website. Release 24/11 đã ghi nhận triển khai các phần tương ứng, không còn trạng thái “12 bảng chưa áp production” của tài liệu 22/11.

Ngày 01/12 thêm **2 cột nullable** xác minh email vào `users` và **1 bảng receipts** hỗ trợ nhanh, không sửa nội dung chat/tài chính cũ. Danh sách ở README không thay việc đọc schema môi trường thực tế: database mới, staging và production có thể ở các mốc khác nhau.

### Quan Hệ Commerce Hiện Hành

```mermaid
erDiagram
    users ||--o{ commerce_orders : app_owner
    commerce_orders ||--|{ commerce_order_items : app_snapshot
    commerce_orders ||--o{ commerce_order_events : app_audit
    commerce_orders ||--o{ commerce_payments : FK_order
    commerce_payments o|--o{ commerce_payment_events : FK_optional_match
    commerce_orders ||--o{ commerce_fulfillments : FK_order
    commerce_order_items ||--o{ commerce_fulfillments : FK_item
    commerce_fulfillments ||--o| commerce_refund_requests : FK_unique_unit
    commerce_orders ||--o| commerce_preorders : FK_primary_key
    commerce_preorders ||--o{ commerce_preorder_payments : FK_installments
    commerce_payments ||--o| commerce_preorder_payments : FK_stage
    commerce_payments ||--o| commerce_preorder_refunds : FK_refund
```

Trong các ERD, nhãn `FK` chỉ khóa ngoại được khai báo bằng SQL; nhãn `app` chỉ liên kết do ứng dụng kiểm. Bảy bảng Phase 1 có index và khóa unique nhưng không khai báo FK. Một inbox event có thể chưa khớp Payment hoặc là TOPUP, nên FK từ event sang Payment là nullable. Yêu cầu hoàn có tối đa một dòng mỗi fulfillment unit theo UNIQUE. Preorder hoàn theo từng Payment gốc. Các FK phụ từ Payment sang Order đang giữ ý định hoặc đã chốt toàn bộ tiền dùng khóa nullable, unique. Một số FK phụ và cột audit được lược khỏi sơ đồ để dễ đọc.

Không vẽ Cart như một bước khách bắt buộc dùng. `commerce_orders.cart_id` vẫn tồn tại và Order Service vẫn dùng các bảng nháp `commerce_carts`/`commerce_cart_items` ở backend; lược chúng khỏi ERD đọc nhanh không có nghĩa đã DROP dữ liệu hoặc bỏ dependency schema. Snapshot không lấy lại tên/giá hiện tại của catalog khi hiển thị lịch sử. Nguồn cardinality: [Phase 1](backend/migrations/20261121_commerce_phase1.sql), [Payment](backend/migrations/20261122_commerce_phase2.sql), [Fulfillment](backend/migrations/20261122_commerce_golive.sql), [Preorder](backend/migrations/20261122_commerce_preorders.sql).

### 12.2. Quan Hệ Tiền, Order Và Hóa Đơn Dịch Vụ

```mermaid
erDiagram
    users ||--o{ invoices : wallet_funding
    users ||--o{ log_balance : wallet_changes
    users ||--o{ commerce_orders : purchases
    users ||--o{ tbl_invoices : service_charges
    commerce_orders ||--o{ commerce_payments : payment_attempts
    commerce_orders ||--o{ commerce_fulfillments : provisioning_units
    commerce_fulfillments o|--o| tbl_invoices : optional_invoice_link
```

Sơ đồ thể hiện liên kết dữ liệu, **không phải cứ đi qua một cạnh là phát sinh tiền** và không tuyên bố mọi cạnh có SQL FOREIGN KEY. QR Order không tạo nạp ví/ledger chi ví; Wallet Payment tạo biến động ví nhưng không thêm một khoản ngân hàng vào. `tbl_invoices` có cả bản ghi nghiệp vụ cũ không gắn fulfillment; một unit chưa cấp cũng chưa có invoice, nên liên kết là tùy chọn hai phía và duy nhất khi đã gắn.

VPS/Hosting đã cấp được liên kết qua `commerce_fulfillments.kind + service_id`; đây là tham chiếu tới hai bảng dịch vụ khác nhau do service kiểm, không có bảng `services` chung giả lập trong ERD. Không suy mọi Order Paid đã có invoice/dịch vụ. Nguồn: [Wallet/QR](backend/services/commerce_payment.php), [persist và invoice link](backend/services/commerce_fulfillment.php), [dashboard](backend/services/finance_dashboard.php), [lịch sử dịch vụ chính chủ](frontend/pages/account/invoice.php).

Tiền nạp dùng DECIMAL có phần lẻ theo schema; invoice/checkout VND dùng đơn vị đồng nguyên. Mã ngân hàng là chuỗi unique, giữ số 0 đầu. Thời gian nạp `create_time` là Unix giây; không lọc nhầm theo trường hiển thị.

### 12.3. Tài khoản, phiên và chấp thuận

```mermaid
erDiagram
    users ||--o{ auth_sessions : app_session_owner
    users ||--o{ auth_tokens : app_remember_owner
    users o|--o{ account_email_codes : FK_optional_user
    users ||--o{ account_known_devices : FK_user
    users ||--o{ account_security_events : FK_user
    users ||--o{ legal_acceptances : FK_user
    legal_documents ||--o{ legal_acceptances : FK_document_version
```

`auth_sessions` có digest duy nhất. Backend kiểm cùng ID phiên, người dùng và digest trước khi dùng lại. Mã email có thể chưa gắn người dùng và có giới hạn theo bucket ở bảng riêng. Chấp thuận chính sách lưu theo bản tài liệu; `legal_documents` phân biệt các phiên bản bằng cặp slug và version. [Phiên](backend/migrations/20261007_auth_security_sessions.sql) · [Mã email](backend/migrations/20261120_account_email_codes.sql) · [Thiết bị và cảnh báo](backend/migrations/20261119_account_security_alerts.sql) · [Chính sách](backend/migrations/20260912_create_legal_policies.sql)

### 12.4. Diễn đàn, hỗ trợ và trợ lý

```mermaid
erDiagram
    forum_categories ||--o{ forum_posts : FK_category
    users ||--o{ forum_posts : FK_author
    forum_posts ||--o{ forum_comments : FK_post
    forum_comments o|--o{ forum_comments : FK_parent
    forum_conversations ||--o{ forum_chat_messages : FK_room
    tbl_tickets ||--o{ tbl_ticket_replies : app_ticket
    tbl_tickets ||--o{ vynx_support_chat_receipts : FK_ticket
    users ||--o{ vynx_ai_conversations : app_room_owner
    vynx_ai_conversations ||--o{ vynx_ai_messages : FK_room
    users ||--o| vynx_ai_bot_accounts : FK_user
```

Reaction diễn đàn có FK người dùng; service kiểm đích theo loại bài/bình luận. Bộ nhớ riêng của phòng AI dùng hàng đợi sync/revoke. Chat nhanh dùng visit và receipt theo ticket/actor. Lịch trực, điều phối hỗ trợ và hồ sơ tài chính AI có các bảng riêng. Đánh giá khách có scope nền tảng hoặc sản phẩm, lịch sử sự kiện và khóa lời mời theo giao dịch. [Diễn đàn](backend/migrations/20260903_create_forum.sql) · [Chat receipts](backend/migrations/20261201_support_chat_receipts.sql) · [Phòng AI](backend/migrations/20261013_meow_admin_chat.sql) · [Đánh giá sản phẩm](backend/migrations/20261121_review_product_links.sql)

### 12.5. Dịch vụ đã mua và vận hành

```mermaid
erDiagram
    users ||--o{ tbl_cloudvps : app_owner
    users ||--o{ purchased_hosting : app_owner
    users ||--o{ tbl_cronjobs : app_owner
    users ||--o{ vps_checkout : FK_owner
    tbl_invoices ||--o| vps_checkout : FK_unique_invoice
    vps_checkout ||--o| vps_order_queue : FK_operation
    vps_checkout ||--o| vps_order_mail : FK_operation
    vps_checkout ||--o| vps_checkout_resolutions : FK_unique_operation
```

Provider, nguồn cấp và ID dịch vụ xác định cách liên kết với tài nguyên đã cấp. `vps_checkout` theo dõi giữ tiền, gửi, Review, chốt hoặc hoàn cho nghiệp vụ VPS cũ. Queue cấp VPS, email và quyết định đối soát giữ tiến độ riêng. [Schema dịch vụ](database/schema.sql) · [Checkout VPS](backend/migrations/20261007_vps_checkout.sql) · [Queue và email](backend/migrations/20261013_vps_order_workflow.sql) · [Đối soát VPS](backend/migrations/20261007_vps_reconciliation.sql)

### 12.6. Schema và migration

[database/schema.sql](database/schema.sql) là nền, không thay mọi migration. DB mới cần phần thiếu; DB đang hoạt động chỉ nâng phần cần thiết sau preflight/backup. Dependency điển hình: checkout trước đối soát/workflow; mapping/ca trực trước tài chính; memory jobs bổ sung sau module chat.

MariaDB DDL không rollback như DML. Không import dump mẫu/reset DB để “sửa nhanh”, không xóa checkout hoặc lịch sử để quay lại code cũ.

| Thứ tự | Migration | Thành phần / điều kiện |
| --- | --- | --- |
| 1 | `20261121_commerce_phase1.sql` | Cart, Order, supply, waitlist; preflight bằng `scripts/commerce-schema.php` |
| 2 | `20261122_commerce_phase2.sql` | Payment/inbox/audit; yêu cầu Phase 1 hoàn chỉnh |
| 3 | `20261122_commerce_golive.sql` | Fulfillment/outbox/refund/cutover/heartbeat; yêu cầu Payment |
| 4 | `20261122_commerce_preorders.sql` | Offer, cọc, stage, hoàn; yêu cầu các bảng Commerce trước đó |
| 5 | `20261124_payment_reconciliation.sql` | Hai bảng chứng cứ API và xung đột payload; không tự cộng tiền từ chứng cứ API |
| 6 | `20261124_catalog_stock.sql` | Một bảng stock thủ công theo loại/mã sản phẩm; cần bảng `users` cho actor |
| 7 | `20261201_checkout_profile_verification.sql` | Hai cột `users.email_verified_hash`, `users.email_verified_at`; không tự xác minh tài khoản cũ |
| 8 | `20261201_support_chat_receipts.sql` | Một bảng cursor nhận/xem/typing; cần ticket/reply và kiểu ID tương thích |
| 9 | `20261205_login_temporary_lock.sql` | Hai cột thời điểm của cửa sổ lỗi và khóa tạm. Giữ cờ cấm tài khoản riêng |

Các CLI schema Commerce mặc định **dry-run**, `--apply` chỉ chấp nhận database loopback `vynx_test_*` hoặc `vynx_staging_*`. Preflight phát hiện bảng tương đương, migration dở và engine/cột/index/FK không tương thích. Tính duy nhất của `options.key` cần kiểm trên schema môi trường. Danh sách trên bao gồm các nhóm Commerce, hồ sơ, chat và khóa đăng nhập đã nêu. Thứ tự dựng DB trống phải đối chiếu toàn bộ dependency.

Ví dụ **chỉ kiểm tra**, với database thử đã tạo và cấp quyền riêng:

```powershell
php scripts/commerce-schema.php --database=vynx_staging_review
php scripts/commerce-payment-schema.php --database=vynx_staging_review
php scripts/commerce-golive-schema.php --database=vynx_staging_review
php scripts/commerce-preorder-schema.php --database=vynx_staging_review
php scripts/commerce-stock-schema.php --database=vynx_staging_review
```

Không chạy nối tiếp `--apply` theo README để thay thế audit dependency. Ghi rõ migration nào thiếu, kiểm schema clone, backup và phê duyệt trước DDL. Dữ liệu mã hóa cần đúng AES key/IV của môi trường gốc; đổi key là công việc chuyển đổi riêng, không phải bước cài lại source.

<a id="route-api"></a>
## 13. Route Và API

<a id="ban-do-trang"></a>
### Danh mục đầy đủ theo router

[Router Windows](scripts/windows-php-router.php) và [Apache](.htaccess) mỗi bên khai báo **150 mẫu ứng dụng**, trỏ tới **138 đích PHP**. Đối chiếu trên cây Windows ở baseline, **148 mẫu / 136 đích** có file và hai mẫu thiếu file đích. Mỗi alias giữ một dòng, năm tài liệu chính sách dùng chung một mẫu. Cột phương thức mô tả cách dùng của trang/action, còn handler quyết định các method và quyền thực sự được chấp nhận. Các bảng ghi nhận hiện trạng source.

- `/` chạy [entry Landing](index.php). `/assets/*` ánh xạ tới [tài nguyên frontend](frontend/public/assets/). Trang lỗi gồm [403](error-403.html) và [404](error-404.html).
- `/cpanel/home` là route dashboard. `/cpanel` chỉ có [wrapper directory index](cpanel/index.php) khi máy chủ hỗ trợ ánh xạ đó.
- `/model/total/cash` trỏ tới `totalcash.php` trong cả hai router, trong khi Git lưu `TotalCash.php`. Đây là điểm cần sửa hoặc kiểm tra lại khi chuyển sang filesystem phân biệt hoa/thường.
- `/reffer/{code}` có thể khớp rộng hơn ở Apache do thiếu neo cuối. URL chính sách `/policies` chấp nhận slash cuối theo rule.
- Các HTTP cron là entry tương thích; [CLI và tiến trình nền](#van-hanh) được cấu hình riêng. Các partial và source read-gateway chưa có trong router không được tính.

<details>
<summary>Trang công khai, đăng nhập và điểm vào tương thích (25 mẫu)</summary>

| Route | Phương thức sử dụng | Chức năng | Truy cập / trạng thái | File đích |
| --- | --- | --- | --- | --- |
| `/reffer/{code}` | GET | Ghi nhận nguồn giới thiệu và dẫn đến đăng ký | Điểm vào Affiliate | [Source](frontend/pages/auth/reffer.php) |
| `/verify/{token}` | GET | Trang nhập TOTP khi có xác minh chờ | Phiên xác minh hợp lệ | [Source](frontend/pages/auth/verify.php) |
| `/home` | GET | Console và tab Server, Hosting/VPS | Xem catalog công khai | [Source](frontend/pages/home/index.php) |
| `/reviews` | GET | Xem đánh giá đã được phép công bố | Công khai | [Source](frontend/pages/reviews.php) |
| `/forum` | GET | Danh mục, danh sách bài và tìm kiếm diễn đàn | Thành viên theo guard | [Source](backend/controllers/forum/index.php) |
| `/forum/post/{id}` | GET | Chi tiết bài, bình luận/trả lời và phản ứng | Thành viên theo guard | [Source](backend/controllers/forum/detail.php) |
| `/user/{id}` | GET | Trang hồ sơ theo public projection và lựa chọn riêng tư | Theo visibility | [Source](frontend/pages/public-profile.php) |
| `/profile/{id}` | GET | Alias hồ sơ công khai | Tương thích, cùng guard | [Source](frontend/pages/public-profile.php) |
| `/login/google` | GET / POST | Khởi tạo OAuth, nhận callback và liên kết khi đủ proof | OAuth state và quyền theo luồng | [Source](backend/controllers/client/google.php) |
| `/login` | GET | Trang đăng nhập mật khẩu | Công khai | [Source](frontend/pages/auth/login.php) |
| `/forgot-password` | GET | Yêu cầu khôi phục username hoặc mật khẩu | Công khai, theo mã email và giới hạn | [Source](frontend/pages/auth/forgot-password.php) |
| `/reset-password/{token}` | GET | Trang đặt lại mật khẩu có mã ràng buộc | Proof còn hiệu lực | [Source](frontend/pages/auth/reset-password.php) |
| `/logout` | GET | Kết thúc phiên đang dùng | Phiên | [Source](frontend/pages/auth/logout.php) |
| `/register` | GET | Trang tạo tài khoản | Công khai | [Source](frontend/pages/auth/register.php) |
| `/policies/consent` | GET | Hiển thị thông tin đồng ý khi nghiệp vụ cần | Theo luồng chấp thuận | [Source](frontend/pages/legal/consent.php) |
| `/policies` | GET | Mục lục chính sách | Công khai | [Source](frontend/pages/legal/index.php) |
| `/policies/terms`, `/policies/privacy`, `/policies/payment-refund`, `/policies/service`, `/policies/support` | GET | Điều khoản, riêng tư, thanh toán/hoàn, dịch vụ và hỗ trợ | Công khai | [Source](frontend/pages/legal/index.php) |
| `/chinh-sach-bao-mat` | GET | Alias chính sách riêng tư | Công khai | [Source](frontend/pages/legal/index.php) |
| `/card` | — | Trang nạp thẻ cũ đã ngừng | HTTP 410 | [Source](frontend/pages/billing/card.php) |
| `/hosting/{id}` | GET | Chi tiết gói và luồng mua Hosting tương thích | Theo mode và guard mua | [Source](frontend/pages/hosting/order.php) |
| `/features` | — | Mục tiêu trang tính năng cũ | Router có mẫu, thiếu file đích | `frontend/pages/features/index.php` (thiếu) |
| `/hosting` | GET | Điểm vào dịch vụ Hosting, chuyển hướng/catalog theo handler | Tương thích | [Source](frontend/pages/hosting/index.php) |
| `/vps` | GET | Trang cấu hình mua theo package, điều hướng nếu thiếu gói | Tương thích, xem trước khi mua | [Source](frontend/pages/vps/index.php) |
| `/cronjob` | GET | Điểm vào sản phẩm Cronjob cũ | Legacy, ngoài Commerce mới | [Source](frontend/pages/cronjob/index.php) |
| `/email/unsubscribe` | GET / POST | Hủy nhận ưu đãi qua liên kết có bằng chứng | Token hợp lệ | [Source](frontend/pages/email-unsubscribe.php) |

</details>

<details>
<summary>Console và trang tài khoản khách hàng (23 mẫu)</summary>

| Route | Phương thức sử dụng | Chức năng | Truy cập / trạng thái | File đích |
| --- | --- | --- | --- | --- |
| `/customer/cart` | GET | Chuyển từ URL giỏ cũ sang Đơn hàng | Tương thích | [Source](frontend/pages/account/commerce.php) |
| `/customer/orders` | GET | Danh sách đơn của tài khoản | Chính chủ | [Source](frontend/pages/account/commerce.php) |
| `/customer/orders/{public_id}` | GET | Chi tiết Order, cho phép trả tiền và theo dõi khi đủ điều kiện | Chính chủ | [Source](frontend/pages/account/commerce.php) |
| `/customer/reviews` | GET | Tạo/xem đánh giá của mình và theo dõi trạng thái | Chính chủ, theo điều kiện đánh giá | [Source](frontend/pages/account/reviews.php) |
| `/customer/ticket` | GET | Danh sách và mở ticket thông thường | Chính chủ | [Source](frontend/pages/support/index.php) |
| `/customer/ticket/view/{id}` | GET | Đọc và trao đổi trong ticket thường | Chính chủ | [Source](frontend/pages/support/view.php) |
| `/customer/profile` | GET | Thông tin, email xác minh, avatar và visibility | Chính chủ | [Source](frontend/pages/account/index.php) |
| `/customer/payments` | GET | Trang điều hướng ví, nạp và lịch sử dịch vụ | Chính chủ | [Source](frontend/pages/account/payments.php) |
| `/customer/notifications` | GET | Hộp thông báo và trạng thái đọc | Chính chủ | [Source](frontend/pages/account/notifications.php) |
| `/customer/log` | GET | Nhật ký tài khoản | Chính chủ | [Source](frontend/pages/account/log.php) |
| `/customer/deposit` | GET | Lịch sử tiền nạp ngân hàng vào ví | Chính chủ | [Source](frontend/pages/account/recharge-history.php) |
| `/customer/card` | — | URL lịch sử thẻ cũ đã ngừng hiển thị | HTTP 410 sau cổng tài khoản | [Source](frontend/pages/account/recharge-history.php) |
| `/customer/balance` | GET | Ví trước/sau và lý do biến động | Chính chủ | [Source](frontend/pages/account/balance.php) |
| `/customer/invoice` | GET | Lịch sử thanh toán dịch vụ, có thể lọc theo Order | Chính chủ | [Source](frontend/pages/account/invoice.php) |
| `/customer/security` | GET | Đổi mật khẩu, liên kết Google, 2FA, sự kiện và phiên | Chính chủ | [Source](frontend/pages/account/security.php) |
| `/deposit` | GET | Hướng dẫn và QR nạp ngân hàng | Thành viên, theo cấu hình thanh toán | [Source](frontend/pages/billing/index.php) |
| `/customer/affiliate` | GET | Link giới thiệu, hoa hồng, lịch sử và chuyển về ví | Chính chủ, giới hạn legacy | [Source](frontend/pages/account/affiliate.php) |
| `/customer/history/hosting` | GET | Danh sách Hosting đã được ghi nhận | Chính chủ | [Source](frontend/pages/hosting/history.php) |
| `/customer/history/hosting/dashboard/{id}` | GET | Chi tiết, hạn và thao tác Hosting đủ điều kiện | Chính chủ, theo adapter | [Source](frontend/pages/hosting/dashboard.php) |
| `/customer/history/vps` | GET | Danh sách Cloud VPS đã cấp hoặc theo dõi xử lý | Chính chủ | [Source](frontend/pages/vps/history.php) |
| `/customer/history/vps/dashboard/{id}` | GET | Chi tiết máy, cấu hình, hạn và thao tác được hỗ trợ | Chính chủ, theo adapter | [Source](frontend/pages/vps/dashboard.php) |
| `/customer/history/cronjob` | GET | Lịch sử Cronjob của mình | Chính chủ, legacy | [Source](frontend/pages/cronjob/history.php) |
| `/customer/history/cronjob/dashboard/{id}` | GET | Chi tiết và thao tác Cronjob | Chính chủ, theo Agency | [Source](frontend/pages/cronjob/dashboard.php) |

</details>

<details>
<summary>Trang và tải xuống quản trị cPanel (49 mẫu)</summary>

| Route | Phương thức sử dụng | Chức năng | Truy cập / trạng thái | File đích |
| --- | --- | --- | --- | --- |
| `/cpanel/orders` | GET | Danh sách Order, lọc theo trạng thái, xem đối soát và preorder | orders.view | [Source](frontend/pages/admin/commerce.php) |
| `/cpanel/orders/{public_id}` | GET | Chi tiết Order, snapshot, Payment, Fulfillment và hành động xử lý | orders.view, ghi theo quyền | [Source](frontend/pages/admin/commerce.php) |
| `/cpanel/reviews` | GET | Duyệt, sửa hoặc quản lý hiển thị và lịch sử đánh giá | content.write | [Source](frontend/pages/admin/reviews.php) |
| `/cpanel/home` | GET | Dashboard, metrics, tiền và vị trí theo dõi vận hành | cPanel, từng widget theo quyền | [Source](frontend/pages/admin/index.php) |
| `/cpanel/search` | GET | Tìm nhanh mục/quản trị và dữ liệu được phép | cPanel, kết quả lọc quyền | [Source](frontend/pages/admin/search.php) |
| `/cpanel/meow-ai` | GET | Phòng AI theo owner, công cụ, lịch sử và ticket | ai.chat, scope riêng | [Source](frontend/pages/admin/meow-ai.php) |
| `/cpanel/meow-finance` | GET | Màn tài chính AI, đề nghị/xem theo quyền | finance.view hoặc luồng bot riêng | [Source](frontend/pages/admin/meow-finance.php) |
| `/cpanel/database/export` | POST | Xuất dữ liệu trong phạm vi quản trị | Quyền riêng, POST và CSRF | [Source](backend/controllers/admin/database_export.php) |
| `/cpanel/logs` | GET | Nhật ký hành động đã ghi nhận | cPanel, lọc và phân trang | [Source](frontend/pages/admin/history/logs.php) |
| `/cpanel/transactions` | GET | Biến động ví, lọc theo tài khoản/thời gian | cPanel, quyền theo module | [Source](frontend/pages/admin/history/transactions.php) |
| `/cpanel/recharge/card` | — | URL lịch sử thẻ quản trị đã ngừng hiển thị | HTTP 410 | [Source](frontend/pages/admin/recharge/card.php) |
| `/cpanel/recharge/card/config` | — | URL cấu hình nạp thẻ cũ | HTTP 410 | [Source](frontend/pages/admin/recharge/card-config.php) |
| `/cpanel/recharge` | GET | Lịch sử nạp ngân hàng | cPanel, theo quyền | [Source](frontend/pages/admin/recharge/bank.php) |
| `/cpanel/recharge/bank/config` | GET | Quản lý cấu hình nhận tiền ngân hàng | Ghi cần system.write | [Source](frontend/pages/admin/recharge/config.php) |
| `/cpanel/recharge/bank/edit/{id}` | GET | Sửa ngân hàng cụ thể | system.write theo handler | [Source](frontend/pages/admin/recharge/edit.php) |
| `/cpanel/users/list` | GET | Tìm, xem và thao tác quản lý người dùng | users.view, hành động theo quyền | [Source](frontend/pages/admin/users/index.php) |
| `/cpanel/user/edit/{id}` | GET | Hồ sơ khách, bảo mật và tài chính theo từng khối | users.view, ghi theo quyền đích | [Source](frontend/pages/admin/users/edit.php) |
| `/cpanel/promotions` | GET | Danh mục khuyến mãi theo module cũ | Ghi cần coupon.write | [Source](frontend/pages/admin/recharge/promotions.php) |
| `/cpanel/coupons` | GET | Quản lý coupon và điều kiện áp dụng | Ghi cần coupon.write | [Source](frontend/pages/admin/recharge/coupons.php) |
| `/cpanel/email-campaigns` | GET | Soạn/kiểm/queue ưu đãi opt-in | marketing.write | [Source](frontend/pages/admin/email-campaigns.php) |
| `/cpanel/coupon/edit/{id}` | GET | Sửa mã giảm giá theo validation | coupon.write | [Source](frontend/pages/admin/recharge/edit-coupon.php) |
| `/cpanel/affiliate/history` | GET | Xem lịch sử hoa hồng | cPanel theo module | [Source](frontend/pages/admin/affiliate/history.php) |
| `/cpanel/affiliate/withdraw` | GET | Theo dõi các lần chuyển hoa hồng | cPanel, legacy | [Source](frontend/pages/admin/affiliate/withdraw.php) |
| `/cpanel/affiliate/config` | GET | Xem và lưu thiết lập giới thiệu | system.view và system.write | [Source](frontend/pages/admin/affiliate/config.php) |
| `/cpanel/cronjob/history` | GET | Xem Cronjob đã cấp và công cụ cũ | services.write theo handler, legacy | [Source](frontend/pages/admin/cronjob/history.php) |
| `/cpanel/cronjob/config` | GET | Cấu hình nguồn Cronjob | system.view và system.write | [Source](frontend/pages/admin/cronjob/config.php) |
| `/cpanel/hosting/server` | GET | Quản lý danh sách máy chủ WHM | system.view và system.write | [Source](frontend/pages/admin/hosting/whm-list.php) |
| `/cpanel/hosting/server/edit/{id}` | GET | Sửa cấu hình WHM theo tài khoản máy chủ | system.view và system.write | [Source](frontend/pages/admin/hosting/whm-edit.php) |
| `/cpanel/hosting/package` | GET | Quản lý catalog gói Hosting | Ghi cần services.write | [Source](frontend/pages/admin/hosting/package.php) |
| `/cpanel/hosting/package/edit/{id}` | GET | Giá, gói và trạng thái hàng ở form Hosting | services.write theo handler | [Source](frontend/pages/admin/hosting/package-edit.php) |
| `/cpanel/hosting/history` | GET | Danh sách dịch vụ Hosting khách đã mua | cPanel, action theo quyền | [Source](frontend/pages/admin/hosting/history.php) |
| `/cpanel/hosting/history/edit/{id}` | GET | Quản lý bản ghi dịch vụ Hosting cụ thể | services.write | [Source](frontend/pages/admin/hosting/history-edit.php) |
| `/cpanel/ticket` | GET | Danh sách và điều phối yêu cầu hỗ trợ | cPanel, xử lý cần ticket.write | [Source](frontend/pages/admin/ticket/index.php) |
| `/cpanel/ticket/view/{id}` | GET | Xem/trả lời ticket và xử lý trạng thái | ticket.write | [Source](frontend/pages/admin/ticket/view.php) |
| `/cpanel/vps/plan` | GET | Danh mục gói Cloud VPS và ẩn/hiện thủ công | Ghi cần services.write | [Source](frontend/pages/admin/vps/plan.php) |
| `/cpanel/services/mode` | GET | Chọn đồ án hoặc nhà cung cấp | system.view và system.write | [Source](frontend/pages/admin/sales-mode.php) |
| `/cpanel/vps/plan/edit/{id}` | GET | Sửa gói theo loại local/NCC và tồn hàng | services.write | [Source](frontend/pages/admin/vps/edit.php) |
| `/cpanel/vps/plan/add` | GET | Thêm gói nội bộ | services.write | [Source](frontend/pages/admin/vps/edit.php) |
| `/cpanel/vps/history/edit/{id}` | GET | Sửa hồ sơ dịch vụ VPS đã cấp theo phạm vi | services.write, một số mục cần thêm quyền | [Source](frontend/pages/admin/vps/edit.php) |
| `/cpanel/cloudvps/plans` | GET | Alias danh mục gói VPS | Tương thích | [Source](frontend/pages/admin/vps/plan.php) |
| `/cpanel/vps/addon` | GET | Quản lý giá CPU/RAM/disk addon | Ghi cần services.write và CSRF | [Source](frontend/pages/admin/vps/addon.php) |
| `/cpanel/vps/history` | GET | Danh sách VPS khách hàng và filter tình trạng | cPanel, action theo quyền | [Source](frontend/pages/admin/vps/history.php) |
| `/cpanel/vps/config` | GET | Cấu hình VPS, nguồn và duyệt đơn legacy | system.write hoặc finance.write theo action | [Source](frontend/pages/admin/vps/config.php) |
| `/cpanel/vps/reconciliation` | GET | Xem các lượt VPS cũ cần xem xét trạng thái | Quyền đối soát theo handler | [Source](frontend/pages/admin/vps/reconciliation.php) |
| `/cpanel/theme` | GET | Theme mặc định và tùy chọn hệ thống | system.view và system.write | [Source](frontend/pages/admin/system/theme.php) |
| `/cpanel/settings` | GET | Thiết lập website và các tích hợp | system.view và system.write | [Source](frontend/pages/admin/system/settings.php) |
| `/cpanel/forum/posts` | GET | Quản trị nội dung diễn đàn | cPanel, ghi theo quyền | [Source](frontend/pages/admin/forum/index.php) |
| `/cpanel/blog/list` | GET | Alias màn nội dung | Tương thích | [Source](frontend/pages/admin/forum/index.php) |
| `/cpanel/blog/add` | GET | Alias mở màn nội dung ở mode thêm | Tương thích | [Source](frontend/pages/admin/forum/index.php) |

</details>

<details>
<summary>Action và API của tài khoản, hỗ trợ, Commerce và cPanel (44 mẫu)</summary>

| Route | Phương thức sử dụng | Chức năng | Truy cập / trạng thái | File đích |
| --- | --- | --- | --- | --- |
| `/model/commerce` | POST | Cart nội bộ, quote, Order, Payment, preorder và action quản trị | Phiên, CSRF, quyền theo action | [Source](backend/controllers/client/commerce.php) |
| `/model/ticket/action` | POST | Action tạo, trả lời hoặc xử lý ticket của khách theo handler | Phiên, ownership và CSRF theo action | [Source](backend/controllers/client/ticket.php) |
| `/model/notifications` | POST | Đọc danh sách, số chưa đọc và xác nhận đọc thông báo | Chính chủ | [Source](backend/controllers/client/notifications.php) |
| `/model/support-chat` | POST | Visit, gửi tin, polling, receipt, typing, tiếp tục/kết thúc | Visit/session và quyền theo action | [Source](backend/controllers/public/support_chat.php) |
| `/model/forum/action` | POST | Action bài, bình luận, phản ứng, thông báo diễn đàn | Phiên, ownership và quyền theo action | [Source](backend/controllers/forum/action.php) |
| `/api/deposit/status` | GET | Trạng thái khoản nạp ngân hàng | Chính chủ | [Source](backend/controllers/client/deposit_status.php) |
| `/model/register` | POST | Action đăng ký | Validation, CSRF và CAPTCHA theo cấu hình | [Source](backend/controllers/client/register.php) |
| `/model/legal/accept` | POST | Ghi chấp thuận trong luồng cần điều khoản | Phiên, chọn policy theo handler | [Source](backend/controllers/client/legal_acceptance.php) |
| `/model/review-invitation` | POST | Lời mời đánh giá trong Console | Chính chủ, điều kiện workflow | [Source](backend/controllers/client/review_invitation.php) |
| `/model/login` | POST | Action đăng nhập mật khẩu | CSRF, CAPTCHA theo cấu hình, giới hạn và TOTP | [Source](backend/controllers/client/login.php) |
| `/model/forgotpassword` | POST | Action khôi phục tài khoản | Mã email, hạn và giới hạn thử | [Source](backend/controllers/client/forgotpasword.php) |
| `/model/update/info` | POST | Đổi hoặc xác minh thông tin hồ sơ | Chính chủ, CSRF và challenge theo action | [Source](backend/controllers/client/updateinfo.php) |
| `/model/update/avatar` | POST | Đổi ảnh hoặc khung người dùng | Chính chủ, kiểm file theo handler | [Source](backend/controllers/client/updateavatar.php) |
| `/model/update/features` | POST | Action tùy chọn tài khoản tương thích | Theo handler | [Source](backend/controllers/client/features.php) |
| `/model/update/password` | POST | Đổi mật khẩu từ phiên hiện tại | Chính chủ, kiểm thông tin xác thực | [Source](backend/controllers/client/updatepassword.php) |
| `/model/authenticator` | POST | Bật/tắt hoặc xác minh Authenticator | Phiên và TOTP theo action | [Source](backend/controllers/client/authenticator.php) |
| `/model/order/hosting` | POST | Handler đặt Hosting tương thích | Legacy, theo guard và mode | [Source](backend/controllers/client/buyhosting.php) |
| `/model/card` | — | Action nạp thẻ đã ngừng ghi nhận | HTTP 410 | [Source](backend/controllers/client/card.php) |
| `/model/action/hosting` | POST | Thao tác trên Hosting đã cấp | Chính chủ, theo quyền và provider | [Source](backend/controllers/client/actionhosting.php) |
| `/model/order/vps` | POST | Mua/báo giá VPS theo luồng checkout cũ | Legacy, kiểm hồ sơ/giá và khóa tiền | [Source](backend/controllers/client/buyvps.php) |
| `/model/action/vps` | POST | Hành động trên VPS hiện có | Chính chủ, theo provider | [Source](backend/controllers/client/actionvps.php) |
| `/model/renew/vps` | POST | Gia hạn VPS theo giá server và trạng thái | Chính chủ, checkout legacy | [Source](backend/controllers/client/renewvps.php) |
| `/model/upgrade/vps` | POST | Nâng cấp tài nguyên theo báo giá backend | Chính chủ, checkout legacy | [Source](backend/controllers/client/upgradevps.php) |
| `/model/order/cronjob` | POST | Đặt Cronjob cũ | Legacy, tùy Agency | [Source](backend/controllers/client/buycronjob.php) |
| `/model/action/cronjob` | POST | Hành động trên Cronjob đã mua | Chính chủ, legacy | [Source](backend/controllers/client/actioncronjob.php) |
| `/model/renew/cronjob` | POST | Gia hạn Cronjob cũ | Chính chủ, legacy | [Source](backend/controllers/client/renewcronjob.php) |
| `/model/total/cash` | POST | Báo giá Hosting legacy; không trừ ví | CSRF, khác chữ hoa/thường giữa rule và file | [Source](backend/controllers/client/TotalCash.php) |
| `/model/client/update` | POST | Dispatcher cập nhật khách hàng cũ | Quyền theo case | [Source](backend/controllers/client/update.php) |
| `/model/affiliate/withdraw` | POST | Chuyển hoa hồng vào ví chính | Chính chủ, còn rủi ro race legacy | [Source](backend/controllers/client/affiliate_withdraw.php) |
| `/model/admin/delete` | POST | Dispatcher thao tác xóa theo từng loại tài nguyên | cPanel, quyền theo case | [Source](backend/controllers/admin/delete.php) |
| `/model/admin/update` | POST | Dispatcher trạng thái/cấu hình, gồm hiển thị gói VPS | cPanel, quyền theo case | [Source](backend/controllers/admin/update.php) |
| `/model/admin/withdraw` | — | Entry quản trị rút cũ | Router có mẫu, thiếu file đích | `backend/controllers/admin/withdraw.php` (thiếu) |
| `/model/admin/action/vps` | POST | Thao tác VPS quản trị theo provider và quyền | services.write | [Source](backend/controllers/admin/actionvps.php) |
| `/model/admin/hosting` | POST | Thao tác Hosting theo target quản trị | services.write | [Source](backend/controllers/admin/hosting.php) |
| `/model/admin/hosting/add` | POST | Thêm/cấp Hosting theo handler | services.write theo nghiệp vụ | [Source](backend/controllers/admin/addhost.php) |
| `/model/admin/hosting/handmade` | POST | Nhập dịch vụ Hosting sẵn có | services.write | [Source](backend/controllers/admin/addhandmadehost.php) |
| `/model/admin/presentation-data` | POST | Action dữ liệu demo cho màn trình bày | Môi trường trình bày và quyền riêng | [Source](backend/controllers/admin/presentation_data.php) |
| `/model/admin/meow-ai` | GET / POST | Room, message, memory và workflow ticket được duyệt | ai.chat, quyền action/owner/CSRF | [Source](backend/controllers/admin/meow_ai.php) |
| `/model/admin/meow-finance` | GET / POST | Đề nghị, kiểm và quyết định theo policy/proof | Quyền tài chính theo action | [Source](backend/controllers/admin/meow_finance.php) |
| `/model/admin/server-metrics` | GET | Đọc snapshot máy chủ chạy website | Chỉ `admin` chưa bị cấm | [Source](backend/controllers/admin/server_metrics.php) |
| `/model/admin/finance-stats` | GET | Báo cáo tiền và Orders theo tháng | finance.view, chỉ đọc | [Source](backend/controllers/admin/finance_stats.php) |
| `/model/admin/ticket/action` | POST | Hành động quản trị ticket theo channel | ticket.write và guard action | [Source](backend/controllers/admin/ticket.php) |
| `/model/admin/cronjob/delete` | POST | Xóa bản ghi Cronjob local, không hủy tác vụ Agency | `services.write`; legacy | [Source](backend/controllers/admin/del_cronjob.php) |
| `/model/admin/vps/reconcile` | POST | Xử lý đối soát checkout VPS legacy | finance.write, chứng cứ và xác nhận | [Source](backend/controllers/admin/vps_reconcile.php) |

</details>

<details>
<summary>Callback, HTTP cron và mẫu email cũ (9 mẫu)</summary>

| Route | Phương thức sử dụng | Chức năng | Truy cập / trạng thái | File đích |
| --- | --- | --- | --- | --- |
| `/cron/deposit/check` | HTTP job | Entry bank polling cũ | Vận hành legacy, kiểm nguồn ghi sổ | [Source](backend/jobs/cron/bank.php) |
| `/api/deposit/card` | — | Callback thẻ cũ đã ngừng xử lý | HTTP 410 | [Source](backend/controllers/callbacks/card.php) |
| `/api/sepay/webhook` | POST | Nhận sự kiện TOPUP hoặc ORDER | Xác thực server-to-server | [Source](backend/controllers/callbacks/sepay.php) |
| `/cron/hosting/expired` | HTTP job | Xử lý mục Hosting hết hạn theo cấu hình | Vận hành, legacy | [Source](backend/jobs/cron/hosting/expired.php) |
| `/cron/hosting/remove` | HTTP job | Xử lý khâu thu hồi Hosting theo lịch và chính sách | Vận hành, legacy | [Source](backend/jobs/cron/hosting/remove.php) |
| `/cron/hosting/extend` | HTTP job | Tác vụ gia hạn Hosting cũ | Vận hành, theo cấu hình | [Source](backend/jobs/cron/hosting/extend.php) |
| `/cron/vps/expired` | HTTP job | Quét VPS hết hạn theo module | Vận hành, theo provider | [Source](backend/jobs/cron/vps/expired.php) |
| `/cron/vps/remove` | HTTP job | Xử lý vòng đời thu hồi VPS | Vận hành, theo provider | [Source](backend/jobs/cron/vps/remove.php) |
| `/libs/mails/notification` | GET | Render mẫu HTML thông báo với placeholder | Entry tương thích; mẫu không tự gửi SMTP | [Source](backend/mail/notification.php) |

</details>

[API_Documentation.md](API_Documentation.md) mô tả kết nối Agency ở giai đoạn trước. Khi tích hợp, đối chiếu contract và giới hạn với handler tại baseline đang dùng.

### Action Của Commerce API

Các action Cart/`checkout`/`buy_now` dưới đây còn để tương thích nội bộ/caller cũ. Giao diện mua hiện hành gọi `purchase_quote`/`purchase_checkout` hoặc `preorder_quote`/`preorder_create`; giữ endpoint không có nghĩa khách đang dùng giỏ hàng công khai.

| Action tại `/model/commerce` | Chức năng / phân quyền |
| --- | --- |
| `cart`, `add`, `update`, `remove`, `quote` | Đọc/sửa/báo giá giỏ của phiên hiện tại; không nhận giá hoặc user quyền từ client |
| `checkout`, `buy_now`, `waitlist` | Tạo Order idempotent hoặc đăng ký chờ riêng; không tự thu tiền |
| `purchase_quote`, `purchase_checkout` | Báo giá và tạo đơn mua trực tiếp của tài khoản hiện tại; không nhận giá/cart owner từ frontend, không tự thu tiền |
| `manage` | Admin xác nhận/hủy/ghi chú đơn theo quyền và trạng thái |
| `pay_wallet`, `pay_qr`, `payment_status` | Chủ Order, Payment flags, audit; polling không tự quyết định Paid |
| `fulfillment_prepare`, `fulfillment_manage`, `refund_resolve` | `orders.write`; một số kết luận/hoàn cần Admin tối cao, chứng từ và state hợp lệ |
| `preorder_quote`, `preorder_create`, `preorder_cancel` | Chủ tài khoản; ETA/chính sách/quote và điều kiện hủy sau hẹn |
| `preorder_offer`, `preorder_available`, `preorder_refund` | Quản trị offer/ETA, báo có hàng, hoàn theo phương thức gốc; hoàn cần Admin tối cao |
| `catalog_stock_status`, `catalog_stock_save` | Đọc/lưu tình trạng gói, role/CSRF/revision và kiểm gói tồn tại; không sửa ví hoặc đơn cũ |

Webhook là luồng server-to-server có xác thực riêng, không dùng CSRF khách hàng để thay chữ ký. Presentation guard từ chối khi môi trường chưa được duyệt nhận tiền bên ngoài; public project có cờ duyệt thanh toán riêng. HTTP 200 của trang công khai hoặc ACK inbox không chứng minh đã settlement hay cấp máy live.

Route viết dạng URL tương đối với webroot, không phải link GET để ghi dữ liệu. Route có mặt không đủ chứng minh chức năng đã bật/đủ schema/provider. Đặc biệt các route read-gateway/telemetry đang khác giữa bản nháp local và commit phát hành không được mặc định có trên web chính.

Các URL tương thích cũ như `/hosting`, `/vps` và `/customer/cart` có thể chuyển về catalog tab Hosting/VPS hoặc Orders theo handler hiện hành. Khi hướng dẫn khách, ưu tiên trang đích chuẩn ở bảng trên, không xây lại giao diện giỏ đã được bỏ hoặc giả định mỗi URL cũ là một module mua riêng.

<a id="frontend"></a>
## 14. Frontend, Animation Và Khả Năng Truy Cập

| Vùng | Hiệu ứng / nguyên tắc |
| --- | --- |
| Hero | LetterGlitch WebGL2, glyph nhỏ, data sweep và tương tác sẵn có; scope trong phần hero |
| Nội dung sau hero | Particles/ambient và hiệu ứng bề mặt theo selector hiện hành, không chồng engine lên hero |
| Card | Floating surfaces, reveal/stagger, MagicBento-style thích nghi DOM; bỏ cột hover sheen cũ |
| Final CTA | Pixel Magnet tương đương Canvas 2D, contract, hot `#f70052`, không chặn click |
| Footer | Nhóm liên hệ/social rõ, responsive, reveal/hover giới hạn |
| Intro/selection | Intro có skip/fallback; selection màu thương hiệu trên các head được tích hợp |

Hero không còn hệ spotlight mouse-follow độc lập chồng lên LetterGlitch. Block Console showcase cũ đã được gỡ; không dùng ranh giới block cũ để mô tả bố cục hiện tại. Hiệu ứng giảm/dừng theo reduced motion, touch/coarse, hidden/offscreen và lifecycle; không bảo đảm mọi thiết bị đạt một FPS cố định.

Pixel Magnet là **bản tự triển khai tương đương**, không tự nhận có source React Bits Pro trả phí. Các port React Bits giữ attribution/license; đọc [license đi kèm](frontend/public/assets/licenses/react-bits-LICENSE.md) trước khi phân phối/thương mại hóa. Không xóa license/vendor README trong cleanup.

### Console Và Điều Hướng Dịch Vụ

`frontend/public/assets/js/account-navigation.js` giữ khung Console và fetch/thay vùng nội dung cho các route trong allowlist, không chỉ các form hồ sơ. Có same-origin, no-store, Back/Forward và lifecycle `VynxAccount.ready/onLeave`; kiểm quyền/CSRF ở handler tương ứng vẫn bắt buộc. Chỉ mount script trang đã gắn `data-account-script`; không chạy lại header/widget hoặc bỏ guard vì dùng AJAX. Response không hợp lệ/phiên thay đổi có thể điều hướng đầy đủ, không cam kết mọi link luôn không tải lại.

Orders và lịch sử Hosting/VPS thuộc quản lý dịch vụ, không dùng sidebar phụ hồ sơ. Lịch sử dịch vụ giữ URL cũ nhưng lối vào nằm trong Thanh toán, sidebar làm nổi bật đúng nhóm Thanh toán cả khi xem invoice/deposit/balance. Cart không còn trong menu và URL cũ chuyển sang Orders, dữ liệu được giữ. Server có hai tab Hosting/VPS; màu chữ, trạng thái chọn và IP nhật ký dùng token sáng/tối. Giữ các hotfix tìm kiếm hóa đơn/VPS đã có trên server. Việc chuyển mục vẫn cần thời gian mạng, không cache sẵn dữ liệu tài chính/2FA để tạo cảm giác tức thì.

Cpanel có `admin-navigation.js` đánh dấu đúng trang đang chọn và mở menu cha cho route con; **điều đó không có nghĩa Cpanel đã trở thành SPA hoàn toàn**. Popup yêu cầu đọc chính sách mỗi lần vào Console đã được bỏ theo thiết kế mới; điều khoản public, version và chấp thuận nghiệp vụ vẫn tồn tại ở các luồng cần thiết.

### Theme Sáng/Tối Và Bố Cục

Admin chọn `default_theme=light|dark` trong cài đặt chung. `theme.js` ưu tiên lựa chọn đã lưu của khách, chỉ dùng mặc định Admin khi chưa có lựa chọn riêng; không cưỡng ép đổi theme mọi người khi lưu setting. Landing/Console/auth/Cpanel có các layout khác nhau nên cần kiểm cả token chữ, nền, biểu đồ, bảng, dropdown và trạng thái active, không chỉ đổi nền body.

Các bản sửa gần nhất kiểm sáng/tối trên các độ rộng 320–1440px theo từng suite. Bảng lịch sử có thể cuộn trong khung riêng trên màn nhỏ; không được để cả trang tràn ngang. Tên dài cần giới hạn/wrap; không đổi ID/login để giải quyết lỗi hiển thị. Chi tiết: [theme và active menu](notes/ADMIN_THEME_NAVIGATION_RELEASE_2026-12-01.md), [menu lịch sử dịch vụ](notes/INVOICE_NAVIGATION_2026-12-01.md).

### Đánh Giá Và Email

Khách đủ điều kiện khi từng nạp từ 100.000đ hoặc có dịch vụ đã thanh toán; bài sau mua gắn giao dịch/sản phẩm, bài chung không gắn tùy tiện. Backend kiểm quyền sở hữu, điều kiện, revision và đồng ý công khai; Admin duyệt/sửa/ẩn/xóa có lịch sử. Avatar đọc cấu hình hiện tại của tài khoản, link tên mở public profile theo consent. Landing dùng dải chuyển động gọn và nút xem thêm khi nhiều bài, không bắt khách dùng thanh cuộn ngang. Feed giữ dấu nguồn dữ liệu trình bày trong database; điểm/count từ cùng truy vấn, không chèn số sao cố định vào frontend.

Email dùng mẫu thương hiệu HTML kèm plain text, sender `VynxCloud`, Message-ID theo hostname cố định. `customer_mail.php` xử lý chào mừng/biên nhận/nhắc hạn; `marketing_mail.php` quản lý chiến dịch toàn bộ khách đủ opt-in hoặc nhóm được chọn, xem trước và xác nhận trước enqueue. Có xác nhận nhận ưu đãi và hủy đăng ký; đổi email phải khớp địa chỉ opt-in đã xác nhận. Mã xác nhận, thư bảo mật và thư giao dịch tách khỏi đồng ý marketing. Không cam kết Gmail luôn xếp vào tab Chính.

<a id="local"></a>
## 15. Cài Đặt Local

### Yêu cầu

PHP 8.2 là runtime đã kiểm trong hồ sơ; Composer 2; MariaDB/InnoDB; Apache rewrite/AllowOverride. Extension thường cần: mysqli, curl, openssl, session, fileinfo, mbstring, gd và XML/ZIP theo dependency. Node/Playwright chỉ cần cho test browser hoặc công cụ phát triển.

### Bắt đầu với checkout mới

```powershell
git clone https://github.com/EmBeHocCode/vynx.git vynx-local
Set-Location vynx-local
composer install
if (-not (Test-Path config.php)) { Copy-Item config.example.php config.php }
```

Không clone/copy đè source/config đang có. Trước khi khởi động, rà `config.php` ngay cả khi file có sẵn trong checkout/snapshot; dùng database, credential và AES riêng cho môi trường thử mới, không dùng cấu hình production. Tạo DB **mới, trống**, import `database/schema.sql` rồi audit và thêm migration thiếu theo dependency. Không dùng `composer update` để thay dependency trong một lần cài lại; khôi phục đúng `composer.lock` bằng `composer install`.

Không đưa dump khách thật vào môi trường demo hoặc Git. Nếu đang mở bản sao dữ liệu mã hóa cần giữ AES key/IV tương ứng; đổi tùy tiện có thể làm mất khả năng giải mã mật khẩu dịch vụ. `.gitignore` không tự bỏ theo dõi file đã được commit từ trước, nên luôn xem danh sách staged trước push; không công khai giá trị trong config/dump.

Bật Apache/MariaDB rồi mở [local](http://localhost/vynx_v1.1.0/). DocumentRoot vẫn là root repo. PHP built-in server không áp `.htaccess`, cần router phù hợp và chỉ bind loopback khi phát triển.

### Mở Preview Cô Lập Để Kiểm Tra Nghiệp Vụ

Đây là lựa chọn phù hợp để kiểm tra giao diện/luồng mà không dùng DB snapshot khách. Cần MariaDB local đang chạy và tài khoản test có quyền tạo/xóa **database tạm của harness**:

```powershell
powershell -NoProfile -File scripts/preview-commerce.ps1 -Stability
```

Script tạo root/DB thử riêng, provider demo, URL loopback có port được chọn lúc chạy; in `PREVIEW_URL` và `RUN_DIRECTORY`. Đọc URL/tài khoản fixture từ log của đúng lần chạy, không dùng URL port hoặc credential của phiên cũ. Không có tài khoản/mật khẩu admin production mặc định trong hướng dẫn này.

Khi xong, dừng riêng lần preview:

```powershell
powershell -NoProfile -File scripts/preview-commerce.ps1 -Stop -RunDirectory "<RUN_DIRECTORY-cua-lan-chay>"
```

Harness dọn DB/root tạm của nó; không kill hàng loạt PHP/Apache/MariaDB. Preview giả lập Payment/adapter và bỏ gửi effects ra ngoài, không phải nhận chuyển khoản thật.

### Chạy Source Local Qua Router PHP

Chỉ sau khi cấu hình DB local/migration phù hợp:

```powershell
php -S 127.0.0.1:8088 scripts/windows-php-router.php
```

Nếu port đã có dịch vụ, chọn port khác thay vì tắt dịch vụ đó. Đây là webserver phát triển, không phải cấu hình public production. Các tích hợp SMTP, Google, SePay, provider/bot phải để fixture hoặc vô hiệu theo cấu hình thử, không sao chép secret LIVE để có giao diện.

### CAPTCHA Trong Môi Trường Thử

Source phát hành dùng `options.status_captcha`, `site_key`, `secret_key` và kiểm CAPTCHA tại các handler auth tương ứng. Không có loader `captcha.local.php` được xác minh trong baseline này; tạo một file tên như vậy không tự vô hiệu CAPTCHA. Hướng dẫn cũ về file local-only đã bỏ vì không khớp source.

Fixture trong `tests/checkout-http.php` và `tests/support-chat-http.php` cấu hình CAPTCHA riêng cho DB thử, không sửa setting của web chính. Khi cần nghiệm thu CAPTCHA thực, dùng site/key cho domain thử đúng cấu hình; không tắt xác thực production để vượt lỗi localhost. UI dùng [auth-captcha.php](frontend/components/auth-captcha.php), [CSS](frontend/public/assets/css/auth-captcha.css) và [JS](frontend/public/assets/js/auth-captcha.js).

<a id="cau-hinh"></a>
## 16. Cấu Hình Tích Hợp

| Thành phần | Nguồn cấu hình | Kiểm tra |
| --- | --- | --- |
| DB/AES | `config.php` riêng, service DB | Đúng DB, quyền, engine, key cũ |
| SePay | Settings + `SEPAY_WEBHOOK_SECRET` | Chữ ký/payload/replay/HTTPS |
| Google | Cấu hình OAuth backend | Origin, callback, scheme/base path, state |
| CAPTCHA | Key/secret/status | Frontend và server cùng chính sách |
| SMTP | Helper settings, thực dùng `smtp_host` | TLS/CA, port/encryption, sender và trạng thái |
| VPS/Hosting/Cronjob | URL/token/WHM/Agency và công tắc | Provider riêng, TLS, receipt, timeout, đối soát |
| Meow | `VYNX_MEOW_API_URL`, `VYNX_MEOW_API_KEY` trong PHP env | HTTPS, allowlist, Bearer, capability và scope |
| AI finance | `VYNX_AI_FINANCE_PROOF_KEY` riêng + policy | Không dùng bridge key; không tự bật automation |
| Theme | `options.default_theme` + lựa chọn browser | Mặc định hệ thống không ghi đè lựa chọn riêng đã lưu |
| Hồ sơ/email | `users.email_verified_*` + account email codes | Phải khớp email hiện tại; bật SMTP không đồng nghĩa mọi tài khoản đã xác minh |
| Chat hỗ trợ | Ca trực/settings, visit/session và receipts | Không dùng sessionStorage làm nguồn quyền; provider phụ trợ có cấu hình private riêng |

App không mặc nhiên đọc `.env`. Env phải được nạp đúng vào tiến trình PHP web và CLI. Browser không được cầm bridge key. Không ghi key/password/token vào URL, JS, README, log hoặc memory.

`SEPAY_WEBHOOK_SECRET` có mặt thì callback dùng HMAC/timestamp trên raw body; code còn nhánh API-key fallback khi không cấu hình secret. Không tự chuyển giữa hai cách xác thực chỉ vì thấy một request lỗi. Google callback được dựng từ scheme/host/base path tại `/login/google`, vì vậy phải cấu hình proxy/domain/OAuth khớp; không ghi Client Secret vào URL hoặc source frontend.

<a id="van-hanh"></a>
## 17. Triển Khai Và Vận Hành

```mermaid
flowchart TB
    subgraph Edge["Internet và lớp biên"]
        U["Trình duyệt"]
        SE["SePay"]
        CF["Cloudflare · HTTPS và quy tắc biên"]
    end
    subgraph Azure["Azure Windows · origin website"]
        NSG["NSG · giới hạn ingress"]
        C["Caddy"]
        P["PHP 8.2 và router trên loopback"]
        D[("MariaDB nghiệp vụ")]
        F["Media và cache website"]
        T["Windows Task Scheduler"]
        CW["Payment, Fulfillment, Effects"]
        MW["Email, bảo mật, đồng bộ catalog, ticket"]
    end
    subgraph Private["Kết nối server-to-server riêng"]
        Tail["Tailscale · scope và xác thực ứng dụng"]
    end
    subgraph AWS["05–06/12 · backend riêng trước khi chuyển API"]
        AI["Basjoo / Bot-MeowBibi"]
    end
    U -->|"HTTPS"| CF
    SE -->|"Webhook chung"| CF
    CF --> NSG --> C --> P
    P --> D
    P --> F
    T --> CW --> D
    T --> MW --> D
    P --> Tail --> AI
    MW --> Tail
    CW -->|"Khi được duyệt"| PR["Adapter VPS / Hosting"]
    MW -->|"Theo cấu hình"| SMTP["SMTP"]
```

Hồ sơ vận hành **05–06/12/2026** ghi nhận website và MariaDB vẫn ở Azure. Backend trợ lý chạy riêng trên AWS. Khách gọi website qua lớp biên, còn website và bot trao đổi theo kết nối và scope riêng. Sơ đồ chỉ vẽ thành phần được ghi nhận và không xác nhận tình trạng hiện tại của từng task, nhà cung cấp hoặc model.

| Phạm vi | Thông tin ghi nhận 05–06/12 | Ý nghĩa |
| --- | --- | --- |
| Biên Cloudflare | Header cho phản hồi HTML gồm CSP **Report-Only**. Rule auth áp dụng **60 request khớp/IP trong 10 giây**, chặn 10 giây, dùng chung bucket cho nhóm endpoint đăng nhập, đăng ký và quên mật khẩu. | CSP thu báo cáo, trình duyệt chưa thực thi chặn theo chính sách này. Ngưỡng auth chỉ áp dụng nhóm route đã chọn. |
| Ingress Azure | Web origin giới hạn ingress từ Cloudflare. Truy cập công khai TCP 3389 và 8081 bị từ chối. Đường riêng qua tailnet được giữ theo hồ sơ. | Mạng biên bổ sung lớp bảo vệ. Auth, CSRF và permissions vẫn được kiểm tại ứng dụng. |
| Runtime | Caddy, PHP 8.2 và MariaDB trên Azure. Bot-MeowBibi trên AWS, với request hỗ trợ hoặc công bố catalog có phạm vi. | Mỗi release cần kiểm đúng file, config, service và dữ liệu liên quan. |
| Bằng chứng | Mốc lưu là kiểm tra lịch sử, với phạm vi đã ghi trong biên bản. | Chưa có audit mạng mới ngày 07/12, chứng nhận DDoS hoặc pentest toàn site từ lượt làm tài liệu này. |

[Router](scripts/windows-php-router.php) · [Caddy mẫu](scripts/Caddyfile) · [Biên bản bảo mật 05/12](notes/security/2026-12-05-groups4-5.md) · [Commerce CLI](scripts/process-commerce.php) · [Mail](scripts/process-customer-mail.php) · [Cảnh báo](scripts/process-security-alerts.php)

### Worker

| Entry | Vai trò / hiện trạng hồ sơ |
| --- | --- |
| `backend/jobs/cron/vps/orders.php` | Queue VPS legacy; lịch/setting phải kiểm riêng, snapshot 29/10 không phải trạng thái worker hiện tại |
| `scripts/process-meow-memory.php` | Memory outbox, tối đa 10 job/lượt; đã có task riêng trong release 14/10 |
| `scripts/process-meow-finance.php` | Automation tài chính riêng; chưa có xác nhận bật/lịch/proof key production |
| `scripts/process-security-alerts.php` | Gửi cảnh báo đã enqueue; không SMTP trong request đăng nhập |
| `scripts/process-customer-mail.php` | Email khách/chiến dịch và nhắc hạn theo cấu hình, tách với ưu đãi opt-in |
| `scripts/process-commerce.php` | Payment → Fulfillment → Effects → heartbeat; release thanh toán 24/11 đã ghi nhận task/heartbeat hoạt động, không còn chỉ là code dormant |
| `scripts/process-commerce-payments.php` | Entry Payment riêng; không tự thay toàn pipeline hoặc cài lịch |
| Job vòng đời VPS/Hosting | Phụ thuộc lịch/provider; không mặc định mọi entry đều đã chạy thật |
| Công bố catalog bot | CLI tạo snapshot public có revision và hạn dùng tối đa 300 giây. Lịch chạy, chuyển và nhận snapshot thuộc cấu hình vận hành riêng. [CLI export](scripts/export-bot-public-catalog.php) |
| Ticket chuyên sâu B13 | Worker private revision 3 theo lịch trên Azure. Tách cPanel preview-confirm và hỗ trợ nhanh. [Nghiệm thu có phạm vi](#ticket-b13) |

Worker chạy có thể đổi đơn/gửi email: không dùng làm smoke vô hại trên queue thật.

### Cổng Phát Hành Commerce

Giá trị trong database là cấu hình môi trường, không hardcode một bảng “đang ON/OFF” cho mọi checkout. Hồ sơ 24/11 ghi nhận mở thanh toán và preorder; đợt menu 01/12 giữ nguyên flags. Trước go-live/mở hàng phải đọc lại schema/config/worker, không bật tất cả cờ theo README.

| Flag / cấu hình | Mục đích | Điều kiện cần lưu ý |
| --- | --- | --- |
| `commerce_phase1_enabled` | Cart/Order và UI đơn | Đã có release kích hoạt; tắt không được xóa đơn/lịch sử |
| `commerce_phase2_enabled`, `commerce_sepay_enabled` | Payment Order / tạo QR khi đủ điều kiện | Tạo QR còn phụ thuộc các cờ thu mới và receipt |
| `commerce_new_payments_enabled`, `commerce_new_wallet_enabled`, `commerce_new_sepay_enabled` | Ngừng/chấp nhận yêu cầu thu **mới** chung hoặc từng phương thức | Khác tiếp nhận khoản đã chuyển; replay Payment cũ vẫn kiểm idempotency |
| `commerce_sepay_receive_enabled` | Tiếp nhận durable inbox | Có cơ chế kế thừa khi chưa đặt; không tự tắt cùng nút mua mới |
| `commerce_fulfillment_enabled`, `commerce_fulfillment_auto` | Chuẩn bị / tự cấp tài nguyên | Paid chưa cấp phải có người xử lý; không bật auto khi provider chưa nghiệm thu |
| `commerce_effects_enabled` | Outbox thông báo/Pusher/Telegram/referral theo channel | Lỗi hiệu ứng không cho phép ghi tiền lại; cần theo dõi Review |
| `commerce_preorder_enabled` | Module đặt trước | Phải thêm gói hết hàng + offer/ETA; bật cờ không tự tạo offer |
| `commerce_live_approved`, `commerce_golive_enforced` | Duyệt adapter live / bắt điều kiện vận hành trước tạo Payment | Không bỏ gate để che worker chết hoặc provider chưa rõ |
| `commerce_provider_mode`, `sales_mode` | Adapter và nguồn hàng | `project`/`provider` không đồng nghĩa Sandbox/Live của ngân hàng |
| `commerce_require_bank_ownership`, `commerce_sepay_cutover_at` | Chốt nguồn ghi sổ và mốc cutover | Cùng tài khoản chỉ có một writer; mốc phải khớp cấu hình nguồn |
| `VYNX_PUBLIC_PROJECT_MODE`, `VYNX_PROJECT_PAYMENTS_ENABLED` | Duyệt thanh toán ngoài cho bối cảnh public project | Có presentation guard; không tự mở vì thấy QR bị chặn |

Mô hình vận hành dùng Task Scheduler theo chu kỳ được duyệt, không chạy chồng lượt, account ít quyền và watchdog kiểm heartbeat, Payment Review, Paid chưa cấp và outbox. `install-commerce-project-worker.ps1` là công cụ cài lịch, không chạy chỉ để xem tài liệu. Tham số `--root` phải khớp source triển khai; `--approved-project` chỉ cho mode project, `--approved-live` cần cờ duyệt live và đúng mode. Đây là lệnh **có thể ghi nghiệp vụ**, không phải smoke vô hại; CLI fixture yêu cầu adapter demo và không gửi effects ra mạng.

SePay và bank cron dùng khóa chung/`commerce_bank_ownership`. Chuyển nguồn phải dừng/drain cron, đối soát tới mốc và có attestation; tắt Payment không tự mở lại cron. Không đoán hai ID khác nhau từ hai API là cùng một khoản tiền. HMAC giới hạn 300 giây: retry giữ timestamp cũ sau cửa sổ có thể bị từ chối, cần runbook phục hồi/đối soát, không nới xác thực tùy tiện.

### Quy trình release

```mermaid
flowchart TD
    P["Chốt manifest, quyền và baseline"] --> B["Backup riêng; thử candidate và phục hồi cô lập"]
    B --> R["Cài file theo manifest đã duyệt"]
    R --> H{"Đối chiếu hash, HTTPS, quyền và worker"}
    H -->|"Đạt"| E["Lưu phạm vi release và bằng chứng"]
    H -->|"Sai lệch đã xác minh"| K["Giữ ledger và inbox; chọn rollback đúng lớp"]
    K --> Q["Khôi phục phần thay đổi và kiểm lại"]
    Q --> H
```

1. Chốt file và baseline/hash production; đọc diff, giữ sửa song song và chức năng tìm kiếm/quyền đang chạy.
2. Backup source/config/DB ngoài webroot; thử candidate, migration cần thiết và rollback trên môi trường cô lập.
3. Cài chọn lọc theo manifest, bảo toàn env/AES/media/công tắc và dữ liệu.
4. Kiểm tra hash, HTTPS, nhánh từ chối quyền, helper chỉ đọc và worker theo phạm vi.
5. Lưu release/evidence/giới hạn; commit/push và deploy là các thao tác khác nhau.

Không tự restore dump cũ: có thể mất giao dịch sau backup. Không downgrade auth về code chỉ đọc hash legacy. Có SQL schema không đồng nghĩa đã có quy trình disaster recovery hoàn chỉnh.

### Mốc phát hành liên quan

| Phạm vi | Mốc được ghi nhận |
| --- | --- |
| RBAC/phòng riêng/memory | 14/10, Vynx `a6db8b9b` và Meow `f7dfc954` |
| Catalog/addon/heading | 26/10, scoped commits `43130362` và `e60da876` |
| Read-only business | 29/10, Vynx `vynx-meow-readonly-20261029-96e715a7-r2` |
| Grounding PHP | 29/10, `vynx-grounding-20261029-0db60ef1` |
| Dashboard tháng + tình trạng | 29/10, `vynx-dashboard-20261029-e9a61c1e` |
| Meow support/admin mới hơn | AWS `meow-support-admin-20261029-92a6b6be-r1`, guard v8; xem repo Meow |
| Cart / Orders | Commit `efe61ccb`, Phase 1 có sẵn trước đợt Payment |
| Payment / fulfillment / cọc / menu tài khoản | Code `2f23f2f8`, release `commerce-payment-20261122-5a3089ed`: 47 file, dormant, không migration/config/flags/restart |
| Mua trực tiếp / Console / auth | Code `02f934b7`, release `direct-purchase-ui-20261124-8fa372b1`: 21/21 hash, bảo trì 1,68 giây, không migration/config/flags/webhook/restart |
| Ổn định Wallet/QR/SePay | Code `c021e712`, 24/11; mở kênh thanh toán, hai bảng đối soát/xung đột, worker và bank ownership được hậu kiểm theo release |
| Tồn hàng / đặt trước / badge | Code `4876ca50`, 24/11; bốn bảng preorder và một bảng stock, module preorder được bật, không tự mở offer/gửi cọc thử |
| Ticket / Google / theme mặc định | Code `6a92e64e`, 01/12; ghi nhận các payload đã deploy riêng |
| Dashboard tiền / Orders | Code `54d49ff5`, 01/12; báo cáo chỉ đọc, QR trực tiếp, không đếm lặp chi ví và polling |
| Hồ sơ / email / riêng tư / tên | Code `2601953d`, 01/12; hai cột xác minh email cùng các form/gate; không tự xác minh tài khoản cũ |
| Menu / lịch sử dịch vụ | Code `ae226e0b`, 01/12; lối vào lịch sử dịch vụ trong Thanh toán và bộ lọc đơn chính chủ |
| Chat nhớ tạm / receipts | Code `a2d1476c`, 01/12; một bảng receipts, giữ hội thoại cùng tab, dependency transport hiện hành |
| Quay lại sau đăng nhập | Code `5d1f9cd9`, 01/12; allowlist đích, mật khẩu/Google/2FA, không phát lại POST |
| Hạ tầng và bảo mật | Hồ sơ 05–06/12 ghi khóa đăng nhập tạm, IP tin cậy, timeout HTTP và cấu hình ingress/biên. CSP ghi Report-Only. |
| Công bố source / Affiliate | Ngày 06/12 đồng bộ các nhóm source với manifest riêng. Trang Affiliate tối giản có bản deploy chọn lọc. Rủi ro chuyển hoa hồng legacy vẫn được theo dõi. [Biên bản](notes/releases/2026-12-06/README.md) |
| Ticket chuyên sâu B13 | **18:27 ngày 06/12 UTC+07**, revision 3. Đối chiếu 33 pin nguồn, lượt chạy theo lịch và ba lượt thử ticket tổng hợp. [Phạm vi](#ticket-b13) |
| Ticket và hỗ trợ người thật | **12/12**, source `94a260d2`; handoff, xác nhận hoàn tất và xóa ticket có giới hạn. [Manifest](deploy/releases/20261212-ticket-service/manifest.json) |
| Thống kê và kiểm tra 24 giờ | **13/12**, source `816297a9`; 25 file, 133 pin hướng dẫn, lịch chạy và thông báo đã xác minh. [Manifest](deploy/releases/20261213-cpanel-monitor/manifest.json) |

Các log 29/10 và số bảng/503 của đợt dormant 22/11 là hồ sơ lịch sử. Chúng không ghi đè kết quả mở thanh toán sau đó. Đợt menu cuối 01/12 chỉ deploy 6 file, không migration, không ghi database, không restart; sau đó 74 runtime file trong phạm vi tổng hợp khớp source phát hành. HTTP public 200 và finance API guest 401 đạt, stock/config/worker/webhook được bảo vệ hash. Không dùng tài khoản khách hoặc chuyển tiền mới để smoke trong đợt này. Đây không phải giám sát server liên tục.

### Rollback An Toàn

| Khi cần quay lui | Cách xử lý |
| --- | --- |
| Lỗi giao diện/menu | Kiểm hash hiện tại với manifest, khôi phục đúng file từ backup; không ghi đè nếu có release mới hơn |
| Lỗi tạo Payment mới | Ngừng thu mới theo cờ phù hợp; vẫn tiếp nhận/đối soát khoản đã chuyển và bảo toàn inbox/ledger |
| Paid chưa cấp / kết quả provider chưa rõ | Dừng retry tự động cho trường hợp chưa rõ; người vận hành kiểm provider/evidence trước cấp lại hoặc hoàn |
| Migration additive | Giữ cột/bảng và dữ liệu mới khi rollback runtime; không DROP hoặc import SQL cũ để “khớp code” |
| Nguồn SePay / bank cron | Không tự mở nguồn writer thứ hai; cutover ngược là công việc có checklist/đối soát riêng |

Backup source/config/DB đặt ngoài webroot và ngoài Git, kiểm khả năng phục hồi trên môi trường cô lập. Không dùng `git reset --hard` hoặc overwrite DB làm cách deploy/rollback cho server đang nhận giao dịch.

Biên bản 05/12 ghi nhận đã kiểm phục hồi bản backup mã hóa ngày **04/12** trong môi trường cách ly, đối chiếu hash file, schema, số dòng và nội dung theo phạm vi DB chính. Kết quả thuộc đúng snapshot này. Các thay đổi sau mốc cần backup và kiểm phục hồi tương ứng. Lịch lưu giữ, cảnh báo sự cố backup/worker và diễn tập phục hồi cho bản mới nhất vẫn là hạng mục vận hành cần chốt. [Bằng chứng backup và restore](notes/security/2026-12-05-groups4-5.md)

<a id="kiem-thu"></a>
## 18. Kiểm Thử Và Phạm Vi Bằng Chứng

### Mốc Phát Hành 01/12/2026

Trước commit/push/deploy, bản tổng hợp đúng payload phát hành được kiểm trong source/DB/HTTP tách biệt: **20 nhóm kiểm thử và 2 bộ browser chat bổ sung đều exit 0**. PHP/JS được kiểm cú pháp theo loại file trong allowlist 134 file; 74 file runtime sau deploy khớp đối chiếu. Đây là kiểm chứng theo đợt, **không phải coverage 100% toàn website** hoặc kết quả rerun mới của riêng lượt sửa README.

| Nhóm | Nội dung đã kiểm trong đợt tổng hợp |
| --- | --- |
| Ticket / Google / theme | Helper, HTTP và browser; thông báo thay JSON thô, liên kết đúng tài khoản, 2FA, trả lời không chờ SMTP |
| Dashboard tài chính | Unit và HTTP/browser; nạp/QR/Wallet, Order/cọc/hoàn, quyền, tháng, polling, lỗi giữ dữ liệu cũ |
| Hồ sơ / email / riêng tư | Onboarding, OTP/gate, admin editor, ownership/CSRF/version/rollback, dữ liệu tiền và role giữ nguyên |
| Tên hiển thị | Họ tên/fallback Google, username thường, escape và bố cục |
| Đích sau đăng nhập | Allowlist/unit và HTTP giả DB/Google/OTP, mật khẩu/2FA, state và không replay POST |
| Invoice navigation | Lối vào/active menu, filter Order chính chủ, tìm kiếm/phân trang, không reload, light/dark 320–1440px |
| Chat | Client, HTTP, AI shift giả lập, chat thường, bộ nhớ qua reload/điều hướng, hai browser nhận/xem/typing, end/continue |
| Dependency transport | Fixture độc lập, không gọi provider/model thật hoặc đọc cấu hình private |

Những test lỗi do trỏ binary/module cũ được xử lý bằng cấu hình đường dẫn đúng, không bỏ assertion. Assertion onboarding được chỉnh để nhận đúng chữ ký hàm đã phát hành và chữ ký hỗ trợ return-to, không thay gate mua để làm test xanh.

### Chạy Lại Các Nhóm Mới Trên Local

```powershell
php tests/ticket-google-theme.php
php tests/finance-dashboard.php
php tests/profile-onboarding.php
php tests/oauth-email-security.php
php tests/account-identity.php
php tests/auth-navigation.php
node tests/auth-navigation-http.cjs (Get-Command php -CommandType Application | Select-Object -First 1 -ExpandProperty Source)
node --test tests/support-chat-client.cjs
```

```powershell
php tests/checkout-http.php --demo --ticket-google-only --browser
php tests/checkout-http.php --demo --finance-stats-only --browser
php tests/checkout-http.php --demo --profile-gate-only --browser
php tests/checkout-http.php --demo --profile-privacy-only --browser
php tests/checkout-http.php --demo --admin-profile-only --browser
php tests/checkout-http.php --demo --invoice-nav-only --browser
```

```powershell
php tests/support-chat-http.php --memory-only --memory-browser --module="<duong-dan-module-playwright>"
php tests/support-chat-http.php --receipts-only --receipts-browser --module="<duong-dan-module-playwright>"
php tests/support-chat-http.php --ai-only
php tests/support-chat-http.php --browser --module="<duong-dan-module-playwright>"
```

Lệnh có placeholder cần thay bằng đường dẫn module thật trước chạy. `node`/PHP phải có trong PATH hoặc dùng binary đầy đủ. Các browser suite thường dùng Edge/Chromium theo cấu hình từng script; không coi thiếu browser là test đạt. Test có DB chỉ được chạy với tài khoản local và namespace tạm; `VYNX_TEST_DB_USER`/`VYNX_TEST_DB_PASSWORD` là credential test, không điền credential production.

`checkout-http.php` và fixture mới dùng `VYNX_PLAYWRIGHT_MODULE`; một số bộ cũ gọi trực tiếp `node` trong PATH. Harness support dùng `VYNX_TEST_NODE` và `--module=...`. Không giả định một biến môi trường áp cho mọi script. Test AI/bank trong nhóm này dùng mock/local fixture, không xác minh bank/model/provider live.

### Kết Quả Commerce Ngày 22/11

| Bộ kiểm thử | Kết quả | Phạm vi |
| --- | --- | --- |
| Cart / Order | 53/53 | CRUD, selection, nhiều cấu hình, giá/supply, snapshot, hai tab, IDOR, rollback |
| Payment | 56/56 | Ví/QR, tiền nguyên, replay, race, TOPUP/ORDER, ownership, rollback |
| Fulfillment go-live | 47/47 | Adapter demo, nhiều unit, không debit lại, unknown/crash, hoàn/đối soát/audit |
| Preorder | 25/25 | Cọc/lẻ đồng, hai stage, ETA, từ chối cấp sớm, hoàn Wallet/QR/mixed |
| HTTP + browser Account/Commerce/Payment | 72/72 | Overlay đúng 47 file runtime; 14 menu, QR/polling, cọc→trả đủ→cấp thử, light/dark 320/390/768/1440 |
| SePay CLI Sandbox | 12/12 | HMAC webhook từ SePay, ORDER/TOPUP, replay, sai tiền, hai đợt QR đủ mới cấp |
| Hồi quy | SePay security 18/18; VPS 41/41; workflow 22/22; Hosting 13/13; AI finance 78/78; customer mail 37/37 | Các bộ scoped độc lập; không cộng thành tỷ lệ phủ toàn website |
| Giao diện / cú pháp | Account settings browser 1/1; pagination 25/25; routes đạt; PHP lint 52 file; JS syntax 9 file | Không thay load test, pentest hoặc nghiệm thu Live |

Provider trong các bài cấp phát là demo/fault injection; HMAC SePay Sandbox là thông báo thật của **môi trường giả lập**, không là chuyển khoản ngân hàng thật. CLI chỉ được cấp quyền Sandbox, không tạo public tunnel hoặc cấp quyền LIVE. Listener được dừng sau kiểm thử.

```powershell
php tests/commerce.php
php tests/commerce-payment.php
php tests/commerce-golive.php
php tests/commerce-preorder.php
php tests/checkout-http.php --demo --golive-only --account-commerce-browser --commerce-browser --payment-browser
```

Browser cần `VYNX_PLAYWRIGHT_MODULE` trỏ module Playwright sẵn có. Mỗi harness tự tạo/xóa DB `vynx_test_*`, chỉ chạy loopback, không dùng database public/staging trình bày. Preview riêng dùng `powershell -NoProfile -File scripts/preview-commerce.ps1 -GoLive`; URL/root/DB và tài khoản fixture nằm trong log riêng của lần chạy. Dừng đúng preview bằng `-Stop -RunDirectory <thư_mục_lần_chạy>`, không kill mọi tiến trình PHP.

### Hồ Sơ Kiểm Thử Lịch Sử

| Nhóm | Kết quả ghi nhận | Không chứng minh |
| --- | --- | --- |
| Doanh số tháng | 31 unit, 6 SQL, 13 HTTP/browser | Toàn bộ nghiệp vụ live hoặc dữ liệu khách thật |
| Tình trạng VPS | 34 kiểm tra, 23 HTTP/browser, dark/light 1440/768/390/320 | Provider uptime |
| Deploy dashboard | 52 staging, 12 probe chỉ đọc trước/sau, 7 route public | Browser admin production đã đăng nhập |
| Meow PHP routing | 82 + 48 + 140 + 111 = 381 kiểm tra tại checkpoint | Model thật luôn đúng/ngắn/tự nhiên |
| Checkout audit | HTTP cơ bản 23/23, workflow 22/22, manual/browser 16/16 | Retry mới key sau lost response |
| Hai guard audit | **23/25**, hai lỗi tái hiện còn đỏ | Không được xóa assertion để báo xanh |

Đây là hồ sơ lịch sử tháng 10, không phải rerun mới trong lượt cập nhật README. Hai assertion đỏ là bộ audit legacy riêng, không phải kết quả 72/72 của Commerce mới. Không cộng các phiên test chồng nhau thành một tổng chứng nhận mới.

```powershell
# Chạy từ root, chỉ với DB/fixture local được bảo vệ
php tests/vps-checkout.php
php tests/vps-order-workflow.php
php tests/checkout-http.php --order-audit --audit-http-only
php tests/monthly-sales.php
php tests/vps-health.php
php tests/meow-readonly.php
```

HTTP/SQL harness tạo DB tạm ngẫu nhiên; phải kiểm tra guard/credential trước khi chạy. Browser cần `VYNX_TEST_NODE`/`VYNX_TEST_PLAYWRIGHT` theo harness. Không trỏ test ghi vào production hoặc dùng tài khoản khách để thử.

<a id="han-che"></a>
## 19. Hạn Chế Và Ưu Tiên Còn Mở

### Việc Cần Hoàn Thiện Hoặc Nghiệm Thu Thêm

Không dùng lại danh sách “Payment chưa bật/12 bảng chưa áp” của 22/11 làm blocker hiện tại. Thanh toán đã được mở theo release sau đó; bảng dưới là giới hạn còn cần kiểm/hoàn thiện, không phải kết luận mọi khách đã gặp sự cố.

| Hạng mục | Hiện trạng / giới hạn | Bước tiếp theo và tiêu chí đạt |
| --- | --- | --- |
| Tồn hàng | Snapshot 01/12 các gói hiện có được đặt hết hàng; mode NCC còn cần supply có hạn | Chỉ mở từng gói có khả năng cấp thực sự, kiểm mua/cọc không vượt tồn hàng và không ảnh hưởng đơn cũ |
| Provider live | Có adapter nhưng demo không cung cấp SSH/RDP; chưa có xác nhận capacity refresh toàn diện | Nghiệm thu tạo/từ chối/timeout/đối soát/receipt trên staging với provider được duyệt rồi mới mở bán live |
| Đối soát SePay API định kỳ | Có schema/CLI chứng cứ nhưng hồ sơ 24/11 chưa cấu hình lịch/credential LIVE định kỳ | Phê duyệt scope chỉ đọc, đối chiếu giao dịch–inbox–Payment–ledger; phát hiện thiếu/xung đột mà không tự ghi tiền |
| Worker / Paid chưa cấp / Review | Có heartbeat/monitor, nhưng không có cam kết cảnh báo 24/7 hoặc tự phục hồi mọi trường hợp | Cảnh báo stale/Paid chưa cấp/outbox lỗi đến người phụ trách, runbook xử lý không cấp trùng/thu lại |
| Hiệu ứng TOPUP | Có notification/Pusher/Telegram/referral theo cấu hình và outbox; từng ghi nhận effects ở Review | Theo dõi riêng từng channel, retry có kiểm soát; lỗi notify không làm settlement lặp và không mất khoản đã chốt |
| Affiliate legacy | Cộng ví và trừ hoa hồng chưa nằm trong một transaction/idempotency bao trùm | Thêm khóa hàng/transaction/key và test double click/hai tab/crash trước mở rộng sử dụng |
| Coupon | Kiểm giá/lượt của VPS legacy; chưa tích hợp thống nhất Commerce/Hosting, không kiểm thời hạn riêng ở helper hiện tại | Chốt chính sách loại sản phẩm/thời hạn, bổ sung vào đúng Order quote/reserve; không áp giảm giá chỉ ở frontend |
| Email và hồ sơ | OTP có giới hạn và bằng chứng, nhưng phụ thuộc SMTP/worker; chưa SMS/KYC | Nghiệm thu gửi/nhận/retry/revoke email mới, recovery không lộ tài khoản và thông báo lỗi rõ; không tự thêm CCCD bắt buộc |
| Đặt trước live | Module đã bật nhưng offer/ETA/supply và cách hoàn cần thao tác vận hành | Kiểm cọc→hàng về→thư→trả còn lại→cấp, quá ETA→hủy/hoàn đúng nguồn trên staging, không dùng test fixture thay chứng nhận live |
| Chat và retention | Khôi phục cùng tab/phiên, không đa thiết bị; đóng tab có thể mất capability nhưng không xóa server | Chốt thời hạn lưu/khôi phục/xóa dữ liệu, đo polling/concurrency; không tự thêm cron xóa khi chưa duyệt chính sách |
| Kiểm thử còn mở | Audit 02/12 tái hiện popup review phụ thuộc acceptance Console đã bỏ; fixture Commerce/profile và một số browser test chưa theo UI hiện hành | Xử lý điều kiện review và cập nhật fixture/kỳ vọng có nguồn; giữ log đỏ, không dùng test bổ sung xanh để che lỗi ứng dụng |
| cPanel search / Lịch sử | Baseline hiện có handler tìm kiếm theo quyền. Audit 02/12 ghi nhận vấn đề quick-date và khoảng cùng ngày ở hai trang lịch sử | Kiểm lại lọc ngày và phân trang bằng fixture mới. [Handler tìm kiếm](frontend/pages/admin/search.php) |
| Báo cáo / lợi nhuận | Dashboard dòng tiền đã sửa nhưng chưa là kế toán, giá vốn/lợi nhuận hoặc phân tích mọi dịch vụ | Chốt định nghĩa chỉ số, mapping/refund và giá vốn; kiểm không đếm đôi nạp/chi ví/QR/cọc/invoice |
| Hiệu năng / phục hồi | Chưa load test/pentest toàn site hoặc diễn tập DR toàn diện trong đợt gần nhất | Đo trên staging có giới hạn, backup/restore thử, giám sát PHP/DB/RAM; không DDoS production để kiểm độ ổn định |
| Bot/read gateway đang phát triển | Có local draft/telemetry/handoff chưa thuộc payload phát hành | Kiểm scope/privacy/coverage và dependency riêng; không tự đưa code nháp hoặc nguồn kiến thức chưa verified lên bot |

### Lộ Trình Dựa Trên Phần Chưa Hoàn Thiện

| Ưu tiên | Công việc | Điều kiện hoàn thành |
| --- | --- | --- |
| P0 — Nhận tiền/cấp hàng | Giữ gói không có hàng bị chặn, kiểm Order đã trả nhưng chưa cấp, cảnh báo worker và quy trình đối soát | Không thu mới cho gói không khả dụng; mỗi khoản đã thu có trạng thái/căn cứ và người xử lý |
| P1 — Nhất quán tài chính | Hoàn thiện đối soát chỉ đọc, effects retry và transaction/idempotency Affiliate | Test trùng/race/crash/rollback đạt, không ghi thêm tiền do replay hoặc notification |
| P1 — Chăm sóc khách | Nghiệm thu email/OTP, lifecycle chat/retention và review invitation đang mở | Khách biết rõ đã gửi/chờ gì; không mất chat sai chính sách hoặc chặn hồ sơ nhầm |
| P2 — Mở bán có kiểm soát | Hoàn thiện adapter/capacity, preorder end-to-end, coupon dùng chung theo chính sách | Mở từng gói sau checklist; demo/Sandbox/Live phân biệt rõ, rollback không mất giao dịch |
| P2 — Chất lượng dài hạn | Load test staging, restore drill, đối chiếu báo cáo/giá vốn và bot grounded riêng | Có số đo, tiêu chí và evidence theo phạm vi; không đưa phần chưa nghiệm thu thành cam kết |

**Không bật tính năng chỉ để hiện nút thanh toán.** Cờ thanh toán không thay cho khả năng cấp hàng/chính sách xử lý Paid. Các hướng trên là backlog, không phải lệnh tự bật feature, đổi cron/provider/credential hoặc triển khai lên production.

### Phát Hiện Legacy Cần Kiểm Tra Lại

Bảng dưới giữ nguyên dấu vết audit tháng 10; **chưa rerun toàn bộ trên HEAD mới**, không tự coi là bug hiện hành đã xác nhận hoặc đã được sửa bởi Commerce. Phải kiểm lại khi dùng legacy làm rollback.

| Mức / nội dung | Vị trí và nguyên nhân | Trạng thái / hướng sửa |
| --- | --- | --- |
| P1: retry lost response legacy | Snapshot cũ của `frontend/pages/vps/index.php` bỏ key khi transport lỗi/reload | Rủi ro tại thời điểm audit; Commerce đi qua Order/recover trạng thái riêng, chưa coi là sửa mọi legacy caller |
| P2: giá đổi không xác nhận | `buyvps.php` chỉ kiểm expected total khi coupon | HTTP fixture tái hiện 11.000 → thu 12.000đ; cần xác nhận giá mọi đơn trước giữ tiền |
| P2: direct review bị ẩn | `frontend/pages/vps/history.php` query từ queue | Fixture đã tái hiện; lấy checkout làm nguồn, queue là tùy chọn |
| Email failed | Snapshot có 1 outbox failed dù checkout paid | Chưa biết nguyên nhân; xem đúng `smtp_host` và log đã che, không tự gửi lại |
| Nghiệm thu live / model | Chưa đủ bằng chứng tích hợp toàn diện tại mốc audit đó | Không dùng audit tháng 10 để phủ nhận release thanh toán mới, cũng không suy mọi provider/hội thoại/SLA đã đạt |

Browser audit P1 từng không qua được setup session/policy: kết quả là **INCONCLUSIVE**, không phải đã chứng minh double charge hay đã sửa. Giữ hai assertion đỏ về giá/hiển thị chờ.

Khi rà lại legacy, chạy lại chính bộ audit tương ứng và ghi kết quả mới; không mang kết quả đỏ hoặc xanh cũ thành xác nhận cho HEAD hiện tại.

Lợi nhuận vẫn chờ giá vốn; chưa gộp mọi luồng billing Hosting/Cronjob và checkout cũ
vào một chỉ tiêu doanh thu. So tháng trước và xếp hạng gói VPS/Hosting trong phạm vi
Commerce đã phát hành ngày 12–13/12; chưa có nguồn đầy đủ cho chuyển đổi từ lượt xem,
xu hướng ticket bị xóa hoặc phân tích khách mua mở rộng. Ưu tiên an toàn giao dịch trước biểu đồ mới.

VM web từng có số đo RAM/pagefile và vấn đề status trang lỗi ở hồ sơ cũ; không dùng chúng làm cấu hình/benchmark hiện hành. Cần đo lại trước quyết định nâng cấp hoặc tối ưu. Không tắt DB, antivirus, pagefile hay dịch vụ không thuộc phạm vi để che thiếu RAM.

Kiểm thử scoped không phải pentest hoặc load test toàn site. Local/release/production khác nhau, cần merge giữ baseline trước deploy.

<a id="bao-cao"></a>
## 20. Dùng Cho Báo Cáo Và Trình Diễn

README này đủ làm bản đồ kỹ thuật; Báo cáo và PPT (`docs/BAO_CAO_VA_PPT.md`) có dàn ý 10 slide/10 phút và đoạn văn có thể biên tập cho đồ án.

| Phần trình bày | Minh chứng phù hợp |
| --- | --- |
| Bài toán / use case | Khách, member, admin và trợ lý; ranh giới quyền |
| Kiến trúc / dữ liệu | Sơ đồ component, sequence, state machine, ERD trong README |
| Luồng mua | Demo/fixture cô lập, đối chiếu Order–Payment–Fulfillment; tách nạp/chi ví/QR và hóa đơn dịch vụ |
| Dashboard | Dòng tiền, Order/cọc/hoàn, báo cáo legacy và tình trạng; giải thích 0 khác không khả dụng |
| AI | Tư vấn có nguồn, hướng dẫn an toàn, từ chối vượt quyền, báo cáo đọc |
| Đánh giá | Test có phạm vi, lỗi còn mở, không biến mock thành live acceptance |

Không tạo giao dịch giả trong DB thật để có số liệu. Dùng dữ liệu tổng hợp/ảnh đã ẩn danh; không chiếu email, CCCD, credential, số dư hoặc đơn khách. Nếu demo gọi model/provider thật cần duyệt phạm vi/chi phí riêng.

Với thành viên phụ trách Word/PPT/tổng hợp/tester: có thể dùng bảng chức năng mục 2 làm phạm vi, mục 7 giải thích tiền/đơn, mục 18 làm minh chứng và mục 19 làm hạn chế/kế hoạch. Kế hoạch tiếp theo phải bắt nguồn từ việc chưa hoàn thiện, không liệt kê lại tính năng đã xong như một việc mới. Không dùng phần trăm hoàn thành tùy ý nếu chưa có tiêu chí chấm cho từng hạng mục.

<a id="tai-lieu"></a>
## 21. Tài Liệu Và Thuật Ngữ

| Tài liệu | Nội dung |
| --- | --- |
| `docs/README.md` | Mục lục tài liệu đã gộp |
| [Commerce audit và kế hoạch](docs/VYNXCLOUD_COMMERCE_AUDIT_AND_PLAN_2026-11-21.md) | Baseline và phạm vi mở rộng VPS/Hosting, không thay nền Vynx bằng source khác |
| [Phase 1 bàn giao](docs/VYNXCLOUD_COMMERCE_PHASE1_HANDOFF_2026-11-21.md) / [nghiệm thu](docs/VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md) | Cart/Order, source, schema, API, kiểm thử và kịch bản người dùng |
| [Phase 2 bàn giao](docs/VYNXCLOUD_COMMERCE_PHASE2_HANDOFF.md) | Mốc Wallet/QR trước kết nối fulfillment; đọc tiếp bản go-live để có hiện trạng mới |
| [Payment, Provisioning và đặt trước 22/11](docs/VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md) | Kiến trúc, 12 bảng mới, test, dormant deploy, blocker, cutover và rollback |
| [Ổn định thanh toán đã phát hành](docs/VYNXCLOUD_PAYMENT_STABILITY_RELEASE_2026-11-24.md) | Mốc mở Wallet/QR/receipt, migration đối soát, worker và giới hạn LIVE định kỳ |
| [Tồn hàng/đặt trước đã phát hành](docs/VYNXCLOUD_STOCK_PREORDER_RELEASE_2026-11-24.md) | Module preorder đã bật, năm bảng bổ sung và cách mở theo từng gói |
| [Chế độ đồ án/NCC](docs/VYNXCLOUD_SALES_MODES_CONSOLE_2026-11-24.md) | Nguồn sản phẩm, adapter, giữ dữ liệu và ranh giới thanh toán |
| [Tổng hợp phát hành 01/12](notes/RELEASE_BATCH_2026-12-01.md) | Sáu nhóm commit, chọn source đã phát hành, dependency và bảo toàn working tree |
| [Rà sơ đồ README](docs/README_DIAGRAM_REVIEW_2026-12-01.md) / [phụ lục legacy](docs/LEGACY_CHECKOUT_REFERENCE.md) | Sai khác giữa sơ đồ cũ và cơ chế hiện tại, nguồn kiểm tra, phần đã bỏ khỏi luồng chính |
| [Dashboard và audit Cpanel](notes/FINANCE_DASHBOARD_RELEASE_2026-12-01.md) / [audit](notes/CPANEL_AUDIT_2026-12-01.md) | Định nghĩa dòng tiền/Order, lịch sử toàn web, quyền và giới hạn kiểm thử |
| [Hồ sơ Admin](notes/ADMIN_USER_PROFILE_RELEASE_2026-12-01.md) / [gate mua](notes/CHECKOUT_PROFILE_VERIFICATION_RELEASE_2026-12-01.md) | Form hồ sơ tách biệt, xác minh email, CCCD/địa chỉ tùy chọn |
| [Riêng tư](notes/PROFILE_PRIVACY_AND_NAME_LAYOUT_2026-12-01.md) / [tên hiển thị](notes/ACCOUNT_DISPLAY_LABEL_2026-12-01.md) | Công khai/riêng tư, chống tràn tên, giữ username thật |
| [Ticket/Google/theme](notes/TICKET_GOOGLE_THEME_RELEASE_2026-12-01.md) / [auth return](notes/AUTH_RETURN_SOURCE_SYNC_2026-12-01.md) | Liên kết an toàn, phản hồi không chờ SMTP, đích đăng nhập có allowlist |
| [Theme/active menu](notes/ADMIN_THEME_NAVIGATION_RELEASE_2026-12-01.md) / [lịch sử dịch vụ](notes/INVOICE_NAVIGATION_2026-12-01.md) | Sáng/tối, chọn đúng menu, không tạo mục hóa đơn trùng |
| [Receipts](notes/QUICK_SUPPORT_RECEIPTS_RELEASE_2026-12-01.md) / [nhớ chat](notes/QUICK_SUPPORT_TEMPORARY_MEMORY_2026-12-01.md) | Gửi/nhận/xem, typing và lifecycle qua tải lại |
| [Mã email / khôi phục](docs/XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md) | Luồng sáu số, rate limit, reset, xác nhận thay hồ sơ và giới hạn |
| [Bảo mật / hỗ trợ nhanh](docs/HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md) | Cảnh báo đăng nhập, email worker và phân biệt chat nhanh/ticket |
| Kiến trúc và nghiệp vụ (`docs/KIEN_TRUC_VA_NGHIEP_VU.md`) | Trách nhiệm source, DB, quyền và chỉ số |
| Meow-AI (`docs/MEOW_AI.md`) | Phép đọc PHP, lịch sử/bộ nhớ và giới hạn |
| Kiểm thử và hạn chế (`docs/KIEM_THU_VA_HAN_CHE.md`) | Audit, bằng chứng và phần chưa nghiệm thu |
| Vận hành (`docs/VAN_HANH.md`) | Local, migration, worker, deployment và nguồn evidence |
| Công việc tiếp theo (`docs/CONG_VIEC_TIEP_THEO.md`) | Backlog có thứ tự, không tự chạy |
| Nguồn tài liệu (`docs/NGUON_TAI_LIEU.md`) | Mapping note cũ và bản sao lưu ngoài source |

### Bản Đồ Source Mới

| Muốn tìm phần nào | File bắt đầu đọc |
| --- | --- |
| Giỏ, quote, checkout, snapshots | `backend/services/commerce.php`, `commerce_catalog.php`, `backend/controllers/client/commerce.php` |
| Ví, QR, inbox, memo và audit | `backend/services/commerce_payment.php`, `sepay_payment.php`, `backend/controllers/callbacks/sepay.php` |
| Adapter, unit, Review và hoàn | `backend/services/commerce_provider.php`, `commerce_fulfillment.php`, `commerce_cutover.php` |
| Cọc / ETA / hai đợt / hoàn | `backend/services/commerce_preorder.php`, `frontend/components/commerce-preorder-order.php` |
| Worker / hiệu ứng / giám sát | `scripts/process-commerce.php`, `backend/services/commerce_effects.php`, `commerce_monitor.php` |
| UI khách / Admin | `frontend/pages/account/commerce.php`, `frontend/pages/admin/commerce.php`, `frontend/components/commerce-payment.php` |
| Menu không reload / lifecycle | `frontend/public/assets/js/account-navigation.js`, `frontend/layouts/account/menu.php`, các script `data-account-script` |
| Active menu / theme quản trị | `frontend/public/assets/js/admin-navigation.js`, `frontend/public/assets/css/admin-console.css`, `backend/services/site_settings.php` |
| Dashboard tiền / Order | `backend/services/finance_dashboard.php`, `backend/controllers/admin/finance_stats.php`, `frontend/components/admin-finance-dashboard.php` |
| Gate / Google / privacy / Admin profile | `backend/services/profile.php`, `google_link.php`, `auth_navigation.php`, `profile_privacy.php`, `account_identity.php`, `admin_profile.php` |
| Ticket / receipts / nhớ chat | `backend/services/ticket_reply.php`, `support_chat_receipts.php`, `support_chat_lifecycle.php`, `frontend/public/assets/js/landing-support-chat.js` |
| Email / bảo mật / đánh giá | `backend/services/email_codes.php`, `security_alerts.php`, `customer_mail.php`, `marketing_mail.php`, `customer_reviews.php` |

Các comment tiếng Việt trong source có nhãn `VYNX-FEATURE` để tra tính năng. [Tra cứu tính năng](docs/TRA_CUU_TINH_NANG.md) và [kế hoạch chú thích](docs/KE_HOACH_CHU_THICH_SOURCE.md) là bản đồ bổ trợ; khi cần chỉ dòng code, đối chiếu function/file trên commit thực tế, không dùng số dòng từ bản cũ sau khi source thay đổi.

**Idempotency:** một ý định/giao dịch không lặp tác động khi retry theo đúng key. **Review:** kết quả chưa rõ cần đối soát. **Grounding:** ràng buộc claim với nguồn hợp lệ. **RBAC:** cấp quyền theo role nhưng vẫn kiểm ownership. **Demo:** mô phỏng nghiệp vụ, không máy thật. **Fine-tuning:** thay trọng số model, không phải cách cải tiến hiện tại.

### Giấy phép và ghi công

Baseline chưa có file giấy phép chung ở thư mục gốc. Các thư viện, tài sản và bản port giữ ghi công và điều khoản đi kèm từng thành phần. [React Bits](frontend/public/assets/licenses/react-bits-LICENSE.md) · [CKEditor](frontend/public/assets/back-end/ckeditor/LICENSE.md) · [Remix Icon](frontend/public/assets/vendor/remixicon-4.6.0/License)

Mã website được đối chiếu tại commit `2c1911c530d22ca272bce4ea601057b50088fc48`. Mốc phát hành cũ mô tả đúng phạm vi của từng đợt. Các kiểm tra triển khai gần nhất được dẫn theo ngày và theo đúng thành phần đã được kiểm tra.
