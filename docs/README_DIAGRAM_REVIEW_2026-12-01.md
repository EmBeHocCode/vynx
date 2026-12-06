# Rà Sơ Đồ Và Nội Dung Lỗi Thời Trong README

Ngày rà: 01/12/2026. Baseline code: `5d1f9cd95339213215cf21358da20859f0f2f558`. Phạm vi là source đã phát hành và các chỉnh sửa tài liệu local; không đọc lại DB/server, không gọi Google/SePay/provider/model hoặc thay ứng dụng.

## 1. Kết Luận

README trước lượt này có **11 sơ đồ Mermaid**. Đã sửa **9 sơ đồ**, chuyển **2 sơ đồ checkout legacy** sang tài liệu riêng, thêm **1 sơ đồ vòng đời chat nhanh**. README chính còn 10 sơ đồ mô tả luồng hiện hành; phụ lục có 2 sơ đồ tương thích, không phải hai lựa chọn mua đang dùng.

Điểm cần sửa lớn nhất không phải thiếu hình mà là lẫn ba lớp: hành trình người dùng hiện tại, cấu trúc backend còn giữ, và workflow lịch sử. Còn file/bảng/API không chứng minh tính năng đó vẫn có trên giao diện hoặc đã được bật trong môi trường thật.

## 2. Đối Chiếu Từng Sơ Đồ

| ID / sơ đồ cũ | Vấn đề | Điều chỉnh | Nguồn kiểm tra |
| --- | --- | --- | --- |
| D01 — Kiến trúc tổng thể | Gộp VPS/WHM/Agency thành một nguồn cấp và vẽ ngân hàng như tích hợp ngoài chung, thiếu inbox/worker | Tập trung VPS/Hosting, tách demo/NCC, webhook SePay vào inbox, worker chỉ cấp sau trả đủ | [bootstrap](../backend/bootstrap/init.php), [worker](../scripts/process-commerce.php), [provider](../backend/services/commerce_provider.php), [webhook](../backend/controllers/callbacks/sepay.php) |
| D02 — Đăng nhập | Bản rút gọn dễ hiểu là đúng mật khẩu đã có phiên hoặc khách xem catalog cũng phải đăng nhập; trộn 2FA với lỗi chung | Ghi rõ nhánh mật khẩu/Authenticator, pending chưa xác thực, OTP thành công mới tạo phiên, catalog public | [login](../backend/controllers/client/login.php), [Authenticator](../backend/controllers/client/authenticator.php), [profile](../backend/services/profile.php), [auth return](../backend/services/auth_navigation.php) |
| D03 — Nạp ví/callback | Callback trực tiếp cập nhật tiền, không thể hiện SePay và giai đoạn ACK/inbox/settlement | Webhook chung xác thực và lưu inbox, worker phân TOPUP/ORDER, QR Order không cộng ví; lỗi/Review không đi thành công | [callback](../backend/controllers/callbacks/sepay.php), [`ingest`/`process`/`tick`](../backend/services/commerce_payment.php), [settlement](../backend/services/sepay_payment.php) |
| D04 — Mua/Order/Payment/Fulfillment | Thiếu catalog public và gate hồ sơ, phương thức nằm sau Order dù khách chọn ở popup, bắt NCC cả demo; thiếu pending trước QR | Vẽ popup chọn Ví/QR trước xác nhận, tạo Order trước thu, availability theo mode, chỉ Paid hợp lệ mới đến Fulfillment; không có giỏ công khai | [popup](../frontend/components/commerce-product.php), [JS mua](../frontend/public/assets/js/commerce-product.js), [Order](../backend/services/commerce.php), [stock](../backend/services/commerce_stock.php), [Payment](../backend/services/commerce_payment.php), [Fulfillment](../backend/services/commerce_fulfillment.php) |
| D05 — Đặt trước | Bước khởi đầu chưa yêu cầu hết hàng; vẽ fulfillment như trạng thái preorder, thiếu nhánh hoàn khi đã trả đủ | Dùng đúng trạng thái preorder, gate stock/offer/ETA, partial khi cọc, paid khi đủ; cấp dịch vụ tách riêng, hoàn theo khoản gốc | [`quote`/`create`/`available`/`cancel`/`refund`](../backend/services/commerce_preorder.php), [`payment`/`manage`](../backend/services/commerce_fulfillment.php), [schema](../backend/migrations/20261122_commerce_preorders.sql) |
| D06 — State checkout legacy | Sơ đồ reserve ví đứng trong luồng mua chính dễ bị dùng cho Order mới | Chuyển sang [phụ lục](LEGACY_CHECKOUT_REFERENCE.md), giữ nhãn legacy và không đổi code/dữ liệu | [checkout cũ](../backend/services/vps_checkout.php), [workflow cũ](../backend/services/vps_order_workflow.php) |
| D07 — Sequence queue/direct legacy | Dễ hiểu còn hai cách mua chính “giữ ví rồi gọi provider” và “chờ duyệt” | Chuyển sang phụ lục; README chỉ giữ bảng tương thích và liên kết, không gọi handler trừ ví cũ từ Fulfillment | [queue](../backend/services/vps_order_workflow.php), [worker cũ](../backend/jobs/cron/vps/orders.php), [mail cũ](../backend/services/vps_order_mail.php) |
| D08 — AI | Gộp chat khách/phòng admin và vẽ tầng model/grounding của repo khác như nội bộ đã xác minh | Tách hai scope/owner, có ca người, reserve/commit, adapter hỗ trợ riêng và bridge có capabilities; không có cạnh khách → quyền admin | [support AI theo commit phát hành](../backend/services/support_ai.php), [transport](../backend/services/basjoo_trial.php), [Meow service](../backend/services/meow_ai.php), [controller admin](../backend/controllers/admin/meow_ai.php) |
| D09 — ERD Commerce | Cart như trung tâm UI, mọi event bắt buộc gắn Payment, nhiều yêu cầu hoàn trên một unit | Bỏ Cart khỏi hình đọc nhanh nhưng ghi rõ dependency còn giữ; event–Payment tùy chọn; hoàn unit tối đa một dòng, hoàn preorder gắn Payment gốc | [Phase 1](../backend/migrations/20261121_commerce_phase1.sql), [Payment](../backend/migrations/20261122_commerce_phase2.sql), [Fulfillment](../backend/migrations/20261122_commerce_golive.sql), [Preorder](../backend/migrations/20261122_commerce_preorders.sql) |
| D10 — ERD tài chính | Tập trung `vps_checkout`/queue/bot account, không giải thích Order/Payment/ledger/invoice mới; dễ suy mọi Order đã có invoice | Thay bằng liên kết ví–nạp–Order–Payment–Fulfillment–invoice; invoice link tùy chọn hai phía, không ghi FK giả cho mọi cạnh | [settlement](../backend/services/commerce_payment.php), [invoice/persist](../backend/services/commerce_fulfillment.php), [filter invoice](../frontend/pages/account/invoice.php), [report](../backend/services/finance_dashboard.php) |
| D11 — Triển khai/vận hành | Vẽ thêm Meow API loopback, Next.js Dashboard và provider model ngoài source Vynx; gom mọi CLI thành một worker | Dừng ở adapter/bridge được cấu hình, tách Commerce/mail/memory có điều kiện; không khẳng định mọi task hoặc host ngoài đang hoạt động | [router](../scripts/windows-php-router.php), [Commerce CLI](../scripts/process-commerce.php), [mail CLI](../scripts/process-customer-mail.php), [security CLI](../scripts/process-security-alerts.php), [memory CLI](../scripts/process-meow-memory.php) |
| D12 — Vòng đời chat, bổ sung | Nội dung mới chưa có hình nên dễ dùng lại chính sách unload xóa chat | Thêm reload không end, Tiếp tục cùng ticket, chỉ explicit end dọn chat; phân biệt mất token/phiên với xóa server | [widget](../frontend/public/assets/js/landing-support-chat.js), [lifecycle](../backend/services/support_chat_lifecycle.php), [bàn giao](../notes/QUICK_SUPPORT_TEMPORARY_MEMORY_2026-12-01.md) |

`support_ai.php`, controller public chat và router local đang có sửa nháp ngoài release. Khi kiểm nhánh phát hành dùng `git show 5d1f9cd9:<path>`, không lấy các hunk staging/telemetry chưa phát hành làm cơ chế production. Link file trong bảng là điểm tra cứu, cần ghim commit khi source thay đổi tiếp.

## 3. Nội Dung Ngoài Sơ Đồ Đã Điều Chỉnh

| Nội dung | Cách mô tả hiện tại |
| --- | --- |
| Giỏ hàng / Add to Cart / chọn nhiều món | Không đưa vào hành trình mua hiện hành; API/schema nháp và selection còn để tương thích, không nói đã xóa chúng |
| Coupon trong mua mới | JS mua trực tiếp từ chối coupon; chỉ mô tả coupon VPS legacy, không quảng bá hỗ trợ chung mọi Order |
| Domain | Khách nhập domain đã có cho Hosting; không có nghiệp vụ bán/đăng ký Domain riêng |
| Cronjob/Agency | Còn module cũ trong source, ngoài Commerce VPS/Hosting; không gộp vào adapter mua mới |
| Đặt trước | Không dành cho gói còn hàng; chỉ hết hàng có offer/ETA, không thu cọc khi chỉ đăng ký Waitlist |
| Hóa đơn riêng trên sidebar | Lối vào nằm trong Thanh toán, giữ `/customer/invoice` và bản ghi cũ; không tạo menu trùng |
| Popup đọc chính sách Console | Đã bỏ popup bắt đọc khi vào Console; điều khoản xác nhận mua/đặt trước vẫn có |
| CAPTCHA local | Không có loader file local-only trong baseline; dùng fixture hoặc cấu hình thử riêng, không hướng dẫn tạo file vô hiệu không có tác dụng |
| Đồng bộ/nhớ chat | Theo tab/phiên, không tự xóa do F5; không mô tả đa thiết bị hoặc restore chat đã bị xóa |
| Mốc OFF/chưa migration 22/11 | Chỉ là lịch sử, không ghi đè các release mở thanh toán/preorder 24/11 và hồ sơ/chat 01/12 |

Đồng thời sửa thứ tự đề mục 8.1 → 8.2 → 8.3 → 8.4; phân biệt trạng thái Order, Payment, Preorder và Fulfillment thay vì dùng một trạng thái chung tên “đơn thành công”.

## 4. Kiểm Chứng Và Giới Hạn

Đã parse và render **12/12 sơ đồ** bằng Mermaid **11.17.2** trong Edge headless trên server loopback tạm do bộ kiểm tra tạo; cả 10 sơ đồ README và 2 sơ đồ phụ lục đều có SVG/hình học không rỗng. Đã xem ảnh thực tế của luồng mua, webhook, đặt trước, AI và ERD; chỉnh hướng layout AI để không bị kéo thành dải ngang quá nhỏ và rút ngắn nhãn quan hệ bị chồng.

Kiểm tra năm file Markdown liên quan: liên kết nội bộ/anchor, số cột bảng, fence, tham chiếu file, baseline commit và tổng 22 bảng Commerce trong nhóm migration đều đạt. Không xác minh tình trạng HTTP của mọi link ngoài; chưa xem bản render thật trên GitHub vì tài liệu mới chưa push. Không dùng việc sửa sơ đồ để tuyên bố đã test lại thanh toán/cấp phát/live model.

Bộ kiểm tra chỉ cài Mermaid trong thư mục kiểm chứng riêng ngoài repo, không thêm dependency hoặc thay Composer/package của web. Preview loopback và browser kiểm chứng được đóng sau khi hoàn tất.

Không sửa source ứng dụng, schema, tài khoản, ví, Order, provider, bot, feature flag hoặc dịch vụ production. Không tự commit/push/deploy trong phạm vi rà sơ đồ. Các biên bản phát hành cũ được giữ nguyên theo ngày, không sửa lịch sử để trông như đã nghiệm thu mới.
