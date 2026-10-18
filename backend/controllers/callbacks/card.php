<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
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
    if ($callback_sign != md5($db->site("card_partner_key") . $code . $serial)) {
        exit("callback_sign_error");
    }
    if (!($row = $db->get_row(" SELECT * FROM `cards` WHERE `trans_id` = '" . $request_id . "' AND `status` = 'pending' "))) {
        exit("request_id_error");
    }
    if (!($getUser = $db->get_row(" SELECT * FROM `users` WHERE `id` = '" . $row["user_id"] . "' AND `banned` = 0 "))) {
        exit("user không hợp lệ");
    }
    if ($status == 1) {
        $db->update_safe("cards", ["status" => "processing", "update_date" => gettime()], " `id` = ? AND `status` = 'pending' ", [$row["id"]]);
        if ($db->affected_rows() !== 1) {
            exit("payment.already_handled");
        }

        if ($db->site("card_ck") == 0) {
            $price = $amount;
        } else {
            $price = $value - $value * $db->site("card_ck") / 100;
        }
        $isCong = PlusCredits($row["user_id"], $price, "Nạp thẻ cào Seri " . $row["serial"] . " - Pin " . $row["pin"], "TOPUP_CARD_" . $row["pin"]);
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
    $db->update_safe("cards", ["status" => "error", "price" => 0, "update_date" => gettime(), "reason" => "Thẻ cào không hợp lệ hoặc đã được sử dụng"], " `id` = ? AND `status` = 'pending' ", [$row["id"]]);
    exit("payment.error");
}

?>
