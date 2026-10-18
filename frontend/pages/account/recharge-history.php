<?php
$__vynxRoot = dirname(__DIR__, 3);
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/recharge_history.php';
if (empty($user)) {
    new Redirect('/login');
    exit;
}

$isCardHistory = ($_GET['kind'] ?? '') === 'card';
$historyPath = $isCardHistory ? '/customer/card' : '/customer/deposit';
$title = $isCardHistory ? 'Lịch sử nạp thẻ cào' : 'Lịch sử nạp ngân hàng';
$history = recharge_history_load($db, (int)$data_user['id'], $isCardHistory ? 'card' : 'bank', $_GET);
$escape = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$searchFields = $isCardHistory ? ['serial' => 'Số serial', 'pin' => 'Mã thẻ (PIN)'] : ['tid' => 'Mã giao dịch', 'content' => 'Nội dung chuyển khoản'];
$historyDates = recharge_history_dates($history['filters']['purchase_date']);
require_once $__vynxRoot . '/frontend/layouts/app/header.php';
?>
<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page recharge-history-page">
        <div class="container-fluid">
            <div class="row g-4">
                <?php require_once $__vynxRoot . '/frontend/layouts/account/menu.php'; ?>
                <div class="col-lg-8 col-md-8">
                    <div class="card">
                        <div class="card-header"><h5 class="card-title mb-0"><?= $escape($title) ?></h5></div>
                        <div class="card-body">
                            <?php if ($isCardHistory && !VYNX_CARD_TOPUP_ENABLED): ?>
                                <div class="alert alert-warning" role="status"><?= $escape(VYNX_CARD_TOPUP_PAUSED_MESSAGE) ?></div>
                            <?php endif; ?>
                            <form method="get" action="<?= $escape(vynx_url($historyPath)) ?>" class="row g-3 mb-4">
                                <div class="col-12">
                                    <label for="history-query" class="form-label">Tìm giao dịch</label>
                                    <input class="form-control" type="search" id="history-query" name="q" value="<?= $escape($history['filters']['q']) ?>">
                                </div>
                                <?php foreach ($searchFields as $key => $label): ?>
                                    <div class="col-sm-6">
                                        <label for="history-<?= $key ?>" class="form-label"><?= $label ?></label>
                                        <input class="form-control" id="history-<?= $key ?>" name="<?= $key ?>" value="<?= $escape($history['filters'][$key]) ?>">
                                    </div>
                                <?php endforeach; ?>
                                <div class="col-sm-4">
                                    <label for="history-from" class="form-label">Từ ngày</label>
                                    <input class="form-control" type="date" id="history-from" name="date_from" value="<?= $historyDates ? $historyDates[0]->format('Y-m-d') : '' ?>">
                                </div>
                                <div class="col-sm-4">
                                    <label for="history-to" class="form-label">Đến ngày</label>
                                    <input class="form-control" type="date" id="history-to" name="date_to" value="<?= $historyDates ? $historyDates[1]->format('Y-m-d') : '' ?>">
                                </div>
                                <div class="col-sm-4">
                                    <label for="history-limit" class="form-label">Số dòng</label>
                                    <select class="form-select" data-vynx-native-select id="history-limit" name="limit">
                                        <?php foreach ([10, 20, 50] as $size): ?><option value="<?= $size ?>" <?= $history['limit'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button class="btn btn-primary" type="submit"><i class="ri-filter-3-line" aria-hidden="true"></i> Lọc kết quả</button>
                                    <a class="btn btn-outline-secondary" href="<?= $escape(vynx_url($historyPath)) ?>"><i class="ri-refresh-line" aria-hidden="true"></i> Xóa lọc</a>
                                </div>
                            </form>
                            <div class="table-responsive" tabindex="0" role="region" aria-label="<?= $escape($title) ?>">
                                <table class="table align-middle mb-0">
                                    <thead><tr>
                                    <?php foreach ($isCardHistory ? ['Nhà mạng', 'Số serial', 'Mã thẻ', 'Mệnh giá', 'Thực nhận', 'Trạng thái', 'Thời gian', 'Ghi chú'] : ['Mã giao dịch', 'Ngân hàng', 'Nội dung', 'Số tiền', 'Thời gian'] as $column): ?><th scope="col"><?= $column ?></th><?php endforeach; ?>
                                    </tr></thead>
                                    <tbody>
                                        <?php if (!$history['rows']): ?>
                                            <tr><td colspan="<?= $isCardHistory ? 8 : 5 ?>" class="text-center text-muted py-4">Không tìm thấy giao dịch.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($history['rows'] as $row): ?>
                                            <tr>
                                                <?php if ($isCardHistory): ?>
                                                    <td><?= $escape($row['telco']) ?></td>
                                                    <td><?= $escape($row['serial']) ?></td>
                                                    <td><?= $escape($row['pin']) ?></td>
                                                    <td><?= format_cash($row['amount']) ?>đ</td>
                                                    <td class="text-success"><?= format_cash($row['price']) ?>đ</td>
                                                    <td><?php
                                                        $status = $row['status'] ?? '';
                                                        $badge = ['completed' => ['bg-success', 'Thành công'], 'pending' => ['bg-warning', 'Đang xử lý'], 'error' => ['bg-danger', 'Thẻ lỗi']][$status] ?? ['bg-secondary', 'Khác'];
                                                    ?><span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span></td>
                                                    <td><time><?= $escape(recharge_history_time($row['create_date'])) ?></time></td>
                                                    <td><?= $escape($row['reason']) ?></td>
                                                <?php else: ?>
                                                    <td><?= $escape($row['trans_id']) ?></td>
                                                    <td><?= $escape($row['payment_method']) ?></td>
                                                    <td><?= $escape($row['description']) ?></td>
                                                    <td class="text-success">+<?= format_cash($row['amount']) ?>đ</td>
                                                    <td><time><?= $escape(recharge_history_time($row['create_time'], true)) ?></time></td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <span class="text-muted small"><?= $history['total'] ?> giao dịch</span>
                                <?= pagination_client(vynx_search_url($historyPath, array_merge($history['filters'], ['limit'=>$history['limit']])), $history['offset'], $history['total'], $history['limit']) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once $__vynxRoot . '/frontend/layouts/app/footer.php'; ?>
