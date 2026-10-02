<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

$currentTime = time();
$vpsList = $db->get_list("SELECT * FROM `tbl_cloudvps` WHERE `status` = 'active' AND `end_date` < $currentTime");

if (count($vpsList) > 0) {
    $vpsApi = new TdhostAPI();
    foreach ($vpsList as $vps) {
        $vps_id = $vps['vps_id']; 

        // Assume there's an action endpoint for suspending
        $response = $vpsApi->post("vps/action", [
            'id' => $vps_id,
            'action' => 'suspend'
        ]);

        $db->update("tbl_cloudvps", [
            'status' => 'expired'
        ], " `id` = '".$vps['id']."' ");
        
        insert_log($vps['user_id'], "Hệ thống tự động tạm ngưng VPS do hết hạn (VPS ID: " . $vps['id'] . ")");

        if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
            $vps_user = $db->get_row("SELECT * FROM `users` WHERE `id` = '{$vps['user_id']}'");
            if ($vps_user) {
                $body = 'Xin chào <b>' . $vps_user['username'] . '</b>,<br><br>';
                $body .= 'Hệ thống xin thông báo dịch vụ Cloud VPS của bạn (IP: <b>' . $vps['ip_address'] . '</b>) đã <b>HẾT HẠN</b> và đang bị tạm khóa.<br>';
                $body .= 'Vui lòng đăng nhập vào hệ thống và gia hạn dịch vụ trong vòng 7 ngày để tránh bị xóa dữ liệu vĩnh viễn.<br><br>';
                $body .= 'Trân trọng!';

                $chu_de = 'Dịch vụ Cloud VPS hết hạn - ' . $db->site('title');
                $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
                $content = str_replace('{title}', 'Thông báo Hết Hạn Dịch vụ', $content);
                $content = str_replace('{content}', $body, $content);
                sendCSM($vps_user['email'], $vps_user['username'], $chu_de, $content, '');
            }
        }
    }
    echo "Processed " . count($vpsList) . " expired VPS.\n";
} else {
    echo "No expired VPS found.\n";
}
