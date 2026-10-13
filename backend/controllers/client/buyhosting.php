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
    if ($user) {
        vynx_require_complete_profile_for_checkout($data_user);
        try {
            if ((string)($_POST['accept_policies'] ?? '') !== '1') {
                die(JsonMsg('error', 'Vui lòng đồng ý Chính sách dịch vụ và Chính sách thanh toán trước khi đặt hàng.'));
            }
            
           
          
            if (empty($_POST["id"])) {
                die(JsonMsg('error', 'Vui lòng chọn gói hosting'));
            }
            if (empty($_POST["domain"])) {
                die(JsonMsg('error', 'Vui lòng nhập tên miền'));
            }
            if (empty($_POST["selectedMonths"])) {
                die(JsonMsg('error', 'Vui lòng chọn thời gian đăng ký'));
            }
            if (!($product = $db->get_row_safe("SELECT * FROM `hosting_packages` WHERE `id` = ? AND `status` = 1", [Anti_xss($_POST["id"])]))) {
                die(JsonMsg('error', 'Gói hosting không tồn tại'));
            }
            if (!$whm = $db->get_row_safe("SELECT * FROM `whm_info` WHERE `id`=? AND `status`=1", [$product['whm_id']])) {
                die(JsonMsg('error', 'Máy chủ đang bảo trì, vui lòng quay lại sau'));
            }

            $ck = 0;
            if ($user) {
                if ($getUser = $db->get_row_safe("SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0", [$data_user['id']])) {
                    $ck = $getUser['chietkhau'];
                }
            }
            $month = Anti_xss($_POST["selectedMonths"]);
            $domain = Anti_xss($_POST["domain"]);
            $data = checkDomainHostingPackageViaAPI($whm['ip'], $whm['username'], $whm['password']);
            if (!is_array($data)) {
                die(JsonMsg('error', 'Không thể kết nối máy chủ WHM/cPanel, vui lòng kiểm tra cấu hình máy chủ'));
            }

            $domains = $data['data']['domains'] ?? [];
            if (!is_array($domains)) {
                $reason = $data['metadata']['reason'] ?? $data['cpanelresult']['error'] ?? 'Không lấy được danh sách domain từ WHM/cPanel';
                die(JsonMsg('error', $reason));
            }

            foreach ($domains as $demo) {
                if (isset($demo['domain']) && strtolower($demo['domain']) == strtolower($domain)) {
                    $checkdo = true;
                    break;
                }
            }
            if (isset($checkdo)) {
                die(JsonMsg('error', 'Tên miền này đã tồn tại trong hệ thống'));
            }
            $trans_id = random("QWERTYUOPASDFGHJKZXCVBNM123456789", 3) . uniqid();

            $money = $month * $product["price"];
            $money = $money - $money * $ck / 100;
            $total = $money;
            if (isset($_POST['coupon'])) {
                $discount = checkCoupon(Anti_xss($_POST['coupon']), $data_user['id'], $total);
            }
            if (isset($discount)) {
                $total = $total - $total * $discount / 100;
            }

            if ($total < 0) {
                die(JsonMsg('error', 'Dữ liệu không hợp lệ'));
            }
            if ($total > $data_user['money']) {
                die(JsonMsg('error', 'Số dư của bạn không đủ ' . format_cash($total) . ', vui lòng nạp thêm để thực hiện'));
            }


            if (!legal_record_acceptances(
                $db,
                (int)$data_user['id'],
                ['service', 'payment_refund'],
                'checkout_hosting',
                'hosting_package',
                (string)$product['id']
            )) {
                die(JsonMsg('error', 'Không thể lưu xác nhận chính sách. Giao dịch chưa bị trừ tiền, vui lòng thử lại.'));
            }

            $operationPayload = [
                'package_id' => (int)$product['id'],
                'domain' => strtolower($domain),
                'months' => (int)$month,
                'coupon' => trim((string)($_POST['coupon'] ?? '')),
                'total' => (string)$total
            ];
            $operationKey = operation_request_key('buy_hosting', (int)$data_user['id'], $operationPayload, 900);
            $operationState = operation_begin($db, 'buy_hosting', $operationKey, (int)$data_user['id'], $operationPayload, 900);
            operation_replay_or_wait($operationState);

            $isMoney = RemoveCredits($data_user['id'], $total, "Thanh toán đơn hàng mua hosting" . " <b>" . $product["name"] . "</b> - #" . $trans_id, "ORDER_" . $trans_id);
            if ($isMoney) {
               $username = substr(str_replace('-','',strtolower(extractDomain($domain))), 0, 12);
                $password = random('0123456789QWERTYUIOPASDGHJKLZXCVBNM@#%mnbvcxzlkjhgfdsapoiuytrewq', rand(15, 16));
                 if ($whm['username'] == 'root') {
                    $package = $product['package_name'];
                } else {
                    $package = $whm['username'] . '_' . $product['package_name'];
                }
                $result = createHostingViaAPI($whm['ip'], $whm['username'], $whm['password'], $username, $domain, $getUser['email'], $package, $password);
                if (!is_array($result)) {
                    PlusCredits($data_user['id'],$total,"Hoàn tiền khi đăng ký lỗi hosting ".$product["name"]);
                    $response = ['status' => 'error', 'msg' => 'Không thể kết nối máy chủ WHM/cPanel để tạo hosting'];
                    operation_finish($db, $operationKey, 'failed', $response);
                    exit(json_encode($response, JSON_UNESCAPED_UNICODE));
                }

                if (isset($result['metadata']['result'])) {
                    if ($result['metadata']['result'] == 1) {
                        $info_whm = array();
                        $info_whm['ip'] = $whm['ip'];
                        $info_whm['username'] = $whm['username'];
                        $db->insert_safe("purchased_hosting", array(
                            'user_id' => $data_user['id'],
                            'package_id' => $product['id'],
                            'ip' => $result['data']['ip'],
                            'start_date' => time(),
                            'end_date' => time() + (2592000 * $month),
                            'username' => $username,
                            'password' => $password,
                            'month' => $month,
                            'email' => $data_user['email'],
                            'domain_name' => $domain,
                            'server_whm' => json_encode($info_whm),
                            'info_package' => json_encode($product),
                            'price' => $money,
                            'total' => $money,
                            'status' => 'active',
                            'created_at' => gettime(),
                        ));
                        if ($db->site("noti_action") != "") {
                            $my_text = $db->site("noti_action");
                            $replacements = [
                                '{domain}' => $domain,
                                '{username}' => $data_user["username"],
                                '{action}' => "Thanh toán đơn hàng mua hosting gói : ". $product["name"],
                                '{ip}' => myip(),
                                '{time}' => gettime()
                            ];
                            $my_text = str_replace(array_keys($replacements), array_values($replacements), $my_text);
                            sendMessAdmin($my_text);
                        }
                        $response = ['status' => 'success', 'msg' => 'Đã tạo hosting thành công, cảm ơn bạn đã sử dụng dịch vụ'];
                        operation_finish($db, $operationKey, 'success', $response);
                        die(json_encode($response, JSON_UNESCAPED_UNICODE));
                    } else {
                        PlusCredits($data_user['id'],$total,"Hoàn tiền khi đăng ký lỗi hosting ".$product["name"]);
                        $reason = $result['metadata']['reason'] ?? 'WHM/cPanel từ chối tạo hosting';
                        $response = ['status' => 'error', 'msg' => $reason];
                        operation_finish($db, $operationKey, 'failed', $response);
                        exit(json_encode($response, JSON_UNESCAPED_UNICODE));
                    }
                } else {
                    PlusCredits($data_user['id'],$total,"Hoàn tiền khi đăng ký lỗi hosting ".$product["name"]);
                    $reason = $result['metadata']['reason'] ?? $result['cpanelresult']['error'] ?? $result['error'] ?? 'WHM/cPanel trả về dữ liệu không hợp lệ khi tạo hosting';
                    $response = ['status' => 'error', 'msg' => $reason];
                    operation_finish($db, $operationKey, 'failed', $response);
                    exit(json_encode($response, JSON_UNESCAPED_UNICODE));
                }
            } else {
                $response = ['status' => 'error', 'msg' => 'Đã xảy ra lỗi, vui lòng liên hệ admin'];
                operation_finish($db, $operationKey, 'failed', $response);
                die(json_encode($response, JSON_UNESCAPED_UNICODE));
            }
        } catch (Exception $e) {

            die(JsonMsg('error', 'Đã xảy ra lỗi ngoại lệ'));
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
