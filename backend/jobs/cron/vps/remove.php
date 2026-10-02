<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

$removeTime = time() - (7 * 24 * 3600); // 7 days ago
$vpsList = $db->get_list("SELECT * FROM `tbl_cloudvps` WHERE `status` = 'expired' AND `end_date` < $removeTime");

if (count($vpsList) > 0) {
    $vpsApi = new TdhostAPI();
    foreach ($vpsList as $vps) {
        $vps_id = $vps['vps_id'];

        $vpsApi->post("vps/action", [
            'id' => $vps_id,
            'action' => 'delete'
        ]);

        $db->remove("tbl_cloudvps", " `id` = '".$vps['id']."' ");
        
        insert_log($vps['user_id'], "Hệ thống tự động xoá VPS do quá hạn 7 ngày (VPS ID: " . $vps['id'] . ")");

        if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
            $vps_user = $db->get_row("SELECT * FROM `users` WHERE `id` = '{$vps['user_id']}'");
            if ($vps_user) {
                $body = 'Xin chào <b>' . $vps_user['username'] . '</b>,<br><br>';
                $body .= 'Hệ thống xin thông báo dịch vụ Cloud VPS của bạn (IP: <b>' . $vps['ip_address'] . '</b>) đã <b>BỊ HỦY VÀ XÓA HOÀN TOÀN</b> do đã quá hạn thanh toán 7 ngày.<br>';
                $body .= 'Mọi dữ liệu trên máy chủ đã bị xóa và không thể khôi phục.<br><br>';
                $body .= 'Trân trọng!';

                $chu_de = 'Dịch vụ Cloud VPS bị hủy - ' . $db->site('title');
                $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
                $content = str_replace('{title}', 'Thông báo Hủy Dịch vụ', $content);
                $content = str_replace('{content}', $body, $content);
                sendCSM($vps_user['email'], $vps_user['username'], $chu_de, $content, '');
            }
        }
    }
    echo "Removed " . count($vpsList) . " VPS.\n";
} else {
    echo "No VPS to remove.\n";
}
