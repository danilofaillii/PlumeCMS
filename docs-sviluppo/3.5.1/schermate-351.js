// Schermate della 3.5.1, su un sito col kit Attività appena installato: Pulsanti delle categorie con Ultimi articoli (capitolo 57 del
// manuale widget), la pagina dei risultati della ricerca (capitolo 55 del manuale generale) e le impostazioni dei pulsanti rifatte
// (l'etichetta "Collega all'elenco con questo ID"). Semina da sé con prove/cerca350-cli.php (semina senza-membri, semina-351, pagina-demo).
// uso: node docs-sviluppo/3.5.1/schermate-351.js <base> <cartella CMS> [uscita]
//   uscita: di partenza cms/docs/immagini/manuale-uso. JPEG larghe 1200 px, qualità 55; i pallini arancioni sono i passi del manuale.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const [B0, DIR, OUT0] = process.argv.slice(2);
if (!B0 || !DIR) { console.error('uso: node docs-sviluppo/3.5.1/schermate-351.js <base> <cartella CMS> [uscita]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = OUT0 || path.join(__dirname, '..', '..', 'cms', 'docs', 'immagini', 'manuale-uso');
const cli = (...a) => JSON.parse(execFileSync('php', [path.join(__dirname, '..', '..', 'prove', 'cerca350-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop());
const dorme = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(OUT, { recursive: true });

// Riquadro arancione e pallino del passo, come docs-sviluppo/3.5.0/schermate-350.js.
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
const controllo = (p, etichetta, nome) => p.evaluate(([t, n]) => {
  const et = [...document.querySelectorAll('#ed-controlli .ed-etichetta')].find(x => x.textContent.trim().startsWith(t));
  if (!et) throw new Error('controllo: non trovo ' + t);
  const c = et.closest('.ed-controllo') || et; const d = c.closest('details'); if (d) d.open = true;
  c.setAttribute('data-mu', n);
}, [etichetta, nome]);
async function foto(p, nome) {
  await p.screenshot({ path: path.join(OUT, nome + '.jpg'), type: 'jpeg', quality: 55 });
  console.log('foto', nome);
}

(async () => {
  cli('semina', 'senza-membri');
  cli('semina-351');
  cli('blog-classico');
  const demo = cli('pagina-demo');
  cli('svuota');
  const br = await chromium.launch({ args: ['--lang=it-IT'] });
  const ctx = await br.newContext({ viewport: { width: 1200, height: 860 }, locale: 'it-IT' });
  const p = await ctx.newPage();
  await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

  // 1. Le impostazioni dei Pulsanti delle categorie (350-filtro-impostazioni, con l'etichetta nuova)
  await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${demo.id}`, { waitUntil: 'networkidle' });
  await p.waitForFunction(() => { const f = document.querySelector('#ed-iframe'); return f && f.contentDocument && f.contentDocument.querySelector('.ed-sezione'); });
  await dorme(1200);
  if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
  const el = p.frameLocator('#ed-iframe').locator('.ed-w-filtro_categorie').first();
  await el.evaluate(e => e.scrollIntoView({ block: 'center' })); await dorme(400);
  await el.click({ position: { x: 20, y: 12 }, force: true }); await dorme(800);
  await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await dorme(300);
  await controllo(p, 'Collega all', 'f1'); await controllo(p, 'Quali categorie', 'f2'); await controllo(p, 'Mostra quanti', 'f3'); await controllo(p, 'Forma dei pulsanti', 'f4');
  await p.locator('#ed-controlli [data-mu="f1"]').scrollIntoViewIfNeeded(); await dorme(300);
  await segna(p, [{ sel: '[data-mu="f1"]', n: 1, destra: true }, { sel: '[data-mu="f2"]', n: 2, destra: true }, { sel: '[data-mu="f3"]', n: 3, destra: true }]);
  await foto(p, '350-filtro-impostazioni'); await togli(p);

  // 2. Sul sito: Ultimi articoli filtrato dai pulsanti
  const v = await br.newContext({ viewport: { width: 1200, height: 860 }, locale: 'it-IT' });
  const s = await v.newPage();
  await s.goto(B + '/filtro-ultimi/', { waitUntil: 'networkidle' });
  await s.click('[data-wq-filtro] .wq-bottone[data-cat="orto"]');
  await s.waitForFunction(() => new URL(location.href).searchParams.get('cat') === 'orto');
  await s.waitForFunction(() => !document.querySelector('[data-wq-griglia][aria-busy]'));
  await s.locator('[data-wq-filtro]').scrollIntoViewIfNeeded(); await s.evaluate(() => window.scrollBy(0, -60)); await dorme(400);
  await segna(s, [{ sel: '[data-wq-filtro] .wq-bottone[data-cat="orto"]', n: 1 }, { sel: '[data-wq-griglia] .griglia > a', n: 2 }]);
  await foto(s, '351-ultimi-filtro'); await togli(s);

  // 3. La pagina dei risultati: la seconda pagina di "ricetta", con le schede del blog e la fila delle pagine
  await s.goto(B + '/?s=ricetta&pagina=2', { waitUntil: 'networkidle' });
  // dall'alto della pagina (il titolo resta sotto l'header fisso), alta quanto serve per arrivare alla fila delle pagine
  const basso = await s.evaluate(() => Math.ceil(document.querySelector('nav.paginazione').getBoundingClientRect().bottom + 30));
  await s.setViewportSize({ width: 1200, height: Math.max(860, basso) }); await s.evaluate(() => window.scrollTo(0, 0));
  await dorme(400);
  await segna(s, [{ sel: 'form[role=search] input.cerca', n: 1 }, { sel: 'main .griglia > a, .griglia > a', n: 2 }, { sel: 'nav.paginazione', n: 3 }]);
  await foto(s, '351-risultati'); await togli(s);
  await br.close();
})().catch(e => { console.error('ERRORE', e); process.exit(1); });
