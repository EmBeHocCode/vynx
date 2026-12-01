<?php
$profileEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$profileWritable=$canEditUser&&!vynx_is_ai_account($user);
$profileFrames=[];
foreach(glob($_SERVER['DOCUMENT_ROOT'].'/frontend/public/assets/images/frame/a*.png')?:[] as $file){$id=pathinfo($file,PATHINFO_FILENAME);if(preg_match('/^a[1-9][0-9]{0,2}$/D',$id))$profileFrames[]=$id;}
usort($profileFrames,static fn($a,$b)=>(int)substr($a,1)<=>(int)substr($b,1));
$profileMissing=vynx_profile_missing_required_fields($user);
?>
<link rel="stylesheet" href="<?= $profileEscape(vynx_url('/assets/css/admin-user-profile.css')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/css/admin-user-profile.css') ?>">
<section class="admin-user-profile" aria-labelledby="admin-profile-title">
    <header class="admin-profile-heading"><div><h2 id="admin-profile-title">Hồ sơ khách hàng</h2><p><?= $profileEscape(trim((string)($user['name']??''))?:'Chưa có họ tên') ?> <span>· #<?= (int)$user['id'] ?></span></p></div><a class="btn btn-outline-secondary btn-sm" href="<?= $profileEscape(vynx_url(vynx_profile_public_url($user['id']))) ?>" target="_blank" rel="noopener"><i class="ri-external-link-line" aria-hidden="true"></i> Hồ sơ công khai</a></header>
    <p class="admin-profile-completion"><?= $profileMissing?'Chưa đủ thông tin mua hàng: '.$profileEscape(implode(', ',array_values($profileMissing))).'.':'Đã có đủ các trường hồ sơ bắt buộc.' ?></p>
    <?php if(!$profileWritable): ?><p class="admin-profile-notice" role="note">Hồ sơ đang ở chế độ chỉ xem.</p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-profile-form">
        <input type="hidden" name="csrf_token" value="<?= $profileEscape(generate_csrf_token()) ?>">
        <input type="hidden" name="profile_revision" value="<?= $profileEscape(vynx_admin_profile_revision($user,$_SESSION['csrf_token'])) ?>">
        <fieldset <?= $profileWritable?'':'disabled' ?>>
            <legend class="visually-hidden">Thông tin hồ sơ thành viên</legend>
            <details open><summary>Thông tin cá nhân và liên hệ</summary><div class="admin-profile-fields">
                <?php foreach(['name'=>['Họ và tên','text',100],'email'=>['Email','email',254],'phone'=>['Số điện thoại','tel',20],'cccd'=>['CCCD','text',12],'address'=>['Địa chỉ liên hệ','text',255],'permanent_address'=>['Địa chỉ thường trú','text',255]] as $field=>$meta): ?>
                <div><label for="admin-profile-<?= $field ?>"><?= $meta[0] ?></label><input id="admin-profile-<?= $field ?>" class="form-control" name="<?= $field ?>" type="<?= $meta[1] ?>" maxlength="<?= $meta[2] ?>" value="<?= $profileEscape($user[$field]??'') ?>" <?= $field==='email'?'required':'' ?> <?= $field==='cccd'?'inputmode="numeric" pattern="[0-9]{12}"':'' ?>></div>
                <?php endforeach; ?>
            </div></details>
            <details><summary>Ảnh đại diện và khung ảnh</summary><div class="admin-profile-appearance">
                <div class="admin-profile-avatar"><img src="<?= $profileEscape(vynx_url(user_avatar_url($user))) ?>" alt="Ảnh đại diện hiện tại" width="96" height="96"><?php if(user_avatar_frame_url($user)!==''): ?><img class="admin-profile-frame" src="<?= $profileEscape(vynx_url(user_avatar_frame_url($user))) ?>" alt="" aria-hidden="true"><?php endif; ?></div>
                <div class="admin-profile-avatar-fields"><label for="admin-profile-avatar">Ảnh mới</label><input type="file" class="form-control" id="admin-profile-avatar" name="profile_avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="admin-avatar-limit"><small id="admin-avatar-limit">JPG, PNG, WebP · Tối đa 1 MB · 64–4096 pixel mỗi chiều</small>
                <label for="admin-profile-frame">Khung ảnh</label><select id="admin-profile-frame" name="avatar_frame" class="form-select"><option value="">Không có khung</option><?php foreach($profileFrames as $frame): ?><option value="<?= $frame ?>" <?= user_avatar_frame_id($user)===$frame?'selected':'' ?>>Khung <?= (int)substr($frame,1) ?></option><?php endforeach; ?></select>
                <label class="admin-profile-check"><input type="checkbox" name="remove_avatar" value="1"> Gỡ ảnh đại diện hiện tại</label></div>
            </div></details>
            <details open><summary>Quyền riêng tư</summary><div class="admin-profile-privacy"><label for="admin-profile-visibility">Hiển thị hồ sơ</label><select id="admin-profile-visibility" name="profile_visibility" class="form-select"><option value="public" <?= ($user['profile_visibility']??'public')==='public'?'selected':'' ?>>Công khai</option><option value="private" <?= ($user['profile_visibility']??'public')==='private'?'selected':'' ?>>Riêng tư</option></select></div></details>
            <?php if($profileWritable): ?><div class="admin-profile-save"><label for="admin-profile-reason">Lý do chỉnh sửa</label><textarea id="admin-profile-reason" class="form-control" name="profile_reason" rows="2" minlength="5" maxlength="300" required></textarea><button type="submit" name="btnSaveProfile" value="1" class="btn btn-primary"><i class="ri-save-line" aria-hidden="true"></i> Lưu hồ sơ</button></div><?php endif; ?>
        </fieldset>
    </form>
</section>
