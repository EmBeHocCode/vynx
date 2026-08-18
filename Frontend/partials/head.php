<?php
$pageTitle = $pageTitle ?? $site['name'];
$pageDescription = $pageDescription ?? $site['description'];
$bodyClass = $bodyClass ?? '';
$assetVersion = static function (string $path): string {
    $absolutePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
    return file_exists($absolutePath) ? (string) filemtime($absolutePath) : '1';
};
$requestScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$requestHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$requestPath = strtok((string) ($_SERVER['REQUEST_URI'] ?? VC_BASE_URL), '?') ?: VC_BASE_URL;
$canonicalUrl = $requestScheme . '://' . $requestHost . $requestPath;
$logoUrl = $requestScheme . '://' . $requestHost . vc_url('assets/images/res/vynx-logo.png');
?>
<!doctype html>
<html class="dark" lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= vc_e($pageTitle) ?></title>
    <meta name="description" content="<?= vc_e($pageDescription) ?>">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#0a0c11">
    <link rel="canonical" href="<?= vc_e($canonicalUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= vc_e($pageTitle) ?>">
    <meta property="og:description" content="<?= vc_e($pageDescription) ?>">
    <meta property="og:url" content="<?= vc_e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= vc_e($logoUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="<?= vc_url('favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/png" href="<?= vc_url('assets/images/res/vynx-logo.png') ?>">
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="<?= vc_url('assets/js/tailwind-config.js') ?>?v=<?= vc_e($assetVersion('assets/js/tailwind-config.js')) ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&icon_names=account_balance_wallet,account_circle,add_photo_alternate,alternate_email,arrow_back,arrow_forward,auto_awesome,badge,chat,close,cloud,crop,dashboard,database,delete,deployed_code_history,dns,edit,error,expand_more,filter_alt,help,history,home,lock,lock_reset,logout,mail,menu,menu_open,monitoring,payments,person,person_add,receipt_long,rocket_launch,route,search_off,security,shield_person,terminal,upload,verified_user,visibility&display=block" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= vc_url('assets/css/vynx.css') ?>?v=<?= vc_e($assetVersion('assets/css/vynx.css')) ?>">
</head>
<body class="<?= vc_e($bodyClass) ?>">
