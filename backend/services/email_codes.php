<?php
/* VYNX-FEATURE: EMAIL_CODE
 * Mã email không phải OTP của Google Authenticator và không tự tạo quyền đăng nhập.
 * Chỉ lưu hash mã. Xác nhận và thao tác tài khoản nằm chung transaction để không dùng lại mã.
 */
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/account_email.php';

function vynx_email_codes_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'account_email_codes'")
        && (bool)$db->get_row_safe("SHOW TABLES LIKE 'account_email_code_limits'");
}

function vynx_email_code_binding(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') throw new RuntimeException('Active session required');
    return hash('sha256', session_id());
}

function vynx_email_code_version(array $owner): string
{
    return hash('sha256', json_encode(array_map(static fn($field) => (string)($owner[$field] ?? ''),
        ['id','password','email','phone','level','banned']), JSON_THROW_ON_ERROR));
}

function vynx_email_code_payload(array $payload): string
{
    ksort($payload);
    return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

// Caller đang giữ transaction. Khóa các bucket theo cùng thứ tự để hạn chế tranh chấp giữa request đồng thời.
function vynx_email_code_limit($db, array $rules, int $now): bool
{
    ksort($rules);
    $rows = [];
    foreach ($rules as $key => [$maximum, $seconds, $cooldown]) {
        $key = hash('sha256', $key);
        $db->query_safe('INSERT IGNORE INTO account_email_code_limits (bucket_key,window_started_at,last_requested_at,request_count) VALUES (?,?,0,0)', [$key,$now]);
        $row = $db->get_row_safe('SELECT * FROM account_email_code_limits WHERE bucket_key=? FOR UPDATE', [$key]);
        $fresh = (int)$row['window_started_at'] <= $now - $seconds;
        $count = $fresh ? 0 : (int)$row['request_count'];
        if ($count >= $maximum || (int)$row['last_requested_at'] > $now - $cooldown) return false;
        $rows[] = [$key, $count + 1, $fresh ? $now : (int)$row['window_started_at']];
    }
    foreach ($rows as [$key,$count,$start]) {
        $db->update_safe('account_email_code_limits', ['window_started_at'=>$start,'last_requested_at'=>$now,'request_count'=>$count], 'bucket_key=?', [$key]);
    }
    return true;
}

function vynx_email_code_issue($db, string $purpose, string $binding, array $payload, string $email, int $userId = 0): array
{
    if (!in_array($purpose, ['reset_password','recover_username','profile_change','marketing_opt_in','verify_email'], true)
        || !preg_match('/^[a-f0-9]{64}$/D', $binding)) throw new InvalidArgumentException('Invalid verification request');
    if (!vynx_email_codes_ready($db)) throw new DomainException('Xác nhận email chưa sẵn sàng. Vui lòng liên hệ hỗ trợ.');
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) throw new InvalidArgumentException('Email không đúng định dạng.');
    if (in_array($purpose,['profile_change','marketing_opt_in','verify_email'],true) && $userId <= 0) throw new InvalidArgumentException('Authenticated owner required');
    $candidates = $userId > 0 ? [] : $db->get_list_safe('SELECT id FROM users WHERE email=? LIMIT 2', [$email]);
    $candidateId = $userId > 0 ? $userId : (count($candidates) === 1 ? (int)$candidates[0]['id'] : 0);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_BCRYPT, ['cost'=>10]);
    $id = bin2hex(random_bytes(16));
    $now = time();
    return $db->transaction(static function ($db) use ($candidateId,$userId,$purpose,$binding,$payload,$email,$code,$hash,$id,$now): array {
        $owner = $candidateId ? $db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE', [$candidateId]) : null;
        if ($owner && (!empty($owner['banned']) || ($owner['level'] ?? '') === 'ai_bot'
            || ($userId <= 0 && strtolower(trim((string)$owner['email'])) !== $email))) $owner = null;
        if (in_array($purpose,['profile_change','marketing_opt_in','verify_email'],true) && (!$owner || !filter_var($owner['email'], FILTER_VALIDATE_EMAIL))) {
            throw new DomainException('Tài khoản chưa có email nhận mã hợp lệ. Vui lòng liên hệ hỗ trợ.');
        }
        $rateEmail = $owner ? strtolower(trim((string)$owner['email'])) : $email;
        if (!vynx_email_code_limit($db, [
            'send-email:' . $rateEmail => [5,3600,60],
            'send-ip:' . vynx_request_ip() => [20,3600,0],
        ], $now)) return ['status'=>'rate_limited'];
        if ($owner) $db->query_safe('UPDATE account_email_codes SET consumed_at=? WHERE user_id=? AND purpose=? AND consumed_at IS NULL', [$now,(int)$owner['id'],$purpose]);
        $db->insert_safe('account_email_codes', [
            'id'=>$id,'user_id'=>$owner ? (int)$owner['id'] : null,'purpose'=>$purpose,
            'recipient_email'=>$owner ? $owner['email'] : null,'code_hash'=>$hash,'binding_digest'=>$binding,
            'payload_digest'=>vynx_email_code_payload($payload),'version_digest'=>$owner ? vynx_email_code_version($owner) : bin2hex(random_bytes(32)),
            'created_at'=>$now,'expires_at'=>$now+600,
        ]);
        // code/recipient là dữ liệu nội bộ để gửi SMTP, tuyệt đối không chuyển nguyên mảng này ra JSON.
        return ['status'=>'issued','id'=>$id,'code'=>$code,'recipient'=>$owner ? $owner['email'] : null];
    });
}

function vynx_email_code_deliver($db, array $issued, string $purpose, ?callable $sender = null): bool
{
    if (($issued['status'] ?? '') !== 'issued' || empty($issued['recipient'])) return false;
    $site = vynx_account_email_brand();
    $message = vynx_render_email_code($site, $issued['code'], $purpose);
    $message += ['recipient'=>$issued['recipient'],'sender_name'=>$site];
    try {
        $sent = $sender ? (bool)$sender($message) : vynx_account_email_send($db, $message);
    } catch (Throwable $error) {
        error_log('Account code email unavailable: ' . get_class($error));
        $sent = false;
    }
    if ($sent) {
        return (bool)$db->update_safe('account_email_codes', ['sent_at'=>time()], 'id=? AND consumed_at IS NULL', [$issued['id']]);
    }
    $db->update_safe('account_email_codes', ['consumed_at'=>time()], 'id=? AND consumed_at IS NULL', [$issued['id']]);
    return false;
}

function vynx_email_code_consume($db, string $id, string $code, string $purpose, string $binding, array $payload, callable $mutation, int $userId = 0): array
{
    if (!vynx_email_codes_ready($db)) throw new DomainException('Xác nhận email chưa sẵn sàng.');
    if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !preg_match('/^[0-9]{6}$/D', $code)) return ['status'=>'invalid'];
    $peek = $db->get_row_safe('SELECT user_id FROM account_email_codes WHERE id=?', [$id]);
    $ownerId = (int)($peek['user_id'] ?? 0);
    return $db->transaction(static function ($db) use ($id,$code,$purpose,$binding,$payload,$mutation,$userId,$ownerId): array {
        $now = time();
        $owner = $ownerId ? $db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE', [$ownerId]) : null;
        if (!vynx_email_code_limit($db, ['verify-ip:' . vynx_request_ip() => [50,900,0]], $now)) return ['status'=>'rate_limited'];
        $row = $db->get_row_safe('SELECT * FROM account_email_codes WHERE id=? FOR UPDATE', [$id]);
        if (!$row || !$owner || !empty($owner['banned']) || $row['consumed_at'] !== null || !$row['sent_at']
            || (int)$row['expires_at'] <= $now || (int)$row['attempts'] >= 5
            || ($userId > 0 && $ownerId !== $userId) || (in_array($purpose,['profile_change','marketing_opt_in','verify_email'],true) && $userId <= 0)
            || $row['purpose'] !== $purpose || !hash_equals($row['binding_digest'], $binding)
            || !hash_equals($row['payload_digest'], vynx_email_code_payload($payload))
            || !hash_equals($row['version_digest'], vynx_email_code_version($owner))) return ['status'=>'invalid'];
        // Lần nhập sai phải được commit, không ném exception để khỏi vô tình rollback bộ đếm.
        $attempts = (int)$row['attempts'] + 1;
        $db->update_safe('account_email_codes', ['attempts'=>$attempts], 'id=?', [$id]);
        if (!password_verify($code, $row['code_hash'])) return ['status'=>'invalid'];
        $result = $mutation($db, $owner);
        if (!is_array($result) || ($result['status'] ?? '') !== 'success') throw new RuntimeException('Account mutation did not complete');
        $db->update_safe('account_email_codes', ['consumed_at'=>$now], 'id=? AND consumed_at IS NULL', [$id]);
        return $result;
    });
}

function vynx_email_code_recover($db, string $id, string $code, string $purpose, string $binding, string $newPassword = ''): array
{
    if (!in_array($purpose, ['reset_password','recover_username'], true)) throw new InvalidArgumentException('Invalid recovery purpose');
    if ($purpose === 'reset_password' && (strlen($newPassword) < 8 || strlen($newPassword) > 128)) throw new InvalidArgumentException('Mật khẩu cần từ 8 đến 128 ký tự.');
    return vynx_email_code_consume($db,$id,$code,$purpose,$binding,[],static function ($db,$owner) use ($purpose,$newPassword): array {
        if ($purpose === 'reset_password') {
            $updated = $db->update_safe('users', [
                'password'=>vynx_password_hash($newPassword),'otp'=>null,'token_password'=>null,
                'login_attempts'=>0,'login_failure_window_started_at'=>null,'login_locked_until'=>null,
                'password_reset_digest'=>null,'password_reset_requested_at'=>null,'password_reset_expires_at'=>null,
            ], 'id=?', [(int)$owner['id']]);
            if (!$updated) throw new RuntimeException('Password reset failed');
            vynx_revoke_user_auth($db, (int)$owner['id']);
            if (function_exists('vynx_security_alerts_ready') && vynx_security_alerts_ready($db)) vynx_security_insert_event($db,$owner,'password_reset');
        }
        return ['status'=>'success','username'=>$owner['username']];
    });
}
