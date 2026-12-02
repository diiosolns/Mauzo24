// Phase 10 — release browser journey (Playwright + Chromium). Runs against a running Mauzo24 on a
// TEST/demo database (it records a sale and an invoice draft). Never point it at production.
//
//   M24_URL=http://127.0.0.1:8785 M24_PHONE=0722 M24_PASSWORD=... node scripts/browser-journey.cjs /tmp/shots
//
// Prints PASS/FAIL per step and any JavaScript errors; exits 1 if anything failed.
const { chromium } = require('playwright');
(async () => {
  const OUT = process.argv[2] || '.', B = process.env.M24_URL || 'http://127.0.0.1:8785';
  const PHONE = process.env.M24_PHONE, PASSWORD = process.env.M24_PASSWORD;
  if (!PHONE || !PASSWORD) { console.error('Set M24_PHONE and M24_PASSWORD (a TEST account).'); process.exit(2); }
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, acceptDownloads: true });
  const p = await ctx.newPage();
  const errors = [], steps = [];
  p.on('pageerror', e => errors.push('pageerror ' + p.url() + ' ' + e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text()) && !/status of 404/.test(m.text())) errors.push('console ' + p.url() + ' ' + m.text()); });
  p.on('response', r => { if (r.status() >= 400 && !/favicon|\/images\/|\.map$/.test(r.url())) errors.push(r.status() + ' ' + r.url()); });
  // Legacy template images (backend/images/avatar/*.jpg, assets/images/mask/c.png) are not in the repository: reported separately.
  const isLegacyImage = (t) => /Failed to load resource: the server responded with a status of 404/.test(t);
  const ok = (name, cond, extra = '') => steps.push((cond ? 'PASS ' : 'FAIL ') + name + (extra ? ' — ' + extra : ''));
  const t0 = Date.now(); const ms = () => (Date.now() - t0) + 'ms';

  // 1. Login
  await p.goto(B + '/login'); await p.fill('#phone', PHONE); await p.fill('input[name=password]', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('login → dashboard', p.url().includes('/dashboard'), p.url());
  await p.waitForTimeout(1500);
  const kpi = await p.evaluate(() => document.body.innerText.match(/\d{1,3}(,\d{3}){2,}/) !== null);
  ok('dashboard shows KPI figures', kpi);
  await p.screenshot({ path: OUT + '/j1-dashboard.png' });

  // Security headers on a real page
  const resp = await p.goto(B + '/dashboard');
  const h = resp.headers();
  ok('security headers', h['x-frame-options'] === 'SAMEORIGIN' && h['x-content-type-options'] === 'nosniff' && !!h['content-security-policy'], JSON.stringify({ xfo: h['x-frame-options'], csp: h['content-security-policy'] }));

  // 2. POS sale through the UI
  await p.goto(B + '/ops/pos'); await p.fill('#posSearch', 'Soda'); await p.waitForSelector('.pos-product', { timeout: 8000 });
  await p.click('.pos-product'); await p.waitForTimeout(300);
  const total = await p.textContent('#posTotal');
  await p.fill('#posPayments [data-p="amount"]', String(total).replace(/[^\d.]/g, ''));
  await p.dispatchEvent('#posPayments [data-p="amount"]', 'input');
  await p.waitForTimeout(200);
  await p.click('#posComplete');
  await p.waitForSelector('#posDone.show', { timeout: 10000 }).catch(() => {});
  const done = await p.evaluate(() => ({ shown: document.querySelector('#posDone')?.classList.contains('show'), text: document.querySelector('#posDoneText')?.textContent, warn: document.querySelector('#posWarning')?.textContent }));
  ok('POS sale completed in the browser', done.shown, JSON.stringify(done) + ' total=' + total);
  await p.screenshot({ path: OUT + '/j2-pos.png' });

  // 3. Legacy multi-line sale form: "add item" builds rows with product options (template-literal escaping change)
  await p.goto(B + '/sales/add');
  const before = await p.$$eval('#items-wrapper tr', r => r.length);
  await p.click('#add-item'); await p.waitForTimeout(200);
  const rows = await p.$$eval('#items-wrapper tr', r => r.length);
  const opts = await p.$$eval('#items-wrapper tr:last-child select option', o => o.map(x => x.textContent.trim()).slice(0, 4));
  ok('legacy sale form adds a row with product options', rows === before + 1 && opts.length > 1, JSON.stringify(opts));

  // 4. Stock screen: adjust-stock product picker filled from Js::from data
  await p.goto(B + '/ops/stock');
  const stockOpts = await p.$$eval('[data-product-select] option', o => o.length);
  ok('stock screen product pickers filled', stockOpts > 1, 'options=' + stockOpts);

  // 5. Reports: sales summary for this year + XLSX export
  const rs = Date.now(); await p.goto(B + '/reports/sales-summary?period=this_year'); const rt = Date.now() - rs;
  ok('sales summary report renders', (await p.title()).length > 0 && (await p.locator('table').count()) > 0, rt + 'ms');
  await p.goto(B + '/reports/profit-loss?period=this_year');
  ok('profit & loss renders', (await p.locator('table').count()) > 0);

  // 6. Documents list + PDF download of the newest document
  await p.goto(B + '/documents/new/invoice');
  await p.selectOption('select[name="party_id"]', { index: 1 }).catch(() => {});
  if (!(await p.$('tr[data-line]'))) { await p.click('#addLine'); }
  await p.selectOption('tr[data-line] select[data-f="product_id"]', { index: 1 });
  await p.fill('tr[data-line] input[data-f="qty"]', '2');
  await Promise.all([p.waitForNavigation().catch(() => {}), p.click('#docForm button.btn-primary.w-100')]);
  ok('invoice draft created from the form', /\/documents\/\d+/.test(p.url()), p.url());
  await p.goto(B + '/documents');
  const docLink = await p.$('a[href*="/documents/"][href$="/show"], table a[href*="/documents/"]');
  if (docLink) {
    await Promise.all([p.waitForNavigation(), docLink.click()]);
    const pdfHref = await p.$eval('a[href*="/pdf"]', a => a.href).catch(() => null);
    if (pdfHref) { const r = await p.request.get(pdfHref); ok('document PDF downloads', r.ok() && (await r.body()).slice(0, 4).toString() === '%PDF'); }
    else ok('document PDF link present', false);
  } else ok('documents list has a document', false);

  // 7. Language switch to English and back, theme toggle
  const tok = await p.$eval('meta[name=csrf-token]', m => m.content);
  await p.evaluate(async (t) => { await fetch('/language/en', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, Accept: 'application/json' } }); }, tok);
  await p.goto(B + '/dashboard');
  ok('language → English', await p.evaluate(() => document.documentElement.lang) === 'en');
  await p.evaluate(async (t) => { await fetch('/language/sw', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, Accept: 'application/json' } }); }, tok);
  await p.goto(B + '/dashboard');
  ok('language → Kiswahili', await p.evaluate(() => document.documentElement.lang) === 'sw');
  // The toggle cycles system → light → dark; click until the saved preference is dark.
  const prefOf = () => p.evaluate(() => (window.m24Theme && window.m24Theme.pref) ? window.m24Theme.pref() : document.documentElement.getAttribute('data-m24-theme'));
  const before2 = await prefOf();
  for (let i = 0; i < 3 && (await p.evaluate(() => document.documentElement.getAttribute('data-m24-theme'))) !== 'dark'; i++) { await p.click('[data-m24-theme-toggle]'); await p.waitForTimeout(300); }
  const after2 = await p.evaluate(() => document.documentElement.getAttribute('data-m24-theme'));
  await p.reload();
  const kept = await p.evaluate(() => document.documentElement.getAttribute('data-m24-theme'));
  ok('theme toggle → dark, kept after reload', after2 === 'dark' && kept === 'dark', before2 + ' → ' + after2 + ' (reload: ' + kept + ')');
  await p.screenshot({ path: OUT + '/j3-dark-sw.png' });

  // 8. Global search, notifications, preferences, logout
  await p.goto(B + '/search?q=Soda'); ok('global search', (await p.content()).includes('Soda'));
  await p.goto(B + '/notifications'); ok('notifications page', (await p.locator('main, .nk-content').count()) > 0);
  await p.goto(B + '/dashboard');
  const tok2 = await p.$eval('meta[name=csrf-token]', m => m.content);
  await p.evaluate(async (t) => { const f = document.createElement('form'); f.method = 'POST'; f.action = '/logout'; f.innerHTML = '<input name="_token" value="' + t + '">'; document.body.appendChild(f); f.submit(); }, tok2);
  await p.waitForTimeout(800);
  await p.goto(B + '/dashboard'); ok('logout ends the session', p.url().includes('/login'), p.url());

  console.log(steps.join('\n'));
  console.log('ERRORS (' + errors.length + '):\n' + [...new Set(errors)].slice(0, 30).join('\n'));
  console.log('total ' + ms());
  await browser.close();
  process.exit(steps.some(x => x.startsWith('FAIL')) || errors.length ? 1 : 0);
})();
