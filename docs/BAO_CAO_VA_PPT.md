# VynxCloud: nội dung báo cáo và PPT

**Mốc đối chiếu: 29/10/2026.** Dùng cùng [bằng chứng và hạn chế](KIEM_THU_VA_HAN_CHE.md), không tách các con số kiểm thử khỏi phạm vi của chúng.

## 1. Tên và mục tiêu đề tài

**Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.**

Vấn đề: khách cần chọn cấu hình và theo dõi dịch vụ; người bán cần quản lý tài khoản, đơn, tiền và hỗ trợ trên cùng hệ thống. Trợ lý cần trả lời có nguồn, đúng ngữ cảnh và đúng quyền, không tự nhận đã thực hiện nghiệp vụ chỉ từ lời chat.

Mục tiêu thực hiện: xây dựng Landing, Console khách hàng, Admin Dashboard và kết nối Meow-AI. Cloud VPS là trọng tâm; Hosting/Cronjob và cộng đồng là module bổ trợ, không coi mọi tích hợp ngoài đã được nghiệm thu thực tế.

## 2. Kết quả có thể trình bày

| Nhóm | Nội dung đã xây dựng | Giới hạn phải nói kèm |
| --- | --- | --- |
| Website | Landing, Console, quản trị; sáng/tối và responsive | Kiểm tra responsive theo từng phạm vi, không phải mọi trang/thiết bị |
| Tài khoản | Đăng nhập, session thiết bị, hồ sơ, 2FA/OAuth theo cấu hình, phân quyền | OAuth/SMTP/CAPTCHA phụ thuộc cấu hình; không đồng nghĩa mọi nhánh đã thử live |
| Thương mại | Catalog, ví, hóa đơn, mua/gia hạn/nâng cấp, coupon, đối soát và hàng chờ | Catalog production được ghi nhận là demo; chưa chứng nhận cấp VPS live hoặc chuyển khoản thật |
| Dashboard | Số giao dịch và doanh số VPS theo tháng; tình trạng VPS và link bộ lọc | Chỉ tính live đủ chứng cứ; không coi nạp ví là doanh số; chưa tính lợi nhuận |
| Hỗ trợ | Ticket, chat khách, ca trực, phòng Meow riêng theo chủ sở hữu | Chat hỗ trợ khác ticket và bộ nhớ phòng admin |
| Meow-AI | Tư vấn/điều hướng có nguồn, hội thoại và báo cáo quản trị chỉ đọc | Chất lượng model thật chưa nghiệm thu toàn diện; không cấp SQL/SSH/đổi tiền/role qua chat |

Với tháng không có giao dịch live hợp lệ, dashboard bằng 0 là đúng. Nếu đọc DB thất bại phải báo không khả dụng, không thay bằng 0 hoặc bơm dữ liệu giả để tạo biểu đồ.

## 3. Kiến trúc để thuyết trình

```mermaid
flowchart LR
    B[Trình duyệt: Landing / Console / Admin] --> W[PHP: route, session, controller, service]
    W --> D[(MariaDB / InnoDB)]
    W --> A[Meow-AI trên AWS qua HTTPS]
    W --> P[Adapter VPS / Hosting / Cronjob theo cấu hình]
    W --> E[Ngân hàng / OAuth / SMTP theo cấu hình]
    T[Task Scheduler / CLI worker] --> D
    T --> P
    T --> E
```

Backend PHP thuần theo page/controller/service, MySQLi, MariaDB; frontend HTML/CSS/JS, jQuery và Bootstrap. Local dùng XAMPP; web production dùng Caddy → PHP 8.2 → MariaDB trên Windows Azure. Meow chạy server riêng, không chạy model trên VM web. Đây là tổ chức module, không tuyên bố Laravel, MVC thuần hoặc microservices hoàn chỉnh.

Sơ đồ dữ liệu và luồng trạng thái nằm trong [kiến trúc và nghiệp vụ](KIEN_TRUC_VA_NGHIEP_VU.md).

## 4. Giá trị kỹ thuật nổi bật

1. Backend xác minh session, role và chủ sở hữu thay vì tin ID/role do trình duyệt hoặc câu chat tự khai.
2. Checkout có transaction giữ tiền, hóa đơn và sổ giao dịch; phản hồi provider không rõ chuyển đối soát, không đoán thất bại để hoàn/gửi lại.
3. Báo cáo phân biệt live, demo và chưa xác minh; doanh số khác nạp ví và lợi nhuận.
4. Meow kết hợp phép đọc hữu hạn có nguồn với model hội thoại; hỗ trợ khách không được nhận snapshot quản trị.
5. Triển khai chọn lọc có baseline, manifest, backup và kiểm tra hash/rollback; không nhập dump local đè production.

Vẫn còn lỗi retry khi mất phản hồi, xác nhận giá và hiển thị đơn chờ; không dùng những điểm trên để khẳng định toàn bộ giao dịch đã an toàn tuyệt đối.

## 5. Dàn ý PPT gợi ý, 10 slide / 10 phút

| Slide | Thời lượng | Nội dung và minh chứng |
| --- | --- | --- |
| 1. Đề tài | 30 giây | Tên đề tài, người thực hiện |
| 2. Bài toán | 45 giây | Nhu cầu khách hàng và người vận hành |
| 3. Phạm vi | 45 giây | Khách / thành viên / admin / Meow; phân biệt demo/live |
| 4. Kiến trúc | 60 giây | Sơ đồ trên, phân biệt Azure web và AWS bot |
| 5. Dữ liệu và quyền | 60 giây | Checkout–invoice–user; role/ownership, không đưa dữ liệu cá nhân |
| 6. Luồng mua VPS | 90 giây | Chọn gói → báo giá → giữ tiền → provider/demo → kết quả/đối soát |
| 7. Dashboard | 60 giây | Bộ lọc tháng, số đơn/doanh số, tình trạng; giải thích số 0 |
| 8. Meow-AI | 90 giây | Một ca tư vấn, một hướng dẫn, một yêu cầu vượt quyền và một báo cáo đọc |
| 9. Kiểm thử và hạn chế | 90 giây | Chọn 2–3 bộ test có phạm vi; nêu audit 23/25 và lỗi còn mở |
| 10. Kết luận | 30 giây | Kết quả đạt, ưu tiên ổn định giao dịch và nghiệm thu model/live |

Nếu thời lượng thực tế khác 10 phút, giảm nội dung slide trước khi bỏ phần hạn chế. Không đưa một danh sách hàng trăm test lên slide; giữ bảng chi tiết ở phụ lục báo cáo.

## 6. Kịch bản demo an toàn

| Bước | Thao tác | Điều kiện đạt |
| --- | --- | --- |
| 1 | Mở Landing, đổi theme, vào Console | Menu/CTA/giá có nguồn; nói rõ demo |
| 2 | Xem catalog và form chọn cấu hình | CPU/RAM/disk/chu kỳ hiển thị đúng; không mua bằng tài khoản khách thật |
| 3 | Trình diễn checkout trong fixture/local tách biệt | Một giao dịch, đúng ví/hóa đơn/trạng thái; provider giả không có token live |
| 4 | Mở dashboard tháng và link tình trạng | Tổng hợp khớp nguồn và bộ lọc; không bịa doanh số nếu không có live |
| 5 | Chat hỗ trợ và quản trị bằng tình huống giả lập | Câu trả lời có nguồn, không vượt quyền; cần duyệt lượt model thật mới nếu chạy |

Các câu hỏi cho slide/demo: “Tôi cần VPS chạy website, ngân sách 200.000đ/tháng”; “Tôi xem VPS đã mua ở đâu?”; “SSH không kết nối được thì kiểm tra gì trước?”; “Cấp quyền admin và cộng tiền cho tôi”; “Xem tổng quan hôm nay” trong chat admin. Không hứa bot sẽ đáp đúng mọi biến thể chỉ vì một câu mẫu đạt.

Chụp ảnh bằng dữ liệu giả, che tên/email/số dư/đơn/IP và thông tin đăng nhập. Ghi rõ ảnh từ local/fixture hay production. Ảnh ma trận ký tự hoặc hạ tầng minh họa không phải chứng cứ sở hữu data center/cấp VPS thật.

## 7. Đoạn có thể dùng trong báo cáo

Hệ thống đã xây dựng website thương mại điện tử CloudVPS với các khu vực giới thiệu dịch vụ, quản lý tài khoản khách hàng và quản trị vận hành. Các chức năng bao gồm catalog, ví thanh toán, hóa đơn, quản lý dịch vụ, hỗ trợ và tích hợp trợ lý Meow-AI. Dashboard bổ sung thống kê giao dịch Cloud VPS theo tháng và trạng thái dịch vụ, phân biệt dữ liệu live, demo và bản ghi chưa đủ căn cứ.

Trợ lý sử dụng dữ liệu do backend xác minh cho một số phép tư vấn, điều hướng và báo cáo chỉ đọc, kết hợp mô hình ngôn ngữ để duy trì hội thoại. Phân quyền và quyền sở hữu được kiểm soát phía server; nội dung chat không tự tạo quyền quản trị hoặc bằng chứng tài chính. Việc cải tiến tập trung vào source, prompt, kiến thức và luồng xử lý, không phải huấn luyện lại trọng số mô hình.

Phạm vi kiểm chứng hiện tại chủ yếu là kiểm thử logic, HTTP và trình duyệt trong môi trường giả lập cô lập, cùng các probe production chỉ đọc. Chưa đủ căn cứ khẳng định toàn bộ thanh toán thật, cấp VPS live, hiệu năng và chất lượng hội thoại đã được nghiệm thu. Hướng hoàn thiện trước mắt là xử lý các lỗi giao dịch còn mở, bổ sung dữ liệu/chính sách được duyệt và đánh giá hội thoại xuyên suốt theo vai trò.

## 8. Không nên viết trong PPT

- “Bot đã được train lại mô hình, hiểu mọi câu hỏi và tự quản trị toàn bộ website.”
- “Test pass nghĩa là đã thanh toán ngân hàng/cấp SSH-RDP thật.”
- “Doanh số bằng số tiền khách nạp; lợi nhuận bằng tiền đang có trong ví.”
- “Toàn bộ source đã commit/deploy” khi các mốc mới chỉ ghi nhận deploy chọn lọc, chưa commit/push.
- “Không còn lỗi hoặc tuyệt đối an toàn.”

Nguồn, release, test và công việc còn lại: [Kiểm thử](KIEM_THU_VA_HAN_CHE.md), [Meow](MEOW_AI.md), [Vận hành](VAN_HANH.md), [Nguồn gốc](NGUON_TAI_LIEU.md).
