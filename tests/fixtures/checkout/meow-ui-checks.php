<?php
// Dữ liệu giả chỉ phục vụ thử trên trình duyệt; không dùng database khách hàng hoặc model bên ngoài.
$admin->query("SET time_zone='+07:00'");
$botHash = password_hash('Synthetic-Meow-Account-123!',PASSWORD_BCRYPT);
$stmt=$admin->prepare("INSERT INTO users (id,username,password,name,avatar,level,money,email,token,create_date,time_session) VALUES (10,'meow-ai',?,'Meow-AI','/assets/images/avt.png','ai_bot',0,NULL,NULL,NOW(),?)");
$now=(string)time();$stmt->bind_param('ss',$botHash,$now);$stmt->execute();
$admin->query("INSERT INTO vynx_ai_bot_accounts (bot_key,user_id,created_at) VALUES ('meow-ai',10,NOW())");
$admin->query("INSERT INTO options (`key`, `value`) VALUES ('meow_ai_enabled', '1')");
$previewId=str_repeat('c',32);
$admin->query("INSERT INTO vynx_ai_conversations VALUES ('$previewId',8,'Hội thoại kiểm thử giao diện',0,NOW(),NOW())");
$insert=$admin->prepare("INSERT INTO vynx_ai_messages (conversation_id,speaker,content,status,created_at) VALUES (?, 'assistant', ?, 'sent', NOW())");
$content=str_repeat('Dữ liệu kiểm thử giao diện. ',80);
for ($i=0;$i<80;$i++) {$insert->bind_param('ss',$previewId,$content);$insert->execute();}
for ($i=0;$i<25;$i++) {$cid=bin2hex(random_bytes(16));$admin->query("INSERT INTO vynx_ai_conversations VALUES ('$cid',8,'Hội thoại kiểm thử $i',0,NOW(),NOW())");}
$command=[getenv('VYNX_TEST_NODE')?:'node',$source.'/tests/meow-ai-browser.cjs','--url='.$url,'--id='.$previewId];
if (getenv('VYNX_TEST_PLAYWRIGHT')) $command[]='--module='.getenv('VYNX_TEST_PLAYWRIGHT');
$browser=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,null,['bypass_shell'=>true]);
if (!is_resource($browser)) throw new RuntimeException('Browser fixture cannot start');
fclose($pipes[0]);fixture_check('Playwright chat, danh tính, archive/restore/delete, bot console và responsive',proc_close($browser)===0);
