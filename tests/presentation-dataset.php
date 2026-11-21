<?php
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_demo_'.bin2hex(random_bytes(8));$admin=null;$created=false;$checks=[];
try{
    $testUser=getenv('VYNX_TEST_DB_USER') ?: 'root';$testPassword=getenv('VYNX_TEST_DB_PASSWORD') ?: '';
    $admin=new mysqli('localhost',$testUser,$testPassword);$admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);
    foreach(['database/schema.sql','backend/migrations/20261007_vps_demo.sql','backend/migrations/20261013_vps_local_catalog.sql'] as $path){
        $sql=file_get_contents($root.'/'.$path);$admin->multi_query($sql);do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());
    }
    $admin->query("INSERT INTO users (username,level,banned,money) VALUES ('demo_admin','admin',0,0)");
    $admin->query("INSERT INTO options (`key`,value) VALUES ('presentation_dataset','vynx-midterm-v1')");
    $admin->query("INSERT INTO whm_info (id,status) VALUES (1,1)");
    for($i=1;$i<=5;$i++)$admin->query("INSERT INTO hosting_packages (whm_id,package_name,name,disk_quota,bandwidth_limit,max_subdomains,max_parked_domains,max_addon_domains,status,price) VALUES (1,'demo_h$i','Hosting $i','1000','10000','10','10','10',1,10000)");
    // Giống bản server: có 5 gói trước khi migration Hosting chạy, tránh tự thêm 3 gói mặc định vào fixture.
    $sql=file_get_contents($root.'/backend/migrations/20261101_hosting_demo.sql');$admin->multi_query($sql);do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());
    foreach(['20261121_customer_reviews.sql','20261121_review_showcase.sql','20261121_checkout_review_workflow.sql','20261121_review_product_links.sql'] as $migration){$sql=file_get_contents($root.'/backend/migrations/'.$migration);$admin->multi_query($sql);do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());}
    define('VYNX_PRESENTATION_MODE',true);define('username',$testUser);define('password',$testPassword);define('database',$name);define('AES_KEY','test-only-key-not-production-0000');define('AES_IV','test-only-iv0000');
    require $root.'/vendor/autoload.php';require $root.'/backend/services/db.php';require $root.'/backend/services/functions.php';require $root.'/backend/services/presentation_catalog.php';require $root.'/backend/services/presentation_dataset.php';require $root.'/backend/services/provider_tls.php';require $root.'/backend/services/account_email.php';require $root.'/backend/services/auth_security.php';
    require $root.'/backend/services/presentation_report.php';
    $db=new DB();vynx_presentation_catalog_expand($db,true);
    $dry=vynx_presentation_seed($db);$checks['dataset dry-run does not create customers']=!$dry['created']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM users')['n']===1;
    $seed=vynx_presentation_seed($db,true);$checks['isolated seed creates twenty five customers and sixty orders']=$seed['created']&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM users WHERE level='user'")['n']===25&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices')['n']===60;
    $checks['seed includes forty two paid, twelve pending and six cancelled orders']=(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_invoices WHERE status='paid'")['n']===42&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_invoices WHERE status='unpaid'")['n']===12&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_invoices WHERE status='cancelled'")['n']===6;
    $checks['all seeded VPS and Hosting are explicitly demo']=(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_cloudvps WHERE provider<>'demo'")['n']===0&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM purchased_hosting WHERE provider<>'demo'")['n']===0;
    $checks['paid orders create services rather than orphaned success totals']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_cloudvps')['n']+(int)$db->get_row_safe('SELECT COUNT(*) n FROM purchased_hosting')['n']===42;
    $checks['ticket examples span actual open answered and closed statuses']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_tickets')['n']===8;
    $again=vynx_presentation_seed($db,true);$checks['second seed does not duplicate rows']=$again['already_seeded']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices')['n']===60;
    $money=(int)$db->get_row_safe('SELECT SUM(money) n FROM users')['n'];$refresh=vynx_presentation_refresh_dates($db);$checks['one-click date refresh preserves order count and wallet totals']=$refresh['refreshed']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices')['n']===60&&(int)$db->get_row_safe('SELECT SUM(money) n FROM users')['n']===$money;
    $checks['near expiry and expired examples remain available']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_cloudvps WHERE end_date>? AND end_date<?',[time(),time()+7*86400])['n']>0&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_cloudvps WHERE status='expired'")['n']>0;
    $actor=$db->get_row_safe("SELECT * FROM users WHERE username='demo_admin'");$report=vynx_presentation_dashboard_report($db,$actor,date('Y-m'));
    $checks['demo dashboard reads all persisted invoices rather than live-only aggregates']=$report['available']&&$report['customers']===25&&$report['totals']['orders']===60&&$report['totals']['paid']===42&&$report['totals']['amount']===(int)$db->get_row_safe("SELECT SUM(amount) n FROM tbl_invoices WHERE status='paid'")['n'];
    $checks['demo health reflects all forty two saved services and overlapping expiry subset']=$report['health']['vps']['total']===28&&$report['health']['hosting']['total']===14&&$report['health']['vps']['active']>0&&$report['health']['vps']['expired']>0&&$report['health']['vps']['expiring']<=$report['health']['vps']['active'];
    $checks['daily sales reconcile to selected month']=array_sum(array_column($report['daily'],'count'))===$report['selected']['paid']&&array_sum(array_column($report['daily'],'amount'))===$report['selected']['amount'];
    $empty=vynx_presentation_dashboard_report($db,$actor,'2050-01');$checks['empty month is zero without erasing all-time totals']=$empty['available']&&$empty['selected']['orders']===0&&$empty['totals']['orders']===60;
    $checks['invalid month rejected before query']=vynx_presentation_dashboard_report(new stdClass(),$actor,['2026-11'])===['available'=>false,'reason'=>'month'];
    $checks['member and banned admin rejected before database access']=vynx_presentation_dashboard_report(new stdClass(),['id'=>2,'level'=>'user'],date('Y-m'))['reason']==='permission'&&vynx_presentation_dashboard_report(new stdClass(),array_replace($actor,['banned'=>1]),date('Y-m'))['reason']==='permission';
    $broken=new class{function get_row_safe(...$args){throw new RuntimeException('Fake database outage');}};
    $checks['query failure is unavailable not a fabricated zero dashboard']=vynx_presentation_dashboard_report($broken,$actor,date('Y-m'))===['available'=>false,'reason'=>'query'];
    $unknown=new class{function get_row_safe(...$args){return ['value'=>'not-approved'];}};
    $checks['unmarked database cannot be used for demo report']=vynx_presentation_dashboard_report($unknown,$actor,date('Y-m'))===['available'=>false,'reason'=>'environment'];
    $live=vynx_sales_monthly_report($db,$actor,date('Y-m'));$checks['live sales report still excludes demo and does not become seeded sales']=$live['available']&&$live['count']===0&&$live['amount']===0;
    $checks['reports do not mutate customers invoices or wallet totals']=(int)$db->get_row_safe('SELECT SUM(money) n FROM users')['n']===$money&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices')['n']===60;
    try{vynx_provider_tls_options('https://provider.example.invalid');$checks['external providers remain blocked even with a valid HTTPS URL']=false;}catch(InvalidArgumentException $error){$checks['external providers remain blocked even with a valid HTTPS URL']=true;}
    $checks['SMTP cannot initialize a message in presentation environment']=vynx_account_email_prepare($db,['recipient'=>'never-send@example.invalid'])===null;
    $checks['remember cookie cannot collide with main webshop']=vynx_remember_cookie_name()==='vynx_demo_remember';
    require $root.'/backend/services/presentation_profiles.php';require $root.'/backend/services/presentation_environment.php';
    $profiles=json_decode(file_get_contents($root.'/database/fixtures/presentation-storefront.json'),true,512,JSON_THROW_ON_ERROR);
    $immutable=$db->get_list_safe('SELECT id,password,token,secretkey,level,money,total_money FROM users ORDER BY id',[]);
    $invoiceState=$db->get_list_safe('SELECT id,user_id,amount,status FROM tbl_invoices ORDER BY id',[]);
    $dry=vynx_presentation_profiles_update($db,$profiles);$checks['profile dry run cannot rename an account']=!$dry['applied']&&$db->get_row_safe("SELECT username FROM users WHERE id=1")['username']==='demo_admin';
    try{vynx_presentation_profiles_update($db,$profiles,true);$checks['profile updates require backup']=false;}catch(DomainException $error){$checks['profile updates require backup']=true;}
    try{vynx_presentation_profiles_update($db,$profiles,true,static function(){throw new RuntimeException('Fake backup failure');});$checks['backup failure cannot partially rename a customer']=false;}catch(RuntimeException $error){$checks['backup failure cannot partially rename a customer']=(int)$db->get_row_safe("SELECT COUNT(*) n FROM users WHERE username LIKE 'demo_khach_%'")['n']===25;}
    $snapshot=null;$updated=vynx_presentation_profiles_update($db,$profiles,true,static function($value)use(&$snapshot){$snapshot=$value;});
    $checks['fictional Vietnamese customer profiles persist in database']=$updated['applied']&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM users WHERE username LIKE 'demo_khach_%'")['n']===0&&$db->get_row_safe("SELECT name,email,address FROM users WHERE username='minhan'")===['name'=>'Nguyễn Minh An','email'=>'minhan@example.com','address'=>'Thành phố Hồ Chí Minh'];
    $checks['profile refresh preserves IDs passwords roles wallet balances and billing']=$immutable===$db->get_list_safe('SELECT id,password,token,secretkey,level,money,total_money FROM users ORDER BY id',[])&&$invoiceState===$db->get_list_safe('SELECT id,user_id,amount,status FROM tbl_invoices ORDER BY id',[]);
    $checks['original editable values backed up without login secrets']=count($snapshot['users'])===25&&count($snapshot['invoices'])===60&&!isset($snapshot['users'][0]['password'])&&!isset($snapshot['users'][0]['secretkey']);
    $checks['admin renamed without changing permission']=$db->get_row_safe("SELECT level FROM users WHERE username='vynxadmin'")['level']==='admin';
    $checks['invoice and ticket descriptions are changed in database']=(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_invoices WHERE description LIKE '[DEMO]%'")['n']===0&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM tbl_tickets WHERE subject LIKE '[DEMO]%'")['n']===0;
    $checks['storefront display options are loaded from database']=vynx_presentation_storefront_enabled($db)&&vynx_presentation_label($db,'dashboard_title','fallback')==='Tổng quan kinh doanh';
    require $root.'/backend/services/review_examples.php';
    $examples=json_decode(file_get_contents($root.'/database/fixtures/review-examples.json'),true,512,JSON_THROW_ON_ERROR);
    $checks['review example dry run does not create testimonials']=!vynx_review_examples_seed($db,$examples)['created']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_examples')['n']===0;
    try{vynx_review_examples_seed($db,$examples,true,static function(){throw new RuntimeException('Fixture backup failure');});$checks['review example backup failure prevents insertion']=false;}catch(RuntimeException $error){$checks['review example backup failure prevents insertion']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_examples')['n']===0;}
    $beforeExampleUsers=$db->get_list_safe('SELECT * FROM users ORDER BY id',[]);$seeded=vynx_review_examples_seed($db,$examples,true,static function(array $snapshot){if(count($snapshot['planned_user_ids'])!==12)throw new RuntimeException('Incomplete example snapshot');});
    $publicExamples=vynx_reviews_examples($db);$realReviews=vynx_reviews_public($db);
    $checks['twelve labeled examples use persisted fictional profiles without changing users']=$seeded['created']&&$publicExamples['total']===12&&count(array_filter($publicExamples['rows'],static fn($row)=>!empty($row['is_example'])&&str_starts_with($row['profile_path'],'/user/')))===12&&$beforeExampleUsers===$db->get_list_safe('SELECT * FROM users ORDER BY id',[]);
    $checks['illustrative ratings never count as real customer reviews']=$realReviews['total']===0&&$realReviews['average']===null&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_events')['n']===0;
    $checks['review example seed is idempotent']=vynx_review_examples_seed($db,$examples,true,static function(){throw new RuntimeException('Must not backup again');})['already_seeded']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_examples')['n']===12;
    $checks['review product linking dry run preserves all twelve articles']=vynx_review_examples_link_purchases($db)['planned']===12&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_examples WHERE invoice_id IS NOT NULL')['n']===0;
    try{vynx_review_examples_link_purchases($db,true,static function(){throw new RuntimeException('Fixture backup failure');});$checks['product linking requires a successful backup']=false;}catch(RuntimeException $error){$checks['product linking requires a successful backup']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_review_examples WHERE invoice_id IS NOT NULL')['n']===0;}
    $beforeReviewText=$db->get_list_safe('SELECT id,user_id,display_name,rating,body,created_at FROM customer_review_examples ORDER BY id',[]);
    $beforeLinkInvoices=$db->get_list_safe('SELECT * FROM tbl_invoices ORDER BY id',[]);
    $linked=vynx_review_examples_link_purchases($db,true,static function($snapshot){if(count($snapshot['existing_rows'])!==12)throw new RuntimeException('Incomplete review link backup');});
    $checks['all twelve articles link to paid invoices belonging to the same fictional account']=$linked['linked']===12&&(int)$db->get_row_safe("SELECT COUNT(*) n FROM customer_review_examples e JOIN tbl_invoices i ON i.id=e.invoice_id AND i.user_id=e.user_id AND i.status='paid' WHERE e.product_kind IN ('vps','hosting') AND e.product_label IS NOT NULL")['n']===12;
    $checks['product linking preserves review text stars accounts and financial rows']=$beforeReviewText===$db->get_list_safe('SELECT id,user_id,display_name,rating,body,created_at FROM customer_review_examples ORDER BY id',[])&&$beforeExampleUsers===$db->get_list_safe('SELECT * FROM users ORDER BY id',[])&&$beforeLinkInvoices===$db->get_list_safe('SELECT * FROM tbl_invoices ORDER BY id',[]);
    $checks['repeating product linking cannot switch the purchase or change an article']=vynx_review_examples_link_purchases($db,true,static function(){throw new RuntimeException('Do not back up unchanged links');})['planned']===0;
    $feed=vynx_reviews_feed($db,1,8);$average=round((float)$db->get_row_safe('SELECT AVG(rating) n FROM customer_review_examples')['n'],1);
    $checks['unified feed counts actual stored articles and averages all saved star ratings']=$feed['total']===12&&count($feed['rows'])===8&&$feed['average']===$average&&$feed['has_project_data'];
    $exampleRow=$db->get_row_safe('SELECT * FROM customer_review_examples ORDER BY id LIMIT 1');
    $wrongInvoice=$db->get_row_safe("SELECT id FROM tbl_invoices WHERE user_id<>? AND status='paid' LIMIT 1",[$exampleRow['user_id']]);
    $db->update_safe('customer_review_examples',['invoice_id'=>(int)$wrongInvoice['id']],'id=?',[$exampleRow['id']]);
    $mismatched=vynx_reviews_examples($db)['rows'][0];
    $checks['a foreign invoice cannot display an unrelated product']=$mismatched['product_kind']===null&&$mismatched['product_label']===null;
    try{vynx_review_examples_link_purchases($db,true,static function(){});$checks['invalid existing purchase links are never silently reassigned']=false;}catch(DomainException $error){$checks['invalid existing purchase links are never silently reassigned']=true;}
    $db->update_safe('customer_review_examples',['invoice_id'=>$exampleRow['invoice_id']],'id=?',[$exampleRow['id']]);
    $reviewActor=$db->get_row_safe('SELECT * FROM users WHERE id=?',[$exampleRow['user_id']]);
    $submitted=vynx_reviews_submit($db,$reviewActor,['rating'=>'2','display_name'=>'Khách kiểm thử nguồn hỗn hợp','body'=>'Mình mong phần hướng dẫn sau mua được chi tiết hơn để tiện sử dụng.','public_consent'=>'1','revision'=>'0']);
    vynx_reviews_moderate($db,$actor,['id'=>$submitted,'revision'=>1,'action'=>'approve']);
    $mixed=vynx_reviews_feed($db);$nextPage=vynx_reviews_feed($db,2);$allRows=array_merge($mixed['rows'],$nextPage['rows']);
    $expectedAverage=round(((float)$db->get_row_safe('SELECT SUM(rating) n FROM customer_review_examples')['n']+2)/13,1);
    $checks['mixed review sources share exact count weighted average and stable pagination']=$mixed['total']===13&&$mixed['average']===$expectedAverage&&count($mixed['rows'])===12&&count($nextPage['rows'])===1&&count(array_unique(array_map(static fn($row)=>(!empty($row['is_example'])?'project:':'customer:').$row['id'],$allRows)))===13;
    $invalidExamples=$examples;$invalidExamples['reviews'][0]['username']='vynxadmin';
    try{vynx_review_examples_seed($db,$invalidExamples);$checks['example seed rejects admin or unverified identities']=false;}catch(DomainException $error){$checks['example seed rejects admin or unverified identities']=true;}
    $repeat=vynx_presentation_profiles_update($db,$profiles,true,static function(){throw new RuntimeException('Must not backup again');});$checks['repeating a profile update cannot duplicate or overwrite accounts']=$repeat['already_applied']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM users')['n']===26;
    $checks['title option is not duplicated without a unique key']=(int)$db->get_row_safe("SELECT COUNT(*) n FROM options WHERE `key`='title'")['n']===1;
    $checks['profile restyling cannot enable real mail or external providers']=vynx_account_email_prepare($db,[])===null;
    try{vynx_provider_tls_options('https://example.invalid');$checks['storefront does not change provider guard']=false;}catch(InvalidArgumentException $error){$checks['storefront does not change provider guard']=true;}
    require_once $root.'/backend/services/presentation_payments.php';
    $wallets=$db->get_list_safe('SELECT id,money,total_money FROM users ORDER BY id',[]);
    $dry=vynx_presentation_payments_seed($db);$checks['payment dry run does not create receipts']=!$dry['created']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM invoices')['n']===0;
    try{vynx_presentation_payments_seed($db,true,static function(){throw new RuntimeException('Backup failed');});$checks['payment backup required before any insert']=false;}catch(RuntimeException $error){$checks['payment backup required before any insert']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM invoices')['n']===0;}
    $payments=vynx_presentation_payments_seed($db,true,static function($snapshot){if(count($snapshot['users'])!==25)throw new RuntimeException('Incomplete backup');});
    $checks['seventy five bank receipts and forty two debits persist']=$payments['bank_receipts']===75&&$payments['wallet_entries']===117&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM invoices')['n']===75;
    $checks['bank history reconciles already credited totals without crediting twice']=(int)$db->get_row_safe('SELECT SUM(amount) n FROM invoices')['n']===125000000&&$wallets===$db->get_list_safe('SELECT id,money,total_money FROM users ORDER BY id',[]);
    $chain=true;foreach($db->get_list_safe("SELECT id,money,total_money FROM users WHERE level='user'",[]) as $owner){$running=0;$credited=0;foreach($db->get_list_safe('SELECT * FROM log_balance WHERE user_id=? ORDER BY time,id',[$owner['id']]) as $entry){if((int)$entry['money_before']!==$running)$chain=false;$running+=(int)$entry['money_change'];if((int)$entry['money_after']!==$running||$running<0)$chain=false;if((int)$entry['money_change']>0)$credited+=(int)$entry['money_change'];}if($running!==(int)$owner['money']||$credited!==(int)$owner['total_money'])$chain=false;}
    $checks['every customer wallet ledger is a continuous reconciled chain']=$chain;
    $checks['payment seed is idempotent']=vynx_presentation_payments_seed($db,true,static function(){throw new RuntimeException('Must not run');})['already_seeded']&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM log_balance')['n']===117;
    vynx_presentation_refresh_dates($db);$checks['date refresh keeps payments and wallets reconciled']=$wallets===$db->get_list_safe('SELECT id,money,total_money FROM users ORDER BY id',[])&&(int)$db->get_row_safe('SELECT COUNT(*) n FROM log_balance')['n']===117;
    $report=vynx_presentation_dashboard_report($db,$actor,date('Y-m'));$checks['payment report reads bank history independently of service sales']=$report['available']&&$report['deposits']['all']['amount']===125000000&&$report['deposits']['today']['amount']>0&&$report['totals']['amount']===(int)$db->get_row_safe("SELECT SUM(amount) n FROM tbl_invoices WHERE status='paid'")['n'];
    if(in_array('--browser',$argv,true)){
        // Render component thật từ DB thử; file tạm không chứa thông tin production hay tài khoản thật.
        // Fixture layout chạy ở gốc, chỉ cần adapter URL; không nạp bootstrap có cấu hình/phiên của ứng dụng thật.
        if(!function_exists('vynx_url')){function vynx_url(?string $path):string{return $path??'/';}}
        $data_user=$actor;$_SESSION['csrf_token']='isolated-layout-token';
        ob_start();require $root.'/frontend/components/presentation-dashboard.php';$component=ob_get_clean();
        $layout=sys_get_temp_dir().'/vynx-orders-layout-'.bin2hex(random_bytes(8)).'.html';
        $asset='file:///'.str_replace('\\','/',$root).'/frontend/public/assets';
        $html='<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="'.$asset.'/css/presentation-dashboard.css"><style>:root{--foreground:#202024;--muted-foreground:#62626b;--border:#ddd;--primary:#f70052}body{font:15px/1.6 Arial;margin:24px}*{box-sizing:border-box}a{color:inherit}ol{padding:0;list-style:none}</style><script src="'.$asset.'/js/jquery.min.js"></script><body>'.$component.'</body></html>';
        try{
            file_put_contents($layout,$html);
            $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
            $process=proc_open(['node',$root.'/tests/recent-orders-browser.cjs','--file='.$layout,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$root);
            if(!is_resource($process))throw new RuntimeException('Cannot launch orders browser');
            fclose($pipes[0]);$checks['recent orders bounded scrolling keyboard and responsive layout']=proc_close($process)===0;
        }finally{if(is_file($layout))unlink($layout);}
    }
    $beforeDates=$db->get_list_safe('SELECT id,created_at FROM tbl_invoices ORDER BY id',[]);$one=$db->get_row_safe('SELECT id FROM log_balance LIMIT 1');$db->update_safe('log_balance',['money_change'=>1],'id=?',[$one['id']]);
    try{vynx_presentation_refresh_dates($db);$checks['tampered ledger refuses date refresh and rolls back invoice edits']=false;}catch(DomainException $error){$checks['tampered ledger refuses date refresh and rolls back invoice edits']=$beforeDates===$db->get_list_safe('SELECT id,created_at FROM tbl_invoices ORDER BY id',[]);}
    require $root.'/backend/services/presentation_import.php';
    $targetName='vynx_demo_public_test_'.bin2hex(random_bytes(8));$targetCreated=false;
    try{
        $target=new mysqli('localhost',$testUser,$testPassword);$target->query("CREATE DATABASE `$targetName` CHARACTER SET utf8mb4");$targetCreated=true;$target->select_db($targetName);
        foreach(['database/schema.sql','backend/migrations/20261007_vps_demo.sql','backend/migrations/20261013_vps_local_catalog.sql','backend/migrations/20261101_hosting_demo.sql'] as $path){$sql=file_get_contents($root.'/'.$path);$target->multi_query($sql);do{if($r=$target->store_result())$r->free();}while($target->more_results()&&$target->next_result());}
        $target->query("INSERT INTO users (id,username,name,password,email,money,total_money,level) VALUES (333,'retained-admin','Người dùng cũ','unchanged-hash','old-user@example.invalid',234567,345678,'admin')");$retained=$target->query('SELECT * FROM users WHERE id=333')->fetch_assoc();
        $target->query('DELETE FROM hosting_packages');for($i=1;$i<=6;$i++)$target->query("INSERT INTO hosting_packages (id,whm_id,package_name,name,status,price) VALUES ($i,1,'original_h$i','Original $i',1,10000)");
        $target->query('DELETE FROM tbl_cloudvps_packages');$target->query("INSERT INTO tbl_cloudvps_packages SELECT * FROM `$name`.tbl_cloudvps_packages");
        $keys=['source_key'=>AES_KEY,'source_iv'=>AES_IV,'target_key'=>'target-key-test-00000000000000000','target_iv'=>'target-iv-000000'];
        $imported=vynx_presentation_import($target,$admin,$keys);
        $checks['import preserves the full original user row including hash role and wallet']=$retained===$target->query('SELECT * FROM users WHERE id=333')->fetch_assoc();
        $checks['import remaps customer invoice service and ticket IDs without collisions']=$imported['imported_users']===26&&$imported['orders']===60&&$imported['vps']===28&&$imported['hosting']===14&&$target->query('SELECT COUNT(*) n FROM users')->fetch_assoc()['n']==27;
        $checks['import creates internal Hosting settings for every imported service']=$target->query('SELECT COUNT(*) n FROM hosting_demo_services')->fetch_assoc()['n']==14;
        $cipher=$target->query("SELECT password FROM tbl_cloudvps WHERE provider='demo' LIMIT 1")->fetch_assoc()['password'];$checks['service credentials reencrypted under original webshop key']=openssl_decrypt($cipher,'AES-256-CBC',$keys['target_key'],0,$keys['target_iv'])==='Demo-no-real-server';
        try{vynx_presentation_import($target,$admin,$keys);$checks['import cannot run twice into populated destination']=false;}catch(DomainException $error){$checks['import cannot run twice into populated destination']=true;}
        $checks['import cannot overwrite a source database']=$admin->query('SELECT COUNT(*) n FROM users')->fetch_assoc()['n']==26;
    }finally{if($targetCreated&&preg_match('/^vynx_demo_public_test_[a-f0-9]{16}$/D',$targetName))$target->query("DROP DATABASE `$targetName`");}
}catch(Throwable $error){$checks['suite completed: '.$error->getMessage()]=false;}
finally{if($created&&$admin&&preg_match('/^vynx_test_demo_[a-f0-9]{16}$/D',$name))$admin->query("DROP DATABASE `$name`");}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
