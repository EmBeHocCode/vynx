<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!@$user) {
    new Redirect('/login');
    exit;
}

$title = "Hỗ trợ Kỹ thuật";
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

require_once $__vynxRoot . '/backend/services/search_filters.php';
$q = vynx_search_input($_GET, 'q');
$clauses = ['`user_id` = ?'];
$params = [(int)$data_user['id']];
vynx_search_text_filter($clauses, $params, ["CONCAT('#TKT-', `id`)", '`subject`', '`status`'], $q);
$where = implode(' AND ', $clauses);
$total = $db->num_rows_safe('SELECT id FROM `tbl_tickets` WHERE ' . $where, $params);
$paging = vynx_search_paging($_GET, $total, [10], 10);
$limit = $paging['limit'];
$page = $paging['page'];
$offset = $paging['offset'];
$filterUrl = vynx_search_url('/customer/ticket', ['q' => $q, 'limit' => $limit]);
$listTickets = $db->get_list_safe('SELECT * FROM `tbl_tickets` WHERE ' . $where . ' ORDER BY `updated_at` DESC LIMIT ?,?', array_merge($params, [$offset, $limit]));
?>

<div class="pc-container">
    <div class="pc-content vynx-page account-page ticket-page">
        <div class="container-fluid">
            <div class="row g-4">
                <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php'); ?>
                
                <div class="col-lg-8 col-md-8">
                    <!-- Ticket Stat Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4 col-sm-6">
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-primary" style="background-color: rgba(4, 169, 245, 0.08) !important;">
                                        <i class="ri-list-check-3"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">TỔNG TICKET</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= $q === '' ? $total : $db->num_rows_safe('SELECT id FROM `tbl_tickets` WHERE `user_id` = ?', [(int)$data_user['id']]) ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <?php
                            $open_count = $db->num_rows("SELECT id FROM `tbl_tickets` WHERE `user_id` = '{$data_user['id']}' AND `status` IN ('open', 'answered')");
                            ?>
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-warning" style="background-color: rgba(255, 159, 67, 0.08) !important;">
                                        <i class="ri-loader-4-line ri-spin"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">ĐANG XỬ LÝ</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= $open_count ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-12">
                            <?php
                            $closed_count = $db->num_rows("SELECT id FROM `tbl_tickets` WHERE `user_id` = '{$data_user['id']}' AND `status` = 'closed'");
                            ?>
                            <div class="card border-0 shadow-sm ticket-stat-card">
                                <div class="card-body d-flex align-items-center p-3">
                                    <div class="ticket-stat-icon text-success" style="background-color: rgba(40, 199, 111, 0.08) !important; color: #28c76f !important;">
                                        <i class="ri-check-line"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="text-muted mb-1" style="font-size: 0.75rem; font-weight: 600; letter-spacing: 0.5px;">ĐÃ ĐÓNG</h6>
                                        <h4 class="fw-bold mb-0 text-dark"><?= $closed_count ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ticket Table -->
                    <div class="card shadow-sm border-0 dashboard-card" style="border-radius: 16px;">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center p-4" style="border-bottom: 1px solid #f1f5f9;">
                            <h5 class="fw-bold mb-0 text-dark">Hỗ trợ Kỹ thuật</h5>
                            <button class="btn btn-primary d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#newTicketModal" style="background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%); border: none; font-weight: 600; border-radius: 8px; padding: 8px 16px;">
                                <i class="ri-add-circle-line fs-5"></i> Tạo Ticket mới
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <form method="get" action="<?= htmlspecialchars(vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>" class="d-flex flex-wrap gap-2 p-3 border-bottom" role="search">
                                <input type="hidden" name="limit" value="<?= $limit ?>">
                                <div class="flex-grow-1" style="min-width:0; flex-basis:180px;">
                                    <label for="ticket-search" class="visually-hidden">Tìm ticket</label>
                                    <input id="ticket-search" name="q" type="search" class="form-control" value="<?= htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Mã, chủ đề hoặc trạng thái ticket">
                                </div>
                                <button type="submit" class="btn btn-primary flex-shrink-0" title="Tìm kiếm" aria-label="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
                                <a href="<?= htmlspecialchars(vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary flex-shrink-0" title="Xóa bộ lọc" aria-label="Xóa bộ lọc"><i class="ri-refresh-line" aria-hidden="true"></i></a>
                            </form>
                            <div class="table-responsive">
                                <table class="table align-middle table-premium mb-0">
                                    <thead>
                                        <tr>
                                            <th>Mã Ticket</th>
                                            <th>Chủ đề</th>
                                            <th>Trạng thái</th>
                                            <th>Cập nhật cuối</th>
                                            <th>Hành động</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($listTickets)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-5 text-muted">
                                                    <i class="ri-chat-3-line fs-1 opacity-25 mb-2 d-block"></i>
                                                    <?= $q !== '' ? 'Không có ticket phù hợp.' : 'Bạn chưa có yêu cầu hỗ trợ nào.' ?>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach($listTickets as $ticket): ?>
                                            <tr>
                                                <td class="fw-bold text-secondary">#TKT-<?= $ticket['id'] ?></td>
                                                <td class="fw-semibold text-dark"><?= htmlspecialchars($ticket['subject']) ?></td>
                                                <td>
                                                    <?php if($ticket['status'] == 'open'): ?>
                                                        <span class="badge badge-soft-primary px-2.5 py-1.5 rounded">Đang mở</span>
                                                    <?php elseif($ticket['status'] == 'answered'): ?>
                                                        <span class="badge badge-soft-success px-2.5 py-1.5 rounded">Đã trả lời</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-soft-secondary px-2.5 py-1.5 rounded">Đã đóng</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted"><?= htmlspecialchars($ticket['updated_at']) ?></td>
                                                <td>
                                                    <a href="/customer/ticket/view/<?= $ticket['id'] ?>" class="btn btn-sm btn-light-primary d-inline-flex align-items-center gap-1" style="color: #04a9f5; background-color: rgba(4, 169, 245, 0.08); font-weight: 600; border-radius: 6px; padding: 6px 12px; border: none; transition: all 0.2s;">
                                                        <i class="ri-eye-line fs-6"></i> Chi tiết
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($total > $limit): ?>
                                <div class="p-4 d-flex justify-content-end" style="border-top: 1px solid #f1f5f9;">
                                    <?= pagination_client($filterUrl, $offset, $total, $limit); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newTicketModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tạo Yêu cầu Hỗ trợ Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Chủ đề</label>
                    <input type="text" id="tk_subject" class="form-control" placeholder="Tóm tắt vấn đề của bạn">
                </div>
                <div class="mb-3">
                    <label class="form-label">Nội dung chi tiết</label>
                    <textarea id="tk_message" class="form-control" rows="5" placeholder="Mô tả chi tiết lỗi bạn đang gặp phải..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button id="ticketCreateButton" type="button" class="btn btn-primary" onclick="createTicket()">Gửi Yêu Cầu</button>
            </div>
        </div>
    </div>
</div>

<script data-account-script>
var ticketCreateInFlight = false;

function setTicketCreateSending(isSending) {
    const button = document.getElementById('ticketCreateButton');
    if (!button) return;
    button.disabled = isSending;
    button.innerHTML = isSending
        ? '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Đang gửi...'
        : 'Gửi Yêu Cầu';
}

function createTicket() {
    if (ticketCreateInFlight) return;

    let subject = $('#tk_subject').val();
    let message = $('#tk_message').val();
    
    if(!subject || !message) {
        Swal.fire('Lỗi', 'Vui lòng nhập đầy đủ thông tin', 'error');
        return;
    }

    ticketCreateInFlight = true;
    setTicketCreateSending(true);
    let ticketCreated = false;
    $.post('/model/ticket/action', {
        action: 'create',
        subject: subject,
        message: message,
        csrf_token: csrf_token
    }, function(res) {
        if(res.status == 'success') {
            ticketCreated = true;
            if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
                window.VynxSounds.playSend();
            }
            Swal.fire('Thành công', res.msg, 'success').then(() => location.reload());
        } else {
            Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
        }
    }, 'json').fail(function() {
        Swal.fire('Thất bại', 'Không gửi được yêu cầu, vui lòng thử lại.', 'error');
    }).always(function() {
        if (!ticketCreated) {
            ticketCreateInFlight = false;
            setTicketCreateSending(false);
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
