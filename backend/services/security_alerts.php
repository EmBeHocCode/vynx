<?php
/* VYNX-FEATURE: SECURITY_ALERTS
 * Cảnh báo chỉ bổ sung quan sát, không cấp quyền đăng nhập hay kết luận tài khoản đã bị chiếm.
 * Luồng HTTP ghi sự kiện và chuông; chỉ worker CLI mới gửi email để SMTP không làm treo đăng nhập.
 */
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/auth_email.php';

function vynx_security_initialize_clock($db): void
{
    // Worker không nạp bootstrap web; đồng bộ cả PHP và MySQL để hàng chờ không lệch giờ.
    $timezone = (string)$db->site('timezone');
    if (in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
        date_default_timezone_set($timezone);
    }
    $db->query_safe('SET time_zone = ?', [date('P')]);
}

function vynx_security_event_types(): array
{
    return [
        'new_browser' => ['Đăng nhập từ trình duyệt mới', 'Có lượt đăng nhập thành công từ trình duyệt chưa được ghi nhận.'],
        'login_failures' => ['Nhiều lần đăng nhập không thành công', 'Có nhiều lần nhập sai mật khẩu của tài khoản trong thời gian gần đây.'],
        'password_changed' => ['Mật khẩu đã được thay đổi', 'Mật khẩu tài khoản vừa được thay đổi và các phiên cũ đã bị thu hồi.'],
        'password_reset' => ['Mật khẩu đã được đặt lại', 'Mật khẩu vừa được đặt lại qua liên kết khôi phục.'],
        'two_factor_enabled' => ['Đã bật xác thực hai bước', 'Tài khoản vừa bật bảo vệ bằng mã xác thực hai bước.'],
        'two_factor_disabled' => ['Đã tắt xác thực hai bước', 'Tài khoản vừa tắt bảo vệ bằng mã xác thực hai bước.'],
    ];
}

function vynx_security_alerts_ready($db): bool
{
    static $cache;
    $cache ??= new WeakMap();
    if (isset($cache[$db])) return $cache[$db];
    try {
        return $cache[$db] = (bool)$db->get_row_safe("SHOW TABLES LIKE 'account_security_events'")
            && (bool)$db->get_row_safe("SHOW TABLES LIKE 'account_known_devices'");
    } catch (Throwable $error) {
        return $cache[$db] = false;
    }
}

// Caller giữ khóa users của đúng chủ tài khoản; dedupe và chuông cùng commit hoặc cùng rollback.
function vynx_security_insert_event($db, array $account, string $type, string $salt = ''): bool
{
    $types = vynx_security_event_types();
    if (!isset($types[$type])) throw new InvalidArgumentException('Unknown security event');
    $owner = (int)$account['id'];
    if ($type === 'login_failures' && $db->get_row_safe(
        "SELECT id FROM account_security_events WHERE user_id=? AND event_type=? AND created_at>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) LIMIT 1",
        [$owner, $type]
    )) return false;
    $email = trim((string)($account['email'] ?? ''));
    $validEmail = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL);
    $now = date('Y-m-d H:i:s');
    $key = hash('sha256', $owner . '|' . $type . '|' . ($salt !== '' ? $salt : bin2hex(random_bytes(16))));
    $inserted = $db->query_safe(
        'INSERT IGNORE INTO account_security_events (user_id,event_type,event_key,device_name,ip,recipient_email,email_status,next_attempt_at,created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$owner, $type, $key, vynx_device_name((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), vynx_request_ip(),
            $validEmail ? $email : null, $validEmail ? 'pending' : 'disabled', $now, $now]
    );
    if (!$inserted) return false;
    $eventId = (int)$db->get_id_insert();
    if ($eventId <= 0 || !notification_create($db, $owner, 'security', $types[$type][0],
        $types[$type][1] . ' Nếu không phải bạn, hãy kiểm tra mục Bảo mật.', 'security', $eventId)) {
        throw new RuntimeException('Cannot record security notification');
    }
    return true;
}

function vynx_security_alert($db, array $account, string $type): bool
{
    if (empty($account['id']) || ($account['level'] ?? '') === 'ai_bot' || !vynx_security_alerts_ready($db)) return false;
    try {
        return $db->transaction(static function ($db) use ($account, $type): bool {
            $owner = $db->get_row_safe('SELECT id,email,level FROM users WHERE id=? FOR UPDATE', [(int)$account['id']]);
            return $owner && ($owner['level'] ?? '') !== 'ai_bot' ? vynx_security_insert_event($db, $owner, $type) : false;
        });
    } catch (Throwable $error) {
        // Không log email, IP, cookie, token hoặc toàn bộ exception có thể chứa dữ liệu khách.
        error_log('Security alert could not be recorded: ' . get_class($error));
        return false;
    }
}

function vynx_security_after_login($db, array $account): void
{
    if (empty($account['id']) || ($account['level'] ?? '') === 'ai_bot' || !vynx_security_alerts_ready($db)) return;
    try {
        $token = $_COOKIE['vynx_known_browser'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            $token = bin2hex(random_bytes(32));
            if (!headers_sent()) setcookie('vynx_known_browser', $token, vynx_cookie_options(time() + 180 * 86400));
            $_COOKIE['vynx_known_browser'] = $token;
        }
        $digest = hash('sha256', $token);
        $db->transaction(static function ($db) use ($account, $digest): void {
            $owner = $db->get_row_safe('SELECT id,email,level FROM users WHERE id=? FOR UPDATE', [(int)$account['id']]);
            if (!$owner) return;
            $known = $db->get_row_safe('SELECT user_id FROM account_known_devices WHERE user_id=? AND device_digest=?', [(int)$owner['id'], $digest]);
            $db->query_safe('INSERT INTO account_known_devices (user_id,device_digest,device_name,first_seen_at,last_seen_at) VALUES (?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE last_seen_at=NOW()',
                [(int)$owner['id'], $digest, vynx_device_name((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))]);
            if (!$known) vynx_security_insert_event($db, $owner, 'new_browser', $digest);
        });
        // Cookie này chỉ nhận diện trình duyệt cho cảnh báo, tuyệt đối không thay cookie xác thực.
        // Đổi IP không xóa dấu nhận diện; trình duyệt ẩn danh/xóa cookie sẽ được xem như trình duyệt mới.
    } catch (Throwable $error) {
        error_log('Browser security observation unavailable: ' . get_class($error));
    }
}

function vynx_security_events_for_user($db, int $userId): array
{
    if ($userId <= 0 || !vynx_security_alerts_ready($db)) return [];
    return $db->get_list_safe('SELECT id,event_type,device_name,ip,email_status,created_at FROM account_security_events WHERE user_id=? ORDER BY id DESC LIMIT 20', [$userId]);
}

function vynx_security_mail_message($db, array $event): array
{
    $type = vynx_security_event_types()[$event['event_type']] ?? null;
    if (!$type) throw new InvalidArgumentException('Unknown security email');
    $origin = rtrim((string)(getenv('VYNX_PUBLIC_ORIGIN') ?: 'https://vynxcloud.me'), '/');
    $parts = parse_url($origin);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        throw new RuntimeException('Invalid configured public origin');
    }
    $escape = static fn($text) => htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $site = (string)($db->site('title') ?: 'VynxCloud');
    $body = '<p>' . $escape($type[1]) . '</p><p>Thời gian: ' . $escape($event['created_at'])
        . '<br>Trình duyệt: ' . $escape($event['device_name']) . '<br>IP: ' . $escape($event['ip']) . '</p>'
        . '<p>Nếu đây là bạn, không cần làm gì thêm. Nếu không phải bạn, hãy đổi mật khẩu, kiểm tra các phiên đăng nhập và bật xác thực hai bước.</p>'
        . '<p><a href="' . $escape($origin . '/customer/security') . '">Kiểm tra bảo mật tài khoản</a></p>'
        . '<p>Vynx không yêu cầu bạn trả lời email này bằng mật khẩu hoặc mã OTP.</p>';
    return ['recipient' => $event['recipient_email'], 'name' => '', 'sender_name' => $site,
        'subject' => $type[0] . ' - ' . $site, 'body' => vynx_render_basic_email($site, '', '#e11d48', $type[0], $body)];
}

function vynx_security_mail_send($db, array $message): bool
{
    $config = vynx_smtp_config($db);
    if (!$config['enabled'] || $config['username'] === '' || $config['password'] === '') return false;
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP(); $mail->SMTPDebug = 0; $mail->Timeout = 5; $mail->Timelimit = 10;
    $mail->Host = $config['host']; $mail->Port = $config['port'];
    $mail->SMTPAuth = true; $mail->Username = $config['username']; $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['encryption']; $mail->SMTPAutoTLS = $config['encryption'] !== '';
    $mail->setFrom($config['username'], $message['sender_name']);
    $mail->addAddress($message['recipient']);
    $mail->isHTML(true); $mail->CharSet = 'UTF-8';
    $mail->Subject = $message['subject']; $mail->Body = $message['body'];
    return $mail->send();
}

function vynx_security_mail_tick($db, callable $sender, int $limit = 5): array
{
    $summary = ['sent' => 0, 'failed' => 0, 'deferred' => 0];
    if (!vynx_security_alerts_ready($db) || !vynx_smtp_config($db)['enabled']) return $summary;
    $db->query_safe("UPDATE account_security_events SET email_status='failed' WHERE email_status='pending' AND attempts>=3 AND next_attempt_at<=NOW()");
    $rows = $db->get_list_safe("SELECT id,user_id FROM account_security_events WHERE email_status='pending' AND attempts<3 AND next_attempt_at<=NOW() ORDER BY id LIMIT ?", [max(1, min(10, $limit))]);
    foreach ($rows as $row) {
        // Khóa theo người nhận để nhiều worker không cùng vượt hạn ba email/tài khoản/giờ.
        $lockName = 'vynx-security-mail-user:' . (int)$row['user_id'];
        if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired', [$lockName])['acquired'] ?? 0) !== 1) continue;
        try {
            $event = $db->get_row_safe("SELECT * FROM account_security_events WHERE id=? AND email_status='pending' AND attempts<3 AND next_attempt_at<=NOW()", [(int)$row['id']]);
            if (!$event) continue;
            if (strtotime($event['created_at']) < time() - 86400) {
                $db->update_safe('account_security_events', ['email_status' => 'expired'], 'id=?', [(int)$event['id']]);
                continue;
            }
            $recent = $db->get_row_safe("SELECT COUNT(*) AS total FROM account_security_events WHERE user_id=? AND email_status='sent' AND sent_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)", [(int)$event['user_id']]);
            if ((int)($recent['total'] ?? 0) >= 3) {
                $db->query_safe('UPDATE account_security_events SET next_attempt_at=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=?', [(int)$event['id']]);
                $summary['deferred']++; continue;
            }
            $attempt = (int)$event['attempts'] + 1;
            $db->update_safe('account_security_events', ['attempts' => $attempt, 'next_attempt_at' => date('Y-m-d H:i:s', time() + 60 * $attempt * $attempt)], 'id=?', [(int)$event['id']]);
            $sent = false;
            try {
                $sent = filter_var($event['recipient_email'], FILTER_VALIDATE_EMAIL) && $sender(vynx_security_mail_message($db, $event));
            } catch (Throwable $error) { error_log('Security email delivery failed: ' . get_class($error)); }
            $changes = $sent ? ['email_status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')]
                : ['email_status' => $attempt >= 3 ? 'failed' : 'pending'];
            $db->update_safe('account_security_events', $changes, 'id=?', [(int)$event['id']]);
            $summary[$sent ? 'sent' : 'failed']++;
        } finally {
            $db->query_safe('DO RELEASE_LOCK(?)', [$lockName]);
        }
    }
    return $summary;
}
