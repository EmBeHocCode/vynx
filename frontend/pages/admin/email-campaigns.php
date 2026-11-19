<?php
/* VYNX-FEATURE: MARKETING_CAMPAIGNS | Bản nháp, xem trước, xác nhận số khách rồi mới xếp hàng gửi. */
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(!vynx_admin_can($data_user,'marketing.write')){http_response_code(403);exit('Bạn không có quyền quản lý email ưu đãi.');}
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$statusLabel=static fn($status)=>['draft'=>'Bản nháp','queued'=>'Đã xếp lịch','cancelled'=>'Đã dừng'][$status] ?? 'Chưa xác định';
$error='';$id=filter_var($_GET['id'] ?? 0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]) ?: 0;
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        $csrf=$_POST['csrf_token'] ?? null;$expected=$_SESSION['csrf_token'] ?? null;
        if(!is_string($csrf)||!is_string($expected)||$expected===''||!hash_equals($expected,$csrf))throw new DomainException('Phiên xác thực không hợp lệ.');
        $action=$_POST['action'] ?? '';
        if($action==='create')$id=vynx_marketing_create($db,$data_user,$_POST);
        elseif($action==='queue'){
            $proof=$_SESSION['marketing_confirmation'][$id] ?? [];
            if(($_POST['confirm_send'] ?? '')!=='1'||!is_string($_POST['confirmation'] ?? null)||empty($proof['nonce'])||!hash_equals($proof['nonce'],$_POST['confirmation'])||(int)$proof['created_at']<time()-600)throw new DomainException('Hãy xem trước và xác nhận người nhận trước khi gửi.');
            vynx_marketing_queue($db,$data_user,$id,(int)$proof['count']);unset($_SESSION['marketing_confirmation'][$id]);
        }elseif($action==='cancel'){
            $db->transaction(static function($db)use($id,$data_user):void{
                $actor=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$data_user['id']]);
                if(!$actor||!vynx_admin_can($actor,'marketing.write'))throw new DomainException('Không còn quyền quản lý chiến dịch.');
                $db->get_row_safe('SELECT id FROM customer_mail_campaigns WHERE id=? FOR UPDATE',[$id]);
                $db->update_safe('customer_mail_campaigns',['status'=>'cancelled'],'id=? AND status IN (?,?)',[$id,'draft','queued']);
                $db->query_safe("UPDATE customer_mail_events SET status='skipped' WHERE campaign_id=? AND status='pending'",[$id]);
            });
        }else throw new InvalidArgumentException('Thao tác không hợp lệ.');
        header('Location: '.vynx_url('/cpanel/email-campaigns?id='.$id),true,303);exit;
    }catch(InvalidArgumentException|DomainException $exception){$error=$exception->getMessage();}
    catch(Throwable $exception){error_log('Marketing campaign action unavailable: '.get_class($exception));$error='Chưa thể lưu chiến dịch. Vui lòng thử lại.';}
}
$ready=vynx_marketing_ready($db);
$campaign=$ready&&$id?$db->get_row_safe('SELECT * FROM customer_mail_campaigns WHERE id=?',[$id]):null;
$recipients=$campaign?vynx_marketing_recipients($db,$campaign):[];
$eligible=$ready?vynx_marketing_recipients($db,['audience'=>'all']):[];
$coupons=$ready?$db->get_list_safe('SELECT id,code,discount FROM tbl_coupons WHERE used<amount AND discount>0 AND discount<100 ORDER BY id DESC LIMIT 100'):[];
$campaigns=$ready?$db->get_list_safe("SELECT c.*,SUM(e.status='sent') AS sent,SUM(e.status='pending') AS pending,SUM(e.status='failed') AS failed,SUM(e.status='skipped') AS skipped FROM customer_mail_campaigns c LEFT JOIN customer_mail_events e ON e.campaign_id=c.id GROUP BY c.id ORDER BY c.id DESC LIMIT 20"):[];
$preview='';
if($campaign){
    try{$preview=vynx_render_account_email(vynx_account_email_brand(),$campaign['heading'],vynx_marketing_body($db,$campaign),'',true);}
    catch(DomainException $exception){$error=$exception->getMessage();}
    $_SESSION['marketing_confirmation'][$id]=['nonce'=>bin2hex(random_bytes(24)),'count'=>count($recipients),'created_at'=>time()];
    if(count($_SESSION['marketing_confirmation'])>20)$_SESSION['marketing_confirmation']=array_slice($_SESSION['marketing_confirmation'],-20,null,true);
}
$title='Email ưu đãi - VynxCloud';
require $root.'/frontend/layouts/admin/header.php';require $root.'/frontend/layouts/admin/sidebar.php';
?>
<main id="main-container"><div class="content" style="max-width:1400px">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h3 mb-0">Email ưu đãi</h1>
        <span class="text-muted"><?= count($eligible)>500?'Trên 500':count($eligible) ?> khách đã xác nhận nhận ưu đãi</span>
    </div>
    <?php if($error): ?><div class="alert alert-danger" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <?php if(!$ready): ?><div class="alert alert-warning">Email ưu đãi chưa được kích hoạt trên hệ thống.</div><?php else: ?>
    <div class="campaign-editor">
        <section aria-labelledby="campaign-create-title">
            <h2 class="h5" id="campaign-create-title">Tạo bản nháp</h2>
            <form method="post" id="campaignDraftForm">
                <input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="create">
                <div class="mb-3"><label for="campaignName" class="form-label">Tên chiến dịch</label><input id="campaignName" class="form-control" name="name" maxlength="120" required placeholder="Ưu đãi dịp lễ"></div>
                <div class="mb-3"><label for="campaignSubject" class="form-label">Tiêu đề email</label><input id="campaignSubject" class="form-control" name="subject" maxlength="120" required></div>
                <div class="mb-3"><label for="campaignHeading" class="form-label">Tiêu đề trong thư</label><input id="campaignHeading" class="form-control" name="heading" maxlength="120" required></div>
                <div class="mb-3"><label for="campaignMessage" class="form-label">Nội dung ưu đãi</label><textarea id="campaignMessage" class="form-control" name="message" rows="5" maxlength="10000" required></textarea></div>
                <div class="mb-3"><label for="campaignCoupon" class="form-label">Mã giảm giá</label><select id="campaignCoupon" class="form-select" name="coupon_id"><option value="0">Không kèm mã</option><?php foreach($coupons as $coupon): ?><option value="<?= (int)$coupon['id'] ?>"><?= $escape($coupon['code'].' · '.$coupon['discount'].'%') ?></option><?php endforeach; ?></select></div>
                <fieldset class="mb-3"><legend class="form-label fs-base">Nhóm người nhận</legend>
                    <label class="form-check"><input class="form-check-input" type="radio" name="audience" value="all" checked><span class="form-check-label">Toàn bộ khách đã bật nhận ưu đãi</span></label>
                    <label class="form-check"><input class="form-check-input" type="radio" name="audience" value="selected"><span class="form-check-label">Chọn khách riêng</span></label>
                </fieldset>
                <div class="mb-3" id="campaignSelectedGroup"><label for="campaignSelected" class="form-label">Khách riêng đã xác nhận email</label><select id="campaignSelected" class="form-select" name="selected_users[]" multiple size="6"><?php foreach(array_slice($eligible,0,500) as $owner): ?><option value="<?= (int)$owner['id'] ?>"><?= $escape('#'.$owner['id'].' · '.$owner['username']) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-primary" type="submit"><i class="ri-save-line me-1" aria-hidden="true"></i>Lưu bản nháp và xem trước</button>
            </form>
        </section>
        <section aria-labelledby="campaign-preview-title">
            <h2 class="h5" id="campaign-preview-title">Xem trước<?= $campaign?' · #'.(int)$campaign['id']:'' ?></h2>
            <?php if($campaign): ?>
            <p><?= $escape($campaign['name']) ?> · <?= $escape($statusLabel($campaign['status'])) ?> · <?= count($recipients) ?> người nhận đủ điều kiện</p>
            <?php if(count($recipients)>500): ?><p class="text-danger" role="alert">Nhóm người nhận vượt giới hạn 500 khách mỗi chiến dịch. Hãy tạo bản nháp với nhóm khách riêng.</p><?php endif; ?>
            <iframe title="Xem trước email ưu đãi" sandbox="" referrerpolicy="no-referrer" srcdoc="<?= $escape($preview) ?>" style="width:100%;height:640px;border:1px solid var(--bs-border-color,#d4d4d8);border-radius:6px"></iframe>
            <?php if($campaign['status']==='draft'): ?>
            <form method="post" class="mt-3" id="campaignQueueForm">
                <input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="queue"><input type="hidden" name="confirmation" value="<?= $escape($_SESSION['marketing_confirmation'][$id]['nonce']) ?>">
                <label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="confirm_send" value="1" required><span class="form-check-label">Tôi xác nhận gửi chiến dịch này tới <?= count($recipients) ?> khách đã đồng ý nhận ưu đãi.</span></label>
                <button class="btn btn-primary" type="submit" <?= !$preview||count($recipients)<1||count($recipients)>500?'disabled':'' ?>><i class="ri-mail-send-line me-1" aria-hidden="true"></i>Xác nhận xếp lịch gửi</button>
            </form>
            <?php endif; ?>
            <?php if(in_array($campaign['status'],['draft','queued'],true)): ?><form method="post" class="mt-3"><input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-outline-secondary" type="submit"><i class="ri-stop-circle-line me-1" aria-hidden="true"></i>Dừng phần chưa gửi</button></form><?php endif; ?>
            <?php else: ?><p class="text-muted">Chưa có bản nháp được chọn.</p><?php endif; ?>
        </section>
    </div>
    <section class="mt-5" aria-labelledby="campaign-history-title"><h2 class="h5" id="campaign-history-title">Chiến dịch gần đây</h2>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Chiến dịch</th><th>Trạng thái</th><th>Đã gửi</th><th>Đang chờ</th><th>Lỗi/Bỏ qua</th><th></th></tr></thead><tbody>
        <?php foreach($campaigns as $row): ?><tr><td><?= $escape($row['name']) ?></td><td><?= $escape($statusLabel($row['status'])) ?></td><td><?= (int)$row['sent'] ?></td><td><?= (int)$row['pending'] ?></td><td><?= (int)$row['failed'] ?> / <?= (int)$row['skipped'] ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= $escape(vynx_url('/cpanel/email-campaigns?id='.(int)$row['id'])) ?>" aria-label="Mở chiến dịch <?= (int)$row['id'] ?>" title="Mở chiến dịch"><i class="ri-eye-line" aria-hidden="true"></i></a></td></tr><?php endforeach; ?>
        <?php if(!$campaigns): ?><tr><td colspan="6" class="text-muted">Chưa có chiến dịch ưu đãi.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <?php endif; ?>
</div></main>
<style>.campaign-editor{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:32px}.campaign-editor>*{min-width:0;overflow-wrap:anywhere}@media(max-width:991px){.campaign-editor{grid-template-columns:minmax(0,1fr)}}.campaign-editor input,.campaign-editor select,.campaign-editor textarea{max-width:100%}</style>
<script>
$(function(){
    const updateAudience=function(){
        const selected=$('#campaignDraftForm [name="audience"]:checked').val()==='selected';
        $('#campaignSelectedGroup').prop('hidden',!selected);
        $('#campaignSelected').prop('disabled',!selected).prop('required',selected);
    };
    $('#campaignDraftForm [name="audience"]').on('change',updateAudience);updateAudience();
});
</script>
<?php require $root.'/frontend/layouts/admin/footer.php'; ?>
