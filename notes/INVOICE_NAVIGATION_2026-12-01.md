# Đơn hàng, lịch sử dịch vụ và ví — 01/12/2026

## Phạm vi đã chốt

Chỉ giữ Đơn hàng trong nhóm Quản lý dịch vụ. Bỏ mục hóa đơn độc lập ở sidebar vì trang Thanh toán đã có lối vào. Trong Thanh toán đổi nhãn thành Lịch sử thanh toán dịch vụ, đặt cạnh Lịch sử chuyển tiền và Biến động số dư.

Đơn hàng theo dõi nội dung mua, thanh toán và cấp dịch vụ. Lịch sử thanh toán dịch vụ đọc `tbl_invoices`; biến động ví đọc `log_balance`. Một khoản mua bằng ví có thể xuất hiện ở cả hai góc nhìn nhưng không cộng thành hai lần tiền; QR trực tiếp không tự tạo biến động ví.

## Thay đổi

- Giữ URL `/customer/invoice` và mã `#INV-...`, không đổi bản ghi cũ, trạng thái thanh toán hoặc công thức tổng.
- Chi tiết đơn của khách có link `/customer/invoice?order=<public_id>`; lọc bằng liên kết invoice trong fulfillment và quyền sở hữu cả đơn lẫn invoice, không đoán theo nội dung mô tả.
- URL sai/đơn của người khác không trả các khoản của đơn đó. Tìm kiếm/phân trang giữ phạm vi đơn. Khi lọc theo đơn, không hiển thị các tổng toàn tài khoản gây hiểu nhầm.
- Sidebar chọn Thanh toán khi vào các trang lịch sử tài chính; giữ chuyển mục AJAX không tải lại toàn trang. Không tạo mục hóa đơn thứ hai.

Runtime: `frontend/layouts/app/header.php`, `frontend/layouts/app/sidebar.php`, `frontend/pages/account/payments.php`, `frontend/pages/account/invoice.php`, `frontend/components/commerce-order.php`, `frontend/public/assets/js/account-navigation.js`.

## Kiểm tra

`tests/checkout-http.php --demo --invoice-nav-only --browser`: 14/14 đạt trên source local. Bao gồm khách phải đăng nhập, chủ sở hữu, SQL/XSS input, liên kết không dựa trên description, giữ bộ lọc, không đổi tiền/đơn và chuyển trang không reload.

Playwright kiểm tra light/dark 320, 390, 768, 1024, 1440px. Ảnh tại `C:/Users/Meow/AppData/Local/Temp/vynx-invoice-menu-20261201/`.

Không migration hoặc đổi payment/SePay/provider. Payload deploy có allowlist 6 file, baseline server và backup/hash kiểm tra riêng. Bằng chứng apply/rollback và commit được ghi trong manifest/verification của đợt tổng hợp, không đưa config, secret hoặc database dump vào Git.
