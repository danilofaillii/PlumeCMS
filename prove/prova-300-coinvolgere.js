// I widget per coinvolgere e navigare (3.0.0), come un visitatore e come l'amministratore: Barra in alto, Menu grande, Pannello
// laterale, Modulo a passi, Sondaggio rapido, Idee votate, Storie, Video con capitoli, Raccolta link, Obiettivo da raggiungere,
// e la pagina Sondaggi e idee del pannello.
// Per ogni widget: la pagina si apre (200), il widget c'è, niente errori JavaScript, niente scorrimento di lato a 1280 e a 390 px,
// foglio e script solo dove c'è un widget. Voti, idee, invii del form e clic veri (il conteggio si legge dal database con
// prove/coinvolgere300-cli.php). Da tastiera: menu (frecce, Esc), pannello (fuoco dentro, Tab che resta, Esc), modulo a passi,
// sondaggio, storie (frecce, Esc). Senza JavaScript: pannello con :target, storie in galleria, modulo con tutti i campi, voto con
// un invio normale. Con "meno movimento": barra ferma, storie che non avanzano da sole, niente coriandoli. Tema chiaro (Aria) e
// scuro (Cosmo) in anteprima con il contrasto almeno 4,5. Editor: il widget dalla tavolozza, l'esempio nella tela, pubblicato.
//
// uso: node prove/prova-300-coinvolgere.js <base> <cartella del CMS> [utente] [password]
//   base: http://127.0.0.1:9840 oppure http://127.0.0.1:9841/test (cartella). Con SCHERMATE=<cartella> prima le schermate del
//   manuale d'uso (300-coinvolgere-*.jpg, JPEG 55, larghe 1280), su un sito col kit Attività appena installato.
const fs = require('fs'), path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { conta, pagina, entraPannello, largo } = require('./addon-a-comune');

const [B, DIR, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !DIR) { console.error('uso: node prove/prova-300-coinvolgere.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'coinvolgere300-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const json = (...a) => JSON.parse(cli(...a));
const LOG = path.join(DIR, 'logs', 'php-errori.log');
const logOra = () => (fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8') : '');
const MALI = /Fatal error|Eccezione non gestita|undefined function|Uncaught/i;
const GIRO = Date.now().toString(36);
const UA2 = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 Altro';

/** "Sono una persona": spunta e aspetta il segno verde. */
async function verifica(p, f) {
  await f.locator('.captcha input[type=checkbox]').check();
  for (let i = 0; i < 75; i++) { if (await f.evaluate(x => x.classList.contains('verificato'))) return; await p.waitForTimeout(200); }
  throw new Error('captcha non verificato');
}
/** Il contrasto fra il testo di un elemento e il primo sfondo pieno sotto di lui. */
async function contrasto(p, sel) {
  return p.locator(sel).first().evaluate(e => {
    const rgb = s => { const m = s.match(/[\d.]+/g) || [0, 0, 0, 0]; return { r: +m[0], g: +m[1], b: +m[2], a: m[3] === undefined ? 1 : +m[3] }; };
    const lum = c => { const f = x => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }; return .2126 * f(c.r) + .7152 * f(c.g) + .0722 * f(c.b); };
    const fg = rgb(getComputedStyle(e).color);
    let n = e, bg = null;
    const strati = [];
    while (n && n.nodeType === 1) { const c = rgb(getComputedStyle(n).backgroundColor); if (c.a > 0) { strati.push(c); if (c.a >= 1) break; } n = n.parentElement; }
    bg = strati.length && strati[strati.length - 1].a >= 1 ? strati.pop() : { r: 255, g: 255, b: 255, a: 1 };
    while (strati.length) { const s = strati.pop(); bg = { r: s.r * s.a + bg.r * (1 - s.a), g: s.g * s.a + bg.g * (1 - s.a), b: s.b * s.a + bg.b * (1 - s.a), a: 1 }; }
    const f2 = { r: fg.r * fg.a + bg.r * (1 - fg.a), g: fg.g * fg.a + bg.g * (1 - fg.a), b: fg.b * fg.a + bg.b * (1 - fg.a) };
    const a = lum(f2), b = lum(bg);
    return Math.round((Math.max(a, b) + .05) / (Math.min(a, b) + .05) * 100) / 100;
  });
}

(async () => {
  const s = conta(); const err = [];
  const logPrima = logOra().length;
  const br = await chromium.launch();
  try {
    // 0. Preparazione: foto e video di prova, form, lista, menu, due disegni (popup costruiti con l'editor), pagine.
    const dati = json('prepara');
    const pag = json('pagine');
    cli('pulisci');
    s.ok('preparazione: disegni, form, lista, menu e le pagine di prova', dati.popup && dati.popup.pannello > 0 && dati.form > 0 && pag['c-tutti'] > 0 && !!dati.video, dati);
    const adm = await pagina(br, err);
    await entraPannello(adm, B, UTENTE, PASSWORD);
    const sessione = await adm.context().storageState();

    // S. Le schermate del manuale (prima delle prove: i voti e le idee le cambierebbero).
    if (process.env.SCHERMATE) {
      const OUT = process.env.SCHERMATE; fs.mkdirSync(OUT, { recursive: true });
      const segna = (p, voci) => p.evaluate((voci) => {
        for (const v of voci) {
          const e = document.querySelector(v.sel); if (!e) throw new Error('segno: non trovo ' + v.sel);
          const r = e.getBoundingClientRect();
          const box = document.createElement('div');
          Object.assign(box.style, { position: 'absolute', left: (r.left + scrollX - 4) + 'px', top: (r.top + scrollY - 4) + 'px', width: (r.width + 8) + 'px', height: (r.height + 8) + 'px', border: '3px solid #e8553e', borderRadius: '8px', zIndex: 99998, pointerEvents: 'none', boxSizing: 'border-box' });
          document.body.appendChild(box);
          const b = document.createElement('div'); b.textContent = v.n;
          Object.assign(b.style, { position: 'absolute', left: Math.max(2, r.left + scrollX - 16) + 'px', top: Math.max(2, r.top + scrollY - 16) + 'px', width: '26px', height: '26px', borderRadius: '50%', background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', zIndex: 99999, pointerEvents: 'none' });
          document.body.appendChild(b);
        }
      }, voci);
      const foto = async (p, nome, sel, voci = [], margine = 28, alto = 1400) => {
        await p.evaluate(() => document.fonts && document.fonts.ready);
        await p.locator(sel).first().scrollIntoViewIfNeeded(); await p.waitForTimeout(300);
        if (voci.length) await segna(p, voci);
        const r = await p.locator(sel).first().evaluate(e => { const q = e.getBoundingClientRect(); return { y: q.top + scrollY, h: q.height }; });
        await p.evaluate(() => window.scrollTo(0, 0)); await p.waitForTimeout(150);
        await p.screenshot({ path: path.join(OUT, '300-coinvolgere-' + nome + '.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: Math.max(0, r.y - margine), width: 1280, height: Math.min(alto, r.h + margine * 2) } });
      };
      const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' }); const p = await ctx.newPage();
      await p.goto(`${B}/c-barra/`, { waitUntil: 'networkidle' });
      await foto(p, 'barra', '.wc-barra', [{ sel: '.wc-barra .wc-bm-su a', n: 1 }, { sel: '.wc-barra .wc-btn', n: 2 }, { sel: '.wc-barra-chiudi', n: 3 }], 20, 200);
      await p.goto(`${B}/c-menu/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-mm-con .wc-mm-apri').first().click(); await p.waitForTimeout(300);
      // Il pannello sta sopra la pagina (fuori dall'altezza del menu): la foto prende il menu e il pannello aperto.
      await segna(p, [{ sel: '.wc-mm-aperta > a', n: 1 }, { sel: '.wc-mm-aperta .wc-mm-pannello', n: 2 }]);
      {
        const q = await p.locator('.wc-mm').first().evaluate(e => { const a = e.getBoundingClientRect(), b = e.querySelector('.wc-mm-aperta .wc-mm-pannello').getBoundingClientRect(); return { y: a.top + scrollY, fine: b.bottom + scrollY }; });
        await p.screenshot({ path: path.join(OUT, '300-coinvolgere-menu.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y: Math.max(0, q.y - 20), width: 1280, height: Math.min(800, q.fine - q.y + 44) } });
      }
      await p.goto(`${B}/c-pannello/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-pl-apri').click(); await p.waitForTimeout(500);
      await segna(p, [{ sel: '.wc-pl-su .wc-pl-finestra', n: 1 }, { sel: '.wc-pl-su .wc-pl-chiudi', n: 2 }]);
      await p.screenshot({ path: path.join(OUT, '300-coinvolgere-pannello.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 800 } });
      await p.goto(`${B}/c-passi/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-mp input[name^=c_]').first().fill('Anna');
      await foto(p, 'passi', '.wc-mp', [{ sel: '.wc-mp-barra', n: 1 }, { sel: '.wc-mp-nav .btn-avanti', n: 2 }]);
      await p.goto(`${B}/c-sondaggio/`, { waitUntil: 'networkidle' });
      await foto(p, 'sondaggio', '.wc-sond', [{ sel: '.wc-sond .wc-scelte', n: 1 }, { sel: '.wc-sond .wc-btn', n: 2 }]);
      await p.goto(`${B}/c-idee/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-idea-nuova summary').click();
      await p.locator('.wc-idea-form input[name=titolo]').fill('Corsi anche il sabato');
      await foto(p, 'idee', '.wc-idee-box', [{ sel: '.wc-idea-nuova summary', n: 1 }, { sel: '.wc-idea-form input[name=titolo]', n: 2 }, { sel: '.wc-idea-form button[type=submit]', n: 3 }]);
      // L'idea parte davvero (dopo i 3 secondi), così la foto del pannello ne ha una da approvare.
      await p.reload({ waitUntil: 'networkidle' }); await p.locator('.wc-idea-nuova summary').click();
      await p.locator('.wc-idea-form input[name=titolo]').fill('Corsi anche il sabato');
      await p.locator('.wc-idea-form textarea[name=testo]').fill('Per chi lavora in settimana.').catch(() => {});
      await p.waitForTimeout(3300); await p.locator('.wc-idea-form button[type=submit]').click(); await p.waitForTimeout(800);
      await p.goto(`${B}/c-storie/`, { waitUntil: 'networkidle' });
      await foto(p, 'storie', '.wc-st-cerchi', [{ sel: '.wc-st-cerchio', n: 1 }], 28, 300);
      await p.locator('.wc-st-cerchio').first().click(); await p.waitForTimeout(700);
      await p.screenshot({ path: path.join(OUT, '300-coinvolgere-storia.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 900 } });
      await p.keyboard.press('Escape');
      await p.goto(`${B}/c-video/`, { waitUntil: 'networkidle' });
      await foto(p, 'video', '.wc-vc', [{ sel: '.wc-vc-capitoli', n: 1 }, { sel: '.wc-vc-trascr summary', n: 2 }], 28, 1100);
      await p.goto(`${B}/c-link/`, { waitUntil: 'networkidle' });
      await p.screenshot({ path: path.join(OUT, '300-coinvolgere-link.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 900 } });
      await p.goto(`${B}/c-obiettivo/`, { waitUntil: 'networkidle' });
      await foto(p, 'obiettivo', '.wc-ob', [{ sel: '.wc-ob .wc-ob-barra', n: 1 }, { sel: '.wc-ob .wc-ob-frase', n: 2 }], 28, 400);
      await ctx.close();
      const a = await br.newContext({ viewport: { width: 1280, height: 900 }, storageState: sessione }); const q = await a.newPage();
      await q.goto(`${B}/admin/coinvolgere.php`, { waitUntil: 'networkidle' });
      await segna(q, [{ sel: '.wca-schede', n: 1 }]);
      await q.screenshot({ path: path.join(OUT, '300-coinvolgere-pannello-idee.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 700 } });
      await q.goto(`${B}/admin/popup.php`, { waitUntil: 'networkidle' });
      await q.screenshot({ path: path.join(OUT, '300-coinvolgere-disegni.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 700 } });
      await q.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['c-editor']}`, { waitUntil: 'networkidle' }); await q.waitForTimeout(1300);
      if (await q.locator('#ed-chiudi-revisioni').isVisible()) await q.click('#ed-chiudi-revisioni');
      await q.click('.ed-schede-pannello button[data-pannello=widget]');
      await q.fill('#ed-cerca-widget', 'sond'); await q.waitForTimeout(400);
      await segna(q, [{ sel: '#ed-cerca-widget', n: 1 }, { sel: '.ed-widget-voce[data-tipo="sondaggio"]', n: 2 }]);
      await q.screenshot({ path: path.join(OUT, '300-coinvolgere-editor.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 860 } });
      await a.close();
      cli('pulisci');
    }

    // 1. Ogni pagina a 1280 e 390 px: 200, il widget, niente scorrimento di lato; foglio e script solo dove servono.
    const pagine = { 'c-barra': '.wc-barra', 'c-menu': '.wc-mm', 'c-pannello': '.wc-pl-apri', 'c-passi': '.wc-mp', 'c-sondaggio': '.wc-sond', 'c-idee': '.wc-idee-box', 'c-storie': '.wc-st', 'c-video': '.wc-vc', 'c-link': '.wc-rl', 'c-obiettivo': '.wc-ob', 'c-tutti': '.wc-st' };
    for (const w of [1280, 390]) {
      const p = await pagina(br, err, w, 860);
      const male = [];
      for (const [slug, sel] of Object.entries(pagine)) {
        const r = await p.goto(`${B}/${slug}/`, { waitUntil: 'networkidle' });
        const l = await largo(p);
        if (r.status() !== 200 || !(await p.locator(sel).count()) || l > 1) male.push([slug, r.status(), l]);
      }
      s.ok(`tutte le pagine a ${w} px: 200, il widget c'è, niente scorrimento di lato`, male.length === 0, male);
      await p.context().close();
    }
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/`, { waitUntil: 'networkidle' });
      const casa = await p.content();
      await p.goto(`${B}/c-sondaggio/`, { waitUntil: 'networkidle' });
      const sond = await p.content();
      s.ok('foglio e script dei widget solo dove c\'è un widget (non nella home), lo script con defer', !/coinvolgere\.(css|js)/.test(casa) && /coinvolgere\.css/.test(sond) && /<script[^>]+coinvolgere\.js[^>]*defer/.test(sond));
      await p.context().close();
    }

    // 2. Barra in alto: i messaggi girano, la pausa li ferma, la chiusura resta (anche ricaricando), con meno movimento niente giro.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-barra/`, { waitUntil: 'networkidle' });
      const primo = await p.locator('.wc-bm-su').innerText();
      await p.waitForTimeout(3600);
      const dopo = await p.locator('.wc-bm-su').innerText();
      s.ok('barra: i messaggi girano da soli (3 secondi) e quello nascosto ha aria-hidden', primo !== dopo && await p.locator('.wc-bm[aria-hidden=true]').count() === 1, [primo, dopo]);
      await p.locator('[data-wc-pausa]').focus(); await p.keyboard.press('Enter');
      await p.mouse.move(5, 600); await p.locator('body').click({ position: { x: 5, y: 700 } });
      const fermo = await p.locator('.wc-bm-su').innerText();
      await p.waitForTimeout(3600);
      s.ok('barra: il pulsante di pausa (da tastiera) li ferma, con aria-pressed', fermo === await p.locator('.wc-bm-su').innerText() && await p.locator('[data-wc-pausa]').getAttribute('aria-pressed') === 'true');
      await p.locator('[data-wc-chiudi]').click();
      const chiusa = !(await p.locator('.wc-barra').isVisible());
      await p.reload({ waitUntil: 'domcontentloaded' });
      const subito = await p.evaluate(() => { const e = document.querySelector('.wc-barra'); return !e || !e.offsetHeight; });
      s.ok('barra: chiusa sparisce, e ricaricando non si vede neanche un attimo (niente spostamenti)', chiusa && subito);
      await p.context().close();
      const ctx = await br.newContext({ viewport: { width: 1280, height: 860 }, reducedMotion: 'reduce' }); const q = await ctx.newPage();
      await q.goto(`${B}/c-barra/`, { waitUntil: 'networkidle' });
      const a = await q.locator('.wc-bm-su').innerText(); await q.waitForTimeout(3600);
      s.ok('barra: con "meno movimento" i messaggi restano fermi e il pulsante di pausa non serve', a === await q.locator('.wc-bm-su').innerText() && !(await q.locator('[data-wc-pausa]').isVisible()));
      await ctx.close();
    }

    // 3. Menu grande: al passaggio e da tastiera, Esc; al telefono il pulsante Menu e il pannello in colonna.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-menu/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-mm-con > a', { hasText: 'Servizi' }).hover(); await p.waitForTimeout(400);
      const pan = p.locator('.wc-mm-con', { hasText: 'Servizi' }).locator('.wc-mm-pannello');
      s.ok('menu grande: al passaggio del mouse "Servizi" apre il pannello con il disegno dell\'editor', await pan.isVisible() && /I nostri servizi/.test(await pan.innerText()));
      await p.mouse.move(600, 800); await p.waitForTimeout(500);
      s.ok('menu grande: spostando il mouse fuori il pannello si chiude', !(await pan.isVisible()));
      await p.locator('.wc-mm-lista > li > a').first().focus();
      await p.keyboard.press('ArrowRight');
      const fuoco = await p.evaluate(() => document.activeElement.textContent.trim());
      await p.keyboard.press('ArrowDown'); await p.waitForTimeout(200);
      const dentro = await p.evaluate(() => !!document.activeElement.closest('.wc-mm-pannello'));
      const espanso = await p.locator('.wc-mm-con', { hasText: 'Servizi' }).locator('.wc-mm-apri').getAttribute('aria-expanded');
      await p.keyboard.press('Escape'); await p.waitForTimeout(150);
      const torna = await p.evaluate(() => document.activeElement.classList.contains('wc-mm-apri'));
      s.ok('menu grande: freccia destra passa a "Servizi", freccia giù apre e porta il fuoco dentro, Esc chiude e torna al pulsante', fuoco === 'Servizi' && dentro && espanso === 'true' && torna && !(await pan.isVisible()), [fuoco, dentro, espanso, torna]);
      const t = p.locator('.wc-mm-con', { hasText: 'Chi siamo' });
      await t.locator('.wc-mm-apri').click();
      s.ok('menu grande: le sottovoci normali escono nella tendina al clic', await t.locator('.wc-mm-sotto a', { hasText: 'La squadra' }).isVisible());
      await p.context().close();
      const q = await pagina(br, err, 390, 860);
      await q.goto(`${B}/c-menu/`, { waitUntil: 'networkidle' });
      const lista1 = await q.locator('.wc-mm-lista').isVisible();
      await q.locator('.wc-mm-tel').click();
      const lista2 = await q.locator('.wc-mm-lista').isVisible();
      await q.locator('.wc-mm-con', { hasText: 'Servizi' }).locator('.wc-mm-apri').click();
      const pan2 = q.locator('.wc-mm-con', { hasText: 'Servizi' }).locator('.wc-mm-pannello');
      s.ok('menu grande al telefono: pulsante Menu, poi le voci in colonna e il pannello dentro la colonna, niente scorrimento di lato', !lista1 && lista2 && await pan2.isVisible() && await pan2.evaluate(e => getComputedStyle(e).position) === 'static' && await largo(q) <= 1 && await q.locator('.wc-mm-tel').getAttribute('aria-expanded') === 'true');
      await q.context().close();
    }

    // 4. Pannello laterale: pulsante e link nel testo, fuoco dentro, Tab che resta, Esc, senza JavaScript con :target.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-pannello/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-pl-apri').focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(500);
      const aperto = await p.locator('#pannello-contatti .wc-pl-finestra').isVisible() && await p.locator('#pannello-contatti').evaluate(e => e.classList.contains('wc-pl-su'));
      const nome = await p.locator('#pannello-contatti .wc-pl-finestra').getAttribute('aria-labelledby');
      let resta = true;
      for (let i = 0; i < 7; i++) { await p.keyboard.press('Tab'); if (!(await p.evaluate(() => !!document.activeElement.closest('.wc-pl-finestra')))) resta = false; }
      s.ok('pannello: si apre da tastiera, è una finestra con il nome dal titolo del disegno, Tab resta dentro', aperto && !!nome && resta && await p.evaluate(() => document.documentElement.classList.contains('wc-pl-blocca')), [aperto, nome, resta]);
      await p.keyboard.press('Escape'); await p.waitForTimeout(400);
      s.ok('pannello: Esc chiude e il fuoco torna al pulsante', !(await p.locator('#pannello-contatti .wc-pl-finestra').isVisible()) && await p.evaluate(() => document.activeElement.classList.contains('wc-pl-apri')));
      await p.locator('a[href="#pannello-contatti"]', { hasText: 'link nel testo' }).click(); await p.waitForTimeout(500);
      const dalLink = await p.locator('#pannello-contatti .wc-pl-finestra').isVisible();
      await p.locator('#pannello-contatti .wc-pl-velo').click({ position: { x: 20, y: 300 } }); await p.waitForTimeout(400);
      s.ok('pannello: si apre anche da un link #pannello-contatti nel testo, e il clic sul velo lo chiude', dalLink && !(await p.locator('#pannello-contatti .wc-pl-finestra').isVisible()));
      await p.context().close();
      const ctx = await br.newContext({ viewport: { width: 390, height: 800 }, javaScriptEnabled: false }); const q = await ctx.newPage();
      await q.goto(`${B}/c-pannello/#pannello-contatti`, { waitUntil: 'networkidle' });
      const vis = await q.locator('#pannello-contatti .wc-pl-finestra').evaluate(e => getComputedStyle(e).transform === 'none' && getComputedStyle(e.parentNode).visibility === 'visible');
      s.ok('pannello senza JavaScript: si apre con l\'indirizzo #pannello-contatti, al telefono largo quanto lo schermo', vis && await largo(q) <= 1);
      await ctx.close();
    }

    // 5. Modulo a passi: Avanti controlla i campi, Invio va avanti, il riepilogo, l'invio vero (stessi invii del form).
    {
      const prima = +cli('invii', String(dati.form));
      const p = await pagina(br, err);
      await p.goto(`${B}/c-passi/`, { waitUntil: 'networkidle' });
      const passo = () => p.locator('.wc-mp-nomi li[aria-current=step]').innerText();
      const p1 = await passo();
      await p.locator('.wc-mp .btn-avanti').click();
      const fermo = await passo();
      const campi = p.locator('.wc-mp .modulo-campi > *:not(.wc-nascosto)');
      const n1 = await campi.count();
      await p.locator('.wc-mp input[type=text]').first().fill('Anna Rossi');
      await p.locator('.wc-mp input[type=email]').first().fill('anna.passi@esempio.it');
      await p.locator('.wc-mp input[type=email]').first().press('Enter');
      const p2 = await passo();
      s.ok('modulo a passi: due campi nel primo passo, Avanti con un campo vuoto non va avanti, Invio sì', p1 === 'Chi sei' && fermo === 'Chi sei' && n1 === 2 && p2 === 'Cosa ti serve', [p1, fermo, n1, p2]);
      await p.locator('.wc-mp select').selectOption('Una festa');
      await p.locator('.wc-mp input[type=number]').fill('12');
      await p.locator('.wc-mp .btn-avanti').click();
      const riep = await p.locator('.wc-mp-riepilogo').innerText();
      s.ok('modulo a passi: l\'ultimo passo ha il riepilogo con le risposte, la privacy e il pulsante del form', /Anna Rossi/.test(riep) && /Una festa/.test(riep) && /12/.test(riep) && await p.locator('.wc-mp form > .spunta input[name=privacy]').isVisible() && await p.locator('.wc-mp form > button[type=submit]').isVisible() && !(await p.locator('.wc-mp .btn-avanti').isVisible()));
      await p.locator('.wc-mp .btn-indietro').click();
      s.ok('modulo a passi: Indietro torna al passo prima con le risposte', await passo() === 'Cosa ti serve' && await p.locator('.wc-mp input[type=number]').inputValue() === '12');
      await p.locator('.wc-mp .btn-avanti').click();
      await p.locator('.wc-mp input[name=privacy]').check();
      await verifica(p, p.locator('.wc-mp form'));
      await Promise.all([p.waitForNavigation(), p.locator('.wc-mp form > button[type=submit]').click()]);
      await p.waitForTimeout(500);
      s.ok('modulo a passi: l\'invio arriva negli Invii dei form come quello del form di sempre', +cli('invii', String(dati.form)) === prima + 1);
      await p.context().close();
      const ctx = await br.newContext({ viewport: { width: 390, height: 800 }, javaScriptEnabled: false }); const q = await ctx.newPage();
      await q.goto(`${B}/c-passi/`, { waitUntil: 'networkidle' });
      s.ok('modulo a passi senza JavaScript: tutti i campi in una pagina', await q.locator('.wc-mp .modulo-campi > *:visible').count() === 5 && await largo(q) <= 1);
      await ctx.close();
    }

    // 6. Sondaggio rapido: voto da tastiera, risultati, una volta per persona, risultati a fine sondaggio, senza JavaScript.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-sondaggio/`, { waitUntil: 'networkidle' });
      const box = p.locator('.wc-sond').first();
      await box.locator('input[name=scelta]').first().focus();
      await p.keyboard.press('ArrowDown'); await p.keyboard.press('Tab'); await p.keyboard.press('Enter');
      await p.waitForTimeout(800);
      const ris = box.locator('.wc-risultati');
      const testo = await ris.innerText().catch(() => '');
      s.ok('sondaggio: si vota da tastiera, il form sparisce e i risultati escono (100% sulla risposta scelta)', await ris.isVisible() && !(await box.locator('form').isVisible()) && /100%/.test(testo) && await box.locator('.wc-ris-mio').count() === 1, testo.slice(0, 120));
      const sd = json('sondaggi').find(x => /orario/.test(x.domanda));
      s.ok('sondaggio: il voto è nel database (1, sulla seconda risposta) e nel pannello', sd && sd.voti[1] === 1 && sd.voti.reduce((a, b) => a + b, 0) === 1, sd && sd.voti);
      await p.reload({ waitUntil: 'networkidle' });
      s.ok('sondaggio: ricaricando, il form non torna e i risultati restano', !(await box.locator('form').isVisible()) && await ris.isVisible());
      const c2 = await br.newContext({ viewport: { width: 1280, height: 860 } }); const q = await c2.newPage();
      await q.goto(`${B}/c-sondaggio/`, { waitUntil: 'networkidle' });
      await q.locator('.wc-sond').first().locator('.wc-scelta').first().click();
      await q.locator('.wc-sond').first().locator('button[type=submit]').click(); await q.waitForTimeout(800);
      const sd2 = json('sondaggi').find(x => /orario/.test(x.domanda));
      s.ok('sondaggio: dallo stesso browser senza la memoria (cookie e memoria cancellati) il voto non conta di nuovo', sd2.voti.reduce((a, b) => a + b, 0) === 1 && /già votato/.test(await q.locator('.wc-sond').first().innerText()));
      // Il secondo: risultati solo a sondaggio chiuso.
      const b2 = q.locator('.wc-sond').nth(1);
      const prima = await q.content();
      await b2.locator('.wc-scelta').first().click(); await b2.locator('button[type=submit]').click(); await q.waitForTimeout(800);
      s.ok('sondaggio "a fine sondaggio": dopo il voto il grazie, nessun risultato nella pagina né nella risposta', await b2.locator('.wc-sond-grazie').isVisible() && !(await b2.locator('.wc-risultati').count()) && !/wc-ris/.test(await b2.innerHTML()));
      await c2.close();
      const c3 = await br.newContext({ viewport: { width: 1280, height: 860 }, javaScriptEnabled: false, userAgent: UA2 }); const r = await c3.newPage();
      await r.goto(`${B}/c-sondaggio/`, { waitUntil: 'networkidle' });
      await r.locator('.wc-sond').first().locator('.wc-scelta').nth(2).click();
      await Promise.all([r.waitForNavigation(), r.locator('.wc-sond').first().locator('button[type=submit]').click()]);
      const sd3 = json('sondaggi').find(x => /orario/.test(x.domanda));
      s.ok('sondaggio senza JavaScript (un\'altra persona): invio normale, torna alla pagina sul sondaggio con i risultati', /[?&]wc=ok/.test(r.url()) && /#wc-/.test(r.url()) && sd3.voti[2] === 1 && await r.locator('.wc-sond').first().locator('.wc-risultati').isVisible(), r.url());
      await c3.close();
      await p.context().close();
    }

    // 7. Idee votate: proposta con HTML (testo puro, da approvare), approvazione nel pannello, voto una volta, stato Fatto.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-idee/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-idea-nuova summary').click();
      const f = p.locator('form[data-wc-idea]');
      const privVis1 = await f.locator('input[name=privacy]').isVisible();
      await f.locator('input[name=titolo]').fill('<b>Corsi</b> serali per principianti ' + GIRO);
      await f.locator('textarea[name=testo]').fill('Dopo le 19, una volta a settimana.');
      await f.locator('input[name=email]').fill('idea.prova@esempio.it');
      const privVis2 = await f.locator('input[name=privacy]').isVisible();
      await f.locator('input[name=privacy]').check();
      await p.waitForTimeout(3300);
      await f.locator('button[type=submit]').click(); await p.waitForTimeout(900);
      const msg = await f.locator('.wc-msg').innerText();
      const idee = json('idee');
      const mia = idee.find(x => x.titolo.includes(GIRO));
      s.ok('idee: la spunta privacy compare solo con l\'email; la proposta parte e dice grazie', !privVis1 && privVis2 && /Grazie/.test(msg), msg);
      s.ok('idee: nel database "Da approvare", con il titolo come testo, l\'email e il consenso', mia && mia.stato === 'attesa' && mia.titolo.startsWith('<b>') && mia.email === 'idea.prova@esempio.it' && +mia.consenso === 1, mia);
      await p.reload({ waitUntil: 'networkidle' });
      s.ok('idee: prima dell\'approvazione l\'idea non si vede sul sito', !(await p.locator('.wc-idee-box').innerText()).includes(GIRO));
      await adm.goto(`${B}/admin/coinvolgere.php`, { waitUntil: 'networkidle' });
      const riga = adm.locator('tr', { hasText: 'serali per principianti ' + GIRO });
      s.ok('pannello Sondaggi e idee: l\'idea c\'è, con "Da approvare" e il pulsante Approva', await riga.count() === 1 && /Da approvare/.test(await riga.innerText()));
      await Promise.all([adm.waitForNavigation(), riga.locator('button', { hasText: 'Approva' }).click()]);
      await p.reload({ waitUntil: 'networkidle' });
      const li = p.locator('.wc-idea', { hasText: GIRO });
      s.ok('idee: approvata, esce sul sito "In valutazione" con il titolo scritto come testo (niente grassetto)', await li.count() === 1 && /In valutazione/i.test(await li.textContent()) && await li.locator('h3 b').count() === 0 && /<b>Corsi<\/b>/.test(await li.locator('h3').innerText()));
      await li.locator('.wc-voti-btn').focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(800);
      s.ok('idee: il voto (da tastiera) porta il conteggio a 1 e segna il pulsante', (await li.locator('.wc-voti-n').innerText()) === '1' && await li.locator('.wc-voti-btn.wc-votato').count() === 1);
      const c2 = await br.newContext({ viewport: { width: 1280, height: 860 } }); const q = await c2.newPage();
      await q.goto(`${B}/c-idee/`, { waitUntil: 'networkidle' });
      await q.locator('.wc-idea', { hasText: GIRO }).locator('.wc-voti-btn').click(); await q.waitForTimeout(800);
      s.ok('idee: dallo stesso browser senza memoria il voto non conta di nuovo', json('idee').find(x => x.id === mia.id).voti == 1);
      await c2.close();
      await adm.goto(`${B}/admin/coinvolgere.php`, { waitUntil: 'networkidle' });
      const r2 = adm.locator('tr', { hasText: 'serali per principianti ' + GIRO });
      await r2.locator('select[name=stato]').selectOption('fatto');
      await r2.locator('textarea[name=risposta]').fill('Fatto: il martedì alle 19.');
      await Promise.all([adm.waitForNavigation(), r2.locator('button', { hasText: 'Salva' }).click()]);
      await p.reload({ waitUntil: 'networkidle' });
      const li2 = p.locator('.wc-idea', { hasText: GIRO });
      s.ok('idee: "Fatto" con la risposta sul sito, e non si vota più', /Fatto/.test(await li2.innerText()) && /il martedì alle 19/.test(await li2.innerText()) && await li2.locator('form').count() === 0);
      await p.context().close();
    }

    // 8. Storie: tutto schermo, frecce, Esc, avanzamento da solo, pressione lunga, meno movimento, senza JavaScript.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/c-storie/`, { waitUntil: 'networkidle' });
      s.ok('storie: con lo script la galleria si nasconde e restano i cerchi', !(await p.locator('.wc-st-galleria').isVisible()) && await p.locator('.wc-st-cerchio').count() === 3);
      await p.locator('.wc-st-cerchio').first().focus(); await p.keyboard.press('Enter'); await p.waitForTimeout(400);
      const v = p.locator('.wc-st-viewer');
      const ok1 = await v.isVisible() && await v.getAttribute('role') === 'dialog' && /Il nuovo menu/.test(await v.innerText()) && await p.evaluate(() => !!document.activeElement.closest('.wc-st-viewer'));
      await p.keyboard.press('ArrowRight'); await p.waitForTimeout(400);
      const due = /pasta fresca/.test(await v.innerText());
      const vid = await v.locator('video').evaluate(e => !e.paused || e.readyState >= 0).catch(() => false);
      await p.keyboard.press('ArrowLeft'); await p.waitForTimeout(300);
      s.ok('storie: si aprono da tastiera a tutto schermo (finestra, fuoco dentro), le frecce vanno avanti e indietro, la seconda è un video', ok1 && due && vid && /Il nuovo menu/.test(await v.innerText()), [ok1, due, vid]);
      await p.waitForTimeout(4600);
      s.ok('storie: la foto avanza da sola alla fine del tempo (4 secondi) con la barra piena', /pasta fresca/.test(await v.innerText()) && await v.locator('.wc-st-barre i').first().evaluate(e => e.style.width) === '100%');
      await p.keyboard.press('ArrowRight'); await p.waitForTimeout(300);
      const box = await v.locator('.wc-st-storia').boundingBox();
      await p.mouse.move(box.x + box.width / 2, box.y + box.height / 2); await p.mouse.down(); await p.waitForTimeout(5000);
      const ferma = /musica dal vivo/.test(await v.innerText()) && await v.locator('.wc-st-ferma').getAttribute('aria-pressed') === 'true';
      await p.mouse.up();
      s.ok('storie: tenendo premuto la storia si ferma (5 secondi su una storia da 4)', ferma);
      await p.keyboard.press('Escape'); await p.waitForTimeout(300);
      s.ok('storie: Esc chiude, il fuoco torna al cerchio, i cerchi visti cambiano colore', !(await v.count()) && await p.evaluate(() => document.activeElement.classList.contains('wc-st-cerchio')) && await p.locator('.wc-st-visto').count() >= 2);
      await p.context().close();
      const ctx = await br.newContext({ viewport: { width: 390, height: 800 }, reducedMotion: 'reduce' }); const q = await ctx.newPage();
      q.on('pageerror', e => err.push(e.message.slice(0, 200)));
      await q.goto(`${B}/c-storie/`, { waitUntil: 'networkidle' });
      await q.locator('.wc-st-cerchio').first().click(); await q.waitForTimeout(5200);
      s.ok('storie al telefono con "meno movimento": la storia non avanza da sola, si va avanti toccando a destra', /Il nuovo menu/.test(await q.locator('.wc-st-viewer').innerText()) && await largo(q) <= 1);
      const bb = await q.locator('.wc-st-viewer .wc-st-storia').boundingBox();
      await q.mouse.click(bb.x + bb.width - 30, bb.y + bb.height / 2); await q.waitForTimeout(300);
      s.ok('storie: il tocco sulla destra passa alla storia dopo', /pasta fresca/.test(await q.locator('.wc-st-viewer').innerText()));
      await ctx.close();
      const c3 = await br.newContext({ viewport: { width: 1280, height: 860 }, javaScriptEnabled: false }); const r = await c3.newPage();
      await r.goto(`${B}/c-storie/`, { waitUntil: 'networkidle' });
      s.ok('storie senza JavaScript: una galleria con le tre storie, i cerchi portano alla storia', await r.locator('.wc-st-galleria .wc-st-storia').count() === 3 && await r.locator('.wc-st-galleria').isVisible() && /#wc-st-/.test(await r.locator('.wc-st-cerchio').first().getAttribute('href')));
      await c3.close();
    }

    // 9. Video con capitoli: capitoli cliccabili, capitolo attuale, pulsanti a tempo, sottotitoli, dati per Google, esterno al clic.
    {
      const p = await pagina(br, err);
      const terzi = [];
      p.on('request', r => { if (/youtube|vimeo|ytimg/.test(r.url())) terzi.push(r.url()); });
      // php -S non risponde a pezzi (Range) e Chromium non salta in un video senza Accept-Ranges anche se l'ha tutto: il video di
      // prova lo serve la prova a pezzi, come Apache o Nginx.
      let corpo = null;
      await p.route(/\/uploads\/wc-prova\/pasta\.webm/, async route => {
        if (!corpo) corpo = await (await route.fetch({ headers: {} })).body();
        const m = /bytes=(\d+)-(\d*)/.exec(route.request().headers()['range'] || '');
        if (!m) return route.fulfill({ status: 200, body: corpo, headers: { 'Content-Type': 'video/webm', 'Accept-Ranges': 'bytes', 'Content-Length': String(corpo.length) } });
        const da = +m[1], a = m[2] ? Math.min(+m[2], corpo.length - 1) : corpo.length - 1;
        return route.fulfill({ status: 206, body: corpo.subarray(da, a + 1), headers: { 'Content-Type': 'video/webm', 'Accept-Ranges': 'bytes', 'Content-Range': `bytes ${da}-${a}/${corpo.length}`, 'Content-Length': String(a - da + 1) } });
      });
      await p.goto(`${B}/c-video/`, { waitUntil: 'networkidle' });
      const box = p.locator('.wc-vc').first();
      const video = box.locator('video');
      await video.evaluate(v => new Promise(r => { v.preload = 'auto'; const fatto = () => { try { if (v.duration && v.seekable.length && v.seekable.end(0) > 8) return r(); } catch (e) {} setTimeout(fatto, 200); }; v.load(); fatto(); setTimeout(r, 15000); }));
      await box.locator('.wc-vc-capitoli button').nth(1).click(); await p.waitForTimeout(600);
      const t = await video.evaluate(v => v.currentTime);
      s.ok('video: il capitolo "L\'impasto" porta il video a 0:04 e diventa il capitolo attuale', t >= 3.9 && t < 6 && await box.locator('.wc-vc-capitoli button').nth(1).getAttribute('aria-current') === 'true', t);
      await video.evaluate(v => { v.pause(); v.currentTime = 3; }); await p.waitForTimeout(500);
      const btnSi = await box.locator('.wc-vc-sopra a').isVisible();
      await video.evaluate(v => { v.currentTime = 9; }); await p.waitForTimeout(500);
      const btnNo = !(await box.locator('.wc-vc-sopra a').isVisible());
      s.ok('video: il pulsante a tempo compare fra 0:02 e 0:07 sopra il video e poi sparisce', btnSi && btnNo);
      const cue = await video.evaluate(v => { const tt = v.textTracks[0]; if (!tt) return -1; tt.mode = 'showing'; return new Promise(r => setTimeout(() => r(tt.cues ? tt.cues.length : -2), 600)); });
      s.ok('video: i sottotitoli WebVTT diventano una traccia del video (3 righe) e la trascrizione è nella pagina', cue === 3 && /Poi le uova/.test(await box.locator('.wc-vc-trascr').textContent()), cue);
      const ld = await p.evaluate(() => [...document.querySelectorAll('script[type="application/ld+json"]')].map(s => s.textContent).join(' '));
      s.ok('video: i dati per Google hanno un VideoObject con tre Clip, nel grafo della pagina', (ld.match(/"@type":"VideoObject"/g) || []).length === 1 && (ld.match(/"@type":"Clip"/g) || []).length === 3);
      const est = p.locator('.wc-vc').nth(1);
      s.ok('video esterno: prima del clic nessuna richiesta a YouTube o Vimeo', terzi.length === 0 && await est.locator('iframe').count() === 0, terzi);
      await est.locator('.wc-vc-capitoli button').nth(1).click().catch(() => {});
      await est.locator('.wc-vc-play').click().catch(() => {});
      await p.waitForTimeout(300);
      const src = await est.locator('iframe').getAttribute('src').catch(() => '');
      s.ok('video esterno: al clic l\'iframe di youtube-nocookie (senza cookie di terzi)', /^https:\/\/www\.youtube-nocookie\.com\/embed\//.test(src || ''), src);
      await p.context().close();
    }

    // 10. Raccolta link: pagina senza header e footer, i clic contati in modo anonimo.
    {
      const p = await pagina(br, err, 390, 800);
      await p.goto(`${B}/c-link/`, { waitUntil: 'networkidle' });
      s.ok('raccolta link: pagina della bio senza header né footer, un h1, i pulsanti grandi (almeno 44 px)', await p.locator('header, footer').count() === 0 && await p.locator('h1').count() === 1 && (await p.locator('.wc-rl-btn').first().boundingBox()).height >= 44 && await largo(p) <= 1);
      await p.locator('.wc-rl-btn').first().click(); await p.waitForTimeout(1200);
      await p.goto(`${B}/c-link/`, { waitUntil: 'networkidle' });
      await p.locator('.wc-rl-btn').nth(1).click(); await p.waitForTimeout(1200);
      const c = json('clic').find(x => x.nome === 'Bottega Rossi');
      s.ok('raccolta link: i clic contati per pulsante (1 e 1)', c && c.clic[0] === 1 && c.clic[1] === 1, c);
      await adm.goto(`${B}/admin/coinvolgere.php?scheda=link`, { waitUntil: 'networkidle' });
      s.ok('pannello: la scheda Raccolta link mostra i clic', /Prenota un tavolo/.test(await adm.locator('.admin-main').innerText()) && /1 clic/.test(await adm.locator('.admin-main').innerText()));
      await p.context().close();
    }

    // 11. Obiettivo: numero a mano, iscritti a una lista, invii di un form; festa solo senza "meno movimento".
    {
      cli('iscritti', '5');
      const p = await pagina(br, err);
      await p.goto(`${B}/c-obiettivo/`, { waitUntil: 'networkidle' });
      const o = p.locator('.wc-ob');
      s.ok('obiettivo a mano: "Mancano 380 iscritti", barra al 24% con aria-valuenow 120', /Mancano 380 iscritti/.test(await o.nth(0).innerText()) && await o.nth(0).locator('[role=progressbar]').getAttribute('aria-valuenow') === '120' && /24%/.test(await o.nth(0).innerText()));
      s.ok('obiettivo dalla lista della newsletter (5 iscritti su 5): raggiunto, con la frase di festa', /Ce l'abbiamo fatta: 5 iscritti/.test(await o.nth(1).innerText()) && await o.nth(1).evaluate(e => e.classList.contains('wc-ob-fatto')));
      s.ok('obiettivo dagli invii del form (l\'invio del modulo a passi): 1 su 1', /[1-9] su 1 richieste/.test(await o.nth(2).innerText()));
      await o.nth(1).scrollIntoViewIfNeeded(); await p.waitForTimeout(600);
      s.ok('obiettivo: i coriandoli quando si vede', await o.nth(1).locator('.wc-ob-festa').count() === 1);
      await p.context().close();
      const ctx = await br.newContext({ viewport: { width: 1280, height: 860 }, reducedMotion: 'reduce' }); const q = await ctx.newPage();
      await q.goto(`${B}/c-obiettivo/`, { waitUntil: 'networkidle' });
      await q.locator('.wc-ob').nth(1).scrollIntoViewIfNeeded(); await q.waitForTimeout(600);
      s.ok('obiettivo: con "meno movimento" niente coriandoli', await q.locator('.wc-ob-festa').count() === 0);
      await ctx.close();
    }

    // 12. Tema chiaro e scuro (anteprima da amministratore): contrasto almeno 4,5 sui testi dei widget.
    {
      const ctx = await br.newContext({ viewport: { width: 1280, height: 860 }, storageState: sessione }); const p = await ctx.newPage();
      const male = [];
      for (const tema of ['aria', 'cosmo']) {
        for (const [slug, sels] of [['c-sondaggio', ['.wc-sond .wc-titolo', '.wc-ris-testo', '.wc-sond .wc-nota']], ['c-idee', ['.wc-idee-box .wc-titolo', '.wc-idee-box .wc-intro', '.wc-idea-nuova summary']], ['c-obiettivo', ['.wc-ob .wc-ob-frase', '.wc-ob .wc-ob-numeri']], ['c-link', ['.wc-rl .wc-titolo', '.wc-rl-btn', '.wc-rl-ev']], ['c-barra', ['.wc-bm-su span', '.wc-barra .wc-btn']], ['c-video', ['.wc-vc-capitoli button', '.wc-vc-trascr summary']], ['c-menu', ['.wc-mm-lista > li > a']]]) {
          await p.goto(`${B}/${slug}/?preview=1&tema=${tema}`, { waitUntil: 'networkidle' });
          for (const sel of sels) { if (!(await p.locator(sel).count())) { male.push([tema, slug, sel, 'manca']); continue; } const c = await contrasto(p, sel); if (c < 4.5) male.push([tema, slug, sel, c]); }
        }
      }
      s.ok('temi chiaro (Aria) e scuro (Cosmo): contrasto almeno 4,5 su titoli, testi, pulsanti dei widget', male.length === 0, male);
      await ctx.close();
    }

    // 13. Editor: il widget dalla tavolozza (gruppo Coinvolgere), l'esempio nella tela, il titolo cambiato, pubblicato.
    {
      const ctx = await br.newContext({ viewport: { width: 1440, height: 950 }, storageState: sessione }); const p = await ctx.newPage();
      p.on('pageerror', e => err.push(e.message.slice(0, 200)));
      require('./conferme-pannello').on(p, d => d.accept());
      await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['c-editor']}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1300);
      if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
      const tela = p.frameLocator('#ed-iframe');
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      const nomi = ['barra_alto', 'menu_grande', 'pannello_laterale', 'modulo_passi', 'sondaggio', 'idee_votate', 'storie', 'video_capitoli', 'raccolta_link', 'obiettivo'];
      const nelGruppo = await p.evaluate((nomi) => nomi.filter(n => { const v = document.querySelector(`.ed-widget-voce[data-tipo="${n}"]`); return v && /Coinvolgere/.test(v.closest('.ed-gruppo-widget').querySelector('h4').textContent); }).length, nomi);
      s.ok('editor: i dieci widget sono nella tavolozza, nel gruppo Coinvolgere', nelGruppo === 10, nelGruppo);
      await p.fill('#ed-cerca-widget', 'sondaggio'); await p.waitForTimeout(200);
      await p.locator('.ed-widget-voce[data-tipo="sondaggio"]').click(); await p.waitForTimeout(1200);
      s.ok('editor: con un clic il sondaggio entra con l\'esempio (domanda, tre risposte, voti d\'esempio nella tela)', await tela.locator('.wc-sond .wc-scelta').count() === 3 && /d'esempio/.test(await tela.locator('.wc-sond').innerText()));
      await p.locator('#ed-controlli .ed-controllo', { hasText: 'Domanda' }).first().locator('input').fill('Che giorno preferisci per la cena a tema?');
      await p.waitForTimeout(1200);
      s.ok('editor: la domanda cambiata si vede nella tela', /Che giorno preferisci/.test(await tela.locator('.wc-sond .wc-titolo').innerText()));
      for (const n of ['obiettivo', 'storie', 'raccolta_link']) { await p.click('.ed-schede-pannello button[data-pannello=widget]'); await p.fill('#ed-cerca-widget', ''); await p.locator(`.ed-widget-voce[data-tipo="${n}"]`).click(); await p.waitForTimeout(900); }
      s.ok('editor: Obiettivo, Storie e Raccolta link entrano con l\'esempio', await tela.locator('.wc-ob [role=progressbar]').count() === 1 && await tela.locator('.wc-st-cerchio').count() === 3 && await tela.locator('.wc-rl-btn').count() === 3);
      const esito = await require('./pubblica-editor.js')(p); await p.waitForTimeout(1500);
      s.ok('editor: la pagina si pubblica', esito !== 'tempo', esito);
      const q = await pagina(br, err);
      await q.goto(`${B}/c-editor/`, { waitUntil: 'networkidle' });
      s.ok('sito: la pagina pubblicata ha il sondaggio con la domanda nuova e gli altri widget, senza "d\'esempio"', /Che giorno preferisci/.test(await q.locator('.wc-sond').innerText()) && !/d'esempio/.test(await q.locator('main').innerText()) && await q.locator('.wc-rl').count() === 1);
      await q.context().close();
      await ctx.close();
    }

    // 14. Pannello: il CSV del sondaggio; il redattore non entra in Sondaggi e idee.
    {
      await adm.goto(`${B}/admin/coinvolgere.php?scheda=sondaggi`, { waitUntil: 'networkidle' });
      const [dl] = await Promise.all([adm.waitForEvent('download'), adm.locator('a', { hasText: 'Scarica il CSV' }).first().click()]);
      const csv = fs.readFileSync(await dl.path(), 'utf8');
      s.ok('pannello Sondaggi: il CSV con domanda, risposte, voti e percentuali', /Risposta";"Voti";"Percentuale/.test(csv) && /Totale/.test(csv), csv.slice(0, 160));
      const RED = 'wc_prova_red', REDPW = 'Red-Coinvolgere-Prova-2026';
      await adm.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
      if (!(await adm.content()).includes(RED)) {
        const t = await adm.locator('meta[name=pn-csrf]').getAttribute('content').catch(() => '') || await adm.locator('input[name=_csrf]').first().inputValue();
        await adm.evaluate(async ([t, RED, REDPW]) => { await fetch('utenti.php', { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ _csrf: t, username: RED, email: RED + '@esempio.it', display_name: 'Redattore coinvolgere', role: 'editor', password: REDPW, password2: REDPW }).toString() }); }, [t, RED, REDPW]);
      }
      const r = await pagina(br, err);
      await entraPannello(r, B, RED, REDPW);
      const res = await r.goto(`${B}/admin/coinvolgere.php`, { waitUntil: 'networkidle' });
      s.ok('redattore: Sondaggi e idee non si apre e non è nel menu', (res.status() === 403 || !/coinvolgere\.php/.test(r.url())) && !(await r.locator('nav a[href="coinvolgere.php"]').count()), [res.status(), r.url()]);
      await r.context().close();
    }

    await adm.context().close();
    const nuovi = logOra().slice(logPrima);
    s.ok('nessun errore fatale nel log del sito', !MALI.test(nuovi), (nuovi.match(MALI) ? nuovi.slice(Math.max(0, nuovi.search(MALI) - 200), nuovi.search(MALI) + 300) : ''));
  } catch (e) {
    s.ok('la prova arriva in fondo senza eccezioni', false, e.stack || e.message);
  } finally {
    await br.close();
  }
  s.fine(err);
})();
