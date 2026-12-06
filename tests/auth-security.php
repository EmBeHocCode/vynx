<?php
$_SERVER['QUERY_STRING'] = '';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0';
require dirname(__DIR__) . '/backend/services/functions.php';
require dirname(__DIR__) . '/backend/services/auth_security.php';

final class AuthFixture
{
    public array $users = [];
    public array $tokens = [];
    public array $sessions = [];
    public int $lastId = 0;
    public string $failInsertTable = '';
    public bool $simulateConcurrentPasswordChange = false;
    public bool $failRevocation = false;

    public function transaction(callable $callback)
    {
        $snapshot = [$this->users, $this->tokens, $this->sessions];
        try {
            return $callback($this);
        } catch (Throwable $error) {
            [$this->users, $this->tokens, $this->sessions] = $snapshot;
            throw $error;
        }
    }

    public function insert_safe($table, $data)
    {
        if ($this->failInsertTable === $table) return false;
        $data['id'] = ++$this->lastId;
        if ($table === 'auth_tokens') $this->tokens[$data['id']] = $data;
        elseif ($table === 'auth_sessions') $this->sessions[$data['id']] = $data;
        else throw new RuntimeException('Unexpected insert ' . $table);
        return true;
    }
    public function get_id_insert() { return $this->lastId; }
    public function update_safe($table, $data, $where, $params)
    {
        if ($table === 'users') {
            $id = (int)$params[0];
            if (str_contains($where, '`password` = ?')) {
                if ($this->simulateConcurrentPasswordChange) {
                    $this->users[$id]['password'] = vynx_password_hash('concurrent-new-password');
                }
                if (!hash_equals((string)$this->users[$id]['password'], (string)$params[1])) return false;
            }
            if (str_contains($where, '`password_reset_digest` = ?')
                && !hash_equals((string)($this->users[$id]['password_reset_digest'] ?? ''), (string)$params[1])) return false;
            if (str_contains($where, '`otp` = ?')
                && !hash_equals((string)($this->users[$id]['otp'] ?? ''), (string)$params[1])) return false;
            $this->users[$id] = array_replace($this->users[$id], $data);
            return true;
        }
        if ($table === 'auth_sessions') {
            $id = (int)$params[0];
            $this->sessions[$id] = array_replace($this->sessions[$id], $data);
            return true;
        }
        throw new RuntimeException('Unexpected update ' . $table);
    }
    public function get_row_safe($sql, $params)
    {
        if (str_contains($sql, 'FROM `users`') && str_contains($sql, '`password_reset_digest` =')) {
            foreach ($this->users as $row) if (($row['password_reset_digest'] ?? null) === $params[0]) return $row;
            return false;
        }
        if (str_contains($sql, 'FROM `users`') && str_contains($sql, '`otp` =')) {
            foreach ($this->users as $row) if (($row['password_reset_digest'] ?? null) === null && ($row['otp'] ?? null) === $params[0]) return $row;
            return false;
        }
        if (str_contains($sql, 'FROM `users`')) return $this->users[(int)$params[0]] ?? false;
        if (str_contains($sql, 'FROM `auth_tokens`') && str_contains($sql, '`selector`')) {
            foreach ($this->tokens as $row) if (($row['selector'] ?? null) === $params[0] && empty($row['revoked_at'])) return $row;
            return false;
        }
        if (str_contains($sql, 'FROM `auth_tokens`') && str_contains($sql, '`token` =')) {
            foreach ($this->tokens as $row) {
                if (($row['token'] ?? null) !== $params[0]) continue;
                if (str_contains($sql, '`selector` IS NULL') && ($row['selector'] ?? null) !== null) continue;
                if (str_contains($sql, '`token_digest` IS NULL') && ($row['token_digest'] ?? null) !== null) continue;
                return $row;
            }
            return false;
        }
        if (str_contains($sql, 'FROM `auth_sessions`')) {
            $row = $this->sessions[(int)$params[0]] ?? false;
            if ($row && count($params) > 1 && (int)$row['user_id'] !== (int)$params[1]) return false;
            return $row;
        }
        return false;
    }
    public function get_list_safe($sql, $params) { return array_values($this->sessions); }
    public function query_safe($sql, $params = [])
    {
        if ($this->failRevocation && (str_contains($sql, 'UPDATE `auth_tokens`') || str_contains($sql, 'UPDATE `auth_sessions`'))
            && str_contains($sql, '`user_id` = ?')) {
            throw new RuntimeException('Simulated revocation failure');
        }
        if (str_contains($sql, 'UPDATE `auth_tokens`') && str_contains($sql, '`id` =')) {
            $id = (int)$params[count($params) - 1];
            if (!isset($this->tokens[$id])) return false;
            if (str_contains($sql, '`expires_at` > NOW()')) {
                $row = $this->tokens[$id];
                if (!empty($row['revoked_at']) || strtotime((string)$row['expires_at']) <= time() || (!empty($row['idle_expires_at']) && strtotime((string)$row['idle_expires_at']) <= time())) return false;
            }
            $this->tokens[$id]['revoked_at'] = date('Y-m-d H:i:s');
        } elseif (str_contains($sql, 'UPDATE `auth_tokens`') && str_contains($sql, '`selector` =')) {
            foreach ($this->tokens as &$row) if (($row['selector'] ?? null) === $params[0]) $row['revoked_at'] = date('Y-m-d H:i:s');
        } elseif (str_contains($sql, 'UPDATE `auth_sessions`') && str_contains($sql, '`id` =')) {
            $id = (int)$params[count($params) - 1];
            if (isset($this->sessions[$id])) $this->sessions[$id]['revoked_at'] = date('Y-m-d H:i:s');
        }
        return true;
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    vynx_prepare_session_cookie();
    session_start();
}

$checks = [];
$legacyPassword = "  Legacy'Pass<script>alert(1)</script>  ";
$legacyHash = vynx_legacy_password_hash($legacyPassword);
$legacy = null;
$checks['legacy SHA-1 accepts the historical Anti_xss transformation'] = vynx_password_verify($legacyPassword, $legacyHash, $legacy) && $legacy === true;
$checks['legacy SHA-1 rejects an incorrect password'] = !vynx_password_verify($legacyPassword . 'x', $legacyHash);

$modernPassword = "  New'Pass<script>kept-raw</script>  ";
$modernHash = vynx_password_hash($modernPassword);
$checks['new password hash verifies the exact raw password'] = vynx_password_verify($modernPassword, $modernHash, $legacy) && $legacy === false;
$checks['new password hash does not verify the legacy-sanitized value'] = !vynx_password_verify(Anti_xss($modernPassword), $modernHash);
$checks['preferred hash is Argon2id when this runtime supports it'] = !defined('PASSWORD_ARGON2ID') || !in_array('argon2id', password_algos(), true) || str_starts_with($modernHash, '$argon2id$');

$db = new AuthFixture();
$db->users[7] = ['id' => 7, 'username' => 'legacy-user', 'password' => $legacyHash, 'banned' => 0];
$checks['successful legacy login upgrades the stored hash'] = vynx_password_verify_user($db, $db->users[7], $legacyPassword) && !preg_match('/^[a-f0-9]{40}$/i', $db->users[7]['password']) && password_verify($legacyPassword, $db->users[7]['password']);

$casDb = new AuthFixture();
$casDb->users[9] = ['id' => 9, 'username' => 'race-user', 'password' => $legacyHash, 'banned' => 0];
$casDb->simulateConcurrentPasswordChange = true;
$checks['legacy rehash uses password compare-and-swap'] = vynx_password_verify_user($casDb, $casDb->users[9], $legacyPassword) && password_verify('concurrent-new-password', $casDb->users[9]['password']) && !password_verify($legacyPassword, $casDb->users[9]['password']);

$passwordCasDb = new AuthFixture();
$passwordCasDb->users[10] = ['id' => 10, 'username' => 'password-cas', 'password' => vynx_password_hash('old-password'), 'banned' => 0];
$passwordCasDb->simulateConcurrentPasswordChange = true;
$checks['password change compare-and-swap rejects a concurrent password replacement'] = !vynx_change_password_atomic($passwordCasDb, 10, $passwordCasDb->users[10]['password'], 'requested-new-password') && password_verify('concurrent-new-password', $passwordCasDb->users[10]['password']);

$resetToken = bin2hex(random_bytes(32));
$resetDb = new AuthFixture();
$resetDb->users[11] = [
    'id' => 11,
    'username' => 'reset-once',
    'password' => vynx_password_hash('old-password'),
    'otp' => null,
    'password_reset_digest' => hash('sha256', $resetToken),
    'password_reset_requested_at' => date('Y-m-d H:i:s'),
    'password_reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
    'time_session' => time(),
    'banned' => 0,
];
$firstReset = vynx_consume_password_reset($resetDb, $resetToken, 'first-new-password');
$secondReset = vynx_consume_password_reset($resetDb, $resetToken, 'second-new-password');
$checks['password reset token is consumed exactly once'] = ($firstReset['status'] ?? '') === 'success' && ($secondReset['status'] ?? '') === 'invalid' && password_verify('first-new-password', $resetDb->users[11]['password']);

$rollbackToken = bin2hex(random_bytes(32));
$rollbackDb = new AuthFixture();
$rollbackDb->users[12] = [
    'id' => 12,
    'username' => 'reset-rollback',
    'password' => vynx_password_hash('old-password'),
    'otp' => null,
    'password_reset_digest' => hash('sha256', $rollbackToken),
    'password_reset_requested_at' => date('Y-m-d H:i:s'),
    'password_reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
    'time_session' => time(),
    'banned' => 0,
];
$rollbackDb->failRevocation = true;
try { vynx_consume_password_reset($rollbackDb, $rollbackToken, 'must-roll-back'); $checks['password reset rolls back when session revocation fails'] = false; }
catch (RuntimeException $error) { $checks['password reset rolls back when session revocation fails'] = password_verify('old-password', $rollbackDb->users[12]['password']) && $rollbackDb->users[12]['password_reset_digest'] === hash('sha256', $rollbackToken); }

$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
unset($_SERVER['HTTPS'], $_SERVER['SERVER_PORT']);
$checks['untrusted forwarded HTTPS header is ignored'] = !vynx_request_is_https();
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$checks['loopback reverse proxy HTTPS header is accepted'] = vynx_request_is_https();
$cookieOptions = vynx_cookie_options(time() + 60);
$checks['auth cookies are HttpOnly, SameSite Lax and Secure behind trusted HTTPS proxy'] = $cookieOptions['httponly'] && $cookieOptions['samesite'] === 'Lax' && $cookieOptions['secure'];

$cookie = vynx_issue_remember_token($db, 7);
[$selector, $secret] = explode('.', $cookie, 2);
$tokenRow = end($db->tokens);
$checks['remember cookie has selector and independent secret'] = preg_match('/^[a-f0-9]{18}$/', $selector) && preg_match('/^[a-f0-9]{64}$/', $secret);
$checks['remember storage contains only a digest'] = $tokenRow['token_digest'] === hash('sha256', $secret) && $tokenRow['token'] === $tokenRow['token_digest'] && !str_contains(json_encode($tokenRow), $secret) && !str_contains(json_encode($tokenRow), $cookie);
$checks['modern remember digest cannot be replayed as a legacy cookie'] = vynx_redeem_remember_token($db, (string)$tokenRow['token']) === false;

$claimCookie = vynx_issue_remember_token($db, 7);
$claimSelector = explode('.', $claimCookie, 2)[0];
$claimId = 0;
foreach ($db->tokens as $id => $row) if (($row['selector'] ?? '') === $claimSelector) $claimId = $id;
$checks['remember token claim is single-use under competing calls'] = vynx_claim_remember_token($db, $claimId) && !vynx_claim_remember_token($db, $claimId);

$validCookie = vynx_issue_remember_token($db, 7);
$validSelector = explode('.', $validCookie, 2)[0];
$validTokenId = 0;
foreach ($db->tokens as $id => $row) if (($row['selector'] ?? '') === $validSelector) $validTokenId = $id;
$redeemedUser = vynx_redeem_remember_token($db, $validCookie);
$checks['valid remember token is rotated into a tracked PHP session'] = (int)($redeemedUser['id'] ?? 0) === 7 && !empty($db->tokens[$validTokenId]['revoked_at']) && (int)($_SESSION['auth_user_id'] ?? 0) === 7 && (int)($_SESSION['auth_session_id'] ?? 0) > 0;
$checks['malformed remember token is rejected'] = vynx_redeem_remember_token($db, 'not-a-token') === false;
$trackedSessionId = (int)($_SESSION['auth_session_id'] ?? 0);
$db->sessions[$trackedSessionId]['idle_expires_at'] = date('Y-m-d H:i:s', time() - 1);
$checks['expired device session is rejected on backend validation'] = !vynx_validate_auth_session($db, 7);
unset($_SESSION['auth_session_id'], $_SESSION['auth_last_sync']);
$checks['untracked legacy PHP session must sign in again'] = !vynx_validate_auth_session($db, 7) && empty($_SESSION['auth_session_id']);

$tokenRow['expires_at'] = date('Y-m-d H:i:s', time() - 1);
$db->tokens[$tokenRow['id']] = $tokenRow;
$checks['expired remember token is rejected'] = vynx_redeem_remember_token($db, $cookie) === false;

$revokedCookie = vynx_issue_remember_token($db, 7);
[$revokedSelector] = explode('.', $revokedCookie, 2);
foreach ($db->tokens as &$row) if (($row['selector'] ?? '') === $revokedSelector) $row['revoked_at'] = date('Y-m-d H:i:s');
$checks['revoked remember token is rejected'] = vynx_redeem_remember_token($db, $revokedCookie) === false;

$failedInsertDb = new AuthFixture();
$failedInsertDb->lastId = 77;
$failedInsertDb->failInsertTable = 'auth_sessions';
try { vynx_create_auth_session($failedInsertDb, 7); $checks['failed session insert cannot reuse a stale insert ID'] = false; }
catch (RuntimeException $error) { $checks['failed session insert cannot reuse a stale insert ID'] = $failedInsertDb->lastId === 77; }
$failedInsertDb->failInsertTable = 'auth_tokens';
try { vynx_issue_remember_token($failedInsertDb, 7); $checks['failed remember insert cannot issue a cookie'] = false; }
catch (RuntimeException $error) { $checks['failed remember insert cannot issue a cookie'] = $failedInsertDb->lastId === 77; }

$sessionSource = file_get_contents(dirname(__DIR__) . '/backend/services/auth_security.php');
$migration = file_get_contents(dirname(__DIR__) . '/backend/migrations/20261007_auth_security_sessions.sql');
$checks['session records store only a digest of PHP session IDs'] = str_contains($sessionSource, "hash('sha256', session_id())") && !str_contains($migration, '`session_id`');
$securityPage = file_get_contents(dirname(__DIR__) . '/frontend/pages/account/security.php');
$checks['device session UI is backed by list and revoke service calls'] = str_contains($securityPage, 'vynx_active_sessions') && str_contains($securityPage, 'vynx_revoke_session_by_id') && str_contains($securityPage, 'vynx_revoke_other_sessions');
$checks['migration provides remember digest, idle expiry and revocable device sessions'] = str_contains($migration, '`token_digest`') && str_contains($migration, '`idle_expires_at`') && str_contains($migration, 'CREATE TABLE IF NOT EXISTS `auth_sessions`') && str_contains($migration, '`revoked_at`');
$checks['password reset migration has a digest and independent expiry'] = str_contains($migration, '`password_reset_digest`') && str_contains($migration, '`password_reset_expires_at`');

$ownedControllers = [
    'login.php', 'register.php', 'google.php', 'forgotpasword.php', 'updatepassword.php', 'authenticator.php',
];
$ownedSource = '';
foreach ($ownedControllers as $file) $ownedSource .= file_get_contents(dirname(__DIR__) . '/backend/controllers/client/' . $file);
$checks['owned auth controllers no longer create SHA-1 passwords'] = !str_contains($ownedSource, 'sha1(');
$checks['2FA and Google login establish rotated tracked sessions'] = str_contains($ownedSource, 'vynx_establish_authenticated_session') && str_contains($ownedSource, 'google_oauth_state') && str_contains($ownedSource, 'pending_2fa');
$checks['password reset and change revoke existing authentication'] = substr_count($sessionSource, 'vynx_revoke_user_auth') >= 3;
$checks['password reset stores a digest rather than the emailed token'] = str_contains($ownedSource, 'vynx_issue_password_reset') && str_contains($sessionSource, "hash('sha256', \$token)") && str_contains($sessionSource, '`password_reset_digest` = ?');
require_once dirname(__DIR__) . '/backend/services/login_throttle.php';
$loginClock = 1796450000;
$temporaryLock = [
    'login_attempts' => 5,
    'login_failure_window_started_at' => date('Y-m-d H:i:s', $loginClock),
    'login_locked_until' => date('Y-m-d H:i:s', $loginClock + 900),
];
$checks['temporary login lock and reset rate limits remain enforced'] =
    str_contains($ownedSource, 'vynx_login_throttle_attempt(')
    && vynx_login_throttle_state($temporaryLock, $loginClock + 1)['locked']
    && !vynx_login_throttle_state($temporaryLock, $loginClock + 900)['locked']
    && str_contains($sessionSource, '$now - 300');
$checks['reset links have a one-hour expiry check'] = str_contains($sessionSource, '$now + 3600') && str_contains($sessionSource, '$expiresAt <= time()');

$oldSessionId = session_id();
$_SESSION['user'] = 'expired-user';
$_SESSION['csrf_token'] = 'expired-token';
vynx_restart_anonymous_session();
$anonymousSessionId = session_id();
$checks['expired login session is replaced by an active anonymous session'] = session_status() === PHP_SESSION_ACTIVE && $anonymousSessionId !== '' && $anonymousSessionId !== $oldSessionId && empty($_SESSION);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$anonymousToken = $_SESSION['csrf_token'];
session_write_close();
session_id($anonymousSessionId);
session_start();
$checks['anonymous login CSRF token persists across requests'] = hash_equals($anonymousToken, (string)($_SESSION['csrf_token'] ?? '')) && !isset($_SESSION['user']);
vynx_destroy_php_session();

$output = '';
foreach ($checks as $name => $passed) $output .= ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
echo $output;
exit(in_array(false, $checks, true) ? 1 : 0);
