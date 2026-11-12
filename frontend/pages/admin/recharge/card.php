<?php
$title = "Lịch sử nạp thẻ cào";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_GET["limit"])) {
    $limit = (int) Anti_xss($_GET["limit"]);
} else {
    $limit = 10;
}
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}

$from = ($page - 1) * $limit;
$where = ' `id` > 0 ';
$order_by = 'ORDER BY id DESC';
$username = '';
$transid = '';
$userid = '';
$pin = "";
$createdate = "";
$serial = "";
$status = "";
$shortByDate = "";

if (!empty($_GET['user_id'])) {
    $userid = Anti_xss($_GET['user_id']);
    $where .= ' AND `user_id` = ' . $userid . ' ';
}
if (!empty($_GET['username'])) {
    $username = Anti_xss($_GET['username']);
    $dataUser = $db->get_row("SELECT * FROM `users` WHERE `username` = '$username'");
    if ($dataUser) {
        $where .= ' AND `user_id` = "' . $dataUser['id'] . '" ';
    }
}

if (!empty($_GET["status"])) {
    $status = Anti_xss($_GET["status"]);
    $where .= " AND `status` = \"" . $status . "\" ";
}
if (!empty($_GET["pin"])) {
    $pin = Anti_xss($_GET["pin"]);
    $where .= " AND `pin` LIKE \"%" . $pin . "%\" ";
}
if (!empty($_GET["serial"])) {
    $serial = Anti_xss($_GET["serial"]);
    $where .= " AND `serial` LIKE \"%" . $serial . "%\" ";
}
if (!empty($_GET["create_date"])) {
    $create_date = Anti_xss($_GET["create_date"]);
    $createdate = $create_date;
    $create_date_1 = str_replace("-", "/", $create_date);
    $create_date_1 = explode(" to ", $create_date_1);
    if (isset($create_date_1[0]) && isset($create_date_1[1]) && $create_date_1[0] != $create_date_1[1]) {
        $create_date_1 = [$create_date_1[0] . " 00:00:00", $create_date_1[1] . " 23:59:59"];
        $where .= " AND `create_date` >= '" . $create_date_1[0] . "' AND `create_date` <= '" . $create_date_1[1] . "' ";
    }
}
if (isset($_GET["shortByDate"])) {
    $shortByDate = Anti_xss($_GET["shortByDate"]);
    $yesterday = date("Y-m-d", strtotime("-1 day"));
    $currentWeek = date("W");
    $currentMonth = date("m");
    $currentYear = date("Y");
    $currentDate = date("Y-m-d");
    if ($shortByDate == 1) {
        $where .= " AND `create_date` LIKE '%" . $currentDate . "%' ";
    }
    if ($shortByDate == 2) {
        $where .= " AND YEAR(create_date) = " . $currentYear . " AND WEEK(create_date, 1) = " . $currentWeek . " ";
    }
    if ($shortByDate == 3) {
        $where .= " AND MONTH(create_date) = '" . $currentMonth . "' AND YEAR(create_date) = '" . $currentYear . "' ";
    }
}

$invoices = $db->get_list("SELECT * FROM `cards` WHERE $where $order_by LIMIT $from,$limit ");
$dataSumary = $db->get_list("SELECT * FROM `cards` WHERE $where");
$totalTransactions = 0;
$totalAmount = 0;
$totalPrice = 0;
foreach ($dataSumary as $transaction) {
    $totalAmount += $transaction['amount'];
    $totalPrice += $transaction['price'];
    $totalTransactions++;
}
$yesterday = date("Y-m-d", strtotime("-1 day"));
$currentWeek = date("W");
$currentMonth = date("m");
$currentYear = date("Y");
$currentDate = date("Y-m-d");
$total_all_time = $db->get_row("SELECT SUM(amount) FROM cards WHERE `status` = 'completed' ")["SUM(amount)"] ?? 0;
$total_today = $db->get_row("SELECT SUM(amount) FROM cards WHERE `status` = 'completed' AND `create_date` LIKE '%" . $currentDate . "%' ")["SUM(amount)"] ?? 0;
?>

<style>
    .recharge-card {
        border-radius: 12px;
        border: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 4px 12px rgba(0,0,0,0.01);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .recharge-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(0,0,0,0.03);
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
    .badge-soft-warning {
        background: rgba(255, 159, 67, 0.1) !important;
        color: #ff9f43 !important;
        border: 1px solid rgba(255, 159, 67, 0.15) !important;
    }
    .search-card {
        background: #f8fafc;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }
    .table-summary-alert {
        background-color: #f8fafc;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 8px;
        padding: 12px 20px;
        margin-top: 15px;
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Đường dẫn điều hướng và tiêu đề -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-card me-1"></i> Quản lý Nạp thẻ cào</h4>
                <p class="text-muted mb-0 small">Theo dõi lịch sử giao dịch thẻ cào điện thoại & game, thống kê doanh thu và cấu hình cổng gạch thẻ.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel">Nạp tiền</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Thẻ cào</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Nút cấu hình và thống kê -->
        <div class="row">
            <div class="col-xl-12 mb-3 d-flex justify-content-end">
                <a class="btn btn-primary d-flex align-items-center gap-1 shadow-primary" href="/cpanel/recharge/card/config">
                    <i class="bx bx-cog fs-16"></i> Cấu hình Cổng gạch thẻ
                </a>
            </div>

            <!-- Cột thống kê bên trái -->
            <div class="col-xl-5">
                <div class="row g-3">
                    <!-- Tổng tiền đã nạp -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Toàn thời gian</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= format_cash($total_all_time); ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-danger rounded-circle fs-20"><i class='bx bx-wallet'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Tiền nạp trong tháng -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tháng <?= date('m') ?></p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= format_cash($db->get_row("SELECT SUM(amount) FROM cards WHERE `status`='completed' AND MONTH(create_date)='" . $currentMonth . "'AND YEAR(create_date)='" . $currentYear . "'")["SUM(amount)"] ?? 0) ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-info rounded-circle fs-20"><i class='bx bx-calendar-event'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Tiền nạp trong tuần -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Trong tuần</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= format_cash($db->get_row("SELECT SUM(amount) FROM cards WHERE `status`='completed' AND YEAR(create_date)=" . $currentYear . " AND WEEK(create_date,1)=" . $currentWeek . "")["SUM(amount)"] ?? 0) ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-warning rounded-circle fs-20"><i class='bx bx-calendar'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Tiền nạp hôm nay -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Hôm nay</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= format_cash($total_today) ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-primary rounded-circle fs-20"><i class='bx bx-coin-stack'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cột biểu đồ thống kê -->
            <div class="col-xl-7 col-12">
                <div class="card custom-card">
                    <div class="card-header">
                        <div class="card-title text-uppercase"><i class="bx bx-bar-chart-alt-2 me-1"></i>Thống kê nạp tiền tháng <?= date('m') ?></div>
                    </div>
                    <div class="card-body">
                        <canvas id="chartjs-line" class="chartjs-chart" style="max-height: 215px;"></canvas>
                        <script>
                            (function() {
                                Chart.defaults.borderColor = "rgba(142, 156, 173, 0.08)";
                                Chart.defaults.color = "#8c9097";
                                const labels = [
                                    <?php
                                    $month = date('m');
                                    $year = date('Y');
                                    $numOfDays = custom_cal_days_in_month($month, $year);

                                    for ($day = 1; $day <= $numOfDays; $day++) {
                                        echo "\"$day/$month/$year\",";
                                    }
                                    ?>
                                ];
                                const data = {
                                    labels: labels,
                                    datasets: [{
                                        label: 'Doanh thu nạp thẻ cào (VND)',
                                        backgroundColor: 'rgba(234, 84, 85, 0.85)',
                                        borderColor: 'rgb(234, 84, 85)',
                                        borderWidth: 1.5,
                                        borderRadius: 4,
                                        data: [
                                            <?php
                                            $data = [];
                                            for ($day = 1; $day <= $numOfDays; $day++) {
                                                $date = "$year-$month-$day";
                                                $row = $db->get_row("SELECT SUM(amount) FROM cards WHERE DATE(create_date) = '$date' AND `status` = 'completed'");
                                                $data[$day - 1] = $row["SUM(amount)"] ?? 0;
                                            }
                                            for ($i = 0; $i < $numOfDays; $i++) {
                                                echo "$data[$i],";
                                            }
                                            ?>
                                        ],
                                    }]
                                };
                                const config = {
                                    type: 'bar',
                                    data: data,
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: false
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    callback: function(value) {
                                                        return value.toLocaleString('vi-VN') + 'đ';
                                                    }
                                                }
                                            }
                                        }
                                    }
                                };
                                const myChart = new Chart(
                                    document.getElementById('chartjs-line'),
                                    config
                                );
                            })();
                        </script>
                    </div>
                </div>
            </div>
        </div>

        <!-- Thẻ lịch sử -->
        <div class="row mt-4">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header">
                        <div class="card-title text-uppercase"><i class="bx bx-history me-1"></i>Lịch sử nạp thẻ cào</div>
                    </div>
                    <div class="card-body">
                        <!-- Biểu mẫu bộ lọc -->
                        <form action="" class="search-card" name="formSearch" method="GET">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">ID Thành viên</label>
                                    <input class="form-control" value="<?= $userid ?>" name="user_id" placeholder="VD: 330">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Tài khoản</label>
                                    <input class="form-control" value="<?= $username ?>" name="username" placeholder="VD: truongvu2">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Mã PIN</label>
                                    <input class="form-control" value="<?= $pin ?>" name="pin" placeholder="Nhập mã pin...">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Số Serial</label>
                                    <input class="form-control" value="<?= $serial ?>" name="serial" placeholder="Nhập serial...">
                                </div>
                            </div>
                            
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">
                                <div class="d-flex gap-3 align-items-center flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Trạng thái:</span>
                                        <select class="form-select w-auto" name="status">
                                            <option value="">Tất cả</option>
                                            <option <?= $status == "pending" ? "selected" : "" ?> value="pending">Đang chờ</option>
                                            <option <?= $status == "error" ? "selected" : "" ?> value="error">Thẻ lỗi</option>
                                            <option <?= $status == "completed" ? "selected" : "" ?> value="completed">Thành công</option>
                                        </select>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Thời gian:</span>
                                        <input type="text" name="create_date" class="form-control js-flatpickr w-auto" id="example-flatpickr-range" value="<?= $createdate ?>" placeholder="Chọn khoảng ngày..." data-mode="range" style="min-width: 200px;">
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Hiển thị:</span>
                                        <select name="limit" onchange="this.form.submit()" class="form-select w-auto">
                                            <option <?= $limit == 5 ? "selected" : "" ?> value="5">5</option>
                                            <option <?= $limit == 10 ? "selected" : "" ?> value="10">10</option>
                                            <option <?= $limit == 20 ? "selected" : "" ?> value="20">20</option>
                                            <option <?= $limit == 50 ? "selected" : "" ?> value="50">50</option>
                                            <option <?= $limit == 100 ? "selected" : "" ?> value="100">100</option>
                                        </select>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Lọc theo ngày:</span>
                                        <select name="shortByDate" onchange="this.form.submit()" class="form-select w-auto">
                                            <option value="">Tất cả</option>
                                            <option <?= $shortByDate == 1 ? "selected" : "" ?> value="1">Hôm nay</option>
                                            <option <?= $shortByDate == 2 ? "selected" : "" ?> value="2">Tuần này</option>
                                            <option <?= $shortByDate == 3 ? "selected" : "" ?> value="3">Tháng này</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary px-4" type="submit"><i class="fa fa-search me-1"></i> Tìm kiếm</button>
                                    <a class="btn btn-outline-secondary vynx-filter-reset" href="/cpanel/recharge/card" data-bs-toggle="tooltip" title="Xóa bộ lọc"><i class="ri-filter-off-line"></i> Xóa lọc</a>
                                </div>
                            </div>
                        </form>

                        <!-- Bảng dữ liệu -->
                        <div class="table-responsive">
                            <table class="table text-nowrap table-striped table-hover table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Khách hàng</th>
                                        <th class="text-center">Loại thẻ (Telco)</th>
                                        <th>Thông tin thẻ (Serial / Pin)</th>
                                        <th>Mệnh giá gửi</th>
                                        <th>Thực nhận</th>
                                        <th class="text-center">Trạng thái</th>
                                        <th>Thời gian gửi</th>
                                        <th>Thời gian xử lý</th>
                                        <th>Lý do lỗi (nếu có)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($invoices)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">Không tìm thấy lịch sử nạp thẻ cào nào phù hợp.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($invoices as $row) : 
                                            // Tự dựng nhãn trạng thái để đồng bộ với kiểu nhãn nền nhạt của giao diện
                                            $status_badge = '';
                                            if ($row["status"] == "completed") {
                                                $status_badge = '<span class="badge badge-soft-success"><i class="bx bx-check-circle me-1"></i>Thành công</span>';
                                            } elseif ($row["status"] == "pending") {
                                                $status_badge = '<span class="badge badge-soft-warning"><i class="bx bx-loader fa-spin me-1"></i>Đang chờ</span>';
                                            } else {
                                                $status_badge = '<span class="badge badge-soft-danger"><i class="bx bx-x-circle me-1"></i>Lỗi thẻ</span>';
                                            }
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar bg-primary-transparent text-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                            <i class="bx bx-user fs-14"></i>
                                                        </div>
                                                        <div>
                                                            <a class="fw-semibold text-primary" href="/cpanel/user/edit/<?= $row['user_id'] ?>"><?= htmlspecialchars(getRowUser($row['user_id'], 'username')) ?></a>
                                                            <div class="fs-11 text-muted">ID: <?= $row['user_id'] ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-dark text-white fw-bold text-uppercase"><?=$row["telco"]?></span>
                                                </td>
                                                <td>
                                                    <div class="small">
                                                        <span class="text-muted">Ser:</span> <code class="font-monospace text-dark fw-bold"><?=$row["serial"]?></code><br>
                                                        <span class="text-muted">Pin:</span> <code class="font-monospace text-dark fw-bold"><?=$row["pin"]?></code>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-danger fs-12"><?= format_cash($row["amount"]) ?>đ</span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-success fs-12"><?= format_cash($row["price"]) ?>đ</span>
                                                </td>
                                                <td class="text-center">
                                                    <?=$status_badge?>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><i class="bx bx-time-five text-muted me-1"></i><?=$row["create_date"]?></div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><i class="bx bx-time text-muted me-1"></i><?=$row["update_date"]?></div>
                                                </td>
                                                <td>
                                                    <span class="text-wrap small text-danger"><?=$row["reason"]?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Các thông báo tóm tắt cuối phần nội dung -->
                        <div class="table-summary-alert d-md-flex d-block justify-content-between align-items-center small text-muted">
                            <div>Tổng số lượng giao dịch: <b class="text-dark"><?= number_format($totalTransactions) ?></b> giao dịch</div>
                            <div>Tổng mệnh giá: <b class="text-danger"><?= format_cash($totalAmount) ?>đ</b></div>
                            <div>Thực nhận: <b class="text-success"><?= format_cash($totalPrice) ?>đ</b></div>
                        </div>

                        <!-- Điều khiển phân trang -->
                        <?php
                        $total = $db->num_rows("SELECT id FROM `cards` WHERE $where");
                        if ($total > $limit) : ?>
                            <div class="d-flex justify-content-end mt-4">
                                <?= pagination("/cpanel/recharge/card?user_id=$userid&username=$username&pin=$pin&serial=$serial&status=$status&create_date=$createdate&limit=$limit&shortByDate=$shortByDate&", $from, $total, $limit) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
