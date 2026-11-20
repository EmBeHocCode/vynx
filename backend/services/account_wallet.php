<?php
// VYNX-FEATURE: ADMIN_WALLET | Số dư, biên nhận tiền vào, tổng tích lũy và sổ biến động lưu cùng transaction.
require_once __DIR__.'/admin_permissions.php';
function vynx_admin_wallet_adjust($db,array $actor,int $userId,string $direction,array $input):array
{
    if(!vynx_admin_can($actor,'finance.write'))throw new DomainException('Bạn không có quyền điều chỉnh số dư.');
    $amount=$input['amount']??null;$reason=$input['reason']??null;$key=$input['wallet_operation_key']??null;$wallet=$direction==='credit'?($input['wallet']??'1'):'1';
    if(!is_string($amount)||!preg_match('/^[0-9]{1,10}$/D',$amount)||(int)$amount<1||(int)$amount>2147483647)throw new DomainException('Số tiền cần là số nguyên dương hợp lệ.');
    if(!in_array($direction,['credit','debit'],true)||!in_array($wallet,['1','2'],true)||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Mã thao tác số dư không hợp lệ. Vui lòng tải lại trang.');
    if(!is_string($reason)||!mb_check_encoding($reason,'UTF-8')||mb_strlen(trim($reason))<3||mb_strlen($reason)>300||strip_tags($reason)!==$reason||preg_match('/[\x00-\x1F\x7F]/',$reason))throw new DomainException('Nhập lý do từ 3 đến 300 ký tự, không dùng mã HTML.');
    $amount=(int)$amount;$reason=trim($reason);$wallet=(int)$wallet;$operation=hash('sha256',(int)$actor['id'].':'.$userId.':'.$direction.':'.$key);
    $engines=$db->get_list_safe("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','log_balance','invoices','admin_wallet_adjustments')",[]);
    if(count($engines)!==4)throw new DomainException('Chưa có đủ dữ liệu ghi nhận điều chỉnh số dư.');
    foreach($engines as $engine)if(strtoupper($engine['ENGINE'])!=='INNODB')throw new DomainException('Các bảng thanh toán cần hỗ trợ transaction.');
    return $db->transaction(static function($db)use($actor,$userId,$direction,$amount,$reason,$wallet,$operation):array{
        $moderator=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$moderator||!vynx_admin_can($moderator,'finance.write'))throw new DomainException('Quyền điều chỉnh số dư đã thay đổi.');
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[$userId]);
        if(!$owner||vynx_admin_role($owner)==='ai_bot')throw new DomainException('Tài khoản không sử dụng ví thanh toán.');
        $old=$db->get_row_safe('SELECT * FROM admin_wallet_adjustments WHERE operation_key=?',[$operation]);
        if($old){
            if((int)$old['amount']!==$amount||$old['reason']!==$reason||(int)$old['wallet_type']!==$wallet)throw new DomainException('Mã thao tác đã được dùng cho nội dung khác.');
            return ['duplicate'=>true,'receipt_id'=>$old['receipt_id']];
        }
        $before=(int)$owner['money'];$change=$direction==='credit'?$amount:-$amount;$after=$before+$change;
        if($after<0||$after>2147483647||($direction==='credit'&&((int)$owner['total_money']+$amount>2147483647||($wallet===2&&(int)$owner['wallet']+$amount>2147483647))))throw new DomainException('Số dư không đủ hoặc vượt giới hạn hệ thống.');
        $changes=['money'=>$after];
        if($direction==='credit'){$changes['total_money']=(int)$owner['total_money']+$amount;if($wallet===2)$changes['wallet']=(int)$owner['wallet']+$amount;}
        if(!$db->update_safe('users',$changes,'id=?',[$userId]))throw new RuntimeException('Cannot adjust account wallet');
        $description=($direction==='credit'?'Cộng':'Trừ').' số dư bởi quản trị #'.(int)$moderator['id'].': '.$reason;
        if(!$db->insert_safe('log_balance',['user_id'=>$userId,'money_before'=>$before,'money_change'=>$change,'money_after'=>$after,'time'=>date('Y-m-d H:i:s'),'content'=>$description]))throw new RuntimeException('Cannot record admin wallet movement');
        $receipt=null;
        if($direction==='credit'){
            // Đây là ghi nhận số dư do quản trị, không được gắn nhãn là giao dịch ngân hàng đã xác minh.
            if(!$db->insert_safe('invoices',['user_id'=>$userId,'trans_id'=>'ADMIN-'.substr($operation,0,32),'payment_method'=>$wallet===2?'admin_advance':'admin_credit','description'=>$description,'amount'=>$amount,'create_time'=>time()]))throw new RuntimeException('Cannot record admin credit receipt');
            $receipt=(int)$db->get_id_insert();
        }
        if(!$db->insert_safe('admin_wallet_adjustments',['operation_key'=>$operation,'actor_id'=>(int)$moderator['id'],'user_id'=>$userId,'direction'=>$direction,'wallet_type'=>$wallet,'amount'=>$amount,'reason'=>$reason,'receipt_id'=>$receipt,'created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot record admin wallet audit');
        return ['duplicate'=>false,'receipt_id'=>$receipt];
    });
}
