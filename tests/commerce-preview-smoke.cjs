const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Local isolated preview only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-commerce-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const health=await fetch(base+'/__health');assert.equal(await health.text(),'checkout-fixture','Refuse non-fixture target');
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  for(const [user,routes] of [
   ['checkout-demo-9',['/vps?package=900001','/hosting/9001','/customer/cart','/customer/orders']],
   ['checkout-demo-8',['/cpanel/orders']]
  ]){
   const context=await browser.newContext({viewport:{width:1440,height:950}}),page=await context.newPage();page.on('pageerror',error=>errors.push(error.message));
   await page.route('**/*',route=>{const url=route.request().url(),host=new URL(url).hostname;return url.startsWith(base)||url.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(host)?route.continue():route.abort();});
   await page.goto(base+'/login');await page.locator('#username').fill(user);await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
   for(const route of routes){
    const response=await page.goto(base+route);assert.equal(response.status(),200,route);
    assert.ok(!/Fatal error|<b>Warning<\/b>/.test(await page.content()),route+' PHP output');
    if(route==='/customer/cart'){
     await page.waitForFunction(()=>document.querySelector('[data-cart-empty]')&&!document.querySelector('[data-cart-empty]').hidden||document.querySelector('[data-line-price]')?.textContent.includes('đ'));
     assert.equal(await page.locator('[data-item-select]').count(),await page.locator('[data-item-id]').count());
     await page.screenshot({path:path.join(output,'live-preview-cart.png'),fullPage:true});
    }
    if(route.endsWith('/orders')){
     const link=page.locator('.commerce-order-row').first();
     if(await link.count()){await link.click();await page.getByText('Chưa thanh toán',{exact:true}).waitFor();}
    }
   }
   console.log('PASS: live local preview login and read-only screens: '+user);await context.close();
  }
  assert.deepEqual(errors,[]);console.log('PASS: kept existing preview alive; login/view/automatic quote only, no item/order edits, payment or provisioning actions');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
