<?php
class Redirect
{
    public function __construct($url = null)
    {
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
    // Fix &entity\n;
    $data = str_replace(array('&amp;', '&lt;', '&gt;'), array('&amp;amp;', '&amp;lt;', '&amp;gt;'), $data);
    $data = preg_replace('/(&#*\w+)[\x00-\x20]+;/u', '$1;', $data);
    $data = preg_replace('/(&#x*[0-9A-F]+);*/iu', '$1;', $data);
    $data = html_entity_decode($data, ENT_COMPAT, 'UTF-8');

    // Remove any attribute starting with "on" or xmlns
    $data = preg_replace('#(<[^>]+?[\x00-\x20"\'])(?:on|xmlns)[^>]*+>#iu', '$1>', $data);

    // Remove javascript: and vbscript: protocols
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=[\x00-\x20]*([`\'"]*)[\x00-\x20]*j[\x00-\x20]*a[\x00-\x20]*v[\x00-\x20]*a[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2nojavascript...', $data);
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*v[\x00-\x20]*b[\x00-\x20]*s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:#iu', '$1=$2novbscript...', $data);
    $data = preg_replace('#([a-z]*)[\x00-\x20]*=([\'"]*)[\x00-\x20]*-moz-binding[\x00-\x20]*:#u', '$1=$2nomozbinding...', $data);

    // Only works in IE: <span style="width: expression(alert('Ping!'));"></span>
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?expression[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?behaviour[\x00-\x20]*\([^>]*+>#i', '$1>', $data);
    $data = preg_replace('#(<[^>]+?)style[\x00-\x20]*=[\x00-\x20]*[`\'"]*.*?s[\x00-\x20]*c[\x00-\x20]*r[\x00-\x20]*i[\x00-\x20]*p[\x00-\x20]*t[\x00-\x20]*:*[^>]*+>#iu', '$1>', $data);

    // Remove namespaced elements (we do not need them)
    $data = preg_replace('#</*\w+:\w[^>]*+>#i', '', $data);
    $query_string = (string)($_SERVER['QUERY_STRING'] ?? '');
    $sql_injection = array(
        "union select", "concat(", "information_schema", "outfile", "load_file", "**/", "/**", "DR/**/OP/", "or 1=1", "'1'='1", "sleep(", "benchmark(", "<?php", "../", "etc/passwd", "boot.ini", "=%27$"
    );
    foreach ($sql_injection as $key) {
        if (strlen($query_string) > 1024 or strpos(strtolower($query_string), strtolower($key)) !== false) {
            new Redirect("/");
            exit;
        }
    }
    $data = addslashes(trim($data));
    do {
        // Remove really unwanted tags
        $old_data = $data;
        $data = preg_replace('#</*(?:applet|b(?:ase|gsound|link)|embed|frame(?:set)?|i(?:frame|layer)|l(?:ayer|ink)|meta|object|s(?:cript|tyle)|title|xml)[^>]*+>#i', '', $data);
    } while ($old_data !== $data);
    // we are done...
    return $data;
}
function format_cash($price)
{
    return str_replace(",", ".", number_format($price));
}
function custom_cal_days_in_month($month, $year)
{
    if ($month < 1 || $month > 12 || $year < 0) {
        return false;
    }
    $nextMonth = $month % 12 + 1;
    $nextYear = ($month == 12) ? $year + 1 : $year;
    $lastDayOfNextMonth = mktime(0, 0, 0, $nextMonth, 0, $nextYear);
    $numberOfDays = date('d', $lastDayOfNextMonth);

    return $numberOfDays;
}
function qr_bank($type, $stk, $accountname, $amount, $comment)
{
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
    $out[] = '<ul class="el-pager">';
    $neighbors = 2;
    if ($start >= $total) $start = max(0, $total - (($total % $kmess) == 0 ? $kmess : ($total % $kmess)));
    else $start = max(0, (int)$start - ((int)$start % (int)$kmess));
    $base_link = '<li class="number" onclick="location.href=\'' . strtr($url, array('%' => '%%')) . 'page=%d' . '\';">%s</li>';
    $out[] = $start == 0 ? '' : sprintf($base_link, $start / $kmess, '<button type="button" class="btn-prev is-first" disabled="" aria-label="Go to previous page" aria-disabled="true"><i class="el-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024"><path fill="currentColor" d="M609.408 149.376 277.76 489.6a32 32 0 0 0 0 44.672l331.648 340.352a29.12 29.12 0 0 0 41.728 0 30.592 30.592 0 0 0 0-42.752L339.264 511.936l311.872-319.872a30.592 30.592 0 0 0 0-42.688 29.12 29.12 0 0 0-41.728 0z"></path></svg></i></button>');
    if ($start > $kmess * $neighbors) $out[] = sprintf($base_link, 1, '1');
    if ($start > $kmess * ($neighbors + 1)) $out[] = '<li class="more btn-quicknext el-icon">..</li>';
    for ($nCont = $neighbors; $nCont >= 1; $nCont--) if ($start >= $kmess * $nCont) {
        $tmpStart = $start - $kmess * $nCont;
        $out[] = sprintf($base_link, $tmpStart / $kmess + 1, $tmpStart / $kmess + 1);
    }
    $out[] = '<li class="number is-active">' . ($start / $kmess + 1) . '</li>';
    $tmpMaxPages = (int)(($total - 1) / $kmess) * $kmess;
    for ($nCont = 1; $nCont <= $neighbors; $nCont++) if ($start + $kmess * $nCont <= $tmpMaxPages) {
        $tmpStart = $start + $kmess * $nCont;
        $out[] = sprintf($base_link, $tmpStart / $kmess + 1, $tmpStart / $kmess + 1);
    }
    if ($start + $kmess * ($neighbors + 1) < $tmpMaxPages) $out[] = '<li class="more btn-quicknext el-icon">..</li>';
    if ($start + $kmess * $neighbors < $tmpMaxPages) $out[] = sprintf($base_link, $tmpMaxPages / $kmess + 1, $tmpMaxPages / $kmess + 1);
    if ($start + $kmess < $total) {
        $display_page = ($start + $kmess) > $total ? $total : ($start / $kmess + 2);
        $out[] = sprintf($base_link, $display_page, '<button type="button" class="btn-next is-last" aria-label="Go to next page" aria-disabled="false" fdprocessedid="o0omj"><i class="el-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024"><path fill="currentColor" d="M340.864 149.312a30.592 30.592 0 0 0 0 42.752L652.736 512 340.864 831.872a30.592 30.592 0 0 0 0 42.752 29.12 29.12 0 0 0 41.728 0L714.24 534.336a32 32 0 0 0 0-44.672L382.592 149.376a29.12 29.12 0 0 0-41.728 0z"></path></svg></i></button>');
    }
    $out[] = '</ul>';
    return implode('', $out);
}
function pagination($url, $start, $total, $kmess)
{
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
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $data = curl_exec($ch);

    curl_close($ch);
    return $data;
}
function check_email($data)
{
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
    return substr(str_shuffle($string), 0, $int);
}
function JsonMsg($status, $msg)
{
    return json_encode(array("status" => $status, "msg" => $msg));
}
function display_service_admin($status)
{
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
    // Kiểm tra xem mật khẩu có chứa các ký tự cụ thể (#, &, /) hay không
    if (preg_match('/[#&\/]/', $password)) {
        return false; // Mật khẩu không hợp lệ
    }
    return true; // Mật khẩu hợp lệ
}
function normalize_phone_number($phone)
{
    $raw = trim((string)$phone);
    if ($raw === '') {
        return '';
    }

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
    $re = '/' . $memo . '\d+/im';
    preg_match_all($re, $des, $matches, PREG_SET_ORDER, 0);
    if (count($matches) == 0)
        return null;
    $orderCode = $matches[0][0];
    $prefixLength = strlen($memo);
    $orderId = intval(substr($orderCode, $prefixLength));
    return $orderId;
}
function create_slug($string)
{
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
    // Seconds
    if ($seconds <= 60) {
        return "$seconds giây trước";
    }
    //Minutes
    else if ($minutes <= 60) {
        return "$minutes phút trước";
    }
    //Hours
    else if ($hours <= 24) {
        return "$hours tiếng trước";
    }
    //Days
    else if ($days <= 7) {
        if ($days == 1) {
            return "Hôm qua";
        } else {
            return "$days ngày trước";
        }
    }
    //Weeks
    else if ($weeks <= 4.3) {
        return "$weeks tuần trước";
    }
    //Months
    else if ($months <= 12) {
        return "$months tháng trước";
    }
    //Years
    else {
        return "$years năm trước";
    }
}

function generate_csrf_token()
{
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = base64_encode(openssl_random_pseudo_bytes(32));
    }
    return $_SESSION["csrf_token"];
}
function checkFormatCard($type, $seri, $pin)
{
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
// Hàm mã hóa AES
function encryptAES($data) {
    $cipherText = openssl_encrypt($data, 'aes-256-cbc', AES_KEY, OPENSSL_RAW_DATA, AES_IV);
    return base64_encode($cipherText);
}

// Hàm giải mã AES
function decryptAES($encryptedData) {
    $decodedData = base64_decode($encryptedData);
    return openssl_decrypt($decodedData, 'aes-256-cbc', AES_KEY, OPENSSL_RAW_DATA, AES_IV);
}

/**
 * Return a local, validated avatar URL or the application default.
 * Only generated files inside upload/avatars are accepted from the database.
 */
function user_avatar_url($userData)
{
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
    if (strncmp($avatarFile, $avatarPrefix, strlen($avatarPrefix)) !== 0) {
        return $defaultAvatar;
    }

    return $avatar;
}

/**
 * Return the frame id embedded in a generated avatar filename.
 * The APNG is displayed as a separate animated layer, so no extra database field is needed.
 */
function user_avatar_frame_id($userData)
{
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
