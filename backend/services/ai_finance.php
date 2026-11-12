<?php
/*
 * VYNX-FEATURE: AI_FINANCE | Đề nghị tài chính AI có bằng chứng và hạn mức
 * Lưu ý: Cần bằng chứng, policy và hạn mức hợp lệ; không cộng tiền tùy ý theo chat.
 */
require_once __DIR__ . '/meow_ai.php';
require_once __DIR__ . '/support_ai.php';
require_once __DIR__ . '/vps_checkout.php';
require_once __DIR__ . '/vps_reconciliation.php';
require_once __DIR__ . '/admin_permissions.php';

class VynxAiFinanceDenied extends DomainException {}

// VYNX-FEATURE: AI_FINANCE | Ngày ngân sách theo giờ Việt Nam, dùng nhất quán khi ghi audit và tính hạn mức trong ngày.
function vynx_ai_finance_day(): string
{
    return (new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
}

// VYNX-FEATURE: AI_FINANCE | Chỉ kiểm tra bốn bảng module tồn tại; không tự migration và chưa chứng minh policy/engine/key đã hợp lệ.
function vynx_ai_finance_ready($db): bool
{
    foreach (['policy', 'evidence', 'requests', 'audit'] as $name) {
        if (!$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_finance_$name'")) return false;
    }
    return true;
}

// VYNX-FEATURE: AI_FINANCE | Các bảng tiền, checkout, evidence, request và audit phải cùng hỗ trợ rollback InnoDB trước luồng ghi tài chính.
function vynx_ai_finance_engines($db): void
{
    $names = ['users', 'log_balance', 'invoices', 'tbl_invoices', 'vps_checkout', 'tbl_cloudvps',
        'vynx_ai_finance_policy', 'vynx_ai_finance_evidence', 'vynx_ai_finance_requests', 'vynx_ai_finance_audit'];
    $rows = $db->get_list_safe('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . implode(',', array_fill(0, count($names), '?')) . ')', $names);
    $engines = array_column($rows, 'ENGINE', 'TABLE_NAME');
    foreach ($names as $name) {
        if (strtoupper($engines[$name] ?? '') !== 'INNODB') throw new VynxAiFinanceDenied('Kho tài chính chưa hỗ trợ giao dịch an toàn.');
    }
}

function vynx_ai_finance_actor($db, array $actor, bool $lock = false, string $permission = 'finance.view'): array
{
    // VYNX-FEATURE: AI_FINANCE | Danh tính/quyền đọc lại từ DB, không tin role trong session/payload đã cũ; luồng ghi yêu cầu khóa actor.
    $row = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?' . ($lock ? ' FOR UPDATE' : ''), [(int)($actor['id'] ?? 0)]);
    if (!$row || !empty($row['banned'])) throw new VynxAiFinanceDenied('Không có quyền tài chính.');
    // VYNX-FEATURE: AI_FINANCE | Bot đi nhánh đặc biệt đúng mapping và read_enabled, không được nâng thành admin.
    // Hàm decide/configure còn có kiểm tra riêng; qua actor chưa đồng nghĩa được thực hiện mọi action tài chính.
    if ($row['level'] === 'ai_bot') {
        $identity = vynx_ai_account_identity($db);
        if (!$identity || (int)$identity['id'] !== (int)$row['id']) throw new VynxAiFinanceDenied('Danh tính bot không hợp lệ.');
        $policy = $db->get_row_safe('SELECT read_enabled FROM vynx_ai_finance_policy WHERE id=1');
        if (empty($policy['read_enabled'])) throw new VynxAiFinanceDenied('Quyền tài chính của bot đã bị thu hồi.');
    } elseif (!vynx_admin_can($row, $permission)) {
        throw new VynxAiFinanceDenied('Không có quyền tài chính.');
    }
    return $row;
}

// VYNX-FEATURE: AI_FINANCE | Chỉ nhận số nguyên/chuỗi số chuẩn trong min/max, không nhận float, số mũ hoặc mảng rồi ép sang tiền.
function vynx_ai_finance_int($value, int $min = 1, int $max = 2147483647): int
{
    if ((!is_int($value) && !is_string($value)) || !preg_match('/^(0|[1-9][0-9]{0,9})$/D', (string)$value)
        || (int)$value < $min || (int)$value > $max) throw new InvalidArgumentException('Số nguyên hoặc số tiền không hợp lệ.');
    return (int)$value;
}

// VYNX-FEATURE: AI_FINANCE | ID evidence/request/nonce theo mẫu hex 32 ký tự, không đưa mã tự do vào truy vấn tài chính.
function vynx_ai_finance_id($value): string
{
    if (!is_string($value) || !preg_match('/^[a-f0-9]{32}$/D', $value)) throw new InvalidArgumentException('Mã tài chính không hợp lệ.');
    return $value;
}

// VYNX-FEATURE: AI_FINANCE | Khóa ký bằng chứng lấy ở môi trường backend, không xuất ra JSON/UI hoặc nhận khóa do model cung cấp.
function vynx_ai_finance_key(): string
{
    $key = (string)getenv('VYNX_AI_FINANCE_PROOF_KEY');
    if (!preg_match('/^[a-f0-9]{64,128}$/D', $key)) throw new VynxAiFinanceDenied('Chưa cài khóa xác minh tài chính phía server.');
    return $key;
}

function vynx_ai_finance_claims(array $row): string
{
    // VYNX-FEATURE: AI_FINANCE | Ký bộ trường theo thứ tự cố định, gồm nguồn/khách/số tiền/hạn/hash nguồn để phát hiện thay đổi evidence.
    // [Bằng chứng không bị sửa] Chọn đúng các trường nghiệp vụ theo thứ tự cố định rồi ký HMAC ở lớp gọi.
    // Chỉ hash/HMAC để phát hiện đổi nội dung, không che giấu hoặc mã hóa dữ liệu; quyền đọc vẫn kiểm riêng.
    $claims = [];
    foreach (['id', 'source_type', 'source_key', 'order_key', 'action', 'user_id', 'amount', 'issuer_id', 'source_hash', 'expires_at'] as $name) {
        $claims[$name] = (string)($row[$name] ?? '');
    }
    return json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function vynx_ai_finance_source($db, array $evidence): array
{
    $id = $evidence['source_key'];
    if ($evidence['source_type'] === 'correction') {
        // VYNX-FEATURE: AI_FINANCE | Correction là ủy quyền admin trên hóa đơn dịch vụ paid, không phải bằng chứng có tiền ngân hàng mới.
        // Giới hạn credit/debit theo giá trị hóa đơn và đọc lại issuer còn quyền/không bị khóa.
        $row = $db->get_row_safe('SELECT id,user_id,amount,status FROM tbl_invoices WHERE id=? FOR UPDATE', [vynx_ai_finance_int($id)]);
        if (!$row || !in_array($evidence['action'], ['credit', 'debit'], true) || $evidence['issuer_id'] === null) throw new VynxAiFinanceDenied('Căn cứ điều chỉnh không hợp lệ.');
        if ($row['status'] !== 'paid') throw new VynxAiFinanceDenied('Đơn chưa thanh toán/đã hủy không được dùng làm ủy quyền điều chỉnh. Cần đúng luồng đối soát.');
        $issuer = $db->get_row_safe('SELECT level,banned FROM users WHERE id=? FOR UPDATE', [(int)$evidence['issuer_id']]);
        if (!$issuer || $issuer['level'] !== 'admin' || !empty($issuer['banned'])) throw new VynxAiFinanceDenied('Ủy quyền điều chỉnh đã bị thu hồi.');
        if ((int)$evidence['amount'] > (int)$row['amount']) throw new VynxAiFinanceDenied('Điều chỉnh vượt giá trị hóa đơn.');
        $row['order_key'] = 'invoice:' . $row['id'];
    } elseif ($evidence['source_type'] === 'payment') {
        // VYNX-FEATURE: AI_FINANCE | Payment chỉ confirm hóa đơn nạp invoices đã tồn tại, không cấp phép credit số tiền đó thêm lần nữa.
        $row = $db->get_row_safe('SELECT id,user_id,trans_id,amount,payment_method,create_time FROM invoices WHERE id=? FOR UPDATE', [vynx_ai_finance_int($id)]);
        if (!$row || $evidence['action'] !== 'confirm' || $evidence['issuer_id'] !== null) throw new VynxAiFinanceDenied('Căn cứ thanh toán không hợp lệ.');
        $row['order_key'] = 'payment:' . $row['id'];
    } elseif ($evidence['source_type'] === 'vps_rejection') {
        // VYNX-FEATURE: AI_FINANCE | Refund cần receipt backend ghi rejected cho VPS live đã cũ ít nhất 2 phút và hóa đơn unpaid khớp.
        // Timeout unknown hoặc lời khách nói đã hủy không đủ để nhánh này cấp bằng chứng hoàn tiền.
        $row = $db->get_row_safe('SELECT operation_key,user_id,invoice_id,amount,status,provider_receipt,request_json,payload_hash,updated_at FROM vps_checkout WHERE operation_key=? FOR UPDATE', [$id]);
        $receipt = json_decode((string)($row['provider_receipt'] ?? ''), true);
        $context = $row ? vps_reconciliation_context($row) : null;
        if (!$row || $evidence['action'] !== 'refund' || !in_array($row['status'], ['sending', 'review'], true)
            || ($receipt['outcome'] ?? '') !== 'rejected' || !isset($receipt['error']) || (int)$receipt['error'] === 0
            || ($context['provider'] ?? '') !== 'live' || strtotime($row['updated_at']) > time()-120) {
            throw new VynxAiFinanceDenied('Chưa có bằng chứng nhà cung cấp từ chối/hủy VPS. Cần admin đối soát.');
        }
        $invoice = $db->get_row_safe('SELECT user_id,amount,status FROM tbl_invoices WHERE id=? FOR UPDATE', [(int)$row['invoice_id']]);
        if (!$invoice || $invoice['status'] !== 'unpaid' || (int)$invoice['user_id'] !== (int)$row['user_id'] || (int)$invoice['amount'] !== (int)$row['amount']) throw new VynxAiFinanceDenied('Hóa đơn VPS đã thay đổi.');
        $row['order_key'] = 'invoice:' . $row['invoice_id'];
    } else {
        throw new VynxAiFinanceDenied('Nguồn bằng chứng không được hỗ trợ.');
    }
    if ((int)$row['user_id'] !== (int)$evidence['user_id'] || $row['order_key'] !== $evidence['order_key']) throw new VynxAiFinanceDenied('Bằng chứng không khớp khách hoặc đơn.');
    return $row;
}

function vynx_ai_finance_hash(array $source): string
{
    return hash('sha256', json_encode($source, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

// VYNX-FEATURE: AI_FINANCE | Kiểm HMAC, hạn dùng, chưa tiêu thụ rồi đọc lại nguồn dưới khóa để so source_hash, không chỉ tin bản preview cũ.
function vynx_ai_finance_check_evidence($db, array $row): void
{
    $signature = hash_hmac('sha256', vynx_ai_finance_claims($row), vynx_ai_finance_key());
    if (!hash_equals($signature, (string)$row['signature']) || (int)$row['expires_at'] <= time() || $row['consumed_by'] !== null) throw new VynxAiFinanceDenied('Bằng chứng hết hạn, không hợp lệ hoặc đã sử dụng.');
    if (!hash_equals((string)$row['source_hash'], vynx_ai_finance_hash(vynx_ai_finance_source($db, $row)))) throw new VynxAiFinanceDenied('Dữ liệu gốc đã thay đổi. Cần đối soát lại.');
}

// VYNX-FEATURE: AI_FINANCE | Chỉ bên gọi backend nội bộ phát hành evidence; controller HTTP không có action tự nhận/phát proof theo yêu cầu model.
// Hàm không tự kiểm PHP_SAPI; caller phải giữ phạm vi nội bộ và transaction cần thiết khi đọc khóa nguồn.
function vynx_ai_finance_issue($db, string $type, string $sourceId, string $action, int $amount = 0, ?int $issuer = null): string
{
    vynx_ai_finance_key();
    // VYNX-FEATURE: AI_FINANCE | Evidence mới hết hạn sau 30 phút; số tiền/khách lấy lại từ nguồn nghiệp vụ theo loại, không nhận tự do từ chat.
    $row = ['id'=>bin2hex(random_bytes(16)), 'source_type'=>$type, 'source_key'=>$sourceId, 'action'=>$action,
        'issuer_id'=>$issuer, 'expires_at'=>time()+1800, 'created_at'=>date('Y-m-d H:i:s')];
    if ($type === 'correction') {
        $source = $db->get_row_safe('SELECT id,user_id,amount FROM tbl_invoices WHERE id=?', [vynx_ai_finance_int($sourceId)]);
        $row['amount'] = vynx_ai_finance_int($amount);
        $row['order_key'] = 'invoice:' . ($source['id'] ?? 0);
    } elseif ($type === 'payment') {
        $source = $db->get_row_safe('SELECT id,user_id,amount FROM invoices WHERE id=?', [vynx_ai_finance_int($sourceId)]);
        $row['amount'] = vynx_ai_finance_int((string)(int)ceil((float)($source['amount'] ?? 0)));
        $row['order_key'] = 'payment:' . ($source['id'] ?? 0);
    } elseif ($type === 'vps_rejection') {
        $source = $db->get_row_safe('SELECT user_id,invoice_id,amount FROM vps_checkout WHERE operation_key=?', [$sourceId]);
        $row['amount'] = vynx_ai_finance_int((string)($source['amount'] ?? 0));
        $row['order_key'] = 'invoice:' . ($source['invoice_id'] ?? 0);
    } else throw new VynxAiFinanceDenied('Nguồn không được hỗ trợ.');
    if (!$source) throw new VynxAiFinanceDenied('Không tìm thấy giao dịch gốc.');
    $row['user_id'] = (int)$source['user_id'];
    $row['source_hash'] = vynx_ai_finance_hash(vynx_ai_finance_source($db, $row));
    $row['signature'] = hash_hmac('sha256', vynx_ai_finance_claims($row), vynx_ai_finance_key());
    $old = $db->get_row_safe('SELECT id FROM vynx_ai_finance_evidence WHERE source_type=? AND source_key=? AND action=?', [$type,$sourceId,$action]);
    // VYNX-FEATURE: AI_FINANCE | Cùng nguồn/action trả ID cũ, không tự làm mới hạn hoặc bỏ dấu đã tiêu thụ của evidence cũ.
    if ($old) return $old['id'];
    if (!$db->insert_safe('vynx_ai_finance_evidence', $row)) throw new RuntimeException('Cannot persist finance evidence');
    return $row['id'];
}

// VYNX-FEATURE: AI_FINANCE | Audit lưu actor/action/amount cùng snapshot policy/ngân sách; lỗi ghi audit phải ném exception để luồng ghi rollback.
function vynx_ai_finance_audit($db, int $actor, string $event, ?string $request = null, ?array $evidence = null, bool $automatic = false, ?array $policy = null, ?string $budgetDay = null): void
{
    if (!$db->insert_safe('vynx_ai_finance_audit', ['request_id'=>$request,'actor_id'=>$actor,'event'=>$event,
        'order_key'=>$evidence['order_key'] ?? null,'action'=>$evidence['action'] ?? null,'amount'=>(int)($evidence['amount'] ?? 0),
        'budget_day'=>$budgetDay ?? vynx_ai_finance_day(),'automatic'=>$automatic?1:0,'created_at'=>date('Y-m-d H:i:s'),
        'policy_revision'=>$policy===null?null:(int)$policy['revision'],
        'per_order_limit'=>$policy===null?null:(int)$policy['per_order_limit'],
        'daily_limit'=>$policy===null?null:(int)$policy['daily_limit'],
        'read_enabled'=>$policy===null?null:(int)$policy['read_enabled'],
        'auto_enabled'=>$policy===null?null:(int)$policy['auto_enabled']])) throw new RuntimeException('Cannot persist finance audit');
}

/* VYNX-FEATURE: AI_FINANCE
 * Chỉ lập đề nghị từ bằng chứng nghiệp vụ hợp lệ và policy; nội dung chat không tự tạo căn cứ tài chính.
 */
function vynx_ai_finance_propose($db, array $actor, $evidenceId, $nonce): array
{
    $evidenceId = vynx_ai_finance_id($evidenceId); $nonce = vynx_ai_finance_id($nonce);
    return $db->transaction(static function ($db) use ($actor,$evidenceId,$nonce) {
        vynx_ai_finance_engines($db);
        $actor = vynx_ai_finance_actor($db,$actor,true,'finance.proposal');
        // VYNX-FEATURE: AI_FINANCE | Nonce chống lập đề nghị trùng; nonce cũ phải trỏ đúng evidence cũ.
        $old = $db->get_row_safe('SELECT id,evidence_id FROM vynx_ai_finance_requests WHERE creator_id=? AND nonce=?', [(int)$actor['id'],$nonce]);
        if ($old) {
            if ($old['evidence_id'] !== $evidenceId) throw new VynxAiFinanceDenied('Mã gửi lại không khớp đề nghị.');
            return ['id'=>$old['id'],'replayed'=>true];
        }
        $evidence = $db->get_row_safe('SELECT * FROM vynx_ai_finance_evidence WHERE id=?', [$evidenceId]);
        if (!$evidence) throw new VynxAiFinanceDenied('Không tìm thấy bằng chứng.');
        $user = $db->get_row_safe('SELECT id,level,banned,money FROM users WHERE id=? FOR UPDATE', [(int)$evidence['user_id']]);
        if (!$user || !empty($user['banned']) || in_array($user['level'],['admin','ai_bot'],true)) throw new VynxAiFinanceDenied('Chỉ được xử lý tài chính khách hàng đang hoạt động.');
        vynx_ai_finance_check_evidence($db,$evidence);
        $policy = $db->get_row_safe('SELECT * FROM vynx_ai_finance_policy WHERE id=1 FOR UPDATE');
        if (!$policy || ($actor['level']==='ai_bot' && empty($policy['read_enabled']))) throw new VynxAiFinanceDenied('Quyền tài chính đã bị thu hồi.');
        // VYNX-FEATURE: AI_FINANCE | Lập đề nghị tối đa 10 lần/phút theo actor; đề nghị mới có hạn không quá 15 phút và không vượt hạn evidence.
        $recent = $db->get_row_safe('SELECT COUNT(*) AS n FROM vynx_ai_finance_requests WHERE creator_id=? AND created_at>=DATE_SUB(NOW(), INTERVAL 1 MINUTE)', [(int)$actor['id']]);
        if ((int)$recent['n'] >= 10) throw new VynxAiFinanceDenied('Tối đa 10 đề nghị mỗi phút.');
        // VYNX-FEATURE: AI_FINANCE | Chụp số dư, mốc sổ ví và revision policy để preview hết hiệu lực khi dữ liệu thay đổi.
        // [Ảnh chụp lúc đề nghị] Giữ số dư, ID sổ ví cuối và phiên bản policy để nút duyệt không dùng preview đã cũ.
        // Ví phát sinh mới rồi quay về cùng số dư vẫn có watermark khác, nên không chỉ so mỗi con số money.
        $watermark = (int)($db->get_row_safe('SELECT id FROM log_balance WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE', [(int)$user['id']])['id'] ?? 0);
        $id = bin2hex(random_bytes(16));
        $db->insert_safe('vynx_ai_finance_requests', ['id'=>$id,'creator_id'=>(int)$actor['id'],'nonce'=>$nonce,'evidence_id'=>$evidenceId,
            'balance_before'=>(int)$user['money'],'ledger_watermark'=>$watermark,'policy_revision'=>(int)$policy['revision'],
            'expires_at'=>min(time()+900,(int)$evidence['expires_at']),'created_at'=>date('Y-m-d H:i:s')]);
        vynx_ai_finance_audit($db,(int)$actor['id'],'proposed',$id,$evidence,false,$policy);
        return ['id'=>$id,'replayed'=>false];
    });
}

/* VYNX-FEATURE: AI_FINANCE
 * Chỉ admin được đổi policy/hạn mức; khả năng trong source không chứng minh tự duyệt đang bật.
 */
function vynx_ai_finance_configure($db, array $actor, array $input): void
{
    $perOrder = vynx_ai_finance_int($input['per_order_limit'] ?? null,1,1000000);
    $daily = vynx_ai_finance_int($input['daily_limit'] ?? null,1,5000000);
    foreach (['read_enabled','auto_enabled'] as $name) {
        if (!in_array($input[$name] ?? null,['0','1'],true)) throw new InvalidArgumentException('Trạng thái không hợp lệ.');
    }
    if ($daily < $perOrder || ($input['confirmed'] ?? '') !== '1') throw new InvalidArgumentException('Xác nhận hạn mức trước khi lưu.');
    if ($input['auto_enabled']==='1') vynx_ai_finance_key();
    $db->transaction(static function ($db) use ($actor,$input,$perOrder,$daily) {
        vynx_ai_finance_engines($db);
        $actor = vynx_ai_finance_actor($db,$actor,true,'system.write');
        if ($actor['level'] !== 'admin') throw new VynxAiFinanceDenied('Chỉ admin được thay đổi quyền và hạn mức.');
        // VYNX-FEATURE: AI_FINANCE | Đổi policy dưới khóa và tăng revision để preview theo policy cũ không được dùng tiếp.
        $db->get_row_safe('SELECT revision FROM vynx_ai_finance_policy WHERE id=1 FOR UPDATE');
        if (!$db->query_safe('UPDATE vynx_ai_finance_policy SET read_enabled=?,auto_enabled=?,per_order_limit=?,daily_limit=?,revision=revision+1 WHERE id=1', [(int)$input['read_enabled'],(int)$input['auto_enabled'],$perOrder,$daily])) throw new RuntimeException('Cannot save finance policy');
        vynx_ai_finance_audit($db,(int)$actor['id'],'policy_changed',null,null,false,$db->get_row_safe('SELECT * FROM vynx_ai_finance_policy WHERE id=1'));
    });
}

/* VYNX-FEATURE: AI_FINANCE
 * Quyết định dưới transaction sau kiểm tra xác nhận, quyền, bằng chứng và hạn mức; lưu audit.
 */
function vynx_ai_finance_decide($db, array $actor, $requestId, string $decision, $confirmed): array
{
    $requestId = vynx_ai_finance_id($requestId);
    if (!in_array($decision,['approve','reject'],true) || $confirmed !== '1') throw new InvalidArgumentException('Cần xác nhận thao tác tài chính.');
    return $db->transaction(static function ($db) use ($actor,$requestId,$decision) {
        vynx_ai_finance_engines($db);
        $actor = vynx_ai_finance_actor($db,$actor,true,'finance.write');
        $request = $db->get_row_safe('SELECT * FROM vynx_ai_finance_requests WHERE id=? FOR UPDATE', [$requestId]);
        if (!$request) throw new VynxAiFinanceDenied('Không tìm thấy đề nghị.');
        // VYNX-FEATURE: AI_FINANCE | Duyệt tay cần admin tối cao; bot chỉ xử lý đề nghị của chính nó và còn phải qua policy bên dưới.
        $automatic = $actor['level'] === 'ai_bot';
        if (!$automatic && $actor['level'] !== 'admin') throw new VynxAiFinanceDenied('Chỉ Admin tối cao được duyệt hoặc hủy đề nghị tài chính.');
        if ($automatic && (int)$request['creator_id'] !== (int)$actor['id']) throw new VynxAiFinanceDenied('Bot chỉ được xử lý đề nghị của chính mình.');
        if ($request['status'] === 'executed' && $decision === 'approve') return ['status'=>'success','replayed'=>true];
        if ($request['status'] !== 'pending') throw new VynxAiFinanceDenied('Đề nghị đã kết thúc.');
        // VYNX-FEATURE: AI_FINANCE | Từ chối chỉ kết thúc đề nghị và ghi audit; chưa thực hiện thay đổi số dư.
        if ($decision === 'reject') {
            $db->query_safe("UPDATE vynx_ai_finance_requests SET status='rejected' WHERE id=?", [$requestId]);
            vynx_ai_finance_audit($db,(int)$actor['id'],'rejected',$requestId);
            return ['status'=>'success','replayed'=>false];
        }
        $evidence = $db->get_row_safe('SELECT * FROM vynx_ai_finance_evidence WHERE id=? FOR UPDATE', [$request['evidence_id']]);
        $user = $db->get_row_safe('SELECT id,money,level,banned FROM users WHERE id=? FOR UPDATE', [(int)$evidence['user_id']]);
        if (!$user || !empty($user['banned']) || in_array($user['level'],['admin','ai_bot'],true)) throw new VynxAiFinanceDenied('Không được thay đổi tiền của tài khoản này.');
        vynx_ai_finance_check_evidence($db,$evidence);
        $policy = $db->get_row_safe('SELECT * FROM vynx_ai_finance_policy WHERE id=1 FOR UPDATE');
        $watermark = (int)($db->get_row_safe('SELECT id FROM log_balance WHERE user_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE', [(int)$user['id']])['id'] ?? 0);
        // VYNX-FEATURE: AI_FINANCE | Trước approve phải khớp số dư, mốc log_balance, revision và hạn preview; thay đổi thì cần đề nghị mới.
        $budgetDay = vynx_ai_finance_day();
        if (!$policy || (int)$request['expires_at'] <= time() || (int)$request['policy_revision'] !== (int)$policy['revision']
            || (int)$user['money'] !== (int)$request['balance_before'] || $watermark !== (int)$request['ledger_watermark']) throw new VynxAiFinanceDenied('Đề nghị hết hạn hoặc dữ liệu đã thay đổi. Cần tạo preview mới.');
        if ($automatic) {
            // VYNX-FEATURE: AI_FINANCE | Auto cần hai cờ bật, không có người trực và tổng chi trong hạn mức đơn/ngày.
            if (empty($policy['read_enabled']) || empty($policy['auto_enabled'])) throw new VynxAiFinanceDenied('Tự duyệt tài chính đang tắt.');
            if (!$db->get_row_safe("SHOW TABLES LIKE 'vynx_support_dispatch'") || !$db->get_row_safe("SHOW TABLES LIKE 'vynx_support_shifts'")) throw new VynxAiFinanceDenied('Không xác minh được ca trực.');
            // VYNX-FEATURE: AI_FINANCE | Khóa cùng hàng dispatch với check-in/out, rồi kiểm tra người trực để không auto duyệt từ trạng thái ca cũ.
            if (!$db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE')) throw new VynxAiFinanceDenied('Không xác minh được ca trực.');
            if (vynx_support_has_active_staff($db, true)) throw new VynxAiFinanceDenied('Nhân sự hỗ trợ đang trong ca. Đề nghị phải chờ người trực duyệt.');
            // VYNX-FEATURE: AI_FINANCE | Tổng hạn mức dùng locking read audit automatic/executed theo đơn và ngày, không dựa vào số model tự báo.
            $orderSpent = array_sum(array_column($db->get_list_safe("SELECT amount FROM vynx_ai_finance_audit WHERE event='executed' AND automatic=1 AND order_key=? FOR UPDATE", [$evidence['order_key']]), 'amount'));
            $dailySpent = array_sum(array_column($db->get_list_safe("SELECT amount FROM vynx_ai_finance_audit WHERE event='executed' AND automatic=1 AND budget_day=? FOR UPDATE", [$budgetDay]), 'amount'));
            $amount = (int)$evidence['amount'];
            if ($amount < 1 || $orderSpent+$amount > min(1000000,(int)$policy['per_order_limit'])
                || $dailySpent+$amount > min(5000000,(int)$policy['daily_limit'])) throw new VynxAiFinanceDenied('Vượt hạn mức AI theo đơn hoặc theo ngày. Cần admin duyệt.');
        }
        $amount = vynx_ai_finance_int((string)$evidence['amount']);
        // VYNX-FEATURE: AI_FINANCE | Hành động/số tiền lấy từ evidence đã xác minh, không lấy từ câu chat của model.
        if (in_array($evidence['action'],['credit','debit'],true)) {
            // [Đổi số dư có ủy quyền] credit tạo delta dương, debit tạo delta âm; số tiền lấy từ evidence đã xác minh.
            // Không nhận số tiền trong câu chat để UPDATE trực tiếp; kiểm dưới 0/tràn số trước khi ghi money và sổ ví.
            $delta = $evidence['action']==='credit' ? $amount : -$amount;
            if ((int)$user['money']+$delta < 0 || (int)$user['money']+$delta > 2147483647) throw new VynxAiFinanceDenied('Số dư không đủ hoặc vượt giới hạn.');
            if (!$db->query_safe('UPDATE users SET money=money+? WHERE id=?', [$delta,(int)$user['id']])) throw new RuntimeException('Cannot apply finance correction');
            vps_checkout_balance_log($db,(int)$user['id'],(int)$user['money'],$delta,'Dieu chinh duoc uy quyen Meow-AI #' . $requestId);
        } elseif ($evidence['action']==='refund') {
            vps_checkout_settle_locked($db,$evidence['source_key'],(int)$user['id'],false,
                ['status'=>'error','msg'=>'Đã hoàn tiền VPS vào ví sau khi xác minh nhà cung cấp từ chối.']);
        } elseif ($evidence['action'] !== 'confirm') throw new VynxAiFinanceDenied('Thao tác không được hỗ trợ.');
        // VYNX-FEATURE: AI_FINANCE | Action confirm chỉ tiêu thụ bằng chứng/ghi executed và audit, tuyệt đối không cộng lại hóa đơn nạp đã chốt.
        // VYNX-FEATURE: AI_FINANCE | Tiêu thụ chứng cứ một lần, chốt executed và audit cùng transaction với thay đổi ví.
        // [Chỉ dùng bằng chứng một lần] Cột consumed_by liên kết evidence với request đã thực hiện.
        // Ghi consumed, trạng thái executed và audit trong cùng transaction với biến động ví để không ghi tiền thiếu dấu vết.
        if (!$db->query_safe('UPDATE vynx_ai_finance_evidence SET consumed_by=? WHERE id=? AND consumed_by IS NULL', [$requestId,$evidence['id']])) throw new RuntimeException('Cannot consume finance evidence');
        if (!$db->query_safe("UPDATE vynx_ai_finance_requests SET status='executed' WHERE id=? AND status='pending'", [$requestId])) throw new RuntimeException('Cannot finish finance request');
        vynx_ai_finance_audit($db,(int)$actor['id'],'executed',$requestId,$evidence,$automatic,$policy,$budgetDay);
        return ['status'=>'success','replayed'=>false];
    });
}

function vynx_ai_finance_view($db, array $actor): array
{
    // VYNX-FEATURE: AI_FINANCE | Kiểm tra lại actor trước đọc; bot chỉ lọc requests của chính nó, không phải mọi tập dữ liệu đều lọc theo creator.
    $actor = vynx_ai_finance_actor($db,$actor);
    $policy = $db->get_row_safe('SELECT read_enabled,auto_enabled,per_order_limit,daily_limit,revision FROM vynx_ai_finance_policy WHERE id=1');
    // VYNX-FEATURE: AI_FINANCE | daily_used là tổng amount audit automatic đã executed, kể cả confirm; không đồng nghĩa tiền mặt đã chi ra.
    $used = (int)$db->get_row_safe("SELECT COALESCE(SUM(amount),0) AS n FROM vynx_ai_finance_audit WHERE event='executed' AND automatic=1 AND budget_day=?", [vynx_ai_finance_day()])['n'];
    $where = $actor['level']==='ai_bot' ? ' AND r.creator_id=?' : '';
    $params = $where ? [(int)$actor['id']] : [];
    return ['policy'=>$policy,'can_manage'=>$actor['level']==='admin','day'=>vynx_ai_finance_day(),'daily_used'=>$used,
        'evidence'=>$db->get_list_safe('SELECT id,source_type,source_key,order_key,action,user_id,amount FROM vynx_ai_finance_evidence WHERE consumed_by IS NULL AND expires_at>? ORDER BY created_at DESC LIMIT 50', [time()]),
        'requests'=>$db->get_list_safe('SELECT r.id,r.status,r.balance_before,r.expires_at,e.order_key,e.action,e.user_id,e.amount FROM vynx_ai_finance_requests r JOIN vynx_ai_finance_evidence e ON e.id=r.evidence_id WHERE 1=1'.$where.' ORDER BY r.created_at DESC,r.id DESC LIMIT 50',$params),
        // VYNX-FEATURE: AI_FINANCE | Chọn trường giao dịch tối thiểu, không trả password/token/nội dung chuyển khoản; phạm vi vẫn là module tài chính quản trị.
        'transactions'=>$db->get_list_safe('SELECT id,user_id,amount,payment_method,create_time FROM invoices ORDER BY id DESC LIMIT 50'),
        'audit'=>$db->get_list_safe('SELECT a.id,a.actor_id,a.event,a.request_id,a.action,a.amount,a.automatic,a.created_at,a.policy_revision,a.per_order_limit,a.daily_limit FROM vynx_ai_finance_audit a LEFT JOIN vynx_ai_finance_requests r ON r.id=a.request_id WHERE 1=1' . ($where ? ' AND (r.creator_id=? OR a.request_id IS NULL)' : '') . ' ORDER BY a.id DESC LIMIT 50',$params)];
}

function vynx_ai_finance_context($db, array $actor): array
{
    if (!vynx_ai_finance_ready($db)) return ['available'=>false];
    try {
        $view = vynx_ai_finance_view($db,$actor);
    } catch (VynxAiFinanceDenied $error) { return ['available'=>false]; }
    // VYNX-FEATURE: AI_FINANCE | Context gửi AI có nguồn/thời điểm/scope, policy và 5 giao dịch mới; câu trả lời chat không phải lệnh đã thực thi.
    return ['available'=>true,'source'=>'Vynx backend / finance_policy_v1','collected_at'=>date(DATE_ATOM),
        'scope'=>'finance_only','auto_enabled'=>(bool)(int)$view['policy']['auto_enabled'],
        'limits'=>['per_order'=>(int)$view['policy']['per_order_limit'],'daily'=>(int)$view['policy']['daily_limit']],
        'daily_used'=>$view['daily_used'],'day'=>$view['day'],'currency'=>'VND',
        'recent_transactions'=>array_slice($view['transactions'],0,5),
        'execution'=>'Only the verified Vynx backend can execute. A chat response never changes money.'];
}

// VYNX-FEATURE: AI_FINANCE | Luồng worker backend dùng nguồn/policy thật, không nhận SQL/số tiền/proof từ model; hàm không tự chặn HTTP bằng PHP_SAPI.
function vynx_ai_finance_tick($db): array
{
    $result = ['queued'=>0,'executed'=>0,'waiting'=>0];
    if (!vynx_ai_finance_ready($db)) return $result;
    $policy = $db->get_row_safe('SELECT auto_enabled,read_enabled FROM vynx_ai_finance_policy WHERE id=1');
    // VYNX-FEATURE: AI_FINANCE | Tự xử lý cần đủ hai cờ, danh tính bot, key và xác minh không có nhân viên trực; source có hàm chưa chứng minh lịch đang bật.
    if (empty($policy['auto_enabled']) || empty($policy['read_enabled'])) return $result;
    $bot = vynx_ai_account_identity($db);
    if (!$bot) return $result;
    vynx_ai_finance_key();
    foreach (['vynx_support_dispatch','vynx_support_shifts'] as $table) {
        if (!$db->get_row_safe("SHOW TABLES LIKE '$table'")) throw new VynxAiFinanceDenied('Không xác minh được ca trực.');
    }
    if (!$db->get_row_safe('SELECT id FROM vynx_support_dispatch WHERE id=1')) throw new VynxAiFinanceDenied('Không xác minh được ca trực.');
    if (vynx_support_has_active_staff($db)) return $result;
    // VYNX-FEATURE: AI_FINANCE | Chọn tối đa 20 checkout review đã cũ; issue còn phải xác minh receipt rejected, không hoàn timeout unknown tự động.
    foreach ($db->get_list_safe("SELECT operation_key,user_id FROM vps_checkout WHERE status='review' AND updated_at<=DATE_SUB(NOW(), INTERVAL 2 MINUTE) ORDER BY updated_at LIMIT 20") as $order) {
        try {
            $db->transaction(static function ($db) use ($order) {
                vynx_ai_finance_engines($db);
                $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE',[(int)$order['user_id']]);
                vynx_ai_finance_issue($db,'vps_rejection',$order['operation_key'],'refund');
            });
        } catch (VynxAiFinanceDenied $error) { ++$result['waiting']; }
    }
    // VYNX-FEATURE: AI_FINANCE | Tối đa 20 evidence còn hạn/chưa dùng; nonce ổn định theo proof giúp worker lặp không lập đề nghị mới tùy ý.
    $proofs = $db->get_list_safe('SELECT id FROM vynx_ai_finance_evidence WHERE consumed_by IS NULL AND expires_at>? ORDER BY COALESCE(last_attempt_at,created_at),id LIMIT 20',[time()]);
    foreach ($proofs as $proof) {
        try {
            $request = vynx_ai_finance_propose($db,$bot,$proof['id'],substr(hash('sha256','finance-worker:'.$proof['id']),0,32));
            if (!$request['replayed']) ++$result['queued'];
            // VYNX-FEATURE: AI_FINANCE | Dù worker truyền confirmed=1 vẫn phải qua toàn bộ kiểm tra decide; không bỏ quyền, ca trực, hạn mức hoặc evidence.
            $approved = vynx_ai_finance_decide($db,$bot,$request['id'],'approve','1');
            if (!$approved['replayed']) ++$result['executed'];
        } catch (VynxAiFinanceDenied $error) { ++$result['waiting']; }
        $db->query_safe('UPDATE vynx_ai_finance_evidence SET last_attempt_at=? WHERE id=?',[date('Y-m-d H:i:s'),$proof['id']]);
    }
    return $result;
}
