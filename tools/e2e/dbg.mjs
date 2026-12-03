import { launch, BASE } from './browser.mjs';
const { browser, context, log } = await launch();
const page = await context.newPage();
page.on('requestfailed', r => console.log('FAILED', r.url(), r.failure()?.errorText));
try {
  await page.goto(BASE + '/login'); console.log('login ok', page.url());
  await page.fill('#email', 'owner@bella.test'); await page.fill('#password', 'Passw0rd!');
  await Promise.all([page.waitForNavigation({timeout: 20000}).catch(e => console.log('nav err', e.message)), page.click('button[type=submit].btn-primary')]);
  console.log('after', page.url(), (await context.cookies()).map(c => c.name));
} catch (e) { console.log('ERR', e.message); }
console.log(log.join('\n'));
await browser.close();
