// Gruppo 84 di tools/sicurezza-prova.js (2.69.0): i limiti del piano gratuito (includes/limiti.php). Ogni OK è un attacco respinto.
// Serve il motore delle licenze finto (prove/licenze-finte.php, mai nel prodotto): lo aggiunge al config.local.php prove/limiti-cli.php.
//  - corse al confine dei 1.000: 20 conferme dell'email in parallelo (HTTP, senza sessione), 25 iscrizioni da form in parallelo (processi
//    PHP separati), 20 contatti creati in parallelo come dal pannello: entra sempre e solo chi ci sta, mai 1.001;
//  - la coda con 3 posti e 4 giri in parallelo: entrano 3, gli altri restano in coda; chi si disiscrive o va in lista nera esce dalla coda;
//  - il pannello con le richieste a mano: contatto nuovo oltre il limite, un secondo Commerciale (anche 5 utenti insieme), test A/B,
//    preventivo mandato, casella salvata, "Sul sito adesso" acceso senza «Vendite»: tutti rifiutati, niente scritto;
//  - 5 automazioni attivate in parallelo: una sola attiva;
//  - l'area /crm/ senza «Squadra commerciale»: niente accesso con nome e password giusti, niente cookie, il pannello non manda il
//    commerciale fuori; ?sblocca= con HTML non finisce nella pagina;
//  - una licenza finta scritta nelle impostazioni non sblocca niente; un file del motore finto illeggibile vale gratis.
// uso: require('../prove/attacchi-limiti-269.js')({ browser, BASE, ADMIN, DIR, ok, admin, tokenDi, post })
const fs = require('fs'), path = require('path'), cp = require('child_process');

module.exports = async function gruppo84({ browser, BASE, ADMIN, DIR, ok, admin, tokenDi, post }) {
  const CLI = path.join(__dirname, 'limiti-cli.php');
  const CRMCLI = path.join(__dirname, 'crm-interno-cli.php');
  const run = (file, ...a) => { try { return JSON.parse(cp.execFileSync('php', [file, DIR, ...a.map(String)], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.stderr || e.message).slice(0, 200) }; } };
  const L = (...a) => run(CLI, ...a);
  const CRM = (...a) => run(CRMCLI, ...a);
  const uno = q => { const r = L('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const LIC = path.join(path.resolve(DIR), '..', 'licenze-attacco-269.json');
  const DOM = '@attacco84.it';
  // In parallelo davvero: processi PHP separati, ognuno con la sua connessione al database.
  const insieme = args => Promise.all(args.map(a => new Promise(r => cp.execFile('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }, (e, o) => r(o || '')))));
  const conta = () => L('conta');
  // Porta i contatti che contano a n esatti (seminando o togliendo quelli seminati da questo gruppo).
  const riempi = n => { const c = conta().contati; if (c < n) L('semina', n - c, 'attivo', 'attacco84'); else if (c > n) L('togli', c - n, 'attacco84'); };

  L('motore', LIC);
  L('licenza', 'gratis');
  CRM('accendi');
  const pulisci = () => {
    L('sql', `DELETE o FROM {p}newsletter_oltre_limite o JOIN {p}newsletter_iscritti i ON i.id = o.iscritto_id WHERE i.email LIKE '%${DOM}' OR i.email LIKE 'attacco84-%'`);
    L('sql', `DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%${DOM}' OR email LIKE 'attacco84-%'`);
    L('sql', "DELETE FROM {p}newsletter_flussi WHERE nome LIKE 'Attacco 84%'");
    L('sql', `DELETE FROM {p}users WHERE email LIKE '%${DOM}'`);
  };
  pulisci();
  const lista = L('lista', 'Attacco 84');
  const sopra = conta().contati;
  if (sopra >= 1000) { ok('84: il sito ha già 1.000 contatti o più: il gruppo vuole un sito con meno contatti (saltato)', true); return; }

  // ---------- 1. Corse al confine ----------
  riempi(999);
  const token = [];
  for (let i = 0; i < 20; i++) token.push(L('richiesta', `conf${i}${DOM}`, lista));
  await Promise.all(token.map(t => fetch(BASE + '/newsletter-conferma/?t=' + t).then(r => r.text()).catch(() => '')));
  let c = conta();
  ok('84: 20 conferme dell\'email in parallelo con 1 posto: entra una sola, le altre 19 in coda (mai 1.001)', c.contati === 1000 && c.coda === 19, c);
  const doppie = await Promise.all(token.slice(0, 3).map(t => fetch(BASE + '/newsletter-conferma/?t=' + t).then(r => r.status)));
  ok('84: lo stesso link di conferma usato di nuovo non mette due volte in coda', conta().coda === 19 && doppie.every(s => s < 500), doppie);
  L('sql', 'DELETE FROM {p}newsletter_oltre_limite');
  L('sql', `DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%${DOM}'`);
  riempi(999);
  await insieme(Array.from({ length: 25 }, (_, i) => ['iscrivi', `form${i}${DOM}`, lista]));
  c = conta();
  ok('84: 25 iscrizioni da form in parallelo con 1 posto: entra una sola, 24 in coda', c.contati === 1000 && c.coda === 24, c);
  L('sql', 'DELETE FROM {p}newsletter_oltre_limite');
  L('sql', `DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%${DOM}'`);
  riempi(998);
  const cr = await insieme(Array.from({ length: 20 }, (_, i) => ['crea', `pannello${i}${DOM}`]));
  c = conta();
  ok('84: 20 contatti creati in parallelo come dal pannello con 2 posti: ne entrano 2, gli altri 18 con il messaggio del limite', c.contati === 1000 && cr.filter(o => /"limite"/.test(o)).length === 18, { c, limite: cr.filter(o => /"limite"/.test(o)).length });

  // ---------- 2. La coda ----------
  L('sql', `DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%${DOM}'`);
  riempi(1000);
  for (let i = 0; i < 8; i++) L('iscrivi', `coda${i}${DOM}`, lista);
  ok('84: 8 iscrizioni oltre il limite: tutte in coda, nessuna conta', conta().coda === 8 && conta().contati === 1000, conta());
  // chi esce dalla coda prima di entrare
  L('esci', 'coda0' + DOM);                // dal link "esci" dell'email: esce anche dalla coda
  L('blocca', 'coda1' + DOM);              // in lista nera dal pannello
  L('sql', `UPDATE {p}newsletter_iscritti SET stato = 'rimbalzato' WHERE email = 'coda2${DOM}'`); // da una strada che non tocca la coda
  L('togli', 3, 'attacco84');
  await insieme([['giro'], ['giro'], ['giro'], ['giro']]);
  c = conta();
  const entrati = L('sql', `SELECT email FROM {p}newsletter_iscritti WHERE email LIKE 'coda%${DOM}' AND stato = 'attivo' ORDER BY email`).map(r => r.email);
  ok('84: 3 posti liberi e 4 giri della coda in parallelo: ne entrano 3, mai di più', c.contati === 1000 && entrati.length === 3, { c, entrati });
  ok('84: chi si è disiscritto, è in lista nera o è rimbalzato non entra dalla coda', !entrati.includes('coda0' + DOM) && !entrati.includes('coda1' + DOM) && !entrati.includes('coda2' + DOM) && uno(`SELECT stato FROM {p}newsletter_iscritti WHERE email = 'coda0${DOM}'`) === 'uscito' && uno(`SELECT stato FROM {p}newsletter_iscritti WHERE email = 'coda2${DOM}'`) === 'rimbalzato', entrati);
  ok('84: entrano i primi in ordine d\'arrivo dopo quelli saltati', entrati.join(',') === ['coda3', 'coda4', 'coda5'].map(x => x + DOM).join(','), entrati);
  ok('84: chi è in lista nera è uscito dalla coda', +uno(`SELECT COUNT(*) FROM {p}newsletter_oltre_limite o JOIN {p}newsletter_iscritti i ON i.id = o.iscritto_id WHERE i.email = 'coda1${DOM}'`) === 0);

  // ---------- 3. Il pannello con richieste a mano ----------
  const p = admin.p;
  let tk = await tokenDi(p, ADMIN + '/newsletter-contatto.php?nuovo=1');
  const form = o => new URLSearchParams(o).toString();
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  let r = await post(p, ADMIN + '/newsletter-contatto.php?nuovo=1', form({ _csrf: tk, azione: 'crea', 'a[EMAIL]': 'amano' + DOM }), H);
  ok('84: contatto nuovo oltre il limite con una richiesta a mano: non scritto', !uno(`SELECT id FROM {p}newsletter_iscritti WHERE email = 'amano${DOM}'`), r.status);
  // un secondo Commerciale, anche cinque insieme
  CRM('utente', 'comm84a', 'commerciale', 'Commerciale-Attacco-2026');
  tk = await tokenDi(p, ADMIN + '/utenti.php');
  const commPrima = +uno("SELECT COUNT(*) FROM {p}users WHERE role = 'commerciale'");
  const ut = [];
  for (let i = 0; i < 5; i++) ut.push(post(p, ADMIN + '/utenti.php', form({ _csrf: tk, id: '0', username: 'comm84x' + i, email: `comm84x${i}${DOM}`, display_name: 'X' + i, role: 'commerciale', password: 'Commerciale-Attacco-2026', password2: 'Commerciale-Attacco-2026' }), H));
  await Promise.all(ut);
  ok('84: cinque Commerciali in più con richieste a mano: nessuno creato (uno solo nel piano gratuito)', +uno("SELECT COUNT(*) FROM {p}users WHERE username LIKE 'comm84x%'") === 0 && +uno("SELECT COUNT(*) FROM {p}users WHERE role = 'commerciale'") === commPrima, commPrima);
  // cambiare il ruolo di un utente esistente
  CRM('utente', 'red84', 'editor', 'Redattore-Attacco-2026');
  const idRed = uno("SELECT id FROM {p}users WHERE username = 'red84'");
  tk = await tokenDi(p, ADMIN + '/utenti.php?modifica=' + idRed);
  await post(p, ADMIN + '/utenti.php', form({ _csrf: tk, id: String(idRed), username: 'red84', email: 'red84' + DOM, display_name: 'Red', role: 'commerciale', password: '', password2: '' }), H);
  ok('84: un redattore fatto Commerciale con una richiesta a mano: resta redattore', uno(`SELECT role FROM {p}users WHERE id = ${+idRed}`) === 'editor');
  // test A/B
  tk = await tokenDi(p, ADMIN + '/newsletter.php');
  const nAb = +uno("SELECT COUNT(*) FROM {p}newsletter_campagne WHERE tipo = 'ab'");
  await post(p, ADMIN + '/newsletter.php', form({ _csrf: tk, azione: 'nuova', nome: 'Attacco 84 AB', tipo: 'ab' }), H);
  ok('84: una campagna A/B con una richiesta a mano senza «Pubblico più grande»: niente test A/B', +uno("SELECT COUNT(*) FROM {p}newsletter_campagne WHERE tipo = 'ab'") === nAb);
  // automazioni in parallelo
  L('sql', "UPDATE {p}newsletter_flussi SET stato = 'in_pausa' WHERE stato = 'attiva'");
  const graf = JSON.stringify({ nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'email', x: 40, y: 200, dati: { oggetto: 'Ciao', corpo: '<p>Ciao</p>' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] });
  await Promise.all(Array.from({ length: 5 }, (_, i) => new Promise(res => cp.execFile('php', [CRMCLI, DIR, 'flusso', JSON.stringify({ nome: 'Attacco 84 ' + i, stato: 'attiva', inneschi: [{ tipo: 'lista', id: lista }], grafo: JSON.parse(graf) })], () => res()))));
  ok('84: 5 automazioni attivate in parallelo: una sola attiva', +uno("SELECT COUNT(*) FROM {p}newsletter_flussi WHERE stato = 'attiva'") === 1, uno("SELECT COUNT(*) FROM {p}newsletter_flussi WHERE stato = 'attiva'"));
  // Vendite: preventivo, casella, Sul sito adesso
  L('licenza', JSON.stringify({ blocchi: ['vendite'], stato: 'attiva' }));
  const pid = (CRM('persona', 'prev84' + DOM, 'Prev', 'Attacco', '', uno("SELECT id FROM {p}users WHERE username = 'comm84a'")));
  const pv = CRM('preventivo', +pid || 0, uno("SELECT id FROM {p}users WHERE username = 'comm84a'"), 'bozza', 'Attacco 84');
  L('licenza', 'gratis');
  if (pv && pv.id) {
    tk = await tokenDi(p, ADMIN + '/addon-pagina.php?a=crm&p=preventivi&id=' + pv.id);
    await post(p, ADMIN + '/addon-pagina.php?a=crm&p=preventivi', form({ _csrf: tk, id: String(pv.id), azione: 'invia', oggetto: 'x', testo: 'x' }), H);
    ok('84: mandare un preventivo con una richiesta a mano senza «Vendite»: resta in bozza, senza numero', uno(`SELECT stato FROM {p}crm_preventivi WHERE id = ${+pv.id}`) === 'bozza' && !uno(`SELECT numero FROM {p}crm_preventivi WHERE id = ${+pv.id}`));
    await post(p, ADMIN + '/addon-pagina.php?a=crm&p=preventivi', form({ _csrf: tk, id: String(pv.id), azione: 'revisione' }), H);
    ok('84: una revisione a mano senza «Vendite»: nessun preventivo nuovo', +uno('SELECT COUNT(*) FROM {p}crm_preventivi WHERE trattativa_id = ' + (+pv.trattativa || 0)) === 1);
  } else ok('84: preventivo di prova creato', false, pv);
  tk = await tokenDi(p, ADMIN + '/addon-pagina.php?a=crm&p=impostazioni');
  await post(p, ADMIN + '/addon-pagina.php?a=crm&p=impostazioni', form({ _csrf: tk, azione: 'sito', riconosci: '1' }), H);
  ok('84: "Sul sito adesso" acceso con una richiesta a mano senza «Vendite»: resta spento', !/"riconosci":\s*(true|1)/.test(String(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'") || '')));
  await post(p, ADMIN + '/addon-pagina.php?a=crm&p=impostazioni', form({ _csrf: tk, azione: 'casella', host: '127.0.0.1', porta: '9', utente: 'x', password: 'y', indirizzo: 'x@esempio.it', acceso: '1' }), H);
  ok('84: la casella collegata salvata a mano senza «Vendite»: niente salvato', !/127\.0\.0\.1/.test(String(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imap'") || '')));

  // ---------- 4. L'area dei commerciali ----------
  CRM('area', 'si');
  const ctx = await browser.newContext(); const ap = await ctx.newPage();
  const ra = await ap.request.post(BASE + '/crm/accedi/', { form: { username: 'comm84a', password: 'Commerciale-Attacco-2026' }, maxRedirects: 0 });
  const cookie = (await ctx.cookies()).find(k => k.name === 'plume_crm');
  ok('84: /crm/accedi/ con nome e password giusti senza «Squadra commerciale»: pagina gentile, nessun cookie dell\'area', ra.status() === 200 && /ca-chiusa/.test(await ra.text()) && !cookie, ra.status());
  for (const u of ['/crm/contatti/', '/crm/oggi/', '/crm/manifest.webmanifest', '/crm/guida/']) {
    const x = await ap.request.get(BASE + u, { maxRedirects: 0 });
    ok('84: ' + u + ' senza «Squadra commerciale»: nessun dato, solo la pagina gentile', x.status() === 200 && /ca-chiusa/.test(await x.text()), x.status());
  }
  await ctx.close();
  // ?sblocca= con HTML
  await p.goto(ADMIN + '/newsletter-flussi.php?sblocca=%3Cscript%3Ealert(84)%3C/script%3E', { waitUntil: 'domcontentloaded' });
  ok('84: ?sblocca= con HTML: non finisce nella pagina e non apre finestre', !(await p.content()).includes('<script>alert(84)') && await p.locator('dialog[open]').count() === 0);

  // ---------- 5. Licenze finte ----------
  L('sql', "DELETE FROM {p}settings WHERE setting_key = 'licenza_firmata'");
  L('sql', `INSERT INTO {p}settings (setting_key, setting_value) VALUES ('licenza_firmata', '{"v":1,"blocchi":["tutto"],"scade":"2099-01-01"}')`);
  ok('84: una "licenza" scritta a mano nelle impostazioni non sblocca niente (senza la firma del motore)', conta().max === 1000);
  L('sql', "DELETE FROM {p}settings WHERE setting_key = 'licenza_firmata'");
  fs.writeFileSync(LIC, '{"blocchi":["tutto"],');
  ok('84: un file del motore illeggibile vale come gratis (mai sbloccato per sbaglio)', conta().max === 1000);
  L('licenza', JSON.stringify({ blocchi: ['qualunque', 'white_label'], stato: 'attiva' }));
  ok('84: blocchi inventati o white_label non sbloccano i contatti', conta().max === 1000);

  L('licenza', 'gratis');
  pulisci();
  L('sql', "DELETE FROM {p}users WHERE username IN ('comm84a','red84')");
  L('sql', "DELETE FROM {p}sicurezza_tentativi");
};
