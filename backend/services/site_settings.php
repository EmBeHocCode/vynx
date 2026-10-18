<?php
function vynx_home_notice(string $html): string
{
    $visible = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $visible = trim((string)preg_replace('/[\s\x{00A0}]+/u', ' ', $visible));
    return $visible === 'Hệ thống giải captcha tự động' ? '' : $html;
}

function vynx_settings_groups(): array
{
    return [
        'general' => ['title', 'author', 'description', 'keywords', 'timezone', 'email', 'hotline', 'telegram', 'zalo', 'notice_home', 'popup_home', 'page_policy', 'custom_cursor_status'],
        'connections' => ['database_admin_url', 'smtp_status', 'smtp_host', 'smtp_encryption', 'smtp_port', 'email_smtp', 'pass_email_smtp', 'telegram_status', 'telegram_token', 'telegram_chat_id', 'google_analytics_status', 'google_analytics_id', 'google_app_id', 'google_app_secret', 'status_captcha', 'site_key', 'secret_key'],
        'templates' => ['noti_recharge', 'noti_action', 'noti_affiliate_withdraw'],
        'bank' => ['bank_status', 'prefix_autobank', 'sepay_webhook_api_key', 'bank_min', 'bank_max', 'bank_notice'],
        'card' => ['card_status', 'card_partner_id', 'card_partner_key', 'card_ck', 'card_url_api', 'card_notice'],
    ];
}

function vynx_database_admin_url(string $value): string
{
    if ($value === '' || strlen($value) > 2048 || !filter_var($value, FILTER_VALIDATE_URL)) return '';
    $parts = parse_url($value);
    if ($parts === false || isset($parts['user']) || isset($parts['pass'])) return '';
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    if ($scheme === 'https' || ($scheme === 'http' && in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true))) return $value;
    return '';
}

function vynx_settings_values(array $post, array $stored = []): array
{
    $groups = vynx_settings_groups();
    $group = $post['settings_group'] ?? '';
    if (!is_string($group) || !isset($groups[$group])) throw new InvalidArgumentException('Nhóm cài đặt không hợp lệ.');
    $values = [];
    foreach ($groups[$group] as $key) {
        if (!array_key_exists($key, $post)) continue;
        if (!is_string($post[$key])) throw new InvalidArgumentException('Dữ liệu cài đặt không hợp lệ.');
        $values[$key] = $post[$key];
    }
    if ($group === 'connections') {
        foreach (['google_app_id', 'google_app_secret'] as $key) {
            if (isset($values[$key])) $values[$key] = trim($values[$key]);
        }
        if (($values['google_app_secret'] ?? null) === '') unset($values['google_app_secret']);
        $googleId = $values['google_app_id'] ?? (string)($stored['google_app_id'] ?? '');
        $googleSecret = $values['google_app_secret'] ?? (string)($stored['google_app_secret'] ?? '');
        if (isset($values['google_app_id']) && $googleId !== '' && (strlen($googleId) > 255 || !preg_match('/^[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D', $googleId))) {
            throw new InvalidArgumentException('Google Client ID phải có đuôi .apps.googleusercontent.com.');
        }
        if (isset($values['google_app_secret']) && !preg_match('/^[\x21-\x7e]{8,512}$/D', $values['google_app_secret'])) {
            throw new InvalidArgumentException('Google Client Secret không hợp lệ, vui lòng sao chép lại từ Google Cloud.');
        }
        if (array_key_exists('google_app_id', $values) || array_key_exists('google_app_secret', $values)) {
            if (($googleId === '' && $googleSecret !== '') || ($googleId !== '' && $googleSecret === '')) {
                throw new InvalidArgumentException('Cần điền đủ Google Client ID và Client Secret.');
            }
            if ($googleId !== (string)($stored['google_app_id'] ?? '') && !isset($values['google_app_secret'])) {
                throw new InvalidArgumentException('Khi đổi Google Client ID, cần nhập Client Secret mới của cùng Client.');
            }
        }
    }
    $submitted = $values;
    $values = array_replace(array_intersect_key($stored, array_flip($groups[$group])), $values);
    if (isset($values['database_admin_url']) && $values['database_admin_url'] !== '' && vynx_database_admin_url($values['database_admin_url']) === '') throw new InvalidArgumentException('URL database phải dùng HTTPS hoặc HTTP localhost, không chứa tài khoản hay mật khẩu.');
    foreach (['custom_cursor_status', 'smtp_status', 'telegram_status', 'google_analytics_status', 'status_captcha', 'card_status', 'bank_status'] as $key) {
        if (isset($values[$key]) && !in_array($values[$key], ['0', '1'], true)) throw new InvalidArgumentException('Trạng thái bật/tắt không hợp lệ.');
    }
    if (isset($values['timezone']) && !in_array($values['timezone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) throw new InvalidArgumentException('Múi giờ không hợp lệ.');
    foreach (['email', 'email_smtp'] as $key) {
        if (!empty($values[$key]) && !filter_var($values[$key], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email không hợp lệ.');
    }
    foreach (['telegram', 'zalo'] as $key) {
        if (empty($values[$key])) continue;
        if ($key === 'zalo' && preg_match('/^\+?[0-9]{8,15}$/', $values[$key])) continue;
        if (!filter_var($values[$key], FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($values[$key], PHP_URL_SCHEME)), ['http', 'https'], true)) throw new InvalidArgumentException('Liên kết liên hệ phải là URL http/https hợp lệ.');
    }
    if (isset($values['smtp_port']) && (!ctype_digit($values['smtp_port']) || (int)$values['smtp_port'] < 1 || (int)$values['smtp_port'] > 65535)) throw new InvalidArgumentException('Cổng SMTP không hợp lệ.');
    if (isset($values['smtp_encryption']) && !in_array($values['smtp_encryption'], ['', 'tls', 'ssl'], true)) throw new InvalidArgumentException('SMTP Encryption chỉ nhận tls, ssl hoặc để trống.');
    if (($values['google_analytics_status'] ?? '0') === '1' && !preg_match('/^G-[A-Z0-9]+$/', $values['google_analytics_id'] ?? '')) throw new InvalidArgumentException('Google Analytics ID phải có dạng G-XXXXXXXX.');
    foreach (['smtp_status' => ['smtp_host', 'email_smtp', 'pass_email_smtp'], 'telegram_status' => ['telegram_token', 'telegram_chat_id'], 'status_captcha' => ['site_key', 'secret_key']] as $flag => $required) {
        if (($values[$flag] ?? '0') !== '1') continue;
        foreach ($required as $key) {
            if (trim($values[$key] ?? '') === '') throw new InvalidArgumentException('Cần điền đủ cấu hình trước khi bật ' . $flag . '.');
        }
    }
    foreach (['bank_min', 'bank_max', 'card_ck'] as $key) {
        if (isset($values[$key]) && (!is_numeric($values[$key]) || (float)$values[$key] < 0)) throw new InvalidArgumentException('Giá trị nạp tiền phải là số không âm.');
    }
    if (isset($values['bank_min'], $values['bank_max']) && (float)$values['bank_max'] > 0 && (float)$values['bank_min'] > (float)$values['bank_max']) throw new InvalidArgumentException('Mức nạp tối thiểu không được lớn hơn mức tối đa.');
    if (isset($values['card_ck']) && (float)$values['card_ck'] > 100) throw new InvalidArgumentException('Chiết khấu thẻ phải từ 0 đến 100.');
    if (!empty($values['card_url_api']) && (!filter_var($values['card_url_api'], FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($values['card_url_api'], PHP_URL_SCHEME)), ['http', 'https'], true))) throw new InvalidArgumentException('URL API thẻ không hợp lệ.');
    return $submitted;
}

function vynx_settings_save($db, array $post, string $role, string $sessionToken): void
{
    if ($role !== 'admin' || $sessionToken === '' || !is_string($post['csrf_token'] ?? null) || !hash_equals($sessionToken, $post['csrf_token'])) throw new RuntimeException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
    $group = $post['settings_group'] ?? '';
    if (!is_string($group) || !isset(vynx_settings_groups()[$group])) throw new InvalidArgumentException('Nhóm cài đặt không hợp lệ.');
    $stored = [];
    foreach (vynx_settings_groups()[$group] as $key) {
        $value = $db->site($key);
        if ($value !== null) $stored[$key] = $value;
    }
    $values = vynx_settings_values($post, $stored);
    if (array_key_exists('page_policy', $values)) legal_ensure_storage($db);
    if (!$db->query('START TRANSACTION')) throw new RuntimeException('Không thể bắt đầu lưu cài đặt.');
    try {
        if ($group === 'connections' && (array_key_exists('google_app_id', $post) || array_key_exists('google_app_secret', $post))) {
            // Validate the pair again under locks so a stale form cannot combine different clients.
            foreach (['google_app_id', 'google_app_secret'] as $key) {
                $option = $db->get_row_safe('SELECT `id`, `value` FROM `options` WHERE `key` = ? FOR UPDATE', [$key]);
                $stored[$key] = (string)($option['value'] ?? '');
            }
            $values = vynx_settings_values($post, $stored);
        }
        foreach ($values as $key => $value) {
            $existing = $db->get_row_safe('SELECT `id`, `value` FROM `options` WHERE `key` = ? FOR UPDATE', [$key]);
            if ($existing && (string)$existing['value'] === $value) continue;
            $saved = $existing
                ? $db->update_safe('options', ['value' => $value], '`key` = ?', [$key])
                : $db->query_safe('INSERT INTO `options` (`key`, `value`) VALUES (?, ?)', [$key, $value]);
            if (!$saved) throw new RuntimeException('Không thể lưu cài đặt.');
        }
        if (array_key_exists('page_policy', $values)) legal_publish_admin_privacy($db, $values['page_policy']);
        if (!$db->query('COMMIT')) throw new RuntimeException('Không thể hoàn tất lưu cài đặt.');
    } catch (Throwable $error) {
        $db->query('ROLLBACK');
        throw $error;
    }
}

function vynx_settings_form_value($db, array $post, string $group, string $key, string $fallback = ''): string
{
    if ($key === 'google_app_secret') return '';
    if (($post['settings_group'] ?? '') === $group && in_array($key, vynx_settings_groups()[$group] ?? [], true) && is_string($post[$key] ?? null)) return $post[$key];
    return (string)($db->site($key) ?? $fallback);
}

function vynx_smtp_config($db): array
{
    return [
        'enabled' => (string)$db->site('smtp_status') === '1',
        'host' => (string)($db->site('smtp_host') ?? 'smtp.gmail.com'),
        'encryption' => (string)($db->site('smtp_encryption') ?? 'tls'),
        'port' => (int)($db->site('smtp_port') ?? 587),
        'username' => (string)$db->site('email_smtp'),
        'password' => (string)$db->site('pass_email_smtp'),
    ];
}

function vynx_bank_form_config($db): array
{
    return [
        'enabled' => (string)($db->site('bank_status') ?? '1') === '1',
        'min' => max(1, (int)($db->site('bank_min') ?? 1000)),
        'max' => max(0, (int)$db->site('bank_max')),
    ];
}

function vynx_telegram_template($db, string $key, array $values): string
{
    $replacements = [];
    foreach ($values as $name => $value) $replacements['{' . $name . '}'] = htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return strtr((string)$db->site($key), $replacements);
}
