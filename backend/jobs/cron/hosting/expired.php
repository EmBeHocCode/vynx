<?php
/*
 * VYNX-FEATURE: HOSTING_EXPIRY | Hosting hết hạn, gia hạn và thu hồi theo lịch
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: HOSTING_EXPIRY | Khi mode demo bật, chỉ đổi active→expired cho Hosting demo đã hết hạn rồi dừng, không gọi WHM.
if (vynx_hosting_demo_enabled($db)) {
    $db->query_safe("UPDATE purchased_hosting SET status='expired' WHERE provider='demo' AND status='active' AND end_date<=?", [time()]);
    return;
}

foreach ($db->get_list("SELECT * FROM `purchased_hosting` WHERE `status` = 'active'") as $data) {
    // VYNX-FEATURE: HOSTING_EXPIRY | Nhánh live bỏ qua từng dịch vụ demo; chỉ Hosting active quá hạn mới gửi suspend.
    if (vynx_hosting_is_demo($data)) continue;
    // [Khóa Hosting quá hạn] Chọn active trước, đến đây mới so end_date với giờ hiện tại.
    // WHM xác nhận suspend rồi mới lưu expired để không báo đã khóa khi API chưa thực hiện.
    if (time() > $data['end_date']) {
        $whm = json_decode($data['server_whm'], true);
        if (!$check_server = $db->get_row("SELECT * FROM `whm_info` WHERE `username` = '" . $whm['username'] . "'")) {
            die(JsonMsg('error', 'Máy chủ không tồn tại'));
        }
        $banned = suspendacctHostingViaAPI($check_server['ip'], $check_server['username'], $check_server['password'], $data['username'], 'Tạm khóa do hết hạn'); // khóa hosting
        // VYNX-FEATURE: HOSTING_EXPIRY | WHM xác nhận khóa thành công mới ghi expired/log; thất bại không đổi trạng thái local.
        if (isset($banned['metadata']['result'])) {
            if ($banned['metadata']['result'] == 1) {
                $db->update("purchased_hosting", array(
                    'status' => 'expired',
                ), " `id` = '" . $data['id'] . "' ");
                insert_log($data['user_id'], "Hệ thống đã tạm khóa hosting đang sử dụng tên miền " . $data['domain_name'] . " do hết hạn sử dụng");
            } else {
                continue;
            }
        }
    }
}
