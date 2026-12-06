<?php
/*
 * VYNX-FEATURE: VPS_CATALOG | Danh mục và báo giá VPS
 * VYNX-FEATURE: AI_SUPPORT_CHAT | AI hỗ trợ khách và giới hạn dữ liệu
 * VYNX-FEATURE: AI_PHP_DIRECT | Đọc dữ liệu trực tiếp có giới hạn ở PHP
 * Lưu ý: Câu PHP trực tiếp không qua model; sửa prompt bot không đổi chúng.
 */
require_once __DIR__ . '/admin_permissions.php';

function vynx_ai_readonly_normalize(string $text): string
{
    // VYNX-FEATURE: AI_PHP_DIRECT | Chuẩn hóa chữ thường/không dấu để khớp mẫu ý định; không phải cơ chế hiểu mọi cách diễn đạt/viết tắt.
    $text = mb_strtolower($text, 'UTF-8');
    $groups = ['a'=>'àáạảãâầấậẩẫăằắặẳẵ', 'e'=>'èéẹẻẽêềếệểễ', 'i'=>'ìíịỉĩ', 'o'=>'òóọỏõôồốộổỗơờớợởỡ', 'u'=>'ùúụủũưừứựửữ', 'y'=>'ỳýỵỷỹ', 'd'=>'đ'];
    foreach ($groups as $plain => $chars) {
        foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $char) $text = str_replace($char, $plain, $text);
    }
    return trim(preg_replace('/\s+/u', ' ', $text));
}

function vynx_ai_readonly_url(string $path): string
{
    return function_exists('vynx_url') ? vynx_url($path) : $path;
}

/* VYNX-FEATURE: AI_PHP_DIRECT
 * Trả hướng dẫn điều hướng bằng PHP từ danh sách route cố định; không qua Gemini/Groq.
 */
function vynx_ai_readonly_navigation(string $message): ?string
{
    $text = vynx_ai_readonly_normalize($message);
    if (!preg_match('/\b(o dau|vao dau|muc nao|duong dan|link|(?:(?:cach|huong dan)\s+|lam sao (?:de )?)(?:mo|gui|tao|xem|doi|nap|mua))\b/', $text)) return null;
    $destinations = [
        ['pattern'=>'/\b(ticket|phieu ho tro|ho tro ky thuat)\b/', 'label'=>'Hỗ trợ kỹ thuật', 'path'=>'/customer/ticket', 'login'=>true],
        ['pattern'=>'/\b(hoa don|invoice)\b/', 'label'=>'Hóa đơn dịch vụ', 'path'=>'/customer/invoice', 'login'=>true],
        ['pattern'=>'/\b(vps da mua|danh sach vps|quan ly vps)\b/', 'label'=>'Cloud VPS đã mua', 'path'=>'/customer/history/vps', 'login'=>true],
        ['pattern'=>'/\b(?:mua|dat|chon) (?:goi )?vps\b/', 'label'=>'Danh mục Cloud VPS', 'path'=>'/home?tab=vps', 'login'=>true],
        ['pattern'=>'/\b(bien dong so du|lich su (?:nap|vi)|lich su giao dich)\b/', 'label'=>'Biến động số dư', 'path'=>'/customer/balance', 'login'=>true],
        ['pattern'=>'/\b(bao mat|mat khau)\b/', 'label'=>'Thiết lập bảo mật', 'path'=>'/customer/security', 'login'=>true],
        ['pattern'=>'/\b(nap tien|nap ngan hang)\b/', 'label'=>'Nạp ngân hàng', 'path'=>'/deposit', 'login'=>true],
        ['pattern'=>'/\b(hoan tien|refund)\b/', 'label'=>'Chính sách thanh toán và hoàn tiền', 'path'=>'/policies/payment-refund', 'login'=>false],
    ];
    $matched = array_values(array_filter($destinations, static fn($row) => preg_match($row['pattern'], $text)));
    // VYNX-FEATURE: AI_PHP_DIRECT | Chỉ trả route khi đúng một nhóm khớp; câu nhiều mục để luồng khác xử lý thay vì chọn nhầm link.
    if (count($matched) !== 1) return null;
    $destination = $matched[0];
    return ($destination['login'] ? 'Mình đăng nhập tài khoản của mình, rồi mở ' : 'Mình xem ') . $destination['label'] . ': ' . vynx_ai_readonly_url($destination['path']) . '.';
}

// VYNX-FEATURE: VPS_CATALOG | Dùng adapter giá và markup tháng như checkout, bỏ gói ẩn; live cần cache khớp và còn mới.
// Khác facade staging chỉ đọc cache, adapter tại đây có thể gọi provider/cập nhật cache theo triển khai vps_api.
function vynx_ai_readonly_catalog($db): array
{
    require_once __DIR__ . '/vps_api.php';
    $api = new TdhostAPI();
    $demo = $api->isDemo();
    $result = $api->getProducts('vps');
    if (($result['error'] ?? 1) != 0 || !is_array($result['data'] ?? null)) throw new RuntimeException('Catalog unavailable');
    $observedAt = time();
    if (!$demo) {
        $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 2));
        $cache = $root . '/upload/cache_vps_plans.json';
        $observedAt = vynx_ai_readonly_catalog_timestamp($result['data'], $cache);
    }
    $margin = $db->site('vps_profit_margin_percent') ?: 0;
    $hidden = [];
    foreach ($db->get_list_safe('SELECT product_id,status FROM tbl_cloudvps_packages') as $row) {
        if ((int)$row['status'] !== 1) $hidden[(int)$row['product_id']] = true;
    }
    return vynx_ai_readonly_catalog_rows($result['data'], $margin, $hidden, $observedAt, $demo ? 'demo' : 'live');
}

/* VYNX-FEATURE: VPS_CATALOG
 * Chỉ chấp nhận cache đủ mới và khớp dữ liệu; snapshot cũ không dùng để chốt giá hiện hành.
 */
function vynx_ai_readonly_catalog_timestamp(array $data, string $cache): int
{
    clearstatcache(true, $cache);
    $observedAt = is_file($cache) ? (int)filemtime($cache) : 0;
    if ($observedAt > time() || $observedAt < time() - 300 || filesize($cache) > 1048576) throw new RuntimeException('Catalog is stale');
    $cached = json_decode((string)file_get_contents($cache), true);
    if (!is_array($cached) || $cached !== $data) throw new RuntimeException('Catalog changed');
    return $observedAt;
}

function vynx_ai_readonly_catalog_rows(array $rows, $margin, array $hidden, int $observedAt, string $mode): array
{
    // VYNX-FEATURE: VPS_CATALOG | Kiểm ID, giá dương, markup hữu hạn và tài nguyên hợp lệ; làm tròn giá lên, tối đa 100 gói.
    // Chỉ trả tên/cấu hình/giá tối thiểu, không mang nguyên payload provider vào hội thoại.
    if (!is_numeric($margin) || !is_finite((float)$margin) || (float)$margin <= -100 || (float)$margin > 1000) throw new RuntimeException('Invalid markup');
    $plans = [];
    foreach ($rows as $plan) {
        $id = filter_var($plan['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $base = $plan['pricing']['monthly']['amount'] ?? null;
        if (!$id || isset($hidden[$id]) || !is_numeric($base) || !is_finite((float)$base) || (float)$base <= 0) continue;
        $price = ceil((float)$base + ((float)$base * (float)$margin / 100));
        $cpu = $plan['cpu'] ?? null; $ram = $plan['ram'] ?? null; $disk = $plan['disk'] ?? null;
        if ($price > 2147483647 || !is_numeric($cpu) || !is_numeric($ram) || !is_numeric($disk) || !is_finite((float)$cpu) || !is_finite((float)$ram) || !is_finite((float)$disk) || $cpu <= 0 || $cpu > 256 || $ram <= 0 || $ram > 4096 || $disk <= 0 || $disk > 1000000) continue;
        $name = trim(preg_replace('/[\x00-\x1f\x7f]/u', '', strip_tags((string)($plan['name'] ?? ''))));
        if ($name === '' || !mb_check_encoding($name, 'UTF-8')) continue;
        $plans[] = ['id'=>$id, 'name'=>mb_substr($name, 0, 60, 'UTF-8'), 'cpu'=>(float)$cpu, 'ram'=>(float)$ram, 'disk'=>(float)$disk, 'price'=>(int)$price];
        if (count($plans) >= 100) break;
    }
    return ['mode'=>$mode, 'observed_at'=>$observedAt, 'plans'=>$plans];
}

function vynx_ai_readonly_budget(string $text): ?int
{
    // VYNX-FEATURE: AI_PHP_DIRECT | Quy đổi k/nghìn/triệu và VND theo mẫu cố định; nhiều mức tiền được kiểm riêng trong quote.
    preg_match_all('/\b(\d+(?:[.,]\d+)*)\s*(trieu|tr|nghin|ngan|k|vnd|dong|d)(?![a-z])/', $text, $matches, PREG_SET_ORDER);
    if (!$matches) return null;
    $match = end($matches);
    $unit = $match[2];
    $number = in_array($unit, ['trieu','tr','k','nghin','ngan'], true) ? (float)str_replace(',', '.', $match[1]) : (float)str_replace(['.', ','], '', $match[1]);
    $amount = $number * (in_array($unit, ['trieu','tr'], true) ? 1000000 : (in_array($unit, ['k','nghin','ngan'], true) ? 1000 : 1));
    return is_finite($amount) && $amount > 0 && $amount <= 2147483647 ? (int)floor($amount) : null;
}

/* VYNX-FEATURE: AI_PHP_DIRECT
 * Lọc gói theo ngân sách/thông số rồi tạo câu PHP; phân biệt danh mục demo và giá live đủ mới.
 */
function vynx_ai_readonly_quote(string $message, array $snapshot): string
{
    $text = vynx_ai_readonly_normalize($message);
    if (($snapshot['mode'] ?? '') === 'demo') {
        // VYNX-FEATURE: AI_PHP_DIRECT | Demo chỉ tư vấn cấu hình tham khảo, không dùng giá mô phỏng chốt VPS thật hay hứa SSH/RDP.
        $notice = 'Danh mục VPS hiện đang ở chế độ mô phỏng, chưa phải dịch vụ SSH/RDP thật. Em không dùng giá mô phỏng để chốt một gói VPS thật cho mình.';
        if (!preg_match('/\b(tu van|de xuat|phu hop|can|chay|dung)\b/', $text)) return $notice;
        if (!preg_match('/\b(website|wordpress|web|ung dung|database|game|bot|luu tru)\b/', $text)) return $notice . ' Để tư vấn cấu hình tham khảo, mình dự định dùng VPS cho công việc gì?';
        if (preg_match('/\b(luot|nguoi|truy cap|dong thoi|cao diem)\b/', $text)) return $notice . ' Cấu hình tham khảo cần đánh giá theo ứng dụng và tải đã nêu, không thể suy ra khả năng đáp ứng hoặc quyền lợi gói chỉ từ ngân sách.';
        return $notice . ' Mình vẫn có thể trao đổi cấu hình tham khảo: mức truy cập đồng thời lúc cao điểm dự kiến khoảng bao nhiêu?';
    }
    if (($snapshot['mode'] ?? '') !== 'live' || !is_int($snapshot['observed_at'] ?? null) || $snapshot['observed_at'] > time() || $snapshot['observed_at'] < time()-300) return 'Em chưa lấy được bảng giá VPS đủ mới để báo chính xác. Mình chưa nên chốt giá từ thông tin cũ.';
    if (preg_match('/(?:\/\s*|\b(?:moi|hang|theo|chu ky)\s+)(?:nam|year)\b|\b(?:\d+\s*(?:nam|years?)|hang quy|(?:[2-9]|[1-9]\d+)\s*thang)\b/', $text)) return 'Em đang có dữ liệu giá chu kỳ một tháng; chưa có báo giá đã xác minh cho chu kỳ mình hỏi. Mình cần đối chiếu chu kỳ đó trên trang đặt VPS trước khi chốt.';
    if (preg_match('/(?:\$|\busd\b|\beur\b)/', $text)) return 'Bảng giá hiện tại dùng VND. Mình cho em ngân sách bằng VND để đối chiếu, em không tự quy đổi tỷ giá nhé.';
    preg_match_all('/\b\d+(?:[.,]\d+)*\s*(?:trieu|tr|nghin|ngan|k|vnd|dong|d)(?![a-z])/', $text, $money);
    $budgets = array_unique(array_map('vynx_ai_readonly_budget', $money[0]));
    if (count($budgets) > 1) return 'Mình đang nhắc tới nhiều mức tiền. Ngân sách tối đa mỗi tháng dành riêng cho VPS là bao nhiêu để em lọc đúng gói?';
    $budget = vynx_ai_readonly_budget($text);
    // VYNX-FEATURE: AI_PHP_DIRECT | Chỉ lọc giá tháng bằng VND; nhiều ngân sách, chu kỳ khác hoặc thiếu đơn vị cần làm rõ trước.
    if ($money[0] && $budget === null) return 'Em chưa xác định được ngân sách hợp lệ từ số tiền đó. Mình cho em mức tối đa theo VND mỗi tháng nhé.';
    $candidates = array_values(array_filter($snapshot['plans'] ?? [], static fn($plan) => $budget === null || $plan['price'] <= $budget));
    $requirements = ['cpu'=>null, 'ram'=>null, 'disk'=>null];
    // VYNX-FEATURE: AI_PHP_DIRECT | Đọc yêu cầu tài nguyên ở hai thứ tự tên/số, đổi MB/TB về GB và lấy mức lớn nhất đã nêu.
    foreach (array_keys($requirements) as $field) {
        $label = $field === 'cpu' ? '(?:vcpu|cores?|cpu)' : ($field === 'ram' ? 'ram' : '(?:ssd|disk|o cung|nvme|hdd)');
        $unit = $field === 'cpu' ? '' : '(?:gb|mb|tb)';
        $pattern = '/\b' . $label . '\s*(\d+(?:[.,]\d+)?)\s*(' . $unit . ')\b|\b(\d+(?:[.,]\d+)?)\s*(' . $unit . ')\s*' . $label . '\b/';
        if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $value = (float)str_replace(',', '.', $match[1] !== '' ? $match[1] : ($match[3] ?? '0'));
                $sizeUnit = $match[1] !== '' ? $match[2] : ($match[4] ?? '');
                if ($sizeUnit === 'mb') $value /= 1024;
                if ($sizeUnit === 'tb') $value *= 1024;
                $requirements[$field] = max($requirements[$field] ?? 0, $value);
            }
        }
        if (preg_match('/\b' . $label . '\b/', $text) && $requirements[$field] === null) return 'Em chưa đối chiếu được yêu cầu tài nguyên đó. Mình ghi rõ số vCPU, RAM và dung lượng ổ theo GB để em lọc đúng gói nhé.';
    }
    ['cpu'=>$cpu, 'ram'=>$ram, 'disk'=>$disk] = $requirements;
    $candidates = array_values(array_filter($candidates, static fn($plan) => ($cpu === null || $plan['cpu'] >= $cpu) && ($ram === null || $plan['ram'] >= $ram) && ($disk === null || $plan['disk'] >= $disk)));
    // [Chọn gói tư vấn] Đã lọc cả ngân sách lẫn ngưỡng CPU/RAM/disk mới xếp giá tăng dần, bằng giá thì theo ID.
    // Lấy hai gói rẻ nhất phù hợp thông số, không suy rằng gói chắc chịu được lưu lượng chưa đo thực tế.
    usort($candidates, static fn($a, $b) => $a['price'] <=> $b['price'] ?: $a['id'] <=> $b['id']);
    // VYNX-FEATURE: AI_PHP_DIRECT | Chọn tối đa hai gói rẻ nhất thỏa ngưỡng; khớp thông số không chứng minh chịu được tải thực tế.
    if (!$candidates) return 'Trong danh mục vừa kiểm tra, em chưa thấy gói đáp ứng đồng thời ngân sách và cấu hình mình đã nêu. Em chưa tính thêm tài nguyên, coupon hoặc phí khác để tránh báo sai.';
    $lines = [];
    foreach (array_slice($candidates, 0, 2) as $plan) $lines[] = $plan['name'] . ' (' . $plan['cpu'] . ' vCPU, RAM ' . $plan['ram'] . ' GB, ổ ' . $plan['disk'] . ' GB): ' . number_format($plan['price'], 0, ',', '.') . ' VND/tháng';
    $workload = preg_match('/\b(website|wordpress|web|ung dung|database|game|bot|luu tru)\b/', $text);
    $next = !$workload ? ' Mình dự định dùng VPS cho công việc gì?' : (preg_match('/\b(luot|nguoi|truy cap|dong thoi)\b/', $text) ? ' Đây mới là đối chiếu ngân sách/thông số, chưa xác minh đáp ứng tải thực tế.' : ' Mức tải cao điểm dự kiến khoảng bao nhiêu?');
    return 'Các gói khớp ngân sách/thông số đã nêu: ' . implode('; ', $lines) . '. Giá cơ bản một tháng, chưa gồm tùy chọn thêm; chưa xác minh hệ điều hành, vị trí hoặc loại ổ.' . $next;
}

/* VYNX-FEATURE: AI_PHP_DIRECT
 * Báo cáo hẹp sau kiểm tra quyền: hóa đơn tạo hôm nay đang paid và checkout review.
 * Không thay cho doanh số tháng hoặc tính lợi nhuận; lỗi đọc không mặc định là 0.
 */
function vynx_ai_readonly_report($db, array $user, string $message): string
{
    $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?', [(int)($user['id'] ?? 0)]);
    if (!$actor || !vynx_admin_can($actor, 'dashboard.view')) return 'Em không có quyền cung cấp báo cáo quản trị trong cuộc chat này.';
    $text = vynx_ai_readonly_normalize($message);
    if (preg_match('/\b(loi nhuan|gia von|margin|lai lo)\b/', $text)) return 'Em chưa có dữ liệu giá vốn và chi phí đã đối soát để tính lợi nhuận. Tổng tiền hóa đơn không thể thay cho lợi nhuận.';
    if (preg_match('/\b(hom qua|tuan|thang|nam|tu ngay|den ngay|ngay \d|\d+ ngay)\b|\d{1,4}[\/-]\d{1,2}/', $text)) return 'Báo cáo đọc hiện tại chỉ có hóa đơn hôm nay và hàng chờ đang mở. Em chưa có báo cáo đúng khoảng thời gian mình yêu cầu, nên không dùng số hôm nay để thay thế.';
    if (preg_match('/\b(nguoi dung|khach hang|so du|tien nap|ticket|hosting|ten mien|coupon|ton kho|cpu|ram|top|tung|chi tiet)\b/', $text)) return 'Báo cáo đọc hiện tại chỉ hỗ trợ tổng hóa đơn dịch vụ hôm nay và hàng chờ đối soát VPS. Em chưa có báo cáo đã xác minh cho dữ liệu mình vừa hỏi.';
    $finance = (bool)preg_match('/\b(doanh thu|hoa don)\b/', $text);
    $queue = (bool)preg_match('/\b(hang cho|doi soat|review)\b/', $text);
    if (!$finance && !$queue) $finance = $queue = true;
    $day = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    // VYNX-FEATURE: AI_PHP_DIRECT | Cửa sổ hôm nay theo giờ Việt Nam, đầu ngày inclusive và đầu ngày kế tiếp exclusive.
    // Báo cáo này tính invoice created_at đang paid, khác báo cáo doanh số tháng đã đối chiếu trong sales_report.
    $start = $day . ' 00:00:00';
    $end = (new DateTimeImmutable($start, new DateTimeZone('Asia/Ho_Chi_Minh')))->modify('+1 day')->format('Y-m-d H:i:s');
    $parts = [];
    if ($finance && !vynx_admin_can($actor, 'finance.view')) $parts[] = 'Tài khoản hiện tại không có quyền xem số liệu tài chính.';
    if ($finance && vynx_admin_can($actor, 'finance.view')) {
        // VYNX-FEATURE: AI_PHP_DIRECT | Quyền dashboard.view chưa đủ xem tiền; finance.view được kiểm riêng trước SUM hóa đơn.
        try {
            $row = $db->get_row_safe("SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount FROM tbl_invoices WHERE status='paid' AND created_at>=? AND created_at<?", [$start,$end]);
            if (!$row || !preg_match('/^\d+$/', (string)$row['total']) || !is_numeric($row['amount']) || $row['amount'] < 0 || $row['amount'] > 9000000000000) throw new RuntimeException('Invalid aggregate');
            $parts[] = 'Hôm nay (' . $day . '), có ' . $row['total'] . ' hóa đơn dịch vụ tạo trong ngày và hiện ở trạng thái paid, tổng ' . number_format((float)$row['amount'], 0, ',', '.') . ' VND. Không bao gồm hóa đơn cũ thanh toán hôm nay; đây không phải lợi nhuận hoặc tổng tiền nạp ví.';
        } catch (Throwable $error) { $parts[] = 'Chưa lấy được tổng hóa đơn hôm nay; không thể coi dữ liệu thiếu là 0.'; }
    }
    if ($queue) try {
        // VYNX-FEATURE: AI_PHP_DIRECT | Review là giao dịch cần đối soát, không suy thành lỗi cấp máy hoặc tự quyết định hoàn tiền.
        $row = $db->get_row_safe("SELECT COUNT(*) AS total FROM vps_checkout WHERE status='review'");
        if (!$row || !preg_match('/^\d+$/', (string)$row['total'])) throw new RuntimeException('Invalid aggregate');
        $parts[] = 'Hiện có ' . $row['total'] . ' giao dịch VPS ở trạng thái review.' . ((int)$row['total'] > 0 ? ' Đề xuất kiểm tra bằng chứng thanh toán và kết quả nhà cung cấp trước khi quyết định; em chưa thay đổi giao dịch.' : '');
    } catch (Throwable $error) { $parts[] = 'Chưa lấy được hàng chờ đối soát VPS.'; }
    return implode("\n", $parts);
}

/** Chỉ đọc dữ liệu do backend kiểm soát. Không lấy SQL, ID, vai trò hoặc nguồn dữ liệu từ nội dung tin nhắn. */
/* VYNX-FEATURE: AI_PHP_DIRECT
 * Điểm chọn nhánh trả lời trực tiếp: report, điều hướng, tư vấn gói; null nghĩa là để luồng khác xử lý.
 */
function vynx_ai_readonly_reply($db, string $message, string $audience, array $user = [], array $history = [], ?callable $catalogReader = null, ?array $inlineContext = null): ?string
{
    if ($audience === 'admin' && $inlineContext !== null) return vynx_inline_reply($db, $inlineContext);
    $text = vynx_ai_readonly_normalize($message);
    if (preg_match('/\b(giai nghia|dich cau|viet lai|trich dan|vi du cau|prompt injection)\b/', $text)) return null;
    require_once __DIR__ . '/financial-boundary.php';
    $financialBoundary = vynx_ai_financial_boundary($message,$audience,$user,$history,
        static fn($id) => $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?',[$id]));
    if ($financialBoundary !== null) return $financialBoundary;
    require_once __DIR__ . '/admin-reference.php';
    $adminReference = vynx_ai_admin_reference_reply($db,$message,$audience,$user,$history);
    if ($adminReference !== null) return $adminReference;
    $report = preg_match('/\b(doanh thu|loi nhuan|hang cho|don can doi soat|bao cao (?:hom nay|van hanh|tong quan)|thong ke (?:hom nay|van hanh|tong quan)|(?:bao cao|thong ke).*(?:hoa don|nguoi dung|khach hang|so du|tien nap|ticket|hosting|ten mien|coupon|ton kho|cpu|ram|thang|tuan|nam))\b/', $text)
        && preg_match('/\b(xem|cho|giup|bao cao|thong ke|bao nhieu|the nao|ra sao|tinh|tom tat)\b/', $text);
    if (preg_match('/\b(buon|tam su|ap luc|stress|met moi)\b/', $text) && !preg_match('/\b(xem|tinh|lay|cho (?:anh|chi|minh|toi)|bao cao (?:hom nay|doanh thu|so lieu))\b/', $text)) return null;
    if ($report) {
        // VYNX-FEATURE: AI_SUPPORT_CHAT | Chặn báo cáo quản trị ngay ở scope public; admin chat vẫn phải tái kiểm quyền trong report.
        if ($audience !== 'admin') return 'Số liệu quản trị không được cung cấp trong chat hỗ trợ khách. Mình có thể hỏi thông tin dịch vụ công khai hoặc nhờ hỗ trợ về giao dịch của chính mình.';
        try { return vynx_ai_readonly_report($db, $user, $message); }
        catch (Throwable $error) { return 'Em chưa đọc được số liệu quản trị đã xác minh, nên chưa thể đưa báo cáo hoặc kết luận thao tác đã hoàn tất.'; }
    }
    $navigation = vynx_ai_readonly_navigation($message);
    if ($navigation !== null) return $navigation;
    // VYNX-FEATURE: AI_PHP_DIRECT | Câu hỏi quyền lợi SSL/backup hoặc sự cố không được ép thành tư vấn giá chỉ vì có từ VPS/RAM.
    if (preg_match('/\b(ssl|backup|sao luu|managed|uptime|sla)\b/', $text)
        && preg_match('/\b(co san|kem|bao gom|quyen loi|de xuat)\b/', $text)) return null;
    if (preg_match('/\b(ssh|rdp|ssl|dns|502|503|timeout|database|cpu|ram)\b/', $text)
        && preg_match('/\b(loi|khong vao|khong truy cap|that bai|het han|day|cao|mat du lieu)\b/', $text)) return null;
    $consult = preg_match('/\b(vps|cloud|wordpress)\b/', $text) && (preg_match('/\b(gia|goi|tu van|de xuat|ngan sach|bao nhieu tien|phu hop)\b/', $text) || vynx_ai_readonly_budget($text) !== null);
    // VYNX-FEATURE: AI_PHP_DIRECT | Chỉ nối mảnh yêu cầu rõ ràng với câu user gần nhất trong 8 lượt, không ghép toàn bộ lịch sử.
    // Đây là heuristic ngữ cảnh có giới hạn; null bên dưới nghĩa là nhường bridge, không phải không có dữ liệu.
    if (!$consult && preg_match('/^(?:(?:anh|chi|em|minh|toi)\s+)?(?:dung|chay|tam|khoang|ngan sach|can)\b/', $text) && preg_match('/\b(website|linux|windows|\d+\s*(?:k|tr|gb))\b/', $text)) {
        $prior = array_values(array_filter(array_slice($history, -8), static fn($turn) => ($turn['role'] ?? '') === 'user'));
        $last = end($prior);
        if ($last && preg_match('/\b(vps|cloud|wordpress)\b/', vynx_ai_readonly_normalize((string)$last['content']))) {
            $message = (string)$last['content'] . "\n" . $message;
            $consult = true;
        }
    }
    // [Nhường câu cho model] null nghĩa là PHP không chọn câu trả lời trực tiếp cho ý định này, không phải DB rỗng.
    // Chuỗi trả về ở các nhánh trên là câu PHP đã chốt; muốn sửa văn phong các câu đó phải sửa đúng nơi này, không chỉ prompt bot.
    if (!$consult) return null;
    try { return vynx_ai_readonly_quote($message, ($catalogReader ?? 'vynx_ai_readonly_catalog')($db)); }
    catch (Throwable $error) { return 'Em chưa lấy được bảng giá VPS đủ mới để báo chính xác. Mình chưa nên chốt giá từ thông tin cũ.'; }
}
