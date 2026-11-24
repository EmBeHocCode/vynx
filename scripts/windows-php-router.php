<?php
/*
 * VYNX-FEATURE: ROUTING_LIMITS | Route tồn tại nhưng thiếu file xử lý
 * Lưu ý: Route có mapping chưa chứng minh target tồn tại hoặc runtime đã đạt.
 */
$root = __DIR__;
if (basename($root) === 'scripts') {
    $root = dirname($root);
}

$_SERVER['DOCUMENT_ROOT'] = $root;
if (is_file($root . '/storage/maintenance.flag')) {
    http_response_code(503);
    header('Retry-After: 60');
    echo 'Hệ thống đang bảo trì, vui lòng thử lại sau 60 giây.';
    return true;
}

$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$path = trim(rawurldecode($requestPath), '/');

// Server PHP tích hợp không tự áp dụng quy tắc chặn file riêng của Apache.
if (preg_match('~(?:^|/)[.]|[\\\\\x00]|^(?:backend|database|db|db-backups|sql-export|scripts|tests|logs|vendor)(?:/|$)|[.](?:sql|ini|env|log|cmd|bat|ps1|bak|zip|gz)$|^sepay-note[.]txt$~i', $path)) {
    http_response_code(403);
    return true;
}

$sendFile = static function (string $file): bool {
    if (!is_file($file)) {
        return false;
    }

    $extension = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'mjs' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'avif' => 'image/avif',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    $type = $mimeTypes[$extension] ?? (function_exists('mime_content_type') ? mime_content_type($file) : null);
    if ($type) {
        header('Content-Type: ' . $type);
    }
    header('Cache-Control: public, max-age=604800');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    return true;
};

if ($path === '') {
    require $root . '/index.php';
    return true;
}

$assetPath = $root . '/frontend/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path);
if (str_starts_with($path, 'assets/') && $sendFile($assetPath)) {
    return true;
}

$directPath = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path);
if (!str_ends_with(strtolower($directPath), '.php') && $sendFile($directPath)) {
    return true;
}

if (str_starts_with($path, 'backend/') || (str_starts_with($path, 'frontend/') && !str_starts_with($path, 'frontend/public/assets/'))) {
    http_response_code(403);
    require $root . '/error-403.html';
    return true;
}

$rules = [
    '#^model/commerce$#' => 'backend/controllers/client/commerce.php',
    '#^customer/cart$#' => 'frontend/pages/account/commerce.php?view=cart',
    '#^customer/orders$#' => 'frontend/pages/account/commerce.php?view=orders',
    '#^customer/orders/([a-f0-9]{32})$#' => 'frontend/pages/account/commerce.php?view=detail&id=$1',
    '#^cpanel/orders$#' => 'frontend/pages/admin/commerce.php',
    '#^cpanel/orders/([a-f0-9]{32})$#' => 'frontend/pages/admin/commerce.php?id=$1',
    '#^reffer/([A-Za-z0-9-]+)$#' => 'frontend/pages/auth/reffer.php?ref=$1',
    '#^verify/([A-Za-z0-9-]+)$#' => 'frontend/pages/auth/verify.php?token=$1',
    '#^home$#' => 'frontend/pages/home/index.php',
    '#^reviews$#' => 'frontend/pages/reviews.php',
    '#^customer/reviews$#' => 'frontend/pages/account/reviews.php',
    '#^cpanel/reviews$#' => 'frontend/pages/admin/reviews.php',
    '#^forum$#' => 'backend/controllers/forum/index.php',
    '#^forum/post/([0-9]+)$#' => 'backend/controllers/forum/detail.php?id=$1',
    '#^user/([0-9]+)$#' => 'frontend/pages/public-profile.php?id=$1',
    '#^profile/([0-9]+)$#' => 'frontend/pages/public-profile.php?id=$1',
    '#^login/google$#' => 'backend/controllers/client/google.php',
    '#^login$#' => 'frontend/pages/auth/login.php',
    '#^forgot-password$#' => 'frontend/pages/auth/forgot-password.php',
    '#^reset-password/([a-zA-Z0-9_-]+)$#' => 'frontend/pages/auth/reset-password.php?token=$1',
    '#^logout$#' => 'frontend/pages/auth/logout.php',
    '#^register$#' => 'frontend/pages/auth/register.php',
    '#^policies/consent$#' => 'frontend/pages/legal/consent.php',
    '#^policies/?$#' => 'frontend/pages/legal/index.php',
    '#^policies/(terms|privacy|payment-refund|service|support)$#' => 'frontend/pages/legal/index.php?doc=$1',
    '#^chinh-sach-bao-mat$#' => 'frontend/pages/legal/index.php?doc=privacy',
    '#^customer/ticket$#' => 'frontend/pages/support/index.php',
    '#^customer/ticket/view/(.*)$#' => 'frontend/pages/support/view.php?id=$1',
    '#^model/ticket/action$#' => 'backend/controllers/client/ticket.php',
    '#^model/notifications$#' => 'backend/controllers/client/notifications.php',
    '#^model/support-chat$#' => 'backend/controllers/public/support_chat.php',
    '#^model/forum/action$#' => 'backend/controllers/forum/action.php',
    '#^customer/profile$#' => 'frontend/pages/account/index.php',
    '#^customer/payments$#' => 'frontend/pages/account/payments.php',
    '#^customer/notifications$#' => 'frontend/pages/account/notifications.php',
    '#^customer/log$#' => 'frontend/pages/account/log.php',
    '#^customer/deposit$#' => 'frontend/pages/account/recharge-history.php?kind=bank',
    '#^customer/card$#' => 'frontend/pages/account/recharge-history.php?kind=card',
    '#^customer/balance$#' => 'frontend/pages/account/balance.php',
    '#^customer/invoice$#' => 'frontend/pages/account/invoice.php',
    '#^customer/security$#' => 'frontend/pages/account/security.php',
    '#^deposit$#' => 'frontend/pages/billing/index.php',
    '#^card$#' => 'frontend/pages/billing/card.php',
    '#^customer/affiliate$#' => 'frontend/pages/account/affiliate.php',
    '#^customer/history/hosting$#' => 'frontend/pages/hosting/history.php',
    '#^customer/history/hosting/dashboard/([0-9]+)$#' => 'frontend/pages/hosting/dashboard.php?id=$1',
    '#^hosting/([0-9]+)$#' => 'frontend/pages/hosting/order.php?id=$1',
    '#^features$#' => 'frontend/pages/features/index.php',
    '#^cron/deposit/check$#' => 'backend/jobs/cron/bank.php',
    '#^api/deposit/card$#' => 'backend/controllers/callbacks/card.php',
    '#^api/sepay/webhook$#' => 'backend/controllers/callbacks/sepay.php',
    '#^api/deposit/status$#' => 'backend/controllers/client/deposit_status.php',
    '#^cron/hosting/expired$#' => 'backend/jobs/cron/hosting/expired.php',
    '#^cron/hosting/remove$#' => 'backend/jobs/cron/hosting/remove.php',
    '#^cron/hosting/extend$#' => 'backend/jobs/cron/hosting/extend.php',
    '#^cron/vps/expired$#' => 'backend/jobs/cron/vps/expired.php',
    '#^cron/vps/remove$#' => 'backend/jobs/cron/vps/remove.php',
    '#^hosting$#' => 'frontend/pages/hosting/index.php',
    '#^vps$#' => 'frontend/pages/vps/index.php',
    '#^customer/history/vps$#' => 'frontend/pages/vps/history.php',
    '#^customer/history/vps/dashboard/([0-9]+)$#' => 'frontend/pages/vps/dashboard.php?id=$1',
    '#^cronjob$#' => 'frontend/pages/cronjob/index.php',
    '#^customer/history/cronjob$#' => 'frontend/pages/cronjob/history.php',
    '#^customer/history/cronjob/dashboard/([0-9]+)$#' => 'frontend/pages/cronjob/dashboard.php?id=$1',
    '#^model/register$#' => 'backend/controllers/client/register.php',
    '#^model/legal/accept$#' => 'backend/controllers/client/legal_acceptance.php',
    '#^model/review-invitation$#' => 'backend/controllers/client/review_invitation.php',
    '#^model/login$#' => 'backend/controllers/client/login.php',
    '#^model/forgotpassword$#' => 'backend/controllers/client/forgotpasword.php',
    '#^model/update/info$#' => 'backend/controllers/client/updateinfo.php',
    '#^model/update/avatar$#' => 'backend/controllers/client/updateavatar.php',
    '#^model/update/features$#' => 'backend/controllers/client/features.php',
    '#^model/update/password$#' => 'backend/controllers/client/updatepassword.php',
    '#^model/authenticator$#' => 'backend/controllers/client/authenticator.php',
    '#^model/order/hosting$#' => 'backend/controllers/client/buyhosting.php',
    '#^model/card$#' => 'backend/controllers/client/card.php',
    '#^model/action/hosting$#' => 'backend/controllers/client/actionhosting.php',
    '#^model/order/vps$#' => 'backend/controllers/client/buyvps.php',
    '#^model/action/vps$#' => 'backend/controllers/client/actionvps.php',
    '#^model/renew/vps$#' => 'backend/controllers/client/renewvps.php',
    '#^model/upgrade/vps$#' => 'backend/controllers/client/upgradevps.php',
    '#^model/order/cronjob$#' => 'backend/controllers/client/buycronjob.php',
    '#^model/action/cronjob$#' => 'backend/controllers/client/actioncronjob.php',
    '#^model/renew/cronjob$#' => 'backend/controllers/client/renewcronjob.php',
    '#^model/total/cash$#' => 'backend/controllers/client/totalcash.php',
    '#^model/client/update$#' => 'backend/controllers/client/update.php',
    '#^model/affiliate/withdraw$#' => 'backend/controllers/client/affiliate_withdraw.php',
    '#^libs/mails/notification$#' => 'backend/mail/notification.php',
    '#^model/admin/delete$#' => 'backend/controllers/admin/delete.php',
    '#^model/admin/update$#' => 'backend/controllers/admin/update.php',
    '#^model/admin/withdraw$#' => 'backend/controllers/admin/withdraw.php',
    '#^model/admin/action/vps$#' => 'backend/controllers/admin/actionvps.php',
    '#^model/admin/hosting$#' => 'backend/controllers/admin/hosting.php',
    '#^model/admin/hosting/add$#' => 'backend/controllers/admin/addhost.php',
    '#^model/admin/hosting/handmade$#' => 'backend/controllers/admin/addhandmadehost.php',
    '#^cpanel/home$#' => 'frontend/pages/admin/index.php',
    '#^model/admin/presentation-data$#' => 'backend/controllers/admin/presentation_data.php',
    '#^cpanel/meow-ai$#' => 'frontend/pages/admin/meow-ai.php',
    '#^model/admin/meow-ai$#' => 'backend/controllers/admin/meow_ai.php',
    '#^cpanel/meow-finance$#' => 'frontend/pages/admin/meow-finance.php',
    '#^model/admin/meow-finance$#' => 'backend/controllers/admin/meow_finance.php',
    '#^model/admin/server-metrics$#' => 'backend/controllers/admin/server_metrics.php',
    '#^cpanel/database/export$#' => 'backend/controllers/admin/database_export.php',
    '#^cpanel/logs$#' => 'frontend/pages/admin/history/logs.php',
    '#^cpanel/transactions$#' => 'frontend/pages/admin/history/transactions.php',
    '#^cpanel/recharge/card$#' => 'frontend/pages/admin/recharge/card.php',
    '#^cpanel/recharge/card/config$#' => 'frontend/pages/admin/recharge/card-config.php',
    '#^cpanel/recharge$#' => 'frontend/pages/admin/recharge/bank.php',
    '#^cpanel/recharge/bank/config$#' => 'frontend/pages/admin/recharge/config.php',
    '#^cpanel/recharge/bank/edit/([0-9]+)$#' => 'frontend/pages/admin/recharge/edit.php?id=$1',
    '#^cpanel/users/list$#' => 'frontend/pages/admin/users/index.php',
    '#^cpanel/user/edit/([0-9]+)$#' => 'frontend/pages/admin/users/edit.php?id=$1',
    '#^cpanel/promotions$#' => 'frontend/pages/admin/recharge/promotions.php',
    '#^cpanel/coupons$#' => 'frontend/pages/admin/recharge/coupons.php',
    '#^cpanel/email-campaigns$#' => 'frontend/pages/admin/email-campaigns.php',
    '#^email/unsubscribe$#' => 'frontend/pages/email-unsubscribe.php',
    '#^cpanel/coupon/edit/([0-9]+)$#' => 'frontend/pages/admin/recharge/edit-coupon.php?id=$1',
    '#^cpanel/affiliate/history$#' => 'frontend/pages/admin/affiliate/history.php',
    '#^cpanel/affiliate/withdraw$#' => 'frontend/pages/admin/affiliate/withdraw.php',
    '#^cpanel/affiliate/config$#' => 'frontend/pages/admin/affiliate/config.php',
    '#^cpanel/cronjob/history$#' => 'frontend/pages/admin/cronjob/history.php',
    '#^cpanel/cronjob/config$#' => 'frontend/pages/admin/cronjob/config.php',
    '#^cpanel/hosting/server$#' => 'frontend/pages/admin/hosting/whm-list.php',
    '#^cpanel/hosting/server/edit/([0-9]+)$#' => 'frontend/pages/admin/hosting/whm-edit.php?id=$1',
    '#^cpanel/hosting/package$#' => 'frontend/pages/admin/hosting/package.php',
    '#^cpanel/hosting/package/edit/([0-9]+)$#' => 'frontend/pages/admin/hosting/package-edit.php?id=$1',
    '#^cpanel/hosting/history$#' => 'frontend/pages/admin/hosting/history.php',
    '#^cpanel/hosting/history/edit/([0-9]+)$#' => 'frontend/pages/admin/hosting/history-edit.php?id=$1',
    '#^cpanel/ticket$#' => 'frontend/pages/admin/ticket/index.php',
    '#^cpanel/ticket/view/(.*)$#' => 'frontend/pages/admin/ticket/view.php?id=$1',
    '#^model/admin/ticket/action$#' => 'backend/controllers/admin/ticket.php',
    '#^model/admin/cronjob/delete$#' => 'backend/controllers/admin/del_cronjob.php',
    '#^cpanel/vps/plan$#' => 'frontend/pages/admin/vps/plan.php',
    '#^cpanel/services/mode$#' => 'frontend/pages/admin/sales-mode.php',
    '#^cpanel/vps/plan/edit/([0-9]+)$#' => 'frontend/pages/admin/vps/edit.php?kind=plan&id=$1',
    '#^cpanel/vps/plan/add$#' => 'frontend/pages/admin/vps/edit.php?kind=plan&id=0',
    '#^cpanel/vps/history/edit/([0-9]+)$#' => 'frontend/pages/admin/vps/edit.php?kind=service&id=$1',
    '#^cpanel/cloudvps/plans$#' => 'frontend/pages/admin/vps/plan.php',
    '#^cpanel/vps/addon$#' => 'frontend/pages/admin/vps/addon.php',
    '#^cpanel/vps/history$#' => 'frontend/pages/admin/vps/history.php',
    '#^cpanel/vps/config$#' => 'frontend/pages/admin/vps/config.php',
    '#^cpanel/vps/reconciliation$#' => 'frontend/pages/admin/vps/reconciliation.php',
    '#^model/admin/vps/reconcile$#' => 'backend/controllers/admin/vps_reconcile.php',
    '#^cpanel/theme$#' => 'frontend/pages/admin/system/theme.php',
    '#^cpanel/settings$#' => 'frontend/pages/admin/system/settings.php',
    '#^cpanel/forum/posts$#' => 'frontend/pages/admin/forum/index.php',
    '#^cpanel/blog/list$#' => 'frontend/pages/admin/forum/index.php',
    '#^cpanel/blog/add$#' => 'frontend/pages/admin/forum/index.php?mode=add',
];

foreach ($rules as $regex => $target) {
    if (!preg_match($regex, $path, $matches)) {
        continue;
    }

    for ($index = 1; $index < count($matches); $index++) {
        $target = str_replace('$' . $index, $matches[$index], $target);
    }

    $targetParts = explode('?', $target, 2);
    if (isset($targetParts[1])) {
        parse_str($targetParts[1], $routeQuery);
        $_GET = array_merge($_GET, $routeQuery);
        $_REQUEST = array_merge($_REQUEST, $routeQuery);
        $_SERVER['QUERY_STRING'] = http_build_query(array_merge($_GET, $routeQuery));
    }

    $targetFile = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $targetParts[0]);
    if (is_file($targetFile)) {
        require $targetFile;
        return true;
    }
}

http_response_code(404);
require $root . '/error-404.html';
return true;
