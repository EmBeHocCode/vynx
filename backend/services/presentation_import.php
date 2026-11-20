<?php
/* VYNX-FEATURE: PRESENTATION_IMPORT | Nhập dữ liệu đồ án vào bản sao database, ánh xạ ID, không ghi vào database đang dùng. */
function vynx_presentation_import(mysqli $target, mysqli $source, array $crypto): array
{
    $query=static function(mysqli $db,string $sql,array $args=[]):array{$s=$db->prepare($sql);if($args){$types='';foreach($args as $value)$types.=is_int($value)?'i':'s';$s->bind_param($types,...$args);}$s->execute();return $s->get_result()->fetch_all(MYSQLI_ASSOC);};
    $targetName=$query($target,'SELECT DATABASE() name')[0]['name'];$sourceName=$query($source,'SELECT DATABASE() name')[0]['name'];
    if(!preg_match('/^vynx_demo_public_[a-z0-9_]+$/D',$targetName)||$targetName===$sourceName)throw new DomainException('Chỉ nhập vào database đồ án công khai mới.');
    $seed=$query($source,"SELECT value FROM options WHERE `key`='presentation_seed_manifest'");$marker=$query($source,"SELECT value FROM options WHERE `key`='presentation_dataset'");
    if(count($seed)!==1||($marker[0]['value'] ?? '')!=='vynx-midterm-v1'||$query($target,"SELECT id FROM options WHERE `key`='presentation_seed_manifest'"))throw new DomainException('Nguồn chưa hợp lệ hoặc đích đã được nhập dữ liệu.');
    $manifest=json_decode($seed[0]['value'],true,512,JSON_THROW_ON_ERROR);
    if(count($manifest['users'] ?? [])!==25||count($manifest['orders'] ?? [])!==60)throw new DomainException('Sai phạm vi dữ liệu nhập.');
    $insert=static function(string $table,array $row,bool $auto=true)use($target):int{
        if($auto)unset($row['id']);$columns=array_keys($row);foreach($columns as $column)if(!preg_match('/^[a-zA-Z0-9_]+$/D',$column))throw new RuntimeException('Invalid column');
        $sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';$s=$target->prepare($sql);$values=array_values($row);$types='';foreach($values as $v)$types.=is_int($v)?'i':'s';$s->bind_param($types,...$values);$s->execute();return (int)$target->insert_id;
    };
    $option=static function(string $key,string $value)use($target,$query,$insert):void{if($query($target,'SELECT id FROM options WHERE `key`=?',[$key])){$s=$target->prepare('UPDATE options SET value=? WHERE `key`=?');$s->bind_param('ss',$value,$key);$s->execute();}else $insert('options',['key'=>$key,'value'=>$value]);};
    $recrypt=static function($value)use($crypto):string{if($value===null||$value==='')return (string)$value;$plain=openssl_decrypt($value,'AES-256-CBC',$crypto['source_key'],0,$crypto['source_iv']);if($plain===false)throw new RuntimeException('Cannot decode service credential');$cipher=openssl_encrypt($plain,'AES-256-CBC',$crypto['target_key'],0,$crypto['target_iv']);if($cipher===false)throw new RuntimeException('Cannot encode service credential');return $cipher;};
    $preserved=$query($target,'SELECT * FROM users ORDER BY id');$target->begin_transaction();
    try{
        $map=['users'=>[],'vps'=>[],'hosting'=>[],'invoices'=>[],'tickets'=>[],'allocations'=>[],'hosting_packages'=>[]];
        $sourcePackages=$query($source,'SELECT * FROM hosting_packages ORDER BY id');$targetPackages=$query($target,'SELECT * FROM hosting_packages WHERE status=1 ORDER BY id');
        if(count($sourcePackages)!==6||count($targetPackages)!==6)throw new DomainException('Catalog Hosting cần đúng 6 gói trước khi nhập.');
        foreach($sourcePackages as $index=>$package){$matches=array_values(array_filter($targetPackages,static fn($row)=>$row['package_name']===$package['package_name']));$map['hosting_packages'][(int)$package['id']]=(int)($matches[0]['id'] ?? $targetPackages[$index]['id']);}
        foreach($query($source,'SELECT * FROM users ORDER BY id') as $user){
            if(!in_array((int)$user['id'],array_map('intval',$manifest['users']),true)&&$user['username']!=='vynxadmin')continue;
            if($query($target,'SELECT id FROM users WHERE username=? OR (email<>\'\' AND email=?)',[$user['username'],$user['email']]))throw new DomainException('Tên đăng nhập/email đã có ở đích; không ghi đè người dùng.');
            $map['users'][(int)$user['id']]=$insert('users',$user);
        }
        if(count($map['users'])!==26)throw new DomainException('Phải nhập đúng 25 khách và 1 quản trị riêng.');
        $newManifest=$manifest;$newManifest['users']=array_map(static fn($id)=>$map['users'][(int)$id],$manifest['users']);$newManifest['orders']=[];$newManifest['tickets']=[];
        foreach($manifest['orders'] as $order){
            $invoice=$query($source,'SELECT * FROM tbl_invoices WHERE id=? AND user_id=?',[(int)$order['invoice'],(int)$order['owner']])[0] ?? null;if(!$invoice)throw new DomainException('Thiếu hóa đơn nguồn.');
            $owner=$map['users'][(int)$order['owner']];$invoice['user_id']=$owner;$invoiceId=$insert('tbl_invoices',$invoice);$map['invoices'][(int)$order['invoice']]=$invoiceId;$serviceId=0;
            if($order['service']&&$order['kind']==='vps'){
                $service=$query($source,"SELECT * FROM tbl_cloudvps WHERE id=? AND provider='demo'",[(int)$order['service']])[0] ?? null;if(!$service)throw new DomainException('Thiếu VPS nguồn.');
                if(!$query($target,'SELECT id FROM tbl_cloudvps_packages WHERE product_id=? AND local_catalog=1',[(int)$service['package_id']]))throw new DomainException('Thiếu gói VPS tại đích.');
                $allocation=$query($source,'SELECT * FROM vps_demo_allocations WHERE id=?',[-(int)$service['vps_id']])[0] ?? null;if(!$allocation)throw new DomainException('Thiếu allocation VPS.');
                $allocation['user_id']=$owner;$allocationId=$insert('vps_demo_allocations',$allocation);$map['allocations'][-(int)$service['vps_id']]=$allocationId;
                $service['user_id']=$owner;$service['vps_id']=-$allocationId;$service['password']=$recrypt($service['password']);$serviceId=$insert('tbl_cloudvps',$service);$map['vps'][(int)$order['service']]=$serviceId;
            }elseif($order['service']){
                $service=$query($source,"SELECT * FROM purchased_hosting WHERE id=? AND provider='demo'",[(int)$order['service']])[0] ?? null;if(!$service)throw new DomainException('Thiếu Hosting nguồn.');
                $service['user_id']=$owner;$service['package_id']=$map['hosting_packages'][(int)$service['package_id']];$service['password']=$recrypt($service['password']);$serviceId=$insert('purchased_hosting',$service);$map['hosting'][(int)$order['service']]=$serviceId;
                $insert('hosting_demo_services',['hosting_id'=>$serviceId,'domain_name'=>$service['domain_name'],'settings_json'=>'{}'],false);
            }
            if($order['key']){
                $checkout=$query($source,'SELECT * FROM vps_checkout WHERE operation_key=?',[$order['key']])[0] ?? null;if(!$checkout||$query($target,'SELECT operation_key FROM vps_checkout WHERE operation_key=?',[$order['key']]))throw new DomainException('Mã yêu cầu VPS bị trùng hoặc thiếu.');
                $checkout['user_id']=$owner;$checkout['invoice_id']=$invoiceId;$checkout['resource_id']=$serviceId;$insert('vps_checkout',$checkout,false);
            }
            $order['owner']=$owner;$order['invoice']=$invoiceId;$order['service']=$serviceId;$newManifest['orders'][]=$order;
        }
        foreach($manifest['tickets'] as $id){
            $ticket=$query($source,'SELECT * FROM tbl_tickets WHERE id=?',[(int)$id])[0] ?? null;if(!$ticket)throw new DomainException('Thiếu ticket nguồn.');
            $ticket['user_id']=$map['users'][(int)$ticket['user_id']];$ticketId=$insert('tbl_tickets',$ticket);$map['tickets'][(int)$id]=$ticketId;$newManifest['tickets'][]=$ticketId;
            foreach($query($source,'SELECT * FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id',[(int)$id]) as $reply){$reply['user_id']=$map['users'][(int)$reply['user_id']];$reply['ticket_id']=$ticketId;$insert('tbl_ticket_replies',$reply);}
        }
        $option('presentation_dataset','vynx-midterm-v1');$option('presentation_seed_manifest',json_encode($newManifest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        foreach(['presentation_storefront','presentation_profiles_version'] as $key){$value=$query($source,'SELECT value FROM options WHERE `key`=?',[$key])[0]['value'] ?? '';if($value==='')throw new DomainException('Thiếu cấu hình trình bày.');$option($key,$value);}
        // Giữ SMTP/bot/Google của bản cũ; chỉ chuyển provider sang nội bộ và tắt nhận tiền thật trong database đồ án.
        foreach(['vps_provider_mode'=>'demo','vps_external_enabled'=>'0','hosting_provider_mode'=>'demo','bank_status'=>'0'] as $key=>$value)$option($key,$value);
        foreach($preserved as $user)if($query($target,'SELECT * FROM users WHERE id=?',[(int)$user['id']])[0]!==$user)throw new RuntimeException('Original user changed during import');
        $option('presentation_import_manifest',json_encode(['version'=>1,'source_database'=>$sourceName,'preserved_user_ids'=>array_column($preserved,'id'),'maps'=>$map,'imported_at'=>date('c')],JSON_THROW_ON_ERROR));
        $target->commit();return ['preserved_users'=>count($preserved),'imported_users'=>count($map['users']),'orders'=>count($newManifest['orders']),'vps'=>count($map['vps']),'hosting'=>count($map['hosting']),'tickets'=>count($map['tickets']),'old_user_rows_unchanged'=>true];
    }catch(Throwable $error){$target->rollback();throw $error;}
}
