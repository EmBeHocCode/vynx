<?php

class SePayPaymentBusy extends RuntimeException {}

function sepay_apply_payment($db, string $transactionId, int $userId, float $amount, string $method, string $description, callable $promotion): array
{
    if ($userId < 1 || !is_finite($amount) || $amount <= 0) {
        throw new InvalidArgumentException('Invalid payment');
    }
    $lockName = 'sepay:' . substr(hash('sha256', $transactionId), 0, 58);
    $lock = $db->get_row_safe('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
    if ((int)($lock['acquired'] ?? 0) !== 1) {
        throw new SePayPaymentBusy('Payment already processing');
    }
    try {
        return $db->transaction(function () use ($db, $transactionId, $userId, $amount, $method, $description, $promotion) {
            $tables = ['users', 'invoices', 'log_balance'];
            $engineRows = $db->get_list_safe('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?)', $tables);
            $engines = array_column($engineRows, 'ENGINE', 'TABLE_NAME');
            foreach ($tables as $table) {
                if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') {
                    throw new RuntimeException('Payment requires transactional tables');
                }
            }
            if ($db->get_row_safe('SELECT `id` FROM `invoices` WHERE `trans_id` = ? LIMIT 1', [$transactionId])) {
                return ['received' => 0, 'invoice_id' => 0, 'notify' => false, 'user' => null, 'message' => 'Transaction already handled'];
            }
            $user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 FOR UPDATE', [$userId]);
            if (!$user) {
                throw new RuntimeException('Customer is no longer available');
            }
            $invoiceAmount = $promotion($amount);
            if (!is_numeric($invoiceAmount) || !is_finite((float)$invoiceAmount) || $invoiceAmount <= 0 || $invoiceAmount > 9999999999999.99) {
                throw new RuntimeException('Invalid promoted payment amount');
            }
            if (!$db->insert_safe('invoices', [
                'trans_id' => $transactionId, 'payment_method' => $method, 'description' => $description,
                'amount' => $invoiceAmount, 'create_time' => time(), 'user_id' => $userId,
            ])) {
                throw new RuntimeException('Cannot create bank invoice');
            }
            $invoiceId = (int)$db->get_id_insert();
            $debtPaid = min($amount, max(0, (float)($user['wallet'] ?? 0)));
            if ($debtPaid > 0 && !$db->query_safe('UPDATE `users` SET `wallet` = `wallet` - ? WHERE `id` = ?', [$debtPaid, $userId])) {
                throw new RuntimeException('Cannot settle wallet debt');
            }
            $received = 0;
            if ($amount > $debtPaid) {
                $received = $promotion($amount - $debtPaid);
                $totalReceived = $debtPaid > 0 ? $invoiceAmount : $received;
                if (!is_numeric($received) || !is_finite((float)$received) || $received <= 0
                    || (float)$user['money'] + round((float)$received) > 2147483647
                    || (float)$user['total_money'] + round((float)$totalReceived) > 2147483647) {
                    throw new RuntimeException('Payment would exceed balance limits');
                }
                if (!$db->query_safe('UPDATE `users` SET `money` = `money` + ? WHERE `id` = ?', [$received, $userId])) {
                    throw new RuntimeException('Cannot credit balance');
                }
                $creditedUser = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ?', [$userId]);
                if (!$db->insert_safe('log_balance', [
                    'money_before' => $user['money'], 'money_change' => $creditedUser['money'] - $user['money'],
                    'money_after' => $creditedUser['money'], 'time' => date('Y-m-d H:i:s'),
                    'content' => 'Nap tien tu dong SePay (' . $method . ' | ' . $transactionId . ')', 'user_id' => $userId,
                ])) {
                    throw new RuntimeException('Cannot record credited balance');
                }
                if (!$db->query_safe('UPDATE `users` SET `total_money` = `total_money` + ? WHERE `id` = ?', [$totalReceived, $userId])) {
                    throw new RuntimeException('Cannot update total received');
                }
            }
            // Only this successful backend settlement can mint a confirmation receipt.
            if (preg_match('/^[a-f0-9]{64,128}$/D', (string)getenv('VYNX_AI_FINANCE_PROOF_KEY'))) {
                require_once __DIR__ . '/ai_finance.php';
                if (vynx_ai_finance_ready($db)) vynx_ai_finance_issue($db, 'payment', (string)$invoiceId, 'confirm');
            }
            return ['received' => $received, 'invoice_id' => $invoiceId, 'notify' => $received > 0, 'user' => $user, 'message' => $received > 0 ? 'Payment credited' : 'Wallet debt paid'];
        });
    } finally {
        $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
    }
}
