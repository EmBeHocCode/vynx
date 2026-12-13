'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const {createHash} = require('node:crypto');
const root = path.resolve(__dirname, '../..');
const php = process.env.VYNX_PHP || 'C:/xampp/php/php.exe';
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const hash = bytes => createHash('sha256').update(bytes).digest('hex');
const checks = [];
const check = (name, value) => { assert(value, name); checks.push(name); };
const files = [
    'frontend/public/assets/js/meow-ai-insights.js',
    ...['admin-vps-health','admin-monthly-sales','presentation-dashboard','presentation-banner','hosting-demo-notice'].map(name => 'frontend/components/' + name + '.php'),
    ...['admin/vps/history','admin/vps/reconciliation','admin/hosting/history','vps/history','vps/dashboard','vps/index','hosting/history','hosting/dashboard','hosting/index','hosting/order','home/index','landing/sections-v2'].map(name => 'frontend/pages/' + name + '.php')
];
function phpRun(code) {
    const result = spawnSync(php, ['-n', '-d', 'memory_limit=32M', '-r', code], {encoding:'utf8', timeout:15000});
    assert.equal(result.status, 0, result.stderr + result.stdout);
    return result.stdout;
}
for (const file of files.filter(file => file.endsWith('.php'))) {
    const result = spawnSync(php, ['-n','-l',path.join(root,file)], {encoding:'utf8', timeout:15000});
    check('PHP lint ' + file, result.status === 0);
}
const dashboard = read('frontend/components/presentation-dashboard.php');
check('No date-mutation button or handler', !/refreshPresentationDates|presentationRefreshStatus|presentation-data/.test(dashboard));
check('No dashboard zero on unavailable', dashboard.includes('Đây không phải kết quả 0 đơn hoặc 0 đồng.'));
check('Finance limitations retained', dashboard.includes('Không phải lợi nhuận') && dashboard.includes('không kiểm tra nhà cung cấp hoặc xác minh tiền vào ngân hàng'));
const monthlySales=read('frontend/components/admin-monthly-sales.php');
check('Monthly VPS sales explicitly include all sources', monthlySales.includes('vynx_sales_monthly_report($db, $data_user, $salesSelectedMonth, true)') && monthlySales.includes('không phân biệt nguồn khởi tạo') && !monthlySales.includes("['types']['demo']"));
check('Monthly sales retain unmatched and financial exclusions', monthlySales.includes('Hóa đơn chưa đối chiếu được không được cộng hoặc suy đoán') && monthlySales.includes('Chưa gồm Hosting/Cronjob, tiền chuyển vào ví hoặc lợi nhuận'));
check('Banner does not deny enabled public-project payments', !read('frontend/components/presentation-banner.php').includes('không kết nối thanh toán'));
for (const file of ['frontend/components/admin-vps-health.php','frontend/pages/admin/vps/history.php']) {
    check('Inventory dependency ' + file, read(file).includes('/backend/services/vps_inventory.php') && !read(file).includes('vynx_vps_health_'));
}
const health = read('frontend/components/admin-vps-health.php');
check('No excluded-source rows', !/counts\]\['(?:demo|unverified)'\]|counts'\]\['(?:demo|unverified)'\]/.test(health) && !health.includes("['counts']['demo']") && !health.includes("['counts']['unverified']"));
const js = read(files[0]);
check('Only neutral aggregate contract', js.includes("scope !== 'orders_and_purchased_services'") && !/modeBar|modeButtons|const modes|\[mode\]|commerce_orders_only/.test(js));
check('All aggregate selectors', ['current[kind].all','report.previous[kind].all','report.changes?.[kind]?.all','report.packageRanking?.products?.[kind]?.all'].every(value=>js.includes(value)));
check('Separate inventory and monitor', js.includes('report.inventory?.[kind]') && js.includes('report.monitor') && js.includes('Toàn bộ thời gian'));
check('Connection and consent preserved', read('frontend/pages/vps/index.php').includes("accept_demo: $('#acceptDemo').is(':checked') ? 1 : 0") && read('frontend/pages/vps/dashboard.php').includes('chưa được cấp máy chủ hoặc kết nối SSH/RDP'));
check('Hosting connection limitation always appended', read('frontend/pages/hosting/dashboard.php').includes("+ '\\nChưa có phiên kết nối cPanel;"));

// Execute the real inventory component and its real backend reader with a synthetic DB seam only.
const component = path.join(root,'frontend/components/admin-vps-health.php').replaceAll('\\','/');
for (const mode of ['success','unavailable','permission']) {
    const result = JSON.parse(phpRun(`
        class NeutralDB { public int $queries=0; public function transaction($fn){return $fn($this);}
          public function get_list_safe($sql,$params){++$this->queries; ${mode==='unavailable' ? "throw new RuntimeException('synthetic unavailable');" : "return [['total'=>120,'closed'=>14,'active'=>80,'expiring'=>7,'expired'=>16,'attention'=>10]];"}}
        }
        $db=new NeutralDB();$data_user=['id'=>${mode==='permission'?0:1},'level'=>'admin','banned'=>0];
        ob_start();require ${JSON.stringify(component)};$html=ob_get_clean();echo json_encode(['html'=>$html,'queries'=>$db->queries]);
    `));
    if (mode === 'success') {
        check('Actual inventory renders all counts', result.html.includes('120 dịch vụ đã mua') && result.html.includes('<strong>80</strong>') && result.html.includes('14 dịch vụ đã đóng'));
        check('One bounded synthetic reader query', result.queries === 1);
    } else {
        check('Actual inventory unavailable is not zero ' + mode, !result.html.includes('<strong>0</strong>') && (mode==='permission' ? result.html.includes('không có quyền') : result.html.includes('không phải kết quả 0')));
        if (mode === 'permission') check('Permission has zero queries', result.queries === 0);
    }
}
const notice = path.join(root,'frontend/components/hosting-demo-notice.php').replaceAll('\\','/');
for (const publicProject of [true,false]) {
    const html = phpRun(`function vynx_hosting_demo_enabled($db){return true;} function vynx_is_public_project_environment(){return ${publicProject?'true':'false'};}
        function vynx_presentation_label($db,$key,$fallback){return $fallback;} function vynx_hosting_demo_balance($db,$id){return 42;}
        function format_cash($n){return (string)$n;}$db=null;$data_user=['id'=>1];require ${JSON.stringify(notice)};`);
    check('Wallet semantics ' + publicProject, publicProject ? html.includes('Ví tài khoản') && !html.includes('Ví Hosting') : html.includes('Ví Hosting') && html.includes('không trừ ví tài khoản'));
    check('Wallet has no environment branding ' + publicProject, !/demo|mô phỏng|đồ án/i.test(html.replace(/data-hosting-demo-notice/g,'')));
}

if (process.env.VYNX_NEUTRAL_BASELINE) {
    const baseline = path.resolve(process.env.VYNX_NEUTRAL_BASELINE);
    const metadata = JSON.parse(fs.readFileSync(path.join(baseline,'metadata.json'),'utf8'));
    for (const file of files) {
        const record = metadata.files.find(row=>row.path===file);
        const before = fs.readFileSync(path.join(baseline,'VynxCloud',file));
        check('Captured baseline hash ' + file, record && hash(before) === record.sha256);
        if (!file.endsWith('.php')) continue;
        const literals = filename => JSON.parse(phpRun(`$out=[];foreach(token_get_all(file_get_contents(${JSON.stringify(filename.replaceAll('\\','/'))})) as $t){if(is_array($t)&&$t[0]===T_CONSTANT_ENCAPSED_STRING&&(preg_match('/\\b(?:SELECT|INSERT|UPDATE|DELETE)\\b/i',$t[1])||in_array($t[1],["'demo'","'live'","'accept_demo'"],true)))$out[]=$t[1];}echo json_encode($out);`));
        const oldLiterals=literals(path.join(baseline,'VynxCloud',file));
        // Both aggregate components intentionally remove their old excluded-source count rows.
        const expected=['frontend/components/admin-vps-health.php','frontend/components/admin-monthly-sales.php'].includes(file) ? oldLiterals.filter(value=>value!=="'demo'") : oldLiterals;
        assert.deepEqual(literals(path.join(root,file)), expected, 'SQL and provider/action keys unchanged: '+file);
        checks.push('SQL/provider keys preserved ' + file);
    }
}

(async () => {
    const {chromium} = require(process.env.VYNX_TEST_PLAYWRIGHT || 'playwright');
    const browser = await chromium.launch({channel:'msedge',headless:true});
    let requests = 0;
    try {
        const page = await browser.newPage();
        await page.route('**/*', route=>{++requests;return route.abort();});
        const errors=[];page.on('pageerror',error=>errors.push(error.message));
        await page.setContent('<main id="fixture"><button id="meow-send">Send</button></main>');
        await page.addStyleTag({content:read('frontend/public/assets/back-end/css/bootstrap.min.css')});
        const icons=read('frontend/public/assets/vendor/remixicon-4.6.0/remixicon.css').replace(/@font-face\s*\{[\s\S]*?\}/, '@font-face{font-family:remixicon;src:url(data:font/woff2;base64,'+fs.readFileSync(path.join(root,'frontend/public/assets/vendor/remixicon-4.6.0/remixicon.woff2')).toString('base64')+') format("woff2")}');
        await page.addStyleTag({content:icons});
        await page.addStyleTag({content:read('frontend/public/assets/css/meow-ai-insights.css')});
        await page.addScriptTag({content:js});
        await page.evaluate(() => {
            window.fixtureRoom=7;window.fixtureReady=true;window.fixtureRequests=[];
            const metrics={createdOrders:137,paidOrders:111,paidOrderLineValueVnd:17900000,completedServiceEvents:73,paidNotCompletedInDatabase:19};
            const previous={createdOrders:100,paidOrders:88,paidOrderLineValueVnd:10000000,completedServiceEvents:60,paidNotCompletedInDatabase:12};
            const product={all:metrics,live:{createdOrders:999999},demo:{createdOrders:888888}};
            const changes=Object.fromEntries(Object.entries(metrics).map(([key,n])=>[key,{available:true,delta:n-previous[key],changeBps:null}]));
            window.fixtureReport={scope:'orders_and_purchased_services',period:{observedAt:'2026-12-13 13:00:00',current:{start:'2026-12-01',end:'2026-12-13'},previous:{start:'2026-11-01',end:'2026-11-13'},comparable:true},
                current:{vps:product,hosting:product},previous:{vps:{all:previous},hosting:{all:previous}},changes:{vps:{all:changes},hosting:{all:changes}},operationalPending:{vps:219,hosting:37},
                packageRanking:{products:{vps:{all:[{packageName:'<img src=x onerror=alert(1)>',nameSource:'order_snapshot',packageId:1,paidUnits:37,shareBps:2500}]},hosting:{all:[]}}},
                inventory:{vps:{available:true,counts:{total:120,closed:14,active:80,expiring:7,expired:16,attention:10},at:1797140000},hosting:{available:false}},
                monitor:{available:true,state:'completed',lastCheckedAt:1797140000,nextCheckAt:1797226400,alertCount:3}};
            window.fixtureApi=window.VynxMeowInsights.create(document.getElementById('fixture'),{
                getRoom:()=>window.fixtureRoom,isRoomReady:()=>window.fixtureReady,
                request:async(action,params)=>{window.fixtureRequests.push({action,params});if(window.fixturePending)return new Promise(resolve=>window.fixtureResolve=resolve);if(window.fixtureFailure)throw {httpStatus:window.fixtureFailure};return {status:'success',insights:{available:true,report:structuredClone(window.fixtureReport)}};}
            });window.fixtureApi.setEnabled(true);
        });
        const launch = async()=>{await page.locator('#meow-insights-open').click();await page.waitForFunction(()=>!document.querySelector('#meow-insights-open').disabled);};
        const close = async()=>{await page.getByRole('button',{name:'Đóng báo cáo'}).click();};
        await launch();
        const dialog=page.locator('#meow-insights-dialog');
        const text=()=>dialog.textContent();
        check('Four tabs without source selector', await dialog.getByRole('tab').count()===4 && await dialog.locator('.meow-insights-modes').count()===0);
        check('Aggregate metrics not source metrics', (await text()).includes('137') && !(await text()).includes('999.999') && !(await text()).includes('888.888'));
        check('Inventory separate from monthly metrics', (await text()).includes('Toàn bộ thời gian') && (await text()).includes('120') && (await text()).includes('Chưa lấy được số dịch vụ Hosting'));
        check('Monitor completion and fact count', (await text()).includes('Đã ghi nhận kết quả') && (await text()).includes('Số dấu hiệu cần xem xét ở lần hoàn tất: 3.') && !(await text()).includes('Số thông báo'));
        check('No source branding visible', !/\b(?:Live|Demo)\b|mô phỏng|VPS thật|VPS giả|VPS ảo/i.test(await text()));
        await dialog.getByRole('tab',{name:'Gói',exact:true}).click();
        check('Ranking uses all and escapes snapshot name', (await text()).includes('<img src=x onerror=alert(1)>') && await dialog.locator('img').count()===0 && (await text()).includes('37') && (await text()).includes('25%'));
        await dialog.getByRole('tab',{name:'Tháng trước',exact:true}).click();
        check('Comparison uses all and backend delta', (await text()).includes('100') && (await text()).includes('+37'));
        await dialog.getByRole('tab',{name:'Cần kiểm tra',exact:true}).click();
        check('Signals use all-time pending without implying failed provisioning', (await text()).includes('219') && (await text()).includes('Toàn bộ thời gian, không giới hạn kỳ tạo đơn') && (await text()).includes('chưa thể kết luận tài nguyên chưa được tạo'));
        await page.evaluate(()=>window.fixtureReport.period.comparable=false);
        await close();await launch();await dialog.getByRole('tab',{name:'Tháng trước',exact:true}).click();
        check('Noncomparable period honest', (await text()).includes('Chưa có so sánh cùng thời lượng'));
        await close();
        await page.evaluate(()=>{window.fixtureReport.period.comparable=true;window.fixtureReport.monitor={available:false,state:'not_checked',lastCheckedAt:null,nextCheckAt:null,alertCount:null};});
        await launch();
        check('Unknown monitor no fabricated zero', (await text()).includes('Chưa có lần kiểm tra được xác nhận') && (await text()).includes('Chưa có số dấu hiệu cần xem xét được xác nhận') && !(await text()).includes('Số dấu hiệu cần xem xét ở lần hoàn tất: 0.'));
        for (const state of ['running','unknown']) {
            await close();await page.evaluate(state=>window.fixtureReport.monitor={available:false,state,lastCheckedAt:1797140000,nextCheckAt:1797226400,alertCount:null,overdue:true},state);await launch();
            check('Monitor incomplete '+state, (await text()).includes(state==='running'?'Đang kiểm tra':'Chưa xác minh kết quả') && (await text()).includes('Quá mốc dự kiến') && (await text()).includes('Chưa có số dấu hiệu cần xem xét được xác nhận') && !(await text()).includes('Số dấu hiệu cần xem xét ở lần hoàn tất: 0.'));
        }
        await close();await page.evaluate(()=>{window.fixtureReport.monitor={available:true,state:'completed',lastCheckedAt:1797140000,nextCheckAt:1797226400,alertCount:0};});await launch();
        check('Verified zero monitor facts allowed', (await text()).includes('Số dấu hiệu cần xem xét ở lần hoàn tất: 0.'));
        await close();await page.evaluate(()=>window.fixtureReport.monitor={available:true,state:'completed',lastCheckedAt:'bad',nextCheckAt:-1,alertCount:null});await launch();
        check('Malformed monitor values do not invent times or counts', (await text()).includes('Lần hoàn tất gần nhất: Chưa có dữ liệu') && (await text()).includes('Lần kế tiếp dự kiến: Chưa có dữ liệu') && (await text()).includes('Chưa có số dấu hiệu cần xem xét được xác nhận'));
        await dialog.getByRole('tab',{name:'So sánh',exact:true}).click();
        const screenshots=[];
        for (const [width,height] of [[1440,1000],[390,844],[320,740]]) {
            await page.setViewportSize({width,height});
            for (const tab of ['So sánh','Gói','Tháng trước','Cần kiểm tra']) {
                await dialog.getByRole('tab',{name:tab,exact:true}).click();
                const geometry=await dialog.evaluate(el=>({overflow:el.scrollWidth>el.clientWidth+1,left:el.getBoundingClientRect().left,right:el.getBoundingClientRect().right}));
                check('Dialog fits '+width+' '+tab, !geometry.overflow && geometry.left>=0 && geometry.right<=width);
                if (tab==='So sánh') {
                    const wrapped=await dialog.locator('table').first().locator('tbody tr').nth(2).locator('td').nth(1).evaluate(el=>{const range=document.createRange();range.selectNodeContents(el);return range.getClientRects().length>1;});
                    check('Full currency stays on one line '+width, !wrapped);
                }
            }
            await dialog.getByRole('tab',{name:'So sánh',exact:true}).click();
            if (process.env.VYNX_NEUTRAL_OUTPUT) {
                fs.mkdirSync(process.env.VYNX_NEUTRAL_OUTPUT,{recursive:true});const target=path.join(process.env.VYNX_NEUTRAL_OUTPUT,'insights-'+width+'.png');
                await page.screenshot({path:target});screenshots.push(target);
            }
        }
        await close();await page.evaluate(()=>window.fixtureReport.current.vps.all.createdOrders=-1);await launch();
        check('Malformed data clears report instead of zero', (await text()).includes('Chưa đọc được số liệu; không thể kết luận bằng 0.') && await dialog.locator('table').count()===0);
        await close();await page.evaluate(()=>{window.fixtureReport.current.vps.all.createdOrders=137;window.fixtureReport.scope='commerce_orders_only';});await launch();
        check('Old contract rejected', (await text()).includes('Chưa đọc được số liệu; không thể kết luận bằng 0.'));
        await close();await page.evaluate(()=>{window.fixtureReport.scope='orders_and_purchased_services';window.fixtureFailure=403;});await launch();
        check('Permission change clears data', (await text()).includes('Quyền hoặc phiên truy cập đã thay đổi.') && await dialog.locator('table').count()===0);
        await close();await page.evaluate(()=>{window.fixtureFailure=0;window.fixturePending=true;});await page.locator('#meow-insights-open').click();
        await page.evaluate(()=>{window.fixtureRoom=8;window.fixtureApi.reset();window.fixtureResolve({status:'success',insights:{available:true,report:window.fixtureReport}});});
        check('Stale room response discarded', !(await dialog.isVisible()) && await dialog.locator('table').count()===0);
        const calls=await page.evaluate(()=>window.fixtureRequests);
        check('Read-only action only', calls.length>0 && calls.every(call=>call.action==='insights_read' && call.params.period==='month_to_date'));
        check('No page errors or external network', errors.length===0 && requests===0);
        const receipt={status:'PASS',checks:checks.length,networkRequests:requests,realDatabaseQueries:0,modelCalls:0,files:Object.fromEntries(files.map(file=>[file,hash(fs.readFileSync(path.join(root,file)))])),tests:{'tests/ui/neutral-business.cjs':hash(fs.readFileSync(__filename))},screenshots};
        if(process.env.VYNX_NEUTRAL_OUTPUT)fs.writeFileSync(path.join(process.env.VYNX_NEUTRAL_OUTPUT,'result.json'),JSON.stringify(receipt,null,2)+'\n');
        console.log(JSON.stringify(receipt,null,2));
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
