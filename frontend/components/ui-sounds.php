<?= /* VYNX-FEATURE: UI_SOUNDS | Nạp base path rồi hai script âm thanh/feedback; tùy chọn bật/tắt do JS quản lý, không phải tác vụ nghiệp vụ. */ vynx_client_config_script() ?>
<?php $vynxDefaultTheme=isset($db)&&$db->site('default_theme')==='light'?'light':'dark'; ?>
<script>window.VYNX_DEFAULT_THEME=<?= json_encode($vynxDefaultTheme) ?>;</script>
<?php foreach (['ui-sounds.js', 'feedback-sounds.js'] as $soundScript): ?>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/' . $soundScript), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/' . $soundScript) ?>"></script>
<?php endforeach; ?>
