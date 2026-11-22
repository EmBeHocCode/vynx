/* VYNX-FEATURE: ACCOUNT_NAVIGATION | Giữ khung Console, chỉ thay trang tài khoản đã xác thực từ cùng origin. */
(() => {
    'use strict';
    if(window.VynxAccount)return;
    const disposers=new Set(),edited=new WeakSet();let controller=null,sequence=0,mounting=false;
    const ready=fn=>document.readyState==='loading'?document.addEventListener('DOMContentLoaded',fn,{once:true}):fn();
    const onLeave=fn=>disposers.add(fn);
    window.VynxAccount={ready,onLeave,navigate};
    const supported=/^\/customer\/(?:profile|security|payments|notifications|cart|orders(?:\/[a-f0-9]{32})?|reviews|ticket|log|balance|invoice|deposit|affiliate|history\/hosting)$/;
    const owner=doc=>doc.querySelector('[data-account-owner]')?.dataset.accountOwner;
    const region=doc=>doc.querySelector('.pc-container:has(.account-sidebar-column)');
    function eligible(anchor){
        if(!anchor||anchor.hasAttribute('download')||(anchor.target&&anchor.target!=='_self')||!region(document))return null;
        const url=new URL(anchor.href,location.href),menu=document.querySelector('[data-account-owner]');
        const base=(menu?.dataset.accountBase||'/').replace(/\/$/,'');
        if(url.origin!==location.origin||(base&&!url.pathname.startsWith(base+'/')))return null;
        const path=base?url.pathname.slice(base.length):url.pathname;
        return supported.test(path)?url:null;
    }
    function dirty(){return [...(region(document)?.querySelectorAll('input,textarea,select')||[])].some(el=>{
        if(el.type==='hidden'||el.type==='checkbox'||el.type==='radio'||el.disabled)return false;
        if(el.tagName==='SELECT')return edited.has(el)&&[...el.options].some(o=>o.selected!==o.defaultSelected);
        return el.value!==el.defaultValue;
    });}
    function status(text){let el=document.querySelector('[data-account-navigation-status]');if(!el){el=document.createElement('div');el.dataset.accountNavigationStatus='';el.className='vynx-navigation-status';el.setAttribute('role','status');document.body.append(el);}el.textContent=text;}
    async function runScript(node,host){
        const script=document.createElement('script');
        for(const attribute of node.attributes)if(!['defer','async','src'].includes(attribute.name))script.setAttribute(attribute.name,attribute.value);
        if(node.src){const url=new URL(node.getAttribute('src'),location.href);if(url.origin!==location.origin)throw new Error('Unexpected page script');script.src=url.href;script.async=false;await new Promise((resolve,reject)=>{script.onload=resolve;script.onerror=reject;host.append(script);});}
        else{script.textContent=node.textContent;host.append(script);}
    }
    async function navigate(target,{push=true,force=false}={}){
        const url=new URL(target,location.href),current=region(document);if(!current||mounting)return;
        if(url.origin!==location.origin)return;
        if(!force&&current.querySelector('[aria-busy="true"]')){status('Yêu cầu đang được xử lý. Hãy chờ kết quả trước khi chuyển mục.');return;}
        if(!force&&dirty()&&!confirm('Bạn có thay đổi chưa lưu. Rời mục này?'))return;
        const ticket=++sequence;if(controller)controller.abort();controller=new AbortController();const signal=controller.signal;
        current.setAttribute('aria-busy','true');status('Đang lấy dữ liệu…');
        try{
            const response=await fetch(url.href,{credentials:'same-origin',cache:'no-store',signal,headers:{'X-Requested-With':'VynxAccountNavigation'}});
            if(response.redirected||!response.ok||!response.headers.get('content-type')?.includes('text/html'))throw new Error('Authenticated page required');
            const doc=new DOMParser().parseFromString(await response.text(),'text/html'),next=region(doc);
            if(signal.aborted||ticket!==sequence)return;
            if(!next||!owner(doc)||owner(doc)!==owner(document))throw new Error('Session changed');
            if(doc.querySelector('meta[name=vynx-csrf-token]')?.content!==document.querySelector('meta[name=vynx-csrf-token]')?.content)throw new Error('CSRF session changed');
            // Không bỏ qua yêu cầu đọc chính sách mới khi phiên hoặc phiên bản pháp lý đã thay đổi.
            const policy=doc.querySelector('[data-console-policy-gate]'),oldPolicy=document.querySelector('[data-console-policy-gate]');
            if(policy&&policy.dataset.policySignature!==oldPolicy?.dataset.policySignature&&policy.dataset.requiresPersistence==='true')throw new Error('Policy confirmation required');
            mounting=true;
            for(const dispose of disposers){try{dispose();}catch{}}disposers.clear();
            document.dispatchEvent(new CustomEvent('vynx:account-leaving'));
            // Chỉ chạy các script trang đã gắn nhãn sau audit; không chạy lại header, legal gate, chat hay notifications toàn cục.
            const scripts=[...doc.querySelectorAll('script[data-account-script]')];
            const replacement=document.importNode(next,true);replacement.querySelectorAll('script').forEach(s=>s.remove());
            const modalIds=new Set([...next.querySelectorAll('[data-bs-target]')].map(el=>el.getAttribute('data-bs-target')).filter(id=>/^#[A-Za-z][A-Za-z0-9_-]*$/.test(id||'')));
            for(const id of modalIds){const modal=doc.querySelector(id);if(modal?.matches('.modal')&&!next.contains(modal)){const copy=document.importNode(modal,true);copy.querySelectorAll('script').forEach(s=>s.remove());replacement.append(copy);}}
            // Một số trang legacy đặt modal sau pc-container; chuyển chúng cùng trang, tránh ID/modal cũ bị giữ lại.
            current.querySelectorAll('[data-bs-target]').forEach(el=>{const id=el.getAttribute('data-bs-target');if(!/^#[A-Za-z][A-Za-z0-9_-]*$/.test(id||''))return;const modal=document.querySelector(id);if(modal?.matches('.modal')&&!current.contains(modal)){window.bootstrap?.Modal.getInstance(modal)?.dispose();modal.remove();}});
            document.querySelectorAll('[data-account-view-style]').forEach(s=>s.remove());
            doc.querySelectorAll('style[data-account-view-style],link[rel=stylesheet]').forEach(node=>{
                const href=node.tagName==='LINK'?new URL(node.getAttribute('href'),response.url).href:null;
                if(href&&[...document.querySelectorAll('link[rel=stylesheet]')].some(s=>s.href===href))return;
                const copy=document.importNode(node,true);if(href)copy.href=href;copy.dataset.accountViewStyle='';document.head.append(copy);
            });
            if(push){history.replaceState({vynxAccount:true},'',location.href);history.pushState({vynxAccount:true},'',url.href);}
            document.title=doc.title;current.replaceWith(replacement);
            document.querySelectorAll('.pc-sidebar .pc-item.active').forEach(item=>item.classList.remove('active'));
            document.querySelectorAll('.pc-sidebar a.pc-link[href]').forEach(link=>{if(new URL(link.href,location.href).pathname===url.pathname){link.closest('.pc-item')?.classList.add('active');link.closest('.pc-hasmenu')?.classList.add('active');}});
            for(const script of scripts)await runScript(script,replacement);
            const focused=document.getElementById(decodeURIComponent(url.hash.slice(1)));
            if(focused){if(focused.matches('details'))focused.open=true;focused.scrollIntoView({block:'nearest'});}
            document.dispatchEvent(new CustomEvent('vynx:account-mounted',{detail:{url:url.href}}));status('');
        }catch(error){if(!signal.aborted&&ticket===sequence)location.assign(url.href);}
        finally{current.removeAttribute('aria-busy');mounting=false;}
    }
    document.addEventListener('click',event=>{
        if(event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
        const anchor=event.target.closest('a[href]');if(anchor?.closest('[data-vynx-pagination]'))return;
        const url=eligible(anchor);if(!url)return;
        if(url.pathname===location.pathname&&url.search===location.search&&url.hash)return;
        event.preventDefault();navigate(url.href);
    });
    document.addEventListener('change',event=>{if(event.isTrusted&&event.target.matches('select'))edited.add(event.target);});
    window.addEventListener('popstate',event=>{if(event.state?.vynxAccount&&region(document)&&eligible({href:location.href,hasAttribute:()=>false,target:''})){event.stopImmediatePropagation();navigate(location.href,{push:false,force:true});}},true);
})();
