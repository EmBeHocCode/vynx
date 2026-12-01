<?php $privacyValue=($data_user['profile_visibility']??'public')==='private'?'private':'public'; ?>
<form class="profile-privacy-control" data-profile-privacy data-current="<?= $privacyValue ?>" data-endpoint="<?= htmlspecialchars(vynx_url('/model/update/info'),ENT_QUOTES,'UTF-8') ?>" data-token="<?= htmlspecialchars(generate_csrf_token(),ENT_QUOTES,'UTF-8') ?>">
    <label class="profile-privacy-switch"><input type="checkbox" role="switch" aria-label="Hồ sơ công khai" name="public_profile" <?= $privacyValue==='public'?'checked':'' ?>><span data-privacy-label><?= $privacyValue==='public'?'Công khai':'Riêng tư' ?></span></label>
    <p class="profile-privacy-status" data-privacy-status role="status"></p>
</form>
<style data-account-view-style>
.profile-privacy-control{max-width:100%;min-width:0;margin:0}
.profile-privacy-switch{display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;min-height:32px;margin:0}
.profile-privacy-switch input{appearance:none;width:38px;height:22px;flex:none;border:1px solid var(--border);border-radius:12px;background:var(--muted);position:relative;cursor:pointer;transition:background-color 150ms}
.profile-privacy-switch input:before{content:'';position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:var(--foreground);transition:transform 150ms}
.profile-privacy-switch input:checked{background:var(--primary);border-color:var(--primary)}
.profile-privacy-switch input:checked:before{transform:translateX(16px);background:var(--primary-foreground)}
.profile-privacy-switch input:focus-visible{outline:2px solid var(--primary);outline-offset:3px}
.profile-privacy-switch input:disabled{opacity:.65;cursor:wait}
.profile-privacy-status{font-size:12px;font-weight:400;line-height:1.5;min-height:18px;overflow-wrap:anywhere;margin:4px 0 0;color:var(--muted-foreground);max-width:300px}
.profile-privacy-status[data-error=true]{color:var(--destructive)}
@media(prefers-reduced-motion:reduce){.profile-privacy-switch input,.profile-privacy-switch input:before{transition:none}}
</style>
<script data-account-script>
(()=>{
 const root=document.querySelector('[data-profile-privacy]');if(!root||root.dataset.bound)return;root.dataset.bound='1';
 const control=root.querySelector('input'),label=root.querySelector('[data-privacy-label]'),status=root.querySelector('[data-privacy-status]');let active=null;
 const sync=value=>{control.checked=value==='public';label.textContent=value==='public'?'Công khai':'Riêng tư';};
 root.addEventListener('submit',e=>e.preventDefault());
 control.addEventListener('change',async()=>{
  if(active)return;const desired=control.checked?'public':'private';active=new AbortController();const timer=setTimeout(()=>active?.abort(),12000);control.disabled=true;root.setAttribute('aria-busy','true');status.textContent='Đang lưu…';status.dataset.error='false';
  try{
   const response=await fetch(root.dataset.endpoint,{method:'POST',credentials:'same-origin',signal:active.signal,body:new URLSearchParams({action:'changeProfileVisibility',csrf_token:root.dataset.token,profile_visibility:desired,expected_visibility:root.dataset.current})}),result=await response.json();
   if(!response.ok||result.status!=='success'||!['public','private'].includes(result.visibility))throw new Error(result.msg||'Chưa lưu được tùy chọn.');
   root.dataset.current=result.visibility;sync(result.visibility);status.textContent=result.msg;
  }catch(error){sync(root.dataset.current);status.textContent=error.name==='AbortError'?'Chưa xác nhận được thay đổi. Hãy tải lại để kiểm tra.':error.message||'Chưa xác nhận được thay đổi. Hãy tải lại để kiểm tra.';status.dataset.error='true';}
  finally{clearTimeout(timer);active=null;control.disabled=false;root.removeAttribute('aria-busy');}
 });
 window.VynxAccount?.onLeave(()=>active?.abort());
})();
</script>
