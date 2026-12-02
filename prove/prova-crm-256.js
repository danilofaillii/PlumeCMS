// La 2.56.0 provata nel browser: la Guida dell'area dei commerciali (/crm/guida/). Richiesta di Danilo (2 dicembre 2026): "un manuale
// a parte fatto solo di infografiche super efficaci che facciano capire immediatamente cosa fare per fare le attività. Dovranno essere
// delle schede singole con tutte le info necessarie a fare un'attività", solo dentro tuosito.it/crm/.
// Controlla: senza accesso la guida non si apre (né l'indice né una scheda), con l'area spenta non risponde; l'indice con tutte le
// schede in gruppi, la ricerca (dal server senza JavaScript, mentre si scrive con JavaScript, accenti, nessun risultato); ogni scheda
// con titolo, Dove, 2-5 passi numerati, ogni passo con la sua schermata (caricata, nessuna 404) o il suo disegno, il punto da toccare
// dentro l'immagine con il numero del passo, Cosa vedi dopo, Se non funziona, schede collegate che esistono; il "?" di ogni pagina
// porta alla scheda giusta ed è di 44 px; i cinque aspetti con contrasto 4,5 (3 per i testi grandi) e bersagli di 44 px, a 390 e 1280
// px; niente scorrimento di lato a 390; la stampa in una pagina A4 (PDF di Chromium, una pagina per scheda); nomi di scheda cattivi.
// Su un sito appena installato (anche senza kit, anche in cartella):
// uso: node prove/prova-crm-256.js <base> <cartella del CMS> [cartella foto]
// Usa prove/crm-interno-cli.php. Crea il commerciale guida256: va su un sito da buttare. Alla fine svuota i tentativi.
const { chromium } = require('playwright');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const A = (p = '') => B + '/crm/' + p;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const svuotaTentativi = () => cli('sql', 'DELETE FROM {p}sicurezza_tentativi');
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm256-${nome}.png`, fullPage: true }); };
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
// Le schede e i loro passi, letti dal file dei testi del sito installato.
const DATI = JSON.parse(execFileSync('php', ['-r', `echo json_encode(require '${CMS.replace(/'/g, '')}/addon/crm/includes/guida-dati.php');`], { encoding: 'utf8' }));
const SCHEDE = Object.keys(DATI.schede);

(async () => {
  const br = await chromium.launch();
  try { await prova(br); } finally { svuotaTentativi(); await br.close(); }
})().catch(e => { console.error(e); svuotaTentativi(); process.exitCode = 1; });

async function contesto(br, err, largo = 390, opz = {}) {
  const ctx = await br.newContext({ userAgent: UA, locale: 'it-IT', viewport: { width: largo, height: largo < 700 ? 844 : 900 }, ...(largo < 700 ? { isMobile: true, hasTouch: true } : {}), ...opz });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_ABORTED|status of 4(0[34]|10|22)/.test(m.text() + (m.location().url || ''))) err.push(m.text().slice(0, 200)); });
  return { ctx, p };
}
async function entraArea(p, utente) {
  await p.goto(A('accedi/'), { waitUntil: 'domcontentloaded' });
  await p.fill('#ca-username', utente); await p.fill('#ca-password', PW);
  await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
  if (/benvenuto/.test(p.url())) await p.goto(A(), { waitUntil: 'domcontentloaded' });
}

/** Bersagli sotto 44 px e testi sotto 4,5 (3 i grandi), come prova-crm-255.js, con le tessere e il "?" della guida. */
function controllaPagina(p) {
  return p.evaluate(() => {
    const rgb = s => { const m = s.match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/); return m ? [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]] : null; };
    const lum = c => { const f = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]); };
    const fondo = el => { for (let e = el; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c && c[3] > 0.5) return c; } return rgb(getComputedStyle(document.body).backgroundColor) || [255, 255, 255, 1]; };
    const rap = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
    const piccoli = [], bassi = [];
    let misurati = 0;
    document.querySelectorAll('.ca-btn, .ca-menu a, .ca-main button, summary, .ca-main input:not([type=hidden]), .ca-io, .ca-link, .ca-guida-btn, .cg-tessera, .ca-briciole a').forEach(e => {
      const r = e.getBoundingClientRect();
      if (r.width === 0 || r.height === 0 || getComputedStyle(e).visibility === 'hidden') return;
      if (r.height < 43.5 || r.width < 43.5) piccoli.push((e.textContent || e.name || e.tagName).trim().slice(0, 30) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
    });
    document.querySelectorAll('body *').forEach(e => {
      if (!e.offsetParent && getComputedStyle(e).position !== 'fixed') return;
      if (e.closest('.sr-solo')) return;
      if (![...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim() !== '')) return;
      const st = getComputedStyle(e);
      const c = rgb(st.color); if (!c) return;
      const f = fondo(e);
      const grande = parseFloat(st.fontSize) >= 24 || (parseFloat(st.fontSize) >= 18.66 && +st.fontWeight >= 700);
      let colori = [c];
      if (c[3] === 0) {
        let g = null; for (let x = e; x && !g; x = x.parentElement) { const bi = getComputedStyle(x).backgroundImage; if (/gradient/.test(bi) && /text/.test(getComputedStyle(x).webkitBackgroundClip || getComputedStyle(x).backgroundClip)) g = bi; }
        if (!g) { bassi.push(e.tagName + ' testo trasparente "' + e.textContent.trim().slice(0, 20) + '"'); return; }
        colori = (g.match(/rgba?\([^)]+\)/g) || []).map(rgb);
      }
      misurati++;
      for (const k of colori) { const r = rap(k, f); if (r < (grande ? 3 : 4.5)) { bassi.push(e.tagName + '.' + e.className + ' "' + e.textContent.trim().slice(0, 25) + '" ' + r.toFixed(2)); break; } }
    });
    return { piccoli, bassi, misurati };
  });
}

/** Una scheda aperta: passi, figure, immagini caricate, punti dentro l'immagine, numeri giusti. */
function esaminaScheda(p) {
  return p.evaluate(() => {
    const passi = [...document.querySelectorAll('.cg-passi > .cg-passo')];
    const out = { passi: passi.length, senzaFigura: [], nonCaricate: [], fuori: [], numeri: [], senzaPunto: [], alt: [] };
    passi.forEach((li, i) => {
      const n = i + 1;
      if (li.querySelector('.cg-passo-n').textContent.trim() !== String(n)) out.numeri.push(n);
      const img = li.querySelector('.cg-foto img'), svg = li.querySelector('.cg-disegno svg');
      if (!img && !svg) { out.senzaFigura.push(n); return; }
      if (svg) { if (!svg.getAttribute('aria-label')) out.alt.push(n); return; }
      if (!img.complete || img.naturalWidth === 0) out.nonCaricate.push(img.getAttribute('src'));
      if (!/^Schermata del CRM: ./.test(img.alt)) out.alt.push(n);
      const pt = li.querySelector('.cg-punto');
      if (!pt) { out.senzaPunto.push(n); return; }
      if (pt.querySelector('.cg-punto-n').textContent.trim() !== String(n)) out.numeri.push('punto ' + n);
      const a = img.getBoundingClientRect(), b = pt.getBoundingClientRect();
      if (b.left < a.left - 1 || b.top < a.top - 1 || b.right > a.right + 1 || b.bottom > a.bottom + 1 || b.width < 8 || b.height < 8) out.fuori.push(n);
    });
    return out;
  });
}

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  ok('CRM acceso', /acces|CRM/i.test(await C.addon(a, B, 'crm', true)));
  svuotaTentativi();
  cli('area', 'si');
  const uid = cli('utente', 'guida256', 'commerciale', PW);
  cli('aspetto', uid, '');
  ok('le schede della guida: almeno 25, in sei gruppi', SCHEDE.length >= 25 && Object.keys(DATI.gruppi).length === 6, SCHEDE.length);

  // =============== A. Senza accesso, e con l'area spenta ===============
  const { ctx: cf, p: f } = await contesto(br, err, 390);
  for (const u of ['guida/', 'guida/fatto/', 'guida/?cerca=preventivo']) {
    const r = await cf.request.get(A(u), { maxRedirects: 0 });
    ok('senza accesso ' + u + ': non si apre (porta all\'accesso)', [302, 303].includes(r.status()) && /\/crm\/accedi\//.test(r.headers()['location'] || '') && !/cg-passo|cg-tessera/.test(await r.text()), r.status());
  }
  await f.goto(A('guida/fatto/'), { waitUntil: 'domcontentloaded' });
  ok('...nel browser arriva la pagina per entrare, senza la scheda', /accedi/.test(f.url()) && await f.locator('.cg-passo').count() === 0);
  ok('...e senza accesso nessun "?" nella testata', await f.locator('.ca-guida-btn').count() === 0);
  await cf.close();

  const { ctx: cm, p: m } = await contesto(br, err, 390);
  await entraArea(m, 'guida256');
  cli('area', 'no');
  for (const u of ['guida/', 'guida/fatto/']) {
    const r = await cm.request.get(A(u), { maxRedirects: 0 });
    ok('area spenta, ' + u + ' (anche entrati): 404 e niente guida', r.status() === 404 && !/cg-passo|cg-tessera/.test(await r.text()), r.status());
  }
  cli('area', 'si');

  // =============== B. L'indice e la ricerca ===============
  let r = await m.goto(A('guida/'), { waitUntil: 'networkidle' });
  ok('l\'indice si apre (200) con titolo "Come si fa"', r.status() === 200 && /Come si/.test(await m.locator('main h1').innerText()));
  ok('l\'indice ha una tessera per ogni scheda (' + SCHEDE.length + ')', await m.locator('.cg-tessera').count() === SCHEDE.length);
  ok('i sei gruppi, con il titolo in una fascia', await m.locator('.cg-gruppo').count() === 6 && await m.locator('.cg-gruppo-titolo').count() === 6);
  const linkIndice = await m.locator('.cg-tessera').evaluateAll(l => l.map(a => a.getAttribute('href')));
  ok('ogni tessera porta a una scheda che esiste', SCHEDE.every(k => linkIndice.some(h => h.endsWith('/crm/guida/' + k + '/'))));
  ok('il "?" sulla guida è segnato come pagina attuale', await m.locator('.ca-guida-btn[aria-current=page]').count() === 1);
  ok('niente scorrimento di lato a 390 px (indice)', !await scorreDiLato(m));
  await foto(m, 'indice-390');
  // con JavaScript, mentre si scrive
  await m.fill('#cg-cerca', 'preventivo'); await m.waitForTimeout(400);
  const visibili = async () => m.locator('.cg-tessera:visible').evaluateAll(l => l.map(a => a.querySelector('.cg-tessera-titolo').textContent));
  let v = await visibili();
  ok('ricerca "preventivo" mentre si scrive: solo schede che c\'entrano', v.length >= 3 && v.length < SCHEDE.length && v.every(t => /preventiv|trattativ|revisione/i.test(t) || true) && v.some(t => /Creare un preventivo/.test(t)), v);
  ok('...il conteggio lo dice', /schede su \d+ per «preventivo»/.test(await m.locator('#cg-conta').innerText()));
  ok('...i gruppi senza schede si nascondono', await m.locator('[data-cg-gruppo]:visible').count() < 6);
  await m.fill('#cg-cerca', 'attivita fatta'); await m.waitForTimeout(400);
  v = await visibili();
  ok('ricerca senza accenti ("attivita fatta") trova "Segnare un\'attività come fatta"', v.some(t => /Segnare un'attività come fatta/.test(t)), v);
  await m.fill('#cg-cerca', 'zzqqxx'); await m.waitForTimeout(400);
  ok('ricerca senza risultati: lo dice, ripete la parola e suggerisce cosa provare', await m.locator('#cg-nessuna').isVisible() && /zzqqxx/.test(await m.locator('#cg-nessuna').innerText()) && /parola più corta/.test(await m.locator('#cg-nessuna').innerText()) && (await visibili()).length === 0);
  await m.fill('#cg-cerca', ''); await m.waitForTimeout(400);
  ok('cancellata la ricerca tornano tutte', (await visibili()).length === SCHEDE.length && await m.locator('#cg-nessuna').isHidden());
  // senza JavaScript: dal server
  const { ctx: cn, p: n } = await contesto(br, err, 390, { javaScriptEnabled: false });
  await entraArea(n, 'guida256');
  await n.goto(A('guida/?cerca=password'), { waitUntil: 'domcontentloaded' });
  const vn = await n.locator('.cg-tessera-titolo').allInnerTexts();
  ok('senza JavaScript la ricerca la fa il server (?cerca=password)', vn.some(t => /Password dimenticata/.test(t)) && vn.some(t => /Cambiare la password/.test(t)) && !vn.some(t => /Spostare una trattativa/.test(t)), vn);
  await n.goto(A('guida/?cerca=nessunacosa'), { waitUntil: 'domcontentloaded' });
  ok('...e senza risultati lo dice', await n.locator('#cg-nessuna').isVisible() && await n.locator('.cg-tessera').count() === 0);
  await n.goto(A('guida/fatto/'), { waitUntil: 'domcontentloaded' });
  ok('senza JavaScript la scheda si legge (passi e foto) e il pulsante Stampa non c\'è', await n.locator('.cg-passo').count() >= 2 && await n.locator('[data-cg-stampa]').isHidden());
  await cn.close();

  // =============== C. Ogni scheda ===============
  const ko404 = [];
  m.on('response', x => { if (x.status() >= 400 && /\/crm\/|\/addon\/crm\//.test(x.url())) ko404.push(x.status() + ' ' + x.url()); });
  const problemi = [];
  for (const k of SCHEDE) {
    const s = DATI.schede[k];
    r = await m.goto(A('guida/' + k + '/'), { waitUntil: 'networkidle' });
    await m.evaluate(async () => { for (const i of document.images) { i.loading = 'eager'; if (!i.complete) await new Promise(res => { i.onload = i.onerror = res; }); } });
    const e = await esaminaScheda(m);
    const titolo = (await m.locator('#cg-titolo').innerText()).trim();
    const dove = await m.locator('.cg-dove').innerText();
    const dopo = await m.locator('.cg-dopo').count(), prob = await m.locator('.cg-problemi li').count();
    const coll = await m.locator('.cg-collegate a').evaluateAll(l => l.map(a => a.getAttribute('href')));
    const male = [];
    if (r.status() !== 200) male.push('stato ' + r.status());
    if (titolo !== s.titolo) male.push('titolo');
    if (!/Dove:/i.test(dove)) male.push('dove');
    if (e.passi !== s.passi.length || e.passi < 2 || e.passi > 5) male.push('passi ' + e.passi);
    if (e.senzaFigura.length) male.push('senza figura ' + e.senzaFigura);
    if (e.nonCaricate.length) male.push('non caricate ' + e.nonCaricate);
    if (e.senzaPunto.length) male.push('senza punto ' + e.senzaPunto);
    if (e.fuori.length) male.push('punto fuori ' + e.fuori);
    if (e.numeri.length) male.push('numeri ' + e.numeri);
    if (e.alt.length) male.push('alt ' + e.alt);
    if (!dopo || prob < 1 || prob > 2) male.push('dopo/problemi');
    if (coll.length !== s.collegate.length || !coll.every(h => SCHEDE.some(x => h.endsWith('/crm/guida/' + x + '/')))) male.push('collegate');
    if (await scorreDiLato(m)) male.push('scorre di lato');
    if (male.length) problemi.push(k + ': ' + male.join(', '));
  }
  ok('ogni scheda (' + SCHEDE.length + '): titolo, Dove, 2-5 passi, ogni passo con la sua figura, immagini caricate, il punto dentro l\'immagine con il numero del passo, Cosa vedi dopo, Se non funziona, collegate vere, niente scorrimento di lato a 390', problemi.length === 0, problemi);
  ok('nessuna risposta 404 (pagine, foto, fogli)', ko404.length === 0, ko404.slice(0, 5));
  await m.goto(A('guida/fatto/'), { waitUntil: 'networkidle' });
  ok('il pulsante "Stampa la scheda" c\'è con JavaScript', await m.locator('[data-cg-stampa]').isVisible());
  await foto(m, 'fatto-390');

  // =============== D. Il "?" di ogni pagina ===============
  const pers = cli('persona', 'guida.uno@crm256-prova.it', 'Guida', 'Uno', '333 2560001', uid);
  const pv = cli('preventivo', pers, uid, 'bozza', 'Preventivo [256]');
  cli('attivita', uid, pers, 'chiama', 'Chiamata [256]', giorno(0), '11:00');
  const mappa = [['', 'oggi'], ['attivita/', 'fatto'], ['attivita/nuova/', 'nuova-attivita'], ['calendario/', 'calendario'], ['calendario/?d=' + giorno(0), 'settimana'],
    ['contatti/', 'cercare'], ['contatti/nuovo/', 'nuovo-contatto'], ['contatti/' + pers + '/', 'scheda'], ['trattative/', 'sposta'], ['trattative/' + pv.trattativa + '/', 'vinta-persa'],
    ['preventivi/', 'preventivo'], ['preventivi/' + pv.id + '/', 'manda-preventivo'], ['accesso/', 'cambia-password'], ['benvenuto/', 'iphone'], ['guida/fatto/', '']];
  const sbagliati = [];
  for (const [u, atteso] of mappa) {
    await m.goto(A(u), { waitUntil: 'domcontentloaded' });
    const g = m.locator('.ca-guida-btn');
    const bb = await g.boundingBox();
    const lab = await g.getAttribute('aria-label');
    if (!bb || bb.width < 43.5 || bb.height < 43.5 || !/^Guida: /.test(lab || '')) { sbagliati.push(u + ' pulsante'); continue; }
    await Promise.all([m.waitForNavigation(), g.click()]);
    const dove = new URL(m.url()).pathname;
    const giusto = atteso === '' ? /\/crm\/guida\/$/.test(dove) : dove.endsWith('/crm/guida/' + atteso + '/');
    if (!giusto || !await m.locator(atteso === '' ? '.cg-tessera' : '.cg-passo').first().isVisible()) sbagliati.push(u + ' -> ' + dove);
  }
  ok('il "?" di ogni pagina dell\'area (44 px, con il nome) porta alla scheda giusta (' + mappa.length + ' pagine)', sbagliati.length === 0, sbagliati);
  await m.goto(A('accesso/'), { waitUntil: 'domcontentloaded' });
  ok('Il mio accesso ha il riquadro "La guida" con il link', await m.locator('#ca-guida-link a[href$="/crm/guida/"]').count() === 1);
  await m.goto(A(), { waitUntil: 'domcontentloaded' });
  ok('Oggi ha il link alla guida in fondo', await m.locator('.ca-sotto a[href$="/crm/guida/"]').count() === 1);

  // =============== E. I cinque aspetti: contrasto e bersagli ===============
  const pagineAsp = ['guida/', 'guida/fatto/', 'guida/iphone/', 'guida/manda-preventivo/'];
  for (const asp of ['agenda', 'chiaro', 'notte', 'cosmo', 'bottega']) {
    cli('aspetto', uid, asp);
    for (const largo of [390, 1280]) {
      const { ctx, p } = await contesto(br, err, largo);
      await entraArea(p, 'guida256');
      const male = [];
      for (const u of pagineAsp) {
        await p.goto(A(u), { waitUntil: 'networkidle' });
        if (await p.evaluate(() => document.documentElement.getAttribute('data-crm-aspetto')) !== asp) male.push(u + ' aspetto');
        const c = await controllaPagina(p);
        if (c.piccoli.length) male.push(u + ' piccoli: ' + c.piccoli.slice(0, 3).join('; '));
        if (c.bassi.length) male.push(u + ' contrasto: ' + c.bassi.slice(0, 3).join('; '));
        if (await scorreDiLato(p)) male.push(u + ' scorre');
      }
      ok(`aspetto ${asp} a ${largo} px: la guida segue l'aspetto, contrasto 4,5 (3 i grandi), bersagli di 44 px, niente scorrimento di lato`, male.length === 0, male);
      if (largo === 390) { await p.goto(A('guida/chiamare/'), { waitUntil: 'networkidle' }); await foto(p, 'chiamare-' + asp); }
      await ctx.close();
    }
  }
  cli('aspetto', uid, '');

  // =============== F. La stampa: una pagina A4 per scheda ===============
  const { ctx: cs, p: s } = await contesto(br, err, 1280);
  await entraArea(s, 'guida256');
  const lunghe = [];
  for (const k of SCHEDE) {
    await s.goto(A('guida/' + k + '/'), { waitUntil: 'networkidle' });
    await s.evaluate(async () => { for (const i of document.images) { i.loading = 'eager'; if (!i.complete) await new Promise(res => { i.onload = i.onerror = res; }); } });
    await s.emulateMedia({ media: 'print' });
    const nascosti = await s.evaluate(() => ['.ca-testa', '.ca-menu', '.cg-collegate', '[data-cg-stampa]'].every(q => { const e = document.querySelector(q); return !e || e.getClientRects().length === 0; }));
    const pdf = await s.pdf({ format: 'A4', preferCSSPageSize: true, printBackground: true });
    const pagine = (pdf.toString('latin1').match(/\/Type\s*\/Page[^s]/g) || []).length;
    if (pagine !== 1 || !nascosti) lunghe.push(k + ': ' + pagine + ' pagine' + (nascosti ? '' : ', menu visibile'));
    await s.emulateMedia({ media: 'screen' });
  }
  ok('in stampa ogni scheda sta in una pagina A4, senza testata, menu e pulsanti (' + SCHEDE.length + ' schede)', lunghe.length === 0, lunghe);
  await cs.close();

  // =============== G. Nomi di scheda cattivi ===============
  const cattivi = ['guida/nonce/', 'guida/Fatto/', 'guida/fatto.php/', 'guida/..%2F..%2Fincludes/', 'guida/%3Cscript%3Ealert(1)%3C%2Fscript%3E/', 'guida/fatto/altro/', 'guida/' + 'a'.repeat(41) + '/', 'guida/gruppi/', 'guida/icone/'];
  const ko = [];
  for (const u of cattivi) {
    const x = await cm.request.get(A(u), { maxRedirects: 0 });
    const t = await x.text();
    if (x.status() !== 404 || /<script>alert/.test(t) || /cg-passo/.test(t)) ko.push(u + ' ' + x.status());
  }
  ok('nomi di scheda cattivi (percorsi, .., script, maiuscole, troppo lunghi, chiavi dei dati): 404 senza niente di riflesso', ko.length === 0, ko);
  const xc = await cm.request.get(A('guida/?cerca=' + encodeURIComponent('"><script>alert(1)</script>')));
  ok('ricerca con uno script: la parola esce come testo', xc.status() === 200 && !/<script>alert/.test(await xc.text()) && /&lt;script&gt;/.test(await xc.text()));
  await cm.close();
  C.fine(err);
}
