# VynxCloud

### Bản Công Bố Source 06/12/2026

Đợt này đưa lên GitHub các phần mã ứng dụng đã chạy trên Azure nhưng chưa có trên `main`: khóa đăng nhập tạm thời, resolver IP tin cậy và timeout HTTP, ticket có xác nhận Admin, xưng hô theo tài khoản, link trong tin nhắn, tìm kiếm/lịch sử quản trị và catalog công khai cho bot. Bổ sung lưu ý chờ QR, bản sửa CSS Đơn hàng/email tài khoản và UI Affiliate tối giản.

[Biên bản phạm vi, kiểm thử và giới hạn](notes/releases/2026-12-06/README.md) tách **đồng bộ source**, **thay đổi UI mới** và **bản nháp chưa phát hành**. Không deploy lại toàn website, chạy lại migration, thay webhook/SMTP, số dư, đơn hàng, worker hay cấu hình bot. Không xem lần công bố này là nghiệm thu ticket AI chuyên sâu: worker mới vẫn chưa được bật trong đợt này. Affiliate vẫn còn rủi ro chuyển hoa hồng legacy được ghi rõ trong biên bản.

### Theo Dõi Deployment

[Deployments](https://github.com/EmBeHocCode/vynx/deployments) và workflow [Record verified deployment](https://github.com/EmBeHocCode/vynx/actions/workflows/record-deployment.yml) chỉ ghi nhận bản phát hành do người vận hành xác minh; không SSH và không tự deploy khi push. Không ghi một commit tổng hợp là toàn bộ source production khi chỉ đối chiếu hoặc triển khai một phạm vi nhỏ.

**Nền tảng thương mại dịch vụ VPS và Hosting, quản lý vận hành và trợ lý Meow-AI.**

> **Đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

VynxCloud gồm Landing công khai, Console khách hàng và Admin Dashboard. Website quản lý tài khoản, catalog, đơn hàng, ví, thanh toán, dịch vụ, email và hỗ trợ; Meow-AI bổ sung tư vấn, hướng dẫn và báo cáo có kiểm soát quyền. **Phạm vi Commerce hiện tại chỉ VPS và Hosting.** Domain nhập khi mua Hosting là domain khách đã sở hữu để kết nối dịch vụ; không có sản phẩm đăng ký/bán Domain riêng.

| Thông tin | Giá trị |
| --- | --- |
| Website | [vynxcloud.me](https://vynxcloud.me) |
| Source website | [EmBeHocCode/vynx](https://github.com/EmBeHocCode/vynx) |
| Source trợ lý | [EmBeHocCode/Meow-AI](https://github.com/EmBeHocCode/Meow-AI) |
| Mốc rà tài liệu | Nội dung chi tiết ngày **01/12/2026**, bổ sung phạm vi công bố source **06/12/2026** ở đầu trang |
| Baseline code của README | Phần lịch sử ngày 01/12 dựa trên `5d1f9cd9`; source cập nhật ngày 06/12 có biên bản và manifest riêng, không suy ra toàn VPS cùng một commit |
| Backend / database | PHP page/controller/service, MySQLi, MariaDB/InnoDB |
| Triển khai website được ghi nhận | Windows Azure: Caddy → PHP 8.2/router → MariaDB; trợ lý qua kết nối server-to-server theo cấu hình riêng |

**Đọc đúng hiện trạng:** mốc 22/11 chỉ deploy code dormant là **lịch sử**, không còn mô tả trạng thái mới nhất. Báo cáo phát hành 24/11 ghi nhận Wallet, QR Order, nạp ví và xử lý SePay đã mở; migration Payment/Fulfillment, đối soát, preorder/tồn hàng đã được triển khai theo từng release. Ngày 01/12 bổ sung dashboard tài chính, quản lý hồ sơ, xác minh email trước mua, Google, riêng tư, menu và nhớ chat. Đặt trước đã có module nhưng chỉ nhận cho gói hết hàng có offer/ETA hợp lệ, không tự mở cho mọi gói.

**Trạng thái Git:** sáu nhóm thay đổi ngày 01/12 đã push fast-forward lên `main`, kết thúc ở `5d1f9cd9`. Đợt deploy menu cuối ngày đối chiếu **74 file runtime thuộc allowlist** khớp bản tổng hợp; không có nghĩa toàn repo, mọi worker hoặc mọi tích hợp đều đã được kiểm đầu-cuối. Những file nháp bot/route đang sửa và tài liệu handoff chưa phát hành ở working tree không được dùng làm cam kết tính năng trong README.

**Tình trạng hàng:** lần kiểm tra phát hành 01/12 giữ nguyên **18 gói VPS và 6 gói Hosting ở `out_of_stock`** theo yêu cầu chủ website. Đây là snapshot tại thời điểm đó, không phải số lượng catalog cố định hay tồn kho thời gian thực. Khả năng thanh toán hoạt động không có nghĩa được thu tiền cho sản phẩm đang hết hàng. Chế độ đồ án có thể dùng luồng tiền thật đã được duyệt nhưng tài nguyên vẫn mô phỏng, không có SSH/RDP thật.

Nguồn mốc hiện hành: [ổn định thanh toán 24/11](docs/VYNXCLOUD_PAYMENT_STABILITY_RELEASE_2026-11-24.md), [tồn hàng và đặt trước 24/11](docs/VYNXCLOUD_STOCK_PREORDER_RELEASE_2026-11-24.md), [tổng hợp code 01/12](notes/RELEASE_BATCH_2026-12-01.md). README này không đọc trực tiếp số dư, giao dịch khách hoặc trạng thái worker hiện tại; các trạng thái vận hành phải kiểm lại trước mỗi lần phát hành.

**Phạm vi sơ đồ:** sơ đồ chính mô tả cơ chế phát hành của Vynx, không phải code nháp hoặc kế hoạch tương lai. Hai sơ đồ checkout cũ đã chuyển sang [phụ lục tương thích](docs/LEGACY_CHECKOUT_REFERENCE.md). Bảng [rà từng sơ đồ và nội dung lỗi thời](docs/README_DIAGRAM_REVIEW_2026-12-01.md) ghi rõ lý do điều chỉnh và nguồn đối chiếu.

**Rà luồng 01–02/12:** [báo cáo kiểm tra Landing/Auth/Mua hàng/Người dùng/Cpanel](docs/WEB_FLOW_AUDIT_2026-12-02.md) tách bằng chứng source, local fixture và production guest. Mua trực tiếp đạt 95/95 browser checks; vẫn còn lỗi lời mời đánh giá, search cpanel thiếu file, lọc ngày Lịch sử và rủi ro Affiliate legacy. Test gốc có phần chưa cập nhật; không coi kết quả fixture là nghiệm thu thanh toán/provider thật. Chưa sửa ứng dụng hoặc phát hành từ lượt audit này.

### Những Thay Đổi Mới

**Trải nghiệm hiện hành:** Console mở catalog cho khách chưa đăng nhập; sidebar dùng **Server** với tab Hosting/Cloud VPS. Sản phẩm có **Thanh toán | Đặt trước**; Thanh toán mở lựa chọn ví hoặc QR, không buộc nạp ví trước. Giỏ hàng công khai đã được thay bằng mua trực tiếp; URL giỏ cũ chuyển sang Đơn hàng, dữ liệu/API giỏ vẫn giữ để tương thích. Popup bắt đọc chính sách khi vào Console đã bỏ; không có nghĩa các điều khoản mua/đặt trước bị bỏ.

**Cập nhật 01/12:** bỏ mục hóa đơn dịch vụ độc lập khỏi sidebar, đưa liên kết **Lịch sử thanh toán dịch vụ** vào Thanh toán; Order có link tới đúng khoản dịch vụ. Menu chỉ rõ mục đang chọn, sửa tương phản sáng/tối và tên Google dài. Cpanel bổ sung hồ sơ khách, dashboard tách nạp ví/QR Order/chi ví. Hỗ trợ nhanh có “Đang soạn tin”, Đã gửi/Đã nhận/Đã xem và khôi phục hội thoại qua chuyển trang/F5 trong cùng tab.

QR thanh toán Order dùng **chung `/api/sepay/webhook` với nạp ví**, phân luồng theo mã tham chiếu. Không cần webhook riêng cho Order; không cộng tiền Order vào ví. Cờ tạo thanh toán mới tách với cờ tiếp nhận khoản đã chuyển. Một tài khoản ngân hàng chỉ có một nguồn tự động ghi sổ; không bật bank cron song song với SePay cho cùng nguồn tiền.

| Nhóm | Nội dung đã có trong source | Trạng thái / giới hạn |
| --- | --- | --- |
| Mua trực tiếp và Orders | VPS/Hosting, nhiều cấu hình/chu kỳ, số lượng VPS, báo giá server, snapshot và lịch sử/quản trị đơn | Không còn giỏ công khai; tạo Order không tự trừ ví hoặc gọi provider |
| Payment và cấp dịch vụ | Wallet, QR ORDER tách TOPUP, inbox, ledger, worker, adapter cũ, đối soát/hoàn tiền | Đã có release mở thanh toán; cấp tài nguyên live vẫn cần provider, flags và chứng cứ riêng |
| Đặt trước 50% | Gói hết hàng, offer/ETA do Admin đặt, hai đợt thanh toán, email báo có hàng, hủy/hoàn | Module đã bật theo release; còn phụ thuộc tình trạng gói và offer, chưa chứng nhận cọc/live provider mọi trường hợp |
| Tài khoản và bảo mật | Mã email sáu số, khôi phục username/mật khẩu, xác minh email trước mua, Google/linking, 2FA, hồ sơ riêng tư | Họ tên + email đã xác minh + điện thoại là điều kiện mua; CCCD/địa chỉ không bắt buộc |
| Trải nghiệm và cộng đồng | Menu tài khoản không reload, Server gộp danh mục, dịch vụ tách khỏi hồ sơ, phân trang ổn định, đánh giá có avatar/sản phẩm, Admin kiểm duyệt | Giữ ownership/quyền riêng tư; không giả instant khi mạng chưa trả dữ liệu |
| Quản trị và hỗ trợ | Hồ sơ khách, thống kê dòng tiền/Order, ca trực, ticket, typing/receipts và nhớ chat theo tab | Có kiểm thử cô lập và deploy chọn lọc; không dùng polling/HTTP 200 làm chứng nhận realtime hoặc thành công nghiệp vụ |

Email chào mừng, biên nhận, nhắc hạn và chiến dịch ưu đãi có queue riêng. Ưu đãi chỉ gửi cho khách đã xác nhận đăng ký nhận; không phụ thuộc việc khách bật nhận ưu đãi để gửi thư bảo mật/giao dịch.

## Mục Lục

| Chủ đề | Chủ đề |
| --- | --- |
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
| [11. Meow-AI và hỗ trợ](#meow-ai) | |

<a id="bai-toan"></a>
## 1. Bài Toán Và Phạm Vi

Khách cần chọn cấu hình theo nhu cầu, theo dõi số dư, đơn và dịch vụ. Người vận hành cần quản lý catalog, duyệt/đối soát, hỗ trợ và hiểu kết quả kinh doanh. Trợ lý phải dùng đúng dữ liệu được phép, không biến lời chat thành bằng chứng thanh toán hoặc quyền quản trị.

| Tác nhân | Hành trình |
| --- | --- |
| Khách chưa đăng nhập | Xem landing/chính sách/catalog trong Console, dùng hỗ trợ nhanh; đăng nhập khi vào chức năng riêng |
| Thành viên | Xác minh email, hoàn thiện họ tên/điện thoại → Server → VPS/Hosting còn hàng → Thanh toán → Order → Wallet hoặc QR → theo dõi cấp dịch vụ |
| Người vận hành | Theo dõi dashboard, dịch vụ, hóa đơn, đối soát, ticket và cấu hình theo role |
| Trợ lý | Giải thích, tư vấn có nguồn, hướng dẫn an toàn và đọc báo cáo được cấp quyền |

VPS và Hosting là hai nhóm sản phẩm của đợt Commerce. Cronjob còn source legacy nhưng không được đưa vào Cart/Orders mới. Diễn đàn, đánh giá và affiliate là module bổ trợ. Có source tích hợp không đồng nghĩa đã bật và nghiệm thu provider thật. Website là ứng dụng reseller thương mại/quản lý, không phải hypervisor hoặc nền tảng tự tạo hạ tầng cloud từ đầu.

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
| Payment / Fulfillment | Trạng thái độc lập, ví/QR, worker theo unit, Review, hoàn theo phương thức gốc | Thanh toán đã có release kích hoạt; provider live/capacity phải nghiệm thu riêng, không thu mới khi hết hàng |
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

Mục tài khoản dùng thuật ngữ **Thanh toán**, chỉ cung cấp phương thức ngân hàng ở luồng nạp mới; không có lựa chọn thẻ cào trong giao diện này. Bảng/entry legacy có thể được giữ để bảo toàn lịch sử, không suy ra đã xóa callback cũ. AI finance có source/policy riêng nhưng automation chưa được xác nhận bật lại. Windows/RDP lab mới có template/preview offline, chưa tạo máy cho khách.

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

Local dùng Apache/XAMPP. Production website ghi nhận Caddy reverse proxy tới PHP/router Windows và MariaDB. Trợ lý có adapter/kết nối riêng; vị trí host, nhà cung cấp model và trạng thái dịch vụ phải kiểm bằng cấu hình vận hành, không suy từ tên repository hoặc sơ đồ lịch sử AWS.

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

Nguồn provider được lưu theo dịch vụ/đơn. Đổi Live/Demo không được đổi nguồn VPS đã mua. Ẩn gói catalog không được ẩn/xóa dịch vụ khách đang có. Không dùng fallback giá bịa khi API lỗi.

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

Nhánh báo cáo **live legacy** chỉ tính khi invoice paid có checkout paid, khớp user/amount, operation thuộc `buy|renew|upgrade` và provider live tường minh trong request JSON. Dữ liệu demo và bản ghi thiếu/sai chứng cứ tách riêng.

`presentation_report.php` và dữ liệu trình bày vẫn tồn tại cho các khối legacy, nhưng các khối tiền/Order hiện hành đã dùng báo cáo ở mục 10.1. Dữ liệu thực sự lưu trong DB không tự chứng minh nguồn gốc tiền thật; dữ liệu trình bày/admin bổ sung phải được phân biệt khi sử dụng kết quả.

Commerce mới có monitor riêng cho Paid chưa cấp, Review, hoàn và worker. `sales_report.php` live legacy còn dựa `vps_checkout`, không thay báo cáo tiền/Order mới hoặc đối soát kế toán. Không cộng đồng thời Payment và hóa đơn dịch vụ thành hai lần doanh thu.

| Chỉ số | Cách hiểu |
| --- | --- |
| Số giao dịch thành công | Số buy/renew/upgrade đủ điều kiện, không phải số VPS duy nhất |
| Doanh số đã xác minh | Tổng amount invoice tương ứng |
| Mua mới | Nhóm buy, tách renew và upgrade |
| Theo ngày | Biểu đồ và bảng số liệu trong tháng được chọn |
| Demo / chưa xác minh | Không nhập vào số live |
| Lợi nhuận | Chưa hiển thị khi thiếu giá vốn từng giao dịch |

Tháng dùng thời điểm hoàn tất checkout `updated_at`, múi giờ Việt Nam, khoảng nửa mở đầu tháng → đầu tháng sau. Nếu tương lai dùng `updated_at` cho chỉnh sửa hậu kỳ phải thêm completion timestamp bất biến trước khi giữ công thức này.

Query dùng sentinel/validation để phân biệt đọc thành công nhưng rỗng với helper trả mảng rỗng khi lỗi. **Không giao dịch hợp lệ = 0; lỗi dữ liệu = không khả dụng.**

### 10.3. Tình trạng VPS

Service vps_health.php (`backend/services/vps_health.php`), quyền `dashboard.view`.

| Chỉ số | Tiêu chí |
| --- | --- |
| Active | Provider live, status active, expiry sau hiện tại |
| Expiring | Tập con active, expiry trong 7 × 86400 giây tới |
| Expired | Live, status non-terminal đã biết, expiry hợp lệ không sau hiện tại |
| Attention | Live non-terminal còn lại: pending/suspended, expiry thiếu/sai hoặc status mâu thuẫn |

Demo, unknown provider và terminal `terminated/deleted/cancelled` tách riêng. Không cộng expiring thêm vào active để tạo tổng. Count và lịch sử dùng cùng tiêu chí; link `/cpanel/vps/history?health=active|expiring|expired|attention` giữ filter qua tìm kiếm/phân trang.

Panel phản ánh **DB tại lúc tải**, không phải uptime/power status provider. CPU/RAM/uptime chung đo máy chạy web, không đo máy VPS đang bán.

<a id="meow-ai"></a>
## 11. Meow-AI, Chat Khách Và Chat Admin

### 11.1. Chat Khách Và Phòng AI Quản Trị Là Hai Luồng Khác Nhau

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

Bot được tư vấn, hướng dẫn, xem báo cáo có nguồn và đề xuất. Không tự cộng tiền, cấp role, đọc secret, truy cập SQL/SSH hoặc xác nhận cấp máy/hoàn tiền từ lời chat. Module tài chính riêng cần proof/policy/executor được duyệt; chat không mở khóa module đó.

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
    users ||--o{ commerce_orders : places
    commerce_orders ||--|{ commerce_order_items : snapshots
    commerce_orders ||--o{ commerce_order_events : audits
    commerce_orders ||--o{ commerce_payments : attempts
    commerce_payments o|--o{ commerce_payment_events : optional_match
    commerce_order_items ||--o{ commerce_fulfillments : units
    commerce_fulfillments ||--o| commerce_refund_requests : at_most_one_request
    commerce_orders ||--o| commerce_preorders : optional
    commerce_preorders ||--o{ commerce_preorder_payments : installments
    commerce_payments ||--o| commerce_preorder_payments : stage
    commerce_payments ||--o| commerce_preorder_refunds : refunds
```

Đây là **quan hệ nghiệp vụ**, không khẳng định mọi cạnh có FOREIGN KEY SQL (Phase 1 có quan hệ do service kiểm). Một inbox event có thể chưa khớp Payment hoặc là TOPUP, nên cạnh từ event sang Payment là tùy chọn; request hoàn thường có tối đa một dòng cho mỗi fulfillment unit theo UNIQUE. Preorder hoàn theo từng Payment gốc, không tự hoàn toàn Order trong một dòng.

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

### 12.3. Schema và migration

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

Các CLI schema mặc định **dry-run**, `--apply` chỉ chấp nhận database loopback `vynx_test_*` hoặc `vynx_staging_*`. Preflight phát hiện bảng tương đương, migration dở, engine/cột/index/FK không tương thích thay vì tạo trùng. Không giả định `options.key` có UNIQUE trên mọi môi trường; kiểm schema thực tế trước dùng UPSERT. Không bỏ guard để chạy migration production cho nhanh. Tám dòng trên chỉ là thứ tự nhóm Commerce/hồ sơ/chat bổ sung, **không phải toàn bộ migration từ DB trống**.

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

| Khu vực | Route ví dụ |
| --- | --- |
| Public/auth | `/`, `/login`, `/register`, `/forgot-password`, `/login/google` |
| Console/profile | `/home?tab=hosting`, `/home?tab=vps`, `/customer/profile`, `/customer/security`, `/user/{id}` |
| Thanh toán/hóa đơn | `/customer/payments`, `/deposit`, `/customer/balance`, `/customer/invoice`, `/customer/deposit` |
| Orders hiện hành | `/customer/orders`, `/customer/orders/{public_id}`, `/cpanel/orders`, `/cpanel/orders/{public_id}` |
| Route giỏ tương thích | `/customer/cart` chuyển sang Orders, không phải màn giỏ hiện tại |
| VPS | `/vps`, `/customer/history/vps`, `/customer/history/vps/dashboard/{id}` |
| Hỗ trợ/forum | `/customer/ticket`, `/forum`, `/forum/post/{id}` |
| Đánh giá | `/customer/reviews`, `/reviews`, `/cpanel/reviews` |
| Admin | `/cpanel/home`, `/cpanel/vps/history`, `/cpanel/vps/reconciliation`, `/cpanel/meow-ai` |
| Admin hồ sơ / catalog | `/cpanel/user/edit/{id}`, `/cpanel/services/mode`, `/cpanel/hosting/package`, `/cpanel/vps/plan` |

| Method | Endpoint | Kiểm soát chính |
| --- | --- | --- |
| POST | `/model/login`, `/model/register` | CSRF, validation, CAPTCHA theo cấu hình |
| POST | `/model/order/vps`, `/model/renew/vps`, `/model/upgrade/vps` | Session, ownership theo luồng, giá backend, transaction |
| POST | `/model/action/vps` | Chủ dịch vụ, nguồn provider, action hợp lệ |
| POST | `/api/sepay/webhook` | Callback auth, payload và chống trùng |
| POST | `/model/commerce` | Session, CSRF, owner, revision/quote/request key; quyền riêng cho action quản trị |
| GET | `/api/deposit/status` | Invoice của chính tài khoản |
| POST | `/model/support-chat` | Visit/session, CSRF/quyền theo action, vòng đời |
| GET/POST | `/model/admin/meow-ai` | Permission, owner room; CSRF khi ghi |
| GET/POST | `/model/admin/meow-finance` | Policy/proof/identity; không chat bypass |
| GET | `/model/admin/finance-stats` | `finance.view`, tháng hợp lệ, no-store, báo cáo chỉ đọc; guest 401/member thiếu quyền 403 |
| POST | `/model/admin/vps/reconcile` | Admin, CSRF, căn cứ và xác nhận |
| POST | `/cpanel/database/export` | Quyền riêng, CSRF; không guest/bot |

Đây là bảng định hướng, không OpenAPI đầy đủ. Nguồn route: [.htaccess](.htaccess) và [router Windows](scripts/windows-php-router.php). Local thêm mount qua helper. [API_Documentation.md](API_Documentation.md) là Agency reference lịch sử, không tự là contract hiện hành hoặc SLA đã duyệt.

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
git clone https://github.com/EmBeHocCode/vynx.git C:\xampp\htdocs\vynx_v1.1.0
Set-Location C:\xampp\htdocs\vynx_v1.1.0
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
    U["Browser"] -->|"HTTPS"| C["Caddy / Azure Windows"]
    C --> P["PHP web + router, loopback"]
    P --> D[("MariaDB")]
    P --> F["Media / cache của web"]
    SE["SePay"] -->|"HTTPS webhook chung"| C
    P -->|"Hỗ trợ / chat quản trị, khi được cấu hình"| AI["Adapter hỗ trợ hoặc bridge Meow, scope riêng"]
    T["Task Scheduler: chỉ các task đã cài và được duyệt"] --> CW["Commerce CLI: Payment → Fulfillment → Effects"]
    CW -->|"Inbox / ledger / trạng thái / heartbeat / outbox"| D
    CW -->|"Demo hoặc NCC theo snapshot và flags"| PR["Adapter VPS / Hosting"]
    T --> MW["Customer mail / security alerts CLI"]
    MW -->|"Đọc queue / lưu kết quả"| D
    MW -->|"Khi SMTP được cấu hình"| SMTP["SMTP"]
    T -.->|"Nếu task memory riêng được cấu hình"| MEM["Memory outbox CLI của phòng quản trị"]
    MEM --> D
    MEM -->|"Sync/revoke theo owner"| AI
```

Sơ đồ dừng ở các thành phần repo Vynx biết/cấu hình. Không mặc định dịch vụ AI nằm trên AWS, có Next.js Dashboard hay luôn dùng một provider/model cụ thể. Chat hỗ trợ là request/handler riêng, không phải Payment Worker gọi LLM để duyệt tiền. Đường Task Scheduler không chứng minh mọi task đã cài hoặc đang khỏe; cần đọc lịch và heartbeat tại thời điểm vận hành. Nguồn: [router](scripts/windows-php-router.php), [Commerce worker](scripts/process-commerce.php), [mail](scripts/process-customer-mail.php), [cảnh báo bảo mật](scripts/process-security-alerts.php), [memory worker](scripts/process-meow-memory.php). VM web không được dùng làm sản phẩm remote bán cho khách.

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
node tests/auth-navigation-http.cjs C:/xampp/php/php.exe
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
& C:/xampp/php/php.exe tests/vps-checkout.php
& C:/xampp/php/php.exe tests/vps-order-workflow.php
& C:/xampp/php/php.exe tests/checkout-http.php --order-audit --audit-http-only
& C:/xampp/php/php.exe tests/monthly-sales.php
& C:/xampp/php/php.exe tests/vps-health.php
& C:/xampp/php/php.exe tests/meow-readonly.php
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
| Cpanel search / Lịch sử | Source thiếu handler trang search; hai trang log/biến động bỏ qua quick-date và khoảng cùng ngày | Hoàn thiện hoặc ẩn search chưa có backend; dùng helper ngày chung, giữ filter qua phân trang; xem báo cáo audit 02/12 |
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

Lợi nhuận chờ giá vốn; Hosting/Cronjob chờ chứng cứ billing; báo cáo so tháng trước/khách mua/gói bán chạy còn là hướng mở rộng. Ưu tiên an toàn giao dịch trước biểu đồ mới.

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

Tài liệu cập nhật theo baseline code **`5d1f9cd9` ngày 01/12/2026** và các hồ sơ phát hành liên quan. Các note ban đầu có câu “chưa commit/push” mô tả thời điểm tạo note; đợt tổng hợp sau đó đã đưa code lên `main`, không sửa lịch sử release để giả có kiểm thử mới. Phần audit tháng 10 và dormant deploy 22/11 chỉ dùng theo mốc. Lượt rà README không đổi ứng dụng, feature flag, dữ liệu, worker, credential hoặc cấu hình production; không tự tuyên bố mọi tính năng đã hoàn thành/ổn định 100%.
