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
// VYNX-FEATURE: HOSTING_EXPIRY | Worker thu hồi live dừng trong mode demo và bỏ qua dịch vụ demo khi duyệt danh sách expired.
if (vynx_hosting_demo_enabled($db)) return;

foreach ($db->get_list("SELECT * FROM `purchased_hosting` WHERE `status` = 'expired'") as $data) {
    if (vynx_hosting_is_demo($data)) continue;
    $end_date = $data['end_date'];
    // VYNX-FEATURE: HOSTING_EXPIRY | Ngưỡng thu hồi Hosting legacy là quá 3 ngày sau end_date, khác VPS dùng 7 ngày.
    $three_days_after_end = $end_date + (3 * 24 * 60 * 60);

    // [Thu hồi sau thời gian chờ] Chưa quá 3 ngày sau hạn thì giữ để khách còn gia hạn.
    // Quá ngưỡng gọi xóa WHM, thành công mới DELETE hàng local; khác chỉ đổi cờ ẩn giao diện.
    if (time() > $three_days_after_end) {
        $whm = json_decode($data['server_whm'], true);
        if (!$check_server = $db->get_row("SELECT * FROM `whm_info` WHERE `username` = '" . $whm['username'] . "'")) {
            die(JsonMsg('error', 'Máy chủ không tồn tại'));
        }

        // VYNX-FEATURE: HOSTING_EXPIRY | Gửi xóa tài khoản Hosting trên WHM trước; chỉ metadata.result=1 mới xóa bản ghi local bên dưới.
        $remove = removeHostingViaAPI($check_server['ip'], $check_server['username'], $check_server['password'], $data['username'], $data['domain_name']);
        if (isset($remove['metadata']['result'])) {
            if ($remove['metadata']['result'] == 1) {
                // VYNX-FEATURE: HOSTING_EXPIRY | Nhánh này DELETE bản ghi, không lưu terminated như VPS; khả năng khôi phục không được triển khai ở đây.
                $isRemove = $db->remove("purchased_hosting", " `id` = '".$data['id']."' ");
                if ($isRemove) {
                    insert_log($data_user['id'], "Hệ thống tự động hực hiện xóa hosting có tên miền: " . $data['domain_name']." khi đã quá 3 ngày không gia hạn");
                }
            } else {
                continue;
            }
        }
    }
}
