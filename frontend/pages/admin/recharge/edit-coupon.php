<?php
$title = "Chỉnh sửa mã giảm giá";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_GET['id']) && $data_user['level'] == 'admin') {
    $id = Anti_xss($_GET['id']);
    $row = $db->get_row("SELECT * FROM `tbl_coupons` WHERE `id` = '" . $id . "'");
    if (!$row) {
        new Redirect("/cpanel/coupons");
        exit;
    }
} else {
    new Redirect("/cpanel/coupons");
    exit;
}

if (isset($_POST['SaveCoupon']) && $data_user['level'] == 'admin') {
    $isInsert = $db->update("tbl_coupons", [
        'amount'        => Anti_xss($_POST['amount']),
        'min'           => Anti_xss($_POST['min']),
        'max'           => Anti_xss($_POST['max']),
        'discount'      => Anti_xss($_POST['discount']),
        'updatedate'    => gettime()
    ], " `id` = '".$row['id']."' ");
    
    if ($isInsert) {
        insert_log($data_user['id'],"Chỉnh sửa mã giảm giá (".$row['code']." ID ".$row['id'].").");
        die('<script type="text/javascript">if(!alert("Lưu thành công!")){window.location.href = "/cpanel/coupons";}</script>');
    } else {
        die('<script type="text/javascript">if(!alert("Lưu thất bại!")){window.history.back().location.reload();}</script>');
    }
}
?>

<style>
    .edit-card {
        background: #fff;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015);
        overflow: hidden;
    }
    .edit-card-header {
        background: #f8fafc;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        padding: 20px 24px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .edit-card-body {
        padding: 30px;
    }
    .coupon-badge-title {
        font-family: 'Courier New', Courier, monospace;
        font-size: 1.1rem;
        background: rgba(234, 84, 85, 0.1);
        color: #ea5455;
        border: 1px dashed rgba(234, 84, 85, 0.3);
        padding: 4px 12px;
        border-radius: 6px;
        font-weight: 700;
        letter-spacing: 0.5px;
    }
    .form-group-custom {
        margin-bottom: 24px;
    }
    .form-group-custom label {
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }
    .form-group-custom .form-control {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 14px;
        transition: all 0.2s ease;
    }
    .form-group-custom .form-control:focus {
        border-color: #04a9f5;
        box-shadow: 0 0 0 3px rgba(4, 169, 245, 0.1);
    }
    .form-group-custom .helper-text {
        font-size: 0.8rem;
        color: #64748b;
        margin-top: 6px;
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Breadcrumb & Header -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-edit-alt me-1"></i> Chỉnh sửa mã giảm giá</h4>
                <p class="text-muted mb-0 small">Thay đổi thông tin chiết khấu, số lượng hoặc điều kiện áp dụng của mã.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel/coupons">Mã giảm giá</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Chỉnh sửa</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Edit Form -->
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10 col-12">
                <div class="edit-card">
                    <div class="edit-card-header d-flex justify-content-between align-items-center">
                        <span class="text-uppercase"><i class="bx bx-slider-alt me-1"></i> Thiết lập thông số mã</span>
                        <div>
                            Mã đang chỉnh: <span class="coupon-badge-title"><?=$row['code']?></span>
                        </div>
                    </div>
                    <div class="edit-card-body">
                        <form action="" method="POST" enctype="multipart/form-data">
                            
                            <!-- Amount -->
                            <div class="row form-group-custom">
                                <label class="col-sm-4 col-form-label text-sm-end fw-semibold">Số lượng mã giảm giá <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="input-group mb-1" style="max-width: 220px;">
                                        <button class="btn btn-outline-secondary" type="button" id="button-minus-amount"><i class="fa-solid fa-minus"></i></button>
                                        <input type="number" class="form-control text-center fw-bold" placeholder="" value="<?=$row['amount']?>" name="amount" min="1" required>
                                        <button class="btn btn-outline-secondary" type="button" id="button-plus-amount"><i class="fa-solid fa-plus"></i></button>
                                    </div>
                                    <div class="helper-text">Tổng số lượt sử dụng được thiết lập cho toàn bộ các thành viên hệ thống.</div>
                                </div>
                            </div>

                            <!-- Discount -->
                            <div class="row form-group-custom">
                                <label class="col-sm-4 col-form-label text-sm-end fw-semibold">Mức giảm chiết khấu <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="input-group mb-1" style="max-width: 220px;">
                                        <input type="number" class="form-control fw-bold" name="discount" value="<?=$row['discount']?>" min="1" max="100" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="helper-text">Nhập 10 tức giảm 10% trên tổng giá trị hóa đơn.</div>
                                </div>
                            </div>

                            <!-- Min Value -->
                            <div class="row form-group-custom">
                                <label class="col-sm-4 col-form-label text-sm-end fw-semibold">Giá trị đơn tối thiểu <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="input-group mb-1" style="max-width: 300px;">
                                        <input type="number" class="form-control text-end fw-semibold" value="<?=$row['min']?>" name="min" required>
                                        <span class="input-group-text">VND</span>
                                    </div>
                                    <div class="helper-text">Đơn hàng cần đạt mức tối thiểu này để áp dụng thành công.</div>
                                </div>
                            </div>

                            <!-- Max Value -->
                            <div class="row form-group-custom">
                                <label class="col-sm-4 col-form-label text-sm-end fw-semibold">Giá trị giảm tối đa <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <div class="input-group mb-1" style="max-width: 300px;">
                                        <input type="number" class="form-control text-end fw-semibold" value="<?=$row['max']?>" name="max" required>
                                        <span class="input-group-text">VND</span>
                                    </div>
                                    <div class="helper-text">Giới hạn số tiền giảm tối đa của mã đối với hóa đơn giá trị lớn.</div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Submit / Action buttons -->
                            <div class="row">
                                <div class="col-sm-8 offset-sm-4 d-flex gap-2">
                                    <a href="/cpanel/coupons" class="btn btn-alt-secondary px-4 py-2">
                                        <i class="bx bx-arrow-back me-1"></i> Quay lại
                                    </a>
                                    <button type="submit" name="SaveCoupon" class="btn btn-primary px-4 py-2">
                                        <i class="bx bx-save me-1"></i> Lưu thay đổi
                                    </button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('button-plus-amount').addEventListener('click', function() {
        incrementValue();
    });
    document.getElementById('button-minus-amount').addEventListener('click', function() {
        decrementValue();
    });

    function incrementValue() {
        var inputElement = document.getElementsByName('amount')[0];
        var currentValue = parseInt(inputElement.value, 10) || 1;
        inputElement.value = currentValue + 1;
    }

    function decrementValue() {
        var inputElement = document.getElementsByName('amount')[0];
        var currentValue = parseInt(inputElement.value, 10) || 1;
        if (currentValue > 1) {
            inputElement.value = currentValue - 1;
        }
    }
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>