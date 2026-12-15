<?php
/* VYNX-FEATURE: AUTH_LOGIN
 * Giao diện đăng nhập; gửi form tới /model/login, không tự xác minh mật khẩu ở trình duyệt.
 *
 * VYNX-FLOW: AUTH_LOGIN | BƯỚC 1 - MỞ TRANG VÀ NHẬP THÔNG TIN
 * Điểm bắt đầu: người dùng mở /login; router đưa yêu cầu vào file này.
 * bootstrap/init.php khôi phục và kiểm tra phiên trước khi dựng giao diện.
 * Nếu đã có $user thì mở hồ sơ khi khách còn thiếu thông tin, hoặc Console; chưa có thì hiện #loginForm.
 * Form chỉ thu thập tên tài khoản, mật khẩu và kết quả CAPTCHA nếu đang bật.
 * Nút hiện/ẩn mật khẩu chỉ đổi cách hiển thị, không kiểm tra mật khẩu.
 * Đọc tiếp: handler #loginForm bên dưới, rồi backend/controllers/client/login.php.
 * Bản giải thích xuyên suốt: docs/LUONG_DANG_NHAP.md.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$loginReturnTo = vynx_login_return_target($_GET['next'] ?? null);

if (!empty($user)) {
    new Redirect(vynx_profile_login_redirect($data_user, $loginReturnTo));
    exit;
}

$title = $db->site('title');
$captchaEnabled = true;
$prefillUsername = '';
$prefillPassword = '';
$hasPendingLogin = false;

// VYNX-FLOW: AUTH_LOGIN | Nhánh sau đăng ký chỉ điền sẵn form từ pending_login rồi xóa giá trị tạm.
// Việc có dữ liệu điền sẵn KHÔNG đăng nhập thay người dùng; vẫn phải bấm nút và qua backend.
if (isset($_GET['registered']) && $_GET['registered'] === '1' && !empty($_SESSION['pending_login'])) {
    $pendingLogin = $_SESSION['pending_login'];
    unset($_SESSION['pending_login']);

    if (is_array($pendingLogin)) {
        $prefillUsername = htmlspecialchars((string) ($pendingLogin['username'] ?? ''), ENT_QUOTES, 'UTF-8');
        $prefillPassword = htmlspecialchars((string) ($pendingLogin['password'] ?? ''), ENT_QUOTES, 'UTF-8');
        $hasPendingLogin = $prefillUsername !== '' && $prefillPassword !== '';
    }
}
//require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>
<!DOCTYPE html>
<html lang="vi" data-vynx-custom-cursor="off">

<head>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/ui-sounds.php'; ?>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/site-analytics.php'; ?>
    <title>Đăng Nhập - <?= htmlspecialchars((string)$title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars((string)$db->site('keywords'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= DOMAIN ?>">
    <meta property="og:title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:image" content="<?= DOMAIN . $db->site('anhbia') ?>">

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= DOMAIN ?>">
    <meta property="twitter:title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="twitter:image" content="<?= DOMAIN . $db->site('anhbia') ?>">

    <meta name="author" content="<?= htmlspecialchars((string)$db->site('author'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <link rel="icon" href="<?= DOMAIN . $db->site('favicon') ?>" type="image/x-icon" />
    <script>
        var csrf_token = "<?= generate_csrf_token() ?>"
    </script>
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
        @media (max-width: 992px) {
            .login-wrapper { flex-direction: column; }
            .login-left { display: none; }
            .login-right { width: 100%; padding: 30px 15px; }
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

    <div class="login-right">
        <div class="login-box">
            <div class="logo-wrap">
                <img src="<?= $db->site('logo') ?>" class="logo-main" alt=" Logo">
            </div>

            <h2>Đăng nhập</h2>
            <p>Đăng nhập tài khoản của bạn để tiếp tục.</p>

            <?php require $__vynxRoot.'/frontend/components/google-auth-notice.php'; ?>
            <form id="loginForm" method="post">
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <input type="text" id="username" name="username" value="<?= $prefillUsername ?>" placeholder="Tên tài khoản" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label>Mật khẩu</label>
                    <div class="auth-password-field">
                        <input type="password" id="password" name="password" value="<?= $prefillPassword ?>" placeholder="Mật khẩu" required autocomplete="current-password">
                        <button class="auth-password-toggle" type="button" data-password-toggle="#password" aria-label="Hiện mật khẩu" aria-pressed="false">
                            <i class="bx bx-show" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="login-actions">
                    <!-- <label><input type="checkbox" id="remember"> Ghi nhớ đăng nhập</label> -->
                    <a href="/forgot-password">Quên tài khoản hoặc mật khẩu?</a>
                </div>

                <?php if ($captchaEnabled): ?>
                <?php require $__vynxRoot.'/frontend/components/auth-captcha.php'; ?>
                <?php endif; ?>

                <button type="submit" id="btnLoginPage" class="btn-login">
                    Đăng nhập
                </button>
            </form>

            <div class="divider">Hoặc đăng nhập với</div>

            <label for="accept_policies" style="display:flex;gap:10px;align-items:flex-start;font-size:13px;line-height:1.6;margin-bottom:14px;">
                <input type="checkbox" id="accept_policies" value="1" style="width:17px;height:17px;flex:0 0 17px;margin-top:3px;">
                <span>Tôi đồng ý <a href="<?= vynx_url('/policies/terms') ?>" target="_blank" rel="noopener">Điều khoản sử dụng</a> và đã đọc <a href="<?= vynx_url('/policies/privacy') ?>" target="_blank" rel="noopener">Chính sách bảo mật</a> để tiếp tục với Google.</span>
            </label>
            <button type="button" data-google-entry="<?= htmlspecialchars(vynx_url('/login/google'), ENT_QUOTES, 'UTF-8') ?>" data-next="<?= htmlspecialchars($loginReturnTo ?? '', ENT_QUOTES, 'UTF-8') ?>" class="google-login" style="width:100%;font:inherit;cursor:pointer;">
                <span class="google-icon"></span>
                Đăng nhập với Google
            </button>
            <p id="google-entry-status" role="status" aria-live="polite" style="font-size:13px;line-height:1.5;"></p>

            <div class="register-link">
                Chưa có tài khoản? <a href="/register">Đăng ký ngay</a>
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
const hasPendingLogin = <?= $hasPendingLogin ? 'true' : 'false' ?>;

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
    const searchParams = new URLSearchParams(window.location.search);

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

    if (searchParams.get('registered') === '1') {
        if (hasPendingLogin) {
            showMessage('Đăng ký thành công! Kiểm tra thông tin và bấm Đăng nhập để tiếp tục.', 'success');
            $('#btnLoginPage').trigger('focus');
        }

        if (window.history.replaceState) {
            window.history.replaceState({}, document.title, '/login');
        }
    }

    /* VYNX-FLOW: AUTH_LOGIN | BƯỚC 2 - BẤM ĐĂNG NHẬP VÀ GỬI REQUEST
     * Chặn submit mặc định để nhận JSON và hiện thông báo ngay trên trang.
     * Khóa nút trong lúc chờ để hạn chế bấm lặp ở giao diện, không phải khóa request phía server.
     * POST /model/login được router chuyển tới backend/controllers/client/login.php.
     * csrf_token được PHP tạo theo phiên; captcha là kết quả widget, backend còn phải xác minh.
     * remember đang bị comment trong form và payload nên giao diện này không gửi tùy chọn đó.
     */
    $("#loginForm").on("submit", function(e) {
        e.preventDefault();

        $('#btnLoginPage')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang xử lý...')
            .prop('disabled', true);

        $.ajax({
            url: "/model/login",
            method: "POST",
            dataType: "JSON",
            data: {
                csrf_token: csrf_token,
                username: $("#username").val().trim(),
                password: $("#password").val(),
                return_to: <?= json_encode($loginReturnTo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                // remember: $('#remember').is(':checked'),   // bật nếu muốn thêm remember me
                captcha: getCaptchaResponse()
            },
            /* VYNX-FLOW: AUTH_LOGIN | BƯỚC 5 - ĐỌC KẾT QUẢ BACKEND
             * Callback success chỉ có nghĩa nhận được phản hồi AJAX hợp lệ, chưa chắc đăng nhập đúng.
             * status=success: backend đã lập phiên, đợi 1,2 giây rồi chuyển /home.
             * status=verify: mới đúng mật khẩu, đợi 2 giây rồi mở trang nhập mã 2FA.
             * Trạng thái khác: báo lỗi và ở lại form; callback complete mở lại nút.
             * Callback error bên dưới dành cho lỗi HTTP/kết nối/đọc JSON, không phải nhánh sai mật khẩu.
             */
            success: function(response) {
                if (response.status === 'success') {
                    showMessage(response.msg || 'Đăng nhập thành công!', 'success');
                    setTimeout(() => {
                        location.href = response.redirect || '/home';
                    }, 1200);
                } 
                else if (response.status === 'verify') {
                    showMessage(response.msg || 'Vui lòng xác thực thêm', 'warning');
                    setTimeout(() => {
                        location.href = response.url || '/';
                    }, 2000);
                } 
                else {
                    showMessage(response.msg || 'Thông tin đăng nhập không đúng', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Login AJAX error:', {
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
                $('#btnLoginPage')
                    .html('Đăng nhập')
                    .prop('disabled', false);
            }
        });
    });
});
</script>

<script src="<?= vynx_url('/assets/js/auth-google-entry.js') ?>?v=<?= filemtime($__vynxRoot.'/frontend/public/assets/js/auth-google-entry.js') ?>"></script>
</body>
</html>
