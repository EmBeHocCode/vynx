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
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Chốt chặn đang false trong source: trả 503 trước mọi gửi thẻ/provider; phần dưới chỉ chạy nếu bật lại.
    if (!VYNX_CARD_TOPUP_ENABLED) {
        http_response_code(503);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        exit(json_encode([
            'status' => 'error',
            'code' => 'card_topup_paused',
            'msg' => VYNX_CARD_TOPUP_PAUSED_MESSAGE,
        ], JSON_UNESCAPED_UNICODE));
    }
    if (!$user) {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }

    if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Nếu mở lại, luồng vẫn cần đăng nhập/CSRF rồi kiểm tra nhà mạng, mệnh giá, serial và PIN.
    if (empty($_POST["telco"])) {
        die(JsonMsg('error', 'Vui lòng chọn nhà mạng'));
    }
    if (empty($_POST["amount"])) {
        die(JsonMsg('error', 'Vui lòng chọn mệnh giá cần nạp'));
    }
    if ($_POST["amount"] < 0) {
        die(JsonMsg('error', 'Vui lòng chọn mệnh giá cần nạ'));
    }
    if (empty($_POST["serial"])) {
        die(JsonMsg('error', 'Vui lòng nhập serial thẻ'));
    }
    if (empty($_POST["pin"])) {
        die(JsonMsg('error', 'Vui lòng nhập mã thẻ'));
    }
    $telco = Anti_xss($_POST["telco"]);
    $amount = Anti_xss($_POST["amount"]);
    $serial = Anti_xss($_POST["serial"]);
    $pin = Anti_xss($_POST["pin"]);
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Xác minh định dạng theo nhà mạng, chặn thẻ pending/completed cùng user và áp hạn chế spam legacy.
    if (!checkFormatCard($telco, $serial, $pin)["status"]) {
        die(JsonMsg('error', checkFormatCard($telco, $serial, $pin)["msg"]));
    }
    if ($db->get_row_safe("SELECT `id`, `status` FROM `cards` WHERE `user_id` = ? AND `serial` = ? AND `pin` = ? AND `status` IN ('pending', 'completed') LIMIT 1", [$data_user["id"], $serial, $pin])) {
        die(JsonMsg('error', 'Thẻ này đang được xử lý hoặc đã được nạp trước đó.'));
    }
    if (5 < $db->num_rows_safe(" SELECT * FROM `cards` WHERE `user_id` = ? AND `status` = 'pending'  ", [$data_user["id"]])) {
        die(JsonMsg('error', 'Vui lòng không spam!'));
    }
    if (5 < $db->num_rows_safe("SELECT * FROM `cards` WHERE `status` = 'error' AND `user_id` = ? AND `create_date` >= DATE(NOW()) AND `create_date` < DATE(NOW()) + INTERVAL 1 DAY  ", [$data_user["id"]]) - $db->num_rows_safe("SELECT * FROM `cards` WHERE `status` = 'complted' AND `user_id` = ? AND `create_date` >= DATE(NOW()) AND `create_date` < DATE(NOW()) + INTERVAL 1 DAY  ", [$data_user["id"]])) {
        die(JsonMsg('error', 'Bạn đã bị chặn sử dụng chức năng nạp thẻ trong 1 ngày'));
    }
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Hash payload thẻ gắn user để chống gửi lặp; serial/PIN là dữ liệu nhạy cảm, không đưa vào log chẩn đoán mới.
    $operationPayload = [
        'telco' => $telco,
        'amount' => (int)$amount,
        'serial' => $serial,
        'pin' => $pin
    ];
    $operationKey = operation_request_key('topup_card', (int)$data_user['id'], $operationPayload, 900);
    $operationState = operation_begin($db, 'topup_card', $operationKey, (int)$data_user['id'], $operationPayload, 900);
    operation_replay_or_wait($operationState);

    $trans_id = random("QWERTYUIOPASDFGHJKLZXCVBNM", 6) . time();
    $data = napthe($telco, $amount, $serial, $pin, $trans_id);
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Status 99 chỉ là provider nhận xử lý: lưu cards.pending, chưa phải đã cộng tiền thành công.
    // [Đã gửi thẻ, chưa cộng ví] 99 là nhà cung cấp nhận xử lý; tạo pending để callback tìm đúng thẻ về sau.
    // Chữ success của JSON ở đây không được dùng trình bày là số dư đã tăng; chức năng đang bị chặn trước nhánh này.
    if ($data["status"] == 99) {
        $isInsert = $db->insert_safe("cards", ["trans_id" => $trans_id, "telco" => $telco, "amount" => $amount, "serial" => $serial, "pin" => $pin, "price" => 0, "user_id" => $data_user["id"], "status" => "pending", "reason" => "", "create_date" => gettime(), "update_date" => gettime()]);
        if ($isInsert) {
            $db->update_safe("users", ["time_request" => time()], " `id` = ? ", [$data_user["id"]]);
            insert_log($data_user['id'], "Thực hiện nạp thẻ Serial: " . $serial . " - Pin: " . $pin);
            // VYNX-FEATURE: CARD_TOPUP_PAUSED | Câu success legacy ở đây là đã gửi thẻ; ví thực tế chỉ được cộng tại callback khi provider xác nhận.
            $response = ['status' => 'success', 'msg' => 'Nạp thẻ thành công'];
            operation_finish($db, $operationKey, 'success', $response);
            die(json_encode($response, JSON_UNESCAPED_UNICODE));
        }
        $response = ['status' => 'error', 'msg' => 'Nạp thẻ thất bại, vui lòng liên hệ Admin'];
        operation_finish($db, $operationKey, 'failed', $response);
        die(json_encode($response, JSON_UNESCAPED_UNICODE));
    }
    $response = ['status' => 'error', 'msg' => $data["message"]];
    operation_finish($db, $operationKey, 'failed', $response);
    die(json_encode($response, JSON_UNESCAPED_UNICODE));

}
