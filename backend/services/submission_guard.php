<?php
// VYNX-FEATURE: SUBMISSION_GUARD | Chặn double-click ngắn hạn trong cùng PHP session, không phải idempotency giao dịch toàn hệ thống.

if (!function_exists('submission_guard_normalize')) {
    function submission_guard_normalize($value)
    {
        // VYNX-FEATURE: SUBMISSION_GUARD | Trim chuỗi và sắp key mảng kết hợp để thứ tự field không làm đổi fingerprint cùng payload.
        if (!is_array($value)) {
            return is_string($value) ? trim($value) : $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = submission_guard_normalize($item);
        }

        if (array_keys($value) !== range(0, count($value) - 1)) {
            ksort($value);
        }

        return $value;
    }
}

if (!function_exists('submission_guard_is_duplicate')) {
    /**
     * Ghi dấu nhận diện có thời hạn ngắn cho một thao tác thay đổi dữ liệu.
     *
     * PHP giữ khóa phiên trong suốt quá trình các handler này xử lý request,
     * nên các lần bấm đúp gửi đồng thời phải chờ nhau trước khi tới bước kiểm tra này.
     */
    function submission_guard_is_duplicate($scope, array $payload, $ttlSeconds = 3)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            // VYNX-FEATURE: SUBMISSION_GUARD | Session đã nhả khóa/chưa mở thì không chặn; caller không được coi false là đã giữ lượt toàn cục.
            return false;
        }

        $now = microtime(true);
        $ttlSeconds = max(1, (int)$ttlSeconds);
        $entries = (array)($_SESSION['submission_guard_entries'] ?? []);

        foreach ($entries as $key => $timestamp) {
            // VYNX-FEATURE: SUBMISSION_GUARD | Dọn dấu gửi quá 10 phút để dữ liệu session không giữ vô hạn các fingerprint cũ.
            if (!is_numeric($timestamp) || (float)$timestamp < $now - 600) {
                unset($entries[$key]);
            }
        }

        $normalized = submission_guard_normalize($payload);
        $encoded = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $fingerprint = hash('sha256', (string)$scope . '|' . ($encoded === false ? serialize($normalized) : $encoded));
        // VYNX-FEATURE: SUBMISSION_GUARD | Scope do caller đặt cần chứa user/tài nguyên/action; cùng nội dung ở scope khác không bị gộp.
        // [Khách bấm gửi hai lần] Cùng scope/nội dung trong TTL thì nhận là trùng và trả true để controller dừng.
        // Khác session hoặc ngoài TTL có thể qua kiểm này; giao dịch tiền vẫn cần khóa/mã chống lặp trong database.
        $previous = isset($entries[$fingerprint]) ? (float)$entries[$fingerprint] : 0.0;

        if ($previous > 0 && ($now - $previous) < $ttlSeconds) {
            $_SESSION['submission_guard_entries'] = $entries;
            return true;
        }

        $entries[$fingerprint] = $now;
        // VYNX-FEATURE: SUBMISSION_GUARD | Giữ dấu ngay khi nhận request, trước khi biết ghi DB thành công; lỗi sau đó vẫn bị chặn trong TTL.
        $_SESSION['submission_guard_entries'] = $entries;
        return false;
    }
}
