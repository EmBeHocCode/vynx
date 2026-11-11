<?php
// VYNX-FEATURE: FORUM | Partial bình luận đệ quy: escape nội dung, giữ dấu xóa mềm và giới hạn độ thụt hiển thị ở 3.
$commentDepth = isset($commentDepth) ? min(3, (int)$commentDepth) : 0;
?>
<article class="forum-comment<?= $commentDepth > 0 ? ' is-reply' : '' ?>" data-comment-id="<?= (int)$comment['id'] ?>" data-parent-id="<?= (int)($comment['parent_id'] ?? 0) ?>" style="--comment-depth: <?= $commentDepth ?>">
    <a class="forum-avatar forum-avatar-sm forum-profile-link<?= $comment['frame_url'] !== '' ? ' has-avatar-frame' : '' ?>" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($comment['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Xem hồ sơ <?= htmlspecialchars($comment['author_display'], ENT_QUOTES, 'UTF-8') ?>">
        <img src="<?= htmlspecialchars($comment['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
        <?php if ($comment['frame_url'] !== '') : ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($comment['frame_url'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
    </a>
    <div class="forum-comment-content">
        <div class="forum-comment-head">
            <span><a class="forum-profile-link" href="<?= htmlspecialchars(vynx_profile_url_for_viewer($comment['user_id'], $forumData['current_user']['id']), ENT_QUOTES, 'UTF-8') ?>"><strong><?= htmlspecialchars($comment['author_display'], ENT_QUOTES, 'UTF-8') ?></strong></a><?php if (($comment['level'] ?? '') === 'admin') : ?><b class="forum-admin-label">Admin</b><?php endif; ?></span>
            <time datetime="<?= htmlspecialchars($comment['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($comment['time_label'], ENT_QUOTES, 'UTF-8') ?></time>
        </div>
        <?php if ((int)$comment['is_deleted'] === 1) : ?>
            <p class="forum-deleted-text">Bình luận này đã được xóa.</p>
        <?php else : ?>
            <p><?= nl2br(htmlspecialchars($comment['content'], ENT_QUOTES, 'UTF-8')) ?></p>
            <div class="forum-comment-actions">
                <div class="forum-reaction-group" data-reaction-target="comment" data-reaction-id="<?= (int)$comment['id'] ?>">
                    <button type="button" data-reaction="like" class="<?= $comment['current_reaction'] === 'like' ? 'is-active' : '' ?>"><i class="ri-thumb-up-line"></i><span data-count="like"><?= (int)$comment['like_count'] ?></span></button>
                    <button type="button" data-reaction="dislike" class="<?= $comment['current_reaction'] === 'dislike' ? 'is-active' : '' ?>"><i class="ri-thumb-down-line"></i><span data-count="dislike"><?= (int)$comment['dislike_count'] ?></span></button>
                </div>
                <button type="button" data-reply-toggle><i class="ri-reply-line"></i> Trả lời</button>
                <?php if ($comment['can_delete']) : ?><button type="button" data-comment-delete="<?= (int)$comment['id'] ?>"><i class="ri-delete-bin-line"></i> Xóa</button><?php endif; ?>
            </div>
            <form class="forum-reply-form" data-forum-reply-form hidden>
                <input type="hidden" name="post_id" value="<?= (int)$forumData['post']['id'] ?>">
                <input type="hidden" name="parent_id" value="<?= (int)$comment['id'] ?>">
                <textarea name="content" rows="2" maxlength="5000" required placeholder="Trả lời <?= htmlspecialchars($comment['author_display'], ENT_QUOTES, 'UTF-8') ?>..."></textarea>
                <div><button type="button" class="forum-button" data-reply-cancel>Hủy</button><button type="submit" class="forum-button forum-button-primary">Gửi trả lời</button></div>
            </form>
        <?php endif; ?>
    </div>
</article>
<?php if (!empty($comment['replies'])) : ?>
    <?php foreach ($comment['replies'] as $replyComment) : ?>
        <?php
        $comment = $replyComment;
        // VYNX-FEATURE: FORUM | Duyệt replies đã dựng ở backend; can_delete chỉ ẩn/hiện nút, endpoint vẫn kiểm lại quyền xóa.
        $commentDepth++;
        require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/pages/forum/_comment.php';
        $commentDepth--;
        ?>
    <?php endforeach; ?>
<?php endif; ?>
