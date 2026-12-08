// 3.4.0 D: la dashboard a riquadri (togli, aggiungi, Personalizza, Torna come prima) e il pulsante Manuali nella barra alta.
// uso: node prove/prova-340-dashboard.js <base> <cartella CMS> [nuovo|aggiornato]
//   base: http://127.0.0.1:9820 (radice) o http://127.0.0.1:9821/test (cartella); entra con prova / Collaudo-Officina-2026.
//   nuovo: sito appena installato (primi_passi = mostra, Primi passi accesi di partenza);
//   aggiornato: sito aggiornato da una versione prima della 3.4.0 (la prova toglie primi_passi come un sito di prima della 1.4.0).
//   AXE=<axe.min.js> per la prova di accessibilità nei quattro aspetti. La prova lascia le scelte come le ha trovate.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const [B, CMS, MODO = 'nuovo'] = process.argv.slice(2);
if (!B || !CMS) { console.error('uso: node prove/prova-340-dashboard.js <base> <cartella CMS> [nuovo|aggiornato]'); process.exit(2); }
const ADMIN = B.replace(/\/$/, '') + '/admin';
const CLI = path.join(__dirname, 'dashboard340-cli.php');
const php = (...a) => JSON.parse(execFileSync('php', [CLI, CMS, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop());
const pal = (...a) => execFileSync('php', [path.join(__dirname, 'palinsesto320-cli.php'), CMS, ...a.map(String)], { encoding: 'utf8' });
let ok = 0, ko = 0;
const esito = (nome, v, dettaglio) => { if (v) { ok++; console.log('  OK  ' + nome); } else { ko++; console.log('  KO  ' + nome + (dettaglio !== undefined ? '  ' + JSON.stringify(dettaglio).slice(0, 300) : '')); } };
const MANUALI = ['manuale-generale', 'manuale-widget', 'manuale-marketing', 'manuale-crm', 'manuale-sicurezza', 'manuale-temi'];
const NUOVI = ['scorciatoie', 'ultimi-contenuti', 'bozze', 'messaggi-form', 'iscritti', 'visite-oggi', 'spazio', 'palinsesto', 'link-rotti'];

async function entra(browser, utente, password, opz = {}) {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, ...opz });
  const p = await ctx.newPage();
  p._errori = [];
  p.on('pageerror', e => p._errori.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|404/.test(m.text())) p._errori.push(m.text()); });
  await p.goto(ADMIN + '/login.php');
  await p.fill('input[name=username]', utente); await p.fill('input[name=password]', password);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  return { ctx, p };
}
// Quello che la dashboard mostra: i riquadri con il loro pulsante Togli (fuori dalla finestra).
const nellaDashboard = p => p.$$eval('form.db-togli-form input[name=riquadro]', l => l.map(i => i.value));
const elenco = p => p.$$eval('#db-personalizza li[data-riquadro]', l => l.map(li => ({ id: li.dataset.riquadro, acceso: li.classList.contains('acceso'), nome: li.querySelector('b').textContent })));
async function dashboard(p) { await p.goto(ADMIN + '/index.php'); await p.waitForLoadState('domcontentloaded'); }
// Un clic sul pulsante di un modulo della finestra (con JavaScript la finestra si apre prima).
async function nellaFinestra(p, id) {
  if (!(await p.$('#db-personalizza[open]'))) { await p.click('#db-personalizza-apri'); await p.waitForSelector('#db-personalizza[open]'); }
  await Promise.all([p.waitForNavigation(), p.click(`#db-personalizza li[data-riquadro="${id}"] button`)]);
}

(async () => {
  const browser = await chromium.launch();
  const utenti = [['d340_admin2', 'admin', 'D340-Secondo-Admin-2026'], ['d340_red', 'editor', 'D340-Redattore-Prova-2026']];
  for (const [u, r, pw] of utenti) php('utente', u, r, pw);
  const sceltePrima = php('scelte', 'prova').scelte;
  php('scelte-scrivi', 'prova', '-');
  php('statistiche', '0');
  if (MODO === 'aggiornato') php('primi-passi', '-');

  // 1. Partenza
  console.log('1. La dashboard di partenza');
  let { ctx, p } = await entra(browser, 'prova', 'Collaudo-Officina-2026');
  await dashboard(p);
  const partenza = await nellaDashboard(p);
  let el = await elenco(p);
  esito('la finestra elenca ogni riquadro (accesi e no)', el.length >= 15 && el.some(x => !x.acceso), el.map(x => x.id));
  esito('i riquadri nuovi sono spenti di partenza', NUOVI.filter(n => n !== 'visite-oggi').every(n => el.find(x => x.id === n && !x.acceso)), el.filter(x => NUOVI.includes(x.id)));
  esito('quello che la finestra dice acceso è nella dashboard', JSON.stringify(el.filter(x => x.acceso).map(x => x.id)) === JSON.stringify(partenza), { el: el.filter(x => x.acceso).map(x => x.id), partenza });
  esito('Visite di oggi non c\'è con le Statistiche spente', !el.find(x => x.id === 'visite-oggi'));
  const ppAcceso = partenza.includes('primi-passi');
  esito(MODO === 'nuovo' ? 'Primi passi acceso su un sito nuovo' : 'Primi passi spento su un sito aggiornato, ma nell\'elenco', MODO === 'nuovo' ? ppAcceso : (!ppAcceso && !!el.find(x => x.id === 'primi-passi')));
  esito('gli avvisi non hanno il pulsante Togli', !(await p.$('.db-avvisi form.db-togli-form, .alert form.db-togli-form')));
  const etichette = await p.$$eval('button.db-togli', l => l.map(b => b.getAttribute('aria-label')));
  esito('ogni Togli ha il nome del riquadro nell\'etichetta', etichette.length === partenza.length && etichette.every(t => /^Togli dalla dashboard: .{3,}/.test(t)), etichette);
  esito('Torna come prima spento senza scelte', await p.$eval('#db-come-prima', b => b.disabled));

  // 2. Togli e rimetti ogni riquadro
  console.log('2. Togli e rimetti ogni riquadro');
  for (const r of el) {
    await dashboard(p);
    if (r.acceso) {
      await Promise.all([p.waitForNavigation(), p.click(`form.db-togli-form:has(input[name=riquadro][value="${r.id}"]) button`)]);
      const dopo = await nellaDashboard(p);
      const msg = await p.textContent('body');
      esito(`togli «${r.nome}» dal suo pulsante`, !dopo.includes(r.id) && msg.includes('Hai tolto il riquadro'), dopo);
      await nellaFinestra(p, r.id);
      esito(`rimetti «${r.nome}» dalla finestra (resta aperta)`, (await nellaDashboard(p)).includes(r.id) && !!(await p.$('#db-personalizza[open]')));
    } else {
      await nellaFinestra(p, r.id);
      esito(`aggiungi «${r.nome}»`, (await nellaDashboard(p)).includes(r.id));
      await dashboard(p);
      await Promise.all([p.waitForNavigation(), p.click(`form.db-togli-form:has(input[name=riquadro][value="${r.id}"]) button`)]);
      esito(`togli «${r.nome}» di nuovo`, !(await nellaDashboard(p)).includes(r.id));
    }
  }
  await dashboard(p);
  esito('dopo il giro la dashboard è quella di partenza, nello stesso ordine', JSON.stringify(await nellaDashboard(p)) === JSON.stringify(partenza));
  if (MODO === 'nuovo') {
    await Promise.all([p.waitForNavigation(), p.click('form.db-togli-form:has(input[value="primi-passi"]) button')]);
    esito('togliere Primi passi non cancella lo stato dei passi', php('scelte', 'prova').scelte.tolti.includes('primi-passi') && (await (async () => { const s = execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='x';require '${CMS}/includes/config.php';echo get_setting('primi_passi','');`], { encoding: 'utf8' }); return s.trim() === 'mostra'; })()));
  } else {
    await nellaFinestra(p, 'primi-passi');
    esito('Primi passi si aggiunge su un sito aggiornato', (await nellaDashboard(p)).includes('primi-passi') && !!(await p.$('.primi-passi, #primi-passi, [id*="primi"]')));
  }

  // 3. Torna come prima
  console.log('3. Torna come prima');
  await nellaFinestra(p, 'scorciatoie');
  await nellaFinestra(p, 'contenuti');
  esito('le scelte sono salvate per l\'utente', (() => { const s = php('scelte', 'prova').scelte; return s && s.aggiunti.includes('scorciatoie') && s.tolti.includes('contenuti'); })());
  if (!(await p.$('#db-personalizza[open]'))) { await p.click('#db-personalizza-apri'); await p.waitForSelector('#db-personalizza[open]'); }
  await Promise.all([p.waitForNavigation(), p.click('#db-come-prima')]);
  await dashboard(p);
  esito('Torna come prima rimette la dashboard di partenza', JSON.stringify(await nellaDashboard(p)) === JSON.stringify(partenza), await nellaDashboard(p));
  esito('e cancella le scelte', php('scelte', 'prova').scelte === null);

  // 4. Due utenti, due dashboard
  console.log('4. Due utenti');
  await Promise.all([p.waitForNavigation(), p.click('form.db-togli-form:has(input[value="sistema"]) button')]);
  const s2 = await entra(browser, 'd340_admin2', 'D340-Secondo-Admin-2026');
  await dashboard(s2.p);
  esito('il secondo amministratore vede ancora Sistema', (await nellaDashboard(s2.p)).includes('sistema'));
  await nellaFinestra(s2.p, 'scorciatoie');
  await dashboard(p);
  esito('il primo non vede le Scorciatoie del secondo', !(await nellaDashboard(p)).includes('scorciatoie') && !(await nellaDashboard(p)).includes('sistema'));
  esito('due impostazioni diverse', JSON.stringify(php('scelte', 'prova').scelte) !== JSON.stringify(php('scelte', 'd340_admin2').scelte));
  await s2.ctx.close();
  php('scelte-scrivi', 'prova', '-');

  // 5. I riquadri nuovi con dati veri
  console.log('5. I riquadri nuovi con dati veri');
  php('semina'); php('statistiche', '1');
  try { pal('crea', 'contatti', 'Orari di Natale', '2031-12-20T00:00', '2032-01-06T00:00'); } catch (e) { console.log('    palinsesto: ' + String(e.message).slice(0, 120)); }
  php('scelte-scrivi', 'prova', JSON.stringify({ tolti: [], aggiunti: NUOVI }));
  await dashboard(p);
  const testo = async id => (await p.$(`#rq-${id}`)) ? p.textContent(`#rq-${id}`) : '';
  esito('Scorciatoie: nuova pagina e nuovo articolo', /Nuova pagina/.test(await testo('scorciatoie')) && /Nuovo articolo/.test(await testo('scorciatoie')));
  esito('Ultimi contenuti modificati: articoli e pagine', /Bottega Rossi/.test(await testo('ultimi-contenuti')) && /pagina/.test(await testo('ultimi-contenuti')));
  esito('Bozze da finire: la bozza seminata', /Bozza della Bottega/.test(await testo('bozze')));
  esito('Messaggi dei form: chi ha scritto', /Palestra N/.test(await testo('messaggi-form')));
  esito('Iscritti: otto settimane in barre con un nome', (await p.$$('#rq-iscritti .db-barre li')).length === 8 && !!(await p.$('#rq-iscritti .db-barre[aria-label]')));
  esito('Visite di oggi con le Statistiche accese', /3\s*visite oggi/.test(await testo('visite-oggi')));
  esito('Spazio usato: database e file', /database/.test(await testo('spazio')));
  esito('Prossimi cambi del palinsesto', /Orari di Natale/.test(await testo('palinsesto')));
  esito('Link rotti: il link dell\'ultimo controllo', /Chi siamo/.test(await testo('link-rotti')));
  esito('nessun errore di JavaScript', p._errori.length === 0, p._errori);
  php('statistiche', '0');
  await dashboard(p);
  esito('con le Statistiche spente il loro riquadro sparisce anche se scelto', !(await p.$('#rq-visite-oggi')) && !(await elenco(p)).find(x => x.id === 'visite-oggi'));

  // 6. Il redattore
  console.log('6. Il redattore');
  const red = await entra(browser, 'd340_red', 'D340-Redattore-Prova-2026');
  await dashboard(red.p);
  const elR = await elenco(red.p);
  esito('il redattore ha la sua finestra', elR.length >= 3, elR.map(x => x.id));
  esito('niente riquadri da amministratore', !elR.some(x => ['primi-passi', 'sistema', 'newsletter', 'richieste', 'messaggi-form', 'iscritti', 'spazio', 'palinsesto', 'link-rotti', 'visite-oggi'].includes(x.id)), elR.map(x => x.id));
  php('scelte-scrivi', 'd340_red', JSON.stringify({ tolti: [], aggiunti: elR.map(x => x.id) }));
  await dashboard(red.p);
  const linkR = await red.p.$$eval('.db-rq a[href]', l => [...new Set(l.map(a => a.href))]);
  let chiusi = [];
  for (const u of linkR) {
    if (!u.startsWith(ADMIN) || /nuova=1/.test(u)) continue; // nuova=1 crea una bozza vera: si guarda solo che il redattore apra l'editor
    const r = await red.ctx.request.get(u, { maxRedirects: 0 });
    if (r.status() !== 200) chiusi.push([u, r.status()]);
  }
  esito('ogni link dei suoi riquadri si apre per lui', linkR.length > 0 && chiusi.length === 0, chiusi);
  const t = await red.p.$('input[name=_csrf]') ? await red.p.$eval('input[name=_csrf]', i => i.value) : '';
  const rs = await red.ctx.request.post(ADMIN + '/index.php', { form: { _csrf: t, dbr: 'aggiungi', riquadro: 'spazio' }, maxRedirects: 0 });
  esito('il redattore non può aggiungere un riquadro da amministratore', !(php('scelte', 'd340_red').scelte.aggiunti || []).includes('spazio'), rs.status());
  await red.ctx.close();

  // 7. Senza JavaScript
  console.log('7. Senza JavaScript');
  php('scelte-scrivi', 'prova', '-');
  const nj = await entra(browser, 'prova', 'Collaudo-Officina-2026', { javaScriptEnabled: false });
  await dashboard(nj.p);
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('#db-personalizza-apri')]);
  esito('Personalizza apre la finestra già aperta', /personalizza=1/.test(nj.p.url()) && await nj.p.isVisible('#db-personalizza'));
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('#db-personalizza li[data-riquadro="bozze"] button')]);
  esito('Aggiungi funziona senza JavaScript', (await nellaDashboard(nj.p)).includes('bozze') && await nj.p.isVisible('#db-personalizza'));
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('form.db-togli-form:has(input[value="bozze"]) button')]);
  esito('Togli funziona senza JavaScript', !(await nellaDashboard(nj.p)).includes('bozze'));
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('form.db-togli-form:has(input[value="contenuti"]) button')]);
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('#db-personalizza-apri')]);
  esito('Torna come prima acceso dopo una scelta', !(await nj.p.$eval('#db-come-prima', b => b.disabled)));
  await Promise.all([nj.p.waitForNavigation(), nj.p.click('#db-come-prima')]);
  esito('Torna come prima funziona senza JavaScript', php('scelte', 'prova').scelte === null);
  esito('il menu Manuali senza JavaScript: i link ci sono nella pagina', (await nj.p.$$('#admin-manuali-menu a[href*="/scarica/manuale-"]')).length === 6);
  await nj.ctx.close();

  // 8. Il menu Manuali
  console.log('8. Il menu Manuali');
  await dashboard(p);
  const btn = '#admin-manuali-btn';
  esito('il pulsante Manuali è nella barra alta', !!(await p.$('.admin-topbar ' + btn)));
  esito('chiuso all\'inizio', await p.getAttribute(btn, 'aria-expanded') === 'false' && !(await p.isVisible('#admin-manuali-menu')));
  await p.click(btn);
  esito('si apre col clic (aria-expanded true)', await p.getAttribute(btn, 'aria-expanded') === 'true' && await p.isVisible('#admin-manuali-menu'));
  const link = await p.$$eval('#admin-manuali-menu a', l => l.map(a => ({ href: a.getAttribute('href'), target: a.target, rel: a.rel, testo: a.textContent.trim() })));
  esito('sei manuali', link.length === 6, link);
  esito('ognuno verso /scarica/<manuale>/ del sito ufficiale', MANUALI.every((m, i) => link[i] && new RegExp('^https?://[^/]+/scarica/' + m + '/$').test(link[i].href)), link.map(l => l.href));
  esito('un solo sito ufficiale, mai scritto due volte', new Set(link.map(l => new URL(l.href).origin)).size === 1 && link.every(l => !/\/\/.*\/\/|scarica\/scarica/.test(l.href)));
  esito('in una scheda nuova con rel noopener', link.every(l => l.target === '_blank' && /noopener/.test(l.rel)));
  esito('il nome dice che è un PDF in una scheda nuova', link.every(l => /PDF/.test(l.testo)));
  await p.keyboard.press('ArrowDown');
  const f1 = await p.evaluate(() => document.activeElement && document.activeElement.getAttribute('data-manuale'));
  await p.keyboard.press('ArrowDown');
  const f2 = await p.evaluate(() => document.activeElement && document.activeElement.getAttribute('data-manuale'));
  await p.keyboard.press('End');
  const f3 = await p.evaluate(() => document.activeElement && document.activeElement.getAttribute('data-manuale'));
  esito('frecce e Fine muovono il fuoco fra i manuali', f1 === 'manuale-generale' && f2 === 'manuale-widget' && f3 === 'manuale-temi', [f1, f2, f3]);
  await p.keyboard.press('Escape');
  esito('Esc chiude e rimette il fuoco sul pulsante', !(await p.isVisible('#admin-manuali-menu')) && await p.evaluate(() => document.activeElement.id) === 'admin-manuali-btn');
  await p.click(btn); await p.click('h1');
  esito('un clic fuori lo chiude', !(await p.isVisible('#admin-manuali-menu')) && await p.getAttribute(btn, 'aria-expanded') === 'false');
  await p.goto(ADMIN + '/informazioni.php');
  const info = await p.$$eval('#info-manuali a[href*="/scarica/"]', l => l.map(a => a.getAttribute('href')));
  esito('Informazioni ha gli stessi sei link del menu', JSON.stringify(info) === JSON.stringify(link.map(l => l.href)), info);
  // il menu c'è in ogni pagina del pannello
  await p.goto(ADMIN + '/contenuti.php?tipo=articoli');
  esito('il pulsante c\'è anche nelle altre pagine', !!(await p.$(btn)));

  // 9. Al telefono
  console.log('9. Al telefono (390 px)');
  const tel = await entra(browser, 'prova', 'Collaudo-Officina-2026', { viewport: { width: 390, height: 844 } });
  php('scelte-scrivi', 'prova', JSON.stringify({ tolti: [], aggiunti: NUOVI }));
  await dashboard(tel.p);
  esito('la dashboard non scorre di lato', await tel.p.evaluate(() => document.documentElement.scrollWidth) <= 390);
  const bt = await tel.p.$eval(btn, b => { const r = b.getBoundingClientRect(); return [r.width, r.height, r.right]; });
  esito('il pulsante Manuali è un bersaglio da 44 px dentro la barra', bt[0] >= 44 && bt[1] >= 44 && bt[2] <= 390, bt);
  await tel.p.click(btn);
  const mr = await tel.p.$eval('#admin-manuali-menu', m => { const r = m.getBoundingClientRect(); return [r.left, r.right]; });
  esito('il menu aperto sta dentro lo schermo', mr[0] >= 0 && mr[1] <= 390 && await tel.p.evaluate(() => document.documentElement.scrollWidth) <= 390, mr);
  await tel.p.keyboard.press('Escape');
  const tb = await tel.p.$$eval('button.db-togli', l => l.map(b => { const r = b.getBoundingClientRect(); return Math.min(r.width, r.height); }));
  esito('i pulsanti Togli sono da 44 px', tb.length > 0 && tb.every(x => x >= 44), tb);
  await tel.p.click('#db-personalizza-apri'); await tel.p.waitForSelector('#db-personalizza[open]');
  const dr = await tel.p.$eval('#db-personalizza', d => { const r = d.getBoundingClientRect(); return [r.left, r.right]; });
  esito('la finestra Personalizza sta nello schermo', dr[0] >= 0 && dr[1] <= 390, dr);
  await tel.ctx.close();

  // 10. Accessibilità nei quattro aspetti
  if (process.env.AXE && fs.existsSync(process.env.AXE)) {
    console.log('10. axe-core nei quattro aspetti');
    const axe = fs.readFileSync(process.env.AXE, 'utf8');
    php('statistiche', '1');
    const ax = await entra(browser, 'prova', 'Collaudo-Officina-2026', { bypassCSP: true });
    for (const asp of ['aria', 'bottega', 'cosmo', 'lavagna']) {
      php('aspetto', 'prova', asp);
      for (const [nome, prima] of [['dashboard', null], ['menu aperto', async q => q.click(btn)], ['finestra aperta', async q => { await q.click('#db-personalizza-apri'); await q.waitForSelector('#db-personalizza[open]'); }]]) {
        await dashboard(ax.p);
        if (prima) await prima(ax.p);
        await ax.p.addScriptTag({ content: axe });
        const v = await ax.p.evaluate(async () => (await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
          // nested-interactive sui gruppi del menu laterale (summary con un link dentro) c'era già prima della 3.4.0: fuori da questa prova
          .map(x => ({ ...x, nodes: x.nodes.filter(n => !(x.id === 'nested-interactive' && /nav-gruppo/.test(n.target.join(' ')))) })).filter(x => x.nodes.length).map(x => x.id + ': ' + x.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')));
        esito(`axe ${asp}, ${nome}: zero problemi`, v.length === 0, v);
      }
    }
    php('aspetto', 'prova', 'aria');
    await ax.ctx.close();
    php('statistiche', '0');
  } else console.log('10. axe-core saltato (manca AXE)');

  // pulizia
  for (const [u] of utenti) php('utente-via', u);
  php('scelte-scrivi', 'prova', sceltePrima ? JSON.stringify(sceltePrima) : '-');
  if (MODO === 'aggiornato') { /* il sito aggiornato resta senza primi_passi, come prima */ }
  await browser.close();
  console.log(`\nprova-340-dashboard: ${ok}/${ok + ko}` + (ko ? ' (KO ' + ko + ')' : ''));
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
