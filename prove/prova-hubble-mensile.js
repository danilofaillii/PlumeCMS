// La console Hubble 2.44.0 (addon hubble): la home del sito apre la console (con l'interruttore del pannello), l'amministratore
// azzera il secondo fattore di chi ha perso telefono e codici (link monouso per email), "Il tuo marchio" del tecnico (nome, email di
// risposta, logo) e il rapporto del mese per il cliente (dallo storico, stampabile, mandato a mano e in automatico il giorno 1).
//
// uso: node prove/prova-hubble-mensile.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>
// Prima: la console installata e preparata come per prova-hubble-console.js (addon acceso, CMS_HUBBLE_LOCALE e CMS_HUBBLE_HTTP nel config,
// server di posta finto acceso e configurato). Non accende siti finti: i siti si registrano da riga di comando (hubble-sito-finto.php) e lo
// storico del mese scorso lo semina hubble-console-cli.php semina-mese. Lascia dati di prova (account @hubble-mensile.it).
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), os = require('os'), cp = require('child_process');
const { conta, pagina, entraPannello, postaFinta, posta, aspettaEmail, linkDa, largo } = require('./addon-a-comune');
const pnConferme = require('./conferme-pannello');

const [B, DIR, UTENTE, PASSWORD, PORTA_SMTP, POSTA] = process.argv.slice(2);
if (!POSTA) { console.error('uso: node prove/prova-hubble-mensile.js <base> <cartella CMS> <utente> <password> <porta smtp> <cartella posta>'); process.exit(2); }
const s = conta(); const ok = s.ok;
const err = [];
const CLI = path.join(__dirname, 'hubble-console-cli.php');
const FINTO = path.join(__dirname, 'hubble-sito-finto.php');
const cli = (...a) => { try { return JSON.parse(cp.execFileSync('php', [CLI, DIR, ...a.map(String)], { encoding: 'utf8' }).trim().split('\n').pop()); } catch (e) { return { errore_cli: String(e.message).slice(0, 300) }; } };
const LAVORO = fs.mkdtempSync(path.join(os.tmpdir(), 'hubble-mensile-'));
const finto = (n, ...a) => { try { return JSON.parse(cp.execFileSync('php', [FINTO, path.join(LAVORO, 's' + n), ...a.map(String)], { encoding: 'utf8', timeout: 30000 }).trim().split('\n').pop()); } catch (e) { return { codice: -1, risposta: String(e.message).slice(0, 300) }; } };
const PW = 'Console-Hubble-Mensile-2026';
const T1 = 'tecnico1@hubble-mensile.it', T2 = 'tecnico2@hubble-mensile.it', CL = 'cliente1@hubble-mensile.it', ALTRO = 'titolare@hubble-mensile.it', EXTRA = 'amministrazione@hubble-mensile.it';
const sleep = ms => new Promise(r => setTimeout(r, ms));
const MESI = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const oggi = new Date();
const scorso = new Date(oggi.getFullYear(), oggi.getMonth() - 1, 1);
const MESE = `${scorso.getFullYear()}-${String(scorso.getMonth() + 1).padStart(2, '0')}`;
const NOME_MESE = MESI[scorso.getMonth() + 1] + ' ' + scorso.getFullYear();
const GIORNI = new Date(scorso.getFullYear(), scorso.getMonth() + 1, 0).getDate();
// Il giorno 1 del mese in corso alle 8 (per il giro automatico) e il giorno 10.
const PRIMO = Math.floor(new Date(oggi.getFullYear(), oggi.getMonth(), 1, 8, 0, 0).getTime() / 1000);
const DIECI = Math.floor(new Date(oggi.getFullYear(), oggi.getMonth(), 10, 8, 0, 0).getTime() / 1000);

// Le immagini di prova, fatte con GD.
const img = (nome, codice) => { const f = path.join(LAVORO, nome); cp.execFileSync('php', ['-r', codice.replace(/@F@/g, JSON.stringify(f))]); return f; };
const LOGO = img('logo.png', '$i = imagecreatetruecolor(400, 120); imagefill($i, 0, 0, imagecolorallocate($i, 20, 40, 160)); imagestring($i, 5, 20, 50, "STUDIO PROVA", imagecolorallocate($i, 255, 255, 255)); imagepng($i, @F@);');
const LARGO = img('largo.jpg', '$i = imagecreatetruecolor(1600, 400); imagefill($i, 0, 0, imagecolorallocate($i, 200, 30, 30)); imagejpeg($i, @F@, 80);');
const PNG_PHP = img('dentro.png', '$i = imagecreatetruecolor(50, 50); imagepng($i, @F@); file_put_contents(@F@, "<?php echo 1; ?>", FILE_APPEND);');
const FALSO = path.join(LAVORO, 'finto.png'); fs.writeFileSync(FALSO, '<?php system($_GET["c"]); ?>');
const SVG = path.join(LAVORO, 'logo.svg'); fs.writeFileSync(SVG, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
const GIF = img('logo.gif', '$i = imagecreatetruecolor(40, 40); imagegif($i, @F@);');
const GROSSO = img('grosso.png', '$i = imagecreatetruecolor(2000, 2000); for ($y = 0; $y < 2000; $y += 2) for ($x = 0; $x < 2000; $x += 2) imagesetpixel($i, $x, $y, mt_rand(0, 0xffffff)); imagepng($i, @F@, 0);');

/** Il codice a sei cifre per l'account, mai uno già usato. */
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
  if (p.url().includes('/hubble/attiva-2fa/')) {
    await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-attiva button[type=submit]');
    const avanti = p.locator('a:has-text("Ho salvato i codici")');
    if (await avanti.count()) await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), avanti.click()]);
  } else if (p.url().includes('/hubble/codice/')) {
    await p.fill('#hc-codice', await codice(email)); await invia(p, '#hc-form-codice button[type=submit]');
  }
}
const ht = p => p.locator('input[name=_ht]').first().inputValue().catch(() => '');
async function postaForm(p, u, campi) {
  return p.evaluate(async ({ u, campi }) => {
    const r = await fetch(u, { method: 'POST', body: new URLSearchParams(campi), credentials: 'include', redirect: 'manual' });
    return { status: r.status, body: await r.text() };
  }, { u: B + u, campi });
}
async function nuovoCodice(p) {
  await vai(p, '/hubble/siti/');
  await invia(p, 'form[action$="/hubble/aggiungi/"] button[type=submit]');
  return (await p.locator('#hc-nuovo').innerText().catch(() => '')).trim();
}
/** Carica un file nel modulo del marchio e ritorna [messaggio verde, messaggio rosso]. */
async function caricaLogo(p, file) {
  await vai(p, '/hubble/marchio/');
  await p.setInputFiles('#hc-logo', file);
  await invia(p, '#hc-marchio button[type=submit]');
  return [await p.locator('[role=status]').innerText().catch(() => ''), await p.locator('[role=alert]').innerText().catch(() => '')];
}
const logoAccount = email => String(cli('uno', `SELECT marchio_logo FROM {p}hc_account WHERE email = '${email}'`));
function fileLogo(email) {
  const id = cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${email}'`), l = logoAccount(email);
  const up = path.join(DIR, 'uploads');
  const dir = (fs.readdirSync(up).find(d => /^hubble-marchi-[a-f0-9]{16}$/.test(d)) || '');
  return dir && l ? path.join(up, dir, id + '-' + l.slice(0, 16) + '.bin') : '';
}

(async () => {
  cli('accendi');
  const cfg = fs.readFileSync(path.join(DIR, 'includes', 'config.local.php'), 'utf8');
  const loc = ((cfg.match(/CMS_HUBBLE_LOCALE',\s*'([^']+)'/) || [])[1] || '').split(',')[0].trim();
  if (!loc || !/CMS_HUBBLE_HTTP/.test(cfg)) { console.error('Il config della console vuole CMS_HUBBLE_LOCALE e CMS_HUBBLE_HTTP (vedi prove/LEGGIMI.md).'); process.exit(2); }
  const SITO = 'http://' + loc;
  cli('esegui', "DELETE s FROM {p}hc_siti s JOIN {p}hc_account a ON a.id = s.tecnico_id WHERE a.email LIKE '%@hubble-mensile.it'");
  cli('esegui', "DELETE x FROM {p}hc_accessi x JOIN {p}hc_account a ON a.id = x.account_id WHERE a.email LIKE '%@hubble-mensile.it'");
  cli('esegui', "DELETE FROM {p}hc_account WHERE email LIKE '%@hubble-mensile.it'");
  cli('esegui', "DELETE FROM {p}sicurezza_tentativi WHERE chiave LIKE 'hubble-%' OR chiave LIKE 'limite:hubble-%'");
  cli('esegui', "DELETE FROM {p}settings WHERE setting_key = 'hc_home_console'");
  cli('crea', T1, 'tecnico', PW); cli('crea', T2, 'tecnico', PW); cli('crea', CL, 'cliente', PW);
  cli('esegui', `UPDATE {p}hc_account SET nome = 'Tecnico Uno' WHERE email = '${T1}'`);
  const br = await chromium.launch();
  const adm = await pagina(br, err);
  await entraPannello(adm, B, UTENTE, PASSWORD);
  await postaFinta(adm, B, PORTA_SMTP);
  pnConferme.on(adm, d => d.accept());

  // === 0. La tabella e le colonne nuove (anche su una console 2.43.0 già accesa)
  const col = String(cli('uno', "SELECT GROUP_CONCAT(column_name ORDER BY column_name) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name IN (CONCAT('{p}', 'hc_account'), CONCAT('{p}', 'hc_siti')) AND column_name IN ('marchio_nome','marchio_email','marchio_logo','mensile_auto','mensile_email','mensile_ultimo')"));
  ok('schema: le sei colonne nuove ci sono (marchio_* e mensile_*)', col.split(',').length === 6, col);
  ok('schema: la tabella hc_online_giorni c\'è', cli('uno', "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = CONCAT('{p}', 'hc_online_giorni')") == 1);

  // === 1. La home apre la console
  const anon = await pagina(br, err);
  const r0 = await anon.context().request.get(B + '/', { maxRedirects: 0 });
  ok('la home risponde 302 verso /hubble/', r0.status() === 302 && r0.headers()['location'] === B + '/hubble/', [r0.status(), r0.headers()['location']]);
  ok('il rimando dalla home non si tiene in memoria (no-store)', /no-store/.test(r0.headers()['cache-control'] || ''), r0.headers()['cache-control']);
  await vai(anon, '/');
  ok('nel browser la home porta alla presentazione della console', anon.url() === B + '/hubble/' && await anon.locator('a:has-text("Crea un account gratuito")').count() >= 1, anon.url());
  const rq = await anon.context().request.get(B + '/?s=prova', { maxRedirects: 0 });
  ok('la home con una ricerca (?s=) non va alla console', rq.status() === 200, rq.status());
  const rp = await adm.goto(B + '/?preview=1', { waitUntil: 'networkidle' });
  ok('l\'anteprima da amministratore della home non va alla console', rp.status() === 200 && !adm.url().includes('/hubble/'), adm.url());
  await adm.goto(B + '/admin/', { waitUntil: 'networkidle' });
  ok('il pannello si apre come prima', adm.url().includes('/admin/') && await adm.locator('.admin-main, main').count() >= 1);
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  ok('pannello: interruttore "La home del sito apre la console", acceso di partenza', await adm.locator('#hc-home input[name=acceso]').isChecked());
  await adm.uncheck('#hc-home input[name=acceso]');
  await invia(adm, '#hc-home button[type=submit]');
  ok('pannello: spento, messaggio in parole', /resta la home del sito/.test(await adm.locator('.flash').first().innerText().catch(() => '')));
  const r1 = await anon.context().request.get(B + '/', { maxRedirects: 0 });
  ok('interruttore spento: la home resta la home (200)', r1.status() === 200, r1.status());
  await adm.check('#hc-home input[name=acceso]');
  await invia(adm, '#hc-home button[type=submit]');
  ok('interruttore riacceso: di nuovo 302 verso la console', (await anon.context().request.get(B + '/', { maxRedirects: 0 })).status() === 302);
  const rcsrf = await adm.context().request.post(B + '/admin/addon-pagina.php?a=hubble&p=console', { form: { azione: 'home' }, maxRedirects: 0 });
  ok('pannello: cambiare l\'interruttore senza il token è rifiutato e resta acceso', rcsrf.status() !== 302 && (await anon.context().request.get(B + '/', { maxRedirects: 0 })).status() === 302, rcsrf.status());

  // === 2. Azzerare il secondo fattore
  const p1 = await pagina(br, err);
  await entra(p1, T1);
  ok('il tecnico entra con password e codice', p1.url().endsWith('/hubble/'));
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  ok('pannello: "Azzera il secondo fattore" per gli account con il secondo fattore', await adm.locator('tr', { hasText: T1 }).locator('button:has-text("Azzera il secondo fattore")').count() === 1);
  let da = posta(POSTA).length;
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('tr', { hasText: T1 }).locator('button:has-text("Azzera il secondo fattore")').click()]);
  ok('pannello: messaggio "Link mandato", nulla azzerato subito', /Link mandato/.test(await adm.locator('.flash').first().innerText().catch(() => '')) && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${T1}'`) == 1);
  const mAz = await aspettaEmail(POSTA, T1, da, x => /Azzerare il secondo fattore/.test(x.oggetto));
  const linkAz = linkDa(mAz, '/hubble/azzera-2fa/');
  ok('arriva all\'account l\'email con il link "Confermo: azzera il mio secondo fattore"', !!linkAz && /Confermo: azzera il mio secondo fattore/.test(mAz.html), mAz && mAz.oggetto);
  ok('il token è salvato come impronta, non in chiaro', !!linkAz && cli('uno', `SELECT COUNT(*) FROM {p}hc_token WHERE scopo = 'azzera2fa' AND token = SHA2('${(linkAz.match(/t=([a-f0-9]{64})/) || [])[1]}', 256)`) == 1 && cli('uno', `SELECT COUNT(*) FROM {p}hc_token WHERE token = '${(linkAz.match(/t=([a-f0-9]{64})/) || [])[1]}'`) == 0);
  ok('il token vale 24 ore', Math.abs(parseInt(cli('uno', "SELECT TIMESTAMPDIFF(MINUTE, NOW(), scade) FROM {p}hc_token WHERE scopo = 'azzera2fa' ORDER BY creato DESC LIMIT 1"), 10) - 1440) <= 2);
  ok('il registro di sicurezza segna la richiesta', cli('uno', "SELECT COUNT(*) FROM {p}sicurezza_log WHERE dettagli LIKE 'hubble: chiesto di azzerare%'") >= 1);
  const px = await pagina(br, err);
  const sbagliato = await vai(px, '/hubble/azzera-2fa/?t=' + 'ab'.repeat(32));
  ok('token sbagliato: 410 "non vale più", senza dire di chi è', sbagliato === 410 && /non vale più/.test(await px.locator('h1').innerText()) && !(await px.locator('article').innerText()).includes('@'));
  await px.goto(linkAz, { waitUntil: 'networkidle' });
  ok('il link apre la conferma senza azzerare (un GET non cambia niente)', await px.locator('#hc-azzera button').count() === 1 && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${T1}'`) == 1);
  ok('la pagina di conferma non mostra l\'email dell\'account', !(await px.locator('article').innerText()).includes(T1));
  da = posta(POSTA).length;
  await invia(px, '#hc-azzera button[type=submit]');
  ok('conferma: "Secondo fattore azzerato"', /Secondo fattore azzerato/.test(await px.locator('h1').innerText()));
  ok('database: secondo fattore, chiave e codici di recupero cancellati', cli('uno', `SELECT CONCAT(totp_attivo, '|', totp_segreto, '|', IFNULL(recupero, 'nullo')) FROM {p}hc_account WHERE email = '${T1}'`) === '0||nullo');
  ok('tutte le sessioni dell\'account chiuse', cli('uno', `SELECT COUNT(*) FROM {p}hc_sessioni s JOIN {p}hc_account a ON a.id = s.account_id WHERE a.email = '${T1}'`) == 0);
  ok('il tecnico è uscito anche dal suo browser', (await vai(p1, '/hubble/'), await p1.locator('a:has-text("Crea un account gratuito")').count() >= 1));
  ok('arriva l\'email "è stato azzerato"', !!(await aspettaEmail(POSTA, T1, da, x => /stato azzerato/.test(x.oggetto))));
  ok('il registro di sicurezza segna l\'azzeramento', cli('uno', "SELECT COUNT(*) FROM {p}sicurezza_log WHERE dettagli LIKE 'hubble: azzerato il secondo fattore%'") >= 1);
  await px.goto(linkAz, { waitUntil: 'networkidle' });
  ok('lo stesso link una seconda volta: non vale più', /non vale più/.test(await px.locator('h1').innerText()));
  await vai(p1, '/hubble/accedi/'); await p1.fill('#hc-email', T1); await p1.fill('#hc-password', PW); await invia(p1, '#hc-accedi button[type=submit]');
  ok('al prossimo accesso la console chiede di attivare di nuovo il secondo fattore', p1.url().includes('/hubble/attiva-2fa/') && await p1.locator('.hc-qr svg').count() === 1);
  await p1.fill('#hc-codice', await codice(T1)); await invia(p1, '#hc-attiva button[type=submit]');
  const rec = await p1.locator('#hc-recupero code').allInnerTexts();
  ok('attivato di nuovo: otto codici di recupero nuovi', rec.length === 8);
  await Promise.all([p1.waitForNavigation({ waitUntil: 'networkidle' }), p1.click('a:has-text("Ho salvato i codici")')]);
  // Un link scaduto non vale.
  await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
  da = posta(POSTA).length;
  await Promise.all([adm.waitForNavigation({ waitUntil: 'networkidle' }), adm.locator('tr', { hasText: T1 }).locator('button:has-text("Azzera il secondo fattore")').click()]);
  const linkAz2 = linkDa(await aspettaEmail(POSTA, T1, da, x => /Azzerare/.test(x.oggetto)), '/hubble/azzera-2fa/');
  cli('esegui', "UPDATE {p}hc_token SET scade = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE scopo = 'azzera2fa'");
  await px.goto(linkAz2, { waitUntil: 'networkidle' });
  ok('un link scaduto: non vale più, e il secondo fattore resta', /non vale più/.test(await px.locator('h1').innerText()) && cli('uno', `SELECT totp_attivo FROM {p}hc_account WHERE email = '${T1}'`) == 1);
  cli('esegui', "DELETE FROM {p}hc_token WHERE scopo = 'azzera2fa'");

  // === 3. Il tuo marchio
  await vai(p1, '/hubble/siti/');
  ok('barra della console: "Il tuo marchio" per il tecnico', await p1.locator('.hc-barra a:has-text("Il tuo marchio")').count() === 1);
  await vai(p1, '/hubble/marchio/');
  await p1.fill('#hc-marchio_nome', 'Studio Prova Mensile'); await p1.fill('#hc-marchio_email', 'risposte@hubble-mensile.it');
  await p1.setInputFiles('#hc-logo', LOGO);
  await invia(p1, '#hc-marchio button[type=submit]');
  ok('marchio salvato con nome, email e logo', /Marchio salvato/.test(await p1.locator('[role=status]').innerText().catch(() => '')) && /^[a-f0-9]{16}\.png$/.test(logoAccount(T1)), logoAccount(T1));
  const fl = fileLogo(T1);
  ok('il logo sta nella cartella chiusa uploads/hubble-marchi-*/ come .bin, con il .htaccess che nega tutto', !!fl && fs.existsSync(fl) && /Require all denied/.test(fs.readFileSync(path.join(path.dirname(fl), '.htaccess'), 'utf8')), fl);
  const srcLogo = await p1.locator('.hc-logo-ora img').getAttribute('src').catch(() => '');
  const rl = await p1.context().request.get(new URL(srcLogo, B + '/').href);
  ok('il tecnico vede il suo logo: 200 image/png con nosniff', rl.status() === 200 && rl.headers()['content-type'] === 'image/png' && rl.headers()['x-content-type-options'] === 'nosniff', [rl.status(), rl.headers()['content-type']]);
  const rla = await anon.context().request.get(new URL(srcLogo, B + '/').href);
  ok('senza accesso il logo non si vede (404)', rla.status() === 404, rla.status());
  let [, e1] = await caricaLogo(p1, LARGO);
  ok('un JPG largo 1600 pixel si accetta e si rimpicciolisce a 800', e1 === '' && /\.jpg$/.test(logoAccount(T1)) && (() => { const b = fs.readFileSync(fileLogo(T1)); return b.length > 0; })(), e1);
  const dim = cp.execFileSync('php', ['-r', `$i = getimagesize(${JSON.stringify(fileLogo(T1))}); echo $i[0];`], { encoding: 'utf8' });
  ok('il logo salvato è largo 800 pixel', dim.trim() === '800', dim);
  for (const [f, nome, re] of [[PNG_PHP, 'PNG con del PHP in coda', /codice/], [FALSO, 'file PHP chiamato .png', /PNG, JPG o WebP/], [SVG, 'SVG', /PNG, JPG o WebP/], [GIF, 'GIF', /PNG, JPG o WebP/], [GROSSO, 'file oltre 1 MB', /1 MB/]]) {
    const prima = logoAccount(T1);
    const [, e] = await caricaLogo(p1, f);
    ok('logo rifiutato: ' + nome + ' (con il motivo) e il logo di prima resta', re.test(e) && logoAccount(T1) === prima, e);
  }
  await caricaLogo(p1, LOGO);
  ok('nessun file con del PHP nella cartella dei loghi', fs.readdirSync(path.dirname(fileLogo(T1))).every(f => !/<\?php/.test(fs.readFileSync(path.join(path.dirname(fileLogo(T1)), f), 'latin1'))));
  ok('nella cartella dei loghi un solo file del tecnico (i vecchi si cancellano)', fs.readdirSync(path.dirname(fileLogo(T1))).filter(f => f.startsWith(cli('uno', `SELECT id FROM {p}hc_account WHERE email = '${T1}'`) + '-')).length === 1);
  await vai(p1, '/hubble/marchio/'); await p1.fill('#hc-marchio_email', 'non-una-email'); await p1.evaluate(() => document.querySelector('#hc-marchio_email').type = 'text');
  await invia(p1, '#hc-marchio button[type=submit]');
  ok('marchio: un\'email di risposta sbagliata è rifiutata con un messaggio', /email di risposta/.test(await p1.locator('[role=alert]').innerText().catch(() => '')));

  // === 4. Il rapporto del mese
  const reg = finto(1, 'registra', await nuovoCodice(p1), SITO, 'Bottega Mensile');
  const SID = reg.risposta && reg.risposta.sito_id;
  ok('il sito del tecnico si registra', reg.codice === 200 && /^[a-f0-9]{32}$/.test(SID || ''), reg);
  const sem = cli('semina-mese', SID, MESE);
  ok('lo storico del mese scorso è seminato', sem.ok === true && sem.giorni === GIORNI, sem);
  await vai(p1, '/hubble/sito/' + SID + '/');
  ok('dettaglio del sito: "Rapporto del mese"', await p1.locator('a:has-text("Rapporto del mese")').count() === 1);
  await invia(p1, 'a:has-text("Rapporto del mese")');
  ok('di partenza il mese scorso (' + NOME_MESE + ')', await p1.locator('#hc-mese').inputValue() === MESE && /Rapporto di /.test(await p1.locator('.hc-rap-titolo').innerText()) && (await p1.locator('.hc-rap-titolo').innerText()).includes(NOME_MESE));
  ok('si sceglie fra quattro mesi (lo storico dura 90 giorni)', await p1.locator('#hc-mese option').count() === 4);
  const rt = await p1.locator('#hc-rapporto').innerText();
  const disp = (100 * (288 * GIORNI - 12) / (288 * GIORNI)).toFixed(2).replace(/0+$/, '').replace(/\.$/, '').replace('.', ',') + '%';
  ok('in cima il logo e il nome dello studio', await p1.locator('#hc-rapporto img.hc-rap-logo').count() === 1 && rt.includes('Studio Prova Mensile'));
  ok('in fondo "Rapporto preparato con Hubble"', /Rapporto preparato con Hubble/.test(rt));
  ok('disponibilità del mese ' + disp + ' e circa 60 minuti giù', rt.includes(disp) && /60 minuti/.test(rt), rt.slice(0, 400));
  ok('aggiornamenti: da 2.42.0 a 2.43.0, uno fatto e uno non riuscito', /da 2\.42\.0 a 2\.43\.0/.test(rt) && /aggiornato da 2\.42\.0 a 2\.43\.0/.test(rt) && /non riuscito/.test(rt));
  ok('sicurezza: ' + (4 * GIORNI) + ' accessi sbagliati, 2 bloccati, 1 su 3 senza secondo fattore, il file cambiato', rt.includes(String(4 * GIORNI)) && /bloccati, al massimo in un giorno\s*2/.test(rt) && /1 su 3/.test(rt) && /cambiato: includes\/functions\.php/.test(rt));
  ok('visite del mese dal rapporto del giorno dopo (1.234) e pagine più viste', rt.includes('1.234') && rt.includes('/servizi/'));
  ok('motori di ricerca: 3 pagine senza descrizione, noindex no, sitemap a posto', /senza descrizione[^0-9]*3\b/.test(rt) && /a posto/.test(rt));
  ok('nessun dato di visitatori (nessun indirizzo IP o email nel rapporto, tranne quella del tecnico)', !/\b\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\b/.test(rt.replace(SITO, '').replace(/2\.4[23]\.0/g, '')) && (rt.match(/[\w.+-]+@[\w.-]+/g) || []).every(e => e === 'risposte@hubble-mensile.it'));
  await p1.selectOption('#hc-mese', Object.keys({ [`${oggi.getFullYear()}-${String(oggi.getMonth() + 1).padStart(2, '0')}`]: 1 })[0]);
  await invia(p1, '.hc-mese button[type=submit]');
  ok('il mese in corso si apre (dati del mese o il messaggio "non ha dati")', /Rapporto di /.test(await p1.locator('.hc-rap-titolo').innerText()));
  await vai(p1, '/hubble/sito/' + SID + '/rapporto/?mese=1999-01');
  ok('un mese fuori dallo storico torna al mese scorso', await p1.locator('#hc-mese').inputValue() === MESE);
  // Stampa
  await p1.evaluate(() => { window.__stampato = 0; window.print = () => { window.__stampato++; }; });
  await p1.click('[data-hc-stampa]');
  ok('"Stampa o salva in PDF" apre la stampa del browser', await p1.evaluate(() => window.__stampato) === 1);
  await p1.emulateMedia({ media: 'print' });
  const vis = await p1.evaluate(() => { const v = s => { const e = document.querySelector(s); return !!e && e.checkVisibility(); }; return { rap: v('#hc-rapporto'), barra: v('.hc-barra'), moduli: v('#hc-manda'), testa: v('body > header, header.top'), sfondo: getComputedStyle(document.body).backgroundColor }; });
  ok('in stampa: solo il rapporto, senza barra, moduli e testata del sito, su bianco', vis.rap && !vis.barra && !vis.moduli && !vis.testa && /255, 255, 255/.test(vis.sfondo), vis);
  const pdf = await p1.pdf({ format: 'A4' });
  ok('il PDF del rapporto si fa (Chromium, ' + Math.round(pdf.length / 1024) + ' KB)', pdf.length > 10000);
  await p1.emulateMedia({ media: 'screen' });
  // Manda al cliente: senza clienti serve l'indirizzo.
  await vai(p1, '/hubble/sito/' + SID + '/rapporto/');
  const vuoto = await postaForm(p1, '/hubble/sito/' + SID + '/rapporto/', { _ht: await ht(p1), azione: 'manda', mese: MESE, email: '' });
  ok('senza clienti e senza indirizzo: messaggio "scrivi l\'indirizzo"', /non ha ancora un cliente invitato/.test(vuoto.body));
  for (const [e, nome] of [[ALTRO + '\r\nBcc: spia@esempio.it', 'con a capo e Bcc'], ['x@y\nz', 'con a capo'], ['non-una-email', 'sbagliata']]) {
    const r = await postaForm(p1, '/hubble/sito/' + SID + '/rapporto/', { _ht: await ht(p1), azione: 'manda', mese: MESE, email: e });
    ok('email del cliente ' + nome + ': rifiutata', /Controlla l'indirizzo email/.test(r.body.replace(/&#0?39;|&apos;/g, "'")), r.status);
  }
  await sleep(500);
  ok('nessuna email partita verso spia@esempio.it', posta(POSTA).every(x => !x.dest.includes('spia@')));
  da = posta(POSTA).length;
  await p1.fill('#hc-email', ALTRO);
  await invia(p1, '#hc-manda button[type=submit]');
  ok('"Manda al cliente" con un indirizzo: messaggio', new RegExp('Rapporto di ' + NOME_MESE + ' mandato a ' + ALTRO.replace('.', '\\.')).test(await p1.locator('[role=status]').innerText().catch(() => '')));
  const mR = await aspettaEmail(POSTA, ALTRO, da, x => /Il rapporto di/.test(x.oggetto));
  ok('arriva l\'email del rapporto con oggetto, nome dello studio e "Rapporto preparato con Hubble"', !!mR && mR.oggetto.includes(NOME_MESE) && mR.oggetto.includes('Bottega Mensile') && mR.html.includes('Studio Prova Mensile') && /Rapporto preparato con Hubble/.test(mR.html), mR && mR.oggetto);
  ok('Reply-To: l\'email del marchio', !!mR && /risposte@hubble-mensile\.it/.test(mR.rispondi), mR && mR.rispondi);
  ok('nell\'email i numeri del mese (' + disp + ', 1.234 visite)', !!mR && mR.html.includes(disp) && mR.html.includes('1.234'));
  const logoEmail = ((mR && mR.html.replace(/&amp;/g, '&').match(/https?:\/\/[^"]*\/hubble\/logo\/\d+\/\?v=[a-f0-9]{16}&k=[a-f0-9]{32}/)) || [''])[0];
  ok('nell\'email il logo con l\'indirizzo firmato', !!logoEmail, logoEmail);
  const rle = await anon.context().request.get(logoEmail);
  ok('il logo dell\'email si apre senza accesso (firma giusta)', rle.status() === 200 && rle.headers()['content-type'] === 'image/png', rle.status());
  const rlf = await anon.context().request.get(logoEmail.replace(/k=([a-f0-9])/, (m, c) => 'k=' + (c === 'a' ? 'b' : 'a')));
  ok('con la firma cambiata il logo non si apre (404)', rlf.status() === 404, rlf.status());
  // Il cliente invitato in sola lettura.
  cli('esegui', `INSERT IGNORE INTO {p}hc_accessi (account_id, sito, creato) SELECT a.id, s.id, NOW() FROM {p}hc_account a, {p}hc_siti s WHERE a.email = '${CL}' AND s.sito_id = '${SID}'`);
  const pc = await pagina(br, err);
  await entra(pc, CL);
  await vai(pc, '/hubble/sito/' + SID + '/rapporto/');
  const rtc = await pc.locator('#hc-rapporto').innerText().catch(() => '');
  ok('il cliente vede il rapporto con il marchio del tecnico', rtc.includes('Studio Prova Mensile') && rtc.includes(disp) && await pc.locator('#hc-rapporto img.hc-rap-logo').count() === 1);
  ok('il cliente: niente "Manda al cliente" né "Invio automatico" (nessun modulo POST)', await pc.locator('article form[method=post]').count() === 0 && await pc.locator('#hc-manda, #hc-auto').count() === 0);
  ok('il cliente vede il logo del suo tecnico', (await pc.context().request.get(new URL(await pc.locator('#hc-rapporto img.hc-rap-logo').getAttribute('src'), B + '/').href)).status() === 200);
  ok('il cliente non ha "Il tuo marchio" (403)', await vai(pc, '/hubble/marchio/') === 403);
  await vai(pc, '/hubble/sito/' + SID + '/rapporto/');
  for (const az of ['manda', 'auto']) {
    const r = await postaForm(pc, '/hubble/sito/' + SID + '/rapporto/', { _ht: await ht(pc), azione: az, mese: MESE, email: 'amico@esempio.it', acceso: '1' });
    ok('il cliente: POST "' + az + '" sul rapporto rifiutato (403)', r.status === 403, r.status);
  }
  ok('dopo i POST del cliente l\'invio automatico resta spento', cli('uno', `SELECT mensile_auto FROM {p}hc_siti WHERE sito_id = '${SID}'`) == 0);
  // Ora il cliente c'è: "Manda al cliente" senza indirizzo va a lui.
  await vai(p1, '/hubble/sito/' + SID + '/rapporto/');
  ok('"Manda al cliente" mostra a chi va (il cliente invitato)', (await p1.locator('#hc-manda-t').locator('..').innerText()).includes(CL));
  da = posta(POSTA).length;
  await invia(p1, '#hc-manda button[type=submit]');
  ok('senza indirizzo il rapporto va al cliente invitato', !!(await aspettaEmail(POSTA, CL, da, x => /Il rapporto di/.test(x.oggetto))));
  // Invio automatico il giorno 1.
  da = posta(POSTA).length;
  ok('invio automatico spento: il giorno 1 non parte niente', (cli('mensile', PRIMO), await sleep(600), posta(POSTA).slice(da).filter(x => /Il rapporto di/.test(x.oggetto)).length === 0));
  await vai(p1, '/hubble/sito/' + SID + '/rapporto/');
  await p1.check('#hc-auto input[name=acceso]'); await p1.fill('#hc-email_auto', EXTRA);
  await invia(p1, '#hc-auto button[type=submit]');
  ok('invio automatico acceso con l\'indirizzo in più', /Invio automatico acceso/.test(await p1.locator('[role=status]').innerText().catch(() => '')) && cli('uno', `SELECT CONCAT(mensile_auto, '|', mensile_email) FROM {p}hc_siti WHERE sito_id = '${SID}'`) === '1|' + EXTRA);
  const rAutoX = await postaForm(p1, '/hubble/sito/' + SID + '/rapporto/', { _ht: await ht(p1), azione: 'auto', acceso: '1', email_auto: 'a@b.it\r\nBcc: spia@esempio.it' });
  ok('invio automatico: un indirizzo con a capo è rifiutato e resta quello di prima', /Controlla l'indirizzo/.test(rAutoX.body.replace(/&#0?39;|&apos;/g, "'")) && cli('uno', `SELECT mensile_email FROM {p}hc_siti WHERE sito_id = '${SID}'`) === EXTRA);
  da = posta(POSTA).length;
  const g10 = cli('mensile', DIECI); await sleep(400);
  ok('il giorno 10 il giro non manda niente', posta(POSTA).slice(da).filter(x => /Il rapporto di/.test(x.oggetto)).length === 0, g10);
  const g1 = cli('mensile', PRIMO);
  const mA1 = await aspettaEmail(POSTA, CL, da, x => /Il rapporto di/.test(x.oggetto) && x.oggetto.includes(NOME_MESE));
  const mA2 = await aspettaEmail(POSTA, EXTRA, da, x => /Il rapporto di/.test(x.oggetto));
  ok('il giorno 1 il giro manda il rapporto del mese scorso al cliente e all\'indirizzo in più', !!mA1 && !!mA2, g1);
  ok('l\'invio si segna (mensile_ultimo = mese scorso)', cli('uno', `SELECT mensile_ultimo FROM {p}hc_siti WHERE sito_id = '${SID}'`) === MESE);
  da = posta(POSTA).length;
  cli('mensile', PRIMO); cli('mensile', PRIMO + 3600); await sleep(600);
  ok('una volta per mese: altri giri lo stesso mese non mandano niente', posta(POSTA).slice(da).filter(x => /Il rapporto di/.test(x.oggetto)).length === 0);
  await vai(p1, '/hubble/sito/' + SID + '/rapporto/');
  ok('la pagina dice l\'ultimo invio automatico', new RegExp('Ultimo invio automatico: il rapporto di ' + NOME_MESE).test(await p1.locator('#hc-auto-t').locator('..').innerText()));
  cli('esegui', `UPDATE {p}hc_account SET stato = 'sospeso' WHERE email = '${T1}'`);
  cli('esegui', `UPDATE {p}hc_siti SET mensile_ultimo = '' WHERE sito_id = '${SID}'`);
  da = posta(POSTA).length; cli('mensile', PRIMO); await sleep(600);
  ok('con il tecnico sospeso il giro non manda', posta(POSTA).slice(da).filter(x => /Il rapporto di/.test(x.oggetto)).length === 0);
  cli('esegui', `UPDATE {p}hc_account SET stato = 'attivo' WHERE email = '${T1}'`);
  cli('esegui', `UPDATE {p}hc_siti SET mensile_ultimo = '${MESE}' WHERE sito_id = '${SID}'`);
  // I controlli online contano per la disponibilità.
  const prima = parseInt(cli('uno', `SELECT IFNULL(SUM(controlli), 0) FROM {p}hc_online_giorni g JOIN {p}hc_siti s ON s.id = g.sito WHERE s.sito_id = '${SID}' AND g.giorno = CURDATE()`), 10);
  cli('online');
  const dopo = parseInt(cli('uno', `SELECT IFNULL(SUM(controlli), 0) FROM {p}hc_online_giorni g JOIN {p}hc_siti s ON s.id = g.sito WHERE s.sito_id = '${SID}' AND g.giorno = CURDATE()`), 10);
  ok('il controllo online si conta nella giornata (hc_online_giorni)', dopo === prima + 1, [prima, dopo]);

  // === 5. Un altro tecnico non vede rapporto né logo del primo
  const p2 = await pagina(br, err);
  await entra(p2, T2);
  ok('il secondo tecnico non apre il rapporto del primo (404)', await vai(p2, '/hubble/sito/' + SID + '/rapporto/') === 404);
  ok('il secondo tecnico non vede il logo del primo (404)', (await p2.context().request.get(new URL(srcLogo.replace(/\?v=.*/, ''), B + '/').href)).status() === 404);
  await vai(p2, '/hubble/siti/');
  const r2 = await postaForm(p2, '/hubble/sito/' + SID + '/rapporto/', { _ht: await ht(p2), azione: 'manda', mese: MESE, email: 'ladro@esempio.it' });
  ok('il secondo tecnico: POST "manda" sul rapporto del primo rifiutato (404)', r2.status === 404, r2.status);

  // === 6. Pagine a 1280, 768 e 390 px senza scorrimento di lato
  for (const w of [1280, 768, 390]) {
    for (const [pp, u, chi] of [[p1, '/hubble/marchio/', 'tecnico'], [p1, '/hubble/sito/' + SID + '/rapporto/', 'tecnico'], [pc, '/hubble/sito/' + SID + '/rapporto/', 'cliente'], [px, '/hubble/azzera-2fa/?t=' + '0'.repeat(64), 'senza accesso']]) {
      await pp.setViewportSize({ width: w, height: 900 }); await vai(pp, u);
      ok(`${w} px: ${u.replace(/\?t=0+/, '?t=...')} (${chi}) senza scorrimento di lato`, await largo(pp) <= 1, await largo(pp));
    }
    await adm.setViewportSize({ width: w, height: 900 }); await adm.goto(B + '/admin/addon-pagina.php?a=hubble&p=console', { waitUntil: 'networkidle' });
    ok(`${w} px: pannello Hubble senza scorrimento di lato`, await largo(adm) <= 1, await largo(adm));
  }
  // Bersagli da toccare a 390 px.
  await p1.setViewportSize({ width: 390, height: 900 }); await vai(p1, '/hubble/sito/' + SID + '/rapporto/');
  const alti = await p1.evaluate(() => [...document.querySelectorAll('.hc-rap-scelta button, .hc-rap-scelta select, #hc-manda button, #hc-auto button')].map(e => Math.round(e.getBoundingClientRect().height)));
  ok('390 px: pulsanti e tendina del rapporto alti almeno 44 px', alti.length >= 4 && alti.every(x => x >= 44), alti);

  await br.close();
  fs.rmSync(LAVORO, { recursive: true, force: true });
  s.fine(err);
})().catch(e => { console.error('ERRORE della prova:', e); process.exit(2); });
