<?php
/**
 * 3.16.2: la guardia della demo (richiesta di Danilo del 22 dicembre 2026: "Non devono esserci MAI stop della demo e nessuno
 * deve riuscire a creare problemi"; la demo sta nello stesso account dell'hosting di altri siti, quindi non deve mai prendersi
 * tutto il server). Si carica solo con define('CMS_DEMO', true), da includes/config.php, e demo_guardia() parte su ogni richiesta
 * web prima di sessione, database e pagina. Manuale tecnico, capitolo 111.
 *
 * Cosa fa, in quest'ordine, senza toccare il database (salvo il controllo del peso del database, solo sui POST):
 *  1. registra un gestore di chiusura: errori fatali e richieste lente finiscono nel registro dettagliato;
 *  2. tempo massimo DEMO_TEMPO_MAX secondi per richiesta;
 *  3. i limiti di PHP nel file .user.ini della cartella del CMS (caricamenti piccoli, che PHP rifiuta prima di leggere il file);
 *  4. richiesta troppo grande (oltre DEMO_RICHIESTA_MAX): 413, subito;
 *  5. limiti per indirizzo: richieste al minuto, POST al minuto, POST sul sito pubblico ogni 10 minuti, file all'ora;
 *  6. i posti: al massimo DEMO_POSTI richieste della demo lavorano insieme; le altre aspettano fino a DEMO_POSTI_ATTESA secondi,
 *     poi 503 "la demo è piena, riprova fra poco". Così la demo non prende mai tutti i processi dell'account;
 *  7. i file caricati, ovunque (pannello, form del sito, aree riservate): al massimo DEMO_FILE_PER_RICHIESTA, ognuno fino a
 *     DEMO_FOTO_MAX, solo immagini vere (lette dal contenuto, non dal nome, fino a DEMO_PIXEL_MAX pixel), i PDF veri solo nei
 *     form del sito, i CSV solo nell'importazione dei contatti; il tetto della cartella uploads/ si conta in fila (un blocco
 *     su file), così mille caricamenti insieme non lo superano;
 *  8. il peso del database, sui POST: oltre DEMO_DB_CRESCITA rispetto all'ultimo azzeramento la demo si azzera subito.
 *
 * Il registro dettagliato sta in aggiornamenti/demo/eventi/AAAA-MM-GG.log (vietato al web), una riga per evento, separata da
 * tabulazioni: ora, tipo, indirizzo, metodo e percorso (senza la parte dopo il "?"), dettaglio. Si legge da Impostazioni > Demo.
 */

const DEMO_RICHIESTA_MAX = 3145728;        // 3 MB per richiesta (il file da 2 MB più il resto del modulo)
const DEMO_RICHIESTA_MAX_PAUSA = 83886080; // 80 MB, solo in Aggiornamenti durante la pausa ("Rimanda"), per lo zip
const DEMO_FILE_PER_RICHIESTA = 5;
const DEMO_PIXEL_MAX = 25000000;           // oltre, un'immagine piccola su disco può chiedere gigabyte di memoria
const DEMO_UPLOADS_FATTORE = 3;            // ogni foto ne genera altre (WebP, misure per gli schermi): si conta il triplo
const DEMO_IMPORT_RIGHE = 2;               // contatti per importazione
const DEMO_TEMPO_MAX = 30;                 // secondi per richiesta
const DEMO_LENTA = 10;                     // una richiesta più lunga di così va nel registro
const DEMO_EVENTI_MAX = 5242880;           // 5 MB per giorno di registro (poi si gira: il file di prima resta come .1)
const DEMO_EVENTI_GIORNI = 14;
// Questi si possono scrivere prima nel config.local.php di un sito di prova:
defined('DEMO_POSTI') || define('DEMO_POSTI', 8);                       // richieste della demo che lavorano insieme
defined('DEMO_POSTI_ATTESA') || define('DEMO_POSTI_ATTESA', 1.5);       // secondi di attesa di un posto prima del 503
defined('DEMO_IP_MINUTO') || define('DEMO_IP_MINUTO', 180);             // richieste al minuto per indirizzo
defined('DEMO_IP_POST_MINUTO') || define('DEMO_IP_POST_MINUTO', 40);    // POST al minuto per indirizzo
defined('DEMO_IP_EDITOR_MINUTO') || define('DEMO_IP_EDITOR_MINUTO', 600); // l'editor ridisegna la tela a ogni pausa: un conto suo
defined('DEMO_IP_PUBBLICO_10MIN') || define('DEMO_IP_PUBBLICO_10MIN', 20); // POST al sito pubblico ogni 10 minuti per indirizzo
defined('DEMO_IP_FILE_ORA') || define('DEMO_IP_FILE_ORA', 40);          // file caricati all'ora per indirizzo
defined('DEMO_DB_CRESCITA') || define('DEMO_DB_CRESCITA', 52428800);    // 50 MB di database in più dall'ultimo azzeramento
defined('DEMO_ENTRATE_TUTTE') || define('DEMO_ENTRATE_TUTTE', 300);     // entrate ogni 10 minuti, da tutti gli indirizzi insieme

/** Il peso di un file in parole brevi (byte, KB, MB). */
function demo_peso_testo(int $b): string {
    if ($b < 1024) return $b . ' byte';
    if ($b < 1048576) return round($b / 1024) . ' KB';
    return number_format($b / 1048576, 1, ',', '') . ' MB';
}

/** L'indirizzo di chi chiama (REMOTE_ADDR: il server lo mette, il visitatore non lo sceglie). */
function demo_ip(): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Il percorso della richiesta senza la parte dopo il "?" (lì possono stare codici e token). */
function demo_percorso(): string {
    $u = (string)($_SERVER['REQUEST_URI'] ?? '');
    $p = strpos($u, '?');
    return mb_substr($p === false ? $u : substr($u, 0, $p), 0, 200);
}

/** La pagina chiamata è del pannello (cartella admin/ del CMS)? */
function demo_e_pannello(): bool {
    $f = str_replace('\\', '/', (string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    return str_contains($f, '/admin/');
}

function demo_cartella(string $nome): string {
    $d = demo_dir() . '/' . $nome;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

/**
 * Una riga nel registro dettagliato. Non fallisce mai e non rallenta: una scrittura in coda al file del giorno.
 * $tipo: entrata, caricamento, rifiutato, limite, piena, importazione, spento, azzeramento, salute, errore, lenta, database, limiti_php.
 */
function demo_eventi(string $tipo, string $dettaglio = ''): void {
    try {
        $d = demo_cartella('eventi');
        $f = $d . '/' . date('Y-m-d') . '.log';
        if (is_file($f) && filesize($f) > DEMO_EVENTI_MAX) @rename($f, $d . '/' . date('Y-m-d') . '.1.log');
        $pulisci = fn(string $s, int $n) => mb_substr(str_replace(["\t", "\r", "\n"], ' ', $s), 0, $n);
        $metodo = PHP_SAPI === 'cli' ? 'CLI' : (string)($_SERVER['REQUEST_METHOD'] ?? '');
        $riga = date('Y-m-d H:i:s') . "\t" . $pulisci($tipo, 20) . "\t" . (PHP_SAPI === 'cli' ? '-' : demo_ip()) . "\t"
            . $pulisci($metodo . ' ' . (PHP_SAPI === 'cli' ? 'cron' : demo_percorso()), 220) . "\t" . $pulisci($dettaglio, 600) . "\n";
        @file_put_contents($f, $riga, FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) {
        error_log('demo eventi: ' . $e->getMessage());
    }
}

/** Vero una volta ogni $secondi per la stessa chiave (per non riempire il registro quando qualcuno insiste). */
function demo_una_volta(string $chiave, int $secondi): bool {
    $f = demo_cartella('segni') . '/' . md5($chiave);
    $t = @filemtime($f);
    if ($t !== false && time() - $t < $secondi) return false;
    @touch($f);
    return true;
}

/** Le righe del registro dettagliato più recenti, dalla più nuova: [[ora, tipo, ip, richiesta, dettaglio], ...]. */
function demo_eventi_righe(int $n = 200, string $tipo = ''): array {
    $d = demo_dir() . '/eventi';
    $file = is_dir($d) ? (glob($d . '/*.log') ?: []) : [];
    usort($file, fn($a, $b) => strcmp(basename($b), basename($a)) ?: (str_contains($a, '.1.log') <=> str_contains($b, '.1.log')));
    $out = [];
    foreach ($file as $f) {
        $righe = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        for ($i = count($righe) - 1; $i >= 0; $i--) {
            $c = explode("\t", $righe[$i], 5);
            if (count($c) < 5 || ($tipo !== '' && $c[1] !== $tipo)) continue;
            $out[] = $c;
            if (count($out) >= $n) return $out;
        }
    }
    return $out;
}

/** I file del registro dettagliato: [nome => peso], dal più nuovo. */
function demo_eventi_file(): array {
    $d = demo_dir() . '/eventi';
    $out = [];
    foreach ((is_dir($d) ? (glob($d . '/*.log') ?: []) : []) as $f) $out[basename($f)] = (int)filesize($f);
    krsort($out);
    return $out;
}

/** Toglie i giorni di registro oltre DEMO_EVENTI_GIORNI, i limiti per indirizzo e i segni vecchi (dall'azzeramento). */
function demo_eventi_pulizia(): void {
    $limite = time() - DEMO_EVENTI_GIORNI * 86400;
    foreach ((glob(demo_dir() . '/eventi/*.log') ?: []) as $f) if ((int)@filemtime($f) < $limite) @unlink($f);
    foreach (['limiti' => 7200, 'segni' => 86400] as $c => $eta) foreach ((glob(demo_dir() . '/' . $c . '/*') ?: []) as $f) if (time() - (int)@filemtime($f) > $eta) @unlink($f);
}

/** Risponde e chiude, senza sessione né database: JSON per le chiamate API, una pagina semplice per il resto. */
function demo_guardia_rifiuta(int $codice, string $messaggio, int $riprova = 0): never {
    while (ob_get_level() > 0) @ob_end_clean();
    if (!headers_sent()) {
        http_response_code($codice);
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        if ($riprova > 0) header('Retry-After: ' . $riprova);
    }
    $percorso = demo_percorso();
    $json = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || str_ends_with($percorso, '-api.php')
        || str_contains($percorso, '/api/') || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    if ($json) {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'demo' => true, 'errore' => $messaggio, 'messaggio' => $messaggio], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    $m = htmlspecialchars($messaggio, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>Demo di plumeCMS</title>'
        . '<style>body{margin:0;font:17px/1.5 system-ui,sans-serif;background:#f4f5f7;color:#111827}main{max-width:560px;margin:12vh auto;padding:2rem 1.5rem;background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08)}h1{font-size:1.3rem;margin:0 0 .6rem}a{color:#1d4ed8}</style>'
        . '</head><body><main><h1>Demo di plumeCMS</h1><p>' . $m . '</p><p><a href="javascript:history.back()">Torna indietro</a></p></main></body></html>';
    exit;
}

/**
 * Conta una richiesta dell'indirizzo in più finestre: ['nome' => [secondi, massimo, quanto conta]]. Ritorna il nome della prima
 * finestra superata, '' se va tutto bene. Un file per indirizzo, con un blocco: niente database.
 */
function demo_conta(array $finestre): string {
    $f = @fopen(demo_cartella('limiti') . '/' . hash('sha256', demo_ip()), 'c+');
    if (!$f) return '';
    try {
        if (!flock($f, LOCK_EX)) return '';
        $j = json_decode((string)stream_get_contents($f), true);
        if (!is_array($j)) $j = [];
        $adesso = time();
        $fuori = '';
        foreach ($finestre as $nome => [$secondi, $max, $quanto]) {
            if ($quanto <= 0) continue;
            [$inizio, $n] = (isset($j[$nome]) && is_array($j[$nome]) && count($j[$nome]) === 2) ? $j[$nome] : [0, 0];
            if ($adesso - (int)$inizio >= $secondi) { $inizio = $adesso; $n = 0; }
            $n = (int)$n + $quanto;
            $j[$nome] = [(int)$inizio, $n];
            if ($n > $max && $fuori === '') $fuori = $nome;
        }
        ftruncate($f, 0); rewind($f);
        fwrite($f, (string)json_encode($j));
        return $fuori;
    } finally {
        @flock($f, LOCK_UN);
        @fclose($f);
    }
}

/** Prende uno dei DEMO_POSTI (blocco su file, rilasciato da solo a fine richiesta). Aspetta fino a DEMO_POSTI_ATTESA secondi. */
function demo_posto_prendi(): bool {
    $d = demo_cartella('posti');
    $fine = microtime(true) + DEMO_POSTI_ATTESA;
    $primo = random_int(0, DEMO_POSTI - 1);
    do {
        for ($k = 0; $k < DEMO_POSTI; $k++) {
            $f = @fopen($d . '/' . (($primo + $k) % DEMO_POSTI), 'c');
            if (!$f) return true; // senza file di blocco non si ferma nessuno: meglio servire che rifiutare tutti
            if (flock($f, LOCK_EX | LOCK_NB)) { $GLOBALS['demo_posto'] = $f; return true; }
            fclose($f);
        }
        usleep(150000);
    } while (microtime(true) < $fine);
    return false;
}

/** Quanti posti sono occupati adesso (per la pagina della demo). */
function demo_posti_occupati(): int {
    $n = 0;
    $d = demo_cartella('posti');
    for ($i = 0; $i < DEMO_POSTI; $i++) {
        $f = @fopen($d . '/' . $i, 'c');
        if (!$f) continue;
        if (flock($f, LOCK_EX | LOCK_NB)) flock($f, LOCK_UN); else $n++;
        fclose($f);
    }
    return $n;
}

/** La demo è in pausa ("Rimanda di 2 ore" dell'amministratore vero)? Allora i caricamenti grandi in Aggiornamenti passano. */
function demo_in_pausa(): bool {
    return (int)(demo_giro()['pausa_fino'] ?? 0) > demo_adesso();
}

// ------------------------------------------------------------
// I limiti di PHP: il file .user.ini della cartella del CMS
// ------------------------------------------------------------

const DEMO_INI_INIZIO = '; plumeCMS demo: inizio (scritto da plumeCMS, non toccare queste righe)';
const DEMO_INI_FINE = '; plumeCMS demo: fine';

/** Le righe dei limiti: strette di solito, larghe durante la pausa (per caricare lo zip di aggiornamento). */
function demo_ini_righe(bool $largo): string {
    $v = $largo ? ['64M', '80M', 20, 300, 300] : ['2M', '3M', DEMO_FILE_PER_RICHIESTA, DEMO_TEMPO_MAX, 20];
    return DEMO_INI_INIZIO . "\nupload_max_filesize = {$v[0]}\npost_max_size = {$v[1]}\nmax_file_uploads = {$v[2]}\nmax_execution_time = {$v[3]}\nmax_input_time = {$v[4]}\n" . DEMO_INI_FINE . "\n";
}

/**
 * Scrive (o riscrive) il blocco della demo in .user.ini, lasciando com'è quello che c'era già (per esempio le righe di cPanel).
 * PHP lo rilegge entro qualche minuto (user_ini.cache_ttl, di solito 300 secondi). Ritorna vero se il file è a posto.
 */
function demo_ini_scrivi(bool $largo): bool {
    $f = cms_radice() . '/.user.ini';
    $prima = is_file($f) ? (string)@file_get_contents($f) : '';
    $senza = (string)preg_replace('/' . preg_quote(DEMO_INI_INIZIO, '/') . '.*?' . preg_quote(DEMO_INI_FINE, '/') . '\n?/s', '', $prima);
    $nuovo = rtrim($senza) . ($senza !== '' && trim($senza) !== '' ? "\n\n" : '') . demo_ini_righe($largo);
    if ($nuovo === $prima) return true;
    $tmp = $f . '.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $nuovo, LOCK_EX) === false || !@rename($tmp, $f)) { @unlink($tmp); return false; }
    @chmod($f, 0644);
    return true;
}

/** Tiene il blocco giusto in .user.ini: un file piccolo dice quale c'è, e si riscrive solo quando cambia. */
function demo_ini_controlla(): void {
    $voglio = demo_in_pausa() ? 'largo' : 'stretto';
    $segno = demo_dir() . '/limiti-php.txt';
    if ((string)@file_get_contents($segno) === $voglio && is_file(cms_radice() . '/.user.ini')) return;
    if (demo_ini_scrivi($voglio === 'largo')) {
        @file_put_contents($segno, $voglio, LOCK_EX);
        demo_eventi('limiti_php', $voglio === 'largo' ? 'caricamenti grandi aperti (pausa): fino a 64 MB' : 'caricamenti stretti: 2 MB per file, 3 MB per richiesta');
    } elseif (demo_una_volta('ini-non-scritto', 3600)) {
        demo_eventi('limiti_php', 'non riesco a scrivere .user.ini nella cartella del CMS: restano i controlli di plumeCMS');
    }
}

// ------------------------------------------------------------
// I file caricati
// ------------------------------------------------------------

/** Il tetto della cartella uploads/ si conta in un file, in fila: il peso noto più quello che arriva. */
function demo_peso_prenota(int $byte): bool {
    $f = @fopen(demo_dir() . '/peso.json', 'c+');
    if (!$f) return demo_peso_uploads() + $byte <= DEMO_UPLOADS_MAX;
    try {
        if (!flock($f, LOCK_EX)) return false;
        $j = json_decode((string)stream_get_contents($f), true);
        $peso = is_array($j) && isset($j['byte']) ? (int)$j['byte'] : demo_peso_uploads();
        if ($peso + $byte > DEMO_UPLOADS_MAX) return false;
        ftruncate($f, 0); rewind($f);
        fwrite($f, (string)json_encode(['byte' => $peso + $byte, 'aggiornato' => time()]));
        return true;
    } finally {
        @flock($f, LOCK_UN);
        @fclose($f);
    }
}

/** Dopo un azzeramento o un fissaggio: il peso vero della cartella uploads/. */
function demo_peso_ricalcola(): int {
    $p = demo_peso_uploads();
    @file_put_contents(demo_dir() . '/peso.json', (string)json_encode(['byte' => $p, 'aggiornato' => time()]), LOCK_EX);
    return $p;
}

/** Un'immagine vera, letta dal contenuto: tipo fra quelli ammessi, misure lette, non oltre DEMO_PIXEL_MAX pixel. '' se va bene. */
function demo_immagine_vera(string $tmp, string $ext): string {
    $info = @getimagesize($tmp);
    $tipi = [IMAGETYPE_JPEG => ['jpg', 'jpeg'], IMAGETYPE_PNG => ['png'], IMAGETYPE_GIF => ['gif'], IMAGETYPE_WEBP => ['webp']];
    if (!$info || !isset($tipi[$info[2]]) || !in_array($ext, $tipi[$info[2]], true)) return 'Nella demo si caricano solo immagini (JPG, PNG, WebP, GIF): nel tuo sito puoi caricare anche video, PDF e altri file.';
    if ((int)$info[0] < 1 || (int)$info[1] < 1 || (int)$info[0] * (int)$info[1] > DEMO_PIXEL_MAX) return 'Nella demo le immagini arrivano al massimo a 25 milioni di pixel (per esempio 6000 x 4000).';
    return '';
}

/**
 * I file di questa richiesta vanno bene nella demo? '' se sì, altrimenti il perché. Vale per ogni pagina: pannello, form del
 * sito, aree riservate. Il controllo del contenuto è qui; il codice che salva poi ricodifica le immagini (via ogni cosa nascosta).
 */
function demo_file_controlla(): string {
    $caricati = demo_file_caricati($_FILES);
    if (!$caricati) return '';
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pannello = demo_e_pannello();
    $csvAmmesso = $pannello && $script === 'newsletter-importa.php';
    $pdfAmmesso = !$pannello && $script === 'modulo.php';
    if (count($caricati) > DEMO_FILE_PER_RICHIESTA) return 'Nella demo si caricano al massimo ' . DEMO_FILE_PER_RICHIESTA . ' file alla volta.';
    $tot = 0;
    foreach ($caricati as [$nome, $tmp, $peso, $errore]) {
        if ($errore === UPLOAD_ERR_INI_SIZE || $errore === UPLOAD_ERR_FORM_SIZE || $peso > DEMO_FOTO_MAX || ($tmp !== '' && is_file($tmp) && filesize($tmp) > DEMO_FOTO_MAX)) return 'Nella demo si caricano file fino a 2 MB l\'uno: nel tuo sito il limite lo decidi tu.';
        if ($errore !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) return 'Il file non è arrivato intero: riprova.';
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if ($csvAmmesso && in_array($ext, ['csv', 'txt'], true)) {
            $testa = (string)@file_get_contents($tmp, false, null, 0, 4096);
            if ($testa === '' || preg_match('/[\x00-\x08\x0E-\x1F]/', $testa)) return 'Il file non è un CSV di testo: nella demo si importano solo file CSV.';
            $tot += $peso; continue;
        }
        if ($pdfAmmesso && $ext === 'pdf') {
            if ((string)@file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') return 'Il file non è un PDF vero: nella demo nei form si allegano solo immagini e PDF.';
            $tot += $peso; continue;
        }
        $perche = demo_immagine_vera($tmp, $ext);
        if ($perche !== '') return $csvAmmesso && $ext === 'xlsx' ? 'Nella demo si importano solo file CSV (fino a ' . DEMO_IMPORT_RIGHE . ' contatti): nel tuo sito anche i file Excel.' : $perche;
        $tot += $peso;
    }
    if (!demo_peso_prenota($tot * DEMO_UPLOADS_FATTORE)) return 'La demo ha già molte immagini caricate: aspetta il prossimo azzeramento (ogni ora) per caricarne altre.';
    return '';
}

// ------------------------------------------------------------
// Il database
// ------------------------------------------------------------

/** Il peso delle tabelle del sito (dati e indici), letto al massimo una volta al minuto. */
function demo_peso_db(bool $fresco = false): int {
    $f = demo_dir() . '/db.json';
    $j = json_decode((string)@file_get_contents($f), true);
    if (!$fresco && is_array($j) && time() - (int)($j['t'] ?? 0) < 60) return (int)($j['byte'] ?? 0);
    $st = db()->prepare('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_name LIKE ?');
    $st->execute([str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], DB_PREFIX) . '%']);
    $p = (int)$st->fetchColumn();
    @file_put_contents($f, (string)json_encode(['t' => time(), 'byte' => $p]), LOCK_EX);
    return $p;
}

/** Il database è cresciuto troppo dall'ultimo azzeramento? Allora la demo si azzera alla prossima richiesta. */
function demo_db_controlla(): string {
    $g = demo_giro();
    $base = (int)($g['db_base'] ?? 0);
    if ($base <= 0 || !demo_stato()) return '';
    $p = demo_peso_db();
    if ($p <= $base + DEMO_DB_CRESCITA) return '';
    if ((int)($g['riprova'] ?? 0) > demo_adesso() || empty($g['riprova'])) {
        $g['riprova'] = demo_adesso();
        demo_json_scrivi('giro.json', $g);
        demo_eventi('database', 'il database è cresciuto di ' . round(($p - $base) / 1048576) . ' MB dall\'ultimo azzeramento: azzero subito');
    }
    return 'La demo si sta rimettendo come nuova: rientra fra un minuto.';
}

// ------------------------------------------------------------
// La guardia
// ------------------------------------------------------------

/** Alla fine di ogni richiesta: errori fatali e richieste lente nel registro. */
function demo_guardia_chiusura(): void {
    $u = error_get_last();
    if ($u && in_array((int)$u['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        $msg = (string)preg_replace('/\s+Stack trace:.*$/s', '', (string)$u['message']);
        $dove = str_replace(rtrim(str_replace('\\', '/', cms_radice()), '/') . '/', '', str_replace('\\', '/', (string)$u['file'])) . ':' . (int)$u['line'];
        demo_eventi('errore', $msg . ' (' . $dove . ', memoria ' . round(memory_get_peak_usage(true) / 1048576) . ' MB)');
    }
    $durata = microtime(true) - (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
    if ($durata > DEMO_LENTA) demo_eventi('lenta', round($durata, 1) . ' s, memoria ' . round(memory_get_peak_usage(true) / 1048576) . ' MB');
}

/** Le eccezioni non gestite (da includes/errori.php): nel registro con file e riga. */
function demo_eventi_eccezione(Throwable $e): void {
    $dove = str_replace(rtrim(str_replace('\\', '/', cms_radice()), '/') . '/', '', str_replace('\\', '/', $e->getFile())) . ':' . $e->getLine();
    demo_eventi('errore', get_class($e) . ': ' . $e->getMessage() . ' (' . $dove . ')');
}

/** La guardia: da includes/config.php, su ogni richiesta web della demo, prima di tutto il resto. */
function demo_guardia(): void {
    if (PHP_SAPI === 'cli') return;
    register_shutdown_function('demo_guardia_chiusura');
    @set_time_limit(DEMO_TEMPO_MAX);
    demo_ini_controlla();
    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pannello = demo_e_pannello();

    // Richiesta troppo grande: prima di tutto il resto. Durante la pausa, solo Aggiornamenti accetta lo zip.
    $grande = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $max = ($pannello && $script === 'aggiornamenti.php' && demo_in_pausa()) ? DEMO_RICHIESTA_MAX_PAUSA : DEMO_RICHIESTA_MAX;
    if ($grande > $max) {
        if (demo_una_volta('grande:' . demo_ip(), 60)) demo_eventi('rifiutato', 'richiesta troppo grande: ' . round($grande / 1048576, 1) . ' MB');
        demo_guardia_rifiuta(413, 'Nella demo si caricano file fino a 2 MB l\'uno: nel tuo sito il limite lo decidi tu.');
    }
    // PHP ha già scartato i dati perché oltre post_max_size: si dice perché, invece di una pagina che non capisce.
    if ($post && $grande > 0 && !$_POST && !$_FILES && str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data')) {
        demo_eventi('rifiutato', 'richiesta oltre il limite di PHP: ' . round($grande / 1048576, 1) . ' MB');
        demo_guardia_rifiuta(413, 'Nella demo si caricano file fino a 2 MB l\'uno: nel tuo sito il limite lo decidi tu.');
    }

    // Limiti per indirizzo.
    $quantiFile = count(demo_file_caricati($_FILES));
    $editor = $pannello && $script === 'editor-api.php';
    $fuori = demo_conta([
        'tutte' => [60, DEMO_IP_MINUTO, $editor ? 0 : 1],
        'post' => [60, DEMO_IP_POST_MINUTO, ($post && !$editor) ? 1 : 0],
        'editor' => [60, DEMO_IP_EDITOR_MINUTO, $editor ? 1 : 0],
        'pubblico' => [600, DEMO_IP_PUBBLICO_10MIN, ($post && !$pannello) ? 1 : 0],
        'file' => [3600, DEMO_IP_FILE_ORA, $quantiFile],
    ]);
    if ($fuori !== '') {
        if (demo_una_volta('limite:' . $fuori . ':' . demo_ip(), 60)) demo_eventi('limite', 'troppe richieste dallo stesso indirizzo (' . $fuori . ')');
        $testi = ['file' => 'Nella demo si caricano al massimo ' . DEMO_IP_FILE_ORA . ' file all\'ora: riprova più tardi.',
            'pubblico' => 'Troppi invii da questo indirizzo: riprova fra qualche minuto.'];
        demo_guardia_rifiuta(429, $testi[$fuori] ?? 'Troppe richieste da questo indirizzo: aspetta un minuto e riprova.', 60);
    }

    // I posti: la demo non prende mai più di DEMO_POSTI processi dell'account.
    if (!demo_posto_prendi()) {
        if (demo_una_volta('piena', 10)) demo_eventi('piena', 'tutti i ' . DEMO_POSTI . ' posti occupati: richiesta respinta con 503');
        demo_guardia_rifiuta(503, 'La demo è piena in questo momento: riprova fra qualche secondo.', 5);
    }

    // I file caricati.
    if ($quantiFile > 0) {
        $perche = demo_file_controlla();
        if ($perche !== '') {
            $nomi = implode(', ', array_map(fn($c) => $c[0] . ' (' . demo_peso_testo((int)$c[2]) . ')', array_slice(demo_file_caricati($_FILES), 0, 5)));
            demo_eventi('rifiutato', 'caricamento in ' . $script . ': ' . $perche . ' File: ' . $nomi);
            demo_guardia_rifiuta(422, $perche);
        }
        $GLOBALS['demo_file_controllati'] = true;
        foreach (demo_file_caricati($_FILES) as [$nome, , $peso]) demo_eventi('caricamento', $script . ': ' . $nome . ' (' . demo_peso_testo((int)$peso) . ')');
    }

    // Il database, solo sui POST (gli altri non lo fanno crescere).
    if ($post) {
        try {
            $perche = demo_db_controlla();
            if ($perche !== '') demo_guardia_rifiuta(503, $perche, 60);
        } catch (Throwable $e) {
            if (demo_una_volta('db-peso', 600)) demo_eventi('database', 'non riesco a leggere il peso del database: ' . $e->getMessage());
        }
    }
}
