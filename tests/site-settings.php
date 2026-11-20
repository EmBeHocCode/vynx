<?php
require dirname(__DIR__) . '/backend/services/site_settings.php';
require dirname(__DIR__) . '/backend/services/legal.php';
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });

class SettingsFixture
{
    public array $options = ['title' => 'Old', 'smtp_status' => '0'];
    public array $documents = [['id' => 7, 'title' => 'Privacy', 'summary' => 'Summary', 'content_hash' => 'legacy', 'version' => 'legacy']];
    public array $queries = [], $writes = [], $snapshot = [];
    public string $failKey = '';
    public bool $failPolicy = false;
    public function site($key) { return $this->options[$key] ?? null; }
    public function query($sql) {
        $this->queries[] = $sql;
        if ($sql === 'START TRANSACTION') $this->snapshot = [$this->options, $this->documents];
        if ($sql === 'ROLLBACK') [$this->options, $this->documents] = $this->snapshot;
        return true;
    }
    public function get_row_safe($sql, $params) {
        $this->queries[] = $sql;
        if (str_contains($sql, '`options`')) return array_key_exists($params[0], $this->options) ? ['id' => 1, 'value' => $this->options[$params[0]]] : false;
        if (str_contains($sql, '`version` = ?')) return ['id' => 7];
        if (str_contains($sql, '`legal_documents`')) return end($this->documents);
        throw new RuntimeException('Unexpected query');
    }
    public function update_safe($table, $data, $where, $params) {
        if ($table !== 'options') throw new RuntimeException('Accepted document must not be updated');
        $key = $params[0];
        if ($key === $this->failKey) return false;
        $this->writes[] = [$table, $key, $data['value']];
        $changed = $this->options[$key] !== $data['value'];
        $this->options[$key] = $data['value'];
        return $changed;
    }
    public function query_safe($sql, $params) {
        $this->queries[] = $sql;
        if ($sql !== 'INSERT INTO `options` (`key`, `value`) VALUES (?, ?)') throw new RuntimeException('Option insert must quote reserved identifiers');
        [$key, $value] = $params;
        if ($key === $this->failKey) return false;
        $this->options[$key] = $value;
        $this->writes[] = ['options', ['key' => $key, 'value' => $value]];
        return true;
    }
    public function insert_safe($table, $data) {
        if ($table === 'options') {
            if ($data['key'] === $this->failKey) return false;
            $this->options[$data['key']] = $data['value'];
        } elseif ($table === 'legal_documents') {
            if ($this->failPolicy) return false;
            $data['id'] = count($this->documents) + 7;
            $this->documents[] = $data;
        } else throw new RuntimeException('Unexpected insert');
        $this->writes[] = [$table, $data];
        return true;
    }
}

if (defined('VYNX_SETTINGS_FIXTURE_ONLY') && VYNX_SETTINGS_FIXTURE_ONLY) return;

$checks = [];
foreach (['Hệ thống giải captcha tự động', '<p><strong>Hệ thống giải captcha tự động</strong></p>', '<div>Hệ thống&nbsp;giải captcha tự động</div>', " <p>Hệ thống giải\n captcha tự động</p> "] as $notice) {
    $checks['Ẩn thông báo captcha cũ: ' . $notice] = vynx_home_notice($notice) === '';
}
$customNotice = '<p style="color:red">Hệ thống giải captcha tự động: nội dung tùy chỉnh</p>';
$checks['Giữ nguyên HTML thông báo admin khác'] = vynx_home_notice($customNotice) === $customNotice;
$checks['Giữ thông báo trống'] = vynx_home_notice('') === '';
$base = ['settings_group' => 'general', 'csrf_token' => 'test-only-token'];
$db = new SettingsFixture();
foreach (['user', 'bad-csrf'] as $attempt) {
    try {
        vynx_settings_save($db, $base + ['title' => 'No'], $attempt === 'user' ? 'user' : 'admin', $attempt === 'user' ? 'test-only-token' : 'different');
        $checks[$attempt . ' rejected before reads/writes'] = false;
    } catch (RuntimeException $error) { $checks[$attempt . ' rejected before reads/writes'] = !$db->queries && !$db->writes; }
}
$html = '<h3 style="color:#fa1234;font-size:27px">Manual</h3><p>&nbsp;</p><ul><li><br></li><li>A&amp;B</li></ul>';
vynx_settings_save($db, $base + ['title' => 'Quotes " & < >', 'popup_home' => $html, 'smtp_status' => '1', 'SaveSettings' => ''], 'admin', 'test-only-token');
$checks['upsert preserves exact HTML and ignores unrelated fields'] = $db->site('popup_home') === $html && $db->site('title') === 'Quotes " & < >' && $db->site('smtp_status') === '0' && $db->site('SaveSettings') === null;
$writes = count($db->writes);
vynx_settings_save($db, $base + ['title' => $db->site('title'), 'popup_home' => $html], 'admin', 'test-only-token');
$checks['unchanged save succeeds without zero-row failure'] = count($db->writes) === $writes && end($db->queries) === 'COMMIT';
vynx_settings_save($db, ['settings_group' => 'templates', 'csrf_token' => 'test-only-token', 'noti_affiliate_withdraw' => ''], 'admin', 'test-only-token');
$checks['missing empty option inserts with quoted reserved column and commits'] = array_key_exists('noti_affiliate_withdraw', $db->options) && $db->site('noti_affiliate_withdraw') === '' && in_array('INSERT INTO `options` (`key`, `value`) VALUES (?, ?)', $db->queries, true) && end($db->queries) === 'COMMIT';
$db->failKey = 'popup_home';
try { vynx_settings_save($db, $base + ['title' => 'Should roll back', 'popup_home' => 'new'], 'admin', 'test-only-token'); } catch (RuntimeException $error) {}
$checks['failed write rolls back all submitted options'] = $db->site('title') === 'Quotes " & < >' && $db->site('popup_home') === $html && end($db->queries) === 'ROLLBACK';
$db->failKey = '';
vynx_settings_save($db, $base + ['page_policy' => $html], 'admin', 'test-only-token');
$policy = end($db->documents);
$checks['policy publishes immutable content and hash'] = count($db->documents) === 2 && $db->documents[0]['content_hash'] === 'legacy' && json_decode($policy['content_json'], true)['html'] === $html && $policy['content_hash'] === hash('sha256', $policy['content_json']);
vynx_settings_save($db, $base + ['page_policy' => $html], 'admin', 'test-only-token');
$checks['identical policy does not create another version'] = count($db->documents) === 2;
$db->failPolicy = true;
try { vynx_settings_save($db, $base + ['page_policy' => 'changed', 'title' => 'Rollback'], 'admin', 'test-only-token'); } catch (RuntimeException $error) {}
$checks['failed publication rolls back policy option'] = $db->site('page_policy') === $html && count($db->documents) === 2 && end($db->queries) === 'ROLLBACK';
$invalid = [
    ['general', ['timezone' => 'Bad/Zone']], ['general', ['title' => ['bad']]],
    ['general', ['telegram' => 'javascript:alert(1)']], ['general', ['email' => 'invalid']],
    ['connections', ['smtp_port' => '65536']], ['connections', ['smtp_encryption' => 'bad']],
    ['connections', ['smtp_status' => '1']], ['connections', ['telegram_status' => '1']],
    ['connections', ['status_captcha' => '1']], ['connections', ['google_analytics_status' => '1', 'google_analytics_id' => '"bad']],
    ['general', ['custom_cursor_status' => '7']], ['bank', ['bank_min' => '100', 'bank_max' => '50']],
    ['card', ['card_ck' => '101']], ['card', ['card_url_api' => 'javascript:bad']],
];
foreach ($invalid as [$group, $values]) {
    try { vynx_settings_values(['settings_group' => $group] + $values); $checks['invalid ' . implode(',', array_keys($values)) . ' rejected'] = false; }
    catch (InvalidArgumentException $error) { $checks['invalid ' . implode(',', array_keys($values)) . ' rejected'] = true; }
}
$checks['valid contact and timezone accepted without rewriting'] = vynx_settings_values(['settings_group' => 'general', 'timezone' => 'Asia/Ho_Chi_Minh', 'telegram' => 'https://t.me/example', 'zalo' => '0888000000'])['zalo'] === '0888000000';
$checks['failed form retains input and other stored values'] = vynx_settings_form_value($db, $base + ['title' => 'Unsaved'], 'general', 'title') === 'Unsaved' && vynx_settings_form_value($db, $base, 'general', 'popup_home') === $html;
$db->options = ['smtp_status' => '1', 'smtp_host' => 'mail.example.test', 'smtp_encryption' => 'ssl', 'smtp_port' => '465', 'email_smtp' => 'test@example.test', 'pass_email_smtp' => 'test-only-password'];
$smtp = vynx_smtp_config($db);
$checks['SMTP runtime reads configured status, host, encryption and port'] = $smtp['enabled'] && $smtp['host'] === 'mail.example.test' && $smtp['encryption'] === 'ssl' && $smtp['port'] === 465;
vynx_settings_save($db, ['settings_group' => 'connections', 'csrf_token' => 'test-only-token', 'smtp_status' => '1', 'smtp_host' => 'mail2.example.test'], 'admin', 'test-only-token');
$checks['partial connection save retains valid credentials'] = $db->site('smtp_host') === 'mail2.example.test' && $db->site('pass_email_smtp') === 'test-only-password';
$db->options['smtp_status'] = '0';
$checks['SMTP off state respected'] = !vynx_smtp_config($db)['enabled'];
$db->options['noti_affiliate_withdraw'] = '<b>{username}</b>: {amount}, {action}';
$checks['Telegram dynamic values escaped without rewriting template'] = vynx_telegram_template($db, 'noti_affiliate_withdraw', ['username' => '<user&>', 'amount' => '10000', 'action' => 'Wallet']) === '<b>&lt;user&amp;&gt;</b>: 10000, Wallet';
$db->options['bank_status'] = '0'; $db->options['bank_min'] = '5000'; $db->options['bank_max'] = '500000';
$checks['bank reads manual status and amount limits'] = vynx_bank_form_config($db) === ['enabled' => false, 'min' => 5000, 'max' => 500000];
$renderAnalytics = static function ($db): string { ob_start(); require dirname(__DIR__) . '/frontend/components/site-analytics.php'; return ob_get_clean(); };
$db->options['google_analytics_status'] = '0'; $db->options['google_analytics_id'] = 'G-TEST123';
$checks['disabled analytics emits no script'] = trim($renderAnalytics($db)) === '';
$db->options['google_analytics_status'] = '1';
$checks['enabled analytics uses saved measurement ID'] = str_contains($renderAnalytics($db), 'gtag/js?id=G-TEST123');
$db->options['google_analytics_id'] = '"><script>bad</script>';
$checks['malformed analytics ID cannot inject script'] = trim($renderAnalytics($db)) === '';
foreach (['header', 'sidebar', 'footer'] as $layout) {
    $source = file_get_contents(dirname(__DIR__) . '/frontend/layouts/app/' . $layout . '.php');
    // Header/sidebar mở hỗ trợ nhanh; footer vẫn đọc địa chỉ Telegram đã cấu hình.
    $checks['console support remains connected: ' . $layout] = ($layout==='footer'?str_contains($source,"$"."db->site('telegram')"):str_contains($source,'data-support-chat-open'))&&!str_contains($source,'href="https://t.me/"');
}
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
