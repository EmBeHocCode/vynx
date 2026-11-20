<?php
/*
 * VYNX-FEATURE: WALLET_HISTORY | Số dư, lịch sử nạp và biến động ví
 */

// VYNX-FEATURE: WALLET_HISTORY | Chỉ lấy filter scalar và trim, bỏ đầu vào mảng; không phải helper tạo điều kiện SQL tự do.
function recharge_history_input(array $input, string $key): string
{
    return isset($input[$key]) && is_scalar($input[$key]) ? trim((string)$input[$key]) : '';
}

function recharge_history_method_label($value):string
{
    $value=is_scalar($value)?(string)$value:'';
    return ['admin_credit'=>'Quản trị bổ sung','admin_advance'=>'Quản trị tạm ứng'][$value]??$value;
}

function recharge_history_dates(string $range): array
{
    // VYNX-FEATURE: WALLET_HISTORY | Một ngày hoặc khoảng Y-m-d to Y-m-d; xác minh ngày thật và thứ tự, không tự sửa ngày sai thành ngày khác.
    $parts = explode(' to ', $range);
    if (count($parts) === 1) {
        $parts[] = $parts[0];
    }
    if (count($parts) !== 2) {
        return [];
    }
    $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $dates = [];
    foreach ($parts as $part) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($part), $zone);
        if (!$date || $date->format('Y-m-d') !== trim($part)) {
            return [];
        }
        $dates[] = $date;
    }
    return $dates[0] <= $dates[1] ? [$dates[0], $dates[1]->setTime(23, 59, 59)] : [];
}

/* VYNX-FEATURE: WALLET_HISTORY
 * Lọc lịch sử nạp theo tài khoản và loại giao dịch; không lấy lịch sử người khác.
 */
function recharge_history_load($db, int $userId, string $type, array $input): array
{
    // VYNX-FEATURE: WALLET_HISTORY | Chỉ chọn giữa hai bảng cố định cards/invoices và whitelist trường lọc, không nội suy tên bảng từ input.
    $card = $type === 'card';
    $table = $card ? 'cards' : 'invoices';
    $fields = $card ? ['serial' => 'serial', 'pin' => 'pin'] : ['content' => 'description', 'tid' => 'trans_id', 'payment_method' => 'payment_method'];
    // VYNX-FEATURE: WALLET_HISTORY | Mọi truy vấn đếm/lấy trang đều giữ user_id do bên gọi xác thực truyền vào, không lấy lịch sử user khác.
    $where = '`user_id` = ?';
    $params = [$userId];
    $filters = [];
    foreach ($fields as $key => $column) {
        $filters[$key] = recharge_history_input($input, $key);
        if ($filters[$key] !== '') {
            $where .= " AND `$column` LIKE ?";
            $params[] = '%' . $filters[$key] . '%';
        }
    }
    $filters['purchase_date'] = recharge_history_input($input, 'purchase_date');
    $dateFrom = recharge_history_input($input, 'date_from');
    $dateTo = recharge_history_input($input, 'date_to');
    if ($dateFrom !== '' || $dateTo !== '') {
        $filters['purchase_date'] = ($dateFrom ?: $dateTo) . ' to ' . ($dateTo ?: $dateFrom);
    }
    $dates = recharge_history_dates($filters['purchase_date']);
    if ($dates) {
        // VYNX-FEATURE: WALLET_HISTORY | cards lưu DATETIME, invoices lưu Unix timestamp: phải chuyển cùng mốc ngày sang đúng kiểu trước lọc.
        $column = $card ? 'create_date' : 'create_time';
        $where .= " AND `$column` >= ? AND `$column` <= ?";
        // [Hai kiểu ngày trong DB] cards lưu chuỗi ngày giờ, invoices lưu số giây Unix; cùng bộ lọc phải đổi đúng kiểu cột.
        // Không so trực tiếp chuỗi YYYY-MM-DD với timestamp số rồi coi danh sách rỗng là không có giao dịch.
        $params[] = $card ? $dates[0]->format('Y-m-d H:i:s') : $dates[0]->getTimestamp();
        $params[] = $card ? $dates[1]->format('Y-m-d H:i:s') : $dates[1]->getTimestamp();
    }
    // VYNX-FEATURE: WALLET_HISTORY | Ngày không hợp lệ hiện không thêm điều kiện ngày; tổng/page fallback theo helper legacy, không phải báo cáo đã đối soát.
    $count = $db->get_row_safe("SELECT COUNT(*) AS total FROM `$table` WHERE $where", $params);
    $total = (int)($count['total'] ?? 0);
    $limit = (int)recharge_history_input($input, 'limit');
    $limit = in_array($limit, [10, 20, 50], true) ? $limit : 10;
    $page = min(max(1, (int)ceil($total / $limit)), max(1, (int)recharge_history_input($input, 'page')));
    $offset = ($page - 1) * $limit;
    $rows = $db->get_list_safe("SELECT * FROM `$table` WHERE $where ORDER BY `id` DESC LIMIT $offset, $limit", $params);
    return compact('rows', 'total', 'limit', 'page', 'offset', 'filters');
}

// VYNX-FEATURE: WALLET_HISTORY | Chuẩn hóa giờ hiển thị theo Việt Nam; thiếu/sai ngày trả Chưa ghi nhận, không biến thành thời điểm hiện tại.
function recharge_history_time($value, bool $unix = false): string
{
    $value = is_scalar($value) ? trim((string)$value) : '';
    if ($value === '' || $value === '0' || str_starts_with($value, '0000-00-00')) {
        return 'Chưa ghi nhận';
    }
    try {
        $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
        if ($unix) {
            if (!ctype_digit($value)) {
                return 'Chưa ghi nhận';
            }
            $date = (new DateTimeImmutable('@' . $value))->setTimezone($zone);
        } else {
            $date = new DateTimeImmutable($value, $zone);
        }
        return $date->format('H:i:s d/m/Y');
    } catch (Exception $e) {
        return 'Chưa ghi nhận';
    }
}
