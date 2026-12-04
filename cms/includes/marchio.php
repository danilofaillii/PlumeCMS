<?php
/**
 * Il tuo marchio (2.70.0): il white label di plumeCMS. Un'agenzia dà il CMS ai suoi clienti con il suo nome, il suo logo, il suo
 * colore e la sua assistenza, al posto di quelli di plumeCMS. La pagina è Impostazioni > Il tuo marchio (admin/marchio.php, solo
 * amministratore): si vede e si compila anche senza lo sblocco, ma i valori si applicano solo quando la licenza ha il blocco
 * White label (licenze_ha('white_label'), motore delle licenze della 2.68.0, includes/licenze.php). Senza il motore, senza il
 * blocco o con la licenza scaduta oltre la tolleranza il pannello torna plumeCMS com'era, e i valori restano salvati.
 *
 * Dove si vede, con il blocco: nome del prodotto nella barra laterale (con la versione, utile all'assistenza), nel titolo delle
 * pagine del pannello e nella pagina di accesso; il logo al posto della scritta; il colore principale del pannello regolato da solo
 * per il contrasto nei quattro aspetti; via il banner "Visita il sito ufficiale plumeCMS" (resta "Nuova versione disponibile",
 * senza nomi); la frase in fondo al sito dell'agenzia o nessuna; in Informazioni l'assistenza dell'agenzia al posto di manuali,
 * licenza GPL e novità; nelle email del CMS all'amministratore (password, avvisi di sicurezza, aggiornamento automatico, rapporto
 * della settimana) il nome del prodotto come mittente, la risposta all'email di assistenza e il piede con i contatti dell'agenzia.
 *
 * I dati: impostazione `marchio` (JSON) e il logo in uploads/marchio/: niente sta nei file del CMS, quindi gli aggiornamenti non
 * lo toccano. Senza blocco ogni funzione qui ritorna i valori di plumeCMS e nessuna pagina cambia (prova-white-label-270.js).
 * Questo file ha controlli delle licenze: va nell'elenco dei file riscritti a ogni aggiornamento (LICENZE_FILE, 2.68.0).
 */

const MARCHIO_IMPOSTAZIONE = 'marchio';
const MARCHIO_LOGO_MAX = 1048576;    // 1 MB
const MARCHIO_LOGO_LATO_MAX = 4000;  // pixel per lato, prima di ridisegnarlo
const MARCHIO_LOGO_LARGO = 800;      // un logo più largo si rimpicciolisce (con GD)
const MARCHIO_CARTELLA = 'marchio';  // dentro uploads/: pubblica, perché il logo si vede anche nella pagina di accesso

// I fondi dei quattro aspetti del pannello (admin/assets/css/aspetti.css): su questi si misura il colore dell'agenzia.
// Se cambia un colore in aspetti.css, cambia anche qui (lo controlla prova-white-label-270.js, misurando nel browser).
const MARCHIO_ASPETTI = [
    'aria'    => ['scuro' => false, 'bg' => '#f6f7f9', 'surface' => '#ffffff', 'fondo2' => '#f9fafb', 'campo' => '#ffffff', 'riga' => '#f5f8ff', 'testata' => '#eef2f8',
                  'text' => '#111827', 'sidebar' => '#ffffff', 'sidebar_hover' => '#f1f5f9', 'su_scuro' => '#111827'],
    'bottega' => ['scuro' => false, 'bg' => '#f3ece0', 'surface' => '#fffdf9', 'fondo2' => '#faf6ef', 'campo' => '#fffdf9', 'riga' => '#fbf5ec', 'testata' => '#f4eadb',
                  'text' => '#2b2118', 'sidebar' => '#2b2118', 'sidebar_hover' => '#3d3024', 'su_scuro' => '#2b2118'],
    'cosmo'   => ['scuro' => true, 'bg' => '#070b18', 'surface' => '#0e1428', 'fondo2' => '#121a33', 'campo' => '#070c1c', 'riga' => '#141d38', 'testata' => '#19234a',
                  'text' => '#e6ebf5', 'sidebar' => '#050813', 'sidebar_hover' => '#121a33', 'su_scuro' => '#0d0820'],
    'lavagna' => ['scuro' => true, 'bg' => '#1b2521', 'surface' => '#222e2a', 'fondo2' => '#26332e', 'campo' => '#19221f', 'riga' => '#2a3833', 'testata' => '#2f3f39',
                  'text' => '#f1efe6', 'sidebar' => '#151d1a', 'sidebar_hover' => '#26332e', 'su_scuro' => '#1f2a26'],
];

// ------------------------------------------------------------ Lo sblocco

/**
 * C'è il blocco White label? Solo con il motore delle licenze (2.68.0) e il blocco attivo o in tolleranza. Senza il motore: no,
 * mai sbloccato (la riserva "gratis" del contratto delle licenze). `white_label` non sta in `tutto`.
 */
function marchio_sbloccato(): bool {
    static $s = null;
    if ($s !== null) return $s;
    if (!function_exists('licenze_ha') && is_file(__DIR__ . '/licenze.php')) require_once __DIR__ . '/licenze.php';
    try {
        return $s = function_exists('licenze_ha') && licenze_ha('white_label') === true;
    } catch (Throwable $e) {
        error_log('marchio: controllo della licenza: ' . $e->getMessage());
        return $s = false;
    }
}

/** L'indirizzo della pagina Licenze del pannello (2.68.0), '' se in questa versione non c'è. */
function marchio_sblocca_url(): string {
    return is_file(cms_radice() . '/admin/licenze.php') ? 'licenze.php' : '';
}

// ------------------------------------------------------------ I valori

function marchio_vuoto(): array {
    return ['nome' => '', 'agenzia' => '', 'colore' => '', 'assistenza_url' => '', 'assistenza_email' => '', 'logo' => '',
        'firma_mostra' => true, 'firma_testo' => '', 'firma_url' => ''];
}

/** I valori salvati (anche senza sblocco), sempre con tutte le chiavi, ripuliti. */
function marchio_valori(bool $rileggi = false): array {
    static $v = null;
    if ($v !== null && !$rileggi) return $v;
    $j = function_exists('get_setting') ? json_decode((string)get_setting(MARCHIO_IMPOSTAZIONE, ''), true) : null;
    if (!is_array($j)) return $v = marchio_vuoto();
    [$p] = marchio_pulisci($j);
    $p['logo'] = is_string($j['logo'] ?? null) && preg_match('/^logo-[a-f0-9]{16}\.(png|jpg|webp|svg)$/', $j['logo']) ? $j['logo'] : '';
    return $v = $p;
}

/** Un testo di una riga: niente HTML, niente caratteri a 4 byte né di controllo, spazi compressi, al massimo $max caratteri. */
function marchio_testo($s, int $max): string {
    $s = is_scalar($s) ? (string)$s : '';
    if (!mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $s = strip_tags($s);
    $s = (string)preg_replace(['/[\x{10000}-\x{10FFFF}]/u', '/[\x00-\x1F\x7F\x{0085}\x{2028}\x{2029}]/u', '/\s+/u'], ['', ' ', ' '], $s);
    $s = str_replace(['<', '>'], '', $s);
    return mb_substr(trim($s), 0, $max);
}

/**
 * Ripulisce quello che arriva dal modulo. Ritorna [valori, errori per campo]. Un valore sbagliato non si salva: resta quello di
 * prima ($prima) e il campo ha il suo errore. Il logo non passa di qui (marchio_logo_salva).
 */
function marchio_pulisci(array $p, array $prima = []): array {
    $prima += marchio_vuoto();
    $e = [];
    $v = ['nome' => marchio_testo($p['nome'] ?? '', 40), 'agenzia' => marchio_testo($p['agenzia'] ?? '', 80), 'logo' => (string)$prima['logo']];
    $col = strtolower(trim(is_scalar($p['colore'] ?? null) ? (string)$p['colore'] : ''));
    if (preg_match('/^#[0-9a-f]{3}$/', $col)) $col = '#' . $col[1] . $col[1] . $col[2] . $col[2] . $col[3] . $col[3];
    if ($col !== '' && !preg_match('/^#[0-9a-f]{6}$/', $col)) { $e['colore'] = 'Scegli il colore dalla tavolozza oppure scrivilo come #2563eb (cancelletto e sei cifre o lettere da a a f).'; $col = (string)$prima['colore']; }
    $v['colore'] = $col;
    $url = function ($x) { $x = is_scalar($x) ? trim((string)$x) : ''; return mb_substr($x, 0, 200); };
    foreach (['assistenza_url' => 'il sito dell\'assistenza', 'firma_url' => 'l\'indirizzo della frase'] as $k => $cosa) {
        $u = $url($p[$k] ?? '');
        if ($u !== '' && !preg_match('~^https?://~i', $u) && preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/.*)?$~i', $u)) $u = 'https://' . $u;
        if ($u !== '' && (!preg_match('~^https?://[^\s"<>\'`]+$~i', $u) || !filter_var($u, FILTER_VALIDATE_URL))) { $e[$k] = 'Controlla ' . $cosa . ': scrivilo intero, per esempio https://www.agenzia.it'; $u = (string)$prima[$k]; }
        $v[$k] = $u;
    }
    $m = is_scalar($p['assistenza_email'] ?? null) ? mb_strtolower(trim((string)$p['assistenza_email'])) : '';
    if ($m !== '' && (preg_match('/[\x00-\x1F\x7F]/', $m) || mb_strlen($m) > 120 || !filter_var($m, FILTER_VALIDATE_EMAIL))) { $e['assistenza_email'] = 'Controlla l\'email dell\'assistenza: sembra incompleta (per esempio assistenza@agenzia.it).'; $m = (string)$prima['assistenza_email']; }
    $v['assistenza_email'] = $m;
    $v['firma_mostra'] = !empty($p['firma_mostra']);
    $v['firma_testo'] = marchio_testo($p['firma_testo'] ?? '', 120);
    return [$v, $e];
}

function marchio_salva(array $v): void {
    $v += marchio_vuoto();
    save_setting(MARCHIO_IMPOSTAZIONE, json_encode(array_intersect_key($v, marchio_vuoto()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    marchio_valori(true);
}

// ------------------------------------------------------------ Il marchio in uso

/** Il marchio si applica: blocco sbloccato e un nome del prodotto scritto. */
function marchio_attivo(): bool {
    return marchio_sbloccato() && marchio_valori()['nome'] !== '';
}

/** Il nome del prodotto: quello dell'agenzia con il marchio attivo, altrimenti plumeCMS. */
function marchio_nome(): string {
    return marchio_attivo() ? marchio_valori()['nome'] : CMS_NOME;
}

/** Il nome dell'agenzia (per assistenza e piede delle email); senza, il nome del prodotto. */
function marchio_agenzia(): string {
    $v = marchio_valori();
    return marchio_attivo() ? ($v['agenzia'] !== '' ? $v['agenzia'] : $v['nome']) : CMS_NOME;
}

// ------------------------------------------------------------ Il logo

function marchio_logo_dir(): string {
    $d = cms_uploads_dir() . '/' . MARCHIO_CARTELLA;
    if (!is_dir($d)) @mkdir($d, 0755, true);
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return $d;
}

/** Il file del logo salvato ('' se non c'è). */
function marchio_logo_file(?array $v = null): string {
    $l = (string)(($v ?? marchio_valori())['logo'] ?? '');
    if (!preg_match('/^logo-[a-f0-9]{16}\.(png|jpg|webp|svg)$/', $l)) return '';
    $f = cms_uploads_dir() . '/' . MARCHIO_CARTELLA . '/' . $l;
    return is_file($f) ? $f : '';
}

/** L'indirizzo del logo salvato (anche senza sblocco: serve all'anteprima), '' se non c'è. */
function marchio_logo_url_salvato(): string {
    $v = marchio_valori();
    return marchio_logo_file($v) !== '' ? cms_uploads_url() . '/' . MARCHIO_CARTELLA . '/' . $v['logo'] : '';
}

/** L'indirizzo del logo in uso: solo con il marchio attivo. */
function marchio_logo_url(): string {
    return marchio_attivo() ? marchio_logo_url_salvato() : '';
}

/**
 * Salva il logo caricato ($f = $_FILES[...]) e ritorna il nome del file. PNG, JPG e WebP: tipo vero letto dal contenuto, niente
 * codice dentro, ridisegnato con GD (via metadati e tutto quello che sta dopo i pixel; PNG per PNG e WebP, così la trasparenza resta).
 * SVG: ripulito da sicurezza_svg_pulito() (via script, eventi, riferimenti esterni, entità); se non resta un SVG valido, no.
 */
function marchio_logo_salva(array $f): string {
    if (!is_int($f['error'] ?? null) || !is_string($f['tmp_name'] ?? null)) throw new RuntimeException('Il logo non è arrivato: scegli un file solo e riprova.');
    $err = (int)$f['error'];
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Il logo pesa troppo: al massimo 1 MB.');
    if ($err !== UPLOAD_ERR_OK) throw new RuntimeException('Il logo non è arrivato: scegli di nuovo il file e riprova.');
    $tmp = (string)$f['tmp_name'];
    if ($tmp === '' || (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && is_file($tmp)))) throw new RuntimeException('Il logo non è arrivato: scegli di nuovo il file e riprova.');
    $peso = (int)@filesize($tmp);
    if ($peso <= 0) throw new RuntimeException('Il file del logo è vuoto.');
    if ($peso > MARCHIO_LOGO_MAX) throw new RuntimeException('Il logo pesa troppo: al massimo 1 MB.');
    $dati = (string)file_get_contents($tmp);
    $info = @getimagesizefromstring($dati);
    $tipi = [IMAGETYPE_PNG => ['png', 'image/png'], IMAGETYPE_JPEG => ['jpg', 'image/jpeg'], IMAGETYPE_WEBP => ['webp', 'image/webp']];
    if (!is_array($info) || !isset($tipi[$info[2]])) {
        // Forse è un SVG: si ripulisce. Un SVG è testo: deve cominciare (dopo l'eventuale intestazione XML) con <svg.
        if (preg_match('/^\s*(?:<\?xml[^>]*>\s*)?(?:<!--.*?-->\s*)*<svg[\s>]/is', $dati)) {
            require_once __DIR__ . '/sicurezza-html.php';
            $svg = sicurezza_svg_pulito($dati);
            if ($svg === null || stripos($svg, '<script') !== false) throw new RuntimeException('Il file SVG non si legge o contiene parti non ammesse: esportalo di nuovo da un programma di grafica (SVG semplice, senza script).');
            if (preg_match('/<\?php|<\?=/i', $svg)) throw new RuntimeException('Il file contiene del codice e non solo un\'immagine: non lo salviamo.');
            return marchio_logo_scrivi($svg, 'svg');
        }
        throw new RuntimeException('Il logo deve essere un\'immagine PNG, JPG, WebP o SVG.');
    }
    [$est, $mime] = $tipi[$info[2]];
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $vero = $fi ? (string)finfo_buffer($fi, $dati) : '';
        if ($vero !== '' && $vero !== $mime) throw new RuntimeException('Il file non è davvero un\'immagine ' . strtoupper($est) . ': salvalo di nuovo da un programma di grafica.');
    }
    if (preg_match('/<\?(php|=)|<script\b|<svg\b|<html\b/i', $dati)) throw new RuntimeException('Il file contiene del codice e non solo un\'immagine: non lo salviamo. Esporta di nuovo il logo da un programma di grafica.');
    [$w, $hh] = [(int)$info[0], (int)$info[1]];
    if ($w < 1 || $hh < 1 || $w > MARCHIO_LOGO_LATO_MAX || $hh > MARCHIO_LOGO_LATO_MAX) throw new RuntimeException('Il logo è troppo grande: al massimo ' . MARCHIO_LOGO_LATO_MAX . ' pixel per lato.');
    if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) throw new RuntimeException('Sul server manca l\'estensione GD di PHP, che serve a ridisegnare il logo: carica il logo in SVG, oppure chiedi all\'hosting di accendere GD.');
    $img = @imagecreatefromstring($dati);
    if (!$img) throw new RuntimeException('Il logo non si legge come immagine: salvalo di nuovo da un programma di grafica.');
    if ($w > MARCHIO_LOGO_LARGO) {
        $nw = MARCHIO_LOGO_LARGO; $nh = max(1, (int)round($hh * $nw / $w));
        $nuova = imagecreatetruecolor($nw, $nh);
        imagealphablending($nuova, false); imagesavealpha($nuova, true);
        imagefill($nuova, 0, 0, imagecolorallocatealpha($nuova, 0, 0, 0, 127));
        imagecopyresampled($nuova, $img, 0, 0, 0, 0, $nw, $nh, $w, $hh);
        imagedestroy($img);
        $img = $nuova;
    } else { imagealphablending($img, false); imagesavealpha($img, true); }
    ob_start();
    if ($est === 'jpg') imagejpeg($img, null, 88); else { imagepng($img, null, 9); $est = 'png'; }
    $dati = (string)ob_get_clean();
    imagedestroy($img);
    if ($dati === '') throw new RuntimeException('Il logo non si è potuto salvare: riprova con un altro file.');
    return marchio_logo_scrivi($dati, $est);
}

/** Scrive il logo con un nome a caso (temporaneo e rinomina), toglie quello di prima e lo segna nelle impostazioni. */
function marchio_logo_scrivi(string $dati, string $est): string {
    $nome = 'logo-' . bin2hex(random_bytes(8)) . '.' . $est;
    $dir = marchio_logo_dir();
    $tmp = $dir . '/.' . $nome . '.tmp';
    if (@file_put_contents($tmp, $dati) === false || !@rename($tmp, $dir . '/' . $nome)) { @unlink($tmp); throw new RuntimeException('Il logo non si è potuto salvare sul server (cartella uploads non scrivibile?).'); }
    @chmod($dir . '/' . $nome, 0644);
    $v = marchio_valori(true);
    if (($vecchio = marchio_logo_file($v)) !== '') @unlink($vecchio);
    $v['logo'] = $nome;
    marchio_salva($v);
    return $nome;
}

function marchio_logo_togli(): void {
    $v = marchio_valori(true);
    if (($f = marchio_logo_file($v)) !== '') @unlink($f);
    $v['logo'] = '';
    marchio_salva($v);
}

// ------------------------------------------------------------ Il colore, misurato nei quattro aspetti

function marchio_rgb(string $c): array {
    $c = ltrim(strtolower($c), '#');
    return [hexdec(substr($c, 0, 2)), hexdec(substr($c, 2, 2)), hexdec(substr($c, 4, 2))];
}

function marchio_esa(array $c): string {
    return sprintf('#%02x%02x%02x', (int)round(max(0, min(255, $c[0]))), (int)round(max(0, min(255, $c[1]))), (int)round(max(0, min(255, $c[2]))));
}

function marchio_mix(array $a, array $b, float $p): array {
    return [round($a[0] + ($b[0] - $a[0]) * $p), round($a[1] + ($b[1] - $a[1]) * $p), round($a[2] + ($b[2] - $a[2]) * $p)];
}

/** La luminanza relativa (WCAG 2.2). */
function marchio_luce(array $c): float {
    $l = [];
    foreach ($c as $x) { $x = round(max(0, min(255, $x))) / 255; $l[] = $x <= 0.04045 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4; }
    return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

function marchio_contrasto(array $a, array $b): float {
    $x = marchio_luce($a); $y = marchio_luce($b);
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

function marchio_minimo(array $c, array $fondi): float {
    $m = 99.0;
    foreach ($fondi as $f) $m = min($m, marchio_contrasto($c, $f));
    return $m;
}

/** $c spostato verso $verso (nero o bianco) a passi del 4% finché $va dice di sì. Ritorna [colore, quanto spostato] o null. */
function marchio_verso(array $c, array $verso, callable $va): ?array {
    for ($p = 0.0; $p <= 1.0001; $p += 0.04) {
        $x = marchio_mix($c, $verso, min(1.0, $p));
        if ($va($x)) return [$x, $p];
    }
    return null;
}

/** Il testo $c portato almeno a 4,5:1 su tutti i fondi: verso il nero sui fondi chiari, verso il bianco sugli scuri. */
function marchio_per_testo(array $c, array $fondi, bool $scuro): array {
    $va = fn($x) => marchio_minimo($x, $fondi) >= 4.5;
    $r = marchio_verso($c, $scuro ? [255, 255, 255] : [0, 0, 0], $va) ?? marchio_verso($c, $scuro ? [0, 0, 0] : [255, 255, 255], $va);
    return $r ? $r[0] : ($scuro ? [255, 255, 255] : [0, 0, 0]);
}

/**
 * Un colore pieno (pulsante, voce attiva) con il testo sopra: il testo è bianco o scuro, quello che chiede meno spostamento del
 * colore; il colore si sposta finché il testo sta almeno a 4,5:1 e il colore, come segno grafico (contorno del fuoco), almeno a 3:1
 * sui fondi intorno. Ritorna [colore, testo sopra].
 */
function marchio_pieno(array $c, array $fondi, array $suScuro): array {
    $meglio = null;
    foreach ([[255, 255, 255], $suScuro] as $su) {
        $verso = $su[0] > 128 ? [0, 0, 0] : [255, 255, 255];
        $r = marchio_verso($c, $verso, fn($x) => marchio_contrasto($x, $su) >= 4.5 && marchio_minimo($x, $fondi) >= 3.0);
        if ($r && ($meglio === null || $r[1] < $meglio[2])) $meglio = [$r[0], $su, $r[1]];
    }
    if ($meglio) return [$meglio[0], $meglio[1]];
    // Nessuno dei due ci arriva (fondi a metà strada): il testo che si legge meglio e il colore più lontano dai fondi.
    $nero = $suScuro; $bianco = [255, 255, 255];
    return marchio_contrasto($c, $bianco) >= marchio_contrasto($c, $nero) ? [$c, $bianco] : [$c, $nero];
}

/**
 * Le variabili del pannello per un aspetto, dal colore dell'agenzia: --coral (pieno) e --su-accento (testo sopra), --coral-hover,
 * --coral-light (fondo tenue), --accento-testo e --link (il colore usato come testo, 4,5:1 anche sul fondo tenue), --fuoco (alone),
 * --sidebar-attivo con --sidebar-su-attivo e --logo-accento (misurati sulla barra laterale, che in Bottega è scura).
 */
function marchio_colori(string $esa, string $aspetto): array {
    $a = MARCHIO_ASPETTI[$aspetto] ?? MARCHIO_ASPETTI['aria'];
    $c = marchio_rgb($esa);
    $rgb = fn($k) => marchio_rgb($a[$k]);
    $fondi = [$rgb('bg'), $rgb('surface'), $rgb('fondo2'), $rgb('campo'), $rgb('riga'), $rgb('testata')];
    $sb = [$rgb('sidebar'), $rgb('sidebar_hover')];
    [$pieno, $su] = marchio_pieno($c, [$rgb('bg'), $rgb('surface'), $rgb('campo')], $rgb('su_scuro'));
    $verso = $su[0] > 128 ? [0, 0, 0] : [255, 255, 255];
    $hover = marchio_mix($pieno, $verso, 0.14);
    // Il fondo tenue: un poco di colore nella superficie, meno se il testo dell'aspetto non ci sta più a 4,5:1.
    $tenue = $rgb('surface');
    foreach ([0.14, 0.10, 0.07, 0.04] as $q) {
        $t = marchio_mix($rgb('surface'), $c, $a['scuro'] ? $q * 1.6 : $q);
        if (marchio_contrasto($t, $rgb('text')) >= 4.5) { $tenue = $t; break; }
    }
    $testo = marchio_per_testo($c, array_merge($fondi, [$tenue]), $a['scuro']);
    $sbScura = marchio_luce($sb[0]) < 0.18;
    [$sbPieno, $sbSu] = marchio_pieno($c, $sb, $rgb('su_scuro'));
    $sbAccento = marchio_per_testo($c, $sb, $sbScura);
    return ['--coral' => marchio_esa($pieno), '--coral-hover' => marchio_esa($hover), '--coral-light' => marchio_esa($tenue), '--su-accento' => marchio_esa($su),
        '--accento-testo' => marchio_esa($testo), '--link' => marchio_esa($testo), '--fuoco' => 'rgba(' . implode(',', array_map('intval', $pieno)) . ',.28)',
        '--sidebar-attivo' => marchio_esa($sbPieno), '--sidebar-su-attivo' => marchio_esa($sbSu), '--logo-accento' => marchio_esa($sbAccento)];
}

/** Il CSS con le variabili dei quattro aspetti per un colore; $prefisso davanti a ogni selettore (l'anteprima). */
function marchio_colori_css(string $esa, string $prefisso = ''): string {
    $out = '';
    foreach (array_keys(MARCHIO_ASPETTI) as $nome) {
        $sel = $prefisso !== '' ? $prefisso . '[data-pannello="' . $nome . '"]' : ($nome === 'aria' ? ':root,[data-pannello="aria"]' : '[data-pannello="' . $nome . '"]');
        $vars = '';
        foreach (marchio_colori($esa, $nome) as $k => $x) $vars .= $k . ':' . $x . ';';
        $out .= $sel . '{' . $vars . '}';
    }
    return $out;
}

/**
 * Lo stile del marchio per le pagine del pannello e di accesso: i colori (solo se c'è un colore) e il logo. '' senza marchio
 * attivo: le pagine restano identiche a prima.
 */
function marchio_stile(): string {
    if (!marchio_attivo()) return '';
    $v = marchio_valori();
    $css = $v['colore'] !== '' ? marchio_colori_css($v['colore']) : '';
    $css .= '.admin-logo .mc-logo{display:block;max-width:100%;max-height:40px;width:auto;height:auto;margin:0 0 .35rem}'
        . '.admin-logo .mc-nome{display:block;font-weight:700;color:var(--logo);overflow-wrap:anywhere}'
        . '#marchio-accesso{display:flex;flex-direction:column;align-items:center;gap:.4rem;text-align:center}'
        . '#marchio-accesso img{display:block;max-height:56px;max-width:260px;width:auto;height:auto}'
        . '.db-ufficiale[hidden]{display:none}';
    return '<style id="marchio-stile">' . $css . '</style>';
}

/** Il contenuto della testa della barra laterale: logo (o nome) e versione. Null senza marchio attivo. */
function marchio_barra_html(): ?string {
    if (!marchio_attivo()) return null;
    $nome = marchio_nome();
    $logo = marchio_logo_url();
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    // 2.71.1: il nome del prodotto si vede sempre, anche sotto il logo (prima con il logo spariva); il logo ha alt vuoto perché il nome è scritto accanto
    $testa = ($logo !== '' ? '<img class="mc-logo" src="' . $h($logo) . '" alt="">' : '') . '<span class="mc-nome" id="admin-marchio-nome">' . $h($nome) . '</span>';
    return $testa . '<span class="admin-versione" id="admin-versione" title="La versione di ' . $h($nome) . ' installata">v. ' . $h(cms_versione()) . '</span>';
}

// ------------------------------------------------------------ Assistenza, firma del sito, email

/** I contatti dell'assistenza dell'agenzia: ['nome', 'url', 'email'], solo con il marchio attivo (altrimenti null). */
function marchio_assistenza(): ?array {
    if (!marchio_attivo()) return null;
    $v = marchio_valori();
    return ['nome' => marchio_agenzia(), 'url' => $v['assistenza_url'], 'email' => $v['assistenza_email']];
}

/**
 * La frase in fondo al sito con il marchio attivo: ['mostra', 'testo', 'url'] dell'agenzia (spenta o senza testo: nessuna frase).
 * Null senza marchio: vale la frase di Impostazioni > Sito (includes/firma.php).
 */
function marchio_firma(): ?array {
    if (!marchio_attivo()) return null;
    $v = marchio_valori();
    return ['mostra' => (bool)$v['firma_mostra'], 'testo' => $v['firma_testo'], 'url' => $v['firma_url']];
}

/** Il piede (testo semplice) delle email del CMS all'amministratore: '' senza marchio o senza contatti. */
function marchio_email_piede(): string {
    $a = marchio_assistenza();
    if (!$a) return '';
    $righe = array_filter([$a['email'], $a['url']]);
    return "\n\n-- \n" . marchio_nome() . ($a['nome'] !== marchio_nome() ? ', di ' . $a['nome'] : '') . ($righe ? "\nAssistenza: " . implode(' - ', $righe) : '') . "\n";
}

/**
 * Le intestazioni delle email del CMS all'amministratore con il marchio attivo: From con il nome del prodotto (l'indirizzo resta
 * quello del sito, l'unico che il server può spedire senza finire nello spam) e Reply-To all'email dell'assistenza. $intestazioni
 * sono quelle che l'email aveva già.
 */
function marchio_email_intestazioni(string $intestazioni = ''): string {
    if (!marchio_attivo() || !function_exists('posta_mittente')) return $intestazioni;
    [$ind] = posta_mittente();
    $righe = $intestazioni !== '' ? [rtrim($intestazioni, "\r\n")] : [];
    if ($ind !== '' && !preg_match('/^From:/im', $intestazioni)) $righe[] = 'From: ' . posta_nome_indirizzo(marchio_nome(), $ind);
    $m = marchio_valori()['assistenza_email'];
    if ($m !== '' && !preg_match('/^Reply-To:/im', $intestazioni)) $righe[] = 'Reply-To: ' . posta_nome_indirizzo(marchio_agenzia(), $m);
    return implode("\r\n", $righe);
}
