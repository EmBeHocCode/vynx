<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!@$user || !vynx_admin_can($data_user, 'services.write')) {
    die(JsonMsg('error', 'Bạn không có quyền thực hiện thao tác này!'));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $_POST['csrf_token']) || empty($_SESSION['csrf_token'])) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}
$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

if (!$id || !in_array($action, ['suspend', 'unsuspend', 'delete'])) {
    die(JsonMsg('error', 'Dữ liệu không hợp lệ.'));
}

$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$id}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại!'));
}

if ($vps['status'] === 'terminated') die(JsonMsg('error', 'Dịch vụ đã được hủy.'));
$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');
$api_vps_id = $vps['vps_id'];

$res = $vpsApi->post("vps/action", [
    'id' => $api_vps_id,
    'action' => $action
]);

if (isset($res['status']) && $res['status'] == 'success') {
    // Update local database
    if ($action === 'delete') {
        $db->update_safe('tbl_cloudvps', ['status' => 'terminated'], '`id` = ?', [$id]);
        insert_log($data_user['id'], "Xóa (Terminate) VPS #" . $id);
    } else {
        $new_status = ($action === 'suspend') ? 'suspended' : 'active';
        $db->update("tbl_cloudvps", [
            'status' => $new_status
        ], " `id` = '{$id}' ");
        insert_log($data_user['id'], "Đổi trạng thái VPS #" . $id . " thành " . $new_status);
    }
    if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
        $vps_user = $db->get_row("SELECT * FROM `users` WHERE `id` = '{$vps['user_id']}'");
        if ($vps_user) {
            $body = 'Xin chào <b>' . $vps_user['username'] . '</b>,<br><br>';
            $body .= 'Chúng tôi xin thông báo về sự thay đổi trạng thái dịch vụ Cloud VPS của bạn (IP: <b>' . $vps['ip_address'] . '</b>).<br>';
            if ($action === 'delete') {
                $body .= 'Trạng thái hiện tại: <b>ĐÃ BỊ HỦY (TERMINATED)</b><br>';
                $body .= 'Lý do: Admin đã hủy dịch vụ. Lịch sử giao dịch vẫn được giữ lại.<br><br>';
            } elseif ($action === 'suspend') {
                $body .= 'Trạng thái hiện tại: <b>TẠM KHÓA (SUSPENDED)</b><br>';
                $body .= 'Lý do: Admin đã tạm khóa dịch vụ. Vui lòng liên hệ với chúng tôi để biết thêm chi tiết.<br><br>';
            } elseif ($action === 'unsuspend') {
                $body .= 'Trạng thái hiện tại: <b>HOẠT ĐỘNG (ACTIVE)</b><br>';
                $body .= 'Lý do: Admin đã mở khóa dịch vụ. Bạn có thể sử dụng lại bình thường.<br><br>';
            }
            $body .= 'Trân trọng!';
            if ($vpsApi->isDemo()) $body .= '<br><b>Đây là VPS mô phỏng, không có máy chủ thật.</b>';

            $chu_de = 'Thông báo thay đổi trạng thái Cloud VPS - ' . $db->site('title');
            
            // Fix session deadlock
            session_write_close();
            
            $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
            $content = str_replace('{title}', 'Thông báo Dịch vụ', $content);
            $content = str_replace('{content}', $body, $content);
            sendCSM($vps_user['email'], $vps_user['username'], $chu_de, $content, '');
        }
    }

    die(JsonMsg('success', 'Thao tác ' . strtoupper($action) . ' thành công!'));
} else {
    die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? $res['msg'] ?? 'Không xác định')));
}
