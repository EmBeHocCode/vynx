const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const args = Object.fromEntries(process.argv.slice(2).map(arg => { const i=arg.indexOf('='); return [arg.slice(0,i),arg.slice(i+1)]; }));
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(args['--url'] || '')) throw new Error('Isolated fixture only');
const {chromium} = require(args['--module'] || 'playwright');
const output=path.join(require('node:os').tmpdir(),'vynx-customer-mail-browser');
fs.mkdirSync(output,{recursive:true});
(async()=>{
    const browser=await chromium.launch({headless:true,channel:'msedge'});
    const errors=[];
    const attach=page=>page.on('pageerror',error=>errors.push(error.message));
    const base=args['--url'];
    async function login(page,id){
        await page.goto(base+'/login');
        await page.locator('#username').fill('checkout-demo-'+id);
        await page.locator('#password').fill('Test-only-login-123!');
        await page.locator('#btnLoginPage').click();
        await page.waitForURL('**/vps?package=900001');
        if(await page.locator('[data-console-policy-gate]').count()){
            await page.waitForFunction(()=>!document.querySelector('[data-policy-checkbox]')?.disabled);
            await page.locator('[data-policy-checkbox]').check();
            await page.locator('[data-policy-submit]').click();
            await page.locator('[data-console-policy-gate]').waitFor({state:'detached'});
        }
    }
    async function layouts(page,selector,name){
        for(const theme of ['light','dark']){
            await page.evaluate(value=>window.VynxTheme?.apply(value,false),theme);
            for(const width of [1440,768,390,320]){
                await page.setViewportSize({width,height:900});
                await page.waitForTimeout(180);
                const dimensions=await page.locator(selector).evaluate(el=>({viewport:innerWidth,right:el.getBoundingClientRect().right,width:el.clientWidth,scroll:el.scrollWidth,document:document.documentElement.scrollWidth}));
                assert.ok(dimensions.scroll<=dimensions.width+1&&dimensions.right<=dimensions.viewport+1&&dimensions.document<=dimensions.viewport+1,name+': '+JSON.stringify(dimensions));
                if(name.startsWith('settings-')){
                    await page.evaluate(()=>scrollTo(0,0));
                    const placement=await page.evaluate(()=>({content:document.querySelector('.account-page').getBoundingClientRect().top,header:document.querySelector('.pc-header')?.getBoundingClientRect().bottom||0}));
                    assert.ok(placement.content>=placement.header-1,name+': sticky header overlap '+JSON.stringify(placement));
                    await page.screenshot({path:path.join(output,`${name}-${theme}-${width}.png`),fullPage:true});
                }else await page.locator(selector).screenshot({path:path.join(output,`${name}-${theme}-${width}.png`)});
            }
        }
        console.log('PASS: '+name+' light/dark 1440/768/390/320px without overflow');
    }
    try{
        const customer=await browser.newPage();attach(customer);
        await customer.goto(base+'/register');
        assert.equal(await customer.locator('#marketing_requested').isChecked(),false);
        await layouts(customer,'#registerForm','registration');
        await login(customer,9);
        for(const [path,name] of [['/customer/profile','settings-profile'],['/customer/security','settings-security'],['/customer/payments','settings-payments']]){
            await customer.goto(base+path);
            await layouts(customer,'.account-page .container-fluid',name);
        }
        await customer.setExtraHTTPHeaders({'X-Vynx-Test-Control':'fixture'});
        await customer.goto(base+'/home');
        await customer.getByRole('link',{name:'Bật nhận ưu đãi'}).click();
        await customer.locator('#email-preferences').waitFor();
        await customer.locator('#marketingOptIn').check();
        const request=customer.waitForResponse(r=>r.url().endsWith('/model/update/info')&&r.request().postData()?.includes('marketingRequest'));
        await customer.locator('#marketingPreferenceSubmit').click();
        assert.equal((await (await request).json()).status,'success');
        await customer.locator('#marketingCodeBox').waitFor({state:'visible'});
        assert.equal(await customer.locator('#marketingResend').isDisabled(),true);
        await layouts(customer,'#email-preferences','opt-in-code');
        const mailbox=await customer.request.get(base+'/__email_code?recipient=checkout-demo-9%40example.invalid',{headers:{'X-Vynx-Test-Control':'fixture'}});
        await customer.locator('#marketingEmailCode').fill((await mailbox.json()).code);
        const confirmed=customer.waitForResponse(r=>r.url().endsWith('/model/update/info')&&r.request().postData()?.includes('marketingConfirm'));
        await customer.locator('#marketingPreferenceSubmit').click();
        assert.equal((await (await confirmed).json()).enabled,true);
        await customer.reload();assert.equal(await customer.locator('#marketingOptIn').isChecked(),true);
        console.log('PASS: Console discovery, verification code, resend cooldown and persisted consent');
        const admin=await browser.newPage();attach(admin);await login(admin,8);
        await admin.goto(base+'/cpanel/email-campaigns');
        await admin.locator('#campaignName').fill('Browser fixture holiday');
        await admin.locator('#campaignSubject').fill('Ưu đãi Vynx dành cho bạn');
        await admin.locator('#campaignHeading').fill('Ưu đãi tháng này');
        await admin.locator('#campaignMessage').fill('Mời bạn xem chương trình ưu đãi. <script>Không thực thi</script>');
        await admin.locator('[name=audience][value=selected]').check();
        await admin.locator('#campaignSelected').selectOption('9');
        await admin.locator('#campaignDraftForm button[type=submit]').click();
        await admin.waitForURL('**/cpanel/email-campaigns?id=*');
        await admin.locator('#campaignQueueForm').waitFor();
        assert.equal(await admin.locator('iframe').getAttribute('sandbox'),'');
        const preview=admin.frameLocator('iframe');
        await preview.getByRole('heading',{name:'Ưu đãi tháng này'}).waitFor();
        assert.equal(await preview.locator('script').count(),0);
        await layouts(admin,'#main-container .content','campaign-preview');
        await admin.locator('[name=confirm_send]').check();
        await admin.locator('#campaignQueueForm button').click();
        await admin.locator('#campaignQueueForm').waitFor({state:'detached'});
        await admin.getByRole('button',{name:'Dừng phần chưa gửi'}).click();
        await admin.getByText('Đã dừng',{exact:false}).first().waitFor();
        console.log('PASS: Admin draft, safe preview, explicit queue and pending cancellation');
        await customer.locator('#marketingOptIn').uncheck();
        const disabled=customer.waitForResponse(r=>r.url().endsWith('/model/update/info')&&r.request().postData()?.includes('marketingDisable'));
        await customer.locator('#marketingPreferenceSubmit').click();
        assert.equal((await (await disabled).json()).enabled,false);
        await customer.reload();assert.equal(await customer.locator('#marketingOptIn').isChecked(),false);
        await customer.goto(base+'/email/unsubscribe?user=9&token='+'0'.repeat(64));
        await layouts(customer,'main','unsubscribe');
        await customer.getByRole('button',{name:'Hủy nhận email ưu đãi'}).click();
        await customer.getByRole('status').filter({hasText:'Liên kết không hợp lệ'}).waitFor();
        assert.deepEqual(errors,[]);
        console.log('PASS: Customer opt-out, invalid unsubscribe link and no JavaScript errors');
    }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
