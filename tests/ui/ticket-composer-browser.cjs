'use strict';
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const {spawnSync} = require('node:child_process');
const root = path.resolve(__dirname,'..');
const assets = 'frontend/public/assets/';
// Four positional paths: customer PHP, admin PHP, composer JS, composer CSS.
// CLI roots have matching VYNX_QA_*_ROOT env vars; baseline is optional.
const argv=process.argv.slice(2), positional=[] , flags={};
if(argv.includes('--help')) {console.log('node test-browser.cjs [CUSTOMER_PHP ADMIN_PHP HELPER_JS HELPER_CSS] [--candidate-root DIR] [--repo-root DIR] [--assets-root DIR] [--baseline-root DIR|none] [--out DIR]\nEnv: VYNX_QA_CANDIDATE_ROOT, VYNX_QA_REPO_ROOT, VYNX_QA_ASSETS_ROOT, VYNX_QA_BASELINE_ROOT, VYNX_QA_OUT, VYNX_PHP_BINARY, VYNX_PLAYWRIGHT_PATH');process.exit(0);}
for(let i=0;i<argv.length;i++) {
    if(argv[i].startsWith('--')) {assert.ok(['--candidate-root','--repo-root','--assets-root','--baseline-root','--out'].includes(argv[i]));const key=argv[i];flags[key]=argv[++i];assert.ok(flags[key],'Missing path value');}
    else positional.push(argv[i]);
}
assert.ok(positional.length===0||positional.length===4,'Supply exactly four file paths or use candidate defaults');
const repo=path.resolve(flags['--repo-root']||process.env.VYNX_QA_REPO_ROOT||process.cwd());
const candidate=path.resolve(flags['--candidate-root']||process.env.VYNX_QA_CANDIDATE_ROOT||(fs.existsSync(path.join(root,'candidate'))?path.join(root,'candidate'):repo));
const sourcePaths=positional.length?positional:[path.join(candidate,'frontend/pages/support/view.php'),path.join(candidate,'frontend/pages/admin/ticket/view.php'),path.join(candidate,assets,'js/ticket-composer-ui.js'),path.join(candidate,assets,'css/ticket-composer-ui.css')];
const assetsRoot=flags['--assets-root']||process.env.VYNX_QA_ASSETS_ROOT||path.join(repo,assets);
const baselineArg=flags['--baseline-root']||process.env.VYNX_QA_BASELINE_ROOT||(fs.existsSync(path.join(root,'baseline'))?path.join(root,'baseline'):null);
const baselineRoot=baselineArg==='none'?null:baselineArg;
const outputRoot=flags['--out']||process.env.VYNX_QA_OUT||fs.mkdtempSync(path.join(os.tmpdir(),'vynx-ticket-composer-'));
const phpBinary=process.env.VYNX_PHP_BINARY||'php';
const {chromium}=require(process.env.VYNX_PLAYWRIGHT_PATH||'playwright');
fs.mkdirSync(outputRoot,{recursive:true});
if(fs.existsSync(path.join(outputRoot,'result.json'))) {
    const history=path.join(outputRoot,`historical-${Date.now()}`);fs.mkdirSync(history);
    for(const name of fs.readdirSync(outputRoot))if(/\.(png|html)$|^(?:result|visual-review|prior-result-.*)\.json$/.test(name))fs.copyFileSync(path.join(outputRoot,name),path.join(history,name));
}
const sha = b=>crypto.createHash('sha256').update(b).digest('hex');
const read = p=>fs.readFileSync(p,'utf8');
const helper = read(sourcePaths[2]);
const css = read(sourcePaths[3]);
const linkHelper = read(path.join(assetsRoot,'js/customer-message-links.js'));
const checks=[], findings=[], pages=[], errors=[], screenshots=[];
const check = (name,value,detail)=>{checks.push({name,pass:!!value,...(detail===undefined?{}:{detail})}); if(!value) findings.push({name,detail});};
const reportPath = path.join(outputRoot,'result.json');
if(fs.existsSync(reportPath))fs.copyFileSync(reportPath,path.join(outputRoot,`prior-result-${Date.now()}.json`));
const inputs = {};
const hook = /^<link rel="stylesheet" href="[^\r\n]*ticket-composer-ui\.css[^\r\n]*\r?\n<script(?: data-account-script)? src="[^\r\n]*ticket-composer-ui\.js[^\r\n]*\r?\n/gm;
for (const role of ['customer','admin']) {
    const relative = role==='admin'?'frontend/pages/admin/ticket/view.php':'frontend/pages/support/view.php';
    const before = baselineRoot?read(path.join(baselineRoot,relative)):null;
    const after = read(sourcePaths[role==='admin'?1:0]);
    const inline = s=>[...s.matchAll(/<script(?: data-account-script)?>([\s\S]*?)<\/script>/g)].map(x=>x[1]);
    if(before!==null){check(role+': only two asset hooks changed',after.replace(hook,'')===before);check(role+': inline send/poll JS byte-identical',JSON.stringify(inline(before))===JSON.stringify(inline(after)));}
    inputs[relative]={before:before===null?null:sha(before),after:sha(after),sourceComparison:before===null?'NOT_RUN_NO_BASELINE':'RUN',inlineHashes:inline(after).map(sha)};
}
for(const [i,p] of ['js/ticket-composer-ui.js','css/ticket-composer-ui.css'].entries()) inputs[assets+p]={after:sha(fs.readFileSync(sourcePaths[i+2]))};
const localStyles = ['css/style.css','css/style-preset.css','css/vynx-shadcn.css','css/ticket-chat.css','css/customer-message-links.css'];
const styles = localStyles.map(p=>{const b=fs.readFileSync(path.join(assetsRoot,p));inputs[assets+p]={localStyle:sha(b)};return b.toString();}).join('\n');
inputs[assets+'js/customer-message-links.js']={localSource:sha(linkHelper)};
function render(role,status='open') {
    const p=sourcePaths[role==='admin'?1:0];
    const r=spawnSync(phpBinary,['-n','-d','memory_limit=32M',path.join(__dirname,'ticket-composer-render.php'),p,role,status],{encoding:'utf8',windowsHide:true,maxBuffer:2e6});
    assert.equal(r.status,0,r.stderr);return JSON.parse(r.stdout);
}
const fixtures={customer:render('customer'),admin:render('admin'),closed:render('customer','closed')};
const fixtureCss = `body{margin:0}.pc-container,.main-content{margin:0!important;min-height:0!important;padding:16px!important}.pc-content{padding:0!important}.container-fluid{max-width:1100px;margin:auto;padding:0 4px}.row{--bs-gutter-x:16px}.ticket-detail-page .col-lg-8{width:100%}@media(max-width:767px){.pc-container,.main-content{padding:8px!important}}`;
function instruments() {
    window.Q={requests:[],active:new Map(),next:1,errors:[],timersCreated:0,inputEvents:0,posts:0};
    window.addEventListener('error',e=>Q.errors.push(e.message));
    window.setTimeout=(fn,ms=0)=>{const id=Q.next++;Q.active.set(id,{fn,ms,type:'timeout'});Q.timersCreated++;return id;};
    window.clearTimeout=id=>Q.active.delete(id);
    window.setInterval=(fn,ms=0)=>{const id=Q.next++;Q.active.set(id,{fn,ms,type:'interval'});Q.timersCreated++;return id;};
    window.clearInterval=window.clearTimeout;
    Q.tick=ms=>{for(const [id,t] of [...Q.active])if(t.ms<=ms){if(t.type==='timeout')Q.active.delete(id);t.fn();}};
    const fakeRequest = data=>{
        const request={data,doneCallbacks:[],alwaysCallbacks:[],failCallbacks:[],aborted:false,
            done(fn){this.doneCallbacks.push(fn);return this;},always(fn){this.alwaysCallbacks.push(fn);return this;},fail(fn){this.failCallbacks.push(fn);return this;},
            resolve(res){this.doneCallbacks.forEach(fn=>fn(res));this.alwaysCallbacks.forEach(fn=>fn());},
            abort(){this.aborted=true;this.alwaysCallbacks.forEach(fn=>fn());}};
        Q.requests.push(request);return request;
    };
    window.$=selector=>({val(v){const node=document.querySelector(selector);if(v===undefined)return node?.value;if(node)node.value=v;}});
    $.ajax=options=>fakeRequest(options.data);
    $.post=(url,data,fn)=>{const r=fakeRequest(data);r.done(fn);return r;};
    window.csrf_token='SYNTHETIC_ONLY';window.Swal={fire:()=>({then:()=>{}})};
    window.showMessage=()=>{};
}
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 let blocked=0, unexpected=0;
 async function open(role,width=390,theme='light',enhanced=true,status='open',touch=false){
    const context=await browser.newContext({viewport:{width,height:1000},hasTouch:touch,isMobile:touch,colorScheme:theme,serviceWorkers:'block'});
    await context.route('**/*',route=>{blocked++;route.abort();});
    const page=await context.newPage();
    page.on('pageerror',err=>errors.push({role,width,message:err.message}));
    await page.goto('about:blank');
    const f=status==='closed'?fixtures.closed:fixtures[role];
    const html=`<html data-theme="${theme}" data-pc-theme="${theme}" lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><base href="https://vynxcloud.me/"><style>${styles}\n${fixtureCss}\n${enhanced?css:''}</style></head><body data-pc-theme="${theme}">${f.html}</body></html>`;
    await page.setContent(html);
    if(enhanced&&width===1440&&theme==='light'&&status==='open') {
        const csp=`<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; base-uri https://vynxcloud.me; form-action 'none'">`;
        const scripts=`<script>(${instruments.toString()})();<\/script><script>${linkHelper}<\/script><script>${helper}<\/script><script>${f.script}<\/script>`;
        fs.writeFileSync(path.join(outputRoot,`${role}-readable-fixture.html`),html.replace('<head>','<head>'+csp).replace('</body>',scripts+'</body>'));
    }
    await page.evaluate(instruments);
    await page.addScriptTag({content:linkHelper});
    if(enhanced)await page.addScriptTag({content:helper});
    await page.addScriptTag({content:f.script});
    await page.evaluate(()=>document.querySelector('#tk_reply')?.addEventListener('input',()=>Q.inputEvents++));
    return {page,context};
 }
 try {
 for(const role of ['customer','admin']) {
  const {page,context}=await open(role);
  const prefix=role+': ';
  check(prefix+'suggestion count',await page.locator('.ticket-suggestion').count()===(role==='admin'?4:6));
  await page.locator('.ticket-suggestion').first().click();
  check(prefix+'empty composer filled',!!await page.locator('#tk_reply').inputValue());
  check(prefix+'no automatic send',await page.evaluate(()=>Q.requests.length===0));
  check(prefix+'one input event',await page.evaluate(()=>Q.inputEvents===1));
  await page.locator('#tk_reply').fill('Bản nháp nguyên vẹn');
  await page.locator('.ticket-suggestion').nth(1).click();
  check(prefix+'draft preserved',await page.locator('#tk_reply').inputValue()==='Bản nháp nguyên vẹn');
  check(prefix+'draft feedback',await page.locator('.ticket-composer-feedback').innerText()==='Bạn đang có nội dung chưa gửi.');
  await page.locator('#tk_reply').fill('');
  await page.locator('#tk_reply').evaluate(n=>n.disabled=true);
  await page.locator('.ticket-suggestion').first().click();
  check(prefix+'disabled composer untouched',await page.locator('#tk_reply').inputValue()==='');
  await page.locator('#tk_reply').evaluate(n=>{n.disabled=false;n.readOnly=true;});
  await page.locator('.ticket-suggestion').first().click();
  check(prefix+'readonly composer untouched',await page.locator('#tk_reply').inputValue()==='');
  await page.locator('#tk_reply').evaluate(n=>n.readOnly=false);
  const timers=await page.evaluate(()=>({created:Q.timersCreated,active:Q.active.size,requests:Q.requests.length}));
  await page.addScriptTag({content:helper});
  check(prefix+'double load no duplicate UI',await page.locator('.ticket-suggestion-rail').count()===1);
  check(prefix+'double load no extra timer/request',JSON.stringify(timers)===JSON.stringify(await page.evaluate(()=>({created:Q.timersCreated,active:Q.active.size,requests:Q.requests.length}))));
  await page.locator('.ticket-suggestion').first().focus();
  await page.keyboard.press('End');
  check(prefix+'keyboard End focuses last',await page.locator('.ticket-suggestion').last().evaluate(n=>n===document.activeElement));
  check(prefix+'keyboard scrolls focused chip into rail',await page.locator('.ticket-suggestion').last().evaluate(n=>{const p=n.parentElement.getBoundingClientRect(),r=n.getBoundingClientRect();return r.right<=p.right+2&&r.left>=p.left-2;}));
  await page.keyboard.press('Home');await page.keyboard.press('ArrowRight');
  check(prefix+'keyboard right focus',await page.locator('.ticket-suggestion').nth(1).evaluate(n=>n===document.activeElement));
  await page.locator('.ticket-suggestion-rail').evaluate(n=>n.scrollLeft=0);
  const box=await page.locator('.ticket-suggestion').first().boundingBox();
  await page.mouse.move(box.x+box.width-10,box.y+box.height/2);
  await page.mouse.down();await page.mouse.move(box.x-65,box.y+box.height/2,{steps:14});await page.mouse.up();
  check(prefix+'mouse drag scrolls rail',await page.locator('.ticket-suggestion-rail').evaluate(n=>n.scrollLeft>20));
  check(prefix+'mouse drag does NOT fill composer',await page.locator('#tk_reply').inputValue()==='');
  await page.evaluate(()=>Q.tick(0));
  await page.locator('.ticket-suggestion').last().click();
  check(prefix+'normal click after drag works',!!await page.locator('#tk_reply').inputValue());
  await page.locator('#tk_reply').fill('');
  if(role==='customer') {
    check(prefix+'related links initially collapsed',!await page.locator('.ticket-related-links').evaluate(n=>n.open));
    await page.locator('.ticket-related-links summary').click();
    const links=await page.locator('.ticket-related-nav a').evaluateAll(ns=>ns.map(n=>n.getAttribute('href')));
    check(prefix+'only three reviewed relative same-origin links',JSON.stringify(links)===JSON.stringify(['/customer/orders','/customer/history/vps','/customer/history/hosting']));
    check(prefix+'links resolve to original same origin',await page.locator('.ticket-related-nav a').evaluateAll(ns=>ns.every(n=>new URL(n.href).origin==='https://vynxcloud.me')));
    await page.evaluate(()=>document.querySelector('.ticket-related-nav').addEventListener('click',e=>{e.preventDefault();window.Q.clickedRoute=e.target.closest('a')?.pathname;}));
    await page.locator('.ticket-related-nav a').first().click();
    check(prefix+'orders navigation target retained without real HTTP',await page.evaluate(()=>Q.clickedRoute==='/customer/orders'));
  } else {
    check(prefix+'sidebar initially collapsed',!await page.locator('.ticket-extra-info').evaluate(n=>n.open));
    check(prefix+'sidebar cards retained',await page.locator('.ticket-extra-info .card').count()===2);
    check(prefix+'send and close controls retained outside collapse',await page.locator('#ticketSendButton').isVisible()&&await page.locator('button[onclick="adminCloseTicket()"]').isVisible());
    await page.locator('.ticket-extra-info summary').click();
    check(prefix+'existing customer link reachable',await page.locator('.ticket-extra-info a[href="/cpanel/user/edit/7"]').isVisible());
  }
  await page.evaluate(()=>{Q.tick(5000);Q.requests.at(-1).resolve({status:'success',ticket_status:'open',replies:[{id:3,ticket_id:901,user_id:8,is_admin:1,sender_name:'<img src=x onerror="window.XSS=1">',message:'<img src=x onerror="window.XSS=1"> [x](javascript:alert(1)) https://vynxcloud.me/customer/orders',created_at:'12:06'}]});});
  check(prefix+'actual polling appends once',await page.locator('[data-reply-id="3"]').count()===1);
  check(prefix+'XSS stays text',await page.locator('[data-reply-id="3"] .ticket-bubble-text img').count()===0&&await page.evaluate(()=>!window.XSS));
  check(prefix+'safe link renderer unaffected',await page.locator('[data-reply-id="3"] .ticket-bubble-text a').evaluateAll(ns=>ns.length===1&&ns[0].href==='https://vynxcloud.me/customer/orders'));
  check(prefix+'unsafe Markdown href remains text',await page.locator('[data-reply-id="3"] .ticket-bubble-text').innerText().then(t=>t.includes('javascript:alert(1)')));
  const rawCopy=await page.evaluate(()=>{
    const n=document.querySelector('[data-reply-id="3"] .ticket-bubble-text');
    const selection=getSelection(),range=document.createRange();range.selectNodeContents(n);selection.removeAllRanges();selection.addRange(range);
    const clipboardData=new DataTransfer();const event=new ClipboardEvent('copy',{bubbles:true,cancelable:true,clipboardData});n.dispatchEvent(event);return clipboardData.getData('text/plain');
  });
  check(prefix+'full-message copy preserves exact raw text',rawCopy==='<img src=x onerror="window.XSS=1"> [x](javascript:alert(1)) https://vynxcloud.me/customer/orders');
  const beforeRequests=await page.evaluate(()=>Q.requests.length);
  await page.evaluate(()=>document.dispatchEvent(new Event('vynx:account-leaving')));
  await page.locator('.ticket-suggestion').first().click();
  check(prefix+'leaving removes suggestion listeners',await page.locator('#tk_reply').inputValue()==='');
  if(role==='customer') {
    await page.evaluate(()=>Q.tick(30000));
    check(prefix+'leaving stops existing customer polling',await page.evaluate(n=>Q.requests.length===n,beforeRequests));
  }
  await context.close();
 }
 // Native touch dispatch, not synthetic pointer events.
 const {page:touch,context:tc}=await open('customer',390,'light',true,'open',true);
 const rail=touch.locator('.ticket-suggestion-rail');const b=await rail.boundingBox();
 const cdp=await tc.newCDPSession(touch);
 await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:b.x+b.width-35,y:b.y+b.height/2}]});
 for(let i=1;i<=8;i++){
    await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:b.x+b.width-35-i*22,y:b.y+b.height/2}]});
    await touch.waitForTimeout(25);
 }
 await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
 await touch.waitForTimeout(150);
 const touchMetrics=await rail.evaluate(n=>({scrollLeft:n.scrollLeft,scrollWidth:n.scrollWidth,width:n.clientWidth,viewport:innerWidth}));
 check('customer: native touch scroll',touchMetrics.scrollLeft>20,touchMetrics);
 check('customer: touch scrolling no composer fill',await touch.locator('#tk_reply').inputValue()==='');
 await tc.close();
 const closed=await open('customer',390,'light',true,'closed');
 check('closed customer: no composer/suggestions',await closed.page.locator('#tk_reply,.ticket-suggestion,.ticket-related-links').count()===0);
 check('closed customer: original closed message retained',await closed.page.locator('.ticket-closed-footer').isVisible());
 await closed.context.close();
 // Compare baseline and enhanced lifecycle with the real polling script and fake clock.
 for(const role of ['customer','admin']) {
    const stats=[];
    for(const enhanced of [false,true]) {
        const f=await open(role,390,'light',enhanced);
        stats.push(await f.page.evaluate(()=>{Q.tick(5000);Q.requests.at(-1).resolve({status:'success',ticket_status:'open',replies:[]});return {requests:Q.requests.length,timersCreated:Q.timersCreated,active:[...Q.active.values()].map(t=>({ms:t.ms,type:t.type}))};}));
        await f.context.close();
    }
    check(role+': no added polling request/timer vs baseline',JSON.stringify(stats[0])===JSON.stringify(stats[1]),stats);
 }
 for(const role of ['customer','admin'])for(const width of [1440,390,320])for(const theme of ['light','dark']) {
    const f=await open(role,width,theme);
    const palette=await f.page.evaluate(()=>{
        const probe=document.createElement('span');document.body.append(probe);
        const token=name=>{probe.style.color=`var(${name})`;return getComputedStyle(probe).color;};
        const button=getComputedStyle(document.querySelector('.ticket-suggestion')),bubble=getComputedStyle(document.querySelector('.ticket-message.is-own .ticket-bubble'));
        const result={background:button.backgroundColor,foreground:button.color,border:button.borderTopColor,primary:bubble.backgroundColor,cardToken:token('--card'),foregroundToken:token('--foreground'),borderToken:token('--border'),primaryToken:token('--primary')};probe.remove();return result;
    });
    for(const [actual,expected] of [['background','cardToken'],['foreground','foregroundToken'],['border','borderToken'],['primary','primaryToken']])check(`${role}/${width}/${theme}: ${actual} inherits site token`,palette[actual]===palette[expected],palette);
    const measures=await f.page.evaluate(()=>({scroll:document.documentElement.scrollWidth,client:document.documentElement.clientWidth,rail:document.querySelector('.ticket-suggestion-rail').clientWidth,tools:document.querySelector('.ticket-composer-tools').clientWidth,buttons:[...document.querySelectorAll('.ticket-suggestion')].map(n=>({h:n.getBoundingClientRect().height,w:n.getBoundingClientRect().width}))}));
    check(`${role}/${width}/${theme}: no page horizontal overflow`,measures.scroll<=measures.client+1,measures);
    check(`${role}/${width}/${theme}: mobile touch targets`,width>767||measures.buttons.every(b=>b.h>=44));
    check(`${role}/${width}/${theme}: rail constrained`,measures.rail<=measures.tools+1);
    const filename=`${role}-${width}-${theme}.png`;await f.page.screenshot({path:path.join(outputRoot,filename),fullPage:true});screenshots.push(filename);
    // Change tokens only after the screenshot so site transitions cannot tint evidence.
    await f.page.evaluate(()=>document.documentElement.style.setProperty('--primary','rgb(18, 163, 123)'));
    await f.page.locator('.ticket-suggestion').first().hover();
    check(`${role}/${width}/${theme}: dynamic primary inheritance`,await f.page.evaluate(()=>getComputedStyle(document.querySelector('.ticket-message.is-own .ticket-bubble')).backgroundColor==='rgb(18, 163, 123)'&&getComputedStyle(document.querySelector('.ticket-suggestion')).borderTopColor==='rgb(18, 163, 123)'));
    pages.push({role,width,theme,measures,palette});await f.context.close();
 }
 check('no JavaScript errors',errors.length===0,errors);
 check('helper contains no fetch/ajax/interval/network creation',!/(?:\bfetch\s*\(|\$\.(?:ajax|post)\s*\(|setInterval\s*\(|XMLHttpRequest|WebSocket)/.test(helper));
 } finally {await browser.close();}
 const result={status:findings.length?'FAIL':'PASS',checks:checks.length,passed:checks.filter(c=>c.pass).length,findings,assertions:checks,inputs,sourcePaths,assetsRoot,baselineRoot,pages,screenshots,errors,harnessHashes:{'test-browser.cjs':sha(fs.readFileSync(__filename)),'render.php':sha(fs.readFileSync(path.join(__dirname,'ticket-composer-render.php')))},network:{allBrowserRequestsAborted:true,blockedRequests:blocked,realHttpRequests:0,modelCalls:0,databaseCalls:0},scope:'Synthetic source-template and actual inline polling/DOM helper; no application bootstrap, authenticated E2E, production or live transport'};
 fs.writeFileSync(reportPath,JSON.stringify(result,null,2)+'\n');console.log(JSON.stringify({status:result.status,checks:result.checks,passed:result.passed,findings,reportPath,screenshots:screenshots.length}));
 process.exitCode=findings.length?1:0;
})().catch(error=>{fs.writeFileSync(path.join(outputRoot,'harness-error.json'),JSON.stringify({error:error.stack,checks,findings},null,2));console.error(error);process.exitCode=2;});
