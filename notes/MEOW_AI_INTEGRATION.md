# Kết nối Meow-AI với VynxCloud

## Trạng thái

Bản tích hợp đã triển khai production ngày **13/10/2026, 19:17 (Asia/Saigon)**.
Trang admin: `https://vynxcloud.me/cpanel/meow-ai`; API nội bộ Vynx:
`/model/admin/meow-ai`. Chat admin đã bật; AI hỗ trợ khách ngoài ca mặc định tắt
để chủ shop chủ động bật sau khi kiểm tra. Check-in/Check-out đã có bảng ca trực.
Local XAMPP cũng đã cài migration và cấu hình bridge ngoài source.

Điều chỉnh triển khai production ngày 14/10/2026 (`530c867c`): Check-in/Check-out chuyển tới `/cpanel/home`,
API `GET /model/admin/meow-ai?action=duty` trả trạng thái ca trực gọn. Chat cpanel chỉ
dành cho admin; tài khoản bot không có menu/API tự chat, nhưng logo mở được Landing.
Không xóa lịch sử đã lưu, không tự đổi công tắc AI. Patch source 20 file đã kiểm chứng checksum, database/config không đổi; không chạy migration.

Meow-AI chạy riêng trên AWS. Không cài Node/Bun/model vào VPS Windows 1 GB của
Vynx. Không iframe dashboard bot và không chuyển Vynx sang JWT.

```mermaid
sequenceDiagram
    participant A as Admin Vynx
    participant P as Backend PHP Vynx
    participant D as MariaDB Vynx
    participant M as Meow-AI AWS
    A->>P: Session Vynx + CSRF + nội dung
    P->>P: Quyền admin, ownership, giới hạn
    P->>M: HTTPS GET capabilities + Bearer server-side
    M-->>P: vynx_admin_v1, không executor
    P->>D: Giữ lượt gửi / lưu tin pending
    P->>M: POST api/web-chat, session ngẫu nhiên, context tối thiểu
    M->>M: History riêng, không bộ nhớ chung / LittleCloud executor
    M-->>P: success, sessionId, role, reply
    P->>D: Lưu tin trả lời hoặc trạng thái failed
    P-->>A: JSON không chứa key, render text an toàn
```

## Đã Có

- Bật/tắt bot, thời gian chờ 5–60 giây, giới hạn 100–4.000 ký tự, ưu tiên phản hồi nhanh theo tùy chọn `fast` hiện có của Meow.
- Kiểm tra kết nối có xác thực và kiểm tra capability, không tốn lượt gọi model.
- Tạo, đổi tên bằng Enter, chọn và lưu trữ hội thoại. Tối đa 50 hội thoại mở mỗi admin. Không hard-delete dữ liệu.
- Hội thoại/tin nhắn lưu trong MariaDB theo `owner_id`; không phụ thuộc localStorage. Logout/login lại cùng tài khoản vẫn đọc được nếu dữ liệu còn nguyên.
- Thời gian lấy từ database server, frontend hiển thị theo múi giờ trình duyệt. Trạng thái `pending`, `sent`, `failed`.
- Tối đa 10 tin/phút/tài khoản, tính cả lượt đã gửi nhưng bot lỗi; khóa account khi giữ lượt. Một hội thoại chỉ có một lượt đang xử lý trong 90 giây.
- Session Meow do PHP sinh: `vynx-admin-<32 ký tự hex>`. Trình duyệt không chọn actor, role, integration, permissions hoặc gửi cookie admin Meow.
- Vùng hội thoại/tin nhắn cuộn riêng. Theme dùng CSS/layout Vynx hiện có. Tin AI dùng `textContent`, không chạy HTML/JavaScript AI trả về.

## Phạm Vi Và Giới Hạn

- Chat AI khách đã được tích hợp và deploy vào widget hỗ trợ cũ theo ca trực, nhưng công tắc hỗ trợ ngoài ca production/local còn tắt.
- Không đọc dữ liệu đơn hàng/ví/ticket/VPS/catalog thật. Context hiện chỉ có tên shop, vị trí dashboard, `chat_only`, `live_data_available=false`.
- Không thực thi thao tác webshop. Bot không thể nạp ví, xóa user, đổi đơn, chạy SQL hay restart VPS trong chế độ tích hợp này.
- Không đọc/ghi bộ nhớ dài hạn chung của Meow để tránh lẫn các tài khoản; vẫn giữ history theo từng session. `fast` dùng đường Groq hiện có, không cam kết nhớ history giống đường Gemini.
- UI hiện lấy 100 tin gần nhất; chưa có tải các tin cũ hơn, khôi phục hội thoại lưu trữ, audit nghiệp vụ hay export.
- Đã có HTTPS/allowlist và test provider thật từ VPS Vynx. Chưa tự thao tác UI bằng phiên admin production; công cụ browser không có token. Chưa stress-test production.

## Cấu Hình Server

Secret chỉ nằm trong biến môi trường của **tiến trình PHP**, không nhập vào
trang admin, không đưa lên frontend/Git. App không tự đọc file `.env`.

Production nạp `C:/Sites/VynxCloud-secrets/meow-env.cmd` từ `run-vynx.cmd`;
file secret có ACL riêng ngoài webroot. Local XAMPP nạp server env trong
`C:/xampp/apache/conf/extra/vynx-meow-bridge.conf`, chỉ áp dụng cho thư mục Vynx.
Các file chứa key không commit. Không đổi `config.php` hay credential database.

```text
VYNX_MEOW_API_URL=https://ai.vynxcloud.me/api/web-chat
VYNX_MEOW_API_KEY=<API_KEY-backend-Meow>
```

`http://3.25.155.199:8083/...` bị từ chối vì HTTP public không an toàn.
HTTP loopback chỉ được dùng cho kiểm thử local. Không tắt kiểm tra certificate,
không tự follow redirect. Dashboard AWS 8083 hiện chỉ allow IP người dùng;
không suy ra VPS Azure có thể truy cập từ đó.

Endpoint Meow phải có phiên bản hỗ trợ `integration=vynx_admin_v1`, `vynx_support_v1` và
`GET /api/web-chat/capabilities`. PHP kiểm tra capability trước mỗi lượt gửi,
không fallback sang chế độ bot cũ nếu thiếu hỗ trợ.

API key là credential server-to-server có quyền rộng ở bot hiện tại. Khi cấu
hình production cần giới hạn bridge qua proxy/network tới host Vynx, không
công khai toàn bộ API `/api/env`, `/api/settings` hoặc dashboard quản trị.

## Database Và Triển Khai

### Ca Trực Và Chat Khách

Theo lựa chọn chủ dự án, khách không có tab AI riêng. Check-in/check-out là
thao tác **vào/ra ca toàn shop**, không phải mở/đóng một cuộc chat:

1. Người có quyền admin Vynx bấm Check-in trong `/cpanel/home`: khung hỗ trợ hiện “Đội ngũ Vynx hỗ trợ”; AI không trả lời khách mới.
2. Admin bấm Check-out: nếu vẫn còn admin khác check-in, vẫn là người thật. Khi không còn ai trực và hai cờ Meow-AI/AI hỗ trợ ngoài ca đều bật, AI nhận câu hỏi mới.
3. Tin khách gửi vẫn lưu vào ticket/reply và gửi thông báo theo luồng cũ. Sau đó widget gọi `ai_reply` với ID tin đã gửi; backend tự kiểm tra visit/session/guest token/CSRF và ca trực, không tin actor từ browser.
4. Nếu check-in khi bot đang nghĩ, tin mới đã tới, ticket đóng hoặc khách kết thúc/xóa chat, backend không chèn câu trả lời AI cũ. Nếu bot lỗi, tin khách vẫn còn để nhân viên xử lý; không tự gọi model lại.
5. AI hiển thị danh tính từ Hồ sơ bot Vynx, nhãn “Meow-AI hỗ trợ” khi AI và mapping hợp lệ, không giả danh nhân viên. Khi khách kết thúc/rời trang, cơ chế visit/tombstone/xóa ticket cũ được giữ.

Đợt này chỉ sử dụng quyền `level=admin` có sẵn của Vynx, không tự cấp quyền
admin cho tài khoản nhân viên. Nếu cần role nhân viên hỗ trợ riêng, phải thêm
quyền hạn có kiểm soát ở phase sau. Không tự check-in khi đăng nhập, không tự
check-out khi logout/đóng tab; ca trực được lưu server. Chưa có lịch giờ hành
chính tự động hoặc chấm công lương. Nếu quên check-out, trạng thái trực còn.

`vynx_support_v1` dùng role staff, namespace ngẫu nhiên theo visit; không
history SQLite, memory chung hoặc LittleCloud executor. PHP chỉ truyền tối đa
12 tin gần nhất (mỗi tin 500 ký tự), không tự gửi email/tên liên hệ/user_id/số dư.
Nội dung người dùng chủ động nhập vẫn có thể chứa thông tin cá nhân; cần chính
sách bảo mật/thông báo phù hợp trước khi bật AI production. Bot nhận context
history từ Vynx, không đọc các cuộc chat admin. Giới hạn toàn shop 30 lượt AI/phút.

Migration ca trực: `backend/migrations/20261013_support_ai_duty.sql`: dispatch
revision, trạng thái từng admin, log vào/ra ca và job theo tin nguồn. Không tự
chạy. Job/ticket bị xóa theo luồng kết thúc chat cũ; log ca trực được giữ.

Migration mới: `backend/migrations/20261013_meow_admin_chat.sql`, chỉ tạo hai
bảng `vynx_ai_conversations`, `vynx_ai_messages`. Không tự chạy ở bootstrap.
Chạy hai lần đã được kiểm tra trên DB tạm. Không import schema/dump cũ đè DB thật.

Trước production cần chủ dự án xác nhận deploy; audit đúng source, backup ngoài
webroot, kiểm tra schema hiện hữu, áp dụng migration mới có kiểm soát, thiết lập
env trong môi trường khởi động PHP và HTTPS/allowlist cho bridge. Giữ bot tắt
cho tới khi kiểm tra kết nối thành công từ chính VPS Windows.

Nếu timeout, ứng dụng không tự retry. Meow có thể đã xử lý/lưu history ở AWS
nhưng PHP chưa nhận được phản hồi; tin local là `failed`. Phải kiểm tra history
trước khi gửi lại, chưa có cơ chế idempotency liên máy.

Rollback: tắt Meow trong cài đặt, trả source về bản đã backup; giữ hai bảng và
history để không mất hội thoại. Không xóa bảng hoặc bộ nhớ remote tự động.

## Kết Quả Local

### Xác Nhận Triển Khai 13/10/2026

- Runtime Meow `6ac1900`, Vynx `73cefd4c` đã push trước deploy. Đã có backup riêng ngoài webroot và backup bộ nhớ/env Meow; ZALO không thay đổi.
- HTTPS `ai.vynxcloud.me` xác thực capability và chặn giả nâng quyền chat khách. Hai lượt test model thật từ VPS Vynx trả đúng manager/staff qua `meow-ai-groq-fallback`; không suy ra Gemini đang khỏe.
- Azure kiểm tra độc lập: source/checksum config khớp, PHP task Running, startup nạp bridge env, đủ sáu bảng, dispatch một dòng, backup tồn tại và trạng thái DEPLOYMENT_OK.
- Chat admin bật, hỗ trợ khách ngoài ca tắt trên production/local. Chưa tự test UI trong phiên admin thật vì công cụ browser thiếu token; các test UI bên dưới là fixture, không thay thế nghiệm thu production.

- Meow policy/auth/API với model và DB giả: 15/15 pass, bundle backend chat build thành công. Bộ test fixture này không gọi provider thật; kết quả model thật được ghi riêng ở phần triển khai phía trên.
- PHP validation/security unit: 19/19 pass.
- Admin HTTP/Playwright: 27/27 pass; ảnh sáng/tối 1440, 768, 390, 320px, scroll nội bộ, đổi tên Enter, reload/history, lưu trữ, bật/tắt, check-in/out, XSS.
- Support AI HTTP/Playwright: 22/22 pass; đúng khung chat desktop/mobile, guest/session/CSRF, nhiều admin, check-in/end khi đang chờ, lỗi bot không mất tin.
- Widget JS regression 19/19; admin forum/menu và console routes pass. Không coi các fixture này là chứng nhận tải production, TLS, dữ liệu thật hay AI provider.
- Support HTTP regression sau ca trực: 65/65 pass, gồm kiểm tra race reply/end, không xóa nhầm ticket Console hoặc thông báo forum.

## Kiểm Thử Local

```powershell
rtk proxy C:\xampp\php\php.exe tests/meow-ai.php
rtk proxy C:\xampp\php\php.exe tests/checkout-http.php --demo --meow-only
rtk proxy C:\xampp\php\php.exe tests/support-chat-http.php
rtk proxy C:\xampp\php\php.exe tests/support-chat-http.php --ai-only --ai-browser
rtk proxy C:\xampp\php\php.exe tests/admin-forum.php
```

Test HTTP tạo DB tên ngẫu nhiên `vynx_test_http_*`, cấu hình/session riêng và
Meow giả loopback; dọn đúng DB/thư mục tạm sau khi kết thúc. Không đọc config
DB production để lấy credential. Dùng `--browser` cùng biến
`VYNX_TEST_NODE`, `VYNX_TEST_PLAYWRIGHT` để chạy Playwright Edge. Ảnh QA nằm
trong thư mục tạm `vynx-meow-ai-browser`, ngoài repo.
