<?php
declare(strict_types=1);
$root=dirname(__DIR__);$path=$root.'/deploy/releases/20261213-cpanel-monitor/manifest.json';
if(!hash_equals('51c84c2c4f9ac7f6799b488932d66301aee7499afe3c3b6606a54f1c765aaad9',hash_file('sha256',$path)))throw new RuntimeException('Release manifest pin');
$manifest=json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
if(($manifest['release']??null)!=='20261213-cpanel-monitor'||count($manifest['files']??[])!==25||count($manifest['preservedTicketWorkerProductionReferences']??[])!==15)throw new RuntimeException('Release scope');
$superseded=[];
$nextPath=$root.'/deploy/releases/20261213-upcoming-vps/manifest.json';
if(is_file($nextPath)){
    if(!hash_equals('c8091b4f0af9cbef199250867196763669872ac46097305c147b27a6c12c6963',hash_file('sha256',$nextPath)))throw new RuntimeException('Superseding upcoming catalog pin');
    $next=json_decode((string)file_get_contents($nextPath),true,16,JSON_THROW_ON_ERROR);
    if(($next['supersedes']??null)!==['20261213-cpanel-monitor'])throw new RuntimeException('Approved upcoming catalog transition');
    foreach($next['files'] as $entry)$superseded[$entry['path']]=$entry;
}
$seen=[];
foreach($manifest['files'] as $entry){
    $relative=$entry['path']??'';
    if(!is_string($relative)||!preg_match('~^(backend|frontend)/[A-Za-z0-9_./-]+$~D',$relative)||str_contains($relative,'..')||isset($seen[$relative]))throw new RuntimeException('Closed release path');
    $seen[$relative]=true;$file=$root.'/'.$relative;
    $expected=$entry;
    if(isset($superseded[$relative])){
        if($superseded[$relative]['before']!==$entry['sha256'])throw new RuntimeException('Superseding before hash mismatch');
        $expected=$superseded[$relative];
    }
    if(!is_file($file)||filesize($file)!==$expected['bytes']||!hash_equals($expected['sha256'],hash_file('sha256',$file)))throw new RuntimeException('Release source mismatch: '.$relative);
}
foreach($manifest['preservedTicketWorkerProductionReferences'] as $relative=>$pin){
    if(!preg_match('~^backend/services/[A-Za-z0-9_.-]+$~D',$relative)||!hash_equals($pin,hash_file('sha256',$root.'/'.$relative)))throw new RuntimeException('Existing ticket worker dependency changed');
}
echo json_encode(['status'=>'PASS','applicationFiles'=>25,'preservedTicketWorkerReferences'=>15,'databaseQueries'=>0,'networkCalls'=>0,'modelCalls'=>0],JSON_THROW_ON_ERROR).PHP_EOL;
