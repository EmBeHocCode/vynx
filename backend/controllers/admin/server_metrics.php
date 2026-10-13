<?php
$root = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $root;
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/server_metrics.php';
ini_set('display_errors', '0');
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('X-Content-Type-Options: nosniff');
$access = vynx_server_metrics_access((string)($_SERVER['REQUEST_METHOD'] ?? ''), $data_user ?? []);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
if ($access !== 200) {
    http_response_code($access);
    if ($access === 405) header('Allow: GET');
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền xem thống kê hoặc yêu cầu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(vynx_server_metrics_read($root), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
