<?php
require dirname(__DIR__) . '/backend/services/vps_health.php';
$checks = 0;
function health_check(string $label, bool $passed): void {
    global $checks;
    if (!$passed) throw new RuntimeException('FAIL: ' . $label);
    ++$checks; echo 'PASS: ' . $label . PHP_EOL;
}
class HealthFixture {
    public int $calls = 0;
    public bool $fail = false;
    public $rows;
    public function get_list_safe($sql, $params) {
        ++$this->calls;
        if ($this->fail) throw new RuntimeException('private connection detail');
        return $this->rows;
    }
}
$actor = ['id'=>8,'level'=>'admin','banned'=>0];
$now = 1793275200;
$zero = array_fill_keys(['total','demo','unverified','closed','active','expiring','expired','attention'], '0');
$db = new HealthFixture(); $db->rows = [$zero];
foreach ([[],['id'=>2,'level'=>'member'],['id'=>2,'level'=>'ai_bot'],['id'=>8,'level'=>'admin','banned'=>1]] as $denied) {
    $db->calls = 0;
    health_check('Role denied before data read ' . $checks, vynx_vps_health_report($db,$denied,$now)['reason']==='permission' && $db->calls===0);
}
health_check('Successful empty inventory is explicitly zero', vynx_vps_health_report($db,$actor,$now)['counts']['total']===0);
health_check('Invalid clock never queries', vynx_vps_health_report($db,$actor,0)['reason']==='clock');
foreach (['',null,[],"active' OR 1=1",'demo','UNKNOWN'] as $invalid) health_check('Unknown filter never becomes SQL ' . $checks, vynx_vps_health_filter($invalid,$now)===null);
foreach ([false,[],[$zero,$zero],[['total'=>0]], [array_replace($zero,['total'=>-1])], [array_replace($zero,['total'=>'1e3'])], [array_replace($zero,['active'=>1,'expiring'=>2,'total'=>1])], [array_replace($zero,['total'=>1])]] as $bad) {
    $db->rows = $bad;
    health_check('Malformed read is unavailable not zero ' . $checks, vynx_vps_health_report($db,$actor,$now)['reason']==='query');
}
$db->fail = true;
health_check('Exception stays private', vynx_vps_health_report($db,$actor,$now)===['available'=>false,'reason'=>'query']);

require dirname(__DIR__) . '/backend/services/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$name = 'vynx_test_health_' . bin2hex(random_bytes(8));
$connection = null; $created = false;
try {
    $connection = new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1',getenv('VYNX_TEST_DB_USER') ?: 'root',getenv('VYNX_TEST_DB_PASSWORD') ?: '','',(int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created = true;
    $connection->select_db($name);
    $connection->query('CREATE TABLE tbl_cloudvps (id INT PRIMARY KEY,status VARCHAR(30),provider VARCHAR(20),end_date BIGINT NULL)');
    $db = new DB(); $property = new ReflectionProperty(DB::class,'connect'); $property->setAccessible(true); $property->setValue($db,$connection);
    health_check('Empty real SQL has a valid aggregate row',vynx_vps_health_report($db,$actor,$now)['counts']['total']===0);
    $cases = [
        [101,'active','live',$now+8*86400,['active']],
        [102,'active','live',$now+1,['active','expiring']],
        [103,'active','live',$now+7*86400,['active','expiring']],
        [104,'active','live',$now+7*86400+1,['active']],
        [105,'active','live',$now,['expired']],
        [106,'active','live',$now-1,['expired']],
        [107,'expired','live',$now-2,['expired']],
        [108,'suspended','live',$now-2,['expired']],
        [109,'pending','live',$now-2,['expired']],
        [110,'suspended','live',$now+10,['attention']],
        [111,'pending','live',$now+10,['attention']],
        [112,'active','live',0,['attention']],
        [113,'active','live',null,['attention']],
        [114,'error','live',$now+10,['attention']],
        [115,'expired','live',$now+10,['attention']],
        [116,null,'live',$now+10,['attention']],
        [117,'terminated','live',$now-10,[]],
        [118,'deleted','live',$now+10,[]],
        [119,'cancelled','live',0,[]],
        [120,'active','demo',$now+10,[]],
        [121,'expired','demo',$now-10,[]],
        [122,'active','unknown',$now+10,[]],
        [123,'active',null,$now+10,[]],
        [124,'active','',$now+10,[]],
        [125,'unknown','live',$now-10,['attention']],
    ];
    for ($i=200;$i<226;++$i) $cases[]=[$i,'active','live',$now+3600,['active','expiring']];
    $statement = $connection->prepare('INSERT INTO tbl_cloudvps VALUES (?,?,?,?)');
    foreach ($cases as [$id,$status,$provider,$end]) { $statement->bind_param('issi',$id,$status,$provider,$end); $statement->execute(); }
    $report = vynx_vps_health_report($db,$actor,$now);
    health_check('All inventory rows counted beyond a history page', $report['available'] && $report['counts']['total']===51);
    health_check('Active excludes overdue and includes expiring subset', $report['counts']['active']===30 && $report['counts']['expiring']===28);
    health_check('Time boundary catches active records before cron changes status', $report['counts']['expired']===5);
    health_check('Missing dates, unknown states and contradictory expiry need attention', $report['counts']['attention']===8);
    health_check('Demo, unknown provider and closed services remain separate', $report['counts']['demo']===2 && $report['counts']['unverified']===3 && $report['counts']['closed']===3);
    foreach (vynx_vps_health_filters($now) as $key=>$filter) {
        $ids = array_map('intval',array_column($db->get_list_safe('SELECT id FROM tbl_cloudvps WHERE '.$filter['sql'].' ORDER BY id',$filter['params']),'id'));
        $expected = array_column(array_filter($cases,static fn($row)=>in_array($key,$row[4],true)),0);
        health_check('Dashboard filter returns exactly matching service IDs: '.$key, $ids===$expected && count($ids)===$report['counts'][$key]);
    }
    function vynx_url($path): string { return '/vynx_v1.1.0'.$path; }
    $data_user = $actor;
    ob_start(); require dirname(__DIR__).'/frontend/components/admin-vps-health.php'; $html = ob_get_clean();
    health_check('Component uses mounted links and explains local status scope',str_contains($html,'/vynx_v1.1.0/cpanel/vps/history?health=expiring') && str_contains($html,'không phải kiểm tra uptime'));
    $data_user = ['id'=>9,'level'=>'member'];
    ob_start(); require dirname(__DIR__).'/frontend/components/admin-vps-health.php'; $html = ob_get_clean();
    health_check('Denied component never renders counts',str_contains($html,'không có quyền') && !str_contains($html,'class="vynx-health-metrics"'));
    $data_user = $actor;
    $connection->query('DROP TABLE tbl_cloudvps');
    ob_start(); require dirname(__DIR__).'/frontend/components/admin-vps-health.php'; $html = ob_get_clean();
    health_check('Failed SQL renders unavailable without private error or fake zero',str_contains($html,'Chưa lấy được tình trạng VPS') && !str_contains($html,'class="vynx-health-metrics"') && !str_contains($html,$name));
    echo "Result: $checks/$checks PASS; no app database, provider or model writes.".PHP_EOL;
} finally {
    if ($created && $connection && preg_match('/^vynx_test_health_[a-f0-9]{16}$/D',$name)) $connection->query("DROP DATABASE `$name`");
}
