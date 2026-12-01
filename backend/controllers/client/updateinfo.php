<?php
/*
 * VYNX-FEATURE: ACCOUNT_PROFILE | Hồ sơ cá nhân và điều kiện mua
 * VYNX-FEATURE: PUBLIC_PROFILE | Hồ sơ công khai và riêng tư
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: AI_ACCOUNT | Bot cập nhật tên qua helper riêng, không đi vào nhánh đổi hồ sơ/API key/IP của khách.
if (vynx_is_ai_account($data_user ?? [])) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, private');
    $token = $_POST['csrf_token'] ?? null;
    $expected = $_SESSION['csrf_token'] ?? null;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || !is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit(JsonMsg('error', 'Phiên xác thực không hợp lệ.'));
    }
    try {
        vynx_ai_account_update_name($db, $data_user, $_POST);
        insert_log((int)$data_user['id'], 'Cập nhật tên hiển thị Meow-AI');
        exit(JsonMsg('success', 'Đã cập nhật tên hiển thị.'));
    } catch (InvalidArgumentException | DomainException $error) {
        http_response_code(400);
        exit(JsonMsg('error', $error->getMessage()));
    } catch (Throwable $error) {
        http_response_code(500);
        exit(JsonMsg('error', 'Không thể lưu hồ sơ. Vui lòng tải lại trang.'));
    }
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || !is_string($_SESSION['csrf_token'] ?? null) || $_SESSION['csrf_token']==='' || !hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if ($user) {
        if(($_POST['action']??'')==='changeProfileVisibility'){
            header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');
            require_once $__vynxRoot.'/backend/services/profile_privacy.php';
            try{die(json_encode(vynx_profile_privacy_save($db,$data_user,$_POST,$_SESSION),JSON_UNESCAPED_UNICODE));}
            catch(InvalidArgumentException|DomainException $error){http_response_code(409);die(JsonMsg('error',$error->getMessage()));}
            catch(Throwable $error){error_log('Profile privacy unavailable: '.get_class($error));http_response_code(503);die(JsonMsg('error','Chưa xác nhận được thay đổi. Kiểm tra lại trạng thái trước khi lưu lại.'));}
        }
        if(in_array($_POST['action']??'',['verifyEmailRequest','verifyEmailConfirm'],true)){
            header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');
            try{
                $owner=$db->get_row_safe('SELECT * FROM users WHERE id=?',[(int)$data_user['id']]);
                if(!$owner||!empty($owner['banned'])||($owner['level']??'')==='ai_bot')throw new DomainException('Tài khoản không thể xác minh email.');
                if(vynx_profile_email_verified($owner))die(JsonMsg('success','Email đã được xác minh.'));
                $binding=vynx_email_code_binding();
                if($_POST['action']==='verifyEmailRequest'){
                    $issued=vynx_email_code_issue($db,'verify_email',$binding,[],(string)$owner['email'],(int)$owner['id']);
                    if($issued['status']==='rate_limited')throw new DomainException('Vui lòng chờ 60 giây; mỗi email nhận tối đa 5 mã/giờ.');
                    session_write_close();
                    if(!vynx_email_code_deliver($db,$issued,'verify_email'))throw new DomainException('Chưa gửi được mã. Vui lòng thử lại sau.');
                    die(json_encode(['status'=>'success','msg'=>'Đã gửi mã xác minh tới email tài khoản.','challenge_id'=>$issued['id']],JSON_UNESCAPED_UNICODE));
                }
                $id=is_string($_POST['challenge_id']??null)?$_POST['challenge_id']:'';$code=is_string($_POST['email_code']??null)?$_POST['email_code']:'';
                $result=vynx_email_code_consume($db,$id,$code,'verify_email',$binding,[],static function($db,$fresh):array{
                    vynx_profile_mark_email_verified($db,$fresh,(string)$fresh['email']);
                    if(!$db->insert_safe('logs',['user_id'=>(int)$fresh['id'],'ip'=>myip(),'device'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),'create_date'=>date('Y-m-d H:i:s'),'action'=>'Xác minh email tài khoản thành công']))throw new RuntimeException('Cannot audit email verification');
                    return ['status'=>'success','msg'=>'Email đã được xác minh.'];
                },(int)$owner['id']);
                if($result['status']!=='success')throw new DomainException('Mã không đúng, hết hạn hoặc đã dùng. Vui lòng kiểm tra lại.');
                die(json_encode($result,JSON_UNESCAPED_UNICODE));
            }catch(InvalidArgumentException|DomainException $error){die(JsonMsg('error',$error->getMessage()));}
            catch(Throwable $error){error_log('Email verification unavailable: '.get_class($error));die(JsonMsg('error','Chưa thể xác minh email. Vui lòng thử lại sau.'));}
        }
        // VYNX-FEATURE: MARKETING_CONSENT | Tùy chọn ưu đãi tách khỏi hồ sơ/OTP thay đổi thông tin và mail giao dịch.
        if(in_array($_POST['action'] ?? '',['marketingRequest','marketingConfirm','marketingDisable'],true)){
            header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');
            try{
                if(!vynx_marketing_ready($db))throw new DomainException('Email ưu đãi chưa sẵn sàng.');
                $owner=$db->get_row_safe('SELECT * FROM users WHERE id=?',[(int)$data_user['id']]);
                if(!$owner||!empty($owner['banned'])||($owner['level'] ?? '')==='ai_bot')throw new DomainException('Tài khoản không thể đăng ký nhận ưu đãi.');
                if($_POST['action']==='marketingDisable'){
                    $db->transaction(static function($db)use($owner):void{
                        $fresh=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$owner['id']]);
                        vynx_marketing_save($db,$fresh,false,false);
                    });
                    die(json_encode(['status'=>'success','msg'=>'Đã tắt nhận ưu đãi. Email bảo mật và dịch vụ vẫn giữ nguyên.','enabled'=>false],JSON_UNESCAPED_UNICODE));
                }
                $binding=vynx_email_code_binding();
                if($_POST['action']==='marketingRequest'){
                    $issued=vynx_email_code_issue($db,'marketing_opt_in',$binding,[],(string)$owner['email'],(int)$owner['id']);
                    if($issued['status']==='rate_limited')throw new DomainException('Vui lòng chờ 60 giây; mỗi email nhận tối đa 5 mã/giờ.');
                    session_write_close();
                    if(!vynx_email_code_deliver($db,$issued,'marketing_opt_in'))throw new DomainException('Chưa gửi được mã. Vui lòng thử lại sau.');
                    die(json_encode(['status'=>'success','msg'=>'Đã gửi mã xác nhận nhận ưu đãi tới email đang liên kết.','challenge_id'=>$issued['id']],JSON_UNESCAPED_UNICODE));
                }
                $id=is_string($_POST['challenge_id'] ?? null)?$_POST['challenge_id']:'';$code=is_string($_POST['email_code'] ?? null)?$_POST['email_code']:'';
                $result=vynx_email_code_consume($db,$id,$code,'marketing_opt_in',$binding,[],static function($db,$fresh):array{vynx_marketing_save($db,$fresh,true,true);return ['status'=>'success'];},(int)$owner['id']);
                if($result['status']!=='success')throw new DomainException('Mã không đúng, hết hạn hoặc đã dùng. Vui lòng yêu cầu mã mới.');
                die(json_encode(['status'=>'success','msg'=>'Đã bật nhận ưu đãi và mã giảm giá qua email.','enabled'=>true],JSON_UNESCAPED_UNICODE));
            }catch(InvalidArgumentException|DomainException $error){die(JsonMsg('error',$error->getMessage()));}
            catch(Throwable $error){error_log('Marketing consent unavailable: '.get_class($error));die(JsonMsg('error','Chưa thể lưu tùy chọn. Vui lòng thử lại.'));}
        }
        // VYNX-FEATURE: ACCOUNT_PROFILE | Chuẩn hóa hồ sơ rồi kiểm tra định dạng, trùng email/điện thoại/CCCD và độ dài địa chỉ.
        /* CHỨC NĂNG: SỬA HỒ SƠ CÁ NHÂN - KIỂM TRA TRƯỚC KHI LƯU
         * Tài khoản cần sửa lấy từ phiên, không lấy ID người khác do trình duyệt gửi.
         * Chuẩn hóa rồi kiểm email, điện thoại, CCCD, địa chỉ; kiểm trùng phải loại chính user hiện tại.
         * profile_visibility quyết định hồ sơ public/private, không quyết định quyền admin.
         * Hợp lệ mới UPDATE users ở dưới; bảng chỉ nhận các cột liệt kê, không nhận role từ form này.
         */
        if (in_array($_POST['action'] ?? '', ['changeInfo','requestInfoCode'], true)) {
            $email = Anti_xss($_POST['email']);
            $name = trim(Anti_xss($_POST['name'] ?? ''));
            $phone = normalize_phone_number(Anti_xss($_POST['phone'] ?? ''));
            $cccd = trim(Anti_xss($_POST['cccd'] ?? ''));
            $address = trim(Anti_xss($_POST['address'] ?? ''));
            $permanentAddress = trim(Anti_xss($_POST['permanent_address'] ?? ''));
            $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
            $addressLength = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
            $permanentAddressLength = function_exists('mb_strlen') ? mb_strlen($permanentAddress, 'UTF-8') : strlen($permanentAddress);
            // VYNX-FEATURE: ACCOUNT_ONBOARDING | Đăng nhập không phải là sửa hồ sơ.
            // Chỉ giới hạn hai lần lưu hồ sơ liên tiếp, để khách mới đăng nhập vẫn bổ sung được ngay.
            $lastProfileSave = $_SESSION['profile_last_saved'] ?? [];
            $lastProfileLog = $db->get_row_safe('SELECT create_date FROM logs WHERE user_id=? AND action=? ORDER BY id DESC LIMIT 1',
                [(int)$data_user['id'], 'Cập nhật thông tin cá nhân']);
            $lastProfileTime = $lastProfileLog ? (int)strtotime((string)$lastProfileLog['create_date']) : 0;
            // Đọc lần lưu gần nhất để đăng xuất hoặc đổi thiết bị không làm mất giới hạn của tài khoản.
            if ((int)($lastProfileSave['user_id'] ?? 0) === (int)$data_user['id']
                && time() - (int)($lastProfileSave['time'] ?? 0) < 60
                || ($lastProfileTime > 0 && time() - $lastProfileTime < 60)) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            if (check_email($email) != true) {
                die(JsonMsg('error', 'Email không đúng định dạng'));
            }
            // [Email trùng] Chỉ khi đổi email mới cần tra tài khoản khác; id != chính mình tránh báo trùng với hồ sơ đang sửa.
            // Điện thoại và CCCD phía dưới cũng loại user hiện tại bằng điều kiện id != ?.
            if ($data_user['email'] != $email) {
                if ($db->num_rows_safe("SELECT * FROM `users` WHERE `email` = ? AND `id` != ?", [$email, $data_user['id']]) > 0) {
                    die(JsonMsg('error', 'Email này đã tồn tại trên hệ thống'));
                }
            }
            if ($name === '' || $nameLength < 2) {
                die(JsonMsg('error', 'Vui lòng nhập tên thật hợp lệ'));
            }
            if ($phone === '' || !preg_match('/^(?:0[0-9]{8,10}|\+[1-9][0-9]{7,14})$/', $phone)) {
                die(JsonMsg('error', 'Số điện thoại không đúng định dạng'));
            }
            if ($db->num_rows_safe("SELECT * FROM `users` WHERE `phone` = ? AND `id` != ?", [$phone, $data_user['id']]) > 0) {
                die(JsonMsg('error', 'Số điện thoại này đã tồn tại trên hệ thống'));
            }
            if ($cccd !== '' && !preg_match('/^[0-9]{12}$/', $cccd)) {
                die(JsonMsg('error', 'CCCD phải gồm 12 chữ số'));
            }
            if ($cccd !== '' && $db->num_rows_safe("SELECT * FROM `users` WHERE `cccd` = ? AND `id` != ?", [$cccd, $data_user['id']]) > 0) {
                die(JsonMsg('error', 'CCCD này đã tồn tại trên hệ thống'));
            }
            if ($address !== '' && ($addressLength < 5 || $addressLength > 255)) {
                die(JsonMsg('error', 'Vui lòng nhập địa chỉ liên hệ hợp lệ'));
            }
            if ($permanentAddress !== '' && ($permanentAddressLength < 5 || $permanentAddressLength > 255)) {
                die(JsonMsg('error', 'Vui lòng nhập địa chỉ thường trú hợp lệ'));
            }
            // VYNX-FEATURE: PUBLIC_PROFILE | Chỉ lưu các trường hồ sơ liệt kê và cờ public/private vào đúng user đang đăng nhập.
            // Cập nhật time_session làm mốc hạn chế thao tác tiếp; không nhận trường role từ request này.
            // [Lưu hồ sơ] Danh sách cột cố định giúp form hồ sơ không chen thêm money/level vào lệnh UPDATE này.
            // time_session là mốc hạn chế thao tác tiếp trong các luồng hiện có, không phải ID phiên PHP.
            $profileChanges = array(
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'cccd' => $cccd,
                'address' => $address,
                'permanent_address' => $permanentAddress,
            );
            try {
                $binding = vynx_email_code_binding();
                // Mã gửi về email cũ do backend đọc lại, không gửi tới ô email mới do trình duyệt nhập.
                if ($_POST['action'] === 'requestInfoCode') {
                    $issued = vynx_email_code_issue($db,'profile_change',$binding,$profileChanges,(string)$data_user['email'],(int)$data_user['id']);
                    if ($issued['status'] === 'rate_limited') die(JsonMsg('error','Vui lòng chờ 60 giây; mỗi email nhận tối đa 5 mã trong một giờ.'));
                    session_write_close();
                    if (!vynx_email_code_deliver($db,$issued,'profile_change')) die(JsonMsg('error','Chưa gửi được mã xác nhận. Vui lòng thử lại sau.'));
                    die(json_encode(['status'=>'success','msg'=>'Đã gửi mã tới email đang liên kết trước khi thay đổi.','challenge_id'=>$issued['id'],'resend_after'=>60], JSON_UNESCAPED_UNICODE));
                }
                $challengeId = is_string($_POST['challenge_id'] ?? null) ? $_POST['challenge_id'] : '';
                $emailCode = is_string($_POST['email_code'] ?? null) ? $_POST['email_code'] : '';
                $result = vynx_email_code_consume($db,$challengeId,$emailCode,'profile_change',$binding,$profileChanges,
                    static function ($db,$owner) use ($profileChanges): array {
                        foreach (['email','phone','cccd'] as $field) {
                            if ($profileChanges[$field]!=='' && $db->get_row_safe("SELECT id FROM users WHERE `$field`=? AND id<>? LIMIT 1 FOR UPDATE", [$profileChanges[$field],(int)$owner['id']])) {
                                throw new DomainException('Email, điện thoại hoặc CCCD đã được sử dụng. Vui lòng kiểm tra lại.');
                            }
                        }
                        $contactChanged = $profileChanges['email'] !== $owner['email'] || $profileChanges['phone'] !== ($owner['phone'] ?? '');
                        if($profileChanges['email']!==$owner['email'])$profileChanges+=['email_verified_hash'=>null,'email_verified_at'=>null];
                        $changes = $profileChanges + ['time_session'=>time()];
                        if ($contactChanged) $changes += ['otp'=>null,'token_password'=>null,'password_reset_digest'=>null,'password_reset_requested_at'=>null,'password_reset_expires_at'=>null];
                        $updated = $db->update_safe('users',$changes,'id=?',[(int)$owner['id']]);
                        if (!$updated) throw new RuntimeException('Profile update failed');
                        if($profileChanges['email']===$owner['email'])vynx_profile_mark_email_verified($db,$owner,(string)$owner['email']);
                        if ($contactChanged) {
                            vynx_revoke_user_auth($db,(int)$owner['id'],(int)($_SESSION['auth_session_id'] ?? 0));
                        }
                        if (vynx_security_alerts_ready($db)) vynx_security_insert_event($db,$owner,'profile_changed');
                        return ['status'=>'success'];
                    }, (int)$data_user['id']);
                if ($result['status'] !== 'success') die(JsonMsg('error','Cần mã email hợp lệ cho đúng thông tin đang thay đổi. Mã hết hạn sau 10 phút và tối đa 5 lần nhập sai.'));
                $isUpdate = true;
            } catch (InvalidArgumentException | DomainException $error) {
                die(JsonMsg('error',$error->getMessage()));
            } catch (Throwable $error) {
                error_log('Verified profile update unavailable: ' . get_class($error));
                die(JsonMsg('error','Chưa thể cập nhật hồ sơ. Vui lòng thử lại sau.'));
            }
            if ($isUpdate) {
                $_SESSION['profile_last_saved'] = ['user_id' => (int)$data_user['id'], 'time' => time()];
                insert_log($data_user['id'], 'Cập nhật thông tin cá nhân');
                die(JsonMsg('success', 'Cập nhật thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
        // VYNX-FEATURE: ACCOUNT_PROFILE | Nhánh legacy đổi token tài khoản sau khoảng nghỉ; khác API key server kết nối Meow-AI.
        if ($_POST['action'] == 'changeAPIKey') {
            if (time() - $data_user['time_session'] < 60) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            $isUpdate = $db->update("users", array(
                'token' => md5(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6).time()),
                'time_session' => time()
            ), " `id` = '" . $data_user['id'] . "' ");
            if ($isUpdate) {
                insert_log($data_user['id'], 'Thay đổi API KEY tài khoản');
                die(JsonMsg('success', 'Thay đổi thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
        // VYNX-FEATURE: ACCOUNT_PROFILE | Chỉ lưu IP khách nhập theo luồng legacy, không cấu hình firewall hoặc mạng VPS.
        // SỬA IP TÀI KHOẢN: đây chỉ là giá trị lưu trong users.ip theo chức năng cũ.
        // Đoạn này không đổi địa chỉ IP máy VPS, không mở cổng và không cấu hình firewall.
        if ($_POST['action'] == 'changeIP') {
            $ip = Anti_xss($_POST['ip']);
            if(empty($ip)){
                die(JsonMsg('error', 'Vui lòng nhập địa chỉ IP'));
            }
            if (time() - $data_user['time_session'] < 60) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            $isUpdate = $db->update("users", array(
                'ip' => $ip,
                'time_session' => time()
            ), " `id` = '" . $data_user['id'] . "' ");
            if ($isUpdate) {
                insert_log($data_user['id'], 'Thay đổi API KEY tài khoản');
                die(JsonMsg('success', 'Thay đổi thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
