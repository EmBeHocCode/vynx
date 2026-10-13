<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/submission_guard.php';
require_once $__vynxRoot . '/backend/services/support_chat_lifecycle.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!function_exists('ticket_reply_payload')) {
    function ticket_reply_payload($reply)
    {
        $senderName = trim((string)($reply['name'] ?? ''));
        if ($senderName === '') {
            $senderName = trim((string)($reply['username'] ?? ''));
        }
        if ($senderName === '') {
            $senderName = trim((string)($reply['guest_name'] ?? 'Người dùng Vynx'));
        }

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
            'user_id' => (int)$reply['user_id'],
            'message' => $reply['message'],
            'is_admin' => (int)$reply['is_admin'],
            'created_at' => $reply['created_at'],
            'created_at_label' => date('H:i d/m/Y', strtotime($reply['created_at'])),
            'sender_name' => $senderName,
            'is_ai' => $isAi,
            'avatar_url' => $avatarUrl,
            'frame_url' => $hasAvatar ? user_avatar_frame_url($reply) : ''
        ];
    }
}

if (!function_exists('ticket_json_response')) {
    function ticket_json_response($status, $msg, $extra = [])
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode(array_merge([
            'status' => $status,
            'msg' => $msg
        ], $extra), JSON_UNESCAPED_UNICODE));
    }
}

if ($action == 'create') {
    $subject = Anti_xss($_POST['subject'] ?? '');
    $message = Anti_xss($_POST['message'] ?? '');

    if (empty($subject) || empty($message)) {
        die(JsonMsg('error', 'Vui lòng nhập đầy đủ Chủ đề và Nội dung!'));
    }

    if (submission_guard_is_duplicate('ticket:create:' . (int)$data_user['id'], [
        'subject' => $subject,
        'message' => $message,
    ])) {
        die(JsonMsg('error', 'Nội dung này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.'));
    }

    $db->insert_safe("tbl_tickets", [
        'user_id' => $data_user['id'],
        'subject' => $subject,
        'status' => 'open',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ]);

    $ticket_id = $db->get_id_insert();

    $db->insert_safe("tbl_ticket_replies", [
        'ticket_id' => $ticket_id,
        'user_id' => $data_user['id'],
        'message' => $message,
        'is_admin' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    notification_create_for_admins(
        $db,
        'ticket_message',
        'Ticket #' . $ticket_id . ' mới',
        ($data_user['name'] ?: $data_user['username']) . ': ' . notification_excerpt($message, 120),
        'ticket',
        $ticket_id,
        (int)$data_user['id']
    );

    die(JsonMsg('success', 'Đã gửi yêu cầu hỗ trợ thành công!'));
} elseif ($action == 'reply') {
    $ticket_id = (int)($_POST['ticket_id'] ?? 0);
    $message = Anti_xss($_POST['message'] ?? '');

    if (!$ticket_id || empty($message)) {
        die(JsonMsg('error', 'Vui lòng nhập nội dung!'));
    }

    $ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id' AND `user_id` = '{$data_user['id']}'");
    if (!$ticket) {
        die(JsonMsg('error', 'Ticket không tồn tại!'));
    }

    if (($ticket['channel'] ?? '') === 'landing_chat') {
        try {
            $result = support_chat_ticket_write($db, $ticket_id, function ($db, $locked) use ($ticket_id, $data_user, $message) {
                if ((int)$locked['user_id'] !== (int)$data_user['id'] || $locked['status'] === 'closed') throw new DomainException('Hội thoại đã đóng hoặc bạn không có quyền phản hồi.');
                if (mb_strlen($message) > 2000) throw new DomainException('Tin nhắn tối đa 2.000 ký tự.');
                if (submission_guard_is_duplicate('ticket:reply:' . (int)$data_user['id'] . ':' . $ticket_id, ['message' => $message])) throw new DomainException('Tin nhắn này vừa được gửi.');
                $db->insert_safe('tbl_ticket_replies', ['ticket_id' => $ticket_id, 'user_id' => (int)$data_user['id'], 'message' => $message, 'is_admin' => 0, 'created_at' => date('Y-m-d H:i:s')]);
                $replyId = (int)$db->get_id_insert();
                $db->update_safe('tbl_tickets', ['status' => 'open', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [$ticket_id]);
                notification_create_for_admins($db, 'ticket_message', 'Tin nhắn hỗ trợ #' . $ticket_id, ($data_user['name'] ?: $data_user['username']) . ': ' . notification_excerpt($message, 120), 'ticket', $ticket_id, (int)$data_user['id']);
                $reply = $db->get_row_safe('SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.id = ?', [$replyId]);
                return ['reply' => $reply ? ticket_reply_payload($reply) : null, 'ticket_status' => 'open'];
            });
            ticket_json_response('success', 'Đã gửi phản hồi.', $result);
        } catch (DomainException $exception) {
            ticket_json_response('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Support client write failed: ' . get_class($exception));
            ticket_json_response('error', 'Không thể cập nhật hội thoại.');
        }
    }

    if ($ticket['status'] == 'closed') {
        die(JsonMsg('error', 'Ticket này đã bị đóng!'));
    }

    if (submission_guard_is_duplicate('ticket:reply:' . (int)$data_user['id'] . ':' . $ticket_id, [
        'message' => $message,
    ])) {
        die(JsonMsg('error', 'Tin nhắn này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.'));
    }

    $db->insert_safe("tbl_ticket_replies", [
        'ticket_id' => $ticket_id,
        'user_id' => $data_user['id'],
        'message' => $message,
        'is_admin' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ]);
    $reply_id = $db->get_id_insert();

    $db->update("tbl_tickets", [
        'status' => 'open',
        'updated_at' => date('Y-m-d H:i:s')
    ], " `id` = '$ticket_id' ");

    notification_create_for_admins(
        $db,
        'ticket_message',
        'Tin nhắn mới tại Ticket #' . $ticket_id,
        ($data_user['name'] ?: $data_user['username']) . ': ' . notification_excerpt($message, 120),
        'ticket',
        $ticket_id,
        (int)$data_user['id']
    );

    $reply = $db->get_row("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`id` = '$reply_id'");

    ticket_json_response('success', 'Đã gửi phản hồi thành công!', [
        'reply' => $reply ? ticket_reply_payload($reply) : null,
        'ticket_status' => 'open'
    ]);
} elseif ($action == 'fetch') {
    $ticket_id = (int)($_POST['ticket_id'] ?? 0);
    $last_id = (int)($_POST['last_id'] ?? 0);

    if (!$ticket_id) {
        die(JsonMsg('error', 'Thiếu ID Ticket!'));
    }

    $ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id' AND `user_id` = '{$data_user['id']}'");
    if (!$ticket) {
        ticket_json_response('success', 'Hội thoại không còn khả dụng.', ['deleted' => true, 'replies' => []]);
    }

    $incoming_notification_id = (int)($db->get_row_safe(
        "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'ticket_reply' AND related_type = 'ticket' AND related_id = ? AND is_read = 0",
        [(int)$data_user['id'], $ticket_id]
    )['id'] ?? 0);
    notification_mark_related_read($db, (int)$data_user['id'], 'ticket', $ticket_id, ['ticket_reply']);

    $replies = $db->get_list("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`ticket_id` = '$ticket_id' AND r.`id` > '$last_id' ORDER BY r.`id` ASC");
    $payload = [];
    foreach ($replies as $reply) {
        $payload[] = ticket_reply_payload($reply);
    }

    ticket_json_response('success', 'Đã lấy tin nhắn mới.', [
        'replies' => $payload,
        'incoming_notification_id' => $incoming_notification_id,
        'ticket_status' => $ticket['status'],
        'updated_at' => $ticket['updated_at']
    ]);
} else {
    die(JsonMsg('error', 'Action không hợp lệ!'));
}
