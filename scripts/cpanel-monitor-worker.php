<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Windows' || count($argv)!==3
    || !in_array($argv[1],['--check','--once'],true) || !preg_match('/^[a-f0-9]{64}$/D',$argv[2])) exit(90);
$done=false;$db=null;$lock=null;$started=hrtime(true);$buffer=ob_get_level();ob_start();
register_shutdown_function(static function()use(&$done,$buffer):void{
    if($done)return;
    while(ob_get_level()>$buffer)ob_end_clean();
    echo "{\"status\":\"UNKNOWN\",\"automaticRetry\":false,\"modelCalls\":0}\n";
    exit(1);
});
try{
    $directory=str_replace('\\','/',(string)realpath(__DIR__));$root=(string)realpath('C:/Sites/VynxCloud');
    if(!preg_match('~^C:/Sites/VynxCloud-secrets/cpanel-monitor-release-[a-f0-9]{12}$~D',$directory) || $root==='')throw new DomainException('Private monitor release required');
    $raw=file_get_contents($directory.'/manifest.json');
    if(!is_string($raw)||strlen($raw)>32768||!hash_equals($argv[2],hash('sha256',$raw)))throw new DomainException('Monitor manifest pin');
    $manifest=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    $private=['worker.php','metadata-parser.php','monitor-state.php'];
    $production=['backend/services/db.php','backend/services/admin_permissions.php','backend/services/notifications.php',
        'backend/services/sales_report.php','backend/services/inline-monthly-read.php','backend/services/cpanel-insights.php',
        'backend/services/vps_inventory.php','backend/services/cpanel-monitor.php'];
    if(array_keys($manifest)!==['schemaVersion','scope','privateFiles','productionFiles']||$manifest['schemaVersion']!==1||$manifest['scope']!=='cpanel_daily_monitor'
        ||array_keys($manifest['privateFiles'])!==$private||array_keys($manifest['productionFiles'])!==$production)throw new DomainException('Closed monitor manifest');
    foreach([$directory=>$manifest['privateFiles'],$root=>$manifest['productionFiles']]as$base=>$files)foreach($files as$relative=>$pin){
        $path=$base.'/'.$relative;
        if(!is_string($pin)||!preg_match('/^[a-f0-9]{64}$/D',$pin)||is_link($path)||!is_file($path)
            ||str_replace('\\','/',(string)realpath($path))!==str_replace('\\','/',$path)||!hash_equals($pin,hash_file('sha256',$path)))throw new DomainException('Reviewed monitor source changed');
    }
    require $root.'/backend/services/cpanel-monitor.php';
    $folder=dirname($root).'/VynxCloud-secrets/cpanel-monitor';
    $read=static function()use($root):?array{
        $raw=vynx_cpanel_monitor_private_file($root,'config.json',2048);
        return $raw===null?null:json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    };
    $config=vynx_cpanel_monitor_config($read(),$root);
    if($argv[1]==='--check'||$config===null){$result=['status'=>'PASS','enabled'=>$config!==null,'sourcePinsVerified'=>11,'databaseQueries'=>0,'modelCalls'=>0,'writes'=>0];}
    else{
        if(is_link($folder)||realpath($folder)===false)throw new DomainException('Private state directory');
        $lockPath=$folder.'/worker.lock';
        if(!is_file($lockPath)||is_link($lockPath)||(lstat($lockPath)['nlink']??0)!==1||filesize($lockPath)!==0)throw new DomainException('Owned empty monitor lock required');
        $lock=fopen($lockPath,'r+b');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Monitor already running');
        require $directory.'/monitor-state.php';
        $statePath=$folder.'/state.json';$stateRaw=vynx_monitor_state_raw($statePath);$expected=hash('sha256',$stateRaw);
        $state=json_decode($stateRaw,true,8,JSON_THROW_ON_ERROR);
        if($state!==null&&vynx_cpanel_monitor_state($state)===null)throw new DomainException('State requires review');
        $now=time();
        if($state!==null&&$now>=$state['lastAttemptAt']&&$now<$state['nextCheckAt'])$result=['status'=>'not_due','nextCheckAt'=>$state['nextCheckAt'],'modelCalls'=>0];
        else{
            require $directory.'/metadata-parser.php';
            foreach(connection_constants($root.'/config.php')as$name=>$value){if(defined($name))throw new DomainException('Unexpected connection constant');define($name,$value);}unset($name,$value);
            mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
            require $root.'/backend/services/db.php';require_once $root.'/backend/services/admin_permissions.php';require_once $root.'/backend/services/notifications.php';
            require_once $root.'/backend/services/sales_report.php';require_once $root.'/backend/services/inline-monthly-read.php';require_once $root.'/backend/services/cpanel-insights.php';
            $db=new DB();
            $db->query('SET NAMES utf8mb4');$db->query("SET time_zone='+07:00'");$db->query('SET SESSION max_statement_time=2');$db->query('SET SESSION innodb_lock_wait_timeout=2');
            $db->query('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            if(!vynx_inline_enabled($root))throw new DomainException('Existing finance scope is disabled');
            $reload=static fn():?array=>vynx_inline_enabled($root)?$read():null;
            $save=static function(array$next)use($statePath,&$expected):bool{$expected=vynx_monitor_save_state($statePath,$expected,$next);return true;};
            $collect=static function(array$actor,int$at)use($db,$started):array{
                if((hrtime(true)-$started)/1e9>30)throw new RuntimeException('Monitor read budget exhausted');
                $report=vynx_cpanel_insights_transaction($db,static fn($view):array=>vynx_cpanel_insights_collect($view,vynx_cpanel_insights_period($at)));
                $inventory=[];foreach(['vps','hosting']as$kind)$inventory[$kind]=vynx_service_inventory_report($db,$actor,$kind,$at);
                if((hrtime(true)-$started)/1e9>42)throw new RuntimeException('Monitor completion reserve exhausted');
                return ['report'=>$report,'inventory'=>$inventory,'pending'=>$report['operationalPending']];
            };
            $result=vynx_cpanel_monitor_run($db,$reload,static fn()=>$state,$save,$collect,$root,$now);
        }
    }
    $exit=0;
}catch(Throwable$error){$result=['status'=>'UNKNOWN','errorType'=>get_class($error),'automaticRetry'=>false,'modelCalls'=>0];$exit=1;}
finally{if($db instanceof DB)$db->dis_connect();if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}}
while(ob_get_level()>$buffer)ob_end_clean();$done=true;echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;exit($exit);
