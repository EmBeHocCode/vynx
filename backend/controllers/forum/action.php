<?php
/*
 * VYNX-FEATURE: FORUM | Diễn đàn, bình luận và phản ứng
 * VYNX-FEATURE: FORUM_CHAT | Hội thoại và thông báo trong forum
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/forum.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/submission_guard.php';

// VYNX-FEATURE: FORUM | Chặn thao tác không đăng nhập/sai CSRF; cờ admin lấy từ tài khoản đã xác thực.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    forum_json_response('error', 'Phương thức không hợp lệ.', [], 405);
}
if (!$user || empty($data_user)) {
    forum_json_response('error', 'Vui lòng đăng nhập để tiếp tục.', ['redirect' => '/login'], 401);
}
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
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

function forum_comment_payload($row, $currentUserId, $isAdmin)
{
    return [
        'id' => (int)$row['id'],
        'post_id' => (int)$row['post_id'],
        'parent_id' => (int)($row['parent_id'] ?? 0),
        'user_id' => (int)$row['user_id'],
        'content' => (string)$row['content'],
        'is_deleted' => (int)$row['is_deleted'],
        'created_at' => (string)$row['created_at'],
        'time_label' => forum_time_label($row['created_at']),
        'author_display' => forum_display_name($row),
        'avatar_url' => user_avatar_url($row),
        'frame_url' => user_avatar_frame_url($row),
        'level' => (string)($row['level'] ?? ''),
        'like_count' => (int)($row['like_count'] ?? 0),
        'dislike_count' => (int)($row['dislike_count'] ?? 0),
        'current_reaction' => $row['current_reaction'] ?? null,
        'can_delete' => (int)$row['user_id'] === (int)$currentUserId || $isAdmin,
        'is_mine' => (int)$row['user_id'] === (int)$currentUserId,
    ];
}

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$userId = (int)$data_user['id'];
$isAdmin = ($data_user['level'] ?? '') === 'admin';
$now = date('Y-m-d H:i:s');
$actorName = forum_display_name($data_user);

if ($action === 'admin_update_post') {
    // VYNX-FEATURE: FORUM | Service kiểm duyệt xác minh admin và các giá trị trạng thái/danh mục trước khi cập nhật.
    require_once $__vynxRoot . '/backend/services/forum_admin.php';
    try {
        forum_admin_update_post($db, $_POST, $isAdmin);
        forum_json_response('success', 'Đã lưu bài viết diễn đàn.');
    } catch (InvalidArgumentException $error) {
        forum_json_response('error', $error->getMessage(), [], 400);
    } catch (Throwable $error) {
        forum_json_response('error', $isAdmin ? 'Không thể lưu bài viết.' : 'Bạn không có quyền quản lý bài viết.', [], $isAdmin ? 500 : 403);
    }
}

/* CHỨC NĂNG: CẬP NHẬT DIỄN ĐÀN VÀ TIN NHẮN MỚI KHÔNG TẢI LẠI TRANG
 * sync nhận các mốc ID cuối mà trình duyệt đã có để chỉ gửi phần tin/bình luận mới.
 * Khách chỉ đọc phòng của mình; admin chọn phòng cần hỗ trợ theo nhánh kiểm quyền phía dưới.
 * Kết quả gom tin chat, bình luận và thông báo cho giao diện, không gọi chatbot trong nhánh này.
 * Tin chat diễn đàn lưu forum_chat_messages, khác chat landing lưu tbl_ticket_replies.
 */
if ($action === 'sync') {
    // VYNX-FEATURE: FORUM_CHAT | Polling theo mốc ID: khách chỉ lấy phòng của mình, admin có thể chọn phòng cần hỗ trợ.
    $lastMessageId = max(0, (int)($_POST['last_message_id'] ?? 0));
    $requestedConversationId = max(0, (int)($_POST['conversation_id'] ?? 0));
    $requestedPostId = max(0, (int)($_POST['post_id'] ?? 0));
    $lastCommentId = max(0, (int)($_POST['last_comment_id'] ?? 0));
    $conversation = false;

    if ($isAdmin && $requestedConversationId > 0) {
        $conversation = $db->get_row_safe(
            'SELECT * FROM forum_conversations WHERE id = ? LIMIT 1',
            [$requestedConversationId]
        );
    } elseif (!$isAdmin) {
        $conversation = $db->get_row_safe(
            'SELECT * FROM forum_conversations WHERE user_id = ? LIMIT 1',
            [$userId]
        );
    }

    $messages = [];
    $incomingNotificationId = 0;
    if ($conversation) {
        $conversationId = (int)$conversation['id'];
        $authorized = $isAdmin || (int)$conversation['user_id'] === $userId;
        if ($authorized) {
            $incomingNotificationId = (int)($db->get_row_safe(
                "SELECT MAX(id) AS id FROM forum_notifications
                 WHERE user_id = ? AND type = 'chat' AND related_type = 'conversation' AND related_id = ? AND is_read = 0",
                [$userId, $conversationId]
            )['id'] ?? 0);
            $messageRows = $db->get_list_safe(
                "SELECT m.*, u.username, u.name, u.level
                 FROM forum_chat_messages m
                 JOIN users u ON u.id = m.sender_id
                 WHERE m.conversation_id = ? AND m.id > ?
                 ORDER BY m.id ASC LIMIT 100",
                [$conversationId, $lastMessageId]
            );
            foreach ($messageRows as $messageRow) {
                $messages[] = [
                    'id' => (int)$messageRow['id'],
                    'sender_id' => (int)$messageRow['sender_id'],
                    'sender_name' => forum_display_name($messageRow),
                    'message' => (string)$messageRow['message'],
                    'is_mine' => (int)$messageRow['sender_id'] === $userId,
                    'created_at' => (string)$messageRow['created_at'],
                    'created_label' => forum_time_label($messageRow['created_at']),
                ];
            }
            $db->query_safe(
                'UPDATE forum_chat_messages SET is_read = 1 WHERE conversation_id = ? AND receiver_id = ? AND is_read = 0',
                [$conversationId, $userId]
            );
            notification_mark_related_read($db, $userId, 'conversation', $conversationId, ['chat']);
        }
    }

    $conversations = [];
    if ($isAdmin) {
        $conversationRows = $db->get_list_safe(
            "SELECT c.id, c.user_id, u.username, u.name,
                    (SELECT COUNT(*) FROM forum_chat_messages m WHERE m.conversation_id = c.id AND m.receiver_id = ? AND m.is_read = 0) AS unread_count
             FROM forum_conversations c
             JOIN users u ON u.id = c.user_id
             ORDER BY c.updated_at DESC LIMIT 12",
            [$userId]
        );
        foreach ($conversationRows as $conversationRow) {
            $conversations[] = [
                'id' => (int)$conversationRow['id'],
                'name' => forum_display_name($conversationRow),
                'unread_count' => (int)$conversationRow['unread_count'],
                'is_active' => (int)($conversation['id'] ?? 0) === (int)$conversationRow['id'],
            ];
        }
    }

    $newComments = [];
    // VYNX-FEATURE: FORUM | Chỉ đồng bộ bình luận của bài published/solved; trả cả cờ xóa để UI xử lý nội dung đã gỡ.
    $commentCount = null;
    $incomingPostNotificationId = 0;
    if ($requestedPostId > 0) {
        $post = $db->get_row_safe(
            "SELECT id FROM forum_posts WHERE id = ? AND status IN ('published', 'solved') LIMIT 1",
            [$requestedPostId]
        );
        if ($post) {
            $commentRows = $db->get_list_safe(
                "SELECT fc.*, u.username, u.name, u.avatar, u.level,
                        (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'comment' AND fr.target_id = fc.id AND fr.reaction_type = 'like') AS like_count,
                        (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'comment' AND fr.target_id = fc.id AND fr.reaction_type = 'dislike') AS dislike_count,
                        (SELECT fr.reaction_type FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'comment' AND fr.target_id = fc.id LIMIT 1) AS current_reaction
                 FROM forum_comments fc
                 JOIN users u ON u.id = fc.user_id
                 WHERE fc.post_id = ? AND fc.id > ?
                 ORDER BY fc.id ASC LIMIT 100",
                [$userId, $requestedPostId, $lastCommentId]
            );
            foreach ($commentRows as $commentRow) {
                $newComments[] = forum_comment_payload($commentRow, $userId, $isAdmin);
            }
            $commentCount = (int)($db->get_row_safe(
                'SELECT COUNT(*) AS total FROM forum_comments WHERE post_id = ? AND is_deleted = 0',
                [$requestedPostId]
            )['total'] ?? 0);
            $incomingPostNotificationId = (int)($db->get_row_safe(
                "SELECT MAX(id) AS id FROM forum_notifications
                 WHERE user_id = ? AND related_type = 'post' AND related_id = ? AND type IN ('comment', 'reply') AND is_read = 0",
                [$userId, $requestedPostId]
            )['id'] ?? 0);
            notification_mark_related_read($db, $userId, 'post', $requestedPostId, ['comment', 'reply']);
        }
    }

    $inbox = notification_load_inbox($db, $userId, $isAdmin, 8);
    forum_json_response('success', 'Đã đồng bộ diễn đàn.', [
        'notifications' => $inbox['items'],
        'notification_counts' => $inbox['counts'],
        'conversation_id' => (int)($conversation['id'] ?? 0),
        'incoming_notification_id' => $incomingNotificationId,
        'messages' => $messages,
        'conversations' => $conversations,
        'comments' => $newComments,
        'comment_count' => $commentCount,
        'incoming_post_notification_id' => $incomingPostNotificationId,
    ]);
}

/* VYNX-FEATURE: FORUM
 * Nhánh tạo bài viết; quyền đăng nhập và CSRF được kiểm tra ở đầu endpoint.
 */
/* CHỨC NĂNG: ĐĂNG BÀI DIỄN ĐÀN
 * Nhận tiêu đề/nội dung/danh mục, bỏ thẻ HTML rồi kiểm độ dài và danh mục còn hoạt động.
 * Chống gửi trùng theo người đăng, lưu forum_posts, trả post_id và đường dẫn bài để UI điều hướng.
 * user_id lấy từ phiên; cờ ghim chỉ được bật khi tài khoản đang thao tác thật sự là admin.
 */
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

    if (submission_guard_is_duplicate('forum:create_post:' . $userId, [
        'title' => $title,
        'content' => $content,
        'category_id' => $categoryId,
        'is_pinned' => ($isAdmin && (int)($_POST['is_pinned'] ?? 0) === 1) ? 1 : 0,
    ])) {
        forum_json_response('error', 'Nội dung này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.', [], 409);
    }

    $created = $db->insert_safe('forum_posts', [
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
    if (!$created) forum_json_response('error', 'Không thể đăng bài viết.', [], 500);
    $postId = (int)$db->get_id_insert();
    forum_json_response('success', 'Bài viết đã được đăng.', ['post_id' => $postId, 'redirect' => '/forum/post/' . $postId]);
}

/* VYNX-FEATURE: FORUM
 * Nhánh bình luận/trả lời: đối chiếu bài và bình luận cha, hạn chế gửi trùng.
 */
/* CHỨC NĂNG: BÌNH LUẬN VÀ TRẢ LỜI BÌNH LUẬN
 * comment tạo phản hồi trực tiếp vào bài; reply còn có parent_id trỏ tới bình luận cha.
 * Phải tìm được bài công khai và bình luận cha còn tồn tại trong chính bài đó, không ghép chéo hai bài.
 * Lưu forum_comments rồi gửi thông báo cho chủ bài/chủ bình luận, bỏ chính người đang gửi.
 * Trả comment_id để giao diện nhận diện bình luận vừa tạo; không tự tạo ticket hỗ trợ ở đây.
 */
if ($action === 'comment' || $action === 'reply') {
    $postId = max(0, (int)($_POST['post_id'] ?? 0));
    // [Bình luận gốc hay trả lời] parentId=0 tạo nhánh gốc, reply phải tìm bình luận cha trong đúng postId.
    // Ràng buộc post_id ở truy vấn cha dưới đây tránh nối phản hồi vào bình luận của bài khác.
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

    if (submission_guard_is_duplicate('forum:' . $action . ':' . $userId . ':' . $postId . ':' . $parentId, [
        'content' => $content,
    ])) {
        forum_json_response('error', 'Nội dung này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.', [], 409);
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
    // VYNX-FEATURE: NOTIFICATIONS | Gom người nhận theo ID để chủ bài và chủ bình luận không nhận trùng cùng lần phản hồi.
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
    // VYNX-FEATURE: FORUM | Giới hạn loại đích/cảm xúc và chỉ cho tương tác nội dung còn công khai.
    // Chọn lại cùng cảm xúc là gỡ; chọn khác là đổi; sau đó trả tổng để UI không tự suy số lượt.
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
    // [Bấm lại cùng phản ứng] Cùng loại/giá trị thì gỡ, khác thì đổi, chưa có thì thêm mới.
    // Tính số lượt sau xử lý tại server để UI không tự cộng sai khi tải lại hoặc hai tab cùng tương tác.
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
    // VYNX-FEATURE: FORUM | Chỉ tác giả hoặc admin được xóa mềm; giữ bản ghi để không phá cây trả lời.
    $commentId = max(0, (int)($_POST['comment_id'] ?? 0));
    $comment = $db->get_row_safe('SELECT id, user_id FROM forum_comments WHERE id = ? LIMIT 1', [$commentId]);
    if (!$comment || (!$isAdmin && (int)$comment['user_id'] !== $userId)) {
        forum_json_response('error', 'Bạn không có quyền xóa bình luận này.', [], 403);
    }
    $db->update_safe('forum_comments', ['is_deleted' => 1, 'updated_at' => $now], '`id` = ?', [$commentId]);
    forum_json_response('success', 'Bình luận đã được xóa.');
}

if ($action === 'set_post_status') {
    // VYNX-FEATURE: FORUM | Chủ bài chỉ đổi published/solved và không được tự khôi phục bài đã bị ẩn.
    $postId = max(0, (int)($_POST['post_id'] ?? 0));
    $status = (string)($_POST['status'] ?? '');
    if (!in_array($status, ['published', 'solved'], true)) {
        forum_json_response('error', 'Trạng thái không hợp lệ.');
    }
    $post = $db->get_row_safe('SELECT user_id, status FROM forum_posts WHERE id = ? LIMIT 1', [$postId]);
    if (!$post || (!$isAdmin && ((int)$post['user_id'] !== $userId || $post['status'] === 'hidden'))) {
        forum_json_response('error', 'Bạn không có quyền cập nhật bài viết này.', [], 403);
    }
    $db->update_safe('forum_posts', ['status' => $status, 'updated_at' => $now], '`id` = ?', [$postId]);
    forum_json_response('success', 'Trạng thái bài viết đã được cập nhật.');
}

if ($action === 'toggle_pin') {
    // VYNX-FEATURE: FORUM | Ghim/bỏ ghim là thao tác admin, không phải quyền mặc định của tác giả.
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

/* VYNX-FEATURE: FORUM_CHAT
 * Hội thoại riêng trong forum, khác ticket, landing chat và phòng AI quản trị.
 */
if ($action === 'chat') {
    $message = forum_clean_text($_POST['message'] ?? '');
    if (forum_input_length($message) < 1 || forum_input_length($message) > 5000) {
        forum_json_response('error', 'Tin nhắn cần từ 1 đến 5.000 ký tự.');
    }

    if ($isAdmin) {
        $conversationId = max(0, (int)($_POST['conversation_id'] ?? 0));
        // VYNX-FEATURE: FORUM_CHAT | Admin chọn phòng có sẵn; khách dùng phòng gắn user_id và được tạo nếu chưa có.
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

    if (submission_guard_is_duplicate('forum:chat:' . $userId . ':' . $conversationId, [
        'message' => $message,
    ])) {
        forum_json_response('error', 'Tin nhắn này vừa được gửi. Vui lòng chờ vài giây trước khi gửi lại.', [], 409);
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
    forum_json_response('success', 'Tin nhắn đã được gửi.', [
        'message_id' => $messageId,
        'conversation_id' => $conversationId,
        'message' => [
            'id' => $messageId,
            'sender_id' => $userId,
            'sender_name' => $actorName,
            'message' => $message,
            'is_mine' => true,
            'created_at' => $now,
            'created_label' => forum_time_label($now),
        ],
    ]);
}

if ($action === 'mark_notifications_read') {
    // VYNX-FEATURE: NOTIFICATIONS | ID dương đánh dấu một mục, ID bằng 0 đánh dấu tất cả nhưng luôn giới hạn user_id.
    $notificationId = max(0, (int)($_POST['notification_id'] ?? 0));
    if ($notificationId > 0) {
        $db->update_safe('forum_notifications', ['is_read' => 1], '`id` = ? AND `user_id` = ?', [$notificationId, $userId]);
    } else {
        $db->query_safe('UPDATE forum_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }
    forum_json_response('success', 'Đã đánh dấu thông báo là đã đọc.');
}

forum_json_response('error', 'Thao tác không hợp lệ.', [], 400);
