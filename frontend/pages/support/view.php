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
                                <button id="ticketSendButton" type="button" class="btn btn-primary d-flex align-items-center gap-1 ticket-send-button" onclick="replyTicket()">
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
<script src="<?= htmlspecialchars(vynx_url('/assets/js/customer-message-links.js'), ENT_QUOTES, 'UTF-8') ?>?v=1"></script>
<script>
const ticketId = <?= $ticket['id'] ?>;
const ticketEndpoint = '/model/ticket/action';
const ticketThread = document.getElementById('ticketThread');
if (window.VynxCustomerMessageLinks) window.VynxCustomerMessageLinks.hydrate(ticketThread);
let lastReplyId = Number(ticketThread?.dataset.lastReplyId || 0);
let ticketSendInFlight = false;
let ticketPolling = null;
let ticketDeleted = false;

function clearDeletedTicket() {
    ticketDeleted = true;
    clearInterval(ticketPolling);
    ticketThread.replaceChildren();
    ticketThread.textContent = 'Hội thoại đã kết thúc và được xóa.';
    document.getElementById('ticketReplyBox')?.remove();
    const badge = document.getElementById('ticketStatusBadge');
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

function appendTicketReply(reply) {
    if (ticketDeleted || !ticketThread || !reply || !reply.id || document.querySelector(`[data-reply-id="${Number(reply.id)}"]`)) {
        return;
    }
    ticketThread.insertAdjacentHTML('beforeend', ticketReplyHtml(reply));
    if (window.VynxCustomerMessageLinks) window.VynxCustomerMessageLinks.render(ticketThread.lastElementChild.querySelector('.ticket-bubble-text'), String(reply.message || ''));
    lastReplyId = Math.max(lastReplyId, Number(reply.id));
    ticketThread.dataset.lastReplyId = String(lastReplyId);
    ticketThread.scrollTop = ticketThread.scrollHeight;
}

function updateTicketStatus(status) {
    const badge = document.getElementById('ticketStatusBadge');
    if (!badge || !status) return;

    const labels = {
        open: ['badge badge-soft-primary px-3 py-2 rounded', 'Đang mở'],
        answered: ['badge badge-soft-success px-3 py-2 rounded', 'Đã trả lời'],
        closed: ['badge badge-soft-secondary px-3 py-2 rounded', 'Đã đóng']
    };
    const current = labels[status] || labels.open;
    badge.className = current[0];
    badge.textContent = current[1];

    if (status === 'closed') {
        document.getElementById('ticketReplyBox')?.remove();
    }
}

function fetchTicketReplies() {
    if (ticketDeleted || document.hidden || !ticketThread) return;
    $.post(ticketEndpoint, {
        action: 'fetch',
        ticket_id: ticketId,
        last_id: lastReplyId,
        csrf_token: csrf_token
    }, function(res) {
        if (res.deleted) { clearDeletedTicket(); return; }
        if (res.status !== 'success') return;
        const incomingReplies = (res.replies || []).filter(reply => Number(reply.is_admin) === 1);
        (res.replies || []).forEach(appendTicketReply);
        if (incomingReplies.length > 0 && window.VynxSounds) {
            if (typeof window.VynxSounds.playNotificationOnce === 'function') {
                window.VynxSounds.playNotificationOnce(res.incoming_notification_id, <?= (int)$data_user['id'] ?>);
            } else if (typeof window.VynxSounds.playNotification === 'function') {
                window.VynxSounds.playNotification();
            }
        }
        updateTicketStatus(res.ticket_status);
    }, 'json');
}

if (ticketThread) {
    ticketThread.scrollTop = ticketThread.scrollHeight;
    ticketPolling = setInterval(fetchTicketReplies, 5000);
}

function setTicketSending(isSending) {
    const button = document.getElementById('ticketSendButton');
    const textarea = document.getElementById('tk_reply');
    if (!button) return;

    button.disabled = isSending;
    button.classList.toggle('is-sending', isSending);
    button.innerHTML = isSending
        ? '<span class="ticket-button-spinner" aria-hidden="true"></span><span>Đang gửi...</span>'
        : '<i class="ri-send-plane-2-line"></i><span>Gửi phản hồi</span>';

    if (textarea) {
        textarea.disabled = isSending;
    }
}

function replyTicket() {
    if (ticketSendInFlight || ticketDeleted) return;

    let message = $('#tk_reply').val();
    if(!message) {
        Swal.fire('Lỗi', 'Vui lòng nhập nội dung', 'error');
        return;
    }

    ticketSendInFlight = true;
    setTicketSending(true);
    $.post('/model/ticket/action', {
        action: 'reply',
        ticket_id: ticketId,
        message: message,
        csrf_token: csrf_token
    }, function(res) {
        if(res.status == 'success') {
            if (window.VynxSounds && typeof window.VynxSounds.playSend === 'function') {
                window.VynxSounds.playSend();
            }
            $('#tk_reply').val('');
            appendTicketReply(res.reply);
            if (typeof showMessage === 'function') {
                showMessage(res.msg || 'Đã gửi phản hồi.', 'success');
            }
            updateTicketStatus(res.ticket_status);
        } else {
            Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
        }
    }, 'json').fail(function() {
        fetchTicketReplies();
        Swal.fire('Chưa nhận được xác nhận', 'Đang kiểm tra lại hội thoại. Nếu tin đã xuất hiện, bạn không cần gửi lại.', 'info');
    }).always(function() {
        ticketSendInFlight = false;
        setTicketSending(false);
    });
}

window.addEventListener('load', function() {
    if (window.VynxSounds && typeof window.VynxSounds.playNotificationOnce === 'function') {
        window.VynxSounds.playNotificationOnce(<?= $initialTicketNotificationId ?>, <?= (int)$data_user['id'] ?>);
    }
}, { once: true });
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
