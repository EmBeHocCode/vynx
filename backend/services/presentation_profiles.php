<?php
/* VYNX-FEATURE: PRESENTATION_PROFILES | Chuẩn hóa hồ sơ đã seed trong DB riêng; không tạo giao dịch hoặc đổi quyền/mật khẩu. */
require_once __DIR__.'/presentation_dataset.php';

function vynx_presentation_profiles_update($db, array $data, bool $apply=false, ?callable $backupWriter=null): array
{
    vynx_presentation_dataset_guard($db);
    if (($data['version'] ?? null)!==1 || ($data['fictional_profiles'] ?? false)!==true || count($data['profiles'] ?? [])!==25) throw new DomainException('Bộ hồ sơ phải có đúng 25 danh tính hư cấu.');
    $names=[];
    foreach ($data['profiles'] as $profile) {
        if (!is_string($profile['username'] ?? null) || !preg_match('/^[a-z][a-z0-9_]{3,31}$/D',$profile['username']) || empty($profile['name']) || empty($profile['city']) || isset($names[$profile['username']])) throw new DomainException('Tên đăng nhập hoặc hồ sơ bị trùng/không hợp lệ.');
        $names[$profile['username']]=true;
    }
    if (count($data['vps_names'] ?? [])!==8 || count($data['hosting_names'] ?? [])!==6 || ($data['display']['mode'] ?? '')!=='storefront') throw new DomainException('Bộ catalog hoặc cấu hình hiển thị không hợp lệ.');
    $fingerprint=hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    $marker=$db->get_row_safe('SELECT value FROM options WHERE `key`=?',['presentation_profiles_version']);
    if ($marker) {
        if (!hash_equals($marker['value'],$fingerprint)) throw new DomainException('Database đã cập nhật bằng một bộ hồ sơ khác; cần đối chiếu trước khi chạy tiếp.');
        return ['applied'=>false,'already_applied'=>true,'customers'=>25];
    }
    if (!$apply) return ['applied'=>false,'already_applied'=>false,'customers'=>25,'orders'=>60,'changes_money'=>false,'changes_passwords'=>false];
    if ($backupWriter===null) throw new DomainException('Cần sao lưu ngoài web root trước khi cập nhật.');
    $engines=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','options','tbl_invoices','tbl_tickets','tbl_ticket_replies','purchased_hosting','tbl_cloudvps_packages','hosting_packages')",[]);
    if(count($engines)!==8)throw new DomainException('Thiếu bảng dữ liệu cần cập nhật.');
    foreach($engines as $engine)if(strtoupper((string)$engine['ENGINE'])!=='INNODB')throw new DomainException('Các bảng phải hỗ trợ transaction trước khi cập nhật hồ sơ.');
    return $db->transaction(static function($db)use($data,$fingerprint,$backupWriter):array{
        $manifestRow=$db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',['presentation_seed_manifest']);
        $manifest=json_decode($manifestRow['value'] ?? '',true,512,JSON_THROW_ON_ERROR);
        if (($manifest['version'] ?? null)!==1 || count($manifest['users'] ?? [])!==25 || count($manifest['orders'] ?? [])!==60) throw new DomainException('Manifest bộ dữ liệu chưa hợp lệ.');
        // Giữ nguyên các khóa ID để lịch sử, đơn hàng và quyền sở hữu dịch vụ không bị đứt liên kết.
        $users=[];$byOwner=[];
        foreach ($manifest['users'] as $index=>$id) {
            $row=$db->get_row_safe('SELECT id,username,name,email,phone,cccd,address,permanent_address,money,total_money,level FROM users WHERE id=? FOR UPDATE',[(int)$id]);
            if (!$row || $row['level']!=='user' || $row['username']!=='demo_khach_'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT)) throw new DomainException('Có hồ sơ ngoài phiên bản đã seed; không ghi đè.');
            $profile=$data['profiles'][$index];
            if ($db->get_row_safe('SELECT id FROM users WHERE username=? AND id<>?',[$profile['username'],(int)$id])) throw new DomainException('Tên đăng nhập mới đã tồn tại.');
            $users[]=$row;$byOwner[(int)$id]=$profile;
        }
        $admin=$db->get_row_safe("SELECT id,username,name,email,money,total_money,level FROM users WHERE username='demo_admin' AND level='admin' FOR UPDATE");
        if (!$admin || $db->get_row_safe("SELECT id FROM users WHERE username='vynxadmin'")) throw new DomainException('Cần đối chiếu tên tài khoản quản trị trước khi đổi.');
        $invoices=[];$services=[];$tickets=[];$replies=[];
        foreach ($manifest['orders'] as $order) {
            $invoice=$db->get_row_safe('SELECT id,user_id,description,amount,status,created_at FROM tbl_invoices WHERE id=? AND user_id=? FOR UPDATE',[(int)$order['invoice'],(int)$order['owner']]);
            if (!$invoice) throw new DomainException('Không tìm thấy hóa đơn thuộc manifest.');
            $invoices[]=$invoice;
            if ($order['kind']==='hosting' && $order['service']) {
                $service=$db->get_row_safe("SELECT id,user_id,username,email,domain_name,provider FROM purchased_hosting WHERE id=? AND user_id=? AND provider='demo' FOR UPDATE",[(int)$order['service'],(int)$order['owner']]);
                if (!$service) throw new DomainException('Hosting không còn khớp manifest.');
                $services[]=$service;
            }
        }
        foreach ($manifest['tickets'] as $id) {
            $ticket=$db->get_row_safe('SELECT id,user_id,subject FROM tbl_tickets WHERE id=? FOR UPDATE',[(int)$id]);
            if (!$ticket || !isset($byOwner[(int)$ticket['user_id']])) throw new DomainException('Ticket không thuộc nhóm khách đã seed.');
            $tickets[]=$ticket;
            array_push($replies,...$db->get_list_safe('SELECT id,ticket_id,message,is_admin FROM tbl_ticket_replies WHERE ticket_id=? FOR UPDATE',[(int)$id]));
        }
        $vps=$db->get_list_safe('SELECT id,product_id,name FROM tbl_cloudvps_packages WHERE local_catalog=1 ORDER BY product_id FOR UPDATE',[]);
        $hosting=$db->get_list_safe('SELECT id,package_name,name FROM hosting_packages ORDER BY id FOR UPDATE',[]);
        if (count($vps)!==8 || count($hosting)!==6) throw new DomainException('Catalog đã thay đổi; cần rà lại trước khi đổi tên.');
        $oldOptions=$db->get_list_safe("SELECT id,`key`,value FROM options WHERE `key` IN ('presentation_storefront','presentation_profiles_version','title') FOR UPDATE",[]);
        // Backup không chứa password hash, token, khóa 2FA hoặc cấu hình kết nối.
        $backupWriter(['database'=>database,'fictional_profiles'=>true,'users'=>$users,'admin'=>$admin,'invoices'=>$invoices,'hosting_services'=>$services,'tickets'=>$tickets,'replies'=>$replies,'vps_packages'=>$vps,'hosting_packages'=>$hosting,'options'=>$oldOptions]);
        foreach ($users as $row) {
            $profile=$byOwner[(int)$row['id']];
            $db->update_safe('users',['username'=>$profile['username'],'name'=>$profile['name'],'email'=>$profile['username'].'@example.com','address'=>$profile['city'],'permanent_address'=>$profile['city']],'id=?',[(int)$row['id']]);
        }
        $db->update_safe('users',['username'=>'vynxadmin','name'=>'Quản trị Vynx','email'=>'quantri@example.com'],'id=?',[(int)$admin['id']]);
        foreach ($invoices as $invoice) {
            if (str_starts_with($invoice['description'],'[DEMO] ')) $db->update_safe('tbl_invoices',['description'=>substr($invoice['description'],7)],'id=?',[(int)$invoice['id']]);
        }
        foreach ($services as $service) {
            $username=$byOwner[(int)$service['user_id']]['username'];
            $db->update_safe('purchased_hosting',['username'=>substr('h'.$service['id'].$username,0,16),'email'=>$username.'@example.com','domain_name'=>$username.'-site'.$service['id'].'.example'],'id=?',[(int)$service['id']]);
        }
        foreach ($tickets as $ticket) {
            $subject=str_starts_with($ticket['subject'],'[DEMO] ')?substr($ticket['subject'],7):$ticket['subject'];
            $db->update_safe('tbl_tickets',['subject'=>$subject],'id=?',[(int)$ticket['id']]);
            foreach ($replies as $reply) {
                if ((int)$reply['ticket_id']!==(int)$ticket['id']) continue;
                $message=(int)$reply['is_admin']===0?'Xin chào, tôi cần hỗ trợ: '.$subject.'.':(str_starts_with($reply['message'],'[DEMO] ')?substr($reply['message'],7):$reply['message']);
                $db->update_safe('tbl_ticket_replies',['message'=>$message],'id=?',[(int)$reply['id']]);
            }
        }
        foreach ($vps as $index=>$row) $db->update_safe('tbl_cloudvps_packages',['name'=>$data['vps_names'][$index]],'id=?',[(int)$row['id']]);
        foreach ($hosting as $index=>$row) $db->update_safe('hosting_packages',['name'=>$data['hosting_names'][$index]],'id=?',[(int)$row['id']]);
        foreach (['presentation_storefront'=>json_encode($data['display'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'presentation_profiles_version'=>$fingerprint,'title'=>'VynxCloud'] as $key=>$value) {
            // options.key của schema hiện tại không có UNIQUE; không dùng upsert để tránh chèn trùng option.
            if($db->get_row_safe('SELECT id FROM options WHERE `key`=?',[$key]))$db->update_safe('options',['value'=>$value],'`key`=?',[$key]);
            else $db->insert_safe('options',['`key`'=>$key,'value'=>$value]);
        }
        return ['applied'=>true,'already_applied'=>false,'customers'=>25,'orders'=>60,'admin_username'=>'vynxadmin','customer_username'=>$data['profiles'][0]['username'],'changes_money'=>false,'changes_passwords'=>false];
    });
}
