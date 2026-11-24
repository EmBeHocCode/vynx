<?php
// VYNX-FEATURE: FORUM | Render danh sách/lọc/composer từ payload controller; ghi bài, cảm xúc và chat gửi forum/action bằng JS riêng.
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/app/header.php';
$posts = $forumData['posts'];
$filters = $forumData['filters'];
$pagination = $forumData['pagination'];
// VYNX-FEATURE: SEARCH_FILTERS | Giữ bộ lọc khi phân trang; text/avatar/link render từ dữ liệu đã chuẩn hóa và escape, không gọi model AI tại đây.
?>
<div class="pc-container">
    <div class="pc-content forum-page" data-forum-root data-user-id="<?= (int)$forumData['current_user']['id'] ?>" data-initial-notification-id="<?= (int)($forumData['initial_notification_id'] ?? 0) ?>" data-csrf="<?= htmlspecialchars($forumData['csrf_token'], ENT_QUOTES, 'UTF-8') ?>" data-api="/model/forum/action">
        <main class="forum-shell">
            <div class="forum-main-column">
                <section class="forum-board-header">
                    <div class="forum-board-title">
                        <div>
                            <span class="forum-kicker"><i class="ri-discuss-line" aria-hidden="true"></i> Cộng đồng hỗ trợ</span>
                            <h1>Diễn đàn Vynx</h1>
                            <p>Hỏi đáp và chia sẻ kinh nghiệm thực tế về Cloud VPS, Hosting, thanh toán và vận hành.</p>
                        </div>
                        <button class="forum-button forum-button-primary" type="button" data-forum-composer-toggle>
                            <i class="ri-add-line" aria-hidden="true"></i> Đăng bài
                        </button>
                    </div>
                    <div class="forum-stats" aria-label="Thống kê diễn đàn">
                        <span><i class="ri-article-line" aria-hidden="true"></i><b><?= (int)$forumData['stats']['total_posts'] ?></b> bài viết</span>
                        <span><i class="ri-checkbox-circle-line" aria-hidden="true"></i><b><?= (int)$forumData['stats']['solved_posts'] ?></b> đã giải quyết</span>
                        <span><i class="ri-user-smile-line" aria-hidden="true"></i><b><?= (int)$forumData['stats']['online_users'] ?></b> đang online</span>
                    </div>

                    <form class="forum-search" method="get" action="/forum">
                        <label>
                            <i class="ri-search-line" aria-hidden="true"></i>
                            <input type="search" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm bài viết...">
                        </label>
                        <select name="category" aria-label="Danh mục">
                            <option value="0">Tất cả danh mục</option>
                            <?php foreach ($forumData['categories'] as $category) : ?>
                                <option value="<?= (int)$category['id'] ?>"<?= (int)$filters['category'] === (int)$category['id'] ? ' selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filters['filter'], ENT_QUOTES, 'UTF-8') ?>">
                        <button class="forum-button" type="submit">Tìm kiếm</button>
                    </form>

                    <nav class="forum-filter-list" aria-label="Lọc bài viết">
                        <?php
                        $filterLabels = ['all' => 'Tất cả', 'pinned' => 'Bài ghim', 'unanswered' => 'Chưa trả lời', 'solved' => 'Đã giải quyết'];
                        foreach ($filterLabels as $filterValue => $filterLabel) :
                            $filterQuery = http_build_query(['q' => $filters['q'], 'category' => $filters['category'], 'filter' => $filterValue]);
                        ?>
                            <a href="/forum?<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>" class="<?= $filters['filter'] === $filterValue ? 'is-active' : '' ?>"><?= htmlspecialchars($filterLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </nav>
                </section>

                <form class="forum-composer" data-forum-composer hidden>
                    <div class="forum-composer-user">
                        <span class="forum-avatar<?= $forumData['current_user']['frame_url'] !== '' ? ' has-avatar-frame' : '' ?>">
                            <img src="<?= htmlspecialchars($forumData['current_user']['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                            <?php if ($forumData['current_user']['frame_url'] !== '') : ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($forumData['current_user']['frame_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                        </span>
                        <div><strong><?= htmlspecialchars($forumData['current_user']['name'], ENT_QUOTES, 'UTF-8') ?></strong><small>Bài viết được lưu trực tiếp vào diễn đàn.</small></div>
                    </div>
                    <label>Tiêu đề<input type="text" name="title" minlength="5" maxlength="180" required placeholder="Mô tả ngắn gọn vấn đề hoặc chủ đề"></label>
                    <label>Nội dung<textarea name="content" rows="7" minlength="10" maxlength="10000" required placeholder="Cung cấp thông tin cần thiết để cộng đồng có thể hỗ trợ..."></textarea></label>
                    <div class="forum-composer-actions">
                        <select name="category_id" required aria-label="Chọn danh mục">
                            <option value="">Chọn danh mục</option>
                            <?php foreach ($forumData['categories'] as $category) : ?>
                                <option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($forumData['current_user']['is_admin']) : ?><label class="forum-checkbox"><input type="checkbox" name="is_pinned" value="1"> Ghim bài</label><?php endif; ?>
                        <button class="forum-button" type="button" data-forum-composer-cancel>Hủy</button>
                        <button class="forum-button forum-button-primary" type="submit"><i class="ri-send-plane-line" aria-hidden="true"></i> Đăng bài</button>
                    </div>
                </form>

                <section class="forum-feed" aria-label="Danh sách bài viết">
                    <?php if (empty($posts)) : ?>
                        <div class="forum-empty-state"><i class="ri-discuss-line" aria-hidden="true"></i><h2>Chưa có bài viết phù hợp</h2><p>Thử đổi bộ lọc hoặc đăng chủ đề đầu tiên.</p></div>
                    <?php else : ?>
                        <?php foreach ($posts as $post) : ?>
                            <article class="forum-post-card<?= (int)$post['is_pinned'] === 1 ? ' is-pinned' : '' ?>">
                                <a class="forum-avatar forum-profile-link<?= $post['frame_url'] !== '' ? ' has-avatar-frame' : '' ?>" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($post['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Xem hồ sơ <?= htmlspecialchars($post['author_display'], ENT_QUOTES, 'UTF-8') ?>">
                                    <img src="<?= htmlspecialchars($post['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                    <?php if ($post['frame_url'] !== '') : ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($post['frame_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                                </a>
                                <div class="forum-post-body">
                                    <div class="forum-post-meta">
                                        <span><a class="forum-profile-link" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($post['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>"><strong><?= htmlspecialchars($post['author_display'], ENT_QUOTES, 'UTF-8') ?></strong></a> · <time datetime="<?= htmlspecialchars($post['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($post['time_label'], ENT_QUOTES, 'UTF-8') ?></time></span>
                                        <span class="forum-category-badge"><?= htmlspecialchars($post['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <a class="forum-post-title" href="/forum/post/<?= (int)$post['id'] ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <p><?= htmlspecialchars($post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="forum-post-footer">
                                        <div class="forum-reaction-group" data-reaction-target="post" data-reaction-id="<?= (int)$post['id'] ?>">
                                            <button type="button" data-reaction="like" class="<?= $post['current_reaction'] === 'like' ? 'is-active' : '' ?>"><i class="ri-thumb-up-line"></i><span data-count="like"><?= (int)$post['like_count'] ?></span></button>
                                            <button type="button" data-reaction="dislike" class="<?= $post['current_reaction'] === 'dislike' ? 'is-active' : '' ?>"><i class="ri-thumb-down-line"></i><span data-count="dislike"><?= (int)$post['dislike_count'] ?></span></button>
                                        </div>
                                        <a href="/forum/post/<?= (int)$post['id'] ?>#comments"><i class="ri-chat-1-line"></i> <?= (int)$post['comment_count'] ?> bình luận</a>
                                        <span><i class="ri-eye-line"></i> <?= (int)$post['view_count'] ?></span>
                                        <?php if ((int)$post['is_pinned'] === 1) : ?><span class="forum-pinned-label"><i class="ri-pushpin-2-line"></i> Đã ghim</span><?php endif; ?>
                                        <?php if ($post['status'] === 'solved') : ?><span class="forum-solved-label"><i class="ri-checkbox-circle-line"></i> Đã giải quyết</span><?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>

                <?php if ($pagination['total_pages'] > 1) : ?>
                    <?= pagination_client('/forum?' . http_build_query($filters), ($pagination['page'] - 1) * $pagination['limit'], $pagination['total'], $pagination['limit']) ?>
                <?php endif; ?>
            </div>

            <?php require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/_sidebar.php'; ?>
        </main>
    </div>
</div>
<script data-console-script src="/assets/js/forum.js?v=<?= filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/js/forum.js') ?>"></script>
<?php require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/app/footer.php'; ?>
