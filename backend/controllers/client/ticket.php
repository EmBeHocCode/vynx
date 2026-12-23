<?php
/*
 * VYNX-FEATURE: REFUND_BOUNDARY | Yêu cầu hoàn tiền và ranh giới tự động
 * VYNX-FEATURE: SUPPORT_TICKETS | Ticket hỗ trợ của khách hàng
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/submission_guard.php';
require_once $__vynxRoot . '/backend/services/support_chat_lifecycle.php';
require_once $__vynxRoot . '/backend/services/ticket_console_reply.php';

// VYNX-FEATURE: SUPPORT_TICKETS | Kiểm tra POST, CSRF và phiên trước mọi thao tác ticket của khách.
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
        // VYNX-FEATURE: SUPPORT_TICKETS | Chuẩn hóa nhãn người gửi và ảnh đại diện; tài khoản AI có nhận diện riêng.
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
            $extra=vynx_ticket_service_attach_response($db,$data_user,$_SESSION,session_id(),false,$ticket,$extra);
        }
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode(array_merge([
            'status' => $status,
            'msg' => $msg
        ], $extra), JSON_UNESCAPED_UNICODE));
    }
}

/* VYNX-FEATURE: SUPPORT_TICKETS
 * CHỨC NĂNG: GỬI YÊU CẦU HỖ TRỢ - TẠO TICKET
 * Ticket là một hồ sơ hỗ trợ có chủ đề, chủ sở hữu và trạng thái; mỗi câu gửi/đáp được lưu ở bảng tin riêng.
 * $subject là tiêu đề yêu cầu, $message là câu đầu khách viết. Chủ yêu cầu lấy từ người đang đăng nhập,
 * không nhận user_id khác từ form. Nội dung "hoàn tiền" trong message chỉ là lời yêu cầu, chưa thực hiện hoàn tiền.
 */
if (in_array($action, ['ops_state', 'ops_update'], true) && !vynx_ticket_service_enabled()) {
    require_once $__vynxRoot . '/backend/services/ticket_operations_http.php';
    vynx_ticket_ops_dispatch($db, $__vynxRoot, $data_user, $action, $_POST, false);
}
if(str_starts_with((string)$action,'flow_')){
    if(!vynx_ticket_service_enabled())ticket_json_response('error','Chức năng hỗ trợ đang được cập nhật.',['workflow_enabled'=>false]);
    try{
        $auth=vynx_ticket_service_http_auth($data_user,$_SESSION,session_id());
        $result=vynx_ticket_service_action($db,$auth,false,(string)$action,vynx_ticket_service_int($_POST['ticket_id']??null),$_POST);
        ticket_json_response('success',!empty($result['deleted'])?'Đã xóa ticket theo xác nhận của bạn.':'Đã cập nhật yêu cầu hỗ trợ.',$result);
    }catch(DomainException $error){http_response_code(in_array($error->getCode(),[400,403,404,409],true)?$error->getCode():409);ticket_json_response('error','Yêu cầu hoặc trạng thái ticket đã thay đổi. Vui lòng tải lại.',['retry_allowed'=>false]);}
    catch(Throwable $error){http_response_code(503);error_log('Ticket workflow failed: '.get_class($error));ticket_json_response('error','Chưa xác nhận được kết quả. Không tự gửi lại thao tác.',['retry_allowed'=>false]);}
}
if ($action == 'create') {
    $subject = Anti_xss($_POST['subject'] ?? '');
    $message = Anti_xss($_POST['message'] ?? '');

    if (empty($subject) || empty($message)) {
        die(JsonMsg('error', 'Vui lòng nhập đầy đủ Chủ đề và Nội dung!'));
    }

    // VYNX-FEATURE: SUPPORT_TICKETS | Kiểm cùng tài khoản vừa gửi đúng chủ đề/nội dung này chưa.
    // Nếu trùng quá gần nhau thì báo chờ, chưa thêm ticket mới. Phạm vi có ID người dùng để hai khách
    // gửi cùng một câu không bị mặc định xem là cùng một lần bấm của một người.
    if (submission_guard_is_duplicate('ticket:create:' . (int)$data_user['id'], [
        'subject' => $subject,
        'message' => $message,
    ])) {
        die(JsonMsg('error', 'Nội dung này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.'));
    }

    // VYNX-FEATURE: SUPPORT_TICKETS | Thêm "vỏ" yêu cầu trước, lấy ID vừa thêm rồi mới ghi câu đầu bên dưới.
    // status=open nghĩa là yêu cầu còn mở để trao đổi, không phải sự cố đã xử lý xong.
    // Các lệnh hiện chạy riêng, chưa có transaction gom cả ticket/tin/thông báo thành một lần lưu chung.
    $db->insert_safe("tbl_tickets", [
        'user_id' => $data_user['id'],
        'subject' => $subject,
        'status' => 'open',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ]);

    // $ticket_id là ID hồ sơ ở tbl_tickets. Câu đầu và mọi câu trả lời sau dùng cùng ticket_id này
    // để nối thành hội thoại; mỗi câu vẫn có ID riêng trong tbl_ticket_replies.
    $ticket_id = $db->get_id_insert();

    $db->insert_safe("tbl_ticket_replies", [
        'ticket_id' => $ticket_id,
        'user_id' => $data_user['id'],
        'message' => $message,
        'is_admin' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    // Tạo thông báo cho người hỗ trợ kèm đoạn trích tối đa 120 ký tự để họ biết có yêu cầu mới.
    // Đây là thông báo nội bộ, không phải gọi AI để tạo câu trả lời và cũng không chạy nội dung khách yêu cầu.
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
    // VYNX-FEATURE: SUPPORT_TICKETS | Khách trả lời một yêu cầu đã có nên cần ticket_id, không tạo thêm hồ sơ mới.
    // Truy vấn bên dưới phải khớp cả ID ticket và ID người đăng nhập; chỉ sửa ticket_id trên form không đọc/ghi được yêu cầu người khác.
    $ticket_id = (int)($_POST['ticket_id'] ?? 0);
    $message = Anti_xss($_POST['message'] ?? '');

    if (!$ticket_id || empty($message)) {
        die(JsonMsg('error', 'Vui lòng nhập nội dung!'));
    }

    $ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id' AND `user_id` = '{$data_user['id']}'");
    if (!$ticket) {
        die(JsonMsg('error', 'Ticket không tồn tại!'));
    }

    // Cuộc chat ở landing và ticket tạo từ trang hỗ trợ dùng chung bảng nhưng có quy tắc đóng/mở khác nhau.
    // Nếu channel=landing_chat, đi helper vòng đời để đọc lại ticket dưới khóa trước khi thêm tin.
    // Ticket thường đi tiếp nhánh phía dưới. Cả hai chỉ ghi tin ở controller này, không tự gọi AI hay thao tác VPS.
    if (($ticket['channel'] ?? '') === 'landing_chat') {
        // VYNX-FEATURE: SUPPORT_TICKETS | Khóa lại ticket và kiểm tra sở hữu/trạng thái ngay trong vùng ghi.
        // Chỉ lưu phản hồi và thông báo tại đây; không tự gọi AI thay cho luồng support_chat công khai.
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

    // VYNX-FEATURE: SUPPORT_TICKETS | Chống lặp theo user/ticket; phản hồi khách được lưu với is_admin=0.
    if (submission_guard_is_duplicate('ticket:reply:' . (int)$data_user['id'] . ':' . $ticket_id, [
        'message' => $message,
    ])) {
        die(JsonMsg('error', 'Tin nhắn này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.'));
    }

    try {
        $reply_id = vynx_ticket_client_console_reply($db,$data_user,$ticket_id,$message);
    } catch (DomainException $error) {
        ticket_json_response('error','Ticket đã đóng, thay đổi hoặc bạn không còn quyền trả lời.');
    } catch (Throwable $error) {
        ticket_json_response('error','Chưa xác minh được phản hồi. Hãy kiểm tra hội thoại trước khi gửi lại.');
    }

    $reply = $db->get_row("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`id` = '$reply_id'");

    ticket_json_response('success', 'Đã gửi phản hồi thành công!', [
        'reply' => $reply ? ticket_reply_payload($reply) : null,
        'ticket_status' => 'open'
    ]);
/* VYNX-FEATURE: SUPPORT_TICKETS
 * Lấy tin nhắn mới của ticket thuộc chính người dùng để giao diện cập nhật hội thoại.
 */
} elseif ($action == 'fetch') {
    $ticket_id = (int)($_POST['ticket_id'] ?? 0);
    // [Tải phần lịch sử mới] Đây chỉ là mốc nhận tin sau cùng, không tự gọi AI hay tạo phản hồi khách mới.
    $last_id = (int)($_POST['last_id'] ?? 0);

    if (!$ticket_id) {
        die(JsonMsg('error', 'Thiếu ID Ticket!'));
    }

    $ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$ticket_id' AND `user_id` = '{$data_user['id']}'");
    if (!$ticket) {
        ticket_json_response('success', 'Hội thoại không còn khả dụng.', ['deleted' => true, 'replies' => []]);
    }

    // VYNX-FEATURE: NOTIFICATIONS | Lấy mốc thông báo chưa đọc rồi đánh dấu đã đọc sau khi xác minh quyền ticket.
    $incoming_notification_id = (int)($db->get_row_safe(
        "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'ticket_reply' AND related_type = 'ticket' AND related_id = ? AND is_read = 0",
        [(int)$data_user['id'], $ticket_id]
    )['id'] ?? 0);
    notification_mark_related_read($db, (int)$data_user['id'], 'ticket', $ticket_id, ['ticket_reply']);

    // VYNX-FEATURE: SUPPORT_TICKETS | Chỉ lấy tin sau last_id theo thứ tự tăng để polling không nạp lại toàn bộ hội thoại.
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
