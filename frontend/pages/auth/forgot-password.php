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
$title = 'Quên mật khẩu - ' . $db->site('title');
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

            <h2>Quên mật khẩu?</h2>
            <p>Chúng tôi sẽ gửi liên kết đặt lại mật khẩu đến email của bạn.</p>

            <form id="forgotForm" method="post">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="email" name="email" placeholder="Nhập email của bạn" required autocomplete="email">
                </div>

                <?php if ($captchaEnabled): ?>
                <div class="mb-4 text-center">
                    <div style="display:inline-block">
                        <div class="g-recaptcha"
                             data-sitekey="<?= $db->site('site_key') ?>"
                             data-expired-callback="onCaptchaExpired"></div>
                    </div>
                </div>
                <?php endif; ?>

                <button type="submit" id="btnSubmit" class="btn-login w-full">
                    Gửi liên kết đặt lại
                </button>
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
    $('#forgotForm').on('submit', function(e) {
        e.preventDefault();

        $('#btnSubmit')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang gửi...')
            .prop('disabled', true);

        $.ajax({
            url: '/model/forgotpassword',
            method: 'POST',
            dataType: 'JSON',
            data: {
                csrf_token: csrf_token,
                email: $('#email').val().trim(),
                action: 'forgot',
                captcha: getCaptchaResponse()
            },
            success: function(response) {
                if (response.status === 'success') {
                    showMessage(response.msg || 'Đã gửi liên kết đặt lại mật khẩu đến email của bạn!', 'success');
                    setTimeout(() => {
                        location.href = '/'; 
                    }, 2500);
                } else {
                    showMessage(response.msg || 'Không thể gửi yêu cầu. Vui lòng kiểm tra lại.', 'error');
                    resetCaptcha();
                }
            },
            error: function() {
                showMessage('Không thể kết nối máy chủ. Vui lòng thử lại sau!', 'error');
            },
            complete: function() {
                $('#btnSubmit')
                    .html('Gửi liên kết đặt lại')
                    .prop('disabled', false);
            }
        });
    });
});
</script>

<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
</body>
</html>
