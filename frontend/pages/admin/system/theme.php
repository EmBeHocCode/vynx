<?php
$title = "Cấu hình Giao diện Website";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
vynx_admin_require($data_user, 'system.view');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
$canWriteTheme = vynx_admin_can($data_user, 'system.write');
if (isset($_POST['btnSaveOption'])) {
    if (!$canWriteTheme) {
        vynx_admin_feedback_redirect('Tài khoản này chỉ được xem giao diện, không được lưu thay đổi.', 'error');
    }
    $uploadResults = [
        uploadAndSaveOption('logo', 'logo'),
        uploadAndSaveOption('favicon', 'favicon'),
        uploadAndSaveOption('anhbia', 'anhbia'),
        uploadAndSaveOption('banner_active', 'banner_active'),
        uploadAndSaveOption('banner_1', 'banner_1')
    ];
    $uploadErrors = array_filter($uploadResults, function ($result) {
        return in_array($result, ['invalid', 'failed'], true);
    });
    $message = empty($uploadErrors)
        ? 'Lưu thành công !'
        : 'Có ảnh chưa lưu được. Vui lòng chọn file JPG, PNG, GIF, WEBP, SVG hoặc ICO.';
    vynx_admin_feedback_redirect($message, empty($uploadErrors) ? 'success' : 'warning');
}
?>

<style>
    .theme-upload-card {
        background: #fff;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        margin-bottom: 30px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .theme-upload-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.035);
    }
    .theme-card-header {
        background: #f8fafc;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        padding: 18px 24px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .theme-card-body {
        padding: 24px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .image-preview-container {
        width: 100%;
        background-color: #f1f5f9;
        background-image: radial-gradient(#cbd5e1 1px, transparent 0);
        background-size: 12px 12px;
        border-radius: 12px;
        border: 2px dashed #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        margin-bottom: 20px;
        min-height: 200px;
        position: relative;
        overflow: hidden;
    }
    .preview-image {
        max-width: 100%;
        max-height: 160px;
        object-fit: contain;
        border-radius: 6px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        z-index: 2;
    }
    .favicon-preview-container {
        min-height: 120px;
    }
    .favicon-preview-container .preview-image {
        width: 48px;
        height: 48px;
    }
    .file-input-wrapper {
        position: relative;
        overflow: hidden;
        display: inline-block;
        width: 100%;
    }
    .file-input-wrapper input[type=file] {
        font-size: 100px;
        position: absolute;
        left: 0;
        top: 0;
        opacity: 0;
        cursor: pointer;
        height: 100%;
        width: 100%;
    }
    .btn-upload-custom {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-weight: 600;
        padding: 10px 16px;
        border-radius: 8px;
        transition: all 0.25s ease;
    }
    .file-input-wrapper:hover .btn-upload-custom {
        background: #f1f5f9;
        border-color: #04a9f5;
        color: #04a9f5;
    }
    .file-name-display {
        font-size: 0.8rem;
        color: #64748b;
        text-align: center;
        margin-top: 6px;
        word-break: break-all;
        min-height: 18px;
    }
    .info-container {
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
    .save-bar {
        background: #fff;
        border-top: 1px solid rgba(226, 232, 240, 0.8);
        padding: 16px 0;
        position: sticky;
        bottom: 0;
        z-index: 100;
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Phần đầu trang -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-palette me-1"></i> Cấu hình giao diện</h4>
                <p class="text-muted mb-0 small">Thay đổi hình ảnh nhận diện thương hiệu, Logo, Favicon và ảnh bìa của Website.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel/settings">Hệ thống</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Cấu hình Giao diện</li>
                    </ol>
                </nav>
            </div>
        </div>

        <form action="" method="POST" enctype="multipart/form-data">
            <?php if (!$canWriteTheme): ?>
                <div class="alert alert-info">
                    Bạn đang xem giao diện ở chế độ chỉ đọc. Chỉ Admin tối cao được thay đổi ảnh hệ thống.
                </div>
            <?php endif; ?>
            <div class="row">
                <!-- Ảnh logo -->
                <div class="col-xl-4 col-md-6">
                    <div class="theme-upload-card h-100">
                        <div class="theme-card-header">
                            <div class="info-container"><i class="bx bx-photo-album"></i></div>
                            <span>Logo Website</span>
                        </div>
                        <div class="theme-card-body">
                            <div>
                                <p class="text-muted small mb-3">Hiển thị ở thanh điều hướng trên cùng và trang đăng nhập. Hỗ trợ định dạng PNG, JPG, SVG.</p>
                                <div class="image-preview-container">
                                    <img class="preview-image" id="logo-preview" src="<?= $db->site('logo') ?>" alt="Logo Preview" />
                                </div>
                            </div>
                            <div>
                                <div class="file-input-wrapper">
                                    <button type="button" class="btn-upload-custom">
                                        <i class="bx bx-upload"></i> Chọn Logo mới
                                    </button>
                                    <input type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml,image/x-icon,.ico" onchange="previewFile(this, 'logo-preview')">
                                </div>
                                <div class="file-name-display" id="logo-filename">Chưa chọn tệp nào</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Biểu tượng tab trình duyệt -->
                <div class="col-xl-4 col-md-6">
                    <div class="theme-upload-card h-100">
                        <div class="theme-card-header">
                            <div class="info-container" style="background: rgba(234, 84, 85, 0.1); color: #ea5455;"><i class="bx bx-cube"></i></div>
                            <span>Favicon (Biểu tượng)</span>
                        </div>
                        <div class="theme-card-body">
                            <div>
                                <p class="text-muted small mb-3">Biểu tượng nhỏ hiển thị trên tab của trình duyệt. Kích thước khuyến nghị: 32x32 hoặc 64x64 pixel.</p>
                                <div class="image-preview-container favicon-preview-container">
                                    <img class="preview-image" id="favicon-preview" src="<?= $db->site('favicon') ?>" alt="Favicon Preview" />
                                </div>
                            </div>
                            <div>
                                <div class="file-input-wrapper">
                                    <button type="button" class="btn-upload-custom">
                                        <i class="bx bx-upload"></i> Chọn Favicon mới
                                    </button>
                                    <input type="file" name="favicon" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml,image/x-icon,.ico" onchange="previewFile(this, 'favicon-preview')">
                                </div>
                                <div class="file-name-display" id="favicon-filename">Chưa chọn tệp nào</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ảnh bìa -->
                <div class="col-xl-4 col-md-12">
                    <div class="theme-upload-card h-100">
                        <div class="theme-card-header">
                            <div class="info-container" style="background: rgba(40, 199, 111, 0.1); color: #28c76f;"><i class="bx bx-image"></i></div>
                            <span>Ảnh bìa hệ thống</span>
                        </div>
                        <div class="theme-card-body">
                            <div>
                                <p class="text-muted small mb-3">Hình ảnh xem trước (Thumbnail) dùng để hiển thị khi chia sẻ link Website lên MXH hoặc ảnh bìa trang chính.</p>
                                <div class="image-preview-container">
                                    <img class="preview-image" id="anhbia-preview" src="<?= $db->site('anhbia') ?>" alt="Cover Preview" />
                                </div>
                            </div>
                            <div>
                                <div class="file-input-wrapper">
                                    <button type="button" class="btn-upload-custom">
                                        <i class="bx bx-upload"></i> Chọn Ảnh bìa mới
                                    </button>
                                    <input type="file" name="anhbia" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml,image/x-icon,.ico" onchange="previewFile(this, 'anhbia-preview')">
                                </div>
                                <div class="file-name-display" id="anhbia-filename">Chưa chọn tệp nào</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thanh lưu thay đổi giữ cố định khi cuộn -->
            <div class="save-bar mt-2">
                <button name="btnSaveOption" class="btn btn-primary btn-lg w-100 py-3 shadow-lg" type="submit">
                    <i class="bx bx-save me-1"></i> CẬP NHẬT GIAO DIỆN
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewFile(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    const filenameDisplay = document.getElementById(previewId.replace('-preview', '-filename'));
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        }
        reader.readAsDataURL(file);
        filenameDisplay.textContent = file.name;
        filenameDisplay.classList.add('text-success');
    } else {
        filenameDisplay.textContent = "Chưa chọn tệp nào";
        filenameDisplay.classList.remove('text-success');
    }
}
<?php if (!$canWriteTheme): ?>
document.querySelectorAll('form input, form button[type="submit"], .file-input-wrapper button').forEach(function (field) {
    field.disabled = true;
});
<?php endif; ?>
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
