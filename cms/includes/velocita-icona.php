<?php
/**
 * 3.1.0 (velocità rifinita): l'icona per iPhone e l'anteprima per i social nella misura giusta.
 *
 * 1. Icona per iPhone (apple-touch-icon, 180x180 PNG con lo sfondo pieno: iOS arrotonda gli angoli da solo e riempie di nero
 *    la trasparenza). Nasce da sola con GD dall'icona dello Stile del sito se è PNG, JPEG, WebP o GIF, altrimenti dal logo; senza
 *    nessuno dei due (o con un'icona SVG o ICO, che GD non legge) è quella di partenza di plumeCMS (sito/assets/apple-touch-icon.png).
 *    La foto si centra su un quadrato del colore di sfondo dello Stile del sito, con un margine. Il file sta in
 *    uploads/icona-iphone/apple-touch-icon-<impronta>.png (cambia l'icona e nasce un file nuovo). Va in ogni pagina del sito come
 *    <link rel="apple-touch-icon">, e risponde anche a /apple-touch-icon.png e /apple-touch-icon-precomposed.png (iOS li chiede
 *    anche senza link). vel_icona_url(), vel_icona_nel_html(), vel_icona_servi().
 * 2. Anteprima per i social: se og:image è una foto dei Media più piccola di 1200x630 o di altre proporzioni, la pagina dà una
 *    copia 1200x630 ritagliata al centro (uploads/anteprime-social/<impronta>-1200x630.jpg), con misure e tipo giusti. L'originale non si
 *    tocca. vel_og_nel_html().
 */

const VEL_ICONA_LATO = 180;
const VEL_ICONA_CARTELLA = 'icona-iphone';    // uploads/icona-iphone/: fuori da Media e dalle misure (media_elenco, foto_misure_adatta)
const VEL_OG_CARTELLA = 'anteprime-social'; // uploads/anteprime-social/: idem

/** Il file sul disco di un indirizzo di uploads ('' se non è un file dei Media). */
function vel_file_uploads(string $u): string {
    $p = (string)parse_url($u, PHP_URL_PATH);
    $host = (string)parse_url($u, PHP_URL_HOST);
    if ($host !== '' && function_exists('cms_url_sito') && strcasecmp($host, (string)parse_url(cms_url_sito(), PHP_URL_HOST)) !== 0) return '';
    $base = rtrim((string)parse_url(cms_uploads_url(), PHP_URL_PATH), '/');
    $p = rawurldecode($p);
    if ($p === '' || !str_starts_with($p, $base . '/') || str_contains($p, '..') || str_contains($p, "\0")) return '';
    $f = cms_uploads_dir() . substr($p, strlen($base));
    $vero = realpath($f);
    $up = realpath(cms_uploads_dir());
    return $vero !== false && $up !== false && str_starts_with($vero, $up . '/') && is_file($vero) && !is_link($f) ? $vero : '';
}

/** Il colore di sfondo dello Stile del sito come [r, g, b] (scuro di partenza se non si legge). */
function vel_icona_sfondo(): array {
    $c = '';
    if (function_exists('design_valori')) { try { $c = (string)(design_valori()['colori']['sistema']['sfondo'] ?? ''); } catch (Throwable $e) { $c = ''; } }
    if (preg_match('/^#([0-9a-f]{6})$/i', $c, $m)) return array_map('hexdec', str_split($m[1], 2));
    if (preg_match('/^#([0-9a-f]{3})$/i', $c, $m)) return array_map(fn($x) => hexdec($x . $x), str_split($m[1]));
    return [47, 50, 61];
}

/** L'indirizzo dell'icona per iPhone (vedi in testa). La crea se manca. */
function vel_icona_url(): string {
    static $u = null;
    if ($u !== null) return $u;
    $pred = (defined('SITO_ASSET') ? SITO_ASSET : (function_exists('cms_base') ? cms_base() : '') . '/sito/assets/') . 'apple-touch-icon.png';
    if (!function_exists('design_sito') || !function_exists('imagecreatefromstring') || !function_exists('imagepng')) return $u = $pred;
    $sito = design_sito();
    $sorgente = '';
    foreach ([(string)($sito['favicon'] ?? ''), (string)($sito['logo'] ?? '')] as $x) {
        $f = trim($x) !== '' ? vel_file_uploads(trim($x)) : '';
        if ($f !== '' && preg_match('/\.(png|jpe?g|webp|gif)$/i', $f) && filesize($f) < 8 * 1048576) { $sorgente = $f; break; }
    }
    if ($sorgente === '') return $u = $pred;
    $sf = vel_icona_sfondo();
    $imp = substr(sha1($sorgente . '|' . filemtime($sorgente) . '|' . filesize($sorgente) . '|' . implode(',', $sf) . '|v1'), 0, 16);
    $dir = cms_uploads_dir() . '/' . VEL_ICONA_CARTELLA;
    $file = "$dir/apple-touch-icon-$imp.png";
    $url = rtrim(cms_uploads_url(), '/') . '/' . VEL_ICONA_CARTELLA . "/apple-touch-icon-$imp.png";
    if (is_file($file)) return $u = $url;
    $info = @getimagesize($sorgente);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000 || (function_exists('foto_memoria_basta') && !foto_memoria_basta($info[0], $info[1]))) return $u = $pred;
    $img = @imagecreatefromstring((string)file_get_contents($sorgente));
    if (!$img) return $u = $pred;
    if (!imageistruecolor($img)) imagepalettetotruecolor($img);
    $l = VEL_ICONA_LATO;
    $t = imagecreatetruecolor($l, $l);
    imagefill($t, 0, 0, imagecolorallocate($t, $sf[0], $sf[1], $sf[2]));
    imagealphablending($t, true);
    // un'icona quadrata riempie quasi tutto il quadrato; un logo largo sta nel mezzo, con il margine
    $quadrata = abs($info[0] - $info[1]) <= max($info[0], $info[1]) * 0.1;
    $spazio = $quadrata ? $l * 0.84 : $l * 0.76;
    $k = min($spazio / $info[0], $spazio / $info[1]);
    $nw = max(1, (int)round($info[0] * $k)); $nh = max(1, (int)round($info[1] * $k));
    imagecopyresampled($t, $img, (int)(($l - $nw) / 2), (int)(($l - $nh) / 2), 0, 0, $nw, $nh, $info[0], $info[1]);
    imagedestroy($img);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { imagedestroy($t); return $u = $pred; }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = @imagepng($t, $tmp, 9) && @rename($tmp, $file);
    imagedestroy($t);
    if (!$ok) { @unlink($tmp); return $u = $pred; }
    @chmod($file, 0644);
    return $u = $url;
}

/** Il <link rel="apple-touch-icon"> nella testa, se la pagina (o il tema) non ne ha già uno. */
function vel_icona_nel_html(string $html): string {
    if (preg_match('~<link\b[^>]*rel=["\']?apple-touch-icon~i', $html) || ($fine = stripos($html, '</head>')) === false) return $html;
    try { $url = vel_icona_url(); } catch (Throwable $e) { error_log('icona per iPhone: ' . $e->getMessage()); return $html; }
    $link = '<link rel="apple-touch-icon" href="' . htmlspecialchars($url, ENT_QUOTES) . '" sizes="180x180">';
    if (preg_match('~<link\b[^>]*rel=["\']?icon\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $fine) {
        $dopo = $m[0][1] + strlen($m[0][0]);
        // dopo l'ultima riga di icone consecutive
        while (preg_match('~\G\s*<link\b[^>]*rel=["\']?icon\b[^>]*>~i', $html, $n, 0, $dopo)) $dopo += strlen($n[0]);
        return substr($html, 0, $dopo) . "\n" . $link . substr($html, $dopo);
    }
    return substr($html, 0, $fine) . $link . "\n" . substr($html, $fine);
}

/** /apple-touch-icon.png e /apple-touch-icon-precomposed.png: un rimando (302: dipende dalle impostazioni) all'icona. */
function vel_icona_servi(): never {
    $u = vel_icona_url();
    header('Cache-Control: no-store');
    $o = function_exists('cms_origine_o_sito') ? cms_origine_o_sito() : '';
    header('Location: ' . (preg_match('~^https?://~', $u) ? $u : $o . $u), true, 302);
    exit;
}

// ------------------------------------------------------------
// Anteprima per i social a 1200x630
// ------------------------------------------------------------

/** La copia 1200x630 di una foto dei Media ('' se non serve o non si può fare). */
function vel_og_copia(string $f): string {
    $info = @getimagesize($f);
    if (!$info || $info[0] < 200 || $info[1] < 105 || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return '';
    if ($info[0] >= 1200 && $info[1] >= 630 && abs($info[0] / $info[1] - 1200 / 630) < 0.03) return ''; // già giusta
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg') || $info[0] * $info[1] > 40000000) return '';
    $imp = substr(sha1($f . '|' . filemtime($f) . '|' . filesize($f) . '|og1'), 0, 16);
    $dir = cms_uploads_dir() . '/' . VEL_OG_CARTELLA;
    $out = "$dir/$imp-1200x630.jpg";
    if (is_file($out)) return $out;
    if (function_exists('foto_memoria_basta') && !foto_memoria_basta($info[0], $info[1])) return '';
    $img = @imagecreatefromstring((string)file_get_contents($f));
    if (!$img) return '';
    // ritaglio al centro con le proporzioni 1200:630, poi la misura
    $r = 1200 / 630;
    if ($info[0] / $info[1] > $r) { $ch = $info[1]; $cw = (int)round($ch * $r); $cx = (int)(($info[0] - $cw) / 2); $cy = 0; }
    else { $cw = $info[0]; $ch = (int)round($cw / $r); $cx = 0; $cy = (int)(($info[1] - $ch) / 2); }
    $t = imagecreatetruecolor(1200, 630);
    imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255));
    imagecopyresampled($t, $img, 0, 0, $cx, $cy, 1200, 630, $cw, $ch);
    imagedestroy($img);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { imagedestroy($t); return ''; }
    $tmp = $out . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok = @imagejpeg($t, $tmp, 85) && @rename($tmp, $out);
    imagedestroy($t);
    if (!$ok) { @unlink($tmp); return ''; }
    @chmod($out, 0644);
    return $out;
}

/** og:image (e secure_url, twitter:image, misure e tipo) verso la copia 1200x630 quando serve. */
function vel_og_nel_html(string $html): string {
    if (!preg_match('~<meta property="og:image" content="([^"]+)">~', $html, $m)) return $html;
    try {
        $u = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $f = vel_file_uploads($u);
        if ($f === '' || !($c = vel_og_copia($f))) return $html;
        $nuovo = (string)preg_replace('~^(https?://[^/]+).*$~', '$1', $u) . rtrim(cms_uploads_url(), '/') . '/' . VEL_OG_CARTELLA . '/' . basename($c);
        if (!preg_match('~^https?://~', $u)) $nuovo = rtrim(cms_uploads_url(), '/') . '/' . VEL_OG_CARTELLA . '/' . basename($c);
        $html = (string)preg_replace_callback('~<meta (?:property|name)="(?:og:image|og:image:secure_url|twitter:image)" content="' . preg_quote($m[1], '~') . '">~', fn($x) => str_replace($m[1], htmlspecialchars($nuovo, ENT_QUOTES), $x[0]), $html);
        $html = (string)preg_replace('~<meta property="og:image:width" content="\d+">~', '<meta property="og:image:width" content="1200">', $html, 1);
        $html = (string)preg_replace('~<meta property="og:image:height" content="\d+">~', '<meta property="og:image:height" content="630">', $html, 1);
        $html = (string)preg_replace('~<meta property="og:image:type" content="[^"]*">~', '<meta property="og:image:type" content="image/jpeg">', $html, 1);
        return $html;
    } catch (Throwable $e) {
        error_log('anteprima social: ' . $e->getMessage());
        return $html;
    }
}
