<?php
/* VYNX-FEATURE: ACCOUNT_SECURITY
 * Giao diện bước xác minh 2FA; không đồng nghĩa người dùng đã hoàn tất đăng nhập.
 *
 * VYNX-FLOW: AUTH_LOGIN | BƯỚC 4B - NHẬP MÃ XÁC THỰC HAI BƯỚC
 * Được mở sau status=verify ở form đăng nhập; URL /verify/<token> xác định tài khoản cần xác minh.
 * Có URL này không có nghĩa được đăng nhập: backend còn kiểm tra pending_2fa của cùng phiên.
 * Người dùng nhập 6 số từ ứng dụng xác thực; JavaScript gộp và gửi /model/authenticator.
 * Đọc tiếp nhánh type=VerifyGoogle2FA trong backend/controllers/client/authenticator.php.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (isset($_GET['token'])) {
    $token = Anti_xss($_GET['token']);
    if (!$row = $db->get_row("SELECT * FROM `users` WHERE `token` = '" . $token . "' ")) {
        new Redirect('/');
    }
} else {
    new Redirect('/');
}

$title = 'Xác minh 2 bước - ' . $db->site('title');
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

    <!-- Thông tin mô tả trang cho công cụ tìm kiếm -->
    <meta name="title" content="<?= htmlspecialchars($db->site('title')) ?>">
    <meta name="description" content="Xác thực hai yếu tố (2FA) để bảo mật đăng nhập tài khoản của bạn">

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

    <!-- Nạp thư viện thông báo FuiToast -->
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
        .input-group {
            position: relative;
        }
        .input-group input {
            padding-right: 40px;
        }
        .otp-inputs {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 1.5rem;
        }
        .otp-inputs input {
            width: 100%;
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            height: 60px;
            max-width: 60px;
            border: 2px solid #d1d5db;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .otp-inputs input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
            outline: none;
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
    <!-- Bên trái: hình minh họa -->
    <div class="login-left">
        <img src="/assets/images/atras.png" class="hero-illustration" alt="Hostnix Cloud Security Illustration">
    </div>

    <!-- Bên phải: biểu mẫu xác minh hai bước -->
    <div class="login-right">
        <div class="login-box">
            <!-- Ảnh logo -->
            <div class="logo-wrap">
                <img src="<?= $db->site('logo') ?>" class="logo-main" alt="Hostnix Logo">
            </div>

            <h2>Xác thực 2 bước</h2>
            <p>Nhập mã xác minh từ ứng dụng Google Authenticator (hoặc Authy) để tiếp tục đăng nhập.</p>

            <form id="verifyForm" method="post">
                <!-- 6 ô nhập mã OTP -->
                <div class="otp-inputs">
                    <input type="text" maxlength="1" class="otp-digit" id="digit1" autocomplete="off" autofocus>
                    <input type="text" maxlength="1" class="otp-digit" id="digit2" autocomplete="off">
                    <input type="text" maxlength="1" class="otp-digit" id="digit3" autocomplete="off">
                    <input type="text" maxlength="1" class="otp-digit" id="digit4" autocomplete="off">
                    <input type="text" maxlength="1" class="otp-digit" id="digit5" autocomplete="off">
                    <input type="text" maxlength="1" class="otp-digit" id="digit6" autocomplete="off">
                </div>

                <!-- Hidden field để gộp mã -->
                <input type="hidden" name="secret" id="secret" value="">

                <?php if ($captchaEnabled): ?>
                <!-- Cấu hình xác minh reCAPTCHA -->
                <div class="mb-6 text-center">
                    <div style="display:inline-block">
                        <div class="g-recaptcha"
                             data-sitekey="<?= $db->site('site_key') ?>"
                             data-expired-callback="onCaptchaExpired"></div>
                    </div>
                </div>
                <?php endif; ?>

                <button type="submit" id="btnVerify" class="btn-login w-full">
                    Xác nhận
                </button>
            </form>

            <div class="mt-6 text-center text-sm">
                <p class="text-gray-600">
                    Mất thiết bị? <a href="/forgot-password" class="text-blue-600 hover:underline">Khôi phục tài khoản</a>
                </p>
                <p class="mt-2">
                    <a href="/login" class="text-blue-600 hover:underline">← Quay lại đăng nhập</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
var token = '<?= $token ?>';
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

// Xử lý nhập OTP tự động chuyển ô
$(document).ready(function() {
    const digits = $('.otp-digit');

    digits.on('input', function() {
        const value = $(this).val();
        if (value.length === 1) {
            const next = $(this).next('.otp-digit');
            if (next.length) {
                next.focus();
            }
        }
    });

    digits.on('keydown', function(e) {
        if (e.key === 'Backspace' && $(this).val() === '') {
            const prev = $(this).prev('.otp-digit');
            if (prev.length) {
                prev.focus();
            }
        }
    });

    // Tự động focus ô đầu tiên
    $('#digit1').focus();

    /* VYNX-FLOW: AUTH_LOGIN | 4B.1 - GỘP OTP VÀ GỬI VỀ BACKEND
     * secret bên dưới là MÃ OTP người dùng nhập, không phải khóa bí mật tạo OTP (users.secretkey).
     * Kiểm tra 6 chữ số ở trình duyệt chỉ giúp nhập đúng định dạng; server mới xác minh mã thật.
     * type=VerifyGoogle2FA chọn nhánh hoàn tất đăng nhập, không chọn nhánh bật/tắt cài đặt 2FA.
     * status=success mới chuyển /home sau 1,5 giây; lỗi nghiệp vụ thì xóa ô nhập để thử lại.
     */
    // Gộp 6 chữ số thành 1 mã khi submit
    $('#verifyForm').on('submit', function(e) {
        e.preventDefault();

        let secret = '';
        $('.otp-digit').each(function() {
            secret += $(this).val();
        });

        $('#secret').val(secret.trim());

        if (secret.length !== 6 || !/^\d{6}$/.test(secret)) {
            showMessage('Vui lòng nhập đủ 6 chữ số!', 'error');
            return;
        }

        $('#btnVerify')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang xác minh...')
            .prop('disabled', true);

        $.ajax({
            url: '/model/authenticator',
            method: 'POST',
            dataType: 'JSON',
            data: {
                csrf_token: csrf_token,
                secret: secret,
                token: token,
                type: 'VerifyGoogle2FA',
                captcha: getCaptchaResponse()
            },
            success: function(response) {
                if (response.status === 'success') {
                    showMessage(response.msg || 'Xác thực thành công!', 'success');
                    setTimeout(() => {
                        location.href = response.redirect || '/home';
                    }, 1500);
                } else {
                    showMessage(response.msg || 'Mã xác thực không đúng hoặc đã hết hạn!', 'error');
                    resetCaptcha();
                    // Reset các ô nhập
                    $('.otp-digit').val('').first().focus();
                }
            },
            error: function() {
                showMessage('Không thể kết nối máy chủ. Vui lòng thử lại!', 'error');
            },
            complete: function() {
                $('#btnVerify')
                    .html('Xác nhận')
                    .prop('disabled', false);
            }
        });
    });
});
</script>

<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
</body>
</html>
