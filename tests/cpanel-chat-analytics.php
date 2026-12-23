<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !defined('SYNTHETIC_INLINE_CHAT')) exit(1);

final class ChatInsightsDB extends InlineDynamicFakeDB {
    public array $answers = [];
    public array $history = [];
    public array $bounds = [];
    public array $periodValues = [];
    public bool $revoke = false;
    public int $active = 11;
    public bool $missing = false;
    public int $signups=35;
    public int $accountReads=0;
    public int $combinedReads=0;
    public function site(string $key): string {return $key==='meow_ai_enabled'?'1':'0';}
    public function query_safe($sql,$params=[]): void {
        inline_test_check((bool)preg_match('/^(INSERT INTO vynx_ai_messages|UPDATE vynx_ai_(messages|conversations)) /',$sql),'only chat persistence');
        if(str_contains($sql,"'assistant'")) $this->answers[]=$params[1];
    }
    public function get_row_safe($sql,$params=[]){
        if(str_contains($sql,'FROM users WHERE id=?'))return $this->actor;
        if(str_contains($sql,'FROM auth_sessions'))return ['session_digest'=>$this->binding['session_digest'],'revoked_at'=>$this->revoke?'revoked':null,
            'expires_at'=>date('Y-m-d H:i:s',$this->now+500),'idle_expires_at'=>date('Y-m-d H:i:s',$this->now+500)];
        if(str_contains($sql,'FROM vynx_ai_conversations WHERE'))return ['id'=>str_repeat('b',32),'archived'=>0];
        if(str_contains($sql,'COUNT(*) AS total'))return ['total'=>0];
        if(str_contains($sql,"status='pending'"))return null;
        if(str_contains($sql,'LAST_INSERT_ID'))return ['id'=>81];
        throw new RuntimeException('Unexpected row access');
    }
    public function get_list_safe($sql,$params=[]): array {
        if(str_starts_with($sql,'SELECT speaker,content FROM vynx_ai_messages'))return $this->history;
        if(str_contains($sql,'AS createdOrders')) {
            inline_test_check($this->inside && str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR SELECT'),'bounded all orders');
            inline_test_check(count($params)===2 && $params[0]<$params[1] && substr_count($sql,'?')===2,'period binding');
            inline_test_check(substr_count($sql,'COUNT(DISTINCT')===3 && str_contains($sql,"i.product_kind IN ('vps','hosting')"),'mixed cart scope');
            ++$this->combinedReads;
            $this->bounds[]=$params;
            if($this->missing)return [];
            return [['createdOrders'=>5,'paidOrders'=>4,'paidNotCompletedInDatabase'=>1,'invalid_rows'=>(int)($this->failure==='invalidCart')]];
        }
        if(str_contains($sql,'WHERE u.stamp>=?')) {
            inline_test_check($this->inside && str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR SELECT '),'agent bounded snapshot');
            inline_test_check(count($params)===substr_count($sql,'?') && !str_contains($sql,'email'),'agent bindings');
            ++$this->accountReads;
            if (str_contains($sql,'SELECT u.id,u.username')) {
                inline_test_check(str_ends_with($sql,'LIMIT 10'),'bounded list');
                if(str_contains($sql,'commerce_orders')){
                    inline_test_check(str_contains($sql,"o.payment_status='paid'"),'paid membership filter');
                    return [['id'=>111111,'username'=>'PrivateName']];
                }
                return [['id'=>111111,'username'=>'PrivateName'],['id'=>222222,'username'=>'hidden@example.invalid']];
            }
            return [['total'=>str_contains($sql,'commerce_orders')?1:2]];
        }
        if(str_contains($sql,'AS undated FROM')) {
            inline_test_check($this->inside && str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR SELECT '),'account read budget');
            inline_test_check(str_contains($sql,"'admin','sp_admin','staff','ai_bot'") && str_contains($sql,"REPLACE(TRIM(create_date),'/','-')") && count($params)%2===0,'member dates and scope');
            inline_test_check(!preg_match('/username|email|phone|password|SELECT \*/i',$sql),'aggregate only');
            ++$this->accountReads;
            if($this->failure==='signup')return [];
            $row=['undated'=>0];
            for ($i=0;$i<count($params);$i+=2) $row['n'.intdiv($i,2)]=$i===0?$this->signups:28;
            return [$row];
        }
        $rows=parent::get_list_safe($sql,$params);
        if (str_contains($sql,'FROM commerce_orders o') && str_contains($sql,'created_at>=?') && str_contains($sql,'paid_incomplete')) {
            $this->bounds[]=$params;
            $key=substr($params[0],0,7);
            if (isset($this->periodValues[$key])) $rows[1]['paid_value']=$this->periodValues[$key];
        }
        if(str_contains($sql,'FROM tbl_cloudvps')){
            if($this->missing)return [];
            $rows[0]['active']=$this->active;
            $rows[0]['total']=$this->active+8;
        }
        return $rows;
    }
    public function ask(string $message): string {
        $this->answers=[];
        $result=vynx_ai_send($this,$this->actor,['message'=>$message,'id'=>str_repeat('b',32)],$this->binding);
        inline_test_check($result['status']==='success'&&count($this->answers)===1,'one response');
        $text=$this->answers[0];
        inline_test_check(vynx_inline_has_marker($text)&&!str_contains(vynx_ai_memory_text($text),'VPS:'),'report excluded from memory');
        $rows=vynx_inline_history($this,$this->binding,str_repeat('b',32),[['content'=>$text]]);
        inline_test_check(!vynx_inline_has_marker($rows[0]['content']),'display strips private marker');
        return $rows[0]['content'];
    }
}
$db=new ChatInsightsDB();
$identity=vynx_chat_identity_context($db->actor,'admin_chat',[]);
inline_test_check(vynx_chat_identity_enabled(dirname(__DIR__)),'actual identity enabled');
inline_test_check(vynx_cpanel_chat_style($identity)==='neutral','default avoids ambiguous name tokens');
$pref=vynx_chat_identity_context($db->actor,'admin_chat',[['sender'=>'customer','message'=>'xưng em gọi anh']]);
inline_test_check(vynx_cpanel_chat_style($pref)==='em_anh','explicit preference preserved');
foreach ([
    'Dạ chị Minh Anh ơi, hiện tại em chưa biết.'=>'Dạ, hiện tại em chưa biết.',
    'Dạ chào chị Minh Anh ạ! Vui được gặp lại.'=>'Chào bạn! Vui được gặp lại.',
    'Anh Hoàng Nam ơi, em nghe đây.'=>'Dạ, em nghe đây.',
    'Chào bạn!'=>'Chào bạn!',
    'Dạ anh ơi, em nghe.'=>'Dạ anh ơi, em nghe.',
    'Tên hiển thị: Minh Anh'=>'Tên hiển thị: Minh Anh',
    'Gói VPS của Minh Anh ạ.'=>'Gói VPS của Minh Anh ạ.',
] as $raw=>$safe) inline_test_check(vynx_cpanel_chat_opening($raw)===$safe,'salutation only');
$cases=[
    ['Tình hình VPS hiện tại sao rồi em','summary','19 đã mua'],
    ['Tình hình Hosting hiện tại sao rồi?','summary','Hosting:'],
    ['tinh hinh vps hien tai sao roi e','summary','VPS:'],
    ['VPS hiện tại sao rồi?','summary','VPS:'],
    ['VPS đang thế nào em?','summary','VPS:'],
    ['Hosting dạo này ra sao','summary','Hosting:'],
    ['Trạng thái VPS với Hosting','summary','Hosting:'],
    ['Hiện tại có gì cần anh xử lý không?','monitor','4 nhóm cảnh báo'],
    ['có gì cần chị kiểm tra ko','monitor','4 nhóm cảnh báo'],
    ['VPS h sao r','summary','VPS:'],
    ['VPS sắp hết hạn có mấy con?', 'inventory','3 dịch vụ VPS sắp hết hạn trong 7 ngày'],
    ['Có bao nhiêu VPS đang hoạt động?', 'inventory','11 dịch vụ VPS đang hoạt động'],
    ['Hôm nay cần kiểm tra gì?', 'monitor','4 nhóm cảnh báo'],
    ['cảnh báo 24h hosting', 'monitor','Hosting hiện có'],
    ['24h qua có gì bất thường không?', 'monitor','không phải số phát sinh'],
    ['Có gì cần xử lý không?', 'monitor','7 đơn đã thanh toán chưa ghi nhận hoàn tất'],
    ['đơn VPS đã thanh toán nhưng chưa cấp', 'monitor','7 đơn đã thanh toán chưa ghi nhận hoàn tất'],
    ['thống kê doanh thu VPS với Hosting tháng này','orders','600 đ'],
    ['Doanh số VPS tháng trước','orders','600 đ giá trị sản phẩm VPS'],
    ['Gói nào bán chạy nhất?', 'rank','Synthetic actual aggregate package'],
    ['top 5 gói hosting','rank','0 gói Hosting'],
    ['So với tháng trước tăng hay giảm?', 'compare','Kỳ đối chiếu'],
    ['So sánh VPS với Hosting','summary','Hosting:'],
    ['Tình hình VPS sao rồi em?', 'summary','5 đơn VPS được tạo'],
    ['thống kê hosting','summary','0 đơn Hosting'],
    ['Doanh số VPS 2025-11','orders','11/2025'],
    ['Doanh số VPS 2038-10','clarify','theo tháng'],
    ['doanh thu VPS hôm qua','clarify','theo tháng'],
    ['VPS sắp hết hạn trong 30 ngày','clarify','theo tháng'],
    ['VPS hoạt động tháng trước bao nhiêu?', 'clarify','theo tháng'],
    ['doanh thu vps 24h qua','clarify','theo tháng'],
    ['thống kê 24h doanh thu VPS','clarify','theo tháng'],
    ['Tổng đã mua bao nhiêu?', 'inventory','19 dịch vụ VPS đã mua'],
    ['Đơn tạo trong kỳ', 'orders','5 đơn VPS được tạo'],
    ['Hosting đã hết hạn', 'inventory','5 dịch vụ Hosting đã hết hạn'],
    ['Gói Hosting nào bán chạy nhất?', 'rank','0 gói Hosting'],
    ['Lượt bàn giao ghi nhận', 'orders','4 lượt bàn giao VPS'],
    ['So với các tháng trước thì tăng hay giảm đấy','trend','Đối chiếu theo kỳ'],
    ['em xem đơn theo tháng 11/2026 được không','orders','11/2026'],
    ['xem đơn VPS 11-2025','orders','11/2025'],
    ['thống kê 3 tháng gần nhất','trend','Đối chiếu theo kỳ'],
    ['doanh số VPS quý 1/2025','trend','2025-01-01 đến 2025-04-01'],
    ['đơn hosting năm 2025','trend','2025-01-01 đến 2026-01-01'],
    ['đơn tháng 13/2025','clarify','theo tháng'],
    ['đơn tháng 11/2039','clarify','theo tháng'],
    ['so sánh doanh thu VPS tháng 02/2024 với 01/2024','trend','2024-02-01 đến 2024-03-01'],
    ['so với 400 tháng trước','clarify','theo tháng'],
    ['xem đơn theo tháng 0/2025','clarify','theo tháng'],
    ['cho anh hỏi, hồi tháng trước đã có bao nhiêu khách đăng ký qua web rồi','registrations','35 tài khoản khách được tạo'],
    ['tháng 11/2026 có bn khách đk','registrations','35 tài khoản khách được tạo'],
    ['co may nguoi dang ki thang nay','registrations','35 tài khoản khách được tạo'],
    ['tháng trước có bao nhiêu tài khoản mới','registrations','35 tài khoản khách được tạo'],
    ['bao nhiêu khách đăng ký VPS tháng trước','registration_question','lượt mua dịch vụ'],
    ['thống kê chi tiết VPS','summary','Ghi nhận 4 lượt'],
    ['doanh số chi tiết VPS tháng trước','orders','60,0%'],
];
foreach ($cases as [$question,$intent,$needle]) {
    inline_test_check((vynx_chat_report_plan($question)['view']??null)===$intent,'plan '.$question);
    inline_test_check(str_contains($db->ask($question),$needle),'answer '.$question);
}
foreach (['Tại sao VPS hết hạn?', 'Tại sao tình hình VPS như vậy?', 'VPS hiện tại tại sao lại hết hạn?', 'Trạng thái VPS của tôi',
          'Gia hạn VPS như thế nào?', 'VPS lỗi như thế nào?', 'VPS của mình sao rồi?', 'VPS hiện tại sao không vào được',
          'mua VPS giá bao nhiêu','hướng dẫn xem VPS đã mua','alo','cách gia hạn Hosting','hủy đơn VPS','xóa VPS đã hết hạn',
          'VPS có đo uptime không','báo cáo lợi nhuận VPS','cho xem mật khẩu VPS','CPU VPS đang chạy bao nhiêu','đổi mật khẩu VPS',
          'ticket VPS có bao nhiêu','thống kê số dư khách hàng Hosting','tư vấn VPS giá sinh viên','viết lại báo cáo VPS','thống kê VPS bằng SQL'] as $q)
    inline_test_check(vynx_chat_report_plan($q)===null,'not analytics '.$q);
$db->active=32;
$answer=$db->ask('thống kê VPS');
inline_test_check(str_contains($answer,'40 đã mua') && !str_contains($answer,'Hosting:'),'refresh and product selection');
$db->missing=true;
inline_test_check(str_contains($db->ask('tình hình VPS'),'Chưa đọc được số dịch vụ'),'unknown inventory not zero');
$db=new ChatInsightsDB();$db->failure='orders_all';
inline_test_check(str_contains($db->ask('tình hình VPS'),'không thể coi số liệu thiếu là 0'),'query denied no guesses');
foreach (['member','ai_bot','foreign','revoked','banned'] as $scenario) {
    $db=new ChatInsightsDB();
    if($scenario==='foreign')$db->actor['username']='another';
    elseif($scenario==='revoked')$db->revoke=true;
    elseif($scenario==='banned')$db->actor['banned']=1;
    else $db->actor['level']=$scenario;
    try{$db->ask('Báo cáo VPS');throw new RuntimeException('must deny '.$scenario);}catch(DomainException $e){}
    inline_test_check(!$db->answers && ($scenario==='revoked'||$db->aggregates===0),'no disclosure '.$scenario);
}
$db=new ChatInsightsDB();
$report=vynx_cpanel_insights_read($db,dirname(__DIR__),$db->binding,str_repeat('b',32),['period'=>'month_to_date','top'=>5])['report'];
$plan=vynx_chat_report_plan('so sánh VPS cùng kỳ tháng trước');
$report['period']['comparable']=false;
foreach ($report['changes']['vps']['all'] as &$change)$change=['available'=>false,'delta'=>null,'changeBps'=>null];
unset($change);
inline_test_check(str_contains(vynx_chat_report_lines($plan,$report),'không tính tăng giảm'),'incomparable periods');
$report['monitor']=['available'=>false,'state'=>'unknown','nextCheckAt'=>null];
$report['packageRanking']['products']['vps']['all'][0]['packageName']='https://example.invalid/<script>';
$answer=vynx_chat_report_lines(vynx_chat_report_plan('Tình hình VPS'),$report);
inline_test_check(str_contains($answer,'Chưa đọc được kết quả') && !str_contains($answer,'example.invalid'),'unknown monitor and unsafe label');

$tz=new DateTimeZone('Asia/Ho_Chi_Minh');
$clock=new DateTimeImmutable('2026-12-15 13:45:12',$tz);
$plan=static fn($q)=>vynx_chat_report_plan($q,$clock);
foreach (['đơn tháng 11 năm 2026','đơn 2026/11','xem đơn tháng 11','đơn tháng trước'] as $q)
    inline_test_check($plan($q)['month']==='2026-11','November '.$q);
inline_test_check($plan('đơn tháng 1/2027')['view']==='clarify','future');
inline_test_check($plan('đơn tháng 00/2026')['view']==='clarify','bad month');
inline_test_check($plan('đơn tháng 11/2026 và tháng 10/2026')['view']==='clarify','ambiguous dates');
foreach (['quý này'=>'2026-10','quý trước'=>'2026-07','quý 3 năm 2026'=>'2026-07','năm nay'=>'2026-01','năm ngoái'=>'2025-01'] as $q=>$start)
    inline_test_check($plan('xem đơn '.$q)['window']['series'][0]->format('Y-m')===$start,'period '.$q);
$window=$plan('So với các tháng trước thì tăng hay giảm đấy')['window'];
$ranges=vynx_report_ranges($window,$clock);
inline_test_check(count($ranges)===4&&$ranges[3]['end']==='2026-09-15 13:45:12','matching 3 previous periods');
foreach(['2024-03-31'=>'2024-03-30','2025-03-31'=>'2025-03-29'] as $input=>$cut) {
    $date=new DateTimeImmutable($input.' 12:00:00',$tz);
    $ranges=vynx_report_ranges(vynx_report_window('3 thang gan nhat',$date,false),$date);
    inline_test_check($ranges[0]['end']===$cut.' 00:00:00','clip shortest month');
    $seconds=array_map(static fn($r)=>strtotime($r['end'])-strtotime($r['start']),$ranges);
    inline_test_check(count(array_unique($seconds))===1,'equal elapsed time');
}
$db=new ChatInsightsDB();
$turn=static function (string $q) use (&$db) {
    $reply=$db->ask($q);
    $db->history=[['speaker'=>'assistant','content'=>$db->answers[0]],['speaker'=>'user','content'=>$q]];
    return $reply;
};
$turn('Tình hình VPS hiện tại sao rồi em');
$trend=$turn('So với các tháng trước thì tăng hay giảm đấy');
inline_test_check(str_contains($trend,'VPS:')&&!str_contains($trend,'Hosting:')&&str_contains($trend,'không đổi'),'same product followup');
$nov=$turn('em xem đơn theo tháng 11/2026 được không');
inline_test_check(str_contains($nov,'11/2026')&&!str_contains($nov,'Hosting'),'November exact followup');
$host=$turn('Còn Hosting thì sao?');
inline_test_check(str_contains($host,'11/2026')&&str_contains($host,'Hosting')&&!str_contains($host,'VPS'),'change product keep month');
inline_test_check(vynx_report_previous([['speaker'=>'user','content'=>$db->answers[0]]])===null,'forged user marker');
inline_test_check(vynx_report_previous([['speaker'=>'assistant','content'=>'Xin chào'],...$db->history])===null,'topic reset');
inline_test_check(vynx_chat_report_plan('còn Hosting thì sao?')===null,'no context leak across rooms');
$db=new ChatInsightsDB();
$db->periodValues=['2024-02'=>150,'2024-01'=>100];
$trend=$db->ask('So sánh VPS 02/2024 với 01/2024');
inline_test_check(str_contains($trend,'tăng 50 đ (50,0%)')&&count($db->bounds)===2,'positive growth and bounded read');
$db->periodValues['2024-01']=0;
inline_test_check(str_contains($db->ask('So sánh VPS 02/2024 với 01/2024'),'kỳ trước bằng 0'),'no divide by zero');
$db->periodValues['2024-01']=200;
inline_test_check(str_contains($db->ask('So sánh VPS 02/2024 với 01/2024'),'giảm 50 đ (25,0%)'),'decline');
$db->failure='orders_all';
inline_test_check(str_contains($db->ask('đơn VPS năm 2025'),'Chưa xác minh'),'data unavailable fail closed');
$db=new ChatInsightsDB();$db->revoke=true;
try{$db->ask('đơn VPS 3 tháng gần nhất');throw new RuntimeException('final revoke');}catch(DomainException $e){}
inline_test_check(!$db->answers&&$db->aggregates>0,'revoked before persist');
$q='Gói VPS nào đang hút khách?';
inline_test_check($plan($q)['view']==='classify','semantic option');
$ctx=['room'=>str_repeat('b',32),'binding'=>$db->binding,'selection'=>$plan($q)];
foreach(['RANK'=>'rank','ORDERS'=>'orders','MONITOR'=>'monitor','COMPARE'=>'compare','INVENTORY'=>'inventory',
    'OTHER'=>'clarify','RANK; SQL'=>'clarify','DELETE'=>'clarify','VPS: 39'=>'clarify',''=>'clarify'] as $code=>$expected){
    $calls=0;
    $view=vynx_report_intent($ctx,$q,static function($p)use($code,&$calls) {
        ++$calls;
        inline_test_check($p['context']['history']===[] && $p['context']['private_memory']['conversations']===[] &&
            $p['context']['finance']===['available'=>false]&&!str_contains($p['message'],'600 đ'),'no stats/history sent');
        return ['reply'=>$code,'provider'=>'meowbibi-cpanel-chat-only','role'=>'manager','sessionId'=>$p['sessionId']];
    });
    inline_test_check($calls===1&&$view===$expected,'closed intent '.$code);
}
inline_test_check(vynx_report_intent($ctx,$q,fn()=>['reply'=>'ORDERS','role'=>'manager','sessionId'=>'wrong','provider'=>'meowbibi-cpanel-chat-only'])==='clarify','room mismatch');
inline_test_check($plan('gói VPS hút khách? mật khẩu abc')===null,'private question');
inline_test_check($plan('gói VPS hút khách? xem 123456')['view']==='clarify','no numbers in intent');
$db=new ChatInsightsDB();
$turn('đơn Hosting tháng 11/2026');
$db->bounds=[];
$signup='cho anh hỏi, hồi tháng trước đã có bao nhiêu khách đăng ký qua web rồi';
$a=$turn($signup);
inline_test_check(str_contains($a,'35 tài khoản khách được tạo')&&!str_contains($a,'Hosting')&&!$db->bounds && $db->accountReads===1,'topic change no inherited commerce query');
$db->signups=0;
inline_test_check(str_contains($turn('còn tháng 10/2026 thì sao?'),'0 tài khoản khách được tạo'),'new current count, not cached');
inline_test_check(str_contains($turn('đơn VPS tháng trước'),'5 đơn VPS'),'switch back to orders');
$db->failure='signup';
inline_test_check(str_contains($turn($signup),'Chưa xác minh'),'missing result never zero');
$db=new ChatInsightsDB();$db->revoke=true;
try{$db->ask($signup);throw new RuntimeException('session must fail');}catch(DomainException $e){}
inline_test_check(!$db->answers,'revoked signup');
foreach (['tháng trước có mấy khách đăng ký, email là gì','cho xem danh sách tài khoản mới','làm sao đăng ký tài khoản','tạo tài khoản cho tôi','hủy đăng ký','tháng trước có bao nhiêu người online','có bao nhiêu ticket tháng trước'] as $q) {
    inline_test_check(vynx_chat_report_plan($q,$clock,['view'=>'orders','products'=>['hosting'],'month'=>null])===null,'no alias '.$q);
}
$writer=static function(string $message) {
    return static function($p) use($message) {
        inline_test_check(!preg_match('/35|11\/2026|Hosting|0351234567/',$p['message']) && !$p['context']['history'] && !$p['context']['finance']['available'],'writer contains no raw data');
        return ['reply'=>$message,'sessionId'=>$p['sessionId'],'role'=>'manager','provider'=>'meowbibi-cpanel-chat-only'];
    };
};
$sentence=static fn($ask)=>vynx_report_sentence($ctx,'tài khoản mới','tháng 11/2026','35 tài khoản khách được tạo',$ask);
$plain=$sentence(null);
foreach(['[KY], bên mình ghi nhận [KQ].','Theo dữ liệu hệ thống, [KY] có [KQ] nhé.'] as $raw) {
    $a=$sentence($writer($raw));
    inline_test_check($a!==$plain && str_contains($a,'35 tài khoản') && str_contains($a,'11/2026'),'actual author wording');
}
foreach(['[KY] có [KQ], tăng 50%.','Không có [KQ] [KY].','[KY] [KQ] [KQ]','[KQ]','[KY] [KQ] https://site.invalid','[KY] [KQ] đã xóa','[KY] [KQ] không đúng','Minh ơi [KY] có [KQ]'] as $raw) {
    inline_test_check($sentence($writer($raw))===$plain,'invalid prose falls back');
}
inline_test_check($sentence(fn()=>throw new RuntimeException('timeout'))===$plain,'writer timeout');
