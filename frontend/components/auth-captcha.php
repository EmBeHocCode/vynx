<?php // VYNX-FEATURE: AUTH_CAPTCHA | Giữ widget Google thật; chỉ tùy chỉnh lớp bọc, theme và kích thước theo API chính thức. ?>
<section class="auth-captcha-shell" data-auth-captcha data-sitekey="<?= htmlspecialchars((string)$db->site('site_key'),ENT_QUOTES,'UTF-8') ?>" aria-label="Xác minh bảo mật">
    <div class="auth-captcha-heading"><i class="ri-shield-check-line" aria-hidden="true"></i><span>Xác minh bảo mật</span></div>
    <div class="auth-captcha-widget" data-auth-captcha-widget></div>
    <p class="auth-captcha-error" data-auth-captcha-error role="alert" hidden>Chưa tải được xác minh bảo mật. Vui lòng kiểm tra kết nối và tải lại trang.</p>
</section>
