<?php
// Chỉ tạo DB ngẫu nhiên local, không nạp config/webhook hay gọi nhà cung cấp.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$name='vynx_test_catalog_'.bin2hex(random_bytes(8));$admin=null;$created=false;$checks=[];
try{
    $testUser=getenv('VYNX_TEST_DB_USER') ?: 'root';$testPassword=getenv('VYNX_TEST_DB_PASSWORD') ?: '';
    $admin=new mysqli('localhost',$testUser,$testPassword);$admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);
    $admin->query('CREATE TABLE tbl_cloudvps_packages (id INT AUTO_INCREMENT PRIMARY KEY,product_id INT UNIQUE,name VARCHAR(100),cpu INT,ram INT,disk INT,price_1_month INT,status INT,local_catalog INT) ENGINE=InnoDB');
    $admin->query('CREATE TABLE whm_info (id INT PRIMARY KEY,status INT) ENGINE=InnoDB');$admin->query('INSERT INTO whm_info VALUES (1,1)');
    $admin->query('CREATE TABLE hosting_packages (id INT AUTO_INCREMENT PRIMARY KEY,whm_id INT,package_name VARCHAR(100) UNIQUE,name VARCHAR(100),disk_quota INT,bandwidth_limit BIGINT,max_subdomains INT,max_parked_domains INT,max_addon_domains INT,price INT,status INT,description TEXT) ENGINE=InnoDB');
    $admin->query('CREATE TABLE users (id INT PRIMARY KEY,money INT)');$admin->query('INSERT INTO users VALUES (1,123456)');
    for($i=1;$i<=6;$i++)$admin->query("INSERT INTO tbl_cloudvps_packages (product_id,name,cpu,ram,disk,price_1_month,status,local_catalog) VALUES (".(900000+$i).",'Fixture VPS',1,1,20,30000,1,1)");
    for($i=1;$i<=5;$i++)$admin->query("INSERT INTO hosting_packages (whm_id,package_name,name,disk_quota,bandwidth_limit,max_subdomains,max_parked_domains,max_addon_domains,price,status,description) VALUES (1,'fixture$i','Fixture Hosting',1000,10000,10,10,10,10000,1,'')");
    define('username',$testUser);define('password',$testPassword);define('database',$name);
    require dirname(__DIR__).'/backend/services/db.php';require dirname(__DIR__).'/backend/services/presentation_catalog.php';$db=new DB();
    $dry=vynx_presentation_catalog_expand($db);$checks['dry run plans exactly two VPS and one Hosting']=$dry['vps_add']===2&&$dry['hosting_add']===1&&!$dry['applied'];
    $applied=vynx_presentation_catalog_expand($db,true);$checks['apply reaches eight VPS and six Hosting']=$applied['vps_after']===8&&$applied['hosting_after']===6&&count($applied['vps_added_ids'])===2&&count($applied['hosting_added_ids'])===1;
    $again=vynx_presentation_catalog_expand($db,true);$checks['running again cannot add duplicate products']=$again['vps_added_ids']===[]&&$again['hosting_added_ids']===[];
    $hosting=$db->get_row_safe('SELECT * FROM hosting_packages WHERE package_name=?',['vynx_demo_plus']);$checks['new Hosting is explicitly showcase and has factual quotas']=vynx_hosting_package_is_showcase($hosting)&&(int)$hosting['disk_quota']===20000&&(int)$hosting['bandwidth_limit']===100000;
    $checks['ordinary existing Hosting is not reclassified']=!vynx_hosting_package_is_showcase(['package_name'=>'ak1']);
    $checks['catalog seeding cannot credit or debit account money']=(int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===123456;
    $admin->query('DELETE FROM tbl_cloudvps_packages WHERE product_id=900008');$admin->query('UPDATE tbl_cloudvps_packages SET local_catalog=0 WHERE product_id=900007');
    try{vynx_presentation_catalog_expand($db,true);$checks['reserved product collision is never overwritten']=false;}catch(DomainException $error){$checks['reserved product collision is never overwritten']=$db->get_row_safe('SELECT name FROM tbl_cloudvps_packages WHERE product_id=900007')['name']==='VPS Scale';}
}catch(Throwable $error){$checks['suite completed: '.$error->getMessage()]=false;}
finally{if($created&&$admin&&preg_match('/^vynx_test_catalog_[a-f0-9]{16}$/D',$name))$admin->query("DROP DATABASE `$name`");}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
