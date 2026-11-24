<?php
// VYNX-FEATURE: NOTIFICATIONS | Khung chuông truyền user/context/CSRF cho JS; danh sách và quyền đọc/đánh dấu do endpoint quyết định.
$notificationButtonClass = $notificationButtonClass ?? 'btn btn-alt-secondary';
$notificationContext = $notificationContext ?? 'console';
$notificationUserId = (int)($data_user['id'] ?? 0);
// Trạng thái rỗng ban đầu không khẳng định tài khoản không có thông báo; JS còn phải tải inbox từ server.
?>
<div class="dropdown vynx-notification-center"
     data-vynx-notifications
     data-notification-endpoint="/model/notifications"
     data-notification-csrf="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
     data-notification-user="<?= $notificationUserId ?>"
     data-notification-context="<?= htmlspecialchars($notificationContext, ENT_QUOTES, 'UTF-8') ?>">
    <button type="button" class="<?= htmlspecialchars($notificationButtonClass, ENT_QUOTES, 'UTF-8') ?> vynx-notification-trigger dropdown-toggle"
            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
            aria-label="Thông báo" title="Thông báo">
        <i class="ri-notification-3-line" aria-hidden="true"></i>
    </button>
    <span class="vynx-notification-badge" data-notification-badge aria-hidden="true" hidden>0</span>
    <div class="dropdown-menu dropdown-menu-end vynx-notification-menu">
        <div class="vynx-notification-header">
            <span>
                <strong>Thông báo</strong>
                <small data-notification-summary>Không có mục chưa đọc</small>
            </span>
            <button type="button" class="vynx-notification-read-all" data-notification-read-all hidden>
                <i class="ri-check-double-line" aria-hidden="true"></i>
                Đọc tất cả
            </button>
        </div>
        <div class="vynx-notification-list" data-notification-list>
            <div class="vynx-notification-empty" data-notification-empty>
                <i class="ri-notification-off-line" aria-hidden="true"></i>
                <strong>Chưa có thông báo</strong>
                <span>Cập nhật mới sẽ xuất hiện tại đây.</span>
            </div>
        </div>
    </div>
    <span class="vynx-visually-hidden" data-notification-status role="status" aria-live="polite" aria-atomic="true"></span>
</div>
