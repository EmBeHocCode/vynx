<?php
require_once dirname(__DIR__, 2) . '/bootstrap/init.php';
require_once dirname(__DIR__, 2) . '/services/deposit_status.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function deposit_status_response(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    deposit_status_response(['status' => 'error'], 405);
}
if (empty($user) || empty($data_user['id']) || !empty($data_user['banned'])) {
    deposit_status_response(['status' => 'error', 'msg' => 'Vui lòng đăng nhập.'], 401);
}

$bankId = filter_var($_GET['bank'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$after = isset($_GET['after']) ? filter_var($_GET['after'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) : null;
if ($bankId === false || $after === false) {
    deposit_status_response(['status' => 'error', 'msg' => 'Thông tin thanh toán không hợp lệ.'], 400);
}

// This endpoint only reads committed invoices for the authenticated customer.
$userId = (int)$data_user['id'];
session_write_close();
try {
    $bank = $db->get_row_safe('SELECT `short_name` FROM `bank` WHERE `id` = ? AND `status` = 1', [$bankId]);
    if (!$bank) {
        deposit_status_response(['status' => 'error'], 400);
    }
    deposit_status_response(deposit_payment_state($db, $userId, $after, (string)$bank['short_name']));
} catch (Throwable $exception) {
    error_log('Deposit status failed: ' . $exception->getMessage());
    deposit_status_response(['status' => 'error', 'msg' => 'Chưa thể kiểm tra thanh toán.'], 503);
}
