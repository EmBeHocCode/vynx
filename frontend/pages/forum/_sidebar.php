<?php
// VYNX-FEATURE: FORUM_CHAT | Render online, thông báo và chat riêng từ payload backend đã phân scope; không tự nhận conversation của người khác.
$sidebar = $forumData['sidebar'];
$currentUser = $forumData['current_user'];
$lastSidebarMessage = !empty($sidebar['messages']) ? end($sidebar['messages']) : [];
$lastSidebarMessageId = (int)($lastSidebarMessage['id'] ?? 0);
// VYNX-FEATURE: FORUM_CHAT | Mốc ID này giúp polling chỉ lấy tin mới; nhãn trực tuyến là UI, không xác minh admin đang trực landing chat.
?>
<aside class="forum-aside" aria-label="Thông tin cộng đồng">
    <section class="forum-panel">
        <div class="forum-panel-heading">
            <div>
                <span class="forum-panel-kicker">Đang hoạt động</span>
                <h2>Thành viên online</h2>
            </div>
            <span class="forum-count-badge"><?= count($sidebar['online_users']) ?></span>
        </div>
        <div class="forum-online-list">
            <?php if (empty($sidebar['online_users'])) : ?>
                <p class="forum-empty-compact">Chưa có thành viên hoạt động trong 5 phút gần đây.</p>
            <?php else : ?>
                <?php foreach ($sidebar['online_users'] as $onlineUser) : ?>
                    <?php $onlineFrame = user_avatar_frame_url($onlineUser); ?>
                    <a class="forum-online-user forum-profile-link" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($onlineUser['id'], $currentUser['id']), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="forum-avatar forum-avatar-sm<?= $onlineFrame !== '' ? ' has-avatar-frame' : '' ?>">
                            <img src="<?= htmlspecialchars(user_avatar_url($onlineUser), ENT_QUOTES, 'UTF-8') ?>" alt="">
                            <?php if ($onlineFrame !== '') : ?>
                                <img class="forum-avatar-frame" src="<?= htmlspecialchars($onlineFrame, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                            <?php endif; ?>
                            <i class="forum-presence-dot" aria-hidden="true"></i>
                        </span>
                        <span>
                            <strong><?= htmlspecialchars(forum_display_name($onlineUser), ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= ($onlineUser['level'] ?? '') === 'admin' ? 'Quản trị viên' : 'Thành viên' ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="forum-panel">
        <div class="forum-panel-heading">
            <div>
                <span class="forum-panel-kicker">Cập nhật</span>
                <h2>Thông báo</h2>
            </div>
            <button class="forum-icon-button" type="button" data-forum-read-notifications aria-label="Đánh dấu tất cả đã đọc" title="Đánh dấu tất cả đã đọc">
                <i class="ri-check-double-line" aria-hidden="true"></i>
            </button>
        </div>
        <div class="forum-notification-list" data-forum-notification-list>
            <?php if (empty($sidebar['notifications'])) : ?>
                <p class="forum-empty-compact">Chưa có thông báo mới.</p>
            <?php else : ?>
                <?php foreach ($sidebar['notifications'] as $notification) : ?>
                    <?php
                    $notificationUrl = '#';
                    if (($notification['related_type'] ?? '') === 'post') {
                        $notificationUrl = '/forum/post/' . (int)$notification['related_id'];
                    } elseif (($notification['related_type'] ?? '') === 'conversation') {
                        $notificationUrl = '/forum?conversation=' . (int)$notification['related_id'] . '#forum-chat';
                    }
                    ?>
                    <a class="forum-notification<?= (int)$notification['is_read'] === 0 ? ' is-unread' : '' ?>" href="<?= htmlspecialchars($notificationUrl, ENT_QUOTES, 'UTF-8') ?>" data-notification-id="<?= (int)$notification['id'] ?>">
                        <i class="<?= htmlspecialchars(notification_icon($notification['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                        <span>
                            <strong><?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?></small>
                            <time datetime="<?= htmlspecialchars($notification['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(forum_time_label($notification['created_at']), ENT_QUOTES, 'UTF-8') ?></time>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <span class="vynx-visually-hidden" data-forum-live-status role="status" aria-live="polite" aria-atomic="true"></span>
    </section>

    <section class="forum-panel forum-chat-panel" id="forum-chat">
        <div class="forum-panel-heading">
            <div>
                <span class="forum-panel-kicker">Hỗ trợ riêng</span>
                <h2><?= $sidebar['is_admin'] ? 'Chat thành viên' : 'Chat với Admin' ?></h2>
            </div>
            <span class="forum-live-label"><i></i> Trực tuyến</span>
        </div>

        <?php if ($sidebar['is_admin']) : ?>
            <div class="forum-conversation-list" data-forum-conversation-list aria-label="Danh sách cuộc trò chuyện">
                <?php foreach ($sidebar['conversations'] as $conversationItem) : ?>
                    <a href="/forum?conversation=<?= (int)$conversationItem['id'] ?>#forum-chat" data-conversation-id="<?= (int)$conversationItem['id'] ?>" class="<?= (int)($sidebar['conversation']['id'] ?? 0) === (int)$conversationItem['id'] ? 'is-active' : '' ?>">
                        <span><?= htmlspecialchars(forum_display_name($conversationItem), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ((int)$conversationItem['unread_count'] > 0) : ?><b><?= (int)$conversationItem['unread_count'] ?></b><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="forum-chat-messages" data-forum-chat-messages data-conversation-id="<?= (int)($sidebar['conversation']['id'] ?? 0) ?>" data-last-message-id="<?= $lastSidebarMessageId ?>">
            <?php if (empty($sidebar['messages'])) : ?>
                <p class="forum-empty-compact">Chưa có tin nhắn trong cuộc trò chuyện này.</p>
            <?php else : ?>
                <?php foreach ($sidebar['messages'] as $message) : ?>
                    <div class="forum-chat-message<?= (int)$message['sender_id'] === (int)$currentUser['id'] ? ' is-mine' : '' ?>" data-message-id="<?= (int)$message['id'] ?>">
                        <a class="forum-profile-link" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($message['sender_id'], $currentUser['id']), ENT_QUOTES, 'UTF-8') ?>"><strong><?= htmlspecialchars(forum_display_name($message), ENT_QUOTES, 'UTF-8') ?></strong></a>
                        <p><?= nl2br(htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                        <time datetime="<?= htmlspecialchars($message['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(forum_time_label($message['created_at']), ENT_QUOTES, 'UTF-8') ?></time>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!$sidebar['is_admin'] || !empty($sidebar['conversation'])) : ?>
            <form class="forum-chat-form" data-forum-chat-form>
                <input type="hidden" name="conversation_id" value="<?= (int)($sidebar['conversation']['id'] ?? 0) ?>">
                <textarea name="message" rows="2" maxlength="5000" placeholder="Nhập tin nhắn hỗ trợ..." required></textarea>
                <button class="forum-icon-button forum-icon-button-primary" type="submit" aria-label="Gửi tin nhắn"><i class="ri-send-plane-2-line" aria-hidden="true"></i></button>
            </form>
        <?php else : ?>
            <p class="forum-empty-compact">Chọn một thành viên để bắt đầu trả lời.</p>
        <?php endif; ?>
    </section>
</aside>
