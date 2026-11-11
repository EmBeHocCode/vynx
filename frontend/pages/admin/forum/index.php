<?php
// VYNX-FEATURE: FORUM | Trang quản trị liệt kê/sửa bài từ DB, tách composer và bộ lọc; thao tác ghi gửi controller forum/action qua JS.
$title = 'Bài viết diễn đàn';
require_once dirname(__DIR__, 3) . '/layouts/admin/header.php';
require_once dirname(__DIR__, 3) . '/layouts/admin/sidebar.php';
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$statuses = ['published' => 'Đang hiển thị', 'solved' => 'Đã giải quyết', 'hidden' => 'Đã ẩn'];
$query = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$status = is_string($_GET['status'] ?? null) && isset($statuses[$_GET['status']]) ? $_GET['status'] : '';
$page = max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1);
$editId = max(0, filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0);
$isComposer = $editId > 0 || ($_GET['mode'] ?? '') === 'add';
$categories = $db->get_list_safe('SELECT `id`, `name` FROM `forum_categories` WHERE `is_active` = 1 ORDER BY `id`');
$post = $editId ? $db->get_row_safe('SELECT * FROM `forum_posts` WHERE `id` = ? LIMIT 1', [$editId]) : null;
$where = ['1=1']; $params = [];
if ($query !== '') { $where[] = '(p.title LIKE ? OR u.username LIKE ?)'; array_push($params, '%' . $query . '%', '%' . $query . '%'); }
if ($status !== '') { $where[] = 'p.status = ?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);
// VYNX-FEATURE: SEARCH_FILTERS | Đếm cùng điều kiện rồi chặn page trước offset; giá trị tìm kiếm/status bind, trạng thái giới hạn allowlist.
$count = $db->get_row_safe('SELECT COUNT(*) AS total FROM forum_posts p JOIN users u ON u.id = p.user_id WHERE ' . $whereSql, $params);
$total = (int)($count['total'] ?? 0);
$page = min($page, max(1, (int)ceil($total / 25)));
$offset = ($page - 1) * 25;
$posts = $db->get_list_safe('SELECT p.*, u.username, c.name AS category_name FROM forum_posts p JOIN users u ON u.id = p.user_id JOIN forum_categories c ON c.id = p.category_id WHERE ' . $whereSql . ' ORDER BY p.is_pinned DESC, p.updated_at DESC, p.id DESC LIMIT 25 OFFSET ' . $offset, $params);
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 my-4">
            <h1 class="fs-4 mb-0">Bài viết diễn đàn</h1>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="/forum"><i class="ri-discuss-line" aria-hidden="true"></i> Diễn đàn</a>
                <a class="btn btn-primary" href="/cpanel/blog/add"><i class="ri-add-line" aria-hidden="true"></i> Viết bài mới</a>
            </div>
        </div>
        <?php if ($isComposer): ?>
        <?php if ($editId && !$post): ?>
            <div class="alert alert-warning" role="alert">Bài viết không tồn tại.</div>
        <?php else: ?>
            <form class="mb-4" data-admin-forum-form data-api="<?= $escape(vynx_url('/model/forum/action')) ?>" data-list-url="<?= $escape(vynx_url('/cpanel/forum/posts')) ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $editId ? 'admin_update_post' : 'create_post' ?>">
                <?php if ($editId): ?><input type="hidden" name="post_id" value="<?= $editId ?>"><?php endif; ?>
                <h2 class="fs-5 mb-3"><?= $editId ? 'Sửa bài #' . $editId : 'Viết bài mới' ?></h2>
                <div class="mb-3"><label class="form-label" for="forum-title">Tiêu đề</label><input class="form-control" id="forum-title" name="title" minlength="5" maxlength="180" value="<?= $escape($post['title'] ?? '') ?>" required></div>
                <div class="mb-3"><label class="form-label" for="forum-content">Nội dung</label><textarea class="form-control" id="forum-content" name="content" rows="10" minlength="10" maxlength="10000" required><?= $escape($post['content'] ?? '') ?></textarea></div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="form-label" for="forum-category">Danh mục</label><select class="form-select" id="forum-category" name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($post['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= $escape($category['name']) ?></option><?php endforeach; ?></select></div>
                    <?php if ($editId): ?><div class="col-md-6"><label class="form-label" for="forum-status">Trạng thái</label><select class="form-select" id="forum-status" name="status"><?php foreach ($statuses as $value => $label): ?><option value="<?= $value ?>" <?= $post['status'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div><?php endif; ?>
                </div>
                <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_pinned" value="1" <?= !empty($post['is_pinned']) ? 'checked' : '' ?>><span class="form-check-label">Ghim bài viết</span></label>
                <div class="alert alert-danger d-none" data-forum-error role="alert"></div>
                <div class="d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="ri-save-line" aria-hidden="true"></i> <?= $editId ? 'Lưu thay đổi' : 'Đăng bài' ?></button><a class="btn btn-outline-secondary" href="/cpanel/forum/posts">Hủy</a></div>
            </form>
        <?php endif; ?>
        <?php endif; ?>
        <form class="row g-2 mb-3" method="get" action="/cpanel/forum/posts">
            <div class="col-md-6"><input class="form-control" name="q" value="<?= $escape($query) ?>" placeholder="Tiêu đề hoặc tác giả" aria-label="Tìm bài viết"></div>
            <div class="col-md-4"><select class="form-select" name="status" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option><?php foreach ($statuses as $value => $label): ?><option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit" aria-label="Lọc bài viết" title="Lọc bài viết"><i class="ri-filter-line" aria-hidden="true"></i></button><a class="btn btn-outline-secondary" href="/cpanel/forum/posts" aria-label="Xóa bộ lọc" title="Xóa bộ lọc"><i class="ri-filter-off-line" aria-hidden="true"></i></a></div>
        </form>
        <div class="table-responsive">
            <table class="table align-middle"><thead><tr><th scope="col">Bài viết</th><th scope="col">Tác giả</th><th scope="col">Danh mục</th><th scope="col">Trạng thái</th><th scope="col">Cập nhật</th><th scope="col">Thao tác</th></tr></thead><tbody>
                <?php if (!$posts): ?><tr><td colspan="6" class="text-center py-4 text-muted">Không có bài viết phù hợp.</td></tr><?php endif; ?>
                <?php foreach ($posts as $row): ?><tr>
                    <td><span class="text-muted">#<?= (int)$row['id'] ?></span> <?= $escape($row['title']) ?><?php if ($row['is_pinned']): ?> <i class="ri-pushpin-line" aria-label="Đã ghim" title="Đã ghim"></i><?php endif; ?></td>
                    <td><?= $escape($row['username']) ?></td><td><?= $escape($row['category_name']) ?></td><td><?= $escape($statuses[$row['status']] ?? $row['status']) ?></td><td class="text-nowrap"><?= $escape($row['updated_at']) ?></td>
                    <td><div class="d-flex gap-1"><a class="btn btn-sm btn-outline-primary" href="/cpanel/forum/posts?id=<?= (int)$row['id'] ?>" title="Sửa bài viết" aria-label="Sửa bài viết"><i class="ri-edit-line" aria-hidden="true"></i></a><?php if ($row['status'] !== 'hidden'): ?><a class="btn btn-sm btn-outline-secondary" href="/forum/post/<?= (int)$row['id'] ?>" title="Xem bài viết" aria-label="Xem bài viết"><i class="ri-external-link-line" aria-hidden="true"></i></a><?php endif; ?></div></td>
                </tr><?php endforeach; ?>
            </tbody></table>
        </div>
        <?= pagination('/cpanel/forum/posts?' . http_build_query(['q' => $query, 'status' => $status]), $offset, $total, 25) ?>
    </div>
</div>
<?php require_once dirname(__DIR__, 3) . '/layouts/admin/footer.php'; ?>
<script src="<?= $escape(vynx_url('/assets/js/admin-forum.js')) ?>?v=<?= filemtime(dirname(__DIR__, 3) . '/public/assets/js/admin-forum.js') ?>"></script>
