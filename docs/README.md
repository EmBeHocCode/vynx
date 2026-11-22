# Tài liệu VynxCloud

Mục lục cập nhật **22/11/2026**. Đọc ngày/phạm vi trong từng tài liệu; hồ sơ tháng 10 không tự trở thành kết quả kiểm thử toàn website ở thời điểm hiện tại.

**Đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

## Đọc theo nhu cầu

| Cần làm | Tài liệu |
| --- | --- |
| Viết báo cáo, chuẩn bị PPT và demo | [Báo cáo và PPT](BAO_CAO_VA_PPT.md) |
| Mở bản demo Azure qua Tailscale, hiểu bộ dữ liệu giả và giới hạn | [Bản demo trình bày ngày 20/11](BAN_DEMO_TRINH_BAY.md) |
| Giải thích source, database, quyền và nghiệp vụ | [Kiến trúc và nghiệp vụ](KIEN_TRUC_VA_NGHIEP_VU.md) |
| Trình bày khả năng và giới hạn của bot | [Meow-AI](MEOW_AI.md) |
| Trích kết quả kiểm thử, lỗi còn mở, hạn chế | [Kiểm thử và hạn chế](KIEM_THU_VA_HAN_CHE.md) |
| Cài local, vận hành, tìm release và evidence | [Vận hành](VAN_HANH.md) |
| Tiếp tục sửa theo thứ tự ưu tiên | [Công việc tiếp theo](CONG_VIEC_TIEP_THEO.md) |
| Tra note cũ đã được gộp vào đâu | [Nguồn tài liệu](NGUON_TAI_LIEU.md) |
| Hiểu phạm vi VPS/Hosting và nền Commerce | [Audit và kế hoạch 21/11](VYNXCLOUD_COMMERCE_AUDIT_AND_PLAN_2026-11-21.md) |
| Cart/Order và các bước nghiệm thu | [Bàn giao Phase 1](VYNXCLOUD_COMMERCE_PHASE1_HANDOFF_2026-11-21.md), [nghiệm thu](VYNXCLOUD_COMMERCE_PHASE1_ACCEPTANCE_2026-11-21.md) |
| Wallet/QR trước kết nối cấp dịch vụ | [Mốc bàn giao Phase 2](VYNXCLOUD_COMMERCE_PHASE2_HANDOFF.md) |
| Hiện trạng Payment/Provisioning/cọc, test và dormant deploy | [Bàn giao go-live 22/11](VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md) |
| Mã email và cảnh báo tài khoản | [Khôi phục/xác nhận hồ sơ](XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md), [bảo mật/hỗ trợ nhanh](HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md) |

## Quy tắc dùng tài liệu

- **Đã deploy** chỉ áp dụng đúng phạm vi và release có bằng chứng; không có nghĩa toàn bộ source local đã đồng bộ lên server hoặc lên GitHub.
- **Fixture/mock đạt** không chứng minh thanh toán ngân hàng, cấp VPS thật hoặc chất lượng model thật đã đạt.
- **Demo** không có SSH/RDP thật; vẫn có thể trừ ví trong nghiệp vụ mô phỏng. Không trình bày giá demo là giá live.
- **Chưa xác minh** khác với số 0. Giữ nguyên những lỗi đang mở, không xóa test đỏ để đẹp báo cáo.
- Không đưa secret, thông tin khách thật hoặc bản backup nội bộ vào slide/Git/gói deploy.

Đây là bộ tài liệu nội bộ, không thay điều khoản dịch vụ hoặc checklist go-live đã duyệt. Riêng release 22/11 deploy code dormant, Payment/Provisioning/preorder mới vẫn OFF và không áp migration production; đọc báo cáo go-live thay vì suy trạng thái từ tên tài liệu.
