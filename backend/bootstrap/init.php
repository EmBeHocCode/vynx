<?php
// VYNX-FEATURE: APP_BOOTSTRAP | Khởi tạo dùng chung: đường dẫn, cấu hình, DB, service và danh tính phiên.
// File này có tác dụng phụ khi thực thi; không require trong công cụ phân tích source hoặc gateway DB chỉ đọc.
$projectRoot = realpath(dirname(__DIR__, 2));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Cannot resolve project root.');
}

$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
if (is_file($projectRoot . '/storage/maintenance.flag')) {
    // VYNX-FEATURE: APP_BOOTSTRAP | Cờ bảo trì dừng trước khi kết nối DB; web trả 503/Retry-After, CLI cũng bị dừng.
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
        header('Retry-After: 60');
    }
    exit('Hệ thống đang bảo trì, vui lòng thử lại sau 60 giây.');
}

$projectFolder = basename($projectRoot);
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = '';

if ($projectFolder !== '') {
    // VYNX-FEATURE: APP_ROUTING | Nhận diện chạy dưới thư mục con từ URL/script để không mất prefix ở XAMPP local.
    $folderPath = '/' . $projectFolder;
    if ($requestPath === $folderPath || str_starts_with($requestPath, $folderPath . '/')) {
        $basePath = $folderPath;
    } elseif (str_contains($scriptName, $folderPath . '/')) {
        $basePath = $folderPath;
    }
}

if (!defined('VYNX_BASE_PATH')) {
    define('VYNX_BASE_PATH', $basePath);
}

if (!function_exists('vynx_url')) {
    function vynx_url(?string $path): string
    {
        // VYNX-FEATURE: APP_ROUTING | Chỉ thêm base path cho đường dẫn gốc nội bộ và tránh thêm hai lần.
        // URL ngoài, fragment và các scheme được giữ nguyên; đây không phải hàm lọc URL không tin cậy.
        $path = (string) $path;
        if ($path === '') {
            return VYNX_BASE_PATH !== '' ? VYNX_BASE_PATH : '/';
        }

        if (preg_match('~^(?:[a-z][a-z0-9+.-]*:)?//|^(?:mailto|tel|javascript):|^#~i', $path)) {
            return $path;
        }

        if ($path[0] !== '/') {
            return $path;
        }

        if (VYNX_BASE_PATH !== '' && ($path === VYNX_BASE_PATH || str_starts_with($path, VYNX_BASE_PATH . '/'))) {
            return $path;
        }

        if ($path === '/') {
            return VYNX_BASE_PATH !== '' ? VYNX_BASE_PATH . '/' : '/';
        }

        // [Đường dẫn local và deploy] Chạy thư mục con thì thêm prefix, chạy domain gốc thì prefix rỗng và giữ /home.
        // Đây là dựng URL đúng môi trường, không xác minh người dùng có quyền mở trang đó hay chưa.
        return VYNX_BASE_PATH . $path;
    }
}

if (!function_exists('vynx_rewrite_root_urls')) {
    function vynx_client_config_script(): string
    {
        // VYNX-FEATURE: APP_ROUTING | Xuất base path và helper JS tương ứng để AJAX/link phía client dùng cùng prefix với PHP.
        $basePath = json_encode(VYNX_BASE_PATH, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return '<script>' .
            'window.VYNX_BASE_PATH=' . $basePath . ';' .
            'window.vynxUrl=window.vynxUrl||function(path){' .
                'path=String(path||"");' .
                'var base=window.VYNX_BASE_PATH||"";' .
                'if(!path){return base||"/";}' .
                'if(/^(?:[a-z][a-z0-9+.-]*:)?\\/\\//i.test(path)||/^(?:mailto|tel|javascript):/i.test(path)||path.charAt(0)==="#"){return path;}' .
                'if(path.charAt(0)!=="/"){return path;}' .
                'if(base&&(path===base||path.indexOf(base+"/")===0)){return path;}' .
                'return path==="/"?(base?base+"/":"/"):base+path;' .
            '};' .
        '</script>';
    }

    function vynx_rewrite_root_urls(string $html): string
    {
        // VYNX-FEATURE: APP_ROUTING | Lớp tương thích HTML/JS legacy: chỉ rewrite các nhóm route liệt kê bằng regex.
        // Không phải parser tổng quát; route mới hoặc cú pháp JS khác có thể cần gọi vynx_url/vynxUrl trực tiếp.
        if (VYNX_BASE_PATH === '' || $html === '') {
            return $html;
        }

        $routes = 'assets|upload|model|login|register|forgot-password|reset-password|logout|home|forum|user|profile|customer|cpanel|hosting|vps|deposit|card|policies|features|cronjob|api|cron|libs|reffer|verify|chinh-sach-bao-mat';
        $html = preg_replace_callback(
            '~\b([a-z0-9_-]+)=([\'"])/(?!/)(?:(' . $routes . ')([^\'"]*)?)\2~i',
            static function (array $match): string {
                $attr = $match[1];
                $quote = $match[2];
                $path = '/' . ($match[3] ?? '') . ($match[4] ?? '');
                return $attr . '=' . $quote . htmlspecialchars(vynx_url($path), ENT_QUOTES, 'UTF-8') . $quote;
            },
            $html
        );

        $html = preg_replace_callback(
            '~\b(href|action)=([\'"])/(?:\2)~i',
            static function (array $match): string {
                return $match[1] . '=' . $match[2] . htmlspecialchars(vynx_url('/'), ENT_QUOTES, 'UTF-8') . $match[2];
            },
            $html
        );

        $html = preg_replace_callback(
            '~((?:[(:=,\[\?]|\|\|)\s*)([\'"])/(?!/)((' . $routes . ')(?:[^\'"\r\n<)]*)?)\2~i',
            static function (array $match): string {
                return $match[1] . $match[2] . vynx_url('/' . $match[3]) . $match[2];
            },
            $html
        );

        $html = preg_replace_callback(
            '~((?:window\.)?location\.href\s*=\s*)([\'"])/(?:\2)~i',
            static function (array $match): string {
                return $match[1] . $match[2] . vynx_url('/') . $match[2];
            },
            $html
        );

        if (!str_contains($html, 'window.VYNX_BASE_PATH')) {
            $html = preg_replace('~</head>~i', vynx_client_config_script() . "\n</head>", $html, 1) ?? $html;
        }

        return $html;
    }
}

if (PHP_SAPI !== 'cli' && VYNX_BASE_PATH !== '' && empty($GLOBALS['vynx_url_rewriter_started'])) {
    // VYNX-FEATURE: APP_ROUTING | Chỉ bật buffer rewrite một lần khi chạy web dưới subfolder; JSON/file tải phải chủ động bỏ buffer này.
    $GLOBALS['vynx_url_rewriter_started'] = true;
    ob_start('vynx_rewrite_root_urls');
}

// VYNX-FEATURE: APP_BOOTSTRAP | Nạp phụ thuộc lõi; bí mật lấy từ config phía server, không xuất sang JavaScript.
require_once $projectRoot . '/config.php';
require_once $projectRoot . '/backend/services/presentation_environment.php';
vynx_presentation_request_guard();
require_once $projectRoot . '/backend/services/db.php'; // Nạp lớp làm việc với cơ sở dữ liệu
require_once $projectRoot . '/backend/services/session.php'; // Nạp phần quản lý phiên đăng nhập
require_once $projectRoot . '/backend/services/classdb.php'; // Nạp phần quản lý phiên đăng nhập
require_once $projectRoot . '/backend/services/functions.php'; // Nạp các hàm dùng chung
require_once $projectRoot . '/backend/services/profile.php';
require_once $projectRoot . '/backend/services/auth_security.php';
require_once $projectRoot . '/backend/services/ai_account.php';
require_once $projectRoot . '/backend/services/admin_permissions.php';
require_once $projectRoot . '/backend/services/card_topup.php';
require_once $projectRoot . '/backend/services/presentation_catalog.php';
require_once $projectRoot . '/backend/services/notifications.php';
require_once $projectRoot . '/backend/services/security_alerts.php';
require_once $projectRoot . '/backend/services/email_codes.php';
require_once $projectRoot . '/backend/services/marketing_mail.php';
require_once $projectRoot . '/backend/services/idempotency.php';
require_once $projectRoot . '/backend/services/legal.php';
require_once $projectRoot . '/backend/services/site_settings.php';
require_once $projectRoot . '/backend/services/hosting.php';
require_once $projectRoot . '/backend/services/vps_api.php';
require_once $projectRoot . '/backend/services/agency_api.php';
require_once $projectRoot . '/version.php';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
$db = new DB();
$configuredTimezone = (string)$db->site('timezone');
// VYNX-FEATURE: APP_BOOTSTRAP | Chỉ nhận timezone PHP hợp lệ, đồng thời đặt offset của kết nối MySQL để thống nhất timestamp.
if (in_array($configuredTimezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
    date_default_timezone_set($configuredTimezone);
    $db->query("SET time_zone = '" . date('P') . "'");
}

if (!function_exists('vynx_column_exists')) {
    function vynx_column_exists(DB $db, string $table, string $column): bool
    {
        // VYNX-FEATURE: APP_BOOTSTRAP | Tên bảng/cột phải là identifier đơn giản trước khi ghép câu metadata SQL.
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            return false;
        }
        $row = $db->get_row("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        return !empty($row);
    }
}

if (!function_exists('vynx_index_exists')) {
    function vynx_index_exists(DB $db, string $table, string $index): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $index)) {
            return false;
        }
        $row = $db->get_row("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$index}'");
        return !empty($row);
    }
}

if (!function_exists('vynx_option_exists')) {
    function vynx_option_exists(DB $db, string $key): bool
    {
        $row = $db->get_row_safe("SELECT `id` FROM `options` WHERE `key` = ? LIMIT 1", [$key]);
        return !empty($row);
    }
}

if (!function_exists('vynx_ensure_option_secret')) {
    function vynx_ensure_option_secret(DB $db, string $key): void
    {
        // VYNX-FEATURE: APP_BOOTSTRAP | Chỉ tạo secret option khi thiếu/rỗng; không xoay key đang tồn tại mỗi request.
        $row = $db->get_row_safe("SELECT `id`, `value` FROM `options` WHERE `key` = ? LIMIT 1", [$key]);
        $secret = bin2hex(random_bytes(24));
        if (!$row) {
            $db->query_safe("INSERT INTO `options` (`key`, `value`) VALUES (?, ?)", [$key, $secret]);
            return;
        }

        if (trim((string)($row['value'] ?? '')) === '') {
            $db->update_safe('options', ['value' => $secret], '`key` = ?', [$key]);
        }
    }
}

if (!function_exists('vynx_ensure_runtime_schema')) {
    function vynx_ensure_runtime_schema(DB $db): void
    {
        // VYNX-FEATURE: APP_BOOTSTRAP | Cơ chế tương thích legacy có thể INSERT option và ALTER bảng/index ngay trong request.
        // Không phải migration runner đầy đủ; catch bên dưới nuốt lỗi nên gọi xong không chứng minh schema đã sẵn sàng.
        try {
            vynx_ensure_option_secret($db, 'sepay_webhook_api_key');

            if (!vynx_column_exists($db, 'users', 'avatar')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NULL DEFAULT NULL AFTER `email`");
            }
            if (!vynx_column_exists($db, 'users', 'phone')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(20) DEFAULT NULL AFTER `email`");
            }
            if (!vynx_column_exists($db, 'users', 'cccd')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `cccd` VARCHAR(20) DEFAULT NULL AFTER `phone`");
            }
            if (!vynx_column_exists($db, 'users', 'address')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `address` VARCHAR(255) DEFAULT NULL AFTER `cccd`");
            }
            if (!vynx_column_exists($db, 'users', 'permanent_address')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `permanent_address` VARCHAR(255) DEFAULT NULL AFTER `address`");
            }
            if (!vynx_column_exists($db, 'users', 'profile_visibility')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `profile_visibility` ENUM('public','private') NOT NULL DEFAULT 'public' AFTER `avatar`");
            }
            if (!vynx_column_exists($db, 'users', 'last_activity_at')) {
                $db->query("ALTER TABLE `users` ADD COLUMN `last_activity_at` DATETIME NULL AFTER `noti_extend`");
            }
            if (vynx_column_exists($db, 'users', 'last_activity_at') && !vynx_index_exists($db, 'users', 'idx_users_last_activity')) {
                $db->query("ALTER TABLE `users` ADD INDEX `idx_users_last_activity` (`last_activity_at`)");
            }
        } catch (Throwable $e) {
            // Nếu tài khoản DB bị hạn chế quyền, vẫn cho phần khởi tạo tiếp tục; truy vấn của trang
            // sẽ báo lỗi cụ thể sau đó nếu bảng hoặc cấu trúc dữ liệu cần dùng chưa tồn tại.
        }
    }
}

vynx_ensure_runtime_schema($db);
$is_https = vynx_request_is_https();
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
// VYNX-FEATURE: APP_ROUTING | DOMAIN ghép từ HTTPS/Host request và base path; không phải origin cố định đã xác minh từ cấu hình.
$base_url = ($is_https ? "https" : "http") . "://" . $host . VYNX_BASE_PATH;
define('DOMAIN', $base_url);
define('GOOGLE_APP_ID',$db->site('google_app_id'));
define('GOOGLE_APP_SECRET',$db->site('google_app_secret'));
define('GOOGLE_APP_CALLBACK_URL', DOMAIN . '/login/google');


$date = date('Y/m/d H:i:s', time());
$list_api_stc = [
    'MBBANK' => 'https://api.sieuthicode.net/historyapimbbankv2',
    'BIDV' => 'https://api.sieuthicode.net/historyapibidvv2',
    'VCB' => 'https://api.sieuthicode.net/historyapivcbv2',
    'VIETTIN' => 'https://api.sieuthicode.net/historyapiviettinv2',
    'ACB' => 'https://api.sieuthicode.net/historyapiacbv2',
    'VIETTEL' => 'https://api.sieuthicode.net/historyapiviettelv2',
];
$config_listbank = [
    // VYNX-FEATURE: PAYMENT_CATALOG | Danh sách nhãn hiển thị ngân hàng/ví, không chứng minh từng phương thức đã tích hợp thanh toán.
    'THESIEURE'      => 'Ví THESIEURE.COM',
    'MOMO'      => 'Ví điện tử MOMO',
    'Zalo Pay'      => 'Ví điện tử Zalo Pay',
    'VietinBank' => 'Ngân hàng TMCP Công thương Việt Nam VietinBank',
    'Vietcombank' => 'Ngân hàng TMCP Ngoại Thương Việt Nam Vietcombank',
    'BIDV' => 'Ngân hàng TMCP Đầu tư và Phát triển Việt Nam BIDV',
    'Agribank' => 'Ngân hàng Nông nghiệp và Phát triển Nông thôn Việt Nam Agribank',
    'OCB' => 'Ngân hàng TMCP Phương Đông OCB',
    'MBBank' => 'Ngân hàng TMCP Quân đội MBBank',
    'Techcombank' => 'Ngân hàng TMCP Kỹ thương Việt Nam Techcombank',
    'ACB' => 'Ngân hàng TMCP Á Châu ACB',
    'VPBank' => 'Ngân hàng TMCP Việt Nam Thịnh Vượng VPBank',
    'TPBank' => 'Ngân hàng TMCP Tiên Phong TPBank',
    'Sacombank' => 'Ngân hàng TMCP Sài Gòn Thương Tín Sacombank',
    'HDBank' => 'Ngân hàng TMCP Phát triển Thành phố Hồ Chí Minh HDBank',
    'VietCapitalBank' => 'Ngân hàng TMCP Bản Việt VietCapitalBank',
    'SCB' => 'Ngân hàng TMCP Sài Gòn SCB',
    'VIB' => 'Ngân hàng TMCP Quốc tế Việt Nam VIB',
    'SHB' => 'Ngân hàng TMCP Sài Gòn - Hà Nội SHB',
    'Eximbank' => 'Ngân hàng TMCP Xuất Nhập khẩu Việt Nam Eximbank',
    'MSB' => 'Ngân hàng TMCP Hàng Hải MSB',
    'CAKE' => 'TMCP Việt Nam Thịnh Vượng - Ngân hàng số CAKE by VPBank CAKE',
    'Ubank' => 'TMCP Việt Nam Thịnh Vượng - Ngân hàng số Ubank by VPBank Ubank',
    'SaigonBank' => 'Ngân hàng TMCP Sài Gòn Công Thương SaigonBank',
    'BacABank' => 'Ngân hàng TMCP Bắc Á BacABank',
    'PVcomBank' => 'Ngân hàng TMCP Đại Chúng Việt Nam PVcomBank',
    'Oceanbank' => 'Ngân hàng Thương mại TNHH MTV Đại Dương Oceanbank',
    'NCB' => 'Ngân hàng TMCP Quốc Dân NCB',
    'ShinhanBank' => 'Ngân hàng TNHH MTV Shinhan Việt Nam ShinhanBank',
    'ABBANK' => 'Ngân hàng TMCP An Bình ABBANK',
    'VietABank' => 'Ngân hàng TMCP Việt Á VietABank',
    'NamABank' => 'Ngân hàng TMCP Nam Á NamABank',
    'PGBank' => 'Ngân hàng TMCP Xăng dầu Petrolimex PGBank',
    'VietBank' => 'Ngân hàng TMCP Việt Nam Thương Tín VietBank',
    'BaoVietBank' => 'Ngân hàng TMCP Bảo Việt BaoVietBank',
    'SeABank' => 'Ngân hàng TMCP Đông Nam Á SeABank',
    'COOPBANK' => 'Ngân hàng Hợp tác xã Việt Nam COOPBANK',
    'LienVietPostBank' => 'Ngân hàng TMCP Bưu Điện Liên Việt LienVietPostBank',
    'KienLongBank' => 'Ngân hàng TMCP Kiên Long KienLongBank',
    'KBank' => 'Ngân hàng Đại chúng TNHH Kasikornbank KBank',
    'GPBank' => 'Ngân hàng Thương mại TNHH MTV Dầu Khí Toàn Cầu GPBank',
    'CBBank' => 'Ngân hàng Thương mại TNHH MTV Xây dựng Việt Nam CBBank',
    'CIMB' => 'Ngân hàng TNHH MTV CIMB Việt Nam CIMB',
    'DBSBank' => 'DBS Bank Ltd - Chi nhánh Thành phố Hồ Chí Minh DBSBank',
    'DongABank' => 'Ngân hàng TMCP Đông Á DongABank',
    'KookminHCM' => 'Ngân hàng Kookmin - Chi nhánh Thành phố Hồ Chí Minh KookminHCM',
    'KookminHN' => 'Ngân hàng Kookmin - Chi nhánh Hà Nội KookminHN',
    'Woori' => 'Ngân hàng TNHH MTV Woori Việt Nam Woori',
    'VRB' => 'Ngân hàng Liên doanh Việt - Nga VRB',
    'StandardChartered' => 'Ngân hàng TNHH MTV Standard Chartered Bank Việt Nam StandardChartered',
    'HongLeong' => 'Ngân hàng TNHH MTV Hong Leong Việt Nam HongLeong',
    'HSBC' => 'Ngân hàng TNHH MTV HSBC (Việt Nam) HSBC',
    'IBKHN' => 'Ngân hàng Công nghiệp Hàn Quốc - Chi nhánh Hà Nội IBKHN',
    'IBKHCM' => 'Ngân hàng Công nghiệp Hàn Quốc - Chi nhánh TP. Hồ Chí Minh IBKHCM',
    'IndovinaBank' => 'Ngân hàng TNHH Indovina IndovinaBank',
    'Nonghyup' => 'Ngân hàng Nonghyup - Chi nhánh Hà Nội Nonghyup',
    'UnitedOverseas' => 'Ngân hàng United Overseas - Chi nhánh TP. Hồ Chí Minh UnitedOverseas',
    'PublicBank' => 'Ngân hàng TNHH MTV Public Việt Nam PublicBank',
    'Kasikorn Bank' => 'Kasikorn Bank',
    'Siam Commercial Bank'  => 'Siam Commercial Bank',
    'Bank of Ayudthya'  => 'Bank of Ayudthya',
    'Krungthai Bank'    => 'Krungthai Bank',
    'Bangkok Bank'      => 'Bangkok Bank',
    'ICICI Bank'        => 'ICICI Bank',
    'HDFC Bank'         => 'HDFC Bank',
    'State Bank of India'   => 'State Bank of India',
    'ABA Bank'     => 'ABA Bank Cambodia',
    'Wing Bank' => 'Wing Bank',
    'Maybank'   => 'Maybank',
    'CIMB Clicks Malaysia' => 'CIMB Clicks Malaysia',
    'United Bank for Africa (UBA)'  => 'United Bank for Africa (UBA)',
    'Wise.com'  => 'Wise.com',
    'Binance'   => 'Binance',
    'Bitcoin'   => 'Bitcoin',
    'USDT'      => 'USDT',
    'Payoneer'  => 'Payoneer',
    'Algérie Poste' => 'Algérie Poste',
    'Paysera'       => 'Paysera',
    'Mercado Pago'  => 'Mercado Pago',
    'Banco Inter'   => 'Banco Inter'
    
];
$arrContextOptions=array(
    // VYNX-FEATURE: APP_BOOTSTRAP | Context HTTP legacy tắt kiểm chứng TLS; không mô tả nó như kết nối HTTPS được xác minh an toàn.
    "ssl"=>array(
        "verify_peer"=>false,
        "verify_peer_name"=>false,
    ),
); 
//tạo session
/* VYNX-FLOW: AUTH_LOGIN | BƯỚC 6 - KHÔI PHỤC PHIÊN KHI MỞ /home HOẶC REQUEST KHÁC
 * Sau JSON thành công, trình duyệt đi tới /home và gửi cookie phiên trong phạm vi cookie.
 * Session::start đọc dữ liệu phiên phía server; Session::get lấy tên user đã lưu lúc đăng nhập.
 * Khối dưới tìm lại users rồi gọi vynx_validate_auth_session trong services/auth_security.php.
 * Phiên không hợp lệ thì bỏ danh tính; mỗi trang/API vẫn phải kiểm quyền truy cập riêng.
 * Nhánh remember_me chỉ chạy khi chưa có tên user trong phiên; form /login hiện không gửi remember.
 */
$session = new Session();
// VYNX-FEATURE: AUTH_SESSION | Chuẩn bị cookie trước session_start; remember token chỉ được redeem khi chưa có username phiên.
vynx_prepare_session_cookie();
$session->start();
// Kiểm tra session
// Kiểm tra trạng thái phiên đăng nhập
$user = (string)$session->get();
if ($user === '' && isset($_COOKIE[vynx_remember_cookie_name()])) {
    $rememberedUser = vynx_redeem_remember_token($db, (string)$_COOKIE[vynx_remember_cookie_name()]);
    if ($rememberedUser) {
        $user = (string)$rememberedUser['username'];
    }
}
$onlineUsers = [];
$data_user = [];
if ($user) {
    // Lấy dữ liệu tài khoản
    $data_user = $db->get_row_safe('SELECT * FROM `users` WHERE `username` = ? LIMIT 1', [$user]);
    if ($data_user) {
        if (empty($data_user) || !is_array($data_user)) {
            $data_user = [];
            $user = '';
            unset($_SESSION['user']);
        } else {
            if (!vynx_validate_auth_session($db, (int)$data_user['id'])) {
                // VYNX-FEATURE: AUTH_SESSION | Phiên DB bị thu hồi/hết hạn thì xóa remember cookie và khởi tạo lại phiên ẩn danh.
                vynx_revoke_remember_cookie($db);
                vynx_restart_anonymous_session();
                $data_user = [];
                $user = '';
            }
            vynx_ai_account_guard($data_user);
            // VYNX-FEATURE: AI_ACCOUNT | Danh tính bot còn chịu allowlist route riêng sau kiểm phiên, không kế thừa quyền admin.
            // Lưu trạng thái hoạt động trong DB nhưng giới hạn tần suất ghi, vẫn bảo đảm
            // việc xác định người dùng online trong khoảng năm phút gần nhất.
            // [Ai đang online?] Mốc này giới hạn ghi DB tối đa một lần/phút cho cùng phiên, không UPDATE mỗi lần tải asset/trang.
            // Forum nhìn last_activity_at trong 5 phút để hiển thị online, không phải đo người có thật sự đang nhìn màn hình.
            $lastActivitySync = (int)($_SESSION['last_activity_sync'] ?? 0);
            if ($user !== '' && time() - $lastActivitySync >= 60) {
                // VYNX-FEATURE: USER_PRESENCE | Ghi last_activity_at tối đa một lần/phút mỗi session, phục vụ cửa sổ online 5 phút.
                $db->update_safe('users', [
                    'last_activity_at' => date('Y-m-d H:i:s'),
                ], '`id` = ?', [(int)$data_user['id']]);
                $_SESSION['last_activity_sync'] = time();
                $data_user['last_activity_at'] = date('Y-m-d H:i:s');
            }
        }
    } else {
        $user = '';
        unset($_SESSION['user']);
    }
}
