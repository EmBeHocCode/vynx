<?php
/*
 * VYNX-FEATURE: COUPONS | Coupon VPS và khuyến mại
 */

/* VYNX-FEATURE: COUPONS
 * Kiểm tra giá trị đơn, phần trăm giảm và lượt sử dụng để báo giá coupon phía server.
 */
function vynx_vps_coupon_quote($db, int $userId, string $code, int $subtotal, bool $checkAvailable = true, bool $lock = false): array
{
    $code = trim($code);
    if ($code === '') return ['code' => '', 'subtotal' => $subtotal, 'discount' => 0, 'total' => $subtotal];
    if (strlen($code) > 64) throw new VpsCheckoutException('Mã giảm giá không hợp lệ.');
    // VYNX-FEATURE: COUPONS | Mã phải khớp duy nhất một dòng; báo lỗi cả trường hợp dữ liệu trùng, không tùy tiện lấy dòng đầu.
    $rows = $db->get_list_safe('SELECT * FROM tbl_coupons WHERE code = ? LIMIT 2' . ($lock ? ' FOR UPDATE' : ''), [$code]);
    if (count($rows) !== 1) throw new VpsCheckoutException('Mã giảm giá không tồn tại hoặc bị trùng.');
    $coupon = $rows[0];
    if ((float)$coupon['discount'] <= 0 || (float)$coupon['discount'] >= 100
        || $subtotal < (int)$coupon['min'] || $subtotal > (int)$coupon['max']) {
        throw new VpsCheckoutException('Mã giảm giá không áp dụng cho giá trị đơn này (mức giảm phải dưới 100%).');
    }
    // Older installations have only a usage limit. A configured deadline also applies at reservation.
    if (isset($coupon['expires_at']) && strtotime($coupon['expires_at']) <= time()) {
        throw new VpsCheckoutException('Mã giảm giá đã hết hạn.');
    }
    if ($checkAvailable && ((int)$coupon['used'] >= (int)$coupon['amount']
        || $db->get_row_safe('SELECT id FROM tbl_coupon_used WHERE coupon_id = ? AND user_id = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''), [(int)$coupon['id'], $userId]))) {
        throw new VpsCheckoutException('Mã giảm giá đã hết lượt hoặc tài khoản đã sử dụng.');
    }
    // [Giá sau giảm] subtotal là tổng trước mã; discount trong DB là phần trăm, discount ở kết quả là số tiền đã giảm.
    // Báo giá chưa giữ lượt sử dụng; bước reserve phải khóa và kiểm lại khi thật sự giữ tiền.
    // Round the discount down in whole VND, without a spurious extra dong from floating-point ceil.
    $rate = (int)round((float)$coupon['discount'] * 1000000);
    if ($subtotal <= 0 || $subtotal > 2147483647 || $rate <= 0 || $rate >= 100000000) {
        throw new VpsCheckoutException('Giá trị đơn hoặc mức giảm không hợp lệ.');
    }
    $total = vps_checkout_amount($subtotal - intdiv($subtotal * $rate, 100000000));
    return ['id' => (int)$coupon['id'], 'code' => $coupon['code'], 'subtotal' => $subtotal,
        'percent' => (float)$coupon['discount'], 'discount' => $subtotal - $total, 'total' => $total];
}

// Chỉ gọi trong cùng transaction giữ tiền ví, không gọi khi khách mới xin báo giá.
/* VYNX-FEATURE: COUPONS
 * Giữ lượt dùng theo checkout để tránh áp dụng quá giới hạn khi có yêu cầu cạnh tranh.
 */
function vynx_vps_coupon_reserve($db, int $userId, string $key, array $quote): void
{
    vynx_coupon_reserve($db, $userId, 'vps:' . $key, $quote);
}

function vynx_coupon_reserve($db, int $userId, string $transactionId, array $quote): void
{
    if (empty($quote['id'])) return;
    foreach (['tbl_coupons', 'tbl_coupon_used'] as $table) {
        $row = $db->get_row_safe('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
        if (strtoupper((string)($row['ENGINE'] ?? '')) !== 'INNODB') throw new VpsCheckoutException('Mã giảm giá chưa sẵn sàng. Chưa trừ tiền.');
    }
    $coupon = $db->get_row_safe('SELECT * FROM tbl_coupons WHERE id = ? FOR UPDATE', [$quote['id']]);
    // VYNX-FEATURE: COUPONS | Khi giữ ví, khóa coupon và báo giá lại; quote đã thay đổi phải áp lại, không dùng giá cũ để thu tiền.
    $fresh = vynx_vps_coupon_quote($db, $userId, $quote['code'], $quote['subtotal'], true, true);
    if (!$coupon || $fresh !== $quote) throw new VpsCheckoutException('Mã giảm giá đã thay đổi. Vui lòng áp lại mã.');
    if (!$db->query_safe('UPDATE tbl_coupons SET used = used + 1 WHERE id = ? AND used < amount', [$quote['id']])
        || !$db->insert_safe('tbl_coupon_used', ['coupon_id' => $quote['id'], 'user_id' => $userId,
            'trans_id' => $transactionId, 'createdate' => date('Y-m-d H:i:s')])) {
        throw new RuntimeException('Cannot reserve coupon');
    }
}

// VYNX-FEATURE: COUPONS | Hoàn checkout thì trả lượt theo trans_id vps:key của đúng user; không có usage thì không giảm bộ đếm.
function vynx_vps_coupon_release($db, int $userId, string $key): void
{
    $usage = $db->get_row_safe('SELECT * FROM tbl_coupon_used WHERE trans_id = ? AND user_id = ? LIMIT 1', ['vps:' . $key, $userId]);
    // [Trả lượt coupon khi hoàn] Không có bản ghi dùng cho đúng user/key thì không giảm used, tránh trả lượt hai lần.
    if (!$usage) return;
    $db->get_row_safe('SELECT id FROM tbl_coupons WHERE id = ? FOR UPDATE', [(int)$usage['coupon_id']]);
    if (!$db->query_safe('UPDATE tbl_coupons SET used = used - 1 WHERE id = ? AND used > 0', [(int)$usage['coupon_id']])
        || !$db->query_safe('DELETE FROM tbl_coupon_used WHERE id = ? AND trans_id = ?', [(int)$usage['id'], 'vps:' . $key])) {
        throw new RuntimeException('Cannot release refunded VPS coupon');
    }
}
