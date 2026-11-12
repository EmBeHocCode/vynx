<?php
/* VYNX-FEATURE: AUTH_PASSWORD
 * Giao diện đặt mật khẩu mới theo link reset; quyền và hạn dùng phải do backend xác minh.
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
$title = 'Đặt lại mật khẩu - ' . $db->site('title');

if (empty($_GET['token'])) {
    new Redirect('/');
    exit;
}
$token = (string)$_GET['token'];
if (!preg_match('/^[a-f0-9]{32,64}$/i', $token)) {
    new Redirect('/');
    exit;
}
$tokenDigest = hash('sha256', $token);

$getUser = $db->get_row_safe('SELECT * FROM `users` WHERE `password_reset_digest` = ? LIMIT 1', [$tokenDigest]);
if (!$getUser && preg_match('/^[a-f0-9]{32}$/i', $token)) {
    $getUser = $db->get_row_safe('SELECT * FROM `users` WHERE `otp` = ? LIMIT 1', [$token]);
}
if (!$getUser) {
    new Redirect('/');
    exit;
}

$resetExpiresAt = !empty($getUser['password_reset_expires_at'])
    ? strtotime((string)$getUser['password_reset_expires_at'])
    : ((int)$getUser['time_session'] + 3600);
if ((empty($getUser['password_reset_digest']) && empty($getUser['otp'])) || $resetExpiresAt <= time()) {
    new Redirect('/');
    exit;
}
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
    <meta name="description" content="Đặt lại mật khẩu mới cho tài khoản của bạn tại <?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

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
        .input-group-text {
            cursor: pointer;
            background: #f8f9fa;
            border-left: none;
        }
        .input-group-text:hover {
            background: #e9ecef;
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

            <h2>Đặt lại mật khẩu</h2>
            <p>Nhập mật khẩu mới để hoàn tất quá trình đặt lại.</p>

            <form id="resetForm" method="post">
                <div class="form-group">
                    <label>Mật khẩu mới</label>
                    <div class="input-group">
                        <input type="password" id="newpassword" name="newpassword" placeholder="Mật khẩu mới (tối thiểu 8 ký tự)" required autocomplete="new-password">
                        <span class="input-group-text" id="toggleNewPass">
                            <i class="bx bx-show" id="eyeNew"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Xác nhận mật khẩu</label>
                    <div class="input-group">
                        <input type="password" id="renewpassword" name="renewpassword" placeholder="Xác nhận mật khẩu" required autocomplete="new-password">
                        <span class="input-group-text" id="toggleConfirmPass">
                            <i class="bx bx-show" id="eyeConfirm"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" id="btnSubmit" class="btn-login w-full">
                    Thay đổi mật khẩu
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="/login" class="text-blue-600 hover:underline">← Quay lại đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Bật/tắt hiển thị mật khẩu
    $('#toggleNewPass').on('click', function() {
        const field = $('#newpassword');
        const icon = $('#eyeNew');
        const isPassword = field.attr('type') === 'password';
        field.attr('type', isPassword ? 'text' : 'password');
        icon.toggleClass('bx-show bx-hide');
    });

    $('#toggleConfirmPass').on('click', function() {
        const field = $('#renewpassword');
        const icon = $('#eyeConfirm');
        const isPassword = field.attr('type') === 'password';
        field.attr('type', isPassword ? 'text' : 'password');
        icon.toggleClass('bx-show bx-hide');
    });

    // Xử lý gửi biểu mẫu
    $('#resetForm').on('submit', function(e) {
        e.preventDefault();

        const newPass = $('#newpassword').val();
        const confirmPass = $('#renewpassword').val();

        if (newPass !== confirmPass) {
            showMessage('Mật khẩu xác nhận không khớp!', 'error');
            return;
        }

        if (newPass.length < 8) {
            showMessage('Mật khẩu phải có ít nhất 8 ký tự!', 'error');
            return;
        }

        $('#btnSubmit')
            .html('<i class="bx bx-loader-alt bx-spin"></i> Đang xử lý...')
            .prop('disabled', true);

        $.ajax({
            url: '/model/forgotpassword',
            method: 'POST',
            dataType: 'JSON',
            data: {
                csrf_token: csrf_token,
                newpassword: newPass,
                renewpassword: confirmPass,
                otp: '<?= $token ?>',
                action: 'change'
            },
            success: function(response) {
                if (response.status === 'success') {
                    showMessage(response.msg || 'Đặt lại mật khẩu thành công!', 'success');
                    setTimeout(() => {
                        location.href = '/login'; 
                    }, 2000);
                } else {
                    showMessage(response.msg || 'Không thể thay đổi mật khẩu. Token có thể đã hết hạn.', 'error');
                }
            },
            error: function() {
                showMessage('Không thể kết nối máy chủ. Vui lòng thử lại sau!', 'error');
            },
            complete: function() {
                $('#btnSubmit')
                    .html('Thay đổi mật khẩu')
                    .prop('disabled', false);
            }
        });
    });
});
</script>

<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
</body>
</html>
