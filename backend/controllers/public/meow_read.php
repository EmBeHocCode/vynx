<?php
/*
 * VYNX-FEATURE: AI_READ_TOOLS_STAGING | Gateway tools đọc riêng theo phiên (local/staging)
 */
require_once __DIR__ . '/../../services/meow_read_http.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// VYNX-FEATURE: AI_READ_TOOLS_STAGING | Cổng S2S chỉ mở ở test/staging, yêu cầu POST, HTTPS và khóa backend riêng.
// Kiểm tra transport trước khi nạp factory/DB; tên thư mục public không có nghĩa được gọi tool ẩn danh.
$code = vynx_meow_read_transport_gate($_SERVER['REQUEST_METHOD'] ?? '',
    !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off',
    $_SERVER['HTTP_AUTHORIZATION'] ?? '', getenv('MEOW_READ_S2S_KEY'), getenv('MEOW_READ_TOOLS_ENABLED'), getenv('APP_ENV'));
if ($code !== 200) { http_response_code($code); exit(json_encode(['error'=>'REQUEST_REJECTED'])); }
set_error_handler(static function () { throw new RuntimeException('Read backend unavailable'); });
// VYNX-FEATURE: AI_READ_TOOLS_STAGING | Không nạp bootstrap web vì bootstrap có ghi session/job/DB.
// Chỉ nhận tối đa 8 KiB + 1 byte phát hiện vượt hạn; lỗi nội bộ được đổi thành mã chung, không lộ chi tiết.
try {
    [$gateway, $facade] = vynx_meow_read_factory();
    // [Giới hạn yêu cầu tool] Đọc thêm 1 byte trên mức 8 KiB để dispatcher phát hiện quá cỡ thay vì cắt thành JSON tưởng hợp lệ.
    // Tên public là vị trí file; cổng S2S đã kiểm khóa/môi trường trước khi đến đây, không phải API đọc DB ẩn danh.
    $body = file_get_contents('php://input', false, null, 0, 8193);
    [$code,$result] = vynx_meow_read_dispatch($gateway, $facade, $_GET['meow_read_operation'] ?? '', $body);
} catch (Throwable $error) { $code = 503; $result = ['error'=>'BACKEND_UNAVAILABLE']; }
restore_error_handler();
http_response_code($code);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
