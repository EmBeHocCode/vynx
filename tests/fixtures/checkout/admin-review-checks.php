<?php
// Included only by the checkout HTTP harness with a disposable DB and a loopback server.
$reviewRoot = realpath($root);
$reviewWorkspace = realpath($fixtureWorkspace);
if (!$reviewRoot || !$reviewWorkspace || basename($reviewRoot) !== 'VynxCloud'
    || dirname($reviewRoot) !== $reviewWorkspace || !preg_match('/^vynx-http-[a-f0-9]{16}$/D', basename($reviewWorkspace))
    || !preg_match('~^http://127\.0\.0\.1:[0-9]+$~D', $url)
    || (fixture_row($admin, 'SELECT DATABASE() AS name')['name'] ?? '') !== $name) {
    throw new RuntimeException('Admin review HTTP fixture is not isolated.');
}
foreach (['backend/bootstrap/init.php', 'backend/controllers/admin/meow_ai.php', 'backend/services/admin-review-workflow.php', 'backend/services/customer_reviews.php'] as $relative) {
    if (hash_file('sha256', $source.'/'.$relative) !== hash_file('sha256', $reviewRoot.'/'.$relative)) {
        throw new RuntimeException('Admin review HTTP fixture source differs: '.$relative);
    }
}

$reviewEndpoint = $url.'/model/admin/meow-ai';
$reviewId = 42;
$reviewBody = 'Synthetic review text for isolated HTTP moderation.';
$admin->query("UPDATE users SET level='staff' WHERE id=7");
$insert = $admin->prepare("INSERT INTO customer_reviews(id,user_id,display_name,rating,body,status,revision,consent_at,created_at,updated_at)
    VALUES(42,9,'Synthetic reviewer',4,?,'pending',4,NOW(),NOW(),NOW())");
$insert->bind_param('s', $reviewBody);
$insert->execute();

$reviewCsrf = [];
$clients['guest-review'] = curl_init();
foreach ([7, 8, 9] as $actorId) {
    $client = $clients[$actorId] = curl_init();
    curl_setopt_array($client, [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Vynx-Admin-Review-HTTP-Fixture']);
    $page = fixture_request($client, $url.'/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/', $page, $match)) throw new RuntimeException('Fixture login CSRF missing');
    $login = fixture_json($client, $url.'/model/login', [
        'username' => 'checkout-demo-'.$actorId, 'password' => 'Test-only-login-123!', 'csrf_token' => $match[1],
    ]);
    if (($login['status'] ?? '') !== 'success') throw new RuntimeException('Tracked fixture login failed');
    $page = fixture_request($client, $url.($actorId === 9 ? '/customer/reviews' : '/cpanel/meow-ai'));
    $pattern = $actorId === 9 ? '/name="csrf_token" value="([^"]+)"/' : '/data-csrf="([^"]+)"/';
    if (curl_getinfo($client, CURLINFO_HTTP_CODE) !== 200 || !preg_match($pattern, $page, $match)) {
        throw new RuntimeException('Authenticated fixture CSRF missing');
    }
    $reviewCsrf[$actorId] = $match[1];
}
fixture_check('Review workflows use three actual tracked password sessions',
    (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM auth_sessions WHERE user_id IN (7,8,9) AND revoked_at IS NULL')['n'] === 3);

$reviewCall = static function (int|string $actor, string $action, array $fields = [], ?string $csrf = null)
    use (&$clients, $reviewCsrf, $reviewEndpoint): array {
    $post = ['action' => 'review_'.$action, 'csrf_token' => $csrf ?? ($reviewCsrf[$actor] ?? '')] + $fields;
    $data = fixture_json($clients[$actor], $reviewEndpoint, $post);
    return [(int)curl_getinfo($clients[$actor], CURLINFO_HTTP_CODE), $data];
};
$reviewState = static function () use ($clients, $reviewEndpoint): array {
    return json_decode(fixture_request($clients[8], $reviewEndpoint.'?action=state'), true, 512, JSON_THROW_ON_ERROR);
};
$reviewSnapshot = static function () use ($admin, $reviewId): array {
    return [
        fixture_row($admin, 'SELECT status,revision,rating,body,moderated_by,moderation_note FROM customer_reviews WHERE id='.$reviewId),
        (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM customer_review_events WHERE review_id='.$reviewId)['n'],
    ];
};
$reviewConfirmInput = static fn(string $token): array => ['token' => $token, 'confirmed' => '1'];
$reviewDenied = static function (string $label, int|string $actor, string $action, int $code, array $fields = [], ?string $csrf = null)
    use ($reviewCall, $reviewSnapshot): void {
    $before = $reviewSnapshot();
    [$http, $result] = $reviewCall($actor, $action, $fields, $csrf);
    fixture_check($label, $http === $code && ($result['status'] ?? '') === 'error'
        && !array_key_exists('receipt', $result) && !array_key_exists('preview', $result)
        && $reviewSnapshot() === $before);
};

$off = $reviewState();
fixture_check('Review capability defaults off in authenticated Meow state', ($off['status'] ?? '') === 'success'
    && ($off['review_workflow_enabled'] ?? null) === false);
$reviewDenied('Disabled review endpoint rejects metadata read', 8, 'list', 404, ['review_status' => 'pending']);

$flagDir = $reviewWorkspace.'/VynxCloud-secrets/admin-reviews';
if (!mkdir($flagDir, 0700, true)) throw new RuntimeException('Cannot create private fixture flag directory');
$reviewFlag = static function (bool $enabled) use ($flagDir, $reviewRoot): void {
    $path = $flagDir.'/config.json';
    $bytes = json_encode(['enabled' => $enabled, 'appRoot' => $reviewRoot], JSON_THROW_ON_ERROR);
    if (file_put_contents($path, $bytes, LOCK_EX) !== strlen($bytes) || !chmod($path, 0600)) {
        throw new RuntimeException('Cannot write private review fixture flag');
    }
};
$reviewFlag(true);
$on = $reviewState();
fixture_check('Private fixture flag enables review capability without a room or provider',
    ($on['review_workflow_enabled'] ?? null) === true && ($on['configured'] ?? null) === false
    && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM vynx_ai_conversations')['n'] === 0);

$reviewDenied('Guest is denied review access', 'guest-review', 'list', 401, ['review_status' => 'pending']);
$reviewDenied('Logged-in member is denied review access', 9, 'list', 403, ['review_status' => 'pending']);
$reviewDenied('Invalid CSRF blocks authorized moderator', 8, 'list', 403, ['review_status' => 'pending'], 'invalid-fixture-csrf');
$reviewDenied('Unexpected fields are rejected without a write', 8, 'list', 400, ['review_status' => 'pending', 'body' => 'unexpected']);

[$listCode, $list] = $reviewCall(8, 'list', ['review_status' => 'pending']);
fixture_check('Authenticated list exposes only review metadata',
    $listCode === 200 && ($list['status'] ?? '') === 'success'
    && ($list['reviews'] ?? null) === [['id' => 42, 'status' => 'pending', 'revision' => 4, 'rating' => 4]]
    && array_key_exists('next_before_id', $list) && $list['next_before_id'] === null
    && !str_contains(json_encode($list, JSON_THROW_ON_ERROR), $reviewBody));

$hideReason = 'Cần đối chiếu với hướng dẫn đánh giá.';
$reviewPreview = static function (string $action, int $revision) use ($reviewId, $reviewCall, $reviewSnapshot, $hideReason): string {
    $before = $reviewSnapshot();
    $reason = $action === 'hide' ? $hideReason : '';
    [$http, $result] = $reviewCall(8, 'preview', [
        'review_id' => (string)$reviewId, 'revision' => (string)$revision, 'operation' => $action, 'reason' => $reason,
    ]);
    $preview = $result['preview'] ?? [];
    if ($http !== 200 || ($result['status'] ?? '') !== 'success'
        || ($preview['id'] ?? null) !== $reviewId || ($preview['revision'] ?? null) !== $revision
        || ($preview['operation'] ?? '') !== $action
        || ($preview['from_status'] ?? '') !== ($action === 'approve' ? 'pending' : 'approved')
        || ($preview['to_status'] ?? '') !== ($action === 'approve' ? 'approved' : 'hidden')
        || !preg_match('/^[a-f0-9]{64}$/D', (string)($preview['token'] ?? ''))
        || $reviewSnapshot() !== $before) {
        throw new RuntimeException('Expected exact, read-only review preview.');
    }
    return $preview['token'];
};
$reviewCommit = static function (string $action, string $token, int $revision, int $audits)
    use ($admin, $reviewId, $reviewCall, $reviewConfirmInput, $reviewSnapshot, $reviewBody, $hideReason): void {
    [$http, $result] = $reviewCall(8, 'confirm', $reviewConfirmInput($token));
    $receipt = $result['receipt'] ?? [];
    $target = $action === 'approve' ? 'approved' : 'hidden';
    $from = $action === 'approve' ? 'pending' : 'approved';
    $reason = $action === 'hide' ? $hideReason : '';
    [$row, $count] = $reviewSnapshot();
    $audit = fixture_row($admin, 'SELECT id,actor_id,from_status,to_status,revision,reason FROM customer_review_events WHERE review_id='.$reviewId.' ORDER BY id DESC LIMIT 1');
    fixture_check('Native '.$action.' commits one matching audit and decimal receipt',
        $http === 200 && ($result['status'] ?? '') === 'success'
        && ($receipt['id'] ?? null) === $reviewId && ($receipt['status'] ?? '') === $target
        && ($receipt['revision'] ?? null) === $revision
        && is_string($receipt['audit_id'] ?? null) && preg_match('/^[1-9][0-9]*$/D', $receipt['audit_id'])
        && (string)($audit['id'] ?? '') === $receipt['audit_id'] && $count === $audits
        && (int)$audit['actor_id'] === 8 && (int)$audit['revision'] === $revision
        && $audit['from_status'] === $from && $audit['to_status'] === $target && $audit['reason'] === $reason
        && $row['status'] === $target && (int)$row['revision'] === $revision
        && (int)$row['moderated_by'] === 8 && ($row['moderation_note'] ?? '') === $reason
        && (int)$row['rating'] === 4 && $row['body'] === $reviewBody);
};

$approve = $reviewPreview('approve', 4);
fixture_check('Approve preview does not change review or audit', $reviewSnapshot()[1] === 0);
$reviewDenied('A second valid moderator session cannot use the first session token', 7, 'confirm', 409, $reviewConfirmInput($approve));
$reviewDenied('Valid token with wrong CSRF cannot confirm', 8, 'confirm', 403, $reviewConfirmInput($approve), 'invalid-fixture-csrf');
$reviewCommit('approve', $approve, 5, 1);
$reviewDenied('Consumed approve token cannot be replayed', 8, 'confirm', 409, $reviewConfirmInput($approve));

$preview = $reviewPreview('hide', 5);
fixture_check('Hide preview does not change review or audit', $reviewSnapshot()[1] === 1);
$admin->query("UPDATE users SET level='user' WHERE id=8");
$reviewDenied('Revoked moderation role blocks confirmation', 8, 'confirm', 403, $reviewConfirmInput($preview));
$admin->query("UPDATE users SET level='admin' WHERE id=8");

$preview = $reviewPreview('hide', 5);
$admin->query("UPDATE users SET level='staff' WHERE id=8");
fixture_check('New staff role still has review capability', ($reviewState()['review_workflow_enabled'] ?? null) === true);
$reviewDenied('Role change blocks an existing token even with retained capability', 8, 'confirm', 403, $reviewConfirmInput($preview));
$admin->query("UPDATE users SET level='admin' WHERE id=8");

$preview = $reviewPreview('hide', 5);
$admin->query('UPDATE customer_reviews SET revision=6 WHERE id='.$reviewId);
$reviewDenied('A revision changed after preview is stale', 8, 'confirm', 409, $reviewConfirmInput($preview));

$preview = $reviewPreview('hide', 6);
$reviewFlag(false);
$reviewDenied('Turning the private flag off blocks confirmation of an existing token', 8, 'confirm', 404, $reviewConfirmInput($preview));
$reviewFlag(true);

$before = $reviewSnapshot();
$preview = $reviewPreview('hide', 6);
[$cancelCode, $cancel] = $reviewCall(8, 'cancel', ['token' => $preview]);
fixture_check('Cancel consumes preview without a review or audit write',
    $cancelCode === 200 && ($cancel['status'] ?? '') === 'success' && $reviewSnapshot() === $before);
$reviewDenied('Cancelled token cannot confirm', 8, 'confirm', 409, $reviewConfirmInput($preview));

$hide = $reviewPreview('hide', 6);
$reviewCommit('hide', $hide, 7, 2);
$reviewDenied('Consumed hide token cannot be replayed', 8, 'confirm', 409, $reviewConfirmInput($hide));
$focusedBefore = $reviewSnapshot();
$seedTime = $admin->prepare("SELECT DATE_ADD(updated_at, INTERVAL 1 SECOND) AS newer_at,
    DATE_ADD(NOW(), INTERVAL 1 SECOND) < updated_at AS legacy_seed_older
    FROM customer_reviews WHERE id=? AND status='hidden'");
$seedTime->bind_param('i', $reviewId);
$seedTime->execute();
$seedClock = $seedTime->get_result()->fetch_assoc();
$newerReviewUpdatedAt = (string)($seedClock['newer_at'] ?? '');
if ($newerReviewUpdatedAt === '') throw new RuntimeException('Hidden review has no pagination anchor timestamp.');
$insertNewerReview = $admin->prepare("INSERT INTO customer_reviews
    (id,user_id,display_name,rating,body,status,revision,consent_at,created_at,updated_at)
    VALUES (?,?,'Newer hidden fixture',4,'Synthetic review outside the focused lookup.','hidden',2,NOW(),NOW(),?)");
for ($moreId = 100; $moreId < 111; $moreId++) {
    $admin->query("INSERT INTO users (id,username,level,banned) VALUES ($moreId,'review-focus-fixture-$moreId','user',0)");
    $insertNewerReview->bind_param('iis', $moreId, $moreId, $newerReviewUpdatedAt);
    $insertNewerReview->execute();
}
$rank = $admin->prepare("SELECT COUNT(*) AS n FROM customer_reviews AS newer
    JOIN customer_reviews AS focus ON focus.id=? AND focus.status='hidden'
    WHERE newer.id BETWEEN 100 AND 110 AND newer.status='hidden' AND newer.updated_at > focus.updated_at");
$rank->bind_param('i', $reviewId);
$rank->execute();
if ((int)($rank->get_result()->fetch_assoc()['n'] ?? 0) !== 11) {
    throw new RuntimeException('Pagination fixture requires 11 seeded rows strictly newer than the hidden target.');
}
echo 'SETUP: pagination fixture confirmed 11 newer rows. Legacy clock seed would sort after target: '
    . ((int)($seedClock['legacy_seed_older'] ?? 0) === 1 ? 'yes' : 'no') . PHP_EOL;
$normal = fixture_request($clients[8], $url.'/cpanel/reviews?status=hidden');
fixture_check('Ordinary hidden filter retains ten rows and excludes the older review from page one',
    curl_getinfo($clients[8], CURLINFO_HTTP_CODE) === 200
    && substr_count($normal, 'class="review-moderation-item"') === 10
    && !str_contains($normal, 'id="review-42"'));
$focused = fixture_request($clients[8], $url.'/cpanel/reviews?review_id=42');
fixture_check('Exact native review link finds the older record, shows its actual hidden status and performs no moderation',
    curl_getinfo($clients[8], CURLINFO_HTTP_CODE) === 200
    && substr_count($focused, 'class="review-moderation-item"') === 1
    && str_contains($focused, 'id="review-42"')
    && str_contains($focused, 'review-status--hidden')
    && preg_match('~<a href="[^"]*/cpanel/reviews\?status=hidden"\s+aria-current="page"~', $focused) === 1
    && $reviewSnapshot() === $focusedBefore);
fixture_request($clients[8], $url.'/cpanel/reviews?review_id=2147483648');
fixture_check('Native review focus rejects IDs beyond its integer bound',
    curl_getinfo($clients[8], CURLINFO_HTTP_CODE) === 400 && $reviewSnapshot() === $focusedBefore);
$deniedFocus = fixture_request($clients[9], $url.'/cpanel/reviews?review_id=42');
fixture_check('Native review focus retains the moderation role gate',
    curl_getinfo($clients[9], CURLINFO_HTTP_CODE) === 403 && !str_contains($deniedFocus, $reviewBody)
    && $reviewSnapshot() === $focusedBefore);
fixture_check('HTTP review lane creates no room, mail, or provider calls',
    (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM vynx_ai_conversations')['n'] === 0
    && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM test_mailbox')['n'] === 0
    && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM test_provider_calls')['n'] === 0);
