<?php
if(in_array('--enabled',$argv,true))define('VYNX_PRESENTATION_MODE',true);
require dirname(__DIR__).'/backend/services/presentation_environment.php';
$checks=[];
$fixture=json_decode(file_get_contents(dirname(__DIR__).'/database/fixtures/presentation-storefront.json'),true,512,JSON_THROW_ON_ERROR);
$db=new class($fixture['display']){public int $reads=0;function __construct(public array $value){}function site($key){++$this->reads;return json_encode($this->value,JSON_THROW_ON_ERROR);}};
if(!defined('VYNX_PRESENTATION_MODE')){
 $checks['ordinary webshop ignores storefront settings without reading database']=!vynx_presentation_storefront_enabled($db)&&vynx_presentation_label($db,'dashboard_title','Original')==='Original'&&$db->reads===0;
}else{
 $checks['storefront reads its labels from database']=vynx_presentation_label($db,'dashboard_title','fallback')==='Tổng quan kinh doanh';
 vynx_presentation_label($db,'customers','fallback');$checks['repeated labels do not create repeated option queries']=$db->reads===1;
 $checks['missing label retains original safe copy']=vynx_presentation_label($db,'unknown','fallback')==='fallback';
 $malicious=new class{function site($key){return '{"mode":"storefront","labels":{"title":"<script>bad</script>"}}';}};
 $checks['database labels cannot introduce HTML']=vynx_presentation_label($malicious,'title','safe')==='safe';
 $invalid=new class{function site($key){return '{not json';}};$checks['malformed config cannot enable storefront']=!vynx_presentation_storefront_enabled($invalid);
}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
