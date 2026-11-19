<?php
// Chỉ dùng database ngẫu nhiên trên máy local; không nạp config của ứng dụng và không gửi SMTP thật.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
$name = 'vynx_test_security_' . bin2hex(random_bytes(8));
$checks = [];
$created = false;
$admin = null;
try {
    $testUser = getenv('VYNX_TEST_DB_USER') ?: 'root';
    $testPassword = getenv('VYNX_TEST_DB_PASSWORD') ?: '';
    $admin = new mysqli('localhost', $testUser, $testPassword);
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci");
    $created = true;
    $admin->select_db($name);
    $admin->query("CREATE TABLE users (id INT NOT NULL PRIMARY KEY,email VARCHAR(254),level VARCHAR(20),username VARCHAR(32)) ENGINE=InnoDB");
    $admin->query("INSERT INTO users VALUES (1,'one@example.invalid','user','fixture_one'),(2,'two@example.invalid','user','fixture_two')");
    $admin->query("CREATE TABLE options (id INT AUTO_INCREMENT PRIMARY KEY,`key` VARCHAR(100),value TEXT)");
    $admin->query("INSERT INTO options (`key`,value) VALUES ('smtp_status','1'),('title','Vynx TEST')");
    $admin->query("CREATE TABLE forum_notifications (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,type VARCHAR(40),title VARCHAR(180),message VARCHAR(500),related_type VARCHAR(30),related_id INT,is_read INT,created_at DATETIME)");
    for ($pass = 0; $pass < 2; $pass++) {
        $admin->multi_query(file_get_contents($root . '/backend/migrations/20261119_account_security_alerts.sql'));
        do { if ($r = $admin->store_result()) $r->free(); } while ($admin->more_results() && $admin->next_result());
    }
    $checks['security migration can run twice'] = true;
    define('username', $testUser); define('password', $testPassword); define('database', $name);
    require $root . '/backend/services/db.php';
    require $root . '/backend/services/site_settings.php';
    require $root . '/backend/services/security_alerts.php';
    $db = new DB();
    $admin->query("INSERT INTO options (`key`,value) VALUES ('timezone','Asia/Ho_Chi_Minh')");
    $db->query_safe("SET time_zone = '+00:00'");
    vynx_security_initialize_clock($db);
    $checks['worker clock matches site timezone in PHP and MySQL'] = date_default_timezone_get() === 'Asia/Ho_Chi_Minh'
        && $db->get_row_safe('SELECT @@session.time_zone AS zone')['zone'] === '+07:00';
    $count = static fn($table, $where = '1=1') => (int)$admin->query('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where)->fetch_row()[0];
    $one = ['id'=>1,'email'=>'one@example.invalid','level'=>'user'];
    $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0';
    $_SERVER['REMOTE_ADDR'] = '198.51.100.10';
    $_COOKIE = [];
    vynx_security_after_login($db, $one);
    $token = $_COOKIE['vynx_known_browser'];
    $checks['first observed browser records one event and one bell'] = $count('account_security_events') === 1 && $count('forum_notifications') === 1;
    $digest = $admin->query('SELECT device_digest FROM account_known_devices WHERE user_id=1')->fetch_row()[0];
    $checks['database stores browser digest rather than cookie token'] = $digest === hash('sha256', $token) && $digest !== $token;
    $_SERVER['REMOTE_ADDR'] = '203.0.113.30';
    vynx_security_after_login($db, $one);
    $checks['changing network IP does not mark a known browser as new'] = $count('account_security_events') === 1;
    $_COOKIE = [];
    vynx_security_after_login($db, $one);
    $checks['another browser gets a separate event without granting authentication'] = $count('account_security_events') === 2 && !isset($_SESSION['user']);
    vynx_security_after_login($db, ['id'=>2,'email'=>'two@example.invalid','level'=>'user']);
    $checks['same browser is enrolled independently for each account'] = $count('account_known_devices', 'user_id=2') === 1 && $count('account_security_events', 'user_id=2') === 1;
    $events = vynx_security_events_for_user($db, 1);
    $checks['security history cannot read another account or recipient addresses'] = count($events) === 2 && !array_key_exists('recipient_email', $events[0]);
    $checks['security bell opens account security rather than ticket or admin'] = notification_url(['related_type'=>'security','related_id'=>1], true) === '/customer/security';
    vynx_security_alert($db, $one, 'login_failures');
    vynx_security_alert($db, $one, 'login_failures');
    $checks['repeated failed-login warnings dedupe across sessions for 15 minutes'] = $count('account_security_events', "event_type='login_failures'") === 1;
    $admin->query("UPDATE account_security_events SET created_at=DATE_SUB(NOW(),INTERVAL 16 MINUTE) WHERE event_type='login_failures'");
    vynx_security_alert($db, $one, 'login_failures');
    $checks['another failed-login warning is possible after cooldown'] = $count('account_security_events', "event_type='login_failures'") === 2;
    foreach (['password_changed','password_reset','two_factor_enabled','two_factor_disabled'] as $type) {
        vynx_security_alert($db, $one, $type);
        $checks['records security change ' . $type] = $count('account_security_events', "event_type='$type'") === 1;
    }
    class SecurityBrokenBell extends DB {
        public function insert_safe($table, $data) {
            if ($table === 'forum_notifications') throw new RuntimeException('Synthetic bell failure');
            return parent::insert_safe($table, $data);
        }
    }
    $before = $count('account_security_events');
    $checks['notification failure does not throw into authentication and rolls event back'] = !vynx_security_alert(new SecurityBrokenBell(), $one, 'password_changed') && $count('account_security_events') === $before;
    $checks['unknown event types cannot enqueue arbitrary email content'] = !vynx_security_alert($db, $one, 'untrusted_type') && $count('account_security_events') === $before;
    $message = vynx_security_mail_message($db, ['event_type'=>'new_browser','recipient_email'=>'one@example.invalid','device_name'=>'<script>secret</script>','ip'=>'198.51.100.10','created_at'=>'2026-11-19 10:00:00']);
    $checks['email uses trusted account URL and escapes untrusted display fields'] = str_contains($message['body'], 'https://vynxcloud.me/customer/security') && !str_contains($message['body'], '<script>') && str_contains($message['body'], '&lt;script&gt;');
    putenv('VYNX_PUBLIC_ORIGIN=https://user@untrusted.example');
    try { vynx_security_mail_message($db, ['event_type'=>'new_browser']); $checks['email rejects credential-bearing configured origins'] = false; }
    catch (RuntimeException $error) { $checks['email rejects credential-bearing configured origins'] = true; }
    putenv('VYNX_PUBLIC_ORIGIN');
    $admin->query('DELETE FROM account_security_events');
    for ($i=0;$i<4;$i++) vynx_security_alert($db, $one, 'password_changed');
    $sent = [];
    $summary = vynx_security_mail_tick($db, static function ($message) use (&$sent) { $sent[]=$message; return true; }, 10);
    $checks['worker sends at most three emails per account per hour'] = $summary['sent'] === 3 && $summary['deferred'] === 1 && count($sent) === 3;
    $checks['mail sender receives only the account snapshot recipient'] = array_unique(array_column($sent, 'recipient')) === ['one@example.invalid'];
    $summary = vynx_security_mail_tick($db, static function () { throw new RuntimeException('Must not send sent mail'); }, 10);
    $checks['completed emails are not sent again'] = $summary['sent'] === 0 && $summary['failed'] === 0;
    $admin->query('DELETE FROM account_security_events');
    vynx_security_alert($db, $one, 'password_changed');
    $calls = 0;
    for ($attempt=0;$attempt<4;$attempt++) {
        $admin->query('UPDATE account_security_events SET next_attempt_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE)');
        vynx_security_mail_tick($db, static function () use (&$calls) { $calls++; return false; });
    }
    $checks['delivery retries stop after three failures'] = $calls === 3 && $admin->query('SELECT email_status FROM account_security_events')->fetch_row()[0] === 'failed';
    $admin->query('DELETE FROM account_security_events');
    vynx_security_alert($db, $one, 'password_changed');
    $admin->query("UPDATE account_security_events SET attempts=3,next_attempt_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE)");
    vynx_security_mail_tick($db, static fn()=>true);
    $checks['worker recovers an interrupted final retry to failed state'] = $admin->query('SELECT email_status FROM account_security_events')->fetch_row()[0] === 'failed';
    $admin->query('DELETE FROM account_security_events');
    vynx_security_alert($db, $one, 'password_changed');
    $admin->query("UPDATE options SET value='0' WHERE `key`='smtp_status'");
    $called = false;
    vynx_security_mail_tick($db, static function () use (&$called) { $called=true; return true; });
    $checks['SMTP disabled preserves pending warnings without consuming attempts'] = !$called && (int)$admin->query('SELECT attempts FROM account_security_events')->fetch_row()[0] === 0;
    $admin->query("UPDATE options SET value='1' WHERE `key`='smtp_status'");
    $admin->query('UPDATE account_security_events SET created_at=DATE_SUB(NOW(),INTERVAL 25 HOUR)');
    vynx_security_mail_tick($db, static function () use (&$called) { $called=true; return true; });
    $checks['old alerts remain in history but no longer send stale email'] = !$called && $admin->query('SELECT email_status FROM account_security_events')->fetch_row()[0] === 'expired';
    $admin->query('DROP TABLE account_known_devices');
    $checks['missing schema does not block authentication or auto-run migration'] = !vynx_security_alert(new DB(), $one, 'password_changed') && !$admin->query("SHOW TABLES LIKE 'account_known_devices'")->num_rows;
} catch (Throwable $error) {
    $checks['suite completes: ' . $error->getMessage()] = false;
} finally {
    if ($created && $admin && preg_match('/^vynx_test_security_[a-f0-9]{16}$/D', $name)) $admin->query("DROP DATABASE `$name`");
}
foreach ($checks as $label=>$passed) echo ($passed?'PASS: ':'FAIL: ') . $label . PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
