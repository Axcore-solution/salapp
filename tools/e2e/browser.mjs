// Browser harness for environments where the app cannot listen on a port (shared hosting).
// Every request the browser makes to http://salapp.local is answered by running the real Laravel kernel remotely over SSH
// (tools/proxy_request.php); /assets/* files are served from the local checkout. Cookies/sessions work as in a real browser.
//
// env: SALAPP_SSH (full ssh command prefix), SALAPP_REMOTE_DIR, SALAPP_E2E_NODE_MODULES (path with playwright-core), CHROME_PATH
import { spawnSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { readFileSync, existsSync, mkdirSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
export const REPO = path.resolve(here, '..', '..');
const require = createRequire(path.join(process.env.SALAPP_E2E_NODE_MODULES || 'C:/Users/FNadeem/Documents/GitHub/axcore-saas-e2e', 'x.js'));
const { chromium } = require('playwright-core');

export const BASE = 'http://salapp.local';
const SSH = (process.env.SALAPP_SSH || '').split(' ').filter(Boolean);
const REMOTE = process.env.SALAPP_REMOTE_DIR || '/home/customer/salapp_dev';
const MIME = { '.css': 'text/css', '.js': 'text/javascript', '.png': 'image/png', '.ico': 'image/x-icon', '.woff2': 'font/woff2', '.webmanifest': 'application/manifest+json', '.txt': 'text/plain', '.svg': 'image/svg+xml' };

let chain = Promise.resolve();
const serial = (fn) => (chain = chain.then(fn, fn));

function proxy(spec) {
  const r = spawnSync(SSH[0], [...SSH.slice(1), `cd ${REMOTE} && php tools/proxy_request.php`], { input: JSON.stringify(spec), maxBuffer: 256 * 1024 * 1024, encoding: 'utf8' });
  if (r.status !== 0) throw new Error('proxy failed: ' + r.stderr);
  const out = r.stdout.slice(r.stdout.indexOf('{"status"'));
  return JSON.parse(out);
}

export async function launch({ width = 1360, height = 900, mobile = false } = {}) {
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: mobile ? 2 : 1, isMobile: mobile, hasTouch: mobile, locale: 'en-US', timezoneId: 'America/New_York' });
  const log = [];
  await context.route(/^http:\/\/salapp\.local\/.*/, (route) => {
    const req = route.request(); const url = new URL(req.url());
    const file = path.join(REPO, 'public', decodeURIComponent(url.pathname));
    if (req.method() === 'GET' && /^\/(assets\/|favicon\.ico|manifest\.webmanifest|robots\.txt)/.test(url.pathname) && existsSync(file)) {
      return route.fulfill({ status: 200, body: readFileSync(file), headers: { 'content-type': MIME[path.extname(file)] || 'application/octet-stream' } });
    }
    return serial(async () => {
      const headers = await req.allHeaders();
      const cookies = {};
      for (const part of (headers.cookie || '').split(/;\s*/)) { const i = part.indexOf('='); if (i > 0) { try { cookies[part.slice(0, i)] = decodeURIComponent(part.slice(i + 1)); } catch { cookies[part.slice(0, i)] = part.slice(i + 1); } } }
      const body = req.postDataBuffer();
      const res = proxy({ method: req.method(), uri: req.url(), headers: { accept: headers.accept, 'content-type': headers['content-type'], 'x-requested-with': headers['x-requested-with'], 'x-csrf-token': headers['x-csrf-token'], 'x-xsrf-token': headers['x-xsrf-token'], 'accept-language': headers['accept-language'], referer: headers.referer, origin: headers.origin }, cookies, content_type: headers['content-type'], body: body ? body.toString('base64') : '' });
      log.push(`${req.method()} ${url.pathname}${url.search} -> ${res.status}`);
      const h = {};
      for (const [k, v] of Object.entries(res.headers)) { if (!/^(transfer-encoding|content-length|connection)$/i.test(k)) h[k] = Array.isArray(v) ? v.join(', ') : v; }
      if (res.cookies.length) h['set-cookie'] = res.cookies.join('\n');
      const loc = [].concat(res.headers.location || res.headers.Location || [])[0];
      if ([301, 302, 303, 307, 308].includes(res.status) && loc) {
        // Redirects of fulfilled responses are not routed again by the browser: hand it a shim page that navigates (cookies are kept).
        delete h.location; delete h.Location;
        h['content-type'] = 'text/html; charset=utf-8';
        return route.fulfill({ status: 200, headers: h, body: `<!doctype html><meta charset=utf-8><script>location.replace(${JSON.stringify(loc)})</script>` });
      }
      await route.fulfill({ status: res.status, headers: h, body: Buffer.from(res.body, 'base64') });
    });
  });
  return { browser, context, log };
}

export function shotDir(...p) { const d = path.join(REPO, 'docs', 'screens', ...p); mkdirSync(d, { recursive: true }); return d; }
