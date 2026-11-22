# VYNXCLOUD Commerce: Payment và Provisioning

Ngày: **22/11/2026**, múi giờ Asia/Bangkok. Chỉ VPS và Hosting; domain Hosting do khách sở hữu, không đăng ký/bán Domain riêng.

## Trạng thái phát hành

Đã triển khai và kiểm thử trên database MariaDB, session và HTTP server riêng trên loopback. Đã nhận webhook HMAC thật từ **SePay Sandbox**, không phải chỉ tự ký payload nội bộ. Provider vẫn là adapter demo; chưa tạo VPS/Hosting thật. Không dùng dữ liệu khách production để kiểm thử.

Người dùng đã cho phép commit và deploy sau kiểm thử. Kiểu phát hành an toàn của đợt này là **dormant: đưa code lên server, giữ Payment/Provisioning mới OFF**, không áp migration production, không sửa credential, không cài scheduler, không thay chế độ nhà cung cấp. Đưa code lên không đồng nghĩa đủ điều kiện nhận tiền thật. Checklist go-live còn các blocker bên dưới.

Source: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`. Nhánh `codex/vynx-catalog-release-20261026`; HEAD nền `efe61ccb3d91f15d12223cad0814926359692d9b`. Không dùng LittleCloud MVC. Commit phát hành và hash từng file được ghi ở manifest của release, không tự điền hash của chính tài liệu.

## 1. Kiến trúc đã thực hiện

```mermaid
flowchart TD
    A[Cart hoặc Buy Now] --> B[Order và snapshot bất biến]
    B --> C{Thanh toán}
    C -->|Wallet| D[Khóa Order và user; trừ ví và ledger cùng transaction]
    C -->|QR ORDER| E[Intent và QR có hạn]
    E --> F[SePay xác thực raw body; inbox bền; ACK]
    F --> G[CLI Payment Worker]
    G --> H{ORDER hay TOPUP}
    H -->|TOPUP| I[Ví legacy; invoice; hoa hồng; notification; outbox]
    H -->|ORDER| J[Đúng bank, gateway, mã, tiền, thời gian; Paid]
    D --> J
    J --> K[Chuẩn bị một fulfillment cho mỗi đơn vị]
    K --> L[Khóa unit; lưu dispatching trước network]
    L --> M[Adapter VPS hoặc Hosting hiện có; không thu tiền]
    M -->|Thành công| N[Dịch vụ model cũ và hóa đơn dịch vụ paid]
    M -->|Chắc chắn từ chối| O[Admin retry an toàn hoặc yêu cầu hoàn]
    M -->|Không rõ, timeout, crash, lỗi lưu| P[Review; không tự gửi lại]
    P --> Q[Đối soát có chứng từ: liên kết dịch vụ hoặc xác nhận chưa tạo]
    O --> R[Wallet hoàn có ledger; QR hoàn ngân hàng thủ công]
```

Payment settlement không gọi controller mua cũ. Worker đọc Payment đã commit để cấp dịch vụ; không đi lại qua `MinusCredits`, `vps_checkout_prepare`, `buyhosting.php` hoặc bất kỳ bước thu tiền lần hai nào.

### Trạng thái và chống trùng

| Đối tượng | Quy tắc |
|---|---|
| Order | Giữ snapshot; Payment và Fulfillment độc lập; Paid không bị coi hết hạn theo hạn trả tiền cũ |
| Payment | `pending / succeeded / review / expired / cancelled`; UNIQUE settled Order và request key |
| Fulfillment | `ready / dispatching / completed / blocked / rejected / review / refund_requested / refunded` |
| Đơn nhiều đơn vị | Một unit cho mỗi item/quantity; chỉ completed khi tất cả đã cấp; hoàn toàn bộ thì refunded; hoàn một phần vẫn cần xử lý |
| Chống tạo trùng | UNIQUE item/unit, operation key, service, provider/remote ID, hóa đơn và domain Hosting; named lock cho từng unit |

`dispatching` được commit trước khi gọi mạng. Sau đó, bất kỳ kết quả không chắc chắn hoặc lỗi DB sau provider thành công đều vào Review. Sau crash quá 5 phút, worker chuyển Review, không quay về ready. Live VPS chỉ tự phân loại rejected khi có cờ xác nhận hợp đồng lỗi `commerce_vps_rejection_verified=1`; mặc định không có cờ nên không suy thất bại = chưa tạo.

Admin có thể liên kết tài nguyên đã đối soát, kiểm owner/gói/provider/thời điểm/cấu hình/domain và hóa đơn Paid. Backend không tự tìm ra hoặc tạo lại một tài nguyên provider bị mất receipt. Nếu NCC đã xác nhận **chưa tạo**, chỉ Admin tối cao được chốt với mã chứng từ 20–200 ký tự; thao tác được audit, chưa tự gọi lại provider.

## 2. API và giao diện

Giữ endpoint POST `/model/commerce`, xác thực session và CSRF như Cart/Orders hiện có. Không nhận user/role/giá từ trình duyệt để quyết định tài chính.

| Action | Quyền và ý nghĩa |
|---|---|
| `pay_wallet`, `pay_qr`, `payment_status` | Khách sở hữu Order; request key; status chỉ đọc từ backend |
| `fulfillment_prepare` | `orders.write`, kiểm lại role trong transaction; chưa gọi provider |
| `fulfillment_manage` | `orders.write`; `dispatch`, `retry`, `link_service`, `refund_request` |
| `fulfillment_manage / confirm_absent` | Chỉ Admin tối cao; unit Review và chứng từ NCC xác nhận chưa tạo |
| `refund_resolve` | Chỉ Admin tối cao; kiểm lại Payment, unit, phương thức và số tiền; replay không hoàn lần hai |

Khách: `/customer/orders` và `/customer/orders/{public_id}` hiển thị trạng thái cấp dịch vụ thực tế, polling tại chỗ khi đang xử lý, không tự đánh dấu Paid. Admin: `/cpanel/orders` và chi tiết đơn có lượt cấp, đối soát, hoàn tiền, các bộ đếm Paid chưa cấp/Review/inbox/outbox/heartbeat. Không render target JSON, payload ngân hàng, mật khẩu hay request mã hóa lên giao diện.

### Chính sách hoàn tiền đã được người dùng chốt

| Thanh toán gốc | Xử lý |
|---|---|
| Wallet | Admin xác nhận hoàn đúng phần chưa cấp; khóa user; cộng ví, ledger, yêu cầu hoàn và audit cùng transaction. Không tăng tổng nạp |
| SePay QR | Admin tự chuyển tiền qua ngân hàng ngoài ứng dụng, rồi lưu mã chứng từ đối soát. Ứng dụng không chuyển tiền và không cộng khoản hoàn vào ví |
| Provider unknown | Không retry/hoàn tự động. Cần đối soát provider trước; chỉ có timeout không đủ làm bằng chứng |

Không thay Payment đã succeeded thành chưa thanh toán, không sửa lịch sử tiền cũ, không xóa dịch vụ đã cấp để giả hoàn. Chứng từ dạng mã tham chiếu/ghi chú, không upload hoặc lưu mật khẩu ngân hàng. Admin chịu trách nhiệm xác minh chứng từ; đây chưa phải API ngân hàng xác thực khoản chuyển hoàn.

## 3. Database và migration

Phase 2: `backend/migrations/20261122_commerce_phase2.sql` thêm `commerce_payments`, `commerce_payment_events`, `commerce_payment_audit`.

Go-live: `backend/migrations/20261122_commerce_golive.sql` thêm:

| Bảng | Vai trò |
|---|---|
| `commerce_fulfillments` | Công việc cấp từng đơn vị, operation key, trạng thái, target, receipt đã lọc, liên kết dịch vụ/hóa đơn |
| `commerce_effect_outbox` | Thông báo nội bộ, marker referral và hàng gửi Pusher/Telegram; UNIQUE effect/channel |
| `commerce_refund_requests` | Hoàn từng unit, số tiền/phương thức gốc, người yêu cầu, lý do, chứng từ, thời điểm giải quyết |
| `commerce_bank_ownership` | Một tài khoản nhận chỉ một nguồn ghi sổ; mốc cutover và chứng từ dừng cron |
| `commerce_worker_heartbeats` | Lần chạy/lần thành công và thống kê an toàn |

Tái sử dụng `users`, `log_balance`, `invoices` (TOPUP), `tbl_invoices` (dịch vụ), `tbl_cloudvps`, `purchased_hosting`, `hosting_demo_services`, `log_ref`, `forum_notifications`, `customer_mail_events`. Không viết lại Wallet/Billing/Provisioning. Demo VPS dùng remote ID âm theo adapter cũ; live phải ID dương. Các cột INT legacy được kiểm trần trước dispatch; không gọi provider rồi mới phát hiện không lưu được tiền.

**Lưu ý schema thực tế:** `options` không có UNIQUE(key). Helper cutover khóa/UPDATE bản có sẵn hoặc INSERT khi chưa có, từ chối key cấu hình quan trọng trùng. Không dựa vào ON DUPLICATE KEY UPDATE cho options.

Migration chạy hai lần trên DB test không mất dữ liệu. Preflight kiểm cấu trúc, InnoDB, kiểu tiền nguyên, UNIQUE đúng cột; dry-run không áp thay đổi. DDL có implicit commit: không dùng transaction PHP như rollback migration. **Chưa áp 3+5+4 bảng mới vào production hoặc staging trình bày**; 4 bảng đặt trước được mô tả ở mục bổ sung cuối tài liệu.

## 4. Tương thích production đã xác minh chỉ đọc

Ngày khảo sát 22/11: host `digital-shop-se`, root `C:/Sites/VynxCloud`, DB `vynx_demo_public_20261121_v3`, 76 bảng; Phase 1 bật. Payment/SePay Commerce/Fulfillment mới chưa bật. Presentation mode bật, VPS và Hosting provider mode là demo, VPS external tắt, `bank_status=0`.

Đã đọc metadata thực tế `information_schema`, trạng thái cấu hình không bí mật và hash source; không chạy bootstrap web, không xem bảng dữ liệu khách, không sửa DB. Compatibility checker xác nhận **11 bảng legacy không thiếu cột/engine yêu cầu**. Việc này không chứng minh provider hoạt động thật hoặc credential còn hiệu lực. HMAC env được kiểm trong tiến trình CLI, không đại diện chắc chắn cho env của web worker.

Gói mở rộng cuối có 47 đường dẫn runtime, được đối chiếu bản server trước khi thay. File `notifications.php` khác comment/whitespace; so token PHP xác nhận logic nền tương đương. Đã ghép giữ hotfix production ở VPS addon/theme và tìm kiếm trong balance/log/ticket bằng merge ba phía; không ghi đè bằng source cũ. Giữ nguyên `.htaccess`, `scripts/windows-php-router.php`, cấu hình và mọi file ngoài manifest. Không ghi đè toàn bộ source server bằng checkout local.

## 5. TOPUP, thông báo và bank cron

TOPUP tiếp tục dùng `sepay_apply_payment`, thêm callback tùy chọn ghi hiệu ứng ngay trong transaction, không thay chữ ký caller cũ bắt buộc. Referral tính bằng số nguyên basis point, dùng tỷ lệ/IP/quy tắc legacy, ghi đúng schema `log_ref`; marker chống tính lần hai. Bell notification bền; Pusher/Telegram đi qua outbox sau commit. Email Paid/completed enqueue vào worker mail hiện có, không gọi SMTP trong webhook hoặc provider transaction.

Outbox lưu `sending` trước network; crash/kết quả không rõ vào Review, không tự gửi lại. Đây là tránh phát lặp, **không cam kết exactly-once delivery với dịch vụ bên ngoài**. Pusher/Telegram đã kiểm bằng sender giả; chưa gửi thông báo thật từ luồng mới.

HMAC hiện giữ cửa sổ timestamp 300 giây như hệ thống cũ. SePay CLI có thể retry nguyên chữ ký/timestamp cũ; sau cửa sổ này callback sẽ bị từ chối, không tự nới xác thực để làm retry thành công. Inbox đã lưu vẫn xử lý được; nếu lần đầu chưa lưu và retry quá trễ thì cần đối soát/gửi lại hợp lệ theo runbook. Đây là điểm cần diễn tập gián đoạn mạng trước go-live. Tài liệu chính thức: [SePay webhook listener](https://developer.sepay.vn/en/agents/cli/webhook-listen), [quyền CLI và Sandbox](https://developer.sepay.vn/en/agents/cli/xac-thuc).

Bank cron và Payment Worker cùng khóa theo account hash, kiểm ownership lại khi xử lý. Nếu đã chốt SePay sở hữu account, tắt flag không tự mở lại cron. Không suy hai mã giao dịch khác API là cùng một khoản tiền; không backfill lịch sử tiền cũ.

## 6. Kiểm thử đã chạy

| Bộ kiểm thử | Kết quả | Nội dung |
|---|---|---|
| `tests/commerce.php` | 53/53 | Cart/Order, selection, giá/stock/unknown, snapshots, quyền, concurrency, rollback |
| `tests/commerce-payment.php` | 56/56 | Wallet/QR, exact VND, IDOR, replay, race hai process, cutover, TOPUP, rollback |
| `tests/commerce-golive.php` | 47/47 | Adapter demo, nhiều units, không debit lần hai, unknown/crash, hoàn, audit, heartbeat, bank ownership |
| HTTP + ba bộ browser Account/Commerce/Payment | 72/72 | Session/CSRF/RBAC, giỏ và Orders, cọc/QR tại chỗ, 14 mục tài khoản không reload, dark/light, 320/390/768/1440, không overflow/JS error |
| `tests/commerce-sepay-sandbox.cjs` | 12/12 | CLI listener chính thức, webhook HMAC từ SePay, ORDER Hosting/VPS, replay, thiếu tiền, TOPUP, hai đợt QR đặt trước mới đủ Paid/cấp VPS |
| `tests/commerce-preorder.php` | 25/25 | Giá snapshot, cọc VND lẻ, hai Payment đúng stage, ETA, ownership, hoàn từng phương thức và rollback |
| Account settings browser | 1/1 | Hồ sơ, accordion, 2FA bật/tắt trên fixture, từ chối mật khẩu sai và bố cục responsive |
| Console pagination/routes | 25/25 và route check đạt | Phân trang ổn định và các đường dẫn Console hiện có |
| SePay security | 18/18 | Raw-body signature, timestamp, memo, định danh giao dịch |
| VPS checkout cũ | 41/41 | Ví/ledger/provider, race, rollback và invoice |
| VPS workflow cũ | 22/22 | Duyệt/retry/email/reconciliation, không ảnh hưởng tiền |
| Hosting HTTP cũ | 13/13 | Mua demo/controller thật, replay và tách dữ liệu |
| AI finance | 78/78 | Quyền bot, proof, giới hạn, idempotency và rollback |
| Customer mail | 37/37 | Queue, dedupe, SMTP giả, owner, limit và opt-in |

Sandbox dùng ngân hàng giả ACB, webhook riêng listen-only; CLI session chỉ có quyền Sandbox, các quyền LIVE bỏ chọn. Không mở public tunnel. Listener được dừng sau kiểm thử; OAuth token chỉ do CLI lưu, không ghi vào repo, tài liệu hoặc log test. Test nhận và kiểm chữ ký gốc; không có proxy tự sửa payload/chữ ký để làm test xanh.

Provider chưa rõ, hoàn tiền, lỗi database và crash được thử bằng fault injection cục bộ; không tạo lỗi lên production. Kết quả trên không thay thế kiểm thử hợp đồng API provider live. Không khẳng định đã kiểm mọi tổ hợp/lỗi có thể tồn tại.

## 7. Danh sách file

### File mới

| Nhóm | File |
|---|---|
| Services | `backend/services/commerce_payment.php`, `commerce_fulfillment.php`, `commerce_provider.php`, `commerce_effects.php`, `commerce_monitor.php`, `commerce_cutover.php` |
| Migration | `backend/migrations/20261122_commerce_phase2.sql`, `20261122_commerce_golive.sql` |
| Giao diện | `frontend/components/commerce-payment.php`, `commerce-fulfillment-admin.php`, `frontend/public/assets/js/commerce-payment.js` |
| CLI | `scripts/commerce-payment-schema.php`, `commerce-golive-schema.php`, `commerce-production-readonly.php`, `commerce-sandbox-fixture.php`, `commerce-bank-cutover.php`, `process-commerce-payments.php`, `process-commerce.php` |
| Kiểm thử | `tests/commerce-payment.php`, `commerce-golive.php`, `commerce-payment-browser.cjs`, `commerce-sepay-sandbox.cjs`, `send-commerce-webhook.php`, `tests/fixtures/checkout/payment-checks.php`, `golive-checks.php` |
| Tài liệu | `docs/VYNXCLOUD_COMMERCE_PHASE2_HANDOFF.md`, tài liệu go-live này |

### File sửa

| Nhóm | File |
|---|---|
| Backend | `backend/controllers/client/commerce.php`, `backend/controllers/callbacks/sepay.php`, `backend/jobs/cron/bank.php`, `backend/services/sepay_payment.php`, `customer_mail.php`, `notifications.php` |
| Giao diện | `frontend/components/commerce-order.php`, `frontend/pages/account/commerce.php`, `frontend/pages/admin/commerce.php`, `frontend/public/assets/css/commerce.css`, `frontend/public/assets/js/commerce.js` |
| Công cụ thử | `scripts/preview-commerce.ps1`, `tests/checkout-http.php`, `tests/fixtures/checkout/router.php` |

## 8. Chạy local và nghiệm thu

```powershell
C:/xampp/php/php.exe tests/commerce.php
C:/xampp/php/php.exe tests/commerce-payment.php
C:/xampp/php/php.exe tests/commerce-golive.php
C:/xampp/php/php.exe tests/commerce-preorder.php
C:/xampp/php/php.exe tests/checkout-http.php --demo --golive-only --account-commerce-browser --commerce-browser --payment-browser
powershell -NoProfile -File scripts/preview-commerce.ps1 -GoLive
```

Browser tests cần `VYNX_PLAYWRIGHT_MODULE` trỏ module Playwright có sẵn. Không tự cài trình duyệt/dependency toàn máy. Preview tự in URL, root và DB `vynx_test_http_<random>`. Login fixture: `checkout-demo-9` (khách), `checkout-demo-8` (Admin); mật khẩu test-only được in ở log preview, tuyệt đối không dùng trên web chính.

Kiểm thử cuối lấy overlay từ chính 47 file runtime của gói phát hành. PHP lint đạt 52 file mới/sửa, JavaScript syntax đạt 9 file. Khi đo responsive, chờ transition breakpoint của `.pc-container` kết thúc rồi đo cả danh sách/tổng tiền trong cùng một layout; không tắt hoặc bỏ assertion không chồng lấn để làm xanh bài kiểm thử.

1. Khách chọn VPS/Hosting, Cart nhiều cấu hình, bỏ chọn một món rồi checkout; kiểm snapshot/tổng đúng các món đã chọn.
2. Trả ví: tiền trừ một lần, Order Paid, worker cấp vào lịch sử dịch vụ cũ. Trả QR: tiền không vào ví, sau webhook mới Paid/cấp.
3. Admin mở chi tiết đơn, kiểm từng unit, trạng thái/hóa đơn; ca unknown không có nút retry trực tiếp, phải đối soát.
4. Kiểm hoàn: Wallet cộng một lần có ledger; QR không thay ví, chỉ lưu chứng từ đã chuyển khoản ngoài hệ thống.
5. Xem giám sát, tắt worker trên fixture bằng kiểm thử tự động: heartbeat stale/lỗi chặn tạo Payment mới khi bật gate, inbox cũ vẫn xử lý được.

Worker một lượt trên fixture:

```powershell
php scripts/process-commerce.php --database=vynx_test_http_<id> --fixture-root=C:/Users/Meow/AppData/Local/Temp/vynx-http-<id>
php scripts/process-commerce.php --database=vynx_test_http_<id> --fixture-root=C:/Users/Meow/AppData/Local/Temp/vynx-http-<id> --status
php scripts/commerce-golive-schema.php --database=vynx_test_http_<id>
```

CLI dry-run mặc định; `--apply` chỉ chấp nhận DB loopback `vynx_test_*`/`vynx_staging_*`. Với DB staging mới cần cài Phase 1, rồi Phase 2 trước go-live. Không đổi guard này thành migration production tự động.

## 9. Feature flags và vận hành worker

| Flag | Trách nhiệm |
|---|---|
| `commerce_phase1_enabled` | Cart/Order đã có |
| `commerce_phase2_enabled`, `commerce_sepay_enabled` | Thanh toán Order, inbox SePay |
| `commerce_fulfillment_enabled`, `commerce_fulfillment_auto` | Chuẩn bị/cấp dịch vụ; auto OFF vẫn cho Admin xử lý có quyền |
| `commerce_effects_enabled` | Thông báo, referral, mail/outbox bền |
| `commerce_provider_mode` | `demo` khi thử; `live` chỉ sau xác minh nguồn cấp |
| `commerce_golive_enforced` | Từ chối tạo Payment mới nếu chưa đủ pipeline/provider approval/worker khỏe |
| `commerce_live_approved` | Cổng duyệt vận hành, không tự bật lúc deploy |
| `commerce_require_bank_ownership` | Bắt account/cutover khớp ownership đã chốt |

`scripts/process-commerce.php` chạy Payment → Fulfillment → Effects → heartbeat. Local fixture bắt buộc adapter demo và bỏ gửi hiệu ứng ra mạng. Chế độ root thật yêu cầu cả `--root`, `--approved-live` và cờ duyệt trong DB. Script không tự cài lịch chạy.

Đề xuất production Windows: Task Scheduler gọi CLI mỗi 1 phút, account vận hành ít quyền, không chạy chồng lượt, không mở route worker công khai. Linux có thể dùng systemd timer tương đương. Giới hạn batch cấp 5, theo dõi thời gian mạng và điều chỉnh trước khi mở tải; không dùng HTTP cron để thay worker cấp phát. Watchdog ngoài worker kiểm last_success <120 giây và báo người trực; cổng tạo Payment chặn khi worker lỗi/stale. Mail worker hiện có tiếp tục chạy riêng. Chưa cài scheduler hoặc gửi cảnh báo vận hành thật trong đợt này.

## 10. Blocker trước nhận tiền thật

1. **Provider live:** production đang presentation/demo, VPS external tắt. Cần xác minh capacity, gói/provider ID, giá vốn/hợp đồng receipt, từ chối chưa tạo, TLS và quyền API bằng môi trường NCC cho phép thử. Credential có lưu không chứng minh nguồn cấp sử dụng được.
2. **SePay LIVE:** dashboard đã quan sát webhook Vynx lọc tiền tố `DH`. Phải chuẩn bị nhận cả ORDER lẫn TOPUP và xác nhận bank/gateway/cutover; không đổi trực tiếp trong lượt này. Sandbox xanh không chứng minh cấu hình LIVE đúng.
3. **Cutover nguồn ghi sổ:** xác minh scheduler nào đang gọi bank cron/webhook cũ; dừng và drain, đối soát tới mốc chính xác, rồi claim ownership bằng khóa chung. Không bật hai nguồn hoặc backfill qua ranh giới để thử.
4. **Vận hành:** cần cài/diễn tập Payment Worker, watchdog, người trực xử lý Paid chưa cấp/Review, xác minh hiệu ứng Pusher/Telegram/SMTP và thời gian batch trên môi trường thật được duyệt.
5. **Khôi phục và tài chính:** trước migration/go-live cần backup DB nhất quán riêng tư, restore thử, kiểm quota/retention; thống nhất SLA/đối soát và quyền/chứng từ hoàn ngân hàng. Đợt dormant chỉ backup runtime vì không đổi DB; chưa diễn tập restore DB production.

## 11. Checklist cutover production, chưa thực thi

1. Chốt commit và manifest, backup runtime/DB, restore thử sang DB riêng; chạy preflight schema trên bản sao mới nhất. Giữ site cũ và MEOW-AI nguyên trạng.
2. Trong cửa sổ đã duyệt, áp 3+5 bảng additive, thêm 4 bảng preorder nếu triển khai nhận cọc; xác minh InnoDB/columns/index/FK và dữ liệu cũ; chưa bật nhận tiền. Migration lỗi giữ OFF, không tự drop bảng để chạy lại.
3. Dừng/drain nguồn ngân hàng cũ, đối soát ranh giới và lưu biên bản; chạy `commerce-bank-cutover.php` với mốc/biên bản đã duyệt. Công cụ không tự dừng scheduler, không tự chuyển ngược ownership và không tự bật Payment.
4. Cấu hình nhận ORDER/TOPUP trên đúng webhook LIVE được duyệt, nguồn cấp live và policies. Bật worker/effects/gate/ownership, kiểm heartbeat; mở Wallet trước rồi QR bằng flags sau nghiệm thu. Đơn Paid không thể cấp phải có người trực, không thu lại.
5. Theo dõi Paid chưa cấp >2 phút, Review, inbox, outbox, hoàn pending và worker. Chỉ dùng giao dịch thật với tài khoản/số tiền được chủ nhiệm duyệt riêng. Không coi chỉ deploy code là duyệt bước này.

## 12. Rollback

Với release dormant: khôi phục đúng file trong manifest bằng runtime-before.zip; kiểm hash trước khi ghi để không đè sửa đồng thời. File mới chỉ được tháo nếu hash đúng gói đã cài. Không restore DB vì không có DB migration/thay đổi. Giữ config, router, MEOW-AI và các service khác nguyên trạng.

Sau go-live: ngừng **tạo Payment mới** nhưng giữ inbox/worker/ownership để tiếp nhận khoản đang chuyển và đối soát. Không tùy tiện tắt `commerce_sepay_enabled` làm mất tiếp nhận hoặc mở lại cron. Nếu cần dừng provider, tắt auto-dispatch và giữ Paid/Review nguyên trạng; không cấp lại unit đã dispatch. Không reset history, không drop bảng và không phục hồi DB cũ đè giao dịch phát sinh. Chuyển ownership ngược chỉ sau cửa sổ đối soát riêng; công cụ cố ý không tự hỗ trợ thao tác đó.

Giới hạn còn lại: chưa có đối soát tự động bằng API đọc nguồn cấp live; chưa có API chuyển hoàn ngân hàng; chưa có production worker/watchdog mới; chưa nghiệm thu SLA/công suất thực. Waitlist/pre-order nâng cao vẫn ngoài đợt ưu tiên thanh toán này.

## 13. Phạm vi bổ sung đã được chốt: đặt cọc và menu tài khoản

Người dùng bổ sung sau bước SePay CLI và xác nhận chính sách: trang VPS/Hosting chỉ có **Thêm vào giỏ** và **Đặt trước 50%**. Luồng mua legacy không bị xóa, chỉ ẩn nút trả ví trực tiếp khi Commerce Phase 1 bật. Cart cho chọn ví hoặc QR trước khi tạo Order, sau đó thu tiền qua cùng Payment Service; nếu timeout/lỗi thu tiền thì mở đơn để kiểm tra, không tự tạo thêm đơn hay debit lần hai.

### Đặt trước 50%

Admin mở offer theo kind/product ID, phải có ETA tương lai tối đa 180 ngày. Feature `commerce_preorder_enabled` mặc định OFF; không tự nhận cọc khi chưa có chính sách/offer. Quote vẫn tính bằng catalog chung, lưu snapshot tổng đầy đủ, ETA và phiên bản offer/policy. Mỗi preorder chứa một cấu hình, quantity 1, chưa hỗ trợ giỏ preorder nhiều dòng. Giỏ mua đủ tiền vẫn giữ quantity VPS và nhiều cấu hình như trước.

`backend/migrations/20261122_commerce_preorders.sql` bổ sung **4 bảng**, không ALTER dữ liệu tiền lịch sử:

| Bảng | Nội dung |
|---|---|
| `commerce_preorder_offers` | Admin mở/tắt nhận cọc, ETA, revision, người cập nhật |
| `commerce_preorders` | Order, owner, idempotency, snapshot offer/ETA, cọc/phần còn lại, Payment IDs và trạng thái |
| `commerce_preorder_payments` | Liên kết Payment với stage deposit/balance, không đổi schema Payment cũ |
| `commerce_preorder_refunds` | Hoàn từng Payment về đúng nguồn gốc; UNIQUE payment; có người xử lý/chứng từ |

Cọc = ceil(total/2), còn lại = total - cọc, tính VND nguyên. Đã thu cọc thì Order **partial**, không phải Paid; `settled_order_id` chỉ gắn ở Payment cuối. Fulfillment kiểm **cả hai Payment succeeded**, đúng stage/owner/order/amount và tổng đủ giá snapshot; không tin mỗi cờ Paid trên Order.

Admin báo có hàng chỉ khi supply available có bằng chứng/TTL/capacity hiện hành và effects/mail queue bật. Lưu ready, hạn trả còn lại tối đa 30 ngày, enqueue email/bell. Khách xem trạng thái tại Order, trả phần còn lại bằng ví/QR, giữ nguyên giá snapshot dù catalog đổi. Nguồn cấp hết bằng chứng sau 5 phút sẽ chặn thu tiếp cho đến khi xác minh lại; không giữ tài nguyên vô thời hạn. Worker chưa có adapter tự làm mới capacity live, còn là blocker vận hành như mục 10.

Khách đã cọc được hủy sau ETA nếu chưa trả đủ; đơn bị khóa nhận phần còn lại và tạo yêu cầu hoàn. Wallet hoàn có transaction/ledger, QR chỉ lưu chứng từ chuyển hoàn thủ công. Nếu đã trả đủ hai đợt nhưng provider chắc chắn từ chối chưa tạo, Admin có thể yêu cầu hoàn riêng **cả hai Payment theo phương thức gốc**; tiền QR không bị đẩy vào ví. Mỗi đợt idempotent. Provider unknown vẫn cần đối soát trước, không cho hoàn tự động.

Action mới: `preorder_quote`, `preorder_create`, `preorder_offer`, `preorder_available`, `preorder_cancel`, `preorder_refund`. CSRF/session chung, kiểm role mới nhất ở backend. Cpanel có form offer/ETA, danh sách đơn chờ/ready/hoàn và form xử lý từng đơn. CLI preflight: `scripts/commerce-preorder-schema.php`, dry-run mặc định, `--apply` chỉ namespace test/staging.

Kiểm thử thêm: `tests/commerce-preorder.php` **25/25**, gồm VND lẻ, giá đổi, không thu khi chưa có ETA/có hàng, không cấp sau cọc, hai stage, ownership, hoàn ví/QR/mixed, rollback lỗi sau debit. HTTP mở rộng **68/68** trước các bộ browser. `tests/account-commerce-navigation.cjs` kiểm luồng UI cọc Wallet → Admin ready/email queue → QR phần còn lại → VPS demo. Email mới được kiểm bằng queue/fixture, không tự gửi thư thật cho khách.

### Menu tài khoản không reload

`frontend/public/assets/js/account-navigation.js` giữ khung Console, fetch trang cùng origin có session/no-store, xác minh owner/CSRF không đổi, thay vùng tài khoản và chỉ mount script đã được audit (`data-account-script`). Không chạy lại header, bot, legal gate hoặc notifications toàn cục. Không prefetch/cache thông tin 2FA/hồ sơ/tài chính. Nếu auth/policy/response không tương thích thì fallback điều hướng đầy đủ, không cố bỏ xác thực để giữ hiệu ứng.

14 trang đã thử liên tiếp: profile, security, payments, notifications, cart, orders, reviews, ticket, log, balance, invoice, deposit, hosting history, affiliate. Bổ sung sidebar tài khoản cho Cart, Hosting history và affiliate; active state theo path, tương thích `vynx_url` cho subdirectory. Back/Forward không reload, các bộ hẹn giờ có cleanup, modal ticket được chuyển cùng page, cảnh báo khi có form chưa lưu, chặn đổi mục khi payment đang xử lý. Mạng vẫn có độ trễ fetch; không cam kết dữ liệu hiện tức thì khi chưa nhận phản hồi server. Các mục ngoài allowlist, tab ngoài hoặc thay phiên vẫn dùng điều hướng bình thường.

File bổ sung so với mục 7: `backend/services/commerce.php` (hàm quote dùng chung), `commerce_preorder.php`; `frontend/components/commerce-product.php`, `commerce-preorder-order.php`, `account-password.php`, `marketing-preferences.php`; `frontend/layouts/app/header.php`, `frontend/layouts/account/menu.php`; các page account index/security/log/balance/affiliate/reviews, support/index, hosting history/order và VPS index; JS account-navigation/account-settings/commerce-product; migration/preflight/test preorder và browser account-commerce. Giữ hotfix tìm kiếm phía server trong source để local và gói phát hành không lệch chức năng.

**Production:** phạm vi deploy vẫn dormant. Không bật nhận cọc hoặc QR/Wallet Commerce mới chỉ vì giao diện đã có nút. Chưa có migration/worker/provider live thì không thu tiền; không đưa fixture offers/tài khoản/giao dịch lên DB chính. README cập nhật sau khi xác minh kết quả phát hành.

## Kết quả phát hành đã xác minh

Code commit **`2f23f2f8a39ac05e6f88504005efa234d87f5fc0`**, release **`commerce-payment-20261122-5a3089ed`**, deploy ngày 22/11/2026. Đã đối chiếu **47/47 hash runtime** với manifest; config nguyên hash, maintenance flag đã tháo, thời gian thay file trong maintenance 2,53 giây. Không áp migration, không đổi feature flag, không restart dịch vụ. Database vẫn **76 bảng**. Không push GitHub trong đợt này.

Probe sau deploy: `/`, `/login`, `/vps`, `/hosting`, JS account-navigation/commerce-payment và CSS Commerce đều HTTP 200. GET và POST rỗng không auth tới webhook HTTP **503** với thông báo presentation guard không kết nối thanh toán/model bên ngoài. Đây là nhánh chặn đã có của môi trường trình bày, không phải webhook Live đã sẵn sàng và cũng không được ghi thành 405/401 trong báo cáo. Không gửi payload tài chính hoặc thử giao dịch trên production.

Bản sao runtime trước deploy và manifest nằm trong thư mục release riêng tư ngoài webroot; rollback chỉ các file trong manifest sau kiểm hash, giữ sửa đổi đồng thời, không restore database vì đợt này không đổi DB. Backup runtime này không thay cho backup/restore thử DB trước go-live.

README đã được rà lại theo source hiện hành sau deploy: phạm vi VPS/Hosting, Cart/Orders, hai loại Payment, cọc/ETA/hoàn, schema/API, worker/flags, email/bảo mật/đánh giá và menu tài khoản. Chỉ ra giới hạn báo cáo doanh số legacy còn dựa `vps_checkout`; chưa coi hóa đơn Commerce mới tự được tổng hợp đầy đủ vào doanh số live đã xác minh. Cần đối chiếu mapping, refund và tránh đếm hai lần trước nghiệm thu tài chính.
