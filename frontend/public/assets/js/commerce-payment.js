/* VYNX-FEATURE: PAYMENT_UI | Gửi cùng key khi retry; không reload, không tự đặt paid từ frontend. */
(() => {
    'use strict';
    const root=document.querySelector('[data-payment]'),shell=document.querySelector('[data-commerce]');
    if(!root||!shell)return;
    const form=root.querySelector('form'),result=root.querySelector('[data-payment-result]'),qr=root.querySelector('[data-payment-qr]');
    const refresh=root.querySelector('[data-payment-refresh]');
    const keys=new Map();let busy=false,poll=null,lastStage=null,initialized=false;
    const setText=(selector,text)=>{root.querySelector(selector).textContent=text;};
    const call=async(action,extra={})=>{
        const response=await fetch(shell.dataset.endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({...extra,action,public_id:root.dataset.publicId,csrf_token:shell.dataset.token}),signal:AbortSignal.timeout(15000)});
        const payload=await response.json();if(payload.code==='profile_required'&&!root.querySelector('[data-profile-fix]')){const a=document.createElement('a');a.dataset.profileFix='1';a.className='d-block mt-2';a.textContent='Hoàn thiện hồ sơ';a.href=window.vynxUrl?window.vynxUrl('/customer/profile?complete=1'):'/customer/profile?complete=1';result.after(a);}if(!response.ok||payload.status!=='success')throw new Error(payload.msg||'Chưa kiểm tra được thanh toán.');return payload.data;
    };
    const render=state=>{
        const pending=state.payments.find(p=>p.method==='sepay'&&p.status==='pending'&&p.qr_url);
        const review=state.payments.some(p=>p.status==='review');
        const expired=new Date(state.expires_at.replace(' ','T')+'+07:00').getTime()<=Date.now();
        const paid=state.payment_status==='paid';
        const partial=state.payment_status==='partial';
        const stage=state.preorder?.status||null;
        if(stage==='waiting_stock')keys.clear();
        if(lastStage!==stage&&stage==='ready')form.querySelector('[name=payment_confirm]').checked=false;
        lastStage=stage;
        const preorderState=document.querySelector('[data-preorder-state]');
        if(preorderState&&stage)preorderState.textContent={awaiting_deposit:'Chưa thanh toán cọc',waiting_stock:'Đã nhận cọc, đang chờ có hàng',ready:'Đã có hàng, chờ thanh toán phần còn lại',paid:'Đã thanh toán đủ',refund_requested:'Đã yêu cầu hoàn cọc',refunded:'Đã hoàn cọc'}[stage]||stage;
        if(!pending)keys.delete('sepay');
        const closed=['cancelled','expired'].includes(state.order_status);
        const methods=state.accepting_methods||{wallet:false,sepay:false};
        const choices=[...form.querySelectorAll('[name=payment_method]')];
        choices.forEach(choice=>{choice.disabled=methods[choice.value]!==true;});
        if(!initialized){
            const requested=new URLSearchParams(location.search).get('method');
            const selected=choices.find(choice=>choice.value===requested&&!choice.disabled);
            if(selected)selected.checked=true;
            initialized=true;
        }
        if(!choices.some(choice=>choice.checked&&!choice.disabled)){
            const available=choices.find(choice=>!choice.disabled);if(available)available.checked=true;
        }
        const paused=choices.every(choice=>choice.disabled);
        document.querySelector('[data-order-payment]').textContent=paid?'Đã thanh toán':partial?'Đã thanh toán cọc 50%':review?'Cần đối soát':'Chưa thanh toán';
        const fulfillment={not_started:'Chờ cấp dịch vụ',processing:'Đang cấp dịch vụ',completed:'Đã cấp dịch vụ',review:'Cần hỗ trợ / đối soát',refunded:'Đã hoàn tiền'}[state.fulfillment_status]||'Chưa xác định';
        document.querySelector('[data-order-fulfillment]')?.replaceChildren(document.createTextNode(fulfillment));
        result.textContent=paid?'Thanh toán thành công. '+fulfillment+'. Không thanh toán lại.':review?'Giao dịch cần đối soát. Vui lòng liên hệ hỗ trợ, không chuyển thêm tiền.':partial&&state.preorder?.status==='waiting_stock'?'Đã nhận cọc 50%. Shop sẽ gửi email khi có hàng; bạn cũng có thể xem trạng thái tại đây.':partial&&state.can_pay?'Shop đã báo có hàng. Thanh toán phần còn lại để xử lý cấp dịch vụ.':closed||expired?'Đơn đã hủy hoặc hết hạn. Không chuyển tiền theo mã cũ.':pending?'Đang chờ ngân hàng xác nhận.':'Chọn phương thức để thanh toán đơn.';
        root.querySelector('[data-payment-due]').textContent=new Intl.NumberFormat('vi-VN').format(state.due_amount??state.total)+' đ';
        if(paused&&!paid&&!review&&!closed&&!expired)result.textContent=pending?'Mã QR đã tạo vẫn đang chờ xác nhận. Hệ thống chỉ tạm ngưng thanh toán mới; nếu đã chuyển tiền, không chuyển lại.':'Tạm ngưng tạo thanh toán mới. Nếu đã chuyển tiền, kiểm tra trạng thái hoặc liên hệ hỗ trợ; không chuyển thêm.';
        if(pending&&partial&&!paid&&!review&&!closed&&!expired&&!paused)result.textContent='Đang chờ ngân hàng xác nhận phần thanh toán còn lại. Nếu đã chuyển, không thanh toán thêm.';
        // Khi đã có QR, chỉ theo dõi giao dịch đó; không gợi ý trả ví lần nữa.
        form.hidden=!!pending||paid||review||expired||closed||state.can_pay===false||paused;
        root.dataset.paymentView=paid?'paid':review?'review':closed||expired?'closed':pending?'qr':form.hidden?'waiting':'choose';
        qr.hidden=!pending||paid||review||expired||closed;
        if(!qr.hidden){root.querySelector('[data-qr-image]').src=pending.qr_url;setText('[data-qr-reference]',pending.reference);setText('[data-qr-bank]',pending.bank_gateway+' · '+pending.bank_account);setText('[data-qr-amount]',new Intl.NumberFormat('vi-VN').format(pending.amount)+' đ');setText('[data-qr-expiry]','Mã QR có hiệu lực đến '+pending.expires_at);}
        clearTimeout(poll);if((pending&&!paid&&!review&&!expired&&!closed)||(paid&&['not_started','processing'].includes(state.fulfillment_status))||(partial&&!closed))poll=setTimeout(()=>update(),partial?15000:5000);
    };
    const update=async()=>{
        if(busy||document.hidden){clearTimeout(poll);return;}busy=true;refresh.disabled=true;
        root.setAttribute('aria-busy','true');
        try{render(await call('payment_status'));}catch(error){form.hidden=true;result.textContent='Chưa kiểm tra được trạng thái. Bấm kiểm tra lại; đừng thanh toán lại khi chưa rõ kết quả.';clearTimeout(poll);}
        finally{busy=false;refresh.disabled=false;root.removeAttribute('aria-busy');}
    };
    form.addEventListener('submit',async event=>{
        event.preventDefault();if(busy||form.hidden||!form.reportValidity())return;
        const method=new FormData(form).get('payment_method');
        if(!keys.has(method))keys.set(method,crypto.randomUUID());
        busy=true;refresh.disabled=true;form.querySelector('button').disabled=true;clearTimeout(poll);
        root.setAttribute('aria-busy','true');
        result.textContent='Đang xử lý yêu cầu thanh toán…';
        try{const state=await call(method==='wallet'?'pay_wallet':'pay_qr',{payment_key:keys.get(method)});render(state);if(method==='sepay'&&state.payments.some(p=>p.status==='expired'))keys.delete(method);}
        catch(error){form.hidden=true;result.textContent=(error.name==='TimeoutError'?'Chưa nhận được kết quả.':error.message)+' Kiểm tra trạng thái trước khi thanh toán lại.';}
        finally{busy=false;refresh.disabled=false;form.querySelector('button').disabled=false;root.removeAttribute('aria-busy');}
    });
    refresh.addEventListener('click',update);
    root.querySelector('[data-copy-reference]')?.addEventListener('click',async()=>{
        const reference=root.querySelector('[data-qr-reference]').textContent;
        try{await navigator.clipboard.writeText(reference);result.textContent='Đã sao chép nội dung chuyển khoản. Trang vẫn đang chờ ngân hàng xác nhận.';}
        catch(error){result.textContent='Chưa sao chép được. Bạn có thể chọn và sao chép nội dung bên dưới.';}
    });
    const visibility=()=>{if(document.hidden)clearTimeout(poll);else update();};
    const stop=()=>clearTimeout(poll);
    document.addEventListener('visibilitychange',visibility);
    window.addEventListener('pagehide',stop,{once:true});
    window.VynxAccount?.onLeave(()=>{clearTimeout(poll);document.removeEventListener('visibilitychange',visibility);window.removeEventListener('pagehide',stop);});
    update();
})();
