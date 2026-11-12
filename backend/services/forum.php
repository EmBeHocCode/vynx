<?php
/*
 * VYNX-FEATURE: FORUM_CHAT | Hội thoại và thông báo trong forum
 */

function forum_json_response($status, $message, $data = [], $httpCode = 200)
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'status' => $status,
        'msg' => $message,
    ], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function forum_display_name($row)
{
    $name = trim((string)($row['name'] ?? ''));
    return $name !== '' ? $name : (string)($row['username'] ?? 'Thành viên Vynx');
}

function forum_time_label($dateTime)
{
    $timestamp = strtotime((string)$dateTime);
    return $timestamp ? timeAgo($timestamp) : '';
}

function forum_excerpt($content, $length = 220)
{
    // VYNX-FEATURE: FORUM | Tạo đoạn trích văn bản thuần cho danh sách/thông báo; đây không phải bộ render HTML bài viết.
    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$content)));
    if (function_exists('mb_strlen') && mb_strlen($plain, 'UTF-8') > $length) {
        return mb_substr($plain, 0, $length, 'UTF-8') . '…';
    }
    if (strlen($plain) > $length) {
        return substr($plain, 0, $length) . '…';
    }
    return $plain;
}

function forum_create_notification($db, $userId, $type, $title, $message, $relatedType = null, $relatedId = null)
{
    // VYNX-FEATURE: NOTIFICATIONS | Sự kiện forum dùng chung bảng forum_notifications với chuông Console và ticket.
    if ((int)$userId <= 0) {
        return false;
    }

    return $db->insert_safe('forum_notifications', [
        'user_id' => (int)$userId,
        'type' => $type,
        'title' => $title,
        'message' => $message,
        'related_type' => $relatedType,
        'related_id' => $relatedId,
        'is_read' => 0,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
}

function forum_find_admin($db)
{
    // VYNX-FEATURE: FORUM_CHAT | Chọn admin chưa khóa có ID nhỏ nhất, không dùng lịch ca trực của landing chat để phân công.
    return $db->get_row_safe(
        "SELECT `id`, `username`, `name`, `avatar`, `level` FROM `users` WHERE `level` = ? AND `banned` = 0 ORDER BY `id` ASC LIMIT 1",
        ['admin']
    );
}

function forum_guest_view_key()
{
    // VYNX-FEATURE: FORUM | Cookie định danh lượt xem ẩn danh được hash trước lưu; không phải token đăng nhập hay quyền đọc chat.
    $cookieName = 'vynx_forum_viewer';
    $token = trim((string)($_COOKIE[$cookieName] ?? ''));
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        try {
            $token = bin2hex(random_bytes(32));
        } catch (Throwable $error) {
            $token = hash('sha256', uniqid('', true) . microtime(true));
        }

        setcookie($cookieName, $token, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$cookieName] = $token;
    }

    return hash('sha256', $token);
}

function forum_record_post_view($db, $postId, $currentUser = null)
{
    // VYNX-FEATURE: FORUM | INSERT IGNORE dựa vào unique post/user hoặc post/guest trong migration 20260913 để chặn lượt trùng.
    // query_safe trả affected_rows > 0 nên chỉ tăng view_count khi có hàng mới; cần schema thực tế đã áp dụng migration đó.
    $postId = max(0, (int)$postId);
    if ($postId <= 0) {
        return false;
    }

    $userId = (int)($currentUser['id'] ?? 0);
    if ($userId > 0) {
        $inserted = $db->query_safe(
            'INSERT IGNORE INTO forum_post_views (post_id, user_id, guest_key, created_at) VALUES (?, ?, NULL, ?)',
            [$postId, $userId, date('Y-m-d H:i:s')]
        );
    } else {
        $inserted = $db->query_safe(
            'INSERT IGNORE INTO forum_post_views (post_id, user_id, guest_key, created_at) VALUES (?, NULL, ?, ?)',
            [$postId, forum_guest_view_key(), date('Y-m-d H:i:s')]
        );
    }

    // [Đếm lượt xem duy nhất] INSERT IGNORE chỉ trả có thay đổi khi chưa có cặp bài/người xem đó.
    // Tải lại cùng bài không tăng số lượt vì không thêm hàng mới; số views không phải số request HTTP.
    if ($inserted) {
        $db->query_safe('UPDATE forum_posts SET view_count = view_count + 1 WHERE id = ?', [$postId]);
    }

    return (bool)$inserted;
}

/* VYNX-FEATURE: FORUM_CHAT
 * Nạp sidebar/thông báo/hội thoại theo người xem, đối chiếu quyền tham gia trước hiển thị chat.
 */
function forum_load_sidebar_data($db, $currentUser, $requestedConversationId = 0)
{
    $userId = (int)$currentUser['id'];
    $isAdmin = ($currentUser['level'] ?? '') === 'admin';
    $onlineUsers = $db->get_list_safe(
        "SELECT `id`, `username`, `name`, `avatar`, `level`, `last_activity_at`
         FROM `users`
         WHERE `banned` = 0 AND `last_activity_at` >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
         ORDER BY `last_activity_at` DESC
         LIMIT 12"
    );
    $notifications = $db->get_list_safe(
        "SELECT * FROM `forum_notifications` WHERE `user_id` = ? ORDER BY `created_at` DESC LIMIT 8",
        [$userId]
    );
    $unreadNotifications = (int)($db->get_row_safe(
        "SELECT COUNT(*) AS `total` FROM `forum_notifications` WHERE `user_id` = ? AND `is_read` = 0",
        [$userId]
    )['total'] ?? 0);

    $conversation = false;
    $conversationList = [];
    if ($isAdmin) {
        // VYNX-FEATURE: FORUM_CHAT | Admin xem danh sách 12 phòng; khách chỉ truy vấn phòng có user_id của mình.
        $conversationList = $db->get_list_safe(
            "SELECT c.*, u.username, u.name, u.avatar,
                    (SELECT COUNT(*) FROM forum_chat_messages m WHERE m.conversation_id = c.id AND m.receiver_id = ? AND m.is_read = 0) AS unread_count
             FROM forum_conversations c
             JOIN users u ON u.id = c.user_id
             ORDER BY c.updated_at DESC LIMIT 12",
            [$userId]
        );
        if ($requestedConversationId > 0) {
            $conversation = $db->get_row_safe(
                "SELECT c.*, u.username, u.name, u.avatar FROM forum_conversations c JOIN users u ON u.id = c.user_id WHERE c.id = ? LIMIT 1",
                [$requestedConversationId]
            );
        } elseif (!empty($conversationList)) {
            $conversation = $conversationList[0];
        }
    } else {
        $conversation = $db->get_row_safe(
            "SELECT c.*, a.username, a.name, a.avatar FROM forum_conversations c JOIN users a ON a.id = c.admin_id WHERE c.user_id = ? LIMIT 1",
            [$userId]
        );
    }

    $messages = [];
    if ($conversation) {
        $conversationId = (int)$conversation['id'];
        $authorized = $isAdmin || (int)$conversation['user_id'] === $userId;
        if ($authorized) {
            $messages = $db->get_list_safe(
                // VYNX-FEATURE: FORUM_CHAT | Lần render đầu lấy 100 tin theo thời gian tăng; đây không phải 100 tin gần nhất.
                "SELECT m.*, u.username, u.name, u.avatar, u.level
                 FROM forum_chat_messages m
                 JOIN users u ON u.id = m.sender_id
                 WHERE m.conversation_id = ?
                 ORDER BY m.created_at ASC LIMIT 100",
                [$conversationId]
            );
            $db->query_safe(
                "UPDATE forum_chat_messages SET is_read = 1 WHERE conversation_id = ? AND receiver_id = ? AND is_read = 0",
                [$conversationId, $userId]
            );
        }
    }

    return [
        'online_users' => $onlineUsers,
        'notifications' => $notifications,
        'unread_notifications' => $unreadNotifications,
        'conversation' => $conversation,
        'conversations' => $conversationList,
        'messages' => $messages,
        'is_admin' => $isAdmin,
    ];
}

function forum_build_comment_tree($comments)
{
    // VYNX-FEATURE: FORUM | Lập map ID rồi nối node bằng tham chiếu; thiếu cha thì đưa về gốc để không mất bình luận.
    $nodes = [];
    foreach ($comments as $comment) {
        $comment['replies'] = [];
        // [Dựng cây bình luận] Map theo ID để tìm cha trực tiếp, không phải quét lại toàn mảng cho từng phản hồi.
        // Mỗi node có replies riêng; bước sau mới nối con vào cha, thiếu cha thì giữ ở gốc để không mất nội dung.
        $nodes[(int)$comment['id']] = $comment;
    }

    $tree = [];
    foreach ($nodes as $id => &$node) {
        $parentId = (int)($node['parent_id'] ?? 0);
        if ($parentId > 0 && isset($nodes[$parentId])) {
            $nodes[$parentId]['replies'][] = &$node;
        } else {
            $tree[] = &$node;
        }
    }
    unset($node);

    return $tree;
}
