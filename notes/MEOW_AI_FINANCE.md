# Meow-AI: tài chính Vynx có kiểm soát

Ngày cập nhật: 14/10/2026. Trạng thái: mã nguồn và migration đã triển khai production trong runtime `ed6b305b`; tự duyệt vẫn OFF, không cài worker tài chính và chưa cấp proof key riêng. Trang đọc/kiểm soát quyền đã có; chưa cho phép thao tác cần bằng chứng khi thiếu khóa. Không dùng khóa bridge thay khóa tài chính.

## Mục lục

- [Phạm vi](#phạm-vi)
- [Hạn mức](#hạn-mức)
- [Bằng chứng và quyền](#bằng-chứng-và-quyền)
- [Luồng xử lý](#luồng-xử-lý)
- [Cài đặt và vận hành](#cài-đặt-và-vận-hành)
- [API và dữ liệu](#api-và-dữ-liệu)
- [Kiểm thử và giới hạn](#kiểm-thử-và-giới-hạn)

## Phạm vi

Nguồn tiền là **giao dịch nội bộ Vynx**, không phải tài khoản ngân hàng của chủ shop. Không có API chuyển tiền ra ngân hàng, không cấp quyền SQL/SSH cho model, không nâng `ai_bot` thành `admin`.

Tài khoản `meow-ai` dùng lại danh tính đã provision. Màn hình riêng `/cpanel/meow-finance` cho bot và admin. Các trang admin cũ như cấu hình provider, chỉnh user, xuất database vẫn bị chặn với bot.

Mã nguồn hiện xử lý các trường hợp sau:

| Thao tác | Căn cứ hợp lệ | Thực hiện |
| --- | --- | --- |
| Cộng ví | Ủy quyền điều chỉnh do quản trị viên vận hành ký phía server, gắn đúng khách/hóa đơn/số tiền | Tăng `users.money`, ghi biến động; không tự tăng tổng nạp hoặc thay đổi ví nợ |
| Trừ ví | Cùng loại ủy quyền điều chỉnh, nhưng action `debit` riêng | Trừ đúng tiền, không cho số dư âm |
| Hoàn | Đơn `vps_checkout` live đang review/sending, có receipt backend ghi nhận nhà cung cấp **từ chối**, context/hash khớp, hóa đơn unpaid và đơn cũ ít nhất 2 phút | Hoàn khoản đã giữ vào ví, hủy hóa đơn; dùng chung primitive settlement của VPS |
| Xác nhận | Receipt được ký trong transaction SePay **đã ghi nhận tiền thành công** | Ghi nhận kiểm duyệt, **không cộng lại khoản nạp** |

Điều chỉnh có ủy quyền **không phải chứng cứ có một khoản tiền mới từ ngân hàng**. Model không được tự tạo ủy quyền. Hoàn ở đây là hoàn vào ví Vynx, không phải chuyển khoản ra ngoài.

## Hạn mức

Chủ shop chốt: **1.000.000 VNĐ/đơn; 5.000.000 VNĐ/ngày**. Code không cho admin/bot nâng quá hai trần này qua API. Admin có thể hạ trần, thu hồi quyền đọc/tạo đề nghị hoặc tắt tự duyệt.

- Tổng các action AI trên cùng `order_key` bị cộng dồn qua toàn bộ lịch sử. Không thể chia một đơn thành nhiều yêu cầu/nonce để vượt trần.
- Tổng ngày tính theo **Asia/Ho_Chi_Minh**. Cộng, trừ, hoàn và xác nhận đều tính số tiền dương vào hạn mức; khoản trừ/hoàn không làm tăng ngân sách còn lại.
- Khóa hàng policy và đọc khóa audit bảo vệ trường hợp nhiều yêu cầu chạy đồng thời. Hạn mức AI áp dụng cho cả worker lẫn API sử dụng danh tính bot.
- Admin duyệt trực tiếp bằng tài khoản human và xác nhận rõ ràng có thể xử lý trường hợp vượt hạn mức AI; vẫn phải có căn cứ hợp lệ, số dư đủ, dữ liệu chưa thay đổi và audit.

Mặc định migration: `auto_enabled=0`. Có code tự duyệt không có nghĩa production đã bật.

## Bằng chứng và quyền

Bằng chứng lưu phía server, ký HMAC bằng `VYNX_AI_FINANCE_PROOF_KEY` riêng, không dùng API key của Meow làm khóa tài chính. Chữ ký ràng buộc nguồn, mã nguồn, đơn, action, khách, tiền, người ủy quyền, hash dữ liệu gốc và thời hạn. HTTP không có action để cấp bằng chứng/chữ ký.

Ảnh chuyển khoản, lời chat, prompt, HTML, URL do khách cung cấp, trạng thái offline hoặc dữ liệu model tự viết **không là bằng chứng tài chính**.

Khóa lấy từ biến môi trường server, dạng 64-128 ký tự hex, phải được tạo từ nguồn ngẫu nhiên an toàn. Không đưa khóa vào Git, JavaScript, cookie, URL, chat hoặc bộ nhớ AI. Khi thay khóa, bằng chứng ký bằng khóa cũ không còn hợp lệ.

Khách/guest không đọc được API. Role/id gửi từ HTTP không được dùng làm danh tính: service đọc lại role và trạng thái khóa từ DB. Bot phải đúng mapping `vynx_ai_bot_accounts`, không tự sửa hạn mức hoặc check-out thay admin. Không cho tài chính bot thay tiền của admin/bot.

## Luồng xử lý

```mermaid
flowchart TD
    A[SePay đã settlement / receipt provider từ chối / ủy quyền điều chỉnh] --> B[Backend kiểm tra và ký bằng chứng]
    B --> C[Đề nghị có preview số dư và watermark sổ giao dịch]
    C --> D{Ai duyệt?}
    D -->|Human admin| E[Xác nhận thủ công]
    D -->|AI ngoài ca| F[Đúng danh tính, quyền, policy và không có admin check-in]
    F --> G[Kiểm tra tổng theo đơn và tổng ngày]
    G --> H[Kiểm tra chữ ký, hạn dùng, nguồn dữ liệu và preview]
    E --> H
    H --> I[Transaction InnoDB: tiền + invoice + consume proof + request + audit]
    I --> J[Commit đúng một lần]
    H -->|Thiếu/sai/stale| K[Không thay đổi tiền, chờ admin]
```

Bằng chứng có thời hạn 30 phút; preview tối đa 15 phút. Thay policy, số dư, lịch sử ví hoặc nguồn invoice làm preview không còn dùng được. Worker không tự làm mới preview để lách yêu cầu đối soát. Một source/action có một bằng chứng; bằng chứng đã sử dụng không được cấp lại để cộng tiền lần hai.

Ca trực sử dụng cùng hàng `vynx_support_dispatch` với check-in/check-out. Duyệt AI khóa hàng này và kiểm tra lại nhân viên trực, không suy luận từ trạng thái online của trình duyệt. Nếu không có bảng/hàng ca trực, không tự duyệt.

Nếu ghi audit lỗi hoặc bất kỳ bước settlement nào lỗi, transaction rollback cả tiền, hóa đơn, tiêu thụ bằng chứng và trạng thái đề nghị. Không được thử cộng tiền thủ công để “bù” khi chưa xem audit.

## Cài đặt và vận hành

Chỉ triển khai sau khi đối chiếu source production, backup và chạy các test dưới đây. Không import lại schema của shop.

1. Áp dụng migration bổ sung `backend/migrations/20261013_ai_finance.sql`, sau các migration account/ca trực/checkout/reconciliation đã có. Migration không reset tài khoản, session, ví hoặc đơn cũ; chạy lại không tự bật automation.
2. Thêm khóa xác minh riêng vào môi trường PHP/CLI phía server. Giữ nguyên các biến bridge, database, CAPTCHA và secret đang dùng. Không cần gửi khóa cho Meow-AI.
3. Dùng trang `/cpanel/meow-finance` của human admin để kiểm tra quyền/hạn mức. Ban đầu vẫn để tự duyệt **tắt**.
4. Nếu cần điều chỉnh, quản trị viên vận hành cấp ủy quyền bằng CLI sau khi kiểm tra hồ sơ nghiệp vụ; không cấp lệnh này cho khách hoặc model:

```text
php scripts/issue-meow-finance-evidence.php --admin=ID_HUMAN_ADMIN --invoice=ID_HOA_DON --action=credit --amount=SO_TIEN --confirmed
php scripts/issue-meow-finance-evidence.php --admin=ID_HUMAN_ADMIN --invoice=ID_HOA_DON --action=debit --amount=SO_TIEN --confirmed
```

`--confirmed` nghĩa là người vận hành đã xác minh và ủy quyền **đúng nghiệp vụ**, không phải chỉ “đã thấy ảnh khách gửi”. Tiền điều chỉnh không được vượt giá trị hóa đơn; chỉ invoice **paid** mới làm căn cứ điều chỉnh, không dùng đơn unpaid/cancelled để né đối soát. CLI không thay đổi số dư, chỉ cấp căn cứ. Không cấp lại source đã dùng hoặc tự gia hạn proof hết hạn.

```text
php scripts/issue-meow-finance-evidence.php --admin=ID_HUMAN_ADMIN --refund-key=OPERATION_KEY --confirmed
php scripts/process-meow-finance.php
```

Worker xử lý tối đa 20 bằng chứng/lần, rate đề nghị 10/phút/tài khoản; xoay lượt retry để bằng chứng stale không chặn mãi các bằng chứng khác. Worker không tạo bằng chứng từ chat; chỉ tự phát hiện receipt VPS bị từ chối do backend lưu và xử lý những bằng chứng đã ký.

Sau dry-run bằng dữ liệu giả và đối soát kết quả, có thể cài worker CLI chạy mỗi phút bằng Task Scheduler/cron, với môi trường riêng có khóa xác minh và khóa vận hành tối thiểu. Không cài task tự duyệt trong lần bổ sung mã nguồn này.

Để dừng: tắt `Tự duyệt ngoài ca` hoặc dừng scheduled worker. `Quyền tài chính của bot` tắt sẽ chặn đọc/tạo/duyệt bằng API bot, và chat không còn nhận snapshot tài chính mới. Admin vẫn xem được trạng thái để đối soát.

## API và dữ liệu

`/model/admin/meow-finance`: session đăng nhập đã xác minh, `GET`/`POST`, POST bắt buộc CSRF, body tối đa 8 KiB, response private/no-store. Không sử dụng bridge key để bỏ qua đăng nhập.

| Method/action | Đầu vào | Quyền |
| --- | --- | --- |
| GET `state` | Không nhận SQL, URL hoặc lựa chọn bảng | Admin hoặc bot còn quyền; trả 50 giao dịch/đề nghị/audit gần nhất theo projection |
| POST `propose` | `evidence_id`, nonce 32 hex | Dữ liệu tiền/khách/action lấy từ proof, không lấy từ HTTP |
| POST `approve` | `id`, `confirmed=1` | Human admin, hoặc bot đúng owner ngoài ca và trong hạn mức |
| POST `reject` | `id`, `confirmed=1` | Admin hoặc bot đúng owner; không thay đổi tiền |
| POST `policy` | Quyền đọc, tự duyệt, hai hạn mức, xác nhận | Chỉ human admin |

Các bảng mới: `vynx_ai_finance_policy`, `vynx_ai_finance_evidence`, `vynx_ai_finance_requests`, `vynx_ai_finance_audit`. Audit ghi actor/action/số tiền/ngày/người thực hiện là AI hay human và snapshot phiên bản/hạn mức. FK không xóa dây chuyền dữ liệu tài chính.

Chat admin nhận tối đa 5 giao dịch mới nhất và policy/budget, kèm source/time/scope `finance_only`. Không gửi chữ ký, hash, mật khẩu, token, memo thanh toán, email, thông tin ngân hàng hay CCCD. Phía Meow vẫn là `vynx_admin_v1` chat-only; không đổi persona, prompt cốt lõi hay memory toàn cục. Chat hỗ trợ khách không nhận snapshot tài chính admin.

## Kiểm thử và giới hạn

```text
php tests/ai-finance.php
php tests/checkout-http.php --demo --meow-only --browser
php tests/vps-checkout.php
php tests/checkout-http.php --demo
php tests/support-chat-http.php --ai
php tests/meow-ai.php
php tests/auth-security.php
php tests/sepay-security.php
```

Các bộ integration dùng schema tạm tên ngẫu nhiên, tài khoản/secret giả, provider giả; tự dọn riêng dữ liệu test. Không thay tiền production. Playwright kiểm tra admin/bot, sáng/tối, 1440/768/390/320px, dialog hủy/xác nhận, không tràn ngang trang.

Kết quả kiểm thử ngày 13/10/2026: integration tài chính **68/68**, HTTP và browser Meow/tài chính **70/70**, hỗ trợ khách + AI **86/86**, checkout VPS **41 kiểm tra**, HTTP checkout demo/đối soát **41/41**, policy/auth Meow **21/21**, bảo mật đăng nhập **37 kiểm tra**, SePay **18 kiểm tra**, API Meow Bun **7/7**. PHP lint, JavaScript syntax và `git diff --check` đạt. Các con số này là kiểm thử cục bộ với fixture, không phải xác nhận production đã triển khai.

Đây là lớp tài chính có kiểm soát, **không phải toàn bộ nâng cấp console/knowledge của Meow đã hoàn thành**. Chưa có chuyển khoản ngân hàng, hoàn hosting/cronjob, auto duyệt service live thành công khi thiếu bằng chứng cấp phát, hoặc tự xử lý `vps_order_workflow` mới. Các trường hợp đó phải chờ executor/verifier tương ứng, không fallback sang SQL hay ví trực tiếp. Một proof điều chỉnh có ủy quyền không được dùng để né trạng thái của đơn đang chờ cấp phát.

Không thể cam kết hệ thống tuyệt đối không có lỗ hổng. Trước khi bật production cần review nguồn bằng chứng, quyền của người vận hành, key storage, lịch ca trực và cảnh báo/audit. Nhật ký lần làm: [MEOW_AI_FINANCE_LOG.md](MEOW_AI_FINANCE_LOG.md).
