// Le schermate del manuale della sicurezza, capitolo 63, per la 3.16.0: entrare con l'impronta o il volto.
// uso: node docs-sviluppo/3.16.0/schermate-pass.js <base con localhost> <cartella CMS> [utente] [password]
// Su un sito col kit Attività appena installato, con l'indirizzo localhost (le passkey non valgono su un indirizzo numerico).
// Usa l'autenticatore virtuale di Chromium. Accende il CRM con una licenza di prova per la pagina dell'area e alla fine rimette tutto;
// toglie le passkey e l'utente che ha creato.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const [B0, CMS, UT = 'prova', PW = 'Collaudo-Officina-2026'] = process.argv.slice(2);
const B = B0.replace(/\/$/, ''), A = B + '/admin';
const OUT = path.join(__dirname, '../../cms/docs/immagini/manuale-uso');
const P = path.join(__dirname, '../../prove');
const run = (f, ...a) => execFileSync('php', [path.join(P, f), CMS, ...a.map(String)], { encoding: 'utf8' });
const sql = q => { const o = run('passkey3160-cli.php', 'sql', q); if (/Errore/.test(o)) console.error(o.trim()); return o; };

async function foto(p, sel, nome, margine = 16) {
  // Ritaglio con un margine: l'elemento si porta in vista, poi le coordinate sono quelle della finestra.
  const el = p.locator(sel).first();
  await el.scrollIntoViewIfNeeded();
  await p.waitForTimeout(200);
  const r = await el.boundingBox();
  const vs = p.viewportSize();
  const x = Math.max(0, r.x - margine), y = Math.max(0, r.y - margine);
  await p.screenshot({ path: path.join(OUT, nome), type: 'jpeg', quality: 55, clip: { x, y, width: Math.min(r.width + 2 * margine, vs.width - x), height: Math.min(r.height + 2 * margine, vs.height - y) } });
  console.log('scritta ' + nome);
}
async function autenticatore(ctx, p) {
  const c = await ctx.newCDPSession(p);
  await c.send('WebAuthn.enable', { enableUI: false });
  await c.send('WebAuthn.addVirtualAuthenticator', { options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true } });
}

(async () => {
  sql('DELETE FROM {p}passkey'); sql("UPDATE {p}settings SET setting_value = '0' WHERE setting_key = 'passkey_n'");
  sql("DELETE FROM {p}settings WHERE setting_key LIKE 'passkey_invito_no_%'"); sql('DELETE FROM {p}sicurezza_tentativi');
  const browser = await chromium.launch();
  let crm = false;
  try {
    const ctx = await browser.newContext({ viewport: { width: 1240, height: 1400 }, deviceScaleFactor: 1 });
    const p = await ctx.newPage();
    await autenticatore(ctx, p);
    // 1. l'invito dopo l'accesso con la password
    await p.goto(A + '/login.php'); await p.fill('#username', UT); await p.fill('#password', PW);
    await Promise.all([p.waitForNavigation(), p.click('form:has(#username) button[type=submit]')]);
    await p.waitForSelector('#pk-invito:not([hidden])');
    await foto(p, '#pk-invito', '3160-pass-invito.jpg');
    // 2. il riquadro in Il mio accesso, vuoto e con il modulo compilato
    await p.goto(A + '/account.php#passkey', { waitUntil: 'networkidle' });
    await p.fill('#pk-nome', 'Telefono di Marco'); await p.fill('#pk-password', '************');
    await foto(p, '#passkey', '3160-pass-riquadro.jpg');
    await p.fill('#pk-password', PW);
    await Promise.all([p.waitForNavigation(), p.click('#pk-aggiungi button[type=submit]')]);
    await p.waitForLoadState('networkidle');
    // un secondo dispositivo per l'elenco (registrato a mano nel database: stesso utente, altro nome)
    sql("INSERT INTO {p}passkey (utente_id, cred_hash, cred_id, handle, chiave, alg, contatore, nome, contesto, creata, ultimo_uso) SELECT utente_id, SHA2('foto-2',256), 'Zm90bw', handle, chiave, alg, 0, 'Computer dello studio', 'pannello', DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY) FROM {p}passkey LIMIT 1");
    sql("UPDATE {p}settings SET setting_value = '2' WHERE setting_key = 'passkey_n'");
    await p.goto(A + '/account.php?elenco=1#passkey', { waitUntil: 'networkidle' });
    await p.locator('.pk-rinomina summary').first().click();
    await foto(p, '#passkey', '3160-pass-elenco.jpg');
    // 3. Utenti
    await p.setViewportSize({ width: 1720, height: 1000 });
    await p.goto(A + '/utenti.php', { waitUntil: 'networkidle' });
    await foto(p, 'table:has(th:text("Impronta o volto"))', '3160-pass-utenti.jpg');
    await p.setViewportSize({ width: 1240, height: 1400 });
    // 4. la pagina di accesso con il pulsante
    await p.goto(A + '/logout.php');
    await p.goto(A + '/login.php', { waitUntil: 'networkidle' });
    await p.waitForSelector('[data-passkey-entra]:not([hidden])');
    await foto(p, '.box', '3160-pass-accesso.jpg', 24);
    // 5. l'area dei commerciali
    run('crm-interno-cli.php', 'accendi'); run('passkey3160-cli.php', 'licenza', 'squadra'); run('crm-interno-cli.php', 'area', 'si'); crm = true;
    const q = await (await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true })).newPage();
    await autenticatore(q.context(), q);
    await q.goto(B + '/crm/accedi/', { waitUntil: 'networkidle' });
    await q.waitForSelector('[data-passkey-entra]:not([hidden])');
    await q.screenshot({ path: path.join(OUT, '3160-pass-crm.jpg'), type: 'jpeg', quality: 55 });
    console.log('scritta 3160-pass-crm.jpg');
  } finally {
    await browser.close();
    if (crm) { try { run('crm-interno-cli.php', 'spegni'); run('passkey3160-cli.php', 'licenza', 'gratis'); } catch (e) {} }
    sql('DELETE FROM {p}passkey'); sql("UPDATE {p}settings SET setting_value = '0' WHERE setting_key = 'passkey_n'"); sql('DELETE FROM {p}sicurezza_tentativi');
  }
})().catch(e => { console.error(e); process.exit(1); });
