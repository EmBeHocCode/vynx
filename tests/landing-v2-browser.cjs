const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const args = Object.fromEntries(process.argv.slice(2).map(arg => {
  const index = arg.indexOf('=');
  return [arg.slice(0, index), arg.slice(index + 1)];
}));
const base = args['--url'] || 'http://localhost/vynx_v1.1.0/';
assert.match(base, /^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?\//);
const { chromium } = require(args['--module'] || 'playwright');
const output = args['--out'] || path.join(require('node:os').tmpdir(), 'vynx-landing-v2');
fs.mkdirSync(output, { recursive: true });
const source = path.resolve(__dirname, '..');
const previous = execFileSync('rtk', ['proxy', 'git', 'show', 'HEAD:frontend/pages/landing/index.php'], { cwd: source, encoding: 'utf8' });
const current = fs.readFileSync(path.join(source, 'frontend/pages/landing/index.php'), 'utf8');
const hero = html => html.match(/<section class="landing-hero landing-section"[\s\S]*?<\/section>/)[0].replace(/\s+/g, ' ').trim();
const approvedHeroCopy = html => html
  .replace('Hạ tầng cloud sẵn sàng cho dự án thật', 'Hạ tầng cloud sẵn sàng cho dự án của bạn')
  .replace('Triển khai dịch vụ trong vài phút với cấu hình rõ ràng, hiệu năng ổn định và Console dễ quản lý — để bạn dành thời gian cho sản phẩm, không phải xử lý hạ tầng.', 'Hạ tầng mạnh mẽ, vận hành ổn định và sẵn sàng mở rộng. Từ website đến hệ thống doanh nghiệp, Vynx mang đến giải pháp Cloud linh hoạt cho mọi quy mô.');
assert.equal(hero(current), approvedHeroCopy(hero(previous)), 'Chỉ thay hai đoạn chữ hero đã được duyệt, giữ nguyên markup');
const oldCss = execFileSync('rtk', ['proxy', 'git', 'show', 'HEAD:frontend/public/assets/css/landing.css'], { cwd: source, encoding: 'utf8' });
const newCss = fs.readFileSync(path.join(source, 'frontend/public/assets/css/landing.css'), 'utf8');
const protectedRules = css => [...css.matchAll(/(?:^|\n)([^{}]+)\{([^{}]*)\}/g)]
  .filter(match => match[1].includes('.landing-hero') || match[1].trim().startsWith(':root'))
  .map(match => (match[1] + '{' + match[2] + '}').replace(/\s+/g, ' ').trim());
assert.deepEqual(protectedRules(newCss), protectedRules(oldCss), 'Giữ nguyên CSS hero và token global, cho phép thay đổi khác ngoài task');

(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'msedge' });
  const errors = [];
  const results = [];
  const metrics = [];
  try {
    const context = await browser.newContext({ viewport: { width: 1440, height: 960 } });
    await context.addInitScript(() => {
      window.landingMetrics = { lcp: null, cls: 0, maxInteractionDuration: 0 };
      new PerformanceObserver(list => {
        for (const entry of list.getEntries()) window.landingMetrics.lcp = entry.startTime;
      }).observe({ type: 'largest-contentful-paint', buffered: true });
      new PerformanceObserver(list => {
        for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.landingMetrics.cls += entry.value;
      }).observe({ type: 'layout-shift', buffered: true });
      new PerformanceObserver(list => {
        for (const entry of list.getEntries()) if (entry.interactionId) window.landingMetrics.maxInteractionDuration = Math.max(window.landingMetrics.maxInteractionDuration, entry.duration);
      }).observe({ type: 'event', buffered: true, durationThreshold: 16 });
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base, { waitUntil: 'networkidle' });
    if (args['--before'] === 'true') {
      await page.screenshot({ path: path.join(output, 'before-1440.png'), fullPage: true });
      await page.setViewportSize({ width: 390, height: 844 });
      await page.screenshot({ path: path.join(output, 'before-390.png'), fullPage: true });
      console.log('Đã chụp giao diện trước khi sửa.');
      return;
    }
    for (const theme of ['dark', 'light']) {
      await page.evaluate(value => localStorage.setItem('vynx-theme', value), theme);
      for (const width of [320, 360, 390, 768, 1024, 1366, 1440, 1920]) {
        await page.setViewportSize({ width, height: width < 768 ? 844 : 960 });
        await page.goto(base, { waitUntil: 'networkidle' });
        await page.locator('.landing-hero').waitFor();
        assert.equal((await page.locator('.landing-eyebrow').textContent()).trim(), 'Hạ tầng cloud sẵn sàng cho dự án của bạn');
        assert.equal((await page.locator('.landing-hero-copy > p').textContent()).trim(), 'Hạ tầng mạnh mẽ, vận hành ổn định và sẵn sàng mở rộng. Từ website đến hệ thống doanh nghiệp, Vynx mang đến giải pháp Cloud linh hoạt cho mọi quy mô.');
        await page.evaluate(async () => {
          await document.fonts.ready;
          for (const image of document.images) {
            image.loading = 'eager';
            await image.decode().catch(() => {});
          }
        });
        const state = await page.evaluate(() => ({
          overflow: document.documentElement.scrollWidth > innerWidth + 1,
          images: [...document.images].filter(img => img.getAttribute('src') && (!img.complete || !img.naturalWidth)).map(img => img.src),
          headings: document.querySelectorAll('h1').length,
          background: getComputedStyle(document.documentElement).getPropertyValue('--landing-background').trim(),
          primary: getComputedStyle(document.documentElement).getPropertyValue('--landing-primary').trim(),
          brokenAnchors: [...document.querySelectorAll('a[href^="#"]')].filter(a => !document.getElementById(a.hash.slice(1))).map(a => a.hash),
          colliding: [...document.querySelectorAll('.v2-card, .v2-plan, .v2-hero-copy, .landing-eyebrow, .landing-hero-copy > p')].filter(el => el.scrollWidth > el.clientWidth + 2).map(el => el.className)
        }));
        assert.equal(state.overflow, false, `${theme} ${width}: tràn ngang`);
        assert.deepEqual(state.images, [], `${theme} ${width}: ảnh lỗi`);
        assert.equal(state.headings, 1);
        assert.equal(state.background, theme === 'dark' ? '#111113' : '#fafafa');
        assert.equal(state.primary, theme === 'dark' ? '#fb7185' : '#e11d48');
        assert.deepEqual(state.brokenAnchors, []);
        assert.deepEqual(state.colliding, []);
        if (width <= 900) {
          await page.locator('[data-landing-menu-toggle]').click();
          assert.equal(await page.locator('[data-landing-menu-toggle]').getAttribute('aria-expanded'), 'true');
          await page.keyboard.press('Escape');
          assert.equal(await page.locator('[data-landing-menu-toggle]').getAttribute('aria-expanded'), 'false');
        }
        await page.evaluate(() => document.activeElement?.blur());
        await page.screenshot({ path: path.join(output, `${theme}-${width}.png`), fullPage: true });
        if (width === 390 || width === 1440) {
          for (const [selector, name] of [['.v2-service-grid', 'services'], ['#san-pham', 'pricing'], ['#console', 'console']]) {
            await page.locator(selector).screenshot({ path: path.join(output, `${theme}-${width}-${name}.png`), style: '.landing-header, .landing-skip-link { visibility: hidden !important; }' });
          }
        }
        metrics.push({ theme, width, ...(await page.evaluate(() => window.landingMetrics)) });
        results.push(`${theme} ${width}px: màu, ảnh, menu, nội dung, không tràn ngang`);
        console.log('PASS: ' + results.at(-1));
      }
    }
    const summary = page.locator('#faq summary').first();
    await summary.focus();
    await page.keyboard.press('Enter');
    assert.equal(await summary.evaluate(el => el.parentElement.open), true);
    await page.keyboard.press('Space');
    assert.equal(await summary.evaluate(el => el.parentElement.open), false);
    results.push('FAQ hoạt động bằng bàn phím Enter/Space');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('[data-landing-menu-toggle]').click();
    await page.locator('[data-landing-theme-toggle]').click();
    assert.equal(await page.evaluate(() => localStorage.getItem('vynx-theme')), 'dark');
    results.push('Nút đổi theme lưu lựa chọn dùng chung với Console');
    await page.locator('[data-support-chat-open]').first().click();
    assert.equal(await page.locator('[data-landing-menu-toggle]').getAttribute('aria-expanded'), 'false');
    assert.equal(await page.locator('#landing-support-chat').isVisible(), true);
    await page.keyboard.press('Escape');
    results.push('Chat hỗ trợ vẫn mở được từ menu mobile');
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.reload({ waitUntil: 'networkidle' });
    assert.equal(await page.locator('.v2-service').first().evaluate(el => getComputedStyle(el).animationName), 'none');
    results.push('Tôn trọng reduced motion');
    const localLinks = await page.locator('a[href]').evaluateAll(links => [...new Set(links.map(a => a.href))].filter(href => {
      const url = new URL(href);
      return url.origin === location.origin && !url.hash && !/\/logout(?:\?|$)/.test(url.pathname);
    }));
    for (const href of localLinks) {
      const response = await context.request.get(href);
      assert(response.status() < 400, `Liên kết lỗi ${response.status()}: ${href}`);
    }
    results.push(`${localLinks.length} liên kết nội bộ trả HTTP thành công hoặc chuyển tới đăng nhập`);
    assert.deepEqual(errors, []);
    const performance = await page.evaluate(() => ({
      navigation: performance.getEntriesByType('navigation').map(n => ({ duration: Math.round(n.duration), transferSize: n.transferSize })),
      images: performance.getEntriesByType('resource').filter(n => /landing.*\.(webp|png)/.test(n.name)).map(n => ({ name: n.name, bytes: n.transferSize }))
    }));
    fs.writeFileSync(path.join(output, 'result.json'), JSON.stringify({ results, errors, metrics, performance }, null, 2));
    console.log(`${results.length} nhóm kiểm tra thành công. Ảnh: ${output}`);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
