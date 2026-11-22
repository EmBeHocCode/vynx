<?php
// VYNX-FEATURE: ACCOUNT_SECURITY | Form gọi controller đổi mật khẩu hiện có, không tự sửa DB ở view.
$isBotPassword=vynx_is_ai_account($data_user);
?>
<details class="settings-disclosure" id="account-password" name="account-security">
    <summary><i class="ri-lock-password-line settings-disclosure-icon" aria-hidden="true"></i><span class="settings-disclosure-label"><strong id="account-password-title">Mật khẩu</strong><span>Đổi hoặc khôi phục mật khẩu tài khoản</span></span><i class="ri-arrow-down-s-line settings-disclosure-chevron" aria-hidden="true"></i></summary>
    <div class="settings-disclosure-body">
    <form method="post" id="formChangePassword" class="settings-form">
        <div class="mb-3"><label for="input_old_password" class="form-label">Mật khẩu hiện tại</label><input type="password" id="input_old_password" class="form-control modern-input" autocomplete="current-password" required></div>
        <div class="mb-3"><label for="input_new_password" class="form-label">Mật khẩu mới</label><input type="password" id="input_new_password" class="form-control modern-input" autocomplete="new-password" minlength="<?= $isBotPassword?20:8 ?>" maxlength="128" required><p class="small text-muted mt-2"><?= $isBotPassword?'Mật khẩu bot cần 20–128 byte.':'Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và số.' ?></p></div>
        <div class="mb-3"><label for="input_confirm_password" class="form-label">Xác nhận mật khẩu mới</label><input type="password" id="input_confirm_password" class="form-control modern-input" autocomplete="new-password" required></div>
        <p id="passwordChangeStatus" class="small" role="status"></p>
        <div class="settings-form-actions"><button type="submit" id="btnChangePassword" class="btn btn-primary"><i class="ri-lock-password-line me-1" aria-hidden="true"></i>Đổi mật khẩu</button><a href="<?= htmlspecialchars(vynx_url('/forgot-password'),ENT_QUOTES,'UTF-8') ?>" class="settings-text-link">Quên mật khẩu?</a></div>
    </form>
    </div>
</details>
<script data-account-script>
$(function(){
    $('#formChangePassword').on('submit',function(event){
        event.preventDefault();const button=$('#btnChangePassword');if(button.prop('disabled'))return;
        button.prop('disabled',true).attr('aria-busy','true');$('#passwordChangeStatus').text('Đang xác nhận…');
        $.ajax({url:<?= json_encode(vynx_url('/model/update/password'),JSON_HEX_TAG|JSON_HEX_AMP) ?>,method:'POST',dataType:'json',
            data:{csrf_token:csrf_token,current_password:$('#input_old_password').val(),new_password:$('#input_new_password').val(),confirm_password:$('#input_confirm_password').val()},
            success:function(result){
                $('#passwordChangeStatus').text(result.msg||(result.status==='success'?'Đã đổi mật khẩu. Vui lòng đăng nhập lại.':'Chưa thể đổi mật khẩu.'));
                if(result.status==='success'){
                    $('#formChangePassword input').val('');
                    setTimeout(function(){const path=result.redirect||'/login';location.href=window.vynxUrl?window.vynxUrl(path):path;},1200);
                }
            },
            error:function(){$('#passwordChangeStatus').text('Không thể kết nối máy chủ. Vui lòng thử lại.');},
            complete:function(){button.prop('disabled',false).attr('aria-busy','false');}
        });
    });
});
</script>
