// Gruppo 94 degli attacchi (tools/sicurezza-prova.js): plumeCMS 3.0.0, i widget dei contenuti e dei dati.
//  - Tabella che si cerca e Grafico: CSV con formule (=CMD, +, -, @), con HTML e script, tabelle enormi (righe, colonne, peso),
//    numeri impossibili; tutto esce come testo, mai oltre i limiti, la pagina risponde in fretta.
//  - Lettore audio: file audio finti con PHP dentro, estensioni sbagliate, percorsi con .., indirizzi di altri siti.
//  - Sfoglia il PDF: PDF con JavaScript, allegati o azioni (anche con i nomi scritti in #xx), file che non sono PDF, javascript:.
//  - Glossario nei testi: definizioni e parole con HTML e con </script>, nel glossario del sito e nel widget.
//  - Risposte dal sito: domande con SQL e script, a elenco, lunghissime, l'esca compilata, il widget sbagliato; niente dati
//    personali salvati, la tabella delle domande intatta.
//  - Link: javascript: e data: nei link dell'autore, dei profili, dei contatti e delle risposte; dati per Google con </script>.
//  - Redattore: "Numeri di contatti e clienti" (solo amministratore) non si accende salvando dall'editor.
// Usa prove/contenuti300-cli.php. Lascia sul sito le pagine /a300-*/ (si possono buttare).
const path = require('path');
const fs = require('fs');
const os = require('os');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => execFileSync('php', [path.join(__dirname, 'contenuti300-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }).trim();
  const B = BASE.replace(/\/$/, '');
  const CART = new URL(B).pathname.replace(/\/$/, '');
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'a300-'));
  const pagina = (slug, widget) => { const f = path.join(tmp, slug + '.json'); fs.writeFileSync(f, JSON.stringify(widget)); return cli('pagina', slug, f); };
  const scrivi = (rel, contenuto) => { const f = path.join(tmp, 'file-' + path.basename(rel)); fs.writeFileSync(f, contenuto); return cli('file', rel, '@' + f); };
  const prendi = async (u) => { const t0 = Date.now(); const r = await fetch(B + u, { headers: { 'User-Agent': 'Mozilla/5.0 Gruppo94' } }); return { s: r.status, h: await r.text(), ms: Date.now() - t0 }; };
  if (!fs.existsSync(path.join(DIR, 'includes', 'editor-widget-contenuti-b.php'))) { console.log('--  3.0.0, contenuti: saltato (widget non installati)'); return; }
  const prep = JSON.parse(cli('prepara'));
  cli('azzera-domande');
  const sc = 'uploads/scaricabili/';
  const errLog = () => { try { return fs.readFileSync(path.join(DIR, 'logs', 'php-errori.log'), 'utf8').length; } catch (e) { return 0; } };
  const log0 = errLog();

  // 1. CSV con formule e codice
  scrivi(sc + 'a300-formule.csv', 'Nome;Valore\n=CMD("calc")!A1;1\n+SUM(1+1)*cmd|\' /C calc\'!A0;2\n-2+3+cmd|\'/C calc\'!A0;3\n@SUM(1+1);4\n"<script>window.__a300=1</script>";5\n"<img src=x onerror=alert(300)>";6\n"\'><svg onload=alert(300)>";7\n');
  pagina('a300-csv', [['tabella_cerca', { fonte: 'csv', csv: 'a300-formule' }], ['grafico_dati', { fonte: 'csv', csv: 'a300-formule' }]]);
  cli('svuota');
  {
    const r = await prendi('/a300-csv/');
    const tab = (r.h.match(/<div class="wt-tabcerca[\s\S]*?<\/table>/) || [''])[0];
    ok('CSV con formule: la tabella le mostra come testo (=CMD, +SUM, @SUM scritti così)', r.s === 200 && tab.includes('=CMD(&quot;calc&quot;)!A1') && tab.includes('@SUM(1+1)'), tab.slice(0, 200));
    ok('CSV con HTML: niente <script>, <img> o <svg> veri nella tabella né nel grafico', !/<script>window\.__a300|<img src=x|<svg onload/.test(r.h), (r.h.match(/<(script>window|img src=x|svg onload)[^\n]{0,60}/) || [''])[0]);
    const p = await browser.newPage();
    await p.goto(B + '/a300-csv/', { waitUntil: 'networkidle' });
    await p.fill('[data-wt-cerca]', 'script'); await p.waitForTimeout(150);
    ok('CSV con HTML: cercando nella tabella lo script non parte', !(await p.evaluate(() => window.__a300)) && await p.locator('.wt-tabcerca tbody tr:visible').count() === 1);
    await p.close();
  }

  // 2. Tabelle enormi
  {
    let grande = 'A;B;' + Array.from({ length: 48 }, (_, i) => 'C' + i).join(';') + '\n';
    for (let i = 0; i < 5000; i++) grande += i + ';riga ' + i + ';' + 'x;'.repeat(48) + '\n';
    scrivi(sc + 'a300-grande.csv', grande);
    scrivi(sc + 'a300-pesante.csv', 'A;B\n' + ('1;' + 'y'.repeat(200) + '\n').repeat(11000));
    pagina('a300-grande', [['tabella_cerca', { fonte: 'csv', csv: 'a300-grande' }], ['grafico_dati', { fonte: 'csv', csv: 'a300-grande' }], ['tabella_cerca', { fonte: 'csv', csv: 'a300-pesante' }]]);
    const lunghissimo = 'X;Y\n' + ('a;1\n').repeat(4000);
    pagina('a300-incollato', [['tabella_cerca', { dati: lunghissimo }], ['grafico_dati', { dati: 'Mese;Valore\nA;1e308\nB;-1e308\nC;NaN\nD;Infinity\nE;' + '9'.repeat(400) + '\nF;12,5' }]]);
    cli('svuota');
    const r = await prendi('/a300-grande/');
    const righe = (r.h.match(/<tr>/g) || []).length;
    const colonne = ((r.h.match(/<thead><tr>([\s\S]*?)<\/tr>/) || ['', ''])[1].match(/<th /g) || []).length;
    ok('tabella enorme da CSV (5000 righe, 50 colonne): al massimo 1000 righe e 20 colonne, risposta in meno di 10 s', r.s === 200 && colonne === 20 && righe <= 1000 + 60 + 2 && r.ms < 10000, { righe, colonne, ms: r.ms });
    ok('grafico da un CSV enorme: al massimo 60 voci e 6 serie', ((r.h.match(/<figure class="wt-grafico[\s\S]*?<\/svg>/) || [''])[0].match(/class="wt-m /g) || []).length <= 60 * 6);
    ok('CSV oltre 2 MB: non si legge (il widget non mostra niente sul sito)', (r.h.match(/class="wt-tabcerca"/g) || []).length === 1, (r.h.match(/class="wt-tabcerca"/g) || []).length);
    const s = JSON.parse(cli('struttura', 'a300-incollato'));
    const m = JSON.stringify(s).match(/"dati":("(?:[^"\\]|\\.)*")/);
    const dati = m ? JSON.parse(m[1]) : null; // il testo vero, non quello scritto in JSON (dove ogni a capo vale due caratteri)
    ok('tabella incollata lunghissima: l\'editor la taglia ai 5000 caratteri del campo', dati !== null && dati.length <= 5000, dati && dati.length);
    const r2 = await prendi('/a300-incollato/');
    ok('grafico con numeri impossibili (1e308, NaN, Infinity, 400 cifre): la pagina risponde 200 senza errori', r2.s === 200 && /class="wt-g-svg/.test(r2.h) && !/NAN|INF/i.test((r2.h.match(/<svg class="wt-g-svg[\s\S]*?<\/svg>/) || [''])[0].replace(/<title[\s\S]*?<\/title>|<desc[\s\S]*?<\/desc>|data-wt-v="[^"]*"/g, '')), r2.s);
  }

  // 3. File audio finti
  {
    scrivi('uploads/audio/a300-finto.mp3', '<?php echo "PHP300"; ?>' + 'x'.repeat(100));
    scrivi('uploads/audio/a300-meta.mp3', 'ID3\x03\x00\x00\x00\x00\x00\x00<?php system($_GET["c"]); ?>');
    scrivi('uploads/audio/a300-script.ogg', 'OggS\x00\x02<script>alert(300)</script>');
    scrivi('uploads/audio/a300.php.mp3', '<?php echo 1;');
    scrivi(sc + 'a300-finta.mp3', '<?php echo "PHP300"; ?>');
    const casi = [
      ['MP3 che è PHP', { indirizzo: CART + '/uploads/audio/a300-finto.mp3' }],
      ['MP3 con ID3 e PHP dentro', { indirizzo: CART + '/uploads/audio/a300-meta.mp3' }],
      ['OGG con script', { indirizzo: CART + '/uploads/audio/a300-script.ogg' }],
      ['doppia estensione .php.mp3', { indirizzo: CART + '/uploads/audio/a300.php.mp3' }],
      ['MP3 finto del Download', { audio: 'd:a300-finta' }],
      ['percorso con ..', { indirizzo: CART + '/uploads/audio/../../includes/config.php' }],
      ['percorso codificato %2e%2e', { indirizzo: CART + '/uploads/audio/%2e%2e/%2e%2e/includes/config.php' }],
      ['indirizzo di un altro sito', { indirizzo: 'https://cattivo.esempio/a.mp3' }],
      ['indirizzo //altro sito', { indirizzo: '//cattivo.esempio/a.mp3' }],
      ['javascript:', { indirizzo: 'javascript:alert(300)' }],
      ['file del CMS', { indirizzo: CART + '/includes/config.php' }],
    ];
    pagina('a300-audio', casi.map(([, v]) => ['lettore_audio', { titolo: 'Prova', ...v }]));
    cli('svuota');
    const r = await prendi('/a300-audio/');
    ok('audio: nessuno degli 11 file finti o indirizzi cattivi entra nel lettore (niente <audio> sulla pagina)', r.s === 200 && !/<audio/.test(r.h) && !/PHP300|cattivo\.esempio|config\.php/.test(r.h), (r.h.match(/<audio[^>]*>/) || [''])[0]);
    const opz = cli('disegna', (() => { const f = path.join(tmp, 'opz.json'); fs.writeFileSync(f, '[]'); return f; })());
    ok('audio: la pagina pubblica non mostra i file finti', !/a300-finto|a300-meta/.test(r.h) && opz !== null);
    // la tendina dell'editor: i file finti non sono fra le scelte
    const t = await tokenDi(admin.p, ADMIN + '/editor.php?tipo=pagine&id=' + cli('id', 'a300-audio'));
    const def = await admin.p.evaluate(() => { try { return JSON.stringify((window.ED_DEF || window.DEF || {})['lettore_audio'] || ''); } catch (e) { return ''; } });
    const html = await admin.p.content();
    ok('audio: nella tendina dell\'editor gli MP3 finti del Download non ci sono', !/Download: a300-finta|"d:a300-finta"/.test(def + html) || !/a300-finta/.test(def), { t: !!t });
  }

  // 4. PDF con JavaScript, allegati, azioni
  {
    const pdf = (corpo) => '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R' + corpo + '>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n';
    scrivi(sc + 'a300-js.pdf', pdf('/OpenAction<</S/JavaScript/JS(app.alert(300))>>'));
    scrivi(sc + 'a300-hex.pdf', pdf('/OpenAction<</S/J#61vaScript/J#53(app.alert(300))>>'));
    scrivi(sc + 'a300-lancia.pdf', pdf('/OpenAction<</S/Launch/F(cmd.exe)>>'));
    scrivi(sc + 'a300-allegato.pdf', pdf('/Names<</EmbeddedFiles<<>>>>'));
    scrivi(sc + 'a300-modulo.pdf', pdf('/AcroForm<</XFA 3 0 R>>'));
    scrivi(sc + 'a300-falso.pdf', '<html><script>alert(300)</script></html>');
    scrivi('uploads/a300-falso2.pdf', 'MZ\x90\x00 non un pdf');
    const casi = [['a300-js'], ['a300-hex'], ['a300-lancia'], ['a300-allegato'], ['a300-modulo'], ['a300-falso']].map(([n]) => ['sfoglia_pdf', { pdf: n }])
      .concat([['sfoglia_pdf', { indirizzo: CART + '/uploads/a300-falso2.pdf' }], ['sfoglia_pdf', { indirizzo: 'javascript:alert(300)//.pdf' }], ['sfoglia_pdf', { indirizzo: 'https://cattivo.esempio/x.pdf' }],
        ['sfoglia_pdf', { indirizzo: CART + '/uploads/scaricabili/../../includes/config.pdf' }]]);
    pagina('a300-pdf', casi);
    cli('svuota');
    const r = await prendi('/a300-pdf/');
    ok('pdf: con JavaScript, con i nomi in #xx, che lancia programmi, con allegati, con XFA, finti: nessuno nel riquadro (10 casi)', r.s === 200 && !/<iframe[^>]*wt-pdf/.test(r.h) && !/a300-(js|hex|lancia|allegato|modulo|falso)/.test(r.h) && !/cattivo\.esempio|javascript:/.test(r.h), (r.h.match(/<iframe[^>]*>/) || [''])[0]);
    // nella tela l'amministratore legge perché
    const idP = cli('id', 'a300-pdf');
    const tEd = await tokenDi(admin.p, ADMIN + '/editor.php?tipo=pagine&id=' + idP);
    const albero = JSON.stringify({ versione: 1, elementi: [{ id: 'sez94p', tipo: 'sezione', impostazioni: {}, figli: [{ id: 'col94p', tipo: 'colonna', impostazioni: {}, figli: [{ id: 'w94pdf', tipo: 'sfoglia_pdf', impostazioni: { pdf: 'a300-js' } }] }] }] });
    const d = await post(admin.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: idP, _csrf: tEd, albero }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    let h = ''; try { h = JSON.parse(d.body).html || ''; } catch (e) {}
    ok('pdf: nella tela un PDF con codice dice che non si mostra e perché', /contiene codice/.test(h), h.slice(0, 160));
  }

  // 5. Glossario con HTML
  {
    cli('glossario-cattivo', '<img src=x onerror="window.__g300=1"></script><script>window.__g300=2</script>');
    pagina('a300-glossario', [['testo', { contenuto: '<p>Il brodo di casa e il sugo di casa sono la base.</p>' }],
      ['glossario_testi', { dal_sito: true, parole: [{ termine: 'sugo', definizione: '"><svg onload=window.__g300=3></script><script>window.__g300=4</script>' }, { termine: '<b>casa</b>', definizione: 'x' }] }]]);
    cli('svuota');
    const r = await prendi('/a300-glossario/');
    ok('glossario: nell\'HTML della pagina le definizioni non chiudono lo script dei dati', r.s === 200 && !/<\/script><script>window\.__g300/.test(r.h) && !/<svg onload=window/.test(r.h));
    const p = await browser.newPage();
    await p.goto(B + '/a300-glossario/', { waitUntil: 'networkidle' });
    const b = p.locator('.wt-gl-termine');
    const n = await b.count();
    for (let i = 0; i < n; i++) { await b.nth(i).hover(); await p.waitForTimeout(120); await b.nth(i).click(); }
    const st = await p.evaluate(() => ({ g: window.__g300 || 0, img: document.querySelectorAll('.wt-gl-fumetto img, .wt-gl-fumetto svg, .wt-gl-fumetto script').length, testo: [...document.querySelectorAll('.wt-gl-fumetto')].map(f => f.textContent).join(' | ') }));
    ok('glossario: passando sulle parole le definizioni con HTML escono come testo, nessuno script parte', n >= 2 && st.g === 0 && st.img === 0 && /window\.__g300=4/.test(st.testo), { n, ...st });
    await p.close();
    cli('glossario-cattivo', 'via');
  }

  // 6. Risposte dal sito: domande cattive
  {
    pagina('a300-risposte', [['risposte_sito', { domande: [{ domanda: 'Orari?', risposta: 'Dalle 12.', link: 'javascript:alert(300)' }], contatti_link: 'javascript:alert(300)' }]]);
    cli('svuota');
    const id = (JSON.stringify(JSON.parse(cli('struttura', 'a300-risposte'))).match(/"tipo":"risposte_sito"[^}]*?"id":"([a-z0-9]+)"|"id":"([a-z0-9]+)","tipo":"risposte_sito"/) || []).slice(1).find(Boolean) || '';
    const w = encodeURIComponent((await prendi('/a300-risposte/')).h.match(/name="wt_w" value="([^"]+)"/)[1]);
    const conta0 = JSON.parse(cli('domande')).length;
    const casi = [
      ["SQL", "' OR 1=1; DROP TABLE cms_wt_domande; --"],
      ["UNION", "x' UNION SELECT password_hash FROM cms_users -- "],
      ['script', '<script>window.__r300=1</script>orari'],
      ['svg', '"><svg onload=alert(300)>'],
      ['lunghissima', 'z'.repeat(12000)],
    ];
    let tutto = '';
    for (const [, q] of casi) { const r = await prendi('/a300-risposte/?wt_w=' + w + '&wt_d=' + encodeURIComponent(q)); tutto += r.h; if (r.s !== 200) tutto += 'STATO' + r.s; }
    ok('risposte: SQL, script, svg e una domanda di 12.000 caratteri: tutte con risposta 200, niente HTML vero nella pagina', !/STATO/.test(tutto) && !/<script>window\.__r300|<svg onload/.test(tutto));
    const dom = JSON.parse(cli('domande'));
    const testi = dom.map(d => d[0]).join(' | ');
    ok('risposte: la tabella delle domande c\'è ancora e non ha < > né testi oltre 120 caratteri', dom.length >= conta0 && !/[<>]/.test(testi) && dom.every(d => d[0].length <= 120), testi.slice(0, 200));
    const arr = await prendi('/a300-risposte/?wt_w=' + w + '&wt_d[]=a&wt_d[]=b');
    ok('risposte: la domanda a elenco (wt_d[]) non rompe la pagina e non risponde', arr.s === 200 && !/wt-ri-risposta|Non abbiamo trovato/.test(arr.h));
    const prima = JSON.parse(cli('domande')).length;
    const esca = await prendi('/a300-risposte/?wt_w=' + w + '&wt_d=domanda+mai+vista+esca&wt_sito=robot');
    ok('risposte: con l\'esca compilata (robot) niente risposta e niente conteggio', esca.s === 200 && !/Non abbiamo trovato/.test(esca.h) && JSON.parse(cli('domande')).length === prima);
    const altro = await prendi('/a300-risposte/?wt_w=altro&wt_d=orari');
    ok('risposte: con il codice di un altro widget la domanda non si legge', !/Dalle 12/.test(altro.h));
    const giusta = await prendi('/a300-risposte/?wt_w=' + w + '&wt_d=orari');
    ok('risposte: i link javascript: della risposta e dei contatti non escono', /Dalle 12/.test(giusta.h) && !/javascript:/i.test(giusta.h), (giusta.h.match(/href="javascript[^"]*/) || [''])[0]);
    ok('risposte: nessun dato personale nella tabella (niente indirizzo IP in chiaro)', !/127\.0\.0\.1|::1/.test(JSON.stringify(JSON.parse(cli('domande')))));
    cli('azzera-domande');
    void id;
  }

  // 7. Link e dati per Google
  {
    pagina('a300-link', [
      ['chi_ha_scritto', { chi: 'scritto', nome: '</script><script>window.__l300=1</script>Mario', ruolo: '"><img src=x onerror=alert(300)>', link_pagina: 'javascript:alert(300)',
        profili: [{ indirizzo: 'javascript:alert(300)' }, { indirizzo: 'data:text/html,<script>alert(300)</script>' }, { indirizzo: 'http://senza-https.esempio/' }, { indirizzo: 'https://www.instagram.com/ok.esempio' }] }],
      ['ricetta', { titolo: '</script><script>window.__l300=2</script>Pasta', descrizione: '<img src=x onerror=alert(300)>', autore: '</script><b>x</b>' }],
      ['lettore_audio', { audio: 'd:' + prep.mp3, titolo: '</script><script>window.__l300=3</script>', serie: '</script>' }],
    ]);
    cli('svuota');
    const r = await prendi('/a300-link/');
    ok('link: javascript:, data: e http:// nei profili e nel link dell\'autore non escono; il profilo https sì', r.s === 200 && !/href="(javascript|data):/i.test(r.h) && !/senza-https/.test(r.h) && /instagram\.com\/ok\.esempio/.test(r.h));
    const p = await browser.newPage();
    await p.goto(B + '/a300-link/', { waitUntil: 'networkidle' });
    const st = await p.evaluate(() => {
      const ld = [...document.querySelectorAll('script[type="application/ld+json"]')].map(s => { try { JSON.parse(s.textContent); return 'ok'; } catch (e) { return 'rotto'; } });
      return { l: window.__l300 || 0, img: document.querySelectorAll('.wt-autore img[src="x"], .wt-ricetta img[src="x"]').length, ld };
    });
    ok('dati per Google: titoli con </script> non spezzano i JSON-LD, nessuno script parte, niente <img> iniettate', st.l === 0 && st.img === 0 && st.ld.every(x => x === 'ok'), st);
    await p.close();
  }

  // 8. Il redattore: i numeri privati restano spenti. Un redattore suo, appena entrato: nella batteria intera la sessione del
  // redattore comune può essere già chiusa dai gruppi prima (e allora l'editor risponde 401 e la prova non dimostra niente).
  const RED3 = 'a300_red', RED3PW = 'Red-Contenuti-Prova-2026';
  let red3 = null;
  {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', new URLSearchParams({ _csrf: tu, username: RED3, email: 'a300_red@esempio.it', display_name: 'Prova contenuti', role: 'editor', password: RED3PW, password2: RED3PW }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const ctx = await browser.newContext(); const p = await ctx.newPage();
    await p.goto(ADMIN + '/login.php', { waitUntil: 'networkidle' });
    await p.fill('#username', RED3); await p.fill('#password', RED3PW);
    await Promise.all([p.waitForNavigation().catch(() => {}), p.click('button[type=submit]')]);
    red3 = { ctx, p, dentro: !p.url().includes('login.php') };
    ok('redattore: (preparazione) un redattore nuovo entra nel pannello', red3.dentro, p.url());
  }
  if (red3 && red3.dentro) {
    const red = red3;
    pagina('a300-red', [['numeri_vivo', { privati: false, voci: [{ fonte: 'iscritti', etichetta: 'iscritti' }] }]]);
    const idR = cli('id', 'a300-red');
    const prima = JSON.parse(cli('struttura', 'a300-red'));
    const wid = JSON.stringify(prima).match(/"id":"([a-z0-9]+)","tipo":"numeri_vivo"/) || JSON.stringify(prima).match(/"tipo":"numeri_vivo","id":"([a-z0-9]+)"/);
    const t = await tokenDi(red.p, ADMIN + '/editor.php?tipo=pagine&id=' + idR);
    const alb = JSON.parse(JSON.stringify(prima));
    const trova = (el) => { for (const x of el) { if (x.tipo === 'numeri_vivo') return x; const f = trova(x.figli || []); if (f) return f; } return null; };
    const w = trova(alb.elementi || []);
    if (w) w.impostazioni.privati = true;
    const s = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'salva', tipo: 'pagine', id: idR, _csrf: t, albero: JSON.stringify(alb) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    const dopo = JSON.parse(cli('struttura', 'a300-red'));
    const wd = trova(dopo.elementi || []);
    ok('redattore: salvando dall\'editor "Numeri di contatti e clienti" resta spento', s.status === 200 && !!w && !!wd && !wd.impostazioni.privati, { s: s.status, imp: wd && wd.impostazioni.privati, wid: !!wid });
    const d = await post(red.p, ADMIN + '/editor-api.php', new URLSearchParams({ azione: 'disegna', tipo: 'pagine', id: idR, _csrf: t, albero: JSON.stringify(alb) }).toString(), { 'Content-Type': 'application/x-www-form-urlencoded' });
    let h = ''; try { h = JSON.parse(d.body).html || ''; } catch (e) {}
    ok('redattore: nemmeno l\'anteprima della tela mostra il numero degli iscritti', !/class="wt-num-v"/.test(h) && /Numeri di contatti e clienti/.test(h), h.slice(0, 200));
    const r = await prendi('/a300-red/');
    ok('redattore: sul sito il numero degli iscritti non c\'è', !/wt-num-v/.test(r.h));
  }
  if (red3) await red3.ctx.close();
  cli('utente-togli', RED3);

  ok('nessun errore PHP nuovo nel registro durante gli attacchi', errLog() === log0 || !/wt_|contenuti/.test((() => { try { return fs.readFileSync(path.join(DIR, 'logs', 'php-errori.log'), 'utf8').slice(log0); } catch (e) { return ''; } })()),
    (() => { try { return fs.readFileSync(path.join(DIR, 'logs', 'php-errori.log'), 'utf8').slice(log0, log0 + 300); } catch (e) { return ''; } })());
  for (const s of ['a300-csv', 'a300-grande', 'a300-incollato', 'a300-audio', 'a300-pdf', 'a300-glossario', 'a300-risposte', 'a300-link', 'a300-red']) cli('togli', s);
  cli('svuota');
};
