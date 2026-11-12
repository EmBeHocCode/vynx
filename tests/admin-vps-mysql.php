<?php
// Chỉ dùng bộ dữ liệu thử tạm; không nạp cấu hình ứng dụng hoặc gọi nhà cung cấp.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/admin_vps_catalog.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$name = 'vynx_test_catalog_' . bin2hex(random_bytes(8));
$created = false;
$connection = null;
$db = null;
$checks = [];
try {
    $connection = new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '', '', (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
    if (!preg_match('/^vynx_test_catalog_[a-f0-9]{16}$/D', $name)) throw new RuntimeException('Invalid fixture database');
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $created = true;
    $connection->select_db($name);
    $connection->query('CREATE TABLE options (`key` VARCHAR(100) PRIMARY KEY, `value` VARCHAR(100)) ENGINE=InnoDB');
    $connection->query('CREATE TABLE tbl_cloudvps_packages (id INT PRIMARY KEY, status INT) ENGINE=InnoDB');
    $connection->query('CREATE TABLE tbl_cloudvps (id INT PRIMARY KEY, status VARCHAR(20)) ENGINE=InnoDB');
    $connection->query("INSERT INTO options VALUES ('vps_addon_cpu_price','30000'),('system_fixture','unchanged')");
    $connection->query('INSERT INTO tbl_cloudvps_packages VALUES (7,1)');
    $connection->query("INSERT INTO tbl_cloudvps VALUES (7,'active')");
    $db = new DB();
    $property = new ReflectionProperty(DB::class, 'connect');
    $property->setAccessible(true);
    $property->setValue($db, $connection);
    $user = ['id' => 1, 'level' => 'admin'];
    $post = ['csrf_token' => 'fixture', 'SaveSettings' => '', 'vps_addon_cpu_price' => '40000', 'vps_addon_ram_price' => '20000', 'vps_addon_disk_price' => '0'];
    vynx_admin_vps_save_addons($db, $user, $post, 'fixture');
    $checks['addon inserts and updates commit on real InnoDB'] = (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM options')['n'] === 4 && $db->site('vps_addon_cpu_price') === '40000' && $db->site('vps_addon_disk_price') === '0';
    $checks['unrelated configuration is unchanged'] = $db->site('system_fixture') === 'unchanged';
    $connection->query("CREATE TRIGGER reject_ram BEFORE UPDATE ON options FOR EACH ROW BEGIN IF NEW.`key` = 'vps_addon_ram_price' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fixture failure'; END IF; END");
    try {
        vynx_admin_vps_save_addons($db, $user, array_replace($post, ['vps_addon_cpu_price' => '50000', 'vps_addon_ram_price' => '25000']), 'fixture');
        $checks['second write failure rolls back first write'] = false;
    } catch (Throwable $error) {
        $checks['second write failure rolls back first write'] = $db->site('vps_addon_cpu_price') === '40000' && $db->site('vps_addon_ram_price') === '20000';
    }
    $request = ['id' => '7', 'status' => '0', 'csrf_token' => 'fixture'];
    vynx_admin_vps_set_plan_status($db, $user, $request, 'fixture');
    $checks['only the package catalog status changes'] = (int)$db->get_row_safe('SELECT status FROM tbl_cloudvps_packages WHERE id = ?', [7])['status'] === 0 && $db->get_row_safe('SELECT status FROM tbl_cloudvps WHERE id = ?', [7])['status'] === 'active';
    vynx_admin_vps_set_plan_status($db, $user, $request, 'fixture');
    $checks['repeated visibility save succeeds without changing service'] = $db->get_row_safe('SELECT status FROM tbl_cloudvps WHERE id = ?', [7])['status'] === 'active';
    $connection->query("CREATE TRIGGER reject_catalog BEFORE UPDATE ON tbl_cloudvps_packages FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fixture failure'");
    try {
        vynx_admin_vps_set_plan_status($db, $user, array_replace($request, ['status' => '1']), 'fixture');
        $checks['catalog database failure is rejected and rolled back'] = false;
    } catch (Throwable $error) {
        $checks['catalog database failure is rejected and rolled back'] = (int)$db->get_row_safe('SELECT status FROM tbl_cloudvps_packages WHERE id = ?', [7])['status'] === 0;
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Catalog fixture failed: ' . get_class($error) . ' (code ' . $error->getCode() . '). No application config loaded.' . PHP_EOL);
    $checks['fixture completed'] = false;
} finally {
    if ($created && $connection && preg_match('/^vynx_test_catalog_[a-f0-9]{16}$/D', $name)) {
        $connection->query("DROP DATABASE `$name`");
    }
}
foreach ($checks as $label => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
