<?php
declare(strict_types=1);

function vynx_monitor_state_raw(string $path): string
{
    if(basename($path)!=='state.json'||!is_file($path)||is_link($path)||is_link(dirname($path))
        ||str_replace('\\','/',(string)realpath($path))!==str_replace('\\','/',$path)
        ||(lstat($path)['nlink']??0)!==1||filesize($path)>4096)throw new DomainException('Owned monitor state required');
    $raw=file_get_contents($path);if(!is_string($raw)||strlen($raw)>4096)throw new RuntimeException('Monitor state read');return $raw;
}

function vynx_monitor_save_state(string $path,string $expected,array $state): string
{
    if(vynx_cpanel_monitor_state($state)===null||!hash_equals($expected,hash('sha256',vynx_monitor_state_raw($path))))throw new DomainException('Concurrent or invalid monitor state');
    $raw=json_encode($state,JSON_THROW_ON_ERROR);$temp=dirname($path).'/state-'.bin2hex(random_bytes(12)).'.new';
    $file=fopen($temp,'x+b');if(!$file)throw new RuntimeException('Monitor state stage');
    try{if(fwrite($file,$raw)!==strlen($raw)||!fflush($file)||!fsync($file))throw new RuntimeException('Monitor state durability');}finally{fclose($file);}
    if(!hash_equals($expected,hash('sha256',vynx_monitor_state_raw($path)))||!rename($temp,$path))throw new RuntimeException('Monitor state atomic compare');
    $after=hash('sha256',$raw);if(!hash_equals($after,hash('sha256',vynx_monitor_state_raw($path))))throw new RuntimeException('Monitor state readback');return $after;
}
