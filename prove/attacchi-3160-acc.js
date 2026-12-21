// Gruppo 118 degli attacchi (3.16.0): l'accessibilità controllata e dichiarata (Impostazioni > Accessibilità).
//  - chi non è amministratore (redattore, nessuno) non apre la pagina né il rapporto e non fa partire controlli o pezzi;
//  - POST senza gettone o da un'altra origine: niente controlli, niente dichiarazione, niente cambio del controllo settimanale;
//  - "Controlla adesso" più di sei volte in dieci minuti: il settimo no;
//  - HTML e script nei campi della dichiarazione, nel titolo di una pagina, nel widget dell'indirizzo dell'editor: sempre testo;
//  - campi inventati (pagina_id di un'altra pagina, form che non c'è, giorni enormi, emoji): ignorati o riportati nei limiti.
// Lascia le impostazioni della 3.16.0 come le ha trovate (salvo i controlli fatti, che restano nello storico).
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, admin, red, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const cli = (...a) => { const o = cp.execFileSync('php', [path.join(__dirname, 'acc3160-cli.php'), DIR, ...a], { encoding: 'utf8', timeout: 600000 }).trim().split('\n').pop(); try { return JSON.parse(o); } catch (e) { return o; } };
  const sql = q => cli('sql', q);
  const imp = k => { const r = sql(`SELECT setting_value AS v FROM {p}settings WHERE setting_key = '${k}'`); return r[0] ? r[0].v : null; };
  const conta = () => { try { return +(sql('SELECT COUNT(*) AS n FROM {p}accessibilita_controlli')[0] || {}).n; } catch (e) { return 0; } };
  const form = o => new URLSearchParams(o).toString();
  const FU = { 'Content-Type': 'application/x-www-form-urlencoded' };
  console.log('--  118. (3.16.0) Accessibilità controllata e dichiarata');
  const salvate = {};
  for (const k of ['accessibilita_dichiarazione', 'accessibilita_auto', 'accessibilita_volte', 'accessibilita_giro']) salvate[k] = imp(k);
  const rimetti = () => { for (const [k, v] of Object.entries(salvate)) sql(v === null ? `DELETE FROM {p}settings WHERE setting_key = '${k}'` : `UPDATE {p}settings SET setting_value = ${JSON.stringify(v)} WHERE setting_key = '${k}'`); };
  // Un primo controllo (le tabelle e un risultato da guardare), fatto da qui.
  cli('giro');
  const n0 = conta();
  ok('118 un controllo di base fatto (le tabelle ci sono)', n0 >= 1);

  // --- chi non è amministratore
  for (const pag of ['accessibilita.php', 'accessibilita-rapporto.php']) {
    const rr = await red.ctx.request.get(ADMIN + '/' + pag, { maxRedirects: 0 });
    const t = await rr.text();
    ok(`118 redattore: ${pag} non si apre`, rr.status() !== 200 || !/Rapporto di accessibilit|Il sito oggi/.test(t), rr.status());
    const ctx = await browser.newContext();
    const ra = await ctx.request.get(ADMIN + '/' + pag, { maxRedirects: 0 });
    ok(`118 senza accesso: ${pag} rimanda al login`, ra.status() >= 300 && ra.status() < 400 && !/Il sito oggi/.test(await ra.text()), ra.status());
    await ctx.close();
  }
  const tRed = await tokenDi(red.p, ADMIN + '/index.php');
  let r = await post(red.p, ADMIN + '/accessibilita.php', form({ _csrf: tRed, azione: 'controlla' }), FU);
  ok('118 redattore: "Controlla adesso" rifiutato', conta() === n0 && !imp('accessibilita_giro'), r.status);
  r = await post(red.p, ADMIN + '/accessibilita.php', form({ _csrf: tRed, azione: 'dich_genera', 'dc[ragione]': 'Studio Faro', 'dc[email]': 'a@b.it', 'dc[stato]': 'conforme' }), FU);
  ok('118 redattore: niente dichiarazione', imp('accessibilita_dichiarazione') === salvate.accessibilita_dichiarazione, r.status);
  r = await post(red.p, ADMIN + '/accessibilita.php', form({ _csrf: tRed, azione: 'passo' }), Object.assign({ Accept: 'application/json' }, FU));
  ok('118 redattore: il pezzo del controllo (JSON) rifiutato', !/"fatte"/.test(r.body), r);
  {
    const ctx = await browser.newContext();
    const rp = await ctx.request.post(ADMIN + '/accessibilita.php', { form: { azione: 'passo' }, headers: { Accept: 'application/json' }, maxRedirects: 0 });
    ok('118 senza accesso: il pezzo del controllo rifiutato', !/"fatte"/.test(await rp.text()), rp.status());
    await ctx.close();
  }

  // --- amministratore senza gettone o da un'altra origine
  r = await post(admin.p, ADMIN + '/accessibilita.php', form({ azione: 'controlla' }), FU);
  ok('118 senza gettone: "Controlla adesso" rifiutato', r.status === 403 && conta() === n0, r.status);
  r = await post(admin.p, ADMIN + '/accessibilita.php', form({ azione: 'auto', auto: '' }), FU);
  ok('118 senza gettone: il controllo settimanale resta com\'era', r.status === 403 && imp('accessibilita_auto') === salvate.accessibilita_auto, r.status);
  r = await post(admin.p, ADMIN + '/accessibilita.php', form({ azione: 'passo' }), Object.assign({ Accept: 'application/json' }, FU));
  ok('118 senza gettone: il pezzo (JSON) rifiutato con 403', r.status === 403 && !/"fatte"/.test(r.body), r.status);
  const tA = await tokenDi(admin.p, ADMIN + '/accessibilita.php');
  {
    const rr = await admin.ctx.request.post(ADMIN + '/accessibilita.php', { form: { _csrf: tA, azione: 'dich_genera', 'dc[ragione]': 'Altra origine', 'dc[email]': 'x@esempio.it', 'dc[stato]': 'conforme' },
      headers: { Origin: 'https://attaccante.esempio', Referer: 'https://attaccante.esempio/' }, maxRedirects: 0 });
    ok('118 da un\'altra origine: niente dichiarazione', !/Altra origine/.test(imp('accessibilita_dichiarazione') || ''), rr.status());
  }

  // --- il limite di "Controlla adesso"
  sql("DELETE FROM {p}settings WHERE setting_key = 'accessibilita_volte'");
  let partiti = 0;
  for (let i = 0; i < 7; i++) {
    const t = await tokenDi(admin.p, ADMIN + '/accessibilita.php');
    const prima = imp('accessibilita_volte') || '[]';
    await post(admin.p, ADMIN + '/accessibilita.php', form({ _csrf: t, azione: 'controlla' }), FU);
    if ((imp('accessibilita_volte') || '[]') !== prima) partiti++;
  }
  ok('118 "Controlla adesso": al massimo sei volte in dieci minuti', partiti === 6, partiti);
  // il controllo lasciato a metà dall'ultima volta si finisce da qui
  for (let i = 0; i < 50 && imp('accessibilita_giro'); i++) cli('passo');

  // --- HTML e script dove si scrive
  const t2 = await tokenDi(admin.p, ADMIN + '/accessibilita.php');
  const home = +(sql("SELECT id FROM {p}pages WHERE slug = 'home'")[0] || {}).id;
  await post(admin.p, ADMIN + '/accessibilita.php', form({ _csrf: t2, azione: 'dich_genera', 'dc[ragione]': 'Bottega <script>window.__x118=1</script> Rossi', 'dc[email]': 'acc118@esempio.it',
    'dc[stato]': 'parziale', 'dc[motivi]': '"><img src=x onerror="window.__y118=1">', 'dc[alternative]': 'Testo \u{1F600} con emoji', 'dc[giorni]': '99999', 'dc[form]': '-5', 'dc[pagina_id]': String(home) }), FU);
  const d = JSON.parse(imp('accessibilita_dichiarazione') || '{}');
  ok('118 dichiarazione: pagina_id dal modulo ignorato (non diventa la Home)', +d.pagina_id !== home && +d.pagina_id > 0, d.pagina_id);
  ok('118 dichiarazione: giorni riportati a 90, form inventato a 0', +d.giorni === 90 && +d.form === 0, d);
  ok('118 dichiarazione: niente caratteri a 4 byte salvati', !/[\u{10000}-\u{10FFFF}]/u.test(JSON.stringify(d)), d.alternative);
  const bz = (sql(`SELECT COALESCE(NULLIF(struttura_bozza, ''), struttura) AS b FROM {p}pages WHERE id = ${+d.pagina_id}`)[0] || {}).b || '';
  ok('118 dichiarazione: lo script del nome è testo nella pagina', bz !== '' && !/<script>window\.__x118/.test(bz.replace(/\\\//g, '/')), bz.slice(0, 200));
  ok('118 dichiarazione: l\'immagine con onerror è testo', !/<img src=x onerror/.test(bz), bz.slice(0, 200));
  const pAdmin = await admin.ctx.newPage();
  await pAdmin.goto(ADMIN + '/accessibilita.php', { waitUntil: 'networkidle' });
  ok('118 nel pannello lo script del nome non parte', await pAdmin.evaluate(() => !window.__x118 && !window.__y118));
  // la pagina della dichiarazione vista dal sito (anteprima dell'amministratore)
  const slugD = (sql(`SELECT slug FROM {p}pages WHERE id = ${+d.pagina_id}`)[0] || {}).slug || 'accessibilita';
  await pAdmin.goto(B + '/' + slugD + '/?preview=1', { waitUntil: 'networkidle' }).catch(() => {});
  ok('118 nell\'anteprima della dichiarazione lo script non parte', await pAdmin.evaluate(() => !window.__x118 && !window.__y118));

  // un titolo di pagina con HTML: testo nel pannello e nel rapporto
  const sem = cli('semina');
  const titoloVero = (sql(`SELECT title FROM {p}pages WHERE id = ${+sem.id}`)[0] || {}).title;
  cli('titolo', String(sem.id), 'Prova <img src=x onerror="window.__z118=1"> 118');
  cli('giro');
  await pAdmin.goto(ADMIN + '/accessibilita.php', { waitUntil: 'networkidle' });
  ok('118 un titolo con HTML è testo in Accessibilità', await pAdmin.evaluate(() => !window.__z118) && !/<img src=x onerror="window\.__z118/.test(await pAdmin.content()));
  await pAdmin.goto(ADMIN + '/accessibilita-rapporto.php', { waitUntil: 'networkidle' });
  ok('118 e nel rapporto', await pAdmin.evaluate(() => !window.__z118) && /onerror/.test(await pAdmin.locator('main').innerText()));
  cli('titolo', String(sem.id), titoloVero);

  // il widget nell'indirizzo dell'editor
  await pAdmin.goto(ADMIN + `/editor.php?tipo=pagine&id=${+sem.id}&widget=` + encodeURIComponent('"</script><script>window.__w118=1</script>'), { waitUntil: 'networkidle' });
  const dati = await pAdmin.evaluate(() => { try { return JSON.parse(document.getElementById('ed-dati').textContent).widget; } catch (e) { return 'errore'; } });
  ok('118 editor: un widget scritto male nell\'indirizzo è vuoto e non parte niente', dati === '' && await pAdmin.evaluate(() => !window.__w118), dati);
  await pAdmin.close();

  // --- il pezzo con una richiesta GET non fa niente
  const prima = imp('accessibilita_giro');
  await admin.ctx.request.get(ADMIN + '/accessibilita.php?azione=passo');
  ok('118 GET con azione=passo: niente', imp('accessibilita_giro') === prima);

  // La pagina della dichiarazione creata dal gruppo si toglie solo se prima non c'era una dichiarazione.
  if (!salvate.accessibilita_dichiarazione && +d.pagina_id > 0) sql(`DELETE FROM {p}pages WHERE id = ${+d.pagina_id}`);
  rimetti();
};
