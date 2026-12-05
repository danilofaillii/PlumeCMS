// plumeCMS 3.0.0, gruppo nucleo: le schermate del manuale d'uso (cms/docs/immagini/manuale-uso/300-nucleo-*.jpg, JPEG qualità 55,
// larghe 1280 px). Prepara da sola gli esempi (Studio Faro) su un sito col kit Attività appena installato, poi fotografa.
// uso: node prove/schermate-300-nucleo.js <base> <cartella del CMS> [cartella di uscita] [porta del servizio AI finto, 9814]
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs'), os = require('os'), path = require('path'), http = require('http');
const pnConferme = require('./conferme-pannello.js');

const B = (process.argv[2] || '').replace(/\/$/, ''), DIR = process.argv[3];
const OUT = process.argv[4] || path.join(__dirname, '..', 'cms', 'docs', 'immagini', 'manuale-uso');
const PORTA_AI = process.argv[5] || '9814';
if (!B || !DIR) { console.error('uso: node prove/schermate-300-nucleo.js <base> <cartella del CMS> [uscita] [porta AI]'); process.exit(2); }
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 's300n-'));
const cli = (...a) => execFileSync('php', [path.join(__dirname, 'nucleo-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
const sql = (q) => JSON.parse(cli('sql', q));
const albero = (n, o) => { const f = path.join(TMP, n + '.json'); fs.writeFileSync(f, JSON.stringify(o)); return f; };
const sez = (id, imp, figli) => ({ id, tipo: 'sezione', impostazioni: imp || {}, figli: figli || [] });
const col = (id, figli) => ({ id, tipo: 'colonna', impostazioni: {}, figli });
const wid = (id, tipo, imp) => ({ id, tipo, impostazioni: imp });
const pagina = (slug, titolo, el) => JSON.parse(cli('pagina', slug, titolo, albero(slug, { elementi: el }))).id;
const prendi = (p, ua) => new Promise((r) => { const u = new URL(B + p); http.get({ host: u.hostname, port: u.port, path: u.pathname + u.search, headers: { 'User-Agent': ua, 'Accept-Language': 'it' } }, (x) => { x.resume(); x.on('end', r); }).on('error', r); });
const foto = async (p, nome, clip) => { await p.screenshot({ path: path.join(OUT, '300-nucleo-' + nome + '.jpg'), type: 'jpeg', quality: 55, clip: clip || { x: 0, y: 0, width: 1280, height: 800 } }); console.log('fatta ' + nome); };

(async () => {
  cli('config', 'CMS_AI_PROVA', 'true');
  cli('sede', JSON.stringify([{ id: 'faro', nome: 'Studio Faro', via: 'Via Roma 1', cap: '40121', citta: 'Bologna', telefono: '051 1234567', email: 'info@studiofaro.it', principale: true,
    orari: { lun: '9:00-13:00, 15:00-19:00', mar: '9:00-13:00, 15:00-19:00', mer: '9:00-13:00, 15:00-19:00', gio: '9:00-13:00, 15:00-19:00', ven: '9:00-13:00, 15:00-19:00', sab: '9:00-12:30', dom: '' } }]));
  const invito = JSON.parse(cli('modello', 'globale', 'Invito a prenotare', albero('inv', { elementi: [sez('in1', {}, [col('in2', [
    wid('in3', 'titolo', { occhiello: 'Siamo aperti', testo: 'Prenota una visita da *Studio Faro*', livello: 'h2' }),
    wid('in4', 'testo', { contenuto: '<p>Oggi siamo aperti {{dato:orari_oggi}}. Chiama o scrivi: ti rispondiamo in giornata.</p>' }),
    wid('in5', 'pulsanti', { voci: [{ testo: 'Chiama {{dato:telefono}}', link: '{{dato:telefono}}' }, { testo: 'Scrivi una email', link: '{{dato:email}}', stile: 'filo' }] })])])] }))).id;
  const scheda = JSON.parse(cli('modello', 'scheda', 'Scheda degli articoli', albero('sch', { elementi: [sez('sc1', {}, [col('sc2', [
    wid('sc3', 'titolo', { occhiello: '{{campo:data}}', testo: '{{campo:titolo}}', livello: 'h3' }),
    wid('sc4', 'testo', { contenuto: '<p>{{campo:riassunto}}</p>' }),
    wid('sc5', 'pulsanti', { voci: [{ testo: 'Leggi', link: '{{campo:link}}', stile: 'filo' }] })])])] }))).id;
  pagina('prenota-visita', 'Prenota una visita', [
    sez('pv1', {}, [col('pv2', [
      wid('pv3', 'titolo', { occhiello: 'Studio Faro, Bologna', testo: 'Una visita senza attese', livello: 'h1', wn_varianti: [
        { quando: 'campagna', modo: 'uguale', valore: 'dicembre', titolo: 'Dicembre: la prima visita costa meno' },
        { quando: 'ritorno', titolo: 'Bentornato: prenota la prossima visita' }] }),
      wid('pv4', 'testo', { contenuto: '<p>Chiamaci al {{dato:telefono}} o passa in {{dato:indirizzo}}.</p>' }),
      wid('pv5', 'titolo', { testo: 'Offerta valida fino a fine mese', livello: 'h3', wn_campagna_modo: 'uguale', wn_campagna_param: 'utm_campaign', wn_campagna_valore: 'dicembre', wn_data_a: new Date().getFullYear() + '-12-31T23:59' }),
      wid('pv6', 'titolo', { testo: 'Il sabato siamo aperti solo la mattina', livello: 'h3', wn_giorni_modo: 'scelti', wn_g6: true }),
    ])]),
    sez('pv9', { wn_globale: invito }, [])]);
  for (const [s, t] of [['servizi-faro', 'I nostri servizi'], ['chi-siamo-faro', 'Chi siamo']]) pagina(s, t, [sez(s + '1', {}, [col(s + '2', [wid(s + '3', 'titolo', { testo: t, livello: 'h1' })])]), sez(s + '9', { wn_globale: invito }, [])]);
  pagina('notizie-faro', 'Notizie', [sez('nf1', {}, [col('nf2', [wid('nf3', 'titolo', { testo: 'Le ultime notizie', livello: 'h2' }), wid('nf4', 'articoli', { numero: 3, solo_pillar: false, wn_scheda: String(scheda) })])])]);
  pagina('home-prova-ab', 'Prova del titolo', [sez('abfaro1', {}, [col('ab2', [wid('ab3', 'titolo', { testo: 'Visite in giornata a Bologna', livello: 'h1' }), wid('ab4', 'pulsanti', { voci: [{ testo: 'Chiama {{dato:telefono}}', link: '{{dato:telefono}}' }] })])])]);

  const aiDir = fs.mkdtempSync(path.join(os.tmpdir(), 's300n-ai-'));
  const ai = spawn('php', ['-S', '127.0.0.1:' + PORTA_AI, path.join(__dirname, 'ai-finto.php')], { env: Object.assign({}, process.env, { AI_FINTO_DIR: aiDir }), stdio: 'ignore', detached: true });
  await new Promise((r) => setTimeout(r, 800));
  const br = await chromium.launch();
  try {
    const ctx = await br.newContext({ viewport: { width: 1280, height: 800 } });
    const p = await ctx.newPage();
    let nome = 'Titolo della home';
    pnConferme.on(p, (d) => (d.type() === 'prompt' ? d.accept(nome) : d.accept()));
    await p.goto(B + '/admin/login.php'); await p.fill('#username', 'prova'); await p.fill('#password', 'Collaudo-Officina-2026');
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
    const sel = async (s, pos, scheda) => {
      const tela = p.frameLocator('iframe').first();
      await tela.locator(s).first().click(pos ? { position: pos } : {}); await p.waitForTimeout(400);
      await p.locator('[role=tab]', { hasText: 'Modifica' }).first().click(); await p.waitForTimeout(200);
      if (scheda) { await p.locator('#ed-schede-controlli button', { hasText: scheda }).click(); await p.waitForTimeout(300); }
      return tela;
    };
    const idP = sql("SELECT id FROM {p}pages WHERE slug='prenota-visita'")[0].id;

    // 1. Quando si vede
    await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + idP); await p.waitForTimeout(2200);
    await sel('[data-ed-tipo=titolo] >> nth=1', null, 'Avanzate');
    const quando = p.locator('.ed-sez', { hasText: 'Quando si vede' }).first();
    if (await quando.count()) { await quando.evaluate((e) => { e.open = true; e.scrollIntoView({ block: 'start' }); }); await p.waitForTimeout(300); }
    await foto(p, 'quando');
    // 2. Testi diversi per chi arriva
    await sel('[data-ed-tipo=titolo]', null, 'Contenuto');
    const varianti = p.locator('.ed-sez', { hasText: 'Testi diversi per chi arriva' }).first();
    if (await varianti.count()) { await varianti.evaluate((e) => { e.open = true; e.scrollIntoView({ block: 'center' }); }); await p.waitForTimeout(300); }
    await foto(p, 'varianti');
    // 3. Inserisci dato del sito
    await sel('[data-ed-tipo=testo]', null, 'Contenuto');
    await p.locator('.wn-dati-b:visible').first().click(); await p.waitForTimeout(300);
    await foto(p, 'dati');
    await p.keyboard.press('Escape');
    // 4. Sezione globale nella pagina
    await sel('[data-ed-tipo=sezione] >> nth=1', { x: 6, y: 6 }, 'Avanzate');
    await foto(p, 'globale');
    // 5. Elenco delle sezioni globali e dei disegni delle schede
    await p.goto(B + '/admin/nucleo-sezioni.php?tipo=globale'); await foto(p, 'globali');
    const idS = sql("SELECT id FROM {p}modelli WHERE tipo='scheda' ORDER BY id DESC LIMIT 1")[0].id;
    await p.goto(B + '/admin/editor.php?tipo=modelli&id=' + idS); await p.waitForTimeout(2200);
    await sel('[data-ed-tipo=titolo]', null, 'Contenuto');
    await p.locator('.wn-dati-b:visible').nth(1).click(); await p.waitForTimeout(300);
    await foto(p, 'scheda');
    await p.keyboard.press('Escape');
    const idN = sql("SELECT id FROM {p}pages WHERE slug='notizie-faro'")[0].id;
    await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + idN); await p.waitForTimeout(2200);
    await sel('[data-ed-tipo=articoli]', null, 'Contenuto');
    const camp = p.locator('label', { hasText: 'Disegno della scheda' }).first();
    if (await camp.count()) await camp.scrollIntoViewIfNeeded();
    await foto(p, 'scheda-elenco');
    // 6. Prova A/B
    const idA = sql("SELECT id FROM {p}pages WHERE slug='home-prova-ab'")[0].id;
    await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + idA); await p.waitForTimeout(2200);
    await sel('[data-ed-tipo=sezione]', { x: 6, y: 6 }, 'Avanzate');
    await p.locator('.wn-riquadro button', { hasText: 'Crea la variante B' }).click(); await p.waitForTimeout(1500);
    const tela = p.frameLocator('iframe').first();
    await tela.locator('[data-ed-tipo=titolo]').nth(1).click(); await p.waitForTimeout(300);
    await p.locator('[role=tab]', { hasText: 'Modifica' }).first().click();
    await p.locator('#ed-schede-controlli button', { hasText: 'Contenuto' }).click(); await p.waitForTimeout(200);
    await p.locator('#ed-controlli .ed-tipo-testo input[type=text]').nth(1).fill('Prenota oggi, ti visitiamo domani'); await p.waitForTimeout(700);
    await tela.locator('[data-ed-tipo=sezione]').nth(1).click({ position: { x: 6, y: 6 } }); await p.waitForTimeout(300);
    await p.locator('#ed-schede-controlli button', { hasText: 'Avanzate' }).click(); await p.waitForTimeout(300);
    await foto(p, 'ab-editor');
    await p.click('#ed-pubblica'); await p.waitForTimeout(800); if (await p.locator('#ed-mancano-pubblica').isVisible().catch(() => false)) await p.click('#ed-mancano-pubblica'); await p.waitForTimeout(1500);
    const prova = sql("SELECT id FROM {p}wn_ab_prove ORDER BY id DESC LIMIT 1")[0].id;
    for (let i = 0; i < 60; i++) {
      const ua = 'Mozilla/5.0 (X11; Linux x86_64) Esempio/' + i;
      await prendi('/home-prova-ab/', ua);
      if (i % 9 === 0) cli('ab-contatto', 'telefono', ua, '127.0.0.1');
      if (i % 13 === 0) cli('ab-contatto', 'form', ua, '127.0.0.1');
    }
    await p.goto(B + '/admin/nucleo-ab.php?prova=' + prova); await foto(p, 'ab');
    // 7. Scrivi con l'AI
    await p.goto(B + '/admin/nucleo-ai.php');
    await p.check('input[name=acceso]'); await p.selectOption('#wn-ai-formato', 'openai');
    await p.fill('#wn-ai-indirizzo', 'http://127.0.0.1:' + PORTA_AI + '/v1'); await p.fill('#wn-ai-modello', 'modello-di-esempio');
    await p.fill('#wn-ai-chiave', 'chiave-di-prova');
    await Promise.all([p.waitForNavigation(), p.click('form.form-card button[type=submit]')]);
    await foto(p, 'ai-impostazioni');
    await p.goto(B + '/admin/editor.php?tipo=pagine&id=' + idP); await p.waitForTimeout(2200);
    await sel('[data-ed-tipo=titolo]', null, 'Contenuto');
    await p.locator('.wn-ai-b:visible').nth(1).click();
    await p.selectOption('#wn-ai select', 'nuovo'); await p.fill('#wn-ai textarea', 'un titolo che inviti a prenotare una visita');
    await p.click('.wn-ai-vai'); await p.waitForSelector('.wn-ai-propo');
    await foto(p, 'ai');
    // 8. Sul sito: la pagina con i dati veri
    await p.goto(B + '/prenota-visita/?utm_campaign=dicembre'); await p.waitForTimeout(500); await foto(p, 'sito');
    await ctx.close();
  } finally {
    await br.close();
    try { process.kill(-ai.pid); } catch (e) {}
  }
})().catch((e) => { console.error(e); process.exit(1); });
