<?php /* VYNX-FEATURE: HOSTING_DEMO | Chỉ hiện trong mode demo; số dư là ví mô phỏng Hosting riêng, không phải tiền thật trong tài khoản. */ if (vynx_hosting_demo_enabled($db)): ?>
<div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2" role="note" data-hosting-demo-notice>
    <span><?= htmlspecialchars(vynx_is_public_project_environment()?'Dịch vụ được quản lý trong hệ thống đồ án. Thanh toán bằng số dư ví tài khoản.':vynx_presentation_label($db,'hosting_notice','Hosting mô phỏng · Không cấp tài nguyên thật, không trừ số dư tài khoản.'),ENT_QUOTES,'UTF-8') ?></span>
    <?php if (!empty($data_user['id'])): ?>
    <span class="fw-semibold"><?= htmlspecialchars(vynx_is_public_project_environment()?'Ví tài khoản':vynx_presentation_label($db,'hosting_wallet','Ví demo'),ENT_QUOTES,'UTF-8') ?>: <?= format_cash(vynx_hosting_demo_balance($db, (int)$data_user['id'])) ?> đ<?= vynx_is_public_project_environment()||vynx_presentation_storefront_enabled($db)?'':' mô phỏng' ?></span>
    <?php endif; ?>
</div>
<?php endif; ?>
