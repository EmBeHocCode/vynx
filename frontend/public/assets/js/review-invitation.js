(function(){
    'use strict';const dialog=document.querySelector('[data-review-invitation]');if(!dialog||typeof dialog.showModal!=='function')return;
    if(document.querySelector('dialog[open],.modal.show,[data-console-policy-gate]:not([hidden])'))return;
    const form=dialog.querySelector('form'),button=form.querySelector('button'),error=form.querySelector('[data-review-invitation-error]');let busy=false;
    async function skip(event){
        event.preventDefault();if(busy)return;busy=true;button.disabled=true;error.hidden=true;
        try{const response=await fetch(form.getAttribute('action'),{method:'POST',credentials:'same-origin',body:new FormData(form),headers:{Accept:'application/json'}});const result=await response.json().catch(()=>({status:'error',msg:'Chưa thể lưu lựa chọn. Vui lòng tải lại trang.'}));if(!response.ok||result.status!=='success')throw new Error(result.msg||'Chưa thể lưu lựa chọn.');dialog.close();dialog.remove();}
        catch(failure){error.textContent=failure.message;error.hidden=false;}finally{busy=false;button.disabled=false;}
    }
    form.addEventListener('submit',skip);dialog.addEventListener('cancel',skip);dialog.showModal();
})();
