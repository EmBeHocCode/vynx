# Nhật ký tài khoản Meow-AI

Múi giờ: Asia/Ho_Chi_Minh. Không ghi mật khẩu, API key hoặc dữ liệu khách vào nhật ký.

## 13/10/2026, 20:06 — Hoàn tất code và kiểm thử trước triển khai

- Thêm vai trò `ai_bot`, đăng nhập bằng auth hiện có và dashboard chat riêng; guard backend cho route, action, CSRF và sở hữu hội thoại.
- Thêm migration ánh xạ bot/user và CLI provision idempotent, từ chối trùng tên, giữ mật khẩu ngoài source/Git. Admin có thể khóa/reset nhưng không nâng quyền bot bằng form thành viên.
- Tin hỗ trợ AI mới gắn user_id thật. Thiếu/khóa tài khoản bot không tạo phản hồi ẩn danh; giữ tin khách và báo AI không sẵn sàng.
- UI tái sử dụng theme Vynx, có sáng/tối, logout; không tải sidebar/thống kê quản trị. Đã xem screenshot desktop/mobile, kiểm tra scroll và lỗi JavaScript bằng Playwright.
- Kết quả: Meow unit 21/21, HTTP + browser 55/55, hỗ trợ AI 22/22, hồi quy chat 65/65, admin user 12/12, auth 37/37, widget Node 19/19. PHP lint và diff check đạt.
- Audit production qua Azure Run Command (SSH bị connection reset). Hai file login/danh sách thành viên chỉ khác whitespace/EOL; đã tải về private và đối chiếu, không có thay đổi logic cần ghi đè.
- Chưa triển khai tại thời điểm ghi mục này. Các file private, config và thay đổi hạ tầng không liên quan vẫn được giữ nguyên.

## 13/10/2026, 20:22 — Triển khai và xác minh

- Runtime commit `2e3b0f2becd0a6704c326eeba4da48789e713b7b` đã push lên `EmBeHocCode/vynx` và triển khai 17 file được allowlist sang `C:/Sites/VynxCloud`. Meow-AI/ZALO runtime không cần sửa cho tính năng tài khoản Vynx này.
- Local tạo user ID 337; production ID 339; cùng username `meow-ai`, role `ai_bot`, mật khẩu ngẫu nhiên lưu private, không API token/email/số dư. Không sao chép mật khẩu vào repo hoặc frontend.
- Lần triển khai đầu rollback do biến `$home` xung đột `$HOME` của PowerShell. Đã đổi tên biến. Lần tiếp theo rollback vì smoke login thiếu CAPTCHA đang bật ở production. Source cũ được khôi phục và bot mới khóa ở cả hai lần; không mất dữ liệu khách.
- Không tắt CAPTCHA để test. Lần triển khai cuối xác thực hash mật khẩu rồi tạo phiên test được theo dõi bằng auth backend, chỉ từ CLI private. HTTP production kiểm chứng dashboard riêng, route/action 403, chat model thật, hai phía lịch sử, lưu trữ hội thoại và logout 401. Phiên test đã thu hồi rõ ràng.
- Local đăng nhập thật qua `/model/login`, chat model thật, sở hữu/lịch sử/lưu trữ và logout đạt. Riêng trang settings XAMPP trả 200 với redirect của layout cũ; không hiển thị dữ liệu quản trị. Các API nghiệp vụ trả 403. Production settings trả đúng 403.
- CAPTCHA tương tác trên trình duyệt production chưa tự động giải/test; chủ shop đăng nhập thủ công với CAPTCHA như bình thường. Kiểm chứng UI desktop/mobile sáng/tối dùng fixture cô lập, không tuyên bố đã test UI production.
- Backup thành công tại `C:/Sites/VynxCloud-secrets/meow-account-20261013-ba12d785/source-before`; các release rollback giữ private để audit. Không thay `config.php`, startup script, bridge secret, cài đặt AI hoặc ca trực. AI ngoài ca vẫn OFF.
- Route HTTPS truyền release tạm đã đóng, kiểm tra trả 404; service truyền file đã dừng, archive chuyển private root-only. Secret ở local/production đều ngoài webroot/Git.
