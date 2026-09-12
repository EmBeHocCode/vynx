<?php
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/forum.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    forum_json_response('error', 'Phương thức không hợp lệ.', [], 405);
}
if (!$user || empty($data_user)) {
    forum_json_response('error', 'Vui lòng đăng nhập để tiếp tục.', ['redirect' => '/login'], 401);
}
$csrfToken = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($csrfToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    forum_json_response('error', 'Phiên xác thực không hợp lệ, vui lòng tải lại trang.', [], 419);
}

function forum_input_length($value)
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function forum_clean_text($value)
{
    return trim(strip_tags((string)$value));
}

$action = (string)($_POST['action'] ?? '');
$userId = (int)$data_user['id'];
$isAdmin = ($data_user['level'] ?? '') === 'admin';
$now = date('Y-m-d H:i:s');
$actorName = forum_display_name($data_user);

if ($action === 'create_post') {
    $title = forum_clean_text($_POST['title'] ?? '');
    $content = forum_clean_text($_POST['content'] ?? '');
    $categoryId = max(0, (int)($_POST['category_id'] ?? 0));
    if (forum_input_length($title) < 5 || forum_input_length($title) > 180) {
        forum_json_response('error', 'Tiêu đề cần từ 5 đến 180 ký tự.');
    }
    if (forum_input_length($content) < 10 || forum_input_length($content) > 10000) {
        forum_json_response('error', 'Nội dung cần từ 10 đến 10.000 ký tự.');
    }
    $category = $db->get_row_safe('SELECT id FROM forum_categories WHERE id = ? AND is_active = 1', [$categoryId]);
    if (!$category) {
        forum_json_response('error', 'Danh mục không hợp lệ.');
    }

    $db->insert_safe('forum_posts', [
        'title' => $title,
        'content' => $content,
        'category_id' => $categoryId,
        'user_id' => $userId,
        'status' => 'published',
        'is_pinned' => ($isAdmin && (int)($_POST['is_pinned'] ?? 0) === 1) ? 1 : 0,
        'view_count' => 0,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $postId = (int)$db->get_id_insert();
    forum_json_response('success', 'Bài viết đã được đăng.', ['post_id' => $postId, 'redirect' => '/forum/post/' . $postId]);
}

if ($action === 'comment' || $action === 'reply') {
    $postId = max(0, (int)($_POST['post_id'] ?? 0));
    $parentId = $action === 'reply' ? max(0, (int)($_POST['parent_id'] ?? 0)) : 0;
    $content = forum_clean_text($_POST['content'] ?? '');
    if (forum_input_length($content) < 2 || forum_input_length($content) > 5000) {
        forum_json_response('error', 'Bình luận cần từ 2 đến 5.000 ký tự.');
    }
    $post = $db->get_row_safe(
        "SELECT id, user_id, title FROM forum_posts WHERE id = ? AND status IN ('published', 'solved') LIMIT 1",
        [$postId]
    );
    if (!$post) {
        forum_json_response('error', 'Bài viết không tồn tại.');
    }

    $parent = false;
    if ($parentId > 0) {
        $parent = $db->get_row_safe(
            'SELECT id, user_id FROM forum_comments WHERE id = ? AND post_id = ? AND is_deleted = 0 LIMIT 1',
            [$parentId, $postId]
        );
        if (!$parent) {
            forum_json_response('error', 'Bình luận được trả lời không còn tồn tại.');
        }
    }

    $db->insert_safe('forum_comments', [
        'post_id' => $postId,
        'user_id' => $userId,
        'parent_id' => $parentId > 0 ? $parentId : null,
        'content' => $content,
        'is_deleted' => 0,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $commentId = (int)$db->get_id_insert();
    $db->update_safe('forum_posts', ['updated_at' => $now], '`id` = ?', [$postId]);

    $notificationUsers = [];
    if ((int)$post['user_id'] !== $userId) {
        $notificationUsers[(int)$post['user_id']] = $parentId > 0 ? 'Có trả lời mới trong bài viết của bạn' : 'Có bình luận mới trong bài viết của bạn';
    }
    if ($parent && (int)$parent['user_id'] !== $userId) {
        $notificationUsers[(int)$parent['user_id']] = 'Có người trả lời bình luận của bạn';
    }
    foreach ($notificationUsers as $receiverId => $notificationTitle) {
        forum_create_notification(
            $db,
            $receiverId,
            $parentId > 0 ? 'reply' : 'comment',
            $notificationTitle,
            $actorName . ' đã phản hồi tại “' . forum_excerpt($post['title'], 90) . '”.',
            'post',
            $postId
        );
    }
    forum_json_response('success', $parentId > 0 ? 'Đã gửi trả lời.' : 'Đã gửi bình luận.', ['comment_id' => $commentId]);
}

if ($action === 'reaction') {
    $targetType = (string)($_POST['target_type'] ?? '');
    $targetId = max(0, (int)($_POST['target_id'] ?? 0));
    $reactionType = (string)($_POST['reaction_type'] ?? '');
    $emojiValue = trim((string)($_POST['emoji_value'] ?? ''));
    if (!in_array($targetType, ['post', 'comment'], true) || !in_array($reactionType, ['like', 'dislike', 'emoji'], true)) {
        forum_json_response('error', 'Loại cảm xúc không hợp lệ.');
    }
    if ($reactionType === 'emoji') {
        $allowedEmoji = ['👍', '❤️', '😂', '😮', '😢'];
        if (!in_array($emojiValue, $allowedEmoji, true)) {
            forum_json_response('error', 'Cảm xúc không hợp lệ.');
        }
    } else {
        $emojiValue = null;
    }
    $target = $targetType === 'post'
        ? $db->get_row_safe(
            "SELECT id, user_id, title, id AS post_id FROM forum_posts WHERE id = ? AND status IN ('published', 'solved') LIMIT 1",
            [$targetId]
        )
        : $db->get_row_safe(
            "SELECT c.id, c.user_id, c.post_id, p.title
             FROM forum_comments c
             INNER JOIN forum_posts p ON p.id = c.post_id
             WHERE c.id = ? AND c.is_deleted = 0 AND p.status IN ('published', 'solved')
             LIMIT 1",
            [$targetId]
        );
    if (!$target) {
        forum_json_response('error', 'Nội dung không còn tồn tại.');
    }

    $existing = $db->get_row_safe(
        'SELECT * FROM forum_reactions WHERE user_id = ? AND target_type = ? AND target_id = ? LIMIT 1',
        [$userId, $targetType, $targetId]
    );
    $removed = false;
    if ($existing && $existing['reaction_type'] === $reactionType && (string)($existing['emoji_value'] ?? '') === (string)($emojiValue ?? '')) {
        $db->query_safe('DELETE FROM forum_reactions WHERE id = ?', [(int)$existing['id']]);
        $removed = true;
    } elseif ($existing) {
        $db->update_safe('forum_reactions', [
            'reaction_type' => $reactionType,
            'emoji_value' => $emojiValue,
            'updated_at' => $now,
        ], '`id` = ?', [(int)$existing['id']]);
    } else {
        $db->insert_safe('forum_reactions', [
            'user_id' => $userId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'reaction_type' => $reactionType,
            'emoji_value' => $emojiValue,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    if (!$removed && (int)$target['user_id'] !== $userId) {
        $targetLabel = $targetType === 'post' ? 'bài viết' : 'bình luận';
        if ($reactionType === 'like') {
            $notificationTitle = 'Có lượt thích mới';
            $reactionMessage = 'đã thích ' . $targetLabel;
        } elseif ($reactionType === 'dislike') {
            $notificationTitle = 'Có lượt không thích mới';
            $reactionMessage = 'đã không thích ' . $targetLabel;
        } else {
            $notificationTitle = 'Có cảm xúc mới';
            $reactionMessage = 'đã bày tỏ ' . $emojiValue . ' với ' . $targetLabel;
        }

        forum_create_notification(
            $db,
            (int)$target['user_id'],
            'reaction',
            $notificationTitle,
            $actorName . ' ' . $reactionMessage . ' trong “' . forum_excerpt($target['title'], 90) . '”.',
            'post',
            (int)$target['post_id']
        );
    }

    $counts = $db->get_row_safe(
        "SELECT
            SUM(reaction_type = 'like') AS like_count,
            SUM(reaction_type = 'dislike') AS dislike_count,
            SUM(reaction_type = 'emoji') AS emoji_count
         FROM forum_reactions WHERE target_type = ? AND target_id = ?",
        [$targetType, $targetId]
    );
    forum_json_response('success', $removed ? 'Đã gỡ cảm xúc.' : 'Đã lưu cảm xúc.', [
        'active_reaction' => $removed ? null : $reactionType,
        'emoji_value' => $removed ? null : $emojiValue,
        'counts' => [
            'like' => (int)($counts['like_count'] ?? 0),
            'dislike' => (int)($counts['dislike_count'] ?? 0),
            'emoji' => (int)($counts['emoji_count'] ?? 0),
        ],
    ]);
}

if ($action === 'delete_comment') {
    $commentId = max(0, (int)($_POST['comment_id'] ?? 0));
    $comment = $db->get_row_safe('SELECT id, user_id FROM forum_comments WHERE id = ? LIMIT 1', [$commentId]);
    if (!$comment || (!$isAdmin && (int)$comment['user_id'] !== $userId)) {
        forum_json_response('error', 'Bạn không có quyền xóa bình luận này.', [], 403);
    }
    $db->update_safe('forum_comments', ['is_deleted' => 1, 'updated_at' => $now], '`id` = ?', [$commentId]);
    forum_json_response('success', 'Bình luận đã được xóa.');
}

if ($action === 'set_post_status') {
    $postId = max(0, (int)($_POST['post_id'] ?? 0));
    $status = (string)($_POST['status'] ?? '');
    if (!in_array($status, ['published', 'solved'], true)) {
        forum_json_response('error', 'Trạng thái không hợp lệ.');
    }
    $post = $db->get_row_safe('SELECT user_id FROM forum_posts WHERE id = ? LIMIT 1', [$postId]);
    if (!$post || (!$isAdmin && (int)$post['user_id'] !== $userId)) {
        forum_json_response('error', 'Bạn không có quyền cập nhật bài viết này.', [], 403);
    }
    $db->update_safe('forum_posts', ['status' => $status, 'updated_at' => $now], '`id` = ?', [$postId]);
    forum_json_response('success', 'Trạng thái bài viết đã được cập nhật.');
}

if ($action === 'toggle_pin') {
    if (!$isAdmin) {
        forum_json_response('error', 'Chỉ quản trị viên được ghim bài.', [], 403);
    }
    $postId = max(0, (int)($_POST['post_id'] ?? 0));
    $post = $db->get_row_safe('SELECT is_pinned FROM forum_posts WHERE id = ? LIMIT 1', [$postId]);
    if (!$post) {
        forum_json_response('error', 'Bài viết không tồn tại.');
    }
    $isPinned = (int)$post['is_pinned'] === 1 ? 0 : 1;
    $db->update_safe('forum_posts', ['is_pinned' => $isPinned, 'updated_at' => $now], '`id` = ?', [$postId]);
    forum_json_response('success', $isPinned ? 'Đã ghim bài viết.' : 'Đã bỏ ghim bài viết.', ['is_pinned' => $isPinned]);
}

if ($action === 'chat') {
    $message = forum_clean_text($_POST['message'] ?? '');
    if (forum_input_length($message) < 1 || forum_input_length($message) > 5000) {
        forum_json_response('error', 'Tin nhắn cần từ 1 đến 5.000 ký tự.');
    }

    if ($isAdmin) {
        $conversationId = max(0, (int)($_POST['conversation_id'] ?? 0));
        $conversation = $db->get_row_safe('SELECT * FROM forum_conversations WHERE id = ? LIMIT 1', [$conversationId]);
        if (!$conversation) {
            forum_json_response('error', 'Cuộc trò chuyện không tồn tại.');
        }
        $receiverId = (int)$conversation['user_id'];
    } else {
        $conversation = $db->get_row_safe('SELECT * FROM forum_conversations WHERE user_id = ? LIMIT 1', [$userId]);
        if (!$conversation) {
            $admin = forum_find_admin($db);
            if (!$admin) {
                forum_json_response('error', 'Hiện chưa có quản trị viên nhận chat.');
            }
            $db->insert_safe('forum_conversations', [
                'user_id' => $userId,
                'admin_id' => (int)$admin['id'],
                'status' => 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $conversation = [
                'id' => (int)$db->get_id_insert(),
                'user_id' => $userId,
                'admin_id' => (int)$admin['id'],
            ];
        }
        $conversationId = (int)$conversation['id'];
        $receiverId = (int)$conversation['admin_id'];
    }

    $db->insert_safe('forum_chat_messages', [
        'conversation_id' => $conversationId,
        'sender_id' => $userId,
        'receiver_id' => $receiverId,
        'message' => $message,
        'is_read' => 0,
        'created_at' => $now,
    ]);
    $messageId = (int)$db->get_id_insert();
    $db->update_safe('forum_conversations', ['updated_at' => $now, 'status' => 'open'], '`id` = ?', [$conversationId]);
    forum_create_notification(
        $db,
        $receiverId,
        'chat',
        'Tin nhắn hỗ trợ mới',
        $actorName . ': ' . forum_excerpt($message, 120),
        'conversation',
        $conversationId
    );
    forum_json_response('success', 'Tin nhắn đã được gửi.', ['message_id' => $messageId, 'conversation_id' => $conversationId]);
}

if ($action === 'mark_notifications_read') {
    $notificationId = max(0, (int)($_POST['notification_id'] ?? 0));
    if ($notificationId > 0) {
        $db->update_safe('forum_notifications', ['is_read' => 1], '`id` = ? AND `user_id` = ?', [$notificationId, $userId]);
    } else {
        $db->query_safe('UPDATE forum_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }
    forum_json_response('success', 'Đã đánh dấu thông báo là đã đọc.');
}

forum_json_response('error', 'Thao tác không hợp lệ.', [], 400);
