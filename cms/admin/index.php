<?php
/**
 * Dashboard: il quadro della giornata. Cosa esce, cosa aspetta, chi ha scritto, come va la newsletter,
 * cosa chiede attenzione (cron fermo, pacchetti in attesa, richieste da richiamare).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/contenuti.php';
require_once dirname(__DIR__) . '/includes/form.php';
require_once dirname(__DIR__) . '/includes/newsletter.php';
require_once dirname(__DIR__) . '/includes/firma.php'; // FIRMA_URL: il sito ufficiale, per il banner (1.8.0)
require_login();
sito_schema_aggiorna();
newsletter_schema();
form_schema();
// 2.20.0: tolta una funzione del pannello; i dati che aveva lasciato (stato con le credenziali cifrate, categorie nascoste, la
// tabella delle sue voci) si cancellano una volta, alla prima dashboard dopo l'aggiornamento.
if (get_setting('importa_wp_schema', '') !== '' || get_setting('importa_wp_stato', '') !== '') {
    try {
        db()->exec('DELETE FROM ' . tbl('settings') . " WHERE setting_key IN ('importa_wp_schema', 'importa_wp_stato', 'importa_wp_nascosti')");
        db()->exec('DROP TABLE IF EXISTS ' . tbl('importa_wp_voci'));
    } catch (Throwable $e) { error_log('dashboard, pulizia 2.20.0: ' . $e->getMessage()); }
}
// 2.49.0: l'addon CRM Ads Evolution non c'è più (decisione di Danilo). Una volta sola, alla prima dashboard di un
// amministratore dopo l'aggiornamento: tolto dagli addon accesi, impostazioni (indirizzo, segreto cifrato) e coda cancellate,
// e un avviso. La cartella addon/crm-ads-evolution la toglie il pacchetto (TOLTI di tools/cms-pacchetto.py); qui, se c'è ancora, anche.
if (is_admin() && get_setting('crm_ads_tolto', '') === '') {
    try {
        $_eraAds = in_array('crm-ads-evolution', cms_addon_attivi(), true) || get_setting('crm_ads', '') !== '' || get_setting('crm_ads_schema', '') !== '';
        if (in_array('crm-ads-evolution', cms_addon_attivi(), true)) {
            require_once dirname(__DIR__) . '/includes/addon.php';
            addon_scrivi(array_values(array_diff(cms_addon_attivi(), ['crm-ads-evolution'])));
        }
        db()->exec('DELETE FROM ' . tbl('settings') . " WHERE setting_key IN ('crm_ads', 'crm_ads_schema', 'crm_ads_pulito', 'crm_ads_visti')");
        db()->exec('DROP TABLE IF EXISTS ' . tbl('crm_ads_coda'));
        $_dirAds = dirname(__DIR__) . '/addon/crm-ads-evolution';
        if (is_dir($_dirAds) && !is_link($_dirAds) && function_exists('cms_cancella_cartella')) cms_cancella_cartella($_dirAds);
        save_setting('crm_ads_tolto', date('Y-m-d H:i:s'));
        if ($_eraAds) flash('info', 'L\'addon CRM Ads Evolution non c\'è più: i form ora possono finire nel CRM di plumeCMS (Impostazioni, Addon, "CRM").');
        unset($_eraAds, $_dirAds);
    } catch (Throwable $e) { error_log('dashboard, pulizia 2.49.0: ' . $e->getMessage()); }
}
$adminTitle = 'Dashboard';

$n = fn(string $sql) => (int)db()->query($sql)->fetchColumn();
$art = contenuti_conteggi('articoli');
$pag = contenuti_conteggi('pagine');
// I tipi di contenuto dei moduli (per esempio un catalogo o delle ricette), con i loro conteggi e il pulsante "+ Nuovo".
$tipiExtra = array_diff_key(contenuti_tipi(), ['articoli' => 1, 'pagine' => 1]);
$contExtra = [];
foreach (array_keys($tipiExtra) as $k) $contExtra[$k] = contenuti_conteggi($k);
$prossimi = db()->query('SELECT id, title, slug, publish_date, publish_time FROM ' . tbl('articles') . " WHERE cestino IS NULL AND status <> 'draft' AND TIMESTAMP(publish_date, publish_time) > NOW() ORDER BY publish_date, publish_time LIMIT 8")->fetchAll();
$ultimi = db()->query('SELECT id, title, slug, updated_at FROM ' . tbl('articles') . ' WHERE cestino IS NULL ORDER BY updated_at DESC LIMIT 6')->fetchAll();
$nl = newsletter_numeri();
$ultimaCampagna = db()->query('SELECT * FROM ' . tbl('newsletter_campagne') . " WHERE stato IN ('inviata','in_invio') ORDER BY invio_at DESC, id DESC LIMIT 1")->fetch();
$eventi = $ultimaCampagna ? newsletter_conteggio_eventi((int)$ultimaCampagna['id']) : null;
$inviiNuovi = $n('SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' WHERE letto = 0');
$inviiSettimana = $n('SELECT COUNT(*) FROM ' . tbl('moduli_invii') . ' WHERE creato > DATE_SUB(NOW(), INTERVAL 7 DAY)');
// Numeri in più dai moduli (per esempio le richieste ricevute negli ultimi 7 giorni): [['valore' => n, 'etichetta' => '...']].
$numeriModuli = (array)cms_filtro('dashboard_numeri', []);
$cronLog = dirname(__DIR__) . '/logs/cron-daily.log';
$cronUltimo = is_file($cronLog) ? filemtime($cronLog) : 0;
$cronFermo = !$cronUltimo || $cronUltimo < time() - 36 * 3600;
$nlLog = dirname(__DIR__) . '/logs/newsletter.log';
$pacchettiAttesa = 0;
try { require_once dirname(__DIR__) . '/includes/aggiornamenti.php'; $pacchettiAttesa = count(array_filter(agg_lista_pacchetti(), fn($p) => ($p['stato'] ?? '') !== 'applicato')); } catch (Throwable $e) {}
$avvisi = [];
$dbAdmin = is_admin(); // sicurezza (ruoli): il redattore vede solo i contenuti; newsletter, richieste, sistema e avvisi sono dell'amministratore
if ($cronFermo) $avvisi[] = [($cronUltimo ? 'Il cron del mattino non gira dal ' . date('d/m H:i', $cronUltimo) : 'Il cron del mattino non è mai partito') . ': controlla la riga in cPanel.', 'cron-log.php'];
if ($inviiNuovi) $avvisi[] = ["$inviiNuovi " . ($inviiNuovi === 1 ? 'compilazione nuova' : 'compilazioni nuove') . ' dai form.', 'form-submissions.php'];
if ($pacchettiAttesa) $avvisi[] = ["$pacchettiAttesa " . ($pacchettiAttesa === 1 ? 'pacchetto caricato e non ancora applicato' : 'pacchetti caricati e non ancora applicati') . '.', 'aggiornamenti.php'];
// 2.38.0: tanto spazio da liberare (stima ricordata per un giorno, includes/pulizia.php): un avviso discreto, niente si cancella da solo.
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/pulizia.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/pulizia.php';
        $_pul = pulizia_stima();
        if ($_pul > PULIZIA_SOGLIA_AVVISO) $avvisi[] = ['Si possono liberare circa ' . pulizia_peso($_pul) . ' (copie vecchie, snapshot, log, righe vecchie del database): guarda la Pulizia.', 'pulizia.php'];
    } catch (Throwable $e) { error_log('dashboard, pulizia: ' . $e->getMessage()); }
    unset($_pul);
}
if (posta_notifica_email() === '') $avvisi[] = ["Manca l'indirizzo degli avvisi: senza, niente email del mattino.", 'impostazioni.php'];
// 2.18.0: i passi Email che richiamano un modello che non c'è più (le persone si fermano lì, niente email vuote).
if ($dbAdmin && function_exists('nl_passi_senza_modello')) {
    try {
        foreach (nl_passi_senza_modello() as $_x) $avvisi[] = ["Automazione «{$_x['nome']}»: l'email #{$_x['nodo']} richiama il modello #{$_x['modello']}, che non c'è più. Non parte" . ($_x['fermi'] ? " e {$_x['fermi']} " . ($_x['fermi'] === 1 ? 'persona è ferma' : 'persone sono ferme') . ' lì' : '') . ': scegli un altro modello nel passo.', 'newsletter-flussi.php?id=' . $_x['flusso']];
    } catch (Throwable $e) { error_log('dashboard, modelli delle automazioni: ' . $e->getMessage()); }
    unset($_x);
}

// 3.1.0 (pacchetto B): i dati che la legge chiede in ogni pagina (Partita IVA, ragione sociale, indirizzo, informativa cookie).
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/attivita-dati.php')) {
    try { require_once dirname(__DIR__) . '/includes/attivita-dati.php'; if (function_exists('attivita_avviso_dashboard') && ($_atv = attivita_avviso_dashboard())) $avvisi[] = $_atv; } catch (Throwable $e) { error_log('dashboard, dati dell\'attività: ' . $e->getMessage()); }
    unset($_atv);
}
// 3.2.0: la pagina di sempre corretta dopo la copia di una versione programmata del Palinsesto (includes/palinsesto.php).
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/palinsesto.php') && get_setting('palinsesto_schema', '') !== '') {
    try {
        require_once dirname(__DIR__) . '/includes/palinsesto.php';
        $_pal = palinsesto_da_allineare();
        if ($_pal) $avvisi[] = ['Hai corretto la pagina di sempre dopo aver preparato ' . (count($_pal) === 1 ? 'la versione programmata «' . $_pal[0]['nome'] . '» (' . $_pal[0]['pagina'] . ')' : count($_pal) . ' versioni programmate') . ': guarda la differenza e porta la correzione anche lì.', 'palinsesto.php' . (count($_pal) === 1 ? '?id=' . (int)$_pal[0]['id'] : '?correzioni=1')];
    } catch (Throwable $e) { error_log('dashboard, palinsesto: ' . $e->getMessage()); }
    unset($_pal);
}
// 2.41.0: gli avvisi degli addon (fino alla 2.48.0 CRM Ads Evolution; dalla 2.49.0 nessuno del prodotto), solo per l'amministratore.
if ($dbAdmin) { try { $avvisi = (array)cms_filtro('dashboard_avvisi', $avvisi); } catch (Throwable $e) { error_log('dashboard, avvisi degli addon: ' . $e->getMessage()); } }
// 2.42.0: il controllo dei file del CMS (includes/impronte.php) ha trovato differenze; e il giro quotidiano a fine pagina
// (includes/giro.php: versione con il conteggio anonimo, file, aggiornamento automatico se il server manda la pagina prima).
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/giro.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/impronte.php';
        $_imp = impronte_ultimo();
        if (($_n = impronte_differenze($_imp)) > 0) $avvisi[] = ['Il controllo dei file del CMS ha trovato ' . $_n . ($_n === 1 ? ' differenza' : ' differenze') . ' (file cambiati, mancanti o file PHP in più): guarda l\'elenco.', 'sicurezza.php#file-cms'];
        require_once dirname(__DIR__) . '/includes/giro.php';
        giro_ricorda_pannello();
        if (giro_dovuto()) register_shutdown_function('giro_dal_pannello');
    } catch (Throwable $e) { error_log('dashboard, giro quotidiano: ' . $e->getMessage()); }
    unset($_imp, $_n);
}
// 2.47.0: Hubble solo su hubble.plumecms.it. Un sito collegato a un'altra console si scollega qui (hubble_collegato lo fa da sé);
// l'avviso (impostazione hubble_avviso: console scollegata, o addon della console spento e tolto) resta 30 giorni.
if ($dbAdmin) {
    try {
        if ((string)get_setting('hubble', '') !== '' && is_file(dirname(__DIR__) . '/includes/hubble.php')) { require_once dirname(__DIR__) . '/includes/hubble.php'; hubble_collegato(); }
        $_hav = json_decode((string)get_setting('hubble_avviso', ''), true);
        if (is_array($_hav) && (int)($_hav['quando'] ?? 0) > time() - 30 * 86400 && ($_hav['testo'] ?? '') !== '') $avvisi[] = [(string)$_hav['testo'], (string)($_hav['link'] ?? 'hubble.php')];
    } catch (Throwable $e) { error_log('dashboard, avviso di Hubble: ' . $e->getMessage()); }
    unset($_hav);
}
// 2.69.0: il limite di contatti del piano gratuito (includes/limiti.php): prima entra chi aspetta in coda, poi l'avviso con "Sblocca".
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/limiti.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/newsletter.php';
        newsletter_schema();
        limiti_coda_giro();
        if ($_lav = limiti_contatti_avviso()) $avvisi[] = $_lav;
    } catch (Throwable $e) { error_log('dashboard, limiti: ' . $e->getMessage()); }
    unset($_lav);
}
// 2.72.0: le cose facili che mancano (includes/avvisi-facili.php): una riga sola verso Controlla il server, finché ne resta
// una non chiusa con "Ho capito".
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/avvisi-facili.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/avvisi-facili.php';
        $_afa = af_stato()['aperti'];
        if ($_afa) $avvisi[] = [(count($_afa) === 1 ? 'Una cosa facile manca al sito' : count($_afa) . ' cose facili mancano al sito') . ' (' . implode(', ', array_map(fn($k) => ['hsts' => 'Strict-Transport-Security', 'logo' => 'logo nei dati del sito', 'social' => 'profili social', 'contatti' => 'un modo per scriverti'][$k] ?? $k, array_keys($_afa))) . '): guarda cosa fare.', 'controlla-server.php#facili'];
    } catch (Throwable $e) { error_log('dashboard, cose facili: ' . $e->getMessage()); }
    unset($_afa);
}
// 3.1.0 seo: contenuti esclusi da Google ("è voluto?") e link interni rotti trovati dal giro quotidiano (includes/seo310-pannello.php).
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/seo310-pannello.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/seo.php';
        require_once dirname(__DIR__) . '/includes/sito-seo.php';
        require_once dirname(__DIR__) . '/includes/seo310-pannello.php';
        if (function_exists('seo310_avvisi')) foreach (seo310_avvisi() as $_a310) $avvisi[] = $_a310;
    } catch (Throwable $e) { error_log('dashboard, 3.1.0 seo: ' . $e->getMessage()); }
    unset($_a310);
}
if (!$dbAdmin) $avvisi = [];
// 1.3.0: c'è una versione nuova di plumeCMS? Solo per l'amministratore, da quello che il pannello sa già (includes/versione-nuova.php).
$versioneNuova = null; $versioneDaControllare = false;
if ($dbAdmin) { try { require_once dirname(__DIR__) . '/includes/versione-nuova.php'; $versioneNuova = versione_nuova(); $versioneDaControllare = versione_da_controllare(); } catch (Throwable $e) {} }
// 1.4.0: il tipo di sito in prova e i primi passi, solo nelle installazioni nuove (impostazioni scritte dall'installatore
// della 1.4.0: un sito che si aggiorna non le ha) e solo per l'amministratore. Le azioni vanno a tipo-sito.php.
$kitProva = null; $kitTutti = []; $passi = [];
if ($dbAdmin) {
    try {
        require_once dirname(__DIR__) . '/includes/kit-partenza.php';
        $kitProva = kit_in_prova() ? kit_prova() : null;
        if ($kitProva) $kitTutti = kit_elenco();
        require_once dirname(__DIR__) . '/includes/primi-passi.php';
        if (primi_passi_attivi()) $passi = primi_passi();
    } catch (Throwable $e) { error_log('dashboard, tipo di sito e primi passi: ' . $e->getMessage()); }
}
// UX 2026-11 (punto 9 deciso da Danilo): il riquadro "Stai provando il sito" e aperto alla prima visita di ogni amministratore,
// poi chiuso (si apre con un clic, o da solo con #tipo-sito nell'indirizzo, dopo un cambio). La memoria e un'impostazione per utente.
$kitAperto = false;
if ($kitProva) {
    $kitVisto = 'dashboard_tipo_sito_visto_' . (int)(current_user()['id'] ?? 0);
    $kitAperto = get_setting($kitVisto) === null;
    if ($kitAperto) { try { save_setting($kitVisto, date('Y-m-d H:i:s')); } catch (Throwable $e) {} }
}
require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.db-kit>summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;align-items:baseline;gap:.2rem .8rem}
.db-kit>summary::-webkit-details-marker{display:none}
.db-kit>summary::before{content:"\25B8";color:var(--accento-testo);transition:transform .15s}
.db-kit[open]>summary::before{transform:rotate(90deg)}
.db-kit>summary h2{margin:0!important}
.db-kit>summary span{font-size:.85rem;color:var(--accento-testo);font-weight:600}
.db-kit[open]>summary{margin-bottom:.6rem}
.db-kit[open]>summary span{display:none}
.db-griglia{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1rem;margin-top:1rem}
.db-scatola{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1rem 1.2rem}
.db-scatola h3{font-size:.85rem;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:.7rem;display:flex;justify-content:space-between}
.db-scatola h3 a{font-size:.75rem;text-transform:none;letter-spacing:0;color:var(--link);text-decoration:none}
.db-numeri{display:flex;gap:1.2rem;flex-wrap:wrap;margin-bottom:.6rem}
.db-numeri b{display:block;font-size:1.6rem;line-height:1.1}
.db-numeri span{font-size:.75rem;color:var(--text-muted)}
.db-lista{list-style:none;margin:0;padding:0;font-size:.85rem}
.db-lista li{display:flex;justify-content:space-between;gap:.6rem;padding:.35rem 0;border-bottom:1px solid var(--border)}
.db-lista li:last-child{border-bottom:0}
.db-lista a{color:var(--text);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.db-lista small{color:var(--text-muted);white-space:nowrap}
.db-avvisi{background:var(--mustard-light);color:var(--attenzione-testo);border:1px solid var(--attenzione-bordo);border-radius:var(--radius);padding:.8rem 1.2rem}
.db-avvisi a{color:var(--attenzione-testo);font-weight:600}
.db-azioni{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem}
/* 1.4.0: tipo di sito in prova e primi passi. Solo le variabili del pannello, niente colori scritti qui. */
.db-kit,.db-passi{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.1rem 1.25rem;margin-bottom:1rem}
.db-kit h2,.db-passi h2{font-size:1.1rem;margin:0 0 .3rem}
.db-kit>p,.db-passi>p{font-size:.88rem;color:var(--text-muted);margin:0 0 .9rem;max-width:62rem}
.db-kit-carte{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:.75rem}
.db-kit-carta{margin:0}
.db-kit-carta button{all:unset;box-sizing:border-box;display:flex;flex-direction:column;gap:.3rem;width:100%;height:100%;padding:.7rem;border:1.5px solid var(--border);border-radius:var(--radius);background:var(--surface);cursor:pointer;color:var(--text)}
.db-kit-carta button:hover{border-color:var(--coral)}
.db-kit-carta button:focus-visible{outline:2px solid var(--coral);outline-offset:2px}
.db-kit-carta.attuale button{border-color:var(--coral);background:var(--coral-light);cursor:default}
.db-kit-carta .db-kit-link{box-sizing:border-box;display:flex;flex-direction:column;gap:.3rem;width:100%;height:100%;padding:.7rem;border:1.5px solid var(--border);border-radius:var(--radius);background:var(--surface);color:var(--text);text-decoration:none}
.db-kit-carta .db-kit-link:hover{border-color:var(--coral)}
.db-kit-carta.attuale .db-kit-link{border-color:var(--coral);background:var(--coral-light)}
.db-kit-carta b{font-size:.95rem}
.db-kit-carta small{font-size:.78rem;color:var(--text-muted);line-height:1.35}
.db-kit-carta em{font-style:normal;font-size:.72rem;font-weight:600;color:var(--coral);text-transform:uppercase;letter-spacing:.05em}
.db-kit-disegno{position:relative;display:block;height:58px;border-radius:8px;background:var(--bg);border:1px solid var(--border);overflow:hidden;margin-bottom:.2rem}
.db-kit-disegno i{position:absolute;display:block;border-radius:3px;background:var(--border)}
.db-k-vuoto i:nth-child(1){left:10px;top:11px;width:60%;height:8px;background:var(--text-muted)}
.db-k-vuoto i:nth-child(2){left:10px;top:26px;width:40%;height:5px}
.db-k-vuoto i:nth-child(3){left:10px;top:38px;width:24%;height:9px;border-radius:5px;background:var(--coral)}
.db-k-vuoto i:nth-child(4){display:none}
.db-k-personale i:nth-child(1){right:12px;top:9px;width:40px;height:40px;border-radius:50%;background:var(--sage)}
.db-k-personale i:nth-child(2){left:10px;top:13px;width:46%;height:8px;background:var(--text-muted)}
.db-k-personale i:nth-child(3){left:10px;top:27px;width:34%;height:5px}
.db-k-personale i:nth-child(4){left:10px;top:38px;width:22%;height:9px;border-radius:5px;background:var(--coral)}
.db-k-attivita i:nth-child(1){inset:0 0 20px 0;border-radius:0;background:var(--sage-light)}
.db-k-attivita i:nth-child(2){left:10px;top:11px;width:46%;height:8px;background:var(--sage)}
.db-k-attivita i:nth-child(3){left:10px;bottom:5px;width:26%;height:10px}
.db-k-attivita i:nth-child(4){right:10px;bottom:5px;width:26%;height:10px}
.db-k-blog i:nth-child(1){left:10px;top:9px;width:56%;height:8px;background:var(--text-muted)}
.db-k-blog i:nth-child(2){left:10px;top:24px;width:26%;height:24px}
.db-k-blog i:nth-child(3){left:37%;top:24px;width:26%;height:24px}
.db-k-blog i:nth-child(4){right:10px;top:24px;width:26%;height:24px}
.db-k-portfolio i{top:8px;height:42px;width:29%}
.db-k-portfolio i:nth-child(1){left:7px;background:var(--mustard-light)}
.db-k-portfolio i:nth-child(2){left:35.5%;height:19px;background:var(--coral-light)}
.db-k-portfolio i:nth-child(3){left:35.5%;top:31px;height:19px;background:var(--sage-light)}
.db-k-portfolio i:nth-child(4){right:7px;background:var(--mustard)}
/* 2.57.0: Formazione, una lavagna con il titolo e tre date in fila */
.db-k-formazione i:nth-child(1){inset:0 0 20px 0;border-radius:0;background:var(--sage)}
.db-k-formazione i:nth-child(2){left:10px;top:10px;width:48%;height:8px;background:var(--mustard)}
.db-k-formazione i:nth-child(3){left:10px;bottom:5px;width:20%;height:10px;box-shadow:calc(100% + 8px) 0 0 var(--border)}
.db-k-formazione i:nth-child(4){right:10px;bottom:5px;width:20%;height:10px;background:var(--coral)}
/* 2.58.0: Dojo, il tatami con il pallino rosso e due righe */
.db-k-dojo i:nth-child(1){inset:0;border-radius:0;background:var(--mustard-light);box-shadow:inset 0 0 0 3px var(--text)}
.db-k-dojo i:nth-child(2){left:10px;top:10px;width:18px;height:18px;border-radius:50%;background:var(--coral)}
.db-k-dojo i:nth-child(3){left:36px;top:13px;width:40%;height:7px;background:var(--text)}
.db-k-dojo i:nth-child(4){right:10px;bottom:7px;width:24%;height:10px;background:var(--text)}
.db-k-su-misura i:nth-child(1){inset:0 0 22px 0;border-radius:0;background:repeating-linear-gradient(135deg,var(--border) 0 6px,var(--bg) 6px 12px)}
.db-k-su-misura i:nth-child(2){left:10px;top:10px;width:44%;height:8px;background:var(--mustard)}
.db-k-su-misura i:nth-child(3){left:10px;bottom:5px;width:24%;height:10px;background:var(--coral)}
.db-k-su-misura i:nth-child(4){right:10px;bottom:5px;width:24%;height:10px;background:var(--mustard-light)}
.db-kit-tenuti{margin:.9rem 0 0;padding:.7rem 1rem;border-radius:var(--radius);background:var(--sage-light);font-size:.85rem}
.db-kit-tenuti ul{margin:.3rem 0 0 1.1rem}
.db-kit-piede{display:flex;flex-wrap:wrap;gap:.6rem 1rem;align-items:center;justify-content:space-between;margin-top:1rem;padding-top:.9rem;border-top:1px solid var(--border);font-size:.85rem;color:var(--text-muted)}
.db-kit-piede span{flex:1 1 320px}
.db-passi-conta{font-size:.8rem;font-weight:600;color:var(--text-muted);margin-left:.4rem}
.db-passi ol{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:.6rem}
.db-passi li{display:flex;gap:.7rem;align-items:flex-start;padding:.65rem .8rem;border:1px solid var(--border);border-radius:var(--radius)}
.db-passi li.fatto{background:var(--sage-light);border-color:var(--sage-light)}
.db-passi-segno{flex:none;width:22px;height:22px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:var(--surface)}
.db-passi li.fatto .db-passi-segno{background:var(--sage);border-color:var(--sage)}
.db-passi li b{display:block;font-size:.9rem}
.db-passi li small{display:block;font-size:.8rem;color:var(--text-muted);margin:.15rem 0 .35rem}
.db-passi li a{font-size:.8rem;font-weight:600;color:var(--accento-testo);text-decoration:none}
.db-passi li form{display:block;margin-top:.45rem}
.db-passi-fine{display:flex;justify-content:flex-end;margin-top:.8rem}
.db-ufficiale{display:flex;align-items:center;gap:.6rem;background:var(--coral-light);border:1px solid var(--border);border-radius:var(--radius);padding:.7rem 1.1rem;margin-bottom:1rem;font-size:.92rem;color:var(--text)}
.db-ufficiale svg{width:18px;height:18px;flex:none;color:var(--accento-testo)}
.db-ufficiale span{flex:1 1 auto}
.db-ufficiale a{font-weight:700;color:var(--accento-testo)}
.db-ufficiale{flex-wrap:wrap}
.db-installa{margin:0}
.db-nuova[hidden],.db-installa[hidden]{display:none}
.db-passi .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
</style>

<?php /* 1.8.0, richiesta di Danilo: il banner del sito ufficiale, sempre, per tutti; non si chiude. */ ?>
<?php /* 2.3.0, richiesta di Danilo: subito dopo, se c'è, la versione nuova con "Installa ora" (solo l'amministratore installa). */ ?>
<?php require_once dirname(__DIR__) . '/includes/marchio.php'; $_mcAttivo = marchio_attivo(); /* 2.70.0: con il marchio niente sito ufficiale, solo la versione nuova (senza nomi) */ ?>
<?php if ($_mcAttivo): ?><div class="db-ufficiale" id="db-ufficiale"<?= $versioneNuova ? '' : ' hidden' ?>><?= icona_svg('stella', 'nav-svg') ?> <span><span class="db-nuova" id="db-nuova"<?= $versioneNuova ? '' : ' hidden' ?>><b><?php else: ?>
<div class="db-ufficiale" id="db-ufficiale"><?= icona_svg('stella', 'nav-svg') ?> <span>Visita il sito ufficiale <a href="<?= h(FIRMA_URL) ?>" target="_blank" rel="noopener">plumeCMS</a><span class="db-nuova" id="db-nuova"<?= $versioneNuova ? '' : ' hidden' ?>> &middot; <b><?php endif; ?>Nuova versione disponibile v. <span id="db-nuova-numero"><?= h($versioneNuova['versione'] ?? '') ?></span></b></span></span>
<?php if ($dbAdmin && function_exists('versione_installabile_qui')): ?>  <form method="post" action="aggiornamenti.php" class="db-installa" id="db-installa"<?= $versioneNuova ? '' : ' hidden' ?>><?= csrf_field() ?><input type="hidden" name="action" value="<?= versione_installabile_qui() ? 'versione_installa' : 'versione_prepara' ?>"><button type="submit" class="btn btn-primary btn-sm" data-conferma="<?= h(versione_installabile_qui() ? 'Installare la versione nuova adesso? Prima il pannello fa una copia di sicurezza del sito: se un passo non va, rimette tutto com\'era. Ci vuole circa un minuto: non chiudere la pagina.' : 'Questo sito ha moduli suoi: la versione nuova si scarica e si prepara, poi in Aggiornamenti leggi il riepilogo e premi Applica ora.') ?>"><?= versione_installabile_qui() ? 'Installa ora' : 'Scarica e prepara' ?></button></form>
<?php endif; ?></div>

<div class="db-azioni">
  <a class="btn btn-primary btn-sm" href="editor.php?nuova=1&amp;tipo=articoli">+ Articolo</a>
  <a class="btn btn-secondary btn-sm" href="editor.php?nuova=1&amp;tipo=pagine">+ Pagina</a>
<?php foreach ($tipiExtra as $k => $t): ?>  <a class="btn btn-secondary btn-sm" href="editor.php?nuova=1&amp;tipo=<?= h($k) ?>">+ <?= h($t['Uno'] ?? ucfirst($t['uno'])) ?></a>
<?php endforeach; ?>
<?php if ($dbAdmin): ?>  <a class="btn btn-secondary btn-sm" href="newsletter-campagna.php">+ Campagna</a>
<?php endif; ?>
  <a class="btn btn-secondary btn-sm" href="<?= $homeId ? 'editor.php?id=' . $homeId : 'contenuti.php?tipo=pagine' ?>">Home nell'editor</a>
</div>

<?php if ($versioneDaControllare): /* il controllo del giorno, dopo il caricamento: la dashboard non aspetta la rete */ ?>
<script<?= nonce_attr() ?>>
fetch('aggiornamenti.php', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF': <?= json_encode(csrf_token()) ?> }, body: new URLSearchParams({ action: 'versione_controlla', _csrf: <?= json_encode(csrf_token()) ?> }) })
  .then(function (r) { return r.json(); })
  .then(function (j) { if (j.nuova) { document.getElementById('db-nuova-numero').textContent = j.versione; document.getElementById('db-nuova').hidden = false;<?= $_mcAttivo ? " document.getElementById('db-ufficiale').hidden = false;" : '' ?> var f = document.getElementById('db-installa'); if (f) f.hidden = false; } })
  .catch(function () {});
</script>
<?php endif; ?>

<?php if ($kitProva): $kitNome = $kitTutti[$kitProva['kit']]['nome'] ?? $kitProva['kit']; ?>
<details class="db-kit" id="tipo-sito"<?= $kitAperto ? ' open' : '' ?>>
  <summary><h2 id="tipo-sito-titolo">Stai provando il sito <?= h($kitNome) ?></h2><span>Apri per cambiare tipo di sito o tenerlo così</span></summary>
  <p>Il sito è partito con pagine, menu e testi d'esempio. Finché non premi <b>Definitivo</b> puoi cambiare tipo di sito con un clic: prima il pannello fa da solo una copia del sito, poi cambia solo quello che il kit aveva preparato e che non hai toccato. Le pagine e gli articoli che hai scritto o cambiato restano.</p>
  <div class="db-kit-carte">
<?php foreach ($kitTutti as $kid => $k): $kitQui = $kid === $kitProva['kit']; ?>
<?php if ($kid === 'su-misura'): // 1.7.0: prima le domande, in una pagina sua; si rifà anche quando è già il sito in prova ?>
    <div class="db-kit-carta<?= $kitQui ? ' attuale' : '' ?>">
      <a href="sito-su-misura.php" class="db-kit-link" data-kit="su-misura">
        <span class="db-kit-disegno db-k-su-misura" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <?php if ($kitQui): ?><em>In prova adesso</em><?php endif; ?>
        <b><?= h($k['nome']) ?></b><small><?= $kitQui ? 'Rispondi di nuovo alle domande e il sito si ricompone con le risposte nuove.' : h($k['descrizione']) ?></small>
      </a>
    </div>
<?php continue; endif; ?>
    <form method="post" action="tipo-sito.php" class="db-kit-carta<?= $kitQui ? ' attuale' : '' ?>"<?= $kitQui ? '' : ' data-conferma="' . h('Il sito diventa ' . $k['nome'] . '. Le pagine che hai scritto o cambiato restano. Prima del cambio il pannello fa una copia del sito.') . '"' ?>>
      <?= csrf_field() ?><input type="hidden" name="azione" value="cambia"><input type="hidden" name="kit" value="<?= h($kid) ?>">
      <button type="submit"<?= $kitQui ? ' disabled aria-current="true"' : '' ?> data-kit="<?= h($kid) ?>">
        <span class="db-kit-disegno db-k-<?= h($kid) ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <?php if ($kitQui): ?><em>In prova adesso</em><?php endif; ?>
        <b><?= h($k['nome']) ?></b><small><?= h($k['descrizione']) ?></small>
      </button>
    </form>
<?php endforeach; ?>
  </div>
<?php if ($kitProva['storia']): ?>
  <div class="db-kit-tenuti" id="tipo-sito-tenuti">
    <?php if ($kitProva['tenuti']): ?><b>Cosa è rimasto com'era</b>
    <ul><?php foreach ($kitProva['tenuti'] as $t): ?><li><?= h($t) ?></li><?php endforeach; ?></ul>
    <?php else: ?><b>Cambio fatto.</b> Tutto quello che il sito di prima aveva preparato era ancora intatto ed è stato sostituito; quello che avevi scritto tu è rimasto.<?php endif; ?>
  </div>
<?php endif; ?>
  <div class="db-kit-piede">
    <span>Ti piace così? Con Definitivo il riquadro sparisce e il tipo di sito non si cambia più da qui: il resto lo cambi con l'editor, pagina per pagina.</span>
    <form method="post" action="tipo-sito.php" data-conferma="<?= h('Il sito resta ' . $kitNome . '. Il riquadro sparisce e il tipo di sito non si potrà più cambiare da qui. Confermi?') ?>">
      <?= csrf_field() ?><input type="hidden" name="azione" value="definitivo">
      <button type="submit" class="btn btn-primary btn-sm" id="kit-definitivo">Definitivo</button>
    </form>
  </div>
</details>
<?php endif; ?>

<?php if ($passi): $fatti = count(array_filter($passi, fn($x) => $x['fatto'])); ?>
<section class="db-passi" id="primi-passi" aria-labelledby="primi-passi-titolo">
  <h2 id="primi-passi-titolo">Primi passi <span class="db-passi-conta"><?= $fatti ?> su <?= count($passi) ?></span></h2>
  <p>Le cose da fare perché il sito sia pronto. Si spuntano da sole quando sono fatte.</p>
  <ol>
<?php foreach ($passi as $x): ?>
    <li class="<?= $x['fatto'] ? 'fatto' : '' ?>" data-passo="<?= h($x['chiave']) ?>">
      <span class="db-passi-segno" aria-hidden="true"><?= $x['fatto'] ? '&#10003;' : '' ?></span>
      <div><b><?= h($x['titolo']) ?><span class="sr-only"><?= $x['fatto'] ? ' (fatto)' : ' (da fare)' ?></span></b><small><?= h($x['detto']) ?></small>
        <a href="<?= h($x['link']) ?>"><?= h($x['invito']) ?></a>
        <?php if ($x['chiave'] === 'email'): ?><form method="post" action="tipo-sito.php"><?= csrf_field() ?><input type="hidden" name="azione" value="email_prova"><button type="submit" class="btn btn-secondary btn-sm" id="passi-email">Manda un'email di prova</button></form><?php endif; ?>
      </div>
    </li>
<?php endforeach; ?>
  </ol>
<?php if ($fatti === count($passi)): ?>
  <div class="db-passi-fine"><form method="post" action="tipo-sito.php"><?= csrf_field() ?><input type="hidden" name="azione" value="nascondi_passi"><button type="submit" class="btn btn-secondary btn-sm">Tutto fatto: nascondi</button></form></div>
<?php endif; ?>
</section>
<?php endif; ?>

<?php if ($avvisi): ?>
<div class="db-avvisi">
  <?php foreach ($avvisi as $_av): [$t, $l] = $_av; /* 2.69.0: terzo elemento facoltativo, il nome del link (Sblocca) */ ?><div>⚠ <?= h($t) ?> <a href="<?= h($l) ?>"><?= h((string)($_av[2] ?? 'Apri')) ?></a></div><?php endforeach; ?>
</div>
<?php endif; ?>

<?php
// 2.49.0: i riquadri degli addon in cima alla dashboard (CRM: i miei compiti di oggi). HTML già con l'escape, scritto dall'addon.
$riquadriModuli = [];
try { $riquadriModuli = array_filter((array)cms_filtro('dashboard_riquadri', []), 'is_string'); } catch (Throwable $e) { error_log('dashboard, riquadri degli addon: ' . $e->getMessage()); }
foreach ($riquadriModuli as $_rq) echo $_rq;
unset($_rq);
?>
<div class="db-griglia">
<?php // 2.66.0: le tre cose da fare del controllo settimanale (includes/seo-audit.php), solo per l'amministratore e solo se c'è un controllo
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/seo-audit.php')) {
    try { require_once dirname(__DIR__) . '/includes/seo-audit.php'; $_sa = seo_audit_ultimo(); } catch (Throwable $e) { $_sa = null; }
    if ($_sa): $_saf = seo_audit_da_fare($_sa); ?>
  <div class="db-scatola" id="db-settimana">
    <h3>Il tuo sito questa settimana <a href="seo-audit.php">tutto</a></h3>
    <?php if (!$_saf): ?><p class="sa-ok" style="font-size:.88rem">Tutto a posto: niente da fare questa settimana.</p>
    <?php else: ?><ol class="sa-voci"><?php foreach ($_saf as $_v): ?><li><b class="<?= $_v['liv'] === 'ko' ? 'sa-no' : 'sa-att' ?>"><?= h($_v['titolo']) ?></b><?= h($_v['testo']) ?><?php if ($_v['link'] !== ''): ?> <a href="<?= h($_v['link']) ?>">Apri</a><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?>
    <p class="hint" style="margin-top:.4rem">Controllo del <?= h(date('d/m/Y', strtotime((string)$_sa['quando']))) ?>.</p>
  </div>
<?php endif; unset($_sa, $_saf, $_v); } ?>
  <div class="db-scatola">
    <h3>Contenuti <a href="contenuti.php?tipo=articoli">tutti</a></h3>
    <div class="db-numeri">
      <div><b><?= $art['pubblicato'] ?></b><span>articoli online</span></div>
      <div><b><?= $art['programmato'] ?></b><span>programmati</span></div>
      <div><b><?= $art['bozza'] ?></b><span>bozze</span></div>
      <div><b><?= $pag['pubblicato'] ?></b><span>pagine</span></div>
<?php foreach ($tipiExtra as $i => $t): ?>      <div><b><?= $contExtra[$i]['pubblicato'] ?></b><span><?= h($t['tanti']) ?></span></div>
<?php endforeach; ?>
    </div>
    <h3 style="margin-top:.6rem">Prossime uscite</h3>
    <ul class="db-lista">
      <?php if (!$prossimi): ?><li><span style="color:var(--text-muted)">Niente in programma: la coda è vuota.</span></li><?php endif; ?>
      <?php foreach ($prossimi as $p): ?><li><a href="contenuto.php?tipo=articoli&amp;id=<?= $p['id'] ?>"><?= h($p['title']) ?></a><small><?= h(substr((string)$p['publish_date'], 0, 10)) ?> <?= h(substr((string)$p['publish_time'], 0, 5)) ?></small></li><?php endforeach; ?>
    </ul>
  </div>

<?php if ($dbAdmin): ?>
  <div class="db-scatola">
    <h3>Newsletter <a href="newsletter-statistiche.php">statistiche</a></h3>
    <div class="db-numeri">
      <div><b><?= (int)($nl['attivo'] ?? 0) ?></b><span>iscritti attivi</span></div>
      <div><b><?= (int)($nl['in_attesa'] ?? 0) ?></b><span>da confermare</span></div>
      <div><b><?= (int)($nl['uscito'] ?? 0) ?></b><span>usciti</span></div>
    </div>
    <?php if ($ultimaCampagna): ?>
    <ul class="db-lista">
      <li><a href="newsletter-campagna.php?id=<?= (int)$ultimaCampagna['id'] ?>">Ultima: <?= h(newsletter_4byte_fuori((string)$ultimaCampagna['oggetto'])) /* audit 2026-11 */ ?></a><small><?= (int)$ultimaCampagna['inviate'] ?> inviate · <?= (int)$eventi['apertura'] ?> aperte · <?= (int)$eventi['clic'] ?> clic</small></li>
    </ul>
    <?php else: ?><p style="font-size:.85rem;color:var(--text-muted)">Nessuna campagna inviata ancora.</p><?php endif; ?>
  </div>

  <div class="db-scatola">
    <h3>Richieste e form <a href="form-submissions.php">vedi</a></h3>
    <div class="db-numeri">
      <div><b><?= $inviiSettimana ?></b><span>form, 7 giorni</span></div>
<?php foreach ($numeriModuli as $nm): ?>      <div><b><?= h((string)($nm['valore'] ?? '')) ?></b><span><?= h((string)($nm['etichetta'] ?? '')) ?></span></div>
<?php endforeach; ?>
    </div>
  </div>

<?php endif; ?>
  <div class="db-scatola">
    <h3>Ultime modifiche</h3>
    <ul class="db-lista">
      <?php foreach ($ultimi as $u): ?><li><a href="contenuto.php?tipo=articoli&amp;id=<?= $u['id'] ?>"><?= h($u['title']) ?></a><small><?= h(substr((string)$u['updated_at'], 0, 16)) ?></small></li><?php endforeach; ?>
    </ul>
  </div>

<?php if ($dbAdmin): ?>
  <div class="db-scatola">
    <h3>Sistema <a href="cron-log.php">log</a></h3>
    <ul class="db-lista">
      <li><span>Cron del mattino</span><small><?= $cronUltimo ? date('d/m/Y H:i', $cronUltimo) : 'mai girato' ?></small></li>
      <li><span>Cron della newsletter</span><small><?= is_file($nlLog) ? date('d/m/Y H:i', filemtime($nlLog)) : 'mai girato' ?></small></li>
      <li><span>Pacchetti da applicare</span><small><?= $pacchettiAttesa ?></small></li>
      <li><span>Posta</span><small><?= ($smtpCfg = posta_config()) ? 'SMTP ' . h((string)$smtpCfg['host']) : 'mail() di PHP' ?></small></li>
    </ul>
  </div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
