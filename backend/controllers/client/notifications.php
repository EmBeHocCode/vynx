<?php
/*
 * VYNX-FEATURE: NOTIFICATIONS | Chuông thông báo và đánh dấu đã đọc
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/ticket_service_workflow.php';

header('Content-Type: application/json; charset=utf-8');

function notification_respond($status, $message, array $extra = [], $httpCode = 200)
{
    http_response_code($httpCode);
    echo json_encode(array_merge([
        'status' => $status,
        'msg' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// VYNX-FEATURE: NOTIFICATIONS | Polling và đánh dấu đã đọc đều cần đăng nhập, POST và token CSRF trùng phiên.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    notification_respond('error', 'Phương thức không hợp lệ.', [], 405);
}
if (empty($user) || empty($data_user['id'])) {
    notification_respond('error', 'Vui lòng đăng nhập.', [], 401);
}

$csrfToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($csrfToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    notification_respond('error', 'Phiên làm việc đã hết hạn.', [], 403);
}

$action = (string)($_POST['action'] ?? 'list');
$userId = (int)$data_user['id'];
$isAdmin = vynx_admin_can($data_user, 'admin.access');

if($action==='flow_alerts'){
    if(!vynx_ticket_service_enabled())notification_respond('success','Chưa bật thông báo tiếp nhận ticket.',['can_receive_ticket_handoff'=>false,'handoff_alerts'=>[]]);
    try{
        $auth=vynx_ticket_service_http_auth($data_user,$_SESSION,session_id());
        $alerts=vynx_ticket_service_alerts($db,$auth);
        notification_respond('success','Đã kiểm tra yêu cầu cần tiếp nhận.',$alerts);
    }catch(DomainException $error){notification_respond('error','Không có quyền nhận yêu cầu hoặc phiên đã hết hạn.',['can_receive_ticket_handoff'=>false,'handoff_alerts'=>[]],403);}
    catch(Throwable $error){error_log('Ticket handoff alert failed: '.get_class($error));notification_respond('error','Chưa đồng bộ được yêu cầu tiếp nhận.',['handoff_alerts'=>[]],503);}
}
if ($action === 'mark_read') {
    // VYNX-FEATURE: NOTIFICATIONS | Service ràng buộc user_id khi cập nhật; không tin quyền sở hữu từ notification_id.
    // [Đánh dấu đã đọc] ID dương chọn một thông báo, 0 là tất cả của user theo hợp đồng service hiện tại.
    // userId luôn lấy từ phiên; form không được chọn user khác rồi đánh dấu thông báo của họ.
    notification_mark_read($db, $userId, max(0, (int)($_POST['notification_id'] ?? 0)));
} elseif ($action !== 'list') {
    notification_respond('error', 'Thao tác không hợp lệ.', [], 400);
}

// VYNX-FEATURE: NOTIFICATIONS | Trả lại tối đa 12 mục và số chưa đọc sau thao tác để chuông đồng bộ một lần.
$inbox = notification_load_inbox($db, $userId, $isAdmin, 12);
$inbox['can_receive_ticket_handoff']=vynx_ticket_service_enabled()
    &&vynx_ticket_service_can_receive($db,vynx_ticket_service_http_auth($data_user,$_SESSION,session_id()));
notification_respond('success', 'Đã đồng bộ thông báo.', $inbox);
