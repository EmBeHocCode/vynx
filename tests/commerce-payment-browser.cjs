const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return[arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Loopback fixture only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-payment-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const page=await browser.newPage({viewport:{width:1440,height:1000}});page.on('pageerror',error=>errors.push(error.message));
  let documents=0,qrRequests=0;
  page.on('request',r=>{if(r.isNavigationRequest()&&r.resourceType()==='document')documents++;});
  await page.route('**/*',async route=>{
   const requestUrl=route.request().url();
   if(requestUrl.startsWith('https://qr.sepay.vn/img?')){
    qrRequests++;
    // Chỉ hình thay thế test; tuyệt đối không gửi dữ liệu ngân hàng tới SePay khi chạy QA.
    return route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="260" height="300"><rect width="260" height="300" fill="white"/><rect x="25" y="40" width="210" height="210" rx="4" fill="#f3f3f5" stroke="#555"/><text x="130" y="140" text-anchor="middle" font-family="Arial" font-size="23" fill="#111">QR TEST</text><text x="130" y="175" text-anchor="middle" font-family="Arial" font-size="12" fill="#333">No bank connection</text></svg>'});
   }
   const host=new URL(requestUrl).hostname;
   return requestUrl.startsWith(base)||requestUrl.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(host)?route.continue():route.abort();
  });
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
  if(await page.locator('[data-console-policy-gate]').count()){await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});}
  await page.goto(base+'/customer/cart');const token=await page.locator('[data-commerce]').getAttribute('data-token');
  const api=async(action,extra={})=>{const response=await page.request.post(base+'/model/commerce',{form:{action,csrf_token:token,...extra}});const data=await response.json();assert.equal(data.status,'success',JSON.stringify(data));return data.data;};
  const makeOrder=async suffix=>{
   const c=await api('buy_now',{product_kind:'hosting',product_id:9001,domain:'browser-pay-'+suffix+'.example',months:1,quantity:1});const q=await api('quote',{cart_id:c.id,revision:c.revision});assert.equal(q.available,true);
   return (await api('checkout',{cart_id:c.id,revision:c.revision,quote_hash:q.hash,checkout_key:crypto.randomUUID(),accept_policies:'1'})).public_id;
  };
  const publicId=await makeOrder('qr');await page.goto(base+'/customer/orders/'+publicId);await page.locator('[data-payment-form]').waitFor({state:'visible'});
  await page.locator('[value=sepay]').check();await page.locator('[name=payment_confirm]').check();const initialDocs=documents;
  await page.locator('[data-payment-form] button').click();await page.locator('[data-payment-qr]').waitFor({state:'visible'});
  await page.waitForFunction(()=>document.querySelector('[data-qr-image]')?.naturalWidth>0);assert.equal(documents,initialDocs);assert.ok(qrRequests>0);
  for(const theme of ['light','dark']){
   await page.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   for(const width of [1440,768,390,320]){
    await page.setViewportSize({width,height:950});await page.waitForFunction(()=>document.documentElement.scrollWidth<=innerWidth+1,{},{timeout:2000});
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    const image=await page.locator('[data-qr-image]').boundingBox();assert.ok(image.width>=180&&image.height>200);
    await page.screenshot({path:path.join(output,`qr-${theme}-${width}.png`),fullPage:true});
   }
  }
  console.log('PASS: Payment QR light/dark 320/390/768/1440, mock asset loaded, no overflow/reload');
  const pauseView=async route=>{
   if(new URLSearchParams(route.request().postData()).get('action')!=='payment_status')return route.continue();
   const response=await route.fetch(),payload=await response.json();payload.data.accepting_methods={wallet:false,sepay:false};
   return route.fulfill({response,json:payload});
  };
  await page.route('**/model/commerce',pauseView);await page.locator('[data-payment-refresh]').click();
  await page.locator('[data-payment-result]').filter({hasText:'Hệ thống chỉ tạm ngưng thanh toán mới'}).waitFor();
  assert.equal(await page.locator('[data-payment-form]').isVisible(),false);assert.equal(await page.locator('[data-payment-qr]').isVisible(),true);assert.equal(documents,initialDocs);
  await page.screenshot({path:path.join(output,'qr-paused-mobile.png'),fullPage:true});
  await page.unroute('**/model/commerce',pauseView);await page.locator('[data-payment-refresh]').click();await page.locator('[data-payment-form]').waitFor({state:'visible'});
  console.log('PASS: paused UI keeps existing QR and status refresh without reload');
  const state=await api('payment_status',{public_id:publicId}),pending=state.payments.find(p=>p.status==='pending');
  const payload={id:887001,gateway:'FixtureBank',accountNumber:'000123456',content:pending.reference,code:null,transferType:'in',transferAmount:Number(pending.amount),referenceCode:'BROWSER887001',transactionDate:new Date(Date.now()+7*3600000).toISOString().slice(0,19).replace('T',' ')};
  const body=JSON.stringify(payload),stamp=String(Math.floor(Date.now()/1000));
  const hook=await page.request.post(base+'/api/sepay/webhook',{data:body,headers:{'Content-Type':'application/json','X-SePay-Timestamp':stamp,'X-SePay-Signature':'sha256='+crypto.createHmac('sha256','Test-only-SePay-secret').update(stamp+'.'+body).digest('hex')}});assert.equal(hook.status(),200);
  await page.request.get(base+'/__payment_tick',{headers:{'X-Vynx-Test-Control':'fixture'}});
  await page.locator('[data-payment-refresh]').click();await page.locator('[data-payment-result]').filter({hasText:'Thanh toán thành công'}).waitFor();assert.equal(documents,initialDocs);assert.equal(await page.locator('[data-payment-qr]').isVisible(),false);
  await page.screenshot({path:path.join(output,'qr-success-mobile.png'),fullPage:true});console.log('PASS: signed mock webhook + worker updates paid in place');
  const walletId=await makeOrder('wallet');await page.goto(base+'/customer/orders/'+walletId);await page.locator('[data-payment-form]').waitFor({state:'visible'});await page.locator('[name=payment_confirm]').check();const beforeWalletDocs=documents;await page.locator('[data-payment-form] button').click();await page.locator('[data-payment-result]').filter({hasText:'Thanh toán thành công'}).waitFor();assert.equal(documents,beforeWalletDocs);assert.equal(await page.locator('[data-payment-form]').isVisible(),false);
  await page.setViewportSize({width:1440,height:1000});await page.screenshot({path:path.join(output,'wallet-success-desktop.png'),fullPage:true});assert.deepEqual(errors,[]);console.log('PASS: Wallet confirmation, server status and no browser JS errors');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
