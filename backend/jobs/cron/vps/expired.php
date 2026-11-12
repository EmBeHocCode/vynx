<?php
// VYNX-FEATURE: VPS_EXPIRY | Entry point chỉ CLI; file tồn tại chưa chứng minh scheduler production đã được cấu hình chạy.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI scheduler only'); }
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once __DIR__ . '/_lifecycle.php';
require_once $__vynxRoot . '/backend/services/auth_email.php';

$arrContextOptions = $arrContextOptions ?? [];
// VYNX-FEATURE: VPS_EXPIRY | Giao thuật toán chọn/khóa/kiểm tra lại VPS và suspend cho _lifecycle.php, không tự lặp SQL tại entry point.
$summary = vynx_vps_cron_run_expired(
    $db,
    time(),
    static fn($provider) => new TdhostAPI($provider),
    static function (array $vps, TdhostAPI $vpsApi) use ($db, $arrContextOptions) {
        if ($db->site('pass_email_smtp') === '' || $db->site('email_smtp') === '') {
            return;
        }
        // [Đúng người nhận mail] Tìm chủ từ dịch vụ đã xử lý, không dùng session của người chạy lịch.
        // Thiếu SMTP/user thì bỏ thông báo, không đảo lại trạng thái hết hạn hoặc cấp máy lần nữa.
        $vps_user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? LIMIT 1', [(int)$vps['user_id']]);
        if (!$vps_user) {
            return;
        }
        // VYNX-FEATURE: VPS_EXPIRY | Callback thông báo sau cập nhật: cần SMTP/user, escape dữ liệu và ghi rõ khi là VPS mô phỏng.
        $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = 'Xin chào <b>' . $escape($vps_user['username'] ?? '') . '</b>,<br><br>';
        $body .= 'Hệ thống thông báo dịch vụ Cloud VPS của bạn (IP: <b>' . $escape($vps['ip_address'] ?? '') . '</b>) đã <b>hết hạn</b> và đang bị tạm khóa.<br>';
        $body .= 'Vui lòng đăng nhập và gia hạn dịch vụ trong vòng 7 ngày để tránh bị xóa dữ liệu vĩnh viễn.<br><br>';
        if ($vpsApi->isDemo()) $body .= '<b>Đây là VPS mô phỏng, không có máy chủ thật.</b><br><br>';
        $body .= 'Trân trọng!';

        $siteTitle = (string)$db->site('title');
        $content = vynx_render_basic_email($siteTitle, '', (string)$db->site('theme_color'), 'Thông báo hết hạn dịch vụ', $body);
        sendCSM($vps_user['email'], $vps_user['username'], 'Dịch vụ Cloud VPS hết hạn - ' . $siteTitle, $content, '');
    }
);

echo 'Expired VPS cron: candidates=' . $summary['candidates']
    . ', processed=' . $summary['processed']
    . ', skipped=' . $summary['skipped']
    . ', provider_failed=' . $summary['provider_failed'] . PHP_EOL;
