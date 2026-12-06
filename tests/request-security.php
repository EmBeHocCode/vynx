<?php
if (extension_loaded('curl')) throw new RuntimeException('Run with php -n: this fixture must not have network cURL');
foreach (['CURLOPT_URL', 'CURLOPT_RETURNTRANSFER', 'CURLOPT_POST', 'CURLOPT_POSTFIELDS', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_TIMEOUT'] as $index => $name) define($name, $index + 1);
$fakeCurl = [];
$fakeResponse = '{"ok":true}';
function curl_init() { return (object)['options'=>[],'executed'=>0,'closed'=>false]; }
function curl_setopt($handle, $key, $value) { $handle->options[$key]=$value; return true; }
function curl_exec($handle) { global $fakeCurl,$fakeResponse; $handle->executed++; $fakeCurl[]=$handle; return $fakeResponse; }
function curl_close($handle) { $handle->closed=true; }
$_SERVER['QUERY_STRING']='';
require dirname(__DIR__).'/backend/services/functions.php';
require dirname(__DIR__).'/backend/services/auth_security.php';
require dirname(__DIR__).'/backend/services/classdb.php';
$checks=0;
function request_check(string $name, bool $ok): void { global $checks; if(!$ok)throw new RuntimeException('FAIL: '.$name);$checks++;echo 'PASS: '.$name.PHP_EOL; }
$base=['REMOTE_ADDR'=>'203.0.113.8','HTTP_CLIENT_IP'=>'198.51.100.99','HTTP_X_FORWARDED_FOR'=>'198.51.100.1, 104.21.1.2','HTTP_CF_CONNECTING_IP'=>'192.0.2.20'];
request_check('Direct untrusted peer ignores every forwarded header',vynx_resolve_request_ip($base,true)==='203.0.113.8');
$base['REMOTE_ADDR']='127.0.0.1';
request_check('Loopback alone never enables forwarded trust',vynx_resolve_request_ip($base)==='127.0.0.1');
request_check('Trusted explicit Caddy chain selects CF header, not forged XFF prefix',vynx_resolve_request_ip($base,true)==='192.0.2.20');
$base['HTTP_X_FORWARDED_FOR']='198.51.100.1, 203.0.113.8';
request_check('Untrusted terminal proxy is rejected',vynx_resolve_request_ip($base,true)==='127.0.0.1');
$base['HTTP_X_FORWARDED_FOR']='104.21.1.2';
foreach ([null,[], '', '192.0.2.20, 192.0.2.21', "192.0.2.20\r\nX-Fake: yes", '192.0.2.20:443', str_repeat('a',46)] as $bad) {
 $base['HTTP_CF_CONNECTING_IP']=$bad;
 request_check('Malformed visitor value fails closed '.$checks,vynx_resolve_request_ip($base,true)==='127.0.0.1');
}
$base['HTTP_CF_CONNECTING_IP']='2001:db8::20';
foreach ([null,[], '', '104.21.1.2,', 'garbage, 104.21.1.2', str_repeat('1',1025), implode(',',array_fill(0,17,'104.21.1.2'))] as $bad) {
 $base['HTTP_X_FORWARDED_FOR']=$bad;
 request_check('Malformed proxy chain fails closed '.$checks,vynx_resolve_request_ip($base,true)==='127.0.0.1');
}
$base['HTTP_X_FORWARDED_FOR']='104.21.1.2';
request_check('IPv6 visitor canonical value supported',vynx_resolve_request_ip($base,true)==='2001:db8::20');
$base['REMOTE_ADDR']='::1';
$base['HTTP_X_FORWARDED_FOR']='2001:db8::12, 2606:4700::1';
request_check('IPv6 Cloudflare terminal supports loopback proxy',vynx_resolve_request_ip($base,true)==='2001:db8::20');
$base['REMOTE_ADDR']='104.21.1.2';unset($base['HTTP_X_FORWARDED_FOR']);
request_check('Explicit direct Cloudflare ingress supports native peer',vynx_resolve_request_ip($base,true)==='2001:db8::20');
foreach (['104.16.0.0','104.23.255.255','104.24.0.0','104.27.255.255','173.245.48.0','173.245.63.255','2400:cb00::1'] as $ip) request_check('Reviewed CF range '.$ip,vynx_cloudflare_peer($ip));
foreach (['104.15.255.255','104.28.0.0','173.245.64.0','2400:cb01::1','203.0.113.4',''] as $ip) request_check('Outside CF range '.$checks,!vynx_cloudflare_peer($ip));
request_check('IPv4 mapped addresses do not accidentally match IPv4 CF CIDR',!vynx_cloudflare_peer('::ffff:104.21.1.2'));
request_check('Malformed CIDR rejected',!vynx_ip_in_range('127.0.0.1','127.0.0.0/999'));
$policy=['schemaVersion'=>1,'enabled'=>true,'originRestricted'=>true,'profile'=>'cloudflare-caddy','appRoot'=>'C:\Sites\VynxCloud'];
request_check('Closed operator policy accepted',vynx_cloudflare_ingress_policy($policy,'C:\Sites\VynxCloud'));
foreach (['enabled','originRestricted','schemaVersion','profile','appRoot'] as $key) {
 $changed=$policy;$changed[$key]=null;
 request_check('Missing/invalid policy denied '.$key,!vynx_cloudflare_ingress_policy($changed,'C:\Sites\VynxCloud'));
}
$changed=$policy;$changed['user_can_override']=true;
request_check('Unknown policy keys denied',!vynx_cloudflare_ingress_policy($changed,'C:\Sites\VynxCloud'));
$_SERVER=['REMOTE_ADDR'=>'203.0.113.8','HTTP_CLIENT_IP'=>'198.51.100.99','HTTP_X_FORWARDED_FOR'=>'198.51.100.1'];
request_check('Legacy logs and auth share the same safe resolver',myip()==='203.0.113.8'&&vynx_request_ip()===myip());
$_SERVER=['REMOTE_ADDR'=>'invalid','HTTP_CLIENT_IP'=>'198.51.100.99'];
request_check('Invalid transport address cannot be rescued by a user header',myip()===''&&vynx_request_ip()==='');
final class RequestTelegramFixture {
 function site($key){return ['telegram_status'=>1,'telegram_token'=>'SYNTHETIC_TOKEN','telegram_chat_id'=>'7'][$key]??'';}
 function get_row($query){return ['telegram_id'=>'9','telegram_token'=>'SYNTHETIC_TOKEN','status_telegram'=>2];}
}
$db=new RequestTelegramFixture;
foreach (['{"ok":true}', '', false] as $response) {
 $fakeResponse=$response;
 foreach (['get','telegram','personal'] as $variant) {
  $before=count($fakeCurl);
  $result=match($variant){'get'=>curl_get('https://fixture.invalid/read'),'telegram'=>sendMessTelegram('Synthetic fixture'),'personal'=>sendMessTelegramUser('Synthetic fixture',9)};
  $handle=$fakeCurl[array_key_last($fakeCurl)];
  request_check('Raw response contract preserved '.$variant.' '.$checks,$result===$response);
  request_check('One execution without retry '.$variant.' '.$checks,count($fakeCurl)===$before+1&&$handle->executed===1&&$handle->closed);
  request_check('Finite connection and total timeout '.$variant.' '.$checks,($handle->options[CURLOPT_CONNECTTIMEOUT]??null)===3&&($handle->options[CURLOPT_TIMEOUT]??null)===8);
 }
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'networkCalls'=>0,'databaseQueries'=>0,'scope'=>'pure trust-boundary and actual legacy helper calls with fake cURL']).PHP_EOL;
