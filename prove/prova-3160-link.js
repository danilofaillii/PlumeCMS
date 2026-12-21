// 3.16.0: "Apri in una nuova scheda" dovunque si mette un link. Nel browser, come chi usa il pannello: un pulsante e una voce
// di Pulsanti nell'editor, un link nel testo formattato (la finestra "Inserisci un link" con la spunta), una voce di menu, il
// pulsante di un popup, il «Continua» di un form e il pulsante del risultato di un test (addon Test). Sul sito: target="_blank",
// rel="noopener" e il testo nascosto "(si apre in una nuova scheda)"; senza spunta il link resta com'era.
// uso: NODE_PATH=... node prove/prova-3160-link.js <base> <utente> <password> <cartella del CMS>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const fs = require('fs');
const os = require('os');
const [B, UTENTE, PASSWORD, CMS] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: prova-3160-link.js <base> <utente> <password> <cartella del CMS>'); process.exit(2); }
const pnConferme = require('./conferme-pannello');
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'link3160-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }).trim();
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'l3160-'));
const pagina = (slug, w) => { const f = path.join(tmp, slug + '.json'); fs.writeFileSync(f, JSON.stringify(w)); return cli('pagina', slug, f); };
let fatti = 0, ko = 0;
const ok = (nome, v, info) => { if (v) { fatti++; console.log('OK  ' + nome); } else { ko++; console.log('KO  ' + nome + (info !== undefined ? '  ' + JSON.stringify(info).slice(0, 400) : '')); } };
const SR = '(si apre in una nuova scheda)';
const URLB = new URL(B); const CARTELLA = URLB.pathname.replace(/\/$/, '');
const conC = (u) => CARTELLA + u;
const leggi = async (u) => (await (await fetch(B + u + (u.includes('?') ? '&' : '?') + 'x=' + Date.now())).text());
// I link <a ...>...</a> che puntano a un indirizzo, con i loro attributi e il testo.
function ancore(html, href) {
  const out = []; const re = /<a\b([^>]*)>([\s\S]*?)<\/a>/g; let m;
  while ((m = re.exec(html))) { const h = (m[1].match(/href="([^"]*)"/) || [])[1]; if (h === href) out.push({ attr: m[1], dentro: m[2] }); }
  return out;
}
const nuova = (a) => a && /target="_blank"/.test(a.attr) && /rel="[^"]*\bnoopener\b[^"]*"/.test(a.attr) && a.dentro.includes(SR);
const normale = (a) => a && !/target=/.test(a.attr) && !a.dentro.includes(SR);

(async () => {
  let pid = 0;
  cli('pulisci');
  const menuPrima = cli('menu-voci');
  // Pagina con un Pulsante, Pulsanti a due voci e un testo: tutto senza spunta.
  const W = [
    ['pulsante', { testo: 'Scrivici ora', link: { url: '/l3160-uno/', nuova: false, nofollow: false } }],
    ['pulsanti', { voci: [{ testo: 'Prima voce', link: '/l3160-due/', stile: 'viola', nuova: false }, { testo: 'Seconda voce', link: '/l3160-tre/', stile: 'viola', nuova: false }] }],
    ['testo', { contenuto: '<p>Leggi questo e anche quello, poi torna.</p>' }],
  ];
  pagina('l3160', W);
  pagina('l3160-senza', W);
  const prima = await leggi('/l3160-senza/');
  ok('senza spunta: niente testo nascosto e i link della pagina senza target', !prima.includes(SR) && ['/l3160-due/', '/l3160-tre/'].every(u => ancore(prima, conC(u)).every(normale)));
  ok('senza spunta: il Pulsante resta com\'era', normale(ancore(prima, conC('/l3160-uno/'))[0]), ancore(prima, conC('/l3160-uno/')));

  const br = await chromium.launch();
  const c = await br.newContext({ viewport: { width: 1440, height: 950 } });
  const p = await c.newPage();
  const errori = []; p.on('pageerror', e => errori.push(e.message));
  pnConferme.on(p, d => d.accept());
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const id = JSON.parse(cli('struttura', 'l3160')).id;
  await p.goto(`${B}/admin/editor.php?tipo=pagine&id=${id}`, { waitUntil: 'networkidle' }); await p.waitForTimeout(1500);
  if (await p.locator('#ed-chiudi-revisioni').isVisible()) await p.click('#ed-chiudi-revisioni');
  const tela = p.frameLocator('#ed-iframe');
  // Un campo dentro una sezione chiusa del pannello: si apre la sezione con un clic sul suo titolo, come farebbe una persona.
  const mostra = async (loc) => {
    if (await loc.isVisible()) return;
    const nomi = await loc.evaluate(e => { const out = []; let d = e.closest('details'); while (d) { if (!d.open) out.unshift(d.querySelector(':scope > summary').textContent.trim()); d = d.parentElement.closest('details'); } return out; });
    for (const n of nomi) { await p.locator('#ed-controlli details:not([open]) > summary', { hasText: n }).first().click(); await p.waitForTimeout(150); }
  };

  // 1. Pulsante: il campo link ha la spunta (c'era già, ora esce anche il testo nascosto).
  await tela.locator('.ed-w-pulsante').first().click(); await p.waitForTimeout(500); await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await p.waitForTimeout(300);
  const spPuls = p.locator('#ed-controlli .ed-riga-link label', { hasText: 'Apri in una nuova scheda' }).first();
  ok('editor: il link del Pulsante ha la spunta "Apri in una nuova scheda"', await spPuls.count() === 1);
  await mostra(spPuls); await spPuls.locator('input').check(); await p.waitForTimeout(300);

  // 2. Pulsanti: la spunta dentro la voce.
  await tela.locator('.ed-w-pulsanti').first().click(); await p.waitForTimeout(500); await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await p.waitForTimeout(300);
  await p.locator('#ed-controlli .ed-voce-testa', { hasText: 'Seconda voce' }).click(); await p.waitForTimeout(300);
  const spVoce = p.locator('#ed-controlli .ed-voce-corpo:visible label', { hasText: 'Apri in una nuova scheda' });
  ok('editor: la voce di Pulsanti ha la sua spunta', await spVoce.count() === 1);
  await mostra(spVoce.first()); await spVoce.first().locator('input').check(); await p.waitForTimeout(300);

  // 3. Testo formattato: la finestra del link ha la spunta.
  await tela.locator('.ed-w-testo').first().click(); await p.waitForTimeout(800); await p.click('.ed-schede-pannello button[data-pannello=modifica]'); await p.waitForTimeout(300);
  const seleziona = async (parola) => p.evaluate((parola) => {
    const ed = document.querySelector('#ed-controlli .ed-quill .ql-container');
    const q = window.Quill.find(ed); const t = q.getText(); const i = t.indexOf(parola); q.setSelection(i, parola.length, 'user');
  }, parola);
  const linkTesto = async (parola, url, spunta) => {
    await seleziona(parola);
    await p.click('#ed-controlli .ql-toolbar .ql-link');
    await p.waitForSelector('dialog.pn-link[open]');
    const visibile = await p.locator('dialog.pn-link[open] .pn-link-nuova').isVisible();
    await p.click('dialog.pn-link[open] .pn-link-mano summary');
    await p.fill('dialog.pn-link[open] .pn-link-mano input', url);
    if (spunta) await p.check('dialog.pn-link[open] .pn-link-nuova input');
    await p.click('dialog.pn-link[open] .pn-link-mano button');
    await p.waitForTimeout(400);
    return visibile;
  };
  ok('testo formattato: la finestra "Inserisci un link" mostra la spunta', await linkTesto('questo', '/l3160-quattro/', true));
  await linkTesto('quello', '/l3160-cinque/', false);
  const htmlQuill = await p.locator('#ed-controlli .ql-editor').innerHTML();
  ok('testo formattato: nel testo il link con la spunta ha target, quello senza no', /href="\/l3160-quattro\/"[^>]*target="_blank"|target="_blank"[^>]*href="\/l3160-quattro\/"/.test(htmlQuill) && !/href="\/l3160-cinque\/"[^>]*target|target[^>]*href="\/l3160-cinque\/"/.test(htmlQuill), htmlQuill);
  await p.screenshot({ path: path.join(tmp, 'editor.jpg'), type: 'jpeg', quality: 55 });
  const esito = await require('./pubblica-editor.js')(p); await p.waitForTimeout(1500);
  ok('editor: la pagina si pubblica', esito !== 'tempo', esito);
  cli('svuota');
  const dopo = await leggi('/l3160/');
  ok('sito: il Pulsante con la spunta ha target, rel noopener e il testo nascosto', nuova(ancore(dopo, conC('/l3160-uno/'))[0]) , ancore(dopo, conC('/l3160-uno/')));
  ok('sito: la voce di Pulsanti con la spunta si apre in una nuova scheda', nuova(ancore(dopo, conC('/l3160-tre/'))[0]), ancore(dopo, conC('/l3160-tre/')));
  ok('sito: la voce di Pulsanti senza spunta resta com\'era', normale(ancore(dopo, conC('/l3160-due/'))[0]), ancore(dopo, conC('/l3160-due/')));
  ok('sito: il link del testo con la spunta ha target, noopener e il testo nascosto', nuova(ancore(dopo, conC('/l3160-quattro/'))[0]) || nuova(ancore(dopo, '/l3160-quattro/')[0]), ancore(dopo, conC('/l3160-quattro/')).concat(ancore(dopo, '/l3160-quattro/')));
  ok('sito: il link del testo senza spunta si apre nella stessa scheda', normale(ancore(dopo, conC('/l3160-cinque/'))[0] || ancore(dopo, '/l3160-cinque/')[0]), ancore(dopo, conC('/l3160-cinque/')).concat(ancore(dopo, '/l3160-cinque/')));
  ok('sito: il testo nascosto ha la classe che lo nasconde alla vista', /<span class="pl-nascosto-vista"> \(si apre in una nuova scheda\)<\/span>/.test(dopo));
  // Il testo nascosto non si vede ma un lettore di schermo lo legge.
  const v = await c.newPage(); await v.goto(B + '/l3160/');
  const sr = v.locator('a[href$="/l3160-tre/"] .pl-nascosto-vista');
  ok('sito nel browser: il testo nascosto non occupa spazio a vista', await sr.count() === 1 && await sr.evaluate(e => e.getBoundingClientRect().width <= 1));
  ok('sito nel browser: il nome del link per i lettori di schermo dice che si apre in una nuova scheda', /nuova scheda/.test(await v.locator('a[href$="/l3160-tre/"]').evaluate(e => e.textContent)));
  const nonCambiata = await leggi('/l3160-senza/');
  ok('senza spunta: l\'altra pagina è identica a prima', nonCambiata.replace(/x=\d+/g, '') === prima.replace(/x=\d+/g, '') || nonCambiata.split('<main')[1] === prima.split('<main')[1]);

  // 4. Menu: la voce ha la spunta, sul sito il testo nascosto.
  const mid = cli('menu', JSON.stringify((JSON.parse(menuPrima) || []).concat([{ etichetta: 'Fuori sede', url: '/l3160-menu/' }, { etichetta: 'Resta qui', url: '/l3160-menu-due/' }])));
  await p.goto(`${B}/admin/menu.php?id=${mid}`, { waitUntil: 'networkidle' });
  const voceM = p.locator('.mn-voce-ed', { hasText: 'Fuori sede' }).first();
  await voceM.locator('.mn-apri').click();
  await voceM.locator('[data-c=nuova]').check();
  await Promise.all([p.waitForNavigation(), p.click('#mn-form button.btn-primary[type=submit]')]);
  cli('svuota');
  const conMenu = await leggi('/l3160-senza/');
  const am = ancore(conMenu, conC('/l3160-menu/'));
  ok('menu: la voce con la spunta ha target, noopener e il testo nascosto (menu del sito e del telefono)', am.length >= 1 && am.every(nuova), am);
  const am2 = ancore(conMenu, conC('/l3160-menu-due/'));
  ok('menu: la voce senza spunta resta com\'era', am2.length >= 1 && am2.every(normale), am2);

  // 5. Popup: la spunta accanto al link del pulsante.
  pid = cli('popup', JSON.stringify({ pulsante_testo: 'Vai al listino', pulsante_link: '/l3160-popup/' }));
  await p.goto(`${B}/admin/popup.php?id=${pid}`, { waitUntil: 'networkidle' });
  ok('popup: c\'è la spunta "Apri in una nuova scheda" accanto al link del pulsante', await p.locator('#pp-link-nuova').count() === 1);
  await p.check('#pp-link-nuova');
  await Promise.all([p.waitForNavigation(), p.locator('button.btn-primary[type=submit]', { hasText: /^Salva$/ }).click()]);
  ok('popup: la spunta si salva', JSON.parse(cli('popup-leggi', pid)).pulsante_nuova == 1);
  cli('svuota');
  const conPopup = await leggi('/l3160-senza/');
  const ap = ancore(conPopup, conC('/l3160-popup/')).concat(ancore(conPopup, '/l3160-popup/'));
  ok('popup: sul sito il pulsante ha target, noopener e il testo nascosto', ap.length >= 1 && ap.every(nuova), ap);
  await p.goto(`${B}/admin/popup.php?id=${pid}`, { waitUntil: 'networkidle' });
  await p.uncheck('#pp-link-nuova');
  await Promise.all([p.waitForNavigation(), p.locator('button.btn-primary[type=submit]', { hasText: /^Salva$/ }).click()]);
  ok('popup: tolta la spunta, torna 0', JSON.parse(cli('popup-leggi', pid)).pulsante_nuova == 0);

  // 6. Form: «Continua» della pagina di ringraziamento.
  const fid = cli('form-primo');
  await p.goto(`${B}/admin/form.php?id=${fid}&passo=3`, { waitUntil: 'networkidle' });
  await p.check('input[name=dopo_invio][value=pagina]');
  await p.fill('#fm-grazie-link', '/l3160-form/');
  await p.check('#fm-grazie-nuova');
  await Promise.all([p.waitForNavigation(), p.click('button[name=vai][value=resta]')]);
  const gr = cli('form-grazie', fid);
  ok('form: il «Continua» con la spunta ha target, noopener e il testo nascosto', nuova(ancore(gr, '/l3160-form/')[0]), gr.slice(0, 600));
  await p.goto(`${B}/admin/form.php?id=${fid}&passo=3`, { waitUntil: 'networkidle' });
  await p.uncheck('#fm-grazie-nuova');
  await Promise.all([p.waitForNavigation(), p.click('button[name=vai][value=resta]')]);
  ok('form: senza spunta il «Continua» resta com\'era', normale(ancore(cli('form-grazie', fid), '/l3160-form/')[0]));

  // 7. Addon Test: il pulsante del risultato.
  cli('addon', 'test', 'on');
  const t = JSON.parse(cli('test', 'l3160-test'));
  await p.goto(`${B}/admin/addon-pagina.php?a=test&p=test&id=${t.id}&passo=4`, { waitUntil: 'networkidle' });
  await p.locator('button[data-testo]', { hasText: /^\s*Alto/ }).click();
  const spT = p.locator('dialog.ts-finestra[open] .ts-nuova input');
  ok('test: la carta del risultato ha la spunta "Apri in una nuova scheda"', await spT.count() === 1);
  await spT.check();
  await p.locator('dialog.ts-finestra[open] .ts-fin-piede [data-chiudi-fin]').click(); await p.waitForTimeout(200);
  await Promise.all([p.waitForNavigation(), p.click('button[name=vai][value=resta]')]);
  const dati = JSON.parse(cli('test-dati', t.id));
  ok('test: la spunta si salva solo sulla fascia scelta', dati.fasce.find(f => f.k === 'alto').pulsante_nuova === true && dati.fasce.find(f => f.k === 'basso').pulsante_nuova !== true, dati.fasce);
  const va = JSON.parse(cli('test-vista', t.id, 'alto')), vb = JSON.parse(cli('test-vista', t.id, 'basso'));
  ok('test: il pulsante del risultato con la spunta si apre in una nuova scheda', nuova(ancore(va.risultato, '/contatti/')[0]), va.pulsante);
  ok('test: senza spunta il pulsante resta com\'era', normale(ancore(vb.risultato, '/contatti/')[0]), vb.pulsante);
  ok('test: nell\'email il pulsante non porta il testo nascosto', !JSON.stringify(va.email).includes(SR));
  cli('addon', 'test', 'off');

  ok('nessun errore JavaScript nelle pagine', errori.length === 0, errori);
  // via quello che la prova ha messo: il menu torna com'era, popup e pagine via
  cli('menu', menuPrima); cli('popup-cancella', pid); cli('cestina', 'l3160'); cli('cestina', 'l3160-senza');
  if (process.env.L3160_FOTO) fs.copyFileSync(path.join(tmp, 'editor.jpg'), process.env.L3160_FOTO);
  await br.close();
  console.log(`\n${fatti}/${fatti + ko} prove superate`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
