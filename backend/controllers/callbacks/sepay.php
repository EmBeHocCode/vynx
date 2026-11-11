<?php
/*
 * VYNX-FEATURE: PAYMENT_SETTLEMENT | Tiếp nhận và đối soát nạp ngân hàng
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/sepay_security.php';
require_once $__vynxRoot . '/backend/services/sepay_payment.php';

ini_set('display_errors', '0');

header('Content-Type: application/json; charset=UTF-8');

function sepay_json_response(bool $success, string $message = '', int $httpCode = 200, array $extra = []): void
{
    http_response_code($httpCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// VYNX-FEATURE: PAYMENT_SETTLEMENT | Đọc header ở các cách PHP/webserver có thể truyền vào, kể cả REDIRECT_HTTP_AUTHORIZATION sau rewrite.
function sepay_header_value(string $name): string
{
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER[$serverKey])) {
        return trim((string)$_SERVER[$serverKey]);
    }

    if (strtolower($name) === 'authorization' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim((string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $headerName => $value) {
            if (strcasecmp((string)$headerName, $name) === 0) {
                return trim((string)$value);
            }
        }
    }

    return '';
}

function sepay_extract_user_id(array $payload, string $memoPrefix): int
{
    return sepay_payment_user_id($payload, $memoPrefix);
}

// VYNX-FEATURE: NOTIFICATIONS | Sau commit, thông báo UI/Pusher/hoa hồng-Telegram chạy tách các try; lỗi thông báo không rollback nạp ví đã chốt.
function sepay_notify_success(array $user, string $method, float $amount, float $received, int $invoiceId): void
{
    global $db;

    try {
        if (!notification_create($db, (int)$user['id'], 'billing', 'Nạp tiền thành công',
            'Đã cộng ' . format_cash($received) . 'đ từ ' . $method . ' vào số dư của bạn.', 'invoice', $invoiceId)) {
            error_log('SePay notification could not be saved');
        }
    } catch (Throwable $e) {
        error_log('SePay notification warning: ' . $e->getMessage());
    }

    try {
        $arr_res = [
            'status' => '200',
            'msg' => 'Tai khoan cua ban da duoc cong ' . format_cash($received) . ' thanh cong!',
        ];
        pusher($user['username'], $arr_res);
    } catch (Throwable $e) {
        error_log('SePay pusher warning: ' . $e->getMessage());
    }

    try {
        addRef((int)$user['id'], $amount, 'Hoa hong khach nap tien');
        $my_text = $db->site('noti_recharge');
        $replacements = [
            '{domain}' => $_SERVER['SERVER_NAME'] ?? 'VynxCloud',
            '{username}' => $user['username'],
            '{method}' => $method,
            '{amount}' => format_cash($amount),
            '{price}' => format_cash($received),
            '{time}' => gettime(),
        ];
        $my_text = str_replace(array_keys($replacements), array_values($replacements), (string)$my_text);
        sendMessAdmin($my_text);
    } catch (Throwable $e) {
        error_log('SePay notify warning: ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sepay_json_response(false, 'Method not allowed', 405);
}

// VYNX-FEATURE: PAYMENT_SETTLEMENT | Xác thực webhook trên raw body trước khi xử lý tiền; HMAC có timestamp hoặc API key fallback.
$rawBody = file_get_contents('php://input') ?: '';
$secret = trim((string)getenv('SEPAY_WEBHOOK_SECRET'));
if ($secret !== '') {
    if (!sepay_valid_signature($rawBody, sepay_header_value('X-SePay-Timestamp'), sepay_header_value('X-SePay-Signature'), $secret)) {
        sepay_json_response(false, 'Invalid or expired signature', 401);
    }
} else {
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Chưa có HMAC secret thì yêu cầu Apikey cấu hình và hash_equals; không có credential phải trả 503, không bỏ xác thực.
    $expectedKey = trim((string)$db->site('sepay_webhook_api_key'));
    $authorization = sepay_header_value('Authorization');
    if ($expectedKey === '') {
        sepay_json_response(false, 'Webhook authentication is not configured', 503);
    }
    if (!preg_match('/^Apikey\s+(.+)$/i', $authorization, $matches) || !hash_equals($expectedKey, trim($matches[1]))) {
        sepay_json_response(false, 'Unauthorized', 401);
    }
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    sepay_json_response(false, 'Invalid JSON payload', 400);
}

// VYNX-FEATURE: PAYMENT_SETTLEMENT | Chỉ nhận chuyển tiền vào với số tiền nguyên dương; giao dịch ra không cộng ví.
$transferType = strtolower(trim((string)($payload['transferType'] ?? '')));
if ($transferType === 'out') {
    sepay_json_response(true, 'Ignored outgoing transaction');
}
if ($transferType !== 'in') {
    sepay_json_response(false, 'Invalid transfer type', 400);
}

$amount = (float)($payload['transferAmount'] ?? $payload['amount'] ?? 0);
if (!is_finite($amount) || $amount <= 0 || floor($amount) !== $amount) {
    sepay_json_response(false, 'Invalid transfer amount', 400);
}

// VYNX-FEATURE: PAYMENT_SETTLEMENT | Tài khoản ngân hàng nhận phải đang được cấu hình; không suy user chỉ từ số tiền.
$accountNumber = trim((string)($payload['accountNumber'] ?? ''));
$bank = $db->get_row_safe('SELECT * FROM `bank` WHERE `accountNumber` = ? AND `status` = 1 LIMIT 1', [$accountNumber]);
if (!$bank) {
    sepay_json_response(true, 'Ignored unconfigured receiving account');
}

$memoPrefix = trim((string)$db->site('prefix_autobank'));
if ($memoPrefix === '') {
    sepay_json_response(false, 'Payment prefix is not configured', 503);
}
// VYNX-FEATURE: WALLET_TOPUP | Tách user từ mã nội dung chuyển khoản theo prefix của hệ thống rồi kiểm tra tài khoản nhận.
$userId = sepay_extract_user_id($payload, $memoPrefix);
if ($userId <= 0) {
    sepay_json_response(true, 'No matching payment code');
}

$user = $db->get_row_safe("SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 LIMIT 1", [$userId]);
if (!$user) {
    sepay_json_response(true, 'User not found or banned');
}

// VYNX-FEATURE: PAYMENT_SETTLEMENT | ID ngân hàng ổn định phục vụ chống trùng; thiếu/sai ID từ chối, không sinh mã random cho mỗi callback.
try {
    $transactionId = sepay_transaction_identity($payload);
} catch (InvalidArgumentException $exception) {
    sepay_json_response(false, 'Invalid or missing transaction identifier', 400);
}
$method = trim((string)($payload['gateway'] ?? 'SePay')) ?: 'SePay';
$description = trim((string)($payload['content'] ?? $payload['description'] ?? 'SePay webhook'));

try {
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Service chung chịu trách nhiệm khóa giao dịch, chống cộng trùng và commit ví/sổ nạp.
    $payment = sepay_apply_payment($db, $transactionId, $userId, $amount, $method, $description, 'checkPromotion');
} catch (SePayPaymentBusy $exception) {
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Khóa bận yêu cầu provider retry; lỗi hệ thống trả 500, không phản hồi đã nạp thành công khi chưa commit.
    sepay_json_response(false, 'Transaction is being processed; retry later', 503);
} catch (Throwable $exception) {
    error_log('SePay payment failed (' . get_class($exception) . ')');
    sepay_json_response(false, 'Payment could not be processed; retry later', 500);
}
// VYNX-FEATURE: NOTIFICATIONS | Chỉ gửi thông báo sau settlement; lỗi thông báo không được dùng để cộng lại tiền.
if ($payment['notify']) {
    sepay_notify_success($payment['user'], $method, $amount, $payment['received'], $payment['invoice_id']);
}
sepay_json_response(true, $payment['message']);
