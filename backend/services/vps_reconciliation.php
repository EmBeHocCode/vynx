<?php
/*
 * VYNX-FEATURE: VPS_RECONCILIATION | Đối soát và hoàn tiền checkout VPS
 */
require_once __DIR__ . '/vps_checkout.php';
require_once __DIR__ . '/idempotency.php';

function vps_reconciliation_context(array $order): ?array
{
    // VYNX-FEATURE: VPS_RECONCILIATION | Context chỉ dùng khi đúng version/provider và payload hash khớp checkout, không tin JSON bị thay riêng lẻ.
    $context = json_decode((string)($order['request_json'] ?? ''), true);
    if (!is_array($context) || ($context['version'] ?? 0) !== 1 || !in_array($context['provider'] ?? '', ['live','demo'], true)
        || !is_array($context['payload'] ?? null) || !hash_equals($order['payload_hash'], operation_payload_hash($context['payload']))) return null;
    return $context;
}

/* VYNX-FEATURE: VPS_RECONCILIATION
 * Đối soát đơn dựa trên trạng thái và bằng chứng khớp; chặn xử lý lặp hoặc quyết định trái kết quả đã chốt.
 */
function vps_reconciliation_resolve($db, array $admin, array $input): array
{
    if (($admin['level'] ?? '') !== 'admin' || empty($admin['id'])) throw new VpsCheckoutException('Bạn không có quyền đối soát.');
    $key = $input['operation_key'] ?? '';
    $decision = $input['decision'] ?? '';
    $evidence = $input['evidence'] ?? '';
    if (!is_string($key) || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $key)
        || !in_array($decision, ['paid','refunded'], true) || !is_string($evidence)
        || strlen(trim($evidence)) < 10 || strlen($evidence) > 2000 || ($input['confirmed'] ?? '') !== '1') {
        throw new VpsCheckoutException('Chọn kết quả, ghi căn cứ đối soát và xác nhận trước khi xử lý.');
    }
    // VYNX-FEATURE: VPS_RECONCILIATION | Cần quyết định, căn cứ và xác nhận rõ; hoàn tiền còn yêu cầu xác nhận provider đã hủy/từ chối.
    // Đây là cam kết người vận hành nhập, không phải hàm tự gọi API để chứng minh hủy ở provider live.
    if ($decision === 'refunded' && ($input['provider_cancelled'] ?? '') !== '1') throw new VpsCheckoutException('Chỉ hoàn tiền sau khi xác nhận dịch vụ/yêu cầu phía nhà cung cấp đã bị hủy hoặc từ chối.');
    $order = $db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key = ?', [$key]);
    if (!$order) throw new VpsCheckoutException('Không tìm thấy giao dịch.');
    $lock = 'vynx-vps-user:' . (int)$order['user_id'];
    if ((int)($db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$lock])['acquired'] ?? 0) !== 1) throw new VpsCheckoutException('Tài khoản đang có thao tác VPS khác. Vui lòng thử lại sau.');
    $recoveryLock = 'vynx-vps-reconciliation';
    $recoveryAcquired = false;
    try {
        $recoveryAcquired = (int)($db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$recoveryLock])['acquired'] ?? 0) === 1;
        if (!$recoveryAcquired) throw new VpsCheckoutException('Đang có đối soát khác. Vui lòng thử lại sau.');
        $order = $db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key = ?', [$key]);
        // VYNX-FEATURE: VPS_RECONCILIATION | Sau khóa tài khoản/đối soát, đọc lại kết quả; đơn đã chốt chỉ được phát lại cùng quyết định.
        if (in_array($order['status'], ['paid','refunded'], true)) {
            if ($order['status'] !== $decision) throw new VpsCheckoutException('Giao dịch đã có kết quả khác, không thể xử lý lại.');
            return ['status'=>'success','msg'=>'Giao dịch đã được xử lý trước đó; không thay đổi tiền hoặc dịch vụ lần hai.'];
        }
        if (!in_array($order['status'], ['reserved','sending','review'], true) || strtotime($order['updated_at']) > time() - 120) throw new VpsCheckoutException('Giao dịch còn mới/đang xử lý. Chờ ít nhất 2 phút và kiểm tra kết quả trước khi đối soát.');
        // VYNX-FEATURE: VPS_RECONCILIATION | Chờ ít nhất 120 giây từ cập nhật; muốn chốt paid phải có context và đơn đã qua reserved.
        $context = vps_reconciliation_context($order);
        if ($decision === 'paid' && (!$context || $order['status'] === 'reserved')) throw new VpsCheckoutException('Đơn cũ thiếu thông tin khôi phục hoặc chưa gửi đến nhà cung cấp. Không thể xác nhận thành công tự động.');
        // [Khôi phục kết quả, không cấp lại máy] paid giao hàm lưu dịch vụ đã được xác nhận, refunded không gọi fulfill.
        // Cả hai dùng settle của đơn cũ nên chốt số tiền đã giữ, không mở giao dịch mua mới.
        $save = $decision === 'paid' ? static function ($db) use ($order, $context, $input) { vps_reconciliation_fulfill($db, $order, $context, $input); } : null;
        $response = ['status'=>$decision === 'paid' ? 'success' : 'error','msg'=>$decision === 'paid' ? 'Đã đối soát thành công và cập nhật dịch vụ. Không trừ ví thêm.' : 'Đã đối soát và hoàn đúng tiền vào ví.'];
        $audit = static function ($db, $locked) use ($admin, $decision, $evidence, $context, $key, $response) {
            if (strtotime($locked['updated_at']) > time() - 120) throw new VpsCheckoutException('Giao dịch vừa thay đổi; tải lại để kiểm tra kết quả.');
            // VYNX-FEATURE: VPS_RECONCILIATION | Callback chạy trong transaction chốt tiền: đọc lại quyền admin và mốc cập nhật trước ghi audit.
            $actor = $db->get_row_safe('SELECT level FROM users WHERE id = ?', [(int)$admin['id']]);
            if (($actor['level'] ?? '') !== 'admin') throw new VpsCheckoutException('Quyền quản trị đã thay đổi.');
            if ($decision === 'refunded' && ($context['provider'] ?? '') === 'demo') {
                $allocation = $db->get_row_safe('SELECT * FROM vps_demo_allocations WHERE operation_key = ? FOR UPDATE', [$key]);
                if ($allocation && (int)$allocation['user_id'] !== (int)$locked['user_id']) throw new VpsCheckoutException('Cấp phát demo không khớp tài khoản.');
                if ($allocation) {
                    if ($db->get_row_safe("SELECT id FROM tbl_cloudvps WHERE provider = 'demo' AND vps_id = ? LIMIT 1 FOR UPDATE", [-(int)$allocation['id']])) throw new VpsCheckoutException('Cấp phát đã gắn với dịch vụ; không thể tự hoàn tiền.');
                    $db->update_safe('vps_demo_allocations', ['state'=>'terminated'], 'id = ?', [(int)$allocation['id']]);
                }
                // VYNX-FEATURE: VPS_DEMO | Hoàn renew/upgrade demo phải khôi phục allocation khi trạng thái trước/sau còn khớp, không ghi đè thay đổi mới.
                if (in_array($locked['operation'], ['renew','upgrade'], true)) {
                    $service = $db->get_row_safe('SELECT * FROM tbl_cloudvps WHERE id = ? AND user_id = ? FOR UPDATE', [(int)$locked['resource_id'], (int)$locked['user_id']]);
                    if (!$service || ($service['provider'] ?? '') !== 'demo' || $service['status'] === 'terminated') throw new VpsCheckoutException('Không thể khôi phục trạng thái demo để hoàn tiền.');
                    $remote = $db->get_row_safe('SELECT * FROM vps_demo_allocations WHERE id = ? AND user_id = ? FOR UPDATE', [-(int)$service['vps_id'], (int)$locked['user_id']]);
                    if (!$remote || $remote['state'] === 'terminated') throw new VpsCheckoutException('Cấp phát demo không còn khả dụng.');
                    $restore = [];
                    if ($locked['operation'] === 'upgrade') {
                        foreach (['cpu','ram','disk'] as $field) {
                            if ((int)$service[$field] !== (int)$context['before_'.$field] || !in_array((int)$remote[$field], [(int)$context[$field], (int)$context['before_'.$field]], true)) throw new VpsCheckoutException('Tài nguyên demo đã thay đổi; không tự hoàn tiền.');
                            $restore[$field] = (int)$context['before_'.$field];
                        }
                    } else {
                        if ((int)$service['end_date'] !== (int)$context['before_end_date'] || !in_array($context['before_state'] ?? '', ['running','stopped','suspended'], true)) throw new VpsCheckoutException('Thiếu trạng thái trước gia hạn; cần kiểm tra riêng.');
                        $restore['state'] = $context['before_state'];
                    }
                    $db->update_safe('vps_demo_allocations', $restore, 'id = ?', [(int)$remote['id']]);
                }
            }
            if (!$db->insert_safe('vps_checkout_resolutions', ['operation_key'=>$key,'admin_id'=>(int)$admin['id'],'decision'=>$decision,'evidence'=>trim($evidence),'created_at'=>date('Y-m-d H:i:s')])) throw new RuntimeException('Cannot record reconciliation audit');
            if (!$db->update_safe('vps_checkout', ['resolved_by'=>(int)$admin['id'],'resolved_at'=>date('Y-m-d H:i:s')], 'operation_key = ?', [$key])) throw new RuntimeException('Cannot record reconciliation actor');
            $db->update_safe('operation_locks', ['status'=>$decision === 'paid' ? 'success' : 'failed','response_json'=>json_encode($response, JSON_UNESCAPED_UNICODE),'updated_at'=>date('Y-m-d H:i:s')], 'operation_key = ?', [$key]);
        };
        // VYNX-FEATURE: VPS_RECONCILIATION | Dùng cùng settle với checkout để hoàn đúng khoản giữ hoặc lưu dịch vụ, hóa đơn và audit nhất quán.
        $settled = vps_checkout_settle($db, $key, (int)$order['user_id'], $decision === 'paid', $response, $save, $audit);
        return ['status'=>'success','msg'=>$settled['msg']];
    } finally {
        if ($recoveryAcquired) $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$recoveryLock]);
        $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lock]);
    }
}

function vps_reconciliation_fulfill($db, array $order, array $context, array $input): void
{
    $payload = $context['payload'];
    // [Chủ đơn gốc] Dùng user_id của checkout, không dùng ID admin đang đối soát làm chủ VPS.
    $userId = (int)$order['user_id'];
    // VYNX-FEATURE: VPS_FULFILLMENT | Khôi phục đơn mua từ allocation demo đã có hoặc thông tin live quản trị đã xác minh, không createOrder lại.
    if ($order['operation'] === 'buy') {
        $allocation = $context['provider'] === 'demo' ? $db->get_row_safe('SELECT * FROM vps_demo_allocations WHERE operation_key = ? FOR UPDATE', [$order['operation_key']]) : null;
        if ($context['provider'] === 'demo') {
            if (!$allocation || (int)$allocation['user_id'] !== $userId || $allocation['state'] === 'terminated'
                || (int)$allocation['package_id'] !== (int)$payload['package_id'] || (int)$allocation['os_id'] !== (int)$payload['os_id']) throw new VpsCheckoutException('Không có cấp phát demo khớp đơn. Không tạo VPS hoặc trừ tiền lại.');
            $remoteId = -(int)$allocation['id'];
            $ip = '192.0.2.' . (((int)$allocation['id'] - 1) % 254 + 1);
            $password = 'Demo-' . bin2hex(random_bytes(10));
        } else {
            $remoteId = filter_var($input['remote_id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
            $ip = $input['ip_address'] ?? '';
            $password = $input['password'] ?? '';
            if (!$remoteId || !is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP) || !is_string($password) || strlen($password)<8 || strlen($password)>255) throw new VpsCheckoutException('Cần ID, IP và mật khẩu VPS đã được nhà cung cấp xác nhận.');
        }
        // VYNX-FEATURE: VPS_FULFILLMENT | Provider+remote ID không được đã gắn dịch vụ; mật khẩu được mã hóa khi lưu local, không lưu lại bản sao VPS.
        if ($db->get_row_safe('SELECT id FROM tbl_cloudvps WHERE provider = ? AND vps_id = ? LIMIT 1 FOR UPDATE', [$context['provider'], $remoteId])) throw new VpsCheckoutException('VPS này đã có trên hệ thống; cần kiểm tra liên kết đơn, không tạo bản sao.');
        if (!$db->insert_safe('tbl_cloudvps', [
            'user_id'=>$userId,'vps_id'=>$remoteId,'provider'=>$context['provider'],'os_id'=>(int)$payload['os_id'],'package_id'=>(int)$payload['package_id'],
            'ip_address'=>$ip,'password'=>encryptAES($password),'status'=>'active','start_date'=>(int)$context['start_date'],'end_date'=>(int)$context['end_date'],
            'cpu'=>(int)$payload['cpu'],'ram'=>(int)$payload['ram'],'disk'=>(int)$payload['disk']*10,
        ])) throw new RuntimeException('Cannot fulfill reconciled purchase');
        return;
    }
    $service = $db->get_row_safe('SELECT * FROM tbl_cloudvps WHERE id = ? AND user_id = ? FOR UPDATE', [(int)$order['resource_id'],$userId]);
    if (!$service || $service['status'] === 'terminated' || ($service['provider'] ?? 'live') !== $context['provider'] || (string)$service['vps_id'] !== (string)$payload['remote_vps_id']) throw new VpsCheckoutException('Dịch vụ không còn khớp đơn; cần kiểm tra trước khi xử lý.');
    // VYNX-FEATURE: VPS_RECONCILIATION | Renew/upgrade chỉ áp giá trị đích đã lưu nếu hạn/tài nguyên hiện tại còn khớp before_state, tránh cộng hai lần.
    if ($order['operation'] === 'renew') {
        if ((int)$service['end_date'] !== (int)$context['before_end_date']) throw new VpsCheckoutException('Hạn dịch vụ đã thay đổi, không thể cộng hạn lần nữa.');
        $values = ['end_date'=>(int)$context['end_date'],'status'=>'active'];
    } elseif ($order['operation'] === 'upgrade') {
        foreach (['cpu','ram','disk'] as $field) if ((int)$service[$field] !== (int)$context['before_'.$field]) throw new VpsCheckoutException('Tài nguyên đã thay đổi, không thể nâng cấp lần nữa.');
        $values = ['cpu'=>(int)$context['cpu'],'ram'=>(int)$context['ram'],'disk'=>(int)$context['disk']];
    } else throw new VpsCheckoutException('Loại giao dịch không hỗ trợ.');
    if ($context['provider'] === 'demo') {
        $remote = $db->get_row_safe('SELECT * FROM vps_demo_allocations WHERE id = ? AND user_id = ? FOR UPDATE', [-(int)$service['vps_id'], $userId]);
        if (!$remote || $remote['state'] === 'terminated') throw new VpsCheckoutException('Cấp phát demo không còn khả dụng.');
        if ($order['operation'] === 'renew' && $remote['state'] !== 'running') throw new VpsCheckoutException('Demo chưa được mở lại; không xác nhận gia hạn.');
        if ($order['operation'] === 'upgrade') {
            foreach (['cpu','ram','disk'] as $field) if ((int)$remote[$field] !== (int)$context[$field]) throw new VpsCheckoutException('Demo chưa áp dụng đúng tài nguyên; không xác nhận nâng cấp.');
        }
    }
    if (!$db->update_safe('tbl_cloudvps', $values, 'id = ? AND user_id = ?', [(int)$service['id'],$userId])) throw new RuntimeException('Cannot fulfill reconciled service change');
}

// VYNX-FEATURE: VPS_RECONCILIATION | Danh sách phân trang 20 dòng với allowlist trạng thái và lọc username tham số hóa.
// Helper không tự kiểm tra quyền người xem; trang quản trị gọi nó phải có cổng phân quyền tương ứng.
function vps_reconciliation_history($db, array $query): array
{
    $statuses = ['pending'=>['reserved','sending','review'],'paid'=>['paid'],'refunded'=>['refunded']];
    $status = is_string($query['status'] ?? null) && isset($statuses[$query['status']]) ? $query['status'] : 'pending';
    $user = is_string($query['username'] ?? null) ? substr(trim($query['username']),0,100) : '';
    $where = 'c.status IN ('.implode(',',array_fill(0,count($statuses[$status]),'?')).')';
    $params = $statuses[$status];
    if($user !== ''){$where.=' AND u.username = ?';$params[]=$user;}
    $total = (int)($db->get_row_safe('SELECT COUNT(*) AS total FROM vps_checkout c JOIN users u ON u.id=c.user_id WHERE '.$where,$params)['total']??0);
    $limit = 20;
    $page = min(max(1,(int)(is_scalar($query['page']??null)?$query['page']:1)),max(1,(int)ceil($total/$limit)));
    $rows=$db->get_list_safe('SELECT c.*,u.username,r.evidence,r.decision,a.username AS admin_name FROM vps_checkout c JOIN users u ON u.id=c.user_id LEFT JOIN vps_checkout_resolutions r ON r.operation_key=c.operation_key LEFT JOIN users a ON a.id=r.admin_id WHERE '.$where.' ORDER BY c.created_at DESC,c.operation_key DESC LIMIT ? OFFSET ?',array_merge($params,[$limit,($page-1)*$limit]));
    return compact('rows','total','page','limit','status','user');
}
