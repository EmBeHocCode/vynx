<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

// VYNX-FEATURE: LEGAL_POLICIES | Cùng endpoint hỗ trợ AJAX JSON hoặc form HTML; chọn định dạng trả lỗi/redirect tương ứng.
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

// VYNX-FEATURE: LEGAL_POLICIES | Cổng đầu vào cần POST, user đăng nhập và CSRF trước khi ghi chấp thuận chính sách.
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

// VYNX-FEATURE: LEGAL_POLICIES | Chuẩn hóa đích nội bộ qua legal_safe_redirect để không điều hướng tùy ý ra website khác.
// [Sau đồng ý chính sách sẽ đi đâu?] Chỉ giữ đích nội bộ đã lọc; không tin URL chuyển tiếp khách tự đưa vào form.
// nextPath dùng cho cả phản hồi JSON và điều hướng HTML nên hai kiểu gửi form đi cùng một đích.
$nextPath = legal_safe_redirect((string)($_POST['next'] ?? '/home'));
$errorRedirect = '/policies/consent?next=' . rawurlencode($nextPath);

if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    $respondError('Bạn cần xác nhận Điều khoản sử dụng và Chính sách bảo mật để tiếp tục.', 422, $errorRedirect);
}

$context = (string)($_POST['context'] ?? '') === 'console_entry'
    ? 'console_entry'
    : 'account_consent';

if ($context === 'console_entry') {
    // VYNX-FEATURE: LEGAL_POLICIES | Console yêu cầu challenge đã lưu trong session và chờ đủ 5 giây, không tin đồng hồ client.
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

    // [Đếm thời gian phía server] Tính từ lúc challenge được lưu trong session, không dựa vào số giây client báo.
    // Sửa đồng hồ hoặc mở khóa nút bằng DevTools không thay được startedAt này.
    if ((microtime(true) - $startedAt) < 5) {
        $respondError('Vui lòng chờ đủ 5 giây trước khi xác nhận.', 429);
    }
}

// VYNX-FEATURE: LEGAL_POLICIES | Lưu chấp thuận terms/privacy theo phiên bản hiện hành và context; lỗi lưu thì không cho đi tiếp.
// [Bằng chứng chấp thuận] Ghi user nào đồng ý phiên bản terms/privacy nào và trong ngữ cảnh nào.
// Chỉ sau lưu thành công mới tiêu thụ challenge và cho đi tiếp; không chỉ đánh dấu checkbox ở trình duyệt.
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
    // VYNX-FEATURE: LEGAL_POLICIES | Chỉ tiêu thụ challenge sau khi đã lưu; sau đó JSON/HTML dùng chung đích đã lọc.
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
