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
