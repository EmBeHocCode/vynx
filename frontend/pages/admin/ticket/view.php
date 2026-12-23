<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
vynx_admin_require($data_user, 'ticket.write');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ticket = $db->get_row("SELECT * FROM `tbl_tickets` WHERE `id` = '$id'");

if (!$ticket) {
    die("Ticket không tồn tại.");
}

if (!empty($data_user['id']) && vynx_admin_can($data_user, 'ticket.write')) {
    $initialTicketNotificationId = (int)($db->get_row_safe(
        "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'ticket_message' AND related_type = 'ticket' AND related_id = ? AND is_read = 0",
        [(int)$data_user['id'], $id]
    )['id'] ?? 0);
    notification_mark_related_read($db, (int)$data_user['id'], 'ticket', $id, ['ticket_message']);
}

$ticketServiceUiEnabled = false;
if (($ticket['channel'] ?? '') === 'console') {
    $ticketServiceUiHelper = $_SERVER['DOCUMENT_ROOT'] . '/backend/services/ticket_service_workflow.php';
    if (is_file($ticketServiceUiHelper)) {
        require_once $ticketServiceUiHelper;
        $ticketServiceUiEnabled = vynx_ticket_service_enabled();
    }
}

$title = "Chi tiết Ticket #" . $ticket['id'] . " - " . htmlspecialchars($ticket['subject']);
$pageStyles = ['/assets/css/ticket-chat.css?v=' . time()];
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

$replies = $db->get_list("SELECT r.*, u.username, u.name, u.avatar, u.level, t.guest_name FROM `tbl_ticket_replies` r INNER JOIN `tbl_tickets` t ON t.id = r.ticket_id LEFT JOIN `users` u ON u.id = r.user_id WHERE r.`ticket_id` = '$id' ORDER BY r.`created_at` ASC");
$last_reply_id = 0;
foreach ($replies as $reply) {
    $last_reply_id = max($last_reply_id, (int)$reply['id']);
}
$user_info = !empty($ticket['user_id'])
    ? $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ?', [(int)$ticket['user_id']])
    : false;
$customerName = $user_info
    ? (string)($user_info['username'] ?? 'Người dùng Vynx')
    : (string)($ticket['guest_name'] ?? 'Khách truy cập');
$customerEmail = !$user_info ? trim((string)($ticket['guest_email'] ?? '')) : '';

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

<div class="main-content app-content admin-ticket-detail-page">
    <div class="container-fluid">
        <!-- Phần đầu trang -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1">
                    <a href="/cpanel/ticket" class="btn btn-alt-secondary btn-sm me-2" data-bs-toggle="tooltip" title="Quay lại danh sách">
                        <i class="bx bx-arrow-back align-middle"></i>
                    </a>
                    Ticket #<?= $ticket['id'] ?>: <?= htmlspecialchars($ticket['subject']) ?>
                </h4>
                <p class="text-muted mb-0 small">Nội dung hội thoại đàm thoại trực tiếp giữa Quản trị viên và khách hàng.</p>
            </div>
            <div class="ms-md-1 ms-0">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/cpanel/ticket">Tickets</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Chi tiết</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <!-- Cột hội thoại -->
            <div class="col-xl-8 col-12">
                <div class="card custom-card ticket-conversation-card">
                    <div class="card-header ticket-conversation-header d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <?php $customerAvatar = ticket_reply_avatar_url($user_info ?: []); ?>
                            <?php $customerFrame = $customerAvatar !== '' ? user_avatar_frame_url($user_info ?? []) : ''; ?>
                            <div class="ticket-profile-avatar me-2<?= $customerAvatar !== '' ? ' has-image' : '' ?><?= $customerFrame !== '' ? ' has-avatar-frame' : '' ?>">
                                <?php if ($customerAvatar !== ''): ?>
                                    <img src="<?= htmlspecialchars($customerAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh đại diện <?= htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php if ($customerFrame !== ''): ?><img class="ticket-avatar-frame" src="<?= htmlspecialchars($customerFrame, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                                <?php else: ?>
                                    <i class="bx bx-user fs-16"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($user_info) : ?>
                                    <a class="fw-bold text-primary" href="/cpanel/user/edit/<?= (int)$user_info['id'] ?>"><?= htmlspecialchars($customerName) ?></a>
                                    <span class="text-muted small ms-1">(ID: <?= (int)$user_info['id'] ?>)</span>
                                <?php else : ?>
                                    <span class="fw-bold"><?= htmlspecialchars($customerName) ?></span>
                                    <span class="badge badge-soft-secondary ms-1">Khách</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <?php if ($ticket['status'] == 'open'): ?>
                                <span id="ticketStatusBadge" class="badge badge-soft-primary"><i class="bx bx-time-five me-1"></i>Chờ xử lý</span>
                            <?php elseif ($ticket['status'] == 'answered'): ?>
                                <span id="ticketStatusBadge" class="badge badge-soft-success"><i class="bx bx-check-circle me-1"></i>Đã trả lời</span>
                            <?php else: ?>
                                <span id="ticketStatusBadge" class="badge badge-soft-secondary"><i class="bx bx-x-circle me-1"></i>Đã đóng</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Vùng hiển thị tin nhắn -->
                    <div class="card-body">
                        <div id="ticketThread" class="ticket-chat-panel" data-last-reply-id="<?= $last_reply_id ?>">
                            <?php if(empty($replies)): ?>
                                <div id="ticketEmptyState" class="ticket-chat-empty">Chưa có cuộc thảo luận nào trong Ticket này.</div>
                            <?php else: ?>
                                <?php foreach($replies as $reply): ?>
                                    <?php $isOwn = (bool)$reply['is_admin']; ?>
                                    <?php $avatarUrl = ticket_reply_avatar_url($reply); ?>
                                    <?php $frameUrl = $avatarUrl !== '' ? user_avatar_frame_url($reply) : ''; ?>
                                    <?php $senderProfileUrl = !empty($reply['user_id']) ? vynx_profile_url_for_viewer($reply['user_id'], $data_user['id']) : ''; ?>
                                    <div class="ticket-message <?= $isOwn ? 'is-own' : 'is-peer' ?>" data-reply-id="<?= (int)$reply['id'] ?>">
                                        <div class="ticket-avatar<?= $avatarUrl !== '' ? ' has-image' : '' ?><?= $frameUrl !== '' ? ' has-avatar-frame' : '' ?>">
                                            <?php if ($avatarUrl !== ''): ?>
                                                <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh đại diện <?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?>">
                                                <?php if ($frameUrl !== ''): ?><img class="ticket-avatar-frame" src="<?= htmlspecialchars($frameUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                                            <?php else: ?>
                                                <i class="bx <?= $isOwn ? 'bx-support' : 'bx-user' ?>"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ticket-bubble">
                                            <div class="ticket-bubble-meta">
                                                <span class="ticket-bubble-sender">
                                                    <strong><?= $isOwn ? 'Hỗ trợ viên' : 'Khách hàng' ?></strong>
                                                    <?php if ($senderProfileUrl !== ''): ?>
                                                        <a class="ticket-profile-link" href="<?= htmlspecialchars($senderProfileUrl, ENT_QUOTES, 'UTF-8') ?>"><small><?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?></small></a>
                                                    <?php else: ?>
                                                        <small><?= htmlspecialchars(ticket_reply_sender_name($reply), ENT_QUOTES, 'UTF-8') ?></small>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="ticket-bubble-time"><?= date('H:i d/m/Y', strtotime($reply['created_at'])) ?></span>
                                            </div>
                                            <div class="ticket-bubble-text"><?= htmlspecialchars($reply['message']) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Ô nhập nội dung trả lời -->
                    <div id="ticketReplyBox" class="card-footer p-4 ticket-reply-footer">
                        <?php if (($ticket['channel'] ?? '') === 'landing_chat'): ?><div class="ticket-chat-typing" data-ticket-typing role="status" aria-live="polite"><span hidden>Đang soạn tin<span aria-hidden="true">…</span></span></div><?php endif; ?>
                        <div class="mb-3">
                            <textarea id="tk_reply" class="form-control ticket-reply-input" rows="4" placeholder="Nhập câu trả lời gửi đến khách hàng..."></textarea>
                        </div>
                        <div class="ticket-reply-actions">
                            <span class="ticket-live-hint"><span class="ticket-live-dot"></span> Tin nhắn mới tự cập nhật, không cần tải lại trang.</span>
                            <div class="ticket-action-buttons">
                                <button id="ticketSendButton" type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-primary ticket-send-button" onclick="adminReplyTicket()">
                                    <i class="bx bx-send"></i><span>Gửi phản hồi</span>
                                </button>
                                <?php if($ticket['status'] != 'closed'): ?>
                                    <button class="btn btn-danger d-inline-flex align-items-center gap-1 shadow-danger" onclick="adminCloseTicket()">
                                        <i class="bx bx-x-circle"></i> <?= ($ticket['channel'] ?? '') === 'landing_chat' ? 'Kết thúc hỗ trợ' : 'Đóng Ticket' ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Thẻ thông tin yêu cầu hỗ trợ ở bên cạnh -->
            <div class="col-xl-4 col-12">
                <div class="card custom-card">
                    <div class="card-header">
                        <div class="card-title text-uppercase"><i class="bx bx-info-circle me-1"></i>Thông tin yêu cầu</div>
                    </div>
                    <div class="card-body">
                        <div class="ticket-info-item">
                            <span class="text-muted small">Mã số Ticket:</span>
                            <span class="fw-bold font-monospace">#<?= $ticket['id'] ?></span>
                        </div>
                        <div class="ticket-info-item">
                            <span class="text-muted small">Khách hàng gửi:</span>
                            <?php if ($user_info) : ?>
                                <a class="fw-semibold text-primary" href="/cpanel/user/edit/<?= (int)$user_info['id'] ?>"><?= htmlspecialchars($customerName) ?></a>
                            <?php else : ?>
                                <span class="fw-semibold"><?= htmlspecialchars($customerName) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($customerEmail !== '') : ?>
                        <div class="ticket-info-item">
                            <span class="text-muted small">Email liên hệ:</span>
                            <a class="small fw-semibold" href="mailto:<?= htmlspecialchars($customerEmail, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($customerEmail) ?></a>
                        </div>
                        <?php endif; ?>
                        <div class="ticket-info-item">
                            <span class="text-muted small">Cập nhật cuối:</span>
                            <span class="small fw-semibold"><?= $ticket['updated_at'] ?></span>
                        </div>
                        <div class="ticket-info-item align-items-center">
                            <span class="text-muted small">Trạng thái:</span>
                            <?php if ($ticket['status'] == 'open'): ?>
                                <span class="badge badge-soft-primary">Chờ xử lý</span>
                            <?php elseif ($ticket['status'] == 'answered'): ?>
                                <span class="badge badge-soft-success">Đã trả lời</span>
                            <?php else: ?>
                                <span class="badge badge-soft-secondary">Đã đóng</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card custom-card">
                    <div class="card-header">
                        <div class="card-title text-uppercase"><i class="bx bx-bulb me-1"></i>Hướng dẫn nhanh</div>
                    </div>
                    <div class="card-body small text-muted">
                        <p class="mb-2"><i class="bx bx-check-double text-success me-1"></i> Trạng thái Ticket sẽ tự động cập nhật thành <b>Đã trả lời (Answered)</b> ngay sau khi bạn phản hồi.</p>
                        <p class="mb-0"><i class="bx bx-x text-danger me-1"></i> Bấm nút <b>Đóng Ticket</b> khi vấn đề của khách hàng đã được hỗ trợ giải quyết dứt điểm.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/customer-message-links.css'), ENT_QUOTES, 'UTF-8') ?>?v=1">
<script src="<?= htmlspecialchars(vynx_url('/assets/js/customer-message-links.js'), ENT_QUOTES, 'UTF-8') ?>?v=1"></script>
<?php if ($ticketServiceUiEnabled): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/ticket-service-workflow.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261212-2">
<script src="<?= htmlspecialchars(vynx_url('/assets/js/ticket-service-workflow.js'), ENT_QUOTES, 'UTF-8') ?>?v=20261212-2"></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/ticket-composer-ui.css'), ENT_QUOTES, 'UTF-8') ?>?v=20261208-1">
<script src="<?= htmlspecialchars(vynx_url('/assets/js/ticket-composer-ui.js'), ENT_QUOTES, 'UTF-8') ?>?v=20261208-1"></script>
<script>
const ticketId = <?= $ticket['id'] ?>;
const ticketEndpoint = '/model/admin/ticket/action';
const ticketThread = document.getElementById('ticketThread');
if (window.VynxCustomerMessageLinks) window.VynxCustomerMessageLinks.hydrate(ticketThread);
let lastReplyId = Number(ticketThread?.dataset.lastReplyId || 0);
let ticketSendInFlight = false;
let ticketDeleted = false;
let ticketPolling = null;
if (<?= json_encode($ticketServiceUiEnabled) ?>) {
    window.VynxTicketServiceWorkflow?.mount({ root: ticketThread?.closest('.ticket-conversation-card'), thread: ticketThread, ticketId,
        role: 'admin', endpoint: ticketEndpoint, csrfToken: csrf_token, onDeleted: clearDeletedTicket });
}


function clearDeletedTicket() {
    document.dispatchEvent(new CustomEvent('vynx:ticket-ended'));
    ticketDeleted = true;
    clearInterval(ticketPolling);
    ticketThread.replaceChildren();
    ticketThread.textContent = 'Khách đã kết thúc. Nội dung hội thoại đã được xóa.';
    document.querySelectorAll('#tk_reply, #ticketSendButton, button[onclick="adminCloseTicket()"]').forEach(element => { element.disabled = true; });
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
    const isOwn = Number(reply.is_admin) === 1;
    const roleLabel = isOwn ? 'Hỗ trợ viên' : 'Khách hàng';
    const icon = isOwn ? 'bx bx-support' : 'bx bx-user';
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
    document.getElementById('ticketEmptyState')?.remove();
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
        open: ['badge badge-soft-primary', '<i class="bx bx-time-five me-1"></i>Chờ xử lý'],
        answered: ['badge badge-soft-success', '<i class="bx bx-check-circle me-1"></i>Đã trả lời'],
        closed: ['badge badge-soft-secondary', '<i class="bx bx-x-circle me-1"></i>Đã đóng']
    };
    const current = labels[status] || labels.open;
    badge.className = current[0];
    badge.innerHTML = current[1];
}

function fetchTicketReplies() {
    if (ticketDeleted || document.hidden || !ticketThread) return;
    $.post(ticketEndpoint, {
        action: 'fetch',
        ticket_id: ticketId,
        last_id: lastReplyId,
        csrf_token: csrf_token
    }, function(res) {
        window.VynxTicketServiceWorkflow?.update(ticketThread, res);
        if (res.deleted) { clearDeletedTicket(); return; }
        if (res.status !== 'success') return;
        const incomingReplies = (res.replies || []).filter(reply => Number(reply.is_admin) === 0);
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

    button.disabled = isSending || ticketDeleted;
    button.classList.toggle('is-sending', isSending);
    button.innerHTML = isSending
        ? '<span class="ticket-button-spinner" aria-hidden="true"></span><span>Đang gửi...</span>'
        : '<i class="bx bx-send"></i><span>Gửi phản hồi</span>';

    if (textarea) {
        textarea.disabled = isSending || ticketDeleted;
    }
}

function adminReplyTicket() {
    if (ticketSendInFlight || ticketDeleted) return;

    let message = $('#tk_reply').val();
    if(!message) {
        Swal.fire('Lỗi', 'Vui lòng nhập nội dung phản hồi', 'error');
        return;
    }

    ticketSendInFlight = true;
    setTicketSending(true);
    $.post('/model/admin/ticket/action', {
        action: 'reply',
        ticket_id: ticketId,
        message: message,
        csrf_token: csrf_token
    }, function(res) {
        window.VynxTicketServiceWorkflow?.update(ticketThread, res);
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

function adminCloseTicket() {
    Swal.fire({
        title: <?= json_encode(($ticket['channel'] ?? '') === 'landing_chat' ? 'Kết thúc hỗ trợ?' : 'Đóng Ticket hỗ trợ?', JSON_UNESCAPED_UNICODE) ?>,
        text: <?= json_encode(($ticket['channel'] ?? '') === 'landing_chat' ? 'Khách sẽ chọn Tiếp tục hoặc Không. Chọn Không sẽ xóa nội dung ở cả hai phía.' : 'Bạn chắc chắn muốn đóng cuộc hội thoại này?', JSON_UNESCAPED_UNICODE) ?>,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý đóng',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if(result.isConfirmed) {
            Swal.fire({
                title: 'Đang xử lý đóng Ticket...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            $.post('/model/admin/ticket/action', {
                action: 'close',
                ticket_id: ticketId,
                csrf_token: csrf_token
            }, function(res) {
                if(res.status == 'success') {
                    Swal.fire('Đã đóng', res.msg || 'Ticket đã được đóng.', 'success');
                    updateTicketStatus('closed');
                } else {
                    Swal.fire('Thất bại', res.msg || 'Có lỗi xảy ra', 'error');
                }
            }, 'json');
        }
    });
}

window.addEventListener('load', function() {
    if (window.VynxSounds && typeof window.VynxSounds.playNotificationOnce === 'function') {
        window.VynxSounds.playNotificationOnce(<?= (int)($initialTicketNotificationId ?? 0) ?>, <?= (int)$data_user['id'] ?>);
    }
}, { once: true });
</script>

<?php if (($ticket['channel'] ?? '') === 'landing_chat'): ?>
<script>
window.vynxTicketPresenceConfig = {ticketId: <?= (int)$ticket['id'] ?>, endpoint: <?= json_encode(vynx_url('/model/admin/ticket/action'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, csrfToken: csrf_token};
</script>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/ticket-chat-presence.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/ticket-chat-presence.js') ?>" defer></script>
<?php endif; ?>
<?php require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php'); ?>
