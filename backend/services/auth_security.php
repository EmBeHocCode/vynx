<?php

const VYNX_REMEMBER_TTL = 2592000;
const VYNX_REMEMBER_IDLE_TTL = 1209600;
const VYNX_SESSION_TTL = 2592000;
const VYNX_SESSION_IDLE_TTL = 43200;

function vynx_password_algorithm()
{
    if (defined('PASSWORD_ARGON2ID') && in_array('argon2id', password_algos(), true)) {
        return PASSWORD_ARGON2ID;
    }
    return PASSWORD_BCRYPT;
}

function vynx_password_hash(string $password): string
{
    $hash = password_hash($password, vynx_password_algorithm());
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Không thể bảo vệ mật khẩu.');
    }
    return $hash;
}

function vynx_legacy_password_hash(string $password): string
{
    // Legacy Vynx hashed the Anti_xss-transformed value. Keep this transformation
    // exclusively for verifying old SHA-1 rows; new hashes always use the raw input.
    $legacyInput = function_exists('Anti_xss') ? Anti_xss($password) : trim(addslashes($password));
    return sha1((string)$legacyInput);
}

function vynx_password_verify(string $password, string $storedHash, ?bool &$legacy = null): bool
{
    $legacy = preg_match('/^[a-f0-9]{40}$/i', $storedHash) === 1;
    if ($legacy) {
        return hash_equals(strtolower($storedHash), vynx_legacy_password_hash($password));
    }
    return $storedHash !== '' && password_verify($password, $storedHash);
}

function vynx_password_verify_user($db, array $user, string $password, bool $rehash = true): bool
{
    $legacy = false;
    $storedHash = (string)($user['password'] ?? '');
    if (!vynx_password_verify($password, $storedHash, $legacy)) {
        return false;
    }
    if ($rehash && ($legacy || password_needs_rehash($storedHash, vynx_password_algorithm()))) {
        // Compare-and-swap prevents a concurrent password reset/change from being
        // overwritten by a login request that verified the previous hash.
        $db->update_safe(
            'users',
            ['password' => vynx_password_hash($password)],
            '`id` = ? AND `password` = ?',
            [(int)$user['id'], $storedHash]
        );
    }
    return true;
}

function vynx_trusted_proxy_request(): bool
{
    return in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
}

function vynx_request_is_https(): bool
{
    if ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (!vynx_trusted_proxy_request()) {
        return false;
    }
    $proto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return $proto === 'https' || strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on';
}

function vynx_cookie_path(): string
{
    return defined('VYNX_BASE_PATH') && VYNX_BASE_PATH !== '' ? VYNX_BASE_PATH . '/' : '/';
}

function vynx_cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => vynx_cookie_path(),
        'secure' => vynx_request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function vynx_prepare_session_cookie(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $options = vynx_cookie_options(0);
    unset($options['expires']);
    $options['lifetime'] = 0;
    session_set_cookie_params($options);
}

function vynx_clear_remember_cookie(): void
{
    setcookie('remember_me', '', vynx_cookie_options(time() - 3600));
    unset($_COOKIE['remember_me']);
}

function vynx_request_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (vynx_trusted_proxy_request()) {
        $forwarded = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
            $ip = $forwarded;
        }
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function vynx_device_name(string $userAgent): string
{
    $platform = preg_match('/Android/i', $userAgent) ? 'Android'
        : (preg_match('/iPhone|iPad/i', $userAgent) ? 'iOS'
        : (preg_match('/Windows/i', $userAgent) ? 'Windows'
        : (preg_match('/Macintosh|Mac OS X/i', $userAgent) ? 'macOS'
        : (preg_match('/Linux/i', $userAgent) ? 'Linux' : 'Thiết bị khác'))));
    $browser = preg_match('/Edg\//i', $userAgent) ? 'Edge'
        : (preg_match('/Chrome\//i', $userAgent) ? 'Chrome'
        : (preg_match('/Firefox\//i', $userAgent) ? 'Firefox'
        : (preg_match('/Safari\//i', $userAgent) ? 'Safari' : 'Trình duyệt khác')));
    return $browser . ' · ' . $platform;
}

function vynx_rotate_php_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
    }
}

function vynx_create_auth_session($db, int $userId, string $source = 'password'): int
{
    $now = time();
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $inserted = $db->insert_safe('auth_sessions', [
        'user_id' => $userId,
        'session_digest' => hash('sha256', session_id()),
        'source' => substr($source, 0, 24),
        'ip' => vynx_request_ip(),
        'user_agent' => $userAgent,
        'device_name' => vynx_device_name($userAgent),
        'created_at' => date('Y-m-d H:i:s', $now),
        'last_activity_at' => date('Y-m-d H:i:s', $now),
        'idle_expires_at' => date('Y-m-d H:i:s', $now + VYNX_SESSION_IDLE_TTL),
        'expires_at' => date('Y-m-d H:i:s', $now + VYNX_SESSION_TTL),
    ]);
    if (!$inserted) {
        throw new RuntimeException('Không thể tạo phiên đăng nhập.');
    }
    $sessionId = (int)$db->get_id_insert();
    if ($sessionId <= 0) {
        throw new RuntimeException('Không thể xác định phiên đăng nhập.');
    }
    return $sessionId;
}

function vynx_issue_remember_token($db, int $userId): string
{
    $selector = bin2hex(random_bytes(9));
    $secret = bin2hex(random_bytes(32));
    $digest = hash('sha256', $secret);
    $now = time();
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $inserted = $db->insert_safe('auth_tokens', [
        'user_id' => $userId,
        // Keep the legacy NOT NULL column populated with a digest, never the cookie secret.
        'token' => $digest,
        'selector' => $selector,
        'token_digest' => $digest,
        'ip' => vynx_request_ip(),
        'user_agent' => $userAgent,
        'device_name' => vynx_device_name($userAgent),
        'created_at' => date('Y-m-d H:i:s', $now),
        'last_used_at' => date('Y-m-d H:i:s', $now),
        'idle_expires_at' => date('Y-m-d H:i:s', $now + VYNX_REMEMBER_IDLE_TTL),
        'expires_at' => date('Y-m-d H:i:s', $now + VYNX_REMEMBER_TTL),
    ]);
    if (!$inserted || (int)$db->get_id_insert() <= 0) {
        throw new RuntimeException('Không thể tạo phiên ghi nhớ đăng nhập.');
    }
    $cookie = $selector . '.' . $secret;
    setcookie('remember_me', $cookie, vynx_cookie_options($now + VYNX_REMEMBER_TTL));
    $_COOKIE['remember_me'] = $cookie;
    return $cookie;
}

function vynx_establish_authenticated_session($db, array $user, string $source = 'password', bool $remember = false): void
{
    vynx_rotate_php_session();
    $authSessionId = vynx_create_auth_session($db, (int)$user['id'], $source);
    $rememberSelector = null;
    try {
        if ($remember) {
            $cookie = vynx_issue_remember_token($db, (int)$user['id']);
            $rememberSelector = explode('.', $cookie, 2)[0];
            $linked = $db->update_safe('auth_sessions', ['remember_selector' => $rememberSelector], '`id` = ?', [$authSessionId]);
            if (!$linked) {
                throw new RuntimeException('Không thể liên kết phiên ghi nhớ đăng nhập.');
            }
        }
        $_SESSION['user'] = (string)$user['username'];
        $_SESSION['auth_user_id'] = (int)$user['id'];
        $_SESSION['auth_session_id'] = $authSessionId;
        $_SESSION['auth_last_sync'] = time();
        unset($_SESSION['pending_2fa']);
    } catch (Throwable $error) {
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ? AND `revoked_at` IS NULL', [$authSessionId]);
        if ($rememberSelector !== null) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [$rememberSelector]);
            vynx_clear_remember_cookie();
        }
        unset($_SESSION['user'], $_SESSION['auth_user_id'], $_SESSION['auth_session_id'], $_SESSION['auth_last_sync']);
        throw $error;
    }
}

function vynx_claim_remember_token($db, int $tokenId): bool
{
    return (bool)$db->query_safe(
        'UPDATE `auth_tokens` SET `revoked_at` = NOW(), `last_used_at` = NOW() WHERE `id` = ? AND `revoked_at` IS NULL AND `expires_at` > NOW() AND (`idle_expires_at` IS NULL OR `idle_expires_at` > NOW())',
        [$tokenId]
    );
}

function vynx_revoke_remember_cookie($db): void
{
    $cookie = (string)($_COOKIE['remember_me'] ?? '');
    if ($cookie !== '') {
        $parts = explode('.', $cookie, 2);
        if (count($parts) === 2 && preg_match('/^[a-f0-9]{18}$/', $parts[0])) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [$parts[0]]);
        } elseif (preg_match('/^[a-f0-9]{64}$/i', $cookie)) {
            $db->query_safe('DELETE FROM `auth_tokens` WHERE `token` = ? AND `selector` IS NULL AND `token_digest` IS NULL', [$cookie]);
        }
    }
    vynx_clear_remember_cookie();
}

function vynx_redeem_remember_token($db, string $cookie)
{
    $parts = explode('.', $cookie, 2);
    $row = false;
    if (count($parts) === 2 && preg_match('/^[a-f0-9]{18}$/', $parts[0]) && preg_match('/^[a-f0-9]{64}$/', $parts[1])) {
        $row = $db->get_row_safe(
            'SELECT * FROM `auth_tokens` WHERE `selector` = ? AND `revoked_at` IS NULL LIMIT 1',
            [$parts[0]]
        );
        if (!$row || !hash_equals((string)$row['token_digest'], hash('sha256', $parts[1]))) {
            vynx_clear_remember_cookie();
            return false;
        }
    } elseif (preg_match('/^[a-f0-9]{64}$/i', $cookie)) {
        // One-time compatibility path for old rows that stored the raw cookie.
        $row = $db->get_row_safe(
            'SELECT * FROM `auth_tokens` WHERE `token` = ? AND `selector` IS NULL AND `token_digest` IS NULL LIMIT 1',
            [$cookie]
        );
    }
    if (!$row || !empty($row['revoked_at']) || strtotime((string)$row['expires_at']) <= time()
        || (!empty($row['idle_expires_at']) && strtotime((string)$row['idle_expires_at']) <= time())) {
        if ($row) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `id` = ?', [(int)$row['id']]);
        }
        vynx_clear_remember_cookie();
        return false;
    }
    // The conditional UPDATE is the single-use claim. Only one concurrent
    // request can move this token from active to revoked.
    if (!vynx_claim_remember_token($db, (int)$row['id'])) {
        vynx_clear_remember_cookie();
        return false;
    }
    $user = $db->get_row_safe('SELECT `id`, `username`, `banned` FROM `users` WHERE `id` = ? LIMIT 1', [(int)$row['user_id']]);
    if (!$user || (int)$user['banned'] === 1) {
        vynx_clear_remember_cookie();
        return false;
    }
    vynx_establish_authenticated_session($db, $user, 'remember', true);
    return $user;
}

function vynx_validate_auth_session($db, int $userId): bool
{
    $sessionId = (int)($_SESSION['auth_session_id'] ?? 0);
    if ($sessionId <= 0) {
        // Sessions created before tracked device sessions were introduced cannot
        // be revoked reliably. Require a fresh login instead of silently
        // enrolling an untracked authenticated session.
        return false;
    }
    $row = $db->get_row_safe('SELECT * FROM `auth_sessions` WHERE `id` = ? AND `user_id` = ? LIMIT 1', [$sessionId, $userId]);
    if (!$row || !empty($row['revoked_at']) || strtotime((string)$row['expires_at']) <= time()
        || strtotime((string)$row['idle_expires_at']) <= time()
        || !hash_equals((string)$row['session_digest'], hash('sha256', session_id()))) {
        return false;
    }
    if (time() - (int)($_SESSION['auth_last_sync'] ?? 0) >= 60) {
        $db->update_safe('auth_sessions', [
            'last_activity_at' => date('Y-m-d H:i:s'),
            'idle_expires_at' => date('Y-m-d H:i:s', time() + VYNX_SESSION_IDLE_TTL),
        ], '`id` = ?', [$sessionId]);
        $_SESSION['auth_last_sync'] = time();
    }
    return true;
}

function vynx_consume_password_reset($db, string $token, string $newPassword): array
{
    $tokenDigest = hash('sha256', $token);

    return $db->transaction(function ($db) use ($token, $tokenDigest, $newPassword): array {
        $user = $db->get_row_safe(
            'SELECT * FROM `users` WHERE `password_reset_digest` = ? LIMIT 1 FOR UPDATE',
            [$tokenDigest]
        );
        $legacy = false;
        if (!$user && preg_match('/^[a-f0-9]{32}$/i', $token)) {
            $user = $db->get_row_safe(
                'SELECT * FROM `users` WHERE `password_reset_digest` IS NULL AND `otp` = ? LIMIT 1 FOR UPDATE',
                [$token]
            );
            $legacy = true;
        }
        if (!$user) {
            return ['status' => 'invalid'];
        }

        $expiresAt = !empty($user['password_reset_expires_at'])
            ? strtotime((string)$user['password_reset_expires_at'])
            : ((int)$user['time_session'] + 3600);
        if ($expiresAt <= time()) {
            $where = $legacy ? '`id` = ? AND `otp` = ?' : '`id` = ? AND `password_reset_digest` = ?';
            $selector = $legacy ? $token : $tokenDigest;
            $db->update_safe(
                'users',
                ['otp' => null, 'password_reset_digest' => null, 'password_reset_expires_at' => null],
                $where,
                [(int)$user['id'], $selector]
            );
            return ['status' => 'expired'];
        }

        $where = $legacy ? '`id` = ? AND `otp` = ?' : '`id` = ? AND `password_reset_digest` = ?';
        $selector = $legacy ? $token : $tokenDigest;
        $updated = $db->update_safe('users', [
            'otp' => null,
            'password_reset_digest' => null,
            'password_reset_requested_at' => null,
            'password_reset_expires_at' => null,
            'password' => vynx_password_hash($newPassword),
        ], $where, [(int)$user['id'], $selector]);
        if (!$updated) {
            return ['status' => 'invalid'];
        }

        vynx_revoke_user_auth($db, (int)$user['id']);
        return ['status' => 'success', 'user' => $user];
    });
}

function vynx_issue_password_reset($db, int $userId): array
{
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $now = time();
    $updated = $db->query_safe(
        'UPDATE `users` SET `otp` = NULL, `password_reset_digest` = ?, `password_reset_requested_at` = ?, `password_reset_expires_at` = ? WHERE `id` = ? AND (`password_reset_requested_at` IS NULL OR `password_reset_requested_at` <= ?)',
        [$digest, date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $now + 3600), $userId, date('Y-m-d H:i:s', $now - 300)]
    );
    return $updated
        ? ['status' => 'issued', 'token' => $token, 'digest' => $digest]
        : ['status' => 'rate_limited'];
}

function vynx_cancel_password_reset($db, int $userId, string $digest): bool
{
    return (bool)$db->update_safe('users', [
        'password_reset_digest' => null,
        'password_reset_requested_at' => null,
        'password_reset_expires_at' => null,
    ], '`id` = ? AND `password_reset_digest` = ?', [$userId, $digest]);
}

function vynx_change_password_atomic($db, int $userId, string $expectedHash, string $newPassword): bool
{
    return (bool)$db->transaction(function ($db) use ($userId, $expectedHash, $newPassword): bool {
        $updated = $db->update_safe('users', [
            'password' => vynx_password_hash($newPassword),
            'time_session' => time(),
            'otp' => null,
            'token_password' => null,
            'password_reset_digest' => null,
            'password_reset_requested_at' => null,
            'password_reset_expires_at' => null,
        ], '`id` = ? AND `password` = ?', [$userId, $expectedHash]);
        if (!$updated) {
            return false;
        }

        vynx_revoke_user_auth($db, $userId);
        return true;
    });
}

function vynx_revoke_current_session($db): void
{
    $sessionId = (int)($_SESSION['auth_session_id'] ?? 0);
    if ($sessionId > 0) {
        $row = $db->get_row_safe('SELECT `remember_selector` FROM `auth_sessions` WHERE `id` = ? LIMIT 1', [$sessionId]);
        if (!empty($row['remember_selector'])) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [(string)$row['remember_selector']]);
        }
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ?', [$sessionId]);
    }
}

function vynx_revoke_user_auth($db, int $userId, ?int $exceptSessionId = null): void
{
    $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `revoked_at` IS NULL', [$userId]);
    if ($exceptSessionId !== null && $exceptSessionId > 0) {
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `id` <> ? AND `revoked_at` IS NULL', [$userId, $exceptSessionId]);
    } else {
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `revoked_at` IS NULL', [$userId]);
    }
}

function vynx_revoke_other_sessions($db, int $userId, int $currentSessionId): void
{
    $db->query_safe(
        'UPDATE `auth_tokens` t INNER JOIN `auth_sessions` s ON s.`remember_selector` = t.`selector` SET t.`revoked_at` = NOW() WHERE s.`user_id` = ? AND s.`id` <> ? AND t.`revoked_at` IS NULL',
        [$userId, $currentSessionId]
    );
    $db->query_safe(
        'UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `id` <> ? AND `revoked_at` IS NULL',
        [$userId, $currentSessionId]
    );
}

function vynx_revoke_session_by_id($db, int $userId, int $sessionId): bool
{
    $row = $db->get_row_safe(
        'SELECT `id`, `remember_selector` FROM `auth_sessions` WHERE `id` = ? AND `user_id` = ? AND `revoked_at` IS NULL LIMIT 1',
        [$sessionId, $userId]
    );
    if (!$row) {
        return false;
    }
    if (!empty($row['remember_selector'])) {
        $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [(string)$row['remember_selector']]);
    }
    $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ? AND `user_id` = ?', [$sessionId, $userId]);
    return true;
}

function vynx_destroy_php_session(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        setcookie(session_name(), '', vynx_cookie_options(time() - 3600));
        session_destroy();
    }
}

function vynx_restart_anonymous_session(): void
{
    vynx_destroy_php_session();
    session_id('');
    vynx_prepare_session_cookie();
    if (!session_start()) {
        throw new RuntimeException('Không thể khởi tạo phiên đăng nhập.');
    }
}

function vynx_active_sessions($db, int $userId): array
{
    return $db->get_list_safe(
        'SELECT `id`, `device_name`, `ip`, `source`, `created_at`, `last_activity_at`, `expires_at` FROM `auth_sessions` WHERE `user_id` = ? AND `revoked_at` IS NULL AND `expires_at` > NOW() AND `idle_expires_at` > NOW() ORDER BY `last_activity_at` DESC',
        [$userId]
    );
}
