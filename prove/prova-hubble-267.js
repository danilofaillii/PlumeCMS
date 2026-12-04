// Hubble 2.67.0: il tema del tecnico. Con una console vera e i siti finti scritti nel suo database (semina-riepilogo, indirizzi chiusi):
//  - Account > "Il tuo tema" porta a /hubble/tema/: le carte di tutti i temi della cartella temi/ più "Quello di partenza", con anteprima,
//    nome, descrizione e i quattro colori; "Guarda come viene" (?prova=) mostra la console col tema senza salvarlo;
//  - scelta con un clic sulla carta e "Usa il tema scelto": salvato nella colonna hc_account.tema, messaggio, carta "In uso";
//  - l'aspetto cambia in Riepilogo, Siti, dettaglio del sito e rapporto del mese (fondo e testo del tema, <style id="hc-tema">);
//  - il cliente vede il tema del tecnico che lo ha invitato, non può sceglierlo (pagina 403), le pagine pubbliche restano senza tema;
//  - "Quello di partenza" torna identico: stesso HTML (tolti gettoni e ?v=) e stessi colori calcolati di prima della scelta;
//  - contrasto misurato nel browser con ogni tema su Riepilogo e dettaglio del sito: ogni testo almeno 4,5 a 1 (3 a 1 i titoli grandi),
//    i segni dei semafori (rosso, giallo, verde) almeno 3 a 1 sul loro fondo e diversi fra loro;
//  - 390 e 768 px senza scorrimento di lato nella pagina dei temi, bersagli di 44 px.
//
// uso: node prove/prova-hubble-267.js <base console> <cartella console>
// Prima: la console installata dallo zip della console con l'addon hubble acceso e CMS_HUBBLE_CONSOLE_PROVA nel config (vedi prove/LEGGIMI.md).
// Lascia dati di prova (account @hubble-267p.it). FOTO=<cartella> salva le schermate.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta, pagina } = require('./addon-a-comune');

const [BC, DC] = process.argv.slice(2);
if (!DC) { console.error('uso: node prove/prova-hubble-267.js <base console> <cartella console>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const B = BC.replace(/\/+$/, '');
const CCLI = path.join(__dirname, 'hubble-console-cli.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CCLI, DC, ...a.map(String)], { encoding: 'utf8', timeout: 120000, env: { ...process.env, HTTP_HOST: new URL(B).host } }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const q = sql => String(cli('uno', sql));
const PW = 'Console-Hubble-267-Prova';
const DOM = '@hubble-267p.it';
const T1 = 'tecnico1' + DOM, T2 = 'tecnico2' + DOM, CL = 'cliente1' + DOM;
const sleep = ms => new Promise(r => setTimeout(r, ms));
const tema = e => q(`SELECT tema FROM {p}hc_account WHERE email = '${e}'`);

async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(q(`SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
}
async function entra(p, email) {
  await p.goto(B + '/hubble/accedi/', { waitUntil: 'networkidle' });
  await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-accedi button[type=submit]')]);
  if (p.url().includes('/hubble/codice/')) {
    await p.fill('#hc-codice', await codice(email));
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-form-codice button[type=submit]')]);
  }
}
const vai = (p, u) => p.goto(B + u, { waitUntil: 'networkidle' });
const foto = async (p, n) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, n + '.png'), fullPage: true }); };
// L'HTML della pagina senza le parti che cambiano a ogni richiesta (gettoni, ?v=, nonce, minuti passati).
const norm = t => t.replace(/name="_ht" value="[a-f0-9]+"/g, '_ht').replace(/\?v=\d+/g, '?v=X').replace(/nonce="[^"]+"/g, 'nonce')
  .replace(/\d+ (minut|second|or)[a-z]*|alle \d\d:\d\d|\d\d:\d\d/g, 'T');
const colori = p => p.evaluate(() => {
  const g = e => e ? getComputedStyle(e) : null;
  const b = g(document.body), h = g(document.querySelector('main h1')), a = g(document.querySelector('.hc-barra a'));
  return [b.backgroundColor, b.backgroundImage, b.color, h && h.color, a && a.color, b.fontFamily].join('|');
});

// Misura nel browser: ogni testo visibile dentro <main> contro il suo fondo (le trasparenze composte salendo nei genitori, le sfumature
// dei pulsanti con ogni colore della sfumatura), e i segni dei semafori.
const misura = p => p.evaluate(() => {
  const rgba = c => { const m = String(c).match(/rgba?\(([^)]+)\)/); if (!m) return null; const v = m[1].split(/[ ,/]+/).filter(Boolean).map(Number); return [v[0], v[1], v[2], v.length > 3 ? v[3] : 1]; };
  const sopra = (f, s) => [0, 1, 2].map(i => s[i] * s[3] + f[i] * (1 - s[3])).concat(1);
  const lum = c => { const t = c.slice(0, 3).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * t[0] + 0.7152 * t[1] + 0.0722 * t[2]; };
  const ctr = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
  const strati = el => { // dal più vicino al più lontano: elenco di elenchi di colori (una sfumatura = più colori)
    const out = []; let e = el;
    while (e && e.nodeType === 1) {
      const cs = getComputedStyle(e);
      const im = cs.backgroundImage && cs.backgroundImage !== 'none' && /gradient/.test(cs.backgroundImage) ? (cs.backgroundImage.match(/rgba?\([^)]+\)/g) || []).map(rgba) : [];
      const bc = rgba(cs.backgroundColor);
      if (im.length) out.push(im.map(c => bc && bc[3] > 0 ? sopra(bc, c) : c));
      else if (bc && bc[3] > 0) out.push([bc]);
      if (out.length && out[out.length - 1].every(c => c[3] >= 1)) break;
      e = e.parentElement;
    }
    return out;
  };
  const fondi = el => { // tutti i fondi possibili (una sfumatura dà più fondi)
    let f = [[255, 255, 255, 1]];
    for (const st of strati(el).reverse()) { const n = []; for (const x of f) for (const c of st) n.push(sopra(x, c)); f = n.slice(0, 40); }
    return f;
  };
  const vede = el => { const r = el.getBoundingClientRect(); if (r.width < 1 || r.height < 1) return false; for (let e = el; e && e.nodeType === 1; e = e.parentElement) { const cs = getComputedStyle(e); if (cs.visibility === 'hidden' || cs.display === 'none' || +cs.opacity === 0 || cs.clip === 'rect(0px, 0px, 0px, 0px)' || e.getAttribute('aria-hidden') === 'true') return false; } return true; };
  const male = []; let n = 0;
  for (const el of document.querySelectorAll('main *')) {
    if (!vede(el) || ['SCRIPT', 'STYLE', 'svg', 'path', 'OPTION'].includes(el.tagName)) continue;
    if (![...el.childNodes].some(x => x.nodeType === 3 && x.textContent.trim().length > 0)) continue;
    const cs = getComputedStyle(el);
    if (el.disabled || el.closest('[disabled]')) continue;
    const t = rgba(cs.color); if (!t || t[3] === 0) continue; // testo con la sfumatura dentro le lettere: si salta
    const px = parseFloat(cs.fontSize), grande = px >= 24 || (px >= 18.66 && +cs.fontWeight >= 700);
    const soglia = grande ? 3 : 4.5;
    let peggio = 99;
    for (const f of fondi(el)) peggio = Math.min(peggio, ctr(t[3] < 1 ? sopra(f, t) : t, f));
    n++;
    if (peggio < soglia - 0.01) male.push(`${el.tagName.toLowerCase()}.${String(el.className).slice(0, 30)} "${el.textContent.trim().slice(0, 30)}" ${peggio.toFixed(2)}<${soglia}`);
  }
  const segni = {};
  for (const k of ['ok', 'attenzione', 'errore']) {
    const el = document.querySelector('main .hc-segno.hc-' + k); if (!el) continue;
    const c = rgba(getComputedStyle(el).color);
    segni[k] = { c, min: Math.min(...fondi(el.parentElement).map(f => ctr(c, f))) };
  }
  const k = Object.keys(segni);
  const tinta = c => { const [r, g, b] = c.slice(0, 3).map(v => v / 255), M = Math.max(r, g, b), m = Math.min(r, g, b), d = M - m; if (!d) return -1;
    const h = M === r ? ((g - b) / d) % 6 : M === g ? (b - r) / d + 2 : (r - g) / d + 4; return (h * 60 + 360) % 360; };
  const diversi = k.every((x, i) => k.every((y, j) => { if (i >= j) return true; const a = tinta(segni[x].c), b = tinta(segni[y].c); if (a < 0 || b < 0) return false; const d = Math.abs(a - b); return Math.min(d, 360 - d) >= 20; }));
  return { n, male, segni: Object.fromEntries(k.map(x => [x, +segni[x].min.toFixed(2)])), tinte: k.map(x => Math.round(tinta(segni[x].c))), diversi };
});

(async () => {
  cli('accendi');
  cli('esegui', `DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE s FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
  for (const [e, r] of [[T1, 'tecnico'], [T2, 'tecnico'], [CL, 'cliente']]) cli('crea', e, r, PW);
  const semi = cli('semina-riepilogo', T1, 'A');
  cli('semina-riepilogo', T2, 'B');
  const SID = Array.isArray(semi) && semi.length ? semi[0].sito_id : '';
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = 'http://127.0.0.1:9' WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${SID}'`);
  ok('(preparazione) due tecnici con i siti seminati e un cliente', SID !== '' && tema(T1) === '', SID);
  ok('la colonna hc_account.tema c\'è (VARCHAR 40, vuota di partenza)', /^varchar\(40\)$/i.test(q("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{p}hc_account' AND COLUMN_NAME = 'tema'".replace('{p}', String(cli('codice-console', 'return DB_PREFIX;'))))));
  const temiDir = path.join(DC, 'temi');
  const TEMI = fs.readdirSync(temiDir).filter(d => /^[a-z0-9-]+$/.test(d) && fs.existsSync(path.join(temiDir, d, 'tema.json')) && fs.existsSync(path.join(temiDir, d, 'stile.json'))).sort();
  const nomi = Object.fromEntries(TEMI.map(t => [t, JSON.parse(fs.readFileSync(path.join(temiDir, t, 'tema.json'), 'utf8')).nome || t]));
  const SCELTO = TEMI.includes('aula') ? 'aula' : TEMI[0];
  const PAGINE = { riepilogo: '/hubble/', siti: '/hubble/siti/', sito: '/hubble/sito/' + SID + '/', rapporto: '/hubble/sito/' + SID + '/rapporto/' };

  const br = await chromium.launch();
  const p = await pagina(br, err);
  await entra(p, T1);
  // Prima della scelta: HTML e colori di partenza.
  const prima = {};
  for (const [n, u] of Object.entries(PAGINE)) {
    const r = await vai(p, u);
    prima[n] = { html: norm(await r.text()), col: await colori(p) };
    ok(`${n}: senza tema scelto niente <style id="hc-tema">`, await p.locator('style#hc-tema').count() === 0);
  }

  // Account > Il tuo tema
  await vai(p, '/hubble/account/');
  ok('Account: la sezione "Il tuo tema" con "Quello di partenza"', await p.locator('#hc-tuo-tema').count() === 1 && /Quello di partenza/.test(await p.locator('#hc-tuo-tema').innerText()));
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-scegli-tema')]);
  ok('"Scegli il tema" apre /hubble/tema/', p.url().endsWith('/hubble/tema/'), p.url());
  const carte = await p.locator('.hc-temi > li.hc-tema-carta').count();
  ok(`una carta per ogni tema della cartella più quella di partenza (${TEMI.length + 1})`, carte === TEMI.length + 1, [carte, TEMI.length]);
  ok('"Quello di partenza" è la prima carta, scelta e "In uso"', await p.locator('.hc-temi > li').first().getAttribute('id') === 'hc-t-partenza' && await p.locator('#hc-t-partenza input[name=tema]').isChecked() && await p.locator('#hc-t-partenza').evaluate(e => e.classList.contains('hc-tema-in-uso')));
  for (const im of await p.locator('.hc-tema-carta img').all()) await im.scrollIntoViewIfNeeded();
  await p.waitForLoadState('networkidle');
  await p.evaluate(() => window.scrollTo(0, 0));
  const immagini = await p.locator('.hc-tema-carta img').evaluateAll(l => l.map(i => i.complete && i.naturalWidth > 0));
  ok('ogni carta di un tema ha la sua anteprima caricata', immagini.length === TEMI.length && immagini.every(Boolean), [immagini.length, immagini.filter(x => !x).length]);
  ok('ogni carta ha il nome del tema e i quattro colori', (await Promise.all(TEMI.map(async t => (await p.locator('#hc-t-' + t).innerText()).includes(nomi[t]) && await p.locator(`#hc-t-${t} .hc-tt-4`).count() === 1))).every(Boolean));
  const rr = await p.locator('.hc-tema-carta input[type=radio]').evaluateAll(l => l.map(i => i.value));
  ok('i valori delle carte sono solo nomi di tema (o "partenza")', rr.every(v => v === 'partenza' || /^[a-z0-9-]+$/.test(v)) && !rr.some(v => v.includes('/')), rr.slice(0, 5));
  await foto(p, 'temi-1280');

  // Guarda come viene (senza salvare)
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click(`#hc-t-${SCELTO} a[href*="prova="]`)]);
  ok('"Guarda come viene": la banda di prova e il tema applicato, non salvato', await p.locator('#hc-tema-prova').count() === 1 && await p.locator('style#hc-tema').getAttribute('data-tema') === SCELTO && tema(T1) === '');
  await vai(p, '/hubble/');
  ok('dopo la prova la console resta com\'era', await p.locator('style#hc-tema').count() === 0);

  // Scelta e salvataggio con il clic sulla carta
  await vai(p, '/hubble/tema/');
  await p.locator(`#hc-t-${SCELTO} label`).first().click();
  ok('il clic sulla carta sceglie il tema', await p.locator(`#hc-t-${SCELTO} input[name=tema]`).isChecked());
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-temi button[type=submit]')]);
  ok('"Usa il tema scelto": salvato nel database', tema(T1) === SCELTO, tema(T1));
  ok('messaggio "Fatto" e la carta "In uso" è quella scelta', /il tema è salvato/.test(await p.locator('main').innerText()) && await p.locator(`#hc-t-${SCELTO}`).evaluate(e => e.classList.contains('hc-tema-in-uso')) && (await p.locator('#hc-tema-ora').innerText()) === nomi[SCELTO]);
  const stile = JSON.parse(fs.readFileSync(path.join(temiDir, SCELTO, 'stile.json'), 'utf8'));
  const fondoTema = String((stile.colori && stile.colori.sistema && stile.colori.sistema.sfondo) || '').toLowerCase();
  for (const [n, u] of Object.entries(PAGINE)) {
    await vai(p, u);
    const c = await colori(p);
    ok(`${n}: l'aspetto cambia con il tema (style#hc-tema, colori diversi da quelli di partenza)`, await p.locator('style#hc-tema').getAttribute('data-tema') === SCELTO && c !== prima[n].col, [c, prima[n].col]);
    await foto(p, 'tema-' + n);
  }
  await vai(p, '/hubble/');
  const bgOra = await p.evaluate(() => { const c = getComputedStyle(document.body).backgroundColor.match(/\d+/g).slice(0, 3).map(Number); return '#' + c.map(v => v.toString(16).padStart(2, '0')).join(''); });
  ok('il fondo della console è quello del tema (stile.json)', !/^#[0-9a-f]{6}$/.test(fondoTema) || bgOra === fondoTema, [bgOra, fondoTema]);
  ok('nessun foglio del tema del sito della console sopra il tema scelto', await p.locator('link[href*="/temi/"][rel=stylesheet]').count() === 0);

  // Il cliente
  const pc = await pagina(br, err);
  await entra(pc, CL);
  await vai(pc, '/hubble/');
  ok('il cliente vede il tema del suo tecnico', await pc.locator('style#hc-tema').getAttribute('data-tema').catch(() => '') === SCELTO);
  await vai(pc, PAGINE.sito);
  ok('il cliente vede il tema anche nel dettaglio del sito', await pc.locator('style#hc-tema').getAttribute('data-tema').catch(() => '') === SCELTO);
  await vai(pc, '/hubble/account/');
  ok('nell\'account del cliente non c\'è "Il tuo tema"', await pc.locator('#hc-tuo-tema, #hc-scegli-tema').count() === 0);
  const rc = await vai(pc, '/hubble/tema/');
  ok('il cliente apre /hubble/tema/: 403 senza carte', rc.status() === 403 && await pc.locator('.hc-tema-carta').count() === 0, rc.status());
  await pc.close();
  // L'altro tecnico e le pagine pubbliche
  const p2 = await pagina(br, err);
  await entra(p2, T2);
  await vai(p2, '/hubble/');
  ok('un altro tecnico non vede il tema del primo', await p2.locator('style#hc-tema').count() === 0);
  await p2.close();
  await vai(p, '/hubble/cos-e/');
  ok('la presentazione resta senza tema anche per chi ha scelto un tema', await p.locator('style#hc-tema').count() === 0);

  // Contrasto con ogni tema (e con quello di partenza)
  const tutti = [''].concat(TEMI);
  let maleTot = 0;
  for (const t of tutti) {
    cli('esegui', `UPDATE {p}hc_account SET tema = '${t}' WHERE email = '${T1}'`);
    const esiti = [];
    for (const u of ['/hubble/', PAGINE.sito]) {
      await vai(p, u);
      esiti.push(await misura(p));
    }
    const male = esiti.flatMap(x => x.male), segni = esiti.map(x => x.segni);
    const segniOk = segni.every(x => Object.values(x).every(v => v >= 2.99)) && esiti.every(x => x.diversi) && Object.keys(segni[1]).length === 3;
    maleTot += male.length;
    if (t === '') { console.log(`nota: quello di partenza (non toccato, resta identico): ${male.length} testi sotto la soglia, ${[...new Set(male.map(m => m.replace(/ [0-9.]+<.*/, '')))].slice(0, 4).join('; ')}`); ok('quello di partenza: semafori almeno 3 a 1 e diversi', segniOk, segni); continue; }
    ok(`contrasto con ${t || 'quello di partenza'}: ${esiti.reduce((a, x) => a + x.n, 0)} testi almeno 4,5 a 1 (3 i grandi), semafori almeno 3 a 1 e diversi`, male.length === 0 && segniOk, { male: male.slice(0, 4), segni });
  }

  // Torna a quello di partenza: identico
  cli('esegui', `UPDATE {p}hc_account SET tema = '${SCELTO}' WHERE email = '${T1}'`);
  await vai(p, '/hubble/tema/');
  await p.locator('#hc-t-partenza label').first().click();
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('#hc-temi button[type=submit]')]);
  ok('"Quello di partenza" salvato: colonna vuota', tema(T1) === '', tema(T1));
  for (const [n, u] of Object.entries(PAGINE)) {
    const r = await vai(p, u);
    const html = norm(await r.text()), c = await colori(p);
    if (html !== prima[n].html && process.env.DIFF) { fs.writeFileSync(process.env.DIFF + '/' + n + '-prima.html', prima[n].html); fs.writeFileSync(process.env.DIFF + '/' + n + '-dopo.html', html); }
    ok(`${n}: con quello di partenza identica a prima (HTML e colori)`, html === prima[n].html && c === prima[n].col, html === prima[n].html ? c : 'HTML diverso');
  }

  // Telefono
  for (const w of [390, 768]) {
    await p.setViewportSize({ width: w, height: 900 });
    await vai(p, '/hubble/tema/');
    const largo = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok(`a ${w} px la pagina dei temi non scorre di lato`, largo <= 1, largo);
    const bassi = await p.evaluate(() => [...document.querySelectorAll('.hc-tema-prova, .hc-temi-salva button, .hc-tema-scelta')].filter(e => e.getBoundingClientRect().height < 44).length);
    ok(`a ${w} px "Guarda come viene", le carte e "Usa il tema scelto" sono alti almeno 44 px`, bassi === 0, bassi);
    if (w === 390) await foto(p, 'temi-390');
  }
  await br.close();
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
