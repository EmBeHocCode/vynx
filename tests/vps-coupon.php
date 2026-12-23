<?php
require dirname(__DIR__).'/backend/services/db.php';
require dirname(__DIR__).'/backend/services/vps_checkout.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function coupon_test_db(string $name): DB {
    if (!preg_match('/^vynx_test_coupon_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Test database guard');
    $connection = new mysqli('localhost',getenv('VYNX_TEST_DB_USER') ?: 'root',getenv('VYNX_TEST_DB_PASSWORD') ?: '',$name);
    $connection->set_charset('utf8mb4');
    $db = new DB(); $property = new ReflectionProperty(DB::class,'connect');
    $property->setAccessible(true); $property->setValue($db,$connection); return $db;
}
if (($argv[1]??'')==='--worker') {
    try {
        $db = coupon_test_db($argv[2]); $user = (int)$argv[3]; $key = 'coupon-race-'.$user;
        $quote = vynx_vps_coupon_quote($db,$user,'LAST',100,false);
        usleep(200000);
        try {
            vps_checkout_prepare($db,$key,$user,90,'test coupon','buy',0,hash('sha256',$key),
                ['payload'=>['coupon'=>'LAST']],fn($db)=>vynx_vps_coupon_reserve($db,$user,$key,$quote));
            echo 'reserved';
        } catch (VpsCheckoutException $error) { echo 'blocked'; }
        exit;
    } catch (Throwable $error) { fwrite(STDERR,get_class($error).': '.$error->getMessage()); exit(1); }
}
$name = 'vynx_test_coupon_'.bin2hex(random_bytes(8)); $admin = null; $created = false;
try {
    $admin = new mysqli('localhost',getenv('VYNX_TEST_DB_USER') ?: 'root',getenv('VYNX_TEST_DB_PASSWORD') ?: '');
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created = true; $admin->select_db($name);
    foreach (['database/schema.sql','backend/migrations/20261007_vps_checkout.sql',
              'backend/migrations/20261007_vps_demo.sql','backend/migrations/20261007_vps_reconciliation.sql'] as $file) {
        $admin->multi_query(file_get_contents(dirname(__DIR__).'/'.$file));
        do { if ($result=$admin->store_result()) $result->free(); } while ($admin->more_results() && $admin->next_result());
    }
    $admin->query("INSERT INTO users (id,username,password,email,money,level,create_date) VALUES (1,'one','fake','one@example.invalid',1000,'user',NOW()),(2,'two','fake','two@example.invalid',1000,'user',NOW())");
    $admin->query("INSERT INTO tbl_coupons (code,amount,used,discount,createdate,updatedate,`min`,`max`) VALUES ('LAST',1,0,10,NOW(),NOW(),1,1000)");
    $workers = [];
    foreach ([1,2] as $user) {
        $process = proc_open([PHP_BINARY,'-d','mysqli.default_port='.ini_get('mysqli.default_port'),__FILE__,'--worker',$name,(string)$user], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__),null,['bypass_shell'=>true]);
        if (!is_resource($process)) throw new RuntimeException('Cannot start coupon worker');
        fclose($pipes[0]); $workers[] = [$process,$pipes];
    }
    $results = [];
    foreach ($workers as [$process,$pipes]) {
        $results[] = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process)!==0) throw new RuntimeException('Worker: '.$error);
    }
    sort($results);
    if ($results !== ['blocked','reserved']) throw new RuntimeException('Last coupon used more than once');
    $total = $admin->query('SELECT SUM(money) AS n FROM users')->fetch_assoc()['n'];
    $usages = $admin->query('SELECT COUNT(*) AS n FROM tbl_coupon_used')->fetch_assoc()['n'];
    if ($total != 1910 || $usages != 1) throw new RuntimeException('Wallet/coupon race inconsistent');
    echo "PASS: Hai kết nối mua cùng lượt mã cuối: chỉ một đơn giữ tiền và tiêu mã.\n";
    $db = coupon_test_db($name);
    $order = $db->get_row_safe('SELECT * FROM vps_checkout');
    $db->query_safe("UPDATE vps_checkout SET status='sending' WHERE operation_key=?",[$order['operation_key']]);
    vps_checkout_settle($db,$order['operation_key'],(int)$order['user_id'],false,['status'=>'error','msg'=>'test rejection']);
    vps_checkout_settle($db,$order['operation_key'],(int)$order['user_id'],false,['status'=>'error','msg'=>'test rejection']);
    if ($db->get_row_safe('SELECT SUM(money) AS n FROM users')['n']!=2000
        || $db->get_row_safe('SELECT used FROM tbl_coupons')['used']!=0
        || $db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_coupon_used')['n']!=0) throw new RuntimeException('Refund replay inconsistent');
    echo "PASS: Hoàn tiền gửi lại: trả lượt mã và tiền đúng một lần.\n";
    echo "2/2 đạt; chỉ database tạm.\n";
} catch (Throwable $error) { fwrite(STDERR,'FAIL: '.$error->getMessage().PHP_EOL); exit(1); }
finally { if ($created && $admin) $admin->query("DROP DATABASE `$name`"); }
