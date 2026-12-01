// Pure fake DB/OAuth/OTP fixtures. Never boot production config, SQL, mail or providers.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const vm = require('node:vm');
const { spawn } = require('node:child_process');
const source = path.resolve(__dirname, '..');
const root = fs.mkdtempSync(path.join(os.tmpdir(), 'vynx-nav-'));
const php = process.argv[2];
if (!php || !fs.existsSync(php)) throw Error('Pass the local PHP executable');
let server, checks = 0;
const pass = name => { checks++; console.log('PASS: ' + name); };
function copy(from, to = from) {
    const dest = path.join(root, to);
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.copyFileSync(path.join(source, from), dest);
}
async function client(scenario = 'normal') {
    let cookie = '';
    async function request(route, data) {
        const r = await fetch(base + route, { redirect: 'manual', method: data ? 'POST' : 'GET',
            headers: { Cookie: cookie, ...(data ? { 'Content-Type': 'application/x-www-form-urlencoded' } : {}) },
            body: data && new URLSearchParams(data), signal: AbortSignal.timeout(5000) });
        const set = r.headers.getSetCookie();
        if (set.length) cookie = set.map(x => x.split(';')[0]).join('; ');
        assert.ok(r.status < 500, 'Fixture server error');
        return r;
    }
    await request('/fixture', { scenario });
    return request;
}
const login = (request, returnTo, password = 'fixture-password', csrf = 'fixture-csrf') =>
    request('/model/login', { username: 'fixture', password, csrf_token: csrf, return_to: returnTo }).then(r => r.json());
const otp = (request, secret = '123456') => request('/model/authenticator', {
    type: 'VerifyGoogle2FA', token: 'fixture-token', csrf_token: 'fixture-csrf', secret,
}).then(r => r.json());
function runRedirect(body, url) {
    const location = new URL(url);
    let result;
    const proxy = { get hash() { return location.hash; }, set href(value) { result = new URL(value, url).href; } };
    vm.runInNewContext(body.match(/<script>([\s\S]*?)<\/script>/)[1], { location: proxy, encodeURIComponent });
    return result;
}
let base;
(async () => {
    try {
        for (const f of ['functions.php', 'profile.php', 'auth_navigation.php', 'google_link.php', 'google_auth_security.php']) copy('backend/services/' + f);
        for (const f of ['login.php', 'authenticator.php', 'google.php']) copy('backend/controllers/client/' + f);
        copy('tests/fixtures/auth-navigation/init.php', 'backend/bootstrap/init.php');
        copy('tests/fixtures/auth-navigation/router.php', 'router.php');
        fs.mkdirSync(path.join(root, 'sessions'));
        const port = await new Promise(resolve => { const s = net.createServer(); s.listen(0, '127.0.0.1', () => { const p = s.address().port; s.close(() => resolve(p)); }); });
        base = 'http://127.0.0.1:' + port;
        let errors = '';
        server = spawn(php, ['-d', 'session.save_path=' + path.join(root, 'sessions'), '-S', '127.0.0.1:' + port, 'router.php'], {
            cwd: root, env: { ...process.env, VYNX_NAV_FIXTURE_SOURCE: source }, stdio: ['ignore', 'ignore', 'pipe'], windowsHide: true,
        });
        server.stderr.on('data', b => { errors += b; });
        await new Promise((resolve, reject) => {
            server.on('error', reject);
            const start = Date.now();
            const timer = setInterval(async () => {
                try { await fetch(base + '/fixture'); clearInterval(timer); resolve(); }
                catch { if (Date.now() - start > 5000) { clearInterval(timer); reject(Error('Fixture startup timed out')); } }
            }, 100);
        });
        const target = '/customer/security#account-password';
        const a = await client();
        const body = await (await a('/customer/security')).text();
        const moved = runRedirect(body, base + target);
        assert.equal(new URL(moved).searchParams.get('next'), target);
        pass('guest deep link retains fragment in login URL');
        assert.equal((await login(a, target)).redirect, target);
        pass('password login returns exact customer destination');
        assert.equal(runRedirect(await (await a('/login?next=' + encodeURIComponent(target))).text(), base + '/login'), base + target);
        pass('already signed-in login link returns directly without another login');
        const tabs = await client();
        assert.equal((await login(tabs, '/customer/ticket')).redirect, '/customer/ticket');
        assert.equal((await login(tabs, target)).redirect, target);
        pass('password tabs use their submitted destination, no shared pending destination');
        assert.equal((await login(await client(), 'https://evil.invalid')).redirect, '/home');
        pass('external destination rejected by real login controller');
        assert.equal((await login(await client('incomplete'), target)).redirect, target);
        assert.equal((await login(await client('incomplete'), '')).redirect, '/customer/profile?complete=1');
        pass('explicit view works with incomplete profile; default onboarding preserved');
        const b = await client('2fa');
        assert.equal((await login(b, target)).status, 'verify');
        assert.equal((await (await b('/fixture')).json()).authenticated, false);
        assert.equal((await otp(b, '000000')).status, 'error');
        assert.equal((await (await b('/fixture')).json()).authenticated, false);
        assert.equal((await otp(b)).redirect, target);
        assert.equal((await (await b('/fixture')).json()).pending, false);
        pass('2FA target survives wrong OTP and is used only after verification');
        const c = await client();
        assert.equal((await otp(c)).status, 'error');
        assert.equal((await login(c, target, 'wrong')).status, 'error');
        assert.equal((await login(c, target, 'fixture-password', 'wrong')).status, 'error');
        assert.equal((await (await c('/fixture')).json()).authenticated, false);
        pass('wrong password, bad CSRF and missing pending 2FA never authenticate');
        const banned = await client('banned');
        assert.equal((await login(banned, target)).status, 'error');
        assert.equal((await (await banned('/fixture')).json()).authenticated, false);
        pass('return target cannot bypass account ban');
        for (const scenario of ['normal', '2fa']) {
            const g = await client(scenario);
            const start = await g('/login/google?next=' + encodeURIComponent(target));
            assert.equal(start.status, 302);
            const state = new URL(start.headers.get('location'), base).searchParams.get('state');
            const callback = await g('/login/google?code=normal&state=' + state + '&next=' + encodeURIComponent('/customer/ticket'));
            assert.equal(callback.status, 303);
            if (scenario === '2fa') {
                assert.equal(callback.headers.get('location'), '/verify/fixture-token');
                assert.equal((await otp(g)).redirect, target);
            } else assert.equal(callback.headers.get('location'), target);
            pass('Google ' + scenario + ' returns session-bound destination, not callback input');
        }
        const g = await client();
        await g('/login/google?next=' + encodeURIComponent(target));
        const denied = await g('/login/google?code=normal&state=wrong');
        assert.equal(denied.headers.get('location'), '/login');
        assert.equal((await (await g('/fixture')).json()).authenticated, false);
        pass('invalid OAuth state denies destination and authentication');
        assert.ok(!/Fatal error|Uncaught|Warning:/.test(errors), 'PHP fixture warnings');
        console.log(checks + '/' + checks + ' HTTP checks passed; fake DB/Google/OTP only.');
    } finally {
        if (server && server.exitCode === null) { server.kill(); await new Promise(resolve => server.once('exit', resolve)); }
        const resolved = path.resolve(root);
        assert.equal(path.dirname(resolved), path.resolve(os.tmpdir()));
        assert.ok(path.basename(resolved).startsWith('vynx-nav-'));
        fs.rmSync(resolved, { recursive: true, force: true });
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
