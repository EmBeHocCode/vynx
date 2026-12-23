<?php
// Trusted inline reporting only. No HTTP, provider, credentials or model authority.
const VYNX_INLINE_FINANCE_MARKER = '[VYNX_FINANCE_VPS_MONTH_V1]';
const VYNX_AGENT_PREFIX = '[VYNX_READ_PLAN_V1]';
const VYNX_INLINE_SQL_SHA256 = 'ae362ec305dcad5cdf087a5c6b3c18c266d6aa58f9ee92e85234b19714421067';

function vynx_inline_mode(string $appRoot): string
{
    $root = realpath($appRoot);
    if ($root === false || basename($root) !== 'VynxCloud') return 'disabled';
    $private = dirname($root) . '/VynxCloud-secrets/admin-inline-read';
    $file = $private . '/config.json';
    foreach ([dirname($root) . '/VynxCloud-secrets', $private, $file] as $path) {
        if (is_link($path) || realpath($path) === false) return 'disabled';
    }
    if (!is_file($file) || filesize($file) > 4096) return 'disabled';
    $data = json_decode((string)file_get_contents($file), true);
    if (!is_array($data) || count($data)!==3 || ($data['enabled']??null)!==true
        || ($data['appRoot']??null)!==$root) return 'disabled';
    // An existing single-account configuration never opts into role access implicitly.
    if (($data['canaryUsername']??null)==='meowadmin') return 'canary';
    // The daily monitor also reads this setting but never loads a chat transport.
    if (($data['accessMode']??null)==='roles') return 'roles';
    return 'disabled';
}

function vynx_inline_enabled(string $appRoot): bool
{
    return vynx_inline_mode($appRoot)!=='disabled';
}

function vynx_inline_agent_enabled(): bool
{
    if (!function_exists('vynx_cpanel_basjoo_request')) return false;
    $mode=vynx_inline_mode(dirname(__DIR__,2));
    return $mode==='roles' || ($mode==='canary' && getenv('VYNX_CPANEL_AGENT_V1')==='1');
}

function vynx_inline_report_allowed(array $actor, ?string $root=null): bool
{
    if (!vynx_admin_can($actor,'ai.chat') || !vynx_admin_can($actor,'finance.view')) return false;
    $mode=vynx_inline_mode($root??dirname(__DIR__,2));
    if ($mode==='canary') return ($actor['username']??null)==='meowadmin';
    return $mode==='roles' && function_exists('vynx_cpanel_basjoo_request')
        && in_array(vynx_admin_role($actor),['admin','sp_admin','staff'],true)
        && vynx_admin_can($actor,'admin.access') && vynx_admin_can($actor,'dashboard.view')
        && vynx_admin_can($actor,'orders.view');
}

function vynx_inline_binding(int $owner): array
{
    return ['owner' => $owner, 'auth_session_id' => (int)($_SESSION['auth_session_id'] ?? 0),
        'session_digest' => session_id() === '' ? '' : hash('sha256', session_id())];
}

function vynx_inline_date($value): ?int
{
    if (!is_string($value)) return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
    return $date && $date->format('Y-m-d H:i:s') === $value ? $date->getTimestamp() : null;
}

function vynx_inline_guard($db, array $binding, string $room, bool $lock = false,
    bool $finance = true, bool $archivedAllowed = false, ?int $now = null, ?string $appRoot = null): array
{
    if (!is_int($binding['owner'] ?? null) || $binding['owner'] <= 0
        || !is_int($binding['auth_session_id'] ?? null) || $binding['auth_session_id'] <= 0
        || !is_string($binding['session_digest'] ?? null)
        || !preg_match('/^[a-f0-9]{64}$/D', $binding['session_digest'])
        || !preg_match('/^[a-f0-9]{32}$/D', $room)) throw new DomainException('Phiên báo cáo không hợp lệ.');
    $suffix = $lock ? ' FOR UPDATE' : '';
    $actor = $db->get_row_safe('SELECT id,username,level,banned FROM users WHERE id=?' . $suffix, [$binding['owner']]);
    if (!$actor || (int)($actor['id']??0)!==$binding['owner'] || !vynx_ai_action_access($actor, 'send', 'POST')
        || ($finance && !vynx_inline_report_allowed($actor,$appRoot))) {
        throw new DomainException('Tài khoản không còn quyền xem báo cáo này.');
    }
    $session = $db->get_row_safe('SELECT session_digest,revoked_at,expires_at,idle_expires_at FROM auth_sessions WHERE id=? AND user_id=?' . $suffix,
        [$binding['auth_session_id'], $binding['owner']]);
    $now = $now ?? time();
    if (!$session || !empty($session['revoked_at']) || !is_string($session['session_digest'] ?? null)
        || !hash_equals($binding['session_digest'], $session['session_digest'])
        || (vynx_inline_date($session['expires_at'] ?? null) ?? 0) <= $now
        || (vynx_inline_date($session['idle_expires_at'] ?? null) ?? 0) <= $now) {
        throw new DomainException('Phiên báo cáo đã hết hạn hoặc bị thu hồi.');
    }
    $conversation = $db->get_row_safe('SELECT id,archived FROM vynx_ai_conversations WHERE id=? AND owner_id=?' . $suffix,
        [$room, $binding['owner']]);
    if (!$conversation || ($conversation['id']??null)!==$room || (!$archivedAllowed && !empty($conversation['archived']))) throw new DomainException('Hội thoại báo cáo không còn khả dụng.');
    return $actor;
}

function vynx_inline_select(string $message, bool $enabled, ?DateTimeImmutable $now = null): ?array
{
    if (!$enabled) return null;
    $text = vynx_ai_readonly_normalize($message);
    if (!preg_match('/\bvps\b/', $text) || !preg_match('/\b(doanh so|doanh thu|sales|revenue|thu nhap|profit|loi nhuan|topup|nap vi)\b/', $text)) return null;
    $clarify = ['month' => null];
    // Whole-message grammar: extra metrics, quoted prompts and multiple periods cannot select SQL.
    $prefix = '(?:(?:cho (?:em|anh|chi|toi)|giup (?:em|anh|chi|toi)|hay|vui long|kiem tra|xem|bao cao|thong ke|check|show|please)\s+)*';
    if (!preg_match('/^' . $prefix . '(?:doanh so|doanh thu|sales|revenue)\s+(?:vps(?: live)?|live vps)\s+(?:(?:trong|cua|for|in)\s+)?(?:(?:thang\s+)?(20\d{2}-(?:0[1-9]|1[0-2]))|thang (nay|truoc)|(this|last) month)[?.!]?$/D', $text, $match)) return $clarify;
    if (!empty($match[1])) return ['month' => $match[1]];
    $now = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->modify('first day of this month');
    $previous = ($match[2] ?? '') === 'truoc' || ($match[3] ?? '') === 'last';
    return ['month' => ($previous ? $now->modify('-1 month') : $now)->format('Y-m')];
}

final class VynxInlineMonthlyDatabase
{
    public function __construct(private $db) {}
    public function get_list_safe($sql, $params = []): array
    {
        if (!is_string($sql) || !hash_equals(VYNX_INLINE_SQL_SHA256, hash('sha256', str_replace("\r\n", "\n", $sql)))
            || count($params) !== 2) throw new RuntimeException('Unexpected monthly query');
        return $this->db->get_list_safe('SET STATEMENT max_statement_time=2 FOR ' . $sql, $params);
    }
}

function vynx_inline_metadata($db): void
{
    $prefix = 'SET STATEMENT max_statement_time=2 FOR ';
    $rows = $db->get_list_safe($prefix . "SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('tbl_invoices','vps_checkout')");
    if (count($rows) > 256) throw new RuntimeException('Unexpected report metadata');
    $found = [];
    foreach ($rows as $row) $found[($row['TABLE_NAME'] ?? '') . '.' . ($row['COLUMN_NAME'] ?? '')] = true;
    foreach (['tbl_invoices'=>['id','user_id','amount','status','created_at'],
        'vps_checkout'=>['invoice_id','user_id','amount','status','operation','request_json','updated_at']] as $table=>$columns) {
        foreach ($columns as $column) if (!isset($found[$table . '.' . $column])) throw new RuntimeException('Missing report column');
    }
    $rows = $db->get_list_safe($prefix . "SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vps_checkout' AND NON_UNIQUE=0 ORDER BY INDEX_NAME,SEQ_IN_INDEX");
    if (count($rows) > 128) throw new RuntimeException('Unexpected report indexes');
    $indexes = [];
    foreach ($rows as $row) {
        if ((string)($row['NON_UNIQUE'] ?? '') !== '0') continue;
        $indexes[(string)($row['INDEX_NAME'] ?? '')][] = [(string)($row['SEQ_IN_INDEX'] ?? ''),$row['COLUMN_NAME'] ?? null];
    }
    foreach ($indexes as $index) if ($index === [['1','invoice_id']]) return;
    throw new RuntimeException('Report requires unique invoice_id');
}

function vynx_inline_reply($db, array $context, ?string $root = null): string
{
    require_once __DIR__ . '/cpanel-insights.php';
    $root ??= dirname(__DIR__, 2);
    if (($context['selection']['month'] ?? null) === null) {
        vynx_cpanel_insights_transaction($db, static fn($view) => vynx_inline_guard($view, $context['binding'], $context['room'], false, true, false, null, $root));
        return VYNX_INLINE_FINANCE_MARKER . "\nChọn tháng cần thống kê giá trị đơn VPS đã thanh toán: tháng này, tháng trước hoặc YYYY-MM. Giá trị đơn hàng không phải lợi nhuận hay tiền ngân hàng thực nhận.";
    }
    $response = vynx_cpanel_insights_read($db, $root, $context['binding'], $context['room'],
        ['period'=>'month','month'=>$context['selection']['month'],'top'=>5]);
    if (($response['available'] ?? false) !== true) return VYNX_INLINE_FINANCE_MARKER . "\nChưa đọc được báo cáo VPS. Không thể kết luận số liệu bằng 0; yêu cầu này không được chuyển sang mô hình AI.";
    $report = $response['report']; $metrics = $report['current']['vps']['all'];
    $money = static fn(int $value): string => number_format($value,0,',','.') . ' đ';
    $text = 'Thống kê VPS ' . $context['selection']['month'] . ': '
        . number_format($metrics['createdOrders']) . ' đơn được tạo; '
        . number_format($metrics['paidOrders']) . ' đơn đã thanh toán; giá trị dòng sản phẩm '
        . $money($metrics['paidOrderLineValueVnd']) . '.';
    $text .= "\nGhi nhận bàn giao trong kỳ: " . number_format($metrics['completedServiceEvents']) . ' lượt.';
    $stock = $report['inventory']['vps'];
    if (($stock['available'] ?? false) === true) {
        $text .= "\nTổng VPS đã mua trong hệ thống: " . number_format($stock['counts']['total'])
            . '; còn hoạt động theo trạng thái và hạn dùng: ' . number_format($stock['counts']['active'])
            . '; đã hết hạn: ' . number_format($stock['counts']['expired']) . '.';
    } else $text .= "\nChưa đọc được tổng dịch vụ đã mua.";
    $top = $report['packageRanking']['products']['vps']['all'][0] ?? null;
    if ($top !== null) {
        $label = $top['packageName'] ?? ('Gói #' . $top['packageId']);
        $text .= "\nGói có số lượng đã thanh toán cao nhất: " . $label . ': ' . number_format($top['paidUnits']) . ' sản phẩm.';
    }
    $text .= "\nSố đơn/giá trị theo đơn dịch vụ được tạo trong kỳ; tổng VPS đọc từ bảng dịch vụ, gồm cả luồng mua trước đây. Không phải lợi nhuận, tiền ngân hàng thực nhận hoặc kết quả đo uptime.";
    $text .= "\nĐọc từ Vynx lúc " . $report['period']['observedAt'] . '.';
    return VYNX_INLINE_FINANCE_MARKER . "\n" . $text;
}

function vynx_inline_has_marker(string $text): bool
{
    return str_contains($text, VYNX_INLINE_FINANCE_MARKER);
}

function vynx_inline_history($db, array $binding, string $room, array $rows): array
{
    if (!array_filter($rows, static fn($row) => vynx_inline_has_marker((string)($row['content'] ?? '')))) return $rows;
    return $db->transaction(static function ($db) use ($binding, $room, $rows): array {
        $actor = vynx_inline_guard($db, $binding, $room, true, false, true);
        $can = vynx_admin_can($actor, 'finance.view');
        $agentAccess = null;
        foreach ($rows as &$row) {
            if (vynx_inline_has_marker((string)($row['content'] ?? ''))) {
                if (str_starts_with($row['content'],VYNX_INLINE_FINANCE_MARKER."\n".VYNX_AGENT_PREFIX)) {
                    require_once __DIR__.'/cpanel-agent.php';
                    $parts=explode("\n",$row['content'],3);
                    $meta=json_decode(substr($parts[1],strlen(VYNX_AGENT_PREFIX)),true,6);
                    $valid=($meta['scope']??null)===vynx_agent_scope(['binding'=>$binding,'room'=>$room]);
                    $agentAccess ??= vynx_agent_eligible($actor);
                    $row['content']=$valid && $agentAccess
                        ? ($parts[2]??'') : '[Nội dung quản trị đã ẩn]';
                    continue;
                }
                $row['content'] = $can ? str_replace(VYNX_INLINE_FINANCE_MARKER . "\n", '', $row['content'])
                    : '[Báo cáo tài chính đã ẩn vì tài khoản không có quyền xem]';
            }
        }
        unset($row);
        return $rows;
    });
}
