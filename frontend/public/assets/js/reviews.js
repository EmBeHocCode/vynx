/* VYNX-FEATURE: CUSTOMER_REVIEWS | Sao có radio thật để dùng bàn phím; backend vẫn kiểm quyền, số sao và consent. */
(function(){
    'use strict';
    // Thông báo không chiếm cả trang. Pause khi rê chuột hoặc dùng bàn phím để người đọc có đủ thời gian.
    const notice=document.querySelector('[data-review-notice]');
    if(notice){
        let timer;
        function schedule(){clearTimeout(timer);if(!notice.matches(':hover')&&!notice.contains(document.activeElement))timer=setTimeout(()=>{notice.hidden=true;},5000);}
        function show(){notice.hidden=false;schedule();}
        const close=notice.querySelector('[data-review-notice-close]');close.hidden=false;
        close.addEventListener('click',()=>{clearTimeout(timer);notice.hidden=true;document.querySelector('[data-review-unavailable]')?.focus();});
        notice.addEventListener('mouseenter',()=>clearTimeout(timer));notice.addEventListener('mouseleave',schedule);
        notice.addEventListener('focusin',()=>clearTimeout(timer));notice.addEventListener('focusout',()=>setTimeout(schedule,0));
        document.querySelectorAll('[data-review-unavailable]').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();show();}));
        if(!notice.hidden)schedule();
    }
    document.querySelectorAll('[data-review-showcase]').forEach(function(showcase){
        const rail=showcase.querySelector('[data-review-rail]'),track=showcase.querySelector('[data-review-track]');
        if(!rail||!track)return;
        const reduced=matchMedia('(prefers-reduced-motion: reduce)');
        const originals=Array.from(track.children);
        // Một bản sao thị giác cho điểm nối liền mạch, không tạo thêm đánh giá trong DB hay điểm trung bình.
        // Bản sao bỏ ID và thứ tự Tab; người dùng bàn phím luôn thao tác trên nhóm thẻ gốc.
        const copies=originals.map(card=>{const copy=card.cloneNode(true);copy.removeAttribute('id');copy.dataset.reviewCopy='';copy.setAttribute('aria-hidden','true');copy.querySelectorAll('a,button,input,[tabindex]').forEach(el=>el.tabIndex=-1);track.append(copy);return copy;});
        let paused=false,hover=false,focus=false,touch=false,visible=!('IntersectionObserver' in window),distance=0,animation=null,overflowing=false;
        function measure(){
            const gap=parseFloat(getComputedStyle(track).columnGap)||0;
            distance=((originals[0]?.getBoundingClientRect().width||0)+gap)*originals.length;
            const duration=Math.max(1,distance/32*1000);overflowing=distance-gap>rail.clientWidth+2;
            if(animation){animation.effect.setKeyframes([{transform:'translate3d(0,0,0)'},{transform:'translate3d(-'+distance+'px,0,0)'}]);animation.effect.updateTiming({duration});}
            else if(typeof track.animate==='function'){animation=track.animate([{transform:'translate3d(0,0,0)'},{transform:'translate3d(-'+distance+'px,0,0)'}],{duration,iterations:Infinity,easing:'linear'});}
            sync();
        }
        function sync(){
            copies.forEach(copy=>copy.hidden=reduced.matches||!overflowing||!animation);
            if(!animation)return;
            if(reduced.matches||!overflowing)animation.currentTime=0;
            if(!paused&&!reduced.matches&&!hover&&!focus&&!touch&&visible&&!document.hidden&&overflowing)animation.play();else animation.pause();
        }
        showcase.addEventListener('mouseenter',()=>{hover=true;sync();});showcase.addEventListener('mouseleave',()=>{hover=false;sync();});
        showcase.addEventListener('focusin',event=>{
            focus=true;sync();
            // Tab vào hồ sơ: đưa đúng thẻ gốc vào khung nhìn, không có scrollbar và không đổi vị trí giữa pointerdown/click.
            if(rail.contains(event.target)&&event.target.matches(':focus-visible')){
                if(animation)animation.currentTime=0;
                event.target.scrollIntoView({block:'nearest',inline:'nearest'});
            }
        });
        showcase.addEventListener('focusout',()=>setTimeout(()=>{focus=showcase.contains(document.activeElement);if(!focus)rail.scrollLeft=0;sync();},0));
        rail.addEventListener('pointerdown',()=>{touch=true;sync();},{passive:true});
        function release(){touch=false;sync();}
        window.addEventListener('pointerup',release,{passive:true});window.addEventListener('pointercancel',release,{passive:true});
        rail.addEventListener('keydown',event=>{if(event.target===rail&&event.code==='Space'){event.preventDefault();paused=!paused;sync();}});
        document.addEventListener('visibilitychange',sync);
        reduced.addEventListener('change',measure);
        if('IntersectionObserver' in window)new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;sync();},{threshold:0.05}).observe(showcase);
        if('ResizeObserver' in window)new ResizeObserver(measure).observe(rail);else window.addEventListener('resize',measure);
        measure();
    });
    document.querySelectorAll('[data-review-form]').forEach(function(form){
        const radios=Array.from(form.querySelectorAll('[name="rating"]'));
        function paint(){const value=Number(radios.find(r=>r.checked)?.value||0);radios.forEach(function(radio){const icon=radio.nextElementSibling?.querySelector('i');if(icon)icon.className=Number(radio.value)<=value?'ri-star-fill':'ri-star-line';});}
        radios.forEach(radio=>radio.addEventListener('change',paint));paint();
    });
    document.querySelectorAll('[data-review-moderation]').forEach(function(form){
        const action=form.querySelector('[name="action"]'),reason=form.querySelector('[name="reason"]');
        const editor=form.querySelector('[data-review-edit]'),body=editor?.querySelector('textarea');
        function update(){reason.required=action.value!=='approve';if(editor){editor.hidden=action.value!=='edit';body.required=action.value==='edit';}}action.addEventListener('change',update);update();
    });
    document.querySelectorAll('.review-editor,.review-moderation-form,.review-withdraw').forEach(function(form){
        form.addEventListener('submit',function(){const button=form.querySelector('[type="submit"]');if(button){button.disabled=true;button.setAttribute('aria-busy','true');}});
    });
})();
