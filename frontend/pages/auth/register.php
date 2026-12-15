<?php
/* VYNX-FEATURE: AUTH_REGISTER
 * Giao diện đăng ký; backend /model/register kiểm tra dữ liệu và tạo tài khoản.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$title = 'Đăng ký - ' . $db->site('title');
$captchaEnabled = true;
?>
<!DOCTYPE html>
<html lang="vi" data-vynx-custom-cursor="off">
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
    <meta property="og:description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:image" content="<?= DOMAIN . $db->site('anhbia') ?>">
    <meta property="twitter:card" content="summary_large_image">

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
    <link rel="stylesheet" href="<?= vynx_url('/assets/css/auth-captcha.css') ?>?v=<?= filemtime($__vynxRoot.'/frontend/public/assets/css/auth-captcha.css') ?>">
    <script src="<?= vynx_url('/assets/js/auth-captcha.js') ?>?v=<?= filemtime($__vynxRoot.'/frontend/public/assets/js/auth-captcha.js') ?>"></script>
    <script src="https://www.google.com/recaptcha/api.js?onload=vynxAuthCaptchaReady&amp;render=explicit&amp;hl=vi" async defer></script>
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
        .auth-register-right { width: min(100%, 980px); }
        .auth-register-box { max-width: 840px; }
        .auth-register-box .logo-wrap { margin-bottom: 18px; }
        .auth-register-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px 16px;
        }
        .auth-register-grid .form-group { margin-bottom: 0; }
        .auth-password-field {
            position: relative;
        }
        .auth-password-field input {
            padding-right: 46px !important;
        }
        .auth-password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            display: inline-grid;
            width: 32px;
            height: 32px;
            place-items: center;
            color: var(--muted-foreground, #64748b);
            background: transparent;
            border: 0;
            border-radius: 999px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-50%);
            transition: opacity 140ms ease, visibility 140ms ease, background-color 140ms ease, color 140ms ease;
        }
        .auth-password-field:focus-within .auth-password-toggle,
        .auth-password-field.is-filled .auth-password-toggle {
            opacity: 1;
            visibility: visible;
        }
        .auth-password-toggle:hover,
        .auth-password-toggle:focus-visible {
            color: var(--primary, #e11d48);
            background: color-mix(in srgb, var(--primary, #e11d48) 10%, transparent);
            outline: none;
        }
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
        @media (max-width: 900px) {
            .auth-register-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575px) {
            .auth-register-grid { grid-template-columns: 1fr; }
            .auth-register-box { max-width: 420px; }
        }
    </style>
    <script src="/assets/js/theme.js?v=<?= time() ?>"></script>
    <link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=<?= time() ?>" />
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

    <div class="login-right auth-register-right">
        <div class="login-box auth-register-box">
            <div class="logo-wrap">
                <img src="<?= $db->site('logo') ?>" class="logo-main" alt=" Logo">
            </div>

            <h2>Đăng ký</h2>
            <p>Tạo tài khoản mới để bắt đầu sử dụng dịch vụ.</p>

            <form id="registerForm" method="post">
                <div class="auth-register-grid">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" name="email" placeholder="tenban@gmail.com" required autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label>Tên tài khoản</label>
                        <input type="text" id="username" name="username" placeholder="Tên đăng nhập" required autocomplete="username">
                    </div>

                    <div class="form-group">
                        <label>Mật khẩu</label>
                        <div class="auth-password-field">
                            <input type="password" id="password" name="password" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                            <button class="auth-password-toggle" type="button" data-password-toggle="#password" aria-label="Hiện mật khẩu" aria-pressed="false">
                                <i class="bx bx-show" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Tên thật</label>
                        <input type="text" id="name" name="name" placeholder="Họ và tên" required autocomplete="name">
                    </div>

                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" id="phone" name="phone" placeholder="+84 888 941 220" required autocomplete="tel" inputmode="tel">
                    </div>

                    <div class="form-group">
                        <label>CCCD</label>
                        <input type="text" id="cccd" name="cccd" placeholder="Không bắt buộc · 12 số nếu bổ sung" autocomplete="off" inputmode="numeric" maxlength="12">
                    </div>

                    <div class="form-group">
                        <label>Địa chỉ liên hệ</label>
                        <input type="text" id="address" name="address" placeholder="Không bắt buộc" autocomplete="street-address" maxlength="255">
                    </div>

                    <div class="form-group">
                        <label>Địa chỉ thường trú</label>
                        <input type="text" id="permanent_address" name="permanent_address" placeholder="Không bắt buộc" autocomplete="street-address" maxlength="255">
                    </div>
                </div>

                <?php if ($captchaEnabled): ?>
                <?php require $__vynxRoot.'/frontend/components/auth-captcha.php'; ?>
                <?php endif; ?>

                <label class="auth-policy-consent" for="accept_policies">
                    <input type="checkbox" id="accept_policies" name="accept_policies" value="1" required>
                    <span>Tôi đồng ý với <a href="/policies/terms" target="_blank" rel="noopener">Điều khoản sử dụng</a> và đã đọc <a href="/policies/privacy" target="_blank" rel="noopener">Chính sách bảo mật</a>.</span>
                </label>

                <label class="auth-policy-consent" for="marketing_requested">
                    <input type="checkbox" id="marketing_requested" name="marketing_requested" value="1">
                    <span>Tôi muốn nhận ưu đãi và mã giảm giá qua email (không bắt buộc, cần xác nhận email sau đăng ký).</span>
                </label>
                <button type="submit" id="btnRegister" class="btn-login">
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="divider">Hoặc</div>

            <button type="button" data-google-entry="<?= htmlspecialchars(vynx_url('/login/google'), ENT_QUOTES, 'UTF-8') ?>" class="google-login" style="width:100%;font:inherit;cursor:pointer;">
                <span class="google-icon"></span>
                Tiếp tục với Google
            </button>
            <p id="google-entry-status" role="status" aria-live="polite" style="font-size:13px;line-height:1.5;"></p>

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
    return captchaEnabled && window.VynxAuthCaptcha ? window.VynxAuthCaptcha.getResponse() : '';
}

function resetCaptcha() {
    if (captchaEnabled && typeof grecaptcha !== 'undefined') {
        window.VynxAuthCaptcha?.reset();
    }
}

function onCaptchaExpired() {
    resetCaptcha();
}

$(document).ready(function() {
    $('[data-password-toggle]').each(function() {
        const toggle = $(this);
        const field = $(toggle.data('password-toggle'));
        const wrapper = field.closest('.auth-password-field');

        function syncPasswordState() {
            wrapper.toggleClass('is-filled', field.val().length > 0);
        }

        field.on('input change', syncPasswordState);
        syncPasswordState();

        toggle.on('click', function() {
            const isPassword = field.attr('type') === 'password';
            field.attr('type', isPassword ? 'text' : 'password').trigger('focus');
            toggle.attr('aria-label', isPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            toggle.attr('aria-pressed', isPassword ? 'true' : 'false');
            toggle.find('i').toggleClass('bx-show bx-hide');
            syncPasswordState();
        });
    });

    // Xử lý gửi biểu mẫu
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
                name: $('#name').val().trim(),
                phone: $('#phone').val().trim(),
                cccd: $('#cccd').val().trim(),
                address: $('#address').val().trim(),
                permanent_address: $('#permanent_address').val().trim(),
                accept_policies: $('#accept_policies').is(':checked') ? 1 : 0,
                marketing_requested: $('#marketing_requested').is(':checked') ? 1 : 0,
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

<script src="<?= vynx_url('/assets/js/auth-google-entry.js') ?>?v=<?= filemtime($__vynxRoot.'/frontend/public/assets/js/auth-google-entry.js') ?>"></script>
</body>
</html>
