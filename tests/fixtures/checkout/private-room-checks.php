<?php
require_once $source . '/backend/services/ai_private_memory.php';
$admin->query("SET time_zone='+07:00'");
$endpoint = $url . '/model/admin/meow-ai';
$tokens = [];
foreach ([8,9] as $actorId) {
    $clients[$actorId]=curl_init(); curl_setopt_array($clients[$actorId],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Private-Room-Fixture']);
    $html=fixture_request($clients[$actorId],$url.'/login'); preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
    fixture_json($clients[$actorId],$url.'/model/login',['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$actorId,'password'=>'Test-only-login-123!']);
}
$call = static function (int $actor, string $action, array $fields=[], bool $post=true) use ($clients,$endpoint,&$tokens): array {
    $client=$clients[$actor];
    curl_setopt_array($client,[CURLOPT_URL=>$endpoint.($post?'':'?'.http_build_query($fields+['action'=>$action])),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_POST=>$post]);
    if ($post) curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($fields+['action'=>$action,'csrf_token'=>$tokens[$actor]??'']));
    $body=curl_exec($client); return [(int)curl_getinfo($client,CURLINFO_HTTP_CODE),json_decode((string)$body,true)];
};
$html=fixture_request($clients[8],$url.'/cpanel/meow-ai'); preg_match('/data-csrf="([^"]+)"/',$html,$match); $tokens[8]=$match[1]??'';
fixture_check('Admin có CSRF và công cụ phòng riêng', $tokens[8]!=='' && str_contains($html,'id="meow-delete"'));
$id=$call(8,'create')[1]['id'];
$call(8,'settings',['enabled'=>'1','fast'=>'0','support_enabled'=>'0','timeout'=>'5','max_message'=>'2000']);
fixture_check('Gửi đúng scope phòng riêng và active history', $call(8,'send',['id'=>$id,'message'=>'Hãy nhớ ưu tiên gói VPS cho website.'])[0]===200);
fixture_check('Gửi lượt hai giữ lịch sử đúng phòng', $call(8,'send',['id'=>$id,'message'=>'Tiếp tục nhé'])[0]===200);
foreach (['staff','sp_admin'] as $role) {
    $admin->query("UPDATE users SET level='$role' WHERE id=9");
    $html=fixture_request($clients[9],$url.'/cpanel/meow-ai'); preg_match('/data-csrf="([^"]+)"/',$html,$match); $tokens[9]=$match[1]??'';
    fixture_check($role.' vào chat, không sửa cài đặt', curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===200 && $tokens[9]!=='' && !str_contains($html,'id="meow-settings-form"'));
    fixture_check($role.' API settings bị chặn', $call(9,'settings',['enabled'=>'0'])[0]===403);
    foreach (['messages','rename','archive','restore','delete','sync_memory','send'] as $action) {
        fixture_check($role.' không truy cập phòng admin: '.$action, $call(9,$action,['id'=>$id,'title'=>'evil','message'=>'evil','confirm'=>'delete'],$action!=='messages')[0]===404);
    }
    $own=$call(9,'create')[1]['id']??'';
    fixture_check($role.' tạo phòng riêng', strlen($own)===32 && $call(9,'messages',['id'=>$own],false)[0]===200);
    fixture_check('Admin không đọc phòng '.$role, $call(8,'messages',['id'=>$own],false)[0]===404);
    fixture_check($role.' không được sửa role qua API chat',$call(9,'promote',['level'=>'admin'])[0]===400);
}
file_put_contents($root.'/memory-offline.flag','fixture');
fixture_check('Archive offline thông báo pending', $call(8,'archive',['id'=>$id])[1]['memory_status']==='pending');
unlink($root.'/memory-offline.flag');
fixture_check('Retry archive đồng bộ thành công', $call(8,'sync_memory',['id'=>$id])[1]['memory_status']==='synced');
$call(8,'rename',['id'=>$id,'title'=>'Phòng đã lưu trữ']);
fixture_check('Đổi tên lưu trữ revision mới', fixture_row($admin,"SELECT revision,status FROM vynx_ai_memory_jobs WHERE conversation_id='$id'")===['revision'=>'2','status'=>'done']);
file_put_contents($root.'/memory-offline.flag','fixture');
fixture_check('Restore offline thu hồi khỏi allowlist tại web', $call(8,'restore',['id'=>$id])[1]['memory_status']==='pending');
$call(8,'archive',['id'=>$id]);
unlink($root.'/memory-offline.flag');
fixture_check('Archive lại giữ revision tăng dần', $call(8,'sync_memory',['id'=>$id])[1]['memory_status']==='synced' && fixture_row($admin,"SELECT revision FROM vynx_ai_memory_jobs WHERE conversation_id='$id'")['revision']==='4');
fixture_check('Thiếu confirm không xóa nội dung', $call(8,'delete',['id'=>$id])[0]===400 && (int)$admin->query("SELECT COUNT(*) FROM vynx_ai_messages WHERE conversation_id='$id'")->fetch_row()[0]===4);
file_put_contents($root.'/memory-offline.flag','fixture');
fixture_check('Delete offline xóa local, job vẫn pending', $call(8,'delete',['id'=>$id,'confirm'=>'delete'])[1]['memory_status']==='pending' && (int)$admin->query("SELECT COUNT(*) FROM vynx_ai_messages WHERE conversation_id='$id'")->fetch_row()[0]===0);
unlink($root.'/memory-offline.flag');
fixture_check('Retry xóa sau khi mất phòng vẫn thành công', $call(8,'sync_pending')[0]===200 && fixture_row($admin,"SELECT status,action FROM vynx_ai_memory_jobs WHERE conversation_id='$id'")===['status'=>'done','action'=>'delete']);
fixture_check('Không khôi phục phòng đã xóa', $call(8,'restore',['id'=>$id])[0]===404);
$old=str_repeat('e',32); $admin->query("INSERT INTO vynx_ai_conversations VALUES ('$old',8,'Archive cũ',1,NOW(),NOW())");
fixture_check('Archive cũ được đồng bộ thủ công lần đầu', $call(8,'sync_memory',['id'=>$old])[1]['memory_status']==='synced');
