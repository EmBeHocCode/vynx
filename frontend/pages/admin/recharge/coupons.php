<?php
$title = "Quản lý Mã giảm giá";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['AddCoupon']) && vynx_admin_can($data_user, 'coupon.write')) {
    $isInsert = $db->insert("tbl_coupons", [
        'code'          => Anti_xss($_POST['code']),
        'amount'        => Anti_xss($_POST['amount']),
        'min'           => Anti_xss($_POST['min']),
        'max'           => Anti_xss($_POST['max']),
        'discount'      => Anti_xss($_POST['discount']),
        'createdate'    => gettime(),
        'updatedate'    => gettime(),
        'used'          => 0
    ]);
    if ($isInsert) {
        insert_log($data_user['id'],"Thêm mã giảm giá (".Anti_xss($_POST['code']).") vào hệ thống.");
        vynx_admin_feedback_redirect('Thêm thành công !', 'success');
    } else {
        vynx_admin_feedback_redirect('Thêm thất bại !', 'error');
    }
}

require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/search_filters.php');
$code = vynx_search_input($_GET, 'code');
$q = vynx_search_input($_GET, 'q');
$createdate = vynx_search_input($_GET, 'createdate');
$shortByDate = vynx_search_input($_GET, 'shortByDate');
$clauses = ['`id` > 0'];
$params = [];
vynx_search_text_filter($clauses, $params, ['`code`'], $code);
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', '`code`'], $q);
vynx_search_date_filter($clauses, $params, '`createdate`', $createdate, $shortByDate);
$where = implode(' AND ', $clauses);
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM `tbl_coupons` WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total, [5, 10, 20, 50, 100], 10);
$limit = $paging['limit'];
$sotin1trang = $limit;
$page = $paging['page'];
$from = $paging['offset'];
$coupons = $db->get_list_safe("SELECT * FROM `tbl_coupons` WHERE $where ORDER BY id DESC LIMIT $from,$sotin1trang", $params);
$searchUrl = htmlspecialchars(vynx_search_url('/cpanel/coupons', compact('q', 'code', 'createdate', 'limit', 'shortByDate')), ENT_QUOTES, 'UTF-8');
?>

<style>
    .coupon-code {
        font-family: 'Courier New', Courier, monospace;
        font-size: 1rem;
        background: rgba(4, 169, 245, 0.08);
        color: #04a9f5;
        border: 1px dashed rgba(4, 169, 245, 0.3);
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: 700;
        letter-spacing: 0.5px;
    }
    .progress-bar-custom {
        height: 6px;
        border-radius: 10px;
        background-color: #f1f5f9;
        overflow: hidden;
    }
    .badge-soft-success {
        background: rgba(40, 199, 111, 0.1) !important;
        color: #28c76f !important;
        border: 1px solid rgba(40, 199, 111, 0.15) !important;
    }
    .badge-soft-danger {
        background: rgba(234, 84, 85, 0.1) !important;
        color: #ea5455 !important;
        border: 1px solid rgba(234, 84, 85, 0.15) !important;
    }
    .badge-soft-primary {
        background: rgba(4, 169, 245, 0.1) !important;
        color: #04a9f5 !important;
        border: 1px solid rgba(4, 169, 245, 0.15) !important;
    }
    .search-card {
        background: #f8fafc;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Breadcrumb & Header -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-purchase-tag-alt me-1"></i> Quản lý mã giảm giá</h4>
                <p class="text-muted mb-0 small">Tạo, cập nhật và quản lý các chiến dịch khuyến mãi chiết khấu trên hóa đơn hệ thống.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel">Cpanel</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Mã giảm giá</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Content Row -->
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="card-title text-uppercase"><i class="bx bx-list-ul me-1"></i> Danh sách mã giảm giá</div>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#exampleModalScrollable2" class="btn btn-primary d-flex align-items-center gap-1 shadow-primary">
                            <i class="ri-add-line fw-semibold"></i> Tạo mã mới
                        </button>
                    </div>
                    <div class="card-body">
                        <!-- Search & Filter Bar -->
                        <form action="" class="search-card" name="formSearch" method="GET">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="coupon-query">Tìm kiếm</label>
                                    <input id="coupon-query" class="form-control" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="ID, mã giảm giá">
                                </div>
                            </div>
                            <div class="row g-3 align-items-end">
                                <div class="col-lg-3 col-md-6 col-12">
                                    <label class="form-label small fw-semibold text-muted mb-1">Mã giảm giá</label>
                                    <input class="form-control" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" name="code" placeholder="Nhập mã cần tìm...">
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <label class="form-label small fw-semibold text-muted mb-1">Thời gian tạo</label>
                                    <input type="text" name="createdate" class="form-control" id="daterange" value="<?= htmlspecialchars($createdate, ENT_QUOTES, 'UTF-8') ?>" placeholder="Chọn khoảng ngày...">
                                </div>
                                <div class="col-lg-2 col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Hiển thị</label>
                                    <select name="limit" onchange="this.form.submit()" class="form-select">
                                        <option value="5" <?= $sotin1trang == 5 ? 'selected' : '' ?>>5 dòng</option>
                                        <option value="10" <?= $sotin1trang == 10 ? 'selected' : '' ?>>10 dòng</option>
                                        <option value="20" <?= $sotin1trang == 20 ? 'selected' : '' ?>>20 dòng</option>
                                        <option value="50" <?= $sotin1trang == 50 ? 'selected' : '' ?>>50 dòng</option>
                                        <option value="100" <?= $sotin1trang == 100 ? 'selected' : '' ?>>100 dòng</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Lọc theo ngày</label>
                                    <select name="shortByDate" onchange="this.form.submit()" class="form-select">
                                        <option value="" <?= $shortByDate == '' ? 'selected' : '' ?>>Tất cả</option>
                                        <option value="1" <?= $shortByDate == '1' ? 'selected' : '' ?>>Hôm nay</option>
                                        <option value="2" <?= $shortByDate == '2' ? 'selected' : '' ?>>Tuần này</option>
                                        <option value="3" <?= $shortByDate == '3' ? 'selected' : '' ?>>Tháng này</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-4 col-12 d-flex gap-2">
                                    <button class="btn btn-primary flex-grow-1" type="submit"><i class="fa fa-search me-1"></i> Tìm</button>
                                    <a class="btn btn-outline-secondary vynx-filter-reset" href="/cpanel/coupons" data-bs-toggle="tooltip" title="Xóa bộ lọc"><i class="ri-filter-off-line"></i></a>
                                </div>
                            </div>
                        </form>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table text-nowrap table-striped table-hover table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Mã giảm giá</th>
                                        <th>Áp dụng</th>
                                        <th>Lượt sử dụng (Đã dùng / Tổng)</th>
                                        <th>Mức chiết khấu</th>
                                        <th>Yêu cầu đơn hàng</th>
                                        <th>Thời gian tạo</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($coupons)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Không tìm thấy mã giảm giá nào phù hợp.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($coupons as $row) : 
                                            $percent = ($row['amount'] > 0) ? round(($row['used'] / $row['amount']) * 100) : 0;
                                            $is_expired = ($row['used'] >= $row['amount']);
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        <div><span class="coupon-code"><?=$row['code']?></span></div>
                                                        <div>
                                                            <?php if ($is_expired): ?>
                                                                <span class="badge badge-soft-danger"><i class="bx bx-x-circle me-1"></i>Đã dùng hết</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-soft-success"><i class="bx bx-check-circle me-1"></i>Còn <?= ($row['amount'] - $row['used']) ?> lượt</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-muted border">Toàn bộ dịch vụ</span>
                                                </td>
                                                <td>
                                                    <div style="max-width: 180px;">
                                                        <div class="d-flex justify-content-between mb-1 fs-11 fw-semibold text-muted">
                                                            <span><?=number_format($row['used'])?> / <?=number_format($row['amount'])?></span>
                                                            <span><?=$percent?>%</span>
                                                        </div>
                                                        <div class="progress progress-custom">
                                                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?=$percent?>%" aria-valuenow="<?=$percent?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-primary fs-13"><i class="bx bxs-discount me-1"></i><?=$row['discount']?>%</span>
                                                </td>
                                                <td>
                                                    <div class="small text-muted">
                                                        <span>Tối thiểu: <b class="text-dark"><?=format_cash($row['min'])?>đ</b></span><br>
                                                        <span>Tối đa: <b class="text-dark"><?=format_cash($row['max'])?>đ</b></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><i class="bx bx-calendar me-1 text-muted"></i><?=$row['createdate'];?></div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <a href="/cpanel/coupon/edit/<?=$row['id'];?>" class="btn btn-sm btn-icon btn-alt-secondary" data-bs-toggle="tooltip" title="Chỉnh sửa">
                                                            <i class="fa-solid fa-pen-to-square text-primary"></i>
                                                        </a>
                                                        <button onclick="confirmAction(<?=$row['id'];?>)" class="btn btn-sm btn-icon btn-alt-secondary" data-bs-toggle="tooltip" title="Xóa mã">
                                                            <i class="fas fa-trash text-danger"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php
                        if ($total > $sotin1trang): ?>
                            <div class="d-flex justify-content-end mt-4">
                                <?= pagination($searchUrl, $from, $total, $sotin1trang) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create Coupon -->
<div class="modal fade" id="exampleModalScrollable2" tabindex="-1" aria-labelledby="exampleModalScrollable2" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="staticBackdropLabel2"><i class="bx bx-plus-circle me-1 text-primary"></i> Tạo mã giảm giá mới</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <!-- Code -->
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label fw-semibold text-dark">Mã giảm giá <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <div class="input-group">
                                <input type="text" class="form-control text-uppercase font-monospace fw-bold" id="code" name="code" placeholder="VÍ DỤ: GIAMGIA50" required>
                                <button class="btn btn-outline-primary" type="button" onclick="randomCode()"><i class="bx bx-shuffle me-1"></i> Tạo ngẫu nhiên</button>
                            </div>
                            <small class="text-muted d-block mt-1">Nhập mã tự chọn hoặc nhấn tạo ngẫu nhiên mã 8 ký tự.</small>
                        </div>
                    </div>
                    <!-- Amount -->
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label fw-semibold text-dark">Số lượng sử dụng <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <div class="input-group" style="max-width: 200px;">
                                <button class="btn btn-outline-secondary" type="button" id="button-minus-amount"><i class="fa-solid fa-minus"></i></button>
                                <input type="number" class="form-control text-center fw-bold" placeholder="" value="1" name="amount" min="1" required>
                                <button class="btn btn-outline-secondary" type="button" id="button-plus-amount"><i class="fa-solid fa-plus"></i></button>
                            </div>
                            <small class="text-muted d-block mt-1">Tổng số lượt áp dụng mã thành công cho toàn hệ thống.</small>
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
                        </div>
                    </div>
                    <!-- Discount -->
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label fw-semibold text-dark">Phần trăm chiết khấu <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <div class="input-group" style="max-width: 200px;">
                                <input type="number" class="form-control fw-bold" name="discount" min="1" max="100" placeholder="10" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted d-block mt-1">Mức giảm giá tính theo tỷ lệ phần trăm của tổng đơn hàng (ví dụ: 10%).</small>
                        </div>
                    </div>
                    <!-- Min Value -->
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label fw-semibold text-dark">Giá trị đơn tối thiểu <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <div class="input-group" style="max-width: 300px;">
                                <input type="number" class="form-control text-end fw-semibold" value="100000" name="min" required>
                                <span class="input-group-text">VND</span>
                            </div>
                            <small class="text-muted d-block mt-1">Yêu cầu giá trị đơn hàng đạt mức tối thiểu này để sử dụng coupon.</small>
                        </div>
                    </div>
                    <!-- Max Value -->
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label fw-semibold text-dark">Giá trị giảm tối đa <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <div class="input-group" style="max-width: 300px;">
                                <input type="number" class="form-control text-end fw-semibold" value="100000000" name="max" required>
                                <span class="input-group-text">VND</span>
                            </div>
                            <small class="text-muted d-block mt-1">Mức giới hạn tiền giảm tối đa để tránh thất thoát lớn.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" name="AddCoupon" class="btn btn-primary"><i class="bx bx-check-circle me-1"></i>Tạo mã</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function random(length) {
        var result = '';
        var characters = 'QWERTYUPASDFGHJKZXCVBNM123456789';
        var charactersLength = characters.length;
        for (var i = 0; i < length; i++) {
            result += characters.charAt(Math.floor(Math.random() * charactersLength));
        }
        return result;
    }

    function randomCode() {
        document.getElementById('code').value = random(8);
    }

    const confirmAction = (id) => {
        Swal.fire({
            title: 'Xác nhận xóa?',
            text: "Bạn đồng ý thực hiện xóa mã giảm giá có ID: " + id,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Đồng ý xóa',
            cancelButtonText: 'Hủy'
        }).then(async (confirm) => {
            if (confirm.isConfirmed) {
                await Item(id);
            }
        });
    }

    const Item = async (id) => {
        Swal.fire({
            icon: "info",
            title: "Đang xử lý!",
            html: "Không được tắt trang này, vui lòng đợi trong giây lát...",
            timerProgressBar: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: '/model/admin/delete',
            method: "POST",
            dataType: "JSON",
            data: {
                action: 'removeCoupon',
                id: id
            },
            success: function(result) {
                if (result.status == 'success') {
                    Swal.fire('Thành công', `${result.msg}`, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Thất Bại', result.msg, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Thất Bại', 'Lỗi kết nối máy chủ', 'error');
            }
        });
    }
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
