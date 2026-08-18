<?php
$pageTitle = $pageTitle ?? $site['name'];
$pageDescription = $pageDescription ?? $site['description'];
$bodyClass = $bodyClass ?? '';
$stylesheetPath = $stylesheetPath ?? 'assets/css/vynx-bundle.min.css';
$assetVersion = static function (string $path): string {
    $absolutePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
    return file_exists($absolutePath) ? (string) filemtime($absolutePath) : '1';
};
$requestScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$requestHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$requestPath = strtok((string) ($_SERVER['REQUEST_URI'] ?? VC_BASE_URL), '?') ?: VC_BASE_URL;
$canonicalUrl = $requestScheme . '://' . $requestHost . $requestPath;
$logoUrl = $requestScheme . '://' . $requestHost . vc_url('assets/images/res/vynx-logo.png');
$textFontUrl = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&family=JetBrains+Mono:wght@500&display=swap';
$isLandingStylesheet = $stylesheetPath === 'assets/css/vynx-home.min.css';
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
    <?php if (!$isLandingStylesheet): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="<?= vc_e($textFontUrl) ?>">
        <link href="<?= vc_e($textFontUrl) ?>" rel="stylesheet" media="print" onload="this.media='all'">
        <noscript>
            <link href="<?= vc_e($textFontUrl) ?>" rel="stylesheet">
        </noscript>
    <?php endif; ?>
    <?php if ($isLandingStylesheet): ?>
        <style>
            @font-face{font-family:"Material Symbols Outlined";font-style:normal;font-weight:400;font-display:swap;src:url("<?= vc_e(vc_url('assets/fonts/material-symbols-vynx.woff2')) ?>") format("woff2")}*{box-sizing:border-box}html{overflow-x:hidden;scroll-behavior:smooth}body{margin:0;overflow-x:hidden;background-color:#0a0c11;background-image:radial-gradient(rgba(255,255,255,.05) 1px,transparent 1px);background-size:24px 24px;color:#e2e2e9;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.glass-nav{position:fixed;top:0;z-index:50;width:100%;height:5rem;background:rgba(17,24,39,.85);border-bottom:1px solid rgba(255,255,255,.05);backdrop-filter:blur(16px)}.glass-nav>div{height:100%;max-width:1440px;margin-inline:auto;display:flex;align-items:center;justify-content:space-between;padding-inline:48px}.vynx-header-logo{width:auto;max-width:min(228px,34vw);height:clamp(38px,4vw,44px);display:block;object-fit:contain}.material-symbols-outlined{width:1em;display:inline-block;overflow:hidden;font-family:"Material Symbols Outlined",sans-serif;font-size:24px;line-height:1;letter-spacing:0;white-space:nowrap;font-feature-settings:"liga"}#home{width:100%;max-width:1440px;margin-inline:auto;padding:8rem 48px 5rem}.vynx-hero{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:center;gap:3rem;min-height:70vh;margin-bottom:8rem}.vynx-hero-copy{position:relative;z-index:10;display:flex;flex-direction:column;gap:1.5rem;min-width:0}.glass-card{background:rgba(17,24,39,.7);border:1px solid #263241;backdrop-filter:blur(12px)}.vynx-section{content-visibility:auto;contain-intrinsic-size:720px}.vynx-hero-copy h1{margin:0;color:#e2e2e9;font-size:clamp(2.5rem,5vw,4rem);line-height:1.1;font-weight:800;letter-spacing:0}.vynx-hero-copy p{max-width:36rem;margin:0;color:#e6bcc2;font-size:1.125rem;line-height:1.6}.btn-primary,.btn-secondary{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;border-radius:.5rem;padding:.75rem 2rem;color:#fff;font-weight:700;text-decoration:none}.btn-primary{background:#c90058}.btn-secondary{border:1px solid rgba(255,255,255,.2);background:transparent}.vynx-hero-actions{display:flex;flex-wrap:wrap;gap:1rem;margin-top:1rem}.vynx-trust{display:flex;align-items:center;gap:1.5rem;margin-top:2rem;padding-top:2rem;border-top:1px solid #263241}.vynx-trust span{display:block}.hidden{display:none}.text-transparent{color:transparent}.bg-clip-text{background-clip:text;-webkit-background-clip:text}.bg-gradient-to-r{background-image:linear-gradient(to right,#ff006e,#3cd7ff)}@media (max-width:1023px){.hidden.lg\:block{display:none!important}.lg\:hidden{display:block}.vynx-hero{grid-template-columns:1fr}.glass-card,.glass-nav{backdrop-filter:none;-webkit-backdrop-filter:none}}@media (max-width:560px){.glass-nav>div{padding-inline:16px}.vynx-header-logo{height:36px;max-width:50vw}#home{padding:8rem 16px 5rem}.vynx-hero{min-height:auto;margin-bottom:5rem;overflow:hidden}.vynx-hero-copy{width:320px;max-width:min(100%,calc(100vw - 48px))}.vynx-hero-mobile-break{display:block}.vynx-hero-copy h1{font-size:clamp(2.2rem,9.4vw,2.65rem);line-height:1.08;overflow-wrap:anywhere}.vynx-hero-copy p{width:100%;max-width:100%;font-size:.98rem;overflow-wrap:anywhere}.vynx-hero-actions{display:grid;width:320px;max-width:min(100%,calc(100vw - 48px));grid-template-columns:1fr}.vynx-hero-actions>a{width:100%;max-width:100%}.vynx-trust{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;width:320px;max-width:min(100%,calc(100vw - 48px))}.vynx-trust .text-headline-md{font-size:1.28rem;line-height:1.15}.vynx-trust .text-label-mono{font-size:.68rem;letter-spacing:.04em}}
        </style>
        <link rel="preload" as="style" href="<?= vc_url($stylesheetPath) ?>?v=<?= vc_e($assetVersion($stylesheetPath)) ?>" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="<?= vc_url($stylesheetPath) ?>?v=<?= vc_e($assetVersion($stylesheetPath)) ?>"></noscript>
    <?php else: ?>
        <link rel="stylesheet" href="<?= vc_url($stylesheetPath) ?>?v=<?= vc_e($assetVersion($stylesheetPath)) ?>">
    <?php endif; ?>
</head>
<body class="<?= vc_e($bodyClass) ?>">
