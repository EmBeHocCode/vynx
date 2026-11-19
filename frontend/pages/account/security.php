<?php
/*
 * VYNX-FEATURE: ACCOUNT_SECURITY | 2FA, thiết bị và thu hồi phiên
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!@$user) {
    new Redirect('/login');
    exit;
}

$currentAuthSessionId = (int)($_SESSION['auth_session_id'] ?? 0);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['session_action'])) {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        http_response_code(403);
        exit('Phiên xác thực không hợp lệ.');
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
    header('Location: ' . vynx_url('/customer/security?sessions=updated'), true, 303);
    exit;
}
$activeAuthSessions = vynx_active_sessions($db, (int)$data_user['id']);
$securityEvents = vynx_security_events_for_user($db, (int)$data_user['id']);

$title = "Thiết lập bảo mật - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

use PragmaRX\Google2FAQRCode\Google2FA;
$google2fa = new Google2FA();
$qrCodeUrl = $google2fa->getQRCodeInline(
    $db->site('title'),
    $data_user['email'],
    $data_user['secretkey']
);
?>

<style>
    .profile-card {
        border-radius: 16px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        background: #fff;
    }
    .profile-header {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        border-radius: 16px 16px 0 0;
        padding: 30px 20px;
        color: white;
        position: relative;
    }
    .modern-input {
        border-radius: 10px;
        padding: 12px 15px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        transition: all 0.3s ease;
        text-align: center;
        letter-spacing: 2px;
        font-weight: 600;
    }
    .modern-input:focus {
        background: #fff;
        border-color: #04a9f5;
        box-shadow: 0 0 0 4px rgba(4, 169, 245, 0.1);
    }
    .premium-btn {
        border-radius: 10px;
        padding: 14px 20px;
        font-weight: 700;
        border: none;
        transition: all 0.3s ease;
    }
    .btn-2fa-activate {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        color: #fff;
        box-shadow: 0 4px 15px rgba(4, 169, 245, 0.3);
    }
    .btn-2fa-activate:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(4, 169, 245, 0.4);
        color: #fff;
    }
    .btn-2fa-deactivate {
        background: linear-gradient(135deg, #ff4b4b 0%, #ff2929 100%);
        color: #fff;
        box-shadow: 0 4px 15px rgba(255, 75, 75, 0.3);
    }
    .btn-2fa-deactivate:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 75, 75, 0.4);
        color: #fff;
    }
    .qr-code-wrapper svg {
        display: block !important;
        margin: 0 auto !important;
        max-width: 150px !important;
        height: auto !important;
    }
    .hover-scale {
        transition: transform 0.2s;
        cursor: pointer;
    }
    .hover-scale:hover {
        transform: scale(1.15);
        color: #04a9f5 !important;
    }
</style>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page security-page">
        <section>
            <div class="container-fluid">
                <div class="row g-4">
                    <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php');?>

                    <div class="col-lg-8 col-md-8">
                        <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/security-events.php'; ?>
                        <div class="profile-card mb-4">
                            <div class="profile-header d-flex align-items-center gap-3">
                                <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px;">
                                    <i class="bx bx-shield-quarter fs-4"></i>
                                </div>
                                <div>
                                    <h4 class="text-white fw-bold mb-1">Thiết lập bảo mật 2FA</h4>
                                    <p class="text-white-50 mb-0">Bảo vệ tài khoản của bạn bằng mã xác thực 2 bước</p>
                                </div>
                            </div>
                            
                            <div class="card-body p-4 p-md-5">
                                <div class="row g-5 align-items-stretch">
                                    <div class="col-lg-6">
                                        <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                            <i class="bx bx-qr text-primary me-2 fs-5"></i> 1. Quét mã QR
                                        </h6>
                                        <p class="text-muted small mb-4">Sử dụng ứng dụng Google Authenticator hoặc Authy để quét mã QR bên dưới.</p>
                                        
                                        <div class="text-center mb-4 p-4 bg-light rounded-4 border" style="border-color: #f1f5f9;">
                                            <div class="qr-code-wrapper bg-white p-3 rounded-3 d-inline-block shadow-sm">
                                                <?= $qrCodeUrl; ?>
                                            </div>
                                        </div>

                                        <div class="alert alert-warning border-0 p-3 mb-0" style="border-radius: 12px; background-color: rgba(255, 193, 7, 0.1);">
                                            <div class="d-flex gap-2">
                                                <i class="bx bx-info-circle text-warning fs-5"></i>
                                                <div class="small w-100">
                                                    <strong class="text-warning">Không thể quét mã QR?</strong><br>
                                                    <span class="text-dark-50">Nhập mã này vào ứng dụng của bạn:</span>
                                                    <div class="d-flex align-items-center gap-2 mt-2 bg-white p-2 rounded justify-content-between border">
                                                        <code class="text-danger fw-bold fs-6 font-monospace" id="secretKeyText"><?= htmlspecialchars($data_user['secretkey']) ?></code>
                                                        <i class="bx bx-copy text-primary fs-5 hover-scale" onclick="copyText('secretKeyText', this)" title="Sao chép mã"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-6">
                                        <h6 class="fw-bold mb-3 text-dark d-flex align-items-center">
                                            <i class="bx bx-lock-open-alt text-primary me-2 fs-5"></i> 2. Nhập mã OTP
                                        </h6>
                                        <div class="card border shadow-none h-100" style="border-radius: 16px; background: rgba(248, 250, 252, 0.8); border-color: #e2e8f0;">
                                            <div class="card-body p-4 d-flex flex-column justify-content-center text-center">
                                                <div class="mb-4">
                                                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-primary rounded-circle mb-3 shadow-sm" style="width: 56px; height: 56px;">
                                                        <i class="bx bx-shield-alt-2 fs-2"></i>
                                                    </div>
                                                    <h5 class="fw-bold text-dark"><?= $data_user['status_2fa'] == 1 ? 'Đang BẬT 2FA' : 'Đang TẮT 2FA' ?></h5>
                                                    <p class="text-muted small">Nhập mã gồm 6 số trên ứng dụng Authenticator để thực hiện xác thực.</p>
                                                </div>
                                                
                                                <div class="mb-4 text-start">
                                                    <label class="form-label text-muted small fw-semibold">Mã Google Authenticator (OTP)</label>
                                                    <input type="text" id="secret" class="form-control modern-input form-control-lg" placeholder="123456" maxlength="6">
                                                </div>
                                                
                                                <button id="btnChange" class="btn premium-btn w-100 <?= $data_user['status_2fa'] == 1 ? 'btn-2fa-deactivate' : 'btn-2fa-activate' ?>" onclick="change2fa()">
                                                    <i class="bx bx-power-off me-1"></i>
                                                    <span><?= $data_user['status_2fa'] == 1 ? 'TẮT BẢO MẬT 2FA' : 'BẬT BẢO MẬT 2FA' ?></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="profile-card mb-4">
                            <div class="card-body p-4">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                                    <div>
                                        <h5 class="fw-bold mb-1"><i class="ri-device-line me-2 text-primary"></i>Phiên đăng nhập</h5>
                                        <p class="text-muted small mb-0">Các phiên đang hoạt động được kiểm tra ở backend trên mỗi request.</p>
                                    </div>
                                    <form method="post" action="">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="session_action" value="revoke_others">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Đăng xuất thiết bị khác</button>
                                    </form>
                                </div>

                                <?php if (($_GET['sessions'] ?? '') === 'updated'): ?>
                                    <div class="alert alert-success py-2">Đã cập nhật danh sách phiên đăng nhập.</div>
                                <?php endif; ?>

                                <div class="vstack gap-2">
                                    <?php foreach ($activeAuthSessions as $authSession): ?>
                                        <?php $isCurrentSession = (int)$authSession['id'] === $currentAuthSessionId; ?>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border rounded-3 p-3">
                                            <div>
                                                <div class="fw-semibold">
                                                    <?= htmlspecialchars((string)$authSession['device_name'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?php if ($isCurrentSession): ?><span class="badge bg-success ms-1">Thiết bị này</span><?php endif; ?>
                                                </div>
                                                <div class="text-muted small">
                                                    <?= htmlspecialchars((string)$authSession['ip'], ENT_QUOTES, 'UTF-8') ?> · Hoạt động <?= htmlspecialchars((string)$authSession['last_activity_at'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </div>
                                            <?php if (!$isCurrentSession): ?>
                                                <form method="post" action="">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="session_action" value="revoke_one">
                                                    <input type="hidden" name="session_id" value="<?= (int)$authSession['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Thu hồi</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
function copyText(id, btnEl) {
    const el = document.getElementById(id);
    const textToCopy = el.innerText || el.textContent;
    navigator.clipboard.writeText(textToCopy).then(() => {
        if (btnEl) {
            const originalClass = btnEl.className;
            btnEl.className = 'bx bx-check text-success fs-4 hover-scale';
            btnEl.style.transform = 'scale(1.2)';
            setTimeout(() => {
                btnEl.className = originalClass;
                btnEl.style.transform = '';
            }, 1500);
        }
    });
}

function change2fa() {
    var otp = $("#secret").val().trim();
    if (!otp) {
        showMessage('Vui lòng nhập mã OTP', 'warning');
        return;
    }

    var $btn = $('#btnChange');
    var isEnabled = <?= $data_user['status_2fa'] ?>;
    var btnText = isEnabled == 1 ? 'TẮT BẢO MẬT 2FA' : 'BẬT BẢO MẬT 2FA';
    
    $btn.html('<i class="bx bx-loader bx-spin me-2"></i> Đang xử lý...').prop('disabled', true);

    $.ajax({
        url: "/model/authenticator",
        method: "POST",
        dataType: "JSON",
        data: {
            csrf_token: csrf_token,
            secret: otp,
            type: 'ChangeGoogle2FA'
        },
        success: function(respone) {
            if (respone.status == 'success') {
                showMessage(respone.msg, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showMessage(respone.msg, 'error');
                $btn.html('<i class="bx bx-power-off me-1"></i> <span>' + btnText + '</span>').prop('disabled', false);
            }
        },
        error: function() {
            showMessage('Không thể xử lý. Vui lòng thử lại.', 'error');
            $btn.html('<i class="bx bx-power-off me-1"></i> <span>' + btnText + '</span>').prop('disabled', false);
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname.replace(/\/$/, '');
    document.querySelectorAll('.account-menu .nav-link').forEach(link => {
        const linkPath = link.getAttribute('href').replace(/\/$/, '');
        if (linkPath === currentPath) {
            link.classList.add('active');
        }
    });
});
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
