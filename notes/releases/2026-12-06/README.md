# Công bố source và UI Affiliate - 06/12/2026

## Phạm vi

Nhánh phát hành được tạo từ `origin/main` tại `7fcd9695`, không từ working tree cũ đang có nhiều thay đổi. Đối chiếu chỉ đọc 391 file mã ứng dụng trên Azure: backend, page/component/layout, JS/CSS tùy biến và hai file route. Đây không phải manifest toàn VPS hoặc bản sao database.

66 đường dẫn khác nội dung hoặc chưa có trên `main` đã được lấy từ source đang chạy, kiểm SHA256 lúc nhận và kiểm lại source sau khi nhận. Không lấy config riêng, session, chat, log, tài khoản, upload khách, database hay dữ liệu tiền. `.gitattributes` chỉ giữ byte của các đường dẫn nhập vào và trang Affiliate, để Windows không tự đổi xuống dòng làm sai hash.

Các nhóm công bố gồm khóa đăng nhập/IP/timeout, ticket/xưng hô/link tin nhắn, tìm kiếm/lịch sử quản trị/catalog, lưu ý QR và sửa Orders/email. Các file đã có trong năm commit mới hơn trên GitHub được giữ nguyên; không ghi đè bằng bản checkout ngày 01/12.

## Phần deploy mới

Chỉ `frontend/pages/account/affiliate.php`: bỏ các ô gradient, dùng nền trung tính, giữ số dư/tiêu đề/nút chính rõ ràng, chỉnh bố cục mobile và phản hồi sao chép. Vẫn hiển thị chính sách ngay, giữ endpoint/POST/CSRF và truy vấn theo chủ tài khoản. Không thay cách chuyển hoa hồng.

**Đã deploy và xác minh ngày 06/12/2026:** preflight ghi ứng dụng 0 file, apply đúng 1 file và verify đều đạt. GitHub `main` tại `28600765` chứa source được dùng cho lần deploy UI; file Affiliate cài trên server khớp SHA256 `f319bfb6439d4f40b53e7d55b74be80b4d386eb0bfdb9d8af0394d22242e7da6`. Backup riêng đã lưu. Guide manifest và PID/thời điểm tạo của tiến trình web/Caddy/database giữ nguyên; không restart dịch vụ.

Kiểm tra công khai sau deploy: trang chủ/login 200 và giữ bốn header HTML; CSS/JS 200 đúng MIME; Affiliate khi chưa đăng nhập vẫn dẫn về login. **Chưa nghiệm thu trang Affiliate bằng phiên khách thật**, không bấm chuyển hoa hồng hoặc tạo giao dịch thật. [Biên nhận đã lược bỏ thông tin riêng](deployment.json) chỉ áp dụng cho file UI này.

Công bố source không tự chứng minh toàn website đã chạy một commit. Không deploy lại 66 file vừa đồng bộ, chạy lại migration, bật worker/cờ AI, đổi webhook/SMTP hoặc tác động lịch sử tiền.

## Kiểm thử của lần công bố

| Nhóm | Kết quả | Giới hạn |
| --- | --- | --- |
| Khóa đăng nhập | 146 kiểm tra helper đạt; 23 kiểm tra observer thực tế với DB giả đạt | Không tạo tài khoản hoặc đăng nhập production |
| Phiên/OAuth/quyền | Auth 37; OAuth/email 14; RBAC 9; quản lý tài khoản 12 đạt | Mô phỏng/kiểm source; không Google/TOTP thật |
| IP và HTTP legacy | 72 kiểm tra đạt | cURL giả, không mạng |
| SePay và TLS | 18 kiểm tra chữ ký/identity; 10 kiểm tra TLS đạt | Không gọi SePay/ngân hàng/provider |
| Catalog công khai | 103 kiểm tra cô lập đạt | Không DB/provider thật |
| Cấu hình và AI hiện có | Site settings 42; Meow-AI 48 đạt | Dữ liệu và adapter giả; không model |
| Affiliate UI | 133 kiểm tra đạt, sáng/tối, 1440/1024/768/390/320px, tương phản chữ tối thiểu 4,5:1 | View thực với dữ liệu giả, shell giản lược; không chuyển tiền thật |
| Orders CSS/email display | 15 kiểm tra portable đạt, gồm tái hiện CSS lỗi cũ và điều hướng lặp | Không có phiên khách production; không chứng minh thư tới Inbox |
| Lưu ý QR | 129 kiểm tra đạt cho nạp ví/thanh toán/đặt trước | QR và trạng thái giả; không nhận tiền |

Các số có phần kiểm tra chồng lấp, không cộng lại thành tỷ lệ hoàn thành toàn hệ thống. PHP local 8.2.12 khác PHP production 8.2.34. Kiểm cú pháp không thực thi bootstrap. Bộ Orders ban đầu có lỗi trong fixture tự đặt mọi liên kết thành block, che triệu chứng cần tái hiện; đã bỏ CSS fixture sai và chạy lại đạt, không đổi runtime để làm test xanh.

Các test HTTP/database rộng và nghiệm thu Google/TOTP/thanh toán/chat production không chạy lại trong lượt công bố này. Báo cáo bảo mật ngày 05/12 được giữ dưới dạng bằng chứng lịch sử có giới hạn, không gắn lại nhãn kiểm thử hiện tại.

## Những phần không được coi là hoàn tất

1. Affiliate legacy chưa chuyển ví nguyên tử: giả lập lỗi trừ hoa hồng hoặc lưu sổ cho thấy có rủi ro cộng ví nhưng không đồng bộ/audit. Chưa sửa backend tiền, không đối soát hoặc cộng lại tiền cũ. Chính sách hiện theo nạp ví, không hứa hoa hồng QR mua dịch vụ trực tiếp.
2. SMTP chấp nhận thư không chứng minh khách nhận thư. Bản sửa hiển thị email Cloudflare không phải bản sửa khả năng vào Inbox.
3. Worker ticket AI chuyên sâu mới chưa được bật trong đợt này. Mã private/backend bot ở repository riêng và các biên bản riêng; không chép config/ledger/secret của chúng vào Git.
4. WIP tại thư mục làm việc cũ được giữ nguyên: route nháp `.htaccess`/`scripts/windows-php-router.php`, nhánh monitor `commerce_worker_health`, test đi cùng và bộ tài liệu candidate bot ngày 30/11 không bị trộn vào source đang chạy. Route nháp có thể trỏ tới file chưa có hoặc bỏ search đang có; không phát hành chỉ vì nằm trong working tree.
5. Không khẳng định toàn bộ source, dependency, private assets hoặc schema/flags hiện tại đã đồng nhất. Manifest chỉ nêu phạm vi đối chiếu và các file nhập từ source thực tế.

## Rollback UI

Trước thay trang Affiliate: kiểm đúng hash trước/sau, source không phải reparse, backup riêng có ACL hạn chế và kiểm guide manifest không đổi. Thay file nguyên tử, lint bằng PHP server và kiểm hash sau. Khi cần rollback, chỉ khôi phục file này từ backup đã kiểm hash nếu source hiện tại vẫn đúng candidate; gặp writer lạ thì dừng, không ghi đè.

Không rollback database, gỡ cột khóa đăng nhập hoặc phục hồi controller cũ tự banned tài khoản. Không dùng `git reset --hard`, copy toàn repo hay restart dịch vụ để triển khai UI.
