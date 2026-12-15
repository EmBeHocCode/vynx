<?php
namespace PragmaRX\Google2FA {class Google2FA {public function generateSecretKey(){return 'SYNTHETIC';}}}
namespace Google\Service {class Oauth2 {public object $userinfo;public function __construct($c){$this->userinfo=new class {public function get(){return ['verifiedEmail'=>true,'email'=>'new-google@example.invalid','id'=>'fixture-google','name'=>'Synthetic User'];}};}}}
