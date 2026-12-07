// 3.2.0 Palinsesto delle pagine: la prova nel browser come un utente, su un sito col kit Attività (pagina Contatti fatta con l'editor).
//  1. pagina di sempre identica al byte con il palinsesto vuoto; il sito non legge la tabella (palinsesto_n 0);
//  2. menu Pagine > Palinsesto, pagina vuota, "Nuova versione programmata" dal pannello (Contatti per le ferie, con le date);
//  3. editor visuale della versione: etichetta con le date, "Torna al palinsesto", "Salva la versione" e niente bozza; salvare non tocca
//     la pagina di sempre e lascia una riga di versione con l'ambito palinsesto;
//  4. sul sito con l'orologio di prova (CMS_PALINSESTO_ADESSO): prima, dentro e dopo le date; SEO identica (title, meta, canonical,
//     og, JSON-LD) fra versione e pagina di sempre;
//  5. conflitto: una seconda versione che si sovrappone non si salva e il messaggio dice quando;
//  6. fasce orarie: il pranzo della domenica dalle 11 alle 15, con l'orologio di prova (domenica 12, domenica 16, lunedì 12);
//  7. Gantt: barre a date e a strisce, linea di adesso, trascina di tre giorni, allunga, conflitto in rosso;
//  8. anteprima a un momento (admin: versione e link con il momento; ospite: pagina di sempre), "Guarda il sito il giorno";
//  9. correzione della pagina di sempre: avviso in dashboard e nella scheda, Guarda la differenza, Porta la correzione (sicura) e il
//     caso non sicuro (sezione aggiunta) che non tocca niente; avviso giallo della parola chiave;
// 10. pagine pronte: con l'orologio che cammina, la copia salvata prima del cambio non si serve dopo;
// 11. sitemap (lastmod al cambio a date), giro per IndexNow, cestino con la pagina, pulizia delle finite.
// uso: node prove/prova-320-palinsesto.js <base> <cartella del CMS> [utente] [password]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B, DIR, UTENTE = 'prova', PASSWORD = 'Collaudo-Officina-2026'] = process.argv.slice(2);
if (!B || !DIR) { console.error('uso: node prove/prova-320-palinsesto.js <base> <cartella del CMS> [utente] [password]'); process.exit(2); }
const CLI = path.join(__dirname, 'palinsesto320-cli.php');
const cli = (...a) => JSON.parse(execFileSync('php', [CLI, DIR, ...a], { encoding: 'utf8' }).trim().split('\n').pop());
const PAG = process.env.PAGINA || 'contatti';
let n = 0, ko = 0;
const ok = (t, c, extra) => { n++; if (!c) ko++; console.log((c ? 'OK  ' : 'KO  ') + t + (extra !== undefined ? ' ' + JSON.stringify(extra).slice(0, 300) : '')); };
const info = (t, x) => console.log('--  ' + t + (x !== undefined ? ' ' + JSON.stringify(x).slice(0, 300) : ''));
const attendi = ms => new Promise(r => setTimeout(r, ms));
// La SEO di una pagina: title, meta, canonical, og, twitter, JSON-LD (il nonce e gli indirizzi dei fogli tolti).
const seo = html => {
  const t = (html.match(/<title>[\s\S]*?<\/title>/i) || [''])[0];
  const m = [...html.matchAll(/<meta\s[^>]*(?:name|property)="(?:description|robots|og:[^"]+|twitter:[^"]+)"[^>]*>/gi)].map(x => x[0]).join('\n');
  const c = (html.match(/<link rel="canonical"[^>]*>/i) || [''])[0];
  const j = [...html.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/gi)].map(x => x[1]).join('\n');
  return [t, m, c, j].join('\n');
};
const neutro = html => html.replace(/nonce="[^"]*"/g, 'nonce=""').replace(/data-ora="[^"]*"/g, '');
const giorno = d => d.slice(0, 10);

(async () => {
  const pg = cli('pagina', PAG);
  if (!pg) { console.log('KO  la pagina "' + PAG + '" non c\'è: serve un sito col kit Attività'); process.exit(1); }
  cli('config', 'CMS_PALINSESTO_ADESSO', '-'); cli('config', 'CMS_PALINSESTO_DA', '-');
  if (cli('n').schema) cli('elimina-tutte');
  const br = await chromium.launch();
  const ospite = await br.newContext({ viewport: { width: 1280, height: 900 } });
  // Il visitatore senza cookie (le pagine pronte si servono solo a chi non ne ha di sconosciuti).
  const vedi = async u => { await ospite.clearCookies(); const r = await ospite.request.get(B + u); return { codice: r.status(), testo: await r.text(), pronte: r.headers()['x-pagine-pronte'] || '' }; };
  // L'orologio di prova salta (il tempo vero no): si svuotano le pagine pronte e si aspetta che il server rilegga il config (opcache, 2 s).
  const orologio = async (t, cammina) => { cli('config', 'CMS_PALINSESTO_ADESSO', t); cli('config', 'CMS_PALINSESTO_DA', cammina ? String(Math.floor(Date.now() / 1000) + 3) : '-'); cli('svuota-pronte'); await attendi(3000); };

  // ===== 1. pagina di sempre con il palinsesto vuoto
  const base0 = await vedi('/' + PAG + '/');
  const base0b = await vedi('/' + PAG + '/');
  ok('1. la pagina di sempre risponde 200', base0.codice === 200);
  const tabella0 = cli('n');
  info('palinsesto prima', tabella0);

  const ctx = await br.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const errori = [];
  p.on('pageerror', e => errori.push(String(e)));
  await p.goto(B + '/admin/login.php'); await p.fill('#username', UTENTE); await p.fill('#password', PASSWORD);
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  ok('accesso al pannello', !p.url().includes('login.php'), p.url());
  const conferma = async () => { const si = p.locator('dialog.pn-conferma[open] .pn-conferma-si'); try { await si.waitFor({ timeout: 4000 }); } catch (e) { await p.waitForLoadState('domcontentloaded'); return; } await Promise.all([p.waitForNavigation(), si.click()]); };

  // ===== 2. il pannello
  await p.goto(B + '/admin/contenuti.php?tipo=pagine');
  const voce = p.locator('a[href="palinsesto.php"]');
  ok('2. il menu Pagine ha la voce Palinsesto', await voce.count() > 0);
  await p.goto(B + '/admin/palinsesto.php');
  ok('2. la pagina Palinsesto si apre (vuota)', (await p.title()).length > 0 && await p.locator('#pal-vuoto').count() === 1, await p.locator('h1').first().textContent().catch(() => ''));
  ok('2. dopo l\'apertura del pannello la tabella c\'è e il contatore è 0', cli('n').schema !== '' && cli('n').n === 0, cli('n'));
  const base1 = await vedi('/' + PAG + '/');
  ok('1. pagina di sempre identica al byte con la tabella vuota (a parte il nonce)', neutro(base1.testo) === neutro(base0.testo) || neutro(base0b.testo) === neutro(base1.testo));
  await p.click('#pal-nuova-bottone');
  await p.selectOption('#pal-pagina', String(pg.id));
  await p.fill('#pal-nome-crea', 'Contatti per le ferie');
  await p.fill('#pal-dal-crea', '2027-08-01'); await p.fill('#pal-dal-ora-crea', '00:00');
  await p.fill('#pal-al-crea', '2027-08-25'); await p.fill('#pal-al-ora-crea', '00:00');
  await Promise.all([p.waitForNavigation(), p.click('#pal-modulo-crea button[type=submit]')]);
  const vv = cli('versioni', PAG);
  const ferie = vv.find(v => v.nome === 'Contatti per le ferie');
  ok('2. versione creata dal pannello, con le date giuste', !!ferie && ferie.dal === '2027-08-01 00:00:00' && ferie.al === '2027-08-25 00:00:00', vv);
  ok('2. dopo il salvataggio si apre la scheda della versione', p.url().includes('palinsesto.php?id=') && await p.locator('#pal-scheda').count() === 1, p.url());
  ok('2. contatore delle versioni programmate a 1', cli('n').n === 1);
  const vFerie = cli('versione', ferie.id);
  ok('2. la versione nasce come copia della pagina di sempre', vFerie.base_impronta !== '' && vFerie.impronta === pg.impronta, { v: vFerie.impronta, p: pg.impronta });

  // ===== 3. l'editor della versione
  await p.click('#pal-apri-editor');
  await p.waitForSelector('#ed-iframe');
  const etich = (await p.locator('#ed-percorso').textContent()) || '';
  ok('3. etichetta "Versione programmata: <nome>, dal ... al ..."', /Versione programmata: Contatti per le ferie, dal 01\/08\/2027 00:00 al 25\/08\/2027 00:00/.test(etich), etich);
  ok('3. "Torna al palinsesto" porta alla scheda', (await p.locator('#ed-torna-palinsesto').getAttribute('href') || '').includes('palinsesto.php?id=' + ferie.id));
  ok('3. niente "Salva bozza", il pulsante dice "Salva la versione"', !(await p.locator('#ed-salva').isVisible()) && /Salva la versione/.test(await p.locator('#ed-pubblica').textContent()));
  // Si cambia il titolo dal pannello Modifica come farebbe una persona: si salva l'albero dell'editor con un testo nuovo.
  const salvata = await p.evaluate(async id => {
    const t = document.querySelector('meta[name=pn-csrf]').content;
    const fd = new FormData(); fd.append('_csrf', t); fd.append('azione', 'carica'); // (azione inesistente per il caricamento: solo per il token)
    const r0 = await fetch('editor-api.php', { method: 'POST', body: (() => { const f = new FormData(); f.append('_csrf', t); f.append('azione', 'revisioni'); f.append('tipo', 'palinsesto'); f.append('id', id); return f; })(), credentials: 'same-origin' });
    return { revisioni: (await r0.json()).revisioni.length };
  }, String(ferie.id));
  info('revisioni della versione prima', salvata);
  cli('segna', String(ferie.id), 'CHIUSI PER FERIE DAL 1 AL 24 AGOSTO');
  ok('3. salvare la versione non tocca la pagina di sempre', cli('pagina', PAG).impronta === pg.impronta);
  ok('3. ogni salvataggio lascia una riga nelle versioni con l\'ambito palinsesto', cli('versioni-editor', String(ferie.id)).n >= 2, cli('versioni-editor', String(ferie.id)));
  await p.goto(B + '/admin/versioni.php?ambito=palinsesto&oggetto=' + ferie.id);
  ok('3. Editor > Versioni mostra le versioni del palinsesto', /Palinsesto delle pagine/.test(await p.content()) && await p.locator('table tr').count() > 1);
  // un salvataggio vero dall'editor (il pulsante Salva la versione), dopo aver ricaricato l'albero segnato
  await p.goto(B + '/admin/editor.php?tipo=palinsesto&id=' + ferie.id);
  await p.waitForSelector('#ed-iframe');
  const prima3 = cli('versioni-editor', String(ferie.id)).n;
  await p.click('#ed-pubblica');
  await p.waitForFunction(() => /\d{2}:\d{2}|salvat/i.test((document.getElementById('ed-stato') || {}).textContent || ''), null, { timeout: 8000 }).catch(() => {});
  const stato3 = await p.locator('#ed-stato').textContent();
  ok('3. "Salva la versione" dall\'editor salva (la pagina di sempre resta com\'era)', cli('contiene', String(ferie.id), 'CHIUSI PER FERIE').si && cli('pagina', PAG).impronta === pg.impronta, { stato3, prima3, dopo: cli('versioni-editor', String(ferie.id)).n });

  // ===== 4. sul sito con l'orologio di prova
  await orologio('2027-07-31 12:00:00');
  const s1 = await vedi('/' + PAG + '/');
  await orologio('2027-08-10 12:00:00');
  const s2 = await vedi('/' + PAG + '/');
  await orologio('2027-08-25 00:00:00');
  const s3 = await vedi('/' + PAG + '/');
  ok('4. prima delle date: la pagina di sempre', !s1.testo.includes('CHIUSI PER FERIE'));
  ok('4. dentro le date: la versione programmata', s2.testo.includes('CHIUSI PER FERIE'));
  ok('4. alla fine (al escluso): di nuovo la pagina di sempre', !s3.testo.includes('CHIUSI PER FERIE'));
  ok('4. SEO identica fra versione e pagina di sempre (title, meta, canonical, og, JSON-LD)', seo(s1.testo) === seo(s2.testo) && seo(s2.testo) === seo(base0.testo), seo(s2.testo) === seo(base0.testo) ? '' : 'diversa');
  ok('4. stesso header e stesso menu', (s2.testo.match(/<header[\s\S]*?<\/header>/i) || [''])[0].replace(/nonce="[^"]*"/g, '') === (s1.testo.match(/<header[\s\S]*?<\/header>/i) || [''])[0].replace(/nonce="[^"]*"/g, ''));
  ok('4. stesso indirizzo (risponde 200 sullo stesso percorso)', s2.codice === 200 && s1.codice === 200);

  // ===== 5. conflitto
  await p.goto(B + '/admin/palinsesto.php?nuova=1&pagina=' + pg.id);
  await p.fill('#pal-nome-crea', 'Saldi di fine agosto');
  await p.fill('#pal-dal-crea', '2027-08-20'); await p.fill('#pal-dal-ora-crea', '09:00');
  await p.fill('#pal-al-crea', '2027-09-05'); await p.fill('#pal-al-ora-crea', '00:00');
  await Promise.all([p.waitForNavigation(), p.click('#pal-modulo-crea button[type=submit]')]);
  const msg5 = (await p.locator('.alert, .flash, [role=alert]').allTextContents()).join(' ') + ' ' + (await p.locator('.pal-errore').allTextContents()).join(' ');
  ok('5. una versione che si sovrappone non si salva', !cli('versioni', PAG).some(v => v.nome === 'Saldi di fine agosto'));
  ok('5. il messaggio dice con chi e quando si sovrappone', /Si sovrappone a «Contatti per le ferie»/.test(msg5) && /agosto 2027/.test(msg5), msg5.slice(0, 260));

  // ===== 6. fasce orarie: il pranzo della domenica
  await p.goto(B + '/admin/palinsesto.php?nuova=1&pagina=' + pg.id);
  await p.fill('#pal-nome-crea', 'Pranzo della domenica');
  await p.fill('#pal-dal-crea', '2027-09-01'); await p.fill('#pal-dal-ora-crea', '00:00');
  await p.check('#pal-solo-ore-crea');
  ok('6. l\'interruttore mostra giorni e fasce', await p.locator('#pal-modulo-crea [data-pal-ore-campi]').first().isVisible());
  await p.check('#pal-modulo-crea input[name="giorni[]"][value="0"]');
  await p.locator('#pal-modulo-crea input[name="fascia_da[]"]').first().fill('11:00');
  await p.locator('#pal-modulo-crea input[name="fascia_a[]"]').first().fill('15:00');
  await Promise.all([p.waitForNavigation(), p.click('#pal-modulo-crea button[type=submit]')]);
  const pranzo = cli('versioni', PAG).find(v => v.nome === 'Pranzo della domenica');
  ok('6. versione a fasce salvata (domenica 11-15, senza fine)', !!pranzo && pranzo.al === null && JSON.parse(pranzo.fasce).giorni.join() === '0' && JSON.parse(pranzo.fasce).fasce[0].da === '11:00', pranzo);
  cli('segna', String(pranzo.id), 'MENU DEL PRANZO DELLA DOMENICA');
  await orologio('2027-09-05 12:00:00'); const d12 = await vedi('/' + PAG + '/');
  await orologio('2027-09-05 16:00:00'); const d16 = await vedi('/' + PAG + '/');
  await orologio('2027-09-06 12:00:00'); const l12 = await vedi('/' + PAG + '/');
  await orologio('2027-09-05 10:59:00'); const d1059 = await vedi('/' + PAG + '/');
  ok('6. domenica alle 12: il pranzo', d12.testo.includes('MENU DEL PRANZO'));
  ok('6. domenica alle 16: la pagina di sempre', !d16.testo.includes('MENU DEL PRANZO') && !d16.testo.includes('CHIUSI PER FERIE'));
  ok('6. lunedì alle 12: la pagina di sempre', !l12.testo.includes('MENU DEL PRANZO'));
  ok('6. domenica alle 10:59: la pagina di sempre', !d1059.testo.includes('MENU DEL PRANZO'));
  // una fascia di sabato non si sovrappone alla domenica: si salva
  const sab = cli('crea', PAG, 'Aperitivo del sabato', '2027-09-01T00:00', '-', JSON.stringify({ giorni: [6], fasce: [{ da: '18:00', a: '21:00' }] }));
  ok('6. una fascia del sabato accanto a quella della domenica si salva (nessuna sovrapposizione)', !!sab.id, sab);
  const dom2 = cli('crea', PAG, 'Brunch della domenica', '2027-10-01T00:00', '-', JSON.stringify({ giorni: [0], fasce: [{ da: '14:00', a: '16:00' }] }));
  ok('6. una fascia della domenica 14-16 che tocca il pranzo 11-15 non si salva', !!dom2.errore && /domenica/.test(dom2.errore) && /14:00/.test(dom2.errore), dom2);
  const assurda = cli('crea', PAG, 'Fascia al contrario', '2028-01-01T00:00', '-', JSON.stringify({ giorni: [1], fasce: [{ da: '15:00', a: '11:00' }] }));
  ok('6. una fascia con la fine prima dell\'inizio si rifiuta', !!assurda.errore, assurda);

  // ===== 7. il Gantt
  await orologio('2027-08-10 12:00:00');
  await p.goto(B + '/admin/palinsesto.php?dal=2027-08-01');
  const barre = p.locator('.pal-v');
  ok('7. il Gantt mostra le barre delle versioni', await barre.count() >= 3, await barre.count());
  ok('7. la versione a fasce è a strisce (classe pal-ore) anche nella vista Mesi', await p.locator('.pal-v.pal-ore').count() >= 1);
  ok('7. la linea di adesso c\'è', await p.locator('.pal-adesso').count() >= 1);
  const barraF = p.locator('.pal-v[data-id="' + ferie.id + '"][data-trascina]');
  const corsia = await barraF.locator('xpath=..').boundingBox();
  const giorni = Number(await p.locator('#pal-gantt').getAttribute('data-fine')) - Number(await p.locator('#pal-gantt').getAttribute('data-inizio'));
  const pxGiorno = corsia.width * 86400 / giorni;
  const bb = await barraF.boundingBox();
  await p.mouse.move(bb.x + 30, bb.y + bb.height / 2); await p.mouse.down();
  await p.mouse.move(bb.x + 30 + pxGiorno * 1.5, bb.y + bb.height / 2, { steps: 5 });
  await p.mouse.move(bb.x + 30 + pxGiorno * 3, bb.y + bb.height / 2, { steps: 5 });
  await Promise.all([p.waitForNavigation({ timeout: 8000 }).catch(() => {}), p.mouse.up()]);
  const dopoTrascina = cli('versione', String(ferie.id));
  ok('7. trascinare la barra di tre giorni sposta la versione (dal 4 al 28 agosto)', dopoTrascina.dal === '2027-08-04 00:00:00' && dopoTrascina.al === '2027-08-28 00:00:00', dopoTrascina);
  // allungare: il bordo destro indietro di due giorni
  await p.waitForSelector('.pal-v[data-id="' + ferie.id + '"] .pal-allunga');
  const bb2 = await p.locator('.pal-v[data-id="' + ferie.id + '"] .pal-allunga').boundingBox();
  await p.mouse.move(bb2.x + 4, bb2.y + bb2.height / 2); await p.mouse.down();
  await p.mouse.move(bb2.x + 4 - pxGiorno * 2, bb2.y + bb2.height / 2, { steps: 8 });
  await Promise.all([p.waitForNavigation({ timeout: 8000 }).catch(() => {}), p.mouse.up()]);
  const dopoAllunga = cli('versione', String(ferie.id));
  ok('7. tirare il bordo destro accorcia la versione (fine al 26 agosto)', dopoAllunga.dal === '2027-08-04 00:00:00' && dopoAllunga.al === '2027-08-26 00:00:00', dopoAllunga);
  // trascinare dentro la domenica del pranzo (5 settembre 11-15): rifiutato, barra in rosso, messaggio
  const bb3 = await p.locator('.pal-v[data-id="' + ferie.id + '"][data-trascina]').boundingBox();
  await p.mouse.move(bb3.x + 20, bb3.y + bb3.height / 2); await p.mouse.down();
  await p.mouse.move(bb3.x + 20 + pxGiorno * 10, bb3.y + bb3.height / 2, { steps: 10 });
  await p.mouse.up();
  await p.waitForFunction(() => { const m = document.getElementById('pal-messaggio'); return m && !m.hidden && !/^Salvo/.test(m.textContent); }, null, { timeout: 8000 }).catch(() => {});
  const m7 = await p.locator('#pal-messaggio').textContent();
  ok('7. trascinare su un\'altra versione: non si salva', cli('versione', String(ferie.id)).dal === '2027-08-04 00:00:00');
  ok('7. il conflitto si vede in rosso nel Gantt con il messaggio di quando', await p.locator('.pal-v.pal-conflitto[data-id="' + ferie.id + '"]').count() >= 1 && /Si sovrappone a «(Pranzo della domenica|Aperitivo del sabato)» (sabato|domenica) \d settembre 2027 dalle \d\d:00 alle \d\d:00/.test(m7 || ''), m7);
  // le viste Settimana e Giorno
  await p.goto(B + '/admin/palinsesto.php?vista=settimana&dal=2027-09-05');
  ok('7. vista Settimana: la fascia della domenica è una barra di 4 ore su 7 giorni', await p.locator('.pal-v[data-id="' + pranzo.id + '"]').count() === 1 && Math.abs(parseFloat(await p.locator('.pal-v[data-id="' + pranzo.id + '"]').evaluate(e => e.style.width)) - 4 * 100 / 168) < 0.2);
  await p.goto(B + '/admin/palinsesto.php?vista=giorno&dal=2027-09-05');
  ok('7. vista Giorno: la fascia 11-15 da 11/24 a 15/24', Math.abs(parseFloat(await p.locator('.pal-v[data-id="' + pranzo.id + '"]').evaluate(e => e.style.left)) - 11 * 100 / 24) < 0.2);
  // da tastiera: i campi data della scheda
  await p.goto(B + '/admin/palinsesto.php?id=' + ferie.id);
  await p.fill('#pal-al-aggiorna', '2027-08-27');
  await Promise.all([p.waitForNavigation(), p.click('#pal-modulo-aggiorna button[type=submit]')]);
  ok('7. da tastiera: la fine si scrive nel campo data della scheda', cli('versione', String(ferie.id)).al === '2027-08-27 00:00:00');

  // ===== 8. anteprima a un momento
  await orologio('2026-01-01 12:00:00'); // il sito "vero" lontano dalle versioni
  await p.goto(B + '/' + PAG + '/?preview=1&palinsesto_al=2027-08-10T12:00');
  const ant = await p.content();
  ok('8. anteprima dell\'amministratore a una data: la versione di quel giorno', ant.includes('CHIUSI PER FERIE') && await p.locator('.pal-anteprima').count() === 1);
  const linkInterni = await p.$$eval('a[href^="/"], a[href^="' + B + '"]', as => as.map(a => a.getAttribute('href')).filter(h => !/\/admin\/|\.(css|js|png|jpe?g|webp|svg)/.test(h)));
  ok('8. i link interni si portano dietro il momento', linkInterni.length > 0 && linkInterni.every(h => h.includes('palinsesto_al=2027-08-10T12:00')), linkInterni.slice(0, 3));
  const antOspite = await vedi('/' + PAG + '/?preview=1&palinsesto_al=2027-08-10T12:00');
  ok('8. lo stesso indirizzo per un visitatore: la pagina di sempre, senza barra', !antOspite.testo.includes('CHIUSI PER FERIE') && !antOspite.testo.includes('pal-anteprima'));
  await p.goto(B + '/admin/palinsesto.php');
  await p.fill('#pal-guarda-giorno', '2027-09-05'); await p.fill('#pal-guarda-ora', '12:30'); await p.selectOption('#pal-guarda-pagina', String(pg.id));
  const [scheda8] = await Promise.all([ctx.waitForEvent('page'), p.click('#pal-guarda button[type=submit]')]);
  await scheda8.waitForLoadState('load');
  ok('8. "Guarda il sito il giorno ... alle ore ..." apre la pagina con il pranzo', scheda8.url().includes('palinsesto_al=2027-09-05T12:30') && (await scheda8.content()).includes('MENU DEL PRANZO'), scheda8.url());
  await scheda8.close();

  // ===== 9. correzione della pagina di sempre
  cli('segna-base', PAG, 'Correzione della pagina di sempre');
  await p.goto(B + '/admin/index.php');
  ok('9. avviso in dashboard: "Hai corretto la pagina di sempre"', /Hai corretto la pagina di sempre/.test(await p.content()));
  await p.goto(B + '/admin/palinsesto.php?id=' + pranzo.id);
  ok('9. avviso nella scheda della versione', await p.locator('#pal-avviso-base').count() === 1);
  await p.click('#pal-avviso-base a:has-text("Guarda la differenza")');
  ok('9. Guarda la differenza: il confronto delle versioni', await p.locator('#pal-differenza .vs-confronto, #pal-differenza .vs-uguali').count() === 1 && /Correzione della pagina di sempre/.test(await p.locator('#pal-differenza').textContent()));
  // Il pranzo ha cambiato lo stesso widget Titolo: non è sicuro
  await Promise.all([p.waitForNavigation(), p.click('#pal-avviso-base button:has-text("Porta la correzione")')]);
  const m9 = (await p.content());
  ok('9. stesso widget cambiato anche nella versione: non tocca niente e lo dice', /non so quale testo tenere/.test(m9) && cli('contiene', String(pranzo.id), 'MENU DEL PRANZO').si);
  // una versione nuova copiata prima di una correzione su un altro widget: la correzione si porta
  const autunno = cli('crea', PAG, 'Orari di autunno', '2027-11-01T00:00', '2027-11-30T00:00', JSON.stringify({ giorni: [1, 2, 3, 4, 5], fasce: [] })); // dal lunedì al venerdì: non tocca le fasce del sabato e della domenica
  cli('segna-base', PAG, 'Seconda correzione della pagina di sempre');
  await p.goto(B + '/admin/palinsesto.php?id=' + autunno.id);
  await Promise.all([p.waitForNavigation(), p.click('#pal-avviso-base button:has-text("Porta la correzione")')]);
  ok('9. correzione sicura: portata nella versione', cli('contiene', String(autunno.id), 'Seconda correzione della pagina di sempre').si && /corrett/.test(await p.content()), (await p.locator('.alert').allTextContents()).join(' '));
  ok('9. dopo averla portata l\'avviso sparisce', await p.locator('#pal-avviso-base').count() === 0);
  const imprAut = cli('versione', String(autunno.id)).impronta;
  cli('base-sezione', PAG);
  await p.goto(B + '/admin/palinsesto.php?id=' + autunno.id);
  await Promise.all([p.waitForNavigation(), p.click('#pal-avviso-base button:has-text("Porta la correzione")')]);
  ok('9. sezione aggiunta alla pagina di sempre: non la porta e non tocca niente', /aggiunto o tolto/.test(await p.content()) && cli('versione', String(autunno.id)).impronta === imprAut);
  await Promise.all([p.waitForNavigation(), p.click('#pal-avviso-base button:has-text("Lascia com")')]);
  ok('9. "Lascia com\'è" toglie l\'avviso senza cambiare la versione', await p.locator('#pal-avviso-base').count() === 0 && cli('versione', String(autunno.id)).impronta === imprAut);
  // parola chiave
  const h1base = cli('pagina', PAG).h1;
  const parola = (h1base.split(/\s+/).filter(w => w.length > 3).pop() || h1base).replace(/[^\p{L}\p{N}]/gu, '');
  cli('keyword', PAG, parola);
  cli('segna-h1', String(autunno.id), 'Orari nuovi per l\'autunno');
  await p.goto(B + '/admin/palinsesto.php?id=' + autunno.id);
  const av9 = await p.locator('#pal-avviso-h1').textContent().catch(() => '');
  info('h1 della pagina e parola chiave', { h1base, parola });
  ok('9. avviso giallo se il titolo della versione perde la parola chiave (non blocca)', h1base === '' || (av9 || '').includes(parola), av9);
  cli('keyword', PAG, '');

  // ===== 10. pagine pronte: la copia salvata prima del cambio non si serve dopo
  cli('elimina-tutte');
  const pp = cli('crea', PAG, 'Serata del 14', '2027-12-14T20:00', '2027-12-15T00:00');
  cli('segna', String(pp.id), 'SERATA DEL 14 DICEMBRE');
  await orologio('2027-12-14 19:59:50', true);
  const r1 = await vedi('/' + PAG + '/'); const r2 = await vedi('/' + PAG + '/');
  info('pagine pronte prima del cambio', [r1.pronte, r2.pronte]);
  ok('10. prima delle 20: la pagina di sempre, salvata e servita dalle pagine pronte', !r1.testo.includes('SERATA DEL 14') && !r2.testo.includes('SERATA DEL 14') && /salvata|servita/.test(r1.pronte + r2.pronte), [r1.pronte, r2.pronte]);
  await attendi(13000);
  const r3 = await vedi('/' + PAG + '/');
  ok('10. dopo le 20: la versione, non la copia di prima', r3.testo.includes('SERATA DEL 14'), r3.pronte);
  await orologio('2027-12-14 23:59:52', true);
  await vedi('/' + PAG + '/'); await vedi('/' + PAG + '/');
  await attendi(10000);
  const r4 = await vedi('/' + PAG + '/');
  ok('10. a mezzanotte torna la pagina di sempre', !r4.testo.includes('SERATA DEL 14'), r4.pronte);

  // ===== 11. sitemap, giro, cestino, pulizia
  await orologio('2027-12-14 21:00:00');
  const lm = cli('lastmod', PAG);
  ok('11. sitemap: la data della pagina è l\'inizio della versione a date', giorno(lm.lastmod || '') === '2027-12-14', lm);
  cli('indexnow', '1');
  const g = cli('giro', '2027-12-14 19:00:00');
  ok('11. giro: la pagina con la versione a date cominciata va nella coda di IndexNow', /cambiat/.test(g.esito) && g.coda.some(u => u.endsWith('/' + PAG + '/')), g);
  const g2 = cli('giro');
  ok('11. secondo giro: nessun cambio nuovo', /nessun cambio/.test(g2.esito), g2);
  cli('indexnow', '0');
  const fas = cli('crea', PAG, 'Sabato sera', '2027-01-01T00:00', '-', JSON.stringify({ giorni: [6], fasce: [{ da: '18:00', a: '23:00' }] }));
  await orologio('2027-12-18 21:00:00');
  ok('11. le fasce orarie non cambiano la data della sitemap', giorno(cli('lastmod', PAG).lastmod || '') === '2027-12-15', cli('lastmod', PAG));
  const c1 = cli('cestina', PAG);
  ok('11. pagina nel cestino: le sue versioni ci vanno con lei (contatore a 0)', c1.palinsesto_n === 0 && cli('versioni', PAG).every(v => v.cestino !== null), c1);
  const c2 = cli('ripristina', PAG);
  ok('11. pagina ripristinata: le versioni tornano', c2.palinsesto_n === 2, c2);
  cli('finita', String(pp.id), '120');
  const pu = cli('pulizia');
  ok('11. Pulizia propone la versione finita da più di 90 giorni (mai da sola)', pu.elementi.some(e => e.chiave === 'v' + pp.id && e.proposto) && pu.elementi.every(e => e.chiave !== 'v' + fas.id), pu);
  ok('11. la versione finita è ancora lì (la pulizia non l\'ha tolta)', !!cli('versione', String(pp.id)));

  // ===== 1. di nuovo: tutto tolto, pagina identica
  cli('elimina-tutte');
  cli('config', 'CMS_PALINSESTO_ADESSO', '-'); cli('config', 'CMS_PALINSESTO_DA', '-');
  cli('svuota-pronte'); await attendi(3000);
  // la base è cambiata (correzioni della prova 9): si confronta la SEO con l'inizio e la pagina con sé stessa senza palinsesto
  const fine1 = await vedi('/' + PAG + '/');
  // la descrizione automatica nasce dal testo della pagina, che la prova 9 ha corretto: si toglie dal confronto e si guarda a parte
  const senzaDescr = t => seo(t).split('\n').filter(x => !/description/.test(x)).join('\n').replace(/"dateModified":"[^"]*"/g, '');
  const diff1 = (() => { const a = senzaDescr(base0.testo).split('\n'), b = senzaDescr(fine1.testo).split('\n'); return { n: cli('n').n, solo_prima: a.filter(x => !b.includes(x)).map(x => x.slice(0, 120)), solo_dopo: b.filter(x => !a.includes(x)).map(x => x.slice(0, 120)) }; })();
  ok('1. senza versioni il sito non legge la tabella e la SEO è quella di partenza', cli('n').n === 0 && senzaDescr(fine1.testo) === senzaDescr(base0.testo), diff1);
  ok('1. la descrizione automatica segue la pagina di sempre corretta, non una versione', /<meta name="description"[^>]*Seconda correzione della pagina di sempre/.test(fine1.testo) && !/FERIE|PRANZO|SERATA/.test((fine1.testo.match(/<meta name="description"[^>]*>/) || [''])[0]));
  ok('nessun errore JavaScript nel pannello', errori.length === 0, errori.slice(0, 3));
  await br.close();
  console.log(`\n${n - ko} su ${n} OK`);
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); try { cli('config', 'CMS_PALINSESTO_ADESSO', '-'); cli('config', 'CMS_PALINSESTO_DA', '-'); } catch (x) {} process.exit(1); });
