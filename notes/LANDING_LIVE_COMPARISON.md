# Đối chiếu landing đang chạy và V2 local

Ngày 23/10/2026. Website đối chiếu: [VynxCloud](https://vynxcloud.me/). Repo triển khai: `C:\xampp\htdocs\vynx_v1.1.0`.

## 1. Phạm vi và kết luận

Đã đọc DOM, stylesheet và JavaScript công khai của website chính; xem desktop 1440 px, mobile 390/320 px, menu và từng section. Đối chiếu với PHP/CSS/JS local và yêu cầu rework. Sau phản hồi tiếp theo, đã bổ sung các chi tiết header, bỏ điểm liên hệ trong body và nâng motion/sơ đồ ứng dụng.

**Hai bản có source khác nhau**, không chỉ khác CSS: website chính có scrollspy, điều khiển âm thanh, dữ liệu DEMO, ảnh Console và nội dung chat khác repo local. Preview local bỏ bootstrap/DB trong bộ nhớ nên logo fallback và bảng giá rỗng không đủ để kết luận các chức năng ấy đã bị xóa. Không sửa production hoặc đồng bộ đè source từ server.

## 2. Header: chi tiết đã tìm thấy và xử lý

| Chi tiết | Trước lượt đối chiếu | Trạng thái hiện tại |
| --- | --- | --- |
| Thanh phụ ngày giờ/vị trí | Web chính có; local thiếu. | Đã thêm ngày, giờ có giây và link vị trí trong floating shell. Ngày/giờ theo múi giờ Việt Nam; clock dừng cập nhật khi tab ẩn. Giữ ngày/tháng/năm, rút gọn phần thứ trong tuần để thanh gọn. Mobile hiển thị địa danh ngắn, accessible label giữ đủ địa danh. |
| Điều khiển âm thanh | Local tải helper âm thanh nhưng không có nút mute. | Đã thêm toggle, aria-label/pressed, lưu lựa chọn và đồng bộ tab. Bổ sung `isMuted`/`setMuted` cho helper frontend, giữ các API phát âm thanh hiện hữu. |
| Mục navigation đang xem | Web chính cập nhật `aria-current=location`; local chưa có. | Đã thêm scrollspy và dấu gạch accent. Bù scroll padding 132 px cho header cao hơn; anchor heading không bị che. |
| Mobile và bàn phím | Các mục chính đã có; local thiếu đóng menu khi focus rời menu và khi mở chat. | Đã bổ sung; đóng bằng Escape trả focus, có CTA Console ngoài menu, nút đăng nhập vẫn hiện ở 320 px. Breakpoint 1080 px giúp thêm nút âm thanh mà không chật header. |
| Logo, tài khoản, màu và font | Preview là cloud icon fallback, web chính dùng logo trong settings. | Code vẫn đọc logo/favicon/account từ settings; chưa thay thương hiệu. Preview thiếu DB không chứng minh logo app thật bị mất. V2 dùng Be Vietnam Pro và nền tối hơn theo yêu cầu; vẫn giữ light mode. |

## 3. Body: phần thiếu, phần thay đổi và phần mới

| Hạng mục | Phân tích | Xử lý |
| --- | --- | --- |
| Điểm liên hệ / bản đồ | Website chính không còn khối này; local còn giữ từ source cũ. | Đã bỏ section, iframe và style V2 không dùng. Link vị trí nhỏ trên header được giữ đúng phần header của web chính. |
| Console showcase | Local dùng screenshot danh mục, không thể hiện rõ quản lý VPS như ảnh trên web chính; ảnh danh mục còn lặp ở bento. | Hero chuyển sang asset quản lý VPS đang dùng trên web chính, giữ nguyên ảnh và ghi rõ dữ liệu mô phỏng. Bento tiếp tục dùng danh mục để hai vị trí có nội dung khác nhau. |
| Ứng dụng / use cases | Bản cũ có ảnh workstation chung; V2 đã có tabs nhưng sơ đồ ASCII và 2 artwork dùng lại khiến các tab ít khác biệt. | Thay bằng topology SVG có nội dung riêng cho 6 workload. Có nút phát lại tín hiệu và highlight node; tự phát một lượt khi vào vùng nhìn, không chạy vô hạn. Mobile chuyển sang bố cục 2×2, giữ chữ rõ hơn. Đây là sơ đồ gợi ý, không phải trạng thái hệ thống thật. |
| Motion và bento | Fade cũ còn nhẹ; card tài nguyên có khoảng trống dưới lớn. | Reveal dịch 32 px, scale 0.94, lớp artwork chuyển động riêng trong khung; đường phân cách heading được vẽ dần; step flow có tuyến tín hiệu và node sáng lần lượt. Thêm rack artwork có sẵn vào card tài nguyên để bổ sung chiều sâu. |
| Nội dung nhỏ / FAQ / DEMO | Caption và capability mobile có chữ quá nhỏ; FAQ local thiếu hướng dẫn sau thanh toán và hệ điều hành; cảnh báo DEMO chưa nhắc rủi ro hiểu nhầm miễn phí. | Tăng cỡ chữ ở caption/capability và nội dung mobile. Thêm 2 FAQ; nhắc kiểm tra khoản trừ ví, không suy diễn DEMO miễn phí. Không hardcode 3 gói hoặc giá từ website chính vào local. |

Ảnh bổ sung duy nhất là `frontend/public/assets/images/landing/console-management-demo.webp`, **33.590 bytes**, sao chép từ [asset Console của website chính](https://vynxcloud.me/assets/images/landing/vynx-console-real-v3-960.webp). Ảnh có sẵn nhãn mô phỏng, địa chỉ ví dụ và mật khẩu được che; không tạo dashboard giả mới. Không thêm thư viện hoặc artwork tạo mới trong lượt này.

## 4. Các khác biệt còn phải xử lý đúng phạm vi

1. **Contract DEMO cần đối chiếu source server.** Website chính công bố 3 gói DEMO, giới hạn mô phỏng và việc dùng số dư ví. Local chỉ nhận diện `is_demo`/`demo` hoặc tên chứa DEMO; chưa xác nhận API thực tế trả trường nào. Không suy ra DEMO từ giá/tên thông thường/ID, không coi fixture là đã đồng bộ danh mục/checkout.
2. **Chat có lifecycle khác nhau.** Source công khai hiện nói hội thoại bị xóa khi tải lại/rời trang, có bước kết thúc hội thoại; local vẫn có thông điệp lưu hội thoại và bộ JS cũ. Đây là khác biệt frontend gắn với backend, không thể sửa đúng chỉ bằng thay câu chữ hoặc chép JS server; chưa thay hành vi chat hoặc gửi hội thoại thử lên production.
3. **Luồng liên hệ/footer chưa giống hoàn toàn.** CTA liên hệ web chính hướng vào ticket; V2 đang giữ Telegram từ source local. Footer local còn điện thoại/Zalo, web chính không hiển thị các mục đó. Link Discord dạng username chưa được xác nhận đích hợp lệ; không tự bịa numeric ID hoặc đổi thông tin liên hệ.
4. **Metadata, tracking và trạng thái đăng nhập chưa xác minh đầy đủ.** Title công khai khác title local, logo phụ thuộc settings; preview không phải app thật. Không thể suy luận mất analytics chỉ từ preview bỏ bootstrap. Chưa kiểm tra session/account thật hoặc đồng bộ cấu hình server.
5. **Nghiệm thu tích hợp/performance còn mở.** DB local từ chối kết nối; chưa kiểm tra auth, payment, cấp phát, lifecycle chat, Lighthouse/CWV hoặc screen reader. Không upload riêng CSS V2 lên server vì markup/classes hai bản khác nhau; cần kiểm tra cả bộ frontend trên môi trường staging sau khi có source/config đúng.

## 5. Kiểm chứng sau chỉnh sửa

| Kiểm tra | Kết quả |
| --- | --- |
| PHP/JS/diff | 4 file PHP không lỗi cú pháp; 3 JS qua `node --check`; `git diff --check` không lỗi whitespace. |
| Responsive/header | 320, 390, 768, 901, 1024, 1080, 1100, 1440 px: không tràn ngang; menu vừa viewport, nút âm thanh hiện trong menu. Clock đổi giây, scrollspy đổi mục, lựa chọn mute tồn tại sau reload. |
| Âm thanh | Kiểm tra bằng Audio stub: muted không gọi play, bật lại gọi play đúng. Chưa nghe thử âm thanh qua loa/microphone thật. |
| Luồng kỹ thuật | Nút phát chạy SVG animation và hoàn tất; đổi tab đổi sơ đồ; responsive topology được xem trên mobile. Reduced motion tắt chuyển động, không có animation đang chạy tại thời điểm đo. |
| Regression UI | Menu/Escape/focus, tabs, FAQ, light/dark, mouse lighting, anchor reload, fixture giá/margin/escape/DEMO và không JS được kiểm tra lại. Không còn khối điểm liên hệ hoặc Google Maps iframe. |

Ảnh và JSON ngoài repo tại:

`C:\Users\Meow\.codex\visualizations\2026\10\23\01a1695a-6ec2-71e3-9847-e7fe20ccd627`

Các file chính: `audit-live-dom.json`, `audit-local-dom.json` (trước cập nhật lượt này), `vynx-technical-motion-qa.json`, `vynx-qa-results.json`, `vynx-technical-workload.png`, `vynx-technical-mobile-workload.png`, `vynx-technical-menu-320.png` và `vynx-after-1440.png`/`vynx-after-390.png` (sau cập nhật). Không commit fixtures hoặc snapshot source công khai này.

Bản xem thử: `http://127.0.0.1:8767/#use-case`. Chọn một tab rồi bấm **Phát luồng**. Production chưa được thay đổi.
