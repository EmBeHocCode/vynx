(() => {
    'use strict';
    const root=document.querySelector('[data-commerce-product]');if(!root)return;
    const post=async(action,values={})=>{
        const response=await fetch(root.dataset.endpoint,{method:'POST',credentials:'same-origin',body:new URLSearchParams({...values,action,csrf_token:root.dataset.token})});
        const data=await response.json();if(!response.ok||data.status!=='success')throw new Error(data.msg||'Không thể cập nhật giỏ.');return data.data;
    };
    const value=(id)=>document.getElementById(id)?.value||'';
    const dialog=document.querySelector('[data-preorder-dialog]');let pending=null;
    const run=async(buyNow)=>{
        const buttons=root.querySelectorAll('button');buttons.forEach(button=>button.disabled=true);
        try{
            const coupon=value(root.dataset.kind==='vps'?'vpsCoupon':'coupon').trim();
            if(coupon)throw new Error('Giỏ hàng và đặt trước chưa hỗ trợ mã giảm giá. Hãy xóa mã để tiếp tục.');
            if(root.dataset.kind==='vps'&&value('password'))throw new Error('Giỏ hàng không lưu mật khẩu VPS. Hãy để trống; bước cấp dịch vụ sẽ xử lý riêng.');
            const item={product_kind:root.dataset.kind,product_id:root.dataset.id,months:typeof selectedMonths!=='undefined'?selectedMonths:1,quantity:1};
            if(item.product_kind==='hosting')item.domain=value('domain');
            else Object.assign(item,{os_id:value('os_id'),cpu:value('cpu')||0,ram:value('ram')||0,disk:value('disk')||0,server_name:value('server_name')});
            let cart;if(buyNow){
                const quote=await post('preorder_quote',item),money=n=>new Intl.NumberFormat('vi-VN').format(n)+' đ';
                pending={item,quote,key:crypto.randomUUID()};
                for(const [selector,text] of Object.entries({'product':quote.snapshot.name,'total':money(quote.total),'deposit':money(quote.deposit),'balance':money(quote.balance),'eta':quote.eta}))dialog.querySelector('[data-preorder-'+selector+']').textContent=text;
                dialog.querySelector('[data-preorder-consent]').checked=false;dialog.querySelector('[data-preorder-error]').textContent='';dialog.showModal();return;
            }
            else {cart=await post('cart');cart=await post('add',{...item,cart_id:cart.id,revision:cart.revision});}
            location.assign(vynxUrl('/customer/cart?cart='+cart.id));
        }catch(error){const notice=root.querySelector('[data-commerce-notice]');notice.textContent=error.message;notice.hidden=false;}
        finally{buttons.forEach(button=>button.disabled=false);}
    };
    root.querySelector('[data-commerce-add]').addEventListener('click',()=>run(false));
    root.querySelector('[data-commerce-buy]').addEventListener('click',()=>run(true));
    dialog.querySelector('[data-preorder-close]').addEventListener('click',()=>dialog.close());
    dialog.querySelector('form').addEventListener('submit',async event=>{
        event.preventDefault();const button=event.currentTarget.querySelector('[type=submit]');if(!pending||button.disabled)return;button.disabled=true;
        try{const order=await post('preorder_create',{...pending.item,request_key:pending.key,quote_hash:pending.quote.hash,accept_preorder:'1'});location.assign(vynxUrl('/customer/orders/'+order.public_id));}
        catch(error){dialog.querySelector('[data-preorder-error]').textContent=error.message;}finally{button.disabled=false;}
    });
})();
