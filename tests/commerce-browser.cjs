// Hồi quy Phase 1: giao diện mua trực tiếp/Orders, không thu tiền hoặc cấp dịch vụ.
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),os=require('node:os');
const args=Object.fromEntries(process.argv.slice(2).map(s=>{const i=s.indexOf('=');return[s.slice(0,i),s.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated loopback fixture only');
const {chromium}=require(args['--module']||'playwright');const output=path.join(os.tmpdir(),'vynx-commerce-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 assert.equal(await(await fetch(base+'/__health')).text(),'checkout-fixture');
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const page=await browser.newPage({viewport:{width:1440,height:950}});page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',route=>{const url=route.request().url(),host=new URL(url).hostname;return url.startsWith(base)||url.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(host)?route.continue():route.abort();});
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
  if(await page.locator('[data-console-policy-gate]').count()){await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});}
  for(const route of ['/vps?package=900001','/hosting/9001']){
   await page.goto(base+route);if(route.startsWith('/hosting/'))await page.locator('#domain').fill('phase1-owned.example');
   assert.equal(await page.locator('[data-commerce-add]').count(),0);assert.equal(await page.locator('[data-commerce-pay]').count(),1);assert.equal(await page.locator('[data-commerce-buy]').innerText(),'Đặt trước');
   await page.locator('[data-commerce-pay]').click();await page.locator('[data-purchase-dialog]').waitFor({state:'visible'});
   assert.equal(await page.locator('[name=purchase_method]:disabled').count(),2,'Phase 1 does not silently enable Payment');
   for(const theme of ['light','dark']){
    await page.evaluate(t=>window.VynxTheme.apply(t,false),theme);
    for(const width of [1440,390,320]){
     await page.setViewportSize({width,height:950});await page.waitForFunction(()=>document.documentElement.scrollWidth<=innerWidth+1);
     await page.screenshot({path:path.join(output,route.startsWith('/hosting/')?'hosting-'+theme+'-'+width+'.png':'vps-'+theme+'-'+width+'.png'),fullPage:true,animations:'disabled'});
    }
   }
   await page.locator('[data-purchase-close]').click();
  }
  await page.setViewportSize({width:1440,height:950});await page.goto(base+'/customer/cart');assert.equal(new URL(page.url()).pathname,'/customer/orders');
  assert.equal(await page.locator('.account-sidebar-column').count(),0);assert.equal(await page.locator('.pc-sidebar a[href*="/customer/cart"]').count(),0);
  const detail=page.locator('.commerce-order-row').first();assert.ok(await detail.count());await detail.click();await page.locator('[data-order-payment]').waitFor();assert.equal(await page.locator('[data-payment]').count(),0,'Payment remains OFF');
  await page.goto(base+'/customer/profile');assert.equal(await page.locator('.account-menu a[href*="/customer/cart"]').count(),0);
  assert.deepEqual(errors,[]);console.log('PASS: Phase 1 product dialogs, native methods locked, Orders, old Cart redirect, light/dark 320/390/1440; no payment actions');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
