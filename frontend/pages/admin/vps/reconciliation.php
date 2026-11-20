<?php
// VYNX-FEATURE: VPS_RECONCILIATION | Danh sách checkout và form căn cứ đối soát; trạng thái chờ chưa đủ kết luận cấp máy thất bại.
$title = 'Đối soát thanh toán VPS';
require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/sidebar.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/backend/services/vps_reconciliation.php';
$history = vps_reconciliation_history($db, $_GET);
// VYNX-FEATURE: VPS_RECONCILIATION | UI yêu cầu evidence/xác nhận và field bàn giao khi live buy; endpoint mới quyết định chốt paid/refunded.
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$labels = ['reserved'=>'Đã giữ tiền','sending'=>'Đang gửi','review'=>'Chờ đối soát','paid'=>'Thành công','refunded'=>'Đã hoàn tiền'];
$operations = ['buy'=>'Mua mới','renew'=>'Gia hạn','upgrade'=>'Nâng cấp'];
?>
<div class="main-content app-content"><div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between my-4"><h1 class="page-title fs-18 mb-0">Đối soát thanh toán VPS</h1><span class="text-muted"><?= $history['total'] ?> giao dịch</span></div>
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4"><label for="resolution-status" class="form-label">Trạng thái</label><select id="resolution-status" name="status" class="form-select">
            <?php foreach (['pending'=>'Cần xử lý','paid'=>'Thành công','refunded'=>'Đã hoàn tiền'] as $key=>$label): ?><option value="<?= $key ?>" <?= $history['status']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-5"><label for="resolution-user" class="form-label">Tài khoản</label><input id="resolution-user" name="username" class="form-control" value="<?= $escape($history['user']) ?>"></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary" type="submit"><i class="ri-filter-line me-1"></i>Lọc giao dịch</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Hóa đơn / Tài khoản</th><th>Thao tác</th><th>Số tiền giữ</th><th>Trạng thái</th><th>Thời điểm</th><th>Kết quả đối soát</th><th></th></tr></thead>
        <tbody><?php foreach ($history['rows'] as $row): $context=vps_reconciliation_context($row); ?>
        <tr>
            <td><strong>#<?= (int)$row['invoice_id'] ?></strong><div><?= $escape($row['username']) ?></div><small class="text-muted text-break"><?= $escape($row['operation_key']) ?></small></td>
            <td><?= $escape($operations[$row['operation']]??$row['operation']) ?><div class="text-muted"><?= $context ? ($context['provider']==='demo'?$escape(vynx_presentation_label($db,'internal_service','Mô phỏng')):'Nhà cung cấp thật') : 'Đơn cũ' ?></div></td>
            <td class="text-nowrap"><?= format_cash($row['amount']) ?>đ</td>
            <td><span class="badge <?= $row['status']==='paid'?'bg-success':($row['status']==='refunded'?'bg-secondary':'bg-warning text-dark') ?>"><?= $escape($labels[$row['status']]??$row['status']) ?></span></td>
            <td class="text-nowrap"><?= $escape($row['created_at']) ?></td>
            <td><?php if ($row['admin_name']): ?><strong><?= $escape($row['admin_name']) ?></strong><div class="small text-break"><?= $escape($row['evidence']) ?></div><?php else: ?>—<?php endif; ?></td>
            <td><?php if(in_array($row['status'],['reserved','sending','review'],true)): ?><button type="button" class="btn btn-sm btn-outline-primary" data-resolution-open="<?= $escape($row['operation_key']) ?>" data-operation="<?= $escape($row['operation']) ?>" data-provider="<?= $escape($context['provider']??'unknown') ?>" data-completable="<?= $context && $row['status']!=='reserved'?'1':'0' ?>" <?= strtotime($row['updated_at'])>time()-120?'disabled':'' ?> title="Đối soát giao dịch"><i class="ri-file-check-line"></i></button><?php endif; ?></td>
        </tr><?php endforeach; ?>
        <?php if(!$history['rows']): ?><tr><td colspan="7" class="text-center text-muted py-5">Không có giao dịch trong bộ lọc này.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php $paginationUrl='/cpanel/vps/reconciliation?'.http_build_query(['status'=>$history['status'],'username'=>$history['user']]); echo pagination($paginationUrl.'&',($history['page']-1)*$history['limit'],$history['total'],$history['limit']); ?>
</div></div>
<div class="modal fade" id="resolution-modal" tabindex="-1" aria-labelledby="resolution-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="resolution-form">
        <div class="modal-header"><h2 id="resolution-title" class="modal-title fs-18">Xác nhận đối soát</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
        <div class="modal-body">
            <input type="hidden" name="operation_key"><input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>">
            <label class="form-label" for="resolution-decision">Kết quả đã xác minh</label><select id="resolution-decision" name="decision" class="form-select mb-3"><option value="refunded">Hủy giao dịch và hoàn tiền</option><option value="paid">Đã thành công phía nhà cung cấp</option></select>
            <div id="resolution-live-fields" hidden>
                <label class="form-label" for="resolution-remote-id">ID VPS phía nhà cung cấp</label><input id="resolution-remote-id" name="remote_id" type="number" min="1" step="1" class="form-control mb-3">
                <label class="form-label" for="resolution-ip">Địa chỉ IP VPS</label><input id="resolution-ip" name="ip_address" class="form-control mb-3">
                <label class="form-label" for="resolution-password">Mật khẩu VPS</label><input id="resolution-password" name="password" type="password" autocomplete="new-password" class="form-control mb-3">
            </div>
            <label class="form-label" for="resolution-evidence">Căn cứ / mã đối soát</label><textarea id="resolution-evidence" name="evidence" minlength="10" maxlength="2000" rows="3" class="form-control mb-3" required></textarea>
            <div id="resolution-cancel-label"><label class="d-flex gap-2 mb-3"><input type="checkbox" name="provider_cancelled" value="1" class="form-check-input flex-shrink-0"><span>Dịch vụ/yêu cầu phía nhà cung cấp đã được hủy hoặc từ chối.</span></label></div>
            <label class="d-flex gap-2"><input type="checkbox" name="confirmed" value="1" class="form-check-input flex-shrink-0" required><span>Tôi đã kiểm tra kết quả và xác nhận thay đổi tiền, hóa đơn, dịch vụ.</span></label>
            <div class="alert alert-danger mt-3 mb-0" id="resolution-error" role="alert" hidden></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button><button id="resolution-submit" type="submit" class="btn btn-primary"><i class="ri-check-line me-1"></i>Xác nhận</button></div>
    </form>
</div></div></div>
<script src="/assets/js/vps-reconciliation.js?v=1" defer></script>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/admin/footer.php'; ?>
