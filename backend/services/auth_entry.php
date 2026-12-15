<?php
// Registration and public Google sign-in share this server-side entry gate.
function vynx_auth_entry_csrf(array $input, array $session): void
{
    if (!is_string($input['csrf_token'] ?? null) || !is_string($session['csrf_token'] ?? null)
        || $session['csrf_token'] === '' || !hash_equals($session['csrf_token'], $input['csrf_token'])) {
        throw new DomainException('Phiên xác nhận đã hết hạn. Vui lòng tải lại trang.');
    }
    if (($input['accept_policies'] ?? null) !== '1') {
        throw new DomainException('Vui lòng tích đồng ý Điều khoản sử dụng và đã đọc Chính sách bảo mật.');
    }
}

function vynx_auth_entry_captcha($db, array $input, ?callable $verify = null): void
{
    $token = $input['captcha'] ?? null;
    if (!is_string($token) || trim($token) === '' || strlen($token) > 4096) {
        throw new DomainException('Vui lòng hoàn thành CAPTCHA trước khi tiếp tục.');
    }
    $secret = (string)$db->site('secret_key');
    $siteKey = (string)$db->site('site_key');
    if ($secret === '' || $siteKey === '') {
        throw new DomainException('Xác minh bảo mật chưa sẵn sàng. Vui lòng liên hệ hỗ trợ.');
    }
    $verify = $verify ?? static function (string $secret, string $token) {
        $handle = curl_init('https://www.google.com/recaptcha/api/siteverify');
        if ($handle === false) return null;
        try {
            curl_setopt_array($handle, [CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
                CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
            $raw = curl_exec($handle);
            if (curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200 || !is_string($raw) || strlen($raw) > 16384) return null;
            return json_decode($raw, true);
        } finally { curl_close($handle); }
    };
    try { $result = $verify($secret, $token); }
    catch (Throwable $error) { $result = null; }
    $host = strtolower((string)parse_url(defined('DOMAIN') ? DOMAIN : '', PHP_URL_HOST));
    $hosts = $host === '' ? [] : array_unique([$host, str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host]);
    if (!is_array($result) || ($result['success'] ?? null) !== true
        || !is_string($result['hostname'] ?? null) || !in_array(strtolower($result['hostname']), $hosts, true)) {
        throw new DomainException('CAPTCHA chưa hợp lệ hoặc đã hết hạn. Vui lòng xác minh lại.');
    }
}

function vynx_auth_referrer($db, $value): int
{
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$value)
        || (int)$value > 2147483647) return 0;
    $row = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? LIMIT 1', [(int)$value]);
    return $row && empty($row['banned']) && ($row['level'] ?? '') !== 'ai_bot' ? (int)$row['id'] : 0;
}

function vynx_auth_policy_snapshot($db): array
{
    $rows = legal_get_active_documents($db, ['terms', 'privacy']);
    $snapshot = [];
    foreach (['terms', 'privacy'] as $type) {
        $row = $rows[$type] ?? null;
        if (!$row || (int)($row['id'] ?? 0) < 1 || !is_string($row['content_hash'] ?? null)
            || !preg_match('/^[a-f0-9]{64}$/D', $row['content_hash'])) {
            throw new DomainException('Chưa tải được chính sách hiện hành. Vui lòng thử lại sau.');
        }
        $snapshot[$type] = ['id' => (int)$row['id'], 'hash' => $row['content_hash']];
    }
    return $snapshot;
}

function vynx_google_entry_begin($db, array $input, array &$session, int $now, ?callable $verify = null): array
{
    unset($session['google_oauth_entry'], $session['google_oauth_state'], $session['google_login_return']);
    vynx_auth_entry_csrf($input, $session);
    vynx_auth_entry_captcha($db, $input, $verify);
    $state = bin2hex(random_bytes(24));
    $proof = ['state' => $state, 'created_at' => $now, 'policies' => vynx_auth_policy_snapshot($db),
        'ref_id' => vynx_auth_referrer($db, $session['ref'] ?? 0)];
    $session['google_oauth_entry'] = $proof;
    return $proof;
}

function vynx_google_entry_consume($db, array &$session, string $state, int $now): array
{
    $proof = $session['google_oauth_entry'] ?? null;
    unset($session['google_oauth_entry']);
    if (!is_array($proof) || !is_string($proof['state'] ?? null) || !hash_equals($proof['state'], $state)
        || !is_int($proof['created_at'] ?? null) || $proof['created_at'] > $now || $proof['created_at'] < $now - 600
        || ($proof['policies'] ?? null) !== vynx_auth_policy_snapshot($db)) {
        throw new DomainException('Phiên xác nhận điều khoản/CAPTCHA đã hết hạn hoặc chính sách đã đổi. Vui lòng bắt đầu lại.');
    }
    $proof['ref_id'] = vynx_auth_referrer($db, $proof['ref_id'] ?? 0);
    return $proof;
}
