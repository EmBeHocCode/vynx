<?php
require_once __DIR__.'/profile.php';

function vynx_profile_privacy_save($db,array $actor,array $input,array $session): array
{
    $token=$input['csrf_token']??null;$expected=$session['csrf_token']??null;
    if(empty($actor['id'])||!empty($actor['banned'])||($actor['level']??'')==='ai_bot')throw new DomainException('Vui lòng đăng nhập bằng tài khoản thành viên.');
    if(!is_string($token)||!is_string($expected)||$expected===''||!hash_equals($expected,$token))throw new DomainException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
    $desired=$input['profile_visibility']??null;$version=$input['expected_visibility']??null;
    if(!in_array($desired,['public','private'],true)||!in_array($version,['public','private'],true))throw new InvalidArgumentException('Tùy chọn hiển thị hồ sơ không hợp lệ.');
    return $db->transaction(static function($db)use($actor,$desired,$version):array{
        $owner=$db->get_row_safe('SELECT id,level,banned,profile_visibility FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$owner||!empty($owner['banned'])||$owner['level']==='ai_bot')throw new DomainException('Tài khoản không còn khả dụng.');
        $current=(string)$owner['profile_visibility'];
        if($current===$desired)return ['status'=>'success','visibility'=>$current,'changed'=>false,'msg'=>'Tùy chọn hồ sơ đã được lưu.'];
        if($current!==$version)throw new DomainException('Tùy chọn đã thay đổi ở tab khác. Tải lại trước khi lưu.');
        if(!$db->update_safe('users',['profile_visibility'=>$desired],'id=?',[(int)$owner['id']]))throw new RuntimeException('Cannot change profile privacy');
        if(!$db->insert_safe('logs',['user_id'=>(int)$owner['id'],'ip'=>myip(),'device'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),'create_date'=>date('Y-m-d H:i:s'),'action'=>'Đổi hiển thị hồ sơ thành '.($desired==='private'?'riêng tư':'công khai')]))throw new RuntimeException('Cannot audit profile privacy');
        return ['status'=>'success','visibility'=>$desired,'changed'=>true,'msg'=>$desired==='private'?'Đã chuyển hồ sơ sang riêng tư.':'Đã chuyển hồ sơ sang công khai.'];
    });
}
