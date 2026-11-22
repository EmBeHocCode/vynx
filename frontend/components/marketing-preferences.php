<?php
// VYNX-FEATURE: MARKETING_CONSENT | Chỉ render cờ của chính chủ, không đưa khóa hủy đăng ký ra JavaScript.
$marketingPreferences=vynx_marketing_preferences($db,(int)$data_user['id']);
$marketingEnabled=vynx_marketing_eligible($data_user,$marketingPreferences);
?>
<section id="email-preferences" class="mt-4 pt-4 border-top" aria-labelledby="email-preferences-title">
    <h6 id="email-preferences-title" class="fw-bold"><i class="ri-mail-star-line me-2" aria-hidden="true"></i>Ưu đãi qua email</h6>
    <p class="small text-muted">Nhận ưu đãi và mã giảm giá từ Vynx. Không bắt buộc; có thể tắt bất cứ lúc nào.</p>
    <form id="marketingPreferenceForm">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="marketingOptIn" aria-describedby="marketingPreferenceStatus" <?= $marketingEnabled||!empty($marketingPreferences['marketing_requested'])?'checked':'' ?>>
            <label class="form-check-label" for="marketingOptIn">Tôi muốn nhận ưu đãi Vynx</label>
        </div>
        <div id="marketingCodeBox" class="mb-3" hidden>
            <label for="marketingEmailCode" class="form-label small">Mã xác nhận trong email</label>
            <input id="marketingEmailCode" class="form-control modern-input" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 chữ số">
            <button id="marketingResend" class="btn btn-link px-0 mt-2" type="button">Gửi mã mới</button>
        </div>
        <p id="marketingPreferenceStatus" class="small text-muted" role="status"><?= $marketingEnabled?'Đã xác nhận nhận ưu đãi.':'Chưa bật. Cần xác nhận email để bắt đầu nhận ưu đãi.' ?></p>
        <button id="marketingPreferenceSubmit" type="submit" class="btn btn-outline-primary"><i class="ri-mail-check-line me-1" aria-hidden="true"></i><span>Lưu tùy chọn</span></button>
    </form>
</section>
<script data-account-script>
$(function(){
    let enabled=<?= $marketingEnabled?'true':'false' ?>;let challenge='';let busy=false;let resendAt=0;
    const refresh=function(){
        const desired=$('#marketingOptIn').is(':checked');
        $('#marketingOptIn').prop('disabled',busy);
        $('#marketingPreferenceSubmit').prop('disabled',busy).attr('aria-busy',String(busy)).find('span').text(busy?'Đang xử lý…':(!desired?'Lưu tùy chọn':(enabled?'Đã bật nhận ưu đãi':(challenge?'Xác nhận mã':'Gửi mã xác nhận'))));
        const seconds=Math.max(0,Math.ceil((resendAt-Date.now())/1000));
        $('#marketingResend').prop('disabled',busy||seconds>0).text(seconds>0?'Gửi mã mới sau '+seconds+' giây':'Gửi mã mới');
    };
    $('#marketingOptIn').on('change',function(){challenge='';$('#marketingEmailCode').val('');$('#marketingCodeBox').prop('hidden',true);refresh();});
    $('#marketingResend').on('click',function(){if(busy||Date.now()<resendAt)return;challenge='';$('#marketingEmailCode').val('');$('#marketingPreferenceForm').trigger('submit');});
    $('#marketingPreferenceForm').on('submit',function(event){
        event.preventDefault();if(busy)return;
        const desired=$('#marketingOptIn').is(':checked');
        if(desired&&enabled){$('#marketingPreferenceStatus').text('Nhận ưu đãi đang bật.');return;}
        if(desired&&challenge&&!/^[0-9]{6}$/.test($('#marketingEmailCode').val())){$('#marketingPreferenceStatus').text('Vui lòng nhập đủ 6 số.');return;}
        const action=!desired?'marketingDisable':(challenge?'marketingConfirm':'marketingRequest');
        busy=true;refresh();
        $.ajax({url:<?= json_encode(vynx_url('/model/update/info'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,method:'POST',dataType:'json',data:{action:action,csrf_token:csrf_token,challenge_id:challenge,email_code:$('#marketingEmailCode').val()},
            success:function(result){
                $('#marketingPreferenceStatus').text(result.msg||'Chưa thể lưu tùy chọn.');
                if(result.status!=='success')return;
                if(result.challenge_id){
                    if(!$('#marketingOptIn').is(':checked')){challenge='';return;}
                    challenge=result.challenge_id;resendAt=Date.now()+60000;$('#marketingCodeBox').prop('hidden',false);$('#marketingEmailCode').trigger('focus');
                }else{enabled=result.enabled===true;challenge='';$('#marketingCodeBox').prop('hidden',true);$('#marketingEmailCode').val('');}
            },error:function(){$('#marketingPreferenceStatus').text('Không thể kết nối máy chủ. Vui lòng thử lại.');},
            complete:function(){busy=false;refresh();}
        });
    });
    refresh();const timer=setInterval(refresh,1000);window.VynxAccount?.onLeave(()=>clearInterval(timer));
});
</script>
