<?php
// Kiểm hợp đồng catalog bằng adapter dữ liệu thuần; không đọc .env, không gọi API hoặc DB production.
if(in_array('--bank-guard-on',$argv,true)||in_array('--bank-guard-off',$argv,true)){
    define('VYNX_PRESENTATION_MODE',true);define('VYNX_PUBLIC_PROJECT_MODE',true);define('VYNX_PROJECT_PAYMENTS_ENABLED',in_array('--bank-guard-on',$argv,true));
    require_once dirname(__DIR__).'/backend/services/commerce_payment.php';
    $db=new class{public function site($key){return '1';}};echo vynx_payment_sepay_enabled($db)?'1':'0';exit;
}
require_once dirname(__DIR__).'/backend/services/commerce.php';
require_once dirname(__DIR__).'/backend/services/vps_api.php';
$checks=[];
function sm(string $label,bool $ok): void{global $checks;$checks[]=$ok;echo ($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;}
$db=new class {
    public $mode='project';
    public array $hosting=[['id'=>1,'name'=>'Hosting giữ nguyên','package_name'=>'vynx_demo_local'],['id'=>2,'name'=>'Hosting NCC','package_name'=>'remote_a'],['id'=>3,'name'=>'Gói cũ chưa có ở NCC','package_name'=>'remote_old']];
    public function site($key){return ['sales_mode'=>$this->mode,'vps_external_enabled'=>'0','vps_api_url'=>'http://127.0.0.1:1/disabled','vps_api_token'=>'fixture-only'][$key]??null;}
    public function get_row_safe($sql,$params=[]){return ['id'=>1,'ip'=>'127.0.0.1','username'=>'fixture','password'=>'fixture'];}
    public function get_list_safe($sql,$params=[]){return str_contains($sql,'tbl_cloudvps_packages')?[['product_id'=>1,'local_catalog'=>1,'status'=>1],['product_id'=>2,'local_catalog'=>0,'status'=>0],['product_id'=>3,'local_catalog'=>0,'status'=>1]]:$this->hosting;}
};
$before=$db->hosting;$calls=0;
foreach(['staff','sp_admin','member','ai_bot'] as $role){try{vynx_sales_save_mode($db,['id'=>1,'level'=>$role],['csrf_token'=>'fixture-token','sales_mode'=>'project','confirmed'=>'1'],'fixture-token');sm('Đổi mode từ chối '.$role.' trước DB',false);}catch(InvalidArgumentException $e){sm('Đổi mode từ chối '.$role.' trước DB',true);}}
$fetch=static function($server)use(&$calls){$calls++;return ['metadata'=>['result'=>1],'data'=>['pkg'=>[['name'=>'remote_a']]]];};
sm('Đồ án đọc nguyên catalog DB và không gọi WHM',vynx_sales_hosting_packages($db,$fetch)===$before&&$calls===0);
$db->mode='provider';
sm('NCC chỉ hiện gói có trong WHM và có giá DB',array_column(vynx_sales_hosting_packages($db,$fetch),'id')===[2]&&$calls===1);
sm('WHM lỗi không lấy sản phẩm đồ án thay thế',vynx_sales_hosting_packages($db,static fn()=>['metadata'=>['result'=>0]])===[]);
sm('WHM timeout không lấy catalog local',vynx_sales_hosting_packages($db,static function(){throw new RuntimeException('fixture');})===[]);
sm('WHM response sai định dạng bị chặn',vynx_sales_hosting_packages($db,static fn()=>['metadata'=>['result'=>1],'data'=>['pkg'=>'invalid']])===[]);
sm('Đổi chế độ không sửa/xóa gói cũ',$db->hosting===$before);
$plans=[['id'=>1],['id'=>2],['id'=>3],['id'=>4]];
sm('VPS NCC loại gói local trùng mã và gói đã ẩn',array_column(vynx_sales_vps_plans($db,$plans),'id')===[3,4]);
$db->mode='project';sm('VPS đồ án không bị bộ lọc NCC thay dữ liệu',vynx_sales_vps_plans($db,$plans)===$plans);
vynx_sales_assert_payment_mode($db,[['snapshot_json'=>'{"sales_mode":"project"}']]);sm('Snapshot đúng mode được thanh toán',true);
try{vynx_sales_assert_payment_mode($db,[['snapshot_json'=>'{"sales_mode":"provider"}']]);sm('Sai mode bị chặn trước trừ tiền',false);}catch(VynxCommerceException $e){sm('Sai mode bị chặn trước trừ tiền',$e->getCode()===409);}
$root=sys_get_temp_dir().'/vynx-provider-cache-'.bin2hex(random_bytes(8));mkdir($root,0700);mkdir($root.'/upload',0700);$savedRoot=$_SERVER['DOCUMENT_ROOT']??null;$_SERVER['DOCUMENT_ROOT']=$root;
try{
    file_put_contents($root.'/upload/cache_vps_plans.json',json_encode([['id'=>1,'name'=>'Fixture stale catalog']]));$db->mode='provider';
    $result=(new TdhostAPI('live'))->getProducts();sm('VPS NCC lỗi không quay về cache cũ',($result['error']??0)===1&&!isset($result['data']));
}finally{unlink($root.'/upload/cache_vps_plans.json');rmdir($root.'/upload');rmdir($root);if($savedRoot===null)unset($_SERVER['DOCUMENT_ROOT']);else $_SERVER['DOCUMENT_ROOT']=$savedRoot;}
foreach(['off'=>'0','on'=>'1'] as $flag=>$expected){$proc=proc_open([PHP_BINARY,__FILE__,'--bank-guard-'.$flag],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($proc);sm('QR đồ án chỉ mở khi guard ngân hàng được duyệt: '.$flag,$code===0&&$out===$expected);}
echo 'Kết quả: '.count(array_filter($checks)).'/'.count($checks).PHP_EOL;exit(in_array(false,$checks,true)?1:0);
