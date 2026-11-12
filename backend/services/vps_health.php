<?php
/*
 * VYNX-FEATURE: VPS_HEALTH | Phân loại tình trạng dịch vụ VPS
 * Lưu ý: Phân loại trạng thái/hạn dùng trong DB, không đo CPU/RAM của VPS.
 */
require_once __DIR__ . '/admin_permissions.php';

function vynx_vps_health_filters(int $now): array
{
    // VYNX-FEATURE: VPS_HEALTH | Phân loại theo provider/trạng thái/hạn trong database; expiring là tập con của active.
    $open = "provider='live' AND COALESCE(status,'') NOT IN ('terminated','deleted','cancelled')";
    return [
        'active' => ['label'=>'Đang hoạt động', 'sql'=>"provider='live' AND status='active' AND end_date>?", 'params'=>[$now]],
        'expiring' => ['label'=>'Sắp hết hạn trong 7 ngày', 'sql'=>"provider='live' AND status='active' AND end_date>? AND end_date<=?", 'params'=>[$now,$now + 7 * 86400]],
        'expired' => ['label'=>'Đã hết hạn', 'sql'=>"provider='live' AND status IN ('active','expired','suspended','pending') AND end_date>0 AND end_date<=?", 'params'=>[$now]],
        'attention' => ['label'=>'Cần chú ý', 'sql'=>"$open AND (COALESCE(end_date,0)<=0 OR COALESCE(status,'') NOT IN ('active','expired','suspended','pending') OR (status IN ('suspended','pending','expired') AND end_date>?))", 'params'=>[$now]],
    ];
}

// VYNX-FEATURE: VPS_HEALTH | Bộ lọc lấy từ map cố định; tên lạ/không phải chuỗi trả null, không ghép điều kiện SQL tùy ý của client.
function vynx_vps_health_filter($value, int $now): ?array
{
    if (!is_string($value)) return null;
    return vynx_vps_health_filters($now)[$value] ?? null;
}

/* VYNX-FEATURE: VPS_HEALTH
 * Tổng hợp active/sắp hết hạn/hết hạn/cần chú ý từ DB, tách demo và dữ liệu chưa xác minh.
 */
function vynx_vps_health_report($db, array $actor, ?int $now = null): array
{
    /* CHỨC NĂNG: DASHBOARD TÌNH TRẠNG DỊCH VỤ VPS
     * Đọc tbl_cloudvps theo trạng thái/hạn dùng, không kết nối vào máy khách để đo CPU hay RAM.
     * Các nhóm giúp quản trị biết dịch vụ đang dùng, hết hạn, cần chú ý; demo được tách riêng.
     * Sắp hết hạn là một phần của đang hoạt động, nên không cộng hai số này để tính tổng máy.
     * Cùng bộ lọc được dùng để đi từ ô thống kê sang danh sách tương ứng, tránh hai cách đếm khác nhau.
     * Trả available=false khi không đủ quyền hoặc dữ liệu lỗi; không khẳng định hệ thống có 0 VPS.
     */
    // VYNX-FEATURE: VPS_HEALTH | Báo cáo trạng thái cần dashboard.view và mốc thời gian dương; không yêu cầu quyền sửa dịch vụ để chỉ đọc.
    if (!vynx_admin_can($actor, 'dashboard.view')) return ['available'=>false,'reason'=>'permission'];
    $now ??= time();
    if ($now <= 0) return ['available'=>false,'reason'=>'clock'];
    // VYNX-FEATURE: VPS_HEALTH | Đếm riêng demo, chưa xác minh và dịch vụ đã đóng; không trộn tất cả vào số máy đang hoạt động.
    $columns = ["COUNT(*) AS total", "COUNT(CASE WHEN provider='demo' THEN 1 END) AS demo",
        "COUNT(CASE WHEN provider IS NULL OR provider NOT IN ('live','demo') THEN 1 END) AS unverified",
        "COUNT(CASE WHEN provider='live' AND status IN ('terminated','deleted','cancelled') THEN 1 END) AS closed"];
    $params = [];
    // VYNX-FEATURE: VPS_HEALTH | Tạo COUNT CASE từ điều kiện nội bộ dùng chung với bộ lọc danh sách, truyền mốc thời gian bằng tham số.
    foreach (vynx_vps_health_filters($now) as $key => $filter) {
        $columns[] = "COUNT(CASE WHEN " . $filter['sql'] . " THEN 1 END) AS `$key`";
        array_push($params, ...$filter['params']);
    }
    try {
        // VYNX-FEATURE: VPS_HEALTH | COUNT hợp lệ luôn trả một hàng, kể cả bảng rỗng; lỗi truy vấn không được giả thành 0.
        $rows = $db->get_list_safe('SELECT ' . implode(', ', $columns) . ' FROM tbl_cloudvps', $params);
        if (!is_array($rows) || count($rows) !== 1 || !is_array($rows[0])) throw new RuntimeException('Invalid health result');
        $counts = [];
        foreach (['total','demo','unverified','closed','active','expiring','expired','attention'] as $key) {
            $value = $rows[0][$key] ?? null;
            if ((!is_int($value) && !is_string($value)) || !preg_match('/^\d{1,15}$/D', (string)$value)) throw new RuntimeException('Invalid health count');
            $counts[$key] = (int)$value;
        }
        // VYNX-FEATURE: VPS_HEALTH | Đối chiếu tổng các nhóm không trùng và quan hệ expiring≤active trước khi báo dashboard có dữ liệu.
        // [Số tổng không được đếm trùng] expiring nằm trong active nên không cộng expiring thêm vào tổng.
        // Tổng không khớp các nhóm là dấu hiệu dữ liệu/phân loại cần kiểm tra, không tiếp tục hiện số như đã xác minh.
        if ($counts['expiring'] > $counts['active'] || $counts['total'] !== $counts['demo'] + $counts['unverified'] + $counts['closed'] + $counts['active'] + $counts['expired'] + $counts['attention']) throw new RuntimeException('Inconsistent health counts');
        return ['available'=>true,'at'=>$now,'counts'=>$counts];
    } catch (Throwable $error) {
        // VYNX-FEATURE: VPS_HEALTH | Sai truy vấn/số đếm hoặc tổng nhóm không nhất quán thì unavailable, không chứng nhận hệ thống có 0 VPS.
        return ['available'=>false,'reason'=>'query'];
    }
}
