<?php
// VYNX-FEATURE: VPS_FULFILLMENT | Worker chỉ CLI: xử lý hàng chờ theo policy; không cho HTTP kích hoạt auto-approve.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI scheduler only'); }
require_once dirname(__DIR__,3) . '/bootstrap/init.php';
require_once dirname(__DIR__,3) . '/services/vps_order_workflow.php';
session_write_close();
// VYNX-FEATURE: VPS_FULFILLMENT | Nhả session rồi gọi tick; quyền bot/cờ tự duyệt được service đọc lại, không do câu chat quyết định.
// [Hai hàng chờ riêng] orders cấp dịch vụ, mail gửi kết quả sau đó; thư lỗi không làm đơn được cấp lại.
// Cần scheduler gọi bằng PHP CLI; script không tự chạy chỉ vì khách mở trang mua.
$summary = ['orders'=>vynx_vps_orders_tick($db)];
// VYNX-FEATURE: NOTIFICATIONS | Gửi mail hàng chờ là bước riêng sau xử lý đơn; SMTP tắt không có nghĩa được tạo lại/thu tiền lại.
if (vynx_smtp_config($db)['enabled']) {
    $summary['mail'] = vynx_vps_mail_tick($db, static fn(array $message) => vynx_vps_mail_send($db,$message));
}
echo json_encode($summary,JSON_UNESCAPED_UNICODE) . PHP_EOL;
