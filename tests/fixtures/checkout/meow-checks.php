<?php
// Match the bootstrap's Asia/Ho_Chi_Minh connection before seeding timed rows.
$admin->query("SET time_zone = '+07:00'");
fixture_check('Fixture rate-window dùng cùng múi giờ với ứng dụng', $admin->query('SELECT @@session.time_zone')->fetch_row()[0] === '+07:00');
$endpoint = $url . '/model/admin/meow-ai';
$request = static function ($client, array $fields = [], bool $post = true) use ($endpoint): array {
    curl_setopt_array($client, [CURLOPT_URL=>$endpoint . ($post ? '' : '?' . http_build_query($fields)),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_POST=>$post]);
    if ($post) curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    $body = curl_exec($client); $code = curl_getinfo($client, CURLINFO_HTTP_CODE);
    $data = json_decode((string)$body, true);
    if (!is_array($data)) throw new RuntimeException('Meow fixture did not return JSON: ' . substr((string)$body, 0, 300));
    return [$code, $data];
};
foreach ([8, 9] as $id) {
    $clients[$id] = curl_init(); curl_setopt_array($clients[$id], [CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Meow-Fixture']);
    $html = fixture_request($clients[$id], $url . '/login'); preg_match('/var csrf_token = "([^"]+)"/', $html, $match);
    $login = fixture_json($clients[$id], $url . '/model/login', ['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if ($login['status'] !== 'success') throw new RuntimeException('Fixture login failed');
}
$html = fixture_request($clients[8], $url . '/cpanel/meow-ai');
preg_match('/data-csrf="([^"]+)"/', $html, $match); $csrf = $match[1] ?? '';
fixture_check('Trang Meow admin dùng layout thật, có CSRF và không lỗi PHP', $csrf !== '' && !str_contains($html, 'Warning') && !str_contains($html, 'Fatal error'));
$anonymous = curl_init();
fixture_check('Guest không được xem Meow', $request($anonymous, ['action'=>'state'], false)[0] === 401); curl_close($anonymous);
fixture_check('Khách đăng nhập không được xem Meow', $request($clients[9], ['action'=>'state'], false)[0] === 403);
fixture_check('Mutation thiếu CSRF bị chặn', $request($clients[8], ['action'=>'create'])[0] === 403);
$post = static function (array $fields) use ($request, $clients, $csrf): array { return $request($clients[8], $fields + ['csrf_token'=>$csrf]); };
fixture_check('Kiểm tra connection xác thực đúng contract', $post(['action'=>'connection'])[0] === 200);
require_once $source . '/backend/services/meow_ai.php';
try {
    vynx_ai_check_bridge(['ready'=>true,'url'=>$env['VYNX_MEOW_API_URL'],'key'=>'wrong-fixture-key']);
    fixture_check('API key thật sự sai bị bot giả từ chối', false);
} catch (RuntimeException $error) { fixture_check('API key thật sự sai bị bot giả từ chối', str_contains($error->getMessage(), 'API key')); }
$state = $request($clients[8], ['action'=>'state'], false)[1];
fixture_check('Mặc định tắt, migration chạy lặp được, API không trả key/url', !$state['settings']['enabled'] && $state['storage_ready'] && !str_contains(json_encode($state), 'fixture-meow-key') && !isset($state['key'], $state['url']));
$id = $post(['action'=>'create'])[1]['id'];
fixture_check('Bot tắt không gửi tin', $post(['action'=>'send','id'=>$id,'message'=>'hello'])[0] === 409 && (int)$admin->query('SELECT COUNT(*) FROM vynx_ai_messages')->fetch_row()[0] === 0);
fixture_check('Cài đặt ngoài khoảng bị chặn', $post(['action'=>'settings','enabled'=>'1','fast'=>'0','timeout'=>'100','max_message'=>'2000'])[0] === 400);
fixture_check('Lưu cài đặt hợp lệ', $post(['action'=>'settings','enabled'=>'1','fast'=>'0','timeout'=>'5','max_message'=>'2000'])[0] === 200);
fixture_check('Tin nhắn vượt giới hạn bị chặn', $post(['action'=>'send','id'=>$id,'message'=>str_repeat('x', 2001)])[0] === 400);
fixture_check('Chat thật qua HTTP bot giả, không gửi thông tin tài khoản', $post(['action'=>'send','id'=>$id,'message'=>'Tư vấn VPS giúp em 🌸'])[0] === 200);
$messages = $request($clients[8], ['action'=>'messages','id'=>$id], false)[1]['messages'];
fixture_check('Lưu cả hai phía, emoji và thời gian server', count($messages) === 2 && $messages[0]['speaker'] === 'user' && $messages[1]['speaker'] === 'assistant' && str_contains($messages[1]['content'], '🌸') && (int)$messages[1]['timestamp'] > time()-60);
fixture_check('Đổi tên hỗ trợ ký tự tiếng Việt', $post(['action'=>'rename','id'=>$id,'title'=>'Tư vấn VPS tháng 10'])[0] === 200);
fixture_check('Lỗi bot 503 trở thành lỗi sạch, tin nhắn failed', $post(['action'=>'send','id'=>$id,'message'=>'__failure'])[0] === 502 && !str_contains(json_encode($post(['action'=>'connection'])[1]), 'private upstream'));
fixture_check('Bot từ chối key: không báo thành công', $post(['action'=>'send','id'=>$id,'message'=>'__key_rejected'])[0] === 502);
fixture_check('Bot timeout: không tự gửi lại', $post(['action'=>'send','id'=>$id,'message'=>'__timeout'])[0] === 502);
fixture_check('Các tin thất bại được lưu đúng trạng thái', (int)$admin->query("SELECT COUNT(*) FROM vynx_ai_messages WHERE status='failed'")->fetch_row()[0] === 3);
// Ten recent user turns, including failures, exhaust the account-wide limit.
$rateInsert = $admin->prepare("INSERT INTO vynx_ai_messages (conversation_id,speaker,content,status,created_at) VALUES (?, 'user', 'rate fixture', 'failed', NOW())");
for ($i=0;$i<6;$i++) { $rateInsert->bind_param('s', $id); $rateInsert->execute(); }
$admin->query("UPDATE vynx_ai_messages SET created_at=NOW() WHERE speaker='user'");
fixture_check('Rate limit theo tài khoản trả 429', $post(['action'=>'send','id'=>$id,'message'=>'rate-limit'])[0] === 429);
$admin->query("UPDATE vynx_ai_messages SET created_at=DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
// Provision/login the restricted account using the same helpers as deployment.
foreach (['DATABASE'=>$name,'ROOT'=>$root,'SOURCE'=>$source] as $key=>$value) putenv('VYNX_HTTP_TEST_'.$key.'='.$value);
require_once $root . '/config.php';
require_once $source . '/backend/services/db.php';
require_once $source . '/backend/services/ai_account.php';
require_once $source . '/backend/services/admin_user_security.php';
$fixtureDb = new DB();
$botPassword = 'Synthetic-Meow-Account-123!';
$admin->query("INSERT INTO users (username,level) VALUES ('meow-ai','user')");
try { vynx_ai_account_provision($fixtureDb,$botPassword); fixture_check('Provision collision fails safely',false); }
catch (RuntimeException $e) { fixture_check('Provision collision fails safely', (int)$admin->query("SELECT COUNT(*) FROM users WHERE username='meow-ai' AND level='user'")->fetch_row()[0]===1); }
$admin->query("DELETE FROM users WHERE username='meow-ai'");
$botId = vynx_ai_account_provision($fixtureDb,$botPassword);
fixture_check('Provision is idempotent and never resets password', vynx_ai_account_provision($fixtureDb,'Another-Synthetic-Password-123!')===$botId && password_verify($botPassword,$admin->query("SELECT password FROM users WHERE id=$botId")->fetch_row()[0]));
admin_user_save($fixtureDb,$botId,['level'=>'admin','token'=>'privileged-token','email'=>'bot@example.invalid','money'=>1000,'banned'=>0],'');
$botRow=$admin->query("SELECT * FROM users WHERE id=$botId")->fetch_assoc();
fixture_check('Generic user save cannot promote or finance bot', $botRow['level']==='ai_bot' && $botRow['token']===null && $botRow['email']===null && (int)$botRow['money']===0);
$clients[$botId]=curl_init(); curl_setopt_array($clients[$botId],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Bot-Fixture']);
$bot=$clients[$botId];
$html=fixture_request($bot,$url.'/login'); preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
$login=fixture_json($bot,$url.'/model/login',['csrf_token'=>$match[1],'username'=>'meow-ai','password'=>$botPassword,'remember'=>'1']);
fixture_check('Bot password login redirects to the existing user Console',($login['status']??'')==='success' && ($login['redirect']??'')==='/home');
$html=fixture_request($bot,$url.'/cpanel/meow-ai'); preg_match('/data-csrf="([^"]+)"/',$html,$match); $botCsrf=$match[1]??'';
fixture_check('Bot dashboard omits admin config, shifts and business navigation',$botCsrf!=='' && str_contains($html,'meow-account-shell') && !str_contains($html,'id="meow-shift"') && !str_contains($html,'id="meow-settings-form"') && !str_contains($html,'Warning'));
$botPost=static fn(array $fields) => $request($bot,$fields+['csrf_token'=>$botCsrf]);
$botState=$request($bot,['action'=>'state'],false)[1];
fixture_check('Bot state does not disclose attendance/settings',$botState['can_manage']===false && !isset($botState['duty'],$botState['settings']['timeout'],$botState['settings']['support_enabled']));
foreach (['settings','check_in','check_out','unknown'] as $action) fixture_check('Bot cannot '.$action,$botPost(['action'=>$action,'enabled'=>'0'])[0]===403);
foreach (['/cpanel/vps/config','/cpanel/settings','/customer/history/vps','/model/order/vps','/model/action/vps','/model/admin/vps/reconcile','/model/update/features','/deposit','/customer/security'] as $route) {
    fixture_request($bot,$url.$route,str_starts_with($route,'/model/')?['csrf_token'=>$botCsrf]:null);
    fixture_check('Bot route denied '.$route,curl_getinfo($bot,CURLINFO_HTTP_CODE)===403);
}
fixture_check('Bot missing CSRF denied',$request($bot,['action'=>'create'])[0]===403);
fixture_check('Bot connection check allowed',$botPost(['action'=>'connection'])[0]===200);
$botChat=$botPost(['action'=>'create'])[1]['id'];
fixture_check('Bot can chat within own scope',$botPost(['action'=>'send','id'=>$botChat,'message'=>'Tư vấn an toàn'])[0]===200);
foreach (['messages','rename','archive','send'] as $action) {
    $response=$action==='messages'?$request($bot,['action'=>$action,'id'=>$id],false):$botPost(['action'=>$action,'id'=>$id,'title'=>'hack','message'=>'hack']);
    fixture_check('Bot ownership '.$action,$response[0]===404);
}
fixture_check('Bot rename own conversation',$botPost(['action'=>'rename','id'=>$botChat,'title'=>'Meow riêng'])[0]===200);
fixture_check('Bot archive own conversation',$botPost(['action'=>'archive','id'=>$botChat])[0]===200);
require $source . '/tests/fixtures/checkout/finance-checks.php';
require $source . '/tests/fixtures/checkout/bot-console-checks.php';
fixture_request($bot,$url.'/home');
fixture_check('Remember login uses the shared Console, not a separate bot page',curl_getinfo($bot,CURLINFO_HTTP_CODE)===200 && str_contains(fixture_request($bot,$url.'/home'),'class="vynx-home"') && !str_contains(fixture_request($bot,$url.'/home'),'id="meow-console"'));
$admin->query("UPDATE users SET banned=1 WHERE id=$botId");
fixture_check('Locked bot cannot open dashboard/API',$request($bot,['action'=>'state'],false)[0]!==200);
$admin->query("UPDATE users SET banned=0 WHERE id=$botId");
$fixtureDb->dis_connect();
$other = str_repeat('b', 32);
$admin->query("INSERT INTO vynx_ai_conversations VALUES ('$other', 7, 'Hội thoại riêng', 0, NOW(), NOW())");
foreach (['messages', 'rename', 'archive', 'send'] as $action) {
    $response = $action === 'messages' ? $request($clients[8], ['action'=>$action,'id'=>$other], false) : $post(['action'=>$action,'id'=>$other,'title'=>'hack','message'=>'hack']);
    fixture_check('Ownership: không ' . $action . ' hội thoại admin khác', $response[0] === 404);
}
fixture_check('Lưu trữ không xóa chat/không gọi delete remote', $post(['action'=>'archive','id'=>$id])[0] === 200 && (int)$admin->query("SELECT COUNT(*) FROM vynx_ai_messages WHERE conversation_id='$id'")->fetch_row()[0] === 11 && $request($clients[8], ['action'=>'messages','id'=>$id], false)[0] === 404);
// Populate realistic long sidebars and histories for responsive browser verification.
$previewId = str_repeat('c', 32);
$admin->query("INSERT INTO vynx_ai_conversations VALUES ('$previewId', 8, 'Hội thoại kiểm thử giao diện', 0, NOW(), NOW())");
$insert = $admin->prepare("INSERT INTO vynx_ai_messages (conversation_id,speaker,content,status,created_at) VALUES (?, 'assistant', ?, 'sent', NOW())");
$content = str_repeat('Dữ liệu kiểm thử giao diện. ', 80);
for ($i=0;$i<80;$i++) { $insert->bind_param('ss', $previewId, $content); $insert->execute(); }
for ($i=0;$i<25;$i++) { $cid=bin2hex(random_bytes(16)); $admin->query("INSERT INTO vynx_ai_conversations VALUES ('$cid',8,'Hội thoại kiểm thử $i',0,NOW(),NOW())"); }
if (in_array('--browser', $argv, true)) {
    $module = (string)getenv('VYNX_TEST_PLAYWRIGHT');
    $command = [getenv('VYNX_TEST_NODE') ?: 'node', $source . '/tests/meow-ai-browser.cjs', '--url='.$url, '--id='.$previewId];
    if ($module !== '') $command[]='--module='.$module;
    $browser = proc_open($command, [0=>['pipe','r'],1=>STDOUT,2=>STDERR], $pipes, $source, null, ['bypass_shell'=>true]);
    fclose($pipes[0]); fixture_check('Playwright desktop/mobile và thao tác chat', proc_close($browser) === 0);
}
require $source . '/tests/fixtures/checkout/bot-password-checks.php';
$admin->query("UPDATE users SET banned=1 WHERE id=8");
fixture_check('Admin bị khóa không được truy cập', $request($clients[8], ['action'=>'state'], false)[0] !== 200);
