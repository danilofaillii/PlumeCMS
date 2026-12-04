<?php
/**
 * 2.63.0: Fogli leggeri, il CSS che la pagina usa davvero (Impostazioni > Velocità). Manuale tecnico, capitolo 64.
 *
 * Lavora sull'HTML finito della pagina (sito_html, dopo le foto), quindi vale anche per i temi, i modelli e i popup:
 *  1. Aperture: dei quattro fogli delle disposizioni (hero-a, b, c, d) resta solo quello delle disposizioni che la pagina usa
 *     (classe ed-hero-<id> nell'HTML). Ogni regola di un foglio sta dentro una disposizione del suo gruppo (prova-seo-263.js lo
 *     controlla foglio per foglio), quindi un foglio tolto non toccava niente della pagina.
 *  2. widget.css (63 KB): al posto del <link>, nello stesso punto (stesso ordine dei fogli), un <style> con le sole regole che
 *     possono valere nella pagina. Una regola si toglie solo se ogni suo selettore chiede una classe ew-* che nell'HTML non c'è
 *     e che nessuno script aggiunge (le classi scritte da widget.js e dagli altri script del sito si leggono dai file, non da un
 *     elenco a mano). Restano sempre: le regole senza classi ew-, quelle con :not( :is( :where( :has(, i @keyframes, @font-face
 *     e le altre regole @ che non sono @media o @supports. Il risultato si ricorda su file per ogni insieme di classi.
 *  3. I caratteri di Google scaricati sul sito (includes/caratteri.php) li scrive design_head() in linea: niente server esterni.
 *
 * Con l'interruttore spento (impostazione fogli_leggeri = '0') la pagina esce identica al byte a prima. Senza impostazione: acceso.
 * Ogni passo, se qualcosa non torna (file che manca, CSS che non si legge), lascia la pagina com'era.
 */

/** Le disposizioni dell'Apertura per foglio: un foglio serve solo se la pagina ne usa una. */
const SITO_CSS_APERTURE = [
    'hero-a.css' => ['centrata', 'copertina', 'divisa', 'rivista', 'scheda'],
    'hero-b.css' => ['minimale', 'mosaico', 'inclinata', 'banner', 'diagonale'],
    'hero-c.css' => ['prospettiva', 'dispositivi', 'pila', 'orbita', 'terminale', 'nastro', 'traforata', 'faro'],
    'hero-d.css' => ['orizzonte', 'video', 'note', 'lente', 'costellazione', 'primadopo', 'trittico'],
];
/** I fogli che si filtrano regola per regola e vanno in linea. */
const SITO_CSS_FILTRATI = ['widget.css'];

/** L'interruttore (Impostazioni > Velocità). Senza impostazione: acceso. */
function sito_css_acceso(): bool {
    static $a = null;
    if ($a !== null) return $a;
    $v = function_exists('get_setting') ? get_setting('fogli_leggeri', null) : null;
    return $a = ($v === null || $v === '' || $v === '1');
}

/** La pagina con i soli fogli che servono. Spento, o se qualcosa va storto: la pagina com'era. */
function sito_css_dieta(string $html): string {
    if (!sito_css_acceso() || !str_contains($html, '/sito/assets/')) return $html;
    try {
        $html = sito_css_aperture($html);
        foreach (SITO_CSS_FILTRATI as $f) $html = sito_css_in_linea($html, $f);
        return $html;
    } catch (Throwable $e) {
        error_log('fogli leggeri: ' . $e->getMessage());
        return $html;
    }
}

/** L'espressione del <link> di un foglio di sito/assets/ (con la cartella del sito e il ?v= della data). */
function sito_css_link_re(string $file): string {
    return '~<link rel="stylesheet" href="[^"<>]*/sito/assets/' . preg_quote($file, '~') . '(?:\?v=\d+)?">\n?~';
}

/** Toglie i fogli delle disposizioni dell'Apertura che la pagina non usa. */
function sito_css_aperture(string $html): string {
    if (!str_contains($html, '/sito/assets/hero-')) return $html;
    foreach (SITO_CSS_APERTURE as $file => $ids) {
        $re = sito_css_link_re($file);
        if (!preg_match($re, $html)) continue;
        if (preg_match('~\bed-hero-(?:' . implode('|', $ids) . ')(?![a-z0-9_-])~', $html)) continue;
        $html = (string)preg_replace($re, '', $html);
    }
    return $html;
}

/** Il <link> di un foglio diventa un <style> con le sole regole che possono valere (il primo; gli altri uguali si tolgono). */
function sito_css_in_linea(string $html, string $file): string {
    $re = sito_css_link_re($file);
    if (!preg_match($re, $html, $m, PREG_OFFSET_CAPTURE)) return $html;
    $percorso = dirname(__DIR__) . '/sito/assets/' . $file;
    $css = sito_css_filtra_file($percorso, $html);
    // Un url() relativo cambierebbe significato dentro la pagina: allora il foglio resta un <link>.
    if ($css === null || preg_match('~url\(\s*[\'"]?(?!data:|https?:|/)~i', $css)) return $html;
    $style = '<style data-pl-foglio="' . h(pathinfo($file, PATHINFO_FILENAME)) . '">' . str_replace('</', '<\/', $css) . "</style>\n";
    $html = substr($html, 0, $m[0][1]) . $style . substr($html, $m[0][1] + strlen($m[0][0]));
    return (string)preg_replace($re, '', $html); // un secondo <link> allo stesso foglio non serve più
}

/**
 * Il CSS di un foglio con le sole regole possibili per questa pagina. Si ricorda su file (aggiornamenti/pagine-pronte/fogli/):
 * la chiave è il foglio, la sua data e l'insieme delle classi ew-* della pagina che il foglio usa. Null se il foglio non si legge.
 */
function sito_css_filtra_file(string $percorso, string $html): ?string {
    $css = @file_get_contents($percorso);
    if ($css === false || $css === '') return null;
    $tutte = sito_css_classi_del_foglio($percorso, $css);
    $presenti = array_values(array_filter($tutte, fn($c) => str_contains($html, $c)));
    $chiave = hash('sha256', basename($percorso) . '|' . (int)@filemtime($percorso) . '|' . implode(' ', $presenti));
    $dir = cms_radice() . '/aggiornamenti/pagine-pronte/fogli';
    $f = $dir . '/' . substr($chiave, 0, 32) . '.css';
    $c = @file_get_contents($f);
    if ($c !== false && $c !== '') return $c;
    $set = array_fill_keys($presenti, true);
    $out = sito_css_filtra($css, fn(string $classe) => isset($set[$classe]), sito_css_classi_dinamiche());
    if (is_dir($dir) || @mkdir($dir, 0755, true)) {
        if (!is_file(dirname($dir) . '/.htaccess') && function_exists('pp_dir_pronta')) pp_dir_pronta();
        $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $out, LOCK_EX) !== false) @rename($tmp, $f); else @unlink($tmp);
    }
    return $out;
}

/** Le classi ew-* che un foglio nomina nei selettori (per la chiave della memoria). */
function sito_css_classi_del_foglio(string $percorso, string $css): array {
    static $m = [];
    $k = $percorso . '|' . strlen($css);
    if (isset($m[$k])) return $m[$k];
    preg_match_all('~\.(ew-[A-Za-z0-9_-]+)~', sito_css_senza_commenti($css), $x);
    $c = array_values(array_unique($x[1]));
    sort($c);
    return $m[$k] = $c;
}

/**
 * Le classi ew-* che gli script del sito mettono da soli (classList.add, toggle, className, class="..." dentro le stringhe):
 * nell'HTML della pagina non ci sono, ma possono arrivare dopo. Lette dai file di sito/assets/*.js.
 */
function sito_css_classi_dinamiche(): array {
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (glob(dirname(__DIR__) . '/sito/assets/*.js') ?: [] as $f) {
        $js = (string)@file_get_contents($f);
        // classList.add('a', 'b'), toggle('a'), replace('a', 'b'), className = 'a b', setAttribute('class', 'a'), class="a b" nelle stringhe
        preg_match_all('~(?:classList\.(?:add|toggle|replace|remove)\s*\(([^)]*)\)|className\s*\+?=\s*([^;\n]*)|setAttribute\(\s*[\'"]class[\'"]\s*,([^)]*)\)|class=\\\\?[\'"]([^\'"]*))~', $js, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $pezzo = implode(' ', array_slice($x, 1));
            preg_match_all('~\bew-[A-Za-z0-9_-]+~', $pezzo, $y);
            foreach ($y[0] as $c) $d[$c] = true;
        }
    }
    return $d;
}

/** Il CSS senza i commenti (le stringhe fra virgolette restano com'erano). */
function sito_css_senza_commenti(string $css): string {
    return (string)preg_replace('~("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\')|/\*.*?\*/~s', '$1', $css);
}

/**
 * Filtra un CSS: tiene le regole che possono valere. $presente(classe) dice se la classe è nella pagina, $dinamiche le classi che
 * gli script aggiungono. Le regole @media e @supports si filtrano dentro (e spariscono se restano vuote); le altre @ restano.
 */
function sito_css_filtra(string $css, callable $presente, array $dinamiche): string {
    $out = '';
    foreach (sito_css_blocchi(sito_css_senza_commenti($css)) as [$prima, $dentro, $intero]) {
        $p = trim($prima);
        if ($p === '') continue;
        if ($p[0] === '@') {
            if ($dentro !== null && preg_match('~^@(?:media|supports)\b~i', $p)) {
                $f = sito_css_filtra($dentro, $presente, $dinamiche);
                if (trim($f) !== '') $out .= $p . '{' . $f . "}\n";
                continue;
            }
            $out .= trim($intero) . "\n"; // @keyframes, @font-face, @import, @charset, @property, @layer...: sempre
            continue;
        }
        if (sito_css_regola_serve($p, $presente, $dinamiche)) $out .= trim($intero) . "\n";
    }
    return $out;
}

/** Una regola serve se almeno un suo selettore può valere: nessuna classe ew- che manca e che nessuno script mette. */
function sito_css_regola_serve(string $selettori, callable $presente, array $dinamiche): bool {
    if (preg_match('~:(?:not|is|where|has|matches|-webkit-any|-moz-any)\(~i', $selettori)) return true;
    foreach (sito_css_dividi_virgole($selettori) as $s) {
        preg_match_all('~\.(ew-[A-Za-z0-9_-]+)~', $s, $m);
        $serve = true;
        foreach (array_unique($m[1]) as $c) {
            if (isset($dinamiche[$c])) continue;
            if (!$presente($c)) { $serve = false; break; }
        }
        if ($serve) return true;
    }
    return false;
}

/** I selettori di un elenco, divisi alle virgole fuori da parentesi e virgolette. */
function sito_css_dividi_virgole(string $s): array {
    $out = []; $cur = ''; $prof = 0; $q = '';
    $n = strlen($s);
    for ($i = 0; $i < $n; $i++) {
        $ch = $s[$i];
        if ($q !== '') { $cur .= $ch; if ($ch === '\\' && $i + 1 < $n) { $cur .= $s[++$i]; continue; } if ($ch === $q) $q = ''; continue; }
        if ($ch === '"' || $ch === "'") { $q = $ch; $cur .= $ch; continue; }
        if ($ch === '(' || $ch === '[') $prof++;
        elseif ($ch === ')' || $ch === ']') $prof = max(0, $prof - 1);
        if ($ch === ',' && $prof === 0) { $out[] = $cur; $cur = ''; continue; }
        $cur .= $ch;
    }
    $out[] = $cur;
    return $out;
}

/**
 * I blocchi di primo livello di un CSS (senza commenti): [prima della graffa, contenuto fra le graffe o null, testo intero].
 * Una regola @ senza graffe (@import, @charset) ha contenuto null. Graffe dentro le stringhe non contano.
 */
function sito_css_blocchi(string $css): array {
    $out = [];
    $n = strlen($css); $i = 0; $inizio = 0;
    while ($i < $n) {
        $ch = $css[$i];
        if ($ch === '"' || $ch === "'") { $i = sito_css_fine_stringa($css, $i); continue; }
        if ($ch === ';' && str_starts_with(ltrim(substr($css, $inizio, $i - $inizio)), '@')) {
            $t = substr($css, $inizio, $i - $inizio + 1);
            $out[] = [rtrim($t, ';'), null, $t];
            $inizio = ++$i;
            continue;
        }
        if ($ch === '{') {
            $prima = substr($css, $inizio, $i - $inizio);
            $prof = 1; $j = $i + 1;
            while ($j < $n && $prof > 0) {
                $c = $css[$j];
                if ($c === '"' || $c === "'") { $j = sito_css_fine_stringa($css, $j); continue; }
                if ($c === '{') $prof++; elseif ($c === '}') $prof--;
                $j++;
            }
            $out[] = [$prima, substr($css, $i + 1, $j - $i - 2), substr($css, $inizio, $j - $inizio)];
            $inizio = $i = $j;
            continue;
        }
        $i++;
    }
    return $out;
}

/** L'indice subito dopo la stringa che comincia in $i. */
function sito_css_fine_stringa(string $s, int $i): int {
    $q = $s[$i]; $n = strlen($s); $i++;
    while ($i < $n) { if ($s[$i] === '\\') { $i += 2; continue; } if ($s[$i] === $q) return $i + 1; $i++; }
    return $n;
}
