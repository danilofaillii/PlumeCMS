// Gruppo 96 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.1.0, i dati dell'attività (pacchetto B).
//  - Impostazioni > Dati dell'attività (admin/attivita.php): HTML e script in ogni campo, campi a elenco, valori lunghissimi,
//    link alla mappa con schemi pericolosi (javascript:, data:, http) o di un altro sito (anche travestito con user@host),
//    link di prenotazione pericolosi, pagine privacy e cookie in bozza o inesistenti, metodi di pagamento inventati.
//    Niente esce senza escape: né nella riga in fondo al sito, né nei dati per Google (JSON-LD), né nel pannello.
//  - Le richieste senza gettone, con il gettone sbagliato, da un'altra origine e dal redattore non cambiano niente.
//  - Valori cattivi scritti direttamente nel database (come da una copia o da un import) escono ripuliti.
// Usa prove/attivita-cli.php e prove/settings-cli.php. Alla fine rimette i dati dell'attività vuoti (attivita-cli.php azzera).
const path = require('path');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (f, ...a) => execFileSync('php', [path.join(__dirname, f), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const js = (...a) => { try { return JSON.parse(php('attivita-cli.php', ...a)); } catch (e) { return {}; } };
  if (!require('fs').existsSync(path.join(DIR, 'includes', 'attivita-dati.php'))) { console.log('--  3.1.0, dati dell\'attività: saltato (includes/attivita-dati.php non c\'è)'); return; }
  const AT = ADMIN + '/attivita.php';
  const HOME = BASE.replace(/\/$/, '') + '/';
  const ORIG = { Origin: new URL(BASE).origin, Referer: AT, 'Content-Type': 'application/x-www-form-urlencoded' };
  const pagina = async (u = HOME) => { const r = await fetch(u, { headers: { 'User-Agent': 'Mozilla/5.0 Gruppo96', 'Cache-Control': 'no-cache' } }); return await r.text(); };
  const riga = h => { const m = h.match(/<div class="attivita-piede"[\s\S]*?<\/address><\/div>/); return m ? m[0] : ''; };
  const jsonld = h => [...h.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => m[1]).join('\n');
  // Il modulo completo, con i valori dati sopra quelli di partenza.
  const modulo = (t, extra = {}) => {
    const base = { nome: 'Bottega Rossi', ragione: 'Bottega Rossi srl', piva: '01234567890', via: 'Via Roma 12', cap: '40121', citta: '', provincia: 'BO', telefono: '+39 051 123456', email: 'info@bottegarossi.it', piede: '1', ...extra };
    const q = new URLSearchParams({ _csrf: t, azione: 'salva' });
    for (const [k, v] of Object.entries(base)) {
      if (Array.isArray(v)) v.forEach(x => q.append('at[' + k + '][]', x)); else q.append('at[' + k + ']', v);
    }
    return q.toString();
  };
  const CATTIVO = '<script>alert(310)</script>';
  const IMG = '"><img src=x onerror=alert(310)>';

  js('azzera');
  const t = await tokenDi(admin.p, AT);
  if (!t) { ok('3.1.0, dati dell\'attività: la pagina del pannello si apre con il gettone', false, AT); return; }

  // 1. HTML e script in tutti i campi di testo (senza sede: i dati vanno nell'Organizzazione).
  await post(admin.p, AT, modulo(t, { nome: 'Bottega ' + CATTIVO, ragione: 'Rossi ' + IMG, via: 'Via ' + CATTIVO + ' 1', cf: CATTIVO, rea: IMG, pec: 'x' + IMG + '@pec.it',
    telefono: '051 ' + CATTIVO, email: 'a' + IMG + '@b.it', pagamenti_altro: IMG, pagamenti: ['contanti', '<b>inventato</b>', 'carte'] }), ORIG);
  let h = await pagina();
  const r1 = riga(h), j1 = jsonld(h);
  ok('3.1.0, dati dell\'attività: HTML nei campi non esce vivo nella riga in fondo', !/<script>alert\(310\)|onerror=alert\(310\)|<img src=x/i.test(r1), r1.slice(0, 300));
  ok('3.1.0, dati dell\'attività: HTML nei campi non esce vivo nel JSON-LD', !/<script>alert|<\/script|<img src=x/i.test(j1), j1.slice(0, 300));
  ok('3.1.0, dati dell\'attività: in tutta la pagina nessuno script iniettato', !/<script>alert\(310\)/.test(h) && !/<img src=x onerror/i.test(h));
  const d1 = js('dati');
  ok('3.1.0, dati dell\'attività: un pagamento inventato non si salva', JSON.stringify(d1.pagamenti) === JSON.stringify(['contanti', 'carte']), d1.pagamenti);
  ok('3.1.0, dati dell\'attività: codice fiscale, REA e PEC con HTML non si salvano', d1.cf === '' && d1.rea === '' && d1.pec === '', [d1.cf, d1.rea, d1.pec]);
  await admin.p.goto(AT, { waitUntil: 'networkidle' });
  const hp = await admin.p.content();
  ok('3.1.0, dati dell\'attività: nel pannello niente HTML vivo (anteprima e campi)', !/<script>alert\(310\)/.test(hp) && !/<img src="?x"? onerror/i.test(hp));

  // 2. Link alla mappa (senza sede: profilo Google dell'Organizzazione) e di prenotazione pericolosi.
  for (const [nome, u, perPrenota] of [
    ['javascript:', 'javascript:alert(310)', true],
    ['JavaScript: con maiuscole e spazi', ' JaVaScRiPt:alert(310)', true],
    ['data:', 'data:text/html;base64,PHNjcmlwdD5hbGVydCgzMTApPC9zY3JpcHQ+', true],
    ['http senza s', 'http://www.google.com/maps?q=Bologna', true],
    ['un altro sito', 'https://cattivo.esempio/maps', false],
    ['un altro sito travestito (google.com@)', 'https://google.com@cattivo.esempio/maps', false],
    ['un altro sito che finisce come Google', 'https://cattivogoogle.com/maps', false],
    ['virgolette dentro', 'https://www.google.com/maps?q="><script>alert(310)</script>', true],
  ]) {
    js('azzera');
    // La prenotazione può stare su un altro sito (un servizio di prenotazioni): lì contano solo gli schemi pericolosi.
    await post(admin.p, AT, modulo(t, { mappa: u, prenota: 'online', prenota_url: u }), ORIG);
    const org = js('org'), d = js('dati');
    h = await pagina();
    const r = riga(h);
    ok('3.1.0, dati dell\'attività: link alla mappa ' + nome + ' rifiutato', !String(org.p_google || '').includes(u.trim()) && !/href="\s*(javascript|data|http:)/i.test(r) && !/cattivo/.test(r), [org.p_google, r.match(/ap-mappa[^>]*>[^<]*<a[^>]*/)]);
    if (perPrenota) ok('3.1.0, dati dell\'attività: link di prenotazione ' + nome + ' rifiutato', d.prenota_url === '' && !/(javascript|data):/i.test(jsonld(h)), d.prenota_url);
  }
  // Il link di prenotazione a un percorso con // (verso un altro sito) non passa.
  js('azzera');
  await post(admin.p, AT, modulo(t, { prenota: 'online', prenota_url: '//cattivo.esempio/prenota' }), ORIG);
  ok('3.1.0, dati dell\'attività: link di prenotazione //altro-sito rifiutato', js('dati').prenota_url === '', js('dati').prenota_url);
  await post(admin.p, AT, modulo(t, { prenota: 'online', prenota_url: 'https://prenota.esempio/bottega-rossi' }), ORIG);
  ok('3.1.0, dati dell\'attività: un link di prenotazione https di un servizio esterno invece si salva (controllo che il modulo funzioni)', js('dati').prenota_url === 'https://prenota.esempio/bottega-rossi', js('dati').prenota_url);
  await post(admin.p, AT, modulo(t, { prenota: '<b>x</b>' }), ORIG);
  ok('3.1.0, dati dell\'attività: modo di prenotazione inventato non si salva', js('dati').prenota === '', js('dati').prenota);

  // 3. Campi a elenco e valori lunghissimi: niente errore, niente si rompe.
  {
    const q = new URLSearchParams({ _csrf: t, azione: 'salva' });
    q.append('at[nome][]', 'Bottega'); q.append('at[piva][]', '01234567890'); q.append('at[mappa][]', 'javascript:alert(310)'); q.append('at[prenota][]', 'online');
    q.append('at[privacy_pagina][]', '1'); q.append('at[piede][x]', '1');
    const r = await post(admin.p, AT, q.toString(), ORIG);
    h = await pagina();
    ok('3.1.0, dati dell\'attività: campi a elenco senza errore 500 e senza javascript:', r.status !== 500 && !/javascript:/i.test(riga(h)), r.status);
    const lungo = 'A'.repeat(20000);
    const r2 = await post(admin.p, AT, modulo(t, { nome: lungo, ragione: lungo, via: lungo, pagamenti_altro: lungo, telefono: '1'.repeat(5000) }), ORIG);
    const q2 = js('quadro');
    ok('3.1.0, dati dell\'attività: valori lunghissimi tagliati (niente errore)', r2.status !== 500 && String(q2.ragione || '').length <= 160 && String(q2.nome || '').length <= 160, [r2.status, String(q2.ragione || '').length]);
    const r3 = await post(admin.p, AT, '_csrf=' + encodeURIComponent(t) + '&azione[]=salva', ORIG);
    ok('3.1.0, dati dell\'attività: azione a elenco senza errore 500', r3.status !== 500, r3.status);
  }

  // 4. Pagine privacy e cookie: una bozza o un numero inventato non diventano un link.
  js('azzera');
  const t2 = await tokenDi(admin.p, AT);
  await post(admin.p, AT, new URLSearchParams({ _csrf: t2, azione: 'crea_cookie' }).toString(), ORIG);
  const bozza = (js('sql', "SELECT id FROM {p}pages WHERE slug LIKE 'cookie-policy%' AND status <> 'published' ORDER BY id DESC LIMIT 1")[0] || {}).id;
  await post(admin.p, AT, modulo(t2, { cookie_pagina: String(bozza || 0), privacy_pagina: '999999' }), ORIG);
  h = await pagina();
  ok('3.1.0, dati dell\'attività: l\'informativa sui cookie in bozza non compare come link', !!bozza && !/ap-cookie/.test(riga(h)), [bozza, riga(h).slice(0, 200)]);
  ok('3.1.0, dati dell\'attività: una pagina privacy inesistente non compare come link', !/ap-privacy/.test(riga(h)));
  // Due "Crea" di fila non fanno due informative.
  await post(admin.p, AT, new URLSearchParams({ _csrf: t2, azione: 'crea_cookie' }).toString(), ORIG);
  const quante = js('sql', "SELECT COUNT(*) AS n FROM {p}pages WHERE slug LIKE 'cookie-policy%'")[0] || {};
  ok('3.1.0, dati dell\'attività: "Crea l\'informativa" due volte ne crea una sola', Number(quante.n) === 1, quante);

  // 5. Senza permesso niente cambia: senza gettone, gettone sbagliato, altra origine, redattore, GET.
  js('azzera');
  const firma = () => php('settings-cli.php', 'leggi', 'attivita_dati') + '|' + JSON.stringify(js('org'));
  const prima = firma();
  const t3 = await tokenDi(admin.p, AT);
  const senza = modulo('').replace(/^_csrf=&/, '');
  const ra = await post(admin.p, AT, senza.replace('Bottega+Rossi', 'Senza+Gettone'), ORIG);
  ok('3.1.0, dati dell\'attività: senza gettone niente si salva', firma() === prima, ra.status);
  const rb = await post(admin.p, AT, modulo('sbagliato', { nome: 'Gettone Sbagliato' }), ORIG);
  ok('3.1.0, dati dell\'attività: con il gettone sbagliato niente si salva', firma() === prima, rb.status);
  const rc = await admin.ctx.request.post(AT, { form: Object.fromEntries(new URLSearchParams(modulo(t3, { nome: 'Altra Origine' }))), headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' }, maxRedirects: 0 });
  ok('3.1.0, dati dell\'attività: da un\'altra origine niente si salva', firma() === prima, rc.status());
  const rd = await admin.ctx.request.get(AT + '?azione=salva&at[nome]=Da+GET&at[piva]=01234567890', { maxRedirects: 0 });
  ok('3.1.0, dati dell\'attività: con una GET niente si salva', firma() === prima, rd.status());
  for (const az of ['nome_titolo', 'social_aggiungi']) {
    const re = await post(admin.p, AT, new URLSearchParams({ azione: az, nome: 'X' }).toString(), ORIG);
    ok('3.1.0, dati dell\'attività: "' + az + '" senza gettone non cambia niente', firma() === prima, re.status);
  }
  const rn = await post(admin.p, AT, new URLSearchParams({ _csrf: t3, azione: 'nome_titolo', nome: 'Nome ' + CATTIVO }).toString(), ORIG);
  ok('3.1.0, dati dell\'attività: "Usa come nome" con un nome diverso dalla proposta non si salva', !/alert\(310\)/.test(JSON.stringify(js('org'))), rn.status);
  if (red && red.p) {
    const rg = await red.ctx.request.get(AT, { maxRedirects: 0 });
    ok('3.1.0, dati dell\'attività: il redattore non apre la pagina', rg.status() !== 200 || !/id="at-modulo"/.test(await rg.text()), rg.status());
    const tr = await tokenDi(red.p, ADMIN + '/index.php');
    for (const [nome, corpo] of [['salva', modulo(tr, { nome: 'Redattore', piva: '09876543210' })], ['crea_cookie', new URLSearchParams({ _csrf: tr, azione: 'crea_cookie' }).toString()],
      ['social_aggiungi', new URLSearchParams({ _csrf: tr, azione: 'social_aggiungi' }).toString()]]) {
      const rr = await post(red.p, AT, corpo, ORIG);
      const n = (js('sql', "SELECT COUNT(*) AS n FROM {p}pages WHERE slug LIKE 'cookie-policy%'")[0] || {}).n;
      ok('3.1.0, dati dell\'attività: il redattore non può "' + nome + '"', firma() === prima && Number(n) === 0, rr.status);
    }
    const rm = await red.ctx.request.get(ADMIN + '/index.php');
    ok('3.1.0, dati dell\'attività: il redattore non vede la voce del menu', !/href="attivita\.php"/.test(await rm.text()));
  } else console.log('--  3.1.0, dati dell\'attività, redattore: saltato (nessun redattore di prova)');

  // 6. Valori cattivi scritti a mano nel database (copia, import): escono ripuliti.
  js('azzera');
  php('attivita-cli.php', 'org-salva', JSON.stringify({ nome_legale: 'Rossi ' + CATTIVO, piva: 'IT01234567890', indirizzo: 'Via ' + IMG, telefono: '051"onclick="alert(310)', email: 'x@y.it', p_google: 'javascript:alert(310)' }));
  php('settings-cli.php', 'scrivi', 'attivita_dati', JSON.stringify({ cf: '<b>', rea: CATTIVO, pec: 'a"b@c.it', pagamenti: ['contanti', CATTIVO], pagamenti_altro: CATTIVO, prenota: 'online', prenota_url: 'javascript:alert(310)', privacy_pagina: 'x', cookie_pagina: [1], piede: 1 }));
  php('attivita-cli.php', 'quadro');
  h = await pagina();
  const r6 = riga(h), j6 = jsonld(h);
  ok('3.1.0, dati dell\'attività: dati cattivi nel database escono con l\'escape nella riga', r6 !== '' && !/<script>alert|<img src=x|onclick="alert/i.test(r6) && !/href="javascript/i.test(r6), r6.slice(0, 300));
  ok('3.1.0, dati dell\'attività: dati cattivi nel database non entrano vivi nel JSON-LD', !/<script>alert|<\/script|<img src=x|javascript:/i.test(j6), j6.slice(0, 300));
  await admin.p.goto(AT, { waitUntil: 'networkidle' });
  const hp6 = await admin.p.content();
  ok('3.1.0, dati dell\'attività: dati cattivi nel database escono con l\'escape nel pannello', !/<script>alert\(310\)/.test(hp6) && !/<img src="?x"? onerror/i.test(hp6));
  await admin.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' });
  ok('3.1.0, dati dell\'attività: la dashboard si apre con i dati cattivi', !/<script>alert\(310\)/.test(await admin.p.content()));

  js('azzera');
};
