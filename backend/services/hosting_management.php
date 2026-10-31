<?php
require_once __DIR__ . '/service_management.php';

function vynx_hosting_whm($db, array $service): array
{
    $saved = json_decode((string)($service['server_whm'] ?? ''), true);
    if (!is_array($saved) || empty($saved['username']) || empty($saved['ip'])) {
        throw new InvalidArgumentException('Thiếu thông tin máy chủ Hosting. Vui lòng liên hệ hỗ trợ.');
    }
    $matches = array_values(array_filter($db->get_list_safe('SELECT * FROM whm_info WHERE username=? AND status=1', [$saved['username']]),
        static fn($row) => strcasecmp(trim((string)$row['ip']), trim((string)$saved['ip'])) === 0
            && (!isset($saved['id']) || (int)$saved['id'] === (int)$row['id'])));
    if (count($matches) !== 1) throw new InvalidArgumentException('Không xác định duy nhất máy chủ của Hosting. Vui lòng liên hệ hỗ trợ.');
    return $matches[0];
}

function vynx_hosting_cron(array $request): array
{
    $url = $request['cronLink'] ?? $request['urlcron'] ?? '';
    $minute = $request['cronTime'] ?? $request['minute'] ?? '';
    if (!is_string($url) || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f]/', $url)
        || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
        || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
        throw new InvalidArgumentException('Link Cron phải là URL HTTP/HTTPS hợp lệ, không chứa thông tin đăng nhập.');
    }
    if (!is_scalar($minute) || !preg_match('/^\d{1,2}$/D', (string)$minute) || (int)$minute < 1 || (int)$minute > 59) {
        throw new InvalidArgumentException('Thời gian Cron phải là số nguyên từ 1 đến 59 phút.');
    }
    // The command runs on the Unix cPanel host; quote as a POSIX argument even on Windows PHP.
    $argument = "'" . str_replace("'", "'\\''", $url) . "'";
    return [(int)$minute, 'wget -q -O - -- ' . $argument . ' >/dev/null 2>&1'];
}

function vynx_hosting_domain($value): string
{
    if (!is_string($value) || strlen($value) > 253 || !filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || strpos($value, '.') === false || filter_var($value, FILTER_VALIDATE_IP)) {
        throw new InvalidArgumentException('Tên miền không hợp lệ. Chỉ nhập tên miền, không kèm giao thức hoặc đường dẫn.');
    }
    return strtolower($value);
}

function vynx_hosting_amount($value): int
{
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 1 || (float)$value > 2147483647) {
        throw new InvalidArgumentException('Số tiền Hosting không hợp lệ.');
    }
    return (int)ceil((float)$value);
}

function vynx_hosting_plan($db, array $service, array $whm, string $action, array $request, bool $admin): array
{
    $plan = ['amount' => 0, 'changes' => [], 'args' => [], 'delete' => false];
    $expired = (int)$service['end_date'] <= time() || $service['status'] === 'expired';
    if (!$admin && $action !== 'renew' && ($expired || $service['status'] !== 'active')) {
        throw new InvalidArgumentException('Hosting không ở trạng thái hoạt động. Vui lòng gia hạn hoặc liên hệ hỗ trợ.');
    }
    if ($action === 'renew') {
        if ($service['status'] === 'suspended') throw new InvalidArgumentException('Hosting đang bị quản trị viên khóa. Vui lòng liên hệ hỗ trợ.');
        $months = (int)$service['month'];
        if ($months < 1 || $months > 36) throw new InvalidArgumentException('Chu kỳ Hosting không hợp lệ.');
        $plan['amount'] = vynx_hosting_amount($service['price']);
        $end = max(time(), (int)$service['end_date']) + 2592000 * $months;
        if ($end > 2147483647) throw new InvalidArgumentException('Ngày hết hạn vượt giới hạn.');
        $plan['changes'] = ['end_date' => $end, 'total' => vynx_hosting_amount((int)$service['total'] + $plan['amount']), 'status' => 'active'];
        $plan['remote'] = $expired ? 'unsuspend' : 'local';
    } elseif ($action === 'upgrade') {
        if ($service['status'] !== 'active' || $expired) throw new InvalidArgumentException('Hosting phải còn hạn và hoạt động để nâng cấp.');
        $id = filter_var($request['package'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $package = $id ? $db->get_row_safe('SELECT * FROM hosting_packages WHERE id=? AND whm_id=? AND status=1', [$id, (int)$whm['id']]) : null;
        $old = json_decode((string)$service['info_package'], true);
        if (!$package || (int)$package['id'] === (int)$service['package_id']) throw new InvalidArgumentException('Gói nâng cấp không hợp lệ hoặc không thuộc máy chủ này.');
        $quota = static fn($value) => in_array(strtolower((string)$value), ['0', 'unlimited'], true) ? PHP_INT_MAX : (is_numeric($value) ? (float)$value : -1);
        if (!isset($old['disk_quota']) || $quota($package['disk_quota']) < $quota($old['disk_quota'])) throw new InvalidArgumentException('Không được giảm dung lượng Hosting khi nâng cấp.');
        $price = vynx_hosting_amount((float)$package['price'] * (int)$service['month']);
        $plan['amount'] = vynx_hosting_amount($price - (int)$service['price']);
        $plan['changes'] = ['package_id' => (int)$package['id'], 'info_package' => json_encode($package, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'price' => $price, 'total' => vynx_hosting_amount((int)$service['total'] + $plan['amount'])];
        $plan['args'] = [$whm['username'] === 'root' ? $package['package_name'] : $whm['username'] . '_' . $package['package_name']];
        $plan['remote'] = 'upgrade';
    } elseif ($action === 'password') {
        $password = 'Vx!' . bin2hex(random_bytes(12));
        $plan['args'] = [$password];
        $plan['changes'] = ['password' => $password];
        $plan['remote'] = 'password';
    } elseif ($action === 'reinstall') {
        $package = json_decode((string)$service['info_package'], true)['package_name'] ?? '';
        if ($package === '') throw new InvalidArgumentException('Thiếu thông tin gói để cài lại Hosting.');
        $plan['args'] = [$whm['username'] === 'root' ? $package : $whm['username'] . '_' . $package];
        $plan['changes'] = ['status' => 'active'];
        $plan['remote'] = 'reinstall';
    } elseif ($action === 'delete') {
        $plan['remote'] = 'delete';
        $plan['delete'] = true;
    } elseif ($action === 'transfer') {
        $email = $request['email'] ?? '';
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Email người nhận không hợp lệ.');
        $target = $db->get_row_safe('SELECT id FROM users WHERE email=? AND banned=0', [$email]);
        if (!$target || (int)$target['id'] === (int)$service['user_id']) throw new InvalidArgumentException('Tài khoản nhận không hợp lệ hoặc đang sở hữu Hosting.');
        $plan['changes'] = ['user_id' => (int)$target['id']];
        $plan['remote'] = 'local';
    } elseif (in_array($action, ['suspend', 'unsuspend'], true)) {
        if (!$admin) throw new InvalidArgumentException('Bạn không có quyền thực hiện thao tác này.');
        if ($action === 'unsuspend' && $expired) throw new InvalidArgumentException('Hosting đã hết hạn. Vui lòng gia hạn trước khi mở khóa.');
        $plan['changes'] = ['status' => $action === 'suspend' ? 'suspended' : 'active'];
        $plan['remote'] = $action;
    } elseif (in_array($action, ['addon', 'domain'], true)) {
        $domain = vynx_hosting_domain($request[$action === 'addon' ? 'domain' : 'changedomain'] ?? null);
        $plan['args'] = [$domain];
        if ($action === 'domain') $plan['changes'] = ['domain_name' => $domain];
        $plan['remote'] = $action;
    } elseif ($action === 'subdomain') {
        $name = $request['subdomain'] ?? '';
        if (!is_string($name) || !preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD', $name)) throw new InvalidArgumentException('Subdomain không hợp lệ.');
        $plan['args'] = [$name, vynx_hosting_domain($request['rootdomain'] ?? null)];
        $plan['remote'] = 'subdomain';
    } elseif ($action === 'cron') {
        $plan['args'] = vynx_hosting_cron($request);
        $plan['remote'] = 'cron';
    } elseif (in_array($action, ['block', 'unblock'], true)) {
        $ip = $request['ip'] ?? '';
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) throw new InvalidArgumentException('Địa chỉ IP không hợp lệ.');
        $plan['args'] = [$ip];
        $plan['remote'] = $action;
    } else { throw new InvalidArgumentException('Chức năng Hosting không hợp lệ.'); }
    return $plan;
}

function vynx_hosting_provider(string $action, array $whm, array $service, array $args)
{
    $base = [$whm['ip'], $whm['username'], $whm['password'], $service['username']];
    switch ($action) {
        case 'password': return changePasswordHostingViaAPI(...array_merge($base, $args));
        case 'delete': return removeHostingViaAPI(...array_merge($base, [$service['domain_name']]));
        case 'create': return createHostingViaAPI(...array_merge($base, [$service['domain_name'], $service['email'], $args[0], $service['password']]));
        case 'upgrade': return changePackageHostingViaAPI(...array_merge($base, $args));
        case 'unsuspend': return unsuspendacctHostingViaAPI(...$base);
        case 'suspend': return suspendacctHostingViaAPI(...array_merge($base, ['Tạm khóa bởi quản trị viên']));
        case 'domain': return changeDomainViaAPI(...array_merge($base, $args));
        case 'addon': return addAddonDomainViaAPI(...array_merge($base, $args));
        case 'subdomain': return addSubDomainViaAPI(...array_merge($base, $args));
        case 'cron': return addCronJobViaAPI(...array_merge($base, $args));
        case 'block': return blockIP($whm['ip'], $service['username'], $service['password'], $args[0]);
        case 'unblock': return unBlockIP($whm['ip'], $service['username'], $service['password'], $args[0]);
    }
    throw new LogicException('Unsupported Hosting provider command');
}

function vynx_hosting_outcome($result): string
{
    if (!is_array($result)) return 'unknown';
    $value = $result['metadata']['result'] ?? $result['cpanelresult']['data'][0]['result'] ?? $result['cpanelresult']['data'][0]['status'] ?? $result['status'] ?? null;
    if ($value === 1 || $value === '1') return 'success';
    if ($value === 0 || $value === '0') return 'rejected';
    return 'unknown';
}

function vynx_hosting_pending(): array
{
    return ['status' => 'pending', 'terminal' => false, 'msg' => 'Thao tác Hosting đang xử lý hoặc chờ đối soát. Không gửi lại; vui lòng kiểm tra lịch sử hoặc liên hệ hỗ trợ.'];
}

function vynx_hosting_replay(array $record, string $payloadHash): array
{
    if (!hash_equals($record['payload_hash'], $payloadHash)) return ['status' => 'error', 'terminal' => false, 'msg' => 'Mã thao tác không khớp dữ liệu trước. Hãy kiểm tra kết quả trước khi tạo thao tác mới.'];
    return in_array($record['status'], ['succeeded', 'rejected'], true)
        ? (json_decode((string)$record['response_json'], true) ?: vynx_hosting_pending()) : vynx_hosting_pending();
}

function vynx_hosting_require_storage($db): void
{
    $tables = ['users', 'log_balance', 'purchased_hosting', 'hosting_operations'];
    $rows = $db->get_list_safe('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?,?,?)', $tables);
    $engines = array_column($rows, 'ENGINE', 'TABLE_NAME');
    foreach ($tables as $table) {
        if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') throw new InvalidArgumentException('Quản lý Hosting chưa sẵn sàng. Cần cập nhật cơ sở dữ liệu; giao dịch chưa được gửi.');
    }
}

function vynx_hosting_balance_log($db, int $userId, int $before, int $change, string $description): void
{
    if (!$db->insert_safe('log_balance', ['user_id' => $userId, 'money_before' => $before, 'money_change' => $change,
        'money_after' => $before + $change, 'time' => date('Y-m-d H:i:s'), 'content' => $description])) throw new RuntimeException('Cannot record Hosting balance movement');
}

function vynx_hosting_edit_local($db, array $actor, int $id, array $changes): void
{
    if (!vynx_admin_can($actor, 'services.write')) throw new InvalidArgumentException('Bạn không có quyền quản lý Hosting.');
    vynx_hosting_require_storage($db);
    $lock = 'vynx-hosting:' . $id;
    if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired', [$lock])['acquired'] ?? 0) !== 1) {
        throw new InvalidArgumentException('Hosting đang xử lý thao tác khác. Vui lòng chờ kết quả.');
    }
    try {
        $db->transaction(function () use ($db, $id, $changes) {
            $current = $db->get_row_safe('SELECT * FROM purchased_hosting WHERE id=? FOR UPDATE', [$id]);
            if (!$current) throw new InvalidArgumentException('Hosting không còn tồn tại.');
            if ($db->get_row_safe("SELECT operation_key FROM hosting_operations WHERE hosting_id=? AND status IN ('reserved','sending','review') LIMIT 1", [$id])) {
                throw new InvalidArgumentException('Hosting đang xử lý hoặc chờ đối soát. Chưa thể sửa thông tin thủ công.');
            }
            $changes = array_intersect_key($changes, array_flip(['username','password','domain_name','end_date','start_date']));
            $changes = array_filter($changes, static fn($value, $field) => (string)$current[$field] !== (string)$value, ARRAY_FILTER_USE_BOTH);
            if ($changes && !$db->update_safe('purchased_hosting', $changes, 'id=?', [$id])) throw new RuntimeException('Cannot update Hosting metadata');
        });
    } finally { $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lock]); }
}

function vynx_hosting_manage($db, array $actor, array $request, bool $admin = false, ?callable $provider = null): array
{
    $aliases = ['2' => 'password', 'changepassword' => 'password', '3' => 'reinstall', '4' => 'renew', '5' => 'upgrade', '6' => 'transfer',
        '7' => 'delete', 'remove' => 'delete', '8' => 'addon', '9' => 'subdomain', '10' => 'cron', '11' => 'domain',
        '13' => 'block', '14' => 'unblock', 'suspended' => 'suspend', 'active' => 'unsuspend'];
    $action = is_string($request['action'] ?? null) ? $request['action'] : '';
    $id = filter_var($request['param'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $key = null;
    $lock = null;
    $dispatched = false;
    $provider = $provider ?? 'vynx_hosting_provider';
    try {
        if (!$id) throw new InvalidArgumentException('ID Hosting không hợp lệ.');
        if ($admin && !vynx_admin_can($actor, 'services.write')) throw new InvalidArgumentException('Bạn không có quyền quản lý Hosting.');
        if ($action === 'operation_status') {
            vynx_hosting_require_storage($db);
            $clientKey = $request['idempotency_key'] ?? '';
            if (!is_string($clientKey) || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $clientKey)) throw new InvalidArgumentException('Mã thao tác không hợp lệ.');
            $record = $db->get_row_safe('SELECT * FROM hosting_operations WHERE operation_key=? AND actor_id=? AND hosting_id=?', [hash('sha256', $actor['id'] . ':' . $clientKey), (int)$actor['id'], $id]);
            return $record ? vynx_hosting_replay($record, $record['payload_hash']) : ['status' => 'not_found', 'terminal' => false, 'msg' => 'Chưa có kết quả. Chỉ gửi lại đúng thao tác và mã giao dịch trước.'];
        }
        if (isset($aliases[$action])) {
            vynx_hosting_require_storage($db);
            $clientKey = $request['idempotency_key'] ?? '';
            if (!is_string($clientKey) || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $clientKey)) throw new InvalidArgumentException('Thiếu mã chống lặp. Vui lòng tải lại trang trước khi thao tác.');
            $key = hash('sha256', $actor['id'] . ':' . $clientKey);
            $payload = $request;
            unset($payload['csrf_token'], $payload['idempotency_key']);
            $hash = operation_payload_hash($payload);
            $existing = $db->get_row_safe('SELECT * FROM hosting_operations WHERE operation_key=? AND actor_id=?', [$key, (int)$actor['id']]);
            if ($existing) return vynx_hosting_replay($existing, $hash);
        }
        $service = $db->get_row_safe('SELECT * FROM purchased_hosting WHERE id=?' . ($admin ? '' : ' AND user_id=?'), $admin ? [$id] : [$id, (int)$actor['id']]);
        if (!$service) throw new InvalidArgumentException('Hosting không tồn tại hoặc bạn không có quyền.');
        $whm = vynx_hosting_whm($db, $service);
        if ($action === '12') {
            if ((int)$service['end_date'] <= time()) throw new InvalidArgumentException('Hosting đã hết hạn. Vui lòng gia hạn.');
            $disk = getDiskViaAPI($whm['ip'], $service['username'], $service['password']);
            $bandwidth = getBandWidthViaAPI($whm['ip'], $service['username'], $service['password']);
            $read = static fn($result) => is_array($result) && (int)($result['status'] ?? 0) === 1 && is_array($result['data'] ?? null) ? $result['data'] : null;
            return ['status' => 'success', 'disk' => $read($disk), 'bandwidth' => $read($bandwidth)];
        }
        if ($action === 'cpanel') {
            if ($service['status'] !== 'active' || (int)$service['end_date'] <= time()) throw new InvalidArgumentException('Hosting không ở trạng thái hoạt động.');
            $result = loginCpanelHostingViaAPI($whm['ip'], $whm['username'], $whm['password'], $service['username'], 'cpaneld');
            $url = $result['data']['url'] ?? '';
            if (vynx_hosting_outcome($result) !== 'success' || !is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') throw new InvalidArgumentException('Không tạo được phiên cPanel. Vui lòng thử lại sau.');
            return ['status' => 'success', 'url' => $url];
        }
        $action = $aliases[$action] ?? '';
        if ($action === '') throw new InvalidArgumentException('Chức năng Hosting không hợp lệ.');
        $lock = 'vynx-hosting:' . $id;
        if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired', [$lock])['acquired'] ?? 0) !== 1) { $lock = null; return vynx_hosting_pending(); }
        $prepared = $db->transaction(function () use ($db, $actor, $request, $admin, $id, $key, $hash, $action) {
            $service = $db->get_row_safe('SELECT * FROM purchased_hosting WHERE id=?' . ($admin ? '' : ' AND user_id=?'), $admin ? [$id] : [$id, (int)$actor['id']]);
            if (!$service) throw new InvalidArgumentException('Hosting đã thay đổi chủ sở hữu hoặc không còn tồn tại.');
            $owner = $db->get_row_safe('SELECT money,banned FROM users WHERE id=? FOR UPDATE', [(int)$service['user_id']]);
            if (!$owner || ((int)$owner['banned'] !== 0 && (!$admin || in_array($action, ['renew', 'upgrade'], true)))) throw new InvalidArgumentException('Tài khoản sở hữu không thể thực hiện thao tác.');
            $service = $db->get_row_safe('SELECT * FROM purchased_hosting WHERE id=? AND user_id=? FOR UPDATE', [$id, (int)$service['user_id']]);
            if (!$service) throw new InvalidArgumentException('Hosting đã thay đổi.');
            $existing = $db->get_row_safe('SELECT * FROM hosting_operations WHERE operation_key=?', [$key]);
            if ($existing) return ['replay' => vynx_hosting_replay($existing, $hash)];
            if ($db->get_row_safe("SELECT operation_key FROM hosting_operations WHERE hosting_id=? AND status IN ('reserved','sending','review') LIMIT 1", [$id])) return ['replay' => vynx_hosting_pending()];
            $whm = vynx_hosting_whm($db, $service);
            $plan = vynx_hosting_plan($db, $service, $whm, $action, $request, $admin);
            if ($plan['amount'] > 0) {
                if ((int)$owner['money'] < $plan['amount'] || !$db->query_safe('UPDATE users SET money=money-? WHERE id=? AND banned=0 AND money>=?', [$plan['amount'], (int)$service['user_id'], $plan['amount']])) throw new InvalidArgumentException('Số dư không đủ. Chưa gửi giao dịch đến nhà cung cấp.');
                vynx_hosting_balance_log($db, (int)$service['user_id'], (int)$owner['money'], -$plan['amount'], 'Hosting #' . $id . ' - ' . $action);
            }
            if (!$db->insert_safe('hosting_operations', ['operation_key' => $key, 'actor_id' => (int)$actor['id'], 'user_id' => (int)$service['user_id'],
                'hosting_id' => $id, 'action' => $action, 'payload_hash' => $hash, 'amount' => $plan['amount'], 'status' => 'reserved',
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Cannot reserve Hosting operation');
            return compact('service', 'whm', 'plan');
        });
        if (isset($prepared['replay'])) return $prepared['replay'];
        ['service' => $service, 'whm' => $whm, 'plan' => $plan] = $prepared;
        if (!$db->query_safe("UPDATE hosting_operations SET status='sending',updated_at=? WHERE operation_key=? AND status='reserved'", [date('Y-m-d H:i:s'), $key])) throw new RuntimeException('Cannot dispatch Hosting operation');
        $dispatched = true;
        if ($plan['remote'] === 'local') {
            $outcome = 'success';
        } elseif ($plan['remote'] === 'reinstall') {
            $outcome = vynx_hosting_outcome($provider('delete', $whm, $service, []));
            if ($outcome === 'success') {
                if (!$db->update_safe('hosting_operations', ['phase' => 'removed'], 'operation_key=?', [$key])) throw new RuntimeException('Cannot record Hosting reinstall phase');
                $outcome = vynx_hosting_outcome($provider('create', $whm, $service, $plan['args']));
                if ($outcome !== 'success') $outcome = 'unknown';
            }
        } else {
            $outcome = vynx_hosting_outcome($provider($plan['remote'], $whm, $service, $plan['args']));
        }
        if ($outcome === 'unknown') {
            $db->update_safe('hosting_operations', ['status' => 'review', 'updated_at' => date('Y-m-d H:i:s')], 'operation_key=?', [$key]);
            return vynx_hosting_pending();
        }
        $response = $db->transaction(function () use ($db, $key, $service, $plan, $outcome, $action, $id) {
            $owner = $db->get_row_safe('SELECT money FROM users WHERE id=? FOR UPDATE', [(int)$service['user_id']]);
            $record = $db->get_row_safe('SELECT * FROM hosting_operations WHERE operation_key=? FOR UPDATE', [$key]);
            if (!$owner || !$record || $record['status'] !== 'sending') throw new RuntimeException('Hosting settlement state changed');
            if ($outcome === 'success') {
                $current = $db->get_row_safe('SELECT * FROM purchased_hosting WHERE id=? AND user_id=? FOR UPDATE', [$id, (int)$service['user_id']]);
                if (!$current) throw new RuntimeException('Hosting fulfillment target changed');
                if ($plan['delete']) {
                    if (!$db->query_safe('DELETE FROM purchased_hosting WHERE id=? AND user_id=?', [$id, (int)$service['user_id']])) throw new RuntimeException('Cannot persist Hosting deletion');
                } else {
                    $changes = array_filter($plan['changes'], static fn($value, $field) => (string)($current[$field] ?? '') !== (string)$value, ARRAY_FILTER_USE_BOTH);
                    if ($changes && !$db->update_safe('purchased_hosting', $changes, 'id=? AND user_id=?', [$id, (int)$service['user_id']])) throw new RuntimeException('Cannot persist Hosting fulfillment');
                }
                $response = ['status' => 'success', 'terminal' => true, 'msg' => $action === 'password' ? 'Đã đổi mật khẩu Hosting. Xem mật khẩu mới tại trang quản lý.' : 'Đã hoàn tất thao tác Hosting.'];
            } else {
                $amount = (int)$record['amount'];
                if ($amount > 0) {
                    if (!$db->query_safe('UPDATE users SET money=money+? WHERE id=? AND money<=?', [$amount, (int)$service['user_id'], 2147483647 - $amount])) throw new RuntimeException('Cannot refund Hosting reservation');
                    vynx_hosting_balance_log($db, (int)$service['user_id'], (int)$owner['money'], $amount, 'Hoàn tiền Hosting #' . $id . ' - ' . $action);
                }
                $response = ['status' => 'error', 'terminal' => true, 'msg' => 'Nhà cung cấp từ chối thao tác.' . ($amount > 0 ? ' Số tiền đã được hoàn vào tài khoản.' : '')];
            }
            if (!$db->update_safe('hosting_operations', ['status' => $outcome === 'success' ? 'succeeded' : 'rejected', 'response_json' => json_encode($response, JSON_UNESCAPED_UNICODE), 'updated_at' => date('Y-m-d H:i:s')], 'operation_key=?', [$key])) throw new RuntimeException('Cannot finalize Hosting operation');
            return $response;
        });
        vynx_management_log($db, (int)$actor['id'], 'Hosting #' . $id . ' - ' . $action . ': ' . $outcome);
        return $response;
    } catch (Throwable $error) {
        if ($dispatched && $key !== null) {
            try { $db->update_safe('hosting_operations', ['status' => 'review', 'updated_at' => date('Y-m-d H:i:s')], "operation_key=? AND status IN ('sending','reserved')", [$key]); } catch (Throwable $ignored) {}
            error_log('Hosting operation requires reconciliation (' . get_class($error) . ')');
            return vynx_hosting_pending();
        }
        return ['status' => 'error', 'terminal' => $error instanceof InvalidArgumentException,
            'msg' => $error instanceof InvalidArgumentException ? $error->getMessage() : 'Không xác nhận được trạng thái thao tác Hosting. Không gửi lại với mã mới; vui lòng kiểm tra hoặc liên hệ hỗ trợ.'];
    } finally {
        if ($lock !== null) {
            try { $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lock]); } catch (Throwable $ignored) {}
        }
    }
}
