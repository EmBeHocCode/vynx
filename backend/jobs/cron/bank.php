<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: PAYMENT_SETTLEMENT | Job ngân hàng legacy có bước dọn captcha cũ trước xử lý type; chỉ đọc source, không chạy job để kiểm tra comment.
$db->remove("history_captcha", "".time()." - '3600' > `create_time`");
// VYNX-FEATURE: PAYMENT_SETTLEMENT | Chọn ngân hàng theo tham số GET type, đọc URL API cấu hình; file không có cổng CLI riêng như worker VPS.
if (isset($_GET['type']) || !empty($_GET['type'])) {
    $type = Anti_xss($_GET['type']);
    if (!$bank = $db->get_row("SELECT * FROM `bank` WHERE `short_name` = '" . $type . "'")) {
        die(JsonMsg('error', 'Ngân hàng không tồn tại'));
    }
    require_once $__vynxRoot.'/backend/services/commerce_payment.php';
    $bankLock='commerce-bank:'.substr(hash('sha256',trim((string)$bank['accountNumber'])),0,40);
    if((int)$db->get_row_safe('SELECT GET_LOCK(?,5) acquired',[$bankLock])['acquired']!==1)die(JsonMsg('error','Đang chốt nguồn ghi sổ ngân hàng.'));
    // Kết nối MySQL không persistent: shutdown nhả khóa cả khi nhánh legacy dùng die/exit.
    register_shutdown_function(static function()use($db,$bankLock){try{$db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$bankLock]);}catch(Throwable $ignored){}});
    if(vynx_payment_cron_blocked($db,$bank))die(JsonMsg('error','Tài khoản này do inbox SePay ghi sổ. Không chạy bank cron song song.'));
    if (empty($bank['url_api'])) {
        die(JsonMsg('error', 'Vui lòng nhập api ở cấu hình'));
    }
    $url =  $bank['url_api'];
    $MEMO_PREFIX = $db->site('prefix_autobank');

    $result = curl_get("$url");
    $result = json_decode($result, true);
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Có xuất payload API trực tiếp theo legacy; không dùng output này làm log/an toàn chia sẻ dữ liệu ngân hàng.
    print_r($result);
    if (!isset($result['transactions'])) {
        die(JsonMsg('error', 'Không thể lấy được dữ liệu'));
    }
    foreach ($result['transactions'] as $data) {
        if(vynx_payment_cron_blocked($db,$bank))break;
        if ($data['type'] == "OUT") continue;
        $des = $data['description'];
        if(vynx_payment_order_memo(['content'=>$des],$MEMO_PREFIX))continue;
        $amount = $data['amount'];
        $tid = $data['transactionID'];
        // VYNX-FEATURE: WALLET_TOPUP | Bỏ giao dịch OUT, tách user ID từ nội dung/prefix; không đoán người nhận chỉ theo số tiền.
        // [Tìm người nhận ví] Mã nội dung chuyển khoản chứa prefix + ID người dùng, không suy theo tên/số tiền trùng nhau.
        // Đây là job kéo lịch sử ngân hàng cũ, khác webhook SePay có chữ ký và transaction riêng.
        $id = parse_order_id($des, $MEMO_PREFIX);
        if ($id) {
            $row = $db->get_row(" SELECT * FROM `users` WHERE `id` = '$id' ");
            if ($row) {
                $operationPayload = [
                    'bank' => $type,
                    'transaction_id' => (string)$tid,
                    'amount' => (string)$amount,
                    'user_id' => (int)$row['id']
                ];
                // VYNX-FEATURE: PAYMENT_SETTLEMENT | Cache chống lặp và kiểm tra trans_id hóa đơn ở dưới; không dùng khóa/transaction của sepay_apply_payment.
                $operationKey = operation_request_key('bank_topup', (int)$row['id'], $operationPayload, 86400);
                $operationState = operation_begin($db, 'bank_topup', $operationKey, (int)$row['id'], $operationPayload, 86400);
                if ($operationState['state'] !== 'started' && $operationState['state'] !== 'retry') {
                    continue;
                }

                // [Không ghi lại mã đã thấy] Tra trans_id trước khi tạo invoices, tránh xử lý lại cùng lịch sử nạp.
                // Kiểm tra này ở luồng legacy không tự có toàn bộ khóa/hoàn tác như sepay_apply_payment.
                if ($db->num_rows(" SELECT * FROM `invoices` WHERE `trans_id` = '$tid' ") == 0) {
                    // VYNX-FEATURE: WALLET_TOPUP | Ghi hóa đơn nạp trước thao tác ví; luồng legacy chưa commit hóa đơn/ví/sổ tiền trong transaction chung.
                    $create = $db->insert("invoices", array(
                        'trans_id' => $tid,
                        'payment_method' => $type,
                        'description' => $des,
                        'amount' => checkPromotion($amount),
                        'create_time' => time(),
                        'user_id' => $row['id']
                    ));
                    if ($create) {
                        // VYNX-FEATURE: WALLET_TOPUP | Có ghi nợ wallet thì tính phần còn lại mới cộng money; các nhánh cấn nợ ở đây khác service SePay mới.
                        if ($row['wallet'] > 0) {
                            $real_amount = $amount - $row['wallet'];
                            if ($real_amount > 0) {
                                $received = checkPromotion($real_amount);
                                $isCheckMoney = PlusCredits($row['id'], $received, 'Nạp tiền tự động ngân hàng (' . $type . ' | ' . $tid . ') và trừ tiền ghi nợ trước đó');
                                if ($isCheckMoney) {
                                    $db->tru("users", "wallet", $amount, " `id` = '" . $row['id'] . "' ");
                                    $db->cong("users", "total_money", checkPromotion($amount), " `id` = '" . $row['id'] . "' ");
                                    operation_finish($db, $operationKey, 'success', ['status' => 'success', 'msg' => 'Đã xử lý giao dịch ngân hàng']);
                                    echo '[<b style="color:green">-</b>] Xử lý thành công 1 hoá đơn.' . PHP_EOL;
                                } else {
                                    operation_finish($db, $operationKey, 'failed', ['status' => 'error', 'msg' => 'Không cộng được tiền ngân hàng']);
                                    echo '[<b style="color:red">!</b>] Xử lý không thành công 1 hoá đơn do lỗi nạp tiền.' . PHP_EOL;
                                }
                            } else {
                                $db->tru("users", "wallet", $amount, " `id` = '" . $row['id'] . "' ");
                                operation_finish($db, $operationKey, 'success', ['status' => 'success', 'msg' => 'Đã trừ ghi nợ bằng giao dịch ngân hàng']);
                            }
                        } else {
                            // VYNX-FEATURE: WALLET_TOPUP | Không có nợ: áp khuyến mại, cộng ví, tăng total_money rồi phát thông báo/hoa hồng theo legacy.
                            $received = checkPromotion($amount);
                            $isCheckMoney = PlusCredits($row['id'], $received, 'Nạp tiền tự động ngân hàng (' . $type . ' | ' . $tid . ')');
                            if ($isCheckMoney) {
                                $db->cong("users", "total_money", $received, " `id` = '" . $row['id'] . "' ");
                                $arr_res = array(
                                    'status' => '200',
                                    'msg' => "Tài khoản của bạn đã được cộng ".format_cash($received)." thành công!"
                                );
                                pusher($row['username'],$arr_res);
                                addRef($row['id'],$amount,'Hoa hồng khách nạp tiền');
                                $my_text = $db->site("noti_recharge");
                                $replacements = [
                                    '{domain}' => $_SERVER["SERVER_NAME"],
                                    '{username}' => $row["username"],
                                    '{method}' => $type,
                                    '{amount}' => format_cash($amount),
                                    '{price}' => format_cash($received),
                                    '{time}' => gettime()
                                ];
                                $my_text = str_replace(array_keys($replacements), array_values($replacements), $my_text);
                                sendMessAdmin($my_text);
                                operation_finish($db, $operationKey, 'success', ['status' => 'success', 'msg' => 'Đã xử lý giao dịch ngân hàng']);
                                echo '[<b style="color:green">-</b>] Xử lý thành công 1 hoá đơn.' . PHP_EOL;
                            } else {
                                operation_finish($db, $operationKey, 'failed', ['status' => 'error', 'msg' => 'Không cộng được tiền ngân hàng']);
                            }
                        }
                    } else {
                        operation_finish($db, $operationKey, 'failed', ['status' => 'error', 'msg' => 'Không tạo được hóa đơn ngân hàng']);
                    }
                } else {
                    operation_finish($db, $operationKey, 'success', ['status' => 'success', 'msg' => 'Giao dịch ngân hàng đã được xử lý trước đó']);
                }
            }
        }
    }
}
