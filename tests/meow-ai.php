<?php
require dirname(__DIR__) . '/backend/services/meow_ai.php';
require_once dirname(__DIR__) . '/backend/services/ai_private_memory.php';
$checks = 0;
function meow_check(string $name, bool $passed): void {
    global $checks;
    if (!$passed) throw new RuntimeException('FAIL: ' . $name);
    ++$checks; echo 'PASS: ' . $name . PHP_EOL;
}
$admin = ['id'=>8, 'level'=>'admin'];
$bot = ['id'=>10, 'level'=>'ai_bot'];
meow_check('Lọc dữ liệu nhạy cảm trước đồng bộ', !str_contains(vynx_ai_memory_text('mật khẩu abc-secret-123'),'abc-secret-123') && !str_contains(vynx_ai_memory_text('CCCD 123456789012'),'123456789012') && vynx_ai_memory_text('Ưu tiên hỗ trợ VPS') === 'Ưu tiên hỗ trợ VPS');
meow_check('Chỉ admin tối cao được đổi cấu hình AI', vynx_ai_action_access($admin, 'settings', 'POST') && !vynx_ai_action_access(['id'=>9,'level'=>'user'], 'settings', 'POST'));
$payload = ['messages'=>array_map(static fn($id)=>['id'=>(string)$id,'speaker'=>'admin','content'=>str_repeat('🌸',4000)], range(1,100))];
$bounded = vynx_ai_memory_bound($payload);
meow_check('Snapshot emoji không vượt 512 KiB và giữ tin mới nhất',strlen(json_encode($bounded,JSON_UNESCAPED_UNICODE))<=500000 && end($bounded['messages'])['id']==='100' && count($bounded['messages'])<100);
meow_check('Bot giữ quyền tài chính chung nhưng không được tự chat', vynx_ai_access('GET',$bot,[],'')===200 && !vynx_ai_action_access($bot,'create','POST') && !vynx_ai_action_access($bot,'state','GET') && vynx_ai_action_access($admin,'send','POST'));
meow_check('Bot được về Landing, chat cũ chuyển về Console, API tự chat bị chặn',vynx_ai_account_route('/','GET')==='allow' && vynx_ai_account_route('/cpanel/meow-ai','GET')==='redirect' && vynx_ai_account_route('/home','GET')==='allow' && vynx_ai_account_route('/model/admin/meow-ai','GET')==='deny' && vynx_ai_account_route('/model/admin/meow-ai','POST')==='deny' && vynx_ai_account_route('/cpanel/settings','GET')==='deny' && vynx_ai_account_route('/model/admin/meow-ai','DELETE')==='deny' && vynx_ai_account_route('/cpanel/meow-ai/../settings','GET')==='deny' && vynx_ai_account_route('/%63panel/meow-ai','GET')==='deny');
try { vynx_ai_send(null, $bot, []); meow_check('Service không cho bot gửi tin trực tiếp', false); }
catch (DomainException $error) { meow_check('Service không cho bot gửi tin trực tiếp', true); }
meow_check('No duplicate bot Console component/helper remains',!is_file(dirname(__DIR__).'/frontend/components/meow-console.php') && !function_exists('vynx_ai_account_navigation'));
foreach (['/customer/profile','/customer/log','/customer/balance'] as $path) {
    meow_check('Bot reads own account surface '.$path, vynx_ai_account_route($path,'GET')==='allow' && vynx_ai_account_route($path,'POST')==='deny');
}
foreach (['/model/update/info','/model/update/avatar','/model/update/password','/model/notifications','/model/legal/accept'] as $path) {
    meow_check('Account mutation requires POST '.$path, vynx_ai_account_route($path,'POST')==='allow' && vynx_ai_account_route($path,'GET')==='deny');
}
foreach (['/customer/security','/deposit','/card','/model/update/features','/model/client/update','/model/order/hosting','/model/affiliate/withdraw'] as $path) {
    meow_check('Console access does not unlock '.$path, vynx_ai_account_route($path,'GET')==='deny' && vynx_ai_account_route($path,'POST')==='deny');
}
meow_check('Guest 401 và khách 403', vynx_ai_access('GET', [], [], '') === 401 && vynx_ai_access('GET', ['id'=>9,'level'=>'user'], [], '') === 403);
class MeowProfileFixture {
    public array $row = ['id'=>10,'level'=>'ai_bot','banned'=>0,'name'=>'Meow'];
    public int $writes = 0;
    public function transaction(callable $callback) { return $callback($this); }
    public function get_row_safe($sql,$params=[]) {
        return str_starts_with($sql,'SHOW TABLES') ? ['exists'=>1] : $this->row;
    }
    public function query_safe($sql,$params=[]) {
        if ($sql !== 'UPDATE users SET name=? WHERE id=?' || $params[1] !== 10) throw new RuntimeException('Unexpected profile write');
        $this->row['name']=$params[0]; ++$this->writes; return true;
    }
}
$profile = new MeowProfileFixture();
vynx_ai_account_update_name($profile,$bot,['action'=>'changeInfo','name'=>' Meow mới ']);
meow_check('Name update only writes the mapped bot name',$profile->row['name']==='Meow mới' && $profile->writes===1);
vynx_ai_account_update_name($profile,$bot,['action'=>'changeInfo','name'=>'Meow mới']);
meow_check('Saving unchanged bot name is successful and does not write twice',$profile->writes===1);
foreach ([['action'=>'changeAPIKey'],['action'=>'changeInfo','name'=>'Meow','token'=>'evil'],['action'=>'changeInfo','name'=>str_repeat('a',81)],['action'=>'changeInfo','name'=>"Meow\0test"]] as $bad) {
    try { vynx_ai_account_update_name($profile,$bot,$bad); meow_check('Bad profile input rejected',false); }
    catch (InvalidArgumentException $error) { meow_check('Bad profile input rejected',true); }
}
$profile->row['banned']=1;
try { vynx_ai_account_update_name($profile,$bot,['action'=>'changeInfo','name'=>'Meow']); meow_check('Locked profile blocked',false); }
catch (DomainException $error) { meow_check('Locked profile blocked',true); }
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
