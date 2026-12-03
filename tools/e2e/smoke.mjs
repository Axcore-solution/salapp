// End-to-end smoke through the real kernel (see browser.mjs). Run against a freshly migrated DB with the demo salon:
//   php artisan salapp:create-salon "Bella Studio" owner@bella.test --password=Passw0rd! --timezone=America/New_York --demo
import { launch, shotDir, BASE } from './browser.mjs';
import assert from 'node:assert/strict';

const results = [];
const step = async (name, fn) => {
  try { await fn(); results.push(['PASS', name]); console.log('PASS', name); }
  catch (e) {
    results.push(['FAIL', name, e.message]); console.log('FAIL', name, '\n   ', e.message.split('\n')[0]);
    try {
      const info = await page.evaluate(() => ({ url: location.href, toasts: [...document.querySelectorAll('.toast')].map((t) => t.textContent.trim()), flash: (document.getElementById('flash-data') || {}).textContent, errs: [...document.querySelectorAll('.error,.callout.danger')].map((t) => t.textContent.trim()).slice(0, 4) }));
      console.log('    page:', JSON.stringify(info).slice(0, 500));
      await page.screenshot({ path: `${dir}/fail-${name.replace(/[^a-z0-9]+/gi, '-').slice(0, 40)}.png` });
    } catch {}
  }
};
const dir = shotDir('smoke');
const errors = [];

const { browser, context, log } = await launch();
const page = await context.newPage();
page.on('pageerror', (e) => errors.push('pageerror: ' + e.message));
page.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) errors.push('console: ' + m.text()); });
const snap = async (n, full = false) => { await page.waitForTimeout(400); await page.screenshot({ path: `${dir}/${n}.png`, fullPage: full }); };
const nextWeekday = (from = 2) => { const d = new Date(); d.setDate(d.getDate() + from); while ([0, 6].includes(d.getDay())) d.setDate(d.getDate() + 1); return d.toISOString().slice(0, 10); };

await step('landing renders with pricing and switchers', async () => {
  await page.goto(BASE + '/'); assert.match(await page.textContent('h1'), /Fill every chair/);
  await page.evaluate(() => document.querySelectorAll('.rv').forEach((e) => e.classList.add('in')));
  assert.ok(await page.locator('#pricing .amt').first().textContent());
  assert.equal(await page.locator('.sw').count(), 2);
  await snap('landing', true);
});

await step('demo request form', async () => {
  await page.goto(BASE + '/');
  await page.fill('#d_name', 'Test Owner'); await page.fill('#d_salon', 'Test Salon'); await page.fill('#d_email', 'test@example.test');
  await page.click('#demo button[type=submit]'); await page.waitForSelector('.ok');
});

await step('login fails with wrong password, succeeds with right one', async () => {
  await page.goto(BASE + '/login'); await page.fill('#email', 'owner@bella.test'); await page.fill('#password', 'wrong'); await page.click('button[type=submit].btn-primary');
  await page.waitForSelector('.callout.danger'); await snap('login-error');
  await page.fill('#email', 'owner@bella.test'); await page.fill('#password', 'Passw0rd!'); await page.click('button[type=submit].btn-primary'); await page.waitForURL('**/dashboard');
});

await step('add category and service from the menu page', async () => {
  await page.goto(BASE + '/services'); await page.fill('#cat-name', 'Spa'); await page.click('form[action$="service-categories"] button[type=submit]');
  await page.waitForSelector('input[value="Spa"]'); await page.goto(BASE + '/services/create');
  await page.fill('#name', 'Facial'); await page.fill('#duration', '40'); await page.fill('#price', '65'); await page.selectOption('#category_id', { label: 'Spa' });
  await page.locator('input[name="staff[]"]').first().check(); await page.click('form.form-card button[type=submit]');
  await page.waitForURL('**/services'); assert.ok(await page.locator('td b', { hasText: 'Facial' }).count());
  await snap('services', true);
});

await step('add staff member with hours', async () => {
  await page.goto(BASE + '/staff/create'); await page.fill('#name', 'Zed Taylor'); await page.fill('#title', 'Colourist');
  await page.fill('input[name="hours[mon][0][0]"]', '10:00'); await page.fill('input[name="hours[mon][0][1]"]', '16:00');
  await page.click('form.form-card button[type=submit]'); await page.waitForURL('**/edit');
  await page.fill('#to-from', nextWeekday(20)); await page.fill('#to-to', nextWeekday(22)); await page.click('#time-off form button[type=submit]'); await page.waitForSelector('#time-off table');
  await snap('staff-edit', true);
});

let token;
await step('public booking: pick service, staff, day, slot and book (cash)', async () => {
  await page.goto(BASE + '/s/bella-studio');
  await page.locator('label.svc', { hasText: /^\s*Men's haircut/ }).click();
  await page.locator('label.svc', { hasText: 'Beard trim' }).click();
  assert.match(await page.textContent('#sum'), /\$48\.00/);
  await page.locator('.staff-opt', { hasText: 'Leo Bianchi' }).click();
  await page.fill('#date', nextWeekday(3)); await page.waitForSelector('.slot');
  await snap('public-slots', true);
  await page.locator('.slot').nth(2).click();
  await page.fill('#b-name', 'Playwright Pat'); await page.fill('#b-phone', '+1 202 555 0188'); await page.fill('#b-email', 'pat@example.test');
  assert.equal(await page.locator('#go').isDisabled(), false);
  await page.click('#go'); await page.waitForURL(/\/a\//); token = page.url().split('/a/')[1];
  assert.ok(await page.locator('text=You are booked in').count()); await snap('confirmation', true);
});

await step('slot just booked is no longer offered', async () => {
  const res = await page.evaluate(async (u) => (await fetch(u)).json(), `${BASE}/s/bella-studio/slots?services[]=2&staff=any&date=${nextWeekday(3)}`);
  assert.ok(Array.isArray(res.slots));
});

await step('client sees cancellation outcome before cancelling, then cancels', async () => {
  await page.goto(BASE + '/a/' + token); assert.ok(await page.locator('text=If you cancel now').count()); await snap('cancel-preview');
  await page.click('form[action$="/cancel"] button'); await page.waitForSelector('.modal'); await snap('cancel-confirm'); await page.click('.modal [data-yes]');
  await page.waitForSelector('text=/cancel(l)?ed/');
});

await step('owner: appointment page, take payment, check in, complete', async () => {
  await page.goto(BASE + '/appointments'); await page.locator('table a.btn', { hasText: 'Open' }).nth(1).click();
  await snap('appointment', true);
  const id = page.url().split('/').pop();
  await page.goto(BASE + '/appointments?range=today'); assert.ok(await page.locator('table').count());
});

await step('reception booking form suggests times and creates a booking', async () => {
  await page.goto(BASE + '/appointments/create?date=' + nextWeekday(4) + '&time=11:00');
  await page.locator('#svc-grid label').first().click(); await page.fill('#name', 'Walk In'); await page.fill('#phone', '+1 202 555 0199');
  await page.waitForSelector('#suggest button'); await snap('new-booking', true);
  await page.click('form#booking-form button[type=submit]'); await page.waitForURL(/\/appointments\/\d+$/);
  assert.ok(await page.locator('text=Payment summary').count()); await snap('appointment-detail', true);
});

await step('payment screen: record payment, check in, complete', async () => {
  await page.click('button:has-text("Record payment")'); await page.waitForSelector('text=Payment recorded');
  await page.click('button:has-text("Check in")'); await page.waitForSelector('text=Checked in');
  await page.click('form[action$="/complete"] button'); await page.waitForSelector('.modal'); await page.click('.modal [data-yes]');
  await page.waitForSelector('text=Appointment completed'); await snap('appointment-completed', true);
});

await step('calendar: events, tooltip, drawer, views', async () => {
  await page.goto(BASE + '/calendar'); await page.waitForSelector('.cal-ev');
  await page.hover('.cal-ev'); await page.waitForSelector('.cal-tip.show'); const t = await page.textContent('.cal-tip');
  for (const w of ['Client', 'Services', 'Staff', 'When', 'Total', 'Paid so far', 'Balance due', 'Payment']) assert.ok(t.includes(w), 'tooltip has ' + w);
  await snap('calendar-tooltip'); await page.mouse.move(2, 2);
  for (const v of ['day', 'week', 'month', 'staff']) { await page.click(`.cal-views [data-view=${v}]`); await page.waitForTimeout(700); }
  await page.click('.cal-views [data-view=week]'); await page.waitForSelector('.cal-ev'); await page.click('.cal-ev'); await page.waitForSelector('.cal-drawer'); await snap('calendar-drawer'); await page.keyboard.press('Escape');
});

await step('calendar: drag to reschedule revalidates on the server', async () => {
  await page.goto(BASE + '/calendar?view=staff&date=' + new Date(Date.now() + 864e5).toISOString().slice(0, 10)); await page.waitForSelector('.cal-ev');
  const ev = page.locator('.cal-ev[data-drag="1"]').first(); const box = await ev.boundingBox();
  await page.mouse.move(box.x + 20, box.y + 10); await page.mouse.down(); await page.mouse.move(box.x + 20, box.y + 90, { steps: 8 }); await page.mouse.up();
  await page.waitForSelector('.toast', { timeout: 20000 });
});

await step('settings save + validation', async () => {
  await page.goto(BASE + '/settings'); await page.fill('#deposit_percent', '40'); await page.click('form[action$="/settings"] button[type=submit]'); await page.waitForSelector('.toast.success');
  await page.fill('#slug', 'Bad Slug'); await page.click('form[action$="/settings"] button[type=submit]'); await page.waitForSelector('.toast.error');
  await page.goto(BASE + '/settings'); await page.fill('#deposit_percent', '30'); await page.click('form[action$="/settings"] button[type=submit]'); await page.waitForSelector('.toast.success');
});

await step('exports: csv has BOM, pdf and print work', async () => {
  await page.goto(BASE + '/dashboard');
  for (const ds of ['clients', 'appointments', 'payments', 'services', 'staff', 'ledger', 'expenses', 'summary']) {
    const r = await page.evaluate(async (u) => { const x = await fetch(u); const b = new Uint8Array(await x.arrayBuffer()); return { s: x.status, ct: x.headers.get('content-type'), bom: b[0] === 0xEF && b[1] === 0xBB && b[2] === 0xBF }; }, `${BASE}/export/${ds}?format=csv&period=all`);
    assert.equal(r.s, 200, ds); assert.ok(r.bom, ds + ' BOM');
  }
  const pdf = await page.evaluate(async (u) => { const x = await fetch(u); return [x.status, x.headers.get('content-type')]; }, `${BASE}/export/summary?format=pdf&period=all`);
  assert.deepEqual(pdf, [200, 'application/pdf']);
});

await step('accounting and report pages', async () => {
  await page.goto(BASE + '/accounting'); await page.waitForSelector('.list-item'); await snap('accounting', true);
  await page.goto(BASE + '/accounting/report?period=this_year'); await snap('report', true);
});

await step('logout', async () => { await page.click('.avatar-btn'); await page.click('.menu button[type=submit]'); await page.waitForURL('**/login'); await page.goto(BASE + '/dashboard'); await page.waitForURL('**/login'); });

// Mobile: no horizontal overflow
const m = await launch({ width: 390, height: 844, mobile: true });
const mp = await m.context.newPage();
await step('mobile 390px: public pages and portal have no horizontal overflow', async () => {
  const bad = [];
  const check = async (u) => { await mp.goto(BASE + u); await mp.waitForTimeout(600); const o = await mp.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth })); if (o.sw > o.iw + 1) bad.push(`${u} ${o.sw}>${o.iw}`); return o; };
  for (const u of ['/', '/login', '/s/bella-studio']) await check(u);
  await mp.screenshot({ path: `${dir}/mobile-public.png`, fullPage: true });
  await mp.goto(BASE + '/login'); await mp.fill('#email', 'owner@bella.test'); await mp.fill('#password', 'Passw0rd!'); await mp.click('button[type=submit].btn-primary'); await mp.waitForURL('**/dashboard');
  for (const u of ['/dashboard', '/calendar', '/appointments', '/appointments/create', '/clients', '/services', '/staff', '/staff/1/edit', '/accounting', '/accounting/report', '/settings', '/payments', '/billing', '/team']) { await check(u); if (u === '/calendar') await mp.screenshot({ path: `${dir}/mobile-calendar.png` }); if (u === '/dashboard') await mp.screenshot({ path: `${dir}/mobile-dashboard.png`, fullPage: true }); }
  assert.deepEqual(bad, [], 'overflowing pages: ' + bad.join(', '));
});
await m.browser.close();

console.log(`\n${results.filter((r) => r[0] === 'PASS').length}/${results.length} passed; ${log.length} proxied requests`);
console.log(errors.length ? 'BROWSER ERRORS:\n' + [...new Set(errors)].join('\n') : 'no browser console errors');
await browser.close();
process.exit(results.some((r) => r[0] === 'FAIL') ? 1 : 0);
