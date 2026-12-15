<?php
// New synthetic local database only. Does not load config.php or app bootstrap.
if(PHP_SAPI!=='cli'||getenv('VYNX_AUTH_ENTRY_SQL')!=='1')throw new RuntimeException('Synthetic SQL opt-in required');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$name='vynx_auth_entry_test_'.bin2hex(random_bytes(8));$m=new mysqli('localhost','root','');
$m->query('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4');$m->select_db($name);
$m->query('CREATE TABLE users(id INT PRIMARY KEY AUTO_INCREMENT,level VARCHAR(20),banned INT DEFAULT 0,email VARCHAR(255),ref_id INT DEFAULT 0) ENGINE=InnoDB');
$m->query("INSERT INTO users(id,level,banned,email) VALUES(10,'user',0,'ref@example.invalid')");
define('username','root');define('password','');define('database',$name);define('DOMAIN','https://vynxcloud.me');
$root=dirname(__DIR__);require $root.'/backend/services/db.php';require $root.'/backend/services/legal.php';require $root.'/backend/services/auth_entry.php';
$db=new DB();$checks=0;
function pass($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$before=vynx_auth_policy_snapshot($db);pass(count($before)===2,'actual current policy projection');
$ref=vynx_auth_referrer($db,'10');pass($ref===10,'actual bound ref query');
$new=$db->transaction(static function($db)use($ref,$before){if(vynx_auth_policy_snapshot($db)!==$before)throw new RuntimeException('Policy changed');$db->insert_safe('users',['level'=>'user','banned'=>0,'email'=>'new@example.invalid','ref_id'=>$ref]);$id=(int)$db->get_id_insert();if(!legal_record_acceptances($db,$id,['terms','privacy'],'register'))throw new RuntimeException('Consent failed');return $id;});
pass((int)$db->get_row_safe('SELECT ref_id FROM users WHERE id=?',[$new])['ref_id']===10,'new account persists ref');
$rows=$db->get_list_safe('SELECT document_id,context,content_hash FROM legal_acceptances WHERE user_id=?',[$new]);
pass(count($rows)===2,'two actual consent rows');
pass(array_column($rows,'context')===['register','register'],'correct consent context');
$count=(int)$m->query('SELECT COUNT(*) n FROM users')->fetch_assoc()['n'];
try{$db->transaction(static function($db){$db->insert_safe('users',['level'=>'user','banned'=>0,'email'=>'rollback@example.invalid','ref_id'=>10]);$id=(int)$db->get_id_insert();legal_record_acceptances($db,$id,['terms','privacy'],'register');throw new RuntimeException('Synthetic failure');});}catch(RuntimeException $e){}
pass((int)$m->query('SELECT COUNT(*) n FROM users')->fetch_assoc()['n']===$count,'user rollback');
pass((int)$m->query('SELECT COUNT(*) n FROM legal_acceptances')->fetch_assoc()['n']===2,'acceptance rollback');
$db->update_safe('users',['banned'=>1],'id=?',[10]);pass(vynx_auth_referrer($db,10)===0,'banned ref rejected');
pass(legal_record_acceptances($db,$new,['terms','privacy'],'account_consent'),'existing account consent');
pass((int)$m->query('SELECT COUNT(*) n FROM legal_acceptances')->fetch_assoc()['n']===2,'existing consent deduplicated');
echo json_encode(['status'=>'PASS','checks'=>$checks,'database'=>$name,'syntheticOnly'=>true,'productionQueries'=>0,'networkCalls'=>0,'retainedForInspection'=>true]).PHP_EOL;
