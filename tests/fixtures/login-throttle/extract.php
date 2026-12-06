<?php
function fixture_extract_functions(string $path,array $names):void
{
    $tokens=token_get_all((string)file_get_contents($path));
    foreach($names as$name){
        $found=false;
        for($i=0;$i<count($tokens);$i++){
            if(!is_array($tokens[$i])||$tokens[$i][0]!==T_FUNCTION)continue;
            $j=$i+1;while(isset($tokens[$j])&&is_array($tokens[$j])&&$tokens[$j][0]===T_WHITESPACE)++$j;
            if(!isset($tokens[$j])||!is_array($tokens[$j])||$tokens[$j][0]!==T_STRING||$tokens[$j][1]!==$name)continue;
            $code='';$depth=0;$body=false;
            for(;$i<count($tokens);$i++){
                $t=$tokens[$i];$code.=is_array($t)?$t[1]:$t;
                if($t==='{'){$body=true;++$depth;}
                if($t==='}'&&--$depth===0&&$body){$found=true;break;}
            }
            if($found){eval($code);break;}
        }
        if(!$found)throw new RuntimeException('Pinned declaration absent: '.$name);
    }
}
