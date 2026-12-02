// Gruppo 74 degli attacchi (tools/sicurezza-prova.js): la Guida dell'area dei commerciali (2.56.0, /crm/guida/).
// Senza sessione (né l'indice né una scheda, neanche con il cookie del pannello o un cookie inventato), con una sessione del pannello
// mandata come cookie dell'area; nomi di scheda cattivi (percorsi con .., barre codificate, maiuscole, estensioni, script, troppo lunghi,
// le chiavi del file dei testi, byte nulli); la ricerca con HTML, script e testi enormi (esce come testo, nessun errore); il "?" con un
// percorso cattivo dopo la pagina; la guida con l'area spenta; il file dei testi e quello dei punti non si scaricano. Nessuna query: la
// guida non legge dati. Usa prove/crm-interno-cli.php; accende il CRM e l'area se serve.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, DIR, ok }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const attivi = path.join(DIR, 'moduli', 'addon-attivi.json');
  const acceso = n => { try { return JSON.parse(fs.readFileSync(attivi, 'utf8')).includes(n); } catch (e) { return false; } };
  if (!acceso('crm')) cli('accendi');
  cli('area', 'si');
  const A = (p = '') => BASE + '/crm/' + p;
  const PW = 'Attacco-Commerciale-2026';
  cli('utente', 'sic_crm256', 'commerciale', PW);
  const origine = new URL(BASE).origin;

  // ---------- senza sessione ----------
  const x0 = await browser.newContext();
  for (const u of ['guida/', 'guida/fatto/', 'guida/entrare/', 'guida/?cerca=password']) {
    const r = await x0.request.get(A(u), { maxRedirects: 0 });
    ok(`74: senza sessione ${u}: porta all'accesso, niente guida`, [302, 303].includes(r.status()) && !/cg-passo|cg-tessera/.test(await r.text()), r.status());
  }
  for (const c of [{ name: 'plume_crm', value: 'a'.repeat(32) }, { name: 'plume_crm', value: '../../tmp/sess_x' }, { name: 'PHPSESSID', value: 'b'.repeat(32) }]) {
    const x = await browser.newContext();
    await x.addCookies([{ ...c, url: BASE + '/' }]);
    const r = await x.request.get(A('guida/fatto/'), { maxRedirects: 0 });
    ok(`74: cookie inventato ${c.name}=${c.value.slice(0, 12)}: niente guida`, r.status() !== 200 && !/cg-passo/.test(await r.text()), r.status());
    await x.close();
  }
  // la sessione del pannello (amministratore) mandata come cookie dell'area
  const xp = await browser.newContext();
  const pp = await xp.newPage();
  await pp.goto(BASE + '/admin/login.php');
  await pp.fill('#username', 'prova'); await pp.fill('#password', 'Collaudo-Officina-2026');
  await Promise.all([pp.waitForNavigation(), pp.click('button[type=submit]')]);
  const sp = (await xp.cookies()).find(k => !/plume_crm/.test(k.name) && /sess|plume/i.test(k.name));
  if (sp) {
    const x = await browser.newContext();
    await x.addCookies([{ name: 'plume_crm', value: sp.value, url: BASE + '/' }]);
    const r = await x.request.get(A('guida/'), { maxRedirects: 0 });
    ok('74: la sessione del pannello usata come cookie dell\'area: niente guida', r.status() !== 200 && !/cg-tessera/.test(await r.text()), r.status());
    await x.close();
  } else ok('74: la sessione del pannello usata come cookie dell\'area: niente guida (nessun cookie del pannello trovato: niente da provare)', true);
  await xp.close();
  await x0.close();

  // ---------- dentro: nomi di scheda cattivi ----------
  const x1 = await browser.newContext();
  const p1 = await x1.newPage();
  await p1.goto(A('accedi/'));
  await p1.fill('#ca-username', 'sic_crm256'); await p1.fill('#ca-password', PW);
  await Promise.all([p1.waitForNavigation(), p1.click('main button[type=submit]')]);
  ok('74: il commerciale entra nell\'area', !/accedi/.test(p1.url()), p1.url());
  const cattivi = ['guida/../accesso/', 'guida/..%2F..%2Fincludes%2Fconfig.local.php/', 'guida/%2e%2e/', 'guida/fatto%00/', 'guida/fatto%2F..%2F/', 'guida/FATTO/', 'guida/fatto.php/',
    'guida/%3Cscript%3Ealert(74)%3C%2Fscript%3E/', 'guida/%22%3E%3Cimg%20src%3Dx%20onerror%3Dalert(74)%3E/', 'guida/' + 'x'.repeat(300) + '/', 'guida/schede/', 'guida/pagine/', 'guida/icone/', 'guida/gruppi/',
    'guida/fatto/fatto/', 'guida/-/', 'guida/%E2%80%AEfatto/', 'guida/fatto;ls/', 'guida/fatto\\/', 'guida/fatto?x=<script>alert(74)</script>'];
  for (const u of cattivi) {
    const r = await x1.request.get(A(u), { maxRedirects: 0 });
    const t = await r.text();
    const fine = u === 'guida/fatto?x=<script>alert(74)</script>';
    // l'ultima è una scheda vera con un parametro in più: si apre, senza riflettere niente; un .. che il sito normalizza porta
    // a un'altra pagina dell'area (200, ma senza la guida)
    const buono = fine ? (r.status() === 200 || r.status() === 301) && !/<script>alert\(74\)/.test(t) : (r.status() === 404 || r.status() === 301 || (r.status() === 200 && !/cg-passo|cg-tessera/.test(t))) && !/<script>alert\(74\)|onerror=alert\(74\)/.test(t) && !/DB_PASS|define\(/.test(t);
    ok(`74: scheda "${u.slice(0, 50)}": ${fine ? 'si apre senza riflettere' : '404 o altrove'}, niente di riflesso, nessun file`, buono && r.status() < 500, r.status());
  }
  // ---------- la ricerca ----------
  for (const v of ['<script>alert(74)</script>', '"><img src=x onerror=alert(74)>', '\u0000', 'x'.repeat(20000), '%', '\\\'', '{indirizzo}', '*grassetto*']) {
    const r = await x1.request.get(A('guida/?cerca=' + encodeURIComponent(v)));
    const t = await r.text();
    ok(`74: ricerca "${v.slice(0, 24).replace(/\u0000/, '\\0')}": 200, esce come testo`, r.status() === 200 && !/<script>alert\(74\)|<img src=x/.test(t) && !/<b>grassetto<\/b>/.test(t), r.status());
  }
  const ra = await x1.request.get(A('guida/?cerca[]=a&cerca[x]=b'));
  ok('74: ricerca come array: nessun errore', ra.status() === 200, ra.status());
  // ---------- il "?" con un indirizzo cattivo ----------
  await p1.goto(A('contatti/?cerca=%22%3E%3Cscript%3Ealert(74)%3C/script%3E'));
  const href = await p1.locator('.ca-guida-btn').getAttribute('href');
  ok('74: il "?" con un indirizzo pieno di HTML porta sempre a una scheda della guida', /\/crm\/guida\/([a-z0-9-]+\/)?$/.test(href || ''), href);
  // ---------- i POST non cambiano niente ----------
  const tok = await p1.locator('input[name=_crm]').first().inputValue();
  const rp = await x1.request.post(A('guida/fatto/'), { form: { _crm: tok, azione: 'elimina' }, headers: { Origin: origine }, maxRedirects: 0 });
  ok('74: un POST alla guida non fa niente di diverso dalla pagina (nessun errore, nessuna azione)', rp.status() < 500, rp.status());
  const rp2 = await x1.request.post(A('guida/fatto/'), { form: { azione: 'x' }, maxRedirects: 0 });
  ok('74: un POST senza gettone alla guida: 403', rp2.status() === 403, rp2.status());
  // ---------- i file dei testi e dei punti ----------
  for (const f of ['addon/crm/includes/guida-dati.php', 'addon/crm/includes/guida-punti.json', 'addon/crm/includes/area-guida.php']) {
    const r = await x1.request.get(BASE + '/' + f, { maxRedirects: 0 });
    const t = await r.text();
    ok(`74: ${f} non mostra il sorgente`, !/<\?php|crm_guida_dati|"foto"\s*:/.test(t), r.status());
  }
  // ---------- area spenta ----------
  cli('area', 'no');
  const rs = await x1.request.get(A('guida/fatto/'), { maxRedirects: 0 });
  ok('74: area spenta: la guida non risponde (404) anche con la sessione', rs.status() === 404 && !/cg-passo/.test(await rs.text()), rs.status());
  cli('area', 'si');
  await x1.close();
};
