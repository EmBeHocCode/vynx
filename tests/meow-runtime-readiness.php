<?php
if (PHP_SAPI!=='cli') exit(90);
require_once __DIR__.'/../backend/services/meow_staging_chat.php';
require_once __DIR__.'/../backend/services/support_ai.php';
$checks=0; $skipped=0;
function runtime_check(bool $condition): void { global $checks; if (!$condition) throw new RuntimeException('Runtime fixture check failed: '.($checks+1)); $checks++; }
function runtime_denied(callable $operation): void { try { $operation(); } catch (Throwable $error) { runtime_check(true); return; } runtime_check(false); }
$select=["GRANT USAGE ON *.* TO 'fixture'@'localhost'", "GRANT SELECT ON `staging_fixture`.`users` TO 'fixture'@'localhost'"];
runtime_check(vynx_meow_select_grants($select,'staging_fixture'));
foreach (["GRANT ALL PRIVILEGES ON *.* TO 'fixture'@'localhost'", "GRANT SELECT, INSERT ON `staging_fixture`.`users` TO 'fixture'@'localhost'",
    "GRANT SELECT ON `staging_fixture`.* TO 'fixture'@'localhost'", "GRANT SELECT ON `other`.`users` TO 'fixture'@'localhost'",
    "GRANT SELECT ON `staging_fixture`.`users` TO 'fixture'@'localhost' WITH GRANT OPTION", "GRANT `writer_role` TO 'fixture'@'localhost'",
    "GRANT FILE ON *.* TO 'fixture'@'localhost'", "GRANT SELECT ON `staging_fixture`.`credentials` TO 'fixture'@'localhost'"] as $bad)
    runtime_check(!vynx_meow_select_grants(array_merge($select,[$bad]),'staging_fixture'));
runtime_check(!vynx_meow_select_grants([],'staging_fixture'));
final class GrantsStatement extends PDOStatement {
    public function __construct(private array $rows) {}
    public function fetchColumn(int $column=0): mixed { return $this->rows[0][$column] ?? false; }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array { return $this->rows; }
}
final class GrantsPDO extends PDO {
    public function __construct(private array $grants) { parent::__construct('sqlite::memory:'); }
    public function getAttribute(int $attribute): mixed { return $attribute===PDO::ATTR_DRIVER_NAME?'mysql':parent::getAttribute($attribute); }
    public function query(string $query,?int $fetchMode=null,mixed ...$args): PDOStatement|false {
        if ($query==='SELECT DATABASE()') return new GrantsStatement([['staging_fixture']]);
        if ($query==='SHOW GRANTS') return new GrantsStatement(array_map(static fn($line)=>[$line],$this->grants));
        throw new RuntimeException('Unexpected fixture query');
    }
    public function setAttribute(int $attribute,mixed $value): bool { return true; }
}
runtime_check(new MeowReadDatabase(new GrantsPDO($select)) instanceof MeowReadDatabase);
runtime_denied(static fn()=>new MeowReadDatabase(new GrantsPDO(["GRANT ALL PRIVILEGES ON *.* TO 'fixture'@'localhost'"])));
final class TimeoutPDO extends PDO {
    public function __construct() { parent::__construct('sqlite::memory:'); }
    public function prepare(string $query,array $options=[]): PDOStatement|false { throw new PDOException('HYT00 synthetic query timeout'); }
}
$actor=['audience'=>'customer','subject'=>101,'permissions'=>['vps.own.read'],'tool_allowlist'=>['list_my_vps','get_my_vps_status'],
    'request_id'=>'11111111-1111-4111-8111-111111111111','conversation_id'=>'22222222-2222-4222-8222-222222222222'];
$timeout=(new MeowReadFacade(new MeowReadDatabase(new TimeoutPDO())))->read($actor,'list_my_vps',['limit'=>10]);
runtime_check(!$timeout['available'] && $timeout['data']===null && $timeout['error_code']==='BACKEND_UNAVAILABLE');
runtime_check(!str_contains(json_encode($timeout),'HYT00'));
$pdo=new PDO('sqlite::memory:');
$schema=(new MeowReadFacade(new MeowReadDatabase($pdo)))->read($actor,'list_my_vps',['limit'=>10]);
runtime_check(!$schema['available'] && $schema['data']===null);
$pdo->exec("CREATE TABLE tbl_cloudvps (id INTEGER,user_id INTEGER,provider TEXT,status TEXT,cpu INTEGER,ram INTEGER,disk INTEGER,vps_id INTEGER,password TEXT,api_key TEXT);
    INSERT INTO tbl_cloudvps VALUES (11,101,'live','active',1,2,20,999,'fixture-private-password','fixture-private-key'),(22,202,'demo','active',1,2,20,-22,'fixture-private-password','fixture-private-key'),(33,101,'demo','active',1,2,20,-33,'fixture-private-password','fixture-private-key')");
$facade=new MeowReadFacade(new MeowReadDatabase($pdo));
$list=$facade->read($actor,'list_my_vps',['limit'=>10]);
runtime_check($list['available'] && $list['provider_mode']==='mixed' && array_column($list['data']['services'],'local_service_id')===[11,33]);
runtime_check(!str_contains(json_encode($list),'password') && !str_contains(json_encode($list),'api_key') && !str_contains(json_encode($list),'fixture-private'));
$wrong=$facade->read($actor,'get_my_vps_status',['local_service_id'=>22]);
runtime_check(!$wrong['available'] && $wrong['error_code']==='FORBIDDEN');
$empty=$facade->read(array_replace($actor,['subject'=>999]),'list_my_vps',['limit'=>10]);
runtime_check($empty['available'] && $empty['data']['services']===[]);
$status=$facade->read($actor,'get_my_vps_status',['local_service_id'=>11]);
runtime_check($status['data']['lifecycle_status']==='active' && $status['data']['power_status']==='unknown' && $status['data']['telemetry']===null);

$root=realpath(sys_get_temp_dir());$directory=$root.DIRECTORY_SEPARATOR.'meow-foundation-runtime-'.bin2hex(random_bytes(8));
if (!mkdir($directory,0700) || dirname(realpath($directory))!==$root) exit(91);
$file=$directory.'/meow-read-tickets.json';$lock=$directory.'/meow-read-tickets.lock';
try {
    file_put_contents($file,'[]');
    $store=new MeowReadTicketStore($directory,dirname(__DIR__),static fn()=>false);
    runtime_denied(static fn()=>$store->change(static fn($rows)=>null));
    runtime_check(file_get_contents($file)==='[]');
    runtime_check(glob($directory.'/meow-ticket-*')===[]);
    if (is_file($lock)) unlink($lock);
    mkdir($lock,0700);
    set_error_handler(static function () { throw new RuntimeException('Synthetic lock-open failure'); });
    try { runtime_denied(static fn()=>(new MeowReadTicketStore($directory,dirname(__DIR__)))->change(static fn($rows)=>null)); }
    finally { restore_error_handler();rmdir($lock); }
    runtime_check(file_get_contents($file)==='[]');
    $large=str_repeat(' ',2097153);file_put_contents($file,$large);
    runtime_denied(static fn()=>(new MeowReadTicketStore($directory,dirname(__DIR__)))->change(static fn($rows)=>null));
    runtime_check(file_get_contents($file)===$large);
    runtime_denied(static fn()=>new MeowReadTicketStore($directory,$root));
    $link=$directory.'/linked';
    if (@symlink($file,$link)) {
        unlink($file);rename($link,$file);
        runtime_denied(static fn()=>(new MeowReadTicketStore($directory,dirname(__DIR__)))->change(static fn($rows)=>null));
        unlink($file);
    } else { $skipped++; }
} finally {
    if (dirname(realpath($directory))===$root && preg_match('/^meow-foundation-runtime-[a-f0-9]{16}$/D',basename($directory))) {
        foreach (['meow-read-tickets.json','meow-read-tickets.lock'] as $name) if (is_file($directory.'/'.$name) || is_link($directory.'/'.$name)) unlink($directory.'/'.$name);
        rmdir($directory);
    }
}
$clock=0;
$metrics=new MeowReadTelemetry(static function () use (&$clock) { return $clock+=5; },static function () { throw new RuntimeException('Collector unavailable'); });
runtime_check($metrics->measure('php_prepare',static fn()=>7)===7);
$metrics->bind('11111111-1111-4111-8111-111111111111');
runtime_check($metrics->snapshot()['correlation']===hash('sha256','meow-read-metrics-v1:11111111-1111-4111-8111-111111111111'));
runtime_denied(static fn()=>$metrics->measure('php_authorize',static function () { throw new DomainException('private session payload'); }));
runtime_check($metrics->snapshot()['events'][1]['outcome']==='forbidden');
runtime_check(!str_contains(json_encode($metrics->snapshot()),'private session'));
$result=vynx_support_ai_finalize(static fn()=>['ai_delivered'=>false,'ai_unavailable'=>false],$metrics);
$events=$metrics->snapshot()['events'];runtime_check(end($events)['outcome']==='cancelled');
runtime_denied(static fn()=>vynx_support_ai_finalize(static function () { throw new RuntimeException('rollback fixture'); },$metrics));
runtime_check(!in_array('success',array_column(array_filter($metrics->snapshot()['events'],static fn($e)=>$e['phase']==='business'),'outcome'),true));
$result=vynx_support_ai_finalize(static fn()=>['ai_delivered'=>true],$metrics);
$events=$metrics->snapshot()['events'];runtime_check(end($events)['outcome']==='success');
for($i=0;$i<150;$i++) $metrics->record('php_total','success',1);
runtime_check(count($metrics->snapshot()['events'])===128 && $metrics->snapshot()['overflow']);
echo "PASS $checks runtime readiness fixture checks; SKIP $skipped OS symlink checks\n";
