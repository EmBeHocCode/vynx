<?php
$title = "Dashboard";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
if (isset($_POST['AddPromotion']) && vynx_admin_can($data_user, 'coupon.write')) {
    $isInsert = $db->insert("promotions", [
        'amount'        => Anti_xss($_POST['amount']),
        'discount'      => Anti_xss($_POST['discount']),
        'create_date'    => gettime(),
        'update_date'    => gettime()
    ]);
    if ($isInsert) {
        insert_log($data_user['id'], "Thêm mốc khuyến mãi (" . format_cash(Anti_xss($_POST['amount'])) . " - " . Anti_xss($_POST['discount']) . "%) vào hệ thống.");
        vynx_admin_feedback_redirect('Thêm thành công !', 'success');
    } else {
        vynx_admin_feedback_redirect('Thêm thất bại !', 'error');
    }
}
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/search_filters.php');
$q = vynx_search_input($_GET, 'q');
$shortByDate = vynx_search_input($_GET, 'shortByDate');
$clauses = ['`id` > 0'];
$params = [];
vynx_search_text_filter($clauses, $params, ['CAST(`id` AS CHAR)', 'CAST(`amount` AS CHAR)', 'CAST(`discount` AS CHAR)'], $q);
vynx_search_date_filter($clauses, $params, '`create_date`', '', $shortByDate);
$where = implode(' AND ', $clauses);
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM `promotions` WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total);
$limit = $paging['limit'];
$sotin1trang = $limit;
$page = $paging['page'];
$from = $paging['offset'];
$promotions = $db->get_list_safe("SELECT * FROM `promotions` WHERE $where ORDER BY id DESC LIMIT $from,$sotin1trang", $params);
$searchUrl = htmlspecialchars(vynx_search_url('/cpanel/promotions', compact('q', 'shortByDate', 'limit')), ENT_QUOTES, 'UTF-8');
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0">Ngân hàng</h1>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Nạp tiền</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Ngân hàng</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            DANH SÁCH MỐC NẠP TIỀN
                        </div>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#exampleModalScrollable2" class="btn btn-sm btn-primary shadow-primary"><i class="ri-add-line fw-semibold align-middle"></i> Tạo mốc nạp mới</button>
                    </div>
                    <div class="card-body">
                        <form action="" class="align-items-center mb-3" name="formSearch" method="GET">
                            <div class="row g-3 align-items-end mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="promotion-search">Tìm kiếm</label>
                                    <input id="promotion-search" class="form-control" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="ID, số tiền, chiết khấu">
                                </div>
                                <div class="col-md-6 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-search me-1"></i> Tìm kiếm</button>
                                    <a href="/cpanel/promotions" class="btn btn-outline-secondary vynx-filter-reset" title="Bỏ lọc"><i class="ri-filter-off-line"></i></a>
                                </div>
                            </div>
                            <div class="top-filter">
                                <div class="filter-show">
                                    <label class="filter-label">Show :</label>
                                    <select name="limit" onchange="this.form.submit()" class="form-select filter-select">
                                        <?php foreach ([5, 10, 20, 50, 100, 500, 1000] as $size): ?>
                                            <option value="<?= $size ?>" <?= $limit === $size ? 'selected' : '' ?>><?= $size ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="filter-short">
                                    <label class="filter-label">Short by Date:</label>
                                    <select name="shortByDate" onchange="this.form.submit()" class="form-select filter-select">
                                        <option value="" <?= $shortByDate === '' ? 'selected' : '' ?>>Tất cả</option>
                                        <option value="1" <?= $shortByDate === '1' ? 'selected' : '' ?>>Hôm nay </option>
                                        <option value="2" <?= $shortByDate === '2' ? 'selected' : '' ?>>Tuần này </option>
                                        <option value="3" <?= $shortByDate === '3' ? 'selected' : '' ?>>
                                            Tháng này </option>
                                    </select>
                                </div>
                            </div>
                        </form>
                        <div class="table-responsive mb-3">
                            <table class="table text-nowrap table-striped table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th class="text-center">
                                            <div class="form-check form-check-md d-flex align-items-center">
                                                <input type="checkbox" class="form-check-input" name="check_all" id="check_all_checkbox" value="option1">
                                            </div>
                                        </th>
                                        <th class="text-center">Số tiền nạp tổi thiểu</th>
                                        <th class="text-center">Khuyến mãi thêm</th>
                                        <th class="text-center">Thời gian thêm</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($promotions)): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">Không tìm thấy mốc khuyến mãi nào.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($promotions as $row) : ?>
                                        <tr>
                                            <td class="text-center">
                                                <div class="form-check form-check-md d-flex align-items-center">
                                                    <input type="checkbox" class="form-check-input checkbox" data-id="<?= $row['id'] ?>" name="checkbox" value="<?= $row['id'] ?>" />
                                                </div>
                                            </td>
                                            <td class="text-center"><b style="font-size:15px;">>=
                                                    <?= format_cash($row['amount']) ?>đ</b></td>
                                            <td class="text-center"><span style="font-size: 15px;" class="badge bg-primary"><?= $row['discount'] ?>%</span></td>
                                            <td class="text-center"><?= $row['create_date'] ?></td>
                                            <td class="text-center">
                                                <a type="button" onclick="confirmAction(<?= $row['id'] ?>)" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <td colspan="9">
                                        <div class="btn-list">
                                            <button type="button" onclick="confirmDeleteAccount()" class="btn btn-outline-danger shadow-danger btn-wave btn-sm"><i class="fa-solid fa-trash"></i> XÓA KHUYẾN MÃI</button>
                                        </div>
                                    </td>
                                </tfoot>
                            </table>
                        </div>
                        <div class="row">

                            <div class="col-sm-12 col-md-12 mb-3">
                                <div class="pagination-style-1">
                                    <div class="d-flex justify-content-center">
                                        <?php
                                        if ($total > $sotin1trang) {
                                            echo '<center>' . pagination($searchUrl, $from, $total, $sotin1trang) . '</center>';
                                        } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="exampleModalScrollable2" tabindex="-1" aria-labelledby="exampleModalScrollable2" data-bs-keyboard="false" aria-hidden="true">
    <!-- Scrollable modal -->
    <div class="modal-dialog modal-dialog-centered modal-lg dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="staticBackdropLabel2"><i class="fa-solid fa-plus"></i> Tạo mốc nạp mới
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Nạp tối thiểu (<span class="text-danger">*</span>)</label>
                        <div class="col-sm-8">
                            <div class="input-group">
                                <input type="text" class="form-control" name="amount" required>
                                <span class="input-group-text">
                                    VND </span>
                            </div>
                            <small>Số tiền nạp tối thiểu để được nhận khuyến mãi</small>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <label class="col-sm-4 col-form-label" for="example-hf-email">Khuyến mãi (<span class="text-danger">*</span>)</label>
                        <div class="col-sm-8">
                            <div class="input-group">
                                <input type="text" class="form-control" name="discount" required>
                                <span class="input-group-text">
                                    <i class="fa-solid fa-percent"></i>
                                </span>
                            </div>
                            <small>Nhập chiết khấu khuyến mãi VD: 10 (tức khuyến mãi 10% khi nhập nạp tiền đủ
                                mốc)</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light " data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="AddPromotion" class="btn btn-primary shadow-primary btn-wave"><i class="fa fa-fw fa-plus me-1"></i>
                        Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
     const confirmAction = (id) => {
        Swal.fire({
            title: 'Xác Nhận!',
            text: "Bạn đồng ý thực hiện xóa mốc khuyến mãi "+ id,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Đồng ý',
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
            html: "Không được tắt trang này, vui lòng đợi trong giây lát!",
            timerProgressBar: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            didOpen: () => {
                Swal.showLoading();
            },
            willClose: () => {},
        });

        $.ajax({
            url: '/model/admin/delete',
            method: "POST",
            dataType: "JSON",
            data: {
                action: 'removePromotion',
                id: id
            },
            success: function(result) {
                if (result.status == 'success') {
                    Swal.fire('Thành công',
                        `${result.msg}`,
                        'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Thất Bại', result.msg, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire('Thất Bại', xhr.responseText, 'error');
            }
        });
    }
    function postRemoveAccount(id) {
        $.ajax({
            url: "/model/admin/delete",
            type: 'POST',
            dataType: "JSON",
            data: {
                action: 'removePromotion',
                id: id
            },
            success: function(response) {
                if (response.status == 'success') {
                    showMessage('success', 'Mục đã được xóa thành công ' + id);
                } else {
                    showMessage('error', 'Đã xảy ra lỗi khi xóa mục ' + id);
                }
            }
        });
    }

    function confirmDeleteAccount() {
        var checkbox = document.getElementsByName('checkbox');
        var isAnyCheckboxChecked = false;
        for (var i = 0; i < checkbox.length; i++) {
            if (checkbox[i].checked === true) {
                isAnyCheckboxChecked = true;
                break;
            }
        }
        if (!isAnyCheckboxChecked) {
            VynxAdminFeedback.show('Lỗi: Vui lòng chọn ít nhất một bản ghi.', 'warning');
            return;
        }
        var result = confirm('Bạn có đồng ý xóa các bản ghi đã chọn không?');
        if (result) {
            function postUpdatesSequentially(index) {
                if (index < checkbox.length) {
                    if (checkbox[index].checked === true) {
                        postRemoveAccount(checkbox[index].value);
                    }
                    setTimeout(function() {
                        postUpdatesSequentially(index + 1);
                    }, 100);
                } else {
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                }
            }
            postUpdatesSequentially(0);
        }
    }

    $(function() {
        $('#check_all_checkbox').on('click', function() {
            $('.checkbox').prop('checked', this.checked);
        });
        $('.checkbox').on('click', function() {
            $('#check_all_checkbox').prop('checked', $('.checkbox:checked')
                .length === $('.checkbox').length);
        });
    });
</script>
<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');

?>
