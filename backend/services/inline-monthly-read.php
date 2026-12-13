<?php
// Trusted inline reporting only. No HTTP, provider, credentials or model authority.
const VYNX_INLINE_FINANCE_MARKER = '[VYNX_FINANCE_VPS_MONTH_V1]';
const VYNX_INLINE_SQL_SHA256 = 'ae362ec305dcad5cdf087a5c6b3c18c266d6aa58f9ee92e85234b19714421067';

function vynx_inline_enabled(string $appRoot): bool
{
    $root = realpath($appRoot);
    if ($root === false || basename($root) !== 'VynxCloud') return false;
    $private = dirname($root) . '/VynxCloud-secrets/admin-inline-read';
    $file = $private . '/config.json';
    foreach ([dirname($root) . '/VynxCloud-secrets', $private, $file] as $path) {
        if (is_link($path) || realpath($path) === false) return false;
    }
    if (!is_file($file) || filesize($file) > 4096) return false;
    $data = json_decode((string)file_get_contents($file), true);
    return is_array($data) && count($data) === 3 && ($data['enabled'] ?? null) === true
        && ($data['canaryUsername'] ?? null) === 'meowadmin'
        && is_string($data['appRoot'] ?? null) && $data['appRoot'] === $root;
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
    bool $finance = true, bool $archivedAllowed = false, ?int $now = null): array
{
    if (!is_int($binding['owner'] ?? null) || $binding['owner'] <= 0
        || !is_int($binding['auth_session_id'] ?? null) || $binding['auth_session_id'] <= 0
        || !is_string($binding['session_digest'] ?? null)
        || !preg_match('/^[a-f0-9]{64}$/D', $binding['session_digest'])
        || !preg_match('/^[a-f0-9]{32}$/D', $room)) throw new DomainException('Phiên báo cáo không hợp lệ.');
    $suffix = $lock ? ' FOR UPDATE' : '';
    $actor = $db->get_row_safe('SELECT id,username,level,banned FROM users WHERE id=?' . $suffix, [$binding['owner']]);
    if (!$actor || !vynx_ai_action_access($actor, 'send', 'POST')
        || ($finance && (!vynx_admin_can($actor, 'finance.view') || ($actor['username'] ?? '') !== 'meowadmin'))) {
        throw new DomainException('Không còn quyền xem báo cáo tài chính hoặc tài khoản chưa thuộc đợt thử giới hạn.');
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
    if (!$conversation || (!$archivedAllowed && !empty($conversation['archived']))) throw new DomainException('Hội thoại báo cáo không còn khả dụng.');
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

function vynx_inline_reply($db, array $context): string
{
    require_once __DIR__ . '/cpanel-insights.php';
    $root = dirname(__DIR__, 2);
    if (($context['selection']['month'] ?? null) === null) {
        vynx_cpanel_insights_transaction($db, static fn($view) => vynx_inline_guard($view, $context['binding'], $context['room']));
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
        foreach ($rows as &$row) {
            if (vynx_inline_has_marker((string)($row['content'] ?? ''))) {
                $row['content'] = $can ? str_replace(VYNX_INLINE_FINANCE_MARKER . "\n", '', $row['content'])
                    : '[Báo cáo tài chính đã ẩn vì tài khoản không có quyền xem]';
            }
        }
        unset($row);
        return $rows;
    });
}
