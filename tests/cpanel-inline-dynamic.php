<?php
declare(strict_types=1);

function inline_test_check(bool $ok,string $label):void{
    global $checks;++$checks;if(!$ok)throw new RuntimeException('FAIL '.$label);
}

if(($argv[1]??'')==='--child'){
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    set_error_handler(static function (int $level,string $message,string $file,int $line) {
        if (error_reporting() & $level) throw new ErrorException($message,0,$level,$file,$line);
        return false;
    });
    foreach(['admin_permissions','sales_report','cpanel-monitor','vps_inventory','cpanel-insights','inline-monthly-read'] as $name)require_once __DIR__.'/../backend/services/'.$name.'.php';
    require_once __DIR__.'/../backend/services/meow_ai.php';
    class InlineDynamicFakeDB {
        public array $actor=['id'=>7,'username'=>'meowadmin','level'=>'admin','banned'=>0];
        public array $binding=['owner'=>7,'auth_session_id'=>11,'session_digest'=>''];
        public int $now;public bool $inside=false;public ?string $failure=null;public int $aggregates=0;
        public function __construct(){$this->now=time();$this->binding['session_digest']=str_repeat('a',64);}
        public function query(string $sql):bool{inline_test_check($sql==='SET TRANSACTION READ ONLY'&&!$this->inside,'read only before transaction');return true;}
        public function transaction(callable $fn){inline_test_check(!$this->inside,'no nested transaction');$this->inside=true;try{return $fn($this);}finally{$this->inside=false;}}
        public function get_list_safe(string $sql,array $params=[]):array{
            inline_test_check($this->inside && str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR '),'bounded transactional query');
            $plain=substr($sql,strlen('SET STATEMENT max_statement_time=2 FOR '));
            $name=array_search($plain,vynx_cpanel_insights_sql(),true);
            if($name===false){
                inline_test_check(str_contains($plain,'COUNT(CASE')&&(str_contains($plain,'FROM tbl_cloudvps')||str_contains($plain,'FROM purchased_hosting')),'actual inventory query');
                return [['total'=>19,'closed'=>2,'active'=>11,'expiring'=>3,'expired'=>5,'attention'=>1]];
            }
            if($name===$this->failure)throw new RuntimeException('Synthetic aggregate failure');
            if($name==='actor')return [$this->actor];
            if($name==='session')return [['session_digest'=>$this->binding['session_digest'],'revoked_at'=>null,'expires_at'=>date('Y-m-d H:i:s',$this->now+3600),'idle_expires_at'=>date('Y-m-d H:i:s',$this->now+1800)]];
            if($name==='room')return [['id'=>str_repeat('b',32),'archived'=>0]];
            if($name==='isolation')return [['isolation_level'=>'REPEATABLE-READ']];
            if($name==='engines')return array_map(static fn($table)=>['TABLE_NAME'=>$table,'ENGINE'=>'InnoDB'],['users','auth_sessions','vynx_ai_conversations','commerce_orders','commerce_order_items','commerce_fulfillments']);
            ++$this->aggregates;
            $fields=match($name){'orders_all'=>['created_orders','paid_orders','created_units','paid_units','paid_value','paid_incomplete','invalid_rows'],'services_all'=>['services','invalid_rows'],'packages_all'=>['package_id','paid_units','paid_orders','paid_value'],'pending_all_time'=>['paid_incomplete','invalid_rows'],default=>throw new RuntimeException('Unexpected old-mode SQL')};
            $sentinel=array_merge(['sentinel'=>1,'kind'=>'','mode'=>''],array_fill_keys($fields,0));
            if($name==='packages_all')$sentinel['package_name']=null;
            $values=match($name){'orders_all'=>[5,3,8,6,600,2,0],'services_all'=>[4,0],'packages_all'=>[10,6,3,600],'pending_all_time'=>[7,0]};
            $row=array_merge(['sentinel'=>0,'kind'=>'vps','mode'=>'all'],array_combine($fields,$values));
            if($name==='packages_all')$row['package_name']='Synthetic actual aggregate package';
            return [$sentinel,$row];
        }
    }
    $checks=0;$month=date('Y-m');$context=static fn($db)=>['selection'=>['month'=>$month],'binding'=>$db->binding,'room'=>str_repeat('b',32)];
    $db=new InlineDynamicFakeDB();$reply=vynx_inline_reply($db,$context($db));
    inline_test_check(str_starts_with($reply,VYNX_INLINE_FINANCE_MARKER."\n"),'actual selected-month marker');
    foreach(['Thống kê VPS '.$month.': 5 đơn được tạo; 3 đơn đã thanh toán; giá trị dòng sản phẩm 600 đ.','Ghi nhận bàn giao trong kỳ: 4 lượt.','Tổng VPS đã mua trong hệ thống: 19','hạn dùng: 11','đã hết hạn: 5','Synthetic actual aggregate package: 6 sản phẩm.'] as $expected)inline_test_check(str_contains($reply,$expected),'selected month dynamic source value '.$expected);
    inline_test_check(!str_contains($reply,'Gói A')&&!str_contains($reply,'VPS live'),'no sample package/old live-only label');
    inline_test_check($db->aggregates===6,'all contract aggregates actually read');
    foreach(['orders_all','packages_all'] as $failure){
        $db=new InlineDynamicFakeDB();$db->failure=$failure;$reply=vynx_inline_reply($db,$context($db));
        inline_test_check(vynx_inline_has_marker($reply)&&str_contains($reply,'Không thể kết luận số liệu bằng 0')&&!str_contains($reply,'0 đơn được tạo'),'query failure not reported as zero '.$failure);
    }
    foreach(['member','ai_bot'] as $role){
        $db=new InlineDynamicFakeDB();$db->actor['level']=$role;$reply=vynx_inline_reply($db,$context($db));
        inline_test_check(str_contains($reply,'Không thể kết luận số liệu bằng 0')&&$db->aggregates===0,'role denied before aggregates '.$role);
    }
    $db=new InlineDynamicFakeDB();$db->actor['banned']=1;$reply=vynx_inline_reply($db,$context($db));
    inline_test_check($db->aggregates===0&&!str_contains($reply,'600 đ'),'banned read denied');
    define('SYNTHETIC_INLINE_CHAT',true);
    require __DIR__.'/cpanel-chat-analytics.php';
    require __DIR__.'/cpanel-agent.php';
    echo json_encode(['status'=>'PASS','checks'=>$checks,'actualSelectedMonth'=>true,'realSql'=>0,'networkCalls'=>0,'modelCalls'=>0,'sendCases'=>count($cases)],JSON_THROW_ON_ERROR).PHP_EOL;
    exit;
}

$base=sys_get_temp_dir().'/vynx-inline-test-'.bin2hex(random_bytes(10));
$root=$base.'/VynxCloud';$private=$base.'/VynxCloud-secrets/admin-inline-read';
$dirs=[$base,$root,$root.'/backend',$root.'/backend/services',$root.'/tests',$base.'/VynxCloud-secrets',$private];
$monitor=$base.'/VynxCloud-secrets/cpanel-monitor';$dirs[]=$monitor;
$identity=$base.'/VynxCloud-secrets/chat-identity';$dirs[]=$identity;
$files=[];$hashes=[];
try{
    foreach($dirs as $dir)if(!mkdir($dir,0700))throw new RuntimeException('Synthetic fixture directory');
    foreach(['admin_permissions','sales_report','cpanel-monitor','vps_inventory','cpanel-insights','inline-monthly-read','meow_ai','meow_readonly','ai_private_memory','chat_identity','cpanel-agent'] as $name){
        $source=__DIR__.'/../backend/services/'.$name.'.php';$target=$root.'/backend/services/'.$name.'.php';
        if(!copy($source,$target))throw new RuntimeException('Fixture source copy');$files[]=$target;
        $hashes[$name]=hash_file('sha256',$source);if($hashes[$name]!==hash_file('sha256',$target))throw new RuntimeException('Fixture source identity');
    }
    $child=$root.'/tests/cpanel-inline-dynamic.php';if(!copy(__FILE__,$child))throw new RuntimeException('Fixture child copy');$files[]=$child;
    $config=$private.'/config.json';$files[]=$config;
    file_put_contents($config,json_encode(['enabled'=>true,'canaryUsername'=>'meowadmin','appRoot'=>realpath($root)],JSON_THROW_ON_ERROR));
    $files[]=$target=$root.'/tests/cpanel-chat-analytics.php';
    if(!copy(__DIR__.'/cpanel-chat-analytics.php',$target))throw new RuntimeException('Fixture test copy');
    $files[]=$target=$root.'/tests/cpanel-agent.php';
    if(!copy(__DIR__.'/cpanel-agent.php',$target))throw new RuntimeException('Agent test copy');
    foreach(['ai_account','profile','search_filters'] as $name){
        $files[]=$target=$root.'/backend/services/'.$name.'.php';
        file_put_contents($target,'<?php');
    }
    $files[]=$target=$identity.'/config.json';
    file_put_contents($target,json_encode(['schemaVersion'=>1,'enabled'=>true]));
    $files[]=$target=$monitor.'/config.json';
    file_put_contents($target,json_encode(['schemaVersion'=>1,'enabled'=>true,'revision'=>1,'appRoot'=>realpath($root),'recipientUsername'=>'meowadmin','intervalSeconds'=>86400]));
    $files[]=$target=$monitor.'/state.json';$at=time()-120;
    file_put_contents($target,json_encode(['schemaVersion'=>1,'phase'=>'completed','lastAttemptAt'=>$at,'lastCompletedAt'=>$at,'nextCheckAt'=>$at+86400,'lastAlertCount'=>4,'reportHash'=>str_repeat('a',64)]));
    $args=[PHP_BINARY,'-n','-d','memory_limit=32M','-d','allow_url_fopen=0'];
    if(PHP_OS_FAMILY==='Windows')array_push($args,'-d','extension_dir='.dirname(PHP_BINARY).'/ext','-d','extension=mbstring');
    elseif(!extension_loaded('mbstring')||is_file(ini_get('extension_dir').'/mbstring.so'))array_push($args,'-d','extension_dir='.ini_get('extension_dir'),'-d','extension=mbstring');
    $process=proc_open([...$args,$child,'--child'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$base);
    if(!is_resource($process))throw new RuntimeException('Fixture child launch');
    fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);
    if($exit!==0||$err!=='')throw new RuntimeException('Child failure '.$out.$err);
    $result=json_decode($out,true,8,JSON_THROW_ON_ERROR);if(($result['status']??'')!=='PASS')throw new RuntimeException('Child proof missing');
    $result['sourceHashes']=$hashes;
}finally{
    foreach(array_reverse($files) as $file){
        if(!str_starts_with($file,$base.'/')||is_link($base)||is_link($file))throw new RuntimeException('Owned synthetic cleanup only');
        if(is_file($file)&&!unlink($file))throw new RuntimeException('Fixture file cleanup');
    }
    foreach(array_reverse($dirs) as $dir)if(is_dir($dir)&&!rmdir($dir))throw new RuntimeException('Fixture directory cleanup');
}
$result['cleanup']='PASS';echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
