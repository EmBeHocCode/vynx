<?php
/*
 * VYNX-FEATURE: MONTHLY_SALES | Số giao dịch và doanh số VPS theo tháng
 * Lưu ý: Doanh số VPS live đã đối chiếu, không phải tiền nạp ví hoặc lợi nhuận.
 */
require_once __DIR__ . '/admin_permissions.php';

function vynx_sales_month($month): array
{
    if (!is_string($month) || !preg_match('/^20\d{2}-(?:0[1-9]|1[0-2])$/D', $month)) {
        throw new InvalidArgumentException('Tháng không hợp lệ.');
    }
    // VYNX-FEATURE: MONTHLY_SALES | Khoảng tháng theo giờ Việt Nam: lấy từ đầu tháng, không gồm đầu tháng kế tiếp.
    $start = new DateTimeImmutable($month . '-01 00:00:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
    return ['month'=>$month, 'label'=>$start->format('m/Y'), 'start'=>$start->format('Y-m-d H:i:s'),
        'end'=>$start->modify('+1 month')->format('Y-m-d H:i:s'), 'days'=>(int)$start->format('t')];
}

// VYNX-FEATURE: MONTHLY_SALES | Số tổng hợp phải là chuỗi/số nguyên không âm trong ngưỡng; dữ liệu sai ném lỗi, không ép bừa thành 0.
function vynx_sales_integer($value): int
{
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^\d{1,16}$/D', (string)$value)
        || (float)$value > 9000000000000000) throw new RuntimeException('Invalid sales aggregate');
    return (int)$value;
}

/* VYNX-FEATURE: MONTHLY_SALES
 * Nhóm giao dịch buy/renew/upgrade theo tháng hoàn tất, chỉ cộng VPS live có hóa đơn/checkout khớp.
 * Tách demo và chưa xác minh; số giao dịch không phải số VPS duy nhất, doanh số không phải lợi nhuận.
 */
function vynx_sales_monthly_report($db, array $actor, $month): array
{
    // VYNX-FEATURE: MONTHLY_SALES | Cần quyền xem tài chính và tháng hợp lệ trước truy vấn; sai quyền/tháng trả unavailable kèm reason.
    if (!vynx_admin_can($actor, 'finance.view')) return ['available'=>false, 'reason'=>'permission'];
    try { $period = vynx_sales_month($month); }
    catch (InvalidArgumentException $error) { return ['available'=>false, 'reason'=>'month']; }

    // VYNX-FEATURE: MONTHLY_SALES | Mốc kỳ lấy checkout.updated_at, fallback invoice.created_at; không dùng ngày nạp ngân hàng hoặc ngày tạo VPS.
    // VYNX-FEATURE: MONTHLY_SALES | SQL tách buy/renew/upgrade live khỏi demo và chưa xác minh, dựa trên hóa đơn/checkout khớp nhau.
    $sql = "SELECT '' AS day, 'sentinel' AS kind, 0 AS total, 0 AS amount
        UNION ALL
        SELECT DATE(COALESCE(c.updated_at,i.created_at)) AS day,
            CASE WHEN c.status='paid' AND c.user_id=i.user_id AND c.amount=i.amount
                AND c.operation IN ('buy','renew','upgrade') THEN
                CASE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(c.request_json),c.request_json,'{}'),'$.provider'))
                    WHEN 'live' THEN c.operation WHEN 'demo' THEN 'demo' ELSE 'unverified' END
                ELSE 'unverified' END AS kind,
            COUNT(*) AS total, SUM(i.amount) AS amount
        FROM tbl_invoices i LEFT JOIN vps_checkout c ON c.invoice_id=i.id
        WHERE i.status='paid' AND COALESCE(c.updated_at,i.created_at)>=?
            AND COALESCE(c.updated_at,i.created_at)<?
        GROUP BY day, kind";
    try {
        $rows = $db->get_list_safe($sql, [$period['start'], $period['end']]);
        if (!is_array($rows) || !$rows || count($rows) > 156) throw new RuntimeException('Missing sales result');
        // VYNX-FEATURE: MONTHLY_SALES | Sentinel phân biệt tháng không có giao dịch với truy vấn lỗi trả mảng rỗng.
        $sentinel = array_shift($rows);
        if (($sentinel['kind'] ?? '') !== 'sentinel' || ($sentinel['day'] ?? null) !== ''
            || vynx_sales_integer($sentinel['total'] ?? null) !== 0
            || vynx_sales_integer($sentinel['amount'] ?? null) !== 0) throw new RuntimeException('Missing sales sentinel');
        $types = array_fill_keys(['buy','renew','upgrade','demo','unverified'], ['count'=>0,'amount'=>0]);
        $daily = [];
        // VYNX-FEATURE: MONTHLY_SALES | Khởi tạo đủ ngày với số 0; không tạo giao dịch giả để biểu đồ có dữ liệu.
        for ($day = 1; $day <= $period['days']; ++$day) $daily[sprintf('%s-%02d', $month, $day)] = ['count'=>0,'amount'=>0];
        $seen = [];
        // VYNX-FEATURE: MONTHLY_SALES | Mỗi cặp ngày/loại chỉ xuất hiện một lần, phải nằm trong tháng/allowlist trước khi cộng tổng và biểu đồ.
        foreach ($rows as $row) {
            $day = $row['day'] ?? ''; $kind = $row['kind'] ?? '';
            if (!isset($daily[$day], $types[$kind]) || isset($seen[$day . ':' . $kind])) throw new RuntimeException('Invalid sales group');
            $seen[$day . ':' . $kind] = true;
            $count = vynx_sales_integer($row['total'] ?? null); $amount = vynx_sales_integer($row['amount'] ?? null);
            if ($count < 1) throw new RuntimeException('Invalid sales count');
            $types[$kind]['count'] += $count; $types[$kind]['amount'] += $amount;
            if (in_array($kind, ['buy','renew','upgrade'], true)) {
                $daily[$day]['count'] += $count; $daily[$day]['amount'] += $amount;
            }
        }
        // VYNX-FEATURE: MONTHLY_SALES | Tổng hiển thị chỉ cộng giao dịch live đã xác minh; không gồm tiền nạp ví và không tính lợi nhuận.
        $count = $amount = 0;
        foreach (['buy','renew','upgrade'] as $kind) { $count += $types[$kind]['count']; $amount += $types[$kind]['amount']; }
        if ($amount > 9000000000000000) throw new RuntimeException('Sales total overflow');
        // VYNX-FEATURE: MONTHLY_SALES | complete chỉ phản ánh không còn nhóm unverified; demo vẫn tách riêng, không cộng vào doanh số live.
        return ['available'=>true, 'period'=>$period, 'count'=>$count, 'amount'=>$amount, 'types'=>$types,
            'daily'=>$daily, 'complete'=>$types['unverified']['count'] === 0, 'scope'=>'verified_live_vps'];
    } catch (Throwable $error) {
        // VYNX-FEATURE: MONTHLY_SALES | Truy vấn/dữ liệu sai trả available=false, không dựng báo cáo 0 đồng khiến hiểu nhầm không phát sinh giao dịch.
        return ['available'=>false, 'reason'=>'query', 'period'=>$period];
    }
}
