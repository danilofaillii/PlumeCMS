// La 2.69.0 provata nel browser: i limiti del piano gratuito di newsletter e CRM e il riquadro "Sblocca" (includes/limiti.php).
// Tre giri sullo stesso sito, con il motore delle licenze finto (prove/licenze-finte.php: la copia minima del motore 2.68.0, mai nel
// prodotto) che prove/limiti-cli.php aggiunge al config.local.php:
//   A. gratis: 1.000 contatti, poi niente di nuovo da pannello, importazione e form; il visitatore non vede errori e la sua iscrizione
//      va in coda; avvisi in dashboard e Contatti con "Sblocca"; un'automazione attiva; niente A/B; un commerciale; /crm/ con la pagina
//      gentile; Vendite in anteprima spenta; il riquadro nei quattro aspetti e a 390 px.
//   B. sbloccato (tutto): la coda entra da sola, si aggiungono contatti, seconda automazione e secondo commerciale, /crm/ e Vendite aperti.
//   C. scaduta: quello che c'è resta (contatti oltre 1.000, automazioni attive, commerciali), il nuovo si ferma.
// uso: node prove/prova-limiti-269.js <base> <cartella del CMS> [cartella foto]
// Su un sito appena installato (prova-install.js: amministratore prova). Accende il CRM e crea contatti e utenti: sito da buttare.
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [B, CMS, FOTO = ''] = process.argv.slice(2);
const LIC = path.join(path.resolve(CMS), '..', 'licenze-prova-269.json');
const run = (file, ...a) => { const o = execFileSync('php', [path.join(__dirname, file), CMS, ...a.map(String)], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o.trim(); } };
const L = (...a) => run('limiti-cli.php', ...a);
const CRM = (...a) => run('crm-interno-cli.php', ...a);
const uno = q => { const r = L('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const foto = async (p, nome) => { if (FOTO) await p.screenshot({ path: `${FOTO}/limiti269-${nome}.png`, fullPage: true }); };
const err = [];
const PW = 'Commerciale-Prova-2026';

(async () => {
  const br = await chromium.launch();
  try { await prova(br); } finally { try { L('licenza', 'gratis'); L('sql', 'DELETE FROM {p}sicurezza_tentativi'); } catch (e) {} await br.close(); }
  C.fine(err);
})().catch(e => { console.error(e); process.exitCode = 1; });

async function flash(p) { return (await p.locator('.flash').first().innerText().catch(() => '')).trim(); }

/** Il riquadro "Sblocca": testo leggibile (4,5) nell'aspetto di adesso, pulsante di almeno 44 px, link a Licenze. */
function misuraRiquadro(p, sel) {
  return p.evaluate(sel => {
    const el = document.querySelector(sel); if (!el) return null;
    const rgb = s => { const m = s.match(/rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)(?:,\s*([\d.]+))?/); return m ? [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]] : null; };
    const lum = c => { const f = v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]); };
    const fondo = e => { for (; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c && c[3] > 0.5) return c; } return [255, 255, 255, 1]; };
    const rap = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
    let min = 99;
    el.querySelectorAll('h2, h3, p, b, span, a').forEach(t => {
      if (t.closest('.pn-sblocca-anteprima') || !t.textContent.trim() || t.getClientRects().length === 0) return;
      const r = rap(rgb(getComputedStyle(t).color), fondo(t)); if (r < min) min = r;
    });
    const btn = [...el.querySelectorAll('a.btn, button')].filter(b => !b.closest('.pn-sblocca-anteprima'));
    const alti = btn.map(b => Math.round(b.getBoundingClientRect().height));
    const sb = btn.find(b => /Sblocca/.test(b.textContent));
    return { contrasto: Math.round(min * 100) / 100, bottoni: alti, href: sb ? sb.getAttribute('href') : '', testo: el.innerText };
  }, sel);
}

async function prova(br) {
  // =============== Preparazione ===============
  L('motore', LIC);
  L('licenza', 'gratis');
  CRM('accendi');
  L('sql', "DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%@semina.it' OR email LIKE '%@limiti269.it'");
  try { L('sql', 'DELETE FROM {p}newsletter_oltre_limite'); } catch (e) {}
  L('sql', "DELETE FROM {p}newsletter_flussi WHERE nome LIKE 'Limiti 269%'");
  L('sql', "DELETE FROM {p}users WHERE username = 'comm269b'");
  L('sql', "UPDATE {p}users SET role = 'editor' WHERE role = 'commerciale' AND username <> 'comm269a'");
  const lista = L('lista', 'Limiti 269');
  L('sql', `UPDATE {p}moduli SET lista_id = ${lista}, lista_conferma = 0 WHERE id = 1`);
  const base = L('conta').contati;
  ok('preparazione: motore finto caricato, piano gratuito, limite 1.000', L('conta').max === 1000 && fs.existsSync(path.join(CMS, 'includes', 'config.local.php')), L('conta'));

  const p = await C.pagina(br, err);
  await C.entra(p, B);
  const vai = async u => { await p.goto(B + u, { waitUntil: 'domcontentloaded' }); };

  // =============== A. Gratis ===============
  L('semina', Math.max(0, 950 - base));
  await vai('/admin/');
  const avv = p.locator('div', { hasText: /contatti su 1\.000 del piano gratuito/ }).last();
  ok('A1. 950 contatti: la dashboard avvisa che oltre i 1.000 quelli nuovi non entrano, con "Sblocca"', /950 contatti su 1\.000/.test(await avv.innerText().catch(() => '')) && await avv.locator('a', { hasText: 'Sblocca' }).count() === 1, await avv.innerText().catch(() => ''));
  ok('A1. "Sblocca" porta a Impostazioni, Licenze (o Impostazioni finché la pagina Licenze non c\'è)', /(licenze|impostazioni)\.php\?blocco=pubblico/.test(await avv.locator('a', { hasText: 'Sblocca' }).getAttribute('href').catch(() => '')));
  await vai('/admin/newsletter-contatti.php');
  ok('A1. Contatti: l\'avviso "quasi pieno" (dal 90%)', await p.locator('#limiti-quasi').count() === 1 && await p.locator('.pn-sblocca').count() === 0);

  L('semina', 1000 - L('conta').contati);
  ok('A2. seminati fino a 1.000 contatti che contano', L('conta').contati === 1000, L('conta'));
  await vai('/admin/newsletter-contatti.php');
  const riq = await misuraRiquadro(p, '.pn-sblocca');
  ok('A2. Contatti a 1.000: il riquadro "Sblocca" con il lucchetto, cosa sblocca e il pulsante', !!riq && /Pubblico più grande/.test(riq.testo) && /Sblocca/.test(riq.testo), riq && riq.testo.slice(0, 200));
  ok('A2. il riquadro non scrive prezzi quando il motore non ne dà', riq && !/euro/i.test(riq.testo));
  await foto(p, 'contatti-pieno');
  if (FOTO) await p.locator('.pn-sblocca').first().screenshot({ path: `${FOTO}/limiti269-riquadro.png` }).catch(() => {});

  // Il riquadro nei quattro aspetti e al telefono.
  for (const a of ['aria', 'lavagna', 'cosmo', 'bottega']) {
    await p.evaluate(a => document.documentElement.setAttribute('data-pannello', a), a);
    await p.waitForTimeout(600); // i pulsanti cambiano colore con una transizione: si misura a transizione finita
    const m = await misuraRiquadro(p, '.pn-sblocca');
    ok(`A3. aspetto ${a}: testo del riquadro almeno 4,5 a 1, pulsante di almeno 44 px`, m && m.contrasto >= 4.5 && m.bottoni.length > 0 && m.bottoni.every(h => h >= 44), m && { c: m.contrasto, b: m.bottoni });
  }
  const t = await C.pagina(br, err, { telefono: true });
  await C.entra(t, B);
  await t.goto(B + '/admin/newsletter-contatti.php', { waitUntil: 'domcontentloaded' });
  ok('A3. a 390 px il riquadro si vede e la pagina non scorre di lato', await t.locator('.pn-sblocca').isVisible() && !(await t.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1)));
  await t.context().close();

  // Pannello: un contatto nuovo non entra.
  await vai('/admin/newsletter-contatto.php?nuovo=1');
  ok('A4. la pagina "Nuovo contatto" mostra già il riquadro', await p.locator('.pn-sblocca').count() >= 1);
  const campoEmail = p.locator('input[name=EMAIL], input[name="valori[EMAIL]"], input[type=email]').first();
  if (await campoEmail.count()) {
    await campoEmail.fill('nuovo@limiti269.it');
    await Promise.all([p.waitForNavigation().catch(() => {}), p.locator('form button[type=submit]').last().click()]);
  }
  ok('A4. salvare un contatto nuovo dal pannello: rifiutato con le parole giuste, niente scritto', /massimo del piano gratuito/.test(await p.locator('body').innerText()) && !uno("SELECT id FROM {p}newsletter_iscritti WHERE email = 'nuovo@limiti269.it'"), await flash(p));
  ok('A4. anche da riga di comando (la stessa funzione delle AI e del CRM): {limite}', !!(L('crea', 'cli@limiti269.it') || {}).limite);

  // Visitatore: il form dei Contatti iscrive alla lista senza conferma.
  const v = await br.newContext(); const vp = await v.newPage();
  vp.on('pageerror', e => err.push(e.message.slice(0, 200)));
  await vp.goto(B + '/contatti/', { waitUntil: 'networkidle' });
  const f = vp.locator('form[data-captcha]').first();
  for (const c of await f.locator('input:not([type=hidden]):not([type=checkbox]), textarea').all()) {
    const nome = await c.getAttribute('name'); const tipo = await c.getAttribute('type');
    if (nome === 'sito_web') continue;
    await c.fill(tipo === 'email' ? 'visitatore@limiti269.it' : (tipo === 'tel' ? '+39 333 1234567' : 'Prova visitatore'));
  }
  await f.locator('input[name=privacy]').check();
  await f.locator('.captcha input[type=checkbox]').check();
  await vp.waitForSelector('form.verificato', { timeout: 30000 });
  const risp = await Promise.all([vp.waitForNavigation(), f.locator('button[type=submit]').click()]).then(r => r[0]);
  const testoV = await vp.locator('body').innerText();
  ok('A5. il visitatore oltre il limite vede la pagina di ringraziamento di sempre, nessun errore', risp && risp.status() === 200 && /Ricevuto|Grazie|grazie/.test(testoV) && !/errore|limite|piano/i.test(testoV), testoV.slice(0, 160));
  ok('A5. la persona è in attesa e nella coda, non conta', uno("SELECT stato FROM {p}newsletter_iscritti WHERE email = 'visitatore@limiti269.it'") === 'in_attesa' && L('conta').coda === 1 && L('conta').contati === 1000, L('conta'));
  ok('A5. l\'invio del form resta in Invii dei form', +uno("SELECT COUNT(*) FROM {p}moduli_invii WHERE email = 'visitatore@limiti269.it'") >= 1);
  // Doppia conferma: il link apre la pagina di sempre.
  const tok = L('richiesta', 'conferma@limiti269.it', lista);
  await vp.goto(B + '/newsletter-conferma/?t=' + tok, { waitUntil: 'domcontentloaded' });
  ok('A6. la conferma dell\'email oltre il limite: la pagina "sei dentro" di sempre', /dentro|confermat/i.test(await vp.locator('body').innerText()) && !/limite|piano/i.test(await vp.locator('body').innerText()));
  ok('A6. confermata ma in coda: 2 in coda, 1.000 che contano', L('conta').coda === 2 && L('conta').contati === 1000, L('conta'));
  await v.close();
  await vai('/admin/');
  ok('A6. la dashboard dice che 2 iscrizioni confermate aspettano il posto', /2 iscrizioni confermate aspettano/.test(await p.locator('body').innerText()));

  // Importazione: 0 posti.
  await vai('/admin/newsletter-importa.php');
  ok('A7. Importa contatti con 0 posti: il riquadro dice che si aggiornano solo quelli che ci sono', await p.locator('.pn-sblocca').count() === 1 && /aggiornare/.test(await p.locator('.pn-sblocca').innerText()));

  // Automazioni: una attiva.
  const fl = n => CRM('flusso', JSON.stringify({ nome: 'Limiti 269 ' + n, stato: 'attiva', inneschi: [{ tipo: 'lista', id: lista }], grafo: { nodi: [{ id: 0, tipo: 'innesco', x: 40, y: 40, dati: {} }, { id: 1, tipo: 'email', x: 40, y: 200, dati: { oggetto: 'Benvenuto', corpo: '<p>Ciao {nome}</p>' } }], archi: [{ da: 0, uscita: 'poi', a: 1 }] } }));
  L('sql', "UPDATE {p}newsletter_flussi SET stato = 'in_pausa' WHERE stato = 'attiva'");
  const f1 = fl('uno'); const f2 = fl('due');
  const st = id => uno(`SELECT stato FROM {p}newsletter_flussi WHERE id = ${+id || 0}`);
  ok('A8. la prima automazione si attiva, la seconda resta in pausa (una attiva gratis)', st(f1) === 'attiva' && st(f2) === 'in_pausa', { f1, f2, s1: st(f1), s2: st(f2) });
  await vai('/admin/newsletter-flussi.php');
  ok('A8. l\'elenco delle automazioni dice "1 attiva su 1" con "Sblocca"', await p.locator('#fl-limite').count() === 1 && await p.locator('#fl-limite a', { hasText: 'Sblocca' }).count() === 1);
  await vai('/admin/newsletter-flussi.php?sblocca=automazioni');
  ok('A8. dopo il rifiuto la finestra "Sblocca" si apre da sola, con "Non adesso"', await p.locator('dialog.pn-sblocca-finestra[open]').count() === 1 && /Automazioni/.test(await p.locator('dialog.pn-sblocca-finestra').innerText()));
  await foto(p, 'finestra-automazioni');
  if (FOTO) await p.locator('dialog.pn-sblocca-finestra').screenshot({ path: `${FOTO}/limiti269-finestra.png` }).catch(() => {});
  await p.click('dialog.pn-sblocca-finestra [data-chiudi-dialogo]');
  ok('A8. "Non adesso" chiude la finestra', await p.locator('dialog.pn-sblocca-finestra[open]').count() === 0);

  // A/B e report avanzati.
  await vai('/admin/newsletter.php?scheda=campagne');
  ok('A9. creare una campagna: il test A/B è chiuso, con "Sblocca"', await p.locator('#nl-ab-chiuso').count() === 1);

  // CRM: squadra.
  const c1 = CRM('utente', 'comm269a', 'commerciale', PW);
  await vai('/admin/utenti.php');
  ok('A10. Utenti: "Commerciali: 1 di 1 nel piano gratuito" con "Sblocca"', /1<\/b> di 1 nel piano gratuito|Commerciali: 1 di 1/.test(await p.locator('#ut-commerciali').innerText().catch(() => '')) || /1 di 1/.test(await p.locator('#ut-commerciali').innerText().catch(() => '')), await p.locator('#ut-commerciali').innerText().catch(() => ''));
  // Un secondo commerciale dal pannello.
  const formNuovo = p.locator('form:has(select[name=role])').first();
  let rifiutato = false;
  if (await formNuovo.count()) {
    const campo = async (sel, val) => { const x = formNuovo.locator(sel).first(); if (await x.count()) await x.fill(val); };
    await campo('input[name=username]', 'comm269b'); await campo('input[name=email]', 'comm269b@limiti269.it');
    await campo('input[name=password]', PW); await campo('input[name=password2]', PW); await campo('input[name=display_name]', 'Commerciale B');
    await formNuovo.locator('select[name=role]').selectOption('commerciale');
    await Promise.all([p.waitForNavigation().catch(() => {}), formNuovo.locator('button.btn-primary').first().click()]);
    rifiutato = /massimo del piano gratuito|Squadra commerciale/.test(await flash(p));
  }
  ok('A10. un secondo Commerciale: rifiutato, la finestra "Sblocca" aperta, nessun utente creato', rifiutato && await p.locator('dialog.pn-sblocca-finestra[open]').count() === 1 && !uno("SELECT id FROM {p}users WHERE username = 'comm269b'"), await flash(p));
  // L'area dei commerciali.
  CRM('area', 'si');
  const a = await br.newContext(); const ap = await a.newPage();
  const ra = await ap.goto(B + '/crm/', { waitUntil: 'domcontentloaded' });
  ok('A11. /crm/ senza «Squadra commerciale»: la pagina gentile (200) che porta al pannello', ra.status() === 200 && await ap.locator('#ca-chiusa').count() === 1 && await ap.locator('#ca-chiusa a[href*="admin"]').count() === 1);
  const ra2 = await ap.goto(B + '/crm/accedi/', { waitUntil: 'domcontentloaded' });
  ok('A11. anche la pagina di accesso dell\'area è chiusa (niente modulo di accesso)', ra2.status() === 200 && await ap.locator('#ca-chiusa').count() === 1 && await ap.locator('input[type=password]').count() === 0);
  // Il commerciale entra dal pannello, come prima della 2.54.0.
  await ap.goto(B + '/admin/login.php', { waitUntil: 'domcontentloaded' });
  await ap.fill('#username', 'comm269a'); await ap.fill('#password', PW);
  await Promise.all([ap.waitForNavigation(), ap.click('button[type=submit]')]);
  ok('A11. il commerciale entra nel pannello (non viene mandato a /crm/)', /\/admin\//.test(ap.url()) && !/\/crm\//.test(ap.url()), ap.url());
  await a.close();
  // Vendite.
  await vai('/admin/addon-pagina.php?a=crm&p=impostazioni');
  const imp = { area: await p.locator('#crm-area-chiusa').count(), sito: await p.locator('#crm-sito-chiuso').count(), prev: await p.locator('#crm-prev-chiuso').count(), casella: await p.locator('#crm-casella-chiusa').count() };
  ok('A12. Impostazioni del CRM: riquadri "Sblocca" per area, "Sul sito adesso", preventivi e casella', imp.area === 1 && imp.sito === 1 && imp.prev === 1 && imp.casella === 1, imp);
  ok('A12. le impostazioni di "Sul sito adesso" e della casella sono in anteprima spenta (inert)', await p.locator('#crm-sito .pn-sblocca-anteprima[inert]').count() === 1 && await p.locator('#crm-casella .pn-sblocca-anteprima[inert]').count() === 1);
  await foto(p, 'crm-impostazioni');
  await vai('/admin/addon-pagina.php?a=crm&p=oggi');
  ok('A12. CRM > Oggi: "Sul sito adesso" chiuso con "Sblocca", la pagina resta usabile', await p.locator('#crm-adesso #crm-adesso-chiuso').count() === 1 && await p.locator('#crm-adesso-chiuso a', { hasText: 'Sblocca' }).count() === 1);
  const pv0 = +(uno('SELECT COUNT(*) FROM {p}crm_preventivi') || 0);
  const pvR = require('child_process').spawnSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, 'preventivo', '0', String(+c1 || 1), 'bozza'], { encoding: 'utf8' });
  const pvNo = String(pvR.stdout || '') + String(pvR.stderr || '');
  ok('A12. un preventivo nuovo non si crea senza «Vendite» (riga di comando: rifiutato, nessuna riga)', +(uno('SELECT COUNT(*) FROM {p}crm_preventivi') || 0) === pv0 && /Vendite/.test(JSON.stringify(pvNo)), pvNo);

  // =============== B. Sbloccato: tutto ===============
  L('licenza', JSON.stringify({ blocchi: ['tutto'], stato: 'attiva' }));
  await vai('/admin/newsletter-contatti.php');
  ok('B1. con «Pubblico più grande» la coda entra da sola (aprendo Contatti): 1.002, coda vuota', L('conta').contati === 1002 && L('conta').coda === 0, L('conta'));
  ok('B1. chi aspettava è attivo e nella lista', uno("SELECT stato FROM {p}newsletter_iscritti WHERE email = 'visitatore@limiti269.it'") === 'attivo' && +uno(`SELECT COUNT(*) FROM {p}newsletter_iscritti_liste l JOIN {p}newsletter_iscritti i ON i.id = l.iscritto_id WHERE i.email = 'conferma@limiti269.it' AND l.lista_id = ${lista}`) === 1);
  ok('B1. Contatti senza riquadri né avvisi', await p.locator('.pn-sblocca').count() === 0 && await p.locator('#limiti-quasi').count() === 0);
  ok('B2. un contatto nuovo entra (riga di comando, la funzione del pannello)', !!(L('crea', 'sbloccato@limiti269.it') || {}).id);
  const f3 = fl('tre');
  ok('B3. con «Automazioni» la terza automazione si attiva', st(f3) === 'attiva');
  await vai('/admin/utenti.php');
  ok('B4. con «Squadra commerciale» il limite è 5', /di 5/.test(await p.locator('#ut-commerciali').innerText().catch(() => '')), await p.locator('#ut-commerciali').innerText().catch(() => ''));
  CRM('utente', 'comm269b', 'commerciale', PW);
  const a2 = await br.newContext(); const ap2 = await a2.newPage();
  await ap2.goto(B + '/crm/accedi/', { waitUntil: 'domcontentloaded' });
  ok('B5. /crm/ aperta: la pagina di accesso dell\'area', await ap2.locator('#ca-chiusa').count() === 0 && await ap2.locator('input[type=password]').count() === 1);
  await a2.close();
  await vai('/admin/addon-pagina.php?a=crm&p=impostazioni');
  ok('B6. Impostazioni del CRM senza riquadri "Sblocca"', await p.locator('.pn-sblocca').count() === 0);
  await vai('/admin/addon-pagina.php?a=crm&p=oggi');
  ok('B6. CRM > Oggi: "Sul sito adesso" aperto', await p.locator('#crm-adesso').count() === 1 && await p.locator('#crm-adesso-chiuso').count() === 0);
  const pv = safe(() => CRM('preventivo', 0, +c1 || 1, 'inviato', 'Preventivo 269'));
  ok('B7. con «Vendite» un preventivo si crea e si manda', pv && pv.stato === 'inviato', pv);
  await vai('/admin/newsletter.php?scheda=campagne');
  ok('B8. il test A/B è aperto', await p.locator('#nl-ab-chiuso').count() === 0);

  // =============== C. Licenza scaduta ===============
  L('licenza', JSON.stringify({ blocchi: ['tutto'], stato: 'scaduta' }));
  ok('C1. scaduta: i contatti oltre i 1.000 restano tutti', L('conta').contati === 1003, L('conta'));
  ok('C1. scaduta: un contatto nuovo non entra', !!(L('crea', 'scaduta@limiti269.it') || {}).limite);
  ok('C2. scaduta: le tre automazioni attive restano attive', st(f1) === 'attiva' && st(f3) === 'attiva' && uno(`SELECT stato FROM {p}newsletter_flussi WHERE id = ${+f2}`) === 'in_pausa');
  ok('C2. scaduta: un\'automazione già attiva si salva ancora come attiva', L('ammessa', f3) === true);
  const f4 = fl('quattro');
  ok('C2. scaduta: una nuova automazione non si attiva', st(f4) === 'in_pausa');
  ok('C3. scaduta: i due commerciali restano commerciali', +uno("SELECT COUNT(*) FROM {p}users WHERE username IN ('comm269a','comm269b') AND role = 'commerciale'") === 2);
  const a3 = await br.newContext(); const ap3 = await a3.newPage();
  await ap3.goto(B + '/crm/', { waitUntil: 'domcontentloaded' });
  ok('C4. scaduta: /crm/ torna la pagina gentile', await ap3.locator('#ca-chiusa').count() === 1);
  if (pv && pv.codice) {
    const rp = await ap3.goto(B + '/preventivo/' + pv.codice + '/', { waitUntil: 'domcontentloaded' });
    ok('C5. scaduta: il preventivo già mandato si apre ancora e si può accettare', rp.status() === 200 && await ap3.locator('form button[type=submit], button', { hasText: /Accetto|Accetta/ }).count() >= 1, rp.status());
  } else ok('C5. scaduta: il preventivo già mandato si apre ancora', false, 'preventivo non creato');
  await a3.close();
  await vai('/admin/newsletter-contatti.php');
  const rs = await misuraRiquadro(p, '.pn-sblocca');
  ok('C6. scaduta: il riquadro dice che la licenza è scaduta e che quello che c\'è resta', rs && /scaduta/.test(rs.testo) && /resta/.test(rs.testo), rs && rs.testo.slice(0, 300));

  // Pulizia: niente resta seminato.
  L('licenza', 'gratis');
  L('sql', "UPDATE {p}newsletter_flussi SET stato = 'in_pausa' WHERE nome LIKE 'Limiti 269%'");
  L('sql', "DELETE FROM {p}newsletter_iscritti WHERE email LIKE '%@semina.it'");
}

function safe(f) { try { return f(); } catch (e) { return { errore: (String(e.stderr || '') + String(e.stdout || '') + String(e.message || e)).slice(0, 400) }; } }
