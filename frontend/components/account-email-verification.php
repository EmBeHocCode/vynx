<?php $emailIsVerified=vynx_profile_email_verified($data_user); ?>
<style data-account-view-style>[data-email-verification] [hidden],.profile-completion-notice[hidden]{display:none!important}</style>
<section class="mb-4 border-bottom pb-3" data-email-verification data-endpoint="<?= htmlspecialchars(vynx_url('/model/update/info'),ENT_QUOTES,'UTF-8') ?>" data-token="<?= htmlspecialchars(generate_csrf_token(),ENT_QUOTES,'UTF-8') ?>" aria-labelledby="email-verification-title">
    <h2 class="h6" id="email-verification-title">Xác minh email</h2>
    <p class="small" data-verification-message role="status"><?= $emailIsVerified?'Email đã được xác minh.':'Email chưa được xác minh.' ?></p>
    <?php if(!$emailIsVerified): ?>
    <button type="button" class="btn btn-outline-primary btn-sm" data-verification-request><i class="ri-mail-send-line" aria-hidden="true"></i> Gửi mã xác minh</button>
    <form class="mt-3" data-verification-form hidden style="max-width:360px">
        <label class="form-label" for="email-verification-code">Mã xác minh email</label>
        <input class="form-control" id="email-verification-code" name="email_code" type="text" pattern="[0-9]{6}" minlength="6" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required>
        <button class="btn btn-primary btn-sm mt-2" type="submit"><i class="ri-check-line" aria-hidden="true"></i> Xác minh</button>
    </form>
    <?php endif; ?>
</section>
<script data-account-script>
(()=>{
    const root=document.querySelector('[data-email-verification]'),request=root?.querySelector('[data-verification-request]');if(!request||root.dataset.bound)return;root.dataset.bound='1';
    const form=root.querySelector('form'),message=root.querySelector('[data-verification-message]');let challenge='',busy=false;
    const send=async(action,extra={})=>{
        const response=await fetch(root.dataset.endpoint,{method:'POST',credentials:'same-origin',body:new URLSearchParams({action,csrf_token:root.dataset.token,...extra}),signal:AbortSignal.timeout(20000)}),result=await response.json();
        if(!response.ok||result.status!=='success')throw new Error(result.msg||'Chưa xác minh được email.');return result;
    };
    request.addEventListener('click',async()=>{if(busy)return;busy=true;request.disabled=true;try{const result=await send('verifyEmailRequest');message.textContent=result.msg;if(result.challenge_id){challenge=result.challenge_id;form.hidden=false;form.querySelector('input').focus();}}catch(error){message.textContent=error.message;}finally{busy=false;request.disabled=false;}});
    form.addEventListener('submit',async event=>{event.preventDefault();if(busy||!challenge||!form.reportValidity())return;busy=true;form.querySelector('button').disabled=true;try{const result=await send('verifyEmailConfirm',{challenge_id:challenge,email_code:form.elements.email_code.value});message.textContent=result.msg;form.hidden=true;request.hidden=true;
        const summary=document.querySelector('[data-profile-missing-summary]');if(summary){const missing=JSON.parse(summary.dataset.fields);delete missing.email_verification;summary.dataset.fields=JSON.stringify(missing);summary.textContent='Còn thiếu: '+Object.values(missing).join(', ');if(!Object.keys(missing).length)summary.closest('.profile-completion-notice').hidden=true;}
    }catch(error){message.textContent=error.message;}finally{busy=false;form.querySelector('button').disabled=false;}});
})();
</script>
