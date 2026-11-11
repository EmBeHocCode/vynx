# Soát Chú Thích Và Phát Hành 11/11/2026

## Phạm Vi Đã Rà

Sau 5 nhóm đủ 112 file backend, kiểm thêm toàn bộ PHP trong frontend/pages, layouts, components, wrapper cpanel/models/views/libs, script PHP/PowerShell, JavaScript trực tiếp trong assets/js và entrypoint/version do dự án quản lý. Tổng 276 file. Không kiểm kê vendor, JS minified/thư viện, CSS, media, SQL/migration hoặc test như file tính năng runtime cần chú thích.

211 file đã có comment PHP/HTML/JS/PowerShell được giữ nguyên theo yêu cầu. 65 file thiếu được bổ sung tiếng Việt có dấu: component, layout, view diễn đàn/chính sách/quản trị, script phía browser, công cụ vận hành và wrapper đường dẫn cũ. Có comment không đồng nghĩa mọi dòng đã được giải thích hoặc tính năng đã nghiệm thu.

## Kết Quả Kiểm Tra

1. 276 file trong phạm vi không còn file hoàn toàn thiếu comment; 211 file đã có comment không bị sửa trong đợt rà bổ sung.
2. PHP parse tĩnh và so sánh token thực thi/chuỗi/SQL/HTML; JavaScript so AST bỏ vị trí/comment; 4 script PowerShell bổ sung parse hợp lệ và giữ nguyên nội dung ngoài comment.
3. Hai partial HTML thuần có khối PHP chỉ chứa comment, không xuất thêm HTML. Định dạng cuối file gốc được giữ lại. Không đổi chức năng trong đợt bổ sung chú thích này.
4. Fixture không gọi model/provider/DB ứng dụng: PHP direct 82/82, doanh số tháng 31/31, staging chat 17, gateway/facade 28 kiểm tra đạt. VPS health đạt 21 kiểm tra thuần; phần tiếp theo yêu cầu MySQL và tạo DB tạm nên không chạy trong đợt chỉ kiểm chú thích. Không coi suite đó đã đạt toàn bộ.
5. Kiểm tra các link số dòng tại bảng tra cứu, whitespace diff và phần source sắp commit. Không chạy migration, collector, script cài task, dump SQL, gửi mail hoặc tạo giao dịch thật.

## Cách Tra Nhanh

Tìm `VYNX-FEATURE:` rồi keyword: `AI_ADMIN_CHAT`, `AI_SUPPORT_CHAT`, `SERVICE_IDEMPOTENCY`, `VPS_RECONCILIATION`, `DATABASE_TRANSACTION`, `APP_ROUTING`. Bảng chi tiết ở [TRA_CUU_TINH_NANG.md](TRA_CUU_TINH_NANG.md). Wrapper chỉ chuyển tiếp, không được trình bày như nơi chứa nghiệp vụ chính.

## Phạm Vi Commit Và Deploy

Người dùng xác nhận **commit cả source hiện tại, chỉ deploy phần đã kiểm tra**. Commit có thể chứa các thay đổi chức năng/tài liệu đã có trước đợt chú thích; không gọi toàn bộ commit là chỉ thay comment.

Deploy chú thích chỉ áp dụng file production đã tồn tại và có mã thực thi tương đương ứng viên sau khi loại comment; file khác logic, thiếu file hoặc không xác minh được phải bỏ qua và báo rõ. Backup nằm ngoài webroot, đối chiếu hash trước thay thế, rollback file khi lỗi. Không mang config, dữ liệu, dump, secret, tài liệu nội bộ hoặc test ra web public. Không cài migration hoặc restart web/DB chỉ vì cập nhật comment.

Tài liệu này ghi phạm vi và kiểm tra local; không tự là bằng chứng deploy thành công. Kết quả commit/push/deploy được báo riêng khi thao tác hoàn tất.
