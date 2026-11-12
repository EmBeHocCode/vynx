<?php
if (PHP_SAPI !== 'cli') exit(90);
// Chỉ dùng DB trong bộ nhớ và kho tạm vừa tạo; không nạp cấu hình/khởi tạo ứng dụng hoặc gọi mạng.
require_once __DIR__ . '/../backend/services/meow_read_http.php';
$checks=0;
function preflight_check(bool $value,string $name): void { global $checks; if (!$value) throw new RuntimeException('FAIL: '.$name); $checks++; }
function preflight_denied(callable $operation,string $name): void {
    try { $operation(); } catch (Throwable $error) { preflight_check(true,$name); return; }
    preflight_check(false,$name);
}
$root=realpath(sys_get_temp_dir());
$directory=$root.DIRECTORY_SEPARATOR.'meow-foundation-preflight-'.bin2hex(random_bytes(8));
if (!mkdir($directory,0700)) exit(91);
$resolved=realpath($directory);
if (!$resolved || dirname($resolved)!==$root || !preg_match('/^meow-foundation-preflight-[a-f0-9]{16}$/D',basename($resolved))) exit(92);
try {
    $store=new MeowReadTicketStore($resolved,dirname(__DIR__));
    $file=$resolved.'/meow-read-tickets.json';
    foreach (['{','42','{"broken":[]}','["not-a-record"]'] as $bytes) {
        file_put_contents($file,$bytes);
        preflight_denied(static fn()=>$store->change(static function (&$rows) { $rows=[]; }),'corrupt store must reject before callback');
        preflight_check(file_get_contents($file)===$bytes,'corrupt source is preserved');
    }
    $hash=str_repeat('a',64);
    $row=['binding'=>['channel'=>'support','room'=>str_repeat('b',64),'user_id'=>101,'auth_session_id'=>1,'session_digest'=>str_repeat('c',64),'guest_hash'=>''],
        'actor'=>['audience'=>'customer','subject'=>101,'permissions'=>['catalog.public.read','vps.own.read'],'tool_allowlist'=>['list_public_plans','list_my_vps','get_my_vps_status']],
        'request_id'=>'11111111-1111-4111-8111-111111111111','conversation_id'=>'22222222-2222-4222-8222-222222222222',
        'issued_at'=>1,'expires_at'=>2,'consumed'=>false,'delegation'=>null,'reads'=>0];
    file_put_contents($file,json_encode([$hash=>$row],JSON_THROW_ON_ERROR));
    $store->change(static fn($rows)=>null);
    preflight_check(json_decode(file_get_contents($file),true)===[$hash=>$row],'valid record retains exact shape');
    $invalid=[];
    $bad=$row; $bad['extra']='not-allowed'; $invalid[]=$bad;
    $bad=$row; $bad['binding']['channel']='other'; $invalid[]=$bad;
    $bad=$row; $bad['binding']['room']='invalid'; $invalid[]=$bad;
    $bad=$row; $bad['binding']['user_id']='101'; $invalid[]=$bad;
    $bad=$row; $bad['actor']['subject']=202; $invalid[]=$bad;
    $bad=$row; $bad['actor']['permissions'][]='finance.write'; $invalid[]=$bad;
    $bad=$row; $bad['actor']['tool_allowlist'][]='reboot'; $invalid[]=$bad;
    $bad=$row; $bad['request_id']='invalid'; $invalid[]=$bad;
    $bad=$row; $bad['expires_at']='2'; $invalid[]=$bad;
    $bad=$row; $bad['delegation']=str_repeat('d',64); $invalid[]=$bad;
    $bad=$row; $bad['reads']=7; $invalid[]=$bad;
    $bad=$row; $bad['consumed']=true; $bad['delegation']='invalid'; $invalid[]=$bad;
    foreach ($invalid as $bad) {
        $bytes=json_encode([$hash=>$bad],JSON_THROW_ON_ERROR);
        file_put_contents($file,$bytes);
        preflight_denied(static fn()=>$store->change(static function (&$rows) { $rows=[]; }),'invalid typed record rejected before mutation');
        preflight_check(file_get_contents($file)===$bytes,'invalid typed record preserved');
    }
    file_put_contents($file,'[]');
    $store->change(static fn($rows)=>null);
    preflight_check(json_decode(file_get_contents($file),true)===[],'empty valid store remains valid');
    preflight_denied(static fn()=>$store->change(static function (&$rows) { $rows=['bad'=>[]]; }),'invalid mutation cannot overwrite valid store');
    preflight_check(json_decode(file_get_contents($file),true)===[],'failed mutation preserves source');
    $pdo=new PDO('sqlite::memory:');
    $pdo->exec('CREATE TABLE fixture_users (id INTEGER PRIMARY KEY,name TEXT); INSERT INTO fixture_users VALUES (101,\'A\'),(202,\'B\')');
    $db=new MeowReadDatabase($pdo);
    preflight_check($db->get_row_safe('SELECT name FROM fixture_users WHERE id=?',[101])['name']==='A','bound lookup');
    preflight_check($db->get_list_safe('SELECT id FROM fixture_users WHERE name=?',["A' OR 1=1 --"])===[],'prepared parameter is data');
    foreach (['INSERT INTO fixture_users VALUES (303,\'X\')','DELETE FROM fixture_users','UPDATE fixture_users SET name=\'X\'','DROP TABLE fixture_users','PRAGMA user_version','SELECT 1; SELECT 2'] as $sql)
        preflight_denied(static fn()=>$db->get_list_safe($sql),'write or multi statement rejected');
    preflight_check((int)$db->get_row_safe('SELECT COUNT(*) AS n FROM fixture_users')['n']===2,'rows unchanged after rejected SQL');
    preflight_denied(static fn()=>$db->get_list_safe('SELECT id FROM missing_fixture'),'query error does not become empty array');
    preflight_check($db->get_list_safe('SELECT id FROM fixture_users WHERE id=?',[999])===[],'real zero remains empty');
    foreach (['production','development',''] as $environment) preflight_check(vynx_meow_read_transport_gate('POST',true,'Bearer '.str_repeat('x',32),str_repeat('x',32),'1',$environment)===404,'non staging callback closed');
    preflight_check(vynx_meow_read_transport_gate('POST',false,'Bearer '.str_repeat('x',32),str_repeat('x',32),'1','staging')===403,'no forwarded TLS bypass');
    echo "PASS $checks offline PHP preflight checks\n";
} finally {
    // Không liệt kê rồi chuyển đường dẫn sang shell khác để di chuyển; chỉ xử lý thư mục vừa tạo đã kiểm chứng này.
    if (realpath($resolved)===$resolved && dirname($resolved)===$root && preg_match('/^meow-foundation-preflight-[a-f0-9]{16}$/D',basename($resolved))) {
        foreach (['meow-read-tickets.json','meow-read-tickets.lock'] as $name) if (is_file($resolved.'/'.$name)) unlink($resolved.'/'.$name);
        rmdir($resolved);
    }
}
