// Hubble 2.71.0: la licenza dell'account (siti in più, marchio dell'agenzia) e il marchio dell'agenzia per i clienti del tecnico.
// Con una console vera (zip della console, CMS_HUBBLE_CONSOLE_PROVA) e il sito ufficiale finto (prove/ufficiale-hubble-finto.php), che la
// prova accende da sé sulla porta data e che risponde con licenze firmate da una chiave di PROVA (prove/licenze-cli.php chiave-nuova):
// la chiave pubblica di prova la mette nella console di prova (licenze-cli.php metti-pubblica), mai nel repository.
//  - senza licenza: 3 siti, la pagina Licenze con "Nessuna licenza", Acquista e Chiedi una prova verso il sito ufficiale (tipo, account,
//    console, blocco; l'attesa segnata; senza gettone niente), il giro quotidiano che chiede per chi ha un acquisto aperto, il cliente 403;
//  - siti in più: "Controlla adesso", il quarto sito collegabile, i siti ridotti tornano completi, "Acquista siti in più" accanto a
//    "Chiedi più siti", la colonna Licenza nel pannello dell'amministratore, "Incolla una licenza" con i rifiuti (altro account, altra
//    console, licenza di un sito, firma falsa, più vecchia);
//  - marchio: il tecnico salva nome, logo, colore e sito; il cliente vede l'agenzia (barra, titolo, occhiello, piede, colori misurati,
//    testata del sito nascosta) in Riepilogo, Siti, dettaglio e rapporto, al telefono senza scorrere di lato, nell'invito (pagina ed
//    email) e nel rapporto del mese (pagina ed email); il tecnico ha la striscia e l'anteprima; senza blocco valori salvati e non applicati;
//  - scaduta: torna Hubble, i valori restano, il limite torna e i siti in più diventano ridotti, un'email al tecnico una volta sola;
//  - prova: "Licenza di prova", niente tolleranza alla scadenza;
//  - omaggio: "Licenza omaggio" senza data, niente Acquista per i blocchi in omaggio, "Omaggio" per un sito collegato.
//
// uso: node prove/prova-hubble-271.js <base console> <cartella console> <porta ufficiale finto> <porta smtp> <cartella di lavoro>
// Amministratore della console: quello di prova-install.js. Lascia dati di prova (account @hubble-271p.it). FOTO=<cartella> salva le schermate.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), cp = require('child_process');
const { conta, pagina, entraPannello, postaFinta, posta, largo } = require('./addon-a-comune');

const [BC, DC, PU, PS, LAV] = process.argv.slice(2);
if (!LAV) { console.error('uso: node prove/prova-hubble-271.js <base console> <cartella console> <porta ufficiale finto> <porta smtp> <cartella di lavoro>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const FOTO = process.env.FOTO || '';
if (FOTO) fs.mkdirSync(FOTO, { recursive: true });
const B = BC.replace(/\/+$/, '');
const CCLI = path.join(__dirname, 'hubble-console-cli.php');
const LCLI = path.join(__dirname, 'licenze-cli.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CCLI, DC, ...a.map(String)], { encoding: 'utf8', timeout: 120000, env: { ...process.env, HTTP_HOST: new URL(B).host } }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const q = sql => String(cli('uno', sql));
const php = c => cli('codice-console', c);
const PW = 'Console-Hubble-271-Prova';
const DOM = '@hubble-271p.it';
const T1 = 'agenzia1' + DOM, T2 = 'tecnico2' + DOM, T3 = 'omaggio3' + DOM, T4 = 'prova4' + DOM, CL = 'cliente1' + DOM, CL2 = 'cliente2' + DOM, NUOVO = 'nuovo.cliente' + DOM;
const CONSOLE = '127.0.0.1';
const AG = 'Agenzia Rossi Web';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const UFF = path.join(LAV, 'ufficiale'), POSTA = path.join(LAV, 'posta');
const sha1 = t => require('crypto').createHash('sha1').update(t).digest('hex');
const chiave = JSON.parse(cp.execFileSync('php', [LCLI, '-', 'chiave-nuova'], { encoding: 'utf8' }).trim());
const firma = d => cp.execFileSync('php', [LCLI, '-', 'firma-con', chiave.segreta, JSON.stringify(d)], { encoding: 'utf8' }).trim();
const falsa = d => cp.execFileSync('php', [LCLI, '-', 'firma-falsa', JSON.stringify(d)], { encoding: 'utf8' }).trim();
let nEmessa = 0;
const lic = (acc, x = {}) => ({ v: 1, tipo: 'hubble', id: 'HUB-' + sha1(acc).slice(0, 6), account: acc, console: CONSOLE, blocchi: ['hubble_siti', 'hubble_marchio'], siti_extra: 5,
  scade: '2027-12-31', emessa: `2026-12-04 10:${String(nEmessa++).padStart(2, '0')}:00`, tolleranza_giorni: 14, ...x });
const pubblica = (acc, testo) => fs.writeFileSync(path.join(UFF, 'lic-' + sha1(acc + '|' + CONSOLE) + '.txt'), testo);
const richieste = () => { try { return fs.readFileSync(path.join(UFF, 'richieste.log'), 'utf8').trim().split('\n').filter(Boolean).map(r => JSON.parse(r)); } catch (e) { return []; } };
const col = (e, c) => q(`SELECT ${c} FROM {p}hc_account WHERE email = '${e}'`);

async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(q(`SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
}
const vai = (p, u) => p.goto(B + u, { waitUntil: 'networkidle' });
const invia = (p, sel) => Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click(sel)]);
async function entra(p, email) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', PW);
  await invia(p, '#hc-accedi button[type=submit]');
  if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-form-codice button[type=submit]'); }
}
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').trim();
const tc = async (p, sel) => (await p.locator(sel).first().textContent().catch(() => '') || '').replace(/\s+/g, ' ').trim();
const foto = async (p, n) => { if (FOTO) await p.screenshot({ path: path.join(FOTO, n + '.png'), fullPage: true }); };
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const f = new URLSearchParams();
    for (const [k, v] of campi) f.append(k, v);
    const r = await fetch(u, { method: 'POST', body: f, credentials: 'include' });
    return { status: r.status, url: r.url, body: await r.text() };
  }, { u: B + u, campi });
}
// Il From delle email (nome riletto dalla parola codificata), per i messaggi di posta finta.
const mittenti = () => (fs.existsSync(POSTA) ? fs.readdirSync(POSTA) : []).filter(f => f.endsWith('.eml')).sort((a, b) => parseInt(a) - parseInt(b))
  .map(f => { const t = fs.readFileSync(path.join(POSTA, f), 'utf8').split(/\r?\n\r?\n/)[0].replace(/\r?\n[ \t]+/g, ' '); const m = t.match(/^From:[ \t]*(.*)$/mi); return m ? m[1].replace(/=\?UTF-8\?B\?([^?]+)\?=/gi, (_, b) => Buffer.from(b, 'base64').toString('utf8')) : ''; });
async function aspetta(da, filtro) {
  for (let i = 0; i < 60; i++) { const m = posta(POSTA).map((x, j) => ({ ...x, from: mittenti()[j] || '' })).slice(da).filter(filtro); if (m.length) return m[m.length - 1]; await sleep(250); }
  return null;
}

// Il contrasto nel browser (come prova-hubble-267.js): ogni testo visibile dentro <main> contro il suo fondo.
const misura = p => p.evaluate(() => {
  const rgba = c => { const m = String(c).match(/rgba?\(([^)]+)\)/); if (!m) return null; const v = m[1].split(/[ ,/]+/).filter(Boolean).map(Number); return [v[0], v[1], v[2], v.length > 3 ? v[3] : 1]; };
  const sopra = (f, s) => [0, 1, 2].map(i => s[i] * s[3] + f[i] * (1 - s[3])).concat(1);
  const lum = c => { const t = c.slice(0, 3).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * t[0] + 0.7152 * t[1] + 0.0722 * t[2]; };
  const ctr = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
  const strati = el => {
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
  const fondi = el => { let f = [[255, 255, 255, 1]]; for (const st of strati(el).reverse()) { const n = []; for (const x of f) for (const c of st) n.push(sopra(x, c)); f = n.slice(0, 40); } return f; };
  const vede = el => { const r = el.getBoundingClientRect(); if (r.width < 1 || r.height < 1) return false; for (let e = el; e && e.nodeType === 1; e = e.parentElement) { const cs = getComputedStyle(e); if (cs.visibility === 'hidden' || cs.display === 'none' || +cs.opacity === 0 || e.getAttribute('aria-hidden') === 'true') return false; } return true; };
  const male = []; let n = 0;
  for (const el of document.querySelectorAll('main *')) {
    if (!vede(el) || ['SCRIPT', 'STYLE', 'svg', 'path', 'OPTION'].includes(el.tagName)) continue;
    if (![...el.childNodes].some(x => x.nodeType === 3 && x.textContent.trim().length > 0)) continue;
    if (el.disabled || el.closest('[disabled]')) continue;
    const cs = getComputedStyle(el);
    const t = rgba(cs.color); if (!t || t[3] === 0) continue;
    const px = parseFloat(cs.fontSize), grande = px >= 24 || (px >= 18.66 && +cs.fontWeight >= 700);
    const soglia = grande ? 3 : 4.5;
    let peggio = 99;
    for (const f of fondi(el)) peggio = Math.min(peggio, ctr(t[3] < 1 ? sopra(f, t) : t, f));
    n++;
    if (peggio < soglia - 0.01) male.push(`${el.tagName.toLowerCase()}.${String(el.className).slice(0, 30)} "${el.textContent.trim().slice(0, 30)}"`);
  }
  return { n, male };
});
const chiaviMale = m => [...new Set(m.map(x => x.replace(/ "[^"]*"$/, '')))];

(async () => {
  // === 0. Preparazione
  fs.rmSync(LAV, { recursive: true, force: true }); fs.mkdirSync(UFF, { recursive: true }); fs.mkdirSync(POSTA, { recursive: true });
  const uff = cp.spawn('php', ['-S', '127.0.0.1:' + PU, path.join(__dirname, 'ufficiale-hubble-finto.php')], { stdio: 'ignore', detached: true, env: { ...process.env, UFH_DIR: UFF } });
  const smtp = cp.spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), PS, POSTA], { stdio: 'ignore', detached: true });
  await sleep(900);
  cli('accendi');
  cp.execFileSync('php', [LCLI, DC, 'metti-pubblica', chiave.pubblica]);
  cli('config', 'CMS_AGGIORNAMENTI_URL', 'http://127.0.0.1:' + PU);
  cli('config', 'CMS_AGGIORNAMENTI_HTTP_PROVA', 'true');
  await sleep(3000);
  for (const t of ['hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id', 'hc_sessioni x JOIN {p}hc_account a ON a.id = x.account_id', 'hc_siti x JOIN {p}hc_account a ON a.id = x.tecnico_id'])
    cli('esegui', `DELETE x FROM {p}${t} WHERE a.email LIKE '%${DOM}'`);
  cli('esegui', `DELETE FROM {p}hc_account WHERE email LIKE '%${DOM}'`);
  cli('esegui', `DELETE FROM {p}hc_token WHERE scopo = 'invito' AND dato LIKE '%${DOM}%'`);
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  for (const [e, r] of [[T1, 'tecnico'], [T2, 'tecnico'], [T3, 'tecnico'], [T4, 'tecnico'], [CL, 'cliente'], [CL2, 'cliente']]) cli('crea', e, r, PW);
  const semi = cli('semina-riepilogo', T1, 'A');
  const semi2 = cli('semina-riepilogo', T2, 'B');
  cli('esegui', `UPDATE {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id SET s.sito_url = REPLACE(s.sito_url, 'https://', 'http://127.0.0.1:9/') WHERE a.email LIKE '%${DOM}'`);
  // T1: 14 siti e il limite a mano di 3 (i 3 gratis): 11 ridotti. T2: 3 siti, limite 3.
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 3 WHERE email IN ('${T1}', '${T2}', '${T3}', '${T4}')`);
  const daTogliere = Array.isArray(semi2) ? semi2.slice(3).map(x => x.sito_id) : [];
  for (const sid of daTogliere) php(`hc_sito_togli((int)hc_sito_per_id('${sid}')['id']); return 1;`);
  const SID = Array.isArray(semi) && semi.length ? semi[0].sito_id : '';
  const ULTIMO = Array.isArray(semi) && semi.length ? semi[semi.length - 1].sito_id : '';
  const SID2 = Array.isArray(semi2) && semi2.length ? semi2[0].sito_id : '';
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${SID}'`);
  cli('esegui', `INSERT INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a JOIN {p}hc_siti s WHERE a.email = '${CL2}' AND s.sito_id = '${SID2}'`);
  // La licenza di tre siti di T1 nei loro rapporti (dalla 2.71.0 il sito la manda): omaggio, di prova, attiva; gli altri "non nota".
  const conLic = (sid, l) => php(`$s = hc_sito_per_id('${sid}'); $r = hc_rapporto($s); $r['licenza'] = hc_licenza_rapporto_pulisci(json_decode('${JSON.stringify(l)}', true)); db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET rapporto = ? WHERE id = ?')->execute([json_encode($r, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), (int)$s['id']]); return $r['licenza'];`);
  const SL = semi.map(x => x.sito_id);
  conLic(SL[0], { stato: 'attiva', blocchi: ['tutto'], scade: '2099-12-31', tolleranza_fino: '2100-01-14', prova: false, omaggio: true });
  conLic(SL[1], { stato: 'attiva', blocchi: ['white_label'], scade: '2026-12-20', tolleranza_fino: '2026-12-20', prova: true, omaggio: false });
  conLic(SL[2], { stato: 'attiva', blocchi: ['pubblico', 'automazioni'], scade: '2027-06-30', tolleranza_fino: '2027-07-14', prova: false, omaggio: false });
  ok('(preparazione) quattro tecnici, due clienti, i siti seminati e la chiave di prova nella console', SID !== '' && SID2 !== '' && q(`SELECT COUNT(*) FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email = '${T2}'`) === '3');
  ok('le colonne nuove di hc_account ci sono', q("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = CONCAT('" + String(php('return DB_PREFIX;')) + "', 'hc_account') AND COLUMN_NAME IN ('licenza','licenza_emessa','licenza_controllo','licenza_attesa','marchio_colore','marchio_sito')") === '6');
  ok('il rapporto pulito tiene della licenza del sito solo stato, blocchi, date, prova e omaggio (mai il testo firmato)',
    JSON.stringify(php(`return hc_licenza_rapporto_pulisci(['stato' => 'attiva', 'blocchi' => ['tutto', 'hubble_siti', '<b>'], 'scade' => '2027-01-01', 'testo' => 'PLUMELIC1.xyz', 'prova' => 'si', 'omaggio' => true]);`)) === JSON.stringify({ stato: 'attiva', blocchi: ['tutto'], scade: '2027-01-01', tolleranza_fino: '', prova: false, omaggio: true }));

  const br = await chromium.launch();
  const adm = await pagina(br, err);
  await entraPannello(adm, B, 'prova', 'Collaudo-Officina-2026');
  await postaFinta(adm, B, PS);
  const p = await pagina(br, err);

  // === 1. Senza licenza
  await entra(p, T2);
  let r = await vai(p, '/hubble/licenze/');
  ok('senza licenza: la pagina Licenze dice "Nessuna licenza" e 3 siti', r.status() === 200 && /Nessuna licenza/.test(await testo(p, '#hc-lic-account')) && (await testo(p, '#hc-lic-limite')) === '3');
  ok('la barra del tecnico ha la voce Licenze', await p.locator('.hc-barra a[href$="/hubble/licenze/"]').count() === 1);
  ok('i due blocchi con Acquista e Chiedi una prova, più "Acquista o rinnova"', await p.locator('#hc-acquista-hubble_siti, #hc-acquista-hubble_marchio, #hc-prova-hubble_siti, #hc-prova-hubble_marchio, #hc-acquista').count() === 5);
  ok('nessun prezzo nella pagina', !/euro|€|&euro;|\d+,\d\d/i.test(await testo(p, 'main')));
  ok('i link verso il sito ufficiale si aprono in una scheda nuova', (await p.locator('#hc-acquista-hubble_siti').getAttribute('target')) === '_blank');
  const hrefA = await p.locator('#hc-acquista-hubble_siti').getAttribute('href');
  const prima = col(T2, "IFNULL(licenza_attesa, '')");
  const senzaGettone = await vai(p, '/hubble/licenze/vai/?dove=acquista&blocco=hubble_siti&_ht=' + 'a'.repeat(40));
  ok('senza il gettone giusto si torna alla pagina e l\'attesa non si segna', p.url().endsWith('/hubble/licenze/') && col(T2, "IFNULL(licenza_attesa, '')") === prima && senzaGettone.status() === 200);
  await p.goto(new URL(hrefA.replace(/&amp;/g, '&'), B + '/').href, { waitUntil: 'networkidle' });
  const qs = new URL(p.url()).searchParams;
  ok('Acquista porta a /licenze/acquista/ del sito ufficiale con tipo hubble, account, console e blocco', p.url().startsWith('http://127.0.0.1:' + PU + '/licenze/acquista/') && qs.get('tipo') === 'hubble' && qs.get('account') === T2 && qs.get('console') === CONSOLE && qs.get('blocco') === 'hubble_siti', p.url());
  ok('dopo Acquista l\'attesa è segnata (il giro chiede la licenza per 30 giorni)', col(T2, "IFNULL(licenza_attesa, '')") !== '');
  await vai(p, '/hubble/licenze/');
  await p.goto(new URL((await p.locator('#hc-prova-hubble_marchio').getAttribute('href')).replace(/&amp;/g, '&'), B + '/').href, { waitUntil: 'networkidle' });
  ok('Chiedi una prova porta a /licenze/prova/ con il blocco del marchio', p.url().includes('/licenze/prova/') && new URL(p.url()).searchParams.get('blocco') === 'hubble_marchio' && new URL(p.url()).searchParams.get('tipo') === 'hubble');
  r = await postaForm(p, '/hubble/aggiungi/', [['_ht', await (await vai(p, '/hubble/licenze/'), ht(p))]]);
  ok('con 3 siti su 3 il quarto non si collega', r.status === 403, r.status);
  const n0 = richieste().filter(x => x.azione === 'hubble').length;
  php(`return hc_licenze_giro();`);
  const req = richieste().filter(x => x.azione === 'hubble');
  ok('il giro quotidiano chiede la licenza per chi ha un acquisto aperto (POST con console, account e installazione)', req.length > n0 && req.some(x => x.account === T2 && x.console === CONSOLE && x.metodo === 'POST' && /^[a-f0-9]{32}$/.test(x.installazione) && x.campi.join() === 'console,account,installazione_id'), req.slice(-2));
  ok('...e non per chi non ha né licenza né acquisti aperti', !req.some(x => x.account === T3));

  // === 2. Siti in più
  pubblica(T2, firma(lic(T2, { blocchi: ['hubble_siti'], siti_extra: 2 })));
  await vai(p, '/hubble/licenze/');
  await invia(p, '#hc-controlla');
  ok('"Controlla adesso": la licenza arriva e la pagina la dice', /Licenza aggiornata/.test(await testo(p, '.hc-ok')) && /Attiva/.test(await testo(p, '#hc-lic-account')) && (await testo(p, '#hc-lic-limite')) === '5', await testo(p, '.hc-ok, .modulo-errore'));
  ok('il blocco dei siti in più è attivo, quello del marchio no (con Acquista e prova)', /Attivo/.test(await testo(p, '#hc-lic-hubble_siti')) && /Non attivo/.test(await testo(p, '#hc-lic-hubble_marchio')) && (await tc(p, '#hc-acquista-hubble_siti')).startsWith('Rinnova'));
  r = await postaForm(p, '/hubble/aggiungi/', [['_ht', await ht(p)]]);
  ok('con la licenza il quarto sito si collega (codice di collegamento)', r.status === 200 && /HUBBLE1-/.test(r.body), r.status);
  await vai(p, '/hubble/piu-siti/');
  ok('"Chiedi più siti" resta, con "Acquista siti in più" e "Chiedi una prova" accanto', await p.locator('#hc-piu').count() === 1 && await p.locator('#hc-acquista-piu').count() === 1 && await p.locator('#hc-prova-piu').count() === 1);
  // T1: 14 siti, licenza con 15 in più: niente più ridotti
  pubblica(T1, firma(lic(T1, { blocchi: ['hubble_siti'], siti_extra: 15 })));
  php(`return hc_licenza_chiedi(hc_account_per_email('${T1}'));`);
  ok('T1 con 15 siti in più: 18 siti consentiti, nessun sito ridotto', String(php(`return hc_limite(hc_account_per_email('${T1}'));`)) === '18' && String(php(`$a = hc_account_per_email('${T1}'); $n = 0; foreach (hc_siti_di($a) as $s) if (hc_sito_ridotto($s)) $n++; return $n;`)) === '0');
  // Il pannello dell'amministratore della console
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  const rigaT2 = await adm.locator('#hc-account tr', { hasText: T2 }).innerText();
  ok('pannello: la colonna Licenza dice Attiva, la scadenza e +2 siti', await adm.locator('#hc-account th', { hasText: 'Licenza' }).count() === 1 && /Attiva fino al 31\/12\/2027/.test(rigaT2) && /\+2 siti/.test(rigaT2), rigaT2.slice(0, 300));
  // Incolla una licenza: i rifiuti
  const incolla = async (t) => { await vai(p, '/hubble/licenze/'); await p.locator('.hc-lic-incolla summary').click(); await p.fill('#hc-licenza-testo', t); await invia(p, '#hc-incolla button[type=submit]'); const e = await testo(p, '.modulo-errore'); return e ? 'E:' + e : 'OK:' + (await testo(p, '.hc-ok')); };
  // Con licenze_leggi_hubble() del nucleo (parte A della 2.71.0) le frasi possono essere le sue: basta che sia un rifiuto.
  const nucleo = String(php("return function_exists('licenze_leggi_hubble') ? 1 : 0;")) === '1';
  const rifiuto = (t, re) => t.startsWith('E:') && (nucleo || re.test(t));
  ok('incolla: una licenza per un altro account è rifiutata', rifiuto(await incolla(firma(lic(T1))), /altro account/));
  ok('incolla: una licenza per un\'altra console è rifiutata', rifiuto(await incolla(firma(lic(T2, { console: 'altra-console.it' }))), /altra console/));
  ok('incolla: la licenza di un sito è rifiutata', rifiuto(await incolla(firma({ v: 1, id: 'SITO-0001', dominio: 'esempio.it', blocchi: ['pubblico'], emessa: '2026-12-04 11:00:00', scade: '2027-12-31', tolleranza_giorni: 14 })), /licenza di un sito/));
  ok('incolla: una firma falsa è rifiutata', rifiuto(await incolla(falsa(lic(T2))), /firma della licenza non torna/));
  ok('incolla: una licenza più vecchia di quella salvata è rifiutata', rifiuto(await incolla(firma(lic(T2, { emessa: '2026-01-01 00:00:00' }))), /più vecchia/));
  ok('incolla: un blocco dei siti dentro una licenza di Hubble è rifiutato', rifiuto(await incolla(firma(lic(T2, { blocchi: ['hubble_siti', 'tutto'] }))), /non conosce/));
  ok('dopo i rifiuti resta la licenza di prima (5 siti)', String(php(`return hc_limite(hc_account_per_email('${T2}'));`)) === '5');
  await foto(p, 'licenze-siti');

  // === 3. Il marchio dell'agenzia
  const LOGO = path.join(LAV, 'logo.png');
  cp.execFileSync('php', ['-r', `$i = imagecreatetruecolor(400, 120); imagefill($i, 0, 0, imagecolorallocate($i, 200, 20, 60)); imagestring($i, 5, 20, 50, "AGENZIA ROSSI", imagecolorallocate($i, 255, 255, 255)); imagepng($i, ${JSON.stringify(LOGO)});`]);
  await p.close();
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  await vai(p1, '/hubble/marchio/');
  ok('senza il blocco del marchio: "Non attivo" con Sblocca e Chiedi una prova', /Non attivo/.test(await testo(p1, '#hc-agenzia')) && await p1.locator('#hc-sblocca').count() === 1 && await p1.locator('#hc-prova-marchio').count() === 1);
  await p1.fill('#hc-marchio_nome', AG); await p1.fill('#hc-marchio_email', 'assistenza@agenziarossi.it');
  await p1.fill('#hc-marchio_colore', 'e11d48'); await p1.fill('#hc-marchio_sito', 'www.agenziarossi.it');
  await p1.setInputFiles('#hc-logo', LOGO);
  await invia(p1, '#hc-marchio button[type=submit]');
  ok('i valori dell\'agenzia si salvano anche senza il blocco (colore normalizzato, sito con https)', col(T1, 'marchio_nome') === AG && col(T1, 'marchio_colore') === '#e11d48' && col(T1, 'marchio_sito') === 'https://www.agenziarossi.it' && col(T1, 'marchio_logo') !== '', [col(T1, 'marchio_colore'), col(T1, 'marchio_sito')]);
  ok('l\'anteprima del marchio nella pagina, con il contrasto misurato', await p1.locator('#hc-agenzia-scheda').count() === 1 && /Contrasto: testo e link [0-9,]+ a 1/.test(await testo(p1, '#hc-agenzia-misure')));
  r = await postaForm(p1, '/hubble/marchio/', [['_ht', await ht(p1)], ['azione', 'salva'], ['marchio_nome', AG], ['marchio_email', 'assistenza@agenziarossi.it'], ['marchio_colore', 'rosso"><script>'], ['marchio_sito', 'javascript:alert(1)']]);
  ok('colore e sito strani sono rifiutati e non salvati', /Il colore va scritto/.test(r.body) && col(T1, 'marchio_colore') === '#e11d48');
  r = await postaForm(p1, '/hubble/marchio/', [['_ht', await ht(p1)], ['azione', 'salva'], ['marchio_nome', AG], ['marchio_email', 'assistenza@agenziarossi.it'], ['marchio_colore', '#e11d48'], ['marchio_sito', 'javascript:alert(1)']]);
  ok('un sito javascript: è rifiutato', /Controlla il sito/.test(r.body) && col(T1, 'marchio_sito') === 'https://www.agenziarossi.it');
  const pc = await pagina(br, err);
  await entra(pc, CL);
  await vai(pc, '/hubble/');
  ok('senza il blocco il cliente vede Hubble (valori salvati, non applicati)', await pc.locator('style#hc-agenzia').count() === 0 && (await tc(pc, '.hc-barra .hc-marchio')) === 'Hubble');
  await vai(p1, '/hubble/?come=cliente');
  ok('l\'anteprima anche senza blocco: l\'agenzia, la striscia che lo dice e Sblocca', await p1.locator('style#hc-agenzia').count() === 1 && /non è attivo/.test(await testo(p1, '#hc-anteprima-cliente')) && await p1.locator('#hc-anteprima-cliente a', { hasText: 'Sblocca' }).count() === 1);
  ok('nell\'anteprima la barra ha le voci del cliente (niente Etichette e Licenze)', await p1.locator('.hc-barra a[href$="/hubble/etichette/"], .hc-barra a[href$="/hubble/licenze/"]').count() === 0);
  // Ora con il blocco
  pubblica(T1, firma(lic(T1, { blocchi: ['hubble_siti', 'hubble_marchio'], siti_extra: 15 })));
  await vai(p1, '/hubble/licenze/'); await invia(p1, '#hc-controlla');
  ok('licenza con siti e marchio: tutti e due attivi', /Attivo/.test(await testo(p1, '#hc-lic-hubble_marchio')) && /marchio dell'agenzia/.test(await testo(p1, '#hc-lic-frase')));
  await vai(p1, '/hubble/');
  ok('il tecnico vede la console come sempre, con la striscia "Il tuo cliente vede"', await p1.locator('style#hc-agenzia').count() === 0 && (await testo(p1, '#hc-cliente-vede')).includes('Il tuo cliente vede: ' + AG) && (await tc(p1, '.hc-barra .hc-marchio')) === 'Hubble');
  await p1.click('#hc-cliente-vede a:has-text("Guarda l\'anteprima")'); await p1.waitForLoadState('networkidle');
  ok('"Guarda l\'anteprima" mostra l\'agenzia e "Esci dall\'anteprima"', p1.url().includes('come=cliente') && await p1.locator('style#hc-agenzia').count() === 1 && await p1.locator('#hc-anteprima-cliente a', { hasText: 'Esci' }).count() === 1);
  await foto(p1, 'anteprima-tecnico');
  // Il cliente: le quattro pagine
  const PAG = { riepilogo: '/hubble/', siti: '/hubble/siti/', sito: '/hubble/sito/' + SID + '/', rapporto: '/hubble/sito/' + SID + '/rapporto/' };
  const male0 = {};
  for (const [n, u] of Object.entries(PAG)) {
    r = await vai(pc, u);
    const html = await r.text();
    const barra = await testo(pc, '.hc-barra .hc-barra-testa');
    ok(`${n}: il cliente vede l'agenzia (barra con logo e nome, titolo, occhiello, piede con email e sito)`, r.status() === 200 && barra.startsWith(AG) && !/Hubble/.test(barra) && (await pc.title()).endsWith(' - ' + AG)
      && (await tc(pc, 'main .occhiello')) === AG && /assistenza@agenziarossi\.it/.test(await testo(pc, '#hc-agenzia-piede')) && /agenziarossi\.it/.test(await testo(pc, '#hc-agenzia-piede'))
      && await pc.locator('.hc-barra img.hc-agenzia-logo').count() === 1, [barra, await pc.title()]);
    ok(`${n}: la versione in vista senza la parola Hubble, la testata e il piede del sito della console nascosti`, /^Versione \d+\.\d+\.\d+$/.test(await testo(pc, '#hc-versione')) && await pc.locator('header.top').evaluateAll(l => l.every(e => getComputedStyle(e).display === 'none')) && await pc.locator('main').isVisible());
    const logoOk = await pc.locator('.hc-barra img.hc-agenzia-logo').evaluate(i => i.complete && i.naturalWidth > 0);
    ok(`${n}: il logo si carica`, logoOk);
    const m = await misura(pc);
    male0[n] = m;
    await foto(pc, 'cliente-' + n);
  }
  // Il contrasto: col colore dell'agenzia nessun testo peggio di Hubble di partenza (che ha già qualche nota, vedi 2.67.0) e con un tema nessun testo sotto.
  cli('esegui', `UPDATE {p}hc_account SET marchio_colore = '' WHERE email = '${T1}'`);
  const senza = {};
  for (const [n, u] of Object.entries(PAG)) { await vai(pc, u); senza[n] = await misura(pc); }
  cli('esegui', `UPDATE {p}hc_account SET marchio_colore = '#e11d48' WHERE email = '${T1}'`);
  for (const n of Object.keys(PAG)) {
    const nuovi = chiaviMale(male0[n].male).filter(k => !chiaviMale(senza[n].male).includes(k));
    ok(`${n}: col colore dell'agenzia nessun testo sotto 4,5 a 1 che non lo fosse già (${male0[n].n} testi)`, nuovi.length === 0, nuovi.slice(0, 4));
  }
  const temi = fs.readdirSync(path.join(DC, 'temi')).filter(d => /^[a-z0-9-]+$/.test(d) && fs.existsSync(path.join(DC, 'temi', d, 'stile.json')));
  for (const [t, c] of [[temi.includes('aula') ? 'aula' : temi[0], '#e11d48'], [temi.includes('aria') ? 'aria' : temi[1], '#fde047'], [temi.includes('cosmo') ? 'cosmo' : temi[2], '#1e3a8a']]) {
    cli('esegui', `UPDATE {p}hc_account SET tema = '${t}', marchio_colore = '${c}' WHERE email = '${T1}'`);
    let tot = 0, male = [];
    for (const u of [PAG.riepilogo, PAG.sito]) { await vai(pc, u); const m = await misura(pc); tot += m.n; male = male.concat(m.male); }
    ok(`tema ${t} con il colore ${c}: ${tot} testi almeno 4,5 a 1 (3 i grandi)`, male.length === 0, male.slice(0, 4));
  }
  cli('esegui', `UPDATE {p}hc_account SET tema = '', marchio_colore = '#e11d48' WHERE email = '${T1}'`);
  // Al telefono
  const tel = await pagina(br, err, 390, 844);
  await entra(tel, CL);
  for (const u of [PAG.riepilogo, PAG.sito, PAG.rapporto]) {
    await vai(tel, u);
    ok(`390 px ${u.replace(/[a-f0-9]{32}/, 'SITO')}: l'agenzia nella barra, niente scorrimento di lato`, (await testo(tel, '.hc-barra .hc-barra-testa')).startsWith(AG) && await largo(tel) <= 1, await largo(tel));
  }
  await foto(tel, 'cliente-390');
  await tel.close();
  // Il rapporto del mese: pagina (cliente) ed email (mandata dal tecnico)
  await vai(pc, PAG.rapporto);
  ok('rapporto in pagina: "Rapporto preparato da" l\'agenzia, senza Hubble', /Rapporto preparato da Agenzia Rossi Web/.test(await testo(pc, '.hc-rap-piede')) && !/Hubble/.test(await testo(pc, '#hc-rapporto')));
  let da = posta(POSTA).length;
  await vai(p1, PAG.rapporto);
  await invia(p1, '#hc-manda button[type=submit]');
  const mr = await aspetta(da, x => x.dest.includes(CL) && /rapporto/i.test(x.oggetto));
  ok('rapporto per email: dall\'agenzia (From e Reply-To), "preparato da" e senza Hubble', !!mr && mr.from.includes(AG) && mr.rispondi.includes('assistenza@agenziarossi.it') && /preparato da Agenzia Rossi Web/.test(mr.html) && !/Hubble/.test(mr.html.replace(/https?:\/\/[^"'\s<>]+/g, '')), mr && [mr.from, mr.rispondi]);
  // L'invito: email e pagina
  da = posta(POSTA).length;
  await vai(p1, PAG.sito);
  await p1.fill('form:has(input[name=azione][value=invita]) input[name=email]', NUOVO);
  await invia(p1, 'form:has(input[name=azione][value=invita]) button[type=submit]');
  const mi = await aspetta(da, x => x.dest.includes(NUOVO));
  const linkInv = mi ? ((mi.html.replace(/&amp;/g, '&').match(/https?:\/\/[^"'\s<>]*\/hubble\/invito\/\?t=[^"'\s<>]+/) || [''])[0]) : '';
  ok('l\'invito arriva dall\'agenzia: oggetto, From, Reply-To, logo, nessun "Hubble" nel testo', !!mi && /^Agenzia Rossi Web ti invita/.test(mi.oggetto) && mi.from.includes(AG) && mi.rispondi.includes('assistenza@agenziarossi.it')
    && /\/hubble\/logo\/\d+\/\?v=[a-f0-9]+&amp;k=[a-f0-9]{32}/.test(mi.html) && !/Hubble/.test(mi.html.replace(/https?:\/\/[^"'\s<>]+/g, '')) && linkInv !== '', mi && [mi.oggetto, mi.from]);
  ok('l\'invito ha il pulsante col colore dell\'agenzia (scurito per il testo bianco)', !!mi && /background:#[0-9a-f]{6};color:#fff/.test(mi.html) && !/background:#7c3aed/.test(mi.html));
  const pv = await pagina(br, err);
  await pv.goto(linkInv, { waitUntil: 'networkidle' });
  ok('la pagina dell\'invito (senza accesso) porta l\'agenzia: occhiello, titolo, colori, piede', (await tc(pv, 'main .occhiello')) === AG && (await pv.title()).endsWith(' - ' + AG) && await pv.locator('style#hc-agenzia').count() === 1 && /Assistenza di Agenzia Rossi Web/.test(await testo(pv, '#hc-agenzia-piede')));
  await pv.close();
  // Un altro tecnico (senza marchio): il suo cliente vede Hubble
  const pc2 = await pagina(br, err);
  await entra(pc2, CL2);
  await vai(pc2, '/hubble/');
  ok('il cliente di un altro tecnico vede Hubble', await pc2.locator('style#hc-agenzia').count() === 0 && (await tc(pc2, '.hc-barra .hc-marchio')) === 'Hubble' && (await pc2.title()).endsWith(' - Hubble'));
  r = await vai(pc2, '/hubble/licenze/');
  ok('il cliente non vede la pagina Licenze (403) né la voce nella barra', r.status() === 403 && await pc2.locator('.hc-barra a[href$="/hubble/licenze/"]').count() === 0 && await pc2.locator('#hc-acquista, #hc-controlla').count() === 0);
  r = await postaForm(pc2, '/hubble/licenze/', [['_ht', await ht(pc2)], ['azione', 'controlla']]);
  ok('il cliente non può fare "Controlla adesso" a mano (403)', r.status === 403);
  await vai(pc2, '/hubble/licenze/vai/?dove=acquista');
  ok('il cliente su /hubble/licenze/vai/ torna alla console, niente sito ufficiale', pc2.url().startsWith(B));
  await pc2.close();
  // I siti collegati nella pagina Licenze del tecnico
  await vai(p1, '/hubble/licenze/');
  const rigaSito = async sid => (await p1.locator(`#hc-lic-siti tr[data-sito="${sid}"]`).innerText()).replace(/\s+/g, ' ');
  ok('sito con licenza omaggio: "Omaggio", senza "Acquista per questo sito"', /Omaggio/.test(await rigaSito(SL[0])) && !/Acquista per questo sito/.test(await rigaSito(SL[0])));
  ok('sito con licenza di prova: "Di prova fino al 20/12/2026" e Acquista', /Di prova fino al 20\/12\/2026/.test(await rigaSito(SL[1])) && /Acquista per questo sito/.test(await rigaSito(SL[1])));
  ok('sito con licenza attiva: "Attiva fino al 30/06/2027" e i blocchi', /Attiva fino al 30\/06\/2027/.test(await rigaSito(SL[2])) && /Acquista per questo sito/.test(await rigaSito(SL[2])));
  ok('sito che non la manda: "Non nota"', /Non nota/.test(await rigaSito(SL[3])));
  const hrefSito = await p1.locator(`#hc-lic-siti tr[data-sito="${SL[3]}"] a.hc-link`).getAttribute('href');
  ok('"Acquista per questo sito" porta a /licenze/acquista/ con il dominio del sito', hrefSito.startsWith('http://127.0.0.1:' + PU + '/licenze/acquista/?dominio=') && /dominio=127\.0\.0\.1|dominio=[a-z0-9.-]+/.test(hrefSito), hrefSito);
  await foto(p1, 'licenze-agenzia');

  // === 4. Scaduta: torna Hubble, i valori restano, il limite torna
  pubblica(T1, firma(lic(T1, { scade: '2026-10-01' })));
  cli('esegui', `UPDATE {p}hc_account SET licenza_controllo = NULL WHERE email = '${T1}'`);
  da = posta(POSTA).length;
  const giro = String(php(`return hc_licenze_giro();`));
  ok('il giro porta la licenza scaduta (scaduta il 01/10/2026, oltre la tolleranza)', /scaduta il 01\/10\/2026/.test(String(php(`return hc_licenza_frase(hc_licenza_stato(hc_account_per_email('${T1}')));`))), giro);
  const ms = await aspetta(da, x => x.dest.includes(T1));
  ok('un\'email al tecnico: la licenza non vale più, il marchio resta salvato', !!ms && /non vale pi/.test(ms.oggetto) && /marchio resta salvato/.test(ms.html));
  php(`return hc_licenze_giro();`);
  cli('esegui', `UPDATE {p}hc_account SET licenza_controllo = JSON_REMOVE(licenza_controllo, '$.quando') WHERE email = '${T1}'`);
  php(`return hc_licenze_giro();`);
  await sleep(600);
  ok('...una volta sola (il giro dopo non la rimanda)', posta(POSTA).slice(da).filter(x => x.dest.includes(T1)).length === 1);
  await vai(pc, '/hubble/');
  ok('scaduta: il cliente vede di nuovo Hubble', await pc.locator('style#hc-agenzia').count() === 0 && (await tc(pc, '.hc-barra .hc-marchio')) === 'Hubble');
  ok('scaduta: i valori dell\'agenzia restano salvati', col(T1, 'marchio_nome') === AG && col(T1, 'marchio_colore') === '#e11d48' && col(T1, 'marchio_sito') === 'https://www.agenziarossi.it');
  ok('scaduta: il limite torna a 3 e gli altri 11 siti sono ridotti', String(php(`return hc_limite(hc_account_per_email('${T1}'));`)) === '3' && String(php(`$a = hc_account_per_email('${T1}'); $n = 0; foreach (hc_siti_di($a) as $s) if (hc_sito_ridotto($s)) $n++; return $n;`)) === '11');
  await vai(p1, '/hubble/sito/' + ULTIMO + '/');
  ok('scaduta: un sito oltre il limite si vede ridotto', /oltre i siti consentiti/i.test(await testo(p1, 'main')));
  await vai(p1, '/hubble/licenze/');
  ok('scaduta: la pagina Licenze dice "Scaduta" con Rinnova', /Scaduta/.test(await testo(p1, '#hc-lic-account')) && await p1.locator('#hc-acquista').count() === 1);
  await vai(p1, '/hubble/');
  ok('scaduta: niente striscia "Il tuo cliente vede"', await p1.locator('#hc-cliente-vede').count() === 0);

  // === 5. Licenza di prova
  const p4 = await pagina(br, err);
  pubblica(T4, firma(lic(T4, { prova: true, tolleranza_giorni: 14, scade: php(`return date('Y-m-d', strtotime('+7 days'));`), prova_fino: php(`return date('Y-m-d', strtotime('+7 days'));`) })));
  await entra(p4, T4);
  await vai(p4, '/hubble/licenze/'); await invia(p4, '#hc-controlla');
  ok('prova: "Licenza di prova" e la nota "senza giorni di tolleranza"', /Licenza di prova/.test(await testo(p4, '#hc-lic-account')) && await p4.locator('#hc-lic-prova').count() === 1 && /In prova/.test(await testo(p4, '#hc-lic-hubble_siti')));
  ok('prova: la tolleranza è 0 anche se la licenza ne scrive 14', String(php(`$l = hc_licenza_stato(hc_account_per_email('${T4}')); return $l['scade'] === $l['tolleranza_fino'] ? 'si' : 'no';`)) === 'si');
  pubblica(T4, firma(lic(T4, { prova: true, scade: php(`return date('Y-m-d', strtotime('-1 day'));`), prova_fino: php(`return date('Y-m-d', strtotime('-1 day'));`) })));
  await vai(p4, '/hubble/licenze/'); await invia(p4, '#hc-controlla');
  ok('prova finita ieri: scaduta subito, senza tolleranza, 3 siti', /Scaduta/.test(await testo(p4, '#hc-lic-account')) && (await testo(p4, '#hc-lic-limite')) === '3');
  await p4.close();

  // === 6. Licenza omaggio
  const p3 = await pagina(br, err);
  pubblica(T3, firma(lic(T3, { omaggio: true, scade: '2099-12-31', siti_extra: 10 })));
  php(`hc_licenza_attesa((int)hc_account_per_email('${T3}')['id']); return hc_licenze_giro();`);
  await entra(p3, T3);
  await vai(p3, '/hubble/licenze/');
  const lt = await testo(p3, '#hc-lic-account');
  ok('omaggio: "Licenza omaggio" senza data', /Licenza omaggio/.test(lt) && !/2099|31\/12/.test(lt), lt.slice(0, 200));
  ok('omaggio: i due blocchi "Omaggio" e nessun Acquista o rinnova', /Omaggio/.test(await testo(p3, '#hc-lic-hubble_siti')) && /Omaggio/.test(await testo(p3, '#hc-lic-hubble_marchio')) && await p3.locator('#hc-acquista, #hc-acquista-hubble_siti, #hc-acquista-hubble_marchio').count() === 0);
  ok('omaggio: 13 siti', (await testo(p3, '#hc-lic-limite')) === '13');
  await vai(p3, '/hubble/piu-siti/');
  ok('omaggio: in "Più siti" niente Acquista, la riga dei siti in omaggio', await p3.locator('#hc-acquista-piu').count() === 0 && /omaggio/.test(await testo(p3, '#hc-piu-omaggio')));
  await vai(p3, '/hubble/marchio/');
  ok('omaggio: il marchio dell\'agenzia "Omaggio", senza Sblocca', /Omaggio/.test(await testo(p3, '#hc-agenzia')) && await p3.locator('#hc-sblocca').count() === 0);
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  const rigaT3 = await adm.locator('#hc-account tr', { hasText: T3 }).innerText();
  ok('pannello: "Licenza omaggio" senza data, +10 siti e marchio', /Licenza omaggio/.test(rigaT3) && !/2099/.test(rigaT3) && /\+10 siti/.test(rigaT3) && /marchio/.test(rigaT3), rigaT3.slice(0, 300));
  await foto(p3, 'omaggio');
  await p3.close();

  await pc.close(); await p1.close(); await adm.close();
  await br.close();
  try { process.kill(-uff.pid); } catch (e) { try { uff.kill(); } catch (x) {} }
  try { process.kill(-smtp.pid); } catch (e) { try { smtp.kill(); } catch (x) {} }
  s.fine(err);
})().catch(e => { console.error(e); process.exit(1); });
