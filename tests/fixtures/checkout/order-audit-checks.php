<?php
// Intentionally red acceptance checks document unresolved checkout risks.
// Runs only inside the isolated checkout harness, never against application data.
if (!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D', $name) || $demo) throw new RuntimeException('Isolated live-adapter fixture required');
$scenario('success');
$before = (int)fixture_row($admin, 'SELECT money FROM users WHERE id=8')['money'];
$admin->query("UPDATE options SET value='20' WHERE `key`='vps_profit_margin_percent'");
$result = fixture_json($clients[8], $url.'/model/order/vps', $buy(8, 'audit-stale-quote', ['expected_total'=>'11000']));
$after = (int)fixture_row($admin, 'SELECT money FROM users WHERE id=8')['money'];
echo 'AUDIT_EVIDENCE: '.json_encode(['case'=>'changed-price','displayed'=>11000,'charged'=>$before-$after,'response'=>$result['status']]).PHP_EOL;
fixture_check('AUDIT guard: changed base price requires reconfirmation before debit', $result['status']==='error' && $after===$before);
$admin->query("UPDATE options SET value='10' WHERE `key`='vps_profit_margin_percent'");
$html = fixture_request($clients[4], $url.'/customer/history/vps');
$review = fixture_row($admin, "SELECT status FROM vps_checkout WHERE user_id=4");
echo 'AUDIT_EVIDENCE: '.json_encode(['case'=>'direct-timeout-history','checkout'=>$review['status'],'pendingPanel'=>str_contains($html,'id="pending-vps-title"')]).PHP_EOL;
fixture_check('AUDIT guard: customer history exposes a direct checkout awaiting review', $review['status']==='review' && str_contains($html,'id="pending-vps-title"'));
if (in_array('--audit-http-only', $argv, true)) {
    echo 'INCONCLUSIVE: lost-response browser audit not executed; source review finding only.'.PHP_EOL;
    return;
}
$node = getenv('VYNX_TEST_NODE');
$module = getenv('VYNX_TEST_PLAYWRIGHT');
if (!$node || !$module) throw new RuntimeException('Browser runtime required for lost-response audit');
$process = proc_open([$node,$source.'/tests/order-retry-audit.cjs','--url='.$url,'--module='.$module], [0=>['pipe','r'],1=>STDOUT,2=>STDERR], $pipes, $source, null, ['bypass_shell'=>true]);
if (!is_resource($process)) throw new RuntimeException('Cannot start audit browser');
fclose($pipes[0]);
$exit = proc_close($process);
if ($exit===2) echo 'INCONCLUSIVE: lost-response browser setup could not reach the checkout; not a reproduced purchase defect.'.PHP_EOL;
else fixture_check('AUDIT guard: retry after lost success response creates at most one paid VPS', $exit===0);
