<?php
/*
 * VYNX-FEATURE: VPS_ORDER | Đặt VPS và giữ/trừ số dư
 */

function operation_payload_hash(array $payload)
{
    // VYNX-FEATURE: VPS_ORDER | Chuẩn hóa thứ tự khóa cấp đầu trước khi hash để request đổi thứ tự field vẫn có cùng dấu vân tay.
    ksort($payload);
    return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function operation_request_key($operation, $userId, array $payload, $ttlSeconds = 900)
{
    // VYNX-FEATURE: VPS_ORDER | Ưu tiên khóa client hợp lệ gắn với user; không có thì fallback theo payload và khoảng thời gian.
    // Khóa này nhận diện request, không thay khóa ví/trạng thái bền của vps_checkout.
    $clientKey = trim((string)($_POST['idempotency_key'] ?? ''));
    if ($clientKey !== '' && preg_match('/^[A-Za-z0-9._:-]{8,120}$/', $clientKey)) {
        return substr($operation . ':' . hash('sha256', $userId . ':' . $clientKey), 0, 120);
    }

    $bucket = (int)floor(time() / max(60, $ttlSeconds));
    return substr($operation . ':' . $userId . ':' . operation_payload_hash($payload) . ':' . $bucket, 0, 120);
}

/* VYNX-FEATURE: VPS_ORDER
 * Lưu khóa thao tác và hash payload để nhận diện yêu cầu lặp, không tạo giao dịch mới khi gửi lại.
 */
function operation_begin($db, $operation, $operationKey, $userId, array $payload, $ttlSeconds = 900)
{
    $now = date('Y-m-d H:i:s');
    $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);
    $payloadHash = operation_payload_hash($payload);

    $db->query_safe(
        "DELETE FROM `operation_locks` WHERE `expires_at` < ?",
        [$now]
    );

    // VYNX-FEATURE: VPS_ORDER | Dọn cache hết hạn rồi INSERT IGNORE tranh quyền xử lý cùng operation_key; chưa thu tiền tại helper này.
    $created = $db->query_safe(
        "INSERT IGNORE INTO `operation_locks`
        (`operation_key`, `operation`, `user_id`, `payload_hash`, `status`, `response_json`, `created_at`, `updated_at`, `expires_at`)
        VALUES (?, ?, ?, ?, 'processing', NULL, ?, ?, ?)",
        [$operationKey, $operation, (int)$userId, $payloadHash, $now, $now, $expiresAt]
    );

    if ($created) {
        return ['state' => 'started', 'record' => null];
    }

    $record = $db->get_row_safe("SELECT * FROM `operation_locks` WHERE `operation_key` = ? LIMIT 1", [$operationKey]);
    if (!$record) {
        return ['state' => 'retry', 'record' => null];
    }

    // VYNX-FEATURE: VPS_ORDER | Khóa đã tồn tại phải khớp payload; cùng khóa khác nội dung trả conflict thay vì tiếp tục mua.
    if ($record['payload_hash'] !== $payloadHash) {
        return ['state' => 'conflict', 'record' => $record];
    }

    return ['state' => $record['status'], 'record' => $record];
}

// VYNX-FEATURE: VPS_ORDER | Cache trạng thái/phản hồi cho lần gửi lại, không tự chốt hóa đơn hoặc xác minh provider.
function operation_finish($db, $operationKey, $status, array $response)
{
    $db->update_safe('operation_locks', [
        'status' => $status,
        'response_json' => json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'updated_at' => date('Y-m-d H:i:s')
    ], '`operation_key` = ?', [$operationKey]);
}

function operation_replay_or_wait($state)
{
    // VYNX-FEATURE: VPS_ORDER | Có kết quả cuối thì trả lại JSON cũ; đang processing/conflict thì dừng thay vì gửi lệnh lần nữa.
    if ($state['state'] === 'success' || $state['state'] === 'failed') {
        $response = json_decode((string)($state['record']['response_json'] ?? ''), true);
        if (is_array($response)) {
            die(json_encode($response, JSON_UNESCAPED_UNICODE));
        }
    }

    if ($state['state'] === 'processing') {
        die(JsonMsg('error', 'Giao dịch này đang được xử lý. Vui lòng chờ kết quả, không bấm gửi lại.'));
    }

    if ($state['state'] === 'conflict') {
        die(JsonMsg('error', 'Mã chống gửi trùng không khớp dữ liệu giao dịch. Vui lòng tải lại trang và thử lại.'));
    }
}
