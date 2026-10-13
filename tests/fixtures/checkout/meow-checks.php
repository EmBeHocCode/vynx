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
$other = str_repeat('b', 32);
$admin->query("INSERT INTO vynx_ai_conversations VALUES ('$other', 7, 'Hội thoại riêng', 0, NOW(), NOW())");
foreach (['messages', 'rename', 'archive', 'send'] as $action) {
    $response = $action === 'messages' ? $request($clients[8], ['action'=>$action,'id'=>$other], false) : $post(['action'=>$action,'id'=>$other,'title'=>'hack','message'=>'hack']);
    fixture_check('Ownership: không ' . $action . ' hội thoại admin khác', $response[0] === 404);
}
fixture_check('Lưu trữ không xóa chat/không gọi delete remote', $post(['action'=>'archive','id'=>$id])[0] === 200 && (int)$admin->query('SELECT COUNT(*) FROM vynx_ai_messages')->fetch_row()[0] === 11 && $request($clients[8], ['action'=>'messages','id'=>$id], false)[0] === 404);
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
$admin->query("UPDATE users SET banned=1 WHERE id=8");
fixture_check('Admin bị khóa không được truy cập', $request($clients[8], ['action'=>'state'], false)[0] !== 200);
