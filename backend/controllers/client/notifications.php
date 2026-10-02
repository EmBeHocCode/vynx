<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

header('Content-Type: application/json; charset=utf-8');

function notification_respond($status, $message, array $extra = [], $httpCode = 200)
{
    http_response_code($httpCode);
    echo json_encode(array_merge([
        'status' => $status,
        'msg' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    notification_respond('error', 'Phương thức không hợp lệ.', [], 405);
}
if (empty($user) || empty($data_user['id'])) {
    notification_respond('error', 'Vui lòng đăng nhập.', [], 401);
}

$csrfToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($csrfToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    notification_respond('error', 'Phiên làm việc đã hết hạn.', [], 403);
}

$action = (string)($_POST['action'] ?? 'list');
$userId = (int)$data_user['id'];
$isAdmin = (string)($data_user['level'] ?? '') === 'admin';

if ($action === 'mark_read') {
    notification_mark_read($db, $userId, max(0, (int)($_POST['notification_id'] ?? 0)));
} elseif ($action !== 'list') {
    notification_respond('error', 'Thao tác không hợp lệ.', [], 400);
}

$inbox = notification_load_inbox($db, $userId, $isAdmin, 12);
notification_respond('success', 'Đã đồng bộ thông báo.', $inbox);
