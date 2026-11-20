<?php
// VYNX-FEATURE: LIST_NAVIGATION | Nạp một lần cho mỗi trang; phiên bản chỉ đổi khi file thực sự được sửa.
$navigationRoot = dirname(__DIR__, 2);
?>
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/list-navigation.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($navigationRoot . '/frontend/public/assets/css/list-navigation.css') ?>">
<script src="<?= htmlspecialchars(vynx_url('/assets/js/list-navigation.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($navigationRoot . '/frontend/public/assets/js/list-navigation.js') ?>" defer></script>
