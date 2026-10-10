<?php
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
$root = dirname(__DIR__);
$checks = [];
$html = '<p>&nbsp;</p><h3 style="color:#d02040;font-size:28px">Title</h3><p><br></p><ul><li>&nbsp;</li><li><strong>Bank:</strong> payment.</li></ul><p>&lt;script&gt;literal&lt;/script&gt;</p>';
$document = new DOMDocument();
$document->loadHTML('<textarea>' . htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</textarea>');
$checks['editor round-trip preserves authored HTML and empty blocks'] = $document->getElementsByTagName('textarea')->item(0)->textContent === $html;
$tricky = '</textarea><p title="a&b">&lt;b&gt;</p>';
$document->loadHTML('<textarea>' . htmlspecialchars($tricky, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</textarea>');
$checks['textarea termination, quotes and entities round-trip safely'] = $document->getElementsByTagName('textarea')->length === 1 && $document->getElementsByTagName('textarea')->item(0)->textContent === $tricky;
$home = file_get_contents($root . '/frontend/pages/home/index.php');
$checks['popup uses saved content directly without cleanup or decode'] = str_contains($home, '<?= $homePopupContent ?>') && !str_contains($home, 'home_announcement_content') && !str_contains($home, 'html_entity_decode');
$checks['modal preserves feedback, versioned session and scroll behavior'] = str_contains($home, 'data-vynx-feedback="info"') && str_contains($home, "hash('sha256', \$homePopupContent)") && str_contains($home, 'sessionStorage.setItem(popupStorageKey') && str_contains($home, 'modal-dialog-scrollable');
$settingsPage = file_get_contents($root . '/frontend/pages/admin/system/settings.php');
$checks['ckeditor save submits an explicit settings action'] = substr_count($settingsPage, 'name="settings_action" value="save"') === 3 && str_contains($settingsPage, "(\$_POST['settings_action'] ?? '') === 'save'");
$editor = file_get_contents($root . '/frontend/public/assets/back-end/ckeditor/config.js');
$checks['editor uses the published rich-text baseline'] = str_contains($editor, "config.bodyClass = 'vynx-admin-content'") && str_contains($editor, 'css/admin-content.css');
$checks['admin editor retains custom authored formatting'] = str_contains($editor, 'config.allowedContent = true');
$css = preg_replace('~/\\*.*?\\*/~s', '', file_get_contents($root . '/frontend/public/assets/css/admin-content.css'));
$checks['shared baseline does not force authored colors or hide spacers'] = !str_contains($css, '!important') && !str_contains($css, 'display: none') && !preg_match('/color:\\s*#/', $css);
foreach (['frontend/layouts/app/header.php', 'frontend/layouts/landing/header.php'] as $path) {
    $checks[$path . ' includes shared baseline'] = str_contains(file_get_contents($root . '/' . $path), '/assets/css/admin-content.css');
}
foreach (['notice_home' => 'frontend/pages/home/index.php', 'bank_notice' => 'frontend/pages/billing/index.php', 'card_notice' => 'frontend/pages/billing/card.php', 'page_policy' => 'frontend/pages/legal/index.php'] as $key => $path) {
    $checks[$key . ' has a published content wrapper'] = str_contains(file_get_contents($root . '/' . $path), 'data-admin-content="' . $key . '"');
}
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
