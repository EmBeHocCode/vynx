/* VYNX-FEATURE: CUSTOMER_REVIEWS | Sao có radio thật để dùng bàn phím; backend vẫn kiểm quyền, số sao và consent. */
(function(){
    'use strict';
    document.querySelectorAll('[data-review-form]').forEach(function(form){
        const radios=Array.from(form.querySelectorAll('[name="rating"]'));
        function paint(){const value=Number(radios.find(r=>r.checked)?.value||0);radios.forEach(function(radio){const icon=radio.nextElementSibling?.querySelector('i');if(icon)icon.className=Number(radio.value)<=value?'ri-star-fill':'ri-star-line';});}
        radios.forEach(radio=>radio.addEventListener('change',paint));paint();
    });
    document.querySelectorAll('[data-review-moderation]').forEach(function(form){
        const action=form.querySelector('[name="action"]'),reason=form.querySelector('[name="reason"]');
        function update(){reason.required=action.value!=='approve';}action.addEventListener('change',update);update();
    });
    document.querySelectorAll('.review-editor,.review-moderation-form,.review-withdraw').forEach(function(form){
        form.addEventListener('submit',function(){const button=form.querySelector('[type="submit"]');if(button){button.disabled=true;button.setAttribute('aria-busy','true');}});
    });
})();
