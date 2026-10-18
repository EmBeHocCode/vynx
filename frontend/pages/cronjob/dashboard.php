<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!$user) {
    new Redirect('/');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cronjob = $db->get_row("SELECT * FROM `tbl_cronjobs` WHERE `id` = '$id' AND `user_id` = '{$data_user['id']}'");

if (!$cronjob) {
    new Redirect('/customer/history/cronjob');
    exit;
}

$agencyApi = new AgencyAPI();

// Fetch Logs
$logsRes = $agencyApi->getCronjobLogs($cronjob['trans_id']);
$logs = [];
if (isset($logsRes['error']) && $logsRes['error'] == 0 && !empty($logsRes['data'])) {
    $logs = $logsRes['data'];
}

$title = "Quản lý Cronjob #" . $cronjob['trans_id'] . " - " . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>
<div class="pc-container">
    <div class="pc-content vynx-page service-dashboard-page cronjob-dashboard-page">
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h4 class="fw-bold mb-1">Quản lý Cronjob #<?= $cronjob['trans_id'] ?></h4>
                    <ul class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/">Trang Chủ</a></li>
                        <li class="breadcrumb-item"><a href="/customer/history/cronjob">Danh sách</a></li>
                        <li class="breadcrumb-item active">Chi tiết</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="fw-bold mb-0"><i class="fa fa-info-circle me-2 text-primary"></i> Thông tin</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">Mã Cronjob</span>
                                <strong>#<?= $cronjob['trans_id'] ?></strong>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">Trạng thái</span>
                                <strong>
                                    <?php if(strtolower($cronjob['status']) == 'active'): ?>
                                        <span class="badge bg-success">Đang chạy</span>
                                    <?php elseif(strtolower($cronjob['status']) == 'stopped'): ?>
                                        <span class="badge bg-warning">Đã dừng</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= htmlspecialchars($cronjob['status']) ?></span>
                                    <?php endif; ?>
                                </strong>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">Expression</span>
                                <code><?= htmlspecialchars($cronjob['cron_expression']) ?></code>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">Ngày bắt đầu</span>
                                <strong><?= date('d/m/Y H:i', $cronjob['start_date']) ?></strong>
                            </li>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="text-muted">Ngày hết hạn</span>
                                <strong class="<?= time() > $cronjob['end_date'] ? 'text-danger' : 'text-success' ?>">
                                    <?= date('d/m/Y H:i', $cronjob['end_date']) ?>
                                </strong>
                            </li>
                        </ul>
                        
                        <hr>
                        <div class="d-grid gap-2">
                            <?php if(strtolower($cronjob['status']) == 'active'): ?>
                                <button type="button" class="btn btn-warning" onclick="actionCronjob('stop')"><i class="fa fa-pause"></i> Tạm dừng</button>
                            <?php else: ?>
                                <button type="button" class="btn btn-success" onclick="actionCronjob('active')"><i class="fa fa-play"></i> Bật lại</button>
                            <?php endif; ?>
                            
                            <button type="button" class="btn btn-info text-white" onclick="actionCronjob('renew')"><i class="fa fa-sync"></i> Gia hạn</button>
                            <button type="button" class="btn btn-danger" onclick="actionCronjob('delete')"><i class="fa fa-trash"></i> Xóa Cronjob</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="fa fa-link me-2 text-primary"></i> Đường dẫn thực thi</h5>
                        <button class="btn btn-sm btn-outline-primary" onclick="openEditModal()"><i class="fa fa-edit"></i> Chỉnh sửa</button>
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-light fw-bold"><?= htmlspecialchars($cronjob['method']) ?></span>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($cronjob['url']) ?>" readonly>
                        </div>
                        <?php if(!empty($cronjob['headers'])): ?>
                            <h6>Headers</h6>
                            <pre class="bg-light p-2 rounded border"><code><?= htmlspecialchars($cronjob['headers']) ?></code></pre>
                        <?php endif; ?>
                        <?php if(!empty($cronjob['body'])): ?>
                            <h6>Body</h6>
                            <pre class="bg-light p-2 rounded border"><code><?= htmlspecialchars($cronjob['body']) ?></code></pre>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="fa fa-history me-2 text-primary"></i> Lịch sử chạy</h5>
                        <button class="btn btn-sm btn-outline-primary" onclick="location.reload()"><i class="fa fa-sync"></i> Tải lại</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Trạng thái HTTP</th>
                                        <th>Response Time</th>
                                        <th>Output</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($logs)): ?>
                                        <tr><td colspan="4" class="text-center py-4">Chưa có lịch sử chạy nào.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($log['executed_at'] ?? $log['time'] ?? 'Không rõ') ?></td>
                                                <td>
                                                    <?php 
                                                    $status = $log['http_status'] ?? $log['status_code'] ?? 'N/A';
                                                    if($status == 'ERR' || $status >= 400): ?>
                                                        <span class="badge bg-danger"><?= htmlspecialchars($status) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success"><?= htmlspecialchars($status) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($log['response_time'] ?? 'N/A') ?> ms</td>
                                                <td>
                                                    <?php if(isset($log['output']) && !empty($log['output'])): ?>
                                                    <button class="btn btn-sm btn-light border" onclick="showOutput(`<?= htmlspecialchars($log['output']) ?>`)">Xem</button>
                                                    <?php else: ?>
                                                    <span class="text-muted">Trống</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="outputModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Kết quả phản hồi (Output)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <pre id="outputContent" class="bg-dark text-light p-3 rounded" style="white-space: pre-wrap; word-wrap: break-word;"></pre>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Chỉnh sửa Cronjob</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="editForm">
            <div class="mb-3">
                <label class="form-label fw-bold">Đường dẫn URL *</label>
                <input type="text" id="edit_url" class="form-control" value="<?= htmlspecialchars($cronjob['url']) ?>" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Cron Expression *</label>
                    <input type="text" id="edit_expression" class="form-control" value="<?= htmlspecialchars($cronjob['cron_expression']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Phương thức</label>
                    <select id="edit_method" class="form-select">
                        <option value="GET" <?= $cronjob['method'] == 'GET' ? 'selected' : '' ?>>GET</option>
                        <option value="POST" <?= $cronjob['method'] == 'POST' ? 'selected' : '' ?>>POST</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Headers</label>
                <textarea id="edit_headers" class="form-control" rows="3"><?= htmlspecialchars($cronjob['headers']) ?></textarea>
            </div>
            <button type="button" class="btn btn-primary w-100 fw-bold" onclick="submitEdit()">LƯU THAY ĐỔI</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function openEditModal() {
    var myModal = new bootstrap.Modal(document.getElementById('editModal'));
    myModal.show();
}

function submitEdit() {
    let url = $('#edit_url').val().trim();
    let expression = $('#edit_expression').val().trim();
    let method = $('#edit_method').val();
    let headers = $('#edit_headers').val().trim();

    if(!url || !expression) {
        Swal.fire('Lỗi', 'Vui lòng nhập URL và Expression', 'warning');
        return;
    }

    Swal.fire({title: 'Đang xử lý...', didOpen: () => {Swal.showLoading()}});
    $.ajax({
        url: '/model/action/cronjob',
        type: 'POST',
        data: {
            csrf_token: csrf_token,
            id: <?= $cronjob['id'] ?>,
            action: 'edit',
            url: url,
            expression: expression,
            method: method,
            headers: headers
        },
        dataType: 'json',
        success: function(res) {
            Swal.close();
            if(res.status == 'success') {
                Swal.fire('Thành công', res.msg, 'success').then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Lỗi', res.msg, 'error');
            }
        }
    });
}
function showOutput(content) {
    $('#outputContent').text(content);
    var myModal = new bootstrap.Modal(document.getElementById('outputModal'));
    myModal.show();
}

function actionCronjob(action) {
    let title = '';
    let text = '';
    
    if(action == 'stop') {
        title = 'Tạm dừng Cronjob?';
        text = 'Hệ thống sẽ tạm ngưng gọi đường dẫn của bạn.';
    } else if(action == 'active') {
        title = 'Bật lại Cronjob?';
        text = 'Hệ thống sẽ tiếp tục gọi đường dẫn của bạn.';
    } else if(action == 'delete') {
        title = 'Xóa Cronjob?';
        text = 'Bạn có chắc chắn muốn xóa hoàn toàn Cronjob này?';
    } else if(action == 'renew') {
        // Renew is a special case, should ask for months
        renewCronjob();
        return;
    }
    
    Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({title: 'Đang xử lý...', didOpen: () => {Swal.showLoading()}});
            $.ajax({
                url: '/model/action/cronjob',
                type: 'POST',
                data: {
                    csrf_token: csrf_token,
                    id: <?= $cronjob['id'] ?>,
                    action: action
                },
                dataType: 'json',
                success: function(res) {
                    Swal.close();
                    if(res.status == 'success') {
                        Swal.fire('Thành công', res.msg, 'success').then(() => {
                            if(action == 'delete') {
                                window.location.href = '/customer/history/cronjob';
                            } else {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire('Lỗi', res.msg, 'error');
                    }
                }
            });
        }
    });
}

function renewCronjob() {
    Swal.fire({
        title: 'Gia hạn Cronjob',
        input: 'select',
        inputOptions: {
            '1': '1 Tháng',
            '2': '2 Tháng',
            '3': '3 Tháng',
            '6': '6 Tháng',
            '12': '12 Tháng'
        },
        inputPlaceholder: 'Chọn thời gian gia hạn',
        showCancelButton: true,
        confirmButtonText: 'Gia hạn',
        cancelButtonText: 'Hủy',
        inputValidator: (value) => {
            return new Promise((resolve) => {
                if (value) {
                    resolve();
                } else {
                    resolve('Vui lòng chọn thời gian!');
                }
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({title: 'Đang xử lý...', didOpen: () => {Swal.showLoading()}});
            $.ajax({
                url: '/model/renew/cronjob',
                type: 'POST',
                data: {
                    csrf_token: csrf_token,
                    id: <?= $cronjob['id'] ?>,
                    months: result.value
                },
                dataType: 'json',
                success: function(res) {
                    Swal.close();
                    if(res.status == 'success') {
                        Swal.fire('Thành công', res.msg, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Lỗi', res.msg, 'error');
                    }
                }
            });
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
