# Hỗ trợ nhanh: đang soạn tin và trạng thái tin nhắn — 01/12/2026

## Đã triển khai

Release `chat-status-20261201-e75e1577` đã cập nhật lên `vynxcloud.me` sau khi người dùng duyệt thêm một bảng phụ và deploy sau kiểm thử. Không commit/push, không restart dịch vụ.

Source local: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.
HEAD nền: `6f1c7fe432eb3480105cb7160616d11a4d370722`.

Phạm vi là widget Hỗ trợ nhanh trên landing/Console và trang nhân viên xem cuộc chat `landing_chat`. Không đổi quy trình gửi ticket thông thường, ca trực, cấu hình provider hoặc thanh toán.

## Cách hoạt động

- Bỏ dòng thông báo bot đang trả lời ở đầu khung. Dùng “Đang soạn tin…” nhỏ, sát phía trên ô nhập. Hàng trạng thái giữ chiều cao để không giật bố cục. Nhân viên phải thực sự nhập; trạng thái tự hết sau 8 giây không cập nhật. Bot dùng request/job đang xử lý; chuyển sang ca người không giữ trạng thái bot cũ.
- “Đã gửi”: server đã lưu tin và xác nhận thành công. Không tự coi như bên kia đã mở chat.
- “Đã nhận”: phía nhận đã báo mốc tin nhận vào trình duyệt; đối với bot, job đã được tiếp nhận. “Đã xem”: trình duyệt phía nhận báo tin đã nằm trong vùng nhìn thấy khi cửa sổ có focus, không bị ẩn. Bot chỉ cung cấp mốc xem khi job hoàn thành câu trả lời. Đây là bằng chứng UI/xử lý, không phải khẳng định một người đã đọc hiểu nội dung.
- Nhãn nhỏ dưới từng tin gửi đi, áp dụng cả phía khách và nhân viên của Hỗ trợ nhanh. Mốc chỉ tăng, không lùi khi phản hồi cũ hoặc tab cũ đến muộn. Mỗi mốc được giới hạn về tin của phía đối diện trong đúng hội thoại.
- Giữ polling tin nhắn widget hiện có 5 giây; phía nhân viên có heartbeat trạng thái 3 giây và gửi sự kiện nhập được giới hạn tần suất. Trạng thái không phải push realtime tức thời, có thể cập nhật sau một chu kỳ polling. Không tạo hiệu ứng giả để bắt mọi tin lần lượt phải dừng ở cả ba nhãn.

## Database và bảo vệ dữ liệu

Migration: `backend/migrations/20261201_support_chat_receipts.sql`.

Bảng mới `vynx_support_chat_receipts`: khóa `(ticket_id, actor_key)`, phía tham gia, hai mốc delivered/seen, thời hạn typing và thời gian cập nhật. Không lưu nội dung tin, tên/email hay credential. FK tới `tbl_tickets.id` với `ON DELETE CASCADE`, nên kết thúc/xóa cuộc chat vẫn dọn dữ liệu phụ.

Không backfill hoặc sửa tin nhắn cũ. Không đồng nhất trạng thái đọc notification với đọc tin chat. Endpoint presence của khách tiếp tục kiểm CSRF, origin, session, chủ sở hữu visit và khóa ticket; nhân viên cần quyền `ticket.write`. Không có quyền mới chỉ nhờ biết ticket ID.

Thiếu bảng phụ thì không bịa dữ liệu nhận/xem. Một lỗi khi đọc trạng thái sau khi đã lưu tin không được biến phản hồi gửi thành thất bại. Khi timeout/lỗi trạng thái, việc gửi tin vẫn dùng cơ chế xác nhận hiện có.

## Runtime thay đổi

File mới: `backend/services/support_chat_receipts.php`, `frontend/public/assets/js/ticket-chat-presence.js`.

File sửa: `backend/controllers/public/support_chat.php`, `backend/controllers/admin/ticket.php`, `frontend/layouts/landing/support-chat.php`, `frontend/public/assets/js/landing-support-chat.js`, `frontend/public/assets/css/landing-support-chat.css`, `frontend/pages/admin/ticket/view.php`, `frontend/public/assets/css/ticket-chat.css`.

Không sửa/deploy `backend/services/support_ai.php`, lifecycle, helper gửi ticket, ca trực hoặc các file tài chính. Local có thay đổi controller public ở task bot khác; gói release dùng merge ba chiều giữa source trước task, source sau task và bản server, chỉ lấy delta của task này. Phần bot chưa deploy được giữ nguyên tại local và không bị mang lên server.

## Kiểm thử

1. `node --test tests/support-chat-client.cjs`: **26/26 đạt**; gồm ba nhãn không lùi, typing nhân viên hết hạn, typing bot và chuyển sang ca người, mất mạng, phiên cũ/response cũ, markdown an toàn và không lẫn danh tính.
2. `tests/support-chat-http.php --receipts-only --receipts-browser`: **19/19 đạt**; dùng hai browser context khách/nhân viên, phân biệt nhận khi chưa focus với xem khi focus, typing ở đúng vị trí, hồi đáp hai chiều, CSRF/IDOR, cursor khác ticket, rollback, cascade cleanup, thiếu schema vẫn gửi được, migration chạy hai lần.
3. `tests/support-chat-http.php --ai-only`: **49/49 đạt**; bot pending nhận nhưng chưa xem, done có mốc xem, check-in/check-out, hủy kết quả bot khi nhân viên nhận ca hoặc khách kết thúc, bot lỗi/khóa không mất tin.
4. `tests/support-chat-http.php --console-browser`: **66/66 đạt**; hồi quy chủ sở hữu, guest/session, CSRF/origin, send/end race, khóa transaction, notification, widget Console cho khách/thành viên và bố cục 320–1440px light/dark.
5. PHP lint 5 file PHP runtime và Node syntax check hai script đạt; `git diff --check` đạt. Đã xem ảnh thật dark desktop và light mobile: typing sát ô nhập và nhãn “Đã xem” dưới tin gửi.

Các nhóm HTTP/browser 19/49/66 đều đã chạy lại với đúng payload merge sẽ deploy, kèm bản service bot thực tế đọc từ server trong `verification-overlay`. Fixture dùng DB tạm, server loopback, tài khoản hư cấu và bot giả lập local; tự dọn khi kết thúc. Không gửi tin thử, tạo ticket thử hoặc gọi provider thật trên production.

Test/artifact mới: `tests/support-chat-receipts-browser.cjs`, `tests/fixtures/support-chat/receipt-checks.php`. Bổ sung fixture/router, test client, AI assertions và tùy chọn overlay vào các runner hiện có; bảo toàn thay đổi của task khác.

Ảnh QA: `C:/Users/Meow/AppData/Local/Temp/vynx-support-receipts-20261201/`.

## Kiểm tra triển khai

Dry-run trên production đạt, xác minh bảng ticket/reply InnoDB và kiểu ID tương thích FK; chưa có bảng receipts trước migration. Đối chiếu SHA-256 các file cũ trước ghi, backup đầy đủ, tạo đúng một bảng rồi thay 9 runtime file atomically theo từng file.

Sau deploy: schema/columns/FK đúng; runtime hash khớp manifest; route `/`, `/login`, `/home`, hai asset JS và hai asset CSS trả 200. Request presence với CSRF giả bị từ chối. Không thử gửi chat có xác thực trên tài khoản production để tránh tạo dữ liệu thật chỉ cho QA.

Hash config, bot/ca trực, đăng nhập, lifecycle/ticket helper, các luồng Commerce/SePay/bank cron và dashboard giữ nguyên. Catalog stock/theme giữ nguyên. Asset được version theo filemtime để tải phiên bản mới.

## Khôi phục

Release và backup server: `C:/Sites/VynxCloud-secrets/releases/chat-status-20261201-e75e1577/`.
Gói local: `C:/Users/Meow/.codex/private/vynx-chat-status-20261201/chat-status-20261201-e75e1577/`.

Đối chiếu hash với manifest trước khi khôi phục 7 file cũ từ `backup`; không ghi đè nếu đã có release khác. Hai file runtime mới có thể giữ lại vì code cũ không gọi. Giữ bảng additive khi rollback để tránh mất trạng thái đã phát sinh; không tự DROP bảng. FK vẫn dọn dữ liệu phụ khi ticket bị xóa theo vòng đời cũ. Script deploy tự khôi phục runtime nếu bước apply/verify lỗi và không xóa bảng mới để che lỗi.
