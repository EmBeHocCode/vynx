<?php
/*
 * VYNX-FEATURE: SUPPORT_CHAT | Chat hỗ trợ công khai và vòng đời phiên
 */
$meowRequestStarted=hrtime(true)/1e6;
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/submission_guard.php';
require_once $__vynxRoot . '/backend/services/support_chat_lifecycle.php';
require_once $__vynxRoot . '/backend/services/support_ai.php';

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
    // VYNX-FEATURE: SUPPORT_CHAT | Cờ is_admin phân biệt phía hỗ trợ; is_ai nhận diện bot riêng, không suy bot là admin thật.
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
    // VYNX-FEATURE: SUPPORT_CHAT | Hàm lấy tin không tự kiểm quyền; caller phải xác minh visit/ticket trước khi gọi.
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
// VYNX-FEATURE: SUPPORT_CHAT | Tách danh tính user và khách vãng lai; guest token không thay quyền tài khoản đăng nhập.
$isAuthenticated = !empty($user) && !empty($data_user);
$userId = $isAuthenticated ? (int)$data_user['id'] : null;
$guestTokenHash = $isAuthenticated ? null : support_chat_token_hash($_POST['guest_token'] ?? '');
$action = (string)($_POST['action'] ?? 'bootstrap');

if (!in_array($action, ['bootstrap', 'fetch', 'mark_read', 'send', 'continue', 'end', 'ai_reply'], true)) {
    support_chat_respond('error', 'Thao tác không hợp lệ.');
}
if ($action !== 'end' && (!$validCsrf || (!$isAuthenticated && $guestTokenHash === ''))) {
    support_chat_respond('error', 'Phiên chat đã hết hạn. Vui lòng tải lại trang.');
}
// VYNX-FEATURE: SUPPORT_CHAT | Đối chiếu Origin/Fetch-Site; action end có quy tắc CSRF riêng do service vòng đời kiểm tra.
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
    // VYNX-FEATURE: SUPPORT_CHAT | Service xác minh visit và ticket thuộc danh tính này trước khi chạy callback đọc/ghi bên trong.
    $result = support_chat_visit($db, $visitToken, $identity, $action, $validCsrf, function ($db, $ticket, $visit) use ($action, $isAuthenticated, $userId, $guestTokenHash, $data_user) {
        if ($action === 'ai_reply') return ['job'=>vynx_support_ai_reserve($db,$ticket,$visit,$_POST['reply_id'] ?? 0)];
        if ($ticket && $isAuthenticated && ($action === 'mark_read' || !empty($_POST['mark_read']))) {
            notification_mark_related_read($db, $userId, 'ticket', (int)$ticket['id'], ['ticket_reply']);
        }
        if ($action === 'continue' && $ticket) {
            // VYNX-FEATURE: SUPPORT_CHAT | Khách đồng ý tiếp tục thì mở lại ticket; end được service xử lý trước callback này.
            $db->update_safe('tbl_tickets', ['status' => 'open', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [(int)$ticket['id']]);
            $ticket['status'] = 'open';
        }
        if ($action !== 'send') {
            // VYNX-FEATURE: SUPPORT_CHAT | Bootstrap/fetch/mark_read không tạo ticket mới; fetch chỉ lấy tin sau last_id.
            return [
                'ticket_id' => $ticket ? (int)$ticket['id'] : null,
                'ticket_status' => $ticket ? (string)$ticket['status'] : null,
                'requires_identity' => !$ticket && !$isAuthenticated,
                'replies' => $ticket ? support_chat_fetch_replies($db, (int)$ticket['id'], $action === 'fetch' ? max(0, (int)($_POST['last_id'] ?? 0)) : 0) : [],
            ];
        }
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 2000) {
            throw new DomainException('Vui lòng nhập tin nhắn từ 1 đến 2.000 ký tự.');
        }
        if ($ticket && $ticket['status'] === 'closed') {
            throw new DomainException('Vui lòng chọn Tiếp tục để mở lại hội thoại.');
        }
        // VYNX-FEATURE: SUPPORT_CHAT | Giới hạn gửi theo PHP session: tối đa 20 tin/10 phút và có khoảng nghỉ giữa hai lần gửi.
        $recentSends = array_values(array_filter((array)($_SESSION['landing_support_chat_sends'] ?? []), static function ($timestamp) { return (int)$timestamp > time() - 600; }));
        if (count($recentSends) >= 20 || (!empty($recentSends) && (int)end($recentSends) >= time() - 1)) {
            throw new DomainException('Bạn gửi quá nhanh. Vui lòng chờ trước khi gửi tiếp.');
        }
        $guestName = $isAuthenticated ? '' : trim((string)($_POST['guest_name'] ?? ($ticket['guest_name'] ?? '')));
        $guestEmail = $isAuthenticated ? '' : trim((string)($_POST['guest_email'] ?? ($ticket['guest_email'] ?? '')));
        if (!$isAuthenticated && ($guestName === '' || mb_strlen($guestName) > 100 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($guestEmail) > 190)) {
            throw new DomainException('Vui lòng nhập tên liên hệ và email hợp lệ.');
        }
        // VYNX-FEATURE: SUPPORT_CHAT | Chỉ tạo ticket landing khi cần gửi tin; ghi danh tính user hoặc thông tin liên hệ guest.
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
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Sinh câu AI sau khi đặt job; lỗi AI không xóa tin khách đã gửi tới hệ thống hỗ trợ.
    if ($action === 'ai_reply' && !empty($result['job'])) {
        $meowMetrics=vynx_meow_staging_selected() ? new MeowReadTelemetry() : null;
        $meowRequestOutcome='error';
        try {
            $job = $result['job'];
            $settings = vynx_ai_settings($db);
            $text = null;
            try { $text = vynx_support_ai_handle_reserved($job,$settings,$db,$visitToken,(string)($_POST['csrf_token'] ?? ''),(string)($_POST['guest_token'] ?? ''),$meowMetrics===null?null:['telemetry'=>$meowMetrics]); }
            catch (Throwable $error) { error_log('Support AI unavailable: '.get_class($error)); }
            finally { if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); }
            // VYNX-FEATURE: AI_SUPPORT_CHAT | Mở lại bước xác minh visit/ca trực trước commit, không dùng quyền đã kiểm tra từ trước khi chờ AI.
            $result = vynx_support_ai_finalize(static fn()=>support_chat_visit($db,$visitToken,$identity,'ai_reply',$validCsrf,static function ($db,$ticket,$visit) use ($job,$text) {
                $delivered = vynx_support_ai_commit($db,$ticket,$visit,$job,$text);
                return ['ticket_id'=>$ticket?(int)$ticket['id']:null,'ticket_status'=>$ticket['status'] ?? null,'ai_unavailable'=>$text===null || (!$delivered && !vynx_ai_account_identity($db)),'ai_delivered'=>$delivered,'replies'=>$ticket?support_chat_fetch_replies($db,(int)$ticket['id'],$job['id']):[]];
            }),$meowMetrics);
            $meowRequestOutcome=!empty($result['ai_delivered'])?'success':(!empty($result['ai_unavailable'])?'unavailable':'cancelled');
        } finally { $meowMetrics?->record('php_total',$meowRequestOutcome,max(0,hrtime(true)/1e6-$meowRequestStarted)); }
    }
    unset($result['job']);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Không gửi payload job nội bộ về browser; chỉ trả ID tin để client yêu cầu ai_reply riêng.
    // Mode/profile giúp UI hiển thị người/AI, không trao quyền quản trị cho khách.
    $duty = vynx_support_duty($db);
    support_chat_respond('success', $action === 'end' ? 'Đã kết thúc và xóa hội thoại ở cả hai phía.' : 'Đã cập nhật hội thoại.', array_merge([
        'is_authenticated' => $isAuthenticated, 'user_id' => $userId, 'support_mode'=>$duty['mode'],
        'support_profile' => vynx_ai_account_public_profile($db),
        'ai_request_id'=>$action === 'send' && $duty['mode']==='ai' ? (int)($result['reply']['id'] ?? 0) : 0,
    ], $result));
} catch (DomainException $exception) {
    // VYNX-FEATURE: SUPPORT_CHAT | Lỗi đổi danh tính yêu cầu reset UI; lỗi hệ thống chỉ ghi loại exception, không trả SQL/secret.
    support_chat_respond('error', $exception->getMessage(), ['reset_chat' => $exception->getCode() === 403]);
} catch (Throwable $exception) {
    error_log('Support chat request failed: ' . get_class($exception));
    support_chat_respond('error', 'Không thể cập nhật hội thoại. Vui lòng thử lại.');
}
