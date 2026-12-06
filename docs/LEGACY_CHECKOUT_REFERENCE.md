# Checkout Legacy: Chỉ Để Tham Chiếu Tương Thích

Tách khỏi README chính ngày 01/12/2026. Baseline code đối chiếu: `5d1f9cd9`.

**Đây không phải hành trình mua mới trên Console.** Luồng mua hiện tại là [Order → Payment → Fulfillment](../README.md#checkout); không có giỏ hàng công khai và không buộc nạp ví trước. Các sơ đồ bên dưới chỉ giải thích nhóm checkout cũ còn trong source/dữ liệu, không xác nhận đã bật tất cả nhánh hoặc đã đủ điều kiện rollback production.

## 1. Trạng Thái Checkout Cũ

```mermaid
stateDiagram-v2
    [*] --> reserved: Giữ tiền và tạo checkout cũ
    reserved --> sending: Ghi dấu dispatch
    sending --> paid: Provider thành công và lưu dịch vụ
    sending --> refunded: Provider xác nhận từ chối
    sending --> review: Timeout hoặc kết quả/lưu dữ liệu chưa rõ
    review --> paid: Đối soát có căn cứ thành công
    review --> refunded: Đối soát có căn cứ từ chối
    paid --> [*]
    refunded --> [*]
```

Các trạng thái trên thuộc `vps_checkout`, không phải `commerce_orders` hoặc `commerce_payments`. `reserved` chưa chứng minh đã gửi provider; `review` không chứng minh chắc chắn thất bại. Không hoàn hoặc tạo lại tài nguyên chỉ vì timeout.

## 2. Nhánh Trực Tiếp Và Queue Cũ

```mermaid
sequenceDiagram
    actor U as Khách qua caller legacy
    participant C as Checkout controller cũ
    participant D as MariaDB
    participant W as Worker hoặc Admin legacy
    participant P as Adapter provider hoặc demo
    participant M as Mail outbox legacy
    U->>C: Cấu hình, operation key và dữ liệu xác nhận
    C->>C: Session, CSRF, hồ sơ, quyền và giá
    C->>D: Reserve: ví, ledger, invoice và checkout
    D-->>C: Commit hoặc replay cùng key
    alt Setting chờ duyệt legacy bật
        C->>D: Queue gắn operation key
        C-->>U: Đang chờ duyệt, tiền đã giữ
        W->>D: Khóa và xác minh checkout, actor, setting
        W->>P: Dispatch theo workflow cũ
        P-->>W: Kết quả hoặc trạng thái chưa rõ
        W->>D: Chốt paid, refunded hoặc review theo bằng chứng
        W->>M: Enqueue thư khi phù hợp
    else Nhánh trực tiếp legacy
        C->>D: Ghi sending
        C->>P: Dispatch ngoài transaction giữ số dư
        P-->>C: Kết quả hoặc trạng thái chưa rõ
        C->>D: Chốt paid, refunded hoặc review theo bằng chứng
        C->>M: Enqueue thư khi phù hợp
        C-->>U: Trạng thái đã xác nhận
    end
```

Đây là mô tả rút gọn; queue worker không gửi response về request HTTP cũ đã kết thúc. Gửi email lỗi không cho phép trừ ví/gọi provider thêm lần nữa. Không tuyên bố email exactly-once.

## 3. Nguồn Và Giới Hạn

| Cần tra | Source |
| --- | --- |
| Reserve/settlement và key | [vps_checkout.php](../backend/services/vps_checkout.php) |
| Queue/chờ duyệt | [vps_order_workflow.php](../backend/services/vps_order_workflow.php), [cron orders](../backend/jobs/cron/vps/orders.php) |
| Đối soát | [vps_reconciliation.php](../backend/services/vps_reconciliation.php) |
| Mail checkout cũ | [vps_order_mail.php](../backend/services/vps_order_mail.php) |
| Đối chiếu với mua mới | [commerce_payment.php](../backend/services/commerce_payment.php), [commerce_fulfillment.php](../backend/services/commerce_fulfillment.php) |

Gia hạn/nâng cấp hoặc đường dẫn legacy còn dùng cơ chế nào phải đọc đúng caller; không áp sơ đồ này cho mọi Hosting/Cronjob. Các audit cũ về retry mất response/giá thay đổi/hiển thị Review cần tái kiểm riêng trên source hiện hành, không lấy idempotency cùng key làm bảo đảm cho key mới.

Không xóa bảng, sửa lịch sử, bật flag, restore DB hoặc tự chuyển SePay/bank cron dựa trên tài liệu này.
