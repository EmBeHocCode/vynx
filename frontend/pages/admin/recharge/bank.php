<?php
$title = "Lịch sử tiền vào";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/admin_bank_history.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/recharge_history.php');
$history = admin_bank_history_load($db, $_GET);
$invoices = $history['rows'];
$total = $totalTransactions = $history['total'];
$totalAmount = $history['amount'];
$sotin1trang = $limit = $history['limit'];
$page = $history['page'];
$from = $history['offset'];
$username = $history['filters']['username'];
$transid = $history['filters']['transid'];
$description = $history['filters']['content'];
$userid = $history['filters']['user_id'];
$method = $history['filters']['method'];
$createdate = $history['filters']['createdate'];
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
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-bank me-1"></i> Lịch sử tiền vào</h4>
                <p class="text-muted mb-0 small">Ngân hàng và quản trị bổ sung của toàn bộ người dùng, tách riêng với doanh số dịch vụ.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel">Thanh toán</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Tiền vào</li>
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
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tổng tiền vào</p>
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
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tiền vào tháng <?= date('m') ?></p>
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
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tiền vào trong tuần</p>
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
                                        <p class="text-muted small fw-semibold text-uppercase mb-1">Tiền vào hôm nay</p>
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
                        <div class="card-title text-uppercase"><i class="bx bx-bar-chart-alt-2 me-1"></i>Thống kê tiền vào tháng <?= date('m') ?></div>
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
                                        label: 'Tiền vào qua ngân hàng (VND)',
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
                        <div class="card-title text-uppercase"><i class="bx bx-history me-1"></i>Giao dịch tiền vào</div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <form action="" class="search-card" name="formSearch" method="GET">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="bank-search-query" class="form-label">Tìm giao dịch</label>
                                    <input id="bank-search-query" class="form-control" type="search" name="q" value="<?= htmlspecialchars($history['filters']['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm giao dịch...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">ID Thành viên</label>
                                    <input class="form-control" value="<?= htmlspecialchars($userid, ENT_QUOTES, 'UTF-8') ?>" name="user_id" placeholder="VD: 330">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Tài khoản</label>
                                    <input class="form-control" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" name="username" placeholder="VD: truongvu2">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Mã giao dịch</label>
                                    <input class="form-control" value="<?= htmlspecialchars($transid, ENT_QUOTES, 'UTF-8') ?>" name="transid" placeholder="Mã giao dịch...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Nội dung CK</label>
                                    <input class="form-control" value="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>" name="content" placeholder="Nội dung chuyển khoản...">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Nguồn ghi nhận</label>
                                    <input class="form-control" value="<?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?>" name="method" placeholder="VD: MBBank, Momo">
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Thời gian</label>
                                    <input type="text" name="createdate" class="form-control" id="daterange" value="<?= htmlspecialchars($createdate, ENT_QUOTES, 'UTF-8') ?>" placeholder="Chọn khoảng ngày...">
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
                                        <select name="shortByDate" onchange="this.form.elements.createdate.value = ''; this.form.submit()" class="form-select w-auto">
                                            <option value="" <?= $history['filters']['shortByDate'] === '' ? 'selected' : '' ?>>Tất cả</option>
                                            <option value="1" <?= $history['filters']['shortByDate'] === '1' ? 'selected' : '' ?>>Tiền vào hôm nay</option>
                                            <option value="2" <?= $history['filters']['shortByDate'] === '2' ? 'selected' : '' ?>>Tuần này</option>
                                            <option value="3" <?= $history['filters']['shortByDate'] === '3' ? 'selected' : '' ?>>Tháng này</option>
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
                                        <th>Phương thức</th>
                                        <th>Mã giao dịch</th>
                                        <th>Nội dung chuyển khoản</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($invoices)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Không tìm thấy giao dịch tiền vào phù hợp.</td>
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
                                                            <a class="fw-semibold text-primary" href="/cpanel/user/edit/<?= (int)$row['user_id'] ?>"><?= htmlspecialchars((string)($row['customer_username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
                                                            <div class="fs-11 text-muted">ID: <?= (int)$row['user_id'] ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold"><i class="bx bx-time-five text-muted me-1"></i><?= recharge_history_time($row['create_time'], true) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-success fs-12">+<?= format_cash($row['amount']) ?>đ</span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-primary fs-12">+<?= format_cash($row['amount']) ?>đ</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border fw-bold"><i class="bx bx-credit-card me-1"></i><?= htmlspecialchars(recharge_history_method_label($row['payment_method']), ENT_QUOTES, 'UTF-8') ?></span>
                                                </td>
                                                <td>
                                                    <code class="font-monospace fw-semibold text-muted"><?= htmlspecialchars((string)$row['trans_id'], ENT_QUOTES, 'UTF-8') ?></code>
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
                        if ($total > $sotin1trang) : ?>
                            <div class="d-flex justify-content-end mt-4">
                                <?= pagination('/cpanel/recharge?' . $history['query'] . '&', $from, $total, $sotin1trang) ?>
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
