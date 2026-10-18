<?php

if (!function_exists('submission_guard_normalize')) {
    function submission_guard_normalize($value)
    {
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
     * Reserve a short-lived fingerprint for a write operation.
     *
     * PHP keeps the session locked for the lifetime of these request handlers,
     * so concurrent double-click requests are serialized before this check.
     */
    function submission_guard_is_duplicate($scope, array $payload, $ttlSeconds = 3)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $now = microtime(true);
        $ttlSeconds = max(1, (int)$ttlSeconds);
        $entries = (array)($_SESSION['submission_guard_entries'] ?? []);

        foreach ($entries as $key => $timestamp) {
            if (!is_numeric($timestamp) || (float)$timestamp < $now - 600) {
                unset($entries[$key]);
            }
        }

        $normalized = submission_guard_normalize($payload);
        $encoded = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $fingerprint = hash('sha256', (string)$scope . '|' . ($encoded === false ? serialize($normalized) : $encoded));
        $previous = isset($entries[$fingerprint]) ? (float)$entries[$fingerprint] : 0.0;

        if ($previous > 0 && ($now - $previous) < $ttlSeconds) {
            $_SESSION['submission_guard_entries'] = $entries;
            return true;
        }

        $entries[$fingerprint] = $now;
        $_SESSION['submission_guard_entries'] = $entries;
        return false;
    }
}
