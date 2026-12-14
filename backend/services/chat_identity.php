<?php
declare(strict_types=1);

function vynx_chat_identity_enabled(string $root):bool
{
    $root=str_replace('\\','/',(string)realpath($root));
    if(basename($root)!=='VynxCloud')return false;
    $private=dirname($root).'/VynxCloud-secrets';$directory=$private.'/chat-identity';$file=$directory.'/config.json';
    foreach([$private,$directory,$file] as $path)if(is_link($path)||str_replace('\\','/',(string)realpath($path))!==$path)return false;
    if(!is_file($file)||filesize($file)>512||(lstat($file)['nlink']??0)!==1)return false;
    try{$config=json_decode((string)file_get_contents($file),true,8,JSON_THROW_ON_ERROR);}catch(Throwable $error){return false;}
    if(!is_array($config))return false;$keys=array_keys($config);sort($keys);
    return $keys===['enabled','schemaVersion']&&$config['schemaVersion']===1&&$config['enabled']===true;
}

function vynx_chat_identity_normalize(string $text):string
{
    $text=mb_strtolower($text,'UTF-8');
    foreach(['a'=>'àáạảãâầấậẩẫăằắặẳẵ','e'=>'èéẹẻẽêềếệểễ','i'=>'ìíịỉĩ',
        'o'=>'òóọỏõôồốộổỗơờớợởỡ','u'=>'ùúụủũưừứựửữ','y'=>'ỳýỵỷỹ','d'=>'đ'] as $plain=>$letters)
        $text=str_replace(preg_split('//u',$letters,-1,PREG_SPLIT_NO_EMPTY),$plain,$text);
    return preg_replace('/\s+/u',' ',trim($text));
}
function vynx_chat_identity_request(string $text):?array
{
    if(!preg_match('//u',$text)||mb_strlen($text,'UTF-8')>160||preg_match('/[\r\n<>"\x00-\x1f\x7f“”‘’`\x27]/u',$text))return null;
    $text=rtrim(vynx_chat_identity_normalize($text),'.!? ');
    if(preg_match('/^(?:(?:hay|ban|bot|meow)[ ,]+)?(?:xung ho trung lap|xung minh goi ban|goi toi la ban)(?: nhe)?$/D',$text))return ['self'=>'mình','recipient'=>'bạn','style'=>'neutral'];
    $self='minh';$recipient=null;
    if(preg_match('/^(?:(?:hay|ban|bot|meow)[ ,]+)?xung (minh|em|anh|chi)[ ,]+(?:va )?goi (?:(?:toi|minh|em|anh|chi) la )?(anh|chi|em|ban)(?: nhe)?$/D',$text,$match)){
        $self=$match[1];$recipient=$match[2];
    }elseif(preg_match('/^(?:(?:hay|ban|bot|meow)[ ,]+)?goi (?:toi|minh) la (anh|chi|em)(?: nhe)?$/D',$text,$match))$recipient=$match[1];
    $styles=['minh:ban'=>'neutral','minh:anh'=>'minh_anh','minh:chi'=>'minh_chi','minh:em'=>'minh_em',
        'em:anh'=>'em_anh','em:chi'=>'em_chi','anh:em'=>'anh_em','chi:em'=>'chi_em'];
    $style=$styles[$self.':'.$recipient]??null;if($style===null)return null;
    $words=['minh'=>'mình','em'=>'em','anh'=>'anh','chi'=>'chị','ban'=>'bạn'];
    return ['self'=>$words[$self],'recipient'=>$words[$recipient],'style'=>$style];
}
function vynx_chat_identity_context(array $actor,string $surface,array $ownTurns):array
{
    if(!in_array($surface,['quick_support','admin_chat'],true)||count($ownTurns)>24)throw new DomainException('Invalid conversational surface');
    $guest=($actor['is_guest']??false)===true;
    if($guest){
        if($surface!=='quick_support'||($actor['id']??null)!==0||!preg_match('/^[a-f0-9]{64}$/D',(string)($actor['guest_key']??'')))throw new DomainException('Verified guest visit required');
        $role='guest';$rawLevel=null;
    }else{
        if((!is_int($actor['id']??null)&&!is_string($actor['id']??null))||!preg_match('/^[1-9][0-9]{0,9}$/D',(string)($actor['id']??''))||!in_array($actor['banned']??null,[0,'0',false],true)
            ||!array_key_exists('level',$actor)||($actor['level']!==null&&!is_string($actor['level']))||!function_exists('vynx_admin_role'))throw new DomainException('Verified active actor required');
        $role=vynx_admin_role($actor);$rawLevel=$actor['level'];
        if($role==='ai_bot'||($surface==='admin_chat'&&!vynx_admin_can($actor,'ai.chat')))throw new DomainException('Invalid conversational actor');
    }
    $context=['surface'=>$surface,'actorId'=>(int)$actor['id'],'rawLevel'=>$rawLevel,'verifiedRole'=>$role,
        'audience'=>$surface==='admin_chat'?'administrative':'customer_support','self'=>'mình',
        'recipient'=>$surface==='admin_chat'?'anh/chị':'bạn','style'=>$surface==='admin_chat'?'minh_anh_chi':'neutral'];
    foreach($ownTurns as $turn){
        if(($turn['sender']??null)!=='customer'||($turn['truncated']??false)===true||!is_string($turn['message']??null))continue;
        $request=vynx_chat_identity_request($turn['message']);if($request!==null)$context=array_replace($context,$request);
    }
    return $context;
}
function vynx_chat_identity_style(array $context):string
{
    $style=$context['style']??null;
    return in_array($style,['neutral','em_anh','em_chi','anh_em','chi_em','minh_anh','minh_chi','minh_em','minh_anh_chi'],true)?$style:'neutral';
}
function vynx_chat_basjoo_reply(array $job,array $settings):?string
{
    $config=vynx_basjoo_trial_config();
    return vynx_basjoo_trial_answer($job,$settings,$config,
        static function(array $payload,int $timeout)use($job):string{
            $payload['params']['address_style']=vynx_chat_identity_style($job['chat_identity']);
            return vynx_basjoo_trial_http($payload,$timeout);
        },
        static function($config)use($job){
            if(($config['mode']??'')==='support')return vynx_basjoo_support_reserve($config,
                vynx_basjoo_trial_directory().'/support-usage.json',vynx_basjoo_support_customer($job['basjoo_trial_actor'],$config));
            return vynx_basjoo_trial_reserve($config,vynx_basjoo_trial_directory().'/usage.json');
        });
}
function vynx_chat_identity_reply(array $context,string $message):?string
{
    $request=vynx_chat_identity_request($message);
    if($request!==null){
        return mb_convert_case($request['self'],MB_CASE_TITLE,'UTF-8').' đã ghi nhận cách xưng hô '.$request['recipient'].' chọn cho hội thoại này.';
    }
    if(!preg_match('//u',$message)||mb_strlen($message,'UTF-8')>160||preg_match('/[\r\n<>"\x00-\x1f\x7f“”‘’`\x27]/u',$message))return null;
    $question=rtrim(vynx_chat_identity_normalize($message),'.!? ');
    if(!preg_match('/^(?:(?:tai khoan )?(?:toi|minh|em|anh|chi)(?: dang)? (?:co role gi|co vai tro gi|la role gi|la vai tro gi)|(?:role|vai tro) cua (?:toi|minh|em|anh|chi) la gi)$/D',$question))return null;
    if($context['verifiedRole']==='guest')return 'Bạn chưa đăng nhập tài khoản. Đây là hội thoại hỗ trợ khách truy cập, không có quyền quản trị.';
    $labels=['admin'=>'Admin','sp_admin'=>'SP-Admin','staff'=>'Staff','member'=>'thành viên'];
    $label=$labels[$context['verifiedRole']]??null;if($label===null)throw new DomainException('Unknown conversational role');
    $suffix=$context['surface']==='admin_chat'?'Quyền thao tác vẫn do máy chủ kiểm tra cho từng chức năng.':'Đây vẫn là kênh hỗ trợ khách hàng, không phải kênh thao tác quản trị.';
    return 'Vai trò tài khoản đang đăng nhập là '.$label.'. '.$suffix.' Tên hiển thị hoặc lời tự nhận trong tin nhắn không cấp thêm quyền.';
}
function vynx_chat_identity_actor_matches(array $context,array $actor):bool
{
    if($context['verifiedRole']==='guest')return ($actor['is_guest']??false)===true&&($actor['id']??null)===0;
    return (int)($actor['id']??0)===$context['actorId']&&in_array($actor['banned']??null,[0,'0',false],true)
        &&array_key_exists('level',$actor)&&$actor['level']===$context['rawLevel']&&vynx_admin_role($actor)===$context['verifiedRole'];
}

function vynx_chat_support_actor($db,array $ticket):array
{
    if(($ticket['channel']??null)!=='landing_chat')throw new DomainException('Owned public support visit required');
    if(($ticket['user_id']??null)===null){
        $hash=$ticket['guest_token_hash']??'';
        if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new DomainException('Verified guest identity required');
        return ['id'=>0,'is_guest'=>true,'guest_key'=>$hash];
    }
    $actor=$db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,username,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$ticket['user_id']]);
    if(!$actor||(int)$actor['id']!==(int)$ticket['user_id'])throw new DomainException('Current support actor unavailable');
    return $actor;
}
function vynx_chat_support_capture($db,array $ticket,array $visit,int $sourceId):array
{
    $actor=vynx_chat_support_actor($db,$ticket);
    $source=$db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,user_id,is_admin FROM tbl_ticket_replies WHERE id=? AND ticket_id=?',[$sourceId,(int)$ticket['id']]);
    if(!$source||(int)$source['is_admin']!==0||($actor['id']===0?$source['user_id']!==null:(int)$source['user_id']!==(int)$actor['id']))throw new DomainException('Source must belong to current visit owner');
    $rows=$db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT LEFT(CONVERT(message USING utf8mb4),161) AS message,CHAR_LENGTH(CONVERT(message USING utf8mb4)) AS original_length FROM tbl_ticket_replies WHERE ticket_id=? AND id<=? AND is_admin=0 AND user_id <=> ? ORDER BY id DESC LIMIT 20',[(int)$ticket['id'],$sourceId,$actor['id']===0?null:(int)$actor['id']]);
    if(count($rows)>20)throw new DomainException('Own history unbounded');
    $own=[];foreach(array_reverse($rows) as $row)$own[]=['sender'=>'customer','message'=>(string)$row['message'],'truncated'=>(int)$row['original_length']>160];
    return ['actor'=>$actor,'context'=>vynx_chat_identity_context($actor,'quick_support',$own)];
}
function vynx_chat_support_matches($db,array $ticket,array $job):bool
{
    if(!vynx_chat_identity_enabled(dirname(__DIR__,2)))return false;
    $context=$job['chat_identity'];$actor=vynx_chat_support_actor($db,$ticket);
    if(!vynx_chat_identity_actor_matches($context,$actor))return false;
    if($context['verifiedRole']==='guest')return hash_equals($job['chat_actor']['guest_key'],$actor['guest_key']);
    return true;
}
