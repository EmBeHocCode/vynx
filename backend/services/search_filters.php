<?php
// VYNX-FEATURE: SEARCH_FILTERS | Bộ dựng điều kiện tìm kiếm, khoảng ngày và phân trang dùng chung; không tự kiểm quyền truy cập bảng.

function vynx_search_input(array $input, string $key, int $max = 500): string
{
    // VYNX-FEATURE: SEARCH_FILTERS | Chỉ nhận scalar, trim và cắt theo UTF-8; input mảng không được biến thành chuỗi truy vấn.
    $value = $input[$key] ?? '';
    return is_scalar($value) ? mb_substr(trim((string)$value), 0, $max, 'UTF-8') : '';
}

function vynx_search_like(string $value): string
{
    // VYNX-FEATURE: SEARCH_FILTERS | Escape !, % và _ để tìm literal, rồi bọc % cho phép khớp chuỗi con.
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
}

function vynx_search_text_filter(array &$clauses, array &$params, array $columns, string $value): void
{
    // VYNX-FEATURE: SEARCH_FILTERS | Các cột OR cùng một giá trị bind; tên cột phải do backend allowlist, không được lấy từ GET/POST.
    if ($value === '' || !$columns) return;
    $parts = [];
    foreach ($columns as $column) {
        $parts[] = "$column LIKE ? ESCAPE '!'";
        $params[] = vynx_search_like($value);
    }
    // [Tìm trên nhiều cột] Các cột trong cùng nhóm nối OR, bọc ngoặc để khi ghép AND với user/trạng thái không đổi nghĩa lọc.
    // Ví dụ tìm title hoặc content nhưng vẫn phải cùng user_id ở điều kiện bên ngoài.
    $clauses[] = '(' . implode(' OR ', $parts) . ')';
}

function vynx_search_user_filter(array &$clauses, array &$params, string $userColumn, string $value): void
{
    // VYNX-FEATURE: SEARCH_FILTERS | Tìm username/tên/email qua EXISTS, không JOIN làm nhân số hàng báo cáo; userColumn là SQL tin cậy của caller.
    if ($value === '') return;
    $clauses[] = "EXISTS (SELECT 1 FROM users search_user WHERE search_user.id=$userColumn
        AND (search_user.username LIKE ? ESCAPE '!' OR search_user.name LIKE ? ESCAPE '!' OR search_user.email LIKE ? ESCAPE '!'))";
    array_push($params, vynx_search_like($value), vynx_search_like($value), vynx_search_like($value));
}

function vynx_search_dates(string $range, string $short = '', bool $unix = false, ?DateTimeImmutable $now = null): array
{
    // VYNX-FEATURE: SEARCH_FILTERS | Parse ngày thật theo giờ Việt Nam; range nhập tay ưu tiên hơn preset hôm nay/tuần/tháng.
    // Cận cuối là 23:59:59 inclusive; trả Unix timestamp hay DATETIME tùy định dạng cột cần lọc.
    $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $bounds = [];
    if ($range !== '') {
        $parts = explode(' to ', $range);
        if (count($parts) === 1) $parts[] = $parts[0];
        if (count($parts) !== 2) return [];
        foreach ($parts as $part) {
            $part = trim($part);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $part, $zone);
            if (!$date || $date->format('Y-m-d') !== $part) return [];
            $bounds[] = $date;
        }
        if ($bounds[0] > $bounds[1]) return [];
        $bounds[1] = $bounds[1]->setTime(23, 59, 59);
    } elseif ($short !== '') {
        $today = ($now ?? new DateTimeImmutable('now', $zone))->setTimezone($zone)->setTime(0, 0);
        if ($short === '1') $bounds = [$today, $today->setTime(23, 59, 59)];
        elseif ($short === '2') {
            $start = $today->modify('-' . ((int)$today->format('N') - 1) . ' days');
            $bounds = [$start, $start->modify('+6 days')->setTime(23, 59, 59)];
        } elseif ($short === '3') {
            $bounds = [$today->modify('first day of this month'), $today->modify('last day of this month')->setTime(23, 59, 59)];
        } else return [];
    }
    return array_map(static fn($date) => $unix ? $date->getTimestamp() : $date->format('Y-m-d H:i:s'), $bounds);
}

function vynx_search_date_filter(array &$clauses, array &$params, string $column, string $range = '', string $short = '', bool $unix = false): void
{
    if ($range === '' && $short === '') return;
    $dates = vynx_search_dates($range, $short, $unix);
    if (!$dates) {
        // VYNX-FEATURE: SEARCH_FILTERS | Khoảng ngày sai tạo điều kiện 0=1, không bỏ lọc để vô tình trả toàn bộ dữ liệu.
        // [Bộ lọc ngày sai] Cố ý trả không hàng nào; bỏ điều kiện ngày sẽ dễ lộ/hiện rộng hơn phạm vi người xem muốn lọc.
        $clauses[] = '0=1';
        return;
    }
    $clauses[] = "($column >= ? AND $column <= ?)";
    array_push($params, ...$dates);
}

function vynx_search_paging(array $input, int $total, array $allowed = [5, 10, 20, 50, 100, 500, 1000], int $default = 10): array
{
    // VYNX-FEATURE: SEARCH_FILTERS | Limit lấy từ allowlist, page chặn theo total trước tính offset; caller phải truyền default hợp lệ/dương.
    $requested = vynx_search_input($input, 'limit');
    $limit = ctype_digit($requested) && in_array((int)$requested, $allowed, true) ? (int)$requested : $default;
    $requested = vynx_search_input($input, 'page');
    $page = ctype_digit($requested) ? max(1, (int)$requested) : 1;
    $page = min($page, max(1, (int)ceil(max(0, $total) / $limit)));
    return ['limit'=>$limit, 'page'=>$page, 'offset'=>($page - 1) * $limit];
}

function vynx_search_url(string $path, array $input): string
{
    // VYNX-FEATURE: SEARCH_FILTERS | Giữ bộ lọc scalar và bỏ page để renderer gắn trang mới; caller dùng path nội bộ và escape khi đưa vào HTML.
    $query = [];
    foreach ($input as $key => $value) {
        if ($key !== 'page' && is_scalar($value) && trim((string)$value) !== '') $query[$key] = trim((string)$value);
    }
    return $path . '?' . ($query ? http_build_query($query) . '&' : '');
}
