# Bàn giao kiến thức Vynx cho Meow-AI

**Ngày rà soát: 07/11/2026 (Asia/Bangkok). Chỉ kiểm kê source, không sửa/deploy ứng dụng.**

## Đọc file nào

| File | Mục đích |
| --- | --- |
| `VYNX_FEATURE_INVENTORY.json` | 69 mục nghiệp vụ; quyền, route, luồng, trạng thái, kiểm tra, dữ liệu realtime và ranh giới website/AI; 24 FAQ mẫu; 10 tình huống lỗi; nơi sinh câu trả lời. |
| `SOURCE_VERIFICATION.json` | Manifest 216 file + SHA-256, so sánh production, 129 route và các anchor quan sát. Đây không phải chứng chỉ triển khai hay runtime test. |
| `VYNX_KNOWLEDGE_CANDIDATE.json` | 30 record theo schema bot hiện tại. **Tất cả là local_only để chờ review, không tự có hiệu lực.** Không chứa giá/số dư/giao dịch thật. |

## Nguồn đúng và mức xác minh

Repo: https://github.com/EmBeHocCode/vynx.git. Source local: `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`.
Base commit: `5e8f8a9592ddd68c4a05d1d9c367bd385aee647c`; working tree đã dirty trước lần kiểm kê. Không lấy checkout MVC LittleCloud khác làm bản production và không reset/revert thay đổi có sẵn.

Production đối chiếu chỉ đọc: `C:/Sites/VynxCloud` trên Azure Windows, website `https://vynxcloud.me`. Git HEAD production **chưa xác minh**; không gán base commit local thành release đã deploy.

| Bằng chứng | Kết quả |
| --- | --- |
| 216 file source đã đối chiếu | 42 khớp byte; 119 chỉ khác UTF-8 BOM/CRLF; 45 khác nội dung; 10 chưa có trên production |
| 129 binding Windows router | 127 có mapping và target; 2 mapping còn nhưng target thiếu |
| 69 feature records | 49 production_source_verified; 19 local_only; 1 unknown |
| Runtime feature test | Không thực hiện; mọi runtime_status để unknown |

Normal hóa chỉ bỏ BOM và đổi CRLF thành LF, không bỏ khoảng trắng hay suy luận tương đương ngữ nghĩa. Các file khác nội dung phải xem là chưa chứng minh thân code local đang chạy. Hash là snapshot trong một khoảng thời gian, không phải atomic release snapshot. Kiểm tra source không kiểm tra DB/schema, cấu hình bí mật hoặc hiệu quả runtime.

## Các phân biệt bắt buộc

1. Nạp ví khác doanh số dịch vụ; `invoices` phục vụ giao dịch nạp, `tbl_invoices` phục vụ hóa đơn dịch vụ. Báo cáo tháng chỉ cộng VPS live đã khớp checkout, gồm mua/gia hạn/nâng cấp; tách demo/unverified, chưa tính lợi nhuận.
2. VPS demo không có VM/SSH/RDP thật. Hosting demo local dùng ví mô phỏng riêng nhưng file adapter/mode/notice chưa có trên production; không mặc định VPS demo dùng ví đó. Cronjob vẫn có phụ thuộc AgencyAPI.
3. Website có nút/API không có nghĩa chatbot có quyền dùng. Đọc số liệu, mutation tài chính và tài khoản ai_bot là những phạm vi riêng; không suy ra tự duyệt/tự cộng tiền đang bật.
4. `/features` và `/model/admin/withdraw` có mapping nhưng target thiếu trên production. Không hướng dẫn khách mở chúng. Handler khách chuyển hoa hồng về ví chính không phải rút ngân hàng.
5. Tài liệu không chứa chính sách active, giá, tồn kho, số dư hoặc trạng thái khách hàng. Khi thiếu nguồn phải nói chưa xác minh, không bịa và không coi lỗi truy vấn là số 0.

## PHP, model và hiển thị

Xem `reply_ownership` trong inventory để tìm đúng lớp cần điều chỉnh:

- **PHP trực tiếp:** `backend/services/meow_readonly.php`: `vynx_ai_readonly_navigation` (dòng 19), `vynx_ai_readonly_quote` (101), `vynx_ai_readonly_report` (147), điều phối `vynx_ai_readonly_reply` (179). File đã khớp source production. Các câu trả từ nhánh này **không qua Gemini/Groq**, sửa prompt bot không đổi chúng.
- **Bridge admin:** source production quan sát hook read-only ở dòng 206, request bridge POST ở 210 của `backend/services/meow_ai.php`; context chat_only và phần finance do backend cấp. File local khác production nên dùng đúng anchor production, không nhầm số dòng local.
- **Bridge hỗ trợ:** source production `backend/services/support_ai.php` hook read-only ở 107, bridge POST ở 109; context public_support_only và live_data_available=false. Có thể có direct catalog read của PHP trước bridge; không suy ra LLM được xem toàn DB.
- **Hiển thị:** admin production `frontend/public/assets/js/meow-ai-admin.js:72` đặt `textContent = item.content`; support `landing-support-chat.js:356` đặt nội dung bằng textContent. Chưa thấy Markdown transform ở điểm render nội dung. Không coi dấu Markdown hiện nguyên là lỗi hiểu nghiệp vụ; không đổi sang innerHTML chưa kiểm soát. Không sửa renderer trong công việc này.

Nhánh staging gateway chỉ có ở local và bị gate môi trường/cờ riêng. Không bật tools, đổi contract hoặc coi gateway đó là production agent đang chạy.

## Nhập sang bot

1. Phía bot đọc inventory/provenance, review nội dung theo audience và đối chiếu 15 record hiện có (số lượng có thể đổi trong chat bot). Merge/replace factKey trùng nghĩa; không append mù hoặc nạp nguyên inventory.
2. Candidate tương thích `apps/bot/src/infrastructure/ai/context/knowledge.ts` và `navigation.ts` đã đọc ở `E:/Meow-AI`. Chỉ promote record đã duyệt sang verified; local_only/draft cố ý không được loader chọn. Candidate hết hạn sau 14 ngày tính từ checkedAt, phải rà lại khi source thay đổi.
3. Loader hiện giới hạn 4 record/6500 ký tự mỗi lượt, audience/verification/expiry và xung đột factKey. Vì vậy cần record nhỏ theo tình huống, không gom thành system prompt dài. Bundle runtime phải ở ngoài webroot/repo theo quy tắc loader và chỉ cài trong thao tác được duyệt riêng.
4. Kiến thức tĩnh không cấp tool, không phải fine-tuning và không thay snapshot realtime. FAQ là **đề xuất biên tập** lịch sự/gần gũi/đủ ý, không phải nguyên văn phản hồi hiện đang chạy. Chưa gọi model để chấm văn phong.
5. Trước nghiệm thu, test riêng: public/customer/admin, stale/missing/empty data, demo/live, PHP direct vs bridge/guard, plain-text renderer. Chưa có ca runtime nào được ghi thành đạt ở bộ tài liệu này.

Phía bot báo đã deploy commit `504bbc4` cho giọng web/guard và 367 tests; đây là thông tin bàn giao từ chat bot, không phải kết quả được tái xác minh trong inventory.

## Giới hạn và việc tiếp theo

Mục `missing_data_to_verify` liệt kê cấu hình runtime, chính sách đã duyệt, dữ liệu realtime theo quyền, khác biệt source và nghiệm thu end-to-end. Các legacy handler chưa chứng minh đủ CSRF/idempotency không nằm trong danh sách công cụ an toàn cho AI. Không tạo/xóa giao dịch mẫu để làm số liệu “đẹp”.

Không đọc .env/secret, token/key, session/chat thật hoặc DB khách; không gọi model/provider, migration, cài package, restart/deploy hay sửa source ứng dụng. Azure Run Command tạo log quản trị thông thường. Chỉ có artifact kiến thức và script chẩn đoán local ngoài repo được tạo.

## Kết quả kiểm tra artifact

Đạt **1.159 assertions**: JSON/ID, source file/dòng tham chiếu, không drift ở 216 file source, schema Zod thật của bot, audience public/admin, candidate chưa active, expiry/revocation/factKey xung đột và giới hạn 4 record/6500 ký tự. Validator chạy với `bun --no-env-file --no-install`, không tự nạp .env, không cài package, không gọi mạng/model và không sửa file bot. Đây là kiểm tra dữ liệu bàn giao, không phải 1.159 ca nghiệm thu tính năng web hoặc chất lượng hội thoại.

Bằng chứng production bổ sung: `meow_ai.php:207` chỉ vào bridge khi `$text === null`; `support_ai.php:108` trả ngay khi `$direct !== null`. Lưu đầy đủ trong `direct_branch_production_evidence`/`direct_branch_anchors`; không coi prompt model là nơi chỉnh các câu PHP đó.

**Bước tiếp theo:** phía Meow-AI review candidate, chọn record public đã đủ nguồn để nhập trước; chưa tự cài lên server hoặc bật tools.

