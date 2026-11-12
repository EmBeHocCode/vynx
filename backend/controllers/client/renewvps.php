<?php
/*
 * VYNX-FEATURE: VPS_RENEW | Gia hạn VPS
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
/* CHỨC NĂNG: GIA HẠN VPS - KÉO DÀI THỜI GIAN, KHÔNG MUA MÁY MỚI
 * Nhận ID dịch vụ và số tháng; trước tiên tìm kết quả yêu cầu cũ để tránh tính tiền/gia hạn lặp.
 * Kiểm người sở hữu và trạng thái, lấy giá gói + tài nguyên thêm đã lưu, tính lại phí tại server.
 * Checkout giữ tiền, gọi renewVps; chỉ khi thành công mới cập nhật end_date trong tbl_cloudvps.
 * Hạn mới cộng từ mốc lớn hơn giữa hạn cũ và hiện tại để không mất ngày còn lại.
 * terminal=false trong phản hồi nghĩa là chưa chốt; tra mã cũ thay vì coi là đã thất bại chắc chắn.
 */
// VYNX-FEATURE: VPS_RENEW | Tra giao dịch cũ trước; retry không được tạo mã mới hoặc giữ tiền lần nữa.
$previous = vynx_vps_request_status($db, (int)$data_user['id'], 'renew', (int)($_POST['vps_id'] ?? 0), $_POST);
if ($previous !== null) vynx_management_reply($previous);
try {
    vps_checkout_account_lock($db, (int)$data_user['id']);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => vps_checkout_error($exception)]);
}

$vps_id = isset($_POST['vps_id']) ? (int)$_POST['vps_id'] : 0;
$billing_cycle = isset($_POST['billing_cycle']) ? (int)$_POST['billing_cycle'] : 0;

if (!$vps_id || !in_array($billing_cycle, [1, 2, 3, 6, 12, 24, 36])) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Dữ liệu không hợp lệ.']);
}

// VYNX-FEATURE: VPS_RENEW | Dịch vụ phải thuộc tài khoản; suspended/terminated không được gia hạn qua luồng này.
$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'VPS không tồn tại hoặc bạn không có quyền!']);
}
if (in_array($vps['status'], ['suspended', 'terminated'], true)) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Dịch vụ đang bị khóa hoặc đã hủy. Vui lòng liên hệ hỗ trợ.']);
}

$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');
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
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Chưa lấy được gói VPS để gia hạn. Vui lòng thử lại sau hoặc liên hệ hỗ trợ.']);
}

// VYNX-FEATURE: VPS_RENEW | Giá lấy lại từ catalog, cộng biên giá và addon đã lưu của VPS theo chu kỳ mới.
$price_total = 0;
if ($billing_cycle == 1) $price_total = $current_product['pricing']['monthly']['amount'] ?? 0;
if ($billing_cycle == 2) $price_total = $current_product['pricing']['twomonthly']['amount'] ?? 0;
if ($billing_cycle == 3) $price_total = $current_product['pricing']['quarterly']['amount'] ?? 0;
if ($billing_cycle == 6) $price_total = $current_product['pricing']['semi_annually']['amount'] ?? 0;
if ($billing_cycle == 12) $price_total = $current_product['pricing']['annually']['amount'] ?? 0;
if ($billing_cycle == 24) $price_total = $current_product['pricing']['biennially']['amount'] ?? 0;
if ($billing_cycle == 36) $price_total = $current_product['pricing']['triennially']['amount'] ?? 0;

if ($price_total == 0) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Không tìm thấy thông tin giá cho chu kỳ này!']);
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
// [Đơn vị tính giá gia hạn] DB lưu disk thêm bằng GB, đơn giá addon theo mỗi 10 GB nên chia 10.
// Không dùng số đơn vị giá này làm GB gửi provider; hai đơn vị phục vụ hai bước khác nhau.
$disk = (int)$vps['disk'] / 10; 

$addon_monthly = ($cpu * $addon_cpu_price) + ($ram * $addon_ram_price) + ($disk * $addon_disk_price);
$addon_total = $addon_monthly * $billing_cycle * $rate;

$price_total += $addon_total;

try {
    $price_total = vps_checkout_amount($price_total);
} catch (Throwable $exception) {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => vps_checkout_error($exception)]);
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
// VYNX-FEATURE: VPS_RENEW | Khóa thao tác theo user/client key và hash payload gồm cả ID remote, chu kỳ và tổng phí; replay trước giữ ví.
$operationKey = operation_request_key('renew_vps', (int)$data_user['id'], $operationPayload, 900);
$operationState = operation_begin($db, 'renew_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

try {
    // VYNX-FEATURE: VPS_RENEW | Giữ ví qua checkout chung và lưu trạng thái trước gia hạn để có căn cứ đối soát.
    $state = vps_checkout_prepare($db, $operationKey, (int)$data_user['id'], $price_total,
        "Gia hạn gói VPS: " . $current_product['name'] . " ($billing_cycle tháng)",
        'renew', $vps_id, operation_payload_hash($operationPayload), [
            'version' => 1, 'provider' => $vps['provider'] ?? 'live', 'payload' => $operationPayload,
            'before_end_date' => (int)$vps['end_date'],
            'before_state' => $vpsApi->isDemo() ? ($db->get_row_safe('SELECT state FROM vps_demo_allocations WHERE id = ?', [-(int)$vps['vps_id']])['state'] ?? null) : null,
            'end_date' => max((int)$vps['end_date'], time()) + ($billing_cycle === 12 ? 365 : $billing_cycle * 30) * 86400,
        ]);
    vps_checkout_replay($state);
    $response = vps_checkout_execute($db, $operationKey, (int)$data_user['id'],
        function () use ($vpsApi, $vps, $billingcycle_str) { return $vpsApi->renewVps($vps['vps_id'], $billingcycle_str); },
        function ($db, $result) use ($vps, $data_user, $billing_cycle, &$new_end_date) {
            $current = $db->get_row_safe('SELECT `end_date` FROM `tbl_cloudvps` WHERE `id` = ? AND `user_id` = ? FOR UPDATE', [(int)$vps['id'], (int)$data_user['id']]);
            if (!$current) {
                throw new RuntimeException('VPS no longer belongs to customer');
            }
            // VYNX-FEATURE: VPS_RENEW | Chỉ khi provider thành công mới cộng hạn từ mốc lớn hơn giữa hạn cũ và hiện tại.
            // VYNX-FEATURE: VPS_RENEW | Quy ước hiện tại: riêng 12 tháng là 365 ngày, các chu kỳ khác nhân 30; không dùng phép cộng tháng lịch.
            $days = $billing_cycle === 12 ? 365 : $billing_cycle * 30;
            $new_end_date = max((int)$current['end_date'], time()) + ($days * 24 * 3600);
            if (!$db->update_safe('tbl_cloudvps', ['end_date' => $new_end_date, 'status' => 'active'], '`id` = ? AND `user_id` = ?', [(int)$vps['id'], (int)$data_user['id']])) {
                throw new RuntimeException('Cannot persist VPS renewal');
            }
        }, ['status' => 'success', 'msg' => $vpsApi->isDemo() ? 'Gia hạn VPS mô phỏng thành công.' : 'Gia hạn VPS thành công!']);
} catch (Throwable $exception) {
    $response = ['status' => 'error', 'terminal' => false, 'msg' => vps_checkout_error($exception)];
    try {
        // VYNX-FEATURE: VPS_RENEW | Khi có exception, ưu tiên trạng thái đã lưu; lỗi chưa rõ giữ terminal=false để tra lại.
        $record = vynx_vps_request_status($db, (int)$data_user['id'], 'renew', $vps_id, $_POST);
        if ($record !== null) $response = $record;
        elseif ($exception instanceof VpsCheckoutException) $response['terminal'] = true;
    } catch (Throwable $ignored) {}
}
// VYNX-FEATURE: VPS_RENEW | Lưu cache phản hồi rồi ghi log/xếp mail khi thành công; lỗi mail không yêu cầu gia hạn hoặc thanh toán lại.
vynx_management_finish($db, $operationKey, $response);
if ($response['status'] === 'success') {
    vynx_management_log($db, (int)$data_user['id'], "Gia hạn VPS #" . $vps['id'] . " thêm $billing_cycle tháng");
    $body = '<p>VPS #' . (int)$vps['id'] . ' đã gia hạn ' . (int)$billing_cycle . ' tháng. Hết hạn: ' . date('H:i:s d-m-Y', $new_end_date) . '.</p>';
    if ($vpsApi->isDemo()) $body .= '<p>VPS mô phỏng, không có máy chủ thật.</p>';
    vynx_service_mail_enqueue($db, $operationKey, (int)$data_user['id'], 'Gia hạn Cloud VPS thành công', $body);
}
if ($response['status'] === 'success') vynx_management_reply($response + ['terminal' => true]);
vynx_management_reply($response + ['terminal' => false]);
