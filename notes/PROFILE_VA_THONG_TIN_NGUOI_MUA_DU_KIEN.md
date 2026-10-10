# Task dự kiến: Profile công khai và thông tin người mua/thuê

Ngày ghi nhận: 2026-10-10, múi giờ Asia/Saigon.

**Trạng thái: mới chốt yêu cầu, chưa triển khai.** Người dùng yêu cầu chỉ ghi note; chưa cho phép bắt đầu sửa code, chạy migration hoặc triển khai hai tính năng này lên VPS.

## 1. Profile cá nhân công khai

Mục tiêu: người dùng có thể xem profile của nhau, theo cách hiển thị quen thuộc như Facebook nhưng không công khai thông tin đời tư.

- [ ] Tạo trang profile chia sẻ riêng, không dùng nguyên trang Trung tâm tài khoản hiện tại vì trang đó chứa dữ liệu riêng tư.
- [ ] Phần hiển thị dự kiến: avatar, ảnh bìa, tên hiển thị, giới thiệu ngắn và bài viết công khai. Không mặc định bổ sung kết bạn, theo dõi hoặc nhắn tin như Facebook.
- [ ] Tách tên hiển thị công khai khỏi họ tên thật dùng trong hồ sơ người mua. Không tự công khai tên pháp lý hoặc thông tin sẵn có của tài khoản cũ.
- [ ] Có phần chỉnh sửa nội dung công khai và xem trước hồ sơ mà người khác nhìn thấy. Điểm mở profile từ avatar/tên trong diễn đàn là hướng đề xuất, chưa triển khai.
- [ ] Không công khai CCCD, ngày sinh đầy đủ, địa chỉ, điện thoại, email, số dư, lịch sử thanh toán, đơn hàng, IP, thông tin truy cập VPS hoặc dữ liệu xác thực tài khoản.

Hồ sơ riêng tư và profile công khai phải được tách ở cả truy vấn backend/API lẫn giao diện; không chỉ ẩn dữ liệu bằng CSS.

## 2. Thông tin bắt buộc trước khi mua/thuê

Mục tiêu: người chưa hoàn tất thông tin phải bổ sung trước khi mua/thuê; người đã hoàn tất không cần nhập lại ở mỗi đơn hàng.

### Các trường đã chốt

| Trường | Yêu cầu | Ghi chú |
| --- | --- | --- |
| Số căn cước/CCCD | Bắt buộc | Nhập 12 chữ số trên mặt trước; lưu dạng chuỗi để giữ số 0 đầu. |
| Họ và tên thật | Bắt buộc | Một ô đầy đủ theo CCCD, không tách Họ / Đệm / Tên. |
| Ngày tháng năm sinh | Bắt buộc theo yêu cầu dự kiến | Kiểm tra ngày hợp lệ; điều kiện tuổi sử dụng chưa chốt. |
| Số điện thoại | Bắt buộc | Có thể điền sẵn từ tài khoản để người dùng xác nhận. |
| Email | Bắt buộc | Có thể điền sẵn từ tài khoản để người dùng xác nhận. |
| Địa chỉ liên hệ | Tùy chọn | Không bắt buộc thường trú trên CCCD. |

Chưa yêu cầu tải ảnh CCCD, ảnh selfie hoặc quét QR. Không tự bổ sung thu thập các dữ liệu này.

### Luồng dự kiến

```text
Chọn sản phẩm → backend kiểm tra thông tin người mua
Chưa hoàn tất → bổ sung thông tin → quay lại trang đặt hàng
Đã hoàn tất → tiếp tục mua/thuê, không yêu cầu nhập lại
```

- [ ] Chặn ở backend trước khi trừ ví, tạo đơn có tác động tài chính hoặc gọi API nhà cung cấp; không chỉ khóa nút frontend.
- [ ] Áp dụng thống nhất cho các luồng mua/thuê trong phạm vi được chốt, kể cả người đăng nhập Google và người gọi trực tiếp endpoint.
- [ ] Giữ lựa chọn sản phẩm để khách tiếp tục, nhưng không tự mua/trừ tiền sau khi lưu hồ sơ; cần thao tác xác nhận đặt hàng của khách.
- [ ] Cho phép cập nhật thông tin theo quy trình phù hợp; giữ thông tin người mua tách khỏi profile công khai.
- [ ] Không khóa đăng nhập, mất số dư, xóa lịch sử hoặc dừng dịch vụ đang chạy chỉ vì khách chưa hoàn tất hồ sơ.

## 3. Phân biệt khai báo và xác minh

Hiện trạng đã khảo sát ngày 2026-10-08: source có `users.cccd`, ô nhập ở đăng ký thường và cập nhật hồ sơ; kiểm tra 12 chữ số và trùng số. Luồng Google không yêu cầu CCCD. Những kiểm tra này chưa xác minh danh tính thật.

Nhập đủ thông tin chỉ được gọi là **Đã hoàn tất thông tin người mua**, không tự gắn nhãn **Đã xác minh danh tính**. Dữ liệu CCCD cũ không phải bằng chứng đã xác minh.

Các quyết định còn mở, phải chốt trước khi triển khai:

1. Chỉ bắt buộc khai báo đầy đủ, hay phải được admin duyệt/eKYC trước khi mua? Nếu duyệt, cần định nghĩa căn cứ xác minh; chỉ đọc số CCCD không chứng minh người sở hữu.
2. Yêu cầu này áp dụng cho những sản phẩm nào, có áp dụng gia hạn/nâng cấp không và xử lý khách đang có dịch vụ như thế nào?
3. Có xác nhận email/điện thoại không, giới hạn tuổi nào và quy tắc một CCCD dùng cho nhiều tài khoản ra sao?

Các đề xuất về admin duyệt, eKYC, chế độ mô phỏng, huy hiệu xác minh hoặc lựa chọn quyền xem profile chưa được coi là quyết định triển khai đã chốt.

## 4. Điều kiện triển khai an toàn

- Chỉ thu thập dữ liệu cần thiết với mục đích được thông báo rõ; chốt thời hạn lưu, quyền xem/sửa/xóa và chính sách phù hợp trước khi nhận dữ liệu thật. Không mặc định mọi dịch vụ VPS đều phải thu CCCD theo pháp luật.
- Thiết kế lưu trữ riêng tư, mã hóa dữ liệu định danh với khóa tách khỏi database; không đưa dữ liệu này vào URL, Analytics, Telegram, email thông báo hoặc log. Bản sao lưu và xuất SQL cũng phải được bảo vệ.
- Dùng phân quyền, CSRF, truy vấn có tham số, giới hạn gửi yêu cầu và kiểm tra backend. Chỉ chủ hồ sơ hoặc người quản trị được cấp quyền mới được truy cập thông tin riêng tư.
- Migration bổ sung phải có backup, thử trên database bản sao và giữ nguyên dữ liệu production; không reset/import đè database người dùng đang hoạt động.
- Kiểm thử trước khi bật: không lộ dữ liệu qua profile/API, không xem/sửa hồ sơ người khác, không vượt chốt chặn mua trực tiếp, giữ số 0 đầu CCCD, xử lý khách cũ/Google và không phát sinh giao dịch khi chưa đủ điều kiện. Kiểm tra giao diện desktop/mobile.

## Thứ tự đề xuất

Chốt các quyết định còn mở → profile công khai → hồ sơ người mua riêng tư → chốt chặn checkout → kiểm thử và duyệt triển khai.

Đây là thứ tự dự kiến, không phải xác nhận các task đã bắt đầu hoặc đã hoàn thành.
