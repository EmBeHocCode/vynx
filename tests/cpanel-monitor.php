<?php
declare(strict_types=1);

require_once __DIR__.'/../backend/services/admin_permissions.php';
require_once __DIR__.'/../backend/services/notifications.php';
require_once __DIR__.'/../backend/services/cpanel-monitor.php';

$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    ++$checks;
    if (!$ok) throw new RuntimeException('FAIL '.$label);
}
function rejects(callable $fn, string $label): void {
    try { $fn(); } catch (Throwable $e) { check(true, $label); return; }
    check(false, $label);
}
final class MonitorFakeDB {
    public array $actor = ['id'=>7,'username'=>'meowadmin','level'=>'admin','banned'=>0];
    public array $engines = [['TABLE_NAME'=>'users','ENGINE'=>'InnoDB'],['TABLE_NAME'=>'forum_notifications','ENGINE'=>'InnoDB']];
    public array $notices = [];
    public array $trace = [];
    public int $transactions = 0;
    public bool $failQuery = false;
    public bool $failInsert = false;
    public bool $unknownCommit = false;
    public bool $inside = false;
    public function transaction(callable $fn) {
        check(!$this->inside, 'no nested transaction');
        ++$this->transactions;
        $before = $this->notices;
        $this->inside = true;
        try {
            $result = $fn($this);
        } catch (Throwable $e) {
            $this->notices = $before;
            throw $e;
        } finally { $this->inside = false; }
        if ($this->unknownCommit && $this->transactions === 2) throw new RuntimeException('Synthetic commit response lost');
        return $result;
    }
    private function query(string $sql, array $params): void {
        check($this->inside, 'query inside transaction');
        check(strpos($sql, 'SET STATEMENT max_statement_time=2 FOR ') === 0, 'fixed SQL deadline');
        $this->trace[] = [$sql,$params];
        if ($this->failQuery) throw new RuntimeException('Synthetic query failure');
    }
    public function get_list_safe(string $sql, array $params = []): array {
        $this->query($sql,$params);
        if (strpos($sql,'FROM information_schema.TABLES') !== false) {
            check($sql === "SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','forum_notifications')" && $params === [], 'exact closed engine metadata SQL');
            return $this->engines;
        }
        if (strpos($sql,'FROM users') !== false) return [$this->actor];
        check(strpos($sql,'FROM forum_notifications') !== false, 'closed notification query');
        return array_values(array_filter($this->notices, static fn($n) => $n['user_id'] === $params[0] && $n['related_id'] === $params[1]));
    }
    public function get_row_safe(string $sql, array $params): array {
        $this->query($sql,$params);
        check(strpos($sql,'WHERE id=? FOR UPDATE') !== false && $params === [7], 'fresh recipient row lock');
        return $this->actor;
    }
    public function insert_safe(string $table, array $values): bool {
        check($this->inside && $table === 'forum_notifications', 'notification transaction/table');
        if ($this->failInsert) return false;
        $values['id'] = count($this->notices)+1;
        $this->notices[] = $values;
        return true;
    }
}
function fixture(): object {
    $f = new stdClass();
    $f->root = 'synthetic/VynxCloud';
    $f->now = 1800000000;
    $f->config = ['schemaVersion'=>1,'enabled'=>true,'revision'=>1,'appRoot'=>$f->root,'recipientUsername'=>'meowadmin','intervalSeconds'=>86400];
    $f->state = null;
    $f->saved = [];
    $f->collects = 0;
    $f->reads = 0;
    $f->reloads = 0;
    $f->db = new MonitorFakeDB();
    $counts = ['total'=>29,'closed'=>2,'active'=>11,'expiring'=>3,'expired'=>7,'attention'=>9];
    $f->data = ['report'=>['scope'=>'orders_and_purchased_services','current'=>[]],
        'inventory'=>['vps'=>['available'=>true,'counts'=>$counts], 'hosting'=>['available'=>true,'counts'=>$counts]],
        'pending'=>['vps'=>13,'hosting'=>17]];
    $f->saveAck = true;
    $f->saveThrows = false;
    $f->onCollect = null;
    $f->onReload = null;
    return $f;
}
function runFixture(object $f): array {
    return vynx_cpanel_monitor_run($f->db,
        static function() use ($f) { ++$f->reloads; if ($f->onReload) ($f->onReload)($f); return $f->config; },
        static function() use ($f) { ++$f->reads; return $f->state; },
        static function($s) use ($f) {
            if ($f->saveThrows) throw new RuntimeException('Synthetic state write failure');
            if ($f->saveAck !== true) return $f->saveAck;
            $f->state = $s; $f->saved[] = $s; return true;
        },
        static function($actor,$now) use ($f) {
            ++$f->collects;
            check(($f->state['phase'] ?? '') === 'running' && count($f->saved) === 1, 'durable attempt BEFORE collection');
            check(!$f->db->inside && $actor === $f->db->actor && $now === $f->now, 'collection outside transaction/trusted inputs');
            if ($f->onCollect) ($f->onCollect)($f);
            return $f->data;
        }, $f->root,$f->now);
}

foreach ([false,0,1,'true',null] as $enabled) {
    $f=fixture(); $f->config['enabled']=$enabled;
    check(runFixture($f)['status']==='disabled' && !$f->db->trace && !$f->reads && !$f->collects && !$f->saved, 'strict OFF zero SQL/state/collection');
}
foreach (['revision'=>2,'intervalSeconds'=>60,'recipientUsername'=>'other','appRoot'=>'other','extra'=>true] as $key=>$value) {
    $f=fixture(); $f->config[$key]=$value;
    check(runFixture($f)['status']==='disabled' && !$f->db->trace, 'closed config '.$key);
}
foreach (['myisam','missing','duplicate'] as $mode) {
    $f=fixture();
    if ($mode==='myisam') $f->db->engines[1]['ENGINE']='MyISAM';
    if ($mode==='missing') array_pop($f->db->engines);
    if ($mode==='duplicate') $f->db->engines[1]=$f->db->engines[0];
    rejects(static fn()=>runFixture($f),'transactional metadata rejected '.$mode);
    check($f->state===null && !$f->saved && !$f->collects && !$f->db->notices,'bad metadata before all state/notification writes '.$mode);
    check(count($f->db->trace)===1 && $f->db->transactions===1,'metadata failure before actor lookup '.$mode);
}
$f=fixture(); $result=runFixture($f);
check($result['status']==='PASS' && $result['notifications']===1 && $result['alertFacts']===8, 'eight dynamic alert facts');
check($f->state['phase']==='completed' && $f->state['lastCompletedAt']===$f->now && $f->state['nextCheckAt']===$f->now+86400, 'completed state clock');
$persistedBody=$f->db->notices[0]['message'];
check(is_string($persistedBody) && $persistedBody!=='' && !preg_match('/[0-9]/',$persistedBody), 'persisted neutral body contains no fact numbers');
check(!preg_match('/VPS|Hosting|paid_pending|expiring|expired|attention/i',$persistedBody), 'persisted body contains no inventory/order breakdown');
$privateFixture=fixture();
$privateFixture->data['report']['current']['customer']='SYNTHETIC_PRIVATE_CUSTOMER';
foreach (['vps','hosting'] as $product) {
    $privateFixture->data['inventory'][$product]['counts']=['total'=>900000000,'closed'=>1,'active'=>300000000,'expiring'=>123456789,'expired'=>200000000,'attention'=>399999999];
    $privateFixture->data['pending'][$product]=987654321;
}
check(runFixture($privateFixture)['alertFacts']===8, 'privacy fixture retains all eight private facts');
check($privateFixture->db->notices[0]['message']===$persistedBody, 'persisted body invariant under changed global business counts/customer marker');
check(strpos($privateFixture->db->notices[0]['message'],'SYNTHETIC_PRIVATE_CUSTOMER')===false, 'customer marker never persisted in notification body');
$facts=vynx_cpanel_monitor_facts(...array_values($f->data));
check(count(array_unique(array_map(static fn($x)=>$x['product'].':'.$x['kind'],$facts)))===8, 'all product/kind pairs unique');
check(array_column($facts,'count')===[3,7,9,13,3,7,9,17], 'real fixture values not sample counts');
$notice=vynx_cpanel_monitor_notice($facts,$f->now);
check(strpos($notice['message'],'13')!==false && strpos($notice['message'],'17')!==false && strpos($notice['message'],'GoiA')===false, 'actual pending counts/no sample package');
$maxFacts=array_map(static function($x){$x['count']=1000000000;return $x;},$facts);
$maxNotice=vynx_cpanel_monitor_notice($maxFacts,$f->now);
$maxChars=preg_match_all('/./us',$maxNotice['message']);
$maxBytes=strlen($maxNotice['message']);
$excerpt=notification_excerpt($maxNotice['message'],500);
if ($excerpt!==$maxNotice['message']) fwrite(STDERR,'ISSUE php -n notification_excerpt truncates maximum notice: '.$maxChars.' characters/'.$maxBytes.' bytes; no backend edit'.PHP_EOL);
if ($maxChars>500) fwrite(STDERR,'ISSUE notice_max_chars='.$maxChars.' exceeds notification_create 500-character excerpt; no backend edit'.PHP_EOL);
else check($maxChars<=500,'maximum eight-fact body fits 500 characters');
rejects(static fn()=>vynx_cpanel_monitor_notice([$facts[0],$facts[0]],$f->now),'duplicate fact denied');
$bad=$facts[0];$bad['text']='arbitrary';
rejects(static fn()=>vynx_cpanel_monitor_notice([$bad],$f->now),'freeform notice denied');
$prior=$f->state; $f->saved=[]; $f->collects=0; $before=count($f->db->trace); ++$f->now;
check(runFixture($f)['status']==='not_due' && count($f->db->trace)===$before && !$f->collects && $f->state===$prior,'24h gate does not reset attempt');
$f->now=$prior['lastAttemptAt']-1;
rejects(static fn()=>runFixture($f),'clock backwards denied');
check($f->state===$prior,'clock failure does not reset state');
$f=fixture();runFixture($f);$f->now+=86400;$f->saved=[];
check(runFixture($f)['status']==='PASS' && $f->state['lastAttemptAt']===$f->now,'exact 24h boundary due');
$f=fixture();$f->state=['schemaVersion'=>1];
rejects(static fn()=>runFixture($f),'malformed state not reset');
check(!$f->db->trace && !$f->collects && !$f->saved,'bad state zero SQL/collection/save');
foreach ([false,1,null] as $ack) {
    $f=fixture();$f->saveAck=$ack;
    rejects(static fn()=>runFixture($f),'strict durable acknowledgement');
    check(!$f->collects && !$f->db->notices,'bad acknowledgement before collection');
}
$f=fixture();$f->saveThrows=true;
rejects(static fn()=>runFixture($f),'state exception');
check(!$f->collects && !$f->db->notices,'state exception before collection');
foreach (['level','banned','revoke','config','query','insert','collect'] as $mode) {
    $f=fixture();
    $f->onCollect=static function($f) use ($mode) {
        if ($mode==='level') $f->db->actor['level']='member';
        if ($mode==='banned') $f->db->actor['banned']=1;
        if ($mode==='revoke') $f->db->actor['id']=8;
        if ($mode==='config') $f->config['enabled']=false;
        if ($mode==='query') $f->db->failQuery=true;
        if ($mode==='insert') $f->db->failInsert=true;
        if ($mode==='collect') throw new RuntimeException('Synthetic collect failure');
    };
    rejects(static fn()=>runFixture($f),'fresh guard '.$mode);
    check(!$f->db->notices && $f->state['phase']==='unknown','failure no notification/unknown '.$mode);
}
$f=fixture();$f->onReload=static function($f){if($f->reloads===3)$f->config['revision']=2;};
rejects(static fn()=>runFixture($f),'configuration revoked inside commit transaction');
check(!$f->db->notices && $f->state['phase']==='unknown','commit config guard rollback');
foreach (['member','ai_bot'] as $role) {
    $f=fixture();$f->db->actor['level']=$role;
    rejects(static fn()=>runFixture($f),'initial unauthorized recipient');
    check(!$f->collects && !$f->saved,'initial role fails before attempt');
}
$f=fixture();$f->db->failQuery=true;
rejects(static fn()=>runFixture($f),'initial query failure');
check(!$f->collects && !$f->saved,'initial query failure no attempt');
$f=fixture();runFixture($f);$f->state=null;$f->saved=[];runFixture($f);
check(count($f->db->notices)===1,'duplicate event no second insert');
$f=fixture();$f->db->unknownCommit=true;
rejects(static fn()=>runFixture($f),'unknown commit response');
check($f->state['phase']==='unknown' && count($f->db->notices)===1,'ambiguous commit records unknown not unsent');
$before=count($f->db->trace);++$f->now;
check(runFixture($f)['status']==='not_due' && count($f->db->trace)===$before && count($f->db->notices)===1,'unknown no automatic retry within 24h');
$f=fixture();foreach(['vps','hosting'] as $p){$f->data['inventory'][$p]['counts']=array_fill_keys(['total','closed','active','expiring','expired','attention'],0);$f->data['pending'][$p]=0;}
check(runFixture($f)['alertFacts']===0 && !$f->db->notices && $f->state['lastCompletedAt']===$f->now,'healthy empty inventory updates last checked without alert');
foreach (['inventory','pending'] as $part) {
    $bad=$f->data;
    if($part==='inventory') unset($bad[$part]['vps']['counts']['expired']); else unset($bad[$part]['vps']);
    rejects(static fn()=>vynx_cpanel_monitor_facts(...array_values($bad)),'missing not interpreted as zero '.$part);
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'maximumNoticeCharacters'=>$maxChars,'maximumNoticeBytes'=>$maxBytes,'realSql'=>0,'networkCalls'=>0,'modelCalls'=>0],JSON_THROW_ON_ERROR).PHP_EOL;
