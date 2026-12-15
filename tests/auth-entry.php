<?php
define('DOMAIN', 'https://vynxcloud.me');
require dirname(__DIR__).'/backend/services/auth_entry.php';
class AuthEntryFixture {
    public array $keys = ['site_key'=>'synthetic-site','secret_key'=>'synthetic-secret','status_captcha'=>'0'];
    public array $users = [10=>['id'=>10,'level'=>'user','banned'=>0],11=>['id'=>11,'level'=>'user','banned'=>1],12=>['id'=>12,'level'=>'ai_bot','banned'=>0]];
    public array $policies;
    public function __construct() {$this->policies=['terms'=>['id'=>1,'content_hash'=>str_repeat('a',64)],'privacy'=>['id'=>2,'content_hash'=>str_repeat('b',64)]];}
    public function site($key){return $this->keys[$key]??'';}
    public function get_row_safe($sql,$params){if(!str_contains($sql,'WHERE id=?'))throw new RuntimeException('Unexpected SQL');return $this->users[$params[0]]??null;}
}
function legal_get_active_documents($db,$types){return $db->policies;}
$db=new AuthEntryFixture();$checks=0;
function check($ok,$name){global $checks;if(!$ok)throw new RuntimeException($name);$checks++;}
function deny($fn,$name){try{$fn();}catch(DomainException $e){check(true,$name);return;}throw new RuntimeException('Accepted: '.$name);}
$session=['csrf_token'=>'synthetic-csrf','ref'=>10];$input=['csrf_token'=>'synthetic-csrf','accept_policies'=>'1','captcha'=>'synthetic-token'];
foreach([null,'',0,1,true,[],['1'],'0'] as $consent)deny(fn()=>vynx_auth_entry_csrf(array_replace($input,['accept_policies'=>$consent]),$session),'consent type');
foreach([null,'',[],true,'wrong'] as $csrf)deny(fn()=>vynx_auth_entry_csrf(array_replace($input,['csrf_token'=>$csrf]),$session),'csrf type');
vynx_auth_entry_csrf($input,$session);check(true,'valid consent');
$count=0;$good=static function($secret,$token)use(&$count){$count++;return ['success'=>true,'hostname'=>'vynxcloud.me'];};
foreach([null,'',[],true,str_repeat('x',4097)] as $token)deny(fn()=>vynx_auth_entry_captcha($db,['captcha'=>$token],$good),'captcha token');
check($count===0,'invalid input never calls verifier');
foreach([false,null,[],['success'=>'true','hostname'=>'vynxcloud.me'],['success'=>1,'hostname'=>'vynxcloud.me'],['success'=>true],['success'=>true,'hostname'=>'evil.invalid'],['success'=>true,'hostname'=>'vynxcloud.me.evil.invalid']] as $r)deny(fn()=>vynx_auth_entry_captcha($db,$input,fn()=>$r),'bad verification');
deny(fn()=>vynx_auth_entry_captcha($db,$input,fn()=>throw new RuntimeException('offline')),'verifier failure');
vynx_auth_entry_captcha($db,$input,$good);check($count===1,'CAPTCHA enforced even optional legacy flag OFF');
vynx_auth_entry_captcha($db,$input,fn()=>['success'=>true,'hostname'=>'www.vynxcloud.me']);check(true,'canonical www');
$db->keys['secret_key']='';deny(fn()=>vynx_auth_entry_captcha($db,$input,$good),'missing config');$db->keys['secret_key']='synthetic-secret';
foreach([0,-1,'0','10x','1e1','010',[],2147483648,'1 OR 1=1',11,12,99] as $ref)check(vynx_auth_referrer($db,$ref)===0,'invalid or ineligible referral');
check(vynx_auth_referrer($db,'10')===10,'valid ref');
$proof=vynx_google_entry_begin($db,$input,$session,1000,$good);check($proof['ref_id']===10&&strlen($proof['state'])===48,'OAuth captures validated referral');
check(!str_contains(json_encode($proof),'synthetic-token')&&!str_contains(json_encode($proof),'synthetic-secret'),'proof no CAPTCHA/secret');
$session['ref']=11;$out=vynx_google_entry_consume($db,$session,$proof['state'],1050);check($out['ref_id']===10,'callback uses bound ref not mutable session');
deny(fn()=>vynx_google_entry_consume($db,$session,$proof['state'],1050),'replay');
foreach([['bad',1050],[$proof['state'],1601],[$proof['state'],999]] as [$state,$now]){$s=['google_oauth_entry'=>$proof];deny(fn()=>vynx_google_entry_consume($db,$s,$state,$now),'state/time');}
$s=['google_oauth_entry'=>$proof];$db->policies['terms']['content_hash']=str_repeat('c',64);deny(fn()=>vynx_google_entry_consume($db,$s,$proof['state'],1050),'policy changed');
$db->policies['terms']['content_hash']=str_repeat('a',64);$db->users[10]['banned']=1;$s=['google_oauth_entry'=>$proof];check(vynx_google_entry_consume($db,$s,$proof['state'],1050)['ref_id']===0,'banned ref no attribution');
$s=$session+['google_oauth_entry'=>$proof,'google_oauth_state'=>'old'];try{vynx_google_entry_begin($db,[],$s,1050,$good);}catch(DomainException $e){}check(!isset($s['google_oauth_entry'],$s['google_oauth_state']),'failed begin retires old state');
echo json_encode(['status'=>'PASS','checks'=>$checks,'realNetworkCalls'=>0,'realDatabaseQueries'=>0]).PHP_EOL;
