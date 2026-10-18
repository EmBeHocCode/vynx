<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/forum.php';

if (!$user || empty($data_user)) {
    new Redirect('/login');
    exit;
}

$postId = max(0, (int)($_GET['id'] ?? 0));
if ($postId <= 0) {
    http_response_code(404);
    require realpath($_SERVER['DOCUMENT_ROOT']) . '/error-404.html';
    exit;
}

$post = $db->get_row_safe(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            u.username, u.name, u.avatar, u.level,
            (SELECT COUNT(*) FROM forum_comments fc WHERE fc.post_id = p.id AND fc.is_deleted = 0) AS comment_count,
            (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'post' AND fr.target_id = p.id AND fr.reaction_type = 'like') AS like_count,
            (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'post' AND fr.target_id = p.id AND fr.reaction_type = 'dislike') AS dislike_count,
            (SELECT fr.reaction_type FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'post' AND fr.target_id = p.id LIMIT 1) AS current_reaction,
            (SELECT fr.emoji_value FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'post' AND fr.target_id = p.id LIMIT 1) AS current_emoji
     FROM forum_posts p
     JOIN forum_categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.user_id
     WHERE p.id = ? AND p.status IN ('published', 'solved') LIMIT 1",
    [(int)$data_user['id'], (int)$data_user['id'], $postId]
);
if (!$post) {
    http_response_code(404);
    require realpath($_SERVER['DOCUMENT_ROOT']) . '/error-404.html';
    exit;
}

$initialForumNotificationId = (int)($db->get_row_safe(
    "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND related_type = 'post' AND related_id = ? AND type IN ('comment', 'reply', 'reaction') AND is_read = 0",
    [(int)$data_user['id'], $postId]
)['id'] ?? 0);
notification_mark_related_read($db, (int)$data_user['id'], 'post', $postId, ['comment', 'reply', 'reaction']);

$viewRecorded = forum_record_post_view($db, $postId, $data_user);
if ($viewRecorded) {
    $post['view_count'] = (int)$post['view_count'] + 1;
}
$post['author_display'] = forum_display_name($post);
$post['avatar_url'] = user_avatar_url($post);
$post['frame_url'] = user_avatar_frame_url($post);
$post['time_label'] = forum_time_label($post['created_at']);

$comments = $db->get_list_safe(
    "SELECT fc.*, u.username, u.name, u.avatar, u.level,
            (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'comment' AND fr.target_id = fc.id AND fr.reaction_type = 'like') AS like_count,
            (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'comment' AND fr.target_id = fc.id AND fr.reaction_type = 'dislike') AS dislike_count,
            (SELECT fr.reaction_type FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'comment' AND fr.target_id = fc.id LIMIT 1) AS current_reaction,
            (SELECT fr.emoji_value FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'comment' AND fr.target_id = fc.id LIMIT 1) AS current_emoji
     FROM forum_comments fc
     JOIN users u ON u.id = fc.user_id
     WHERE fc.post_id = ?
     ORDER BY fc.created_at ASC",
    [(int)$data_user['id'], (int)$data_user['id'], $postId]
);
$lastCommentId = 0;
foreach ($comments as &$comment) {
    $lastCommentId = max($lastCommentId, (int)$comment['id']);
    $comment['author_display'] = forum_display_name($comment);
    $comment['avatar_url'] = user_avatar_url($comment);
    $comment['frame_url'] = user_avatar_frame_url($comment);
    $comment['time_label'] = forum_time_label($comment['created_at']);
    $comment['can_delete'] = (int)$comment['user_id'] === (int)$data_user['id'] || ($data_user['level'] ?? '') === 'admin';
}
unset($comment);

$sidebar = forum_load_sidebar_data($db, $data_user, (int)($_GET['conversation'] ?? 0));
$forumData = [
    'post' => $post,
    'comments' => forum_build_comment_tree($comments),
    'last_comment_id' => $lastCommentId,
    'sidebar' => $sidebar,
    'current_user' => [
        'id' => (int)$data_user['id'],
        'name' => forum_display_name($data_user),
        'avatar_url' => user_avatar_url($data_user),
        'frame_url' => user_avatar_frame_url($data_user),
        'is_admin' => ($data_user['level'] ?? '') === 'admin',
    ],
    'csrf_token' => generate_csrf_token(),
    'initial_notification_id' => $initialForumNotificationId,
];

$title = $post['title'];
$pageStyles = ['/assets/css/forum.css?v=' . filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/css/forum.css')];
require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/detail.php';
