# Tài liệu VynxCloud

Mục lục cập nhật **01/12/2026**, theo baseline code `5d1f9cd9` trên `main`. Đọc ngày/phạm vi trong từng tài liệu; hồ sơ tháng 10 hoặc dormant deploy 22/11 không tự trở thành hiện trạng thanh toán của các release sau.

**Đề tài:** Xây dựng website thương mại điện tử cung cấp dịch vụ CloudVPS có trợ lý thông minh hỗ trợ tư vấn khách hàng và quản lý vận hành dịch vụ.

## Đọc theo nhu cầu

Điểm bắt đầu mới nhất: [README chính](../README.md), gồm bản đồ tính năng khách/Cpanel, điều kiện hồ sơ, phân biệt Order/Payment/ví/hóa đơn, cách chạy thử, kết quả kiểm chứng và backlog. Tài liệu chuyên đề bên dưới giữ bằng chứng tại từng mốc, không cần sửa ngược lịch sử của chúng.

**Kiểm tra luồng mới nhất, 02/12:** [Landing → Auth → Mua hàng → Người dùng → Cpanel](WEB_FLOW_AUDIT_2026-12-02.md). Có kết quả local/guest thực tế, lỗi còn mở và phân loại test cũ; không phải thông báo đã sửa hoặc deploy.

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
| Kiến trúc Payment/Provisioning/cọc ở mốc dormant ban đầu | [Bàn giao go-live 22/11](VYNXCLOUD_COMMERCE_GOLIVE_HANDOFF_2026-11-22.md) |
| Thanh toán đã kích hoạt, chống trùng/đối soát và worker | [Phát hành ổn định thanh toán 24/11](VYNXCLOUD_PAYMENT_STABILITY_RELEASE_2026-11-24.md) |
| Tồn hàng và đặt trước theo gói | [Phát hành stock/preorder](VYNXCLOUD_STOCK_PREORDER_RELEASE_2026-11-24.md), [cách dùng](VYNXCLOUD_STOCK_PREORDER_AND_BADGE_2026-11-24.md) |
| Demo đồ án khác nguồn NCC thế nào | [Chế độ kinh doanh](VYNXCLOUD_SALES_MODES_CONSOLE_2026-11-24.md) |
| Mã email và cảnh báo tài khoản | [Khôi phục/xác nhận hồ sơ](XAC_NHAN_EMAIL_VA_KHOI_PHUC_TAI_KHOAN.md), [bảo mật/hỗ trợ nhanh](HO_TRO_NHANH_VA_CANH_BAO_BAO_MAT.md) |

## Bổ Sung Ngày 01/12

| Nhóm | Tài liệu có nguồn |
| --- | --- |
| Tổng hợp code đã phát hành | [Các nhóm commit và phạm vi](../notes/RELEASE_BATCH_2026-12-01.md) |
| Dashboard / lịch sử toàn web | [Báo cáo tài chính](../notes/FINANCE_DASHBOARD_RELEASE_2026-12-01.md), [audit Cpanel](../notes/CPANEL_AUDIT_2026-12-01.md) |
| Hồ sơ / điều kiện mua | [Admin quản lý hồ sơ](../notes/ADMIN_USER_PROFILE_RELEASE_2026-12-01.md), [xác minh email trước mua](../notes/CHECKOUT_PROFILE_VERIFICATION_RELEASE_2026-12-01.md) |
| Riêng tư / tên Google | [Công khai/riêng tư](../notes/PROFILE_PRIVACY_AND_NAME_LAYOUT_2026-12-01.md), [nhãn tên](../notes/ACCOUNT_DISPLAY_LABEL_2026-12-01.md) |
| Rà sơ đồ / phân biệt hiện tại và legacy | [Bảng rà từng sơ đồ](README_DIAGRAM_REVIEW_2026-12-01.md), [checkout legacy tham chiếu](LEGACY_CHECKOUT_REFERENCE.md) |
| Ticket / Google / đích đăng nhập | [Ticket/Google/theme](../notes/TICKET_GOOGLE_THEME_RELEASE_2026-12-01.md), [return-to](../notes/AUTH_RETURN_SOURCE_SYNC_2026-12-01.md) |
| Sidebar / hóa đơn / sáng tối | [Theme và mục đang chọn](../notes/ADMIN_THEME_NAVIGATION_RELEASE_2026-12-01.md), [lịch sử thanh toán dịch vụ](../notes/INVOICE_NAVIGATION_2026-12-01.md) |
| Chat tạm / typing / gửi nhận xem | [Receipts](../notes/QUICK_SUPPORT_RECEIPTS_RELEASE_2026-12-01.md), [nhớ hội thoại](../notes/QUICK_SUPPORT_TEMPORARY_MEMORY_2026-12-01.md) |

## Quy tắc dùng tài liệu

- **Đã deploy** chỉ áp dụng đúng phạm vi và release có bằng chứng; không có nghĩa toàn bộ source local đã đồng bộ lên server hoặc lên GitHub.
- **Fixture/mock đạt** không chứng minh thanh toán ngân hàng, cấp VPS thật hoặc chất lượng model thật đã đạt.
- **Demo** không có SSH/RDP thật; vẫn có thể trừ ví trong nghiệp vụ mô phỏng. Không trình bày giá demo là giá live.
- **Chưa xác minh** khác với số 0. Giữ nguyên những lỗi đang mở, không xóa test đỏ để đẹp báo cáo.
- Không đưa secret, thông tin khách thật hoặc bản backup nội bộ vào slide/Git/gói deploy.

Đây là bộ tài liệu dự án, không thay điều khoản dịch vụ hoặc checklist go-live đã duyệt. Release 22/11 là dormant; các release 24/11 đã mở thanh toán và module đặt trước, rồi ngày 01/12 bổ sung hồ sơ, dashboard và chat. Gói hết hàng vẫn không được thu tiền mới chỉ vì Payment đã bật. Câu “chưa commit/push” trong note ban đầu là trạng thái tại mốc viết; đợt tổng hợp sau đó đã push lên `main`. Không dùng một báo cáo cũ để kết luận toàn bộ hệ thống hiện OFF hoặc đã ổn định 100%.
