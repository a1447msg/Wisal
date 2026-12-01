const { chromium } = require('playwright');
const BASE = 'http://localhost:8000';
const SHOTS = '/home/user/Wisal/docs/screenshots/';
const log = (...a) => console.log('•', ...a);
(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, acceptDownloads: true });
  const page = await ctx.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  page.on('console', m => { if (m.type() === 'error' && !/favicon|fonts\.g/.test(m.text())) errors.push('console: ' + m.text()); });
  const step = async (name, fn) => { try { await fn(); log('OK  ', name); } catch (e) { log('FAIL', name, e.message.split('\n')[0]); await page.screenshot({ path: '/tmp/claude-0/pw/fail-' + name.replace(/\W+/g, '_') + '.png', fullPage: true }); throw e; } };
  const saveBtn = () => page.locator('form button[type=submit]').first();

  await step('login as owner', async () => {
    await page.goto(BASE + '/admin/login');
    await page.fill('input[type=email]', 'owner@wisal.test');
    await page.fill('input[type=password]', 'Owner-Pass-2026!');
    await page.click('button[type=submit]');
    await page.waitForURL(BASE + '/admin');
  });

  await step('create custom page AR+EN and publish', async () => {
    await page.goto(BASE + '/admin/pages/create');
    await page.locator('[id="form.title.ar"]').fill('برامج الصيف');
    await page.locator('[id="form.title.en"]').fill('Summer programs');
    await page.locator('[id="form.excerpt.ar"]').fill('صفحة أنشئت من لوحة الإدارة دون تعديل الكود.');
    await page.locator('[id="form.excerpt.en"]').fill('Created from the admin panel without code changes.');
    await page.locator('[id="form.slug"]').fill('summer');
    await page.locator('[id="form.status"]').selectOption('published');
    await page.getByRole('switch', { name: 'نشر النسخة الإنجليزية' }).click();
    await page.getByRole('button', { name: /^إضافة$/ }).click();
    await page.waitForURL(/\/admin\/pages\/\d+\/edit/);
  });
  await step('page visible on site in both languages', async () => {
    const p = await ctx.newPage();
    await p.goto(BASE + '/ar/summer'); if (!(await p.content()).includes('برامج الصيف')) throw new Error('ar missing');
    await p.goto(BASE + '/en/summer'); if (!(await p.content()).includes('Summer programs')) throw new Error('en missing');
    await p.close();
  });

  await step('create program AR+EN, open registration, publish', async () => {
    await page.goto(BASE + '/admin/programs/create');
    await page.locator('[id="form.title.ar"]').fill('دورة السباحة للأطفال');
    await page.locator('[id="form.title.en"]').fill('Kids swimming course');
    await page.locator('[id="form.summary.ar"]').fill('تعلم السباحة بأمان على شاطئ أبحر.');
    await page.locator('[id="form.summary.en"]').fill('Learn to swim safely at Abhur beach.');
    await page.locator('[id="form.slug"]').fill('kids-swimming');
    await page.locator('[id="form.status"]').selectOption('published');
    await page.getByRole('switch', { name: 'نشر النسخة الإنجليزية' }).click();
    await page.getByRole('tab', { name: 'التسجيل' }).click();
    await page.locator('[id="form.registration_mode"]').selectOption('open');
    await page.locator('[id="form.capacity"]').fill('2');
    await page.getByRole('button', { name: /^إضافة$/ }).click();
    await page.waitForURL(/\/admin\/programs\/\d+\/edit/);
  });

  await step('create event AR+EN and publish', async () => {
    await page.goto(BASE + '/admin/events/create');
    await page.locator('[id="form.title.ar"]').fill('ملتقى الجيران');
    await page.locator('[id="form.title.en"]').fill('Neighbours meetup');
    await page.locator('[id="form.slug"]').fill('neighbours-meetup');
    await page.locator('[id="form.status"]').selectOption('published');
    await page.getByRole('switch', { name: 'نشر النسخة الإنجليزية' }).click();
    await page.getByRole('tab', { name: 'الاستهداف والموعد' }).click();
    const d = new Date(Date.now() + 10 * 86400000); const pad = n => String(n).padStart(2, '0');
    const start = page.locator('[id="form.starts_at"]');
    await start.fill(`${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T18:00`);
    await page.getByRole('button', { name: /^إضافة$/ }).click();
    await page.waitForURL(/\/admin\/events\/\d+\/edit/, { timeout: 15000 });
  });

  await step('public registration (mobile, Arabic)', async () => {
    const m = await browser.newContext({ ...require('playwright').devices['iPhone 13'], locale: 'ar-SA' });
    const p = await m.newPage();
    p.on('pageerror', e => errors.push('mobile: ' + e.message));
    await p.goto(BASE + '/ar/programs/kids-swimming');
    await p.screenshot({ path: SHOTS + 'mobile-ar-program.png', fullPage: true });
    await p.waitForTimeout(3200); // anti-bot minimum time
    await p.getByLabel('الاسم الكامل').fill('ريم عبدالله');
    await p.getByLabel('رقم الجوال').fill('0501234567');
    const ages = p.getByLabel('الفئة العمرية'); await ages.selectOption({ index: 2 });
    if (await p.locator('#f-neighborhood_id').count()) await p.locator('#f-neighborhood_id').selectOption({ index: 1 });
    await p.locator('#f-privacy_consent').check();
    await p.getByRole('button', { name: 'إرسال طلب التسجيل' }).click();
    try { await p.waitForURL(/registration\/received/, { timeout: 10000 }); } catch (e) { await p.screenshot({ path: '/tmp/claude-0/pw/fail-mobile.png', fullPage: true }); throw e; }
    const ref = await p.locator('strong.font-mono').innerText();
    log('     reference', ref);
    await p.screenshot({ path: SHOTS + 'mobile-ar-received.png', fullPage: true });
    await m.close();
  });

  await step('manage registration: accept', async () => {
    await page.goto(BASE + '/admin/registrations');
    await page.screenshot({ path: SHOTS + 'admin-registrations.png', fullPage: true });
    await page.getByRole('link', { name: /عرض/ }).first().click();
    await page.waitForURL(/\/admin\/registrations\/\d+$/);
    await page.getByRole('button', { name: 'تغيير الحالة' }).first().click();
    await page.getByRole('dialog').getByLabel('الحالة الجديدة').selectOption('accepted');
    await page.getByRole('dialog').getByRole('button', { name: /إرسال|تأكيد|Submit/ }).click();
    await page.waitForLoadState('networkidle'); await page.waitForTimeout(1500);
    await page.waitForTimeout(1200);
    if (!(await page.content()).includes('مقبول')) throw new Error('status not accepted');
    await page.screenshot({ path: SHOTS + 'admin-registration-view.png', fullPage: true });
  });

  await step('export CSV', async () => {
    const resp = await page.request.get(BASE + '/admin-export/registrations');
    const body = await resp.text();
    if (resp.status() !== 200 || !body.includes('ريم عبدالله')) throw new Error('export failed ' + resp.status());
    require('fs').writeFileSync('/tmp/claude-0/pw/export.csv', body);
  });

  await step('change identity colour from panel (with preview)', async () => {
    await page.goto(BASE + '/admin/site-settings');
    const input = page.getByLabel('لون أزرار الإجراء');
    await input.fill('#0F766E'); await input.press('Tab');
    await page.waitForTimeout(800);
    await page.screenshot({ path: SHOTS + 'admin-identity-settings.png', fullPage: true });
    await page.getByRole('button', { name: /^حفظ$/ }).click();
    await page.waitForTimeout(1200);
    const p = await ctx.newPage(); await p.goto(BASE + '/ar');
    if (!(await p.content()).includes('--color-accent-runtime:#0F766E')) throw new Error('colour not applied');
    await p.close();
    // restore default accent
    await input.fill('#B4501C'); await input.press('Tab'); await page.getByRole('button', { name: /^حفظ$/ }).click(); await page.waitForTimeout(800);
  });

  await step('invite limited-permission user', async () => {
    await page.goto(BASE + '/admin/users/create');
    await page.locator('[id="form.name"]').fill('محرر المحتوى');
    await page.locator('[id="form.email"]').fill('editor@wisal.test');
    await page.locator('select').filter({ hasText: 'العربية' }).first().selectOption('ar').catch(() => {});
    const roles = page.locator('[id="form.role_ids"]');
    await roles.click(); await page.getByLabel('الأدوار: بحث').fill('محرر'); await page.waitForTimeout(500); await page.keyboard.press('Enter'); await page.keyboard.press('Escape');
    await page.getByRole('button', { name: /^إضافة$/ }).click();
    await page.waitForTimeout(1500);
    const html = await page.content();
    const m = html.match(/http:\/\/localhost:8000\/account\/set-password\/[^\s<"]+/);
    if (!m) throw new Error('no invitation link shown');
    const p = await browser.newPage();
    await p.goto(m[0].replace(/&amp;/g, '&'));
    await p.fill('#password', 'Editor-Pass-2026x'); await p.fill('#password_confirmation', 'Editor-Pass-2026x');
    await p.click('button[type=submit]'); await p.waitForURL(/admin\/login/);
    await p.fill('input[type=email]', 'editor@wisal.test'); await p.fill('input[type=password]', 'Editor-Pass-2026x'); await p.click('button[type=submit]');
    await p.waitForURL(BASE + '/admin');
    const r = await p.goto(BASE + '/admin/registrations'); if (r.status() !== 403) throw new Error('editor reached registrations: ' + r.status());
    await p.close();
  });

  await step('admin screenshots AR/EN', async () => {
    await page.goto(BASE + '/admin'); await page.waitForTimeout(800);
    await page.screenshot({ path: SHOTS + 'admin-dashboard-ar.png', fullPage: true });
    await page.goto(BASE + '/admin/pages/1/edit'); await page.waitForTimeout(500);
    await page.screenshot({ path: SHOTS + 'admin-page-editor-ar.png', fullPage: true });
    await page.goto(BASE + '/admin-locale/en'); await page.goto(BASE + '/admin'); await page.waitForTimeout(800);
    await page.screenshot({ path: SHOTS + 'admin-dashboard-en.png', fullPage: true });
    await page.goto(BASE + '/admin-locale/ar');
  });

  await step('public screenshots desktop/mobile AR/EN', async () => {
    for (const [name, vp] of [['desktop', { width: 1366, height: 900 }], ['mobile', { width: 390, height: 844 }]]) {
      const c = await browser.newContext({ viewport: vp, deviceScaleFactor: 1 });
      const p = await c.newPage();
      p.on('pageerror', e => errors.push(name + ': ' + e.message));
      for (const url of ['/ar', '/en', '/ar/programs', '/ar/events', '/en/programs/kids-swimming', '/ar/contact']) {
        await p.goto(BASE + url, { waitUntil: 'networkidle' });
        const dir = await p.evaluate(() => document.documentElement.dir);
        const overflow = await p.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
        if (overflow) errors.push(`horizontal overflow on ${name} ${url}`);
        if ((url.startsWith('/ar') && dir !== 'rtl') || (url.startsWith('/en') && dir !== 'ltr')) errors.push('wrong dir ' + url);
        await p.screenshot({ path: SHOTS + `${name}${url.replace(/\//g, '-')}.png`, fullPage: true });
      }
      await c.close();
    }
  });

  console.log('BROWSER ERRORS:', errors.length ? errors : 'none');
  await browser.close();
})().catch(e => { console.error('ABORTED', e.message); process.exit(1); });
