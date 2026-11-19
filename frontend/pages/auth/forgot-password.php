<?php
/* VYNX-FEATURE: AUTH_PASSWORD
 * Giao diện yêu cầu khôi phục; logic phát hành/tiêu thụ reset nằm ở backend.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$title = 'Khôi phục tài khoản - ' . $db->site('title');
$captchaEnabled = $db->site('status_captcha') == 1;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/ui-sounds.php'; ?>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/site-analytics.php'; ?>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title) ?></title>

    <meta name="title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars((string)$db->site('keywords'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= DOMAIN ?>">
    <meta property="og:title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:description" content="Quên mật khẩu? Nhập email để nhận liên kết đặt lại mật khẩu mới.">

    <!-- Biểu tượng trên tab trình duyệt -->
    <link rel="icon" href="<?= DOMAIN . $db->site('favicon') ?>" type="image/x-icon" />

    <!-- Mã CSRF để xác thực yêu cầu của phiên -->
    <script>var csrf_token = "<?= generate_csrf_token() ?>";</script>

    <!-- CSS và phông chữ -->
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css" />
    <link rel="stylesheet" href="/assets/css/style.css?v=1768405809" />
    <link rel="stylesheet" href="/assets/css/style-preset.css" />

    <?php if ($captchaEnabled): ?>
    <!-- Cấu hình xác minh reCAPTCHA -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>

    <!-- Nạp thư viện jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Nạp thư viện thông báo SweetAlert2 và FuiToast -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.css" />
    <script src="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.js"></script>

    <style>
        .swal2-popup { background-color: #ffffff !important; }
        .swal2-backdrop-show { background: rgba(0,0,0,0.45) !important; backdrop-filter: blur(3px); }
        @media (max-width: 992px) {
            .login-wrapper { flex-direction: column; }
            .login-left { display: none; }
            .login-right { width: 100%; padding: 30px 15px; }
        }
        .btn-login {
            background: #1e40af;
            color: white;
            font-weight: 600;
        }
        .btn-login:hover {
            background: #1e3a8a;
        }
    </style>
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
    <link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="/assets/css/custom-cursor.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="/assets/css/text-selection.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/text-selection.css') ?>">
</head>
<body>

<button type="button" class="auth-theme-toggle" data-theme-toggle aria-label="Chuyển giao diện">
    <i class="ri-sun-line theme-icon-light" aria-hidden="true"></i>
    <i class="ri-moon-line theme-icon-dark" aria-hidden="true"></i>
</button>

<div id="fui-toast"></div>

<script>
function showMessage(message, type = 'info') {
    if (typeof FuiToast === 'undefined') {
        console.error('FuiToast chưa load');
        return;
    }
    switch (type) {
        case 'success': FuiToast.success(message); break;
        case 'error':   FuiToast.error(message);   break;
        case 'warning': FuiToast.warning(message); break;
        default:        FuiToast.info(message);    break;
    }
}
</script>

<div class="login-wrapper">
    <div class="login-left">
        <img src="/assets/images/atras.png" class="hero-illustration" alt="Hostnix Cloud Illustration">
    </div>

    <div class="login-right">
        <div class="login-box">
            <div class="logo-wrap">
                <img src="<?= $db->site('logo') ?>" class="logo-main" alt=" Logo">
            </div>

            <h2>Khôi phục tài khoản</h2>
            <p>Nhận mã xác nhận tại email đã liên kết với tài khoản.</p>
            <p id="recoveryStatus" role="status" aria-live="polite" style="overflow-wrap:anywhere"></p>

            <form id="forgotForm" method="post">
                <div class="form-group">
                    <label for="email">Email đã liên kết</label>
                    <input type="email" id="email" name="email" placeholder="Nhập email của bạn" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="recoveryMode">Bạn cần khôi phục gì?</label>
                    <select id="recoveryMode" class="form-control" style="width:100%;min-height:44px">
                        <option value="password">Đặt lại mật khẩu</option>
                        <option value="username">Tìm tên đăng nhập</option>
                    </select>
                </div>

                <?php if ($captchaEnabled): ?>
                <div class="mb-4 text-center">
                    <div style="display:inline-block">
                        <div class="g-recaptcha"
                             data-size="compact"
                             data-sitekey="<?= $db->site('site_key') ?>"
                             data-expired-callback="onCaptchaExpired"></div>
                    </div>
                </div>
                <?php endif; ?>

                <button type="submit" id="btnSubmit" class="btn-login w-full">
                    Gửi mã xác nhận
                </button>
            </form>
            <form id="recoverCodeForm" method="post" hidden style="margin-top:24px">
                <div class="form-group">
                    <label for="recoveryCode">Mã xác nhận 6 số</label>
                    <input type="text" id="recoveryCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required placeholder="Nhập mã trong email">
                    <small>Mã có hiệu lực 10 phút, tối đa 5 lần nhập sai.</small>
                </div>
                <div id="recoveryPasswords">
                    <div class="form-group">
                        <label for="recoveryPassword">Mật khẩu mới</label>
                        <input type="password" id="recoveryPassword" autocomplete="new-password" minlength="8" maxlength="128" required placeholder="Từ 8 đến 128 ký tự">
                    </div>
                    <div class="form-group">
                        <label for="recoveryPasswordConfirm">Nhập lại mật khẩu mới</label>
                        <input type="password" id="recoveryPasswordConfirm" autocomplete="new-password" minlength="8" maxlength="128" required>
                    </div>
                </div>
                <button type="submit" id="btnVerifyCode" class="btn-login w-full">Xác nhận</button>
            </form>

            <div class="mt-6 text-center">
                <a href="/login" class="text-blue-600 hover:underline">← Quay lại trang đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<script>
const captchaEnabled = <?= $captchaEnabled ? 'true' : 'false' ?>;

function getCaptchaResponse() {
    return captchaEnabled && typeof grecaptcha !== 'undefined' ? grecaptcha.getResponse() : '';
}

function resetCaptcha() {
    if (captchaEnabled && typeof grecaptcha !== 'undefined') {
        grecaptcha.reset();
    }
}

function onCaptchaExpired() {
    resetCaptcha();
}

$(document).ready(function() {
    let challengeId='';
    let cooldown=0;
    let activeMode='password';
    function status(text,type){$('#recoveryStatus').text(text).attr('data-status',type||'info');}
    $('#email,#recoveryMode').on('input change',function(){challengeId='';$('#recoverCodeForm').prop('hidden',true);$('#recoveryCode,#recoveryPassword,#recoveryPasswordConfirm').val('');});
    $('#forgotForm').on('submit', function(e) {
        e.preventDefault();
        if(Date.now()<cooldown)return;
        const requestedEmail=$('#email').val().trim();
        const requestedMode=$('#recoveryMode').val();

        $('#btnSubmit')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang gửi...')
            .prop('disabled', true);

        $.ajax({
            url: '/model/forgotpassword',
            method: 'POST',
            dataType: 'JSON',
            data: {
                csrf_token: csrf_token,
                email: requestedEmail,
                mode: requestedMode,
                action: 'request_code',
                captcha: getCaptchaResponse()
            },
            success: function(response) {
                if (response.status === 'success') {
                    cooldown=Date.now()+60000;
                    resetCaptcha();
                    if(requestedEmail!==$('#email').val().trim() || requestedMode!==$('#recoveryMode').val()){status('Email hoặc mục khôi phục đã thay đổi. Vui lòng yêu cầu mã mới sau 60 giây.');return;}
                    challengeId=response.challenge_id;activeMode=requestedMode;
                    $('#recoveryPasswords').prop('hidden',activeMode!=='password');
                    $('#recoveryPassword,#recoveryPasswordConfirm').prop('required',activeMode==='password');
                    $('#recoveryCode').val('');$('#recoverCodeForm').prop('hidden',false);
                    status(response.msg,'success');$('#recoveryCode').trigger('focus');
                } else {
                    showMessage(response.msg || 'Không thể gửi yêu cầu. Vui lòng kiểm tra lại.', 'error');
                    resetCaptcha();
                }
            },
            error: function() {
                showMessage('Không thể kết nối máy chủ. Vui lòng thử lại sau!', 'error');
            },
            complete: function() {
                function tick(){const left=Math.ceil((cooldown-Date.now())/1000);$('#btnSubmit').text(left>0?'Gửi lại sau '+left+' giây':'Gửi mã xác nhận').prop('disabled',left>0);if(left>0)setTimeout(tick,1000);}
                tick();
            }
        });
    });
    $('#recoverCodeForm').on('submit',function(event){
        event.preventDefault();
        if(!challengeId){status('Vui lòng yêu cầu mã trước.','error');return;}
        $('#btnVerifyCode').prop('disabled',true).text('Đang xác nhận...');
        $.ajax({url:'/model/forgotpassword',method:'POST',dataType:'json',data:{csrf_token:csrf_token,action:activeMode==='username'?'username_code':'reset_code',challenge_id:challengeId,code:$('#recoveryCode').val(),newpassword:$('#recoveryPassword').val(),renewpassword:$('#recoveryPasswordConfirm').val()},
            success:function(result){
                if(result.status!=='success'){status(result.msg||'Không thể xác nhận mã.','error');return;}
                status(result.msg+' Tên đăng nhập: '+result.username,'success');
                challengeId='';$('#recoverCodeForm').prop('hidden',true);$('#recoveryCode,#recoveryPassword,#recoveryPasswordConfirm').val('');
            },error:function(){status('Không thể kết nối máy chủ. Vui lòng thử lại.','error');},
            complete:function(){$('#btnVerifyCode').prop('disabled',false).text('Xác nhận');}
        });
    });
});
</script>

<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
</body>
</html>
