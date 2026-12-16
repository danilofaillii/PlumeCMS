// Le schermate del manuale marketing, capitolo 61 (3.14.0): email che si ripetono, "N giorni dopo una data", limiti e registro degli spazi,
// avvisi verso gli altri programmi.
// uso: node docs-sviluppo/3.14.0/schermate-3140.js <base> <cartella CMS> [utente] [password]
// Su un sito appena installato. Accende l'addon, crea Studio Faro e Bottega Rossi con i loro contatti con l'API; alla fine toglie spazi,
// contatti degli spazi, le campagne e l'automazione del sito che ha creato e spegne l'addon.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node docs-sviluppo/3.14.0/schermate-3140.js <base> <cartella CMS> [utente] [password]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, '../../prove/spazi-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const api = async (k, url, corpo) => (await fetch(B + url, { method: corpo ? 'POST' : 'GET', headers: { Authorization: 'Bearer ' + k, 'Content-Type': 'application/json' }, body: corpo ? JSON.stringify(corpo) : undefined })).json();
async function foto(p, nome, sel, margine = 12) {
  // la testata fissa del pannello finirebbe in mezzo a una foto lunga
  await p.addStyleTag({ content: '.admin-header,.admin-topbar{position:static!important}' }).catch(() => {});
  if (!sel) { await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55 }); console.log('scritta ' + nome); return; }
  const r = await p.locator(sel).first().evaluate(e => { const b = e.getBoundingClientRect(); return { x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height }; });
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, fullPage: true, clip: { x: Math.max(0, r.x - margine), y: Math.max(0, r.y - margine), width: r.w + 2 * margine, height: r.h + 2 * margine } });
  console.log('scritta ' + nome);
}
const NOMI = ['Il promemoria del mese', 'Le scadenze della settimana'];
const via = () => {
  cli('sql', "DELETE FROM {p}newsletter_campagne WHERE proprietario_id = 0 AND (nome IN ('" + NOMI.join("','") + "') OR ricorrenza_madre IN (SELECT id FROM (SELECT id FROM {p}newsletter_campagne WHERE nome IN ('" + NOMI.join("','") + "')) x))");
  cli('sql', "DELETE FROM {p}newsletter_flussi WHERE proprietario_id = 0 AND nome = 'Promemoria della scadenza'");
  cli('sql', "DELETE FROM {p}newsletter_iscritti WHERE proprietario_id = 0 AND email LIKE '%.3140@esempio.it'");
  cli('sql', "DELETE FROM {p}newsletter_attributi WHERE nome = 'SCADENZA'");
};
(async () => {
  via(); cli('tentativi'); cli('accendi'); cli('pulisci'); cli('smtp', '9486');
  const K = cli('chiave', 'App dei professionisti', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  await api(K, '/api/spazi.php', { proprietario: { chiave: 'studio-faro', tipo: 'commercialista', nome: 'Studio Faro', email: 'faro@esempio.it', attivo: true } });
  await api(K, '/api/spazi.php', { proprietario: { chiave: 'bottega-rossi', tipo: 'consulente', nome: 'Bottega Rossi', email: 'rossi@esempio.it', attivo: true } });
  const avviso = { data: '2026-12-01', fonte: 'informativa firmata in studio' };
  for (const [e, n, t] of [['anna.neri', 'Anna', ['clienti 2026']], ['mario.bianchi', 'Mario', ['clienti 2026']], ['giulia.russo', 'Giulia', ['partite iva']]])
    await api(K, '/api/contatti.php', { proprietario: 'studio-faro', email: e + '@esempio.it', nome: n, tag_aggiungi: t, avviso });
  await api(K, '/api/contatti.php', { proprietario: 'bottega-rossi', email: 'anna.neri@esempio.it', nome: 'Anna', avviso });
  cli('limite-spazio', 'bottega-rossi', '500', '', '1000');
  // Il sito: un tag, una campagna che si ripete già da un mese, un'automazione con la data
  cli('sito-contatto', 'luca.3140@esempio.it'); cli('tag-sito', 'luca.3140@esempio.it', 'clienti');
  const M = cli('campagna', 'sito', NOMI[0], 'tag:clienti');
  cli('ripeti', String(M), JSON.stringify({ tipo: 'mese', modo: 'giorno', giorno: 1, ora: '09:00', inizio: '2026-11-01' }));
  const N = cli('campagna', 'sito', NOMI[1], 'tag:clienti');
  cli('attributo-data', 'SCADENZA'); cli('sql', "UPDATE {p}newsletter_attributi SET etichetta = 'Scadenza dell\\'abbonamento' WHERE nome = 'SCADENZA'");
  const fid = cli('flusso', 'sito', 'Promemoria della scadenza', JSON.stringify([{ tipo: 'data', attr: 'SCADENZA', id: -7, ora: 9 }]));
  const browser = await chromium.launch();
  try {
    const pa = await (await browser.newContext({ viewport: { width: 1240, height: 900 }, deviceScaleFactor: 1, locale: 'it-IT' })).newPage();
    await pa.goto(B + '/admin/login.php'); await pa.fill('#username', UTENTE); await pa.fill('#password', PASSWORD);
    await Promise.all([pa.waitForNavigation(), pa.click('button[type=submit]')]);
    // Ripeti nel pannello
    await pa.goto(B + '/admin/newsletter-campagna.php?id=' + N, { waitUntil: 'networkidle' });
    await pa.locator('input[name=quando][value=ripeti]').check();
    const det = pa.locator('details.nlr-ripeti');
    if (await det.getAttribute('open') === null) await det.locator('summary').click();
    await det.locator('input[name=ric_tipo][value=settimana]').check();
    await det.locator('select[name=ric_giorno_s]').selectOption('1').catch(() => {});
    await det.locator('input[name=ric_ora]').fill('08:30');
    await foto(pa, '3140-ripeti.jpg', '#nlr-invio');
    await pa.goto(B + '/admin/newsletter-campagna.php?id=' + M, { waitUntil: 'networkidle' });
    await foto(pa, '3140-ricorrente.jpg', '#nlr-ric-stato', 16);
    await pa.evaluate(() => { const d = document.querySelector('#sez-destinatari'); if (d) d.open = true; });
    await foto(pa, '3140-destinatari.jpg', '#sez-destinatari');
    // L'automazione con la data
    await pa.goto(B + '/admin/newsletter-flussi.php?id=' + fid, { waitUntil: 'networkidle' });
    await foto(pa, '3140-innesco-data.jpg', '#fl-p-inneschi');
    // Spazi: limiti e registro
    await pa.goto(B + '/admin/addon-pagina.php?a=spazi&p=spazi', { waitUntil: 'networkidle' });
    const riga = pa.locator('tr:has-text("Bottega Rossi")').first();
    await riga.locator('details.sp-limiti-spazio summary').click();
    await foto(pa, '3140-limiti-spazio.jpg', 'tr:has-text("Bottega Rossi")', 8);
    await foto(pa, '3140-registro.jpg', '#registro');
    // Avvisi verso gli altri programmi: gli eventi nuovi
    await pa.goto(B + '/admin/integrazioni.php', { waitUntil: 'networkidle' });
    await foto(pa, '3140-avvisi.jpg', '#avvisi');
    // Lo spazio
    const r = await api(K, '/api/spazi.php?accesso=1', { proprietario: 'studio-faro', vai: 'periodiche' });
    const ctx = await browser.newContext({ viewport: { width: 1240, height: 860 }, deviceScaleFactor: 1, locale: 'it-IT' });
    const p = await ctx.newPage();
    await p.goto(r.url, { waitUntil: 'networkidle' });
    await p.goto(B + '/spazio/', { waitUntil: 'networkidle' });
    await foto(p, '3140-uso.jpg', '#sp-uso');
    const S = cli('campagna', 'studio-faro', 'Le scadenze del mese', 'tag:clienti 2026');
    await p.goto(B + '/spazio/email/' + S + '/', { waitUntil: 'networkidle' });
    const dr = p.locator('#sp-ripeti');
    await dr.locator('summary').click();
    await dr.locator('input[name=ric_tipo][value=mese]').check();
    await dr.locator('input[name=ric_ora]').fill('09:00');
    await foto(p, '3140-spazio-ripeti.jpg', '#sp-ripeti');
    await Promise.all([p.waitForNavigation(), dr.locator('button[type=submit]').click()]);
    await p.goto(B + '/spazio/periodiche/', { waitUntil: 'networkidle' });
    await foto(p, '3140-spazio-ricorrenti.jpg', '#sp-ricorrenti');
  } finally {
    await browser.close();
    cli('pulisci'); via(); cli('spegni');
  }
})().catch(e => { console.error(e); process.exit(1); });
