<?php
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__,3);$view=$argv[1]??'login';if(!in_array($view,['login','register'],true))exit(1);
$source=file_get_contents($root.'/frontend/pages/auth/'.$view.'.php');
$start=strpos($source,'            <form id=');$end=strpos($source,'            <div class="register-link', $start);
if($start===false||$end===false)throw new RuntimeException('View bounds');
$__vynxRoot=$root;$captchaEnabled=true;$loginReturnTo='/customer/orders';$prefillUsername='';$prefillPassword='';
function vynx_url($p){return '/fixture'.$p;}
class AuthViewDB{public function site($k){return 'synthetic-site';}}$db=new AuthViewDB();
// Evaluates only the selected source template, never the application bootstrap/config.
eval('?>'.substr($source,$start,$end-$start));
