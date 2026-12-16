// 3.7.0: l'API degli ordini del negozio (/api/ordini.php, permesso "Ordini: leggi") e gli avvisi firmati agli altri programmi
// (Impostazioni > Collegamenti > Avvisa altri programmi) con il primo evento, corso.completato dell'addon Corsi.
// Nel browser come l'amministratore e con chiamate HTTP vere; un ricevitore finto controlla la firma come un programma vero.
// uso: node prove/prova-370.js <base> <cartella CMS> [utente] [password] [porta del ricevitore finto]
//   base: http://127.0.0.1:9790 (radice) o http://127.0.0.1:9791/test (cartella), su un sito appena installato (meglio col kit).
//   La prova accende il ricevitore finto (prove/integrazioni-finto.php, di partenza sulla porta 9796), scrive CMS_WEBHOOK_LOCALE nel
//   config e alla fine lo toglie; accende Vetrina, Area riservata e Corsi e li lascia accesi; toglie gli ordini e li rimette (2026-0001..0007).
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const pnConferme = require('./conferme-pannello');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PF = '9796'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-370.js <base> <cartella CMS> [utente] [password] [porta]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const F = `http://127.0.0.1:${PF}`;
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'p370-'));
const cliA = (cli, ...a) => { const o = execFileSync('php', [path.join(__dirname, cli), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
const cli = (...a) => cliA('integrazioni-cli.php', ...a);
const oc = (...a) => cliA('ordini370-cli.php', ...a);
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
const ricevuti = async () => (await (await fetch(F + '/registro')).json());
const aspetta = ms => new Promise(r => setTimeout(r, ms));
async function api(chiave, q = '', metodo = 'GET') {
  const h = chiave ? { Authorization: 'Bearer ' + chiave } : {};
  const r = await fetch(B + '/api/ordini.php' + q, { method: metodo, headers: h });
  let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) { j = t; }
  return { s: r.status, j, h: r.headers };
}
const numeri = j => (j && j.ordini || []).map(o => o.numero).join(',');
const CAMPI = ['numero', 'stato', 'data', 'pagato_il', 'email', 'nome', 'telefono', 'cliente', 'fatturazione', 'consegna', 'pagamento', 'righe', 'subtotale_cent', 'spedizione_cent', 'iva_cent', 'totale_cent', 'valuta'];

let finto = null;
(async () => {
  // Un ricevitore finto rimasto acceso da un giro interrotto leggerebbe il segreto da un'altra cartella: la porta deve essere libera.
  if (await fetch(F + '/registro').then(() => true, () => false)) { console.error('la porta ' + PF + ' è già occupata: spegni il ricevitore rimasto acceso'); process.exit(2); }
  finto = spawn('php', ['-S', `127.0.0.1:${PF}`, path.join(__dirname, 'integrazioni-finto.php')], { env: Object.assign({}, process.env, { FINTO_DIR: TMP }), stdio: 'ignore', detached: true });
  await aspetta(800);
  cli('locale', `127.0.0.1:${PF}`);
  cli('pulisci'); cli('tentativi'); oc('avvisi-via'); oc('vetrina', 'no'); oc('corsi-spento');
  await fetch(F + '/svuota');
  const browser = await chromium.launch();
  const { p } = await pagina(browser);
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  const flash = async () => (await p.locator('.flash').first().innerText().catch(() => '')).trim();
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);

  // 1. La chiave con "Ordini: leggi"
  console.log('1. La chiave per gli ordini');
  await vai('/admin/integrazioni.php');
  esito('negozio spento: Collegamenti dice che l\'API degli ordini vuole la Vetrina', await p.locator('#ig-ordini-spento').count() === 1 && await p.locator('#ig-api-ordini').count() === 0);
  esito('il permesso "Ordini: leggi" spiega cosa fa', /Ordini: leggi \(gli ordini del negozio/.test(await p.locator('#ig-crea').innerText()));
  await p.fill('#ig-nome', 'Gestionale ordini'); await p.check('#ig-crea input[value="ordini:leggi"]');
  await Promise.all([p.waitForNavigation(), p.click('#ig-crea button[type=submit]')]);
  const CO = await p.inputValue('#ig-chiave-nuova').catch(() => '');
  esito('chiave creata dal pannello', /^plk_[A-Za-z0-9_-]{43}$/.test(CO), CO);
  const CC = cli('chiave', 'Solo contatti', 'contatti:leggi').chiave;

  // 2. L'API con il negozio spento e le regole di sempre
  console.log('2. Le regole dell\'indirizzo');
  let r = await api(CO);
  esito('negozio spento: 404 in parole', r.s === 404 && /Vetrina/.test(r.j.errore), r);
  oc('vetrina', 'si');
  esito('seminati sette ordini', oc('semina').length === 7);
  r = await api('');
  esito('senza chiave: 401', r.s === 401 && /Manca la chiave/.test(r.j.errore) && /Bearer/.test(r.h.get('www-authenticate') || ''), r.j);
  r = await api('plk_' + 'x'.repeat(43));
  esito('chiave sbagliata: 401', r.s === 401, r.j);
  r = await api(CC);
  esito('chiave dei contatti: 403 "non ha il permesso Ordini: leggi"', r.s === 403 && /Ordini: leggi/.test(r.j.errore), r.j);
  r = await api(CO, '', 'POST');
  esito('POST: 405 con Allow: GET', r.s === 405 && r.h.get('allow') === 'GET', r.j);
  r = await api(CO, '', 'OPTIONS');
  esito('OPTIONS: 204', r.s === 204);

  // 3. Gli ordini
  console.log('3. Gli ordini');
  r = await api(CO);
  esito('di partenza: i pagati (anche se poi spediti o annullati), dal più vecchio', r.s === 200 && r.j.ok && r.j.stato === 'pagati' && numeri(r.j) === '2026-0002,2026-0003,2026-0004,2026-0006,2026-0007' && r.j.totale === 5, r.j);
  esito('JSON in utf-8, mai in memoria', /application\/json/.test(r.h.get('content-type')) && /no-store/.test(r.h.get('cache-control') || ''), [r.h.get('content-type'), r.h.get('cache-control')]);
  const o3 = (r.j.ordini || []).find(o => o.numero === '2026-0003') || {};
  esito('ogni ordine con la stessa forma dei webhook', JSON.stringify(Object.keys(o3)) === JSON.stringify(CAMPI), Object.keys(o3));
  esito('azienda, fattura, righe con codice, importi in centesimi', o3.cliente === 'azienda' && o3.fatturazione && o3.fatturazione.ragione_sociale === 'Bottega Rossi srl' && o3.righe[0].codice === 'TAZ-03' && o3.totale_cent === 5000 && o3.valuta === 'EUR' && /^2026-12-01T08:30:00/.test(o3.pagato_il), o3);
  r = await api(CO, '?dal=2026-12-01');
  esito('dal=2026-12-01: i pagati da quel giorno', numeri(r.j) === '2026-0003,2026-0004,2026-0006,2026-0007' && r.j.dal === '2026-12-01 00:00:00', r.j);
  r = await api(CO, '?dal=2026-12-01&al=2026-12-05');
  esito('dal e al (il giorno di "al" intero)', numeri(r.j) === '2026-0003,2026-0004' && r.j.al === '2026-12-05 23:59:59', r.j);
  r = await api(CO, '?dal=2026-12-08T20:45:00');
  esito('dal con l\'ora (da lì compreso): per chiedere solo i nuovi', numeri(r.j) === '2026-0006,2026-0007', r.j);
  r = await api(CO, '?stato=annullato');
  esito('stato=annullato: anche quelli mai pagati', numeri(r.j) === '2026-0005,2026-0007', r.j);
  r = await api(CO, '?stato=nuovo');
  esito('stato=nuovo', numeri(r.j) === '2026-0001', r.j);
  r = await api(CO, '?stato=tutti&dal=2026-12-06');
  esito('stato=tutti con dal sull\'ultima modifica', numeri(r.j) === '2026-0004,2026-0006,2026-0007', r.j);
  r = await api(CO, '?stato=tutti&per_pagina=3');
  esito('per_pagina: 7 ordini in 3 pagine', r.j.totale === 7 && r.j.pagine === 3 && r.j.ordini.length === 3 && r.j.per_pagina === 3, r.j);
  r = await api(CO, '?stato=tutti&per_pagina=3&pagina=3');
  esito('l\'ultima pagina con quello che resta', r.j.ordini.length === 1 && r.j.pagina === 3, r.j);
  r = await api(CO, '?stato=tutti&per_pagina=3&pagina=9');
  esito('oltre l\'ultima pagina: elenco vuoto, non un errore', r.s === 200 && r.j.ordini.length === 0, r.j);
  r = await api(CO, '?numero=2026-0003');
  esito('numero=: un ordine solo', r.s === 200 && r.j.ordine && r.j.ordine.numero === '2026-0003' && r.j.ordine.stato === 'spedito', r.j);
  r = await api(CO, '?numero=2026-9999');
  esito('numero che non c\'è: 404', r.s === 404 && /Nessun ordine/.test(r.j.errore), r.j);
  for (const [q, re] of [['?stato=boh', /stato non è valido/], ['?dal=2026-13-01', /data non è valida/], ['?dal=2026-02-30', /data non è valida/], ['?dal=2026-12-05&al=2026-12-01', /prima della data/],
    ['?per_pagina=101', /da 1 a 100/], ['?per_pagina=0', /da 1 a 100/], ['?pagina=abc', /pagina va scritta/], ['?pagina=-1', /pagina va scritta/], ['?numero=abc', /numero d'ordine non è valido/], ['?stato[]=pagato', /una volta sola/]]) {
    r = await api(CO, q);
    esito(`${q}: 422 in parole`, r.s === 422 && re.test(r.j.errore), r.j);
  }
  const reg = cli('registro', '60').filter(x => x.canale === 'api:ordini');
  esito('il Registro delle integrazioni ha le chiamate (accettate e rifiutate)', reg.some(x => x.esito === 'ok' && /ordini su/.test(x.motivo)) && reg.some(x => x.esito === 'rifiutato' && /stato non valido/.test(x.motivo)), reg.slice(0, 3));
  esito('la chiave non finisce mai nel registro', !JSON.stringify(cli('registro', '200')).includes(CO.slice(4, 30)));

  await vai('/admin/integrazioni.php');
  esito('negozio acceso: Collegamenti mostra l\'indirizzo dell\'API degli ordini con l\'esempio', (await p.inputValue('#ig-api-ordini')).endsWith('/api/ordini.php') && /\?dal=/.test(await p.locator('#ig-esempio-ordini').innerText()));

  // 4. Avvisa altri programmi
  console.log('4. Avvisa altri programmi');
  // 3.14.0: gli avvisi della newsletter ci sono sempre, quindi il modulo c'è anche senza addon che mandano avvisi.
  esito('senza addon: il modulo c\'è lo stesso, con gli avvisi della newsletter', await p.locator('#ig-avvisi-niente').count() === 0 && await p.locator('#ig-avviso-nuovo input[value="contatto.disiscritto"]').count() === 1);
  const corso = cli('corso', 'Ceramica per cominciare', 'giulia@prova370.it', 'Lampone-Verde-2026!', 'ceramica finita');
  esito('corso pubblicato con due lezioni e un membro', corso.corso > 0 && corso.lezioni.length === 2, corso);
  await vai('/admin/integrazioni.php');
  esito('con Corsi acceso: il modulo per aggiungere un indirizzo, con corso.completato', await p.locator('#ig-avviso-nuovo').count() === 1 && await p.locator('#ig-avviso-nuovo input[value="corso.completato"]').isChecked());
  await p.fill('#ig-avviso-url', 'https://servizio.interno.local/ricevi');
  await Promise.all([p.waitForNavigation(), p.click('#ig-avviso-nuovo button[type=submit]')]);
  esito('un indirizzo della rete interna è rifiutato in parole', /non va bene/.test(await flash()) && oc('avvisi').length === 0, await flash());
  await p.fill('#ig-avviso-url', `${F}/ok`);
  for (const c of await p.locator('#ig-avviso-nuovo input[name="eventi[]"]').all()) await c.uncheck(); // 3.14.0: anche quelli della newsletter
  await Promise.all([p.waitForNavigation(), p.click('#ig-avviso-nuovo button[type=submit]')]);
  esito('senza eventi scelti: rifiutato', /almeno un evento/.test(await flash()), await flash());
  await p.fill('#ig-avviso-url', `${F}/ok`);
  await Promise.all([p.waitForNavigation(), p.click('#ig-avviso-nuovo button[type=submit]')]);
  const SEG = await p.inputValue('#ig-segreto-nuovo').catch(() => '');
  esito('indirizzo aggiunto, segreto mostrato una volta', /^plume_[a-f0-9]{48}$/.test(SEG) && await p.locator('#ig-avvisi tr[data-avviso]').count() === 1, SEG);
  fs.writeFileSync(path.join(TMP, 'integrazioni-finto-segreto.txt'), SEG);
  await vai('/admin/integrazioni.php');
  esito('ricaricando, il segreto non si vede più', await p.locator('#ig-segreto-nuovo').count() === 0 && !(await p.content()).includes(SEG));
  esito('nel database il segreto è cifrato', oc('avvisi')[0].cifrato && !JSON.stringify(oc('sql', "SELECT setting_value FROM {p}settings WHERE setting_key='integrazioni_avvisi'")).includes(SEG));

  await Promise.all([p.waitForNavigation(), p.locator('#ig-avvisi button', { hasText: 'Manda una prova' }).click()]);
  esito('Manda una prova: parte', /Prova mandata/.test(await flash()), await flash());
  let arr = await ricevuti();
  let x = arr.find(a => a.h['x-plume-evento'] === 'corso.completato.prova');
  let c = x ? JSON.parse(x.corpo) : {};
  esito('la prova arriva firmata, con un corpo d\'esempio', x && x.firma_ok && c.prova === true && c.evento === 'corso.completato.prova' && c.corso && c.persona && c.certificato && /^prova-/.test(x.h['x-plume-id']), x);

  await fetch(F + '/svuota');
  cli('completa', 'giulia@prova370.it', String(corso.corso), 'si', '1');
  esito('dopo la prima lezione niente avviso', (await ricevuti()).length === 0);
  cli('completa', 'giulia@prova370.it', String(corso.corso), 'si', '2');
  await aspetta(500);
  arr = await ricevuti();
  x = arr.find(a => a.h['x-plume-evento'] === 'corso.completato');
  c = x ? JSON.parse(x.corpo) : {};
  const cert = oc('sql', `SELECT codice FROM {p}corsi_certificati WHERE corso_id = ${corso.corso}`)[0] || {};
  esito('finito il corso: arriva corso.completato firmato', arr.length === 1 && x && x.firma_ok && x.metodo === 'POST', arr);
  esito('con corso, persona, certificato e data', c.evento === 'corso.completato' && c.corso.id === corso.corso && c.corso.titolo === 'Ceramica per cominciare' && c.corso.tag === 'ceramica finita'
    && c.persona.email === 'giulia@prova370.it' && c.persona.membro_id === corso.membro && c.certificato.codice === cert.codice && c.certificato.verifica.endsWith('/certificato/' + cert.codice + '/') && /^\d{4}-\d{2}-\d{2}T/.test(c.completato_il), c);
  esito('X-Plume-Id fisso per corso e persona', x && x.h['x-plume-id'] === `corso-${corso.corso}-${corso.membro}`, x && x.h);
  const vr = await fetch(c.certificato ? c.certificato.verifica.replace(/^https?:\/\/[^/]+/, new URL(B).origin) : B);
  esito('l\'indirizzo di verifica apre il certificato', vr.status === 200 && (await vr.text()).includes(cert.codice || 'nessuno'));
  cli('completa', 'giulia@prova370.it', String(corso.corso), 'no', '2');
  cli('completa', 'giulia@prova370.it', String(corso.corso), 'si', '2');
  await aspetta(300);
  esito('rifinire il corso non rimanda l\'avviso', (await ricevuti()).length === 1);

  // 5. Se il programma non risponde: si riprova, con lo stesso id
  console.log('5. Nuovi tentativi');
  await p.fill('#ig-avviso-url', `${F}/poi-ok/1`);
  await Promise.all([p.waitForNavigation(), p.click('#ig-avviso-nuovo button[type=submit]')]);
  const SEG2 = await p.inputValue('#ig-segreto-nuovo').catch(() => '');
  esito('secondo indirizzo con un segreto diverso', /^plume_/.test(SEG2) && SEG2 !== SEG && oc('avvisi').length === 2);
  await fetch(F + '/svuota');
  const corso2 = cli('corso', 'Ceramica avanzata', 'marco@prova370.it', 'Lampone-Verde-2026!');
  cli('completa', 'marco@prova370.it', String(corso2.corso), 'si', '1'); cli('completa', 'marco@prova370.it', String(corso2.corso), 'si', '2');
  await aspetta(500);
  arr = await ricevuti();
  esito('arriva a tutti e due gli indirizzi; il secondo risponde 500', arr.length === 2 && arr.some(a => a.percorso === '/ok' && a.risposta === 200) && arr.some(a => /poi-ok/.test(a.percorso) && a.risposta === 500), arr.map(a => [a.percorso, a.risposta]));
  const inAttesa = cli('coda').filter(q => q.canale === 'webhook:avvisi' && q.stato === 'attesa');
  esito('il secondo resta in coda per un nuovo tentativo', inAttesa.length === 1, cli('coda').slice(-3));
  cli('anticipa'); cli('giro');
  arr = await ricevuti();
  const due = arr.filter(a => /poi-ok/.test(a.percorso));
  esito('al nuovo tentativo arriva, con lo stesso X-Plume-Id', due.length === 2 && due[1].risposta === 200 && due[0].h['x-plume-id'] === due[1].h['x-plume-id'] && due[1].h['x-plume-id'] === `corso-${corso2.corso}-${corso2.membro}`, due.map(a => [a.risposta, a.h['x-plume-id']]));
  esito('il registro lo segna sul canale webhook:avvisi', cli('registro', '30').some(q => q.canale === 'webhook:avvisi' && q.esito === 'ok'));

  // 6. Cambiare e togliere
  console.log('6. Rigenera, eventi, togli');
  await vai('/admin/integrazioni.php');
  const riga1 = p.locator('#ig-avvisi tr[data-avviso]').filter({ hasText: '/ok' }).first();
  await Promise.all([p.waitForNavigation(), riga1.locator('button', { hasText: 'Rigenera il segreto' }).click()]);
  const SEG3 = await p.inputValue('#ig-segreto-nuovo').catch(() => '');
  esito('Rigenera: segreto nuovo, mostrato una volta', /^plume_[a-f0-9]{48}$/.test(SEG3) && SEG3 !== SEG && oc('segreto', `${F}/ok`) === SEG3);
  await fetch(F + '/svuota');
  await Promise.all([p.waitForNavigation(), p.locator('#ig-avvisi tr[data-avviso]').filter({ hasText: '/ok' }).first().locator('button', { hasText: 'Manda una prova' }).click()]);
  x = (await ricevuti())[0];
  esito('con il segreto vecchio la firma non torna più', x && x.firma_ok === false, x);
  fs.writeFileSync(path.join(TMP, 'integrazioni-finto-segreto.txt'), SEG3);
  await fetch(F + '/svuota');
  await Promise.all([p.waitForNavigation(), p.locator('#ig-avvisi tr[data-avviso]').filter({ hasText: '/ok' }).first().locator('button', { hasText: 'Manda una prova' }).click()]);
  x = (await ricevuti())[0];
  esito('con il segreto nuovo sì', x && x.firma_ok === true, x);
  const riga2 = p.locator('#ig-avvisi tr[data-avviso]').filter({ hasText: 'poi-ok' }).first();
  const prima2 = oc('avvisi').find(a => /poi-ok/.test(a.url)).eventi.length;
  for (const c of await riga2.locator('input[name="eventi[]"]').all()) await c.uncheck(); // 3.14.0: anche quelli della newsletter
  await Promise.all([p.waitForNavigation(), riga2.locator('button', { hasText: 'Salva gli eventi' }).click()]);
  esito('togliere l\'ultimo evento: rifiutato, l\'indirizzo resta com\'era', /almeno un evento/.test(await flash()) && oc('avvisi').find(a => /poi-ok/.test(a.url)).eventi.length === prima2, await flash());
  await Promise.all([p.waitForNavigation(), p.locator('#ig-avvisi tr[data-avviso]').filter({ hasText: 'poi-ok' }).first().locator('button', { hasText: 'Togli' }).click()]);
  esito('Togli: l\'indirizzo non c\'è più', /tolto/.test(await flash()) && oc('avvisi').length === 1, await flash());
  oc('vetrina', 'no');
  await vai('/admin/integrazioni.php');
  esito('Vetrina spenta: l\'indirizzo degli ordini sparisce, gli avvisi restano', await p.locator('#ig-api-ordini').count() === 0 && await p.locator('#ig-avvisi tr[data-avviso]').count() === 1);
  oc('vetrina', 'si');

  // 7. Al telefono
  console.log('7. Al telefono (390 px)');
  const { p: t, ctx: tc } = await pagina(browser, 390, 844);
  await tc.addCookies((await p.context().cookies()));
  await t.goto(B + '/admin/integrazioni.php', { waitUntil: 'networkidle' });
  esito('Collegamenti non scorre di lato', await t.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));

  oc('avvisi-via');
  cli('locale', 'via');
  cli('tentativi');
  esito('nessun errore JavaScript', errori.length === 0, errori);
  await browser.close();
  try { process.kill(-finto.pid); } catch (e) {}
  console.log(`\n${ok} su ${ok + ko} OK`);
  process.exitCode = ko ? 1 : 0;
})().catch(e => { console.error(e); try { cli('locale', 'via'); } catch (x) {} try { process.kill(-finto.pid); } catch (x) {} process.exit(1); });
