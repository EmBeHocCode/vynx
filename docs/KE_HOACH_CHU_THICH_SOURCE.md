# Kế Hoạch Chú Thích Source Vynx Theo Tính Năng

Cập nhật: **12/11/2026**. Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.

**Phát hành gần nhất:** bản Việt hóa `54f6e827` đã push GitHub; Azure đã cập nhật và hậu kiểm 77 file, giữ nguyên 27 file khác bản nền/chưa xác minh hoặc chưa có trên server. Xem [biên bản phát hành comment tiếng Việt](PHAT_HANH_COMMENT_TIENG_VIET_20261112.md). Lượt chú thích trước đó `853c143f` đã cập nhật 86 file theo [biên bản riêng](PHAT_HANH_CHU_THICH_20261112.md); hai lượt có phạm vi khác nhau. Không coi đây là đồng bộ toàn bộ source local. Các câu "chưa commit/deploy" trong lịch sử mô tả thời điểm kiểm chứng trước yêu cầu phát hành.

## Quy Ước Phạm Vi

Chia **nhóm công việc**, không di chuyển, đổi tên file hoặc thay đổi kiến trúc. Danh sách bao gồm toàn bộ **112 file PHP trong backend/** tại thời điểm kiểm kê, không phải tuyên bố đã rà toàn bộ frontend, script ngoài backend hoặc mọi tính năng runtime.

- **Đã rà chú thích nhóm 1/2/3/4/5:** đã đọc và bổ sung/đối chiếu chú thích các khối nghiệp vụ của file trong đợt tương ứng. Không đồng nghĩa đã chạy nghiệm thu tính năng.
- **Có mốc, chờ rà sâu:** file đã có một số comment từ các đợt trước; chưa đánh dấu hoàn tất nhóm chỉ vì có comment đầu file hoặc đếm được keyword.
- **Chưa chú thích theo nhóm:** chưa có mốc VYNX-FEATURE tại lúc kiểm kê; cần đọc code trước khi thêm, không chèn mô tả mẫu hàng loạt.

Một file được xếp vào đúng một nhóm chính để dễ giao việc; service dùng chung có thể cần đọc trong nhiều luồng. Trạng thái được cập nhật sau từng nhóm, không tự chuyển sang hoàn thành theo số lượng comment.

## Tiến Độ

### Đợt Việt Hóa Comment Tiếng Anh — 12/11/2026

Đã rà **441 file PHP, JavaScript/CJS, CSS, HTML, PowerShell, Python và `.htaccess`** trong backend, giao diện, script, wrapper và test của Vynx; rà thêm **23 file migration SQL**. Dịch 668 khối/dòng comment ở 154 file, cộng 23 dòng ghi chú của 13 migration: tổng **167 file source thay đổi**. Chỉ dịch phần giải thích, không đổi code hoặc giao diện. Đây là lượt dịch ngôn ngữ, không thay cho việc tiếp tục viết giải thích sâu ở các nhóm chưa hoàn tất.

Giữ nguyên bản quyền/tác giả, thông tin nhận diện mẫu gốc, tên hàm/biến/API, chỉ thị công cụ, shebang và ví dụ lệnh/mã đang được comment. Không dịch mã thư viện trong `vendor`, tài nguyên thư viện/biểu tượng và file CSS được sinh tự động. Các phần tiếng Anh còn thấy trong mẫu gốc như `multi-lang.js`, font biểu tượng hoặc thông tin tác giả không được xem là comment nghiệp vụ cần viết lại.

Kiểm chứng tĩnh: phần nội dung ngoài comment của 441 file khớp trước/sau; 321 PHP parse hợp lệ, AST của 77 JavaScript/CJS không đổi và sáu PowerShell parse hợp lệ. Cả 23 migration giữ nguyên SQL ngoài comment. Số dòng các file không đổi, 158 mốc tính năng vẫn đúng; `git diff --check` đạt. Không có test literal nào còn phụ thuộc nguyên câu giải thích tiếng Anh đã dịch. Không chạy ứng dụng, bộ test ghi DB, migration, model hoặc API bên ngoài trong lượt dịch. Sau đó, theo yêu cầu phát hành, đã commit/push `54f6e827` và deploy chọn lọc 77 file; kết quả và 27 file giữ nguyên nằm trong biên bản ở đầu tài liệu.

### Đợt Viết Lại Cho Dễ Hiểu — Đang Thực Hiện

**Phản hồi ngày 12/11: có comment trong 112 file chưa có nghĩa người mới đọc đã hiểu.** Các bảng hoàn thành bên dưới là lịch sử bổ sung/kiểm chứng comment, không phải kết luận văn phong đã đạt ở toàn bộ năm nhóm. Đợt hiện tại thay các câu ngắn nặng thuật ngữ bằng lời giải thích sát đoạn code; bỏ các khối trùng ý thay vì chồng thêm tiêu đề.

Một đoạn giải thích mới cần giúp người đọc trả lời được: dữ liệu của ai, lấy ở đâu, điều kiện này kiểm gì, nếu đúng/sai chạy tới đâu, và thao tác nào thực sự làm thay đổi dữ liệu. Thuật ngữ vẫn có thể xuất hiện để nối với tên hàm, nhưng được giải nghĩa tại chỗ. Ví dụ tiền và cấu hình đều ghi rõ là giả định, không phải dữ liệu hiện hành.

| Nhóm | Phạm vi đã viết lại trong đợt 12/11 | Phần đã giải thích cụ thể hơn |
| --- | --- | --- |
| 1. Tài khoản | `controllers/client/login.php`, `register.php`, `authenticator.php`, `updatepassword.php`; `services/auth_security.php` | Mã form khác phiên đăng nhập; tìm tài khoản và kiểm mật khẩu; mã OTP khác khóa 2FA; ai được đổi mật khẩu; cookie, ID tài khoản và ID lần đăng nhập khác nhau. |
| 2. VPS, Hosting, Cronjob | `controllers/client/buyvps.php`, `actionvps.php`, `buyhosting.php`; `services/vps_checkout.php`, `hosting_demo.php`, `idempotency.php` | Đơn vị disk, công thức giá/coupon, mã lần mua, trừ ví trước cấp máy, khi nào hoàn tiền/chờ kiểm tra, ID webshop khác ID nơi cấp, ví Hosting demo khác ví thật. Chưa viết lại Cronjob trong đợt này. |
| 3. Ví, thanh toán, thống kê | `controllers/callbacks/sepay.php`; `services/sepay_payment.php`, `sales_report.php` | Đọc thông báo ngân hàng, xác thực rồi mới cộng ví, giao dịch gửi lại, công thức trả nợ/khuyến mại, số dư khác lũy kế, tháng không bán được gì khác lỗi đọc báo cáo. |
| 4. AI, hỗ trợ, diễn đàn | `controllers/admin/meow_ai.php`, `controllers/public/support_chat.php`, `controllers/client/ticket.php`; `services/meow_ai.php`, `support_ai.php` | Một ticket có nhiều tin; giữ lượt trả lời khác gọi bot; lịch sử lấy ở đâu; PHP trả trực tiếp khác câu model; quyền/ca đổi khi chờ; lưu trữ phòng khác đồng bộ bộ nhớ. Chưa viết lại diễn đàn trong đợt này. |
| 5. Quản trị, nền tảng | `services/admin_permissions.php`, `admin_user_security.php`, `db.php`, `functions.php` | Người thao tác khác người bị sửa; vai trò khác quyền cụ thể; dấu ? nhận giá trị thế nào; lấy một hàng khác lấy danh sách; lưu/hủy nhiều lệnh DB cùng nhau; redirect, định dạng tiền và làm sạch chuỗi. |

**Còn tiếp tục:** các file không nằm trong bảng trên vẫn giữ chú thích cũ, chưa được tính là đã viết lại theo văn phong mới. Ngay trong file đã sửa cũng không khẳng định mọi dòng đã giải thích đủ hoặc dễ hiểu với người đọc. Bước rà tiếp cần ưu tiên gia hạn/nâng cấp VPS, quản lý Hosting/Cronjob, phục hồi mật khẩu/hồ sơ, tài chính AI, diễn đàn và các nhánh quản trị còn lại theo đúng nhóm hiện có.

**Phạm vi thay đổi:** chỉ comment PHP và tài liệu tra cứu. Không đổi logic, SQL, thông báo trả về, bố cục hoặc đường dẫn ứng dụng. Kiểm tra bằng cách parse và so token thực thi của toàn bộ backend với bản chụp trước đợt; kiểm riêng luồng đăng nhập và các link tra cứu. Đây là kiểm chứng tĩnh, không thay cho nghiệm thu tính năng. Không chạy bootstrap, DB, model, API nhà cung cấp, migration, commit hoặc deploy.

**Kết quả kiểm chứng lượt 12/11:** parse 112 file PHP backend đạt; token thực thi của cả 112 file khớp bản chụp trước lượt sửa (chỉ bỏ comment/khoảng trắng, vẫn giữ chuỗi, SQL và HTML). Lượt này viết lại ở 23 file theo phạm vi trong bảng, không đồng nghĩa đã hoàn tất nội dung của 112 file. Đã cập nhật 16 link dòng và kiểm đúng 158 mốc tính năng; kiểm riêng luồng đăng nhập đạt với 6 khối JavaScript nội tuyến và 192 link tài liệu/file. `git diff --check` không báo lỗi khoảng trắng. Các con số này xác nhận phạm vi và tính nguyên vẹn của code, không đo được người đọc đã hiểu đến đâu.

### Lịch Sử Các Đợt Trước

### Đợt Giải Thích Sát Cụm Code

Yêu cầu bổ sung: giải thích ngay cạnh điều kiện, truy vấn, phép tính và nhánh lỗi, bằng tên thao tác tiếng Việt có dấu; không chỉ thêm phần giới thiệu chức năng. Giữ nguyên các comment hữu ích đã có. Trạng thái dưới đây độc lập với lần rà 112 file trước đó.

| Nhóm | Phạm vi | Tiến độ đợt sát cụm code |
| --- | --- | --- |
| 1. Tài khoản và xác thực | 15 file | Đã bổ sung 15/15, parse/token thực thi khớp bản trước đợt |
| 2. VPS, Hosting, Cronjob | 39 file | Đã bổ sung 39/39, parse/token thực thi khớp bản trước đợt |
| 3. Ví, thanh toán, thống kê | 17 file | Đã bổ sung 17/17, parse/token thực thi khớp bản trước đợt |
| 4. AI, hỗ trợ, diễn đàn | 23 file | Đã bổ sung 23/23, parse/token thực thi khớp bản trước đợt |
| 5. Quản trị, nền tảng | 18 file | Đã bổ sung 18/18, parse/token thực thi khớp bản trước đợt |

Comment giải thích **vì sao cần khối code, biến nào lấy từ phiên/form/DB, khi nào có thay đổi dữ liệu, hàm gọi tiếp nằm ở đâu và lỗi thì dừng/hoàn tác thế nào**. Không chú thích máy móc từng dấu ngoặc/phép gán, không coi số lượng comment là kiểm thử chức năng, chưa commit/deploy.

**Kết quả đợt sát cụm code: 112/112 file trong kế hoạch đã có bổ sung ngay tại khối xử lý, không chỉ đầu file.** Ví dụ: quy đổi GB/đơn vị tính giá, mã giao dịch chống thu tiền lặp, chủ tài khoản khác người thao tác, lỗi UPDATE không đổi hàng, lựa chọn nguồn trả lời AI, bộ nhớ theo phòng và dữ liệu cũ/chưa đo được. Giữ comment tổng quan và comment cũ hữu ích; không khẳng định đã giải thích từng dòng cú pháp hoặc nghiệm thu mọi nhánh runtime.

Kiểm chứng cuối: parse toàn bộ 112 PHP backend; token thực thi trước/sau khớp (giữ chuỗi, SQL và HTML trong phép so sánh). Đã dịch 17 link dòng của đợt này và kiểm đủ 158 link tính năng. Giữ nguyên EOF của session/template thư để không phát sinh thêm đầu ra. Không chạy ứng dụng, DB, scheduler, model hoặc provider; không migration, commit hay deploy.

### Đợt Rà Ban Đầu

| Thứ tự | Nhóm | Số file | Trạng thái |
| --- | --- | --- | --- |
| 1 | Tài Khoản Và Xác Thực | 15 | Đã rà chú thích 15/15 file |
| 2 | VPS, Hosting Và Cronjob | 39 | Đã rà chú thích 39/39 file |
| 3 | Ví, Thanh Toán Và Thống Kê | 17 | Đã rà chú thích 17/17 file |
| 4 | AI, Hỗ Trợ Và Diễn Đàn | 23 | Đã rà chú thích 23/23 file |
| 5 | Quản Trị Và Nền Tảng Chung | 18 | Đã rà chú thích 18/18 file |

**Đã rà chú thích đủ 112/112 file PHP backend trong cả 5 nhóm.** Hoàn tất phạm vi chú thích backend đã kiểm kê, không đồng nghĩa đã kiểm thử mọi chức năng runtime hoặc chú thích đầy đủ mọi file ngoài backend. Comment ở source local ghi đầu tài liệu; chưa đồng bộ Azure, bản local khác, commit hoặc deploy trong đợt này.

## Mẫu Chú Thích

### Đợt Trước: Bổ Sung 35 File Trọng Tâm

Đợt bổ sung sau mẫu đăng nhập dùng tên **`CHỨC NĂNG: ...` bằng tiếng Việt có dấu**, kèm các bước ngay cạnh khối xử lý. Không yêu cầu người trình bày nhớ keyword. Comment nêu đầu vào, nơi kiểm tra, thay đổi DB/API, kết quả và nhánh lỗi; không chỉ thêm nhãn ở đầu file.

Phạm vi đợt 35 file trước nằm trong cả 5 nhóm: tài khoản/hồ sơ; mua/quản lý VPS, Hosting, Cronjob; nạp ví/thống kê; chat AI/ticket/diễn đàn; phân quyền/quản trị và DB. Khi hoàn thành đợt 35 file, chưa bổ sung sâu đủ 112 file. Tiến độ mới nhất sau yêu cầu giải thích sát cụm code nằm trong bảng đầu tài liệu, không dùng số 35 của lịch sử này thay phạm vi hiện tại.

Tra theo tên tính năng tại [Không nhớ keyword vẫn tìm được](TRA_CUU_TINH_NANG.md#không-nhớ-keyword-vẫn-tìm-được). Mẫu đăng nhập và thay đổi bổ sung này chưa commit/deploy; không chạy bootstrap, DB, model, provider hoặc thao tác dịch vụ để kiểm tra comment.

Đã bổ sung cách giải thích dễ hiểu ở **35 file backend** trong đợt này, giữ nguyên mẫu đăng nhập của đợt trước:

| Nhóm | Số file bổ sung sâu | Nội dung |
| --- | --- | --- |
| Tài khoản | 4 | Đăng ký, quên mật khẩu, đổi mật khẩu, hồ sơ. |
| VPS, Hosting, Cronjob | 12 | Báo giá/giữ tiền/cấp phát, duyệt đơn, điều khiển, gia hạn, nâng cấp, demo/live. |
| Thanh toán, tài chính, thống kê | 5 | Webhook, cộng ví/cấn nợ, doanh số tháng, tình trạng VPS, đề nghị/duyệt tài chính AI. |
| AI, hỗ trợ, diễn đàn | 6 | Chat admin, chat công khai, ca trực/job AI, ticket, đăng bài/bình luận/đồng bộ. |
| Quản trị và nền tảng | 8 | Quyền, sửa tài khoản, cập nhật/xóa, cài đặt, DB/transaction, export SQL, metrics host. |

Kiểm chứng tĩnh: **112 file PHP backend parse hợp lệ, toàn bộ token thực thi khớp bản chụp trước đợt bổ sung** khi bỏ comment/whitespace nhưng giữ nguyên chuỗi, SQL và HTML. Mẫu đăng nhập trước đó tiếp tục đạt kiểm tra PHP và cú pháp 6 khối JavaScript nội tuyến bằng placeholder thay biểu thức PHP. **158 link dòng tính năng** đã được đối chiếu, trong đó 12 link được dịch chuyển theo comment mới. Không dùng các kiểm tra này thay nghiệm thu runtime.

Tìm `VYNX-FEATURE: KEYWORD` để đi theo tính năng qua các lớp. Mỗi khối cần giải thích mục đích, nguồn dữ liệu/quyền, điều kiện dừng hoặc kết quả. Tránh kể lại từng phép gán. Khi có rủi ro hoặc luồng legacy, ghi rõ giới hạn thay vì mô tả như tính năng đã bảo đảm đầy đủ.

```php
// VYNX-FEATURE: AUTH_PASSWORD | Kiểm tra CSRF của phiên trước khi phát yêu cầu reset.
// Token reset không thay quyền đăng nhập; việc kiểm tra hạn và tiêu thụ một lần thuộc service.
```

## Nhóm 1: Tài Khoản Và Xác Thực

Luồng đã đánh dấu: kiểm tra form/CSRF/CAPTCHA → định danh tài khoản → mật khẩu hoặc OAuth/2FA → tạo/thu hồi phiên; hồ sơ/avatar; gửi email reset → tiêu thụ token → đổi mật khẩu. File `features.php` và `session.php` được ghi rõ là legacy, không mặc định ngang mức bảo vệ của luồng mới. Chính sách chỉ rà endpoint chấp thuận trong nhóm này; service `legal.php` thuộc nhóm 5.

| File (từ source root) | Trạng thái | Trọng tâm khi rà tiếp |
| --- | --- | --- |
| [backend/controllers/client/authenticator.php](../backend/controllers/client/authenticator.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/features.php](../backend/controllers/client/features.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/forgotpasword.php](../backend/controllers/client/forgotpasword.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/google.php](../backend/controllers/client/google.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/legal_acceptance.php](../backend/controllers/client/legal_acceptance.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/login.php](../backend/controllers/client/login.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/register.php](../backend/controllers/client/register.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/updateavatar.php](../backend/controllers/client/updateavatar.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/updateinfo.php](../backend/controllers/client/updateinfo.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/controllers/client/updatepassword.php](../backend/controllers/client/updatepassword.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/services/auth_email.php](../backend/services/auth_email.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/services/auth_security.php](../backend/services/auth_security.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/services/google_auth_security.php](../backend/services/google_auth_security.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/services/profile.php](../backend/services/profile.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |
| [backend/services/session.php](../backend/services/session.php) | Đã rà chú thích nhóm 1 | Đầu vào/quyền, từng nhánh xử lý và kết quả/lỗi |

## Nhóm 2: VPS, Hosting Và Cronjob

Đã đọc và bổ sung **258 mốc chú thích trong 39 file** ngày 11/11/2026. Giữ nguyên mã thực thi, không di chuyển file. Những file đã có comment từ đợt trước được đối chiếu/bổ sung đúng các khối còn thiếu, không chỉ lặp lại comment đầu file.

| Luồng cần giải thích | Điểm vào và file đi sâu (từ backend/) | Keyword |
| --- | --- | --- |
| Mua VPS, giữ ví và cấp phát | `controllers/client/buyvps.php` → `services/vps_checkout.php` → `services/vps_order_workflow.php`/`vps_api.php` | `VPS_ORDER`, `VPS_FULFILLMENT`, `VPS_RECONCILIATION` |
| Điều khiển, cài lại, gia hạn, nâng cấp VPS | `controllers/client/actionvps.php`, `renewvps.php`, `upgradevps.php` → `services/service_management.php`, `vps_api.php`, `vps_demo.php` | `VPS_MANAGEMENT`, `VPS_REINSTALL`, `VPS_RENEW`, `VPS_UPGRADE` |
| Mua/quản lý Hosting live và demo | `controllers/client/buyhosting.php`, `actionhosting.php` → `services/hosting_management.php`, `hosting_demo.php`, `hosting.php` | `HOSTING_ORDER`, `HOSTING_MANAGEMENT`, `HOSTING_DEMO`, `HOSTING_CPANEL` |
| Thuê/gia hạn/quản lý Cronjob | `controllers/client/buycronjob.php`, `renewcronjob.php`, `actioncronjob.php` → `services/agency_api.php` | `CRONJOB_ORDER`, `CRONJOB_MANAGEMENT` |
| Hết hạn, thu hồi và gửi mail nền | `jobs/cron/vps/`, `jobs/cron/hosting/` → `services/vps_order_mail.php`, `service_management.php` | `VPS_EXPIRY`, `HOSTING_EXPIRY`, `NOTIFICATIONS` |

Các trạng thái phải phân biệt: `vps_checkout.reserved` là giữ ví; `sending` là đã gửi; `review` là chưa rõ/chờ xử lý; `paid`/`refunded` là kết quả cuối. `vps_order_queue.pending` là chờ duyệt và chưa cấp máy. Adapter demo chỉ lưu mô phỏng; Hosting demo dùng ví riêng, còn VPS demo đi qua ví checkout tài khoản. Worker Hosting legacy thu hồi sau 3 ngày và xóa bản ghi, worker VPS thu hồi sau 7 ngày và giữ `terminated`.

Các giới hạn được chú thích tại code, chưa sửa logic trong đợt này: một số endpoint/worker Hosting/Cronjob legacy không có cùng cơ chế khóa/đối soát như VPS; `addhost.php` nhánh root tham chiếu `$row` chưa xác lập trong file; `del_cronjob.php` chỉ xóa local; `getBandWidthViaAPI` hiện gọi quota endpoint, ý nghĩa thực tế phải kiểm tra response. Header coupon đã được chỉnh để không khẳng định có kiểm tra ngày hết hạn khi hàm chưa làm điều đó. Không dùng trạng thái “đã rà chú thích” làm bằng chứng các giới hạn này đã được khắc phục.

Kiểm tra nhóm 2: parse **112 file PHP** bằng tokenizer; token mã thực thi trước/sau khớp hoàn toàn sau khi loại comment/whitespace, vẫn giữ chuỗi/SQL/inline HTML trong phép so sánh. Các link dòng trong tài liệu tra cứu được cập nhật và xác minh lại. Không chạy worker thật, checkout, SMTP, model AI hoặc API nhà cung cấp; không ghi dữ liệu ứng dụng, migration hay deploy.

| File (từ source root) | Trạng thái | Trọng tâm khi rà tiếp |
| --- | --- | --- |
| [backend/controllers/admin/actionvps.php](../backend/controllers/admin/actionvps.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/admin/addhandmadehost.php](../backend/controllers/admin/addhandmadehost.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/admin/addhost.php](../backend/controllers/admin/addhost.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/admin/del_cronjob.php](../backend/controllers/admin/del_cronjob.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/admin/hosting.php](../backend/controllers/admin/hosting.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/admin/vps_reconcile.php](../backend/controllers/admin/vps_reconcile.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/actioncronjob.php](../backend/controllers/client/actioncronjob.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/actionhosting.php](../backend/controllers/client/actionhosting.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/actionvps.php](../backend/controllers/client/actionvps.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/buycronjob.php](../backend/controllers/client/buycronjob.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/buyhosting.php](../backend/controllers/client/buyhosting.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/buyvps.php](../backend/controllers/client/buyvps.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/renewcronjob.php](../backend/controllers/client/renewcronjob.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/renewvps.php](../backend/controllers/client/renewvps.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/update.php](../backend/controllers/client/update.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/controllers/client/upgradevps.php](../backend/controllers/client/upgradevps.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/hosting/expired.php](../backend/jobs/cron/hosting/expired.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/hosting/extend.php](../backend/jobs/cron/hosting/extend.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/hosting/remove.php](../backend/jobs/cron/hosting/remove.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/vps/expired.php](../backend/jobs/cron/vps/expired.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/vps/orders.php](../backend/jobs/cron/vps/orders.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/vps/remove.php](../backend/jobs/cron/vps/remove.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/jobs/cron/vps/_lifecycle.php](../backend/jobs/cron/vps/_lifecycle.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/admin_vps_catalog.php](../backend/services/admin_vps_catalog.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/agency_api.php](../backend/services/agency_api.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/hosting.php](../backend/services/hosting.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/hosting_demo.php](../backend/services/hosting_demo.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/hosting_management.php](../backend/services/hosting_management.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/hosting_mode.php](../backend/services/hosting_mode.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/idempotency.php](../backend/services/idempotency.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/provider_tls.php](../backend/services/provider_tls.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/service_management.php](../backend/services/service_management.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_api.php](../backend/services/vps_api.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_checkout.php](../backend/services/vps_checkout.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_coupon.php](../backend/services/vps_coupon.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_demo.php](../backend/services/vps_demo.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_order_mail.php](../backend/services/vps_order_mail.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_order_workflow.php](../backend/services/vps_order_workflow.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |
| [backend/services/vps_reconciliation.php](../backend/services/vps_reconciliation.php) | Đã rà chú thích nhóm 2 | Sở hữu, giá, demo/live, chống lặp, cấp phát và đối soát |

## Nhóm 3: Ví, Thanh Toán Và Thống Kê

Đã đọc và bổ sung **115 mốc chú thích trong 17 file** ngày 11/11/2026. Nội dung tập trung vào nguồn số tiền, xác thực callback, chống xử lý lặp, ràng buộc tài khoản, khóa/transaction, audit và cách đọc số liệu. Không sửa logic hoặc thực hiện giao dịch để kiểm tra comment.

| Luồng cần giải thích | Điểm vào và file đi sâu (từ backend/) | Keyword |
| --- | --- | --- |
| Nạp ngân hàng SePay | `controllers/callbacks/sepay.php` → `services/sepay_security.php`, `sepay_payment.php` | `PAYMENT_SETTLEMENT`, `WALLET_TOPUP` |
| Theo dõi khoản nạp và tra lịch sử | `controllers/client/deposit_status.php` → `services/deposit_status.php`, `recharge_history.php`, `admin_bank_history.php` | `WALLET_TOPUP`, `WALLET_HISTORY`, `ADMIN_HISTORY` |
| Thẻ cào, hoa hồng và báo giá legacy | `controllers/client/card.php`, `affiliate_withdraw.php`, `TotalCash.php`; `controllers/callbacks/card.php`; `services/card_topup.php`; `jobs/cron/bank.php` | `CARD_TOPUP_PAUSED`, `AFFILIATE`, `HOSTING_ORDER` |
| Doanh số tháng và tình trạng VPS | `services/sales_report.php`, `vps_health.php` | `MONTHLY_SALES`, `VPS_HEALTH` |
| Tài chính AI có bằng chứng | `controllers/admin/meow_finance.php` → `services/ai_finance.php` | `AI_FINANCE` |

Những điểm phải nói đúng khi trình bày:

1. `invoices` là lịch sử nạp, `tbl_invoices` là hóa đơn dịch vụ; `money`, nợ `wallet`, lũy kế `total_money` và hoa hồng `ref_money` có ý nghĩa khác nhau. Có cấn nợ thì amount hóa đơn nạp theo promotion có thể khác tiền thực cộng vào money.
2. Polling `deposit_status` chỉ đọc giao dịch đã ghi nhận, không cộng tiền; `paid` trong response này không chứng minh VPS đã được mua/cấp. QR hết thời gian UI cũng không tự hoàn giao dịch ngân hàng.
3. Nhận thẻ mới đang bị chặn bởi `VYNX_CARD_TOPUP_ENABLED=false`; callback cũ còn phụ thuộc `card_status`. Status 99 chỉ nhận xử lý thẻ/pending, callback status 1 mới đi nhánh cộng ví.
4. Doanh số tháng chỉ cộng VPS live có checkout/hóa đơn khớp; không bao gồm tiền nạp ví, Hosting/Cronjob hoặc lợi nhuận. VPS health là trạng thái/hạn từ DB, không phải tải CPU/RAM đo thực. Các báo cáo này có kiểm tra kết quả đọc, không tự coi lỗi truy vấn là 0.
5. AI propose chưa thay đổi tiền; approve phải đọc lại actor, evidence HMAC/hash nguồn, thời hạn, revision, số dư, mốc sổ ví và policy/ca trực/hạn mức khi auto. `confirm` không cộng lại khoản nạp; `daily_used` tổng hợp amount audit automatic/executed, không đồng nghĩa tiền thực đã chi.

Giới hạn legacy được ghi tại code, chưa được sửa trong đợt chú thích: chuyển hoa hồng không bọc toàn chuỗi trong transaction; job `bank.php` không dùng service settlement SePay mới và vẫn xuất payload API; callback thẻ claim/cộng ví/cập nhật trạng thái chưa là một transaction chung. `TotalCash.php` chỉ báo giá và có nhánh VPS placeholder, không dùng nó để chứng minh hệ thống tính giá VPS đầy đủ. Không suy các luồng này có cùng bảo đảm với SePay/checkout mới.

Kiểm tra nhóm 3: parse **112 file PHP**, token thực thi khớp trước/sau sau khi loại comment/whitespace; vẫn so sánh chuỗi/SQL/inline HTML. Link dòng trong bảng tra cứu được cập nhật. Không gọi API ngân hàng/thẻ, model AI, không chạy worker thật, sửa DB, migration hoặc deploy. Trạng thái production của các cờ/policy/lịch chưa được xác minh trong đợt chỉ đọc và chú thích này.

| File (từ source root) | Trạng thái | Trọng tâm khi rà tiếp |
| --- | --- | --- |
| [backend/controllers/admin/meow_finance.php](../backend/controllers/admin/meow_finance.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/callbacks/card.php](../backend/controllers/callbacks/card.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/callbacks/sepay.php](../backend/controllers/callbacks/sepay.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/client/affiliate_withdraw.php](../backend/controllers/client/affiliate_withdraw.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/client/card.php](../backend/controllers/client/card.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/client/deposit_status.php](../backend/controllers/client/deposit_status.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/controllers/client/TotalCash.php](../backend/controllers/client/TotalCash.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/jobs/cron/bank.php](../backend/jobs/cron/bank.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/admin_bank_history.php](../backend/services/admin_bank_history.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/ai_finance.php](../backend/services/ai_finance.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/card_topup.php](../backend/services/card_topup.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/deposit_status.php](../backend/services/deposit_status.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/recharge_history.php](../backend/services/recharge_history.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/sales_report.php](../backend/services/sales_report.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/sepay_payment.php](../backend/services/sepay_payment.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/sepay_security.php](../backend/services/sepay_security.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |
| [backend/services/vps_health.php](../backend/services/vps_health.php) | Đã rà chú thích nhóm 3 | Căn cứ giao dịch, khóa ví, trạng thái, audit và ý nghĩa thống kê |

## Nhóm 4: AI, Hỗ Trợ Và Diễn Đàn

Đã đọc và bổ sung **166 mốc chú thích trong 23 file** ngày 11/11/2026, giữ nguyên mã thực thi và comment cũ còn đúng. Chú thích nằm tại khối xử lý, không chỉ đầu file: đầu vào/quyền, chọn nhánh, truy vấn, khóa/transaction, lịch sử, gọi bridge, kiểm tra lại trước lưu và xử lý lỗi.

| Luồng cần giải thích | Điểm vào và file đi sâu (từ backend/) | Keyword |
| --- | --- | --- |
| Phòng chat quản trị và lịch sử riêng | `controllers/admin/meow_ai.php` → `services/meow_ai.php` → `ai_private_memory.php` | `AI_ADMIN_CHAT`, `AI_PRIVATE_MEMORY`, `AI_ACCOUNT` |
| Chat khách, ca trực và job AI | `controllers/public/support_chat.php` → `support_chat_lifecycle.php` → `support_ai.php` | `SUPPORT_CHAT`, `SUPPORT_SHIFTS`, `AI_SUPPORT_CHAT` |
| Trả lời trực tiếp từ PHP | `services/meow_readonly.php`: navigation, catalog/quote, report và chọn intent | `AI_PHP_DIRECT`, `VPS_CATALOG` |
| Gateway chỉ đọc test/staging | `meow_staging_chat.php` → `controllers/public/meow_read.php` → `meow_read_http.php`, `meow_read_gateway.php`, `meow_read_facade.php`, `meow_read_telemetry.php` | `AI_READ_TOOLS_STAGING` |
| Ticket, diễn đàn và chuông thông báo | `controllers/client/ticket.php`, `controllers/admin/ticket.php`, `controllers/forum/` → `forum.php`, `forum_admin.php`, `notifications.php` | `SUPPORT_TICKETS`, `ADMIN_SUPPORT`, `FORUM`, `FORUM_CHAT`, `NOTIFICATIONS` |

Điểm cần trình bày đúng: `ai_bot` không phải admin; gateway suy quyền từ session/DB và kênh chat, không tin role trong câu hỏi. Chat support kể cả người đăng nhập là admin vẫn không nhận tool doanh số quản trị. Gateway test/staging có ticket 60 giây, consume một lần và tối đa 6 lượt đọc; factory/kho ticket phải ngoài webroot. Nhánh thường có PHP direct và bridge, không mặc định có cùng tool/memory với staging. Bộ nhớ riêng chỉ đưa phòng archived đã sync đúng revision vào scope; lọc nhạy cảm theo mẫu không bảo đảm phát hiện mọi bí mật.

Giới hạn đã ghi ngay trong code, chưa sửa logic: báo cáo PHP direct chỉ hỗ trợ hóa đơn tạo hôm nay đang paid và checkout review, không thay doanh số tháng/lợi nhuận; facade chỉ có telemetry live nếu được cấp adapter đọc riêng, cấu hình CPU/RAM/Disk không phải số đo sử dụng. Forum chat chọn admin theo ID chứ không theo lịch ca landing; lần render đầu lấy 100 tin theo thời gian tăng. Trang danh sách forum chặn page vượt tổng sau khi đã truy vấn offset, không truy vấn lại danh sách. Ticket thường tạo/trả lời qua nhiều lệnh riêng, không có cùng transaction vòng đời như landing chat. Sync bộ nhớ giữ khóa DB trong lúc chờ bridge có timeout. Không xem các comment này là bản sửa các giới hạn.

Kiểm tra nhóm 4: parse **112 file PHP**, token thực thi trước/sau khớp khi bỏ comment/whitespace nhưng vẫn giữ chuỗi/SQL/inline HTML. Link số dòng trong bảng tra cứu được cập nhật và kiểm theo keyword. Không gọi model/provider, không chạy chức năng tạo/xóa chat thật, ghi DB, migration, commit hoặc deploy. Không đồng bộ lên Azure hay các bản local khác; comment mới chỉ có ở source root ghi đầu tài liệu này.

| File (từ source root) | Trạng thái | Trọng tâm khi rà tiếp |
| --- | --- | --- |
| [backend/controllers/admin/meow_ai.php](../backend/controllers/admin/meow_ai.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/admin/ticket.php](../backend/controllers/admin/ticket.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/client/notifications.php](../backend/controllers/client/notifications.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/client/ticket.php](../backend/controllers/client/ticket.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/forum/action.php](../backend/controllers/forum/action.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/forum/detail.php](../backend/controllers/forum/detail.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/forum/index.php](../backend/controllers/forum/index.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/public/meow_read.php](../backend/controllers/public/meow_read.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/controllers/public/support_chat.php](../backend/controllers/public/support_chat.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/ai_account.php](../backend/services/ai_account.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/ai_private_memory.php](../backend/services/ai_private_memory.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/forum.php](../backend/services/forum.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/forum_admin.php](../backend/services/forum_admin.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_ai.php](../backend/services/meow_ai.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_readonly.php](../backend/services/meow_readonly.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_read_facade.php](../backend/services/meow_read_facade.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_read_gateway.php](../backend/services/meow_read_gateway.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_read_http.php](../backend/services/meow_read_http.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_read_telemetry.php](../backend/services/meow_read_telemetry.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/meow_staging_chat.php](../backend/services/meow_staging_chat.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/notifications.php](../backend/services/notifications.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/support_ai.php](../backend/services/support_ai.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |
| [backend/services/support_chat_lifecycle.php](../backend/services/support_chat_lifecycle.php) | Đã rà chú thích nhóm 4 | Scope, lịch sử, quyền dữ liệu/công cụ, chuyển ca và commit |

## Nhóm 5: Quản Trị Và Nền Tảng Chung

Đã đọc và bổ sung **228 mốc chú thích trong 18 file** ngày 11/11/2026. Giữ nguyên logic, SQL, chuỗi và HTML đầu ra; các chú thích nằm tại hàm/nhánh và điều kiện, không chỉ tại đầu file. Với template email, comment đặt trong vùng PHP để không thêm HTML gửi cho người nhận; định dạng cuối file gốc được giữ nguyên.

| Luồng cần giải thích | File đi sâu (từ backend/) | Keyword |
| --- | --- | --- |
| Khởi động web, URL thư mục con và phiên | `bootstrap/init.php`, `services/functions.php` | `APP_BOOTSTRAP`, `APP_ROUTING`, `AUTH_SESSION`, `INPUT_VALIDATION` |
| Quyền quản trị và lưu tài khoản | `controllers/admin/update.php`, `delete.php` → `services/admin_permissions.php`, `admin_user_security.php`, `admin_feedback.php` | `ADMIN_UPDATE`, `ADMIN_DELETE`, `ADMIN_PERMISSIONS`, `ADMIN_FEEDBACK` |
| DB, transaction và chống gửi trùng | `services/db.php`, `classdb.php`, `submission_guard.php`, `search_filters.php` | `DATABASE_LAYER`, `DATABASE_TRANSACTION`, `BUSINESS_HELPERS`, `SUBMISSION_GUARD`, `SEARCH_FILTERS` |
| Cấu hình, chính sách và gửi thông báo | `services/site_settings.php`, `legal.php`, `classdb.php`, `mail/notification.php` | `ADMIN_SETTINGS`, `LEGAL_POLICIES`, `NOTIFICATION_DELIVERY`, `NOTIFICATION_TEMPLATE` |
| Xuất SQL và metrics host webshop | `controllers/admin/database_export.php`, `server_metrics.php` → service cùng tên | `DATABASE_EXPORT`, `WEB_SERVER_METRICS` |

Các ranh giới quan trọng đã ghi trong source: admin tối cao được mọi permission qua `vynx_admin_can`, các vai trò còn lại theo matrix; kiểm quyền không thay CSRF hoặc quyền sở hữu. `admin_user_save` đọc lại actor/target trong transaction, không nâng bot qua form tài khoản chung và thu hồi phiên khi đổi mật khẩu. DB wrapper không hỗ trợ transaction lồng nhau, không reconnect khi đang giữ khóa; prepared statement chỉ bind value, không bind identifier. `query_safe` trả false khi lệnh ghi không đổi hàng, không nhất thiết là lỗi SQL. Submission guard chỉ có hiệu lực trong cùng session đang mở, không thay idempotency DB.

Giới hạn được mô tả, chưa sửa logic: `bootstrap/init.php` có thể tạo secret option/ALTER schema khi thực thi; `legal_ensure_storage` cũng có CREATE TABLE/seed. Dispatcher update/delete legacy không kiểm CSRF chung; riêng cập nhật gói VPS giao service kiểm token. Helper ví legacy chưa tự khóa số dư/đối soát/chống trùng; `revenue*` tính tiền nạp từ invoices/cards chứ không phải doanh số VPS/lợi nhuận. `Anti_xss`, upload theo đuôi file, helper IP header và AES-CBC legacy không phải cơ chế bảo mật hoàn chỉnh. `site_settings` dùng START TRANSACTION thô, không bật cờ transaction của wrapper DB. Các nhánh boosting/captcha cũ không được dùng làm bằng chứng nghiệp vụ CloudVPS đang hoạt động.

Metrics chỉ cho level admin, thu thập OS của host webshop, cache mới 15 giây và mẫu stale tối đa 120 giây khi collector bận; không phải telemetry từng VPS khách. Export SQL yêu cầu POST/admin/CSRF/xác nhận, có khóa đồng thời, file ngoài webroot và giới hạn tiến trình 120 giây; bảng ngoài InnoDB có thể cần khóa bảng khi dump. Có code không xác minh collector/dump binary/mode production hiện đang sẵn sàng.

Kiểm tra nhóm 5: parse **112 file PHP**, token thực thi trước/sau khớp khi bỏ comment/whitespace nhưng vẫn giữ chuỗi/SQL/inline HTML. **158 link dòng** trong bảng tra cứu trỏ đúng keyword, gồm 149 link đã cập nhật và 9 link mới cho nền tảng chung. Không require bootstrap, thực thi dump/collector/SMTP/API/model, gọi DB, chạy migration, commit hoặc deploy trong công việc chú thích. Các thay đổi có sẵn được giữ nguyên.

| File (từ source root) | Trạng thái | Trọng tâm khi rà tiếp |
| --- | --- | --- |
| [backend/bootstrap/init.php](../backend/bootstrap/init.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/controllers/admin/database_export.php](../backend/controllers/admin/database_export.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/controllers/admin/delete.php](../backend/controllers/admin/delete.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/controllers/admin/server_metrics.php](../backend/controllers/admin/server_metrics.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/controllers/admin/update.php](../backend/controllers/admin/update.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/mail/notification.php](../backend/mail/notification.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/admin_feedback.php](../backend/services/admin_feedback.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/admin_permissions.php](../backend/services/admin_permissions.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/admin_user_security.php](../backend/services/admin_user_security.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/classdb.php](../backend/services/classdb.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/database_export.php](../backend/services/database_export.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/db.php](../backend/services/db.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/functions.php](../backend/services/functions.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/legal.php](../backend/services/legal.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/search_filters.php](../backend/services/search_filters.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/server_metrics.php](../backend/services/server_metrics.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/site_settings.php](../backend/services/site_settings.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |
| [backend/services/submission_guard.php](../backend/services/submission_guard.php) | Đã rà chú thích nhóm 5 | Đầu vào/quyền, phụ thuộc, vòng đời dữ liệu, lỗi và giới hạn legacy |

## Kiểm Tra Sau Mỗi Nhóm

1. Parse các file PHP backend; so sánh token thực thi trước/sau, bỏ comment/whitespace nhưng giữ chuỗi, SQL và inline HTML. Chú ý newline trong PHP closing tag cũng ảnh hưởng token, cần giữ định dạng gốc.
2. Kiểm tra comment có đúng nhánh hay không, nhất là các điều kiện/hàm giống nhau ở nhiều vị trí; không chỉ dựa vào lint.
3. Cập nhật link số dòng trong [Tra cứu tính năng](TRA_CUU_TINH_NANG.md) và kiểm tra keyword tại từng link.
4. Giữ nguyên thay đổi có sẵn; không cài package, chạy migration, gọi model/provider, sửa database hoặc deploy trong công việc chỉ chú thích.
5. Đánh dấu từng file hoàn tất sau khi đọc và đối chiếu thực tế; không coi số mốc comment là bằng chứng đã bao phủ mọi khối.

