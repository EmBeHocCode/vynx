<?php
// VYNX-FEATURE: COMMON_UTILITIES | Helper dùng chung cho UI, dữ liệu đầu vào và tiện ích legacy; không tự cấp quyền nghiệp vụ.
class Redirect
{
    public function __construct($url = null)
    {
        // VYNX-FEATURE: APP_ROUTING | Chuyển trang bằng JavaScript, có điều chỉnh đường dẫn thư mục con.
        // Ví dụ new Redirect('/home') in ra đoạn script yêu cầu trình duyệt mở trang Home.
        // vynx_url bổ sung tên thư mục khi chạy XAMPP. Lớp này không tự exit; code PHP phía sau vẫn có thể chạy.
        // Vì URL được ghép vào script, bên gọi chỉ nên truyền đường dẫn do ứng dụng tự chọn, không ghép input chưa kiểm.
        if ($url) {
            if (function_exists('vynx_url')) {
                $url = vynx_url($url);
            }
            echo '<script>location.href="' . $url . '";</script>';
        }
    }
}
function Anti_xss($data)
{
    // VYNX-FEATURE: INPUT_VALIDATION | Bộ lọc regex legacy bỏ một số markup/nguy cơ rồi addslashes; không thay prepared SQL hay escape theo ngữ cảnh HTML/JS.
    // Trước tiên đưa các cách viết mã HTML về dạng mà những bước lọc phía sau nhận ra được.
    // Chẳng hạn ký tự có thể được viết bằng entity thay vì dấu < hoặc > trực tiếp.
    $data = str_replace(array('&amp;', '&lt;', '&gt;'), array('&amp;amp;', '&amp;lt;', '&amp;gt;'), $data);
    $data = preg_replace('/(&#*\w+)[\x00-\x20]+;/u', '$1;', $data);
    $data = preg_replace('/(&#x*[0-9A-F]+);*/iu', '$1;', $data);
    $data = html_entity_decode($data, ENT_COMPAT, 'UTF-8');

    // Loại thuộc tính bắt đầu bằng on, như onclick/onerror, và thuộc tính xmlns trong thẻ HTML.
    // Đây là một lớp lọc cũ bằng biểu thức chính quy, không phải bộ phân tích HTML đầy đủ.
    $data = preg_replace('#(<[^>]+?[\x00-\x20"\'])(?:on|xmlns)[^>]*+>#iu', '$1>', $data);

    // Thay những cách viết đường dẫn javascript:/vbscript: có thể chứa mã thực thi.
    // Biểu thức dài vì nó còn xét khoảng trắng xen giữa các chữ cái, không chỉ chuỗi javascript: nguyên vẹn.
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=[\x00-\x20]*([`\'"]*)[\x00-\x20]*j[\x00-\x20]*a[\x00-\x20]*v[\x00-\x20]*a[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2nojavascript...', $data);
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*v[\x00-\x20]*b[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2novbscript...', $data);
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*-moz-binding[\x00-\x20]*:#u', '$1=$2nomozbinding...', $data);

    // Bỏ các thuộc tính style chứa cơ chế thực thi cũ của trình duyệt, như expression(...) trên IE.
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?expression[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?behaviour[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:*[^>]*+>#iu', '$1>', $data);

    // Bỏ các thẻ có tiền tố namespace, dạng <ten:the>. Sau đó kiểm thêm chuỗi query của request hiện tại.
    $data = preg_replace('#</*\w+:\w[^>]*+>#i', '', $data);
    $query_string = (string)($_SERVER['QUERY_STRING'] ?? '');
    // VYNX-FEATURE: INPUT_VALIDATION | Còn kiểm toàn bộ QUERY_STRING theo blacklist và redirect nếu khớp; có thể ảnh hưởng request ngoài chính chuỗi đang lọc.
    $sql_injection = array(
        "union select", "concat(", "information_schema", "outfile", "load_file", "**/", "/**", "DR/**/OP/", "or 1=1", "'1'='1", "sleep(", "benchmark(", "<?php", "../", "etc/passwd", "boot.ini", "=%27$"
    );
    foreach ($sql_injection as $key) {
        if (strlen($query_string) > 1024 or strpos(strtolower($query_string), strtolower($key)) !== false) {
            new Redirect("/");
            exit;
        }
    }
    // trim bỏ khoảng trắng đầu/cuối; addslashes thêm dấu gạch chéo trước một số ký tự đặc biệt.
    // Kết quả có thể khác chuỗi khách nhập, nên mật khẩu mới không dùng hàm này để biến đổi trước khi băm.
    $data = addslashes(trim($data));
    do {
        // Lọc nhiều vòng vì bỏ một lớp thẻ có thể làm lộ ra lớp thẻ cần bỏ tiếp.
        // Khi vòng lọc không còn làm thay đổi chuỗi ($old_data === $data) thì dừng, tránh lặp vô hạn.
        $old_data = $data;
        $data = preg_replace('#</*(?:applet|b(?:ase|gsound|link)|embed|frame(?:set)?|i(?:frame|layer)|l(?:ayer|ink)|meta|object|s(?:cript|tyle)|title|xml)[^>]*+>#i', '', $data);
    } while ($old_data !== $data);
    // Trả chuỗi đã lọc cho nơi gọi; hàm này không tự ghi database.
    // Khi chèn chuỗi vào HTML/JavaScript hoặc câu SQL vẫn cần cách escape/bind phù hợp tại nơi sử dụng.
    return $data;
}
function format_cash($price)
{
    // Chỉ đổi cách hiển thị số: ví dụ 200000 thành 200.000 để khách dễ đọc.
    // Kết quả là chuỗi có dấu phân nhóm, không dùng chuỗi này làm số tiền để cộng/trừ trong database.
    return str_replace(",", ".", number_format($price));
}
function custom_cal_days_in_month($month, $year)
{
    // VYNX-FEATURE: COMMON_UTILITIES | Tính ngày cuối tháng bằng mktime, không tự suy kỳ hạn/gia hạn của nhà cung cấp VPS.
    if ($month < 1 || $month > 12 || $year < 0) {
        return false;
    }
    // Tìm tháng kế tiếp; nếu đang là tháng 12 thì tháng sau quay về 1 và năm tăng thêm một.
    $nextMonth = $month % 12 + 1;
    $nextYear = ($month == 12) ? $year + 1 : $year;
    // Ngày 0 của tháng kế tiếp chính là ngày cuối tháng đang hỏi.
    // Ví dụ tháng kế tiếp là 3, ngày 0 là ngày cuối tháng 2; mktime tự xử lý năm nhuận.
    $lastDayOfNextMonth = mktime(0, 0, 0, $nextMonth, 0, $nextYear);
    $numberOfDays = date('d', $lastDayOfNextMonth);

    return $numberOfDays;
}
function qr_bank($type, $stk, $accountname, $amount, $comment)
{
    // VYNX-FEATURE: WALLET_TOPUP | Dựng QR/link ảnh để người dùng chuyển tiền; QR được hiển thị không chứng minh thanh toán đã được ghi nhận.
    // Nhánh MOMO fetch ảnh ngoài, còn VietQR trả URL với tham số encode; không có thao tác cộng ví ở đây.
    if ($type == 'MOMO') {
        $result = 'data:image/png;base64,' . base64_encode(file_get_contents("https://chart.googleapis.com/chart?chs=500x500&cht=qr&chl=2|99|$stk|||0|0|$amount|$comment|transfer_myqr"));
    } else {
        $result = 'https://img.vietqr.io/image/' . rawurlencode($type) . '-' . rawurlencode($stk) . '-qronly.png?' .
            http_build_query([
                'amount' => (int)$amount,
                'addInfo' => $comment,
                'accountName' => $accountname,
            ], '', '&', PHP_QUERY_RFC3986);
    }
    return $result;
}
function status_hosting($status)
{
    // VYNX-FEATURE: UI_STATUS_LABELS | Nhóm helper status_* chỉ ánh xạ trạng thái sang badge HTML, không truy vấn hoặc điều khiển dịch vụ.
    $statusMapping = [
        'active' => '<span class="inline-block bg-green-200 text-green-700 text-xs font-semibold px-2 py-1 uppercase rounded">Hoạt động</span>',
        'expired' => '<span class="inline-block bg-red-200 text-red-700 text-xs font-semibold px-2 py-1 uppercase rounded">Hết hạn</span>',
        'suspended' => '<span class="inline-block bg-red-200 text-red-700 text-xs font-semibold px-2 py-1 uppercase rounded">Tạm khóa</span>',
    ];
    return $statusMapping[$status] ?? '<span class="inline-block bg-orange-200 text-orange-700 text-xs font-semibold px-2 py-1 uppercase rounded">Khác</span>';
}
function status_card($status)
{
    $status_labels = [
        'completed' => '<button class="bg-green-600 mr-2 text-white py-1 px-2 rounded focus:outline-none focus:shadow-outline">Thành công</button>',
        'error' => '<button class="bg-red-600 mr-2 text-white py-1 px-2 rounded focus:outline-none focus:shadow-outline">Thẻ lỗi</button>',
        'pending' => '<button class="bg-yellow-500 mr-2 text-white py-1 px-2 rounded focus:outline-none focus:shadow-outline">Đang xử lý</button>'
    ];
    return $status_labels[$status] ?? '<span class="badge bg-danger">Khác</span>';
}
function status_order_hosting($status)
{
    $status_labels = [
        'suspended' => '<span class="badge bg-warning">Tạm dừng</span>',
        'active' => '<span class="badge bg-success">Hoạt động</span>',
        'expired' => '<span class="badge bg-danger">Đã hết hạn</span>'
    ];
    return $status_labels[$status] ?? '<span class="badge bg-danger">Khác</span>';
}
function pagination_client($url, $start, $total, $kmess)
{
    // VYNX-FEATURE: SEARCH_FILTERS | Renderer phân trang client: giữ query, thêm base path, escape href và vô hiệu nút ở biên.
    // Hàm không thực hiện SELECT; số total/start phải lấy từ truy vấn cùng bộ lọc của caller.
    $kmess = max(1, (int)$kmess);
    $pages = (int)ceil(max(0, (int)$total) / $kmess);
    if ($pages <= 1) {
        return '';
    }
    // $start là số hàng đã bỏ qua khi SELECT, không phải số trang.
    // Ví dụ mỗi trang 10 hàng và start=20 thì đang ở trang floor(20/10)+1 = 3.
    // max/min giữ số trang trong khoảng 1..pages để nút trước/sau không trỏ ra ngoài danh sách.
    $current = min($pages, max(1, (int)floor(max(0, (int)$start) / $kmess) + 1));
    $parts = parse_url($url);
    $path = $parts['path'] ?? '/';
    parse_str($parts['query'] ?? '', $query);
    $query['limit'] = $kmess;
    $link = static function ($page, $label, $content, $disabled = false, $active = false) use ($path, $query) {
        $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $class = 'page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');
        if ($disabled || $active) {
            return '<li class="' . $class . '"><span class="page-link" aria-label="' . $escape($label) . '"'
                . ($active ? ' aria-current="page"' : ' aria-disabled="true"') . '>' . $content . '</span></li>';
        }
        // Mỗi nút giữ lại các bộ lọc đang có trong query, chỉ thay số page của nút đó.
        // Khách đang lọc tên tài khoản sẽ không mất bộ lọc khi bấm sang trang tiếp theo.
        $query['page'] = $page;
        $href = $path . '?' . http_build_query($query);
        if (function_exists('vynx_url')) {
            $href = vynx_url($href);
        }
        return '<li class="' . $class . '"><a class="page-link" href="' . $escape($href)
            . '" aria-label="' . $escape($label) . '">' . $content . '</a></li>';
    };
    $out = ['<nav aria-label="Phân trang"><ul class="pagination vynx-pagination">'];
    $out[] = $link($current - 1, 'Trang trước', '<i class="ri-arrow-left-s-line" aria-hidden="true"></i>', $current === 1);
    // Luôn hiện trang đầu/cuối và hai trang mỗi bên trang hiện tại.
    // array_unique bỏ số trùng, ví dụ đang ở trang 1 thì không hiện hai nút cùng mang số 1.
    $visible = array_unique(array_merge([1, $pages], range(max(1, $current - 2), min($pages, $current + 2))));
    sort($visible);
    $previous = 0;
    foreach ($visible as $page) {
        if ($previous && $page > $previous + 1) {
            $out[] = '<li class="page-item disabled"><span class="page-link" aria-label="Các trang khác">...</span></li>';
        }
        $out[] = $link($page, 'Trang ' . $page, (string)$page, false, $page === $current);
        $previous = $page;
    }
    $out[] = $link($current + 1, 'Trang sau', '<i class="ri-arrow-right-s-line" aria-hidden="true"></i>', $current === $pages);
    $out[] = '</ul></nav>';
    return implode('', $out);
}
function pagination($url, $start, $total, $kmess)
{
    // VYNX-FEATURE: SEARCH_FILTERS | Renderer legacy nối page vào URL có sẵn; caller phải chuẩn bị URL và kmess dương, khác pagination_client mới.
    $out[] = ' <div class="paging_simple_numbers"><ul class="pagination">';
    $neighbors = 2;
    if ($start >= $total) $start = max(0, $total - (($total % $kmess) == 0 ? $kmess : ($total % $kmess)));
    else $start = max(0, (int)$start - ((int)$start % (int)$kmess));
    $base_link = '<li class="paginate_button page-item previous "><a class="page-link" href="' . strtr($url, array('%' => '%%')) . 'page=%d' . '">%s</a></li>';
    $out[] = $start == 0 ? '' : sprintf($base_link, $start / $kmess, 'Previous');
    if ($start > $kmess * $neighbors) $out[] = sprintf($base_link, 1, '1');
    if ($start > $kmess * ($neighbors + 1)) $out[] = '<li class="paginate_button page-item previous disabled"><a class="page-link">...</a></li>';
    for ($nCont = $neighbors; $nCont >= 1; $nCont--) if ($start >= $kmess * $nCont) {
        $tmpStart = $start - $kmess * $nCont;
        $out[] = sprintf($base_link, $tmpStart / $kmess + 1, $tmpStart / $kmess + 1);
    }
    $out[] = '<li class="paginate_button page-item previous active"><a class="page-link">' . ($start / $kmess + 1) . '</a></li>';
    $tmpMaxPages = (int)(($total - 1) / $kmess) * $kmess;
    for ($nCont = 1; $nCont <= $neighbors; $nCont++) if ($start + $kmess * $nCont <= $tmpMaxPages) {
        $tmpStart = $start + $kmess * $nCont;
        $out[] = sprintf($base_link, $tmpStart / $kmess + 1, $tmpStart / $kmess + 1);
    }
    if ($start + $kmess * ($neighbors + 1) < $tmpMaxPages) $out[] = '<li class="paginate_button page-item previous disabled"><a class="page-link">...</a></li>';
    if ($start + $kmess * $neighbors < $tmpMaxPages) $out[] = sprintf($base_link, $tmpMaxPages / $kmess + 1, $tmpMaxPages / $kmess + 1);
    if ($start + $kmess < $total) {
        $display_page = ($start + $kmess) > $total ? $total : ($start / $kmess + 2);
        $out[] = sprintf($base_link, $display_page, 'Next');
    }
    $out[] = '</ul></div>';
    return implode('', $out);
}
function myip()
{
    // VYNX-FEATURE: INPUT_VALIDATION | Ưu tiên Client-IP/X-Forwarded-For như dữ liệu log, chưa kiểm proxy tin cậy hoặc chọn IP hợp lệ trong chuỗi.
    // Không dùng riêng giá trị này làm căn cứ xác thực hay kết luận chống gian lận chắc chắn.
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}
function curl_get($url)
{
    // VYNX-FEATURE: EXTERNAL_HTTP | GET legacy trả body thô; không kiểm status, schema, timeout hoặc allowlist URL trong helper này.
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    // Yêu cầu cURL trả nội dung về biến $data thay vì in thẳng lên trang.
    // Hàm chỉ tải nội dung; nơi gọi phải giải mã JSON và kiểm kết quả nghiệp vụ nếu API trả JSON.
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $data = curl_exec($ch);

    curl_close($ch);
    return $data;
}
function check_email($data)
{
    // VYNX-FEATURE: INPUT_VALIDATION | Regex email legacy chỉ kiểm có ký tự trước/sau @; không tương đương validator email ở luồng auth mới.
    if (preg_match('/^.+@.+$/', $data, $matches)) {
        return true;
    } else {
        return false;
    }
}
function gettime()
{
    return date('Y/m/d H:i:s', time());
}
function random($string, $int)
{
    // VYNX-FEATURE: COMMON_UTILITIES | Trộn chuỗi để lấy nhãn/tên ngẫu nhiên legacy, không dùng làm secret, reset token hoặc khóa phiên.
    return substr(str_shuffle($string), 0, $int);
}
function JsonMsg($status, $msg)
{
    // VYNX-FEATURE: API_RESPONSE | Chỉ tạo JSON status/msg; header, HTTP code và dừng request vẫn là trách nhiệm của controller.
    // Tạo chuỗi như {"status":"error","msg":"..."} để JavaScript đọc và hiện thông báo.
    // return chỉ đưa chuỗi cho nơi gọi: echo để gửi ra trình duyệt, die/exit nếu muốn gửi xong dừng request.
    return json_encode(array("status" => $status, "msg" => $msg));
}
function display_service_admin($status)
{
    // VYNX-FEATURE: UI_STATUS_LABELS | Nhãn đơn dịch vụ legacy chỉ phục vụ hiển thị; chữ hoàn tiền không chứng minh ledger đã được hoàn thực tế.
    $statusMapping = [
        'pending' => '<span class="badge bg-warning">Đang chờ</span>',
        'completed' => '<span class="badge bg-success">Hoàn thành</span>',
        'cancelled' => '<span class="badge bg-danger">Đã hủy</span>',
        'cancelled_refund' => '<span class="badge bg-danger">Hủy đơn hoàn tiền</span>',
        'error_refund' => '<span class="badge bg-danger">Lỗi đơn hoàn tiền</span>',
        'cancelled' => '<span class="badge bg-danger">Đã hủy</span>',
        'progress' => '<span class="badge bg-warning">Đang chạy</span>',
        'partial' => '<span class="badge bg-danger">Chạy thiếu (Đã hoàn tiền)</span>',
        'processing' => '<span class="badge bg-warning">Đang xử lý</span>',
    ];
    return $statusMapping[$status] ?? '<span class="badge bg-warning">Khác</span>';
}
function display($status)
{
    $statusMapping = [
        '1' => '<span class="badge bg-success">Hiển thị</span>',
        '0' => '<span class="badge bg-danger">Đã ẩn</span>'
    ];
    return $statusMapping[$status] ?? '<span class="badge bg-warning">Khác</span>';
}
function getDurationMappingValue($duration)
{
    // VYNX-FEATURE: SERVICE_BILLING_LABELS | Đổi mã chu kỳ thành nhãn tháng/năm, không tính giá hoặc xác minh provider hỗ trợ chu kỳ đó.
    $durationMapping = array(
        'monthly' => '1 Tháng',
        'twomonthly' => '2 Tháng',
        'quarterly' => '3 Tháng',
        'semi_annually' => '6 Tháng',
        'annually' => '1 Năm',
        'biennially' => '2 Năm',
        'triennially' => '3 Năm'
    );

    return isset($durationMapping[$duration]) ? $durationMapping[$duration] : '';
}
function isValidPassword($password)
{
    // VYNX-FEATURE: AUTH_PASSWORD | Quy tắc legacy chỉ cấm #, & và /, không đánh giá độ mạnh/hash; không dùng thay policy mật khẩu mới.
    // Kiểm tra xem mật khẩu có chứa các ký tự cụ thể (#, &, /) hay không
    if (preg_match('/[#&\/]/', $password)) {
        return false; // Mật khẩu không hợp lệ
    }
    return true; // Mật khẩu hợp lệ
}
function normalize_phone_number($phone)
{
    // VYNX-FEATURE: ACCOUNT_PROFILE | Chuẩn hóa đầu số Việt Nam 84/0084 về 0 và số quốc tế về +; không xác minh chủ thuê bao bằng OTP.
    $raw = trim((string)$phone);
    if ($raw === '') {
        return '';
    }

    // [Cùng số điện thoại, cùng cách lưu] Bỏ ký tự trình bày trước khi quy đầu số để kiểm trùng không bỏ sót vì dấu cách/dấu chấm.
    // Hàm chỉ chuẩn hóa hình thức; không gửi OTP nên không chứng minh khách sở hữu số điện thoại đó.
    $compact = preg_replace('/[\s\-.()]/', '', $raw);
    $digits = preg_replace('/\D+/', '', $compact);
    if ($digits === '') {
        return '';
    }

    if (preg_match('/^0084([0-9]{9,10})$/', $digits, $matches)) {
        return '0' . $matches[1];
    }

    if (preg_match('/^84([0-9]{9,10})$/', $digits, $matches)) {
        return '0' . $matches[1];
    }

    if (preg_match('/^0[0-9]{8,10}$/', $digits)) {
        return $digits;
    }

    if (preg_match('/^00([1-9][0-9]{7,14})$/', $digits, $matches)) {
        return '+' . $matches[1];
    }

    if (preg_match('/^\+[1-9][0-9]{7,14}$/', $compact)) {
        return '+' . $digits;
    }

    if (preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
        return '+' . $digits;
    }

    return '';
}
function custom_round($number,$intnumbeintnumber) {
    // VYNX-FEATURE: COMMON_UTILITIES | Làm tròn theo ngưỡng 0,2/0,5 legacy; không phải hàm tính tiền chuẩn và có thể không trả ở ngoài các nhánh.
    if ($number > $intnumbeintnumber + 0.2 && $number <= $intnumbeintnumber + 0.5) {
        return $intnumbeintnumber + 0.5;
    } elseif ($number > $intnumbeintnumber + 0.5 && $number < $intnumbeintnumber + 1) {
        return $intnumbeintnumber + 1;
    }elseif($number > $intnumbeintnumber && $number <= $intnumbeintnumber + 0.2){
        return $intnumbeintnumber;
    }elseif($number >= $intnumbeintnumber && $number <= $intnumbeintnumber + 0.2){
        return $intnumbeintnumber;
    }
}
function check_img($img)
{
    // VYNX-FEATURE: UPLOAD_VALIDATION | Chỉ kiểm upload không lỗi và phần mở rộng allowlist, gồm SVG; chưa kiểm MIME, kích thước hay nội dung.
    // Caller lưu theme không được coi kết quả true là ảnh đã được giải mã/làm sạch như pipeline avatar riêng.
    $file = $_FILES[$img] ?? null;
    if (
        !is_array($file)
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || empty($file['name'])
    ) {
        return false;
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $arr_type = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];
    return in_array($ext, $arr_type, true);
}
function parse_order_id($des, $memo)
{
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Trích số đầu tiên sau prefix memo bằng regex; không xác minh giao dịch, chữ ký hoặc chống lặp.
    // Prefix được ghép trực tiếp vào regex nên phải do cấu hình tin cậy kiểm soát, không lấy tùy ý từ model.
    $re = '/' . $memo . '\d+/im';
    preg_match_all($re, $des, $matches, PREG_SET_ORDER, 0);
    if (count($matches) == 0)
        return null;
    $orderCode = $matches[0][0];
    $prefixLength = strlen($memo);
    // [Mã nạp tiền kiểu cũ] Bỏ phần prefix cấu hình, phần số còn lại được dùng làm ID người nhận ví ở caller.
    // Trích ra ID không xác minh số tiền đã vào ngân hàng hay giao dịch chưa từng được cộng; phải kiểm riêng.
    $orderId = intval(substr($orderCode, $prefixLength));
    return $orderId;
}
function create_slug($string)
{
    // VYNX-FEATURE: ADMIN_CONTENT | Bỏ dấu tiếng Việt, thay ký tự ngoài tập cho phép bằng gạch và gộp gạch; không kiểm slug duy nhất trong DB.
    $search = array(
        '#(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)#',
        '#(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)#',
        '#(ì|í|ị|ỉ|ĩ)#',
        '#(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)#',
        '#(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)#',
        '#(ỳ|ý|ỵ|ỷ|ỹ)#',
        '#(đ)#',
        '#(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)#',
        '#(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)#',
        '#(Ì|Í|Ị|Ỉ|Ĩ)#',
        '#(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)#',
        '#(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)#',
        '#(Ỳ|Ý|Ỵ|Ỷ|Ỹ)#',
        '#(Đ)#',
        "/[^a-zA-Z0-9\-\_]/",
    );
    $replace = array(
        'a',
        'e',
        'i',
        'o',
        'u',
        'y',
        'd',
        'A',
        'E',
        'I',
        'O',
        'U',
        'Y',
        'D',
        '-',
    );
    $string = preg_replace($search, $replace, $string);
    $string = preg_replace('/(-)+/', '-', $string);
    $string = strtolower($string);
    return $string;
}
function timeAgo($time_ago)
{
    // VYNX-FEATURE: COMMON_UTILITIES | Nhãn thời gian tương đối cho giao diện; các mốc tháng/năm là xấp xỉ, không dùng tính hạn thanh toán.
    $time_ago   = date("Y-m-d H:i:s", $time_ago);
    $time_ago   = strtotime($time_ago);
    $cur_time   = time();
    $time_elapsed   = $cur_time - $time_ago;
    $seconds    = $time_elapsed;
    $minutes    = round($time_elapsed / 60);
    $hours      = round($time_elapsed / 3600);
    $days       = round($time_elapsed / 86400);
    $weeks      = round($time_elapsed / 604800);
    $months     = round($time_elapsed / 2600640);
    $years      = round($time_elapsed / 31207680);
    // Khoảng thời gian tính bằng giây
    if ($seconds <= 60) {
        return "$seconds giây trước";
    }
    //Khoảng thời gian tính bằng phút
    else if ($minutes <= 60) {
        return "$minutes phút trước";
    }
    //Khoảng thời gian tính bằng giờ
    else if ($hours <= 24) {
        return "$hours tiếng trước";
    }
    //Khoảng thời gian tính bằng ngày
    else if ($days <= 7) {
        if ($days == 1) {
            return "Hôm qua";
        } else {
            return "$days ngày trước";
        }
    }
    //Khoảng thời gian tính bằng tuần
    else if ($weeks <= 4.3) {
        return "$weeks tuần trước";
    }
    //Khoảng thời gian tính bằng tháng
    else if ($months <= 12) {
        return "$months tháng trước";
    }
    //Khoảng thời gian tính bằng năm
    else {
        return "$years năm trước";
    }
}

function generate_csrf_token()
{
    // VYNX-FEATURE: AUTH_CSRF | Tạo token ngẫu nhiên một lần trong session; trả token không có nghĩa request đã được kiểm, endpoint phải so khớp lại.
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = base64_encode(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION["csrf_token"];
}
function checkFormatCard($type, $seri, $pin)
{
    // VYNX-FEATURE: CARD_TOPUP_PAUSED | Kiểm độ dài serial/PIN ở các telco được nhận diện; loại không khớp nhánh vẫn rơi xuống success legacy.
    // Không xác minh thẻ có tiền/đã dùng và không chứng minh tính năng nạp thẻ đang mở.
    $seri = strlen($seri);
    $pin = strlen($pin);
    $data = [];
    if ($type == "Viettel" || $type == "viettel" || $type == "VT" || $type == "VIETTEL") {
        if ($seri != 11 && $seri != 14) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 13 && $pin != 15) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "Mobifone" || $type == "mobifone" || $type == "Mobi" || $type == "MOBIFONE") {
        if ($seri != 15) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 12) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "VNMB" || $type == "Vnmb" || $type == "VNM" || $type == "VNMOBI") {
        if ($seri != 16) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 12) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "Vinaphone" || $type == "vinaphone" || $type == "Vina" || $type == "VINAPHONE") {
        if ($seri != 14) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 14) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "Garena" || $type == "garena") {
        if ($seri != 9) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 16) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "Zing" || $type == "zing" || $type == "ZING") {
        if ($seri != 12) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 9) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    if ($type == "Vcoin" || $type == "VTC") {
        if ($seri != 12) {
            $data = ["status" => false, "msg" => "Độ dài seri không phù hợp"];
            return $data;
        }
        if ($pin != 12) {
            $data = ["status" => false, "msg" => "Độ dài mã thẻ không phù hợp"];
            return $data;
        }
    }
    $data = ["status" => true, "msg" => "Success"];
    return $data;
}
// VYNX-FEATURE: DATA_ENCRYPTION_LEGACY | AES-CBC dùng key/IV cấu hình cố định để đọc dữ liệu cũ, không phải password hashing.
// Không có authentication tag/MAC trong helper; không mô tả nó như mã hóa có xác thực hoặc đưa secret vào hội thoại AI.
function encryptAES($data) {
    $cipherText = openssl_encrypt($data, 'aes-256-cbc', AES_KEY, OPENSSL_RAW_DATA, AES_IV);
    return base64_encode($cipherText);
}

// VYNX-FEATURE: DATA_ENCRYPTION_LEGACY | Giải mã dữ liệu tương thích cũ; caller phải kiểm false và quyền xem plaintext, không log kết quả.
function decryptAES($encryptedData) {
    $decodedData = base64_decode($encryptedData);
    return openssl_decrypt($decodedData, 'aes-256-cbc', AES_KEY, OPENSSL_RAW_DATA, AES_IV);
}

/**
 * Trả đường dẫn avatar nội bộ đã kiểm tra; không hợp lệ thì dùng ảnh mặc định của ứng dụng.
 * Chỉ chấp nhận tên file do hệ thống sinh trong upload/avatars khi đọc giá trị từ DB.
 */
function user_avatar_url($userData)
{
    // VYNX-FEATURE: ACCOUNT_AVATAR | Chỉ nhận tên avatar do pipeline sinh trong upload/avatars; sai mẫu hoặc thiếu file dùng ảnh mặc định.
    $defaultAvatar = '/assets/images/avt.png';
    if (!is_array($userData)) {
        return $defaultAvatar;
    }

    $avatar = str_replace('\\', '/', trim((string)($userData['avatar'] ?? '')));
    if (!preg_match('#^/upload/avatars/avatar-[0-9]+(?:-(?:frame|layer)-a[1-9][0-9]{0,2})?-[a-f0-9]{32}\.(webp|jpg|png)$#i', $avatar)) {
        return $defaultAvatar;
    }

    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $avatarRoot = $documentRoot ? realpath($documentRoot . '/upload/avatars') : false;
    $avatarFile = $documentRoot ? realpath($documentRoot . $avatar) : false;

    if (!$avatarRoot || !$avatarFile) {
        return $defaultAvatar;
    }

    $avatarPrefix = rtrim($avatarRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    // VYNX-FEATURE: ACCOUNT_AVATAR | Đối chiếu realpath có dấu phân cách để file thực không thoát thư mục avatar qua đường dẫn/symlink.
    if (strncmp($avatarFile, $avatarPrefix, strlen($avatarPrefix)) !== 0) {
        return $defaultAvatar;
    }

    return $avatar;
}

/**
 * Lấy mã khung ảnh từ tên file avatar do hệ thống sinh.
 * Ảnh APNG được hiển thị ở một lớp động riêng nên không cần thêm cột trong database.
 */
function user_avatar_frame_id($userData)
{
    // VYNX-FEATURE: ACCOUNT_AVATAR | Lấy mã layer aN từ tên avatar đã xác minh; lớp frame động tách riêng, không lưu thêm field DB.
    $avatar = user_avatar_url($userData);
    if (preg_match('#/avatar-[0-9]+-layer-(a[1-9][0-9]{0,2})-[a-f0-9]{32}\.(webp|jpg|png)$#i', $avatar, $matches)) {
        return strtolower($matches[1]);
    }

    return '';
}

function user_avatar_has_frame($userData)
{
    return user_avatar_frame_id($userData) !== '';
}

function user_avatar_frame_url($userData)
{
    // VYNX-FEATURE: ACCOUNT_AVATAR | Chỉ trả URL frame khi tài nguyên mã tương ứng tồn tại; hỗ trợ cả cấu trúc assets mới và legacy.
    $frameId = user_avatar_frame_id($userData);
    if ($frameId === '') {
        return '';
    }

    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$documentRoot) {
        return '';
    }

    $frameRoot = realpath($documentRoot . '/frontend/public/assets/images/frame');
    if (!$frameRoot) {
        $frameRoot = realpath($documentRoot . '/assets/images/frame');
    }

    if (!$frameRoot || !is_file($frameRoot . DIRECTORY_SEPARATOR . $frameId . '.png')) {
        return '';
    }

    return '/assets/images/frame/' . $frameId . '.png';
}
