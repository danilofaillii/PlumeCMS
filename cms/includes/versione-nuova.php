<?php
/**
 * "C'è una versione nuova" (1.3.0, 27 ottobre 2026): il pannello chiede al sito ufficiale di plumeCMS qual e l'ultima
 * versione e, se e più nuova di questa, l'amministratore la scarica e la mette nella coda di Aggiornamenti con un clic.
 * Da li si applica come uno zip caricato a mano: snapshot, file, ripristino da solo se qualcosa va storto.
 *
 * Da dove (1.6.2, decisione di Danilo): sempre VERSIONE_SITO_UFFICIALE, scritto qui e portato dagli aggiornamenti stessi;
 * nessuno lo scrive più nel pannello (il campo della 1.3.1 non c'è più e l'impostazione versione_sito, se un sito l'aveva
 * salvata, si ignora). Solo per le prove, CMS_AGGIORNAMENTI_URL nel config.local.php lo sostituisce (prove/prova-versione.js).
 * E l'indirizzo di un plumeCMS, senza barra finale. Il sito ufficiale risponde con api/versione.php per la serie VERSIONE_SERIE del suo
 * download manager: versione, nome, sha256 e dimensione del file.
 *
 * Quando: al massimo una volta al giorno (la risposta si ricorda nell'impostazione versione_controllo_cache), mai
 * durante il caricamento di una pagina: la dashboard e la pagina Aggiornamenti mostrano quello che sanno e, se e
 * vecchio, il browser chiede il controllo dopo (aggiornamenti.php, azione versione_controlla). Solo l'amministratore.
 * Si spegne da Aggiornamenti (impostazione versione_controllo = 0).
 *
 * Sicurezza: solo HTTPS (con il certificato verificato), timeout brevi, nessun redirect seguito, risposta JSON di al
 * massimo 16 KB, zip di al massimo VERSIONE_MAX_ZIP, lunghezza e sha256 controllati prima di metterlo in coda; in coda
 * passa da agg_leggi_manifest come ogni pacchetto (firma obbligatoria se la pagina Sicurezza la chiede). Se la rete non
 * c'è, il controllo dice "non raggiungibile" e il pannello funziona come prima.
 *
 * Solo per le prove: con CMS_AGGIORNAMENTI_HTTP_PROVA definita a true nel config.local.php si accetta anche http://
 * (due installazioni locali, prove/prova-versione.js). Su un sito vero non va mai definita. CMS_VERSIONE_SENZA_CURL fa
 * usare gli stream anche dove c'è cURL (prove/prova-hubble-fase1.js).
 *
 * 2.42.0: le chiamate passano da cURL quando c'è (versione_http_curl), con gli stream come riserva; la richiesta porta il
 * conteggio anonimo (versione_conteggio: i, cms, php; includes/installazioni.php sul sito ufficiale); il controllo parte
 * anche dal giro quotidiano (includes/giro.php), che c'è anche senza amministratore nel pannello.
 */

require_once __DIR__ . '/aggiornamenti.php';

// 1.6.1: il sito ufficiale di plumeCMS (prima l'installazione di prova in una cartella).
const VERSIONE_SITO_UFFICIALE = 'https://plumecms.it'; // 2.4.0: il dominio definitivo (prima il vecchio indirizzo ufficiale, vedi includes/firma.php)
const VERSIONE_SERIE = 'plumecms-ultima-aggiornamento';
// 2.47.0: la console Hubble (hubble.plumecms.it con l'addon acceso) prende il suo aggiornamento, che porta anche l'addon:
// hubble.plumecms-<versione>-aggiornamento.zip nel Download del sito ufficiale (nascosto dalle pagine, includes/scaricabili.php).
const VERSIONE_SERIE_CONSOLE = 'hubble.plumecms-ultima-aggiornamento';
const VERSIONE_OGNI = 86400;            // un controllo al giorno
const VERSIONE_MAX_ZIP = 52428800;      // 50 MB
const VERSIONE_TIMEOUT = 5;             // secondi per la risposta JSON
const VERSIONE_TIMEOUT_ZIP = 60;        // secondi per lo zip

/** L'indirizzo del sito ufficiale (senza barra finale): VERSIONE_SITO_UFFICIALE, o CMS_AGGIORNAMENTI_URL solo nelle prove. */
function versione_sito(): string {
    if (defined('CMS_AGGIORNAMENTI_URL')) return rtrim(trim((string)CMS_AGGIORNAMENTI_URL), '/');
    return rtrim(VERSIONE_SITO_UFFICIALE, '/');
}

/**
 * 2.3.0: "Installa ora" dalla dashboard (scarica, controlla e applica in un clic) solo dove l'aggiornamento del prodotto basta:
 * un sito con moduli suoi (moduli/<nome>/modulo.php, non gli addon) può volere un pacchetto fatto apposta, quindi passa da
 * Aggiornamenti, dove prima si legge il riepilogo e poi si applica.
 */
function versione_installabile_qui(): bool {
    // 3.9.0: il ponte del motore (moduli/plume-motore, 2.41.1) non è un modulo del sito: rimasto lì, non ferma gli aggiornamenti.
    foreach (glob(cms_radice() . '/moduli/*/modulo.php') ?: [] as $f) if (basename(dirname($f)) !== 'plume-motore') return false;
    return true;
}

/**
 * 2.47.0: la serie da chiedere al sito ufficiale. La console (cms_hubble_console_qui() e l'addon hubble acceso) chiede la sua: con
 * l'aggiornamento normale perderebbe le novità dell'addon (che non c'è più nel prodotto). Ogni altro sito la serie di sempre.
 */
function versione_serie(): string {
    $console = function_exists('cms_hubble_console_qui') && cms_hubble_console_qui() && in_array('hubble', cms_addon_attivi(), true)
        && is_file(cms_radice() . '/addon/hubble/modulo.php');
    return $console ? VERSIONE_SERIE_CONSOLE : VERSIONE_SERIE;
}

/** Il controllo e acceso? (Aggiornamenti, "Controlla da solo") */
function versione_attivo(): bool {
    return (string)get_setting('versione_controllo', '1') !== '0';
}

/** Un indirizzo che si può chiamare: https (o http solo con la costante delle prove), con un host. */
function versione_url_ok(string $u): bool {
    $p = parse_url($u);
    if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return false;
    $schema = strtolower((string)($p['scheme'] ?? ''));
    return $schema === 'https' || ($schema === 'http' && defined('CMS_AGGIORNAMENTI_HTTP_PROVA') && CMS_AGGIORNAMENTI_HTTP_PROVA === true);
}

/** Lo stesso host (e schema e porta) del sito ufficiale: lo zip si scarica solo da li. */
function versione_stesso_host(string $u): bool {
    $a = parse_url(versione_sito()); $b = parse_url($u);
    if (!is_array($a) || !is_array($b)) return false;
    return strtolower((string)($a['scheme'] ?? '')) === strtolower((string)($b['scheme'] ?? '')) && strtolower((string)($a['host'] ?? '')) === strtolower((string)($b['host'] ?? ''))
        && (int)($a['port'] ?? 0) === (int)($b['port'] ?? 0);
}

/**
 * Una GET verso il sito ufficiale, senza seguire redirect. $verso: un file dove scrivere (lo zip) oppure null (la
 * risposta torna come testo). Al massimo $max byte. Ritorna il testo (o '' se scritto su file); eccezione se va male.
 * 2.42.0: con cURL quando c'è (su un hosting vero allow_url_fopen era spento e il controllo falliva); gli stream di PHP
 * restano come riserva. Gli stessi vincoli nei due modi: https (http solo con la costante delle prove), niente rimandi,
 * certificato verificato, dimensione massima, tempo massimo.
 */
function versione_http(string $url, int $max, int $timeout, ?string $verso = null): string {
    if (!versione_url_ok($url)) throw new RuntimeException('Indirizzo non ammesso (serve https): ' . $url);
    if (function_exists('curl_init') && !defined('CMS_VERSIONE_SENZA_CURL')) return versione_http_curl($url, $max, $timeout, $verso);
    // 2.6.0: con allow_url_fopen spento fopen() non apre https e prima si leggeva "il sito non risponde": si dice la causa.
    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN))
        throw new RuntimeException('Il server non ha né l\'estensione curl né allow_url_fopen acceso, e non può chiamare il sito ufficiale. In cPanel accendi l\'estensione curl ("Seleziona versione PHP", scheda Estensioni) oppure allow_url_fopen (MultiPHP INI Editor), poi riprova.');
    return versione_http_stream($url, $max, $timeout, $verso);
}

/** 2.42.0: la stessa GET con cURL. */
function versione_http_curl(string $url, int $max, int $timeout, ?string $verso = null): string {
    $out = null;
    if ($verso !== null) { $out = @fopen($verso, 'wb'); if (!$out) throw new RuntimeException('Non riesco a scrivere in ' . dirname($verso)); }
    $testo = ''; $letti = 0; $troppo = false; $nonOk = false;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXREDIRS => 0, CURLOPT_HEADER => false,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROXY => '', // come gli stream di PHP: nessun proxy preso dall'ambiente
        CURLOPT_CONNECTTIMEOUT => min($timeout, 10),
        // La risposta JSON ha un tempo totale; lo zip un tempo totale largo, ma si ferma se resta quasi fermo per $timeout secondi.
        CURLOPT_TIMEOUT => $verso === null ? $timeout : max($timeout, 600),
        CURLOPT_LOW_SPEED_LIMIT => 512, CURLOPT_LOW_SPEED_TIME => $timeout,
        CURLOPT_HTTPHEADER => ['User-Agent: ' . CMS_NOME . '/' . cms_versione(), 'Accept: application/json, application/zip', 'Connection: close'],
        CURLOPT_WRITEFUNCTION => function ($c, string $pezzo) use (&$testo, &$letti, &$troppo, &$nonOk, $max, $out): int {
            if ((int)curl_getinfo($c, CURLINFO_RESPONSE_CODE) !== 200) { $nonOk = true; return 0; }
            $letti += strlen($pezzo);
            if ($letti > $max) { $troppo = true; return 0; }
            if ($out) fwrite($out, $pezzo); else $testo .= $pezzo;
            return strlen($pezzo);
        },
    ]);
    $ok = curl_exec($ch);
    $errno = curl_errno($ch);
    $codice = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($out) fclose($out);
    $host = (string)parse_url($url, PHP_URL_HOST);
    if ($troppo) throw new RuntimeException('La risposta e più grande del previsto: interrotta.');
    if ($codice >= 300 && $codice < 400) throw new RuntimeException('Il sito ufficiale ha risposto con un rimando (' . $codice . '): per sicurezza non si segue.');
    if ($codice !== 0 && $codice !== 200) throw new RuntimeException('Il sito ufficiale ha risposto ' . $codice . '.');
    if ($ok === false || $errno) {
        if (in_array($errno, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true))
            throw new RuntimeException('Il certificato HTTPS del sito ' . $host . ' non è valido per questo server (scaduto, per un altro nome o di un\'autorità che il server non conosce).');
        if ($errno === 28) throw new RuntimeException('Il sito ufficiale è troppo lento: riprova più tardi.');
        throw new RuntimeException('Il sito ' . $host . ' non risponde (rete assente o sito spento).');
    }
    if ($codice !== 200 || $nonOk) throw new RuntimeException('Il sito ufficiale ha risposto in modo illeggibile.');
    return $testo;
}

/** La GET con gli stream di PHP (fino alla 2.41.2 l'unico modo; dalla 2.42.0 la riserva senza cURL). */
function versione_http_stream(string $url, int $max, int $timeout, ?string $verso = null): string {
    $ctx = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => $timeout, 'follow_location' => 0, 'max_redirects' => 0, 'ignore_errors' => true,
            'header' => "User-Agent: " . CMS_NOME . '/' . cms_versione() . "\r\nAccept: application/json, application/zip\r\nConnection: close\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false],
    ]);
    $vecchio = ini_get('default_socket_timeout');
    ini_set('default_socket_timeout', (string)$timeout);
    // 2.2.0: gli avvisi di PHP si raccolgono tutti (il primo dice del certificato, l'ultimo solo "failed to open stream").
    $avvisi = [];
    set_error_handler(function ($n, $m) use (&$avvisi) { $avvisi[] = (string)$m; return true; });
    try { $h = fopen($url, 'rb', false, $ctx); } finally { restore_error_handler(); }
    ini_set('default_socket_timeout', (string)$vecchio);
    if (!$h) {
        // Un certificato che non va (scaduto, per un altro nome, di un'autorità sconosciuta) si dice: "non risponde" confondeva.
        $e = implode(' ', $avvisi);
        if (preg_match('~certificate|SSL operation failed|crypto|peer~i', $e))
            throw new RuntimeException('Il certificato HTTPS del sito ' . parse_url($url, PHP_URL_HOST) . ' non è valido per questo server (scaduto, per un altro nome o di un\'autorità che il server non conosce).');
        throw new RuntimeException('Il sito ' . parse_url($url, PHP_URL_HOST) . ' non risponde (rete assente o sito spento).');
    }
    try {
        $meta = stream_get_meta_data($h);
        $righe = (array)($meta['wrapper_data'] ?? []);
        $codice = 0;
        foreach ($righe as $r) if (preg_match('~^HTTP/\S+\s+(\d{3})~', (string)$r, $m)) $codice = (int)$m[1]; // l'ultima riga di stato
        if ($codice >= 300 && $codice < 400) throw new RuntimeException('Il sito ufficiale ha risposto con un rimando (' . $codice . '): per sicurezza non si segue.');
        if ($codice !== 200) throw new RuntimeException('Il sito ufficiale ha risposto ' . ($codice ?: 'in modo illeggibile') . '.');
        $out = $verso !== null ? @fopen($verso, 'wb') : null;
        if ($verso !== null && !$out) throw new RuntimeException('Non riesco a scrivere in ' . dirname($verso));
        $testo = ''; $letti = 0;
        while (!feof($h)) {
            $pezzo = fread($h, 65536);
            if ($pezzo === false) break;
            if (stream_get_meta_data($h)['timed_out'] ?? false) throw new RuntimeException('Il sito ufficiale è troppo lento: riprova più tardi.');
            $letti += strlen($pezzo);
            if ($letti > $max) throw new RuntimeException('La risposta e più grande del previsto: interrotta.');
            if ($out) fwrite($out, $pezzo); else $testo .= $pezzo;
        }
        if ($out) fclose($out);
        return $testo;
    } finally {
        fclose($h);
    }
}

/**
 * 2.42.0: il numero anonimo di questa installazione, 32 esadecimali casuali nati al primo uso (impostazione
 * installazione_id). Mai derivato dall'indirizzo o da altri dati del sito: serve solo a contare una volta ogni sito.
 */
function installazione_id(): string {
    $id = strtolower(trim((string)get_setting('installazione_id', '')));
    if (preg_match('/^[0-9a-f]{32}$/D', $id)) return $id;
    $id = bin2hex(random_bytes(16));
    try { save_setting('installazione_id', $id); } catch (Throwable $e) { error_log('installazione_id: ' . $e->getMessage()); }
    return $id;
}

/** 2.42.0: i soli tre valori che la richiesta della versione porta in più: i, cms, php. */
function versione_conteggio(): array {
    $v = cms_versione();
    return ['i' => installazione_id(), 'cms' => preg_match('/^\d+(\.\d+){1,3}$/', $v) ? $v : '', 'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION];
}

/**
 * 3.8.0: il conteggio parte solo da un sito vero. Un sito di prova o in locale (localhost, 127.x, ::1, nomi che finiscono in
 * .local, .test, .localhost, .invalid, .example, indirizzi di reti private) chiede la versione lo stesso, ma senza i tre valori:
 * prima riempiva il conteggio di installazioni che non esistono. Con CMS_AGGIORNAMENTI_URL (solo nelle prove, sito ufficiale
 * finto) il conteggio parte sempre, così le prove del conteggio restano possibili.
 */
function versione_conteggio_ammesso(): bool {
    if (defined('CMS_AGGIORNAMENTI_URL')) return true;
    $u = function_exists('cms_url_sito') ? cms_url_sito() : '';
    return versione_host_contabile(strtolower(trim((string)parse_url($u, PHP_URL_HOST), '[]')));
}

/** 3.8.0: un nome di host è di un sito vero (si conta) o di prova e in locale (non si conta)? */
function versione_host_contabile(string $h): bool {
    if ($h === '') return false;
    if (in_array($h, ['localhost', '::1'], true)) return false;
    if (preg_match('/\.(local|localhost|test|invalid|example|lan|internal)$/D', $h)) return false;
    if (filter_var($h, FILTER_VALIDATE_IP)) {
        return (bool)filter_var($h, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    return str_contains($h, '.');
}

/**
 * Chiede al sito ufficiale l'ultima versione. Ritorna i dati controllati: versione, nome, sha256, dimensione, url.
 * 2.53.1: $serie e $conteggio per la console Hubble, che chiede anche l'ultima versione del prodotto (VERSIONE_SERIE) per sapere a
 * quale versione arrivano i siti che segue (hc_ultima_ufficiale(), addon/hubble/includes/console.php): stessa strada, stesse
 * protezioni, ma senza il conteggio anonimo (la console si conta già con la sua serie). Senza parametri, come prima.
 */
function versione_chiedi(?string $serie = null, bool $conteggio = true): array {
    // 2.42.0: il conteggio anonimo delle installazioni (decisione di Danilo): solo un numero casuale del sito, la versione di
    // plumeCMS e quella di PHP (maggiore e minore). Niente indirizzo, nome o email. Il sito ufficiale non salva l'IP.
    $u = versione_sito() . '/api/versione.php?' . http_build_query(['serie' => $serie ?? versione_serie()] + ($conteggio && versione_conteggio_ammesso() ? versione_conteggio() : []), '', '&', PHP_QUERY_RFC3986);
    $j = json_decode(versione_http($u, 16384, VERSIONE_TIMEOUT), true);
    if (!is_array($j)) throw new RuntimeException('Il sito ufficiale non ha dato una risposta leggibile.');
    $v = (string)($j['versione'] ?? ''); $nome = (string)($j['nome'] ?? ''); $sha = strtolower((string)($j['sha256'] ?? ''));
    $dim = (int)($j['dimensione'] ?? 0); $url = (string)($j['url'] ?? '');
    if (!preg_match('/^\d+(\.\d+){1,3}$/', $v)) throw new RuntimeException('Versione non valida nella risposta.');
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,120}\.zip$/', $nome)) throw new RuntimeException('Nome del file non valido nella risposta.');
    if (!preg_match('/^[a-f0-9]{64}$/', $sha)) throw new RuntimeException('Impronta sha256 non valida nella risposta.');
    if ($dim <= 0 || $dim > VERSIONE_MAX_ZIP) throw new RuntimeException('Dimensione del file non ammessa nella risposta.');
    if (!versione_url_ok($url) || !versione_stesso_host($url)) throw new RuntimeException('Il file sta su un altro sito: per sicurezza non si scarica.');
    return ['versione' => $v, 'nome' => $nome, 'sha256' => $sha, 'dimensione' => $dim, 'url' => $url];
}

/** Quello che si sa: ['quando' => time, 'dati' => [...] | null, 'errore' => '' ] oppure null se non si e mai controllato. */
function versione_cache(): ?array {
    $c = json_decode((string)get_setting('versione_controllo_cache', ''), true);
    return is_array($c) && isset($c['quando']) ? $c : null;
}

/** Il controllo e da rifare? (spento: mai) */
function versione_da_controllare(): bool {
    if (!versione_attivo()) return false;
    $c = versione_cache();
    return !$c || (int)$c['quando'] < time() - VERSIONE_OGNI || (string)($c['sito'] ?? '') !== versione_sito()
        || (string)($c['serie'] ?? VERSIONE_SERIE) !== versione_serie(); // 2.47.0: la console che cambia serie ricontrolla subito
}

/** Controlla adesso (o usa quello che sa, se ha controllato da meno di un giorno e non si forza). Non lancia mai eccezioni. */
function versione_controlla(bool $forza = false): array {
    if (!$forza && !versione_da_controllare() && ($c = versione_cache())) return $c;
    try { $c = ['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => versione_chiedi(), 'errore' => '']; }
    catch (Throwable $e) { $c = ['quando' => time(), 'sito' => versione_sito(), 'serie' => versione_serie(), 'dati' => null, 'errore' => $e->getMessage()]; }
    save_setting('versione_controllo_cache', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $c;
}

/** La versione nuova, se quella che si sa e più nuova di questa: i dati, altrimenti null. */
function versione_nuova(): ?array {
    // 3.16.1: la spunta "Controlla da solo" decide solo il controllo di ogni giorno; quello che si sa (da "Controlla adesso"
    // o dal giro della notte, che controlla sempre) vale anche con la spunta spenta.
    $c = versione_cache();
    $d = $c['dati'] ?? null;
    return is_array($d) && version_compare((string)$d['versione'], cms_versione(), '>') ? $d : null;
}

/** Il pacchetto di questa versione e già nella coda? (così "Scarica e prepara" non lo mette due volte) */
function versione_in_coda(array $d): ?array {
    foreach (agg_lista_pacchetti() as $p) if (($p['file_zip'] ?? '') === $d['nome'] && ($p['stato'] ?? '') !== 'applicato') return $p;
    return null;
}

/** 2.43.0: ferma l'installazione da sola di un pacchetto senza la firma valida di plumeCMS, con il motivo. */
function versione_solo_firmati(array $m): void {
    $f = (string)($m['firma_plume'] ?? '');
    if ($f === 'valida') return;
    $v = (string)($m['versione'] ?? '');
    if ($f === 'non_verificabile') throw new RuntimeException('il pacchetto della versione ' . $v . ' ha la firma di plumeCMS, ma questo server non la può controllare (manca l\'estensione sodium di PHP): non lo installo da solo. Puoi installarlo a mano da Impostazioni > Aggiornamenti con "Scarica e prepara"');
    throw new RuntimeException('il pacchetto della versione ' . $v . ' non ha la firma di plumeCMS: non lo installo da solo. Puoi installarlo a mano da Impostazioni > Aggiornamenti con "Scarica e prepara", se sai da dove viene');
}

/**
 * "Scarica e prepara": scarica lo zip della versione nuova, controlla dimensione e sha256, lo mette nella coda degli
 * aggiornamenti come uno zip caricato a mano. Ritorna l'id del pacchetto. Lo applica l'amministratore con "Applica ora".
 */
function versione_scarica_e_prepara(bool $soloFirmati = false): string {
    $c = versione_controlla(true); // si riparte sempre dai dati di adesso: il file potrebbe essere cambiato
    $d = $c['dati'] ?? null;
    if (!$d) throw new RuntimeException('Non riesco a sapere qual e l\'ultima versione: ' . ($c['errore'] ?: 'nessuna risposta') . '.');
    if (!version_compare($d['versione'], cms_versione(), '>')) throw new RuntimeException('Hai già l\'ultima versione (' . cms_versione() . ').');
    if ($p = versione_in_coda($d)) {
        if ($soloFirmati) versione_solo_firmati(($p['manifest'] ?? []) + ['versione' => $d['versione']]);
        return $p['id'];
    }
    @set_time_limit(VERSIONE_TIMEOUT_ZIP + 60);
    $tmp = agg_dir('pacchetti') . '/.scarico-' . bin2hex(random_bytes(6)) . '.zip';
    try {
        versione_http($d['url'], $d['dimensione'], VERSIONE_TIMEOUT_ZIP, $tmp);
        if ((int)filesize($tmp) !== $d['dimensione']) throw new RuntimeException('Lo zip scaricato non è intero (' . agg_fmt_bytes((int)filesize($tmp)) . ' invece di ' . agg_fmt_bytes($d['dimensione']) . ').');
        if (!hash_equals($d['sha256'], (string)hash_file('sha256', $tmp))) throw new RuntimeException('Lo zip scaricato non corrisponde all\'impronta sha256 del sito ufficiale: non lo uso.');
        // 2.43.0: aggiornamento automatico, Installa ora e il comando di Hubble installano solo pacchetti con la firma valida di
        // plumeCMS. Un pacchetto senza firma (o con la firma che il server non sa controllare) non entra nemmeno nella coda.
        if ($soloFirmati) versione_solo_firmati(agg_leggi_manifest($tmp) + ['versione' => $d['versione']]);
        $id = agg_registra_pacchetto($tmp, $d['nome']); // sposta $tmp nella coda, dopo aver letto il manifest
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
    if (function_exists('sicurezza_log')) sicurezza_log('pacchetto', (string)($_SESSION['admin_username'] ?? ''), (int)($_SESSION['admin_user_id'] ?? 0), 'scaricato dal sito ufficiale: ' . $d['nome'] . ' (' . $d['versione'] . ')');
    return $id;
}
