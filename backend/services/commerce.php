<?php
require_once __DIR__.'/sales_mode.php';
// VYNX-FEATURE: COMMERCE_PHASE1 | Giỏ -> báo giá -> đơn chưa thanh toán. Không gọi ví hay cấp dịch vụ.
final class VynxCommerceException extends DomainException {}

function vynx_commerce_int($value, int $min, int $max): int
{
    if ((!is_int($value) && !is_string($value)) || !preg_match('/^[0-9]+$/D', (string)$value)
        || strlen((string)$value)>15 || (int)$value<$min || (int)$value>$max) {
        throw new VynxCommerceException('Giá trị số không hợp lệ.',400);
    }
    return (int)$value;
}

function vynx_commerce_json($value): string
{
    return json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}

function vynx_commerce_enabled($db): bool
{
    return $db->site('commerce_phase1_enabled') === '1';
}

// Danh sách lựa chọn còn phải đối chiếu với giỏ thuộc người đăng nhập, không tin ID do trình duyệt gửi.
function vynx_commerce_selection_input(array $input): ?array
{
    if(!array_key_exists('selection_json',$input))return null;
    $json=$input['selection_json'];
    if(!is_string($json)||strlen($json)>1000)throw new VynxCommerceException('Danh sách sản phẩm được chọn không hợp lệ.',400);
    try{$ids=json_decode($json,false,32,JSON_THROW_ON_ERROR);}catch(JsonException $e){throw new VynxCommerceException('Danh sách sản phẩm được chọn không hợp lệ.',400);}
    return vynx_commerce_selection_ids($ids);
}

function vynx_commerce_selection_ids($ids): array
{
    if(!is_array($ids)||!array_is_list($ids)||count($ids)>30)throw new VynxCommerceException('Danh sách sản phẩm được chọn không hợp lệ.',400);
    $result=[];foreach($ids as $id)$result[]=vynx_commerce_int($id,1,PHP_INT_MAX);
    if(count(array_unique($result))!==count($result))throw new VynxCommerceException('Danh sách sản phẩm bị trùng.',400);
    sort($result,SORT_NUMERIC);return $result;
}

function vynx_commerce_require($db): void
{
    if (!vynx_commerce_enabled($db)) throw new VynxCommerceException('Đặt hàng trực tuyến chưa được bật.',404);
    $tables=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('commerce_carts','commerce_cart_items','commerce_orders','commerce_order_items','commerce_order_events','commerce_supply','commerce_waitlist')");
    if(count($tables)!==7||array_filter($tables,static fn($table)=>$table['ENGINE']!=='InnoDB'))throw new VynxCommerceException('Hệ thống đơn hàng chưa sẵn sàng. Chưa thể tạo đơn.',503);
    $db->query('SET NAMES utf8mb4');
}

/** Chỉ lưu cấu hình không chứa bí mật. Giá, chủ đơn, trạng thái và mật khẩu gửi kèm đều bị bỏ qua. */
function vynx_commerce_item(array $input): array
{
    $kind=$input['product_kind']??null;
    if (!in_array($kind,['vps','hosting'],true)) throw new VynxCommerceException('Chỉ hỗ trợ VPS và Hosting.',400);
    $id=vynx_commerce_int($input['product_id']??null,1,2147483647);
    $months=vynx_commerce_int($input['months']??null,1,36);
    if (!in_array($months,$kind==='vps'?[1,2,3,6,12,24,36]:[1,3,6,9,12],true)) throw new VynxCommerceException('Chu kỳ không được hỗ trợ.',400);
    $quantity=vynx_commerce_int($input['quantity']??1,1,$kind==='hosting'?1:20);
    if ($kind==='hosting') {
        $domain=$input['domain']??'';
        if (!is_string($domain)) throw new VynxCommerceException('Tên miền không hợp lệ.',400);
        $domain=strtolower(trim($domain));
        if (strlen($domain)>253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$domain)) {
            throw new VynxCommerceException('Nhập tên miền bạn đã sở hữu, không kèm https hoặc đường dẫn.',400);
        }
        $config=['domain'=>$domain];
    } else {
        $name=$input['server_name']??'';
        if (!is_string($name)||strlen($name)>80||preg_match('/[\x00-\x1f]/',$name)) throw new VynxCommerceException('Tên máy chủ không hợp lệ.',400);
        $config=['os_id'=>vynx_commerce_int($input['os_id']??null,1,2147483647),
            'cpu'=>vynx_commerce_int($input['cpu']??0,0,32),'ram'=>vynx_commerce_int($input['ram']??0,0,128),
            'disk'=>vynx_commerce_int($input['disk']??0,0,200),'server_name'=>trim($name)];
    }
    return ['product_kind'=>$kind,'product_id'=>$id,'configuration'=>$config,'months'=>$months,'quantity'=>$quantity];
}

final class VynxCommerce
{
    private $db;
    private $catalog;
    // Adapter báo giá có thể thay bằng fixture; adapter thật chỉ đọc catalog, không cấp máy hay thu tiền.
    public function __construct($db, callable $catalog) { $this->db=$db; $this->catalog=$catalog; }
    private function now(): string { return date('Y-m-d H:i:s'); }
    private function actor(array $user): int {
        if (empty($user['id'])||!empty($user['banned'])||(function_exists('vynx_is_ai_account')&&vynx_is_ai_account($user))||($user['level']??'')==='ai_bot') throw new VynxCommerceException('Vui lòng đăng nhập bằng tài khoản hợp lệ.',403);
        return vynx_commerce_int($user['id'],1,2147483647);
    }
    private function cartLocked(int $uid,int $id): array {
        $cart=$this->db->get_row_safe('SELECT * FROM commerce_carts WHERE id=? AND user_id=? FOR UPDATE',[$id,$uid]);
        if (!$cart) throw new VynxCommerceException('Không tìm thấy giỏ hàng.',404);
        return $cart;
    }
    private function revision(array $row,$expected): void {
        if ((int)$row['revision']!==vynx_commerce_int($expected,0,2147483647)) throw new VynxCommerceException('Giỏ hoặc đơn đã thay đổi ở tab khác. Hãy tải lại trước khi tiếp tục.',409);
    }
    private function invalidate(int $id): void {
        $this->db->query_safe('UPDATE commerce_carts SET revision=revision+1,quote_json=NULL,quoted_at=NULL,updated_at=? WHERE id=?',[$this->now(),$id]);
    }
    public function cart(array $user,int $id=0): array {
        $uid=$this->actor($user);
        // Tạo giỏ chính bằng khóa UNIQUE; hai request đầu tiên không tạo thành hai giỏ.
        if (!$id) {
            $this->db->query_safe("INSERT INTO commerce_carts(user_id,slot,created_at,updated_at) VALUES (?,'main',?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",[$uid,$this->now(),$this->now()]);
            $id=(int)$this->db->get_row_safe("SELECT id FROM commerce_carts WHERE user_id=? AND slot='main'",[$uid])['id'];
        }
        return $this->db->transaction(function()use($uid,$id){
            $cart=$this->cartLocked($uid,$id);
            $cart['items']=$this->db->get_list_safe('SELECT * FROM commerce_cart_items WHERE cart_id=? ORDER BY id',[$id]);
            foreach($cart['items'] as &$item){$item['configuration']=json_decode($item['configuration_json'],true,512,JSON_THROW_ON_ERROR);unset($item['configuration_json']);}
            unset($item);unset($cart['quote_json']);return $cart;
        });
    }
    public function mutate(array $user,array $input,string $action): array {
        if(!in_array($action,['add','update','remove'],true))throw new VynxCommerceException('Thao tác giỏ không hợp lệ.',400);
        $uid=$this->actor($user);
        $id=vynx_commerce_int($input['cart_id']??null,1,PHP_INT_MAX);
        $item=$action!=='remove'?vynx_commerce_item($input):null;
        $this->db->transaction(function()use($uid,$id,$input,$action,$item){
            $cart=$this->cartLocked($uid,$id);$this->revision($cart,$input['revision']??null);
            $itemId=$action==='add'?0:vynx_commerce_int($input['item_id']??null,1,PHP_INT_MAX);
            if($itemId&&!$this->db->get_row_safe('SELECT id FROM commerce_cart_items WHERE id=? AND cart_id=?',[$itemId,$id])) throw new VynxCommerceException('Không tìm thấy sản phẩm trong giỏ.',404);
            if($action==='remove') $this->db->query_safe('DELETE FROM commerce_cart_items WHERE id=? AND cart_id=?',[$itemId,$id]);
            else {
                $items=$this->db->get_list_safe('SELECT id,product_kind,configuration_json FROM commerce_cart_items WHERE cart_id=?',[$id]);
                if($action==='add'&&count($items)>=30) throw new VynxCommerceException('Giỏ hàng tối đa 30 dòng sản phẩm.',400);
                foreach($items as $other) if($item['product_kind']==='hosting'&&$other['product_kind']==='hosting'&&(int)$other['id']!==$itemId&&json_decode($other['configuration_json'],true)['domain']===$item['configuration']['domain']) throw new VynxCommerceException('Tên miền đã có trong giỏ hàng.',409);
                $values=[$item['product_kind'],$item['product_id'],vynx_commerce_json($item['configuration']),$item['months'],$item['quantity']];
                if($action==='add') $this->db->query_safe('INSERT INTO commerce_cart_items(product_kind,product_id,configuration_json,months,quantity,cart_id) VALUES(?,?,?,?,?,?)',array_merge($values,[$id]));
                else $this->db->query_safe('UPDATE commerce_cart_items SET product_kind=?,product_id=?,configuration_json=?,months=?,quantity=? WHERE id=? AND cart_id=?',array_merge($values,[$itemId,$id]));
            }
            $this->invalidate($id);
        });
        return $this->cart($user,$id);
    }
    public function buyNow(array $user,array $input): array {
        $uid=$this->actor($user);$item=vynx_commerce_item($input);
        $main=$this->cart($user);
        $id=$this->db->transaction(function()use($uid,$item,$main){
            $this->cartLocked($uid,(int)$main['id']);
            $drafts=$this->db->get_row_safe("SELECT COUNT(*) n FROM commerce_carts c WHERE c.user_id=? AND c.slot<>'main' AND c.created_at>=? AND EXISTS(SELECT 1 FROM commerce_cart_items i WHERE i.cart_id=c.id)",[$uid,date('Y-m-d H:i:s',time()-86400)]);
            if((int)$drafts['n']>=20)throw new VynxCommerceException('Bạn đang có 20 giỏ đặt nhanh chưa hoàn tất. Hãy hoàn tất hoặc xóa sản phẩm trong các giỏ đó trước.',429);
            $this->db->insert_safe('commerce_carts',['user_id'=>$uid,'slot'=>bin2hex(random_bytes(16)),'created_at'=>$this->now(),'updated_at'=>$this->now()]);$id=(int)$this->db->get_id_insert();
            $this->db->insert_safe('commerce_cart_items',['cart_id'=>$id,'product_kind'=>$item['product_kind'],'product_id'=>$item['product_id'],'configuration_json'=>vynx_commerce_json($item['configuration']),'months'=>$item['months'],'quantity'=>$item['quantity']]);return $id;
        });
        return $this->cart($user,$id);
    }
    private function purchaseKey(array $input): string {
        $key=$input['request_key']??null;
        if(!is_string($key)||!preg_match('/^[a-zA-Z0-9_-]{16,64}$/D',$key))throw new VynxCommerceException('Mã xác nhận mua hàng không hợp lệ.',400);
        return 'direct_'.$key;
    }
    // VYNX-FEATURE: DIRECT_PURCHASE | Khách không qua giỏ. Bảng cũ chỉ giữ bản nháp báo giá phía server,
    // mỗi ý định mua có một slot cố định; mở lại hoặc mất response không sinh thêm bản nháp/đơn.
    public function purchaseQuote(array $user,array $input): array {
        $uid=$this->actor($user);$key=$this->purchaseKey($input);$item=vynx_commerce_item($input);
        $slot='direct_'.substr(hash('sha256',$key),0,32);
        $main=$this->cart($user);
        $id=$this->db->transaction(function()use($uid,$slot,$main,$item,$key){
            $this->cartLocked($uid,(int)$main['id']);
            $cart=$this->db->get_row_safe('SELECT * FROM commerce_carts WHERE user_id=? AND slot=? FOR UPDATE',[$uid,$slot]);
            if($cart){
                $order=$this->db->get_row_safe('SELECT public_id,order_status,payment_status FROM commerce_orders WHERE user_id=? AND checkout_key=?',[$uid,$key]);
                if($order)return $order;
                $rows=$this->db->get_list_safe('SELECT * FROM commerce_cart_items WHERE cart_id=?',[$cart['id']]);
                $old=$rows[0]??null;
                if(count($rows)!==1||$item!==vynx_commerce_item(array_merge($old??[],json_decode($old['configuration_json']??'{}',true))))throw new VynxCommerceException('Mã mua hàng đã dùng cho cấu hình khác. Hãy mở yêu cầu mua mới.',409);
                return (int)$cart['id'];
            }
            $drafts=$this->db->get_row_safe("SELECT COUNT(*) n FROM commerce_carts c WHERE user_id=? AND slot LIKE 'direct_%' AND created_at>=? AND EXISTS(SELECT 1 FROM commerce_cart_items i WHERE i.cart_id=c.id)",[$uid,date('Y-m-d H:i:s',time()-3600)]);
            if((int)$drafts['n']>=30)throw new VynxCommerceException('Bạn đã mở nhiều yêu cầu mua. Vui lòng tiếp tục yêu cầu đang có hoặc thử lại sau.',429);
            $this->db->insert_safe('commerce_carts',['user_id'=>$uid,'slot'=>$slot,'created_at'=>$this->now(),'updated_at'=>$this->now()]);
            $id=(int)$this->db->get_id_insert();
            $this->db->insert_safe('commerce_cart_items',['cart_id'=>$id,'product_kind'=>$item['product_kind'],'product_id'=>$item['product_id'],'configuration_json'=>vynx_commerce_json($item['configuration']),'months'=>$item['months'],'quantity'=>$item['quantity']]);
            return $id;
        });
        if(is_array($id))return ['order'=>$id];
        return $this->quote($user,$id,0);
    }
    // Chỉ tạo Order chưa trả tiền. Payment Service hiện có mới được phép trừ ví hoặc tạo QR;
    // không nhận giá, user_id hay cart_id từ frontend để quyết định đơn mua trực tiếp.
    public function purchaseCheckout(array $user,array $input): array {
        $uid=$this->actor($user);$key=$this->purchaseKey($input);
        $slot='direct_'.substr(hash('sha256',$key),0,32);
        $cart=$this->db->get_row_safe('SELECT id FROM commerce_carts WHERE user_id=? AND slot=?',[$uid,$slot]);
        if(!$cart)throw new VynxCommerceException('Không tìm thấy báo giá mua hàng. Hãy mở lại bước thanh toán.',404);
        return $this->checkout($user,['cart_id'=>$cart['id'],'revision'=>0,'checkout_key'=>$key,'quote_hash'=>$input['quote_hash']??null,'accept_policies'=>$input['accept_policies']??'']);
    }
    public function preorderQuote(array $user,array $input): array {
        $this->actor($user);$item=vynx_commerce_item($input);
        if($item['quantity']!==1)throw new VynxCommerceException('Mỗi đơn đặt trước nhận một cấu hình; có thể tạo thêm đơn riêng.',400);
        // Tái sử dụng đúng catalog và phép tính giá của Cart, nhưng chưa bắt nguồn có hàng ngay.
        $quote=$this->calculate($user,['id'=>0,'revision'=>0,'items'=>[['id'=>0]+$item]]);
        if($quote['total']<2||$quote['total']>2147483647)throw new VynxCommerceException('Chưa xác minh được giá hoặc cấu hình để nhận đặt trước.',409);
        return $quote;
    }
    private function supply(array $items,bool $lock=false): array {
        $demand=[];$rows=[];
        foreach($items as $item){$key=$item['product_kind'].':'.$item['product_id'];$demand[$key]=($demand[$key]??0)+(int)$item['quantity'];}
        ksort($demand); // Khóa theo thứ tự ổn định khi nhiều giỏ có cùng các gói khác nhau.
        foreach($demand as $key=>$qty){
            [$kind,$pid]=explode(':',$key);
            // Đồ án bán theo catalog nội bộ: không yêu cầu bằng chứng NCC hết hạn sau 5 phút.
            // Giá/trạng thái gói/OS/domain vẫn được catalog kiểm tra ở calculate().
            if(vynx_sales_mode($this->db)==='project'){$rows[$key]=['availability'=>'available','reason'=>'Sản phẩm đang mở bán.'];continue;}
            $row=$this->db->get_row_safe('SELECT * FROM commerce_supply WHERE product_kind=? AND product_id=?'.($lock?' FOR UPDATE':''),[$kind,(int)$pid]);
            $state=$row['availability']??'unknown';
            if(!$row||strtotime($row['valid_until'])<=time()||strtotime($row['verified_at'])<time()-300
                ||strtotime($row['verified_at'])>time()+5||strtotime($row['valid_until'])>strtotime($row['verified_at'])+300
                ||(int)$row['verified_by']<1||trim($row['evidence'])===''||!in_array($state,['available','out_of_stock','maintenance','unknown'],true)) $state='unknown';
            if($state==='available'&&(int)$row['capacity']<$qty)$state='out_of_stock';
            $rows[$key]=['availability'=>$state,'reason'=>match($state){'available'=>'Sẵn sàng nhận đơn; chưa giữ tài nguyên.','out_of_stock'=>'Không đủ tài nguyên cho số lượng đã chọn.','maintenance'=>'Nguồn cấp đang bảo trì.',default=>'Chưa có xác minh nguồn cấp còn hiệu lực.'}];
        }
        return $rows;
    }
    private function selectedCart(array $cart,?array $selection): array {
        if($selection===null)return $cart;
        $selection=vynx_commerce_selection_ids($selection);
        $cart['items']=array_values(array_filter($cart['items'],static fn($item)=>in_array((int)$item['id'],$selection,true)));
        if(count($cart['items'])!==count($selection))throw new VynxCommerceException('Sản phẩm được chọn không còn trong giỏ của bạn.',404);
        return $cart;
    }
    private function calculate(array $user,array $cart,bool $displayOnly=false): array {
        $supply=$this->supply($cart['items']);$items=[];$osOptions=[];$total=0;$available=(bool)$cart['items'];
        foreach($cart['items'] as $item){
            $price=($this->catalog)($item,$user);$stock=$supply[$item['product_kind'].':'.$item['product_id']];
            $state=$price['availability']??$stock['availability'];
            if($stock['availability']!=='available')$state=$stock['availability'];
            $unit=vynx_commerce_int($price['unit_price']??0,0,100000000000);
            if($unit===0&&$state==='available')$state='unknown';
            $line=$unit*(int)$item['quantity'];$total+=$line;
            if(!$displayOnly&&$total>100000000000)throw new VynxCommerceException('Tổng đơn vượt giới hạn cho phép.',400);
            $snapshot=['cart_item_id'=>(int)$item['id'],'product_kind'=>$item['product_kind'],'product_id'=>(int)$item['product_id'],
                'name'=>$price['name'],'configuration'=>$item['configuration'],'specification'=>$price['specification']??[],'sales_mode'=>vynx_sales_mode($this->db)??'legacy',
                'months'=>(int)$item['months'],'quantity'=>(int)$item['quantity'],'currency'=>'VND',
                'unit_price'=>$unit,'line_total'=>$line,'availability'=>$state,
                'reason'=>$state==='available'?$stock['reason']:($price['reason']??$stock['reason'])];
            $items[]=$snapshot;$available=$available&&$state==='available';
            $osOptions[]=$price['os_options']??[];
        }
        $body=['cart_id'=>(int)$cart['id'],'revision'=>(int)$cart['revision'],'selected_item_ids'=>array_column($items,'cart_item_id'),'items'=>$items,'total'=>$total,'currency'=>'VND','available'=>$available];
        $body['hash']=hash('sha256',vynx_commerce_json($body));
        // Các lựa chọn OS chỉ phục vụ ô sửa cấu hình; không đưa cả menu vào snapshot lịch sử đơn.
        $body['os_options']=$osOptions;return $body;
    }
    public function quote(array $user,int $id,$revision,?array $selection=null): array {
        $cart=$this->cart($user,$id);$this->revision($cart,$revision);
        $selected=$this->selectedCart($cart,$selection);
        $quote=$this->calculate($user,$selected);
        // Giá ở các dòng chưa chọn chỉ để khách xem, không tham gia tổng/hash/điều kiện tạo đơn.
        if(count($selected['items'])!==count($cart['items'])){
            $display=$this->calculate($user,$cart,true);$selectedMap=array_column($quote['items'],null,'cart_item_id');
            foreach($display['items'] as &$item)if(isset($selectedMap[$item['cart_item_id']]))$item=$selectedMap[$item['cart_item_id']];unset($item);
            $quote['display_items']=$display['items'];$quote['display_os_options']=$display['os_options'];
        }
        $this->db->transaction(function()use($user,$id,$revision,$quote){
            $locked=$this->cartLocked($this->actor($user),$id);$this->revision($locked,$revision);
            $this->db->query_safe('UPDATE commerce_carts SET quote_json=?,quoted_at=? WHERE id=?',[vynx_commerce_json($quote),$this->now(),$id]);
        });return $quote;
    }
    public function checkout(array $user,array $input): array {
        $uid=$this->actor($user);$id=vynx_commerce_int($input['cart_id']??null,1,PHP_INT_MAX);
        $key=$input['checkout_key']??null;$hash=$input['quote_hash']??null;
        if(!is_string($key)||!preg_match('/^[a-zA-Z0-9_-]{16,80}$/D',$key)||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new VynxCommerceException('Mã xác nhận đơn không hợp lệ.',400);
        if(($input['accept_policies']??'')!=='1')throw new VynxCommerceException('Cần đồng ý chính sách trước khi tạo đơn.',400);
        $revision=vynx_commerce_int($input['revision']??null,0,2147483647);
        $selection=vynx_commerce_selection_input($input);
        $requestHash=hash('sha256',vynx_commerce_json($selection===null?[$id,$revision,$hash]:[$id,$revision,$hash,$selection]));
        // Replay được kiểm trước khi đọc giỏ: đơn đã tạo vẫn trả đúng ID sau khi giỏ được dọn.
        $existing=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE user_id=? AND checkout_key=?',[$uid,$key]);
        if($existing)return $this->replay($existing,$requestHash);
        $cart=$this->cart($user,$id);
        // Request thứ hai có thể vừa đợi request thứ nhất chốt đơn và dọn giỏ.
        $existing=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE user_id=? AND checkout_key=?',[$uid,$key]);
        if($existing)return $this->replay($existing,$requestHash);
        $this->revision($cart,$revision);$selected=$this->selectedCart($cart,$selection);
        if(!$selected['items'])throw new VynxCommerceException('Hãy chọn ít nhất một sản phẩm để tạo đơn.',400);
        $fresh=$this->calculate($user,$selected);
        return $this->db->transaction(function()use($uid,$id,$revision,$hash,$key,$requestHash,$fresh){
            $cart=$this->cartLocked($uid,$id);
            $existing=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE user_id=? AND checkout_key=?',[$uid,$key]);
            if($existing)return $this->replay($existing,$requestHash);
            $this->revision($cart,$revision);
            $stored=json_decode($cart['quote_json']??'null',true);
            if(!$stored||strtotime($cart['quoted_at'])<time()-300||!hash_equals($stored['hash'],$hash)||!hash_equals($fresh['hash'],$hash))throw new VynxCommerceException('Giá, cấu hình hoặc nguồn cấp đã thay đổi. Vui lòng lấy báo giá mới.',409);
            if(!$fresh['available'])throw new VynxCommerceException('Có sản phẩm được chọn chưa sẵn sàng. Hãy bỏ chọn hoặc đăng ký chờ riêng.',409);
            foreach($this->supply($fresh['items'],true) as $stock)if($stock['availability']!=='available')throw new VynxCommerceException($stock['reason'],409);
            $public=bin2hex(random_bytes(16));$now=$this->now();
            $this->db->insert_safe('commerce_orders',['public_id'=>$public,'user_id'=>$uid,'checkout_key'=>$key,'request_hash'=>$requestHash,'cart_id'=>$id,
                'total'=>$fresh['total'],'created_at'=>$now,'expires_at'=>date('Y-m-d H:i:s',time()+1800)]);
            $orderId=(int)$this->db->get_id_insert();
            foreach($fresh['items'] as $snapshot)$this->db->insert_safe('commerce_order_items',['order_id'=>$orderId,'product_kind'=>$snapshot['product_kind'],'product_id'=>$snapshot['product_id'],
                'snapshot_json'=>vynx_commerce_json($snapshot),'quantity'=>$snapshot['quantity'],'unit_price'=>$snapshot['unit_price'],'line_total'=>$snapshot['line_total']]);
            $this->event($orderId,$uid,'created','Đã xác nhận Chính sách dịch vụ và Chính sách thanh toán; chưa thu tiền, chưa giữ tài nguyên.');
            $ids=$fresh['selected_item_ids'];$placeholders=implode(',',array_fill(0,count($ids),'?'));
            $this->db->query_safe('DELETE FROM commerce_cart_items WHERE cart_id=? AND id IN ('.$placeholders.')',array_merge([$id],$ids));$this->invalidate($id);
            return ['public_id'=>$public,'replayed'=>false];
        });
    }
    private function replay(array $order,string $hash): array {
        if(!hash_equals($order['request_hash'],$hash))throw new VynxCommerceException('Mã checkout đã dùng cho nội dung khác.',409);
        return ['public_id'=>$order['public_id'],'replayed'=>true];
    }
    private function event(int $id,int $actor,string $type,string $note): void {
        $this->db->insert_safe('commerce_order_events',['order_id'=>$id,'actor_id'=>$actor,'event_type'=>$type,'note'=>$note,'created_at'=>$this->now()]);
    }
    public function orders(array $user,int $page=1,bool $admin=false): array {
        $uid=$this->actor($user);if($admin)$this->admin($user,'orders.view');
        $where=$admin?'1=1':'user_id=?';$params=$admin?[]:[$uid];$offset=(max(1,min($page,1000000))-1)*20;
        $total=(int)$this->db->get_row_safe('SELECT COUNT(*) n FROM commerce_orders WHERE '.$where,$params)['n'];
        return ['rows'=>$this->db->get_list_safe('SELECT * FROM commerce_orders WHERE '.$where.' ORDER BY id DESC LIMIT 20 OFFSET '.$offset,$params),'total'=>$total];
    }
    public function order(array $user,string $public,bool $admin=false): array {
        $uid=$this->actor($user);if($admin)$this->admin($user,'orders.view');
        if(!preg_match('/^[a-f0-9]{32}$/D',$public))throw new VynxCommerceException('Không tìm thấy đơn.',404);
        $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE public_id=?'.($admin?'':' AND user_id=?'),$admin?[$public]:[$public,$uid]);
        if(!$order)throw new VynxCommerceException('Không tìm thấy đơn.',404);
        $order['items']=$this->db->get_list_safe('SELECT * FROM commerce_order_items WHERE order_id=? ORDER BY id',[$order['id']]);
        $order['events']=$this->db->get_list_safe('SELECT event_type,note,created_at FROM commerce_order_events WHERE order_id=? ORDER BY id DESC LIMIT 50',[$order['id']]);
        return $order;
    }
    private function admin(array $user,string $permission): void {
        if(!function_exists('vynx_admin_can')||!vynx_admin_can($user,$permission))throw new VynxCommerceException('Không có quyền quản lý đơn hàng.',403);
    }
    public function manage(array $user,array $input): array {
        $uid=$this->actor($user);$this->admin($user,'orders.write');$order=$this->order($user,(string)($input['public_id']??''),true);
        $action=$input['operation']??'';$note=$input['note']??'';
        if(!in_array($action,['confirm','cancel','note'],true)||!is_string($note)||mb_strlen(trim($note))<5||mb_strlen($note)>500)throw new VynxCommerceException('Chọn thao tác và ghi lý do từ 5 đến 500 ký tự.',400);
        $this->db->transaction(function()use($order,$uid,$input,$action,$note){
            $locked=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$order['id']]);$this->revision($locked,$input['revision']??null);
            if(in_array($locked['order_status'],['cancelled','expired'],true)||strtotime($locked['expires_at'])<=time())throw new VynxCommerceException('Đơn đã hủy hoặc hết hạn.',409);
            if($locked['payment_status']!=='unpaid'||$locked['fulfillment_status']!=='not_started')throw new VynxCommerceException('Giai đoạn 1 không sửa đơn đã thu tiền hoặc cấp dịch vụ.',409);
            $status=$action==='confirm'?'confirmed':($action==='cancel'?'cancelled':$locked['order_status']);
            if($action==='confirm'&&$locked['order_status']!=='pending')throw new VynxCommerceException('Đơn đã được xác nhận.',409);
            $this->db->query_safe('UPDATE commerce_orders SET order_status=?,revision=revision+1 WHERE id=?',[$status,$locked['id']]);
            $this->event((int)$locked['id'],$uid,$action,trim($note));
        });return ['public_id'=>$order['public_id']];
    }
    public function waitlist(array $user,array $input): array {
        $uid=$this->actor($user);$item=vynx_commerce_item($input);$price=($this->catalog)($item,$user);
        if(($price['exists']??true)===false)throw new VynxCommerceException('Sản phẩm không tồn tại.',404);
        $this->db->query_safe("INSERT INTO commerce_waitlist(user_id,product_kind,product_id,created_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE status='waiting'",[$uid,$item['product_kind'],$item['product_id'],$this->now()]);
        return ['message'=>'Đã ghi nhận đăng ký chờ. Không thu tiền và chưa giữ tài nguyên.'];
    }
}
