<?php
// Il pannello gestisce da sé errori e avvisi: includes/config.php, trovando questa costante, non li spegne.
define('PUBLISHER_ERRORI', 'pannello');
// Errori: tutto nel log del publisher, mai le deprecazioni a video (su PHP 8.4 una deprecazione stampata prima di un header()
// rompeva i redirect dopo un salvataggio). 2.25.1: niente più errori a video con i percorsi del server (il 4 novembre 2026 un
// sito vero mostrava a tutti "Fatal error: Uncaught PDOException ... in /web/htdocs/..."): un'eccezione non gestita diventa la
// pagina sobria di includes/errori.php, con file:riga relativi. Con define('CMS_DEBUG', true) nel config tutto come prima.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
@mkdir(dirname(__DIR__, 2) . '/logs', 0755, true);
ini_set('error_log', dirname(__DIR__, 2) . '/logs/php-errori.log');
set_error_handler(function (int $n, string $msg, string $file, int $riga): bool {
    if ($n & (E_DEPRECATED | E_USER_DEPRECATED)) { error_log("Deprecato: $msg in $file:$riga"); return true; }
    return false;
});

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/sicurezza.php';
require_once __DIR__ . '/../../includes/pannello-aspetto.php'; // 1.4.0: gli aspetti del pannello
require_once __DIR__ . '/../../includes/errori.php';   // 2.25.1: le eccezioni non gestite, senza percorsi del server
require_once __DIR__ . '/../../includes/soccorso.php'; // 2.25.1: la pagina di soccorso quando mancano users o settings
if (defined('CMS_DEBUG') && CMS_DEBUG) ini_set('display_errors', '1'); else errori_attiva('pannello');

/**
 * Indirizzo di un foglio o di uno script del pannello con la sua data nell'indirizzo (1.4.1): "assets/css/admin.css?v=1730112345".
 * I fogli restano un mese nella memoria del browser (.htaccess, mod_expires): senza la data, dopo un aggiornamento il browser
 * continuava a usare quelli vecchi (il pannello 1.4.0 con i colori della 1.3, i quattro aspetti tutti uguali). Il file
 * nuovo arriva con una data nuova, quindi con un indirizzo nuovo. Come sito_versione_asset() nel sito.
 */
function pannello_file(string $rel): string {
    $p = dirname(__DIR__) . '/' . $rel;
    return htmlspecialchars($rel . (is_file($p) ? '?v=' . filemtime($p) : ''), ENT_QUOTES, 'UTF-8'); // niente h(): login.php non carica functions.php
}

// Indirizzo pulito. Con un pezzo in più dopo il nome del file (/admin/index.php/qualcosa) Apache apre lo stesso la pagina,
// ma i fogli di stile e gli script, scritti relativi, si cercano dentro "index.php/" e il pannello appare senza grafica
// (26 ottobre 2026, prima installazione di plumeCMS sul server). Si torna all'indirizzo del file, con la stessa query.
if (PHP_SAPI !== 'cli' && ($_SERVER['PATH_INFO'] ?? '') !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $pulito = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if ($pulito !== '' && str_starts_with($pulito, '/')) {
        $q = (string)($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . $pulito . ($q !== '' ? '?' . $q : ''), true, 301);
        exit;
    }
}

// Tutto l'HTML passa da un buffer: un avviso stampato prima di header('Location') non blocca più il redirect.
// sicurezza: a fine pagina il buffer calcola gli hash dei gestori in linea e manda le intestazioni (CSP compresa).
// Il buffer si apre sempre (anche sopra output_buffering del php.ini): il callback deve vedere l'HTML finito.
if (PHP_SAPI !== 'cli') ob_start('sicurezza_pannello_fine');

// 2.25.1: prima di tutto (prima di sicurezza_schema() e di qualunque funzione che crei tabelle): il database risponde e ha
// users e settings del prefisso? Altrimenti la pagina di soccorso, senza sessione (includes/soccorso.php).
if (PHP_SAPI !== 'cli') soccorso_controlla();

// sicurezza: cookie HttpOnly, SameSite=Lax, Secure su https; un id di sessione sconosciuto non viene accettato.
sicurezza_sessione_avvia();

/**
 * Campi protetti. Il browser (admin/assets/campi-protetti.js) manda i testi lunghi, HTML, JSON e SQL in base64 con il
 * prefisso ~b64~: il firewall del server (ModSecurity, su cPanel) non li scambia per un attacco e non risponde 403.
 * Qui tornano in chiaro, prima che una pagina legga $_POST. Un valore senza prefisso passa com'è: senza JavaScript tutto funziona uguale.
 */
function campi_protetti_decodifica(array $a): array {
    foreach ($a as $k => $v) {
        if (is_array($v)) $a[$k] = campi_protetti_decodifica($v);
        elseif (is_string($v) && str_starts_with($v, '~b64~')) {
            $d = base64_decode(substr($v, 5), true);
            if ($d !== false) $a[$k] = $d;
        }
    }
    return $a;
}
if (!empty($_POST)) $_POST = campi_protetti_decodifica($_POST);

$GLOBALS['dap_embedded'] = false;

function is_logged_in(): bool {
    return !empty($_SESSION['admin_user_id']);
}

/**
 * sicurezza (attacco 2, ruoli): le sole pagine del pannello che un redattore può aprire. Tutto il resto e dell'amministratore,
 * per ogni pagina e ogni azione (require_login lo controlla, anche se la pagina dimentica require_admin).
 * Il redattore gestisce articoli, pagine (e i tipi di contenuto dei moduli), media, categorie e tag; non i modelli.
 * Un modulo aggiunge le sue pagine con il filtro 'redattore_pagine'.
 */
const AUTH_REDATTORE_PAGINE = ['index.php', 'contenuti.php', 'contenuto.php', 'editor.php', 'editor-api.php', 'editor-anteprima.php', 'seo-api.php', 'link-api.php',
    'media.php', 'categories.php', 'versioni.php', 'account.php', 'password.php', 'logout.php', 'login.php',
    'seo-tabella.php']; // 2.29.0: la Tabella SEO (titolo per Google e descrizione dei contenuti, come dalla scheda), non la configurazione SEO

/** Il redattore può aprire questa pagina (nome del file, con il ?tipo= se serve)? Lo usano require_login e il menu. */
function auth_redattore_puo(string $pagina, string $tipo = ''): bool {
    $pagine = AUTH_REDATTORE_PAGINE;
    if (function_exists('cms_filtro')) $pagine = array_merge($pagine, (array)cms_filtro('redattore_pagine', []));
    if (!in_array($pagina, $pagine, true)) return false;
    // Header e footer passano dall'editor con tipo=modelli: sono dell'amministratore.
    if ($tipo === 'modelli') return false;
    return true;
}

/**
 * 2.49.0: i ruoli degli addon (per esempio "Commerciale" del CRM). Un utente che non è amministratore né redattore apre solo
 * il suo accesso, la password, l'uscita e le pagine degli addon che gli danno il suo ruolo (chiave 'pannello_ruoli' del
 * manifesto: ['commerciale' => ['oggi', 'contatti', ...]]). Con l'addon spento non apre niente altro: mai le pagine del
 * redattore. La dashboard lo manda alla pagina di partenza del suo ruolo (chiave 'home_ruoli').
 */
const AUTH_PAGINE_RUOLO = ['account.php', 'password.php', 'logout.php', 'login.php', 'index.php'];

/** Il ruolo dell'utente collegato ('admin', 'editor', o un ruolo di un addon). */
function auth_ruolo(): string {
    return (string)(current_user()['role'] ?? 'admin');
}

/** Un ruolo di un addon (non amministratore, non redattore) può aprire questa pagina di un addon acceso? */
function auth_addon_ruolo_puo(string $ruolo, string $addon, string $pagina): bool {
    if (!function_exists('cms_modulo') || !preg_match('/^[a-z][a-z0-9_-]{0,40}$/', $addon) || !preg_match('/^[a-z][a-z0-9_-]{0,40}$/', $pagina)) return false;
    $m = cms_modulo($addon);
    if (!$m || empty($m['addon']) || empty($m['pannello'][$pagina])) return false;
    // 2.51.0: la chiave '*' dà la pagina a ogni ruolo di un addon (l'Agenda delle Prenotazioni: chi non è amministratore ci
    // vede solo le voci che gli danno gli addon, per esempio le sue attività del CRM, mai le prenotazioni).
    return in_array($pagina, (array)($m['pannello_ruoli'][$ruolo] ?? []), true) || in_array($pagina, (array)($m['pannello_ruoli']['*'] ?? []), true);

}

/** La pagina di partenza di un ruolo di un addon ('' se nessun addon acceso la dà). */
function auth_home_ruolo(string $ruolo): string {
    if (!function_exists('cms_moduli')) return '';
    foreach (cms_moduli() as $nome => $m) {
        $p = (string)($m['home_ruoli'][$ruolo] ?? '');
        if ($p !== '' && auth_addon_ruolo_puo($ruolo, (string)$nome, $p)) return 'addon-pagina.php?a=' . $nome . '&p=' . $p;
    }
    return '';
}

/**
 * L'utente collegato può aprire questa pagina? $q: la query (per addon-pagina.php: a e p). Amministratore tutto, redattore
 * le sue pagine (auth_redattore_puo), gli altri ruoli quelle che gli danno gli addon accesi.
 */
function auth_puo(string $pagina, string $tipo = '', array $q = []): bool {
    $ruolo = auth_ruolo();
    if ($ruolo === 'admin') return true;
    if ($ruolo === 'editor') return auth_redattore_puo($pagina, $tipo);
    if (in_array($pagina, AUTH_PAGINE_RUOLO, true)) return true;
    if ($pagina === 'addon-pagina.php') return auth_addon_ruolo_puo($ruolo, is_string($q['a'] ?? null) ? $q['a'] : '', is_string($q['p'] ?? null) ? $q['p'] : '');
    return false;
}

/** Le pagine che un utente può aprire anche con la sessione "a meta" (2FA da configurare): il suo accesso e l'uscita. */
const AUTH_PAGINE_LIBERE = ['account.php', 'logout.php', 'login.php'];

function require_login(): void {
    if (!is_logged_in()) {
        auth_rifiuta('login.php');
    }
    $user = current_user();
    if (!$user) { sicurezza_sessione_chiudi('logout'); auth_rifiuta('login.php'); }
    // sicurezza: scadenza assoluta, inattivita, sessioni chiuse da "Esci da tutti", IP consentiti.
    $motivo = sicurezza_sessione_controlla($user);
    if ($motivo !== '') {
        sicurezza_sessione_chiudi($motivo === 'ip' ? 'ip_rifiutato' : 'sessione_scaduta');
        auth_rifiuta('login.php?motivo=' . $motivo);
    }
    // 2FA obbligatorio per gli amministratori: prima si configura, poi si lavora.
    if (sicurezza_2fa_da_configurare($user) && !in_array(basename((string)$_SERVER['SCRIPT_NAME']), AUTH_PAGINE_LIBERE, true)) {
        auth_rifiuta('account.php?2fa=obbligatorio');
    }
    // Ruoli: un redattore fuori dalle sue pagine torna alla dashboard (le chiamate API ricevono 403).
    if (($user['role'] ?? '') !== 'admin') {
        $qui = basename((string)$_SERVER['SCRIPT_NAME']);
        $tipo = (string)($_GET['tipo'] ?? $_POST['tipo'] ?? '');
        // 2.49.0: un ruolo di un addon (Commerciale del CRM) dalla dashboard va alla sua pagina di partenza.
        if (($user['role'] ?? '') !== 'editor' && $qui === 'index.php') {
            $casa = auth_home_ruolo((string)$user['role']);
            if ($casa === '') flash('info', 'Il tuo ruolo lavora in una funzione del pannello che adesso è spenta: chiedi all\'amministratore di riaccenderla (Impostazioni, Addon).');
            header('Location: ' . ($casa !== '' ? $casa : 'account.php'));
            exit;
        }
        if (!auth_puo($qui, $tipo, $_GET)) {
            if (str_ends_with($qui, '-api.php') || $_SERVER['REQUEST_METHOD'] === 'POST') {
                http_response_code(403);
                if (str_ends_with($qui, '-api.php')) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['errore' => 'Riservato all\'amministratore.']); }
                else echo 'Riservato all\'amministratore.';
                exit;
            }
            if (($user['role'] ?? '') !== 'editor') {
                // 2.49.0: un ruolo di un addon (Commerciale) su una pagina non sua: 403, anche con l'indirizzo scritto a mano.
                http_response_code(403);
                $casa = auth_home_ruolo((string)$user['role']) ?: 'account.php';
                echo '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pagina non tua</title></head><body style="font-family:sans-serif;padding:1.5rem;max-width:40rem"><h1>Questa pagina non è fra le tue</h1><p>Il tuo ruolo lavora solo in una parte del pannello.</p><p><a href="' . htmlspecialchars($casa, ENT_QUOTES, 'UTF-8') . '">Torna alla tua pagina</a></p></body></html>';
                exit;
            }
            flash('error', 'Questa pagina è riservata all\'amministratore.');
            header('Location: index.php');
            exit;
        }
    }
    // Su un database appena importato le viste possono mancare: il pannello le ricrea, una volta per sessione.
    if (empty($_SESSION['viste_ok'])) {
        require_once __DIR__ . '/../../includes/sito.php';
        sito_viste_se_mancano();
        $_SESSION['viste_ok'] = 1;
    }
}

/** Rimanda al login (o risponde 401 in JSON a una chiamata API, che non sa seguire un redirect). */
function auth_rifiuta(string $dove): never {
    $api = str_ends_with((string)$_SERVER['SCRIPT_NAME'], '-api.php') || (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json');
    if ($api) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['errore' => 'Sessione scaduta: entra di nuovo nel pannello.']);
        exit;
    }
    header('Location: ' . $dove);
    exit;
}

/** Vero per un amministratore. Un redattore scrive e pubblica, ma non tocca utenti, impostazioni, aggiornamenti e SQL. */
function is_admin(): bool {
    return (current_user()['role'] ?? 'admin') === 'admin';
}

/** Le pagine riservate all'amministratore: un redattore torna alla dashboard con un avviso. */
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        flash('error', 'Questa pagina è riservata all\'amministratore.');
        header('Location: index.php');
        exit;
    }
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    static $user = null;
    if ($user === null) {
        sicurezza_schema();
        $stmt = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = :id');
        $stmt->execute([':id' => $_SESSION['admin_user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

/**
 * Primo passo del login: nome (o email) e password. Ritorna lo stato:
 *   'ok'        entrato (sessione completa)
 *   '2fa'       password giusta, manca il codice del secondo fattore (login_2fa)
 *   'bloccato'  troppi tentativi: in $secondi quanto manca
 *   'no'        credenziali sbagliate
 */
function login_esteso(string $username, string $password, int &$secondi = 0): string {
    sicurezza_schema();
    // Il blocco per IP ferma tutto. Quello per nome utente (20 sbagliati in 15 minuti) lascia entrare, con la password
    // giusta, chi arriva da un IP "di casa" (sicurezza_ip_fidato): un anonimo non chiude fuori il proprietario.
    $blocchi = sicurezza_login_blocchi($username);
    $secondi = $blocchi['ip'];
    if ($secondi > 0) { sicurezza_log('login_bloccato', $username); return 'bloccato'; }
    if (!sicurezza_spento() && sicurezza_cfg()['ip_attivo'] && !sicurezza_ip_consentito(sicurezza_ip(), (string)sicurezza_cfg()['ip_elenco'])) {
        sicurezza_log('ip_rifiutato', $username);
        return 'no';
    }
    $stmt = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE username = :u1 OR email = :u2');
    $stmt->execute([':u1' => $username, ':u2' => $username]);
    $user = $stmt->fetch();
    if (!$user || !sicurezza_password_verifica($user, $password)) {
        // Stesso tempo di risposta con utente inesistente o password sbagliata.
        if (!$user) password_verify($password, sicurezza_hash_finto()); // stesso algoritmo e costo degli account veri
        sicurezza_login_fallito($username);
        if ($blocchi['utente'] > 0) { $secondi = $blocchi['utente']; return 'bloccato'; }
        return 'no';
    }
    if ($blocchi['utente'] > 0) {
        // Password giusta durante il blocco del nome utente: passa solo da un IP di casa, e resta una riga nel registro.
        // Da un altro IP la risposta e la stessa di prima ("troppi tentativi"): la password giusta non si distingue.
        if (!sicurezza_ip_fidato((int)$user['id'])) { $secondi = $blocchi['utente']; sicurezza_log('login_bloccato', $username, (int)$user['id'], 'password giusta da un IP non di casa durante il blocco del nome utente'); return 'bloccato'; }
        sicurezza_log('login_durante_blocco', (string)$user['username'], (int)$user['id'], 'IP già usato per accessi riusciti, mai bloccato');
        $GLOBALS['sic_durante_blocco'] = true;
    }
    if (sicurezza_2fa_richiesto($user)) {
        session_regenerate_id(true);
        $_SESSION['sic_pre'] = ['id' => (int)$user['id'], 'quando' => time()];
        return '2fa';
    }
    sicurezza_login_completa($user);
    return 'ok';
}

/** Compatibilita: vero se entrato. */
function login(string $username, string $password): bool {
    return login_esteso($username, $password) === 'ok';
}

/** Secondo passo: il codice TOTP (sei cifre) oppure un codice di recupero. */
function login_2fa(string $codice): bool {
    $pre = $_SESSION['sic_pre'] ?? null;
    if (!$pre || time() - (int)$pre['quando'] > 300) { unset($_SESSION['sic_pre']); return false; }
    $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?'); $st->execute([(int)$pre['id']]);
    $user = $st->fetch();
    if (!$user) return false;
    $b = sicurezza_login_blocchi((string)$user['username']);
    if ($b['ip'] > 0) return false;
    if ($b['utente'] > 0 && !sicurezza_ip_fidato((int)$user['id'])) return false;
    if ($b['utente'] > 0) $GLOBALS['sic_durante_blocco'] = true;
    $passo = sicurezza_totp_verifica((string)$user['totp_segreto'], $codice, (int)$user['totp_ultimo']);
    if ($passo > 0) {
        db()->prepare('UPDATE ' . tbl('users') . ' SET totp_ultimo = ? WHERE id = ?')->execute([$passo, (int)$user['id']]);
    } elseif (!sicurezza_recupero_usa($user, $codice)) {
        sicurezza_log('login_2fa_fallito', (string)$user['username'], (int)$user['id']);
        sicurezza_login_fallito((string)$user['username']);
        return false;
    }
    sicurezza_login_completa($user);
    return true;
}

function logout(): void {
    sicurezza_sessione_chiudi('logout');
    header('Location: login.php');
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

/** Il token e giusto e la richiesta viene da questo sito (Origin/Referer)? Lo usano i form e le API. */
function csrf_ok(?string $token = null): bool {
    $token = $token ?? (string)($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''));
    $ok = $token !== '' && hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token) && sicurezza_origine_ok();
    if (!$ok) sicurezza_log('csrf_rifiutato', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), basename((string)$_SERVER['SCRIPT_NAME']));
    return $ok;
}

/** 2.6.0: un valore di php.ini (2M, 512K, 1G) in byte. */
function pannello_ini_byte(string $v): int {
    $v = trim($v); if ($v === '') return 0;
    $n = (float)$v; $u = strtolower(substr($v, -1));
    return (int)($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)));
}

/** 2.6.0: il file più grande che il server accetta, in byte (il minore fra upload_max_filesize e post_max_size; 0 = senza limite). */
function pannello_limite_caricamento(): int {
    $l = array_filter([pannello_ini_byte((string)ini_get('upload_max_filesize')), pannello_ini_byte((string)ini_get('post_max_size'))], fn($x) => $x > 0);
    return $l ? min($l) : 0;
}

/** 2.6.0: un peso in parole (3,2 MB). */
function pannello_peso(int $b): string {
    if ($b >= 1048576) return str_replace('.', ',', (string)round($b / 1048576, 1)) . ' MB';
    if ($b >= 1024) return (string)round($b / 1024) . ' KB';
    return $b . ' byte';
}

/**
 * 2.6.0: un invio più grande di post_max_size arriva a PHP senza campi e senza file: prima il pannello rispondeva
 * "Token CSRF non valido" (Download, Aggiornamenti, Copia del sito, Media). Ora lo dice in parole e torna alla pagina.
 * Non fa niente: nessun campo e arrivato, quindi nessuna azione parte.
 */
function pannello_invio_troppo_grande(): void {
    $lung = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $max = pannello_ini_byte((string)ini_get('post_max_size'));
    if ($_POST !== [] || $_FILES !== [] || $max <= 0 || $lung <= $max) return;
    flash('error', 'Il file pesa ' . pannello_peso($lung) . ', ma il server ne accetta al massimo ' . pannello_peso(pannello_limite_caricamento() ?: $max)
        . '. Alza il limite dal pannello del tuo hosting (in cPanel: MultiPHP INI Editor, upload_max_filesize e post_max_size) e riprova.');
    $qui = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '#');
    header('Cache-Control: no-store');
    header('Location: ' . ($qui !== '' && $qui[0] === '/' && !str_starts_with($qui, '//') ? $qui : 'index.php'), true, 303);
    exit;
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') pannello_invio_troppo_grande();
    if (!csrf_ok()) {
        http_response_code(403);
        die('Token CSRF non valido. Ricarica la pagina.');
    }
}

/** Il nonce per gli <script> in linea delle pagine del pannello: <script<?= nonce_attr() ?>>. */
function nonce_attr(): string {
    return sicurezza_nonce_attr();
}

function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function render_flash(): string {
    if (empty($_SESSION['flash'])) return '';
    $out = '';
    foreach ($_SESSION['flash'] as $f) {
        $cls = $f['type'] === 'error' ? 'flash-error' : ($f['type'] === 'success' ? 'flash-success' : 'flash-info');
        // UX 2026-11: i lettori di schermo annunciano il messaggio (subito l'errore, con calma gli altri).
        $out .= '<div class="flash ' . $cls . '" role="' . ($f['type'] === 'error' ? 'alert' : 'status') . '">' . htmlspecialchars($f['msg'], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    $_SESSION['flash'] = [];
    return $out;
}

// 2.37.0: durante un cambio del database il pannello mostra solo Impostazioni > Cambia database (includes/cambia-db.php).
// Solo se il file del lavoro esiste: altrimenti non costa niente.
if (PHP_SAPI !== 'cli' && is_file(dirname(__DIR__, 2) . '/aggiornamenti/cambia-db/lavoro.json') && is_file(dirname(__DIR__, 2) . '/includes/cambia-db.php')) {
    require_once dirname(__DIR__, 2) . '/includes/cambia-db.php';
    if (function_exists('cambiadb_pannello_blocca')) cambiadb_pannello_blocca();
}
