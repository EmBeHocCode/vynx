<?php
// MariaDB thật trong DB ngẫu nhiên; không bootstrap/config web, không mạng, SMTP hoặc provider.
require_once dirname(__DIR__).'/backend/services/db.php';
require_once dirname(__DIR__).'/backend/services/commerce_payment.php';
require_once dirname(__DIR__).'/scripts/commerce-payment-schema.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$child=in_array('--child',$argv,true);$name=$child?(string)getenv('VYNX_PAYMENT_TEST_DB'):'vynx_test_payment_'.bin2hex(random_bytes(8));
if(!preg_match('/^vynx_test_payment_[a-f0-9]{16}$/D',$name))throw new RuntimeException('Isolated database required');
define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);
$db=new DB();$sql=new mysqli('localhost',username,password);$created=false;$checks=[];$files=[];$children=[];
function pc(string $label,bool $ok): void {global $checks;$checks[$label]=$ok;echo($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;}
function payment_fail(callable $call,int $code): bool {try{$call();return false;}catch(VynxCommerceException $e){return $e->getCode()===$code;}}
function ps_sql(mysqli $sql,string $file): void {$sql->multi_query(file_get_contents($file));do{if($r=$sql->store_result())$r->free();}while($sql->more_results()&&$sql->next_result());}
function payment_order(int $uid=1,int $total=100000): array {
    global $db;$public=bin2hex(random_bytes(16));$db->insert_safe('commerce_orders',['public_id'=>$public,'user_id'=>$uid,'checkout_key'=>bin2hex(random_bytes(16)),'request_hash'=>str_repeat('a',64),'cart_id'=>1,'total'=>$total,'created_at'=>date('Y-m-d H:i:s'),'expires_at'=>date('Y-m-d H:i:s',time()+1800)]);
    return ['public_id'=>$public,'id'=>(int)$db->get_id_insert()];
}
function payment_payload(string $ref,array $override=[]): array {
    static $id=100;$id++;
    return array_replace(['id'=>$id,'gateway'=>'FixtureBank','accountNumber'=>'000123456','transferType'=>'in','transferAmount'=>100000,'content'=>$ref,'code'=>null,'referenceCode'=>'FX'.$id,'transactionDate'=>date('Y-m-d H:i:s')],$override);
}
function pay_qr(VynxCommercePayment $service,array $order,int $uid=1): array {
    $result=$service->pay(['id'=>$uid],['public_id'=>$order['public_id'],'payment_key'=>bin2hex(random_bytes(16))],'sepay');return $result['payments'][0];
}
function pay_event(VynxCommercePayment $service,array $payload): array {$event=$service->ingest($payload);return $service->process($event['event_id'])+['id'=>$event['event_id']];}
function pay_race(array $tasks): array {
    global $files,$children,$name;
    $start=microtime(true)+1.0;$env=getenv();$env['VYNX_PAYMENT_TEST_DB']=$name;
    foreach($tasks as $task){$file=sys_get_temp_dir().'/vynx-payment-race-'.bin2hex(random_bytes(8)).'.json';$files[]=$file;file_put_contents($file,json_encode($task+['start'=>$start]));$process=proc_open([PHP_BINARY,__FILE__,'--child',$file],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__,$env);fclose($pipes[0]);$children[]=[$process,$pipes];}
    $out=[];foreach($children as [$process,$pipes]){$text=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($process);$out[]=json_decode($text,true)??['error'=>$text.$error,'exit'=>$code];}$children=[];return $out;
}
if($child){try{$task=json_decode(file_get_contents($argv[2]),true,32,JSON_THROW_ON_ERROR);while(microtime(true)<$task['start'])usleep(1000);$s=new VynxCommercePayment($db);$data=$task['type']==='event'?$s->process($task['id']):$s->pay(['id'=>1],$task['input'],'wallet');echo json_encode(['ok'=>true,'data'=>$data]);exit(0);}catch(Throwable $e){echo json_encode(['error'=>get_class($e),'code'=>$e->getCode()]);exit(0);}}
try{
    $sql->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$sql->select_db($name);
    ps_sql($sql,dirname(__DIR__).'/database/schema.sql');ps_sql($sql,dirname(__DIR__).'/backend/migrations/20261121_commerce_phase1.sql');
    $before=$sql->query('SHOW TABLES')->num_rows;$state=vynx_payment_schema_check($sql);
    pc('Dry-run không ghi schema; phát hiện thiếu 3 bảng',count($state['missing'])===3&&!$state['problems']&&$sql->query('SHOW TABLES')->num_rows===$before);
    $process=proc_open([PHP_BINARY,dirname(__DIR__).'/scripts/commerce-payment-schema.php','--database='.$name],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($process);$dry=json_decode($output,true);
    pc('CLI dry-run thật không áp migration',$code===0&&$dry['applied']===false&&count($dry['schema']['missing'])===3&&$sql->query('SHOW TABLES')->num_rows===$before);
    for($i=0;$i<2;$i++)ps_sql($sql,dirname(__DIR__).'/backend/migrations/20261122_commerce_phase2.sql');
    $state=vynx_payment_schema_check($sql);pc('Migration chạy lại an toàn, đủ UNIQUE và 7 foreign keys',!$state['problems']&&!$state['missing']);
    $sql->query('ALTER TABLE commerce_payments MODIFY amount DOUBLE NOT NULL');pc('Preflight từ chối schema tiền float',!!vynx_payment_schema_check($sql)['problems']);$sql->query('ALTER TABLE commerce_payments MODIFY amount BIGINT UNSIGNED NOT NULL');
    $sql->query('ALTER TABLE commerce_payments DROP INDEX payment_reference');pc('Preflight phát hiện mất UNIQUE reference',!!vynx_payment_schema_check($sql)['problems']);$sql->query('ALTER TABLE commerce_payments ADD UNIQUE KEY payment_reference(reference)');
    $db->query('SET NAMES utf8mb4');
    $settings=['commerce_phase1_enabled'=>'1','commerce_phase2_enabled'=>'1','commerce_sepay_enabled'=>'1','commerce_sepay_bank_id'=>'1','commerce_sepay_gateway'=>'FixtureBank','commerce_sepay_cutover_at'=>date('Y-m-d H:i:s',time()-3600),'prefix_autobank'=>'DH'];
    foreach($settings as $key=>$value)$db->query_safe('INSERT INTO options (`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$key,$value]);
    $sql->query("INSERT INTO bank(id,short_name,accountNumber,accountName,url_api,status) VALUES(1,'FixtureBank','000123456','Fixture beneficiary','',1)");
    $sql->query("INSERT INTO users(id,username,password,email,level,money,total_money,banned) VALUES(1,'pay-owner','test-only','owner@example.invalid','user',2000000,2000000,0),(2,'pay-other','test-only','other@example.invalid','user',0,0,0)");
    $s=new VynxCommercePayment($db);$owner=['id'=>1];$other=['id'=>2];
    $sql->query("UPDATE options SET value='0' WHERE `key`='commerce_phase2_enabled'");pc('Feature flag OFF chặn thanh toán',payment_fail(fn()=>new VynxCommercePayment($db),404));$sql->query("UPDATE options SET value='1' WHERE `key`='commerce_phase2_enabled'");
    $order=payment_order();$input=['public_id'=>$order['public_id'],'payment_key'=>'wallet-test-key-0001'];
    pc('Không dùng quyền frontend đọc hoặc trả tiền đơn người khác',payment_fail(fn()=>$s->status($other,$order['public_id']),404)&&payment_fail(fn()=>$s->pay($other,$input,'wallet'),404));
    $state=$s->pay($owner,$input+['total'=>1,'paid'=>'1'],'wallet');$money=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];
    pc('Wallet đủ tiền: trừ giá server, paid và chưa cấp dịch vụ',$money===1900000&&$state['payment_status']==='paid'&&$state['fulfillment_status']==='not_started');
    $again=$s->pay($owner,$input,'wallet');pc('Double click/retry cùng key không trừ lần hai',$again['payment_status']==='paid'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$money&&(int)$sql->query('SELECT COUNT(*) FROM log_balance')->fetch_row()[0]===1);
    pc('Đổi key không được trả lại đơn đã paid',payment_fail(fn()=>$s->pay($owner,array_replace($input,['payment_key'=>'new-wallet-key-0001']),'wallet'),409));
    $o=payment_order();pc('Một key không dùng cho hai Order',payment_fail(fn()=>$s->pay($owner,array_replace($input,['public_id'=>$o['public_id']]),'wallet'),409));
    $insufficient=payment_order(2);pc('Wallet thiếu tiền không âm và không tạo Payment',payment_fail(fn()=>$s->pay($other,['public_id'=>$insufficient['public_id'],'payment_key'=>'insufficient-key-001'],'wallet'),409)&&(int)$sql->query('SELECT money FROM users WHERE id=2')->fetch_row()[0]===0);
    $sql->query('UPDATE users SET banned=1 WHERE id=1');pc('Khóa tài khoản sau mở trang vẫn chặn pay',payment_fail(fn()=>$s->pay($owner,['public_id'=>$o['public_id'],'payment_key'=>'banned-wallet-key-01'],'wallet'),403));$sql->query('UPDATE users SET banned=0 WHERE id=1');
    foreach(['cancelled','expired'] as $closed){$c=payment_order();$db->query_safe('UPDATE commerce_orders SET order_status=? WHERE id=?',[$closed,$c['id']]);pc('Không thanh toán Order '.$closed,payment_fail(fn()=>$s->pay($owner,['public_id'=>$c['public_id'],'payment_key'=>bin2hex(random_bytes(16))],'wallet'),409));}
    $qrOrder=payment_order();$qr=pay_qr($s,$qrOrder);$params=[];parse_str(parse_url($qr['qr_url'],PHP_URL_QUERY),$params);
    pc('QR có đúng amount/reference, giữ số 0 đầu account và không tăng ví',$params['des']===$qr['reference']&&$params['amount']==='100000'&&$params['acc']==='000123456'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$money);
    pc('Hai intent đang chờ dùng lại mã QR, không tạo hai mã',pay_qr($s,$qrOrder)['reference']===$qr['reference']);
    $payload=payment_payload($qr['reference']);$event=$s->ingest($payload);
    pc('Webhook inbox bền trước xử lý, Order vẫn unpaid',$s->status($owner,$qrOrder['public_id'])['payment_status']==='unpaid'&&$db->get_row_safe('SELECT status FROM commerce_payment_events WHERE id=?',[$event['event_id']])['status']==='received');
    $s->process($event['event_id']);$state=$s->status($owner,$qrOrder['public_id']);
    pc('QR thành công chỉ paid Order, không cộng ví hoặc TOPUP',$state['payment_status']==='paid'&&$state['fulfillment_status']==='not_started'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$money&&(int)$sql->query('SELECT COUNT(*) FROM invoices')->fetch_row()[0]===0);
    $event2=$s->ingest($payload);$s->process($event2['event_id']);pc('Replay webhook cùng ID chỉ một inbox/payment', $event2['event_id']===$event['event_id']&&(int)$sql->query('SELECT COUNT(*) FROM commerce_payments WHERE settled_order_id='.$qrOrder['id'])->fetch_row()[0]===1);
    $conflict=$payload;$conflict['transferAmount']=200000;$s->ingest($conflict);pc('Replay cùng ID nhưng đổi tiền không ghi đè chứng cứ', $s->status($owner,$qrOrder['public_id'])['payment_status']==='paid'&&(int)$sql->query("SELECT COUNT(*) FROM commerce_payment_audit WHERE action='payload_conflict'")->fetch_row()[0]===1);
    $second=pay_event($s,payment_payload($qr['reference']));pc('Khách chuyển tiền lần hai vào đơn paid đi Review',$second['status']==='review');
    foreach(['under'=>99999,'over'=>100001,'decimal'=>'100000.50','float'=>100000.0,'exponent'=>'1e5'] as $case=>$amount){$o=payment_order();$q=pay_qr($s,$o);$e=pay_event($s,payment_payload($q['reference'],['transferAmount'=>$amount]));pc('Sai số tiền '.$case.' đi Review, không paid',$e['status']==='review'&&$s->status($owner,$o['public_id'])['payment_status']==='unpaid');pc('Đơn Review không tiếp tục trừ ví '.$case,payment_fail(fn()=>$s->pay($owner,['public_id'=>$o['public_id'],'payment_key'=>bin2hex(random_bytes(16))],'wallet'),409));}
    $e=pay_event($s,payment_payload('ORDER'.str_repeat('A',24)));pc('Sai reference đưa Review, không suy theo số tiền',$e['status']==='review');
    $e=pay_event($s,payment_payload('ORDER'.str_repeat('B',24).' DH1'));pc('Memo chứa ORDER và TOPUP không được cộng nhầm ví',$e['status']==='review'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$money);
    $o=payment_order();$q=pay_qr($s,$o);$db->query_safe('UPDATE commerce_orders SET expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE id=?',[$o['id']]);$e=pay_event($s,payment_payload($q['reference']));pc('Khách chuyển sau Order hết hạn cần đối soát',$e['status']==='review'&&$s->status($owner,$o['public_id'])['payment_status']==='unpaid');
    $o=payment_order();$q=pay_qr($s,$o);$db->query_safe('UPDATE commerce_payments SET expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE reference=?',[$q['reference']]);$e=pay_event($s,payment_payload($q['reference']));pc('QR hết hạn dù đơn còn hạn vẫn Review',$e['status']==='review');
    foreach([['accountNumber'=>'WRONG'],['gateway'=>'WrongBank'],['transferType'=>'out']] as $override){$o=payment_order();$q=pay_qr($s,$o);$e=pay_event($s,payment_payload($q['reference'],$override));pc('Xác minh bank/chiều tiền '.json_encode($override),in_array($e['status'],['review','ignored'],true)&&$s->status($owner,$o['public_id'])['payment_status']==='unpaid');}
    $o=payment_order();$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$db->query_safe("ALTER TABLE commerce_payments ADD CONSTRAINT fixture_db_failure CHECK(order_id<>".$o['id'].")");
    try{$s->pay($owner,['public_id'=>$o['public_id'],'payment_key'=>'rollback-wallet-0001'],'wallet');$rolled=false;}catch(Throwable $e){$rolled=true;}
    pc('DB lỗi sau trừ ví rollback wallet, ledger và Order',$rolled&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before&&$s->status($owner,$o['public_id'])['payment_status']==='unpaid');$sql->query('ALTER TABLE commerce_payments DROP CONSTRAINT fixture_db_failure');
    $o=payment_order();$q=pay_qr($s,$o);$e=$s->ingest(payment_payload($q['reference']));$sql->query("ALTER TABLE commerce_order_events ADD CONSTRAINT fixture_event_failure CHECK(event_type<>'payment' OR order_id<>".$o['id'].")");$tick=$s->tick();pc('DB lỗi xử lý webhook giữ inbox để retry và rollback paid',$tick['failed']===1&&$s->status($owner,$o['public_id'])['payment_status']==='unpaid'&&$db->get_row_safe('SELECT status FROM commerce_payment_events WHERE id=?',[$e['event_id']])['status']==='received');$sql->query('ALTER TABLE commerce_order_events DROP CONSTRAINT fixture_event_failure');$s->process($e['event_id']);pc('Retry inbox sau phục hồi database thành công',$s->status($owner,$o['public_id'])['payment_status']==='paid');
    $o=payment_order();$input=['public_id'=>$o['public_id'],'payment_key'=>'concurrent-wallet-key-01'];$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$race=pay_race([['type'=>'wallet','input'=>$input],['type'=>'wallet','input'=>$input]]);
    pc('Hai process Wallet cùng key chỉ trừ một lần',!empty($race[0]['ok'])&&!empty($race[1]['ok'])&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before-100000);
    $o=payment_order();$q=pay_qr($s,$o);$e=$s->ingest(payment_payload($q['reference']));$input=['public_id'=>$o['public_id'],'payment_key'=>'wallet-vs-qr-key-001'];$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$race=pay_race([['type'=>'wallet','input'=>$input],['type'=>'event','id'=>$e['event_id']]]);$winner=$db->get_row_safe('SELECT method FROM commerce_payments WHERE settled_order_id=?',[$o['id']]);$after=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];
    pc('Wallet và QR đồng thời chỉ một settlement',$winner&&($winner['method']==='wallet'?$after===$before-100000:$after===$before)&&(int)$sql->query('SELECT COUNT(*) FROM commerce_payments WHERE settled_order_id='.$o['id'])->fetch_row()[0]===1);
    $before=$after;$p=payment_payload('DH1',['transferAmount'=>123456]);$e=pay_event($s,$p);$again=pay_event($s,$p);pc('TOPUP legacy code vẫn cộng đúng ví một lần',$e['status']==='applied'&&$again['status']==='applied'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before+123456);
    $before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$e=pay_event($s,payment_payload('TOPUP1',['transferAmount'=>100]));pc('Mã TOPUP mới cũng được nhận',$e['status']==='applied'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before+100);
    $before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$e=pay_event($s,payment_payload('DH1',['transactionDate'=>date('Y-m-d H:i:s',time()-7200)]));pc('Replay trước cutover không cộng trùng TOPUP',$e['status']==='review'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before);
    pc('Bank cron bị chặn đúng bank do SePay sở hữu',vynx_payment_cron_blocked($db,['id'=>1])&&!vynx_payment_cron_blocked($db,['id'=>2]));
    pc('Bank có hai bản cấu hình cùng account vẫn chặn cron',vynx_payment_cron_blocked($db,['id'=>999,'accountNumber'=>'000123456']));
    pc('Giữ mã TOPUP ORDER ngắn legacy nếu đã cấu hình tiền tố đó',!vynx_payment_order_memo(['content'=>'ORDER1'],'ORDER')&&vynx_payment_order_memo(['content'=>'ORDER'.str_repeat('A',24)],'ORDER'));
    $sql->query("UPDATE options SET value='ORDER' WHERE `key`='prefix_autobank'");$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$oldPrefix=pay_event($s,payment_payload('ORDER1',['transferAmount'=>1]));pc('Settlement giữ TOPUP legacy tiền tố ORDER ngắn',$oldPrefix['status']==='applied'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before+1);$sql->query("UPDATE options SET value='DH' WHERE `key`='prefix_autobank'");
    $future=pay_event($s,payment_payload('DH1',['transactionDate'=>date('Y-m-d H:i:s',time()+7200)]));pc('TOPUP có thời điểm tương lai cần đối soát',$future['status']==='review');
    $sql->query("UPDATE options SET value='0' WHERE `key`='commerce_sepay_enabled'");pc('SePay flag tắt không đổi bank cron legacy',!vynx_payment_cron_blocked($db,['id'=>1]));
    pc('Order paid quá hạn thanh toán vẫn không bị hiển thị Hết hạn',vynx_payment_order_label(['payment_status'=>'paid','order_status'=>'confirmed','expires_at'=>'2000-01-01 00:00:00'])==='Đã xác nhận');
    pc('Không sửa tổng tiền nạp do Wallet/QR; chỉ TOPUP tăng tổng',(int)$sql->query('SELECT total_money FROM users WHERE id=1')->fetch_row()[0]===2123557);
    pc('Không tạo service invoice hoặc cấp VPS/Hosting',(int)$sql->query('SELECT COUNT(*) FROM tbl_invoices')->fetch_row()[0]===0&&(int)$sql->query('SELECT COUNT(*) FROM tbl_cloudvps')->fetch_row()[0]===0&&(int)$sql->query('SELECT COUNT(*) FROM purchased_hosting')->fetch_row()[0]===0);
    if(in_array('--stability',$argv,true))require __DIR__.'/fixtures/payment-stability-checks.php';
}catch(Throwable $e){pc('Suite hoàn tất: '.get_class($e).' '.$e->getMessage(),false);}
finally{
    foreach($children as [$p,$pipes]){proc_terminate($p);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);}
    $db->dis_connect();if($created&&preg_match('/^vynx_test_payment_[a-f0-9]{16}$/D',$name))$sql->query("DROP DATABASE `$name`");foreach($files as $file)if(is_file($file))unlink($file);
}
echo 'Kết quả: '.count(array_filter($checks)).'/'.count($checks).PHP_EOL;exit(in_array(false,$checks,true)?1:0);
