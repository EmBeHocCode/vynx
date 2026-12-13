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
    // VYNX-FEATURE: MONTHLY_SALES | Biến tháng khách chọn thành hai mốc để lọc dữ liệu.
    // Ví dụ chọn 2026-11: start là 01/11 lúc 00:00, end là 01/12 lúc 00:00 theo giờ Việt Nam.
    // SQL lấy thời điểm >= start và < end: đủ cả tháng 11, không lấy nhầm giao dịch đầu tháng 12.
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
function vynx_sales_monthly_report($db, array $actor, $month, bool $allProviders = false): array
{
    /* CHỨC NĂNG: THỐNG KÊ SỐ ĐƠN VÀ DOANH SỐ THEO THÁNG
     * $actor là người xem báo cáo; $month là tháng dạng YYYY-MM. Hàm trả số liệu cho dashboard,
     * không tự vẽ biểu đồ. "Số đơn" ở đây đếm giao dịch mua/gia hạn/nâng cấp, không đếm số máy duy nhất.
     * Ví dụ cùng một VPS được mua rồi gia hạn trong tháng thì là hai giao dịch được tính riêng.
     * Doanh số chỉ cộng giao dịch VPS live đối chiếu được với hóa đơn; chưa phải lợi nhuận vì chưa trừ giá vốn.
     */
    // VYNX-FEATURE: MONTHLY_SALES | Cần quyền xem tài chính và tháng hợp lệ trước truy vấn; sai quyền/tháng trả unavailable kèm reason.
    if (!vynx_admin_can($actor, 'finance.view')) return ['available'=>false, 'reason'=>'permission'];
    try { $period = vynx_sales_month($month); }
    catch (InvalidArgumentException $error) { return ['available'=>false, 'reason'=>'month']; }

    // VYNX-FEATURE: MONTHLY_SALES | Bắt đầu từ hóa đơn dịch vụ đã paid, nối checkout bằng invoice_id.
    // LEFT JOIN giữ cả hóa đơn chưa nối được checkout để đưa vào unverified, không lặng lẽ bỏ mất dữ liệu đó.
    // CASE thứ nhất kiểm checkout đã paid, cùng người, cùng tiền và đúng loại buy/renew/upgrade.
    // CASE bên trong đọc provider trong request_json: live giữ loại giao dịch; demo tách riêng; còn lại unverified.
    // Mốc lọc là checkout.updated_at; nếu null thì dùng invoice.created_at bằng COALESCE, không dùng ngày nạp ví.
    // The all-source UI counts matched service transactions, not provider-mode labels.
    // Keep the legacy default for older private read-tool consumers.
    $classification = $allProviders ? 'c.operation' : "CASE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(c.request_json),c.request_json,'{}'),'$.provider'))
                    WHEN 'live' THEN c.operation WHEN 'demo' THEN 'demo' ELSE 'unverified' END";
    $sql = "SELECT '' AS day, 'sentinel' AS kind, 0 AS total, 0 AS amount
        UNION ALL
        SELECT DATE(COALESCE(c.updated_at,i.created_at)) AS day,
            CASE WHEN c.status='paid' AND c.user_id=i.user_id AND c.amount=i.amount
                AND c.operation IN ('buy','renew','upgrade') THEN
                $classification
                ELSE 'unverified' END AS kind,
            COUNT(*) AS total, SUM(i.amount) AS amount
        FROM tbl_invoices i LEFT JOIN vps_checkout c ON c.invoice_id=i.id
        WHERE i.status='paid' AND COALESCE(c.updated_at,i.created_at)>=?
            AND COALESCE(c.updated_at,i.created_at)<?
        GROUP BY day, kind";
    try {
        $rows = $db->get_list_safe($sql, [$period['start'], $period['end']]);
        if (!is_array($rows) || !$rows || count($rows) > 156) throw new RuntimeException('Missing sales result');
        // VYNX-FEATURE: MONTHLY_SALES | Câu SELECT đầu SQL cố ý tạo một dòng đánh dấu tên sentinel.
        // Nó không phải đơn hàng thật và array_shift sẽ lấy nó ra khỏi danh sách trước khi cộng số liệu.
        // Có dòng này mà không có đơn nào phía sau: tháng thực sự không phát sinh đơn theo truy vấn.
        // Không có dòng này: không tin kết quả đọc, báo chưa lấy được dữ liệu thay vì dựng doanh số 0đ.
        $sentinel = array_shift($rows);
        if (($sentinel['kind'] ?? '') !== 'sentinel' || ($sentinel['day'] ?? null) !== ''
            || vynx_sales_integer($sentinel['total'] ?? null) !== 0
            || vynx_sales_integer($sentinel['amount'] ?? null) !== 0) throw new RuntimeException('Missing sales sentinel');
        $types = array_fill_keys(['buy','renew','upgrade','demo','unverified'], ['count'=>0,'amount'=>0]);
        $daily = [];
        // VYNX-FEATURE: MONTHLY_SALES | Chuẩn bị sẵn mọi ngày trong tháng với count=0, amount=0.
        // Khi gặp giao dịch mới cộng vào ngày tương ứng. Ngày không bán được gì vẫn có điểm 0 trên biểu đồ;
        // chỉ tạo mảng trong bộ nhớ để hiển thị, hoàn toàn không INSERT đơn giả vào database.
        for ($day = 1; $day <= $period['days']; ++$day) $daily[sprintf('%s-%02d', $month, $day)] = ['count'=>0,'amount'=>0];
        $seen = [];
        // VYNX-FEATURE: MONTHLY_SALES | SQL đã gộp thành một dòng cho mỗi cặp ngày/loại giao dịch.
        // $seen nhớ cặp đã gặp để không cộng hai lần nếu dữ liệu trả về bất thường; ngày/loại lạ cũng bị từ chối.
        // $types nhận tất cả nhóm, nhưng $daily chỉ cộng buy/renew/upgrade live, không trộn demo/chưa xác minh.
        foreach ($rows as $row) {
            $day = $row['day'] ?? ''; $kind = $row['kind'] ?? '';
            if (!isset($daily[$day], $types[$kind]) || ($allProviders && $kind === 'demo') || isset($seen[$day . ':' . $kind])) throw new RuntimeException('Invalid sales group');
            $seen[$day . ':' . $kind] = true;
            $count = vynx_sales_integer($row['total'] ?? null); $amount = vynx_sales_integer($row['amount'] ?? null);
            if ($count < 1) throw new RuntimeException('Invalid sales count');
            $types[$kind]['count'] += $count; $types[$kind]['amount'] += $amount;
            if (in_array($kind, ['buy','renew','upgrade'], true)) {
                $daily[$day]['count'] += $count; $daily[$day]['amount'] += $amount;
            }
        }
        // VYNX-FEATURE: MONTHLY_SALES | Tính con số tổng ở đầu dashboard bằng cách cộng lại ba loại giao dịch live.
        // Tiền nạp ví nằm ở bảng invoices, không phải tbl_invoices đang đọc, nên không tính nạp tiền là bán dịch vụ.
        // Không lấy tổng này đặt tên lợi nhuận: code chưa có phép trừ chi phí/giá vốn ở đây.
        $count = $amount = 0;
        foreach (['buy','renew','upgrade'] as $kind) { $count += $types[$kind]['count']; $amount += $types[$kind]['amount']; }
        if ($amount > 9000000000000000) throw new RuntimeException('Sales total overflow');
        // VYNX-FEATURE: MONTHLY_SALES | available=true nghĩa là đọc và kiểm dữ liệu được, kể cả khi tổng bằng 0.
        // complete=false báo còn giao dịch chưa xác minh; không có nghĩa truy vấn thất bại. Demo vẫn tách riêng
        // và không làm tăng doanh số live, dù complete có thể là true khi chỉ có dữ liệu demo.
        return ['available'=>true, 'period'=>$period, 'count'=>$count, 'amount'=>$amount, 'types'=>$types,
            'daily'=>$daily, 'complete'=>$types['unverified']['count'] === 0,
            'scope'=>$allProviders ? 'verified_all_vps_transactions' : 'verified_live_vps'];
    } catch (Throwable $error) {
        // VYNX-FEATURE: MONTHLY_SALES | Truy vấn/dữ liệu sai trả available=false, không dựng báo cáo 0 đồng khiến hiểu nhầm không phát sinh giao dịch.
        return ['available'=>false, 'reason'=>'query', 'period'=>$period];
    }
}
