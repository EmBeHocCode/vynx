<?php
require __DIR__ . '/backend/bootstrap/init.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/fixture') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $_SESSION = ['csrf_token' => 'fixture-csrf', 'scenario' => $_POST['scenario'] ?? 'normal'];
    }
    header('Content-Type: application/json');
    echo json_encode(['authenticated' => !empty($_SESSION['auth_user_id']),
        'pending' => isset($_SESSION['pending_2fa']), 'oauthState' => $_SESSION['google_oauth_state'] ?? null]);
    exit;
}
if ($path === '/model/login') { require __DIR__ . '/backend/controllers/client/login.php'; exit; }
if ($path === '/model/authenticator') { require __DIR__ . '/backend/controllers/client/authenticator.php'; exit; }
if ($path === '/login/google') { require __DIR__ . '/backend/controllers/client/google.php'; exit; }
if (str_starts_with($path, '/customer/') && !$user) { new Redirect('/login'); exit; }
if ($path === '/login' && $user) {
    new Redirect(vynx_profile_login_redirect($data_user, vynx_login_return_target($_GET['next'] ?? null))); exit;
}
http_response_code(404);
