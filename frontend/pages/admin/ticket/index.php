<?php
$title = "Quản lý Hỗ trợ (Tickets)";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/services/search_filters.php');
$status = vynx_search_input($_GET, 'status');
$q = vynx_search_input($_GET, 'q');
$clauses = ['1=1'];
$params = [];
vynx_search_text_filter($clauses, $params, ['CAST(t.id AS CHAR)', 't.subject', 'u.username', 'u.name', 't.status'], $q);
if ($status !== '') {
    if (in_array($status, ['open', 'answered', 'closed'], true)) {
        $clauses[] = 't.status = ?';
        $params[] = $status;
    } else {
        $clauses[] = '0=1';
    }
}
$where = implode(' AND ', $clauses);
$ticketSource = '`tbl_tickets` t LEFT JOIN `users` u ON u.id = t.user_id';
$total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM $ticketSource WHERE $where", $params)['total'] ?? 0);
$paging = vynx_search_paging($_GET, $total, [20], 20);
$limit = $paging['limit'];
$page = $paging['page'];
$from = $paging['offset'];
$listTickets = $db->get_list_safe("SELECT t.*, u.username FROM $ticketSource WHERE $where ORDER BY t.updated_at DESC LIMIT $from,$limit", $params);
$searchUrl = htmlspecialchars(vynx_search_url('/cpanel/ticket', compact('status', 'q')), ENT_QUOTES, 'UTF-8');

$total_open = $db->num_rows("SELECT id FROM `tbl_tickets` WHERE `status` = 'open'");
$total_answered = $db->num_rows("SELECT id FROM `tbl_tickets` WHERE `status` = 'answered'");
$total_closed = $db->num_rows("SELECT id FROM `tbl_tickets` WHERE `status` = 'closed'");
?>

<style>
    .stats-card {
        border-radius: 12px;
        border: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 4px 12px rgba(0,0,0,0.01);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(0,0,0,0.03);
    }
    .badge-soft-primary {
        background: rgba(4, 169, 245, 0.1) !important;
        color: #04a9f5 !important;
        border: 1px solid rgba(4, 169, 245, 0.15) !important;
    }
    .badge-soft-success {
        background: rgba(40, 199, 111, 0.1) !important;
        color: #28c76f !important;
        border: 1px solid rgba(40, 199, 111, 0.15) !important;
    }
    .badge-soft-secondary {
        background: rgba(130, 134, 139, 0.1) !important;
        color: #82868b !important;
        border: 1px solid rgba(130, 134, 139, 0.15) !important;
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
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-headset me-1"></i> Quản lý Ticket Hỗ trợ</h4>
                <p class="text-muted mb-0 small">Theo dõi và phản hồi các yêu cầu hỗ trợ kỹ thuật hoặc thắc mắc từ khách hàng.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel">Cpanel</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Tickets</li>
                    </ol>
                </nav>
            </div>
        </div>
        
        <!-- Stats Cards Row -->
        <div class="row g-3 mb-4">
            <!-- Open Tickets -->
            <div class="col-xl-4 col-md-6 col-12">
                <div class="card stats-card mb-0">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted small fw-semibold text-uppercase mb-1">Chờ xử lý (Open)</p>
                                <h4 class="fw-bold mb-0 text-primary"><?= number_format($total_open) ?></h4>
                            </div>
                            <span class="avatar text-bg-primary rounded-circle fs-20"><i class='bx bx-envelope-open'></i></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Answered Tickets -->
            <div class="col-xl-4 col-md-6 col-12">
                <div class="card stats-card mb-0">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted small fw-semibold text-uppercase mb-1">Đã trả lời (Answered)</p>
                                <h4 class="fw-bold mb-0 text-success"><?= number_format($total_answered) ?></h4>
                            </div>
                            <span class="avatar text-bg-success rounded-circle fs-20"><i class='bx bx-chat'></i></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Closed Tickets -->
            <div class="col-xl-4 col-md-6 col-12">
                <div class="card stats-card mb-0">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted small fw-semibold text-uppercase mb-1">Đã đóng (Closed)</p>
                                <h4 class="fw-bold mb-0 text-secondary"><?= number_format($total_closed) ?></h4>
                            </div>
                            <span class="avatar text-bg-secondary rounded-circle fs-20"><i class='bx bx-folder-minus'></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tickets List Card -->
        <div class="card custom-card">
            <div class="card-header">
                <div class="card-title text-uppercase"><i class="bx bx-list-ul me-1"></i>Danh sách yêu cầu hỗ trợ</div>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form action="" class="search-card" name="formSearch" method="GET">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4 col-12">
                            <label class="form-label small fw-semibold text-muted mb-1">Tìm kiếm</label>
                            <input class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" name="q" placeholder="ID, chủ đề, khách hàng, trạng thái">
                        </div>
                        <div class="col-md-4 col-12">
                            <label class="form-label small fw-semibold text-muted mb-1">Trạng thái xử lý</label>
                            <select name="status" class="form-select">
                                <option value="">Tất cả trạng thái</option>
                                <option value="open" <?= $status == 'open' ? 'selected' : '' ?>>Đang chờ xử lý (Open)</option>
                                <option value="answered" <?= $status == 'answered' ? 'selected' : '' ?>>Đã trả lời (Answered)</option>
                                <option value="closed" <?= $status == 'closed' ? 'selected' : '' ?>>Đã đóng (Closed)</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-12 d-flex gap-2">
                            <button class="btn btn-primary px-4 flex-grow-1" type="submit"><i class="fa fa-search me-1"></i> Lọc trạng thái</button>
                            <a class="btn btn-outline-secondary px-3 vynx-filter-reset" href="/cpanel/ticket" data-bs-toggle="tooltip" title="Xóa bộ lọc"><i class="ri-filter-off-line"></i></a>
                        </div>
                    </div>
                </form>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table text-nowrap table-striped table-hover table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>Ticket ID</th>
                                <th>Khách hàng</th>
                                <th>Chủ đề yêu cầu</th>
                                <th class="text-center">Trạng thái</th>
                                <th>Cập nhật cuối</th>
                                <th class="text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($listTickets)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Không tìm thấy yêu cầu hỗ trợ nào.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($listTickets as $row) :
                                    $isGuestTicket = empty($row['user_id']);
                                    $ticketCustomerName = $isGuestTicket
                                        ? (string)($row['guest_name'] ?? 'Khách truy cập')
                                        : (string)($row['username'] ?? 'Người dùng Vynx');
                                    $status_badge = '';
                                    if ($row['status'] == 'open') {
                                        $status_badge = '<span class="badge badge-soft-primary"><i class="bx bx-time-five me-1"></i>Chờ xử lý</span>';
                                    } elseif ($row['status'] == 'answered') {
                                        $status_badge = '<span class="badge badge-soft-success"><i class="bx bx-check-circle me-1"></i>Đã trả lời</span>';
                                    } else {
                                        $status_badge = '<span class="badge badge-soft-secondary"><i class="bx bx-x-circle me-1"></i>Đã đóng</span>';
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-light text-dark border font-monospace">#<?= $row['id'] ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar bg-primary-transparent text-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="bx bx-user fs-14"></i>
                                                </div>
                                                <div>
                                                    <?php if ($isGuestTicket) : ?>
                                                        <span class="fw-semibold"><?= htmlspecialchars($ticketCustomerName) ?></span>
                                                        <div class="fs-11 text-muted">Khách từ Landing</div>
                                                    <?php else : ?>
                                                        <a class="fw-semibold text-primary" href="/cpanel/user/edit/<?= (int)$row['user_id'] ?>"><?= htmlspecialchars($ticketCustomerName) ?></a>
                                                        <div class="fs-11 text-muted">ID: <?= (int)$row['user_id'] ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark text-wrap d-block" style="max-width: 300px;"><?= htmlspecialchars($row['subject']) ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?= $status_badge ?>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-muted"><i class="bx bx-time-five text-muted me-1"></i><?= $row['updated_at'] ?></div>
                                        </td>
                                        <td class="text-center">
                                            <a href="/cpanel/ticket/view/<?= $row['id'] ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                                                <i class="bx bx-chat fs-14"></i> Xem & Phản hồi
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total > $limit): ?>
                    <div class="d-flex justify-content-end mt-4">
                        <?= pagination($searchUrl, $from, $total, $limit) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php'); ?>
