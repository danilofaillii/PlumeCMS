// Il CRM della 2.52.0 provato nel browser come l'amministratore, due commerciali e un visitatore ("niente roba ridondata", regola
// di Danilo): "Chi è sul sito adesso" (il riconoscimento dopo il clic su un link tracciato di un'email della newsletter, con le
// visite registrate dalle Statistiche; niente riconoscimento senza consenso, dopo la disiscrizione, con "Rifiuta" del banner o con le
// Statistiche spente; pagine importanti con l'attività una sola volta; Oggi che si aggiorna da solo; Pagine visitate e cronologia)
// e i preventivi che il cliente accetta online (dall'inizio alla fine con accetta e rifiuta, scaduto e rinnovo, revisione, Vetrina
// accesa e spenta, il Commerciale che non vede quelli degli altri).
// Su un sito appena installato (anche senza kit), con il server di posta finto:
//   python3 -I prove/smtp-finto.py <porta smtp> <cartella posta> &
// uso: node prove/prova-crm-252.js <base> <cartella del CMS> <porta smtp> <cartella posta> [cartella foto]
// Usa prove/crm-interno-cli.php. Lascia dati di prova (@crm252-prova.it): va su un sito da buttare.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, SMTP, POSTA, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
const P = (p, q = '') => B + '/admin/addon-pagina.php?a=crm&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const righe = q => { const r = cli('sql', q); return Array.isArray(r) ? r : []; };
const idDi = e => +uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = '${e}'`);
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm252-${nome}.png`, fullPage: true }); };
const flash = async p => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
const posta = () => C.posta(POSTA);
const svuotaPosta = () => { for (const f of fs.readdirSync(POSTA)) if (f.endsWith('.eml')) fs.unlinkSync(path.join(POSTA, f)); };
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
const dorme = ms => new Promise(r => setTimeout(r, ms));
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const ANNO = new Date().getFullYear();

(async () => {
  fs.mkdirSync(POSTA, { recursive: true });
  const br = await chromium.launch();
  try { await prova(br); } finally { await br.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });

/** Un visitatore del sito: un browser senza accesso al pannello, che le Statistiche contano (niente "Headless" nel nome). */
async function visitatore(br) {
  const ctx = await br.newContext({ userAgent: UA, locale: 'it-IT', viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  return { ctx, p };
}
const cookieCrm = async ctx => (await ctx.cookies()).find(c => c.name === 'plume_contatto');
const visite = id => righe(`SELECT pagina FROM {p}stat_persone WHERE contatto_id = ${id} ORDER BY id`).map(r => r.pagina);
/** Le visite scritte più di 30 secondi fa (la stessa pagina ricaricata entro 30 secondi non si scrive due volte). */
const invecchia = id => cli('sql', `UPDATE {p}stat_persone SET quando = DATE_SUB(quando, INTERVAL 2 MINUTE) WHERE contatto_id = ${id}`);
const link = (id, url, camp = 1) => String(cli('link', id, camp, url));

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  ok('CRM acceso', /acces|CRM/i.test(await C.addon(a, B, 'crm', true)));
  cli('addon', 'statistiche', 'spegni'); cli('addon', 'vetrina', 'spegni');
  // 2.54.0: con l'area dei commerciali accesa (di partenza) il Commerciale non apre il pannello: va a /crm/ (prova-crm-254.js).
  // Qui si provano le pagine del CRM nel pannello, che restano per il Commerciale quando l'area è spenta: la si spegne.
  cli('area', 'no');
  cli('smtp', SMTP);
  svuotaPosta();
  const marco = cli('utente', 'marco252', 'commerciale', PW), luca = cli('utente', 'luca252', 'commerciale', PW);
  ok('due commerciali', marco > 0 && luca > 0);
  const semina = (e, nome, cognome, stato, comm, tracc = 1) => {
    cli('sql', `INSERT IGNORE INTO {p}newsletter_iscritti (email, nome, cognome, stato, fonte, consenso_versione, consenso_at, tracciamento, creato, aggiornato) VALUES ('${e}', '${nome}', '${cognome}', '${stato}', 'modulo', 'v1', NOW(), ${tracc}, NOW(), NOW())`);
    const id = idDi(e);
    cli('sql', `INSERT INTO {p}crm_persone (contatto_id, commerciale_id, creato, aggiornato) VALUES (${id}, ${comm}, NOW(), NOW()) ON DUPLICATE KEY UPDATE commerciale_id = ${comm}`);
    return id;
  };
  const anna = semina('anna.verdi@crm252-prova.it', 'Anna', 'Verdi', 'attivo', luca);
  const bruno = semina('bruno.neri@crm252-prova.it', 'Bruno', 'Neri', 'attivo', luca, 0);
  const carla = semina('carla.bianchi@crm252-prova.it', 'Carla', 'Bianchi', 'solo_crm', marco);
  const dario = semina('dario.gialli@crm252-prova.it', 'Dario', 'Gialli', 'attivo', marco);
  ok('quattro contatti di prova', anna && bruno && carla && dario);

  // =============== A1. Statistiche spente: la funzione non c'è ===============
  await a.goto(P('oggi'), { waitUntil: 'networkidle' });
  ok('Oggi con le Statistiche spente: "Sul sito adesso" dice che serve l\'addon, con il rimando alle impostazioni', /Statistiche delle visite/.test(await a.locator('#crm-adesso').innerText()) && await a.locator('#crm-adesso a[href*="impostazioni"]').count() === 1);
  await a.goto(P('contatti', '&id=' + anna), { waitUntil: 'networkidle' });
  ok('scheda con le Statistiche spente: "Pagine visitate" dice che servono le Statistiche', /Statistiche delle visite/.test(await a.locator('#crm-visite').innerText()));
  await a.goto(P('impostazioni'), { waitUntil: 'networkidle' });
  ok('Impostazioni: il riquadro "Chi è sul sito adesso" con "Accendi le Statistiche"', await a.locator('#crm-sito button[value=statistiche_accendi]').count() === 1);
  ok('Impostazioni: "Riconosci..." spento di partenza, e lo dice', !(await a.locator('#crm-sito input[name=riconosci]').isChecked()) && /Spento di partenza/.test(await a.locator('#crm-sito').innerText()));
  ok('Impostazioni: la regola del punteggio "Ogni visita a una pagina importante"', await a.locator('#crm-p-pagina').count() === 1);
  const v0 = await visitatore(br);
  await v0.p.goto(link(anna, B + '/blog/'));
  ok('clic con la funzione spenta: si arriva alla pagina, nessun cookie del CRM', /\/blog\/$/.test(v0.p.url()) && !(await cookieCrm(v0.ctx)), v0.p.url());
  await v0.ctx.close();
  await invia(a, '#crm-sito button[value=statistiche_accendi]');
  ok('"Accendi le Statistiche": acceso', /Statistiche delle visite accese/.test(await flash(a)) && await a.locator('#crm-sito button[value=statistiche_accendi]').count() === 0);

  // =============== A2. Acceso, con le pagine importanti ===============
  await a.check('#crm-sito input[name=riconosci]');
  await a.fill('#crm-pagine', '/contatti/\nhttps://male.example/prezzi/\n' + B + '/servizi/?x=1\n/contatti');
  await invia(a, '#crm-sito form.crm-modulo button[type=submit]');
  ok('salvato: le pagine di un altro sito si scartano e si dice', /acceso, 2 pagine importanti/.test(await flash(a)) && /male\.example/.test(await flash(a)), await flash(a));
  ok('le pagine salvate come percorsi del sito, senza doppioni', (await a.inputValue('#crm-pagine')).split('\n').join('|') === '/contatti/|/servizi/', await a.inputValue('#crm-pagine'));
  await foto(a, 'impostazioni-sito');
  const pagine = cli('riconosci', 'si');
  const idContatti = (pagine.find(x => x.url === '/contatti/') || {}).id;
  const fl = cli('flusso', JSON.stringify({ nome: 'CRM 252 pagina importante', stato: 'attiva', inneschi: [{ tipo: 'crm_visita', id: idContatti }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'attesa', x: 40, y: 200, dati: { minuti: 1440 } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('automazione con l\'innesco "CRM: visita una pagina importante del sito" salvata', typeof fl === 'number', fl);
  await a.goto(B + '/admin/newsletter-flussi.php?nuovo=1', { waitUntil: 'networkidle' });
  ok('automazioni: i due inneschi nuovi del CRM fra le scelte', /visita una pagina importante/.test(await a.content()) && /preventivo viene accettato o rifiutato/.test(await a.content()));
  await a.goto(B + '/admin/addon-pagina.php?a=statistiche&p=impostazioni', { waitUntil: 'networkidle' });
  ok('Statistiche, informativa: con la funzione accesa c\'è il paragrafo "Riconoscimento dei contatti della newsletter"', /Riconoscimento dei contatti della newsletter/.test(await a.inputValue('#st-privacy')) && await a.locator('#st-riconosciuti').count() === 1);

  // =============== A3. Il clic e le visite ===============
  const va = await visitatore(br);
  const puntiPrima = +uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${anna}`);
  await va.p.goto(link(anna, B + '/blog/'), { waitUntil: 'networkidle' });
  const ck = await cookieCrm(va.ctx);
  ok('dopo il clic su un link tracciato: si arriva alla pagina e c\'è il cookie del CRM', /\/blog\/$/.test(va.p.url()) && !!ck, va.p.url());
  ok('il cookie: HttpOnly, SameSite=Lax, circa 90 giorni, dentro solo un codice firmato (mai l\'email)', ck && ck.httpOnly && ck.sameSite === 'Lax' && ck.expires > Date.now() / 1000 + 85 * 86400 && /^v1\.\d+\.\d{10}\.[a-f0-9]{32}$/.test(ck.value) && !/@|anna/i.test(ck.value), ck);
  await dorme(400);
  ok('la pagina d\'arrivo è una visita riconosciuta (registrata dalle Statistiche)', visite(anna).join() === '/blog/', visite(anna));
  ok('il clic resta anche fra i clic della newsletter (come prima)', +uno(`SELECT COUNT(*) FROM {p}newsletter_eventi WHERE iscritto_id = ${anna} AND tipo = 'clic'`) >= 1);
  await va.p.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  await dorme(500);
  ok('la pagina importante: registrata', visite(anna).join() === '/blog/,/contatti/', visite(anna));
  const att1 = righe(`SELECT titolo, commerciale_id, origine FROM {p}crm_compiti WHERE contatto_id = ${anna} AND origine LIKE 'pagina importante%'`);
  ok('pagina importante: nasce un\'attività per il suo commerciale', att1.length === 1 && +att1[0].commerciale_id === luca && /Ha visitato \/contatti\//.test(att1[0].titolo), att1);
  ok('pagina importante: la nota nella cronologia', +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${anna} AND tipo = 'visita'`) === 1);
  ok('pagina importante: il punteggio cresce (5 punti di partenza)', +uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${anna}`) >= puntiPrima + 5, [puntiPrima, uno(`SELECT punteggio FROM {p}crm_persone WHERE contatto_id = ${anna}`)]);
  ok('pagina importante: parte l\'innesco delle automazioni (solo iscritti)', cli('corsi', anna).some(c => +c.flusso_id === fl));
  invecchia(anna);
  await va.p.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  await dorme(500);
  ok('la stessa pagina importante di nuovo: la visita si scrive, l\'attività no (una sola in 24 ore)', visite(anna).length === 3 && +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${anna} AND origine LIKE 'pagina importante%'`) === 1, visite(anna));
  await va.p.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  await dorme(300);
  ok('la stessa pagina ricaricata subito: non si scrive due volte', visite(anna).length === 3, visite(anna));
  ok('le visite anonime restano anonime: nella tabella delle visite niente id, niente email', !JSON.stringify(righe('SELECT * FROM {p}stat_visite')).includes('anna'));

  // =============== A4. Oggi, Commerciale, aggiornamento da solo ===============
  const l = await C.pagina(br, err); await C.entra(l, B, 'luca252', PW);
  await l.goto(P('oggi'), { waitUntil: 'networkidle' });
  const adL = await l.locator('#crm-adesso').innerText();
  ok('Oggi (Luca, il suo commerciale): Anna è sul sito, con la pagina e "pagina importante"', /Anna Verdi/.test(adL) && /\/contatti\//.test(adL) && /pagina importante/i.test(adL), adL.slice(0, 300));
  ok('Oggi: le pagine importanti delle ultime 24 ore', /Pagine importanti, ultime 24 ore/.test(adL) && /Ha visitato la pagina importante \/contatti\//.test(adL));
  await foto(l, 'oggi-adesso');
  const m = await C.pagina(br, err); await C.entra(m, B, 'marco252', PW);
  await m.goto(P('oggi'), { waitUntil: 'networkidle' });
  ok('Oggi (Marco): Anna non c\'è (è di Luca)', !/Anna Verdi/.test(await m.locator('#crm-adesso').innerText()));
  const jm = await m.context().request.get(P('oggi', '&adesso=1'), { headers: { Accept: 'application/json' } });
  ok('il riquadro dal fetch (Marco): JSON senza i contatti degli altri', jm.status() === 200 && !/Anna/.test((await jm.json()).html));
  // Oggi si aggiorna senza ricaricare: Dario (di Marco) arriva sul sito mentre Marco ha Oggi aperto.
  await m.evaluate(() => { window.__nonRicaricata = 1; });
  const vd = await visitatore(br);
  await vd.p.goto(link(dario, B + '/'), { waitUntil: 'networkidle' });
  await dorme(500);
  await m.waitForFunction(() => /Dario Gialli/.test(document.querySelector('#crm-adesso').innerText), null, { timeout: 60000 }).catch(() => {});
  ok('Oggi si aggiorna da solo (entro 45 secondi), senza ricaricare la pagina', /Dario Gialli/.test(await m.locator('#crm-adesso').innerText()) && await m.evaluate(() => window.__nonRicaricata === 1));
  await vd.ctx.close();

  // =============== A5. Scheda e cronologia ===============
  await l.goto(P('contatti', '&id=' + anna), { waitUntil: 'networkidle' });
  const sv = await l.locator('#crm-visite').innerText();
  ok('scheda: "Pagine visitate" con il giorno, le pagine e "importante"', /\d{2}\/\d{2}\/\d{4}/.test(sv) && /\/blog\//.test(sv) && /\/contatti\//.test(sv) && /importante/i.test(sv), sv.slice(0, 200));
  const cron = await l.locator('#crm-cronologia').innerText();
  const voci = (cron.match(/Visita al sito/g) || []).length;
  ok('cronologia: una voce per visita, non una per pagina', voci === 1 && /Visita al sito: 3 pagine/.test(cron) && /Pagine importanti: \/contatti\//.test(cron), cron.match(/Visita al sito[^\n]*/g));
  await foto(l, 'scheda-visite');

  // =============== A6. Niente riconoscimento senza consenso o dopo la disiscrizione ===============
  const vb = await visitatore(br);
  await vb.p.goto(link(bruno, B + '/blog/'), { waitUntil: 'networkidle' });
  ok('senza consenso al tracciamento: nessun cookie, nessuna visita', !(await cookieCrm(vb.ctx)) && visite(bruno).length === 0);
  await vb.ctx.close();
  const vc = await visitatore(br);
  await vc.p.goto(link(carla, B + '/blog/'), { waitUntil: 'networkidle' });
  ok('chi è solo nel CRM (non iscritto): nessun cookie', !(await cookieCrm(vc.ctx)) && visite(carla).length === 0);
  await vc.ctx.close();
  const vf = await visitatore(br);
  await vf.p.goto(link(anna, B + '/blog/').replace(/t=[a-f0-9]+/, 't=' + '0'.repeat(20)), { waitUntil: 'networkidle' });
  ok('link con la firma sbagliata: nessun cookie', !(await cookieCrm(vf.ctx)));
  await vf.ctx.close();
  cli('sql', `UPDATE {p}newsletter_iscritti SET tracciamento = 0 WHERE id = ${anna}`);
  invecchia(anna);
  const nPrima = visite(anna).length;
  await va.p.goto(B + '/', { waitUntil: 'networkidle' });
  await dorme(400);
  ok('tolto il consenso al tracciamento: il cookie si ignora al server (nessuna visita) e si toglie', visite(anna).length === nPrima && !(await cookieCrm(va.ctx)), visite(anna));
  cli('sql', `UPDATE {p}newsletter_iscritti SET tracciamento = 1 WHERE id = ${anna}`);
  await va.p.goto(link(anna, B + '/blog/'), { waitUntil: 'networkidle' });
  ok('di nuovo il consenso e un clic: cookie di nuovo', !!(await cookieCrm(va.ctx)));
  cli('sql', `UPDATE {p}newsletter_iscritti SET stato = 'uscito' WHERE id = ${anna}`);
  invecchia(anna);
  const n2 = visite(anna).length;
  await va.p.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  await dorme(400);
  ok('disiscritto: il cookie non vale più (nessuna visita) e si toglie', visite(anna).length === n2 && !(await cookieCrm(va.ctx)));
  cli('sql', `UPDATE {p}newsletter_iscritti SET stato = 'attivo' WHERE id = ${anna}`);
  // "Rifiuta" dal banner dei cookie del sito.
  await va.p.goto(link(anna, B + '/blog/'), { waitUntil: 'networkidle' });
  await va.ctx.addCookies([{ name: 'plume_rifiuta', value: '1', url: B + '/' }]);
  invecchia(anna);
  const n3 = visite(anna).length;
  await va.p.goto(B + '/', { waitUntil: 'networkidle' });
  await dorme(400);
  ok('chi ha rifiutato dal banner dei cookie: non riconosciuto', visite(anna).length === n3);
  await va.ctx.clearCookies();
  // Statistiche spente: con un cookie buono niente visite, e il CRM lo dice.
  await va.p.goto(link(anna, B + '/blog/'), { waitUntil: 'networkidle' });
  cli('addon', 'statistiche', 'spegni');
  invecchia(anna);
  const n4 = visite(anna).length;
  await va.p.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  await dorme(400);
  ok('Statistiche spente: nessuna visita, anche con il cookie', visite(anna).length === n4);
  await l.goto(P('oggi'), { waitUntil: 'networkidle' });
  ok('Statistiche spente: il Commerciale legge di chiedere all\'amministratore', /Chiedi all'amministratore di accenderlo/.test(await l.locator('#crm-adesso').innerText()));
  cli('addon', 'statistiche', 'accendi');
  await va.ctx.close();

  // =============== B1. Il preventivo: dalla trattativa alla bozza ===============
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, azienda_id, valore, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES ('Sito nuovo per lo studio', ${anna}, 0, 1500.00, ${luca}, (SELECT id FROM (SELECT id FROM {p}crm_fasi WHERE tipo = 'aperta' ORDER BY ordine LIMIT 1) f), 0, NOW(), NOW())`);
  const t1 = +uno(`SELECT id FROM {p}crm_trattative WHERE contatto_id = ${anna} ORDER BY id DESC LIMIT 1`);
  cli('sql', `INSERT INTO {p}crm_trattative (titolo, contatto_id, azienda_id, valore, commerciale_id, fase_id, ordine, creato, aggiornato) VALUES ('Logo per il negozio', ${dario}, 0, NULL, ${marco}, (SELECT id FROM (SELECT id FROM {p}crm_fasi WHERE tipo = 'aperta' ORDER BY ordine LIMIT 1) f), 0, NOW(), NOW())`);
  const t2 = +uno(`SELECT id FROM {p}crm_trattative WHERE contatto_id = ${dario} ORDER BY id DESC LIMIT 1`);
  const flp = cli('flusso', JSON.stringify({ nome: 'CRM 252 benvenuto clienti', stato: 'attiva', inneschi: [{ tipo: 'crm_preventivo', id: 1 }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'attesa', x: 40, y: 200, dati: { minuti: 1440 } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  ok('automazione con l\'innesco "un preventivo viene accettato" salvata', typeof flp === 'number', flp);
  await l.goto(P('trattative', '&id=' + t1), { waitUntil: 'networkidle' });
  ok('scheda della trattativa: "Preventivi" con "Crea un preventivo"', /Nessun preventivo/.test(await l.locator('#crm-tpreventivi').innerText()) && await l.locator('#crm-tpreventivi button:has-text("Crea un preventivo")').count() === 1);
  const prima = +uno('SELECT COUNT(*) FROM {p}crm_preventivi');
  await l.goto(P('preventivi', '&nuovo=1&trattativa=' + t1));
  ok('aprire una pagina non crea preventivi', +uno('SELECT COUNT(*) FROM {p}crm_preventivi') === prima);
  await l.goto(P('trattative', '&id=' + t1), { waitUntil: 'networkidle' });
  await invia(l, '#crm-tpreventivi button:has-text("Crea un preventivo")');
  const pv1 = +((l.url().match(/id=(\d+)/) || [])[1] || 0);
  ok('preventivo creato in bozza dalla trattativa (con la riga del valore della trattativa)', pv1 > 0 && /Bozza/.test(await l.locator('#crm-pv h3').innerText()) && (await l.inputValue('#crm-pv-p1')) === '1500,00', [pv1, await l.inputValue('#crm-pv-p1').catch(() => '')]);
  ok('niente numero alla bozza', uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv1}`) === '');
  // Righe: errori in parole.
  await l.fill('#crm-pv-d2', 'Hosting annuale'); await l.fill('#crm-pv-q2', '2'); await l.fill('#crm-pv-p2', '-120'); await l.fill('#crm-pv-i2', '22'); await l.fill('#crm-pv-s2', '10');
  await invia(l, '#crm-pv-righe button[type=submit]');
  ok('un prezzo negativo: rifiutato, con la riga e cosa fare', /riga 2: il prezzo va scritto in euro, solo numeri, senza segno meno/.test(await flash(l)), await flash(l));
  await l.fill('#crm-pv-d2', 'Hosting annuale'); await l.fill('#crm-pv-q2', '2'); await l.fill('#crm-pv-p2', '99999999'); await l.fill('#crm-pv-s2', '10');
  await invia(l, '#crm-pv-righe button[type=submit]');
  ok('un prezzo enorme: rifiutato', /riga 2: il prezzo/.test(await flash(l)), await flash(l));
  await l.fill('#crm-pv-d2', 'Hosting annuale'); await l.fill('#crm-pv-q2', '0'); await l.fill('#crm-pv-p2', '120'); await l.fill('#crm-pv-s2', '10');
  await invia(l, '#crm-pv-righe button[type=submit]');
  ok('quantità zero: rifiutata', /riga 2: la quantità/.test(await flash(l)), await flash(l));
  await l.fill('#crm-pv-d1', 'Sito di cinque pagine'); await l.fill('#crm-pv-d2', 'Hosting annuale'); await l.fill('#crm-pv-q2', '2'); await l.fill('#crm-pv-p2', '120'); await l.fill('#crm-pv-i2', '22'); await l.fill('#crm-pv-s2', '10');
  await l.fill('#crm-pv-sc', '5'); await l.fill('#crm-pv-note', 'I testi delle pagine li scriviamo noi.');
  await invia(l, '#crm-pv-righe button[type=submit]');
  ok('bozza salvata', /Bozza salvata/.test(await flash(l)), await flash(l));
  // 1500 + (2 x 120 - 10%) = 1716; -5% = 1630,20; IVA 22% = 358,64; totale 1988,84.
  const tot = await l.locator('#crm-pv-totali').innerText();
  ok('i conti in centesimi: imponibile 1.630,20, IVA 358,64, totale 1.988,84', /1\.630,20/.test(tot) && /358,64/.test(tot) && /1\.988,84/.test(tot), tot);
  ok('importi in DECIMAL nel database', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pv1}`) === '1988.84' && uno(`SELECT imponibile FROM {p}crm_preventivi WHERE id = ${pv1}`) === '1630.20');
  ok('"+ Aggiungi una riga" c\'è con JavaScript', await l.locator('[data-crm-pv-riga]').isVisible());
  // Vetrina spenta: le righe a mano. Accesa: dai prodotti.
  ok('Vetrina spenta: "Righe dai prodotti" dice di accenderla', /Vetrina prodotti/.test(await l.locator('#crm-pv-prodotti').innerText()) && await l.locator('#crm-pv-prod').count() === 0);
  cli('addon', 'vetrina', 'accendi');
  const prod = cli('prodotto', 'Logo professionale', '122,00', '22');
  cli('prodotto', 'Prodotto nascosto', '50,00', '22', '0');
  await l.reload({ waitUntil: 'networkidle' });
  ok('Vetrina accesa: i prodotti pubblicati (non quelli nascosti), con il prezzo senza IVA', await l.locator(`#crm-pv-prod option[value="vetrina:${prod}"]`).count() === 1 && !/Prodotto nascosto/.test(await l.locator('#crm-pv-prod').innerText()) && /100,00 euro \+ IVA 22%/.test(await l.locator('#crm-pv-prod').innerText()), await l.locator('#crm-pv-prodotti').innerText());
  await invia(l, '#crm-pv-prodotti button[value=prodotto]');
  // Con il logo: 1716 + 100 = 1816; -5% = 1725,20; IVA 22% = 379,54; totale 2104,74.
  ok('riga dal prodotto della Vetrina: nome, prezzo 100,00 e IVA, totali ricalcolati (2.104,74)', /2\.104,74/.test(await l.locator('#crm-pv-totali').innerText()) && /Riga aggiunta dal prodotto/.test(await flash(l)) && (await l.inputValue('#crm-pv-d3')) === 'Logo professionale' && (await l.inputValue('#crm-pv-p3')) === '100,00');
  await foto(l, 'preventivo-bozza');
  // Una bozza cancellata non lascia buchi nei numeri.
  await l.goto(P('trattative', '&id=' + t1), { waitUntil: 'networkidle' });
  await invia(l, '#crm-tpreventivi button:has-text("Crea un preventivo")');
  const pvx = +((l.url().match(/id=(\d+)/) || [])[1] || 0);
  await invia(l, 'form.crm-elimina button[value=elimina]');
  ok('una bozza si cancella', +uno(`SELECT COUNT(*) FROM {p}crm_preventivi WHERE id = ${pvx}`) === 0 && /Bozza cancellata/.test(await flash(l)));

  // =============== B2. Il Commerciale non vede i preventivi degli altri ===============
  let r = await m.context().request.get(P('preventivi', '&id=' + pv1), { maxRedirects: 0 });
  ok('Marco apre il preventivo di Luca: 404, come uno che non c\'è', r.status() === 404, r.status());
  await m.goto(P('preventivi'), { waitUntil: 'networkidle' });
  ok('Marco: nell\'elenco niente preventivi di Luca', !/Sito nuovo per lo studio/.test(await m.locator('main').innerText()));
  await m.goto(P('preventivi'));
  const tkm = await m.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  r = await m.context().request.post(P('preventivi'), { form: { _csrf: tkm, azione: 'crea', trattativa: String(t1) }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('Marco crea un preventivo sulla trattativa di Luca: 404, niente creato', r.status() === 404 && +uno(`SELECT COUNT(*) FROM {p}crm_preventivi WHERE trattativa_id = ${t1}`) === 1, r.status());
  r = await m.context().request.post(P('preventivi'), { form: { _csrf: tkm, azione: 'salva', id: String(pv1), titolo: 'Rubato', 'desc[]': 'x', 'prezzo[]': '1', validita: giorno(10) }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('Marco modifica il preventivo di Luca: 404', r.status() === 404 && uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pv1}`) !== 'Rubato', r.status());

  // =============== B3. Mandare ===============
  await l.goto(P('preventivi', '&id=' + pv1), { waitUntil: 'networkidle' });
  const testoEmail = await l.inputValue('#crm-pv-testo');
  const lk = (testoEmail.match(/https?:\/\/\S+\/preventivo\/[a-f0-9]{48}\//) || [])[0];
  ok('il testo dell\'email proposto con il link del preventivo (48 caratteri casuali)', !!lk, testoEmail.slice(0, 300));
  svuotaPosta();
  await invia(l, '#crm-pv-manda button[type=submit]');
  const num1 = uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv1}`);
  ok('mandato: il numero dell\'anno (' + ANNO + '-0001) e lo stato "Inviato"', num1 === ANNO + '-0001' && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv1}`) === 'inviato' && /mandato/.test(await flash(l)), [num1, await flash(l)]);
  const e1 = (await C.nuove(POSTA, 0, 1)).find(x => /anna\.verdi@/.test(x.a));
  ok('l\'email 1:1 arriva ad Anna con il link, in testo semplice', !!e1 && (e1.testo || e1.grezza).includes(lk.replace(/^https?:\/\/[^/]+/, '')), e1 ? e1.oggetto : 'nessuna');
  ok('l\'email è fra le email 1:1 della scheda', +uno(`SELECT COUNT(*) FROM {p}crm_email WHERE contatto_id = ${anna} AND oggetto LIKE 'Preventivo:%'`) === 1);
  ok('l\'impronta del contenuto scritta all\'invio', /^[a-f0-9]{64}$/.test(uno(`SELECT impronta FROM {p}crm_preventivi WHERE id = ${pv1}`)));
  await l.goto(P('preventivi', '&id=' + pv1), { waitUntil: 'networkidle' });
  ok('dopo l\'invio niente modulo delle righe: "Fai una revisione"', await l.locator('#crm-pv-righe').count() === 0 && await l.locator('button[value=revisione]').count() === 1);
  const tkl = await l.evaluate(() => document.querySelector('meta[name=pn-csrf]').content);
  r = await l.context().request.post(P('preventivi'), { form: { _csrf: tkl, azione: 'salva', id: String(pv1), titolo: 'Cambiato dopo', 'desc[]': 'Altro', 'prezzo[]': '1', validita: giorno(10) }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('modificare dopo l\'invio: rifiutato, niente cambia', uno(`SELECT titolo FROM {p}crm_preventivi WHERE id = ${pv1}`) === 'Sito nuovo per lo studio' && uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pv1}`) === '2104.74', uno(`SELECT totale FROM {p}crm_preventivi WHERE id = ${pv1}`));
  await foto(l, 'preventivo-mandato');

  // =============== B4. La pagina del cliente ===============
  const cl = await visitatore(br);
  const rp = await cl.p.goto(lk, { waitUntil: 'networkidle' });
  ok('la pagina del cliente: 200, noindex (meta e intestazione), niente memoria', rp.status() === 200 && /noindex/.test(rp.headers()['x-robots-tag'] || '') && /noindex/.test(await cl.p.locator('meta[name=robots]').getAttribute('content')) && /no-store/.test(rp.headers()['cache-control'] || ''));
  const testoP = await cl.p.locator('#pv').innerText();
  ok('la pagina: numero, righe, totale e note', new RegExp('Preventivo ' + ANNO + '-0001').test(testoP) && /Sito di cinque pagine/.test(testoP) && /2\.104,74/.test(testoP) && /I testi delle pagine li scriviamo noi/.test(testoP));
  ok('la pagina: chi emette viene dal nome del sito (Vetrina accesa ma senza i dati del negozio)', await cl.p.locator('.pv-chi b').count() === 1);
  ok('la pagina: "Stampa il preventivo" (con JavaScript) e il foglio di stampa', await cl.p.locator('[data-pv-stampa]').isVisible() && /preventivo\.css/.test(await cl.p.content()));
  ok('aperto dal cliente: stato "visto", 1 apertura, la nota nella cronologia', uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv1}`) === 'visto' && +uno(`SELECT viste FROM {p}crm_preventivi WHERE id = ${pv1}`) === 1 && +uno(`SELECT COUNT(*) FROM {p}crm_note WHERE contatto_id = ${anna} AND testo LIKE '%aperto dal cliente per la prima volta%'`) === 1);
  const lv = await visitatore(br); await C.entra(lv.p, B, 'luca252', PW);
  await lv.p.goto(lk, { waitUntil: 'networkidle' });
  ok('aperto dal commerciale (entrato nel pannello, con un browser normale): non conta', +uno(`SELECT viste FROM {p}crm_preventivi WHERE id = ${pv1}`) === 1);
  await lv.ctx.close();
  ok('il codice del link non finisce nelle Statistiche', !JSON.stringify(righe("SELECT pagina FROM {p}stat_visite WHERE pagina LIKE '/preventivo/%'")).match(/[a-f0-9]{48}/));
  await foto(cl.p, 'pagina-cliente');
  const cTel = await visitatore(br); await cTel.p.setViewportSize({ width: 390, height: 844 });
  await cTel.p.goto(lk, { waitUntil: 'networkidle' });
  ok('la pagina del cliente al telefono: niente scorrimento di lato', !(await scorreDiLato(cTel.p)));
  await cTel.ctx.close();
  // Accetta: senza nome, senza spunta, poi giusto.
  const g = await cl.p.inputValue('#pv-accetta input[name=gettone]');
  r = await cl.ctx.request.post(lk, { form: { gettone: g, azione: 'accetta', nome: '', accetto: '1' }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('accetta senza nome: rifiutato, con la frase che dice cosa fare', r.status() === 422 && /Scrivi il tuo nome e cognome/.test(await r.text()));
  r = await cl.ctx.request.post(lk, { form: { gettone: g, azione: 'accetta', nome: 'Anna Verdi' }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('accetta senza la spunta: rifiutato', r.status() === 422 && /spunta la casella/.test(await r.text()));
  svuotaPosta();
  await cl.p.fill('#pv-nome', 'Anna Verdi');
  await cl.p.check('#pv-accetto');
  await invia(cl.p, '#pv-accetta button[type=submit]');
  ok('accettato: il messaggio di grazie', /il preventivo è accettato/.test(await cl.p.locator('.pv-msg').first().innerText()) && /Accettato da Anna Verdi/.test(await cl.p.locator('#pv').innerText()));
  const acc = righe(`SELECT stato, deciso_nome, deciso_ip, deciso_ua, deciso_impronta, impronta, deciso_testo FROM {p}crm_preventivi WHERE id = ${pv1}`)[0] || {};
  ok('la prova: nome, data, IP, programma, testo esatto e impronta uguale a quella dell\'invio', acc.stato === 'accettato' && acc.deciso_nome === 'Anna Verdi' && acc.deciso_ip !== '' && /Chrome/.test(acc.deciso_ua) && acc.deciso_impronta === acc.impronta && /Accetto il preventivo e le condizioni/.test(acc.deciso_testo) && /Totale: 2\.104,74 euro/.test(acc.deciso_testo), Object.assign({}, acc, { deciso_testo: (acc.deciso_testo || '').slice(0, 80) }));
  const tr = righe(`SELECT t.valore, f.tipo FROM {p}crm_trattative t JOIN {p}crm_fasi f ON f.id = t.fase_id WHERE t.id = ${t1}`)[0] || {};
  ok('la trattativa passa a vinta con il valore del preventivo (IVA esclusa)', tr.tipo === 'vinta' && tr.valore === '1725.20', tr);
  ok('nasce l\'attività per il commerciale', +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${anna} AND commerciale_id = ${luca} AND titolo LIKE 'Preventivo ${ANNO}-0001 accettato%'`) === 1);
  const em = await C.nuove(POSTA, 0, 2);
  ok('email di conferma al cliente e al commerciale', em.some(x => /anna\.verdi@/.test(x.a) && /accettato/.test(x.oggetto)) && em.some(x => /luca252@/.test(x.a) && /accettato/.test(x.oggetto)), em.map(x => [x.a, x.oggetto]));
  ok('evento per le automazioni: entra nel benvenuto clienti', cli('corsi', anna).some(c => +c.flusso_id === flp));
  r = await cl.ctx.request.post(lk, { form: { gettone: g, azione: 'accetta', nome: 'Anna Verdi', accetto: '1' }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('accettare di nuovo: rifiutato ("già accettato"), niente attività in più', r.status() === 422 && /già stato accettato/.test(await r.text()) && +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${anna} AND titolo LIKE 'Preventivo %accettato%'`) === 1);
  await l.goto(P('preventivi', '&id=' + pv1), { waitUntil: 'networkidle' });
  ok('nel pannello: accettato da, quando, da dove, e l\'impronta uguale', /Accettato da Anna Verdi/.test(await l.locator('#crm-pv-accettato').textContent()) && /uguale a quella del preventivo mandato/.test(await l.locator('#crm-pv-accettato').textContent()));
  await foto(l, 'preventivo-accettato');
  await cl.ctx.close();

  // =============== B5. Rifiuta (Marco, Dario) e Vetrina con i dati del negozio ===============
  cli('negozio', 'Studio Rossi srl', '01234567890', 'Via Roma 12, Bologna');
  await m.goto(P('trattative', '&id=' + t2), { waitUntil: 'networkidle' });
  await invia(m, '#crm-tpreventivi button:has-text("Crea un preventivo")');
  const pv2 = +((m.url().match(/id=(\d+)/) || [])[1] || 0);
  await m.fill('#crm-pv-d1', 'Logo e biglietti da visita'); await m.fill('#crm-pv-p1', '450');
  await invia(m, '#crm-pv-righe button[type=submit]');
  await invia(m, '#crm-pv-manda button[type=submit]');
  const num2 = uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv2}`);
  ok('secondo preventivo: ' + ANNO + '-0002 (la bozza cancellata non ha lasciato buchi)', num2 === ANNO + '-0002', num2);
  const lk2 = '/preventivo/' + uno(`SELECT codice FROM {p}crm_preventivi WHERE id = ${pv2}`) + '/';
  const em2 = JSON.parse(uno(`SELECT emittente FROM {p}crm_preventivi WHERE id = ${pv2}`) || '{}');
  ok('chi emette: i dati della Vetrina (nome e partita IVA del negozio)', em2.nome === 'Studio Rossi srl' && em2.piva === '01234567890' && em2.fonte === 'vetrina', em2);
  const cd = await visitatore(br);
  await cd.p.goto(B + lk2, { waitUntil: 'networkidle' });
  ok('la pagina del cliente con i dati del negozio', /Studio Rossi srl/.test(await cd.p.locator('.pv-chi').innerText()) && /01234567890/.test(await cd.p.locator('.pv-chi').innerText()));
  await cd.p.click('.pv-rifiuto summary');
  await cd.p.fill('#pv-motivo', 'Costa più di quanto pensavo');
  await invia(cd.p, '#pv-rifiuta button[type=submit]');
  ok('rifiutato: il messaggio', /non accetti il preventivo/.test(await cd.p.locator('.pv-msg').first().innerText()));
  const tr2 = righe(`SELECT t.motivo_persa, f.tipo FROM {p}crm_trattative t JOIN {p}crm_fasi f ON f.id = t.fase_id WHERE t.id = ${t2}`)[0] || {};
  ok('la trattativa passa a persa con il motivo', tr2.tipo === 'persa' && /Costa più di quanto pensavo/.test(tr2.motivo_persa), tr2);
  ok('lo stato del preventivo e il motivo', uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv2}`) === 'rifiutato' && uno(`SELECT motivo FROM {p}crm_preventivi WHERE id = ${pv2}`) === 'Costa più di quanto pensavo');
  ok('il benvenuto clienti non parte per un rifiuto', !cli('corsi', dario).some(c => +c.flusso_id === flp));
  await cd.ctx.close();

  // =============== B6. Scaduto, rinnovo, revisione ===============
  await m.goto(P('trattative', '&id=' + t2), { waitUntil: 'networkidle' });
  await invia(m, '#crm-tpreventivi button:has-text("Crea un preventivo")');
  const pv3 = +((m.url().match(/id=(\d+)/) || [])[1] || 0);
  await m.fill('#crm-pv-d1', 'Solo il logo'); await m.fill('#crm-pv-p1', '300');
  await invia(m, '#crm-pv-righe button[type=submit]');
  await invia(m, '#crm-pv-manda button[type=submit]');
  ok('terzo preventivo: ' + ANNO + '-0003', uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv3}`) === ANNO + '-0003');
  cli('sql', `UPDATE {p}crm_preventivi SET validita = '${giorno(-1)}' WHERE id = ${pv3}`);
  const lk3 = '/preventivo/' + uno(`SELECT codice FROM {p}crm_preventivi WHERE id = ${pv3}`) + '/';
  const cs = await visitatore(br);
  await cs.p.goto(B + lk3, { waitUntil: 'networkidle' });
  ok('scaduto: la pagina lo dice e non c\'è il modulo per accettare', /Preventivo scaduto/.test(await cs.p.locator('#pv').innerText()) && await cs.p.locator('#pv-accetta').count() === 0);
  const g3 = await cs.p.inputValue('input[name=gettone]');
  r = await cs.ctx.request.post(B + lk3, { form: { gettone: g3, azione: 'accetta', nome: 'Dario Gialli', accetto: '1' }, headers: { Origin: new URL(B).origin }, maxRedirects: 0 });
  ok('accettare dopo la scadenza con un POST: rifiutato', r.status() === 422 && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv3}`) !== 'accettato');
  svuotaPosta();
  await invia(cs.p, 'button[value=rinnovo]');
  ok('"Chiedi il rinnovo": messaggio, attività ed email al commerciale', /Richiesta di rinnovo mandata/.test(await cs.p.locator('.pv-msg').first().innerText()) && +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${dario} AND titolo LIKE 'Rinnovo chiesto%'`) === 1 && (await C.nuove(POSTA, 0, 1)).some(x => /marco252@/.test(x.a) && /Rinnovo chiesto/.test(x.oggetto)));
  await invia(cs.p, 'button[value=rinnovo]');
  ok('il rinnovo chiesto di nuovo lo stesso giorno: niente attività in più', +uno(`SELECT COUNT(*) FROM {p}crm_compiti WHERE contatto_id = ${dario} AND titolo LIKE 'Rinnovo chiesto%'`) === 1);
  ok('il giro di ogni giorno scrive lo stato "scaduto"', /preventivi scaduti: 1/.test(String(cli('scadenze'))) && uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv3}`) === 'scaduto');
  await m.goto(P('preventivi', '&id=' + pv3), { waitUntil: 'networkidle' });
  await invia(m, 'button[value=revisione]');
  const pv4 = +((m.url().match(/id=(\d+)/) || [])[1] || 0);
  ok('"Fai una revisione": una bozza nuova, revisione 2, con le righe di prima', pv4 > pv3 && +uno(`SELECT revisione FROM {p}crm_preventivi WHERE id = ${pv4}`) === 2 && (await m.inputValue('#crm-pv-d1')) === 'Solo il logo');
  await m.fill('#crm-pv-p1', '280');
  await invia(m, '#crm-pv-righe button[type=submit]');
  await invia(m, '#crm-pv-manda button[type=submit]');
  ok('la revisione mandata: ' + ANNO + '-0003/2', uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv4}`) === ANNO + '-0003/2', uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${pv4}`));
  ok('la versione di prima diventa "sostituita"', uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${pv3}`) === 'sostituito');
  await cs.p.goto(B + lk3, { waitUntil: 'networkidle' });
  ok('il link di prima dice "sostituito" e non si accetta', /sostituito da una versione più recente/.test(await cs.p.locator('#pv').innerText()) && await cs.p.locator('#pv-accetta').count() === 0);
  await cs.ctx.close();
  await m.goto(P('preventivi'), { waitUntil: 'networkidle' });
  ok('elenco di Marco: i suoi tre (più la revisione), con gli stati', /Rifiutato/.test(await m.locator('#crm-pv-elenco').innerText()) && /Sostituito/.test(await m.locator('#crm-pv-elenco').innerText()) && (await m.locator('#crm-pv-elenco tbody tr').count()) === 3);
  await foto(m, 'preventivi-elenco');
  await m.setViewportSize({ width: 390, height: 844 });
  await m.goto(P('preventivi', '&id=' + pv4), { waitUntil: 'networkidle' });
  ok('il preventivo nel pannello al telefono: niente scorrimento di lato', !(await scorreDiLato(m)));
  await m.setViewportSize({ width: 1280, height: 900 });

  // =============== B7. Vetrina spenta: chi emette dalle Impostazioni del CRM ===============
  cli('addon', 'vetrina', 'spegni');
  await a.goto(P('impostazioni'), { waitUntil: 'networkidle' });
  await a.fill('#crm-em-nome', 'Studio Grafico Bianchi'); await a.fill('#crm-em-piva', '09876543210');
  await invia(a, '#crm-preventivi button[type=submit]');
  ok('Impostazioni: dati dei preventivi salvati', /Dati dei preventivi salvati/.test(await flash(a)));
  await a.goto(P('trattative', '&id=' + t2), { waitUntil: 'networkidle' });
  await invia(a, '#crm-tpreventivi button:has-text("Crea un preventivo")');
  const pv5 = +((a.url().match(/id=(\d+)/) || [])[1] || 0);
  ok('Vetrina spenta: nessun prodotto fra le righe', await a.locator('#crm-pv-prod').count() === 0);
  await a.fill('#crm-pv-d1', 'Brochure'); await a.fill('#crm-pv-p1', '90');
  await invia(a, '#crm-pv-righe button[type=submit]');
  await invia(a, '#crm-pv-manda button[type=submit]');
  const em5 = JSON.parse(uno(`SELECT emittente FROM {p}crm_preventivi WHERE id = ${pv5}`) || '{}');
  ok('Vetrina spenta: chi emette sono i dati delle Impostazioni del CRM', em5.nome === 'Studio Grafico Bianchi' && em5.piva === '09876543210' && em5.fonte === 'crm', em5);
  await a.goto(P('preventivi', '&id=' + pv5), { waitUntil: 'networkidle' });
  ok('l\'amministratore vede tutti i preventivi', (await a.goto(P('preventivi'), { waitUntil: 'networkidle' })).status() === 200 && (await a.locator('#crm-pv-elenco tbody tr').count()) >= 5);
  ok('cronologia del contatto: i passaggi del preventivo nel gruppo "Trattative e preventivi"', await (async () => { await a.goto(P('contatti', '&id=' + anna + '&cron=trattative'), { waitUntil: 'networkidle' }); const t = await a.locator('#crm-cronologia').innerText(); return /Preventivo \d{4}-0001/.test(t) && /accettato online da Anna Verdi/.test(t); })());

  // =============== C. Con il CRM spento ===============
  await C.addon(a, B, 'crm', false);
  const cz = await visitatore(br);
  const rz = await cz.p.goto(B + lk2);
  ok('CRM spento: la pagina del preventivo non c\'è (404)', rz.status() === 404);
  await cz.p.goto(link(dario, B + '/blog/'));
  ok('CRM spento: nessun cookie dopo il clic', !(await cookieCrm(cz.ctx)));
  await cz.ctx.close();
  await C.addon(a, B, 'crm', true);
  C.fine(err);
}
