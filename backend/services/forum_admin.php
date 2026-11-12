<?php
/*
 * VYNX-FEATURE: ADMIN_SETTINGS | Cấu hình website, theme và kiểm duyệt nội dung
 */
function forum_admin_update_post($db, array $input, bool $isAdmin): void
{
    // VYNX-FEATURE: FORUM | Kiểm tra quyền trước dữ liệu; cờ isAdmin phải do backend suy ra, không lấy từ form/model.
    if (!$isAdmin) throw new RuntimeException('Chỉ quản trị viên được sửa bài diễn đàn.');
    foreach (['post_id', 'title', 'content', 'category_id', 'status', 'is_pinned'] as $key) {
        if (!is_string($input[$key] ?? null)) throw new InvalidArgumentException('Dữ liệu bài viết không hợp lệ.');
    }
    $id = filter_var($input['post_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    // VYNX-FEATURE: FORUM | Ràng buộc ID, độ dài Unicode, trạng thái và danh mục đang bật trước khi cập nhật bài.
    $categoryId = filter_var($input['category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $length = static fn(string $value): int => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if (!$id || !$categoryId || $length(trim($input['title'])) < 5 || $length($input['title']) > 180 || $length(trim($input['content'])) < 10 || $length($input['content']) > 10000) throw new InvalidArgumentException('Tiêu đề cần 5–180 ký tự, nội dung cần 10–10.000 ký tự và danh mục hợp lệ.');
    if (!in_array($input['status'], ['published', 'solved', 'hidden'], true) || !in_array($input['is_pinned'], ['0', '1'], true)) throw new InvalidArgumentException('Trạng thái bài viết không hợp lệ.');
    if (!$db->get_row_safe('SELECT `id` FROM `forum_categories` WHERE `id` = ? AND `is_active` = 1', [$categoryId])) throw new InvalidArgumentException('Danh mục không còn hoạt động.');
    $post = $db->get_row_safe('SELECT * FROM `forum_posts` WHERE `id` = ? LIMIT 1', [$id]);
    if (!$post) throw new InvalidArgumentException('Bài viết không tồn tại.');
    $values = ['title' => $input['title'], 'content' => $input['content'], 'category_id' => $categoryId, 'status' => $input['status'], 'is_pinned' => (int)$input['is_pinned']];
    $changed = false;
    // VYNX-FEATURE: FORUM | Không ghi lại nếu các trường nghiệp vụ không đổi; chỉ cập nhật updated_at khi có thay đổi thực.
    foreach ($values as $key => $value) if ((string)$post[$key] !== (string)$value) $changed = true;
    // [Lưu nhưng không sửa gì] Trả bình thường thay vì UPDATE chỉ để thay updated_at, tránh đảo thứ tự bài vô cớ.
    // Chỉ những cột values đã kiểm được lưu, không nhận user_id hoặc lượt xem do form tự khai.
    if (!$changed) return;
    $values['updated_at'] = date('Y-m-d H:i:s');
    if (!$db->update_safe('forum_posts', $values, '`id` = ?', [$id])) throw new RuntimeException('Không thể lưu bài viết.');
}
