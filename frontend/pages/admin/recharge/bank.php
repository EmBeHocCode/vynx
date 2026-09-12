<?php
$title = "Lịch sử nạp tiền Ngân hàng";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

$sotin1trang = 10;
if (isset($_GET['page'])) {
    $page = Anti_xss(intval($_GET['page']));
} else {
    $page = 1;
}

$from = ($page - 1) * $sotin1trang;
$where = ' `id` > 0 ';
$order_by = 'ORDER BY id DESC';
$username = '';
$transid = '';
$limit = '';
$description = '';
$userid = '';
$method = '';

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

if (!empty($_GET['content'])) {
    $description = Anti_xss($_GET['content']);
    $where .= ' AND `description` LIKE "%' . $description . '%" ';
}
if (!empty($_GET['transid'])) {
    $transid = Anti_xss($_GET['transid']);
    $where .= ' AND `trans_id` LIKE "%' . $transid . '%" ';
}
if (!empty($_GET['method'])) {
    $method = Anti_xss($_GET['method']);
    $where .= ' AND `payment_method` LIKE "%' . $method . '%" ';
}
if (!empty($_GET['limit'])) {
    $limit = Anti_xss($_GET['limit']);
    $sotin1trang = $limit;
}
$createdate = '';
if (!empty($_GET['createdate'])) {
    $createdate = Anti_xss($_GET['createdate']);
    $create_date_1 = $createdate;
    $create_date_1 = explode(' to ', $create_date_1);
    if (isset($create_date_1[0]) && isset($create_date_1[1]) && $create_date_1[0] != $create_date_1[1]) {
        $create_date_1 = [$create_date_1[0] . ' 00:00:00', $create_date_1[1] . ' 23:59:59'];
        $where .= " AND `create_date` >= '" . $create_date_1[0] . "' AND `create_date` <= '" . $create_date_1[1] . "' ";
    }
}

$invoices = $db->get_list("SELECT * FROM `invoices` WHERE $where $order_by LIMIT $from,$sotin1trang ");
$dataSumary = $db->get_list("SELECT * FROM `invoices` WHERE $where");
$totalTransactions = 0;
$totalAmount = 0;
foreach ($dataSumary as $transaction) {
    $totalAmount += $transaction['amount'];
    $totalTransactions++;
}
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
        <!-- Breadcrumb & Header -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-bank me-1"></i> Quản lý Nạp tiền Ngân hàng</h4>
                <p class="text-muted mb-0 small">Theo dõi lịch sử hóa đơn nạp tự động, thống kê doanh thu và cấu hình cổng API thanh toán.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel">Nạp tiền</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Ngân hàng</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Upper Config Button & Stats -->
        <div class="row">
            <div class="col-xl-12 mb-3 d-flex justify-content-end">
                <a class="btn btn-primary d-flex align-items-center gap-1 shadow-primary" href="/cpanel/recharge/bank/config">
                    <i class="bx bx-cog fs-16"></i> Cấu hình Cổng thanh toán
                </a>
            </div>

            <!-- Stats Left Column -->
            <div class="col-xl-5">
                <div class="row g-3">
                    <!-- Total Recharged -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Toàn thời gian</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= format_cash($db->get_row("SELECT SUM(`amount`) FROM `invoices` ")['SUM(`amount`)'] ?? 0); ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-danger rounded-circle fs-20"><i class='bx bx-wallet'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Month Recharged -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tháng <?= date('m') ?></p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= rechargeBankMonth(); ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-info rounded-circle fs-20"><i class='bx bx-calendar-event'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Week Recharged -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Trong tuần</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= rechargeBankWeekday() ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-warning rounded-circle fs-20"><i class='bx bx-calendar'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Today Recharged -->
                    <div class="col-xl-6 col-md-6 col-12">
                        <div class="card recharge-card mb-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Hôm nay</p>
                                        <h5 class="fw-bold mb-0 text-dark"><?= rechargeBankDay() ?>đ</h5>
                                    </div>
                                    <span class="avatar text-bg-primary rounded-circle fs-20"><i class='bx bx-coin-stack'></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Chart Column -->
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
                                        label: 'Doanh thu nạp tiền tự động (VND)',
                                        backgroundColor: 'rgba(132, 90, 223, 0.85)',
                                        borderColor: 'rgb(132, 90, 223)',
                                        borderWidth: 1.5,
                                        borderRadius: 4,
                                        data: [
                                            <?php
                                            $data = [];
                                            for ($day = 1; $day <= $numOfDays; $day++) {
                                                $date = "$year-$month-$day";
                                                $row = $db->get_row("SELECT SUM(`amount`) FROM `invoices` WHERE DATE(FROM_UNIXTIME(create_time)) = '$date'");
                                                $data[$day - 1] = $row['SUM(`amount`)'] ?? 0;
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

        <!-- History Transactions Card -->
        <div class="row mt-4">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header">
                        <div class="card-title text-uppercase"><i class="bx bx-history me-1"></i>Lịch sử nạp tiền tự động</div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <form action="" class="search-card" name="formSearch" method="GET">
                            <div class="row g-3 align-items-end">
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">ID Thành viên</label>
                                    <input class="form-control" value="<?= $userid ?>" name="user_id" placeholder="VD: 330">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Tài khoản</label>
                                    <input class="form-control" value="<?= $username ?>" name="username" placeholder="VD: truongvu2">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Mã giao dịch</label>
                                    <input class="form-control" value="<?= $transid ?>" name="transid" placeholder="Mã giao dịch...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Nội dung CK</label>
                                    <input class="form-control" value="<?= $description ?>" name="content" placeholder="Nội dung nạp...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Ngân hàng</label>
                                    <input class="form-control" value="<?= $method ?>" name="method" placeholder="VD: MBBank, Momo">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Thời gian</label>
                                    <input type="text" name="createdate" class="form-control" id="daterange" value="<?= $createdate ?>" placeholder="Chọn khoảng ngày...">
                                </div>
                            </div>
                            
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">
                                <div class="d-flex gap-3 align-items-center">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Hiển thị:</span>
                                        <select name="limit" onchange="this.form.submit()" class="form-select w-auto">
                                            <option value="5" <?= $sotin1trang == 5 ? 'selected' : '' ?>>5</option>
                                            <option value="10" <?= $sotin1trang == 10 ? 'selected' : '' ?>>10</option>
                                            <option value="20" <?= $sotin1trang == 20 ? 'selected' : '' ?>>20</option>
                                            <option value="50" <?= $sotin1trang == 50 ? 'selected' : '' ?>>50</option>
                                            <option value="100" <?= $sotin1trang == 100 ? 'selected' : '' ?>>100</option>
                                        </select>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Lọc theo ngày:</span>
                                        <select name="shortByDate" onchange="this.form.submit()" class="form-select w-auto">
                                            <option value="">Tất cả</option>
                                            <option value="1">Hôm nay</option>
                                            <option value="2">Tuần này</option>
                                            <option value="3">Tháng này</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary px-4" type="submit"><i class="fa fa-search me-1"></i> Tìm kiếm</button>
                                    <a class="btn btn-outline-secondary vynx-filter-reset" href="/cpanel/recharge" data-bs-toggle="tooltip" title="Xóa bộ lọc"><i class="ri-filter-off-line"></i> Xóa lọc</a>
                                </div>
                            </div>
                        </form>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table text-nowrap table-striped table-hover table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Khách hàng</th>
                                        <th>Thời gian nhận</th>
                                        <th>Số tiền gửi</th>
                                        <th>Thực nhận</th>
                                        <th>Cổng nạp</th>
                                        <th>Mã giao dịch</th>
                                        <th>Nội dung chuyển khoản</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($invoices)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Không tìm thấy lịch sử nạp tiền nào phù hợp.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($invoices as $row) : ?>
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
                                                <td>
                                                    <div class="small fw-semibold"><i class="bx bx-time-five text-muted me-1"></i><?= date('Y-m-d H:i:s', $row['create_time']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-success fs-12">+<?= format_cash($row['amount']) ?>đ</span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-primary fs-12">+<?= format_cash($row['amount']) ?>đ</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border fw-bold"><i class="bx bx-credit-card me-1"></i><?= $row['payment_method'] ?></span>
                                                </td>
                                                <td>
                                                    <code class="font-monospace fw-semibold text-muted"><?=$row['trans_id']?></code>
                                                </td>
                                                <td>
                                                    <span class="text-wrap small fs-12 text-muted"><?= htmlspecialchars($row['description']) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Summary footer alerts -->
                        <div class="table-summary-alert d-md-flex d-block justify-content-between align-items-center small text-muted">
                            <div>Tổng số lượng giao dịch: <b class="text-dark"><?= number_format($totalTransactions) ?></b> giao dịch</div>
                            <div>Đã thanh toán: <b class="text-success"><?= format_cash($totalAmount) ?>đ</b></div>
                            <div>Thực nhận: <b class="text-primary"><?= format_cash($totalAmount) ?>đ</b></div>
                        </div>

                        <!-- Pagination -->
                        <?php
                        $total = $db->num_rows("SELECT id FROM `invoices` WHERE $where");
                        if ($total > $sotin1trang) : ?>
                            <div class="d-flex justify-content-end mt-4">
                                <?= pagination("/cpanel/recharge?user_id=$userid&username=$username&transid=$transid&content=$description&method=$method&createdate=$createdate&limit=$limit&shortByDate=&", $from, $total, $sotin1trang) ?>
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
