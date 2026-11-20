const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-review-browser');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const customer=await browser.newPage(),moderator=await browser.newPage(),guest=await browser.newPage();
  for(const page of [customer,moderator,guest])page.on('pageerror',error=>errors.push(error.message));
  async function login(page,id){
   await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-'+id);await page.locator('#password').fill('Test-only-login-123!');
   await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
   if(await page.locator('[data-console-policy-gate]').count()){
    await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
    await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
   }
  }
  await login(customer,9);await login(moderator,8);
  await moderator.goto(base+'/customer/reviews');await moderator.waitForURL('**/reviews');
  await moderator.locator('[data-review-notice]:visible').waitFor();
  await moderator.locator('[data-review-notice-close]').click();assert.equal(await moderator.locator('[data-review-notice]').isVisible(),false);
  const location=moderator.url();await moderator.locator('[data-review-unavailable]').click();
  assert.equal(moderator.url(),location);assert.equal(await moderator.locator('[data-review-notice]').isVisible(),true);
  await moderator.reload();assert.equal(await moderator.locator('[data-review-notice]').isVisible(),false);
  console.log('PASS: admin direct link shows a one-time compact notice; clicking write stays on the page; dismiss and refresh work');
  await customer.goto(base+'/customer/reviews');
  assert.equal(await customer.locator('[name=public_consent]').isChecked(),false);
  await customer.locator('#review-star-1').focus();await customer.keyboard.press('ArrowRight');
  assert.equal(await customer.locator('#review-star-2').isChecked(),true);
  await customer.locator('label[for=review-star-4]').click();
  assert.equal(await customer.locator('.review-rating-options .ri-star-fill').count(),4);
  await customer.locator('#review-display-name').fill('Người dùng thử nghiệm');
  const body='Quản lý dịch vụ dễ theo dõi. Tôi mong có thêm hướng dẫn về sao lưu dữ liệu.';
  await customer.locator('#review-body').fill(body);
  await customer.locator('.review-editor button').click();
  assert.equal(await customer.locator('[name=public_consent]').evaluate(el=>el.validity.valueMissing),true);
  await customer.locator('[name=public_consent]').check();
  await customer.locator('.review-editor button').click();await customer.getByRole('status').filter({hasText:'Đã gửi đánh giá.'}).waitFor();
  assert.match(await customer.locator('.review-own-state').innerText(),/Chờ duyệt/);
  await guest.goto(base+'/reviews');assert.equal(await guest.locator('.review-card').count(),0);
  await moderator.goto(base+'/cpanel/reviews');
  await moderator.locator('[name=action]').selectOption('reject');assert.equal(await moderator.locator('[name=reason]').getAttribute('required'),'');
  await moderator.locator('[name=action]').selectOption('approve');assert.equal(await moderator.locator('[name=reason]').getAttribute('required'),null);
  await moderator.locator('.review-moderation-form button').click();await moderator.getByRole('status').filter({hasText:'Đã lưu kết quả duyệt'}).waitFor();
  await guest.goto(base+'/reviews');assert.equal(await guest.locator('.review-card').count(),1);
  assert.equal(await guest.locator('.review-card .review-body').innerText(),body);
  assert.match(await guest.locator('.review-summary').innerText(),/4,0/);
  assert.equal(await guest.locator('[data-vynx-entrance]').count(),0);
  console.log('PASS: keyboard stars, consent validation, pending privacy, admin approval, exact public text and score');
  for(const [page,route,label] of [[customer,'/customer/reviews','editor'],[moderator,'/cpanel/reviews?status=approved','moderator'],[guest,'/reviews','public']]){
   for(const theme of ['light','dark']){
    await page.evaluate(t=>localStorage.setItem('vynx-theme',t),theme);await page.goto(base+route);
    for(const width of [1440,768,390,320]){
     await page.setViewportSize({width,height:900});await page.waitForTimeout(100);
     const size=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
     assert.ok(size.scroll<=size.width+1,label+' '+theme+' '+width+' overflow '+JSON.stringify(size));
     if(width===1440||width===390)await page.screenshot({path:path.join(output,label+'-'+theme+'-'+width+'.png'),fullPage:true});
    }
   }
  }
  console.log('PASS: editor, moderation and public pages in light/dark at 320/390/768/1440px');
  await customer.goto(base+'/customer/reviews');
  await customer.locator('.review-withdraw button').click();await customer.getByRole('status').filter({hasText:'Đã thu hồi đánh giá'}).waitFor();
  await guest.goto(base+'/reviews');assert.equal(await guest.locator('.review-card').count(),0);
  assert.deepEqual(errors,[]);console.log('PASS: customer withdrawal removes public text and score; no JavaScript exceptions');
 }finally{await browser.close();}
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
