# Chat hỗ trợ: kết thúc và xóa lịch sử

## Hành vi đã chốt

1. Khi khách bấm đóng khung chat, hoặc admin bấm **Kết thúc hỗ trợ**, hiện câu hỏi: **Anh/chị cần hỗ trợ gì thêm không ạ?**
2. **Tiếp tục** giữ nguyên tin nhắn và mở lại hội thoại nếu admin đã đóng.
3. **Không** xóa ticket chat nổi, toàn bộ tin nhắn và các thông báo chứa trích đoạn của đúng hội thoại đó trong một transaction. Giao diện khách được làm sạch; tab admin đang mở nhận trạng thái đã xóa ở lần kiểm tra tiếp theo, tối đa khoảng 5 giây khi tab đang hiển thị và mạng bình thường.
4. F5, chuyển URL, đóng tab hoặc rời trang gửi lệnh xóa ngay bằng `pagehide` và `sendBeacon`, có dự phòng `fetch` với `keepalive`. Chuyển qua tab khác không xóa. Trình duyệt tắt cưỡng bức, mất mạng hoặc server không kết nối được thì không bảo đảm lệnh đến nơi. Không có hẹn giờ xóa 24 giờ.
5. Mỗi lượt mở chat trên trang có mã riêng. Khách chuyển sang đăng ký/đăng nhập sẽ kết thúc chat cũ theo quy tắc rời trang; chat sau đăng nhập là hội thoại mới, không gộp theo email tự nhập, không sao chép tin nhắn.

## Phạm vi và bảo vệ dữ liệu

- Chỉ xóa `tbl_tickets.channel = 'landing_chat'`. Không xóa ticket Console thông thường, bài viết, bình luận hay hội thoại diễn đàn.
- `forum_notifications` là bảng thông báo dùng chung có sẵn. Chỉ xóa các dòng `related_type = 'ticket'`, đúng ID hội thoại và loại `ticket_message` hoặc `ticket_reply`. Không xóa thông báo diễn đàn.
- Mã khách và mã trang được tạo bằng bộ sinh số ngẫu nhiên mật mã; database chỉ lưu bản băm. Mỗi mã trang gắn với phiên đăng nhập và chủ hội thoại. Không lấy lại chat gần nhất theo tài khoản hoặc mã khách dùng chung.
- Các API đọc/gửi/tiếp tục vẫn kiểm tra CSRF, phiên và chủ sở hữu. Mã trang 256 bit chỉ cho phép xóa đúng hội thoại đã gắn với nó sau khi đăng xuất; không cho đọc hoặc gửi. Không lấy ID do trình duyệt đưa lên làm mục tiêu xóa.
- Khóa dòng trong transaction để lệnh gửi chậm hoặc admin trả lời đồng thời không tạo tin nhắn mồ côi sau khi xóa. Dấu kết thúc không chứa tên, email hay nội dung giúp từ chối gửi lại bằng mã trang cũ.
- Không lưu tên/email khách vào localStorage. Tin nhắn tải chậm của chat cũ không được dựng lại trên giao diện sau khi kết thúc.
- Xóa nội dung đang dùng không đồng nghĩa xóa bản backup cũ hay ảnh chụp đã được người khác giữ. Không có khôi phục từ giao diện.
- Không xóa hàng loạt những hội thoại lịch sử đang tồn tại khi triển khai.

## Triển khai

1. Sao lưu source và database hiện tại ngoài webroot; xác nhận đúng database của Vynx.
2. Chạy **duy nhất migration bổ sung** `backend/migrations/20261010_support_chat_visits.sql` trên database hiện có. Migration tạo bảng mới bằng `CREATE TABLE IF NOT EXISTS`, không xóa/nhập lại schema và không chỉnh dữ liệu tài khoản, ví, hóa đơn hoặc forum. Migration landing chat cũ phải đã có.
3. Cài service `backend/services/support_chat_lifecycle.php` trước ba controller public/admin/client ticket; đồng bộ widget PHP, JavaScript, CSS và hai trang xem ticket. Không thay `config.php`, không copy secret, không nhập `database/schema.sql` vào database đang hoạt động.
4. Kiểm tra bằng tài khoản/chat thử riêng: đóng khung → Tiếp tục giữ nội dung; đóng lại → Không xóa; mở chat mới → F5 xóa. Kiểm tra một ticket Console và bài forum cũ vẫn nguyên vẹn.

Có thể dùng `php scripts/support-chat-migrate.php --database=TEN_DATABASE` để kiểm tra trước, rồi thêm `--apply` để tạo bảng. Helper chỉ chạy CLI, đòi tên database khớp config và các bảng chat/thông báo dùng InnoDB. Không nhập mật khẩu vào câu lệnh hoặc gửi qua chat.

## Kiểm thử tự động

- `C:/xampp/php/php.exe tests/support-chat-http.php`: HTTP thật, database và PHP server riêng, dữ liệu giả, kiểm tra quyền truy cập, kết thúc, tiếp tục, thông báo, dữ liệu forum/Console và gửi/xóa đồng thời. Tự dọn database/server thử.
- `node --test tests/support-chat-client.cjs`: tương tác widget, tin nhắn tải chậm, xóa, beacon và dự phòng khi beacon không gửi được.
- `C:/xampp/php/php.exe tests/support-chat-http.php --browser-only --browser`: kiểm tra trình duyệt và ảnh desktop/mobile trên fixture riêng, không tạo tài khoản hay tin nhắn thử trên production. Có thể truyền `--module=DUONG_DAN_PLAYWRIGHT`, `--channel=msedge` và `--out=THU_MUC_ANH` khi dùng runtime riêng.

## Tình trạng ngày 2026-10-10

- Đã sửa source local; HTTP 65/65 và tương tác widget 19/19 đạt. Playwright Edge xác nhận desktop/tablet/mobile không tràn/chồng chữ, chọn Tiếp tục/Không hoạt động, không lỗi JavaScript. F5, chuyển trang và đóng tab thật đều xóa đúng ticket/tin nhắn/thông báo trong database thử. Môi trường thử đã dừng và dọn.
- Local đã chạy migration tạo bảng phiên chat và kiểm tra chạy lại an toàn, từ chối database không khớp config. Không nhập/xóa dữ liệu. XAMPP đang chạy, URL thử: `http://localhost/vynx_v1.1.0/`.
- Đã triển khai VPS lúc 20:41 (Asia/Saigon). Backup source và database hiện tại ngoài webroot tại `C:/Sites/VynxCloud-secrets/support-chat-20261010/`, có guard SHA-256 trước/sau. Không đổi config.php hoặc secret, không dừng website.
- Production chỉ thêm bảng `support_chat_visits` vào database `tvpslitecom_123`. Đối chiếu ngay sau migration: 37 bảng cũ giữ nguyên cột/index/engine và số dòng. Không nhập schema mẫu, không đổi dữ liệu tài khoản/ví/hóa đơn/forum hoặc xóa hội thoại cũ hàng loạt.
- Kiểm tra trên web thật: trang chủ và JS/CSS tải đúng bản; API mở/tiếp tục/kết thúc/từ chối mở lại phiên đã kết thúc hoạt động. Playwright Edge ở 1440px/390px mở được form chat khách, icon hiển thị, không tràn ngang hoặc lỗi JavaScript. Không gửi tin nhắn, không tạo ticket/thông báo hoặc giao dịch thử trên production. Kiểm thử có nội dung và xóa khi rời trang được thực hiện ở fixture riêng; chạy lại HTTP 65/65 và widget 19/19 đạt, môi trường thử đã dọn.
- SSH đã vào được để triển khai, nhưng vẫn có lúc ngắt ở bước tạo token Windows; chưa xác định nguyên nhân hoặc kết luận đã ổn định. Không đổi key/mật khẩu hay restart VPS để xử lý việc này. Không commit/push.
