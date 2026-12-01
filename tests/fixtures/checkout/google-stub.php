<?php
namespace {
    // Only loaded by the isolated fixture autoloader. No Google network requests.
    class Google_Client {
        public string $state='';public array $token=[];
        public function setClientId($v){}public function setClientSecret($v){}public function setRedirectUri($v){}public function addScope($v){}public function setPrompt($v){}
        public function setState($v){$this->state=$v;}
        public function createAuthUrl(){return '/__fixture_google?state='.rawurlencode($this->state);}
        public function fetchAccessTokenWithAuthCode($code){return $code==='invalid'?['error'=>'fixture_invalid']:['access_token'=>$code];}
        public function setAccessToken($token){$this->token=$token;}
        public function isAccessTokenExpired(){return false;}
    }
}
namespace Google\Service {
    class Oauth2 {
        public object $userinfo;
        public function __construct($client){$this->userinfo=new class($client){
            public function __construct(private $client){}
            public function get(){
                $scenario=$this->client->token['access_token'];
                $email=$scenario==='new'?'new-google@example.invalid':'checkout-demo-9@example.invalid';
                return ['verifiedEmail'=>true,'email'=>$email,'id'=>'fixture-google-'.$scenario,'name'=>'Google Fixture User'];
            }
        };}
    }
}
