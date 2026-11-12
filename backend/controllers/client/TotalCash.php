<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: HOSTING_ORDER | Endpoint báo giá legacy kiểm tra POST/CSRF; chỉ tính số tiền hiển thị, không tạo Hosting hoặc trừ ví.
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
        // VYNX-FEATURE: HOSTING_ORDER | Giá gói lấy từ DB, số tháng từ form; chiết khấu tài khoản chỉ áp nếu user đang hoạt động.
        $ck = 0;
        if ($user) {
            if ($getUser = $db->get_row("SELECT * FROM `users` WHERE `id` = '" . $data_user['id'] . "' AND `banned` = 0 ")) {
                $ck = $getUser['chietkhau'];
            }
        }
        $month = Anti_xss($_POST["selectedMonths"]);
        $money = $month * $product["price"];

        // [Báo giá Hosting] Giảm theo chiết khấu tài khoản trước, rồi nếu có coupon thì tính tiếp ở nhánh sau.
        // Giá hiển thị phải được kiểm lại lúc mua; hàm này không giữ coupon, không trừ money của users.
        $money = $money - $money * $ck / 100;
        $total = $money;
        // VYNX-FEATURE: COUPONS | Coupon ở báo giá dùng checkCoupon khi đăng nhập; checkout vẫn phải kiểm tra giá và điều kiện lại.
        if (isset($_POST['coupon'])) {
            $discount = $user ? checkCoupon(Anti_xss($_POST['coupon']), $data_user['id'], $total) : 0;
        }
        if (isset($discount)) {
            $total = $money - $money * $discount / 100;
        }

        // VYNX-FEATURE: HOSTING_ORDER | Trả giá trước/sau giảm đã định dạng; biến discount_number hiện phụ thuộc nhánh coupon legacy, không phải biên nhận thanh toán.
        exit(json_encode(["status" => "success", "money" => format_cash($money), "discount" => format_cash($money - $total), "discount_number" => $discount, "pay" => format_cash($total)]));
    }
    // VYNX-FEATURE: VPS_CATALOG | Nhánh cloudvps legacy chỉ trả 0 khi thiếu vpsid, chưa có thuật toán báo giá VPS đầy đủ tại đây.
    // Luồng VPS hiện phải đối chiếu buyvps.php và catalog adapter, không dùng nhánh này làm nguồn giá đã xác minh.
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
