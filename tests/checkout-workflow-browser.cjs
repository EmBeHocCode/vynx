const assert=require('node:assert/strict'),path=require('node:path'),fs=require('node:fs');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
const base=args['--url'];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base||''))throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');const out=path.join(require('node:os').tmpdir(),'vynx-checkout-workflow');fs.mkdirSync(out,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const context=await browser.newContext({viewport:{width:1440,height:1000}}),page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));
  const control=async action=>{const response=await page.request.post(base+'/__workflow',{headers:{'X-VYNX-TEST-CONTROL':'fixture'},form:{action}});assert.equal(response.status(),200);return response.json();};
  async function login(target,id){await target.goto(base+'/login');await target.locator('#username').fill('checkout-demo-'+id);await target.locator('#password').fill('Test-only-login-123!');await target.locator('#btnLoginPage').click();await target.waitForURL('**/vps?package=900001');}
  await login(page,9);assert.equal(await page.locator('[data-console-policy-gate]').count(),0);
  const nextTab=await context.newPage();await nextTab.goto(base+'/customer/payments');assert.equal(await nextTab.locator('[data-console-policy-gate]').count(),0);await nextTab.close();
  await page.goto(base+'/customer/reviews');const token=await page.locator('.review-editor [name=csrf_token]').inputValue();
  const before=await control('state');const response=await page.request.post(base+'/model/order/hosting',{form:{csrf_token:token,id:'9001',domain:'browser-workflow.example',selectedMonths:'1',accept_policies:'1',idempotency_key:'browser-review-purchase-001'}});const buy=await response.json();assert.equal(buy.status,'success');
  const after=await control('state');assert.equal(before.money-after.money,20000);
  await page.goto(base+'/customer/history/hosting');const dialog=page.locator('[data-review-invitation]');await dialog.waitFor({state:'visible'});
  assert.equal(await dialog.getByRole('link',{name:'Đánh giá ngay'}).evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
  for(const width of [1440,390,320]){await page.setViewportSize({width,height:900});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));if(width===390)await page.screenshot({path:path.join(out,'post-purchase-invitation.png'),fullPage:true});}
  const skipResponse=page.waitForResponse(response=>response.url().endsWith('/model/review-invitation'));
  await dialog.getByRole('button',{name:'Bỏ qua',exact:true}).click();assert.equal((await skipResponse).status(),200);await dialog.waitFor({state:'detached'});await page.reload();assert.equal(await page.locator('[data-review-invitation]').count(),0);
  console.log('PASS: main wallet debit, optional post-purchase modal, persisted skip and no repeat policy gate in a new tab');
  await control('captcha_on');
  const auth=await context.newPage();auth.on('pageerror',e=>errors.push(e.message));
  // Thay riêng API Google trong trình duyệt fixture, không gửi token giả tới backend và không thay khóa/CAPTCHA production.
  await auth.route('https://www.google.com/recaptcha/api.js*',route=>route.fulfill({contentType:'application/javascript',body:`window.fixtureCaptchas=[];window.grecaptcha={render:function(el,options){const id=fixtureCaptchas.length;fixtureCaptchas.push({options,token:'fixture-response-'+id});el.style.cssText='width:'+(options.size==='compact'?164:304)+'px;height:'+(options.size==='compact'?144:78)+'px;border:1px solid #777;border-radius:4px;display:grid;place-items:center;background:'+(options.theme==='dark'?'#222':'#fafafa')+';color:'+(options.theme==='dark'?'#fff':'#111');el.textContent='reCAPTCHA · fixture';return id;},getResponse:function(id){return fixtureCaptchas[id]?.token||'';},reset:function(id){if(fixtureCaptchas[id])fixtureCaptchas[id].token='';}};vynxAuthCaptchaReady();`}));
  for(const route of ['/login','/register']){
   // Cookie đăng nhập của context hiện tại không được dùng cho các trang auth này.
   const cookies=await context.cookies();await context.clearCookies();await auth.goto(base+route);await context.addCookies(cookies);
   await auth.waitForFunction(()=>window.fixtureCaptchas?.length>0);
   for(const theme of ['dark','light']){
    await auth.evaluate(t=>window.VynxTheme.apply(t,false),theme);
    for(const width of [1440,390,320]){
     await auth.setViewportSize({width,height:1000});await auth.waitForTimeout(300);
     assert.ok(await auth.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),route+' CAPTCHA overflow');
     const state=await auth.evaluate(()=>({last:fixtureCaptchas.length-1,theme:fixtureCaptchas.at(-1).options.theme,size:fixtureCaptchas.at(-1).options.size,response:VynxAuthCaptcha.getResponse()}));
     assert.equal(state.theme,theme);assert.equal(state.response,'fixture-response-'+state.last);
     if(width===320)assert.equal(state.size,'compact');
     if(width===390)await auth.screenshot({path:path.join(out,path.basename(route)+'-captcha-'+theme+'.png'),fullPage:true});
    }
   }
  }
  await auth.close();await control('captcha_off');
  console.log('PASS: login/register CAPTCHA wrapper, responsive normal/compact, correct token after theme switch, API mocked only in isolated browser');
  await control('policy_update');await page.goto(base+'/customer/payments');await page.locator('[data-console-policy-gate]').waitFor({state:'visible'});
  assert.equal(await page.locator('[data-policy-checkbox]').isChecked(),false);assert.equal(await page.locator('[data-policy-checkbox]').isDisabled(),false);
  await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
  await page.goto(base+'/customer/security');assert.equal(await page.locator('[data-console-policy-gate]').count(),0);
  assert.deepEqual(errors,[]);console.log('PASS: changed policy version asks again once; explicit consent retained; no JavaScript exceptions');
 }finally{await browser.close();}
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
