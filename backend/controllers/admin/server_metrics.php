<?php
/*
 * VYNX-FEATURE: WEB_SERVER_METRICS | Metrics máy chủ chạy webshop
 */
$root = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $root;
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/server_metrics.php';
ini_set('display_errors', '0');
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
// VYNX-FEATURE: WEB_SERVER_METRICS | Chỉ admin tối cao dùng GET, trả JSON no-store; đây là host webshop, không phải từng VPS khách.
$access = vynx_server_metrics_access((string)($_SERVER['REQUEST_METHOD'] ?? ''), is_array($data_user ?? null) ? $data_user : []);
// [Không để dashboard giữ phiên] Collector có thể chờ OS vài giây; đóng khóa session để các tab cùng admin vẫn thao tác được.
// Đã chụp kết quả access ở trên nhưng chưa chạy collector nếu không được phép; nhánh từ chối nằm ngay sau đây.
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
// VYNX-FEATURE: WEB_SERVER_METRICS | Nhả khóa session trước đọc metrics; polling không giữ các request khác của cùng người dùng.
if ($access !== 200) {
    http_response_code($access);
    if ($access === 405) header('Allow: GET');
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền xem thống kê hoặc yêu cầu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}
// VYNX-FEATURE: WEB_SERVER_METRICS | Service trả snapshot giới hạn, có trạng thái unavailable thay vì tự bịa số CPU/RAM.
// CHỨC NĂNG: XEM CPU/RAM/DISK MÁY CHỦ CHẠY WEBSHOP.
// Service đọc snapshot/cache để trả số liệu cho dashboard; nguồn đo là host web, không phải VPS khách.
// Không lấy được mẫu thì trả trạng thái không khả dụng, không tạo số giả để biểu đồ trông có dữ liệu.
echo json_encode(vynx_server_metrics_read($root), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
