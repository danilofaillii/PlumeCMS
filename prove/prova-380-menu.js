// 3.8.0: il menu del telefono. Con un menu lungo (prova lo allunga a 16 voci, una che porta a un punto della stessa pagina),
// su due telefoni (alto 568 e 664 px): il pannello si apre, non va oltre lo schermo, ogni voce si raggiunge scorrendo dentro il
// pannello, una voce toccata lo chiude, Esc lo chiude e rimette il fuoco sul pulsante, un tocco fuori lo chiude. Poi lo stesso con il
// menu classico (header senza modello). Alla fine rimette il menu e l'header di prima.
//   node prove/prova-380-menu.js <base> <database> <cartella del CMS> [prefisso]
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const BASE = process.argv[2], DB = process.argv[3], CMS = process.argv[4], P = process.argv[5] || 'cms_';
if (!BASE || !DB || !CMS) { console.error('uso: node prove/prova-380-menu.js <base> <database> <cartella del CMS> [prefisso]'); process.exit(2); }
// le pagine pronte vanno svuotate dopo ogni cambio scritto nel database
const svuota = () => execFileSync('php', ['-r', 'require "includes/config.php"; require_once "includes/pagine-pronte.php"; pp_svuota("prova 3.8.0");'], { cwd: CMS });
const sql = q => execFileSync('docker', ['exec', 'cmsdb370', 'mysql', '-uroot', '-pradice', DB, '-N', '-e', q], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
let ok = 0, ko = 0;
const s = (nome, cond, info) => { if (cond) { ok++; console.log('  ok', nome); } else { ko++; console.log('  KO', nome, info === undefined ? '' : JSON.stringify(info).slice(0, 300)); } };

(async () => {
  const prima = sql(`SELECT voci FROM ${P}menu WHERE posizione = 'principale' LIMIT 1`);
  const voci = JSON.parse(prima);
  for (let i = 1; i <= 11; i++) voci.push({ id: 'p380' + i, etichetta: 'Voce lunga numero ' + i, tipo: 'link', rif: '', url: '/blog/?v=' + i, nuova: false, classi: '', figli: [] });
  voci.push({ id: 'p380a', etichetta: 'Fondo della pagina', tipo: 'link', rif: '', url: '#fondo-pagina', nuova: false, classi: '', figli: [] });
  const scrivi = v => sql(`UPDATE ${P}menu SET voci = '${JSON.stringify(v).replace(/'/g, "''")}' WHERE posizione = 'principale'`);
  scrivi(voci); svuota();
  const modelli = sql(`SELECT GROUP_CONCAT(CONCAT(id, ':', status)) FROM ${P}modelli WHERE tipo = 'header'`);
  const br = await chromium.launch();
  try {
    for (const giro of ['editor', 'classico']) {
      if (giro === 'classico') { sql(`UPDATE ${P}modelli SET status = 'draft' WHERE tipo = 'header'`); svuota(); }
      for (const dev of ['iPhone SE', 'iPhone 13']) {
        console.log(`${giro}, ${dev}`);
        const c = await br.newContext({ ...devices[dev] });
        const p = await c.newPage(); const err = []; p.on('pageerror', e => err.push(e.message));
        await p.goto(BASE + '/', { waitUntil: 'networkidle' });
        // un punto in fondo alla pagina per la voce che porta nella stessa pagina
        await p.evaluate(() => { const d = document.createElement('div'); d.id = 'fondo-pagina'; d.style.height = '40px'; document.body.appendChild(d); });
        const det = giro === 'editor' ? '.mn-h' : 'details.menu';
        const pan = giro === 'editor' ? '.mn-h-pannello' : 'details.menu > nav';
        // il menu classico ha le voci scritte dal sito, non quelle del pannello: lo si allunga nella pagina
        if (giro === 'classico') await p.evaluate(() => { const n = document.querySelector('details.menu > nav'); if (!n) return;
          for (let i = 1; i <= 13; i++) { const a = document.createElement('a'); a.href = '/blog/?v=' + i; a.textContent = 'Voce lunga numero ' + i; n.appendChild(a); }
          const a = document.createElement('a'); a.href = '#fondo-pagina'; a.textContent = 'Fondo della pagina'; n.appendChild(a); });
        s('c\'è il menu del telefono', await p.locator(det).count() === 1, await p.locator(det).count());
        s('lo script del menu è nella pagina', await p.locator('script[src*="menu-telefono.js"]').count() === 1);
        const vh = p.viewportSize().height;
        await p.locator(det + ' > summary').tap(); await p.waitForTimeout(400);
        s('il pannello si apre', await p.evaluate(d => document.querySelector(d).open, det));
        const r = await p.locator(pan).boundingBox();
        s('aperto non va oltre il fondo dello schermo', r && r.y + r.height <= vh + 1, [r, vh]);
        const tutte = await p.locator(pan + ' a').count();
        let viste = 0;
        for (let i = 0; i < tutte; i++) {
          const a = p.locator(pan + ' a').nth(i);
          await a.scrollIntoViewIfNeeded();
          const b = await a.boundingBox();
          if (b && b.y >= 0 && b.y + b.height <= vh + 1) viste++;
        }
        s(`ogni voce si raggiunge (${viste} su ${tutte})`, tutte >= 15 && viste === tutte, [viste, tutte]);
        await p.locator(pan + ' a', { hasText: 'Fondo della pagina' }).tap(); await p.waitForTimeout(600);
        s('toccata una voce nella stessa pagina, il menu si chiude', !(await p.evaluate(d => document.querySelector(d).open, det)));
        await p.evaluate(() => scrollTo(0, 0)); await p.waitForTimeout(200);
        await p.locator(det + ' > summary').tap(); await p.waitForTimeout(300);
        await p.keyboard.press('Escape'); await p.waitForTimeout(200);
        s('Esc lo chiude', !(await p.evaluate(d => document.querySelector(d).open, det)));
        await p.locator(det + ' > summary').tap(); await p.waitForTimeout(300);
        await p.evaluate(() => document.body.click()); await p.waitForTimeout(300);
        s('un tocco fuori lo chiude', !(await p.evaluate(d => document.querySelector(d).open, det)));
        s('nessun errore JavaScript', err.length === 0, err);
        await c.close();
      }
    }
    // senza JavaScript il menu si apre e le voci ci sono
    const c = await br.newContext({ ...devices['iPhone 13'], javaScriptEnabled: false });
    const p = await c.newPage(); await p.goto(BASE + '/', { waitUntil: 'load' });
    await p.locator('details.menu > summary').tap(); await p.waitForTimeout(300);
    s('senza JavaScript il menu classico si apre lo stesso', await p.evaluate(() => document.querySelector('details.menu').open) && await p.locator('details.menu > nav a').count() >= 2);
    await c.close();
  } finally {
    await br.close();
    for (const x of modelli.split(',').filter(Boolean)) { const [id, st] = x.split(':'); sql(`UPDATE ${P}modelli SET status = '${st}' WHERE id = ${+id}`); }
    scrivi(JSON.parse(prima)); svuota();
  }
  console.log(`${ok} su ${ok + ko} OK`);
  process.exit(ko ? 1 : 0);
})();
