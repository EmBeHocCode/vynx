/* VYNX-FEATURE: ACCOUNT_NAVIGATION | Giữ khung Console, chỉ thay trang tài khoản đã xác thực từ cùng origin. */
(() => {
    'use strict';
    if(window.VynxAccount)return;
    const disposers=new Set(),edited=new WeakSet();let controller=null,sequence=0,mounting=false,queued=null;
    const ready=fn=>document.readyState==='loading'?document.addEventListener('DOMContentLoaded',fn,{once:true}):fn();
    const onLeave=fn=>disposers.add(fn);
    window.VynxAccount={ready,onLeave,navigate};
    const supported=/^(?:\/home|\/forum(?:\/post\/[0-9]+)?|\/cronjob|\/deposit|\/customer\/(?:profile|security|payments|notifications|cart|orders(?:\/[a-f0-9]{32})?|reviews|ticket|log|balance|invoice|deposit|affiliate|history\/(?:hosting|vps|cronjob)))$/;
    const owner=doc=>doc.querySelector('meta[name=vynx-console-owner]')?.content;
    const region=doc=>doc.querySelector('.pc-container');
    const basePath=()=>document.querySelector('meta[name=vynx-console-base]')?.content.replace(/\/$/,'')||'';
    function eligible(anchor){
        if(!anchor||anchor.hasAttribute('download')||(anchor.target&&anchor.target!=='_self')||!region(document))return null;
        if(!owner(document)||owner(document)==='0')return null;
        const url=new URL(anchor.href,location.href),base=basePath();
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
    function activeMenu(url){
        document.querySelectorAll('.pc-sidebar .pc-item.active').forEach(item=>item.classList.remove('active'));
        const base=basePath(),path=base?url.pathname.slice(base.length):url.pathname;
        document.querySelectorAll('.pc-sidebar a.pc-link[href]').forEach(link=>{
            const dest=new URL(link.href,location.href);
            const match=link.hasAttribute('data-server-catalog')?path==='/home'&&['hosting','vps'].includes(url.searchParams.get('tab')):
                dest.pathname===url.pathname&&(dest.pathname!==base+'/home'||!url.searchParams.has('tab'));
            if(match){link.closest('.pc-item')?.classList.add('active');link.closest('.pc-hasmenu')?.classList.add('active');}
        });
    }
    async function navigate(target,{push=true,force=false,scroll=null}={}){
        const url=new URL(target,location.href),current=region(document);if(!current)return;
        // Bấm liên tiếp lúc trang đang gắn script: giữ lần chọn cuối, không bỏ mất yêu cầu chuyển mục.
        if(mounting){queued={target:url.href,options:{push,force,scroll}};return;}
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
            if(doc.querySelector('meta[name=vynx-console-mode]')?.content!==document.querySelector('meta[name=vynx-console-mode]')?.content)throw new Error('Store mode changed');
            if(doc.querySelector('meta[name=vynx-csrf-token]')?.content!==document.querySelector('meta[name=vynx-csrf-token]')?.content)throw new Error('CSRF session changed');
            // Không bỏ qua yêu cầu đọc chính sách mới khi phiên hoặc phiên bản pháp lý đã thay đổi.
            const policy=doc.querySelector('[data-console-policy-gate]'),oldPolicy=document.querySelector('[data-console-policy-gate]');
            if(policy&&policy.dataset.policySignature!==oldPolicy?.dataset.policySignature&&policy.dataset.requiresPersistence==='true')throw new Error('Policy confirmation required');
            mounting=true;
            // Chỉ chạy các script trang đã gắn nhãn sau audit; không chạy lại header, legal gate, chat hay notifications toàn cục.
            const scripts=[...doc.querySelectorAll('script[data-account-script],script[data-console-script]')];
            const replacement=document.importNode(next,true);replacement.querySelectorAll('script').forEach(s=>s.remove());
            const modalIds=new Set([...next.querySelectorAll('[data-bs-target]')].map(el=>el.getAttribute('data-bs-target')).filter(id=>/^#[A-Za-z][A-Za-z0-9_-]*$/.test(id||'')));
            const extras=new Set([...doc.querySelectorAll('.modal[data-console-modal]'),...[...modalIds].map(id=>doc.querySelector(id)).filter(modal=>modal?.matches('.modal'))]);
            for(const modal of extras){if(!next.contains(modal)){const copy=document.importNode(modal,true);copy.querySelectorAll('script').forEach(s=>s.remove());replacement.append(copy);}}
            // Một số trang legacy đặt modal sau pc-container; chuyển chúng cùng trang, tránh ID/modal cũ bị giữ lại.
            current.querySelectorAll('[data-bs-target]').forEach(el=>{const id=el.getAttribute('data-bs-target');if(!/^#[A-Za-z][A-Za-z0-9_-]*$/.test(id||''))return;const modal=document.querySelector(id);if(modal?.matches('.modal')&&!current.contains(modal)){window.bootstrap?.Modal.getInstance(modal)?.dispose();modal.remove();}});
            const previousStyles=[...document.querySelectorAll('[data-account-view-style]')],retained=new Set(),newStyles=[];
            const styles=[];doc.querySelectorAll('style[data-account-view-style],link[rel=stylesheet]').forEach(node=>{
                const href=node.tagName==='LINK'?new URL(node.getAttribute('href'),response.url).href:null;
                const existing=href?[...document.querySelectorAll('link[rel=stylesheet]')].find(s=>s.href===href):null;
                if(existing){retained.add(existing);return;}
                const copy=document.importNode(node,true);if(href)copy.href=href;copy.dataset.accountViewStyle='';
                // Tải CSS mới trước, chỉ bật lúc thay nội dung để trang cũ không nháy mất style.
                newStyles.push({node:copy,media:copy.getAttribute('media')});copy.media='not all';
                if(href)styles.push(new Promise((resolve,reject)=>{const timer=setTimeout(()=>reject(new Error('Stylesheet timeout')),12000);copy.onload=()=>{clearTimeout(timer);resolve();};copy.onerror=()=>{clearTimeout(timer);reject(new Error('Stylesheet unavailable'));};}));
                document.head.append(copy);
            });
            await Promise.all(styles);if(signal.aborted||ticket!==sequence)return;
            for(const dispose of disposers){try{dispose();}catch{}}disposers.clear();
            document.dispatchEvent(new CustomEvent('vynx:account-leaving'));
            if(push){history.replaceState({vynxAccount:true,scroll:[scrollX,scrollY]},'',location.href);history.pushState({vynxAccount:true,scroll:[0,0]},'',url.href);}
            document.title=doc.title;current.replaceWith(replacement);
            previousStyles.forEach(node=>{if(!retained.has(node))node.remove();});
            newStyles.forEach(({node,media})=>{if(media===null)node.removeAttribute('media');else node.setAttribute('media',media);});
            replacement.dataset.consoleMounted='';activeMenu(url);
            // Header, sidebar, chat và bộ thông báo không bị dựng lại khi đổi trang.
            document.querySelector('.pc-sidebar')?.classList.remove('mob-sidebar-active');
            document.querySelectorAll('.pc-menu-overlay').forEach(el=>el.remove());
            for(const script of scripts)await runScript(script,replacement);
            const focused=document.getElementById(decodeURIComponent(url.hash.slice(1)));
            if(focused){if(focused.matches('details'))focused.open=true;focused.scrollIntoView({block:'nearest'});}
            else window.scrollTo({left:scroll?.[0]??0,top:scroll?.[1]??0,behavior:'instant'});
            document.dispatchEvent(new CustomEvent('vynx:account-mounted',{detail:{url:url.href}}));status('');
        }catch(error){if(!signal.aborted&&ticket===sequence){document.dispatchEvent(new CustomEvent('vynx:navigation-fallback',{detail:{reason:error.message}}));location.assign(url.href);}}
        finally{if(ticket===sequence){current.removeAttribute('aria-busy');mounting=false;if(queued){const next=queued;queued=null;navigate(next.target,next.options);}}}
    }
    // Bắt ở capture vì menu con legacy có stopPropagation; không để link con lọt về tải nguyên trang.
    document.addEventListener('click',event=>{
        if(event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
        const anchor=event.target.closest('a[href]');if(anchor?.closest('[data-vynx-pagination]'))return;
        const url=eligible(anchor);if(!url)return;
        if(url.pathname===location.pathname&&url.search===location.search&&url.hash)return;
        event.preventDefault();navigate(url.href);
    },true);
    document.addEventListener('change',event=>{if(event.isTrusted&&event.target.matches('select'))edited.add(event.target);});
    window.addEventListener('popstate',event=>{if(event.state?.vynxAccount&&region(document)&&eligible({href:location.href,hasAttribute:()=>false,target:''})){event.stopImmediatePropagation();navigate(location.href,{push:false,force:true,scroll:event.state.scroll});}},true);
})();
