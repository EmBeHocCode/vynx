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

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

$vps_id = isset($_POST['vps_id']) ? (int)$_POST['vps_id'] : 0;
$billing_cycle = isset($_POST['billing_cycle']) ? (int)$_POST['billing_cycle'] : 0;

if (!$vps_id || !in_array($billing_cycle, [1, 2, 3, 6, 12, 24, 36])) {
    die(JsonMsg('error', 'Dữ liệu không hợp lệ.'));
}

$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại hoặc bạn không có quyền!'));
}

$vpsApi = new TdhostAPI();
$products = $vpsApi->getProducts('vps');

$current_product = null;
if (isset($products['error']) && $products['error'] == 0 && !empty($products['data'])) {
    foreach ($products['data'] as $p) {
        if ($p['id'] == $vps['package_id']) {
            $current_product = $p;
            break;
        }
    }
}

if (!$current_product) {
    die(JsonMsg('error', 'Gói VPS này đã ngừng cung cấp nên không thể gia hạn qua hệ thống tự động!'));
}

$price_total = 0;
if ($billing_cycle == 1) $price_total = $current_product['pricing']['monthly']['amount'] ?? 0;
if ($billing_cycle == 2) $price_total = $current_product['pricing']['twomonthly']['amount'] ?? 0;
if ($billing_cycle == 3) $price_total = $current_product['pricing']['quarterly']['amount'] ?? 0;
if ($billing_cycle == 6) $price_total = $current_product['pricing']['semi_annually']['amount'] ?? 0;
if ($billing_cycle == 12) $price_total = $current_product['pricing']['annually']['amount'] ?? 0;
if ($billing_cycle == 24) $price_total = $current_product['pricing']['biennially']['amount'] ?? 0;
if ($billing_cycle == 36) $price_total = $current_product['pricing']['triennially']['amount'] ?? 0;

if ($price_total == 0) {
    die(JsonMsg('error', 'Không tìm thấy thông tin giá cho chu kỳ này!'));
}

$margin = $db->site('vps_profit_margin_percent') ?: 0;
$price_total = $price_total + ($price_total * $margin / 100);

$rates = [
    1 => 1.0, 2 => 0.98, 3 => 0.97, 6 => 0.94,
    12 => 0.88, 24 => 0.76, 36 => 0.64
];
$rate = $rates[$billing_cycle] ?? 1.0;

$addon_cpu_price = $db->site('vps_addon_cpu_price') ?: 30000;
$addon_ram_price = $db->site('vps_addon_ram_price') ?: 20000;
$addon_disk_price = $db->site('vps_addon_disk_price') ?: 10000;

$cpu = (int)$vps['cpu'];
$ram = (int)$vps['ram'];
$disk = (int)$vps['disk'] / 10; 

$addon_monthly = ($cpu * $addon_cpu_price) + ($ram * $addon_ram_price) + ($disk * $addon_disk_price);
$addon_total = $addon_monthly * $billing_cycle * $rate;

$price_total += $addon_total;

if ($data_user['money'] < $price_total) {
    die(JsonMsg('error', 'Số dư không đủ để gia hạn (Cần ' . format_cash($price_total) . 'đ). Vui lòng nạp thêm!'));
}

$cycle_map = [
    1 => 'monthly', 2 => 'twomonthly', 3 => 'quarterly',
    6 => 'semi_annually', 12 => 'annually', 24 => 'biennially', 36 => 'triennially'
];
$billingcycle_str = $cycle_map[$billing_cycle] ?? 'monthly';

$operationPayload = [
    'vps_id' => $vps_id,
    'remote_vps_id' => (string)$vps['vps_id'],
    'billing_cycle' => $billing_cycle,
    'price_total' => (string)$price_total
];
$operationKey = operation_request_key('renew_vps', (int)$data_user['id'], $operationPayload, 900);
$operationState = operation_begin($db, 'renew_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

$res = $vpsApi->renewVps($vps['vps_id'], $billingcycle_str);

if (isset($res['error']) && $res['error'] == 0) {
    $db->update_safe("users", [
        'money' => $data_user['money'] - $price_total
    ], " `id` = '{$data_user['id']}' ");
    
    insert_log_balance($data_user['id'], $data_user['money'], -$price_total, $data_user['money'] - $price_total, "Gia hạn VPS #" . $vps['id'] . " thêm $billing_cycle tháng");

    $db->insert_safe("tbl_invoices", [
        'user_id' => $data_user['id'],
        'amount' => $price_total,
        'description' => "Gia hạn gói VPS: " . $current_product['name'] . " ($billing_cycle tháng)",
        'status' => 'paid',
        'created_at' => date('Y-m-d H:i:s')
    ]);

    $current_end = max($vps['end_date'], time());
    // Lấy số ngày tương đối của chu kỳ
    $days = $billing_cycle * 30;
    if ($billing_cycle == 1) $days = 30;
    if ($billing_cycle == 3) $days = 90;
    if ($billing_cycle == 6) $days = 180;
    if ($billing_cycle == 12) $days = 365;
    $new_end_date = $current_end + ($days * 24 * 3600);

    $db->update("tbl_cloudvps", [
        'end_date' => $new_end_date,
        'status' => 'active'
    ], " `id` = '{$vps['id']}' ");
    
    insert_log($data_user['id'], "Gia hạn VPS #" . $vps['id'] . " thêm $billing_cycle tháng");

    if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
        $body = 'Cảm ơn bạn đã tin tưởng và tiếp tục sử dụng dịch vụ tại ' . $db->site('title') . '.<br><br>';
        $body .= '<b>Thông tin máy chủ Cloud VPS của bạn đã được gia hạn:</b><br>';
        $body .= '- Gói dịch vụ: <b>' . $current_product['name'] . '</b><br>';
        $body .= '- IP Address: <b>' . $vps['ip_address'] . '</b><br>';
        $body .= '- Chu kỳ gia hạn thêm: <b>' . $billing_cycle . ' tháng</b><br>';
        $body .= '- Ngày hết hạn mới: <b>' . date('H:i:s d-m-Y', $new_end_date) . '</b><br><br>';
        $body .= 'Chúc bạn có những trải nghiệm tuyệt vời cùng chúng tôi. Trân trọng!';

        $chu_de = 'Xác nhận Gia hạn Cloud VPS thành công - ' . $db->site('title');
        
        // Fix session deadlock
        session_write_close();
        
        $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
        $content = str_replace('{title}', 'Gia hạn Cloud VPS thành công', $content);
        $content = str_replace('{content}', $body, $content);
        $bcc = $db->site('title');
        sendCSM($data_user['email'], $data_user['username'], $chu_de, $content, $bcc);
    }

    $response = ['status' => 'success', 'msg' => 'Gia hạn VPS thành công!'];
    operation_finish($db, $operationKey, 'success', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
} else {
    $response = ['status' => 'error', 'msg' => 'Lỗi từ API: ' . ($res['message'] ?? 'Không xác định')];
    operation_finish($db, $operationKey, 'failed', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
}
