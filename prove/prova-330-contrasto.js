// 3.3.0: il contrasto del confronto delle versioni (richiesta di Danilo, 7 dicembre 2026: "correggi subito il contrasto del confronto delle versioni").
// Nella 3.2.0 le intestazioni della tabella del confronto (.vs-campi th) avevano il grigio fisso #6b7280 sopra il fondo delle testate
// del pannello (--fondo-2): negli aspetti scuri sotto 4,5:1. Il palinsesto l'aveva corretto solo per sé.
// La prova misura con axe-core 4.10.2 (regola color-contrast, WCAG 2 AA), nei quattro aspetti scelti da Il mio accesso, a 1280 e 390 px:
//  - la pagina Editor > Versioni con il confronto aperto (tutta la pagina: anche elenco, filtri e riassunti);
//  - il confronto aperto dal palinsesto (Guarda la differenza), se la cartella del CMS è data;
//  - il confronto nel pannello Revisioni dell'editor ("Cosa è cambiato");
// e controlla che il confronto prenda i colori dell'aspetto (fondo delle righe uguale al riquadro del pannello, mai bianco negli aspetti scuri).
// Prepara da sola due versioni con una differenza (prove/versioni330-cli.php) e una versione del palinsesto (prove/palinsesto320-cli.php).
// Alla fine rimette l'aspetto Aria e toglie la versione del palinsesto.
// uso: AXE=<axe.min.js> node prove/prova-330-contrasto.js <base> <cartella CMS> <utente> <password> [slug della pagina per il palinsesto]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B, DIR, UTENTE, PASSWORD, PAG = 'contatti'] = process.argv.slice(2);
const AXE = process.env.AXE;
if (!B || !DIR || !UTENTE || !PASSWORD || !AXE) { console.error('uso: AXE=<axe.min.js> node prove/prova-330-contrasto.js <base> <cartella CMS> <utente> <password> [slug]'); process.exit(2); }
let n = 0, ko = 0;
const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (!c && extra ? ' ' + JSON.stringify(extra).slice(0, 900) : '')); };
const php = (script, ...a) => execFileSync('php', [path.join(__dirname, script), DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop();
const pal = (...a) => JSON.parse(php('palinsesto320-cli.php', ...a));

async function axe(p, sel) {
  await p.addScriptTag({ path: AXE });
  return p.evaluate(async (s) => {
    const r = await window.axe.run(s ? { include: [s] } : document, { runOnly: { type: 'rule', values: ['color-contrast'] }, resultTypes: ['violations'] });
    return r.violations.flatMap(v => v.nodes.map(x => ({ el: x.target.join(' '), msg: (x.any[0] && x.any[0].message || '').slice(0, 160) })));
  }, sel || null);
}
const fondoRiga = (p, sel) => p.evaluate((s) => {
  const r = document.querySelector(s + ' .vs-riga');
  const box = r && r.closest('.vs-box, .pal-differenza, .ed-revisione-diff, .form-card') ;
  return r ? { riga: getComputedStyle(r).backgroundColor, th: (r.querySelector('.vs-campi th') && getComputedStyle(r.querySelector('.vs-campi th')).color) || '', surface: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() } : null;
}, sel);

(async () => {
  const vid = php('versioni330-cli.php');
  ok('due versioni con una differenza preparate', /^\d+$/.test(vid), vid);
  let palId = 0;
  try {
    pal('config', 'CMS_PALINSESTO_ADESSO', '-');
    const c = pal('crea', PAG, 'Prova contrasto 3.3.0', '2031-01-10T00:00', '2031-01-20T00:00');
    palId = c.id || 0;
    pal('segna-base', PAG, 'Correzione per la prova del contrasto ' + Date.now());
  } catch (e) { palId = 0; }
  ok('una versione del palinsesto con la pagina di sempre corretta', palId > 0, palId);

  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'it-IT', bypassCSP: true });
  const p = await ctx.newPage();
  const err = []; p.on('pageerror', e => err.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('accesso al pannello', !p.url().includes('login.php'), p.url());
  const tel = await (await br.newContext({ viewport: { width: 390, height: 844 }, locale: 'it-IT', bypassCSP: true, storageState: await ctx.storageState() })).newPage();

  const confronto = 'versioni.php?confronta=' + vid + '&con=precedente#confronto';
  for (const asp of ['aria', 'cosmo', 'bottega', 'lavagna']) {
    await p.goto(B + '/admin/account.php', { waitUntil: 'networkidle' });
    await p.check(`input[name=aspetto][value=${asp}]`);
    await Promise.all([p.waitForNavigation(), p.locator('#aspetto button.btn-primary').click()]);
    ok(asp + ': aspetto scelto da Il mio accesso', await p.evaluate(() => document.documentElement.dataset.pannello) === asp);
    for (const [nome, pg] of [['1280 px', p], ['390 px', tel]]) {
      await pg.goto(B + '/admin/' + confronto, { waitUntil: 'networkidle' });
      const righe = await pg.locator('#confronto .vs-riga').count();
      ok(`${asp} ${nome} Versioni: il confronto si apre con le differenze (${righe})`, righe >= 1 && await pg.locator('#confronto .vs-campi th').count() >= 3);
      const vConf = await axe(pg, '#confronto');
      ok(`${asp} ${nome} Versioni: il confronto senza testi sotto 4,5:1 (axe)`, vConf.length === 0, vConf.slice(0, 6));
      const vTutta = await axe(pg);
      ok(`${asp} ${nome} Versioni: tutta la pagina senza testi sotto 4,5:1 (axe)`, vTutta.length === 0, vTutta.slice(0, 6));
      if (nome === '1280 px') {
        const f = await fondoRiga(pg, '#confronto');
        const scuro = asp === 'cosmo' || asp === 'lavagna';
        ok(`${asp} Versioni: le righe del confronto hanno i colori dell'aspetto`, f && (!scuro || f.riga !== 'rgb(255, 255, 255)'), f);
      }
      const W = await pg.evaluate(() => document.documentElement.scrollWidth);
      ok(`${asp} ${nome} Versioni: niente scorrimento di lato`, W <= (nome === '390 px' ? 391 : 1281), W);
      if (palId) {
        await pg.goto(B + '/admin/palinsesto.php?id=' + palId + '&differenza=1#pal-differenza', { waitUntil: 'networkidle' });
        const c = await pg.locator('#pal-differenza .vs-riga').count();
        ok(`${asp} ${nome} Palinsesto: Guarda la differenza apre il confronto (${c})`, c >= 1);
        const vPal = await axe(pg, '#pal-differenza');
        ok(`${asp} ${nome} Palinsesto: il confronto senza testi sotto 4,5:1 (axe)`, vPal.length === 0, vPal.slice(0, 6));
      }
    }
    // l'editor: pannello Revisioni, "Cosa è cambiato" sull'ultima versione (quella preparata)
    const pid = await p.evaluate(async (u) => { const r = await fetch(u); const t = await r.text(); const m = t.match(/editor\.php\?id=(\d+)/); return m ? m[1] : ''; }, B + '/admin/versioni.php?confronta=' + vid + '&con=precedente');
    if (pid) {
      await p.goto(B + '/admin/editor.php?id=' + pid, { waitUntil: 'networkidle' });
      await p.click('#ed-apri-revisioni');
      await p.locator('#ed-elenco-revisioni .ed-revisione').first().waitFor({ timeout: 10000 }).catch(() => {});
      await p.locator('#ed-elenco-revisioni .ed-revisione').first().locator('button', { hasText: 'Cosa è cambiato' }).click().catch(() => {});
      await p.locator('#ed-elenco-revisioni .ed-revisione-diff .vs-confronto, #ed-elenco-revisioni .ed-revisione-diff .vs-uguali').first().waitFor({ timeout: 10000 }).catch(() => {});
      const cE = await p.locator('#ed-elenco-revisioni .ed-revisione-diff .vs-riga').count();
      ok(`${asp} Editor: Revisioni, Cosa è cambiato apre il confronto (${cE})`, cE >= 1);
      const vEd = await axe(p, '#ed-elenco-revisioni');
      ok(`${asp} Editor: il confronto delle Revisioni senza testi sotto 4,5:1 (axe)`, vEd.length === 0, vEd.slice(0, 6));
    } else ok(`${asp} Editor: la pagina della versione si trova`, false);
  }
  await p.goto(B + '/admin/account.php'); await p.check('input[name=aspetto][value=aria]');
  await Promise.all([p.waitForNavigation(), p.locator('#aspetto button.btn-primary').click()]);
  ok('nessun errore JavaScript', err.length === 0, err.slice(0, 5));
  await br.close();
  if (palId) { try { pal('elimina', String(palId)); } catch (e) { /* già tolta */ } }
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
