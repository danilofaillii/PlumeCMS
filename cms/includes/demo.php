<?php
/**
 * 3.16.0: la demo di plumeCMS ("Provalo senza installarlo", richiesta di Danilo del 21 dicembre 2026).
 *
 * Un'installazione normale di plumeCMS diventa la demo con una riga nel suo includes/config.local.php:
 *     define('CMS_DEMO', true);
 * Senza quella riga questo file non si carica nemmeno (includes/config.php) e ogni sito esce identico a prima.
 *
 * Cosa fa la demo (manuale tecnico, capitolo 105):
 *  - "Entra nella demo": nella pagina di accesso del pannello un pulsante fa entrare chiunque come l'utente "demo"
 *    (amministratore, senza password da mostrare), con il token CSRF, il controllo dell'origine e al massimo
 *    DEMO_ENTRATE_MAX entrate ogni 10 minuti per IP. La sessione porta il segno 'demo_ospite' e il numero del giro;
 *  - i limiti, sul server: le azioni elencate in demo_regole() rispondono "Nella demo questa funzione è spenta: nel tuo sito
 *    funziona" (pagine: avviso e ritorno alla pagina; API: JSON 403), i caricamenti sono solo immagini fino a 2 MB (e i CSV
 *    dei contatti), con un tetto per tutta la cartella uploads/; email e chiamate verso servizi esterni non partono mai, per
 *    nessuno (ogni funzione di rete del CMS guarda cms_demo(): le email finiscono solo nel registro della posta);
 *  - la barra in cima al pannello con l'ora dell'azzeramento, la barra sottile sul sito pubblico, noindex dappertutto
 *    (X-Robots-Tag da includes/config.php, meta robots nelle pagine, robots.txt chiuso), niente pagine pronte;
 *  - il ritorno come nuovo: lo stato della demo (database del prefisso e cartella uploads/, più l'elenco dei temi) si fissa
 *    una volta (pannello, Impostazioni > Demo, solo per chi è entrato con la password vera; oppure
 *    php tools/demo-stato.php <cartella del CMS> fissa) e ogni ora, allo scoccare dell'ora, il sito torna così: dal cron
 *    della newsletter (ogni 5 minuti), dalle visite al sito (dopo aver mandato la pagina) e dal pannello. Il database
 *    torna con il motore del ripristino sicuro delle copie (tabelle di appoggio e una RENAME sola, includes/copia-sito.php):
 *    il sito risponde sempre, mai a metà. Dopo l'azzeramento le sessioni dei visitatori finiscono (il numero del giro
 *    nella sessione non è più quello del file) e si rientra con il pulsante.
 *
 * Lo stato sta in aggiornamenti/demo/ (vietata al web come tutto aggiornamenti/): stato.json, stato.sql.gz, file/uploads/,
 * giro.json (ultimo azzeramento, numero del giro, pausa), registro.log.
 */

const DEMO_SPENTO = 'Nella demo questa funzione è spenta: nel tuo sito funziona.';
const DEMO_UTENTE = 'demo';
const DEMO_ENTRATE_MAX = 20;            // entrate con il pulsante per IP ogni 10 minuti
const DEMO_FOTO_MAX = 2097152;          // 2 MB per file caricato
const DEMO_UPLOADS_MAX = 157286400;     // 150 MB per tutta la cartella uploads/
const DEMO_SCARICA = 'https://plumecms.it/scarica/';
const DEMO_FOTO_EST = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
const DEMO_RIMANDA_ORE = 2;

function demo_dir(): string {
    $d = (function_exists('agg_dir') ? agg_dir() : cms_radice() . '/aggiornamenti') . '/demo';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

/**
 * L'ora della demo. Per le prove: CMS_DEMO_ADESSO nel config (un numero, secondi dal 1970, o una data che strtotime capisce),
 * oppure, con define('CMS_DEMO_PROVA', true), il file aggiornamenti/demo/adesso.txt (si cambia senza toccare il config).
 */
function demo_adesso(): int {
    if (defined('CMS_DEMO_PROVA') && CMS_DEMO_PROVA === true) {
        $f = demo_dir() . '/adesso.txt';
        if (is_file($f)) { $v = trim((string)@file_get_contents($f)); if ($v !== '') return ctype_digit($v) ? (int)$v : ((int)strtotime($v) ?: time()); }
    }
    if (defined('CMS_DEMO_ADESSO')) {
        $v = CMS_DEMO_ADESSO;
        if (is_int($v)) return $v;
        if (is_string($v) && $v !== '') return ctype_digit($v) ? (int)$v : ((int)strtotime($v) ?: time());
    }
    return time();
}

function demo_json_leggi(string $nome): array {
    $j = json_decode((string)@file_get_contents(demo_dir() . '/' . $nome), true);
    return is_array($j) ? $j : [];
}

function demo_json_scrivi(string $nome, array $v): bool {
    $f = demo_dir() . '/' . $nome;
    $tmp = $f . '.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
    return @rename($tmp, $f);
}

/** Lo stato fissato: [] se non c'è ancora (la demo allora non si azzera). */
function demo_stato(): array {
    $s = demo_json_leggi('stato.json');
    return (!empty($s['fissato']) && is_file(demo_dir() . '/stato.sql.gz')) ? $s : [];
}

/** Il giro degli azzeramenti: ['ultimo' => ts, 'n' => numero, 'riprova' => ts, 'pausa_fino' => ts, 'errore' => testo]. */
function demo_giro(): array {
    return demo_json_leggi('giro.json');
}

function demo_giro_n(): int {
    return (int)(demo_giro()['n'] ?? 0);
}

/** Inizio dell'ora che contiene $t (ora del sito). */
function demo_ora_piena(int $t): int {
    return (int)strtotime(date('Y-m-d H:00:00', $t));
}

/** Quando la demo torna come nuova (0 se lo stato non è fissato). */
function demo_prossimo(): int {
    $s = demo_stato();
    if (!$s) return 0;
    $g = demo_giro();
    $base = max((int)($g['ultimo'] ?? 0), (int)$s['fissato']);
    $p = demo_ora_piena($base) + 3600;
    if (!empty($g['riprova']) && (int)$g['riprova'] < $p) $p = (int)$g['riprova'];
    return max($p, (int)($g['pausa_fino'] ?? 0));
}

function demo_dovuto(): bool {
    $p = demo_prossimo();
    return $p > 0 && demo_adesso() >= $p;
}

function demo_registro(string $riga): void {
    if (function_exists('demo_eventi')) demo_eventi('azzeramento', $riga); // 3.16.2: anche nel registro dettagliato
    $f = demo_dir() . '/registro.log';
    $righe = is_file($f) ? array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: [], -199) : [];
    $righe[] = date('Y-m-d H:i:s', demo_adesso()) . ' ' . str_replace(["\r", "\n"], ' ', $riga);
    @file_put_contents($f, implode("\n", $righe) . "\n", LOCK_EX);
}

function demo_registro_righe(int $n = 20): array {
    $f = demo_dir() . '/registro.log';
    return is_file($f) ? array_reverse(array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: [], -$n)) : [];
}

// ------------------------------------------------------------
// Chi è dentro
// ------------------------------------------------------------

/** La sessione del pannello è di un visitatore entrato con il pulsante "Entra nella demo"? */
function demo_ospite(): bool {
    return cms_demo() && !empty($_SESSION['admin_user_id']) && !empty($_SESSION['demo_ospite']);
}

/** Chi è entrato nel pannello della demo con nome e password veri (Danilo): vede Impostazioni > Demo. */
function demo_admin_vero(): bool {
    return cms_demo() && !empty($_SESSION['admin_user_id']) && empty($_SESSION['demo_ospite']) && ($_SESSION['admin_role'] ?? '') === 'admin';
}

/** L'utente "demo" (amministratore, password a caso che nessuno conosce): lo crea se manca. Ritorna la riga. */
function demo_utente(): array {
    sicurezza_schema();
    $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE username = ?');
    $st->execute([DEMO_UTENTE]);
    $u = $st->fetch();
    if ($u) {
        if (($u['role'] ?? '') !== 'admin') db()->prepare('UPDATE ' . tbl('users') . " SET role = 'admin' WHERE id = ?")->execute([(int)$u['id']]);
        return $u;
    }
    db()->prepare('INSERT INTO ' . tbl('users') . " (username, email, password_hash, display_name, role) VALUES (?, ?, ?, ?, 'admin')")
        ->execute([DEMO_UTENTE, 'demo@demo.invalid', sicurezza_password_hash(bin2hex(random_bytes(24))), 'Visitatore della demo']);
    $st->execute([DEMO_UTENTE]);
    return (array)$st->fetch();
}

/**
 * Il POST del pulsante "Entra nella demo" (admin/login.php). Ritorna il messaggio d'errore, oppure entra e porta a $dopo.
 * Token CSRF della sessione, origine della richiesta, limite per IP; poi una sessione normale del pannello con il segno del giro.
 */
function demo_entra_post(string $dopo): string {
    if (!sicurezza_origine_ok() || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['_csrf'] ?? ''))) {
        sicurezza_log('csrf_rifiutato', DEMO_UTENTE, 0, 'login.php: entra nella demo');
        return 'La pagina era scaduta: premi di nuovo "Entra nella demo".';
    }
    if (!sicurezza_limite('demo-entra:' . sicurezza_ip(), DEMO_ENTRATE_MAX, 600)) {
        sicurezza_log('login_bloccato', DEMO_UTENTE, 0, 'troppe entrate nella demo dallo stesso IP');
        if (function_exists('demo_eventi')) demo_eventi('limite', 'troppe entrate nella demo dallo stesso indirizzo');
        return 'Troppe entrate nella demo da questo indirizzo: riprova fra qualche minuto.';
    }
    // 3.16.2: anche un tetto per tutti insieme (tanti indirizzi diversi non riempiono le sessioni).
    if (defined('DEMO_ENTRATE_TUTTE') && !sicurezza_limite('demo-entra-tutti', DEMO_ENTRATE_TUTTE, 600)) {
        if (function_exists('demo_eventi') && demo_una_volta('entrate-tutte', 60)) demo_eventi('limite', 'troppe entrate nella demo da tutti gli indirizzi insieme');
        return 'In questo momento la demo è molto usata: riprova fra qualche minuto.';
    }
    try { demo_se_dovuto('accesso'); } catch (Throwable $e) { error_log('demo: ' . $e->getMessage()); }
    $u = demo_utente();
    session_regenerate_id(true);
    $_SESSION = ['admin_user_id' => (int)$u['id'], 'admin_username' => (string)$u['username'], 'admin_role' => 'admin', 'demo_ospite' => 1, 'demo_giro' => demo_giro_n()];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['sic'] = ['creata' => time(), 'ultimo' => time(), 'epoca' => (int)($u['sessione_epoca'] ?? 0), 'ip' => sicurezza_ip(), 'scritto' => time()];
    try {
        db()->prepare('INSERT INTO ' . tbl('sicurezza_sessioni') . ' (sid, utente_id, ip, user_agent, creata, ultimo) VALUES (?,?,?,?,NOW(),NOW())')
            ->execute([hash('sha256', session_id()), (int)$u['id'], sicurezza_ip(), sicurezza_user_agent()]);
    } catch (Throwable $e) { error_log('demo: sessione: ' . $e->getMessage()); }
    sicurezza_log('login', DEMO_UTENTE, (int)$u['id'], 'entrato nella demo con il pulsante');
    if (function_exists('demo_eventi')) demo_eventi('entrata', 'entrato con il pulsante, giro ' . demo_giro_n() . ', ' . mb_substr(sicurezza_user_agent(), 0, 120));
    header('Cache-Control: no-store');
    header('Location: ' . $dopo, true, 303);
    exit;
}

/** Il riquadro del pulsante nella pagina di accesso (prima di nome e password). */
function demo_login_riquadro(): string {
    $pronto = isset($_GET['demo']);
    $p = demo_prossimo();
    return '<div class="demo-entra" id="demo-entra">'
        . '<p class="demo-entra-testo">Questa è la demo di ' . htmlspecialchars(CMS_NOME) . ': entra senza password, prova tutto quello che vuoi. '
        . ($p > 0 ? 'Si azzera da sola ogni ora (la prossima alle ' . date('H:i', $p) . ').' : 'Si azzera da sola ogni ora.') . '</p>'
        . '<form method="post"><input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token()) . '"><input type="hidden" name="demo_entra" value="1">'
        . '<button type="submit" class="btn demo-entra-btn"' . ($pronto ? ' autofocus' : '') . '>Entra nella demo</button></form>'
        . '<p class="demo-entra-sotto">Hai la password del sito? Entra qui sotto con nome e password.</p>'
        . '</div>';
}

// ------------------------------------------------------------
// Cosa si spegne
// ------------------------------------------------------------

/**
 * Le regole dei visitatori della demo, pagina per pagina del pannello. Valore:
 *  - una stringa: ogni POST di quella pagina è spento (la stringa dice cosa);
 *  - un array ['campo' => [valore => cosa, '*prefisso' => cosa]]: spento solo il POST con quel valore del campo.
 * Le pagine degli addon (addon-pagina.php?a=<addon>) stanno in demo_regole_addon(). Il manuale tecnico (capitolo 105) le
 * elenca una per una. Le chiamate verso servizi esterni (email, webhook, AI, Google, IndexNow...) sono spente anche nel
 * motore, per chiunque: queste regole dicono prima, in parole, che la funzione è spenta.
 */
function demo_regole(): array {
    $temi = 'Caricare, rinominare o cancellare i temi';
    $google = 'I collegamenti con Google, Bing e IndexNow';
    return [
        'aggiornamenti.php' => 'Gli aggiornamenti, Installa ora e gli aggiornamenti automatici',
        'cambia-db.php' => 'Cambia database',
        'sql-lettura.php' => 'Il database in sola lettura',
        'copia-sito.php' => 'La copia del sito e il ripristino',
        'utenti.php' => 'La gestione degli utenti e delle password',
        'password.php' => 'La gestione degli utenti e delle password',
        'hubble.php' => 'Il collegamento a Hubble',
        'moduli-personalizzati.php' => 'I moduli personalizzati',
        'integrazioni.php' => 'Le chiavi API e gli avvisi verso altri programmi',
        'integrazioni-registro.php' => 'Le chiavi API e gli avvisi verso altri programmi',
        'licenze.php' => 'Le licenze',
        'sicurezza.php' => 'Le impostazioni di sicurezza',
        'controlla-server.php' => 'Controlla il server',
        'consegna.php' => 'La consegna delle email',
        'seo-velocita.php' => 'La misura della velocità con Google',
        'nucleo-ai.php' => 'Il collegamento a un servizio di AI',
        'scaricabili.php' => 'Il caricamento dei file da scaricare (Download)',
        'pulizia.php' => 'La pulizia dei file e del database del server',
        'demo.php' => 'La gestione della demo',
        'account.php' => ['azione' => ['*' => 'Il secondo fattore e i dispositivi del tuo accesso', 'aspetto' => '']],
        'tipo-sito.php' => ['azione' => ['azzera' => 'Elimina tutte le personalizzazioni']],
        'temi.php' => ['azione' => ['carica' => $temi, 'elimina' => $temi]],
        'editor-temi.php' => ['azione' => ['importa' => $temi, 'elimina' => $temi, 'rinomina' => $temi]],
        'impostazioni.php' => ['action' => ['save_posta' => 'La configurazione della posta', 'prova_posta' => 'La configurazione della posta', 'save_indirizzo' => 'Il cambio dell\'indirizzo del sito']],
        'seo.php' => ['azione' => ['*google_' => $google, '*bing_' => $google, '*indexnow_' => $google, '*ispeziona' => $google, 'prestazioni_aggiorna' => $google, 'gsc_storico' => $google, 'salva_google' => $google, 'salva_indexnow' => $google]],
        'seo-api.php' => ['azione' => ['sedi_cerca' => 'La ricerca dell\'indirizzo sulla mappa']],
        'velocita.php' => ['azione' => ['caratteri_scarica' => 'Lo scaricamento dei caratteri']],
        'addon.php' => ['addon' => ['ai-collegate' => 'Collegare un\'AI al sito', 'copia-altrove' => 'La copia del sito su un altro server', 'hubble' => 'Il collegamento a Hubble']],
    ];
}

/** Gli addon le cui pagine del pannello non accettano POST dai visitatori della demo. */
function demo_regole_addon(): array {
    return ['ai-collegate' => 'Collegare un\'AI al sito', 'copia-altrove' => 'La copia del sito su un altro server', 'hubble' => 'Il collegamento a Hubble'];
}

/** Cosa è spento per questa richiesta POST ('' = si può). */
function demo_post_spento(string $pagina, array $get, array $post): string {
    $r = demo_regole()[$pagina] ?? null;
    if (is_string($r)) return $r;
    if (is_array($r)) {
        foreach ($r as $campo => $valori) {
            $v = is_string($post[$campo] ?? null) ? $post[$campo] : '';
            if (array_key_exists($v, $valori) && $v !== '*') return (string)$valori[$v];
            foreach ($valori as $k => $cosa) if ($k !== '*' && str_starts_with((string)$k, '*') && $v !== '' && str_starts_with($v, substr((string)$k, 1))) return (string)$cosa;
            if (isset($valori['*'])) return (string)$valori['*'];
        }
    }
    if ($pagina === 'addon-pagina.php') {
        $a = is_string($get['a'] ?? null) ? $get['a'] : '';
        if (isset(demo_regole_addon()[$a])) return demo_regole_addon()[$a];
    }
    return '';
}

/** Il peso della cartella uploads/ (per il tetto della demo). */
function demo_peso_uploads(): int {
    $tot = 0;
    $d = cms_uploads_dir();
    if (!is_dir($d)) return 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile()) $tot += (int)$f->getSize();
    return $tot;
}

/** I file caricati in questa richiesta, appiattiti: [[nome, tmp, peso, errore], ...]. */
function demo_file_caricati(array $files): array {
    $out = [];
    $giu = function ($n, $t, $s, $e) use (&$giu, &$out): void {
        if (is_array($n)) { foreach ($n as $k => $x) $giu($x, $t[$k] ?? '', $s[$k] ?? 0, $e[$k] ?? 4); return; }
        if ((int)$e === UPLOAD_ERR_NO_FILE || (string)$n === '') return;
        $out[] = [(string)$n, (string)$t, (int)$s, (int)$e];
    };
    foreach ($files as $f) if (is_array($f)) $giu($f['name'] ?? '', $f['tmp_name'] ?? '', $f['size'] ?? 0, $f['error'] ?? 4);
    return $out;
}

/** I file caricati vanno bene nella demo? '' se sì, altrimenti il perché. */
function demo_caricamento_spento(string $pagina, array $files): string {
    if (!empty($GLOBALS['demo_file_controllati'])) return ''; // 3.16.2: li ha già controllati (e contati) la guardia
    $caricati = demo_file_caricati($files);
    if (!$caricati) return '';
    $csv = $pagina === 'newsletter-importa.php';
    $tot = 0;
    foreach ($caricati as [$nome, $tmp, $peso]) {
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if ($peso > DEMO_FOTO_MAX || ($tmp !== '' && is_file($tmp) && filesize($tmp) > DEMO_FOTO_MAX)) return 'Nella demo si caricano file fino a 2 MB l\'uno: nel tuo sito il limite lo decidi tu.';
        if ($csv && in_array($ext, ['csv', 'txt', 'xlsx'], true)) { $tot += $peso; continue; }
        $img = in_array($ext, DEMO_FOTO_EST, true) && $tmp !== '' && is_file($tmp) && @getimagesize($tmp) !== false;
        if (!$img) return 'Nella demo si caricano solo immagini (JPG, PNG, WebP, GIF): nel tuo sito puoi caricare anche video, PDF e altri file.';
        $tot += $peso;
    }
    if (demo_peso_uploads() + $tot > DEMO_UPLOADS_MAX) return 'La demo ha già molte immagini caricate: aspetta il prossimo azzeramento (ogni ora) per caricarne altre.';
    return '';
}

/**
 * 3.16.2: le pagine del pannello che un visitatore non apre nemmeno in lettura: mostrano indirizzi IP, registri, percorsi del
 * server o dati del database.
 */
function demo_regole_lettura(): array {
    return [
        'sicurezza.php' => 'I registri della sicurezza',
        'integrazioni-registro.php' => 'Il registro dei collegamenti',
        'sql-lettura.php' => 'Il database in sola lettura',
        'controlla-server.php' => 'Controlla il server',
        'cambia-db.php' => 'Cambia database',
        'cron-log.php' => 'Il registro del cron',
        'copia-sito.php' => 'La copia del sito e il ripristino',
    ];
}

/** 3.16.2: gli utenti che i visitatori non vedono nell'elenco: il primo utente del sito (chi ha installato la demo). */
function demo_utenti_nascosti(): array {
    if (!demo_ospite()) return [];
    try {
        $id = (int)db()->query('SELECT MIN(id) FROM ' . tbl('users') . ' WHERE username <> ' . db()->quote(DEMO_UTENTE))->fetchColumn();
        return $id > 0 ? [$id] : [];
    } catch (Throwable $e) { return []; }
}

/** Risponde "spento": JSON alle chiamate API, avviso e ritorno alla pagina per i moduli. */
function demo_rispondi_spento(string $cosa, string $testo = ''): never {
    $msg = $testo !== '' ? $testo : (($cosa !== '' ? $cosa . ': ' : '') . lcfirst(DEMO_SPENTO));
    $pagina = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (function_exists('demo_eventi')) demo_eventi('spento', $pagina . ': ' . ($cosa !== '' ? $cosa : $msg));
    try { sicurezza_log('demo_spento', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), $pagina . ': ' . $cosa); } catch (Throwable $e) {}
    header('Cache-Control: no-store');
    $json = str_ends_with($pagina, '-api.php') || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    if ($json) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'demo' => true, 'errore' => $msg, 'messaggio' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION['flash'][] = ['type' => 'error', 'msg' => $msg];
    $torna = (string)($_SERVER['REQUEST_URI'] ?? '');
    if ($torna === '' || $torna[0] !== '/' || str_starts_with($torna, '//')) $torna = 'index.php';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $torna = 'index.php'; // una pagina chiusa anche in GET: mai rimandare a sé stessa
    http_response_code(303);
    header('Location: ' . $torna);
    exit;
}

/**
 * Da require_login() (admin/includes/auth.php), in ogni pagina del pannello. Prima l'azzeramento se è l'ora; poi, per i
 * visitatori: fuori se la demo si è azzerata dopo che sono entrati, e i limiti sui POST e sui caricamenti.
 */
function demo_pannello(): void {
    try { demo_se_dovuto('pannello'); } catch (Throwable $e) { error_log('demo: ' . $e->getMessage()); }
    if (!demo_ospite()) return;
    if ((int)($_SESSION['demo_giro'] ?? -1) !== demo_giro_n()) {
        sicurezza_sessione_chiudi('sessione_scaduta');
        if (function_exists('auth_rifiuta')) auth_rifiuta('login.php?motivo=demo&demo=1');
        header('Location: login.php?motivo=demo&demo=1');
        exit;
    }
    $pagina = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($pagina === 'demo.php') demo_rispondi_spento(demo_regole()['demo.php']);
    if (isset(demo_regole_lettura()[$pagina])) demo_rispondi_spento(demo_regole_lettura()[$pagina]);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    $cosa = demo_post_spento($pagina, $_GET, $_POST);
    if ($cosa !== '') demo_rispondi_spento($cosa);
    $car = demo_caricamento_spento($pagina, $_FILES);
    if ($car !== '') demo_rispondi_spento('caricamento', $car);
}

// ------------------------------------------------------------
// Le barre
// ------------------------------------------------------------

/** La barra in cima a ogni pagina del pannello della demo (admin/includes/admin-header.php). */
function demo_barra_pannello(string $qui): string {
    $p = demo_prossimo();
    $ora = $p > 0 ? date('H:i', $p) : '';
    $css = '<link rel="stylesheet" href="' . (function_exists('pannello_file') ? pannello_file('assets/css/demo.css') : 'assets/css/demo.css') . '">'
        . '<script src="' . (function_exists('pannello_file') ? pannello_file('assets/demo.js') : 'assets/demo.js') . '" defer></script>';
    $pagina = basename((string)parse_url($qui, PHP_URL_PATH));
    $regola = demo_regole()[$pagina] ?? null;
    $mancano = $p > 0 ? ' <span class="demo-barra-mancano" data-demo-mancano>' . htmlspecialchars(demo_mancano_testo($p - demo_adesso())) . '</span>' : '';
    if (demo_ospite()) {
        $testo = 'Sei nella demo di ' . htmlspecialchars(CMS_NOME) . ': puoi cambiare tutto, '
            . ($ora !== '' ? 'si azzera da sola alle <b>' . $ora . '</b>' . $mancano : 'si azzera da sola ogni ora') . '.';
        $nota = is_string($regola) ? '<span class="demo-barra-nota">In questa pagina i pulsanti sono spenti: nel tuo sito funzionano.</span>' : '';
        $link = '<a class="btn btn-primary btn-sm demo-barra-scarica" href="' . DEMO_SCARICA . '" target="_blank" rel="noopener">Scarica ' . htmlspecialchars(CMS_NOME) . '<span class="sr-solo"> (si apre in una scheda nuova)</span></a>';
    } else {
        $s = demo_stato();
        $testo = 'Modalità demo. ' . ($s ? 'Stato fissato il ' . date('d/m/Y \a\l\l\e H:i', (int)$s['fissato']) . '; '
            . ($ora !== '' ? 'il sito torna così alle <b>' . $ora . '</b>' . $mancano . ': quello che cambi adesso si perde, se non fissi lo stato.' : '')
            : 'Lo stato della demo non è ancora fissato: prepara il sito e premi "Fissa lo stato" in Impostazioni, Demo.');
        $nota = '';
        $link = '<a class="btn btn-secondary btn-sm" href="demo.php">Gestisci la demo</a>';
    }
    return $css . '<div class="demo-barra" id="demo-barra" role="region" aria-label="Demo" data-demo-fine="' . ($p > 0 ? $p - demo_adesso() + time() : 0) . '">'
        . '<p class="demo-barra-testo">' . $testo . ($nota !== '' ? ' ' . $nota : '') . '</p>' . $link . '</div>';
}

function demo_mancano_testo(int $secondi): string {
    if ($secondi <= 60) return '(fra pochi istanti)';
    $m = (int)ceil($secondi / 60);
    return '(fra ' . $m . ($m === 1 ? ' minuto' : ' minuti') . ')';
}

/** Il sito pubblico della demo: meta robots noindex e una barra sottile in cima (sito/index.php, sito_rispondi). */
function demo_html_sito(string $html): string {
    $meta = '<meta name="robots" content="noindex, nofollow">';
    if (preg_match('~<meta\s+name="robots"[^>]*>~i', $html)) $html = (string)preg_replace('~<meta\s+name="robots"[^>]*>~i', $meta, $html);
    elseif (($p = stripos($html, '</head>')) !== false) $html = substr($html, 0, $p) . $meta . "\n" . substr($html, $p);
    $barra = '<div class="demo-sito-barra" id="demo-sito-barra" role="note" style="background:#111827;color:#ffffff;font:14px/1.4 system-ui,sans-serif;padding:6px 12px;text-align:center">'
        . 'Questo è il sito di prova della demo di ' . htmlspecialchars(CMS_NOME) . ': ogni ora torna come nuovo. '
        . '<a href="' . htmlspecialchars(rtrim(cms_url_pannello(), '/')) . '/login.php?demo=1" style="color:#ffffff;text-decoration:underline">Entra nel pannello</a></div>';
    if (preg_match('~<body[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE)) {
        $fine = $m[0][1] + strlen($m[0][0]);
        $html = substr($html, 0, $fine) . "\n" . $barra . substr($html, $fine);
    }
    return $html;
}

/** Dopo una pagina del sito: se è l'ora, la pagina parte prima e poi la demo si azzera (il visitatore non aspetta, se il server lo sa fare). */
function demo_dopo_pagina(): void {
    try {
        if (!demo_dovuto()) return;
        if (function_exists('giro_manda_pagina')) giro_manda_pagina();
        demo_se_dovuto('visita');
    } catch (Throwable $e) { error_log('demo: ' . $e->getMessage()); }
}

// ------------------------------------------------------------
// Fissare e rimettere lo stato
// ------------------------------------------------------------

/** Le cartelle di uploads/ della demo: [percorso relativo => percorso sul disco], senza file nascosti. */
function demo_file_di(string $base): array {
    $out = [];
    if (!is_dir($base)) return $out;
    $base = rtrim(str_replace('\\', '/', (string)realpath($base)), '/');
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
        fn($f) => $f->getFilename()[0] !== '.'), RecursiveIteratorIterator::LEAVES_ONLY);
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) continue;
        $vero = str_replace('\\', '/', (string)$f->getPathname());
        $out[substr($vero, strlen($base) + 1)] = $vero;
    }
    return $out;
}

function demo_copia_file(string $da, string $a): bool {
    if (!is_dir(dirname($a)) && !@mkdir(dirname($a), 0755, true)) return false;
    if (!@copy($da, $a)) return false;
    @touch($a, (int)filemtime($da));
    @chmod($a, 0644);
    return true;
}

/**
 * Fissa lo stato della demo: il database del prefisso (copia_dump_db, lo stesso formato delle copie) e la cartella uploads/
 * (una copia in aggiornamenti/demo/file/uploads/), più i nomi dei temi presenti. Prima crea l'utente "demo", così è dentro.
 */
function demo_fissa(string $chi = ''): array {
    require_once __DIR__ . '/copia-sito.php';
    @set_time_limit(0);
    @ignore_user_abort(true);
    demo_utente();
    $d = demo_dir();
    $tmpDb = $d . '/.stato-' . bin2hex(random_bytes(4)) . '.sql.gz';
    $tabelle = copia_tabelle_sito();
    $db = copia_dump_db($tmpDb, $tabelle);
    // I file: in una cartella nuova, poi uno scambio di nomi (la copia di prima resta valida fino all'ultimo).
    $nuova = $d . '/.file-' . bin2hex(random_bytes(4));
    $quanti = 0; $peso = 0;
    foreach (demo_file_di(cms_uploads_dir()) as $rel => $vero) {
        if (!demo_copia_file($vero, $nuova . '/uploads/' . $rel)) { cms_cancella_cartella($nuova); @unlink($tmpDb); throw new RuntimeException('Non riesco a copiare ' . $rel . ' in aggiornamenti/demo/: spazio sul disco o permessi.'); }
        $quanti++; $peso += (int)filesize($vero);
    }
    @mkdir($nuova . '/uploads', 0755, true);
    $temi = [];
    foreach ((array)@scandir(cms_radice() . '/temi') as $t) if (is_string($t) && $t !== '' && $t[0] !== '.' && is_dir(cms_radice() . '/temi/' . $t)) $temi[] = $t;
    $vecchia = $d . '/.file-vecchia-' . bin2hex(random_bytes(4));
    if (is_dir($d . '/file')) @rename($d . '/file', $vecchia);
    if (!@rename($nuova, $d . '/file')) { if (is_dir($vecchia)) @rename($vecchia, $d . '/file'); cms_cancella_cartella($nuova); @unlink($tmpDb); throw new RuntimeException('Non riesco a scrivere in aggiornamenti/demo/.'); }
    if (is_dir($vecchia)) cms_cancella_cartella($vecchia);
    if (!@rename($tmpDb, $d . '/stato.sql.gz')) { @unlink($tmpDb); throw new RuntimeException('Non riesco a scrivere aggiornamenti/demo/stato.sql.gz.'); }
    @chmod($d . '/stato.sql.gz', 0600);
    $adesso = demo_adesso();
    $s = ['fissato' => $adesso, 'versione' => cms_versione(), 'prefisso' => DB_PREFIX, 'sito_url' => (string)get_setting('sito_url', ''),
        'tabelle' => array_map(fn($t) => substr($t, strlen(DB_PREFIX)), $tabelle), 'righe' => $db['righe'],
        'file' => $quanti, 'peso_file' => $peso, 'temi' => $temi,
        // gli addon accesi stanno in un file (moduli/addon-attivi.json), non nel database: tornano anche loro
        'addon' => is_file(cms_radice() . '/moduli/addon-attivi.json') ? (string)@file_get_contents(cms_radice() . '/moduli/addon-attivi.json') : null];
    if (!demo_json_scrivi('stato.json', $s)) throw new RuntimeException('Non riesco a scrivere aggiornamenti/demo/stato.json.');
    // Il giro riparte da adesso (il prossimo azzeramento allo scoccare dell'ora dopo); il numero non cambia: chi è dentro resta.
    $g = demo_giro();
    $g['ultimo'] = $adesso; unset($g['riprova'], $g['errore'], $g['pausa_fino']); // 3.16.2: fissare chiude anche la pausa
    if (function_exists('demo_peso_db')) { try { $g['db_base'] = demo_peso_db(true); } catch (Throwable $e) {} }
    demo_json_scrivi('giro.json', $g);
    if (function_exists('demo_peso_ricalcola')) demo_peso_ricalcola();
    demo_registro('stato fissato' . ($chi !== '' ? ' da ' . $chi : '') . ': ' . count($tabelle) . ' tabelle, ' . $db['righe'] . ' righe, ' . $quanti . ' file.');
    try { sicurezza_log('demo', $chi, (int)($_SESSION['admin_user_id'] ?? 0), 'stato della demo fissato'); } catch (Throwable $e) {}
    return $s;
}

/** Rimette uploads/ e gli addon accesi come nello stato fissato e toglie i temi che allora non c'erano. Ritorna [rimessi, tolti, errori]. */
function demo_file_rimetti(array $stato): array {
    $rimessi = 0; $tolti = 0; $errori = [];
    $salvi = demo_file_di(demo_dir() . '/file/uploads');
    $vivo = cms_uploads_dir();
    $vivi = demo_file_di($vivo);
    foreach ($salvi as $rel => $da) {
        $a = $vivo . '/' . $rel;
        $v = $vivi[$rel] ?? null;
        if ($v !== null && filesize($v) === filesize($da) && filemtime($v) === filemtime($da)) continue;
        if (demo_copia_file($da, $a)) $rimessi++; else $errori[] = $rel;
    }
    foreach ($vivi as $rel => $v) if (!isset($salvi[$rel])) { if (@unlink($v)) $tolti++; else $errori[] = $rel; }
    $temi = (array)($stato['temi'] ?? []);
    if ($temi) foreach ((array)@scandir(cms_radice() . '/temi') as $t) {
        if (!is_string($t) || $t === '' || $t[0] === '.' || in_array($t, $temi, true) || !is_dir(cms_radice() . '/temi/' . $t)) continue;
        if (cms_cancella_cartella(cms_radice() . '/temi/' . $t)) $tolti++; else $errori[] = 'temi/' . $t;
    }
    if (array_key_exists('addon', $stato)) {
        $fa = cms_radice() . '/moduli/addon-attivi.json';
        $ora = is_file($fa) ? (string)@file_get_contents($fa) : null;
        if ($ora !== $stato['addon']) {
            if ($stato['addon'] === null) { if (@unlink($fa)) $tolti++; else $errori[] = 'moduli/addon-attivi.json'; }
            else {
                $tmp = $fa . '.' . bin2hex(random_bytes(4));
                if (@file_put_contents($tmp, (string)$stato['addon'], LOCK_EX) !== false && @rename($tmp, $fa)) $rimessi++;
                else { @unlink($tmp); $errori[] = 'moduli/addon-attivi.json'; }
            }
        }
    }
    return [$rimessi, $tolti, $errori];
}

/**
 * Rimette la demo come nello stato fissato. Il database con copia_ripristina_db (tabelle di appoggio e una RENAME sola: mai un
 * sito a metà), poi i file; le tabelle nate dopo (un addon acceso da un visitatore) si tolgono. Il numero del giro sale: le
 * sessioni dei visitatori finiscono alla prossima pagina.
 */
function demo_ripristina(string $da = ''): array {
    require_once __DIR__ . '/copia-sito.php';
    @set_time_limit(0);
    @ignore_user_abort(true);
    $s = demo_stato();
    if (!$s) return ['ok' => false, 'motivo' => 'Lo stato della demo non è fissato.'];
    $adesso = demo_adesso();
    $g = demo_giro();
    if (!copia_blocco_prendi()) return ['ok' => false, 'motivo' => 'Un altro ripristino è in corso.'];
    $inizio = microtime(true);
    try {
        // 3.16.2: anche con la tabella delle impostazioni rotta l'azzeramento parte (l'indirizzo è nello stato fissato).
        try { $sitoUrl = (string)get_setting('sito_url', ''); } catch (Throwable $e) { $sitoUrl = ''; }
        if ($sitoUrl === '') $sitoUrl = (string)($s['sito_url'] ?? '');
        $r = copia_ripristina_db(demo_dir() . '/stato.sql.gz', DB_PREFIX, (array)$s['tabelle'], $sitoUrl, []);
        if (!$r['ok']) {
            $g['fallite'] = (int)($g['fallite'] ?? 0) + 1; // 3.16.2: quante di fila (nella pagina della demo)
            $g['riprova'] = $adesso + 300; $g['errore'] = mb_substr((string)$r['motivo'], 0, 300);
            demo_json_scrivi('giro.json', $g);
            demo_registro('azzeramento NON fatto (' . $da . '): ' . $r['motivo']);
            return ['ok' => false, 'motivo' => (string)$r['motivo']];
        }
        $tolte = 0;
        $pdo = db();
        foreach ((array)$r['solo_sito'] as $t) {
            if (!is_string($t) || !str_starts_with($t, DB_PREFIX) || !preg_match('/^[a-z0-9_]{1,90}$/', $t)) continue;
            try { $pdo->exec('DROP TABLE IF EXISTS `' . $t . '`'); $tolte++; } catch (Throwable $e) { error_log('demo: tabella non tolta ' . $t . ': ' . $e->getMessage()); }
        }
        [$rimessi, $tolti, $errori] = demo_file_rimetti($s);
        if (!function_exists('pp_svuota') && is_file(__DIR__ . '/pagine-pronte.php')) require_once __DIR__ . '/pagine-pronte.php';
        if (function_exists('pp_svuota')) { try { pp_svuota('azzeramento della demo'); } catch (Throwable $e) {} }
        $g['ultimo'] = $adesso; $g['n'] = (int)($g['n'] ?? 0) + 1; unset($g['riprova'], $g['errore']);
        // 3.16.2: dopo l'azzeramento il peso vero delle immagini e del database, e la pulizia del registro e dei limiti.
        if (function_exists('demo_peso_db')) { try { $g['db_base'] = demo_peso_db(true); } catch (Throwable $e) {} }
        $g['fallite'] = 0;
        demo_json_scrivi('giro.json', $g);
        if (function_exists('demo_peso_ricalcola')) demo_peso_ricalcola();
        if (function_exists('demo_eventi_pulizia')) demo_eventi_pulizia();
        $riga = 'demo azzerata (' . $da . ') in ' . round(microtime(true) - $inizio, 1) . ' s: ' . count($r['tabelle']) . ' tabelle rimesse'
            . ($tolte ? ', ' . $tolte . ' tabelle nate dopo tolte' : '') . ', ' . $rimessi . ' file rimessi, ' . $tolti . ' file tolti'
            . ($errori ? ', ' . count($errori) . ' file non toccati (' . implode(', ', array_slice($errori, 0, 5)) . ')' : '') . '.';
        demo_registro($riga);
        return ['ok' => true, 'motivo' => '', 'riga' => $riga, 'n' => $g['n']];
    } finally {
        copia_blocco_lascia();
        if (function_exists('agg_sql_mode_torna')) agg_sql_mode_torna();
    }
}

/** Se è l'ora, azzera (una sola richiesta alla volta: blocco su file non bloccante). Ritorna l'esito o null. */
function demo_se_dovuto(string $da): ?array {
    if (function_exists('demo_salute')) demo_salute(); // 3.16.2: se il sito è rotto, l'azzeramento parte subito
    if (!demo_dovuto()) return null;
    $f = @fopen(demo_dir() . '/.azzera.lock', 'c');
    if (!$f) return null;
    try {
        if (!flock($f, LOCK_EX | LOCK_NB)) return null;
        if (!demo_dovuto()) return null; // un'altra richiesta lo ha appena fatto
        return demo_ripristina($da);
    } finally {
        @flock($f, LOCK_UN);
        @fclose($f);
    }
}

/** "Rimanda l'azzeramento" (solo chi è entrato con la password vera): il prossimo non prima di adesso + DEMO_RIMANDA_ORE. */
/**
 * 3.16.2: il controllo di salute, al massimo ogni 5 minuti: le tabelle dello stato ci sono e si leggono? Se no (un visitatore ha
 * trovato il modo di rompere qualcosa, o un azzeramento a metà), l'azzeramento parte subito invece di aspettare l'ora piena.
 */
function demo_salute(): void {
    $s = demo_stato();
    if (!$s || !function_exists('demo_una_volta') || !demo_una_volta('salute', 300)) return;
    $mancano = [];
    try {
        $c = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $ci = array_flip(array_map('strval', $c));
        foreach ((array)$s['tabelle'] as $t) if (!isset($ci[DB_PREFIX . $t])) $mancano[] = $t;
        db()->query('SELECT COUNT(*) FROM ' . tbl('users'))->fetchColumn();
        db()->query('SELECT COUNT(*) FROM ' . tbl('settings'))->fetchColumn();
    } catch (Throwable $e) {
        $mancano[] = 'lettura: ' . mb_substr($e->getMessage(), 0, 160);
    }
    if (!$mancano) return;
    $g = demo_giro();
    if (!empty($g['riprova']) && (int)$g['riprova'] <= demo_adesso()) return; // già in coda
    $g['riprova'] = demo_adesso();
    demo_json_scrivi('giro.json', $g);
    if (function_exists('demo_eventi')) demo_eventi('salute', 'il sito non è a posto (' . implode(', ', array_slice($mancano, 0, 8)) . '): azzero subito');
}

function demo_rimanda(): int {
    $g = demo_giro();
    $g['pausa_fino'] = demo_adesso() + DEMO_RIMANDA_ORE * 3600;
    demo_json_scrivi('giro.json', $g);
    demo_registro('azzeramento rimandato alle ' . date('H:i', (int)$g['pausa_fino']));
    return (int)$g['pausa_fino'];
}
