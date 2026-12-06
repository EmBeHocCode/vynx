<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/submission_guard.php';
require_once $__vynxRoot . '/backend/services/support_chat_lifecycle.php';
require_once $__vynxRoot . '/backend/services/support_ai.php';
require_once $__vynxRoot . '/backend/services/support_chat_receipts.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Phương thức không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function support_chat_respond($status, $message, array $extra = [])
{
    echo json_encode(array_merge(['status' => $status, 'msg' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function support_chat_sender_name(array $row)
{
    $name = trim((string)($row['name'] ?? ''));
    if ($name === '') {
        $name = trim((string)($row['username'] ?? ''));
    }
    if ($name === '') {
        $name = trim((string)($row['guest_name'] ?? ''));
    }

    return $name !== '' ? $name : 'Khách truy cập';
}

function support_chat_reply_payload(array $reply)
{
    $isAi = vynx_is_ai_account($reply);
    $hasAvatar = $isAi || trim((string)($reply['avatar'] ?? '')) !== '';
    $avatarUrl = $hasAvatar ? user_avatar_url($reply) : '';
    if (!$isAi && $avatarUrl === '/assets/images/avt.png') {
        $avatarUrl = '';
        $hasAvatar = false;
    }

    return [
        'id' => (int)$reply['id'],
        'ticket_id' => (int)$reply['ticket_id'],
        'user_id' => $reply['user_id'] === null ? null : (int)$reply['user_id'],
        'is_ai' => $isAi,
        'message' => (string)$reply['message'],
        'is_admin' => (int)$reply['is_admin'],
        'is_own' => (int)$reply['is_admin'] === 0,
        'created_at' => (string)$reply['created_at'],
        'created_at_label' => date('H:i d/m/Y', strtotime($reply['created_at'])),
        'sender_name' => (int)$reply['is_admin'] === 1 && $reply['user_id'] === null ? 'Meow-AI' : support_chat_sender_name($reply),
        'avatar_url' => $avatarUrl,
        'frame_url' => $hasAvatar ? user_avatar_frame_url($reply) : '',
    ];
}

function support_chat_fetch_replies($db, $ticketId, $lastId = 0)
{
    $rows = $db->get_list_safe(
        "SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name
         FROM `tbl_ticket_replies` r
         INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id
         LEFT JOIN `users` u ON u.id = r.user_id
         WHERE r.ticket_id = ? AND r.id > ?
         ORDER BY r.id ASC",
        [(int)$ticketId, (int)$lastId]
    );

    return array_map('support_chat_reply_payload', $rows);
}

$csrfToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
$validCsrf = $sessionToken !== '' && $csrfToken !== '' && hash_equals($sessionToken, $csrfToken);
$isAuthenticated = !empty($user) && !empty($data_user);
$userId = $isAuthenticated ? (int)$data_user['id'] : null;
$guestTokenHash = $isAuthenticated ? null : support_chat_token_hash($_POST['guest_token'] ?? '');
$action = (string)($_POST['action'] ?? 'bootstrap');

if (!in_array($action, ['bootstrap', 'fetch', 'mark_read', 'presence', 'send', 'continue', 'end', 'ai_reply'], true)) {
    support_chat_respond('error', 'Thao tác không hợp lệ.');
}
// Older open tabs used to send end on pagehide. Do not let their unload beacon erase a chat.
if ($action === 'end' && ($_POST['end_reason'] ?? '') !== 'user') {
    support_chat_respond('error', 'Hội thoại được giữ lại. Chỉ kết thúc khi bạn chọn Không trong chat.');
}
if ($action !== 'end' && (!$validCsrf || (!$isAuthenticated && $guestTokenHash === ''))) {
    support_chat_respond('error', 'Phiên chat đã hết hạn. Vui lòng tải lại trang.');
}
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
$expectedOrigin = parse_url(DOMAIN, PHP_URL_SCHEME) . '://' . parse_url(DOMAIN, PHP_URL_HOST);
$port = parse_url(DOMAIN, PHP_URL_PORT);
if ($port) $expectedOrigin .= ':' . $port;
if (($origin !== '' && strcasecmp($origin, $expectedOrigin) !== 0) || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    support_chat_respond('error', 'Nguồn yêu cầu không hợp lệ.');
}

try {
    $db->query('SET NAMES utf8mb4');
    $identity = [
        'session_hash' => hash('sha256', session_id()),
        'user_id' => $userId,
        'guest_token_hash' => $guestTokenHash ?: null,
    ];
    $visitToken = (string)($_POST['visit_token'] ?? '');
    $result = support_chat_visit($db, $visitToken, $identity, $action, $validCsrf, function ($db, $ticket, $visit) use ($action, $isAuthenticated, $userId, $guestTokenHash, $data_user) {
        if ($action === 'ai_reply') return ['job'=>vynx_support_ai_reserve($db,$ticket,$visit,$_POST['reply_id'] ?? 0)];
        if ($ticket && in_array($action, ['presence', 'fetch', 'mark_read'], true)) {
            vynx_support_receipts_touch($db, $ticket, 'customer', 'customer', $_POST);
        }
        if ($ticket && $isAuthenticated && ($action === 'mark_read' || !empty($_POST['mark_read']))) {
            notification_mark_related_read($db, $userId, 'ticket', (int)$ticket['id'], ['ticket_reply']);
        }
        if ($action === 'continue' && !$ticket) throw new DomainException('Không còn hội thoại để tiếp tục. Hãy mở cuộc trò chuyện mới.');
        if ($action === 'continue' && $ticket && $ticket['status'] === 'closed') {
            $db->update_safe('tbl_tickets', ['status' => 'open', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [(int)$ticket['id']]);
            $ticket['status'] = 'open';
        }
        if ($action !== 'send') {
            return [
                'ticket_id' => $ticket ? (int)$ticket['id'] : null,
                'ticket_status' => $ticket ? (string)$ticket['status'] : null,
                'requires_identity' => !$ticket && !$isAuthenticated,
                'replies' => $ticket && $action !== 'presence' ? support_chat_fetch_replies($db, (int)$ticket['id'], $action === 'fetch' ? max(0, (int)($_POST['last_id'] ?? 0)) : 0) : [],
            ];
        }
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 2000) {
            throw new DomainException('Vui lòng nhập tin nhắn từ 1 đến 2.000 ký tự.');
        }
        if ($ticket && $ticket['status'] === 'closed') {
            throw new DomainException('Vui lòng chọn Tiếp tục để mở lại hội thoại.');
        }
        $recentSends = array_values(array_filter((array)($_SESSION['landing_support_chat_sends'] ?? []), static function ($timestamp) { return (int)$timestamp > time() - 600; }));
        if (count($recentSends) >= 20 || (!empty($recentSends) && (int)end($recentSends) >= time() - 1)) {
            throw new DomainException('Bạn gửi quá nhanh. Vui lòng chờ trước khi gửi tiếp.');
        }
        $guestName = $isAuthenticated ? '' : trim((string)($ticket ? $ticket['guest_name'] : ($_POST['guest_name'] ?? '')));
        $guestEmail = $isAuthenticated ? '' : trim((string)($ticket ? $ticket['guest_email'] : ($_POST['guest_email'] ?? '')));
        if (!$isAuthenticated && ($guestName === '' || mb_strlen($guestName) > 100 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($guestEmail) > 190)) {
            throw new DomainException('Vui lòng nhập tên liên hệ và email hợp lệ.');
        }
        if (!$ticket) {
            $now = date('Y-m-d H:i:s');
            $db->insert_safe('tbl_tickets', [
                'user_id' => $userId, 'subject' => 'Chat hỗ trợ trực tuyến', 'status' => 'open',
                'channel' => 'landing_chat', 'guest_token_hash' => $isAuthenticated ? null : $guestTokenHash,
                'guest_name' => $guestName ?: null, 'guest_email' => $guestEmail ?: null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $ticket = $db->get_row_safe('SELECT * FROM `tbl_tickets` WHERE `id` = ?', [(int)$db->get_id_insert()]);
        }
        $scope = $isAuthenticated ? 'user:' . $userId : 'guest:' . $guestTokenHash;
        if (submission_guard_is_duplicate('landing_support:' . $scope . ':' . (int)$ticket['id'], ['message' => $message])) {
            throw new DomainException('Tin nhắn này vừa được gửi. Vui lòng chờ trước khi gửi lại.');
        }
        $safeMessage = Anti_xss($message);
        $db->insert_safe('tbl_ticket_replies', [
            'ticket_id' => (int)$ticket['id'], 'user_id' => $userId, 'message' => $safeMessage,
            'is_admin' => 0, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $replyId = (int)$db->get_id_insert();
        $db->update_safe('tbl_tickets', ['status' => 'open', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [(int)$ticket['id']]);
        $senderLabel = $isAuthenticated ? trim((string)($data_user['name'] ?: $data_user['username'])) : $guestName;
        notification_create_for_admins($db, 'ticket_message', 'Tin nhắn hỗ trợ mới #' . (int)$ticket['id'], $senderLabel . ': ' . notification_excerpt($safeMessage, 120), 'ticket', (int)$ticket['id'], $userId ?: 0);
        $recentSends[] = time();
        $_SESSION['landing_support_chat_sends'] = $recentSends;
        $replies = support_chat_fetch_replies($db, (int)$ticket['id'], $replyId - 1);
        return ['ticket_id' => (int)$ticket['id'], 'ticket_status' => 'open', 'requires_identity' => false, 'reply' => $replies[0] ?? null];
    });
    if ($action === 'ai_reply' && !empty($result['job'])) {
        $job = $result['job'];
        $job['basjoo_trial_actor'] = $job['chat_actor'] ?? ($isAuthenticated ? array_intersect_key($data_user, array_flip(['id', 'username', 'level', 'banned'])) : ['id'=>0, 'is_guest'=>true, 'guest_key'=>$guestTokenHash]);
        $settings = vynx_ai_settings($db);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        $text = null;
        try { $text = vynx_support_ai_response($job,$settings,$db); }
        catch (Throwable $error) { error_log('Support AI unavailable: '.get_class($error)); }
        $result = support_chat_visit($db,$visitToken,$identity,'ai_reply',$validCsrf,static function ($db,$ticket,$visit) use ($job,$text) {
            $delivered = vynx_support_ai_commit($db,$ticket,$visit,$job,$text);
            return ['ticket_id'=>$ticket?(int)$ticket['id']:null,'ticket_status'=>$ticket['status'] ?? null,'ai_unavailable'=>$text===null || (!$delivered && !vynx_ai_account_identity($db)),'ai_delivered'=>$delivered,'replies'=>$ticket?support_chat_fetch_replies($db,(int)$ticket['id'],$job['id']):[]];
        });
    }
    unset($result['job']);
    $duty = vynx_support_duty($db);
    $chatState = ['available' => false];
    try {
        if (!empty($result['ticket_id']) && empty($result['ended'])) $chatState = vynx_support_receipts_state($db, (int)$result['ticket_id'], 'customer', $duty['mode'] === 'ai');
    } catch (Throwable $error) {
        // A receipt outage must not turn a successfully saved message into a send error.
        error_log('Chat receipt state unavailable: ' . get_class($error));
    }
    support_chat_respond('success', $action === 'end' ? 'Đã kết thúc và xóa hội thoại ở cả hai phía.' : 'Đã cập nhật hội thoại.', array_merge([
        'is_authenticated' => $isAuthenticated, 'user_id' => $userId, 'support_mode'=>$duty['mode'],
        'support_profile' => vynx_ai_account_public_profile($db),
        'chat_state' => $chatState,
        'basjoo_trial' => false,
        'ai_navigation' => vynx_basjoo_trial_selected($isAuthenticated ? $data_user : ['id'=>0, 'is_guest'=>true, 'guest_key'=>$guestTokenHash], vynx_basjoo_trial_config()),
        'ai_request_id'=>$action === 'send' && $duty['mode']==='ai' ? (int)($result['reply']['id'] ?? 0) : 0,
    ], $result));
} catch (DomainException $exception) {
    support_chat_respond('error', $exception->getMessage(), ['reset_chat' => $exception->getCode() === 403]);
} catch (Throwable $exception) {
    error_log('Support chat request failed: ' . get_class($exception));
    support_chat_respond('error', 'Không thể cập nhật hội thoại. Vui lòng thử lại.');
}
