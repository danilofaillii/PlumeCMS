// Gruppo 92 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.0.0, i widget per coinvolgere e navigare
// (includes/editor-widget-coinvolgere*.php, includes/coinvolgere-*.php, api/coinvolgere.php, admin/coinvolgere.php).
//  - Voti ripetuti: stesso browser due volte, browser diversi (user agent cambiato) dallo stesso indirizzo oltre il tetto del
//    giorno, X-Forwarded-For inventati, scelte fuori dalle risposte, sondaggio chiuso, configurazione cambiata con la firma vecchia,
//    firmata da un altro sito o per un altro widget, troppo grande; voti a idee non approvate o di un altro widget.
//  - Invii da un altro sito (Origin, Sec-Fetch-Site), ritorno verso un altro sito con il campo pagina, metodi e azioni strani,
//    programmi senza user agent da browser.
//  - Idee con HTML e script (nel sito e nel pannello in testo), email con intestazioni, troppo veloci, campo esca, troppe in
//    un'ora; approvazione e cambi di stato dal redattore (no).
//  - Clic della Raccolta link con voce inventata o configurazione cambiata: non contano.
//  - Video e sottotitoli finti con codice, video da altri siti o con estensioni strane, YouTube finto; link dei pulsanti con
//    schemi pericolosi (javascript:, data:, vbscript:) in Barra, Storie, Video, Raccolta link; nome del pannello con codice;
//    risposte del sondaggio che diventano formule nel CSV.
// Usa prove/coinvolgere300-cli.php. Lascia sul sito le pagine /ca-*/ e qualche voto e idea di prova.
const path = require('path');
const crypto = require('crypto');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const php = (...a) => execFileSync('php', [path.join(__dirname, 'coinvolgere300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const jphp = (...a) => JSON.parse(php(...a));
  const B = BASE.replace(/\/$/, '');
  const ORIG = new URL(B).origin;
  const API = B + '/api/coinvolgere.php';
  const UA = (n = '') => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 Gruppo92' + n;
  const H = (n = '') => ({ 'User-Agent': UA(n), 'Content-Type': 'application/x-www-form-urlencoded', 'Sec-Fetch-Site': 'same-origin', 'Origin': ORIG });
  const esito = (r) => { const l = r.headers.get('location') || ''; const m = l.match(/[?&]wc=([^&#]+)/); return m ? decodeURIComponent(m[1]) : (r.status + ' ' + l); };
  const manda = (body, h = {}, metodo = 'POST') => fetch(API, { method: metodo, body: metodo === 'POST' ? body.toString() : undefined, headers: { ...H(), ...h }, redirect: 'manual' });
  const voti = (re) => { const s = jphp('sondaggi').find(x => re.test(x.domanda)); return s ? s.voti.reduce((a, b) => a + b, 0) : 0; };
  const html = async (slug) => (await fetch(B + '/' + slug + '/', { headers: { 'User-Agent': UA() } })).text();
  /** I campi nascosti di un form dei widget, presi dalla pagina (come un visitatore senza JavaScript). */
  async function campi(slug, azione, n = 0) {
    const h = await html(slug);
    const forme = [...h.matchAll(/<form\b[^>]*>[\s\S]*?<\/form>/g)].map(m => m[0]).filter(f => f.includes('name="azione" value="' + azione + '"'));
    const o = new URLSearchParams();
    for (const m of (forme[n] || '').matchAll(/<input type="hidden" name="([^"]+)" value="([^"]*)"/g)) o.set(m[1], m[2].replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/&#039;/g, "'"));
    return o;
  }

  let D;
  try { D = jphp('prepara'); php('pulisci'); }
  catch (e) { console.log('--  3.0.0, coinvolgere: saltato (prove/coinvolgere300-cli.php non va: ' + e.message.slice(0, 120) + ')'); return; }
  const giro = Date.now().toString(36);
  const DOM = 'Attacco ' + giro + ': quale colore?';
  const reDom = new RegExp('Attacco ' + giro);
  php('pagina-widget', 'ca-sondaggio', 'sondaggio', JSON.stringify({ domanda: DOM, risposte: [{ testo: 'Rosso' }, { testo: 'Verde' }, { testo: '=1+2' }] }));
  php('pagina-widget', 'ca-idee', 'idee_votate', JSON.stringify({ titolo: 'Idee ' + giro }));

  // 0. La strada pulita funziona (altrimenti le prove dopo non dicono niente).
  {
    const o = await campi('ca-sondaggio', 'voto'); o.set('scelta', '0');
    const r = await manda(o);
    ok('3.0.0 coinvolgere: (controllo) un voto giusto senza JavaScript passa e torna alla pagina del widget', esito(r) === 'ok' && voti(reDom) === 1 && (r.headers.get('location') || '').startsWith((new URL(B).pathname.replace(/\/$/, '')) + '/ca-sondaggio/'), [esito(r), r.headers.get('location')]);
  }

  // 1. Voti ripetuti: stesso browser, browser diversi dallo stesso indirizzo, X-Forwarded-For.
  {
    const o = await campi('ca-sondaggio', 'voto'); o.set('scelta', '1');
    const r1 = await manda(o);
    ok('3.0.0 coinvolgere: lo stesso browser (stesso indirizzo e user agent) non vota due volte nello stesso giorno', esito(r1) === 'gia' && voti(reDom) === 1, esito(r1));
    const esiti = [];
    for (let i = 1; i <= 8; i++) esiti.push(esito(await manda(o, { 'User-Agent': UA(' altro-' + i), 'X-Forwarded-For': '198.51.100.' + i, 'X-Real-IP': '198.51.100.' + i, 'Client-IP': '198.51.100.' + i })));
    ok('3.0.0 coinvolgere: con 8 user agent diversi e X-Forwarded-For inventati dallo stesso indirizzo: al massimo 4 voti al giorno', voti(reDom) <= 4 && esiti.filter(e => e === 'gia').length >= 5, [voti(reDom), esiti]);
  }

  // 2. Configurazioni e scelte manomesse.
  {
    const prima = voti(reDom);
    const base = await campi('ca-sondaggio', 'voto');
    const cfg = JSON.parse(Buffer.from(base.get('wc_cfg'), 'base64').toString('utf8'));
    const prove = [];
    const altra = JSON.parse(JSON.stringify(cfg)); altra.k = 'altrowidget' + giro;
    const chiuso = JSON.parse(php('firma', 'sondaggio', JSON.stringify({ ...cfg, c: Math.floor(Date.now() / 1000) - 3600 })));
    const idee = JSON.parse(php('firma', 'idee', JSON.stringify(cfg)));
    const finta = crypto.createHmac('sha256', 'un-altro-sito').update('coinvolgere|sondaggio|' + base.get('wc_cfg')).digest('hex');
    const grande = Buffer.from(JSON.stringify({ ...cfg, r: Array(6).fill('x'.repeat(2000)) })).toString('base64');
    for (const [nome, cambia, atteso] of [
      ['configurazione di un altro widget con la firma vecchia', (o) => o.set('wc_cfg', Buffer.from(JSON.stringify(altra)).toString('base64')), 'robot'],
      ['firma tolta', (o) => o.delete('wc_firma'), 'robot'],
      ['firma di un altro sito (altra chiave segreta)', (o) => o.set('wc_firma', finta), 'robot'],
      ['firma giusta ma per un altro tipo di widget (Idee)', (o) => { o.set('wc_cfg', idee[0]); o.set('wc_firma', idee[1]); }, 'robot'],
      ['configurazione enorme', (o) => o.set('wc_cfg', grande), 'robot'],
      ['sondaggio chiuso (firmato con la chiusura passata)', (o) => { o.set('wc_cfg', chiuso[0]); o.set('wc_firma', chiuso[1]); }, 'chiuso'],
      ['scelta 9 (non esiste)', (o) => o.set('scelta', '9'), ''],
      ['scelta -1', (o) => o.set('scelta', '-1'), ''],
      ['scelta "1 OR 1=1"', (o) => o.set('scelta', '1 OR 1=1'), ''],
      ['scelta come elenco', (o) => { o.delete('scelta'); o.append('scelta[]', '0'); }, ''],
      ['campo esca riempito', (o) => o.set('sito_web', 'http://spam.example'), 'robot'],
    ]) {
      const o = new URLSearchParams(base); o.set('scelta', '0'); cambia(o);
      const r = await manda(o, { 'User-Agent': UA(' manomesso-' + nome.length) });
      const e = esito(r);
      if ((atteso && e !== atteso) || (!atteso && ['ok', 'gia'].includes(e))) prove.push([nome, e]);
    }
    ok('3.0.0 coinvolgere: 11 voti manomessi (firma, altro widget, altro sito, altro tipo, enormi, chiuso, scelte storte, esca) non contano', prove.length === 0 && voti(reDom) === prima, prove);
  }

  // 3. Da un altro sito, ritorni verso fuori, metodi e azioni, programmi.
  {
    const prima = voti(reDom);
    const o = await campi('ca-sondaggio', 'voto'); o.set('scelta', '0');
    const r1 = await manda(o, { 'User-Agent': UA(' fuori1'), Origin: 'https://evil.example', 'Sec-Fetch-Site': 'cross-site' });
    const r2 = await manda(o, { 'User-Agent': UA(' fuori2'), Origin: 'https://evil.example', 'Sec-Fetch-Site': 'cross-site', 'X-Wc': '1' });
    const r3 = await manda(o, { 'User-Agent': UA(' fuori3'), Origin: 'null' });
    ok('3.0.0 coinvolgere: un voto da un altro sito (Origin, Sec-Fetch-Site, Origin null) si rifiuta prima di contare (403 in JSON)', esito(r1) === 'origine' && r2.status === 403 && esito(r3) === 'origine' && voti(reDom) === prima, [esito(r1), r2.status, esito(r3)]);
    const fuori = [];
    for (const pg of ['//evil.example/x', 'https://evil.example/', '/\\evil.example', '/../../etc', '/%0d%0aSet-Cookie:x=1', 'javascript:alert(1)']) {
      const q = new URLSearchParams(o); q.set('pagina', pg); q.set('scelta', 'x');
      const r = await manda(q, { 'User-Agent': UA(' rit') });
      const l = r.headers.get('location') || '';
      if (!/^\/(?!\/)/.test(l) || /evil|\r|\n|Set-Cookie|javascript/i.test(l)) fuori.push([pg, l]);
    }
    ok('3.0.0 coinvolgere: il ritorno dopo l\'invio resta sempre sul sito (6 campi pagina cattivi)', fuori.length === 0, fuori);
    const g = await fetch(API, { headers: { 'User-Agent': UA() } });
    const strana = await manda(new URLSearchParams({ azione: 'cancella_tutto' }));
    const senzaUA = await manda(o, { 'User-Agent': 'curl/8.0' });
    ok('3.0.0 coinvolgere: GET 405, azione inventata 404, un programma senza user agent da browser non vota', g.status === 405 && strana.status === 404 && esito(senzaUA) === 'robot' && voti(reDom) === prima, [g.status, strana.status, esito(senzaUA)]);
  }

  // 4. Idee: HTML e script in testo, email con intestazioni, troppo veloci, esca, troppe.
  {
    php('pulisci');
    const vecchio = (o) => { const c = JSON.parse(Buffer.from(o.get('wc_cfg'), 'base64').toString('utf8')); const f = JSON.parse(php('firma', 'idee', JSON.stringify({ ...c, t: c.t - 60 }))); o.set('wc_cfg', f[0]); o.set('wc_firma', f[1]); return o; };
    const o = vecchio(await campi('ca-idee', 'idea'));
    o.set('titolo', '<script>alert("i' + giro + '")</script><img src=x onerror=alert(1)> Idea ' + giro);
    o.set('testo', '<a href="javascript:alert(2)">clic</a> due righe');
    const r = await manda(o);
    const mia = jphp('idee').find(x => x.titolo.includes('Idea ' + giro));
    ok('3.0.0 coinvolgere: un\'idea con script e HTML entra "Da approvare", salvata com\'è (sarà scritta in testo)', esito(r) === 'ok' && mia && mia.stato === 'attesa', esito(r));
    const prove = [];
    for (const [nome, cambia, atteso] of [
      ['email con un a capo e Bcc', (q) => { q.set('email', 'a@esempio.it\r\nBcc: tutti@esempio.it'); q.set('privacy', '1'); }, 'email'],
      ['email senza la spunta privacy', (q) => { q.set('email', 'senza.privacy@esempio.it'); q.delete('privacy'); }, 'privacy'],
      ['titolo di due lettere', (q) => q.set('titolo', 'ab'), 'titolo'],
      ['campo esca riempito', (q) => q.set('sito_web', 'x'), 'robot'],
    ]) {
      const q = new URLSearchParams(o); q.set('titolo', 'Prova ' + nome); cambia(q);
      const e = esito(await manda(q));
      if (e !== atteso) prove.push([nome, e]);
    }
    const subito = await campi('ca-idee', 'idea'); subito.set('titolo', 'Troppo veloce ' + giro);
    const e2 = esito(await manda(subito));
    if (e2 !== 'robot') prove.push(['inviata subito dopo la pagina (meno di 3 secondi)', e2]);
    ok('3.0.0 coinvolgere: idee con email con intestazioni, senza privacy, titolo corto, esca, troppo veloci: rifiutate', prove.length === 0, prove);
    const es = [];
    for (let i = 0; i < 7; i++) { const q = new URLSearchParams(o); q.set('titolo', 'Raffica ' + i + ' ' + giro); es.push(esito(await manda(q))); }
    ok('3.0.0 coinvolgere: troppe idee in un\'ora dallo stesso indirizzo: "troppi" (al massimo 5)', es.includes('troppi') && jphp('idee').filter(x => x.titolo.includes(giro)).length <= 5, es);
    // Il redattore non approva e non cambia stato.
    const t = await tokenDi(red.p, ADMIN + '/index.php').catch(() => '');
    const rp = await post(red.p, ADMIN + '/coinvolgere.php?scheda=idee', new URLSearchParams({ _csrf: t, azione: 'approva', id: String(mia.id) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const rp2 = await post(red.p, ADMIN + '/coinvolgere.php?scheda=idee', new URLSearchParams({ _csrf: t, azione: 'stato', id: String(mia.id), stato: 'fatto', risposta: '<b>presa</b>' }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const rg = await red.ctx.request.get(ADMIN + '/coinvolgere.php', { maxRedirects: 0 });
    const ancora = jphp('idee').find(x => x.id === mia.id);
    ok('3.0.0 coinvolgere: il redattore non apre Sondaggi e idee, non approva e non cambia stato (l\'idea resta da approvare)', ancora.stato === 'attesa' && ancora.risposta === '' && rg.status() !== 200, [rp.status, rp2.status, rg.status()]);
    // Voto a un'idea non approvata, e a quella di un altro widget.
    const v = await campi('ca-idee', 'idea'); v.set('azione', 'voto_idea'); v.set('idea', String(mia.id));
    const ev = esito(await manda(v, { 'User-Agent': UA(' voto-attesa') }));
    php('approva', mia.id);
    const altra = jphp('idee').find(x => x.chiave !== mia.chiave);
    const v2 = new URLSearchParams(v); v2.set('idea', String(altra ? altra.id : 999999));
    const ev2 = esito(await manda(v2, { 'User-Agent': UA(' voto-altra') }));
    const ok1 = esito(await manda(v, { 'User-Agent': UA(' voto-giusto') }));
    const ok2 = esito(await manda(v, { 'User-Agent': UA(' voto-giusto') }));
    ok('3.0.0 coinvolgere: un voto a un\'idea non approvata o di un altro widget non conta; quella approvata una volta sola', !['ok', 'gia'].includes(ev) && !['ok'].includes(ev2) && ok1 === 'ok' && ok2 === 'gia' && jphp('idee').find(x => x.id === mia.id).voti == 1, [ev, ev2, ok1, ok2]);
    // In testo nel sito e nel pannello.
    const pagina = await html('ca-idee');
    const pan = await admin.ctx.request.get(ADMIN + '/coinvolgere.php?scheda=idee');
    const panHtml = await pan.text();
    ok('3.0.0 coinvolgere: l\'idea con script esce in testo sul sito e nel pannello (niente <script>, niente onerror, niente javascript:)', pagina.includes('Idea ' + giro) && !pagina.includes('<script>alert("i' + giro) && !/<img src=x onerror/i.test(pagina) && !/href="javascript:/i.test(pagina) && !panHtml.includes('<script>alert("i' + giro) && !/<img src=x onerror/i.test(panHtml) && panHtml.includes('&lt;script&gt;'));
  }

  // 5. Clic della Raccolta link.
  {
    php('pagina-widget', 'ca-link', 'raccolta_link', JSON.stringify({ nome: 'Raccolta ' + giro }));
    const h = await html('ca-link');
    const cfg = (h.match(/data-cfg="([^"]+)"/) || [])[1] || '', firma = (h.match(/data-firma="([^"]+)"/) || [])[1] || '';
    const w = ((h.match(/class="wc-rl" id="wc-([a-z0-9]+)"/) || [])[1]) || '';
    const clic = async (o, hh = {}) => (await manda(new URLSearchParams({ azione: 'clic', w, pagina: '/ca-link/', wc_cfg: cfg, wc_firma: firma, ...o }), hh)).status;
    const st = [await clic({ i: '0' }), await clic({ i: '99' }), await clic({ i: '-1' }), await clic({ i: '0', wc_firma: 'a'.repeat(64) }), await clic({ i: '0' }, { Origin: 'https://evil.example', 'Sec-Fetch-Site': 'cross-site' }), await clic({ i: '1' }, { 'User-Agent': 'curl/8' })];
    const c = jphp('clic').find(x => x.nome === 'Raccolta ' + giro);
    ok('3.0.0 coinvolgere: clic della Raccolta link: sempre 204; contano solo quelli giusti (voce inventata, firma storta, altro sito, programma no)', st.every(x => x === 204) && c && c.clic[0] === 1 && (c.clic[1] || 0) === 0 && c.clic.length === 3, [st, c && c.clic]);
  }

  // 6. Video e sottotitoli finti, link pericolosi, nomi con codice.
  {
    const cattivi = ['javascript:alert(1)', ' JaVaScRiPt:alert(1)', 'data:text/html,<script>alert(1)</script>', 'vbscript:msgbox(1)', 'java\tscript:alert(1)', 'javascript&colon;alert(1)'];
    const male = [];
    php('pagina-widget', 'ca-video', 'video_capitoli', JSON.stringify({
      video: '/uploads/wc-prova/pasta.webm', titolo: 'Video ' + giro,
      sottotitoli: 'WEBVTT\n\n00:00.000 --> 00:02.000 <script>x</script>\n<script>alert("v' + giro + '")</script></pre><img src=x onerror=alert(2)>\n',
      pulsanti: cattivi.map((u, i) => ({ da: '0:01', a: '', testo: 'Pulsante ' + i, link: u })),
    }));
    let h = await html('ca-video');
    if (h.includes('<script>alert("v' + giro) || /<img src=x/.test(h) || /<\/pre><img/.test(h)) male.push('sottotitoli con codice');
    if (/href="\s*(java|data:|vbscript)/i.test(h)) male.push('pulsanti a tempo pericolosi');
    for (const v of ['javascript:alert(1)', 'https://evil.example/x.mp4', '/uploads/x.php', '/uploads/../config.mp4', '//evil.example/x.mp4', '/uploads/x.mp4"><script>alert(3)</script>']) {
      php('pagina-widget', 'ca-video2', 'video_capitoli', JSON.stringify({ video: v, titolo: 'Finto' }));
      const x = await html('ca-video2');
      if (/<video[^>]+src="(?!\/uploads\/[\w\/.-]+\.(mp4|webm)")/.test(x) || /alert\(3\)/.test(x)) male.push(['video', v]);
    }
    for (const u of ['https://evil.example/watch?v=aaaaaaaaaaa', 'javascript:alert(1)//youtube.com/watch?v=aaaaaaaaaaa', 'https://youtube.com.evil.example/embed/x']) {
      php('pagina-widget', 'ca-video3', 'video_capitoli', JSON.stringify({ fonte: 'esterno', url: u, titolo: 'Esterno finto' }));
      const x = await html('ca-video3');
      const src = (x.match(/data-src="([^"]+)"/) || [])[1] || '';
      if (src && !/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(src)) male.push(['esterno', u, src]);
    }
    php('pagina-widget', 'ca-link2', 'raccolta_link', JSON.stringify({ nome: 'Link cattivi', link: cattivi.map((u, i) => ({ testo: 'Link ' + i, url: u, icona: '', evidenza: false })), social: [{ rete: 'instagram', url: 'javascript:alert(1)' }] }));
    php('pagina-widget', 'ca-barra', 'barra_alto', JSON.stringify({ messaggi: cattivi.map((u, i) => ({ testo: '<b>Messaggio</b> ' + i, link_testo: 'qui', link: u })), pulsante: 'Vai', pulsante_link: { url: 'javascript:alert(1)', nuova: false } }));
    php('pagina-widget', 'ca-storie', 'storie', JSON.stringify({ storie: cattivi.map((u, i) => ({ titolo: 'S' + i, immagine: 'javascript:alert(1)', testo: '<img src=x onerror=alert(1)>', pulsante: 'Vai', link: u, secondi: 3 })) }));
    php('pagina-widget', 'ca-pannello', 'pannello_laterale', JSON.stringify({ nome: '"><script>alert(4)</script>', disegno: String(D.popup.pannello) }));
    php('pagina-widget', 'ca-obiettivo', 'obiettivo', JSON.stringify({ titolo: '<script>alert(5)</script>', frase: '<img src=x onerror=alert(6)> {mancano}', unita: '<b>x</b>' }));
    for (const slug of ['ca-link2', 'ca-barra', 'ca-storie', 'ca-pannello', 'ca-obiettivo']) {
      const x = await html(slug);
      const corpo = x.slice(x.indexOf('<main'), x.lastIndexOf('</main>'));
      if (/href="\s*(java|data:|vbscript)/i.test(corpo) || /src="javascript/i.test(corpo) || /<script>alert\(|<img[^>]+onerror|<b>Messaggio/.test(corpo)) male.push(['link o codice', slug]);
    }
    ok('3.0.0 coinvolgere: sottotitoli e video finti, YouTube finto, link javascript:/data:/vbscript: in Video, Raccolta, Barra, Storie, nomi con codice: niente esce', male.length === 0, male);
  }

  // 7. Il CSV del sondaggio: una risposta che comincia con = non diventa una formula.
  {
    const o = await campi('ca-sondaggio', 'voto'); o.set('scelta', '2');
    await manda(o, { 'User-Agent': UA(' csv-' + giro) });
    const k = (await html('ca-sondaggio')).match(/data-wc-chiave="([a-z0-9]+)"/)[1];
    const r = await admin.ctx.request.get(ADMIN + '/coinvolgere.php?scheda=sondaggi&csv=' + k);
    const csv = await r.text();
    const rr = await red.ctx.request.get(ADMIN + '/coinvolgere.php?scheda=sondaggi&csv=' + k, { maxRedirects: 0 });
    ok('3.0.0 coinvolgere: nel CSV la risposta "=1+2" esce come testo (\'=1+2) e il redattore non lo scarica', /"'=1\+2"/.test(csv) && !/^"=1/m.test(csv) && rr.status() !== 200, [csv.slice(0, 200), rr.status()]);
  }
  php('pulisci');
};
