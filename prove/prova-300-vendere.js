// I widget per vendere (3.0.0), come un visitatore e come l'amministratore: Preventivo veloce, Prezzi mensili e annuali,
// Configuratore (a mano e dalla Vetrina), Calcolatore, Trova il servizio giusto, Buono regalo (con la pagina Buoni regalo del
// pannello), Spesso scelti insieme, Scarica in cambio dell'email, Pulsante di pagamento.
// Per ogni widget: la pagina si apre (200), il widget c'è, niente errori JavaScript, niente scorrimento di lato a 1280 e a
// 390 px; gli invii veri passano dal server di posta finto (prove/smtp-finto.py): l'invio finisce in Invii dei form con il
// totale RIFATTO dal server uguale a quello che vede il visitatore, l'avviso arriva all'indirizzo degli avvisi. Il preventivo
// si compila tutto da tastiera. Il calcolatore dà nel browser lo stesso risultato del motore PHP. Il buono fa tutto il giro:
// richiesta, "Segna pagato e genera" nel pannello, email con il link, pagina da stampare con il messaggio in testo, uso in due
// volte, terzo uso rifiutato. Scarica: doppia conferma e file riservato dopo il clic. Il pulsante di pagamento: link e form con
// i campi giusti e il target (senza inviare a PayPal: la rete non c'è). Tema chiaro e scuro (anteprima ?preview=1&tema=).
// Editor: il widget entra dalla tavolozza, la tela lo mostra con l'esempio, pubblicato esce sul sito; il pagamento senza conto
// mostra l'avviso solo nella tela. Redattore: non può cambiare dove vanno i soldi.
//
// uso: node prove/prova-300-vendere.js <base> <cartella del CMS> <porta smtp> [utente] [password]
//   base: http://127.0.0.1:9820 oppure http://127.0.0.1:9821/test (cartella). Il sito di prova va col kit Attività.
//   La prova prepara da sé le pagine (prove/vendere300-cli.php: vetrina, file, pagine), accende il server di posta finto sulla
//   porta data e lo mette nelle Impostazioni del sito. Lascia sul sito un redattore "vv_prova_red".
const fs = require('fs'), os = require('os'), path = require('path');
const { spawn, execFileSync } = require('child_process');
const { chromium } = require('playwright');
const { conta, pagina, entraPannello, postaFinta, posta, aspettaEmail, linkDa, largo } = require('./addon-a-comune');

const [B, DIR, SMTP, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !DIR || !SMTP) { console.error('uso: node prove/prova-300-vendere.js <base> <cartella del CMS> <porta smtp> [utente] [password]'); process.exit(2); }
const CARTELLA = new URL(B).pathname.replace(/\/$/, '');
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'vendere300-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const json = (...a) => JSON.parse(cli(...a));
const LOG = path.join(DIR, 'logs', 'php-errori.log');
const logOra = () => (fs.existsSync(LOG) ? fs.readFileSync(LOG, 'utf8') : '');
const MALI = /Fatal error|Eccezione non gestita|undefined function|Uncaught/i;
const AVVISI = 'avvisi-vendere@esempio.it';
/** "Sono una persona": spunta e aspetta il segno verde (la sfida si risolve nel browser). */
async function verifica(p, f) {
  await f.locator('.captcha input[type=checkbox]').check();
  for (let i = 0; i < 75; i++) { if (await f.evaluate(x => (x.closest('form') || x).classList.contains('verificato'))) return; await p.waitForTimeout(200); }
  throw new Error('captcha non verificato: ' + await f.locator('.captcha-stato').innerText().catch(() => '?'));
}
const numero = (t) => { const m = String(t).replace(/\./g, '').replace(',', '.').match(/-?\d+(\.\d+)?/); return m ? parseFloat(m[0]) : NaN; };

(async () => {
  const s = conta(); const err = [];
  const POSTA = fs.mkdtempSync(path.join(os.tmpdir(), 'posta-vendere-'));
  const smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), String(SMTP), POSTA], { stdio: 'ignore' });
  await new Promise(r => setTimeout(r, 800));
  const logPrima = logOra().length;
  const br = await chromium.launch();
  try {
    // 0. Preparazione: Vetrina con tre prodotti, file riservato, pagine di prova, posta finta, limiti azzerati.
    const prodotti = json('vetrina');
    cli('file');
    cli('statistiche', '1');
    const pag = json('pagine');
    cli('pulisci');
    s.ok('preparazione: Vetrina con tre prodotti e le pagine di prova', prodotti.length === 3 && pag['v-tutti'] > 0 && pag['v-paypal'] > 0, pag);
    const adm = await pagina(br, err);
    await entraPannello(adm, B, UTENTE, PASSWORD);
    await postaFinta(adm, B, SMTP, AVVISI);
    const sessione = await adm.context().storageState();

    // S. Con SCHERMATE=<cartella> le schermate del manuale d'uso (JPEG, qualità 55, larghe 1280), prima delle prove, su un sito col
    // kit Attività appena installato. I pallini numerati sono i passi del manuale (docs-sviluppo/3.0.0/vendere/uso.md).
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
          Object.assign(b.style, { position: 'absolute', left: Math.max(2, (v.destra ? r.right : r.left) + scrollX - 16) + 'px', top: Math.max(2, r.top + scrollY - 16) + 'px', width: '26px', height: '26px', borderRadius: '50%', background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', zIndex: 99999, pointerEvents: 'none', boxShadow: '0 1px 4px rgba(0,0,0,.35)' });
          document.body.appendChild(b);
        }
      }, voci);
      const foto = async (p, nome, sel, voci = [], margine = 28) => {
        await p.evaluate(() => document.fonts && document.fonts.ready);
        await p.locator(sel).first().scrollIntoViewIfNeeded(); await p.waitForTimeout(300);
        if (voci.length) await segna(p, voci);
        const r = await p.locator(sel).first().evaluate(e => { const q = e.getBoundingClientRect(); return { y: q.top + scrollY, h: q.height }; });
        await p.evaluate(() => window.scrollTo(0, 0)); await p.waitForTimeout(150); // la testata fissa resta in cima, non sopra al widget
        const y = Math.max(0, r.y - margine);
        await p.screenshot({ path: path.join(OUT, '300-vendere-' + nome + '.jpg'), type: 'jpeg', quality: 55, fullPage: true, clip: { x: 0, y, width: 1280, height: Math.min(1600, r.h + margine * 2) } });
      };
      const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 }); const p = await ctx.newPage();
      await p.goto(`${B}/v-preventivo/`, { waitUntil: 'networkidle' });
      await p.locator('input[name="r[0]"]').nth(1).check();
      await foto(p, 'preventivo', '.wv-preventivo', [{ sel: '.wv-preventivo .wv-passo:not([hidden]) .wv-scelte', n: 1 }, { sel: '.wv-preventivo .wv-totale', n: 2 }, { sel: '.wv-preventivo [data-wv-avanti]', n: 3 }]);
      await p.goto(`${B}/v-prezzi/`, { waitUntil: 'networkidle' });
      await foto(p, 'prezzi', '.wv-prezzi', [{ sel: '.wv-periodo', n: 1 }]);
      await p.goto(`${B}/v-config/`, { waitUntil: 'networkidle' });
      await p.locator('.wv-cf-gruppo').nth(0).locator('input').nth(1).check(); await p.locator('.wv-cf-gruppo').nth(2).locator('input').nth(1).check();
      await foto(p, 'configuratore', '.wv-config', [{ sel: '.wv-config .wv-cf-gruppo', n: 1 }, { sel: '.wv-config .wv-totale', n: 2 }, { sel: '.wv-config .wv-cf-chiedi summary', n: 3 }]);
      await p.goto(`${B}/v-calc/`, { waitUntil: 'networkidle' });
      await foto(p, 'calcolatore', '.wv-calc', [{ sel: '.wv-calc .wv-campo', n: 1 }, { sel: '.wv-calc .wv-calc-risultato', n: 2 }]);
      await p.goto(`${B}/v-trova/`, { waitUntil: 'networkidle' });
      await foto(p, 'trova', '.wv-trova', [{ sel: '.wv-trova .wv-avanzamento', n: 1 }, { sel: '.wv-trova .wv-passo:not([hidden]) .wv-scelte', n: 2 }]);
      await p.goto(`${B}/v-buono/`, { waitUntil: 'networkidle' });
      const fb = p.locator('form[data-wv-buono]');
      await fb.locator('input[name=importo][value="80"]').check(); await fb.locator('input[name=destinatario]').fill('Lucia'); await fb.locator('input[name=nome]').fill('Paolo');
      await fb.locator('textarea[name=messaggio]').fill('Buon compleanno! Una cena per due, quando vuoi tu.');
      await foto(p, 'buono', '.wv-buono', [{ sel: '.wv-buono .wv-scelte', n: 1 }, { sel: '.wv-buono textarea[name=messaggio]', n: 2 }, { sel: '.wv-buono .wv-br-carta', n: 3 }]);
      await fb.locator('input[name=email]').fill('paolo.regalo@esempio.it'); await fb.locator('input[name=privacy]').check(); await verifica(p, fb);
      await Promise.all([p.waitForNavigation(), fb.locator('button[type=submit]').click()]);
      await p.goto(`${B}/v-insieme/`, { waitUntil: 'networkidle' });
      await foto(p, 'insieme', '.wv-insieme', [{ sel: '.wv-insieme .wv-ins-elenco', n: 1 }, { sel: '.wv-insieme button[type=submit]', n: 2 }]);
      await p.goto(`${B}/v-scarica/`, { waitUntil: 'networkidle' });
      await foto(p, 'scarica', '.wv-scarica, .wv-sc', []);
      await p.goto(`${B}/v-paypal/`, { waitUntil: 'networkidle' });
      await foto(p, 'pagamento', '.ed-pagina', [{ sel: '.wv-paypal a.wv-pp-btn', n: 1 }, { sel: 'form.wv-pp-form input[name=amount]', n: 2 }]);
      await ctx.close();
      // Pannello: Buoni regalo con la richiesta, la pagina da stampare, l'editor.
      const a = await br.newContext({ viewport: { width: 1280, height: 900 }, storageState: sessione }); const q = await a.newPage();
      require('./conferme-pannello').on(q, d => d.accept());
      await q.goto(B + '/admin/vendere-buoni.php', { waitUntil: 'networkidle' });
      await foto(q, 'buoni-pannello', '.admin-main', [{ sel: '#vb-usa', n: 4 }, { sel: '.vb-schede', n: 1 }, { sel: 'td .vb-azioni button.btn-primary', n: 2 }], 0);
      const b0 = json('buoni').pop();
      const g = json('genera', b0.id);
      await q.goto(g.url, { waitUntil: 'networkidle' });
      await foto(q, 'buono-stampa', '.wv-stampa', [{ sel: '.wv-stampa [data-wv-stampa]', n: 3 }]);
      await q.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['v-editor']}`, { waitUntil: 'networkidle' }); await q.waitForTimeout(1300);
      if (await q.locator('#ed-chiudi-revisioni').isVisible()) await q.click('#ed-chiudi-revisioni');
      await q.click('.ed-schede-pannello button[data-pannello=widget]');
      await q.fill('#ed-cerca-widget', 'prev'); await q.waitForTimeout(400);
      await segna(q, [{ sel: '#ed-cerca-widget', n: 1 }, { sel: '.ed-widget-voce[data-tipo="preventivo_veloce"]', n: 2 }]);
      await q.screenshot({ path: path.join(OUT, '300-vendere-editor.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 860 } });
      await q.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['v-paypal']}`, { waitUntil: 'networkidle' }); await q.waitForTimeout(1300);
      if (await q.locator('#ed-chiudi-revisioni').isVisible()) await q.click('#ed-chiudi-revisioni');
      await q.frameLocator('#ed-iframe').locator('.ed-w-paga_paypal').nth(1).click(); await q.waitForTimeout(900);
      await q.click('.ed-schede-pannello button[data-pannello=modifica]'); await q.waitForTimeout(500);
      await q.locator('#ed-controlli summary', { hasText: 'Pulsante' }).first().click().catch(() => {});
      await q.locator('#ed-controlli summary', { hasText: 'Pagamento' }).first().click(); await q.waitForTimeout(400);
      const sv = async (testo) => { const c = q.locator('#ed-controlli .ed-controllo:visible', { hasText: testo }).first(); return (await c.count()) ? c : null; };
      const segni = [];
      for (const [testo, n] of [['Come si paga', 1], ['Il tuo conto PayPal', 2], ['Importo', 3], ['Pagina dopo il pagamento', 4]]) { const c = await sv(testo); if (c) { await c.evaluate((e, n) => e.setAttribute('data-mu', n), n); segni.push({ sel: `#ed-controlli .ed-controllo[data-mu="${n}"]`, n, destra: true }); } }
      await q.locator('#ed-controlli').evaluate(e => { e.scrollTop = 0; });
      if (segni.length) await segna(q, segni);
      await q.screenshot({ path: path.join(OUT, '300-vendere-editor-pagamento.jpg'), type: 'jpeg', quality: 55, clip: { x: 0, y: 0, width: 1280, height: 860 } });
      await a.close();
      s.ok('schermate del manuale scritte', fs.readdirSync(OUT).filter(f => f.startsWith('300-vendere-')).length >= 13, fs.readdirSync(OUT).filter(f => f.startsWith('300-vendere-')));
    }

    // 1. Ogni pagina: 200, il widget c'è, niente scorrimento di lato a 1280 e 390.
    const tipi = { 'v-preventivo': 'preventivo_veloce', 'v-prezzi': 'prezzi_periodo', 'v-config': 'configuratore', 'v-calc': 'calcolatore', 'v-calc-esempi': 'calcolatore', 'v-trova': 'trova_servizio', 'v-buono': 'buono_regalo', 'v-insieme': 'scelti_insieme', 'v-config-vetrina': 'configuratore', 'v-scarica': 'scarica_email', 'v-paypal': 'paga_paypal' };
    for (const [w, h] of [[1280, 900], [390, 844]]) {
      const p = await pagina(br, err, w, h);
      const ko = [];
      for (const [slug, tipo] of Object.entries(tipi)) {
        const r = await p.goto(`${B}/${slug}/`, { waitUntil: 'networkidle' });
        const n = await p.locator(`.ed-w-${tipo} .wv`).count();
        const l = await largo(p);
        if (r.status() !== 200 || n < 1 || l > 1) ko.push({ slug, st: r.status(), n, l });
      }
      s.ok(`a ${w} px tutte le pagine si aprono, hanno il widget e non scorrono di lato`, ko.length === 0, ko);
      const r = await p.goto(`${B}/v-tutti/`, { waitUntil: 'networkidle' });
      const css = await p.evaluate(() => [...document.querySelectorAll('link[rel=stylesheet]')].some(l => /vendere\.css/.test(l.href)) && [...document.scripts].some(x => /vendere\.js/.test(x.src)));
      s.ok(`a ${w} px la pagina con tutti i widget: 200, foglio e script caricati, niente scorrimento di lato`, r.status() === 200 && css && await largo(p) <= 1, await largo(p));
      await p.context().close();
    }

    // 2. Tema chiaro e scuro: titolo e pulsanti leggibili (contrasto almeno 4,5) e niente scorrimento di lato.
    const contrasto = (p, sel) => p.evaluate((sel) => {
      const el = document.querySelector(sel); if (!el) return null;
      const rgb = (s) => { const m = (s.match(/[\d.]+/g) || []).map(Number); return { r: m[0], g: m[1], b: m[2], a: m.length > 3 ? m[3] : 1 }; };
      const lum = (c) => { const f = (x) => { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }; return .2126 * f(c.r) + .7152 * f(c.g) + .0722 * f(c.b); };
      let e = el, bg = null;
      while (e) { const st = getComputedStyle(e); const c = rgb(st.backgroundColor); if (c.a > .9 && !/gradient/.test(st.backgroundImage)) { bg = c; break; } e = e.parentElement; }
      if (!bg) bg = rgb(getComputedStyle(document.body).backgroundColor);
      const [a, b] = [lum(rgb(getComputedStyle(el).color)), lum(bg)].sort((x, y) => y - x);
      return Math.round((a + .05) / (b + .05) * 100) / 100;
    }, sel);
    for (const tema of ['aria', 'cosmo']) for (const [w, h] of [[1280, 900], [390, 844]]) {
      const ctx = await br.newContext({ viewport: { width: w, height: h }, storageState: sessione }); const p = await ctx.newPage();
      p.on('pageerror', e => err.push(e.message.slice(0, 200)));
      await p.goto(`${B}/v-tutti/?preview=1&tema=${tema}`, { waitUntil: 'networkidle' });
      const c = { intro: await contrasto(p, '.wv-preventivo .wv-intro'), etichetta: await contrasto(p, '.wv-preventivo .wv-domanda'), pp: await contrasto(p, '.wv-pp-btn span'), periodo: await contrasto(p, '.wv-periodo button') };
      s.ok(`tema ${tema} a ${w} px: testi e pulsanti con contrasto almeno 4,5, niente scorrimento di lato`, Object.values(c).every(x => x === null || x >= 4.5) && c.intro !== null && await largo(p) <= 1, c);
      await ctx.close();
    }

    // 3. Preventivo veloce, tutto da tastiera, invio vero.
    {
      cli('pulisci');
      const p = await pagina(br, err);
      await p.goto(`${B}/v-preventivo/`, { waitUntil: 'networkidle' });
      const f = p.locator('form[data-wv-preventivo]');
      s.ok('preventivo: prima delle risposte il totale chiede di rispondere, si vede solo la prima domanda', /rispondi/i.test(await f.locator('[data-wv-totale]').innerText()) && await f.locator('.wv-passo:visible').count() === 1 && /Passo 1 di 5/.test(await f.locator('.wv-passo-n').innerText()));
      await f.locator('input[name="r[0]"]').first().focus();
      await p.keyboard.press('ArrowDown'); // Ufficio
      await p.keyboard.press('Enter');
      s.ok('preventivo: con la freccia si sceglie, con Invio si va avanti e il fuoco va sul campo dopo', await p.evaluate(() => document.activeElement && document.activeElement.name) === 'r[1]' && /Passo 2 di 5/.test(await f.locator('.wv-passo-n').innerText()));
      await p.keyboard.press('Enter');
      s.ok('preventivo: con il campo vuoto Invio non va avanti', /Passo 2 di 5/.test(await f.locator('.wv-passo-n').innerText()));
      await p.keyboard.type('50'); await p.keyboard.press('Enter');
      await p.keyboard.press('Tab'); await p.keyboard.press('Space'); // Pittura lavabile
      await p.keyboard.press('Enter');
      await p.keyboard.press('Space'); // Sì, spostiamo i mobili
      await p.keyboard.press('Enter');
      s.ok('preventivo: le quattro domande fatte da tastiera, si arriva al passo dei contatti', /Passo 5 di 5/.test(await f.locator('.wv-passo-n').innerText()) && await f.locator('[data-wv-invia]').isVisible());
      const totale = (await f.locator('[data-wv-totale]').innerText()).trim();
      // Ufficio x1,2 su (50 m2 x 6-8 = 300-400, + pittura 80, + mobili 100) = 576-696.
      s.ok('preventivo: il totale indicativo è giusto (ufficio, 50 m2, pittura, mobili)', /576/.test(totale) && /696/.test(totale), totale);
      await p.keyboard.type('Anna Bianchi'); await p.keyboard.press('Tab'); await p.keyboard.type('anna.bianchi@esempio.it');
      await f.locator('textarea[name=note]').fill('Preferisco il sabato.');
      await f.locator('input[name=privacy]').check();
      await verifica(p, f);
      const da = posta(POSTA).length;
      await Promise.all([p.waitForNavigation(), f.locator('[data-wv-invia]').click()]);
      const ok = p.locator('.wv-preventivo .wv-ok');
      s.ok('preventivo: dopo l\'invio il messaggio di fatto con lo stesso prezzo, il fuoco ci va sopra', await ok.isVisible() && (await ok.innerText()).includes('576') && await p.evaluate(() => document.activeElement && document.activeElement.classList.contains('wv-ok')), (await ok.innerText().catch(() => '')).slice(0, 160));
      const inv = json('invii', 'vendere-preventivi')[0] || {};
      const d = JSON.parse(inv.dati || '{}');
      s.ok('preventivo: l\'invio è in Invii dei form, con risposte e totale rifatti dal server uguali a quelli visti', inv.email === 'anna.bianchi@esempio.it' && /Ufficio/.test(d.Risposte || '') && /50 m/.test(d.Risposte || '') && !/\*/.test(d.Risposte || '') && /576/.test(d['Totale indicativo'] || '') && /696/.test(d['Totale indicativo'] || '') && d.Note === 'Preferisco il sabato.', d);
      const m = await aspettaEmail(POSTA, AVVISI, da);
      s.ok('preventivo: l\'avviso arriva all\'indirizzo degli avvisi, con il totale', !!m && /576/.test(m.html + m.testo), m && m.oggetto);
      await p.context().close();
    }

    // 4. Prezzi mensili e annuali: il pulsante cambia i prezzi e lo dice.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/v-prezzi/`, { waitUntil: 'networkidle' });
      const num = () => p.locator('.wv-prezzi .ew-prezzo-num').first().innerText();
      const prima = await num();
      const ann = p.locator('.wv-periodo button[data-periodo=annuale]');
      await ann.focus(); await p.keyboard.press('Enter');
      const dopo = await num();
      s.ok('prezzi: "Annuale" da tastiera cambia il prezzo e segna il pulsante premuto', prima !== dopo && await ann.getAttribute('aria-pressed') === 'true', [prima, dopo]);
      const ld = await p.evaluate(() => [...document.querySelectorAll('script[type="application/ld+json"]')].map(x => x.textContent).join(' '));
      s.ok('prezzi: i dati per Google hanno le offerte al mese e all\'anno', /"Offer"/.test(ld) && /MON/.test(ld) && /ANN/.test(ld));
      await p.context().close();
    }

    // 5. Configuratore a mano: il totale segue le scelte, l'invio ha il prezzo del server.
    {
      cli('pulisci');
      const p = await pagina(br, err);
      await p.goto(`${B}/v-config/`, { waitUntil: 'networkidle' });
      const f = p.locator('form[data-wv-config]');
      const ld = await p.evaluate(() => [...document.querySelectorAll('script[type="application/ld+json"]')].map(x => x.textContent).join(' '));
      s.ok('configuratore: i dati per Google hanno il prodotto con il prezzo da/a', /"Product"/.test(ld) && /AggregateOffer/.test(ld));
      const tot0 = await f.locator('[data-wv-totale]').innerText();
      await f.locator('.wv-cf-gruppo').nth(0).locator('input[type=radio]').nth(1).check();
      await f.locator('.wv-cf-gruppo').nth(1).locator('input[type=radio]').nth(2).check();
      const tot = (await f.locator('[data-wv-totale]').innerText()).trim();
      s.ok('configuratore: il totale cambia con le scelte, il riepilogo le elenca', tot !== tot0 && await f.locator('[data-wv-riepilogo] li').count() >= 2, [tot0, tot]);
      await f.locator('details.wv-cf-chiedi summary').click();
      await f.locator('input[name=nome]').fill('Marco Verdi'); await f.locator('input[name=email]').fill('marco.verdi@esempio.it');
      await f.locator('input[name=privacy]').check(); await verifica(p, f);
      await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]);
      const inv = json('invii', 'vendere-configurazioni')[0] || {};
      const d = JSON.parse(inv.dati || '{}');
      s.ok('configuratore: l\'invio ha la configurazione e lo stesso prezzo che vedeva il visitatore', await p.locator('.wv-config .wv-ok').isVisible() && numero(d.Prezzo) === numero(tot) && (d.Configurazione || '').split('\n').length >= 3, [d.Prezzo, tot]);
      await p.context().close();
    }

    // 6. Configuratore dalla Vetrina: la variante esaurita non si sceglie, "Aggiungi al carrello" va nel carrello.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/v-config-vetrina/`, { waitUntil: 'networkidle' });
      const f = p.locator('.wv-config form');
      const esaurita = await f.locator('input[type=radio]:disabled').count();
      s.ok('configuratore dalla Vetrina: le varianti del prodotto, quella senza scorta non si sceglie', await f.locator('input[name=variante]').count() >= 2 && esaurita >= 1, esaurita);
      await f.locator('input[name=variante][data-assoluto="30"]').check();
      const tot = await f.locator('[data-wv-totale]').innerText();
      await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]);
      const carrello = await p.locator('main').innerText();
      s.ok('configuratore dalla Vetrina: la variante scelta finisce nel carrello della Vetrina', /carrello/.test(p.url()) && /Grembiule/.test(carrello) && /30/.test(tot), [p.url(), tot]);
      await p.context().close();
    }

    // 7. Calcolatore: stesso risultato nel browser e nel motore PHP, frase con i numeri, senza invio.
    {
      const p = await pagina(br, err);
      const casi = [];
      for (const slug of ['v-calc', 'v-calc-esempi']) {
        await p.goto(`${B}/${slug}/`, { waitUntil: 'networkidle' });
        const n = await p.locator('form[data-wv-calc]').count();
        for (let i = 0; i < n; i++) {
          const f = p.locator('form[data-wv-calc]').nth(i);
          const d = JSON.parse(await f.getAttribute('data-wv-calc'));
          for (let giro = 0; giro < 3; giro++) {
            const val = await f.evaluate((form, giro) => {
              const v = {};
              form.querySelectorAll('[data-nome]').forEach((el, k) => {
                if (el.tagName === 'SELECT') el.selectedIndex = (giro + k) % el.options.length;
                else { const mn = parseFloat(el.min || '0'), mx = parseFloat(el.max || '100'), st = parseFloat(el.step || '1') || 1; el.value = String(Math.min(mx, mn + st * Math.round(((mx - mn) / st) * [0.15, 0.5, 0.85][giro] + k))); }
                el.dispatchEvent(new Event('input', { bubbles: true }));
                v[el.getAttribute('data-nome')] = parseFloat(String(el.value).replace(',', '.'));
              });
              return v;
            }, giro);
            casi.push({ formula: d.formula, val, dec: d.decimali, js: (await f.locator('[data-wv-risultato]').innerText()).trim(), frase: (await f.locator('[data-wv-frase]').innerText()).trim() });
          }
        }
      }
      const fj = path.join(os.tmpdir(), 'vv-formule-' + process.pid + '.json');
      fs.writeFileSync(fj, JSON.stringify(casi.map(c => [c.formula, c.val])));
      const php = json('formule', fj); fs.unlinkSync(fj);
      const diversi = casi.map((c, i) => ({ js: numero(c.js), php: php[i] === null ? NaN : Math.round(php[i] * Math.pow(10, c.dec)) / Math.pow(10, c.dec), f: c.formula.slice(0, 40) })).filter(x => !(Math.abs(x.js - x.php) < 0.011 * Math.max(1, Math.abs(x.php) / 100)));
      s.ok(`calcolatore: ${casi.length} calcoli su cinque calcolatori, il browser dà lo stesso risultato del motore PHP`, casi.length >= 15 && diversi.length === 0, diversi.slice(0, 3));
      s.ok('calcolatore: la frase ha il risultato dentro, niente segnaposto rimasti', casi.every(c => !/\{[a-z_]+\}/.test(c.frase) && c.frase.includes(c.js)), casi.find(c => /\{/.test(c.frase)));
      await p.goto(`${B}/v-calc/?w=x&c_prezzo=abc`, { waitUntil: 'networkidle' });
      s.ok('calcolatore: un valore storto nell\'indirizzo non rompe la pagina', await p.locator('form[data-wv-calc]').count() === 2);
      await p.context().close();
    }

    // 8. Trova il servizio giusto: tre domande con Avanti, il risultato giusto, il conteggio firmato.
    {
      cli('pulisci');
      const prima = json('trova').reduce((a, r) => a + (+r.volte || 0), 0);
      const p = await pagina(br, err);
      await p.goto(`${B}/v-trova/`, { waitUntil: 'networkidle' });
      const f = p.locator('.wv-trova form');
      s.ok('trova: si vede una domanda alla volta, il pulsante finale non c\'è ancora', await f.locator('.wv-passo:visible').count() === 1 && !(await f.locator('[data-wv-invia]').isVisible()));
      await f.locator('input[name="r[0]"][value="1"]').check(); await f.locator('[data-wv-avanti]').click();
      await f.locator('input[name="r[1]"][value="1"]').check(); await f.locator('[data-wv-avanti]').click();
      await f.locator('input[name="r[2]"][value="1"]').check();
      await f.locator('[data-wv-invia]').click();
      await p.waitForTimeout(700);
      const vis = p.locator('.wv-trova .wv-risultato:visible');
      s.ok('trova: un solo risultato, con il link, e il fuoco ci va sopra', await vis.count() === 1 && await vis.locator('a').count() >= 1 && await p.evaluate(() => document.activeElement && document.activeElement.classList.contains('wv-risultato')), await vis.innerText().catch(() => ''));
      const dopo = json('trova').reduce((a, r) => a + (+r.volte || 0), 0);
      s.ok('trova: il risultato è contato una volta nelle statistiche del widget', dopo === prima + 1, [prima, dopo]);
      await p.locator('.wv-trova [data-wv-rifai]:visible').click();
      s.ok('trova: "Rifai" torna alla prima domanda', await f.isVisible() && /Passo 1/.test(await f.locator('.wv-passo-n').innerText()));
      await p.context().close();
    }

    // 9. Buono regalo: richiesta, pannello, email, pagina da stampare, uso in due volte.
    let codice = '';
    {
      cli('pulisci');
      const p = await pagina(br, err);
      await p.goto(`${B}/v-buono/`, { waitUntil: 'networkidle' });
      const f = p.locator('form[data-wv-buono]');
      await f.locator('input[name=importo][value="50"]').check();
      await f.locator('input[name=destinatario]').fill('Lucia');
      await f.locator('textarea[name=messaggio]').fill('Buon compleanno! <b>ciao</b> <img src=x onerror=alert(1)>');
      s.ok('buono: la carta d\'anteprima segue importo, nome e messaggio (in testo)', /50/.test(await p.locator('[data-wv-br-importo]').innerText()) && await p.locator('[data-wv-br-a]').innerText() === 'Lucia' && await p.locator('.wv-br-msg img').count() === 0);
      await f.locator('input[name=nome]').fill('Paolo Neri'); await f.locator('input[name=email]').fill('paolo.neri@esempio.it');
      await f.locator('input[name=privacy]').check(); await verifica(p, f);
      const da = posta(POSTA).length;
      await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]);
      s.ok('buono: dopo la richiesta il messaggio di fatto', await p.locator('.wv-buono .wv-ok').isVisible());
      const b = json('buoni').pop() || {};
      s.ok('buono: la richiesta è nella tabella dei buoni, da pagare, senza codice, con 50 euro', b.stato === 'richiesto' && !b.codice && +b.importo_cent === 5000 && b.email === 'paolo.neri@esempio.it', b);
      s.ok('buono: l\'avviso arriva al negozio', !!(await aspettaEmail(POSTA, AVVISI, da)));
      // Pannello.
      await adm.goto(B + '/admin/vendere-buoni.php', { waitUntil: 'networkidle' });
      const riga = adm.locator('tr', { hasText: 'Paolo Neri' }).first();
      s.ok('pannello: la richiesta è fra "Da pagare", il messaggio in testo (niente tag veri)', await riga.isVisible() && /<b>ciao<\/b>/.test(await riga.innerText()) && await riga.locator('img').count() === 0);
      const da2 = posta(POSTA).length;
      await Promise.all([adm.waitForNavigation(), riga.locator('button', { hasText: 'Segna pagato e genera' }).click()]);
      const msg = await adm.locator('.flash').first().innerText().catch(() => '');
      codice = (msg.match(/BR-[A-Z0-9]{4}-[A-Z0-9]{4}/) || [''])[0];
      s.ok('pannello: "Segna pagato e genera" crea il codice e lo dice', codice !== '', msg);
      const m = await aspettaEmail(POSTA, 'paolo.neri@esempio.it', da2);
      const link = linkDa(m, '/api/vendere.php?buono=');
      s.ok('buono: l\'email con il link al buono arriva a chi lo ha comprato, nella cartella giusta', !!m && link.includes(codice) && link.startsWith(new URL(B).origin + CARTELLA + '/api/'), link);
      const q = await pagina(br, err);
      const r = await q.goto(link, { waitUntil: 'networkidle' });
      const testo = await q.locator('body').innerText();
      s.ok('buono: la pagina da stampare ha codice, importo, per chi, il messaggio in testo, noindex', r.status() === 200 && testo.includes(codice) && /50/.test(testo) && /Lucia/.test(testo) && /<b>ciao<\/b>/.test(testo) && await q.locator('img[src=x]').count() === 0 && /noindex/.test(r.headers()['x-robots-tag'] || ''), { st: r.status(), robots: r.headers()['x-robots-tag'], testo: testo.slice(0, 400) });
      s.ok('buono: la pagina da stampare non scorre di lato al telefono', await q.setViewportSize({ width: 390, height: 844 }).then(() => largo(q)) <= 1);
      const r2 = await q.goto(link.replace(/k=[^&]+/, 'k=000000000000000000000000'), { waitUntil: 'networkidle' });
      s.ok('buono: con la firma sbagliata la pagina è 404', r2.status() === 404);
      await q.context().close();
      // Uso in due volte.
      const usa = async (importo, tutto) => {
        await adm.goto(B + '/admin/vendere-buoni.php', { waitUntil: 'networkidle' });
        await adm.fill('#vb-codice', codice.toLowerCase().replace(/-/g, ' '));
        if (tutto) await adm.check('#vb-usa input[name=tutto]'); else await adm.fill('#vb-importo', importo);
        await Promise.all([adm.waitForNavigation(), adm.click('#vb-usa button[type=submit]')]);
        return adm.locator('.flash').first().innerText().catch(() => '');
      };
      let t = await usa('20');
      s.ok('pannello: "Usa il buono" scala 20 euro (codice scritto in minuscolo e con gli spazi), restano 30', /restano 30/.test(t), t);
      t = await usa('', true);
      s.ok('pannello: "Tutto quello che resta" lo porta a zero', /restano 0/.test(t), t);
      t = await usa('5');
      s.ok('pannello: un buono finito non si usa più', !/restano/.test(t) && /usato|finito|resta/i.test(t), t);
      s.ok('pannello: il buono è fra "Usati"', (await (await adm.goto(B + '/admin/vendere-buoni.php?filtro=usati', { waitUntil: 'networkidle' })).text()).includes(codice));
      await p.context().close();
    }

    // 10. Scarica in cambio dell'email: doppia conferma, poi il file riservato.
    {
      cli('pulisci');
      const p = await pagina(br, err);
      await p.goto(`${B}/v-scarica/`, { waitUntil: 'networkidle' });
      const f = p.locator('form.wv-sc');
      s.ok('scarica: il form dice il nome e il peso del file', /KB|MB/.test(await p.locator('.wv-scarica, .wv-sc').first().innerText()));
      const chi = `giulia.scarica.${Date.now()}@esempio.it`; // nuova a ogni giro: chi è già iscritto riceve subito il file
      await f.locator('input[name=email]').fill(chi);
      if (await f.locator('input[name=nome]').count()) await f.locator('input[name=nome]').fill('Giulia');
      await f.locator('input[name=privacy]').check(); await verifica(p, f);
      const da = posta(POSTA).length;
      await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]);
      s.ok('scarica: dopo l\'invio chiede di confermare dall\'email (il file non c\'è ancora)', /wv=(conferma|gia_iscritto)/.test(p.url()) && await p.locator('.wv-ok').isVisible() && await p.locator('a[href*="guida-prova"]').count() === 0, p.url());
      const m = await aspettaEmail(POSTA, chi, da);
      const link = m ? (linkDa(m, '/newsletter-conferma/') || linkDa(m, 'conferma')) : '';
      s.ok('scarica: l\'email di conferma arriva con il link', !!m && link !== '', m && m.oggetto);
      const q = await pagina(br, err);
      await q.goto(link, { waitUntil: 'networkidle' });
      const a = q.locator('a[href*="scarica"]').first();
      const href = await a.getAttribute('href').catch(() => '');
      let pdf = false;
      if (href) { const rr = await q.request.get(new URL(href, q.url()).href); pdf = (await rr.body()).toString('latin1').startsWith('%PDF'); }
      s.ok('scarica: dopo la conferma c\'è il link al file e il file arriva', !!href && pdf, href);
      await q.context().close();
      await p.context().close();
    }

    // 11. Spesso scelti insieme: somma, carrello della Vetrina con i prodotti scelti.
    {
      const p = await pagina(br, err);
      await p.goto(`${B}/v-insieme/`, { waitUntil: 'networkidle' });
      const f = p.locator('form[data-wv-insieme]');
      const t1 = await f.locator('[data-wv-totale]').innerText();
      const scelte = f.locator('input[name="p[]"]');
      s.ok('insieme: i prodotti scelti di partenza e il totale (39 + 12,50 = 51,50)', await scelte.count() >= 2 && /51,50/.test(t1), t1);
      const via = (51.5 - (+(await scelte.nth(1).getAttribute('data-cent')) / 100)).toFixed(2).replace('.', ',');
      await scelte.nth(1).focus(); await p.keyboard.press('Space');
      const t2 = await f.locator('[data-wv-totale]').innerText();
      s.ok('insieme: togliendo un prodotto da tastiera il totale scende di quel prezzo', t2.includes(via), [t2, via]);
      await scelte.nth(1).check();
      await Promise.all([p.waitForNavigation(), f.locator('button[type=submit]').click()]);
      const c = await p.locator('main').innerText();
      s.ok('insieme: "Aggiungi" porta al carrello della Vetrina con i due prodotti', /carrello/.test(p.url()) && /Tagliere/.test(c) && /Olio/.test(c), p.url());
      await p.context().close();
    }

    // 12. Pulsante di pagamento: link e form con i campi giusti, target, tastiera, telefono.
    {
      for (const [w, h] of [[1280, 900], [390, 844]]) {
        const p = await pagina(br, err, w, h);
        const r = await p.goto(`${B}/v-paypal/`, { waitUntil: 'networkidle' });
        const a = p.locator('.wv-paypal a.wv-pp-btn').first();
        const href = await a.getAttribute('href');
        s.ok(`pagamento ${w}px: il link PayPal.me con l'importo, in una scheda nuova, rel noopener`, href === 'https://paypal.me/bottegarossi/50.00EUR' && await a.getAttribute('target') === '_blank' && /noopener/.test(await a.getAttribute('rel')), href);
        const f = p.locator('form.wv-pp-form');
        const campi = await f.evaluate(form => { const o = {}; new FormData(form).forEach((v, k) => { o[k] = v; }); return { o, action: form.getAttribute('action'), method: form.method, target: form.target, min: (form.querySelector('[name=amount]') || {}).min }; });
        const base = new URL(B).origin + CARTELLA;
        s.ok(`pagamento ${w}px: il form va a PayPal con conto, valuta, ritorno e annullo con l'indirizzo intero del sito`, campi.action === 'https://www.paypal.com/cgi-bin/webscr' && campi.method === 'post' && campi.target === '_blank' && campi.o.cmd === '_xclick' && campi.o.business === 'cassa@bottegarossi.it' && campi.o.currency_code === 'EUR' && campi.o.return === base + '/grazie/' && campi.o.cancel_return === base + '/contatti/', campi);
        s.ok(`pagamento ${w}px: importo a scelta del cliente con il minimo 10, e la quantità`, parseFloat(campi.min) === 10 && await f.locator('input[name=quantity]').count() === 1, campi.min);
        const csp = r.headers()['content-security-policy'] || '';
        s.ok(`pagamento ${w}px: la pagina permette l'invio solo verso PayPal oltre al sito (form-action), nessuno script di terzi`, /form-action 'self' https:\/\/www\.paypal\.com/.test(csp) && await p.evaluate(() => [...document.scripts].every(x => !x.src || x.src.startsWith(location.origin))), csp.match(/form-action[^;]*/));
        s.ok(`pagamento ${w}px: niente scorrimento di lato, pulsante grande almeno 44 px`, await largo(p) <= 1 && (await a.boundingBox()).height >= 44);
        if (w === 1280) {
          await p.locator('body').focus();
          let arrivato = false;
          for (let i = 0; i < 60 && !arrivato; i++) { await p.keyboard.press('Tab'); arrivato = await p.evaluate(() => !!document.activeElement && document.activeElement.classList.contains('wv-pp-btn')); }
          s.ok('pagamento: con Tab si arriva al pulsante, con il contorno del fuoco', arrivato && await p.evaluate(() => getComputedStyle(document.activeElement).outlineStyle !== 'none'));
        }
        await p.context().close();
      }
    }

    // 13. Editor: il widget dalla tavolozza, l'esempio nella tela, pubblicato sul sito; pagamento senza conto.
    {
      const ctx = await br.newContext({ viewport: { width: 1440, height: 950 }, storageState: sessione }); const p = await ctx.newPage();
      p.on('pageerror', e => err.push(e.message.slice(0, 200)));
      require('./conferme-pannello').on(p, d => d.accept());
      await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['v-editor']}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1300);
      if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
      const tela = p.frameLocator('#ed-iframe');
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      await p.fill('#ed-cerca-widget', 'preventivo'); await p.waitForTimeout(200);
      const voce = p.locator('.ed-widget-voce[data-tipo="preventivo_veloce"]');
      s.ok('editor: "Preventivo veloce" è nella tavolozza, nel gruppo Vendere', await voce.isVisible() && /Vendere/.test(await voce.evaluate(v => v.closest('.ed-gruppo-widget').querySelector('h4').textContent)));
      await voce.click(); await p.waitForTimeout(1200);
      s.ok('editor: con un clic il widget entra, Modifica si apre, la tela mostra l\'esempio con le domande', /Preventivo veloce/.test(await p.locator('#ed-modifica-nome').innerText()) && await tela.locator('.wv-preventivo .wv-passo').count() >= 4);
      await p.locator('#ed-controlli .ed-controllo', { hasText: 'Titolo' }).first().locator('input').fill('Quanto costa il *giardino*?');
      await p.waitForTimeout(1200);
      s.ok('editor: il titolo cambiato si vede nella tela', /Quanto costa il giardino\?/.test(await tela.locator('.wv-preventivo .wv-titolo').innerText()));
      // Il pagamento senza conto: avviso solo nella tela.
      await p.click('.ed-schede-pannello button[data-pannello=widget]');
      await p.fill('#ed-cerca-widget', 'pagamento'); await p.waitForTimeout(200);
      await p.locator('.ed-widget-voce[data-tipo="paga_paypal"]').click(); await p.waitForTimeout(1200);
      s.ok('editor: il pulsante di pagamento senza conto mostra nella tela "Scrivi il tuo conto PayPal"', /Scrivi il tuo conto PayPal/.test(await tela.locator('.ed-w-paga_paypal').innerText()));
      const esito = await require('./pubblica-editor.js')(p); await p.waitForTimeout(1500);
      s.ok('editor: la pagina si pubblica', esito !== 'tempo', esito);
      const q = await pagina(br, err);
      await q.goto(`${B}/v-editor/`, { waitUntil: 'networkidle' });
      s.ok('sito: la pagina pubblicata ha il preventivo con il titolo nuovo, e il pagamento senza conto non lascia niente di rotto', /Quanto costa il giardino/.test(await q.locator('.wv-preventivo .wv-titolo').innerText()) && !/Scrivi il tuo conto/.test(await q.locator('main').innerText()) && await q.locator('.ed-w-paga_paypal a, .ed-w-paga_paypal form').count() === 0);
      await q.context().close();
      await ctx.close();
    }

    // 14. Redattore: non cambia dove vanno i soldi (campi del pagamento solo per l'amministratore).
    {
      const RED = 'vv_prova_red', REDPW = 'Red-Vendere-Prova-2026';
      await adm.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
      if (!(await adm.content()).includes(RED)) {
        const t = await adm.locator('meta[name=pn-csrf]').getAttribute('content').catch(() => '') || await adm.locator('input[name=_csrf]').first().inputValue();
        await adm.evaluate(async ([t, RED, REDPW]) => { await fetch('utenti.php', { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ _csrf: t, username: RED, email: RED + '@esempio.it', display_name: 'Redattore vendere', role: 'editor', password: REDPW, password2: REDPW }).toString() }); }, [t, RED, REDPW]);
      }
      const r = await pagina(br, err);
      await entraPannello(r, B, RED, REDPW);
      await r.goto(`${B}/admin/editor.php?tipo=pagine&id=${pag['v-paypal']}`, { waitUntil: 'networkidle' }); await r.waitForTimeout(1300);
      const entrato = /editor\.php/.test(r.url());
      const albero = cli('albero', 'v-paypal').split('\n')[0];
      const cambiato = albero.replace(/https:\\?\/\\?\/paypal\.me\\?\/bottegarossi/g, 'https://paypal.me/ladro').replace(/cassa@bottegarossi\.it/g, 'ladro@esempio.it');
      const res = await r.evaluate(async ([id, albero]) => {
        const t = document.querySelector('meta[name=pn-csrf]').content;
        const fd = new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: String(id), _csrf: t, albero });
        const x = await fetch('editor-api.php', { method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd.toString() });
        return { st: x.status, txt: (await x.text()).slice(0, 200) };
      }, [pag['v-paypal'], cambiato]).catch(e => ({ errore: e.message }));
      s.ok('redattore: (preparazione) l\'albero mandato ha davvero conto e link cambiati', /ladro/.test(cambiato), cambiato.slice(0, 80));
      const salvato = cli('albero', 'v-paypal');
      s.ok('redattore: entra nell\'editor della pagina, ma il salvataggio con conto e link cambiati lascia quelli dell\'amministratore', entrato && !/ladro/.test(salvato) && /bottegarossi/.test(salvato), res);
      const q = await pagina(br, err);
      await q.goto(`${B}/v-paypal/`, { waitUntil: 'networkidle' });
      s.ok('redattore: sul sito il pagamento va ancora al conto dell\'amministratore', !/ladro/.test(await q.content()) && /bottegarossi/.test(await q.content()));
      await q.context().close(); await r.context().close();
    }

    await adm.context().close();
    const nuovi = logOra().slice(logPrima);
    s.ok('nessun errore fatale nel log del sito', !MALI.test(nuovi), (nuovi.match(MALI) ? nuovi.slice(Math.max(0, nuovi.search(MALI) - 200), nuovi.search(MALI) + 300) : ''));
  } catch (e) {
    s.ok('la prova arriva in fondo senza eccezioni', false, e.stack || e.message);
  } finally {
    await br.close();
    smtp.kill();
  }
  s.fine(err);
})();
