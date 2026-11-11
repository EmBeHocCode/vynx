<?php
// VYNX-FEATURE: SOURCE_AUDIT | Công cụ kiểm file đích RewriteRule tĩnh và PHP -l; không gửi request nghiệp vụ, không nạp bootstrap hay ghi DB.

declare(strict_types=1);

$root = dirname(__DIR__);
$strict = in_array('--strict', $argv, true);
$missingRoutes = [];
$syntaxErrors = [];
$phpCount = 0;

$rewriteLines = file($root . DIRECTORY_SEPARATOR . '.htaccess', FILE_IGNORE_NEW_LINES) ?: [];
// Route có biến hoặc URL ngoài không được kết luận từ kiểm tồn tại file; --strict làm thiếu target tĩnh thành exit code lỗi.
foreach ($rewriteLines as $lineNumber => $line) {
    if (!preg_match('/^\s*RewriteRule\s+\S+\s+(\S+)/', $line, $matches)) {
        continue;
    }

    $target = $matches[1];
    if ($target === '-' || str_contains($target, '$') || preg_match('#^https?://#i', $target)) {
        continue;
    }

    $file = explode('?', $target, 2)[0];
    if ($file !== '' && !is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file))) {
        $missingRoutes[] = sprintf('.htaccess:%d -> %s', $lineNumber + 1, $file);
    }
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile() || strtolower($fileInfo->getExtension()) !== 'php') {
        continue;
    }

    $relativePath = str_replace('\\', '/', substr($fileInfo->getPathname(), strlen($root) + 1));
    if (str_starts_with($relativePath, 'vendor/')) {
        continue;
    }

    $phpCount++;
    $command = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($fileInfo->getPathname()) . ' 2>&1';
    exec($command, $output, $exitCode);
    if ($exitCode !== 0) {
        $syntaxErrors[] = $relativePath . ': ' . implode(' ', $output);
    }
    $output = [];
}

echo "Vynx project audit\n";
echo "- PHP files checked: {$phpCount}\n";
echo '- PHP syntax errors: ' . count($syntaxErrors) . "\n";
echo '- Missing static rewrite targets: ' . count($missingRoutes) . "\n";

foreach ($syntaxErrors as $error) {
    echo "  [ERROR] {$error}\n";
}

foreach ($missingRoutes as $route) {
    echo "  [WARN] {$route}\n";
}

if ($syntaxErrors !== [] || ($strict && $missingRoutes !== [])) {
    exit(1);
}

