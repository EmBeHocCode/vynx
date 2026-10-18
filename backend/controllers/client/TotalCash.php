<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if (isset($_POST['action']) && $_POST['action'] == 'hosting') {
        if (empty($_POST["id"])) {
            die(JsonMsg('error', 'Vui lòng chọn gói hosting'));
        }
        if (empty($_POST["selectedMonths"])) {
            die(JsonMsg('error', 'Vui lòng chọn thời gian đăng ký'));
        }
        if (!($product = $db->get_row("SELECT * FROM `hosting_packages` WHERE `id` = '" . Anti_xss($_POST["id"]) . "' AND `status` = 1 "))) {
            die(JsonMsg('error', 'Gói hosting không tồn tại'));
        }
        $ck = 0;
        if ($user) {
            if ($getUser = $db->get_row("SELECT * FROM `users` WHERE `id` = '" . $data_user['id'] . "' AND `banned` = 0 ")) {
                $ck = $getUser['chietkhau'];
            }
        }
        $month = Anti_xss($_POST["selectedMonths"]);
        $money = $month * $product["price"];

        $money = $money - $money * $ck / 100;
        $total = $money;
        if (isset($_POST['coupon'])) {
            $discount = $user ? checkCoupon(Anti_xss($_POST['coupon']), $data_user['id'], $total) : 0;
        }
        if (isset($discount)) {
            $total = $money - $money * $discount / 100;
        }

        exit(json_encode(["status" => "success", "money" => format_cash($money), "discount" => format_cash($money - $total), "discount_number" => $discount, "pay" => format_cash($total)]));
    }
    if (isset($_POST['action']) && $_POST['action'] == 'cloudvps') {
        if (empty($_POST['vpsid'])) {
            die(json_encode([
                'status' => 'success',
                'type'  => '',
                'total' => format_cash(0),
                'msg'   => ''
            ]));
        } else {
            die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
        }
    }
}
