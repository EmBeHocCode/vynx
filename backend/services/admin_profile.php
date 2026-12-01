<?php
require_once __DIR__.'/admin_user_security.php';
require_once __DIR__.'/profile.php';

function vynx_admin_profile_fields(): array
{
    return ['name','email','phone','cccd','address','permanent_address','profile_visibility','avatar'];
}

function vynx_admin_profile_revision(array $target,string $key): string
{
    $snapshot=['id'=>(int)$target['id']];
    foreach(vynx_admin_profile_fields() as $field)$snapshot[$field]=(string)($target[$field]??'');
    return hash_hmac('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$key);
}

function vynx_admin_profile_input(array $input): array
{
    $out=[];
    foreach(array_diff(vynx_admin_profile_fields(),['avatar']) as $field){
        if(!is_string($input[$field]??null))throw new InvalidArgumentException('Thông tin hồ sơ không hợp lệ.');
        $value=trim($input[$field]);
        if(!mb_check_encoding($value,'UTF-8')||preg_match('/[\x00-\x1f\x7f<>]/u',$value))throw new InvalidArgumentException('Hồ sơ chứa ký tự không hợp lệ.');
        $out[$field]=$value;
    }
    if($out['name']!==''&&(mb_strlen($out['name'],'UTF-8')<2||mb_strlen($out['name'],'UTF-8')>100))throw new InvalidArgumentException('Họ tên cần từ 2 đến 100 ký tự.');
    if(strlen($out['email'])>254||!filter_var($out['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Vui lòng nhập email hợp lệ.');
    $rawPhone=$out['phone'];$out['phone']=normalize_phone_number($rawPhone);
    if($rawPhone!==''&&$out['phone']==='')throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
    if($out['phone']!==''&&!preg_match('/^(?:0[0-9]{8,10}|\+[1-9][0-9]{7,14})$/D',$out['phone']))throw new InvalidArgumentException('Số điện thoại không hợp lệ.');
    if($out['cccd']!==''&&!preg_match('/^[0-9]{12}$/D',$out['cccd']))throw new InvalidArgumentException('CCCD phải gồm 12 chữ số.');
    foreach(['address','permanent_address'] as $field)if($out[$field]!==''&&(mb_strlen($out[$field],'UTF-8')<5||mb_strlen($out[$field],'UTF-8')>255))throw new InvalidArgumentException('Địa chỉ cần từ 5 đến 255 ký tự.');
    if(!in_array($out['profile_visibility'],['public','private'],true))throw new InvalidArgumentException('Chế độ hiển thị hồ sơ không hợp lệ.');
    return $out;
}

// New images are kept only after the DB/audit commits. Existing images are never deleted here.
function vynx_admin_profile_avatar(array $target,array $input,?array $upload,string $root,?string &$created): string
{
    $remove=$input['remove_avatar']??'0';$frame=$input['avatar_frame']??'';
    if(!in_array($remove,['0','1'],true)||!is_string($frame)||($frame!==''&&!preg_match('/^a[1-9][0-9]{0,2}$/D',$frame)))throw new InvalidArgumentException('Tùy chọn avatar không hợp lệ.');
    $hasUpload=$upload!==null&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    if($remove==='1'){if($hasUpload)throw new InvalidArgumentException('Chọn thay ảnh hoặc gỡ ảnh, không chọn cả hai.');return '';}
    if($frame!==''&&!is_file($root.'/frontend/public/assets/images/frame/'.$frame.'.png'))throw new InvalidArgumentException('Khung ảnh không tồn tại.');
    $existing=user_avatar_url($target);$oldFrame=user_avatar_frame_id($target);
    if(!$hasUpload&&$frame===$oldFrame)return (string)($target['avatar']??'');
    if(!$hasUpload&&$existing==='/assets/images/avt.png'){
        if($frame!=='')throw new InvalidArgumentException('Cần chọn ảnh trước khi đổi khung.');
        return (string)($target['avatar']??'');
    }
    if($hasUpload){
        if(($upload['error']??null)!==UPLOAD_ERR_OK||!is_string($upload['tmp_name']??null)||!is_uploaded_file($upload['tmp_name']))throw new InvalidArgumentException('Ảnh tải lên chưa hoàn tất hoặc không hợp lệ.');
        $source=$upload['tmp_name'];
    }else{$source=$root.$existing;}
    $size=filesize($source);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($source);$info=@getimagesize($source);
    $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if(!$size||$size>1048576||!isset($extensions[$mime])||!$info||min($info[0],$info[1])<64||max($info[0],$info[1])>4096)throw new InvalidArgumentException('Ảnh phải là JPG, PNG hoặc WebP, tối đa 1 MB và mỗi chiều 64–4096 pixel.');
    $directory=$root.'/upload/avatars';
    if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))throw new RuntimeException('Cannot create avatar directory');
    $resolved=realpath($directory);$prefix=rtrim(realpath($root),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
    if(!$resolved||!str_starts_with($resolved.DIRECTORY_SEPARATOR,$prefix))throw new RuntimeException('Invalid avatar directory');
    $filename='avatar-'.(int)$target['id'].($frame!==''?'-layer-'.$frame:'').'-'.bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    $path=$resolved.DIRECTORY_SEPARATOR.$filename;
    if(!($hasUpload?move_uploaded_file($source,$path):copy($source,$path)))throw new RuntimeException('Cannot save avatar');
    $created=$path;
    return '/upload/avatars/'.$filename;
}

function vynx_admin_profile_save($db,array $actor,int $targetId,array $input,?array $upload,string $root): array
{
    if(!vynx_admin_can($actor,'users.write'))throw new DomainException('Bạn không có quyền sửa hồ sơ.');
    if(!admin_user_csrf_valid($input['csrf_token']??null))throw new DomainException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
    $revision=$input['profile_revision']??null;
    if(!is_string($revision)||!preg_match('/^[a-f0-9]{64}$/D',$revision))throw new InvalidArgumentException('Thiếu phiên bản hồ sơ. Vui lòng tải lại trang.');
    $changes=vynx_admin_profile_input($input);
    $reason=$input['profile_reason']??null;
    if(!is_string($reason)||mb_strlen(trim($reason),'UTF-8')<5||mb_strlen($reason,'UTF-8')>300||preg_match('/[\x00-\x1f\x7f<>]/u',$reason))throw new InvalidArgumentException('Lý do chỉnh sửa cần từ 5 đến 300 ký tự, không chứa HTML.');
    $created=null;
    try{
        return $db->transaction(static function($db)use($actor,$targetId,$input,$revision,$changes,$reason,$upload,$root,&$created):array{
            $freshActor=$db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
            $target=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[$targetId]);
            if(!$freshActor||!$target||!vynx_admin_can_manage_user($freshActor,$target)||vynx_is_ai_account($target))throw new DomainException('Bạn không có quyền sửa hồ sơ tài khoản này.');
            if(!hash_equals(vynx_admin_profile_revision($target,$_SESSION['csrf_token']),$revision))throw new DomainException('Hồ sơ đã thay đổi ở tab khác hoặc bởi khách hàng. Tải lại trước khi lưu.');
            foreach(['email','phone','cccd'] as $field){
                if($changes[$field]!==''&&$db->get_row_safe("SELECT id FROM users WHERE `$field`=? AND id<>? LIMIT 1 FOR UPDATE",[$changes[$field],$targetId]))throw new InvalidArgumentException(['email'=>'Email','phone'=>'Số điện thoại','cccd'=>'CCCD'][$field].' đã thuộc tài khoản khác.');
            }
            $changes['avatar']=vynx_admin_profile_avatar($target,$input,$upload,$root,$created);
            if(strcasecmp((string)$target['email'],$changes['email'])!==0)$changes+=['email_verified_hash'=>null,'email_verified_at'=>null];
            $changed=[];foreach($changes as $field=>$value)if((string)($target[$field]??'')!==$value)$changed[]=$field;
            if(!$changed)return ['changed'=>false];
            if(!$db->update_safe('users',$changes,'id=?',[$targetId]))throw new RuntimeException('Cannot save profile');
            if(!$db->insert_safe('logs',['user_id'=>(int)$freshActor['id'],'ip'=>myip(),'device'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),'create_date'=>date('Y-m-d H:i:s'),'action'=>'Cập nhật hồ sơ thành viên ID '.$targetId.' ['.implode(', ',$changed).']. Lý do: '.trim($reason)]))throw new RuntimeException('Cannot audit profile edit');
            return ['changed'=>true];
        });
    }catch(Throwable $e){if($created!==null&&is_file($created))unlink($created);throw $e;}
}
