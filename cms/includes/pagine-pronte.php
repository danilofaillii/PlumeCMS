<?php
/**
 * 2.63.0: Pagine pronte, la cache delle pagine del sito (Impostazioni > Velocità). Manuale tecnico, capitolo 64.
 *
 * Una pagina per i visitatori non collegati si salva su file la prima volta che si costruisce; le volte dopo si manda il file,
 * prima ancora di aprire il database, del tema o dei widget. Con ETag e Last-Modified veri: un browser che ha già la pagina
 * riceve un 304 senza il corpo.
 *
 * Dove sta: aggiornamenti/pagine-pronte/ (la cartella aggiornamenti/ non si legge dal web: .htaccess della radice, esempio Nginx,
 * router delle prove; in più un .htaccess suo che nega tutto e nomi dei file che nessuno indovina: sha256 con un sale casuale).
 *   stato.json            acceso, età massima, generazione corrente (16 esadecimali), quando è cambiata, versione del CMS, sale
 *   g-<generazione>/ab/<chiave>.html   una pagina: la prima riga è un JSON (scadenza, ETag, intestazioni), poi l'HTML
 *   conti/s-AAAAMMGG, conti/c-AAAAMMGG  un byte per ogni pagina servita dalla cache (s) o costruita e salvata (c)
 *
 * Svuotare (pp_svuota) vuol dire cambiare la generazione: da quel momento nessuna pagina vecchia si serve più, e le cartelle
 * delle generazioni vecchie si tolgono dopo (a fine richiesta, poco per volta). Una pagina che si stava costruendo mentre la
 * generazione cambiava si salva nella cartella vecchia, che nessuno legge: mai una pagina con i dati di prima dopo un salvataggio.
 *
 * Si svuota da sola: a ogni richiesta del pannello che passa il controllo CSRF (salvataggi, pubblicazioni, menu, stile, tema,
 * impostazioni, header e footer, popup, addon accesi o spenti, pacchetti, ripristini: tutto quello che il pannello cambia),
 * subito e di nuovo a fine richiesta, dopo le scritture; quando cambia la versione del CMS (un aggiornamento fatto in qualunque
 * modo); dopo un aggiornamento automatico e un ripristino della copia. Restano fuori solo le azioni del pannello che leggono e
 * basta (anteprima della tela, ricerche, analisi del testo, bozze dell'editor): vedi pp_pannello_sola_lettura().
 *
 * Mai in cache: chi ha un cookie di sessione (pannello, area dei commerciali, Area riservata, carrello, console) o un cookie che
 * il CMS non conosce, i POST, le richieste con parametri nell'indirizzo (tranne quelli di tracciamento: utm_*, fbclid, gclid...,
 * che ricevono la stessa pagina senza parametri), le anteprime, le pagine dei moduli (conferme, carrello, prenotazioni, test,
 * preventivi, area riservata), le pagine con un form che porta un gettone nella pagina (domanda di controllo, CSRF) o con i widget
 * di prenotazione, iscrizione agli eventi, Vetrina e accesso dei membri, i rimandi, i 404, una risposta che imposta un cookie o
 * apre una sessione. Il captcha dei form arriva a parte (api/captcha.php), quindi i form normali restano in cache.
 *
 * Pagine che dipendono dall'ora: ogni pagina si rifà al più tardi a mezzanotte (eventi passati, menu del giorno, data minima della
 * richiesta di prenotazione, anno nel piede), e prima della prossima pubblicazione programmata; i widget dicono da sé quando
 * scadono con pp_scade() (Orari: al prossimo cambio fra aperto e chiuso; Conto alla rovescia: alla scadenza; Download con il
 * conteggio: dieci minuti; Griglia di articoli a caso: un'ora).
 *
 * Funziona su ogni hosting: solo file, niente estensioni. Il nonce della CSP cambia a ogni richiesta anche per le pagine servite
 * dalla cache (nel file c'è un segnaposto).
 */

const PP_SEGNAPOSTO_NONCE = '{{PP_NONCE_9c41}}';
const PP_ETA_PARTENZA = 21600;            // sei ore
const PP_ETA_SCELTE = [900 => '15 minuti', 3600 => 'un\'ora', 21600 => 'sei ore', 86400 => 'un giorno'];
const PP_QUERY_TRACCIAMENTO = '~^(utm_[a-z_]{1,20}|fbclid|gclid|gbraid|wbraid|msclkid|dclid|mc_cid|mc_eid|igshid|_ga|_gl|yclid|twclid|ttclid|li_fat_id)$~';
/** Cookie che non cambiano la pagina: consenso del banner e strumenti di analisi. Il contatto riconosciuto del CRM (plume_contatto) no: la sua visita si registra costruendo la pagina. */
const PP_COOKIE_INNOCUI = '~^(plume_rifiuta|_ga[A-Za-z0-9_-]*|_gid|_gat[A-Za-z0-9_-]*|_gcl_[a-z]+|_fbp|_fbc|_clck|_clsk|_uet[a-z]+|_pk_[a-z]+[A-Za-z0-9._-]*|_hj[A-Za-z0-9_-]*|cookieyes-consent|cookie_consent)$~';
/** Segni nell'HTML di una pagina che non va in cache: gettoni nella pagina e widget con dati personali o che cambiano a ogni visita. */
const PP_SEGNI_NO = '~name="(?:domanda|gettone|_csrf|_mt|_ht|_crm|pt)"|\bed-w-(?:prenota|evento_iscrizione|eventi_iscrizione|vetrina_prodotti|vetrina_carrello|membri_accesso)\b|data-pp-no~';
/** Le intestazioni che una pagina salvata si porta dietro (le altre le manda già config.php a ogni richiesta). */
const PP_INTESTAZIONI = '~^(content-type|content-security-policy|content-security-policy-report-only|cross-origin-opener-policy|vary|x-robots-tag|link|content-language):~i';

function pp_dir(): string {
    return cms_radice() . '/aggiornamenti/pagine-pronte';
}

/** Lo stato (stato.json), letto una volta per richiesta; null se la cache non è mai partita. */
function pp_stato(bool $rileggi = false): ?array {
    static $s = false;
    if ($s !== false && !$rileggi) return $s;
    $j = @file_get_contents(pp_dir() . '/stato.json');
    $d = $j !== false ? json_decode($j, true) : null;
    $s = is_array($d) && isset($d['g'], $d['sale']) && preg_match('/^[a-f0-9]{16}$/', (string)$d['g']) ? $d : null;
    return $s;
}

/** Scrive lo stato con un file temporaneo e una rinomina: chi legge vede il vecchio o il nuovo, mai mezzo. */
function pp_stato_scrivi(array $s): bool {
    if (!pp_dir_pronta()) return false;
    $f = pp_dir() . '/stato.json';
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode($s, JSON_UNESCAPED_SLASHES), LOCK_EX) === false || !@rename($tmp, $f)) { @unlink($tmp); return false; }
    pp_stato(true);
    return true;
}

/** La cartella con le sue protezioni (.htaccess che nega tutto, index.html vuoto). */
function pp_dir_pronta(): bool {
    $d = pp_dir();
    if (!is_dir($d) && !@mkdir($d, 0755, true)) return false;
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "# 2.63.0: le pagine pronte non si leggono dal web.\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return is_writable($d);
}

/**
 * Le impostazioni del pannello (Impostazioni > Velocità), impostazione pagine_pronte. Senza impostazione: accesa, sei ore
 * (anche sui siti aggiornati). Serve il database: si legge quando una pagina si costruisce, non quando si serve dalla cache.
 */
function pp_cfg(): array {
    $c = function_exists('get_setting') ? json_decode((string)get_setting('pagine_pronte', ''), true) : null;
    $c = is_array($c) ? $c : [];
    $eta = (int)($c['eta'] ?? PP_ETA_PARTENZA);
    return ['acceso' => !array_key_exists('acceso', $c) || !empty($c['acceso']), 'eta' => isset(PP_ETA_SCELTE[$eta]) ? $eta : PP_ETA_PARTENZA];
}

/** Salva le impostazioni (dal pannello) e svuota. */
function pp_cfg_salva(bool $acceso, int $eta): void {
    save_setting('pagine_pronte', json_encode(['acceso' => $acceso, 'eta' => isset(PP_ETA_SCELTE[$eta]) ? $eta : PP_ETA_PARTENZA]));
    pp_svuota($acceso ? 'impostazioni della velocità' : 'pagine pronte spente');
}

/**
 * Svuota: una generazione nuova. Con le impostazioni del database se ci sono (acceso, età), altrimenti tiene quelle di prima.
 * Le cartelle vecchie si tolgono a fine richiesta (pp_pulisci_vecchie).
 */
function pp_svuota(string $motivo = ''): void {
    try {
        $s = pp_stato() ?? ['sale' => bin2hex(random_bytes(16)), 'acceso' => true, 'eta' => PP_ETA_PARTENZA];
        if (function_exists('get_setting') && function_exists('db')) { try { $c = pp_cfg(); $s['acceso'] = $c['acceso']; $s['eta'] = $c['eta']; } catch (Throwable $e) {} }
        $s['g'] = bin2hex(random_bytes(8));
        $s['quando'] = time();
        $s['versione'] = pp_versione_cms();
        $s['snap'] = pp_segno_aggiornamenti();
        $s['motivo'] = mb_substr(preg_replace('/[\x00-\x1F]/', ' ', $motivo), 0, 120);
        pp_stato_scrivi($s);
        static $registrato = false;
        if (!$registrato) { $registrato = true; register_shutdown_function(fn() => pp_pulisci_vecchie(2.0)); }
    } catch (Throwable $e) {
        error_log('pagine pronte, svuota: ' . $e->getMessage());
    }
}

/**
 * Il segno degli aggiornamenti: l'ora della cartella degli snapshot, che cambia quando un pacchetto si applica in qualunque modo
 * (pannello, cron, Installa ora: il motore fa sempre uno snapshot prima). Se è diverso da quello salvato nello stato, le pagine
 * pronte non valgono più: un pacchetto del sito cambia le pagine senza cambiare la versione.
 */
function pp_segno_aggiornamenti(): int {
    $d = cms_radice() . '/aggiornamenti/snapshot';
    clearstatcache(true, $d);
    return (int)@filemtime($d);
}

/** Un pacchetto si sta applicando adesso (file di avanzamento non finito, più giovane di dieci minuti)? Allora non si salva niente. */
function pp_aggiornamento_in_corso(): bool {
    foreach (glob(cms_radice() . '/aggiornamenti/progresso-*.json') ?: [] as $f) {
        if ((int)@filemtime($f) < time() - 600) continue;
        $d = json_decode((string)@file_get_contents($f), true);
        if (is_array($d) && empty($d['finito'])) return true;
    }
    return false;
}

/** La versione del CMS (il file VERSIONE): se cambia, le pagine pronte non valgono più. */
function pp_versione_cms(): string {
    return trim((string)@file_get_contents(cms_radice() . '/VERSIONE'));
}

/** Toglie le cartelle delle generazioni vecchie, per al massimo $secondi. Ritorna i byte tolti. */
function pp_pulisci_vecchie(float $secondi = 2.0): int {
    $s = pp_stato(true);
    $fine = microtime(true) + $secondi;
    $tolti = 0;
    foreach ((array)@scandir(pp_dir()) as $n) {
        if (!is_string($n) || !preg_match('/^g-[a-f0-9]{16}$/', $n) || ($s && $n === 'g-' . $s['g'])) continue;
        $tolti += pp_togli_cartella(pp_dir() . '/' . $n, $fine);
        if (microtime(true) > $fine) break;
    }
    return $tolti;
}

function pp_togli_cartella(string $d, float $fine): int {
    $b = 0;
    if (is_link($d)) { @unlink($d); return 0; }
    foreach ((array)@scandir($d) as $n) {
        if (!is_string($n) || $n === '.' || $n === '..') continue;
        $p = $d . '/' . $n;
        if (is_dir($p) && !is_link($p)) $b += pp_togli_cartella($p, $fine);
        else { $b += (int)@filesize($p); @unlink($p); }
        if (microtime(true) > $fine) return $b;
    }
    @rmdir($d);
    return $b;
}

// ------------------------------------------------------------
// La richiesta: chiave, cookie, parametri
// ------------------------------------------------------------

/** Lo schema e l'host di questa richiesta, come li legge cms_origine(). */
function pp_origine(): string {
    return function_exists('cms_origine') ? strtolower(cms_origine()) : '';
}

/** Il percorso e i parametri dell'indirizzo, così come arrivano (niente decodifica: la chiave è l'indirizzo esatto). */
function pp_indirizzo(): array {
    $u = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $p = explode('?', $u, 2);
    return [$p[0] === '' ? '/' : $p[0], $p[1] ?? ''];
}

/** I parametri sono solo di tracciamento (utm_*, fbclid...)? Una query vuota vale sì. */
function pp_query_tracciamento(string $q): bool {
    if ($q === '') return true;
    if (strlen($q) > 2000) return false;
    foreach (explode('&', $q) as $parte) {
        if ($parte === '') continue;
        $k = urldecode(explode('=', $parte, 2)[0]);
        if (!preg_match(PP_QUERY_TRACCIAMENTO, $k)) return false;
    }
    return true;
}

/** Ci sono solo cookie che non cambiano la pagina? (nessun cookie: sì). Il cookie della sessione di PHP non è mai innocuo. */
function pp_cookie_innocui(): bool {
    $sess = (string)ini_get('session.name');
    foreach (array_keys($_COOKIE) as $n) {
        $n = (string)$n;
        if ($n === $sess || $n === 'PHPSESSID' || !preg_match(PP_COOKIE_INNOCUI, $n)) return false;
    }
    return true;
}

/** La variante della pagina: dipende solo dalle immagini che il browser accetta (WebP, AVIF), come sito_html(). */
function pp_variante(): string {
    $a = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    return 'w' . (str_contains($a, 'image/webp') ? '1' : '0') . 'a' . (str_contains($a, 'image/avif') ? '1' : '0');
}

/** Il file di una pagina nella generazione $g. */
function pp_file(array $s, string $origine, string $percorso, string $variante): string {
    $k = hash('sha256', $s['sale'] . "\x1f" . $origine . "\x1f" . $percorso . "\x1f" . $variante);
    return pp_dir() . '/g-' . $s['g'] . '/' . substr($k, 0, 2) . '/' . $k . '.html';
}

// ------------------------------------------------------------
// Servire dalla cache (in cima a sito/index.php, senza database)
// ------------------------------------------------------------

/**
 * Se c'è una pagina pronta per questa richiesta la manda e chiude. Altrimenti non fa niente e il sito costruisce la pagina.
 * Dopo averla mandata conta la visita per le Statistiche e fa partire il giro quotidiano, come una pagina costruita.
 */
function pp_servi(): void {
    if (function_exists('cms_demo') && cms_demo()) return; // 3.16.0: nella demo niente pagine pronte (si azzera ogni ora)
    try {
        // La generazione all'inizio della richiesta, prima di leggere il database: una pagina costruita mentre il pannello salvava
        // non si salva (pp_prova e pp_scrivi la confrontano con quella di quel momento).
        $s = pp_stato();
        $GLOBALS['pp_g_inizio'] = $s['g'] ?? '';
        if (PHP_SAPI === 'cli' || headers_sent()) return;
        $metodo = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($metodo !== 'GET' && $metodo !== 'HEAD') return;
        if (!$s || empty($s['acceso'])) return;
        [$percorso, $query] = pp_indirizzo();
        if (!pp_query_tracciamento($query) || !pp_cookie_innocui()) return;
        if (($s['versione'] ?? '') !== pp_versione_cms() || (int)($s['snap'] ?? -1) !== pp_segno_aggiornamenti()) return; // aggiornato: la pagina si rifà (e la generazione cambia al salvataggio)
        $f = pp_file($s, pp_origine(), $percorso, pp_variante());
        $grezzo = @file_get_contents($f);
        if ($grezzo === false) return;
        $a = strpos($grezzo, "\n");
        $h = $a !== false ? json_decode(substr($grezzo, 0, $a), true) : null;
        if (!is_array($h) || (int)($h['scade'] ?? 0) <= time() || ($h['g'] ?? '') !== $s['g']) { @unlink($f); return; }
        $corpo = substr($grezzo, $a + 1);
        $etag = (string)$h['etag'];
        $lm = gmdate('D, d M Y H:i:s', (int)$h['creata']) . ' GMT';
        // 304: con If-None-Match vale solo l'ETag; senza, If-Modified-Since. Niente CSP nel 304: il browser tiene quella della
        // pagina che ha già, con il suo nonce (una CSP nuova con un altro nonce bloccherebbe gli script della pagina in memoria).
        $inm = (string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
        $ims = (string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
        $uguale = $inm !== '' ? in_array($etag, array_map('trim', explode(',', $inm)), true) || trim($inm) === '*'
            : ($ims !== '' && ($t = strtotime($ims)) !== false && $t >= (int)$h['creata']);
        header_remove('Cache-Control'); header_remove('Pragma'); header_remove('Expires');
        if ($uguale) {
            http_response_code(304);
            header('ETag: ' . $etag);
            header('Last-Modified: ' . $lm);
            header('Cache-Control: no-cache');
            foreach ((array)$h['intestazioni'] as $x) if (stripos($x, 'Vary:') === 0) header($x);
            pp_conta('s');
            exit;
        }
        $nonce = function_exists('sicurezza_nonce') ? sicurezza_nonce() : rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        http_response_code(200);
        $visti = [];
        foreach ((array)$h['intestazioni'] as $x) {
            $x = str_replace(PP_SEGNAPOSTO_NONCE, $nonce, (string)$x);
            $nome = strtolower(trim(explode(':', $x, 2)[0]));
            header($x, !isset($visti[$nome]));
            $visti[$nome] = true;
        }
        header('Cache-Control: no-cache');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . $lm);
        header('X-Pagine-Pronte: servita');
        pp_conta('s');
        if ($metodo === 'HEAD') exit;
        $corpo = str_replace(PP_SEGNAPOSTO_NONCE, $nonce, $corpo);
        header('Content-Length: ' . strlen($corpo));
        echo $corpo;
        pp_dopo_aver_servito(rawurldecode($percorso));
        exit;
    } catch (Throwable $e) {
        error_log('pagine pronte, servi: ' . $e->getMessage());
    }
}

/**
 * Dopo una pagina servita dalla cache: la pagina parte (finish_request se il server lo sa fare), poi le Statistiche contano la
 * visita (evento sito_pagina_servita, come per una pagina costruita) e il giro quotidiano guarda se è ora. Il visitatore non aspetta.
 */
function pp_dopo_aver_servito(string $percorso): void {
    try {
        if (function_exists('litespeed_finish_request')) @litespeed_finish_request();
        elseif (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        else { @ob_flush(); @flush(); }
        $base = function_exists('cms_sito_base') ? cms_sito_base() : '';
        if ($base !== '' && ($percorso === $base || str_starts_with($percorso, $base . '/'))) $percorso = substr($percorso, strlen($base)) ?: '/';
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/functions.php';
        if (function_exists('cms_evento')) cms_evento('sito_pagina_servita', 200, $percorso);
        // 2.65.0: anche le pagine pronte contano per "Le AI e il tuo sito" (includes/seo-ai.php)
        if (is_file(__DIR__ . '/seo-ai.php')) { require_once __DIR__ . '/seo-ai.php'; if (function_exists('seo_ai_registra')) seo_ai_registra($percorso, 200); }
        if (is_file(__DIR__ . '/giro.php')) { require_once __DIR__ . '/giro.php'; if (function_exists('giro_da_visite')) giro_da_visite(); }
    } catch (Throwable $e) {
        error_log('pagine pronte, dopo: ' . $e->getMessage());
    }
}

/** Un byte nel conto del giorno: 's' servita dalla cache, 'c' costruita e salvata. */
function pp_conta(string $tipo): void {
    $d = pp_dir() . '/conti';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    @file_put_contents($d . '/' . ($tipo === 's' ? 's' : 'c') . '-' . date('Ymd'), $tipo === 's' ? 's' : 'c', FILE_APPEND);
}

// ------------------------------------------------------------
// Salvare una pagina costruita (sito_html, sito_rispondi)
// ------------------------------------------------------------

/** Una pagina può dire di non andare in cache (un widget con dati personali o che cambiano a ogni visita). */
function pp_no(string $motivo = ''): void {
    $GLOBALS['pp_no'] = $motivo !== '' ? $motivo : 'pagina';
}

/** Una pagina può dire fino a quando vale (un orario, una scadenza): conta la più vicina. Nel passato o oltre un anno: ignorata. */
function pp_scade(int $quando): void {
    if ($quando <= time() || $quando > time() + 31536000) return;
    $GLOBALS['pp_scade'] = min((int)($GLOBALS['pp_scade'] ?? PHP_INT_MAX), $quando);
}

/** Il sito costruisce una pagina che si può salvare (la mappa degli indirizzi: home, pagine, articoli, blog, archivi, glossario). */
function pp_pagina_della_mappa(): void {
    $GLOBALS['pp_mappa'] = true;
    if (!array_key_exists('pp_g_inizio', $GLOBALS)) { $s = pp_stato(); $GLOBALS['pp_g_inizio'] = $s['g'] ?? ''; }
}

/**
 * Questa risposta si salva? Si decide quando l'HTML è pronto (sito_html): codice 200, GET senza parametri, nessun cookie che non
 * conosciamo, nessuna sessione aperta, l'indirizzo del sito giusto (schema e host della richiesta uguali a quelli salvati: un
 * Host o un X-Forwarded-Proto falsi non scrivono mai una pagina), nessun segno di gettone o di widget personale. Se sì prepara
 * la voce (scrive il file in pp_scrivi, quando le intestazioni sono partite) e ritorna le intestazioni in più.
 */
function pp_prova(int $codice, string $html): array {
    $GLOBALS['pp_voce'] = null;
    if (function_exists('cms_demo') && cms_demo()) return []; // 3.16.0: nella demo niente pagine pronte
    try {
        if (empty($GLOBALS['pp_mappa']) || $codice !== 200 || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || PHP_SAPI === 'cli') return [];
        if (!empty($GLOBALS['pp_no']) || (defined('SITO_ANTEPRIMA') && SITO_ANTEPRIMA) || session_status() === PHP_SESSION_ACTIVE) return [];
        [$percorso, $query] = pp_indirizzo();
        if ($query !== '' || !pp_cookie_innocui()) return [];
        $cfg = pp_cfg();
        $s = pp_stato();
        if (!$cfg['acceso']) { if ($s && !empty($s['acceso'])) pp_svuota('pagine pronte spente'); return []; }
        if (pp_aggiornamento_in_corso()) return [];
        if (!$s || empty($s['acceso']) || (int)($s['eta'] ?? 0) !== $cfg['eta'] || ($s['versione'] ?? '') !== pp_versione_cms() || (int)($s['snap'] ?? -1) !== pp_segno_aggiornamenti()) {
            // Generazione nuova; questa pagina non si salva (era partita con la generazione di prima): si salva la prossima.
            pp_svuota(!$s ? 'prima pagina' : 'impostazioni o versione cambiate');
            return [];
        }
        if (($GLOBALS['pp_g_inizio'] ?? '') !== $s['g']) return [];
        $origine = pp_origine();
        // L'indirizzo del sito scritto (installatore o pannello): senza, cms_url_sito() lo prenderebbe dalla richiesta stessa e il
        // confronto non proverebbe niente. Allora niente cache.
        if ((string)(function_exists('cms_impostazione') ? cms_impostazione('sito_url', '') : '') === '') return [];
        $sito = strtolower((string)preg_replace('~^(https?://[^/]+).*$~i', '$1', function_exists('cms_url_sito') ? cms_url_sito() : ''));
        if ($origine === '' || $origine !== $sito) return [];
        if (preg_match(PP_SEGNI_NO, $html)) return [];
        // Il segnaposto del nonce scritto nella pagina (un testo, un commento): servendola diventerebbe il nonce vero. Niente cache.
        if (str_contains($html, PP_SEGNAPOSTO_NONCE)) return [];
        foreach (headers_list() as $x) {
            if (stripos($x, 'Set-Cookie:') === 0) return [];
            if (stripos($x, 'Cache-Control:') === 0 && preg_match('/no-store|private/i', $x)) return [];
            if (stripos($x, 'Location:') === 0) return [];
        }
        if (function_exists('disk_free_space') && ($libero = @disk_free_space(pp_dir())) !== false && $libero < 50 * 1048576) return [];
        $adesso = time();
        $scade = min($adesso + $cfg['eta'], strtotime('tomorrow'), (int)($GLOBALS['pp_scade'] ?? PHP_INT_MAX), pp_prossima_uscita());
        if ($scade <= $adesso + 5) return [];
        $nonce = function_exists('sicurezza_nonce') ? sicurezza_nonce() : '';
        $variante = pp_variante();
        $neutro = $nonce !== '' ? str_replace($nonce, PP_SEGNAPOSTO_NONCE, $html) : $html;
        $etag = 'W/"' . substr(hash('sha256', $neutro . $variante), 0, 24) . '"';
        $GLOBALS['pp_voce'] = ['file' => pp_file($s, $origine, $percorso, $variante), 'g' => $s['g'], 'scade' => $scade, 'creata' => $adesso, 'etag' => $etag, 'nonce' => $nonce];
        return ['Cache-Control: no-cache', 'ETag: ' . $etag, 'Last-Modified: ' . gmdate('D, d M Y H:i:s', $adesso) . ' GMT', 'X-Pagine-Pronte: salvata'];
    } catch (Throwable $e) {
        error_log('pagine pronte, prova: ' . $e->getMessage());
        $GLOBALS['pp_voce'] = null;
        return [];
    }
}

/** Scrive la pagina preparata da pp_prova, con le intestazioni già impostate (CSP compresa, con il segnaposto del nonce). */
function pp_scrivi(string $corpo): void {
    $v = $GLOBALS['pp_voce'] ?? null;
    $GLOBALS['pp_voce'] = null;
    if (!$v) return;
    try {
        $s = pp_stato(true);
        if (!$s || $s['g'] !== $v['g']) return; // la generazione è cambiata mentre la pagina si costruiva: non si salva
        $int = [];
        foreach (headers_list() as $x) {
            if (stripos($x, 'Set-Cookie:') === 0) return;
            if (!preg_match(PP_INTESTAZIONI, $x)) continue;
            $int[] = $v['nonce'] !== '' ? str_replace($v['nonce'], PP_SEGNAPOSTO_NONCE, $x) : $x;
        }
        $neutro = $v['nonce'] !== '' ? str_replace($v['nonce'], PP_SEGNAPOSTO_NONCE, $corpo) : $corpo;
        $testa = json_encode(['g' => $v['g'], 'scade' => $v['scade'], 'creata' => $v['creata'], 'etag' => $v['etag'], 'intestazioni' => $int], JSON_UNESCAPED_SLASHES);
        $dir = dirname($v['file']);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return;
        $tmp = $v['file'] . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $testa . "\n" . $neutro, LOCK_EX) === false || !@rename($tmp, $v['file'])) { @unlink($tmp); return; }
        pp_conta('c');
    } catch (Throwable $e) {
        error_log('pagine pronte, scrivi: ' . $e->getMessage());
    }
}

/** Il momento della prossima pubblicazione programmata (articoli e pagine): fin lì valgono le pagine pronte. PHP_INT_MAX se nessuna. */
function pp_prossima_uscita(): int {
    static $t = null;
    if ($t !== null) return $t;
    $t = PHP_INT_MAX;
    if (!function_exists('db')) return $t;
    $q = [
        'SELECT MIN(TIMESTAMP(publish_date, publish_time)) FROM ' . tbl('articles') . " WHERE cestino IS NULL AND status IN ('published','scheduled') AND TIMESTAMP(publish_date, publish_time) > NOW()",
        'SELECT MIN(publish_at) FROM ' . tbl('pages') . " WHERE cestino IS NULL AND status = 'published' AND publish_at > NOW()",
    ];
    foreach ($q as $sql) {
        try { $v = db()->query($sql)->fetchColumn(); if ($v && ($x = strtotime((string)$v)) !== false) $t = min($t, $x); } catch (Throwable $e) {}
    }
    return $t;
}

// ------------------------------------------------------------
// Il pannello: quando si svuota da sola
// ------------------------------------------------------------

/**
 * Le richieste del pannello che leggono e basta (passano dal controllo CSRF ma non cambiano niente del sito pubblico): l'anteprima
 * della tela, le versioni, le ricerche dei collegamenti, l'analisi SEO del testo, il controllo della velocità, il salvataggio di una
 * bozza nell'editor (la bozza non si vede sul sito).
 */
function pp_pannello_sola_lettura(): bool {
    $pag = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : (is_string($_GET['azione'] ?? null) ? $_GET['azione'] : '');
    if ($pag === 'link-api.php') return true;
    // Il controllo della versione nuova che la dashboard fa da sola a ogni apertura: legge e basta.
    if ($pag === 'aggiornamenti.php' && ($_POST['action'] ?? '') === 'versione_controlla') return true;
    if ($pag === 'editor-api.php') {
        if (in_array($azione, ['disegna', 'revisioni', 'revisione', 'confronta', 'markdown', 'media', 'video'], true)) return true;
        if ($azione === 'salva' && empty($_POST['pubblica'])) return pp_bozza_davvero((int)($_POST['id'] ?? 0), (string)($_POST['tipo'] ?? ''));
        return false;
    }
    if ($pag === 'seo-api.php') return in_array($azione, ['analisi', 'jsonld', 'sedi_cerca', 'ispeziona'], true);
    if ($pag === 'seo-velocita.php') return in_array($azione, ['controlla', 'google'], true);
    return false;
}

/**
 * Il salvataggio senza Pubblica di una pagina dell'editor tocca solo la bozza se la pagina c'è già pubblicata con l'editor; se la
 * pagina non ha ancora una struttura pubblicata, editor_salva scrive anche la struttura vera (e allora il sito cambia). Nel
 * dubbio no.
 */
function pp_bozza_davvero(int $id, string $tipo): bool {
    if ($id <= 0 || !function_exists('editor_tipo_valido') || !function_exists('editor_pagina')) return false;
    try {
        $tipo = editor_tipo_valido($tipo);
        if ($tipo === 'modelli' || (function_exists('editor_contenitore') && editor_contenitore($tipo))) return false;
        $p = editor_pagina($id, $tipo);
        return $p && (string)($p['struttura'] ?? '') !== '';
    } catch (Throwable $e) { return false; }
}

/** Una richiesta del pannello che passa il controllo CSRF: svuota adesso e di nuovo a fine richiesta (dopo le scritture). */
function pp_pannello_cambio(): void {
    static $fatto = false;
    if ($fatto || pp_pannello_sola_lettura()) return;
    $fatto = true;
    $chi = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'pannello'));
    pp_svuota('pannello: ' . $chi);
    register_shutdown_function(fn() => pp_svuota('pannello: ' . $chi));
}

// ------------------------------------------------------------
// Numeri per il pannello e per la Pulizia
// ------------------------------------------------------------

/** Pagine servite e costruite negli ultimi $giorni, file e peso della generazione corrente. */
function pp_numeri(int $giorni = 7): array {
    $s = pp_stato(true);
    $out = ['servite' => 0, 'costruite' => 0, 'oggi_servite' => 0, 'oggi_costruite' => 0, 'file' => 0, 'byte' => 0, 'quando' => (int)($s['quando'] ?? 0), 'motivo' => (string)($s['motivo'] ?? '')];
    for ($i = 0; $i < $giorni; $i++) {
        $d = date('Ymd', strtotime("-$i days"));
        $sv = (int)@filesize(pp_dir() . '/conti/s-' . $d); $co = (int)@filesize(pp_dir() . '/conti/c-' . $d);
        $out['servite'] += $sv; $out['costruite'] += $co;
        if ($i === 0) { $out['oggi_servite'] = $sv; $out['oggi_costruite'] = $co; }
    }
    $tot = $out['servite'] + $out['costruite'];
    $out['percentuale'] = $tot > 0 ? (int)round($out['servite'] * 100 / $tot) : null;
    $peso = pp_peso();
    $out['file'] = $peso['file']; $out['byte'] = $peso['byte']; $out['tutte_byte'] = $peso['tutte_byte'];
    return $out;
}

/** File e byte della generazione corrente e di tutta la cartella (generazioni vecchie e conti compresi). */
function pp_peso(): array {
    $s = pp_stato(true);
    $out = ['file' => 0, 'byte' => 0, 'tutte_byte' => 0];
    if (!is_dir(pp_dir())) return $out;
    try {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(pp_dir(), FilesystemIterator::SKIP_DOTS));
        $cur = $s ? '/g-' . $s['g'] . '/' : null;
        foreach ($it as $f) {
            if (!$f->isFile()) continue;
            $b = (int)$f->getSize();
            $out['tutte_byte'] += $b;
            if ($cur && str_contains(str_replace('\\', '/', $f->getPathname()), $cur) && str_ends_with($f->getFilename(), '.html')) { $out['file']++; $out['byte'] += $b; }
        }
    } catch (Throwable $e) {}
    return $out;
}

/** Toglie tutto quello che la cache ha sul disco (la Pulizia): pagine, generazioni vecchie e conti più vecchi di 30 giorni. Ritorna i byte. */
function pp_togli_tutto(): int {
    $prima = pp_peso()['tutte_byte'];
    pp_svuota('pulizia');
    pp_pulisci_vecchie(20.0);
    foreach ((array)@scandir(pp_dir() . '/conti') as $n) {
        if (is_string($n) && preg_match('/^[sc]-(\d{8})$/', $n, $m) && $m[1] < date('Ymd', strtotime('-30 days'))) @unlink(pp_dir() . '/conti/' . $n);
    }
    return max(0, $prima - pp_peso()['tutte_byte']);
}
