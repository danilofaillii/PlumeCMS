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
$ultimaCampagna = db()->query('SELECT * FROM ' . tbl('newsletter_campagne') . " WHERE stato IN ('inviata','in_invio') AND proprietario_id = 0 ORDER BY invio_at DESC, id DESC LIMIT 1")->fetch();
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
// 2.41.0: gli avvisi degli addon, solo per l'amministratore.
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
// 3.12.0 (richiesta di Danilo): il sito parte vuoto e dalla dashboard si carica un sito di partenza in bozza, o si torna come
// appena installato con "Elimina tutte le personalizzazioni" (includes/sito-partenza.php, azioni in tipo-sito.php). Solo l'amministratore;
// sui siti ancora "in prova" (nati prima della 3.12.0) resta il riquadro di sempre, con in più il pulsante per eliminare.
$partenzaTutti = []; $azzeraPuo = false;
if ($dbAdmin) {
    try {
        require_once dirname(__DIR__) . '/includes/sito-partenza.php';
        if (!$kitProva) $partenzaTutti = partenza_elenco();
        $azzeraPuo = !partenza_azzera_vietato();
    } catch (Throwable $e) { error_log('dashboard, sito di partenza: ' . $e->getMessage()); }
}
// UX 2026-11 (punto 9 deciso da Danilo): il riquadro "Stai provando il sito" e aperto alla prima visita di ogni amministratore,
// poi chiuso (si apre con un clic, o da solo con #tipo-sito nell'indirizzo, dopo un cambio). La memoria e un'impostazione per utente.
$kitAperto = false;
if ($kitProva) {
    $kitVisto = 'dashboard_tipo_sito_visto_' . (int)(current_user()['id'] ?? 0);
    $kitAperto = get_setting($kitVisto) === null;
    if ($kitAperto) { try { save_setting($kitVisto, date('Y-m-d H:i:s')); } catch (Throwable $e) {} }
}

// 3.4.0 (richiesta di Danilo): la dashboard a riquadri. Ogni riquadro ha un id stabile, si toglie e si rimette; la scelta è per
// utente (includes/dashboard-riquadri.php). Il registro dice l'ordine (quello di sempre, poi i riquadri nuovi), dove sta
// (sopra, addon, griglia), se è acceso di partenza (i riquadri di sempre sì, i nuovi no) e se questo utente lo può vedere.
require_once __DIR__ . '/includes/dashboard-riquadri.php';
$dbUid = (int)(current_user()['id'] ?? 0);
$dbPuo = fn(string $pagina, string $tipo = '') => $dbAdmin || (function_exists('auth_puo') ? auth_puo($pagina, $tipo) : auth_redattore_puo($pagina, $tipo));
// 2.49.0: i riquadri degli addon (CRM: i miei compiti di oggi). HTML già con l'escape, scritto dall'addon.
$riquadriModuli = [];
try { $riquadriModuli = array_filter((array)cms_filtro('dashboard_riquadri', []), 'is_string'); } catch (Throwable $e) { error_log('dashboard, riquadri degli addon: ' . $e->getMessage()); }
$dbAddon = dbr_addon($riquadriModuli);
// 2.66.0: il controllo settimanale c'è solo se ha già girato una volta.
$_sa = null;
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/seo-audit.php')) {
    try { require_once dirname(__DIR__) . '/includes/seo-audit.php'; $_sa = seo_audit_ultimo(); } catch (Throwable $e) { $_sa = null; }
}
// 3.16.0: l'accessibilità (includes/accessibilita.php), solo se un controllo è già finito (le tabelle nascono al primo controllo).
$_acc = null; $_accPrima = null;
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/accessibilita.php') && (string)get_setting('accessibilita_impronta', '') !== '') {
    try { require_once dirname(__DIR__) . '/includes/accessibilita.php'; $_acc = acc_ultimo(); $_accPrima = $_acc ? acc_ultimo(1) : null; } catch (Throwable $e) { $_acc = null; }
}
// Primi passi: per ogni amministratore, anche nei siti aggiornati; accesi di partenza solo dove si vedevano (primi_passi = mostra).
$dbPassiPartenza = false;
if ($dbAdmin) { try { require_once dirname(__DIR__) . '/includes/primi-passi.php'; $dbPassiPartenza = primi_passi_attivi(); } catch (Throwable $e) {} }
$dbStatOn = $dbAdmin && in_array('statistiche', cms_addon_attivi(), true) && is_file(dirname(__DIR__) . '/addon/statistiche/includes/statistiche.php');
$dbPalOn = $dbAdmin && is_file(dirname(__DIR__) . '/includes/palinsesto.php');
// 3.8.0: il riquadro delle installazioni di plumeCMS, solo dove arrivano i conteggi (il sito ufficiale: la tabella c'è).
$dbInstOn = false;
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/installazioni.php')) {
    try {
        $_dbi = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $_dbi->execute([trim(tbl('installazioni'), '`')]);
        $dbInstOn = (bool)$_dbi->fetchColumn();
    } catch (Throwable $e) { error_log('dashboard, installazioni: ' . $e->getMessage()); }
    unset($_dbi);
}
$dbRegistro = [];
$dbR = function (string $id, string $nome, string $detto, bool $partenza, string $dove, bool $puo) use (&$dbRegistro) {
    if ($puo) $dbRegistro[$id] = compact('id', 'nome', 'detto', 'partenza', 'dove');
};
$dbR('tipo-sito', 'Stai provando il sito', 'Il tipo di sito in prova, con le carte per cambiarlo e il pulsante Definitivo.', true, 'sopra', (bool)$kitProva);
$dbR('sito-partenza', 'Sito di partenza', 'Carica un sito pronto con le pagine in bozza, o elimina tutte le personalizzazioni.', true, 'sopra', (bool)$partenzaTutti);
$dbR('primi-passi', 'Primi passi', 'Le cose da fare perché il sito sia pronto: si spuntano da sole.', $dbPassiPartenza, 'sopra', $dbAdmin);
foreach ($dbAddon as $_dba) $dbR($_dba['id'], $_dba['nome'], 'Un riquadro di un addon acceso.', true, 'addon', true);
unset($_dba);
$dbR('settimana', 'Il tuo sito questa settimana', 'Le tre cose da fare del controllo settimanale.', true, 'griglia', (bool)$_sa);
$dbR('accessibilita', 'Accessibilità', 'Il punteggio dell\'ultimo controllo di accessibilità, e un avviso se è peggiorato.', true, 'griglia', (bool)$_acc);
$dbR('contenuti', 'Contenuti', 'Quanti articoli e pagine ci sono, e le prossime uscite.', true, 'griglia', true);
$dbR('newsletter', 'Newsletter', 'Iscritti attivi, da confermare, usciti e l\'ultima campagna.', true, 'griglia', $dbAdmin);
$dbR('richieste', 'Richieste e form', 'Quante compilazioni dei form negli ultimi 7 giorni.', true, 'griglia', $dbAdmin);
$dbR('ultime-modifiche', 'Ultime modifiche', 'Gli ultimi articoli modificati.', true, 'griglia', true);
$dbR('sistema', 'Sistema', 'Cron, pacchetti da applicare e posta.', true, 'griglia', $dbAdmin);
$dbR('scorciatoie', 'Scorciatoie', 'Pulsanti per una pagina nuova, un articolo nuovo e i Media.', false, 'griglia', true);
$dbR('ultimi-contenuti', 'Ultimi contenuti modificati', 'Articoli e pagine toccati per ultimi, insieme.', false, 'griglia', $dbPuo('contenuti.php', 'pagine'));
$dbR('bozze', 'Bozze da finire', 'Gli articoli e le pagine ancora in bozza.', false, 'griglia', $dbPuo('contenuti.php', 'articoli'));
$dbR('messaggi-form', 'Messaggi dei form recenti', 'Le ultime compilazioni dei form, con chi le ha mandate.', false, 'griglia', $dbAdmin);
$dbR('iscritti', 'Iscritti alla newsletter', 'Quante persone si sono iscritte, settimana per settimana.', false, 'griglia', $dbAdmin);
$dbR('visite-oggi', 'Visite di oggi', 'Visite e visitatori di oggi, dalle Statistiche.', false, 'griglia', $dbStatOn);
$dbR('spazio', 'Spazio usato', 'Quanto pesano database e file, e quanto si può liberare con la Pulizia.', false, 'griglia', $dbAdmin && is_file(dirname(__DIR__) . '/includes/pulizia.php'));
$dbR('palinsesto', 'Prossimi cambi del palinsesto', 'Le versioni programmate delle pagine che cominciano o finiscono presto.', false, 'griglia', $dbPalOn);
$dbR('link-rotti', 'Link rotti', 'I link interni rotti trovati dal giro quotidiano.', false, 'griglia', $dbAdmin && is_file(dirname(__DIR__) . '/includes/seo310-pannello.php'));
$dbR('installazioni', 'Installazioni di plumeCMS', 'Quanti siti plumeCMS sono online, con versioni e andamento.', true, 'griglia', $dbInstOn);
// 3.9.0: i moduli personalizzati del sito (moduli/<nome>/), solo se ce ne sono.
$dbModN = 0;
if ($dbAdmin && is_file(dirname(__DIR__) . '/includes/moduli-sito.php')) { try { require_once dirname(__DIR__) . '/includes/moduli-sito.php'; $dbModN = moduli_sito_conta(); } catch (Throwable $e) { error_log('dashboard, moduli: ' . $e->getMessage()); } }
$dbR('moduli-sito', 'Moduli personalizzati', 'I moduli scritti apposta per questo sito: cosa fanno e se sono accesi.', true, 'griglia', $dbModN > 0);
unset($dbR);
// Le azioni: un modulo POST con il token, anche senza JavaScript. Un id che non è nel registro di questo utente non salva niente.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dbr'])) {
    verify_csrf();
    try { flash('success', dbr_azione($dbRegistro, $dbUid, is_string($_POST['dbr']) ? $_POST['dbr'] : '', is_string($_POST['riquadro'] ?? null) ? $_POST['riquadro'] : '')); }
    catch (InvalidArgumentException $e) { flash('error', $e->getMessage()); }
    catch (Throwable $e) { error_log('dashboard, riquadri: ' . $e->getMessage()); flash('error', 'Non sono riuscito a salvare la scelta: riprova.'); }
    header('Cache-Control: no-store');
    header('Location: ' . (($_POST['torna'] ?? '') === 'personalizza' ? 'index.php?personalizza=1#db-personalizza' : 'index.php'), true, 303);
    exit;
}
$dbScelte = dbr_scelte($dbUid);
$dbOn = fn(string $id): bool => isset($dbRegistro[$id]) && dbr_acceso($dbRegistro[$id], $dbScelte);
$dbX = fn(string $id): string => isset($dbRegistro[$id]) ? dbr_togli_html($dbRegistro[$id]) : '';
// Primi passi accesi a mano in un sito aggiornato (o dopo "nascondi"): la lista si calcola lo stesso.
if ($dbOn('primi-passi') && !$passi) { try { $passi = primi_passi(); } catch (Throwable $e) { error_log('dashboard, primi passi: ' . $e->getMessage()); } }
$dbPersonalizza = isset($_GET['personalizza']);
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
.db-kit,.db-passi,.db-pt{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1.1rem 1.25rem;margin-bottom:1rem}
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
.db-indietro{background:var(--errore-chiaro,#fef2f2);border:2px solid var(--errore-bordo,#b91c1c);border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:1rem;color:var(--text)}
.db-indietro h2{display:flex;align-items:center;justify-content:flex-start;text-align:left;gap:.5rem;margin:0 0 .5rem;font-size:1.2rem;color:var(--errore-testo,#b91c1c)}
.db-indietro-tit{display:inline-flex;align-items:center;gap:.5rem}
.db-indietro-icona{width:1.3em;height:1.3em;flex:none;stroke:currentColor;fill:none;stroke-width:2}
.db-indietro p{margin:.3rem 0}
.db-indietro-azioni{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:.8rem}
.db-indietro-azioni form{margin:0}
.db-ufficiale{display:flex;align-items:center;gap:.6rem;background:var(--coral-light);border:1px solid var(--border);border-radius:var(--radius);padding:.7rem 1.1rem;margin-bottom:1rem;font-size:.92rem;color:var(--text)}
.db-ufficiale svg{width:18px;height:18px;flex:none;color:var(--accento-testo)}
.db-ufficiale span{flex:1 1 auto}
.db-ufficiale a{font-weight:700;color:var(--accento-testo)}
.db-ufficiale{flex-wrap:wrap}
.db-installa{margin:0}
.db-nuova[hidden],.db-installa[hidden]{display:none}
.db-passi .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
/* 3.4.0: la dashboard a riquadri. La croce "Togli dalla dashboard" sta in alto a destra di ogni riquadro, sopra la fascia del
   titolo; il titolo lascia il posto. Solo variabili degli aspetti. */
.db-rq,.db-rq-addon>:first-child{position:relative}
.db-griglia>.db-rq{min-width:0}
.db-togli-form{position:absolute;top:.4rem;right:.45rem;margin:0;z-index:1}
.db-rq-kit>.db-togli-form{top:.55rem;right:.6rem}
.db-togli{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;padding:0;border:1px solid var(--bordo-campo);border-radius:8px;background:var(--surface);color:var(--text);cursor:pointer;line-height:1}
.db-togli:hover{border-color:var(--coral);color:var(--accento-testo)}
.db-togli:focus-visible{outline:2px solid var(--coral);outline-offset:2px}
.db-togli .ico{width:16px;height:16px}
.admin-content .db-rq>h3:first-child,.admin-content .db-rq-addon h3:first-of-type{padding-right:3rem}
.db-rq.db-passi>h2,.db-rq.db-pt>h2,.db-rq-kit .db-kit>summary{padding-right:2.8rem}
.db-personalizza-apri .ico{width:15px;height:15px;vertical-align:-2px}
.db-personalizza{width:min(640px,calc(100vw - 2rem));max-height:calc(100vh - 3rem);padding:1.2rem 1.3rem;border:1px solid var(--border);border-radius:var(--radius);background:var(--surface);color:var(--text);box-shadow:var(--ombra-grande)}
.db-personalizza:not([open]){display:none}
.db-personalizza:modal{margin:auto}
.db-personalizza::backdrop{background:var(--velo)}
.db-personalizza[open]:not(:modal){position:relative;margin:0 0 1rem;width:auto;max-height:none;box-shadow:none}
.db-pt>h2{margin-top:0}.db-pt>p{color:var(--text-muted);font-size:.9rem;max-width:780px;margin:.3rem 0 1rem}
.db-pt-azzera{margin:.8rem 0 0}
.db-azzera{width:min(820px,calc(100vw - 2rem))}
.db-azzera-testa{display:flex;gap:.9rem;align-items:flex-start;margin-bottom:.8rem}
.db-azzera-testa h2{font-size:1.15rem;margin:0 0 .2rem}.db-azzera-testa p{margin:0;color:var(--text-muted);font-size:.9rem}
.db-azzera-segno{flex:none;width:2.2rem;height:2.2rem;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:1.2rem;background:var(--errore-chiaro);color:var(--errore-testo);border:1px solid var(--errore-bordo)}
.db-azzera-colonne{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.6rem 1.4rem;font-size:.88rem}
.db-azzera-colonne ul{margin:.3rem 0 .7rem;padding-left:1.1rem}.db-azzera-colonne li{margin:.15rem 0}
.db-azzera-copia{background:var(--fondo-2);border:1px solid var(--border);border-radius:8px;padding:.5rem .7rem;margin:0;font-size:.85rem}
.db-azzera-modulo{border-top:1px solid var(--border);margin-top:.6rem;padding-top:.8rem;display:grid;gap:.6rem}
.db-azzera-campo span{display:block;font-weight:600;font-size:.88rem;margin-bottom:.25rem}
.db-azzera-campo input{width:100%;max-width:360px;box-sizing:border-box;padding:.55rem .75rem;border:1px solid var(--border);border-radius:8px;background:var(--campo);color:var(--text);font:inherit}
.db-azzera-campo input:focus{outline:none;border-color:var(--coral);box-shadow:0 0 0 3px var(--fuoco)}
.db-azzera-spunta{display:flex;gap:.5rem;align-items:flex-start;font-size:.9rem}.db-azzera-spunta input{margin-top:.2rem}
.db-personalizza-testa{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:.4rem}
.db-personalizza-testa h2{font-size:1.15rem;margin:0}
.db-personalizza-lista{list-style:none;margin:.8rem 0;padding:0;display:grid;gap:.45rem}
.db-personalizza-lista li{display:flex;justify-content:space-between;align-items:center;gap:.8rem;padding:.55rem .75rem;border:1px solid var(--border);border-radius:var(--radius)}
.db-personalizza-lista li.acceso{border-left:4px solid var(--coral)}
.db-personalizza-lista li>div{min-width:0}
.db-personalizza-lista b{font-size:.92rem}
.db-personalizza-lista small{display:block;font-size:.8rem;color:var(--text-muted);margin-top:.1rem}
.db-personalizza-lista form{margin:0;flex:none}
.db-stato{font-size:.75rem;font-weight:600;color:var(--text-muted);margin-left:.3rem;white-space:nowrap}
.db-personalizza-lista li.acceso .db-stato{color:var(--accento-testo)}
.db-personalizza-lista li.acceso .db-stato::before{content:"\2713  "}
.db-personalizza-piede{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem 1rem;padding-top:.8rem;border-top:1px solid var(--border)}
.db-personalizza-piede form{margin:0}
.db-personalizza-piede .btn[disabled]{opacity:.45;cursor:not-allowed}
.db-vuoto{font-size:.85rem;color:var(--text-muted)}
.db-nuovo{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:var(--accento-testo)}
.db-scorciatoie{display:flex;flex-wrap:wrap;gap:.5rem}
.db-scorciatoie .ico{width:15px;height:15px;vertical-align:-2px}
.db-barre{list-style:none;margin:.4rem 0 0;padding:0;display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:.35rem;align-items:end;height:120px} /* 3.16.1: mai a capo */
.db-barre li{display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;min-width:0}
.db-barra{display:block;width:100%;max-width:28px;background:var(--coral);border-radius:4px 4px 0 0;min-height:3px;flex:0 1 auto}
.db-barre b{font-size:.75rem;line-height:1.3}
.db-barre small{font-size:.68rem;color:var(--text-muted);white-space:nowrap}
@media (max-width:640px){
  .db-togli{width:44px;height:44px}
  .db-togli-form{top:.2rem;right:.25rem}
  .admin-content .db-rq>h3:first-child,.admin-content .db-rq-addon h3:first-of-type{padding-right:3.6rem;min-height:44px}
  .db-personalizza{padding:1rem}
  .db-personalizza-lista li{flex-wrap:wrap}
  .db-personalizza-lista .btn{min-height:44px}
}
</style>

<?php
/* 3.10.0 (richiesta di Danilo, 11 dicembre 2026): un sito con moduli suoi che non si aggiorna da solo (spunta "anche con i moduli"
   spenta, la partenza) e ha una versione nuova lo dice in grande, in cima alla dashboard, e non si chiude: va aggiornato quanto prima.
   Solo l'amministratore. Da quanti giorni: dallo stato degli automatici ('attesa', segnato qui la prima volta). */
$dbIndietro = null;
if ($dbAdmin && $versioneNuova && is_file(dirname(__DIR__) . '/includes/giro.php')) {
    try {
        require_once dirname(__DIR__) . '/includes/giro.php';
        require_once dirname(__DIR__) . '/includes/moduli-sito.php';
        $_iFallita = (string)agg_auto_stato()['fallita'] === (string)$versioneNuova['versione'];
        if (!agg_auto_puo_qui() || !agg_auto_attivo() || $_iFallita) {
            agg_auto_segna_attesa((string)$versioneNuova['versione']);
            $_iDal = (int)(agg_auto_stato()['attesa']['dal'] ?? time());
            $dbIndietro = ['versione' => (string)$versioneNuova['versione'], 'giorni' => max(0, intdiv(time() - $_iDal, 86400)),
                'moduli' => versione_installabile_qui() ? [] : moduli_sito_nomi(), 'fallita' => $_iFallita, 'spenti' => !agg_auto_attivo(),
                'coda' => versione_in_coda($versioneNuova)];
        }
    } catch (Throwable $e) { error_log('dashboard, sito indietro: ' . $e->getMessage()); }
    unset($_iFallita, $_iDal);
}
?>
<?php if ($dbIndietro): $_i = $dbIndietro; ?>
<section class="db-indietro" id="db-indietro" aria-labelledby="db-indietro-titolo">
  <h2 id="db-indietro-titolo"><span class="db-indietro-tit"><?= icona_svg('avviso', 'db-indietro-icona') ?><span>Il sito non è aggiornato</span></span></h2>
  <p>Questo sito ha la versione <b><?= h(cms_versione()) ?></b>; è uscita la <b><?= h($_i['versione']) ?></b><?= $_i['giorni'] > 0 ? ', ' . ($_i['giorni'] === 1 ? 'ieri' : 'da ' . $_i['giorni'] . ' giorni') : '' ?>.
  <?php if ($_i['fallita']): ?>L'aggiornamento automatico non è riuscito a installarla (il motivo è in Impostazioni &gt; Aggiornamenti).
  <?php elseif ($_i['moduli']): ?>Il sito ha <?= count($_i['moduli']) === 1 ? 'un modulo personalizzato' : count($_i['moduli']) . ' moduli personalizzati' ?> (<?= h(implode(', ', $_i['moduli'])) ?>), quindi non si aggiorna da solo.
  <?php elseif ($_i['spenti']): ?>Gli aggiornamenti automatici sono spenti.
  <?php endif; ?></p>
  <p><b>Aggiornalo quanto prima:</b> ogni versione porta correzioni, anche di sicurezza. Prima di cambiare qualcosa il pannello fa una copia del sito e, se un passo non va, rimette tutto com'era.</p>
  <div class="db-indietro-azioni">
  <?php if ($_i['coda']): ?>
    <a class="btn btn-primary" href="aggiornamenti.php">È già scaricata: apri Aggiornamenti e premi Applica ora</a>
  <?php else: ?>
    <form method="post" action="aggiornamenti.php"><?= csrf_field() ?><input type="hidden" name="action" value="<?= versione_installabile_qui() ? 'versione_installa' : 'versione_prepara' ?>"><button type="submit" class="btn btn-primary" data-conferma="<?= h(versione_installabile_qui() ? 'Installare la versione nuova adesso? Prima il pannello fa una copia di sicurezza del sito. Ci vuole circa un minuto: non chiudere la pagina.' : 'Scarico e preparo la versione nuova; poi in Aggiornamenti leggi il riepilogo e premi Applica ora.') ?>"><?= versione_installabile_qui() ? 'Aggiorna adesso' : 'Scarica e prepara l\'aggiornamento' ?></button></form>
  <?php endif; ?>
  <?php if ($_i['moduli']): ?><a class="btn btn-secondary" href="moduli-personalizzati.php">Guarda i moduli</a><?php endif; ?>
    <a class="btn btn-secondary" href="aggiornamenti.php#auto">Aggiornamenti automatici</a>
  </div>
</section>
<?php unset($_i); endif; ?>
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
  <a class="btn btn-secondary btn-sm db-personalizza-apri" id="db-personalizza-apri" href="index.php?personalizza=1#db-personalizza" data-apri-dialogo="#db-personalizza" aria-haspopup="dialog"><?= icona_svg('impostazioni', 'nav-svg') ?> Personalizza la dashboard</a>
</div>
<?php /* 3.4.0: la finestra dei riquadri. Con JavaScript si apre sopra la pagina (pannello.js, data-apri-dialogo); senza, il pulsante
   apre index.php?personalizza=1 e la finestra esce già aperta nella pagina. Ogni pulsante è un modulo vero con il token. */ ?>
<dialog class="db-personalizza" id="db-personalizza" aria-labelledby="db-personalizza-titolo"<?= $dbPersonalizza ? ' open data-apri-modale' : '' ?>>
  <div class="db-personalizza-testa">
    <h2 id="db-personalizza-titolo">Personalizza la dashboard</h2>
    <a class="btn btn-secondary btn-sm db-personalizza-chiudi" href="index.php" data-chiudi-dialogo="#db-personalizza">Chiudi</a>
  </div>
  <p class="hint">Togli i riquadri che non ti servono e aggiungi quelli che vuoi vedere. La scelta vale solo per te: gli altri utenti hanno la loro.</p>
  <ul class="db-personalizza-lista">
<?php foreach ($dbRegistro as $_dbr): $_dbAcc = dbr_acceso($_dbr, $dbScelte); ?>
    <li class="<?= $_dbAcc ? 'acceso' : 'tolto' ?>" data-riquadro="<?= h($_dbr['id']) ?>">
      <div><b><?= h($_dbr['nome']) ?></b> <span class="db-stato"><?= $_dbAcc ? 'Nella dashboard' : 'Non nella dashboard' ?></span><small><?= h($_dbr['detto']) ?></small></div>
      <form method="post" action="index.php"><?= csrf_field() ?><input type="hidden" name="dbr" value="<?= $_dbAcc ? 'togli' : 'aggiungi' ?>"><input type="hidden" name="riquadro" value="<?= h($_dbr['id']) ?>"><input type="hidden" name="torna" value="personalizza">
        <button type="submit" class="btn btn-sm <?= $_dbAcc ? 'btn-secondary' : 'btn-primary' ?>" aria-label="<?= h(($_dbAcc ? 'Togli: ' : 'Aggiungi: ') . $_dbr['nome']) ?>"><?= $_dbAcc ? 'Togli' : 'Aggiungi' ?></button></form>
    </li>
<?php endforeach; unset($_dbr, $_dbAcc); ?>
  </ul>
  <div class="db-personalizza-piede">
    <form method="post" action="index.php"><?= csrf_field() ?><input type="hidden" name="dbr" value="come_prima"><input type="hidden" name="torna" value="personalizza">
      <button type="submit" class="btn btn-secondary btn-sm" id="db-come-prima"<?= ($dbScelte['tolti'] || $dbScelte['aggiunti']) ? '' : ' disabled' ?>>Torna come prima</button></form>
    <span class="hint"><?= ($dbScelte['tolti'] || $dbScelte['aggiunti']) ? 'Rimette i riquadri di partenza, nel loro ordine.' : 'La dashboard è già quella di partenza.' ?></span>
  </div>
</dialog>

<?php if ($versioneDaControllare): /* il controllo del giorno, dopo il caricamento: la dashboard non aspetta la rete */ ?>
<script<?= nonce_attr() ?>>
fetch('aggiornamenti.php', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF': <?= json_encode(csrf_token()) ?> }, body: new URLSearchParams({ action: 'versione_controlla', _csrf: <?= json_encode(csrf_token()) ?> }) })
  .then(function (r) { return r.json(); })
  .then(function (j) { if (j.nuova) { document.getElementById('db-nuova-numero').textContent = j.versione; document.getElementById('db-nuova').hidden = false;<?= $_mcAttivo ? " document.getElementById('db-ufficiale').hidden = false;" : '' ?> var f = document.getElementById('db-installa'); if (f) f.hidden = false; } })
  .catch(function () {});
</script>
<?php endif; ?>

<?php if ($kitProva && $dbOn('tipo-sito')): $kitNome = $kitTutti[$kitProva['kit']]['nome'] ?? $kitProva['kit']; ?>
<div class="db-rq db-rq-kit" id="rq-tipo-sito"><?= $dbX('tipo-sito') ?>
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
<?php if ($azzeraPuo): ?>
  <p class="db-pt-azzera"><button type="button" class="btn btn-danger btn-sm" data-apri-dialogo="#db-azzera" aria-haspopup="dialog">Elimina tutte le personalizzazioni</button></p>
<?php endif; ?>
</details>
</div>
<?php endif; ?>

<?php if ($partenzaTutti && $dbOn('sito-partenza')): ?>
<section class="db-rq db-pt" id="sito-partenza" aria-labelledby="sito-partenza-titolo"><?= $dbX('sito-partenza') ?>
  <h2 id="sito-partenza-titolo">Sito di partenza</h2>
  <p>Vuoi partire da un sito già pronto? Scegline uno: il pannello crea le sue pagine, i suoi articoli e il suo menu <b>in bozza</b>. Il sito pubblico non cambia finché non pubblichi tu, una pagina alla volta. Le pagine che hai già restano come sono.</p>
  <div class="db-kit-carte">
<?php foreach ($partenzaTutti as $kid => $k): ?>
<?php if ($kid === 'su-misura'): ?>
    <div class="db-kit-carta">
      <a href="sito-su-misura.php" class="db-kit-link" data-kit="su-misura">
        <span class="db-kit-disegno db-k-su-misura" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b><?= h($k['nome']) ?></b><small><?= h($k['descrizione']) ?> Le pagine arrivano in bozza.</small>
      </a>
    </div>
<?php continue; endif; ?>
    <form method="post" action="tipo-sito.php" class="db-kit-carta" data-conferma="<?= h('Il pannello crea in bozza le pagine, gli articoli e il menu del sito ' . $k['nome'] . '. Il sito pubblico non cambia: le pubblichi tu quando sono pronte. Le pagine che hai già restano.') ?>" data-conferma-ok="Carica in bozza">
      <?= csrf_field() ?><input type="hidden" name="azione" value="carica"><input type="hidden" name="kit" value="<?= h($kid) ?>">
      <button type="submit" data-kit="<?= h($kid) ?>">
        <span class="db-kit-disegno db-k-<?= h($kid) ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b><?= h($k['nome']) ?></b><small><?= h($k['descrizione']) ?></small>
      </button>
    </form>
<?php endforeach; ?>
  </div>
<?php if ($azzeraPuo): ?>
  <div class="db-kit-piede">
    <span>Vuoi ricominciare da capo? Il sito torna come appena installato: resta solo il tuo utente.</span>
    <button type="button" class="btn btn-danger btn-sm" id="db-azzera-apri" data-apri-dialogo="#db-azzera" aria-haspopup="dialog">Elimina tutte le personalizzazioni</button>
  </div>
<?php endif; ?>
</section>
<?php endif; ?>

<?php if ($azzeraPuo && ($partenzaTutti || $kitProva)): /* 3.12.0: la finestra di conferma, come quelle di Windows: cosa si toglie, cosa resta, password e spunta */ ?>
<dialog class="db-personalizza db-azzera" id="db-azzera" role="alertdialog" aria-labelledby="db-azzera-titolo" aria-describedby="db-azzera-detto">
  <div class="db-azzera-testa">
    <span class="db-azzera-segno" aria-hidden="true">!</span>
    <div><h2 id="db-azzera-titolo">Elimina tutte le personalizzazioni</h2>
    <p id="db-azzera-detto">Il sito torna come appena installato. È un'operazione grande: leggi cosa succede prima di confermare.</p></div>
  </div>
  <div class="db-azzera-colonne">
    <div><b>Cosa viene tolto</b>
      <ul>
        <li>tutte le pagine e tutti gli articoli, con categorie, tag e cestino</li>
        <li>menu, header, footer, popup e il riquadro in fondo agli articoli</li>
        <li>lo stile del sito e il tema attivo (i temi restano installati, nessuno acceso)</li>
        <li>tutti i media: foto, video e file caricati</li>
        <li>i form e le richieste arrivate</li>
        <li>la newsletter: contatti, liste, campagne, automazioni e modelli</li>
        <li>gli altri utenti, amministratori e redattori</li>
        <li>tutte le impostazioni: SEO, email, social, integrazioni e chiavi</li>
        <li>gli addon: si spengono e i loro dati si cancellano (prenotazioni, eventi, CRM, negozio, corsi...)</li>
        <li>le versioni dell'editor, il palinsesto e le statistiche</li>
      </ul>
    </div>
    <div><b>Cosa resta</b>
      <ul>
        <li>il tuo utente, con la tua password e il secondo fattore</li>
        <li>nome, descrizione e indirizzo del sito</li>
        <li>la licenza e il collegamento alla console</li>
        <li>gli aggiornamenti automatici</li>
        <li>il registro della sicurezza</li>
        <li>le copie del sito</li>
      </ul>
      <b>Dopo</b>
      <ul><li>una home bianca con il nome del sito, il menu con la sola Home, header e footer di partenza</li></ul>
      <p class="db-azzera-copia">Prima di togliere qualcosa il pannello fa una copia di tutto il sito. Se cambi idea la rimetti da Impostazioni, Copia del sito.</p>
    </div>
  </div>
  <form method="post" action="tipo-sito.php" class="db-azzera-modulo">
    <?= csrf_field() ?><input type="hidden" name="azione" value="azzera">
    <label class="db-azzera-campo" for="db-azzera-password"><span>La tua password, per confermare</span>
      <input type="password" id="db-azzera-password" name="password_admin" autocomplete="current-password" required></label>
    <label class="db-azzera-spunta"><input type="checkbox" name="capito" value="1" id="db-azzera-capito" required> Ho capito: pagine, articoli, media, contatti e impostazioni si cancellano.</label>
    <div class="pn-conferma-azioni"><button type="button" class="btn btn-secondary" data-chiudi-dialogo="#db-azzera">Annulla</button>
      <button type="submit" class="btn btn-pericolo" id="db-azzera-conferma">Elimina tutto</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($passi && $dbOn('primi-passi')): $fatti = count(array_filter($passi, fn($x) => $x['fatto'])); ?>
<section class="db-passi db-rq" id="primi-passi" aria-labelledby="primi-passi-titolo">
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
<?php if ($fatti === count($passi) && $dbPassiPartenza): /* acceso a mano (sito aggiornato o già nascosto): si toglie con la croce */ ?>
  <div class="db-passi-fine"><form method="post" action="tipo-sito.php"><?= csrf_field() ?><input type="hidden" name="azione" value="nascondi_passi"><button type="submit" class="btn btn-secondary btn-sm">Tutto fatto: nascondi</button></form></div>
<?php endif; ?>
<?= $dbX('primi-passi') ?>
</section>
<?php endif; ?>

<?php if ($avvisi): ?>
<div class="db-avvisi">
  <?php foreach ($avvisi as $_av): [$t, $l] = $_av; /* 2.69.0: terzo elemento facoltativo, il nome del link (Sblocca) */ ?><div>⚠ <?= h($t) ?> <a href="<?= h($l) ?>"><?= h((string)($_av[2] ?? 'Apri')) ?></a></div><?php endforeach; ?>
</div>
<?php endif; ?>

<?php
// 2.49.0: i riquadri degli addon in cima alla dashboard (calcolati prima dell'intestazione, in $dbAddon). 3.4.0: ognuno con la croce,
// messa dopo il suo primo titolo (dentro la scatola dell'addon, che diventa il riferimento della posizione).
foreach ($dbAddon as $_dba) {
    if (!$dbOn($_dba['id'])) continue;
    $_dbh = preg_replace('~</h[1-4]>~i', '$0' . $dbX($_dba['id']), $_dba['html'], 1, $_dbc);
    echo '<div class="db-rq-addon' . ($_dbc ? '' : ' db-rq') . '" id="rq-' . h($_dba['id']) . '">' . ($_dbc ? $_dbh : $_dba['html'] . $dbX($_dba['id'])) . '</div>';
}
unset($_dba, $_dbh, $_dbc);
?>
<div class="db-griglia">
<?php // 2.66.0: le tre cose da fare del controllo settimanale (includes/seo-audit.php), solo per l'amministratore e solo se c'è un controllo
if ($_sa && $dbOn('settimana')): $_saf = seo_audit_da_fare($_sa); ?>
  <div class="db-scatola db-rq" id="db-settimana">
    <h3>Il tuo sito questa settimana <a href="seo-audit.php">tutto</a></h3>
    <?php if (!$_saf): ?><p class="sa-ok" style="font-size:.88rem">Tutto a posto: niente da fare questa settimana.</p>
    <?php else: ?><ol class="sa-voci"><?php foreach ($_saf as $_v): ?><li><b class="<?= $_v['liv'] === 'ko' ? 'sa-no' : 'sa-att' ?>"><?= h($_v['titolo']) ?></b><?= h($_v['testo']) ?><?php if ($_v['link'] !== ''): ?> <a href="<?= h($_v['link']) ?>">Apri</a><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?>
    <p class="hint" style="margin-top:.4rem">Controllo del <?= h(date('d/m/Y', strtotime((string)$_sa['quando']))) ?>.</p>
    <?= $dbX('settimana') ?>
  </div>
<?php endif; unset($_sa, $_saf, $_v); ?>
<?php // 3.16.0: l'accessibilità (admin/accessibilita.php): il punteggio e, se è peggiorato dal controllo prima, l'avviso.
if ($_acc && $dbOn('accessibilita')): $_accP = function_exists('acc_peggiorato') ? acc_peggiorato($_acc, $_accPrima) : ''; ?>
  <div class="db-scatola db-rq" id="db-accessibilita">
    <h3>Accessibilità <a href="accessibilita.php">tutto</a></h3>
    <?php if ($_accP !== ''): ?><p class="sa-no" id="db-acc-peggio" style="font-size:.88rem"><b>È peggiorata.</b> <?= h($_accP) ?> <a href="accessibilita.php#acc-problemi">Guarda cosa sistemare</a></p><?php endif; ?>
    <div class="db-numeri">
      <div><b><?= (int)$_acc['punteggio'] ?></b><span>su 100</span></div>
      <div><b><?= (int)$_acc['seri'] ?></b><span>problemi seri</span></div>
      <div><b><?= (int)$_acc['medi'] ?></b><span>da sistemare</span></div>
    </div>
    <p class="hint" style="margin-top:.4rem">Controllo del <?= h(date('d/m/Y', strtotime((string)$_acc['quando']))) ?>.</p>
    <?= $dbX('accessibilita') ?>
  </div>
<?php endif; unset($_acc, $_accPrima, $_accP); ?>
<?php if ($dbOn('contenuti')): ?>
  <div class="db-scatola db-rq" id="rq-contenuti">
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
    <?= $dbX('contenuti') ?>
  </div>
<?php endif; ?>

<?php if ($dbAdmin): ?>
<?php if ($dbOn('newsletter')): ?>
  <div class="db-scatola db-rq" id="rq-newsletter">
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
    <?= $dbX('newsletter') ?>
  </div>
<?php endif; ?>

<?php if ($dbOn('richieste')): ?>
  <div class="db-scatola db-rq" id="rq-richieste">
    <h3>Richieste e form <a href="form-submissions.php">vedi</a></h3>
    <div class="db-numeri">
      <div><b><?= $inviiSettimana ?></b><span>form, 7 giorni</span></div>
<?php foreach ($numeriModuli as $nm): ?>      <div><b><?= h((string)($nm['valore'] ?? '')) ?></b><span><?= h((string)($nm['etichetta'] ?? '')) ?></span></div>
<?php endforeach; ?>
    </div>
    <?= $dbX('richieste') ?>
  </div>
<?php endif; ?>

<?php endif; ?>
<?php if ($dbOn('ultime-modifiche')): ?>
  <div class="db-scatola db-rq" id="rq-ultime-modifiche">
    <h3>Ultime modifiche</h3>
    <ul class="db-lista">
      <?php foreach ($ultimi as $u): ?><li><a href="contenuto.php?tipo=articoli&amp;id=<?= $u['id'] ?>"><?= h($u['title']) ?></a><small><?= h(substr((string)$u['updated_at'], 0, 16)) ?></small></li><?php endforeach; ?>
    </ul>
    <?= $dbX('ultime-modifiche') ?>
  </div>
<?php endif; ?>

<?php if ($dbAdmin && $dbOn('sistema')): ?>
  <div class="db-scatola db-rq" id="rq-sistema">
    <h3>Sistema <a href="cron-log.php">log</a></h3>
    <ul class="db-lista">
      <li><span>Cron del mattino</span><small><?= $cronUltimo ? date('d/m/Y H:i', $cronUltimo) : 'mai girato' ?></small></li>
      <li><span>Cron della newsletter</span><small><?= is_file($nlLog) ? date('d/m/Y H:i', filemtime($nlLog)) : 'mai girato' ?></small></li>
      <li><span>Pacchetti da applicare</span><small><?= $pacchettiAttesa ?></small></li>
      <li><span>Posta</span><small><?= ($smtpCfg = posta_config()) ? 'SMTP ' . h((string)$smtpCfg['host']) : 'mail() di PHP' ?></small></li>
    </ul>
    <?= $dbX('sistema') ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/dashboard-nuovi.php'; /* 3.4.0: i riquadri da aggiungere, ognuno solo se acceso */ ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
