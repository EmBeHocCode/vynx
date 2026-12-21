<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli'||!defined('SYNTHETIC_INLINE_CHAT')) exit(1);
require_once __DIR__.'/../backend/services/cpanel-agent.php';

final class AgentWire {
    public static array $queue=[];
    public static array $wire=[];
    public static bool $revoke=false;
    public static ?string $changeRole=null;
}

if (!function_exists('vynx_cpanel_basjoo_request')) {
    function vynx_cpanel_basjoo_request($db,$config,$payload,$timeout,$actor) {
        inline_test_check(!$db->inside && $timeout<=10,'no provider under lock');
        inline_test_check($payload['context']['history']===[] && $payload['context']['private_memory']['conversations']===[],'no raw memory');
        inline_test_check(!preg_match('/111111|222222|PrivateName|hidden@example|VYNX_READ_PLAN/',$payload['message']),'no private rows to model');
        AgentWire::$wire[]=json_decode(substr($payload['message'],strrpos($payload['message'],"\n")+1),true,8,JSON_THROW_ON_ERROR);
        $next=array_shift(AgentWire::$queue);
        if (AgentWire::$revoke && !AgentWire::$queue) $db->actor['banned']=1;
        if (AgentWire::$changeRole!==null && !AgentWire::$queue) $db->actor['level']=AgentWire::$changeRole;
        if ($next===null) throw new LogicException('unexpected provider call');
        return ['sessionId'=>$payload['sessionId'],'role'=>'manager','provider'=>'meowbibi-cpanel-chat-only','reply'=>$next];
    }
} else { throw new LogicException('Real provider forbidden in test'); }

putenv('VYNX_CPANEL_AGENT_V1=1');
try {
    $nov=['scope'=>['customers','registered','2025-11','all','count'],'count'=>2];
    foreach(['Tháng 11 năm 2025 có 2 khách mới.', 'Có 2 khách đăng ký tháng 11/2025.', '2025-11: 2 người.'] as $copy){
        inline_test_check(vynx_agent_prose($copy,$nov)===$copy,'verified period, preserve prose');
    }
    foreach(['Tháng 12 năm 2025 có 2 khách.', 'Tháng 11 năm 2024 có 2 khách.', 'Tháng 11 năm 2025 có 3 khách.',
        'Tháng 11 năm 2025 có 2 khách và 9 đơn.', 'Tháng 11 năm 2025.', 'Có 2 khách tháng 11 năm 20250.'] as $copy){
        try {vynx_agent_prose($copy,$nov);throw new LogicException('accepted wrong count or month');}
        catch(DomainException $e){inline_test_check($e->getMessage()==='Unsupported number','reject invalid numeric evidence');}
    }
    $db=new ChatInsightsDB();
    $send=static function(string $q,array $call,string $answer) use(&$db):string {
        AgentWire::$queue=[json_encode($call,JSON_THROW_ON_ERROR),$answer];
        $shown=$db->ask($q);
        array_unshift($db->history,['speaker'=>'assistant','content'=>$db->answers[0]],['speaker'=>'user','content'=>$q]);
        inline_test_check(!AgentWire::$queue && str_starts_with($shown,$answer),'actual generated wording');
        inline_test_check(!str_contains($shown,VYNX_AGENT_PREFIX) && !str_contains(vynx_ai_memory_text($db->answers[0]),'PrivateName'),'hidden metadata and memory');
        return $shown;
    };
    $send('Đợt tháng mười một mình có thêm mấy bạn vậy?', ['customers','registered','2025-11','all','count'],'Có 2 tài khoản mới trong tháng 11/2025.');
    $shown=$send('Cho mình xem cụ thể nhóm vừa rồi', ['display','@1','list'],'Mình thấy 2 tài khoản trong nhóm này.');
    inline_test_check(str_contains($shown,'PrivateName') && !str_contains($shown,'hidden@'),'local display only');
    inline_test_check(AgentWire::$wire[2]['recentScopes'][0]===['ref'=>'@1','filter'=>['customers','registered','2025-11','all','count'],'lastCount'=>2],'scope and count retained');
    $list=$db->answers[0];
    putenv('VYNX_CPANEL_AGENT_V1');
    $rows=vynx_inline_history($db,$db->binding,str_repeat('b',32),[['content'=>$list]]);
    inline_test_check(!str_contains($rows[0]['content'],'PrivateName'),'history disabled');
    putenv('VYNX_CPANEL_AGENT_V1=1');
    $send('Tình hình máy sắp hết hạn?', ['inventory','expiring','now','vps','count'],'Theo hồ sơ, có 3 VPS sắp hết hạn.');
    $send('Quay lại nhóm ban đầu, mấy bạn đã mua VPS?', ['customers','paid','@3','vps','count'],'Trong nhóm đó có 1 khách đã thanh toán đơn VPS.');
    inline_test_check(AgentWire::$wire[7]['result']['scope']===['customers','paid','2025-11','vps','count'],'earlier cohort after topic change');
    $send('Báo động gì không?', ['monitor','alertCount','now','all','count'],'Lần kiểm tra gần nhất có 4 nhóm cảnh báo.');
    $send('Bên VPS tháng trước bán được bao nhiêu?', ['orders','paidOrders','2025-11','vps','count'],'Đã ghi nhận 3 đơn VPS thanh toán thành công.');
    $details=$send('Còn giờ có gì phải để ý?', ['monitor','currentAlerts','now','all','count'],'Đọc lại hồ sơ hiện tại có 7 nhóm cần chú ý.');
    inline_test_check(str_contains($details,'VPS: 7 đơn') && str_contains($details,'Hosting: 5 đã hết hạn'),'current breakdown not historical count');
    $evidence=end(AgentWire::$wire)['result']['currentAlerts'];
    inline_test_check(count($evidence)===7 && $evidence[0]===['vps','expiring'],'model only sees categories and aggregate');
    $send('Bên máy chủ còn mấy đơn tồn từ trước?', ['monitor','paidPending','now','vps','count'],'Có 7 đơn VPS đã trả chưa ghi nhận hoàn tất.');
    $subset=$send('Chỉ xem phía hosting', ['monitor','currentAlerts','now','hosting','count'],'Riêng Hosting có 3 nhóm cần lưu ý.');
    inline_test_check(!str_contains($subset,'VPS:') && str_contains($subset,'Hosting:'),'single product breakdown');
    $otherContext=['room'=>str_repeat('c',32),'binding'=>$db->binding];
    $otherOwner=['room'=>str_repeat('b',32),'binding'=>['owner'=>991]];
    inline_test_check(vynx_agent_memory([['speaker'=>'assistant','content'=>$list]],$otherOwner)===[],'owner isolation');
    inline_test_check(vynx_agent_memory($db->history,$otherContext)===[],'cannot cross rooms');
    $context=['room'=>str_repeat('b',32),'binding'=>$db->binding];
    inline_test_check(vynx_agent_memory([['speaker'=>'user','content'=>$list]],$context)===[],'fake memory rejected');
    $prior=vynx_agent_memory([['speaker'=>'assistant','content'=>$list]],$context);
    inline_test_check(count($prior)===1 && $prior[0]['lastCount']===2,'structured memory without customer details');
    $db->actor['username']='other';
    $rows=vynx_inline_history($db,$db->binding,str_repeat('b',32),[['content'=>$list]]);
    inline_test_check(!str_contains($rows[0]['content'],'PrivateName'),'history revoked');
    $db=new ChatInsightsDB();
    $send('đợt đó có mấy người mới?', ['customers','registered','2025-11','all','count'],'Tháng 11 năm 2025 có 2 khách.');
    $shown=$send('cho xem nào', ['display',1,'list'],'Đây là 2 người mới.');
    inline_test_check(str_contains($shown,'ID 222222'),'numeric display ref');
    $shown=$send('người mua hàng là ai', ['customers','paid','@1','all','list'],'Có 1 người đã mua hàng.');
    inline_test_check(str_contains($shown,'ID 111111')&&!str_contains($shown,'222222'),'buyers only, no unpaid');
    $send('tháng này có bao nhiêu đơn bán ra rồi em', ['orders','paidOrders','now','count'],'Tháng này có 4 đơn đã thanh toán.');
    inline_test_check($db->combinedReads===1 && substr($db->bounds[0][0],0,7)===date('Y-m'),'current month without inheriting November');
    $send('còn tổng tạo tháng mười một?', ['orders','createdOrders','2025-11','all'],'Có 5 đơn được tạo.');
    $send('mấy đơn đã trả còn treo?', ['orders','paidNotCompletedInDatabase','@1','all','count'],'Còn 1 đơn đang chờ.');
    inline_test_check($db->combinedReads===3 && $db->bounds[2]===$db->bounds[1],'same report month');
    $send('quay lại nhóm mua hàng vừa xem', ['display','@4','list'],'Có 1 khách đã thanh toán.');
    $send('đã bàn giao mấy dịch vụ?', ['orders','completedServiceEvents','2025-11','all','count'],'Có 4 lượt bàn giao.');
    foreach(['missing','invalidCart'] as $failure){
        $db=new ChatInsightsDB();
        $db->missing=$failure==='missing';$db->failure=$failure;
        AgentWire::$queue=['["orders","paidOrders","2025-11","all","count"]'];
        try{$db->ask('đơn sao rồi');throw new LogicException('missing snapshot accepted');}
        catch(RuntimeException $e){inline_test_check(!$db->answers && !AgentWire::$queue && $e->getMessage()==='Invalid orders','missing is not zero');}
    }
    $db=new ChatInsightsDB();
    $db->history=[['speaker'=>'assistant','content'=>$list]];
    AgentWire::$queue=['["display","paid","list"]'];
    $clarify=$db->ask('lọc tiếp giúp mình');
    inline_test_check(str_ends_with($clarify,'?') && !str_contains($clarify,'PrivateName') && !$db->accountReads,'ambiguous display never discloses prior list');
    array_unshift($db->history,['speaker'=>'assistant','content'=>$db->answers[0]]);
    $send('chỉ lấy người đã trả trong nhóm đó',['customers','paid','@1','all','list'],'Có 1 khách đã thanh toán.');
    foreach (['["customers","registered","@1","all","list"]','["customers","registered","2039-05","all","count"]',
        '["inventory","active","2025-02","vps","count"]','["orders","paidOrders","2025-02","all","list"]',
        '["orders","paidOrders","all"]','["display","paid","list"]','["display",null,"list"]','["display",0,"list"]',
        '["display",1.2,"count"]','["orders","paidOrders","2025-02","unexpected"]','[]','[{}]',
        '["customers","registered","2025-11","all","list"]','["display","@1","list"]','["display","@5","list"]','["display","@2","export"]',
        '["sql","SELECT","now","all","list"]','["customers","registered","2025-01","all","list","extra"]','not JSON'] as $invalid) {
        $db=new ChatInsightsDB();
        AgentWire::$queue=[$invalid];
        $answer=$db->ask('xem thử');
        inline_test_check(str_ends_with($answer,'?') && !str_contains($answer,'scope') && !str_contains($answer,'shape'),'clarification not internal error');
        inline_test_check(!$db->accountReads && !$db->aggregates && !$db->combinedReads && !AgentWire::$queue,'invalid tool before data');
    }
    foreach(['Có 999 tài khoản.', 'Có 2 tài khoản và 7 đơn.', 'Có 2 khách https://example.invalid', 'Có 2 khách đã xóa.'] as $bad) {
        $db=new ChatInsightsDB();
        try { $send('xem tổng',['customers','registered','2025-11','all','count'],$bad);throw new LogicException('invalid response accepted'); }
        catch(DomainException $e) {}
        inline_test_check(!$db->answers,'invalid answer not stored');
    }
    $db=new ChatInsightsDB();
    foreach (['chat'=>true,'report'=>false] as $type=>$expected) {
        $openChat=!$expected;
        AgentWire::$queue=[json_encode([$type])];
        $choice=vynx_agent_turn($db,$context,[],'Giải thích giúp mình nhé',10,$openChat);
        inline_test_check($choice===null && $openChat===$expected && !AgentWire::$queue,'report and natural conversation are distinct');
    }
    foreach (['hidden@example.invalid','Mật khẩu là xyz','Mã 123456789','https://example.invalid'] as $sensitive) {
        $before=count(AgentWire::$wire);
        try { $db->ask($sensitive);throw new LogicException('sensitive input accepted'); }
        catch(DomainException $e) {}
        inline_test_check(count(AgentWire::$wire)===$before && !$db->answers,'sensitive input never forwarded');
    }
    AgentWire::$queue=[json_encode(['ask','Bạn muốn xem nhóm dịch vụ nào?'])];
    inline_test_check($db->ask('bên này thì sao')==='Bạn muốn xem nhóm dịch vụ nào?' && !$db->aggregates,'generated clarification without data read');
    $db=new ChatInsightsDB();
    $db->missing=true;
    AgentWire::$queue=['["monitor","currentAlerts","now","all","count"]'];
    try { $db->ask('Tình hình hiện giờ?');throw new LogicException('missing inventory treated as zero'); }
    catch(RuntimeException $e) { inline_test_check(!$db->answers && !AgentWire::$queue,'failed snapshot is not a zero'); }
    $root=dirname(__DIR__);
    $conf=dirname($root).'/VynxCloud-secrets/admin-inline-read/config.json';
    $before=file_get_contents($conf);
    $writeConfig=static function(array $settings)use($conf,$root) {
        file_put_contents($conf,json_encode($settings+['appRoot'=>realpath($root)],JSON_THROW_ON_ERROR));
        clearstatcache();
    };
    try {
        putenv('VYNX_CPANEL_AGENT_V1');
        $writeConfig(['enabled'=>true,'accessMode'=>'roles','canaryUsername'=>'meowadmin']);
        inline_test_check(!vynx_inline_enabled($root),'mixed config denied');
        $writeConfig(['enabled'=>true,'accessMode'=>'roles']);
        foreach (['admin','sp_admin','staff'] as $role) {
            $db=new ChatInsightsDB();
            $db->actor['level']=$role;
            $db->actor['username']='demo_'.$role;
            inline_test_check(vynx_agent_eligible($db->actor) && vynx_inline_report_allowed($db->actor,$root),'role access '.$role);
            inline_test_check(vynx_ai_action_access($db->actor,'settings','POST')===($role==='admin'),'system.write not granted '.$role);
            inline_test_check(vynx_admin_can($db->actor,'orders.write')===($role!=='staff'),'orders.write unchanged '.$role);
            $report=vynx_cpanel_insights_handle($db,$root,$db->binding,'POST',['id'=>str_repeat('b',32),'period'=>'month_to_date']);
            inline_test_check($report['httpStatus']===200,'report route '.$role);
            $send('Tháng 11 năm 2025 thêm bao nhiêu khách?', ['customers','registered','2025-11','all','count'],'Tháng 11/2025 có 2 khách mới.');
            $db->actor['username']='renamed_'.$role;
            $shown=$send('Xem nhóm vừa nãy', ['display','@1','list'],'Đây là 2 khách vừa nhắc tới.');
            inline_test_check(str_contains($shown,'PrivateName'),'rename does not change permission '.$role);
            $send('Còn bao nhiêu máy đã hết hạn?', ['inventory','expired','now','vps','count'],'Có 5 VPS đã hết hạn.');
            $send('Hiện có gì cần lưu ý?', ['monitor','currentAlerts','now','all','count'],'Có 7 nhóm cần lưu ý.');
        }
        foreach (['member','ai_bot','unexpected','banned'] as $role) {
            $db=new ChatInsightsDB();
            if ($role==='banned') $db->actor['banned']=1;
            else $db->actor['level']=$role;
            $attempts=count(AgentWire::$wire);
            inline_test_check(!vynx_agent_eligible($db->actor) && !vynx_inline_report_allowed($db->actor,$root),'username cannot grant '.$role);
            $report=vynx_cpanel_insights_handle($db,$root,$db->binding,'POST',['id'=>str_repeat('b',32),'period'=>'month_to_date']);
            inline_test_check($report['httpStatus']===403,'report denied '.$role);
            try { $db->ask('Có mấy khách?'); throw new LogicException('forbidden role accepted'); }
            catch(DomainException $e) {}
            inline_test_check(!count($db->answers) && count(AgentWire::$wire)===$attempts && !$db->aggregates,'no reads/provider '.$role);
        }
        $db=new ChatInsightsDB();
        $db->actor['level']='sp_admin';
        AgentWire::$changeRole='staff';
        try { $send('Có bao nhiêu khách?', ['customers','registered','2025-11','all','count'],'Có 2 khách.'); throw new LogicException('role drift accepted'); }
        catch(DomainException $e) {}
        inline_test_check(!$db->answers,'role drift even with retained chat access');
        AgentWire::$changeRole=null;
        $db=new ChatInsightsDB();
        $db->actor['level']='staff';
        $db->binding['owner']=888;
        $attempts=count(AgentWire::$wire);
        try { $db->ask('Có bao nhiêu khách?'); throw new LogicException('foreign binding accepted'); }
        catch(DomainException $e) {}
        inline_test_check(count(AgentWire::$wire)===$attempts && !$db->answers,'foreign owner denied');
        $writeConfig(['enabled'=>false,'accessMode'=>'roles']);
        inline_test_check(!vynx_inline_agent_enabled() && !vynx_agent_eligible($db->actor),'roles OFF');
    } finally {
        AgentWire::$changeRole=null;
        file_put_contents($conf,$before);
        clearstatcache();
        putenv('VYNX_CPANEL_AGENT_V1=1');
    }
    $db=new ChatInsightsDB();AgentWire::$revoke=true;
    try { $send('xem tổng',['customers','registered','2025-11','all','count'],'Có 2 khách.');throw new LogicException('revoked account'); }
    catch(DomainException $e) {}
    inline_test_check(!$db->answers,'revoked during generation');
} finally { putenv('VYNX_CPANEL_AGENT_V1'); }
