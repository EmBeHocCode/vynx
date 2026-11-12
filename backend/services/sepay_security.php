<?php
/*
 * VYNX-FEATURE: PAYMENT_SETTLEMENT | Tiếp nhận và đối soát nạp ngân hàng
 */

/* VYNX-FEATURE: PAYMENT_SETTLEMENT
 * Kiểm tra chữ ký và thời gian callback; không dùng dữ liệu tự khai trong chat làm bằng chứng nạp tiền.
 */
function sepay_valid_signature(string $body, string $timestamp, string $signature, string $secret, ?int $now = null): bool
{
    if ($secret === '' || !preg_match('/^[0-9]{1,12}$/D', $timestamp)) {
        return false;
    }
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Timestamp lệch tối đa 300 giây và chữ ký đúng mẫu sha256; phát lại trong cửa sổ vẫn cần chống trùng bằng trans_id.
    if (abs(($now ?? time()) - (int)$timestamp) > 300 || !preg_match('/^sha256=[a-f0-9]{64}$/D', $signature)) {
        return false;
    }

    // VYNX-FEATURE: PAYMENT_SETTLEMENT | HMAC dùng raw body gốc kèm timestamp, không JSON encode lại vì có thể đổi byte và sai chữ ký.
    // [Kiểm chữ ký trên byte gốc] Encode JSON lại có thể đổi khoảng trắng/thứ tự field và làm chữ ký không khớp.
    // Chữ ký hợp lệ chỉ xác thực nguồn/nội dung; chống cộng lặp vẫn phải dùng transaction ID trong service tiền.
    return hash_equals('sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret), $signature);
}

function sepay_payment_user_id(array $payload, string $prefix): int
{
    if ($prefix === '') {
        return 0;
    }
    // VYNX-FEATURE: WALLET_TOPUP | Ưu tiên code rồi content; ràng buộc biên chữ/số để không nhận nhầm prefix+ID nằm giữa chuỗi khác.
    foreach (['code', 'content'] as $field) {
        if (preg_match('/(?<![A-Za-z0-9])' . preg_quote($prefix, '/') . '([0-9]{1,10})(?![A-Za-z0-9])/i', (string)($payload[$field] ?? ''), $match)) {
            return (int)$match[1];
        }
    }
    return 0;
}

function sepay_transaction_identity(array $payload): string
{
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Ưu tiên referenceCode rồi id provider; thêm namespace SEPAY để dùng cùng hóa đơn/khóa chống lặp.
    foreach (['referenceCode', 'id'] as $field) {
        $value = $payload[$field] ?? '';
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException('Invalid transaction identifier');
        }
        $value = trim((string)$value);
        if ($value === '') {
            continue;
        }
        // VYNX-FEATURE: PAYMENT_SETTLEMENT | ID sai mẫu thì từ chối, không cắt/loại ký tự hoặc sinh ID ngẫu nhiên khiến callback lặp thành giao dịch mới.
        if (!preg_match('/^[A-Za-z0-9_.:-]{1,249}$/D', $value)) {
            throw new InvalidArgumentException('Invalid transaction identifier');
        }
        return 'SEPAY-' . $value;
    }
    throw new InvalidArgumentException('Missing transaction identifier');
}
