<?php
// Loaded only in an isolated temp source mirror by tests/auth-entry-controllers.cjs.
if(PHP_SAPI!=='cli'||getenv('VYNX_AUTH_ENTRY_SYNTHETIC')!=='1')throw new RuntimeException('Synthetic guard');
define('DOMAIN','https://vynxcloud.me');define('GOOGLE_APP_ID','synthetic');define('GOOGLE_APP_SECRET','synthetic');define('GOOGLE_APP_CALLBACK_URL','https://vynxcloud.me/login/google');
require $_SERVER['DOCUMENT_ROOT'].'/backend/services/auth_entry.php';
class AuthControllerDB {
    public array $users=[];public array $acceptances=[];public int $last=100;public array $queries=[];
    public function __construct(){foreach([10,20] as $i)$this->users[$i]=['id'=>$i,'username'=>'ref-'.$i,'level'=>'user','banned'=>0];}
    public function site($k){return ['site_key'=>'synthetic-site','secret_key'=>'synthetic-secret','status_captcha'=>'0'][$k]??'';}
    public function get_row_safe($sql,$p){$this->queries[]=$sql;if(str_contains($sql,"`provider` = 'google'")){foreach($this->users as $u)if(($u['provider_id']??'')===$p[0])return $u;return null;}if(str_contains($sql,'`email` = ?')){foreach($this->users as $u)if(($u['email']??'')===$p[0])return $u;return null;}if(str_contains($sql,'id=?')||str_contains($sql,'`id` = ?'))return $this->users[$p[0]]??null;throw new RuntimeException('Unexpected fixture SQL');}
    public function transaction($fn){$before=[$this->users,$this->acceptances];try{return $fn($this);}catch(Throwable $e){[$this->users,$this->acceptances]=$before;throw $e;}}
    public function insert_safe($table,$v){if($table!=='users')throw new RuntimeException('Unexpected insert');$this->last++;$this->users[$this->last]=['id'=>$this->last,'level'=>'user','banned'=>0,'status_2fa'=>0]+$v;return true;}
    public function get_id_insert(){return $this->last;}
    public function update_safe($table,$v,$where,$p){$this->users[$p[0]]=array_replace($this->users[$p[0]],$v);return true;}
    public function query_safe($sql,$p){$this->queries[]=$sql;return true;}
    public function num_rows_safe($sql,$p){return 0;}
}
function legal_get_active_documents($db,$types){return ['terms'=>['id'=>1,'content_hash'=>str_repeat('a',64)],'privacy'=>['id'=>2,'content_hash'=>str_repeat('b',64)]];}
function legal_record_acceptances($db,$uid,$types,$context){if(getenv('AUTH_CASE')==='consent-failure')return false;$db->acceptances[]=['user'=>$uid,'context'=>$context];return true;}
function vynx_url($p){return $p;}
function vynx_password_hash($p){return hash('sha256',$p);}
function vynx_password_verify($p,$h){return true;}
function vynx_customer_welcome_enqueue($db,$id){}
function insert_log($id,$s){}
function myip(){return '192.0.2.40';}
function gettime(){return '2026-12-15 12:00:00';}
function vynx_establish_authenticated_session($db,$u,$source,$remember){$GLOBALS['signedIn']=(int)$u['id'];}
function jsonMsg($s,$m){return json_encode(['status'=>$s,'msg'=>$m]);}
function Anti_xss($s){return (string)$s;}
function normalize_phone_number($s){return $s;}
function check_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL)!==false;}
function random($alphabet,$n){return str_repeat('x',$n);}
class Redirect{public function __construct($p){$GLOBALS['redirect']=$p;}}
foreach(['CURLOPT_POST','CURLOPT_POSTFIELDS','CURLOPT_RETURNTRANSFER','CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_FOLLOWLOCATION','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLINFO_RESPONSE_CODE'] as $i=>$c)define($c,$i+1);
function curl_init($url){$GLOBALS['captchaCalls']=($GLOBALS['captchaCalls']??0)+1;return 1;}
function curl_setopt_array($h,$options){return true;}
function curl_exec($h){return json_encode(['success'=>getenv('AUTH_CASE')!=='bad-captcha','hostname'=>'vynxcloud.me']);}
function curl_getinfo($h,$opt){return 200;}
function curl_close($h){}
class Google_Client {
    public string $state='';public array $token=[];
    public function __construct(){$GLOBALS['googleConstructed']=true;}
    public function setClientId($v){}public function setClientSecret($v){}public function setRedirectUri($v){}public function addScope($v){}public function setPrompt($v){}
    public function setState($v){$this->state=$v;}
    public function createAuthUrl(){$GLOBALS['oauthRedirect']=true;return 'https://accounts.google.com/o/oauth2/auth?state='.$this->state;}
    public function fetchAccessTokenWithAuthCode($code){$GLOBALS['exchanges']=($GLOBALS['exchanges']??0)+1;return ['access_token'=>'synthetic'];}
    public function setAccessToken($t){}public function isAccessTokenExpired(){return false;}
}
$case=getenv('AUTH_CASE');$db=new AuthControllerDB();$_SESSION=['csrf_token'=>'synthetic-csrf','ref'=>10];$_POST=[];$_GET=[];
$_SERVER['REQUEST_METHOD']='GET';$_SERVER['HTTP_USER_AGENT']='SyntheticAuth';
if($case==='post-link'){
    $_SERVER['REQUEST_METHOD']='POST';$_POST=['action'=>'link','csrf_token'=>'synthetic-csrf','current_password'=>'synthetic'];
    $data_user=['id'=>10,'email'=>'owner@example.invalid','password'=>'synthetic-hash','status_2fa'=>0,'banned'=>0,'secretkey'=>'synthetic'];
}elseif(in_array($case,['post-good','post-missing-consent','post-missing-captcha','bad-captcha','post-bad-csrf','register-good','register-missing-consent','register-missing-captcha','register-bad-captcha'],true)){
    $_SERVER['REQUEST_METHOD']='POST';$_POST=['action'=>'login','csrf_token'=>'synthetic-csrf','accept_policies'=>'1','captcha'=>'synthetic-token'];
    if(str_contains($case,'missing-consent'))unset($_POST['accept_policies']);
    if(str_contains($case,'missing-captcha'))unset($_POST['captcha']);
    if($case==='post-bad-csrf')$_POST['csrf_token']='wrong';
    if($case==='register-good')$_POST+=['username'=>'synthetic_new','password'=>'Synthetic-only-pass','email'=>'new@example.invalid','name'=>'Synthetic User','phone'=>'0901234567'];
}elseif(str_starts_with($case,'callback')||in_array($case,['consent-failure','existing','existing-2fa','existing-banned','email-collision','expired-proof','ref-banned'],true)){
    $proof=vynx_google_entry_begin($db,['csrf_token'=>'synthetic-csrf','accept_policies'=>'1','captcha'=>'synthetic'],$_SESSION,time(),fn()=>['success'=>true,'hostname'=>'vynxcloud.me']);
    $_SESSION['google_oauth_state']=$proof['state'];$_SESSION['ref']=20;
    if($case==='expired-proof')$_SESSION['google_oauth_entry']['created_at']=time()-601;
    if($case==='callback-no-proof')unset($_SESSION['google_oauth_entry']);
    $_GET=['state'=>$case==='callback-bad-state'?'bad':$proof['state'],'code'=>'synthetic'];
    if($case==='ref-banned')$db->users[10]['banned']=1;
    if(in_array($case,['existing','existing-2fa','existing-banned','email-collision'],true))$db->users[60]=['id'=>60,'username'=>'existing','email'=>'new-google@example.invalid','provider'=>'google','provider_id'=>$case==='email-collision'?'':'fixture-google','banned'=>$case==='existing-banned'?1:0,'status_2fa'=>$case==='existing-2fa'?1:0,'ref_id'=>20,'token'=>'synthetic-verify'];
}
register_shutdown_function(static function()use($db){$new=array_values(array_filter($db->users,fn($u)=>$u['id']>100));echo "\nFIXTURE_RESULT=".json_encode(['newUsers'=>$new,'existingRef'=>$db->users[60]['ref_id']??null,'acceptances'=>$db->acceptances,'signedIn'=>$GLOBALS['signedIn']??null,'exchanges'=>$GLOBALS['exchanges']??0,'captchaCalls'=>$GLOBALS['captchaCalls']??0,'oauthRedirect'=>$GLOBALS['oauthRedirect']??false,'pending2fa'=>isset($_SESSION['pending_2fa']),'flash'=>$_SESSION['google_auth_flash']['message']??null,'entry'=>isset($_SESSION['google_oauth_entry']),'state'=>isset($_SESSION['google_oauth_state'])]);});
