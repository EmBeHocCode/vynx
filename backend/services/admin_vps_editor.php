<?php
// VYNX-FEATURE: ADMIN_VPS_EDITOR | Sửa catalog và hồ sơ dịch vụ riêng; không sửa ví, hóa đơn, chủ sở hữu hoặc credential.
require_once __DIR__.'/admin_vps_catalog.php';
function vynx_admin_vps_version(array $row): string
{
    $fields=['id','product_id','name','cpu','ram','disk','price_1_month','status','local_catalog','user_id','vps_id','package_id','provider','ip_address','start_date','end_date'];
    $data=[];foreach($fields as $field)if(array_key_exists($field,$row))$data[$field]=(string)$row[$field];
    return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
}
function vynx_admin_vps_integer(array $input,string $key,int $min,int $max): int
{
    $value=$input[$key]??null;
    if(!is_string($value)||!preg_match('/^[0-9]{1,10}$/D',$value)||(float)$value<$min||(float)$value>$max)throw new InvalidArgumentException('Giá trị '.$key.' không hợp lệ.');
    return (int)$value;
}
function vynx_admin_vps_edit($db,array $actor,array $input,string $token,string $kind,int $id): int
{
    vynx_admin_vps_authorize($actor,$input,$token);
    if(!in_array($kind,['plan','service'],true)||$id<0||($kind==='service'&&$id===0))throw new InvalidArgumentException('Không có mục cần sửa.');
    $note=$input['note']??null;
    if(!is_string($note)||mb_strlen(trim($note))<10||mb_strlen($note)>500)throw new InvalidArgumentException('Ghi lý do từ 10 đến 500 ký tự.');
    $table=$kind==='plan'?'tbl_cloudvps_packages':'tbl_cloudvps';
    $lock='vynx-plan-create:'.(defined('database')?database:'db');
    if($id===0&&(int)$db->get_row_safe('SELECT GET_LOCK(?,3) acquired',[$lock])['acquired']!==1)throw new InvalidArgumentException('Một gói khác đang được thêm. Vui lòng thử lại.');
    try{return $db->transaction(static function($db)use($actor,$input,$kind,$id,$table,$note){
        $identity=$db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$identity||!vynx_admin_can($identity,'services.write'))throw new InvalidArgumentException('Quyền quản lý dịch vụ đã thay đổi.');
        $old=$id?$db->get_row_safe('SELECT * FROM '.$table.' WHERE id=? FOR UPDATE',[$id]):[];
        if($id&&!$old)throw new InvalidArgumentException('Không tìm thấy dữ liệu.');
        if($id&&(!is_string($input['expected_version']??null)||!hash_equals(vynx_admin_vps_version($old),$input['expected_version'])))throw new InvalidArgumentException('Dữ liệu đã được sửa ở nơi khác. Hãy tải lại trước khi lưu.');
        $values=[];
        if($kind==='plan'){
            $local=$id===0||(int)($old['local_catalog']??0)===1;
            $allowed=['csrf_token','expected_version','note','save','status'];
            if($local)$allowed=array_merge($allowed,['name','price_1_month','cpu','ram','disk']);
            if(array_diff(array_keys($input),$allowed))throw new InvalidArgumentException('Không được sửa mã gói, nguồn hoặc cấu hình NCC từ biểu mẫu này.');
            $values['status']=vynx_admin_vps_integer($input,'status',0,1);
            if($local){
                $name=$input['name']??null;if(!is_string($name)||trim($name)===''||mb_strlen($name)>150)throw new InvalidArgumentException('Tên gói phải từ 1 đến 150 ký tự.');
                $values['name']=trim($name);
                foreach(['cpu','ram','disk'] as $field)$values[$field]=vynx_admin_vps_integer($input,$field,1,1000000);
                $values['price_1_month']=vynx_admin_vps_integer($input,'price_1_month',1,2147483647);
            }
            if($id===0){
                if(!$db->get_row_safe("SHOW COLUMNS FROM tbl_cloudvps_packages LIKE 'local_catalog'"))throw new InvalidArgumentException('Schema catalog nội bộ chưa sẵn sàng.');
                $next=(int)$db->get_row_safe('SELECT GREATEST(COALESCE(MAX(product_id),0),900000)+1 n FROM tbl_cloudvps_packages')['n'];
                if($next>2147483647)throw new InvalidArgumentException('Đã hết khoảng mã sản phẩm.');
                $values+=['product_id'=>$next,'local_catalog'=>1];
            }
        }else{
            $local=($old['provider']??'live')==='demo';
            $allowed=['csrf_token','expected_version','note','save','end_date','confirm_live_record'];
            if($local)$allowed=array_merge($allowed,['cpu','ram','disk','status','ip_address']);
            if(array_diff(array_keys($input),$allowed))throw new InvalidArgumentException('Không được thay chủ sở hữu, gói đã mua, provider, mật khẩu hoặc cấu hình máy thật.');
            $date=$input['end_date']??null;
            $parsed=is_string($date)?DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$date,new DateTimeZone('Asia/Ho_Chi_Minh')):false;
            if(!$parsed||$parsed->format('Y-m-d\TH:i')!==$date||$parsed->getTimestamp()<=(int)$old['start_date']||$parsed->getTimestamp()>time()+5*366*86400)throw new InvalidArgumentException('Ngày hết hạn không hợp lệ.');
            $values['end_date']=$parsed->getTimestamp();
            if($date===date('Y-m-d\TH:i',(int)$old['end_date']))$values['end_date']=(int)$old['end_date'];
            if(!$local&&$values['end_date']!==(int)$old['end_date']&&(!vynx_admin_can($identity,'finance.write')||($input['confirm_live_record']??'')!=='1'))throw new InvalidArgumentException('Đổi hạn dịch vụ NCC cần quyền tài chính và xác nhận tác động đến job hết hạn.');
            if($local){
                foreach(['cpu','ram','disk'] as $field)$values[$field]=vynx_admin_vps_integer($input,$field,0,1000000);
                if(!in_array($input['status']??null,['active','suspended','expired','pending'],true))throw new InvalidArgumentException('Trạng thái dịch vụ không hợp lệ.');
                $ip=$input['ip_address']??null;
                if(!is_string($ip)||!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)||!preg_match('/^(192\.0\.2|198\.51\.100|203\.0\.113)\./D',$ip))throw new InvalidArgumentException('VPS đồ án dùng IP thuộc dải tài liệu, không gán IP máy thật.');
                $values+=['status'=>$input['status'],'ip_address'=>$ip];
                $allocation=$db->get_row_safe('SELECT id,user_id FROM vps_demo_allocations WHERE id=? FOR UPDATE',[-(int)$old['vps_id']]);
                if(!$allocation||(int)$allocation['user_id']!==(int)$old['user_id'])throw new InvalidArgumentException('Dữ liệu VPS nội bộ chưa khớp; cần đối soát trước khi sửa.');
                $db->update_safe('vps_demo_allocations',['cpu'=>$values['cpu'],'ram'=>$values['ram'],'disk'=>$values['disk'],'state'=>['active'=>'running','suspended'=>'suspended','expired'=>'stopped','pending'=>'stopped'][$values['status']]],'id=?',[$allocation['id']]);
            }
        }
        if($id)$db->update_safe($table,$values,'id=?',[$id]);
        else{$db->insert_safe($table,$values);$id=(int)$db->get_id_insert();}
        $after=$db->get_row_safe('SELECT * FROM '.$table.' WHERE id=?',[$id]);
        foreach($values as $field=>$value)if((string)($after[$field]??'')!==(string)$value)throw new RuntimeException('Không xác nhận được dữ liệu đã lưu.');
        $db->insert_safe('logs',['user_id'=>(int)$actor['id'],'ip'=>$_SERVER['REMOTE_ADDR']??'','device'=>'Cpanel','create_date'=>date('Y-m-d H:i:s'),'action'=>'Sửa VPS '.$kind.' #'.$id.' ('.implode(', ',array_keys($values)).'): '.strip_tags(trim($note)).' | trước='.vynx_admin_vps_version($old).' | sau='.vynx_admin_vps_version($after)]);
        return $id;
    });}finally{if($id===0)$db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$lock]);}
}
