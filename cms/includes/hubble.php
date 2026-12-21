<?php
/**
 * 2.43.0: il collegamento del sito a Hubble, la console per chi segue più siti (fase 2; protocollo v1 in
 * docs-sviluppo/hubble-protocollo.md, manuale tecnico capitolo 58). Questo è il lato del sito; la console è un plumeCMS con
 * l'addon "hubble".
 *
 * - Collegare: il proprietario incolla in Impostazioni > Hubble il codice HUBBLE1-... che la console dà al tecnico (è il suo
 *   consenso). Il sito chiama {console}/api/hubble.php?azione=registra con il token, riceve sito_id e segreto e salva il segreto
 *   cifrato (chiave dal segreto del sito e da CMS_SEGRETO, come il segreto dell'addon CRM), poi manda il primo rapporto.
 *   L'indirizzo della console passa dagli stessi controlli dei webhook: solo https sulla porta 443, mai indirizzi interni
 *   (127.0.0.1, reti private, 169.254.169.254...), la connessione fissata sull'IP controllato (niente DNS rebinding), nessun
 *   rimando seguito. Solo per le prove: CMS_HUBBLE_LOCALE nel config ("host:porta" separati da virgole) ammette http e indirizzi
 *   interni per quegli host e porte esatti, anche in arrivo su api/hubble.php.
 * - Firma: X-Hubble-Sito, X-Hubble-Tempo, X-Hubble-Firma = sha256=<hmac_sha256(segreto, tempo + "." + corpo)>, in tutte e due
 *   le direzioni; chi riceve rifiuta oltre 300 secondi, firma sbagliata, la stessa chiamata ripetuta nei 10 minuti. Corpo JSON
 *   fino a 256 KB.
 * - Rapporto: solo numeri e dati tecnici (versione, aggiornamenti, sicurezza, file del CMS, statistiche sommate se l'addon è
 *   acceso, SEO), mai dati di visitatori, iscritti o contatti, mai indirizzi email o IP. Parte dal giro quotidiano
 *   (includes/giro.php), subito dopo un evento grave (aggiornamento non riuscito, file del CMS cambiati, tutto il sito noindex),
 *   dal pulsante del pannello e quando la console lo chiede.
 * - Comandi: "aggiorna" (lo stesso percorso dell'aggiornamento automatico: solo pacchetti con la firma di plumeCMS,
 *   copia, controllo dopo, ritorno indietro, una volta per versione, mai sui siti con moduli suoi) e "rapporto". Arrivano diretti
 *   su api/hubble.php (si risponde 202 e si lavora dopo la risposta, se il server lo sa fare; altrimenti al giro dopo) oppure
 *   nella risposta al rapporto. La console non manda mai codice. Dalla 2.59.0 anche "pulisci": solo la pulizia sicura di
 *   includes/pulizia.php (pacchetti applicati, snapshot oltre gli ultimi 3, log vecchi, avanzi, registri vecchi, versioni vecchie
 *   dell'editor, Ottimizza), mai immagini, cestino, copie del sito o contenuti; dopo, un rapporto nuovo con lo spazio rimisurato.
 *   Dalla 2.60.0 anche "copia": la copia del sito di includes/copia-sito.php (copia_crea('hubble')), che resta sul sito e non va mai
 *   alla console; non parte durante un ripristino, un cambio del database o un aggiornamento, né se sul disco non c'è posto.
 * - 2.60.0, nel rapporto: le copie del sito (quante, la data e il peso dell'ultima), le email non partite negli ultimi 7 giorni con il
 *   motivo (dal registro della posta, senza indirizzi) e gli accessi riusciti al pannello degli ultimi 7 giorni (nome utente, data, IP
 *   accorciato ai primi due gruppi): la console avvisa quando qualcuno entra da un indirizzo mai visto per quell'utente.
 * - Scollegare: dal pannello (si avvisa la console e si cancella) o dalla console (al primo rapporto risponde 410 e il sito
 *   cancella i suoi dati).
 * - 2.47.0: solo la console ufficiale (HUBBLE_UFFICIALI, oggi https://hubble.plumecms.it): un codice di un'altra console si rifiuta,
 *   nessuna chiamata parte verso altri indirizzi, e un sito collegato a un'altra console (possibile fino alla 2.46.0) si scollega
 *   da solo alla prima occasione (hubble_collegato), con una riga nel registro e un avviso nella dashboard (impostazione hubble_avviso).
 * Tutto sta nell'impostazione "hubble" (JSON); le chiamate già viste stanno in aggiornamenti/.hubble-visti.json. Nessun errore
 * va a video: nel log e nello stato che il pannello mostra.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

const HUBBLE_FINESTRA = 300;          // secondi di differenza ammessi fra gli orologi
const HUBBLE_RIPETIZIONI = 600;       // secondi in cui una chiamata uguale si rifiuta
const HUBBLE_MAX_CORPO = 262144;      // 256 KB
const HUBBLE_TIMEOUT = 10;            // secondi per una chiamata alla console
const HUBBLE_GRAVE_OGNI = 600;        // un rapporto per evento grave ogni 10 minuti al massimo
const HUBBLE_ELENCO = 50;             // voci di un elenco nel rapporto (file cambiati, ecc.)
// 2.59.0: "pulisci" (Pulisci siti nella console): solo la pulizia sicura di includes/pulizia.php (pulizia_sicura_esegui()).
// 2.60.0: "copia" (Fai una copia adesso e la copia settimanale della console): la copia del sito di includes/copia-sito.php, che resta sul sito.
const HUBBLE_TIPI = ['aggiorna', 'rapporto', 'pulisci', 'copia'];
const HUBBLE_ACCESSI = 30;            // 2.60.0: accessi riusciti al pannello nel rapporto (ultimi 7 giorni)
// 2.47.0 (decisione di Danilo: "Hubble è solo una prerogativa di plumecms"): le sole console a cui un sito si collega, come
// VERSIONE_SITO_UFFICIALE in includes/versione-nuova.php. Un elenco per poterne aggiungere una con un aggiornamento; oggi una.
// L'host è anche CMS_HUBBLE_HOST in includes/cms.php: se cambia uno, cambia l'altro.
const HUBBLE_UFFICIALI = ['https://hubble.plumecms.it'];

// ------------------------------------------------------------
// Stato e segreto
// ------------------------------------------------------------

function hubble_cfg(): array {
    $c = json_decode((string)get_setting('hubble', ''), true);
    return is_array($c) ? $c : [];
}

function hubble_salva(array $c): void {
    save_setting('hubble', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function hubble_collegato(?array $c = null): bool {
    $c ??= hubble_cfg();
    if (empty($c['sito_id']) || empty($c['console']) || empty($c['segreto'])) return false;
    // 2.47.0: fino alla 2.46.0 un sito si poteva collegare a qualsiasi console. Collegato a una console che non è quella ufficiale:
    // alla prima occasione (rapporto, giro, pannello, comando in arrivo) il collegamento si toglie da solo, con una riga nel
    // registro e un avviso nella dashboard. Alla console non si manda niente (nemmeno lo scollega): non è più fra quelle ammesse.
    if (!hubble_ufficiale((string)$c['console'])) {
        $host = (string)($c['host'] ?? parse_url((string)$c['console'], PHP_URL_HOST));
        hubble_dimentica('la console ' . $host . ' non è quella ufficiale di plumeCMS (' . hubble_ufficiale_nome() . '): dalla 2.47.0 il sito si collega solo lì');
        try {
            save_setting('hubble_avviso', json_encode(['quando' => time(), 'tipo' => 'scollegato', 'link' => 'hubble.php',
                'testo' => 'Il sito era collegato alla console Hubble ' . $host . ', che non è quella ufficiale di plumeCMS: il collegamento è stato tolto. Hubble ora vive solo su ' . hubble_ufficiale_nome() . ': se vuoi, chiedi al tuo tecnico un codice di quella console.'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (Throwable $e) { error_log('hubble, avviso: ' . $e->getMessage()); }
        return false;
    }
    return true;
}

/** Il nome della console ufficiale per i messaggi (hubble.plumecms.it). */
function hubble_ufficiale_nome(): string {
    return (string)parse_url(HUBBLE_UFFICIALI[0], PHP_URL_HOST);
}

/**
 * 2.47.0: l'indirizzo è una console ufficiale? Uno di HUBBLE_UFFICIALI (https, porta 443, senza cartella). Solo per le prove, anche
 * un indirizzo il cui host:porta sta in CMS_HUBBLE_LOCALE (nel config.local.php di un sito di prova: mai su un sito vero).
 */
function hubble_ufficiale(string $url): bool {
    $p = parse_url(rtrim(trim($url), '/'));
    if (!is_array($p) || empty($p['host'])) return false;
    $schema = strtolower((string)($p['scheme'] ?? ''));
    $host = strtolower(trim((string)$p['host'], '[]'));
    $porta = (int)($p['port'] ?? ($schema === 'https' ? 443 : 80));
    if (in_array("$host:$porta", hubble_locali(), true)) return true;
    if ($schema !== 'https' || $porta !== 443 || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])) return false;
    if (($p['path'] ?? '') !== '') return false;
    foreach (HUBBLE_UFFICIALI as $u) if (strtolower((string)parse_url($u, PHP_URL_HOST)) === $host) return true;
    return false;
}

/** La chiave che cifra il segreto, mai salvata: dal segreto del sito (database) e da CMS_SEGRETO (config). */
function hubble_chiave(): string {
    if (!function_exists('moduli_segreto')) require_once __DIR__ . '/moduli.php';
    $extra = defined('CMS_SEGRETO') ? (string)CMS_SEGRETO : '';
    return hash_hmac('sha256', 'plumecms|hubble|segreto|' . $extra, moduli_segreto(), true);
}

function hubble_cifra(string $s): string {
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($s, 'aes-256-gcm', hubble_chiave(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct !== false) return 'v1:' . base64_encode($iv . $tag . $ct);
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v2:' . base64_encode($n . sodium_crypto_secretbox($s, $n, hubble_chiave()));
}

/** '' se non si decifra (CMS_SEGRETO o il segreto del sito cambiati, per esempio in una copia rimessa altrove). */
function hubble_decifra(string $s): string {
    $d = base64_decode(substr($s, 3), true);
    if ($d === false) return '';
    if (str_starts_with($s, 'v1:') && strlen($d) > 28 && function_exists('openssl_decrypt')) {
        $r = openssl_decrypt(substr($d, 28), 'aes-256-gcm', hubble_chiave(), OPENSSL_RAW_DATA, substr($d, 0, 12), substr($d, 12, 16));
        return $r === false ? '' : $r;
    }
    if (str_starts_with($s, 'v2:') && function_exists('sodium_crypto_secretbox_open') && strlen($d) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $r = sodium_crypto_secretbox_open(substr($d, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($d, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), hubble_chiave());
        return $r === false ? '' : $r;
    }
    return '';
}

/** Il segreto in chiaro, o '' se non c'è o non si legge più. */
function hubble_segreto(?array $c = null): string {
    $c ??= hubble_cfg();
    return !empty($c['segreto']) ? hubble_decifra((string)$c['segreto']) : '';
}

/** sha256=<hex> della firma di una chiamata. */
function hubble_firma(string $segreto, int $tempo, string $corpo): string {
    return 'sha256=' . hash_hmac('sha256', $tempo . '.' . $corpo, $segreto);
}

/** Cancella il collegamento (dati del sito, mai la console). */
function hubble_dimentica(string $perche, string $utente = '', int $uid = 0): void {
    $c = hubble_cfg();
    $host = (string)($c['host'] ?? '');
    hubble_salva(['scollegato' => ['quando' => time(), 'perche' => $perche, 'console' => $host]]);
    if (!function_exists('sicurezza_log')) @include_once __DIR__ . '/sicurezza.php';
    if (function_exists('sicurezza_log')) sicurezza_log('hubble', $utente, $uid, 'sito scollegato da Hubble (' . $host . '): ' . $perche);
}

// ------------------------------------------------------------
// Codice di collegamento e indirizzo della console
// ------------------------------------------------------------

/** Gli host:porta delle prove in locale (CMS_HUBBLE_LOCALE), in minuscolo. */
function hubble_locali(): array {
    return defined('CMS_HUBBLE_LOCALE') ? array_values(array_filter(array_map(fn($x) => strtolower(trim($x)), explode(',', (string)CMS_HUBBLE_LOCALE)))) : [];
}

/**
 * Legge il codice HUBBLE1-<base64url di {"u","t"}>. Ritorna ['u' => indirizzo della console senza barra finale, 't' => token].
 * Lancia RuntimeException con una frase per il proprietario del sito.
 */
function hubble_codice_leggi(string $codice): array {
    $c = preg_replace('/\s+/', '', $codice);
    $rifai = ' Copialo di nuovo dalla console, intero, e incollalo qui.';
    if ($c === '') throw new RuntimeException('Incolla il codice di collegamento che ti ha dato il tuo tecnico (comincia con HUBBLE1-).');
    if (!str_starts_with($c, 'HUBBLE1-')) throw new RuntimeException('Questo non è un codice di collegamento di Hubble: deve cominciare con HUBBLE1-.' . $rifai);
    $b = substr($c, 8);
    if ($b === '' || strlen($b) > 2048 || !preg_match('/^[A-Za-z0-9_-]+$/', $b)) throw new RuntimeException('Il codice di collegamento è rovinato o incompleto.' . $rifai);
    $j = json_decode((string)base64_decode(strtr($b, '-_', '+/') . str_repeat('=', (4 - strlen($b) % 4) % 4), true), true);
    if (!is_array($j) || !is_string($j['u'] ?? null) || !is_string($j['t'] ?? null)) throw new RuntimeException('Il codice di collegamento è rovinato o incompleto.' . $rifai);
    if (!preg_match('/^[0-9a-f]{32}$/D', $j['t'])) throw new RuntimeException('Il codice di collegamento è rovinato o incompleto.' . $rifai);
    $u = rtrim(trim($j['u']), '/');
    $p = parse_url($u);
    if (!is_array($p) || empty($p['host']) || !in_array(strtolower((string)($p['scheme'] ?? '')), ['http', 'https'], true)
        || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment']) || strlen($u) > 300
        || (isset($p['path']) && !preg_match('#^(/[A-Za-z0-9._~-]+)*$#D', $p['path'])) || str_contains($u, '..'))
        throw new RuntimeException('L\'indirizzo della console nel codice non è valido.' . $rifai);
    // 2.47.0: solo la console ufficiale di plumeCMS (HUBBLE_UFFICIALI).
    if (!hubble_ufficiale($u)) throw new RuntimeException('Questo codice non viene dalla console ufficiale di plumeCMS (' . hubble_ufficiale_nome() . '): il sito si collega solo lì. Chiedi al tuo tecnico un codice fatto su ' . hubble_ufficiale_nome() . '.');
    $err = hubble_indirizzo_controlla($u, false)['errore'];
    if ($err !== '') throw new RuntimeException('Il codice porta a un indirizzo che il sito non chiama: ' . $err);
    return ['u' => $u, 't' => $j['t']];
}

/**
 * Controlla l'indirizzo della console come quello di un webhook. ['errore' => '' o il motivo, 'host', 'porta', 'ip'].
 * $risolvi false: solo la forma.
 */
function hubble_indirizzo_controlla(string $url, bool $risolvi = true): array {
    $no = fn($e) => ['errore' => $e, 'host' => '', 'porta' => 0, 'ip' => ''];
    $p = parse_url($url);
    if (!is_array($p) || empty($p['host'])) return $no('l\'indirizzo non è valido.');
    $schema = strtolower((string)($p['scheme'] ?? ''));
    $host = strtolower(trim($p['host'], '[]'));
    $porta = (int)($p['port'] ?? ($schema === 'https' ? 443 : 80));
    $locale = in_array("$host:$porta", hubble_locali(), true);
    if (!$locale && $schema !== 'https') return $no('serve un indirizzo https: i dati del sito non viaggiano in chiaro.');
    if (!$locale && $porta !== 443) return $no('si chiamano solo indirizzi sulla porta normale di https (443).');
    if (filter_var($host, FILTER_VALIDATE_IP)) $ips = [$host];
    else {
        if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host) || strlen($host) > 253) return $no('il nome della console contiene caratteri non ammessi.');
        if (!$locale && ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal'))) return $no('l\'indirizzo porta a questo server o alla sua rete.');
        if (!$locale && !preg_match('/\.[a-z][a-z0-9-]*[a-z0-9]$/', $host)) return $no('serve il nome della console (per esempio hubble.plumecms.it), non un numero.');
        $ips = $risolvi ? (@gethostbynamel($host) ?: []) : [];
    }
    if (!$locale) {
        if (!function_exists('nl_aut_ip_interno')) require_once __DIR__ . '/newsletter-automazioni.php';
        foreach ($ips as $ip) if (nl_aut_ip_interno($ip)) return $no('l\'indirizzo porta a una rete interna: per sicurezza si chiamano solo servizi pubblici su internet.');
    }
    return ['errore' => '', 'host' => $host, 'porta' => $porta, 'ip' => $ips[0] ?? ''];
}

/** POST verso la console. ['codice' => int, 'corpo' => string, 'errore' => '' o il motivo per una persona]. Non lancia eccezioni. */
function hubble_post(string $url, string $corpo, array $intestazioni): array {
    if (function_exists('cms_demo') && cms_demo()) return ['codice' => 0, 'corpo' => '', 'errore' => 'nella demo le chiamate verso servizi esterni sono spente: nel tuo sito funziona.']; // 3.16.0
    // 2.47.0: niente parte verso una console che non è quella ufficiale (l'indirizzo senza il percorso dell'api).
    $base = (string)preg_replace('~/api/hubble\.php(\?.*)?$~', '', $url);
    if (!hubble_ufficiale($base)) return ['codice' => 0, 'corpo' => '', 'errore' => 'il sito chiama solo la console ufficiale di plumeCMS (' . hubble_ufficiale_nome() . ').'];
    $c = hubble_indirizzo_controlla($url, true);
    if ($c['errore'] !== '') return ['codice' => 0, 'corpo' => '', 'errore' => $c['errore']];
    if ($c['ip'] === '') return ['codice' => 0, 'corpo' => '', 'errore' => 'il nome ' . $c['host'] . ' non si trova (la console è scritta giusta?).'];
    if (!function_exists('curl_init')) return ['codice' => 0, 'corpo' => '', 'errore' => 'sul server manca l\'estensione curl di PHP: in cPanel, "Seleziona versione PHP", scheda Estensioni, accendi curl.'];
    $letto = ''; $troppo = false;
    $h = curl_init();
    curl_setopt_array($h, [
        CURLOPT_URL => $url, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo,
        CURLOPT_RESOLVE => [$c['host'] . ':' . $c['porta'] . ':' . (str_contains($c['ip'], ':') ? '[' . $c['ip'] . ']' : $c['ip'])],
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => HUBBLE_TIMEOUT,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json; charset=utf-8', 'Accept: application/json',
            'User-Agent: ' . CMS_NOME . '/' . (function_exists('cms_versione') ? cms_versione() : '') . ' (hubble)'], $intestazioni),
        CURLOPT_WRITEFUNCTION => function ($x, $pezzo) use (&$letto, &$troppo) {
            $letto .= $pezzo;
            if (strlen($letto) > HUBBLE_MAX_CORPO) { $troppo = true; return -1; }
            return strlen($pezzo);
        },
    ]);
    curl_exec($h);
    $err = curl_errno($h);
    $codice = (int)curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    curl_close($h);
    if ($troppo) return ['codice' => 0, 'corpo' => '', 'errore' => 'la console ha risposto con troppi dati: interrotta.'];
    if ($codice >= 300 && $codice < 400) return ['codice' => $codice, 'corpo' => '', 'errore' => 'la console rimanda a un altro indirizzo (risposta ' . $codice . '): per sicurezza non si segue.'];
    if ($codice === 0) return ['codice' => 0, 'corpo' => '', 'errore' => match (true) {
        $err === CURLE_OPERATION_TIMEDOUT => 'la console non ha risposto entro ' . HUBBLE_TIMEOUT . ' secondi.',
        in_array($err, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true) => 'il certificato HTTPS della console non è valido.',
        default => 'la console non risponde (rete assente o console spenta).',
    }];
    return ['codice' => $codice, 'corpo' => $letto, 'errore' => ''];
}

/** Il testo d'errore che manda la console, pulito per mostrarlo (niente tag, una riga, 300 caratteri). */
function hubble_testo_console($t): string {
    $t = is_string($t) ? $t : '';
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags(mb_convert_encoding($t, 'UTF-8', 'UTF-8'))));
    if (function_exists('sito_senza_4byte')) $t = sito_senza_4byte($t);
    return mb_substr($t, 0, 300);
}

// ------------------------------------------------------------
// Collegare e scollegare
// ------------------------------------------------------------

/** Collega il sito alla console del codice. Ritorna la frase per il pannello; RuntimeException se non riesce. */
function hubble_collega(string $codice, string $utente = '', int $uid = 0): string {
    if (hubble_collegato()) throw new RuntimeException('Il sito è già collegato a una console: per collegarlo a un\'altra prima premi Scollega.');
    $k = hubble_codice_leggi($codice);
    require_once __DIR__ . '/versione-nuova.php'; // installazione_id()
    $corpo = json_encode(['token' => $k['t'], 'sito_url' => cms_url_sito(), 'nome' => hubble_nome_sito(), 'versione' => cms_versione(),
        'installazione_id' => installazione_id()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $r = hubble_post($k['u'] . '/api/hubble.php?azione=registra', $corpo, []);
    if ($r['errore'] !== '') throw new RuntimeException('Il collegamento non è riuscito: ' . $r['errore']);
    $j = json_decode($r['corpo'], true);
    if (!is_array($j) || empty($j['ok']) || $r['codice'] !== 200) {
        $motivo = is_array($j) ? rtrim(hubble_testo_console($j['errore'] ?? ''), '. ') : '';
        throw new RuntimeException('La console ha rifiutato il collegamento' . ($motivo !== '' ? ': ' . $motivo : ' (risposta ' . $r['codice'] . ')') . '. Chiedi al tuo tecnico un codice nuovo: vale 48 ore e una volta sola.');
    }
    $id = (string)($j['sito_id'] ?? ''); $seg = (string)($j['segreto'] ?? '');
    if (!preg_match('/^[0-9a-f]{32}$/D', $id) || !preg_match('/^[0-9a-f]{64}$/D', $seg)) throw new RuntimeException('La console ha risposto in un modo che il sito non capisce: il collegamento non è stato fatto.');
    // Quello che si sa già (differenze dei file, sito fuori dai motori) non è un evento nuovo: si parte da lì.
    $fileNoti = 0; $noindex = false;
    try { require_once __DIR__ . '/impronte.php'; $f = impronte_ultimo(); if ($f && empty($f['senza_impronte'])) $fileNoti = (int)$f['n_cambiati'] + (int)$f['n_mancanti'] + (int)$f['n_in_piu']; } catch (Throwable $e) {}
    try { $n = hubble_noindex(); $noindex = $n['noindex_sito'] || $n['robots_blocca_tutto']; } catch (Throwable $e) {}
    hubble_salva(['console' => $k['u'], 'host' => (string)parse_url($k['u'], PHP_URL_HOST), 'sito_id' => $id, 'segreto' => hubble_cifra($seg),
        'collegato' => time(), 'da' => $utente, 'ultimo' => null, 'attesa' => [], 'da_dire' => [], 'visti' => [], 'storia' => [],
        'file_noti' => $fileNoti, 'noindex_noto' => $noindex]);
    if (!function_exists('sicurezza_log')) @include_once __DIR__ . '/sicurezza.php';
    if (function_exists('sicurezza_log')) sicurezza_log('hubble', $utente, $uid, 'sito collegato a Hubble: ' . parse_url($k['u'], PHP_URL_HOST));
    $e = hubble_manda_rapporto('primo rapporto');
    return 'Il sito è collegato alla console ' . parse_url($k['u'], PHP_URL_HOST) . '. ' . ($e['ok'] ? 'Il primo rapporto è partito.' : 'Il primo rapporto non è partito (' . $e['testo'] . '): riprova con "Manda il rapporto adesso".');
}

/** Scollega dal pannello: avvisa la console (se risponde) e cancella i dati del collegamento. */
function hubble_scollega(string $utente = '', int $uid = 0): string {
    if (!hubble_collegato()) { hubble_salva([]); return 'Il sito non era collegato.'; }
    $r = hubble_chiama('scollega', ['v' => 1, 'quando' => time()]);
    $avvisata = $r['errore'] === '' && in_array($r['codice'], [200, 410], true);
    if (hubble_collegato()) hubble_dimentica('scollegato dal pannello', $utente, $uid);
    return 'Il sito non è più collegato a Hubble.' . ($avvisata ? ' La console è stata avvisata.' : ' La console non ha risposto: toglierà il sito quando proverà a chiamarlo.');
}

/** Una chiamata firmata alla console. ['codice', 'corpo', 'errore', 'json', 'scollegato']. */
function hubble_chiama(string $azione, array $dati): array {
    $c = hubble_cfg();
    $no = fn($e) => ['codice' => 0, 'corpo' => '', 'errore' => $e, 'json' => null, 'scollegato' => false];
    if (!hubble_collegato($c)) return $no('il sito non è collegato a Hubble.');
    $seg = hubble_segreto($c);
    if ($seg === '') return $no('il segreto del collegamento non si legge più (sul server sono cambiati il segreto del sito o CMS_SEGRETO, per esempio dopo una copia del sito): premi Scollega e collega di nuovo con un codice nuovo.');
    $corpo = json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($corpo === false || strlen($corpo) > HUBBLE_MAX_CORPO) return $no('il rapporto è troppo grande.');
    $t = time();
    $r = hubble_post($c['console'] . '/api/hubble.php?azione=' . rawurlencode($azione), $corpo,
        ['X-Hubble-Sito: ' . $c['sito_id'], 'X-Hubble-Tempo: ' . $t, 'X-Hubble-Firma: ' . hubble_firma($seg, $t, $corpo)]);
    $r['json'] = json_decode($r['corpo'], true);
    $r['scollegato'] = false;
    if ($r['codice'] === 410) {
        hubble_dimentica('la console ha tolto questo sito');
        $r['scollegato'] = true;
    }
    return $r;
}

function hubble_nome_sito(): string {
    $n = function_exists('cms_impostazione') ? (string)cms_impostazione('sito_nome', '') : (string)get_setting('sito_nome', '');
    if (function_exists('sito_senza_4byte')) $n = sito_senza_4byte($n);
    return mb_substr(trim($n), 0, 200);
}

// ------------------------------------------------------------
// Rapporto
// ------------------------------------------------------------

/** Un percorso del sito ripulito per il rapporto: niente parametri, niente email o IP dentro, 200 caratteri. */
function hubble_percorso_pulito(string $p): string {
    $p = (string)strtok($p, '?#');
    $p = preg_replace('/[^\s\/@]+@[^\s\/@]+/u', '[tolto]', $p);
    $p = preg_replace('/\b\d{1,3}(\.\d{1,3}){3}\b/', '[tolto]', $p);
    $p = preg_replace('/\b[0-9a-f]{0,4}(:[0-9a-f]{0,4}){2,7}\b/i', '[tolto]', $p);
    return mb_substr(mb_convert_encoding($p, 'UTF-8', 'UTF-8'), 0, 200);
}

/** Il rapporto (protocollo, punto 4). Ogni parte si calcola da sola: un errore in una parte la lascia vuota, non ferma le altre. */
function hubble_rapporto_dati(): array {
    require_once __DIR__ . '/versione-nuova.php';
    require_once __DIR__ . '/giro.php';
    $c = hubble_cfg();
    // La versione dal disco: dopo un aggiornamento fatto in questa stessa richiesta cms_versione() dice ancora quella di prima.
    $vDisco = trim((string)@file_get_contents(cms_radice() . '/VERSIONE'));
    if (!preg_match('/^\d+(\.\d+){1,3}$/', $vDisco)) $vDisco = cms_versione();
    $r = ['v' => 1, 'quando' => time(), 'sito_url' => cms_url_sito(), 'nome' => hubble_nome_sito(), 'versione' => $vDisco,
        'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION, 'installazione_id' => installazione_id()];
    // Aggiornamenti
    try {
        $st = agg_auto_stato();
        $u = $st['registro'][0] ?? null;
        $d = versione_cache()['dati'] ?? null;
        if (!versione_attivo() || !is_array($d) || !version_compare((string)$d['versione'], $vDisco, '>')) $d = null;
        $r['aggiornamenti'] = ['automatici' => agg_auto_attivo(), 'ora' => agg_auto_ora(),
            'ultimo' => is_array($u) ? ['versione' => (string)($u['a'] ?? ''), 'esito' => (string)($u['esito'] ?? ''), 'quando' => (int)($u['quando'] ?? 0), 'motivo' => mb_substr((string)($u['motivo'] ?? ''), 0, 300)] : null,
            'disponibile' => $d ? (string)$d['versione'] : null];
    } catch (Throwable $e) { $r['aggiornamenti'] = null; error_log('hubble, rapporto (aggiornamenti): ' . $e->getMessage()); }
    // Sicurezza
    try {
        if (!function_exists('sicurezza_schema')) require_once __DIR__ . '/sicurezza.php';
        sicurezza_schema();
        $uno = fn(string $q) => (int)db()->query($q)->fetchColumn();
        $log = tbl('sicurezza_log'); $u = tbl('users');
        require_once __DIR__ . '/impronte.php';
        $f = impronte_ultimo();
        $r['sicurezza'] = [
            'accessi_falliti_24h' => $uno("SELECT COUNT(*) FROM $log WHERE evento IN ('login_fallito','login_bloccato') AND creato > NOW() - INTERVAL 1 DAY"),
            'accessi_falliti_7g' => $uno("SELECT COUNT(*) FROM $log WHERE evento IN ('login_fallito','login_bloccato') AND creato > NOW() - INTERVAL 7 DAY"),
            'blocchi_attivi' => $uno('SELECT COUNT(*) FROM ' . tbl('sicurezza_tentativi') . ' WHERE bloccato_fino > NOW()'),
            'amministratori' => $uno("SELECT COUNT(*) FROM $u WHERE role = 'admin'"),
            'amministratori_senza_2fa' => $uno("SELECT COUNT(*) FROM $u WHERE role = 'admin' AND COALESCE(totp_attivo, 0) = 0"),
            'amministratori_nuovi_7g' => $uno("SELECT COUNT(*) FROM $u WHERE role = 'admin' AND created_at > NOW() - INTERVAL 7 DAY"),
            'cartella_install' => is_dir(cms_radice() . '/install'),
            'file_cms' => $f && empty($f['senza_impronte']) ? ['controllati' => (int)$f['controllati'],
                'cambiati' => array_slice(array_map('strval', (array)$f['cambiati']), 0, HUBBLE_ELENCO),
                'mancanti' => array_slice(array_map('strval', (array)$f['mancanti']), 0, HUBBLE_ELENCO),
                'in_piu' => array_slice(array_map('strval', (array)$f['in_piu']), 0, HUBBLE_ELENCO)] : null,
        ];
    } catch (Throwable $e) { $r['sicurezza'] = null; error_log('hubble, rapporto (sicurezza): ' . $e->getMessage()); }
    // Statistiche: solo con l'addon acceso, solo numeri sommati
    $r['statistiche'] = null;
    try {
        if (function_exists('cms_addon_attivi') && in_array('statistiche', cms_addon_attivi(), true) && is_file(cms_radice() . '/addon/statistiche/includes/statistiche.php')) {
            require_once cms_radice() . '/addon/statistiche/includes/statistiche.php';
            $oggi = date('Y-m-d');
            $g = fn(int $n) => date('Y-m-d', strtotime("-$n days"));
            $r['statistiche'] = [
                'visite_oggi' => st_totali($oggi, $oggi)['visite'], 'visite_7g' => st_totali($g(6), $oggi)['visite'], 'visite_30g' => st_totali($g(29), $oggi)['visite'],
                'pagine_top' => array_map(fn($x) => ['percorso' => hubble_percorso_pulito((string)$x['pagina']), 'visite' => (int)$x['visite']], st_classifica('pagina', $g(29), $oggi, 5)),
                'sorgenti' => array_map(fn($x) => ['nome' => (string)$x['fonte'] !== '' ? hubble_percorso_pulito((string)$x['fonte']) : '(diretto)', 'visite' => (int)$x['visite']], st_classifica('fonte', $g(29), $oggi, 5)),
            ];
        }
    } catch (Throwable $e) { $r['statistiche'] = null; error_log('hubble, rapporto (statistiche): ' . $e->getMessage()); }
    // SEO
    try { $r['seo'] = hubble_seo(); } catch (Throwable $e) { $r['seo'] = null; error_log('hubble, rapporto (seo): ' . $e->getMessage()); }
    // 2.59.0: lo spazio (peso del database e dei file, quanto libera la pulizia sicura), misurato al massimo una volta al giorno.
    // 2.66.0: il controllo settimanale, solo il conteggio per voce (includes/seo-audit.php, seo_audit_hubble())
    try { if (is_file(__DIR__ . '/seo-audit.php')) { require_once __DIR__ . '/seo-audit.php'; $r['audit'] = function_exists('seo_audit_hubble') ? seo_audit_hubble() : null; } } catch (Throwable $e) { $r['audit'] = null; error_log('hubble, rapporto (audit): ' . $e->getMessage()); }
    try { $r['spazio'] = hubble_spazio(); } catch (Throwable $e) { $r['spazio'] = null; error_log('hubble, rapporto (spazio): ' . $e->getMessage()); }
    // 2.60.0: le copie del sito, le email non partite, gli accessi al pannello. Ognuna da sola: un errore lascia null.
    try { $r['copie'] = hubble_copie(); } catch (Throwable $e) { $r['copie'] = null; error_log('hubble, rapporto (copie): ' . $e->getMessage()); }
    try { $r['posta'] = hubble_posta(); } catch (Throwable $e) { $r['posta'] = null; error_log('hubble, rapporto (posta): ' . $e->getMessage()); }
    // 2.71.0: la licenza del sito per la console (capitolo 71): stato, blocchi, scadenza, prova e omaggio. Mai il testo firmato.
    try { $r['licenza'] = hubble_licenza(); } catch (Throwable $e) { $r['licenza'] = null; error_log('hubble, rapporto (licenza): ' . $e->getMessage()); }
    try { $r['accessi'] = hubble_accessi(); } catch (Throwable $e) { $r['accessi'] = null; error_log('hubble, rapporto (accessi): ' . $e->getMessage()); }
    // 3.11.0: i moduli personalizzati del sito (capitolo 97): quanti, quali, accesi o fermi, e se l'aggiornamento automatico installa lo stesso.
    try { $r['moduli'] = hubble_moduli(); } catch (Throwable $e) { $r['moduli'] = null; error_log('hubble, rapporto (moduli): ' . $e->getMessage()); }
    $r['comandi_eseguiti'] = array_values(array_slice((array)($c['da_dire'] ?? []), 0, 20));
    return $r;
}

/** 3.11.0: quanti moduli personalizzati si descrivono al massimo nel rapporto (il conteggio resta quello vero). */
const HUBBLE_MODULI_MAX = 20;

/** 3.11.0: un testo del manifesto di un modulo, pulito per il rapporto: una riga, senza caratteri di controllo, al massimo $max caratteri. */
function hubble_testo_corto($t, int $max): string {
    $t = mb_convert_encoding(is_scalar($t) ? (string)$t : '', 'UTF-8', 'UTF-8');
    $t = preg_replace('/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]+/u', ' ', $t) ?? '';
    if (function_exists('sito_senza_4byte')) $t = sito_senza_4byte($t);
    else $t = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $t) ?? '';
    return mb_substr(trim(preg_replace('/\s+/u', ' ', $t) ?? ''), 0, $max);
}

/**
 * 3.11.0 (richiesta di Danilo: "anche in hubble sia evidenziata la presenza di moduli nel sito"): la parte "moduli" del rapporto.
 * null se il motore dei moduli (includes/moduli-sito.php, 3.9.0) non c'è. {quanti, elenco: [{nome, etichetta, versione, fermo}],
 * aggiorna_da_solo}: "aggiorna_da_solo" vale true se l'aggiornamento automatico installa anche con i moduli (la spunta della 3.10.0,
 * agg_auto_con_moduli()). Il ponte del motore (moduli/plume-motore) non è un modulo e non c'è. Mai percorsi, mai il contenuto dei file:
 * del manifesto solo il nome leggibile e la versione, ripuliti e corti. Senza moduli: {quanti: 0, elenco: [], ...}.
 */
function hubble_moduli(): ?array {
    if (!function_exists('moduli_sito_nomi')) { if (!is_file(__DIR__ . '/moduli-sito.php')) return null; require_once __DIR__ . '/moduli-sito.php'; }
    if (!function_exists('agg_auto_con_moduli') && is_file(__DIR__ . '/giro.php')) require_once __DIR__ . '/giro.php';
    $nomi = moduli_sito_nomi();
    // Un manifesto può scrivere nel suo nome __FILE__ o __DIR__: la cartella del sito sul server non esce mai (diventa "...").
    $radici = array_values(array_unique(array_filter([dirname(__DIR__), (string)realpath(dirname(__DIR__))], fn($x) => strlen($x) > 1)));
    usort($radici, fn($a, $b) => strlen($b) <=> strlen($a));
    $elenco = [];
    foreach (array_slice($nomi, 0, HUBBLE_MODULI_MAX) as $n) {
        $m = [];
        try { $m = moduli_sito_manifesto($n); } catch (Throwable $e) { $m = []; }
        $et = is_scalar($m['etichetta'] ?? null) ? str_replace($radici, '...', (string)$m['etichetta']) : '';
        $et = hubble_testo_corto($et, 80);
        $ver = hubble_testo_corto($m['versione'] ?? '', 20);
        $elenco[] = ['nome' => $n, 'etichetta' => $et !== '' ? $et : $n,
            'versione' => preg_match('/^[0-9A-Za-z][0-9A-Za-z.+-]{0,19}$/D', $ver) ? $ver : '', 'fermo' => moduli_sito_fermo($n) !== null];
    }
    return ['quanti' => count($nomi), 'elenco' => $elenco,
        'aggiorna_da_solo' => function_exists('agg_auto_con_moduli') ? agg_auto_con_moduli() : false];
}

/**
 * 2.71.0: la parte "licenza" del rapporto (capitolo 71). null se il motore delle licenze non c'è (sito sotto la 2.68.0 non arriva qui).
 * {stato, blocchi, blocchi_licenza, scade, tolleranza_fino, prova, prova_fino, omaggio, senza_scadenza, commerciali_max, testo}:
 * "testo" è la frase del pannello (licenze_stato_testo), mai la licenza firmata.
 */
function hubble_licenza(): ?array {
    if (!function_exists('licenze_stato')) { if (!is_file(__DIR__ . '/licenze.php')) return null; require_once __DIR__ . '/licenze.php'; }
    $s = licenze_stato();
    return ['stato' => (string)$s['stato'], 'blocchi' => array_values(array_map('strval', (array)$s['blocchi'])),
        'blocchi_licenza' => array_values(array_map('strval', (array)($s['blocchi_licenza'] ?? []))), 'scade' => (string)$s['scade'],
        'tolleranza_fino' => (string)$s['tolleranza_fino'], 'prova' => !empty($s['prova']), 'prova_fino' => (string)($s['prova_fino'] ?? ''),
        'omaggio' => !empty($s['omaggio']), 'senza_scadenza' => !empty($s['senza_scadenza']), 'commerciali_max' => (int)$s['commerciali_max'],
        'testo' => mb_substr(licenze_stato_testo($s), 0, 200)];
}

/**
 * 2.59.0: la parte "spazio" del rapporto, dalle misure di includes/pulizia.php (pulizia_spazio(), memorizzate un giorno) e dall'ultima
 * pulizia fatta da Hubble. Solo numeri, nomi delle tabelle senza prefisso e i titoli delle voci della pulizia.
 */
function hubble_spazio(): array {
    require_once __DIR__ . '/pulizia.php';
    $m = pulizia_spazio();
    $u = pulizia_ultima_remota();
    return ['quando' => (int)$m['quando'], 'db_byte' => (int)$m['db_byte'], 'db_tabelle' => (int)$m['db_tabelle'],
        'tabelle_top' => array_slice((array)$m['tabelle_top'], 0, 5), 'file' => (array)$m['file'], 'file_finito' => (bool)$m['file_finito'],
        'liberabile' => ['byte' => (int)$m['liberabile']['byte'], 'voci' => array_slice((array)$m['liberabile']['voci'], 0, 12), 'bloccata' => mb_substr((string)($m['liberabile']['bloccata'] ?? ''), 0, 250)],
        'ultima_pulizia' => $u ? ['quando' => (int)$u['quando'], 'byte' => (int)$u['byte'], 'voci' => array_slice((array)$u['voci'], 0, 12)] : null];
}

/** 2.59.0: il comando "pulisci": solo la pulizia sicura (pulizia_sicura_esegui()). [esito, testo]. */
function hubble_pulisci(): array {
    require_once __DIR__ . '/pulizia.php';
    $r = pulizia_sicura_esegui('Hubble');
    return [$r['esito'], rtrim($r['testo'], '.') . '.'];
}

/**
 * 2.60.0: le copie del sito per il rapporto: quante ce ne sono, la data e il peso dell'ultima, l'ultima fatta da Hubble. Solo numeri: i
 * nomi dei file restano sul sito (le copie non vanno mai alla console). Dal nome del file e dalla sua data, senza aprire gli zip.
 */
function hubble_copie(): array {
    require_once __DIR__ . '/copia-sito.php';
    $n = 0; $ultima = 0; $peso = 0; $hub = 0;
    foreach ((array)@scandir(copia_dir()) as $f) {
        if (!is_string($f) || !copia_nome_valido($f)) continue;
        $p = copia_dir() . '/' . $f;
        $n++;
        $q = preg_match('/^copia-(\d{8})-(\d{6})-/', $f, $m) ? (int)strtotime($m[1] . 'T' . $m[2]) : (int)@filemtime($p);
        if ($q > $ultima) { $ultima = $q; $peso = (int)@filesize($p); }
        if (str_ends_with($f, '-hubble.zip') && $q > $hub) $hub = $q;
    }
    return ['n' => $n, 'ultima' => $ultima, 'peso_ultima' => $peso, 'ultima_hubble' => $hub];
}

/** 2.60.0: un testo che va nel rapporto senza indirizzi email e IP (i motivi delle email non partite li contengono spesso). */
function hubble_senza_indirizzi(string $t, int $max = 160): string {
    $t = (string)preg_replace('/[^\s<>()\[\]"\',;:]+@[^\s<>()\[\]"\',;:]+/u', '[indirizzo]', mb_convert_encoding($t, 'UTF-8', 'UTF-8'));
    $t = (string)preg_replace('/\b\d{1,3}(\.\d{1,3}){3}\b/', '[ip]', $t);
    $t = (string)preg_replace('/\b[0-9a-f]{1,4}(:[0-9a-f]{0,4}){2,7}\b/i', '[ip]', $t);
    $t = trim((string)preg_replace('/\s+/u', ' ', $t));
    if (function_exists('sito_senza_4byte')) $t = sito_senza_4byte($t);
    return mb_substr($t, 0, $max);
}

/**
 * 2.60.0: le email non partite negli ultimi 7 giorni, dal registro della posta (includes/posta.php, posta_registro: quando, tipo, esito,
 * errore; mai indirizzi), con i 5 motivi più frequenti e i tipi (form, newsletter, avvisi...). I motivi passano da hubble_senza_indirizzi().
 */
function hubble_posta(): array {
    require_once __DIR__ . '/posta.php';
    posta_registro_schema();
    $t = tbl('posta_registro');
    $da = date('Y-m-d H:i:s', time() - 7 * 86400);
    $st = db()->prepare("SELECT COALESCE(SUM(esito = 'ok'), 0) AS ok, COALESCE(SUM(esito <> 'ok'), 0) AS ko FROM $t WHERE quando > ?");
    $st->execute([$da]);
    $c = $st->fetch() ?: [];
    $motivi = [];
    $st = db()->prepare("SELECT esito, errore, COUNT(*) AS n FROM $t WHERE quando > ? AND esito <> 'ok' GROUP BY esito, errore ORDER BY n DESC LIMIT 50");
    $st->execute([$da]);
    $base = ['rimbalzo' => 'il server di posta del destinatario ha rifiutato l\'email', 'temporaneo' => 'rifiutata per ora dal server di posta'];
    foreach ($st->fetchAll() as $x) {
        $m = hubble_senza_indirizzi((string)$x['errore']);
        if ($m === '') $m = $base[(string)$x['esito']] ?? 'errore senza motivo scritto';
        $motivi[$m] = ($motivi[$m] ?? 0) + (int)$x['n'];
    }
    arsort($motivi);
    $tipi = [];
    $st = db()->prepare("SELECT tipo, COUNT(*) AS n FROM $t WHERE quando > ? AND esito <> 'ok' GROUP BY tipo ORDER BY n DESC LIMIT 5");
    $st->execute([$da]);
    foreach ($st->fetchAll() as $x) $tipi[] = ['tipo' => (string)preg_replace('/[^a-z0-9_]/', '', (string)$x['tipo']), 'volte' => (int)$x['n']];
    $out = [];
    foreach (array_slice($motivi, 0, 5, true) as $m => $n) $out[] = ['motivo' => (string)$m, 'volte' => (int)$n];
    return ['inviate_7g' => (int)($c['ok'] ?? 0), 'fallite_7g' => (int)($c['ko'] ?? 0), 'motivi' => $out, 'tipi' => $tipi];
}

/** 2.60.0: un IP accorciato ai primi due gruppi: "93.41.*.*", "2a01:4f8:*"; '' se non è un IP. */
function hubble_ip_breve(string $ip): string {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) { $p = explode('.', $ip); return $p[0] . '.' . $p[1] . '.*.*'; }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $b = @inet_pton($ip);
        if ($b === false || strlen($b) !== 16) return '';
        $g = unpack('n2', substr($b, 0, 4));
        return dechex($g[1]) . ':' . dechex($g[2]) . ':*';
    }
    return '';
}

/**
 * 2.60.0: gli accessi riusciti al pannello negli ultimi 7 giorni (registro di sicurezza, evento "login"), i più recenti, al massimo
 * HUBBLE_ACCESSI: nome utente, quando, IP accorciato ai primi due gruppi (mai l'IP intero, mai email, mai il browser).
 */
function hubble_accessi(): array {
    if (!function_exists('sicurezza_schema')) require_once __DIR__ . '/sicurezza.php';
    sicurezza_schema();
    $st = db()->prepare('SELECT utente, ip, creato FROM ' . tbl('sicurezza_log') . " WHERE evento = 'login' AND creato > ? ORDER BY id DESC LIMIT " . HUBBLE_ACCESSI);
    $st->execute([date('Y-m-d H:i:s', time() - 7 * 86400)]);
    $out = [];
    foreach ($st->fetchAll() as $x) {
        $u = trim(mb_convert_encoding((string)$x['utente'], 'UTF-8', 'UTF-8'));
        if (function_exists('sito_senza_4byte')) $u = sito_senza_4byte($u);
        $out[] = ['utente' => mb_substr($u, 0, 100), 'quando' => (int)strtotime((string)$x['creato']), 'ip' => hubble_ip_breve((string)$x['ip'])];
    }
    return $out;
}

/**
 * 2.60.0: il comando "copia": la copia del sito con il motore di Copia del sito (copia_crea('hubble'), nella cartella delle copie del
 * sito: non va mai alla console). Non parte durante un ripristino, un cambio del database o un aggiornamento (gli stessi controlli della
 * pulizia sicura), né se sul disco non c'è posto per una copia grande come il sito. [esito, testo].
 */
function hubble_copia(): array {
    require_once __DIR__ . '/copia-sito.php';
    require_once __DIR__ . '/pulizia.php';
    $motivo = pulizia_sicura_motivo();
    if ($motivo !== '') {
        hubble_copia_registra('copia da Hubble non fatta: ' . $motivo);
        return ['saltato', 'copia non fatta: ' . rtrim(str_replace('questa voce non si tocca', 'la copia non parte', $motivo), '.') . '.'];
    }
    // Il posto sul disco: almeno quanto il database e i file caricati, più un margine (la copia è uno zip, di solito più piccolo).
    try {
        $sp = pulizia_spazio();
        $serve = (int)(((int)$sp['db_byte'] + (int)($sp['file']['uploads'] ?? 0)) * 1.2) + 20 * 1048576;
        $libero = @disk_free_space(copia_dir());
        if (defined('CMS_HUBBLE_DISCO_PROVA')) $libero = (float)CMS_HUBBLE_DISCO_PROVA; // solo prove: lo spazio libero finto
        if ($libero !== false && $libero < $serve) {
            hubble_copia_registra('copia da Hubble non fatta: spazio sul disco insufficiente');
            return ['saltato', 'copia non fatta: sul disco del sito restano ' . pulizia_peso((int)$libero) . ', ne servono circa ' . pulizia_peso($serve) . '. Libera spazio (per esempio con Pulisci) e riprova.'];
        }
    } catch (Throwable $e) { error_log('hubble, copia (spazio): ' . $e->getMessage()); }
    try {
        $nome = copia_crea('hubble');
    } catch (Throwable $e) {
        hubble_copia_registra('copia da Hubble non riuscita: ' . $e->getMessage());
        return ['errore', 'copia non riuscita: ' . rtrim(hubble_senza_indirizzi($e->getMessage(), 200), '.') . '.'];
    }
    $peso = (int)@filesize(copia_dir() . '/' . $nome);
    hubble_copia_registra('copia del sito fatta da Hubble: ' . $nome);
    return ['ok', 'copia fatta (' . pulizia_peso($peso) . '): resta sul sito, in Impostazioni > Copia del sito.'];
}

/** 2.60.0: una riga nel registro di sicurezza del sito (evento "copia"). */
function hubble_copia_registra(string $testo): void {
    try {
        if (!function_exists('sicurezza_log')) require_once __DIR__ . '/sicurezza.php';
        sicurezza_log('copia', 'Hubble', 0, mb_substr($testo, 0, 900));
    } catch (Throwable $e) { error_log('hubble, copia, registro: ' . $e->getMessage()); }
}

/** La parte SEO del rapporto. */
function hubble_seo(): array {
    // Gli stessi file di admin/seo-tabella.php: la tabella legge gli alberi dell'editor (alt delle immagini).
    require_once __DIR__ . '/sito-seo.php';
    require_once __DIR__ . '/seo.php';
    require_once __DIR__ . '/editor-controlli.php';
    require_once __DIR__ . '/editor.php';
    require_once __DIR__ . '/seo-tabella.php';
    $righe = array_values(array_filter(seo_tabella_righe(), fn($x) => $x['stato'] === 'pubblicato'));
    $titoli = [];
    foreach ($righe as $x) { $k = seo_tabella_norm($x['titolo_effettivo']); if ($k !== '') $titoli[$k] = ($titoli[$k] ?? 0) + 1; }
    $sitemap = false;
    try { $sitemap = count(seo_sitemap_voci()) > 0; } catch (Throwable $e) {}
    $e404 = [];
    try { foreach (seo_404_elenco(5) as $x) $e404[] = ['percorso' => hubble_percorso_pulito((string)$x['percorso']), 'volte' => (int)$x['conteggio']]; } catch (Throwable $e) {}
    $n = hubble_noindex();
    return ['pagine' => count($righe),
        'senza_descrizione' => count(array_filter($righe, fn($x) => trim((string)$x['descrizione']) === '')),
        'titoli_doppi' => array_sum(array_filter($titoli, fn($v) => $v > 1)),
        'immagini_senza_alt' => array_sum(array_map(fn($x) => (int)$x['alt_mancanti'], $righe)),
        'noindex_sito' => $n['noindex_sito'], 'robots_blocca_tutto' => $n['robots_blocca_tutto'], 'sitemap_ok' => $sitemap,
        'errori_404_top' => $e404];
}

/** Tutto il sito è fuori dai motori? noindex per pagine E articoli (SEO e AEO, Indicizzazione), o robots.txt che chiude tutto. */
function hubble_noindex(): array {
    require_once __DIR__ . '/seo.php';
    $rb = seo_cfg()['robots'] ?? [];
    $noindex = ($rb['pagine'] ?? 'auto') === 'noindex' && ($rb['articoli'] ?? 'auto') === 'noindex';
    $chiude = false; $tutti = false;
    foreach (preg_split('/\r?\n/', seo_robots_txt()) as $riga) {
        $riga = trim((string)preg_replace('/#.*$/', '', $riga));
        if (preg_match('/^user-agent\s*:\s*(.+)$/i', $riga, $m)) { $tutti = trim($m[1]) === '*'; continue; }
        if ($tutti && preg_match('/^disallow\s*:\s*\/\s*$/i', $riga)) $chiude = true;
    }
    return ['noindex_sito' => $noindex, 'robots_blocca_tutto' => $chiude];
}

/**
 * Manda il rapporto. $perche: per lo stato del pannello. $giro 0: se la risposta porta comandi, li esegue (quelli che si possono
 * fare adesso) e manda un secondo rapporto con l'esito; 1: no (niente catene). ['ok' => bool, 'testo' => ...].
 */
function hubble_manda_rapporto(string $perche, int $giro = 0, bool $puoiAggiornare = false): array {
    if (!hubble_collegato()) return ['ok' => false, 'testo' => 'il sito non è collegato a Hubble'];
    $dati = hubble_rapporto_dati();
    $detti = array_column($dati['comandi_eseguiti'], 'id');
    $r = hubble_chiama('rapporto', $dati);
    if ($r['scollegato']) return ['ok' => false, 'testo' => 'la console ha tolto questo sito: il collegamento è stato cancellato'];
    $ok = $r['errore'] === '' && $r['codice'] === 200 && is_array($r['json']) && !empty($r['json']['ok']);
    $testo = $ok ? 'ricevuto dalla console' : ($r['errore'] !== '' ? $r['errore'] : 'la console ha risposto ' . $r['codice'] . (is_array($r['json']) && !empty($r['json']['errore']) ? ' (' . hubble_testo_console($r['json']['errore']) . ')' : ''));
    $c = hubble_cfg();
    if (!hubble_collegato($c)) return ['ok' => false, 'testo' => $testo];
    $c['ultimo'] = ['quando' => time(), 'esito' => $ok ? 'ok' : 'errore', 'testo' => $testo, 'perche' => $perche];
    $nuovi = 0;
    if ($ok) {
        $c['da_dire'] = array_values(array_filter((array)($c['da_dire'] ?? []), fn($x) => !in_array($x['id'] ?? '', $detti, true)));
        foreach (array_slice((array)($r['json']['comandi'] ?? []), 0, 10) as $cmd) {
            if (hubble_accoda($c, is_array($cmd) ? $cmd : [], 'risposta al rapporto')) $nuovi++;
        }
    } else {
        error_log('plumeCMS, Hubble: rapporto non riuscito: ' . $testo);
    }
    hubble_salva($c);
    if ($ok && $nuovi && $giro === 0) hubble_esegui_attesa($puoiAggiornare);
    return ['ok' => $ok, 'testo' => $testo];
}

/**
 * 2.53.1: la firma del campo "forza" di un comando che arriva nella risposta al rapporto (protocollo HUBBLE1, punto 5): la risposta
 * della console non è firmata come le chiamate, quindi il solo campo che allarga quello che il sito fa porta la sua firma con il
 * segreto del sito. HMAC-SHA256 di "forza.<id>.<tipo>". Nella chiamata diretta (azione=comando) il campo sta nel corpo, già firmato.
 */
function hubble_firma_forza(string $segreto, string $id, string $tipo): string {
    return 'sha256=' . hash_hmac('sha256', 'forza.' . $id . '.' . $tipo, $segreto);
}

/**
 * Mette un comando in coda (in $c, da salvare). Falso se non valido, già visto o già in coda.
 * 2.53.1: "forza" (solo per "aggiorna") vale se è true e: dalla chiamata diretta ($da 'console', corpo già controllato con la firma da
 * hubble_controlla_arrivo()), oppure con la sua firma (hubble_firma_forza()) nella risposta al rapporto. Altrimenti si ignora.
 */
function hubble_accoda(array &$c, array $cmd, string $da): bool {
    $id = (string)($cmd['id'] ?? ''); $tipo = (string)($cmd['tipo'] ?? '');
    if (!preg_match('/^[0-9a-f]{16}$/D', $id) || !in_array($tipo, HUBBLE_TIPI, true)) return false;
    if (in_array($id, (array)($c['visti'] ?? []), true)) return false;
    foreach ((array)($c['attesa'] ?? []) as $x) if (($x['id'] ?? '') === $id) return false;
    $forza = $tipo === 'aggiorna' && ($cmd['forza'] ?? false) === true;
    if ($forza && $da !== 'console') {
        $seg = hubble_segreto($c);
        $forza = $seg !== '' && is_string($cmd['firma'] ?? null) && hash_equals(hubble_firma_forza($seg, $id, $tipo), $cmd['firma']);
    }
    $c['attesa'][] = ['id' => $id, 'tipo' => $tipo, 'quando' => time(), 'da' => $da] + ($forza ? ['forza' => true] : []);
    $c['attesa'] = array_slice($c['attesa'], -20);
    return true;
}

/**
 * Esegue i comandi in attesa. "aggiorna" solo con $puoiAggiornare (dopo la risposta già mandata, dal giro con l'installazione):
 * altrimenti resta in coda per il giro dopo. Alla fine, se ha fatto qualcosa, un rapporto con l'esito.
 * Ritorna la riga per il registro del giro.
 */
function hubble_esegui_attesa(bool $puoiAggiornare): string {
    $blocco = @fopen(cms_radice() . '/aggiornamenti/.hubble.lock', 'c');
    if (!$blocco || !flock($blocco, LOCK_EX | LOCK_NB)) { if ($blocco) fclose($blocco); return 'comandi già in esecuzione'; }
    $righe = [];
    try {
        foreach ((array)(hubble_cfg()['attesa'] ?? []) as $cmd) {
            if (!hubble_collegato()) break;
            // "aggiorna", (2.59.0) "pulisci" e (2.60.0) "copia" sono lavori lunghi: solo dopo la risposta già mandata o dal giro.
            if (in_array($cmd['tipo'], ['aggiorna', 'pulisci', 'copia'], true) && !$puoiAggiornare) { $righe[] = $cmd['tipo'] . ' in attesa del giro'; continue; }
            [$esito, $testo] = match ($cmd['tipo']) {
                'aggiorna' => hubble_aggiorna(!empty($cmd['forza'])),
                'pulisci' => hubble_pulisci(),
                'copia' => hubble_copia(),
                default => ['ok', 'rapporto mandato'],
            };
            // Lo stato si rilegge dopo il lavoro: un aggiornamento tornato indietro rimette anche le impostazioni dello snapshot.
            $c = hubble_cfg();
            if (!hubble_collegato($c)) break;
            $c['attesa'] = array_values(array_filter((array)($c['attesa'] ?? []), fn($x) => ($x['id'] ?? '') !== $cmd['id']));
            $c['visti'] = array_slice(array_values(array_unique(array_merge((array)($c['visti'] ?? []), [$cmd['id']]))), -50);
            $c['da_dire'][] = ['id' => $cmd['id'], 'esito' => $esito, 'testo' => mb_substr($testo, 0, 500)];
            $c['da_dire'] = array_slice($c['da_dire'], -20);
            $c['storia'] = array_slice(array_merge([['quando' => time(), 'tipo' => $cmd['tipo'], 'esito' => $esito, 'testo' => mb_substr($testo, 0, 300)]], (array)($c['storia'] ?? [])), 0, 10);
            hubble_salva($c);
            $righe[] = $cmd['tipo'] . ': ' . $testo;
        }
    } finally {
        flock($blocco, LOCK_UN);
        fclose($blocco);
    }
    $fatti = array_filter($righe, fn($x) => !str_ends_with($x, ' in attesa del giro'));
    if ($fatti && hubble_collegato()) hubble_manda_rapporto('comandi eseguiti', 1);
    return implode('; ', $righe);
}

/**
 * Il comando "aggiorna": l'ultima versione ufficiale con il percorso dell'aggiornamento automatico. [esito, testo].
 * 2.53.1: $forza ("Aggiorna comunque" nella console): anche con moduli del sito, con un pacchetto caricato e non applicato e dopo un
 * tentativo non riuscito (agg_auto_giro()); firma di plumeCMS, copia, controllo dopo e ritorno indietro restano.
 */
function hubble_aggiorna(bool $forza = false): array {
    require_once __DIR__ . '/versione-nuova.php';
    require_once __DIR__ . '/giro.php';
    $prima = cms_versione();
    $inizio = time();
    $c = versione_controlla(true);
    if ($c['errore'] !== '') return ['errore', 'non so qual è l\'ultima versione: ' . $c['errore']];
    $riga = agg_auto_giro('hubble', $forza);
    $u = agg_auto_stato()['registro'][0] ?? null;
    if (is_array($u) && (int)($u['quando'] ?? 0) >= $inizio && ($u['origine'] ?? '') === 'hubble') {
        return [$u['esito'] === 'ok' ? 'ok' : 'errore', ($forza ? 'forzato: ' : '') . ($u['esito'] === 'ok' ? 'aggiornato da ' . $prima . ' alla ' . $u['a'] : 'non aggiornato: ' . $u['motivo']) . '.'];
    }
    return ['saltato', rtrim($riga, '.') . '.'];
}

// ------------------------------------------------------------
// Giro, eventi gravi, comandi in arrivo
// ------------------------------------------------------------

/** Dal giro quotidiano (includes/giro.php). '' se il sito non è collegato. */
function hubble_giro(string $da, bool $conAggiornamento, bool $completo): string {
    if (!hubble_collegato()) return '';
    $out = [];
    if (!empty(hubble_cfg()['attesa'])) $out[] = hubble_esegui_attesa($conAggiornamento);
    if ($completo && hubble_collegato()) { $e = hubble_manda_rapporto('giro quotidiano', 0, $conAggiornamento); $out[] = 'rapporto ' . ($e['ok'] ? 'mandato' : 'non riuscito (' . $e['testo'] . ')'); }
    return implode('; ', array_filter($out));
}

/**
 * Un evento grave (aggiornamento non riuscito, file del CMS cambiati, tutto il sito fuori dai motori): il rapporto parte a fine
 * richiesta, dopo la pagina. Al massimo uno ogni 10 minuti per tipo di evento.
 */
function hubble_evento_grave(string $motivo): void {
    try {
        $c = hubble_cfg();
        if (!hubble_collegato($c)) return;
        $tipo = strtok($motivo, ':');
        if ((int)($c['grave'][$tipo] ?? 0) > time() - HUBBLE_GRAVE_OGNI) return;
        $c['grave'][$tipo] = time();
        hubble_salva($c);
        register_shutdown_function(function () use ($motivo) {
            try {
                if (PHP_SAPI !== 'cli' && function_exists('giro_manda_pagina')) giro_manda_pagina();
                hubble_manda_rapporto('evento: ' . mb_substr($motivo, 0, 200), 1);
            } catch (Throwable $e) { error_log('Hubble, rapporto dopo un evento: ' . $e->getMessage()); }
        });
    } catch (Throwable $e) { error_log('Hubble, evento: ' . $e->getMessage()); }
}

/** Dopo il controllo dei file (includes/impronte.php): più differenze di prima = evento grave. */
function hubble_controlla_file(array $r): void {
    $c = hubble_cfg();
    if (!hubble_collegato($c) || !empty($r['senza_impronte'])) return;
    $n = (int)($r['n_cambiati'] ?? 0) + (int)($r['n_mancanti'] ?? 0) + (int)($r['n_in_piu'] ?? 0);
    $prima = (int)($c['file_noti'] ?? 0);
    if ($n === $prima) return;
    $c['file_noti'] = $n;
    hubble_salva($c);
    if ($n > $prima) hubble_evento_grave('file del CMS cambiati: ' . $n . ' differenze');
}

/** Dopo un salvataggio di SEO e AEO (robots, robots.txt): tutto il sito appena uscito dai motori = evento grave. */
function hubble_controlla_noindex(): void {
    $c = hubble_cfg();
    if (!hubble_collegato($c)) return;
    $n = hubble_noindex();
    $ora = $n['noindex_sito'] || $n['robots_blocca_tutto'];
    if ($ora === !empty($c['noindex_noto'])) return;
    $c['noindex_noto'] = $ora;
    hubble_salva($c);
    if ($ora) hubble_evento_grave('noindex di tutto il sito acceso');
}

/** Una chiamata uguale (sito, tempo, impronta del corpo) già vista nei 10 minuti? Se no la segna. */
function hubble_ripetuta(string $sito, int $tempo, string $corpo): bool {
    $f = cms_radice() . '/aggiornamenti/.hubble-visti.json';
    @mkdir(dirname($f), 0755, true);
    $h = @fopen($f, 'c+');
    if (!$h) return true; // senza il file non si può escludere una ripetizione: meglio rifiutare
    flock($h, LOCK_EX);
    $visti = json_decode((string)stream_get_contents($h), true);
    $visti = is_array($visti) ? array_filter($visti, fn($t) => (int)$t > time() - HUBBLE_RIPETIZIONI) : [];
    $k = hash('sha256', $sito . '|' . $tempo . '|' . hash('sha256', $corpo));
    $gia = isset($visti[$k]);
    if (!$gia) $visti[$k] = time();
    if (count($visti) > 5000) $visti = array_slice($visti, -5000, null, true);
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode($visti));
    flock($h, LOCK_UN);
    fclose($h);
    return $gia;
}

/**
 * Controlla una chiamata che arriva dalla console (api/hubble.php). Ritorna [codice HTTP, errore] con 0 se va bene.
 * $sito, $tempo, $firma: le intestazioni; $corpo: il corpo grezzo.
 */
function hubble_controlla_arrivo(string $sito, string $tempo, string $firma, string $corpo): array {
    $c = hubble_cfg();
    if (!hubble_collegato($c)) return [410, 'questo sito non è collegato a Hubble'];
    if (!preg_match('/^[0-9a-f]{32}$/D', $sito) || !hash_equals((string)$c['sito_id'], $sito)) return [403, 'sito sconosciuto'];
    if (!preg_match('/^\d{1,12}$/D', $tempo) || abs(time() - (int)$tempo) > HUBBLE_FINESTRA) return [401, 'orario fuori finestra'];
    $seg = hubble_segreto($c);
    if ($seg === '' || !preg_match('/^sha256=[0-9a-f]{64}$/D', $firma) || !hash_equals(hubble_firma($seg, (int)$tempo, $corpo), $firma)) return [401, 'firma non valida'];
    if (hubble_ripetuta($sito, (int)$tempo, $corpo)) return [409, 'chiamata già ricevuta'];
    return [0, ''];
}
