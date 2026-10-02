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
    die(JsonMsg('error', 'Vui lòng đăng nhập để tiếp tục!'));
}

if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    die(JsonMsg('error', 'Vui lòng đồng ý Chính sách dịch vụ và Chính sách thanh toán trước khi đặt hàng.'));
}

$package_id = isset($_POST['package_id']) ? (int)$_POST['package_id'] : 0;
$os_id = isset($_POST['os_id']) ? (int)$_POST['os_id'] : 0;
$billing_cycle = isset($_POST['billing_cycle']) ? (int)$_POST['billing_cycle'] : 1;
$password = isset($_POST['password']) ? Anti_xss($_POST['password']) : '';
$server_name = isset($_POST['server_name']) ? Anti_xss($_POST['server_name']) : '';

$cpu = isset($_POST['cpu']) ? (int)$_POST['cpu'] : 0;
$ram = isset($_POST['ram']) ? (int)$_POST['ram'] : 0;
$disk = isset($_POST['disk']) ? (int)$_POST['disk'] : 0;

if ($cpu < 0) $cpu = 0;
if ($ram < 0) $ram = 0;
if ($disk < 0) $disk = 0;

$disk_gb = $disk * 10; // Convert 1 unit (10GB) to GB

if (!$package_id || !$os_id || !$billing_cycle) {
    die(JsonMsg('error', 'Vui lòng nhập đầy đủ thông tin bắt buộc.'));
}

// Gọi API lấy giá gốc
$vpsApi = new TdhostAPI();
$products = $vpsApi->getProducts('vps');

$current_product = null;
if (isset($products['error']) && $products['error'] == 0 && !empty($products['data'])) {
    foreach ($products['data'] as $p) {
        if ($p['id'] == $package_id) {
            $current_product = $p;
            break;
        }
    }
}

if (!$current_product) {
    die(JsonMsg('error', 'Gói VPS không tồn tại hoặc đã ngừng bán!'));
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
    die(JsonMsg('error', 'Chu kỳ thanh toán không hợp lệ hoặc gói không hỗ trợ chu kỳ này!'));
}

// Apply profit margin to base price
$margin = $db->site('vps_profit_margin_percent') ?: 0;
$price_total = $price_total + ($price_total * $margin / 100);

// Calculate addon price with cycle discount rates
$rates = [
    1 => 1.0,
    2 => 0.98,
    3 => 0.97,
    6 => 0.94,
    12 => 0.88,
    24 => 0.76,
    36 => 0.64
];
$rate = $rates[$billing_cycle] ?? 1.0;

$addon_cpu_price = $db->site('vps_addon_cpu_price') ?: 30000;
$addon_ram_price = $db->site('vps_addon_ram_price') ?: 20000;
$addon_disk_price = $db->site('vps_addon_disk_price') ?: 10000;

$addon_monthly = ($cpu * $addon_cpu_price) + ($ram * $addon_ram_price) + ($disk * $addon_disk_price);
$addon_total = $addon_monthly * $billing_cycle * $rate;

$price_total += $addon_total;

if ($data_user['money'] < $price_total) {
    die(JsonMsg('error', 'Số dư không đủ. Vui lòng nạp thêm tiền!'));
}

// Cấu hình tham số gửi API
$apiParams = [
    'product_id' => $package_id,
    'os_id' => $os_id,
    'billing_cycle' => $billing_cycle,
    'password' => $password,
    'note' => $server_name,
    'cpu' => $cpu,
    'ram' => $ram,
    'disk' => $disk_gb
];

if (!legal_record_acceptances(
    $db,
    (int)$data_user['id'],
    ['service', 'payment_refund'],
    'checkout_vps',
    'vps_package',
    (string)$package_id
)) {
    die(JsonMsg('error', 'Không thể lưu xác nhận chính sách. Giao dịch chưa bị trừ tiền, vui lòng thử lại.'));
}

$operationPayload = [
    'package_id' => $package_id,
    'os_id' => $os_id,
    'billing_cycle' => $billing_cycle,
    'server_name' => $server_name,
    'cpu' => $cpu,
    'ram' => $ram,
    'disk' => $disk,
    'price_total' => (string)$price_total
];
$operationKey = operation_request_key('buy_vps', (int)$data_user['id'], $operationPayload, 900);
$operationState = operation_begin($db, 'buy_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

// Trừ tiền người dùng trước (để đảm bảo an toàn)
$db->update_safe("users", [
    'money' => $data_user['money'] - $price_total
], " `id` = ? ", [$data_user['id']]);

$addon_desc = "";
if ($cpu > 0 || $ram > 0 || $disk > 0) {
    $addon_desc = " (Mua thêm: +{$cpu} Core CPU, +{$ram}GB RAM, +{$disk_gb}GB SSD)";
}

// Ghi log biến động số dư
$db->insert_safe("log_balance", [
    'money_before' => $data_user['money'],
    'money_change' => -$price_total,
    'money_after' => $data_user['money'] - $price_total,
    'time' => date('Y-m-d H:i:s'),
    'content' => "Thanh toán mua gói VPS: " . $current_product['name'] . " ($billing_cycle tháng)" . $addon_desc,
    'user_id' => $data_user['id']
]);

// Sinh hóa đơn (Invoice)
$db->insert_safe("tbl_invoices", [
    'user_id' => $data_user['id'],
    'amount' => $price_total,
    'description' => "Thanh toán mua gói VPS: " . $current_product['name'] . " ($billing_cycle tháng)" . $addon_desc,
    'status' => 'paid',
    'created_at' => date('Y-m-d H:i:s')
]);

// Gọi API tạo đơn hàng
$orderResponse = $vpsApi->createOrder($apiParams);

if (isset($orderResponse['error']) && $orderResponse['error'] == 0) {
    // API tạo thành công
    $api_vps_id = $orderResponse['data']['vps_id'] ?? 0;
    $api_ip = $orderResponse['data']['ip_address'] ?? '';
    $api_password = $orderResponse['data']['password'] ?? $password;
    
    // Lưu vào CSDL
    $db->insert_safe("tbl_cloudvps", [
        'user_id' => $data_user['id'],
        'vps_id' => $api_vps_id,
        'os_id' => $os_id,
        'package_id' => $package_id,
        'ip_address' => $api_ip,
        'password' => encryptAES($api_password), // Mã hóa password trước khi lưu
        'status' => 'active',
        'start_date' => time(),
        'end_date' => time() + ($billing_cycle * 30 * 24 * 3600),
        'cpu' => $cpu,
        'ram' => $ram,
        'disk' => $disk_gb
    ]);
    
    insert_log($data_user['id'], 'Khởi tạo Cloud VPS (' . $current_product['name'] . ') thành công!');

    if ($db->site('pass_email_smtp') != '' && $db->site('email_smtp') != '') {
        $body = 'Cảm ơn bạn đã tin tưởng và sử dụng dịch vụ tại ' . $db->site('title') . '.<br><br>';
        $body .= '<b>Thông tin máy chủ Cloud VPS của bạn:</b><br>';
        $body .= '- Gói dịch vụ: <b>' . $current_product['name'] . '</b><br>';
        $body .= '- IP Address: <b>' . $api_ip . '</b><br>';
        $body .= '- Mật khẩu root: <b>' . $api_password . '</b><br>';
        $body .= '- Chu kỳ: <b>' . $billing_cycle . ' tháng</b><br><br>';
        $body .= 'Vui lòng bảo mật thông tin đăng nhập này. Trân trọng!';

        $chu_de = 'Thông tin Khởi tạo Cloud VPS mới - ' . $db->site('title');
        
        // Fix session deadlock
        session_write_close();
        
        $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions ?? []));
        $content = str_replace('{title}', 'Khởi tạo Cloud VPS thành công', $content);
        $content = str_replace('{content}', $body, $content);
        $bcc = $db->site('title');
        sendCSM($data_user['email'], $data_user['username'], $chu_de, $content, $bcc);
    }

    $response = ['status' => 'success', 'msg' => 'VPS đã được khởi tạo thành công! Vui lòng chờ 1-3 phút để HĐH cài đặt xong.'];
    operation_finish($db, $operationKey, 'success', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
} else {
    // Hoàn tiền nếu API lỗi
    $db->update_safe("users", [
        'money' => $data_user['money'] // Trả lại số dư cũ
    ], " `id` = ? ", [$data_user['id']]);
    
    $db->insert_safe("log_balance", [
        'money_before' => $data_user['money'] - $price_total,
        'money_change' => $price_total,
        'money_after' => $data_user['money'],
        'time' => date('Y-m-d H:i:s'),
        'content' => "Hoàn tiền do lỗi tạo VPS API",
        'user_id' => $data_user['id']
    ]);
    
    $apiErrorMsg = isset($orderResponse['message']) ? $orderResponse['message'] : 'Lỗi không xác định từ nhà cung cấp';
    $response = ['status' => 'error', 'msg' => 'Lỗi API: ' . $apiErrorMsg];
    operation_finish($db, $operationKey, 'failed', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
}
