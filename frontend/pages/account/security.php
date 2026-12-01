<?php
/* VYNX-FEATURE: ACCOUNT_SECURITY | Các mục mở riêng; chỉ thao tác POST hợp lệ mới thu hồi phiên. */
$__vynxRoot = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!@$user) { new Redirect('/login'); exit; }

$currentAuthSessionId = (int)($_SESSION['auth_session_id'] ?? 0);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['session_action'])) {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        http_response_code(403); exit('Phiên xác thực không hợp lệ.');
    }
    $action = (string)$_POST['session_action'];
    if ($action === 'revoke_others') {
        vynx_revoke_other_sessions($db, (int)$data_user['id'], $currentAuthSessionId);
    } elseif ($action === 'revoke_one') {
        $targetSessionId = (int)($_POST['session_id'] ?? 0);
        if ($targetSessionId > 0 && $targetSessionId !== $currentAuthSessionId) {
            vynx_revoke_session_by_id($db, (int)$data_user['id'], $targetSessionId);
        }
    }
    header('Location: ' . vynx_url('/customer/security?sessions=updated#login-sessions'), true, 303); exit;
}
$activeAuthSessions = vynx_active_sessions($db, (int)$data_user['id']);
$securityEvents = vynx_security_events_for_user($db, (int)$data_user['id']);
$title = 'Bảo mật và đăng nhập - ' . $db->site('title');
require_once $__vynxRoot . '/frontend/layouts/app/header.php';
$securityEsc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$is2faEnabled = (int)$data_user['status_2fa'] === 1;
// Khi 2FA đã bật, chỉ cần mã OTP để tắt; không hiển thị lại khóa cài đặt ở chế độ này.
$qrCodeUrl = $is2faEnabled ? '' : (new \PragmaRX\Google2FAQRCode\Google2FA())->getQRCodeInline($db->site('title'), $data_user['email'], $data_user['secretkey']);
?>
<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container"><div class="pc-content vynx-page account-page security-page">
    <section><div class="container-fluid"><div class="row g-4">
        <?php require_once $__vynxRoot . '/frontend/layouts/account/menu.php'; ?>
        <div class="col-lg-8 col-md-8">
            <h1 class="settings-heading">Bảo mật và đăng nhập</h1>
            <?php require $__vynxRoot.'/frontend/components/google-auth-notice.php'; ?>
            <?php require $__vynxRoot . '/frontend/components/account-password.php'; ?>

            <details class="settings-disclosure" id="google-account" name="account-security">
                <summary><i class="ri-google-fill settings-disclosure-icon" aria-hidden="true"></i><span class="settings-disclosure-label"><strong>Google</strong><span><?= ($data_user['provider']??'')==='google'&&!empty($data_user['provider_id'])?'Đã liên kết · Có thể đăng nhập bằng Google':'Chưa liên kết · Thêm cách đăng nhập' ?></span></span><i class="ri-arrow-down-s-line settings-disclosure-chevron" aria-hidden="true"></i></summary>
                <div class="settings-disclosure-body">
                    <?php if(($data_user['provider']??'')==='google'&&!empty($data_user['provider_id'])): ?>
                    <p class="mb-0">Google đã liên kết với tài khoản này. Đăng nhập bằng Google vẫn cần mã Authenticator nếu bạn bật 2FA.</p>
                    <?php else: ?>
                    <p class="small text-muted">Xác minh tài khoản hiện tại, sau đó chọn Google có cùng email <?= $securityEsc($data_user['email']) ?>. Mật khẩu và 2FA hiện có được giữ nguyên.</p>
                    <form method="post" action="<?= $securityEsc(vynx_url('/login/google')) ?>" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= $securityEsc(generate_csrf_token()) ?>"><input type="hidden" name="action" value="link">
                        <label class="form-label" for="google-link-password">Mật khẩu hiện tại</label>
                        <input type="password" id="google-link-password" name="current_password" class="form-control modern-input" autocomplete="current-password" required>
                        <?php if($is2faEnabled): ?><label class="form-label mt-2" for="google-link-otp">Mã Authenticator</label><input id="google-link-otp" name="otp" class="form-control modern-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required><?php endif; ?>
                        <button type="submit" class="btn btn-primary mt-3"><i class="ri-google-fill me-1" aria-hidden="true"></i>Xác minh và liên kết Google</button>
                    </form>
                    <?php endif; ?>
                </div>
            </details>

            <details class="settings-disclosure" id="account-2fa" name="account-security">
                <summary><i class="ri-shield-check-line settings-disclosure-icon" aria-hidden="true"></i><span class="settings-disclosure-label"><strong>Xác thực hai bước (2FA)</strong><span><?= $is2faEnabled ? 'Đang bật · Xác nhận bằng ứng dụng Authenticator' : 'Chưa bật · Thêm một lớp bảo vệ tài khoản' ?></span></span><i class="ri-arrow-down-s-line settings-disclosure-chevron" aria-hidden="true"></i></summary>
                <div class="settings-disclosure-body"><div class="<?= $is2faEnabled ? 'settings-form' : 'settings-mfa-grid' ?>">
                    <?php if (!$is2faEnabled): ?>
                    <div>
                        <h2 class="h6 mb-2">1. Thêm tài khoản vào Authenticator</h2>
                        <p class="small text-muted">Quét mã QR bằng Google Authenticator hoặc ứng dụng tương thích.</p>
                        <div class="settings-mfa-qr qr-code-wrapper"><?= $qrCodeUrl ?></div>
                        <p class="small text-muted mb-1">Hoặc nhập khóa thiết lập vào ứng dụng. Không chia sẻ khóa này.</p>
                        <div class="settings-secret"><code id="secretKeyText"><?= $securityEsc($data_user['secretkey']) ?></code><button type="button" class="btn btn-outline-secondary" onclick="copySecurityKey(this)" title="Sao chép khóa thiết lập" aria-label="Sao chép khóa thiết lập"><i class="ri-file-copy-line" aria-hidden="true"></i></button></div>
                    </div>
                    <?php endif; ?>
                    <div>
                        <h2 class="h6 mb-2"><?= $is2faEnabled ? 'Tắt xác thực hai bước' : '2. Xác nhận mã trong ứng dụng' ?></h2>
                        <p class="small text-muted"><?= $is2faEnabled ? 'Nhập mã hiện tại trong ứng dụng Authenticator để xác nhận tắt 2FA.' : 'Nhập mã 6 số do ứng dụng vừa tạo để hoàn tất thiết lập.' ?></p>
                        <form id="formTwoFactor" class="settings-form">
                            <label for="secret" class="form-label">Mã Authenticator</label>
                            <input type="text" id="secret" class="form-control modern-input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="6 chữ số" required>
                            <p id="twoFactorStatus" class="small mt-2" role="status"></p>
                            <button type="submit" id="btnChange" class="btn <?= $is2faEnabled ? 'btn-outline-danger' : 'btn-primary' ?>"><i class="ri-shield-keyhole-line me-1" aria-hidden="true"></i><?= $is2faEnabled ? 'Tắt 2FA' : 'Bật 2FA' ?></button>
                        </form>
                    </div>
                </div></div>
            </details>

            <?php require $__vynxRoot . '/frontend/components/security-events.php'; ?>

            <details class="settings-disclosure" id="login-sessions" name="account-security"<?= ($_GET['sessions'] ?? '') === 'updated' ? ' open' : '' ?>>
                <summary><i class="ri-device-line settings-disclosure-icon" aria-hidden="true"></i><span class="settings-disclosure-label"><strong>Phiên đăng nhập</strong><span><?= count($activeAuthSessions) ?> phiên đang hoạt động</span></span><i class="ri-arrow-down-s-line settings-disclosure-chevron" aria-hidden="true"></i></summary>
                <div class="settings-disclosure-body">
                    <?php if (($_GET['sessions'] ?? '') === 'updated'): ?><p class="alert alert-success py-2" role="status">Đã cập nhật danh sách phiên đăng nhập.</p><?php endif; ?>
                    <div class="settings-row pt-0 mb-3">
                        <div><p class="mt-0">Không nhận ra thiết bị nào? Thu hồi phiên đó hoặc đăng xuất các thiết bị khác.</p></div>
                        <form method="post"><input type="hidden" name="csrf_token" value="<?= $securityEsc(generate_csrf_token()) ?>"><input type="hidden" name="session_action" value="revoke_others"><button type="submit" class="btn btn-outline-danger btn-sm"><i class="ri-logout-box-r-line me-1" aria-hidden="true"></i>Đăng xuất thiết bị khác</button></form>
                    </div>
                    <div class="settings-scroll-list" role="region" aria-label="Danh sách phiên đăng nhập" tabindex="0">
                        <?php if (!$activeAuthSessions): ?><p class="text-muted">Chưa có phiên đăng nhập để hiển thị.</p><?php endif; ?>
                        <?php foreach ($activeAuthSessions as $authSession): $isCurrentSession = (int)$authSession['id'] === $currentAuthSessionId; ?>
                        <div class="settings-session">
                            <div><div class="fw-semibold"><?= $securityEsc($authSession['device_name']) ?><?php if ($isCurrentSession): ?> <span class="badge bg-success">Thiết bị này</span><?php endif; ?></div><div class="text-muted small"><?= $securityEsc($authSession['ip']) ?> · Hoạt động <?= $securityEsc($authSession['last_activity_at']) ?></div></div>
                            <?php if (!$isCurrentSession): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= $securityEsc(generate_csrf_token()) ?>"><input type="hidden" name="session_action" value="revoke_one"><input type="hidden" name="session_id" value="<?= (int)$authSession['id'] ?>"><button type="submit" class="btn btn-outline-secondary btn-sm">Thu hồi</button></form><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </details>
        </div>
    </div></div></section>
</div></div>
<script data-account-script>
function copySecurityKey(button) {
    const element=document.getElementById('secretKeyText');
    if(!element)return;
    const copy=navigator.clipboard&&window.isSecureContext?navigator.clipboard.writeText(element.textContent):Promise.reject();
    copy.then(function(){button.setAttribute('title','Đã sao chép');}).catch(function(){
        const selection=window.getSelection(),range=document.createRange();range.selectNodeContents(element);selection.removeAllRanges();selection.addRange(range);
        showMessage('Khóa đã được chọn. Dùng lệnh Sao chép của thiết bị để sao chép.','info');
    });
}
$(function(){
    $('#formTwoFactor').on('submit',function(event){
        event.preventDefault();const otp=$('#secret').val().trim(),button=$('#btnChange');
        if(button.prop('disabled'))return;
        if(!/^[0-9]{6}$/.test(otp)){$('#twoFactorStatus').text('Vui lòng nhập đủ 6 chữ số.');return;}
        const original=button.html();button.prop('disabled',true).attr('aria-busy','true');$('#twoFactorStatus').text('Đang xác nhận…');
        $.ajax({url:<?= json_encode(vynx_url('/model/authenticator'),JSON_HEX_TAG|JSON_HEX_AMP) ?>,method:'POST',dataType:'json',data:{csrf_token:csrf_token,secret:otp,type:'ChangeGoogle2FA'},
            success:function(result){$('#twoFactorStatus').text(result.msg||'Chưa thể cập nhật 2FA.');if(result.status==='success'){try{sessionStorage.setItem('vynx-security-open','account-2fa');}catch{}location.reload();}},
            error:function(){$('#twoFactorStatus').text('Không thể kết nối máy chủ. Vui lòng thử lại.');},
            complete:function(){button.html(original).prop('disabled',false).attr('aria-busy','false');}
        });
    });
    try{if(sessionStorage.getItem('vynx-security-open')==='account-2fa'){document.getElementById('account-2fa').open=true;sessionStorage.removeItem('vynx-security-open');}}catch{}
});
</script>
<?php require_once $__vynxRoot . '/frontend/layouts/app/footer.php'; ?>
