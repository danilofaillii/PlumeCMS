<?php
/**
 * 2.63.0: i caratteri di Google serviti dal sito (Impostazioni > Velocità, "Scarica i caratteri e servili dal sito").
 * Manuale tecnico, capitolo 64.
 *
 * Lo Stile del sito può scegliere caratteri dall'elenco di Google Fonts: di partenza il sito li chiede a fonts.googleapis.com
 * (un server esterno in più prima di mostrare il testo e, in Europa, un indirizzo IP del visitatore che va a Google).
 * caratteri_scarica() prende lo stesso foglio che il sito chiederebbe (design_google_link()), ne legge le regole @font-face
 * (solo latin e latin-ext: l'italiano), scarica i file woff2 in uploads/caratteri/<8 esadecimali>/ e salva nell'impostazione
 * caratteri_locali le facce: famiglia, stile, peso, intervallo unicode, file. design_head() scrive allora le @font-face in linea
 * (ricostruite da qui, mai il testo arrivato da fuori) e niente più Google. Se lo Stile cambia caratteri, il foglio di Google
 * cambia: le facce scaricate non valgono più e il sito torna a Google finché non si scaricano di nuovo (il pannello lo dice).
 *
 * Solo per le prove: CMS_CARATTERI_URL nel config (un server finto, prove/caratteri-finto.php) al posto dei due host di Google.
 */

const CARATTERI_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const CARATTERI_MAX_FILE = 80;
const CARATTERI_MAX_BYTE = 1048576;      // un file woff2 al massimo
const CARATTERI_SOTTOINSIEMI = ['latin', 'latin-ext'];

/** Le facce salvate, se valgono ancora per il foglio di Google che lo Stile chiede oggi. Null altrimenti. */
function caratteri_locali_validi(string $link): ?array {
    if ($link === '' || !function_exists('get_setting')) return null;
    $c = json_decode((string)get_setting('caratteri_locali', ''), true);
    if (!is_array($c) || ($c['link'] ?? '') !== $link || empty($c['facce']) || !preg_match('/^[a-f0-9]{8}$/', (string)($c['dir'] ?? ''))) return null;
    return $c;
}

/** Lo stato per il pannello: niente, scaricati e validi, oppure scaricati per caratteri che lo Stile non usa più. */
function caratteri_stato(): array {
    require_once __DIR__ . '/design.php';
    $link = design_google_link();
    $c = json_decode((string)get_setting('caratteri_locali', ''), true);
    $c = is_array($c) ? $c : null;
    return [
        'link' => $link,
        'famiglie' => array_map(fn($f) => str_replace('+', ' ', explode(':', $f)[0]), design_google_fonts()),
        'salvati' => $c,
        'validi' => $link !== '' && caratteri_locali_validi($link) !== null,
    ];
}

/** Le @font-face da mettere nella testa, ricostruite dai dati salvati. '' se niente. */
function caratteri_css(array $c): string {
    $base = cms_uploads_url() . '/caratteri/' . $c['dir'] . '/';
    $out = '';
    foreach ((array)$c['facce'] as $f) {
        if (!is_array($f) || !preg_match('/^f\d{1,3}\.woff2$/', (string)($f['file'] ?? ''))) continue;
        $out .= '@font-face{font-family:"' . $f['famiglia'] . '";font-style:' . $f['stile'] . ';font-weight:' . $f['peso'] . ';font-display:swap;src:url(' . $base . $f['file'] . ') format("woff2")'
            . ($f['range'] !== '' ? ';unicode-range:' . $f['range'] : '') . '}';
    }
    return $out;
}

/** Una chiamata verso Google (o il server finto delle prove). ['codice', 'corpo', 'errore']. */
function caratteri_http(string $url): array {
    if (function_exists('cms_demo') && cms_demo()) return ['codice' => 0, 'corpo' => '', 'errore' => 'Nella demo le chiamate verso servizi esterni sono spente: nel tuo sito funziona.']; // 3.16.0
    if (defined('CMS_CARATTERI_URL') && is_string(CMS_CARATTERI_URL) && CMS_CARATTERI_URL !== '') {
        $finto = rtrim(CMS_CARATTERI_URL, '/');
        $url = str_replace(['https://fonts.googleapis.com', 'https://fonts.gstatic.com'], [$finto . '/css', $finto . '/file'], $url);
        if (!str_starts_with($url, $finto . '/')) return ['codice' => 0, 'corpo' => '', 'errore' => 'Indirizzo fuori dal server delle prove.'];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => CARATTERI_UA, CURLOPT_MAXFILESIZE => 2000000]);
        $r = curl_exec($ch);
        $out = ['codice' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'corpo' => $r === false ? '' : (string)$r, 'errore' => $r === false ? curl_error($ch) : ''];
        curl_close($ch);
        return $out;
    }
    require_once __DIR__ . '/seo.php';
    return seo_http($url, 'GET', null, ['Accept: text/css,*/*;q=0.1'], 15, CARATTERI_UA, ['fonts.googleapis.com', 'fonts.gstatic.com']);
}

/**
 * Le facce di un foglio di Google: [['famiglia', 'stile', 'peso', 'range', 'url']]. Solo i sottoinsiemi dell'italiano quando il
 * foglio li nomina nei commenti; ogni valore controllato (niente di quello che arriva finisce nella pagina com'è).
 */
function caratteri_leggi_foglio(string $css): array {
    $out = [];
    $parti = preg_split('~/\*\s*([a-z0-9-]+)\s*\*/~i', $css, -1, PREG_SPLIT_DELIM_CAPTURE);
    $conCommenti = count($parti) > 1;
    $blocchi = [];
    if ($conCommenti) { for ($i = 1; $i + 1 < count($parti); $i += 2) $blocchi[] = [strtolower($parti[$i]), $parti[$i + 1]]; }
    else $blocchi[] = ['', $css];
    foreach ($blocchi as [$sotto, $testo]) {
        if ($conCommenti && !in_array($sotto, CARATTERI_SOTTOINSIEMI, true)) continue;
        if (!preg_match_all('~@font-face\s*\{([^}]*)\}~i', $testo, $m)) continue;
        foreach ($m[1] as $corpo) {
            $v = [];
            foreach (explode(';', $corpo) as $d) { $kv = explode(':', $d, 2); if (count($kv) === 2) $v[strtolower(trim($kv[0]))] = trim($kv[1]); }
            $fam = trim((string)($v['font-family'] ?? ''), " '\"");
            $stile = strtolower((string)($v['font-style'] ?? 'normal'));
            $peso = (string)($v['font-weight'] ?? '400');
            $range = (string)($v['unicode-range'] ?? '');
            if (!preg_match('~url\((https://fonts\.gstatic\.com/[A-Za-z0-9/._-]+\.woff2)\)~', (string)($v['src'] ?? ''), $u)) continue;
            if (!preg_match('/^[A-Za-z0-9 ]{1,60}$/', $fam) || !in_array($stile, ['normal', 'italic'], true) || !preg_match('/^\d{3}( \d{3})?$/', $peso)) continue;
            if ($range !== '' && !preg_match('/^[Uu+0-9A-Fa-f?, -]{1,2000}$/', $range)) continue;
            $out[] = ['famiglia' => $fam, 'stile' => $stile, 'peso' => $peso, 'range' => $range, 'url' => $u[1]];
        }
    }
    return array_slice($out, 0, CARATTERI_MAX_FILE);
}

/**
 * Scarica i caratteri che lo Stile usa oggi e li mette sul sito. Ritorna ['ok', 'messaggio', 'facce', 'byte'].
 * Solo dal pannello (amministratore, con il gettone): la pagina admin/velocita.php.
 */
function caratteri_scarica(): array {
    require_once __DIR__ . '/design.php';
    $link = design_google_link();
    if ($link === '') return ['ok' => false, 'messaggio' => 'Lo Stile del sito non usa caratteri di Google: il sito usa già solo i suoi caratteri, non c\'è niente da scaricare.', 'facce' => 0, 'byte' => 0];
    $r = caratteri_http($link);
    if ($r['codice'] !== 200 || $r['corpo'] === '') return ['ok' => false, 'messaggio' => 'Google non ha dato il foglio dei caratteri' . ($r['errore'] !== '' ? ': ' . $r['errore'] : ' (risposta ' . $r['codice'] . ')') . '. Il sito continua a prenderli da Google; riprova più tardi.', 'facce' => 0, 'byte' => 0];
    $facce = caratteri_leggi_foglio($r['corpo']);
    if (!$facce) return ['ok' => false, 'messaggio' => 'Nel foglio di Google non ho trovato caratteri da scaricare. Il sito continua a prenderli da Google.', 'facce' => 0, 'byte' => 0];
    $dir = bin2hex(random_bytes(4));
    $cartella = cms_uploads_dir() . '/caratteri/' . $dir;
    if (!@mkdir($cartella, 0755, true) && !is_dir($cartella)) return ['ok' => false, 'messaggio' => 'Non riesco a creare la cartella ' . basename(cms_uploads_dir()) . '/caratteri/: controlla i permessi della cartella delle immagini.', 'facce' => 0, 'byte' => 0];
    $salvate = []; $byte = 0; $gia = [];
    foreach ($facce as $i => $f) {
        $nome = $gia[$f['url']] ?? ('f' . $i . '.woff2');
        if (!isset($gia[$f['url']])) {
            $x = caratteri_http($f['url']);
            $b = $x['corpo'];
            // Solo un vero woff2 (le prime quattro lettere del formato) e non troppo grande.
            if ($x['codice'] !== 200 || strlen($b) < 8 || strlen($b) > CARATTERI_MAX_BYTE || substr($b, 0, 4) !== 'wOF2') {
                cms_cancella_cartella($cartella);
                return ['ok' => false, 'messaggio' => 'Un file dei caratteri non è arrivato bene (' . ($x['errore'] !== '' ? $x['errore'] : 'risposta ' . $x['codice']) . '): niente è cambiato, il sito continua a prenderli da Google.', 'facce' => 0, 'byte' => 0];
            }
            if (@file_put_contents($cartella . '/' . $nome, $b) === false) { cms_cancella_cartella($cartella); return ['ok' => false, 'messaggio' => 'Non riesco a scrivere i file dei caratteri: controlla lo spazio e i permessi.', 'facce' => 0, 'byte' => 0]; }
            @chmod($cartella . '/' . $nome, 0644);
            $gia[$f['url']] = $nome; $byte += strlen($b);
        }
        $salvate[] = ['famiglia' => $f['famiglia'], 'stile' => $f['stile'], 'peso' => $f['peso'], 'range' => $f['range'], 'file' => $nome];
    }
    $prima = json_decode((string)get_setting('caratteri_locali', ''), true);
    save_setting('caratteri_locali', json_encode(['link' => $link, 'dir' => $dir, 'facce' => $salvate, 'byte' => $byte, 'quando' => time()], JSON_UNESCAPED_SLASHES));
    // La cartella di prima non serve più.
    if (is_array($prima) && preg_match('/^[a-f0-9]{8}$/', (string)($prima['dir'] ?? '')) && $prima['dir'] !== $dir) cms_cancella_cartella(cms_uploads_dir() . '/caratteri/' . $prima['dir']);
    if (function_exists('pp_svuota')) pp_svuota('caratteri scaricati');
    return ['ok' => true, 'messaggio' => 'Fatto: ' . count($gia) . ' file dei caratteri (' . round($byte / 1024) . ' KB) ora stanno sul sito. Le pagine non chiedono più niente a Google.', 'facce' => count($salvate), 'byte' => $byte];
}

/** Torna a Google: toglie i file e l'impostazione. */
function caratteri_togli(): void {
    $c = json_decode((string)get_setting('caratteri_locali', ''), true);
    if (is_array($c) && preg_match('/^[a-f0-9]{8}$/', (string)($c['dir'] ?? ''))) cms_cancella_cartella(cms_uploads_dir() . '/caratteri/' . $c['dir']);
    save_setting('caratteri_locali', '');
    if (function_exists('pp_svuota')) pp_svuota('caratteri tolti');
}
