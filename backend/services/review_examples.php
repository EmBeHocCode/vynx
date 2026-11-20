<?php
// VYNX-FEATURE: REVIEW_EXAMPLES | Chỉ bổ sung nội dung minh họa vào nhóm hồ sơ hư cấu đã có manifest.
require_once __DIR__.'/customer_reviews.php';
require_once __DIR__.'/presentation_dataset.php';

function vynx_review_examples_seed($db,array $data,bool $apply=false,?callable $backupWriter=null):array
{
    vynx_presentation_dataset_guard($db);
    if(($data['version']??null)!==1||($data['illustrative']??null)!==true||count($data['reviews']??[])!==12)throw new DomainException('Cần đúng 12 nội dung minh họa phiên bản 1.');
    if(!$db->get_row_safe("SHOW TABLES LIKE 'customer_review_examples'"))throw new DomainException('Chưa có bảng nội dung minh họa.');
    $prepared=[];$names=[];
    foreach($data['reviews'] as $index=>$item){
        $username=$item['username']??null;
        if(!is_string($username)||!preg_match('/^[a-z][a-z0-9_]{3,31}$/D',$username)||isset($names[$username]))throw new DomainException('Hồ sơ minh họa không hợp lệ hoặc trùng.');
        $names[$username]=true;$body=vynx_reviews_text($item['body']??null,20,600,'Nội dung');
        if(vynx_reviews_private_text($body))throw new DomainException('Nội dung minh họa có thông tin không nên công khai.');
        $prepared[]=['example_key'=>'vynx-review-example-v1-'.($index+1),'username'=>$username,'rating'=>vynx_reviews_number($item['rating']??null,1,5),'body'=>$body];
    }
    $digest=hash('sha256',json_encode($prepared,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    vynx_reviews_setup_connection($db);
    return $db->transaction(static function($db)use($prepared,$digest,$apply,$backupWriter):array{
        // Lấy danh sách tài khoản được nhập từ bộ dữ liệu đồ án; tuyệt đối không dùng tên trùng để gán cho khách thật.
        $public=defined('VYNX_PUBLIC_PROJECT_MODE')&&VYNX_PUBLIC_PROJECT_MODE===true;
        $key=$public?'presentation_import_manifest':'presentation_seed_manifest';
        $manifest=json_decode($db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',[$key])['value']??'',true,512,JSON_THROW_ON_ERROR);
        $allowed=$public?array_values($manifest['maps']['users']??[]):($manifest['users']??[]);$allowed=array_map('intval',$allowed);
        if(!$allowed)throw new DomainException('Không xác minh được nhóm hồ sơ hư cấu.');
        $rows=[];
        foreach($prepared as $item){
            $user=$db->get_row_safe('SELECT id,name,level,banned FROM users WHERE username=? FOR UPDATE',[$item['username']]);
            if(!$user||!in_array((int)$user['id'],$allowed,true)||!vynx_reviews_customer($user))throw new DomainException('Có tài khoản ngoài nhóm hồ sơ minh họa được phép.');
            $rows[]=['example_key'=>$item['example_key'],'user_id'=>(int)$user['id'],'display_name'=>vynx_reviews_text($user['name'],2,40,'Tên hiển thị'),'rating'=>$item['rating'],'body'=>$item['body']];
        }
        $marker=$db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',['review_examples_seed_v1']);
        if($marker){if(!hash_equals((string)$marker['value'],$digest))throw new DomainException('Đã có bộ minh họa khác; không ghi đè.');return ['created'=>false,'already_seeded'=>true,'examples'=>12];}
        if($db->get_row_safe('SELECT id FROM customer_review_examples LIMIT 1 FOR UPDATE'))throw new DomainException('Bảng đã có dữ liệu khác; cần đối chiếu trước khi thêm.');
        if(!$apply)return ['created'=>false,'already_seeded'=>false,'examples'=>12];
        if(!$backupWriter)throw new DomainException('Cần sao lưu ngoài web root trước khi thêm.');
        $backupWriter(['illustrative'=>true,'table'=>'customer_review_examples','existing_rows'=>[],'planned_user_ids'=>array_column($rows,'user_id')]);
        foreach($rows as $row)if(!$db->insert_safe('customer_review_examples',$row+['created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot save review example');
        if(!$db->query_safe('INSERT INTO options (`key`,value) VALUES (?,?)',['review_examples_seed_v1',$digest]))throw new RuntimeException('Cannot save example marker');
        return ['created'=>true,'already_seeded'=>false,'examples'=>12];
    });
}
