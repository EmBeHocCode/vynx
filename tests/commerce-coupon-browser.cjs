// Real Commerce dialogs and JS, synthetic product controls and intercepted requests.
const assert = require('node:assert/strict');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const root = path.join(__dirname, '..');
const origin = 'https://fixture.invalid';
function render(kind, preorder) {
    const php = `
        function generate_csrf_token(){return 'fixture';}
        function vynx_url($url){return $url;}
        $db=new class {
            function site($key){return $key==='sales_mode'?'project':'1';}
            function get_list_safe(){return array_fill(0,4,['ENGINE'=>'InnoDB']);}
            function get_row_safe(){return ['eta'=>'2099-01-01 01:00:00','stock_status'=>'${preorder?'out_of_stock':'available'}'];}
        };
        $commerceKind='${kind}';$commerceProductId=1;$user=true;$data_user=['id'=>1];
        require 'frontend/components/commerce-product.php';`;
    const controls = execFileSync(process.env.PHP_BINARY || 'php', ['-n','-r',php], {cwd:root,encoding:'utf8'});
    const vps = kind==='vps';
    return `<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width">
        <style>*{box-sizing:border-box} body{font:14px Arial;margin:8px} input{max-width:100%}</style>
        <input id="${vps?'vpsCoupon':'coupon'}"><button data-commerce-apply>Áp dụng</button>
        <p id="${vps?'vpsCouponStatus':'couponMsg'}"></p><span id="summarySubtotal"></span>
        <input type="hidden" id="domain" value="demo.example"><input type="hidden" id="os_id" value="1">
        <script>
        let selectedMonths=1,appliedVpsCoupon=null;
        function resetVpsCoupon(){appliedVpsCoupon=null;document.querySelector('#vpsCouponStatus').textContent=''}
        function totalPayment(){document.querySelector('#summarySubtotal').textContent=String(appliedVpsCoupon?.total||100000)}
        function updateSummary(){document.querySelector('#summarySubtotal').textContent='100000'}
        </script>${controls}`;
}

(async()=>{
    const browser=await chromium.launch({headless:true,channel:'msedge'});
    const errors=[];
    try {
        for(const kind of ['vps','hosting']) for(const preorder of [true,false]) for(const width of [360,1280]){
            const page=await browser.newPage({viewport:{width,height:850}});
            page.setDefaultTimeout(4000);
            const html=render(kind,preorder), requests=[];
            page.on('pageerror',err=>errors.push(err.message));
            await page.route('**/*',async route=>{
                const url=new URL(route.request().url());
                if(url.origin!==origin)return route.abort();
                if(url.pathname==='/')return route.fulfill({contentType:'text/html',body:html});
                if(['/assets/css/commerce.css','/assets/js/commerce-product.js'].includes(url.pathname)){
                    return route.fulfill({path:path.join(root,'frontend/public',url.pathname)});
                }
                if(url.pathname.startsWith('/customer/orders/'))return route.fulfill({body:'order'});
                if(url.pathname!=='/model/commerce')return route.abort();
                const body=Object.fromEntries(new URLSearchParams(route.request().postData()));
                requests.push(body);
                if(body.coupon==='BAD')return route.fulfill({status:409,json:{status:'error',msg:'Mã giảm giá không hợp lệ.'}});
                const line={name:kind,coupon:body.coupon?{code:'TEST20',subtotal:100000,discount:20000,total:80000}:undefined};
                const data=body.action.endsWith('_quote')?{hash:'checked',available:true,total:line.coupon?80000:100000,
                    items:[line],snapshot:line,deposit:40000,balance:40000,eta:'2099-01-01'}:{public_id:'test'};
                return route.fulfill({json:{status:'success',data}});
            });
            await page.goto(origin);
            const input=page.locator(kind==='vps'?'#vpsCoupon':'#coupon');
            const apply=page.locator('[data-commerce-apply]');
            const buy=page.locator(preorder?'[data-commerce-buy]':'[data-commerce-pay]');
            const mode=preorder?'preorder':'purchase';
            const dialog=page.locator('[data-'+mode+'-dialog]');
            await input.fill('BAD');await buy.click();
            await page.locator('[data-commerce-notice]').waitFor({state:'visible'});
            assert.equal(await dialog.isVisible(),false);
            await input.fill(' TEST20 ');await apply.click();
            await page.getByText(/Đã áp dụng TEST20/).waitFor();
            assert.equal((await page.locator('#summarySubtotal').innerText()).replace(/\D/g,''),'80000');
            await input.fill('');await buy.click();await dialog.waitFor();
            assert.equal(await dialog.locator('[data-coupon-summary]').isVisible(),false);
            assert.equal(await dialog.locator('[data-'+mode+'-total]').innerText(),'100.000 đ');
            await dialog.locator('[data-'+mode+'-close]').click();
            await input.fill('TEST20');await buy.click();await dialog.waitFor();
            assert.match(await dialog.locator('[data-coupon-summary]').innerText(),/100\.000 đ.*TEST20.*20\.000 đ/);
            assert.equal(await dialog.locator('[data-'+mode+'-total]').innerText(),'80.000 đ');
            assert.ok(await dialog.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
            assert.equal(requests.length,4);
            assert.ok(requests.every(req=>req.action===mode+'_quote' && req.product_kind===kind));
            if(preorder){
                for(const field of ['deposit','balance'])assert.equal(await dialog.locator('[data-preorder-'+field+']').innerText(),'40.000 đ');
            } else {
                assert.equal(requests[1].request_key,requests[2].request_key);
                if(width===360)await dialog.locator('[value=sepay]').check();
            }
            await dialog.locator('[data-'+mode+'-consent]').check();
            await dialog.locator('button[type=submit]').click();
            await page.waitForURL('**/customer/orders/test*');
            assert.equal(requests[4].quote_hash,'checked');
            assert.equal(requests[4].action,preorder?'preorder_create':'purchase_checkout');
            if(preorder)assert.equal(requests[4].coupon,'TEST20');
            else assert.equal(requests[5].action,width===360?'pay_qr':'pay_wallet');
            console.log('PASS',kind,mode,width);
            await page.close();
        }
        assert.deepEqual(errors,[]);
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
