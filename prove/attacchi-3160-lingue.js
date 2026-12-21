// Gruppo 119 degli attacchi (3.16.0): il sito in più lingue (includes/lingue.php, admin/lingue.php).
//  - indirizzi: prefissi scritti in modi strani (/EN/, //en/, /en%2F, /en/../, /en/%00/), lingue spente (/fr/), sigle inventate,
//    slug con caratteri pericolosi; mai un errore 500, mai la pagina in un'altra lingua, mai il testo dell'indirizzo ripetuto senza escape;
//  - Impostazioni > Lingue: senza gettone, dal redattore, lingue inventate, più di 8 lingue, parole fisse con codice, a 4 byte,
//    con caratteri di controllo, per una lingua spenta, indici inventati;
//  - la scheda: "traduci" verso una lingua spenta, inventata, la stessa lingua, due volte; lingua del contenuto inventata;
//  - i menu: lingua e "traduce il menu" inventati, il redattore che prova a cambiarli;
//  - la ricerca nella lingua in più con codice nella parola cercata.
// Il gruppo accende inglese e tedesco e alla fine rimette le impostazioni delle lingue com'erano (le traduzioni che crea le cancella).
// uso: dentro tools/sicurezza-prova.js (CMS_DIR)
const cp = require('child_process');
const path = require('path');

module.exports = async function gruppo({ browser, BASE, ADMIN, DIR, ok, admin, red, tokenDi, post }) {
  const B = BASE.replace(/\/$/, '');
  ADMIN = ADMIN || B + '/admin';
  const P = new URL(B).pathname.replace(/\/$/, '');
  console.log('--  119. (3.16.0) Il sito in più lingue');
  const php = codice => cp.execFileSync('php', ['-r', 'chdir(' + JSON.stringify(DIR) + '); require "includes/config.php"; require_once "includes/db.php"; require_once "includes/functions.php"; ' + codice], { encoding: 'utf8' }).trim();
  const q = sql => JSON.parse(php(`echo json_encode(db()->query(${JSON.stringify(sql)})->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);`));
  const imp = k => php(`echo (string)get_setting(${JSON.stringify(k)}, '');`);
  const cli = (...a) => cp.execFileSync('php', [path.join(__dirname, 'lingue-cli.php'), DIR, ...a], { encoding: 'utf8' }).trim();
  const H = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const prendi = async u => { const r = await fetch(B + u, { redirect: 'manual' }); return { st: r.status, h: await r.text() }; };

  const primaLingue = imp('lingue'), primaParole = imp('lingue_parole');
  let creati = [];
  try {
    cli('accendi', 'en,de');
    const tP = php("echo trim(tbl('pages'), '`');"), tM = php("echo trim(tbl('menu'), '`');");
    const pag = q(`SELECT p.id, p.slug FROM ${tP} p WHERE status = 'published' AND cestino IS NULL AND lingua = '' AND slug <> 'home' AND NOT EXISTS (SELECT 1 FROM ${tP} t WHERE t.lingua_gruppo = p.id OR (p.lingua_gruppo > 0 AND t.lingua_gruppo = p.lingua_gruppo AND t.id <> p.id)) ORDER BY id LIMIT 1`)[0];
    ok('119 una pagina pubblicata da tradurre (base del gruppo)', !!pag);
    if (!pag) return;
    cli('traduci', 'pagine', pag.slug, 'en', 'G119 page', 'g119-page', 'pubblica');
    const en = q(`SELECT id FROM ${tP} WHERE slug = 'g119-page' AND lingua = 'en'`)[0];
    if (en) creati.push(+en.id);
    ok('119 traduzione di prova pubblicata (base)', !!en && (await prendi('/en/g119-page/')).st === 200);

    // --- indirizzi strani
    const strani = ['/EN/g119-page/', '//en/g119-page/', '/en%2Fg119-page/', '/en/../' + pag.slug + '/', '/en/%00/', '/en/%2e%2e/', '/fr/g119-page/', '/fr/',
      '/zz/', '/en/<script>alert(1)</script>/', '/en/g119-page/%3Cscript%3E/', '/en/' + 'a'.repeat(3000) + '/', '/en//g119-page/', '/en/page/2/', '/en/blog/page/999999999999/',
      '/en/category/%27%22%3E/', '/en/feed/?x=<b>', '/de/g119-page/', '/en/' + pag.slug + '/'];
    const esiti = {};
    for (const u of strani) { const r = await prendi(u); esiti[u.slice(0, 60)] = r.st; if (r.st >= 500 || /<script>alert\(1\)/.test(r.h)) esiti['MALE ' + u.slice(0, 60)] = r.st; }
    ok('119 indirizzi strani: mai 500, mai codice ripetuto', !Object.keys(esiti).some(k => k.startsWith('MALE')), esiti);
    ok('119 lingua spenta e sigla inventata: 404 (/fr/, /zz/, /fr/g119-page/)', esiti['/fr/'] === 404 && esiti['/zz/'] === 404 && esiti['/fr/g119-page/'] === 404, esiti);
    ok('119 la pagina inglese non esce in tedesco né con lo slug italiano sotto /en/', esiti['/de/g119-page/'] === 404 && esiti[('/en/' + pag.slug + '/').slice(0, 60)] === 404, esiti);
    ok('119 /EN/ maiuscolo non apre la versione inglese (niente doppioni)', esiti['/EN/g119-page/'] !== 200, esiti);

    // --- ricerca con codice
    const cerca = await prendi('/en/?s=' + encodeURIComponent('"><script>alert(1)</script>'));
    ok('119 ricerca nella lingua in più: la parola cercata con codice esce come testo', cerca.st < 500 && !/<script>alert\(1\)/.test(cerca.h));

    // --- Impostazioni > Lingue
    const t = await tokenDi(admin.p, ADMIN + '/lingue.php');
    const cfg0 = imp('lingue');
    let r = await post(admin.p, ADMIN + '/lingue.php', form({ _csrf: 'sbagliato', azione: 'salva', principale: 'it', 'extra[]': 'fr' }), H);
    ok('119 salvare le lingue senza il gettone giusto: niente cambia', imp('lingue') === cfg0, r.status);
    if (red && red.p) {
      const tr = await tokenDi(red.p, ADMIN + '/index.php');
      r = await post(red.p, ADMIN + '/lingue.php', form({ _csrf: tr, azione: 'salva', principale: 'it', 'extra[]': 'fr' }), H);
      ok('119 il redattore non apre e non salva Impostazioni > Lingue', imp('lingue') === cfg0 && r.status !== 200, r.status);
      r = await post(red.p, ADMIN + '/lingue.php', form({ _csrf: tr, azione: 'parole', lingua: 'en', 'parola[0]': 'G119 red' }), H);
      ok('119 il redattore non cambia le parole fisse', !/G119 red/.test(imp('lingue_parole')), r.status);
      r = await post(red.p, ADMIN + '/menu.php', form({ _csrf: tr, id: '1', lingua: 'en', lingua_di: '0', nome: 'G119', voci: '[]' }), H);
      ok('119 il redattore non cambia la lingua di un menu', !q(`SELECT id FROM ${tM} WHERE nome = 'G119'`).length, r.status);
    }
    const p = new URLSearchParams({ _csrf: t, azione: 'salva', principale: 'xx' });
    for (const c of ['en', 'de', 'zz', '../it', 'en"><b>', 'fr', 'es', 'pt', 'nl', 'pl', 'sv', 'da', 'ro', 'el']) { p.append('extra[]', c); p.append('ordine[' + c + ']', '-5'); }
    r = await post(admin.p, ADMIN + '/lingue.php', p.toString(), H);
    const cfg1 = JSON.parse(imp('lingue') || '{}');
    ok('119 lingue inventate scartate, principale inventata ignorata, al massimo 8 lingue in più', cfg1.principale === 'it' && Array.isArray(cfg1.extra) && cfg1.extra.length <= 8 && cfg1.extra.every(x => /^[a-z]{2}$/.test(x)) && !cfg1.extra.includes('zz'), cfg1);
    // rimette en e de
    cli('accendi', 'en,de');

    // --- parole fisse
    const chiavi = JSON.parse(php("require_once 'includes/lingue.php'; echo json_encode(lingue_parole_chiavi(), JSON_UNESCAPED_UNICODE);"));
    const iSalta = chiavi.indexOf('Vai al contenuto'), iBlog = chiavi.indexOf('Blog');
    const t2 = await tokenDi(admin.p, ADMIN + '/lingue.php?parole=en#parole');
    const corpo = { _csrf: t2, azione: 'parole', lingua: 'en' };
    corpo['parola[' + iSalta + ']'] = '<script>alert(119)</script>Skip';
    corpo['parola[' + iBlog + ']'] = 'Bl\u0001og \u{1F600}"\'<';
    corpo['parola[99999]'] = 'G119 indice inventato';
    corpo['parola[-1]'] = 'G119 negativo';
    r = await post(admin.p, ADMIN + '/lingue.php', form(corpo), H);
    const parole = JSON.parse(imp('lingue_parole') || '{}');
    const en0 = (parole.en || {});
    ok('119 parole fisse: indici inventati scartati', !JSON.stringify(parole).includes('G119'), parole);
    ok('119 parole fisse: niente caratteri di controllo né a 4 byte', !/[\u0000-\u001f]/.test(en0['Blog'] || '') && !/[\uD800-\uDFFF]/.test(en0['Blog'] || ''), en0['Blog']);
    const pg = await prendi('/en/g119-page/');
    ok('119 parole fisse con codice: sul sito escono come testo', pg.st === 200 && !/<script>alert\(119\)/.test(pg.h) && /&lt;script&gt;alert\(119\)/.test(pg.h), pg.h.slice(0, 300));
    r = await post(admin.p, ADMIN + '/lingue.php', form({ _csrf: t2, azione: 'parole', lingua: 'fr', 'parola[0]': 'G119 fr' }), H);
    ok('119 parole fisse per una lingua spenta: rifiutate', !/G119 fr/.test(imp('lingue_parole')));
    r = await post(admin.p, ADMIN + '/lingue.php', form({ _csrf: t2, azione: 'parole', lingua: '__proto__', 'parola[0]': 'G119 proto' }), H);
    ok('119 parole fisse per una lingua inventata: rifiutate', !/G119 proto/.test(imp('lingue_parole')));

    // --- la scheda: traduci
    const conta = () => +q(`SELECT COUNT(*) AS n FROM ${tP}`)[0].n;
    const n0 = conta();
    const t3 = await tokenDi(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=${pag.id}`);
    for (const az of ['traduci:fr', 'traduci:zz', 'traduci:it', 'traduci:en', 'traduci:EN', 'traduci:en<', 'traduci:../'])
      await post(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=${pag.id}`, form({ _csrf: t3, azione: az }), H);
    ok('119 traduci verso una lingua spenta, inventata, la stessa o già fatta: nessuna copia', conta() === n0, conta() - n0);
    await post(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=${pag.id}`, form({ _csrf: 'sbagliato', azione: 'traduci:de' }), H);
    ok('119 traduci senza gettone: nessuna copia', conta() === n0);
    await post(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=999999999`, form({ _csrf: t3, azione: 'traduci:de' }), H);
    ok('119 traduci un contenuto che non c\'è: nessuna copia', conta() === n0);
    if (en) {
      await post(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=${en.id}`, form({ _csrf: t3, azione: 'lingua', lingua_contenuto: 'zz' }), H);
      await post(admin.p, ADMIN + `/contenuto.php?tipo=pagine&id=${en.id}`, form({ _csrf: t3, azione: 'lingua', lingua_contenuto: "en' OR '1'='1" }), H);
      ok('119 lingua del contenuto inventata: resta inglese', q(`SELECT lingua FROM ${tP} WHERE id = ${+en.id}`)[0].lingua === 'en');
    }
    if (red && red.p) {
      const tr = await tokenDi(red.p, ADMIN + `/contenuto.php?tipo=pagine&id=${pag.id}`);
      await post(red.p, ADMIN + `/contenuto.php?tipo=pagine&id=${pag.id}`, form({ _csrf: tr, azione: 'traduci:zz' }), H);
      ok('119 il redattore: traduci verso una lingua inventata, nessuna copia', conta() === n0);
    }

    // --- menu: lingua e menu tradotto inventati
    const men = q(`SELECT id FROM ${tM} ORDER BY id LIMIT 1`)[0];
    if (men) {
      php(`require_once 'includes/lingue.php'; lingue_menu_imposta(${+men.id}, 'zz', 999999);`);
      const m1 = q(`SELECT lingua, lingua_di FROM ${tM} WHERE id = ${+men.id}`)[0];
      ok('119 menu: lingua inventata e menu tradotto che non c\'è scartati', m1.lingua === '' && +m1.lingua_di === 0, m1);
      php(`require_once 'includes/lingue.php'; lingue_menu_imposta(${+men.id}, 'en', ${+men.id});`);
      const m2 = q(`SELECT lingua, lingua_di FROM ${tM} WHERE id = ${+men.id}`)[0];
      ok('119 menu: un menu non traduce sé stesso', +m2.lingua_di === 0, m2);
      php(`require_once 'includes/lingue.php'; lingue_menu_imposta(${+men.id}, '', 0);`);
    }

    // --- sitemap e hreflang: mai le bozze
    cli('traduci', 'pagine', pag.slug, 'de', 'G119 Seite', 'g119-seite');
    const de = q(`SELECT id FROM ${tP} WHERE slug = 'g119-seite'`)[0]; if (de) creati.push(+de.id);
    const sm = await prendi('/sitemap.xml'), it = await prendi('/' + pag.slug + '/');
    ok('119 una traduzione in bozza non esce in sitemap né negli hreflang', !/g119-seite/.test(sm.h) && !/g119-seite/.test(it.h) && /hreflang="en"/.test(it.h));
  } catch (e) {
    ok('119 il gruppo arriva in fondo', false, e.message);
  } finally {
    for (const id of creati) php(`db()->prepare('DELETE FROM ' . tbl('pages') . ' WHERE id = ?')->execute([${+id}]);`);
    php(`save_setting('lingue', ${JSON.stringify(primaLingue)}); save_setting('lingue_parole', ${JSON.stringify(primaParole)}); if (is_file('includes/pagine-pronte.php')) { require_once 'includes/pagine-pronte.php'; if (function_exists('pp_svuota')) pp_svuota('gruppo 119'); }`);
    ok('119 impostazioni delle lingue rimesse com\'erano', imp('lingue') === primaLingue);
  }
};
