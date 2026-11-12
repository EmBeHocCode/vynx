<?php
/*
 * VYNX-FEATURE: VPS_ORDER | Đặt VPS và giữ/trừ số dư
 */

function operation_payload_hash(array $payload)
{
    // VYNX-FEATURE: VPS_ORDER | Tạo chuỗi đại diện nội dung yêu cầu để so hai lần gửi có giống nhau không.
    // ksort sắp tên trường ở cấp ngoài: ['ram'=>2,'cpu'=>1] và ['cpu'=>1,'ram'=>2] ra cùng JSON sau sắp.
    // hash biến JSON thành dấu băm để so sánh; không phải mã hóa để giải mã lại, cũng chưa tự sắp các mảng lồng bên trong.
    ksort($payload);
    return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function operation_request_key($operation, $userId, array $payload, $ttlSeconds = 900)
{
    // VYNX-FEATURE: VPS_ORDER | idempotency_key là mã trình duyệt giữ cho cùng một lần thao tác.
    // Có mã đúng mẫu thì ghép với userId rồi băm, thêm tiền tố tên việc; cùng mã của hai người không thành cùng khóa.
    // Không có mã hợp lệ thì dùng cách dự phòng: tên việc + người dùng + dấu băm nội dung + ô thời gian ở dưới.
    $clientKey = trim((string)($_POST['idempotency_key'] ?? ''));
    if ($clientKey !== '' && preg_match('/^[A-Za-z0-9._:-]{8,120}$/', $clientKey)) {
        return substr($operation . ':' . hash('sha256', $userId . ':' . $clientKey), 0, 120);
    }

    $bucket = (int)floor(time() / max(60, $ttlSeconds));
    // $bucket là số thứ tự ô thời gian, mỗi ô dài ít nhất 60 giây. Cùng nội dung gửi trong cùng ô có cùng khóa,
    // sang ô kế tiếp có thể ra khóa khác; đây không phải bảo đảm "900 giây kể từ lần gửi đầu" theo từng yêu cầu.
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

    // VYNX-FEATURE: VPS_ORDER | Xóa hồ sơ khóa quá hạn rồi thử thêm khóa mới với status=processing.
    // INSERT IGNORE không tạo thêm nếu operation_key đã tồn tại theo ràng buộc duy nhất của bảng.
    // Đoạn này chỉ ghi nhận ai đang xử lý yêu cầu, chưa trừ ví, chưa tạo hóa đơn và chưa gọi nơi cấp VPS.
    $created = $db->query_safe(
        "INSERT IGNORE INTO `operation_locks`
        (`operation_key`, `operation`, `user_id`, `payload_hash`, `status`, `response_json`, `created_at`, `updated_at`, `expires_at`)
        VALUES (?, ?, ?, ?, 'processing', NULL, ?, ?, ?)",
        [$operationKey, $operation, (int)$userId, $payloadHash, $now, $now, $expiresAt]
    );

    // Thêm được khóa thì trả state=started cho nơi gọi tiếp tục. Không thêm được thì đọc bản ghi sẵn có để biết
    // nó đang chạy hay đã có kết quả. Không đọc thấy bản ghi thì trả retry; không tự gọi lại request tại helper này.
    if ($created) {
        return ['state' => 'started', 'record' => null];
    }

    $record = $db->get_row_safe("SELECT * FROM `operation_locks` WHERE `operation_key` = ? LIMIT 1", [$operationKey]);
    if (!$record) {
        return ['state' => 'retry', 'record' => null];
    }

    // VYNX-FEATURE: VPS_ORDER | Ví dụ dùng lại mã đặt đơn cũ nhưng sửa RAM: cùng operation_key mà payload_hash khác.
    // Trả conflict để nơi gọi báo cần tải lại, không phát lại kết quả của đơn có cấu hình khác.
    if ($record['payload_hash'] !== $payloadHash) {
        return ['state' => 'conflict', 'record' => $record];
    }

    return ['state' => $record['status'], 'record' => $record];
}

// VYNX-FEATURE: VPS_ORDER | Sau khi bên gọi xử lý xong, lưu trạng thái và JSON trả lời để lần gửi lại đọc được.
// Hàm này không tự kiểm đã cấp dịch vụ thật chưa; kết quả truyền vào phải đến từ luồng nghiệp vụ tương ứng.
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
    // VYNX-FEATURE: VPS_ORDER | success/failed có JSON hợp lệ thì trả nguyên kết quả cũ và die để không làm lại thao tác.
    // processing báo đang xử lý; conflict báo mã không khớp nội dung. Cả hai cũng dừng request.
    // started hoặc retry không có nhánh die ở đây nên nơi gọi sẽ chạy tiếp. Kết quả cuối mà JSON hỏng cũng
    // không bị dừng tại hàm này; không coi helper là lớp bảo đảm thanh toán đầy đủ thay cho vps_checkout.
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
