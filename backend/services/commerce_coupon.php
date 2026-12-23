<?php
require_once __DIR__.'/vps_checkout.php';

function vynx_commerce_coupon_code(array $input): string
{
    $code = array_key_exists('coupon', $input) ? $input['coupon'] : '';
    if (!is_string($code) || strlen($code) > 64 || preg_match('/[\x00-\x1F\x7F]/', $code)) {
        throw new VynxCommerceException('Mã giảm giá không hợp lệ.', 400);
    }
    return trim($code);
}

// Direct purchase and preorder each price one configuration. Keep gross amounts
// in the immutable snapshot, but fulfill/refund only the net VND for each unit.
function vynx_commerce_discount($db, int $uid, array $body, string $code): array
{
    if ($code === '') return $body;
    if (count($body['items']) !== 1 || $body['total'] < 1) {
        throw new VynxCommerceException('Chưa có giá hợp lệ để áp dụng mã.', 409);
    }
    try {
        $coupon = vynx_vps_coupon_quote($db, $uid, $code, $body['total']);
    } catch (VpsCheckoutException $e) {
        throw new VynxCommerceException($e->getMessage(), 409);
    }
    $line = $body['items'][0];
    $qty = $line['quantity'];
    $net = $coupon['total'];
    if ($coupon['discount'] <= 0 || $net < $qty) {
        throw new VynxCommerceException('Số tiền sau giảm không hợp lệ.', 409);
    }
    // The fulfillment service requires unit_price * quantity == line_total.
    // At most two groups, differing by 1 VND; the coupon belongs to the first only.
    $unit = intdiv($net, $qty);
    $extra = $net % $qty;
    $body['items'][0] = array_replace($line, [
        'coupon'=>$coupon, 'quantity'=>$qty-$extra, 'unit_price'=>$unit, 'line_total'=>$unit*($qty-$extra)
    ]);
    if ($extra) {
        $body['items'][] = array_replace($line, [
            'quantity'=>$extra, 'unit_price'=>$unit+1, 'line_total'=>($unit+1)*$extra
        ]);
    }
    $body['total'] = $net;
    $body['hash'] = hash('sha256', vynx_commerce_json([$body['hash'], $body['items'], $net]));
    return $body;
}

// Caller owns the order transaction. A stale quote rolls the entire order back.
function vynx_commerce_coupon_hold($db, int $uid, string $publicId, array $snapshot): void
{
    if (!isset($snapshot['coupon'])) return;
    try {
        vynx_coupon_reserve($db, $uid, 'commerce:'.$publicId, $snapshot['coupon']);
    } catch (VpsCheckoutException $e) {
        throw new VynxCommerceException($e->getMessage(), 409);
    }
}

// The order row must be locked first, just as in wallet and SePay settlement.
function vynx_commerce_coupon_release($db, array $order): bool
{
    if ($order['payment_status'] !== 'unpaid' || $order['fulfillment_status'] !== 'not_started'
        || (!in_array($order['order_status'], ['cancelled','expired'], true) && strtotime($order['expires_at']) > time())) {
        return false;
    }
    $item = $db->get_row_safe('SELECT snapshot_json FROM commerce_order_items WHERE order_id=? ORDER BY id LIMIT 1', [$order['id']]);
    $coupon = json_decode($item['snapshot_json'] ?? '{}', true, 32, JSON_THROW_ON_ERROR)['coupon'] ?? null;
    if (!$coupon) return false;
    if ($db->get_row_safe("SELECT id FROM commerce_payments WHERE order_id=? AND status IN ('succeeded','review') LIMIT 1 FOR UPDATE", [$order['id']])) return false;
    $cid = (int)$coupon['id'];
    $db->get_row_safe('SELECT id FROM tbl_coupons WHERE id=? FOR UPDATE', [$cid]);
    $args = ['commerce:'.$order['public_id'], (int)$order['user_id'], $cid];
    $usage = $db->get_row_safe('SELECT id FROM tbl_coupon_used WHERE trans_id=? AND user_id=? AND coupon_id=? FOR UPDATE', $args);
    if (!$usage) return false;
    if (!$db->query_safe('DELETE FROM tbl_coupon_used WHERE trans_id=? AND user_id=? AND coupon_id=? AND id=?', [...$args, (int)$usage['id']])
        || !$db->query_safe('UPDATE tbl_coupons SET used=used-1 WHERE id=? AND used>0', [$cid])) {
        throw new RuntimeException('Coupon release failed');
    }
    $db->insert_safe('commerce_order_events', ['order_id'=>$order['id'], 'actor_id'=>0,
        'event_type'=>'coupon_released', 'note'=>'Đã trả lượt mã giảm giá cho đơn chưa thanh toán.', 'created_at'=>date('Y-m-d H:i:s')]);
    return true;
}

function vynx_commerce_coupon_expire($db): int
{
    $rows = $db->get_list_safe("SELECT o.id FROM commerce_orders o
        JOIN tbl_coupon_used u ON u.trans_id=BINARY CONCAT('commerce:',o.public_id) AND u.user_id=o.user_id
        WHERE o.payment_status='unpaid' AND o.fulfillment_status='not_started'
        AND o.order_status IN ('pending','confirmed','expired','cancelled') AND o.expires_at<=?
        AND NOT EXISTS (SELECT 1 FROM commerce_payments p WHERE p.order_id=o.id AND p.status IN ('succeeded','review'))
        ORDER BY o.expires_at,o.id LIMIT 20", [date('Y-m-d H:i:s')]);
    $released = 0;
    foreach ($rows as $row) {
        $released += (int)$db->transaction(function () use ($db, $row) {
            $order = $db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE', [$row['id']]);
            if (!$order || !vynx_commerce_coupon_release($db, $order)) return false;
            if (in_array($order['order_status'], ['pending','confirmed'], true)) {
                $db->query_safe("UPDATE commerce_orders SET order_status='expired',revision=revision+1 WHERE id=?", [$order['id']]);
            }
            return true;
        });
    }
    return $released;
}
