<?php
// Chỉ thử guard bằng HTTP loopback, không nạp bootstrap, database hay thông tin ngân hàng.
if(PHP_SAPI!=='cli')exit(2);
$root=dirname(__DIR__);$server=null;$pipes=[];$checks=[];
$listener=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
if(!$listener)throw new RuntimeException('Cannot reserve loopback port');
$address=stream_socket_get_name($listener,false);fclose($listener);
$port=(int)substr(strrchr($address,':'),1);
try{
    $server=proc_open([PHP_BINARY,'-S','127.0.0.1:'.$port,__DIR__.'/fixtures/presentation-payments-router.php'],
        [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,null,['bypass_shell'=>true]);
    if(!is_resource($server))throw new RuntimeException('Cannot start loopback fixture');
    fclose($pipes[0]);
    for($i=0;$i<100;$i++){$socket=@stream_socket_client('tcp://127.0.0.1:'.$port,$errno,$error,0.1);if($socket){fclose($socket);break;}usleep(50000);}
    $cases=[
        [false,true,'/api/sepay/webhook',503],
        [false,true,'/api/deposit/status',503],
        [true,true,'/api/sepay/webhook',200],
        [true,true,'/api/deposit/status',200],
        [true,true,'/api/deposit/other',503],
        [true,true,'/api/sepay/other',503],
        [true,true,'/api/deposit/status/extra',503],
        [true,false,'/api/sepay/webhook',503],
        [true,false,'/api/deposit/status',503],
        [true,true,'/model/support-chat',200],
        [true,true,'/model/admin/meow_ai',200],
        [false,true,'/model/support-chat',200],
    ];
    foreach($cases as [$enabled,$public,$path,$expected]){
        $url='http://127.0.0.1:'.$port.$path.'?enabled='.(int)$enabled.'&public='.(int)$public;
        $context=stream_context_create(['http'=>['ignore_errors'=>true,'timeout'=>5]]);
        $body=file_get_contents($url,false,$context);$status=0;
        foreach($http_response_header??[] as $header)if(preg_match('~^HTTP/\S+ (\d+)~',$header,$match))$status=(int)$match[1];
        $ok=$status===$expected&&($expected!==200||$body==='controller-boundary');
        $label='enabled='.(int)$enabled.' public='.(int)$public.' '.$path;
        $checks[]=$ok;echo ($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;
    }
    if(in_array(false,$checks,true))throw new RuntimeException('Payment guard regression');
    echo 'Result: '.count($checks).'/'.count($checks).PHP_EOL;
}finally{
    if(is_resource($server)){proc_terminate($server);foreach(array_slice($pipes,1) as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($server);}
}
