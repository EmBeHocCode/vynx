<?php
$googleNotice=$_SESSION['google_auth_flash']??null;
unset($_SESSION['google_auth_flash']);
if(is_array($googleNotice)&&(int)($googleNotice['expires_at']??0)>=time()&&is_string($googleNotice['message']??null)):
?>
<div class="alert <?= ($googleNotice['level']??'')==='success'?'alert-success':'alert-info' ?>" role="status">
    <?= htmlspecialchars($googleNotice['message'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>
</div>
<?php endif; ?>
