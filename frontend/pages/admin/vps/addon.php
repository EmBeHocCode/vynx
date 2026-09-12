<?php
$title = "Cấu hình Addon VPS";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SaveSettings']) && $data_user['level'] == 'admin') {
    foreach ($_POST as $key => $value) {
        $db->update("options", array(
            'value' => Anti_xss($value)
        ), " `key` = '$key' ");
    }
    die('<script type="text/javascript">if(!alert("Lưu thành công !")){window.history.back().location.reload();}</script>');
}
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="fa-solid fa-puzzle-piece"></i> Cấu hình Giá Addon VPS</h1>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="row push mb-3">
                                <div class="col-md-12">
                                    <table class="table table-bordered table-striped table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th colspan="2" class="text-center">Bảng giá Mua Thêm Tài Nguyên (Addon)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td width="30%">Giá mỗi 1 Core CPU (VNĐ)</td>
                                                <td>
                                                    <input type="number" name="vps_addon_cpu_price" value="<?=$db->site('vps_addon_cpu_price')?>" class="form-control" placeholder="30000">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Giá mỗi 1 GB RAM (VNĐ)</td>
                                                <td>
                                                    <input type="number" name="vps_addon_ram_price" value="<?=$db->site('vps_addon_ram_price')?>" class="form-control" placeholder="20000">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Giá mỗi 10 GB Disk (VNĐ)</td>
                                                <td>
                                                    <input type="number" name="vps_addon_disk_price" value="<?=$db->site('vps_addon_disk_price')?>" class="form-control" placeholder="10000">
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <button type="submit" name="SaveSettings" class="btn btn-primary w-100 mb-3">
                                <i class="fa fa-fw fa-save me-1"></i> Lưu Cài Đặt 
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
