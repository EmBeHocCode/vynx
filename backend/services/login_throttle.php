<?php
declare(strict_types=1);

function vynx_login_throttle_date($value, DateTimeZone $zone): ?int
{
    if ($value === null) return null;
    if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$/D', $value)) {
        throw new RuntimeException('Invalid login clock');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $zone);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $value) {
        throw new RuntimeException('Invalid login clock');
    }
    return $date->getTimestamp();
}

function vynx_login_throttle_state(array $user, int $now): array
{
    if ($now < 0 || $now > 253402298699) throw new RuntimeException('Invalid login clock');
    foreach (['login_attempts','login_failure_window_started_at','login_locked_until'] as $field) {
        if (!array_key_exists($field, $user)) throw new RuntimeException('Login schema unavailable');
    }
    $count = $user['login_attempts'];
    if ($count === null && $user['login_failure_window_started_at'] === null && $user['login_locked_until'] === null) $count = 0;
    if ((!is_int($count) && (!is_string($count) || !preg_match('/^[0-9]{1,10}$/D', $count))) || (int)$count < 0 || (int)$count > 2147483647) {
        throw new RuntimeException('Invalid login counter');
    }
    $zone = new DateTimeZone(date_default_timezone_get());
    $start = vynx_login_throttle_date($user['login_failure_window_started_at'], $zone);
    $until = vynx_login_throttle_date($user['login_locked_until'], $zone);
    // Existing successful Google/OTP/Admin flows explicitly clear this counter.
    if ((int)$count === 0) return ['count'=>0,'start'=>null,'until'=>null,'locked'=>false];
    if ($start === null) {
        if ($until !== null) throw new RuntimeException('Invalid login window');
        return ['count'=>0,'start'=>null,'until'=>null,'locked'=>false];
    }
    if ($start > $now || ($until !== null && ($until < $start || $until > $start + 1800 || (int)$count < 5))) {
        throw new RuntimeException('Invalid login window');
    }
    if ($until !== null) {
        if ($now < $until) return ['count'=>(int)$count,'start'=>$start,'until'=>$until,'locked'=>true];
        return ['count'=>0,'start'=>null,'until'=>null,'locked'=>false];
    }
    if ((int)$count >= 5) throw new RuntimeException('Invalid login window');
    return $now - $start >= 900
        ? ['count'=>0,'start'=>null,'until'=>null,'locked'=>false]
        : ['count'=>(int)$count,'start'=>$start,'until'=>null,'locked'=>false];
}

function vynx_login_throttle_ready($db): void
{
    $rows = $db->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT COLUMN_NAME,DATA_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME IN ('login_attempts','login_failure_window_started_at','login_locked_until')");
    $seen = [];
    foreach ($rows as $row) {
        $name = $row['COLUMN_NAME'] ?? '';
        if (!is_string($name) || isset($seen[$name])) throw new RuntimeException('Login schema unavailable');
        if ($name === 'login_attempts') {
            if (!in_array(strtolower((string)($row['DATA_TYPE'] ?? '')), ['tinyint','smallint','mediumint','int','bigint'], true)) throw new RuntimeException('Login schema unavailable');
        } elseif (!in_array($name, ['login_failure_window_started_at','login_locked_until'], true)
            || strtolower((string)($row['DATA_TYPE'] ?? '')) !== 'datetime' || ($row['IS_NULLABLE'] ?? '') !== 'YES') {
            throw new RuntimeException('Login schema unavailable');
        }
        $seen[$name] = true;
    }
    if (count($seen) !== 3) throw new RuntimeException('Login schema unavailable');
    $rows = $db->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','auth_sessions','auth_tokens')");
    $seen = [];
    foreach ($rows as $row) {
        $name = $row['TABLE_NAME'] ?? '';
        if (!is_string($name) || !in_array($name, ['users','auth_sessions','auth_tokens'], true) || isset($seen[$name])
            || strtolower((string)($row['ENGINE'] ?? '')) !== 'innodb') throw new RuntimeException('Login transaction unavailable');
        $seen[$name] = true;
    }
    if (count($seen) !== 3) throw new RuntimeException('Login transaction unavailable');
}

function vynx_login_throttle_reset_fields(): array
{
    return ['login_attempts'=>0,'login_failure_window_started_at'=>null,'login_locked_until'=>null];
}

function vynx_login_throttle_update($db, int $id, array $fields): void
{
    // update_safe returns false for a legitimate zero-affected-row update too.
    $db->update_safe('users', $fields, '`id` = ?', [$id]);
    $saved = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT * FROM users WHERE id=? FOR UPDATE', [$id]);
    if (!$saved) throw new RuntimeException('Login update unavailable');
    foreach ($fields as $key=>$value) {
        if (!array_key_exists($key, $saved) || ($value === null ? $saved[$key] !== null : (string)$saved[$key] !== (string)$value)) {
            throw new RuntimeException('Login update unavailable');
        }
    }
}

function vynx_login_throttle_credential_digest(array $user): string
{
    return hash('sha256', json_encode([
        'vynx.password.pending.v1', (int)$user['id'], (string)$user['username'],
        (string)$user['password'], (string)$user['token'], (string)$user['status_2fa'], (string)$user['secretkey'],
    ], JSON_THROW_ON_ERROR));
}

function vynx_login_throttle_issue_locked($db, array $user, bool $remember, string $source, bool &$started): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) throw new RuntimeException('Login session unavailable');
    $started = true;
    vynx_rotate_php_session();
    $id = vynx_create_auth_session($db, (int)$user['id'], $source);
    if ($remember) {
        $cookie = vynx_issue_remember_token($db, (int)$user['id']);
        $selector = explode('.', $cookie, 2)[0];
        if (!$db->update_safe('auth_sessions', ['remember_selector'=>$selector], '`id` = ?', [$id])) {
            throw new RuntimeException('Login session unavailable');
        }
    }
    return ['status'=>'success','user'=>$user,'authSessionId'=>$id];
}

function vynx_login_throttle_cleanup(bool $started): void
{
    if (!$started) return;
    unset($_SESSION['user'], $_SESSION['auth_user_id'], $_SESSION['auth_session_id'], $_SESSION['auth_last_sync'], $_SESSION['pending_2fa']);
    try { vynx_clear_remember_cookie(); } catch (Throwable $ignored) { }
}

function vynx_login_throttle_audit($db, int $userId, string $action): void
{
    try {
        $db->transaction(static function ($db) use ($userId,$action): void {
            $db->insert_safe('logs', [
                'user_id'=>$userId, 'ip'=>vynx_request_ip(),
                'device'=>(string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                'create_date'=>date('Y-m-d H:i:s'), 'action'=>$action,
            ]);
        });
    } catch (Throwable $ignored) { }
}

function vynx_login_throttle_observers_ready($db): bool
{
    if (!function_exists('vynx_security_alerts_ready')) return false;
    // Warm its existing per-DB WeakMap under a transaction: SQL errors throw here,
    // rather than DB::safe_query_error terminating the committed login response.
    try {
        return $db->transaction(static fn($db): bool => vynx_security_alerts_ready($db));
    } catch (Throwable $ignored) { return false; }
}

function vynx_login_throttle_publish($db, array $result): array
{
    if (($result['status'] ?? '') !== 'success') return $result;
    $_SESSION['user'] = (string)$result['user']['username'];
    $_SESSION['auth_user_id'] = (int)$result['user']['id'];
    $_SESSION['auth_session_id'] = (int)$result['authSessionId'];
    $_SESSION['auth_last_sync'] = time();
    unset($_SESSION['pending_2fa']);
    // Observation is post-commit; it must never turn a committed login into failure.
    if (function_exists('vynx_security_after_login') && vynx_login_throttle_observers_ready($db)) {
        try { vynx_security_after_login($db, $result['user']); } catch (Throwable $ignored) { }
    }
    vynx_login_throttle_audit($db, (int)$result['user']['id'], 'Đăng nhập bằng tài khoản đã xác minh');
    return $result;
}

/** Returns private server-side data. Never serialize the result directly to a client. */
function vynx_login_throttle_attempt($db, string $username, string $password, bool $remember = false, ?int $now = null): array
{
    $now = $now ?? time();
    $started = false;
    try {
        $result = $db->transaction(static function ($db) use ($username,$password,$remember,$now,&$started): array {
            vynx_login_throttle_ready($db);
            $hint = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id FROM users WHERE username=? LIMIT 1', [$username]);
            if (!$hint) return ['status'=>'invalid'];
            $id = filter_var($hint['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
            if ($id === false) throw new RuntimeException('Invalid login identity');
            // The unindexed username scan is not a locking/authorization read.
            // Recheck BOTH predicates using the PK lock and the database collation.
            $user = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT * FROM users WHERE id=? AND username=? FOR UPDATE', [$id,$username]);
            if (!$user || (int)($user['banned'] ?? 1) !== 0) return ['status'=>'invalid'];
            $state = vynx_login_throttle_state($user, $now);
            if ($state['locked']) return ['status'=>'locked'];
            if (!vynx_password_verify_user($db, $user, $password, true)) {
                $count = $state['count'] + 1;
                $start = $state['start'] ?? $now;
                vynx_login_throttle_update($db, (int)$user['id'], [
                    'login_attempts'=>$count,
                    'login_failure_window_started_at'=>date('Y-m-d H:i:s', $start),
                    'login_locked_until'=>$count >= 5 ? date('Y-m-d H:i:s', $now+900) : null,
                ]);
                return ['status'=>$count >= 5 ? 'locked' : 'invalid','notify'=>$count === 5 ? $user : null];
            }
            $fresh = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT * FROM users WHERE id=? FOR UPDATE', [(int)$user['id']]);
            if (!$fresh || (int)$fresh['banned'] !== 0 || !vynx_password_verify($password, (string)$fresh['password'])) throw new RuntimeException('Login identity changed');
            vynx_login_throttle_update($db, (int)$fresh['id'], vynx_login_throttle_reset_fields());
            if ((int)$fresh['status_2fa'] === 1) {
                if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') throw new RuntimeException('Login session unavailable');
                return ['status'=>'verify','user'=>$fresh,'pending'=>[
                    'user_id'=>(int)$fresh['id'],'remember'=>$remember,'created_at'=>$now,
                    'login_source'=>'password','login_throttle_version'=>1,
                    'credential_digest'=>vynx_login_throttle_credential_digest($fresh),
                    'session_digest'=>hash('sha256', session_id()),
                ]];
            }
            vynx_login_throttle_update($db, (int)$fresh['id'], ['device'=>(string)($_SERVER['HTTP_USER_AGENT'] ?? ''),'time_session'=>$now]);
            return vynx_login_throttle_issue_locked($db, $fresh, $remember, 'password', $started);
        });
    } catch (Throwable $ignored) {
        vynx_login_throttle_cleanup($started);
        return ['status'=>'unavailable'];
    }
    if (!empty($result['notify']) && function_exists('vynx_security_alert') && vynx_login_throttle_observers_ready($db)) {
        try { vynx_security_alert($db, $result['notify'], 'login_failures'); } catch (Throwable $ignored) { }
    }
    unset($result['notify']);
    return vynx_login_throttle_publish($db, $result);
}

function vynx_login_throttle_complete_2fa($db, array $pending, string $token, string $code, callable $verify, ?int $now = null): array
{
    $now = $now ?? time();
    $started = false;
    try {
        $result = $db->transaction(static function ($db) use ($pending,$token,$code,$verify,$now,&$started): array {
            vynx_login_throttle_ready($db);
            $issued = $pending['created_at'] ?? null;
            if (!is_int($issued) || $issued > $now || $now-$issued > 300 || !is_int($pending['user_id'] ?? null) || $pending['user_id'] <= 0) return ['status'=>'invalid'];
            $user = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT * FROM users WHERE id=? FOR UPDATE', [$pending['user_id']]);
            if (!$user || (int)($user['banned'] ?? 1) !== 0 || (int)($user['status_2fa'] ?? 0) !== 1 || !hash_equals((string)$user['token'], $token)) return ['status'=>'invalid'];
            if (($pending['login_source'] ?? '') === 'password') {
                if (($pending['login_throttle_version'] ?? null) !== 1 || !is_string($pending['credential_digest'] ?? null) || !is_string($pending['session_digest'] ?? null)
                    || !hash_equals(vynx_login_throttle_credential_digest($user), $pending['credential_digest'])
                    || !hash_equals(hash('sha256', session_id()), $pending['session_digest'])) return ['status'=>'invalid'];
            } elseif (($pending['login_source'] ?? '') !== 'google') return ['status'=>'invalid'];
            if ($verify((string)$user['secretkey'], $code) !== true) return ['status'=>'invalid','auditOtpUserId'=>(int)$user['id']];
            vynx_login_throttle_update($db, (int)$user['id'], vynx_login_throttle_reset_fields());
            return vynx_login_throttle_issue_locked($db, $user, !empty($pending['remember']), 'password-2fa', $started);
        });
    } catch (Throwable $ignored) {
        vynx_login_throttle_cleanup($started);
        return ['status'=>'unavailable'];
    }
    if (isset($result['auditOtpUserId'])) {
        vynx_login_throttle_audit($db, $result['auditOtpUserId'], '[Warning] Mã xác minh hai bước không hợp lệ');
        unset($result['auditOtpUserId']);
    }
    return vynx_login_throttle_publish($db, $result);
}
