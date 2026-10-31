<?php
require_once __DIR__ . '/vps_coupon.php';

class VpsCheckoutException extends RuntimeException {}

function vps_checkout_amount($amount): int
{
    if (!is_numeric($amount) || !is_finite((float)$amount) || $amount <= 0 || $amount > 2147483647) {
        throw new VpsCheckoutException('Số tiền giao dịch không hợp lệ.');
    }
    return (int)ceil((float)$amount);
}

function vps_checkout_resource($value, int $step = 1): int
{
    if (!is_scalar($value) || !preg_match('/^\d{1,10}$/D', (string)$value)) {
        throw new VpsCheckoutException('Tài nguyên nâng cấp phải là số nguyên không âm.');
    }
    $number = (int)$value;
    if ($number > 2147483647 || $number % $step !== 0) {
        throw new VpsCheckoutException('Tài nguyên vượt giới hạn hoặc sai bước tăng.');
    }
    return $number;
}

function vps_checkout_account_lock($db, int $userId): void
{
    $name = 'vynx-vps-user:' . $userId;
    $row = $db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$name]);
    if ((int)($row['acquired'] ?? 0) !== 1) {
        throw new VpsCheckoutException('Bạn đang có thao tác VPS khác. Vui lòng chờ kết quả.');
    }
    register_shutdown_function(function () use ($db, $name) {
        try {
            $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$name]);
        } catch (Throwable $exception) {
            // Closing the connection also releases the advisory lock.
        }
    });
}

function vps_checkout_require_engines($db): void
{
    $tables = ['users', 'log_balance', 'tbl_invoices', 'tbl_cloudvps', 'vps_checkout'];
    $rows = $db->get_list_safe('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?, ?, ?)', $tables);
    $engines = array_column($rows, 'ENGINE', 'TABLE_NAME');
    foreach ($tables as $table) {
        if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') {
            throw new VpsCheckoutException('Thanh toán VPS chưa sẵn sàng. Vui lòng liên hệ hỗ trợ.');
        }
    }
}

function vps_checkout_balance_log($db, int $userId, int $before, int $change, string $description): void
{
    if (!$db->insert_safe('log_balance', [
        'user_id' => $userId, 'money_before' => $before,
        'money_change' => $change, 'money_after' => $before + $change,
        'time' => date('Y-m-d H:i:s'), 'content' => $description,
    ])) {
        throw new RuntimeException('Cannot record VPS balance movement');
    }
}

function vps_checkout_prepare($db, string $key, int $userId, $amount, string $description, string $operation, int $resourceId, string $payloadHash, array $context = [], ?callable $reserve = null): array
{
    $amount = vps_checkout_amount($amount);
    return $db->transaction(function () use ($db, $key, $userId, $amount, $description, $operation, $resourceId, $payloadHash, $context, $reserve) {
        vps_checkout_require_engines($db);
        $user = $db->get_row_safe('SELECT `money`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        if (!$user || (int)$user['banned'] !== 0) {
            throw new VpsCheckoutException('Tài khoản không thể thực hiện giao dịch.');
        }
        // The user row serializes reservations; locking a missing key adds gap locks
        // that can deadlock two users competing for the last coupon usage.
        $existing = $db->get_row_safe('SELECT * FROM `vps_checkout` WHERE `operation_key` = ?', [$key]);
        if ($existing) {
            if ((int)$existing['user_id'] !== $userId || !hash_equals($existing['payload_hash'], $payloadHash)) {
                throw new VpsCheckoutException('Mã giao dịch không khớp dữ liệu. Vui lòng tải lại trang.');
            }
            return ['created' => false, 'record' => $existing];
        }
        // Pending provider outcomes must be reconciled before accepting another checkout.
        if ($db->get_row_safe("SELECT `operation_key` FROM `vps_checkout` WHERE `user_id` = ? AND `status` IN ('reserved','sending','review') LIMIT 1", [$userId])) {
            throw new VpsCheckoutException('Bạn có giao dịch VPS đang xử lý hoặc chờ đối soát. Vui lòng liên hệ hỗ trợ.');
        }
        if ($reserve) $reserve($db);
        if ((int)$user['money'] < $amount || !$db->query_safe('UPDATE `users` SET `money` = `money` - ? WHERE `id` = ? AND `money` >= ? AND `banned` = 0', [$amount, $userId, $amount])) {
            throw new VpsCheckoutException('Số dư không đủ. Giao dịch chưa được gửi đến nhà cung cấp.');
        }
        vps_checkout_balance_log($db, $userId, (int)$user['money'], -$amount, $description);
        if (!$db->insert_safe('tbl_invoices', [
            'user_id' => $userId, 'amount' => $amount, 'description' => $description,
            'status' => 'unpaid', 'created_at' => date('Y-m-d H:i:s'),
        ])) {
            throw new RuntimeException('Cannot create pending VPS invoice');
        }
        $invoiceId = (int)$db->get_id_insert();
        $record = [
            'operation_key' => $key, 'user_id' => $userId, 'invoice_id' => $invoiceId,
            'resource_id' => $resourceId, 'operation' => $operation, 'payload_hash' => $payloadHash,
            'amount' => $amount, 'status' => 'reserved',
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($context) $record['request_json'] = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (!$db->insert_safe('vps_checkout', $record)) {
            throw new RuntimeException('Cannot reserve VPS checkout');
        }
        return ['created' => true, 'invoice_id' => $invoiceId];
    });
}

function vps_checkout_replay(array $state): void
{
    if ($state['created']) {
        return;
    }
    $response = json_decode((string)($state['record']['response_json'] ?? ''), true);
    if (!is_array($response)) {
        $response = ['status' => 'error', 'msg' => 'Giao dịch đang xử lý hoặc chờ đối soát. Vui lòng không gửi lại.'];
    }
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
}

function vps_checkout_review($db, string $key): array
{
    $response = ['status' => 'error', 'terminal' => false, 'msg' => 'Giao dịch đang chờ đối soát nhà cung cấp. Không thao tác lại; vui lòng liên hệ hỗ trợ.'];
    return $db->transaction(function () use ($db, $key, $response) {
        $order = $db->get_row_safe('SELECT `status`, `response_json` FROM `vps_checkout` WHERE `operation_key` = ? FOR UPDATE', [$key]);
        if (!$order) {
            throw new RuntimeException('VPS checkout not found for reconciliation');
        }
        if (in_array($order['status'], ['paid', 'refunded'], true)) {
            return json_decode($order['response_json'], true);
        }
        $db->query_safe("UPDATE `vps_checkout` SET `status` = 'review', `response_json` = ?, `updated_at` = ? WHERE `operation_key` = ? AND `status` IN ('sending','reserved','review')", [json_encode($response, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), $key]);
        return $response;
    });
}

function vps_checkout_settle($db, string $key, int $userId, bool $success, array $response, ?callable $save = null, ?callable $validate = null): array
{
    $response += ['terminal' => true];
    return $db->transaction(function () use ($db, $key, $userId, $success, $response, $save, $validate) {
        return vps_checkout_settle_locked($db, $key, $userId, $success, $response, $save, $validate);
    });
}

// The caller must own an InnoDB transaction; finance audit and settlement commit together.
function vps_checkout_settle_locked($db, string $key, int $userId, bool $success, array $response, ?callable $save = null, ?callable $validate = null): array
{
        $user = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        $order = $db->get_row_safe('SELECT * FROM `vps_checkout` WHERE `operation_key` = ? AND `user_id` = ? FOR UPDATE', [$key, $userId]);
        if (!$order || !$user) {
            throw new RuntimeException('VPS checkout not found');
        }
        if (in_array($order['status'], ['paid', 'refunded'], true)) {
            return json_decode($order['response_json'], true);
        }
        if (!in_array($order['status'], ['sending', 'review'], true) && !(!$success && $order['status'] === 'reserved' && $validate)) {
            throw new RuntimeException('VPS checkout has not been dispatched');
        }
        if ($validate) $validate($db, $order);
        if ($success) {
            if (!$save) {
                throw new RuntimeException('Missing VPS fulfillment');
            }
            $save($db);
        } else {
            $amount = (int)$order['amount'];
            if (!$db->query_safe('UPDATE `users` SET `money` = `money` + ? WHERE `id` = ? AND `money` <= ?', [$amount, $userId, 2147483647 - $amount])) {
                throw new RuntimeException('Cannot refund VPS reservation');
            }
            vps_checkout_balance_log($db, $userId, (int)$user['money'], $amount, 'Hoàn tiền VPS - hóa đơn #' . $order['invoice_id']);
            $context = json_decode((string)($order['request_json'] ?? ''), true);
            if (!empty($context['payload']['coupon'])) vynx_vps_coupon_release($db, $userId, $key);
        }
        if (!$db->update_safe('tbl_invoices', ['status' => $success ? 'paid' : 'cancelled'], '`id` = ? AND `user_id` = ? AND `status` = ?', [(int)$order['invoice_id'], $userId, 'unpaid'])) {
            throw new RuntimeException('Cannot finalize VPS invoice');
        }
        if (!$db->update_safe('vps_checkout', [
            'status' => $success ? 'paid' : 'refunded',
            'response_json' => json_encode($response, JSON_UNESCAPED_UNICODE), 'updated_at' => date('Y-m-d H:i:s'),
        ], '`operation_key` = ?', [$key])) {
            throw new RuntimeException('Cannot finalize VPS checkout');
        }
        return $response;
}

function vps_checkout_execute($db, string $key, int $userId, callable $provider, callable $save, array $successResponse): array
{
    $db->transaction(function () use ($db, $key, $userId) {
        if (!$db->query_safe("UPDATE `vps_checkout` SET `status` = 'sending', `updated_at` = ? WHERE `operation_key` = ? AND `user_id` = ? AND `status` = 'reserved'", [date('Y-m-d H:i:s'), $key, $userId])) {
            throw new RuntimeException('Cannot dispatch VPS checkout');
        }
    });
    try {
        // Never hold a database row lock while waiting for the external API.
        $result = $provider();
        $receipt = ['error' => $result['error'] ?? null, 'outcome' => $result['outcome'] ?? null];
        foreach (['vps_id', 'ip_address'] as $field) {
            if (isset($result['data'][$field]) && is_scalar($result['data'][$field])) {
                $receipt[$field] = $result['data'][$field];
            }
        }
        $db->transaction(function () use ($db, $key, $receipt) {
            if (!$db->update_safe('vps_checkout', ['provider_receipt' => json_encode($receipt)], '`operation_key` = ? AND `status` = ?', [$key, 'sending'])) {
                throw new RuntimeException('Cannot record provider receipt');
            }
        });
        if (($result['error'] ?? 1) === 0) {
            return vps_checkout_settle($db, $key, $userId, true, $successResponse, function ($db) use ($save, $result) { $save($db, $result); });
        }
        if (($result['outcome'] ?? 'unknown') === 'rejected') {
            return vps_checkout_settle($db, $key, $userId, false, ['status' => 'error', 'msg' => 'Nhà cung cấp từ chối giao dịch. Số tiền đã được hoàn vào tài khoản.']);
        }
    } catch (Throwable $exception) {
        error_log('VPS checkout requires reconciliation: ' . $key . ' (' . get_class($exception) . ')');
    }
    return vps_checkout_review($db, $key);
}

function vps_checkout_error(Throwable $exception): string
{
    return $exception instanceof VpsCheckoutException ? $exception->getMessage() : 'Không thể xử lý giao dịch VPS. Vui lòng liên hệ hỗ trợ trước khi thử lại.';
}
