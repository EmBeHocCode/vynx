<?php
/*
 * VYNX-FEATURE: CRONJOB_ORDER | Đặt dịch vụ Cronjob
 */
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
// VYNX-FEATURE: CRONJOB_ORDER | Sau POST/CSRF/đăng nhập, yêu cầu hồ sơ đầy đủ và đồng ý chính sách trước bước thu tiền.
vynx_require_complete_profile_for_checkout($data_user);

if ((string)($_POST['accept_policies'] ?? '') !== '1') {
    die(JsonMsg('error', 'Vui lòng đồng ý Chính sách dịch vụ và Chính sách thanh toán trước khi đặt hàng.'));
}

/* CHỨC NĂNG: THUÊ CRONJOB - ĐĂNG KÝ TÁC VỤ GỌI URL THEO LỊCH
 * URL là địa chỉ tác vụ, cron_expression mô tả lịch, method/headers/body là tham số yêu cầu HTTP.
 * Lấy server/giá từ AgencyAPI, tính giá bán và số tháng, kiểm ví rồi lưu chấp thuận chính sách.
 * Nhánh cũ trừ ví bằng RemoveCredits trước createCronjob; API thành công mới ghi tbl_cronjobs.
 * File này đặt dịch vụ, không tự chạy vòng lặp gọi URL mỗi phút và chưa tự phân tích đầy đủ cron expression.
 * Lỗi API đi hoàn ví theo code cũ, không có cùng quy trình reserved/sending/review với VPS.
 */
$url = isset($_POST['url']) ? Anti_xss($_POST['url']) : '';
$cron_expression = isset($_POST['cron_expression']) ? Anti_xss($_POST['cron_expression']) : '';
$method = isset($_POST['method']) ? Anti_xss($_POST['method']) : 'GET';
$headers = isset($_POST['headers']) ? Anti_xss($_POST['headers']) : '';
$body = isset($_POST['body']) ? Anti_xss($_POST['body']) : '';
$server_id = isset($_POST['server_id']) ? (int)$_POST['server_id'] : 0;
$months = isset($_POST['months']) ? (int)$_POST['months'] : 1;

if (!$url || !$cron_expression || !$server_id || $months < 1) {
    die(JsonMsg('error', 'Vui lòng điền đầy đủ các thông tin bắt buộc.'));
}

// VYNX-FEATURE: CRONJOB_ORDER | Hiện kiểm tra URL hợp lệ và trường lịch không rỗng; chưa có parser cron expression tại controller này.
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    die(JsonMsg('error', 'Đường dẫn URL không hợp lệ.'));
}

// VYNX-FEATURE: CRONJOB_ORDER | Lấy danh sách máy chủ từ AgencyAPI và đối chiếu server_id trước khi tính giá.
$agencyApi = new AgencyAPI();
$serversRes = $agencyApi->getCronServers();

$selected_server = null;
if (isset($serversRes['error']) && $serversRes['error'] == 0 && !empty($serversRes['data'])) {
    foreach ($serversRes['data'] as $sv) {
        if ($sv['id'] == $server_id) {
            $selected_server = $sv;
            break;
        }
    }
}

if (!$selected_server) {
    die(JsonMsg('error', 'Máy chủ Cronjob không tồn tại hoặc bảo trì.'));
}

// Kiểm tra bật tắt
if ($db->site('cronjob_status') == '0') {
    die(JsonMsg('error', 'Dịch vụ Cronjob đang tạm bảo trì.'));
}

// Lấy giá gốc từ TDHost
$cost_price = $selected_server['price'];

// 1. Tính giá bán (đã Markup)
// VYNX-FEATURE: CRONJOB_ORDER | Giá bán từ giá server cộng markup; có thể trừ chiết khấu tài khoản nếu cấu hình cho phép.
$markup_percent = (float)($db->site('cronjob_markup_percent') ?? 0);
$sell_price = $cost_price + ($cost_price * $markup_percent / 100);

// 2. Tính chiết khấu cho CTV/Đại lý
$final_price = $sell_price;
if ($db->site('cronjob_discount_status') == '1' && $data_user['chietkhau'] > 0) {
    $final_price = $sell_price - ($sell_price * $data_user['chietkhau'] / 100);
}

// [Tổng tiền thuê] final_price là đơn giá tháng sau markup/chiết khấu; nhân months mới ra tổng phải trả.
// price lưu trong đơn là tổng giao dịch, không dùng làm đơn giá khi gia hạn lần sau.
$total_price = $final_price * $months;

if ($data_user['money'] < $total_price) {
    die(JsonMsg('error', 'Số dư không đủ. Cần ' . format_cash($total_price) . 'đ để thanh toán.'));
}

// VYNX-FEATURE: LEGAL_POLICIES | Lưu chấp thuận service/payment_refund theo user/server đã chọn; lỗi lưu dừng trước RemoveCredits.
if (!legal_record_acceptances(
    $db,
    (int)$data_user['id'],
    ['service', 'payment_refund'],
    'checkout_cronjob',
    'cronjob_server',
    (string)$server_id
)) {
    die(JsonMsg('error', 'Không thể lưu xác nhận chính sách. Giao dịch chưa bị trừ tiền, vui lòng thử lại.'));
}

// Trừ tiền
// VYNX-FEATURE: CRONJOB_ORDER | Luồng legacy trừ ví rồi gọi API; không dùng state machine reserved/sending/review của VPS.
$isMoney = RemoveCredits($data_user['id'], $total_price, "Thanh toán thuê Cronjob ($months tháng) tại máy chủ " . $selected_server['name']);
if ($isMoney) {
    // Gọi API (truyền số tháng và giá gốc cho API mẹ)
    $apiParams = [
        'url' => $url,
        'cron_expression' => $cron_expression,
        'server_id' => $server_id,
        'months' => $months,
        'method' => $method,
        'headers' => $headers,
        'body' => $body
    ];
    $res = $agencyApi->createCronjob($apiParams);

    if (isset($res['error']) && $res['error'] == 0) {
        $trans_id = isset($res['data']['trans_id']) ? $res['data']['trans_id'] : (isset($res['data']['id']) ? $res['data']['id'] : uniqid('CRON_'));
        
        // VYNX-FEATURE: CRONJOB_ORDER | Adapter báo thành công mới lưu Cronjob và hạn dùng gắn với tài khoản mua.
        $cronjobInserted=$db->insert_safe('tbl_cronjobs', [
            'user_id' => $data_user['id'],
            'trans_id' => $trans_id,
            'server_id' => $server_id,
            'url' => $url,
            'cron_expression' => $cron_expression,
            'method' => $method,
            'headers' => $headers,
            'body' => $body,
            'start_date' => time(),
            'end_date' => time() + ($months * 30 * 24 * 3600),
            'price' => $total_price,
            'status' => 'Active',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $mailCronjobId=$cronjobInserted?(int)$db->get_id_insert():0;
        if($mailCronjobId>0)vynx_customer_receipt_enqueue($db,(int)$data_user['id'],'cronjob',$mailCronjobId,(int)$total_price);

        // Tính hoa hồng Affiliate
        // VYNX-FEATURE: AFFILIATE | Hoa hồng dựa trên tổng tiền và ref_id, được ghi vào ví giới thiệu/log_ref, không phải ví mua hàng.
        $affiliate_percent = (float)($db->site('cronjob_affiliate_percent') ?? 0);
        if ($affiliate_percent > 0 && $data_user['ref_id'] > 0) {
            $commission = $total_price * $affiliate_percent / 100;
            if ($commission > 0) {
                $db->cong('users', 'ref_money', $commission, " `id` = '{$data_user['ref_id']}' ");
                $db->cong('users', 'ref_total_money', $commission, " `id` = '{$data_user['ref_id']}' ");
                $db->insert('log_ref', [
                    'user_id' => $data_user['ref_id'],
                    'reason' => 'Hoa hồng thuê Cronjob từ ' . $data_user['username'],
                    'sotien' => $commission,
                    'status' => 1,
                    'time' => time()
                ]);
            }
        }

        die(JsonMsg('success', 'Thuê Cronjob thành công!'));
    } else {
        // Hoàn tiền
        // VYNX-FEATURE: CRONJOB_ORDER | Nhánh API không báo thành công hiện hoàn ví theo legacy; không mặc định có đối soát như VPS.
        PlusCredits($data_user['id'], $total_price, "Hoàn tiền do lỗi tạo Cronjob API");
        $msg = isset($res['message']) ? $res['message'] : 'Lỗi hệ thống mẹ';
        die(JsonMsg('error', 'Lỗi API: ' . $msg));
    }
} else {
    die(JsonMsg('error', 'Giao dịch thất bại, vui lòng liên hệ admin.'));
}
