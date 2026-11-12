<?php
/*
 * VYNX-FEATURE: ADMIN_HISTORY | Lịch sử giao dịch và hoạt động quản trị
 */
require_once __DIR__ . '/recharge_history.php';

// VYNX-FEATURE: ADMIN_HISTORY | Helper lịch sử nạp toàn hệ thống; trang quản trị bên gọi phải kiểm tra quyền, helper không tự xác thực actor.
function admin_bank_history_load($db, array $input): array
{
    $filters = [];
    foreach (['user_id', 'username', 'content', 'transid', 'method', 'createdate', 'shortByDate'] as $key) {
        $filters[$key] = recharge_history_input($input, $key);
    }
    $where = '1 = 1';
    $params = [];
    // VYNX-FEATURE: ADMIN_HISTORY | User ID sai định dạng ép điều kiện không khớp, không bỏ bộ lọc rồi trả toàn bộ tài khoản.
    if ($filters['user_id'] !== '') {
        if (!ctype_digit($filters['user_id']) || strlen($filters['user_id']) > 10 || (float)$filters['user_id'] > 2147483647 || (int)$filters['user_id'] < 1) {
            $where .= ' AND 1 = 0';
        } else {
            $where .= ' AND i.`user_id` = ?';
            $params[] = (int)$filters['user_id'];
        }
    }
    if ($filters['username'] !== '') {
        $where .= ' AND u.`username` = ?';
        $params[] = $filters['username'];
    }
    // VYNX-FEATURE: ADMIN_HISTORY | Tên cột từ map cố định, giá trị lọc qua tham số SQL; không dùng tên cột do client khai.
    foreach (['content' => 'description', 'transid' => 'trans_id', 'method' => 'payment_method'] as $key => $column) {
        if ($filters[$key] !== '') {
            $where .= " AND i.`$column` LIKE ?";
            $params[] = '%' . $filters[$key] . '%';
        }
    }
    if (!in_array($filters['shortByDate'], ['', '1', '2', '3'], true)) {
        $filters['shortByDate'] = '';
    }
    $dates = recharge_history_dates($filters['createdate']);
    // VYNX-FEATURE: ADMIN_HISTORY | Khoảng ngày hợp lệ được ưu tiên; không có mới dùng preset hôm nay/tuần/tháng theo giờ Việt Nam.
    if (!$dates && $filters['shortByDate'] !== '') {
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $start = $today;
        $end = $today;
        if ($filters['shortByDate'] === '2') {
            $start = $today->modify('monday this week');
            $end = $start->modify('+6 days');
        } elseif ($filters['shortByDate'] === '3') {
            $start = $today->modify('first day of this month');
            $end = $today->modify('last day of this month');
        }
        $dates = [$start, $end->setTime(23, 59, 59)];
    }
    if ($dates) {
        $where .= ' AND i.`create_time` >= ? AND i.`create_time` <= ?';
        $params[] = $dates[0]->getTimestamp();
        $params[] = $dates[1]->getTimestamp();
    }
    $fromSql = "FROM `invoices` i LEFT JOIN `users` u ON u.`id` = i.`user_id` WHERE $where";
    // VYNX-FEATURE: WALLET_HISTORY | Tổng amount ở đây là hóa đơn nạp theo bộ lọc, không phải doanh số VPS hoặc lợi nhuận.
    // Helper hiện fallback về 0 khi không có summary; khác sales_report có sentinel để phân biệt lỗi đọc.
    $summary = $db->get_row_safe("SELECT COUNT(*) AS total, COALESCE(SUM(i.`amount`), 0) AS amount $fromSql", $params);
    $total = (int)($summary['total'] ?? 0);
    $amount = $summary['amount'] ?? 0;
    $limit = (int)recharge_history_input($input, 'limit');
    $limit = in_array($limit, [5, 10, 20, 50, 100], true) ? $limit : 10;
    $page = min(max(1, (int)ceil($total / $limit)), max(1, (int)recharge_history_input($input, 'page')));
    // [Phân trang lịch sử nạp] page bắt đầu từ 1 nhưng OFFSET bắt đầu từ 0; trang 2 bỏ qua limit hàng đầu.
    // Dùng cùng where/params cho đếm, tổng tiền và lấy trang để số tổng khớp bộ lọc người quản trị đang xem.
    $offset = ($page - 1) * $limit;
    // VYNX-FEATURE: ADMIN_HISTORY | Limit thuộc allowlist và page được chặn theo tổng; dữ liệu trang mới nhất theo ID giảm dần, filter giữ trong query phân trang.
    $rows = $db->get_list_safe("SELECT i.*, u.`username` AS customer_username $fromSql ORDER BY i.`id` DESC LIMIT $offset, $limit", $params);
    $query = http_build_query(array_merge($filters, ['limit' => $limit]), '', '&', PHP_QUERY_RFC3986);
    return compact('rows', 'total', 'amount', 'limit', 'page', 'offset', 'filters', 'query');
}
