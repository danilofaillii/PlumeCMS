<?php
/**
 * Addon CRM (2.54.0): l'area dei commerciali fuori dal pannello, all'indirizzo /crm/ del sito (evento sito_percorso, come la
 * console Hubble con /hubble/). Richiesta di Danilo (2 dicembre 2026): "Voglio che il crm sia raggiungibile anche al di fuori
 * del backend. Deve poter essere gestito dai commerciali, che non dovranno entrare per gestire le proprie attività."
 *
 * Niente doppioni: stesse funzioni, stesse tabelle, stesse regole del CRM (crm.php, email.php, calendario.php, preventivi.php,
 * sito.php). Cambiano solo la porta d'ingresso e l'aspetto. Il permesso lo dà sempre crm_sql_miei(): l'area mette in
 * $GLOBALS['crm_area'] l'utente che ha controllato, e crm_admin() lo legge.
 *
 * Accesso: stessi utenti e password del CMS (Commerciale; anche l'amministratore), login_esteso() e login_2fa() di
 * includes/accesso.php (blocco della forza bruta e IP consentiti di includes/sicurezza.php), stessa scadenza e stesso
 * registro delle sessioni (sicurezza_sessione_controlla). La sessione è sua: cookie "plume_crm" (HttpOnly, SameSite=Lax,
 * Secure su https), segnata con 'area' => 'crm'. Il pannello non accetta una sessione segnata (is_logged_in() del nucleo) e
 * l'area non accetta una sessione del pannello: il codice dell'una mandato come cookie dell'altra non apre niente.
 *
 * Ogni pagina: CSP a nonce del pannello (sicurezza_intestazioni('pannello'), niente gestori in linea), noindex in testa e
 * nell'intestazione X-Robots-Tag, Cache-Control: no-store, private. Ogni POST: il gettone della sessione e l'origine
 * (sicurezza_origine_ok). Nessun GET cambia qualcosa. Il manifesto, il service worker, le icone e la pagina "senza rete" non
 * aprono la sessione e non contengono dati. Manuale tecnico, capitolo 61.21.
 *
 *   /crm/                      Oggi (senza accesso: /crm/accedi/)
 *   /crm/accedi/               nome utente (o email) e password, poi il codice del secondo fattore; ?ponte=<codice> dal pannello
 *   /crm/esci/                 POST
 *   /crm/benvenuto/            come installarla sul telefono
 *   /crm/guida/, /crm/guida/<scheda>/   la guida a schede (2.56.0)
 *   /crm/attivita/, /crm/attivita/nuova/, /crm/attivita/<id>/, /crm/calendario/
 *   /crm/contatti/, /crm/contatti/nuovo/, /crm/contatti/<id>/
 *   /crm/trattative/, /crm/trattative/<id>/
 *   /crm/preventivi/, /crm/preventivi/<id>/
 *   /crm/accesso/              password, secondo fattore, esci da tutti i dispositivi
 *   /crm/adesso/               "Sul sito adesso" in JSON (lo chiede area.js ogni 45 secondi, con la pagina in vista)
 *   /crm/manifest.webmanifest, /crm/sw.js, /crm/senza-rete/, /crm/icona-180.png, /crm/icona-192.png, /crm/icona-512.png
 */
require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/calendario.php';
require_once __DIR__ . '/preventivi.php';
require_once __DIR__ . '/area-pagine.php';
require_once __DIR__ . '/area-guida.php'; // 2.56.0: la Guida (/crm/guida/) e il "?" della testata
if (!function_exists('sicurezza_login_completa')) require_once cms_radice() . '/includes/sicurezza.php';
require_once cms_radice() . '/includes/accesso.php'; // login_esteso() e login_2fa(), gli stessi del pannello
if (is_file(cms_radice() . '/includes/passkey.php')) require_once cms_radice() . '/includes/passkey.php'; // 3.16.0: impronta o volto

/** 3.16.0: lo script delle passkey (lo stesso del pannello), con la data nell'indirizzo. */
function crm_area_passkey_js(): string {
    $f = cms_radice() . '/admin/assets/passkey.js';
    return '<script src="' . h(cms_url_pannello() . 'assets/passkey.js' . (is_file($f) ? '?v=' . filemtime($f) : '')) . '" defer></script>';
}

const CRM_AREA_COOKIE = 'plume_crm';
/**
 * 2.55.0: i cinque aspetti dell'area (richiesta di Danilo, 2 dicembre 2026: "Procedi inserendo tutte le grafiche. Per default
 * metti l'agenda a contrasto, ma permetti a ogni utente di impostare come default quella che preferiscono"). Un solo HTML: la
 * radice della pagina porta data-crm-aspetto e area.css ha le variabili e le disposizioni di ognuno. L'ordine è quello della
 * scelta in "Il mio accesso". 'menu', dove sta il menu al computer: lato (barra larga a sinistra), icone (fila di icone a
 * sinistra), alto (nella testata); al telefono sempre in basso. 'colore': la barra del telefono (theme-color); 'fondo': il
 * fondo della pagina (manifesto).
 */
const CRM_AREA_ASPETTI = [
    'chiaro' => ['nome' => 'Chiaro professionale', 'descrizione' => 'Bianco e blu, menu largo a sinistra.', 'menu' => 'lato', 'colore' => '#ffffff', 'fondo' => '#f8fafc'],
    'notte' => ['nome' => 'Notte', 'descrizione' => 'Scuro, blu e viola, una fila di icone a sinistra.', 'menu' => 'icone', 'colore' => '#0b1020', 'fondo' => '#0b1020'],
    'cosmo' => ['nome' => 'Cosmo', 'descrizione' => 'Lo stile di plumeCMS: blu notte, ciano e viola, menu in alto.', 'menu' => 'alto', 'colore' => '#060a17', 'fondo' => '#060a17'],
    'bottega' => ['nome' => 'Bottega calda', 'descrizione' => 'Carta crema e verde bosco, menu largo a sinistra.', 'menu' => 'lato', 'colore' => '#1f5c46', 'fondo' => '#fbf8f3'],
    'agenda' => ['nome' => 'Agenda a contrasto', 'descrizione' => 'Bianco, nero e giallo, scritte grandi, menu in alto.', 'menu' => 'alto', 'colore' => '#111111', 'fondo' => '#ffffff'],
];
const CRM_AREA_ASPETTO_PREDEFINITO = 'agenda';
const CRM_AREA_MESSAGGI = [
    'uscito' => 'Sei uscito. A presto.',
    'entra' => 'Per vedere questa pagina entra con il tuo nome utente (o la tua email) e la tua password.',
    'scaduta' => 'La sessione è scaduta: entra di nuovo.',
    'inattiva' => 'Sei rimasto fermo troppo a lungo: entra di nuovo.',
    'revocata' => 'Questa sessione è stata chiusa (cambio della password o "Esci da tutti i dispositivi"): entra di nuovo.',
    'ip' => 'Il tuo indirizzo IP non è fra quelli consentiti: chiedi all\'amministratore.',
    'reimpostata' => 'Password reimpostata: entra con quella nuova.',
    'ponte' => 'Il link per entrare è scaduto: entra con il tuo nome utente e la tua password.',
];

// ------------------------------------------------------------ Indirizzi

/** Il percorso dell'area (con la cartella del sito): "/crm/", "/crm/contatti/12/". */
function crm_area_url(string $p = ''): string {
    return cms_sito_base() . '/crm/' . ltrim($p, '/');
}

/** L'indirizzo intero da dare ai commerciali (con https e dominio). */
function crm_area_indirizzo(): string {
    return rtrim((string)cms_url_sito(), '/') . '/crm/';
}

/** L'area è accesa? (l'addon acceso lo dice già il fatto che questo file è caricato) */
function crm_area_accesa(): bool {
    return crm_imp()['area'];
}

/** L'indirizzo di un file grafico dell'addon con la sua data (la memoria del browser non tiene quello vecchio). */
function crm_area_asset(string $f): string {
    return cms_modulo_url('crm') . '/assets/' . $f . '?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/' . $f);
}

// ------------------------------------------------------------ Aspetto (2.55.0)

/** L'aspetto di partenza del sito: quello scelto dall'amministratore in CRM > Impostazioni, altrimenti Agenda a contrasto. */
function crm_area_aspetto_sito(): string {
    $a = (string)(crm_imp()['aspetto'] ?? '');
    return isset(CRM_AREA_ASPETTI[$a]) ? $a : CRM_AREA_ASPETTO_PREDEFINITO;
}

/**
 * L'aspetto di un utente: il suo (impostazione crm_area_aspetto_<id>, scritta da "Il mio accesso") se è uno dei cinque,
 * altrimenti quello del sito. Senza utente (accesso, "senza rete") quello del sito. Un valore fuori elenco non vale.
 */
function crm_area_aspetto(?array $u = null): string {
    if ($u && (int)($u['id'] ?? 0) > 0) {
        $a = (string)get_setting('crm_area_aspetto_' . (int)$u['id'], '');
        if (isset(CRM_AREA_ASPETTI[$a])) return $a;
    }
    return crm_area_aspetto_sito();
}

/** Salva l'aspetto scelto da un utente per sé. false (e niente scritto) se il valore non è uno dei cinque. */
function crm_area_aspetto_salva(int $uid, $aspetto): bool {
    if ($uid <= 0 || !is_string($aspetto) || !isset(CRM_AREA_ASPETTI[$aspetto])) return false;
    save_setting('crm_area_aspetto_' . $uid, $aspetto);
    return true;
}

// ------------------------------------------------------------ Sessione e accesso

/** Apre la sessione dell'area (cookie suo, diverso da quello del pannello). */
function crm_area_sessione(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === CRM_AREA_COOKIE) return;
        session_write_close();
        $_SESSION = [];
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name(CRM_AREA_COOKIE);
    session_set_cookie_params(['lifetime' => 0, 'path' => cms_sito_base() . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => sicurezza_https()]);
    session_start(['cache_limiter' => '']);
}

/**
 * L'utente entrato nell'area, oppure null. Solo una sessione dell'area (segno 'area' => 'crm'), utente che c'è ancora con il
 * ruolo di amministratore o di commerciale, sessione valida (scadenza, inattività, "Esci da tutti", IP consentiti), e per un
 * amministratore il secondo fattore se è obbligatorio. $motivo: perché no (scaduta, inattiva, revocata, ip, ruolo, 2fa).
 */
function crm_area_utente(string &$motivo = ''): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (($_SESSION['area'] ?? '') !== 'crm' || empty($_SESSION['admin_user_id'])) return null;
    $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?');
    $st->execute([(int)$_SESSION['admin_user_id']]);
    $r = $st->fetch();
    if (!$r || !in_array((string)$r['role'], ['admin', 'commerciale'], true)) { $motivo = 'ruolo'; crm_area_chiudi('logout'); return null; }
    $m = sicurezza_sessione_controlla($r);
    if ($m !== '') { $motivo = $m; crm_area_chiudi($m === 'ip' ? 'ip_rifiutato' : 'sessione_scaduta'); return null; }
    if (sicurezza_2fa_da_configurare($r)) { $motivo = '2fa'; crm_area_chiudi('logout'); return null; }
    $GLOBALS['crm_area'] = ['id' => (int)$r['id'], 'role' => (string)$r['role']];
    return $u = $r;
}

/** Chiude la sessione dell'area (cookie azzerato, riga del registro tolta). */
function crm_area_chiudi(string $evento = 'logout'): void {
    sicurezza_sessione_chiudi($evento);
}

/** Dopo la password giusta (e il codice, se serve): la sessione diventa dell'area. Il ruolo lo controlla chi chiama. */
function crm_area_segna(): void {
    $_SESSION['area'] = 'crm';
}

/** Chi non è entrato va all'accesso (303), con la pagina dove tornare. */
function crm_area_richiedi(string $torna): array {
    $motivo = '';
    $u = crm_area_utente($motivo);
    if ($u) return $u;
    $m = isset(CRM_AREA_MESSAGGI[$motivo]) ? $motivo : 'entra';
    if ($motivo === '2fa') $m = 'entra';
    header('Cache-Control: no-store');
    crm_area_vai('accedi/?m=' . $m . ($torna !== '' && $torna !== crm_area_url() ? '&torna=' . rawurlencode($torna) : ''), 303);
}

/** Dove tornare dopo l'accesso: solo pagine dell'area (mai un altro sito, mai l'accesso stesso). */
function crm_area_torna($t): string {
    $t = is_string($t) ? $t : '';
    $b = crm_area_url();
    if (!str_starts_with($t, $b) || str_contains($t, '..') || str_contains($t, '//') || str_contains($t, '\\') || !preg_match('~^[A-Za-z0-9/_?=&.%-]{1,300}$~', $t) || preg_match('~/(accedi|esci)/~', $t)) return $b;
    return $t;
}

// ------------------------------------------------------------ Gettone dei moduli

/** Il gettone dei moduli: quello della sessione (nasce all'accesso); prima dell'accesso uno suo, per il modulo di accesso. */
function crm_area_gettone(): string {
    if (!empty($_SESSION['csrf_token']) && ($_SESSION['area'] ?? '') === 'crm') return (string)$_SESSION['csrf_token'];
    if (empty($_SESSION['crm_pre'])) $_SESSION['crm_pre'] = bin2hex(random_bytes(32));
    return (string)$_SESSION['crm_pre'];
}

function crm_area_campo_gettone(): string {
    return '<input type="hidden" name="_crm" value="' . h(crm_area_gettone()) . '">';
}

/** Un POST con il gettone giusto e l'origine del sito; altrimenti la pagina "richiesta scaduta" con 403. */
function crm_area_post_ok(): void {
    $t = is_string($_POST['_crm'] ?? null) ? $_POST['_crm'] : (string)($_SERVER['HTTP_X_CSRF'] ?? '');
    $atteso = !empty($_SESSION['csrf_token']) && ($_SESSION['area'] ?? '') === 'crm' ? (string)$_SESSION['csrf_token'] : (string)($_SESSION['crm_pre'] ?? '');
    if ($t !== '' && $atteso !== '' && hash_equals($atteso, $t) && sicurezza_origine_ok()) return;
    sicurezza_log('csrf_rifiutato', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), 'area CRM ' . substr((string)($GLOBALS['crm_area_percorso'] ?? ''), 0, 80));
    crm_area_html('Richiesta scaduta', '<section class="ca-riquadro"><h2>Richiesta scaduta</h2><p>La pagina era aperta da troppo tempo, oppure il browser non accetta i cookie di questo sito. Torna indietro, ricarica la pagina e riprova.</p><p><a class="ca-btn" href="' . h(crm_area_url()) . '">Torna a Oggi</a></p></section>', 403);
}

// ------------------------------------------------------------ Messaggi

function crm_area_flash(string $tipo, string $msg): void {
    $_SESSION['crm_flash'][] = [$tipo === 'error' ? 'error' : ($tipo === 'success' ? 'success' : 'info'), $msg];
}

function crm_area_flash_html(): string {
    $f = $_SESSION['crm_flash'] ?? [];
    if (!$f) return '';
    unset($_SESSION['crm_flash']);
    $o = '';
    foreach ((array)$f as $x) {
        if (!is_array($x) || count($x) < 2) continue;
        $o .= '<p class="ca-msg ca-msg-' . h((string)$x[0]) . '" role="' . ($x[0] === 'error' ? 'alert' : 'status') . '">' . h((string)$x[1]) . '</p>';
    }
    return $o;
}

/** Dopo un POST si torna a una pagina dell'area con un 303 (nessuna memoria). */
function crm_area_vai(string $p, int $codice = 303): never {
    header('Cache-Control: no-store');
    header('Location: ' . (str_starts_with($p, '/') ? $p : crm_area_url($p)), true, $codice);
    exit;
}

// ------------------------------------------------------------ Vestito

/** Le intestazioni di ogni pagina dell'area: CSP del pannello (a nonce), noindex, niente memoria. */
function crm_area_intestazioni(): void {
    if (headers_sent()) return;
    sicurezza_intestazioni('pannello');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: same-origin');
}

/** Le voci del menu: [chiave => [percorso, nome, disegno dell'icona]]. 2.55.0: la voce Calendario. */
const CRM_AREA_MENU = [
    'oggi' => ['', 'Oggi', 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
    'attivita' => ['attivita/', 'Attività', 'M9 11l3 3 8-8 M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9'],
    'calendario' => ['calendario/', 'Calendario', 'M4 5h16v15H4z M4 9h16 M9 3v4 M15 3v4 M8 13h2 M14 13h2 M8 16.5h2'],
    'contatti' => ['contatti/', 'Contatti', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21c0-4 4-6 8-6s8 2 8 6'],
    'trattative' => ['trattative/', 'Trattative', 'M4 4h4v16H4z M10 4h4v11h-4z M16 4h4v7h-4z'],
    'preventivi' => ['preventivi/', 'Preventivi', 'M7 3h7l5 5v13H7z M14 3v5h5 M10 13h6 M10 17h6'],
];

/**
 * La pagina: testata con il nome del sito e il menu, i messaggi, il contenuto. Il menu sta nella testata e il foglio lo mette
 * dove vuole l'aspetto (2.55.0): in basso al telefono, a sinistra (largo o a icone) o in alto al computer. $qui: la voce del
 * menu da segnare. Senza utente (accesso, benvenuto senza accesso, "senza rete") niente menu, e l'aspetto è quello del sito.
 */
function crm_area_html(string $titolo, string $corpo, int $codice = 200, string $qui = '', ?array $u = null): never {
    http_response_code($codice);
    header('Content-Type: text/html; charset=UTF-8');
    crm_area_intestazioni();
    $sito = (string)cms_impostazione('sito_nome', CMS_NOME);
    $aspetto = crm_area_aspetto($u);
    $menu = '';
    $testa = '';
    if ($u) {
        $menu = '<nav class="ca-menu" aria-label="Le parti del CRM"><ul>';
        foreach (CRM_AREA_MENU as $k => [$p, $n, $d]) {
            $menu .= '<li><a href="' . h(crm_area_url($p)) . '" title="' . h($n) . '"' . ($k === $qui ? ' aria-current="page"' : '') . '><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg><span class="ca-menu-nome">' . h($n) . '</span></a></li>';
        }
        $menu .= '</ul></nav>';
        $nome = (string)($u['display_name'] ?: $u['username']);
        // 2.56.0: il "?" porta alla scheda della guida di questa pagina.
        $testa = crm_area_guida_qui($qui) . '<a class="ca-io" href="' . h(crm_area_url('accesso/')) . '"' . ($qui === 'accesso' ? ' aria-current="page"' : '') . '><span class="ca-iniziali" aria-hidden="true">' . h(crm_area_iniziali($nome)) . '</span><span class="ca-io-nome">' . h($nome) . '</span><span class="sr-solo">: il mio accesso</span></a>'
            . '<form method="post" action="' . h(crm_area_url('esci/')) . '" class="ca-esci">' . crm_area_campo_gettone() . '<button type="submit" class="ca-link">Esci</button></form>';
    }
    $base = crm_area_url();
    $iniziale = mb_strtoupper(mb_substr(trim($sito) !== '' ? trim($sito) : 'C', 0, 1));
    echo '<!DOCTYPE html><html lang="it" data-crm-aspetto="' . h($aspetto) . '" data-crm-menu="' . h(CRM_AREA_ASPETTI[$aspetto]['menu']) . '" data-crm-base="' . h($base) . '"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="robots" content="noindex, nofollow">'
        . '<title>' . h($titolo . ' - CRM di ' . $sito) . '</title>'
        . '<meta name="theme-color" content="' . h(CRM_AREA_ASPETTI[$aspetto]['colore']) . '"><link rel="manifest" href="' . h($base . 'manifest.webmanifest') . '">'
        . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="' . h(crm_area_nome_corto()) . '">'
        . '<link rel="apple-touch-icon" href="' . h($base . 'icona-180.png') . '"><link rel="icon" href="' . h($base . 'icona-192.png') . '" type="image/png">'
        . '<link rel="stylesheet" href="' . h(crm_area_asset('area.css')) . '">'
        . '<script src="' . h(crm_area_asset('area.js')) . '" defer></script></head>'
        . '<body class="ca' . ($u ? ' ca-dentro' : ' ca-fuori') . '"><a class="ca-salta" href="#ca-contenuto">Vai al contenuto</a>'
        . '<header class="ca-testa"><a class="ca-marchio" href="' . h($base) . '"><span class="ca-marchio-segno" aria-hidden="true">' . h($iniziale) . '</span><span class="ca-marchio-sito">' . h($sito) . '</span> <span class="ca-marchio-crm">CRM</span></a>' . $menu . $testa . '</header>'
        . '<main id="ca-contenuto" class="ca-main" tabindex="-1">' . crm_area_flash_html() . ($u && function_exists('crm_area_passkey_invito') ? crm_area_passkey_invito($u) : '') . $corpo . '</main>'
        . '</body></html>';
    exit;
}

/** Le iniziali di un nome (al massimo due lettere): "Marco Rossi" -> "MR". */
function crm_area_iniziali(string $nome): string {
    $p = preg_split('/[\s._-]+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $i = mb_substr($p[0], 0, 1) . (count($p) > 1 ? mb_substr($p[count($p) - 1], 0, 1) : '');
    return mb_strtoupper($i);
}

/** Il nome corto per la schermata Home (al massimo 12 caratteri, come vogliono i telefoni). */
function crm_area_nome_corto(): string {
    $s = trim((string)cms_impostazione('sito_nome', CMS_NOME));
    return mb_strlen($s) <= 8 ? $s . ' CRM' : 'CRM';
}

// ------------------------------------------------------------ Manifesto, service worker, icone

function crm_area_manifesto(): never {
    $sito = (string)cms_impostazione('sito_nome', CMS_NOME);
    $b = crm_area_url();
    $m = ['name' => 'CRM di ' . $sito, 'short_name' => crm_area_nome_corto(), 'description' => 'Le tue attività, i tuoi contatti, le tue trattative e i tuoi preventivi.',
        'lang' => 'it', 'start_url' => $b, 'scope' => $b, 'id' => $b, 'display' => 'standalone',
        'background_color' => CRM_AREA_ASPETTI[crm_area_aspetto_sito()]['fondo'], 'theme_color' => CRM_AREA_ASPETTI[crm_area_aspetto_sito()]['colore'],
        'icons' => [['src' => $b . 'icona-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'], ['src' => $b . 'icona-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $b . 'icona-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']]];
    header('Content-Type: application/manifest+json; charset=UTF-8');
    header('Cache-Control: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    sicurezza_intestazioni_base();
    echo json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Il service worker. Tiene in memoria solo i file grafici dell'area (fogli, script, icone, caratteri) e la pagina "senza rete";
 * le pagine e i dati non li tocca mai: vanno sempre in rete, e senza rete si apre la pagina "senza rete". La versione nasce dalle
 * date dei file: un aggiornamento del CMS butta la memoria vecchia.
 */
function crm_area_sw(): never {
    $b = crm_area_url();
    $file = [$b . 'senza-rete/', crm_area_asset('area.css'), crm_area_asset('area.js'), $b . 'icona-192.png', $b . 'icona-512.png', $b . 'icona-180.png',
        cms_base() . '/sito/assets/font/inter-latin.woff2', cms_base() . '/sito/assets/font/space-grotesk-latin.woff2'];
    $versione = 'plume-crm-' . substr(hash('sha256', implode('|', $file) . '|' . (int)@filemtime(dirname(__DIR__) . '/assets/area-sw.js') . '|' . crm_area_icona_impronta()), 0, 16);
    $js = (string)@file_get_contents(dirname(__DIR__) . '/assets/area-sw.js');
    $js = str_replace(['__VERSIONE__', '__FILE__', '__SENZA_RETE__', '__AMBITO__'], [json_encode($versione), json_encode($file, JSON_UNESCAPED_SLASHES), json_encode($b . 'senza-rete/'), json_encode($b)], $js);
    header('Content-Type: application/javascript; charset=UTF-8');
    header('Cache-Control: no-cache');
    header('Service-Worker-Allowed: ' . $b);
    header('X-Robots-Tag: noindex, nofollow');
    sicurezza_intestazioni_base();
    echo $js;
    exit;
}

/** La pagina "senza rete": senza sessione, senza dati, la tiene in memoria il service worker. */
/** 2.69.0: l'area dei commerciali si può usare (blocco «Squadra commerciale»)? Senza il motore delle licenze: no. */
function crm_area_sbloccata(): bool {
    return crm_sbloccato('squadra');
}

/** 2.69.0: la pagina gentile dell'area senza il blocco «Squadra commerciale» (200, niente sessione, niente dati). */
function crm_area_chiusa(): never {
    header('Cache-Control: no-store');
    $pannello = function_exists('cms_url_pannello') ? cms_url_pannello() : cms_base() . '/admin/';
    crm_area_html('Il CRM è nel pannello', '<section class="ca-riquadro ca-centro" id="ca-chiusa"><h1>Il CRM si usa dal pannello</h1>'
        . '<p>L\'area dei commerciali fuori dal pannello per ora non è attiva su questo sito. Puoi lavorare con i tuoi contatti, le trattative e le attività di sempre entrando nel pannello, con lo stesso nome utente e la stessa password.</p>'
        . '<p><a class="ca-btn" href="' . h($pannello) . '">Entra nel pannello</a></p>'
        . '<p class="ca-aiuto">Sei l\'amministratore? L\'area si sblocca con «Squadra commerciale», in Impostazioni, Licenze.</p></section>');
}

function crm_area_senza_rete(): never {
    crm_area_html('Senza rete', '<section class="ca-riquadro ca-centro"><h1>Sei senza rete</h1><p>Il telefono adesso non raggiunge il sito. Il CRM non tiene i dati dei clienti nella memoria del telefono: quando torna la connessione, riprova.</p><p><a class="ca-btn" href="' . h(crm_area_url()) . '">Riprova</a></p></section>');
}

/** Dove sta l'icona del sito sul disco, se è un'immagine che GD sa leggere ('' altrimenti). */
function crm_area_icona_file(): string {
    $f = '';
    if (function_exists('design_sito')) { try { $f = trim((string)design_sito()['favicon']); } catch (Throwable $e) { $f = ''; } }
    if ($f === '') $f = trim((string)cms_impostazione('sito_favicon', ''));
    if ($f === '' || preg_match('~^(https?:)?//~i', $f) || str_contains($f, '..')) return '';
    $p = (string)parse_url($f, PHP_URL_PATH);
    $b = cms_sito_base();
    foreach (array_unique([cms_base(), $b, '']) as $pre) {
        if ($pre !== '' && !str_starts_with($p, $pre . '/')) continue;
        $vero = realpath(cms_radice() . substr($p, strlen($pre)));
        if ($vero && is_file($vero) && str_starts_with($vero, (string)realpath(cms_radice())) && preg_match('/\.(png|jpe?g|webp|gif)$/i', $vero)) return $vero;
    }
    return '';
}

function crm_area_icona_impronta(): string {
    $f = crm_area_icona_file();
    return $f !== '' ? md5($f . '|' . (int)@filemtime($f)) : 'base';
}

/**
 * L'icona per la schermata Home (PNG quadrato): l'icona del sito rimpicciolita su fondo bianco; se il sito non ne ha una che
 * GD sa leggere, l'iniziale del sito disegnata su fondo blu. Senza GD, l'icona di partenza di plumeCMS.
 */
function crm_area_icona(int $lato): never {
    sicurezza_intestazioni_base();
    header('Cache-Control: public, max-age=86400');
    if (!function_exists('imagecreatetruecolor')) { header('Location: ' . cms_base() . '/sito/assets/favicon.svg', true, 302); exit; }
    $img = imagecreatetruecolor($lato, $lato);
    $f = crm_area_icona_file();
    $src = null;
    if ($f !== '') {
        $dati = (string)@file_get_contents($f);
        if ($dati !== '' && strlen($dati) < 8 * 1048576) $src = @imagecreatefromstring($dati) ?: null;
    }
    if ($src) {
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $w = imagesx($src); $hh = imagesy($src);
        $dentro = (int)round($lato * 0.8);
        $sc = min($dentro / max(1, $w), $dentro / max(1, $hh));
        $nw = max(1, (int)round($w * $sc)); $nh = max(1, (int)round($hh * $sc));
        imagecopyresampled($img, $src, intdiv($lato - $nw, 2), intdiv($lato - $nh, 2), 0, 0, $nw, $nh, $w, $hh);
    } else {
        imagefill($img, 0, 0, imagecolorallocate($img, 37, 99, 235));
        $sito = trim((string)cms_impostazione('sito_nome', CMS_NOME));
        $lettera = strtoupper((string)(preg_replace('/[^A-Za-z0-9]/', '', function_exists('cms_ascii') ? cms_ascii($sito) : $sito) ?: 'C'))[0];
        // L'iniziale con il carattere di GD, ingrandita senza sfumature (pixel netti): niente file di caratteri da caricare.
        $piccola = imagecreatetruecolor(9, 15);
        imagefill($piccola, 0, 0, imagecolorallocate($piccola, 37, 99, 235));
        imagestring($piccola, 5, 0, 0, $lettera, imagecolorallocate($piccola, 255, 255, 255));
        $alta = (int)round($lato * 0.56); $larga = (int)round($alta * 9 / 15);
        imagecopyresized($img, $piccola, intdiv($lato - $larga, 2) + (int)round($lato * 0.02), intdiv($lato - $alta, 2), 0, 0, $larga, $alta, 9, 15);
    }
    header('Content-Type: image/png');
    imagepng($img);
    exit;
}

// ------------------------------------------------------------ Smistamento

/** Risponde a /crm/... (e chiude). Con l'area spenta non fa niente: il sito continua (e di solito risponde 404). */
function crm_area_pagina(string $percorso): void {
    if (!crm_area_accesa()) return;
    $GLOBALS['sito_percorso_404'] = '/crm/'; // alle Statistiche e al registro dei 404 mai i numeri delle schede
    $GLOBALS['crm_area_percorso'] = $percorso;
    // 2.69.0: l'area fuori dal pannello fa parte di «Squadra commerciale» (includes/limiti.php del nucleo). Senza il blocco una pagina
    // gentile: i commerciali lavorano dal pannello, come prima della 2.54.0; i dati restano tutti.
    if (!crm_area_sbloccata()) crm_area_chiusa();
    if ($percorso === '/crm') crm_area_vai(crm_area_url(), 301);
    $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    // I file senza sessione e senza dati.
    switch ($percorso) {
        case '/crm/manifest.webmanifest': crm_area_manifesto();
        case '/crm/sw.js': crm_area_sw();
        case '/crm/icona-180.png': crm_area_icona(180);
        case '/crm/icona-192.png': crm_area_icona(192);
        case '/crm/icona-512.png': crm_area_icona(512);
        case '/crm/senza-rete/': crm_area_senza_rete();
    }
    if (!str_ends_with($percorso, '/')) crm_area_vai($percorso . '/' . (($q = (string)($_SERVER['QUERY_STRING'] ?? '')) !== '' && preg_match('~^[A-Za-z0-9=&_.%-]{0,200}$~', $q) ? '?' . $q : ''), 301);
    if (!function_exists('posta_invia')) require_once cms_radice() . '/includes/posta.php';
    crm_tabelle_ok();
    crm_area_sessione();
    $post = $metodo === 'POST';
    if ($post) crm_area_post_ok();
    $torna = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    if ($percorso === '/crm/accedi/') crm_area_accedi($post);
    if ($percorso === '/crm/esci/') {
        if (!$post) crm_area_vai(crm_area_url());
        crm_area_chiudi('logout');
        crm_area_vai('accedi/?m=uscito');
    }
    $u = crm_area_richiedi($torna);
    $q = $_GET;
    switch (true) {
        case $percorso === '/crm/': crm_area_oggi($u);
        case $percorso === '/crm/adesso/': crm_area_adesso_json();
        case $percorso === '/crm/benvenuto/': crm_area_benvenuto($u);
        case $percorso === '/crm/guida/': crm_guida_indice($u, $q);
        case (bool)preg_match('~^/crm/guida/([a-z0-9-]{1,40})/$~', $percorso, $m): crm_guida_scheda($u, $m[1]);
        case $percorso === '/crm/accesso/': crm_area_accesso($u, $post);
        case $percorso === '/crm/attivita/': crm_area_attivita($u, $q, $post);
        case $percorso === '/crm/attivita/nuova/': crm_area_attivita_nuova($u, $q, $post);
        case (bool)preg_match('~^/crm/attivita/([1-9][0-9]{0,9})/$~', $percorso, $m): crm_area_attivita_scheda($u, (int)$m[1], $post);
        case $percorso === '/crm/calendario/': crm_area_calendario($u, $q, $post);
        case $percorso === '/crm/contatti/': crm_area_contatti($u, $q);
        case $percorso === '/crm/contatti/nuovo/': crm_area_contatto_nuovo($u, $post);
        case (bool)preg_match('~^/crm/contatti/([1-9][0-9]{0,9})/$~', $percorso, $m): crm_area_contatto($u, (int)$m[1], $q, $post);
        case $percorso === '/crm/trattative/': crm_area_trattative($u, $q, $post);
        case (bool)preg_match('~^/crm/trattative/([1-9][0-9]{0,9})/$~', $percorso, $m): crm_area_trattativa($u, (int)$m[1], $post);
        case $percorso === '/crm/preventivi/': crm_area_preventivi($u, $q, $post);
        case (bool)preg_match('~^/crm/preventivi/([1-9][0-9]{0,9})/$~', $percorso, $m): crm_area_preventivo($u, (int)$m[1], $post);
    }
    crm_area_non_trovato($u);
}

/** 404: una pagina che non c'è, o una scheda di un altro commerciale (la stessa risposta nei due casi). */
function crm_area_non_trovato(?array $u, string $cosa = 'Questa pagina'): never {
    crm_area_html('Non trovato', '<section class="ca-riquadro"><h1>Non trovato</h1><p>' . h($cosa) . ' non c\'è, oppure non è fra le tue.</p><p><a class="ca-btn" href="' . h(crm_area_url()) . '">Torna a Oggi</a></p></section>', 404, '', $u);
}

// ------------------------------------------------------------ Accesso

function crm_area_accedi(bool $post): never {
    $motivo = '';
    if (crm_area_utente($motivo)) crm_area_vai(crm_area_torna($_GET['torna'] ?? ''));
    $errore = '';
    $msg = CRM_AREA_MESSAGGI[(string)($_GET['m'] ?? '')] ?? '';
    // Dal pannello: il Commerciale che entra in /admin/ arriva qui con un codice monouso di due minuti (admin/includes/auth.php).
    if (!$post && is_string($_GET['ponte'] ?? null)) {
        $uid = sicurezza_token_leggi('area_ponte', (string)$_GET['ponte'], true);
        $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?');
        $st->execute([(int)$uid]);
        $r = $uid ? $st->fetch() : null;
        if ($r && $r['role'] === 'commerciale') {
            sicurezza_login_completa($r);
            crm_area_segna();
            crm_area_flash('info', 'Il CRM per i commerciali adesso è qui, fuori dal pannello. La prossima volta entra direttamente da questo indirizzo: puoi metterlo nei preferiti o sulla schermata Home del telefono.');
            crm_area_vai(crm_area_dopo_accesso((int)$r['id'], ''));
        }
        crm_area_vai('accedi/?m=ponte');
    }
    if (isset($_GET['annulla'])) { unset($_SESSION['sic_pre']); crm_area_vai('accedi/'); }
    $passo2 = !empty($_SESSION['sic_pre']) && time() - (int)$_SESSION['sic_pre']['quando'] <= 300;
    // 3.16.0: entrare con l'impronta o il volto (includes/passkey.php), lo stesso motore del pannello con la sessione dell'area.
    // Il gettone del modulo l'ha già controllato crm_area_pagina(). Una passkey vale anche come secondo fattore.
    if ($post && isset($_POST['passkey']) && function_exists('passkey_json')) {
        try {
            if (($pkStato = passkey_stato()) !== '') passkey_json(['errore' => $pkStato], 400);
            if ($_POST['passkey'] === 'opzioni') {
                if (!sicurezza_limite('passkey_opz:' . sicurezza_ip(), 30, 300)) passkey_json(['errore' => 'Troppe richieste in poco tempo: aspetta qualche minuto e riprova.'], 429);
                passkey_json(['opzioni' => passkey_opzioni_entra('crm')]);
            }
            if ($_POST['passkey'] === 'entra') {
                $pkSec = 0; $pkMot = '';
                $pkEsito = passkey_entra($_POST, 'crm', $pkSec, $pkMot);
                if ($pkEsito !== 'ok') passkey_json(['errore' => passkey_messaggio_no($pkEsito, $pkSec)], $pkEsito === 'bloccato' ? 429 : 403);
                $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?');
                $st->execute([(int)($_SESSION['admin_user_id'] ?? 0)]);
                $r = $st->fetch();
                if (!$r || !in_array($r['role'], ['admin', 'commerciale'], true)) { crm_area_chiudi('logout'); passkey_json(['errore' => 'Questo accesso non è fra quelli del CRM: qui entrano i commerciali e l\'amministratore. Il tuo lavoro sta nel pannello del sito.'], 403); }
                if (sicurezza_2fa_da_configurare($r)) { crm_area_chiudi('logout'); passkey_json(['errore' => 'Gli amministratori di questo sito devono avere il secondo fattore: attivalo prima nel pannello (Il mio accesso), poi entra qui.'], 403); }
                crm_area_segna();
                passkey_json(['ok' => true, 'vai' => crm_area_dopo_accesso((int)$r['id'], is_string($_POST['torna'] ?? null) ? $_POST['torna'] : '')]);
            }
        } catch (Throwable $e) {
            error_log('area CRM, passkey: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            passkey_json(['errore' => 'Errore temporaneo: riprova fra poco, oppure entra con nome utente e password.'], 500);
        }
        passkey_json(['errore' => 'Richiesta sconosciuta.'], 400);
    }
    if ($post) {
        try {
            $esito = '';
            if ($passo2 && isset($_POST['codice'])) {
                if (login_2fa(is_string($_POST['codice']) ? $_POST['codice'] : '')) $esito = 'ok';
                else { $passo2 = !empty($_SESSION['sic_pre']); $errore = $passo2 ? 'Codice non valido. Riprova, oppure usa un codice di recupero.' : 'Tempo scaduto: ricomincia con nome utente e password.'; }
            } else {
                unset($_SESSION['sic_pre']);
                $secondi = 0;
                $esito = login_esteso(trim(is_string($_POST['username'] ?? null) ? mb_substr($_POST['username'], 0, 190) : ''), is_string($_POST['password'] ?? null) ? mb_substr($_POST['password'], 0, 300) : '', $secondi);
                if ($esito === '2fa') $passo2 = true;
                elseif ($esito === 'bloccato') $errore = 'Troppi tentativi: riprova fra ' . max(1, (int)ceil($secondi / 60)) . ' minuti. Se hai dimenticato la password, usa il link qui sotto.';
                elseif ($esito !== 'ok') $errore = 'Nome utente o password non corretti. Controlla le maiuscole e riprova.';
            }
            if ($esito === 'ok') {
                $st = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ?');
                $st->execute([(int)($_SESSION['admin_user_id'] ?? 0)]);
                $r = $st->fetch();
                if (!$r || !in_array($r['role'], ['admin', 'commerciale'], true)) {
                    crm_area_chiudi('logout');
                    crm_area_sessione();
                    $errore = 'Questo accesso non è fra quelli del CRM: qui entrano i commerciali e l\'amministratore. Il tuo lavoro sta nel pannello del sito.';
                } elseif (sicurezza_2fa_da_configurare($r)) {
                    crm_area_chiudi('logout');
                    crm_area_sessione();
                    $errore = 'Gli amministratori di questo sito devono avere il secondo fattore: attivalo prima nel pannello (Il mio accesso), poi entra qui.';
                } else {
                    crm_area_segna();
                    $_SESSION['pk_invito'] = 1; // 3.16.0: l'invito a usare l'impronta la prossima volta
                    crm_area_vai(crm_area_dopo_accesso((int)$r['id'], is_string($_POST['torna'] ?? null) ? $_POST['torna'] : ''));
                }
            }
        } catch (Throwable $e) {
            error_log('area CRM, accesso: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $errore = 'Errore temporaneo: riprova fra poco.';
        }
    }
    $torna = crm_area_torna($_POST['torna'] ?? $_GET['torna'] ?? '');
    $c = '<section class="ca-riquadro ca-accesso"><h1>' . ($passo2 ? 'Il codice del secondo fattore' : 'Entra nel CRM') . '</h1>'
        . '<p class="ca-aiuto">' . ($passo2 ? 'Scrivi il codice a sei cifre della tua app di autenticazione (o un codice di recupero).' : 'Con lo stesso nome utente (o email) e la stessa password che usi per il sito.') . '</p>'
        . ($msg !== '' && !$errore ? '<p class="ca-msg ca-msg-info" role="status">' . h($msg) . '</p>' : '')
        . ($errore !== '' ? '<p class="ca-msg ca-msg-error" role="alert" id="ca-errore">' . h($errore) . '</p>' : '')
        . '<form method="post" action="' . h(crm_area_url('accedi/')) . '" class="ca-modulo">' . crm_area_campo_gettone() . '<input type="hidden" name="torna" value="' . h($torna) . '">';
    if ($passo2) {
        $c .= crm_area_campo('codice', 'Codice a sei cifre (o codice di recupero)', 'text', '', 'one-time-code', 'required autofocus inputmode="numeric" pattern="[0-9A-Za-z\-]{6,11}" maxlength="11"' . ($errore ? ' aria-invalid="true" aria-describedby="ca-errore"' : ''))
            . '<button type="submit" class="ca-btn ca-btn-largo">Conferma</button></form><p class="ca-sotto"><a href="' . h(crm_area_url('accedi/?annulla=1')) . '">Torna a nome utente e password</a></p>';
    } else {
        $c .= crm_area_campo('username', 'Nome utente o email', 'text', '', 'username', 'required autofocus maxlength="190" autocapitalize="none" spellcheck="false"' . ($errore ? ' aria-invalid="true" aria-describedby="ca-errore"' : ''))
            . crm_area_campo('password', 'Password', 'password', '', 'current-password', 'required maxlength="300"')
            . '<button type="submit" class="ca-btn ca-btn-largo">Entra</button></form>';
        if (function_exists('passkey_mostra_accesso') && passkey_mostra_accesso()) {
            // 3.16.0: solo dove si può (https o localhost) e se qualcuno ha registrato un dispositivo.
            $c .= '<div class="ca-pk" data-passkey-blocco hidden id="ca-pk"><p class="ca-pk-oppure">oppure</p>'
                . '<button type="button" class="ca-btn ca-btn-secondario ca-btn-largo" data-passkey-entra data-url="' . h(crm_area_url('accedi/')) . '" data-campo="_crm" data-valore="' . h(crm_area_gettone()) . '" data-msg="#ca-pk-msg" hidden>Entra con l\'impronta o il volto</button>'
                . '<p class="ca-aiuto">Con la passkey salvata sul telefono o sul computer: niente nome utente, niente password.</p>'
                . '<p class="ca-msg pk-msg" id="ca-pk-msg" data-passkey-msg hidden></p></div>' . crm_area_passkey_js();
        }
        $c .= '<p class="ca-sotto"><a href="' . h(cms_url_pannello() . 'password-dimenticata.php') . '">Password dimenticata?</a></p>';
    }
    $c .= '</section>';
    crm_area_html($passo2 ? 'Codice' : 'Entra', $c, $errore !== '' ? 200 : 200);
}

/** Dopo l'accesso: la pagina chiesta, oppure la prima volta il benvenuto (come installarla sul telefono), poi Oggi. */
function crm_area_dopo_accesso(int $uid, $torna): string {
    if ((string)get_setting('crm_area_benvenuto_' . $uid, '') === '') {
        save_setting('crm_area_benvenuto_' . $uid, date('Y-m-d H:i:s'));
        return crm_area_url('benvenuto/');
    }
    return crm_area_torna($torna);
}

/** Un campo con l'etichetta sopra. $extra: attributi già scritti (senza dati dell'utente dentro, o già passati da h()). */
function crm_area_campo(string $nome, string $etichetta, string $tipo = 'text', string $valore = '', string $auto = '', string $extra = '', string $aiuto = '', string $id = ''): string {
    $id = $id !== '' ? $id : 'ca-' . preg_replace('/[^a-z0-9_-]/', '', strtolower($nome));
    return '<div class="ca-campo"><label for="' . h($id) . '">' . h($etichetta) . '</label><input id="' . h($id) . '" name="' . h($nome) . '" type="' . h($tipo) . '" value="' . h($valore) . '"'
        . ($auto !== '' ? ' autocomplete="' . h($auto) . '"' : '') . ($aiuto !== '' ? ' aria-describedby="' . h($id) . '-aiuto"' : '') . ($extra !== '' ? ' ' . $extra : '') . '>'
        . ($aiuto !== '' ? '<p class="ca-aiuto" id="' . h($id) . '-aiuto">' . h($aiuto) . '</p>' : '') . '</div>';
}
