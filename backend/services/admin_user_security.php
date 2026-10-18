<?php
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/ai_account.php';
require_once __DIR__ . '/admin_permissions.php';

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

function admin_user_save($db, int $userId, array $changes, string $newPassword, ?array $actor = null): void
{
    if ($actor === null && PHP_SAPI !== 'cli') {
        throw new DomainException('Authenticated actor is required');
    }
    $newPassword = admin_user_password($newPassword);
    if ($newPassword !== '') {
        $changes = array_merge($changes, [
            'password' => vynx_password_hash($newPassword), 'time_session' => time(),
            'otp' => null, 'token_password' => null, 'password_reset_digest' => null,
            'password_reset_requested_at' => null, 'password_reset_expires_at' => null,
        ]);
    }
    $db->transaction(function () use ($db, $userId, $changes, $newPassword, $actor) {
        $target = $db->get_row_safe('SELECT `id`, `level`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        if (!$target) {
            throw new RuntimeException('User no longer exists');
        }
        if ($actor !== null) {
            $freshActor = $db->get_row_safe('SELECT `id`, `level`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [(int)($actor['id'] ?? 0)]);
            if (!$freshActor || !vynx_admin_can_manage_user($freshActor, $target, $changes)) {
                throw new DomainException('Actor cannot manage this user');
            }
        }
        if (vynx_is_ai_account($target)) {
            // Admin may lock/reset the bot, but generic user forms cannot promote it.
            $changes = array_intersect_key($changes, array_flip(['banned','login_attempts','password','time_session','otp','token_password','password_reset_digest','password_reset_requested_at','password_reset_expires_at']));
        } elseif (($changes['level'] ?? '') === 'ai_bot') {
            throw new InvalidArgumentException('Bot accounts must be provisioned separately');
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
