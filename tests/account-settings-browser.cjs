const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const args=Object.fromEntries(process.argv.slice(2).map(arg=>{const i=arg.indexOf('=');return [arg.slice(0,i),arg.slice(i+1)];}));
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url']||''))throw new Error('Isolated fixture only');
const {chromium}=require(args['--module']||'playwright');
const base=args['--url'],output=path.join(require('node:os').tmpdir(),'vynx-settings-disclosures');fs.mkdirSync(output,{recursive:true});
(async()=>{
 const browser=await chromium.launch({headless:true,channel:'msedge'}),errors=[];
 try{
  const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));
  await page.goto(base+'/login');await page.locator('#username').fill('checkout-demo-9');await page.locator('#password').fill('Test-only-login-123!');await page.locator('#btnLoginPage').click();await page.waitForURL('**/vps?package=900001');
  if(await page.locator('[data-console-policy-gate]').count()){
   await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);await page.locator('[data-policy-checkbox]').check();await page.locator('[data-policy-submit]').click();await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
  }
  await page.goto(base+'/customer/security');
  assert.equal(await page.locator('details.settings-disclosure').count(),5);assert.equal(await page.locator('details.settings-disclosure[open]').count(),0);
  await page.locator('#account-password>summary').focus();await page.keyboard.press('Enter');await page.locator('#input_old_password').waitFor({state:'visible'});
  assert.equal(await page.getByRole('link',{name:'Quên mật khẩu?'}).getAttribute('href'),'/forgot-password');
  const forgot=await page.request.get(base+'/forgot-password');assert.equal(forgot.status(),200);
  for(const id of ['security-events','login-sessions']){
   await page.locator('#'+id+'>summary').click();assert.equal(await page.locator('details.settings-disclosure[open]').count(),1);
   const dimensions=await page.locator('#'+id+' .settings-scroll-list').evaluate(el=>({h:el.clientHeight,s:el.scrollHeight}));assert.ok(dimensions.h<=420&&dimensions.s>dimensions.h,id+' list is not bounded');
  }
  const own=page.locator('#login-sessions .settings-session').filter({hasText:'Thiết bị này'});assert.equal(await own.getByRole('button',{name:'Thu hồi',exact:true}).count(),0);
  await page.locator('#login-sessions form').filter({has:page.locator('[name=session_action][value=revoke_others]')}).getByRole('button').click();await page.waitForURL('**/customer/security?sessions=updated#login-sessions');
  assert.ok(await page.locator('#login-sessions').evaluate(el=>el.open));assert.equal(await page.locator('#login-sessions .settings-session').count(),1);
  console.log('PASS: collapsed defaults, keyboard, bounded long lists, forgot link and revoke others without revoking current session');
  await page.goto(base+'/customer/profile');assert.equal(await page.locator('#formChangeMail').isVisible(),false);
  await page.locator('#profile-editor>summary').click();await page.locator('#input_real_name').fill('Draft never saved');await page.locator('#cancelProfileEdit').click();assert.equal(await page.locator('#formChangeMail').isVisible(),false);
  await page.locator('#profile-editor>summary').click();assert.equal(await page.locator('#input_real_name').inputValue(),'Fixture User');
  await page.goto(base+'/customer/security#account-password');await page.waitForFunction(()=>document.querySelector('#account-password').open);
  let response=page.waitForResponse(r=>r.url().endsWith('/model/update/password'));await page.locator('#input_old_password').fill('Wrong-current-password1');await page.locator('#input_new_password').fill('New-fixture-password123');await page.locator('#input_confirm_password').fill('New-fixture-password123');await page.locator('#btnChangePassword').click();assert.equal((await (await response).json()).status,'error');
  await page.goto(base+'/customer/security#account-2fa');await page.waitForFunction(()=>document.querySelector('#account-2fa').open);
  const otp=()=>execFileSync(args['--php'],['-r','require "vendor/autoload.php";echo (new \\PragmaRX\\Google2FA\\Google2FA())->getCurrentOtp("JBSWY3DPEHPK3PXP");'],{cwd:path.join(__dirname,'..'),encoding:'utf8'}).trim();
  for(const enabled of [true,false]){
   const navigation=page.waitForNavigation();await page.locator('#secret').fill(otp());await page.locator('#btnChange').click();await navigation;
   await page.waitForFunction(()=>document.querySelector('#account-2fa').open);
   assert.match(await page.locator('#account-2fa>summary').innerText(),enabled?/Đang bật/:/Chưa bật/);
   assert.equal(await page.locator('#secretKeyText').count(),enabled?0:1);
  }
  console.log('PASS: profile edit/cancel, deep links, wrong password rejected and real fixture OTP enables/disables 2FA');
  for(const route of ['/customer/security','/customer/profile']){
   await page.goto(base+route);
   for(const theme of ['light','dark']){
    await page.evaluate(t=>window.VynxTheme.apply(t,false),theme);
    for(const width of [1440,768,390,320]){
     await page.setViewportSize({width,height:900});
     for(const section of ['closed',...(route.endsWith('security')?['account-password','account-2fa','security-events','login-sessions']:['profile-editor'])]){
      if(section!=='closed')await page.locator('#'+section+'>summary').click();
      await page.waitForTimeout(100);const size=await page.evaluate(()=>({w:innerWidth,s:document.documentElement.scrollWidth}));assert.ok(size.s<=size.w+1,route+' '+section+' '+width+' overflow');
      if(width===390){await page.evaluate(()=>scrollTo(0,0));await page.screenshot({path:path.join(output,path.basename(route)+'-'+section+'-'+theme+'.png'),fullPage:true,mask:[page.locator('#secretKeyText:visible'),page.locator('.qr-code-wrapper:visible')]});}
      if(section!=='closed')await page.locator('#'+section+'>summary').click();
     }
    }
   }
  }
  assert.deepEqual(errors,[]);console.log('PASS: light/dark 320/390/768/1440px, all open/closed states, no horizontal overflow or JS errors');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
