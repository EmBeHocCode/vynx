<?php
// Executed only inside the disposable HTTP fixture, using the actual demo provider.
$buy = ['csrf_token' => $tokens[1], 'package_id' => 900001, 'os_id' => 1, 'billing_cycle' => 1, 'accept_policies' => 1, 'cpu' => 0, 'ram' => 0, 'disk' => 0, 'idempotency_key' => 'demo-buy'];
$result = fixture_json($clients[1], $url . '/model/order/vps', $buy);
fixture_check('Thiếu xác nhận mô phỏng: không trừ tiền, không tạo VPS', $result['status'] === 'error' && fixture_row($admin, 'SELECT COUNT(*) AS n FROM vps_demo_allocations')['n'] == 0 && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 1000000);
$buy['accept_demo'] = 1;
$result = fixture_json($clients[1], $url . '/model/order/vps', $buy);
$vps = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=1');
fixture_check('Mua demo thật: đúng giá 33.000đ, IP mẫu, origin demo và paid', $result['status'] === 'success' && ($vps['provider'] ?? '') === 'demo' && (int)($vps['vps_id'] ?? 0) < 0 && str_starts_with($vps['ip_address'] ?? '', '192.0.2.') && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 967000 && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=1')['status'] === 'paid');
if (!$vps) throw new RuntimeException('Demo purchase failed: ' . json_encode($result));
fixture_json($clients[1], $url . '/model/order/vps', $buy);
fixture_check('Mua demo gửi trùng: một allocation và một lần trừ ví', fixture_row($admin, 'SELECT COUNT(*) AS n FROM vps_demo_allocations')['n'] == 1 && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 967000);
$action = ['csrf_token' => $tokens[1], 'vps_id' => $vps['id']];
foreach (['stop' => 'stopped', 'start' => 'running', 'restart' => 'running'] as $command => $state) {
    $result = fixture_json($clients[1], $url . '/model/action/vps', array_replace($action, ['action' => $command]));
    fixture_check('Lệnh ' . $command . ' lưu trạng thái mô phỏng qua HTTP', $result['status'] === 'success' && fixture_row($admin, 'SELECT state FROM vps_demo_allocations')['state'] === $state);
}
$result = fixture_json($clients[2], $url . '/model/action/vps', array_replace($action, ['csrf_token' => $tokens[2], 'action' => 'stop']));
fixture_check('Khách khác không điều khiển được VPS demo', $result['status'] === 'error' && fixture_row($admin, 'SELECT state FROM vps_demo_allocations')['state'] === 'running');
$result = fixture_json($clients[1], $url . '/model/action/vps', array_replace($action, ['action' => 'stop', 'csrf_token' => 'invalid']));
fixture_check('Sai CSRF không điều khiển được demo', $result['status'] === 'error');
$result = fixture_json($clients[1], $url . '/model/action/vps', array_replace($action, ['action' => 'reinstall', 'os_id' => 2]));
$reinstalled = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=1');
fixture_check('Cài lại demo: đồng bộ OS và đổi mật khẩu mẫu', $result['status'] === 'success' && $reinstalled['os_id'] == 2 && $reinstalled['password'] !== $vps['password'] && fixture_row($admin, 'SELECT os_id FROM vps_demo_allocations')['os_id'] == 2);
$result = fixture_json($clients[1], $url . '/model/upgrade/vps', array_replace($action, ['cpu' => 1, 'ram' => 1, 'disk' => 10, 'idempotency_key' => 'demo-upgrade']));
fixture_check('Nâng cấp demo đồng bộ tài nguyên và trừ đúng ví', $result['status'] === 'success' && fixture_row($admin, 'SELECT cpu FROM vps_demo_allocations')['cpu'] == 1 && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 901000);
$renew = array_replace($action, ['billing_cycle' => 1, 'idempotency_key' => 'demo-renew']);
$result = fixture_json($clients[1], $url . '/model/renew/vps', $renew);
fixture_check('Gia hạn demo giữ công thức hiện tại: 93.000đ gồm gói và tài nguyên thêm', $result['status'] === 'success' && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 808000);
$history = fixture_request($clients[1], $url . '/customer/history/vps');
$dashboard = fixture_request($clients[1], $url . '/customer/history/vps/dashboard/' . $vps['id']);
fixture_check('Lịch sử và dashboard ghi rõ chưa có kết nối remote thật', str_contains($history, 'Chưa cấp kết nối SSH/RDP thật') && str_contains($dashboard, 'chưa có máy chủ hoặc kết nối SSH/RDP thật') && !str_contains($history . $dashboard, '<b>Warning</b>') && !str_contains($history . $dashboard, 'Fatal error:'));
$admin->query("UPDATE options SET value='live' WHERE `key`='vps_provider_mode'");
$renew['idempotency_key'] = 'demo-renew-after-mode-switch';
$result = fixture_json($clients[1], $url . '/model/renew/vps', $renew);
fixture_check('Đổi chế độ live không chuyển VPS demo cũ sang nhà cung cấp thật', $result['status'] === 'success' && fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] == 715000);
fixture_check('Không gọi API bên ngoài: URL cố tình không khả dụng nhưng demo vẫn chạy', fixture_row($admin, 'SELECT COUNT(*) AS n FROM test_provider_calls')['n'] == 0);
$admin->query("UPDATE options SET value='demo' WHERE `key`='vps_provider_mode'");
$configuration = fixture_request($clients[8], $url . '/cpanel/vps/config');
if (!preg_match('/name="csrf_token" value="([^"]+)"/', $configuration, $match)) throw new RuntimeException('Admin config CSRF missing');
$configurationToken = $match[1];
$settings = ['vps_settings_action' => 'save', 'csrf_token' => $configurationToken, 'vps_provider_mode' => 'demo', 'vps_profit_margin_percent' => '10', 'vps_api_token' => ''];
foreach ([900001 => [30000,1,1,20], 900002 => [60000,2,2,40], 900003 => [120000,4,4,80]] as $planId => $values) {
    foreach (['price','cpu','ram','disk'] as $index => $field) $settings['demo_' . $planId . '_' . $field] = $values[$index];
    $settings['demo_' . $planId . '_status'] = '1';
}
$saved = fixture_request($clients[8], $url . '/cpanel/vps/config', $settings);
fixture_check('Admin lưu lại cấu hình không đổi: không lỗi PHP và không mất URL/token', !str_contains($saved, 'Fatal error:') && !str_contains($saved, '<b>Warning</b>') && fixture_row($admin, "SELECT value FROM options WHERE `key`='vps_api_url'")['value'] === 'http://127.0.0.1:1/unreachable');
$settings['demo_900001_price'] = '31000';
fixture_request($clients[8], $url . '/cpanel/vps/config', $settings);
$order = fixture_request($clients[1], $url . '/vps?package=900001');
fixture_check('Admin sửa giá gói: trang đặt hàng lấy ngay giá mới', fixture_row($admin, 'SELECT price_1_month FROM tbl_cloudvps_packages WHERE product_id=900001')['price_1_month'] == 31000 && str_contains($order, '34.100'));
$settings['demo_900001_price'] = '99000'; $settings['csrf_token'] = 'invalid';
fixture_request($clients[8], $url . '/cpanel/vps/config', $settings);
fixture_check('Giả CSRF admin không thay được giá gói', fixture_row($admin, 'SELECT price_1_month FROM tbl_cloudvps_packages WHERE product_id=900001')['price_1_month'] == 31000);
$adminAction = ['csrf_token' => $tokens[8], 'id' => $vps['id'], 'action' => 'suspend'];
$result = fixture_json($clients[8], $url . '/model/admin/action/vps', $adminAction);
fixture_check('Admin khóa demo: trạng thái allocation và dịch vụ cùng suspended', $result['status'] === 'success' && fixture_row($admin, 'SELECT state FROM vps_demo_allocations')['state'] === 'suspended' && fixture_row($admin, 'SELECT status FROM tbl_cloudvps WHERE user_id=1')['status'] === 'suspended');
$result = fixture_json($clients[1], $url . '/model/action/vps', array_replace($action, ['action' => 'start']));
fixture_check('Khách không tự mở VPS bị admin khóa', $result['status'] === 'error');
$result = fixture_json($clients[8], $url . '/model/admin/action/vps', array_replace($adminAction, ['action' => 'unsuspend']));
fixture_check('Admin mở khóa demo hoạt động', $result['status'] === 'success' && fixture_row($admin, 'SELECT state FROM vps_demo_allocations')['state'] === 'running');
$result = fixture_json($clients[8], $url . '/model/admin/action/vps', array_replace($adminAction, ['action' => 'delete']));
fixture_check('Admin hủy demo vẫn giữ dịch vụ và hóa đơn, không xóa lịch sử', $result['status'] === 'success' && fixture_row($admin, 'SELECT status FROM tbl_cloudvps WHERE user_id=1')['status'] === 'terminated' && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_invoices WHERE user_id=1')['n'] == 4);
require __DIR__ . '/local-catalog-checks.php';
require __DIR__ . '/reconciliation-checks.php';
