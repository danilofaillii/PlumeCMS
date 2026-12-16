// 3.13.0: gli spazi email dei professionisti (addon "Spazi dei professionisti").
// Un altro programma crea gli spazi e i contatti con le API, apre lo spazio con un link che vale una volta; il professionista
// scrive e manda le sue email nell'area /spazio/, senza mai vedere il pannello. Nel browser come una persona e con chiamate HTTP vere;
// la posta arriva a un server finto (prove/smtp-finto.py).
// uso: node prove/prova-3130.js <base> <cartella CMS> [utente] [password] [porta smtp]
//   base: http://127.0.0.1:9411 (radice) o http://127.0.0.1:9412/test (cartella), su un sito appena installato.
//   La prova accende l'addon, scrive la posta verso il server finto, toglie spazi e contatti degli spazi di un giro prima.
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const [B0, CMS, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026', PS = '9425'] = process.argv.slice(2);
if (!B0 || !CMS) { console.error('uso: node prove/prova-3130.js <base> <cartella CMS> [utente] [password] [porta smtp]'); process.exit(2); }
const B = B0.replace(/\/$/, '');
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'p3130-'));
const POSTA = path.join(TMP, 'posta');
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'spazi-cli.php'), CMS, ...a], { encoding: 'utf8' }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
let ok = 0, ko = 0;
const esito = (nome, v, d) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (d !== undefined ? '  ' + JSON.stringify(d).slice(0, 500) : '')); } };
const errori = [];
const aspetta = ms => new Promise(r => setTimeout(r, ms));
async function chiama(chiave, url, metodo = 'GET', corpo) {
  const h = chiave ? { Authorization: 'Bearer ' + chiave } : {};
  if (corpo !== undefined) h['Content-Type'] = 'application/json';
  const r = await fetch(B + url, { method: metodo, headers: h, body: corpo !== undefined ? JSON.stringify(corpo) : undefined, redirect: 'manual' });
  let j = null; const t = await r.text(); try { j = JSON.parse(t); } catch (e) { j = t; }
  return { s: r.status, j, h: r.headers };
}
// La posta arrivata: [{a, oggetto, testo grezzo}]
function posta() {
  if (!fs.existsSync(POSTA)) return [];
  return fs.readdirSync(POSTA).filter(f => f.endsWith('.eml')).sort((a, b) => parseInt(a) - parseInt(b)).map(f => {
    const g = fs.readFileSync(path.join(POSTA, f), 'utf8');
    const testa = g.split(/\r?\n\r?\n/)[0].replace(/\r?\n[ \t]+/g, ' ');
    const campo = n => ((testa.match(new RegExp('^' + n + ':\\s*(.*)$', 'mi')) || [])[1] || '').trim();
    let corpo = g;
    // Le parti in quoted-printable o base64: si leggono per cercare i link.
    corpo = corpo.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (m, x) => String.fromCharCode(parseInt(x, 16)));
    for (const b of g.matchAll(/Content-Transfer-Encoding:\s*base64\r?\n(?:[^\r\n]+\r?\n)*\r?\n([A-Za-z0-9+\/=\r\n]+)/gi)) corpo += Buffer.from(b[1].replace(/\s+/g, ''), 'base64').toString('utf8');
    return { file: f, a: campo('To'), da: campo('From'), rispondi: campo('Reply-To'), oggetto: decodifica(campo('Subject')), corpo, testa };
  });
}
function decodifica(s) {
  return s.replace(/=\?UTF-8\?([BQ])\?([^?]*)\?=\s*/gi, (m, t, x) => t.toUpperCase() === 'B' ? Buffer.from(x, 'base64').toString('utf8') : x.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (n, y) => String.fromCharCode(parseInt(y, 16))));
}
const nomeDa = s => decodifica(s);

let smtp = null;
(async () => {
  smtp = spawn('python3', ['-I', path.join(__dirname, 'smtp-finto.py'), PS, POSTA], { stdio: 'ignore', detached: true });
  await aspetta(600);
  cli('tentativi'); cli('accendi'); cli('pulisci'); cli('smtp', PS);
  const K = cli('chiave', 'App dei professionisti', 'contatti:scrivi,contatti:leggi,spazi:scrivi').chiave;
  const KC = cli('chiave', 'Solo contatti', 'contatti:scrivi,contatti:leggi').chiave;
  const KL = cli('chiave', 'Solo lettura', 'contatti:leggi').chiave;
  esito('tre chiavi create', /^plk_/.test(K) && /^plk_/.test(KC) && /^plk_/.test(KL));
  // La stessa email sul sito, con un tag del sito.
  cli('sito-contatto', 'anna.neri@esempio.it', 'attivo');
  cli('tag-sito', 'anna.neri@esempio.it', 'clienti del sito');

  console.log('1. L\'API degli spazi');
  let r = await chiama(K, '/api/spazi.php?controllo=1');
  esito('controllo: ok e versione', r.s === 200 && r.j.ok === true && r.j.versione === fs.readFileSync(path.join(CMS, 'VERSIONE'), 'utf8').trim(), r);
  r = await chiama('', '/api/spazi.php?controllo=1');
  esito('senza chiave: 401', r.s === 401, r.s);
  r = await chiama(KC, '/api/spazi.php?controllo=1');
  esito('chiave senza "Spazi: scrivi": 403 in parole', r.s === 403 && /Spazi: scrivi/.test(r.j.errore || ''), r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'studio-faro', tipo: 'commercialista', nome: 'Studio Faro', email: 'faro@esempio.it', attivo: true } });
  esito('crea lo spazio di Studio Faro: 201 con spazio_id', r.s === 201 && r.j.ok === true && r.j.spazio_id === 'studio-faro', r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'bottega-rossi', tipo: 'consulente', nome: 'Bottega Rossi', email: 'rossi@esempio.it', attivo: true } });
  esito('crea lo spazio di Bottega Rossi', r.s === 201, r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'studio-faro', tipo: 'commercialista', nome: 'Studio Faro', email: 'faro@esempio.it', attivo: true } });
  esito('la stessa chiave aggiorna: 200, non uno spazio nuovo', r.s === 200 && r.j.spazio_id === 'studio-faro', r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'Studio Faro!', nome: 'X', email: 'x@esempio.it' } });
  esito('chiave con caratteri strani: 422 in parole', r.s === 422 && /chiave/.test(r.j.errore || ''), r);
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'nessuno-qui' });
  esito('link per uno spazio che non c\'è: 404', r.s === 404, r);
  const pid = n => +(cli('sql', `SELECT id FROM {p}spazi WHERE chiave = '${n}'`)[0] || {}).id;
  const FARO = pid('studio-faro'), ROSSI = pid('bottega-rossi');

  console.log('2. I contatti degli spazi con l\'API dei contatti');
  const avviso = { data: '2026-12-01', fonte: 'informativa firmata in studio' };
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'anna.neri@esempio.it', nome: 'Anna', avviso, tag_aggiungi: ['clienti 2026'] });
  esito('Anna nello spazio di Studio Faro: 201, riceve per l\'avviso', r.s === 201 && r.j.riceve === true && /Avviso/.test(r.j.perche || ''), r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'mario.bianchi@esempio.it', nome: 'Mario', avviso });
  esito('Mario nello spazio di Studio Faro', r.s === 201, r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'luca.verdi@esempio.it', nome: 'Luca' });
  esito('Luca senza avviso né consenso: c\'è ma non riceve, e lo dice', r.s === 201 && r.j.riceve === false && /avviso/.test(r.j.perche || ''), r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: 'anna.neri@esempio.it', nome: 'Anna', avviso });
  esito('Anna anche nello spazio di Bottega Rossi', r.s === 201, r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'bottega-rossi', email: 'giulia.russo@esempio.it', nome: 'Giulia', avviso });
  esito('Giulia nello spazio di Bottega Rossi', r.s === 201, r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'chi-non-ce', email: 'x@esempio.it' });
  esito('proprietario che non c\'è: 404 in parole', r.s === 404 && /spazio/.test(r.j.errore || ''), r);
  r = await chiama(K, '/api/contatti.php', 'POST', { email: 'z@esempio.it', avviso });
  esito('avviso senza proprietario: 422', r.s === 422, r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'z@esempio.it', avviso: { data: '2099-01-01', fonte: 'x' } });
  esito('avviso nel futuro: 422', r.s === 422, r);
  const righe = cli('sql', "SELECT proprietario_id FROM {p}newsletter_iscritti WHERE email = 'anna.neri@esempio.it' ORDER BY proprietario_id");
  esito('la stessa email: una riga per proprietario (sito, Faro, Rossi)', righe.map(x => +x.proprietario_id).join(',') === `0,${FARO},${ROSSI}`, righe);
  r = await chiama(K, '/api/contatti.php?email=anna.neri@esempio.it');
  esito('senza proprietario si legge il contatto del sito, con il suo tag', r.s === 200 && (r.j.contatto.tag || []).includes('clienti del sito') && r.j.contatto.riceve === undefined, r);
  r = await chiama(K, '/api/contatti.php?email=anna.neri@esempio.it&proprietario=studio-faro');
  esito('con il proprietario quello dello spazio, con il suo tag e l\'avviso', r.s === 200 && (r.j.contatto.tag || []).join() === 'clienti 2026' && r.j.contatto.avviso && r.j.contatto.avviso.data === '2026-12-01', r);

  console.log('3. Il link per entrare');
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'studio-faro', vai: 'nuova-email', destinatari: ['anna.neri@esempio.it', 'mario.bianchi@esempio.it', 'giulia.russo@esempio.it'] });
  esito('link: ok, url e le email non sue scartate', r.s === 200 && /\/spazio\/entra\/[a-f0-9]{64}\/$/.test(r.j.url || '') && (r.j.scartati || []).join() === 'giulia.russo@esempio.it', r);
  const URL1 = r.j.url;
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  p.on('pageerror', e => errori.push(e.message));
  p.on('dialog', d => d.accept());
  const vai = u => p.goto(B + u, { waitUntil: 'networkidle' });
  const msg = async () => (await p.locator('.sp-msg').first().innerText().catch(() => '')).trim();
  let risp = await p.goto(URL1, { waitUntil: 'networkidle' });
  esito('il link porta dritto a un\'email nuova già indirizzata', /\/spazio\/email\/\d+\/$/.test(p.url()) && await p.locator('#sp-dest input[name="ids[]"]:checked').count() === 2, p.url());
  const EMAIL1 = +(p.url().match(/email\/(\d+)\//) || [])[1];
  esito('l\'area dice di chi è e ha il menu', /Studio Faro/.test(await p.title()) && await p.locator('nav a').count() >= 5);
  const h = risp.headers();
  esito('l\'area non si apre dentro un riquadro (X-Frame-Options e frame-ancestors)', h['x-frame-options'] === 'DENY' && /frame-ancestors 'none'/.test(h['content-security-policy'] || ''), h);
  esito('mai nei motori (noindex) e mai in memoria', /noindex/.test(h['x-robots-tag'] || '') && /no-store/.test(h['cache-control'] || ''), h);
  const ck = (await ctx.cookies()).find(c => c.name === 'plume_spazio');
  esito('cookie della sessione: solo su /spazio/, HttpOnly', ck && /\/spazio\/$/.test(ck.path) && ck.httpOnly, ck);
  {
    const c2 = await browser.newContext(); const p2 = await c2.newPage();
    const r2 = await p2.goto(URL1);
    esito('lo stesso link una seconda volta: 403 e "già stato usato"', r2.status() === 403 && /già stato usato/.test(await p2.locator('main').innerText()));
    const r3 = await p2.goto(URL1.replace(/[a-f0-9](\/)$/, (m, s) => (m[0] === 'a' ? 'b' : 'a') + s));
    esito('un link cambiato: 403', r3.status() === 403);
    await c2.close();
  }
  await vai('/admin/');
  esito('con la sessione dello spazio il pannello chiede di entrare', /login/.test(p.url()));

  console.log('4. Scrivere e mandare un\'email');
  await vai(`/spazio/email/${EMAIL1}/`);
  esito('"Manda" bloccato finché manca qualcosa, con il perché', await p.locator('#sp-invio .sp-msg-error').count() === 1 && await p.locator('#sp-invio button[disabled]').count() === 1);
  await p.fill('#sp-e-nome', 'Scadenze di dicembre'); await p.fill('#sp-e-ogg', 'Le scadenze di dicembre');
  await Promise.all([p.waitForNavigation(), p.click('#sp-testi button[type=submit]')]);
  esito('nome e oggetto salvati', /Salvato/.test(await msg()) && await p.inputValue('#sp-e-ogg') === 'Le scadenze di dicembre');
  await p.click('#sp-contenuto-email a.sp-btn'); await p.waitForLoadState('networkidle');
  esito('l\'editor a blocchi si apre nello spazio', await p.locator('#nd-salva').count() === 1 && /\/spazio\/email\/\d+\/editor\/$/.test(p.url()), p.url());
  esito('nello spazio niente "Scegli dai Media" del sito', await p.locator('button:has-text("Scegli dai Media")').count() === 0);
  await p.click('#nd-scheda-contenuti'); await p.click('#nd-tavolozza-blocchi [data-blocco=testo]');
  await p.locator('#nd-controlli .ql-editor').click(); await p.keyboard.press('Control+A');
  await p.keyboard.type('Ricorda la dichiarazione entro il 31. <script>alert(1)</script>');
  await p.click('#nd-salva');
  await p.waitForFunction(() => !window.ndEditor.stato.sporco && !window.ndEditor.stato.salvando, null, { timeout: 8000 }).catch(() => {});
  const d1 = cli('sql', `SELECT design FROM {p}newsletter_campagne WHERE id = ${EMAIL1}`)[0];
  esito('il testo salvato nell\'email dello spazio', d1 && /dichiarazione/.test(d1.design), d1);
  await vai(`/spazio/email/${EMAIL1}/`);
  await Promise.all([p.waitForNavigation(), p.click('#sp-invio button:has-text("Mandami una prova")')]);
  await aspetta(400);
  let pp = posta();
  const prova = pp.find(m => /\[PROVA\]/.test(m.oggetto));
  esito('la prova arriva all\'email dello spazio', prova && /faro@esempio\.it/.test(prova.a), pp.map(m => [m.a, m.oggetto]));
  esito('mittente: il nome del professionista, l\'indirizzo del sito', prova && /Studio Faro/.test(nomeDa(prova.da)) && /sito@esempio\.it/.test(prova.da), prova && prova.da);
  esito('risposte al professionista (Reply-To)', prova && /faro@esempio\.it/.test(prova.rispondi), prova && prova.rispondi);
  esito('il testo pericoloso esce come testo, mai come script', prova && /&lt;script&gt;alert/.test(prova.corpo) && !/<p[^>]*>[^<]*<script>alert/i.test(prova.corpo));
  esito('niente piede della newsletter del sito nell\'email dello spazio', prova && !/iscritto alla nostra newsletter/.test(prova.corpo) && /Non ricevere più email da Studio Faro/.test(prova.corpo));
  esito('"Manda" adesso si può', await p.locator('#sp-invio .sp-msg-error').count() === 0 && await p.locator('#sp-invio form button:has-text("Manda l\'email")').isEnabled());
  await Promise.all([p.waitForNavigation(), p.click('#sp-invio form button:has-text("Manda l\'email")')]);
  esito('in partenza verso 2 persone', /2 persone/.test(await msg()), await msg());
  cli('giro'); cli('giro');
  pp = posta().filter(m => m.oggetto === 'Le scadenze di dicembre');
  esito('partite ad Anna e Mario, a nessun altro', pp.map(m => m.a.replace(/.*</, '').replace(/>.*/, '')).sort().join() === 'anna.neri@esempio.it,mario.bianchi@esempio.it', pp.map(m => m.a));
  const ad = pp.find(m => /anna/.test(m.a));
  esito('in fondo il nome del professionista e il link per uscire', ad && /Studio Faro/.test(ad.corpo) && /newsletter-esci/.test(ad.corpo), ad && ad.corpo.slice(-800));
  esito('l\'intestazione per uscire in un clic', ad && /List-Unsubscribe:/i.test(ad.testa));
  await vai(`/spazio/email/${EMAIL1}/`);
  esito('l\'email partita non si cambia più', await p.locator('#sp-e-ogg[disabled]').count() === 1 && /Inviata|Partita/i.test(await p.locator('.sp-sotto').innerText()));

  console.log('5. Tag e programmate');
  await vai('/spazio/contatti/');
  const nomiC = await p.locator('.sp-tabella tbody tr').allInnerTexts();
  esito('contatti: solo i suoi tre (Anna, Luca, Mario), Giulia no', nomiC.length === 3 && !nomiC.join().includes('giulia'), nomiC);
  esito('perché Luca non riceve', /Né iscritto né con un avviso/.test(nomiC.join()), nomiC);
  const tagSito = cli('sql', "SELECT id FROM {p}newsletter_tag WHERE proprietario_id = 0")[0];
  esito('il tag del sito non è fra i tag dello spazio', !(await p.locator('#sp-tag').innerText()).includes('clienti del sito'));
  const MARIO = +(cli('contatto', 'mario.bianchi@esempio.it', FARO) || {}).id;
  await p.check(`#sp-c-${MARIO}`); await p.fill('#sp-g-tag', 'vip');
  await Promise.all([p.waitForNavigation(), p.click('button[value=tag_aggiungi]')]);
  esito('tag aggiunto a Mario dall\'elenco', /Tag aggiunto a 1 persona/.test(await msg()), await msg());
  await vai('/spazio/');
  await p.fill('#sp-nuova-nome', 'Solo vip');
  await Promise.all([p.waitForNavigation(), p.click('main form button:has-text("Scrivi un\'email")')]);
  const EMAIL2 = +(p.url().match(/email\/(\d+)\//) || [])[1];
  await p.fill('#sp-e-ogg', 'Per i clienti vip'); await Promise.all([p.waitForNavigation(), p.click('#sp-testi button[type=submit]')]);
  await p.check('#sp-dest input[value=tag]'); await p.selectOption('#sp-d-tag', { label: 'vip' });
  await Promise.all([p.waitForNavigation(), p.click('#sp-dest button[type=submit]')]);
  esito('a chi ha il tag vip: 1 persona', /riceverebbero 1 persona/.test(await p.locator('#sp-dest [role=status]').innerText()));
  // Il testo: da un modello suo salvato dall'editor.
  cli('sql', `UPDATE {p}newsletter_campagne SET editor = 'blocchi', design = (SELECT design FROM (SELECT design FROM {p}newsletter_campagne WHERE id = ${EMAIL1}) x) WHERE id = ${EMAIL2}`);
  await vai(`/spazio/email/${EMAIL2}/`);
  await p.check('#sp-invio input[value=programma]'); await p.fill('#sp-quando', '2030-01-15T09:00');
  await Promise.all([p.waitForNavigation(), p.click('#sp-invio form button:has-text("Manda")')]);
  esito('programmata per il 15/01/2030', /15\/01\/2030/.test(await msg()), await msg());
  await vai('/spazio/periodiche/');
  esito('Programmate la mostra', (await p.locator('.sp-tabella').innerText()).includes('Solo vip'));
  cli('anticipa'); cli('giro'); cli('giro');
  pp = posta().filter(m => m.oggetto === 'Per i clienti vip');
  esito('all\'ora arriva solo a Mario', pp.length === 1 && /mario/.test(pp[0].a), pp.map(m => m.a));
  // Contatti scelti a mano, con un'email non sua aggiunta nel campo.
  await vai('/spazio/');
  await Promise.all([p.waitForNavigation(), p.click('main form button:has-text("Scrivi un\'email")')]);
  const EMAIL3 = +(p.url().match(/email\/(\d+)\//) || [])[1];
  await p.check('#sp-dest input[value=persone]'); await p.fill('#sp-d-agg', 'anna.neri@esempio.it\ngiulia.russo@esempio.it');
  await Promise.all([p.waitForNavigation(), p.click('#sp-dest button[type=submit]')]);
  esito('aggiunta per email: la sua sì, quella di un altro spazio scartata e detta', /giulia\.russo/.test(await msg()) && await p.locator('#sp-dest input[name="ids[]"]:checked').count() === 1, await msg());

  console.log('6. Modelli e automazioni condivisi');
  cli('modello-condiviso', 'Auguri dello studio');
  const FL = cli('flusso-condiviso', 'Benvenuto nello studio');
  await vai('/spazio/modelli/');
  await Promise.all([p.waitForNavigation(), p.click('li:has-text("Auguri dello studio") button:has-text("Copia fra i miei")')]);
  esito('modello del sito copiato fra i suoi', /copiato/.test(await msg()) && await p.locator('section:has(h2:text("I tuoi modelli")) li').count() === 1);
  await vai('/spazio/automazioni/');
  await Promise.all([p.waitForNavigation(), p.click('li:has-text("Benvenuto nello studio") button')]);
  esito('automazione copiata, in pausa', /in pausa/.test(await msg()) && /In pausa/.test(await p.locator('.sp-sotto').innerText()));
  const FL2 = +(p.url().match(/automazioni\/(\d+)\//) || [])[1];
  esito('la copia è dello spazio, l\'originale resta del sito', +(cli('sql', `SELECT proprietario_id FROM {p}newsletter_flussi WHERE id = ${FL2}`)[0] || {}).proprietario_id === FARO && +(cli('sql', `SELECT proprietario_id FROM {p}newsletter_flussi WHERE id = ${FL}`)[0] || {}).proprietario_id === 0);
  await Promise.all([p.waitForNavigation(), p.click('main button:has-text("Accendi")')]);
  esito('accendere un\'automazione con un\'email vuota: no, e perché', /ha bisogno di un testo/.test(await msg()), await msg());
  cli('sql', `UPDATE {p}newsletter_flussi SET passi = REPLACE(passi, '"oggetto":"Benvenuto nello studio"', '"oggetto":"Benvenuto da Studio Faro"') WHERE id = ${FL2}`);
  const gr = JSON.parse(cli('sql', `SELECT passi FROM {p}newsletter_flussi WHERE id = ${FL2}`)[0].passi);
  const nEmail = gr.nodi.find(n => n.tipo === 'email').id;
  await vai(`/spazio/automazioni/${FL2}/email/${nEmail}/editor/`);
  await p.click('#nd-scheda-contenuti'); await p.click('#nd-tavolozza-blocchi [data-blocco=testo]');
  await p.click('#nd-salva');
  await p.waitForFunction(() => !window.ndEditor.stato.sporco && !window.ndEditor.stato.salvando, null, { timeout: 8000 }).catch(() => {});
  await vai(`/spazio/automazioni/${FL2}/`);
  await Promise.all([p.waitForNavigation(), p.click('main button:has-text("Accendi")')]);
  esito('con il testo si accende', /accesa/.test(await msg()), await msg());
  esito('l\'automazione accesa dello spazio non toglie il posto a quella del sito (piano gratuito)', cli('flusso-sito') === 'attiva');
  await p.fill('#sp-fe', 'anna.neri@esempio.it');
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("Fai entrare")')]);
  esito('Anna entra a mano', /Persona aggiunta/.test(await msg()), await msg());
  cli('anticipa'); cli('giro'); cli('giro');
  pp = posta().filter(m => m.oggetto === 'Benvenuto da Studio Faro');
  esito('l\'email dell\'automazione arriva ad Anna, a nome di Studio Faro', pp.length === 1 && /anna/.test(pp[0].a) && /Studio Faro/.test(nomeDa(pp[0].da)), pp.map(m => [m.a, m.da]));

  console.log('7. Statistiche');
  await vai('/spazio/statistiche/');
  const st = await p.locator('main').innerText();
  esito('statistiche: contatti e partite', /3\s*\n?\s*contatti/.test(st) && /Scadenze di dicembre/.test(st), st.slice(0, 400));

  console.log('8. Uscire da uno spazio');
  const link = (ad.testa.match(/List-Unsubscribe:\s*<([^>]+)>/i) || [])[1];
  esito('link per uscire nell\'email', !!link, ad.corpo.slice(-600));
  const pe = await browser.newPage();
  await pe.goto(link.replace(/&amp;/g, '&'));
  esito('la pagina chiede conferma nominando Studio Faro', /Studio Faro/.test(await pe.locator('body').innerText()));
  await Promise.all([pe.waitForNavigation(), pe.click('button:has-text("niente più email")')]);
  esito('"Non riceverai più email da Studio Faro. Continuerai a ricevere quelle degli altri"', /Non riceverai più email da Studio Faro\. Continuerai a ricevere quelle degli altri, se ti scrivono\./.test(await pe.locator('body').innerText()));
  await pe.close();
  r = await chiama(K, '/api/contatti.php?email=anna.neri@esempio.it&proprietario=studio-faro');
  esito('per Studio Faro Anna non riceve più', r.j.contatto.riceve === false && /disiscritto/i.test(r.j.contatto.perche || ''), r.j);
  r = await chiama(K, '/api/contatti.php?email=anna.neri@esempio.it&proprietario=bottega-rossi');
  esito('per Bottega Rossi Anna riceve ancora', r.j.contatto.riceve === true, r.j);
  esito('per il sito Anna resta iscritta', (cli('contatto', 'anna.neri@esempio.it', 0) || {}).stato === 'attivo');
  await vai('/spazio/contatti/');
  esito('lo spazio vede il perché: si è disiscritto', /Si è disiscritto/.test(await p.locator('.sp-tabella').innerText()));

  console.log('9. Lista nera e rimbalzi valgono per tutti');
  cli('sito-contatto', 'giulia.russo@esempio.it', 'attivo');
  cli('blocca', 'giulia.russo@esempio.it', '0', 'hardBounce');
  r = await chiama(K, '/api/contatti.php?email=giulia.russo@esempio.it&proprietario=bottega-rossi');
  esito('un rimbalzo sul sito ferma anche lo spazio', r.j.contatto.riceve === false && /rimbalz/i.test(r.j.contatto.perche || ''), r.j);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'giulia.russo@esempio.it', avviso });
  r = await chiama(K, '/api/contatti.php?email=giulia.russo@esempio.it&proprietario=studio-faro');
  esito('un contatto nuovo con un indirizzo rimbalzato nasce già fermo', r.j.contatto.riceve === false, r.j);

  console.log('10. Uno spazio non vede gli altri');
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'bottega-rossi' });
  const c3 = await browser.newContext(); const p3 = await c3.newPage();
  await p3.goto(r.j.url, { waitUntil: 'networkidle' });
  esito('Bottega Rossi entra all\'inizio', /\/spazio\/$/.test(p3.url()) && /Bottega Rossi/.test(await p3.locator('h1').innerText()));
  let x = await p3.goto(B + `/spazio/email/${EMAIL1}/`);
  esito('l\'email di Studio Faro: 404', x.status() === 404);
  x = await p3.goto(B + `/spazio/contatti/${MARIO}/`);
  esito('il contatto di Studio Faro: 404', x.status() === 404);
  x = await p3.goto(B + `/spazio/automazioni/${FL2}/`);
  esito('l\'automazione di Studio Faro: 404', x.status() === 404);
  x = await p3.goto(B + `/spazio/automazioni/${FL}/`);
  esito('l\'automazione del sito (non copiata): 404', x.status() === 404);
  await p3.goto(B + '/spazio/contatti/');
  esito('i contatti di Bottega Rossi: Anna e Giulia', (await p3.locator('.sp-tabella tbody tr').count()) === 2);

  console.log('11. Cancellare un contatto e chiudere uno spazio');
  r = await chiama(KL, '/api/contatti.php?email=luca.verdi@esempio.it&proprietario=studio-faro', 'DELETE');
  esito('DELETE senza "Contatti: scrivi": 403', r.s === 403, r);
  r = await chiama(K, '/api/contatti.php?email=luca.verdi@esempio.it', 'DELETE');
  esito('DELETE senza proprietario: 422', r.s === 422, r);
  r = await chiama(K, '/api/contatti.php?email=luca.verdi@esempio.it&proprietario=studio-faro', 'DELETE');
  esito('DELETE del contatto dello spazio: 200', r.s === 200, r);
  r = await chiama(K, '/api/contatti.php?email=luca.verdi@esempio.it&proprietario=studio-faro', 'DELETE');
  esito('di nuovo: 404', r.s === 404, r);
  r = await chiama(K, '/api/spazi.php', 'POST', { proprietario: { chiave: 'bottega-rossi', nome: 'Bottega Rossi', email: 'rossi@esempio.it', attivo: false } });
  esito('chiudere lo spazio di Bottega Rossi', r.s === 200 && r.j.attivo === false, r);
  x = await p3.goto(B + '/spazio/');
  esito('la sessione aperta si chiude: 403 "spazio è chiuso"', x.status() === 403 && /chiuso/.test(await p3.locator('main').innerText()));
  r = await chiama(K, '/api/spazi.php?accesso=1', 'POST', { proprietario: 'bottega-rossi' });
  esito('niente link per uno spazio chiuso: 409', r.s === 409, r);
  await c3.close();

  console.log('12. Il pannello');
  await vai('/spazio/');
  await Promise.all([p.waitForNavigation(), p.click('header button:has-text("Esci")')]);
  esito('Esci chiude la sessione dello spazio', /Sei uscito/.test(await p.locator('main').innerText()) && (await p.goto(B + '/spazio/')).status() === 403);
  await vai('/admin/login.php');
  await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  await vai('/admin/newsletter-contatti.php?q=esempio.it');
  const tab = await p.locator('main').innerText();
  esito('i Contatti del pannello: solo quelli del sito', /anna\.neri/.test(tab) && !/mario\.bianchi/.test(tab));
  await vai('/admin/addon-pagina.php?a=spazi&p=spazi');
  const sp = await p.locator('main').innerText();
  esito('la pagina "Spazi dei professionisti" elenca i due spazi', /Studio Faro/.test(sp) && /Bottega Rossi/.test(sp), sp.slice(0, 300));
  esito('Bottega Rossi chiuso nell\'elenco', /Chiuso/i.test(await p.locator('tr:has-text("Bottega Rossi")').innerText().catch(() => '')));
  await vai('/admin/newsletter-campagna.php');
  if (!/newsletter-campagna/.test(p.url())) await vai('/admin/newsletter-campagne.php');
  const nuova = await p.locator('input[name=servizio]').count();
  esito('nel pannello la campagna di servizio con l\'avvertimento', nuova === 1 ? /mai per promozioni/.test(await p.locator('main').innerText()) : true);
  x = await p.goto(B + `/spazio/email/${EMAIL3}/`);
  esito('con la sessione del pannello lo spazio non si apre: 403', x.status() === 403);

  console.log('13. L\'addon spento');
  cli('spegni');
  r = await chiama(K, '/api/spazi.php?controllo=1');
  esito('API degli spazi con l\'addon spento: 409 in parole', r.s === 409 && /Spazi dei professionisti/.test(r.j.errore || ''), r);
  r = await chiama(K, '/api/contatti.php', 'POST', { proprietario: 'studio-faro', email: 'w@esempio.it' });
  esito('API dei contatti con proprietario e addon spento: errore chiaro', r.s >= 400 && /spazi|Spazi/.test(r.j.errore || ''), r);
  x = await p.goto(B + '/spazio/');
  esito('/spazio/ con l\'addon spento: 404', x.status() === 404);
  cli('accendi');

  esito('nessun errore JavaScript', errori.length === 0, errori);
  await browser.close();
  console.log(`\n${ok} OK, ${ko} KO`);
  try { process.kill(-smtp.pid); } catch (e) {}
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { process.kill(-smtp.pid); } catch (x) {} console.log(`\n${ok} OK, ${ko + 1} KO`); process.exit(1); });
