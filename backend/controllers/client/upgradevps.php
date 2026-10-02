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
$up_cpu = isset($_POST['cpu']) ? (int)$_POST['cpu'] : 0;
$up_ram = isset($_POST['ram']) ? (int)$_POST['ram'] : 0;
$up_disk = isset($_POST['disk']) ? (int)$_POST['disk'] : 0;

if (!$vps_id || ($up_cpu == 0 && $up_ram == 0 && $up_disk == 0)) {
    die(JsonMsg('error', 'Vui lòng chọn tài nguyên cần nâng cấp!'));
}

$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại hoặc bạn không có quyền!'));
}

$remaining_days = max(0, ceil(($vps['end_date'] - time()) / (24*3600)));
if ($remaining_days <= 0) {
    die(JsonMsg('error', 'VPS đã hết hạn, vui lòng gia hạn trước khi nâng cấp tài nguyên!'));
}

$margin = $db->site('vps_profit_margin_percent') ?: 0;
$cpu_price_raw = $db->site('vps_addon_cpu_price') ?: 30000;
$ram_price_raw = $db->site('vps_addon_ram_price') ?: 20000;
$disk_price_raw = $db->site('vps_addon_disk_price') ?: 10000;

$cpu_price = $cpu_price_raw + ($cpu_price_raw * $margin / 100);
$ram_price = $ram_price_raw + ($ram_price_raw * $margin / 100);
$disk_price = $disk_price_raw + ($disk_price_raw * $margin / 100);

$monthlyTotal = ($up_cpu * $cpu_price) + ($up_ram * $ram_price) + (($up_disk / 10) * $disk_price);
$proratedTotal = ceil($monthlyTotal * ($remaining_days / 30));

if ($proratedTotal <= 0) {
    die(JsonMsg('error', 'Số tiền nâng cấp không hợp lệ!'));
}

if ($data_user['money'] < $proratedTotal) {
    die(JsonMsg('error', 'Số dư không đủ để nâng cấp (Cần ' . format_cash($proratedTotal) . 'đ). Vui lòng nạp thêm!'));
}

$vpsApi = new TdhostAPI();

// Tính tổng tài nguyên mới để truyền vào API nếu API yêu cầu tổng (ở đây giả sử API nhận thông số cộng thêm hoặc tổng số)
// Giả định API Sunihost action=upgrade nhận vào số lượng tài nguyên mới TỔNG.
$new_cpu = $vps['cpu'] + $up_cpu;
$new_ram = $vps['ram'] + $up_ram;
$new_disk = $vps['disk'] + $up_disk;

$operationPayload = [
    'vps_id' => $vps_id,
    'remote_vps_id' => (string)$vps['vps_id'],
    'cpu' => $up_cpu,
    'ram' => $up_ram,
    'disk' => $up_disk,
    'price_total' => (string)$proratedTotal
];
$operationKey = operation_request_key('upgrade_vps', (int)$data_user['id'], $operationPayload, 900);
$operationState = operation_begin($db, 'upgrade_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

$res = $vpsApi->upgradeVps($vps['vps_id'], $new_cpu, $new_ram, $new_disk);

if (isset($res['error']) && $res['error'] == 0) {
    $db->update_safe("users", [
        'money' => $data_user['money'] - $proratedTotal
    ], " `id` = '{$data_user['id']}' ");
    
    $addon_desc = " (Thêm: +{$up_cpu} Core CPU, +{$up_ram}GB RAM, +{$up_disk}GB SSD)";
    insert_log_balance($data_user['id'], $data_user['money'], -$proratedTotal, $data_user['money'] - $proratedTotal, "Nâng cấp VPS #" . $vps['id'] . $addon_desc);

    $db->insert_safe("tbl_invoices", [
        'user_id' => $data_user['id'],
        'amount' => $proratedTotal,
        'description' => "Nâng cấp VPS #" . $vps['id'] . $addon_desc,
        'status' => 'paid',
        'created_at' => date('Y-m-d H:i:s')
    ]);

    $db->update("tbl_cloudvps", [
        'cpu' => $new_cpu,
        'ram' => $new_ram,
        'disk' => $new_disk
    ], " `id` = '{$vps['id']}' ");
    
    insert_log($data_user['id'], "Nâng cấp VPS #" . $vps['id'] . $addon_desc);
    
    if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
        $body = 'Xin chào <b>' . $data_user['username'] . '</b>,<br><br>';
        $body .= 'Dịch vụ Cloud VPS của bạn (IP: <b>' . $vps['ip_address'] . '</b>) vừa được nâng cấp cấu hình thành công!<br>';
        $body .= '<b>Cấu hình mua thêm:</b><br>';
        if ($up_cpu > 0) $body .= '- CPU: +' . $up_cpu . ' Core<br>';
        if ($up_ram > 0) $body .= '- RAM: +' . $up_ram . ' GB<br>';
        if ($up_disk > 0) $body .= '- Disk: +' . $up_disk . ' GB<br>';
        $body .= '<br>Cấu hình tổng hiện tại: <b>' . $new_cpu . ' Core CPU, ' . $new_ram . ' GB RAM, ' . $new_disk . ' GB SSD</b>.<br>';
        $body .= 'Trân trọng!';

        $chu_de = 'Xác nhận Nâng cấp Cloud VPS thành công - ' . $db->site('title');
        
        // Fix session deadlock
        session_write_close();
        
        $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
        $content = str_replace('{title}', 'Nâng Cấp Cấu Hình', $content);
        $content = str_replace('{content}', $body, $content);
        sendCSM($data_user['email'], $data_user['username'], $chu_de, $content, '');
    }

    $response = ['status' => 'success', 'msg' => 'Nâng cấp VPS thành công! Máy chủ có thể tự khởi động lại để nhận cấu hình mới.'];
    operation_finish($db, $operationKey, 'success', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
} else {
    $response = ['status' => 'error', 'msg' => 'Lỗi từ API nhà cung cấp: ' . ($res['message'] ?? 'Không hỗ trợ nâng cấp tự động qua API')];
    operation_finish($db, $operationKey, 'failed', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
}
