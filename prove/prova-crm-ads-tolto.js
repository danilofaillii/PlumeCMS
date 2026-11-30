// 2.49.0: l'addon CRM Ads Evolution non c'è più. Su un sito 2.47.0 (o 2.48.0) installato:
//   node prove/prova-crm-ads-tolto.js prepara <base> <cartella del CMS>     accende l'addon dal pannello, lo "collega", mette un invio in coda
//   node prove/prova-aggiornamento.js <base> <cartella> prova Collaudo-Officina-2026 <zip di aggiornamento 2.49.0> 2.49.0
//   node prove/prova-crm-ads-tolto.js controlla <base> <cartella del CMS>   cartella assente, addon spento, impostazioni e coda tolte,
//                                                                          avviso una volta sola, nessun errore, il CRM nuovo si accende
// Nella fase "controlla" la prima dashboard dopo l'aggiornamento deve essere questa (prova-aggiornamento.js ne apre già una:
// l'avviso si guarda allora nel registro con crm_ads_tolto, scritto una volta sola).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const C = require('./addon-b-comune.js');
const { ok } = C;
const [FASE, B, CMS] = process.argv.slice(2);
const cli = (...a) => { const o = execFileSync('php', [path.join(__dirname, 'crm-interno-cli.php'), CMS, ...a], { encoding: 'utf8' }); try { return JSON.parse(o.trim().split('\n').pop()); } catch (e) { return o; } };
const uno = q => { const r = cli('sql', q); return Array.isArray(r) && r[0] ? Object.values(r[0])[0] : null; };
const attivi = () => { try { return JSON.parse(fs.readFileSync(path.join(CMS, 'moduli', 'addon-attivi.json'), 'utf8')); } catch (e) { return []; } };

(async () => {
  const br = await chromium.launch();
  const err = [];
  const a = await C.pagina(br, err);
  await C.entra(a, B);
  if (FASE === 'prepara') {
    await C.addon(a, B, 'crm-ads-evolution', true);
    ok('prima: addon CRM Ads Evolution acceso', attivi().includes('crm-ads-evolution'));
    cli('sql', "REPLACE INTO {p}settings (setting_key, setting_value) VALUES ('crm_ads', '{\"attivo\":true,\"url\":\"https://crm.esempio.it/api/webhook_plumecms.php?token=abc\",\"segreto\":\"cifrato\"}')");
    cli('sql', "INSERT INTO {p}crm_ads_coda (invio_id, tipo, form, email, stato, corpo, creato, aggiornato) VALUES ('" + 'a'.repeat(32) + "', 'form', 'Contatti', 'coda@crm-prova.it', 'in_coda', '{}', NOW(), NOW())");
    ok('prima: impostazioni e un invio in coda', uno("SELECT COUNT(*) FROM {p}settings WHERE setting_key = 'crm_ads'") == 1 && +uno('SELECT COUNT(*) FROM {p}crm_ads_coda') >= 1);
  } else {
    const prima = uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_ads_tolto'");
    await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    const f = (await a.locator('.flash').allInnerTexts()).join(' ');
    ok('dashboard: la pulizia fatta una volta (crm_ads_tolto scritto)', !!uno("SELECT setting_value FROM {p}settings WHERE setting_key = 'crm_ads_tolto'"));
    ok('avviso "non c\'è più" alla prima dashboard (qui o in quella di prova-aggiornamento.js)', /CRM Ads Evolution non c'è più/.test(f) || !!prima, f);
    await a.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    ok('seconda dashboard: nessun avviso', !/Ads Evolution/.test((await a.locator('.flash').allInnerTexts()).join(' ')));
    ok('cartella addon/crm-ads-evolution assente', !fs.existsSync(path.join(CMS, 'addon', 'crm-ads-evolution')));
    ok('addon spento (non più fra gli accesi)', !attivi().includes('crm-ads-evolution'), attivi());
    ok('impostazioni tolte (indirizzo, segreto)', +uno("SELECT COUNT(*) FROM {p}settings WHERE setting_key IN ('crm_ads', 'crm_ads_schema', 'crm_ads_pulito')") === 0);
    ok('tabella della coda tolta', uno("SHOW TABLES LIKE '%crm\\_ads\\_coda'") === null);
    ok('la vecchia pagina dell\'addon dà 404', (await a.goto(B + '/admin/addon-pagina.php?a=crm-ads-evolution&p=collegamento')).status() === 404);
    await a.goto(B + '/admin/addon.php', { waitUntil: 'networkidle' });
    ok('Impostazioni > Addon: niente CRM Ads Evolution, c\'è il CRM nuovo', !/Ads Evolution/.test(await a.locator('body').innerText()) && await a.locator('[data-addon="crm"]').count() === 1);
    await C.addon(a, B, 'crm', true);
    ok('il CRM nuovo si accende e si apre', (await a.goto(B + '/admin/addon-pagina.php?a=crm&p=oggi')).status() === 200);
    const log = path.join(CMS, 'logs', 'php-errori.log');
    ok('nessun errore fatale nel log', !fs.existsSync(log) || !/Fatal|Eccezione non gestita/.test(fs.readFileSync(log, 'utf8')));
  }
  C.fine(err);
  await br.close();
})().catch(e => { console.error(e); process.exitCode = 1; });
