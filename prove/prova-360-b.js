// 3.6.0 B: collegare altri programmi. Chiavi API (Impostazioni > Collegamenti), API dei contatti, registro delle integrazioni,
// coda dei webhook firmati con un ricevitore finto che risponde anche con errori, foglio dei colori del tema, addon Corsi con il
// tag e l'innesco "Completa un corso". Nel browser come l'amministratore e un membro, e con chiamate HTTP vere.
// uso: node prove/prova-360-b.js <base> <cartella CMS> [utente] [password] [porta del ricevitore finto]
//   base: http://127.0.0.1:9720 (radice) o http://127.0.0.1:9721/test (cartella), su un sito con il kit Attività.
//   La prova accende il ricevitore finto (prove/integrazioni-finto.php) sulla porta indicata (di partenza 9736), scrive
//   CMS_WEBHOOK_LOCALE nel config del sito e alla fine lo toglie; accende Area riservata e Corsi online e li lascia accesi.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const pnConferme = require('./conferme-pannello');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PF = '9736'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-360-b.js <base> <cartella CMS> [utente] [password] [porta]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const CART = new URL(B).pathname.replace(/\/$/, '');
const F = `http://127.0.0.1:${PF}`;
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'p360b-'));
const cliA = (cli, ...a) => { const o = execFileSync('php', [path.join(__dirname, cli), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const cli = (...a) => cliA('integrazioni-cli.php', ...a);
const au = (...a) => cliA('automazioni-cli.php', ...a);
let ok = 0, ko = 0;
const esito = (nome, v, d) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (d !== undefined ? '  ' + JSON.stringify(d).slice(0, 400) : '')); } };
const errori = [];
async function pagina(browser, w = 1280, h = 900) {
  const ctx = await browser.newContext({ viewport: { width: w, height: h } });
  const p = await ctx.newPage();
  p.on('pageerror', e => errori.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|Failed to load resource/.test(m.text())) errori.push(m.text()); });
  pnConferme.on(p, d => d.accept());
  return { ctx, p };
}
const fuori = p => p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1);
const ricevuti = async () => (await (await fetch(F + '/registro')).json());
const aspetta = ms => new Promise(r => setTimeout(r, ms));

(async () => {
  const finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, 'integrazioni-finto.php')], { env: Object.assign({}, process.env, { FINTO_DIR: TMP }), stdio: 'ignore', detached: true });
  await aspetta(800);
  cli('locale', `127.0.0.1:${PF}`);
  cli('pulisci'); cli('tentativi');
  // Il piano gratuito tiene attiva un'automazione sola: la prova ne usa due ("Riceve il tag vip" e "Completa un corso"), con la licenza
  // di prova di tutti i blocchi (prove/limiti-cli.php). Senza, la seconda nasce in pausa e il suo Webhook non parte.
  execFileSync('php', [path.join(__dirname, 'limiti-cli.php'), CMS, 'motore']); execFileSync('php', [path.join(__dirname, 'limiti-cli.php'), CMS, 'licenza', '{"blocchi":["tutto"],"stato":"attiva"}']);
  await fetch(F + '/svuota');
  const browser = await chromium.launch();
  const { p } = await pagina(browser);
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  const flash = async () => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

  // 1. Chiavi API
  console.log('1. Le chiavi API (Impostazioni > Collegamenti)');
  await vai('/admin/impostazioni.php');
  esito('il menu Impostazioni ha Collegamenti e Registro delle integrazioni', await p.locator('nav a[href$="integrazioni.php"]').count() >= 1 && await p.locator('nav a[href$="integrazioni-registro.php"]').count() >= 1);
  await vai('/admin/integrazioni.php');
  esito('la pagina si apre senza chiavi, con l\'invito a crearne una', await p.locator('#ig-nessuna').count() === 1);
  esito('i tre permessi del nucleo fra le caselle', await p.locator('#ig-crea input[name="permessi[]"]').count() >= 3 && await p.locator('#ig-crea input[value="contatti:scrivi"]').count() === 1 && await p.locator('#ig-crea input[value="ordini:leggi"]').count() === 1);
  await p.fill('#ig-nome', 'Chiave senza permessi');
  await Promise.all([p.waitForNavigation(), p.click('#ig-crea button[type=submit]')]);
  esito('senza permessi: rifiutata in parole', /almeno un permesso/.test(await flash()), await flash());
  await p.fill('#ig-nome', 'App delle prenotazioni'); await p.check('#ig-crea input[value="contatti:scrivi"]');
  await Promise.all([p.waitForNavigation(), p.click('#ig-crea button[type=submit]')]);
  const CS = await p.inputValue('#ig-chiave-nuova').catch(() => '');
  esito('chiave creata e mostrata una volta, da copiare', /^plk_[A-Za-z0-9_-]{43}$/.test(CS), CS);
  esito('la tabella la mostra con l\'inizio, "mai" usata', await p.locator('#ig-chiavi tr[data-chiave]').count() === 1 && /mai/.test(await p.locator('#ig-chiavi tbody').innerText()));
  await vai('/admin/integrazioni.php');
  esito('ricaricando la pagina la chiave non si vede più', await p.locator('#ig-chiave-nuova').count() === 0 && !(await p.content()).includes(CS));
  const nelDb = JSON.stringify(cli('sql', 'SELECT * FROM {p}integrazioni_chiavi'));
  esito('nel database solo l\'impronta, mai la chiave', !nelDb.includes(CS) && !nelDb.includes(CS.slice(10)), nelDb.slice(0, 200));
  await p.fill('#ig-nome', 'Solo lettura'); await p.check('#ig-crea input[value="contatti:leggi"]');
  await Promise.all([p.waitForNavigation(), p.click('#ig-crea button[type=submit]')]);
  const CL = await p.inputValue('#ig-chiave-nuova').catch(() => '');
  esito('seconda chiave con il solo "contatti: leggi"', /^plk_/.test(CL) && CL !== CS);

  // 2. API dei contatti
  console.log('2. L\'API dei contatti');
  const api = B + '/api/contatti.php';
  const chiama = async (chiave, corpo, metodo = 'POST', q = '') => {
    const h = { 'Content-Type': 'application/json' }; if (chiave) h.Authorization = 'Bearer ' + chiave;
    const r = await fetch(api + q, { method: metodo, headers: h, body: metodo === 'POST' ? (typeof corpo === 'string' ? corpo : JSON.stringify(corpo)) : undefined });
    let j = null; try { j = await r.json(); } catch (e) {}
    return { s: r.status, j, h: r.headers };
  };
  cli('attributo', 'CITTA');
  const lista = cli('lista', 'Clienti 360');
  const tagFl = cli('sql', "SELECT id FROM {p}newsletter_tag WHERE nome = 'vip'");
  let r = await chiama(CS, { email: 'Anna@Prova360.it', nome: 'Anna', cognome: 'Faro', attributi: { CITTA: 'Bologna' }, liste: [lista], tag_aggiungi: ['cliente', 'prenotazione'], consenso: { newsletter: true, data: '2026-12-09 10:30', fonte: 'app delle prenotazioni' } });
  esito('POST con consenso: 201, creato, iscritto, nella lista scelta, due tag', r.s === 201 && r.j.creato === true && r.j.stato === 'attivo' && r.j.liste.includes(lista) && r.j.tag_aggiunti.length === 2, r);
  let c = cli('contatto', 'anna@prova360.it');
  esito('nel database: email in minuscole, consenso con data e fonte, attributo CITTA', c && c.stato === 'attivo' && c.consenso_at === '2026-12-09 10:30:00' && c.valori.CITTA === 'Bologna' && c.consensi.some(x => x.tipo === 'api' && /app delle prenotazioni/.test(x.testo)), c);
  r = await chiama(CS, { email: 'anna@prova360.it', nome: 'Anna Maria', tag_aggiungi: ['cliente'], tag_togli: ['prenotazione'] });
  esito('la stessa email di nuovo: 200, aggiornato, nessun doppione', r.s === 200 && r.j.creato === false && cli('sql', "SELECT COUNT(*) n FROM {p}newsletter_iscritti WHERE email = 'anna@prova360.it'")[0].n == 1, r);
  c = cli('contatto', 'anna@prova360.it');
  esito('nome aggiornato, tag tolto, tag già presente non doppio', c.nome === 'Anna Maria' && JSON.stringify(c.tag) === '["cliente"]', c.tag);
  r = await chiama(CS, { email: 'bruno@prova360.it', nome: 'Bruno', liste: [lista], tag_aggiungi: ['contatto da app'] });
  c = cli('contatto', 'bruno@prova360.it');
  esito('senza consenso: entra "solo nel CRM", in nessuna lista, con l\'avviso', r.s === 201 && r.j.stato === 'solo_crm' && c.liste.length === 0 && r.j.avvisi.some(x => /solo per chi è iscritto/.test(x)), r.j);
  r = await chiama(CS, { email: 'bruno@prova360.it', consenso: { newsletter: true, fonte: 'modulo dell\'app' } });
  c = cli('contatto', 'bruno@prova360.it');
  esito('poi con il consenso: iscritto e nella lista principale', r.j.stato === 'attivo' && c.liste.length === 1, r.j);
  cli('blocca', 'chiara@prova360.it');
  r = await chiama(CS, { email: 'chiara@prova360.it', consenso: { newsletter: true, fonte: 'app' }, liste: [lista] });
  c = cli('contatto', 'chiara@prova360.it');
  esito('in lista nera: non si riiscrive mai, e la risposta lo dice', r.s === 200 && c.stato === 'uscito' && c.liste.length === 0 && r.j.avvisi.some(x => /lista nera/.test(x)), r.j);
  r = await chiama(CS, { email: 'dario@prova360.it', nome: '<img src=x onerror=alert(1)>Dario', attributi: { CITTA: '<script>alert(1)</script>Roma' } });
  c = cli('contatto', 'dario@prova360.it');
  esito('niente codice nel nome e negli attributi', !/[<>]/.test(c.nome + c.valori.CITTA) && /Dario/.test(c.nome), [c.nome, c.valori.CITTA]);
  r = await chiama(CS, { email: 'eva@prova360.it', attributi: { EMAIL: 'altra@prova360.it', NONESISTE: 'x' } });
  esito('l\'email non si cambia dagli attributi; un attributo che non c\'è dà un avviso', r.s === 201 && cli('contatto', 'eva@prova360.it') && !cli('contatto', 'altra@prova360.it') && r.j.avvisi.length === 2, r.j);
  r = await chiama(CL, null, 'GET', '?email=anna@prova360.it');
  esito('GET con la chiave di lettura: il contatto con tag, liste e attributi', r.s === 200 && r.j.contatto.email === 'anna@prova360.it' && r.j.contatto.tag.includes('cliente') && r.j.contatto.attributi.CITTA === 'Bologna', r.j);
  r = await chiama(CL, null, 'GET', '?email=nessuno@prova360.it');
  esito('GET di un\'email che non c\'è: 404 in parole', r.s === 404 && /Nessun contatto/.test(r.j.errore));
  r = await chiama(CS, null, 'GET', '?email=anna@prova360.it');
  esito('GET con una chiave senza "leggi": 403 con il permesso che manca', r.s === 403 && /Contatti: leggi/.test(r.j.errore), r.j);
  r = await chiama(CL, { email: 'x@prova360.it' });
  esito('POST con la chiave di lettura: 403', r.s === 403);
  r = await chiama('', { email: 'x@prova360.it' });
  esito('senza chiave: 401 con "Authorization: Bearer"', r.s === 401 && /Authorization: Bearer/.test(r.j.errore) && /Bearer/.test(r.h.get('www-authenticate') || ''));
  r = await chiama(CS, '{"email": "x@prova360.it",');
  esito('JSON rotto: 400 in parole', r.s === 400 && /JSON valido/.test(r.j.errore));
  r = await chiama(CS, { nome: 'Senza email' });
  esito('senza email: 422', r.s === 422 && /email/.test(r.j.errore));
  r = await chiama(CS, { email: 'f@prova360.it', consenso: { newsletter: true } });
  esito('consenso senza fonte: 422', r.s === 422 && /fonte/.test(r.j.errore));
  r = await chiama(CS, { email: 'f@prova360.it', consenso: { newsletter: true, fonte: 'app', data: '2031-01-01 10:00' } });
  esito('consenso con una data nel futuro: 422', r.s === 422 && /futuro/.test(r.j.errore));
  r = await chiama(CS, JSON.stringify({ email: 'g@prova360.it', nome: 'x'.repeat(70000) }));
  esito('corpo oltre 64 KB: 413', r.s === 413);
  await vai('/admin/integrazioni.php');
  esito('"Ultima volta usata" e il numero di chiamate nella tabella', /chiamate in tutto/.test(await p.locator('#ig-chiavi tbody').innerText()));

  // 3. "Riceve un tag" fa partire le automazioni (con un passo Webhook verso il ricevitore finto)
  console.log('3. Un tag dall\'API fa partire l\'automazione');
  await fetch(F + '/svuota');
  r = await chiama(CS, { email: 'anna@prova360.it', tag_aggiungi: ['vip'] });
  const vip = cli('tag-id', 'vip');
  const fl = au('salva', JSON.stringify({ nome: 'AU 360 vip', stato: 'attiva', inneschi: [{ tipo: 'tag', id: 0, tag: [vip] }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'webhook', x: 40, y: 160, dati: { url: `${F}/ok` } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  esito('automazione "Riceve il tag vip" con un passo Webhook salvata', typeof fl === 'number', fl);
  r = await chiama(CS, { email: 'bruno@prova360.it', tag_aggiungi: ['vip'] });
  esito('il tag aggiunto a un iscritto dall\'API', r.j.tag_aggiunti.includes('vip'), r.j);
  for (let i = 0; i < 3; i++) au('giro');
  let arr = (await ricevuti()).filter(x => x.h['x-plume-evento'] === 'automazione');
  esito('il passo Webhook dell\'automazione è partito per bruno', arr.some(x => /bruno@prova360.it/.test(x.corpo)), arr.map(x => x.corpo.slice(0, 80)));
  esito('con le intestazioni X-Plume-Evento, X-Plume-Id e X-Plume-Tempo', arr.length > 0 && /^aut-\d+-1-\d+/.test(arr[0].h['x-plume-id'] || '') && /^\d+$/.test(arr[0].h['x-plume-tempo'] || ''), arr[0] && arr[0].h);

  // 4. Il limite di frequenza
  console.log('4. Il limite di frequenza');
  let primo429 = 0, ra = '';
  for (let i = 1; i <= 125 && !primo429; i++) { const x = await chiama(CL, null, 'GET', '?email=anna@prova360.it'); if (x.s === 429) { primo429 = i; ra = x.h.get('retry-after'); } }
  esito('oltre 120 chiamate al minuto per chiave: 429 con Retry-After', primo429 > 100 && ra === '60', [primo429, ra]);
  r = await chiama(CS, { email: 'anna@prova360.it' });
  esito('l\'altra chiave intanto funziona (il limite è per chiave)', r.s === 200, r.s);
  cli('tentativi');

  // 5. La coda dei webhook in uscita
  console.log('5. La coda dei webhook firmati');
  await fetch(F + '/svuota');
  const q1 = cli('accoda', `${F}/ok`, 'ordine.pagato', 'ord-360-1').id;
  const q2 = cli('accoda', `${F}/poi-ok/2`, 'ordine.pagato', 'ord-360-2').id;
  const q3 = cli('accoda', `${F}/errore`, 'ordine.rimborsato', 'ord-360-3').id;
  const q4 = cli('accoda', `${F}/rimanda`, 'ordine.pagato', 'ord-360-4').id;
  const qInt = cli('accoda', 'https://192.168.1.10/ricevi', 'x', 'int-1').id;
  const qHttp = cli('accoda', 'http://esempio.it/ricevi', 'x', 'http-1').id;
  esito('indirizzi interni e http rifiutati prima della coda', qInt === 0 && qHttp === 0 && q1 > 0 && q4 > 0);
  arr = await ricevuti();
  const a1 = arr.find(x => x.h['x-plume-id'] === 'ord-360-1');
  esito('primo tentativo subito: POST JSON con evento, id, tempo e firma giusta', a1 && a1.metodo === 'POST' && a1.firma_ok === true && a1.h['x-plume-evento'] === 'ordine.pagato' && /application\/json/.test(a1.h['content-type']) && JSON.parse(a1.corpo).ciao === 'Bottega Rossi', a1);
  let coda = cli('coda');
  esito('in coda il segreto è cifrato', coda.every(x => /^v[12]:/.test(x.segreto) && !x.segreto.includes('segreto-di-prova')));
  const st = id => coda.find(x => +x.id === id);
  esito('2xx = inviato; 500 e 302 = in attesa del prossimo tentativo (fra un minuto)', st(q1).stato === 'inviato' && st(q2).stato === 'attesa' && st(q4).stato === 'attesa' && /rimanda/.test(st(q4).esito), coda.map(x => [x.id, x.stato, x.esito.slice(0, 40)]));
  cli('anticipa'); cli('giro'); cli('anticipa'); cli('giro');
  coda = cli('coda');
  arr = (await ricevuti()).filter(x => x.h['x-plume-id'] === 'ord-360-2');
  esito('al terzo tentativo arriva; lo stesso X-Plume-Id a ogni tentativo', st(q2).stato === 'inviato' && +st(q2).tentativi === 3 && arr.length === 3 && arr.every(x => x.firma_ok), arr.map(x => [x.risposta, x.h['x-plume-id']]));
  esito('i rimandi non si seguono mai', (await ricevuti()).filter(x => x.h['x-plume-id'] === 'ord-360-4').length === 3);
  for (let i = 0; i < 6; i++) { cli('anticipa'); cli('giro'); }
  coda = cli('coda');
  esito('dopo 7 tentativi: "non riuscito", non riprova più da solo', st(q3).stato === 'fallito' && +st(q3).tentativi === 7, st(q3));
  const regTxt = JSON.stringify(cli('registro', 200));
  esito('ogni tentativo nel registro, senza segreti né firme', (regTxt.match(/ord-360-3/g) || []).length >= 7 && !regTxt.includes('segreto-di-prova') && !regTxt.includes(CS) && !regTxt.includes('sha256='));

  // 6. Il registro nel pannello
  console.log('6. Il registro delle integrazioni');
  await vai('/admin/integrazioni-registro.php');
  esito('la coda aperta con il non riuscito e il pulsante Riprova', await p.locator(`#ir-coda tr[data-coda="${q3}"] button`, { hasText: 'Riprova' }).count() === 1);
  const html = await p.content();
  esito('nella pagina mai le chiavi né i segreti', !html.includes(CS) && !html.includes(CL) && !html.includes('segreto-di-prova'));
  esito('le righe con verso, canale, esito e motivo', await p.locator('#ir-righe tbody tr').count() > 10 && /api:contatti/.test(await p.locator('#ir-righe').innerText()) && /webhook:prova/.test(await p.locator('#ir-righe').innerText()));
  await Promise.all([p.waitForNavigation(), p.selectOption('#ir-esito', 'rifiutato')]);
  const soloR = await p.locator('#ir-righe .ir-esito').allInnerTexts();
  esito('il filtro "Rifiutato" mostra solo i rifiutati', soloR.length > 0 && soloR.every(x => x === 'Rifiutato'), soloR.slice(0, 5));
  await Promise.all([p.waitForNavigation(), p.selectOption('#ir-verso', 'uscita')]);
  esito('verso "Inviato" ed esito insieme', /verso=uscita/.test(p.url()) && /esito=rifiutato/.test(p.url()) && (await p.locator('#ir-righe tbody tr').count()) >= 2);
  await vai('/admin/integrazioni-registro.php');
  // Riprova a mano: il ricevitore ora risponde bene (stesso id, un altro indirizzo non si può: si cambia il comportamento del finto).
  await Promise.all([p.waitForNavigation(), p.locator(`#ir-coda tr[data-coda="${q3}"] button`).click()]);
  esito('Riprova a mano: un tentativo in più, l\'esito in parole', /Non è andato: risposta 500/.test(await flash()) && +cli('coda').find(x => +x.id === q3).tentativi === 8, await flash());
  const prima = cli('sql', 'SELECT COUNT(*) n FROM {p}integrazioni_registro')[0].n;
  cli('invecchia', '100');
  const dopo = cli('sql', 'SELECT COUNT(*) n FROM {p}integrazioni_registro')[0].n;
  esito('la pulizia del giro toglie le righe oltre 90 giorni', prima > 10 && +dopo === 0, [prima, dopo]);
  await vai('/admin/integrazioni-registro.php');
  esito('a registro vuoto la pagina lo dice', await p.locator('#ir-vuoto').count() === 1);

  // 7. Revoca
  console.log('7. Revoca');
  await vai('/admin/integrazioni.php');
  await Promise.all([p.waitForNavigation(), p.locator('#ig-chiavi tr', { hasText: 'Solo lettura' }).locator('button', { hasText: 'Revoca' }).click()]);
  esito('revoca dal pannello', /revocata/.test(await flash()) && /Revocata il/.test(await p.locator('#ig-chiavi tr', { hasText: 'Solo lettura' }).innerText()));
  r = await chiama(CL, null, 'GET', '?email=anna@prova360.it');
  esito('la chiave revocata smette subito: 401 "revocata"', r.s === 401 && /revocata/.test(r.j.errore), r.j);

  // 8. Il foglio dei colori
  console.log('8. Il foglio dei colori del tema');
  let fr = await fetch(B + '/tema/colori.css');
  let css = await fr.text();
  esito('200, text/css, CORS aperto, memoria breve', fr.status === 200 && /text\/css/.test(fr.headers.get('content-type')) && fr.headers.get('access-control-allow-origin') === '*' && /max-age=300/.test(fr.headers.get('cache-control')), [...fr.headers]);
  esito('colori, caratteri, raggi e larghezza come variabili --plume-', /--plume-colore-primario:#a855f7;/.test(css) && /--plume-font-testo:/.test(css) && /--plume-raggio-pulsanti:12px;/.test(css) && /--plume-larghezza:\d+px;/.test(css), css.slice(0, 300));
  esito('nessun pezzo pericoloso (niente "<", url(), @import)', !/[<]|url\(|@import|expression/i.test(css.replace(/<link rel="stylesheet" href="[^"]*">/, '')));
  await vai('/admin/design.php');
  await p.fill('input[name="v[colori][sistema][primario]"]', '#c0392b');
  await Promise.all([p.waitForNavigation(), p.click('#dg-salva')]);
  css = await (await fetch(B + '/tema/colori.css')).text();
  esito('un colore cambiato in Stile del sito si vede alla richiesta dopo', /--plume-colore-primario:#c0392b;/i.test(css), css.slice(0, 260));
  await vai('/admin/integrazioni.php');
  esito('Collegamenti mostra le variabili con il valore di adesso', /--plume-colore-primario/.test(await p.locator('#ig-variabili').innerText()) && /#c0392b/i.test(await p.locator('#ig-variabili').innerText()));
  await vai('/admin/design.php');
  await Promise.all([p.waitForNavigation(), p.click('button[value=ripristina]')]);
  css = await (await fetch(B + '/tema/colori.css')).text();
  esito('ripristinato lo stile, il foglio torna come prima', /--plume-colore-primario:#a855f7;/.test(css));

  // 9. Corsi: tag e "Completa un corso"
  console.log('9. Corsi online: il tag e l\'innesco "Completa un corso"');
  await chiama(CS, { email: 'giulia@prova360.it', nome: 'Giulia', consenso: { newsletter: true, fonte: 'iscrizione al corso' } });
  const corso = cli('corso', 'Ceramica per cominciare', 'giulia@prova360.it', 'Lampone-Verde-2026!');
  esito('corso pubblicato con due lezioni e un membro attivo', corso.corso > 0 && corso.lezioni.length === 2, corso);
  await vai('/admin/addon-pagina.php?a=corsi&p=corso&id=' + corso.corso);
  esito('nella scheda del corso il campo "Tag a chi finisce il corso"', await p.locator('#co-tag').count() === 1);
  await p.fill('#co-tag', 'ceramica finita');
  await Promise.all([p.waitForNavigation(), p.click('#co-dati button[type=submit]')]);
  esito('tag salvato', await p.inputValue('#co-tag') === 'ceramica finita');
  const fc = au('salva', JSON.stringify({ nome: 'AU 360 corso', stato: 'attiva', inneschi: [{ tipo: 'corso', id: corso.corso }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'webhook', x: 40, y: 160, dati: { url: `${F}/ok` } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  esito('automazione "Completa un corso" (questo corso) con un Webhook', typeof fc === 'number', fc);
  await vai('/admin/newsletter-flussi.php?id=' + fc).catch(() => {});
  esito('l\'innesco "Completa un corso" fra le scelte delle automazioni', /Completa un corso/.test(await p.content()));
  await fetch(F + '/svuota');
  const { p: m } = await pagina(browser);
  await m.goto(B + '/accedi/', { waitUntil: 'networkidle' });
  await m.fill('#membri-accedi [name=email]', 'giulia@prova360.it'); await m.fill('#membri-accedi [name=password]', 'Lampone-Verde-2026!');
  await Promise.all([m.waitForNavigation(), m.click('#membri-accedi button[type=submit]')]);
  await m.goto(B + `/corsi/${corso.slug}/`, { waitUntil: 'networkidle' });
  const lez = m.locator('a[href*="/corsi/' + corso.slug + '/"]').filter({ hasText: 'Prima lezione' }).first();
  await Promise.all([m.waitForNavigation(), lez.click()]);
  await Promise.all([m.waitForNavigation(), m.click('form.corsi-completa button')]);
  esito('dopo la prima lezione niente tag ancora', !cli('contatto', 'giulia@prova360.it').tag.includes('ceramica finita'));
  await Promise.all([m.waitForNavigation(), m.click('form.corsi-completa button')]);
  c = cli('contatto', 'giulia@prova360.it');
  esito('finito il corso (nel browser): il contatto ha il tag del corso', c.tag.includes('ceramica finita') && /finito/.test(m.url() + await m.locator('main').innerText()), [c.tag, m.url()]);
  for (let i = 0; i < 3; i++) au('giro');
  arr = (await ricevuti()).filter(x => x.h['x-plume-evento'] === 'automazione' && /giulia@prova360.it/.test(x.corpo));
  esito('l\'automazione "Completa un corso" chiama il suo Webhook', arr.length === 1, arr.length);
  const storiaTag = c.storia.filter(x => x.tipo === 'tag_aggiunto').length;
  cli('completa', 'giulia@prova360.it', String(corso.corso), 'no', '2');
  c = cli('contatto', 'giulia@prova360.it');
  esito('togliere poi la spunta a una lezione non toglie il tag', c.tag.includes('ceramica finita'));
  cli('completa', 'giulia@prova360.it', String(corso.corso), 'si', '2');
  c = cli('contatto', 'giulia@prova360.it');
  for (let i = 0; i < 2; i++) au('giro');
  esito('rifinire il corso non ridà il tag né rifà partire l\'automazione', c.storia.filter(x => x.tipo === 'tag_aggiunto').length === storiaTag && (await ricevuti()).filter(x => /giulia@prova360.it/.test(x.corpo)).length === 1);
  const corso2 = cli('corso', 'Ceramica avanzata', 'nuovo-membro@prova360.it', 'Lampone-Verde-2026!', 'avanzato finito');
  cli('completa', 'nuovo-membro@prova360.it', String(corso2.corso), 'si', '1'); cli('completa', 'nuovo-membro@prova360.it', String(corso2.corso), 'si', '2');
  c = cli('contatto', 'nuovo-membro@prova360.it');
  esito('un membro che non era un contatto: entra "solo nel CRM" con il tag, non iscritto', c && c.stato === 'solo_crm' && c.tag.includes('avanzato finito'), c);

  // 10. Al telefono
  console.log('10. Al telefono (390 px)');
  const { p: t, ctx: tc } = await pagina(browser, 390, 844);
  await tc.addCookies((await p.context().cookies()));
  for (const u of ['/admin/integrazioni.php', '/admin/integrazioni-registro.php']) {
    await t.goto(B + u, { waitUntil: 'networkidle' });
    esito(u + ' non scorre di lato', await fuori(t));
  }

  au('sql', "DELETE FROM {p}newsletter_flussi WHERE nome LIKE 'AU 360%'");
  cli('locale', 'via');
  cli('tentativi');
  esito('nessun errore JavaScript', errori.length === 0, errori);
  await browser.close();
  try { process.kill(-finto.pid); } catch (e) {}
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exitCode = ko ? 1 : 0;
})().catch(e => { console.error(e); try { cli('locale', 'via'); } catch (x) {} process.exit(1); });
