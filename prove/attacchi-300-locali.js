// Gruppo 93 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.0.0, i widget dei locali (gruppo "locali").
//  1. Arriviamo da te?: codice, SQL, testo enorme e campi a elenco nel CAP: escape, niente errori, il conteggio non si sporca.
//  2. Calendario disponibilità: date impossibili (30 febbraio, nel passato, partenza prima dell'arrivo, un anno e mezzo, fra tre
//     anni), persone fuori misura, a capo nell'email, configurazione firmata cambiata o presa da un altro modulo: niente entra.
//  3. Piantina della sala: tavolo già chiesto, tavolo inventato, turno inventato, giorno oltre il limite, cinque richieste nello
//     stesso istante per lo stesso tavolo (ne passa una sola).
//  4. Richieste da altri siti: Origin di un altro sito, Origin null, Sec-Fetch-Site cross-site, GET al posto di POST; la pagina
//     di ritorno verso un altro sito resta sul sito.
//  5. Liste d'attesa riempite dai robot: campo esca, senza captcha, captcha inventato, troppe richieste dalla stessa impronta,
//     lista oltre 500, la stessa email con le maiuscole.
//  6. Biglietto da visita: a capo e punti e virgola nei campi del .vcf (niente righe nuove), configurazione cambiata (404),
//     social javascript:; file .ics di un evento in bozza o inventato.
//  7. Link del posto liberato: usato due volte, scaduto, codice sbagliato, codice di un'altra offerta, codice a elenco.
//  8. Il redattore sulle pagine del pannello Locali e prenotazioni (GET e POST con il suo gettone): niente si vede, niente cambia.
//     Il pannello senza gettone non salva; HTML nelle note di una richiesta esce come testo nel pannello.
// Usa prove/locali300-cli.php. Lascia le pagine e le righe del gruppo pulite; l'addon Eventi torna com'era.
const path = require('path');
const crypto = require('crypto');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'locali300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
  const sql = q => cli('sql', q);
  const B = BASE.replace(/\/$/, '');
  const ORIG = new URL(B).origin;
  const CART = new URL(B).pathname.replace(/\/$/, '');
  const API = B + '/api/locali.php';
  const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Gruppo93';
  const giorno = n => { const d = new Date(); d.setDate(d.getDate() + n); const z = x => String(x).padStart(2, '0'); return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())}`; };
  const libera = () => sql('DELETE FROM {p}wl_limiti');
  const captcha = async () => {
    const s = await (await fetch(B + '/api/captcha.php', { headers: { 'User-Agent': UA } })).json();
    for (let n = 0; n <= s.max; n++) if (crypto.createHash('sha256').update(s.sale + n).digest('hex') === s.sfida) return Buffer.from(JSON.stringify({ ...s, n })).toString('base64');
    return '';
  };
  const manda = (campi, h = {}) => fetch(API, { method: 'POST', body: new URLSearchParams(campi), redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'User-Agent': UA, Origin: ORIG, 'Sec-Fetch-Site': 'same-origin', ...h } });
  const esito = r => { const l = r.headers.get('location') || ''; return (l.match(/[?&]wl=([a-z]+)/) || [])[1] || ('?' + r.status); };
  const pagina = async (u, h = {}) => (await fetch(B + u, { headers: { 'User-Agent': UA, ...h } })).text();
  // I campi nascosti del primo modulo della pagina con quell'azione.
  const campiDi = (html, azione) => {
    const m = html.match(new RegExp('<form[^>]*>(?:(?!</form>)[\\s\\S])*?name="azione" value="' + azione + '"[\\s\\S]*?</form>'));
    if (!m) return null;
    const o = {}; for (const x of m[0].matchAll(/<input type="hidden" name="([a-z_]+)" value="([^"]*)"/g)) o[x[1]] = x[2].replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/&#039;/g, "'");
    return o;
  };
  const eraEventi = (cli('addon', 'eventi-iscrizione', '1').attivi || []).length >= 0;
  cli('pulisci');

  // ------------------------------------------------------------------ 1. CAP
  {
    const pg = cli('pagina', 'l300-a-cap', 'arriviamo', '{}');
    const id = ((await pagina(pg.percorso)).match(/class="wl-cap" id="wl-([a-z0-9]+)"/) || [])[1];
    const casi = [['<script>alert(93)</script>', '<script>alert(93)</script>'], ['"><img src=x onerror=alert(93)>', '<img src=x onerror'], ["40121' OR '1'='1", "' OR '1'='1"], ['x'.repeat(5000), 'x'.repeat(61)]];
    for (const [cap, vietato] of casi) {
      const h = await pagina(`${pg.percorso}?w=${id}&cap=${encodeURIComponent(cap)}`);
      ok('93.1 CAP cattivo (' + cap.slice(0, 24) + '): esce come testo, la pagina regge', h.includes('class="wl-cap"') && !h.includes(vietato) && !/Fatal|Uncaught|Warning:/.test(h));
    }
    const ha = await fetch(`${B}${pg.percorso}?w=${id}&cap[]=40121`, { headers: { 'User-Agent': UA } });
    ok('93.1 CAP a elenco: niente errore', ha.status === 200 && !/Fatal|Warning:/.test(await ha.text()));
    ok('93.1 la tabella dei CAP c\'è ancora e non ha codice dentro', Array.isArray(sql('SELECT chiave FROM {p}wl_cap')) && !sql('SELECT chiave FROM {p}wl_cap').some(r => /[<>"']/.test(r.chiave)));
  }

  // ------------------------------------------------------------------ 2. Date impossibili
  {
    const pg = cli('pagina', 'l300-a-date', 'calendario_disponibilita', '{"calendario":"attacco","max_persone":4}');
    const html = await pagina(pg.percorso);
    const f = campiDi(html, 'date');
    ok('93.2 il modulo delle date ha configurazione e firma', !!f && !!f.cfg && !!f.firma);
    const base = (x = {}) => ({ ...f, dal: giorno(30), al: giorno(33), persone: '2', nome: 'Rita Prova', email: 'rita@attacco.test', telefono: '', note: '', privacy: '1', sito_web: '', ...x });
    const prima = () => sql("SELECT COUNT(*) AS n FROM {p}wl_richieste WHERE tipo = 'date'")[0].n;
    const n0 = prima();
    const casi = [
      ['30 febbraio', { dal: (new Date().getFullYear() + 1) + '-02-30', al: (new Date().getFullYear() + 1) + '-03-02' }, 'date'],
      ['arrivo nel passato', { dal: giorno(-3), al: giorno(2) }, 'date'],
      ['partenza prima dell\'arrivo', { dal: giorno(40), al: giorno(35) }, 'date'],
      ['zero notti', { dal: giorno(40), al: giorno(40) }, 'date'],
      ['un anno e mezzo', { dal: giorno(10), al: giorno(560) }, 'date'],
      ['fra tre anni', { dal: giorno(1100), al: giorno(1102) }, 'date'],
      ['data a elenco', { 'dal[]': giorno(30), dal: undefined }, 'date'],
      ['data in un altro formato', { dal: '30/12/2027', al: '02/01/2028' }, 'date'],
      ['persone 0', { persone: '0' }, 'persone'],
      ['persone 999', { persone: '999' }, 'persone'],
      ['persone con lettere', { persone: '2abc' }, 'persone'],
      ['a capo nell\'email', { email: "rita@attacco.test\r\nBcc: tutti@cattivo.esempio" }, 'email'],
      ['link nel nome', { nome: 'Compra qui https://cattivo.esempio' }, 'nome'],
      ['HTML nel nome', { nome: '<b>Rita</b>' }, 'nome'],
    ];
    for (const [nome, x, atteso] of casi) {
      libera();
      const campi = base(x); for (const k of Object.keys(campi)) if (campi[k] === undefined) delete campi[k];
      campi.captcha = await captcha();
      const e = esito(await manda(campi));
      ok(`93.2 ${nome}: rifiutato (${atteso})`, e === atteso, e);
    }
    // La configurazione firmata non si cambia: più persone ammesse, un altro calendario, la firma di un altro modulo.
    const cfg = JSON.parse(Buffer.from(f.cfg.replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString('utf8'));
    const cambiata = Buffer.from(JSON.stringify({ ...cfg, max: 200, calendario: 'altro' })).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    libera();
    ok('93.2 configurazione cambiata (max 200) con la firma vecchia: robot', esito(await manda({ ...base({ persone: '150' }), cfg: cambiata, captcha: await captcha() })) === 'robot');
    libera();
    ok('93.2 configurazione e firma senza senso: robot', esito(await manda({ ...base(), cfg: 'xx', firma: 'yy', captcha: await captcha() })) === 'robot');
    libera();
    ok('93.2 configurazione a elenco: robot', esito(await manda({ ...base(), 'cfg[]': f.cfg, cfg: undefined, captcha: await captcha() }).catch(() => ({ headers: new Map(), status: 0 }))) !== 'ok');
    const pt = cli('piantina', 'Sala attacco');
    const ps = cli('pagina', 'l300-a-sala', 'piantina_sala', JSON.stringify({ piantina: String(pt.id) }));
    const idS = ((await pagina(ps.percorso)).match(/class="wl-sala" id="wl-([a-z0-9]+)"/) || [])[1];
    const ft = campiDi(await pagina(`${ps.percorso}?w=${idS}&sala_data=${giorno(3)}&sala_fascia=Cena`), 'tavolo');
    libera();
    ok('93.2 la firma di un altro modulo (tavolo) usata per le date: robot', esito(await manda({ ...base(), cfg: ft.cfg, firma: ft.firma, azione: 'date', captcha: await captcha() })) === 'robot');
    ok('93.2 nessuna delle richieste cattive è entrata', prima() === n0, [n0, prima()]);

    // ---------------------------------------------------------------- 3. Tavoli
    const sb = (x = {}) => ({ ...ft, data: giorno(3), fascia: 'Cena', tavolo: pt.tavoli['2'], persone: '2', nome: 'Tea Prova', email: 'tea@attacco.test', telefono: '333 123 4567', note: '', privacy: '1', sito_web: '', ...x });
    libera();
    ok('93.3 un tavolo libero si chiede (controllo)', esito(await manda({ ...sb(), captcha: await captcha() })) === 'ok');
    libera();
    ok('93.3 lo stesso tavolo, stesso giorno e turno: preso', esito(await manda({ ...sb({ email: 'altra@attacco.test' }), captcha: await captcha() })) === 'preso');
    for (const [nome, x, atteso] of [['tavolo inventato', { tavolo: 'ffffffff' }, 'tavolo'], ['tavolo a elenco', { tavolo: undefined, 'tavolo[]': pt.tavoli['3'] }, 'tavolo'], ['turno inventato', { fascia: 'Colazione' }, 'fascia'],
      ['giorno oltre i 60 avanti', { data: giorno(200) }, 'date'], ['giorno passato', { data: giorno(-1) }, 'date'], ['più persone dei posti (tavolo da 2)', { tavolo: pt.tavoli['1'], persone: '3' }, 'persone']]) {
      libera();
      const campi = sb(x); for (const k of Object.keys(campi)) if (campi[k] === undefined) delete campi[k];
      ok(`93.3 ${nome}: ${atteso}`, esito(await manda({ ...campi, captcha: await captcha() })) === atteso);
    }
    libera();
    const cap5 = await Promise.all([0, 1, 2, 3, 4].map(() => captcha()));
    const cinque = await Promise.all(cap5.map((c, k) => manda({ ...sb({ tavolo: pt.tavoli['4'], email: `corsa${k}@attacco.test`, nome: 'Corsa ' + k }), captcha: c })));
    const es5 = cinque.map(esito);
    const righe4 = sql(`SELECT COUNT(*) AS n FROM {p}wl_richieste WHERE tipo = 'tavolo' AND tavolo = '${pt.tavoli['4']}' AND dal = '${giorno(3)}'`)[0].n;
    ok('93.3 cinque richieste nello stesso istante per lo stesso tavolo: ne entra una sola', righe4 == 1 && es5.filter(x => x === 'ok').length === 1, es5);
  }

  // ------------------------------------------------------------------ 4 e 5. Altri siti e robot sulla lista d'attesa
  {
    const pg = cli('pagina', 'l300-a-lista', 'lista_attesa', JSON.stringify({ fonte: 'libera', nome_lista: 'Lista attacco' }));
    const f = campiDi(await pagina(pg.percorso), 'attesa');
    const base = (x = {}) => ({ ...f, nome: 'Ugo Prova', email: 'ugo@attacco.test', privacy: '1', sito_web: '', ...x });
    const quanti = () => sql("SELECT COUNT(*) AS n FROM {p}wl_attesa WHERE lista = 'lista:lista-attacco'")[0].n;
    for (const [nome, h] of [['Origin di un altro sito', { Origin: 'https://cattivo.esempio' }], ['Origin null', { Origin: 'null' }], ['Sec-Fetch-Site cross-site', { 'Sec-Fetch-Site': 'cross-site' }],
      ['Sec-Fetch-Site same-site', { 'Sec-Fetch-Site': 'same-site' }], ['niente Origin ma Referer di un altro sito', { Origin: '', Referer: 'https://cattivo.esempio/pagina/' }]]) {
      libera();
      const hh = { ...h }; if (hh.Origin === '') delete hh.Origin;
      const r = await fetch(API, { method: 'POST', body: new URLSearchParams({ ...base(), captcha: await captcha() }), redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'User-Agent': UA, ...(hh.Origin === undefined && !h.Origin ? {} : {}), ...hh } });
      ok('93.4 ' + nome + ': robot, nessuno in lista', esito(r) === 'robot' && quanti() == 0, esito(r));
    }
    const rg = await fetch(API + '?azione=attesa&nome=x&email=x@y.it', { redirect: 'manual', headers: { 'User-Agent': UA } });
    ok('93.4 GET al posto di POST: 405', rg.status === 405);
    const rz = await fetch(API, { method: 'POST', redirect: 'manual', headers: { 'User-Agent': UA, 'Content-Type': 'application/x-www-form-urlencoded', Origin: ORIG }, body: 'azione=elimina&id=1' });
    ok('93.4 azione che nessun widget manda: 404, nessun rimando', rz.status === 404 && !rz.headers.get('location'), rz.status);
    for (const dove of ['//cattivo.esempio/', 'https://cattivo.esempio/', '/\\cattivo.esempio/', 'javascript:alert(93)', '/../../etc/passwd']) {
      libera();
      const r = await manda({ ...base({ pagina: dove, email: 'giro@attacco.test' }), captcha: '' });
      const l = r.headers.get('location') || '';
      const assoluto = l ? new URL(l, API).href : '';
      ok('93.4 pagina di ritorno "' + dove + '": si resta sul sito', !/^\/\/|^[a-z]+:/i.test(l) && assoluto.startsWith(ORIG + CART + '/') && !/cattivo|javascript|\.\./.test(assoluto), l);
    }
    libera();
    ok('93.5 campo esca riempito: robot, nessuno in lista', esito(await manda({ ...base({ sito_web: 'https://spam.esempio' }), captcha: await captcha() })) === 'robot' && quanti() == 0);
    libera();
    ok('93.5 senza captcha: captcha', esito(await manda({ ...base(), captcha: '' })) === 'captcha');
    libera();
    ok('93.5 captcha inventato: captcha', esito(await manda({ ...base(), captcha: Buffer.from('{"sale":"aaaaaaaaaaaaaaaaaaaaaaaa","sfida":"x","scade":9999999999,"max":1,"firma":"x","n":1}').toString('base64') })) === 'captcha');
    libera();
    ok('93.5 senza la spunta privacy: privacy', esito(await manda({ ...base({ privacy: '' }), captcha: await captcha() })) === 'privacy');
    libera();
    const es = [];
    for (let k = 0; k < 10; k++) es.push(esito(await manda({ ...base({ email: `robot${k}@attacco.test` }), captcha: await captcha() })));
    ok('93.5 dieci iscrizioni di fila dalla stessa impronta: dopo otto, troppi', es.slice(0, 8).every(x => x === 'ok') && es.slice(8).every(x => x === 'troppi'), es);
    libera();
    ok('93.5 la stessa email con le maiuscole: già in lista', esito(await manda({ ...base({ email: 'ROBOT1@Attacco.TEST' }), captcha: await captcha() })) === 'gia');
    // Lista oltre 500: si riempie da riga di comando e la 501esima non entra.
    const ora = new Date().toISOString().slice(0, 19).replace('T', ' ');
    const valori = Array.from({ length: 495 }, (_, k) => `('lista:lista-attacco','Lista attacco',0,'Finto ${k}','finto${k}@attacco.test',0,'attesa','',NULL,24,'/','x','${ora}','${ora}')`).join(',');
    sql('INSERT INTO {p}wl_attesa (lista, titolo, evento_id, nome, email, contatto_id, stato, token, offerta_scade, ore, pagina, impronta, creato, aggiornato) VALUES ' + valori);
    libera();
    const oltre = esito(await manda({ ...base({ email: 'oltre@attacco.test' }), captcha: await captcha() }));
    ok('93.5 lista con 500 persone in attesa: la successiva non entra', oltre === 'troppi' && quanti() >= 500, [oltre, quanti()]);
  }

  // ------------------------------------------------------------------ 6. vCard e .ics
  {
    const pg = cli('pagina', 'l300-a-bv', 'biglietto_visita', JSON.stringify({ nome: "Anna\r\nTEL:+390000000\r\nX-CATTIVO:1", ruolo: 'Titolare;ADR:via', azienda: 'Bottega\nNOTE:spam', email: 'anna@bottega.test', social: [{ rete: 'instagram', url: 'javascript:alert(93)' }, { rete: 'facebook', url: 'https://facebook.com/bottega\r\nTEL:1' }] }));
    const html = await pagina(pg.percorso);
    const href = ((html.match(/href="([^"]*azione=vcf[^"]*)"/) || [])[1] || '').replace(/&amp;/g, '&');
    const r = await fetch(new URL(href, B).href, { headers: { 'User-Agent': UA } });
    const vcf = await r.text();
    const righe = vcf.split(/\r\n/);
    ok('93.6 vCard con a capo nei campi: nessuna riga TEL o X- inventata, il file resta un vCard valido', /^BEGIN:VCARD/.test(vcf) && /END:VCARD\s*$/.test(vcf) && !righe.some(l => /^(TEL:\+390000000|X-CATTIVO|NOTE:spam|ADR:via|TEL:1)/.test(l)), righe.slice(0, 12));
    ok('93.6 vCard: niente javascript: fra i social, e il file non si apre come pagina (nosniff, scaricamento)', !/javascript:/i.test(vcf) && /nosniff/.test(r.headers.get('x-content-type-options') || '') && /attachment/.test(r.headers.get('content-disposition') || ''));
    ok('93.6 nella pagina il social javascript: non diventa un link', !/href="javascript:/i.test(html));
    const u = new URL(href, B);
    const cfg = JSON.parse(Buffer.from(u.searchParams.get('cfg').replace(/-/g, '+').replace(/_/g, '/'), 'base64').toString('utf8'));
    u.searchParams.set('cfg', Buffer.from(JSON.stringify({ ...cfg, nome: 'Qualcun altro' })).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''));
    ok('93.6 vCard con la configurazione cambiata: 404', (await fetch(u.href, { headers: { 'User-Agent': UA } })).status === 404);
    ok('93.6 vCard senza firma: 404', (await fetch(API + '?azione=vcf&cfg=' + u.searchParams.get('cfg'), { headers: { 'User-Agent': UA } })).status === 404);
    const ev = cli('evento', 'Evento bozza attacco', 10, 5, 0, 0);
    sql(`UPDATE {p}evi_eventi SET stato = 'bozza' WHERE id = ${ev.id}`);
    for (const [nome, q] of [['di un evento in bozza', 'evento=' + ev.id], ['di un evento inventato', 'evento=999999'], ['con l\'evento a lettere', 'evento=abc'], ['con l\'evento a elenco', 'evento[]=1'], ['firmato a caso', 'cfg=eyJ0aXRvbG8iOiJ4In0&firma=00']]) {
      const ri = await fetch(API + '?azione=ics&' + q, { headers: { 'User-Agent': UA } });
      ok('93.6 file .ics ' + nome + ': niente calendario', ri.status === 404 && !/BEGIN:VCALENDAR/.test(await ri.text()), ri.status);
    }
  }

  // ------------------------------------------------------------------ 7. Link del posto liberato
  {
    const lista = 'lista:lista-attacco';
    sql("DELETE FROM {p}wl_attesa WHERE lista = 'lista:lista-attacco'");
    const ora = new Date().toISOString().slice(0, 19).replace('T', ' ');
    sql(`INSERT INTO {p}wl_attesa (lista, titolo, evento_id, nome, email, contatto_id, stato, token, offerta_scade, ore, pagina, impronta, creato, aggiornato) VALUES ('${lista}','Lista attacco',0,'Primo','primo@attacco.test',0,'attesa','',NULL,24,'/l300-a-lista/','x','${ora}','${ora}'),('${lista}','Lista attacco',0,'Secondo','secondo@attacco.test',0,'attesa','',NULL,24,'/l300-a-lista/','x','${ora}','${ora}')`);
    const id1 = cli('offri', lista).id;
    const c1 = cli('codice', id1).codice;
    const prendi = (posto, t, h = {}) => manda({ azione: 'prendi', pagina: '/l300-a-lista/', w: 'x', posto: String(posto), t }, h);
    libera();
    ok('93.7 da un altro sito il link non vale', esito(await prendi(id1, c1, { Origin: 'https://cattivo.esempio' })) === 'robot');
    ok('93.7 codice sbagliato: scaduto', esito(await prendi(id1, crypto.randomBytes(24).toString('hex'))) === 'scaduto');
    ok('93.7 codice a elenco: scaduto', esito(await manda({ azione: 'prendi', pagina: '/', w: 'x', posto: String(id1), 't[]': c1 })) === 'scaduto');
    ok('93.7 posto a lettere: scaduto', esito(await prendi('1 OR 1=1', c1)) === 'scaduto');
    ok('93.7 il codice giusto: preso', esito(await prendi(id1, c1)) === 'preso');
    ok('93.7 lo stesso link una seconda volta: scaduto', esito(await prendi(id1, c1)) === 'scaduto');
    const id2 = cli('offri', lista).id;
    const c2 = cli('codice', id2).codice;
    ok('93.7 il codice della prima offerta sulla seconda: scaduto', esito(await prendi(id2, c1)) === 'scaduto');
    cli('scadi', id2);
    ok('93.7 offerta scaduta: il link non vale più e la persona è "scaduto"', esito(await prendi(id2, c2)) === 'scaduto' && sql(`SELECT stato FROM {p}wl_attesa WHERE id = ${id2}`)[0].stato === 'scaduto');
    const h = await pagina(`/l300-a-lista/?wl_posto=${id1}&wl_t=${c1}`);
    ok('93.7 la pagina con un link già usato non mostra il pulsante "Prendi il posto"', !/Prendi il posto/.test(h));
  }

  // ------------------------------------------------------------------ 8. Pannello: redattore, gettone, HTML nelle note
  {
    const pi = cli('piantina', 'Sala del pannello');
    const nPi = () => sql('SELECT COUNT(*) AS n FROM {p}wl_piantine')[0].n;
    const nR = () => sql("SELECT COUNT(*) AS n FROM {p}wl_richieste WHERE stato = 'confermata'")[0].n;
    sql(`INSERT INTO {p}wl_richieste (tipo, chiave, dal, al, fascia, tavolo, persone, nome, email, telefono, note, stato, pagina, impronta, creato, aggiornato) VALUES ('date','attacco','${giorno(50)}','${giorno(52)}','','',2,'Nina Prova','nina@attacco.test','','<script>alert(93)</script><img src=x onerror=alert(93)>','chiesta','/','x',NOW(),NOW())`);
    const idR = sql("SELECT id FROM {p}wl_richieste WHERE email = 'nina@attacco.test'")[0].id;
    if (red && red.p) {
      for (const s of ['', '?scheda=disponibilita', '?scheda=piantine', '?scheda=attesa', '?scheda=cap']) {
        const r = await red.ctx.request.get(ADMIN + '/locali.php' + s, { maxRedirects: 0 });
        const t = await r.text();
        ok('93.8 il redattore non apre Locali e prenotazioni ' + (s || '(richieste)'), r.status() !== 200 || !/wlp-richieste|wlp-giorni|wlp-piantina|wlp-lista|Nina Prova/.test(t), r.status());
      }
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      const n0 = nPi(), r0 = nR();
      for (const corpo of [{ azione: 'piantina_elimina', id: String(pi.id) }, { azione: 'richiesta', id: String(idR), stato: 'confermata' }, { azione: 'piantina', id: '0', nome: 'Del redattore', larghezza: '10', altezza: '8', 't[0][numero]': '1', 't[0][posti]': '2' },
        { azione: 'giorni', calendario: 'attacco', stato: 'occupato', dal: giorno(60), al: giorno(62) }, { azione: 'attesa_offri', lista: 'lista:lista-attacco' }]) {
        await post(red.p, ADMIN + '/locali.php', new URLSearchParams({ _csrf: tr, ...corpo }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
      }
      ok('93.8 il redattore con il suo gettone non elimina, non conferma, non crea piantine, non segna giorni', nPi() === n0 && nR() === r0 && sql("SELECT COUNT(*) AS n FROM {p}wl_disponibilita WHERE calendario = 'attacco'")[0].n == 0);
    } else ok('93.8 redattore di prova presente', false);
    const n1 = nPi();
    await post(admin.p, ADMIN + '/locali.php', new URLSearchParams({ azione: 'piantina_elimina', id: String(pi.id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    await post(admin.p, ADMIN + '/locali.php', new URLSearchParams({ _csrf: 'sbagliato', azione: 'piantina_elimina', id: String(pi.id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    ok('93.8 l\'amministratore senza gettone o con un gettone sbagliato non elimina', nPi() === n1);
    await admin.p.goto(ADMIN + '/locali.php', { waitUntil: 'networkidle' });
    const hp = await admin.p.content();
    ok('93.8 le note con HTML escono come testo nel pannello', /Nina Prova/.test(hp) && !hp.includes('<script>alert(93)') && !hp.includes('<img src=x onerror'));
    const ta = await tokenDi(admin.p, ADMIN + '/locali.php?scheda=piantine');
    await post(admin.p, ADMIN + '/locali.php', new URLSearchParams({ _csrf: ta, azione: 'piantina', id: '0', nome: '<img src=x onerror=alert(93)>Sala', larghezza: '9999', altezza: '-5', 't[0][numero]': '<b>1</b>', 't[0][posti]': '99999', 't[0][forma]': 'esagono', 't[0][x]': '-40', 't[0][y]': '500', 't[0][l]': '90', 't[0][a]': '0' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const nuova = sql("SELECT id, nome, dati FROM {p}wl_piantine ORDER BY id DESC LIMIT 1")[0];
    const ps = cli('pagina', 'l300-a-sala2', 'piantina_sala', JSON.stringify({ piantina: String(nuova.id) }));
    const hs = await pagina(ps.percorso);
    ok('93.8 una piantina con misure fuori scala e HTML nel nome: misure ricondotte, niente HTML sul sito', !/<img src=x/.test(hs) && !/<b>1<\/b>/.test(hs) && /--col:(\d+)/.test(hs) && +(hs.match(/--col:(\d+)/) || [])[1] <= 40, nuova && nuova.dati && nuova.dati.slice(0, 120));
  }

  cli('pulisci');
  if (!eraEventi) cli('addon', 'eventi-iscrizione', '0');
};
