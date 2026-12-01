# Hỗ trợ nhanh: nhớ hội thoại theo tab — 01/12/2026

## Kết quả

Đã deploy release `chat-memory-20261201-ae9b570b` lên `vynxcloud.me` sau khi người dùng chốt chỉ xóa khi chọn kết thúc và duyệt cập nhật sau kiểm thử. Không commit/push, không migration, không restart dịch vụ, không sửa cấu hình bot hoặc thanh toán.

Repo local: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.
HEAD nền: `6f1c7fe432eb3480105cb7160616d11a4d370722`.

## Nguyên nhân cũ

Widget tạo token visit/guest mới mỗi lần tải trang và gửi action `end` bằng beacon khi `pagehide`. Backend xóa ticket cùng tin/notification đúng theo thiết kế cũ. Vì vậy chuyển trang, F5 hoặc đóng tab đều làm mất chat, dù người dùng chưa chọn kết thúc.

## Thay đổi

1. Lưu cặp token tạm trong `sessionStorage` của tab, chia theo endpoint ứng dụng và principal `guest`/user ID. Không lưu nội dung tin, bản nháp, tên/email liên hệ hoặc ticket ID vào bộ nhớ tạm này. Backend tiếp tục xác minh CSRF, session, user/guest và chủ sở hữu visit; storage không tự cấp quyền đọc.
2. Chuyển trang/F5/tải lại bỏ cache không gọi end. Khi mở lại widget, bootstrap dùng cùng visit để tải lịch sử thật từ server. Không tự bật popup khi người dùng sang trang khác. Nếu đã có hội thoại, có thể khôi phục ticket ở nền để kiểm tra tin mới mà không tự đánh dấu đã xem.
3. Chỉ nút Không gửi end với `end_reason=user`. Backend từ chối end thiếu dấu này để beacon của các tab bản cũ không tiếp tục xóa chat khi unload. Đây là phân biệt giao thức với client cũ, không phải một bí mật hoặc thay thế các kiểm tra bảo mật hiện có.
4. Tiếp tục giữ khóa visit/ticket hiện có, chỉ mở lại trạng thái closed. Nếu ticket đã open/answered thì không tạo lại hoặc hạ trạng thái answered; nếu không có ticket thì báo lỗi thay vì tạo mới. Bấm lặp không nhân bản hội thoại hay tin nhắn; visit đã ended không thể được hồi sinh.
5. Khách vãng lai quay lại có thể gửi tiếp bằng metadata liên hệ đã xác thực/lưu trong ticket. Không buộc browser phải lưu hoặc gửi lại tên/email. Nội dung footer được sửa để không còn nói tải lại trang sẽ xóa chat.

## Phạm vi và giới hạn

Bộ nhớ khôi phục ở browser là theo tab và phiên đăng nhập, không phải tính năng đồng bộ lịch sử giữa thiết bị/trình duyệt. Đổi tài khoản, đổi session, session hết hạn hoặc bị thu hồi không được phép tự nối vào hội thoại của danh tính cũ. Nếu browser chặn sessionStorage, chat vẫn hoạt động trong trang hiện tại nhưng không bảo đảm nhớ qua điều hướng.

Đóng tab có thể làm mất token trong browser nhưng không tự xóa tin server. Không bổ sung cron xóa lịch sử hoặc chính sách lưu trữ mới vì người dùng đã chọn chỉ xóa khi chủ động kết thúc. Không lưu bản nháp chưa gửi. Không khôi phục các hội thoại đã bị xóa bởi hành vi cũ trước bản sửa; tab cũ chưa từng có token trong sessionStorage cũng không có dữ liệu để client mới tự khôi phục. Chốt mới bảo vệ dữ liệu server khỏi unload của tab cũ, không đoán token bị mất.

Nếu trang quay lại từ BFCache, giữ cơ chế reload xác minh lại phiên hiện có; reload này không xóa chat nữa. Dấu đọc/nhận và thông báo tiếp tục dựa trên mốc của release trước, không tự coi bootstrap nền là đã xem.

## File runtime

- `backend/controllers/public/support_chat.php`.
- `frontend/layouts/landing/support-chat.php`.
- `frontend/public/assets/js/landing-support-chat.js`.

Các file lifecycle, helper receipts, staff ticket view/script, ca trực, provider và ví/SePay không nằm trong payload. Controller local có các thay đổi bot/telemetry ngoài task chưa deploy. Đã tạo controller release từ baseline server và áp dụng thủ công đúng ba hạng mục end-reason/continue/guest-contact; không ghi đè source local hoặc mang thay đổi bot khác lên server. Merge tự động dừng khi gặp khác biệt comment gần các hunk; chỉ giải quyết trong artifact private sau khi xem diff, không chọn một phía cho cả file.

## Kiểm thử

1. `node --test tests/support-chat-client.cjs`: **28/28 đạt**. Thêm kiểm tra sessionStorage cùng tab, tab/danh tính khác không dùng chung visit, không lưu nội dung/liên hệ, unload không gửi end, stale response, storage bị chặn; giữ các kiểm tra typing/receipt, avatar và render an toàn.
2. `tests/support-chat-http.php --memory-only --memory-browser`: **10/10 đạt**. Guest và member giữ cùng ticket qua reload, bỏ cache, landing/home/Console; reload lúc ticket closed, Tiếp tục và gửi follow-up; chỉ explicit end xóa. Backend kiểm tra beacon legacy bị từ chối, continue lặp không tạo bản sao, answered không bị downgrade và guest gửi lại không cần liên hệ trong browser.
3. `tests/support-chat-http.php --browser`: **66/66 đạt** ở lượt cuối. Phân quyền/session/CSRF/origin, guest/account isolation, reply/end race, khóa transaction, notifications, desktop/tablet/mobile và quy trình No/Continue. Các assertion cũ mong unload xóa chat đã được đổi theo yêu cầu mới; các request thử explicit end có thêm end_reason.
4. `tests/support-chat-http.php --ai-only`: **49/49 đạt**. Check-in/out, job pending/done, hủy khi nhân viên nhận ca hoặc khách chọn kết thúc, không tạo trùng câu bot, mốc nhận/xem, bot không sẵn sàng và không sửa số dư/quyền.
5. PHP lint hai file PHP runtime và `git diff --check` đạt. Các nhóm HTTP/browser 10/66/49 chạy lại với đúng 3 file payload sẽ deploy và service bot đọc từ server, qua verification-overlay. Test dùng DB/temp server riêng và provider local giả lập; tự dọn. Không tạo chat thử bằng tài khoản production.

Test/artifact mới: `tests/support-chat-memory-browser.cjs`, `tests/fixtures/support-chat/memory-checks.php`. Runner `tests/support-chat-http.php` bổ sung memory-only/memory-browser và overlay root có allowlist; cập nhật test client/browser cũ để phản ánh chính sách unload mới.

## Triển khai và rollback

Đã xác minh baseline server khớp payload của `chat-status-20261201-e75e1577`, đóng gói allowlist 3 file, dry-run trước apply. Có backup từng file, đối chiếu SHA-256 trước và sau thay thế. Không sửa database trong script triển khai.

Sau deploy: hash khớp manifest; kiểm tra nối sessionStorage/end-reason trong source production đạt; `/`, `/login`, `/home` và asset JS trả HTTP 200; API finance vẫn từ chối guest bằng 401. Các file bảo vệ gồm config, bot/ca trực, lifecycle, receipts, admin ticket, đăng nhập, Commerce, SePay/bank cron và dashboard giữ nguyên. Stock/theme giữ nguyên.

Backup server: `C:/Sites/VynxCloud-secrets/releases/chat-memory-20261201-ae9b570b/backup`.
Gói local: `C:/Users/Meow/.codex/private/vynx-chat-memory-20261201/chat-memory-20261201-ae9b570b/`.

Rollback chỉ sau khi so hash hiện tại với manifest để tránh ghi đè release khác. Khôi phục ba file backup, không rollback database. Lưu ý bản cũ có hành vi end khi unload: rollback đồng nghĩa khôi phục chính sách xóa cũ ở client tải lại bản cũ; không tự rollback chỉ để xử lý một vấn đề giao diện không liên quan.
