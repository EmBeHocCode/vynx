<?php
// VYNX-FEATURE: AI_FINANCE | Phân biệt xem, tạo đề nghị và duyệt; tài khoản bot dùng layout riêng, không tự có finance.write.
$title = 'Tài chính Meow-AI';
$pageStyles = ['/assets/css/meow-ai-admin.css?v=4','/assets/css/meow-ai-finance.css?v=1'];
require_once dirname(__DIR__,3) . '/backend/bootstrap/init.php';
$role = vynx_admin_role($data_user ?? []);
$isBotFinance = $role === 'ai_bot';
if (!vynx_admin_can($data_user ?? [], 'finance.view') && !$isBotFinance) { http_response_code(403); exit; }
$manage = vynx_admin_can($data_user ?? [], 'finance.write');
$canPropose = vynx_admin_can($data_user ?? [], 'finance.proposal') || $manage || $isBotFinance;
$financeLayout = $isBotFinance ? 'ai' : 'admin';
// VYNX-FEATURE: AI_FINANCE | data-can-* chỉ điều khiển UI; backend kiểm lại evidence, quyền, phiên bản policy và xác nhận khi thực hiện.
require_once dirname(__DIR__,2) . '/layouts/' . $financeLayout . '/header.php';
$escape = static fn($value) => htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
?>
<main class="main-content app-content meow-finance-page"><div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3"><h1 class="page-title fs-18 mb-0">Tài chính Meow-AI</h1><?php if ($manage): ?><a class="btn btn-alt-secondary" href="<?= $escape(vynx_url('/cpanel/meow-ai')) ?>"><i class="ri-chat-3-line me-1"></i>Hội thoại</a><?php endif; ?></div>
    <section id="meow-finance" data-endpoint="<?= $escape(vynx_url('/model/admin/meow-finance')) ?>" data-csrf="<?= $escape(generate_csrf_token()) ?>" data-can-manage="<?= $manage ? '1' : '0' ?>" data-can-propose="<?= $canPropose ? '1' : '0' ?>">
        <div id="finance-notice" class="alert alert-info" role="status" hidden></div>
        <div class="finance-summary"><span id="finance-mode">Đang tải</span><span id="finance-budget"></span><button id="finance-refresh" type="button" class="btn btn-alt-secondary" aria-label="Tải lại" title="Tải lại"><i class="ri-refresh-line"></i></button></div>
        <?php if ($manage): ?>
        <details class="finance-policy"><summary>Quyền và hạn mức</summary><form id="finance-policy-form" class="finance-fields">
            <label class="form-check form-switch"><input type="checkbox" id="finance-read" class="form-check-input"><span>Quyền tài chính của bot</span></label>
            <label class="form-check form-switch"><input type="checkbox" id="finance-auto" class="form-check-input"><span>Tự duyệt ngoài ca</span></label>
            <label>Hạn mức/đơn (VNĐ)<input id="finance-order-limit" class="form-control" type="number" min="1" max="1000000" value="1000000" step="1" required></label>
            <label>Hạn mức/ngày (VNĐ)<input id="finance-day-limit" class="form-control" type="number" min="1" max="5000000" value="5000000" step="1" required></label>
            <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Lưu</button>
        </form></details>
        <?php endif; ?>
        <h2 class="fs-16 mt-4">Bằng chứng hợp lệ</h2><div id="finance-evidence" class="finance-table" role="region" aria-label="Bằng chứng" tabindex="0"></div>
        <h2 class="fs-16 mt-4">Đề nghị và kết quả</h2><div id="finance-requests" class="finance-table" role="region" aria-label="Đề nghị" tabindex="0"></div>
        <h2 class="fs-16 mt-4">Giao dịch Vynx gần đây</h2><div id="finance-transactions" class="finance-table" role="region" aria-label="Giao dịch" tabindex="0"></div>
        <h2 class="fs-16 mt-4">Nhật ký tài chính AI</h2><div id="finance-audit" class="finance-table" role="region" aria-label="Nhật ký" tabindex="0"></div>
    </section>
    <dialog id="finance-confirm" aria-labelledby="finance-confirm-title"><form method="dialog"><h2 id="finance-confirm-title" class="fs-18">Xác nhận tài chính</h2><p id="finance-confirm-text"></p><div class="d-flex gap-2 justify-content-end"><button class="btn btn-alt-secondary" value="cancel">Hủy</button><button class="btn btn-primary" value="confirm">Xác nhận</button></div></form></dialog>
</div></main>
<script src="/assets/js/meow-ai-finance.js?v=1" defer></script>
<?php require_once dirname(__DIR__,2) . '/layouts/' . $financeLayout . '/footer.php'; ?>
