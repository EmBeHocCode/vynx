<?php
$history = fixture_request($clients[8], $url . '/cpanel/vps/reconciliation');
fixture_check('Trang đối soát admin tải được và dùng phân trang chung', str_contains($history, 'Đối soát thanh toán VPS') && !str_contains($history, 'Fatal error:'));
if (!preg_match('/name="csrf_token" value="([^"]+)"/', $history, $match)) throw new RuntimeException('Reconciliation token missing');
$reconcileToken = $match[1];
$purchase = static function (int $id, string $key) use ($tokens, $clients, $url) {
    return fixture_json($clients[$id], $url . '/model/order/vps', [
        'csrf_token'=>$tokens[$id], 'package_id'=>900001, 'os_id'=>1, 'billing_cycle'=>1,
        'accept_policies'=>1, 'accept_demo'=>1, 'cpu'=>0, 'ram'=>0, 'disk'=>0, 'idempotency_key'=>$key,
    ]);
};
$resolve = static function (string $key, string $decision, array $extra = [], int $actor = 8) use ($clients, $url, $reconcileToken) {
    return fixture_json($clients[$actor], $url . '/model/admin/vps/reconcile', array_replace([
        'csrf_token'=>$reconcileToken, 'operation_key'=>$key, 'decision'=>$decision,
        'evidence'=>'Đã kiểm tra trạng thái cấp phát trong môi trường thử nghiệm.', 'confirmed'=>'1', 'provider_cancelled'=>'1',
    ], $extra));
};
$age = static function (string $key) use ($admin) {
    $statement = $admin->prepare('UPDATE vps_checkout SET updated_at=DATE_SUB(NOW(), INTERVAL 3 MINUTE) WHERE operation_key=?');
    $statement->bind_param('s', $key); $statement->execute();
};
$admin->query('ALTER TABLE tbl_cloudvps ADD CONSTRAINT test_recovery_failure CHECK (user_id NOT IN (3,4,5))');
foreach ([3,4,5] as $id) {
    $result = $purchase($id, 'recovery-buy-'.$id);
    fixture_check('Lỗi lưu đơn demo '.$id.': giữ một cấp phát, chuyển review', $result['status']==='error' && fixture_row($admin, 'SELECT status FROM vps_checkout WHERE user_id='.$id)['status']==='review');
}
$admin->query('ALTER TABLE tbl_cloudvps DROP CONSTRAINT test_recovery_failure');
$key3 = fixture_row($admin, 'SELECT operation_key FROM vps_checkout WHERE user_id=3')['operation_key'];
$key4 = fixture_row($admin, 'SELECT operation_key FROM vps_checkout WHERE user_id=4')['operation_key'];
$key5 = fixture_row($admin, 'SELECT operation_key FROM vps_checkout WHERE user_id=5')['operation_key'];
fixture_check('Chặn đối soát giao dịch chưa đủ 2 phút', $resolve($key3, 'paid')['status']==='error');
foreach ([$key3,$key4,$key5] as $key) $age($key);
fixture_check('Khách không có quyền đối soát', $resolve($key3, 'paid', [], 3)['status']==='error');
fixture_check('Sai CSRF admin không xử lý được đơn', $resolve($key3, 'paid', ['csrf_token'=>'invalid'])['status']==='error');
fixture_check('Thiếu xác nhận không hoàn tiền', $resolve($key4, 'refunded', ['provider_cancelled'=>'0'])['status']==='error');
$allocations = (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM vps_demo_allocations')['n'];
$result = $resolve($key3, 'paid');
fixture_check('Khôi phục mua demo: không tạo cấp phát hay trừ tiền thêm', $result['status']==='success' && fixture_row($admin, 'SELECT money FROM users WHERE id=3')['money']==965900 && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id=3')['n']==1 && fixture_row($admin, 'SELECT COUNT(*) AS n FROM vps_demo_allocations')['n']==$allocations);
fixture_check('Đối soát gửi lại: đúng một audit và một dịch vụ', $resolve($key3, 'paid')['status']==='success' && fixture_row($admin, 'SELECT COUNT(*) AS n FROM vps_checkout_resolutions')['n']==1 && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id=3')['n']==1);
fixture_check('Không đổi đơn thành công thành hoàn tiền', $resolve($key3, 'refunded')['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=3')['money']==965900);
$admin->query('UPDATE users SET money=money+25000 WHERE id=4');
$result = $resolve($key4, 'refunded');
fixture_check('Hoàn tiền giữ khoản nạp xen giữa và hủy cấp phát demo', $result['status']==='success' && fixture_row($admin, 'SELECT money FROM users WHERE id=4')['money']==1025000 && fixture_row($admin, 'SELECT state FROM vps_demo_allocations WHERE user_id=4')['state']==='terminated' && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=4')['status']==='cancelled');
fixture_check('Gửi lại hoàn tiền không cộng ví hai lần', $resolve($key4, 'refunded')['status']==='success' && fixture_row($admin, 'SELECT money FROM users WHERE id=4')['money']==1025000);
fixture_check('Khách gửi lại đơn đã hoàn không nhận thành công giả', $purchase(4, 'recovery-buy-4')['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=4')['money']==1025000);
$admin->query("ALTER TABLE vps_checkout_resolutions ADD CONSTRAINT test_audit_failure CHECK (operation_key <> '".$admin->real_escape_string($key5)."')");
$result = $resolve($key5, 'refunded');
fixture_check('Lỗi ghi audit rollback toàn bộ ví, hóa đơn và cấp phát', $result['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=5')['money']==965900 && fixture_row($admin, 'SELECT status FROM vps_checkout WHERE user_id=5')['status']==='review' && fixture_row($admin, 'SELECT state FROM vps_demo_allocations WHERE user_id=5')['state']==='running');
$admin->query('ALTER TABLE vps_checkout_resolutions DROP CONSTRAINT test_audit_failure');
fixture_check('Thử lại sau lỗi audit xử lý đúng một lần', $resolve($key5, 'refunded')['status']==='success' && fixture_row($admin, 'SELECT money FROM users WHERE id=5')['money']==1000000);

$purchase(6, 'recovery-service-6');
$service = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=6');
$admin->query('ALTER TABLE tbl_cloudvps ADD CONSTRAINT test_renew_failure CHECK (user_id <> 6 OR end_date = '.(int)$service['end_date'].')');
$result = fixture_json($clients[6], $url.'/model/renew/vps', ['csrf_token'=>$tokens[6], 'vps_id'=>$service['id'], 'billing_cycle'=>1, 'idempotency_key'=>'recovery-renew-6']);
$admin->query('ALTER TABLE tbl_cloudvps DROP CONSTRAINT test_renew_failure');
$key6 = fixture_row($admin, "SELECT operation_key FROM vps_checkout WHERE user_id=6 AND operation='renew'")['operation_key'];
$age($key6);
fixture_check('Khôi phục gia hạn: tăng hạn một lần, không trừ thêm ví', $result['status']==='error' && $resolve($key6, 'paid')['status']==='success' && fixture_row($admin, 'SELECT end_date FROM tbl_cloudvps WHERE user_id=6')['end_date']==$service['end_date']+30*86400 && fixture_row($admin, 'SELECT money FROM users WHERE id=6')['money']==931800);
$admin->query('ALTER TABLE tbl_cloudvps ADD CONSTRAINT test_upgrade_failure CHECK (user_id <> 6 OR cpu=0)');
$result = fixture_json($clients[6], $url.'/model/upgrade/vps', ['csrf_token'=>$tokens[6], 'vps_id'=>$service['id'], 'cpu'=>1, 'ram'=>0, 'disk'=>0, 'idempotency_key'=>'recovery-upgrade-6']);
$admin->query('ALTER TABLE tbl_cloudvps DROP CONSTRAINT test_upgrade_failure');
$key6 = fixture_row($admin, "SELECT operation_key FROM vps_checkout WHERE user_id=6 AND operation='upgrade'")['operation_key'];
$age($key6);
fixture_check('Hoàn nâng cấp demo: khôi phục tài nguyên và số dư trước nâng cấp', $result['status']==='error' && $resolve($key6, 'refunded')['status']==='success' && fixture_row($admin, 'SELECT cpu FROM vps_demo_allocations WHERE user_id=6')['cpu']==0 && fixture_row($admin, 'SELECT money FROM users WHERE id=6')['money']==931800);
$history = fixture_request($clients[8], $url.'/cpanel/vps/reconciliation?status=refunded&page=999');
fixture_check('Lịch sử đối soát hiện người xử lý, căn cứ; trang quá lớn được giới hạn', str_contains($history, 'checkout-demo-8') && str_contains($history, 'Đã kiểm tra trạng thái') && !str_contains($history, 'Fatal error:'));
