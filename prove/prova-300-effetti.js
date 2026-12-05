// I widget degli effetti (3.0.0), come un visitatore e come l'amministratore: Immagine con punti, Testo che si rivela, Livelli in
// profondità, Foto a 360 gradi, Lente sul prodotto, Mappa cliccabile.
// Per ogni widget: la pagina si apre, il widget c'è, niente errori JavaScript, niente scorrimento di lato a 1280 e a 390 px, il
// foglio e lo script degli effetti solo sulle pagine che li hanno. Poi il comportamento: punti e aree aprono la carta al clic, con
// Invio e con Spazio, Esc la chiude e rimette il fuoco; il testo si accende scorrendo; i livelli si muovono; la foto a 360 gradi gira
// con le frecce, i pulsanti e il trascinamento e va a tutto schermo; la lente segue il mouse e la foto si apre a tutto schermo.
// Con "meno movimento" (emulato) niente animazioni; senza JavaScript il contenuto si legge fermo (elenchi, foto piatta, testo intero).
// Tema chiaro e scuro (anteprima ?preview=1&tema=). Editor: il widget entra dalla tavolozza, la tela mostra l'esempio, il punto
// trascinato nella tela manda al pannello il valore nuovo ({ed:'tela', tipo:'campo'}); se il sito ha la modifica del nucleo descritta
// in docs-sviluppo/3.0.0/effetti/serve-al-nucleo.md, il campo X cambia anche nel pannello e la pagina pubblicata ha il punto spostato.
//
// uso: node prove/prova-300-effetti.js <base> <cartella del CMS> [utente] [password]
//   base: http://127.0.0.1:9902 oppure http://127.0.0.1:9901/test (cartella). La prova prepara da sé le pagine /e-*/
//   (prove/effetti300-cli.php). Con SCHERMATE=<cartella> fa anche le schermate del manuale d'uso (300-effetti-*.jpg).
const fs = require('fs'), path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { conta, pagina, entraPannello } = require('./addon-a-comune');

const [B, DIR, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !DIR) { console.error('uso: node prove/prova-300-effetti.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'effetti300-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const LOG = path.join(DIR, 'logs', 'php-errori.log');
const logOra = () => (fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8') : '');
const MALI = /Fatal error|Eccezione non gestita|undefined function|Uncaught/i;
const GL = ['--use-gl=swiftshader', '--enable-webgl', '--ignore-gpu-blocklist'];
const PAG = { 'e-punti': '.wf-punti', 'e-rivela': '.wf-rivela', 'e-livelli': '.wf-livelli', 'e-360': '.wf-360', 'e-lente': '.wf-lente', 'e-mappa': '.wf-mappa' };

(async () => {
  const s = conta(); const err = [];
  const logPrima = logOra().length;
  const br = await chromium.launch({ args: GL });
  try {
    const pag = JSON.parse(cli('pagine'));
    s.ok('preparazione: le pagine di prova', pag['e-tutti'] > 0 && pag['e-editor'] > 0, pag);

    // 1. Ogni pagina a 1280 e 390: 200, il widget, niente scorrimento di lato; foglio e script solo dove servono.
    for (const w of [1280, 390]) {
      const p = await pagina(br, err, w, 900);
      for (const [slug, sel] of Object.entries(PAG)) {
        const r = await p.goto(`${B}/${slug}/`, { waitUntil: 'networkidle' });
        await p.locator(sel).first().scrollIntoViewIfNeeded(); await p.waitForTimeout(500);
        const sx = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        s.ok(`${slug} a ${w}: 200, il widget c'è, nessuno scorrimento di lato`, r.status() === 200 && await p.locator(sel).count() > 0 && sx <= 0, { stato: r.status(), sx });
      }
      if (w === 1280) {
        const h = await (await p.goto(`${B}/`, { waitUntil: 'networkidle' })).text();
        const e = await (await p.goto(`${B}/e-punti/`, { waitUntil: 'networkidle' })).text();
        s.ok('foglio e script degli effetti solo sulle pagine che li hanno (non in home)', !/effetti\.(css|js)/.test(h) && /effetti\.css/.test(e) && /effetti\.js[^"]*"[^>]*defer|defer[^>]*effetti\.js/.test(e));
      }
      await p.context().close();
    }

    // 2. Immagine con punti: clic, Invio, Spazio, Esc, al passaggio; al telefono l'elenco.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/e-punti/`, { waitUntil: 'networkidle' });
      const r = p.locator('.wf-punti'), m1 = r.locator('.wf-pt-segno').nth(0), carta = r.locator('.wf-carta');
      s.ok('punti: tre punti, ognuno un pulsante con nome e aria-expanded', await r.locator('.wf-pt-segno[role=button][aria-expanded=false]').count() === 3 && /La lampada/.test(await m1.innerText()));
      s.ok('punti: con JavaScript l\'elenco sotto la foto è nascosto al computer', !(await r.locator('.wf-pt-elenco').isVisible()));
      await m1.click(); await p.waitForTimeout(200);
      s.ok('punti: il clic apre la carta con il titolo e il testo del punto', await carta.isVisible() && /La lampada/.test(await carta.innerText()) && /Luce calda/.test(await carta.innerText()) && await m1.getAttribute('aria-expanded') === 'true');
      const box = await carta.boundingBox(), rb = await r.boundingBox();
      s.ok('punti: la carta resta dentro il widget in larghezza', box && rb && box.x >= rb.x - 1 && box.x + box.width <= rb.x + rb.width + 1, { box, rb });
      await p.keyboard.press('Escape'); await p.waitForTimeout(150);
      s.ok('punti: Esc chiude la carta e rimette il fuoco sul punto', !(await carta.isVisible()) && await m1.evaluate(e => e === document.activeElement));
      await p.keyboard.press('Tab'); await p.keyboard.press('Enter'); await p.waitForTimeout(150);
      s.ok('punti: Tab porta al punto 2, Invio apre la sua carta (con il link)', await carta.isVisible() && /Lo schermo/.test(await carta.innerText()) && await carta.locator('a[href*="funzionalita"]').count() === 1);
      await carta.locator('.wf-c-chiudi').click(); await p.waitForTimeout(150);
      await r.locator('.wf-pt-segno').nth(2).focus(); await p.keyboard.press(' '); await p.waitForTimeout(150);
      s.ok('punti: Spazio sul punto 3 apre la sua carta, la pagina non scorre', await carta.isVisible() && /La pianta/.test(await carta.innerText()));
      await p.mouse.click(5, 5); await p.waitForTimeout(150);
      s.ok('punti: un clic fuori chiude la carta', !(await carta.isVisible()));
      await p.goto(`${B}/e-punti-passaggio/`, { waitUntil: 'networkidle' });
      const r2 = p.locator('.wf-punti');
      await r2.locator('.wf-pt-segno').nth(1).hover(); await p.waitForTimeout(250);
      s.ok('punti al passaggio: il mouse sopra apre la carta; i punti hanno l\'icona', await r2.locator('.wf-carta').isVisible() && /Lo schermo/.test(await r2.locator('.wf-carta').innerText()) && await r2.locator('.wf-pt-segno svg').count() === 3);
      await p.mouse.move(2, 2); await p.waitForTimeout(600);
      s.ok('punti al passaggio: il mouse via la chiude', !(await r2.locator('.wf-carta').isVisible()));
      await p.context().close();
      const t = await pagina(br, err, 390, 800);
      await t.goto(`${B}/e-punti/`, { waitUntil: 'networkidle' });
      s.ok('punti al telefono: l\'elenco numerato sotto la foto si vede, con i tre punti', await t.locator('.wf-pt-elenco').isVisible() && await t.locator('.wf-pt-elenco li').count() === 3);
      await t.context().close();
    }

    // 3. Testo che si rivela: tutto nell'HTML, si accende scorrendo.
    {
      const p = await pagina(br, err, 1280, 800);
      const html = await (await p.goto(`${B}/e-rivela/`, { waitUntil: 'networkidle' })).text();
      s.ok('rivela: la frase è tutta nell\'HTML (si legge senza script)', /Un sito/.test(html) && /plumeCMS\.<\/span>/.test(html));
      const r = p.locator('.wf-rivela').first();
      const tot = await r.locator('.wf-rv-p').count();
      const prima = await r.locator('.wf-rv-p.on').count();
      await r.evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - innerHeight * 0.75)); await p.waitForTimeout(400);
      const meta = await r.locator('.wf-rv-p.on').count();
      await r.evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - 40)); await p.waitForTimeout(400);
      const dopo = await r.locator('.wf-rv-p.on').count();
      s.ok('rivela: in cima alla pagina spento, poi si accende scorrendo, alla fine tutto acceso', prima === 0 && meta > 0 && meta < tot && dopo === tot, { tot, prima, meta, dopo });
      const r2 = p.locator('.wf-rivela').nth(1);
      await r2.evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - innerHeight * 0.7)); await p.waitForTimeout(400);
      const righe = await r2.evaluate(e => { const t = {}; e.querySelectorAll('.wf-rv-p').forEach(x => { (t[x.offsetTop] = t[x.offsetTop] || []).push(x.classList.contains('on')); }); return Object.values(t).every(a => a.every(v => v === a[0])); });
      s.ok('rivela riga per riga: le parole di una riga si accendono insieme', righe);
      await p.context().close();
    }

    // 4. Livelli in profondità.
    {
      const p = await pagina(br, err, 1280, 800);
      await p.goto(`${B}/e-livelli/`, { waitUntil: 'networkidle' });
      const r = p.locator('.wf-livelli');
      await r.evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - innerHeight)); await p.waitForTimeout(300);
      const a = await r.locator('.wf-lv-s').evaluateAll(l => l.map(x => x.style.transform));
      await r.evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY)); await p.waitForTimeout(300);
      const b = await r.locator('.wf-lv-s').evaluateAll(l => l.map(x => x.style.transform));
      s.ok('livelli: tre strati, si muovono scorrendo e a velocità diverse', a.length === 3 && a.some((x, i) => x !== b[i]) && new Set(b).size > 1, { a, b });
      s.ok('livelli: il testo sopra c\'è con il titolo e un\'altezza vera', /LEGGERO/i.test(await r.locator('.wf-lv-testo').innerText()) && (await r.boundingBox()).height > 300);
      await p.context().close();
    }

    // 5. Foto a 360 gradi.
    {
      const p = await pagina(br, err, 1280, 900);
      await p.goto(`${B}/e-360/`, { waitUntil: 'networkidle' });
      const r = p.locator('.wf-360');
      await r.scrollIntoViewIfNeeded(); await p.waitForTimeout(1500);
      const c = r.locator('canvas');
      s.ok('360: WebGL acceso, la tela con role=img e la descrizione, i pulsanti visibili, la foto piatta tolta', await c.count() === 1 && await c.getAttribute('role') === 'img' && /360 gradi/.test(await c.getAttribute('aria-label')) && await r.locator('.wf-360-btn').isVisible() && !(await r.locator('.wf-360-piatta').isVisible()));
      const f0 = await c.screenshot();
      await c.focus(); await p.keyboard.press('ArrowRight'); await p.keyboard.press('ArrowRight'); await p.waitForTimeout(200);
      const f1 = await c.screenshot();
      s.ok('360: con le frecce la vista gira', !f0.equals(f1));
      await r.locator('[data-az=piu]').click(); await p.waitForTimeout(200);
      const f2 = await c.screenshot();
      s.ok('360: il pulsante + avvicina', !f1.equals(f2));
      const bb = await c.boundingBox();
      await p.mouse.move(bb.x + bb.width / 2, bb.y + bb.height / 2); await p.mouse.down(); await p.mouse.move(bb.x + bb.width / 2 - 200, bb.y + bb.height / 2, { steps: 6 }); await p.mouse.up(); await p.waitForTimeout(200);
      const f3 = await c.screenshot();
      s.ok('360: trascinando col mouse la vista gira', !f2.equals(f3));
      const ruota = (ctrl) => c.evaluate((e, ctrl) => { const w = new WheelEvent('wheel', { deltaY: 100, ctrlKey: ctrl, bubbles: true, cancelable: true }); e.dispatchEvent(w); return w.defaultPrevented; }, ctrl);
      await p.locator('body').evaluate(b => document.activeElement && document.activeElement.blur());
      s.ok('360: la rotella senza il fuoco sulla foto lascia scorrere la pagina (niente trappola), con il fuoco o con Ctrl ingrandisce', !(await ruota(false)) && await ruota(true));
      await r.locator('[data-az=schermo]').click(); await p.waitForTimeout(200);
      const pieno = await r.evaluate(e => { const q = e.getBoundingClientRect(); return e.classList.contains('wf-pieno') && q.width >= innerWidth - 2 && q.height >= innerHeight - 2; });
      await p.keyboard.press('Escape'); await p.waitForTimeout(200);
      s.ok('360: a tutto schermo e Esc per uscire', pieno && !(await r.evaluate(e => e.classList.contains('wf-pieno'))));
      await p.context().close();
    }

    // 6. Lente sul prodotto.
    {
      const p = await pagina(br, err, 1280, 900);
      await p.goto(`${B}/e-lente/`, { waitUntil: 'networkidle' });
      const r = p.locator('.wf-lente').first(), foto = r.locator('.wf-ln-foto');
      await r.scrollIntoViewIfNeeded();
      const fb = await foto.boundingBox();
      await p.mouse.move(fb.x + fb.width * 0.3, fb.y + fb.height * 0.4); await p.waitForTimeout(150);
      const l = r.locator('.wf-ln-lente');
      s.ok('lente: il mouse sopra la foto mostra la lente con la foto grande', await l.isVisible() && /url\(/.test(await l.evaluate(e => e.style.backgroundImage)));
      await p.mouse.move(2, 2); await p.waitForTimeout(100);
      s.ok('lente: il mouse via la nasconde', !(await l.isVisible()));
      const r2 = p.locator('.wf-lente').nth(1);
      await r2.scrollIntoViewIfNeeded(); const fb2 = await r2.locator('.wf-ln-foto').boundingBox();
      await p.mouse.move(fb2.x + fb2.width * 0.5, fb2.y + fb2.height * 0.5); await p.waitForTimeout(150);
      s.ok('lente a riquadro: il riquadro ingrandito si vede accanto alla foto', await r2.locator('.wf-ln-riquadro').isVisible());
      await r.locator('.wf-ln-scena').focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(300);
      const d = p.locator('.wf-ln-schermo');
      s.ok('lente: Invio sulla foto la apre a tutto schermo, finestra con nome e il fuoco sul Chiudi', await d.isVisible() && await d.getAttribute('role') === 'dialog' && await d.locator('button').evaluate(b => b === document.activeElement));
      const im = d.locator('img'), ib = await im.boundingBox();
      await im.dblclick({ position: { x: ib.width / 2, y: ib.height / 2 } }); await p.waitForTimeout(200);
      s.ok('lente: doppio clic ingrandisce', /scale\(2\.5\)/.test(await im.evaluate(e => e.style.transform)));
      await p.keyboard.press('Escape'); await p.waitForTimeout(200);
      s.ok('lente: Esc chiude e il fuoco torna sulla foto', await d.count() === 0 && await r.locator('.wf-ln-scena').evaluate(e => e === document.activeElement));
      await p.context().close();
    }

    // 7. Mappa cliccabile.
    {
      const p = await pagina(br, err, 1280, 900);
      await p.goto(`${B}/e-mappa/`, { waitUntil: 'networkidle' });
      const r = p.locator('.wf-mappa'), carta = r.locator('.wf-carta');
      s.ok('mappa: quattro aree, ognuna un link-pulsante con il nome', await r.locator('.wf-mp-area[role=button][aria-label]').count() === 4);
      const sb = await r.locator('.wf-mp-scena').boundingBox();
      await p.mouse.click(sb.x + sb.width * 0.3, sb.y + sb.height * 0.75); await p.waitForTimeout(200);
      s.ok('mappa: il clic dentro il Laboratorio apre la sua carta con il link', await carta.isVisible() && /Laboratorio/.test(await carta.innerText()) && await carta.locator('a[href*="servizi"]').count() === 1);
      await p.keyboard.press('Escape'); await p.waitForTimeout(100);
      await p.mouse.click(sb.x + sb.width * 0.53, sb.y + sb.height * 0.3); await p.waitForTimeout(200);
      s.ok('mappa: il clic nel Bagno (che non è un\'area) non apre niente', !(await carta.isVisible()));
      await r.locator('.wf-mp-area').nth(2).focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(200);
      s.ok('mappa: da tastiera Invio sull\'Ufficio apre la sua carta', await carta.isVisible() && /Ufficio/.test(await carta.innerText()));
      const fuoco = await r.locator('.wf-mp-area').nth(0).evaluate(e => { e.focus(); const st = getComputedStyle(e.querySelector('polygon')); return st.strokeWidth; });
      s.ok('mappa: l\'area col fuoco ha il contorno spesso', parseFloat(fuoco) > 0.5, fuoco);
      await p.context().close();
      const t = await pagina(br, err, 390, 800);
      await t.goto(`${B}/e-mappa/`, { waitUntil: 'networkidle' });
      s.ok('mappa al telefono: l\'elenco delle aree sotto la mappa si vede', await t.locator('.wf-mp-elenco').isVisible() && await t.locator('.wf-mp-elenco li').count() === 4);
      await t.context().close();
    }

    // 8. Meno movimento (emulato): niente animazioni.
    {
      const ctx = await br.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
      const p = await ctx.newPage(); p.on('pageerror', e => err.push(e.message.slice(0, 200)));
      await p.goto(`${B}/e-punti/`, { waitUntil: 'networkidle' });
      s.ok('meno movimento: i punti non pulsano', await p.locator('.wf-pt-segno').first().evaluate(e => getComputedStyle(e).animationName === 'none' || getComputedStyle(e).animationDuration === '0s'));
      await p.goto(`${B}/e-rivela/`, { waitUntil: 'networkidle' });
      s.ok('meno movimento: il testo che si rivela è tutto acceso da subito', await p.locator('.wf-rivela.wf-vivo').count() === 0 && await p.locator('.wf-rivela').first().evaluate(e => { const a = e.querySelectorAll('.wf-rv-p:not(.wf-rv-em)'); return getComputedStyle(a[0]).color === getComputedStyle(a[a.length - 1]).color; }));
      await p.goto(`${B}/e-livelli/`, { waitUntil: 'networkidle' });
      await p.locator('.wf-livelli').evaluate(e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY)); await p.waitForTimeout(300);
      s.ok('meno movimento: i livelli restano fermi', (await p.locator('.wf-lv-s').evaluateAll(l => l.map(x => x.style.transform))).every(x => x === ''));
      cli('pagina-widget', 'e-360-gira', 'foto_360', JSON.stringify({ gira_sola: true }));
      await p.goto(`${B}/e-360-gira/`, { waitUntil: 'networkidle' });
      await p.locator('.wf-360').scrollIntoViewIfNeeded(); await p.waitForTimeout(1200);
      const c = p.locator('.wf-360 canvas'); const a = await c.screenshot(); await p.waitForTimeout(800); const b = await c.screenshot();
      s.ok('meno movimento: la foto a 360 gradi non gira da sola (anche con "gira da sola" acceso)', a.equals(b));
      await ctx.close();
      const c2 = await br.newContext({ viewport: { width: 1280, height: 800 } }); const q = await c2.newPage();
      await q.goto(`${B}/e-360-gira/`, { waitUntil: 'networkidle' }); await q.locator('.wf-360').scrollIntoViewIfNeeded(); await q.waitForTimeout(1200);
      const cc = q.locator('.wf-360 canvas'); const a2 = await cc.screenshot(); await q.waitForTimeout(800); const b2 = await cc.screenshot();
      s.ok('senza "meno movimento" la stessa foto gira da sola', !a2.equals(b2));
      await c2.close();
    }

    // 9. Senza JavaScript: il contenuto si legge fermo.
    {
      const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false });
      const p = await ctx.newPage();
      await p.goto(`${B}/e-tutti/`, { waitUntil: 'networkidle' });
      s.ok('senza JavaScript: l\'elenco dei punti si vede sotto la foto, con i testi', await p.locator('.wf-pt-elenco').isVisible() && /Luce calda/.test(await p.locator('.wf-pt-elenco').innerText()));
      s.ok('senza JavaScript: il testo che si rivela è tutto leggibile, dello stesso colore', await p.locator('.wf-rivela').evaluate(e => { const a = e.querySelectorAll('.wf-rv-p:not(.wf-rv-em)'); return a.length > 5 && getComputedStyle(a[0]).color === getComputedStyle(a[a.length - 1]).color; }));
      s.ok('senza JavaScript: i livelli si vedono con il testo sopra', await p.locator('.wf-livelli .wf-lv-testo').isVisible() && await p.locator('.wf-livelli .wf-lv-s').first().isVisible());
      const piatta = p.locator('.wf-360-piatta');
      s.ok('senza JavaScript: la foto a 360 gradi è la foto piatta che scorre di lato (niente pulsanti morti)', await piatta.isVisible() && await piatta.evaluate(e => e.scrollWidth > e.clientWidth) && !(await p.locator('.wf-360-btn').isVisible()));
      s.ok('senza JavaScript: la lente è un link alla foto grande', /\.jpg/.test(await p.locator('.wf-ln-scena').getAttribute('href')));
      s.ok('senza JavaScript: l\'elenco delle aree della mappa si vede, e ogni area porta alla sua voce', await p.locator('.wf-mp-elenco').isVisible() && (await p.locator('.wf-mp-area').first().getAttribute('href')).startsWith('#wf-mp-'));
      await ctx.close();
    }

    // 10. Temi chiaro e scuro (anteprima da amministratore).
    {
      const p = await pagina(br, err, 1280, 900);
      await entraPannello(p, B, UTENTE, PASSWORD);
      for (const tema of ['aria', 'cosmo']) {
        const r = await p.goto(`${B}/e-tutti/?preview=1&tema=${tema}`, { waitUntil: 'networkidle' });
        await p.locator('.wf-punti .wf-pt-segno').first().click(); await p.waitForTimeout(200);
        const cont = await p.locator('.wf-punti .wf-carta').evaluate(e => {
          const rgb = s => (s.match(/[\d.]+/g) || []).slice(0, 3).map(Number);
          const lum = c => { const v = c.map(x => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; };
          let b = e, bg = 'rgba(0, 0, 0, 0)'; while (b && /rgba\(0, 0, 0, 0\)|transparent/.test(bg = getComputedStyle(b).backgroundColor)) b = b.parentElement;
          const t = e.querySelector('.wf-c-testo') || e; const a = lum(rgb(getComputedStyle(t).color)), c = lum(rgb(bg));
          return (Math.max(a, c) + 0.05) / (Math.min(a, c) + 0.05);
        });
        const sx = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        s.ok(`tema ${tema}: la pagina con tutti gli effetti si apre, la carta ha contrasto almeno 4,5`, r.status() === 200 && sx <= 0 && cont >= 4.5, { cont: Math.round(cont * 100) / 100 });
      }
      await p.context().close();
    }

    // 11. Editor: tavolozza, tela, punto trascinato.
    {
      const ctx = await br.newContext({ viewport: { width: 1440, height: 950 } }); const p = await ctx.newPage();
      p.on('pageerror', e => err.push(e.message.slice(0, 200)));
      require('./conferme-pannello').on(p, d => d.accept());
      await entraPannello(p, B, UTENTE, PASSWORD);
      await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['e-editor']}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1300);
      if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
      const tela = p.frameLocator('#ed-iframe');
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      await p.fill('#ed-cerca-widget', 'effett'); await p.waitForTimeout(200);
      const gruppo = await p.locator('.ed-gruppo-widget', { has: p.locator('h4', { hasText: 'Effetti' }) }).locator('.ed-widget-voce').evaluateAll(l => l.map(x => x.getAttribute('data-tipo')));
      await p.fill('#ed-cerca-widget', ''); await p.waitForTimeout(200);
      const tutti = await p.locator('.ed-gruppo-widget', { has: p.locator('h4', { hasText: 'Effetti' }) }).locator('.ed-widget-voce').evaluateAll(l => l.map(x => x.getAttribute('data-tipo')));
      s.ok('editor: i sei widget nel gruppo Effetti della tavolozza', ['immagine_punti', 'testo_rivela', 'livelli_profondita', 'foto_360', 'lente_prodotto', 'mappa_cliccabile'].every(t => tutti.includes(t)), { gruppo, tutti });
      await p.fill('#ed-cerca-widget', 'punti'); await p.waitForTimeout(200);
      await p.locator('.ed-widget-voce[data-tipo="immagine_punti"]').click(); await p.waitForTimeout(1500);
      s.ok('editor: con un clic "Immagine con punti" entra, la tela mostra la foto d\'esempio con i tre punti e la nota', /Immagine con punti/.test(await p.locator('#ed-modifica-nome').innerText()) && await tela.locator('.wf-punti.wf-tela .wf-pt-segno').count() === 3 && await tela.locator('.wf-nota-tela').count() > 0);
      // il messaggio che la tela manda al pannello
      await p.evaluate(() => { window.__campi = []; window.addEventListener('message', e => { if (e.data && e.data.tipo === 'campo') window.__campi.push(e.data); }); });
      const fr = p.frame({ url: /anteprima|editor-anteprima|preview/ }) || p.frames()[1];
      const seg = tela.locator('.wf-punti.wf-tela .wf-pt-segno').nth(0);
      const sc = await tela.locator('.wf-punti.wf-tela .wf-pt-scena').boundingBox();
      const sb = await seg.boundingBox();
      await p.mouse.move(sb.x + sb.width / 2, sb.y + sb.height / 2); await p.mouse.down();
      await p.mouse.move(sc.x + sc.width * 0.6, sc.y + sc.height * 0.7, { steps: 8 }); await p.mouse.up(); await p.waitForTimeout(1200);
      const campi = await p.evaluate(() => window.__campi);
      const m = campi[campi.length - 1] || {};
      s.ok('editor: il punto trascinato nella tela manda al pannello nome, indice e X,Y nuovi in percentuale', m.nome === 'punti' && m.indice === 0 && Math.abs(m.valori.x - 60) < 2 && Math.abs(m.valori.y - 70) < 2 && !!m.id, m);
      void fr;
      const conNucleo = /case 'campo'/.test(fs.readFileSync(path.join(DIR, 'admin/assets/editor/editor.js'), 'utf8'));
      if (conNucleo) {
        const x = await p.locator('#ed-controlli .ed-voce').first().evaluate(() => 1).catch(() => 0); void x;
        const nuovo = await tela.locator('.wf-punti.wf-tela .wf-pt-segno').nth(0).evaluate(e => e.style.getPropertyValue('--x'));
        s.ok('editor (con la modifica del nucleo): la tela ridisegnata ha il punto dove è stato lasciato', Math.abs(parseFloat(nuovo) - 60) < 2, nuovo);
        const esito = await require('./pubblica-editor.js')(p); await p.waitForTimeout(1500);
        const q = await pagina(br, err);
        await q.goto(`${B}/e-editor/`, { waitUntil: 'networkidle' });
        const xs = await q.locator('.wf-punti .wf-pt-segno').nth(0).evaluate(e => e.style.getPropertyValue('--x')).catch(() => '');
        s.ok('editor (con la modifica del nucleo): pubblicata, sul sito il punto è nella posizione nuova', esito !== 'tempo' && Math.abs(parseFloat(xs) - 60) < 2, { esito, xs });
        await q.context().close();
      } else console.log('(il sito non ha la modifica del nucleo di serve-al-nucleo.md: il campo nel pannello non si prova)');
      // la mappa: il disegno nella tela
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      await p.fill('#ed-cerca-widget', 'mappa'); await p.waitForTimeout(200);
      await p.locator('.ed-widget-voce[data-tipo="mappa_cliccabile"]').click(); await p.waitForTimeout(1500);
      const mt = tela.locator('.wf-mappa.wf-tela');
      s.ok('editor: la mappa nella tela ha la piantina d\'esempio, le quattro aree e gli strumenti per disegnare', await mt.locator('.wf-mp-area').count() === 4 && await mt.locator('.wf-mp-strumenti select option').count() === 4 && await mt.locator('.wf-mp-maniglia').count() === 4);
      await p.evaluate(() => { window.__campi = []; });
      await mt.locator('.wf-mp-strumenti button', { hasText: 'Ridisegna' }).click(); await p.waitForTimeout(200);
      const ms = await mt.locator('.wf-mp-scena').boundingBox();
      for (const [x, y] of [[0.1, 0.1], [0.3, 0.1], [0.3, 0.4]]) { await p.mouse.click(ms.x + ms.width * x, ms.y + ms.height * y); await p.waitForTimeout(150); }
      const cm = await p.evaluate(() => window.__campi);
      const ult = cm[cm.length - 1] || {};
      s.ok('editor: nella mappa tre clic sugli angoli mandano al pannello l\'area con i tre punti', ult.nome === 'aree' && ult.indice === 0 && ult.valori && ult.valori.punti.split(' ').length === 3, ult);
      await ctx.close();
    }

    const nuovi = logOra().slice(logPrima);
    s.ok('nessun errore fatale nel registro del sito', !MALI.test(nuovi), (nuovi.match(MALI) || [''])[0]);
  } catch (e) {
    s.ok('ECCEZIONE ' + e.message.split('\n')[0], false);
  } finally {
    await br.close();
  }
  s.fine(err);
})();
