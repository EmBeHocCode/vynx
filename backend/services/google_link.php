<?php
require_once __DIR__.'/profile.php';
require_once __DIR__.'/google_auth_security.php';

function vynx_google_link_proof(array $actor,array $input,array &$session,callable $passwordCheck,callable $otpCheck,int $now):array
{
    if(empty($actor['id'])||!empty($actor['banned']))throw new DomainException('Vui lòng đăng nhập tài khoản cần liên kết.');
    $csrf=$input['csrf_token']??null;
    if(!is_string($csrf)||empty($session['csrf_token'])||!hash_equals($session['csrf_token'],$csrf))throw new DomainException('Phiên xác nhận đã hết hạn. Vui lòng tải lại trang.');
    $attempt=$session['google_link_attempts']??['start'=>$now,'count'=>0];
    if($now-(int)$attempt['start']>600)$attempt=['start'=>$now,'count'=>0];
    if((int)$attempt['count']>=5)throw new DomainException('Đã thử xác minh nhiều lần. Vui lòng chờ 10 phút.');
    $session['google_link_attempts']=['start'=>$attempt['start'],'count'=>(int)$attempt['count']+1];
    $password=$input['current_password']??null;$otp=$input['otp']??'';
    if(!is_string($password)||strlen($password)>4096||!$passwordCheck($password,(string)($actor['password']??'')))throw new DomainException('Mật khẩu hiện tại chưa đúng.');
    if((int)($actor['status_2fa']??0)===1&&(!is_string($otp)||!preg_match('/^[0-9]{6}$/D',$otp)||!$otpCheck((string)$actor['secretkey'],$otp)))throw new DomainException('Mã Authenticator chưa đúng hoặc đã hết hạn.');
    if(!filter_var($actor['email']??'',FILTER_VALIDATE_EMAIL))throw new DomainException('Vui lòng cập nhật email tài khoản trước.');
    if(!empty($actor['provider_id']))throw new DomainException('Tài khoản đã có liên kết đăng nhập.');
    unset($session['google_link_attempts']);
    return ['user_id'=>(int)$actor['id'],'expires_at'=>$now+300,'credential_hash'=>hash('sha256',json_encode([(string)$actor['email'],(string)$actor['password'],(int)($actor['status_2fa']??0),(string)($actor['secretkey']??'')],JSON_THROW_ON_ERROR))];
}

function vynx_google_link_account($db,array $actor,array $proof,array $profile,int $now):void
{
    if(empty($actor['id'])||(int)($proof['user_id']??0)!==(int)$actor['id']||(int)($proof['expires_at']??0)<=$now)throw new DomainException('Phiên liên kết đã hết hạn. Vui lòng xác minh lại.');
    $db->transaction(static function($db)use($actor,$proof,$profile):void{
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$owner||!empty($owner['banned']))throw new DomainException('Tài khoản không còn khả dụng.');
        $current=hash('sha256',json_encode([(string)$owner['email'],(string)$owner['password'],(int)($owner['status_2fa']??0),(string)($owner['secretkey']??'')],JSON_THROW_ON_ERROR));
        if(!hash_equals((string)($proof['credential_hash']??''),$current))throw new DomainException('Thông tin bảo mật vừa thay đổi. Vui lòng xác minh lại.');
        if(strcasecmp((string)$owner['email'],(string)$profile['email'])!==0)throw new DomainException('Hãy chọn Google có email trùng với email đang liên kết tài khoản Vynx.');
        if(!empty($owner['provider_id']))throw new DomainException('Tài khoản đã có liên kết đăng nhập.');
        $others=$db->get_list_safe('SELECT id FROM users WHERE email=? OR (provider=? AND provider_id=?)',[$profile['email'],'google',$profile['id']]);
        foreach($others as $other)if((int)$other['id']!==(int)$owner['id'])throw new DomainException('Danh tính này đang thuộc tài khoản khác. Vui lòng liên hệ hỗ trợ.');
        if(!$db->update_safe('users',['provider'=>'google','provider_id'=>$profile['id']],'id=? AND (provider_id IS NULL OR provider_id=?)',[(int)$owner['id'],'']))throw new RuntimeException('Cannot link Google account');
        vynx_profile_mark_email_verified($db,$owner,(string)$profile['email']);
        if(function_exists('insert_log'))insert_log((int)$owner['id'],'Liên kết đăng nhập Google sau khi xác minh tài khoản');
    });
}

function vynx_google_flash(array &$session,string $message,string $level='info'):void
{
    $session['google_auth_flash']=['message'=>$message,'level'=>$level==='success'?'success':'info','expires_at'=>time()+600];
}

function vynx_google_finish(string $message,string $path='/login',string $level='info'):void
{
    vynx_google_flash($_SESSION,$message,$level);
    header('Location: '.vynx_url($path),true,303);
    exit;
}
