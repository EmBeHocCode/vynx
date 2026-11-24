<?php
// VYNX-FEATURE: COMMERCE_MONITOR | Chỉ đếm trạng thái, không trả hồ sơ, credential hoặc payload ngân hàng.
require_once __DIR__.'/commerce_reconciliation.php';
function vynx_commerce_monitor($db): array {
    $preorders=function_exists('vynx_preorder_ready')&&vynx_preorder_ready($db);
    $reconciliation=vynx_reconciliation_ready($db);
    $worker=$db->get_row_safe("SELECT status,last_success_at FROM commerce_worker_heartbeats WHERE worker_name='commerce'");
    $scan=$db->get_row_safe("SELECT status,last_success_at FROM commerce_worker_heartbeats WHERE worker_name='commerce-reconciliation'");
    return [
        'new_wallet_enabled'=>vynx_payment_new_enabled($db,'wallet'),
        'new_qr_enabled'=>vynx_payment_new_enabled($db,'sepay'),
        'sepay_receiving'=>vynx_payment_receiving($db),
        'worker_stale'=>!$worker||$worker['status']!=='ok'||strtotime($worker['last_success_at']??'')<time()-120,
        'reconciliation_ready'=>$reconciliation,
        'reconciliation_stale'=>!$scan||$scan['status']!=='ok'||strtotime($scan['last_success_at']??'')<time()-1800,
        'reconciliation_missing'=>$reconciliation?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_reconciliation_observations WHERE status='missing'")['n']:0,
        'reconciliation_review'=>$reconciliation?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_reconciliation_observations WHERE status IN ('possible_match','conflict')")['n']:0,
        'preorders_waiting'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders WHERE status='waiting_stock'")['n']:0,
        'preorders_overdue'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders WHERE status IN ('waiting_stock','ready') AND eta<NOW()")['n']:0,
        'deposit_refunds_pending'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorder_refunds WHERE status='requested'")['n']:0,
        'paid_unfulfilled'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_orders WHERE payment_status='paid' AND fulfillment_status NOT IN ('completed','refunded')")['n'],
        'paid_over_2_minutes'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_orders o JOIN commerce_payments p ON p.settled_order_id=o.id WHERE o.payment_status='paid' AND o.fulfillment_status NOT IN ('completed','refunded') AND p.paid_at<DATE_SUB(NOW(),INTERVAL 2 MINUTE)")['n'],
        'payment_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_payment_events WHERE status='review'")['n'],
        'payment_payload_conflicts'=>(int)$db->get_row_safe("SELECT COUNT(DISTINCT event_id) n FROM commerce_payment_audit WHERE action='payload_conflict'")['n'],
        'fulfillment_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_fulfillments WHERE status IN ('review','blocked','rejected')")['n'],
        'refund_pending'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_refund_requests WHERE status='requested'")['n'],
        'inbox_pending'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_payment_events WHERE status='received'")['n'],
        'inbox_over_2_minutes'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_payment_events WHERE status='received' AND created_at<DATE_SUB(NOW(),INTERVAL 2 MINUTE)")['n'],
        'effects_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_effect_outbox WHERE status='review'")['n'],
        'workers'=>$db->get_list_safe('SELECT worker_name,status,last_seen_at,last_success_at FROM commerce_worker_heartbeats'),
    ];
}
function vynx_commerce_heartbeat($db,string $status,array $summary): void {
    $db->transaction(fn()=>$db->query_safe("INSERT INTO commerce_worker_heartbeats(worker_name,status,last_seen_at,last_success_at,summary_json) VALUES('commerce',?,NOW(),IF(?='ok',NOW(),NULL),?) ON DUPLICATE KEY UPDATE status=VALUES(status),last_seen_at=NOW(),last_success_at=IF(VALUES(status)='ok',NOW(),last_success_at),summary_json=VALUES(summary_json)",[$status,$status,vynx_commerce_json($summary)]));
}
