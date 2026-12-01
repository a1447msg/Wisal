const { chromium } = require('playwright');
(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push('pageerror: ' + e.message));
  page.on('console', m => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
  await page.goto('http://localhost:8000/admin/login');
  await page.fill('input[type=email]', 'owner@wisal.test');
  await page.fill('input[type=password]', 'Owner-Pass-2026!');
  await page.click('button[type=submit]');
  await page.waitForURL('**/admin', { timeout: 15000 });
  const paths = process.argv.slice(2);
  for (const p of paths) {
    const before = errors.length;
    const resp = await page.goto('http://localhost:8000' + p, { waitUntil: 'networkidle' });
    const status = resp.status();
    const body = await page.content();
    const exc = body.match(/class="[^"]*exception[^"]*"|Whoops|ErrorException|Undefined (variable|array key|method)[^<]{0,120}/);
    console.log(status, p, exc ? 'EXC: ' + exc[0].slice(0, 160) : '', errors.length > before ? errors.slice(before).join(' | ').slice(0, 300) : '');
  }
  await browser.close();
})();
