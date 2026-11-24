<?php
// Chạy trong DB ngẫu nhiên do tests/commerce-payment.php sở hữu, không nhận dữ liệu tài chính thật.
if(!isset($db,$sql,$name)||!preg_match('/^vynx_test_payment_[a-f0-9]{16}$/D',$name))throw new RuntimeException('Payment fixture required');
require_once dirname(__DIR__,2).'/scripts/commerce-reconciliation.php';
require_once dirname(__DIR__,2).'/backend/services/commerce_monitor.php';
require_once dirname(__DIR__,2).'/backend/services/site_settings.php';
$set=static function($k,$v)use($db){
    if($db->get_row_safe('SELECT id FROM options WHERE `key`=?',[$k]))$db->query_safe('UPDATE options SET value=? WHERE `key`=?',[$v,$k]);
    else $db->query_safe('INSERT INTO options (`key`,value) VALUES(?,?)',[$k,$v]);
};
$set('commerce_sepay_enabled','1');
$pendingOrder=payment_order();$pendingQr=pay_qr($s,$pendingOrder);
$set('commerce_new_sepay_enabled','0');
pc('Dừng QR mới không dừng ví hoặc tiếp nhận webhook',!vynx_payment_sepay_enabled($db)&&vynx_payment_new_enabled($db,'wallet')&&vynx_payment_receiving($db));
pc('Không ownership legacy: dừng QR mới vẫn chặn cron cùng bank',vynx_payment_cron_blocked($db,['id'=>1]));
pc('Backend chặn QR mới khi tạm ngưng',payment_fail(fn()=>pay_qr($s,payment_order()),503));
$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];
$event=pay_event($s,payment_payload($pendingQr['reference']));
pc('QR đã phát hành vẫn nhận và thanh toán khi ngừng thu mới',$event['status']==='applied'&&$s->status($owner,$pendingOrder['public_id'])['payment_status']==='paid'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before);
$event=pay_event($s,payment_payload('DH1',['transferAmount'=>10000]));
pc('Tạm dừng QR không mất TOPUP đã chuyển',$event['status']==='applied'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before+10000);
$walletOrder=payment_order();$retry=['public_id'=>$walletOrder['public_id'],'payment_key'=>'stability-wallet-retry-01'];$s->pay($owner,$retry,'wallet');
$set('commerce_new_payments_enabled','0');$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];
pc('Retry Wallet đã chốt vẫn trả kết quả khi dừng bán',$s->pay($owner,$retry,'wallet')['payment_status']==='paid'&&(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before);
pc('Backend chặn Wallet mới độc lập',payment_fail(fn()=>$s->pay($owner,['public_id'=>payment_order()['public_id'],'payment_key'=>'stability-block-wallet-01'],'wallet'),503));
pc('Status công khai hai phương thức đang tạm ngưng',$s->status($owner,$walletOrder['public_id'])['accepting_methods']===['wallet'=>false,'sepay'=>false]);
$set('bank_status','1');$set('commerce_new_topup_enabled','0');
pc('Dừng form TOPUP không dừng tiếp nhận tiền đã chuyển',!vynx_bank_form_config($db)['enabled']&&vynx_payment_receiving($db));
$set('commerce_sepay_receive_enabled','1');$set('commerce_sepay_enabled','0');
pc('Tắt phát QR bằng cờ cũ vẫn nhận khi đã đặt cờ receipt riêng',vynx_payment_receiving($db)&&!vynx_payment_sepay_enabled($db));
$e=$s->ingest(payment_payload('DH1',['transferAmount'=>1]));
$set('commerce_sepay_receive_enabled','0');$tick=$s->tick();$s->process($e['event_id']);
pc('Pause xử lý không tiêu hao retry hoặc đẩy nhầm Review',($tick['paused']??false)&&$db->get_row_safe('SELECT attempts FROM commerce_payment_events WHERE id=?',[$e['event_id']])['attempts']==0);
pc('Pause receipt tường minh không tự mở cron dù thiếu ownership legacy',vynx_payment_cron_blocked($db,['id'=>1]));
$set('commerce_sepay_receive_enabled','1');$s->process($e['event_id']);
pc('Mở xử lý lại nhận được khoản giữ trong inbox',$db->get_row_safe('SELECT status FROM commerce_payment_events WHERE id=?',[$e['event_id']])['status']==='applied');
$set('commerce_new_payments_enabled','1');$set('commerce_sepay_enabled','1');$set('commerce_new_sepay_enabled','1');
$beforeTables=$sql->query('SHOW TABLES')->num_rows;$schema=vynx_reconciliation_schema_check($sql);
pc('Preflight đối soát chỉ đọc, phát hiện đúng hai bảng thiếu',count($schema['missing'])===2&&!$schema['problems']&&$sql->query('SHOW TABLES')->num_rows===$beforeTables);
$cli=static function(array $args):array{
    $process=proc_open(array_merge([PHP_BINARY,dirname(__DIR__,2).'/scripts/commerce-reconciliation.php'],$args),[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($process),json_decode($out,true),$err];
};
[$exit,$dry]=$cli(['--database='.$name]);
pc('CLI đối soát dry-run thật không thêm bảng',$exit===0&&$dry['applied']===false&&count($dry['schema']['missing'])===2&&$sql->query('SHOW TABLES')->num_rows===$beforeTables);
[$exit]=$cli(['--database=vynx_production','--sandbox-read']);
pc('CLI từ chối tên DB production trước khi kết nối',$exit!==0);
ps_sql($sql,dirname(__DIR__,2).'/backend/migrations/20261122_commerce_golive.sql');
for($i=0;$i<2;$i++)ps_sql($sql,dirname(__DIR__,2).'/backend/migrations/20261124_payment_reconciliation.sql');
pc('Migration đối soát chạy lặp, preflight đúng',vynx_reconciliation_schema_check($sql)===['missing'=>[],'problems'=>[]]);
$p=payment_payload('DH1',['transferAmount'=>10]);$e=pay_event($s,$p);$p['id']+=10000;$p['transferAmount']=20;$s->ingest($p);$s->ingest($p);
pc('Va chạm reference giữ chứng cứ thứ hai, không cộng lần hai',(int)$sql->query('SELECT COUNT(*) FROM commerce_payment_event_conflicts')->fetch_row()[0]===1&&$db->get_row_safe('SELECT status FROM commerce_payment_events WHERE id=?',[$e['id']])['status']==='applied');
$bank='11111111-1111-4111-8111-111111111111';$otherBank='22222222-2222-4222-8222-222222222222';
$from=date('Y-m-d H:i:s',time()-1800);$to=date('Y-m-d H:i:s',time()+5);
$row=['id'=>'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa','bank_account_id'=>$bank,'account_number'=>'000123456','bank_brand_name'=>'FixtureBank','transaction_date'=>date('Y-m-d H:i:s'),'amount_in'=>10000,'amount_out'=>0,'transfer_type'=>'in','transaction_content'=>'DH1','reference_number'=>'MISSING-FIXTURE','code'=>null,'webhook_success'=>0];
$service=new VynxCommerceReconciliation($db);$before=(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0];$invoices=(int)$sql->query('SELECT COUNT(*) FROM invoices')->fetch_row()[0];$events=(int)$sql->query('SELECT COUNT(*) FROM commerce_payment_events')->fetch_row()[0];
pc('API phát hiện tiền thiếu webhook, không tự kết luận paid',$service->observe($row,$bank,'sandbox')==='missing');
$service->observe($row,$bank,'sandbox');pc('Một UUID API chỉ có một chứng cứ đối soát',(int)$sql->query('SELECT COUNT(*) FROM commerce_reconciliation_observations')->fetch_row()[0]===1);
$changed=$row;$changed['amount_in']=20000;pc('Cùng UUID đổi tiền giữ chứng cứ cũ và đánh dấu conflict',$service->observe($changed,$bank,'sandbox')==='conflict'&&(int)$sql->query('SELECT amount FROM commerce_reconciliation_observations LIMIT 1')->fetch_row()[0]===10000);
pc('Chứng cứ conflict không tự được xóa bởi lần quét sau',$service->observe($row,$bank,'sandbox')==='conflict');
$errors=0;
foreach([['bank_account_id'=>$otherBank],['account_number'=>'999'],['bank_brand_name'=>'OtherBank'],['amount_in'=>10000.0],['amount_in'=>'1e4'],['transaction_date'=>'2026-02-30 12:00:00'],['amount_out'=>100],['transfer_type'=>'out'],['id'=>'12345']] as $override){try{$service->observe(array_replace($row,$override),$bank,'sandbox');}catch(Throwable $err){$errors++;}}
pc('Từ chối sai UUID, bank, chiều, ngày và tiền không nguyên',$errors===9);
$matched=payment_payload('DH1',['transferAmount'=>10000]);$e=pay_event($s,$matched);
$similar=array_replace($row,['id'=>'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb','reference_number'=>$matched['referenceCode'],'transaction_date'=>$matched['transactionDate']]);
pc('Trùng nhiều trường chỉ gợi ý kiểm tra, không tự ghép UUID với numeric ID',$service->observe($similar,$bank,'sandbox')==='possible_match');
$unknown=array_replace($similar,['id'=>'cccccccc-cccc-4ccc-8ccc-cccccccccccc','transaction_content'=>'Khong co ma']);
pc('Trùng ref nhưng khác nội dung vẫn là khoản chưa khớp',$service->observe($unknown,$bank,'sandbox')==='missing');
$out=array_replace($row,['id'=>'dddddddd-dddd-4ddd-8ddd-dddddddddddd','amount_in'=>0,'amount_out'=>10000,'transfer_type'=>'out']);
pc('API tiền ra chỉ lưu ignored, không thay đổi số dư',$service->observe($out,$bank,'sandbox')==='ignored');
$calls=[];$pauses=0;$second=array_replace($row,['id'=>'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee']);
$client=new VynxSePayReadClient('fixture-not-a-real-token','sandbox',static function($url)use(&$calls,$row,$second){$calls[]=$url;parse_str(parse_url($url,PHP_URL_QUERY),$query);$page=(int)$query['page'];return ['status'=>200,'body'=>json_encode(['status'=>'success','data'=>[$page===1?$row:$second],'meta'=>['pagination'=>['current_page'=>$page,'has_more'=>$page===1]]])];});
$summary=$service->scan($client,$bank,$from,$to,static function()use(&$pauses){$pauses++;});
pc('Đối soát quét đủ trang, đúng bank và Sandbox cố định',$summary['pages']===2&&$summary['rows']===2&&count($calls)===2&&str_starts_with($calls[0],'https://userapi-sandbox.sepay.vn/v2/transactions?')&&str_contains($calls[0],$bank)&&$pauses===1);
$prior=$db->get_row_safe("SELECT last_success_at FROM commerce_worker_heartbeats WHERE worker_name='commerce-reconciliation'")['last_success_at'];
$limited=new VynxSePayReadClient('fixture','sandbox',static fn($url)=>['status'=>429,'body'=>'']);$threw=false;
try{$service->scan($limited,$bank,$from,$to);}catch(RuntimeException $error){$threw=true;}
$heartbeat=$db->get_row_safe("SELECT status,last_success_at FROM commerce_worker_heartbeats WHERE worker_name='commerce-reconciliation'");
pc('API 429 dừng an toàn, báo lỗi và giữ mốc thành công trước',$threw&&$heartbeat['status']==='error'&&$heartbeat['last_success_at']===$prior);
$bad=new VynxSePayReadClient('fixture','sandbox',static fn($url)=>['status'=>200,'body'=>json_encode(['status'=>'success','data'=>[]])]);$threw=false;
try{$service->scan($bad,$bank,$from,$to);}catch(RuntimeException $error){$threw=true;}
pc('Thiếu metadata không được báo quét đủ giao dịch',$threw);
$secondPageFailure=new VynxSePayReadClient('fixture','sandbox',static function($url)use($second){parse_str(parse_url($url,PHP_URL_QUERY),$query);if($query['page']==='2')return ['status'=>503,'body'=>''];return ['status'=>200,'body'=>json_encode(['status'=>'success','data'=>[$second],'meta'=>['pagination'=>['current_page'=>1,'has_more'=>true]]])];});$threw=false;
try{$service->scan($secondPageFailure,$bank,$from,$to,static fn()=>null);}catch(RuntimeException $error){$threw=true;}
pc('Lỗi giữa trang không đánh dấu lượt quét thành công',$threw&&$db->get_row_safe("SELECT status FROM commerce_worker_heartbeats WHERE worker_name='commerce-reconciliation'")['status']==='error');
$service->scan($client,$bank,$from,$to,static fn()=>null);
pc('Chạy lại sau lỗi không nhân bản chứng cứ API',(int)$sql->query('SELECT COUNT(*) FROM commerce_reconciliation_observations')->fetch_row()[0]===5);
pc('Đối soát không viết inbox giả hoặc hóa đơn mới',(int)$sql->query('SELECT COUNT(*) FROM commerce_payment_events')->fetch_row()[0]===$events+1&&(int)$sql->query('SELECT COUNT(*) FROM invoices')->fetch_row()[0]===$invoices+1);
pc('Chỉ webhook test thật sự mới cộng tiền, API không cộng thêm',(int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0]===$before+10000);
$monitor=vynx_commerce_monitor($db);
pc('Monitor hiện khoản thiếu, chứng cứ mâu thuẫn và worker chưa chạy',$monitor['reconciliation_missing']===2&&$monitor['reconciliation_review']===2&&$monitor['worker_stale']===true&&$monitor['reconciliation_stale']===false&&$monitor['payment_payload_conflicts']>0);
$sql->query('ALTER TABLE commerce_reconciliation_observations MODIFY amount DOUBLE NOT NULL');
pc('Preflight từ chối schema tiền đối soát kiểu float',!!vynx_reconciliation_schema_check($sql)['problems']);
$sql->query('ALTER TABLE commerce_reconciliation_observations MODIFY amount BIGINT UNSIGNED NOT NULL');
$snapshotCount=(int)$sql->query('SELECT COUNT(*) FROM commerce_reconciliation_observations')->fetch_row()[0];
$rollbackRow=array_replace($row,['id'=>'ffffffff-ffff-4fff-8fff-ffffffffffff']);$sql->query("ALTER TABLE commerce_reconciliation_observations ADD CONSTRAINT test_observation_failure CHECK(provider_transaction_id<>'ffffffff-ffff-4fff-8fff-ffffffffffff')");$threw=false;
try{$service->observe($rollbackRow,$bank,'sandbox');}catch(Throwable $error){$threw=true;}
pc('Lỗi lưu đối soát rollback, không mất/chỉnh chứng cứ cũ',$threw&&(int)$sql->query('SELECT COUNT(*) FROM commerce_reconciliation_observations')->fetch_row()[0]===$snapshotCount);
$sql->query('ALTER TABLE commerce_reconciliation_observations DROP CONSTRAINT test_observation_failure');
