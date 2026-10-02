<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/submission_guard.php';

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

function support_chat_guest_token_hash($token)
{
    $token = strtolower(trim((string)$token));
    return preg_match('/^[a-f0-9]{64}$/', $token) ? hash('sha256', $token) : '';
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
    $hasAvatar = trim((string)($reply['avatar'] ?? '')) !== '';
    $avatarUrl = $hasAvatar ? user_avatar_url($reply) : '';
    if ($avatarUrl === '/assets/images/avt.png') {
        $avatarUrl = '';
        $hasAvatar = false;
    }

    return [
        'id' => (int)$reply['id'],
        'ticket_id' => (int)$reply['ticket_id'],
        'message' => (string)$reply['message'],
        'is_admin' => (int)$reply['is_admin'],
        'is_own' => (int)$reply['is_admin'] === 0,
        'created_at' => (string)$reply['created_at'],
        'created_at_label' => date('H:i d/m/Y', strtotime($reply['created_at'])),
        'sender_name' => support_chat_sender_name($reply),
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
if ($sessionToken === '' || $csrfToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    support_chat_respond('error', 'Phiên chat đã hết hạn. Vui lòng tải lại trang.');
}

$isAuthenticated = !empty($user) && !empty($data_user);
$userId = $isAuthenticated ? (int)$data_user['id'] : null;
$guestTokenHash = support_chat_guest_token_hash($_POST['guest_token'] ?? '');
$requestedTicketId = max(0, (int)($_POST['ticket_id'] ?? 0));
$action = (string)($_POST['action'] ?? 'bootstrap');

if (!$isAuthenticated && $guestTokenHash === '') {
    support_chat_respond('error', 'Không thể xác định phiên chat của bạn.');
}

// If a visitor started chatting before signing in, attach that conversation to
// the authenticated account. It then appears in the regular Console ticket list.
if ($isAuthenticated && $guestTokenHash !== '') {
    $guestTicket = $db->get_row_safe(
        "SELECT * FROM `tbl_tickets`
         WHERE `guest_token_hash` = ? AND `channel` = 'landing_chat' AND `status` <> 'closed'
         ORDER BY `updated_at` DESC LIMIT 1",
        [$guestTokenHash]
    );
    if ($guestTicket && empty($guestTicket['user_id'])) {
        $db->update_safe('tbl_tickets', [
            'user_id' => $userId,
            'guest_token_hash' => null,
        ], '`id` = ?', [(int)$guestTicket['id']]);
    }
}

$ticket = false;
if ($requestedTicketId > 0) {
    if ($isAuthenticated) {
        $ticket = $db->get_row_safe(
            "SELECT * FROM `tbl_tickets` WHERE `id` = ? AND `user_id` = ? AND `channel` = 'landing_chat' LIMIT 1",
            [$requestedTicketId, $userId]
        );
    } else {
        $ticket = $db->get_row_safe(
            "SELECT * FROM `tbl_tickets` WHERE `id` = ? AND `guest_token_hash` = ? AND `channel` = 'landing_chat' LIMIT 1",
            [$requestedTicketId, $guestTokenHash]
        );
    }
}

if (!$ticket) {
    if ($isAuthenticated) {
        $ticket = $db->get_row_safe(
            "SELECT * FROM `tbl_tickets`
             WHERE `user_id` = ? AND `channel` = 'landing_chat' AND `status` <> 'closed'
             ORDER BY `updated_at` DESC LIMIT 1",
            [$userId]
        );
    } else {
        $ticket = $db->get_row_safe(
            "SELECT * FROM `tbl_tickets`
             WHERE `guest_token_hash` = ? AND `channel` = 'landing_chat' AND `status` <> 'closed'
             ORDER BY `updated_at` DESC LIMIT 1",
            [$guestTokenHash]
        );
    }
}

if ($action === 'mark_read') {
    if ($ticket && $isAuthenticated) {
        notification_mark_related_read($db, $userId, 'ticket', (int)$ticket['id'], ['ticket_reply']);
    }
    support_chat_respond('success', 'Đã đánh dấu hội thoại là đã đọc.', [
        'ticket_id' => $ticket ? (int)$ticket['id'] : null,
    ]);
}

if ($action === 'bootstrap' || $action === 'fetch') {
    if (!$ticket) {
        support_chat_respond('success', 'Sẵn sàng hỗ trợ.', [
            'ticket_id' => null,
            'ticket_status' => null,
            'requires_identity' => !$isAuthenticated,
            'is_authenticated' => $isAuthenticated,
            'replies' => [],
        ]);
    }

    $lastId = $action === 'fetch' ? max(0, (int)($_POST['last_id'] ?? 0)) : 0;
    if ($isAuthenticated && !empty($_POST['mark_read'])) {
        notification_mark_related_read($db, $userId, 'ticket', (int)$ticket['id'], ['ticket_reply']);
    }
    support_chat_respond('success', 'Đã tải hội thoại.', [
        'ticket_id' => (int)$ticket['id'],
        'ticket_status' => (string)$ticket['status'],
        'requires_identity' => false,
        'is_authenticated' => $isAuthenticated,
        'replies' => support_chat_fetch_replies($db, (int)$ticket['id'], $lastId),
    ]);
}

if ($action !== 'send') {
    support_chat_respond('error', 'Thao tác không hợp lệ.');
}

$message = trim((string)($_POST['message'] ?? ''));
if ($message === '') {
    support_chat_respond('error', 'Vui lòng nhập nội dung cần hỗ trợ.');
}
if (mb_strlen($message) > 2000) {
    support_chat_respond('error', 'Tin nhắn tối đa 2.000 ký tự.');
}

$recentSends = array_values(array_filter(
    (array)($_SESSION['landing_support_chat_sends'] ?? []),
    static function ($timestamp) {
        return (int)$timestamp > time() - 600;
    }
));
if (count($recentSends) >= 20) {
    support_chat_respond('error', 'Bạn gửi quá nhanh. Vui lòng thử lại sau ít phút.');
}
if (!empty($recentSends) && (int)end($recentSends) >= time() - 1) {
    support_chat_respond('error', 'Vui lòng chờ một giây trước khi gửi tiếp.');
}

$guestName = '';
$guestEmail = '';
if (!$isAuthenticated) {
    $guestName = trim((string)($_POST['guest_name'] ?? ($ticket['guest_name'] ?? '')));
    $guestEmail = trim((string)($_POST['guest_email'] ?? ($ticket['guest_email'] ?? '')));
    if ($guestName === '' || mb_strlen($guestName) > 100) {
        support_chat_respond('error', 'Vui lòng nhập tên liên hệ hợp lệ.');
    }
    if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($guestEmail) > 190) {
        support_chat_respond('error', 'Vui lòng nhập email hợp lệ.');
    }
}

if (!$ticket || $ticket['status'] === 'closed') {
    $now = date('Y-m-d H:i:s');
    $db->insert_safe('tbl_tickets', [
        'user_id' => $userId,
        'subject' => 'Chat hỗ trợ trực tuyến',
        'status' => 'open',
        'channel' => 'landing_chat',
        'guest_token_hash' => $guestTokenHash !== '' ? $guestTokenHash : null,
        'guest_name' => $guestName !== '' ? $guestName : null,
        'guest_email' => $guestEmail !== '' ? $guestEmail : null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $ticket = $db->get_row_safe('SELECT * FROM `tbl_tickets` WHERE `id` = ?', [(int)$db->get_id_insert()]);
}

$senderScope = $isAuthenticated ? 'user:' . $userId : 'guest:' . $guestTokenHash;
if (submission_guard_is_duplicate('landing_support:' . $senderScope . ':' . (int)$ticket['id'], [
    'message' => $message,
])) {
    support_chat_respond('error', 'Tin nhắn này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.');
}

$safeMessage = Anti_xss($message);
$db->insert_safe('tbl_ticket_replies', [
    'ticket_id' => (int)$ticket['id'],
    'user_id' => $userId,
    'message' => $safeMessage,
    'is_admin' => 0,
    'created_at' => date('Y-m-d H:i:s'),
]);
$replyId = (int)$db->get_id_insert();
$db->update_safe('tbl_tickets', [
    'status' => 'open',
    'updated_at' => date('Y-m-d H:i:s'),
], '`id` = ?', [(int)$ticket['id']]);

$senderLabel = $isAuthenticated
    ? trim((string)($data_user['name'] ?: $data_user['username']))
    : ($guestName !== '' ? $guestName : 'Khách truy cập');
notification_create_for_admins(
    $db,
    'ticket_message',
    'Tin nhắn hỗ trợ mới #' . (int)$ticket['id'],
    $senderLabel . ': ' . notification_excerpt($safeMessage, 120),
    'ticket',
    (int)$ticket['id'],
    $isAuthenticated ? $userId : 0
);

$recentSends[] = time();
$_SESSION['landing_support_chat_sends'] = $recentSends;

$reply = $db->get_row_safe(
    "SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name
     FROM `tbl_ticket_replies` r
     INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id
     LEFT JOIN `users` u ON u.id = r.user_id
     WHERE r.id = ?",
    [$replyId]
);

support_chat_respond('success', 'Đã gửi tin nhắn.', [
    'ticket_id' => (int)$ticket['id'],
    'ticket_status' => 'open',
    'requires_identity' => false,
    'is_authenticated' => $isAuthenticated,
    'reply' => $reply ? support_chat_reply_payload($reply) : null,
]);
