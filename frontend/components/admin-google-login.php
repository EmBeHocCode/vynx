<?php
// VYNX-FEATURE: AUTH_GOOGLE | Form OAuth chỉ báo secret đã cấu hình hay chưa; tuyệt đối không điền lại secret lưu trong DB vào input.
$googleSecretConfigured = trim((string)$db->site('google_app_secret')) !== '';
// Callback URI lấy từ bootstrap; kiểm cặp Client ID/Secret và quyền ghi thuộc service site_settings khi submit.
?>
<div class="settings-card mb-4" id="google-login-settings">
    <div class="settings-card-header">
        <div class="icon-container"><i class="bx bxl-google" aria-hidden="true"></i></div>
        <span>Đăng nhập Google</span>
    </div>
    <div class="settings-card-body">
        <div class="form-group-custom">
            <label for="google-app-id">Google Client ID</label>
            <input id="google-app-id" type="text" name="google_app_id" value="<?=$settingsField('google_app_id')?>" class="form-control" maxlength="255" autocomplete="off" spellcheck="false">
        </div>
        <div class="form-group-custom">
            <label for="google-app-secret">Google Client Secret</label>
            <input id="google-app-secret" type="password" name="google_app_secret" value="" class="form-control" maxlength="512" autocomplete="new-password" spellcheck="false" aria-describedby="google-secret-state" placeholder="<?=$googleSecretConfigured ? 'Để trống để giữ secret đã lưu' : 'Nhập Client Secret'?>">
            <div id="google-secret-state" class="helper-text"><?=$googleSecretConfigured ? 'Đã lưu secret' : 'Chưa lưu secret'?></div>
        </div>
        <div class="form-group-custom mb-0">
            <label for="google-callback-uri">Callback URI</label>
            <input id="google-callback-uri" type="text" value="<?=htmlspecialchars(GOOGLE_APP_CALLBACK_URL, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?>" class="form-control" readonly>
        </div>
    </div>
</div>
