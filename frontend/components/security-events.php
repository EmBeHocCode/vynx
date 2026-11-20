<?php
// VYNX-FEATURE: SECURITY_ALERTS | Caller chỉ truyền các sự kiện của tài khoản trong phiên hiện tại.
$securityEventLabels = vynx_security_event_types();
$securityEmailLabels = ['pending' => 'Chờ gửi email', 'sent' => 'Đã gửi email', 'failed' => 'Gửi email chưa thành công', 'disabled' => 'Chưa có email hợp lệ', 'expired' => 'Email đã quá hạn gửi'];
$securityEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<details class="settings-disclosure" id="security-events" name="account-security">
    <summary><i class="ri-shield-keyhole-line settings-disclosure-icon" aria-hidden="true"></i><span class="settings-disclosure-label"><strong id="security-events-title">Hoạt động bảo mật</strong><span><?= count($securityEvents) ? count($securityEvents).' cảnh báo gần đây' : 'Chưa ghi nhận cảnh báo' ?></span></span><i class="ri-arrow-down-s-line settings-disclosure-chevron" aria-hidden="true"></i></summary>
    <div class="settings-disclosure-body">
        <p class="text-muted small mb-3">Nếu có hoạt động không phải của bạn, hãy đổi mật khẩu và thu hồi phiên đăng nhập lạ.</p>
        <?php if (!$securityEvents): ?>
        <p class="text-muted mb-0">Chưa có cảnh báo bảo mật được ghi nhận.</p>
        <?php else: ?>
        <div class="settings-scroll-list" role="region" aria-label="Danh sách hoạt động bảo mật" tabindex="0">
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
        </div>
        <?php endif; ?>
    </div>
</details>
<style>
    .security-event { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 12px; padding: 12px 0; border-top: 1px solid var(--border, #d4d4d8); overflow-wrap: anywhere; }
    .security-event-status { align-self: start; color: var(--muted-foreground, #71717a); }
    @media (max-width: 575px) { .security-event { grid-template-columns: minmax(0, 1fr); gap: 4px; } }
</style>
