<?php
// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Gói đồ án chỉ ghi DB; không cần WHM hoặc gọi addpkg/editpkg.
require_once __DIR__.'/admin_vps_catalog.php';
require_once __DIR__.'/sales_mode.php';
function vynx_admin_hosting_project_save($db,array $actor,array $input,string $token,int $id=0): int
{
    vynx_admin_vps_authorize($actor,$input,$token);
    if(vynx_sales_mode($db)!=='project')throw new InvalidArgumentException('Biểu mẫu nội bộ chỉ dùng trong chế độ đồ án.');
    return $db->transaction(static function($db)use($actor,$input,$id){
        $identity=$db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$identity||!vynx_admin_can($identity,'services.write'))throw new InvalidArgumentException('Quyền quản lý đã thay đổi.');
        $old=$id?$db->get_row_safe('SELECT * FROM hosting_packages WHERE id=? FOR UPDATE',[$id]):null;
        if($id&&!$old)throw new InvalidArgumentException('Không có gói Hosting.');
        $name=$input['name']??$old['name']??'';
        $package=$input['package_name']??'';
        if(!is_string($name)||trim($name)===''||mb_strlen($name)>150||!is_string($package)||!preg_match('/^[a-zA-Z0-9_-]{1,80}$/D',$package))throw new InvalidArgumentException('Tên gói hoặc mã gói không hợp lệ.');
        if($old&&$package!==$old['package_name'])throw new InvalidArgumentException('Giữ nguyên mã gói đã có; chỉ sửa tên hiển thị hoặc thông số.');
        if(!$old&&!str_starts_with($package,'vynx_demo_'))$package='vynx_demo_'.$package;
        if($db->get_row_safe('SELECT id FROM hosting_packages WHERE package_name=? AND id<>?',[$package,$id]))throw new InvalidArgumentException('Mã gói đã tồn tại.');
        $values=['name'=>trim($name),'package_name'=>$package];
        foreach(['price','disk_quota','bandwidth_limit','max_subdomains','max_parked_domains','max_addon_domains','status'] as $field){
            $value=$input[$field]??null;$max=$field==='status'?1:2147483647;
            if(!is_string($value)||!preg_match('/^[0-9]{1,10}$/D',$value)||(float)$value>$max||($field==='price'&&(int)$value<1))throw new InvalidArgumentException('Giá trị '.$field.' không hợp lệ.');
            $values[$field]=(int)$value;
        }
        foreach(['language'=>'en','cpanel_module'=>'jupiter'] as $field=>$fallback){$value=$input[$field]??$fallback;if(!is_string($value)||!preg_match('/^[a-zA-Z0-9_-]{1,80}$/D',$value))throw new InvalidArgumentException('Thuộc tính gói không hợp lệ.');$values[$field]=$value;}
        $description=$input['description']??'';if(!is_string($description)||strlen($description)>16000)throw new InvalidArgumentException('Mô tả quá dài.');
        $values['description']=base64_encode(strip_tags($description));
        if($id)$db->update_safe('hosting_packages',$values,'id=?',[$id]);
        else{
            $group=$db->get_row_safe('SELECT id FROM whm_info WHERE status=1 ORDER BY id LIMIT 1');
            $values['whm_id']=(int)($group['id']??0);$values['created_at']=date('Y-m-d H:i:s');
            $db->insert_safe('hosting_packages',$values);$id=(int)$db->get_id_insert();
        }
        $db->insert_safe('logs',['user_id'=>(int)$actor['id'],'ip'=>$_SERVER['REMOTE_ADDR']??'','device'=>'Cpanel','create_date'=>date('Y-m-d H:i:s'),'action'=>'Lưu gói Hosting nội bộ #'.$id.'; không gọi nhà cung cấp.']);
        return $id;
    });
}
