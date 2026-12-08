// La console Hubble 2.45.0 (addon hubble): la presentazione in /hubble/ (testi, pulsanti, schermate che si caricano davvero, telefono),
// la versione sempre in vista nell'area personale (tecnico e cliente, 1280 e 390 px), "Chiedi più siti" (validazioni, una richiesta
// aperta, email all'amministratore e al tecnico, riquadro nel pannello, siti consentiti che permettono davvero il quarto sito fino
// alla registrazione via api, Chiudi senza alzare) e il dettaglio di ogni semaforo rosso o giallo, nell'elenco e nel dettaglio,
// anche per il cliente in sola lettura, con i colori coerenti con le voci.
//
// uso: node prove/prova-hubble-245.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>
// Prima: la console preparata come per prova-hubble-console.js (addon acceso, CMS_HUBBLE_LOCALE con almeno quattro indirizzi e
// CMS_HUBBLE_HTTP nel config, server di posta finto acceso). Non accende siti finti: i siti si registrano da riga di comando
// (hubble-sito-finto.php) con gli indirizzi di CMS_HUBBLE_LOCALE, e online, certificato e ora del rapporto si scrivono nel database.
// Lascia dati di prova (account @hubble-245.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina, entraPannello, postaFinta, posta, aspettaEmail, largo } = require('./addon-a-comune');

const [B, DIR, UTENTE, PASSWORD, PORTA_SMTP, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prove/prova-hubble-245.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-245-'));
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, path.join(LAVORO, 's' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-245-Prova';
const T1 = 'tecnico1@hubble-245.it', T2 = 'tecnico2@hubble-245.it', CL = 'cliente1@hubble-245.it', AVVISI = 'avvisi-console@hubble-245.it';
const VERSIONE = fs.readFileSync(path.join(DIR, 'VERSIONE'), 'utf8').trim();
const sleep = ms => new Promise(r => setTimeout(r, ms));

async function codice(email) {
  for (let i = 0; i < 70; i++) {
    const ultimo = parseInt(cli('uno', `SELECT totp_ultimo FROM {p}hc_account WHERE email = '${email}'`), 10) || 0;
    const adesso = Math.floor(Date.now() / 1000 / 30);
    for (const d of [0, 1]) if (adesso + d > ultimo && (Date.now() / 1000) % 30 < 27) return cli('totp', email, d);
    await sleep(1000);
  }
  return '000000';
}
async function vai(p, u) { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r ? r.status() : 0; }
async function invia(p, sel) { await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), p.click(sel)]); }
async function entra(p, email, pw = PW) {
  await vai(p, '/hubble/accedi/');
  await p.fill('#hc-email', email); await p.fill('#hc-password', pw);
  await invia(p, '#hc-accedi button[type=submit]');
  if (p.url().includes('/hubble/codice/')) { await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-form-codice button[type=submit]'); }
}
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { u: B + u, campi });
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
const testo = async (p, sel) => (await p.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ');
async function nuovoCodice(p) {
  await vai(p, '/hubble/siti/');
  await invia(p, 'form[action$="/hubble/aggiungi/"] button[type=submit]');
  return (await p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
}
/** Il contrasto fra il colore del testo e il fondo della pagina (fondo opaco del body): rapporto WCAG. */
async function contrasto(p, sel) {
  return p.evaluate(sel => {
    const rgb = c => (c.match(/[\d.]+/g) || []).map(Number);
    const lum = ([r, g, b]) => { const f = x => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
    const out = [];
    // 2.48.0: il fondo è quello del primo contenitore con un colore pieno (la presentazione ha il suo), altrimenti quello della pagina.
    const fondoDi = e => { for (let x = e; x; x = x.parentElement) { const c = rgb(getComputedStyle(x).backgroundColor); if (c.length >= 3 && (c[3] === undefined || c[3] === 1)) return c; } return rgb(getComputedStyle(document.body).backgroundColor); };
    for (const e of document.querySelectorAll(sel)) {
      const fondo = fondoDi(e);
      const c = rgb(getComputedStyle(e).color); const a = c[3] === undefined ? 1 : c[3];
      const mix = [0, 1, 2].map(i => c[i] * a + fondo[i] * (1 - a));
      const l1 = lum(mix), l2 = lum(fondo);
      out.push((Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05));
    }
    return out.length ? Math.min(...out) : 0;
  }, sel);
}
/** Le immagini della pagina: scorre fino a ognuna (loading=lazy) e ritorna [src, completa, larghezza naturale, width, height, alt]. */
async function immagini(p, sel) {
  return p.evaluate(async sel => {
    const out = [];
    for (const i of document.querySelectorAll(sel)) {
      i.scrollIntoView(); await new Promise(r => setTimeout(r, 50));
      if (!i.complete) await new Promise(r => { i.addEventListener('load', r, { once: true }); i.addEventListener('error', r, { once: true }); setTimeout(r, 5000); });
      out.push([i.getAttribute('src'), i.complete, i.naturalWidth, i.getAttribute('width'), i.getAttribute('height'), i.getAttribute('alt') || '', i.getAttribute('loading') || '']);
    }
    return out;
  }, sel);
}
/** Coerenza dei colori di una pagina: per ogni scheda (o per il dettaglio) un semaforo rosso vuole una voce rossa, e viceversa. */
async function coerenza(p) {
  return p.evaluate(() => {
    // 3.4.0: nella pagina del sito conta la scheda (striscia dei semafori e voci); nell'elenco ogni voce ha i pallini e il bordo.
    const male = [];
    if (!document.querySelector('#hc-scheda')) {
      for (const v of document.querySelectorAll('.hc-sito')) {
        const n = (v.querySelector('.hc-voce-nome') || {}).textContent;
        if (v.querySelector('.hc-pl-errore') && !v.classList.contains('hc-sito-errore')) male.push('bordo non rosso ' + n);
        if (!v.querySelector('.hc-pl-errore') && v.querySelector('.hc-pl-attenzione') && !v.classList.contains('hc-sito-attenzione')) male.push('bordo non giallo ' + n);
        if (!v.querySelector('.hc-pl-errore, .hc-pl-attenzione') && /hc-sito-(errore|attenzione)/.test(v.className)) male.push('bordo colorato senza pallini ' + n);
      }
      return male;
    }
    const blocchi = [document.querySelector('#hc-scheda')];
    for (const b of blocchi) {
      for (const liv of ['errore', 'attenzione']) {
        const sem = b.querySelectorAll('.hc-sem-' + liv).length, voci = b.querySelectorAll('.hc-pb-' + liv).length;
        // Un semaforo di quel colore vuole almeno una voce di quel colore; una voce rossa vuole un semaforo rosso (una voce gialla può
        // stare sotto un semaforo già rosso della stessa categoria).
        if ((sem > 0 && voci === 0) || (liv === 'errore' && voci > 0 && sem === 0)) male.push((b.querySelector('h3,h1') || {}).textContent + ' ' + liv + ' sem=' + sem + ' voci=' + voci);
      }
      const cls = b.className || '';
    }
    return male;
  });
}

(async () => {
  cli('accendi');
  cli('accendi'); // due volte: hc_installa() è idempotente
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const loc = ((cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '').split(',').map(x => x.trim()).filter(Boolean);
  if (loc.length < 4 || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE con quattro indirizzi e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  const INDIRIZZI = loc.map(x => 'http://' + x);
  cli('esegui', "DELETE r FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email LIKE '%@hubble-245.it'");
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-245.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-245.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-245.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  // Gli indirizzi di prova si liberano anche da siti di altre prove (stesso indirizzo, altro tecnico: si possono avere, ma qui si vuole ordine).
  cli('crea', T1, 'tecnico', PW); cli('crea', T2, 'tecnico', PW); cli('crea', CL, 'cliente', PW);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Marco Tecnico' WHERE email = '${T1}'`);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Giulia Seconda' WHERE email = '${T2}'`);
  const br = await chromium.launch();
  const adm = await pagina(br, err);
  await entraPannello(adm, B, UTENTE, PASSWORD);
  await postaFinta(adm, B, PORTA_SMTP, AVVISI);

  // === 0. La tabella nuova
  ok('schema: la tabella hc_richieste c\'è (anche dopo due accensioni)', cli('uno', "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_richieste')") == 1);
  ok('schema: hc_richieste ha le colonne quanti, tipo, messaggio, telefono, stato, limite_dato', String(cli('uno', "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_richieste') AND column_name IN ('quanti','tipo','messaggio','telefono','stato','limite_dato')")) === '6');

  // === 1. La presentazione
  for (const w of [1280, 768, 390]) {
    const an = await pagina(br, err, w, 900);
    const st = await vai(an, '/hubble/');
    // 2.48.0: la presentazione è rifatta nella lingua del sito di plumeCMS (.hcp, titoli maiuscoli): il testo si legge com'è scritto (textContent).
    const t = ((await an.locator('.hcp').first().textContent().catch(() => '')) || '').replace(/\s+/g, ' ');
    if (w === 1280) {
      ok('presentazione: /hubble/ senza accesso risponde 200 con il titolo e l\'occhiello', st === 200 && /Tutti i tuoi siti, in un solo posto/.test(((await an.locator('h1').first().textContent()) || '')) && /la console dei tuoi siti/i.test(await testo(an, '.hcp-hero .occhiello')), st);
      // 2.48.0: lo stile delle aperture (tema Cosmo) qualunque sia il tema del sito della console.
      const stile = await an.evaluate(() => {
        const cs = s => getComputedStyle(document.querySelector(s));
        const img = document.querySelector('.hcp-hero .hc-foto img');
        return { fondo: cs('.hcp').backgroundColor, font: cs('.hcp h1').fontFamily, maiuscolo: cs('.hcp h1').textTransform, em: cs('.hcp h1 em').backgroundImage,
          occhiello: cs('.hcp-hero .occhiello').color, filtro: img ? getComputedStyle(img).filter : '', velo: getComputedStyle(document.querySelector('.hcp-hero .hcp-cornice'), '::after').backgroundImage };
      });
      ok('presentazione: fondo blu notte, titolo Space Grotesk maiuscolo con la parte sfumata, occhiello ciano', stile.fondo === 'rgb(6, 10, 23)' && /Space Grotesk/.test(stile.font) && stile.maiuscolo === 'uppercase' && /gradient/.test(stile.em) && stile.occhiello === 'rgb(34, 211, 238)', stile);
      ok('presentazione: la schermata dell\'apertura in bianco e nero con il velo ciano-viola', /grayscale\(1\)/.test(stile.filtro) && /gradient/.test(stile.velo), stile);
      const nums = await an.locator('.hcp-numeri li').allTextContents();
      ok('presentazione: quattro numeri in evidenza (ogni 5 minuti, 6 semafori, 3 siti gratis, 1 rapporto al mese)', nums.length === 4 && /5\s*minuti/.test(nums[0]) && /6\s*semafori/.test(nums[1]) && /3\s*siti gratis/.test(nums[2]) && /1\s*rapporto al mese/.test(nums[3]), nums);
      ok('presentazione: in fondo di nuovo i due pulsanti', await an.locator('.hcp-fine .hc-cta a').count() === 2);
      ok('presentazione: pulsante "Crea un account gratuito" verso la registrazione', await an.locator('.hc-cta a.btn-viola[href$="/hubble/registrati/"]', { hasText: 'Crea un account gratuito' }).count() >= 1);
      ok('presentazione: pulsante "Accedi alla tua area" verso l\'accesso', await an.locator('.hc-cta a[href$="/hubble/accedi/"]', { hasText: 'Accedi alla tua area' }).count() >= 1);
      ok('presentazione: cosa fa Hubble (aggiornamenti, sicurezza, online ogni 5 minuti, certificato, statistiche, motori, email, rapporto, sola lettura, due comandi, firmati, nessun dato)',
        ['Aggiornamenti', 'Sicurezza', 'Ogni 5 minuti', 'Certificato HTTPS', 'Statistiche', 'Motori di ricerca', 'Email quando serve', 'Il rapporto del mese', 'sola lettura', '"Aggiorna ora" e "Chiedi il rapporto"', 'Pacchetti firmati', 'Nessun dato dei visitatori'].every(x => t.includes(x)));
      ok('presentazione: collegare un sito in 3 passi con il codice HUBBLE1- e Impostazioni, Hubble', /Collega un sito in 3 passi/i.test(t) && /HUBBLE1-/.test(t) && /Impostazioni, Hubble/.test(t) && await an.locator('.hc-tre li').count() === 3);
      ok('presentazione: gratis fino a 3 siti e "chiedi più siti", senza prezzi', /Gratis fino a 3 siti/.test(t) && /più siti/i.test(t) && !/€|\beuro\b|prezz|al mese\b|abbonament/i.test(t));
      ok('presentazione: l\'esempio di Marco (tre momenti) e le domande frequenti', /Un lunedì di Marco/i.test(t) && await an.locator('.hcp-linea li').count() === 3 && await an.locator('details.hc-faq').count() >= 5);
      const imgs = await immagini(an, '.hc-foto img');
      ok('presentazione: quattro schermate della console', imgs.length === 4, imgs.map(x => x[0]));
      ok('presentazione: ogni schermata si carica davvero (larghezza naturale > 0)', imgs.length === 4 && imgs.every(x => x[1] && x[2] > 0), imgs.map(x => [x[0], x[2]]));
      ok('presentazione: ogni schermata ha width, height e un alt descrittivo', imgs.every(x => +x[3] > 0 && +x[4] > 0 && x[5].length > 40));
      ok('presentazione: la prima schermata subito, le altre con loading="lazy"', imgs.slice(1).every(x => x[6] === 'lazy'));
      const stati = [];
      for (const [src] of imgs) { const r = await an.request.get(new URL(src, B + '/').href); stati.push([r.status(), r.headers()['content-type'], (await r.body()).length]); }
      ok('presentazione: le schermate rispondono 200 come image/webp, con un peso > 0', stati.length === 4 && stati.every(x => x[0] === 200 && /image\/webp/.test(x[1] || '') && x[2] > 1000), stati);
      const c = await contrasto(an, '.hc-cosa p, .hc-sotto, .hc-foto figcaption, .hc-intro, .hc-faq summary');
      ok('presentazione: contrasto dei testi almeno 4,5 sul fondo', c >= 4.5, c.toFixed(2));
    }
    ok(`presentazione a ${w} px: niente scorrimento di lato`, await largo(an) <= 0, await largo(an));
    if (w === 390) ok('presentazione a 390 px: i due pulsanti alti almeno 44 px', (await an.locator('.hc-cta').first().locator('a').evaluateAll(as => as.map(a => a.getBoundingClientRect().height))).every(h => h >= 44));
    await an.context().close();
  }

  // === 2. I siti del tecnico: rapporti con tutti i motivi di rosso e giallo
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  ok('il tecnico entra nella console', p1.url() === B + '/hubble/', p1.url());
  await vai(p1, '/hubble/cos-e/');
  ok('/hubble/cos-e/ per chi è entrato: "Vai ai tuoi siti" in cima e niente "Crea un account"', await p1.locator('.hc-gia-dentro a[href$="/hubble/"]', { hasText: 'Vai ai tuoi siti' }).count() === 1 && await p1.locator('a:has-text("Crea un account gratuito")').count() === 0);
  const nomi = ['Officina Rossa', 'Bottega Verde', 'Libreria Gialla'];
  const ids = [];
  for (let k = 0; k < 3; k++) {
    const c = await nuovoCodice(p1);
    const r = finto(k + 1, 'registra', c, INDIRIZZI[k], nomi[k]);
    ok(`registrazione del sito ${nomi[k]}`, r.codice === 200, r);
    await sleep(1100);
    ids.push(String(cli('uno', `SELECT sito_id FROM {p}hc_siti WHERE nome = '${nomi[k]}' AND tecnico_id = (SELECT id FROM {p}hc_account WHERE email = '${T1}')`)));
  }
  ok('rapporto con tutti i motivi (variante rossi)', finto(1, 'rapporto', 'rossi').codice === 200);
  // 2.53.1: la console confronta la versione con l'ultima ufficiale (o con la più nuova dei rapporti): il sito pulito dice una versione
  // più nuova di tutte, così resta pulito anche quando la console sa l'ultima versione vera.
  fs.writeFileSync(path.join(LAVORO, 's2', 'versione.txt'), '2.99.0');
  ok('rapporto pulito (variante normale)', finto(2, 'rapporto', 'normale').codice === 200);
  ok('rapporto solo da migliorare (variante gialli)', finto(3, 'rapporto', 'gialli').codice === 200);
  const tutti = `WHERE sito_id IN ('${ids.join("','")}')`;
  cli('esegui', `UPDATE {p}hc_siti SET online = 1, online_codice = 200, online_ms = 150, giu_dal = NULL, online_controllato = NOW(), cert_scade = DATE_ADD(NOW(), INTERVAL 90 DAY), cert_valido = 1, cert_controllato = NOW(), cert_motivo = '' ${tutti}`);

  await vai(p1, '/hubble/siti/');
  const sc1 = p1.locator('.hc-sito', { hasText: nomi[0] }), sc2 = p1.locator('.hc-sito', { hasText: nomi[1] }), sc3 = p1.locator('.hc-sito', { hasText: nomi[2] });
  // 3.4.0: nell'elenco del modo Sito ogni voce ha i sei pallini (con la frase per il lettore di schermo) e il bordo del colore più grave;
  // le voci dei problemi stanno nella scheda, nel "Cosa fare" di ogni semaforo e nei dettagli.
  const pl = (sc, c) => sc.locator(`.hc-pl[data-c=${c}]`).getAttribute('class').catch(() => '');
  ok('elenco: il sito con i motivi ha il bordo rosso (hc-sito-errore) e i pallini rossi con la frase "Da sistemare"', /hc-sito-errore/.test(await sc1.getAttribute('class')) && await sc1.locator('.hc-pl-errore').count() >= 1 && /da sistemare/i.test(await sc1.locator('.hc-pallini').textContent()), await sc1.locator('.hc-pallini').textContent());
  ok('elenco: rossi i pallini di Aggiornamenti, Sicurezza e Motori di ricerca', /hc-pl-errore/.test(await pl(sc1, 'aggiornamenti')) && /hc-pl-errore/.test(await pl(sc1, 'sicurezza')) && /hc-pl-errore/.test(await pl(sc1, 'seo')), [await pl(sc1, 'aggiornamenti'), await pl(sc1, 'sicurezza'), await pl(sc1, 'seo')]);
  ok('elenco: il nome porta alla scheda del sito', String(await sc1.locator('.hc-voce-nome').getAttribute('href')).includes(`/hubble/sito/${ids[0]}/`));
  ok('elenco: il sito pulito non ha pallini rossi o gialli né bordo colorato', await sc2.locator('.hc-pl-errore, .hc-pl-attenzione').count() === 0 && !/hc-sito-(errore|attenzione)/.test(await sc2.getAttribute('class')));
  ok('elenco: il sito solo da migliorare è giallo, senza pallini rossi', /hc-sito-attenzione/.test(await sc3.getAttribute('class')) && await sc3.locator('.hc-pl-errore').count() === 0 && await sc3.locator('.hc-pl-attenzione').count() >= 1);
  ok('elenco: sei pallini per sito, con Motori (di ricerca)', await sc2.locator('.hc-pl').count() === 6 && /Motori:/.test(await sc2.locator('.hc-pallini').textContent()), [await sc2.locator('.hc-pl').count(), await sc2.locator('.hc-pallini').textContent()]);
  ok('elenco: prima i rossi, poi i gialli, poi i verdi', await p1.locator('.hc-sito').evaluateAll(ls => { const l = ls.map(x => x.classList.contains('hc-sito-errore') ? 0 : x.classList.contains('hc-sito-attenzione') ? 1 : 2); return l.join('') === [...l].sort().join(''); }));
  ok('elenco: colori coerenti con le voci in ogni scheda', (await coerenza(p1)).length === 0, await coerenza(p1));

  // Il dettaglio del sito con tutti i motivi del rapporto
  await vai(p1, `/hubble/sito/${ids[0]}/`);
  const tp = await testo(p1, '#problemi');
  ok('dettaglio: in cima la striscia dei sei semafori, poi l\'elenco completo nei dettagli', await p1.locator('#problemi').count() === 1 && await p1.locator('#hc-striscia .hc-sem').count() === 6 && await p1.evaluate(() => !!(document.querySelector('#hc-striscia').compareDocumentPosition(document.querySelector('#hc-dettagli #problemi')) & 4))); // 3.4.0
  const attese = [
    ['Aggiornamenti: non riuscito con il motivo', /L'aggiornamento alla 2\.44\.0 non è riuscito il \d\d\/\d\d\/\d{4} alle \d\d:\d\d \(spazio sul server finito\)/],
    ['Aggiornamenti automatici spenti', /aggiornamenti automatici della notte sono spenti/],
    ['Sicurezza: file del CMS diversi con i nomi', /5 file del CMS sono diversi da quelli ufficiali \(4 cambiati, 1 mancanti\): includes\/functions\.php, sito\/viste\.php, admin\/index\.php e altri 2/],
    ['Sicurezza: amministratori senza secondo fattore', /2 amministratori entrano nel pannello solo con la password/],
    ['Sicurezza: accessi sbagliati e indirizzi bloccati', /45 accessi sbagliati al pannello nelle ultime 24 ore, 3 indirizzi bloccati adesso/],
    ['Sicurezza: cartella install', /cartella install/],
    ['Sicurezza: amministratore nuovo', /1 amministratore nuovo negli ultimi 7 giorni/],
    ['Motori di ricerca: nascosto (noindex)', /nascosto ai motori di ricerca \(noindex\)/],
    ['Motori di ricerca: robots.txt', /robots\.txt chiede ai motori/],
    ['Motori di ricerca: sitemap', /sitemap.*non risponde/],
  ];
  for (const [n, re] of attese) ok('dettaglio: ' + n, re.test(tp), tp.slice(0, 200));
  ok('dettaglio: ogni voce ha segno, etichetta della categoria, gravità e "Cosa fare"', await p1.locator('#problemi .hc-pb').evaluateAll(ls => ls.length >= 10 && ls.every(l => l.querySelector('.hc-segno') && l.querySelector('.sr-solo') && l.querySelector('.hc-cat') && /Da sistemare|Da migliorare/.test(l.querySelector('.hc-grav').textContent) && /Cosa fare/.test(l.textContent))));
  ok('dettaglio: con più di 3 file, "Tutti i 5 file" si apre con l\'elenco', await p1.locator('#problemi details.hc-pb-file summary', { hasText: 'Tutti i 5 file' }).count() === 1 && await p1.locator('#problemi details.hc-pb-file code').count() === 5);
  ok('dettaglio: prima le voci da sistemare, poi quelle da migliorare', await p1.locator('#problemi .hc-pb').evaluateAll(ls => { const l = ls.map(x => x.classList.contains('hc-pb-errore') ? 0 : 1); return l.join('') === [...l].sort().join(''); }));
  ok('dettaglio: colori coerenti con le voci', (await coerenza(p1)).length === 0, await coerenza(p1));

  // Online, certificato, rapporto: dal database, sul sito pulito
  cli('esegui', `UPDATE {p}hc_siti SET online = 0, online_codice = 503, online_motivo = '', giu_dal = DATE_SUB(NOW(), INTERVAL 25 MINUTE), cert_scade = DATE_ADD(NOW(), INTERVAL 150 HOUR), ultimo_rapporto = DATE_SUB(NOW(), INTERVAL 75 HOUR) WHERE sito_id = '${ids[1]}'`);
  await vai(p1, `/hubble/sito/${ids[1]}/`);
  const t2 = await testo(p1, '#problemi');
  ok('dettaglio: Online "Il sito non risponde da 25 minuti" con il codice', /Il sito non risponde da 2[56] minuti \(risponde con il codice 503\)/.test(t2), t2.slice(0, 300));
  ok('dettaglio: Certificato "scade fra 6 giorni" da sistemare', /Il certificato HTTPS scade fra 6 giorni/.test(t2) && await p1.locator('#problemi .hc-pb-errore', { hasText: 'scade fra 6 giorni' }).count() === 1);
  ok('dettaglio: Ultimo rapporto "Nessun rapporto dal sito da 3 giorni"', /Nessun rapporto dal sito da 3 giorni/.test(t2));
  ok('dettaglio: le tre voci hanno le categorie Online, Certificato, Ultimo rapporto', ['Online', 'Certificato', 'Ultimo rapporto'].every(c => t2.includes(c)));
  ok('dettaglio: colori coerenti (Online, Certificato, Ultimo rapporto rossi)', (await coerenza(p1)).length === 0 && await p1.locator('#hc-striscia .hc-sem-errore[data-c=online]').count() === 1 && await p1.locator('#hc-striscia .hc-sem-errore[data-c=certificato]').count() === 1, await coerenza(p1)); // 3.4.0: l'ultimo rapporto sta nel semaforo Online
  cli('esegui', `UPDATE {p}hc_siti SET online = 1, giu_dal = NULL, cert_scade = DATE_ADD(NOW(), INTERVAL 20 DAY), ultimo_rapporto = DATE_SUB(NOW(), INTERVAL 40 HOUR) WHERE sito_id = '${ids[1]}'`);
  await vai(p1, `/hubble/sito/${ids[1]}/`);
  const t3 = await testo(p1, '#problemi');
  ok('dettaglio: certificato fra 20 giorni e rapporto di 40 ore fa sono da migliorare (giallo)', /scade fra 1?9|scade fra 20/.test(t3) && /40 ore fa/.test(t3) && await p1.locator('#problemi .hc-pb-errore').count() === 0 && /hc-problemi-attenzione/.test(await p1.locator('#problemi').getAttribute('class')), t3.slice(0, 200));
  cli('esegui', `UPDATE {p}hc_siti SET cert_valido = 0, cert_scade = DATE_ADD(NOW(), INTERVAL 90 DAY), ultimo_rapporto = NOW() WHERE sito_id = '${ids[1]}'`);
  await vai(p1, `/hubble/sito/${ids[1]}/`);
  ok('dettaglio: certificato non valido è da sistemare', await p1.locator('#problemi .hc-pb-errore', { hasText: 'non è valido' }).count() === 1);
  cli('esegui', `UPDATE {p}hc_siti SET cert_valido = 1 WHERE sito_id = '${ids[1]}'`);
  await vai(p1, `/hubble/sito/${ids[1]}/`);
  ok('dettaglio: tutto a posto, "Tutto a posto" e nessuna voce', await p1.locator('.hc-tutto-ok').count() === 1 && await p1.locator('.hc-pb').count() === 0 && await p1.locator('.hc-sem-errore, .hc-sem-attenzione').count() === 0);

  // Al telefono
  const t390 = await pagina(br, err, 390, 800);
  await entra(t390, T1);
  ok('telefono: l\'elenco dei siti a 390 px non scorre di lato', (await vai(t390, '/hubble/siti/'), await largo(t390)) <= 0, await largo(t390));
  ok('telefono: il dettaglio con i motivi a 390 px non scorre di lato', (await vai(t390, `/hubble/sito/${ids[0]}/`), await largo(t390)) <= 0, await largo(t390));

  // Il cliente in sola lettura
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a, {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${ids[0]}'`);
  const pc = await pagina(br, err);
  await entra(pc, CL);
  await vai(pc, '/hubble/siti/');
  const scc = pc.locator('.hc-sito', { hasText: nomi[0] });
  ok('cliente: nell\'elenco il bordo rosso e i pallini rossi', /hc-sito-errore/.test(await scc.getAttribute('class').catch(() => '')) && await scc.locator('.hc-pl-errore').count() >= 1); // 3.4.0
  await vai(pc, `/hubble/sito/${ids[0]}/`);
  ok('cliente: nel dettaglio l\'elenco completo con "Cosa fare" e la nota che le sistema il tecnico', await pc.locator('#problemi .hc-pb').count() >= 10 && /le sistema il tecnico/.test(await testo(pc, '#problemi')));
  ok('cliente: nessun pulsante di comando', await pc.locator('form input[name=azione]').count() === 0);

  // === 3. La versione in ogni pagina dell'area personale
  const pagT = ['/hubble/', '/hubble/siti/', '/hubble/account/', '/hubble/marchio/', '/hubble/piu-siti/', '/hubble/cos-e/', `/hubble/sito/${ids[0]}/`, `/hubble/sito/${ids[0]}/rapporto/`];
  const pagC = ['/hubble/', '/hubble/siti/', '/hubble/account/', `/hubble/sito/${ids[0]}/`, `/hubble/sito/${ids[0]}/rapporto/`];
  for (const [chi, pp, pagine] of [['tecnico', p1, pagT], ['cliente', pc, pagC]]) {
    for (const w of [1280, 390]) {
      await pp.setViewportSize({ width: w, height: 800 });
      const male = [];
      for (const u of pagine) {
        await vai(pp, u);
        const v = pp.locator('#hc-versione');
        const bb = await v.boundingBox().catch(() => null);
        if (!(await v.isVisible().catch(() => false)) || (await v.innerText()).trim() !== 'Hubble su plumeCMS ' + VERSIONE || !bb || bb.x < 0 || bb.x + bb.width > w) male.push(u);
      }
      ok(`versione "Hubble su plumeCMS ${VERSIONE}" in vista in ogni pagina del ${chi} a ${w} px`, male.length === 0, male);
    }
    await pp.setViewportSize({ width: 1280, height: 900 });
  }
  const an2 = await pagina(br, err);
  await vai(an2, '/hubble/siti/');
  ok('la versione non compare a chi non è entrato', await an2.locator('#hc-versione').count() === 0);

  // === 4. Chiedi più siti
  await vai(p1, '/hubble/siti/');
  ok('al limite: "Hai raggiunto i 3 siti gratuiti" e il pulsante "Chiedi più siti"', /Hai raggiunto i 3 siti gratuiti/.test(await testo(p1, '.hc-aggiungi')) && await p1.locator('.hc-aggiungi a[href$="/hubble/piu-siti/"]', { hasText: 'Chiedi più siti' }).count() === 1);
  ok('nella barra del tecnico la voce "Più siti"', await p1.locator('.hc-barra a[href$="/hubble/piu-siti/"]').count() === 1);
  ok('il cliente non ha la voce "Più siti"', (await vai(pc, '/hubble/'), await pc.locator('.hc-barra a[href$="/hubble/piu-siti/"]').count()) === 0);
  await vai(p1, '/hubble/piu-siti/');
  ok('il modulo: quanti, tipo di lavoro (4 scelte), messaggio, telefono; nome ed email dall\'account', await p1.locator('#hc-quanti[type=number][min="4"][max="500"]').count() === 1 && await p1.locator('input[name=tipo]').count() === 4 && await p1.locator('#hc-messaggio[maxlength="1000"]').count() === 1 && await p1.locator('#hc-telefono').count() === 1 && (await testo(p1, '#hc-piu')).includes(T1));
  const h1t = await ht(p1);
  const prove = [
    ['numero sotto 4', { quanti: '3', tipo: 'agenzia' }, /da 4 a 500/],
    ['numero sopra 500', { quanti: '501', tipo: 'agenzia' }, /da 4 a 500/],
    ['numero non numero', { quanti: '1e3', tipo: 'agenzia' }, /da 4 a 500/],
    ['tipo inventato', { quanti: '10', tipo: 'pirata' }, /Scegli per che tipo di lavoro/],
    ['messaggio oltre 1000 caratteri', { quanti: '10', tipo: 'agenzia', messaggio: 'a'.repeat(1001) }, /troppo lungo/],
    ['telefono con lettere', { quanti: '10', tipo: 'agenzia', telefono: 'chiamami' }, /telefono/i],
  ];
  for (const [n, campi, re] of prove) {
    const r = await postaForm(p1, '/hubble/piu-siti/', { _ht: h1t, ...campi });
    ok('validazione: ' + n, r.status === 200 && re.test(r.body), r.status);
  }
  ok('validazioni: nessuna richiesta salvata', cli('uno', `SELECT COUNT(*) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`) == 0);
  const daMail = posta(POSTA).length;
  await vai(p1, '/hubble/piu-siti/');
  await p1.fill('#hc-quanti', '10');
  await p1.check('input[name=tipo][value=agenzia]');
  await p1.fill('#hc-messaggio', 'Seguo dieci siti di ristoranti.\nVorrei cominciare a gennaio.');
  await p1.fill('#hc-telefono', '+39 333 1234567');
  await invia(p1, '#hc-piu button[type=submit]');
  ok('richiesta mandata: messaggio di conferma', p1.url().includes('m=richiesta') && /Richiesta mandata/.test(await testo(p1, '[role=status]')), p1.url());
  ok('richiesta salvata: aperta, 10 siti, agenzia, messaggio con l\'a capo, telefono', String(cli('uno', `SELECT CONCAT(r.stato, '|', r.quanti, '|', r.tipo, '|', r.telefono, '|', LOCATE(CHAR(10), r.messaggio) > 0) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`)) === 'aperta|10|agenzia|+39 333 1234567|1');
  const mA = await aspettaEmail(POSTA, AVVISI, daMail, x => /chiede 10 siti/.test(x.oggetto));
  ok('email all\'indirizzo degli avvisi della console con quanti, tipo, telefono e messaggio', !!mA && /Marco Tecnico/.test(mA.html) && /Agenzia/.test(mA.html) && /\+39 333 1234567/.test(mA.html) && /dieci siti di ristoranti/.test(mA.html), mA && mA.oggetto);
  ok('email all\'amministratore con Reply-To del tecnico', !!mA && mA.rispondi.includes(T1), mA && mA.rispondi);
  const mT = await aspettaEmail(POSTA, T1, daMail, x => /Abbiamo ricevuto la tua richiesta/.test(x.oggetto));
  ok('email di conferma al tecnico', !!mT);
  await vai(p1, '/hubble/piu-siti/');
  ok('una richiesta aperta: la pagina dice "La tua richiesta di 10 siti è arrivata il ..."', /La tua richiesta di 10 siti è arrivata il \d\d\/\d\d\/\d{4}/.test(await testo(p1, '.hc-art')) && await p1.locator('#hc-piu').count() === 0);
  const r2 = await postaForm(p1, '/hubble/piu-siti/', { _ht: await ht(p1), quanti: '20', tipo: 'freelance' });
  ok('una seconda richiesta mandata a mano è rifiutata (409) con la data della prima', r2.status === 409 && /è arrivata il/.test(r2.body), r2.status);
  ok('sempre una sola richiesta aperta', cli('uno', `SELECT COUNT(*) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`) == 1);
  await vai(p1, '/hubble/siti/');
  ok('nella pagina dei siti: "La tua richiesta di più siti è arrivata il ..." al posto del pulsante', /richiesta di più siti è arrivata il/.test(await testo(p1, '.hc-aggiungi')) && await p1.locator('.hc-aggiungi a', { hasText: 'Chiedi più siti' }).count() === 0);
  const rc = await postaForm(pc, '/hubble/piu-siti/', { _ht: await ht(pc), quanti: '10', tipo: 'agenzia' });
  ok('il cliente che manda la richiesta riceve 403', rc.status === 403, rc.status);
  ok('il cliente non apre il modulo (403)', await vai(pc, '/hubble/piu-siti/') === 403);
  ok('il quarto sito non si aggiunge prima che il limite salga (403)', (await postaForm(p1, '/hubble/aggiungi/', { _ht: await ht(p1) })).status === 403);

  // Il pannello: riquadro delle richieste e siti consentiti
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  const rig = adm.locator('#hc-tab-richieste tr', { hasText: T1 });
  const tr = (await rig.innerText().catch(() => '')).replace(/\s+/g, ' ');
  ok('pannello: il riquadro "Richieste di più siti" con data, tecnico, quanti, tipo, messaggio, stato', /\d\d\/\d\d\/\d{4}/.test(tr) && /Marco Tecnico/.test(tr) && /\b10\b/.test(tr) && /Agenzia/.test(tr) && /dieci siti di ristoranti/.test(tr) && /Aperta/.test(tr), tr);
  ok('pannello: ogni tecnico ha il campo "Siti consentiti" (3 di partenza), il cliente no', await adm.locator('#hc-account tr', { hasText: T1 }).locator('input[name=limite]').inputValue() === '3' && await adm.locator('#hc-account tr', { hasText: CL }).locator('input[name=limite]').count() === 0);
  await adm.evaluate(t => [...document.querySelectorAll('#hc-account tr')].find(r => r.textContent.includes(t)).querySelector('input[name=limite]').removeAttribute('min'), T1);
  await adm.locator('#hc-account tr', { hasText: T1 }).locator('input[name=limite]').fill('0');
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('#hc-account tr', { hasText: T1 }).locator('form.hc-limite button').click()]);
  ok('pannello: siti consentiti 0 rifiutati con un messaggio', /da 1 a 500/.test(await adm.locator('.flash').first().innerText().catch(() => '')) && cli('uno', `SELECT limite_siti FROM {p}hc_account WHERE email = '${T1}'`) == 3);
  const daM2 = posta(POSTA).length;
  await adm.locator('#hc-account tr', { hasText: T1 }).locator('input[name=limite]').fill('5');
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('#hc-account tr', { hasText: T1 }).locator('form.hc-limite button').click()]);
  ok('pannello: alzare a 5 dice "fino a 5 siti" e "accolta"', /fino a 5 siti/.test(await adm.locator('.flash').first().innerText()) && /accolta/.test(await adm.locator('.flash').first().innerText()));
  ok('la richiesta passa ad Accolta con 5 siti', String(cli('uno', `SELECT CONCAT(r.stato, '|', r.limite_dato) FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T1}'`)) === 'accolta|5');
  ok('pannello: nel riquadro la richiesta è Accolta (5 siti)', /Accolta \(5 siti\)/.test(await adm.locator('#hc-tab-richieste tr', { hasText: T1 }).innerText()));
  const mL = await aspettaEmail(POSTA, T1, daM2, x => /Ora puoi collegare fino a 5 siti/.test(x.oggetto));
  ok('email al tecnico "Ora puoi collegare fino a 5 siti"', !!mL);
  await vai(p1, '/hubble/siti/');
  ok('la pagina dei siti dice "3 su 5 consentiti" e ha di nuovo "Aggiungi un sito"', /3 su 5 consentiti/.test(await testo(p1, '.hc-aggiungi')) && await p1.locator('form[action$="/hubble/aggiungi/"]').count() === 1);
  const c4 = await nuovoCodice(p1);
  const r4 = finto(4, 'registra', c4, INDIRIZZI[3], 'Quarta Bottega');
  ok('il quarto sito si collega davvero fino alla registrazione via api', r4.codice === 200 && cli('uno', `SELECT COUNT(*) FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email = '${T1}'`) == 4, r4);
  await vai(p1, '/hubble/siti/');
  ok('nell\'elenco 4 siti, "4 su 5 consentiti"', await p1.locator('.hc-sito').count() === 4 && /4 su 5 consentiti/.test(await testo(p1, '.hc-aggiungi')));
  cli('esegui', `UPDATE {p}hc_account SET limite_siti = 4 WHERE email = '${T1}'`);
  await vai(p1, '/hubble/siti/');
  ok('con il limite a 4: "Hai raggiunto i 4 siti consentiti al tuo account"', /Hai raggiunto i 4 siti consentiti al tuo account/.test(await testo(p1, '.hc-aggiungi')));

  // Chiudi senza alzare
  const p2 = await pagina(br, err);
  await entra(p2, T2);
  await vai(p2, '/hubble/piu-siti/');
  await p2.fill('#hc-quanti', '8'); await p2.check('input[name=tipo][value=freelance]');
  await invia(p2, '#hc-piu button[type=submit]');
  ok('il secondo tecnico manda una richiesta senza messaggio né telefono', p2.url().includes('m=richiesta'));
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('#hc-tab-richieste tr', { hasText: T2 }).locator('button', { hasText: 'Chiudi senza alzare' }).click()]);
  ok('pannello: "Chiudi senza alzare" chiude la richiesta', String(cli('uno', `SELECT r.stato FROM {p}hc_richieste r JOIN {p}hc_account a ON a.id = r.account_id WHERE a.email = '${T2}'`)) === 'chiusa' && /Chiusa senza alzare/.test(await adm.locator('#hc-tab-richieste tr', { hasText: T2 }).innerText()));
  ok('chiusa senza alzare: il limite resta 3', cli('uno', `SELECT limite_siti FROM {p}hc_account WHERE email = '${T2}'`) == 3);
  await vai(p2, '/hubble/piu-siti/');
  ok('chiusa la richiesta, il tecnico può mandarne una nuova', await p2.locator('#hc-piu').count() === 1);
  ok('pannello a 390 px: niente scorrimento di lato della pagina', await (async () => { await adm.setViewportSize({ width: 390, height: 800 }); await adm.reload({ waitUntil: 'networkidle' }); const l = await largo(adm); await adm.setViewportSize({ width: 1280, height: 900 }); return l <= 0; })());

  await br.close();
  s.fine(err);
})().catch(e => { console.error(e); process.exit(2); });
