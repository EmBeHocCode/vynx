<?php
declare(strict_types=1);
require dirname(__DIR__).'/backend/services/vps_inventory.php';

$checks = 0;
function inventory_check(bool $ok): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('Inventory assertion '.($checks+1));
    ++$checks;
}
final class InventoryFakeDB
{
    public int $calls = 0;
    public int $transactions = 0;
    public bool $inside = false;
    public bool $fail = false;
    public bool $failTransaction = false;
    public string $sql = '';
    public array $params = [];
    public $rows;
    public function transaction(callable $callback)
    {
        ++$this->transactions;
        if ($this->failTransaction) throw new RuntimeException('private transaction detail');
        $this->inside = true;
        try { return $callback($this); } finally { $this->inside = false; }
    }
    public function get_list_safe($sql, $params)
    {
        inventory_check($this->inside);
        ++$this->calls; $this->sql = $sql; $this->params = $params;
        if ($this->fail) throw new RuntimeException('private database detail');
        return $this->rows;
    }
}
$db = new InventoryFakeDB();
$actor = ['id'=>8,'level'=>'admin','banned'=>0];
$now = 1793275200;
$zero = array_fill_keys(['total','closed','active','expiring','expired','attention'], '0');
$db->rows = [$zero];
foreach ([[],['id'=>1,'level'=>'member'],['id'=>1,'level'=>'ai_bot'],['id'=>8,'level'=>'admin','banned'=>1]] as $denied) {
    inventory_check(vynx_vps_inventory_report($db,$denied,$now) === ['available'=>false,'reason'=>'permission']);
}
inventory_check($db->calls === 0 && $db->transactions === 0);
foreach ([0,-1,PHP_INT_MAX] as $clock) inventory_check(vynx_vps_inventory_report($db,$actor,$clock)['reason'] === 'clock');
foreach (['','VPS','tbl_cloudvps','hosting;DELETE'] as $kind) inventory_check(vynx_service_inventory_report($db,$actor,$kind,$now)['reason'] === 'kind');
inventory_check($db->calls === 0);
foreach (['vps','hosting'] as $kind) {
    $result = vynx_service_inventory_report($db,$actor,$kind,$now);
    inventory_check($result === ['available'=>true,'at'=>$now,'counts'=>array_map('intval',$zero)]);
    inventory_check(str_starts_with($db->sql,'SET STATEMENT max_statement_time=2 FOR SELECT '));
    inventory_check(str_ends_with($db->sql, ' FROM '.($kind==='vps'?'tbl_cloudvps':'purchased_hosting')));
    inventory_check(!preg_match('/provider|user_id|package_id|LIMIT|FOR UPDATE/i',$db->sql));
    inventory_check($db->params === [$now,$now,$now+604800,$now,$now]);
    inventory_check(substr_count($db->sql,'?') === count($db->params));
    inventory_check(substr_count($db->sql,'COALESCE(trash,0)=0') === ($kind==='hosting'?4:0));
    inventory_check(str_contains($db->sql,'COALESCE(trash,0)<>0') === ($kind==='hosting'));
}
foreach (['staff','sp_admin'] as $role) inventory_check(vynx_vps_inventory_report($db,['id'=>9,'level'=>$role],$now)['available']);
$db->rows = [['total'=>'15','closed'=>'3','active'=>'5','expiring'=>'2','expired'=>'4','attention'=>'3']];
inventory_check(vynx_vps_inventory_report($db,$actor,$now)['counts']['total'] === 15);
$big = '999999999999999';
$db->rows = [array_replace($zero,['total'=>$big,'active'=>$big,'expiring'=>$big])];
inventory_check(vynx_vps_inventory_report($db,$actor,$now)['counts']['total'] === (int)$big);
foreach ([false,[],[$zero,$zero],[[]],[array_replace($zero,['total'=>'1000000000000000'])],
    [array_replace($zero,['total'=>'01'])],[array_replace($zero,['total'=>1.0])],
    [array_replace($zero,['total'=>true])],[array_replace($zero,['total'=>-1])],
    [array_replace($zero,['total'=>'1e3'])],[array_replace($zero,['total'=>1])],
    [array_replace($zero,['total'=>1,'active'=>1,'expiring'=>2])],
    [array_replace($zero,['closed'=>$big,'active'=>$big])]] as $bad) {
    $db->rows = $bad;
    inventory_check(vynx_vps_inventory_report($db,$actor,$now) === ['available'=>false,'reason'=>'query']);
}
$db->fail = true;
inventory_check(vynx_vps_inventory_report($db,$actor,$now) === ['available'=>false,'reason'=>'query']);
$db->fail = false; $db->failTransaction = true;
inventory_check(vynx_vps_inventory_report($db,$actor,$now)['reason'] === 'query');
foreach ([null,[],true,'provider',"active' OR 1=1",'ACTIVE'] as $value) inventory_check(vynx_vps_inventory_filter($value,$now) === null);
$filters = vynx_vps_inventory_filters($now);
inventory_check(array_keys($filters) === array_keys($zero));
foreach ($filters as $name=>$filter) {
    inventory_check(vynx_vps_inventory_filter($name,$now) === $filter);
    inventory_check(!str_contains($filter['sql'],'provider'));
}
inventory_check($filters['expiring']['params'] === [$now,$now+7*86400]);
inventory_check($filters['expired']['params'] === [$now]);
inventory_check($filters['attention']['params'] === [$now]);
try { vynx_vps_inventory_filters(PHP_INT_MAX); inventory_check(false); }
catch (InvalidArgumentException $expected) { inventory_check(true); }
$db->failTransaction = false; $db->rows = [$zero];
$before = time(); $result = vynx_vps_inventory_report($db,$actor); $after = time();
inventory_check($result['available'] && $result['at'] >= $before && $result['at'] <= $after);
echo "PASS $checks inventory checks; FakeDB only, no network or database.\n";
