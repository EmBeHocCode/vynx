<?php
// VYNX-FEATURE: ADMIN_VPS_CATALOG | Cấu hình đơn giá CPU/RAM/Disk thêm; chỉ đổi giá option, không nâng tài nguyên máy đang chạy.
$title = "Cấu hình Addon VPS";
require_once dirname(__DIR__, 4) . '/frontend/layouts/admin/header.php';
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/admin_vps_catalog.php');

if (isset($_POST['SaveSettings'])) {
    // VYNX-FEATURE: ADMIN_VPS_CATALOG | Service kiểm quyền, CSRF và mức giá nguyên không âm; lỗi hệ thống trả thông báo chung thay chi tiết SQL.
    try {
        vynx_admin_vps_save_addons($db, $data_user, $_POST, (string)($_SESSION['csrf_token'] ?? ''));
        vynx_admin_feedback_redirect('Lưu thành công!', 'success');
    } catch (InvalidArgumentException $error) {
        vynx_admin_feedback_redirect($error->getMessage(), 'error');
    } catch (Throwable $error) {
        vynx_admin_feedback_redirect('Không thể lưu. Vui lòng kiểm tra quyền, phiên đăng nhập và thử lại.', 'error');
    }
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
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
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
                                                    <input type="number" name="vps_addon_cpu_price" value="<?=htmlspecialchars((string)$db->site('vps_addon_cpu_price'), ENT_QUOTES, 'UTF-8')?>" min="0" max="2147483647" step="1" required class="form-control" placeholder="30000">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Giá mỗi 1 GB RAM (VNĐ)</td>
                                                <td>
                                                    <input type="number" name="vps_addon_ram_price" value="<?=htmlspecialchars((string)$db->site('vps_addon_ram_price'), ENT_QUOTES, 'UTF-8')?>" min="0" max="2147483647" step="1" required class="form-control" placeholder="20000">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Giá mỗi 10 GB Disk (VNĐ)</td>
                                                <td>
                                                    <input type="number" name="vps_addon_disk_price" value="<?=htmlspecialchars((string)$db->site('vps_addon_disk_price'), ENT_QUOTES, 'UTF-8')?>" min="0" max="2147483647" step="1" required class="form-control" placeholder="10000">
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
