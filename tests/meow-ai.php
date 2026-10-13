<?php
require dirname(__DIR__) . '/backend/services/meow_ai.php';
$checks = 0;
function meow_check(string $name, bool $passed): void {
    global $checks;
    if (!$passed) throw new RuntimeException('FAIL: ' . $name);
    ++$checks; echo 'PASS: ' . $name . PHP_EOL;
}
$admin = ['id'=>8, 'level'=>'admin'];
$bot = ['id'=>10, 'level'=>'ai_bot'];
meow_check('Bot role allows chat but not management', vynx_ai_access('GET',$bot,[],'')===200 && vynx_ai_action_access($bot,'create','POST') && !vynx_ai_action_access($bot,'settings','POST') && !vynx_ai_action_access($bot,'check_in','POST') && !vynx_ai_action_access($bot,'check_out','POST'));
meow_check('Bot route policy is fail closed',vynx_ai_account_route('/cpanel/meow-ai','GET')==='allow' && vynx_ai_account_route('/home','GET')==='redirect' && vynx_ai_account_route('/cpanel/settings','GET')==='deny' && vynx_ai_account_route('/model/admin/meow-ai','DELETE')==='deny' && vynx_ai_account_route('/cpanel/meow-ai/../settings','GET')==='deny' && vynx_ai_account_route('/%63panel/meow-ai','GET')==='deny');
meow_check('Guest 401 và khách 403', vynx_ai_access('GET', [], [], '') === 401 && vynx_ai_access('GET', ['id'=>9,'level'=>'user'], [], '') === 403);
meow_check('Admin khóa bị chặn', vynx_ai_access('GET', $admin + ['banned'=>1], [], '') === 403);
meow_check('CSRF sai/rỗng/array bị chặn', vynx_ai_access('POST', $admin, ['csrf_token'=>'wrong'], 'valid') === 403 && vynx_ai_access('POST', $admin, ['csrf_token'=>[]], 'valid') === 403 && vynx_ai_access('POST', $admin, ['csrf_token'=>''], '') === 403);
meow_check('Admin hợp lệ và chỉ GET/POST', vynx_ai_access('POST', $admin, ['csrf_token'=>'valid'], 'valid') === 200 && vynx_ai_access('DELETE', $admin, [], '') === 405);
meow_check('Giới hạn đếm ký tự tiếng Việt', vynx_ai_text('  Chào em  ', 10) === 'Chào em');
foreach (['', [], "\0test", "\xff", str_repeat('á', 11)] as $value) {
    try { vynx_ai_text($value, 10); meow_check('Invalid input rejected', false); }
    catch (InvalidArgumentException $error) { meow_check('Reject invalid input', true); }
}
$oldUrl = getenv('VYNX_MEOW_API_URL'); $oldKey = getenv('VYNX_MEOW_API_KEY');
try {
    putenv('VYNX_MEOW_API_KEY=fixture-test-key-123456');
    foreach (['http://3.25.155.199:8083/api/web-chat', 'file:///etc/passwd', 'https://user:password@example.com/api/web-chat', 'https://example.com/api/web-chat?key=secret', 'https://example.com/api/web-chat#x', 'https://example.com/api/env'] as $url) {
        putenv('VYNX_MEOW_API_URL='.$url); meow_check('Reject unsafe bridge URL', !vynx_ai_bridge_config()['ready']);
    }
    foreach (['https://meow.example.com/api/web-chat', 'http://127.0.0.1:10001/api/web-chat'] as $url) {
        putenv('VYNX_MEOW_API_URL='.$url); meow_check('HTTPS or local test URL allowed', vynx_ai_bridge_config()['ready']);
    }
    putenv("VYNX_MEOW_API_KEY=bad\r\nheader"); meow_check('Header injection rejected', !vynx_ai_bridge_config()['ready']);
} finally {
    putenv($oldUrl === false ? 'VYNX_MEOW_API_URL' : 'VYNX_MEOW_API_URL='.$oldUrl);
    putenv($oldKey === false ? 'VYNX_MEOW_API_KEY' : 'VYNX_MEOW_API_KEY='.$oldKey);
}
echo "Kết quả: $checks/$checks đạt.\n";
