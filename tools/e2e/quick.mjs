// Quick look: screenshots of the main screens. node tools/e2e/quick.mjs [name,...]
import { launch, shotDir, BASE } from './browser.mjs';

const only = (process.argv[2] || '').split(',').filter(Boolean);
const want = (n) => !only.length || only.includes(n);
const { browser, context, log } = await launch();
const page = await context.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push('pageerror: ' + e.message));
page.on('console', (m) => { if (m.type() === 'error') errors.push('console: ' + m.text()); });
const dir = shotDir('quick');
const snap = async (name, full = false) => { await page.waitForTimeout(500); await page.screenshot({ path: `${dir}/${name}.png`, fullPage: full }); console.log('shot', name); };

if (want('landing')) { await page.goto(BASE + '/'); await snap('landing', true); }
await page.goto(BASE + '/login');
if (want('login')) await snap('login');
await page.fill('#email', 'owner@bella.test'); await page.fill('#password', 'Passw0rd!'); await page.click('button[type=submit].btn-primary');
await page.waitForURL('**/dashboard');
if (want('dashboard')) await snap('dashboard', true);
if (want('calendar')) {
  await page.goto(BASE + '/calendar?view=staff'); await page.waitForSelector('.cal-ev', { timeout: 20000 }); await snap('calendar-staff');
  await page.hover('.cal-ev'); await page.waitForTimeout(300); await snap('calendar-tooltip');
  await page.mouse.move(5, 5);
  await page.click('.cal-views [data-view=week]'); await page.waitForSelector('.cal-ev'); await snap('calendar-week');
  await page.click('.cal-views [data-view=month]'); await page.waitForSelector('.cal-chip'); await snap('calendar-month');
  await page.click('.cal-views [data-view=day]'); await page.waitForSelector('.cal-ev'); await page.click('.cal-ev'); await page.waitForTimeout(400); await snap('calendar-drawer');
}
for (const [n, u] of [['appointments', '/appointments'], ['clients', '/clients'], ['services', '/services'], ['staff', '/staff'], ['accounting', '/accounting'], ['report', '/accounting/report'], ['settings', '/settings'], ['payments', '/payments'], ['billing', '/billing'], ['public', '/s/bella-studio'], ['new-booking', '/appointments/create']]) {
  if (want(n)) { await page.goto(BASE + u); await snap(n, true); }
}
console.log(log.length, 'proxied requests');
console.log(errors.join('\n') || 'no browser errors');
await browser.close();
