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

// Gom phản hồi theo cùng một dạng để giao diện đọc status, msg và dữ liệu bổ sung.
// exit rất quan trọng: trả lời xong là dừng request, không chạy tiếp nhánh ghi tin phía dưới.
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
    // VYNX-FEATURE: SUPPORT_CHAT | Đọc tin của đúng ticket, chỉ lấy ID lớn hơn tin cuối giao diện đang có.
    // Ví dụ lastId=120 thì lấy các tin 121 trở đi, không tải lại toàn bộ cuộc chat mỗi lần kiểm tin mới.
    // INNER JOIN gắn tin với ticket; LEFT JOIN thêm hồ sơ người gửi nếu còn tài khoản, kể cả khi user_id là null.
    // Hàm này không tự xét ai được đọc ticket: nơi gọi phải kiểm quyền bằng support_chat_visit trước.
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

/* CHỨC NĂNG: CHAT HỖ TRỢ KHÁCH HÀNG - BƯỚC 1: XÁC ĐỊNH NGƯỜI VÀ PHIÊN CHAT
 * Một cửa sổ chat gửi nhiều request: mở cửa sổ, hỏi tin mới, gửi tin, kết thúc... $action cho biết đang làm việc nào.
 * Nếu đã đăng nhập, lấy ID từ $data_user do backend xác thực. Nếu chưa, dùng mã khách guest_token để nhận diện.
 * visit_token nối request với lần mở chat; nó khác ticket_id là ID cuộc hội thoại trong DB.
 * Chỉ biết ID cuộc chat chưa đủ để đọc tin. support_chat_visit ở dưới còn kiểm mã lần mở chat và người đang dùng.
 */
$csrfToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
$validCsrf = $sessionToken !== '' && $csrfToken !== '' && hash_equals($sessionToken, $csrfToken);
// VYNX-FEATURE: SUPPORT_CHAT | Không lấy user_id từ form vì khách có thể sửa giá trị gửi lên.
// Đã đăng nhập thì dùng danh tính server đang giữ và không dùng guest token; khách vãng lai thì chưa có userId.
$isAuthenticated = !empty($user) && !empty($data_user);
$userId = $isAuthenticated ? (int)$data_user['id'] : null;
$guestTokenHash = $isAuthenticated ? null : support_chat_token_hash($_POST['guest_token'] ?? '');
$action = (string)($_POST['action'] ?? 'bootstrap');

if (!in_array($action, ['bootstrap', 'fetch', 'mark_read', 'send', 'continue', 'end', 'ai_reply'], true)) {
    support_chat_respond('error', 'Thao tác không hợp lệ.');
}
// Các thao tác thông thường cần CSRF đúng; khách vãng lai còn phải có guest token hợp lệ để nhận diện.
// end không bị bỏ bảo vệ: nó có quy tắc riêng trong service vòng đời, thay vì chỉ dùng điều kiện tại đây.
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
    // VYNX-FEATURE: SUPPORT_CHAT | Truyền danh tính và action vào service quản lý vòng đời cuộc chat.
    // function (...) phía sau là khối xử lý chỉ được service gọi khi đã kiểm visit/ticket phù hợp.
    // Vì vậy không chạy thẳng các truy vấn lấy tin chỉ dựa trên ID do trình duyệt gửi.
    $result = support_chat_visit($db, $visitToken, $identity, $action, $validCsrf, function ($db, $ticket, $visit) use ($action, $isAuthenticated, $userId, $guestTokenHash, $data_user) {
        // ai_reply chưa gọi model ngay ở đây. Nó xin giữ một lượt trả lời cho reply_id của tin khách;
        // bước chờ bot nằm ngoài khối vòng đời này để không giữ khóa DB trong thời gian chờ mạng.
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
            // VYNX-FEATURE: SUPPORT_CHAT | Những thao tác không phải gửi tin chỉ trả trạng thái/lịch sử hiện có.
            // Mới mở cửa sổ mà chưa gửi gì thì ticket_id có thể là null, không tạo cuộc chat rỗng vào DB.
            // requires_identity=true báo giao diện cần hỏi tên/email của khách vãng lai trước lần gửi đầu tiên.
            return [
                'ticket_id' => $ticket ? (int)$ticket['id'] : null,
                'ticket_status' => $ticket ? (string)$ticket['status'] : null,
                'requires_identity' => !$ticket && !$isAuthenticated,
                'replies' => $ticket ? support_chat_fetch_replies($db, (int)$ticket['id'], $action === 'fetch' ? max(0, (int)($_POST['last_id'] ?? 0)) : 0) : [],
            ];
        }
        /* CHAT HỖ TRỢ - BƯỚC 2: LƯU TIN KHÁCH TRƯỚC KHI NHỜ AI
         * $message lấy nội dung khách gõ, trim bỏ khoảng trắng đầu/cuối. Tin rỗng hoặc trên 2.000 ký tự thì báo lỗi.
         * Nếu ticket đã đóng thì yêu cầu bấm Tiếp tục trước; không tự mở lại chỉ vì có request gửi tin.
         * Qua các bước kiểm bên dưới mới tạo ticket nếu cần, rồi thêm một hàng tin riêng vào tbl_ticket_replies.
         */
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 2000) {
            throw new DomainException('Vui lòng nhập tin nhắn từ 1 đến 2.000 ký tự.');
        }
        if ($ticket && $ticket['status'] === 'closed') {
            throw new DomainException('Vui lòng chọn Tiếp tục để mở lại hội thoại.');
        }
        // VYNX-FEATURE: SUPPORT_CHAT | Mỗi lần gửi thành công được nhớ bằng một mốc thời gian trong phiên PHP.
        // array_filter chỉ giữ mốc của 600 giây gần đây. Đủ 20 mốc hoặc lần vừa gửi còn quá gần thì từ chối.
        // Đây là giới hạn theo phiên, không phải bộ đếm toàn hệ thống hay bằng chứng một người chỉ có một trình duyệt.
        $recentSends = array_values(array_filter((array)($_SESSION['landing_support_chat_sends'] ?? []), static function ($timestamp) { return (int)$timestamp > time() - 600; }));
        if (count($recentSends) >= 20 || (!empty($recentSends) && (int)end($recentSends) >= time() - 1)) {
            throw new DomainException('Bạn gửi quá nhanh. Vui lòng chờ trước khi gửi tiếp.');
        }
        $guestName = $isAuthenticated ? '' : trim((string)($_POST['guest_name'] ?? ($ticket['guest_name'] ?? '')));
        $guestEmail = $isAuthenticated ? '' : trim((string)($_POST['guest_email'] ?? ($ticket['guest_email'] ?? '')));
        if (!$isAuthenticated && ($guestName === '' || mb_strlen($guestName) > 100 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($guestEmail) > 190)) {
            throw new DomainException('Vui lòng nhập tên liên hệ và email hợp lệ.');
        }
        // VYNX-FEATURE: SUPPORT_CHAT | Chưa có ticket thì tạo "vỏ" cuộc chat chứa chủ sở hữu/thông tin liên hệ.
        // tbl_tickets lưu cuộc hội thoại; tbl_ticket_replies phía dưới mới lưu từng câu khách và hỗ trợ gửi.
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
        // Dùng cả danh tính và ID ticket để kiểm tin vừa gửi trùng trong đúng phạm vi cuộc chat này.
        // Nếu mạng hoặc thao tác bấm gửi làm lặp lại cùng nội dung quá gần nhau, báo chờ thay vì thêm bản sao.
        if (submission_guard_is_duplicate('landing_support:' . $scope . ':' . (int)$ticket['id'], ['message' => $message])) {
            throw new DomainException('Tin nhắn này vừa được gửi. Vui lòng chờ trước khi gửi lại.');
        }
        $safeMessage = Anti_xss($message);
        $db->insert_safe('tbl_ticket_replies', [
            'ticket_id' => (int)$ticket['id'], 'user_id' => $userId, 'message' => $safeMessage,
            'is_admin' => 0, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $replyId = (int)$db->get_id_insert();
        // replyId thuộc tin vừa thêm, không phải ID ticket. Cập nhật thời gian cuộc chat để phía hỗ trợ
        // biết có tin mới, tạo thông báo, rồi đọc lại đúng tin này để giao diện hiển thị bản đã lưu ở server.
        $db->update_safe('tbl_tickets', ['status' => 'open', 'updated_at' => date('Y-m-d H:i:s')], '`id` = ?', [(int)$ticket['id']]);
        $senderLabel = $isAuthenticated ? trim((string)($data_user['name'] ?: $data_user['username'])) : $guestName;
        notification_create_for_admins($db, 'ticket_message', 'Tin nhắn hỗ trợ mới #' . (int)$ticket['id'], $senderLabel . ': ' . notification_excerpt($safeMessage, 120), 'ticket', (int)$ticket['id'], $userId ?: 0);
        $recentSends[] = time();
        $_SESSION['landing_support_chat_sends'] = $recentSends;
        $replies = support_chat_fetch_replies($db, (int)$ticket['id'], $replyId - 1);
        return ['ticket_id' => (int)$ticket['id'], 'ticket_status' => 'open', 'requires_identity' => false, 'reply' => $replies[0] ?? null];
    });
    /* VYNX-FEATURE: AI_SUPPORT_CHAT
     * CHAT HỖ TRỢ - BƯỚC 3: SINH VÀ GIAO CÂU TRẢ LỜI AI Ở REQUEST RIÊNG
     * Request send ở trên lưu tin khách rồi trả ai_request_id nếu đang đến ca bot.
     * Trình duyệt dùng ID đó gọi request ai_reply. Chỉ request thứ hai có job mới vào khối chờ bot này.
     * Tách hai lần gọi để tin khách được ghi nhận độc lập với việc bot trả lời chậm hoặc không trả lời được.
     */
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
            // VYNX-FEATURE: AI_SUPPORT_CHAT | Bot đã tạo $text nhưng chưa được ghi thẳng vào cuộc chat.
            // Trong lúc chờ, khách có thể kết thúc hoặc nhân viên đã vào ca. Gọi lại support_chat_visit
            // rồi vynx_support_ai_commit để kiểm trạng thái hiện tại; không dùng kết luận quyền/ca của vài giây trước.
            $result = vynx_support_ai_finalize(static fn()=>support_chat_visit($db,$visitToken,$identity,'ai_reply',$validCsrf,static function ($db,$ticket,$visit) use ($job,$text) {
                $delivered = vynx_support_ai_commit($db,$ticket,$visit,$job,$text);
                return ['ticket_id'=>$ticket?(int)$ticket['id']:null,'ticket_status'=>$ticket['status'] ?? null,'ai_unavailable'=>$text===null || (!$delivered && !vynx_ai_account_identity($db)),'ai_delivered'=>$delivered,'replies'=>$ticket?support_chat_fetch_replies($db,(int)$ticket['id'],$job['id']):[]];
            }),$meowMetrics);
            $meowRequestOutcome=!empty($result['ai_delivered'])?'success':(!empty($result['ai_unavailable'])?'unavailable':'cancelled');
        } finally { $meowMetrics?->record('php_total',$meowRequestOutcome,max(0,hrtime(true)/1e6-$meowRequestStarted)); }
    }
    // [Không trả chi tiết nội bộ cho khách] Job có danh tính/ngữ cảnh xử lý dành cho backend, không cần gửi ra UI.
    // Client chỉ nhận ID tin để xin câu trả lời AI; chính backend mới quyết định job và quyền đọc.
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
