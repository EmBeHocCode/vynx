<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/bootstrap/init.php');
$title = 'Đăng ký - ' . $db->site('title');
$captchaEnabled = $db->site('status_captcha') == 1;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title) ?></title>

    <meta name="title" content="<?= htmlspecialchars($db->site('title')) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($db->site('keywords')) ?>">
    <meta name="description" content="<?= htmlspecialchars($db->site('description')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= DOMAIN ?>">
    <meta property="og:title" content="<?= htmlspecialchars($db->site('title')) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($db->site('description')) ?>">
    <meta property="og:image" content="<?= DOMAIN . $db->site('anhbia') ?>">
    <meta property="twitter:card" content="summary_large_image">

    <!-- Favicon -->
    <link rel="icon" href="<?= DOMAIN . $db->site('favicon') ?>" type="image/x-icon" />

    <!-- CSRF Token -->
    <script>var csrf_token = "<?= generate_csrf_token() ?>";</script>

    <!-- CSS & Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css" />
    <link rel="stylesheet" href="/assets/css/style.css?v=1768405809" />
    <link rel="stylesheet" href="/assets/css/style-preset.css" />

    <?php if ($captchaEnabled): ?>
    <!-- reCAPTCHA -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- SweetAlert2 + FuiToast -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.css" />
    <script src="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.js"></script>

    <style>
        .swal2-popup { background-color: #ffffff !important; }
        .swal2-backdrop-show { background: rgba(0,0,0,0.45) !important; backdrop-filter: blur(3px); }
        .google-login .google-icon {
            display: inline-block;
            width: 20px;
            height: 20px;
            background: url('https://www.google.com/favicon.ico') center/cover no-repeat;
            margin-right: 8px;
        }
        @media (max-width: 992px) {
            .login-wrapper { flex-direction: column; }
            .login-left { display: none; }
            .login-right { width: 100%; padding: 30px 15px; }
        }
        .input-group-text { cursor: pointer; background: #f8f9fa; border-left: none; }
        .input-group-text:hover { background: #e9ecef; }
        .auth-policy-consent {
            display: grid;
            grid-template-columns: 18px 1fr;
            gap: 10px;
            align-items: start;
            margin: 4px 0 18px;
            color: var(--muted-foreground, #64748b);
            font-size: 13px;
            line-height: 1.55;
        }
        .auth-policy-consent input {
            width: 17px;
            height: 17px;
            margin: 2px 0 0;
            accent-color: var(--primary, #e11d48);
        }
        .auth-policy-consent a { color: var(--foreground, #171717); font-weight: 650; }
        .auth-policy-consent input:focus-visible { outline: 3px solid rgba(225, 29, 72, .25); outline-offset: 3px; }
        .auth-legal-links {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px 12px;
            margin-top: 14px;
            font-size: 12px;
        }
        .auth-legal-links a { color: var(--muted-foreground, #64748b); text-decoration: none; }
        .auth-legal-links a:hover { color: var(--primary, #e11d48); text-decoration: underline; }
    </style>
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
    <link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="/assets/css/custom-cursor.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="/assets/css/console-legal-consent.css?v=<?= time() ?>" />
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

            <h2>Đăng ký</h2>
            <p>Tạo tài khoản mới để bắt đầu sử dụng dịch vụ.</p>

            <form id="registerForm" method="post">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="email" name="email" placeholder="Ví dụ: tenban@gmail.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label>Tên tài khoản</label>
                    <input type="text" id="username" name="username" placeholder="Tên đăng nhập" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" placeholder="Mật khẩu (tối thiểu 8 ký tự)" required autocomplete="new-password">
                        <span class="input-group-text" id="togglePassword">
                            <i class="bx bx-show" id="eyeIcon"></i>
                        </span>
                    </div>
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

                <label class="auth-policy-consent" for="accept_policies">
                    <input type="checkbox" id="accept_policies" name="accept_policies" value="1" required>
                    <span>Tôi đồng ý với <a href="/policies/terms" target="_blank" rel="noopener">Điều khoản sử dụng</a> và đã đọc <a href="/policies/privacy" target="_blank" rel="noopener">Chính sách bảo mật</a>.</span>
                </label>

                <button type="submit" id="btnRegister" class="btn-login">
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="divider">Hoặc</div>

            <a href="/login/google" class="google-login">
                <span class="google-icon"></span>
                Tiếp tục với Google
            </a>

            <div class="register-link mt-4 text-center">
                Đã có tài khoản? <a href="/login">Đăng nhập ngay</a>
            </div>
            <nav class="auth-legal-links" aria-label="Chính sách Vynx">
                <a href="/policies/terms">Điều khoản</a>
                <a href="/policies/privacy">Bảo mật</a>
                <a href="/policies/support">SLA & hỗ trợ</a>
            </nav>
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
    // Toggle password visibility
    $('#togglePassword').on('click', function() {
        const passwordField = $('#password');
        const eyeIcon = $('#eyeIcon');
        const isPassword = passwordField.attr('type') === 'password';
        passwordField.attr('type', isPassword ? 'text' : 'password');
        eyeIcon.toggleClass('bx-show bx-hide');
    });

    // Form submit
    $('#registerForm').on('submit', function(e) {
        e.preventDefault();

        $('#btnRegister')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang xử lý...')
            .prop('disabled', true);

        $.ajax({
            url: '/model/register',
            method: 'POST',
            dataType: 'JSON',
            data: {
                csrf_token: csrf_token,
                email: $('#email').val().trim(),
                username: $('#username').val().trim(),
                password: $('#password').val(),
                accept_policies: $('#accept_policies').is(':checked') ? 1 : 0,
                captcha: getCaptchaResponse()
            },
            success: function(response) {
                if (response.status === 'success') {
                    showMessage(response.msg || 'Đăng ký thành công! Đang chuyển đến trang đăng nhập.', 'success');
                    setTimeout(() => {
                        location.href = '/login?registered=1';
                    }, 1800);
                } else {
                    showMessage(response.msg || 'Có lỗi xảy ra, vui lòng kiểm tra lại', 'error');
                    resetCaptcha();
                }
            },
            error: function(xhr, status, error) {
                console.error('Register AJAX error:', {
                    httpStatus: xhr.status,
                    status: status,
                    error: error,
                    responseText: xhr.responseText
                });

                let message = 'Không thể kết nối máy chủ. Vui lòng thử lại sau!';
                if (xhr.responseJSON && xhr.responseJSON.msg) {
                    message = xhr.responseJSON.msg;
                } else if (xhr.responseText) {
                    message = 'Lỗi máy chủ: ' + xhr.responseText.replace(/<[^>]*>/g, '').trim().substring(0, 200);
                }

                showMessage(message, 'error');
                resetCaptcha();
            },
            complete: function() {
                $('#btnRegister')
                    .html('Đăng ký tài khoản')
                    .prop('disabled', false);
            }
        });
    });
});
</script>

<?php require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/legal/guest-policy-gate.php'; ?>
<script src="/assets/js/console-legal-consent.js?v=<?= time() ?>"></script>
<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
</body>
</html>
