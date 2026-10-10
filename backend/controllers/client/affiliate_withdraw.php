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

// Lấy dữ liệu user mới nhất từ DB
$current_user = $db->get_row("SELECT ref_money FROM users WHERE id = '{$data_user['id']}'");
$ref_money = (int)$current_user['ref_money'];

if ($ref_money <= 0) {
    die(JsonMsg('error', 'Số dư hoa hồng không đủ để thực hiện rút tiền!'));
}

// Chuyển tiền từ ref_money sang money thông qua hàm PlusCredits
$isPlus = PlusCredits($data_user['id'], $ref_money, 'Chuyển hoa hồng Affiliate sang số dư chính');

if ($isPlus) {
    // Trừ tiền hoa hồng
    $db->tru("users", "ref_money", $ref_money, " `id` = '{$data_user['id']}' ");
    
    // Lưu vào log_ref
    $db->insert('log_ref', [
        'user_id'       => $data_user['id'],
        'reason'        => 'Rút tiền hoa hồng về ví chính',
        'sotientruoc'   => $ref_money,
        'sotienthaydoi' => -$ref_money,
        'sotienhientai' => 0,
        'created_at'    => gettime()
    ]);
    
    // Ghi log người dùng
    insert_log($data_user['id'], "Rút " . format_cash($ref_money) . "đ hoa hồng về ví chính");
    try {
        sendMessAdmin(vynx_telegram_template($db, 'noti_affiliate_withdraw', [
            'domain' => DOMAIN,
            'username' => $data_user['username'],
            'action' => 'Chuyển hoa hồng về ví chính',
            'amount' => format_cash($ref_money),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'time' => gettime(),
        ]));
    } catch (Throwable $error) {
        error_log('Affiliate notification failed: ' . get_class($error));
    }
    
    die(JsonMsg('success', 'Bạn đã rút thành công ' . format_cash($ref_money) . 'đ hoa hồng vào Số dư chính!'));
} else {
    die(JsonMsg('error', 'Có lỗi hệ thống xảy ra trong quá trình giao dịch, vui lòng thử lại!'));
}
