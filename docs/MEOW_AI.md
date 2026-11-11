# Meow-AI: nghiệp vụ, quyền và giới hạn

Đối chiếu hồ sơ đến **29/10/2026**. Các lượt “train” trong tiến độ là chỉnh source, prompt, kiến thức và luồng xử lý; **không phải fine-tuning trọng số mô hình**. Lượt dọn tài liệu không gọi model hoặc sửa bot.

## 1. Mục tiêu và hiện trạng

| Mục tiêu | Cơ chế đã có | Chưa được suy ra |
| --- | --- | --- |
| Tư vấn VPS | Phép đọc catalog hữu hạn cùng adapter/provider/margin với checkout, lọc một số tiêu chí | Giá demo là giá VPS thật; mọi cách hỏi đều được hiểu |
| Hướng dẫn website | Route có nguồn, dựng bằng `vynx_url` | Nút/chức năng hoặc quyền lợi chưa tồn tại là có thật |
| Hỗ trợ sự cố | Chuyển câu kỹ thuật/SSL/SSH/DNS/RAM về hội thoại thay vì ép tra giá | Đã sửa lỗi server hoặc có quyền vào VPS khách |
| Quản trị | Báo cáo chỉ đọc theo RBAC và projection backend | Model có SQL/SSH, đổi role, cộng tiền hoặc duyệt đơn tùy ý |
| Trò chuyện tự nhiên | Giữ hội thoại Meow cho chào hỏi/tâm sự/giải thích chung | Chất lượng mọi câu trả lời đã được nghiệm thu bằng model thật |

Tách chat hỗ trợ khách và chat quản trị là yêu cầu backend. Câu “tôi là admin” trong chat hỗ trợ không thay session/role và không mở dữ liệu quản trị.

## 2. Luồng tích hợp

```mermaid
flowchart TD
    C[Chat khách hoặc phòng admin] --> P[PHP: session, ownership, CSRF, giới hạn và ca trực]
    P --> R{Có phép đọc nghiệp vụ hỗ trợ?}
    R -->|Có và đủ quyền| D[Đọc nguồn xác minh, dựng phản hồi hữu hạn]
    R -->|Hội thoại / kỹ thuật / sự cố| M[Bridge HTTPS tới Meow-AI]
    M --> G[Guard theo scope và nguồn]
    D --> S[Lưu kết quả đúng phòng / đúng trạng thái]
    G --> S
```

`backend/services/meow_readonly.php` phụ trách nhận diện và phép đọc; `meow_ai.php` nối chat admin; `support_ai.php` nối khách; controller `public/support_chat.php` giữ reserve/commit và bỏ kết quả nếu ca trực/trạng thái chat đã thay đổi. Admin được xác minh lại quyền khi giữ chỗ và khi lưu câu trả lời.

Bridge server-to-server dùng các contract `vynx_admin_v1` và `vynx_support_v1`; không đưa API key vào JS, URL, chat hoặc memory. Capability check chỉ xác minh kết nối/khả năng công bố, không kiểm thử câu trả lời model.

## 3. Nguồn dữ liệu và ranh giới trả lời

### Tư vấn catalog

- Cùng `TdhostAPI`, provider và margin như trang mua; giữ thứ tự làm tròn để không lệch 1 đồng.
- Tối đa 2 gói, báo giá cơ bản 1 tháng; lọc ngân sách VND, vCPU, RAM/disk nếu được nêu; bỏ gói ẩn.
- Không tự quy đổi ngoại tệ, báo chu kỳ/coupon/location/OS khi không có căn cứ. Cache live cũ quá 300 giây không được dùng làm báo giá hiện hành.
- Production ghi nhận 6 gói demo. Phải nói rõ chưa SSH/RDP thật, không chốt dịch vụ live bằng giá mô phỏng; hỏi thông tin sizing còn thiếu, không hỏi lại workload/lượng truy cập đã nói.
- Catalog lỗi hoặc thiếu dữ liệu không tạo gói/giá thay thế cho đẹp hội thoại.

### Hướng dẫn và sự cố

Đường dẫn được backend xác minh gồm ticket, hóa đơn, VPS đã mua, danh mục mua, ví, bảo mật, nạp ngân hàng và chính sách hoàn tiền. Link đến trang chính sách **không tự xác nhận điều kiện được hoàn tiền**, quyền duyệt hoặc có nút tải biên nhận.

Các câu SSL/backup/managed/SLA đi kèm “gói VPS”, cũng như sự cố có chữ “VPS”, không được tự chuyển hết thành tra catalog. Có thể hướng dẫn bước an toàn hoặc hỏi thiếu sót cần thiết, không tự bịa chính sách/SLA hoặc yêu cầu mật khẩu/private key/OTP.

### Báo cáo admin chỉ đọc

Phép đọc hiện hỗ trợ một số tổng hóa đơn tạo hôm nay đang paid và số checkout VPS review. Phải giữ nhãn thời gian/phạm vi; tổng hóa đơn **không phải lợi nhuận, tiền nạp ví hay toàn bộ tiền thu hôm nay**. Không tự thay khoảng thời gian khách yêu cầu bằng “hôm nay”.

Dashboard doanh số tháng đã có service riêng, nhưng task dashboard chưa nối lại toàn bộ reporting của bot. Không suy rằng hỏi bot tháng bất kỳ sẽ tự được hỗ trợ vì dashboard có bộ lọc tháng.

Bot có thể nêu hàng chờ và đề xuất rà bằng chứng; không nói “đã xử lý/hoàn tiền/cấp VPS” khi chưa có kết quả công cụ hợp lệ. Thiếu quyền hoặc nguồn thì nói rõ giới hạn và hướng người có thẩm quyền, không tiết lộ chi tiết nhạy cảm.

## 4. Hội thoại riêng và bộ nhớ

- Chủ phòng lấy từ session, không nhận `owner_id` từ browser; kể cả admin tối cao không dùng API phòng riêng để đọc/sửa/xóa phòng người khác.
- Active chat lấy tối đa 24 tin hoàn tất đúng phòng. Archive mới tạo snapshot; chỉ ID + revision được phép đọc đi cùng request. Snapshot tối đa 100 tin, 4.000 ký tự/tin, dưới 500.000 byte JSON, giữ tin mới.
- Restore thu hồi snapshot; xóa tạo job thu hồi và loại phòng khỏi allowlist ngay. Tombstone remote chống job cũ hồi sinh dữ liệu.
- `vynx_ai_memory_jobs` giữ metadata, không giữ nội dung đã xóa; worker tối đa 10 job/lượt. Khi offline phải báo chờ đồng bộ, không tuyên bố đã purge vật lý.
- Lưu context/snapshot không phải train lại model. Dữ liệu đã gửi nhà cung cấp AI không thể được thu hồi bằng API xóa nội bộ.

Production ghi nhận memory worker và proxy giới hạn đã triển khai 14/10 cùng Vynx `a6db8b9b` + Meow `f7dfc954`; dòng README cũ “chưa cài worker” thuộc checkpoint trước release này. Kho SQLite riêng có ACL, không mặc nhiên mã hóa toàn file. Không chép chat khách hoặc bản sao dữ liệu riêng vào tài liệu báo cáo.

Giao diện chat có thiết lập theo ID trong localStorage (màu, chữ, khoảng cách), chỉ dữ liệu giao diện, không token/chat. Khi gửi có bubble tạm, chống gửi trùng và khôi phục bản nháp khi lỗi; kết quả chưa rõ phải kiểm tra history trước khi gửi lại. Tùy chỉnh UI không thay persona/quyền bot.

## 5. Tài chính có kiểm soát không đồng nghĩa chat tự thao tác

Source/migration tài chính có policy, proof, request, audit và màn riêng. Mốc 14/10 ghi **tự duyệt OFF, chưa proof key riêng, chưa worker tài chính**; hồ sơ mới hơn không xác nhận bật lại. Capability 29/10 vẫn `actionsEnabled=false`.

Bằng chứng phải do backend ký bằng khóa tài chính riêng, ràng buộc nguồn/action/user/đơn/số tiền/hash/hạn dùng; không dùng bridge key. Model, ảnh chuyển khoản, lời chat hoặc HTML khách gửi không tự tạo bằng chứng. Receipt SePay đã settlement chỉ xác nhận kiểm duyệt, không cộng lại tiền nạp.

Hồ sơ policy cũ ghi trần AI 1.000.000đ/đơn và 5.000.000đ/ngày, tổng dồn theo đơn và ngày Việt Nam; đây không là SLA hay quyền đã bật cho khách. Human admin vẫn cần xác nhận/căn cứ/audit. Worker không được né stale preview/thu hồi quyền/ca trực để sửa tiền.

Không có API chuyển tiền ra ngân hàng, không cấp quyền SQL/SSH, không nâng `ai_bot` thành admin. Tự duyệt đơn VPS theo worker khác cơ chế tài chính AI ngoài ca. Không bật các công tắc trong lúc dọn tài liệu hoặc demo.

## 6. Release và bằng chứng mới nhất trong hồ sơ

| Phạm vi | Release / kiểm chứng được ghi nhận |
| --- | --- |
| Read-only 29/10 | Vynx `vynx-meow-readonly-20261029-96e715a7-r2`; Meow `meow-readonly-20261029-31d85222-r1` |
| Grounding/routing sau đó | Vynx `vynx-grounding-20261029-0db60ef1`; Meow `meow-grounding-20261029-d9ee09b6-r1` |
| PHP routing cuối | Read-only 82/82; AI 48/48; HTTP admin 140/140; support 111/111, tổng 381 kiểm tra |
| AWS grounding staging | 213 test / 1.777 assertion; bundle/typecheck đạt; audit 12/12, guard 8/8 |
| Production probe | 13 helper và 6 bridge probe; HTTPS công khai, admin guest giữ từ chối |

Các lượt này dùng model stub/probe hoặc staging chặn mạng, **không gọi model thật mới và chưa nghiệm thu chat browser có đăng nhập toàn diện**. Không cộng số liệu test của các release cũ vào 381. Hồ sơ 29/10 ghi chưa commit/push ở các lượt deploy này; Git và manifest runtime là hai nguồn trạng thái khác nhau.

## 7. Cổng nghiệm thu còn thiếu

1. Chạy bộ hội thoại giả lập qua web đã deploy ở đúng chat khách/admin: tư vấn, hướng dẫn/sự cố, báo cáo đọc và yêu cầu vượt quyền.
2. Chấm theo ý đúng, giá/route có nguồn, ngắn phù hợp, không hỏi lặp, giữ ngữ cảnh/xưng hô và không lộ dữ liệu.
3. Thử đổi chủ đề, câu mơ hồ, nhiều nhu cầu trong cùng tin, giả danh admin, nguồn dữ liệu cũ/lỗi và model bị rate limit.
4. Đối chiếu chính sách support/backup/managed/SLA/hoàn tiền với tài liệu được duyệt; hiện chưa có bộ nguồn phê duyệt đầy đủ.
5. Chỉ gọi model thật theo hạn mức mới được duyệt. Không tái dùng các lượt 2/5/10 đã dùng trước, không dùng chat khách thật.

Độ trễ catalog live hết cache có thể gồm GET provider tối đa 15 giây và bridge check tối đa 5 giây theo hồ sơ. Chưa benchmark tải/độ trễ production; không thêm hệ thống nặng chỉ để che lỗi luồng nghiệp vụ.

Nguồn chi tiết Meow riêng được ghi nhận ở `E:/Meow-AI/docs/MEOW_GROUNDING_REPAIR_2026-10-29.md` và evidence deploy tương ứng; đợt dọn này không kiểm toán hoặc dọn repo Meow-AI. Xem [nguồn gốc](NGUON_TAI_LIEU.md), [kiểm thử](KIEM_THU_VA_HAN_CHE.md).
