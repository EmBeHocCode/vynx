<?php
require_once __DIR__ . '/customer_reviews.php';
require_once __DIR__ . '/inline-monthly-read.php';

const VYNX_ADMIN_REVIEW_PREVIEW = 'vynx_admin_review_preview';

function vynx_admin_review_can(array $actor): bool
{
    return vynx_admin_can($actor, 'ai.chat') && vynx_admin_can($actor, 'content.write');
}

function vynx_admin_review_enabled(string $appRoot, array $actor): bool
{
    if (!vynx_admin_review_can($actor)) return false;
    $root = realpath($appRoot);
    if ($root === false || basename($root) !== 'VynxCloud') return false;
    $private = dirname($root) . DIRECTORY_SEPARATOR . 'VynxCloud-secrets';
    $directory = $private . DIRECTORY_SEPARATOR . 'admin-reviews';
    $file = $directory . DIRECTORY_SEPARATOR . 'config.json';
    foreach ([$private, $directory, $file] as $path) {
        if (is_link($path) || realpath($path) !== $path) return false;
    }
    if (!is_file($file)) return false;
    $bytes = @file_get_contents($file, false, null, 0, 1025);
    if ($bytes === false || strlen($bytes) > 1024) return false;
    $config = json_decode($bytes, true);
    return is_array($config) && count($config) === 2 && ($config['enabled'] ?? null) === true
        && ($config['appRoot'] ?? null) === $root;
}

function vynx_admin_review_session($db, array $binding, bool $lock = false): void
{
    if ($binding['auth_session_id'] <= 0 || $binding['session_digest'] === '') {
        throw new DomainException('Phiên xác thực đánh giá đã hết hạn.', 403);
    }

    $row = $db->get_row_safe(
        'SELECT session_digest, revoked_at, expires_at, idle_expires_at FROM auth_sessions WHERE id=? AND user_id=?'
        . ($lock ? ' FOR UPDATE' : ''),
        [$binding['auth_session_id'], $binding['owner']]
    );
    $now = time();
    if (!$row || !empty($row['revoked_at'])
        || !hash_equals($binding['session_digest'], (string)$row['session_digest'])
        || strtotime((string)$row['expires_at']) <= $now
        || strtotime((string)$row['idle_expires_at']) <= $now) {
        throw new DomainException('Phiên xác thực đánh giá đã hết hạn.', 403);
    }
}

function vynx_admin_review_metadata(array $row): array
{
    return [
        'id' => (int)$row['id'],
        'status' => $row['status'],
        'revision' => (int)$row['revision'],
        'rating' => (int)$row['rating'],
    ];
}

function vynx_admin_review_persist_session(): void
{
    $failed = false;
    set_error_handler(static function () use (&$failed): bool {
        $failed = true;
        return true;
    }, E_WARNING);
    try {
        $closed = session_write_close();
    } finally {
        restore_error_handler();
    }
    if (!$closed || $failed) throw new RuntimeException('Cannot persist review confirmation state');
}

function vynx_admin_review_handle($db, string $appRoot, array $actor, string $action, array $input): array
{
    $fields = match ($action) {
        'review_list' => ['review_status', 'before_id'],
        'review_preview' => ['review_id', 'revision', 'operation', 'reason'],
        'review_confirm' => ['token', 'confirmed'],
        'review_cancel' => ['token'],
        default => throw new DomainException('Thao tác đánh giá không hợp lệ.', 400),
    };
    if (!vynx_admin_review_can($actor)) throw new DomainException('Bạn không có quyền duyệt đánh giá.', 403);
    if (!vynx_admin_review_enabled($appRoot, $actor)) throw new DomainException('Công cụ đánh giá chưa được mở.', 404);
    if (session_status() !== PHP_SESSION_ACTIVE) throw new DomainException('Phiên xác thực đánh giá đã hết hạn.', 403);
    if (array_diff(array_keys($input), $fields)) throw new DomainException('Dữ liệu đánh giá không hợp lệ.', 400);

    $binding = vynx_inline_binding((int)$actor['id']);
    $current = $db->get_row_safe('SELECT id, level, banned FROM users WHERE id=?', [$binding['owner']]);
    if (!$current || !vynx_admin_review_can($current)) throw new DomainException('Quyền duyệt đã thay đổi.', 403);
    vynx_admin_review_session($db, $binding);

    if ($action === 'review_list' || $action === 'review_preview') {
        if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.', 503);
    }

    if ($action === 'review_list') {
        $status = $input['review_status'] ?? 'pending';
        if (!in_array($status, ['pending', 'approved'], true)) throw new DomainException('Bộ lọc đánh giá không hợp lệ.', 400);
        $sql = 'SELECT id, status, revision, rating FROM customer_reviews WHERE status=? AND id<=2147483647';
        $params = [$status];
        if (array_key_exists('before_id', $input)) {
            $sql .= ' AND id<?';
            $params[] = vynx_reviews_number($input['before_id'], 1, 2147483647);
        }
        $rows = $db->get_list_safe($sql . ' ORDER BY id DESC LIMIT 21', $params);
        $page = array_slice($rows, 0, 20);
        return [
            'status' => 'success',
            'reviews' => array_map('vynx_admin_review_metadata', $page),
            'next_before_id' => count($rows) > 20 ? (int)$page[19]['id'] : null,
        ];
    }

    if ($action === 'review_preview') {
        $id = vynx_reviews_number($input['review_id'] ?? null, 1, 2147483647);
        $revision = vynx_reviews_number($input['revision'] ?? null, 1, 2147483647);
        $operation = $input['operation'] ?? null;
        if (!in_array($operation, ['approve', 'hide'], true)) throw new DomainException('Thao tác đánh giá không hợp lệ.', 400);
        $reason = $input['reason'] ?? '';
        if ($operation === 'hide') {
            $reason = vynx_reviews_text($reason, 5, 300, 'Lý do');
        } elseif ($reason !== '') {
            throw new DomainException('Dữ liệu đánh giá không hợp lệ.', 400);
        }

        $from = $operation === 'approve' ? 'pending' : 'approved';
        $to = $operation === 'approve' ? 'approved' : 'hidden';
        $review = $db->get_row_safe('SELECT id, status, revision, rating FROM customer_reviews WHERE id=?', [$id]);
        if (!$review || (int)$review['revision'] !== $revision || $review['status'] !== $from) {
            throw new DomainException('Đánh giá đã thay đổi. Hãy tải lại danh sách.', 409);
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = time() + 120;
        $_SESSION[VYNX_ADMIN_REVIEW_PREVIEW] = [
            'token_digest' => hash('sha256', $token),
            'binding' => $binding,
            'actor_level' => $current['level'],
            'expires_at' => $expiresAt,
            'input' => ['id' => $id, 'revision' => $revision, 'action' => $operation, 'reason' => $reason],
        ];
        vynx_admin_review_persist_session();
        return ['status' => 'success', 'preview' => [
            'id' => $id, 'revision' => $revision, 'operation' => $operation,
            'from_status' => $from, 'to_status' => $to, 'expires_at' => $expiresAt, 'token' => $token,
        ]];
    }

    $token = $input['token'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)
        || ($action === 'review_confirm' && ($input['confirmed'] ?? null) !== '1')) {
        throw new DomainException('Cần mã và xác nhận hợp lệ cho thao tác đánh giá.', 400);
    }
    $preview = $_SESSION[VYNX_ADMIN_REVIEW_PREVIEW] ?? null;
    if (!$preview || $preview['binding'] !== $binding
        || !hash_equals($preview['token_digest'], hash('sha256', $token))
        || $preview['expires_at'] <= time()) {
        throw new DomainException('Bản xem trước đã hết hạn, đã được sử dụng hoặc không thuộc phiên này.', 409);
    }

    // Persist consumption while the PHP session is locked, before touching review rows.
    unset($_SESSION[VYNX_ADMIN_REVIEW_PREVIEW]);
    vynx_admin_review_persist_session();
    if ($action === 'review_cancel') return ['status' => 'success'];
    if (($preview['actor_level'] ?? null) !== $current['level']) {
        throw new DomainException('Vai trò duyệt đã thay đổi. Hãy tạo bản xem trước mới.', 403);
    }

    $receipt = vynx_reviews_moderate(
        $db,
        $current,
        $preview['input'],
        static function ($db, array $lockedActor) use ($appRoot, $binding, $preview): void {
            if (!vynx_admin_review_can($lockedActor) || $lockedActor['level'] !== $preview['actor_level']) {
                throw new DomainException('Vai trò duyệt đã thay đổi. Hãy tạo bản xem trước mới.', 403);
            }
            vynx_admin_review_session($db, $binding, true);
            if ($preview['expires_at'] <= time()) throw new DomainException('Bản xem trước đã hết hạn.', 409);
            if (!vynx_admin_review_enabled($appRoot, $lockedActor)) throw new DomainException('Công cụ đánh giá chưa được mở.', 404);
        }
    );
    return ['status' => 'success', 'receipt' => $receipt];
}
