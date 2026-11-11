<?php
// VYNX-FEATURE: AI_ACCOUNT | CLI cấp danh tính bot từ file mật khẩu nằm ngoài webroot; không nhận mật khẩu trong URL/argv hoặc in ra console.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$argument = $argv[1] ?? '';
if (!str_starts_with($argument, '--password-file=')) exit("Usage: php scripts/provision-meow-account.php --password-file=PRIVATE_PATH\n");
$file = realpath(substr($argument, strlen('--password-file=')));
$rootPath = str_replace('\\', '/', realpath($root));
if (!$file || !is_file($file) || str_starts_with(strtolower(str_replace('\\', '/', $file)), strtolower($rootPath . '/'))) {
    fwrite(STDERR, "Password file must exist outside the project/webroot.\n"); exit(1);
}
try {
    require $root . '/config.php';
    require $root . '/backend/services/db.php';
    require $root . '/backend/services/ai_account.php';
    $db = new DB();
    $db->query('SET NAMES utf8mb4');
    $db->query("SET time_zone='+07:00'");
    $password = rtrim((string)file_get_contents($file), "\r\n");
    $id = vynx_ai_account_provision($db, $password);
    // Kết quả chỉ trả ID/username/role; mapping bot được service kiểm trong transaction, không tự phong admin cho bot.
    unset($password);
    echo json_encode(['status'=>'success','username'=>'meow-ai','role'=>'ai_bot','user_id'=>$id]), "\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Provision refused: ' . get_class($error) . ". Check migration/username collision privately.\n"); exit(1);
}
