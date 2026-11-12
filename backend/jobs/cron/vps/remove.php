<?php
// VYNX-FEATURE: VPS_EXPIRY | Entry point CLI cho thu hồi VPS expired quá 7 ngày; không chạy khi truy cập URL bằng trình duyệt.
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
// VYNX-FEATURE: VPS_EXPIRY | Service vòng đời xử lý khóa/đối chiếu checkout trước delete; local giữ lịch sử qua trạng thái terminated.
$summary = vynx_vps_cron_run_remove(
    $db,
    time(),
    static fn($provider) => new TdhostAPI($provider),
    static function (array $vps, TdhostAPI $vpsApi) use ($db, $arrContextOptions) {
        if ($db->site('pass_email_smtp') === '' || $db->site('email_smtp') === '') {
            return;
        }
        // [Mail thu hồi] Thông báo chủ dịch vụ, không chèn mật khẩu VPS vào mail hủy.
        // terminated giữ lịch sử local, khác DELETE hàng trong worker Hosting cũ.
        $vps_user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? LIMIT 1', [(int)$vps['user_id']]);
        if (!$vps_user) {
            return;
        }
        // VYNX-FEATURE: VPS_EXPIRY | Chỉ dựng mail sau xử lý; thông tin user/IP được escape, không đưa mật khẩu VPS vào thông báo này.
        $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body = 'Xin chào <b>' . $escape($vps_user['username'] ?? '') . '</b>,<br><br>';
        $body .= 'Hệ thống thông báo dịch vụ Cloud VPS của bạn (IP: <b>' . $escape($vps['ip_address'] ?? '') . '</b>) đã bị <b>hủy hoàn toàn</b> do quá hạn thanh toán 7 ngày.<br>';
        $body .= 'Lịch sử dịch vụ và thanh toán vẫn được giữ lại trong tài khoản.<br><br>';
        if ($vpsApi->isDemo()) $body .= '<b>Đây là VPS mô phỏng, không có máy chủ thật.</b><br><br>';
        $body .= 'Trân trọng!';

        $siteTitle = (string)$db->site('title');
        $content = vynx_render_basic_email($siteTitle, '', (string)$db->site('theme_color'), 'Thông báo hủy dịch vụ', $body);
        sendCSM($vps_user['email'], $vps_user['username'], 'Dịch vụ Cloud VPS bị hủy - ' . $siteTitle, $content, '');
    }
);

echo 'Remove VPS cron: candidates=' . $summary['candidates']
    . ', processed=' . $summary['processed']
    . ', skipped=' . $summary['skipped']
    . ', provider_failed=' . $summary['provider_failed'] . PHP_EOL;
