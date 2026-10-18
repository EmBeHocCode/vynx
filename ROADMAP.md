# Vynx — Implementation Roadmap

> Kế hoạch kỹ thuật cho các phần còn thiếu, cần điều chỉnh và cần cải tiến.
>
> Baseline: commit `eaa5ca1` — 2026-09-12  
> Trạng thái: kế hoạch, chưa đồng nghĩa với chức năng đã được triển khai.

## 1. Mục tiêu

Đưa Vynx từ một source webshop nhiều chức năng thành hệ thống Cloud SaaS ổn định hơn, ưu tiên theo thứ tự:

1. An toàn tài khoản và dữ liệu.
2. Chính xác tuyệt đối ở ví, thanh toán và đơn hàng.
3. Giữ các chức năng hiện tại hoạt động ổn định trên desktop/mobile.
4. Cải tiến kiến trúc theo từng module, không rewrite toàn dự án.
5. Bổ sung AI Support có guardrail và dữ liệu thật.

## 2. Nguyên tắc bắt buộc

- Preserve functionality trước khi làm đẹp hoặc thêm tính năng.
- Giữ nguyên URL, API contract, session, dữ liệu và business logic đang hoạt động nếu chưa có lý do sửa.
- Không đưa secret, API key, password, token hoặc dữ liệu người dùng thật lên Git.
- Thay đổi database phải có migration; dữ liệu demo phải nằm trong seed riêng.
- Mỗi task chỉ hoàn thành khi có kiểm tra syntax, route, quyền truy cập và regression liên quan.

## 3. Trạng thái hiện tại

### Đã có

- Landing page riêng, console khách hàng và dashboard admin.
- Light/Dark mode đồng bộ, font Public Sans và nhận diện Vynx.
- VPS, Hosting, Cronjob, ví/nạp tiền, hóa đơn, affiliate và ticket.
- Avatar upload/crop, avatar frame động, 2FA và Google login.
- Forum dùng database: bài viết, comment/reply, reaction, chat admin, notification và online presence.

### Cần xác minh lại

- Dark mode toàn bộ dashboard admin, đặc biệt table, select, modal, dropdown và menu con.
- Cursor skin trên toàn bộ list, option, button, link và vùng dùng cursor tùy chỉnh.
- Responsive avatar/frame editor và các form admin trên màn hình 320–430px.
- Theme đồng bộ khi chuyển giữa landing, console, auth và admin.
- Các luồng provider thật chưa được chạy end-to-end vì có tác động tiền và dịch vụ.

## 4. Tổng quan ưu tiên

| Mức | Workstream | Kết quả cần đạt | Ước tính một developer |
|---|---|---|---:|
| P0 | Security, Authentication & Policies | Tài khoản, session, TLS, endpoint và chấp thuận chính sách an toàn | 7 ngày |
| P1 | Money & Order Integrity | Ví, callback và order không sai lệch hoặc xử lý trùng | 6 ngày |
| P2 | Stability, UI QA & Tests | Route sạch, UI ổn định, có regression test | 5 ngày |
| P3 | Architecture & Operations | Module rõ ràng, log/cron/health/backup vận hành được | 8 ngày |
| P4 | AI Customer Support | Bot read-only dùng dữ liệu thật và chuyển tiếp admin | 11 ngày |

Tổng dự kiến: **37 ngày làm việc**. P0 và P1 là điều kiện trước khi phát hành AI cho người dùng thật.

---

## P0 — Security & Authentication

### SEC-01 — Migrate mật khẩu SHA-1

**Cần làm**

- Đăng ký và đổi/reset mật khẩu dùng `password_hash(..., PASSWORD_DEFAULT)`.
- Login nhận cả hash mới và SHA-1 legacy trong giai đoạn chuyển đổi.
- Khi user legacy đăng nhập đúng, rehash và cập nhật ngay trong cùng request.
- Không ghi mật khẩu thô hoặc hash vào log.

**Hoàn thành khi**

- User cũ đăng nhập được và hash tự đổi sang định dạng mới.
- User mới, reset password và Google user không còn sinh SHA-1.
- Sai mật khẩu không làm lộ user có tồn tại hay không.

### SEC-02 — Session và remember-me

**Cần làm**

- `session_regenerate_id(true)` sau login, xác minh 2FA và thay đổi quyền.
- Cookie bật `HttpOnly`, `SameSite=Lax/Strict`, `Secure` khi HTTPS.
- Remember token chỉ lưu hash trong database, hỗ trợ revoke và expiry.
- Logout thu hồi session và remember token hiện tại.

**Hoàn thành khi**

- Session ID trước và sau login khác nhau.
- Token lấy từ database không thể dùng trực tiếp làm cookie đăng nhập.
- Logout hoặc khóa user làm token hết hiệu lực.

### SEC-03 — TLS và production error handling

**Cần làm**

- Bật `CURLOPT_SSL_VERIFYPEER` và `CURLOPT_SSL_VERIFYHOST` cho VPS, Hosting và Agency API.
- Xóa SSL context tắt `verify_peer` khỏi luồng production.
- `display_errors=0` trên production; lỗi được ghi vào file log ngoài public web root.
- Phân biệt timeout, HTTP error, invalid JSON và provider business error.

**Hoàn thành khi**

- Certificate sai/hết hạn bị từ chối.
- UI nhận thông báo an toàn, không thấy stack trace, path hoặc secret.

### SEC-04 — Endpoint protection

**Cần làm**

- Rate limit login, register, forgot password, 2FA và callback nhạy cảm.
- Cron endpoint dùng secret header hoặc chỉ chạy qua CLI/network allowlist.
- Callback xác minh chữ ký bằng `hash_equals` và kiểm timestamp nếu provider hỗ trợ.
- Chuẩn hóa CSRF bằng một helper/middleware dùng `hash_equals`.

**Hoàn thành khi**

- Gọi cron trực tiếp không có credential bị từ chối.
- Replay callback không tạo giao dịch mới.
- Auth brute-force nhận HTTP 429 hoặc cooldown rõ ràng.

### SEC-05 — Query và authorization audit

**Cần làm**

- Thống kê và chuyển dần raw SQL có input sang prepared statements.
- Mọi VPS/Hosting/Cronjob/Ticket query phải kèm `user_id` của session.
- Admin controller kiểm quyền phía backend, không chỉ ẩn menu ở frontend.
- Escape output theo context HTML, attribute, URL và JavaScript.

**Hoàn thành khi**

- User A không đọc/sửa/xóa tài nguyên của user B bằng cách đổi ID.
- Không còn raw query nhận trực tiếp dữ liệu từ GET/POST ở luồng trọng yếu.

### SEC-06 — Chính sách website và bằng chứng chấp thuận

Vynx đang thiếu bộ chính sách riêng và cơ chế chứng minh user đã đọc/chấp thuận điều khoản nào tại thời điểm đăng ký hoặc đặt hàng. Đây là blocker trước khi mở bán thật, không chỉ là phần nội dung footer.

**Bộ chính sách cần có**

| Trang | Nội dung tối thiểu |
|---|---|
| Điều khoản sử dụng | Tài khoản, quyền/nghĩa vụ, hành vi cấm, giới hạn trách nhiệm và chấm dứt sử dụng |
| Chính sách bảo mật | Dữ liệu thu thập, mục đích, thời hạn, bên nhận dữ liệu, quyền của người dùng và đầu mối liên hệ |
| Thanh toán, hủy và hoàn tiền | Phương thức thanh toán, thời điểm ghi nhận, điều kiện hủy/hoàn, thời gian xử lý và ngoại lệ |
| Chính sách dịch vụ/AUP | Reseller dependency, provisioning, gia hạn, tạm ngưng, retention, restore, xóa và acceptable use |
| SLA và hỗ trợ | Kênh tiếp nhận, giờ làm việc, phân mức sự cố, thời gian phản hồi và quy trình khiếu nại |

**Cơ chế giao diện**

- Footer landing/auth/console luôn có link tới phiên bản chính sách đang hiệu lực.
- Đăng ký có checkbox bắt buộc chấp thuận Điều khoản và xác nhận đã đọc Chính sách bảo mật.
- Checkout hiển thị tổng giá, chu kỳ, chính sách dịch vụ/hủy-hoàn và checkbox xác nhận trước khi tạo order.
- Marketing consent phải là checkbox tùy chọn riêng, không gộp với điều khoản bắt buộc.
- User có thể mở, lưu hoặc in nội dung chính sách trước và sau giao dịch.

**Versioning và database**

```text
legal_documents
  id, document_type, version, title, content, status,
  effective_at, published_at, created_at, updated_at

legal_acceptances
  id, user_id, document_id, context, order_id,
  accepted_at, ip_address, user_agent
```

- Unique acceptance theo `user_id + document_id + context + order_id` khi phù hợp.
- Order lưu snapshot các version chính sách đã chấp thuận để chính sách mới không làm thay đổi hồi tố giao dịch cũ.
- Không chỉ lưu một cột `accepted_terms = 1`; phải biết user đã đồng ý document/version nào và lúc nào.
- IP/user-agent là dữ liệu cá nhân: chỉ lưu khi có mục đích rõ ràng, công bố trong Privacy Policy và có retention phù hợp.
- Khi thay đổi điều khoản trọng yếu, phát hành version mới và yêu cầu chấp thuận lại ở đúng ngữ cảnh.

**Nguyên tắc riêng cho reseller**

- Nêu rõ Vynx cung cấp/bán lại dịch vụ dựa trên hạ tầng của nhà cung cấp thứ ba.
- Grace period, retention, restore, uptime và refund không được cam kết vượt chính sách provider.
- Nếu mỗi provider khác nhau, checkout phải hiển thị chính sách áp dụng cho đúng sản phẩm/provider.
- Việc provider thay đổi hoặc ngừng dịch vụ phải có cơ chế thông báo và phương án hỗ trợ khách.
- Không dùng điều khoản để loại bỏ các quyền bắt buộc của người tiêu dùng theo pháp luật áp dụng.

**Hoàn thành khi**

- Không thể đăng ký/checkout nếu thiếu acceptance bắt buộc; server kiểm tra lại, không chỉ dựa JavaScript.
- Refresh hoặc đăng nhập thiết bị khác vẫn truy xuất được lịch sử acceptance.
- Admin xem được version đang hiệu lực và lịch sử phát hành nhưng không sửa nội dung đã được chấp thuận.
- Test chứng minh order gắn đúng version, kể cả khi chính sách mới được phát hành sau đó.
- Nội dung cuối cùng được người có chuyên môn pháp lý rà soát trước production.

**Nguồn quy định cần đối chiếu khi soạn nội dung chính thức**

- [Luật Thương mại điện tử 122/2025/QH15 và Nghị định 248/2026/NĐ-CP — thông tin phổ biến của Bộ Công Thương](https://moit.gov.vn/tin-tuc/bo-cong-thuong-pho-bien-luat-thuong-mai-dien-tu-va-nghi-dinh-so-248-2026-nd-cp.html), hiệu lực từ 01/07/2026.
- [Luật Bảo vệ dữ liệu cá nhân 91/2025/QH15](https://vanban.chinhphu.vn/?docid=214590&pageid=27160), hiệu lực từ 01/01/2026.
- [Luật Bảo vệ quyền lợi người tiêu dùng 19/2023/QH15](https://vbpl.moj.gov.vn/botuphap/Pages/vbpq-toanvan.aspx?ItemID=161263&Keyword=02%2F2002%2FQH11).
- [Cổng quản lý hoạt động thương mại điện tử](https://online.gov.vn/) để kiểm tra thủ tục thông báo/đăng ký áp dụng cho mô hình thực tế.

Phần này là yêu cầu thiết kế và checklist tuân thủ, không thay thế tư vấn pháp lý.

---

## P1 — Money & Order Integrity

### PAY-01 — Wallet transaction service

Tạo một service duy nhất cho cộng/trừ tiền. Service phải:

- Mở database transaction.
- Khóa user bằng `SELECT ... FOR UPDATE`.
- Kiểm tra số dư trong transaction, không dựa vào `$data_user` đã tải trước đó.
- Cập nhật balance và ghi ledger trước khi commit.
- Rollback toàn bộ nếu bất kỳ bước nào lỗi.

### PAY-02 — Idempotent payment callbacks

Tạo bảng `payment_webhook_events` có unique key:

```text
provider + event_key
```

Mỗi callback phải lưu trạng thái `received`, `completed`, `ignored` hoặc `failed`. Callback lặp lại chỉ trả kết quả cũ, không cộng tiền lần hai.

### PAY-03 — Order state machine

Chuẩn hóa trạng thái đơn:

```text
pending_payment
  -> paid
  -> provisioning
  -> active
  -> expired
  -> cancelled | failed | refunded
```

Không cho phép chuyển trạng thái tùy ý. Mọi chuyển đổi phải có actor, timestamp, reason và audit log.

### PAY-04 — Provider failure và reconciliation

- Sinh order nội bộ trước khi gọi provider.
- Lưu request ID/idempotency key nhưng không lưu secret.
- Nếu timeout, giữ trạng thái `provisioning_unknown`; không tự động gọi mua lần hai.
- Job reconciliation kiểm tra provider và hoàn tất/hoàn tiền theo trạng thái thật.
- Hoàn tiền đi qua WalletTransactionService, không set lại số dư cũ.

### PAY-05 — Điều kiện nghiệm thu

- Hai request mua đồng thời không thể làm số dư âm.
- Refresh/retry không tạo hai VPS hoặc cộng tiền hai lần.
- Provider timeout vẫn để lại order có thể truy vết.
- Tổng ledger khớp biến động số dư user.
- Admin xem được lịch sử trạng thái và lý do thất bại.

---

## P2 — Stability, UI QA & Automated Tests

### STB-01 — Sửa route không tồn tại

- Quyết định tạo hoặc xóa route `/features`.
- Tạo đúng controller cho `/model/admin/withdraw` hoặc xóa route nếu không sử dụng.
- Viết route-target audit để mọi RewriteRule đều có file đích.
- Trả trang 404 có layout thay vì lỗi require/PHP.

### STB-02 — Auth regression suite

Kiểm thử tự động các case:

- Register → redirect login → prefill → user tự bấm login.
- Login thường, remember-me, logout và banned account.
- 2FA đúng/sai/hết hạn và backup recovery.
- Forgot/reset password và password legacy migration.
- User không thể truy cập route admin.

### STB-03 — Commerce regression suite

- Nạp ngân hàng/thẻ đúng, sai chữ ký và callback lặp.
- Mua/gia hạn/nâng cấp/hủy VPS.
- Mua/gia hạn Hosting và Cronjob.
- Provider timeout/error và refund.
- Ownership cho dashboard dịch vụ, invoice và ticket.

### STB-04 — UI audit

- Rà soát dark/light ở landing, auth, console và admin.
- Kiểm tra table, pagination, dropdown, tooltip, modal, select, skeleton và disabled state.
- Kiểm tra cursor skin trên toàn bộ interactive element và native fallback hợp lý.
- Kiểm tra avatar/frame GIF/WebP không lệch, đúng z-index và không overflow.
- Chạy viewport 320, 375, 430, 768, 1024 và 1440px.

### STB-05 — CI quality gate

Mỗi pull request phải chạy:

```bash
php scripts/audit_project.php
composer validate --no-check-publish
phpunit
```

Không merge khi PHP lint, route audit, migration check hoặc test trọng yếu thất bại.

---

## P3 — Architecture & Operations

### ARC-01 — Central router, giữ URL cũ

- Tạo route registry chứa method, path, controller và middleware.
- `.htaccess` chỉ chuyển request vào entry point.
- Giữ alias cho URL legacy để không phá frontend/API hiện tại.
- Route ghi dữ liệu chỉ nhận đúng HTTP method.

### ARC-02 — Tách module tăng dần

Thứ tự tách:

1. Auth và Session.
2. Wallet, Payment và Invoice.
3. Order và VPS lifecycle.
4. Hosting, Cronjob và Ticket.
5. Forum, Notification và Admin.

Mỗi controller chỉ validate request, gọi service và trả response. Không rewrite component chỉ để code đẹp hơn.

### ARC-03 — Configuration

- Chuyển secret/config môi trường sang `.env` hoặc server-only config.
- Tách config mặc định, config local và config production.
- Validate config bắt buộc khi bootstrap.
- Không tự động dùng giá trị demo trên production.

### OPS-01 — Observability và jobs

- Structured log có request ID, actor ID, module, event và severity.
- Admin audit log cho thay đổi user, role, tiền, config và order.
- Cron có lock, retry với backoff, last-run status và cảnh báo lỗi.
- Health check cho database, provider, queue/cron và writable storage.
- Log phải redact token, password, authorization header và payload nhạy cảm.

### OPS-02 — Backup, asset và deployment

- Viết runbook backup/restore database và kiểm tra restore định kỳ.
- Tối ưu thư viện avatar frame lớn: thumbnail, lazy-load và manifest metadata.
- User upload nằm ngoài Git; có quota, cleanup và orphan-file job.
- Production bật HTTPS/HSTS và giới hạn quyền ghi filesystem.
- Có staging riêng trước khi deploy production.

---

## P4 — AI Customer Support

### 4.1 Phạm vi AI v1

AI được phép:

- Tư vấn VPS, Hosting và Cronjob từ dữ liệu đang hoạt động.
- Hướng dẫn thanh toán, tài khoản, 2FA và sử dụng console.
- Tra cứu order/dịch vụ thuộc đúng user đang đăng nhập.
- Tóm tắt vấn đề và tạo handoff sang admin/ticket.
- Nhận feedback cho từng câu trả lời.

AI chưa được phép:

- Cộng/trừ tiền, hoàn tiền hoặc duyệt thanh toán.
- Tự mua, gia hạn, xóa hoặc điều khiển VPS.
- Đổi role, khóa/mở user hoặc reset security.
- Tự chạy SQL, shell, SSH hoặc gọi URL tùy ý.
- Đọc password VPS, 2FA secret, API key, token hoặc dữ liệu user khác.

### 4.2 Kiến trúc

```mermaid
flowchart LR
    U[Landing / Console Widget] --> API[AI API Controller]
    API --> SEC[Auth · CSRF · Rate limit]
    SEC --> CHAT[AiChatService]
    CHAT --> ROUTER[Intent Router]
    ROUTER --> KB[Knowledge Service]
    ROUTER --> CTX[Customer Context Service]
    KB --> DB[(Vynx Database)]
    CTX --> TOOLS[Read-only Tool Registry]
    TOOLS --> DB
    CHAT --> GW[AI Provider Gateway]
    GW --> GUARD[Output Guard]
    GUARD --> STORE[(Conversation · Message · Audit)]
    GUARD --> U
    ROUTER --> HANDOFF[Admin Chat / Ticket Handoff]
```

### 4.3 Cấu trúc source

```text
backend/controllers/ai/
  chat.php
  conversation.php
  feedback.php
  handoff.php

backend/services/ai/
  AiChatService.php
  AiProviderGateway.php
  AiIntentRouter.php
  AiContextService.php
  AiGuardService.php
  AiToolRegistry.php

frontend/components/ai/chat-widget.php
frontend/public/assets/css/ai-chat.css
frontend/public/assets/js/ai-chat.js
```

### 4.4 Database AI

| Bảng | Mục đích | Trường chính |
|---|---|---|
| `ai_conversations` | Phiên hội thoại | `user_id`, `session_key`, `channel`, `status`, `summary`, timestamps |
| `ai_messages` | Tin nhắn thật | `conversation_id`, `role`, `content`, `model`, `status`, usage, timestamps |
| `ai_feedback` | Đánh giá phản hồi | `message_id`, `user_id`, `rating`, `reason`, `created_at` |
| `ai_knowledge_articles` | FAQ/knowledge quản trị được | `title`, `content`, `source_type`, `status`, `version`, timestamps |
| `ai_tool_audit_logs` | Audit tool call | `conversation_id`, `user_id`, `tool_name`, `risk_level`, `result_status`, timestamps |

Không dùng `forum_chat_messages` cho AI. Bảng forum chỉ dành cho người dùng và admin thật; handoff sẽ tạo/mở conversation forum hoặc ticket và đính kèm bản tóm tắt.

### 4.5 API AI

| Method | Endpoint | Chức năng |
|---|---|---|
| `POST` | `/api/ai/chat` | Gửi câu hỏi, nhận câu trả lời |
| `GET` | `/api/ai/conversations/{id}/messages` | Lấy lịch sử thuộc user hiện tại |
| `POST` | `/api/ai/messages/{id}/feedback` | Đánh giá câu trả lời |
| `POST` | `/api/ai/conversations/{id}/handoff` | Chuyển sang admin/ticket |
| `DELETE` | `/api/ai/conversations/{id}` | Xóa/ẩn hội thoại của chính user |

### 4.6 Read-only tool allowlist

```text
catalog.search
service.get_owned
order.get_owned
billing.get_owned_summary
support.create_handoff
```

`user_id` luôn lấy từ session backend. Model và frontend không được tự truyền một user ID khác để nâng quyền.

### 4.7 AI delivery plan

| ID | Task | Đầu ra | Ước tính |
|---|---|---|---:|
| AI-01 | Foundation | Migration, config, provider gateway, conversation API | 2 ngày |
| AI-02 | Chat Widget | Widget đồng bộ landing/console, responsive, light/dark | 2 ngày |
| AI-03 | Safe Context | Knowledge + tool đọc catalog/order/service có ownership | 3 ngày |
| AI-04 | Guard & Audit | Rate limit, redaction, prompt-injection guard, usage/feedback | 2 ngày |
| AI-05 | Human Handoff | Admin chat/ticket handoff, test và fallback provider | 2 ngày |

### 4.8 AI acceptance criteria

- Refresh trang vẫn còn lịch sử hội thoại trong database.
- Bot chỉ trả dữ liệu order/VPS của user đang đăng nhập.
- Câu hỏi yêu cầu secret, user khác hoặc thao tác tài chính bị từ chối.
- Provider timeout trả fallback an toàn và không làm mất user message.
- Handoff tạo đúng admin conversation/ticket và lưu bản tóm tắt.

### 4.9 Admin Copilot — giai đoạn sau AI v1

Admin Copilot ban đầu chỉ read-only: thống kê doanh thu, order lỗi, VPS sắp hết hạn, ticket tồn và health status. Mọi mutation phải ở trạng thái draft, hiển thị diff, yêu cầu admin xác nhận lại và ghi audit log. Không triển khai admin mutation trước khi P0, P1 và RBAC hoàn thành.

---

## 5. Service Delivery & Customer Lifecycle

Phần này mô tả cách một dịch vụ được thiết lập, bán, bàn giao, hỗ trợ, tạm ngưng, lưu dữ liệu và kết thúc. Các mốc ngày/phí bên dưới là **đề xuất để cấu hình**, chỉ công bố sau khi đối chiếu chính sách provider và được chủ dự án duyệt.

### SVC-01 — Thiết lập dịch vụ

Mỗi loại VPS/Hosting/Cronjob phải có cấu hình quản trị gồm:

- Provider, product mapping, giá vốn, giá bán, chu kỳ và giới hạn tài nguyên.
- Trạng thái `draft`, `active`, `out_of_capacity`, `maintenance` hoặc `disabled`.
- Provisioning mode: tự động, bán tự động cần admin duyệt hoặc thủ công.
- Chính sách gia hạn, tạm ngưng, giữ dữ liệu, khôi phục và xóa vĩnh viễn.
- Tài liệu onboarding, support scope và SLA áp dụng cho sản phẩm.

Credential provider nằm trong config server-side. Database chỉ lưu provider reference cần thiết; UI không hiển thị token hoặc password quản trị.

### SVC-02 — Quy trình thương mại điện tử cho khách hàng

```mermaid
flowchart LR
    A[Khám phá sản phẩm] --> B[Chọn gói và cấu hình]
    B --> C[Đăng ký / Đăng nhập]
    C --> D[Kiểm tra giá, coupon và capacity]
    D --> E[Thanh toán / Ví]
    E --> F[Tạo order nội bộ]
    F --> G[Provisioning provider]
    G -->|Thành công| H[Bàn giao + Onboarding]
    G -->|Chưa rõ / lỗi| I[Reconcile / Admin xử lý]
    H --> J[Console + AI + Ticket]
    J --> K[Gia hạn / Nâng cấp]
    K --> J
    J --> L[Tạm ngưng / Kết thúc]
```

Các bước backend bắt buộc:

1. Server tính lại giá, quyền lợi, coupon và capacity; không tin giá từ frontend.
2. Wallet/order chạy trong transaction và có idempotency key.
3. Provider provisioning có timeout, retry an toàn và trạng thái `provisioning_unknown`.
4. Bàn giao gửi notification/email, ghi activity và mở checklist onboarding.
5. Console luôn hiển thị trạng thái, ngày hết hạn, chính sách dữ liệu và kênh support.

### SVC-03 — Hỗ trợ trong suốt vòng đời sản phẩm

| Giai đoạn | Chatbot hỗ trợ | Hành động hệ thống |
|---|---|---|
| Trước mua | Tư vấn gói, use case, chi phí | Đọc catalog/capacity thật |
| Chờ bàn giao | Giải thích trạng thái và thời gian dự kiến | Tra order thuộc user, tạo handoff khi trễ |
| Đang sử dụng | Hướng dẫn console, DNS, SSH an toàn, lỗi thường gặp | Đọc trạng thái dịch vụ, không đọc secret |
| Sắp hết hạn | Giải thích gia hạn, nâng cấp, hậu quả khi quá hạn | Nhắc D-7, D-3, D-1 và ngày hết hạn |
| Tạm ngưng/lưu trữ | Giải thích phí, thời gian giữ data và cách khôi phục | Hiển thị deadline, tạo yêu cầu restore/handoff |

Bot phải mang theo context vòng đời khi chuyển sang admin: user, service/order ID, trạng thái, các bước đã hướng dẫn và lỗi gần nhất. Không gửi password, token hoặc 2FA secret vào transcript.

### SVC-04 — Tạm ngưng, giữ dữ liệu và xóa

Đề xuất state machine:

```mermaid
stateDiagram-v2
    [*] --> provisioning
    provisioning --> active: Bàn giao thành công
    provisioning --> failed: Provider lỗi
    active --> expiring: Còn 7 ngày
    expiring --> active: Gia hạn
    expiring --> suspended: Hết hạn
    suspended --> active: Thanh toán trong grace period
    suspended --> retained: Hết grace period / chọn lưu data
    retained --> active: Trả phí + khôi phục
    retained --> deleted: Hết thời gian lưu
    suspended --> deleted: Từ chối lưu / quá deadline
    deleted --> [*]
```

Chính sách mặc định đề xuất:

| Giai đoạn | Thời gian đề xuất | Tình trạng | Hệ quả với khách hàng |
|---|---:|---|---|
| Nhắc hết hạn | D-7 đến D-1 | Dịch vụ hoạt động | Nhận thông báo và CTA gia hạn |
| Grace period | D0 đến D+7 | Dịch vụ tạm dừng, data còn giữ | Không sử dụng compute/site; có thể gia hạn nhanh |
| Paid retention | D+8 đến D+30 | Data/snapshot được lưu nếu khách chọn | Tính phí lưu trữ; restore có thể cần thời gian |
| Permanent deletion | Sau D+30 | Data bị xóa | Không thể khôi phục; provider resource được giải phóng |

Lưu ý nghiệp vụ:

- Tắt nguồn VPS không đồng nghĩa ngừng tính phí vì tài nguyên provider vẫn được giữ.
- Khách tạm không có nhu cầu phải chọn tiếp tục thuê, paid retention hoặc hủy/xóa.
- Phí retention lấy từ bảng cấu hình, hiển thị trước khi xác nhận và ghi invoice/ledger.
- Trước xóa phải gửi nhiều notification, hiển thị ngày giờ cụ thể và yêu cầu xác nhận nếu khách chủ động xóa.
- Cron chuyển trạng thái phải có lock, idempotency, audit và cơ chế khôi phục khi job lỗi.

### SVC-05 — Hậu mãi

- Onboarding checklist ngay sau bàn giao: đăng nhập, đổi password, firewall, backup và monitoring.
- Health notification khi provider báo sự cố hoặc dịch vụ không phản hồi.
- Nhắc gia hạn và đề xuất nâng cấp dựa trên dữ liệu thật, không ép upsell.
- Lưu lịch sử ticket/chat/service để admin tiếp tục hỗ trợ đúng ngữ cảnh.
- Thu feedback sau bàn giao, sau ticket và trước khi khách hủy dịch vụ.

---

## 6. Support Operations & SLA

### 6.1 Phạm vi support 24/7

`24/7` nên được hiểu rõ thành hai lớp:

- **Tiếp nhận 24/7:** chatbot, ticket, monitoring và cảnh báo luôn hoạt động.
- **Con người 24/7:** chỉ được công bố nếu thực sự có lịch trực và người chịu trách nhiệm.

Khi chưa có đội trực đủ năng lực, website phải ghi “Tiếp nhận hỗ trợ 24/7; thời gian phản hồi theo mức độ và khung giờ”, không cam kết sai khả năng vận hành.

### 6.2 SLA nội bộ đề xuất

Khung giờ đề xuất để cấu hình: **08:00–18:00, thứ Hai–thứ Bảy, Asia/Ho_Chi_Minh**. Chủ dự án phải duyệt lại trước khi public.

| Mức | Ví dụ | Trong giờ hành chính | Ngoài giờ |
|---|---|---:|---:|
| P1 Khẩn cấp | Mất dịch vụ diện rộng, nghi vấn bảo mật | Xác nhận ≤ 15 phút | Cảnh báo trực + xác nhận ≤ 60 phút |
| P2 Cao | Một VPS/Hosting ngừng hoạt động | Xác nhận ≤ 30 phút | Xác nhận ≤ 2 giờ |
| P3 Thường | Billing, cấu hình, hướng dẫn kỹ thuật | Phản hồi ≤ 4 giờ | Ca làm việc kế tiếp |
| P4 Tư vấn | Chọn gói, nâng cấp, yêu cầu không khẩn cấp | Phản hồi ≤ 1 ngày làm việc | Ngày làm việc kế tiếp |

SLA đo từ lúc ticket hợp lệ được tạo. Bot không được tự tuyên bố sự cố đã xử lý; chỉ hiển thị trạng thái lấy từ ticket/provider/monitoring.

### 6.3 Luồng escalation

```text
Chatbot tự hỗ trợ
  -> không đủ dữ liệu / khách yêu cầu người thật
  -> tạo handoff + tóm tắt
  -> phân loại P1–P4
  -> gán admin/on-call
  -> cập nhật tiến độ
  -> xác nhận với khách
  -> đóng ticket + thu feedback
```

Mỗi lần đổi priority, assignee hoặc status đều phải ghi audit log và gửi notification phù hợp.

---

## 7. Phạm vi đề tài và kế hoạch trình bày

### 7.1 Phạm vi hệ thống

**Trong phạm vi**

- Website thương mại điện tử bán và quản lý Cloud VPS/Hosting/Cronjob.
- Auth, 2FA, user account, wallet/payment, order và vòng đời dịch vụ.
- Admin dashboard, ticket/forum/chat, notification và audit.
- AI hỗ trợ khách hàng bằng dữ liệu thật, có handoff sang người quản trị.
- Security, cron jobs, provider integration, monitoring và deployment cơ bản.

**Ngoài phạm vi**

- Tự xây hypervisor/datacenter hoặc thay thế hệ thống của provider.
- Tự vận hành ngân hàng/cổng thanh toán; hệ thống chỉ tích hợp callback/API.
- Tự huấn luyện mô hình ngôn ngữ lớn từ đầu.
- Cho AI tự quyết định giao dịch tiền, quyền admin hoặc thao tác hạ tầng nguy hiểm.
- Cam kết nhân sự hỗ trợ 24/7 khi chưa có lịch trực thực tế.

### 7.2 Giữa kỳ — LittleCloud

Mục tiêu trình bày: giúp chủ nhiệm thấy nhóm hiểu bài toán, đối tượng sử dụng, phạm vi, dữ liệu và hướng phát triển; không cần giả vờ hệ thống đã production-ready.

Nội dung trình bày:

1. Bài toán: khách hàng cần mua, thanh toán và quản lý Cloud VPS trên một website thống nhất.
2. Phạm vi LittleCloud: storefront, auth, sản phẩm, ví/order, My VPS và admin cơ bản.
3. Kiến trúc MVC, database, security, provider integration và lý do chọn kiến trúc.
4. Demo xuyên suốt: đăng ký/login → chọn gói → checkout → xem order/My VPS → admin xử lý.
5. Kết quả hiện tại, giới hạn, rủi ro và roadmap chuyển thành Vynx.

Bộ sơ đồ giữa kỳ bắt buộc:

- Use Case Diagram.
- ERD.
- Activity Diagram cho mua VPS.
- Sequence Diagram cho checkout/provisioning.
- Class Diagram cho các lớp chính.
- System Architecture Diagram.

### 7.3 Cuối kỳ — Vynx

Mục tiêu trình bày: chứng minh sản phẩm đã được mở rộng và gia cố từ LittleCloud thành Vynx, có quy trình dịch vụ đầy đủ và AI Support có kiểm soát.

Nội dung trình bày:

1. So sánh LittleCloud giữa kỳ với Vynx cuối kỳ bằng thay đổi đo được.
2. Demo hành trình khách hàng từ landing tới mua, bàn giao, console, support và gia hạn/tạm ngưng.
3. Trình bày transaction, idempotency, ownership, security và test thay vì chỉ trình bày UI.
4. Demo AI tư vấn, tra cứu dữ liệu sở hữu và handoff sang admin/ticket.
5. Kết quả kiểm thử, giới hạn còn lại, hướng production và bài học kỹ thuật.

Bộ sơ đồ cuối kỳ:

- Cập nhật đầy đủ Use Case, ERD, Activity, Sequence, Class và Architecture theo Vynx.
- Bổ sung Deployment Diagram cho browser, Apache/PHP, MySQL, provider, mail/payment và AI gateway.
- Bổ sung Service Lifecycle State Diagram cho provisioning, active, suspended, retained và deleted.
- Bổ sung AI Data Flow/Trust Boundary để thể hiện ownership quyền, dữ liệu nhạy cảm và handoff.
- Có traceability: mỗi use case chính liên kết tới route/controller/service/table và test tương ứng.

### 7.4 Cấu trúc buổi trình bày đề xuất

| Phần | Nội dung | Thời lượng |
|---|---|---:|
| 1 | Bài toán, người dùng và phạm vi | 2 phút |
| 2 | Kiến trúc và các sơ đồ chính | 3 phút |
| 3 | Demo luồng khách hàng/admin | 5 phút |
| 4 | Security, dữ liệu thật, AI và kiểm thử | 3 phút |
| 5 | Kết quả, giới hạn và hướng phát triển | 2 phút |

Tổng: **15 phút**. Chuẩn bị thêm một kịch bản demo offline để vẫn trình bày được khi provider hoặc mạng ngoài gặp lỗi.

---

## 8. Release gates

### Gate A — Security & Policy Ready

- Password migration hoàn tất.
- Session/cookie và endpoint protection đạt kiểm thử.
- TLS verification bật, production không hiển thị PHP error.
- Bộ chính sách được công khai, version hóa và lưu acceptance ở register/checkout.

### Gate B — Commerce Ready

- Wallet/order dùng transaction và row lock.
- Callback idempotent và reconciliation hoạt động.
- Test mua/nạp/gia hạn/refund vượt qua.

### Gate C — AI Beta

- AI chỉ có read-only tools.
- Ownership, rate limit, redaction và audit vượt qua test.
- Có fallback và handoff khi provider lỗi.

### Gate D — Production

- Backup restore đã chạy thử.
- Health check và cron monitoring hoạt động.
- Desktop/mobile/dark/light regression không còn lỗi blocker.

## 9. Definition of Done cho mọi task

Một task chỉ được đánh dấu hoàn thành khi:

1. Có code hoặc migration đúng phạm vi và không chứa secret.
2. PHP lint, route audit và test liên quan đều pass.
3. Đã kiểm tra quyền customer/admin và ownership nếu có dữ liệu user.
4. Đã kiểm tra dark/light cùng desktop/mobile nếu có thay đổi UI.
5. README/ROADMAP/migration note được cập nhật khi hành vi hoặc cách deploy thay đổi.

## 10. Thứ tự thực hiện đề xuất

```text
Tuần 1–2: P0 Security, Authentication & Policies
Tuần 3: P1 Wallet, callback và order transaction
Tuần 4: P2 Regression tests + UI/route fixes
Tuần 5–6: P3 Architecture + Operations
Tuần 7–8: P4 AI Customer Support MVP
```

Không bắt đầu Admin AI mutation, SSH automation hoặc tính năng tài chính mới trước khi Gate B hoàn tất.
