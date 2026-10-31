<?php
$projectRoot = realpath(dirname(__DIR__, 2));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Cannot resolve project root.');
}

$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
if (is_file($projectRoot . '/storage/maintenance.flag')) {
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

        return VYNX_BASE_PATH . $path;
    }
}

if (!function_exists('vynx_rewrite_root_urls')) {
    function vynx_client_config_script(): string
    {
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
    $GLOBALS['vynx_url_rewriter_started'] = true;
    ob_start('vynx_rewrite_root_urls');
}

// Require core PHP libraries.
require_once $projectRoot . '/config.php';
require_once $projectRoot . '/backend/services/db.php'; // Database
require_once $projectRoot . '/backend/services/session.php'; // Session
require_once $projectRoot . '/backend/services/classdb.php'; // Session
require_once $projectRoot . '/backend/services/functions.php'; // Base functions
require_once $projectRoot . '/backend/services/profile.php';
require_once $projectRoot . '/backend/services/auth_security.php';
require_once $projectRoot . '/backend/services/ai_account.php';
require_once $projectRoot . '/backend/services/admin_permissions.php';
require_once $projectRoot . '/backend/services/card_topup.php';
require_once $projectRoot . '/backend/services/notifications.php';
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
if (in_array($configuredTimezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
    date_default_timezone_set($configuredTimezone);
    $db->query("SET time_zone = '" . date('P') . "'");
}

if (!function_exists('vynx_column_exists')) {
    function vynx_column_exists(DB $db, string $table, string $column): bool
    {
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
            // Keep bootstrap resilient on restricted database users; the original page
            // query will still show the concrete database error if the schema is absent.
        }
    }
}

vynx_ensure_runtime_schema($db);
$is_https = vynx_request_is_https();
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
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
    "ssl"=>array(
        "verify_peer"=>false,
        "verify_peer_name"=>false,
    ),
); 
//tạo session
$session = new Session();
vynx_prepare_session_cookie();
$session->start();
// Kiểm tra session
// Check session
$user = (string)$session->get();
if ($user === '' && isset($_COOKIE['remember_me'])) {
    $rememberedUser = vynx_redeem_remember_token($db, (string)$_COOKIE['remember_me']);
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
                vynx_revoke_remember_cookie($db);
                vynx_restart_anonymous_session();
                $data_user = [];
                $user = '';
            }
            vynx_ai_account_guard($data_user);
            // Presence is stored in the database; throttle writes while keeping
            // the five-minute online window accurate.
            $lastActivitySync = (int)($_SESSION['last_activity_sync'] ?? 0);
            if ($user !== '' && time() - $lastActivitySync >= 60) {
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
