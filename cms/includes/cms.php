<?php
/**
 * Il CMS: nome, versione, radice, prefisso delle tabelle, base URL, impostazioni con i valori di partenza, moduli.
 *
 * Questo file lo carica config.php per primo (dopo config.local.php) e non tocca il database: le funzioni che
 * leggono le impostazioni passano da get_setting() quando il database c'è e, se manca una voce, dal predefinito
 * che i moduli dichiarano (moduli/<nome>/modulo.php, chiave 'impostazioni'). Così il nucleo non contiene niente
 * scritto fisso di un sito: il nome, l'indirizzo, l'email, le pagine speciali li dice l'installazione (impostazioni)
 * oppure il modulo del sito (moduli/<nome>/).
 *
 * Il CMS gira nella radice del dominio o in una sottocartella: cms_base() è il percorso della sua cartella
 * ('' nella radice, per esempio '/cms' in una sottocartella), ricavato da DOCUMENT_ROOT o fissato con CMS_BASE nel config.local.php.
 */

// Chi carica questo file prima di config.php (i file ponte dei moduli, index.php) trova comunque le costanti del config.local.php.
if (!defined('DB_NAME') && !defined('CMS_INSTALLER') && is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
if (!defined('CMS_NOME')) define('CMS_NOME', 'plumeCMS');          // nome del prodotto, scelto il 26 ottobre 2026
if (!defined('CMS_PREFISSO')) define('CMS_PREFISSO', 'newdf_');     // il prefisso delle tabelle; l'installatore lo scrive nel config.local.php

/** La cartella del CMS sul disco (quella con includes/, admin/, sito/). */
function cms_radice(): string {
    return dirname(__DIR__);
}

if (!defined('CMS_ADMIN')) define('CMS_ADMIN', dirname(__DIR__) . '/admin'); // per le pagine dei moduli: gli include del pannello

/** La versione del CMS (file VERSIONE nella radice). */
/**
 * 2.29.1: un testo UTF-8 in lettere ASCII ("Caffè Città" -> "Caffe Citta"), per slug e nomi dei campi. Su un hosting vero l'estensione
 * iconv manca e l'installatore si fermava con "Call to undefined function iconv()": qui iconv se c'è, altrimenti intl
 * (Transliterator), altrimenti una tabella delle lettere accentate. I caratteri che restano fuori si tolgono.
 */
function cms_ascii(string $s): string {
    if (function_exists('iconv')) { $a = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); if (is_string($a) && $a !== '') return $a; }
    if (class_exists('Transliterator')) { $tr = \Transliterator::create('Any-Latin; Latin-ASCII'); if ($tr) { $a = $tr->transliterate($s); if (is_string($a)) return (string)preg_replace('/[^\x20-\x7E]/', '', $a); } }
    static $mappa = null;
    if ($mappa === null) {
        $da = 'ÀÁÂÃÄÅàáâãäåÈÉÊËèéêëÌÍÎÏìíîïÒÓÔÕÖØòóôõöøÙÚÛÜùúûüÝýÿÑñÇçŠšŽžĆćČčĐđŁłŃńŚśŹźŻżĘęĄąŐőŰű';
        $a  = 'AAAAAAaaaaaaEEEEeeeeIIIIiiiiOOOOOOooooooUUUUuuuuYyyNnCcSsZzCcCcDdLlNnSsZzZzEeAaOoUu';
        $mappa = [];
        $lettere = preg_split('//u', $da, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($lettere as $i => $l) $mappa[$l] = $a[$i];
        $mappa += ['Æ' => 'AE', 'æ' => 'ae', 'Œ' => 'OE', 'œ' => 'oe', 'ß' => 'ss', '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', '€' => 'EUR'];
    }
    return (string)preg_replace('/[^\x20-\x7E]/', '', strtr($s, $mappa));
}

function cms_versione(): string {
    static $v = null;
    if ($v !== null) return $v;
    $f = cms_radice() . '/VERSIONE';
    return $v = is_file($f) ? trim((string)file_get_contents($f)) : '0.0.0';
}

/** C'è un'installazione? Vuol dire: esiste includes/config.local.php con le credenziali. */
function cms_installato(): bool {
    return is_file(__DIR__ . '/config.local.php');
}

/** 3.16.0: questa installazione è la demo di plumeCMS? (define('CMS_DEMO', true) nel config.local.php; includes/demo.php) */
function cms_demo(): bool {
    return defined('CMS_DEMO') && CMS_DEMO === true;
}

/**
 * Il percorso della cartella del CMS nell'indirizzo: '' se sta nella radice del dominio, '/cms' se sta in /cms/.
 * Da CMS_BASE se il config lo dice; altrimenti dalla posizione della cartella rispetto a DOCUMENT_ROOT; in ultimo
 * dallo script in esecuzione. Da riga di comando, senza altre informazioni, ''.
 */
function cms_base(): string {
    static $b = null;
    if ($b !== null) return $b;
    if (defined('CMS_BASE')) return $b = rtrim((string)CMS_BASE, '/');
    $pulisci = fn(string $p) => rtrim(str_replace('\\', '/', (string)(realpath($p) ?: $p)), '/');
    $radice = $pulisci(cms_radice());
    $doc = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($doc !== '') {
        $doc = $pulisci($doc);
        if ($radice === $doc) return $b = '';
        if (str_starts_with($radice, $doc . '/')) return $b = substr($radice, strlen($doc));
    }
    $file = (string)($_SERVER['SCRIPT_FILENAME'] ?? '');
    $nome = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if ($file !== '' && $nome !== '') {
        $file = $pulisci($file);
        if (str_starts_with($file, $radice . '/')) {
            $rel = substr($file, strlen($radice));
            if (str_ends_with($nome, $rel)) return $b = substr($nome, 0, -strlen($rel));
        }
    }
    return $b = '';
}

/** Lo schema e l'host della richiesta in corso ('' da riga di comando). */
function cms_origine(): string {
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return '';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    return ($https ? 'https' : 'http') . '://' . $host;
}

/**
 * L'indirizzo del sito pubblico: l'impostazione sito_url (scritta dall'installatore o dal pannello), altrimenti il
 * predefinito del modulo del sito, altrimenti quello rilevato dalla richiesta (schema, host e cartella del CMS).
 * Senza slash finale.
 */
function cms_url_sito(): string {
    static $u = null;
    if ($u !== null) return $u;
    $v = (string)cms_impostazione('sito_url', '');
    if ($v === '') { $o = cms_origine(); $v = $o !== '' ? $o . cms_base() : ''; }
    return $u = rtrim($v, '/');
}

/**
 * Il sito pubblico in una cartella (https://esempio.it/test): le viste scrivono i link dalla radice ("/blog/"),
 * qui diventano "/test/blog/". Tocca solo gli attributi che portano un indirizzo e che cominciano con una sola barra;
 * lascia stare "//host", gli indirizzi con lo schema e quelli che hanno già la cartella davanti (assets, immagini).
 * Nella radice del dominio non cambia niente. Dalla 1.1.7.
 */
function cms_con_cartella(string $html): string {
    $b = cms_sito_base();
    if ($b === '') return $html;
    $c = preg_quote(ltrim($b, '/'), '~');
    return (string)preg_replace('~(\s(?:href|src|action|formaction|poster|data-src)=)(["\'])/(?!/)(?!' . $c . '(?:[/"\'?#]|$))~i', '$1$2' . $b . '/', $html);
}

/** Il percorso del sito pubblico nell'indirizzo ('' nella radice del dominio, '/sub' in una sottocartella). */
function cms_sito_base(): string {
    $p = (string)parse_url(cms_url_sito(), PHP_URL_PATH);
    return rtrim($p, '/');
}

/** L'indirizzo assoluto del pannello, per esempio https://www.esempio.it/cms/admin/. */
function cms_url_pannello(): string {
    $o = cms_url_sito();
    $origine = preg_replace('~^(https?://[^/]+).*$~', '$1', $o) ?: cms_origine();
    return $origine . cms_base() . '/admin/';
}

// ------------------------------------------------------------
// Impostazioni: database, poi i predefiniti dei moduli
// ------------------------------------------------------------

/** Un'impostazione: dal database se c'è (get_setting), altrimenti il predefinito del modulo, altrimenti $predefinito. */
function cms_impostazione(string $chiave, $predefinito = null) {
    static $cache = [];
    if (!array_key_exists($chiave, $cache)) {
        $v = null;
        if (function_exists('get_setting')) {
            try { $v = get_setting($chiave, null); } catch (Throwable $e) { $v = null; }
        }
        $cache[$chiave] = $v;
    }
    $v = $cache[$chiave];
    if ($v !== null && $v !== '') return $v;
    $m = cms_predefinito($chiave);
    return $m !== null ? $m : $predefinito;
}

/** Il predefinito di un'impostazione dichiarato da un modulo (chiave 'impostazioni' del manifesto). */
function cms_predefinito(string $chiave) {
    foreach (cms_moduli() as $m) {
        if (array_key_exists($chiave, $m['impostazioni'] ?? [])) return $m['impostazioni'][$chiave];
    }
    return null;
}

/** La cartella e l'indirizzo delle immagini caricate: uploads/ dentro il CMS, salvo diversa dichiarazione (config o modulo). */
function cms_uploads_dir(): string {
    if (defined('CMS_UPLOADS')) return rtrim((string)CMS_UPLOADS, '/');
    $m = cms_predefinito('uploads_dir');
    return $m !== null ? rtrim((string)$m, '/') : cms_radice() . '/uploads';
}

function cms_uploads_url(): string {
    if (defined('CMS_UPLOADS_URL')) return rtrim((string)CMS_UPLOADS_URL, '/');
    $m = cms_predefinito('uploads_url');
    return $m !== null ? rtrim((string)$m, '/') : cms_base() . '/uploads';
}

// ------------------------------------------------------------
// Moduli: moduli/<nome>/modulo.php ritorna un array (il manifesto)
// ------------------------------------------------------------

/**
 * I moduli presenti, nome => manifesto. Il manifesto è l'array che modulo.php ritorna; chiavi (tutte facoltative):
 *   etichetta, versione, descrizione
 *   impostazioni    => [chiave => valore di partenza]           (cms_impostazione li usa come ripiego)
 *   tipi_contenuto  => [chiave => definizione]                  (come contenuti_tipi(): tabella, etichette, campi)
 *   menu            => [voci del pannello]                      (stesso formato di admin-header.php: nome, url, icona, attivo, sottovoci)
 *   pannello        => [nome => file]                           (pagine del pannello: admin/<nome>.php le serve con cms_pagina_modulo)
 *   rotte           => [['percorso' => regex, 'file' => ...]]   (prevista per gli indirizzi pubblici di un modulo: oggi nessun codice la legge)
 *   installa        => callable                                 (crea le sue tabelle; la chiama l'installatore e cms_installa)
 *   cron            => [callable]                               (passi del cron giornaliero)
 *   cron_spesso     => [callable]                               (2.0.0: passi del giro frequente, quello della newsletter)
 *   widget          => [file]                                   (widget dell'editor da caricare con editor_registra_widget)
 *   azioni          => [nome => callable]                       (azioni dei pacchetti del pannello Aggiornamenti)
 *   filtri          => [nome => callable]                       (cms_filtro: il modulo cambia un valore del nucleo)
 *   eventi          => [nome => callable]                       (cms_evento: il nucleo avvisa, il modulo fa)
 */
function cms_moduli(): array {
    static $m = null;
    if ($m !== null) return $m;
    $m = [];
    foreach (glob(cms_radice() . '/moduli/*/modulo.php') ?: [] as $f) {
        $nome = basename(dirname($f));
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $nome) || is_file(dirname($f) . '/DISATTIVO')) continue;
        try {
            $def = require $f;
        } catch (Throwable $e) {
            error_log("cms: modulo $nome non caricato: " . $e->getMessage());
            continue;
        }
        if (!is_array($def)) continue;
        $m[$nome] = $def + ['nome' => $nome, 'etichetta' => ucfirst($nome), 'versione' => '', 'cartella' => dirname($f)];
    }
    // 2.0.0: gli addon (addon/<nome>/modulo.php) sono moduli che arrivano con il prodotto e si accendono dal pannello,
    // Impostazioni > Addon. Quelli accesi sono scritti in moduli/addon-attivi.json (fuori dagli aggiornamenti, dentro la copia del sito).
    // 2.47.0: la console Hubble (addon/hubble/) c'è solo su hubble.plumecms.it (decisione di Danilo). Su ogni altro sito, in una
    // richiesta web, l'addon non si carica e a fine pagina si spegne e si toglie (cms_hubble_console_togli). Da riga di comando
    // (cron) si carica come prima e non si toglie niente: lì l'host della richiesta non c'è, e la console non deve fermarsi.
    $consoleNo = cms_hubble_web() && is_dir(cms_radice() . '/addon/hubble') && !cms_hubble_console_qui();
    if ($consoleNo && !defined('CMS_INSTALLER')) register_shutdown_function('cms_hubble_console_togli');
    foreach (cms_addon_attivi() as $nome) {
        $f = cms_radice() . '/addon/' . $nome . '/modulo.php';
        if (isset($m[$nome]) || !is_file($f)) continue;
        if ($nome === 'hubble' && $consoleNo) continue;
        // 2.68.0: la vendita delle licenze (addon licenze-vendita) vive solo sul sito ufficiale (plumecms.it): altrove, in una richiesta
        // web, non si carica anche se qualcuno l'avesse scritto fra gli accesi. Da riga di comando (cron) sì, come la console.
        if ($nome === 'licenze-vendita' && cms_hubble_web() && !cms_sito_ufficiale_qui()) continue;
        try {
            $def = require $f;
        } catch (Throwable $e) {
            error_log("cms: addon $nome non caricato: " . $e->getMessage());
            continue;
        }
        if (!is_array($def)) continue;
        $m[$nome] = $def + ['nome' => $nome, 'etichetta' => ucfirst($nome), 'versione' => '', 'cartella' => dirname($f), 'addon' => true];
    }
    return $m;
}

// ------------------------------------------------------------
// 2.47.0: la console Hubble solo su hubble.plumecms.it
// ------------------------------------------------------------

/** L'unico host dove vive la console Hubble (l'indirizzo completo, per il lato sito, è HUBBLE_UFFICIALI in includes/hubble.php). */
const CMS_HUBBLE_HOST = 'hubble.plumecms.it';

/** Una richiesta web (con l'host della richiesta)? Da riga di comando no. */
function cms_hubble_web(): bool {
    return PHP_SAPI !== 'cli' && (string)($_SERVER['HTTP_HOST'] ?? '') !== '';
}

/**
 * Questo sito è la console Hubble? Sì se l'host della richiesta oppure l'host dell'indirizzo del sito (sito_url) è esattamente
 * hubble.plumecms.it. Solo per le prove: CMS_HUBBLE_CONSOLE_PROVA a true nel config.local.php fa console un sito qualunque.
 * Due strade apposta: la console non deve mai riconoscersi "normale" per un indirizzo del sito scritto male.
 */
function cms_hubble_console_qui(): bool {
    static $si = null;
    if ($si !== null) return $si;
    if (defined('CMS_HUBBLE_CONSOLE_PROVA') && CMS_HUBBLE_CONSOLE_PROVA === true) return $si = true;
    $h = strtolower((string)preg_replace('/:\d+$/', '', trim((string)($_SERVER['HTTP_HOST'] ?? ''))));
    if ($h === CMS_HUBBLE_HOST) return $si = true;
    // L'impostazione letta direttamente (non cms_url_sito(), che si ricorda il valore per tutta la richiesta): senza database
    // ancora pronto la risposta non si ricorda, e il sito non si considera "normale" per questo.
    if (!function_exists('get_setting')) return false;
    try { $u = strtolower((string)parse_url((string)get_setting('sito_url', ''), PHP_URL_HOST)); } catch (Throwable $e) { return false; }
    return $si = ($u === CMS_HUBBLE_HOST);
}

/**
 * A fine pagina, su un sito che non è la console: l'addon hubble si spegne (se era acceso, con un avviso nella dashboard) e la
 * sua cartella si cancella. I dati della console nel database restano (tabelle hc_*): non servono a nessuno, ma non si buttano.
 * Mai da riga di comando, mai sulla console, mai durante l'installazione.
 */
function cms_hubble_console_togli(): void {
    try {
        if (!cms_hubble_web() || cms_hubble_console_qui()) return;
        $dir = cms_radice() . '/addon/hubble';
        if (!is_dir($dir) || is_link($dir)) return;
        $acceso = in_array('hubble', cms_addon_attivi(), true);
        if ($acceso) {
            require_once __DIR__ . '/addon.php';
            addon_scrivi(array_values(array_diff(cms_addon_attivi(), ['hubble'])));
        }
        $tolto = cms_cancella_cartella($dir);
        if (function_exists('save_setting') && function_exists('db')) {
            if ($acceso) save_setting('hubble_avviso', json_encode(['quando' => time(), 'tipo' => 'console', 'testo' => 'La console Hubble ora vive solo su hubble.plumecms.it: su questo sito l\'addon "Hubble, la console" è stato spento e tolto. Pagine, contenuti e impostazioni del sito non cambiano.', 'link' => 'addon.php'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            if (!function_exists('sicurezza_log')) @include_once __DIR__ . '/sicurezza.php';
            if (function_exists('sicurezza_log')) sicurezza_log('hubble', '', 0, 'addon "Hubble, la console" ' . ($acceso ? 'spento e ' : '') . ($tolto ? 'tolto' : 'non tolto del tutto (permessi)') . ': la console vive solo su ' . CMS_HUBBLE_HOST);
        }
    } catch (Throwable $e) {
        error_log('cms: addon hubble non tolto: ' . $e->getMessage());
    }
}

// ------------------------------------------------------------
// 2.68.0: il sito ufficiale di plumeCMS (la vendita delle licenze)
// ------------------------------------------------------------

/** Gli host del sito ufficiale, dove vive l'addon licenze-vendita (l'indirizzo completo per i siti è VERSIONE_SITO_UFFICIALE). */
const CMS_SITO_UFFICIALE_HOST = ['plumecms.it', 'www.plumecms.it'];

/**
 * Questo sito è il sito ufficiale di plumeCMS? Sì se l'host della richiesta oppure quello di sito_url è plumecms.it (o www.).
 * Stessa logica della console Hubble (cms_hubble_console_qui). Solo per le prove: CMS_SITO_UFFICIALE_PROVA a true nel
 * config.local.php fa ufficiale un sito qualunque.
 */
function cms_sito_ufficiale_qui(): bool {
    static $si = null;
    if ($si !== null) return $si;
    if (defined('CMS_SITO_UFFICIALE_PROVA') && CMS_SITO_UFFICIALE_PROVA === true) return $si = true;
    $h = strtolower((string)preg_replace('/:\d+$/', '', trim((string)($_SERVER['HTTP_HOST'] ?? ''))));
    if (in_array($h, CMS_SITO_UFFICIALE_HOST, true)) return $si = true;
    if (!function_exists('get_setting')) return false;
    try { $u = strtolower((string)parse_url((string)get_setting('sito_url', ''), PHP_URL_HOST)); } catch (Throwable $e) { return false; }
    return $si = in_array($u, CMS_SITO_UFFICIALE_HOST, true);
}

/** Cancella una cartella con tutto quello che c'è dentro, senza seguire i collegamenti simbolici. Vero se non c'è più. */
function cms_cancella_cartella(string $dir): bool {
    if (is_link($dir) || is_file($dir)) return @unlink($dir);
    if (!is_dir($dir)) return true;
    foreach ((array)@scandir($dir) as $f) {
        if ($f === '.' || $f === '..' || $f === '') continue;
        cms_cancella_cartella($dir . '/' . $f);
    }
    return @rmdir($dir);
}

/** I nomi degli addon accesi (moduli/addon-attivi.json). Solo nomi validi, senza doppioni. */
function cms_addon_attivi(): array {
    $f = cms_radice() . '/moduli/addon-attivi.json';
    $l = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
    return array_values(array_unique(array_filter(is_array($l) ? $l : [], fn($n) => is_string($n) && preg_match('/^[a-z][a-z0-9_-]{0,40}$/', $n))));
}

function cms_modulo(string $nome): ?array {
    return cms_moduli()[$nome] ?? null;
}

/** La cartella di un modulo sul disco e il suo indirizzo (per gli asset). */
function cms_modulo_dir(string $nome): string {
    return !empty(cms_modulo($nome)['addon']) ? cms_radice() . '/addon/' . $nome : cms_radice() . '/moduli/' . $nome;
}

function cms_modulo_url(string $nome): string {
    return !empty(cms_modulo($nome)['addon']) ? cms_base() . '/addon/' . $nome : cms_base() . '/moduli/' . $nome;
}

/** Un valore passa per i filtri dei moduli: ognuno riceve il valore e gli argomenti e ritorna il valore nuovo. */
function cms_filtro(string $nome, $valore, ...$arg) {
    foreach (cms_moduli() as $m) {
        $f = $m['filtri'][$nome] ?? null;
        if ($f && is_callable($f)) $valore = $f($valore, ...$arg);
    }
    // temi: il tema attivo del sito (includes/temi.php) passa per ultimo. Un suo errore spegne il tema, non il sito.
    if (!empty($GLOBALS['tema_ganci']['filtri'][$nome]) && function_exists('temi_gancio') && ($f = temi_gancio('filtri', $nome))) {
        try { $valore = $f($valore, ...$arg); } catch (Throwable $e) { temi_guasto($GLOBALS['tema_sito'], $e->getMessage() . " (filtro $nome)"); }
    }
    return $valore;
}

/** Un evento: ogni modulo che lo ascolta viene chiamato con gli argomenti. */
function cms_evento(string $nome, ...$arg): void {
    foreach (cms_moduli() as $m) {
        $f = $m['eventi'][$nome] ?? null;
        if ($f && is_callable($f)) $f(...$arg);
    }
    if (!empty($GLOBALS['tema_ganci']['eventi'][$nome]) && function_exists('temi_gancio') && ($f = temi_gancio('eventi', $nome))) {
        try { $f(...$arg); } catch (Throwable $e) { temi_guasto($GLOBALS['tema_sito'], $e->getMessage() . " (evento $nome)"); }
    }
}

/** Tutte le voci di una chiave a elenco dei manifesti (menu, rotte, widget, cron...), in ordine di modulo. */
function cms_moduli_elenco(string $chiave): array {
    $out = [];
    foreach (cms_moduli() as $nome => $m) foreach ((array)($m[$chiave] ?? []) as $k => $v) $out[] = ['modulo' => $nome, 'chiave' => $k, 'valore' => $v];
    return $out;
}

/** Serve una pagina del pannello dichiarata da un modulo (lo shim admin/<nome>.php chiama questa funzione). */
function cms_pagina_modulo(string $modulo, string $pagina): void {
    $m = cms_modulo($modulo);
    $f = $m['pannello'][$pagina] ?? $m['api'][$pagina] ?? null;
    if (!$m || !$f || !is_file($f)) { http_response_code(404); exit('Pagina del modulo non trovata.'); }
    require $f;
}

/**
 * Le voci di menu dei moduli dentro il menu del pannello. Una voce del modulo: nome, url, icona, attivo (i file che la
 * accendono), attivo_tipo (il ?tipo= che la accende), sotto (sottovoci), admin (solo amministratore), dopo (il nome della
 * voce del nucleo dopo cui va) oppure gruppo (il nome del gruppo in cui entra come sottovoce). $qui e $tipo: la pagina aperta.
 */
function cms_menu_integra(array $menu, string $qui, string $tipo, bool $admin): array {
    // 2.32.0: 'conta' => funzione che ritorna un numero (per esempio le proposte da decidere): se è più di zero esce "Nome (N)".
    $nome = function (array $v): string {
        $n = 0;
        if (isset($v['conta']) && is_callable($v['conta'])) { try { $n = (int)($v['conta'])(); } catch (Throwable $e) { $n = 0; } }
        return (string)$v['nome'] . ($n > 0 ? ' (' . $n . ')' : '');
    };
    $voce = function (array $v) use ($qui, $tipo, $nome): array {
        $attivo = in_array($qui, (array)($v['attivo'] ?? []), true) && (empty($v['attivo_tipo']) || $v['attivo_tipo'] === $tipo);
        $sotto = [];
        foreach ((array)($v['sotto'] ?? []) as $s) $sotto[] = [$nome($s), (string)$s['url'], in_array($qui, (array)($s['attivo'] ?? []), true)];
        return [$nome($v), (string)$v['url'], (string)($v['icona'] ?? '&#9679;'), $attivo, $sotto];
    };
    foreach (cms_moduli_elenco('menu') as $x) {
        $v = $x['valore'];
        if (!empty($v['admin']) && !$admin) continue;
        if (!empty($v['gruppo'])) {
            foreach ($menu as &$g) {
                if (($g[0] ?? '') !== $v['gruppo']) continue;
                $sotto = $g[4] ?? []; $posto = count($sotto);
                if (!empty($v['dopo'])) foreach ($sotto as $i => $s) if (($s[0] ?? '') === $v['dopo']) { $posto = $i + 1; break; }
                array_splice($sotto, $posto, 0, [[(string)$v['nome'], (string)$v['url'], in_array($qui, (array)($v['attivo'] ?? []), true)]]);
                $g[4] = $sotto;
                if (in_array($qui, (array)($v['attivo'] ?? []), true)) $g[3] = true;
            }
            unset($g);
            continue;
        }
        $nuova = $voce($v);
        $posto = count($menu);
        if (!empty($v['dopo'])) foreach ($menu as $i => $g) if (($g[0] ?? '') === $v['dopo']) { $posto = $i + 1; break; }
        array_splice($menu, $posto, 0, [$nuova]);
    }
    return $menu;
}

/** Crea le tabelle di tutti i moduli (l'installatore e la pagina Informazioni). Ritorna il log. */
function cms_moduli_installa(): array {
    $log = [];
    foreach (cms_moduli() as $nome => $m) {
        $f = $m['installa'] ?? null;
        if ($f && is_callable($f)) { $r = $f(); $log[] = "modulo $nome: " . (is_string($r) && $r !== '' ? $r : 'tabelle a posto'); }
    }
    return $log;
}
