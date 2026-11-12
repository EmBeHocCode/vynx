<?php
declare(strict_types=1);

/**
 * Chỉ kiểm tra điều kiện trước khi chạy backend/migrations/20261007_financial_invoices_hardening.sql, không sửa dữ liệu.
 *
 * Các biến môi trường bắt buộc:
 * - VYNX_DB_HOST: máy chủ database
 * - VYNX_DB_NAME: tên database
 * - VYNX_DB_USER: tài khoản kết nối database
 * - VYNX_DB_PASS: mật khẩu kết nối, không ghi giá trị vào log
 *
 * Các thiết lập tùy chọn:
 * - VYNX_DB_PORT: cổng kết nối, mặc định 3306
 */

function env_required(string $name): string
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        fwrite(STDERR, "Missing required environment variable: {$name}\n");
        exit(2);
    }
    return trim($value);
}

$host = env_required('VYNX_DB_HOST');
$name = env_required('VYNX_DB_NAME');
$user = env_required('VYNX_DB_USER');
$pass = (string)getenv('VYNX_DB_PASS');
$port = (int)(getenv('VYNX_DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($host, $user, $pass, $name, $port);
$db->set_charset('utf8mb4');

$checks = [
    'schema_users_id_not_signed_int_pk_innodb' => "
        SELECT CASE WHEN EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS c
            WHERE c.TABLE_SCHEMA = DATABASE()
              AND c.TABLE_NAME = 'users'
              AND c.COLUMN_NAME = 'id'
              AND c.DATA_TYPE = 'int'
              AND c.COLUMN_TYPE NOT LIKE '%unsigned%'
              AND c.IS_NULLABLE = 'NO'
              AND EXISTS (
                  SELECT 1 FROM information_schema.TABLES t
                  WHERE t.TABLE_SCHEMA = DATABASE()
                    AND t.TABLE_NAME = 'users'
                    AND t.ENGINE = 'InnoDB'
              )
              AND EXISTS (
                  SELECT 1 FROM information_schema.KEY_COLUMN_USAGE k
                  WHERE k.TABLE_SCHEMA = DATABASE()
                    AND k.TABLE_NAME = 'users'
                    AND k.COLUMN_NAME = 'id'
                    AND k.CONSTRAINT_NAME = 'PRIMARY'
              )
        ) THEN 0 ELSE 1 END AS total
    ",
    'schema_tbl_invoices_user_id_not_signed_int' => "
        SELECT CASE WHEN EXISTS (
            SELECT 1
            FROM information_schema.COLUMNS c
            WHERE c.TABLE_SCHEMA = DATABASE()
              AND c.TABLE_NAME = 'tbl_invoices'
              AND c.COLUMN_NAME = 'user_id'
              AND c.DATA_TYPE = 'int'
              AND c.COLUMN_TYPE NOT LIKE '%unsigned%'
              AND c.IS_NULLABLE = 'NO'
        ) THEN 0 ELSE 1 END AS total
    ",
    'invoices_user_id_empty_or_nonnumeric' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE `user_id` IS NULL
           OR TRIM(`user_id`) = ''
           OR TRIM(`user_id`) NOT REGEXP '^[0-9]+$'
    ",
    'invoices_user_id_out_of_signed_int_range' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE TRIM(`user_id`) REGEXP '^[0-9]+$'
          AND (CAST(TRIM(`user_id`) AS UNSIGNED) = 0
            OR CAST(TRIM(`user_id`) AS UNSIGNED) > 2147483647)
    ",
    'invoices_orphan_user_id' => "
        SELECT COUNT(*) AS total
        FROM `invoices` i
        LEFT JOIN `users` u ON u.`id` = CAST(TRIM(i.`user_id`) AS UNSIGNED)
        WHERE TRIM(i.`user_id`) REGEXP '^[0-9]+$'
          AND u.`id` IS NULL
    ",
    'invoices_amount_empty_or_nondecimal' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE `amount` IS NULL
           OR TRIM(`amount`) = ''
           OR TRIM(`amount`) NOT REGEXP '^[0-9]+(\\\.[0-9]{1,2})?$'
    ",
    'invoices_amount_out_of_decimal_15_2_range' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE TRIM(`amount`) REGEXP '^[0-9]+(\\\.[0-9]{1,2})?$'
          AND CAST(TRIM(`amount`) AS DECIMAL(30,2)) > 9999999999999.99
    ",
    'invoices_create_time_empty_or_nonunix' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE `create_time` IS NULL
           OR TRIM(`create_time`) = ''
           OR TRIM(`create_time`) NOT REGEXP '^[0-9]+$'
    ",
    'invoices_create_time_out_of_range' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE TRIM(`create_time`) REGEXP '^[0-9]+$'
          AND (CAST(TRIM(`create_time`) AS UNSIGNED) = 0
            OR CAST(TRIM(`create_time`) AS UNSIGNED) > 32503680000)
    ",
    'invoices_trans_id_empty_or_too_long' => "
        SELECT COUNT(*) AS total
        FROM `invoices`
        WHERE `trans_id` IS NULL
           OR TRIM(`trans_id`) = ''
           OR CHAR_LENGTH(`trans_id`) > 255
    ",
    'invoices_trans_id_duplicates' => "
        SELECT COUNT(*) AS total
        FROM (
            SELECT CONVERT(`trans_id` USING utf8mb4) COLLATE utf8mb4_vietnamese_ci AS transaction_identity
            FROM `invoices`
            GROUP BY transaction_identity
            HAVING COUNT(*) > 1
        ) duplicate_invoices
    ",
    'tbl_invoices_orphan_user_id' => "
        SELECT COUNT(*) AS total
        FROM `tbl_invoices` ti
        LEFT JOIN `users` u ON u.`id` = ti.`user_id`
        WHERE u.`id` IS NULL
    ",
    'tbl_invoices_amount_out_of_decimal_15_0_range' => "
        SELECT COUNT(*) AS total
        FROM `tbl_invoices`
        WHERE `amount` < 0 OR `amount` > 999999999999999
    ",
];

$failed = false;
foreach ($checks as $name => $sql) {
    $result = $db->query($sql);
    $row = $result->fetch_assoc();
    $count = (int)($row['total'] ?? 0);
    echo $name . ': ' . $count . PHP_EOL;
    if ($count > 0) {
        $failed = true;
    }
}

$totals = [
    'invoices_count_sum' => "SELECT COUNT(*) AS count_rows, COALESCE(SUM(CAST(`amount` AS DECIMAL(30,2))), 0) AS sum_amount FROM `invoices`",
    'tbl_invoices_count_sum' => "SELECT COUNT(*) AS count_rows, COALESCE(SUM(`amount`), 0) AS sum_amount FROM `tbl_invoices`",
];

foreach ($totals as $name => $sql) {
    $result = $db->query($sql);
    $row = $result->fetch_assoc();
    echo $name . ': count=' . $row['count_rows'] . ', sum=' . $row['sum_amount'] . PHP_EOL;
}

if ($failed) {
    fwrite(STDERR, "Preflight failed. Fix data manually before applying the migration.\n");
    exit(1);
}

echo "Preflight passed.\n";
