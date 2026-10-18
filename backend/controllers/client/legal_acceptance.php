<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

$wantsJson = (string)($_POST['response_mode'] ?? '') === 'json'
    || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

$respondError = static function (string $message, int $statusCode = 422, string $redirect = '/policies/consent') use ($wantsJson): void {
    if ($wantsJson) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'msg' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $_SESSION['legal_error'] = $message;
    header('Location: ' . $redirect);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($wantsJson) {
        $respondError('Phương thức không được hỗ trợ.', 405);
    }
    http_response_code(405);
    exit('Method Not Allowed');
}

if (!$user || empty($data_user)) {
    $respondError('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 401, '/login');
}

$submittedToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    $respondError('Phiên xác thực đã hết hạn. Vui lòng tải lại trang và thử lại.', 419);
}

$nextPath = legal_safe_redirect((string)($_POST['next'] ?? '/home'));
$errorRedirect = '/policies/consent?next=' . rawurlencode($nextPath);

if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    $respondError('Bạn cần xác nhận Điều khoản sử dụng và Chính sách bảo mật để tiếp tục.', 422, $errorRedirect);
}

$context = (string)($_POST['context'] ?? '') === 'console_entry'
    ? 'console_entry'
    : 'account_consent';

if ($context === 'console_entry') {
    $challengeToken = (string)($_POST['challenge_token'] ?? '');
    $challenges = is_array($_SESSION['legal_console_challenges'] ?? null)
        ? $_SESSION['legal_console_challenges']
        : [];
    $startedAt = (float)($challenges[$challengeToken] ?? 0);

    if (
        $challengeToken === ''
        || $startedAt <= 0
    ) {
        $respondError('Phiên xác nhận không hợp lệ. Vui lòng tải lại trang.', 422);
    }

    if ((microtime(true) - $startedAt) < 5) {
        $respondError('Vui lòng chờ đủ 5 giây trước khi xác nhận.', 429);
    }
}

$saved = legal_record_acceptances(
    $db,
    (int)$data_user['id'],
    ['terms', 'privacy'],
    $context
);

if (!$saved) {
    $respondError('Không thể lưu xác nhận chính sách. Vui lòng thử lại.', 500, $errorRedirect);
}

if ($context === 'console_entry') {
    unset($_SESSION['legal_console_challenges'][$challengeToken]);
}

if ($wantsJson) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'status' => 'success',
        'msg' => 'Đã lưu xác nhận chính sách.',
        'redirect' => $nextPath,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

header('Location: ' . $nextPath);
exit;
