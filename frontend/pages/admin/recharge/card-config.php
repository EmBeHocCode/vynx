<?php
// VYNX-FEATURE: CARD_TOPUP_PAUSED | Cấu hình adapter thẻ còn tồn tại để quản trị; lưu cấu hình không chứng minh luồng nạp thẻ đang mở.
$title = "Dashboard";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
$rechargeFailed = false;
if (isset($_POST['SaveSettings'])) {
    // VYNX-FEATURE: ADMIN_SETTINGS | Service kiểm role/CSRF/allowlist nhóm card; form lỗi giữ input đã nhập để sửa, không gọi API thẻ để thử.
    try {
        vynx_settings_save($db, $_POST, (string)($data_user['level'] ?? ''), (string)($_SESSION['csrf_token'] ?? ''));
        vynx_admin_feedback_redirect('Lưu thành công!');
    } catch (Throwable $error) {
        $rechargeFailed = true;
        $rechargeMessage = $error instanceof InvalidArgumentException ? $error->getMessage() : 'Không thể lưu cấu hình. Vui lòng tải lại trang và thử lại.';
        error_log('Recharge settings save failed: ' . get_class($error));
    }
    vynx_admin_feedback_queue($rechargeMessage, 'error');
}
$rechargeValue = static function (string $key) use ($db, $rechargeFailed): string {
    return vynx_settings_form_value($db, $rechargeFailed ? $_POST : [], 'card', $key);
};
$rechargeField = static function (string $key) use ($rechargeValue): string {
    return htmlspecialchars($rechargeValue($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0">Cấu hình nạp thẻ cào</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Nạp tiền</a></li>
                        <li class="breadcrumb-item"><a href="/cpanel/recharge/card">Thẻ cào</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Cấu hình</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="text-right">
                    <a class="btn btn-outline-secondary vynx-secondary-action label-btn mb-3" href="/cpanel/recharge/card">
                        <i class="ri-arrow-go-back-line label-btn-icon me-2"></i> QUAY LẠI
                    </a>
                </div>
            </div>
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            CẤU HÌNH
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="settings_group" value="card">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row mb-3">
                                <div class="col-lg-12 col-xl-6">
                                    <div class="row mb-4">
                                        <label class="col-sm-4 col-form-label" for="example-hf-email">Trạng
                                            thái</label>
                                        <div class="col-sm-8">
                                            <select class="form-control form-control-sm" name="card_status">
                                                <option <?= $rechargeValue('card_status') == 0 ? 'selected' : '' ?> value="0">OFF
                                                </option>
                                                <option <?= $rechargeValue('card_status') == 1 ? 'selected' : '' ?> value="1">ON
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <label class="col-sm-4 col-form-label" for="example-hf-email">Partner ID</label>
                                        <div class="col-sm-8">
                                            <input type="text" class="form-control form-control-sm" value="<?= $rechargeField('card_partner_id') ?>" name="card_partner_id">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-xl-6">
                                    <div class="row mb-4">
                                        <label class="col-sm-6 col-form-label" for="example-hf-email">Phí nạp thẻ</label>
                                        <div class="col-sm-6">
                                            <div class="input-group">
                                                <input type="text" class="form-control form-control-sm" value="<?= $rechargeField('card_ck') ?>" name="card_ck">
                                                <span class="input-group-text">
                                                    % </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-4">
                                        <label class="col-sm-6 col-form-label" for="example-hf-email">Partner Key</label>
                                        <div class="col-sm-6">
                                            <input type="text" class="form-control form-control-sm" value="<?= $rechargeField('card_partner_key') ?>" name="card_partner_key">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-xl-12">
                                    <div class="row mb-4">
                                        <label class="col-sm-6 col-form-label" for="example-hf-email">URL API CARD</label>
                                        <div class="col-sm-12">
                                            <input type="text" name="card_url_api" class="form-control form-control-sm" value="<?= $rechargeField('card_url_api') ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-xl-12">
                                    <div class="row mb-4">
                                        <label class="col-sm-6 col-form-label" for="example-hf-email">URL CALLBACK CARD</label>
                                        <div class="col-sm-12">
                                            <input type="text" name="card_url_api" class="form-control form-control-sm" value="<?= DOMAIN ?>/api/deposit/card" disabled>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-xl-12">
                                    <div class="row mb-4">
                                        <label class="col-sm-6 col-form-label" for="example-hf-email">Lưu ý nạp thẻ</label>
                                        <div class="col-sm-12">
                                            <textarea id="card_notice" name="card_notice"><?= $rechargeField('card_notice') ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <a type="button" class="btn btn-outline-secondary vynx-secondary-action" href=""><i class="fa fa-fw fa-undo me-1"></i>
                                Reload</a>
                            <button type="submit" name="SaveSettings" class="btn btn-success">
                                <i class="fa fa-fw fa-save me-1"></i> Save </button>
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
<script>
    CKEDITOR.replace("card_notice");
</script>
