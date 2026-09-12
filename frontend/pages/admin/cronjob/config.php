<?php
$title = "Cấu hình Dịch vụ Cronjob";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SaveSettings']) && $data_user['level'] == 'admin') {
    foreach ($_POST as $key => $value) {
        if ($key != 'SaveSettings') {
            // Check if key exists
            $check = $db->get_row("SELECT * FROM `options` WHERE `key` = '$key'");
            if ($check) {
                $db->update("options", array('value' => $value), " `key` = '$key' ");
            } else {
                $db->insert("options", array('key' => $key, 'value' => $value));
            }
        }
    }
    die('<script type="text/javascript">if(!alert("Lưu thành công !")){window.history.back().location.reload();}</script>');
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa fa-clock"></i> Cấu hình Cronjob</h1>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="row">
                                <div class="col-md-12">
                                    <h5 class="fw-bold text-primary mb-3"><i class="fa fa-cogs"></i> Thông số chung</h5>
                                    <table class="table table-bordered table-striped">
                                        <tbody>
                                            <tr>
                                                <td width="30%">Trạng thái Dịch vụ<br><small class="text-muted">Bật/Tắt bán Cronjob cho khách hàng</small></td>
                                                <td>
                                                    <select name="cronjob_status" class="form-select">
                                                        <option value="1" <?= $db->site('cronjob_status') == '1' ? 'selected' : '' ?>>BẬT</option>
                                                        <option value="0" <?= $db->site('cronjob_status') == '0' ? 'selected' : '' ?>>TẮT</option>
                                                    </select>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>TDHost API Token<br><small class="text-muted">Token đại lý lấy từ tdhost.net</small></td>
                                                <td>
                                                    <input type="text" name="agency_api_token" class="form-control" value="<?= htmlspecialchars($db->site('agency_api_token') ?? '') ?>" placeholder="Nhập API Token...">
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="col-md-12 mt-4">
                                    <h5 class="fw-bold text-primary mb-3"><i class="fa fa-money-bill-wave"></i> Cấu hình Lợi nhuận & Chiết khấu</h5>
                                    <table class="table table-bordered table-striped">
                                        <tbody>
                                            <tr>
                                                <td width="30%">Tỉ lệ Độn giá (Markup %)<br><small class="text-muted">Cộng thêm % lợi nhuận so với giá gốc. Ví dụ: nhập 20 thì giá bán = giá gốc + 20%</small></td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" name="cronjob_markup_percent" class="form-control" value="<?= htmlspecialchars($db->site('cronjob_markup_percent') ?? '0') ?>">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Chiết khấu CTV (Bật/Tắt)<br><small class="text-muted">Áp dụng % chiết khấu của người mua (tài khoản CTV/Đại lý) vào giá bán</small></td>
                                                <td>
                                                    <select name="cronjob_discount_status" class="form-select">
                                                        <option value="1" <?= $db->site('cronjob_discount_status') == '1' ? 'selected' : '' ?>>CÓ ÁP DỤNG</option>
                                                        <option value="0" <?= $db->site('cronjob_discount_status') == '0' ? 'selected' : '' ?>>KHÔNG ÁP DỤNG</option>
                                                    </select>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Hoa hồng Affiliate (%)<br><small class="text-muted">Phần trăm trích từ tổng đơn hàng để trả cho người giới thiệu (Referrer)</small></td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" name="cronjob_affiliate_percent" class="form-control" value="<?= htmlspecialchars($db->site('cronjob_affiliate_percent') ?? '0') ?>">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <button type="submit" name="SaveSettings" class="btn btn-primary w-100 mt-4 py-2 fw-bold">
                                <i class="fa fa-save me-2"></i> LƯU CẤU HÌNH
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
