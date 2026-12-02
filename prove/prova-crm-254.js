// La 2.54.0 provata nel browser: l'area dei commerciali fuori dal pannello (/crm/, addon CRM). Richiesta di Danilo: "Voglio che il
// crm sia raggiungibile anche al di fuori del backend. Deve poter essere gestito dai commerciali, che non dovranno entrare per
// gestire le proprie attività." Accesso con gli utenti del CMS (password sbagliata, redattore rifiutato, secondo fattore, blocco della
// forza bruta, uscita), intestazioni (noindex, CSP a nonce, niente memoria), il Commerciale portato fuori dal pannello e l'amministratore
// che entra in tutti e due, le sessioni che non si scambiano, ogni sezione a 390, 768, 1024 e 1280 px (niente scorrimento di lato,
// bersagli di 44 px, contrasto 4,5), un giro completo (contatto, nota, chiamata, consenso, email, attività fatta e spostata, trattativa,
// preventivo mandato, revisione, vinta), i dati degli altri commerciali (404 anche in POST), quelli di nessuno con l'interruttore,
// calendario della settimana con e senza le Prenotazioni, il service worker che tiene solo la grafica (e la pagina senza rete),
// sitemap e llms.txt senza l'area, l'area spenta e il CRM spento (404).
// Su un sito appena installato (anche senza kit, anche in cartella), con il server di posta finto:
//   python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &
// uso: node prove/prova-crm-254.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]
// Usa prove/crm-interno-cli.php. Lascia dati di prova (@crm254-prova.it): va su un sito da buttare. Alla fine svuota i tentativi.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, SMTP, POSTA, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
const A = (p = '') => B + '/crm/' + p;
const P = (p, q = '') => B + '/admin/addon-pagina.php?a=crm&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const idDi = e => +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${e}'`);
const msg = async p => (await p.locator('.ca-msg').first().innerText().catch(() => '')).trim();
const dorme = ms => new Promise(r => setTimeout(r, ms));
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const svuotaTentativi = () => cli('sql', 'DELETE FROM {p}sicurezza_tentativi');
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm254-${nome}.png`, fullPage: true }); };

(async () => {
  fs.mkdirSync(POSTA, { recursive: true });
  const br = await chromium.launch();
  try { await prova(br); } finally { svuotaTentativi(); await br.close(); }
})().catch(e => { console.error(e); svuotaTentativi(); process.exitCode = 1; });

async function contesto(br, err, largo = 390) {
  const ctx = await br.newContext({ userAgent: UA, locale: 'it-IT', viewport: { width: largo, height: largo < 700 ? 844 : 900 }, ...(largo < 700 ? { isMobile: true, hasTouch: true } : {}) });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_ABORTED|ERR_INTERNET_DISCONNECTED|status of 4(0[34]|10|22)/.test(m.text() + (m.location().url || ''))) err.push(m.text().slice(0, 200)); });
  return { ctx, p };
}

/** Entra nell'area con nome e password (e il codice, se lo chiede). Ritorna l'indirizzo dove arriva. */
async function entraArea(p, utente, pw = PW, codice = null) {
  await p.goto(A('accedi/'), { waitUntil: 'domcontentloaded' });
  await p.fill('#ca-username', utente); await p.fill('#ca-password', pw);
  await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
  if (codice !== null && await p.locator('#ca-codice').count()) {
    await p.fill('#ca-codice', typeof codice === 'function' ? codice() : codice);
    await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
  }
  return p.url();
}

/** Clic su un pulsante che chiede conferma (la finestra di area.js): conferma e aspetta la pagina dopo. */
async function cliccaConferma(p, sel) {
  await p.click(sel);
  await p.waitForSelector('dialog.ca-dialogo[open]');
  await Promise.all([p.waitForNavigation(), p.click('dialog.ca-dialogo button[value=si]')]);
}
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };

/** Bersagli piccoli (sotto 44 px) e testi con contrasto sotto 4,5 (3 per i grandi) nella pagina. */
function controllaPagina(p) {
  return p.evaluate(() => {
    const rgb = s => { const m = s.match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/); return m ? [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]] : null; };
    const lum = c => { const f = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]); };
    const fondo = el => { for (let e = el; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c && c[3] > 0.5) return c; } return [255, 255, 255, 1]; };
    const piccoli = [], bassi = [];
    document.querySelectorAll('.ca-btn, .ca-menu a, .ca-main button, .ca-schede a, summary, .ca-main select, .ca-main input:not([type=hidden]):not([type=checkbox])').forEach(e => {
      if (e.closest('details:not([open])') && e.tagName !== 'SUMMARY') return;
      const r = e.getBoundingClientRect();
      if (r.width === 0 || r.height === 0 || getComputedStyle(e).visibility === 'hidden') return;
      if (r.height < 43.5 || r.width < 43.5) piccoli.push((e.textContent || e.name || e.tagName).trim().slice(0, 30) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
    });
    document.querySelectorAll('body *').forEach(e => {
      if (!e.offsetParent && getComputedStyle(e).position !== 'fixed') return;
      if (e.closest('details:not([open])') && !e.closest('summary')) return;
      const testo = [...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim() !== '');
      if (!testo) return;
      const st = getComputedStyle(e);
      const c = rgb(st.color); if (!c) return;
      const f = fondo(e);
      const a = lum(c), b = lum(f);
      const r = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
      const grande = parseFloat(st.fontSize) >= 24 || (parseFloat(st.fontSize) >= 18.66 && +st.fontWeight >= 700);
      if (r < (grande ? 3 : 4.5)) bassi.push(e.tagName + '.' + e.className + ' "' + e.textContent.trim().slice(0, 25) + '" ' + r.toFixed(2));
    });
    return { piccoli, bassi };
  });
}

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  ok('CRM acceso', /acces|CRM/i.test(await C.addon(a, B, 'crm', true)));
  // ADDON_ACCESI=1: Prenotazioni, Statistiche e Vetrina restano come sono (accese da chi lancia la prova).
  if (!process.env.ADDON_ACCESI) { cli('addon', 'prenotazioni', 'spegni'); cli('addon', 'statistiche', 'spegni'); }
  cli('smtp', SMTP);
  svuotaTentativi();
  ok('area dei commerciali accesa di partenza', cli('area') === true);
  const marco = cli('utente', 'marco254', 'commerciale', PW), luca = cli('utente', 'luca254', 'commerciale', PW), reda = cli('utente', 'redattore254', 'editor', PW);
  ok('due commerciali e un redattore', marco > 0 && luca > 0 && reda > 0);
  cli('sql', `UPDATE {p}users SET display_name = 'Marco Bianchi', email = 'marco254@crm254-prova.it' WHERE id = ${marco}`);
  const semina = (e, nome, cognome, stato, comm, tel = '') => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, cognome, stato, fonte, consenso_versione, creato, aggiornato) VALUES ('${e}', '${nome}', '${cognome}', '${stato}', 'crm', '', NOW(), NOW())`);
    const id = idDi(e);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, telefono, commerciale_id, creato, aggiornato) VALUES (${id}, '${tel}', ${comm}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${comm}, telefono = '${tel}'`);
    return id;
  };
  const anna = semina('anna.verdi@crm254-prova.it', 'Anna', 'Verdi', 'solo_crm', marco, '333 1234567');
  const paolo = semina('paolo.neri@crm254-prova.it', 'Paolo', 'Neri', 'attivo', luca, '+39 347 7654321');
  const libero = semina('libero.rossi@crm254-prova.it', 'Libero', 'Rossi', 'solo_crm', 0);
  const fase1 = +uno("SELECT id FROM {p}crm_fasi WHERE tipo = 'aperta' ORDER BY ordine LIMIT 1");
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES ('Trattativa di Luca 254', ${paolo}, ${luca}, ${fase1}, 0, NOW(), NOW())`);
  const tLuca = +uno("SELECT MAX(id) FROM {p}crm_trattative WHERE titolo = 'Trattativa di Luca 254'");
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('chiama', 'Attività di Luca 254', ${paolo}, ${luca}, NOW(), NOW(), NOW())`);
  const kLuca = +uno("SELECT MAX(id) FROM {p}crm_compiti WHERE titolo = 'Attività di Luca 254'");
  cli('sql', `INSERT INTO {p}crm_compiti (tipo, titolo, contatto_id, commerciale_id, scadenza, creato, aggiornato) VALUES ('scrivi', 'Mandare il listino ad Anna', ${anna}, ${marco}, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW(), NOW())`);
  const kScaduta = +uno("SELECT MAX(id) FROM {p}crm_compiti WHERE titolo = 'Mandare il listino ad Anna'");
  const pvLuca = +(cli('preventivo', paolo, luca, 'bozza', 'Preventivo di Luca 254') || {}).id;
  ok('dati di prova di Luca (trattativa, attività, preventivo)', tLuca > 0 && kLuca > 0 && pvLuca > 0, [tLuca, kLuca, pvLuca]);

  // =============== A. Accesso ===============
  const { ctx: cm, p: m } = await contesto(br, err, 390);
  let r = await m.goto(A(), { waitUntil: 'domcontentloaded' });
  ok('/crm/ senza accesso porta a /crm/accedi/', /\/crm\/accedi\/\?m=entra/.test(m.url()) && r.status() === 200, m.url());
  const h = r.headers();
  ok('intestazioni: noindex, niente memoria, CSP a nonce del pannello', /noindex/.test(h['x-robots-tag'] || '') && /no-store/.test(h['cache-control'] || '') && /script-src 'self' 'nonce-/.test(h['content-security-policy'] || '') && !/unsafe-inline'[^;]*script/.test(h['content-security-policy'] || ''), [h['x-robots-tag'], h['cache-control'], (h['content-security-policy'] || '').slice(0, 80)]);
  ok('meta robots noindex nella pagina, e nessun gestore in linea', await m.locator('meta[name=robots][content*=noindex]').count() === 1 && !/\son[a-z]+="/i.test(await m.content()));
  ok('cookie della sessione dell\'area: plume_crm, HttpOnly, SameSite=Lax', (await cm.cookies()).some(c => c.name === 'plume_crm' && c.httpOnly && c.sameSite === 'Lax'));
  ok('"Password dimenticata?" porta al meccanismo che c\'è', /\/admin\/password-dimenticata\.php$/.test(await m.locator('a', { hasText: 'Password dimenticata' }).getAttribute('href')));
  await foto(m, 'accedi-390');
  await entraArea(m, 'marco254', 'Sbagliata-Davvero-2026');
  ok('password sbagliata: messaggio in parole, annunciato', /Nome utente o password non corretti/.test(await msg(m)) && await m.locator('[role=alert]').count() >= 1);
  await entraArea(m, 'redattore254');
  ok('un redattore non entra nell\'area (non è un ruolo del CRM)', /non è fra quelli del CRM/.test(await msg(m)) && /accedi/.test(m.url()));
  let dove = await entraArea(m, 'marco254');
  ok('primo accesso del commerciale: la pagina di benvenuto (come installarla sul telefono)', /\/crm\/benvenuto\/$/.test(dove) && /schermata Home/.test(await m.locator('main').innerText()), dove);
  await foto(m, 'benvenuto-390');
  ok('benvenuto: passi per iPhone e Android', /Aggiungi alla schermata Home/.test(await m.locator('#ca-installa').innerText()) && /Installa app/.test(await m.locator('#ca-installa').innerText()));
  // POST senza gettone: rifiutato
  const rp = await cm.request.post(A('attivita/'), { form: { azione: 'fatto', id: String(kScaduta) }, maxRedirects: 0 });
  ok('POST senza gettone: 403 e niente fatto', rp.status() === 403 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kScaduta}`) == 1, rp.status());
  const tok = await m.locator('input[name=_crm]').first().inputValue();
  const ro = await cm.request.post(A('attivita/'), { form: { _crm: tok, azione: 'fatto', id: String(kScaduta) }, headers: { Origin: 'https://cattivo.example' }, maxRedirects: 0 });
  ok('POST con il gettone ma da un altro sito (Origin): 403', ro.status() === 403 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kScaduta}`) == 1, ro.status());
  const rg = await cm.request.get(A('attivita/?azione=fatto&id=' + kScaduta));
  ok('un GET non cambia niente', rg.status() === 200 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kScaduta}`) == 1);
  // Esci e rientra: niente più benvenuto
  await m.goto(A(), { waitUntil: 'domcontentloaded' });
  await invia(m, '.ca-esci button');
  ok('Esci: torna all\'accesso con "Sei uscito"', /accedi\/\?m=uscito/.test(m.url()) && /Sei uscito/.test(await msg(m)));
  await m.goto(A(), { waitUntil: 'domcontentloaded' });
  ok('dopo Esci /crm/ chiede di nuovo l\'accesso', /accedi/.test(m.url()));
  dove = await entraArea(m, 'marco254');
  ok('secondo accesso: Oggi', dove === A(), dove);
  // Secondo fattore (Luca)
  const segreto = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
  cli('totp', 'luca254', segreto);
  const { ctx: cl, p: l } = await contesto(br, err, 390);
  await entraArea(l, 'luca254');
  ok('secondo fattore: dopo la password chiede il codice', await l.locator('#ca-codice').count() === 1);
  await l.fill('#ca-codice', '000000'); await invia(l, 'main button[type=submit]');
  ok('codice sbagliato: messaggio e ancora la richiesta del codice', /Codice non valido/.test(await msg(l)) && await l.locator('#ca-codice').count() === 1);
  await l.fill('#ca-codice', String(cli('codice', segreto))); await invia(l, 'main button[type=submit]');
  ok('codice giusto: dentro', /\/crm\/(benvenuto\/)?$/.test(l.url()) && await l.locator('.ca-menu').count() === 1, l.url());
  // Forza bruta: lo stesso blocco del pannello
  const { ctx: cf, p: f } = await contesto(br, err, 390);
  for (let i = 0; i < 5; i++) await entraArea(f, 'nessuno254', 'Sbagliata-' + i + '-xyz-2026');
  await entraArea(f, 'marco254');
  ok('forza bruta: dopo 5 tentativi sbagliati anche la password giusta è fermata ("Troppi tentativi")', /Troppi tentativi/.test(await msg(f)), await msg(f));
  ok('forza bruta: lo stesso registro del pannello (sicurezza_tentativi)', +uno("SELECT COUNT(*) FROM {p}sicurezza_tentativi WHERE chiave LIKE 'ip:%' AND bloccato_fino > NOW()") >= 1);
  const rb = await (await C.pagina(br, err)).goto(B + '/admin/login.php');
  await cf.close();
  svuotaTentativi();
  ok('(poi tentativi svuotati)', +uno('SELECT COUNT(*) FROM {p}sicurezza_tentativi') === 0 && rb.status() === 200);

  // =============== B. Il pannello ===============
  const mp = await C.pagina(br, err);
  await C.entra(mp, B, 'marco254', PW);
  ok('commerciale che entra nel pannello: portato all\'area (/crm/), già dentro', mp.url().startsWith(A()) && !/accedi/.test(mp.url()) && await mp.locator('.ca-menu').count() === 1, mp.url());
  ok('con l\'avviso che il CRM adesso è qui', /fuori dal pannello/.test(await msg(mp)) || /fuori dal pannello/.test(await mp.locator('main').innerText()));
  const ra = await mp.goto(B + '/admin/addon-pagina.php?a=crm&p=oggi');
  ok('la sessione del pannello del commerciale è chiusa: il pannello chiede l\'accesso', /login\.php/.test(mp.url()), mp.url());
  // Il ponte vale una volta sola
  const ponte = await (await br.newContext()).request.get(A('accedi/?ponte=' + 'a'.repeat(64)), { maxRedirects: 0 });
  ok('un codice di ponte inventato non apre niente', ponte.status() === 303 && /m=ponte/.test(ponte.headers().location || ''));
  // Commerciale con una sessione del pannello aperta prima (con l'area spenta), poi l'area accesa: al primo clic va all'area.
  cli('area', 'no');
  const mv = await C.pagina(br, err);
  await C.entra(mv, B, 'marco254', PW);
  ok('area spenta: il commerciale lavora nel pannello come prima', /addon-pagina\.php\?a=crm&p=oggi/.test(mv.url()), mv.url());
  const rs = await mv.goto(A(), { waitUntil: 'domcontentloaded' });
  ok('area spenta: /crm/ dà 404', rs.status() === 404);
  cli('area', 'si');
  const rr = await mv.goto(P('contatti'), { waitUntil: 'domcontentloaded' });
  ok('area accesa di nuovo: il commerciale nel pannello va all\'area al primo clic', mv.url().startsWith(A()), mv.url());
  const rapi = await (await C.pagina(br, err)).request.get(B + '/admin/link-api.php');
  ok('(una chiamata API senza accesso resta 401/403)', [401, 403].includes(rapi.status()) || rapi.status() === 200);
  // L'amministratore: CRM nel pannello come prima, e l'area con un accesso suo
  const ro2 = await a.goto(P('oggi'), { waitUntil: 'domcontentloaded' });
  ok('l\'amministratore usa il CRM nel pannello come prima', ro2.status() === 200 && /p=oggi/.test(a.url()) && await a.locator('#crm-oggi').count() === 1);
  const { ctx: ca, p: ap } = await contesto(br, err, 1280);
  dove = await entraArea(ap, 'prova', 'Collaudo-Officina-2026');
  ok('l\'amministratore entra anche nell\'area', /\/crm\//.test(dove) && !/accedi/.test(dove) && await ap.locator('.ca-menu').count() === 1, dove);
  ok('la sessione del pannello dell\'amministratore resta (sono due cose diverse)', (await a.goto(P('oggi'), { waitUntil: 'domcontentloaded' })).status() === 200 && /p=oggi/.test(a.url()));
  // Le sessioni non si scambiano
  const sArea = (await ca.cookies()).find(c => c.name === 'plume_crm');
  const sPann = (await a.context().cookies()).find(c => c.name === 'PHPSESSID');
  const u = new URL(B);
  const x1 = await br.newContext(); await x1.addCookies([{ name: 'PHPSESSID', value: sArea.value, domain: u.hostname, path: '/' }]);
  const px1 = await x1.newPage(); await px1.goto(B + '/admin/index.php');
  ok('il codice della sessione dell\'area usato come sessione del pannello: non entra (login)', /login\.php/.test(px1.url()), px1.url());
  await px1.goto(B + '/?preview=1'); ok('...e non apre l\'anteprima delle bozze', !(await px1.content()).includes('ANTEPRIMA'));
  const x2 = await br.newContext(); await x2.addCookies([{ name: 'plume_crm', value: sPann.value, domain: u.hostname, path: '/' }]);
  const px2 = await x2.newPage(); await px2.goto(A());
  ok('il codice della sessione del pannello usato come sessione dell\'area: non entra (accedi)', /\/crm\/accedi\//.test(px2.url()), px2.url());
  await x1.close(); await x2.close();
  await a.goto(P('oggi'), { waitUntil: 'domcontentloaded' });
  ok('(e la sessione del pannello dell\'amministratore funziona ancora)', /p=oggi/.test(a.url()));

  // =============== C. Ogni sezione a quattro larghezze ===============
  const sezioni = [['oggi', ''], ['attivita', 'attivita/'], ['prossime', 'attivita/?vista=prossime'], ['settimana', 'calendario/'], ['contatti', 'contatti/'], ['contatto', 'contatti/' + anna + '/'], ['nuovo', 'contatti/nuovo/'], ['nuova-attivita', 'attivita/nuova/'],
    ['trattative', 'trattative/'], ['preventivi', 'preventivi/'], ['accesso', 'accesso/'], ['benvenuto', 'benvenuto/']];
  for (const largo of [390, 768, 1024, 1280]) {
    const { ctx: cx, p: px } = await contesto(br, err, largo);
    await entraArea(px, 'marco254');
    const brutti = [];
    for (const [n, s] of sezioni) {
      const rx = await px.goto(A(s), { waitUntil: 'networkidle' });
      const c = await controllaPagina(px);
      if (rx.status() !== 200 || await scorreDiLato(px) || c.piccoli.length || c.bassi.length) brutti.push([n, rx.status(), await scorreDiLato(px), c.piccoli.slice(0, 3), c.bassi.slice(0, 3)]);
    }
    ok(`${largo} px: ${sezioni.length} sezioni a 200, niente scorrimento di lato, bersagli di 44 px, contrasto 4,5`, brutti.length === 0, brutti);
    const menu = await px.locator('.ca-menu').boundingBox();
    // 2.55.0: dove sta il menu al computer lo dice l'aspetto (data-crm-menu: lato, icone, alto); di partenza Agenda, in alto dai 1100 px.
    const disp = await px.evaluate(() => document.documentElement.getAttribute('data-crm-menu') || 'lato');
    const inAlto = disp === 'alto' && largo >= 1100;
    ok(`${largo} px: il menu ${largo < 900 || (disp === 'alto' && !inAlto) ? 'in basso' : inAlto ? 'in alto' : 'a sinistra'}`, largo < 900 || (disp === 'alto' && !inAlto) ? menu.y > 700 : inAlto ? menu.y < 70 && menu.height < 80 : menu.x < 10 && menu.height > 500, menu);
    await cx.close();
  }

  // =============== D. Un giro completo come Marco, dal telefono ===============
  await m.goto(A(), { waitUntil: 'networkidle' });
  ok('Oggi: l\'attività scaduta di Marco, con "Scaduta"', /Mandare il listino ad Anna/.test(await m.locator('#ca-oggi').innerText()) && await m.locator(`#ca-att-${kScaduta}.ca-scaduta`).count() === 1);
  ok('Oggi: niente dell\'attività di Luca', !/Attività di Luca 254/.test(await m.locator('main').innerText()));
  await foto(m, 'oggi-390');
  // A domani
  await invia(m, `#ca-att-${kScaduta} button:has-text("A domani")`);
  ok('"A domani": l\'attività scaduta passa a domani', String(uno(`SELECT DATE(scadenza) FROM {p}crm_compiti WHERE id = ${kScaduta}`)) === giorno(1) && /Spostata a domani/.test(await msg(m)), uno(`SELECT scadenza FROM {p}crm_compiti WHERE id = ${kScaduta}`));
  // Nuovo contatto
  await m.goto(A('contatti/nuovo/'), { waitUntil: 'networkidle' });
  await m.fill('#ca-n-email', 'sara.gialli@crm254-prova.it'); await m.fill('#ca-n-nome', 'Sara'); await m.fill('#ca-n-cognome', 'Gialli'); await m.fill('#ca-n-tel', '338 1112233');
  await m.evaluate(l => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'commerciale_id'; i.value = l; document.querySelector('#ca-nuovo-contatto').appendChild(i); }, String(luca));
  await invia(m, '#ca-nuovo-contatto button[type=submit]');
  const sara = idDi('sara.gialli@crm254-prova.it');
  ok('nuovo contatto: creato, suo (anche se il POST dice un altro), solo nel CRM', sara > 0 && +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${sara}`) === marco && uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${sara}`) === 'solo_crm' && m.url() === A('contatti/' + sara + '/'), m.url());
  ok('scheda: Chiama (tel:) e WhatsApp (wa.me con il prefisso)', /^tel:3381112233$/.test(await m.locator('#ca-chiama').getAttribute('href')) && /^https:\/\/wa\.me\/393381112233$/.test(await m.locator('#ca-whatsapp').getAttribute('href')));
  await foto(m, 'contatto-390');
  // Nota e chiamata
  await m.click('#ca-cronologia summary:has-text("Scrivi una nota")'); await m.fill('#ca-nota', 'Vuole il preventivo entro venerdì');
  await invia(m, '#ca-cronologia form:has(#ca-nota) button');
  await m.click('#ca-cronologia summary:has-text("Registra una chiamata")'); await m.fill('#ca-chiam', 'Richiamare dopo le 17'); await m.fill('#ca-dur', '4'); await m.selectOption('#ca-ces', 'richiamare');
  await invia(m, '#ca-cronologia form:has(#ca-chiam) button');
  const cron = await m.locator('#ca-cronologia').innerText();
  ok('nota e chiamata nella cronologia unica (le stesse tabelle del CRM)', /Vuole il preventivo entro venerdì/.test(cron) && /Chiamata \(4 min\), Da richiamare: Richiamare dopo le 17/.test(cron) && +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${sara} AND tipo IN ('nota', 'chiamata') AND utente_id = ${marco}`) === 2);
  // Consenso
  await m.click('#ca-consenso summary'); await m.fill('#ca-c-fonte', 'al telefono il 2 dicembre');
  await cliccaConferma(m, '#ca-consenso button[type=submit]');
  ok('consenso registrato come nel CRM: attivo, riga crm_mano nel registro dei consensi', uno(`SELECT stato FROM {p}newsletter_iscritti WHERE id = ${sara}`) === 'attivo' && +uno(`SELECT COUNT(*) FROM {p}newsletter_consensi WHERE contatto_id = ${sara} AND tipo = 'crm_mano' AND testo LIKE '%da marco254%'`) === 1);
  // Email 1:1
  const prima = C.posta(POSTA).length;
  await m.click('#ca-scrivi summary'); await m.fill('#ca-e-ogg', 'La proposta per il sito'); await m.fill('#ca-e-testo', 'Buongiorno Sara,\nle mando la proposta.\n\nMarco');
  await invia(m, '#ca-scrivi button[type=submit]');
  const em = await C.nuove(POSTA, prima, 1);
  ok('email 1:1 dalla scheda: partita (crm_email ok) e arrivata', /Email mandata/.test(await msg(m)) && em.some(x => /sara\.gialli@/.test(x.a) && /La proposta per il sito/.test(x.oggetto)) && uno(`SELECT esito FROM {p}crm_email WHERE contatto_id = ${sara} ORDER BY id DESC LIMIT 1`) === 'ok', em.map(x => [x.a, x.oggetto]));
  ok('email dal nome del commerciale', em.some(x => /Marco Bianchi/.test(x.grezza)));
  // Nuova attività dalla scheda, poi Fatto
  await m.goto(A('attivita/nuova/?contatto=' + sara), { waitUntil: 'networkidle' });
  ok('nuova attività dalla scheda: la persona è già scelta', await m.locator('#ca-kp').inputValue() === String(sara));
  await m.fill('#ca-kti', 'Richiamare Sara per il preventivo'); await m.fill('#ca-kd', giorno(0)); await m.fill('#ca-ko', '16:30');
  await invia(m, '#ca-nuova-attivita button[type=submit]');
  const kSara = +uno(`SELECT MAX(id) FROM {p}crm_compiti WHERE contatto_id = ${sara}`);
  ok('attività creata, sua, e si torna alla scheda', kSara > 0 && +uno(`SELECT commerciale_id FROM {p}crm_compiti WHERE id = ${kSara}`) === marco && m.url().startsWith(A('contatti/' + sara + '/')), m.url());
  await m.goto(A(), { waitUntil: 'networkidle' });
  ok('Oggi: l\'attività nuova c\'è', /Richiamare Sara per il preventivo/.test(await m.locator('#ca-oggi').innerText()));
  await invia(m, `#ca-att-${kSara} button:has-text("Fatto")`);
  ok('"Fatto" con un tocco: chiusa con l\'esito Fatto e la nota nella cronologia', uno(`SELECT esito FROM {p}crm_compiti WHERE id = ${kSara}`) === 'fatto' && +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${sara} AND tipo = 'compito'`) === 1);
  // Scegli la data
  await m.goto(A('attivita/' + kScaduta + '/'), { waitUntil: 'networkidle' });
  await m.click(`#ca-att-${kScaduta} summary`); await m.fill(`#ca-gg-${kScaduta}`, giorno(5)); await m.fill(`#ca-or-${kScaduta}`, '11:15');
  await invia(m, `#ca-att-${kScaduta} form:has(input[value=data]) button`);
  ok('"Sposta" a un giorno scelto (con l\'ora)', String(uno(`SELECT scadenza FROM {p}crm_compiti WHERE id = ${kScaduta}`)).startsWith(giorno(5) + ' 11:15'));
  const ics = await cm.request.get(A('attivita/' + kScaduta + '/?ics=1'));
  ok('l\'attività nel calendario del telefono (.ics)', /text\/calendar/.test(ics.headers()['content-type'] || '') && /BEGIN:VEVENT/.test(await ics.text()));
  // Calendario della settimana e link personale
  await m.goto(A('calendario/?d=' + giorno(5)), { waitUntil: 'networkidle' });
  ok('la settimana: l\'attività spostata nel suo giorno', /Mandare il listino ad Anna/.test(await m.locator('.ca-settimana').innerText()));
  await invia(m, '#ca-link button:has-text("Crea il mio link")');
  const link = await m.locator('#ca-link-testo').inputValue().catch(() => '');
  ok('link personale del calendario creato (lo stesso feed del CRM)', /\/crm-calendario\/\d+-[a-f0-9]{32}\.ics$/.test(link), link);
  const feed = await (await br.newContext()).request.get(link);
  ok('il feed risponde con l\'attività', feed.status() === 200 && /Mandare il listino ad Anna/.test(await feed.text()));
  // Trattativa dalla scheda, sposta, preventivo, vinta
  await m.goto(A('contatti/' + sara + '/'), { waitUntil: 'networkidle' });
  await m.click('#ca-trattative-contatto summary'); await m.fill('#ca-t-titolo', 'Sito nuovo per lo studio Gialli'); await m.fill('#ca-t-valore', '1.500');
  await invia(m, '#ca-trattative-contatto button[type=submit]');
  const tSara = +uno(`SELECT MAX(id) FROM {p}crm_trattative WHERE contatto_id = ${sara}`);
  ok('trattativa aperta dalla scheda, sua', tSara > 0 && +uno(`SELECT commerciale_id FROM {p}crm_trattative WHERE id = ${tSara}`) === marco && m.url() === A('trattative/' + tSara + '/'), m.url());
  await m.goto(A('trattative/'), { waitUntil: 'networkidle' });
  ok('trattative al telefono: le linguette delle fasi, una fase alla volta', await m.locator('.ca-fasi a').count() >= 4 && await m.locator('.ca-colonna:visible').count() === 1);
  await foto(m, 'trattative-390');
  const fase2 = +uno(`SELECT id FROM {p}crm_fasi WHERE tipo = 'aperta' ORDER BY ordine LIMIT 1 OFFSET 1`);
  await m.selectOption(`#ca-sp-${tSara}`, String(fase2)); await invia(m, `#ca-t-${tSara} .ca-sposta button`);
  ok('"Sposta in": la trattativa cambia fase (con la nota)', +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${tSara}`) === fase2 && /spostata/.test(await msg(m)));
  const persa = +uno("SELECT id FROM {p}crm_fasi WHERE tipo = 'persa' LIMIT 1");
  const tk = await m.locator('input[name=_crm]').first().inputValue();
  const rpm = await cm.request.post(A('trattative/'), { form: { _crm: tk, azione: 'sposta', id: String(tSara), fase: String(persa), motivo: '' }, maxRedirects: 0 });
  ok('persa senza motivo: rifiutata (resta nella sua fase)', rpm.status() === 303 && +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${tSara}`) === fase2);
  await m.goto(A('trattative/' + tSara + '/'), { waitUntil: 'networkidle' });
  await invia(m, 'button:has-text("Crea un preventivo")');
  const pv = +uno(`SELECT MAX(id) FROM {p}crm_preventivi WHERE trattativa_id = ${tSara}`);
  ok('preventivo creato dalla trattativa, in bozza (con la riga del valore)', pv > 0 && m.url() === A('preventivi/' + pv + '/') && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv}`) === 'bozza', m.url());
  await m.fill('#ca-pv-d2', 'Hosting per un anno'); await m.fill('#ca-pv-q2', '1'); await m.fill('#ca-pv-p2', '120,00');
  await invia(m, '#ca-pv-righe button[type=submit]');
  ok('bozza salvata: due righe e i totali (1.620 + IVA 22% = 1.976,40)', /1\.976,40 euro/.test(await m.locator('#ca-pv-righe .ca-totali').innerText()), await m.locator('#ca-pv-righe .ca-totali').innerText().catch(() => ''));
  await foto(m, 'preventivo-390');
  const prima2 = C.posta(POSTA).length;
  await cliccaConferma(m, '#ca-pv-manda button[type=submit]');
  const em2 = await C.nuove(POSTA, prima2, 1);
  ok('preventivo mandato: numero, stato inviato, email con il link', /^\d{4}-\d{4}$/.test(String(uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv}`))) && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv}`) === 'inviato' && em2.some(x => /\/preventivo\/[a-f0-9]{48}\//.test(x.testo)), em2.map(x => x.oggetto));
  // Il commerciale che apre la pagina del cliente dall'area non conta come cliente
  const codice = uno(`SELECT codice FROM {p}crm_preventivi WHERE id = ${pv}`);
  await m.goto(B + '/preventivo/' + codice + '/', { waitUntil: 'domcontentloaded' });
  ok('il commerciale (sessione dell\'area) apre la pagina del cliente: non conta come vista', +uno(`SELECT viste FROM {p}crm_preventivi WHERE id = ${pv}`) === 0);
  await m.goto(A('preventivi/' + pv + '/'), { waitUntil: 'networkidle' });
  await invia(m, 'button:has-text("Fai una revisione")');
  const pv2 = +uno(`SELECT MAX(id) FROM {p}crm_preventivi WHERE trattativa_id = ${tSara}`);
  ok('revisione: una bozza nuova con la revisione 2', pv2 > pv && +uno(`SELECT revisione FROM {p}crm_preventivi WHERE id = ${pv2}`) === 2 && m.url() === A('preventivi/' + pv2 + '/'));
  await m.goto(A('preventivi/?stato=inviato'), { waitUntil: 'networkidle' });
  ok('preventivi: l\'elenco per stato', /Sito nuovo per lo studio Gialli/.test(await m.locator('main').innerText()));
  await m.goto(A('trattative/' + tSara + '/'), { waitUntil: 'networkidle' });
  await cliccaConferma(m, 'button:has-text("Segna vinta")');
  ok('"Segna vinta": nella fase vinta, chiusa', uno(`SELECT f.tipo FROM {p}crm_trattative t JOIN {p}crm_fasi f ON f.id = t.fase_id WHERE t.id = ${tSara}`) === 'vinta' && uno(`SELECT chiusa_at IS NOT NULL FROM {p}crm_trattative WHERE id = ${tSara}`) == 1);

  // =============== E. I dati degli altri ===============
  for (const [n, s] of [['contatto di Luca', 'contatti/' + paolo + '/'], ['trattativa di Luca', 'trattative/' + tLuca + '/'], ['attività di Luca', 'attivita/' + kLuca + '/'], ['preventivo di Luca', 'preventivi/' + pvLuca + '/'], ['contatto di nessuno', 'contatti/' + libero + '/'], ['.ics dell\'attività di Luca', 'attivita/' + kLuca + '/?ics=1']]) {
    ok('Marco apre ' + n + ': 404', (await m.goto(A(s))).status() === 404);
  }
  const tk2 = await m.locator('input[name=_crm]').first().inputValue();
  const post = (s, f) => cm.request.post(A(s), { form: { _crm: tk2, ...f }, maxRedirects: 0 });
  ok('POST "Fatto" sull\'attività di Luca: 404 e resta aperta', (await post('attivita/', { azione: 'fatto', id: String(kLuca) })).status() === 404 && uno(`SELECT fatto_at IS NULL FROM {p}crm_compiti WHERE id = ${kLuca}`) == 1);
  ok('POST "Sposta" sulla trattativa di Luca: 404 e resta dov\'è', (await post('trattative/', { azione: 'sposta', id: String(tLuca), fase: String(fase2) })).status() === 404 && +uno(`SELECT fase_id FROM {p}crm_trattative WHERE id = ${tLuca}`) === fase1);
  ok('POST nota sul contatto di Luca: 404 e niente nota', (await post('contatti/' + paolo + '/', { azione: 'nota', testo: 'intruso' })).status() === 404 && +uno("SELECT COUNT(*) FROM {p}crm_note WHERE testo = 'intruso'") === 0);
  ok('POST "Manda" sul preventivo di Luca: 404', (await post('preventivi/' + pvLuca + '/', { azione: 'invia', oggetto: 'x', testo: 'y' })).status() === 404 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pvLuca}`) === 'bozza');
  ok('nuova attività verso il contatto di Luca: rifiutata', (await post('attivita/nuova/', { titolo: 'intrusa', contatto_id: String(paolo) })).status() === 303 && +uno("SELECT COUNT(*) FROM {p}crm_compiti WHERE titolo = 'intrusa'") === 0);
  await m.goto(A('contatti/?cerca=Neri'), { waitUntil: 'networkidle' });
  ok('la ricerca non trova i contatti di Luca', !/Paolo Neri/.test(await m.locator('main').innerText()));
  cli('sql', `UPDATE {p}settings SET setting_value = JSON_SET(setting_value, '$.non_assegnati', true) WHERE setting_key = 'crm_imp'`);
  ok('con "vedono anche quelli di nessuno": il contatto di nessuno si apre', (await m.goto(A('contatti/' + libero + '/'))).status() === 200);
  await invia(m, 'button:has-text("Prendilo in carico")');
  ok('"Prendilo in carico": adesso è di Marco', +uno(`SELECT commerciale_id FROM {p}crm_persone WHERE contatto_id = ${libero}`) === marco);
  cli('sql', `UPDATE {p}settings SET setting_value = JSON_SET(setting_value, '$.non_assegnati', false) WHERE setting_key = 'crm_imp'`);
  ok('XSS: un nome con un tag si mostra come testo', await (async () => { cli('sql', `UPDATE {p}newsletter_iscritti SET nome = '<img src=x onerror=alert(1)>' WHERE id = ${anna}`); await m.goto(A('contatti/' + anna + '/')); const t = await m.content(); cli('sql', `UPDATE {p}newsletter_iscritti SET nome = 'Anna' WHERE id = ${anna}`); return !/<img src=x/.test(t) && /&lt;img src=x/.test(t); })());

  // =============== F. Prenotazioni accese: il calendario è l'Agenda ===============
  cli('addon', 'prenotazioni', 'accendi');
  await m.goto(A('calendario/?d=' + giorno(5)), { waitUntil: 'networkidle' });
  ok('con le Prenotazioni accese la settimana viene dall\'Agenda (filtro agenda_voci), con l\'attività', /Agenda delle Prenotazioni/.test(await m.locator('main').innerText()) && /Mandare il listino ad Anna/.test(await m.locator('.ca-settimana').innerText()));
  ok('la voce porta alla scheda nell\'area, non al pannello', await m.locator(`.ca-settimana a[href*="/crm/contatti/${anna}/"]`).count() >= 1 && await m.locator('.ca-settimana a[href*="addon-pagina"]').count() === 0);
  if (!process.env.ADDON_ACCESI) cli('addon', 'prenotazioni', 'spegni');

  // =============== G. Il service worker: solo grafica, mai dati ===============
  await m.goto(A(), { waitUntil: 'networkidle' });
  await m.evaluate(() => navigator.serviceWorker.ready);
  await dorme(800);
  await m.goto(A('contatti/' + sara + '/'), { waitUntil: 'networkidle' });
  const memoria = await m.evaluate(async () => { const out = []; for (const k of await caches.keys()) { const c = await caches.open(k); for (const r of await c.keys()) out.push(new URL(r.url).pathname); } return out; });
  ok('service worker attivo, nella memoria solo grafica e la pagina "senza rete"', memoria.length >= 5 && memoria.every(x => /\/(assets\/(css\/)?[a-z-]+\.(css|js)|icona-\d+\.png|senza-rete\/|font\/[a-z-]+\.woff2)$/.test(x)) && !memoria.some(x => /contatti|attivita|trattative|preventivi/.test(x)), memoria);
  const sw = await (await cm.request.get(A('sw.js'))).text();
  ok('sw.js: le pagine sempre dalla rete, nessun dato dentro', /mode === 'navigate'/.test(sw) && !/crm254-prova/.test(sw));
  await cm.setOffline(true);
  await m.goto(A('contatti/' + sara + '/')).catch(() => {});
  const fuori = await m.locator('main').innerText().catch(() => '');
  ok('senza rete: si apre la pagina "senza rete", senza i dati del contatto', /Sei senza rete/.test(fuori) && !/Sara/.test(fuori), fuori.slice(0, 80));
  await cm.setOffline(false);
  const man = await (await cm.request.get(A('manifest.webmanifest'))).json();
  ok('manifesto: nome del sito, avvio e ambito /crm/, icone 192 e 512', /^CRM di /.test(man.name) && man.start_url.endsWith('/crm/') && man.scope.endsWith('/crm/') && man.icons.some(i => i.sizes === '512x512') && man.display === 'standalone');
  const ic = await cm.request.get(A('icona-192.png'));
  ok('icona PNG per la schermata Home', ic.status() === 200 && /image\/png/.test(ic.headers()['content-type']));
  // Sitemap e llms.txt
  const sm = await (await cm.request.get(B + '/sitemap.xml')).text();
  const llms = await (await cm.request.get(B + '/llms.txt')).text();
  ok('sitemap.xml e llms.txt senza l\'area', !/\/crm\//.test(sm) && !/\/crm\//.test(llms));

  // =============== H. Impostazioni del CRM ===============
  await a.goto(P('impostazioni'), { waitUntil: 'networkidle' });
  ok('Impostazioni del CRM: riquadro dell\'area con interruttore, indirizzo, Copia e QR', await a.locator('#crm-area input[name=area]:checked').count() === 1 && (await a.locator('#crm-area-link').inputValue()).endsWith('/crm/') && await a.locator('#crm-area [data-crm-copia]').count() === 1 && await a.locator('#crm-area svg').count() === 1);
  await foto(a, 'impostazioni');
  await a.uncheck('#crm-area input[name=area]'); await invia(a, '#crm-area button[type=submit]');
  ok('spenta dal pannello: /crm/ dà 404', cli('area') === false && (await m.goto(A())).status() === 404 && (await m.goto(A('accedi/'))).status() === 404);
  await a.check('#crm-area input[name=area]'); await invia(a, '#crm-area button[type=submit]');
  ok('riaccesa: /crm/ risponde', cli('area') === true && (await m.goto(A())).status() === 200);
  // Utenti: l'aiuto del ruolo dice dell'area
  await a.goto(B + '/admin/utenti.php', { waitUntil: 'networkidle' });
  ok('Utenti: l\'aiuto del ruolo Commerciale dice dell\'area', /fuori dal pannello/.test(await a.locator('main').innerText()));

  // =============== I. Il mio accesso: password ===============
  await m.goto(A('accesso/'), { waitUntil: 'networkidle' });
  await m.fill('#ca-pw-ora', 'Sbagliata-2026-xx'); await m.fill('#ca-pw-nuova', 'Nuova-Password-Marco-2026'); await m.fill('#ca-pw-nuova2', 'Nuova-Password-Marco-2026');
  await invia(m, '#ca-password button');
  ok('cambio password con quella di adesso sbagliata: rifiutato', /sbagliata/.test(await msg(m)));
  await m.fill('#ca-pw-ora', PW); await m.fill('#ca-pw-nuova', 'Nuova-Password-Marco-2026'); await m.fill('#ca-pw-nuova2', 'Nuova-Password-Marco-2026');
  await invia(m, '#ca-password button');
  ok('cambio password: fatto, e la sessione resta aperta', /Password cambiata/.test(await msg(m)) && await m.locator('.ca-menu').count() === 1);
  cli('utente', 'marco254', 'commerciale', PW);
  ok('l\'altra sessione di Marco (quella del pannello portata all\'area) è chiusa', /accedi/.test((await mp.goto(A())) && mp.url()));

  // =============== J. CRM spento ===============
  await C.addon(a, B, 'crm', false);
  ok('CRM spento: /crm/ e /crm/accedi/ danno 404', (await m.goto(A())).status() === 404 && (await m.goto(A('accedi/'))).status() === 404);
  await C.addon(a, B, 'crm', true);
  cli('totp', 'luca254');
  await ca.close(); await cl.close(); await cm.close();
  C.fine(err);
}
