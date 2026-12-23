<?php
/* VYNX-FEATURE: SUPPORT_TICKETS
 * Giao diện hội thoại ticket; gửi/phản hồi/lấy tin mới qua endpoint ticket.
 */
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

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$id' AND `user_id` = '{$data_user['id']}'");

if (!$ticket) {
    die("Ticket không tồn tại hoặc bạn không có quyền xem.");
}

$initialTicketNotificationId = (int)($db->get_row_safe(
    "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'ticket_reply' AND related_type = 'ticket' AND related_id = ? AND is_read = 0",
    [(int)$data_user['id'], $id]
)['id'] ?? 0);
notification_mark_related_read($db, (int)$data_user['id'], 'ticket', $id, ['ticket_reply']);

$ticketServiceUiEnabled = false;
if (($ticket['channel'] ?? '') === 'console') {
    $ticketServiceUiHelper = $_SERVER['DOCUMENT_ROOT'] . '/backend/services/ticket_service_workflow.php';
    if (is_file($ticketServiceUiHelper)) {
        require_once $ticketServiceUiHelper;
        $ticketServiceUiEnabled = vynx_ticket_service_enabled();
    }
}

$title = "Hỗ trợ #" . $ticket['id'];
$pageStyles = ['/assets/css/ticket-chat.css?v=' . time()];
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

$replies = $db->get_list("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`ticket_id` = '$id' ORDER BY r.`created_at` ASC");
$last_reply_id = 0;
foreach ($replies as $reply) {
    $last_reply_id = max($last_reply_id, (int)$reply['id']);
}

if (!function_exists('ticket_reply_sender_name')) {
    function ticket_reply_sender_name($reply, $fallback = 'Người dùng Vynx')
    {
        $name = trim((string)($reply['name'] ?? ''));
        if ($name === '') {
            $name = trim((string)($reply['username'] ?? ''));
        }
        if ($name === '') {
            $name = trim((string)($reply['guest_name'] ?? ''));
        }

        return $name !== '' ? $name : $fallback;
    }
}

if (!function_exists('ticket_reply_avatar_url')) {
    function ticket_reply_avatar_url($reply)
    {
        if (vynx_is_ai_account($reply)) return user_avatar_url($reply);
        if (trim((string)($reply['avatar'] ?? '')) === '') {
            return '';
        }

        $avatarUrl = user_avatar_url($reply);
        return $avatarUrl === '/assets/images/avt.png' ? '' : $avatarUrl;
    }
}
?>

<div class="pc-container">
    <div class="pc-content vynx-page account-page ticket-detail-page">
        <div class="container-fluid">
            <div class="row g-4">
                <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php'); ?>
                
                <div class="col-lg-8 col-md-8">
                    <div class="card dashboard-card mb-4 ticket-conversation-card">
                        <div class="card-header p-4 ticket-conversation-header">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold mb-1">[#TKT-<?= $ticket['id'] ?>] <?= htmlspecialchars($ticket['subject']) ?></h5>
                                    <small class="text-muted">Mở lúc: <?= htmlspecialchars($ticket['created_at']) ?></small>
                                </div>
                                <div>
                                    <?php if($ticket['status'] == 'open'): ?>
                                        <span id="ticketStatusBadge" class="badge badge-soft-primary px-3 py-2 rounded">Đang mở</span>
                                    <?php elseif($ticket['status'] == 'answered'): ?>
                                        <span id="ticketStatusBadge" class="badge badge-soft-success px-3 py-2 rounded">Đã trả lời</span>
                                    <?php else: ?>
                                        <span id="ticketStatusBadge" class="badge badge-soft-secondary px-3 py-2 rounded">Đã đóng</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div id="ticketThread" class="card-body ticket-chat-panel" data-last-reply-id="<?= $last_reply_id ?>">
                            <?php foreach($replies as $reply): ?>
                                <?php $isOwn = !$reply['is_admin']; ?>
                                <?php $avatarUrl = ticket_reply_avatar_url($reply); ?>
                                <?php $frameUrl = $avatarUrl !== '' ? user_avatar_frame_url($reply) : ''; ?>
                                <?php $senderProfileUrl = !empty($reply['user_id']) ? vynx_profile_url_for_viewer($reply['user_id'], $data_user['id']) : ''; ?>
                                <div class="ticket-message <?= $isOwn ? 'is-own' : 'is-peer' ?>" data-reply-id="<?= (int)$reply['id'] ?>">
                                    <div class="ticket-avatar<?= $avatarUrl !== '' ? ' has-image' : '' ?><?= $frameUrl !== '' ? ' has-avatar-frame' : '' ?>">
                                        <?php if ($avatarUrl !== ''): ?>
                                            <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh đại diện <?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?>">
                                            <?php if ($frameUrl !== ''): ?><img class="ticket-avatar-frame" src="<?= htmlspecialchars($frameUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                                        <?php else: ?>
                                            <i class="ri-<?= $isOwn ? 'user-3-line' : 'customer-service-2-line' ?>"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ticket-bubble">
                                        <div class="ticket-bubble-meta">
                                            <span class="ticket-bubble-sender">
                                                <strong><?= $isOwn ? 'Bạn' : 'Hỗ trợ viên' ?></strong>
                                                <?php if ($senderProfileUrl !== ''): ?>
                                                    <a class="ticket-profile-link" href="<?= htmlspecialchars($senderProfileUrl, ENT_QUOTES, 'UTF-8') ?>"><small><?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?></small></a>
                                                <?php else: ?>
                                                    <small><?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php endif; ?>
                                            </span>
                                            <span class="ticket-bubble-time"><?= date('H:i d/m/Y', strtotime($reply['created_at'])) ?></span>
                                        </div>
                                        <div class="ticket-bubble-text"><?= nl2br(htmlspecialchars($reply['message'])) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if($ticket['status'] != 'closed'): ?>
                        <div id="ticketReplyBox" class="card-footer p-4 ticket-reply-footer">
                            <div class="mb-3">
                                <textarea id="tk_reply" class="form-control ticket-reply-input" rows="3" placeholder="Nhập câu trả lời của bạn..."></textarea>
                            </div>
                            <div class="ticket-reply-actions">
                                <span class="ticket-live-hint"><span class="ticket-live-dot"></span> Tin nhắn mới tự cập nhật, không cần tải lại trang.</span>
                                <button id="ticketSendButton" type="button" class="btn btn-primary d-flex align-items-center gap-1 ticket-send-button">
                                    <i class="ri-send-plane-2-line"></i><span>Gửi phản hồi</span>
                                </button>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card-footer p-4 text-center text-muted ticket-closed-footer">
                            <i class="ri-lock-2-line fs-4 mb-1"></i> Yêu cầu này đã được đóng. Bạn không thể gửi phản hồi thêm.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/customer-message-links.css'), ENT_QUOTES, 'UTF-8') ?>?v=1">
<script data-account-script src="<?= htmlspecialchars(vynx_url('/assets/js/customer-message-links.js'), ENT_QUOTES, 'UTF-8') ?>?v=1"></script>
<?php if ($ticketServiceUiEnabled): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/ticket-service-workflow.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261212-2">
<script data-account-script src="<?= htmlspecialchars(vynx_url('/assets/js/ticket-service-workflow.js'), ENT_QUOTES, 'UTF-8') ?>?v=20261212-2"></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/ticket-composer-ui.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261208-1">
<script data-account-script src="<?= htmlspecialchars(vynx_url('/assets/js/ticket-composer-ui.js'), ENT_QUOTES, 'UTF-8') ?>?v=20261208-1"></script>
<script data-account-script>
(() => {
    const ticketThread = document.getElementById('ticketThread');
    if (!ticketThread || ticketThread.dataset.liveRefreshMounted) return;
    ticketThread.dataset.liveRefreshMounted = '1';
    const ticketId = <?= (int)$ticket['id'] ?>;
    const ticketEndpoint = window.vynxUrl ? window.vynxUrl('/model/ticket/action') : '/model/ticket/action';
    const ticketView = ticketThread.closest('.ticket-conversation-card');
    const sendButton = ticketView.querySelector('#ticketSendButton');
    const textarea = ticketView.querySelector('#tk_reply');
    const listenerScope = new AbortController();
    const interval = 5000;

    if (window.VynxCustomerMessageLinks) window.VynxCustomerMessageLinks.hydrate(ticketThread);
    let lastReplyId = Number(ticketThread.dataset.lastReplyId || 0);
    let ticketSendInFlight = false;
    if (<?= json_encode($ticketServiceUiEnabled) ?>) {
        window.VynxTicketServiceWorkflow?.mount({ root: ticketView, thread: ticketThread, ticketId,
            role: 'customer', endpoint: ticketEndpoint, csrfToken: csrf_token, onDeleted: clearDeletedTicket });
    }

    let refreshTimer = null;
    let refreshRequest = null;
    let refreshPending = false;
    let retryDelay = interval;
    let suspended = false;

    function isMounted() {
        return !listenerScope.signal.aborted && ticketThread.isConnected;
    }

    function cancelRefresh() {
        clearTimeout(refreshTimer);
        refreshPending = false;
        const request = refreshRequest;
        refreshRequest = null;
        request?.abort();
    }

    function dispose() {
        cancelRefresh();
        listenerScope.abort();
    }

    function clearDeletedTicket() {
        dispose();
        ticketThread.replaceChildren();
        ticketThread.textContent = 'Hội thoại đã kết thúc và được xóa.';
        ticketView.querySelector('#ticketReplyBox')?.remove();
        const badge = ticketView.querySelector('#ticketStatusBadge');
        if (badge) badge.textContent = 'Đã xóa';
    }

    function escapeTicketHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function ticketProfileUrl(userId) {
        const id = Number(userId) || 0;
        if (id > 0 && id === <?= (int)$data_user['id'] ?>) {
            const ownPath = '/customer/profile';
            return window.vynxUrl ? window.vynxUrl(ownPath) : ownPath;
        }
        const path = '/user/' + id;
        return window.vynxUrl ? window.vynxUrl(path) : path;
    }

    function ticketReplyHtml(reply) {
        const isOwn = Number(reply.is_admin) === 0;
        const roleLabel = isOwn ? 'Bạn' : 'Hỗ trợ viên';
        const icon = isOwn ? 'ri-user-3-line' : 'ri-customer-service-2-line';
        const message = escapeTicketHtml(reply.message).replace(/\n/g, '<br>');
        const senderName = escapeTicketHtml(reply.sender_name || 'Người dùng Vynx');
        const senderNameMarkup = Number(reply.user_id || 0) > 0
            ? `<a class="ticket-profile-link" href="${escapeTicketHtml(ticketProfileUrl(reply.user_id))}"><small>${senderName}</small></a>`
            : `<small>${senderName}</small>`;
        const avatarUrl = String(reply.avatar_url || '');
        const frameUrl = String(reply.frame_url || '');
        const avatarContent = avatarUrl
            ? `<img src="${escapeTicketHtml(avatarUrl)}" alt="Ảnh đại diện ${senderName}">${frameUrl ? `<img class="ticket-avatar-frame" src="${escapeTicketHtml(frameUrl)}" alt="" aria-hidden="true">` : ''}`
            : `<i class="${icon}"></i>`;

        return `
            <div class="ticket-message ${isOwn ? 'is-own' : 'is-peer'}" data-reply-id="${Number(reply.id)}">
                <div class="ticket-avatar ${avatarUrl ? 'has-image' : ''}${frameUrl ? ' has-avatar-frame' : ''}">${avatarContent}</div>
                <div class="ticket-bubble">
                    <div class="ticket-bubble-meta">
                        <span class="ticket-bubble-sender"><strong>${roleLabel}</strong>${senderNameMarkup}</span>
                        <span class="ticket-bubble-time">${escapeTicketHtml(reply.created_at_label || reply.created_at)}</span>
                    </div>
                    <div class="ticket-bubble-text">${message}</div>
                </div>
            </div>`;
    }

    function replyBelongsToTicket(reply) {
        const id = Number(reply?.id);
        return Number.isSafeInteger(id) && id > 0 && Number(reply.ticket_id) === ticketId;
    }

    function appendTicketReply(reply) {
        const id = Number(reply.id);
        if (ticketThread.querySelector('[data-reply-id="' + id + '"]')) return false;
        const scrollTop = ticketThread.scrollTop;
        const atBottom = ticketThread.scrollHeight - ticketThread.clientHeight - scrollTop <= 48;
        // Một tin gửi vừa xác nhận có thể hiện trước khi lượt đọc lấy được các tin bot đứng trước nó.
        const last = ticketThread.lastElementChild;
        const next = Number(last?.dataset.replyId) > id
            ? Array.from(ticketThread.children).find(row => Number(row.dataset.replyId) > id)
            : null;
        if (next) next.insertAdjacentHTML('beforebegin', ticketReplyHtml(reply));
        else ticketThread.insertAdjacentHTML('beforeend', ticketReplyHtml(reply));
        const row = next ? next.previousElementSibling : ticketThread.lastElementChild;
        window.VynxCustomerMessageLinks?.render(row.querySelector('.ticket-bubble-text'), String(reply.message || ''));
        if (atBottom || ticketThread.scrollTop !== scrollTop) {
            ticketThread.scrollTo({ top: atBottom ? ticketThread.scrollHeight : scrollTop, behavior: 'instant' });
        }
        return true;
    }

    function updateTicketStatus(status) {
        const badge = ticketView.querySelector('#ticketStatusBadge');
        if (!badge || !status) return;

        const labels = {
            open: ['badge badge-soft-primary px-3 py-2 rounded', 'Đang mở'],
            answered: ['badge badge-soft-success px-3 py-2 rounded', 'Đã trả lời'],
            closed: ['badge badge-soft-secondary px-3 py-2 rounded', 'Đã đóng']
        };
        if (!Object.hasOwn(labels, status)) return;
        const current = labels[status];
        badge.className = current[0];
        badge.textContent = current[1];

        if (status === 'closed') {
            ticketView.querySelector('#ticketReplyBox')?.remove();
        }
    }

    function queueRefresh(delay = 0) {
        if (!isMounted() || suspended || document.hidden) return;
        if (refreshRequest || ticketSendInFlight) {
            refreshPending = true;
            return;
        }
        clearTimeout(refreshTimer);
        refreshPending = false;
        refreshTimer = setTimeout(fetchTicketReplies, delay);
    }

    function fetchTicketReplies() {
        if (!isMounted() || suspended || document.hidden || refreshRequest || ticketSendInFlight) return;
        let succeeded = false;
        const request = $.ajax({
            url: ticketEndpoint,
            method: 'POST',
            dataType: 'json',
            timeout: 10000,
            data: { action: 'fetch', ticket_id: ticketId, last_id: lastReplyId, csrf_token }
        });
        refreshRequest = request;
        request.done(function (res) {
            if (refreshRequest !== request || !isMounted() || document.hidden || res?.status !== 'success') return;
            window.VynxTicketServiceWorkflow?.update(ticketThread, res);
            if (res.deleted) { clearDeletedTicket(); return; }
            if (!Array.isArray(res.replies) || !res.replies.every(replyBelongsToTicket)) return;
            let hasIncoming = false;
            for (const reply of res.replies) {
                const added = appendTicketReply(reply);
                hasIncoming ||= added && Number(reply.is_admin) === 1;
                lastReplyId = Math.max(lastReplyId, Number(reply.id));
            }
            // Chỉ lượt đọc đã kiểm tra mới được tiến mốc; phản hồi gửi tin chỉ xác nhận một tin.
            ticketThread.dataset.lastReplyId = String(lastReplyId);
            if (hasIncoming && window.VynxSounds) {
                if (typeof window.VynxSounds.playNotificationOnce === 'function') {
                    window.VynxSounds.playNotificationOnce(res.incoming_notification_id, <?= (int)$data_user['id'] ?>);
                } else if (typeof window.VynxSounds.playNotification === 'function') {
                    window.VynxSounds.playNotification();
                }
            }
            updateTicketStatus(res.ticket_status);
            succeeded = true;
        }).always(function () {
            if (refreshRequest !== request) return;
            refreshRequest = null;
            const delay = succeeded ? interval : retryDelay;
            retryDelay = succeeded ? interval : Math.min(retryDelay * 2, 30000);
            queueRefresh(refreshPending ? 0 : delay);
        });
    }

    function setTicketSending(isSending) {
        if (!sendButton) return;

        sendButton.disabled = isSending;
        sendButton.classList.toggle('is-sending', isSending);
        sendButton.innerHTML = isSending
            ? '<span class="ticket-button-spinner" aria-hidden="true"></span><span>Đang gửi...</span>'
            : '<i class="ri-send-plane-2-line"></i><span>Gửi phản hồi</span>';

        if (textarea) {
            textarea.disabled = isSending;
        }
    }

    function replyTicket() {
        if (!isMounted() || ticketSendInFlight) return;

        const message = textarea.value;
        if(!message) {
            Swal.fire('Lỗi', 'Vui lòng nhập nội dung', 'error');
            return;
        }

        ticketSendInFlight = true;
        cancelRefresh();
        setTicketSending(true);
        $.ajax({
            url: ticketEndpoint,
            method: 'POST',
            dataType: 'json',
            timeout: 15000,
            data: { action: 'reply', ticket_id: ticketId, message, csrf_token }
        }).done(function (res) {
            if (!isMounted()) return;
            window.VynxTicketServiceWorkflow?.update(ticketThread, res);
            if (res?.status === 'success') {
                if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
                    window.VynxSounds.playSend();
                }
                textarea.value = '';
                if (replyBelongsToTicket(res.reply)) appendTicketReply(res.reply);
                if (typeof showMessage === 'function') {
                    showMessage(res.msg || 'Đã gửi phản hồi.', 'success');
                }
                updateTicketStatus(res.ticket_status);
            } else {
                Swal.fire('Thất bại', res?.msg || 'Có lỗi xảy ra', 'error');
            }
        }).fail(function () {
            if (!isMounted()) return;
            Swal.fire('Chưa nhận được xác nhận', 'Đang kiểm tra lại hội thoại. Nếu tin đã xuất hiện, bạn không cần gửi lại.', 'info');
        }).always(function () {
            ticketSendInFlight = false;
            if (!isMounted()) return;
            setTicketSending(false);
            queueRefresh();
        });
    }

    const listenerOptions = { signal: listenerScope.signal };
    sendButton?.addEventListener('click', replyTicket, listenerOptions);
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) cancelRefresh();
        else queueRefresh();
    }, listenerOptions);
    window.addEventListener('focus', () => queueRefresh(), listenerOptions);
    window.addEventListener('online', () => queueRefresh(), listenerOptions);
    window.addEventListener('pagehide', function (event) {
        suspended = true;
        if (event.persisted) cancelRefresh();
        else dispose();
    }, listenerOptions);
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        suspended = false;
        queueRefresh();
    }, listenerOptions);
    document.addEventListener('vynx:account-leaving', dispose, listenerOptions);

    function playInitialNotification() {
        if (window.VynxSounds && typeof window.VynxSounds.playNotificationOnce === 'function') {
            window.VynxSounds.playNotificationOnce(<?= $initialTicketNotificationId ?>, <?= (int)$data_user['id'] ?>);
        }
    }
    if (document.readyState === 'complete') playInitialNotification();
    else window.addEventListener('load', playInitialNotification, { ...listenerOptions, once: true });

    ticketThread.scrollTo({ top: ticketThread.scrollHeight, behavior: 'instant' });
    queueRefresh(interval);
})();
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
