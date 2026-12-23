<?php
/*
 * VYNX-FEATURE: ADMIN_SUPPORT | Quản trị ticket và hồi đáp hỗ trợ
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/submission_guard.php';
require_once $__vynxRoot . '/backend/services/support_chat_lifecycle.php';
require_once $__vynxRoot . '/backend/services/ticket_reply.php';
require_once $__vynxRoot . '/backend/services/support_chat_receipts.php';

// VYNX-FEATURE: ADMIN_SUPPORT | Mọi action, kể cả fetch, phải qua POST, CSRF và quyền ticket.write.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!@$user || !vynx_admin_can($data_user, 'ticket.write')) {
    die(JsonMsg('error', 'Bạn không có quyền!'));
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$ticket_id = isset($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : 0;

if (in_array($action, ['ops_state', 'ops_update'], true) && !vynx_ticket_service_enabled()) {
    require_once $__vynxRoot . '/backend/services/ticket_operations_http.php';
    vynx_ticket_ops_dispatch($db, $__vynxRoot, $data_user, $action, $_POST, true);
}

if (!function_exists('ticket_reply_payload')) {
    function ticket_reply_payload($reply)
    {
        // VYNX-FEATURE: ADMIN_SUPPORT | Chuẩn hóa người gửi khách/nhân viên/AI, avatar và nhãn giờ cho cùng giao diện chat.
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
        global $db,$data_user,$ticket;
        if(in_array($_POST['action']??null,['fetch','reply'],true)&&is_array($ticket??null)){
            $extra=vynx_ticket_service_attach_response($db,$data_user,$_SESSION,session_id(),true,$ticket,$extra);
        }
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode(array_merge([
            'status' => $status,
            'msg' => $msg
        ], $extra), JSON_UNESCAPED_UNICODE));
    }
}

if(str_starts_with((string)$action,'flow_')){
    if(!vynx_ticket_service_enabled())ticket_json_response('error','Chức năng hỗ trợ đang được cập nhật.',['workflow_enabled'=>false]);
    try{
        $auth=vynx_ticket_service_http_auth($data_user,$_SESSION,session_id());
        $result=vynx_ticket_service_action($db,$auth,true,(string)$action,vynx_ticket_service_int($_POST['ticket_id']??null),$_POST);
        ticket_json_response('success','Đã cập nhật yêu cầu hỗ trợ.',$result);
    }catch(DomainException $error){http_response_code(in_array($error->getCode(),[400,403,404,409],true)?$error->getCode():409);ticket_json_response('error','Ticket đã thay đổi hoặc đã có nhân viên khác tiếp nhận.',['retry_allowed'=>false]);}
    catch(Throwable $error){http_response_code(503);error_log('Ticket staff workflow failed: '.get_class($error));ticket_json_response('error','Chưa xác nhận được kết quả. Không tự gửi lại thao tác.',['retry_allowed'=>false]);}
}
if (!$ticket_id) {
    die(JsonMsg('error', 'Thiếu ID Ticket!'));
}

$ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id'");
if (!$ticket) {
    if ($action === 'fetch') ticket_json_response('success', 'Hội thoại đã được xóa.', ['deleted' => true, 'replies' => []]);
    die(JsonMsg('error', 'Ticket không tồn tại!'));
}

if ($action === 'presence') {
    try {
        $state = support_chat_ticket_write($db, $ticket_id, static function ($db, $locked) use ($data_user) {
            vynx_support_receipts_touch($db, $locked, 'support', 'staff:' . (int)$data_user['id'], $_POST);
            return vynx_support_receipts_state($db, (int)$locked['id'], 'support');
        });
        ticket_json_response('success', 'Đã cập nhật trạng thái.', ['chat_state' => $state]);
    } catch (DomainException $error) {
        ticket_json_response('error', 'Hội thoại không còn hoạt động.');
    } catch (Throwable $error) {
        error_log('Chat presence failed: ' . get_class($error));
        ticket_json_response('error', 'Chưa cập nhật được trạng thái.');
    }
}

if (($ticket['channel'] ?? '') === 'landing_chat' && in_array($action, ['reply', 'close'], true)) {
    // VYNX-FEATURE: SUPPORT_TICKETS | Landing chat dùng khóa vòng đời chung để không ghi vào phòng đang bị đóng/xóa.
    // Close ở đây chuyển sang chờ khách chọn tiếp tục, không xóa ngay hội thoại.
    try {
        $result = support_chat_ticket_write($db, $ticket_id, function ($db, $locked) use ($action, $ticket_id, $data_user) {
            // [Nhân viên đóng chat landing] Chuyển closed để hỏi khách còn cần giúp không, chưa xóa lịch sử ở đây.
            // Chỉ action=end của vòng đời khách mới đi nhánh dọn hội thoại; hai nút này không cùng tác dụng.
            if ($action === 'close') {
                $db->update_safe('tbl_tickets', ['status' => 'closed', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [$ticket_id]);
                return ['ticket_status' => 'closed'];
            }
            $message = Anti_xss(trim((string)($_POST['message'] ?? '')));
            if ($message === '' || mb_strlen($message) > 2000) throw new DomainException('Tin nhắn cần từ 1 đến 2.000 ký tự.');
            if ($locked['status'] === 'closed') throw new DomainException('Đang chờ khách chọn Tiếp tục hoặc Không.');
            if (submission_guard_is_duplicate('ticket:admin_reply:' . (int)$data_user['id'] . ':' . $ticket_id, ['message' => $message])) throw new DomainException('Tin nhắn này vừa được gửi.');
            $db->insert_safe('tbl_ticket_replies', ['ticket_id' => $ticket_id, 'user_id' => (int)$data_user['id'], 'message' => $message, 'is_admin' => 1, 'created_at' => date('Y-m-d H:i:s')]);
            $replyId = (int)$db->get_id_insert();
            $db->update_safe('tbl_tickets', ['status' => 'answered', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [$ticket_id]);
            if ((int)$locked['user_id'] > 0 && (int)$locked['user_id'] !== (int)$data_user['id']) {
                notification_create($db, (int)$locked['user_id'], 'ticket_reply', 'Chat #' . $ticket_id . ' đã được phản hồi', ($data_user['name'] ?: $data_user['username']) . ': ' . notification_excerpt($message, 120), 'ticket', $ticket_id);
            }
            $reply = $db->get_row_safe('SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.id = ?', [$replyId]);
            return ['reply' => $reply ? ticket_reply_payload($reply) : null, 'ticket_status' => 'answered'];
        });
        ticket_json_response('success', $action === 'close' ? 'Đã hỏi khách có cần hỗ trợ thêm không.' : 'Đã gửi phản hồi.', $result);
    } catch (DomainException $exception) {
        ticket_json_response('error', $exception->getMessage());
    } catch (Throwable $exception) {
        error_log('Support admin write failed: ' . get_class($exception));
        ticket_json_response('error', 'Không thể cập nhật hội thoại.');
    }
}

if ($action == 'reply') {
    // VYNX-FEATURE: ADMIN_SUPPORT | Ticket thường: chặn tin trùng, lưu phản hồi nhân viên rồi chuyển trạng thái answered.
    // Nhánh legacy này không bọc toàn bộ reply/trạng thái/thông báo trong một transaction như landing chat.
    $message = Anti_xss($_POST['message'] ?? '');

    if (empty($message)) {
        die(JsonMsg('error', 'Vui lòng nhập nội dung!'));
    }

    if (submission_guard_is_duplicate('ticket:admin_reply:' . (int)$data_user['id'] . ':' . $ticket_id, [
        'message' => $message,
    ])) {
        die(JsonMsg('error', 'Tin nhắn này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.'));
    }

    try {
        $reply_id=vynx_ticket_admin_reply($db,$data_user,$ticket_id,$message);
    } catch (DomainException $error) {
        ticket_json_response('error',$error->getMessage());
    } catch (Throwable $error) {
        error_log('Ticket reply save failed: '.get_class($error));
        ticket_json_response('error','Chưa lưu được phản hồi. Vui lòng kiểm tra hội thoại trước khi gửi lại.');
    }

    $reply = $db->get_row("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`id` = '$reply_id'");
    ticket_json_response('success', 'Đã phản hồi thành công!', [
        'reply' => $reply ? ticket_reply_payload($reply) : null,
        'ticket_status' => 'answered'
    ]);
} elseif ($action == 'close') {
    if(($ticket['channel']??'')==='console'&&vynx_ticket_service_enabled()){
        http_response_code(409);ticket_json_response('error','Hãy dùng xác nhận kết thúc để khách quyết định đóng và xóa ticket.',['retry_allowed'=>false]);
    }
    // VYNX-FEATURE: ADMIN_SUPPORT | Ticket thường chỉ chuyển closed; khác end của landing chat vốn xóa cả lịch sử.
    $db->update("tbl_tickets", [
        'status' => 'closed',
        'updated_at' => date('Y-m-d H:i:s')
    ], " `id` = '$ticket_id' ");

    die(JsonMsg('success', 'Đã đóng ticket thành công!'));
} elseif ($action == 'fetch') {
    // VYNX-FEATURE: ADMIN_SUPPORT | Polling từ last_id, đánh dấu thông báo của nhân viên đang xem và trả cờ deleted nếu ticket đã mất.
    // [Nhận tin mới] last_id là mốc cuối UI đã có; WHERE r.id > last_id tránh trả toàn bộ lịch sử mỗi lượt polling.
    // Nếu ticket mất trong lúc đang mở, trả deleted để giao diện ngừng dùng phòng cũ thay vì tạo lại nó.
    $last_id = (int)($_POST['last_id'] ?? 0);
    $incoming_notification_id = (int)($db->get_row_safe(
        "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'ticket_message' AND related_type = 'ticket' AND related_id = ? AND is_read = 0",
        [(int)$data_user['id'], $ticket_id]
    )['id'] ?? 0);
    notification_mark_related_read($db, (int)$data_user['id'], 'ticket', $ticket_id, ['ticket_message']);
    $latest_ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id'");
    if (!$latest_ticket) ticket_json_response('success', 'Hội thoại đã được xóa.', ['deleted' => true, 'replies' => []]);
    $replies = $db->get_list("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`ticket_id` = '$ticket_id' AND r.`id` > '$last_id' ORDER BY r.`id` ASC");
    $payload = [];
    foreach ($replies as $reply) {
        $payload[] = ticket_reply_payload($reply);
    }

    ticket_json_response('success', 'Đã lấy tin nhắn mới.', [
        'replies' => $payload,
        'incoming_notification_id' => $incoming_notification_id,
        'ticket_status' => $latest_ticket['status'] ?? $ticket['status'],
        'updated_at' => $latest_ticket['updated_at'] ?? $ticket['updated_at']
    ]);
} else {
    die(JsonMsg('error', 'Action không hợp lệ!'));
}
