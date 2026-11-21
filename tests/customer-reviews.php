<?php
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_reviews_'.bin2hex(random_bytes(8));$sql=null;$created=false;$checks=[];
function review_check(string $label,bool $passed):void{global $checks;$checks[$label]=$passed;echo($passed?'PASS: ':'FAIL: ').$label.PHP_EOL;}
function review_rejects(callable $action,int $status):bool{try{$action();return false;}catch(DomainException $e){return $e->getCode()===$status;}}
try{
    $user=getenv('VYNX_TEST_DB_USER')?:'root';$pass=getenv('VYNX_TEST_DB_PASSWORD')?:'';
    $sql=new mysqli('localhost',$user,$pass);$sql->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$sql->select_db($name);$sql->set_charset('utf8mb4');
    foreach(['database/schema.sql','backend/migrations/20261121_customer_reviews.sql','backend/migrations/20261121_review_showcase.sql','backend/migrations/20261121_checkout_review_workflow.sql','backend/migrations/20261121_review_product_links.sql'] as $file){$sql->multi_query(file_get_contents($root.'/'.$file));do{if($r=$sql->store_result())$r->free();}while($sql->more_results()&&$sql->next_result());}
    define('username',$user);define('password',$pass);define('database',$name);
    require $root.'/backend/services/db.php';require $root.'/backend/services/customer_reviews.php';require $root.'/backend/services/functions.php';
    $sql->query("INSERT INTO users(id,username,email,password,level,banned,money) VALUES (1,'review-customer','private-review@example.invalid','protected-test-hash','user',0,123456),(2,'unpaid-customer','','untouched','user',0,765432),(3,'review-admin','','admin-test-hash','admin',0,0),(4,'review-bot','','bot-test-hash','ai_bot',0,0),(5,'second-customer','','untouched','user',0,0)");
    $sql->query("INSERT INTO tbl_invoices(id,user_id,amount,description,status,created_at) VALUES(1,1,200000,'Fixture only','paid',NOW()),(2,2,100000,'Unpaid fixture','unpaid',NOW()),(3,5,50000,'Second fixture','paid',NOW())");
    $db=new DB();$customer=['id'=>1,'level'=>'user','banned'=>0];$admin=['id'=>3,'level'=>'admin','banned'=>0];
    $protected=$sql->query('SELECT id,password,money FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC);$invoices=$sql->query('SELECT * FROM tbl_invoices ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $public=vynx_reviews_public($db);review_check('empty database has no invented ratings or average',$public['available']&&$public['total']===0&&$public['average']===null);
    $input=['rating'=>'5','display_name'=>'Khách trải nghiệm','body'=>'Dịch vụ phù hợp với nhu cầu của tôi và phần quản lý dễ theo dõi.','public_consent'=>'1','revision'=>'0'];
    review_check('unpaid customers cannot submit',review_rejects(fn()=>vynx_reviews_submit($db,['id'=>2,'level'=>'user'], $input),403));
    review_check('admin and AI accounts cannot post customer testimonials',review_rejects(fn()=>vynx_reviews_submit($db,$admin,$input),403)&&review_rejects(fn()=>vynx_reviews_submit($db,['id'=>4,'level'=>'ai_bot'],$input),403));
    review_check('explicit public consent required',review_rejects(fn()=>vynx_reviews_submit($db,$customer,array_replace($input,['public_consent'=>'0'])),400));
    foreach(['0','6','2.5',[],true] as $rating)review_check('invalid rating rejected: '.get_debug_type($rating).'-'.count($checks),review_rejects(fn()=>vynx_reviews_submit($db,$customer,array_replace($input,['rating'=>$rating])),400));
    foreach(['Email private@example.invalid để biết thêm chi tiết.','Liên hệ 0901234567 để tôi gửi thông tin dịch vụ.','Thông tin máy chủ 192.0.2.5 không nên đăng công khai.','Xem thêm https://example.invalid để biết chi tiết.'] as $text)review_check('private/contact text rejected: '.count($checks),review_rejects(fn()=>vynx_reviews_submit($db,$customer,array_replace($input,['body'=>$text])),400));
    $id=vynx_reviews_submit($db,$customer,$input+['user_id'=>2,'status'=>'approved','invoice_id'=>2]);
    $row=$sql->query("SELECT * FROM customer_reviews WHERE id=$id")->fetch_assoc();
    review_check('general submission is owned by authenticated account and has no fabricated product',(int)$row['user_id']===1&&$row['invoice_id']===null&&$row['product_label']===null&&$row['status']==='pending');
    review_check('pending content is never public',vynx_reviews_public($db)['total']===0);
    $again=vynx_reviews_submit($db,$customer,$input);review_check('same request cannot duplicate a rating or audit event',$again===$id&&(int)$sql->query('SELECT COUNT(*) n FROM customer_reviews')->fetch_assoc()['n']===1&&(int)$sql->query('SELECT COUNT(*) n FROM customer_review_events')->fetch_assoc()['n']===1);
    review_check('customers cannot moderate',review_rejects(fn()=>vynx_reviews_moderate($db,$customer,['id'=>$id,'revision'=>1,'action'=>'approve']),403));
    review_check('stale moderator revision cannot publish',review_rejects(fn()=>vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>0,'action'=>'approve']),400));
    vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>1,'action'=>'approve']);$public=vynx_reviews_public($db);
    review_check('approval publishes exact submitted text and rating',$public['total']===1&&$public['average']===5.0&&$public['rows'][0]['body']===$input['body']);
    review_check('public DTO contains no invoice email or moderation fields',array_keys($public['rows'][0])===['id','display_name','rating','body','published_at','product_kind','product_label','edited_by_admin','profile_path','avatar_path','avatar_frame_path']);
    review_check('old consent does not silently publish a profile link',$public['rows'][0]['profile_path']===null);
    $imageRoot=sys_get_temp_dir().'/vynx-review-identity-'.bin2hex(random_bytes(8));$previousDocumentRoot=$_SERVER['DOCUMENT_ROOT']??null;
    mkdir($imageRoot.'/upload/avatars',0700,true);mkdir($imageRoot.'/frontend/public/assets/images/frame',0700,true);
    $avatarOne='/upload/avatars/avatar-1-layer-a1-'.str_repeat('a',32).'.png';$avatarTwo='/upload/avatars/avatar-1-'.str_repeat('b',32).'.png';
    $frame='/frontend/public/assets/images/frame/a1.png';
    try{
        foreach([$avatarOne,$avatarTwo,$frame] as $path)copy($root.'/frontend/public/assets/images/avt.png',$imageRoot.$path);
        $_SERVER['DOCUMENT_ROOT']=$imageRoot;
        $identity=['profile_user_id'=>1,'profile_consent'=>1,'avatar'=>$avatarOne];$firstIdentity=vynx_reviews_public_identity($identity);
        review_check('review avatar and animated frame use the current account configuration',$firstIdentity['avatar_path']===$avatarOne&&$firstIdentity['avatar_frame_path']==='/assets/images/frame/a1.png');
        $secondIdentity=vynx_reviews_public_identity(array_replace($identity,['avatar'=>$avatarTwo]));
        review_check('changing the account avatar removes the old frame without cached review copies',$secondIdentity['avatar_path']===$avatarTwo&&$secondIdentity['avatar_frame_path']==='');
        $privateIdentity=vynx_reviews_public_identity(array_replace($identity,['profile_consent'=>0]));
        review_check('legacy reviews show the current account avatar and frame without enabling a profile link',$privateIdentity['avatar_path']===$avatarOne&&$privateIdentity['avatar_frame_path']==='/assets/images/frame/a1.png'&&$privateIdentity['profile_path']===null);
        $unsafeIdentity=vynx_reviews_public_identity(array_replace($identity,['avatar'=>'https://example.invalid/picture.png']));
        review_check('untrusted external avatar references cannot bypass the account image pipeline',$unsafeIdentity['avatar_path']==='/assets/images/avt.png'&&$unsafeIdentity['avatar_frame_path']==='');
    }finally{
        $_SERVER['DOCUMENT_ROOT']=$previousDocumentRoot;
        foreach([$avatarOne,$avatarTwo,$frame] as $path)if(is_file($imageRoot.$path))unlink($imageRoot.$path);
        foreach(['/upload/avatars','/upload','/frontend/public/assets/images/frame','/frontend/public/assets/images','/frontend/public/assets','/frontend/public','/frontend'] as $directory)rmdir($imageRoot.$directory);
        rmdir($imageRoot);
    }
    review_check('duplicate stale approval rejected',review_rejects(fn()=>vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>1,'action'=>'approve']),409));
    review_check('hide/reject needs an explanation',review_rejects(fn()=>vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>2,'action'=>'hide','reason'=>'']),400));
    $low=array_replace($input,['rating'=>'1','display_name'=>'Góp ý trải nghiệm','body'=>'Tôi cần phần hướng dẫn chi tiết hơn vì thao tác hiện tại còn khó tìm.']);
    $second=vynx_reviews_submit($db,['id'=>5,'level'=>'user'],$low);vynx_reviews_moderate($db,$admin,['id'=>$second,'revision'=>1,'action'=>'approve']);
    review_check('low ratings are included without cherry-picking',vynx_reviews_public($db)['average']===3.0&&vynx_reviews_public($db)['total']===2);
    $sql->query("UPDATE tbl_invoices SET status='cancelled' WHERE id=3");review_check('cancelled invoice removes public eligibility immediately',vynx_reviews_public($db)['total']===1);$sql->query("UPDATE tbl_invoices SET status='paid' WHERE id=3");
    $sql->query('UPDATE users SET banned=1 WHERE id=5');review_check('banned reviewer disappears from public summary',vynx_reviews_public($db)['total']===1);$sql->query('UPDATE users SET banned=0 WHERE id=5');
    review_check('fresh edits are rate limited',review_rejects(fn()=>vynx_reviews_submit($db,$customer,array_replace($input,['body'=>'Tôi cập nhật thêm một trải nghiệm mới để mọi người cùng tham khảo.','revision'=>'2'])),429));
    $sql->query("UPDATE customer_reviews SET updated_at=DATE_SUB(NOW(),INTERVAL 2 MINUTE) WHERE id=$id");
    $edited=array_replace($input,['body'=>'Tôi cập nhật thêm trải nghiệm mới và mong phần hướng dẫn được cải thiện.','revision'=>'2']);
    vynx_reviews_submit($db,$customer,$edited);review_check('editing published text returns to moderation and removes public copy',vynx_reviews_own($db,$customer)['review']['status']==='pending'&&vynx_reviews_public($db)['total']===1);
    review_check('old approval cannot publish an edited revision',review_rejects(fn()=>vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>2,'action'=>'approve']),409));
    vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>3,'action'=>'reject','reason'=>'Cần làm rõ trải nghiệm cụ thể.']);review_check('rejection note is available to its owner',vynx_reviews_own($db,$customer)['review']['moderation_note']==='Cần làm rõ trải nghiệm cụ thể.');
    review_check('another user cannot withdraw by supplying a foreign revision',review_rejects(fn()=>vynx_reviews_withdraw($db,['id'=>2,'level'=>'user'],4),409));
    vynx_reviews_withdraw($db,['id'=>5,'level'=>'user'],2);review_check('owner can remove an approved review and its stars',vynx_reviews_public($db)['total']===0&&vynx_reviews_public($db)['average']===null);
    $sql->query("UPDATE customer_reviews SET updated_at=DATE_SUB(NOW(),INTERVAL 2 MINUTE) WHERE id=$id");
    $unsafe=array_replace($input,['revision'=>'4','display_name'=>'Tên <img src=x>','body'=>'Nội dung <script>alert(1)</script> chỉ được hiển thị như văn bản.']);vynx_reviews_submit($db,$customer,$unsafe);vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>5,'action'=>'approve']);
    $publicReviews=vynx_reviews_public($db);$reviewsPreview=false;ob_start();require $root.'/frontend/components/review-cards.php';$html=ob_get_clean();
    review_check('stored markup cannot execute in public review cards',str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>')&&str_contains($html,'&lt;img'));
    $beforeAudit=(int)$sql->query('SELECT COUNT(*) n FROM customer_review_events')->fetch_assoc()['n'];
    $sql->query("CREATE TRIGGER review_audit_failure BEFORE INSERT ON customer_review_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture audit failure'");
    try{vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>6,'action'=>'hide','reason'=>'Kiểm tra rollback khi ghi lịch sử thất bại.']);$rolled=false;}catch(RuntimeException $e){$rolled=true;}
    review_check('audit failure rolls back publication state',$rolled&&$sql->query("SELECT status FROM customer_reviews WHERE id=$id")->fetch_assoc()['status']==='approved'&&(int)$sql->query('SELECT COUNT(*) n FROM customer_review_events')->fetch_assoc()['n']===$beforeAudit);
    $sql->query('DROP TRIGGER review_audit_failure');
    vynx_reviews_moderate($db,$admin,['id'=>$id,'revision'=>6,'action'=>'hide','reason'=>'Ẩn nội dung theo yêu cầu kiểm thử.']);review_check('moderator can hide without deleting the review or audit',vynx_reviews_public($db)['total']===0&&(int)$sql->query('SELECT COUNT(*) n FROM customer_reviews')->fetch_assoc()['n']===2);
    review_check('invalid admin filter rejected',review_rejects(fn()=>vynx_reviews_admin($db,$admin,'all OR 1=1'),400));
    review_check('no wallet password invoice mutation',$protected===$sql->query('SELECT id,password,money FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC)&&$invoices===$sql->query('SELECT * FROM tbl_invoices ORDER BY id')->fetch_all(MYSQLI_ASSOC));
}catch(Throwable $e){fwrite(STDERR,'Review test failed: '.get_class($e).' at line '.$e->getLine().PHP_EOL);$checks['unexpected exception']=false;}
finally{if($created&&$sql&&preg_match('/^vynx_test_reviews_[a-f0-9]{16}$/D',$name)){$sql->query("DROP DATABASE `$name`");echo 'Đã xóa riêng database kiểm thử đánh giá.'.PHP_EOL;}}
exit(in_array(false,$checks,true)?1:0);
