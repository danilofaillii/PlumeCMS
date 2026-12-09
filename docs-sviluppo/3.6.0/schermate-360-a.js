// Schermate della 3.6.0 (costruttore A), su un sito col kit Attività appena installato: la Vetrina con il codice prodotto e i
// prodotti senza consegna, la carta con Stripe e la fattura alle aziende nelle impostazioni, i webhook sugli ordini, il checkout
// di un'azienda, la scheda dell'ordine con i dati per la fattura e l'innesco "Paga un ordine del negozio" (capitolo 35 e
// "Le automazioni" del capitolo 20, manuale marketing).
// Vuole nel config del sito CMS_STRIPE_API_PROVA e CMS_WEBHOOK_LOCALE (come prove/prova-360-a.js) e, finché le integrazioni del
// costruttore B non sono nel CMS, la loro copia di prova in includes/integrazioni.php del sito.
// uso: node docs-sviluppo/3.6.0/schermate-360-a.js <base> <cartella CMS> <porta ricevitore> [uscita]
//   uscita: di partenza cms/docs/immagini/manuale-uso. JPEG larghe 1200 px, qualità 55; i pallini arancioni sono i passi del manuale.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B0, DIR, PRIC, OUT0] = process.argv.slice(2);
if (!B0 || !DIR || !PRIC) { console.error('uso: node docs-sviluppo/3.6.0/schermate-360-a.js <base> <cartella CMS> <porta ricevitore> [uscita]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = OUT0 || path.join(__dirname, '..', '..', 'cms', 'docs', 'immagini', 'manuale-uso');
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, '..', '..', 'prove', 'vetrina360-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const dorme = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT, { recursive: true });

// Riquadro arancione e pallino del passo, come docs-sviluppo/3.5.1/schermate-351.js.
const segna = (p, voci) => p.evaluate(voci => {
  for (const v of voci) {
    const e = document.querySelector(v.sel);
    if (!e) throw new Error('segno: non trovo ' + v.sel);
    const r = e.getBoundingClientRect();
    const box = document.createElement('div'); box.className = 'mu-segno';
    Object.assign(box.style, { position: 'absolute', left: (r.left + scrollX - 4) + 'px', top: (r.top + scrollY - 4) + 'px', width: (r.width + 8) + 'px', height: (r.height + 8) + 'px', border: '3px solid #e8553e', borderRadius: '8px', zIndex: 99998, pointerEvents: 'none', boxSizing: 'border-box' });
    document.body.appendChild(box);
    const b = document.createElement('div'); b.className = 'mu-segno'; b.textContent = v.n;
    Object.assign(b.style, { position: 'absolute', left: Math.max(2, (v.destra ? r.right : r.left) + scrollX - 16) + 'px', top: Math.max(2, r.top + scrollY - 16) + 'px', width: '26px', height: '26px', borderRadius: '50%', background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', zIndex: 99999, pointerEvents: 'none', boxShadow: '0 1px 4px rgba(0,0,0,.35)' });
    document.body.appendChild(b);
  }
}, voci);
const togli = p => p.evaluate(() => document.querySelectorAll('.mu-segno').forEach(e => e.remove()));
// Gli indirizzi del server di prova non si vedono nelle foto: al loro posto quelli d'esempio del manuale.
const maschera = p => p.evaluate(base => {
  const sost = s => s.split(base).join('https://www.tuosito.it').replace(/http:\/\/127\.0\.0\.1:\d+/g, 'https://gestionale.esempio.it');
  const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); let n;
  while ((n = w.nextNode())) if (/127\.0\.0\.1/.test(n.nodeValue)) n.nodeValue = sost(n.nodeValue);
  document.querySelectorAll('input').forEach(i => { if (/127\.0\.0\.1/.test(i.value)) i.value = sost(i.value); });
}, B);
const vedi = async (p, sel, su = 80) => { await p.locator(sel).first().evaluate((e, su) => { window.scrollTo(0, e.getBoundingClientRect().top + scrollY - su); }, su); await dorme(300); };
async function foto(p, nome) { await maschera(p); await p.screenshot({ path: path.join(OUT, nome + '.jpg'), type: 'jpeg', quality: 55 }); console.log('foto', nome); }

(async () => {
  cli('accendi');
  const br = await chromium.launch({ args: ['--lang=it-IT'] });
  const ctx = await br.newContext({ viewport: { width: 1200, height: 860 }, locale: 'it-IT' });
  const p = await ctx.newPage();
  const invia = async sel => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
  await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await invia('button[type=submit]');

  // 1. Impostazioni: carta con Stripe e fattura alle aziende (360-a-carta)
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=impostazioni', { waitUntil: 'networkidle' });
  await p.fill('#vt-nome_negozio', 'Bottega'); await p.fill('#vt-iban', 'IT60X0542811101000000123456'); await p.fill('#vt-intestatario', 'Bottega Rossi di Anna Rossi');
  await p.fill('#vt-email_avvisi', 'negozio@esempio.it');
  await p.check('input[name=fattura]'); await p.check('input[name=carta]');
  await p.fill('#vt-stripe-chiave', 'sk_' + 'live_' + 'EsempioDelManualeNonValida0123'); await p.fill('#vt-stripe-firma', 'whsec_EsempioDelManualeNonValido0123');
  await invia('#vt-salva');
  await vedi(p, '#vt-carta');
  await segna(p, [{ sel: '#vt-carta input[name=carta]', n: 1 }, { sel: '#vt-stripe-chiave', n: 2, destra: true }, { sel: '#vt-stripe-firma', n: 3, destra: true }, { sel: '#vt-stripe-url', n: 4, destra: true }, { sel: '#vt-fattura input[name=fattura]', n: 5 }]);
  await foto(p, '360-a-carta'); await togli(p);

  // 2. Un prodotto senza consegna con il codice e le varianti (360-a-prodotto)
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=prodotto', { waitUntil: 'networkidle' });
  await p.fill('#vt-nome', 'Lezioni di tornio'); await p.fill('#vt-prezzo', '90,00'); await p.fill('#vt-breve', 'In bottega, un\'ora a lezione');
  await p.fill('#vt-codice', 'LEZ'); await p.check('#vt-senza-consegna');
  await p.fill('#vt-opz1', 'Pacchetto');
  for (const [i, v] of [['5 lezioni', '90,00', 'LEZ-5'], ['10 lezioni', '170,00', 'LEZ-10']].entries()) { await p.fill(`input[name="var[${i}][valore1]"]`, v[0]); await p.fill(`input[name="var[${i}][prezzo]"]`, v[1]); await p.fill(`input[name="var[${i}][codice]"]`, v[2]); }
  await invia('#vt-salva');
  const pid = +(new URL(p.url()).searchParams.get('id') || 0);
  await p.setViewportSize({ width: 1200, height: 1100 });
  await p.evaluate(() => window.scrollTo(0, 0)); await dorme(300);
  await segna(p, [{ sel: '#vt-codice', n: 1, destra: true }, { sel: '#vt-senza-consegna', n: 2 }]);
  await foto(p, '360-a-prodotto'); await togli(p);
  await p.setViewportSize({ width: 1200, height: 860 });
  await vedi(p, '#vt-varianti');
  await segna(p, [{ sel: 'input[name="var[0][codice]"]', n: 3, destra: true }]);
  await foto(p, '360-a-varianti'); await togli(p);

  // 3. Webhook sugli ordini: il segreto mostrato una volta (360-a-webhook)
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=impostazioni', { waitUntil: 'networkidle' });
  await p.fill('#vt-webhook-url', `http://127.0.0.1:${PRIC}/ordini`);
  await invia('#vt-webhook-nuovo button[type=submit]');
  await vedi(p, '#vt-webhook');
  await segna(p, [{ sel: '#vt-segreto', n: 1, destra: true }, { sel: '[data-webhook] fieldset', n: 2 }, { sel: '[data-webhook] form:has(input[value=webhook_prova]) button', n: 3 }]);
  await foto(p, '360-a-webhook'); await togli(p);

  // 4. L'innesco "Paga un ordine del negozio" (360-a-innesco)
  const var10 = (cli('sql', `SELECT id FROM {p}vetrina_varianti WHERE codice = 'LEZ-10'`)[0] || {}).id;
  const au = cli('automazione', 'Benvenuto alle lezioni', -var10);
  await p.goto(B + '/admin/newsletter-flussi.php?id=' + au.id, { waitUntil: 'networkidle' });
  await dorme(800);
  await segna(p, [{ sel: '#fi-v0', n: 1, destra: true }]);
  await foto(p, '360-a-innesco'); await togli(p);

  // 5. Il checkout di un'azienda (360-a-checkout)
  const cctx = await br.newContext({ viewport: { width: 1200, height: 1000 }, locale: 'it-IT' });
  const c = await cctx.newPage();
  await c.goto(B + '/negozio/lezioni-di-tornio/', { waitUntil: 'networkidle' });
  await c.selectOption('select[name=variante]', String(var10));
  await Promise.all([c.waitForNavigation(), c.click('.vt-compra button')]);
  await c.goto(B + '/negozio/ordine/', { waitUntil: 'networkidle' });
  for (const [k, v] of Object.entries({ nome: 'Marta Neri', email: 'marta@studiofaro.it', telefono: '051 123456' })) await c.fill(`.vt-ordine [name=${k}]`, v);
  await c.check('input[name=cliente][value=azienda]');
  for (const [k, v] of Object.entries({ f_ragione: 'Studio Faro Srl', f_piva: '01234567897', f_sdi: 'M5UXCR1', f_indirizzo: 'Via Roma 1', f_cap: '40100', f_citta: 'Bologna', f_provincia: 'BO' })) await c.fill(`.vt-ordine [name=${k}]`, v);
  await c.check('input[name=metodo][value=bonifico]');
  await vedi(c, '[data-vt-senza-consegna]', 120);
  await segna(c, [{ sel: '[data-vt-senza-consegna]', n: 1 }, { sel: '.vt-cliente', n: 2 }, { sel: '[data-vt-azienda]', n: 3, destra: true }]);
  await foto(c, '360-a-checkout'); await togli(c);
  await c.check('.vt-ordine input[name=consenso]');
  await c.locator('.vt-ordine .captcha input[type=checkbox]').check(); await c.waitForSelector('form.verificato', { timeout: 30000 });
  await Promise.all([c.waitForNavigation(), c.click('.vt-ordine button[type=submit]')]);
  const num = new URL(c.url()).searchParams.get('n');
  await cctx.close();

  // 6. La scheda dell'ordine con il codice prodotto e i dati per la fattura (360-a-ordine), e l'esportazione (360-a-esporta)
  const o = cli('ordine', num);
  await p.setViewportSize({ width: 1200, height: 1250 });
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=ordini&id=' + o.id, { waitUntil: 'networkidle' });
  await segna(p, [{ sel: '.vt-a-codice', n: 1 }, { sel: '#vt-fatturazione', n: 2, destra: true }]);
  await foto(p, '360-a-ordine'); await togli(p);
  await p.setViewportSize({ width: 1200, height: 860 });
  await p.goto(B + '/admin/addon-pagina.php?a=vetrina&p=ordini', { waitUntil: 'networkidle' });
  await segna(p, [{ sel: '#vt-esporta', n: 1, destra: true }]);
  await foto(p, '360-a-esporta'); await togli(p);
  await br.close();
  console.log('fatto: prodotto', pid, 'ordine', num);
})().catch(e => { console.error(e); process.exit(1); });
