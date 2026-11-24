<?php
// VYNX-FEATURE: FORUM | View chi tiết dùng forumData từ controller: bài, cây bình luận, reaction và CSRF; không thay quyền truy cập ở backend.
require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/app/header.php';
$post = $forumData['post'];
?>
<div class="pc-container">
    <div class="pc-content forum-page" data-forum-root data-user-id="<?= (int)$forumData['current_user']['id'] ?>" data-post-id="<?= (int)$post['id'] ?>" data-last-comment-id="<?= (int)($forumData['last_comment_id'] ?? 0) ?>" data-initial-notification-id="<?= (int)($forumData['initial_notification_id'] ?? 0) ?>" data-csrf="<?= htmlspecialchars($forumData['csrf_token'], ENT_QUOTES, 'UTF-8') ?>" data-api="/model/forum/action">
        <main class="forum-shell">
            <div class="forum-main-column">
                <a class="forum-back-link" href="/forum"><i class="ri-arrow-left-line" aria-hidden="true"></i> Quay lại diễn đàn</a>
                <article class="forum-detail-card">
                    <header class="forum-detail-header">
                        <div class="forum-detail-author">
                            <a class="forum-avatar forum-profile-link<?= $post['frame_url'] !== '' ? ' has-avatar-frame' : '' ?>" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($post['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Xem hồ sơ <?= htmlspecialchars($post['author_display'], ENT_QUOTES, 'UTF-8') ?>">
                                <img src="<?= htmlspecialchars($post['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php if ($post['frame_url'] !== '') : ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($post['frame_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                            </a>
                            <div><a class="forum-profile-link" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($post['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>"><strong><?= htmlspecialchars($post['author_display'], ENT_QUOTES, 'UTF-8') ?></strong></a><span><?= htmlspecialchars($post['time_label'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($post['category_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                        </div>
                        <div class="forum-detail-labels">
                            <?php if ((int)$post['is_pinned'] === 1) : ?><span class="forum-pinned-label"><i class="ri-pushpin-2-line"></i> Đã ghim</span><?php endif; ?>
                            <?php if ($post['status'] === 'solved') : ?><span class="forum-solved-label"><i class="ri-checkbox-circle-line"></i> Đã giải quyết</span><?php endif; ?>
                        </div>
                    </header>
                    <h1><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="forum-detail-content"><?= nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')) ?></div>
                    <footer class="forum-detail-footer">
                        <div class="forum-reaction-group" data-reaction-target="post" data-reaction-id="<?= (int)$post['id'] ?>">
                            <button type="button" data-reaction="like" class="<?= $post['current_reaction'] === 'like' ? 'is-active' : '' ?>"><i class="ri-thumb-up-line"></i><span data-count="like"><?= (int)$post['like_count'] ?></span></button>
                            <button type="button" data-reaction="dislike" class="<?= $post['current_reaction'] === 'dislike' ? 'is-active' : '' ?>"><i class="ri-thumb-down-line"></i><span data-count="dislike"><?= (int)$post['dislike_count'] ?></span></button>
                            <?php foreach (['👍', '❤️', '😂', '😮', '😢'] as $emoji) : ?>
                                <button type="button" data-reaction="emoji" data-emoji="<?= htmlspecialchars($emoji, ENT_QUOTES, 'UTF-8') ?>" class="<?= $post['current_reaction'] === 'emoji' && $post['current_emoji'] === $emoji ? 'is-active' : '' ?>" aria-label="Cảm xúc <?= htmlspecialchars($emoji, ENT_QUOTES, 'UTF-8') ?>"><?= $emoji ?></button>
                            <?php endforeach; ?>
                        </div>
                        <span><i class="ri-eye-line"></i> <?= (int)$post['view_count'] ?> lượt xem</span>
                    </footer>
                    <?php if ((int)$post['user_id'] === (int)$forumData['current_user']['id'] || $forumData['current_user']['is_admin']) : ?>
                        <div class="forum-owner-actions">
                            <button class="forum-button" type="button" data-post-status="<?= $post['status'] === 'solved' ? 'published' : 'solved' ?>" data-post-id="<?= (int)$post['id'] ?>">
                                <i class="<?= $post['status'] === 'solved' ? 'ri-arrow-go-back-line' : 'ri-checkbox-circle-line' ?>"></i> <?= $post['status'] === 'solved' ? 'Mở lại thảo luận' : 'Đánh dấu đã giải quyết' ?>
                            </button>
                            <?php if ($forumData['current_user']['is_admin']) : ?><button class="forum-button" type="button" data-post-pin data-post-id="<?= (int)$post['id'] ?>"><i class="ri-pushpin-2-line"></i> <?= (int)$post['is_pinned'] === 1 ? 'Bỏ ghim' : 'Ghim bài' ?></button><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>

                <section class="forum-comments" id="comments">
                    <div class="forum-comments-heading"><div><span class="forum-kicker">Thảo luận</span><h2 data-forum-comment-count><?= (int)$post['comment_count'] ?> bình luận</h2></div></div>
                    <form class="forum-comment-form" data-forum-comment-form>
                        <span class="forum-avatar forum-avatar-sm<?= $forumData['current_user']['frame_url'] !== '' ? ' has-avatar-frame' : '' ?>">
                            <img src="<?= htmlspecialchars($forumData['current_user']['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                            <?php if ($forumData['current_user']['frame_url'] !== '') : ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($forumData['current_user']['frame_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                        </span>
                        <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                        <textarea name="content" rows="3" maxlength="5000" required placeholder="Viết bình luận của bạn..."></textarea>
                        <button class="forum-button forum-button-primary" type="submit"><i class="ri-send-plane-line"></i> Gửi</button>
                    </form>
                    <div class="forum-comment-list" data-forum-comment-list>
                        <?php if (empty($forumData['comments'])) : ?>
                            <div class="forum-empty-state"><i class="ri-chat-1-line"></i><h3>Chưa có bình luận</h3><p>Hãy bắt đầu cuộc thảo luận.</p></div>
                        <?php else : ?>
                            <?php foreach ($forumData['comments'] as $rootComment) : ?>
                                <?php $comment = $rootComment; $commentDepth = 0; require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/_comment.php'; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
            <?php require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/_sidebar.php'; ?>
        </main>
    </div>
</div>
<script data-console-script src="/assets/js/forum.js?v=<?= filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/js/forum.js') ?>"></script>
<?php require_once realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/app/footer.php'; ?>
