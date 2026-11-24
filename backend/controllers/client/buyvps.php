<?php
/*
 * VYNX-FEATURE: VPS_ORDER | Đặt VPS và giữ/trừ số dư
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/vps_checkout.php';
require_once $__vynxRoot . '/backend/services/vps_order_mail.php';
require_once $__vynxRoot . '/backend/services/vps_order_workflow.php';
require_once $__vynxRoot . '/backend/services/commerce_stock.php';

/* CHỨC NĂNG: MUA VPS - BƯỚC 1: KIỂM TRA NGƯỜI MUA VÀ YÊU CẦU
 * Nhận lựa chọn gói, hệ điều hành, chu kỳ, tài nguyên thêm và coupon từ form mua VPS.
 * POST/CSRF/đăng nhập giúp xác định người đang mua; hồ sơ đầy đủ được kiểm khi đặt mua thật.
 * Khóa theo tài khoản để các yêu cầu VPS của cùng người không cùng xử lý tiền một lúc.
 * Đọc tiếp trong file: tính giá -> báo giá hoặc đặt đơn -> giữ tiền -> cấp phát -> JSON kết quả.
 * Nghiệp vụ tiền nằm trong services/vps_checkout.php, không chỉ ở đoạn tạo VPS cuối file.
 */
// VYNX-FEATURE: VPS_ORDER | Chỉ nhận POST có CSRF và tài khoản đăng nhập; chưa tính giá hoặc trừ ví ở bước này.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập để tiếp tục!'));
}
if (($_POST['action'] ?? '') !== 'quote') {
    vynx_require_complete_profile_for_checkout($data_user);
}
// VYNX-FEATURE: VPS_ORDER | Khóa theo tài khoản trước khi xử lý để hai request mua/gia hạn không chạy chồng.
try {
    vps_checkout_account_lock($db, (int)$data_user['id']);
} catch (Throwable $exception) {
    die(JsonMsg('error', vps_checkout_error($exception)));
}

if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    die(JsonMsg('error', 'Vui lòng đồng ý Chính sách dịch vụ và Chính sách thanh toán trước khi đặt hàng.'));
}

// Các giá trị này là lựa chọn từ form, không phải dữ liệu đáng tin chỉ vì ép về số nguyên.
// package_id là mã gói, os_id là mã hệ điều hành, billing_cycle là số tháng mua; thiếu kỳ thì tạm dùng 1.
// CPU/RAM/disk ở dưới là phần mua THÊM, không phải tổng cấu hình máy đã bao gồm trong gói.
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

// VYNX-FEATURE: VPS_ORDER | Ô disk đếm số phần 10 GB. Ví dụ chọn 2 là mua thêm 20 GB, không phải 2 GB.
// $disk dùng nhân đơn giá một phần; $disk_gb dùng gửi nơi cấp máy và lưu cấu hình. Không đổi lẫn hai biến này.
$disk_gb = $disk * 10; // Đổi số phần mua thêm sang số GB thật của phần thêm.

if (!$package_id || !$os_id || !$billing_cycle) {
    die(JsonMsg('error', 'Vui lòng nhập đầy đủ thông tin bắt buộc.'));
}

// TdhostAPI chọn nguồn cấp VPS theo cấu hình hiện tại, có thể là nguồn thật hoặc bộ mô phỏng.
// Dữ liệu gói sẽ được đọc lại ở server thay vì nhận giá do trình duyệt tự gửi lên.
$vpsApi = new TdhostAPI();
// VYNX-FEATURE: VPS_DEMO | Mua VPS mô phỏng vẫn dùng checkout ví tài khoản và cần accept_demo, khác Hosting demo dùng ví riêng.
if ($vpsApi->isDemo() && ($_POST['action'] ?? '') !== 'quote' && (string)($_POST['accept_demo'] ?? '') !== '1') {
    die(JsonMsg('error', 'Dịch vụ chưa cấp kết nối SSH/RDP thật. Vui lòng xác nhận trước khi thanh toán bằng số dư ví.'));
}
// VYNX-FEATURE: VPS_CATALOG | Tìm lại package_id trong catalog của adapter; không nhận giá do trình duyệt tự khai.
$products = $vpsApi->getProducts('vps');
$manualApproval = $db->site('vps_order_manual_approval') === '1';
if ($manualApproval && !vynx_vps_orders_ready($db)) {
    die(JsonMsg('error', 'Hàng chờ cấp phát chưa sẵn sàng. Chưa trừ tiền; vui lòng liên hệ quản trị viên.'));
}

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

/* MUA VPS - BƯỚC 2: TÍNH GIÁ TẠI SERVER, KHÔNG TIN TỔNG TIỀN TRÊN FORM
 * Tìm lại gói trong catalog, lấy giá ứng với số tháng; chu kỳ không có giá thì dừng.
 * Tổng trước coupon = giá gói có biên giá bán + giá tài nguyên thêm theo chu kỳ.
 * Disk trên form là số đơn vị 10 GB; disk_gb là số GB dùng lúc cấp phát/lưu dịch vụ.
 * action=quote chỉ trả báo giá sau coupon, thoát trước phần tạo đơn và trừ số dư.
 */
// VYNX-FEATURE: VPS_ORDER | Chọn giá theo chu kỳ, sau đó cộng biên giá bán và tài nguyên mua thêm.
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

// VYNX-FEATURE: VPS_ORDER | Lấy phần trăm cộng giá do quản trị cấu hình, áp lên giá catalog của cả chu kỳ đã chọn.
// Ví dụ giả định giá kỳ là 100.000đ, margin=10 thì thành 110.000đ trước phần mua thêm/coupon.
// Đây là cách tính giá bán tại thời điểm đặt, chưa phải phép tính lợi nhuận và chưa lưu đủ giá vốn lịch sử.
$margin = $db->site('vps_profit_margin_percent') ?: 0;
$price_total = $price_total + ($price_total * $margin / 100);

// VYNX-FEATURE: VPS_ORDER | $rates là hệ số cho riêng phần tài nguyên mua thêm theo số tháng.
// Ví dụ mua 3 tháng dùng 0.97, nghĩa là phí phần thêm bằng 97% mức nhân thẳng 3 tháng; không giảm lại giá gói.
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
// $addon_monthly cộng phí CPU, RAM và số phần disk mua thêm của MỘT tháng.
// Nhân số tháng rồi nhân hệ số kỳ để ra addon_total. Ví dụ giả định phí thêm 50.000đ/tháng,
// mua 3 tháng, rate=0.97: phần thêm cả kỳ là 145.500đ. Sau đó mới cộng vào giá gói và xét coupon.
$addon_total = $addon_monthly * $billing_cycle * $rate;

$price_total += $addon_total;

// VYNX-FEATURE: COUPONS | Tính lại giá sau coupon tại server để không tin con số hiển thị cũ trên form.
// quote chỉ xin báo giá: die trả JSON ngay bên dưới, không chạy tới phần tạo checkout/trừ ví.
// Khi đặt thật có coupon và có expected_total, đối chiếu giá khách vừa thấy với giá vừa tính;
// nếu đã thay đổi thì yêu cầu áp lại mã trước, không âm thầm thu số khác với số khách xác nhận.
try {
    $price_total = vps_checkout_amount($price_total);
    if (isset($_POST['coupon']) && !is_string($_POST['coupon'])) throw new VpsCheckoutException('Mã giảm giá không hợp lệ.');
    $quote = vynx_vps_coupon_quote($db, (int)$data_user['id'], (string)($_POST['coupon'] ?? ''), $price_total, ($_POST['action'] ?? '') === 'quote');
    $price_total = $quote['total'];
    if (($_POST['action'] ?? '') !== 'quote' && $quote['code'] !== '' && isset($_POST['expected_total'])
        && (!is_string($_POST['expected_total']) || !ctype_digit($_POST['expected_total']) || (int)$_POST['expected_total'] !== $price_total)) {
        throw new VpsCheckoutException('Giá hoặc mã giảm giá đã thay đổi. Vui lòng áp lại mã trước khi thanh toán.');
    }
    if (($_POST['action'] ?? '') === 'quote') {
        die(json_encode(['status' => 'success', 'msg' => 'Đã áp dụng mã giảm giá.', 'quote' => $quote], JSON_UNESCAPED_UNICODE));
    }
} catch (Throwable $exception) {
    die(JsonMsg('error', vps_checkout_error($exception)));
}

// Chuẩn bị dữ liệu cho nơi cấp máy, chưa gửi mạng tại đây. Disk đã đổi sang GB; note nhận tên khách đặt.
// $apiParams có thể chứa dữ liệu truy cập nên không dùng nguyên mảng này làm thông báo/log công khai.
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

// VYNX-FEATURE: LEGAL_POLICIES | Lưu bằng chứng đồng ý chính sách; thất bại thì dừng trước bước trừ ví.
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
// VYNX-FEATURE: COUPONS | Chỉ đưa coupon có mã vào payload, giữ fingerprint đơn không coupon tương thích với checkout trước.
if ($quote['code'] !== '') $operationPayload['coupon'] = $quote['code'];
// VYNX-FEATURE: VPS_ORDER | Gom lựa chọn và giá đã tính thành nội dung nhận diện của đơn.
// operation_request_key nhận phạm vi buy_vps, người mua, nội dung và hạn 900 giây để tạo/kiểm mã chống gửi lặp.
// operation_begin ghi nhận lượt xử lý; replay_or_wait trả lại kết quả cũ hợp lệ hoặc dừng khi đang xử lý/mã xung đột.
// Hàm này không chốt tiền; bước vps_checkout_prepare phía dưới còn đọc hồ sơ checkout để tránh giữ ví lại cho cùng mã.
$operationKey = operation_request_key('buy_vps', (int)$data_user['id'], $operationPayload, 900);
$apiParams['operation_key'] = $operationKey;
$operationState = operation_begin($db, 'buy_vps', $operationKey, (int)$data_user['id'], $operationPayload, 900);
operation_replay_or_wait($operationState);

$addon_desc = "";
if ($cpu > 0 || $ram > 0 || $disk > 0) {
    $addon_desc = " (Mua thêm: +{$cpu} Core CPU, +{$ram}GB RAM, +{$disk_gb}GB SSD)";
}

try {
    // VYNX-FEATURE: VPS_ORDER | Giữ tiền và lượt dùng coupon trong cùng transaction với bản ghi checkout.
    /* MUA VPS - BƯỚC 3: GIỮ TIỀN VÀ TẠO HÓA ĐƠN CHỜ
     * operationKey là mã nhận diện cùng một yêu cầu; gửi lại mã cũ thì đọc kết quả cũ.
     * prepare giảm số dư, ghi sổ biến động, hóa đơn unpaid và checkout reserved cùng transaction.
     * reserved nghĩa là đã giữ tiền nhưng chưa có máy; lỗi ghi dữ liệu trong transaction thì hoàn tác.
     * Chưa gọi createOrder ở bước này. Không coi giữ tiền là bằng chứng VPS đã được tạo.
     */
    $state = vps_checkout_prepare($db, $operationKey, (int)$data_user['id'], $price_total,
        "Thanh toán mua gói VPS: " . $current_product['name'] . " ($billing_cycle tháng)" . $addon_desc,
        'buy', 0, operation_payload_hash($operationPayload), [
            'version' => 1, 'provider' => $vpsApi->isDemo() ? 'demo' : 'live', 'payload' => $operationPayload,
            'start_date' => time(), 'end_date' => time() + $billing_cycle * 30 * 86400,
        ], function ($db) use ($data_user, $operationKey, $quote, $package_id) {
            vynx_catalog_stock_lock($db,'vps',$package_id);
            if(vynx_catalog_stock_get($db,'vps',$package_id)['stock_status']!=='available')throw new VpsCheckoutException('Gói VPS đang hết hàng hoặc tạm ngừng. Chưa trừ số dư.');
            vynx_vps_coupon_reserve($db, (int)$data_user['id'], $operationKey, $quote);
        });
    // [Đã giữ tiền từ lượt trước] replay dừng request nếu prepare tìm checkout cũ; không đi xuống createOrder lần nữa.
    // Chỉ state.created=true mới được tiếp tục cấp phát hoặc đưa đơn vào hàng chờ.
    vps_checkout_replay($state);
    // VYNX-FEATURE: VPS_FULFILLMENT | Nếu bật duyệt tay, đưa vào hàng chờ; không gọi createOrder ngay.
    // MUA VPS - BƯỚC 4A: Nếu cần duyệt, lưu hàng chờ để quản trị viên/worker xử lý sau.
    // JSON nhận đơn thành công ở nhánh này không có nghĩa đã cấp VPS hoặc có SSH/RDP thật.
    if ($manualApproval) {
        $response = vynx_vps_orders_enqueue($db, $operationKey, (int)$data_user['id'], $apiParams);
        operation_finish($db, $operationKey, 'success', $response);
        die(json_encode($response, JSON_UNESCAPED_UNICODE));
    }
    // VYNX-FEATURE: VPS_FULFILLMENT | Gọi adapter rồi lưu VPS theo chủ sở hữu; mã hóa mật khẩu trước khi ghi database.
    /* MUA VPS - BƯỚC 4B: CẤP PHÁT NGAY QUA ADAPTER
     * Callback thứ nhất gửi lệnh tạo VPS; callback thứ hai lưu kết quả vào tbl_cloudvps.
     * Callback là hàm được chuyển cho checkout gọi đúng thời điểm, không chạy ngay khi khai báo.
     * Checkout quyết định chốt paid, hoàn refunded hoặc review nếu chưa rõ kết quả phía cấp phát.
     * Adapter demo chỉ mô phỏng; cùng giao diện thành công không chứng minh có máy chủ thật.
     */
    $response = vps_checkout_execute($db, $operationKey, (int)$data_user['id'],
        function () use ($vpsApi, $apiParams) { return $vpsApi->createOrder($apiParams); },
        function ($db, $result) use ($data_user, $os_id, $package_id, $billing_cycle, $cpu, $ram, $disk_gb, &$api_ip, &$api_password) {
            $api_ip = $result['data']['ip_address'];
            $api_password = $result['data']['password'];
            if (!$db->insert_safe('tbl_cloudvps', [
                'user_id' => $data_user['id'], 'vps_id' => $result['data']['vps_id'],
                'os_id' => $os_id, 'package_id' => $package_id, 'ip_address' => $api_ip,
                'password' => encryptAES($api_password), 'status' => 'active',
                'start_date' => time(), 'end_date' => time() + ($billing_cycle * 30 * 24 * 3600),
                'cpu' => $cpu, 'ram' => $ram, 'disk' => $disk_gb,
                'provider' => $result['data']['provider'] ?? 'live',
            ])) {
                throw new RuntimeException('Cannot persist purchased VPS');
            }
        },
        ['status' => 'success', 'msg' => $vpsApi->isDemo() ? 'Đã khởi tạo dịch vụ thành công. Xem thông tin trong Cloud VPS đã mua; kết nối SSH/RDP thật chưa được cấp.' : 'VPS đã được khởi tạo thành công! Vui lòng chờ 1-3 phút để HĐH cài đặt xong.']);
} catch (Throwable $exception) {
    $response = ['status' => 'error', 'msg' => vps_checkout_error($exception)];
}
// VYNX-FEATURE: VPS_ORDER | Lưu kết quả cho retry; chỉ xếp hàng email khi checkout trả thành công.
operation_finish($db, $operationKey, $response['status'] === 'success' ? 'success' : 'failed', $response);
if ($response['status'] === 'success') {
    insert_log($data_user['id'], 'Khởi tạo Cloud VPS (' . $current_product['name'] . ') thành công!');

    vynx_vps_mail_enqueue($db, $operationKey);

}
die(json_encode($response, JSON_UNESCAPED_UNICODE));
