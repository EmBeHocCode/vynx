<?php
require_once __DIR__.'/sales_report.php';

function vynx_finance_dashboard_report($db,array $actor,$month,?int $now=null):array
{
    if(!vynx_admin_can($actor,'finance.view'))return ['available'=>false,'reason'=>'permission'];
    try{$period=vynx_sales_month($month);}catch(InvalidArgumentException $error){return ['available'=>false,'reason'=>'month'];}
    try{
        $tables=array_column($db->get_list_safe("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','invoices','commerce_orders','commerce_payments','commerce_preorder_payments','commerce_refund_requests','commerce_preorder_refunds')"),'TABLE_NAME');
        if(array_diff(['users','invoices','commerce_orders','commerce_payments'],$tables))return ['available'=>false,'reason'=>'schema'];
        $now??=time();if($now<=0)throw new InvalidArgumentException('Invalid report clock');
        $clock=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
        $today=$clock->setTime(0,0);$asOf=$clock->format('Y-m-d H:i:s');
        // A consistent read snapshot, never a settlement, invoice insert or wallet update.
        $db->query('SET TRANSACTION READ ONLY');
        return $db->transaction(static function($db)use($period,$now,$clock,$today,$asOf,$tables):array{
            $aggregate=static function(string $sql,array $params=[])use($db):array{
                $r=$db->get_row_safe($sql,$params);
                return ['count'=>vynx_sales_integer($r['count']??null),'amount'=>vynx_sales_integer($r['amount']??null)];
            };
            $flows=[];
            foreach(['all'=>null,'month'=>[$period['start'],$period['end']],'today'=>[$today->format('Y-m-d H:i:s'),$today->modify('+1 day')->format('Y-m-d H:i:s')]] as $key=>$range){
                $wallet=$aggregate('SELECT COUNT(*) count,CAST(COALESCE(SUM(amount),0) AS DECIMAL(18,0)) amount FROM invoices'.($range?' WHERE create_time>=? AND create_time<?':''),$range?array_map(static fn($d)=>(new DateTimeImmutable($d,new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp(),$range):[]);
                $payments=['wallet'=>['count'=>0,'amount'=>0],'sepay'=>['count'=>0,'amount'=>0]];
                foreach($db->get_list_safe("SELECT method,COUNT(*) count,COALESCE(SUM(amount),0) amount FROM commerce_payments WHERE status='succeeded'".($range?' AND paid_at>=? AND paid_at<?':'').' GROUP BY method',$range??[]) as $p){
                    if(!isset($payments[$p['method']]))throw new RuntimeException('Unknown settled payment method');
                    $payments[$p['method']]=['count'=>vynx_sales_integer($p['count']),'amount'=>vynx_sales_integer($p['amount'])];
                }
                $flows[$key]=['funding'=>$wallet,'direct_qr'=>$payments['sepay'],'wallet_spend'=>$payments['wallet'],
                    'incoming'=>['count'=>$wallet['count']+$payments['sepay']['count'],'amount'=>$wallet['amount']+$payments['sepay']['amount']]];
                vynx_sales_integer((string)$flows[$key]['incoming']['amount']);
            }
            $orders=array_fill_keys(['total','paid','partial','unpaid','expired','review','cancelled','refunded'],0);
            $state="CASE WHEN fulfillment_status='refunded' THEN 'refunded' WHEN order_status='cancelled' THEN 'cancelled' WHEN payment_status='review' OR EXISTS(SELECT 1 FROM commerce_payments p WHERE p.order_id=o.id AND p.status='review') THEN 'review' WHEN payment_status='paid' THEN 'paid' WHEN payment_status='partial' THEN 'partial' WHEN expires_at<=? THEN 'expired' WHEN payment_status='unpaid' THEN 'unpaid' ELSE 'review' END";
            foreach($db->get_list_safe("SELECT $state state,COUNT(*) count FROM commerce_orders o WHERE created_at>=? AND created_at<? GROUP BY state",[$asOf,$period['start'],$period['end']]) as $row){
                if(!array_key_exists($row['state'],$orders))throw new RuntimeException('Unknown order state');
                $orders[$row['state']]=vynx_sales_integer($row['count']);$orders['total']+=$orders[$row['state']];
            }
            $deposit=null;
            if(in_array('commerce_preorder_payments',$tables,true))$deposit=$aggregate("SELECT COUNT(*) count,COALESCE(SUM(p.amount),0) amount FROM commerce_payments p JOIN commerce_preorder_payments s ON s.payment_id=p.id WHERE p.status='succeeded' AND s.stage='deposit' AND p.paid_at>=? AND p.paid_at<?",[$period['start'],$period['end']]);
            $refunds=['wallet'=>['count'=>0,'amount'=>0],'sepay'=>['count'=>0,'amount'=>0]];$refundsReady=true;
            foreach(['commerce_refund_requests','commerce_preorder_refunds'] as $table){
                if(!in_array($table,$tables,true)){$refundsReady=false;continue;}
                foreach($db->get_list_safe("SELECT method,COUNT(*) count,COALESCE(SUM(amount),0) amount FROM `$table` WHERE status='resolved' AND resolved_at>=? AND resolved_at<? GROUP BY method",[$period['start'],$period['end']]) as $r){
                    if(!isset($refunds[$r['method']]))throw new RuntimeException('Unknown refund method');
                    $refunds[$r['method']]['count']+=vynx_sales_integer($r['count']);$refunds[$r['method']]['amount']+=vynx_sales_integer($r['amount']);
                }
            }
            $recent=$db->get_list_safe("SELECT * FROM (
                SELECT CONCAT('funding-',i.id) row_key,i.user_id,u.username,u.name,'funding' kind,i.payment_method method,i.trans_id reference,NULL public_id,i.amount,FROM_UNIXTIME(i.create_time) occurred_at FROM invoices i JOIN users u ON u.id=i.user_id
                UNION ALL
                SELECT CONCAT('payment-',p.id),p.user_id,u.username,u.name,'order_qr','sepay',p.reference,o.public_id,p.amount,p.paid_at FROM commerce_payments p JOIN commerce_orders o ON o.id=p.order_id JOIN users u ON u.id=p.user_id WHERE p.method='sepay' AND p.status='succeeded'
            ) movements ORDER BY occurred_at DESC,row_key DESC LIMIT 10");
            $recentOrders=$db->get_list_safe("SELECT o.public_id,o.total,o.order_status,o.payment_status,o.fulfillment_status,o.created_at,u.username,u.name,COALESCE((SELECT SUM(p.amount) FROM commerce_payments p WHERE p.order_id=o.id AND p.status='succeeded'),0) received FROM commerce_orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC,o.id DESC LIMIT 10");
            $walletTotal=vynx_sales_integer($db->get_row_safe("SELECT CAST(COALESCE(SUM(money),0) AS DECIMAL(18,0)) amount FROM users WHERE COALESCE(level,'user') NOT IN ('admin','sp_admin','staff','ai_bot')")['amount']??null);
            return ['available'=>true,'period'=>$period,'current_month'=>$clock->format('Y-m'),'flows'=>$flows,'orders'=>$orders,'deposit'=>$deposit,'refunds'=>$refundsReady?$refunds:null,'wallet_total'=>$walletTotal,'recent'=>$recent,'recent_orders'=>$recentOrders,'at'=>$now];
        });
    }catch(Throwable $error){error_log('Finance dashboard report unavailable: '.get_class($error));return ['available'=>false,'reason'=>'query'];}
}
