# Tổng hợp code đã phát hành — 01/12/2026

Base: `6f1c7fe432eb3480105cb7160616d11a4d370722`.

Đợt này ghi nhận các payload đã được kiểm thử và deploy trước đó, cộng thay đổi điều hướng lịch sử dịch vụ được người dùng duyệt. Không đồng nghĩa lấy toàn bộ dirty working tree làm bản phát hành.

## Các nhóm commit

1. Ticket trả lời nhanh, liên kết/đăng nhập Google, theme mặc định và landing.
2. Dashboard tài chính chỉ đọc, thống kê đơn/QR và cập nhật giao diện số liệu.
3. Quản lý hồ sơ admin, điều kiện mua/xác minh email, quyền riêng tư và tên hiển thị Google.
4. Cpanel sáng/tối, menu hiện tại và gom lịch sử dịch vụ vào Thanh toán; liên kết khoản dịch vụ từ chi tiết đơn.
5. Hỗ trợ nhanh: nhận/xem, đang soạn tin và nhớ cuộc chat qua điều hướng/tải lại; bộ kiểm thử hồi quy dùng chung.
6. Ghi nhận đúng bản điều hướng sau đăng nhập đã xác minh đang chạy trên production, kèm dependency và kiểm thử giả lập.

Các file runtime được chọn theo manifest của từng đợt đã deploy, theo thứ tự để bản sau ghi đè bản trước trong cùng file. Đối chiếu bổ sung cho thấy điều hướng quay lại sau đăng nhập đã có trên production, nên nhóm 6 lưu đúng bản server thay vì coi là công việc chưa phát hành. Bộ handoff kiến thức và các thay đổi khác ngoài allowlist không tự gộp vào code đã phát hành.

## Dependency của bot đang chạy

Controller và service chat production có phụ thuộc `basjoo_trial.php` và `basjoo_navigation.json`. Chỉ ghi nhận đúng source dependency đọc từ server, kèm service đang chạy; không đưa file cấu hình private, quota thực tế, credential, log hoặc lịch sử chat vào Git. Tên file legacy có chữ trial không phải chỉ dẫn bật thử nghiệm. Không deploy thay đổi provider trong đợt menu này.

## Database

Ghi nhận hai migration additive đã áp dụng ở các đợt trước: xác minh email (2 cột) và receipts của hỗ trợ nhanh (1 bảng). Không chạy lại migration hoặc nhập database khi phát hành menu mới. Không sửa dữ liệu tài chính lịch sử.

## Bảo toàn local

Chọn blob đã phát hành vào index thay vì checkout/ghi đè file đang làm. Những thay đổi source khác và file chưa theo dõi ngoài allowlist được giữ nguyên. Không reset hard, stash, force push, đổi khóa hoặc restart dịch vụ.

Trước push cần kiểm thử bản sao tổng hợp đúng nội dung commit, kiểm tra dependency/secret và xác minh nhánh remote không đi trước. Push theo fast-forward; deployment chỉ thay allowlist điều hướng mới, có backup và kiểm tra sau apply.
