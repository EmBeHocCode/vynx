<?php
/*
 * VYNX-FEATURE: HOSTING_ORDER | Mua Hosting thật
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/hosting_management.php';
require_once $__vynxRoot . '/backend/services/commerce_stock.php';
/* VYNX-FEATURE: HOSTING_DEMO
 * CHỨC NĂNG: MUA HOSTING - BƯỚC 1: CHỌN LUỒNG MÔ PHỎNG HAY THẬT
 * vynx_hosting_demo_enabled đọc chế độ ở server. Bật demo thì kiểm POST, đăng nhập và CSRF,
 * rồi chuyển cả yêu cầu cho vynx_hosting_demo_buy trong services/hosting_demo.php xử lý bằng ví demo riêng.
 * vynx_management_reply trả JSON và dừng request; vì vậy không rơi tiếp xuống các lệnh WHM phía dưới.
 * Tắt demo mới đi tiếp luồng live. Đây là hai cách xử lý khác nhau, không phải chỉ đổi chữ trên giao diện.
 */
if (vynx_hosting_demo_enabled($db)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$user || !vynx_management_csrf($_POST, $_SESSION)) {
        vynx_management_reply(['status'=>'error','terminal'=>false,'msg'=>'Vui lòng đăng nhập và tải lại trang để xác thực thao tác.']);
    }
    // VYNX-FEATURE: HOSTING_DEMO | Nhánh trả ngay từ service demo nên không đi xuống kiểm tra WHM/RemoveCredits của luồng live.
    vynx_management_reply(vynx_hosting_demo_buy($db, $data_user, $_POST));
}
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
            if(vynx_catalog_stock_get($db,'hosting',(int)$product['id'])['stock_status']!=='available')die(JsonMsg('error','Gói Hosting đang hết hàng hoặc tạm ngừng. Chưa trừ số dư.'));
            // Gói trưng bày không được đi tới WHM hay thu ví thật, kể cả khi khách tự POST.
            if(vynx_hosting_package_is_showcase($product))die(JsonMsg('error','Gói Hosting này chỉ dùng trưng bày mô phỏng, không cấp dịch vụ thật.'));
            // VYNX-FEATURE: HOSTING_ORDER | Gói lấy từ hosting_packages, còn whm_id trong gói chỉ tới máy chủ cấp Hosting.
            // Phải tìm thấy máy chủ đó trong whm_info và status=1 mới tiếp tục. Có gói trên web nhưng server
            // bị tắt/thiếu cấu hình vẫn chưa đủ để mua Hosting thật; nhánh mô phỏng đã kết thúc ở trên.
            if (!$whm = $db->get_row_safe("SELECT * FROM `whm_info` WHERE `id`=? AND `status`=1", [$product['whm_id']])) {
                die(JsonMsg('error', 'Máy chủ đang bảo trì, vui lòng quay lại sau'));
            }

            // $ck là % chiết khấu riêng của tài khoản, không phải số tiền giảm cố định.
            // Đọc lại users còn hoạt động để lấy tỷ lệ; không nhận phần trăm giảm do khách tự điền vào form.
            $ck = 0;
            if ($user) {
                if ($getUser = $db->get_row_safe("SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0", [$data_user['id']])) {
                    $ck = $getUser['chietkhau'];
                }
            }
            $month = Anti_xss($_POST["selectedMonths"]);
            $domain = Anti_xss($_POST["domain"]);
            // VYNX-FEATURE: HOSTING_ORDER | Hỏi WHM danh sách domain đã tồn tại trước khi thu tiền.
            // Không nhận được mảng phản hồi thì dừng với lỗi kết nối. Có danh sách thì so domain không phân biệt
            // chữ hoa/thường; tìm thấy domain trùng sẽ báo đã tồn tại, chưa chạy tới RemoveCredits.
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

            // VYNX-FEATURE: HOSTING_ORDER | Tính giá theo thứ tự: số tháng × giá tháng trong DB -> trừ % chiết khấu -> trừ % coupon.
            // Ví dụ giả định 100.000đ/tháng, mua 2 tháng, chiết khấu 10%, coupon 5%: 200.000 -> 180.000 -> 171.000đ.
            // Hai phần trăm áp lần lượt, không cộng thành 15% trên giá ban đầu. $money giữ mức sau chiết khấu,
            // còn $total giữ mức sau coupon để kiểm tiền và thu; giá âm hoặc vượt số dư thì dừng ở dưới.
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


            // VYNX-FEATURE: LEGAL_POLICIES | Lưu phiên bản chính sách theo user/gói trước giữ khóa request và thu tiền.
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
            // VYNX-FEATURE: HOSTING_ORDER | Nhận diện yêu cầu bằng gói, domain, số tháng, coupon và giá đã tính.
            // Nếu khách gửi lại cùng mã, replay_or_wait trả kết quả cũ hoặc yêu cầu chờ trước khi đi tới trừ ví.
            // Cơ chế này tránh một số lần gửi lặp, nhưng không có nghĩa mọi lệnh tiền và lệnh WHM bên dưới cùng hoàn tác được.
            $operationKey = operation_request_key('buy_hosting', (int)$data_user['id'], $operationPayload, 900);
            $operationState = operation_begin($db, 'buy_hosting', $operationKey, (int)$data_user['id'], $operationPayload, 900);
            operation_replay_or_wait($operationState);

            /* MUA HOSTING LIVE - BƯỚC 2: TRỪ VÍ RỒI YÊU CẦU TẠO TÀI KHOẢN
             * RemoveCredits giảm ví trước; trả true mới vào nhánh tạo tài khoản. Tên đăng nhập Hosting được
             * rút từ domain (bỏ dấu -, chuyển thường, tối đa 12 ký tự), mật khẩu được sinh ngẫu nhiên.
             * Nếu WHM dùng root thì tên gói giữ nguyên; tài khoản reseller dùng tiền tố tên WHM để chọn đúng gói.
             * Bước gọi WHM là tác động ngoài database: nếu có lỗi thì nhánh cũ gọi PlusCredits để cộng bù,
             * không phải tự động hoàn tác như transaction của vps_checkout. Chưa có xử lý kết quả mơ hồ tương đương VPS.
             */
            $isMoney = RemoveCredits($data_user['id'], $total, "Thanh toán đơn hàng mua hosting" . " <b>" . $product["name"] . "</b> - #" . $trans_id, "ORDER_" . $trans_id);
            if ($isMoney) {
               $username = substr(str_replace('-','',strtolower(extractDomain($domain))), 0, 12);
                $password = random('0123456789QWERTYUIOPASDGHJKLZXCVBNM@#%mnbvcxzlkjhgfdsapoiuytrewq', rand(15, 16));
                 if ($whm['username'] == 'root') {
                    $package = $product['package_name'];
                } else {
                    $package = $whm['username'] . '_' . $product['package_name'];
                }
                // VYNX-FEATURE: HOSTING_ORDER | Sau khi trừ ví, gọi cấp tài khoản WHM; các nhánh lỗi bên dưới hoàn tiền theo luồng legacy.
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
                        // VYNX-FEATURE: HOSTING_ORDER | WHM báo tạo được tài khoản thì lưu dịch vụ vào purchased_hosting.
                        // user_id gắn chủ đơn; username/password dùng cho Hosting; server_whm/info_package chụp thông tin
                        // server/gói lúc mua. end_date tính mỗi tháng 2.592.000 giây (30 ngày), không phải tháng lịch.
                        // price/total ở đây đều lưu $money trước coupon, khác $total đã dùng thu ví ở trên; comment không sửa quy tắc này.
                        $hostingInserted = $db->insert_safe("purchased_hosting", array(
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
                        $mailHostingId=$hostingInserted?(int)$db->get_id_insert():0;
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
                        if($mailHostingId>0)vynx_customer_receipt_enqueue($db,(int)$data_user['id'],'hosting',$mailHostingId,(int)$total);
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
            // VYNX-FEATURE: HOSTING_ORDER | Ngoại lệ trả lỗi chung; nhánh này không tự xác minh provider đã cấp tài khoản hay chưa.

            die(JsonMsg('error', 'Đã xảy ra lỗi ngoại lệ'));
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
