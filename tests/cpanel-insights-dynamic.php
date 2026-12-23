<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__.'/../backend/services/sales_report.php';
require_once __DIR__.'/../backend/services/inline-monthly-read.php';
require_once __DIR__.'/../backend/services/cpanel-insights.php';
// Only the upstream action-access dependency is stubbed; report and inline guards are actual source.
function vynx_ai_action_access(array $actor,string $action,string $method):bool{return vynx_admin_can($actor,'ai.chat') && $method==='POST';}
$checks=0;
function insight_check(bool $ok,string $label):void{global $checks;++$checks;if(!$ok)throw new RuntimeException('FAIL '.$label);}
function insight_reject(callable $fn,string $label):void{try{$fn();}catch(Throwable $e){insight_check(true,$label);return;}insight_check(false,$label);}
final class InsightsFakeDB {
    public array $actor=['id'=>7,'username'=>'meowadmin','level'=>'admin','banned'=>0];
    public array $binding=['owner'=>7,'auth_session_id'=>11,'session_digest'=>''];
    public int $now;public int $tx=0;public bool $inside=false;public bool $revoked=false;public bool $archived=false;
    public bool $empty=false;public bool $missing=false;public bool $badEngine=false;public string $isolation='REPEATABLE-READ';
    public ?string $fail=null;public $onTransaction=null;public array $trace=[];
    public function __construct(int $now){$this->now=$now;$this->binding['session_digest']=str_repeat('a',64);}
    public function query(string $sql):bool{insight_check($sql==='SET TRANSACTION READ ONLY' && !$this->inside,'explicit read only before transaction');$this->trace[]=$sql;return true;}
    public function transaction(callable $fn){insight_check(!$this->inside,'no nested report transaction');++$this->tx;if($this->onTransaction)($this->onTransaction)($this);$this->inside=true;try{return $fn($this);}finally{$this->inside=false;}}
    public function get_row_safe(string $sql,array $params=[]){$rows=$this->get_list_safe($sql,$params);return $rows[0]??false;}
    public function get_list_safe(string $sql,array $params=[]):array{
        insight_check($this->inside,'all data reads transactional');$this->trace[]=[$sql,$params];
        $prefix='SET STATEMENT max_statement_time=2 FOR ';
        if(strpos($sql,$prefix)===0)$sql=substr($sql,strlen($prefix));
        $name=array_search($sql,vynx_cpanel_insights_sql(),true);
        if($name===false && str_ends_with($sql,' FOR UPDATE'))$name=array_search(substr($sql,0,-11),vynx_cpanel_insights_sql(),true);
        if($name===false && strpos($sql,'COUNT(CASE')!==false){
            insight_check(strpos($sql,'FROM tbl_cloudvps')!==false||strpos($sql,'FROM purchased_hosting')!==false,'closed inventory table');
            return [['total'=>9,'closed'=>1,'active'=>5,'expiring'=>2,'expired'=>1,'attention'=>2]];
        }
        insight_check(is_string($name),'actual allowlisted SQL');
        if($this->fail===$name)throw new RuntimeException('Synthetic query failure');
        if($name==='actor')return [$this->actor];
        if($name==='session')return [['session_digest'=>$this->binding['session_digest'],'revoked_at'=>$this->revoked?'2026-01-01 00:00:00':null,'expires_at'=>date('Y-m-d H:i:s',$this->now+3600),'idle_expires_at'=>date('Y-m-d H:i:s',$this->now+1800)]];
        if($name==='room')return [['id'=>str_repeat('b',32),'archived'=>$this->archived?1:0]];
        if($name==='isolation')return [['isolation_level'=>$this->isolation]];
        if($name==='engines')return array_map(fn($table)=>['TABLE_NAME'=>$table,'ENGINE'=>$this->badEngine?'MyISAM':'InnoDB'],['users','auth_sessions','vynx_ai_conversations','commerce_orders','commerce_order_items','commerce_fulfillments']);
        if($this->missing)return [];
        $fields=match($name){
            'orders_all'=>['created_orders','paid_orders','created_units','paid_units','paid_value','paid_incomplete','invalid_rows'],
            'services_all'=>['services','invalid_rows'],
            'packages_all'=>['package_id','paid_units','paid_orders','paid_value'],
            'pending_all_time'=>['paid_incomplete','invalid_rows'],
            default=>throw new RuntimeException('Unexpected old-mode operation')};
        $sentinel=array_merge(['sentinel'=>1,'kind'=>'','mode'=>''],array_fill_keys($fields,0));
        if($name==='packages_all')$sentinel['package_name']=null;
        if($this->empty)return [$sentinel];
        $row=static fn($kind,$values)=>array_merge(['sentinel'=>0,'kind'=>$kind,'mode'=>'all'],array_combine($fields,$values));
        return match($name){
            'orders_all'=>[$sentinel,$row('vps',[5,3,8,6,600,2,0]),$row('hosting',[2,1,2,1,100,1,0])],
            'services_all'=>[$sentinel,$row('vps',[3,0]),$row('hosting',[1,0])],
            'pending_all_time'=>[$sentinel,$row('vps',[7,0]),$row('hosting',[4,0])],
            'packages_all'=>[$sentinel,array_merge($row('vps',[10,4,2,400]),['package_name'=>'Actual Vps One']),array_merge($row('vps',[20,2,1,200]),['package_name'=>'Actual Vps Two']),array_merge($row('hosting',[30,1,1,100]),['package_name'=>'Actual Hosting'])]};
    }
}
$now=(new DateTimeImmutable('2026-12-13 12:00:00'))->getTimestamp();$room=str_repeat('b',32);
$temp=sys_get_temp_dir().'/vynx-insights-test-'.bin2hex(random_bytes(10));
$root=$temp.'/VynxCloud';$private=$temp.'/VynxCloud-secrets/admin-inline-read';
mkdir($root,0700,true);mkdir($private,0700,true);
$setConfig=static function(bool $enabled)use($private,$root):void{file_put_contents($private.'/config.json',json_encode(['enabled'=>$enabled,'canaryUsername'=>'meowadmin','appRoot'=>realpath($root)],JSON_THROW_ON_ERROR));clearstatcache();};
$read=static fn($db,$request=['period'=>'month_to_date','top'=>5])=>vynx_cpanel_insights_read($db,$root,$db->binding,$room,$request,$now);
try{
    $p=vynx_cpanel_insights_period($now,'2026-11');
    insight_check($p['current']===['start'=>'2026-11-01 00:00:00','end'=>'2026-12-01 00:00:00'],'selected full month bounds');
    insight_check(vynx_cpanel_insights_period($now)['current']['end']==='2026-12-13 12:00:00','month to date clock');
    $march=vynx_cpanel_insights_period((new DateTimeImmutable('2026-04-01'))->getTimestamp(),'2026-03');
    insight_check($march['previousClipped'] && !$march['comparable'],'short previous month clipped not false comparison');
    foreach(['2027-01','2026-13','2026-1','2026-11 extra'] as $month)insight_reject(static fn()=>vynx_cpanel_insights_period($now,$month),'bad/future month');
    $setConfig(false);$db=new InsightsFakeDB($now);
    insight_check($read($db)['reason']==='disabled' && !$db->trace,'OFF no SQL');
    $setConfig(true);$db=new InsightsFakeDB($now);$result=$read($db);$report=$result['report'];
    insight_check($result['available']===true,'actual insights report success');
    insight_check(array_keys($report['current']['vps'])===['all'] && array_keys($report['current']['hosting'])===['all'],'dynamic all contract no three-mode assumptions');
    insight_check($report['current']['vps']['all']['paidUnits']===6 && $report['current']['hosting']['all']['paidOrderLineValueVnd']===100,'actual distinct product metrics');
    insight_check($report['operationalPending']===['vps'=>7,'hosting'=>4],'all-time pending not cohort pending');
    $top=$report['packageRanking']['products']['vps']['all'];
    insight_check($top[0]['packageName']==='Actual Vps One' && $top[0]['paidUnits']===4 && $top[0]['shareBps']===6666,'actual package name/ranking denominator');
    insight_check($report['inventory']['vps']['counts']['total']===9 && $report['signals']['ticketGrowth']['available']===false,'actual inventory/unsupported signal unavailable');
    insight_check($db->tx===5,'fresh guard transaction after snapshot and inventory');
    $db=new InsightsFakeDB($now);insight_check($read($db,['period'=>'month','month'=>'2026-11','top'=>5])['available'],'selected month read');
    foreach(['role','ban','revoke','archived','username','disabled'] as $mode){
        $setConfig(true);$db=new InsightsFakeDB($now);
        $db->onTransaction=static function($db)use($mode,$setConfig){if($db->tx!==5)return;if($mode==='role')$db->actor['level']='member';if($mode==='ban')$db->actor['banned']=1;if($mode==='revoke')$db->revoked=true;if($mode==='archived')$db->archived=true;if($mode==='username')$db->actor['username']='other';if($mode==='disabled')$setConfig(false);};
        // Configuration is checked before entering the final guard transaction.
        if($mode==='disabled')$db->onTransaction=static function($db)use($setConfig){if($db->tx===4)$setConfig(false);};
        $denied=$read($db);insight_check(!$denied['available'] && $denied['report']===null,'fresh drift hides report '.$mode);
    }
    $setConfig(true);
    foreach(['orders_all','packages_all','session'] as $operation){$db=new InsightsFakeDB($now);$db->fail=$operation;$denied=$read($db);insight_check(!$denied['available'] && $denied['report']===null,'query failure not zero '.$operation);}
    foreach(['badEngine','missing'] as $flag){$db=new InsightsFakeDB($now);$db->$flag=true;insight_check(!$read($db)['available'],'aggregate/engine unavailable '.$flag);}
    $db=new InsightsFakeDB($now);$db->isolation='READ-COMMITTED';insight_check(!$read($db)['available'],'snapshot isolation required');
    $db=new InsightsFakeDB($now);$db->empty=true;$empty=$read($db);
    insight_check($empty['available'] && $empty['report']['current']['vps']['all']['paidUnits']===0 && $empty['report']['packageRanking']['products']['vps']['all']===[],'sentinel true empty is zero not missing');
    $db=new InsightsFakeDB($now);$db->actor['level']='member';insight_check($read($db)['reason']==='permission' && $db->tx===1,'initial permission before business collect');
    $db=new InsightsFakeDB($now);$view=new VynxCpanelInsightsDatabase($db);
    insight_reject(static fn()=>$view->get_list_safe('SELECT secret FROM users'),'closed facade rejects arbitrary SQL');
    insight_reject(static fn()=>$view->rows('orders_all',[]),'closed parameter count');
    insight_check(vynx_cpanel_insights_handle($db,$root,$db->binding,'GET',[],$now)['httpStatus']===405,'HTTP method gate');
    insight_check(vynx_cpanel_insights_handle($db,$root,$db->binding,'POST',['id'=>$room,'period'=>'month_to_date','extra'=>1],$now)['httpStatus']===400,'HTTP extras rejected');
    $db=new InsightsFakeDB(time());
    $text=vynx_inline_reply($db,['selection'=>['month'=>null],'binding'=>$db->binding,'room'=>$room],$root);
    insight_check(vynx_inline_has_marker($text) && strpos($text,'YYYY-MM')!==false,'actual inline clarify preserves marker');
    $rows=[['content'=>VYNX_INLINE_FINANCE_MARKER."\nPrivate aggregate"]];
    insight_check(vynx_inline_history($db,$db->binding,$room,$rows)[0]['content']==='Private aggregate','actual inline history reauthorizes financial marker');
    $db->actor['level']='member';insight_reject(static fn()=>vynx_inline_history($db,$db->binding,$room,$rows),'inline history denies revoked actor');
    echo json_encode(['status'=>'PASS','checks'=>$checks,'realSql'=>0,'networkCalls'=>0,'modelCalls'=>0,'stub'=>'upstream action access only'],JSON_THROW_ON_ERROR).PHP_EOL;
}finally{unlink($private.'/config.json');rmdir($private);rmdir(dirname($private));rmdir($root);rmdir($temp);}
