# Landing: nghiệm thu tích hợp local — 24/10/2026

## Phạm vi

Chỉ frontend landing, helper âm thanh và ghi chép QA. Giữ cơ chế đăng nhập/session hiện có: `index.php` nạp bootstrap thật, xác định tài khoản từ `$user` và `$data_user`; header render avatar/frame/tên cùng liên kết profile, Console và đăng xuất. Không giả đăng nhập bằng localStorage, không sửa CAPTCHA hoặc backend.

## Mở bản local thật

Preview: `http://127.0.0.1:8086/`. DocumentRoot là repo Vynx, sử dụng PHP, config DB local và `.htaccess` hiện có.

```powershell
& 'C:\xampp\apache\bin\httpd.exe' -f 'C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration/httpd-local.conf'
```

Cấu hình preview nằm ngoài Git, chỉ nghe loopback, không thay XAMPP toàn cục. Nếu port đã có listener của preview thì không chạy thêm. Nếu chạy foreground, Ctrl+C dừng riêng tiến trình đó; không dừng tất cả Apache vì có thể ảnh hưởng website local khác.

## Bằng chứng

Thư mục QA ngoài repo: `C:/Users/Meow/.codex/visualizations/2026/10/24/vynx-local-integration`.

| Bài kiểm tra | Kết quả | Giới hạn |
| --- | --- | --- |
| `real-local-qa.json` | PASS: 11 nhóm kiểm tra, 17 route HTTP 200; responsive 320/390/768/1024/1440 px, menu, theme, mute, tabs, FAQ, links và form login | HTTP 200 không chứng minh mọi chức năng nghiệp vụ; không gửi chat, thanh toán hoặc cấp phát |
| `navigation-qa.json` | PASS: CTA, catalog/API + margin, package ID 14/15/16, trang chọn gói và login; intro 3.693,4 ms quan sát, cấu hình 3.600 ms | Không mua dịch vụ hoặc đăng nhập bằng automation |
| `ui-contract-qa.json` | PASS: header authenticated với tên dài ở 8 độ rộng, dropdown/Escape/focus, CTA dịch vụ; giá thiếu/invalid, zero và API rỗng | Template synthetic, không phải session/login thật |
| PHP/JS syntax, `git diff --check` | PASS | Không thay thế nghiệm thu server |

Ảnh `real-local-1440.png`, `real-local-390.png` là ứng dụng thật ở trạng thái chưa đăng nhập. Ảnh `synthetic-auth-menu-*` chỉ là kiểm tra UI tổng hợp, không dùng làm bằng chứng đăng nhập thật.

## Giới hạn phải giữ rõ

1. Login/logout E2E: NOT VERIFIED vì CAPTCHA local, theo xác nhận chủ dự án. Không bypass hoặc tắt CAPTCHA để lấy PASS.
2. Subfolder `/vynx_v1.1.0/login` không phải môi trường nghiệm thu auth hợp lệ do bootstrap/root-relative URL hiện có. Dùng preview root ở trên; không refactor auth ngoài phạm vi.
3. Production có source mới hơn local ở chat/DEMO/account; cần đối chiếu source trên server trước khi thay bất kỳ file dùng chung nào. Không đồng bộ đè toàn bộ repo, backend, config hoặc database.
4. Chưa chạy giao dịch thật, OAuth, provisioning, AI/chat E2E hoặc đo Lighthouse/CWV.

## Commit và deploy

Được chủ dự án yêu cầu ngày 24/10/2026. Phạm vi là bundle landing V2, helper âm thanh và notes liên quan. Loại trừ config, SQL export, fixtures, log runtime và credentials.

Đã khôi phục GitHub/Azure, ghép lên remote main `c53f03c9` trong worktree phát hành riêng. Sáu file server đã so SHA256 khớp baseline; không force-push hoặc ghi đè backend mới. Kiểm thử release: `tests/landing-v2.php` 28/28, `tests/ui-sounds.cjs` 5 nhóm, `release-qa.json` PASS tại 8 độ rộng, không lỗi JS; bổ sung kiểm tra duy nhất một nút âm thanh và click đổi mute đúng một lần.

Đã deploy runtime commit `b2917d25f50038427f717b48e66f015a19595006` lên `https://vynxcloud.me/` bằng Azure Run Command: 17/17 file khớp SHA256, 5 PHP lint đạt, 132 file nguồn được bảo vệ giữ nguyên hash; backup riêng ngoài webroot. Server HTTP root/login đều 200, public browser smoke đạt. Chi tiết và rollback tại `LANDING_DEPLOYMENT_2026-10-24.md`. Không đổi cấu hình, DB, auth, CAPTCHA hoặc tích hợp bên ngoài. Login thật sau triển khai vẫn cần chủ dự án xác nhận qua CAPTCHA production.
