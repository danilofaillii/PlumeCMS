// Le schermate del manuale marketing, capitolo 61 (3.13.0): gli spazi email dei professionisti.
// uso: node docs-sviluppo/3.13.0/schermate-3130.js <base> <cartella CMS> [utente] [password]
// Su un sito col kit Attività appena fatto (php prove/kit-cli.php <cartella> attivita). Accende l'addon, crea due spazi (Studio Faro,
// Bottega Rossi) e i loro contatti con l'API, condivide un modello; alla fine toglie spazi e contatti degli spazi e spegne l'addon.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.13.0/schermate-3130.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, '../../prove/spazi-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const api = async (k, url, corpo) => (await fetch(B + url, { method: corpo ? 'POST' : 'GET', headers: { Authorization: 'Bearer ' + k, 'Content-Type': 'application/json' }, body: corpo ? JSON.stringify(corpo) : undefined })).json();
async function foto(p, nome, sel, margine = 12) {
  if (!sel) { await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55 }); console.log('scritta ' + nome); return; }
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
const via = () => { cli('sql', "DELETE FROM {p}newsletter_modelli WHERE proprietario_id = 0 AND nome = 'Auguri dello studio'"); cli('sql', "DELETE FROM {p}newsletter_flussi WHERE proprietario_id = 0 AND nome = 'Benvenuto nello studio'"); };
(async () => {
  via(); cli('tentativi'); cli('accendi'); cli('pulisci'); cli('smtp', '9426');
  const K = cli('chiave', 'App dei professionisti', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  await api(K, '/api/spazi.php', { proprietario: { chiave: 'studio-faro', tipo: 'commercialista', nome: 'Studio Faro', email: 'faro@esempio.it', attivo: true } });
  await api(K, '/api/spazi.php', { proprietario: { chiave: 'bottega-rossi', tipo: 'consulente', nome: 'Bottega Rossi', email: 'rossi@esempio.it', attivo: true } });
  const avviso = { data: '2026-12-01', fonte: 'informativa firmata in studio' };
  const persone = [['anna.neri', 'Anna', 'Neri', ['clienti 2026']], ['mario.bianchi', 'Mario', 'Bianchi', ['clienti 2026', 'partite iva']], ['giulia.russo', 'Giulia', 'Russo', ['partite iva']], ['luca.verdi', 'Luca', 'Verdi', []]];
  for (const [e, n, c, t] of persone) await api(K, '/api/contatti.php', { proprietario: 'studio-faro', email: e + '@esempio.it', nome: n, cognome: c, tag_aggiungi: t, ...(e === 'luca.verdi' ? {} : { avviso }) });
  await api(K, '/api/contatti.php', { proprietario: 'bottega-rossi', email: 'anna.neri@esempio.it', nome: 'Anna', avviso });
  const mod = cli('modello-condiviso', 'Auguri dello studio');
  cli('flusso-condiviso', 'Benvenuto nello studio');
  const browser = await chromium.launch();
  try {
    // Il pannello
    const pa = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1, locale: 'it-IT' })).newPage();
    await pa.goto(B + '/admin/login.php'); await pa.fill('#username', UTENTE); await pa.fill('#password', PASSWORD);
    await Promise.all([pa.waitForNavigation(), pa.click('button[type=submit]')]);
    await pa.goto(B + '/admin/integrazioni.php', { waitUntil: 'networkidle' });
    await foto(pa, '3130-chiave.jpg', '#ig-crea');
    await pa.goto(B + '/admin/addon-pagina.php?a=spazi&p=spazi', { waitUntil: 'networkidle' });
    await foto(pa, '3130-pannello.jpg', '.admin-main');
    await pa.goto(B + '/admin/newsletter-campagna.php', { waitUntil: 'networkidle' });
    if (await pa.locator('input[name=servizio]').count()) await foto(pa, '3130-servizio.jpg', 'label:has(input[name=servizio])', 60);
    // Lo spazio
    const r = await api(K, '/api/spazi.php?accesso=1', { proprietario: 'studio-faro' });
    const ctx = await browser.newContext({ viewport: { width: 1240, height: 860 }, deviceScaleFactor: 1, locale: 'it-IT' });
    const p = await ctx.newPage();
    await p.goto(r.url, { waitUntil: 'networkidle' });
    await foto(p, '3130-inizio.jpg');
    await p.goto(B + '/spazio/contatti/', { waitUntil: 'networkidle' });
    await foto(p, '3130-contatti.jpg');
    await p.goto(B + '/spazio/', { waitUntil: 'networkidle' });
    await p.fill('#sp-nuova-nome', 'Scadenze di dicembre');
    await Promise.all([p.waitForNavigation(), p.click('main form button:has-text("Scrivi un\'email")')]);
    await p.fill('#sp-e-ogg', 'Le scadenze di dicembre'); await Promise.all([p.waitForNavigation(), p.click('#sp-testi button[type=submit]')]);
    await p.check('#sp-dest input[value=tag]'); await p.selectOption('#sp-d-tag', { label: 'clienti 2026' });
    await Promise.all([p.waitForNavigation(), p.click('#sp-dest button[type=submit]')]);
    await p.selectOption('#sp-m', String(mod)).catch(() => {});
    await foto(p, '3130-email.jpg', '#sp-dest');
    const qui = p.url();
    await p.click('#sp-contenuto-email a.sp-btn'); await p.waitForLoadState('networkidle');
    await p.click('#nd-scheda-contenuti'); await p.click('#nd-tavolozza-blocchi [data-blocco=testo]');
    await p.locator('#nd-controlli .ql-editor').click(); await p.keyboard.press('Control+A');
    await p.keyboard.type('Ciao {{ contact.NOME }}, ti ricordiamo le scadenze di dicembre: il 16 l\'acconto, il 27 la dichiarazione.');
    await p.click('#nd-salva'); await p.waitForTimeout(800);
    await foto(p, '3130-editor.jpg');
    await p.goto(qui, { waitUntil: 'networkidle' });
    await foto(p, '3130-manda.jpg', '#sp-invio');
    await p.goto(B + '/spazio/automazioni/', { waitUntil: 'networkidle' });
    await foto(p, '3130-automazioni.jpg');
    // Al telefono
    const tel = await (await browser.newContext({ viewport: { width: 390, height: 780 }, deviceScaleFactor: 1, locale: 'it-IT', storageState: await ctx.storageState() })).newPage();
    await tel.goto(B + '/spazio/contatti/', { waitUntil: 'networkidle' });
    await foto(tel, '3130-telefono.jpg');
  } finally {
    await browser.close();
    cli('pulisci'); via(); cli('spegni');
  }
})();
