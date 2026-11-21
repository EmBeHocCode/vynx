<?php
// Tất cả tài khoản, hóa đơn, lời mời và thao tác cộng/trừ chỉ chạy trong DB thử ngẫu nhiên.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_public_wallet_'.bin2hex(random_bytes(8));$sql=null;$created=false;$checks=[];
function wallet_check(string $name,bool $ok):void{global $checks;$checks[$name]=$ok;echo($ok?'PASS: ':'FAIL: ').$name.PHP_EOL;}
function wallet_denied(callable $action):bool{try{$action();return false;}catch(DomainException $error){return true;}}
try{
 $sql=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'');$sql->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$sql->select_db($name);$sql->set_charset('utf8mb4');
 foreach(['database/schema.sql','backend/migrations/20261031_service_management.sql','backend/migrations/20261101_hosting_demo.sql','backend/migrations/20261121_customer_reviews.sql','backend/migrations/20261121_review_showcase.sql','backend/migrations/20261121_checkout_review_workflow.sql','backend/migrations/20261121_review_product_links.sql'] as $file){$sql->multi_query(file_get_contents($root.'/'.$file));do{if($r=$sql->store_result())$r->free();}while($sql->more_results()&&$sql->next_result());}
 define('VYNX_PRESENTATION_MODE',true);define('VYNX_PUBLIC_PROJECT_MODE',true);
 require $root.'/backend/services/db.php';require $root.'/backend/services/functions.php';require $root.'/backend/services/presentation_environment.php';require $root.'/backend/services/account_wallet.php';require $root.'/backend/services/hosting.php';require $root.'/backend/services/hosting_management.php';
 $db=new DB();$property=new ReflectionProperty(DB::class,'connect');$property->setAccessible(true);$property->setValue($db,$sql);
 $sql->query("INSERT INTO users(id,username,name,email,password,level,money,total_money,banned) VALUES(1,'wallet-owner','Khách một','owner@example.invalid','unchanged','user',500000,0,0),(2,'wallet-other','Khách hai','other@example.invalid','unchanged','user',0,0,0),(9,'wallet-admin','Quản trị','','unchanged','admin',0,0,0)");
 $owner=['id'=>1,'level'=>'user','banned'=>0,'email'=>'owner@example.invalid'];$other=['id'=>2,'level'=>'user'];$admin=['id'=>9,'level'=>'admin'];
 $row=static fn($query)=>$sql->query($query)->fetch_assoc();
 wallet_check('Existing balance alone does not meet 100k funding condition',!vynx_reviews_eligible($db,1));
 $input=['amount'=>'100000','reason'=>'Ghi nhận bổ sung số dư theo yêu cầu','wallet'=>'1','wallet_operation_key'=>str_repeat('a',32)];
 wallet_check('Customer cannot credit own wallet',wallet_denied(fn()=>vynx_admin_wallet_adjust($db,$owner,1,'credit',$input)));
 wallet_check('Forged actor role cannot pass database authorization',wallet_denied(fn()=>vynx_admin_wallet_adjust($db,['id'=>2,'level'=>'admin'],1,'credit',$input)));
 $credit=vynx_admin_wallet_adjust($db,$admin,1,'credit',$input);
 wallet_check('Admin credit atomically increases wallet and cumulative funding',(int)$row('SELECT money,total_money FROM users WHERE id=1')['money']===600000&&(int)$row('SELECT total_money FROM users WHERE id=1')['total_money']===100000);
 wallet_check('Admin source is recorded as admin credit, not verified bank',$row('SELECT payment_method FROM invoices WHERE user_id=1')['payment_method']==='admin_credit'&&vynx_reviews_eligible($db,1));
 wallet_check('Repeated admin form cannot credit twice',vynx_admin_wallet_adjust($db,$admin,1,'credit',$input)['duplicate']&&(int)$row('SELECT money FROM users WHERE id=1')['money']===600000);
 wallet_check('Changed amount cannot reuse an admin operation key',wallet_denied(fn()=>vynx_admin_wallet_adjust($db,$admin,1,'credit',array_replace($input,['amount'=>'200000']))));
 $package=$row('SELECT id,price FROM hosting_packages WHERE status=1 ORDER BY price LIMIT 1');$amount=(int)$package['price'];
 $request=['id'=>(int)$package['id'],'selectedMonths'=>1,'domain'=>'public-wallet.example','accept_policies'=>'1','coupon'=>'','idempotency_key'=>'public-wallet-hosting-001'];
 $buy=vynx_hosting_demo_buy($db,$owner,$request);wallet_check('Public Hosting checkout charges the same account wallet shown in Console',$buy['status']==='success'&&!empty($buy['account_wallet'])&&(int)$row('SELECT money FROM users WHERE id=1')['money']===600000-$amount&&vynx_hosting_demo_balance($db,1)===600000-$amount);
 wallet_check('Hosting payment creates one paid invoice and a negative ledger entry',(int)$row('SELECT COUNT(*) n FROM tbl_invoices WHERE user_id=1 AND status="paid"')['n']===1&&(int)$row('SELECT money_change FROM log_balance WHERE user_id=1 ORDER BY id DESC LIMIT 1')['money_change']===-$amount);
 wallet_check('Checkout replay cannot debit twice',vynx_hosting_demo_buy($db,$owner,$request)===$buy&&(int)$row('SELECT money FROM users WHERE id=1')['money']===600000-$amount);
 wallet_check('Separate demo wallet is never created as a public fallback',(int)$row('SELECT COUNT(*) n FROM hosting_demo_wallets')['n']===0);
 $invite=$row('SELECT * FROM customer_review_requests WHERE user_id=1');wallet_check('Successful order creates one invitation tied to owner product and invoice',(int)$invite['invoice_id']===(int)$buy['invoice_id']&&$invite['product_kind']==='hosting'&&(int)$row('SELECT COUNT(*) n FROM customer_review_requests')['n']===1);
 $service=$row('SELECT * FROM purchased_hosting WHERE id='.(int)$buy['hosting_id']);$snapshotName=json_decode($service['info_package'],true)['name'];
 $sql->query("UPDATE hosting_packages SET name='Renamed after purchase' WHERE id=".(int)$package['id']);
 wallet_check('Hosting review retains the package snapshot rather than a later catalog rename',vynx_review_product_label($db,'hosting',$service)==='Hosting · '.$snapshotName);
 wallet_check('Unknown VPS product cannot match a different package by local row ID',vynx_review_product_label($db,'vps',['package_id'=>1])==='Cloud VPS');
 wallet_check('Another user cannot skip an invitation',wallet_denied(fn()=>vynx_review_skip_invitation($db,$other,(int)$invite['id'])));
 vynx_review_skip_invitation($db,$owner,(int)$invite['id']);wallet_check('Skipping persists without creating a review',$row('SELECT status FROM customer_review_requests')['status']==='skipped'&&(int)$row('SELECT COUNT(*) n FROM customer_reviews')['n']===0);
 $review=['rating'=>'4','revision'=>'0','display_name'=>'Khách dùng thử','body'=>'Các bước chọn gói rõ ràng, mình mong có thêm hướng dẫn sử dụng sau khi mua.','public_consent'=>'1','profile_consent'=>'1'];
 $general=vynx_reviews_submit($db,$owner,$review);$product=vynx_reviews_submit($db,$owner,$review+['purchase_id'=>(string)$invite['id']]);
 wallet_check('General review and one review for the order can coexist',$general!==$product&&$row("SELECT product_kind FROM customer_reviews WHERE id=$general")['product_kind']===null&&$row("SELECT product_kind FROM customer_reviews WHERE id=$product")['product_kind']==='hosting');
 wallet_check('Posted foreign purchase cannot claim a product',wallet_denied(fn()=>vynx_reviews_submit($db,$other,$review+['purchase_id'=>(string)$invite['id']])));
 vynx_reviews_moderate($db,$admin,['id'=>$product,'revision'=>1,'action'=>'approve']);$public=vynx_reviews_public($db);
 wallet_check('Approved order review exposes correct product and opted-in profile',$public['rows'][0]['product_kind']==='hosting'&&$public['rows'][0]['profile_path']==='/user/1');
 $replacement='Các bước chọn gói rõ ràng; mình mong có thêm hướng dẫn sử dụng sau khi mua.';
 vynx_reviews_moderate($db,$admin,['id'=>$product,'revision'=>2,'action'=>'edit','reason'=>'Chỉnh dấu câu theo góp ý của khách','body'=>$replacement]);
 $edited=$row("SELECT body,rating,edited_by_admin FROM customer_reviews WHERE id=$product");$event=$row('SELECT before_json,after_json FROM customer_review_events ORDER BY id DESC LIMIT 1');
 wallet_check('Admin edit preserves rating and original text in audit',$edited['body']===$replacement&&(int)$edited['rating']===4&&(int)$edited['edited_by_admin']===1&&json_decode($event['before_json'],true)['body']===$review['body']);
 vynx_reviews_moderate($db,$admin,['id'=>$product,'revision'=>3,'action'=>'delete','reason'=>'Gỡ nội dung theo yêu cầu của khách']);wallet_check('Admin delete removes public entry but retains audit',$row("SELECT status FROM customer_reviews WHERE id=$product")['status']==='deleted'&&vynx_reviews_public($db)['total']===0);
 $before=(int)$row('SELECT money FROM users WHERE id=1')['money'];$invoiceCount=(int)$row('SELECT COUNT(*) n FROM tbl_invoices')['n'];$logCount=(int)$row('SELECT COUNT(*) n FROM log_balance')['n'];
 $sql->query("CREATE TRIGGER wallet_receipt_failure BEFORE INSERT ON hosting_demo_orders FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture failure'");
 $failed=vynx_hosting_demo_buy($db,$owner,array_replace($request,['domain'=>'rollback-wallet.example','idempotency_key'=>'public-wallet-rollback']));$sql->query('DROP TRIGGER wallet_receipt_failure');
 wallet_check('Hosting failure rolls back money invoice ledger and service',$failed['status']==='error'&&(int)$row('SELECT money FROM users WHERE id=1')['money']===$before&&(int)$row('SELECT COUNT(*) n FROM tbl_invoices')['n']===$invoiceCount&&(int)$row('SELECT COUNT(*) n FROM log_balance')['n']===$logCount&&(int)$row("SELECT COUNT(*) n FROM purchased_hosting WHERE domain_name='rollback-wallet.example'")['n']===0);
 wallet_check('Insufficient account funds do not use free demo points',vynx_hosting_demo_buy($db,$other,array_replace($request,['domain'=>'no-funds.example','idempotency_key'=>'public-wallet-empty']))['status']==='error');
 vynx_admin_wallet_adjust($db,$admin,2,'credit',array_replace($input,['amount'=>'99999','wallet_operation_key'=>str_repeat('b',32)]));wallet_check('99999 cumulative funding is not enough',!vynx_reviews_eligible($db,2));
 vynx_admin_wallet_adjust($db,$admin,2,'credit',array_replace($input,['amount'=>'1','wallet_operation_key'=>str_repeat('c',32)]));wallet_check('100000 cumulative funding unlocks general reviews',vynx_reviews_eligible($db,2));
 vynx_admin_wallet_adjust($db,$admin,2,'debit',array_replace($input,['amount'=>'20000','wallet_operation_key'=>str_repeat('d',32)]));wallet_check('Spending does not remove historical funding eligibility',(int)$row('SELECT money FROM users WHERE id=2')['money']===80000&&vynx_reviews_eligible($db,2));
 wallet_check('Admin debit is money out, not a negative top-up',(int)$row('SELECT COUNT(*) n FROM invoices WHERE amount<0')['n']===0&&(int)$row('SELECT money_change FROM log_balance WHERE user_id=2 ORDER BY id DESC LIMIT 1')['money_change']===-20000);
 $sql->query("CREATE TRIGGER admin_audit_failure BEFORE INSERT ON admin_wallet_adjustments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture failure'");
 try{vynx_admin_wallet_adjust($db,$admin,2,'credit',array_replace($input,['wallet_operation_key'=>str_repeat('e',32)]));$rollback=false;}catch(Throwable $error){$rollback=true;}$sql->query('DROP TRIGGER admin_audit_failure');
 wallet_check('Admin audit failure rolls back funding and receipt',$rollback&&(int)$row('SELECT money FROM users WHERE id=2')['money']===80000&&(int)$row('SELECT total_money FROM users WHERE id=2')['total_money']===100000&&(int)$row('SELECT COUNT(*) n FROM invoices WHERE user_id=2')['n']===2);
 wallet_check('No password or role mutation',(int)$row("SELECT COUNT(*) n FROM users WHERE password<>'unchanged'")['n']===0&&$row('SELECT level FROM users WHERE id=2')['level']==='user');
}catch(Throwable $error){fwrite(STDERR,'Public wallet test failed: '.get_class($error).' line '.$error->getLine().PHP_EOL);$checks['suite completed']=false;}
finally{if($created&&$sql&&preg_match('/^vynx_test_public_wallet_[a-f0-9]{16}$/D',$name)){$sql->query("DROP DATABASE `$name`");echo "Đã xóa database kiểm thử ví công khai.\n";}}
exit(in_array(false,$checks,true)?1:0);
