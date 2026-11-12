<?php
/*
 * VYNX-FEATURE: WALLET_TOPUP | Nạp ví ngân hàng và kiểm tra ghi nhận
 */

/* VYNX-FEATURE: WALLET_TOPUP
 * Tra lần nạp mới thuộc đúng người dùng; tiền vào ví khác với đơn VPS đã cấp.
 */
function deposit_payment_state($db, int $userId, ?int $after, string $bankName): array
{
    // VYNX-FEATURE: WALLET_TOPUP | Con trỏ là ID nạp lớn nhất của user trong invoices, không phải ID hóa đơn dịch vụ tbl_invoices.
    $latest = $db->get_row_safe('SELECT MAX(`id`) AS `id` FROM `invoices` WHERE `user_id` = ?', [$userId]);
    $payment = null;
    // VYNX-FEATURE: WALLET_TOPUP | Có after mới tìm bản ghi mới hơn của đúng user/ngân hàng; không xác nhận theo số tiền QR khách tự khai.
    // [Chỉ xác nhận giao dịch mới] id > after tránh đem phiếu nạp cũ báo thành công cho QR vừa mở.
    // So user_id và ngân hàng để không nhận giao dịch khách khác hoặc kênh nạp khác làm kết quả của lượt này.
    if ($after !== null) {
        $payment = $db->get_row_safe(
            'SELECT `id`, `trans_id`, `payment_method`, `description`, `amount`, `create_time` FROM `invoices` WHERE `user_id` = ? AND `id` > ? AND `payment_method` = ? ORDER BY `id` DESC LIMIT 1',
            [$userId, $after, $bankName]
        ) ?: null;
    }
    // VYNX-FEATURE: WALLET_TOPUP | Đọc số dư hiện tại và kiểm tra lại tài khoản còn dùng được; lỗi tài khoản không được trả thành số dư 0.
    $account = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ? AND `banned` = 0', [$userId]);
    if (!$account) {
        throw new RuntimeException('Account is unavailable');
    }

    // VYNX-FEATURE: WALLET_TOPUP | paid chỉ biểu thị có bản ghi nạp mới tìm được, không khẳng định VPS đã mua/đã cấp.
    // qr_ttl_seconds là thời hạn UI 15 phút; helper không hủy hoặc hoàn một giao dịch ngân hàng khi QR hết thời gian.
    return [
        'status' => 'success',
        'server_time' => time(),
        'qr_ttl_seconds' => 15 * 60,
        'cursor' => (int)($latest['id'] ?? 0),
        'paid' => $payment !== null,
        'balance' => (float)$account['money'],
        'balance_formatted' => format_cash($account['money']) . ' đ',
        'payment' => $payment,
    ];
}
