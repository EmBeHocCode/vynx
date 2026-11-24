<?php
// MariaDB thật, DB ngẫu nhiên riêng. Không nạp config web hoặc gọi provider/SMTP/AI.
require_once dirname(__DIR__).'/backend/services/commerce.php';
require_once dirname(__DIR__).'/backend/services/db.php';
require_once dirname(__DIR__).'/backend/services/admin_permissions.php';
require_once dirname(__DIR__).'/scripts/commerce-schema.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$child=in_array('--race',$argv,true);$name=$child?(string)getenv('VYNX_COMMERCE_TEST_DB'):'vynx_test_commerce_'.bin2hex(random_bytes(8));
if(!preg_match('/^vynx_test_commerce_[a-f0-9]{16}$/D',$name))throw new RuntimeException('Isolated database only');
define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);
$db=new DB();$admin=new mysqli('localhost',username,password);$created=false;$checks=[];$raceFiles=[];$children=[];
function cc(string $label,bool $ok):void{global $checks;$checks[$label]=$ok;echo ($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;}
function fails(callable $call,int $code):bool{try{$call();return false;}catch(VynxCommerceException $e){return $e->getCode()===$code;}}
function commerce_test_service($db):VynxCommerce{return new VynxCommerce($db,static function($item)use($db){$row=$db->get_row_safe('SELECT * FROM test_catalog WHERE id=?',[$item['product_id']]);return ['name'=>$row['name']??'Unavailable','unit_price'=>(int)($row['price']??0)*$item['months'],'specification'=>['cpu'=>2,'ram'=>4]];});}
function commerce_test_checkout($service,$user,$cart,string $key):array{$quote=$service->quote($user,(int)$cart['id'],$cart['revision']);return ['cart_id'=>$cart['id'],'revision'=>$cart['revision'],'quote_hash'=>$quote['hash'],'checkout_key'=>$key,'accept_policies'=>'1'];}
if($child){
    try{$payload=json_decode(file_get_contents($argv[2]),true,512,JSON_THROW_ON_ERROR);$service=commerce_test_service($db);$out=($payload['mode']??'')==='direct'?$service->purchaseCheckout(['id'=>7],$payload):$service->checkout(['id'=>1],$payload);echo json_encode($out);exit(0);}
    catch(Throwable $e){echo get_class($e).':'.$e->getCode();exit(1);}
}
try{
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);$db->query('SET NAMES utf8mb4');
    $sql=file_get_contents(dirname(__DIR__).'/backend/migrations/20261121_commerce_phase1.sql');
    for($i=0;$i<2;$i++){$admin->multi_query($sql);do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());}
    $schema=vynx_commerce_schema_check($admin);cc('Migration chạy lại an toàn; đủ 7 bảng InnoDB và khóa UNIQUE',!$schema['problems']&&!$schema['missing']);
    $admin->query('ALTER TABLE commerce_orders MODIFY total INT UNSIGNED NOT NULL');cc('Preflight từ chối kiểu tiền sai',!!vynx_commerce_schema_check($admin)['problems']);$admin->query('ALTER TABLE commerce_orders MODIFY total BIGINT UNSIGNED NOT NULL');
    $admin->query('ALTER TABLE commerce_orders DROP INDEX checkout_once');cc('Preflight phát hiện mất khóa chống trùng',!!vynx_commerce_schema_check($admin)['problems']);$admin->query('ALTER TABLE commerce_orders ADD UNIQUE KEY checkout_once(user_id,checkout_key)');
    $admin->query('CREATE TABLE orders(id INT) ENGINE=InnoDB');cc('Preflight phát hiện bảng Orders tương đương',count(vynx_commerce_schema_check($admin)['problems'])===1);$admin->query('DROP TABLE orders');
    $admin->query('CREATE TABLE test_catalog(id INT PRIMARY KEY,name VARCHAR(100),price INT) ENGINE=InnoDB');
    $admin->query('CREATE TABLE options (`key` VARCHAR(100) PRIMARY KEY,value TEXT) ENGINE=InnoDB');
    $admin->query("INSERT INTO test_catalog VALUES(1,'VPS Nâng cao',100000),(2,'Hosting Phổ thông',20000)");
    $admin->query("INSERT INTO commerce_supply VALUES('vps',1,'available',30,'Fixture supply only',8,NOW(),DATE_ADD(NOW(),INTERVAL 5 MINUTE)),('hosting',2,'available',30,'Fixture supply only',8,NOW(),DATE_ADD(NOW(),INTERVAL 5 MINUTE))");
    $service=commerce_test_service($db);$user=['id'=>1,'level'=>'user'];$other=['id'=>2];$adminUser=['id'=>8,'level'=>'admin'];
    $vps=['product_kind'=>'vps','product_id'=>1,'months'=>1,'quantity'=>2,'os_id'=>1,'cpu'=>0,'ram'=>0,'disk'=>0,'server_name'=>'Máy web'];
    $hosting=['product_kind'=>'hosting','product_id'=>2,'months'=>3,'quantity'=>1,'domain'=>'owned.example'];
    $cart=$service->cart($user);cc('Một tài khoản có một giỏ chính',$service->cart($user)['id']===$cart['id']);
    $first=$cart;$cart=$service->mutate($user,$vps+['cart_id'=>$cart['id'],'revision'=>$cart['revision']],'add');
    cc('Thêm VPS và tăng revision',count($cart['items'])===1&&(int)$cart['revision']===1);
    cc('Hai tab: ghi bằng revision cũ bị chặn',fails(fn()=>$service->mutate($user,$hosting+['cart_id'=>$first['id'],'revision'=>$first['revision']],'add'),409));
    $cart=$service->mutate($user,$hosting+['cart_id'=>$cart['id'],'revision'=>$cart['revision']],'add');
    $more=$vps;$more['cpu']=2;$more['months']=6;$more['quantity']=1;
    $cart=$service->mutate($user,$more+['cart_id'=>$cart['id'],'revision'=>$cart['revision']],'add');
    cc('Nhiều sản phẩm, cùng gói khác cấu hình và chu kỳ',count($cart['items'])===3&&$cart['items'][0]['configuration']['cpu']!==$cart['items'][2]['configuration']['cpu']);
    $update=$vps;$update['quantity']=3;
    $cart=$service->mutate($user,$update+['cart_id'=>$cart['id'],'revision'=>$cart['revision'],'item_id'=>$cart['items'][0]['id']],'update');
    cc('Cập nhật số lượng',(int)$cart['items'][0]['quantity']===3);
    cc('Không cho Hosting nhiều bản cùng domain',fails(fn()=>vynx_commerce_item(array_replace($hosting,['quantity'=>2])),400));
    cc('Không nhận sản phẩm Domain',fails(fn()=>vynx_commerce_item(array_replace($vps,['product_kind'=>'domain'])),400));
    cc('Không nhận cấu hình âm',fails(fn()=>vynx_commerce_item(array_replace($vps,['cpu'=>-1])),400));
    cc('Không cho trùng domain trong giỏ',fails(fn()=>$service->mutate($user,$hosting+['cart_id'=>$cart['id'],'revision'=>$cart['revision']],'add'),409));
    cc('Không sửa hoặc đọc giỏ tài khoản khác',fails(fn()=>$service->cart($other,(int)$cart['id']),404)&&fails(fn()=>$service->mutate($other,$vps+['cart_id'=>$cart['id'],'revision'=>$cart['revision']],'add'),404));
    $input=commerce_test_checkout($service,$user,$cart,'commerce-price-check-01');$admin->query('UPDATE test_catalog SET price=110000 WHERE id=1');
    cc('Giá thay đổi chặn checkout thay vì âm thầm chốt giá mới',fails(fn()=>$service->checkout($user,$input),409));
    foreach(['out_of_stock','maintenance','unknown'] as $state){
        $admin->query("UPDATE commerce_supply SET availability='$state' WHERE product_kind='vps'");$quote=$service->quote($user,(int)$cart['id'],$cart['revision']);
        $input=commerce_test_checkout($service,$user,$cart,'commerce-stock-'.$state);
        cc('Chặn toàn giỏ khi '.$state,!$quote['available']&&fails(fn()=>$service->checkout($user,$input),409));
    }
    $admin->query("UPDATE commerce_supply SET availability='available',capacity=3 WHERE product_kind='vps'");
    cc('Gộp nhu cầu cùng gói qua nhiều cấu hình để kiểm capacity',!$service->quote($user,(int)$cart['id'],$cart['revision'])['available']);
    $admin->query("UPDATE commerce_supply SET capacity=30,valid_until=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE product_kind='vps'");
    cc('Xác minh nguồn cấp hết hạn trở thành unknown',!$service->quote($user,(int)$cart['id'],$cart['revision'])['available']);
    $admin->query("UPDATE commerce_supply SET verified_at=NOW(),valid_until=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE product_kind='vps'");
    $input=commerce_test_checkout($service,$user,$cart,'commerce-good-checkout-01');$input['total']=1;$input['user_id']=999;$input['payment_status']='paid';
    cc('Checkout cần đồng ý chính sách',fails(fn()=>$service->checkout($user,array_replace($input,['accept_policies'=>'0'])),400));
    $result=$service->checkout($user,$input);$order=$service->order($user,$result['public_id']);
    cc('Checkout tạo Order và snapshot giá server, không tin giá/trạng thái từ frontend',(int)$order['total']===1050000&&$order['payment_status']==='unpaid'&&$order['fulfillment_status']==='not_started'&&(int)$order['user_id']===1&&count($order['items'])===3);
    cc('Giỏ được dọn sau COMMIT',count($service->cart($user)['items'])===0);
    $replay=$service->checkout($user,$input);cc('Checkout trùng replay cùng đơn sau khi giỏ đã dọn',$replay['replayed']&&$replay['public_id']===$result['public_id']);
    cc('Mã idempotency không tái dùng cho nội dung khác',fails(fn()=>$service->checkout($user,array_replace($input,['quote_hash'=>str_repeat('a',64)])),409));
    cc('Không đọc đơn tài khoản khác',fails(fn()=>$service->order($other,$result['public_id']),404));
    $snap=$order['items'][0]['snapshot_json'];$admin->query("UPDATE test_catalog SET name='Changed',price=999 WHERE id=1");
    cc('Snapshot không đổi khi catalog đổi',$service->order($user,$result['public_id'])['items'][0]['snapshot_json']===$snap);
    $admin->multi_query($sql);do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());
    cc('Chạy lại migration giữ nguyên dữ liệu đơn và snapshot',$service->order($user,$result['public_id'])['items'][0]['snapshot_json']===$snap);
    cc('Khách không có quyền admin',fails(fn()=>$service->orders($user,1,true),403));
    cc('Staff chỉ xem, không xác nhận đơn',vynx_admin_can(['id'=>4,'level'=>'staff'],'orders.view')&&!vynx_admin_can(['id'=>4,'level'=>'staff'],'orders.write'));
    $service->manage($adminUser,['public_id'=>$result['public_id'],'revision'=>1,'operation'=>'confirm','note'=>'Đã kiểm tra thông tin đơn.']);
    $order=$service->order($user,$result['public_id']);cc('Admin xác nhận đơn nhưng không đánh dấu paid/fulfilled',$order['order_status']==='confirmed'&&$order['payment_status']==='unpaid'&&$order['fulfillment_status']==='not_started');
    cc('Admin cũ revision bị chặn',fails(fn()=>$service->manage($adminUser,['public_id'=>$result['public_id'],'revision'=>1,'operation'=>'cancel','note'=>'Hủy theo yêu cầu.']),409));
    $service->manage($adminUser,['public_id'=>$result['public_id'],'revision'=>2,'operation'=>'cancel','note'=>'Hủy theo yêu cầu.']);cc('Admin hủy đơn chưa thu tiền',$service->order($user,$result['public_id'])['order_status']==='cancelled');
    $main=$service->cart($user);$direct=$service->buyNow($user,$vps+['password'=>'DO_NOT_STORE','api_key'=>'DO_NOT_STORE']);
    cc('Buy Now tách giỏ chính và không lưu bí mật',$direct['id']!==$main['id']&&!str_contains(vynx_commerce_json($direct),'DO_NOT_STORE'));
    $directInput=commerce_test_checkout($service,$user,$direct,'commerce-buy-now-0001');$directResult=$service->checkout($user,$directInput);cc('Buy Now đi qua cùng checkout và Order Service',!!$service->order($user,$directResult['public_id']));
    $expired=$service->buyNow($user,$vps);$expiredInput=commerce_test_checkout($service,$user,$expired,'commerce-quote-expire-1');$admin->query('UPDATE commerce_carts SET quoted_at=DATE_SUB(NOW(),INTERVAL 6 MINUTE) WHERE id='.(int)$expired['id']);
    cc('Quote quá 5 phút phải xác nhận lại',fails(fn()=>$service->checkout($user,$expiredInput),409));
    $remove=$service->mutate($user,['cart_id'=>$expired['id'],'revision'=>$expired['revision'],'item_id'=>$expired['items'][0]['id']],'remove');cc('Xóa dòng sản phẩm',!$remove['items']);
    $wait=$service->waitlist($user,$hosting);$service->waitlist($user,$hosting);cc('Waitlist không tạo đơn và chống đăng ký trùng',(int)$admin->query('SELECT COUNT(*) FROM commerce_waitlist')->fetch_row()[0]===1&&str_contains($wait['message'],'Không thu tiền'));
    $partial=$service->buyNow($other,$vps);
    $partial=$service->mutate($other,$hosting+['cart_id'=>$partial['id'],'revision'=>$partial['revision']],'add');
    $selectedId=(int)$partial['items'][0]['id'];$unselectedId=(int)$partial['items'][1]['id'];
    $admin->query("UPDATE commerce_supply SET availability='unknown' WHERE product_kind='hosting'");
    $partialQuote=$service->quote($other,(int)$partial['id'],$partial['revision'],[$selectedId]);
    cc('Chỉ báo giá/tổng cho dòng đã chọn; món unknown không chọn không chặn',$partialQuote['available']&&count($partialQuote['items'])===1&&count($partialQuote['display_items'])===2&&$partialQuote['total']===1998);
    $foreign=$service->buyNow($user,$vps);
    cc('Không chọn dòng từ giỏ khác',fails(fn()=>$service->quote($other,(int)$partial['id'],$partial['revision'],[(int)$foreign['items'][0]['id']]),404));
    foreach(['{}','null','[1,1]','[1,-2]','not-json'] as $invalid)cc('Selection JSON không hợp lệ bị chặn: '.$invalid,fails(fn()=>vynx_commerce_selection_input(['selection_json'=>$invalid]),400));
    $partialInput=['cart_id'=>$partial['id'],'revision'=>$partial['revision'],'quote_hash'=>$partialQuote['hash'],'checkout_key'=>'commerce-selected-0001','accept_policies'=>'1','selection_json'=>json_encode([$selectedId])];
    cc('Không tự đổi tập đã chọn sau khi xác nhận báo giá',fails(fn()=>$service->checkout($other,array_replace($partialInput,['selection_json'=>json_encode([$selectedId,$unselectedId])])),409));
    cc('Không có sản phẩm được chọn không tạo Order',fails(fn()=>$service->checkout($other,array_replace($partialInput,['selection_json'=>'[]'])),400));
    $admin->query('UPDATE test_catalog SET price=20001 WHERE id=2');
    $partialResult=$service->checkout($other,$partialInput);$partialOrder=$service->order($other,$partialResult['public_id']);$remaining=$service->cart($other,(int)$partial['id']);
    cc('Đổi giá món không chọn không làm sai checkout đã chọn',(int)$partialOrder['total']===1998&&count($partialOrder['items'])===1);
    cc('Tạo đơn một phần giữ nguyên dòng không chọn trong giỏ',count($remaining['items'])===1&&(int)$remaining['items'][0]['id']===$unselectedId&&(int)$remaining['revision']===(int)$partial['revision']+1);
    cc('Replay checkout một phần không tạo thêm đơn hoặc xóa món còn lại',$service->checkout($other,$partialInput)['public_id']===$partialResult['public_id']&&count($service->cart($other,(int)$partial['id'])['items'])===1);
    $noSelection=$service->quote($other,(int)$remaining['id'],$remaining['revision'],[]);cc('Bỏ chọn tất cả trả tổng 0 và chưa sẵn sàng',$noSelection['total']===0&&!$noSelection['available']&&!$noSelection['items']);
    $admin->query("UPDATE commerce_supply SET availability='available' WHERE product_kind='hosting'");
    // Lỗi ở bước CUỐI, sau INSERT order/items/event và DELETE giỏ: tất cả phải rollback cùng nhau.
    $rollback=$service->buyNow(['id'=>3],$vps);$rollback=$service->mutate(['id'=>3],$vps+['cart_id'=>$rollback['id'],'revision'=>0,'item_id'=>$rollback['items'][0]['id']],'update');
    $rollbackInput=commerce_test_checkout($service,['id'=>3],$rollback,'commerce-rollback-0001');
    $admin->query('ALTER TABLE commerce_carts ADD CONSTRAINT fixture_rollback CHECK(user_id<>3 OR revision<2)');
    try{$service->checkout(['id'=>3],$rollbackInput);$rolled=false;}catch(Throwable $ex){$rolled=true;}
    cc('Lỗi DB cuối checkout rollback đơn, items, event và khôi phục giỏ',$rolled&&(int)$admin->query('SELECT COUNT(*) FROM commerce_orders WHERE user_id=3')->fetch_row()[0]===0&&count($service->cart(['id'=>3],(int)$rollback['id'])['items'])===1);
    $admin->query('ALTER TABLE commerce_carts DROP CONSTRAINT fixture_rollback');
    $race=$service->buyNow($user,$vps);$raceInput=commerce_test_checkout($service,$user,$race,'commerce-concurrent-0001');
    $file=sys_get_temp_dir().'/vynx-commerce-race-'.bin2hex(random_bytes(8)).'.json';$raceFiles[]=$file;
    // Dữ liệu fixture do test sinh, không phải code hoặc cấu hình thật.
    file_put_contents($file,vynx_commerce_json($raceInput));$env=getenv();$env['VYNX_COMMERCE_TEST_DB']=$name;
    for($i=0;$i<2;$i++){$p=proc_open([PHP_BINARY,__FILE__,'--race',$file],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__,$env);fclose($pipes[0]);$children[]=[$p,$pipes];}
    $raceResults=[];foreach($children as [$p,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($p);$raceResults[]=$code===0?json_decode($out,true):['error'=>$out.$err];}$children=[];
    cc('Hai tiến trình checkout đồng thời cùng key tạo đúng một Order',isset($raceResults[0]['public_id'],$raceResults[1]['public_id'])&&$raceResults[0]['public_id']===$raceResults[1]['public_id']&&(int)$admin->query("SELECT COUNT(*) FROM commerce_orders WHERE checkout_key='commerce-concurrent-0001'")->fetch_row()[0]===1);
    if(isset($raceResults[0]['error'])||isset($raceResults[1]['error']))echo json_encode($raceResults).PHP_EOL;
    $directUser=['id'=>4];$purchase=$vps+['request_key'=>'direct-purchase-test-001','total'=>1,'user_id'=>999];
    $q=$service->purchaseQuote($directUser,$purchase);$q2=$service->purchaseQuote($directUser,$purchase);
    cc('Mua trực tiếp: mở lại cùng ý định dùng một bản nháp và cùng báo giá',$q['cart_id']===$q2['cart_id']&&$q['hash']===$q2['hash']);
    cc('Mua trực tiếp: không tái dùng mã cho cấu hình khác',fails(fn()=>$service->purchaseQuote($directUser,array_replace($purchase,['months'=>6])),409));
    $directInput=['request_key'=>$purchase['request_key'],'quote_hash'=>$q['hash'],'accept_policies'=>'1','cart_id'=>999,'total'=>1,'payment_status'=>'paid'];
    cc('Mua trực tiếp: không dùng được báo giá của người khác',fails(fn()=>$service->purchaseCheckout(['id'=>5],$directInput),404));
    cc('Mua trực tiếp: phải đồng ý chính sách',fails(fn()=>$service->purchaseCheckout($directUser,array_replace($directInput,['accept_policies'=>'0'])),400));
    $admin->query('UPDATE test_catalog SET price=1000 WHERE id=1');
    cc('Mua trực tiếp: giá đổi bị chặn',fails(fn()=>$service->purchaseCheckout($directUser,$directInput),409));
    $q=$service->purchaseQuote($directUser,$purchase);$directInput['quote_hash']=$q['hash'];
    $admin->query("UPDATE commerce_supply SET availability='unknown' WHERE product_kind='vps'");
    cc('Mua trực tiếp: unknown chặn tạo đơn',fails(fn()=>$service->purchaseCheckout($directUser,$directInput),409));
    $admin->query("UPDATE commerce_supply SET availability='available' WHERE product_kind='vps'");
    $directResult=$service->purchaseCheckout($directUser,$directInput);$directOrder=$service->order($directUser,$directResult['public_id']);
    cc('Mua trực tiếp: chỉ tạo đơn unpaid bằng giá server, chưa cấp dịch vụ',(int)$directOrder['total']===2000&&$directOrder['payment_status']==='unpaid'&&$directOrder['fulfillment_status']==='not_started');
    cc('Mua trực tiếp: mất response gửi lại trả đúng đơn',$service->purchaseCheckout($directUser,$directInput)['public_id']===$directResult['public_id']);
    cc('Mua trực tiếp: mở lại sau tạo đơn trả link khôi phục',$service->purchaseQuote($directUser,$purchase)['order']['public_id']===$directResult['public_id']);
    cc('Mua trực tiếp: hash khác không thể ghi đè yêu cầu đã tạo',fails(fn()=>$service->purchaseCheckout($directUser,array_replace($directInput,['quote_hash'=>str_repeat('a',64)])),409));
    $hq=$service->purchaseQuote($directUser,$hosting+['request_key'=>'direct-hosting-test-001']);
    $ho=$service->purchaseCheckout($directUser,['request_key'=>'direct-hosting-test-001','quote_hash'=>$hq['hash'],'accept_policies'=>'1']);
    cc('Mua trực tiếp: Hosting giữ đúng domain và chu kỳ trong snapshot',json_decode($service->order($directUser,$ho['public_id'])['items'][0]['snapshot_json'],true)['configuration']['domain']==='owned.example');
    $expiry=['request_key'=>'direct-expiry-test-001']+$vps;$eq=$service->purchaseQuote($directUser,$expiry);
    $admin->query('UPDATE commerce_carts SET quoted_at=DATE_SUB(NOW(),INTERVAL 6 MINUTE) WHERE id='.(int)$eq['cart_id']);
    cc('Mua trực tiếp: báo giá hết hạn không tạo Order',fails(fn()=>$service->purchaseCheckout($directUser,['request_key'=>$expiry['request_key'],'quote_hash'=>$eq['hash'],'accept_policies'=>'1']),409));
    $rq=$service->purchaseQuote(['id'=>6],$vps+['request_key'=>'direct-rollback-0001']);
    $admin->query('ALTER TABLE commerce_carts ADD CONSTRAINT direct_rollback CHECK(user_id<>6 OR revision<1)');
    try{$service->purchaseCheckout(['id'=>6],['request_key'=>'direct-rollback-0001','quote_hash'=>$rq['hash'],'accept_policies'=>'1']);$rolled=false;}catch(Throwable $e){$rolled=true;}
    cc('Mua trực tiếp: lỗi DB cuối rollback toàn bộ đơn và giữ bản nháp',$rolled&&(int)$admin->query('SELECT COUNT(*) FROM commerce_orders WHERE user_id=6')->fetch_row()[0]===0&&count($service->cart(['id'=>6],(int)$rq['cart_id'])['items'])===1);
    $admin->query('ALTER TABLE commerce_carts DROP CONSTRAINT direct_rollback');
    $dq=$service->purchaseQuote(['id'=>7],$vps+['request_key'=>'direct-concurrent-001']);
    file_put_contents($file,vynx_commerce_json(['mode'=>'direct','request_key'=>'direct-concurrent-001','quote_hash'=>$dq['hash'],'accept_policies'=>'1']));
    for($i=0;$i<2;$i++){$p=proc_open([PHP_BINARY,__FILE__,'--race',$file],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,__DIR__,$env);fclose($pipes[0]);$children[]=[$p,$pipes];}
    $raceResults=[];foreach($children as [$p,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($p);$raceResults[]=$code===0?json_decode($out,true):['error'=>$out.$err];}$children=[];
    cc('Mua trực tiếp: hai process đồng thời chỉ tạo một Order',isset($raceResults[0]['public_id'],$raceResults[1]['public_id'])&&$raceResults[0]['public_id']===$raceResults[1]['public_id']&&(int)$admin->query('SELECT COUNT(*) FROM commerce_orders WHERE user_id=7')->fetch_row()[0]===1);
}catch(Throwable $e){cc('Suite completed: '.get_class($e).': '.$e->getMessage(),false);}
finally{
    foreach($children as [$p,$pipes]){proc_terminate($p);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($p);}
    $db->dis_connect();
    if($created&&preg_match('/^vynx_test_commerce_[a-f0-9]{16}$/D',$name))$admin->query("DROP DATABASE `$name`");
    foreach($raceFiles as $file)if(is_file($file))unlink($file);
}
echo 'Kết quả: '.count(array_filter($checks)).'/'.count($checks).PHP_EOL;exit(in_array(false,$checks,true)?1:0);
