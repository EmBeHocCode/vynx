# Triển khai phòng riêng, phân quyền và bộ nhớ Meow-AI

Ngày 14/10/2026, Asia/Saigon. Web đã mở lại, không còn maintenance.

## Source đã commit/push

| Thành phần | Commit | Phạm vi |
| --- | --- | --- |
| Vynx | `a6db8b9b88b743dfb4b3980c37b4c3ebaa4d7387` | Phòng riêng/danh tính/CRUD, RBAC, outbox, ca trực, header/sound và tài liệu/tests |
| Meow | `f7dfc954354ba01027c9ae1c316dec2de71daa2d` | API và kho bộ nhớ riêng, owner/revision/allowlist, thu hồi/tombstone và guard proxy |
| Fixture âm thanh | `49d924a4`, `6b5f4470` | Thêm kiểm tra nút sound có sẵn và sửa fixture khởi tạo độc lập; không có thay đổi runtime bổ sung |

Giữ nguyên tiêu đề lịch sử README `2026-10-14: Cải thiện giao diện chat Meow-AI trong cpanel, chỉ local`. Trạng thái local tại mốc đó không thay thế xác nhận deploy này. Không commit các thumbnail đang bị xóa, preview hạ tầng chưa chốt hoặc ghi chú RAM ngoài phạm vi.

## Bảo toàn dữ liệu và triển khai

| Kiểm tra | Kết quả |
| --- | --- |
| Audit Vynx trước cài | 54 file runtime, 0 xung đột source |
| Backup SQL | 144.086 byte; SHA-256 `28dfedaa1558e483597f94cd5bcae5a42b4c117af4cacfb6ff92123e50b61407` |
| Migration | Chỉ tạo `vynx_ai_memory_jobs`; không reset/import schema, không đổi role hoặc tiền |
| Dữ liệu cũ | Mọi row/hash của 51 bảng cũ giữ nguyên trước mở web, gồm 5 tài khoản; bảng mới rỗng |
| Cấu hình Vynx | `config.php`, startup và env riêng giữ nguyên checksum |
| Meow cutover | 7 file runtime và build dashboard từ source runtime hiện hành + patch; persona/env/settings giữ nguyên checksum |
| Worker bộ nhớ | `VynxMeowMemoryWorker`, SYSTEM, mỗi phút, IgnoreNew, giới hạn 2 phút; CLI tối đa 10 job/lượt |
| Kiểm tra sau mở web | 54/54 file khớp, maintenance=false, config không đổi; CLI worker đạt `synced=0, pending=0`, lịch worker Ready/enabled |
| Worker đơn/dịch vụ | Pause trong maintenance rồi bật lại đúng order/expire; remove vốn disabled vẫn disabled |

Backup Vynx/source và báo cáo nằm ngoài webroot: `C:/Sites/VynxCloud-secrets/private-rooms-release-67f1419d3507441e9e3bbe62cdc5d9cd`. Backup Meow: `/var/backups/meow-ai/vynx-memory-20261014-f7dfc954`, root 0700. Không tự restore SQL dump; rollback nếu cần chỉ source/build/proxy đã xác minh.

Kho Meow riêng: `/var/lib/meow-ai/.meow-ai/vynx-private-memory/vynx-private-memory.sqlite`, directory 0700/file 0600. Không mã hóa toàn bộ file. Snapshot bị xóa không phục hồi bằng UI; backup riêng cần được bảo vệ theo chính sách dữ liệu.

## Kiểm thử

- Local: Meow PHP 48/48, ownership HTTP 37/37, RBAC 9/9, finance 78/78, ca trực 8/8, memory Meow 43/43; browser toàn luồng 1/1, header/server metrics 16/16; PHP lint 57/57. Fixture âm thanh kiểm tra cả có/không có nút sound template đã đạt.
- Meow Linux: fixture 52/52, build Next staging đạt, runtime/HTTPS smoke 23/23. Kiểm tra sync/retry/thu hồi/xóa, thiếu key, method sai, scope thiếu, role giả và không mở API quản trị.
- Bridge thật từ Azure: capability bộ nhớ, POST snapshot giả rồi DELETE, RBAC fixture đều đạt; không dùng nội dung/tài khoản khách, không gọi model.
- HTTPS sau mở web: Landing/login/register 200, không lỗi PHP; 4 CSS/JS mới khớp local, 4 API quản trị guest trả 401.

Không test phản hồi model thật trong lượt deploy này. Không bật hỗ trợ AI khách, policy tài chính, executor, provider hoặc cấp Windows/RDP mới. Không sửa ZALO, forum hay source LittleCloud. Quyền room ownership áp dụng cả Admin tối cao; role mới không tự được gán cho tài khoản cũ.
