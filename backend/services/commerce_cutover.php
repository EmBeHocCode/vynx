<?php
// VYNX-FEATURE: BANK_CUTOVER | Chốt một nguồn ghi sổ sau khi vận hành đã dừng cron và đối soát ranh giới.
require_once __DIR__.'/commerce_fulfillment.php';
function vynx_commerce_set_option($db,string $key,string $value): void {
    // options của Vynx không có UNIQUE(key). Không dùng ON DUPLICATE KEY UPDATE ở bảng này.
    $rows=$db->get_list_safe('SELECT id FROM options WHERE `key`=? FOR UPDATE',[$key]);
    if(count($rows)>1)throw new RuntimeException('Duplicate critical option');
    if($rows)$db->query_safe('UPDATE options SET value=? WHERE id=?',[$value,$rows[0]['id']]);else $db->query_safe('INSERT INTO options (`key`,value) VALUES(?,?)',[$key,$value]);
}
function vynx_commerce_claim_bank($db,int $id,string $cutover,string $evidence): array {
    if(!vynx_commerce_fulfillment_ready($db))throw new RuntimeException('Go-live schema required');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$cutover);
    if(!$date||$date->format('Y-m-d H:i:s')!==$cutover||$date->getTimestamp()>time()||mb_strlen(trim($evidence))<20||mb_strlen($evidence)>200)throw new VynxCommerceException('Cần mốc cutover đã qua và biên bản dừng cron/đối soát từ 20 đến 200 ký tự.',400);
    $bank=$db->get_row_safe('SELECT id,accountNumber FROM bank WHERE id=? AND status=1',[$id]);if(!$bank)throw new VynxCommerceException('Không có ngân hàng nhận đang bật.',409);
    $account=trim((string)$bank['accountNumber']);$lock='commerce-bank:'.substr(hash('sha256',$account),0,40);
    if((int)$db->get_row_safe('SELECT GET_LOCK(?,5) acquired',[$lock])['acquired']!==1)throw new VynxCommerceException('Cron/worker còn giữ khóa ngân hàng, chưa thể cutover.',409);
    try{return $db->transaction(function()use($db,$bank,$account,$cutover,$evidence){
        if($db->site('commerce_phase2_enabled')==='1'||$db->site('commerce_sepay_enabled')==='1')throw new VynxCommerceException('Tắt tiếp nhận Commerce trước khi chốt ownership.',409);
        $hash=hash('sha256',$account);$old=$db->get_row_safe('SELECT * FROM commerce_bank_ownership WHERE account_hash=? FOR UPDATE',[$hash]);
        if($old){if($old['source']==='sepay'&&$old['cutover_at']===$cutover)return ['source'=>'sepay','replay'=>true];throw new VynxCommerceException('Đã có ownership khác; không tự chuyển ngược hoặc thay ranh giới.',409);}
        $db->query_safe("INSERT INTO commerce_bank_ownership(bank_id,account_hash,source,cutover_at,evidence,updated_at) VALUES(?,?,'sepay',?,?,NOW())",[$bank['id'],$hash,$cutover,trim($evidence)]);
        vynx_commerce_set_option($db,'commerce_sepay_bank_id',(string)$bank['id']);vynx_commerce_set_option($db,'commerce_sepay_cutover_at',$cutover);vynx_commerce_set_option($db,'commerce_require_bank_ownership','1');
        return ['source'=>'sepay','replay'=>false];
    });}finally{$db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$lock]);}
}
