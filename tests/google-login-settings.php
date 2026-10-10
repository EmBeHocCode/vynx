<?php
define('VYNX_SETTINGS_FIXTURE_ONLY', true);
require __DIR__ . '/site-settings.php';

$checks = [];
$oldId = '123-old.apps.googleusercontent.com';
$newId = '456-new.apps.googleusercontent.com';
$oldSecret = 'test-only-old-secret';
$newSecret = 'test-only-new-secret';
$db = new SettingsFixture();
$db->options = ['google_app_id' => $oldId, 'google_app_secret' => $oldSecret, 'smtp_status' => '0'];
$post = ['settings_group' => 'connections', 'csrf_token' => 'test-only-token'];

vynx_settings_save($db, $post + ['google_app_id' => $oldId, 'google_app_secret' => ''], 'admin', 'test-only-token');
$checks['blank secret preserves saved credential'] = $db->site('google_app_secret') === $oldSecret;
vynx_settings_save($db, $post + ['google_analytics_status' => '0'], 'admin', 'test-only-token');
$checks['unrelated connection save preserves OAuth pair'] = $db->site('google_app_id') === $oldId && $db->site('google_app_secret') === $oldSecret;

$invalid = [
    ['google_app_id' => $newId, 'google_app_secret' => ''],
    ['google_app_id' => 'bad-id', 'google_app_secret' => $newSecret],
    ['google_app_id' => '', 'google_app_secret' => $newSecret],
    ['google_app_id' => $oldId, 'google_app_secret' => "bad\nsecret"],
    ['google_app_id' => [$newId]],
    ['google_app_secret' => ['bad']],
];
foreach ($invalid as $index => $values) {
    $before = $db->options;
    try {
        vynx_settings_save($db, $post + $values, 'admin', 'test-only-token');
        $checks['invalid OAuth input rejected ' . $index] = false;
    } catch (InvalidArgumentException $error) {
        $checks['invalid OAuth input rejected ' . $index] = $db->options === $before && !str_contains($error->getMessage(), $oldSecret);
    }
}
$empty = new SettingsFixture();
try {
    vynx_settings_save($empty, $post + ['google_app_id' => $newId], 'admin', 'test-only-token');
    $checks['first configuration requires secret'] = false;
} catch (InvalidArgumentException $error) { $checks['first configuration requires secret'] = !isset($empty->options['google_app_id']); }

$db->failKey = 'google_app_secret';
try { vynx_settings_save($db, $post + ['google_app_id' => $newId, 'google_app_secret' => $newSecret], 'admin', 'test-only-token'); }
catch (RuntimeException $error) {}
$checks['failed credential rotation rolls back whole pair'] = $db->site('google_app_id') === $oldId && $db->site('google_app_secret') === $oldSecret;
$db->failKey = '';
vynx_settings_save($db, $post + ['google_app_id' => ' ' . $newId . ' ', 'google_app_secret' => ' ' . $newSecret . ' '], 'admin', 'test-only-token');
$checks['new pair saved together with surrounding whitespace removed'] = $db->site('google_app_id') === $newId && $db->site('google_app_secret') === $newSecret;
vynx_settings_save($empty, $post + ['google_app_id' => $newId, 'google_app_secret' => $newSecret], 'admin', 'test-only-token');
$checks['missing credential options inserted safely'] = $empty->site('google_app_id') === $newId && $empty->site('google_app_secret') === $newSecret;
foreach (['user', 'bad-csrf'] as $attempt) {
    $before = $db->options;
    try {
        vynx_settings_save($db, $post + ['google_app_secret' => 'test-only-forbidden'], $attempt === 'user' ? 'user' : 'admin', $attempt === 'user' ? 'test-only-token' : 'bad');
        $checks['OAuth save rejects ' . $attempt] = false;
    } catch (RuntimeException $error) { $checks['OAuth save rejects ' . $attempt] = $db->options === $before; }
}
$checks['secret never returned for GET or failed POST'] = vynx_settings_form_value($db, [], 'connections', 'google_app_secret') === ''
    && vynx_settings_form_value($db, $post + ['google_app_secret' => $newSecret], 'connections', 'google_app_secret') === '';
define('GOOGLE_APP_CALLBACK_URL', 'https://vynxcloud.me/login/google');
$settingsField = static fn(string $key): string => htmlspecialchars(vynx_settings_form_value($db, [], 'connections', $key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
require dirname(__DIR__) . '/frontend/components/admin-google-login.php';
$rendered = ob_get_clean();
$checks['rendered control exposes ID and callback but not secret'] = str_contains($rendered, $newId) && str_contains($rendered, GOOGLE_APP_CALLBACK_URL)
    && !str_contains($rendered, $newSecret) && str_contains($rendered, 'name="google_app_secret" value=""');
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
