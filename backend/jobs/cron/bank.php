<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$db->remove("history_captcha", "".time()." - '3600' > `create_time`");
if (isset($_GET['type']) || !empty($_GET['type'])) {
    $type = Anti_xss($_GET['type']);
    if (!$bank = $db->get_row("SELECT * FROM `bank` WHERE `short_name` = '" . $type . "'")) {
        die(JsonMsg('error', 'Ngân hàng không tồn tại'));
    }
    if (empty($bank['url_api'])) {
        die(JsonMsg('error', 'Vui lòng nhập api ở cấu hình'));
    }
    $url =  $bank['url_api'];
    $MEMO_PREFIX = $db->site('prefix_autobank');

    $result = curl_get("$url");
    $result = json_decode($result, true);
    print_r($result);
    if (!isset($result['transactions'])) {
        die(JsonMsg('error', 'Không thể lấy được dữ liệu'));
    }
    foreach ($result['transactions'] as $data) {
        if ($data['type'] == "OUT") continue;
        $des = $data['description'];
        $amount = $data['amount'];
        $tid = $data['transactionID'];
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
                $operationKey = operation_request_key('bank_topup', (int)$row['id'], $operationPayload, 86400);
                $operationState = operation_begin($db, 'bank_topup', $operationKey, (int)$row['id'], $operationPayload, 86400);
                if ($operationState['state'] !== 'started' && $operationState['state'] !== 'retry') {
                    continue;
                }

                if ($db->num_rows(" SELECT * FROM `invoices` WHERE `trans_id` = '$tid' ") == 0) {
                    $create = $db->insert("invoices", array(
                        'trans_id' => $tid,
                        'payment_method' => $type,
                        'description' => $des,
                        'amount' => checkPromotion($amount),
                        'create_time' => time(),
                        'user_id' => $row['id']
                    ));
                    if ($create) {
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
