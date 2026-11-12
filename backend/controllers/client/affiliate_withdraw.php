<?php
/*
 * VYNX-FEATURE: AFFILIATE | Giới thiệu, hoa hồng và chuyển về ví chính
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

// VYNX-FEATURE: AFFILIATE | Cần POST, CSRF và đăng nhập; đây là chuyển hoa hồng về ví webshop, không rút tiền ra ngân hàng.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

// VYNX-FEATURE: AFFILIATE | Đọc ref_money mới từ DB và từ chối số dư không dương; không nhận số tiền chuyển tùy ý từ khách.
$current_user = $db->get_row("SELECT ref_money FROM users WHERE id = '{$data_user['id']}'");
$ref_money = (int)$current_user['ref_money'];

if ($ref_money <= 0) {
    die(JsonMsg('error', 'Số dư hoa hồng không đủ để thực hiện rút tiền!'));
}

// VYNX-FEATURE: AFFILIATE | Luồng legacy cộng money qua PlusCredits rồi mới trừ ref_money ở dưới.
// File này không bọc toàn bộ chuỗi trong transaction/khóa hàng, không mô tả là chuyển ví nguyên tử đã được bảo đảm.
$isPlus = PlusCredits($data_user['id'], $ref_money, 'Chuyển hoa hồng Affiliate sang số dư chính');

if ($isPlus) {
    // Trừ tiền hoa hồng
    // [Chuyển giữa hai ví nội bộ] money vừa tăng, ref_money giảm cùng khoản; không chuyển khoản ra ngân hàng.
    // Code cũ tách cộng/trừ thành hai lệnh, nên không mô tả như giao dịch nguyên tử đã được bảo đảm.
    $db->tru("users", "ref_money", $ref_money, " `id` = '{$data_user['id']}' ");
    
    // VYNX-FEATURE: AFFILIATE | Ghi riêng lịch sử ví hoa hồng; số thay đổi âm tương ứng khoản chuyển sang ví chính, không phải doanh số bán VPS.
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
    // VYNX-FEATURE: NOTIFICATIONS | Telegram chỉ thông báo sau chuyển; lỗi gửi bị bắt riêng, không dùng làm lý do chuyển thêm tiền.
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
