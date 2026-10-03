<?= vynx_client_config_script() ?>
<?php foreach (['ui-sounds.js', 'feedback-sounds.js'] as $soundScript): ?>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/' . $soundScript), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/' . $soundScript) ?>"></script>
<?php endforeach; ?>
