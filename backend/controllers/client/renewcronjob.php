<?php
/*
 * VYNX-FEATURE: CRONJOB_MANAGEMENT | Quản lý, gia hạn và xem log Cronjob
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Gia hạn cần POST, CSRF và đăng nhập; số tháng nhận dạng số nguyên và phải ít nhất 1.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập để tiếp tục!'));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$months = isset($_POST['months']) ? (int)$_POST['months'] : 1;

if (!$id || $months < 1) {
    die(JsonMsg('error', 'Dữ liệu không hợp lệ.'));
}

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Chỉ gia hạn lịch thuộc tài khoản hiện tại, không nhận trans_id tùy ý từ khách.
$cronjob = $db->get_row("SELECT * FROM `tbl_cronjobs` WHERE `id` = '$id' AND `user_id` = '{$data_user['id']}'");

if (!$cronjob) {
    die(JsonMsg('error', 'Cronjob không tồn tại hoặc bạn không có quyền truy cập.'));
}

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Lấy lại giá theo server_id từ API vì price cũ là tổng giao dịch, không phải đơn giá mỗi tháng.
$agencyApi = new AgencyAPI();
$serversRes = $agencyApi->getCronServers();

$selected_server = null;
if (isset($serversRes['error']) && $serversRes['error'] == 0 && !empty($serversRes['data'])) {
    foreach ($serversRes['data'] as $sv) {
        if ($sv['id'] == $cronjob['server_id']) {
            $selected_server = $sv;
            break;
        }
    }
}

if (!$selected_server) {
    // VYNX-FEATURE: CRONJOB_MANAGEMENT | Không tìm được giá thì dừng, không tự đoán giá từ tổng tiền lịch sử.
    die(JsonMsg('error', 'Không thể lấy thông tin máy chủ để tính giá gia hạn.'));
}

// Kiểm tra bật tắt
if ($db->site('cronjob_status') == '0') {
    die(JsonMsg('error', 'Dịch vụ Cronjob đang tạm bảo trì.'));
}

$cost_price = $selected_server['price'];

// 1. Tính giá bán (đã Markup)
$markup_percent = (float)($db->site('cronjob_markup_percent') ?? 0);
$sell_price = $cost_price + ($cost_price * $markup_percent / 100);

// 2. Tính chiết khấu cho CTV/Đại lý
$final_price = $sell_price;
if ($db->site('cronjob_discount_status') == '1' && $data_user['chietkhau'] > 0) {
    $final_price = $sell_price - ($sell_price * $data_user['chietkhau'] / 100);
}

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Tổng phí lấy giá API cộng markup, trừ chiết khấu nếu bật, nhân số tháng rồi kiểm tra ví.
$total_price = $final_price * $months;

if ($data_user['money'] < $total_price) {
    die(JsonMsg('error', 'Số dư không đủ. Cần ' . format_cash($total_price) . 'đ để gia hạn.'));
}

// Trừ tiền
// VYNX-FEATURE: CRONJOB_MANAGEMENT | Luồng legacy trừ ví rồi gửi renew; không có state machine reserved/sending/review của VPS.
$isMoney = RemoveCredits($data_user['id'], $total_price, "Thanh toán gia hạn Cronjob (#{$cronjob['trans_id']} - $months tháng)");
if ($isMoney) {
    // Gọi API
    $res = $agencyApi->actionCronjob($cronjob['trans_id'], 'renew', ['months' => $months]);

    if (isset($res['error']) && $res['error'] == 0) {
        // VYNX-FEATURE: CRONJOB_MANAGEMENT | API thành công mới cộng hạn từ mốc lớn hơn giữa hiện tại và hạn cũ, đồng thời kích hoạt lịch.
        // [Cộng hạn] Còn hạn thì cộng từ hạn cũ; hết hạn thì cộng từ hiện tại để không mất ngày khách vừa trả tiền.
        // Quy ước ở đây là tháng 30 ngày, không phải cộng tháng theo lịch.
        $new_end_date = max(time(), $cronjob['end_date']) + ($months * 30 * 24 * 3600);
        $db->update('tbl_cronjobs', [
            'end_date' => $new_end_date,
            'status' => 'Active'
        ], " `id` = '$id' ");

        // Tính hoa hồng Affiliate
        // VYNX-FEATURE: AFFILIATE | Hoa hồng gia hạn vào ref_money/ref_total_money của người giới thiệu và có log_ref riêng.
        $affiliate_percent = (float)($db->site('cronjob_affiliate_percent') ?? 0);
        if ($affiliate_percent > 0 && $data_user['ref_id'] > 0) {
            $commission = $total_price * $affiliate_percent / 100;
            if ($commission > 0) {
                $db->cong('users', 'ref_money', $commission, " `id` = '{$data_user['ref_id']}' ");
                $db->cong('users', 'ref_total_money', $commission, " `id` = '{$data_user['ref_id']}' ");
                $db->insert('log_ref', [
                    'user_id' => $data_user['ref_id'],
                    'reason' => 'Hoa hồng gia hạn Cronjob từ ' . $data_user['username'],
                    'sotien' => $commission,
                    'status' => 1,
                    'time' => time()
                ]);
            }
        }

        die(JsonMsg('success', 'Gia hạn thành công!'));
    } else {
        // Hoàn tiền
        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Nhánh API không báo thành công hoàn đúng phí vừa trừ theo legacy, không có bước đối soát riêng.
        // [API gia hạn lỗi] Hoàn đúng total_price vừa trừ, không hoàn tổng price của những lần mua trước.
        // Nhánh cũ chưa phân loại timeout mơ hồ như VPS checkout; chú thích không sửa giới hạn đó.
        PlusCredits($data_user['id'], $total_price, "Hoàn tiền do lỗi gia hạn Cronjob API");
        $msg = isset($res['message']) ? $res['message'] : 'Lỗi hệ thống mẹ';
        die(JsonMsg('error', 'Lỗi API: ' . $msg));
    }
} else {
    die(JsonMsg('error', 'Giao dịch thất bại.'));
}
