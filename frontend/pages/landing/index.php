<?php
$projectRoot = realpath(dirname(__DIR__, 3));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Không thể xác định thư mục dự án.');
}
// Khi Apache viết lại URL cho ứng dụng trong thư mục con, DOCUMENT_ROOT vẫn trỏ về thư mục gốc chung.
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
require_once $projectRoot . '/backend/bootstrap/init.php';
$landingIsAuthenticated = !empty($user) && !empty($data_user);
$landingAccountLabel = $landingIsAuthenticated
    ? (string)(($data_user['provider'] ?? '') === 'google'
        ? ($data_user['name'] ?? $data_user['username'] ?? 'Tài khoản')
        : ($data_user['username'] ?? 'Tài khoản')) : '';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$landingBasePath = rtrim(str_replace('/index.php', '', $scriptName), '/');
if ($landingBasePath === '/') $landingBasePath = '';
$landingUrl = static function (string $path) use ($landingBasePath): string {
    if ($path === '' || preg_match('~^(?:https?:)?//|^#~i', $path)) return $path;
    return $landingBasePath . '/' . ltrim($path, '/');
};
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$landingProductPath = '/home?tab=vps';
$landingContactUrl = trim((string)$db->site('telegram')) ?: $landingUrl('/customer/ticket');
$landingOfficeMapUrl = 'https://maps.app.goo.gl/rsovxwU89SuX1MKKA';
$landingOfficeAddress = 'Thuận Giao, Thuận An, Bình Dương';
$landingLogoUrl = trim((string)($db->site('logo') ?? ''));
if ($landingLogoUrl !== '' && !preg_match('~^(?:https?:)?//~i', $landingLogoUrl)) $landingLogoUrl = $landingUrl($landingLogoUrl);
$landingAvatarUrl = $landingIsAuthenticated ? $landingUrl(user_avatar_url($data_user)) : '';
$landingAvatarFrameUrl = $landingIsAuthenticated ? user_avatar_frame_url($data_user) : '';
$landingAvatarHasFrame = $landingAvatarFrameUrl !== '';
if ($landingAvatarHasFrame) $landingAvatarFrameUrl = $landingUrl($landingAvatarFrameUrl);
$landingTitle = (string)$db->site('title');
$landingDescription = (string)$db->site('description');
$landingFavicon = (string)($db->site('favicon') ?? '');
if ($landingFavicon !== '' && !preg_match('~^(?:https?:)?//~i', $landingFavicon)) $landingFavicon = $landingUrl($landingFavicon);
$landingCssVersion = (string)filemtime($projectRoot . '/frontend/public/assets/css/landing.css');
$landingJsVersion = (string)filemtime($projectRoot . '/frontend/public/assets/js/landing.js');
$landingV2 = true;
$buildPlans = require __DIR__ . '/plan-data.php';
try {
    $vpsApi = new TdhostAPI();
    $landingPlans = $buildPlans($vpsApi->getProducts('vps'), (float)($db->site('vps_profit_margin_percent') ?: 0));
} catch (Throwable $error) {
    $landingPlans = [];
}
foreach ($landingPlans as $planIndex => &$plan) {
    $plan['featured'] = $planIndex === 1;
    $plan['is_demo'] = $plan['demo'];
}
unset($plan);
$landingHasDemo = count(array_filter($landingPlans, static fn($plan) => $plan['demo'])) > 0;
$landingExtraStylesheets[]=['href'=>$landingUrl('/assets/css/reviews.css'),'version'=>filemtime($projectRoot.'/frontend/public/assets/css/reviews.css')];
require $projectRoot . '/frontend/layouts/landing/header.php';
$landingHomeNotice = vynx_home_notice((string)$db->site('notice_home'));
?>
<?php if (trim($landingHomeNotice) !== ''): ?>
<div class="landing-container"><div class="vynx-admin-content" data-admin-content="notice_home"><?= $landingHomeNotice ?></div></div>
<?php endif; ?>
<?php require __DIR__ . '/sections-v2.php'; ?>
</main>
<?php require $projectRoot . '/frontend/layouts/landing/footer.php'; ?>
