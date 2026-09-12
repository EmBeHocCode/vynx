<?php
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/bootstrap/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!$user || empty($data_user)) {
    header('Location: /login');
    exit;
}

$submittedToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    $_SESSION['legal_error'] = 'Phiên xác thực đã hết hạn. Vui lòng thử lại.';
    header('Location: /policies/consent');
    exit;
}

$nextPath = legal_safe_redirect((string)($_POST['next'] ?? '/home'));
if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    $_SESSION['legal_error'] = 'Bạn cần xác nhận Điều khoản sử dụng và Chính sách bảo mật để tiếp tục.';
    header('Location: /policies/consent?next=' . rawurlencode($nextPath));
    exit;
}

$saved = legal_record_acceptances(
    $db,
    (int)$data_user['id'],
    ['terms', 'privacy'],
    'account_consent'
);

if (!$saved) {
    $_SESSION['legal_error'] = 'Không thể lưu xác nhận chính sách. Vui lòng thử lại.';
    header('Location: /policies/consent?next=' . rawurlencode($nextPath));
    exit;
}

header('Location: ' . $nextPath);
exit;

