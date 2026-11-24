<?php
require_once __DIR__.'/admin_permissions.php';
// VYNX-FEATURE: SALES_MODE | Nguồn sản phẩm khác phương thức trả tiền. Đổi mode không sửa/xóa catalog hay dịch vụ cũ.
function vynx_sales_mode($db): ?string
{
    $mode=$db->site('sales_mode');
    return in_array($mode,['project','provider'],true)?$mode:null;
}

function vynx_sales_provider($db,string $fallback): string
{
    return match(vynx_sales_mode($db)){'project'=>'demo','provider'=>'live',default=>$fallback};
}

function vynx_sales_assert_payment_mode($db,array $items): void
{
    foreach($items as $item){
        $snapshot=json_decode($item['snapshot_json'],true,32,JSON_THROW_ON_ERROR);
        $mode=$snapshot['sales_mode']??'legacy';
        if($mode!==(vynx_sales_mode($db)??'legacy'))throw new VynxCommerceException('Chế độ bán hàng đã thay đổi. Vui lòng tạo đơn mới; đơn này chưa thu tiền.',409);
    }
}

// Hosting NCC chỉ niêm yết gói có trong phản hồi WHM hiện hành và có giá bán đã cấu hình ở DB.
function vynx_sales_hosting_packages($db,?callable $fetch=null): array
{
    $mode=vynx_sales_mode($db);
    if($mode==='project')return $db->get_list_safe('SELECT * FROM hosting_packages WHERE status=1 ORDER BY id');
    $whm=$db->get_row_safe('SELECT * FROM whm_info WHERE status=1 ORDER BY id LIMIT 1');
    if(!$whm)return [];
    $packages=$db->get_list_safe('SELECT * FROM hosting_packages WHERE status=1 AND whm_id=? ORDER BY id',[(int)$whm['id']]);
    if($mode===null)return $packages;
    if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE)return [];
    if(!$fetch){require_once __DIR__.'/hosting.php';$fetch=static fn($server)=>getHostingPackageViaAPI($server['ip'],$server['username'],$server['password']);}
    try{$response=$fetch($whm);}catch(Throwable $e){return [];}
    $remote=$response['data']['pkg']??$response['package']??null;
    if((int)($response['metadata']['result']??0)!==1||!is_array($remote))return [];
    $names=array_filter(array_column(array_filter($remote,'is_array'),'name'),'is_string');
    return array_values(array_filter($packages,static fn($p)=>!str_starts_with($p['package_name'],'vynx_demo_')&&in_array($p['package_name'],$names,true)));
}

function vynx_sales_vps_plans($db,array $plans): array
{
    if(vynx_sales_mode($db)!=='provider')return $plans;
    $local=[];foreach($db->get_list_safe('SELECT product_id,status,local_catalog FROM tbl_cloudvps_packages') as $row)$local[(int)$row['product_id']]=$row;
    return array_values(array_filter($plans,static function($plan)use($local){$row=$local[(int)$plan['id']]??null;return !$row||((int)$row['local_catalog']!==1&&(int)$row['status']===1);}));
}

function vynx_sales_save_mode($db,array $actor,array $input,string $token): void
{
    if(!vynx_admin_can($actor,'system.write'))throw new InvalidArgumentException('Chỉ quản trị viên có quyền cấu hình hệ thống được đổi chế độ.');
    if($token===''||!is_string($input['csrf_token']??null)||!hash_equals($token,$input['csrf_token']))throw new InvalidArgumentException('Phiên xác thực không hợp lệ.');
    $mode=$input['sales_mode']??null;
    if(!in_array($mode,['project','provider'],true)||($input['confirmed']??'')!=='1')throw new InvalidArgumentException('Cần chọn và xác nhận chế độ kinh doanh.');
    if($mode==='provider'&&defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE)throw new InvalidArgumentException('Môi trường đang khóa kết nối bên ngoài. Không thể bật nhà cung cấp tại đây.');
    $db->transaction(static function($db)use($mode,$actor){
        // Payment giữ shared lock ở cùng option; đổi mode đợi giao dịch đang thu tiền kết thúc.
        $before=$db->get_row_safe('SELECT value FROM options WHERE `key`=? FOR UPDATE',['sales_mode']);
        $identity=$db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$identity||!vynx_admin_can($identity,'system.write'))throw new InvalidArgumentException('Quyền cấu hình đã thay đổi.');
        if(($before['value']??null)!==$mode&&$db->get_row_safe("SHOW TABLES LIKE 'commerce_preorders'")){
            $pending=$db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE o.payment_status='partial' AND p.status NOT IN ('refunded','refund_requested') OR EXISTS(SELECT 1 FROM commerce_preorder_payments pp JOIN commerce_payments pay ON pay.id=pp.payment_id WHERE pp.order_id=o.id AND pay.method='sepay' AND pay.status='pending' AND pay.expires_at>NOW())");
            if((int)$pending['n']>0)throw new InvalidArgumentException('Còn đơn đang giữ cọc hoặc chờ ngân hàng xác nhận. Cần xử lý các đơn này trước khi đổi chế độ.');
        }
        $db->query_safe('INSERT INTO options (`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',['sales_mode',$mode]);
        $db->insert_safe('logs',['user_id'=>(int)$actor['id'],'action'=>'Đổi chế độ kinh doanh từ '.($before['value']??'kế thừa').' sang '.$mode.'; giữ nguyên sản phẩm, đơn và thanh toán.','ip'=>$_SERVER['REMOTE_ADDR']??'','device'=>substr($_SERVER['HTTP_USER_AGENT']??'CLI',0,500),'create_date'=>date('Y-m-d H:i:s')]);
    });
}
