<?php
/**
 * 3.0.0, gruppo contenuti: il motore dei widget per contenuti e dati (includes/editor-widget-contenuti.php).
 *
 * Qui sta quello che non è disegno: leggere una tabella incollata o un CSV (con i numeri all'italiana), le quantità della
 * ricetta, le durate ISO 8601, i file audio e PDF del sito controllati dal loro inizio, i numeri veri del sito per "Numeri dal
 * vivo" (con una memoria breve), i termini del glossario, le domande frequenti del sito e la ricerca di "Risposte dal sito",
 * con il conteggio anonimo delle domande senza risposta e il limite per connessione.
 *
 * Tabelle (create al primo uso, utf8mb4):
 *   wt_domande         le domande senza risposta, ripulite (niente email, niente numeri lunghi), con quante volte e l'ultima
 *   wt_domande_limiti  il limite per connessione: impronta dell'IP con un sale del giorno, l'ora, quante domande
 *
 * Niente variabili in cima al file: si carica dentro una funzione (editor_carica_widget_esterni).
 */

const WT_TABELLA_RIGHE = 1000;      // righe al massimo di una tabella (incollata o da CSV)
const WT_TABELLA_COLONNE = 20;      // colonne al massimo
const WT_GRAFICO_RIGHE = 60;        // categorie al massimo di un grafico
const WT_GRAFICO_SERIE = 6;         // serie al massimo di un grafico
const WT_CSV_BYTE = 2097152;        // un CSV oltre 2 MB non si legge
const WT_DOMANDE_ORA = 30;          // domande all'ora per connessione
const WT_NUMERI_CACHE = 600;        // secondi di memoria dei numeri dal vivo
const WT_AUDIO = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'wav' => 'audio/wav'];

// ------------------------------------------------------------
// Testi e numeri
// ------------------------------------------------------------

/** Un testo corto e pulito: niente a capo, niente caratteri di controllo, al massimo $max caratteri. */
function wt_testo($x, int $max = 200): string {
    $s = is_scalar($x) ? (string)$x : '';
    $s = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', str_replace(["\r", "\n", "\t"], ' ', $s));
    return mb_substr(trim($s), 0, $max);
}

/**
 * Un numero scritto all'italiana o all'inglese: "1.234,5", "1234.5", "12%", "€ 3,20", "-4". Ritorna float o null.
 * "1.234" con tre cifre dopo il punto e senza virgola vale milleduecentotrentaquattro (all'italiana).
 */
function wt_numero($x): ?float {
    if (is_int($x) || is_float($x)) return (float)$x;
    $s = trim((string)$x);
    if ($s === '' || mb_strlen($s) > 40) return null;
    $s = (string)preg_replace('/[\s\x{00A0}\x{202F}€$£%]+/u', '', $s);
    if (!preg_match('/^[-+]?[\d.,]+$/', $s) || !preg_match('/\d/', $s)) return null;
    $neg = str_starts_with($s, '-');
    $s = ltrim($s, '+-');
    $virgola = strrpos($s, ','); $punto = strrpos($s, '.');
    if ($virgola !== false && $punto !== false) {
        // il separatore che viene dopo è quello dei decimali
        if ($virgola > $punto) $s = str_replace(',', '.', str_replace('.', '', $s));
        else $s = str_replace(',', '', $s);
    } elseif ($virgola !== false) {
        $s = substr_count($s, ',') > 1 ? str_replace(',', '', $s) : str_replace(',', '.', $s);
    } elseif ($punto !== false && (substr_count($s, '.') > 1 || preg_match('/^\d{1,3}\.\d{3}$/', $s))) {
        $s = str_replace('.', '', $s);
    }
    if (!is_numeric($s)) return null;
    $n = (float)$s;
    return is_finite($n) ? ($neg ? -$n : $n) : null;
}

/** Un numero per chi legge: 1.234,5 (al massimo $dec decimali, gli zeri in fondo tolti). */
function wt_num_it(float $n, int $dec = 2): string {
    $s = number_format($n, $dec, ',', '.');
    if ($dec > 0) $s = rtrim(rtrim($s, '0'), ',');
    return $s === '-0' ? '0' : $s;
}

/** Un testo da mettere in una cella: una formula di un foglio di calcolo resta testo, mai calcolata (e si vede com'è). */
function wt_cella($x): string {
    return wt_testo($x, 300);
}

// ------------------------------------------------------------
// Tabelle incollate e CSV
// ------------------------------------------------------------

/** Il separatore di una tabella incollata: tabulazione, punto e virgola o virgola (quello che divide meglio la prima riga). */
function wt_separatore(string $prima): string {
    if (str_contains($prima, "\t")) return "\t";
    $pv = substr_count($prima, ';'); $v = substr_count($prima, ',');
    if ($pv > 0 && $pv >= $v) return ';';
    if ($v > 0) return ',';
    return $pv > 0 ? ';' : "\t";
}

/**
 * Una tabella da un testo incollato o da un CSV: [intestazione, righe], con al massimo WT_TABELLA_RIGHE righe e
 * WT_TABELLA_COLONNE colonne, celle pulite (testo). La prima riga è l'intestazione. Le virgolette del CSV valgono.
 */
function wt_tabella_da_testo(string $testo, int $maxRighe = WT_TABELLA_RIGHE): array {
    $testo = str_replace(["\r\n", "\r"], "\n", $testo);
    if (str_starts_with($testo, "\xEF\xBB\xBF")) $testo = substr($testo, 3);
    $testo = trim($testo, "\n");
    if ($testo === '') return [[], []];
    $sep = wt_separatore(strtok($testo, "\n") ?: '');
    $righe = [];
    $h = fopen('php://temp', 'r+');
    fwrite($h, $testo);
    rewind($h);
    while (($r = fgetcsv($h, 0, $sep, '"', '')) !== false) {
        if ($r === [null] || $r === ['']) continue;
        $righe[] = array_map('wt_cella', array_slice($r, 0, WT_TABELLA_COLONNE));
        if (count($righe) > $maxRighe) break;
    }
    fclose($h);
    if (!$righe) return [[], []];
    $testa = array_shift($righe);
    $n = count($testa);
    foreach ($righe as &$r) $r = array_slice(array_pad($r, $n, ''), 0, $n);
    unset($r);
    return [$testa, $righe];
}

/** Un file CSV del Download manager (per nome): il testo, oppure '' (file mancante, troppo grande o non di testo). */
function wt_csv_scaricabile(string $nome): string {
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,120}$/', $nome) || !function_exists('scaricabili_leggi')) return '';
    $f = scaricabili_leggi($nome);
    if (!$f || ($f['ext'] ?? '') !== 'csv' || !is_file((string)$f['percorso']) || filesize((string)$f['percorso']) > WT_CSV_BYTE) return '';
    $t = (string)@file_get_contents((string)$f['percorso']);
    if (str_contains($t, "\0")) return '';
    if (!mb_check_encoding($t, 'UTF-8')) $t = mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
    return $t;
}

/** I file del Download manager di un'estensione, per una tendina: nome => titolo. */
function wt_opzioni_scaricabili(string $ext, string $nessuno = 'Nessuno'): array {
    $o = ['' => $nessuno];
    if (!function_exists('scaricabili_elenco') && is_file(__DIR__ . '/scaricabili.php')) require_once __DIR__ . '/scaricabili.php';
    if (!function_exists('scaricabili_elenco')) return $o;
    try {
        foreach (scaricabili_elenco() as $x) if ($x['ext'] === $ext && empty($x['riservato']) && empty($x['nascosto'])) $o[$x['nome']] = $x['titolo'] . ' (' . $x['file'] . ')';
    } catch (Throwable $e) {}
    return $o;
}

// ------------------------------------------------------------
// Ricetta
// ------------------------------------------------------------

/**
 * Una quantità della ricetta: "200", "1,5", "1/2", "1 1/2", "½", "q.b.". Ritorna [numero o null, testo da mostrare].
 * Null = non si ricalcola con le porzioni (q.b., "un pizzico").
 */
function wt_quantita(string $q): array {
    $q = trim($q);
    $frazioni = ['½' => '1/2', '⅓' => '1/3', '⅔' => '2/3', '¼' => '1/4', '¾' => '3/4', '⅛' => '1/8'];
    $s = strtr($q, $frazioni);
    $s = (string)preg_replace('/(\d)(\d\/\d)/', '$1 $2', $s);
    if (preg_match('~^(\d+)\s+(\d+)/(\d+)$~', $s, $m) && (int)$m[3] > 0) return [(int)$m[1] + (int)$m[2] / (int)$m[3], $q];
    if (preg_match('~^(\d+)/(\d+)$~', $s, $m) && (int)$m[2] > 0) return [(int)$m[1] / (int)$m[2], $q];
    $n = wt_numero($s);
    return [$n !== null && $n >= 0 ? $n : null, $q];
}

/** Una quantità leggibile: le frazioni comuni (1/2, 1/3, 1/4, 2/3, 3/4) per i numeri piccoli, altrimenti un decimale. */
function wt_quantita_testo(float $n): string {
    if ($n <= 0) return '0';
    $intero = (int)floor($n);
    $resto = $n - $intero;
    if ($n < 20) {
        foreach (['1/4' => 0.25, '1/3' => 1 / 3, '1/2' => 0.5, '2/3' => 2 / 3, '3/4' => 0.75] as $t => $f) {
            if (abs($resto - $f) < 0.04) return ($intero > 0 ? $intero . ' ' : '') . $t;
        }
        if ($resto < 0.04) return (string)$intero;
        if ($resto > 0.96) return (string)($intero + 1);
    }
    return wt_num_it($n >= 100 ? round($n) : round($n, 1), 1);
}

/** Minuti in ISO 8601 (PT1H30M), oppure '' per zero. */
function wt_durata_iso(int $min): string {
    if ($min <= 0) return '';
    $h = intdiv($min, 60); $m = $min % 60;
    return 'PT' . ($h ? $h . 'H' : '') . ($m ? $m . 'M' : '');
}

/** Minuti in parole: "1 ora e 30 minuti", "45 minuti". */
function wt_durata_testo(int $min): string {
    if ($min <= 0) return '';
    $h = intdiv($min, 60); $m = $min % 60;
    $o = $h ? ($h === 1 ? '1 ora' : $h . ' ore') : '';
    $mm = $m ? ($m === 1 ? '1 minuto' : $m . ' minuti') : '';
    return $o !== '' && $mm !== '' ? "$o e $mm" : ($o . $mm);
}

/** "mm:ss" o "h:mm:ss" in secondi (capitoli e durata dell'audio), oppure null. */
function wt_secondi(string $t): ?int {
    $t = trim($t);
    if (!preg_match('/^(?:(\d{1,2}):)?(\d{1,3}):(\d{2})$/', $t, $m)) return null;
    return (int)($m[1] ?: 0) * 3600 + (int)$m[2] * 60 + min(59, (int)$m[3]);
}

/** Secondi in ISO 8601 (PT1H2M3S). */
function wt_secondi_iso(int $s): string {
    if ($s <= 0) return '';
    $h = intdiv($s, 3600); $m = intdiv($s % 3600, 60); $x = $s % 60;
    return 'PT' . ($h ? $h . 'H' : '') . ($m ? $m . 'M' : '') . ($x ? $x . 'S' : '');
}

/** Gli allergeni scritti in un campo, con l'elenco del Menu del ristorante se c'è: [nome lungo, ...]. */
function wt_allergeni(string $testo): array {
    if (trim($testo) === '') return [];
    if (function_exists('ewe_allergeni') && defined('EWE_ALLERGENI')) {
        $out = [];
        foreach (ewe_allergeni($testo) as $n) $out[] = EWE_ALLERGENI[$n][1];
        if ($out) return $out;
    }
    return array_values(array_filter(array_map(fn($x) => wt_testo($x, 60), preg_split('/[,;]+/u', $testo) ?: [])));
}

// ------------------------------------------------------------
// File del sito: immagini, PDF, audio
// ------------------------------------------------------------

/** Un percorso di un file del sito (/uploads/... o /cartella/uploads/...), oppure '' (niente indirizzi esterni né "..").  */
function wt_percorso_sito(string $u): string {
    $u = trim($u);
    if ($u === '' || strlen($u) > 500 || str_contains($u, '..') || preg_match('~[\s"\'<>()\\\\]~', $u)) return '';
    if (preg_match('~^https?://~i', $u)) {
        $base = defined('SITO_URL') ? rtrim((string)SITO_URL, '/') : '';
        if ($base === '' || !str_starts_with($u, $base . '/')) return '';
        $u = substr($u, strlen($base));
        $c = function_exists('cms_sito_base') ? cms_sito_base() : '';
        if ($c !== '') $u = $c . $u;
    }
    return str_starts_with($u, '/') && !str_starts_with($u, '//') ? $u : '';
}

/** Il file sul disco di un percorso dentro la cartella delle immagini, oppure ''. */
function wt_file_uploads(string $percorso): string {
    if (!function_exists('cms_uploads_url') || !function_exists('cms_uploads_dir')) return '';
    $base = rtrim((string)parse_url(cms_uploads_url(), PHP_URL_PATH), '/');
    $p = (string)parse_url($percorso, PHP_URL_PATH);
    if ($base === '' || !str_starts_with($p, $base . '/')) return '';
    $rel = rawurldecode(substr($p, strlen($base) + 1));
    if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0")) return '';
    $f = cms_uploads_dir() . '/' . $rel;
    $vero = realpath($f);
    $dir = realpath(cms_uploads_dir());
    return $vero && $dir && str_starts_with($vero, $dir . DIRECTORY_SEPARATOR) && is_file($vero) ? $vero : '';
}

/** Il tipo vero di un file audio dal suo inizio: mp3, m4a, ogg, wav, oppure null. Mai dal nome. */
function wt_audio_tipo(string $file): ?string {
    $t = (string)@file_get_contents($file, false, null, 0, 16);
    if (strlen($t) < 12) return null;
    if (str_starts_with($t, 'ID3') || (ord($t[0]) === 0xFF && (ord($t[1]) & 0xE0) === 0xE0)) return 'mp3';
    if (substr($t, 4, 4) === 'ftyp' && in_array(substr($t, 8, 4), ['M4A ', 'M4B ', 'mp42', 'isom', 'iso2', 'dash'], true)) return 'm4a';
    if (str_starts_with($t, 'OggS')) return 'ogg';
    if (str_starts_with($t, 'RIFF') && substr($t, 8, 4) === 'WAVE') return 'wav';
    return null;
}

/** Un file audio del sito va bene? Estensione ammessa, tipo vero uguale all'estensione, niente codice PHP in testa. */
function wt_audio_ok(string $file): bool {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!isset(WT_AUDIO[$ext]) || !is_file($file)) return false;
    $vero = wt_audio_tipo($file);
    $atteso = ['mp3' => 'mp3', 'm4a' => 'm4a', 'ogg' => 'ogg', 'oga' => 'ogg', 'opus' => 'ogg', 'wav' => 'wav'][$ext];
    if ($vero !== $atteso) return false;
    $testa = (string)@file_get_contents($file, false, null, 0, 4096);
    return !preg_match('/<\?php|<\?=|<script/i', $testa);
}

/**
 * Carica un file audio nella cartella delle immagini (<immagini>/audio/AAAA/MM/), come media_carica_video() per i video:
 * MP3, M4A, OGG, WAV controllati dal loro inizio, peso massimo, nome scelto qui. ['url' => ...] oppure ['errore' => ...].
 * Pronta per la voce Media del pannello (docs-sviluppo/3.0.0/contenuti/serve-al-nucleo.md); il widget oggi la usa con i file del
 * Download manager (MP3) e con quelli già nella cartella audio.
 */
function wt_audio_carica(?array $f, int $maxMb = 64): array {
    $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if (in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return ['errore' => 'Il file audio supera il limite di caricamento del server (' . ini_get('upload_max_filesize') . ').'];
    if (!$f || $err !== UPLOAD_ERR_OK) return ['errore' => 'Caricamento del file audio non riuscito: riprova.'];
    if ((int)$f['size'] > $maxMb * 1048576) return ['errore' => "File audio troppo pesante: massimo $maxMb MB."];
    $dichiarata = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    $vero = wt_audio_tipo((string)$f['tmp_name']);
    $mappa = ['mp3' => 'mp3', 'm4a' => 'm4a', 'ogg' => 'ogg', 'oga' => 'ogg', 'opus' => 'ogg', 'wav' => 'wav'];
    if ($vero === null || !isset($mappa[$dichiarata]) || $mappa[$dichiarata] !== $vero) return ['errore' => 'Formati accettati per l\'audio: MP3, M4A, OGG e WAV.'];
    $testa = (string)@file_get_contents((string)$f['tmp_name'], false, null, 0, 4096);
    if (preg_match('/<\?php|<\?=|<script/i', $testa)) return ['errore' => 'Il file non è un audio valido.'];
    $rel = 'audio/' . date('Y/m');
    $dir = cms_uploads_dir() . '/' . $rel;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return ['errore' => 'La cartella dei media non è scrivibile.'];
    $base = trim(substr((string)preg_replace('/[^a-z0-9-]+/', '-', strtolower(pathinfo((string)$f['name'], PATHINFO_FILENAME))), 0, 60), '-') ?: 'audio';
    $nome = $base . '-' . bin2hex(random_bytes(3)) . '.' . $vero;
    if (!is_uploaded_file((string)$f['tmp_name']) || !move_uploaded_file((string)$f['tmp_name'], "$dir/$nome")) return ['errore' => 'Il file audio non si è salvato.'];
    @chmod("$dir/$nome", 0644);
    return ['url' => cms_uploads_url() . '/' . $rel . '/' . $nome];
}

/** I file audio per la tendina del widget: quelli MP3 del Download manager (d:<nome>) e quelli nella cartella audio (percorso). */
function wt_opzioni_audio(): array {
    $o = ['' => 'Scrivi l\'indirizzo qui sotto'];
    foreach (wt_opzioni_scaricabili('mp3', '') as $k => $t) if ($k !== '') $o['d:' . $k] = 'Download: ' . $t;
    if (function_exists('cms_uploads_dir') && is_dir(cms_uploads_dir() . '/audio')) {
        $n = 0;
        try {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(cms_uploads_dir() . '/audio', FilesystemIterator::SKIP_DOTS)) as $f) {
                if (!$f->isFile() || !isset(WT_AUDIO[strtolower($f->getExtension())])) continue;
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(cms_uploads_dir()) + 1));
                $o[cms_uploads_url() . '/' . $rel] = 'Media: ' . $f->getFilename();
                if (++$n >= 200) break;
            }
        } catch (Throwable $e) {}
    }
    return $o;
}

/** Un audio scelto nel widget: ['url' => indirizzo da ascoltare, 'scarica' => indirizzo con il conteggio, 'tipo' => mime] oppure null. */
function wt_audio_sorgente(string $scelta, string $scritto): ?array {
    if (str_starts_with($scelta, 'd:')) {
        $nome = substr($scelta, 2);
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,120}$/', $nome) || !function_exists('scaricabili_leggi')) return null;
        $f = scaricabili_leggi($nome);
        if (!$f || $f['ext'] !== 'mp3' || !wt_audio_ok((string)$f['percorso'])) return null;
        return ['url' => cms_uploads_url() . '/scaricabili/' . rawurlencode((string)$f['file']), 'scarica' => (string)$f['url'], 'tipo' => 'audio/mpeg'];
    }
    $p = wt_percorso_sito($scelta !== '' ? $scelta : $scritto);
    if ($p === '') return null;
    $file = wt_file_uploads($p);
    if ($file === '' || !wt_audio_ok($file)) return null;
    return ['url' => $p, 'scarica' => $p, 'tipo' => WT_AUDIO[strtolower(pathinfo($file, PATHINFO_EXTENSION))]];
}

/**
 * Il PDF ha parti attive (codice JavaScript, programmi da lanciare, file allegati, moduli XFA o che mandano dati)? Si cerca nei primi 20 MB
 * del file. Un PDF così non si mostra nel riquadro: il visualizzatore del browser lo isola, ma chi legge non deve trovarsi codice
 * altrui dentro la pagina del sito. Limite: le parti dentro flussi compressi (object stream) non si vedono da qui.
 */
function wt_pdf_attivo(string $file): bool {
    $h = @fopen($file, 'rb');
    if (!$h) return true;
    $coda = '';
    $letti = 0;
    while (!feof($h) && $letti < 20971520) {
        $pezzo = (string)fread($h, 262144);
        $letti += strlen($pezzo);
        // i nomi PDF possono avere #xx al posto delle lettere (/J#61vaScript): si tolgono prima di cercare
        $t = preg_replace_callback('/#([0-9a-fA-F]{2})/', fn($m) => chr(hexdec($m[1])), $coda . $pezzo);
        if (preg_match('~/(JavaScript|JS|Launch|EmbeddedFile|EmbeddedFiles|RichMedia|XFA|SubmitForm|ImportData|GoToE)\b~', (string)$t)) { fclose($h); return true; }
        $coda = substr($pezzo, -64);
    }
    fclose($h);
    return false;
}

/** Un PDF scelto nel widget: ['url' => file da mostrare, 'scarica' => link (con il conteggio se è del Download manager), 'peso' => testo] oppure null. */
function wt_pdf_sorgente(string $scelta, string $scritto): ?array {
    $s = wt_pdf_sorgente_grezza($scelta, $scritto);
    if (!$s) return null;
    $GLOBALS['wt_pdf_attivo'] = wt_pdf_attivo($s['file']);
    return $GLOBALS['wt_pdf_attivo'] ? null : $s;
}

function wt_pdf_sorgente_grezza(string $scelta, string $scritto): ?array {
    if ($scelta !== '') {
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,120}$/', $scelta) || !function_exists('scaricabili_leggi')) return null;
        $f = scaricabili_leggi($scelta);
        if (!$f || $f['ext'] !== 'pdf' || !is_file((string)$f['percorso'])) return null;
        if (!str_starts_with((string)@file_get_contents((string)$f['percorso'], false, null, 0, 5), '%PDF')) return null;
        return ['url' => cms_uploads_url() . '/scaricabili/' . rawurlencode((string)$f['file']), 'scarica' => (string)$f['url'], 'peso' => scaricabili_peso((int)$f['peso']), 'titolo' => (string)$f['titolo'], 'file' => (string)$f['percorso']];
    }
    $p = wt_percorso_sito($scritto);
    if ($p === '' || strtolower(pathinfo((string)parse_url($p, PHP_URL_PATH), PATHINFO_EXTENSION)) !== 'pdf') return null;
    $file = wt_file_uploads($p);
    if ($file === '' || !str_starts_with((string)@file_get_contents($file, false, null, 0, 5), '%PDF')) return null;
    return ['url' => $p, 'scarica' => $p, 'peso' => function_exists('scaricabili_peso') ? scaricabili_peso((int)filesize($file)) : '', 'titolo' => '', 'file' => $file];
}

// ------------------------------------------------------------
// Numeri dal vivo
// ------------------------------------------------------------

/**
 * Le voci che "Numeri dal vivo" sa contare: chiave => [nome, addon che serve o '', privata]. Privata: la sceglie solo chi ha
 * acceso "Numeri di contatti e clienti" (lo accende solo l'amministratore).
 */
function wt_numeri_fonti(): array {
    return [
        'articoli' => ['Articoli pubblicati', '', false],
        'iscritti' => ['Iscritti alla newsletter', '', true],
        'recensioni' => ['Recensioni approvate', 'recensioni', false],
        'voto' => ['Voto medio delle recensioni (su 5)', 'recensioni', false],
        'eventi' => ['Eventi già fatti', 'eventi-iscrizione', false],
        'partecipanti' => ['Persone iscritte agli eventi', 'eventi-iscrizione', true],
        'corsi' => ['Corsi pubblicati', 'corsi', false],
        'studenti' => ['Iscritti ai corsi', 'corsi', true],
        'visitatori' => ['Visitatori negli ultimi 30 giorni (Statistiche)', 'statistiche', true],
        'clienti' => ['Clienti del CRM (trattative vinte)', 'crm', true],
    ];
}

/** L'addon serve ed è acceso? */
function wt_addon_acceso(string $nome): bool {
    if ($nome === '') return true;
    return function_exists('cms_addon_attivi') && in_array($nome, cms_addon_attivi(), true);
}

/** Una tabella esiste? (una lettura per richiesta) */
function wt_tabella_c(string $nome): bool {
    static $c = [];
    if (isset($c[$nome])) return $c[$nome];
    try { db()->query('SELECT 1 FROM ' . tbl($nome) . ' LIMIT 1'); return $c[$nome] = true; } catch (Throwable $e) { return $c[$nome] = false; }
}

/** Calcola una voce adesso (senza memoria): numero oppure null se non si può (addon spento, tabella che manca). */
function wt_numeri_calcola(string $fonte): ?float {
    $def = wt_numeri_fonti()[$fonte] ?? null;
    if (!$def || !wt_addon_acceso($def[1])) return null;
    try {
        switch ($fonte) {
            case 'articoli':
                if (!function_exists('sito_contenuti_elenco')) return null;
                return (float)count(array_filter(sito_contenuti_elenco('elenco'), fn($c) => $c['tipo'] === 'post' && empty($c['rediretto'])));
            case 'iscritti':
                return wt_tabella_c('newsletter_iscritti') ? (float)db()->query('SELECT COUNT(*) FROM ' . tbl('newsletter_iscritti') . " WHERE stato = 'attivo'")->fetchColumn() : null;
            case 'recensioni':
                return wt_tabella_c('rec_recensioni') ? (float)db()->query('SELECT COUNT(*) FROM ' . tbl('rec_recensioni') . " WHERE stato = 'approvata'")->fetchColumn() : null;
            case 'voto':
                if (!wt_tabella_c('rec_recensioni')) return null;
                $m = db()->query('SELECT AVG(stelle) FROM ' . tbl('rec_recensioni') . " WHERE stato = 'approvata'")->fetchColumn();
                return $m === null ? null : round((float)$m, 1);
            case 'eventi':
                return wt_tabella_c('evi_eventi') ? (float)db()->query('SELECT COUNT(*) FROM ' . tbl('evi_eventi') . " WHERE stato NOT IN ('bozza','annullato') AND inizio_ts < " . time())->fetchColumn() : null;
            case 'partecipanti':
                return wt_tabella_c('evi_iscrizioni') ? (float)db()->query('SELECT COUNT(*) FROM ' . tbl('evi_iscrizioni') . " WHERE stato = 'confermata'")->fetchColumn() : null;
            case 'corsi':
                return wt_tabella_c('corsi') ? (float)db()->query('SELECT COUNT(*) FROM ' . tbl('corsi') . " WHERE stato = 'pubblicato'")->fetchColumn() : null;
            case 'studenti':
                return wt_tabella_c('corsi_iscritti') ? (float)db()->query('SELECT COUNT(DISTINCT membro_id) FROM ' . tbl('corsi_iscritti'))->fetchColumn() : null;
            case 'visitatori':
                return wt_tabella_c('stat_visite') ? (float)db()->query('SELECT COALESCE(SUM(visitatori),0) FROM ' . tbl('stat_visite') . ' WHERE giorno >= ' . db()->quote(date('Y-m-d', time() - 30 * 86400)))->fetchColumn() : null;
            case 'clienti':
                if (!wt_tabella_c('crm_trattative') || !wt_tabella_c('crm_fasi')) return null;
                return (float)db()->query('SELECT COUNT(DISTINCT t.contatto_id) FROM ' . tbl('crm_trattative') . ' t JOIN ' . tbl('crm_fasi') . " f ON f.id = t.fase_id WHERE f.tipo = 'vinta' AND t.contatto_id > 0")->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('numeri dal vivo (' . $fonte . '): ' . $e->getMessage());
    }
    return null;
}

/** Il valore di una voce, con una memoria di WT_NUMERI_CACHE secondi (impostazione wt_numeri_memoria). */
function wt_numeri_valore(string $fonte): ?float {
    static $mem = null;
    if (!isset(wt_numeri_fonti()[$fonte])) return null;
    if (!wt_addon_acceso(wt_numeri_fonti()[$fonte][1])) return null;
    if ($mem === null) {
        $mem = json_decode((string)(function_exists('get_setting') ? get_setting('wt_numeri_memoria', '') : ''), true);
        if (!is_array($mem)) $mem = [];
    }
    $ora = time();
    if (isset($mem[$fonte]) && is_array($mem[$fonte]) && ($mem[$fonte][1] ?? 0) > $ora - WT_NUMERI_CACHE) {
        if (function_exists('pp_scade')) pp_scade((int)$mem[$fonte][1] + WT_NUMERI_CACHE);
        return $mem[$fonte][0] === null ? null : (float)$mem[$fonte][0];
    }
    $v = wt_numeri_calcola($fonte);
    $mem[$fonte] = [$v, $ora];
    if (function_exists('save_setting')) { try { save_setting('wt_numeri_memoria', json_encode($mem)); } catch (Throwable $e) {} }
    if (function_exists('pp_scade')) pp_scade($ora + WT_NUMERI_CACHE);
    return $v;
}

/** Arrotondato per chi legge: 1.234 diventa 1.200 (due cifre significative sopra 100); il voto resta con un decimale. */
function wt_numeri_arrotonda(float $n): float {
    if ($n < 100) return floor($n);
    $p = 10 ** (strlen((string)(int)$n) - 2);
    return floor($n / $p) * $p;
}

// ------------------------------------------------------------
// Glossario
// ------------------------------------------------------------

/** I termini pubblicati del glossario del sito (tabella glossario): [[termine, definizione, percorso]], al massimo $max. */
function wt_glossario_sito(int $max = 200): array {
    static $c = null;
    if ($c !== null) return array_slice($c, 0, $max);
    $c = [];
    try {
        if (!wt_tabella_c('glossario')) return [];
        foreach (db()->query('SELECT slug, title, definizione FROM ' . tbl('glossario') . " WHERE status = 'published' ORDER BY CHAR_LENGTH(title) DESC LIMIT 400")->fetchAll() as $r) {
            $t = wt_testo(html_entity_decode(strip_tags((string)$r['title']), ENT_QUOTES, 'UTF-8'), 80);
            $d = wt_testo(html_entity_decode(strip_tags((string)$r['definizione']), ENT_QUOTES, 'UTF-8'), 400);
            if ($t !== '' && $d !== '' && mb_strlen($t) >= 2) $c[] = [$t, $d, '/glossario/' . rawurlencode((string)$r['slug']) . '/'];
        }
    } catch (Throwable $e) { $c = []; }
    return array_slice($c, 0, $max);
}

// ------------------------------------------------------------
// Risposte dal sito: domande frequenti e ricerca, senza AI
// ------------------------------------------------------------

const WT_PAROLE_VUOTE = ['il', 'lo', 'la', 'i', 'gli', 'le', 'un', 'uno', 'una', 'di', 'a', 'da', 'in', 'con', 'su', 'per', 'tra', 'fra', 'e', 'o', 'ma', 'se',
    'che', 'chi', 'cosa', 'come', 'quando', 'dove', 'quale', 'quali', 'quanto', 'quanti', 'perche', 'del', 'dello', 'della', 'dei', 'degli', 'delle', 'al', 'allo',
    'alla', 'ai', 'agli', 'alle', 'dal', 'dalla', 'dai', 'nel', 'nella', 'nei', 'sul', 'sulla', 'mi', 'ti', 'si', 'ci', 'vi', 'non', 'e', 'sono', 'posso', 'potete',
    'avete', 'ho', 'ha', 'hanno', 'fate', 'fa', 'si', 'puo', 'voi', 'io', 'tu', 'noi', 'mio', 'mia', 'vostro', 'vostra', 'questo', 'questa', 'c'];

/** Le parole che contano di un testo: minuscole, senza accenti, senza parole vuote, la radice (le ultime lettere tolte). */
function wt_parole(string $s): array {
    $s = mb_strtolower(html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'));
    $s = function_exists('cms_ascii') ? cms_ascii($s) : strtr($s, ['à' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']);
    $out = [];
    foreach (preg_split('/[^a-z0-9]+/', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p) {
        if (strlen($p) < 2 || in_array($p, WT_PAROLE_VUOTE, true)) continue;
        $out[strlen($p) > 5 ? substr($p, 0, -2) : (strlen($p) > 3 ? substr($p, 0, -1) : $p)] = true;
    }
    return array_keys($out);
}

/** Quanto due elenchi di parole si somigliano (0-1): parole della domanda trovate nel testo, con le parole lunghe che pesano di più. */
function wt_somiglianza(array $domanda, array $testo): float {
    if (!$domanda || !$testo) return 0.0;
    $t = array_flip($testo);
    $tot = 0; $ok = 0;
    foreach ($domanda as $p) {
        $peso = strlen($p) >= 5 ? 2 : 1;
        $tot += $peso;
        if (isset($t[$p])) { $ok += $peso; continue; }
        foreach ($testo as $q) if (strlen($p) >= 4 && strlen($q) >= 4 && (str_starts_with($q, $p) || str_starts_with($p, $q))) { $ok += $peso * 0.7; break; }
    }
    return $tot ? $ok / $tot : 0.0;
}

/**
 * Le domande frequenti del sito: quelle delle schede (articoli e pagine) e quelle dei widget FAQ delle pagine dell'editor, solo dei
 * contenuti che si vedono (sito_contenuti_elenco('cerca'): senza bozze né riservati), senza le pagine noindex.
 * [[domanda, risposta, percorso, titolo della pagina]], al massimo 400.
 */
function wt_faq_sito(): array {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    if (!function_exists('sito_contenuti_elenco')) return $c;
    try { $tutti = sito_contenuti_elenco('cerca'); } catch (Throwable $e) { return $c; }
    $ammessi = [];
    foreach ($tutti as $x) {
        if (!empty($x['rediretto']) || !in_array($x['tipo'], ['post', 'page'], true)) continue;
        if ($x['tipo'] === 'page' && ($x['seo']['robots'] ?? 'index') !== 'index') continue;
        $ammessi[$x['fonte'] . ':' . (int)$x['riga']['id']] = $x;
        foreach ((array)$x['faq'] as $f) $c[] = [wt_testo($f['domanda'], 300), wt_testo($f['risposta'], 2000), $x['percorso'], $x['titolo']];
    }
    // I widget FAQ delle pagine e degli articoli fatti con l'editor: la struttura pubblicata, letta una volta.
    foreach (['pages', 'articles'] as $tab) {
        try {
            $st = db()->query('SELECT id, struttura FROM ' . tbl($tab) . " WHERE struttura IS NOT NULL AND struttura <> '' AND cestino IS NULL LIMIT 600");
            foreach ($st->fetchAll() as $r) {
                $x = $ammessi[$tab . ':' . (int)$r['id']] ?? null;
                if (!$x || !str_contains((string)$r['struttura'], '"faq"') && !str_contains((string)$r['struttura'], '"risposta"')) continue;
                $albero = json_decode((string)$r['struttura'], true);
                if (!is_array($albero) || !function_exists('editor_faq')) continue;
                foreach (editor_faq($albero) as $f) $c[] = [wt_testo(strip_tags((string)$f['domanda']), 300), wt_testo(strip_tags((string)$f['risposta']), 2000), $x['percorso'], $x['titolo']];
            }
        } catch (Throwable $e) {}
    }
    $c = array_slice(array_values(array_filter($c, fn($f) => $f[0] !== '' && $f[1] !== '')), 0, 400);
    return $c;
}

/**
 * Cerca una domanda: ['faq' => [domanda, risposta, percorso, titolo] o null, 'pagine' => [[titolo, percorso, estratto]]].
 * $proprie: le domande scritte nel widget (vengono prima). Nessuna intelligenza artificiale: parole in comune e basta.
 */
function wt_risposte_cerca(string $q, array $proprie = []): array {
    $pq = wt_parole($q);
    $out = ['faq' => null, 'pagine' => []];
    if (!$pq) return $out;
    $meglio = 0.0;
    foreach (array_merge($proprie, wt_faq_sito()) as $i => $f) {
        $s = wt_somiglianza($pq, wt_parole($f[0])) * 0.75 + wt_somiglianza($pq, wt_parole($f[0] . ' ' . $f[1])) * 0.25;
        if ($i < count($proprie)) $s += 0.02;
        if ($s > $meglio) { $meglio = $s; $out['faq'] = $f; }
    }
    if ($meglio < 0.5) $out['faq'] = null;
    if (function_exists('sito_contenuti_elenco')) {
        $pagine = [];
        try {
            foreach (sito_contenuti_elenco('cerca') as $c) {
                if (!empty($c['rediretto']) || ($c['tipo'] === 'page' && ($c['seo']['robots'] ?? 'index') !== 'index')) continue;
                $testo = (string)($c['tldr'] ?: ($c['seo']['descrizione'] ?: $c['estratto']));
                $s = wt_somiglianza($pq, wt_parole($c['titolo'])) * 0.6 + wt_somiglianza($pq, wt_parole($c['titolo'] . ' ' . $testo)) * 0.4;
                if ($s >= 0.34) $pagine[] = [$s, $c['titolo'], $c['percorso'], mb_substr(wt_testo($testo, 400), 0, 160)];
            }
        } catch (Throwable $e) {}
        usort($pagine, fn($a, $b) => $b[0] <=> $a[0]);
        foreach (array_slice($pagine, 0, 3) as $p) $out['pagine'][] = [$p[1], $p[2], $p[3]];
    }
    return $out;
}

/** Le tabelle delle domande senza risposta e del limite. */
function wt_domande_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('wt_domande') . " (
        `id` INT NOT NULL AUTO_INCREMENT,
        `testo` VARCHAR(120) NOT NULL,
        `impronta` CHAR(40) NOT NULL,
        `volte` INT NOT NULL DEFAULT 1,
        `prima` DATETIME NOT NULL,
        `ultima` DATETIME NOT NULL,
        PRIMARY KEY (`id`), UNIQUE KEY `impronta` (`impronta`), KEY `volte` (`volte`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('wt_domande_limiti') . " (
        `impronta` CHAR(64) NOT NULL,
        `ora` CHAR(10) NOT NULL,
        `n` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`impronta`, `ora`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** L'impronta della connessione: l'IP con un sale del giorno (l'IP in chiaro non si salva mai). */
function wt_impronta(): string {
    $ip = function_exists('sicurezza_ip') ? sicurezza_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $sale = function_exists('moduli_segreto') ? moduli_segreto() : (defined('DB_NAME') ? DB_NAME : 'plume');
    return hash_hmac('sha256', 'wt-domande|' . date('Y-m-d') . '|' . $ip, $sale);
}

/** Una domanda in più da questa connessione: false se ha superato il limite dell'ora. Le righe vecchie si tolgono una volta su cinquanta. */
function wt_domande_permesso(): bool {
    try {
        wt_domande_installa();
        $ora = date('YmdH');
        $imp = wt_impronta();
        db()->prepare('INSERT INTO ' . tbl('wt_domande_limiti') . ' (impronta, ora, n) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE n = n + 1')->execute([$imp, $ora]);
        $st = db()->prepare('SELECT n FROM ' . tbl('wt_domande_limiti') . ' WHERE impronta = ? AND ora = ?');
        $st->execute([$imp, $ora]);
        if (random_int(1, 50) === 1) db()->prepare('DELETE FROM ' . tbl('wt_domande_limiti') . ' WHERE ora < ?')->execute([date('YmdH', time() - 86400)]);
        return (int)$st->fetchColumn() <= WT_DOMANDE_ORA;
    } catch (Throwable $e) {
        return true;
    }
}

/**
 * Una domanda ripulita da dati personali prima di contarla: niente email, niente indirizzi, niente numeri di 5 cifre o più
 * (telefoni, codici), niente caratteri strani; 120 caratteri al massimo, minuscola.
 */
function wt_domanda_pulita(string $q): string {
    $q = mb_strtolower(wt_testo($q, 300));
    $q = (string)preg_replace('/\S+@\S+/u', '[email]', $q);
    $q = (string)preg_replace('~https?://\S+|www\.\S+~u', '[indirizzo]', $q);
    $q = (string)preg_replace('/(?:\+?\d[\s.\-\/]?){5,}/u', '[numero]', $q);
    $q = (string)preg_replace('/[^\p{L}\p{N}\s\'?.,!\[\]-]+/u', ' ', $q);
    $q = trim((string)preg_replace('/\s+/u', ' ', $q));
    return mb_substr($q, 0, 120);
}

/** Conta una domanda senza risposta (anonima). */
function wt_domande_conta(string $q): void {
    $t = wt_domanda_pulita($q);
    if (mb_strlen($t) < 3) return;
    try {
        wt_domande_installa();
        $imp = sha1(implode(' ', wt_parole($t)) ?: $t);
        db()->prepare('INSERT INTO ' . tbl('wt_domande') . ' (testo, impronta, volte, prima, ultima) VALUES (?, ?, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE volte = volte + 1, ultima = NOW()')->execute([$t, $imp]);
    } catch (Throwable $e) {
        error_log('risposte dal sito: ' . $e->getMessage());
    }
}

/** Le domande senza risposta più frequenti, per l'amministratore: [[testo, volte, ultima]]. */
function wt_domande_senza_risposta(int $max = 10): array {
    try {
        wt_domande_installa();
        return db()->query('SELECT testo, volte, ultima FROM ' . tbl('wt_domande') . ' ORDER BY volte DESC, ultima DESC LIMIT ' . max(1, min(50, $max)))->fetchAll(PDO::FETCH_NUM);
    } catch (Throwable $e) {
        return [];
    }
}

// ------------------------------------------------------------
// Contesto: il contenuto che il sito sta mostrando
// ------------------------------------------------------------

/** La riga del contenuto corrente (articolo o pagina) e il suo tipo: ['tipo' => 'articoli'|'pagine'|..., 'riga' => [...]]. */
function wt_contesto(): array {
    if (!empty($GLOBALS['sito_contenuto_riga']) && is_array($GLOBALS['sito_contenuto_riga'])) {
        $r = $GLOBALS['sito_contenuto_riga'];
        return ['tipo' => (string)($r['_tipo'] ?? ''), 'riga' => $r];
    }
    $p = (string)($GLOBALS['sito_percorso'] ?? '');
    if ($p !== '' && function_exists('sito_mappa')) {
        try {
            $v = sito_mappa()[$p] ?? null;
            if ($v && isset($v['c'])) return ['tipo' => $v['c']['fonte'] === 'articles' ? 'articoli' : ($v['c']['fonte'] === 'pages' ? 'pagine' : 'altro'), 'riga' => $v['c']['riga']];
        } catch (Throwable $e) {}
    }
    return ['tipo' => '', 'riga' => []];
}

/** Un nodo JSON-LD da unire al grafo della pagina (sito_jsonld_unisci): script con il segno data-pl-grafo. */
function wt_jsonld(array $nodo): string {
    return '<script type="application/ld+json" data-pl-grafo>' . json_encode(['@context' => 'https://schema.org'] + $nodo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

/** Un indirizzo del sito in forma intera (per il JSON-LD): /uploads/x.jpg diventa https://sito.it/uploads/x.jpg. */
function wt_assoluto(string $u): string {
    if ($u === '' || preg_match('~^https?://~', $u)) return $u;
    if (function_exists('sito_immagine') && str_contains($u, '/uploads/')) { $i = sito_immagine($u); if (!empty($i['url'])) return (string)$i['url']; }
    $base = defined('SITO_URL') ? rtrim((string)SITO_URL, '/') : '';
    $c = function_exists('cms_sito_base') ? cms_sito_base() : '';
    if ($c !== '' && str_starts_with($u, $c . '/')) $u = substr($u, strlen($c));
    return $base . $u;
}
