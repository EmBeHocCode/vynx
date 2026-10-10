<?php
require_once __DIR__ . '/auth_security.php';

function admin_user_password($value, bool $required = false): string
{
    if (!is_string($value) || ($value !== '' && (strlen($value) < 6 || strlen($value) > 4096 || str_contains($value, "\0"))) || ($required && $value === '')) {
        throw new InvalidArgumentException('Mật khẩu phải từ 6 đến 4096 ký tự và không chứa ký tự rỗng.');
    }
    return $value;
}

function admin_user_csrf_valid($token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function admin_user_save($db, int $userId, array $changes, string $newPassword): void
{
    $newPassword = admin_user_password($newPassword);
    if ($newPassword !== '') {
        $changes = array_merge($changes, [
            'password' => vynx_password_hash($newPassword), 'time_session' => time(),
            'otp' => null, 'token_password' => null, 'password_reset_digest' => null,
            'password_reset_requested_at' => null, 'password_reset_expires_at' => null,
        ]);
    }
    $db->transaction(function () use ($db, $userId, $changes, $newPassword) {
        if (!$db->get_row_safe('SELECT `id` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId])) {
            throw new RuntimeException('User no longer exists');
        }
        $updated = $db->update_safe('users', $changes, '`id` = ?', [$userId]);
        if ($newPassword !== '') {
            if (!$updated) {
                throw new RuntimeException('Cannot change user password');
            }
            vynx_revoke_user_auth($db, $userId);
        }
    });
}
