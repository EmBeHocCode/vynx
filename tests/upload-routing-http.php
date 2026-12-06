<?php
// Execute only a pinned router against new synthetic files; never boot the app.
if (PHP_SAPI!=='cli') exit(2);
$router=$argv[1]??'';
$expected='b5245665aad07b7dea9f5fd3dd3b7d51483b068d07d5e6c7c7aef68f1da867eb';
if (!is_file($router) || hash_file('sha256',$router)!==$expected) throw new RuntimeException('Reviewed router hash required');
$root=sys_get_temp_dir().'/vynx-upload-routing-'.bin2hex(random_bytes(8));
if (!mkdir($root,0700) || !mkdir($root.'/scripts',0700) || !mkdir($root.'/upload',0700) || !mkdir($root.'/upload/avatars',0700)) {
    throw new RuntimeException('Cannot create fresh routing fixture');
}
copy($router,$root.'/scripts/windows-php-router.php');
file_put_contents($root.'/error-404.html','Synthetic not found');
$payload='<?php file_put_contents(__DIR__."/executed.flag","unsafe"); header("X-Synthetic-Executed: yes"); ?>';
file_put_contents($root.'/upload/avatars/probe.php',$payload);
file_put_contents($root.'/.env','SYNTHETIC_NOT_A_CREDENTIAL');
file_put_contents($root.'/config.php',$payload);
$image=imagecreatetruecolor(64,64);ob_start();imagepng($image);$png=ob_get_clean();imagedestroy($image);
file_put_contents($root.'/upload/avatars/safe.png',$png.$payload);
$socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$message);
if (!$socket) throw new RuntimeException('No fixture loopback port');
$address=stream_socket_get_name($socket,false);fclose($socket);
$server=null;$client=curl_init();$checks=[];
try {
    $server=proc_open([PHP_BINARY,'-d','memory_limit=32M','-S',$address,'-t',$root,$root.'/scripts/windows-php-router.php'],
        [0=>['pipe','r'],1=>['file',$root.'/stdout.log','w'],2=>['file',$root.'/stderr.log','w']],$pipes,$root);
    if (!is_resource($server)) throw new RuntimeException('Cannot start routing fixture');
    fclose($pipes[0]);
    $ready=false;
    for($i=0;$i<40;$i++) {
        $connection=@stream_socket_client('tcp://'.$address,$errno,$message,0.1);
        if($connection){fclose($connection);$ready=true;break;}
        usleep(50000);
    }
    if(!$ready) throw new RuntimeException('Router not ready');
    foreach([
        '/upload/avatars/probe.php'=>404,
        '/upload/avatars/probe%2ephp'=>404,
        '/upload/avatars/probe.php/anything'=>404,
        '/upload/avatars/probe.php?download=1'=>404,
        '/config.php'=>404,
        '/.env'=>403,
        '/%2eenv'=>403,
        '/backend/bootstrap/init.php'=>403,
        '/%62ackend/bootstrap/init.php'=>403,
        '/upload/avatars/../probe.php'=>403,
        '/upload/avatars/safe.png'=>200,
    ] as $path=>$status) {
        $headers=[];
        curl_setopt_array($client,[CURLOPT_URL=>'http://'.$address.$path,CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>3,CURLOPT_PATH_AS_IS=>true,
            CURLOPT_HEADERFUNCTION=>static function($ch,$line)use(&$headers){$headers[]=trim($line);return strlen($line);}]);
        $body=curl_exec($client);
        $passed=is_string($body) && curl_getinfo($client,CURLINFO_HTTP_CODE)===$status
            && !in_array('X-Synthetic-Executed: yes',$headers,true)
            && !str_contains($body,'SYNTHETIC_NOT_A_CREDENTIAL')
            && !is_file($root.'/upload/avatars/executed.flag') && !is_file($root.'/executed.flag');
        if($path==='/upload/avatars/safe.png') {
            $passed=$passed && $body===$png.$payload && str_starts_with((string)curl_getinfo($client,CURLINFO_CONTENT_TYPE),'image/png');
        }
        $checks[]=$passed;
        echo ($passed?'PASS: ':'FAIL: ').'Pinned current router '.$path.PHP_EOL;
    }
} finally {
    curl_close($client);
    if(is_resource($server)){proc_terminate($server);proc_close($server);}
    // Retain this small synthetic directory for evidence, never remove app paths.
}
echo json_encode(['status'=>in_array(false,$checks,true)?'FAIL':'PASS','checks'=>count($checks),
    'routerSha256'=>$expected,'appBootstrapCalls'=>0,'databaseQueries'=>0,'modelCalls'=>0,'fixture'=>$root]),PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
