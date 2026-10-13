# Hội thoại riêng với Meow-AI

## Phân công ngày 14/10/2026

| Session | Phạm vi |
| --- | --- |
| Main-Em Mây | Hội thoại Vynx, giao diện danh tính, hàng đợi đồng bộ, kiểm thử tích hợp |
| Em Mây-SP | Phân quyền admin/SP-Admin/Staff/Bot, backend guards, quản lý tài khoản |
| Main-Chat-BotZalo | Kho bộ nhớ riêng và API Meow-AI; không sửa ZALO/persona |

## Cơ chế

- Mỗi hội thoại có một chủ phòng lấy từ phiên đăng nhập. Không nhận `owner_id` do browser gửi. Kể cả admin tối cao cũng không đọc/sửa/xóa phòng người khác qua API này.
- Thêm hội thoại, đổi tên, lưu trữ, khôi phục và xóa vĩnh viễn. Không sửa lại nội dung tin nhắn đã gửi. Phòng lưu trữ chỉ đọc; khôi phục trước khi gửi tiếp.
- Tên/avatar/khung và đường dẫn hồ sơ lấy từ tài khoản người đăng nhập và tài khoản bot đã được liên kết. Chỉ trả trường hiển thị; không trả email, CCCD, token hay số dư.
- Chỉ hội thoại lưu trữ được gửi thành snapshot bộ nhớ. Vynx gửi danh sách ID + revision được phép đọc ở mỗi lượt chat; Meow không tự tìm phòng của admin khác.
- Khôi phục thu hồi snapshot. Xóa xóa tin local và tạo job thu hồi vĩnh viễn; danh sách được phép đọc loại bỏ phòng đó ngay. Tombstone remote chống đồng bộ cũ hồi sinh nội dung.

## Đồng bộ và giới hạn

Hàng đợi `vynx_ai_memory_jobs` chỉ giữ ID chủ/phòng, loại thao tác, revision và trạng thái; không giữ nội dung đã xóa. Khi Meow offline, UI nói rõ đang chờ đồng bộ, không báo thành công giả. Trang mở thử lại mỗi 60 giây và lúc quay lại tab, một job của chính người đang đăng nhập mỗi lần. Worker CLI `scripts/process-meow-memory.php` xử lý tối đa 10 job mỗi lượt để scheduler vận hành cả khi không ai mở trang.

Snapshot: tối đa 100 tin hoàn tất, 4.000 ký tự mỗi tin, dưới 500.000 byte JSON; giữ tin mới nhất. Lịch sử active chat: tối đa 24 tin đã hoàn tất đúng phòng, không tự ghi vào memory. Đây là nhớ bằng context/file, không huấn luyện lại mô hình. Persona hiện có không thay đổi.

Job thu hồi thất bại vẫn tồn tại để thử lại. Nếu server/worker ngừng hoàn toàn, dữ liệu remote chưa bị xóa vật lý; không được tuyên bố đã purge. Dữ liệu đã gửi nhà cung cấp AI không thể thu hồi bằng endpoint nội bộ. Cần bảo vệ backup/ACL kho riêng theo tài liệu Meow.

## Migration và triển khai

Migration `backend/migrations/20261014_ai_private_memory_jobs.sql` chỉ tạo bảng mới, chạy lặp được. Không import schema/reset database.

```powershell
php scripts/meow-memory-migrate.php --database=TEN_DATABASE
php scripts/meow-memory-migrate.php --database=TEN_DATABASE --apply
php scripts/process-meow-memory.php
```

Đã áp dụng bảng mới trên local và production `tvpslitecom_123` ngày 14/10/2026. Vynx `a6db8b9b` + Meow `f7dfc954` cùng contract `vynxPrivateMemory`; chỉ thêm bảng hàng đợi, mọi row/hash 51 bảng cũ giữ nguyên tại bước đối chiếu trước mở web. API key chỉ ở backend.

Reverse proxy production đã cho phép đúng `POST`/`DELETE /api/vynx-memory` giữa hai backend với API key và IP allowlist hiện có; không mở toàn bộ API Meow hoặc cho cookie dashboard thay API key. Scheduled task `VynxMeowMemoryWorker` chạy mỗi phút, tối đa 10 job/lượt, không chạy chồng. Bridge từ Azure đã sync/xóa snapshot giả thành công.

Kho riêng Meow là SQLite ở `<home tài khoản chạy service>/.meow-ai/vynx-private-memory/vynx-private-memory.sqlite`, không nằm trong source/webroot. Production: `/var/lib/meow-ai/.meow-ai/vynx-private-memory/vynx-private-memory.sqlite`, thư mục 0700/file 0600, owner `meow-ai`. File không được mã hóa toàn bộ; backup riêng root 0700. Đã test đồng bộ trên production bằng snapshot giả, chưa xác minh phản hồi bằng mô hình thật trong lượt này. Xem [release và kiểm chứng](MEOW_RELEASE_20261014.md).

Quyền đã chốt: Admin tối cao toàn quyền; SP-Admin quản trị nghiệp vụ nhưng Giao diện/Cài đặt chỉ đọc, không sửa admin tối cao/bot; Staff nghiệp vụ được cấp nhưng tiền chỉ đề nghị duyệt. Không tự đổi role tài khoản hiện có. Chỉ bot account trả lời phía assistant, không tạo màn hình bot tự nói với bot.

Ca trực hỗ trợ tính cả Admin tối cao, SP-Admin và Staff còn quyền, chưa bị khóa. Khi có người trực, chat hỗ trợ chuyển sang người và worker tài chính AI ngoài ca không thực thi. Chính sách tài chính bot cũ vẫn giữ nguyên, không tự bật automation hay tăng hạn mức trong đợt sửa này.

Không áp dụng cơ chế này cho forum hoặc chat hỗ trợ khách; chính sách xóa chat khách trước đây giữ nguyên.

## Tùy chỉnh giao diện chat, đã deploy ngày 14/10

Nút bảng màu mở dialog riêng cho mọi tài khoản có quyền chat, không yêu cầu quyền sửa hệ thống. Có preset Theo hệ thống/Sáng/Tối/Linear/Tùy chỉnh; swatch và mã hex cho màu nhấn/nền/chữ; slider lề 8–120 px, chữ 12–22 px, avatar 24–64 px, tên 11–20 px và khoảng cách tin 12–48 px. Mobile giới hạn lề tối đa 24 px để giữ vùng đọc. Không thay đổi header/sidebar hoặc persona Meow.

Thiết lập lưu riêng từng ID tài khoản tại `vynx:meow-appearance:v1:<id>` trong localStorage của origin hiện tại. Chỉ có dữ liệu giao diện, không có chat/token/key; reload và tab cùng origin giữ thiết lập, thiết bị khác không tự đồng bộ. Giá trị đọc vào được kiểm tra hex và giới hạn số; storage hỏng bị bỏ qua, storage bị chặn vẫn áp dụng trong phiên. Nút reset trở về mặc định/theo theme cpanel.

Khi Enter hoặc bấm gửi: xóa ô nhập ngay, đưa bubble tạm với nhãn đang gửi, khóa gửi trùng và hiển thị chờ Meow. Sau phản hồi tải lại lịch sử từ backend, không giữ tin giả. Lỗi trả lại bản nháp; nếu lịch sử cũng không tải được, tin tạm ghi chưa xác nhận và yêu cầu kiểm tra trước khi gửi lại. Không tự retry lệnh gửi hoặc tuyên bố bot đã nhận khi chưa xác nhận. Phần bổ sung đã commit/push `a13aa01b` và deploy 4 file runtime Vynx; không migration hoặc thay service/persona Meow. Kiểm tra CSS/JS public 3/3 khớp source và guest API 2/2 trả 401.
