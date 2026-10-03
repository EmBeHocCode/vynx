<?php

function sepay_valid_signature(string $body, string $timestamp, string $signature, string $secret, ?int $now = null): bool
{
    if ($secret === '' || !preg_match('/^[0-9]{1,12}$/D', $timestamp)) {
        return false;
    }
    if (abs(($now ?? time()) - (int)$timestamp) > 300 || !preg_match('/^sha256=[a-f0-9]{64}$/D', $signature)) {
        return false;
    }

    return hash_equals('sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret), $signature);
}

function sepay_payment_user_id(array $payload, string $prefix): int
{
    if ($prefix === '') {
        return 0;
    }
    foreach (['code', 'content'] as $field) {
        if (preg_match('/(?<![A-Za-z0-9])' . preg_quote($prefix, '/') . '([0-9]{1,10})(?![A-Za-z0-9])/i', (string)($payload[$field] ?? ''), $match)) {
            return (int)$match[1];
        }
    }
    return 0;
}
