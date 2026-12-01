(function(){
  'use strict';
  const root=document.querySelector('[data-finance-dashboard]');
  if(!root||root.dataset.bound==='true')return;
  root.dataset.bound='true';
  const legacy=root.closest('section.presentation-dashboard')===root?root.parentElement.closest('.presentation-dashboard'):null;
  const status=root.querySelector('[data-finance-status]'),button=root.querySelector('[data-finance-refresh]');
  const format=new Intl.NumberFormat('vi-VN'),money=n=>format.format(Number(n))+' ₫';
  let timer=null,request=null,sequence=0,failures=0,stopped=false;
  const value=(object,path)=>path.split('.').reduce((o,k)=>o==null?null:o[k],object);
  const text=(el,t)=>{if(el&&el.textContent!==String(t))el.textContent=String(t);};
  const link=(path,label)=>{const a=document.createElement('a');a.href=window.vynxUrl?window.vynxUrl(path):path;a.textContent=label;return a;};
  const td=(row,content,tag='td')=>{const e=document.createElement(tag);if(content instanceof Node)e.append(content);else e.textContent=String(content);row.append(e);return e;};
  function rows(target,list,render){
    if(!target)return;
    const signature=JSON.stringify(list);if(target.dataset.signature===signature)return;
    const scroll=target.closest('.presentation-orders-scroll,.presentation-table-scroll');const top=scroll?.scrollTop||0,left=scroll?.scrollLeft||0;
    const nodes=list.map(render);target.replaceChildren(...nodes);target.dataset.signature=signature;
    if(scroll){scroll.scrollTop=top;scroll.scrollLeft=left;}
  }
  const paymentLabel=s=>({paid:'Đã thanh toán',partial:'Đã nhận cọc',unpaid:'Chưa thanh toán',review:'Cần đối soát'}[s]||'Cần kiểm tra');
  function validate(data){
    if(!data||data.available!==true||!/^20\d\d-\d\d$/.test(data.period?.month)||!Array.isArray(data.recent)||!Array.isArray(data.recent_orders))throw new Error('Invalid report');
    for(const el of root.querySelectorAll('[data-finance-metric]')){
      const n=value(data,el.dataset.financeMetric);
      if(n!==null&&(!Number.isSafeInteger(Number(n))||Number(n)<0))throw new Error('Invalid aggregate');
    }
  }
  function render(data){
    validate(data);
    root.querySelectorAll('[data-finance-metric]').forEach(el=>{const n=value(data,el.dataset.financeMetric);text(el,n==null?'Chưa có dữ liệu':el.dataset.format==='money'?money(n):format.format(Number(n)));});
    root.querySelectorAll('[data-finance-period]').forEach(el=>text(el,data.period.label));
    root.dataset.month=data.period.month;
    rows(root.querySelector('[data-finance-receipts]'),data.recent,r=>{
      const tr=document.createElement('tr');td(tr,link('/cpanel/user/edit/'+Number(r.user_id),r.name||r.username));
      td(tr,r.kind==='order_qr'&&/^[a-f0-9]{32}$/.test(r.public_id)?link('/cpanel/orders/'+r.public_id,'QR đơn #'+r.public_id.slice(0,10)):['admin_credit','admin_advance'].includes(r.method)?'Quản trị bổ sung ví':'Chuyển vào ví');
      td(tr,money(r.amount));td(tr,r.occurred_at);return tr;
    });
    rows(root.querySelector('[data-finance-orders]'),data.recent_orders,r=>{
      const tr=document.createElement('tr');td(tr,/^[a-f0-9]{32}$/.test(r.public_id)?link('/cpanel/orders/'+r.public_id,'#'+r.public_id.slice(0,10)):'Đơn hàng');td(tr,money(r.total));td(tr,money(r.received));td(tr,paymentLabel(r.payment_status));return tr;
    });
    if(root.dataset.followMonth==='true')document.querySelectorAll('#sales-month,#finance-month').forEach(el=>{if(document.activeElement!==el)el.value=data.period.month;});
  }
  function renderLegacy(data){
    if(!legacy||!data?.available)return;
    const metrics={customers:data.customers,paid:data.totals.paid,amount:data.totals.amount,'invoice-total':data.totals.orders,tickets:data.tickets,'month-orders':data.selected.orders,'month-paid':data.selected.paid,'month-unpaid':data.selected.unpaid,'month-cancelled':data.selected.cancelled,'month-amount':data.selected.amount};
    for(const kind of ['vps','hosting'])for(const key of ['total','active','expiring','expired','attention'])metrics[kind+'-'+key]=data.health[kind][key];
    for(const el of legacy.querySelectorAll('[data-demo-metric]'))if(Object.hasOwn(metrics,el.dataset.demoMetric))text(el,el.classList.contains('presentation-money')?money(metrics[el.dataset.demoMetric]):format.format(metrics[el.dataset.demoMetric]));
    legacy.querySelectorAll('[data-demo-period]').forEach(el=>text(el,data.period.label));
    const days=Object.entries(data.daily),max=Math.max(1,...days.map(([,r])=>r.amount));
    rows(legacy.querySelector('[data-demo-bars]'),days,([day,r])=>{const div=document.createElement('div'),span=document.createElement('span'),small=document.createElement('small');div.title=day+': '+money(r.amount);span.style.height=(r.amount>0?Math.max(2,r.amount/max*100):0)+'%';small.textContent=String(Number(day.slice(8)));div.append(span,small);return div;});
    rows(legacy.querySelector('[data-demo-daily]'),days,([day,r])=>{const tr=document.createElement('tr');td(tr,day.slice(8)+'/'+day.slice(5,7),'th');td(tr,r.count);td(tr,money(r.amount));return tr;});
    rows(legacy.querySelector('[data-demo-months]'),data.months,r=>{const tr=document.createElement('tr');const a=link('/cpanel/home?sales_month='+r.month,r.month.slice(5)+'/'+r.month.slice(0,4));a.dataset.financeMonth=r.month;td(tr,a,'th');td(tr,r.orders);td(tr,r.paid);td(tr,money(r.amount));return tr;});
    rows(legacy.querySelector('[data-demo-recent]'),data.recent,r=>{const li=document.createElement('li');li.className='presentation-order';const div=document.createElement('div'),p=document.createElement('p'),strong=document.createElement('strong'),label=document.createElement('span'),time=document.createElement('time');div.append(link('/cpanel/user/edit/'+Number(r.user_id),r.name||r.username));p.textContent=r.description;div.append(p);strong.textContent=money(r.amount);label.className='presentation-order-status is-'+(['paid','unpaid','cancelled'].includes(r.status)?r.status:'unknown');label.textContent=r.status==='cancelled'?'Đã hủy':paymentLabel(r.status);time.textContent=r.created_at;li.append(div,strong,label,time);return li;});
    legacy.querySelectorAll('[data-demo-updated]').forEach(el=>text(el,new Date(data.at*1000).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'})));
    legacy.querySelectorAll('.vynx-sales-empty').forEach(el=>el.hidden=data.selected.orders!==0);
  }
  function schedule(){clearTimeout(timer);if(!stopped)timer=setTimeout(()=>refresh(),failures?Math.min(60000,15000*2**failures):15000);}
  async function refresh(force=false){
    if(stopped||!document.contains(root)){stop();return;}
    if(document.hidden&&!force){schedule();return;}
    if(request&&!force)return;
    if(request)request.abort();
    const id=++sequence,controller=new AbortController();request=controller;
    button.disabled=true;button.setAttribute('aria-busy','true');const timeout=setTimeout(()=>controller.abort(),8000);
    try{
      const url=new URL(root.dataset.endpoint,location.origin);if(root.dataset.followMonth!=='true')url.searchParams.set('month',root.dataset.month);
      const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
      if(!response.ok)throw new Error('Report unavailable');const result=await response.json();if(id!==sequence||!document.contains(root))return;
      if(result.status!=='success')throw new Error('Report unavailable');render(result.finance);renderLegacy(result.legacy);failures=0;status.dataset.stale='false';text(status,'Cập nhật '+new Date(result.finance.at*1000).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'}));
    }catch(error){if(id===sequence){failures++;status.dataset.stale='true';text(status,'Chưa cập nhật được. Đang giữ số liệu lần lấy thành công trước.');}}
    finally{clearTimeout(timeout);if(id===sequence){request=null;button.disabled=false;button.setAttribute('aria-busy','false');schedule();}}
  }
  function selectMonth(month){if(!/^20\d\d-(0[1-9]|1[0-2])$/.test(month))return;root.dataset.month=month;root.dataset.followMonth='false';const url=new URL(location.href);url.searchParams.set('sales_month',month);history.replaceState(history.state,'',url);refresh(true);}
  function filter(event){const form=event.target;if(!(form.matches('[data-finance-filter]')||(legacy&&legacy.contains(form)&&form.matches('.vynx-sales-filter')))||!form.querySelector('[name=sales_month]'))return;event.preventDefault();selectMonth(form.querySelector('[name=sales_month]').value);}
  function monthLink(event){const a=event.target.closest('[data-finance-month], [data-demo-months] a');if(!a||event.ctrlKey||event.metaKey)return;const month=a.dataset.financeMonth||new URL(a.href).searchParams.get('sales_month');event.preventDefault();document.querySelectorAll('#sales-month,#finance-month').forEach(el=>el.value=month);selectMonth(month);}
  function visibility(){if(!document.hidden)refresh(true);else{clearTimeout(timer);if(request)request.abort();}}
  function stop(){stopped=true;clearTimeout(timer);request?.abort();document.removeEventListener('submit',filter);document.removeEventListener('click',monthLink);document.removeEventListener('visibilitychange',visibility);window.removeEventListener('pagehide',stop);}
  document.addEventListener('submit',filter);document.addEventListener('click',monthLink);document.addEventListener('visibilitychange',visibility);window.addEventListener('pagehide',stop);button.addEventListener('click',()=>refresh(true));schedule();
})();
