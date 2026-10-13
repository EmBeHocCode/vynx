# Nhật ký mở rộng tài chính Meow-AI / Vynx

Múi giờ: Asia/Ho_Chi_Minh (UTC+07:00). Đây là log của nhánh công việc tài chính, không sửa lịch sử các phase trước.

## 2026-10-13 21:11:31 +07:00 - Checkpoint mã nguồn và test

Chủ shop chốt AI ngoài ca: 1.000.000 VNĐ/đơn, 5.000.000 VNĐ/ngày; cộng/trừ/hoàn/xác nhận có bằng chứng riêng. Nguồn tiền là giao dịch Vynx, không truy cập tài khoản ngân hàng.

- Thêm policy, signed evidence, preview/request, audit; khóa transaction và cộng dồn hạn mức chống split/race/replay.
- Thêm tài chính bot/admin có session/CSRF, giới hạn role, projection dữ liệu sạch; bot không tự cấp quyền hoặc ký proof.
- SePay giữ settlement cũ, chỉ bổ sung proof xác nhận sau commit tài chính trong cùng transaction. Không cộng nạp lần hai.
- Dùng lại primitive settlement VPS cho refund receipt từ chối; timeout không coi là bằng chứng hoàn.
- Thêm worker CLI ngoài ca, ủy quyền điều chỉnh CLI, snapshot tài chính có source/time cho chat admin; không thay persona/memory Meow và không đưa tài chính vào public support.

Đã có 66/66 test tài chính đạt; regression checkout transaction, auth và SePay đạt. Kiểm thử browser/HTTP cuối và log kết quả được ghi thêm sau khi hoàn tất. Chưa deploy, chưa bật tự duyệt production, chưa cài lịch worker. Secret mẫu chỉ dùng trong database test tạm.

## 2026-10-13 21:32:23 +07:00 - Hoàn tất kiểm thử HTTP/browser

- Integration tài chính: 68/68. HTTP + browser Meow/tài chính: 70/70; database test riêng đã được dọn sau chạy.
- Browser tài chính đạt 16 tổ hợp admin/bot, sáng/tối và desktop/tablet/mobile/320px; kiểm tra tương phản, giới hạn scroll, hủy/xác nhận. Sửa lỗi thiếu stylesheet trên layout bot và nền/chữ thiếu tương phản ở theme sáng.
- Regression đạt: hỗ trợ khách + AI 86/86; checkout VPS 41 kiểm tra; HTTP demo/đối soát 41/41; policy/auth Meow 21/21; auth-security 37 kiểm tra; SePay 18 kiểm tra; API Meow Bun 7/7.
- Rà soát chống sửa bằng chứng, stale preview, replay, chia nhỏ yêu cầu, race hạn mức, thu hồi role/quyền, ca trực, số dư âm/overflow và rollback khi audit lỗi. Ngày ngân sách dùng Asia/Ho_Chi_Minh và được chốt cùng lần thực thi/audit.
- Chưa deploy, chưa cài scheduled worker, chưa bật tài chính tự động production. Nâng cấp console/knowledge toàn shop vẫn chưa hoàn tất. Không thay đổi source/persona/memory Meow trong đợt này; không đưa thay đổi VPS song song vào commit tài chính.
