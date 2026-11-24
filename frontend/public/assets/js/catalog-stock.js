/* VYNX-FEATURE: CATALOG_STOCK | Lưu qua CSRF và version; giữ trang hiện tại, không tự thu tiền hoặc báo có hàng cho đơn cũ. */
(() => {
    'use strict';
    document.querySelectorAll('[data-catalog-stock]').forEach(root=>{
        const form=root.querySelector('[data-stock-form]');if(!form)return;
        const state=form.elements.stock_status,enabled=form.elements.offer_enabled,eta=form.elements.eta;
        const message=root.querySelector('[data-stock-message]'),refresh=root.querySelector('[data-stock-refresh]');let busy=false;
        const sync=()=>{enabled.disabled=busy||state.value!=='out_of_stock';if(state.value!=='out_of_stock')enabled.checked=false;eta.required=enabled.checked;eta.disabled=busy||!enabled.checked;};
        const call=async(action,values={})=>{
            const response=await fetch(root.dataset.endpoint,{method:'POST',credentials:'same-origin',signal:AbortSignal.timeout(15000),body:new URLSearchParams({...values,action,product_kind:root.dataset.kind,product_id:root.dataset.id,csrf_token:root.dataset.token})});
            const payload=await response.json();if(!response.ok||payload.status!=='success')throw new Error(payload.msg||'Chưa xác nhận được dữ liệu. Hãy tải lại trạng thái trước khi thử lưu.');return payload.data;
        };
        const apply=value=>{state.value=value.stock_status;enabled.checked=value.offer_enabled;eta.value=value.eta?value.eta.replace(' ','T').slice(0,16):'';form.elements.expected_version.value=value.version;sync();};
        const run=async work=>{if(busy)return;busy=true;root.setAttribute('aria-busy','true');form.querySelector('[type=submit]').disabled=true;refresh.disabled=true;sync();try{await work();}catch(error){message.textContent=error.message;}finally{busy=false;root.removeAttribute('aria-busy');form.querySelector('[type=submit]').disabled=false;refresh.disabled=false;sync();}};
        state.addEventListener('change',sync);enabled.addEventListener('change',sync);
        form.addEventListener('submit',event=>{event.preventDefault();const values={...Object.fromEntries(new FormData(form)),offer_enabled:enabled.checked?'1':'0',eta:eta.value?eta.value.replace('T',' ')+':00':''};run(async()=>{apply(await call('catalog_stock_save',values));message.textContent='Đã lưu tình trạng hàng và đặt trước. Các đơn đã tạo được giữ nguyên.';});});
        refresh.addEventListener('click',()=>run(async()=>{apply(await call('catalog_stock_status'));message.textContent='Đã tải trạng thái hiện tại.';}));sync();
    });
})();
