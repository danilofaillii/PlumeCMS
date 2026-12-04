// Le schermate del capitolo 43 del manuale d'uso (Hubble, la console) per il Riepilogo e la sezione Siti (2.53.0), e la schermata del
// Riepilogo per la pagina /console-hubble/ del sito di plumeCMS (sito-plumecms/immagini/console-riepilogo.webp).
// La console non è nello zip normale, quindi queste foto non le fa tools/manuale-uso-schermate.js: si fanno su una console di prova
// (installata dallo zip della console, preparata come per le prove: prove/LEGGIMI.md) con quattordici siti credibili scritti nel
// database da prove/hubble-console-cli.php semina-riepilogo (nomi di attività italiane, indirizzi *.demo.plumecms.it, niente dati
// delle prove). Il lancio d'esempio (fatto, rifiutato, fallito, non raggiungibile) è scritto nel database: nessun comando parte.
//
// 2.59.0: anche 43-spazio.jpg (la sezione Spazio del dettaglio) e 43-pulisci.jpg (la conferma di "Pulisci i selezionati"): dopo le
// altre foto, a tre siti seminati si scrivono nel database la versione 2.59.0 e uno spazio credibile (nessun comando parte).
// Con SOLO_SPAZIO=1 si fanno solo queste due (le altre restano com'erano).
// 2.62.0: anche 43-finestra.jpg (la sezione Finestra di manutenzione del dettaglio, con una finestra dalle 22:00 alle 06:00 dal lunedì
// al venerdì scritta nel database e due etichette). Con SOLO_FINESTRA=1 si fa solo questa.
// 2.67.0: anche 43-tema.jpg (la pagina Il tuo tema, con il tema Aula scelto e non ancora salvato: la finestra del browser, con il pulsante
// "Usa il tema scelto" in fondo). Con SOLO_TEMA=1 si fa solo questa.
//
// uso: node tools/manuale-uso-schermate-hubble.js <base> <cartella CMS della console> [cartella png]
// Scrive cms/docs/immagini/manuale-uso/43-riepilogo.jpg, 43-grafici.jpg, 43-siti.jpg, 43-conferma.jpg, 43-lancio.jpg, 43-spazio.jpg,
// 43-pulisci.jpg, 43-finestra.jpg, 43-tema.jpg (1200 px, qualità 55 come tools/manuale-uso-schermate.js) e sito-plumecms/immagini/console-riepilogo.webp (1440 px,
// qualità 80).
const { chromium } = require('playwright');
const cp = require('child_process'), path = require('path'), fs = require('fs'), os = require('os');
const R = path.dirname(__dirname);
const [B, DIR, OUT = fs.mkdtempSync(path.join(os.tmpdir(), 'mu43-'))] = process.argv.slice(2);
if (!DIR) { console.error('uso: node tools/manuale-uso-schermate-hubble.js <base> <cartella CMS della console> [cartella png]'); process.exit(2); }
const EMAIL = 'marco@studio-prova.test', PW = 'Console-Hubble-Schermate-2026';
const cli = (...a) => JSON.parse(cp.execFileSync('php', [path.join(R, 'prove/hubble-console-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const sleep = ms => new Promise(r => setTimeout(r, ms));
const USCITA = path.join(R, 'cms/docs/immagini/manuale-uso');

async function entra(p) {
  await p.goto(B + '/hubble/accedi/', { waitUntil: 'networkidle' });
  await p.fill('#hc-email', EMAIL); await p.fill('#hc-password', PW);
  await Promise.all([p.waitForNavigation(), p.click('#hc-accedi button[type=submit]')]);
  if (!p.url().includes('/hubble/codice/')) return;
  let c = '';
  for (let i = 0; i < 70 && !c; i++) {
    const ultimo = parseInt(cli('uno', `SELECT totp_ultimo FROM {p}hc_account WHERE email = '${EMAIL}'`), 10) || 0;
    if (Math.floor(Date.now() / 30000) > ultimo && (Date.now() / 1000) % 30 < 26) c = cli('totp', EMAIL, 0); else await sleep(1000);
  }
  await p.fill('#hc-codice', c);
  await Promise.all([p.waitForNavigation(), p.click('#hc-form-codice button[type=submit]')]);
}

// I segni numerati del manuale: un riquadro arancione attorno all'elemento e il numero in un cerchio (come manuale-uso-schermate.js).
const segna = (p, voci) => p.evaluate(voci => {
  for (const v of voci) {
    const e = document.querySelector(v.sel); if (!e) throw new Error('segno: manca ' + v.sel);
    const r0 = e.getBoundingClientRect();
    const dlg = e.closest('dialog[open]');
    const dove = dlg || document.body;
    const dr = dlg ? dlg.getBoundingClientRect() : { left: -scrollX, top: -scrollY };
    const x = r0.left - dr.left - (dlg ? dlg.clientLeft : 0), y = r0.top - dr.top - (dlg ? dlg.clientTop : 0);
    const box = document.createElement('div'); box.className = 'mu-segno';
    Object.assign(box.style, { position: 'absolute', left: (x - 4) + 'px', top: (y - 4) + 'px', width: (r0.width + 8) + 'px', height: (r0.height + 8) + 'px',
      border: '3px solid #e8553e', borderRadius: '8px', zIndex: 99998, pointerEvents: 'none', boxSizing: 'border-box' });
    dove.appendChild(box);
    const b = document.createElement('div'); b.className = 'mu-segno'; b.textContent = v.n;
    Object.assign(b.style, { position: 'absolute', left: Math.max(2, x - 16) + 'px', top: Math.max(2, y - 16) + 'px', width: '26px', height: '26px', borderRadius: '50%',
      background: '#e8553e', color: '#fff', font: '700 15px/26px Inter, sans-serif', textAlign: 'center', zIndex: 99999, pointerEvents: 'none', boxShadow: '0 1px 4px rgba(0,0,0,.35)' });
    dove.appendChild(b);
  }
}, voci);
const togli = p => p.evaluate(() => document.querySelectorAll('.mu-segno').forEach(e => e.remove()));
// Una foto fra il bordo alto di un elemento e il bordo basso di un altro.
async function foto(p, nome, alto, basso, segni = [], largo = 1200) {
  // La testata del sito resta in cima (non appiccicata a metà della foto lunga).
  await p.evaluate(() => { scrollTo(0, 0); if (!document.getElementById('mu-ferma')) { const st = document.createElement('style'); st.id = 'mu-ferma'; st.textContent = '.top,header{position:static!important}'; document.head.appendChild(st); } });
  if (segni.length) await segna(p, segni);
  const r = await p.evaluate(([a, b]) => {
    const y = (s, lato) => { const e = document.querySelector(s); if (!e) throw new Error('manca ' + s); const q = e.getBoundingClientRect(); return (lato === 'b' ? q.bottom : q.top) + scrollY; };
    return { top: Math.max(0, y(a, 't') - 20), bot: y(b, 'b') + 20 };
  }, [alto, basso]);
  await p.screenshot({ path: path.join(OUT, nome + '.png'), fullPage: true, clip: { x: 0, y: r.top, width: largo, height: r.bot - r.top } });
  if (segni.length) await togli(p);
  console.log(nome);
}

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  cli('accendi');
  if (!cli('uno', `SELECT COUNT(*) FROM {p}hc_account WHERE email = '${EMAIL}'`) || String(cli('uno', `SELECT COUNT(*) FROM {p}hc_account WHERE email = '${EMAIL}'`)) === '0') cli('crea', EMAIL, 'tecnico', PW);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Marco Ferri' WHERE email = '${EMAIL}'`);
  const semi = cli('semina-riepilogo', EMAIL);
  const sid = n => semi.find(x => x.nome === n).sito_id;
  const id = n => cli('uno', `SELECT id FROM {p}hc_siti WHERE sito_id = '${sid(n)}'`);
  // Il lancio d'esempio, scritto nel database (righe senza comando: il giro non le tocca).
  const acc = cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${EMAIL}'`);
  cli('esegui', `DELETE r FROM {p}hc_lancio_siti r JOIN {p}hc_lanci l ON l.id = r.lancio WHERE l.account_id = ${acc}`);
  cli('esegui', `DELETE FROM {p}hc_lanci WHERE account_id = ${acc}`);
  cli('esegui', `INSERT INTO {p}hc_lanci (account_id, creato, modo, quanti, esclusi) VALUES (${acc}, DATE_SUB(NOW(), INTERVAL 6 MINUTE), 'tutti', 4, '[]')`);
  const lid = cli('uno', `SELECT MAX(id) FROM {p}hc_lanci WHERE account_id = ${acc}`);
  const righe = [
    ['Agriturismo Le Querce', 'fatto', '2.52.0', '2.53.0', 'il sito dice: aggiornato da 2.52.0 alla 2.53.0.'],
    ['B&B Il Glicine', 'fatto', '2.51.0', '2.53.0', 'il sito dice: aggiornato da 2.51.0 alla 2.53.0.'],
    ['Ristorante Da Gino', 'attesa', '2.52.0', '', 'il sito non ha risposto alla chiamata (la connessione non riesce): il comando arriva con il suo prossimo rapporto, al più tardi domani'],
    ['Scuola di Danza Aurora', 'rifiutato', '2.52.0', '', 'il sito dice: questo sito ha moduli suoi: le versioni nuove si installano dal pannello.'],
  ];
  for (const [n, st, da, dopo, motivo] of righe)
    cli('esegui', `INSERT INTO {p}hc_lancio_siti (lancio, sito, nome, stato, versione_prima, versione_arrivo, versione_dopo, motivo, inviato, aggiornato) VALUES (${lid}, ${id(n)}, '${n}', '${st}', '${da}', '2.53.0', '${dopo}', '${motivo.replace(/'/g, "''")}', NOW(), NOW())`);

  const br = await chromium.launch({ args: ['--lang=it-IT'], env: { ...process.env, LANG: 'it_IT.UTF-8', LANGUAGE: 'it_IT:it' } });
  const ctx = await br.newContext({ viewport: { width: 1200, height: 900 }, locale: 'it-IT' }); // 2.62.0: le ore a 24, come in Italia
  const p = await ctx.newPage();
  await entra(p);
  const SOLO = process.env.SOLO_SPAZIO === '1';
  // 2.62.0: la finestra di manutenzione.
  {
    const s = sid('Ferramenta Colombo');
    cli('esegui', `UPDATE {p}hc_siti SET finestra = '{"g":[1,2,3,4,5],"da":1320,"a":360}' WHERE sito_id = '${s}'`);
    cli('esegui', `DELETE FROM {p}hc_etichette WHERE account_id = ${acc} AND nome IN ('negozi', 'clienti di Marco')`);
    cli('esegui', `INSERT INTO {p}hc_etichette (account_id, nome, colore, creato) VALUES (${acc}, 'negozi', 'verde', NOW()), (${acc}, 'clienti di Marco', 'blu', NOW())`);
    cli('esegui', `INSERT IGNORE INTO {p}hc_sito_etichette (sito, etichetta) SELECT ${id('Ferramenta Colombo')}, e.id FROM {p}hc_etichette e WHERE e.account_id = ${acc} AND e.nome IN ('negozi', 'clienti di Marco')`);
    await p.goto(B + `/hubble/sito/${s}/#finestra`, { waitUntil: 'networkidle' }); await sleep(300);
    await foto(p, '43-finestra', '#finestra', '#finestra', [{ sel: '#finestra .hc-numeri', n: 1 }, { sel: '#finestra .hc-finestra-campi > label:nth-of-type(2)', n: 2 }, { sel: '#finestra .hc-giorni', n: 3 }, { sel: '#finestra .hc-ore', n: 4 }, { sel: '#finestra .hc-fin-form button', n: 5 }]);
  }
  // 2.67.0: il tuo tema. Quello di partenza in uso, Aula scelto ma non salvato; foto della finestra del browser (il pulsante resta in fondo).
  {
    cli('esegui', `UPDATE {p}hc_account SET tema = '' WHERE id = ${acc}`);
    await p.goto(B + '/hubble/tema/', { waitUntil: 'networkidle' });
    for (const im of await p.locator('.hc-tema-carta img').all()) await im.scrollIntoViewIfNeeded();
    await p.waitForLoadState('networkidle');
    await p.check('#hc-t-aula input[name=tema]');
    await p.evaluate(() => { const st = document.createElement('style'); st.id = 'mu-ferma'; st.textContent = '.top,header{position:static!important}'; document.head.appendChild(st);
      const e = document.getElementById('hc-tema-ora'); scrollTo(0, e.getBoundingClientRect().top + scrollY - 24); });
    await sleep(300);
    await segna(p, [{ sel: '#hc-tema-ora', n: 1 }, { sel: '#hc-t-aula .hc-tema-scelta', n: 2 }, { sel: '#hc-t-aula a[href*="prova="]', n: 3 }, { sel: '.hc-temi-salva button', n: 4 }]);
    await p.screenshot({ path: path.join(OUT, '43-tema.png') });
    await togli(p);
    console.log('43-tema');
  }
  if (process.env.SOLO_TEMA === '1') {
    await br.close();
    cp.execFileSync('python3', ['-I', '-c', 'import sys\nfrom PIL import Image\nim = Image.open(sys.argv[1]).convert("RGB")\nw = min(1200, im.width)\nim = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)\nim.save(sys.argv[2], "JPEG", quality=55, optimize=True)', path.join(OUT, '43-tema.png'), path.join(USCITA, '43-tema.jpg')]);
    console.log('scritta 43-tema.jpg'); return;
  }
  if (process.env.SOLO_FINESTRA === '1') {
    await br.close();
    cp.execFileSync('python3', ['-I', '-c', 'import sys\nfrom PIL import Image\nim = Image.open(sys.argv[1]).convert("RGB")\nw = min(1200, im.width)\nim = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)\nim.save(sys.argv[2], "JPEG", quality=55, optimize=True)', path.join(OUT, '43-finestra.png'), path.join(USCITA, '43-finestra.jpg')]);
    console.log('scritta 43-finestra.jpg'); return;
  }
  if (!SOLO) {
  await p.goto(B + '/hubble/', { waitUntil: 'networkidle' }); await sleep(500);
  await foto(p, '43-riepilogo', '.hc-art h1', '.hc-dafare', [
    { sel: '#hc-n-tot', n: 1 }, { sel: '#hc-n-rossi', n: 2 }, { sel: '#hc-n-agg', n: 3 }, { sel: '#hc-riep-oltre', n: 4 }, { sel: '.hc-dafare-elenco > li', n: 5 }, { sel: '.hc-df-form button', n: 6 }]);
  await foto(p, '43-grafici', '#hc-gr-t', '#hc-g-cert', [{ sel: '#hc-g-stato', n: 1 }, { sel: '#hc-g-versioni', n: 2 }, { sel: '#hc-g-online .hc-g-grande', n: 3 }, { sel: '#hc-g-online details summary', n: 4 }]);
  await p.goto(B + '/hubble/siti/?f=aggiornare', { waitUntil: 'networkidle' }); await sleep(300);
  for (const n of ['Agriturismo Le Querce', 'B&B Il Glicine', 'Studio Dentistico Bianchi']) await p.check(`.hc-sel input[value="${sid(n)}"]`);
  await foto(p, '43-siti', '.hc-art h1', '.hc-siti > li:nth-child(2)', [{ sel: '.hc-filtri', n: 1 }, { sel: '.hc-cerca', n: 2 }, { sel: '.hc-sel-tutti', n: 3 }, { sel: '.hc-siti > li:nth-child(1) .hc-sel', n: 4 }, { sel: '#hc-agg-sel', n: 5 }, { sel: '#hc-agg-tutti', n: 6 }]);
  await p.click('#hc-agg-sel'); await p.waitForSelector('#hc-dialogo[open]'); await sleep(300);
  const d = await p.locator('#hc-dialogo').boundingBox();
  await segna(p, [{ sel: '#hc-dialogo .hc-dialogo-siti', n: 1 }, { sel: '#hc-dialogo [data-hc-ok]', n: 2 }]);
  await p.screenshot({ path: path.join(OUT, '43-conferma.png'), clip: { x: Math.max(0, d.x - 30), y: Math.max(0, d.y - 30), width: Math.min(1200, d.width + 60), height: d.height + 60 } });
  await togli(p); console.log('43-conferma');
  await p.keyboard.press('Escape');
  await p.goto(B + `/hubble/siti/?lancio=${lid}`, { waitUntil: 'networkidle' }); await sleep(500);
  await foto(p, '43-lancio', '#hc-lancio', '#hc-lancio', [{ sel: '#hc-lancio-frase', n: 1 }, { sel: '.hc-lr-attesa .hc-lr-stato', n: 2 }, { sel: '#hc-riprova button', n: 3 }]);
  // Per il sito di plumeCMS: il Riepilogo a 2x, ridotto a 1440 px.
  const p2 = await (await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 2 })).newPage();
  await entra(p2);
  await p2.goto(B + '/hubble/', { waitUntil: 'networkidle' }); await sleep(500);
  await foto(p2, 'console-riepilogo', '.hc-art h1', '#hc-g-versioni', [], 1280);
  }
  // 2.59.0: lo spazio e la pulizia sicura.
  const MB = 1048576;
  const spazio = (lib) => JSON.stringify({ quando: Math.floor(Date.now() / 1000) - 5400, db_byte: 48 * MB, db_tabelle: 71,
    tabelle_top: [['editor_versioni', 21], ['stat_visite', 9], ['newsletter_eventi', 6], ['pages', 4], ['sicurezza_log', 3]].map(([nome, m]) => ({ nome, byte: m * MB })),
    file: { uploads: 820 * MB, aggiornamenti: 340 * MB, logs: 12 * MB }, file_finito: true,
    liberabile: { byte: lib * MB, voci: [['pacchetti', 'Pacchetti di aggiornamento già applicati', 24], ['snapshot', 'Snapshot oltre gli ultimi 3', lib - 55], ['log', 'Log vecchi', 9], ['registri', 'Righe vecchie dei registri', 4], ['versioni', 'Versioni vecchie dell\'editor', 18], ['ottimizza', 'Ottimizza le tabelle (stima)', 31]].map(([id, titolo, m]) => ({ id, titolo, byte: m * MB, n: 1, stima: id === 'ottimizza' })), bloccata: '' },
    ultima_pulizia: null });
  for (const [n, lib] of [['Ferramenta Colombo', 296], ['Pasticceria Dolce Vita', 132], ['Officina Rinaldi', 61]])
    cli('esegui', `UPDATE {p}hc_siti SET versione = '2.59.0', rapporto = JSON_SET(rapporto, '$.versione', '2.59.0', '$.spazio', CAST('${spazio(lib).replace(/'/g, "''")}' AS JSON)) WHERE sito_id = '${sid(n)}'`);
  await p.goto(B + `/hubble/sito/${sid('Ferramenta Colombo')}/#spazio`, { waitUntil: 'networkidle' }); await sleep(300);
  await foto(p, '43-spazio', '#spazio', '#spazio', [{ sel: '#spazio .hc-numeri', n: 1 }, { sel: '#spazio .hc-spazio-tabelle', n: 2 }, { sel: '#spazio .hc-spazio-voci', n: 3 }, { sel: '#hc-pulisci-sito button', n: 4 }]);
  await p.goto(B + '/hubble/siti/', { waitUntil: 'networkidle' }); await sleep(300);
  for (const n of ['Ferramenta Colombo', 'Pasticceria Dolce Vita', 'Officina Rinaldi']) await p.check(`.hc-sel input[value="${sid(n)}"]`);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-pul-sel')]); await sleep(300);
  await foto(p, '43-pulisci', '.hc-art h1', '#hc-pulisci-ok', [{ sel: '#hc-conferma-siti', n: 1 }, { sel: '#hc-conferma-totale', n: 2 }, { sel: '#hc-pulisci-ok', n: 3 }]);
  await br.close();
  const conv = (da, a, largo, fmt, q) => cp.execFileSync('python3', ['-I', '-c', 'import sys\nfrom PIL import Image\nim = Image.open(sys.argv[1]).convert("RGB")\nw = min(int(sys.argv[3]), im.width)\nim = im.resize((w, round(im.height * w / im.width)), Image.LANCZOS)\nim.save(sys.argv[2], sys.argv[4], quality=int(sys.argv[5]), optimize=True)', da, a, String(largo), fmt, String(q)]);
  for (const n of (process.env.SOLO_SPAZIO === '1' ? [] : ['43-riepilogo', '43-grafici', '43-siti', '43-conferma', '43-lancio']).concat(['43-spazio', '43-pulisci', '43-finestra', '43-tema'])) conv(path.join(OUT, n + '.png'), path.join(USCITA, n + '.jpg'), 1200, 'JPEG', 55);
  if (process.env.SOLO_SPAZIO !== '1') conv(path.join(OUT, 'console-riepilogo.png'), path.join(R, 'sito-plumecms/immagini/console-riepilogo.webp'), 1440, 'WEBP', 80);
  console.log('scritte in', USCITA, 'e sito-plumecms/immagini/console-riepilogo.webp');
})().catch(e => { console.error(e); process.exit(2); });
