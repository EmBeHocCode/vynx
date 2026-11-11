# Công việc tiếp theo

Lưu theo hồ sơ **29/10/2026**, tiếp tục khi người dùng yêu cầu. Đây là bàn giao, không phải lịch tự chạy. Đợt dọn tài liệu chưa sửa các lỗi dưới đây, không commit/deploy hoặc gọi model.

## 1. Không làm lại phần đã hoàn thành

Dashboard số giao dịch/doanh số Cloud VPS theo tháng và tình trạng VPS đã deploy `vynx-dashboard-20261029-e9a61c1e`. Tình trạng có link bộ lọc; sắp hết hạn là tập con active. Ảnh cũ nói panel này còn thiếu không còn là backlog mới.

Doanh số chỉ live có chứng cứ, tách demo/chưa xác minh. Tháng không có giao dịch hợp lệ bằng 0; DB lỗi không giả 0. Chưa tính lợi nhuận khi thiếu giá vốn. Không tạo dữ liệu giao dịch trong DB thật để slide có số.

## 2. Thứ tự sửa, tối đa một nhóm tại một thời điểm

| Ưu tiên | Việc | Tiêu chí nghiệm thu |
| --- | --- | --- |
| 1 / P1 | Giữ và phục hồi đúng ý định mua sau mất response/reload | Cùng key qua uncertain outcome, tra trạng thái có ownership; retry không trừ tiền/cấp phát lại; chỉ tạo key mới khi mua thêm rõ ràng |
| 2 / P2 | Xác nhận lại giá mọi đơn | Giá đổi không giữ tiền/gọi provider; trả quote mới; backend vẫn tự tính tiền, bao gồm đơn không coupon |
| 3 / P2 | Hiện checkout trực tiếp review cho khách | Dùng checkout nguồn chính, queue tùy chọn; hiện tiền giữ và chờ đối soát dù chưa có service/queue; không yêu cầu trả lại |
| 4 | Email failed và nhóm việc cần xử lý | Chẩn đoán bằng cấu hình/log che dữ liệu, dùng đúng `smtp_host`; không tự gửi lại. Rà rồi bổ sung ticket chưa trả lời/đơn lỗi/review/refund có link riêng, không gộp vào doanh số |
| 5 | Dashboard reseller tiếp theo | So tháng trước, số khách mua thực, gói bán chạy; Hosting/Cronjob chỉ thêm khi có chứng cứ billing; lợi nhuận đợi giá vốn đủ |

## 3. Bắt đầu mục 1

1. Xem Git diff và file production tương ứng, không mất các thay đổi tìm kiếm/CSRF/quyền có sẵn.
2. Đọc `frontend/pages/vps/index.php` và `backend/services/vps_checkout.php`; tìm lifecycle `pendingVpsOrderKey`, status và ownership.
3. Sửa setup test `tests/order-retry-audit.cjs` để đăng nhập/chấp thuận policy tới checkout thực sự. Chưa tới checkout là INCONCLUSIVE, không sửa mù assertion.
4. Thử response-loss sau commit, reload, retry, nhiều tab/đổi user và mua thêm chủ động bằng fixture. Kết quả provider chưa rõ không được tự gửi lại/hoàn tiền.
5. Chạy regression checkout/workflow và audit; review ứng viên trước khi xin deploy. Không xóa hai assertion đỏ về giá/hiển thị chờ.

Chi tiết vị trí, cách tái hiện và hạn chế bằng chứng ở [KIEM_THU_VA_HAN_CHE.md](KIEM_THU_VA_HAN_CHE.md). Baseline audit HTTP 23/25; P1 mới code-confirmed risk, chưa có browser double-charge thành công.

## 4. Meow-AI sau nhóm giao dịch

Bot không thuộc bản sửa audit checkout. Khi quay lại, ưu tiên kiểm tra chat khách/admin trên web đã deploy với dữ liệu giả, chấm tư vấn có nguồn, hướng dẫn/sự cố an toàn và báo cáo đọc đúng quyền. Giữ chào hỏi/đổi chủ đề tự nhiên; không thêm vô số mẫu vá từng câu.

Không hứa live catalog, SLA/backup/managed/hoàn tiền khi chưa có nguồn duyệt. Chưa nối dashboard tháng sang bot thì nói rõ thay vì tự trả số khác thời gian. Cần duyệt hạn mức model thật mới; không lấy authorization lịch sử còn trong log làm quyền gọi tiếp. Xem [MEOW_AI.md](MEOW_AI.md).

## 5. Điểm tránh nhầm khi tiếp tục

Source release đúng ở `C:/Users/Meow/.codex/visualizations/2026/10/26/vynx-catalog-release`; XAMPP đúng ở `C:/xampp/htdocs/vynx_v1.1.0`, không phải LittleCloud. Production có 4 file audit khác full hash, cần merge bảo toàn chức năng thay vì chép đè.

Worktree đã có thay đổi bot/dashboard/test trước cleanup. Không reset/revert hoặc commit lẫn toàn bộ. Không mua VPS, chuyển tiền, chạy worker thật, gửi email/model, bật live hay chạy migration chỉ để nghiệm thu tài liệu. Không tự deploy khi unit/mock đạt.

Để chuẩn bị báo cáo trước khi hoàn thiện: dùng [BAO_CAO_VA_PPT.md](BAO_CAO_VA_PPT.md) và ghi các lỗi/giới hạn còn mở trung thực. Note gốc và mapping ở [NGUON_TAI_LIEU.md](NGUON_TAI_LIEU.md).
