<?php
/*
 * VYNX-FEATURE: CARD_TOPUP_PAUSED | Nạp thẻ cào đang tạm đóng trong source
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: CARD_TOPUP_PAUSED | Callback dùng card_status hệ thống, không dùng cờ chặn nhận thẻ mới VYNX_CARD_TOPUP_ENABLED.
// Khi card_status tắt thì callback cũng dừng; không mặc định mọi thẻ tồn đọng luôn được xử lý bất kể cấu hình.
if ($db->site("card_status") != 1) {
    exit("status_card_off");
}
if (isset($_GET["request_id"]) && isset($_GET["callback_sign"])) {
    $status = Anti_xss($_GET["status"]);
    $message = Anti_xss($_GET["message"]);
    $request_id = Anti_xss($_GET["request_id"]);
    $declared_value = Anti_xss($_GET["declared_value"]);
    $value = Anti_xss($_GET["value"]);
    $amount = Anti_xss($_GET["amount"]);
    $code = Anti_xss($_GET["code"]);
    $serial = Anti_xss($_GET["serial"]);
    $telco = Anti_xss($_GET["telco"]);
    $trans_id = Anti_xss($_GET["trans_id"]);
    $callback_sign = Anti_xss($_GET["callback_sign"]);
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Chữ ký legacy MD5 theo partner key/code/serial phải khớp trước tra thẻ pending.
    // Đây không phải cơ chế HMAC+timestamp của webhook SePay, không suy có cùng bảo đảm chống phát lại.
    if ($callback_sign != md5($db->site("card_partner_key") . $code . $serial)) {
        exit("callback_sign_error");
    }
    if (!($row = $db->get_row(" SELECT * FROM `cards` WHERE `trans_id` = '" . $request_id . "' AND `status` = 'pending' "))) {
        exit("request_id_error");
    }
    if (!($getUser = $db->get_row(" SELECT * FROM `users` WHERE `id` = '" . $row["user_id"] . "' AND `banned` = 0 "))) {
        exit("user không hợp lệ");
    }
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Chỉ status=1 đi nhánh cộng ví; request_id phải ứng với thẻ pending và user không bị khóa.
    if ($status == 1) {
        $db->update_safe("cards", ["status" => "processing", "update_date" => gettime()], " `id` = ? AND `status` = 'pending' ", [$row["id"]]);
        // VYNX-FEATURE: CARD_TOPUP_PAUSED | Claim pending→processing có điều kiện, chỉ request đổi được một hàng mới tiếp tục cộng tiền.
        // [Chỉ một callback nhận thẻ] Hai lượt có thể cùng đọc pending; chỉ lượt UPDATE đổi được đúng một hàng mới cộng tiền.
        // Lượt còn lại dừng để callback gửi lại không làm ví tăng lần hai; đây chưa phải transaction bao cả xử lý thẻ.
        if ($db->affected_rows() !== 1) {
            exit("payment.already_handled");
        }

        // VYNX-FEATURE: WALLET_TOPUP | Số nhận theo amount provider hoặc value trừ chiết khấu card_ck; không cộng mệnh giá khách khai mặc định.
        if ($db->site("card_ck") == 0) {
            $price = $amount;
        } else {
            $price = $value - $value * $db->site("card_ck") / 100;
        }
        // [Số thực nhận] price đã qua quy tắc amount/chiết khấu, khác mệnh giá declared_value khách tự chọn.
        // Dữ liệu thẻ là nhạy cảm; không sao chép chuỗi legacy này sang log chẩn đoán hoặc slide minh họa thật.
        $isCong = PlusCredits($row["user_id"], $price, "Nạp thẻ cào Seri " . $row["serial"] . " - Pin " . $row["pin"], "TOPUP_CARD_" . $row["pin"]);
        // VYNX-FEATURE: CARD_TOPUP_PAUSED | PlusCredits thành công mới ghi completed/price rồi tính hoa hồng và thông báo.
        // Claim/cộng ví/cập nhật thẻ chưa được bọc thành một transaction chung trong file legacy này.
        if ($isCong) {
            $db->update("cards", ["status" => "completed", "price" => $price, "update_date" => gettime()], " `id` = '" . $row["id"] . "' ");
            if ($db->site("status_ref") == 1 && $getUser["ref_id"] != 0) {
                addRef($getUser['id'], $price, 'Hoa hồng thành viên');
            }
            $my_text = $db->site("noti_recharge");
            $my_text = str_replace("{domain}", $_SERVER["SERVER_NAME"], $my_text);
            $my_text = str_replace("{username}", $getUser["username"], $my_text);
            $my_text = str_replace("{method}", $telco, $my_text);
            $my_text = str_replace("{amount}", format_cash($amount), $my_text);
            $my_text = str_replace("{price}", format_cash($price), $my_text);
            $my_text = str_replace("{time}", gettime(), $my_text);
            sendMessAdmin($my_text);
            exit("payment.success");
        }
        $db->update("cards", ["status" => "error", "price" => 0, "update_date" => gettime(), "reason" => "Không thể cộng tiền, vui lòng liên hệ quản trị viên"], " `id` = '" . $row["id"] . "' ");
        exit("thẻ này đã được cộng tiền rồi");
    }
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Status khác 1 hiện ghi error nếu vẫn pending; callback đến muộn không ghi đè completed qua câu UPDATE này.
    $db->update_safe("cards", ["status" => "error", "price" => 0, "update_date" => gettime(), "reason" => "Thẻ cào không hợp lệ hoặc đã được sử dụng"], " `id` = ? AND `status` = 'pending' ", [$row["id"]]);
    exit("payment.error");
}

?>
