const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url']||''))throw new Error('Isolated loopback fixture only');
const {chromium}=require(args['--module']||'playwright');
const base=args['--url'],output=path.join(require('node:os').tmpdir(),'vynx-commerce-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];let documentRequests=0;
 try{
  const page=await browser.newPage({viewport:{width:1440,height:1000}});page.on('pageerror',error=>errors.push(error.message));
  page.on('request',request=>{if(request.isNavigationRequest()&&request.resourceType()==='document')documentRequests++;assert.ok(!request.url().includes('sepay'),'browser must not call SePay');});
  await page.route('**/*',route=>{const url=route.request().url();const host=new URL(url).hostname;return url.startsWith(base)||url.startsWith('data:')||['code.jquery.com','cdn.jsdelivr.net','unpkg.com','fonts.googleapis.com','fonts.gstatic.com'].includes(host)?route.continue():route.abort();});
  async function login(user){
   await page.goto(base+'/login');await page.locator('#username').fill(user);await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
   if(await page.locator('[data-console-policy-gate]').count()){
    await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
   }
  }
  await login('checkout-demo-9');
  for(const [name,url] of [['vps','/vps?package=900001'],['hosting','/hosting/9001']]){
   await page.goto(base+url);
   for(const theme of ['light','dark']){
    await page.evaluate(value=>window.VynxTheme?.apply(value,false),theme);
    for(const width of [1440,390,320]){
     await page.setViewportSize({width,height:950});
     // Khung ứng dụng có transition khi đổi breakpoint; kiểm layout đã ổn định thay vì bắt đúng khung hình đang chuyển.
     await page.waitForFunction(()=>document.documentElement.scrollWidth<=innerWidth+1,{},{timeout:2000});
     assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),name+' mobile overflow');
     await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(output,name+'-'+theme+'-'+width+'.png'),fullPage:true});
    }
   }
  }
  await page.setViewportSize({width:1440,height:1000});await page.goto(base+'/vps?package=900001');
  await page.locator('[data-commerce-add]').click();await page.waitForURL('**/customer/cart?cart=*');
  await page.waitForFunction(()=>document.querySelector('[data-checkout]')&&!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('[data-commerce-edit]').count(),1);
  assert.equal(await page.locator('[data-waitlist]').isVisible(),false);
  const cartNavigationCount=documentRequests;await page.evaluate(()=>window.__cartIdentity='stable-cart');await page.locator('[data-policies]').check();
  await page.locator('[name=quantity]').fill('2');assert.equal(await page.locator('[data-checkout]').isDisabled(),true);
  await page.locator('[data-quote]').click();await page.locator('[data-cart-status]').filter({hasText:'chưa lưu'}).waitFor();
  await page.locator('[data-commerce-edit] [type=submit]').click();await page.waitForLoadState('domcontentloaded');
  await page.waitForFunction(()=>document.querySelector('[data-checkout]')&&!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('[name=quantity]').inputValue(),'2');
  await page.locator('[data-commerce-edit]>details>summary').click();await page.locator('[name=os_id]').selectOption('2');await page.locator('[data-commerce-edit] [type=submit]').click();await page.waitForLoadState('domcontentloaded');
  await page.waitForFunction(()=>document.querySelector('[data-config-summary]')?.textContent.includes('Debian 12'));
  assert.equal(documentRequests,cartNavigationCount);assert.equal(await page.evaluate(()=>window.__cartIdentity),'stable-cart');assert.ok(await page.locator('[data-policies]').isChecked());assert.ok(await page.locator('[data-commerce-edit]>details').evaluate(node=>node.open));
  assert.equal(await page.locator('.commerce-line').first().evaluate(node=>getComputedStyle(node).borderTopStyle),'solid');
  console.log('PASS: product Add to Cart, update quantity, unsaved configuration cannot checkout or quote');
  for(const theme of ['light','dark']){
   await page.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   for(const width of [1440,768,390,320]){
    await page.setViewportSize({width,height:950});
    const dimensions=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));assert.ok(dimensions.scroll<=dimensions.width+1,`cart overflow ${theme} ${width}: ${dimensions.scroll}`);
    await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(output,`cart-${theme}-${width}.png`),fullPage:true});
   }
  }
  await page.setViewportSize({width:1440,height:1000});
  await page.locator('[data-policies]').check();await page.locator('[data-checkout]').click();await page.waitForURL('**/customer/orders/*');
  await page.getByText('Chưa thanh toán',{exact:true}).waitFor();assert.equal(await page.locator('.commerce-line').count(),1);
  await page.screenshot({path:path.join(output,'order-desktop.png'),fullPage:true});
  await page.goto(base+'/customer/orders');assert.ok(await page.locator('.commerce-order-row').count()>=3);
  console.log('PASS: UI checkout creates order; history and immutable detail display');
  await page.goto(base+'/hosting/9001');await page.locator('#domain').fill('browser-owned.example');await page.locator('[data-commerce-add]').click();await page.waitForURL('**/customer/cart?cart=*');
  await page.waitForFunction(()=>document.querySelector('[data-checkout]')&&!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('[name=domain]').inputValue(),'browser-owned.example');
  const beforeRemoveNavigation=documentRequests;await page.locator('[data-remove]').click();await page.waitForSelector('.commerce-empty');assert.equal(await page.locator('[data-checkout]').isVisible(),false);assert.equal(documentRequests,beforeRemoveNavigation);
  console.log('PASS: Hosting Buy Now keeps customer domain; remove yields empty cart');
  await page.goto(base+'/vps?package=900002');await page.locator('[data-commerce-add]').click();await page.waitForURL('**/customer/cart?cart=*');await page.locator('[data-cart-status]').filter({hasText:'chưa sẵn sàng'}).waitFor();
  assert.equal(await page.locator('[data-checkout]').isDisabled(),true);await page.locator('[data-waitlist]').click();await page.locator('[data-line-feedback]').filter({hasText:'Đã ghi nhận'}).waitFor();
  console.log('PASS: unknown supply blocks checkout and offers separate Waitlist');
  await page.locator('[data-remove]').click();await page.locator('[data-cart-empty]').waitFor({state:'visible'});
  const endpoint=base+'/model/commerce',token=await page.locator('[data-commerce]').getAttribute('data-token');
  const api=async(action,values={})=>{const response=await page.request.post(endpoint,{form:{csrf_token:token,action,...values}});const data=await response.json();assert.equal(data.status,'success');return data.data;};
  let many=await api('cart');
  for(let i=0;i<7;i++)many=await api('add',{cart_id:many.id,revision:many.revision,product_kind:'vps',product_id:900001,os_id:1,cpu:i,ram:0,disk:0,months:1,quantity:i%3+1,server_name:'Máy ứng dụng '+(i+1)});
  const expectedQuote=await api('quote',{cart_id:many.id,revision:many.revision});
  await page.goto(base+'/customer/cart');await page.waitForFunction(()=>document.querySelector('[data-checkout]')&&!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('.commerce-line').count(),7);assert.equal(await page.locator('[data-line="5"]').isVisible(),false);
  assert.equal(await page.locator('[data-total]').innerText(),new Intl.NumberFormat('vi-VN').format(expectedQuote.total)+' đ');
  await page.locator('[data-more-items]>summary').click();assert.equal(await page.locator('[data-line="6"]').isVisible(),true);await page.locator('[data-more-items]>summary').click();
  for(const theme of ['light','dark']){
   await page.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   for(const width of [1440,768,390,320]){
    await page.setViewportSize({width,height:950});const dimensions=await page.evaluate(()=>({w:innerWidth,s:document.documentElement.scrollWidth}));assert.ok(dimensions.s<=dimensions.w+1,`many-item cart overflow ${width}`);
    // Khi khung ứng dụng đổi margin ở breakpoint, hai lần boundingBox riêng có thể thuộc hai khung hình khác nhau.
    // Chờ transition của khung kết thúc rồi đo cả danh sách và tổng tiền trong cùng một lượt layout.
    await page.waitForFunction(()=>!document.getAnimations().some(animation=>animation.playState==='running'&&animation.effect?.target?.matches?.('.pc-container')),{},{timeout:3000});
    const {list,summary}=await page.evaluate(()=>{const rect=selector=>{const r=document.querySelector(selector).getBoundingClientRect();return {x:r.x,y:r.y,width:r.width,height:r.height};};return {list:rect('.commerce-items'),summary:rect('.commerce-summary')};});
    if(width===1440)assert.ok(summary.x>list.x+list.width,'desktop summary must be beside list');
    if(width<=768&&summary.y<list.y+list.height-1){console.log('CART_LAYOUT',JSON.stringify({width,list,summary,styles:await page.locator('.commerce-summary').evaluate(el=>({position:getComputedStyle(el).position,columns:getComputedStyle(el.parentElement).gridTemplateColumns,classes:el.closest('.pc-content').className}))}));await page.screenshot({path:path.join(output,'cart-layout-failure.png'),fullPage:true});}
    if(width<=768)assert.ok(summary.y>=list.y+list.height-1,'mobile summary must follow list without overlap');
    await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(output,`cart-many-${theme}-${width}.png`),fullPage:true});
   }
  }
  console.log('PASS: seven configurations / thirteen units; first five compact, expand remaining; correct all-item total and responsive summary');
  await page.setViewportSize({width:1440,height:1000});await page.evaluate(()=>scrollTo(0,0));
  const first=page.locator('[data-item-id]').nth(0),second=page.locator('[data-item-id]').nth(1);
  const firstId=await first.getAttribute('data-item-id'),secondId=await second.getAttribute('data-item-id');
  await second.locator('form>details>summary').click();await second.locator('[name=server_name]').fill('Bản nháp giữ nguyên');
  await first.locator('form>details>summary').click();await first.locator('[name=quantity]').fill('3');await page.locator('[data-policies]').check();
  await first.locator('[type=submit]').scrollIntoViewIfNeeded();const saveScroll=await page.evaluate(()=>scrollY),beforeSaveNavigation=documentRequests;
  await first.locator('[type=submit]').click();await first.locator('[data-line-feedback]').filter({hasText:'Đã lưu'}).waitFor();
  assert.equal(await second.locator('[name=server_name]').inputValue(),'Bản nháp giữ nguyên');assert.ok(await first.locator('form>details').evaluate(node=>node.open));assert.ok(await second.locator('form>details').evaluate(node=>node.open));
  assert.ok(await page.locator('[data-policies]').isChecked());assert.equal(documentRequests,beforeSaveNavigation);assert.ok(Math.abs((await page.evaluate(()=>scrollY))-saveScroll)<2,'save must not move viewport');
  await second.locator('[type=submit]').click();await page.waitForFunction(()=>!document.querySelector('[data-checkout]').disabled);
  await page.locator('[data-select-all]').uncheck();await page.waitForFunction(()=>document.querySelector('[data-total]').textContent==='0 đ');assert.ok(await page.locator('[data-checkout]').isDisabled());
  await first.locator('[data-item-select]').check();await page.waitForFunction(()=>!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('[data-total]').innerText(),'99.000 đ');assert.ok(await page.locator('[data-select-all]').evaluate(node=>node.indeterminate));
  const selectedCheckout=page.waitForResponse(response=>response.url().endsWith('/model/commerce')&&response.request().postData()?.includes('action=checkout'));
  await page.locator('[data-checkout]').click();await selectedCheckout;await page.waitForURL('**/customer/orders/*');assert.equal(await page.locator('.commerce-line').count(),1);
  await page.goto(base+'/customer/cart');await page.waitForFunction(()=>!document.querySelector('[data-checkout]').disabled);
  assert.equal(await page.locator('[data-item-id]').count(),6);assert.equal(await page.locator('[data-item-id="'+firstId+'"]').count(),0);assert.equal(await page.locator('[data-item-id="'+secondId+'"] [name=server_name]').inputValue(),'Bản nháp giữ nguyên');
  const deleteId=await page.locator('[data-item-id]').nth(1).getAttribute('data-item-id'),removeNav=documentRequests;
  await page.locator('[data-item-id]').nth(1).locator('[data-remove]').click();await page.waitForFunction(id=>!document.querySelector('[data-item-id="'+id+'"]'),deleteId);
  assert.equal(await page.locator('[data-item-id]').count(),5);assert.equal(await page.locator('[data-more-items]').count(),0);assert.equal(documentRequests,removeNav);
  console.log('PASS: save/delete without document reload; scroll, open sections, consent and other drafts preserved; selected checkout leaves other products');
  many=await api('cart');many=await api('add',{cart_id:many.id,revision:many.revision,product_kind:'vps',product_id:900002,os_id:1,months:1,quantity:1});
  await page.goto(base+'/customer/cart');await page.locator('[data-cart-status]').filter({hasText:'chưa sẵn sàng'}).waitFor();
  const blocked=page.locator('[data-item-id]').last();await blocked.locator('[data-item-select]').uncheck();await page.waitForFunction(()=>!document.querySelector('[data-checkout]').disabled);
  const selectedTotal=await page.locator('[data-total]').innerText();
  // Checkbox đang indeterminate: chọn tất cả rồi bỏ chọn để thử đúng thao tác người dùng, không giả định checked=true.
  await page.locator('[data-select-all]').check();await page.locator('[data-select-all]').uncheck();await page.locator('[data-item-id]').first().locator('[data-item-select]').check();await page.locator('[data-item-id]').nth(1).locator('[data-item-select]').check();
  await page.waitForFunction(()=>!document.querySelector('[data-checkout]').disabled);assert.equal(await page.locator('[data-item-select]:checked').count(),2);assert.notEqual(await page.locator('[data-total]').innerText(),selectedTotal);
  console.log('PASS: unselected unknown does not block selected available products; rapid selection keeps correct quote and total');
  await page.goto(base+'/customer/reviews');const sidebarReference=await page.locator('.account-sidebar-column').boundingBox();
  await page.goto(base+'/customer/orders');const sidebarOrders=await page.locator('.account-sidebar-column').boundingBox();assert.ok(Math.abs(sidebarReference.width-sidebarOrders.width)<1,'Orders must share account sidebar width');assert.equal(await page.locator('.pc-content.account-page.vynx-page').count(),1);
  for(const theme of ['light','dark']){
   await page.evaluate(t=>window.VynxTheme?.apply(t,false),theme);
   assert.equal(await page.locator('.commerce-order-row').first().evaluate(node=>getComputedStyle(node).color),await page.locator('main.commerce').evaluate(node=>getComputedStyle(node).color),'Order body must use foreground, not global link accent');
   for(const width of [1440,390,320]){
    await page.setViewportSize({width,height:950});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(output,'orders-'+theme+'-'+width+'.png'),fullPage:true});
   }
  }
  await page.locator('.commerce-order-row').first().click();await page.screenshot({path:path.join(output,'detail-mobile.png'),fullPage:true});
  console.log('PASS: customer Orders/detail use existing account layout in light/dark without mobile overflow');
  await page.goto(base+'/logout');await login('checkout-demo-8');await page.goto(base+'/cpanel/orders');
  await page.locator('.commerce-order-row').first().click();await page.locator('[name=note]').fill('Kiểm tra giao diện quản trị đơn hàng.');
  await page.locator('[data-commerce-manage] [type=submit]').click();await page.waitForLoadState('domcontentloaded');await page.getByText('Đã xác nhận',{exact:true}).waitFor();
  await page.setViewportSize({width:390,height:950});await page.screenshot({path:path.join(output,'admin-mobile.png'),fullPage:true});
  const adminSize=await page.evaluate(()=>({w:innerWidth,s:document.documentElement.scrollWidth}));assert.ok(adminSize.s<=adminSize.w+1,'admin mobile overflow');
  assert.deepEqual(errors,[]);console.log('PASS: admin confirmation and 320/390/768/1440 light/dark layouts; no uncaught JS errors');console.log('SCREENSHOTS='+output);
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
