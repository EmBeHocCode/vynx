const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {spawnSync} = require('node:child_process');
const {chromium} = require(process.env.VYNX_PLAYWRIGHT_PATH || 'C:/Users/Meow/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const output = process.argv[2];
assert(output, 'Explicit private screenshot output directory required');
fs.mkdirSync(output, {recursive:true});
const read = name => fs.readFileSync(path.join(root, name), 'utf8');
const base = read('frontend/public/assets/css/vynx-shadcn.css');
const landing = read('frontend/public/assets/css/landing.css');
const upcoming = read('frontend/public/assets/css/upcoming-vps.css');
const commerce = read('frontend/public/assets/css/commerce.css');
let checks = 0;
const check = (ok, label) => {assert(ok, label);checks++;};
(async () => {
    const browser = await chromium.launch({channel:'msedge', headless:true});
    const results = [];
    try {
        for (const surface of ['console','landing','admin']) {
            const code = `$upcomingVpsSurface='${surface}';require ${JSON.stringify(root.replaceAll('\\','/')+'/frontend/components/upcoming-vps.php')};`;
            const php = spawnSync(process.env.VYNX_PHP || 'C:/xampp/php/php.exe', ['-n','-d','memory_limit=32M','-r',code], {encoding:'utf8',windowsHide:true});
            assert.equal(php.status,0,php.stderr);
            const component = php.stdout.replace(/<link[^>]+>/g, '');
            for (const theme of ['light','dark']) for (const width of [1440,390,320]) {
                const context = await browser.newContext({viewport:{width,height:1100}});
                const page = await context.newPage();
                let remote = 0;
                await page.route('**/*', route => {remote++;return route.abort();});
                await page.setContent(`<!doctype html><html data-theme="${theme}" data-landing-theme="${theme}" class="${theme==='dark'?'dark':''}"><head><meta charset="utf-8"><style>${base}\n${surface==='landing'?landing:''}\n${commerce}\n${upcoming}\nbody{margin:0;background:var(--background);color:var(--foreground);font-family:Arial,sans-serif}main{box-sizing:border-box;max-width:1120px;margin:0 auto;padding:20px}</style></head><body data-pc-theme="${theme}"><main>${component}<p class="commerce-stock-status" data-product-stock="out_of_stock">Hết hàng, đang chờ có hàng mới.</p><p class="commerce-stock-status" data-product-stock="maintenance">Tạm ngừng nhận đơn.</p></main></body></html>`);
                check(await page.locator('[data-upcoming-sku]').count()===3,'Three plans');
                check(await page.locator('a,button,form').count()===0,'No checkout/deposit controls');
                check(await page.locator('[data-upcoming-sku="planned-nat-1"]').innerText().then(t=>t.includes('512 MB')&&t.includes('19.000đ')),'Correct NAT1 data');
                check(await page.locator('details').evaluate(el=>!el.open),'Technical conditions collapsed initially');
                await page.locator('summary').click();
                check(await page.locator('details').evaluate(el=>el.open),'Conditions expand');
                check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No horizontal overflow');
                check(await page.locator('.upcoming-vps-plan').evaluateAll(nodes=>nodes.every(el=>el.scrollWidth<=el.clientWidth)),'Cards do not clip text');
                const stock = await page.locator('[data-product-stock="out_of_stock"]').evaluate(el=>{const c=getComputedStyle(el);return {color:c.color,weight:c.fontWeight,animation:c.animationName,iterations:c.animationIterationCount,duration:c.animationDuration};});
                check(stock.animation==='commerce-stock-emphasis'&&stock.iterations==='3'&&stock.duration==='1.4s','Finite soft pulse');
                check(stock.color===(theme==='dark'?'rgb(255, 180, 171)':'rgb(180, 35, 24)'),'Readable red by theme');
                check(await page.locator('[data-product-stock="maintenance"]').evaluate(el=>getComputedStyle(el).animationName==='none'),'Other states not animated');
                await page.emulateMedia({reducedMotion:'reduce'});
                check(await page.locator('[data-product-stock="out_of_stock"]').evaluate(el=>getComputedStyle(el).animationName==='none'),'Reduced motion respected');
                check(await page.locator('[data-product-stock="out_of_stock"]').isVisible(),'Stock remains visible without animation');
                check(remote===0,'No external traffic');
                await page.screenshot({path:path.join(output,`${surface}-${theme}-${width}.png`),fullPage:true});
                results.push({surface,theme,width,status:'PASS'});
                await context.close();
            }
        }
    } finally {await browser.close();}
    const result={status:'PASS',checks,cases:results,screenshots:results.length,actualAuthenticatedWebsite:false};
    fs.writeFileSync(path.join(output,'result.json'),JSON.stringify(result,null,2)+'\n',{flag:'wx'});
    console.log(JSON.stringify(result));
})().catch(error=>{console.error(error);process.exitCode=1;});
