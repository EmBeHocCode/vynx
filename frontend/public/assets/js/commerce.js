/* VYNX-FEATURE: COMMERCE_UI | Sửa giỏ tại chỗ; chỉ backend quyết định giá, quyền và dòng tạo đơn. */
(() => {
    'use strict';
    const root=document.querySelector('[data-commerce]');
    if(!root)return;
    const message=root.querySelector('.commerce-message');
    const cart=root.querySelector('[data-cart-id]');
    const checkout=root.querySelector('[data-checkout]');
    const status=root.querySelector('[data-cart-status]');
    let quote=null,mutationBusy=false,quotePending=false,quoteGeneration=0;
    let quoteQueue=Promise.resolve(),selectionTimer=null;
    const dirtyForms=new Set(),display=new Map();
    const money=value=>new Intl.NumberFormat('vi-VN').format(value)+' đ';
    const lines=()=>[...root.querySelectorAll('[data-item-id]')];
    const selected=()=>lines().filter(line=>line.querySelector('[data-item-select]').checked);
    const selectionIds=()=>selected().map(line=>Number(line.dataset.itemId));
    const common=()=>({cart_id:cart.dataset.cartId,revision:cart.dataset.revision});
    const selectedDirty=()=>selected().some(line=>dirtyForms.has(line.querySelector('form')));
    const setStatus=(text,error=false)=>{
        const target=status||message;if(!target)return;
        target.textContent=text;target.hidden=!text;target.dataset.error=String(error);
        // Chừa sẵn chỗ cho phản hồi trong tổng đơn, không chèn banner làm cả trang bị đẩy xuống.
        if(target===status)target.hidden=false;
    };
    const post=async(action,values={})=>{
        const response=await fetch(root.dataset.endpoint,{
            method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:new URLSearchParams({...values,action,csrf_token:root.dataset.token})
        });
        let result;
        try{result=await response.json();}catch{throw new Error('Chưa nhận được phản hồi. Hãy kiểm tra kết nối rồi thử lại.');}
        if(result.code==='profile_required'&&!root.querySelector('[data-profile-fix]')){const a=document.createElement('a');a.dataset.profileFix='1';a.className='d-block mt-2';a.textContent='Hoàn thiện hồ sơ';a.href=window.vynxUrl?window.vynxUrl('/customer/profile?complete=1'):'/customer/profile?complete=1';(status||message).after(a);}
        if(!response.ok||result.status!=='success'){const error=new Error(result.msg||'Không thể xử lý yêu cầu.');error.status=response.status;throw error;}
        return result.data;
    };
    const syncCheckout=()=>{
        const ids=selectionIds(),quoted=quote?.selected_item_ids||[];
        const matches=ids.length===quoted.length&&ids.every(id=>quoted.includes(id));
        if(checkout)checkout.disabled=mutationBusy||quotePending||!quote?.available||!matches||selectedDirty()||!ids.length;
    };
    const syncSelection=()=>{
        const all=lines(),chosen=selected(),ids=chosen.map(line=>Number(line.dataset.itemId));
        const units=chosen.reduce((sum,line)=>sum+Number(display.get(Number(line.dataset.itemId))?.item.quantity||line.querySelector('[name=quantity]').defaultValue),0);
        const total=ids.reduce((sum,id)=>sum+Number(display.get(id)?.item.line_total||0),0);
        all.forEach(line=>line.classList.toggle('is-selected',line.querySelector('[data-item-select]').checked));
        const selectAll=root.querySelector('[data-select-all]');
        if(selectAll){selectAll.checked=all.length>0&&chosen.length===all.length;selectAll.indeterminate=chosen.length>0&&chosen.length<all.length;selectAll.disabled=mutationBusy||!all.length;}
        const text='Đã chọn '+chosen.length+' lựa chọn · '+units+' dịch vụ';
        root.querySelector('[data-selection-count]')?.replaceChildren(document.createTextNode(text));
        root.querySelector('[data-selected-overview]')?.replaceChildren(document.createTextNode(text));
        root.querySelector('[data-total]')?.replaceChildren(document.createTextNode(money(total)));
        root.querySelector('[data-compact-total]')?.replaceChildren(document.createTextNode(money(total)));
        syncCheckout();
    };
    const feedback=(line,text,error=false)=>{
        const target=line.querySelector('[data-line-feedback]');
        target.textContent=text;target.dataset.error=String(error);
    };
    const renderQuote=result=>{
        const items=result.display_items||result.items,options=result.display_os_options||result.os_options;
        items.forEach((item,index)=>{
            const line=lines().find(node=>Number(node.dataset.itemId)===item.cart_item_id);if(!line)return;
            display.set(item.cart_item_id,{item,options:options[index]||[]});
            line.querySelector('[data-product-name]').textContent=item.name;
            line.querySelector('[data-line-price]').textContent=money(item.line_total);
            const config=item.configuration;
            line.querySelector('[data-config-summary]').textContent=item.product_kind==='hosting'?config.domain:
                [config.server_name,item.specification.os_name||('OS #'+config.os_id),
                    ...['cpu','ram','disk'].filter(key=>config[key]>0).map(key=>key==='cpu'?'+'+config.cpu+' core':key==='ram'?'+'+config.ram+' GB RAM':'+'+config.disk*10+' GB đĩa')].filter(Boolean).join(' · ');
            const select=line.querySelector('[data-os-options]');
            // Không ghi đè lựa chọn đang sửa ở dòng khác khi một dòng vừa được lưu/xóa.
            if(select&&!dirtyForms.has(line.querySelector('form'))){
                select.replaceChildren();const choices=options[index]||[];
                if(!choices.some(option=>option.id===config.os_id))select.add(new Option('Không còn hỗ trợ (#'+config.os_id+')',config.os_id));
                choices.forEach(option=>select.add(new Option(option.name,option.id)));select.value=String(config.os_id);
            }
            const availability=line.querySelector('[data-availability]');
            availability.textContent=item.reason;availability.dataset.state=item.availability;
            line.querySelector('[data-waitlist]').hidden=item.availability==='available';
            if(item.availability!=='available'&&line.querySelector('[data-item-select]').checked&&Number(line.dataset.line)>=5){
                const more=root.querySelector('[data-more-items]');if(more)more.open=true;
            }
        });
        quote=result;syncSelection();
        setStatus(!selectionIds().length?'Chọn sản phẩm bạn muốn đặt hàng.':
            selectedDirty()?'Bạn có cấu hình chưa lưu. Hãy lưu trước khi tạo đơn.':
            !result.available?'Có sản phẩm được chọn chưa sẵn sàng. Bạn có thể bỏ chọn hoặc đăng ký chờ riêng.':'',
            selectionIds().length>0&&!result.available);
    };
    const refreshQuote=()=>{
        if(!cart||!checkout||!lines().length)return Promise.resolve();
        const generation=++quoteGeneration,revision=cart.dataset.revision,ids=selectionIds();
        quote=null;quotePending=true;syncSelection();
        // Xếp báo giá theo thứ tự để phản hồi cũ không đè lựa chọn mới, kể cả khi khách bấm rất nhanh.
        quoteQueue=quoteQueue.catch(()=>{}).then(async()=>{
            if(generation!==quoteGeneration)return;
            try{
                const result=await post('quote',{...common(),revision,selection_json:JSON.stringify(ids)});
                if(generation===quoteGeneration&&revision===cart.dataset.revision)renderQuote(result);
            }catch(error){
                if(generation===quoteGeneration){quote=null;setStatus(error.message,true);}
            }finally{
                if(generation===quoteGeneration){quotePending=false;syncCheckout();}
            }
        });
        return quoteQueue;
    };
    const arrangeLines=()=>{
        const list=root.querySelector('.commerce-items'),all=lines();if(!list)return;
        let more=root.querySelector('[data-more-items]');
        if(all.length>5&&!more){
            more=document.createElement('details');more.className='commerce-more';more.dataset.moreItems='';
            more.append(document.createElement('summary'));list.append(more);
        }
        all.forEach((line,index)=>{
            line.dataset.line=String(index);line.querySelector('[data-line-number]').textContent='Sản phẩm '+(index+1);
            line.querySelector('[data-item-select]').setAttribute('aria-label','Chọn sản phẩm '+(index+1));
            if(index<5&&line.parentElement!==list)list.insertBefore(line,more);
            if(index>=5&&line.parentElement!==more)more.append(line);
        });
        if(more){if(all.length<=5)more.remove();else more.querySelector('summary').textContent='Xem thêm '+(all.length-5)+' lựa chọn';}
    };
    const updateCart=response=>{
        cart.dataset.revision=String(response.revision);
        const count=response.items.length,units=response.items.reduce((sum,item)=>sum+Number(item.quantity),0);
        root.querySelector('[data-cart-count]')?.replaceChildren(document.createTextNode(count+' lựa chọn · '+units+' dịch vụ'));
        for(const selector of ['[data-cart-count-wrap]','[data-selection-toolbar]','[data-cart-layout]']){
            const element=root.querySelector(selector);if(element)element.hidden=count===0;
        }
        const empty=root.querySelector('[data-cart-empty]');if(empty)empty.hidden=count>0;
        if(!count){
            quote=null;quotePending=false;++quoteGeneration;
            // Giữ phần khung tối thiểu của trang khi xóa món cuối, không chớp footer lên đầu.
            cart.style.minHeight='max(420px, calc(100vh - 250px))';
            setStatus('Giỏ hàng đang trống.');
        }
        arrangeLines();syncSelection();
    };
    const changeLine=async(form,action)=>{
        if(mutationBusy)return;
        const line=form.closest('[data-item-id]'),button=form.querySelector('[type=submit]');
        const values=action==='remove'?{item_id:form.elements.item_id.value}:Object.fromEntries(new FormData(form));
        const controls=[...form.querySelectorAll('input,select,textarea')].map(control=>[control,control.disabled]);
        mutationBusy=true;quote=null;++quoteGeneration;clearTimeout(selectionTimer);
        root.setAttribute('aria-busy','true');
        root.querySelectorAll('[data-commerce-edit] button,[data-item-select],[data-select-all],[data-quote]').forEach(control=>control.disabled=true);
        controls.forEach(([control])=>control.disabled=true);
        line.classList.add('is-busy');line.setAttribute('aria-busy','true');
        const icon=button.querySelector('[data-save-icon]');if(icon)icon.className='ri-loader-4-line';
        feedback(line,action==='remove'?'Đang xóa sản phẩm…':'Đang lưu cấu hình…');syncCheckout();
        try{
            const response=await post(action,{...common(),...values});
            if(action==='remove'){
                const positions=new Map(lines().filter(node=>node!==line).map(node=>[node,node.getBoundingClientRect().top]));
                dirtyForms.delete(form);display.delete(Number(line.dataset.itemId));line.remove();
                updateCart(response);
                if(!matchMedia('(prefers-reduced-motion: reduce)').matches){
                    positions.forEach((top,node)=>{
                        const distance=top-node.getBoundingClientRect().top;
                        if(distance&&node.isConnected)node.animate([{transform:'translateY('+distance+'px)'},{transform:'translateY(0)'}],{duration:160,easing:'ease-out'});
                    });
                }
            }else{
                dirtyForms.delete(form);line.classList.remove('is-dirty');
                const item=response.items.find(entry=>String(entry.id)===line.dataset.itemId);
                if(item){
                    Object.entries({...item.configuration,months:item.months,quantity:item.quantity}).forEach(([name,value])=>{
                        const control=form.elements.namedItem(name);if(control){control.value=String(value);if('defaultValue' in control)control.defaultValue=String(value);}
                    });
                }
                updateCart(response);feedback(line,'Đã lưu cấu hình.');
            }
        }catch(error){
            feedback(line,error.message,true);setStatus(error.message,true);
        }finally{
            controls.forEach(([control,disabled])=>control.disabled=disabled);
            line.classList.remove('is-busy');line.removeAttribute('aria-busy');if(icon)icon.className='ri-save-line';
            mutationBusy=false;
            root.removeAttribute('aria-busy');
            root.querySelectorAll('[data-commerce-edit] button,[data-item-select],[data-select-all],[data-quote]').forEach(control=>control.disabled=false);
            syncSelection();
        }
        await refreshQuote();
    };
    root.querySelectorAll('[data-commerce-edit]').forEach(form=>{
        const line=form.closest('[data-item-id]');
        form.addEventListener('input',()=>{
            dirtyForms.add(form);line.classList.add('is-dirty');feedback(line,'Chưa lưu thay đổi.');
            if(line.querySelector('[data-item-select]').checked){quote=null;setStatus('Hãy lưu cấu hình đang sửa trước khi tạo đơn.');}
            syncCheckout();
        });
        form.addEventListener('submit',event=>{event.preventDefault();changeLine(form,'update');});
        form.querySelector('[data-remove]').addEventListener('click',()=>changeLine(form,'remove'));
        form.querySelector('[data-waitlist]').addEventListener('click',async event=>{
            const button=event.currentTarget;button.disabled=true;
            try{const result=await post('waitlist',Object.fromEntries(new FormData(form)));feedback(line,result.message);}
            catch(error){feedback(line,error.message,true);}finally{button.disabled=false;}
        });
    });
    const selectionChanged=()=>{
        quote=null;quotePending=true;++quoteGeneration;syncSelection();clearTimeout(selectionTimer);
        selectionTimer=setTimeout(refreshQuote,100);
    };
    root.querySelectorAll('[data-item-select]').forEach(control=>control.addEventListener('change',selectionChanged));
    root.querySelector('[data-select-all]')?.addEventListener('change',event=>{
        lines().forEach(line=>line.querySelector('[data-item-select]').checked=event.currentTarget.checked);selectionChanged();
    });
    root.querySelector('[data-quote]')?.addEventListener('click',()=>{
        if(selectedDirty()){setStatus('Bạn có cấu hình chưa lưu. Hãy lưu cấu hình trước khi cập nhật báo giá.',true);return;}
        refreshQuote();
    });
    checkout?.addEventListener('click',async()=>{
        if(checkout.disabled)return;
        if(!root.querySelector('[data-policies]').checked){setStatus('Cần đồng ý chính sách trước khi tạo đơn.',true);root.querySelector('[data-policies]').focus({preventScroll:true});return;}
        const currentQuote=quote;if(!currentQuote?.available||selectedDirty())return;
        checkout.disabled=true;mutationBusy=true;
        root.setAttribute('aria-busy','true');
        root.querySelectorAll('[data-commerce-edit] button,[data-item-select],[data-select-all],[data-quote]').forEach(control=>control.disabled=true);
        try{
            const storageKey='vynx-checkout:'+cart.dataset.cartId+':'+currentQuote.hash;
            let key=sessionStorage.getItem(storageKey);
            if(!key){key=Array.from(crypto.getRandomValues(new Uint8Array(16)),value=>value.toString(16).padStart(2,'0')).join('');sessionStorage.setItem(storageKey,key);}
            const result=await post('checkout',{...common(),quote_hash:currentQuote.hash,checkout_key:key,accept_policies:'1',selection_json:JSON.stringify(currentQuote.selected_item_ids)});
            const method=root.querySelector('[name=cart_payment]:checked')?.value;
            if(method){
                const paymentStorage='vynx-cart-payment:'+result.public_id+':'+method;
                let paymentKey=sessionStorage.getItem(paymentStorage);if(!paymentKey){paymentKey=crypto.randomUUID();sessionStorage.setItem(paymentStorage,paymentKey);}
                try{await post(method==='wallet'?'pay_wallet':'pay_qr',{public_id:result.public_id,payment_key:paymentKey});}
                catch(error){location.assign(vynxUrl('/customer/orders/'+result.public_id+'?payment_notice=1'));return;}
            }
            location.assign(vynxUrl('/customer/orders/'+result.public_id));
        }catch(error){if([401,403,409].includes(error.status))quote=null;setStatus(error.message,true);}finally{
            mutationBusy=false;root.removeAttribute('aria-busy');root.querySelectorAll('[data-commerce-edit] button,[data-item-select],[data-select-all],[data-quote]').forEach(control=>control.disabled=false);syncSelection();
        }
    });
    root.querySelector('[data-commerce-manage]')?.addEventListener('submit',async event=>{
        event.preventDefault();const form=event.currentTarget,button=form.querySelector('[type=submit]');
        if(button.disabled)return;
        if(form.elements.operation.value==='cancel'&&!confirm('Hủy đơn chưa thanh toán này?'))return;
        button.disabled=true;
        try{await post('manage',Object.fromEntries(new FormData(form)));location.reload();}
        catch(error){setStatus(error.message,true);}finally{button.disabled=false;}
    });
    root.querySelectorAll('[data-commerce-fulfillment]').forEach(form=>form.addEventListener('submit',async event=>{
        event.preventDefault();const button=form.querySelector('[type=submit]');if(button.disabled)return;
        if(['refund_resolve','preorder_refund'].includes(form.dataset.action)&&!confirm('Xác nhận chứng từ đã đối soát? QR chỉ ghi nhận hoàn ngân hàng bên ngoài; hoàn ví sẽ cộng đúng một lần.'))return;
        if(form.dataset.action==='preorder_cancel'&&!confirm('Hủy đơn đặt trước do quá ngày hẹn và yêu cầu hoàn cọc theo phương thức gốc?'))return;
        const values=Object.fromEntries(new FormData(form));
        for(const field of ['eta','balance_due_at'])if(values[field])values[field]=values[field].replace('T',' ')+(values[field].length===16?':00':'');
        if(values.operation==='confirm_absent'){
            if(!confirm('Chỉ xác nhận khi đã có chứng từ nhà cung cấp kết luận chưa tạo tài nguyên. Timeout không phải bằng chứng.'))return;
        }
        button.disabled=true;
        try{await post(form.dataset.action,values);location.reload();}
        catch(error){setStatus(error.message,true);}finally{button.disabled=false;}
    }));
    window.VynxAccount?.onLeave(()=>{++quoteGeneration;clearTimeout(selectionTimer);});
    if(cart&&checkout){syncSelection();refreshQuote();}
})();
