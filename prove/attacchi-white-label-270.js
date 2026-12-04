// Gruppo 86 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.70.0, il white label (Impostazioni > Il tuo marchio).
//  - La pagina dal redattore (aperta e salvata), senza gettone, con il gettone sbagliato, da un'altra origine.
//  - Il logo: PNG con codice PHP in coda, file PHP travestito da PNG, poliglotta GIF/PHP, SVG con script, eventi, foreignObject,
//    link esterni e javascript:, SVG con entità (XXE), file oltre 1 MB, nome del file con un percorso.
//  - Il nome del prodotto e dell'agenzia con HTML, virgolette per uscire dagli attributi, caratteri a 4 byte, a capo; campi a elenco.
//  - Colori assurdi (chiusura dello stile con script, url(), expression, lettere fuori da esadecimale, elenco).
//  - Indirizzi javascript:, data:, con virgolette; email con a capo per aggiungere intestazioni.
//  - Un logo scritto a mano nel database con un percorso fuori da uploads/marchio non si usa mai.
//  - Il blocco "tutto" non sblocca il white label (contratto delle licenze); senza licenza niente si applica.
// Usa prove/marchio-cli.php e la licenza finta di prove/licenze-finte (copiata nel sito e tolta alla fine).
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => execFileSync('php', [path.join(__dirname, 'marchio-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 60000 }).trim();
  const leggi = () => { const t = cli('leggi'); try { return t ? JSON.parse(t) : {}; } catch (e) { return { errore: t }; } };
  const ORIG = { Origin: new URL(BASE).origin, Referer: ADMIN + '/marchio.php' };
  const U = ADMIN + '/marchio.php';
  const pericolo = t => /<script>alert\(270\)|onerror=alert|onmouseover="alert|javascript:alert/i.test(t);
  cli('licenza', 'nessuna'); cli('azzera');
  const salva = async (chi, campi, extra = {}) => {
    const t = extra.token !== undefined ? extra.token : await tokenDi(chi.p, U);
    const r = await chi.ctx.request.post(U, { multipart: Object.assign({ action: 'salva', _csrf: t }, campi), headers: extra.headers || ORIG, maxRedirects: 0 });
    return { status: r.status(), testo: await r.text() };
  };
  const base = { nome: 'Faro Sicuro', agenzia: 'Agenzia', colore: '#0f766e', assistenza_url: 'https://www.agenzia.it', assistenza_email: 'a@agenzia.it', firma_mostra: '1', firma_testo: 'Sito di Agenzia', firma_url: 'https://www.agenzia.it' };

  // 1. chi non può
  {
    if (red && red.p) {
      const r = await red.ctx.request.get(U, { maxRedirects: 0 });
      ok('2.70.0, il redattore non apre Il tuo marchio', r.status() !== 200 || !/mc-modulo/.test(await r.text()), r.status());
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      const rp = await red.ctx.request.post(U, { multipart: Object.assign({ action: 'salva', _csrf: tr }, base, { nome: 'Dal redattore' }), headers: ORIG, maxRedirects: 0 });
      ok('2.70.0, il redattore non salva il marchio (con il suo gettone)', leggi().nome !== 'Dal redattore', rp.status());
      const ra = await red.ctx.request.post(U, { form: { action: 'azzera', _csrf: tr }, headers: ORIG, maxRedirects: 0 });
      ok('2.70.0, il redattore non toglie il marchio', ra.status() !== 302 || !/marchio\.php/.test(ra.headers().location || ''), ra.status());
    }
    const anon = await browser.newContext();
    const ra = await anon.request.get(U, { maxRedirects: 0 });
    ok('2.70.0, senza accesso la pagina rimanda all\'accesso', ra.status() === 302 && /login\.php/.test(ra.headers().location || ''), ra.status());
    const rp = await anon.request.post(U, { multipart: Object.assign({ action: 'salva' }, base, { nome: 'Anonimo' }), headers: ORIG, maxRedirects: 0 });
    ok('2.70.0, senza accesso non si salva', leggi().nome !== 'Anonimo', rp.status());
    await anon.close();
    let r = await salva(admin, Object.assign({}, base, { nome: 'Senza gettone' }), { token: '' });
    ok('2.70.0, senza gettone: rifiutato (403), niente salvato', r.status === 403 && leggi().nome !== 'Senza gettone', r.status);
    r = await salva(admin, Object.assign({}, base, { nome: 'Gettone sbagliato' }), { token: 'a'.repeat(64) });
    ok('2.70.0, gettone sbagliato: rifiutato', r.status === 403 && leggi().nome !== 'Gettone sbagliato', r.status);
    r = await salva(admin, Object.assign({}, base, { nome: 'Altra origine' }), { headers: { Origin: 'https://cattivo.esempio', Referer: 'https://cattivo.esempio/' } });
    ok('2.70.0, da un\'altra origine: rifiutato', r.status === 403 && leggi().nome !== 'Altra origine', r.status);
  }

  // 2. il logo
  {
    const T = fs.mkdtempSync(path.join(os.tmpdir(), 'wl-att-'));
    const png = path.join(T, 'buono.png');
    execFileSync('php', ['-r', '$i=imagecreatetruecolor(40,20);imagepng($i,$argv[1]);', png]);
    const buono = fs.readFileSync(png);
    const prova = async (nome, mime, buffer) => {
      const prima = leggi().logo || '';
      const r = await salva(admin, Object.assign({}, base, { logo: { name: nome, mimeType: mime, buffer } }));
      const dopo = leggi().logo || '';
      const file = dopo ? path.join(DIR, 'uploads', 'marchio', dopo) : '';
      return { r, cambiato: dopo !== prima, dopo, contenuto: file && fs.existsSync(file) ? fs.readFileSync(file, 'utf8') : '' };
    };
    let x = await prova('logo.png', 'image/png', Buffer.concat([buono, Buffer.from('<?php system($_GET["c"]); ?>')]));
    ok('2.70.0, PNG con codice PHP in coda: rifiutato con il motivo', !x.cambiato && /contiene del codice/.test(x.r.testo), x.dopo);
    x = await prova('logo.png', 'image/png', Buffer.from('<?php echo "ciao"; ?>'));
    ok('2.70.0, file PHP travestito da PNG: rifiutato', !x.cambiato && /PNG, JPG, WebP o SVG/.test(x.r.testo), x.dopo);
    x = await prova('logo.gif', 'image/gif', Buffer.from('GIF89a<?php system("id"); ?>'));
    ok('2.70.0, poliglotta GIF/PHP: rifiutato', !x.cambiato, x.dopo);
    x = await prova('../../includes/config.local.php', 'image/png', buono);
    ok('2.70.0, nome del file con un percorso: il logo si salva con un nome a caso in uploads/marchio', x.cambiato && /^logo-[a-f0-9]{16}\.png$/.test(x.dopo), x.dopo);
    const svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="100" height="40" onload="alert(270)"><script>alert(270)</script>'
      + '<foreignObject><iframe src="javascript:alert(270)"/></foreignObject><a xlink:href="javascript:alert(270)"><rect width="10" height="10" onclick="alert(270)"/></a>'
      + '<image href="https://cattivo.esempio/x.png" width="5" height="5"/><rect width="100" height="40" fill="#0f766e" style="background:url(https://cattivo.esempio/t)"/></svg>';
    x = await prova('logo.svg', 'image/svg+xml', Buffer.from(svg));
    ok('2.70.0, SVG con script, eventi, foreignObject, javascript: e link esterni: salvato ripulito', x.cambiato && /\.svg$/.test(x.dopo) && !/<script|onload|onclick|foreignObject|javascript:|cattivo\.esempio/i.test(x.contenuto) && /<rect/.test(x.contenuto), x.contenuto.slice(0, 300));
    x = await prova('logo.svg', 'image/svg+xml', Buffer.from('<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&x;</text></svg>'));
    ok('2.70.0, SVG con entità esterna (XXE): rifiutato, niente /etc/passwd', !x.cambiato && !/root:/.test(x.contenuto), x.dopo);
    x = await prova('logo.svg', 'image/svg+xml', Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"><?php echo 1; ?></svg>'));
    ok('2.70.0, SVG con codice PHP: rifiutato o ripulito, mai codice nel file', !/<\?php/.test(x.contenuto), x.contenuto.slice(0, 120));
    x = await prova('grande.png', 'image/png', Buffer.concat([buono, Buffer.alloc(1100000, 0)]));
    ok('2.70.0, logo oltre 1 MB: rifiutato', !x.cambiato && /pesa troppo/.test(x.r.testo), x.dopo);
    // il file servito: un SVG resta un'immagine (in uploads/ il PHP non gira)
    const ultimo = leggi().logo || '';
    if (ultimo) {
      const r = await admin.ctx.request.get(new URL(BASE).origin + new URL(BASE).pathname.replace(/\/$/, '') + '/uploads/marchio/' + ultimo);
      ok('2.70.0, il logo servito è un\'immagine senza script', r.status() === 200 && !/<script/i.test(await r.text()), r.status());
    }
    fs.rmSync(T, { recursive: true, force: true });
  }

  // 3. nomi, colori, indirizzi, email
  {
    cli('licenza', 'attiva');
    const html = '<script>alert(270)</script><img src=x onerror=alert(270)>';
    let r = await salva(admin, Object.assign({}, base, { nome: 'Faro' + html + ' \u{1F600}\u{1F525}', agenzia: 'Ag" onmouseover="alert(270)', firma_testo: 'Firma' + html }));
    let j = leggi();
    ok('2.70.0, nome e agenzia con HTML e caratteri a 4 byte: salvati come testo senza tag né emoji', !/[<>]/.test(j.nome + j.agenzia + j.firma_testo) && !/[\u{10000}-\u{10FFFF}]/u.test(j.nome) && /^Faro/.test(j.nome), [j.nome, j.agenzia, j.firma_testo]);
    for (const u of ['/index.php', '/informazioni.php', '/marchio.php']) {
      const t = await (await admin.ctx.request.get(ADMIN + u)).text();
      ok('2.70.0, ' + u + ' con nomi cattivi: niente codice nella pagina', !pericolo(t), (t.match(/.{0,60}(alert\(270\)).{0,60}/) || [''])[0]);
    }
    const anon = await browser.newContext();
    const tl = await (await anon.request.get(ADMIN + '/login.php')).text();
    ok('2.70.0, pagina di accesso con nomi cattivi: niente codice', !pericolo(tl));
    const ts = await (await anon.request.get(BASE + '/')).text();
    ok('2.70.0, sito con la frase cattiva: niente codice', !pericolo(ts));
    await anon.close();
    r = await salva(admin, Object.assign({}, base, { nome: 'A\r\nX-Iniettata: 1' }));
    j = leggi();
    ok('2.70.0, nome con a capo: diventa una riga sola', !/[\r\n]/.test(j.nome), j.nome);
    // colori assurdi
    for (const c of ['red;}</style><script>alert(270)</script>', '#12345g', 'expression(alert(270))', 'url(https://cattivo.esempio/x)', '#0f766e;background:url(x)', 'rgb(1,2,3)']) {
      await salva(admin, Object.assign({}, base, { colore: '#0f766e' }));
      r = await salva(admin, Object.assign({}, base, { colore: c }));
      j = leggi();
      ok('2.70.0, colore assurdo "' + c.slice(0, 30) + '": non salvato, errore sotto il campo', j.colore === '#0f766e' && /mc-err-colore/.test(r.testo), j.colore);
    }
    const tc = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, nello stile del marchio solo colori esadecimali', /<style id="marchio-stile">/.test(tc) && !/marchio-stile">[^<]*(url\(|expression|<\/style><script)/.test(tc));
    // indirizzi
    for (const [campo, v] of [['assistenza_url', 'javascript:alert(270)'], ['firma_url', 'javascript:alert(270)'], ['assistenza_url', 'data:text/html,<script>alert(270)</script>'], ['firma_url', 'https://x.it/" onmouseover="alert(270)'], ['assistenza_url', 'https://x.it/<script>']]) {
      await salva(admin, base);
      r = await salva(admin, Object.assign({}, base, { [campo]: v }));
      j = leggi();
      ok('2.70.0, ' + campo + ' = ' + v.slice(0, 28) + ': non salvato', j[campo] === base[campo] && new RegExp('mc-err-' + campo).test(r.testo), j[campo]);
    }
    // email con a capo
    r = await salva(admin, Object.assign({}, base, { assistenza_email: 'a@agenzia.it\r\nBcc: tutti@cattivo.esempio' }));
    j = leggi();
    ok('2.70.0, email con a capo e Bcc: non salvata', j.assistenza_email === 'a@agenzia.it', j.assistenza_email);
    // campi a elenco: niente errore, niente salvato di strano
    const t = await tokenDi(admin.p, U);
    const ra = await admin.ctx.request.post(U, { data: 'action=salva&_csrf=' + t + '&nome[]=x&colore[]=%23ffffff&assistenza_email[]=a@b.it&firma_testo[x]=y', headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, ORIG), maxRedirects: 0 });
    j = leggi();
    ok('2.70.0, campi a elenco: nessun errore del server, i campi a elenco restano vuoti', ra.status() < 500 && j.nome === '' && j.assistenza_email === '' && !/Array/.test(JSON.stringify(j)), [ra.status(), j.nome, j.assistenza_email]);
  }

  // 4. il logo dal database con un percorso; il blocco "tutto"; senza licenza
  {
    await salva(admin, base);
    const j = leggi();
    cli('scrivi', JSON.stringify(Object.assign({}, j, { logo: '../../includes/config.local.php' })));
    let t = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, logo con un percorso scritto nel database: non si usa', !/config\.local/.test(t) && !/class="mc-logo"/.test(t));
    cli('scrivi', JSON.stringify(Object.assign({}, j, { logo: 'logo-0123456789abcdef.php' })));
    t = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, logo con estensione .php nel database: non si usa', !/logo-0123456789abcdef\.php/.test(t));
    cli('licenza', 'attiva', 'tutto');
    t = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, il blocco "tutto" non sblocca il white label', /<strong>plume<\/strong>CMS/.test(t) && !/marchio-stile/.test(t));
    cli('licenza', 'nessuna');
    t = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, senza licenza il marchio salvato non si applica', /<strong>plume<\/strong>CMS/.test(t) && !/Faro Sicuro/.test(t));
    cli('licenza', 'via');
    t = await (await admin.ctx.request.get(ADMIN + '/index.php')).text();
    ok('2.70.0, senza il motore delle licenze il marchio non si applica', /<strong>plume<\/strong>CMS/.test(t) && !/Faro Sicuro/.test(t));
  }
  cli('azzera');
};
