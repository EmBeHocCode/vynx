<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/vps_checkout.php';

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
try {
    $up_cpu = vps_checkout_resource($_POST['cpu'] ?? 0);
    $up_ram = vps_checkout_resource($_POST['ram'] ?? 0);
    $up_disk = vps_checkout_resource($_POST['disk'] ?? 0, 10);
    vps_checkout_account_lock($db, (int)$data_user['id']);
} catch (Throwable $exception) {
    die(JsonMsg('error', vps_checkout_error($exception)));
}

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

try {
    $proratedTotal = vps_checkout_amount($proratedTotal);
} catch (Throwable $exception) {
    die(JsonMsg('error', vps_checkout_error($exception)));
}

$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');

// Tính tổng tài nguyên mới để truyền vào API nếu API yêu cầu tổng (ở đây giả sử API nhận thông số cộng thêm hoặc tổng số)
// Giả định API Sunihost action=upgrade nhận vào số lượng tài nguyên mới TỔNG.
$new_cpu = $vps['cpu'] + $up_cpu;
$new_ram = $vps['ram'] + $up_ram;
$new_disk = $vps['disk'] + $up_disk;
if (max($new_cpu, $new_ram, $new_disk) > 2147483647) {
    die(JsonMsg('error', 'Tổng tài nguyên vượt giới hạn cho phép.'));
}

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

try {
    $state = vps_checkout_prepare($db, $operationKey, (int)$data_user['id'], $proratedTotal,
        "Nâng cấp VPS #" . $vps['id'] . " (Thêm: +{$up_cpu} Core CPU, +{$up_ram}GB RAM, +{$up_disk}GB SSD)",
        'upgrade', $vps_id, operation_payload_hash($operationPayload), [
            'version' => 1, 'provider' => $vps['provider'] ?? 'live', 'payload' => $operationPayload,
            'before_cpu' => (int)$vps['cpu'], 'before_ram' => (int)$vps['ram'], 'before_disk' => (int)$vps['disk'],
            'cpu' => (int)$new_cpu, 'ram' => (int)$new_ram, 'disk' => (int)$new_disk,
        ]);
    vps_checkout_replay($state);
    $response = vps_checkout_execute($db, $operationKey, (int)$data_user['id'],
        function () use ($vpsApi, $vps, $new_cpu, $new_ram, $new_disk) { return $vpsApi->upgradeVps($vps['vps_id'], $new_cpu, $new_ram, $new_disk); },
        function ($db, $result) use ($vps, $data_user, $new_cpu, $new_ram, $new_disk) {
            if (!$db->update_safe('tbl_cloudvps', ['cpu' => $new_cpu, 'ram' => $new_ram, 'disk' => $new_disk], '`id` = ? AND `user_id` = ?', [(int)$vps['id'], (int)$data_user['id']])) {
                throw new RuntimeException('Cannot persist VPS upgrade');
            }
        }, ['status' => 'success', 'msg' => $vpsApi->isDemo() ? 'Nâng cấp VPS mô phỏng thành công.' : 'Nâng cấp VPS thành công! Máy chủ có thể tự khởi động lại để nhận cấu hình mới.']);
} catch (Throwable $exception) {
    $response = ['status' => 'error', 'msg' => vps_checkout_error($exception)];
}
operation_finish($db, $operationKey, $response['status'] === 'success' ? 'success' : 'failed', $response);
if ($response['status'] === 'success') {
    $addon_desc = " (Thêm: +{$up_cpu} Core CPU, +{$up_ram}GB RAM, +{$up_disk}GB SSD)";
    insert_log($data_user['id'], "Nâng cấp VPS #" . $vps['id'] . $addon_desc);
    
    if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
        $body = 'Xin chào <b>' . $data_user['username'] . '</b>,<br><br>';
        $body .= 'Dịch vụ Cloud VPS của bạn (IP: <b>' . $vps['ip_address'] . '</b>) vừa được nâng cấp cấu hình thành công!<br>';
        $body .= '<b>Cấu hình mua thêm:</b><br>';
        if ($vpsApi->isDemo()) $body .= '<b>Đây là VPS mô phỏng, không có máy chủ thật.</b><br>';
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

}
die(json_encode($response, JSON_UNESCAPED_UNICODE));
