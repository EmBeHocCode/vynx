const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return [s.slice(0,i),s.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated loopback preview only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(os.tmpdir(),'vynx-direct-purchase-qa');fs.mkdirSync(output,{recursive:true});
let count=0;
function check(label,condition){assert.ok(condition,label);count++;console.log('PASS: '+label);}
(async()=>{
 assert.equal(await(await fetch(base+'/__health')).text(),'checkout-fixture');
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 const context=await browser.newContext({viewport:{width:1440,height:1000},extraHTTPHeaders:{'X-Vynx-Test-Control':'fixture'}});
 const page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));
 await page.route('**/*',route=>{const url=route.request().url(),host=new URL(url).hostname;return url.startsWith(base)||url.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(host)?route.continue():route.abort();});
 const login=async()=>{
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL(url=>['/home','/vps'].includes(url.pathname));
  if(await page.locator('[data-console-policy-gate]').count()){
   await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
   await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
  }
 };
 try{
  for(const route of ['/login','/register','/forgot-password']){
   await page.goto(base+route);check(route+' uses native cursor',await page.locator('script[src*="custom-cursor"],link[href*="custom-cursor"]').count()===0&&await page.locator('html').getAttribute('data-vynx-custom-cursor')==='off');
  }
  await login();
  await page.goto(base+'/home?tab=hosting');
  check('Server sidebar replaces two catalog links',await page.locator('.pc-sidebar [data-server-catalog]').count()===1&&await page.locator('.pc-sidebar a[href="/hosting"],.pc-sidebar a[href="/home?tab=vps"]').count()===0);
  check('Catalog offers Hosting and VPS tabs',await page.locator('.service-switch-sm').count()===2);
  await page.locator('[data-target=vps]').click();check('VPS tab switches in place',await page.locator('#vps').isVisible());
  for(const route of ['/home?tab=hosting','/home?tab=vps','/hosting/9001','/vps?package=900001']){
   await page.goto(base+route);await page.waitForFunction(()=>document.querySelector('[data-server-catalog]').closest('.pc-item').classList.contains('active'));
   check('Only Server is active on '+route,await page.locator('.pc-sidebar .pc-item.active > .pc-link').count()===1);
  }
  const hostingResponse=await page.goto(base+'/hosting');check('Old Hosting URL reaches shared catalog',hostingResponse.ok()&&new URL(page.url()).pathname==='/home'&&new URL(page.url()).searchParams.get('tab')==='hosting');
  const routes=['/customer/profile','/customer/security','/customer/payments','/customer/notifications','/customer/log','/customer/balance','/customer/orders','/customer/history/hosting','/customer/history/vps','/customer/invoice'];
  for(const theme of ['light','dark']){
   await page.evaluate(theme=>window.VynxTheme.apply(theme,true),theme);
   for(const route of routes){
    const response=await page.goto(base+route);check(theme+' '+route+' renders without PHP errors',response.ok()&&!/Fatal error|<b>Warning<\/b>/.test(await page.content()));
    await page.evaluate(theme=>window.VynxTheme.apply(theme,true),theme);
    check(theme+' '+route+' has no Cart menu',await page.locator('.pc-sidebar a[href*="/customer/cart"],.account-menu a[href*="/customer/cart"]').count()===0);
    if(['/customer/history/hosting','/customer/history/vps','/customer/invoice','/customer/orders'].includes(route)){
     check(theme+' '+route+' is in service management layout',await page.locator('.account-sidebar-column').count()===0&&await page.locator('.service-history-page').count()===1);
     await page.evaluate(()=>{for(const animation of document.getAnimations())animation.finish();});
     check(theme+' '+route+' stays beside sidebar',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1&&document.querySelector('.pc-content').getBoundingClientRect().left>=document.querySelector('.pc-sidebar').getBoundingClientRect().right-1));
    }
    if(route==='/customer/log'){
     const badge=page.locator('.vynx-ip-address').first();check(theme+' IP text exists',!!(await badge.textContent()).trim());
     const colors=await badge.evaluate(el=>({fg:getComputedStyle(el).color,bg:getComputedStyle(el).backgroundColor}));check(theme+' IP foreground differs from background',colors.fg!==colors.bg);
    }
    if(['/customer/log','/customer/history/hosting','/customer/history/vps','/customer/invoice'].includes(route))await page.screenshot({path:path.join(output,theme+'-'+route.split('/').pop()+'.png'),fullPage:true,animations:'disabled'});
   }
  }
  await page.setViewportSize({width:390,height:950});
  for(const theme of ['light','dark'])for(const route of ['/customer/history/hosting','/customer/history/vps','/customer/invoice']){
   await page.goto(base+route);await page.evaluate(t=>{window.VynxTheme.apply(t,true);for(const a of document.getAnimations())a.finish();},theme);
   check(theme+' '+route+' mobile has no page overflow',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
   await page.screenshot({path:path.join(output,'mobile-'+theme+'-'+route.split('/').pop()+'.png'),fullPage:true,animations:'disabled'});
  }
  await page.setViewportSize({width:1440,height:1000});
  for(const [route,match,expected] of [['/customer/invoice','Commerce','Commerce'],['/customer/history/vps','192.0.2.','192.0.2.']]){
   const missing='no-such-service-search-74291';await page.goto(base+route+'?q='+missing);
   check(route+' keeps server search field',await page.locator('input[name=q]').inputValue()===missing);
   check(route+' unmatched filter hides service rows',!(await page.locator('table tbody').innerText()).includes(expected));
   await page.goto(base+route+'?q='+encodeURIComponent(match));
   check(route+' matching filter returns owned records',(await page.locator('table tbody').innerText()).includes(expected));
  }
  await page.goto(base+'/customer/cart');check('Cart bookmark redirects to Orders',new URL(page.url()).pathname==='/customer/orders');
  await page.goto(base+'/vps?package=900001');
  check('Product has Payment and Preorder only',await page.locator('[data-commerce-pay]').count()===1&&await page.locator('[data-commerce-buy]').innerText()==='Đặt trước'&&await page.locator('[data-commerce-add]').count()===0);
  await page.locator('[data-commerce-pay]').click();await page.locator('[data-purchase-dialog]').waitFor({state:'visible'});
  check('Payment dialog offers Wallet and QR',await page.locator('[name=purchase_method]:not(:disabled)').count()===2);
  await page.screenshot({path:path.join(output,'payment-dialog-desktop.png'),fullPage:true});
  await page.locator('[data-purchase-consent]').check();await page.locator('[data-purchase-submit]').click();await page.waitForURL('**/customer/orders/*');
  const walletId=new URL(page.url()).pathname.split('/').pop();await page.locator('[data-order-payment]').filter({hasText:'Đã thanh toán'}).waitFor();check('Direct Wallet reaches paid Order',await page.locator('[data-order-payment]').innerText()==='Đã thanh toán');
  const token=await page.locator('[data-commerce]').getAttribute('data-token');
  const api=async(action,values={})=>{const res=await page.request.post(base+'/model/commerce',{form:{action,csrf_token:token,...values}});return res.json();};
  await page.goto(base+'/hosting/9001');await page.locator('#domain').fill('direct-browser-'+Date.now()+'.example');await page.locator('[data-commerce-pay]').click();await page.locator('[data-purchase-dialog]').waitFor({state:'visible'});await page.locator('[name=purchase_method][value=sepay]').check();await page.locator('[data-purchase-consent]').check();await page.locator('[data-purchase-submit]').click();await page.waitForURL('**/customer/orders/*');await page.locator('[data-payment-qr]').waitFor({state:'visible'});
  const qrId=new URL(page.url()).pathname.split('/').pop();const state=(await api('payment_status',{public_id:qrId})).data;
  check('Direct QR order is unpaid pending bank verification',state.payment_status==='unpaid'&&state.payments.some(p=>p.method==='sepay'&&p.status==='pending'));
  check('Wallet and QR purchases create different Orders',qrId!==walletId);
  for(const width of [320,390,768,1440]){
   await page.setViewportSize({width,height:950});await page.goto(base+'/vps?package=900001');
   await page.locator('[data-purchase-quantity]').fill('2');await page.locator('[data-commerce-pay]').click();await page.locator('[data-purchase-dialog]').waitFor({state:'visible'});
   check('Dialog and product fit '+width+'px',await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1&&document.querySelector('[data-purchase-dialog]').getBoundingClientRect().right<=innerWidth));
   await page.screenshot({path:path.join(output,'payment-'+width+'.png'),fullPage:true});await page.locator('[data-purchase-close]').click();
  }
  // Lỗi đặt trước vẫn nằm dưới hàng nút, không bóp mỗi nút thành một cột chữ.
  await page.route('**/model/commerce',async route=>{if(new URLSearchParams(route.request().postData()).get('action')==='preorder_quote')return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({status:'error',msg:'Đặt trước chưa sẵn sàng.'})});return route.continue();});
  await page.locator('[data-purchase-quantity]').fill('1');const before=await page.locator('.commerce-product-buttons').boundingBox();await page.locator('[data-commerce-buy]').click();await page.locator('[data-commerce-notice]').waitFor({state:'visible'});const after=await page.locator('.commerce-product-buttons').boundingBox();
  check('Preorder error does not shrink action row',Math.abs(before.width-after.width)<1&&Math.abs(before.height-after.height)<1);
  await page.screenshot({path:path.join(output,'preorder-unavailable.png'),fullPage:true});check('No browser JavaScript errors',errors.length===0);
  console.log('RESULT: '+count+'/'+count+' browser checks; screenshots '+output);
 }catch(error){await page.screenshot({path:path.join(output,'failure.png'),fullPage:true}).catch(()=>{});throw error;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
