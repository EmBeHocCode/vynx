<?php
// VYNX-FEATURE: COMMERCE_MONITOR | Chỉ đếm trạng thái, không trả hồ sơ, credential hoặc payload ngân hàng.
function vynx_commerce_monitor($db): array {
    $preorders=function_exists('vynx_preorder_ready')&&vynx_preorder_ready($db);
    return [
        'preorders_waiting'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders WHERE status='waiting_stock'")['n']:0,
        'preorders_overdue'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders WHERE status IN ('waiting_stock','ready') AND eta<NOW()")['n']:0,
        'deposit_refunds_pending'=>$preorders?(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorder_refunds WHERE status='requested'")['n']:0,
        'paid_unfulfilled'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_orders WHERE payment_status='paid' AND fulfillment_status NOT IN ('completed','refunded')")['n'],
        'paid_over_2_minutes'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_orders o JOIN commerce_payments p ON p.settled_order_id=o.id WHERE o.payment_status='paid' AND o.fulfillment_status NOT IN ('completed','refunded') AND p.paid_at<DATE_SUB(NOW(),INTERVAL 2 MINUTE)")['n'],
        'payment_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_payment_events WHERE status='review'")['n'],
        'fulfillment_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_fulfillments WHERE status IN ('review','blocked','rejected')")['n'],
        'refund_pending'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_refund_requests WHERE status='requested'")['n'],
        'inbox_pending'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_payment_events WHERE status='received'")['n'],
        'effects_review'=>(int)$db->get_row_safe("SELECT COUNT(*) n FROM commerce_effect_outbox WHERE status='review'")['n'],
        'workers'=>$db->get_list_safe('SELECT worker_name,status,last_seen_at,last_success_at FROM commerce_worker_heartbeats'),
    ];
}
function vynx_commerce_heartbeat($db,string $status,array $summary): void {
    $db->transaction(fn()=>$db->query_safe("INSERT INTO commerce_worker_heartbeats(worker_name,status,last_seen_at,last_success_at,summary_json) VALUES('commerce',?,NOW(),IF(?='ok',NOW(),NULL),?) ON DUPLICATE KEY UPDATE status=VALUES(status),last_seen_at=NOW(),last_success_at=IF(VALUES(status)='ok',NOW(),last_success_at),summary_json=VALUES(summary_json)",[$status,$status,vynx_commerce_json($summary)]));
}
