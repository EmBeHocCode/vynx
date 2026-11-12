<?php
/*
 * VYNX-FEATURE: VPS_UPGRADE | Nâng cấp tài nguyên VPS
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/vps_checkout.php';
require_once $__vynxRoot . '/backend/services/service_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!vynx_management_csrf($_POST, $_SESSION)) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Lỗi xác thực CSRF! Vui lòng tải lại trang để kiểm tra giao dịch.']);
}

if (!$user) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Vui lòng đăng nhập!']);
}

/* CHỨC NĂNG: NÂNG CẤP VPS - MUA THÊM TÀI NGUYÊN TRONG THỜI GIAN CÒN HẠN
 * cpu/ram/disk nhận từ form là phần muốn tăng, không phải tổng cấu hình sau nâng cấp.
 * Tìm kết quả giao dịch cũ, kiểm chủ sở hữu, active, còn hạn và bước tăng hợp lệ trước khi thu tiền.
 * Phí = giá tài nguyên thêm theo tháng có biên giá bán x số ngày còn lại / 30, làm tròn lên.
 * Tổng mới = số đang lưu + phần tăng; gửi tổng đó tới adapter, thành công mới ghi tbl_cloudvps.
 * Checkout dùng chung với mua/gia hạn nên timeout chuyển chờ đối soát, không tự cộng tài nguyên lại.
 */
$vps_id = isset($_POST['vps_id']) ? (int)$_POST['vps_id'] : 0;
try {
    // VYNX-FEATURE: VPS_UPGRADE | Tra mã giao dịch cũ trước khi tính giá lại để retry không nâng tài nguyên hai lần.
    $previous = vynx_vps_request_status($db, (int)$data_user['id'], 'upgrade', $vps_id, $_POST);
    if ($previous !== null) vynx_management_reply($previous);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => vps_checkout_error($exception)]);
}
try {
    // VYNX-FEATURE: VPS_UPGRADE | Chỉ nhận số nguyên không âm; disk phải tăng theo bước 10 GB.
    $up_cpu = vps_checkout_resource($_POST['cpu'] ?? 0);
    $up_ram = vps_checkout_resource($_POST['ram'] ?? 0);
    $up_disk = vps_checkout_resource($_POST['disk'] ?? 0, 10);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => $exception instanceof VpsCheckoutException, 'msg' => vps_checkout_error($exception)]);
}
try {
    vps_checkout_account_lock($db, (int)$data_user['id']);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => vps_checkout_error($exception)]);
}

if (!$vps_id || ($up_cpu == 0 && $up_ram == 0 && $up_disk == 0)) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Vui lòng chọn tài nguyên cần nâng cấp!']);
}

// VYNX-FEATURE: VPS_UPGRADE | Kiểm tra sở hữu, trạng thái active và hạn dùng trước khi tính tiền nâng cấp.
$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'VPS không tồn tại hoặc bạn không có quyền!']);
}
if ($vps['status'] !== 'active') {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'VPS không ở trạng thái hoạt động nên không thể nâng cấp.']);
}

// VYNX-FEATURE: VPS_UPGRADE | Làm tròn lên số ngày còn hạn; hết hạn phải gia hạn trước, không gửi upgrade với phí bằng 0.
$remaining_days = max(0, ceil(($vps['end_date'] - time()) / (24*3600)));
if ($remaining_days <= 0) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'VPS đã hết hạn, vui lòng gia hạn trước khi nâng cấp tài nguyên!']);
}

$margin = $db->site('vps_profit_margin_percent') ?: 0;
$cpu_price_raw = $db->site('vps_addon_cpu_price') ?: 30000;
$ram_price_raw = $db->site('vps_addon_ram_price') ?: 20000;
$disk_price_raw = $db->site('vps_addon_disk_price') ?: 10000;

$cpu_price = $cpu_price_raw + ($cpu_price_raw * $margin / 100);
$ram_price = $ram_price_raw + ($ram_price_raw * $margin / 100);
$disk_price = $disk_price_raw + ($disk_price_raw * $margin / 100);

// VYNX-FEATURE: VPS_UPGRADE | Phí addon theo tháng được phân bổ theo số ngày còn lại/30, làm tròn lên.
$monthlyTotal = ($up_cpu * $cpu_price) + ($up_ram * $ram_price) + (($up_disk / 10) * $disk_price);
// [Phí theo ngày còn lại] Còn ít ngày thì phí thấp hơn nguyên tháng, cùng lượng tài nguyên thêm.
// ceil làm tròn lên phí cuối; nâng cấp không tăng end_date, chỉ tăng tài nguyên trong thời gian đã mua.
$proratedTotal = ceil($monthlyTotal * ($remaining_days / 30));

if ($proratedTotal <= 0) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Số tiền nâng cấp không hợp lệ!']);
}

try {
    $proratedTotal = vps_checkout_amount($proratedTotal);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => vps_checkout_error($exception)]);
}

$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');

// VYNX-FEATURE: VPS_UPGRADE | Luồng hiện tại truyền tổng tài nguyên mới cho adapter; contract live cần đối chiếu nhà cung cấp.
$new_cpu = $vps['cpu'] + $up_cpu;
$new_ram = $vps['ram'] + $up_ram;
$new_disk = $vps['disk'] + $up_disk;
if (max($new_cpu, $new_ram, $new_disk) > 2147483647) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Tổng tài nguyên vượt giới hạn cho phép.']);
}

$operationPayload = [
    'vps_id' => $vps_id,
    'remote_vps_id' => (string)$vps['vps_id'],
    'cpu' => $up_cpu,
    'ram' => $up_ram,
    'disk' => $up_disk,
    'price_total' => (string)$proratedTotal
];
// VYNX-FEATURE: VPS_UPGRADE | Payload lưu phần tăng, context checkout lưu tổng trước/sau; cùng key khác tài nguyên phải bị phát hiện.
$operationKey = operation_request_key('upgrade_vps', (int)$data_user['id'], $operationPayload, 900);
$operationState = operation_begin($db, 'upgrade_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

try {
    // VYNX-FEATURE: VPS_UPGRADE | Lưu cấu hình trước/sau cùng khoản giữ ví, làm căn cứ khi provider trả kết quả không rõ.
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
        // VYNX-FEATURE: VPS_UPGRADE | Callback chỉ chạy khi checkout nhận thành công; cập nhật đúng VPS thuộc tài khoản.
        function ($db, $result) use ($vps, $data_user, $new_cpu, $new_ram, $new_disk) {
            if (!$db->update_safe('tbl_cloudvps', ['cpu' => $new_cpu, 'ram' => $new_ram, 'disk' => $new_disk], '`id` = ? AND `user_id` = ?', [(int)$vps['id'], (int)$data_user['id']])) {
                throw new RuntimeException('Cannot persist VPS upgrade');
            }
        }, ['status' => 'success', 'msg' => $vpsApi->isDemo() ? 'Nâng cấp VPS mô phỏng thành công.' : 'Nâng cấp VPS thành công! Máy chủ có thể tự khởi động lại để nhận cấu hình mới.']);
} catch (Throwable $exception) {
    $response = ['status' => 'error', 'terminal' => false, 'msg' => vps_checkout_error($exception)];
    try {
        // VYNX-FEATURE: VPS_UPGRADE | Exception thì tra kết quả bền bằng khóa cũ; chỉ lỗi nghiệp vụ chắc chắn mới coi terminal khi chưa có checkout.
        $record = vynx_vps_request_status($db, (int)$data_user['id'], 'upgrade', $vps_id, $_POST);
        if ($record !== null) $response = $record;
        elseif ($exception instanceof VpsCheckoutException) $response['terminal'] = true;
    } catch (Throwable $ignored) {}
}
// VYNX-FEATURE: VPS_UPGRADE | Chốt cache phản hồi, log và mail sau kết quả; không tự cộng tài nguyên lại khi cập nhật cache/mail lỗi.
vynx_management_finish($db, $operationKey, $response);
if ($response['status'] === 'success') {
    $addon_desc = " (Thêm: +{$up_cpu} Core CPU, +{$up_ram}GB RAM, +{$up_disk}GB SSD)";
    vynx_management_log($db, (int)$data_user['id'], "Nâng cấp VPS #" . $vps['id'] . $addon_desc);
    $body = '<p>VPS #' . (int)$vps['id'] . ' đã nâng cấp: ' . (int)$new_cpu . ' CPU, ' . (int)$new_ram . ' GB RAM, ' . (int)$new_disk . ' GB SSD.</p>';
    if ($vpsApi->isDemo()) $body .= '<p>VPS mô phỏng, không có máy chủ thật.</p>';
    vynx_service_mail_enqueue($db, $operationKey, (int)$data_user['id'], 'Nâng cấp Cloud VPS thành công', $body);
}
if ($response['status'] === 'success') vynx_management_reply($response + ['terminal' => true]);
vynx_management_reply($response + ['terminal' => false]);
