<?php
require_once __DIR__ . '/auth_email.php';
require_once __DIR__ . '/service_management.php';
require_once __DIR__ . '/customer_reviews.php';

// VYNX-FEATURE: NOTIFICATIONS | Chỉ enqueue đơn buy đã paid, INSERT IGNORE theo operation_key để không xếp mail lại khi retry checkout.
function vynx_vps_mail_enqueue($db, string $key): bool
{
    try {
        if($db->get_row_safe("SHOW TABLES LIKE 'customer_review_requests'")){
            $purchase=$db->get_row_safe("SELECT user_id,invoice_id,provider_receipt,request_json FROM vps_checkout WHERE operation_key=? AND status='paid' AND operation='buy'",[$key]);
            if($purchase){
                $receipt=json_decode((string)$purchase['provider_receipt'],true);$context=json_decode((string)$purchase['request_json'],true);
                if(isset($receipt['vps_id'])&&in_array($context['provider']??'',['demo','live'],true)){
                    $service=$db->get_row_safe('SELECT id FROM tbl_cloudvps WHERE user_id=? AND vps_id=? AND provider=?',[(int)$purchase['user_id'],(int)$receipt['vps_id'],$context['provider']]);
                    if($service)vynx_review_invite_purchase($db,(int)$purchase['user_id'],'vps',(int)$service['id'],(int)$purchase['invoice_id']);
                }
            }
        }
        if (!$db->get_row_safe("SHOW TABLES LIKE 'vps_order_mail'")) return false;
        return $db->query_safe("INSERT IGNORE INTO vps_order_mail (operation_key,next_attempt_at,created_at)
            SELECT operation_key,NOW(),NOW() FROM vps_checkout WHERE operation_key=? AND status='paid' AND operation='buy'", [$key]);
    } catch (Throwable $error) {
        error_log('VPS email queue unavailable; purchase result unchanged');
        return false;
    }
}

function vynx_vps_mail_render($db, string $key): ?array
{
    $order = $db->get_row_safe("SELECT * FROM vps_checkout WHERE operation_key=? AND status='paid' AND operation='buy'", [$key]);
    if (!$order) return null;
    // VYNX-FEATURE: VPS_FULFILLMENT | Render từ checkout paid, biên nhận và dịch vụ cùng user/provider; không lấy thông tin cấp phát từ request khách.
    $receipt = json_decode((string)$order['provider_receipt'], true);
    $context = json_decode((string)$order['request_json'], true);
    if (!isset($receipt['vps_id']) || !in_array($context['provider'] ?? '', ['demo','live'], true)) return null;
    // [Thông tin VPS để gửi thư] So cả user/provider/remote ID để không nhầm ID demo với ID live hoặc dịch vụ khách khác.
    // Dựng từ đơn paid và biên nhận đã lưu, không lấy IP/mật khẩu từ form vừa gửi.
    $service = $db->get_row_safe('SELECT * FROM tbl_cloudvps WHERE user_id=? AND vps_id=? AND provider=?',
        [(int)$order['user_id'], (int)$receipt['vps_id'], $context['provider']]);
    $recipient = $db->get_row_safe('SELECT username,email FROM users WHERE id=?', [(int)$order['user_id']]);
    if (!$service || !$recipient || !filter_var($recipient['email'], FILTER_VALIDATE_EMAIL)) return null;
    $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $siteTitle = vynx_account_email_brand();
    $body = '<p>Cảm ơn bạn đã sử dụng dịch vụ tại ' . $escape($siteTitle) . '.</p>';
    $body.='<p>Đơn #'.$escape($order['invoice_id']).' đã được thanh toán từ ví Vynx: <strong>'.number_format((float)$order['amount'],0,',','.').' đ</strong>.</p>';
    if ($context['provider'] === 'demo') $body .= '<p><b>VPS mô phỏng; không có máy chủ thật hoặc kết nối SSH/RDP.</b></p>';
    // VYNX-FEATURE: NOTIFICATIONS | Email này có thông tin đăng nhập VPS: giải mã tại lúc dựng mail cho chủ dịch vụ, escape trước khi ghép HTML.
    // Không ghi nội dung mail/mật khẩu vào log; demo phải ghi rõ không có SSH/RDP thật.
    $body .= '<p>IP: <b>' . $escape($service['ip_address']) . '</b><br>'
        . 'Mật khẩu: <b>' . $escape(decryptAES($service['password'])) . '</b><br>'
        . 'Chu kỳ: ' . $escape($context['payload']['billing_cycle'] ?? '') . ' tháng</p>';
    return ['recipient'=>$recipient['email'], 'name'=>$recipient['username'], 'sender_name'=>$siteTitle,
        'subject'=>'Thanh toán Cloud VPS thành công - ' . $siteTitle,
        'body'=>vynx_render_basic_email($siteTitle, '', '#e11d48', 'Thanh toán và khởi tạo Cloud VPS thành công', $body)];
}

// VYNX-FEATURE: NOTIFICATIONS | Luồng hiện tại gọi SMTP từ worker CLI thay vì chờ trong checkout HTTP; hàm gửi không tự kiểm tra PHP_SAPI.
function vynx_vps_mail_send($db, array $message): bool
{
    return vynx_account_email_send($db,$message);
}

function vynx_vps_mail_tick($db, callable $sender, int $limit = 5): array
{
    // VYNX-FEATURE: NOTIFICATIONS | Tick xử lý outbox dịch vụ chung trước, rồi outbox thông tin VPS; kết quả mail không tạo lại checkout.
    $summary = vynx_service_mail_tick($db, $sender, $limit);
    if (!$db->get_row_safe("SHOW TABLES LIKE 'vps_order_mail'")) return $summary;
    foreach ($db->get_list_safe("SELECT operation_key FROM vps_order_mail WHERE status='pending' AND attempts<3 AND next_attempt_at<=NOW() ORDER BY created_at LIMIT ?", [max(1,min(10,$limit))]) as $candidate) {
        $key = $candidate['operation_key'];
        $lock = 'vynx-vps-mail:' . substr(hash('sha256', $key),0,40);
        if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired', [$lock])['acquired'] ?? 0) !== 1) continue;
        try {
            $item = $db->get_row_safe("SELECT * FROM vps_order_mail WHERE operation_key=? AND status='pending' AND next_attempt_at<=NOW()", [$key]);
            if (!$item) continue;
            // [Email không phải checkout] Chỉ gửi lại thông báo của đơn đã chốt; retry SMTP không được tạo hoặc thu tiền VPS lần nữa.
            $attempts = (int)$item['attempts'] + 1;
            // VYNX-FEATURE: NOTIFICATIONS | Ghi số lần thử trước SMTP để crash không retry vô hạn; tối đa 3 lần, cách nhau 5 phút.
            $db->query_safe("UPDATE vps_order_mail SET attempts=?,status=?,next_attempt_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE operation_key=?", [$attempts,$attempts>=3?'failed':'pending',$key]);
            $sent = false;
            try {
                $message = vynx_vps_mail_render($db,$key);
                $sent = $message !== null && $sender($message) === true;
            } catch (Throwable $error) { error_log('VPS email delivery failed; no payment change'); }
            $status = $sent ? 'sent' : ($attempts >= 3 ? 'failed' : 'pending');
            $db->update_safe('vps_order_mail', ['status'=>$status,'sent_at'=>$sent ? date('Y-m-d H:i:s') : null], 'operation_key=?', [$key]);
            $summary[$sent ? 'sent' : 'failed']++;
        } finally { $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lock]); }
    }
    return $summary;
}
