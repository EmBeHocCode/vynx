<?php
if (PHP_SAPI !== 'cli') exit(90);
// Chỉ kiểm lớp truyền tải/phản hồi: không khởi tạo ứng dụng, đọc DB thật, gọi HTTP hoặc dùng thông tin xác thực.
require_once __DIR__ . '/../backend/services/meow_staging_chat.php';
$checks=0;
function staging_check($condition): void { global $checks; $checks++; if (!$condition) throw new RuntimeException('Check failed: '.$checks); }
function staging_denied(callable $operation): void { try { $operation(); } catch (Throwable $error) { staging_check(true); return; } staging_check(false); }
$gateway=['ticket'=>str_repeat('a',64),'request_id'=>'11111111-1111-4111-8111-111111111111','conversation_id'=>'22222222-2222-4222-8222-222222222222'];
$reply=['success'=>true,'data'=>['reply'=>'Synthetic safe reply','request_id'=>$gateway['request_id'],'conversation_id'=>$gateway['conversation_id'],'actionsEnabled'=>false,'mode'=>'chat_only']];
$transport=static fn()=>['status'=>200,'body'=>json_encode($reply)];
$verified=0;
$turn=new MeowStagingChatTurn($gateway,'https://fixture.invalid/api/internal/vynx-read-chat','fixture-not-real',2000,$transport,static function () use (&$verified) { $verified++; });
staging_check(json_encode($turn)==='{}');
staging_check($turn->reply('test',[])==='Synthetic safe reply');
staging_check($verified===1);
staging_denied(static fn()=>$turn->reply('replay',[]));
foreach ([403,503] as $status) staging_denied(static fn()=>(new MeowStagingChatTurn($gateway,'unused','fixture',2000,static fn()=>['status'=>$status,'body'=>'secret upstream error'],static fn()=>null))->reply('test',[]));
foreach (['request_id'=>'wrong','conversation_id'=>'wrong','actionsEnabled'=>true,'mode'=>'write','reply'=>''] as $field=>$value) {
    $bad=$reply; $bad['data'][$field]=$value;
    staging_denied(static fn()=>(new MeowStagingChatTurn($gateway,'unused','fixture',2000,static fn()=>['status'=>200,'body'=>json_encode($bad)],static fn()=>null))->reply('test',[]));
}
staging_denied(static fn()=>(new MeowStagingChatTurn($gateway,'unused','fixture',2000,$transport,static function () { throw new DomainException('revoked'); }))->reply('test',[]));
staging_denied(static fn()=>(new MeowStagingChatTurn($gateway,'unused','fixture',20,static function () use ($reply) { usleep(30000); return ['status'=>200,'body'=>json_encode($reply)]; },static fn()=>null))->reply('test',[]));
// Cho nơi gọi đủ hạn thời gian được phép nhưng cố ý để phản hồi truyền tải tới sau lúc hết hạn.
$late=new MeowStagingChatTurn($gateway,'unused','fixture',1100,static function () use ($reply) { usleep(1110000); return ['status'=>200,'body'=>json_encode($reply)]; },static fn()=>null);
staging_denied(static fn()=>$late->reply('test',[]));
staging_denied(static fn()=>(new MeowStagingChatTurn($gateway,'unused','fixture',2000,$transport))->reply('test',[]));
putenv('MEOW_STAGING_CHAT_ENABLED=0'); staging_check(!vynx_meow_staging_selected());
putenv('MEOW_STAGING_CHAT_ENABLED=1'); putenv('APP_ENV=production');
staging_denied(static fn()=>vynx_meow_staging_prepare('admin',str_repeat('a',32),'csrf','',45));
echo "PASS $checks staging chat checks\n";
