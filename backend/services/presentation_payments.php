<?php
/* VYNX-FEATURE: PRESENTATION_PAYMENTS | Bổ sung chứng từ cho số dư đã seed; không gọi cổng thanh toán, không cộng/trừ ví lần nữa. */
require_once __DIR__.'/presentation_dataset.php';

function vynx_presentation_payment_context($db): array
{
    vynx_presentation_dataset_guard($db);
    $row=$db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',['presentation_seed_manifest']);
    $manifest=json_decode($row['value'] ?? '',true,512,JSON_THROW_ON_ERROR);
    if(($manifest['version'] ?? 0)!==1||count($manifest['users'] ?? [])!==25||count($manifest['orders'] ?? [])!==60)throw new DomainException('Manifest dữ liệu chưa hợp lệ.');
    $users=[];$paid=[];
    foreach($manifest['users'] as $id){
        $user=$db->get_row_safe('SELECT id,username,level,money,total_money,create_date FROM users WHERE id=? FOR UPDATE',[(int)$id]);
        if(!$user||$user['level']!=='user')throw new DomainException('Khách không còn khớp bộ dữ liệu.');
        $users[(int)$id]=$user;
    }
    foreach($manifest['orders'] as $order){
        $invoice=$db->get_row_safe('SELECT id,user_id,amount,status,description,created_at FROM tbl_invoices WHERE id=? AND user_id=? FOR UPDATE',[(int)$order['invoice'],(int)$order['owner']]);
        if(!$invoice||!isset($users[(int)$invoice['user_id']]))throw new DomainException('Hóa đơn không khớp chủ sở hữu.');
        if($invoice['status']==='paid')$paid[]=$invoice;
    }
    return ['users'=>$users,'paid'=>$paid];
}

function vynx_presentation_payment_plan(array $users, array $paid, ?DateTimeImmutable $now=null): array
{
    $now ??= new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh'));
    $events=[];$index=0;
    foreach($users as $id=>$user){
        $orders=array_values(array_filter($paid,static fn($invoice)=>(int)$invoice['user_id']===$id));
        $spent=array_sum(array_map(static fn($invoice)=>(int)$invoice['amount'],$orders));
        $total=(int)$user['total_money'];$money=(int)$user['money'];
        if($total!==5000000||$money<100000||$money+$spent!==$total)throw new DomainException('Ví đã phát sinh giao dịch khác hoặc không khớp hóa đơn; không dựng lại lịch sử.');
        $first=$now->modify('first day of this month')->setTime(8,0)->modify('-2 months -1 day');
        foreach($orders as $invoice){$at=new DateTimeImmutable($invoice['created_at'],$now->getTimezone());if($at> $now)throw new DomainException('Hóa đơn có thời gian trong tương lai.');if($at<=$first)$first=$at->modify('-1 day');}
        $registered=new DateTimeImmutable($user['create_date'],$now->getTimezone());if($registered<$first)$first=$registered->modify('+10 minutes');
        $last=$now->modify('-'.(30+($index%25)*15).' seconds');
        $middle=$now->modify('first day of this month')->setTime(10,0)->modify('-1 month +4 days');
        // Lượt nạp đầu luôn đủ trả mọi đơn, nên dời mốc báo cáo không tạo số dư âm giữa lịch sử.
        $reserve=min(1500000,(int)(floor($money/100000)*50000));$third=(int)(floor($reserve/150000)*50000);$second=$reserve-$third;
        if(min($second,$third)<=0||$first>=$middle||$middle>=$last)throw new DomainException('Không có đủ khoảng thời gian để tạo lịch sử phù hợp.');
        foreach([[$total-$reserve,$first],[$second,$middle],[$third,$last]] as $slot=>[$amount,$time]){
            $key='bank-'.$id.'-'.$slot;$events[]=['key'=>$key,'kind'=>'bank','owner'=>$id,'amount'=>$amount,'time'=>$time->format('Y-m-d H:i:s'),'trans_id'=>'VNX'.str_pad((string)$id,5,'0',STR_PAD_LEFT).str_pad((string)($slot+1),3,'0',STR_PAD_LEFT),'content'=>'Nạp ví qua chuyển khoản ngân hàng · VNX'.$id.'-'.($slot+1)];
        }
        foreach($orders as $invoice)$events[]=['key'=>'invoice-'.$invoice['id'],'kind'=>'payment','owner'=>$id,'amount'=>-(int)$invoice['amount'],'invoice'=>(int)$invoice['id'],'time'=>$invoice['created_at'],'content'=>'Thanh toán hóa đơn #INV-'.$invoice['id'].' · '.$invoice['description']];
        $index++;
    }
    usort($events,static fn($a,$b)=>[$a['time'],$a['kind']==='bank'?0:1,$a['owner'],$a['key']]<=>[$b['time'],$b['kind']==='bank'?0:1,$b['owner'],$b['key']]);
    $balances=array_fill_keys(array_keys($users),0);
    foreach($events as &$event){$owner=$event['owner'];$event['before']=$balances[$owner];$balances[$owner]+=$event['amount'];$event['after']=$balances[$owner];if($event['after']<0)throw new DomainException('Lịch sử dẫn đến số dư âm.');}unset($event);
    foreach($users as $id=>$user)if($balances[$id]!==(int)$user['money'])throw new DomainException('Lịch sử không khớp số dư hiện tại.');
    return $events;
}

function vynx_presentation_payments_seed($db, bool $apply=false, ?callable $backupWriter=null): array
{
    vynx_presentation_dataset_guard($db);
    if($db->get_row_safe('SELECT value FROM options WHERE `key`=?',['presentation_payment_manifest']))return ['created'=>false,'already_seeded'=>true];
    if(!$apply)return ['created'=>false,'bank_receipts'=>75,'wallet_entries'=>117,'wallet_changed'=>false];
    if(!$backupWriter)throw new DomainException('Cần sao lưu dữ liệu trước khi bổ sung.');
    $engines=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','options','tbl_invoices','invoices','log_balance')",[]);
    if(count($engines)!==5)throw new DomainException('Thiếu bảng thanh toán.');
    foreach($engines as $row)if(strtoupper((string)$row['ENGINE'])!=='INNODB')throw new DomainException('Bảng thanh toán phải hỗ trợ transaction.');
    return $db->transaction(static function($db)use($backupWriter):array{
        $context=vynx_presentation_payment_context($db);
        if($db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',['presentation_payment_manifest']))return ['created'=>false,'already_seeded'=>true];
        // Không trộn chứng từ giả với lịch sử đã phát sinh của môi trường này.
        $owners=array_keys($context['users']);$placeholders=implode(',',array_fill(0,count($owners),'?'));
        if((int)$db->get_row_safe("SELECT COUNT(*) n FROM invoices WHERE user_id IN ($placeholders)",$owners)['n']!==0||(int)$db->get_row_safe("SELECT COUNT(*) n FROM log_balance WHERE user_id IN ($placeholders)",$owners)['n']!==0)throw new DomainException('Các khách này đã có lịch sử ví/nạp khác; cần đối chiếu thay vì ghi đè.');
        if(count($context['paid'])!==42)throw new DomainException('Số đơn đã thanh toán đã thay đổi; cần rà lại trước khi bổ sung.');
        $events=vynx_presentation_payment_plan($context['users'],$context['paid']);
        $backupWriter(['database'=>database,'fictional_data'=>true,'users'=>array_values($context['users']),'paid_invoices'=>$context['paid'],'bank_before'=>[],'wallet_history_before'=>[]]);
        $manifest=['version'=>1,'events'=>[],'users'=>array_keys($context['users']),'created_at'=>date('c')];$bankCount=0;
        foreach($events as $event){
            if($event['kind']==='bank'){
                if(!$db->insert_safe('invoices',['user_id'=>$event['owner'],'trans_id'=>$event['trans_id'],'payment_method'=>'Chuyển khoản ngân hàng','description'=>$event['content'],'amount'=>$event['amount'],'create_time'=>strtotime($event['time'])]))throw new RuntimeException('Cannot add bank history');
                $event['receipt_id']=(int)$db->get_id_insert();$bankCount++;
            }
            if(!$db->insert_safe('log_balance',['money_before'=>$event['before'],'money_change'=>$event['amount'],'money_after'=>$event['after'],'time'=>$event['time'],'content'=>$event['content'],'user_id'=>$event['owner']]))throw new RuntimeException('Cannot add wallet history');
            $event['ledger_id']=(int)$db->get_id_insert();$manifest['events'][]=$event;
        }
        if(!$db->insert_safe('options',['`key`'=>'presentation_payment_manifest','value'=>json_encode($manifest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]))throw new RuntimeException('Cannot save payment marker');
        return ['created'=>true,'bank_receipts'=>$bankCount,'wallet_entries'=>count($events),'bank_total'=>array_sum(array_column(array_filter($events,static fn($event)=>$event['kind']==='bank'),'amount')),'wallet_changed'=>false];
    });
}

// Gọi trong transaction làm mới kỳ báo cáo hiện có; sai/chỉnh tay lịch sử thì rollback cả việc dời ngày hóa đơn.
function vynx_presentation_payments_refresh($db): void
{
    $row=$db->get_row_safe('SELECT id,value FROM options WHERE `key`=? FOR UPDATE',['presentation_payment_manifest']);
    if(!$row)return;
    $manifest=json_decode($row['value'],true,512,JSON_THROW_ON_ERROR);
    if(($manifest['version'] ?? 0)!==1||count($manifest['events'] ?? [])!==117)throw new DomainException('Manifest thanh toán không hợp lệ.');
    $context=vynx_presentation_payment_context($db);
    $owners=array_keys($context['users']);$placeholders=implode(',',array_fill(0,count($owners),'?'));
    if((int)$db->get_row_safe("SELECT COUNT(*) n FROM invoices WHERE user_id IN ($placeholders)",$owners)['n']!==75||(int)$db->get_row_safe("SELECT COUNT(*) n FROM log_balance WHERE user_id IN ($placeholders)",$owners)['n']!==117)throw new DomainException('Có giao dịch mới ngoài bộ dữ liệu; không tự dời lịch sử thanh toán.');
    $old=[];
    foreach($manifest['events'] as $event){
        $ledger=$db->get_row_safe('SELECT * FROM log_balance WHERE id=? FOR UPDATE',[(int)$event['ledger_id']]);
        if(!$ledger||(int)$ledger['user_id']!==$event['owner']||(int)$ledger['money_before']!==$event['before']||(int)$ledger['money_after']!==$event['after']||(int)$ledger['money_change']!==$event['amount']||$ledger['time']!==$event['time']||$ledger['content']!==$event['content'])throw new DomainException('Lịch sử ví đã bị chỉnh sửa; không tự ghi đè.');
        if($event['kind']==='bank'){
            $receipt=$db->get_row_safe('SELECT * FROM invoices WHERE id=? FOR UPDATE',[(int)$event['receipt_id']]);
            if(!$receipt||(int)$receipt['user_id']!==$event['owner']||(int)$receipt['amount']!==$event['amount']||$receipt['trans_id']!==$event['trans_id']||(int)$receipt['create_time']!==strtotime($event['time']))throw new DomainException('Chứng từ nạp đã thay đổi; không tự ghi đè.');
        }
        $old[$event['key']]=$event;
    }
    $updated=[];
    foreach(vynx_presentation_payment_plan($context['users'],$context['paid']) as $event){
        $original=$old[$event['key']] ?? null;
        if(!$original||$event['amount']!==$original['amount'])throw new DomainException('Nội dung thanh toán không còn khớp.');
        $event['ledger_id']=$original['ledger_id'];
        $db->update_safe('log_balance',['money_before'=>$event['before'],'money_after'=>$event['after'],'time'=>$event['time']],'id=? AND user_id=?',[$event['ledger_id'],$event['owner']]);
        if($event['kind']==='bank'){$event['receipt_id']=$original['receipt_id'];$db->update_safe('invoices',['create_time'=>strtotime($event['time'])],'id=? AND user_id=?',[$event['receipt_id'],$event['owner']]);}
        $updated[]=$event;
    }
    $manifest['events']=$updated;$manifest['refreshed_at']=date('c');$db->update_safe('options',['value'=>json_encode($manifest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)],'id=?',[(int)$row['id']]);
}
