# Tài liệu VynxCloud

Đối chiếu hồ sơ đến **29/10/2026**, không phải kết quả kiểm thử lại toàn website hôm nay.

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

## Quy tắc dùng tài liệu

- **Đã deploy** chỉ áp dụng đúng phạm vi và release có bằng chứng; không có nghĩa toàn bộ source local đã đồng bộ lên server hoặc lên GitHub.
- **Fixture/mock đạt** không chứng minh thanh toán ngân hàng, cấp VPS thật hoặc chất lượng model thật đã đạt.
- **Demo** không có SSH/RDP thật; vẫn có thể trừ ví trong nghiệp vụ mô phỏng. Không trình bày giá demo là giá live.
- **Chưa xác minh** khác với số 0. Giữ nguyên những lỗi đang mở, không xóa test đỏ để đẹp báo cáo.
- Không đưa secret, thông tin khách thật hoặc bản backup nội bộ vào slide/Git/gói deploy.

Đây là bộ tài liệu nội bộ được gộp từ note cũ, không phải điều khoản dịch vụ mới hoặc tài liệu nghiệp vụ đã được chủ shop phê duyệt đầy đủ. Lượt dọn tài liệu không sửa runtime, database, bot, commit hoặc deploy.
