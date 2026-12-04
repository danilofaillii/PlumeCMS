// La 2.55.0 provata nel browser: i cinque aspetti dell'area dei commerciali (/crm/) e il calendario del mese. Richiesta di Danilo
// (2 dicembre 2026): "Procedi inserendo tutte le grafiche. Per default metti l'agenda a contrasto, ma permetti a ogni utente di
// impostare come default quella che preferiscono. Aggiungi un calendario che indichi gli appuntamenti già passati e quelli futuri.
// Cliccando sulla data del calendario dovranno vedersi i dettagli di quella giornata."
// Controlla: il predefinito (Agenda a contrasto, anche per il sito), la scelta di un utente che resta sua (con e senza JavaScript) e
// non tocca gli altri, valori falsi rifiutati, il predefinito del sito scelto dall'amministratore; ogni pagina dell'area nei cinque
// aspetti a 390 e 1280 px (e a 1024 per il menu): niente scorrimento di lato, bersagli di 44 px, contrasto 4,5 (3 per i testi grandi),
// il menu dove lo vuole l'aspetto, fuoco visibile, meno movimento; il calendario con passati, futuri e fatti distinti anche dal segno,
// oggi segnato, il clic sul giorno con i dettagli (senza ricaricare, e senza JavaScript con il link), Fatto dal giorno, le voci di
// un altro commerciale fuori, le Prenotazioni accese senza doppioni; il segnaposto del prezzo del preventivo intero al telefono.
// Su un sito appena installato (anche senza kit, anche in cartella):
// uso: node prove/prova-crm-255.js <base> <cartella del CMS> [cartella foto]
// Usa prove/crm-interno-cli.php. Lascia dati di prova (@crm255-prova.it): va su un sito da buttare. Alla fine svuota i tentativi.
const { chromium } = require('playwright');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, FOTO = ''] = process.argv.slice(2);
const PW = 'Commerciale-Prova-2026';
const A = (p = '') => B + '/crm/' + p;
const P = (p, q = '') => B + '/admin/addon-pagina.php?a=crm&p=' + p + q;
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const msg = async p => (await p.locator('.ca-msg').first().innerText().catch(() => '')).trim();
const scorreDiLato = p => p.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
const giorno = d => { const x = new Date(Date.now() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
const svuotaTentativi = () => cli('sql', 'DELETE FROM {p}sicurezza_tentativi');
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/crm255-${nome}.png`, fullPage: true }); };
const ASPETTI = { chiaro: 'lato', notte: 'icone', cosmo: 'alto', bottega: 'lato', agenda: 'alto' };
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

(async () => {
  const br = await chromium.launch();
  try { await prova(br); } finally { svuotaTentativi(); await br.close(); }
})().catch(e => { console.error(e); svuotaTentativi(); process.exitCode = 1; });

async function contesto(br, err, largo = 390, opz = {}) {
  const ctx = await br.newContext({ userAgent: UA, locale: 'it-IT', viewport: { width: largo, height: largo < 700 ? 844 : 900 }, ...(largo < 700 ? { isMobile: true, hasTouch: true } : {}), ...opz });
  const p = await ctx.newPage();
  p.on('pageerror', e => err.push(e.message.slice(0, 200)));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_ABORTED|ERR_INTERNET_DISCONNECTED|status of 4(0[34]|10|22)/.test(m.text() + (m.location().url || ''))) err.push(m.text().slice(0, 200)); });
  return { ctx, p };
}

async function entraArea(p, utente, pw = PW) {
  await p.goto(A('accedi/'), { waitUntil: 'domcontentloaded' });
  await p.fill('#ca-username', utente); await p.fill('#ca-password', pw);
  await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
  if (/benvenuto/.test(p.url())) await p.goto(A(), { waitUntil: 'domcontentloaded' });
  return p.url();
}
const invia = async (p, sel) => { await Promise.all([p.waitForNavigation(), p.click(sel)]); };
const aspettoPagina = p => p.evaluate(() => [document.documentElement.getAttribute('data-crm-aspetto'), document.documentElement.getAttribute('data-crm-menu')]);

/** Bersagli piccoli (sotto 44 px) e testi con contrasto sotto 4,5 (3 per i grandi). Il testo sfumato (colore trasparente con lo
 *  sfondo ritagliato sul testo, il titolo di Cosmo) si misura sui due colori della sfumatura. */
function controllaPagina(p) {
  return p.evaluate(() => {
    const rgb = s => { const m = s.match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/); return m ? [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]] : null; };
    const lum = c => { const f = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]); };
    const fondo = el => { for (let e = el; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c && c[3] > 0.5) return c; } return rgb(getComputedStyle(document.body).backgroundColor) || [255, 255, 255, 1]; };
    const rap = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
    const piccoli = [], bassi = [];
    let misurati = 0;
    document.querySelectorAll('.ca-btn, .ca-menu a, .ca-main button, .ca-schede a, summary, .ca-main select, .ca-main input:not([type=hidden]):not([type=checkbox]):not([type=radio]), .ca-cal td a, .ca-aspetto-carta, .ca-io, .ca-link').forEach(e => {
      if (e.closest('details:not([open])') && e.tagName !== 'SUMMARY') return;
      const r = e.getBoundingClientRect();
      if (r.width === 0 || r.height === 0 || getComputedStyle(e).visibility === 'hidden') return;
      if (r.height < 43.5 || r.width < 43.5) piccoli.push((e.textContent || e.name || e.tagName).trim().slice(0, 30) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
    });
    document.querySelectorAll('body *').forEach(e => {
      if (!e.offsetParent && getComputedStyle(e).position !== 'fixed') return;
      if (e.closest('details:not([open])') && !e.closest('summary')) return;
      if (e.closest('.sr-solo')) return;
      const testo = [...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim() !== '');
      if (!testo) return;
      const st = getComputedStyle(e);
      const c = rgb(st.color); if (!c) return;
      const f = fondo(e);
      const grande = parseFloat(st.fontSize) >= 24 || (parseFloat(st.fontSize) >= 18.66 && +st.fontWeight >= 700);
      let colori = [c];
      if (c[3] === 0) { // testo sfumato: i colori della sfumatura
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

/** Il segnaposto di ogni campo del prezzo sta intero nel campo? (larghezza del testo con il carattere del campo, contro lo spazio dentro) */
function segnapostoInteri(p) {
  return p.evaluate(() => {
    const cv = document.createElement('canvas').getContext('2d');
    return [...document.querySelectorAll('input[name="prezzo[]"]')].map(i => {
      const st = getComputedStyle(i);
      cv.font = `${st.fontStyle} ${st.fontWeight} ${st.fontSize} ${st.fontFamily}`;
      const testo = cv.measureText(i.placeholder).width;
      const spazio = i.clientWidth - parseFloat(st.paddingLeft) - parseFloat(st.paddingRight);
      return { testo: Math.ceil(testo), spazio: Math.floor(spazio), ok: testo <= spazio };
    });
  });
}

async function prova(br) {
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  ok('CRM acceso', /acces|CRM/i.test(await C.addon(a, B, 'crm', true)));
  if (!process.env.ADDON_ACCESI) { cli('addon', 'prenotazioni', 'spegni'); cli('addon', 'statistiche', 'spegni'); }
  svuotaTentativi();
  cli('area', 'si');
  // Il predefinito di un sito che non ha mai scelto: Agenda a contrasto.
  ok('predefinito del sito: Agenda a contrasto', cli('aspetto', 'sito') === 'agenda');

  // Dati: due commerciali, tre contatti di Marco, uno di Luca, attività passate (fatta e no) e future.
  const marco = cli('utente', 'marco255', 'commerciale', PW), luca = cli('utente', 'luca255', 'commerciale', PW);
  cli('aspetto', marco, ''); cli('aspetto', luca, '');
  cli('sql', "DELETE FROM {p}crm_compiti WHERE titolo LIKE '%[255]%'");
  const anna = cli('persona', 'anna.verdi@crm255-prova.it', 'Anna', 'Verdi', '333 1234567', marco, 'Verdi Arredi');
  const sara = cli('persona', 'sara.conti@crm255-prova.it', 'Sara', 'Conti', '338 7654321', marco, 'Hotel Conti');
  const gino = cli('persona', 'gino.altrui@crm255-prova.it', 'Gino', 'Altrui', '339 0000000', luca);
  const kFatta = cli('attivita', marco, anna, 'appuntamento', 'Presentazione del catalogo [255]', giorno(-2), '10:00', 'interessato', 'Vuole il listino nuovo', 'In negozio');
  const kPassata = cli('attivita', marco, sara, 'chiama', 'Richiamare per il preventivo [255]', giorno(-1), '15:30', '', 'Chiede lo sconto');
  const kFutura = cli('attivita', marco, anna, 'appuntamento', 'Sopralluogo in negozio [255]', giorno(2), '11:00', '', 'Portare i campioni', 'Monza');
  const kLuca = cli('attivita', luca, gino, 'appuntamento', 'Attività di Luca [255]', giorno(2), '12:00', '', 'Nota di Luca');
  ok('dati di prova: due commerciali, attività passate e future', marco > 0 && luca > 0 && kFatta > 0 && kPassata > 0 && kFutura > 0 && kLuca > 0);
  const pv = cli('preventivo', anna, marco, 'bozza', 'Preventivo [255]');
  ok('un preventivo in bozza di Marco', pv && pv.id > 0, pv);

  // =============== A. Il predefinito e la scelta di ogni utente ===============
  const { ctx: cm, p: m } = await contesto(br, err, 390);
  await entraArea(m, 'marco255');
  ok('Marco entra: aspetto Agenda a contrasto, menu in alto (al computer)', JSON.stringify(await aspettoPagina(m)) === '["agenda","alto"]', await aspettoPagina(m));
  ok('la barra del telefono ha il colore dell\'aspetto', await m.getAttribute('meta[name=theme-color]', 'content') === '#111111');
  const { ctx: cl, p: l } = await contesto(br, err, 390);
  await entraArea(l, 'luca255');
  ok('Luca entra: anche lui Agenda a contrasto', (await aspettoPagina(l))[0] === 'agenda');
  await m.goto(A('accesso/'), { waitUntil: 'networkidle' });
  ok('Il mio accesso: cinque carte con anteprima e nome, Agenda scelta e "In uso"', await m.locator('#ca-aspetto .ca-aspetto-carta').count() === 5 && await m.locator('#ca-aspetto .ca-anteprima').count() === 5
    && await m.locator('#ca-asp-agenda').isChecked() && /In uso/.test(await m.locator('label[for=ca-asp-agenda]').innerText()));
  ok('con JavaScript il pulsante "Usa l\'aspetto scelto" non serve (si salva al tocco)', await m.locator('[data-ca-aspetto-salva]').isHidden());
  await foto(m, 'accesso-aspetti-390');
  await Promise.all([m.waitForNavigation(), m.click('label[for=ca-asp-cosmo]')]);
  ok('tocco su Cosmo: salvato subito, la pagina è in Cosmo con il messaggio', (await aspettoPagina(m))[0] === 'cosmo' && /Aspetto cambiato: Cosmo/.test(await msg(m)) && cli('aspetto', marco) === 'cosmo');
  ok('...e la carta di Cosmo ora dice "In uso"', /In uso/.test(await m.locator('label[for=ca-asp-cosmo]').innerText()) && !/In uso/.test(await m.locator('label[for=ca-asp-agenda]').innerText()));
  await l.reload({ waitUntil: 'networkidle' });
  ok('la scelta di Marco non tocca Luca (resta Agenda)', (await aspettoPagina(l))[0] === 'agenda' && cli('aspetto', luca) === '');
  // la scelta vale su ogni dispositivo: un'altra sessione di Marco
  const { ctx: cm2, p: m2 } = await contesto(br, err, 1280);
  await entraArea(m2, 'marco255');
  ok('Marco da un altro dispositivo: Cosmo anche lì', (await aspettoPagina(m2))[0] === 'cosmo');
  await cm2.close();
  // senza JavaScript: il pulsante
  const { ctx: cn, p: n } = await contesto(br, err, 390, { javaScriptEnabled: false });
  await entraArea(n, 'luca255');
  await n.goto(A('accesso/'));
  ok('senza JavaScript il pulsante "Usa l\'aspetto scelto" c\'è', await n.locator('[data-ca-aspetto-salva]').isVisible());
  await n.check('#ca-asp-notte');
  await invia(n, '[data-ca-aspetto-salva]');
  ok('senza JavaScript: Luca sceglie Notte con il pulsante', (await aspettoPagina(n))[0] === 'notte' && cli('aspetto', luca) === 'notte' && cli('aspetto', marco) === 'cosmo');
  // valori falsi
  const tok = await n.locator('input[name=_crm]').first().inputValue();
  const origine = new URL(B).origin;
  for (const v of ['rosa', 'AGENDA', '<script>alert(1)</script>', '']) {
    await cn.request.post(A('accesso/'), { form: { _crm: tok, azione: 'aspetto', aspetto: v }, headers: { Origin: origine }, maxRedirects: 0 });
  }
  await n.goto(A('accesso/'));
  ok('valori fuori elenco rifiutati: resta Notte, con il messaggio di errore', cli('aspetto', luca) === 'notte' && /scegli uno dei cinque aspetti/.test(await n.locator('main').innerText()));
  await cn.close();
  cli('aspetto', luca, 'viola');
  await l.reload({ waitUntil: 'networkidle' });
  ok('un valore storto nell\'impostazione: si vede quello del sito (Agenda)', (await aspettoPagina(l))[0] === 'agenda');
  cli('aspetto', luca, '');
  // il predefinito del sito dal pannello
  await a.goto(P('impostazioni'), { waitUntil: 'networkidle' });
  ok('CRM > Impostazioni: la tendina dell\'aspetto di partenza, su Agenda a contrasto', await a.locator('#crm-area-aspetto').inputValue() === 'agenda' && await a.locator('#crm-area-aspetto option').count() === 5);
  await a.selectOption('#crm-area-aspetto', 'bottega');
  await Promise.all([a.waitForNavigation(), a.click('#crm-area button[type=submit]')]);
  ok('l\'amministratore sceglie Bottega calda come partenza', cli('aspetto', 'sito') === 'bottega');
  await l.reload({ waitUntil: 'networkidle' });
  await m.reload({ waitUntil: 'networkidle' });
  ok('Luca (senza scelta sua) vede Bottega, Marco (con la sua) resta Cosmo', (await aspettoPagina(l))[0] === 'bottega' && (await aspettoPagina(m))[0] === 'cosmo');
  const { ctx: cf, p: f } = await contesto(br, err, 390);
  await f.goto(A('accedi/'));
  ok('la pagina di accesso (senza utente) ha l\'aspetto del sito', (await aspettoPagina(f))[0] === 'bottega');
  const man = await (await f.request.get(A('manifest.webmanifest'))).json();
  ok('il manifesto ha i colori dell\'aspetto del sito', man.theme_color === '#1f5c46' && man.background_color === '#fbf8f3', [man.theme_color, man.background_color]);
  await cf.close();
  await a.selectOption('#crm-area-aspetto', 'agenda');
  await Promise.all([a.waitForNavigation(), a.click('#crm-area button[type=submit]')]);
  ok('di nuovo Agenda come partenza, l\'area resta accesa', cli('aspetto', 'sito') === 'agenda' && cli('area') === true);

  // =============== B. Ogni pagina in ogni aspetto ===============
  const sezioni = [['oggi', ''], ['attivita', 'attivita/'], ['calendario', 'calendario/'], ['giorno-passato', 'calendario/?giorno=' + giorno(-2)], ['settimana', 'calendario/?d=' + giorno(2)],
    ['contatti', 'contatti/'], ['contatto', 'contatti/' + anna + '/'], ['nuovo', 'contatti/nuovo/'], ['nuova-attivita', 'attivita/nuova/'], ['attivita-scheda', 'attivita/' + kFutura + '/'],
    ['trattative', 'trattative/'], ['trattativa', 'trattative/' + pv.trattativa + '/'], ['preventivi', 'preventivi/'], ['preventivo', 'preventivi/' + pv.id + '/'], ['accesso', 'accesso/'], ['benvenuto', 'benvenuto/']];
  for (const largo of [390, 1280]) {
    const { ctx: cx, p: px } = await contesto(br, err, largo);
    await entraArea(px, 'marco255');
    for (const [asp, menu] of Object.entries(ASPETTI)) {
      cli('aspetto', marco, asp);
      const brutti = [];
      let misurati = 0;
      for (const [nome, s] of sezioni) {
        const rx = await px.goto(A(s), { waitUntil: 'networkidle' });
        const c = await controllaPagina(px);
        misurati += c.misurati;
        const [ga] = await aspettoPagina(px);
        if (rx.status() !== 200 || ga !== asp || await scorreDiLato(px) || c.piccoli.length || c.bassi.length) brutti.push([nome, rx.status(), ga, await scorreDiLato(px), c.piccoli.slice(0, 3), c.bassi.slice(0, 3)]);
      }
      ok(`${asp}, ${largo} px: ${sezioni.length} pagine nell'aspetto giusto, niente scorrimento di lato, bersagli di 44 px, contrasto (${misurati} testi)`, brutti.length === 0 && misurati > 200, brutti);
      await px.goto(A(), { waitUntil: 'networkidle' });
      const mb = await px.locator('.ca-menu').boundingBox();
      const dove = largo < 900 ? mb.y > 700 && mb.width >= largo - 1 : menu === 'lato' ? mb.x < 2 && mb.height > 800 && Math.abs(mb.width - 232) < 3 : menu === 'icone' ? mb.x < 2 && mb.height > 800 && Math.abs(mb.width - 72) < 3 : mb.y < 20 && mb.height < 70 && mb.x > 100;
      ok(`${asp}, ${largo} px: il menu ${largo < 900 ? 'in basso' : menu === 'lato' ? 'largo a sinistra' : menu === 'icone' ? 'a icone a sinistra' : 'in alto, nella testata'}`, dove, mb);
      if (largo === 1280 && menu === 'icone') ok(`${asp}: le voci a sole icone hanno il nome per i lettori di schermo`, (await px.locator('.ca-menu a').evaluateAll(as => as.map(x => x.textContent.trim()).join('|'))) === 'Oggi|Attività|Calendario|Contatti|Trattative|Preventivi');
      // fuoco visibile: Tab dal principio porta a "Vai al contenuto", poi il contorno sui link del menu
      await px.keyboard.press('Tab');
      const salta = await px.evaluate(() => { const e = document.activeElement; const r = e.getBoundingClientRect(); return e.classList.contains('ca-salta') && r.top >= 0; });
      await px.locator('.ca-menu a').first().focus();
      await px.keyboard.press('Tab');
      const fuoco = await px.evaluate(() => { const st = getComputedStyle(document.activeElement); return st.outlineStyle !== 'none' && parseFloat(st.outlineWidth) >= 2; });
      ok(`${asp}, ${largo} px: "Vai al contenuto" al primo Tab e il fuoco si vede`, salta && fuoco);
      if (largo === 390 && asp === 'agenda') await foto(px, 'oggi-agenda-390');
      if (largo === 1280) { await px.goto(A(), { waitUntil: 'networkidle' }); await foto(px, `oggi-${asp}-1280`); }
      // il prezzo del preventivo al telefono
      if (largo === 390) {
        await px.goto(A('preventivi/' + pv.id + '/'), { waitUntil: 'networkidle' });
        const sp = await segnapostoInteri(px);
        ok(`${asp}, 390 px: il segnaposto del prezzo nelle righe del preventivo si legge intero`, sp.length >= 3 && sp.every(x => x.ok), sp.slice(0, 3));
      }
    }
    await cx.close();
  }
  // il menu in alto ha bisogno di spazio: a 1024 px Cosmo e Agenda lo tengono in basso, Chiaro a sinistra
  {
    const { ctx: cx, p: px } = await contesto(br, err, 1024);
    await entraArea(px, 'marco255');
    cli('aspetto', marco, 'agenda'); await px.goto(A('calendario/'), { waitUntil: 'networkidle' });
    const mb = await px.locator('.ca-menu').boundingBox();
    const c = await controllaPagina(px);
    ok('agenda, 1024 px: menu in basso (non va a capo nella testata), niente scorrimento, contrasto', mb.y > 800 && !await scorreDiLato(px) && !c.bassi.length && !c.piccoli.length, [mb, c.bassi.slice(0, 2), c.piccoli.slice(0, 2)]);
    cli('aspetto', marco, 'chiaro'); await px.goto(A('calendario/'), { waitUntil: 'networkidle' });
    const mb2 = await px.locator('.ca-menu').boundingBox();
    ok('chiaro, 1024 px: menu largo a sinistra', mb2.x < 2 && mb2.width > 200);
    await cx.close();
  }
  // meno movimento: niente transizioni
  {
    const { ctx: cx, p: px } = await contesto(br, err, 390, { reducedMotion: 'reduce' });
    await entraArea(px, 'marco255');
    const tr = await px.evaluate(() => [...document.querySelectorAll('*')].filter(e => parseFloat(getComputedStyle(e).transitionDuration) > 0 || getComputedStyle(e).animationName !== 'none').length);
    ok('meno movimento: nessuna transizione e nessuna animazione', tr === 0, tr);
    await cx.close();
  }

  // =============== C. Il calendario ===============
  cli('aspetto', marco, 'agenda');
  await m.goto(A('calendario/'), { waitUntil: 'networkidle' });
  ok('menu: la voce Calendario, segnata', await m.locator('.ca-menu a[aria-current=page]').innerText() === 'Calendario');
  ok('il mese di oggi: la griglia con i giorni della settimana, oggi segnato (aria-current) e scelto',
    await m.locator('table.ca-cal thead th').count() === 7 && await m.locator(`td.ca-oggi-g a[data-ca-giorno="${giorno(0)}"][aria-current=date]`).count() === 1 && await m.locator('td.ca-scelto.ca-oggi-g').count() === 1);
  ok('la legenda dice i tre segni a parole', /in programma/.test(await m.locator('.ca-cal-legenda').innerText()) && /passato/.test(await m.locator('.ca-cal-legenda').innerText()) && /fatto/.test(await m.locator('.ca-cal-legenda').innerText()));
  const cella = async (g, pag = m) => { await pag.goto(A('calendario/?giorno=' + g), { waitUntil: 'networkidle' }); return pag.locator(`a[data-ca-giorno="${g}"]`); };
  let c = await cella(giorno(-2));
  ok('il giorno dell\'attività fatta: segno a spunta e "1 fatta" nell\'etichetta', await c.locator('.ca-segno-fatta').count() >= 1 && /1 fatta/.test(await c.getAttribute('aria-label')), await c.getAttribute('aria-label'));
  c = await cella(giorno(-1));
  ok('il giorno dell\'attività passata non fatta: segno vuoto e "passata non fatta"', await c.locator('.ca-segno-passata').count() >= 1 && /passata non fatta/.test(await c.getAttribute('aria-label')), await c.getAttribute('aria-label'));
  c = await cella(giorno(2));
  ok('il giorno dell\'attività futura: segno pieno e "1 in programma" (quella di Luca non conta)', await c.locator('.ca-segno-futura').count() >= 1 && /: 1 in programma/.test(await c.getAttribute('aria-label')), await c.getAttribute('aria-label'));
  ok('i segni hanno forme diverse (pieno, vuoto, spunta), non solo colori diversi', await m.evaluate(() => {
    const st = k => { const e = document.querySelector('.ca-cal-legenda .ca-segno-' + k); const s = getComputedStyle(e); return [s.backgroundColor, s.borderBottomWidth, s.borderTopWidth, s.transform].join(); };
    return new Set([st('futura'), st('passata'), st('fatta')]).size === 3 && getComputedStyle(document.querySelector('.ca-cal-legenda .ca-segno-passata')).backgroundColor === 'rgba(0, 0, 0, 0)';
  }));
  ok('il calendario di Marco non mostra l\'attività di Luca', !/Attività di Luca/.test(await m.locator('main').innerText()));
  await foto(m, 'calendario-agenda-390');
  // clic sul giorno con JavaScript: cambia solo il riquadro, senza ricaricare
  await m.goto(A('calendario/'), { waitUntil: 'networkidle' });
  await m.evaluate(() => { window.__senzaRicarica = 1; });
  await m.click(`a[data-ca-giorno="${giorno(2)}"]`);
  await m.waitForFunction(g => location.search.includes('giorno=' + g) && /Sopralluogo/.test(document.getElementById('ca-giorno').textContent), giorno(2));
  ok('clic sul giorno: i dettagli senza ricaricare la pagina, l\'indirizzo con il giorno', await m.evaluate(() => window.__senzaRicarica === 1) && m.url().includes('giorno=' + giorno(2)));
  const det = await m.locator('#ca-giorno').innerText();
  ok('i dettagli del giorno: ora, "In programma", tipo, titolo, contatto, azienda, luogo, nota', /11:00/.test(det) && /In programma/i.test(det) && /Appuntamento/i.test(det) && /Sopralluogo in negozio/.test(det) && /Anna Verdi/.test(det) && /Verdi Arredi/.test(det) && /Monza/.test(det) && /Portare i campioni/.test(det), det.slice(0, 300));
  ok('...con Fatto, A domani e Chiama (link al telefono)', await m.locator(`#ca-cal-att-${kFutura} button:has-text("Fatto")`).count() === 1 && await m.locator(`#ca-cal-att-${kFutura} button:has-text("A domani")`).count() === 1 && await m.locator(`#ca-cal-att-${kFutura} a[href="tel:3331234567"]`).count() === 1);
  ok('...il fuoco va al titolo del giorno, il giorno scelto è segnato nella griglia', await m.evaluate(() => document.activeElement && document.activeElement.id === 'ca-giorno-titolo') && await m.locator(`td.ca-scelto a[data-ca-giorno="${giorno(2)}"]`).count() === 1);
  ok('...e l\'attività di Luca dello stesso giorno non c\'è', !/Attività di Luca|Nota di Luca/.test(det));
  await foto(m, 'calendario-giorno-390');
  await m.goBack(); await m.waitForTimeout(800);
  ok('Indietro del browser: torna il giorno di prima', /\/calendario\/$/.test(new URL(m.url()).pathname) && !m.url().includes('giorno=' + giorno(2)));
  // giorno passato con l'attività fatta: esito e nota, niente Fatto
  await m.goto(A('calendario/?giorno=' + giorno(-2)), { waitUntil: 'networkidle' });
  const detF = await m.locator(`#ca-cal-att-${kFatta}`).innerText();
  ok('giorno passato: "Fatto: Interessato" con la nota, senza i pulsanti Fatto e A domani', /Fatto: Interessato/i.test(detF) && /Vuole il listino nuovo/.test(detF) && await m.locator(`#ca-cal-att-${kFatta} button`).count() === 0, detF);
  ok('giorno passato: niente "+ Appuntamento in questo giorno"', !/Appuntamento in questo giorno/.test(await m.locator('#ca-giorno').innerText()));
  // passata non fatta: Fatto dal giorno, si torna al giorno
  await m.goto(A('calendario/?giorno=' + giorno(-1)), { waitUntil: 'networkidle' });
  ok('passata non fatta: "Passato, non segnata come fatta" e il pulsante Fatto', /non segnata come fatta/i.test(await m.locator(`#ca-cal-att-${kPassata}`).innerText()) && await m.locator(`#ca-cal-att-${kPassata} button:has-text("Fatto")`).count() === 1);
  await invia(m, `#ca-cal-att-${kPassata} button:has-text("Fatto")`);
  ok('Fatto dal calendario: chiusa, si torna allo stesso giorno con il messaggio e la spunta', uno(`SELECT fatto_at IS NOT NULL FROM {p}crm_compiti WHERE id = ${kPassata}`) == 1 && m.url().includes('giorno=' + giorno(-1)) && /Fatto/.test(await msg(m)) && /Fatto: Fatto/i.test(await m.locator(`#ca-cal-att-${kPassata}`).innerText()), m.url());
  // mese dopo e mese prima
  await m.goto(A('calendario/'), { waitUntil: 'networkidle' });
  await invia(m, '.ca-cal-nav a:has-text("Mese dopo")');
  const mesi = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
  const dopo = new Date(); dopo.setDate(1); dopo.setMonth(dopo.getMonth() + 1);
  ok('Mese dopo: il mese giusto, "Torna a oggi" e i dettagli che chiedono di toccare un giorno', (await m.locator('#ca-mese-titolo').innerText()).toLowerCase() === mesi[dopo.getMonth()] + ' ' + dopo.getFullYear() && await m.locator('.ca-cal-oggi-link').count() === 1 && /Tocca un giorno/.test(await m.locator('#ca-giorno').innerText()));
  await invia(m, '.ca-cal-nav a:has-text("Mese prima")');
  ok('Mese prima: di nuovo il mese di oggi', await m.locator(`td.ca-oggi-g`).count() === 1);
  // al telefono: punti sotto i giorni e dettagli sotto; al computer: titoli nei giorni e dettagli accanto
  await m.goto(A('calendario/?giorno=' + giorno(2)), { waitUntil: 'networkidle' });
  const tel = await m.evaluate(g => { const a = document.querySelector(`a[data-ca-giorno="${g}"]`); const t = document.querySelector('table.ca-cal').getBoundingClientRect(); const d = document.getElementById('ca-giorno').getBoundingClientRect();
    return { segni: getComputedStyle(a.querySelector('.ca-cal-segni')).display !== 'none', titoli: getComputedStyle(a.querySelector('.ca-cal-titoli')).display === 'none', sotto: d.top >= t.bottom }; }, giorno(2));
  ok('390 px: il mese compatto (punti sotto i giorni) e i dettagli sotto', tel.segni && tel.titoli && tel.sotto, tel);
  {
    const { ctx: cx, p: px } = await contesto(br, err, 1280);
    await entraArea(px, 'marco255');
    await px.goto(A('calendario/?giorno=' + giorno(2)), { waitUntil: 'networkidle' });
    const pc = await px.evaluate(g => { const a = document.querySelector(`a[data-ca-giorno="${g}"]`); const t = document.querySelector('table.ca-cal').getBoundingClientRect(); const d = document.getElementById('ca-giorno').getBoundingClientRect();
      return { titoli: getComputedStyle(a.querySelector('.ca-cal-titoli')).display !== 'none' && /Sopralluogo/.test(a.textContent), accanto: d.left >= t.right }; }, giorno(2));
    ok('1280 px: i titoli nei giorni e i dettagli accanto', pc.titoli && pc.accanto, pc);
    for (const asp of Object.keys(ASPETTI)) { cli('aspetto', marco, asp); await px.reload({ waitUntil: 'networkidle' }); await foto(px, `calendario-${asp}-1280`); }
    cli('aspetto', marco, 'agenda');
    await cx.close();
  }
  // senza JavaScript: il giorno è un link
  {
    const { ctx: cx, p: px } = await contesto(br, err, 390, { javaScriptEnabled: false });
    await entraArea(px, 'marco255');
    await px.goto(A('calendario/'));
    await invia(px, `a[data-ca-giorno="${giorno(2)}"]`);
    ok('senza JavaScript: il clic sul giorno apre la pagina con i dettagli di quel giorno', px.url().includes('giorno=' + giorno(2)) && /Sopralluogo in negozio/.test(await px.locator('#ca-giorno').innerText()));
    await cx.close();
  }
  // le schede Mese e Settimana, e la Settimana di sempre
  await m.goto(A('calendario/?d=' + giorno(2)), { waitUntil: 'networkidle' });
  ok('la Settimana resta (con ?d=), con le schede Mese e Settimana e la voce Calendario', /La settimana/.test(await m.locator('h1').innerText()) && await m.locator('.ca-schede a[aria-current=page]').innerText() === 'Settimana' && await m.locator('.ca-menu a[aria-current=page]').innerText() === 'Calendario');
  await m.goto(A('attivita/'), { waitUntil: 'networkidle' });
  ok('Attività: le schede portano a Settimana e Mese del calendario', await m.locator('.ca-schede a[href$="calendario/?vista=settimana"]').count() === 1 && await m.locator('.ca-schede a[href$="calendario/"]').count() === 1);
  await m.goto(A('calendario/?vista=settimana'), { waitUntil: 'networkidle' });
  ok('?vista=settimana: la settimana', /La settimana/.test(await m.locator('h1').innerText()));
  // Prenotazioni acceso: le voci del CRM una volta sola (niente doppioni con l'Agenda)
  if (!process.env.ADDON_ACCESI) {
    cli('prenotazioni', 'accendi');
    await m.goto(A('calendario/?giorno=' + giorno(2)), { waitUntil: 'networkidle' });
    const n2 = await m.locator(`#ca-giorno .ca-cal-voce`).count();
    ok('Prenotazioni acceso: il giorno ha l\'attività una volta sola, senza quella di Luca', n2 === 1 && /Sopralluogo/.test(await m.locator('#ca-giorno').innerText()) && !/Luca/.test(await m.locator('#ca-giorno').innerText()), n2);
    cli('prenotazioni', 'spegni');
  }
  // valori cattivi nell'indirizzo
  for (const q of ['giorno=2026-13-45', 'giorno=%3Cscript%3Ealert(1)%3C%2Fscript%3E', 'mese=0000-99', 'giorno[]=x']) {
    const r = await m.goto(A('calendario/?' + q), { waitUntil: 'domcontentloaded' });
    ok(`?${q}: 200, il mese di oggi, niente riflesso`, r.status() === 200 && await m.locator('td.ca-oggi-g').count() === 1 && !(await m.content()).includes('<script>alert(1)'));
  }

  await cm.close(); await cl.close();
  C.fine(err);
}
