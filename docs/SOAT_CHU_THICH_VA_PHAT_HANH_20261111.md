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

## Kết Quả Phát Hành Đã Xác Minh

Source đã commit và push lên `origin/main`: **24dae2f797a4ca476af554f2baa0259ad3965b84**. Đây là snapshot source hiện tại đã được người dùng duyệt, gồm cả thay đổi chức năng/tài liệu có trước công việc comment; không phải commit chỉ thay chú thích.

Rà bổ sung đã thêm **109 mốc VYNX-FEATURE trong 65 file**: 34 frontend PHP, 9 JavaScript, 8 script và 14 wrapper/metadata. 211 file đã có comment không đổi trong đợt rà này. Cả 276 file trong phạm vi hiện có chú thích; không suy rộng sang vendor/CSS/SQL/test.

Release Azure: `vynx-annotations-20261111-24dae2f7`, site `C:/Sites/VynxCloud`.

| Nội dung | Kết quả |
| --- | --- |
| Ứng viên có mốc chú thích | 225 file |
| Đã cài sau so sánh tĩnh tương đương logic | 175 file |
| Bỏ qua, giữ source production | 50 file: 40 khác logic hoặc chưa xác minh tương đương, 10 chưa có trên server |
| Hậu kiểm hash | 175/175 khớp, không mismatch |
| Hậu kiểm PHP trên Azure | 163 file parse hợp lệ, không nạp bootstrap |
| Tạo nhầm file ứng dụng còn thiếu | 0; 10 file thiếu vẫn chưa được tạo |
| Smoke HTTP ẩn danh | `/` 200, `/login` 200, `/model/admin/server-metrics` 401 |
| JS công khai | `service-intents.js` HTTP 200 và có mốc `SERVICE_IDEMPOTENCY` mới |

Trước khi áp dụng đã diễn tập trên source cô lập: 65 file được thay, 160 file không cần đổi. Lỗi giả lập sau 3 lần thay đã rollback đủ 3/3; hậu kiểm toàn bộ 65 file về đúng hash ban đầu. Các lỗi của công cụ đóng gói/thay file được phát hiện và sửa trên fixture trước khi áp dụng production.

Manifest, danh sách chính xác file cài/bỏ qua và bản sao source gốc nằm ngoài webroot tại `C:/Sites/VynxCloud-secrets/vynx-annotations-20261111-24dae2f7/`, gồm `plan.json`, `completed.json`, `backup/`. Không có migration, restart web/database, gọi model/provider hoặc ghi giao dịch thật trong quy trình phát hành. Không đồng bộ trọn commit lên production; 50 file bỏ qua cần đối chiếu và nghiệm thu riêng trước đợt deploy chức năng sau.
