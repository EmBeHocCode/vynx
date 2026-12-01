const assert=require('node:assert/strict');
const fs=require('node:fs');const path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(a=>{const i=a.indexOf('=');return [a.slice(0,i),a.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated fixture URL required');
const {chromium}=require(args['--module']||'playwright');
const out=path.join(require('node:os').tmpdir(),'vynx-ticket-google-theme-20261201');fs.mkdirSync(out,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 const staff=await browser.newContext({viewport:{width:1440,height:1000}});
 try{
  const p=await staff.newPage();p.on('pageerror',e=>errors.push(e.message));
  await p.goto(base+'/login');await p.locator('#username').fill('checkout-demo-8');await p.locator('#password').fill('Test-only-login-123!');
  await p.locator('#btnLoginPage').click();await p.waitForURL('**/vps?package=900001');
  await p.goto(base+'/customer/security');await p.locator('#google-account>summary').click();
  assert(await p.locator('#google-link-password').isVisible());
  for(const width of [1440,390,320]){await p.setViewportSize({width,height:900});await p.screenshot({path:path.join(out,'security-'+width+'.png'),fullPage:true,mask:[p.locator('.settings-mfa-qr'),p.locator('#secretKeyText')]});const size=await p.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,overflow:[...document.querySelectorAll('#google-account *')].filter(e=>e.getBoundingClientRect().right>innerWidth).map(e=>e.tagName+'.'+e.className)}));assert(size.scroll<=size.width+1,JSON.stringify(size));}
  await p.screenshot({path:path.join(out,'google-link-mobile.png'),fullPage:true,mask:[p.locator('.settings-mfa-qr'),p.locator('#secretKeyText')]});
  await p.setViewportSize({width:1440,height:1000});await p.goto(base+'/cpanel/settings');
  const select=p.locator('[name=default_theme]');await select.selectOption('light');
  await p.locator('form').filter({has:p.locator('[name=settings_group][value=general]')}).getByRole('button',{name:/Lưu/}).click();
  await p.waitForURL('**/cpanel/settings?tab=general');await p.locator('.swal2-title').filter({hasText:'Lưu thành công!'}).waitFor();
  assert.equal(await select.inputValue(),'light');
  await p.evaluate(()=>window.Swal&&window.Swal.close());
  for(const width of [1440,390,320]){await p.setViewportSize({width,height:900});await select.scrollIntoViewIfNeeded();assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));}
  await p.screenshot({path:path.join(out,'admin-default-theme-mobile.png')});
  const guest=await browser.newContext({extraHTTPHeaders:{'X-Vynx-Test-Control':'fixture'}}),g=await guest.newPage();g.on('pageerror',e=>errors.push(e.message));
  await g.goto(base+'/login');assert.equal(await g.evaluate(()=>document.documentElement.dataset.theme),'light');
  await g.evaluate(()=>localStorage.setItem('vynx-theme','dark'));await g.reload();assert.equal(await g.evaluate(()=>document.documentElement.dataset.theme),'dark');
  console.log('PASS: Admin default saved; new guest uses light, existing dark preference preserved');
  const start=await guest.request.get(base+'/login/google',{maxRedirects:0});const state=new URL(start.headers().location,base).searchParams.get('state');
  const result=await guest.request.get(base+'/login/google?state='+state+'&code=notice',{maxRedirects:0});assert.equal(result.status(),303);
  await g.goto(base+'/login');assert(await g.getByRole('status').filter({hasText:'liên kết một lần'}).isVisible());
  for(const theme of ['light','dark']){
   await g.evaluate(t=>window.VynxTheme.apply(t,true),theme);
   for(const width of [1440,390,320]){await g.setViewportSize({width,height:900});assert(await g.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));}
   await g.screenshot({path:path.join(out,'google-notice-'+theme+'.png'),fullPage:true});
  }
  for(const theme of ['light','dark']){
   await g.evaluate(t=>localStorage.setItem('vynx-theme',t),theme);await g.goto(base+'/');await g.locator('[data-vynx-entrance]').waitFor({state:'hidden'});
   assert.equal(await g.locator('#console-preview').count(),0);assert(!(await g.content()).includes('console-management-demo.webp'));
   assert.equal(await g.evaluate(()=>document.documentElement.dataset.landingTheme),theme);
   for(const width of [1440,390,320]){await g.setViewportSize({width,height:900});await g.waitForTimeout(150);assert(await g.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));}
   await g.screenshot({path:path.join(out,'landing-'+theme+'-mobile.png')});
  }
  const blocked=await browser.newContext();await blocked.addInitScript(()=>{Storage.prototype.getItem=function(){throw new Error('fixture blocked storage');};});
  const b=await blocked.newPage();await b.goto(base+'/login');assert.equal(await b.evaluate(()=>document.documentElement.dataset.theme),'light');
  assert.deepEqual(errors,[]);console.log('PASS: Google link/notice, admin settings and landing fit 320/390/1440px; light/dark and blocked storage; no page errors');
  console.log('Screenshots: '+out);
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
