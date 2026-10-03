<?php

function deposit_payment_state($db, int $userId, ?int $after, string $bankName): array
{
    $latest = $db->get_row_safe('SELECT MAX(`id`) AS `id` FROM `invoices` WHERE `user_id` = ?', [$userId]);
    $payment = null;
    if ($after !== null) {
        $payment = $db->get_row_safe(
            'SELECT `id`, `trans_id`, `payment_method`, `description`, `amount`, `create_time` FROM `invoices` WHERE `user_id` = ? AND `id` > ? AND `payment_method` = ? ORDER BY `id` DESC LIMIT 1',
            [$userId, $after, $bankName]
        ) ?: null;
    }
    $account = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ? AND `banned` = 0', [$userId]);
    if (!$account) {
        throw new RuntimeException('Account is unavailable');
    }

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
