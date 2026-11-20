<?php
define('VYNX_PRESENTATION_MODE',true);define('VYNX_PUBLIC_PROJECT_MODE',true);
require dirname(__DIR__).'/vendor/autoload.php';require dirname(__DIR__).'/backend/services/presentation_environment.php';require dirname(__DIR__).'/backend/services/auth_security.php';require dirname(__DIR__).'/backend/services/account_email.php';require dirname(__DIR__).'/backend/services/provider_tls.php';
function vynx_smtp_config($db){return ['enabled'=>true,'host'=>'localhost','port'=>587,'username'=>'fixture-sender@example.invalid','password'=>'not-a-real-password','encryption'=>'tls'];}
$checks=['public project retains the production remember cookie'=>vynx_remember_cookie_name()==='remember_me','public flag is server config only'=>vynx_is_public_project_environment()];
foreach(['minhan@example.com','person@example.invalid','person@shop.example','person@example.org'] as $email)$checks['fictional recipient cannot create outgoing mail: '.$email]=vynx_account_email_prepare(new stdClass(),['recipient'=>$email])===null;
$mail=vynx_account_email_prepare(new stdClass(),['recipient'=>'customer@vynxcloud.me','subject'=>'Fixture only','body'=>'Test body']);
$checks['existing real-email workflow can prepare a message without sending']=$mail instanceof \PHPMailer\PHPMailer\PHPMailer;
try{vynx_provider_tls_options('https://example.invalid');$checks['public mode still blocks provider transport']=false;}catch(InvalidArgumentException $error){$checks['public mode still blocks provider transport']=true;}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;exit(in_array(false,$checks,true)?1:0);
