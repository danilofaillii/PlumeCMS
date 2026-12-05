<?php
/**
 * 3.1.0 (velocità rifinita): un solo foglio di stile al posto di tanti (il rapporto contava 6 e 4 fogli che bloccano la pagina).
 *
 * Lavora sull'HTML finito della testa (sito_html, dopo "Fogli leggeri" della 2.63.0). Cerca le file di <link rel="stylesheet">
 * dello stesso sito che bloccano (senza media diverso da all o screen, senza onload, title, integrity) e le unisce in un solo
 * file, nello STESSO ORDINE in cui la pagina li aveva, con dentro anche i due <style> globali che stanno fra un foglio e
 * l'altro (#g-css, i colori e i caratteri dello Stile del sito, e #ed-css-tema, header e footer): così ogni regola resta
 * dove era nella cascata e la pagina si disegna identica. Il file nuovo va al posto del primo foglio della fila.
 * Una fila si interrompe (e quello che c'è prima resta com'era) davanti a: un foglio di un altro sito, un foglio che non si
 * legge o con @import o @namespace, un <style> che non è uno dei due globali (i fogli filtrati per pagina di "Fogli leggeri",
 * #ed-css dell'editor, che la tela cambia dal vivo), uno script che non è di dati (ld+json).
 * Gli url() dei fogli diventano assoluti (il file unito sta in un'altra cartella).
 *
 * Il file: uploads/fogli-uniti/<impronta>.css, con l'impronta di nomi, date e pesi dei fogli e del testo dei <style> uniti:
 * cambia un foglio o lo Stile del sito e nasce un file nuovo; i file non usati da 60 giorni si tolgono. Mai nella tela
 * dell'editor (SITO_ANTEPRIMA). Se qualcosa non torna (cartella non scrivibile, file che manca) la pagina esce com'era.
 * Spento con l'impostazione fogli_uniti = '0' (Impostazioni > Velocità, insieme a "Fogli leggeri").
 */

const VEL_CSS_CARTELLA = 'fogli-uniti';
const VEL_CSS_STILI_GLOBALI = ['g-css', 'ed-css-tema'];

/** L'interruttore: senza impostazione acceso. */
function vel_css_acceso(): bool {
    $v = function_exists('get_setting') ? get_setting('fogli_uniti', null) : null;
    return $v === null || $v === '' || $v === '1';
}

/** Il file sul disco di un foglio del sito dal suo indirizzo ('' se non è un foglio del sito che si può leggere). */
function vel_css_file(string $href): string {
    $u = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!preg_match('~^(?:https?://[^/]+)?(/[A-Za-z0-9_./%-]+\.css)(?:\?v=[A-Za-z0-9._-]{1,40})?$~', $u, $m)) return '';
    if (preg_match('~^https?://([^/]+)~i', $u, $h) && strcasecmp($h[1], (string)($_SERVER['HTTP_HOST'] ?? '')) !== 0) return '';
    $p = rawurldecode($m[1]);
    if (str_contains($p, '..')) return '';
    $base = function_exists('cms_base') ? rtrim((string)cms_base(), '/') : '';
    if ($base !== '') { if (!str_starts_with($p, $base . '/')) return ''; $p = substr($p, strlen($base)); }
    // solo le cartelle che il sito serve davvero (mai includes, aggiornamenti, logs...)
    if (!preg_match('~^/(sito|temi|uploads|addon|moduli)/~', $p)) return '';
    $radice = function_exists('cms_radice') ? cms_radice() : dirname(__DIR__);
    $up = function_exists('cms_uploads_url') ? rtrim((string)cms_uploads_url(), '/') : '';
    if ($up !== '' && str_starts_with($base . $p, $up . '/' . VEL_CSS_CARTELLA . '/')) return ''; // un foglio già unito
    $f = $radice . $p;
    $vero = realpath($f);
    if ($vero === false || !str_starts_with($vero, rtrim((string)realpath($radice), '/') . '/') || !is_file($vero) || filesize($vero) > 600000) return '';
    return $vero;
}

/** Il CSS di un foglio con gli url() relativi resi assoluti rispetto al suo indirizzo. null = non si unisce. */
function vel_css_leggi(string $file, string $href): ?string {
    $css = @file_get_contents($file);
    if (!is_string($css)) return null;
    $css = (string)preg_replace('~^\xEF\xBB\xBF~', '', $css);
    $css = (string)preg_replace('~^\s*@charset\s+[^;]+;~i', '', $css);
    if (preg_match('~@(import|namespace)\b~i', $css)) return null;
    $dirUrl = preg_replace('~[?#].*$~', '', html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $dirUrl = (string)preg_replace('~^https?://[^/]+~i', '', $dirUrl);
    $dirUrl = substr($dirUrl, 0, (int)strrpos($dirUrl, '/') + 1);
    return (string)preg_replace_callback('~url\(\s*([\'"]?)([^\'")]*)\1\s*\)~i', function ($m) use ($dirUrl) {
        $u = trim($m[2]);
        if ($u === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|/|#)~i', $u)) return $m[0];
        $parti = [];
        foreach (explode('/', $dirUrl . $u) as $x) {
            if ($x === '..') array_pop($parti); elseif ($x !== '.') $parti[] = $x;
        }
        return 'url(' . $m[1] . implode('/', $parti) . $m[1] . ')';
    }, $css);
}

/** Un attributo di un tag (null se manca). */
function vel_css_attr(string $tag, string $nome): ?string {
    if (!preg_match('~\s' . preg_quote($nome, '~') . '(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?(?=[\s>/])~i', $tag, $m)) return null;
    return ($m[1] ?? '') !== '' ? $m[1] : (($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? ''));
}

/** La pagina con le file di fogli unite (vedi in testa). */
function vel_css_unisci(string $html): string {
    if (!vel_css_acceso() || (defined('SITO_ANTEPRIMA') && SITO_ANTEPRIMA)) return $html;
    $fine = stripos($html, '</head>');
    if ($fine === false || substr_count(strtolower(substr($html, 0, $fine)), 'stylesheet') < 2) return $html;
    try {
        $testa = substr($html, 0, $fine);
        preg_match_all('~<style\b[^>]*>.*?</style>|<script\b[^>]*>.*?</script>|<noscript\b[^>]*>.*?</noscript>|<link\b[^>]*>~is', $testa, $mm, PREG_OFFSET_CAPTURE);
        $file = []; $fila = []; // fila corrente: [['t' => 'link'|'style', 'off', 'len', 'css' => ..., 'k' => impronta]]
        $chiudi = function () use (&$file, &$fila) { if (count(array_filter($fila, fn($x) => $x['t'] === 'link')) >= 2) $file[] = $fila; $fila = []; };
        foreach ($mm[0] as [$el, $off]) {
            $nome = strtolower((string)preg_replace('~^<([a-z]+).*$~is', '$1', $el));
            if ($nome === 'link') {
                $tag = $el;
                $rel = strtolower(trim((string)vel_css_attr($tag, 'rel')));
                if ($rel !== 'stylesheet') continue; // icone, preload, canonical: non toccano la cascata
                $media = strtolower(trim((string)(vel_css_attr($tag, 'media') ?? 'all')));
                $href = (string)vel_css_attr($tag, 'href');
                $f = in_array($media, ['all', 'screen', ''], true) && vel_css_attr($tag, 'onload') === null && vel_css_attr($tag, 'title') === null
                    && vel_css_attr($tag, 'disabled') === null && vel_css_attr($tag, 'integrity') === null ? vel_css_file($href) : '';
                if ($f === '') { $chiudi(); continue; }
                $fila[] = ['t' => 'link', 'off' => $off, 'len' => strlen($el), 'file' => $f, 'href' => $href, 'media' => $media, 'k' => $f . '|' . filemtime($f) . '|' . filesize($f)];
            } elseif ($nome === 'style') {
                $apre = (string)preg_replace('~^(<style\b[^>]*>).*$~is', '$1', $el);
                $id = (string)vel_css_attr($apre, 'id');
                $media = strtolower(trim((string)(vel_css_attr($apre, 'media') ?? 'all')));
                $css = (string)preg_replace('~^<style\b[^>]*>(.*)</style>$~is', '$1', $el);
                $relativi = preg_match('~url\(\s*[\'"]?(?![a-z][a-z0-9+.-]*:|/|#)[^\'")\s]~i', $css);
                if (!$fila || !in_array($id, VEL_CSS_STILI_GLOBALI, true) || !in_array($media, ['all', ''], true) || $relativi || preg_match('~@(import|namespace)\b~i', $css) || stripos($css, '</style') !== false) { $chiudi(); continue; }
                $fila[] = ['t' => 'style', 'off' => $off, 'len' => strlen($el), 'css' => str_replace('<\/', '</', $css), 'k' => 's' . sha1($css)];
            } elseif ($nome === 'script') {
                if (strtolower((string)vel_css_attr((string)preg_replace('~^(<script\b[^>]*>).*$~is', '$1', $el), 'type')) !== 'application/ld+json') $chiudi();
            } else $chiudi(); // noscript: dentro può esserci un foglio
        }
        $chiudi();
        if (!$file) return $html;
        $dir = rtrim((string)cms_uploads_dir(), '/') . '/' . VEL_CSS_CARTELLA;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return $html;
        $cambi = []; // [off, len, nuovo]
        foreach ($file as $fl) {
            // gli <style> in coda alla fila (dopo l'ultimo foglio) restano dove sono
            while ($fl && end($fl)['t'] === 'style') array_pop($fl);
            $imp = substr(sha1(implode("\n", array_column($fl, 'k')) . "\nv2"), 0, 24);
            $nomeFile = $dir . '/' . $imp . '.css';
            if (!is_file($nomeFile)) {
                $parti = [];
                foreach ($fl as $x) {
                    if ($x['t'] === 'style') { $parti[] = $x['css']; continue; }
                    $c = vel_css_leggi($x['file'], $x['href']);
                    if ($c === null) continue 2; // questa fila resta com'era
                    // il nome del foglio in un commento: si vede da dove viene ogni parte (e le prove lo cercano)
                    $nomeF = str_replace('*/', '', (string)preg_replace('~[?#].*$~', '', html_entity_decode($x['href'], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $parti[] = '/* ' . $nomeF . " */\n" . ($x['media'] === 'screen' ? "@media screen{\n$c\n}" : $c);
                }
                $tmp = $nomeFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
                if (@file_put_contents($tmp, implode("\n", $parti), LOCK_EX) === false || !@rename($tmp, $nomeFile)) { @unlink($tmp); continue; }
                @chmod($nomeFile, 0644);
                vel_css_pulisci($dir);
            } elseif (@filemtime($nomeFile) < time() - 86400) @touch($nomeFile);
            $url = rtrim((string)cms_uploads_url(), '/') . '/' . VEL_CSS_CARTELLA . '/' . $imp . '.css';
            foreach ($fl as $i => $x) $cambi[] = [$x['off'], $x['len'], $i === 0 ? '<link rel="stylesheet" href="' . htmlspecialchars($url, ENT_QUOTES) . '" data-pl-uniti="' . count(array_filter($fl, fn($y) => $y['t'] === 'link')) . '">' : ''];
        }
        if (!$cambi) return $html;
        usort($cambi, fn($a, $b) => $b[0] <=> $a[0]);
        foreach ($cambi as [$o, $l, $n]) $testa = substr_replace($testa, $n, $o, $l);
        return $testa . substr($html, $fine);
    } catch (Throwable $e) {
        error_log('fogli uniti: ' . $e->getMessage());
        return $html;
    }
}

/** Toglie i fogli uniti non usati da 60 giorni (al massimo una volta al giorno). */
function vel_css_pulisci(string $dir): void {
    $segno = $dir . '/.pulito';
    if (is_file($segno) && filemtime($segno) > time() - 86400) return;
    @touch($segno);
    foreach ((array)glob($dir . '/*.css') as $f) if (is_file($f) && filemtime($f) < time() - 60 * 86400) @unlink($f);
}
