<?php
// VYNX-FEATURE: SITE_ANALYTICS | Chỉ nạp Google Analytics khi cờ bật và ID đúng mẫu; không đặt API key hay credential backend vào script.
$analyticsId = (string)$db->site('google_analytics_id');
if ((string)$db->site('google_analytics_status') === '1' && preg_match('/^G-[A-Z0-9]+$/', $analyticsId)):
?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($analyticsId, ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag() { dataLayer.push(arguments); }
gtag('js', new Date());
gtag('config', <?= json_encode($analyticsId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
</script>
<?php endif; ?>
