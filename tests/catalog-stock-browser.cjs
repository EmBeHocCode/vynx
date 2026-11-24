const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return[s.slice(0,i),s.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated loopback preview required');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(os.tmpdir(),'vynx-stock-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true}),errors=[];let checks=0;
 const check=(label,condition)=>{assert.ok(condition,label);checks++;console.log('PASS: '+label);};
 const login=async(name)=>{
  const context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage();
  page.on('pageerror',e=>errors.push(e.message));await page.goto(base+'/login');await page.locator('#username').fill(name);await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
  if(await page.locator('[data-console-policy-gate]').count()){await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});}
  return page;
 };
 try{
  const admin=await login('checkout-demo-8'),buyer=await login('checkout-demo-9');
  await admin.goto(base+'/cpanel/vps/plan');await admin.locator('a[href*="/cpanel/vps/plan/edit/"]').first().click();
  const vpsId=await admin.locator('[data-catalog-stock]').getAttribute('data-id');const vpsEdit=admin.url();
  const save=async(page,state,enabled)=>{
   const form=page.locator('[data-stock-form]');await form.locator('[name=stock_status]').selectOption(state);
   if(state==='out_of_stock'){await form.locator('[name=offer_enabled]').setChecked(enabled);if(enabled)await form.locator('[name=eta]').fill(new Date(Date.now()+31*3600000).toISOString().slice(0,16));}
   await form.locator('[name=note]').fill('Cập nhật tồn hàng để kiểm thử giao diện.');
   await form.locator('[type=submit]').click();await page.locator('[data-stock-message]').filter({hasText:'Đã lưu tình trạng hàng'}).waitFor();await page.waitForFunction(()=>!document.querySelector('[data-catalog-stock]')?.hasAttribute('aria-busy'));
  };
  let documents=0;admin.on('request',r=>{if(r.isNavigationRequest()&&r.resourceType()==='document')documents++;});const initialDocs=documents;
  await save(admin,'out_of_stock',true);check('Cpanel stock save does not reload the page',documents===initialDocs);
  await buyer.goto(base+'/vps?package='+vpsId);check('Sold-out VPS offers preorder, not immediate payment',await buyer.locator('[data-commerce-pay]').isDisabled()&&await buyer.locator('[data-commerce-buy]').isEnabled());
  if(await buyer.locator('#password').isVisible())await buyer.locator('#password').fill('');
  await buyer.locator('[data-commerce-buy]').click();await buyer.locator('[data-preorder-dialog]').waitFor({state:'visible'});
  check('Preorder dialog has product, ETA and deposit',await buyer.locator('[data-preorder-eta]').textContent()&&await buyer.locator('[data-preorder-deposit]').textContent());
  await buyer.locator('[data-preorder-consent]').check();await buyer.locator('[data-preorder-form] [type=submit]').click();await buyer.waitForURL('**/customer/orders/*');
  check('Preorder creates unpaid order, not a paid service',(await buyer.locator('[data-order-payment]').textContent()).includes('Chưa thanh toán'));
  await save(admin,'available',false);await buyer.goto(base+'/vps?package='+vpsId);
  check('Restocked VPS disables new preorder',await buyer.locator('[data-commerce-buy]').isDisabled()&&await buyer.locator('[data-commerce-pay]').isEnabled());
  await admin.goto(base+'/cpanel/hosting/package/edit/9001');await save(admin,'out_of_stock',true);
  await buyer.goto(base+'/hosting/9001');await buyer.locator('#domain').fill('stock-browser-'+Date.now()+'.example');
  check('Hosting follows the same stock/preorder rule',await buyer.locator('[data-commerce-pay]').isDisabled()&&await buyer.locator('[data-commerce-buy]').isEnabled());
  await buyer.locator('[data-commerce-buy]').click();await buyer.locator('[data-preorder-dialog]').waitFor({state:'visible'});await buyer.locator('[data-preorder-close]').click();
  await save(admin,'available',false);
  for(const theme of ['light','dark'])for(const width of [320,390,768,1440]){
   await admin.setViewportSize({width,height:1000});await admin.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   check('Stock form fits '+theme+' '+width,await admin.evaluate(()=>{const r=document.querySelector('[data-catalog-stock]').getBoundingClientRect();return r.left>=0&&r.right<=innerWidth+1&&document.documentElement.scrollWidth<=innerWidth+1;}));
   await admin.screenshot({path:path.join(output,'stock-'+theme+'-'+width+'.png'),fullPage:true});
  }
  let unread=1;await buyer.route('**/model/notifications',r=>r.fulfill({json:{status:'success',counts:{total:unread,ticket:0,forum:0},items:[]}}));
  await buyer.goto(base+'/vps?package='+vpsId);
  for(const theme of ['light','dark'])for(const width of [320,390,768,1440]){
   await buyer.setViewportSize({width,height:950});await buyer.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   for(const n of [1,9,99,100]){
    unread=n;await buyer.evaluate(()=>document.querySelector('[data-vynx-notifications]').dispatchEvent(new Event('show.bs.dropdown')));
    const expected=n>99?'99+':String(n);await buyer.waitForFunction(text=>{const b=document.querySelector('[data-notification-badge]');return b&&!b.hidden&&b.textContent===text;},expected);
    check('Notification count fully visible '+theme+' '+width+' '+expected,await buyer.evaluate(()=>{
     const badge=document.querySelector('[data-notification-badge]'),r=badge.getBoundingClientRect(),center=badge.parentElement.getBoundingClientRect();
     if(r.width<20||r.height<20||r.left<center.left-1||r.right>center.right+1||r.top<center.top-1||r.bottom>center.bottom+1)return false;
     for(let a=badge.parentElement;a&&a!==document.documentElement;a=a.parentElement){const s=getComputedStyle(a),b=a.getBoundingClientRect();if(/hidden|clip|auto|scroll/.test(s.overflowX)&&(r.left<b.left-1||r.right>b.right+1))return false;if(/hidden|clip|auto|scroll/.test(s.overflowY)&&(r.top<b.top-1||r.bottom>b.bottom+1))return false;}
     return true;
    }));
   }
   await buyer.locator('[data-vynx-notifications]').screenshot({path:path.join(output,'badge-'+theme+'-'+width+'.png')});
  }
  unread=0;await buyer.evaluate(()=>document.querySelector('[data-vynx-notifications]').dispatchEvent(new Event('show.bs.dropdown')));await buyer.locator('[data-notification-badge]').waitFor({state:'hidden'});check('Zero unread remains hidden',true);
  await admin.goto(vpsEdit);check('No JavaScript errors',errors.length===0);console.log('RESULT: '+checks+' checks; screenshots '+output);
 }catch(error){let i=0;for(const context of browser.contexts())for(const page of context.pages())await page.screenshot({path:path.join(output,'failure-'+i+++'.png'),fullPage:true}).catch(()=>{});throw error;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
