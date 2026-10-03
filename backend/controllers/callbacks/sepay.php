<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/sepay_security.php';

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

function sepay_clean_transaction_id(string $transactionId): string
{
    $transactionId = preg_replace('/[^A-Za-z0-9_.:-]/', '', $transactionId) ?? '';
    return substr('SEPAY-' . ($transactionId !== '' ? $transactionId : bin2hex(random_bytes(8))), 0, 255);
}

function sepay_extract_user_id(array $payload, string $memoPrefix): int
{
    return sepay_payment_user_id($payload, $memoPrefix);
}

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

$rawBody = file_get_contents('php://input') ?: '';
$secret = trim((string)getenv('SEPAY_WEBHOOK_SECRET'));
if ($secret !== '') {
    if (!sepay_valid_signature($rawBody, sepay_header_value('X-SePay-Timestamp'), sepay_header_value('X-SePay-Signature'), $secret)) {
        sepay_json_response(false, 'Invalid or expired signature', 401);
    }
} else {
    // Keep API Key deployments working until HMAC is configured.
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

$accountNumber = trim((string)($payload['accountNumber'] ?? ''));
$bank = $db->get_row_safe('SELECT * FROM `bank` WHERE `accountNumber` = ? AND `status` = 1 LIMIT 1', [$accountNumber]);
if (!$bank) {
    sepay_json_response(true, 'Ignored unconfigured receiving account');
}

$memoPrefix = trim((string)$db->site('prefix_autobank'));
if ($memoPrefix === '') {
    sepay_json_response(false, 'Payment prefix is not configured', 503);
}
$userId = sepay_extract_user_id($payload, $memoPrefix);
if ($userId <= 0) {
    sepay_json_response(true, 'No matching payment code');
}

$user = $db->get_row_safe("SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 LIMIT 1", [$userId]);
if (!$user) {
    sepay_json_response(true, 'User not found or banned');
}

$reference = trim((string)($payload['referenceCode'] ?? ''));
if ($reference === '') {
    $reference = trim((string)($payload['id'] ?? ''));
}
if ($reference === '') {
    sepay_json_response(false, 'Missing transaction identifier', 400);
}
$transactionId = sepay_clean_transaction_id($reference);
$method = trim((string)($payload['gateway'] ?? 'SePay')) ?: 'SePay';
$description = trim((string)($payload['content'] ?? $payload['description'] ?? 'SePay webhook'));

// Serialize retries, then commit the invoice and balance together.
$lockName = 'sepay:' . substr(hash('sha256', $transactionId), 0, 58);
$lock = $db->get_row_safe('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
if ((int)($lock['acquired'] ?? 0) !== 1) {
    sepay_json_response(false, 'Transaction is being processed; retry later', 503);
}

$received = 0;
$invoiceId = 0;
$notify = false;
$error = false;
$message = 'Transaction already handled';
try {
    if (!$db->query('START TRANSACTION')) {
        throw new RuntimeException('Cannot begin payment transaction');
    }
    if (!$db->get_row_safe('SELECT `id` FROM `invoices` WHERE `trans_id` = ? LIMIT 1', [$transactionId])) {
        $user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 FOR UPDATE', [$userId]);
        if (!$user) {
            throw new RuntimeException('Customer is no longer available');
        }
        $receivedInvoiceAmount = checkPromotion($amount);
        if (!$db->insert_safe('invoices', [
            'trans_id' => $transactionId,
            'payment_method' => $method,
            'description' => $description,
            'amount' => $receivedInvoiceAmount,
            'create_time' => time(),
            'user_id' => $userId,
        ])) {
            throw new RuntimeException('Cannot create invoice');
        }
        $invoiceId = (int)$db->get_id_insert();

        $debtPaid = min($amount, max(0, (float)($user['wallet'] ?? 0)));
        if ($debtPaid > 0 && !$db->query_safe('UPDATE `users` SET `wallet` = `wallet` - ? WHERE `id` = ?', [$debtPaid, $userId])) {
            throw new RuntimeException('Cannot settle wallet debt');
        }
        $message = 'Wallet debt paid';
        if ($amount > $debtPaid) {
            $received = checkPromotion($amount - $debtPaid);
            if (!PlusCredits($userId, $received, 'Nap tien tu dong SePay (' . $method . ' | ' . $transactionId . ')')) {
                throw new RuntimeException('Cannot credit balance');
            }
            $totalReceived = $debtPaid > 0 ? $receivedInvoiceAmount : $received;
            if (!$db->query_safe('UPDATE `users` SET `total_money` = `total_money` + ? WHERE `id` = ?', [$totalReceived, $userId])) {
                throw new RuntimeException('Cannot update total balance');
            }
            $message = 'Payment credited';
            $notify = true;
        }
    }
    if (!$db->query('COMMIT')) {
        throw new RuntimeException('Cannot commit payment');
    }
} catch (Throwable $exception) {
    $db->query('ROLLBACK');
    error_log('SePay payment failed: ' . $exception->getMessage());
    $error = true;
} finally {
    $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
}

if ($error) {
    sepay_json_response(false, 'Payment could not be processed; retry later', 500);
}
if ($notify) {
    sepay_notify_success($user, $method, $amount, $received, $invoiceId);
}
sepay_json_response(true, $message);
