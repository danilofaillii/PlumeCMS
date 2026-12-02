// Gruppo 73 degli attacchi (tools/sicurezza-prova.js): l'area dei commerciali con gli aspetti e il calendario del mese (2.55.0).
// L'aspetto con valori cattivi (fuori elenco, array, HTML, lungo, vuoto), scritto per un altro utente (campo id in più), senza gettone,
// con il gettone di un'altra sessione o da un altro sito; un valore storto finito nell'impostazione che non esce nella pagina; il giorno
// e il mese del calendario con valori cattivi (date impossibili, HTML, array, anni fuori misura, numeri enormi); il giorno di un altro
// commerciale (né le sue voci né i conteggi nei giorni); le azioni del riquadro del giorno su un'attività dell'altro (404) e un "ritorno"
// verso un altro sito. Usa prove/crm-interno-cli.php; accende il CRM e l'area se serve. I dati (@crm255-attacco.it) restano.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, DIR, ok }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const acceso = n => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes(n); } catch (e) { return false; } };
  if (!acceso('crm')) cli('accendi');
  cli('area', 'si');
  const A = (p = '') => BASE + '/crm/' + p;
  const PW = 'Attacco-Commerciale-2026';
  const c1 = cli('utente', 'sic_crm255_uno', 'commerciale', PW), c2 = cli('utente', 'sic_crm255_due', 'commerciale', PW);
  cli('aspetto', c1, ''); cli('aspetto', c2, '');
  const oggi = new Date(); const g = d => { const x = new Date(oggi.getTime() + d * 86400000); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  const mio = cli('persona', 'mio@crm255-attacco.it', 'Sic', 'Mio', '333 1111111', c1);
  const suo = cli('persona', 'suo@crm255-attacco.it', 'Sic', 'Suo', '333 2222222', c2);
  cli('sql', "DELETE FROM {p}crm_compiti WHERE titolo LIKE 'Sic255%'");
  const kMio = cli('attivita', c1, mio, 'chiama', 'Sic255 mia', g(3), '10:00');
  const kSuo = cli('attivita', c2, suo, 'appuntamento', 'Sic255 segreta del due', g(3), '11:00', '', 'Nota segreta del due', 'Luogo segreto');
  cli('attivita', c2, suo, 'chiama', 'Sic255 passata del due', g(-2), '09:00');

  const entra = async (ctx, utente) => {
    const p = await ctx.newPage();
    await p.goto(A('accedi/'));
    await p.fill('#ca-username', utente); await p.fill('#ca-password', PW);
    await Promise.all([p.waitForNavigation(), p.click('main button[type=submit]')]);
    return p;
  };
  const x1 = await browser.newContext(), x2 = await browser.newContext();
  const p1 = await entra(x1, 'sic_crm255_uno'), p2 = await entra(x2, 'sic_crm255_due');
  ok('73: i due commerciali entrano nell\'area', !/accedi/.test(p1.url()) && !/accedi/.test(p2.url()), [p1.url(), p2.url()]);
  await p1.goto(A('accesso/'));
  const t1 = await p1.locator('input[name=_crm]').first().inputValue();
  await p2.goto(A('accesso/'));
  const t2 = await p2.locator('input[name=_crm]').first().inputValue();
  const origine = new URL(BASE).origin;
  const post = (ctx, s, f, h = { Origin: origine }) => ctx.request.post(A(s), { form: f, headers: h, maxRedirects: 0 });
  const asp = id => String(cli('aspetto', id));

  // ---------- l'aspetto con valori cattivi ----------
  for (const v of ['rosa', '', 'Agenda', 'agenda ', 'agenda<script>', '<img src=x onerror=alert(1)>', 'x'.repeat(5000), '../../etc/passwd', 'chiaro;notte', '0']) {
    await post(x1, 'accesso/', { _crm: t1, azione: 'aspetto', aspetto: v });
    ok(`73: aspetto "${v.slice(0, 24)}": rifiutato, niente scritto`, asp(c1) === '', asp(c1).slice(0, 60));
  }
  const rArr = await x1.request.post(A('accesso/'), { multipart: { _crm: t1, azione: 'aspetto', 'aspetto[]': 'notte' }, headers: { Origin: origine }, maxRedirects: 0 });
  ok('73: aspetto come array: rifiutato senza errori', rArr.status() < 500 && asp(c1) === '', rArr.status());
  // per un altro utente: il campo id (o uid, utente) in più non conta, si scrive solo per chi è entrato
  await post(x1, 'accesso/', { _crm: t1, azione: 'aspetto', aspetto: 'notte', id: String(c2), uid: String(c2), utente: String(c2), user_id: String(c2) });
  ok('73: aspetto con l\'id di un altro utente: cambia solo il proprio', asp(c1) === 'notte' && asp(c2) === '', [asp(c1), asp(c2)]);
  cli('aspetto', c1, '');
  // CSRF
  let r = await post(x1, 'accesso/', { azione: 'aspetto', aspetto: 'cosmo' });
  ok('73: aspetto senza gettone: 403, niente scritto', r.status() === 403 && asp(c1) === '', r.status());
  r = await post(x1, 'accesso/', { _crm: t2, azione: 'aspetto', aspetto: 'cosmo' });
  ok('73: aspetto con il gettone di un\'altra sessione: 403', r.status() === 403 && asp(c1) === '', r.status());
  r = await post(x1, 'accesso/', { _crm: t1, azione: 'aspetto', aspetto: 'cosmo' }, { Origin: 'https://attaccante.example' });
  ok('73: aspetto da un altro sito (Origin): 403', r.status() === 403 && asp(c1) === '', r.status());
  r = await x1.request.get(A('accesso/?azione=aspetto&aspetto=cosmo'));
  ok('73: aspetto con un GET: niente scritto', r.status() === 200 && asp(c1) === '');
  const xFuori = await browser.newContext();
  r = await xFuori.request.post(A('accesso/'), { form: { azione: 'aspetto', aspetto: 'cosmo' }, headers: { Origin: origine }, maxRedirects: 0 });
  ok('73: aspetto senza accesso: niente scritto', r.status() >= 300 && asp(c1) === '' && asp(c2) === '', r.status());
  await xFuori.close();
  // un valore storto finito nell'impostazione (dal database): la pagina usa quello del sito, il valore non esce nell'HTML
  cli('aspetto', c1, '"><script>alert(9)</script>');
  let h = await (await x1.request.get(A())).text();
  ok('73: impostazione storta: la pagina usa l\'aspetto del sito e non la scrive', /data-crm-aspetto="(agenda|chiaro|notte|cosmo|bottega)"/.test(h) && !h.includes('<script>alert(9)'));
  cli('aspetto', c1, '');
  cli('aspetto', 'sito', 'agenda');
  cli('sql', "UPDATE {p}settings SET setting_value = REPLACE(setting_value, '\"aspetto\":\"agenda\"', '\"aspetto\":\"<b>x</b>\"') WHERE setting_key = 'crm_imp'");
  h = await (await x1.request.get(A())).text();
  ok('73: aspetto del sito storto nel database: torna Agenda a contrasto', String(uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_imp'")).includes('<b>x</b>') && h.includes('data-crm-aspetto="agenda"') && !h.includes('<b>x</b>'));
  cli('aspetto', 'sito', 'agenda');

  // ---------- giorno e mese del calendario con valori cattivi ----------
  for (const q of ['giorno=2026-13-45', 'giorno=2026-02-30', 'giorno=%3Cscript%3Ealert(7)%3C/script%3E', 'giorno[]=2026-12-01', 'giorno=1999-01-01', 'giorno=2101-01-01', 'giorno=99999999999999999999',
    'mese=9999-99', 'mese=2026-00', 'mese=%22%3E%3Csvg%20onload=alert(8)%3E', 'mese[]=x', 'mese=-1', 'giorno=2026-12-01%27%20OR%201=1--', 'giorno=' + 'A'.repeat(4000), 'd=%3Cscript%3E', 'vista=%3Cscript%3E']) {
    const rr = await x1.request.get(A('calendario/?' + q));
    const t = await rr.text();
    ok(`73: calendario ?${q.slice(0, 40)}: 200, niente riflesso`, rr.status() === 200 && !/<script>alert\(7|<svg onload=alert\(8|AAAAAAAAAA/.test(t) && !/Fatal|Warning|Stack trace/.test(t), rr.status());
  }

  // ---------- il giorno di un altro commerciale ----------
  for (const q of ['', 'giorno=' + g(3), 'mese=' + g(3).slice(0, 7), 'giorno=' + g(-2), 'd=' + g(3)]) {
    const t = await (await x1.request.get(A('calendario/' + (q ? '?' + q : '')))).text();
    ok(`73: calendario del primo (${q || 'mese'}): niente voci del secondo`, !/Sic255 segreta|Sic255 passata|Nota segreta|Luogo segreto|Sic Suo/.test(t));
  }
  // il conteggio del giorno conta solo le proprie: il giorno g(3) ha una voce del primo, quella del secondo non si conta
  const t3 = await (await x1.request.get(A('calendario/?giorno=' + g(3)))).text();
  const lab = (t3.match(new RegExp('data-ca-giorno="' + g(3) + '" aria-label="([^"]+)"')) || [])[1] || '';
  ok('73: il conteggio del giorno conta solo le voci proprie (1 in programma)', /1 in programma/.test(lab) && !/2 in programma/.test(lab), lab);
  // il secondo vede la sua (controllo che la prova sia vera)
  const t4 = await (await x2.request.get(A('calendario/?giorno=' + g(3)))).text();
  ok('73: (il secondo vede la sua attività nel suo calendario)', /Sic255 segreta del due/.test(t4) && !/Sic255 mia/.test(t4));
  // le azioni del riquadro del giorno su un'attività dell'altro: 404 e niente cambiato
  r = await post(x1, 'attivita/', { _crm: (await (async () => { await p1.goto(A('calendario/')); return p1.locator('input[name=_crm]').first().inputValue(); })()), azione: 'fatto', id: String(kSuo), esito: '1', ritorno: A('calendario/?giorno=' + g(3)) + '#ca-giorno' });
  ok('73: "Fatto" dal calendario su un\'attività dell\'altro: 404, ancora aperta', r.status() === 404 && uno(`SELECT fatto_at FROM {p}crm_compiti WHERE id = ${kSuo}`) === null, r.status());
  // "ritorno" verso un altro sito: si torna a una pagina dell'area
  const tok = await p1.locator('input[name=_crm]').first().inputValue();
  r = await post(x1, 'attivita/', { _crm: tok, azione: 'domani', id: String(kMio), ritorno: 'https://attaccante.example/calendario/' });
  const dove = r.headers()['location'] || '';
  ok('73: "A domani" con il ritorno verso un altro sito: si resta nell\'area', r.status() === 303 && dove.includes('/crm/') && !dove.includes('attaccante'), dove);
  r = await post(x1, 'attivita/', { _crm: tok, azione: 'domani', id: String(kMio), ritorno: '//attaccante.example/crm/' });
  ok('73: ritorno "//altro-sito": si resta nell\'area', !(r.headers()['location'] || '').includes('attaccante'), r.headers()['location']);
  await x1.close(); await x2.close();
};
