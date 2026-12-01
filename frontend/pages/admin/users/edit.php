<?php
/*
 * VYNX-FEATURE: ADMIN_PERMISSIONS | Tài khoản và phân quyền quản trị
 * VYNX-FEATURE: ADMIN_WALLET | Điều chỉnh số dư tài khoản bởi quản trị
 */
$title = "Chỉnh sửa thành viên";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/admin_user_security.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/account_wallet.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/admin_profile.php');

if (!vynx_admin_can($data_user, 'users.view')) {
    new Redirect('/cpanel/home');
    exit;
}

if (isset($_GET['id'])) {
    $targetId = is_scalar($_GET['id']) ? (string)$_GET['id'] : '';
    $targetId = ctype_digit($targetId) && strlen($targetId) <= 10 && (float)$targetId <= 2147483647 ? (int)$targetId : 0;
    $user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ?', [$targetId]);
    if (!$user) {
        new Redirect('/cpanel/users/list');
        exit;
    }
} else {
    new Redirect('/cpanel/users/list');
    exit;
}

$canEditUser = vynx_admin_can_manage_user($data_user, $user);
$canFinanceWrite = vynx_admin_can($data_user, 'finance.write') && !vynx_is_ai_account($user);
$userEditDisabled = $canEditUser ? '' : 'disabled';
$isProtectedTarget = in_array(vynx_admin_role($user), ['admin', 'ai_bot'], true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !admin_user_csrf_valid($_POST['csrf_token'] ?? null)) {
    vynx_admin_feedback_redirect('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.', 'error');
}

if (isset($_POST['btnSaveProfile'])) {
    try {
        $result = vynx_admin_profile_save($db, $data_user, (int)$user['id'], $_POST, $_FILES['profile_avatar'] ?? null, $_SERVER['DOCUMENT_ROOT']);
        vynx_admin_feedback_redirect($result['changed'] ? 'Đã cập nhật hồ sơ thành viên và lưu nhật ký.' : 'Hồ sơ không có thay đổi.', 'success');
    } catch (Throwable $error) {
        vynx_admin_feedback_redirect($error instanceof DomainException || $error instanceof InvalidArgumentException ? $error->getMessage() : 'Chưa thể lưu hồ sơ. Không có thay đổi nào được hoàn tất.', 'error');
    }
}

if (vynx_is_ai_account($user) && (isset($_POST['btnCongTien']) || isset($_POST['btnTruTien']))) {
    vynx_admin_feedback_redirect('Tài khoản bot không sử dụng ví hoặc số dư.', 'error');
}

if ((isset($_POST['btnCongTien']) || isset($_POST['btnTruTien'])) && !$canFinanceWrite) {
    vynx_admin_feedback_redirect('Bạn không có quyền điều chỉnh số dư trực tiếp.', 'error');
}

if ((isset($_POST['btnCongTien'])||isset($_POST['btnTruTien'])) && $canFinanceWrite) {
    try{
        $credit=isset($_POST['btnCongTien']);$result=vynx_admin_wallet_adjust($db,$data_user,(int)$user['id'],$credit?'credit':'debit',$_POST);
        vynx_admin_feedback_redirect($result['duplicate']?'Thao tác này đã được ghi nhận, không cập nhật số dư lần hai.':($credit?'Đã cộng số dư và ghi nhận tiền vào.':'Đã trừ số dư và lưu biến động.'),'success');
    }catch(Throwable $error){vynx_admin_feedback_redirect($error instanceof DomainException?$error->getMessage():'Chưa thể cập nhật số dư. Giao dịch chưa được hoàn tất.','error');}
}

if (isset($_POST['btnSaveUser'])) {
    if (!$canEditUser) {
        vynx_admin_feedback_redirect('Bạn không có quyền cập nhật tài khoản này.', 'error');
    }
    try {
    $newPassword = admin_user_password($_POST['password'] ?? '');
    $changes = array(
        'username' => Anti_xss($_POST['username']),
        'level' => Anti_xss($_POST['level']),
        'banned' => Anti_xss($_POST['banned']),
        'token' => Anti_xss($_POST['token']),
        'status_2fa' => Anti_xss($_POST['status_2fa']),
        'chietkhau' => Anti_xss($_POST['chietkhau']),
        'login_attempts' => 0
    );
    admin_user_save($db, (int)$user['id'], $changes, $newPassword, $data_user);
    } catch (Throwable $exception) {
        vynx_admin_feedback_redirect('Cập nhật thông tin thất bại', 'error');
    }
    vynx_admin_feedback_redirect('Cập nhật thông tin thành công', 'success');
}
?>

<style>
    .user-card {
        background: var(--card);
        color: var(--card-foreground);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .user-card-header {
        background: var(--surface);
        border-bottom: 1px solid var(--border);
        padding: 16px 24px;
        font-weight: 700;
        color: var(--foreground);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .user-card-body {
        padding: 24px;
    }
    .form-group-custom {
        margin-bottom: 20px;
    }
    .form-group-custom label {
        font-weight: 600;
        color: var(--foreground);
        margin-bottom: 6px;
        font-size: 0.9rem;
    }
    .form-group-custom .form-control,
    .form-group-custom .form-select {
        color: var(--foreground);
        background-color: var(--card);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 10px 14px;
        transition: all 0.2s ease;
    }
    .form-group-custom .form-control:focus,
    .form-group-custom .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent);
    }
    .icon-container {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(4, 169, 245, 0.1);
        color: #04a9f5;
        font-size: 1.15rem;
    }
    .financial-info-box {
        background-color: var(--surface);
        color: var(--foreground);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 15px;
        text-align: center;
        height: 100%;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .financial-info-box .text-muted {
        color: color-mix(in srgb, var(--foreground) 75%, var(--surface)) !important;
    }
    .financial-info-box .text-success {
        color: var(--success-foreground) !important;
    }
    .financial-info-box .text-primary {
        color: var(--accent-foreground) !important;
    }
    .financial-info-box .text-danger {
        color: color-mix(in srgb, var(--destructive) 80%, var(--foreground)) !important;
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Phần đầu trang -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1">
                    <a class="btn btn-alt-secondary btn-sm me-2" href="/cpanel/users/list" data-bs-toggle="tooltip" title="Quay lại danh sách">
                        <i class="bx bx-arrow-back align-middle"></i>
                    </a>
                    Chỉnh sửa thành viên: <span class="text-primary"><?= htmlspecialchars($user['username']) ?></span>
                </h4>
                <p class="text-muted mb-0 small">Hồ sơ khách hàng, thông tin đăng nhập, phân quyền và số dư ví.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel/users/list">Thành viên</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Chỉnh sửa</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Thanh thao tác nhanh -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-body p-3 d-flex flex-wrap gap-2">
                        <?php if ($canFinanceWrite): ?>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#modal-addCredit" class="btn btn-success d-flex align-items-center gap-1 shadow-success">
                            <i class="bx bx-plus-circle fs-16"></i> Cộng số dư
                        </button>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#modal-removeCredit" class="btn btn-danger d-flex align-items-center gap-1 shadow-danger">
                            <i class="bx bx-minus-circle fs-16"></i> Trừ số dư
                        </button>
                        <?php elseif (vynx_admin_can($data_user, 'finance.proposal')): ?>
                        <span class="badge bg-warning-transparent text-warning border border-warning-subtle px-3 py-2">
                            Staff chỉ được tạo đề xuất tiền, chưa được cộng/trừ trực tiếp
                        </span>
                        <?php endif; ?>
                        <a href="/cpanel/logs?user_id=<?=$user['id']?>" target="_blank" class="btn btn-primary d-flex align-items-center gap-1 shadow-primary">
                            <i class="bx bx-history fs-16"></i> Nhật ký hoạt động
                        </a>
                        <a href="/cpanel/transactions?user_id=<?=$user['id']?>" target="_blank" class="btn btn-info d-flex align-items-center gap-1 text-white shadow-info">
                            <i class="bx bx-transfer fs-16"></i> Biến động số dư
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php require $_SERVER['DOCUMENT_ROOT'].'/frontend/components/admin-user-profile.php'; ?>

        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="row">
                <!-- Cột trái: thông tin chính và thiết lập nâng cao -->
                <div class="col-xl-8 col-12">
                    <!-- Thông tin cơ bản -->
                    <div class="user-card">
                        <div class="user-card-header">
                            <div class="icon-container"><i class="bx bx-user"></i></div>
                            <span>Thông tin cơ bản</span>
                        </div>
                        <div class="user-card-body">
                            <?php if (!$canEditUser): ?>
                                <div class="alert alert-warning small mb-3">
                                    Tài khoản này đang ở chế độ chỉ xem. Bạn không có quyền sửa role, khóa tài khoản hoặc đổi thông tin đăng nhập.
                                </div>
                            <?php elseif ($isProtectedTarget): ?>
                                <div class="alert alert-info small mb-3">
                                    Tài khoản đặc quyền được bảo vệ. Admin tối cao không thể tự hạ quyền hoặc tự khóa chính mình.
                                </div>
                            <?php endif; ?>
                            <div class="row">
                                <div class="col-md-6 form-group-custom">
                                    <label>Tên đăng nhập <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-user"></i></span>
                                        <input type="text" class="form-control" value="<?= $user['username'] ?>" name="username" required <?= $userEditDisabled ?>>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group-custom">
                                    <label>Địa chỉ Email <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-envelope"></i></span>
                                        <input type="email" class="form-control" value="<?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?>" readonly aria-label="Email trong hồ sơ khách hàng">
                                    </div>
                                </div>
                                <div class="col-12 form-group-custom">
                                    <label>Mật khẩu mới</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-lock-alt"></i></span>
                                        <input type="text" class="form-control" placeholder="Để trống nếu không muốn đổi mật khẩu" name="password" <?= $userEditDisabled ?>>
                                    </div>
                                    <small class="text-muted mt-1 d-block"><i>Mật khẩu được băm an toàn trước khi lưu vào cơ sở dữ liệu.</i></small>
                                </div>
                                <div class="col-12 form-group-custom">
                                    <label>Access Token API <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-key"></i></span>
                                        <input type="text" class="form-control font-monospace" value="<?= $user['token'] ?>" name="token" <?= vynx_is_ai_account($user) ? 'readonly' : 'required' ?> <?= $userEditDisabled ?>>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cấu hình và phân quyền -->
                    <div class="user-card">
                        <div class="user-card-header">
                            <div class="icon-container" style="background: rgba(40, 199, 111, 0.1); color: #28c76f;"><i class="bx bx-cog"></i></div>
                            <span>Cài đặt nâng cao & Phân quyền</span>
                        </div>
                        <div class="user-card-body">
                            <div class="row">
                                <div class="col-md-6 form-group-custom">
                                    <label>Nhóm quyền (Admin Role)</label>
                                    <select class="form-select" name="level" <?= $userEditDisabled ?>>
                                        <?php if (vynx_is_ai_account($user)): ?><option value="ai_bot" selected>Meow-AI (quyền riêng)</option><?php endif; ?>
                                        <option <?= $user['level'] == 'member' ? 'selected' : '' ?> value="member">Khách hàng (Member)</option>
                                        <option <?= $user['level'] == 'staff' ? 'selected' : '' ?> value="staff">Nhân viên vận hành (Staff)</option>
                                        <option <?= $user['level'] == 'sp_admin' ? 'selected' : '' ?> value="sp_admin">SP-Admin</option>
                                        <option <?= $user['level'] == 'admin' ? 'selected' : '' ?> value="admin">Admin tối cao</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group-custom">
                                    <label>Trạng thái tài khoản</label>
                                    <select class="form-select" name="banned" <?= $userEditDisabled ?>>
                                        <option <?= $user['banned'] == '0' ? 'selected' : '' ?> value="0">Đang hoạt động (Live)</option>
                                        <option <?= $user['banned'] == '1' ? 'selected' : '' ?> value="1">Đang bị khóa (Banned)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group-custom">
                                    <label>Chiết khấu CTV / Đại lý (%)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-percent"></i></span>
                                        <input type="text" class="form-control" value="<?= $user['chietkhau'] ?>" name="chietkhau" <?= $userEditDisabled ?>>
                                    </div>
                                </div>
                                <div class="col-md-6 form-group-custom">
                                    <label>Bảo mật Google 2FA</label>
                                    <select class="form-select" name="status_2fa" <?= $userEditDisabled ?>>
                                        <option <?= $user['status_2fa'] == 1 ? 'selected' : '' ?> value="1">Bật bảo mật (ON)</option>
                                        <option <?= $user['status_2fa'] == 0 ? 'selected' : '' ?> value="0">Tắt bảo mật (OFF)</option>
                                    </select>
                                </div>
                                <div class="col-12 form-group-custom">
                                    <label>Google 2FA Secret Key</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bx bx-shield"></i></span>
                                        <input type="text" class="form-control" value="<?= $user['secretkey'] ?>" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cột phải: thống kê ví và nhật ký hoạt động -->
                <div class="col-xl-4 col-12">
                    <!-- Thống kê tài chính -->
                    <div class="user-card">
                        <div class="user-card-header">
                            <div class="icon-container" style="background: rgba(255, 159, 67, 0.1); color: #ff9f43;"><i class="bx bx-wallet"></i></div>
                            <span>Tài chính ví</span>
                        </div>
                        <div class="user-card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="financial-info-box">
                                        <div class="text-muted small fw-semibold text-uppercase mb-1">Số dư khả dụng</div>
                                        <h4 class="fw-bold text-success mb-0"><?= format_cash($user['money']) ?>đ</h4>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="financial-info-box">
                                        <div class="text-muted small fw-semibold text-uppercase mb-1">Tổng tiền nạp</div>
                                        <h5 class="fw-bold text-primary mb-0"><?= format_cash($user['total_money']) ?>đ</h5>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="financial-info-box">
                                        <div class="text-muted small fw-semibold text-uppercase mb-1">Tiền đã tiêu</div>
                                        <h5 class="fw-bold text-danger mb-0"><?= format_cash($user['total_money'] - $user['money']) ?>đ</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thống kê hoạt động -->
                    <div class="user-card">
                        <div class="user-card-header">
                            <div class="icon-container" style="background: rgba(108, 117, 125, 0.1); color: #6c757d;"><i class="bx bx-navigation"></i></div>
                            <span>Lịch sử đăng nhập</span>
                        </div>
                        <div class="user-card-body">
                            <div class="form-group-custom mb-3">
                                <label class="small text-muted mb-1">Địa chỉ IP Cuối</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-map-pin"></i></span>
                                    <input type="text" class="form-control form-control-sm" value="<?= $user['ip'] ?>" disabled>
                                </div>
                            </div>
                            <div class="form-group-custom mb-3">
                                <label class="small text-muted mb-1">Thiết bị Cuối</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-laptop"></i></span>
                                    <input type="text" class="form-control form-control-sm text-wrap" value="<?= $user['device'] ?>" disabled style="font-size: 0.8rem;">
                                </div>
                            </div>
                            <div class="form-group-custom mb-3">
                                <label class="small text-muted mb-1">Ngày đăng ký</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-calendar-plus"></i></span>
                                    <input type="text" class="form-control form-control-sm" value="<?= $user['create_date'] ?>" disabled>
                                </div>
                            </div>
                            <div class="form-group-custom mb-0">
                                <label class="small text-muted mb-1">Lần hoạt động cuối</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-calendar-check"></i></span>
                                    <input type="text" class="form-control form-control-sm" value="<?= date('Y-m-d H:i:s', $user['time_session']) ?>" disabled>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thanh nút Lưu/Quay lại giữ cố định -->
            <div class="card custom-card mt-3">
                <div class="card-body p-3 d-flex gap-2">
                    <a class="btn btn-alt-secondary px-4 py-2" href="/cpanel/users/list"><i class="bx bx-arrow-back me-1"></i> Quay lại</a>
                    <?php if ($canEditUser): ?>
                    <button type="submit" class="btn btn-primary px-4 py-2" name="btnSaveUser"><i class="bx bx-save me-1"></i> Lưu thay đổi</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại cộng số dư -->
<div class="modal fade" id="modal-addCredit" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="wallet_operation_key" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bx bx-plus-circle text-success me-1"></i> CỘNG SỐ DƯ THÀNH VIÊN</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="notice_debit" class="alert alert-light-warning border border-warning-subtle d-flex align-items-start gap-2 mb-3" style="display: none;" role="alert">
                        <i class="bx bx-info-circle text-warning fs-5"></i>
                        <div class="small">Khi chọn <b>VÍ GHI NỢ</b>, số dư sẽ được cộng trước cho user trong trường hợp auto bank delay, khi auto bank hoạt động trở lại, hệ thống sẽ tự động trừ lại số tiền đã cộng.</div>
                    </div>
                    <div class="form-group-custom mb-3">
                        <label>Loại ví nhận tiền</label>
                        <select class="form-select" name="wallet">
                            <option value="1">VÍ CHÍNH</option>
                            <option value="2">VÍ GHI NỢ</option>
                        </select>
                    </div>
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            var selectWallet = document.querySelector('select[name="wallet"]');
                            var noticeDebit = document.getElementById('notice_debit');
                            if(selectWallet) {
                                selectWallet.addEventListener('change', function() {
                                    if (this.value === "2") {
                                        noticeDebit.style.display = 'flex';
                                    } else {
                                        noticeDebit.style.display = 'none';
                                    }
                                });
                            }
                        });
                    </script>
                    <div class="form-group-custom mb-3">
                        <label>Số tiền cộng (VND) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control text-end fw-bold" name="amount" placeholder="Nhập số tiền..." required min="1">
                            <span class="input-group-text">VND</span>
                        </div>
                    </div>
                    <div class="form-group-custom mb-0">
                        <label>Lý do cộng tiền</label>
                        <textarea class="form-control" name="reason" placeholder="VD: Khách hàng nạp tay, Cộng bù tiền..." rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" name="btnCongTien" class="btn btn-success"><i class="bx bx-check-circle me-1"></i>Thực hiện</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hộp thoại trừ số dư -->
<div class="modal fade" id="modal-removeCredit" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="wallet_operation_key" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bx bx-minus-circle text-danger me-1"></i> TRỪ SỐ DƯ THÀNH VIÊN</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group-custom mb-3">
                        <label>Số tiền trừ (VND) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control text-end fw-bold" name="amount" placeholder="Nhập số tiền..." required min="1">
                            <span class="input-group-text">VND</span>
                        </div>
                    </div>
                    <div class="form-group-custom mb-0">
                        <label>Lý do trừ tiền</label>
                        <textarea class="form-control" name="reason" placeholder="VD: Trừ tiền mua sai gói, Phạt vi phạm..." rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" name="btnTruTien" class="btn btn-danger"><i class="bx bx-check-circle me-1"></i>Thực hiện</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
