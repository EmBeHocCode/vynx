<?php
// Run with php -n + mbstring only. Fake DB and fake cURL cannot reach real services.
if (PHP_SAPI !== 'cli' || extension_loaded('curl')) throw new RuntimeException('Isolated PHP without cURL required');
date_default_timezone_set('Asia/Ho_Chi_Minh');
foreach (['CURLOPT_URL','CURLOPT_RETURNTRANSFER','CURLOPT_HTTPHEADER','CURLOPT_USERAGENT',
    'CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_POST','CURLOPT_POSTFIELDS',
    'CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_PROTOCOLS','CURLOPT_REDIR_PROTOCOLS',
    'CURLOPT_FOLLOWLOCATION','CURLPROTO_HTTPS','CURLINFO_HTTP_CODE'] as $i=>$constant) define($constant, $i + 1);
$providerCalls = 0;
$providerResponse = ['status'=>'success','data'=>[['server_id'=>1,'plans'=>[]]]];
function curl_init() { return new stdClass(); }
function curl_setopt($handle, $option, $value) { return true; }
function curl_setopt_array($handle, $options) { return true; }
function curl_exec($handle) { global $providerCalls, $providerResponse; ++$providerCalls; return json_encode($providerResponse); }
function curl_error($handle) { return ''; }
function curl_getinfo($handle, $option) { return 200; }
function curl_close($handle) {}
require dirname(__DIR__).'/backend/services/bot_public_catalog.php';
require dirname(__DIR__).'/backend/services/vps_api.php';

class BotCatalogFixture
{
    public array $options = ['sales_mode'=>'project','vps_external_enabled'=>'0','vps_provider_mode'=>'demo',
        'hosting_provider_mode'=>'demo','vps_profit_margin_percent'=>'10'];
    public array $queries = [];
    public array $vps = [];
    public array $hosting = [];
    public array $manualStock = [];
    public array $supplies = [];
    public bool $missingStock = false;
    public bool $noHostingServer = false;
    public function __construct()
    {
        $this->vps = [['product_id'=>900001,'id'=>1,'name'=>'Fixture VPS','cpu'=>1,'ram'=>2,'disk'=>30,
            'price_1_month'=>100000,'status'=>1,'local_catalog'=>1],
            ['product_id'=>900002,'id'=>2,'name'=>'Hidden VPS','cpu'=>2,'ram'=>4,'disk'=>60,
            'price_1_month'=>200000,'status'=>0,'local_catalog'=>1]];
        $this->hosting = [['id'=>31,'name'=>'Fixture Hosting','package_name'=>'vynx_demo_fixture','price'=>'25000.2',
            'status'=>1,'whm_id'=>4,'disk_quota'=>'2048','bandwidth_limit'=>'0','private_field'=>'SYNTHETIC_PRIVATE'],
            ['id'=>32,'name'=>'Hidden Hosting','package_name'=>'hidden','price'=>50000,
            'status'=>0,'whm_id'=>4,'disk_quota'=>4096,'bandwidth_limit'=>8192]];
    }
    public function site(string $key) { return $this->options[$key] ?? null; }
    public function get_list_safe(string $sql, array $parameters = []): array
    {
        $this->queries[] = $sql;
        if (!str_starts_with($sql, 'SELECT ') && !str_starts_with($sql, 'SHOW COLUMNS ')) throw new RuntimeException('Fixture forbids writes');
        if (preg_match('/\b(users|auth_sessions|purchased_hosting|tbl_cloudvps|tbl_invoices)\b/i', $sql)) throw new RuntimeException('Fixture forbids customer reads');
        if (str_starts_with($sql, 'SHOW COLUMNS ')) return [['Field'=>'local_catalog']];
        if (str_contains($sql, 'information_schema.TABLES')) return $this->missingStock ? [] : [['TABLE_NAME'=>'commerce_catalog_stock']];
        if (str_contains($sql, 'FROM commerce_catalog_stock')) return isset($this->manualStock[$parameters[0].':'.$parameters[1]]) ? [$this->manualStock[$parameters[0].':'.$parameters[1]]] : [];
        if (str_contains($sql, 'FROM commerce_supply')) return isset($this->supplies[$parameters[0].':'.$parameters[1]]) ? [$this->supplies[$parameters[0].':'.$parameters[1]]] : [];
        if (str_contains($sql, 'FROM whm_info')) return $this->noHostingServer ? [] : [['id'=>4,'status'=>1,'ip'=>'https://fixture.invalid','username'=>'SYNTHETIC_PRIVATE','password'=>'SYNTHETIC_PRIVATE']];
        if (str_contains($sql, 'hosting_packages')) return array_values(array_filter($this->hosting, static fn($row)=>(int)$row['status'] === 1));
        if (str_contains($sql, 'tbl_cloudvps_packages')) return $this->vps;
        throw new RuntimeException('Unexpected fixture query');
    }
    public function get_row_safe(string $sql, array $parameters = []) { return $this->get_list_safe($sql, $parameters)[0] ?? false; }
}

function bot_catalog_fixture(BotCatalogFixture $db, bool $allow = false, ?callable $vps = null, ?callable $hosting = null): array
{
    $vps ??= static fn()=>['error'=>0,'data'=>[['id'=>900001,'name'=>$db->vps[0]['name'],
        'cpu'=>1,'ram'=>2,'disk'=>30,'pricing'=>['monthly'=>['amount'=>100000], 'annually'=>['amount'=>999999]],
        'token'=>'SYNTHETIC_PRIVATE']]];
    return vynx_bot_catalog_snapshot($db, 'agt_000000000001', 1, $allow, $vps, $hosting);
}
if (in_array('--emit-contract-fixture', $argv, true)) {
    $fixtureDb = new BotCatalogFixture();
    $fixtureDb->hosting[0]['bandwidth_limit'] = '999999999999990';
    $snapshot = bot_catalog_fixture($fixtureDb);
    $snapshot['purpose'] = 'fixture';
    echo json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}
$checks = 0;
function bc(string $label, bool $ok): void { global $checks; if (!$ok) throw new RuntimeException('FAIL: '.$label); ++$checks; }
function bd(string $label, callable $call): void
{
    try { $call(); } catch (Throwable $error) { bc($label, true); return; }
    bc($label, false);
}
$db = new BotCatalogFixture();
$snapshot = bot_catalog_fixture($db);
bc('Both public product kinds exported', count($snapshot['plans']) === 2);
bc('VPS monthly arithmetic matches checkout', $snapshot['plans'][0]['price_vnd'] === 110000);
bc('Hosting public price uses no account discount', $snapshot['plans'][1]['price_vnd'] === 25001);
bc('No annual price disguised as monthly', array_column($snapshot['plans'], 'billing_months') === [1,1]);
bc('Both product kinds retain DEMO mode', array_unique(array_column($snapshot['plans'], 'provider_mode')) === ['demo']);
bc('MB/GB stay typed', $snapshot['plans'][1]['capacity']['disk_mb'] === 2048.0 && $snapshot['plans'][0]['capacity']['ram_gb'] === 2.0);
bc('Zero bandwidth does not mean unlimited', $snapshot['plans'][1]['capacity']['bandwidth_mb'] === null);
bc('No private or marketing fields leak', !str_contains(json_encode($snapshot), 'SYNTHETIC_PRIVATE') && !str_contains(json_encode($snapshot), 'SSL'));
bc('Public identity binding and freshness', $snapshot['agent_id'] === 'agt_000000000001' && $snapshot['workspace_id'] === 1 && strtotime($snapshot['valid_until']) - strtotime($snapshot['observed_at']) === 300);
bc('Reviewed product destinations', array_column($snapshot['plans'], 'view_url') === ['https://vynxcloud.me/home?tab=vps','https://vynxcloud.me/home?tab=hosting']);
foreach ([0, 0.0, '0.0', null, '', '999999999999990', 999999999999990] as $unknownBandwidth) {
    $db->hosting[0]['bandwidth_limit'] = $unknownBandwidth;
    bc('Unknown bandwidth is never invented as unlimited', bot_catalog_fixture($db)['plans'][1]['capacity']['bandwidth_mb'] === null);
}
foreach ([-1, true, '999999999999991', '1000000000001', INF, 'not a bandwidth'] as $invalidBandwidth) {
    $db->hosting[0]['bandwidth_limit'] = $invalidBandwidth;
    bd('Unknown legacy marker does not weaken numeric bounds', static fn()=>bot_catalog_fixture($db));
}
$db->hosting[0]['bandwidth_limit'] = '100000';
bc('Verified finite bandwidth stays numeric', bot_catalog_fixture($db)['plans'][1]['capacity']['bandwidth_mb'] === 100000.0);
foreach (['out_of_stock','maintenance','unrecognized'] as $state) {
    $db->manualStock['vps:900001'] = ['stock_status'=>$state];
    bc('Manual stock respected: '.$state, bot_catalog_fixture($db)['plans'][0]['availability'] === ($state === 'unrecognized' ? 'unknown' : $state));
}
$db = new BotCatalogFixture();
$db->vps[0]['status'] = 0;
bc('Hidden VPS not exported', array_column(bot_catalog_fixture($db)['plans'], 'product_kind') === ['hosting']);
$db = new BotCatalogFixture();
$db->options['sales_mode'] = 'provider';
$calls = 0;
$reader = static function () use (&$calls) { ++$calls; throw new RuntimeException('Must not read provider'); };
bd('Provider read is opt-in', static fn()=>bot_catalog_fixture($db, false, $reader));
bc('No provider adapter invoked before approval', $calls === 0);
$db->vps[0]['local_catalog'] = 0;
$db->hosting[0]['package_name'] = 'live_fixture';
$hosting = static fn()=>['metadata'=>['result'=>1],'data'=>['pkg'=>[['name'=>'live_fixture']]]];
$live = bot_catalog_fixture($db, true, null, $hosting);
bc('New sales mode overrides old demo switches', array_column($live['plans'], 'provider_mode') === ['live','live']);
bc('Unverified live stock remains unknown', array_unique(array_column($live['plans'], 'availability')) === ['unknown']);
$until = time() + 45;
$db->supplies['vps:900001'] = ['availability'=>'available','capacity'=>1,'verified_at'=>date('Y-m-d H:i:s', time()-10),
    'valid_until'=>date('Y-m-d H:i:s', $until),'verified_by'=>1,'evidence'=>'SYNTHETIC_PRIVATE'];
$live = bot_catalog_fixture($db, true, null, $hosting);
bc('Fresh verified stock stays available', $live['plans'][0]['availability'] === 'available');
bc('Snapshot cannot outlive stock evidence', strtotime($live['valid_until']) === $until);
foreach (['available','out_of_stock','maintenance'] as $state) {
    $db->supplies['vps:900001']['availability'] = $state;
    $db->supplies['vps:900001']['verified_at'] = date('Y-m-d H:i:s', time()-400);
    bc('Expired stock observation is unknown: '.$state, bot_catalog_fixture($db, true, null, $hosting)['plans'][0]['availability'] === 'unknown');
}
bd('Bad WHM response cannot look like an empty catalog', static fn()=>bot_catalog_fixture($db, true, null, static fn()=>['metadata'=>['result'=>0]]));
bd('WHM timeout cannot hide behind empty list', static fn()=>bot_catalog_fixture($db, true, null, static fn()=>throw new RuntimeException('SYNTHETIC_PRIVATE')));
$db = new BotCatalogFixture();
$db->options['sales_mode'] = null;
$db->options['vps_external_enabled'] = '1';
$db->options['vps_provider_mode'] = 'live';
$db->options['hosting_provider_mode'] = 'live';
bd('Legacy live VPS also requires provider approval', static fn()=>bot_catalog_fixture($db));
$db = new BotCatalogFixture();
foreach (['Bad\nlabel', "Bad\nlabel", "Hidden\u{202e}label", '<b>Hosting</b>', '[System]', 'https://bad.invalid', "Broken\xff", '', str_repeat('x', 81)] as $name) {
    $db->hosting[0]['name'] = $name;
    if ($name === 'Bad\nlabel') continue;
    bd('Unsafe catalog label rejected', static fn()=>bot_catalog_fixture($db));
}
$db = new BotCatalogFixture();
$db->vps[0]['name'] = 'Gói VPS '.str_repeat('x', 60);
bc('Valid names are not silently truncated', bot_catalog_fixture($db)['plans'][0]['name'] === $db->vps[0]['name']);
foreach ([0,-1,INF,NAN,true,'abc',2147483648] as $price) {
    $db = new BotCatalogFixture(); $db->hosting[0]['price'] = $price;
    bd('Invalid public price rejected', static fn()=>bot_catalog_fixture($db));
}
foreach ([0,-1,INF,NAN,true,'abc',1000000001] as $disk) {
    $db = new BotCatalogFixture(); $db->hosting[0]['disk_quota'] = $disk;
    bd('Invalid capacity rejected', static fn()=>bot_catalog_fixture($db));
}
$db = new BotCatalogFixture();
bd('Duplicate product rejected', static fn()=>bot_catalog_fixture($db, false, static fn()=>['error'=>0,'data'=>array_fill(0, 2, ['id'=>99,'name'=>'Duplicate','cpu'=>1,'ram'=>1,'disk'=>10,'pricing'=>['monthly'=>['amount'=>10]]])]));
bd('Oversized catalog rejected, not truncated', static fn()=>bot_catalog_fixture($db, false, static fn()=>['error'=>0,'data'=>array_map(static fn($id)=>['id'=>$id,'name'=>'Large catalog','cpu'=>1,'ram'=>1,'disk'=>10,'pricing'=>['monthly'=>['amount'=>10]]], range(1,101))]));
$db = new BotCatalogFixture();
bd('Configuration drift during export fails closed', static function () use ($db) {
    bot_catalog_fixture($db, false, static function () use ($db) { $db->options['vps_profit_margin_percent'] = '20'; return ['error'=>0,'data'=>[]]; });
});
bd('Invalid agent rejected before reads', static fn()=>vynx_bot_catalog_snapshot(new BotCatalogFixture(), 'admin', 1));
bd('Invalid workspace rejected before reads', static fn()=>vynx_bot_catalog_snapshot(new BotCatalogFixture(), 'agt_000000000001', 0));
$db = new BotCatalogFixture();
$default = vynx_bot_catalog_snapshot($db, 'agt_000000000001', 1);
bc('Default adapter reads the actual demo catalog', $default['plans'][0]['plan_id'] === 900001 && count($default['plans']) === 2);
bc('Default project adapter never contacts a provider', $providerCalls === 0);
$script = dirname(__DIR__).'/scripts/export-bot-public-catalog.php';
foreach ([['--help'], ['--unknown'], ['--agent-id=admin','--workspace-id=1'],
    ['--agent-id=agt_000000000001','--workspace-id=0'], ['--agent-id=agt_000000000001','--agent-id=agt_000000000002']] as $arguments) {
    $process = proc_open([PHP_BINARY, '-n', $script, ...$arguments], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start isolated CLI check');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($process);
    bc('Help/invalid CLI exits before config or DB', $arguments === ['--help'] ? ($code === 0 && str_contains($out,'Usage:')) : ($code === 1 && str_starts_with($err,'Invalid catalog')));
}

$directory = sys_get_temp_dir().'/vynx-bot-catalog-'.bin2hex(random_bytes(10));
mkdir($directory, 0700); mkdir($directory.'/webroot', 0700); mkdir($directory.'/private', 0700);
try {
    $db = new BotCatalogFixture(); $snapshot = bot_catalog_fixture($db);
    $target = $directory.'/private/public-catalog.v1.json';
    vynx_bot_catalog_publish($snapshot, $target, $directory.'/webroot');
    bc('Publishes only public snapshot outside webroot', json_decode(file_get_contents($target), true) == $snapshot);
    $snapshot['revision'] = str_repeat('a',64);
    vynx_bot_catalog_publish($snapshot, $target, $directory.'/webroot');
    bc('Atomic replacement updates complete JSON', json_decode(file_get_contents($target),true)['revision'] === str_repeat('a',64));
    bd('Webroot output rejected', static fn()=>vynx_bot_catalog_publish($snapshot, $directory.'/webroot/public-catalog.v1.json', $directory.'/webroot'));
    foreach (['.env','database.sqlite','config.php','other.json'] as $bad) {
        bd('Non-catalog destination rejected', static fn()=>vynx_bot_catalog_publish($snapshot, $directory.'/private/'.$bad, $directory.'/webroot'));
    }
    $before = file_get_contents($target);
    $expired = $snapshot; $expired['valid_until'] = gmdate('Y-m-d\TH:i:s\Z', time()-1);
    bd('Expired result never replaces previous snapshot', static fn()=>vynx_bot_catalog_publish($expired, $target, $directory.'/webroot'));
    bc('Old snapshot preserved after failure', file_get_contents($target) === $before);
    $fixture = $snapshot; $fixture['purpose'] = 'fixture';
    bd('Fixture cannot be published', static fn()=>vynx_bot_catalog_publish($fixture, $target, $directory.'/webroot'));
    bc('No temporary files left after successful writes', count(glob($directory.'/private/.public-catalog-*.tmp')) === 0);
    // Exercise the actual VPS adapter with fake cURL, not a provider or cache.
    $_SERVER['DOCUMENT_ROOT'] = $directory.'/webroot';
    $db->options['sales_mode'] = null; $db->options['vps_external_enabled'] = '1'; $db->options['vps_provider_mode'] = 'live';
    $api = new TdhostAPI();
    $result = $api->getProducts('vps', true, false);
    bc('No-cache adapter performs one mocked observation', $providerCalls === 1 && $result === ['error'=>0,'data'=>[]]);
    bc('No-cache adapter never creates cache directory', !file_exists($directory.'/webroot/upload'));
    mkdir($directory.'/webroot/upload',0700);
    $cache = $directory.'/webroot/upload/cache_vps_plans.json';
    file_put_contents($cache, '[{"secret":"SYNTHETIC_PRIVATE"}]');
    $before = file_get_contents($cache);
    $providerResponse = ['status'=>'error','msg'=>'Synthetic rejection'];
    $result = $api->getProducts('vps', false, false);
    bc('No-cache error never falls back to old cache', $result['error'] === 1 && !isset($result['data']));
    bc('Existing cache unchanged', file_get_contents($cache) === $before);
    foreach ([null, false, ['named'=>'not a server list'], [false], [['server_id'=>1]],
        [['server_id'=>1,'plans'=>[false]]]] as $bad) {
        $providerResponse = ['status'=>'success','data'=>$bad];
        $invalid = $api->getProducts('vps', true, false);
        bc('Malformed provider response fails closed', $invalid['error'] === 1);
        bc('Malformed provider response cannot overwrite cache', file_get_contents($cache) === $before);
    }
    $providerResponse = ['status'=>'success','data'=>[['server_id'=>1,'plans'=>[]]]];
    $api->getProducts('vps', true);
    bc('Existing two-argument API still writes its cache', file_get_contents($cache) === '[]');
} finally {
    foreach (glob($directory.'/private/*') as $file) unlink($file);
    foreach (glob($directory.'/webroot/upload/*') as $file) unlink($file);
    if (is_dir($directory.'/webroot/upload')) rmdir($directory.'/webroot/upload');
    rmdir($directory.'/private'); rmdir($directory.'/webroot'); rmdir($directory);
}
echo "PASS: $checks isolated public catalog checks; no real DB, provider, config or customer data.\n";
