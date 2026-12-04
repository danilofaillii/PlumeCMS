// Gruppo 81 degli attacchi (tools/sicurezza-prova.js): plumeCMS 2.65.0, versione D del piano SEO ("AEO misurata").
//  - Chi sei sul web (seo.php salva_entita): senza gettone, dal redattore; profili con javascript:, data:, http://, virgolette e HTML
//    rifiutati, Partita IVA con codice rifiutata; nome legale con HTML e </script> che esce come testo e non chiude il JSON-LD.
//  - Testo semplice (?formato=md): bozza, noindex e indirizzi inventati danno 404; formato[] a elenco non rompe niente; HTML nei
//    contenuti esce come testo (text/markdown con nosniff); llms-full.txt senza bozze e noindex.
//  - Le AI e il tuo sito: User-Agent e provenienze lunghi, con caratteri di controllo, emoji, HTML, javascript:; l'indirizzo con HTML
//    esce come testo nel pannello; pannello, Spegni e Svuota dal redattore e senza gettone.
//  - Gruppi di argomenti: accendi e spegni senza gettone, dal redattore, con guide inventate o con HTML; titoli con HTML nel riquadro.
//  - Salute dei link: "Correggi tutti" senza gettone e dal redattore; un redirect verso javascript: non si scrive nel testo; i link
//    esterni verso indirizzi interni non si aprono (senza CMS_LINK_PROVA); testi dei link con HTML escono come testo.
//  - Widget Video, Risposta e In breve nell'editor: indirizzi e copertine javascript:, date inventate, </script> nei testi.
// Usa prove/seo265-cli.php.
const path = require('path');
const fs = require('fs');
const http = require('http');
const { execFileSync } = require('child_process');

module.exports = async function ({ browser, BASE, ADMIN, DIR, ok, red, admin, tokenDi, post }) {
  const cli = (...a) => { try { const o = execFileSync('php', [path.join(__dirname, 'seo265-cli.php'), DIR, ...a.map(String)], { encoding: 'utf8', timeout: 120000 }); return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 200) }; } };
  const F = { 'Content-Type': 'application/x-www-form-urlencoded' };
  const form = o => new URLSearchParams(o).toString();
  const U = new URL(BASE); const CART = U.pathname.replace(/\/$/, '');
  const visita = (p, h = {}) => new Promise(ris => {
    const r = http.request({ host: U.hostname, port: U.port || 80, path: p.startsWith('/') ? CART + p : p, method: 'GET', headers: Object.assign({ Accept: 'text/html', 'User-Agent': 'Mozilla/5.0 attacchi-265' }, h) }, res => {
      const b = []; res.on('data', d => b.push(d)); res.on('end', () => ris({ codice: res.statusCode, h: res.headers, testo: Buffer.concat(b).toString('utf8') }));
    });
    r.on('error', e => ris({ codice: 0, h: {}, testo: String(e.message) })); r.end();
  });
  const jsonld = t => [...t.matchAll(/<script type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/g)].map(m => m[1]);
  const pericolo = t => /<script>alert\(81\)|<img src=x/i.test(t.replace(/<script type="application\/ld\+json"[^>]*>[\s\S]*?<\/script>/g, ''));
  const jsonValido = t => jsonld(t).every(x => { try { JSON.parse(x); return true; } catch (e) { return false; } });
  const HTML = '<script>alert(81)</script><img src=x onerror=alert(81)>';
  const conProva = (() => { try { return /CMS_LINK_PROVA/.test(fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8')); } catch (e) { return false; } })();
  cli('pulisci');

  // Il redattore: quello della batteria se è ancora dentro, altrimenti uno nostro.
  let rp = null, rctx = null;
  if (red && red.p) { try { await red.p.goto(ADMIN + '/index.php', { waitUntil: 'networkidle' }); if (!red.p.url().includes('login.php')) rp = red.p; } catch (e) {} }
  if (!rp) {
    const tu = await tokenDi(admin.p, ADMIN + '/utenti.php');
    await post(admin.p, ADMIN + '/utenti.php', form({ _csrf: tu, username: 'sic_red_265', email: 'sic_red_265@esempio.it', display_name: 'Redattore 265', role: 'editor', password: 'Red-Prova-265-Sicura', password2: 'Red-Prova-265-Sicura' }), F);
    rctx = await browser.newContext(); const q = await rctx.newPage();
    await q.goto(ADMIN + '/login.php'); await q.fill('#username', 'sic_red_265'); await q.fill('#password', 'Red-Prova-265-Sicura');
    await Promise.all([q.waitForNavigation().catch(() => {}), q.click('button[type=submit]')]);
    if (!q.url().includes('login.php')) rp = q;
  }
  ok('81: un redattore dentro per le prove dal redattore', !!rp);

  // ---------- Chi sei sul web ----------
  const e1 = await post(admin.p, ADMIN + '/seo.php', form({ azione: 'salva_entita', 'entita[nome_legale]': 'Senza gettone srl' }), F);
  ok('81: Chi sei sul web senza gettone: non salva', [400, 403].includes(e1.status) && cli('cfg', 'org').nome_legale === '', e1.status);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    await post(rp, ADMIN + '/seo.php', form({ _csrf: tr, azione: 'salva_entita', 'entita[nome_legale]': 'Redattore srl' }), F);
    ok('81: Chi sei sul web dal redattore: non salva', cli('cfg', 'org').nome_legale === '');
  }
  let t = await tokenDi(admin.p, ADMIN + '/seo.php?scheda=schema');
  await post(admin.p, ADMIN + '/seo.php', form({ _csrf: t, azione: 'salva_entita', 'entita[nome_legale]': 'Nome</script>' + HTML, 'entita[piva]': "IT0123'; DROP TABLE x;--",
    'entita[p_linkedin]': 'javascript:alert(81)//linkedin.com', 'entita[p_facebook]': 'data:text/html,<script>alert(81)</script>', 'entita[p_instagram]': 'http://www.instagram.com/prova',
    'entita[p_youtube]': 'https://www.youtube.com/"><script>alert(81)</script>', 'entita[p_google]': 'https://evil.example/google.com', 'entita[p_ordine]': 'https://ordine.example/" onmouseover="x' }), F);
  const org = cli('cfg', 'org');
  ok('81: profili con javascript:, data:, http://, virgolette, HTML o host sbagliato: rifiutati', ['p_linkedin', 'p_facebook', 'p_instagram', 'p_youtube', 'p_google', 'p_ordine'].every(k => (org[k] || '') === ''), org);
  ok('81: Partita IVA con codice SQL: rifiutata', (org.piva || '') === '', org.piva);
  let r = await visita('/');
  ok('81: nome legale con HTML e </script>: esce come testo, il JSON-LD resta valido', !pericolo(r.testo) && jsonValido(r.testo) && jsonld(r.testo).some(x => x.includes('legalName')), r.codice);
  await admin.p.goto(ADMIN + '/seo.php?scheda=schema');
  ok('81: e nel pannello non diventa codice', await admin.p.locator('img[src=x]').count() === 0);

  // ---------- testo semplice e llms-full ----------
  cli('pagina-classica', 's265-att-md', 'Titolo ' + HTML, '<p>Testo ' + HTML + '</p>');
  cli('pagina-classica', 's265-att-no', 'Nascosta', '<p>segreto-noindex-81</p>', 'noindex');
  r = await visita('/s265-att-md/?formato=md');
  ok('81: testo semplice: text/markdown con nosniff (l\'HTML non si esegue)', r.codice === 200 && /text\/markdown/.test(r.h['content-type'] || '') && r.h['x-content-type-options'] === 'nosniff', [r.codice, r.h['content-type']]);
  ok('81: testo semplice: il < del testo esce come &lt; (niente tag script nel Markdown)', !/<script/i.test(r.testo) && /&lt;script/.test(r.testo), r.testo.slice(0, 200));
  ok('81: noindex con ?formato=md: 404', (await visita('/s265-att-no/?formato=md')).codice === 404);
  ok('81: indirizzi inventati con ?formato=md: 404', (await visita('/s265-niente-81/?formato=md')).codice === 404 && (await visita('/%3Cscript%3E/?formato=md')).codice === 404);
  r = await visita('/s265-att-md/?formato[]=md');
  ok('81: formato[] a elenco: la pagina normale, nessun errore', r.codice === 200 && /<html/i.test(r.testo), r.codice);
  r = await visita('/llms-full.txt');
  ok('81: llms-full.txt senza le pagine noindex', !/segreto-noindex-81/.test(r.testo));

  // ---------- Le AI e il tuo sito ----------
  await visita('/s265-att-md/?' + 'a'.repeat(3000), { 'User-Agent': 'GPTBot/' + 'x'.repeat(900) });
  await visita('/s265-att-md/', { 'User-Agent': 'Mozilla/5.0 GPTBot\t', 'Referer': 'javascript:alert(81)' });
  await visita('/s265-att-md/', { 'User-Agent': 'Mozilla/5.0 Firefox', 'Referer': 'https://chatgpt.com.evil.example/' });
  await visita('/%3Cimg%20src=x%3E/', { 'User-Agent': 'Mozilla/5.0 (compatible; ClaudeBot/1.0)' });
  cli('ai-registra', 'Mozilla/5.0 (compatible; PerplexityBot/1.0)', '', '/pagina-\u{1F600}-' + 'z'.repeat(400));
  const ai = cli('ai');
  ok('81: User-Agent lunghi o con caratteri strani: nessun errore, righe pulite', Array.isArray(ai) && ai.every(x => x.pagina.length <= 250 && !/[\u0000-\u001f]/.test(x.pagina)), ai);
  ok('81: provenienza finta (chatgpt.com.evil.example) e javascript: non contano come assistente', !ai.some(x => x.tipo === 'visita'), ai);
  ok('81: emoji nell\'indirizzo: salvata senza caratteri a 4 byte', ai.every(x => !/[\u{10000}-\u{10FFFF}]/u.test(x.pagina)));
  await admin.p.goto(ADMIN + '/seo-ai.php');
  ok('81: l\'indirizzo con HTML esce come testo nel pannello', await admin.p.locator('img[src=x]').count() === 0 && /ClaudeBot/.test(await admin.p.content()));
  const s1 = await post(admin.p, ADMIN + '/seo-ai.php', form({ azione: 'svuota' }), F);
  ok('81: Svuota il registro senza gettone: rifiutato, le righe restano', [400, 403].includes(s1.status) && cli('ai').length > 0, s1.status);
  if (rp) {
    await rp.goto(ADMIN + '/seo-ai.php');
    ok('81: Le AI e il tuo sito dal redattore: non si apre', !/Chi legge il sito/.test(await rp.content()));
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    await post(rp, ADMIN + '/seo-ai.php', form({ _csrf: tr, azione: 'svuota' }), F);
    await post(rp, ADMIN + '/seo-ai.php', form({ _csrf: tr, azione: 'registro', spento: '1' }), F);
    ok('81: Svuota e Spegni dal redattore: niente', cli('ai').length > 0 && (cli('impostazione', 'seo_ai_spento').valore || '') !== '1');
  }

  // ---------- gruppi di argomenti ----------
  cli('articolo', 's265-att-guida', 'Guida ' + HTML, '<p>La guida.</p>', 'pillar');
  cli('articolo', 's265-att-app', 'Approfondimento ' + HTML, '<p>Un approfondimento.</p>', 'cluster', 's265-att-guida');
  const g1 = await post(admin.p, ADMIN + '/seo-argomenti.php', form({ azione: 'accendi', guida: 's265-att-guida' }), F);
  ok('81: accendi il gruppo senza gettone: niente', [400, 403].includes(g1.status) && !(cli('impostazione', 'argomenti_riquadro').valore || '').includes('s265'), g1.status);
  if (rp) {
    const tr = await tokenDi(rp, ADMIN + '/index.php');
    await post(rp, ADMIN + '/seo-argomenti.php', form({ _csrf: tr, azione: 'accendi', guida: 's265-att-guida' }), F);
    ok('81: accendi il gruppo dal redattore: niente', !(cli('impostazione', 'argomenti_riquadro').valore || '').includes('s265'));
  }
  t = await tokenDi(admin.p, ADMIN + '/seo-argomenti.php');
  ok('81: la pagina dei gruppi con titoli HTML: escono come testo', await admin.p.locator('img[src=x]').count() === 0);
  await post(admin.p, ADMIN + '/seo-argomenti.php', form({ _csrf: t, azione: 'accendi', guida: '<script>x</script>' }), F);
  await post(admin.p, ADMIN + '/seo-argomenti.php', form({ _csrf: t, azione: 'accendi', guida: 'non-esiste-81' }), F);
  ok('81: guide inventate o con HTML: non salvate', !/script|non-esiste/.test(cli('impostazione', 'argomenti_riquadro').valore || ''));
  await post(admin.p, ADMIN + '/seo-argomenti.php', form({ _csrf: t, azione: 'accendi', guida: 's265-att-guida' }), F);
  r = await visita('/s265-att-app/');
  ok('81: riquadro del gruppo con titoli HTML: escono come testo', /gruppo-argomenti/.test(r.testo) && !pericolo(r.testo));

  // ---------- salute dei link ----------
  cli('redirect', '/s265-att-js/', 'javascript:alert(81)');
  const lnk = cli('articolo', 's265-att-link', 'Link per gli attacchi', '<p><a href="/s265-att-js/">qui</a> <a href="/s265-att-x/">' + HTML.replace(/</g, '&lt;') + '</a> <a href="http://169.254.169.254/latest/meta-data/">metadati</a></p>');
  const c1 = await post(admin.p, ADMIN + '/seo-link.php', form({ azione: 'correggi' }), F);
  ok('81: Correggi tutti senza gettone: rifiutato', [400, 403].includes(c1.status), c1.status);
  if (rp) {
    await rp.goto(ADMIN + '/seo-link.php');
    ok('81: Salute dei link dal redattore: non si apre', !/Link in entrata/.test(await rp.content()));
  }
  t = await tokenDi(admin.p, ADMIN + '/seo-link.php');
  ok('81: testi dei link con HTML: escono come testo nel pannello', await admin.p.locator('img[src=x]').count() === 0);
  await post(admin.p, ADMIN + '/seo-link.php', form({ _csrf: t, azione: 'correggi' }), F);
  ok('81: un redirect verso javascript: non si scrive nel testo', !/javascript:/i.test(cli('campo', 'articles', lnk.id, 'content').valore || ''));
  if (!conProva) {
    t = await tokenDi(admin.p, ADMIN + '/seo-link.php');
    await post(admin.p, ADMIN + '/seo-link.php', form({ _csrf: t, azione: 'esterni' }), F);
    const es = JSON.parse(cli('impostazione', 'seo_link_esterni').valore || '{}');
    const v = (es.voci || {})['http://169.254.169.254/latest/meta-data/'] || {};
    ok('81: un link esterno verso un indirizzo interno non si apre', (v.codice || 0) === 0 && /interno/.test(v.errore || ''), v);
  } else console.log('--  81: link verso indirizzi interni: saltato (il sito ha CMS_LINK_PROVA)');

  // ---------- widget Video, Risposta, In breve ----------
  cli('seo', 'aeo', JSON.stringify({ in_breve_editor: 1 }));
  cli('pagina', 's265-att-pag', 'Pagina degli attacchi', 'In breve ' + HTML, JSON.stringify([
    ['risposta', { domanda: 'Domanda ' + HTML, risposta: 'Risposta </script>' + HTML, approfondimento: HTML }],
    ['video', { url: 'javascript:alert(81)//youtube.com/watch?v=dQw4w9WgXcQ', titolo: 'V', video_google: true }],
    ['video', { url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', titolo: 'Video </script>' + HTML, copertina: 'javascript:alert(81)', video_google: true, data_video: '2026-13-45', durata: '99:99:99', descrizione_video: '</script>' + HTML }]]));
  r = await visita('/s265-att-pag/');
  ok('81: Risposta, Video e In breve con HTML e </script>: escono come testo, JSON-LD valido', r.codice === 200 && !pericolo(r.testo) && jsonValido(r.testo), r.codice);
  const vids = jsonld(r.testo).join('\n');
  ok('81: video con copertina javascript:, data e durata inventate: niente javascript, niente data e durata', !/javascript:/i.test(vids) && !/2026-13-45/.test(vids) && !/"duration"/.test(vids));
  ok('81: un indirizzo video javascript: non diventa un lettore', (vids.match(/"VideoObject"/g) || []).length <= 1);
  const ib = await post(admin.p, ADMIN + '/seo.php', form({ azione: 'salva_schema', 'aeo[in_breve_editor]': '0' }), F);
  ok('81: In breve nell\'editor senza gettone: non cambia', [400, 403].includes(ib.status) && cli('cfg', 'aeo').in_breve_editor === 1, ib.status);

  // pulizia
  cli('pulisci');
  try { execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1';require $argv[1].'/includes/config.php';db()->prepare("DELETE FROM ".tbl('users')." WHERE username IN ('sic_red_265')")->execute();`, DIR]); } catch (e) {}
  if (rctx) await rctx.close();
};
