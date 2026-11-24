<?php
// VYNX-FEATURE: COMMERCE_ADMIN_VIEW | Chỉ bổ sung dữ liệu hiển thị; không ghi đơn, ví hoặc trạng thái dịch vụ.
require_once __DIR__.'/admin_permissions.php';

function vynx_admin_commerce_view($db,array $actor,array $orders,int $waitPage=1,bool $withWaitlist=true): array
{
    if(!vynx_admin_can($actor,'orders.view'))throw new DomainException('Không có quyền xem đơn hàng.');
    $result=['customers'=>[],'products'=>[],'waitlist'=>[],'wait_total'=>0,'wait_page'=>1];
    if($withWaitlist){
        $result['wait_total']=(int)$db->get_row_safe('SELECT COUNT(*) n FROM commerce_waitlist')['n'];
        $result['wait_page']=max(1,min($waitPage,(int)max(1,ceil($result['wait_total']/20))));
        $offset=($result['wait_page']-1)*20;
        // VPS dùng product_id bên catalog, Hosting dùng id. Subquery LIMIT 1 không làm nhân bản đăng ký chờ.
        $result['waitlist']=$db->get_list_safe("SELECT w.id,w.user_id,w.product_kind,w.product_id,w.status,w.created_at,
            CASE WHEN w.product_kind='vps' THEN (SELECT p.name FROM tbl_cloudvps_packages p WHERE p.product_id=w.product_id ORDER BY p.id LIMIT 1)
                 WHEN w.product_kind='hosting' THEN (SELECT p.name FROM hosting_packages p WHERE p.id=w.product_id LIMIT 1) END product_name
            FROM commerce_waitlist w ORDER BY w.id DESC LIMIT 20 OFFSET $offset");
    }
    // Lấy tên khách theo lô, không gọi một truy vấn riêng cho từng dòng và không lấy email/mật khẩu.
    $users=array_values(array_unique(array_map('intval',array_merge(array_column($orders,'user_id'),array_column($result['waitlist'],'user_id')))));
    if($users){
        $marks=implode(',',array_fill(0,count($users),'?'));
        foreach($db->get_list_safe('SELECT id,name,username FROM users WHERE id IN ('.$marks.')',$users) as $customer)$result['customers'][(int)$customer['id']]=$customer;
    }
    $ids=array_values(array_unique(array_map('intval',array_column($orders,'id'))));
    if($ids){
        $marks=implode(',',array_fill(0,count($ids),'?'));
        foreach($db->get_list_safe('SELECT order_id,product_kind,snapshot_json,quantity FROM commerce_order_items WHERE order_id IN ('.$marks.') ORDER BY id',$ids) as $item){
            // Đơn đã đặt luôn lấy tên từ snapshot, không thay lịch sử theo tên catalog hiện tại.
            $snapshot=json_decode($item['snapshot_json'],true);
            $result['products'][(int)$item['order_id']][]=['name'=>is_string($snapshot['name']??null)?$snapshot['name']:'Sản phẩm đã đặt','kind'=>$item['product_kind'],'quantity'=>(int)$item['quantity']];
        }
    }
    return $result;
}
