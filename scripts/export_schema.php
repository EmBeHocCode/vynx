<?php
// VYNX-FEATURE: DATABASE_SCHEMA_EXPORT | Đọc dump local riêng và ghi schema.sql sau bỏ INSERT; không kết nối hoặc restore DB.
// Đây là lọc theo dòng, chưa phải bộ kiểm secret tổng quát; artifact cần được rà trước commit, không đưa dump nguồn lên Git.

declare(strict_types=1);

$root = dirname(__DIR__);
$source = $root . DIRECTORY_SEPARATOR . 'dichvulight.com.sql';
$outputDirectory = $root . DIRECTORY_SEPARATOR . 'database';
$target = $outputDirectory . DIRECTORY_SEPARATOR . 'schema.sql';

if (!is_file($source)) {
    fwrite(STDERR, "Source SQL dump not found: {$source}\n");
    exit(1);
}

if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    fwrite(STDERR, "Cannot create output directory: {$outputDirectory}\n");
    exit(1);
}

$lines = file($source);
if ($lines === false) {
    fwrite(STDERR, "Cannot read source SQL dump.\n");
    exit(1);
}

$result = [
    "-- Vynx database schema (structure only)\n",
    "-- Generated from the private local dump by scripts/export_schema.php.\n",
    "-- Contains no INSERT statements, credentials or production records.\n\n",
];
$insideInsert = false;

foreach ($lines as $line) {
    $trimmed = trim($line);

    if (!$insideInsert && preg_match('/^INSERT\s+INTO\s+/i', $trimmed)) {
        $insideInsert = !str_ends_with($trimmed, ';');
        continue;
    }

    if ($insideInsert) {
        if (str_ends_with($trimmed, ';')) {
            $insideInsert = false;
        }
        continue;
    }

    $line = preg_replace('/,\s*AUTO_INCREMENT=\d+/i', '', $line);
    $result[] = $line;
}

if (file_put_contents($target, implode('', $result)) === false) {
    fwrite(STDERR, "Cannot write sanitized schema: {$target}\n");
    exit(1);
}

echo "Sanitized schema written to database/schema.sql\n";

