/* VYNX-FEATURE: DIRECT_PURCHASE | Báo giá server -> Order -> Payment; không tự trừ ví hoặc đặt paid. */
(() => {
    'use strict';
    const root=document.querySelector('[data-commerce-product]');
    if(!root)return;
    const notice=root.querySelector('[data-commerce-notice]');
    const preorder=document.querySelector('[data-preorder-dialog]');
    const purchase=document.querySelector('[data-purchase-dialog]');
    const money=n=>new Intl.NumberFormat('vi-VN').format(n)+' đ';
    const value=id=>document.getElementById(id)?.value||'';
    const isVps=root.dataset.kind==='vps';
    const couponInput=document.getElementById(isVps?'vpsCoupon':'coupon');
    const couponMessage=document.getElementById(isVps?'vpsCouponStatus':'couponMsg');
    const apply=document.querySelector('[data-commerce-apply]');
    const couponCode=()=>couponInput?.value.trim()||'';
    const orderUrl=id=>root.dataset.orders+'/'+encodeURIComponent(id);
    let pending=null,direct=null,busy=false,recoveryStorageKey=null;
    const post=async(action,values={})=>{
        const response=await fetch(root.dataset.endpoint,{method:'POST',credentials:'same-origin',signal:AbortSignal.timeout(20000),body:new URLSearchParams({...values,action,csrf_token:root.dataset.token})});
        const data=await response.json();
        if(data.code==='profile_required')for(const target of [notice,purchase.querySelector('[data-purchase-error]'),preorder.querySelector('[data-preorder-error]')]){let link=target.parentElement.querySelector('[data-profile-fix]');if(!link){link=document.createElement('a');link.dataset.profileFix='1';link.textContent='Hoàn thiện hồ sơ';link.className='d-block mt-2';link.href=window.vynxUrl?window.vynxUrl('/customer/profile?complete=1'):'/customer/profile?complete=1';target.after(link);}link.hidden=false;}
        if(!response.ok||data.status!=='success')throw new Error(data.msg||'Chưa xác nhận được kết quả. Vui lòng kiểm tra đơn hàng.');
        return data.data;
    };
    const setBusy=state=>{
        if(apply)apply.disabled=state;
        busy=state;root.querySelectorAll('button').forEach(b=>{if(b.dataset.originalDisabled===undefined)b.dataset.originalDisabled=String(b.disabled);b.disabled=state||b.dataset.originalDisabled==='true';});
        for(const dialog of [purchase,preorder]){
            dialog.setAttribute('aria-busy',String(state));
            dialog.querySelectorAll('button,input').forEach(el=>{
                if(el.dataset.originalDisabled===undefined)el.dataset.originalDisabled=String(el.disabled);
                el.disabled=state||el.dataset.originalDisabled==='true';
            });
        }
    };
    const itemInput=()=>{
        if(root.dataset.kind==='vps'&&value('password'))throw new Error('Hãy để trống mật khẩu VPS; thông tin truy cập được xử lý khi cấp dịch vụ.');
        const item={product_kind:root.dataset.kind,product_id:root.dataset.id,months:typeof selectedMonths!=='undefined'?selectedMonths:1,quantity:root.querySelector('[data-purchase-quantity]')?.value||1};
        if(couponCode())item.coupon=couponCode();
        if(item.product_kind==='hosting')item.domain=value('domain');
        else Object.assign(item,{os_id:value('os_id'),cpu:value('cpu')||0,ram:value('ram')||0,disk:value('disk')||0,server_name:value('server_name')});
        return item;
    };
    // Giữ mã ý định qua lỗi mạng/reload trong chính tab và tài khoản này. Không lưu mật khẩu hoặc giá.
    // Keep the same recovery key when a code is removed after a lost response.
    const storageKeyFor=({coupon,...item})=>'vynx.purchase.'+root.dataset.owner+'.'+JSON.stringify(item);
    const intentKey=item=>{
        const storageKey=storageKeyFor(item);
        try{let key=sessionStorage.getItem(storageKey);if(!key){key=crypto.randomUUID();sessionStorage.setItem(storageKey,key);}return key;}
        catch{throw new Error('Trình duyệt cần cho phép lưu phiên để thanh toán an toàn. Chưa tạo đơn hoặc thu tiền.');}
    };
    const resetDiscount=()=>{
        if(!apply)return;
        if(isVps){resetVpsCoupon();totalPayment();}
        else{couponMessage.textContent='';updateSummary();}
        notice.hidden=true;
    };
    const renderDiscount=(item,quote,dialog)=>{
        if(JSON.stringify(item)!==JSON.stringify(itemInput()))throw new Error('Cấu hình đã thay đổi. Vui lòng kiểm tra lại giá.');
        const coupon=(quote.snapshot||quote.items[0]).coupon;
        if(Boolean(item.coupon)!==Boolean(coupon)||coupon&&(coupon.total!==quote.total||coupon.subtotal-coupon.discount!==quote.total)){
            throw new Error('Chưa xác nhận được giá sau giảm. Chưa tạo đơn.');
        }
        let line=dialog.querySelector('[data-coupon-summary]');
        if(line)line.hidden=true;
        if(!coupon)return;
        if(!line){
            line=document.createElement('p');line.dataset.couponSummary='';line.style.overflowWrap='anywhere';
            dialog.querySelector('dl').before(line);
        }
        line.textContent='Giá trước giảm: '+money(coupon.subtotal)+' · Mã '+coupon.code+': −'+money(coupon.discount);
        line.hidden=false;
        if(couponMessage)couponMessage.textContent='Đã áp dụng '+coupon.code+' · Giảm '+money(coupon.discount);
        if(isVps){appliedVpsCoupon=coupon;totalPayment();}
        else document.getElementById('summarySubtotal').textContent=new Intl.NumberFormat('vi-VN').format(quote.total);
    };
    const open=async (mode,preview=false)=>{
        if(busy)return;notice.hidden=true;root.querySelector('[data-purchase-recovery]').hidden=true;setBusy(true);
        try{
            resetDiscount();
            const item=itemInput();
            if(preview&&!item.coupon)throw new Error('Vui lòng nhập mã giảm giá.');
            if(mode==='preorder'){
                const quote=await post('preorder_quote',item);
                renderDiscount(item,quote,preorder);
                if(preview)return;
                pending={item,quote,key:intentKey({...item,purpose:'preorder'})};
                for(const [field,text] of Object.entries({product:quote.snapshot.name,total:money(quote.total),deposit:money(quote.deposit),balance:money(quote.balance),eta:quote.eta}))preorder.querySelector('[data-preorder-'+field+']').textContent=text;
                preorder.querySelector('[data-preorder-consent]').checked=false;preorder.querySelector('[data-preorder-error]').textContent='';preorder.showModal();
            }else{
                const key=intentKey(item),quote=await post('purchase_quote',{...item,request_key:key});
                if(quote.order){
                    notice.textContent='Bạn đã có đơn cho yêu cầu này. Kiểm tra đơn cũ để tránh thanh toán lặp.';notice.hidden=false;
                    const recovery=root.querySelector('[data-purchase-recovery]');recovery.hidden=false;recovery.querySelector('a').href=orderUrl(quote.order.public_id);
                    recovery.querySelector('[data-new-purchase]').hidden=!(quote.order.payment_status==='paid'||['cancelled','expired'].includes(quote.order.order_status));
                    recoveryStorageKey=storageKeyFor(item);return;
                }
                renderDiscount(item,quote,purchase);
                if(preview)return;
                direct={item,key,quote,order:null};
                purchase.querySelector('[data-purchase-product]').textContent=quote.items[0].name;
                purchase.querySelector('[data-purchase-cycle]').textContent=item.months+' tháng · '+item.quantity+' dịch vụ';
                purchase.querySelector('[data-purchase-total]').textContent=money(quote.total);
                purchase.querySelector('[data-purchase-availability]').textContent=quote.available?'Đơn được tạo trước khi thu tiền. Chỉ cấp dịch vụ sau khi thanh toán hợp lệ.':quote.items[0].reason;
                purchase.querySelector('[data-purchase-consent]').checked=false;purchase.querySelector('[data-purchase-consent]').required=true;
                purchase.querySelector('[data-purchase-error]').textContent='';purchase.querySelector('[data-purchase-order]').hidden=true;
                purchase.querySelector('[data-purchase-submit]').textContent='Xác nhận thanh toán';purchase.showModal();
            }
        }catch(error){
            notice.textContent=error.message;notice.hidden=false;
            if(preview&&couponMessage)couponMessage.textContent=error.message;
        }
        finally{setBusy(false);}
    };
    apply?.addEventListener('click',()=>open(root.querySelector('[data-commerce-buy]').disabled?'purchase':'preorder',true));
    couponInput?.addEventListener('input',resetDiscount);
    document.getElementById('domain')?.addEventListener('input',resetDiscount);
    root.querySelector('[data-purchase-quantity]')?.addEventListener('input',resetDiscount);
    root.querySelector('[data-commerce-pay]').addEventListener('click',()=>open('purchase'));
    root.querySelector('[data-new-purchase]').addEventListener('click',()=>{if(recoveryStorageKey&&!busy){sessionStorage.removeItem(recoveryStorageKey);open('purchase');}});
    root.querySelector('[data-commerce-buy]').addEventListener('click',()=>open('preorder'));
    for(const [dialog,close] of [[purchase,'[data-purchase-close]'],[preorder,'[data-preorder-close]']]){
        dialog.querySelector(close).addEventListener('click',()=>{if(!busy)dialog.close();});
        dialog.addEventListener('cancel',event=>{if(busy)event.preventDefault();});
    }
    purchase.querySelector('form').addEventListener('submit',async event=>{
        event.preventDefault();if(!direct||busy)return;
        if(direct.order){location.assign(orderUrl(direct.order.public_id));return;}
        const method=purchase.querySelector('[name=purchase_method]:checked:not(:disabled)')?.value;
        if(!method){purchase.querySelector('[data-purchase-error]').textContent='Phương thức thanh toán hiện chưa được mở. Chưa thu tiền.';return;}
        if(!direct.quote.available){purchase.querySelector('[data-purchase-error]').textContent='Chưa thể nhận đơn: '+direct.quote.items[0].reason;return;}
        setBusy(true);
        try{
            const order=await post('purchase_checkout',{request_key:direct.key,quote_hash:direct.quote.hash,accept_policies:'1'});
            direct.order=order;
            const link=purchase.querySelector('[data-purchase-order]');link.href=orderUrl(order.public_id);link.hidden=false;
            await post(method==='wallet'?'pay_wallet':'pay_qr',{public_id:order.public_id,payment_key:direct.key});
            location.assign(orderUrl(order.public_id)+'?method='+method);
        }catch(error){
            purchase.querySelector('[data-purchase-error]').textContent=direct.order?'Đã tạo đơn. '+error.message+' Xem trạng thái đơn trước khi thanh toán lại.':error.message;
            if(direct.order){purchase.querySelector('[data-purchase-consent]').required=false;purchase.querySelector('[data-purchase-submit]').textContent='Xem đơn hàng';}
        }finally{setBusy(false);}
    });
    preorder.querySelector('form').addEventListener('submit',async event=>{
        event.preventDefault();if(!pending||busy)return;setBusy(true);
        try{const order=await post('preorder_create',{...pending.item,request_key:pending.key,quote_hash:pending.quote.hash,accept_preorder:'1'});location.assign(orderUrl(order.public_id));}
        catch(error){preorder.querySelector('[data-preorder-error]').textContent=error.message;}
        finally{setBusy(false);}
    });
})();
