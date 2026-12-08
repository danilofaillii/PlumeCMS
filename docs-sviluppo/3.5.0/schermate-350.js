// Schermate del capitolo 57 del manuale widget (Cerca negli articoli e Pulsanti delle categorie), su un sito col kit Attività appena
// installato. Semina da sé articoli credibili in quattro categorie e la pagina /blog-cerca/ (prove/cerca350-cli.php semina e pagina-demo).
// uso: node docs-sviluppo/3.5.0/schermate-350.js <base> <cartella CMS> [uscita]
//   uscita: di partenza cms/docs/immagini/manuale-uso. JPEG larghe 1200 px, qualità 55; i pallini arancioni sono i passi del manuale.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B0, DIR, OUT0] = process.argv.slice(2);
if (!B0 || !DIR) { console.error('uso: node docs-sviluppo/3.5.0/schermate-350.js <base> <cartella CMS> [uscita]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = OUT0 || path.join(__dirname, '..', '..', 'cms', 'docs', 'immagini', 'manuale-uso');
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, '..', '..', 'prove', 'cerca350-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop());
const dorme = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT, { recursive: true });

// Un riquadro arancione intorno a un elemento e il pallino con il numero del passo (come tools/manuale-uso-schermate.js).
const segna = (p, voci) => p.evaluate(voci => {
  for (const v of voci) {
    const e = typeof v.sel === 'string' ? document.querySelector(v.sel) : null;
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
// Dà un nome (data-mu) al controllo del pannello dell'editor con quell'etichetta, aprendo la sua sezione.
const controllo = (p, etichetta, nome) => p.evaluate(([t, n]) => {
  const et = [...document.querySelectorAll('#ed-controlli .ed-etichetta')].find(x => x.textContent.trim().startsWith(t));
  if (!et) throw new Error('controllo: non trovo ' + t);
  const c = et.closest('.ed-controllo') || et; const d = c.closest('details'); if (d) d.open = true;
  c.setAttribute('data-mu', n);
}, [etichetta, nome]);
async function foto(p, nome, area) {
  const f = path.join(OUT, nome + '.jpg');
  await p.screenshot({ path: f, type: 'jpeg', quality: 55, ...(area ? { clip: area } : {}) });
  console.log('foto', nome);
}

(async () => {
  cli('semina', 'senza-membri');
  const demo = cli('pagina-demo');
  cli('svuota');
  const br = await chromium.launch({ args: ['--lang=it-IT'] });
  const ctx = await br.newContext({ viewport: { width: 1200, height: 860 }, locale: 'it-IT' });
  const p = await ctx.newPage();
  await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const editor = async () => {
    await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${demo.id}`, { waitUntil: 'networkidle' });
    await p.waitForFunction(() => { const f = document.querySelector('#ed-iframe'); return f && f.contentDocument && f.contentDocument.querySelector('.ed-sezione'); });
    await dorme(1200);
    if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
  };
  const scegliNellaTela = async (sel, pos = { x: 20, y: 12 }) => {
    const el = p.frameLocator('#ed-iframe').locator(sel).first();
    await el.evaluate(e => e.scrollIntoView({ block: 'center' })); await dorme(400);
    await el.click({ position: pos, force: true });
    await dorme(800);
    await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await dorme(300);
  };

  // 1. La tavolozza con i due widget nel gruppo Dal sito
  await editor();
  await p.click('.ed-schede-pannello button[data-pannello=widget]');
  await p.fill('#ed-cerca-widget', ''); await dorme(300);
  await p.locator('.ed-gruppo-widget', { has: p.locator('h4', { hasText: 'Dal sito' }) }).first().evaluate(e => { e.setAttribute('data-mu', 'g'); e.scrollIntoView({ block: 'start' }); const c = e.parentElement.closest('[class*="pannello"], #ed-widget-lista') || e.parentElement; c.scrollTop -= 24; });
  await dorme(300);
  await segna(p, [{ sel: '.ed-gruppo-widget[data-mu="g"] h4', n: 1, destra: true }, { sel: '.ed-widget-voce[data-tipo="cerca_articoli"]', n: 2 }, { sel: '.ed-widget-voce[data-tipo="filtro_categorie"]', n: 3 }]);
  await foto(p, '350-tavolozza'); await togli(p);

  // 2. Le impostazioni di Cerca negli articoli
  await scegliNellaTela('.ed-w-cerca_articoli');
  await controllo(p, 'Testo d', 's1'); await controllo(p, 'Quanti risultati', 's2'); await controllo(p, 'Comincia a cercare', 's3'); await controllo(p, 'Dove cercare', 's4'); await controllo(p, 'Riassunto', 's5');
  await p.locator('#ed-controlli [data-mu="s1"]').evaluate(e => e.scrollIntoView({ block: 'start' })); await dorme(300);
  await segna(p, [{ sel: '[data-mu="s1"]', n: 1, destra: true }, { sel: '[data-mu="s2"]', n: 2, destra: true }, { sel: '[data-mu="s3"]', n: 3, destra: true }, { sel: '[data-mu="s4"]', n: 4, destra: true }]);
  await foto(p, '350-cerca-impostazioni'); await togli(p);

  // 3. Le impostazioni dei Pulsanti delle categorie
  await scegliNellaTela('.ed-w-filtro_categorie');
  await controllo(p, 'Collega alla griglia', 'f1'); await controllo(p, 'Quali categorie', 'f2'); await controllo(p, 'Mostra quanti', 'f3'); await controllo(p, 'Forma dei pulsanti', 'f4');
  await p.locator('#ed-controlli [data-mu="f1"]').scrollIntoViewIfNeeded(); await dorme(300);
  await segna(p, [{ sel: '[data-mu="f1"]', n: 1, destra: true }, { sel: '[data-mu="f2"]', n: 2, destra: true }, { sel: '[data-mu="f3"]', n: 3, destra: true }]);
  await foto(p, '350-filtro-impostazioni'); await togli(p);

  // 4. L'ID CSS della griglia (Avanzate)
  await scegliNellaTela('.ed-w-griglia_contenuti', { x: 12, y: 140 });
  await p.click('#ed-schede button[data-scheda=avanzate], .ed-schede button[data-scheda=avanzate]').catch(async () => { await p.locator('button[data-scheda=avanzate]').first().click(); });
  await dorme(400);
  await controllo(p, 'ID CSS', 'id1');
  await p.locator('#ed-controlli [data-mu="id1"]').scrollIntoViewIfNeeded(); await dorme(300);
  await segna(p, [{ sel: 'button[data-scheda=avanzate]', n: 1 }, { sel: '[data-mu="id1"]', n: 2, destra: true }]);
  await foto(p, '350-id-griglia'); await togli(p);

  // 5. Sul sito: la ricerca aperta
  const v = await br.newContext({ viewport: { width: 1200, height: 860 }, locale: 'it-IT' });
  const s = await v.newPage();
  await s.goto(B + demo.pagina, { waitUntil: 'networkidle' });
  await s.locator('.wq-cerca').scrollIntoViewIfNeeded();
  await s.evaluate(() => window.scrollBy(0, -120));
  await s.locator('.wq-input').pressSequentially('zucchine', { delay: 60 });
  await s.waitForSelector('.wq-lista [role=option]'); await s.keyboard.press('ArrowDown'); await dorme(400);
  await segna(s, [{ sel: '.wq-input', n: 1 }, { sel: '.wq-lista [role=option]', n: 2 }, { sel: '.wq-tutti', n: 3 }]);
  await foto(s, '350-cerca-sito'); await togli(s);

  // 6. Sul sito: un clic su Orto e giardino
  await s.goto(B + demo.pagina, { waitUntil: 'networkidle' });
  await s.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]');
  await s.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await s.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  await s.locator('[data-wq-filtro]').scrollIntoViewIfNeeded(); await s.evaluate(() => window.scrollBy(0, -40)); await dorme(400);
  await segna(s, [{ sel: '[data-wq-filtro] .wq-bottone[data-cat="orto"]', n: 1 }, { sel: '[data-wq-griglia] .ew-post', n: 2 }]);
  await foto(s, '350-filtro-sito'); await togli(s);

  // 7. Al telefono
  const t = await br.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'it-IT' });
  const tp = await t.newPage();
  await tp.goto(B + demo.pagina, { waitUntil: 'networkidle' });
  await tp.locator('.wq-cerca').scrollIntoViewIfNeeded(); await tp.evaluate(() => window.scrollBy(0, -60));
  await tp.locator('[data-wq-filtro] .wq-filtro-lista').evaluate(e => { e.scrollLeft = 90; });
  await dorme(400);
  await segna(tp, [{ sel: '.wq-input', n: 1 }, { sel: '[data-wq-filtro] .wq-filtro-lista', n: 2 }]);
  const f = path.join(OUT, '350-telefono.png');
  await tp.screenshot({ path: f });
  execFileSync('python3', ['-c', `
import sys
from PIL import Image
im = Image.open(sys.argv[1]).convert('RGB'); im = im.resize((im.width // 2, im.height // 2), Image.LANCZOS)
im.save(sys.argv[2], 'JPEG', quality=55, optimize=True, progressive=True)
`, f, path.join(OUT, '350-telefono.jpg')]);
  fs.unlinkSync(f); console.log('foto 350-telefono');
  await br.close();
})().catch(e => { console.error('ERRORE', e); process.exit(1); });
