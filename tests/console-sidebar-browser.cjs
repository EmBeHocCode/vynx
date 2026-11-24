const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return[s.slice(0,i),s.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Loopback fixture required');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(os.tmpdir(),'vynx-sales-console-qa');fs.mkdirSync(output,{recursive:true});
let count=0;const check=(label,ok)=>{assert.ok(ok,label);count++;console.log('PASS: '+label);};
(async()=>{
 assert.equal(await(await fetch(base+'/__health')).text(),'checkout-fixture');
 const browser=await chromium.launch({channel:'msedge',headless:true}),errors=[];
 const context=await browser.newContext({viewport:{width:1440,height:1000},extraHTTPHeaders:{'X-Vynx-Test-Control':'fixture'}}),page=await context.newPage();
 page.on('pageerror',e=>errors.push(e.message));
 page.on('console',msg=>{if(msg.text().startsWith('NAV_FALLBACK'))console.log(msg.text());});
 await page.addInitScript(()=>document.addEventListener('vynx:navigation-fallback',event=>console.debug('NAV_FALLBACK '+event.detail.reason)));
 await page.addInitScript(()=>{const start=window.setInterval,stop=window.clearInterval;window.__intervals=new Map();window.setInterval=(fn,ms,...args)=>{const id=start(fn,ms,...args);window.__intervals.set(id,fn?.name||'anonymous');return id;};window.clearInterval=id=>{window.__intervals.delete(id);return stop(id);};});
 await page.route('**/*',r=>{const u=r.request().url(),h=new URL(u).hostname;return u.startsWith(base)||u.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(h)?r.continue():r.abort();});
 try{
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL(u=>['/vps','/home'].includes(u.pathname));
  if(await page.locator('[data-console-policy-gate]').count()){await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});}
  await page.goto(base+'/customer/profile');await page.evaluate(()=>{window.__consoleKeep='kept';window.__sidebar=document.querySelector('.pc-sidebar');window.__mounts=0;document.addEventListener('vynx:account-mounted',()=>window.__mounts++);});
  const documents=[];page.on('request',r=>{if(r.resourceType()==='document')documents.push(r.url());});
  const navigate=async route=>{
   const mounts=await page.evaluate(()=>window.__mounts);
   const anchor=page.locator('.pc-sidebar a.pc-link[href="'+route+'"]');
   if(!await anchor.isVisible())await anchor.evaluate(el=>el.closest('.pc-hasmenu')?.querySelector(':scope > .pc-link').click());
   await anchor.click();await page.waitForURL(base+route);await page.waitForFunction(n=>window.__mounts>n,mounts);
   check('Same document/sidebar '+route,await page.evaluate(()=>window.__consoleKeep==='kept'&&window.__sidebar===document.querySelector('.pc-sidebar')));
   check('No PHP error '+route,!/Fatal error|Uncaught (Error|Exception)|<b>Warning<\/b>/.test(await page.content()));
   check('Forum timer lifecycle '+route,await page.evaluate(expected=>[...window.__intervals.values()].filter(name=>name==='syncForum').length===expected,route==='/forum'?1:0));
  };
  for(const route of ['/home','/home?tab=hosting','/forum','/cronjob','/customer/orders','/customer/history/hosting','/customer/history/vps','/customer/history/cronjob','/customer/invoice','/customer/payments','/customer/affiliate','/customer/security','/customer/ticket','/customer/profile'])await navigate(route);
  check('Sidebar clicks make zero document requests',documents.length===0);
  let mounts=await page.evaluate(()=>window.__mounts);await page.goBack();await page.waitForFunction(n=>window.__mounts>n,mounts);check('Back preserves shell',await page.evaluate(()=>window.__consoleKeep==='kept'));
  mounts=await page.evaluate(()=>window.__mounts);await page.goForward();await page.waitForURL(base+'/customer/profile');await page.waitForFunction(n=>window.__mounts>n,mounts);check('Forward preserves shell',await page.evaluate(()=>window.__consoleKeep==='kept'));
  let held=false;
  await page.evaluate(()=>{window.__styleOldView=document.querySelector('.pc-container');window.__oldColor=getComputedStyle(document.querySelector('.account-sidebar')).color;});
  await page.route('**/assets/css/forum.css*',async r=>{await new Promise(resolve=>setTimeout(resolve,500));held=await page.evaluate(()=>window.__styleOldView===document.querySelector('.pc-container')&&!!document.querySelector('.account-sidebar')&&getComputedStyle(document.querySelector('.account-sidebar')).color===window.__oldColor);await r.continue();});
  await navigate('/forum');check('Slow stylesheet keeps previous content and colors',held);await page.unroute('**/assets/css/forum.css*');await navigate('/home?tab=hosting');
  mounts=await page.evaluate(()=>window.__mounts);await page.evaluate(()=>{document.querySelector('.pc-sidebar a[href="/home"]').click();document.querySelector('[data-server-catalog]').click();});await page.waitForFunction(n=>window.__mounts>n&&location.search==='?tab=hosting',mounts);check('Rapid menu clicks keep latest destination',await page.evaluate(()=>window.__consoleKeep==='kept'));
  for(let i=0;i<2;i++){await navigate('/forum');await navigate('/home?tab=hosting');await page.locator('[data-target=vps]').click();check('Catalog tabs remount '+i,await page.locator('#vps').isVisible());}
  await page.locator('[data-target=hosting]').click();
  for(const [theme,width] of [['light',1440],['dark',1440],['light',390],['dark',390]]){
   await page.setViewportSize({width,height:950});await page.evaluate(t=>window.VynxTheme.apply(t,true),theme);check('Catalog fits '+theme+' '+width,await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
   await page.screenshot({path:path.join(output,'catalog-'+theme+'-'+width+'.png'),fullPage:true,animations:'disabled'});
  }
  check('No duplicate-script browser errors',errors.length===0);
  await page.locator('#mobile-collapse').click();await navigate('/customer/orders');
  check('Mobile sidebar closes after navigation',!await page.locator('.pc-sidebar').evaluate(el=>el.classList.contains('mob-sidebar-active')));
  check('Mobile navigation does not overflow',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  const adminContext=await browser.newContext({viewport:{width:1440,height:1000}}),admin=await adminContext.newPage();
  await admin.goto(base+'/login');await admin.locator('#username').fill('checkout-demo-8');await admin.locator('#password').fill('Test-only-login-123!');await admin.locator('#btnLoginPage').click();await admin.waitForURL(u=>['/vps','/home'].includes(u.pathname));
  await admin.goto(base+'/cpanel/services/mode');check('Admin has both modes',await admin.locator('[name=sales_mode]').count()===2);
  check('Hosting and VPS nested under one group',await admin.locator('[data-admin-service-group] a[href="/cpanel/hosting/package"]').count()===1&&await admin.locator('[data-admin-service-group] a[href="/cpanel/vps/plan"]').count()===1);
  await admin.screenshot({path:path.join(output,'admin-modes.png'),fullPage:true,animations:'disabled'});
  await admin.goto(base+'/cpanel/vps/plan');check('VPS catalog has working edit links',await admin.locator('a[href^="/cpanel/vps/plan/edit/"]').count()>0);
  await admin.locator('a[href^="/cpanel/vps/plan/edit/"]').first().click();await admin.locator('[data-vps-editor]').waitFor();check('VPS edit form renders',await admin.locator('[name=note]').isVisible());
  await admin.screenshot({path:path.join(output,'admin-vps-edit.png'),fullPage:true,animations:'disabled'});
  console.log('RESULT: '+count+'/'+count+' checks; '+output);await adminContext.close();
 }catch(e){await page.screenshot({path:path.join(output,'failure.png'),fullPage:true}).catch(()=>{});throw e;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
