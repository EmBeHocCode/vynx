<?php
/*
 * VYNX-FEATURE: VPS_RENEW | Gia hạn VPS
 * VYNX-FEATURE: VPS_UPGRADE | Nâng cấp tài nguyên VPS
 */
require_once __DIR__ . '/auth_email.php';
require_once __DIR__ . '/idempotency.php';

// VYNX-FEATURE: HOSTING_MANAGEMENT | Helper chung xác minh token request dạng chuỗi khớp token phiên; không thay kiểm tra user/quyền.
function vynx_management_csrf(array $request, array $session): bool
{
    return is_string($request['csrf_token'] ?? null) && !empty($session['csrf_token'])
        && hash_equals((string)$session['csrf_token'], $request['csrf_token']);
}

// VYNX-FEATURE: VPS_MANAGEMENT | Trả JSON UTF-8, no-store rồi kết thúc request; terminal/state do luồng nghiệp vụ quyết định.
function vynx_management_reply(array $response): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    exit(json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
}

// VYNX-FEATURE: VPS_MANAGEMENT | Ghi hoạt động sau thao tác; lỗi log được ghi riêng, không giả định thao tác đã hoàn tất có thể rollback.
function vynx_management_log($db, int $userId, string $action): void
{
    try {
        $db->transaction(function () use ($db, $userId, $action) {
            if (!$db->insert_safe('logs', ['user_id' => $userId, 'ip' => myip(),
                'device' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'create_date' => date('Y-m-d H:i:s'), 'action' => $action])) {
                throw new RuntimeException('Cannot record service activity');
            }
        });
    } catch (Throwable $error) {
        error_log('Service activity log failed; completed operation unchanged');
    }
}

// VYNX-FEATURE: VPS_RECONCILIATION | operation_locks là cache chống lặp; lỗi cập nhật cache không thay trạng thái bền trong vps_checkout.
function vynx_management_finish($db, string $key, array $response): void
{
    try {
        $db->transaction(function () use ($db, $key, $response) {
            operation_finish($db, $key, $response['status'] === 'success' ? 'success' : 'failed', $response);
        });
    } catch (Throwable $error) {
        error_log('Operation cache update failed; durable checkout remains authoritative');
    }
}

// VYNX-FEATURE: NOTIFICATIONS | Hàng chờ mail dịch vụ dùng hash event_key và INSERT IGNORE để chống xếp trùng cùng sự kiện.
// Thiếu bảng/lỗi enqueue trả false, không đảo ngược thanh toán hoặc trạng thái dịch vụ đã chốt.
function vynx_service_mail_enqueue($db, string $event, int $userId, string $heading, string $body): bool
{
    try {
        return $db->transaction(function () use ($db, $event, $userId, $heading, $body) {
            if (!$db->get_row_safe("SHOW TABLES LIKE 'service_mail_outbox'")) return false;
            return $db->query_safe('INSERT IGNORE INTO service_mail_outbox (event_key,user_id,heading,body_html,next_attempt_at,created_at) VALUES (?,?,?,?,NOW(),NOW())',
                [hash('sha256', $event), $userId, $heading, $body]);
        });
    } catch (Throwable $error) {
        error_log('Service email queue unavailable; completed operation unchanged');
        return false;
    }
}

function vynx_service_mail_tick($db, callable $sender, int $limit): array
{
    $summary = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
    if (!$db->get_row_safe("SHOW TABLES LIKE 'service_mail_outbox'")) return $summary;
    foreach ($db->get_list_safe("SELECT event_key FROM service_mail_outbox WHERE status='pending' AND attempts<3 AND next_attempt_at<=NOW() ORDER BY created_at LIMIT ?", [max(1, min(10, $limit))]) as $item) {
        $key = $item['event_key'];
        // VYNX-FEATURE: NOTIFICATIONS | Khóa theo mail để hai worker không gửi đồng thời; đọc lại điều kiện pending sau khi lấy khóa.
        $lock = 'vynx-service-mail:' . substr($key, 0, 40);
        if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired', [$lock])['acquired'] ?? 0) !== 1) continue;
        try {
            $mail = $db->get_row_safe("SELECT * FROM service_mail_outbox WHERE event_key=? AND status='pending' AND attempts<3 AND next_attempt_at<=NOW()", [$key]);
            if (!$mail) continue;
            // VYNX-FEATURE: NOTIFICATIONS | Ghi lần thử trước SMTP, tối đa 3 lần và cách 5 phút; lỗi mail không thay đổi ví/dịch vụ.
            // [Thử gửi lại thư có giới hạn] Ghi attempts trước gửi để worker bị dừng cũng không thử vô hạn.
            // Thư lỗi chỉ đổi outbox, không quay lại chạy gia hạn/nâng cấp hay thu tiền lần nữa.
            $attempt = (int)$mail['attempts'] + 1;
            $db->query_safe("UPDATE service_mail_outbox SET attempts=?,status=?,next_attempt_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE event_key=?", [$attempt, $attempt >= 3 ? 'failed' : 'pending', $key]);
            $sent = false;
            try {
                $recipient = $db->get_row_safe('SELECT username,email FROM users WHERE id=?', [(int)$mail['user_id']]);
                $title = (string)($db->site('title') ?: 'VynxCloud');
                if ($recipient && filter_var($recipient['email'], FILTER_VALIDATE_EMAIL)) {
                    $sent = $sender(['recipient' => $recipient['email'], 'name' => $recipient['username'],
                        'sender_name' => $title, 'subject' => $mail['heading'] . ' - ' . $title,
                        'body' => vynx_render_basic_email($title, '', '#e11d48', $mail['heading'], $mail['body_html'])]) === true;
                }
            } catch (Throwable $error) { error_log('Service email delivery failed; no service or payment change'); }
            $db->update_safe('service_mail_outbox', ['status' => $sent ? 'sent' : ($attempt >= 3 ? 'failed' : 'pending'),
                'sent_at' => $sent ? date('Y-m-d H:i:s') : null], 'event_key=?', [$key]);
            $summary[$sent ? 'sent' : 'failed']++;
        } finally { $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lock]); }
    }
    return $summary;
}

function vynx_vps_request_status($db, int $userId, string $operation, int $resourceId, array $request): ?array
{
    // VYNX-FEATURE: VPS_MANAGEMENT | Dựng khóa từ user và client key rồi tra checkout của đúng user, không cho đọc giao dịch tài khoản khác.
    $clientKey = $request['idempotency_key'] ?? '';
    if (!is_string($clientKey) || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $clientKey)) return null;
    $key = $operation . '_vps:' . hash('sha256', $userId . ':' . $clientKey);
    $order = $db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key=? AND user_id=?', [$key, $userId]);
    if (!$order) return null;
    if ($order['operation'] !== $operation || (int)$order['resource_id'] !== $resourceId) {
        return ['status' => 'error', 'terminal' => false, 'msg' => 'Mã giao dịch không khớp dịch vụ. Vui lòng liên hệ hỗ trợ.'];
    }
    $payload = json_decode((string)($order['request_json'] ?? ''), true)['payload'] ?? [];
    foreach ($operation === 'upgrade' ? ['cpu', 'ram', 'disk'] : ['billing_cycle'] as $field) {
        if (isset($request[$field]) && (!is_scalar($request[$field]) || (string)$request[$field] !== (string)($payload[$field] ?? ''))) {
            return ['status' => 'error', 'terminal' => false, 'msg' => 'Tham số khác giao dịch trước. Hãy kiểm tra kết quả trước khi tạo giao dịch mới.'];
        }
    }
    // VYNX-FEATURE: VPS_MANAGEMENT | Chỉ paid/refunded là kết quả cuối; reserved/sending/review trả pending và không khuyến khích thanh toán lại.
    // [Tra trạng thái thanh toán] terminal=true mới là kết quả đã chốt; review vẫn là chưa rõ dù response có thể mang chữ error.
    // Frontend cần tiếp tục dùng mã cũ để tra, không tạo mã mới và mua lại vì chưa thấy câu thành công.
    $terminal = in_array($order['status'], ['paid', 'refunded'], true);
    $response = json_decode((string)($order['response_json'] ?? ''), true);
    return ($terminal && is_array($response) ? $response : ['status' => 'pending', 'msg' => 'Giao dịch đang xử lý hoặc chờ đối soát. Không thanh toán lại.'])
        + ['terminal' => $terminal, 'state' => $order['status']];
}
