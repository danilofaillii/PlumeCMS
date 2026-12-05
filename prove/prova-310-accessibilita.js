// 3.1.0 (accessibilità e telefono): misura come il rapporto di analisi, nel browser come un visitatore.
// Per ogni tema (anteprima da amministratore, ?preview=1&tema=<slug>, "base" = senza tema) e per ogni pagina (home, contatti,
// servizi, blog, un articolo, la pagina con tutti i widget se c'è: prove/pagina-widget.php):
//   - axe-core (solo strumento della prova, mai nel CMS) a 1280 e a 390 px: zero violazioni critiche e serie; i difetti del
//     rapporto uno per uno (aria-allowed-role, landmark-unique, heading-order, empty-heading, color-contrast) a zero;
//     le altre moderate e minori si elencano;
//   - al telefono (390x844): quota dei bersagli sotto 44x44 px (a, button, input da cliccare; un elemento di 1 px o meno non
//     si conta, come un testo solo per i lettori di schermo; una casella dentro un'etichetta conta con l'etichetta) e, a
//     parte, dei link dentro i paragrafi; quota dei blocchi di testo sotto 16 px; scorrimento di lato (le due quote si
//     controllano sulle pagine del kit, il blog e l'articolo; la pagina con tutti i widget si misura soltanto);
//   - nella pagina Contatti: i campi obbligatori del modulo con aria-required, l'asterisco visibile e la riga
//     "I campi con * sono obbligatori" (anche nei moduli della pagina dei widget, tranne quelli di ricerca; MODULI_PIU=/a/,/b/
//     aggiunge pagine, per esempio degli addon, dove si guardano solo i moduli).
// uso: AXE=<axe.min.js> node prova-310-accessibilita.js <base> <utente> <password> [cartella foto]
//   nell'ambiente: TEMI=base,cosmo,... (predefinito: base,cosmo,aria,bottega e gli otto a colori), PAGINE=home,contatti,...,
//   SOGLIA_PICCOLI=10, SOGLIA_TESTO=15 (in percento), SOLO_MISURE=1 (niente esito, solo i numeri).
const { chromium } = require('playwright');
const [B, UTENTE, PASSWORD, OUT = ''] = process.argv.slice(2);
const AXE = process.env.AXE || '';
let n = 0, ko = 0; const ok = (t, c, extra = '') => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra ? ' ' + (typeof extra === 'string' ? extra : JSON.stringify(extra)).slice(0, 500) : '')); };
const TEMI = (process.env.TEMI || 'base,cosmo,aria,bottega,estate,inverno,autunno,primavera,giallo,rosso,verde,blu').split(',');
const TUTTE = [['home', '/'], ['contatti', '/contatti/'], ['servizi', '/servizi/'], ['blog', '/blog/'], ['articolo', '/benvenuto/'], ['widget', '/tutti-i-widget/']];
// MODULI_PIU=/fai-il-test/x/,/prenota/ aggiunge pagine dove si controllano solo i moduli (gli addon), col primo tema.
for (const u of (process.env.MODULI_PIU || '').split(',').filter(Boolean)) TUTTE.push(['piu' + u.replace(/[^a-z0-9]+/gi, '-'), u]);
const SOGLIA_PICCOLI = Number(process.env.SOGLIA_PICCOLI || 10), SOGLIA_TESTO = Number(process.env.SOGLIA_TESTO || 15);
const REGOLE_RAPPORTO = ['aria-allowed-role', 'landmark-unique', 'heading-order', 'empty-heading', 'color-contrast'];

// Nel browser, al telefono.
function misureTelefono() {
  const W = document.documentElement.clientWidth;
  const visibile = (el) => {
    const s = getComputedStyle(el);
    if (s.display === 'none' || s.visibility === 'hidden') return null;
    const r = el.getBoundingClientRect();
    if (r.width <= 1 || r.height <= 1) return null;
    return r;
  };
  const sel = 'a[href], button, input[type=submit], input[type=button], input[type=reset], input[type=image], input[type=checkbox], input[type=radio], summary';
  let tot = 0, piccoli = 0, totTesto = 0, piccoliTesto = 0; const esempi = [], esempiTesto = [];
  for (const el of document.querySelectorAll(sel)) {
    let r = visibile(el);
    if (!r) continue;
    if (el.matches('input[type=checkbox], input[type=radio]')) { const l = el.closest('label'); if (l) { const rl = visibile(l); if (rl) r = rl; } }
    // Un link dentro un paragrafo di testo (il paragrafo ha altro testo oltre al link): si conta a parte.
    const blocco = el.matches('a') ? el.closest('p, li, td, dd, figcaption, blockquote') : null;
    const nelTesto = !!blocco && !blocco.closest('nav, header, footer, .mn, .menu') && (blocco.textContent || '').trim().length > (el.textContent || '').trim().length + 3;
    const piccolo = r.width < 44 - 0.5 || r.height < 44 - 0.5;
    if (nelTesto) { totTesto++; if (piccolo) piccoliTesto++; continue; }
    tot++;
    if (piccolo) { piccoli++; if (esempi.length < 12) esempi.push((el.className && typeof el.className === 'string' ? '.' + el.className.split(' ')[0] + ' ' : '') + el.tagName.toLowerCase() + ' "' + (el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 25) + '" ' + Math.round(r.width) + 'x' + Math.round(r.height)); }
  }
  // Blocchi di testo: elementi con del testo loro (un nodo di testo figlio non vuoto), visibili.
  let blocchi = 0, sotto16 = 0, sotto14 = 0; const esPiccolo = [];
  for (const el of document.body.querySelectorAll('*')) {
    if (el.closest('script, style, noscript, svg, template, option')) continue;
    let testo = '';
    for (const c of el.childNodes) if (c.nodeType === 3) testo += c.nodeValue;
    testo = testo.trim();
    if (testo.length < 2) continue;
    const r = visibile(el);
    if (!r) continue;
    const fs = parseFloat(getComputedStyle(el).fontSize);
    blocchi++;
    if (fs < 16 - 0.01) { sotto16++; if (esPiccolo.length < 12) esPiccolo.push(el.tagName.toLowerCase() + (el.className && typeof el.className === 'string' ? '.' + el.className.split(' ')[0] : '') + ' ' + fs + 'px "' + testo.slice(0, 20) + '"'); }
    if (fs < 14 - 0.01) sotto14++;
  }
  const larghezza = Math.max(document.documentElement.scrollWidth, document.body.scrollWidth);
  return { W, larghezza, tot, piccoli, totTesto, piccoliTesto, esempi, blocchi, sotto16, sotto14, esPiccolo };
}

// Nel browser: il modulo della pagina con i campi obbligatori segnati.
function controllaModuli() {
  const out = [];
  for (const f of document.querySelectorAll('form:not([role=search])')) {
    const obbl = [...f.querySelectorAll('input[required], select[required], textarea[required]')].filter((c) => c.type !== 'hidden' && c.getBoundingClientRect().width > 0);
    if (!obbl.length) continue;
    const senzaAria = obbl.filter((c) => c.getAttribute('aria-required') !== 'true').map((c) => c.name);
    // L'asterisco: nel testo dell'etichetta o nel contenuto generato (::after) di un suo pezzo.
    const conAsterisco = (c) => {
      if (c.type === 'radio') return true;
      const l = c.closest('label') || (c.id && document.querySelector('label[for="' + c.id + '"]'));
      if (!l) return false;
      if (/\*/.test(l.textContent)) return true;
      for (const x of [l, ...l.querySelectorAll('*')]) for (const p of ['::before', '::after']) if (/\*/.test(getComputedStyle(x, p).content || '')) return true;
      return false;
    };
    const senzaSegno = obbl.filter((c) => !conAsterisco(c)).map((c) => c.name);
    // La riga serve quando c'è un asterisco da spiegare: un modulo con solo scelte a pallino (un sondaggio) non la ha.
    const nota = obbl.every((c) => c.type === 'radio') || /I campi con \* sono obbligatori/.test(f.textContent);
    const w = f.closest('.ed-widget');
    out.push({ dove: w ? [...w.classList].find((c) => c.startsWith('ed-w-')) : (f.className || f.id || 'form'), campi: obbl.length, senzaAria, senzaSegno, nota });
  }
  return out;
}

(async () => {
  if (!AXE) { console.log('manca AXE=<percorso di axe.min.js>'); process.exit(2); }
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, bypassCSP: true });
  const p = await ctx.newPage();
  const errori = []; p.on('pageerror', (e) => errori.push(e.message));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('accesso al pannello', !p.url().includes('login.php'), p.url());
  const conWidget = (await p.request.get(B + '/tutti-i-widget/')).status() === 200;
  if (!conWidget) console.log('--  la pagina /tutti-i-widget/ non c\'è: si salta (prove/pagina-widget.php la crea)');
  const PAGINE = TUTTE.filter(([nome]) => (nome !== 'widget' || conWidget) && (!process.env.PAGINE || process.env.PAGINE.split(',').includes(nome)));
  const somma = { tot: 0, piccoli: 0, totTesto: 0, piccoliTesto: 0, blocchi: 0, sotto16: 0 };
  const moderate = {};
  for (const tema of TEMI) {
    for (const [nome, percorso] of PAGINE) {
      const url = B + percorso + (percorso.includes('?') ? '&' : '?') + 'preview=1&tema=' + tema;
      const quale = `${tema} ${nome}`;
      for (const larg of [1280, 390]) {
        await p.setViewportSize({ width: larg, height: larg === 390 ? 844 : 900 });
        const r = await p.goto(url, { waitUntil: 'networkidle' });
        if (!r || r.status() !== 200) { ok(`${quale} ${larg}: la pagina si apre`, false, r ? r.status() : 'nessuna risposta'); continue; }
        await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((f) => setTimeout(f, 30)); } window.scrollTo(0, 0); });
        await p.waitForTimeout(400);
        if (nome.startsWith('piu')) {
          // solo i moduli, al computer e col primo tema
          if (larg === 1280 && tema === TEMI[0]) for (const x of await p.evaluate(controllaModuli)) {
            ok(`${quale}: campi obbligatori con aria-required (${x.dove})`, x.senzaAria.length === 0, x.senzaAria);
            ok(`${quale}: campi obbligatori con l'asterisco visibile (${x.dove})`, x.senzaSegno.length === 0, x.senzaSegno);
            ok(`${quale}: riga "I campi con * sono obbligatori" (${x.dove})`, x.nota);
          }
          continue;
        }
        if (!await p.evaluate(() => !!window.axe)) await p.addScriptTag({ path: AXE });
        const ax = await p.evaluate(async () => {
          const r = await axe.run(document, { resultTypes: ['violations'] });
          return r.violations.map((v) => ({ id: v.id, impact: v.impact, n: v.nodes.length, es: v.nodes.slice(0, v.id === 'color-contrast' ? 60 : 3).map((x) => x.target.join(' ').split(' > ').slice(-2).join(' > ') + (x.any[0] && x.any[0].data && x.any[0].data.contrastRatio ? ' ' + x.any[0].data.contrastRatio + ' ' + x.any[0].data.fgColor + '/' + x.any[0].data.bgColor : '')) }));
        });
        const gravi = ax.filter((v) => v.impact === 'critical' || v.impact === 'serious');
        if (!process.env.SOLO_MISURE) ok(`${quale} ${larg}: axe senza violazioni critiche e serie`, gravi.length === 0, gravi);
        for (const id of REGOLE_RAPPORTO) {
          const v = ax.find((x) => x.id === id);
          if (!process.env.SOLO_MISURE) ok(`${quale} ${larg}: ${id} a zero`, !v, v || '');
          else if (v) console.log(`--  ${quale} ${larg}: ${id} ${v.n}`, JSON.stringify(v.es).slice(0, 300));
        }
        for (const v of ax.filter((x) => (x.impact === 'moderate' || x.impact === 'minor') && !REGOLE_RAPPORTO.includes(x.id))) { moderate[v.id] = (moderate[v.id] || 0) + v.n; }
        if (larg === 390) {
          const m = await p.evaluate(misureTelefono);
          // Le quote valgono per le pagine del kit, il blog e l'articolo; la pagina con tutti i widget si misura e basta.
          if (nome !== 'widget') for (const k of Object.keys(somma)) somma[k] += m[k];
          const qP = m.tot ? Math.round(1000 * m.piccoli / m.tot) / 10 : 0, qT = m.blocchi ? Math.round(1000 * m.sotto16 / m.blocchi) / 10 : 0;
          console.log(`--  ${quale} 390: bersagli piccoli ${m.piccoli}/${m.tot} (${qP}%), link nei paragrafi ${m.piccoliTesto}/${m.totTesto}, testo sotto 16 px ${m.sotto16}/${m.blocchi} (${qT}%), sotto 14 px ${m.sotto14}`);
          if (process.env.DETTAGLI) console.log('    ', JSON.stringify(m.esempi), JSON.stringify(m.esPiccolo));
          if (!process.env.SOLO_MISURE) {
            ok(`${quale} 390: niente scorrimento di lato`, m.larghezza <= m.W + 1, `${m.larghezza} su ${m.W}`);
            if (nome !== 'widget') {
              ok(`${quale} 390: bersagli sotto 44x44 px meno del ${SOGLIA_PICCOLI}%`, qP < SOGLIA_PICCOLI, `${qP}% ` + JSON.stringify(m.esempi));
              ok(`${quale} 390: testo sotto 16 px meno del ${SOGLIA_TESTO}%`, qT < SOGLIA_TESTO, `${qT}% ` + JSON.stringify(m.esPiccolo));
            }
          } else if (m.larghezza > m.W + 1) console.log(`--  ${quale} 390: scorrimento di lato ${m.larghezza} su ${m.W}`);
          if (OUT && nome === 'home') await p.screenshot({ path: `${OUT}/a11y-${tema}-${nome}-390.png`, fullPage: true });
        }
        if ((nome === 'contatti' || nome === 'widget') && larg === 1280 && tema === TEMI[0]) {
          const f = await p.evaluate(controllaModuli);
          if (!process.env.SOLO_MISURE) {
            if (nome === 'contatti') ok(`${quale}: c'è un modulo con campi obbligatori`, f.length > 0);
            else console.log(`--  ${quale}: ${f.length} moduli con campi obbligatori`);
            for (const x of f) {
              ok(`${quale}: campi obbligatori con aria-required (${x.dove})`, x.senzaAria.length === 0, x.senzaAria);
              ok(`${quale}: campi obbligatori con l'asterisco visibile (${x.dove})`, x.senzaSegno.length === 0, x.senzaSegno);
              ok(`${quale}: riga "I campi con * sono obbligatori" (${x.dove})`, x.nota);
            }
          } else console.log(`--  ${quale}: moduli`, JSON.stringify(f));
        }
      }
    }
  }
  const qP = somma.tot ? Math.round(1000 * somma.piccoli / somma.tot) / 10 : 0, qT = somma.blocchi ? Math.round(1000 * somma.sotto16 / somma.blocchi) / 10 : 0;
  console.log(`--  in tutto 390 (senza la pagina dei widget): bersagli piccoli ${somma.piccoli}/${somma.tot} (${qP}%), link nei paragrafi ${somma.piccoliTesto}/${somma.totTesto}, testo sotto 16 px ${somma.sotto16}/${somma.blocchi} (${qT}%)`);
  console.log('--  violazioni moderate e minori (fuori dal rapporto), elementi:', JSON.stringify(moderate));
  ok('nessun errore JavaScript', errori.length === 0, errori.slice(0, 5));
  await br.close();
  console.log(`${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
