<?php
/**
 * 2.61.0: le foto responsive. Ogni foto caricata ha accanto più misure, così il telefono scarica una foto da 480 o 768
 * pixel invece dell'originale da 2560.
 *
 * Accanto all'originale "foto-abc123.jpg" nascono:
 *   foto-abc123.jpg.480w.webp, .768w.webp, .1200w.webp, .1600w.webp, .2560w.webp   (solo le misure più piccole dell'originale)
 *   foto-abc123.jpg.480w.avif ...                                                    (solo se il server sa scrivere AVIF)
 *   foto-abc123.jpg.misure.json   le misure dell'originale e quelle create: {"v":1,"w":2400,"h":1600,"webp":[480,...],"avif":[...],"t":<mtime>}
 * La libreria dei Media le nasconde (foto_e_webp_compagna() in foto.php), Elimina le toglie con l'originale, Pulizia le conta
 * con l'originale e non le propone mai da sole.
 *
 * Quando nascono: al caricamento (media_carica() in media.php) e, per le foto già caricate, con "Prepara le misure di tutte le
 * foto" in Media, che lavora a giri: un pezzo a ogni passaggio del cron frequente e, mentre la pagina Media è aperta, un pezzo
 * alla volta chiesto dalla pagina. Nessuna pagina del sito aspetta.
 *
 * Sul sito (foto_misure_nel_html(), chiamata da sito_html() in sito/index.php): ogni <img> di una foto con le misure prende
 * srcset (WebP, o AVIF se il browser lo accetta), sizes e, se non le aveva, width e height (l'altezza segue la larghezza con
 * la regola :where(img[data-pl-dim]){height:auto} di sito.css: la pagina non salta mentre carica e resta disegnata come
 * prima). Una foto senza misure (caricata prima della 2.61.0 e mai preparata, un SVG, una GIF, una foto di un tema) esce come
 * prima, al byte. Con "Foto più leggere" spento niente misure e niente srcset.
 */

// 3.1.0 (velocità): da una misura alla successiva al massimo una volta e mezza, e anche le piccole per ritratti, icone e loghi
// (prima 480, 768, 1200, 1600, 2560: una foto mostrata a 61 px scaricava 480 px, una a 275 ne scaricava 480)
// Le foto preparate prima prendono le misure nuove da "Converti le foto vecchie" (includes/velocita-foto.php).
const FOTO_MISURE = [64, 96, 128, 192, 256, 384, 480, 640, 768, 1024, 1200, 1600, 2048, 2560];
const FOTO_MISURE_QUALITA_WEBP = 78;
const FOTO_MISURE_QUALITA_AVIF = 55;
const FOTO_MISURE_LATO_MAX = 12000;     // oltre, la foto non si lavora (un file strano o enorme)
const FOTO_MISURE_CARTELLE_NO = ['newsletter', 'segnaposto', 'video', 'scaricabili', 'icona-iphone', 'anteprime-social', 'fogli-uniti'];

/** Il file con le misure accanto alla foto. */
function foto_misure_sidecar(string $file): string {
    return $file . '.misure.json';
}

/** Si possono scrivere AVIF con il motore che c'è? (GD con imageavif, oppure Imagick con il formato AVIF.) */
function foto_misure_avif_possibile(): bool {
    static $si = null;
    if ($si !== null) return $si;
    if (defined('CMS_FOTO_SENZA_AVIF') && CMS_FOTO_SENZA_AVIF) return $si = false;
    $m = function_exists('foto_motore') ? foto_motore() : '';
    if ($m === 'gd') return $si = function_exists('imageavif');
    if ($m === 'imagick') { try { return $si = in_array('AVIF', \Imagick::queryFormats('AVIF'), true); } catch (Throwable $e) { return $si = false; } }
    return $si = false;
}

/** Le misure di una foto, dal suo file accanto. null se non ci sono o se la foto è cambiata dopo (il file accanto è vecchio). */
function foto_misure_leggi(string $file, bool $dimentica = false): ?array {
    static $cache = [];
    if ($dimentica) { unset($cache[$file]); clearstatcache(true, foto_misure_sidecar($file)); return null; }
    if (array_key_exists($file, $cache)) return $cache[$file];
    $s = foto_misure_sidecar($file);
    if (!is_file($s) || filesize($s) > 4096) return $cache[$file] = null;
    $d = json_decode((string)@file_get_contents($s), true);
    if (!is_array($d) || ($d['v'] ?? 0) !== 1 || (int)($d['w'] ?? 0) < 1 || (int)($d['h'] ?? 0) < 1) return $cache[$file] = null;
    if ((int)($d['t'] ?? 0) !== (int)@filemtime($file)) return $cache[$file] = null;
    $pulisci = fn($x) => array_values(array_filter(array_map('intval', (array)$x), fn($n) => in_array($n, FOTO_MISURE, true)));
    // 3.1.0: 'piccole' = il file delle misure è stato scritto con la scala di misure della 3.1.0 (il segno p = 2).
    return $cache[$file] = ['w' => (int)$d['w'], 'h' => (int)$d['h'], 'webp' => $pulisci($d['webp'] ?? []), 'avif' => $pulisci($d['avif'] ?? []), 'piccole' => (int)($d['p'] ?? 0) >= 2];
}

/** Tutti i file nati accanto a una foto (misure e file delle misure), che ci siano o no sul disco: per toglierli o rinominarli. */
function foto_misure_file(string $file): array {
    $out = [foto_misure_sidecar($file)];
    foreach (FOTO_MISURE as $n) foreach (['webp', 'avif'] as $e) $out[] = "$file.{$n}w.$e";
    return $out;
}

/** Toglie le misure di una foto (Elimina in Media, Pulizia, foto sostituita). */
function foto_misure_togli(string $file): int {
    $n = 0;
    foto_misure_leggi($file, true);
    foreach (foto_misure_file($file) as $f) if (is_file($f) && @unlink($f)) $n++;
    return $n;
}

/** Il peso delle misure di una foto, per Pulizia e per il riquadro di Media. */
function foto_misure_peso(string $file): int {
    $b = 0;
    foreach (foto_misure_file($file) as $f) if (is_file($f)) $b += (int)@filesize($f);
    return $b;
}

/** Rinomina le misure insieme alla foto (Media, Rinomina dal titolo). */
function foto_misure_rinomina(string $da, string $a): void {
    foreach (FOTO_MISURE as $n) foreach (['webp', 'avif'] as $e) if (is_file("$da.{$n}w.$e")) @rename("$da.{$n}w.$e", "$a.{$n}w.$e");
    $s = foto_misure_sidecar($da);
    if (is_file($s)) {
        $d = json_decode((string)@file_get_contents($s), true);
        @unlink($s);
        if (is_array($d) && is_file($a)) { $d['t'] = (int)filemtime($a); @file_put_contents(foto_misure_sidecar($a), json_encode($d)); @chmod(foto_misure_sidecar($a), 0644); }
    }
    foto_misure_leggi($da, true); foto_misure_leggi($a, true);
}

/** La foto si può preparare? Solo JPEG, PNG e WebP della cartella delle immagini, fuori da newsletter, segnaposto e video. */
function foto_misure_adatta(string $file): bool {
    if (!preg_match('/\.(jpe?g|png|webp)$/i', $file) || (function_exists('foto_e_webp_compagna') && foto_e_webp_compagna(basename($file)))) return false;
    $up = realpath(cms_uploads_dir());
    $vero = realpath($file);
    if ($up === false || $vero === false || !str_starts_with($vero, $up . '/') || is_link($file)) return false;
    $primo = explode('/', substr($vero, strlen($up) + 1))[0];
    if (in_array($primo, FOTO_MISURE_CARTELLE_NO, true) || str_starts_with($primo, '.') || preg_match('/^(contatti|hubble-marchi)-/', $primo)) return false;
    return true;
}

/** 3.1.0: la misura $n della foto c'è già, non vuota e scritta dopo la foto. */
function foto_misure_gia(string $file, int $n, int $tFoto, string $e): bool {
    $f = "$file.{$n}w.$e";
    return is_file($f) && filesize($f) > 0 && filemtime($f) >= $tFoto;
}

/**
 * Crea le misure di una foto. Le misure più piccole della larghezza dell'originale (con un margine: una misura quasi uguale
 * all'originale non serve), in WebP e, se si può, in AVIF. Ritorna ['fatto' => bool, 'webp' => [...], 'avif' => [...], 'motivo' => ''].
 * Con fatto false niente è stato scritto (o quello scritto è stato tolto): la foto resta com'era e esce come prima.
 */
function foto_misure_crea(string $file): array {
    $esito = ['fatto' => false, 'webp' => [], 'avif' => [], 'motivo' => ''];
    if (!foto_impostazioni()['attivo']) { $esito['motivo'] = 'Foto più leggere è spento.'; return $esito; }
    if (!foto_misure_adatta($file)) { $esito['motivo'] = 'Formato o cartella non adatti.'; return $esito; }
    $motore = foto_motore();
    if ($motore === '' || !foto_webp_possibile()) { $esito['motivo'] = 'Il server non sa scrivere le WebP.'; return $esito; }
    $info = @getimagesize($file);
    if (!$info || $info[0] < 1 || $info[1] < 1 || max($info[0], $info[1]) > FOTO_MISURE_LATO_MAX) { $esito['motivo'] = 'Il file non è una foto leggibile.'; return $esito; }
    [$l, $a] = $info;
    $misure = array_values(array_filter(FOTO_MISURE, fn($n) => $n <= $l * 0.9));
    $avif = foto_misure_avif_possibile();
    $scritti = [];
    try {
        if ($motore === 'gd') {
            if (!foto_memoria_basta($l, $a)) { $esito['motivo'] = 'Memoria del server insufficiente per questa foto.'; return $esito; }
            $img = @imagecreatefromstring((string)file_get_contents($file));
            if (!$img) { $esito['motivo'] = 'Il file non è una foto leggibile.'; return $esito; }
            if (!imageistruecolor($img)) imagepalettetotruecolor($img);
            $tFoto = (int)filemtime($file);
            foreach ($misure as $n) {
                // 3.1.0: una misura già scritta dopo la foto si tiene (Converti le foto vecchie aggiunge solo quelle nuove)
                if (foto_misure_gia($file, $n, $tFoto, 'webp') && (!$avif || foto_misure_gia($file, $n, $tFoto, 'avif'))) {
                    $esito['webp'][] = $n; if ($avif) $esito['avif'][] = $n;
                    continue;
                }
                $h = max(1, (int)round($a * $n / $l));
                $p = imagecreatetruecolor($n, $h);
                imagealphablending($p, false); imagesavealpha($p, true);
                imagefill($p, 0, 0, imagecolorallocatealpha($p, 0, 0, 0, 127));
                imagecopyresampled($p, $img, 0, 0, 0, 0, $n, $h, $l, $a);
                if (foto_misure_scrivi_gd($p, "$file.{$n}w.webp", 'webp')) { $esito['webp'][] = $n; $scritti[] = "$file.{$n}w.webp"; }
                if ($avif && foto_misure_scrivi_gd($p, "$file.{$n}w.avif", 'avif')) { $esito['avif'][] = $n; $scritti[] = "$file.{$n}w.avif"; }
                imagedestroy($p);
            }
            imagedestroy($img);
        } else {
            $im = new \Imagick($file);
            foreach ($misure as $n) {
                $c = clone $im;
                $c->resizeImage($n, 0, \Imagick::FILTER_LANCZOS, 1);
                $c->stripImage();
                foreach (array_merge(['webp'], $avif ? ['avif'] : []) as $e) {
                    $d = clone $c; $d->setImageFormat($e); $d->setImageCompressionQuality($e === 'webp' ? FOTO_MISURE_QUALITA_WEBP : FOTO_MISURE_QUALITA_AVIF);
                    $f = "$file.{$n}w.$e";
                    if ($d->writeImage($e . ':' . $f) && is_file($f) && filesize($f) > 0) { $esito[$e][] = $n; $scritti[] = $f; @chmod($f, 0644); } else @unlink($f);
                    $d->clear();
                }
                $c->clear();
            }
            $im->clear();
        }
    } catch (Throwable $e) {
        error_log('foto misure: ' . $e->getMessage());
        foreach ($scritti as $f) @unlink($f);
        $esito['webp'] = $esito['avif'] = [];
        $esito['motivo'] = 'La foto non si è lavorata.';
        return $esito;
    }
    // il file delle misure si scrive anche senza misure (foto già piccola): width e height escono lo stesso
    $d = ['v' => 1, 'w' => $l, 'h' => $a, 'webp' => $esito['webp'], 'avif' => $esito['avif'], 't' => (int)filemtime($file), 'p' => 2];
    if (@file_put_contents(foto_misure_sidecar($file), json_encode($d), LOCK_EX) === false) {
        foreach ($scritti as $f) @unlink($f);
        $esito['webp'] = $esito['avif'] = [];
        $esito['motivo'] = 'La cartella delle immagini non è scrivibile.';
        return $esito;
    }
    @chmod(foto_misure_sidecar($file), 0644);
    foto_misure_leggi($file, true);
    $esito['fatto'] = true;
    return $esito;
}

/** Scrive una misura con GD, con file temporaneo e rinomina. */
function foto_misure_scrivi_gd(\GdImage $img, string $f, string $tipo): bool {
    $tmp = $f . '.tmp';
    $ok = $tipo === 'webp' ? @imagewebp($img, $tmp, FOTO_MISURE_QUALITA_WEBP) : @imageavif($img, $tmp, FOTO_MISURE_QUALITA_AVIF, 8);
    if (!$ok || !is_file($tmp) || filesize($tmp) === 0 || !@rename($tmp, $f)) { @unlink($tmp); return false; }
    @chmod($f, 0644);
    return true;
}

// ------------------------------------------------------------
// Sul sito
// ------------------------------------------------------------

/** Il browser di questa richiesta accetta le AVIF? */
function foto_browser_avif(): bool {
    return str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'image/avif');
}

/** Il valore di un attributo di un tag <img> ('' se manca). */
function foto_misure_attr(string $tag, string $nome): ?string {
    if (!preg_match('~\s' . $nome . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $m)) return null;
    return html_entity_decode($m[1] !== '' ? $m[1] : (($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Le misure nelle <img> della pagina (vedi in testa). $webp: il browser accetta le WebP (altrimenti niente srcset, solo
 * width e height). Da chiamare dopo cms_con_cartella() e prima di foto_webp_nel_html().
 */
function foto_misure_nel_html(string $html, bool $webp, bool $avif = false): string {
    if (!foto_impostazioni()['attivo'] || stripos($html, '<img') === false) return $html;
    $url = cms_uploads_url(); $dir = cms_uploads_dir();
    if (!str_contains($html, $url . '/')) return $html;
    $re = '~^(?:https?://[A-Za-z0-9.:-]+)?' . preg_quote($url, '~') . '(/[A-Za-z0-9_./%-]+\.(?:jpe?g|png|webp))$~i';
    return (string)preg_replace_callback('~<img\b[^>]*>~i', function ($m) use ($re, $dir, $webp, $avif) {
        $tag = $m[0];
        if (preg_match('~\ssrcset\s*=~i', $tag)) return $tag;
        $src = foto_misure_attr($tag, 'src');
        if ($src === null || !preg_match($re, $src, $p)) return $tag;
        $rel = rawurldecode($p[1]);
        if (str_contains($rel, '..')) return $tag;
        $mis = foto_misure_leggi($dir . $rel);
        if (!$mis) return $tag;
        $haW = foto_misure_attr($tag, 'width') !== null; $haH = foto_misure_attr($tag, 'height') !== null;
        if ($haW !== $haH) return $tag; // una sola misura scritta: non si tocca
        $lazy = strtolower((string)foto_misure_attr($tag, 'loading')) === 'lazy';
        $agg = '';
        if (!$haW) {
            $agg .= ' width="' . $mis['w'] . '" height="' . $mis['h'] . '" data-pl-dim';
            $sizes = ($lazy ? 'auto, ' : '') . '(max-width: ' . $mis['w'] . 'px) 100vw, ' . $mis['w'] . 'px';
        } else $sizes = ($lazy ? 'auto, ' : '') . '100vw';
        // 3.1.0 (velocità): il sizes dalla larghezza vera della colonna e del widget (segno data-pl-sz, includes/velocita-foto.php).
        if (function_exists('vel_sizes_img')) $sizes = vel_sizes_img($tag . ($haW ? '' : ' data-pl-dim'), $mis['w'], $lazy);
        $formato = $avif && $mis['avif'] ? 'avif' : 'webp';
        if ($webp && $mis[$formato]) {
            $cand = array_map(fn($n) => $src . ".{$n}w.$formato {$n}w", $mis[$formato]);
            $cand[] = $src . ' ' . $mis['w'] . 'w'; // l'originale (la sua WebP la mette poi foto_webp_nel_html)
            $agg .= ' srcset="' . htmlspecialchars(implode(', ', $cand), ENT_QUOTES) . '" sizes="' . $sizes . '"';
        }
        if ($agg === '') return $tag;
        return (string)preg_replace('~\s*/?>$~', $agg . (str_ends_with($tag, '/>') ? ' />' : '>'), $tag, 1);
    }, $html);
}

/**
 * La prima foto grande non aspetta (2.61.0). Nel contenuto della pagina (dopo <main id="contenuto">) si guarda la prima <img>:
 *  - un widget Immagine con Caricamento "automatico" (data-pl-carica="auto") esce senza lazy e con fetchpriority="high";
 *  - se la prima foto ha fetchpriority="high" (questa, quella dell'apertura, "subito") la testa prende un <link rel="preload">
 *    con lo stesso srcset e sizes, così il browser la chiede prima di leggere i fogli di stile.
 * Le altre immagini "automatico" restano lazy. Il segno data-pl-carica sparisce dalla pagina. Da chiamare per ultima (dopo
 * foto_webp_nel_html), perché il preload chieda proprio il file che chiede l'immagine.
 */
function foto_prima_nel_html(string $html): string {
    $pos = stripos($html, '<main id="contenuto"');
    if ($pos === false) $pos = stripos($html, '<body');
    if ($pos === false) return str_replace(' data-pl-carica="auto"', '', $html);
    if (preg_match('~<img\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE, $pos)) {
        [$tag, $off] = $m[0];
        $nuovo = $tag;
        if (str_contains($tag, ' data-pl-carica="auto"')) {
            $nuovo = str_replace([' loading="lazy"', ' data-pl-carica="auto"'], ['', ''], $tag);
            if (!preg_match('~\sfetchpriority=~i', $nuovo)) $nuovo = (string)preg_replace('~\s*/?>$~', ' fetchpriority="high">', $nuovo, 1);
            $nuovo = str_replace('sizes="auto, ', 'sizes="', $nuovo);
            $html = substr_replace($html, $nuovo, $off, strlen($tag));
        }
        if (preg_match('~\sfetchpriority\s*=\s*["\']?high~i', $nuovo) && !preg_match('~\sloading\s*=\s*["\']?lazy~i', $nuovo)) {
            $src = foto_misure_attr($nuovo, 'src');
            if ($src !== null && $src !== '' && !str_starts_with($src, 'data:') && ($testa = stripos($html, '</head>')) !== false && $testa < $off) {
                $set = foto_misure_attr($nuovo, 'srcset'); $siz = foto_misure_attr($nuovo, 'sizes');
                $link = '<link rel="preload" as="image" href="' . htmlspecialchars($src, ENT_QUOTES) . '"'
                    . ($set !== null ? ' imagesrcset="' . htmlspecialchars($set, ENT_QUOTES) . '"' . ($siz !== null ? ' imagesizes="' . htmlspecialchars($siz, ENT_QUOTES) . '"' : '') : '')
                    . ' fetchpriority="high">' . "\n";
                $html = substr_replace($html, $link, $testa, 0);
            }
        }
    }
    return str_replace(' data-pl-carica="auto"', '', $html);
}

// ------------------------------------------------------------
// Le foto già caricate: "Prepara le misure di tutte le foto", a giri
// ------------------------------------------------------------

/** Le foto della libreria che si possono preparare (percorso sul disco => indirizzo). */
function foto_misure_candidati(): array {
    require_once __DIR__ . '/media.php';
    $up = rtrim(cms_uploads_url(), '/');
    $out = [];
    foreach (media_elenco() as $m) {
        if ($m['miniatura'] || !str_starts_with((string)$m['url'], $up . '/') || !preg_match('/\.(jpe?g|png|webp)$/i', (string)$m['nome'])) continue;
        $f = cms_uploads_dir() . substr((string)$m['url'], strlen($up));
        if (foto_misure_adatta($f)) $out[$f] = (string)$m['url'];
    }
    return $out;
}

/** Il riquadro "Misure create" di Media: quante foto, quante hanno le misure, peso, giro in corso. */
function foto_misure_stato(): array {
    clearstatcache();
    $c = foto_misure_candidati();
    $con = 0; $peso = 0;
    foreach (array_keys($c) as $f) { if (foto_misure_leggi($f)) $con++; $peso += foto_misure_peso($f); }
    $g = json_decode((string)get_setting('foto_misure_giro', ''), true);
    return ['totale' => count($c), 'con' => $con, 'senza' => count($c) - $con, 'peso' => $peso, 'in_corso' => is_array($g) && !empty($g['attivo']),
        'fatte' => (int)($g['fatte'] ?? 0), 'errori' => (int)($g['errori'] ?? 0), 'avif' => foto_misure_avif_possibile(), 'webp' => foto_webp_possibile()];
}

/** Accende il giro (pulsante di Media). */
function foto_misure_avvia(): void {
    save_setting('foto_misure_giro', json_encode(['attivo' => 1, 'fatte' => 0, 'errori' => 0, 'inizio' => time()]));
}

/**
 * Un pezzo del giro: prepara le foto senza misure finché non passano $secondi. Ritorna ['fatte', 'errori', 'restano', 'finito'].
 * Un blocco sul database impedisce due giri insieme (la pagina Media e il cron). Senza giro acceso non fa niente.
 */
function foto_misure_giro(float $secondi = 8.0): array {
    $g = json_decode((string)get_setting('foto_misure_giro', ''), true);
    $esito = ['fatte' => 0, 'errori' => 0, 'restano' => 0, 'finito' => true, 'acceso' => is_array($g) && !empty($g['attivo'])];
    if (!$esito['acceso']) return $esito;
    $blocco = 'plume_foto_misure_' . md5(DB_NAME . '|' . DB_PREFIX);
    if ((int)db()->query('SELECT GET_LOCK(' . db()->quote($blocco) . ', 0)')->fetchColumn() !== 1) { $esito['finito'] = false; return $esito; }
    try {
        $fine = microtime(true) + max(0.5, $secondi);
        @set_time_limit((int)ceil($secondi) + 30);
        $restano = 0;
        $saltate = array_values(array_filter((array)($g['saltate'] ?? []), 'is_string'));
        foreach (array_keys(foto_misure_candidati()) as $f) {
            if (foto_misure_leggi($f)) continue;
            $k = substr(md5($f), 0, 12);
            if (in_array($k, $saltate, true)) continue; // non riuscita in questo giro: non si riprova a ogni pezzo
            if (microtime(true) > $fine) { $restano++; continue; }
            $r = foto_misure_crea($f);
            if ($r['fatto']) $esito['fatte']++; else { $esito['errori']++; if (count($saltate) < 2000) $saltate[] = $k; }
        }
        $esito['restano'] = $restano;
        $esito['finito'] = $restano === 0;
        $g['fatte'] = (int)($g['fatte'] ?? 0) + $esito['fatte'];
        $g['errori'] = (int)($g['errori'] ?? 0) + $esito['errori'];
        $g['saltate'] = $saltate;
        if ($esito['finito']) { $g['attivo'] = 0; $g['saltate'] = []; }
        save_setting('foto_misure_giro', json_encode($g));
    } finally {
        db()->query('SELECT RELEASE_LOCK(' . db()->quote($blocco) . ')');
    }
    return $esito;
}
