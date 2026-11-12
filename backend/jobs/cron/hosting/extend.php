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
// VYNX-FEATURE: HOSTING_EXPIRY | Worker gia hạn live dừng trong mode đồ án, không lấy ví thật để gia hạn dịch vụ demo.
if (vynx_hosting_demo_enabled($db)) return;

$purchased_hostings = $db->get_list("SELECT * FROM `purchased_hosting` WHERE `status` = 'expired'");

foreach ($purchased_hostings as $data) {
    if (vynx_hosting_is_demo($data)) continue;
    // VYNX-FEATURE: HOSTING_EXPIRY | Chỉ đơn expired đã bật extend mới được xem xét; bỏ qua dịch vụ demo và đơn không tự gia hạn.
    if ($data['extend'] != 1) {
        continue;
    }

    $whm = json_decode($data['server_whm'], true);
    $check_server = $db->get_row("SELECT * FROM `whm_info` WHERE `username` = '" . $whm['username'] . "'");
    if (!$check_server) {
        continue;
    }

    // VYNX-FEATURE: HOSTING_EXPIRY | Hạn mới từ max(hạn cũ, hiện tại), cộng tháng đã lưu; phí lấy price của dịch vụ, không báo giá WHM mới.
    $current_time = time();
    $end_date = max($data['end_date'], $current_time);
    // [Hạn mới] end_date đã chọn mốc lớn hơn giữa hiện tại/hạn cũ; 2.592.000 giây là 30 ngày.
    // Có extend=1 vẫn cần user không bị khóa và đủ số dư ở dưới, không tự gia hạn miễn phí.
    $timeto = $end_date + 2592000 * $data['month'];
    $total = $data['price'];

    $user = $db->get_row("SELECT * FROM `users` WHERE `id` = '" . $data['user_id'] . "' AND `banned` = '0'");
    if (!$user || $total > $user['money']) {
        continue;
    }

    // VYNX-FEATURE: HOSTING_EXPIRY | User còn hoạt động và đủ ví mới trừ tiền, sau đó gọi unsuspend.
    // Luồng legacy không có nhánh hoàn tiền/review ngay tại đây nếu WHM thất bại; không mô tả như checkout VPS.
    if (RemoveCredits($user['id'], $total, "Hệ thống tự động gia hạn hosting " . $data['domain_name'] . " thêm " . $data['month'] . " tháng")) {
        $unsub = unsuspendacctHostingViaAPI($check_server['ip'], $check_server['username'], $check_server['password'], $data['username']);
        if (isset($unsub['metadata']['result']) && $unsub['metadata']['result'] == 1) {
            $db->update("purchased_hosting", [
                'total' => $data['total'] + $total,
                'end_date' => $timeto,
                'status' => 'active',
            ], " `id` = '" . $data['id'] . "' ");
        }
    }
}
?>
