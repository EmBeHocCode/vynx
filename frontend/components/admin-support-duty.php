<?php /* VYNX-FEATURE: SUPPORT_SHIFTS | Widget chỉ hiện cho admin; ca trực và quyền nhân viên vẫn được endpoint/service kiểm độc lập. */ if (($data_user['level'] ?? '') !== 'admin' || !empty($data_user['banned'])) return; ?>
<section id="support-duty" class="vynx-support-duty" aria-labelledby="support-duty-title"
    data-endpoint="<?= htmlspecialchars(vynx_url('/model/admin/meow-ai'), ENT_QUOTES, 'UTF-8') ?>"
    data-csrf="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <div class="vynx-support-duty-heading">
        <i class="ri-customer-service-2-line" aria-hidden="true"></i>
        <div><h2 id="support-duty-title">Ca trực hỗ trợ</h2>
            <p id="meow-duty-status" role="status" aria-live="polite">Đang tải ca trực…</p>
        </div>
    </div>
    <div class="vynx-support-duty-actions">
        <span id="support-duty-personal">Ca trực của bạn: đang tải</span>
        <button id="meow-shift" type="button" class="btn btn-outline-primary" disabled>
            <i class="ri-login-box-line me-1" aria-hidden="true"></i><span>Check-in</span>
        </button>
        <a href="<?= htmlspecialchars(vynx_url('/cpanel/meow-ai'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary" aria-label="Chat với Meow-AI" title="Chat với Meow-AI"><i class="ri-chat-3-line" aria-hidden="true"></i></a>
    </div>
    <p id="support-duty-error" class="text-danger" role="alert" hidden></p>
</section>
