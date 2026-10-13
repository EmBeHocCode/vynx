# Đồng bộ Hồ sơ Meow-AI trong chat hỗ trợ Vynx

## 13/10/2026, 22:59 (UTC+07:00) - Triển khai local

Yêu cầu: dùng tài khoản bot đã có để hiển thị tên, avatar và khung avatar trong chat hỗ trợ như Hồ sơ cá nhân của admin, không tạo danh tính bot thứ hai.

Đã nối public profile với mapping `vynx_ai_bot_accounts` và các helper kiểm tra avatar/khung hiện có. Landing chat hiển thị Hồ sơ bot ở đầu khung ngoài ca, trên tin nhắn bot và trong trạng thái đang trả lời. Ticket khách/admin giữ avatar mặc định của bot thay vì chuyển thành icon hỗ trợ. Tên/ảnh mới được cập nhật trên tin bot đã render trong lần polling kế tiếp; không tác động tên/ảnh nhân viên hoặc nội dung/thời gian tin nhắn.

Khung APNG dùng lớp ảnh riêng, giữ node khi URL không đổi và `pointer-events: none`. Header dành kích thước cố định cho ảnh, tên dài được rút gọn để giữ nút đóng. Không chuyển khung động thành ảnh tĩnh.

Chỉ public hóa bốn trường hiển thị; không nhận Hồ sơ bot từ input khách. Bot thiếu/khóa không được quảng bá bằng danh tính hoạt động; URL avatar không hợp lệ hoặc thiếu file dùng ảnh mặc định. Giữ nguyên CSRF, sở hữu phiên/ticket, chống trả lời trùng và hủy phản hồi khi nhân viên vào ca hoặc khách kết thúc chat.

Kiểm thử dùng tài khoản/DB/session/file tạm và provider giả; không đổi tài khoản thật, mật khẩu, tài chính hay cấu hình production. Các chỉnh sửa VPS và public profile đang làm song song được giữ riêng, không đưa vào commit này.

## Kết quả kiểm thử

Hoàn tất vòng xác nhận lúc **23:05:11 ngày 13/10/2026 (UTC+07:00)**.

| Bộ kiểm thử | Kết quả |
| --- | --- |
| `node --test tests/support-chat-client.cjs` trên Git index đã xuất riêng | 20/20 đạt |
| `php tests/support-chat-http.php --ai --ai-browser` trên source local | 99/99 đạt |
| `php tests/support-chat-http.php --ai-only --ai-browser` trên Git index đã xuất riêng | 35/35 đạt |
| PHP lint trên 9 file sửa; `node --check` script widget và browser | Đạt |
| Kiểm tra whitespace và hash implementation/test giữa index và bản test | Khớp, không có lỗi |

Browser dùng Edge/Playwright ở 1440×1000, 768×1024 và 390×844, cả sáng/tối. Đã xem ảnh desktop tối/mobile sáng: header và tin nhắn hiển thị avatar/khung cùng bộ, không tràn ngang. Test xác nhận file khung còn chunk APNG `acTL`, ảnh header thay đổi theo thời gian, node khung giữ nguyên qua polling khi chỉ đổi tên. Tên có ký tự HTML vẫn là văn bản; đổi về avatar mặc định bỏ lớp khung trên header và tin đã hiển thị. Kết thúc chat vẫn xóa đúng phiên/ticket; không có lỗi JavaScript.

HTTP kiểm tra khách vãng lai và đã đăng nhập, ticket admin/khách, profile whitelist, request giả mạo, URL ngoài/file thiếu, tài khoản bot khóa, CSRF/sở hữu, chống trả lời trùng, chuyển ca và race trả lời/xóa ticket. Database/filesystem fixture đã được dọn sau mỗi vòng. Không gọi AI provider thật, không sửa tài khoản hay giao dịch thật.

**Trạng thái:** hoàn tất source local và kiểm thử, chuẩn bị commit/push riêng phần đồng bộ danh tính; **chưa deploy production**. Không commit `.env`, `config.php`, file upload hay thay đổi song song của VPS/public-profile.
