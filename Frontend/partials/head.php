<?php
$pageTitle = $pageTitle ?? $site['name'];
$pageDescription = $pageDescription ?? $site['description'];
$bodyClass = $bodyClass ?? '';
$assetVersion = static function (string $path): string {
    $absolutePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
    return file_exists($absolutePath) ? (string) filemtime($absolutePath) : '1';
};
?>
<!doctype html>
<html class="dark" lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= vc_e($pageTitle) ?></title>
    <meta name="description" content="<?= vc_e($pageDescription) ?>">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="<?= vc_url('assets/js/tailwind-config.js') ?>?v=<?= vc_e($assetVersion('assets/js/tailwind-config.js')) ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= vc_url('assets/css/vynx.css') ?>?v=<?= vc_e($assetVersion('assets/css/vynx.css')) ?>">
</head>
<body class="<?= vc_e($bodyClass) ?>">
