<?php
// VYNX-FEATURE: SECURITY_ALERTS | Chỉ scheduler/CLI gọi; web và lượt đăng nhập không trực tiếp gửi SMTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
$root = dirname(__DIR__);
require $root . '/config.php';
require $root . '/vendor/autoload.php';
require $root . '/backend/services/db.php';
require $root . '/backend/services/site_settings.php';
require $root . '/backend/services/security_alerts.php';
$options = getopt('', ['limit:', 'send']);
$limit = filter_var($options['limit'] ?? 5, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
if ($limit === false) { fwrite(STDERR, "Limit must be 1-10\n"); exit(2); }
$db = new DB();
vynx_security_initialize_clock($db);
// Mặc định chỉ kiểm tra hàng chờ. Scheduler phải có --send mới được mở kết nối SMTP.
if (!array_key_exists('send', $options)) {
    $ready = vynx_security_alerts_ready($db);
    $pending = $ready ? (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM account_security_events WHERE email_status='pending'")['total'] ?? 0) : 0;
    echo json_encode(['dry_run' => true, 'ready' => $ready, 'pending' => $pending, 'smtp_enabled' => vynx_smtp_config($db)['enabled']]) . PHP_EOL;
    exit;
}
echo json_encode(vynx_security_mail_tick($db, static fn(array $message): bool => vynx_security_mail_send($db, $message), $limit), JSON_UNESCAPED_UNICODE) . PHP_EOL;
