<?php
// VYNX-FEATURE: SECURITY_ALERTS | Caller chỉ truyền các sự kiện của tài khoản trong phiên hiện tại.
$securityEventLabels = vynx_security_event_types();
$securityEmailLabels = ['pending' => 'Chờ gửi email', 'sent' => 'Đã gửi email', 'failed' => 'Gửi email chưa thành công', 'disabled' => 'Chưa có email hợp lệ', 'expired' => 'Email đã quá hạn gửi'];
$securityEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="profile-card mb-4" aria-labelledby="security-events-title">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-2" id="security-events-title"><i class="ri-shield-keyhole-line text-primary me-2" aria-hidden="true"></i>Hoạt động bảo mật</h5>
        <p class="text-muted small mb-3">Nếu có hoạt động không phải của bạn, hãy đổi mật khẩu và thu hồi phiên đăng nhập lạ.</p>
        <?php if (!$securityEvents): ?>
        <p class="text-muted mb-0">Chưa có cảnh báo bảo mật được ghi nhận.</p>
        <?php else: ?>
        <ul class="security-events-list list-unstyled mb-0">
            <?php foreach ($securityEvents as $securityEvent): ?>
            <li class="security-event">
                <div>
                    <strong><?= $securityEscape($securityEventLabels[$securityEvent['event_type']][0] ?? 'Hoạt động tài khoản') ?></strong>
                    <div class="text-muted small"><?= $securityEscape($securityEvent['device_name']) ?> · <?= $securityEscape($securityEvent['ip']) ?></div>
                    <time class="text-muted small"><?= $securityEscape($securityEvent['created_at']) ?></time>
                </div>
                <span class="small security-event-status"<?= $securityEvent['email_status'] === 'sent' ? ' title="Máy chủ SMTP đã nhận thư; chưa xác nhận thư đã vào hộp thư đến."' : '' ?>><?= $securityEscape($securityEmailLabels[$securityEvent['email_status']] ?? 'Đã ghi nhận') ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</section>
<style>
    .security-event { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; padding: 12px 0; border-top: 1px solid var(--border, #d4d4d8); overflow-wrap: anywhere; }
    .security-event-status { align-self: start; color: var(--muted-foreground, #71717a); }
    @media (max-width: 575px) { .security-event { grid-template-columns: minmax(0, 1fr); gap: 4px; } }
</style>
