<?php
$root = realpath((string)getenv('VYNX_HTTP_TEST_ROOT'));
$source = realpath((string)getenv('VYNX_HTTP_TEST_SOURCE'));
if (!$root || !$source || dirname($root) !== realpath(sys_get_temp_dir())
    || !preg_match('/^vynx-http-[a-f0-9]{16}$/D', basename($root))
    || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403); exit('Invalid fixture root or peer');
}
$_SERVER['DOCUMENT_ROOT'] = $root;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/__health') { header('Content-Type: text/plain'); exit('support-chat-fixture'); }
if ($path === '/__control') {
    if (!hash_equals('fixture', (string)($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? ''))) {
        http_response_code(403); exit('Fixture control denied');
    }
    require $root . '/config.php';
    $connection = new mysqli('localhost', username, password, database);
    $connection->set_charset('utf8mb4');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (($_POST['action'] ?? '') === 'bot-profile') {
            $bot = $connection->query("SELECT u.id FROM vynx_ai_bot_accounts b JOIN users u ON u.id=b.user_id WHERE b.bot_key='meow-ai' AND u.level='ai_bot'")->fetch_assoc();
            $preset = (string)($_POST['preset'] ?? '');
            if (!$bot || !in_array($preset,['custom','renamed','default'],true)) { http_response_code(400); exit('Unsupported bot fixture'); }
            $name = $preset === 'renamed' ? 'Mây & Vynx <test>' : ($preset === 'custom' ? 'Mây hỗ trợ Vynx' : 'Meow-AI');
            $avatar = $preset === 'default' ? '' : '/upload/avatars/avatar-'.$bot['id'].'-layer-a1-'.str_repeat('a',32).'.png';
            $statement=$connection->prepare('UPDATE users SET name=?,avatar=? WHERE id=?');
            $statement->bind_param('ssi',$name,$avatar,$bot['id']); $statement->execute();
        } elseif (($_POST['action'] ?? '') === 'admin-close' && $id) {
            $statement = $connection->prepare("UPDATE tbl_tickets SET status='closed', updated_at=NOW() WHERE id=? AND channel='landing_chat'");
            $statement->bind_param('i', $id); $statement->execute();
        } else {
            http_response_code(400); exit('Unsupported fixture control');
        }
    }
    $tickets = $connection->query('SELECT id,user_id,channel,status,guest_token_hash FROM tbl_tickets ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $replies = $connection->query('SELECT id,ticket_id,user_id,message,is_admin FROM tbl_ticket_replies ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $notifications = $connection->query('SELECT id,user_id,type,related_type,related_id,is_read FROM forum_notifications ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $visits = [];
    $tables = $connection->query('SHOW TABLES')->fetch_all();
    foreach ($tables as [$table]) {
        if (preg_match('/^[a-z0-9_]*support_chat_visits$/D', $table)) {
            $visits = $connection->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC);
        }
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status'=>'success', 'tickets'=>$tickets, 'replies'=>$replies,
        'notifications'=>$notifications, 'visits'=>$visits,
        'ticket_count'=>count($tickets), 'reply_count'=>count($replies),
        'notification_count'=>count($notifications), 'visit_count'=>count($visits)]); exit;
}
if (str_starts_with($path, '/assets/')) {
    $assets = realpath($source . '/frontend/public/assets');
    $file = realpath($source . '/frontend/public' . rawurldecode($path));
    if ($assets && $file && str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $assets) . '/')
        && is_file($file) && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
        $types = ['css'=>'text/css', 'js'=>'application/javascript', 'svg'=>'image/svg+xml', 'png'=>'image/png',
            'jpg'=>'image/jpeg', 'woff'=>'font/woff', 'woff2'=>'font/woff2'];
        header('Content-Type: ' . ($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
        readfile($file); exit;
    }
    http_response_code(404); exit('Fixture asset unavailable');
}
if (str_starts_with($path, '/upload/avatars/')) {
    $file = $root . rawurldecode($path);
    if (preg_match('#^/upload/avatars/avatar-[0-9]+-layer-a1-[a-f0-9]{32}\.png$#D',$path) && is_file($file)) {
        header('Content-Type: image/png'); readfile($file); exit;
    }
    http_response_code(404); exit('Fixture avatar unavailable');
}
$routes = ['/login'=>'/frontend/pages/auth/login.php', '/logout'=>'/frontend/pages/auth/logout.php',
    '/model/login'=>'/backend/controllers/client/login.php',
    '/model/legal/accept'=>'/backend/controllers/client/legal_acceptance.php',
    '/model/support-chat'=>'/backend/controllers/public/support_chat.php',
    '/model/admin/meow-ai'=>'/backend/controllers/admin/meow_ai.php',
    '/model/admin/ticket/action'=>'/backend/controllers/admin/ticket.php',
    '/model/ticket/action'=>'/backend/controllers/client/ticket.php'];
if ($path === '/login') {
    // Bài thử trình duyệt chặn tên miền ngoài; dùng bản thư viện local mà giao diện thật đang cần.
    ob_start(static fn($html) => str_replace('https://code.jquery.com/jquery-3.7.1.min.js', '/assets/js/jquery.min.js', $html));
}
if (isset($routes[$path])) { require $root . $routes[$path]; exit; }
if (preg_match('~^/cpanel/ticket/view/(\d+)$~D', $path, $match)) {
    $_GET['id'] = $match[1]; require $root.'/frontend/pages/admin/ticket/view.php'; exit;
}
if ($path === '/console') {
    require $root . '/backend/bootstrap/init.php';
    // Console sản phẩm thật cho phép khách xem; quyền dữ liệu/tin nhắn vẫn do backend kiểm tra.
    require $root . '/frontend/layouts/app/header.php';
    echo '<main class="pc-container"><div class="pc-content"><h1>Console thử nghiệm</h1></div></main>';
    require $root . '/frontend/layouts/app/footer.php';
    exit;
}
if (in_array($path, ['/', '/home'], true)) {
    require $root . '/backend/bootstrap/init.php';
    $landingUrl = static fn($path) => vynx_url($path);
    $landingIsAuthenticated = !empty($user) && !empty($data_user);
    $landingAccountLabel = $landingIsAuthenticated ? (string)($data_user['name'] ?: $data_user['username']) : '';
    ?>
    <!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vynx support fixture</title>
    <link rel="stylesheet" href="/assets/css/landing.css"><link rel="stylesheet" href="/assets/css/landing-support-chat.css">
    </head><body class="vynx-landing-page"><main id="landing-main">
    <button type="button" data-support-chat-open aria-controls="landing-support-chat">Chat support<span data-support-chat-unread hidden></span></button>
    <a href="/login">Login</a><a href="/logout">Logout</a></main>
    <?php require $root . '/frontend/layouts/landing/support-chat.php'; ?>
    <script src="/assets/js/landing-support-chat.js"></script></body></html>
    <?php exit;
}
http_response_code(404); echo 'Route unavailable in isolated support-chat fixture';
