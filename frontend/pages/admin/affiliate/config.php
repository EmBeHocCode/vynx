<?php
/*
 * VYNX-FEATURE: ADMIN_AFFILIATE | Cấu hình và lịch sử hoa hồng quản trị
 */
$title = "Cấu hình Affiliate";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
vynx_admin_require($data_user, 'system.view');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
$canWriteAffiliateSettings = vynx_admin_can($data_user, 'system.write');
if (isset($_POST['SaveSettings'])) {
    if (!$canWriteAffiliateSettings) {
        vynx_admin_feedback_redirect('Chỉ Admin tối cao được lưu cấu hình Affiliate.', 'error');
    }
    if (!is_string($_POST['csrf_token'] ?? null) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        vynx_admin_feedback_redirect('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.', 'error');
    }
    $ckRef = is_scalar($_POST['ck_ref'] ?? null) ? trim((string)$_POST['ck_ref']) : '';
    if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $ckRef) || (float)$ckRef > 100) {
        vynx_admin_feedback_redirect('Tỷ lệ hoa hồng không hợp lệ.', 'error');
    }
    $db->update_safe('options', ['value' => $ckRef], '`key` = ?', ['ck_ref']);
    vynx_admin_feedback_redirect('Lưu thành công !', 'success');
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa-solid fa-handshake"></i> Cấu hình Affiliate</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Affiliate</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Cấu hình</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Thiết lập Tiếp thị liên kết
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (!$canWriteAffiliateSettings): ?>
                            <div class="alert alert-info">Cấu hình Affiliate đang ở chế độ chỉ đọc. Chỉ Admin tối cao được lưu thay đổi.</div>
                        <?php endif; ?>
                        <form action="" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row push mb-3">
                                <div class="col-md-6">
                                    <table class="table table-bordered table-striped table-hover">
                                        <tbody>
                                            <tr>
                                                <td width="40%">Tỷ lệ hoa hồng (%)</td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" step="0.1" name="ck_ref" value="<?=$db->site('ck_ref')?>" class="form-control" placeholder="Ví dụ: 10" <?= !$canWriteAffiliateSettings ? 'disabled' : '' ?>>
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                    <small class="text-muted">Phần trăm hoa hồng thành viên nhận được khi người dùng được giới thiệu thanh toán đơn hàng.</small>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <button type="submit" name="SaveSettings" class="btn btn-primary mb-3" <?= !$canWriteAffiliateSettings ? 'disabled' : '' ?>>
                                <i class="fa fa-fw fa-save me-1"></i> Lưu Cấu Hình 
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
