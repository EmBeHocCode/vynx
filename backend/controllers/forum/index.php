<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/backend/services/forum.php';
require_once $__vynxRoot . '/backend/services/search_filters.php';

if (!$user || empty($data_user)) {
    new Redirect('/login');
    exit;
}

$requestedConversationId = max(0, (int)($_GET['conversation'] ?? 0));
$initialForumNotificationId = 0;
if ($requestedConversationId > 0) {
    $initialForumNotificationId = (int)($db->get_row_safe(
        "SELECT MAX(id) AS id FROM forum_notifications WHERE user_id = ? AND type = 'chat' AND related_type = 'conversation' AND related_id = ? AND is_read = 0",
        [(int)$data_user['id'], $requestedConversationId]
    )['id'] ?? 0);
    notification_mark_related_read($db, (int)$data_user['id'], 'conversation', $requestedConversationId, ['chat']);
}

$search = vynx_search_input($_GET, 'q');
$categoryInput = vynx_search_input($_GET, 'category');
$categoryId = ctype_digit($categoryInput) ? max(0, (int)$categoryInput) : 0;
$filter = vynx_search_input($_GET, 'filter');
$allowedFilters = ['all', 'pinned', 'unanswered', 'solved'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$where = ["p.status IN ('published', 'solved')"];
$whereParams = [];
vynx_search_text_filter($where, $whereParams, ['p.title', 'p.content', 'u.username', 'u.name', 'c.name', 'CAST(p.id AS CHAR)'], $search);
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $whereParams[] = $categoryId;
}
if ($filter === 'pinned') {
    $where[] = 'p.is_pinned = 1';
} elseif ($filter === 'unanswered') {
    $where[] = 'NOT EXISTS (SELECT 1 FROM forum_comments fc WHERE fc.post_id = p.id AND fc.is_deleted = 0)';
} elseif ($filter === 'solved') {
    $where[] = "p.status = 'solved'";
}
$whereSql = implode(' AND ', $where);
$totalRow = $db->get_row_safe("SELECT COUNT(*) AS total FROM forum_posts p JOIN users u ON u.id=p.user_id JOIN forum_categories c ON c.id=p.category_id WHERE $whereSql", $whereParams);
$totalPosts = (int)($totalRow['total'] ?? 0);
$paging = vynx_search_paging($_GET, $totalPosts, [10], 10);
$page = $paging['page'];
$limit = $paging['limit'];
$offset = $paging['offset'];
$totalPages = max(1, (int)ceil($totalPosts / $limit));

$postSql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                   u.username, u.name, u.avatar, u.level,
                   (SELECT COUNT(*) FROM forum_comments fc WHERE fc.post_id = p.id AND fc.is_deleted = 0) AS comment_count,
                   (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'post' AND fr.target_id = p.id AND fr.reaction_type = 'like') AS like_count,
                   (SELECT COUNT(*) FROM forum_reactions fr WHERE fr.target_type = 'post' AND fr.target_id = p.id AND fr.reaction_type = 'dislike') AS dislike_count,
                   (SELECT fr.reaction_type FROM forum_reactions fr WHERE fr.user_id = ? AND fr.target_type = 'post' AND fr.target_id = p.id LIMIT 1) AS current_reaction
            FROM forum_posts p
            JOIN forum_categories c ON c.id = p.category_id
            JOIN users u ON u.id = p.user_id
            WHERE $whereSql
            ORDER BY p.is_pinned DESC, p.updated_at DESC
            LIMIT $offset, $limit";
$posts = $db->get_list_safe($postSql, array_merge([(int)$data_user['id']], $whereParams));
foreach ($posts as &$post) {
    $post['author_display'] = forum_display_name($post);
    $post['avatar_url'] = user_avatar_url($post);
    $post['frame_url'] = user_avatar_frame_url($post);
    $post['excerpt'] = forum_excerpt($post['content']);
    $post['time_label'] = forum_time_label($post['created_at']);
}
unset($post);

$categories = $db->get_list_safe(
    "SELECT c.*,
            (SELECT COUNT(*) FROM forum_posts p WHERE p.category_id = c.id AND p.status IN ('published', 'solved')) AS post_count
     FROM forum_categories c WHERE c.is_active = 1 ORDER BY c.sort_order ASC, c.name ASC"
);
$stats = $db->get_row_safe(
    "SELECT
        (SELECT COUNT(*) FROM forum_posts WHERE status IN ('published', 'solved')) AS total_posts,
        (SELECT COUNT(*) FROM forum_posts WHERE status = 'solved') AS solved_posts,
        (SELECT COUNT(*) FROM users WHERE banned = 0 AND last_activity_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)) AS online_users"
);
$sidebar = forum_load_sidebar_data($db, $data_user, $requestedConversationId);

$forumData = [
    'posts' => $posts,
    'categories' => $categories,
    'stats' => $stats ?: ['total_posts' => 0, 'solved_posts' => 0, 'online_users' => 0],
    'sidebar' => $sidebar,
    'pagination' => [
        'page' => $page,
        'total_pages' => $totalPages,
        'total' => $totalPosts,
        'limit' => $limit,
    ],
    'filters' => [
        'q' => $search,
        'category' => $categoryId,
        'filter' => $filter,
    ],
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

$title = 'Diễn đàn cộng đồng';
$pageStyles = ['/assets/css/forum.css?v=' . filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/css/forum.css')];
require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/index.php';
