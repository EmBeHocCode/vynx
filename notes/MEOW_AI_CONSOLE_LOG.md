# Nhật ký Console và Hồ sơ Meow-AI

Ngày thực hiện: 13/10/2026; múi giờ Asia/Ho_Chi_Minh (UTC+07:00).

## Phạm vi

- Mở Console, Hồ sơ, nhật ký, biến động ví và thông báo riêng cho tài khoản `meow-ai`; giữ role `ai_bot` và guard route/action phía backend.
- Theo yêu cầu điều chỉnh: tái sử dụng page Console `/home`, layout/theme/menu Tài khoản và form Hồ sơ hiện có của Vynx. Đã xóa component Console riêng vừa tạo cùng helper/menu riêng chỉ phục vụ nó. Đăng nhập bot vào Console giống user; bổ sung mục Nghiệp vụ Meow-AI theo chức vụ, không tạo bản sao giao diện.
- Hồ sơ giữ menu tài khoản bên trái và form bên phải. Dùng trình crop avatar/khung hiện có; tên bot không yêu cầu email/điện thoại/CCCD. Chat/tài chính có lối vào Console và Hồ sơ. Bot xem danh mục trên Console nhưng không có nút mua và không được gọi action mua/nạp/rút.
- API tên chỉ sửa tài khoản bot đã ánh xạ, không nhận ID/role/token/ví. Mật khẩu bot giữ mức 20-128 byte và cần mật khẩu hiện tại; thay đổi thu hồi session/cookie.
- Dùng query có tham số cho bộ lọc nhật ký hoạt động, vẫn chỉ đọc dữ liệu của tài khoản đăng nhập.
- Không sửa source/persona Meow; không mở mua/nạp/rút/provider/SQL; không deploy hoặc bật worker tài chính. Các thay đổi VPS song song được giữ riêng.

## Kiểm thử

Vòng xác nhận cuối hoàn tất lúc **22:45:24 ngày 13/10/2026 (UTC+07:00)**. Đã xuất riêng Git index để test đúng bộ mã chuẩn bị commit, loại các thay đổi VPS đang làm song song. Đối chiếu hash: toàn bộ 18 file implementation/test trong index khớp bản kiểm thử; README và nhật ký được cập nhật riêng sau test.

| Kiểm thử | Kết quả |
| --- | --- |
| `tests/meow-ai.php` | 44/44 đạt |
| `tests/ai-finance.php` | 68/68 đạt |
| `tests/auth-security.php` | 37 kiểm tra đạt |
| `tests/admin-user-security.php` | 12 kiểm tra đạt |
| `tests/checkout-http.php --demo --meow-only --browser` trên bản Git index | 91/91 đạt; database tạm đã được xóa |
| Hồi quy `tests/support-chat-http.php --ai` trên source local | 86/86 đạt; database và filesystem tạm đã được xóa |

PHP lint đạt trên 16 file PHP sửa/thêm; hai script browser qua `node --check`; `git diff --check` và kiểm tra index không báo lỗi whitespace. Không stage `.env`, `config.php`, media upload hoặc code VPS đang làm riêng.

Browser kiểm tra sáng/tối ở 1440px, 768px, 390px và 320px: dùng Console có sẵn, menu Tài khoản, Hồ sơ không bị sidebar che, không tràn ngang; chấp nhận chính sách qua API thật; sửa tên/tải avatar rồi reload vẫn còn; chat/lịch sử/đăng xuất hoạt động. Test mật khẩu dùng account giả: yêu cầu mật khẩu hiện tại, giữ độ dài 20-128 byte, thu hồi session và đăng nhập lại thành công. HTTP chặn sửa role/ví/token, truy cập nhật ký/thông báo/hội thoại người khác và các action admin ngoài quyền.

Trong review đã bỏ Console/helper riêng theo yêu cầu mới, chỉnh hướng dẫn mật khẩu bot cho khớp backend và cập nhật test tài chính còn chờ URL đăng nhập cũ. Kết quả 91/91 ở trên là vòng chạy lại sau các điều chỉnh, không phải kết quả của vòng bị lỗi kỳ vọng URL.

**Trạng thái:** hoàn tất source local và kiểm thử; **chưa deploy production**. Không đổi mật khẩu, ví, ca trực hoặc cài đặt tự duyệt của tài khoản thật.

## Thử trên web local

1. Mở `http://localhost/vynx_v1.1.0/login`, dùng tài khoản `meow-ai` và mật khẩu đã có.
2. Đăng nhập vào `/home` như user; lần đầu chờ đủ 5 giây và xác nhận chính sách nếu có yêu cầu.
3. Vào Tài khoản → Thông tin cá nhân; thử lưu tên hoặc avatar, reload để kiểm tra. Mục Nghiệp vụ Meow-AI có Hội thoại và Tài chính.
4. Vào `/cpanel/settings` phải bị chặn 403. Không dùng giao dịch thật để thử lớp tài chính.
