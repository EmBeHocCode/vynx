# Landing: bàn giao triển khai 24/10/2026

## Bản phát hành

- Website: https://vynxcloud.me/
- Runtime: `b2917d25f50038427f717b48e66f015a19595006`, ghép trên main `c53f03c95f563f8bb4997acf9d5694e9b28000d1`.
- Commit local gốc: `5c28a6d7`; giữ nguyên worktree gốc và thư mục `sql-export/`. Worktree phát hành riêng dùng nhánh `codex/landing-release`; không reset/rebase hoặc ghi đè source local mới.
- Deploy chọn lọc qua Azure Run Command; không có Git checkout trên website server. Không thay auth/backend/database, cấu hình, CAPTCHA, webhook, cron, provider hoặc runtime Meow-AI. Không cần restart service hoặc migration.

## Phạm vi runtime: 17 file

| Nhóm | File (tương đối root repo) |
|---|---|
| Layout | `frontend/layouts/landing/header.php`, `footer.php` cùng thư mục |
| Nội dung | `frontend/pages/landing/index.php`, `plan-data.php`, `sections-v2.php` |
| CSS | `frontend/public/assets/css/landing-v2.css` |
| JS | `frontend/public/assets/js/landing.js`, `landing-v2.js`, `landing-entrance.js`, `ui-sounds.js` |
| Ảnh | `frontend/public/assets/images/landing/automation-nodes.webp`, `console-live.webp`, `console-management-demo.webp`, `hero-ambient.svg`, `hosting-live.webp`, `lighting-overlay.svg`, `server-racks.webp` |

Notes/tests không được copy lên webroot. Gói ZIP chỉ chứa frontend, không có config, SQL, credentials hoặc fixtures.

## Bằng chứng thực thi

| Kiểm tra | Kết quả và giới hạn |
|---|---|
| Unit/static local | `tests/landing-v2.php` 28/28; `tests/ui-sounds.cjs` 5 nhóm; 5 PHP lint và 4 JS syntax PASS |
| Browser template tổng hợp | PASS tại 1440, 1180, 1100, 1080, 1024, 768, 390, 320 px: account/avatar/tên dài/menu, nested Escape, một nút sound, giá thiếu/âm/zero, bot không tự chat. Không phải login thật |
| ZIP | 17/17 hash khớp Git blob. Tắt đổi CRLF khi archive; SHA256 toàn ZIP được xác nhận khi nhận trên server |
| Staging server | `STAGING_PASS`, 17 file; tất cả file sắp ghi đè khớp baseline; PHP 8.2 server lint 5/5 |
| Cài đặt | `DEPLOY_PASS`, 17 file khớp manifest; 132 file protected (config, entrypoint, backend, components, support-chat) giữ nguyên hash |
| HTTP server | Root và login trả 200, root có marker landing V2/entrance |
| Browser production | Desktop 1280/mobile 390: không overflow/ảnh lỗi; không log JavaScript error. Header/menu, tab ứng dụng, FAQ hoạt động; chat hiện form tên/email nhưng không submit |
| Catalog production | Giữ giá 39.000/78.000/156.000đ và ID 900001/900002/900003; gói đầu mở đúng VPS Basic, không thanh toán |
| Login production | Form đăng nhập, reCAPTCHA và link Google hiện đúng; không đăng nhập thay chủ dự án, không bypass CAPTCHA |

Artifact trên máy thực hiện: `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/`. Các file bằng chứng gồm `release-qa.json`, `release-manifest.json`, `production-landing-desktop.jpg`, `production-landing-390.jpg`. Ảnh `release-synthetic-account-*` là fixture, không phải tài khoản thật.

## Backup và rollback

Backup đã kiểm tra hash nằm ngoài webroot: `C:/Sites/VynxCloud-secrets/landing-b2917d25`, ACL chỉ SYSTEM/Administrators. Gồm file frontend cũ đã tồn tại và `manifest.json` ghi file cũ/mới; không sao chép DB hoặc credentials.

Nếu cần rollback, dùng quyền vận hành đã được duyệt: đối chiếu manifest/bản đang chạy, sao chép lại đúng các file có `baseline` từ backup sang `C:/Sites/VynxCloud`, kiểm tra SHA256 baseline và HTTP root/login. File mới có thể để nguyên ở trạng thái không được template cũ tham chiếu; không xóa dữ liệu hoặc restore DB. Script deploy tự phục hồi các file cũ đã thay nếu hash/protected/HTTP smoke thất bại; lần này không cần kích hoạt rollback.

## Giới hạn nghiệm thu

Header vẫn lấy tài khoản từ session/backend cũ; UI account đã qua test tổng hợp. Login/logout E2E và avatar/tên tài khoản sau CAPTCHA production vẫn chờ chủ dự án kiểm tra. Không có kết quả mới cho OAuth thực, AI reply, giao dịch, webhook hoặc provision máy thật; không được suy diễn các luồng đó đã được test bởi lần deploy giao diện này.
